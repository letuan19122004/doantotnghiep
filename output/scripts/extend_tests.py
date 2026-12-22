"""Additional local tests using the same isolated server and synthetic database."""
from run_tests import *

def run():
    old=json.loads((OUT/'testing'/'cases.json').read_text(encoding='utf-8'))
    with sync_playwright() as p:
        browser=p.chromium.launch(executable_path='C:/Program Files/Google/Chrome/Application/chrome.exe',headless=True)
        ctx=browser.new_context(viewport={'width':1440,'height':1000},device_scale_factor=1.25)
        page=ctx.new_page();page.set_default_timeout(10000)
        admin=browser.new_context(viewport={'width':1440,'height':1000},device_scale_factor=1.25);ap=admin.new_page()
        page.goto(BASE+'/khachhang/dangnhap.php');page.fill('input[name=email]','test@example.invalid');page.fill('input[name=password]','LotusTest2026!');page.locator('form.auth-form button').first.click()
        page.wait_for_url('**/xac-thuc-otp.php',wait_until='domcontentloaded')
        otp=re.search(r'>(\d{6})</p>',sql("SELECT body_html FROM email_logs WHERE to_email='test@example.invalid' ORDER BY id DESC LIMIT 1")).group(1)
        page.fill('input[name=otp]',otp);page.locator('input[name=otp]').locator('xpath=ancestor::form').locator('button').click();page.wait_for_url('**/taikhoan.php*',wait_until='domcontentloaded')
        ap.goto(BASE+'/admin/login.php');ap.fill('input[name=email]','admin');ap.fill('input[name=password]','LotusTest2026!');ap.locator('button[type=submit]').click();ap.wait_for_url('**/admin/index.php',wait_until='domcontentloaded')
        day=datetime.date.today()+datetime.timedelta(days=4)
        while day.weekday()>=5:day+=datetime.timedelta(days=1)
        d=day.isoformat()
        def walkin():
            ap.goto(BASE+f'/admin/appointments.php?date={d}')
            token=csrf(ap)
            f={'csrf':token,'action':'create_walkin','walkin_phone':'0990000002','walkin_name':'Test Walk-In','walkin_service_id':'1','walkin_staff_id':'1','walkin_date':d,'walkin_time':'14:00','walkin_paid_now':'1'}
            admin.request.post(BASE+'/admin/appointments.php',form=f)
            rec=sql("SELECT a.booking_source,a.status,a.payment_status,p.status,p.method FROM appointments a JOIN customers c ON c.id=a.customer_id JOIN payments p ON p.appointment_id=a.id WHERE c.phone='0990000002' ORDER BY a.id DESC LIMIT 1")
            shot(ap,'31_walkin',f'/admin/appointments.php?date={d}')
            return rec=='walk_in\tconfirmed\tpaid\tsuccess\tcash',rec
        if not os.environ.get('LOTUS_REVIEW_ONLY'): case('TC34','Khách vãng lai','Admin đăng nhập','SĐT và ngày giờ thử','POST create_walkin; đọc DB','walk_in/confirmed/paid và cash success',walkin)
        def package():
            page.goto(BASE+'/trang/dichvu/goi.php')
            pkg=int(sql("SELECT id FROM service_packages ORDER BY id LIMIT 1"))
            ctx.request.post(BASE+'/trang/dichvu/goi.php',form={'csrf':csrf(page),'package_id':str(pkg)})
            cp=int(sql("SELECT id FROM customer_packages WHERE customer_id=1 ORDER BY id DESC LIMIT 1"))
            ap.goto(BASE+'/admin/packages.php')
            admin.request.post(BASE+'/admin/packages.php',form={'csrf':csrf(ap),'action':'activate_customer_package','customer_package_id':str(cp),'cp_id':str(cp)})
            # read form names from the actual route, use the ID the route expects
            if sql(f'SELECT payment_status FROM customer_packages WHERE id={cp}')!='paid':
                admin.request.post(BASE+'/admin/packages.php',form={'csrf':csrf(ap),'action':'activate_customer_package','id':str(cp)})
            page.goto(BASE+'/trang/dat-lich.php')
            r=ctx.request.post(BASE+'/api/book_appointment.php',form={'csrf':csrf(page),'service_id':'1','staff_id':'1','date':d,'time':'15:00','customer_package_id':str(cp),'payment_method':'cash'})
            j=r.json();got=sql(f'SELECT remaining_sessions,payment_status,status FROM customer_packages WHERE id={cp}')
            shot(page,'32_goi_lich','/khachhang/lichhen.php')
            return bool(j.get('success')) and got.startswith('2\tpaid'),f'HTTP {r.status}; {got}'
        if not os.environ.get('LOTUS_REVIEW_ONLY'): case('TC33','Gói liệu trình','Gói active, khách đã xác thực','Gói ba buổi thử','Đăng ký, admin xác nhận; đặt lịch bằng gói','Còn hai buổi, paid',package)
        def review():
            # Controlled fixture: mark the previously created test appointment completed through admin.
            aid=int(sql("SELECT id FROM appointments WHERE customer_id=1 AND payment_status='paid' ORDER BY id LIMIT 1"))
            ap.goto(BASE+'/admin/appointments.php')
            admin.request.post(BASE+'/admin/appointments.php',form={'csrf':csrf(ap),'action':'status','appointment_id':str(aid),'status':'completed'})
            page.goto(BASE+f'/trang/dichvu/viet-danhgia.php?service_id=1&appointment_id={aid}')
            if 'viet-danhgia' not in page.url:return False,'Không mở được form với lịch hoàn thành'
            shot(page,'33_viet_danh_gia')
            f={'csrf':csrf(page),'overall_rating':'5','review_text':'Test review','criteria_chat_luong':'5','criteria_tay_nghe':'5','criteria_thai_do':'5','criteria_ve_sinh':'5','criteria_khong_gian':'5','criteria_gia_ca':'5','criteria_hieu_qua':'5'}
            ctx.request.post(BASE+f'/trang/dichvu/viet-danhgia.php?service_id=1&appointment_id={aid}',form=f)
            got=sql('SELECT overall_rating,is_verified,status FROM service_reviews WHERE customer_id=1 AND service_id=1')
            return got.startswith('5\t1\t'),got
        case('TC31','Đánh giá','Lịch thử được admin hoàn thành','5 sao, nội dung thử','Mở form, gửi đánh giá, đọc row','Rating 5, is_verified=1',review)
        def reminder():
            # Fixture is inserted into isolated DB to meet the exact 24-hour interval.
            sql("INSERT INTO appointments(customer_id,service_id,staff_id,appointment_date,appointment_time,status,payment_status,reminder_sent) VALUES(1,1,1,CURDATE(),TIME(DATE_ADD(NOW(),INTERVAL 2 HOUR)),'confirmed','unpaid',0)")
            aid=int(sql('SELECT MAX(id) FROM appointments'))
            q=subprocess.run(['C:/xampp/php/php.exe',str(WORK/'app'/'cron'/'send_reminders.php')],capture_output=True)
            got=sql(f'SELECT reminder_sent FROM appointments WHERE id={aid}')
            return got=='1',f'CLI exit {q.returncode}; reminder_sent={got}'
        if not os.environ.get('LOTUS_REVIEW_ONLY'): case('TC32','Nhắc lịch','Lịch thử trong 24h','Fixture confirmed chưa nhắc','CLI cron; đọc cờ','reminder_sent = 1',reminder)
        case('TC35','Xuất doanh thu','Super admin','export=csv','GET CSV','HTTP 200, header CSV',lambda:(lambda r:(r.status==200 and 'text/csv' in r.headers.get('content-type',''),f'HTTP {r.status}; {r.headers.get("content-type")}'))(admin.request.get(BASE+'/admin/index.php?export=csv')))
        def chatbot():
            page.goto(BASE+'/');page.click('#chat-toggle-btn');page.fill('#chat-input','Chăm sóc da cơ bản');page.click('#chat-send-btn');page.wait_for_function("document.querySelector('#chat-messages').innerText.includes('350.000')")
            shot(page,'34_chatbot');return True,'Giao diện chứa giá 350.000 đồng từ dịch vụ'
        case('TC36','Giao diện chatbot','Trang chủ','Tên dịch vụ thử','Mở widget, nhập câu hỏi và gửi','Phản hồi giá dịch vụ',chatbot)
        browser.close()
    new={r[0]:r for r in old};new.update({r[0]:r for r in results})
    (OUT/'testing'/'cases.json').write_text(json.dumps([new[k] for k in sorted(new)],ensure_ascii=False,indent=2),encoding='utf-8')
if __name__=='__main__':run()
