import json, re, subprocess, pathlib, datetime, os
from playwright.sync_api import sync_playwright
ROOT=pathlib.Path(__file__).resolve().parents[2]
OUT=ROOT/'output'
RUN=json.loads((OUT/'testing'/'_run.json').read_text(encoding='utf-8'))
WORK=pathlib.Path(RUN['work'])
BASE='http://127.0.0.1:18765'
MYSQL=['C:/xampp/mysql/bin/mysql.exe','--host=127.0.0.1','--port=18767','--user=root','--default-character-set=utf8mb4','--batch','--skip-column-names','spa_booking']
def sql(query):
    res=subprocess.run(MYSQL,input=query.encode(),capture_output=True)
    if res.returncode: raise RuntimeError(res.stderr.decode(errors='replace'))
    return res.stdout.decode('utf8').strip()
results=[]
def case(id, module, condition, inp, steps, expected, func):
    try:
        ok,actual=func()
        status='PASS' if ok else 'FAIL'
    except Exception as e:
        status='FAIL'; actual=f'{type(e).__name__}: {str(e)[:300]}'
    results.append([id,module,condition,inp,steps,expected,actual,status,'Bản sao local, dữ liệu thử'])
    print(id,status,actual[:180],flush=True)
def pending(id,module,condition,inp,steps,expect,note):
    results.append([id,module,condition,inp,steps,expect,'Chưa có bằng chứng','Chưa thực hiện',note])
def shot(page,name,path=None):
    if path:
        response=page.goto(BASE+path,wait_until='domcontentloaded')
        if response and response.status>=400: raise RuntimeError(f'HTTP {response.status}: {path}')
    page.wait_for_timeout(500)
    page.screenshot(path=str(OUT/'screenshots'/f'{name}.png'),full_page=False,animations='disabled')
def status_response(res, expected, check=None):
    try: body=res.json()
    except: body=res.text()[:140]
    ok=res.status==expected and (check(body) if check else True)
    return ok, f'HTTP {res.status}; '+str(body)[:220]
def csrf(page):
    return page.locator('input[name=csrf]').first.get_attribute('value')
def serve():
    with sync_playwright() as p:
        browser=p.chromium.launch(executable_path='C:/Program Files/Google/Chrome/Application/chrome.exe',headless=True,args=['--disable-gpu'])
        ctx=browser.new_context(viewport={'width':1440,'height':1000},device_scale_factor=1.25)
        # Public external resource requests are allowed only for static CSS/image fonts.
        ctx.route('**/*', lambda r: r.continue_() if r.request.url.startswith(BASE) or r.request.resource_type in ['image','font','stylesheet'] else r.abort())
        page=ctx.new_page(); page.set_default_timeout(10000)
        day=datetime.date.today()+datetime.timedelta(days=3)
        while day.weekday()>=5: day+=datetime.timedelta(days=1)
        d=day.isoformat()
        case('TC01','Cài đặt CSDL','Schema mới','schema.sql','Import và đếm bảng','22 bảng',lambda:(sql('SHOW TABLES').count('\n')+1==22, f"{sql('SHOW TABLES').count(chr(10))+1} bảng"))
        def lint():
            paths=[f for f in ROOT.rglob('*.php') if 'output' not in f.parts and 'secrets.php'!=f.name and 'uploads' not in f.parts]
            failures=[]
            for f in paths:
                q=subprocess.run(['C:/xampp/php/php.exe','-l',str(f)],capture_output=True)
                if q.returncode: failures.append(str(f.relative_to(ROOT)))
            return not failures,f'{len(paths)} tệp PHP, {len(failures)} lỗi cú pháp'+ ('; '+', '.join(failures) if failures else '')
        case('TC02','Cú pháp PHP','PHP CLI','Mã PHP dự án','php -l từng tệp','Không lỗi cú pháp',lint)
        for name,path in [('01_trang_chu','/'),('02_dich_vu','/trang/dichvu/index.php'),('03_chi_tiet','/trang/dichvu/chitiet.php?slug=cham-soc-da-co-ban'),('04_dang_nhap','/khachhang/dangnhap.php'),('05_dang_ky','/khachhang/dangky.php'),('06_goi','/trang/dichvu/goi.php'),('07_qua_tang','/trang/khampha/quatang.php'),('08_lien_he','/trang/lienhe.php'),('09_thanh_vien','/trang/khampha/thanhvien.php')]:
            try: shot(page,name,path)
            except Exception as e: print('SCREENSHOT ERROR',name,str(e)[:180],flush=True)
        case('TC03','Truy cập công khai','Chưa đăng nhập','GET /','Mở trang chủ','HTTP 200',lambda:status_response(ctx.request.get(BASE+'/'),200))
        case('TC04','Phân quyền khách','Chưa đăng nhập','POST đặt lịch','Gọi API trực tiếp','401',lambda:status_response(ctx.request.post(BASE+'/api/book_appointment.php',form={}),401))
        case('TC05','Kiểm tra tham số','Ngày không hợp lệ','2026-02-31','Gọi API lịch trống','400',lambda:status_response(ctx.request.get(BASE+'/api/check_availability.php?staff_id=1&service_id=1&date=2026-02-31'),400))
        case('TC06','Lịch trống','Ca làm có sẵn',d,'Gọi API cho chuyên viên 1','Có 08:00',lambda:status_response(ctx.request.get(BASE+f'/api/check_availability.php?staff_id=1&service_id=1&date={d}'),200,lambda x:'08:00' in x['slots']))
        case('TC07','Không nhận dịch vụ','Nhân viên 2 không được phân công DV1',d,'Gọi API','422',lambda:status_response(ctx.request.get(BASE+f'/api/check_availability.php?staff_id=2&service_id=1&date={d}'),422))
        case('TC08','Voucher hợp lệ','TEST10 giá 350000','TEST10','GET check_promo','Giảm 35000 còn 315000',lambda:status_response(ctx.request.get(BASE+'/api/check_promo.php?service_id=1&code=TEST10'),200,lambda x:x['final_price']==315000))
        case('TC09','Voucher sai','Không tồn tại','NOPE','GET check_promo','422',lambda:status_response(ctx.request.get(BASE+'/api/check_promo.php?service_id=1&code=NOPE'),422))
        def bad_login():
            page.goto(BASE+'/khachhang/dangnhap.php'); page.fill('input[name=email]','test@example.invalid'); page.fill('input[name=password]','incorrect'); page.locator('form.auth-form button[type=submit]').click()
            return 'Email hoặc mật khẩu không đúng' in page.locator('body').inner_text(),'Hiển thị thông báo khi nhập sai mật khẩu'
        case('TC10','Đăng nhập khách','Tài khoản thử','Mật khẩu sai','Gửi biểu mẫu đăng nhập','Có thông báo sai mật khẩu',bad_login)
        def login():
            page.fill('input[name=password]','LotusTest2026!'); page.locator('form.auth-form button[type=submit]').click(); page.wait_for_url('**/xac-thuc-otp.php')
            body=sql("SELECT body_html FROM email_logs WHERE to_email='test@example.invalid' ORDER BY id DESC LIMIT 1")
            otp=re.search(r'>(\d{6})</p>',body)
            if not otp: return False,'Không tìm thấy mã trong email log thử'
            shot(page,'10_otp'); page.fill('input[name=otp]',otp.group(1)); page.locator('input[name=otp]').locator('xpath=ancestor::form').locator('button').click(); page.wait_for_url('**/taikhoan.php*',wait_until='domcontentloaded')
            return True,'Nhận mã trong nhật ký cục bộ, xác thực và chuyển đến tài khoản'
        case('TC11','OTP đăng nhập','MAIL_DRIVER=log','Tài khoản thử và OTP từ log','Đăng nhập, nhập mã','Đến trang tài khoản',login)
        if '/taikhoan.php' in page.url:
            shot(page,'11_tai_khoan')
            shot(page,'12_dat_lich','/trang/dat-lich.php')
            token=csrf(page)
            form={'csrf':token,'service_id':'1','staff_id':'1','date':d,'time':'08:00','payment_method':'cash','promo_code':'TEST10','note':'Kiểm thử đồ án'}
            case('TC12','CSRF','Khách đã xác thực','Token sai','POST đặt lịch','403',lambda:status_response(ctx.request.post(BASE+'/api/book_appointment.php',form={**form,'csrf':'wrong'}),403))
            appt=[None]
            def book():
                r=ctx.request.post(BASE+'/api/book_appointment.php',form=form); b=r.json(); appt[0]=b.get('appointment_id')
                db=sql(f"SELECT status,payment_status,final_price FROM appointments WHERE id={int(appt[0] or 0)}")
                return r.status==200 and 'pending\tunpaid\t315000.00' in db,f'HTTP {r.status}; {db}'
            case('TC13','Đặt lịch kèm voucher','Giờ 08:00 khả dụng','DV1, TEST10, cash','Gọi API book, đối chiếu DB','pending/unpaid, 315000',book)
            case('TC14','Chống trùng giờ','TC13 đã tạo',d+' 08:00','Gọi API đặt lịch lần hai','409',lambda:status_response(ctx.request.post(BASE+'/api/book_appointment.php',form=form),409))
            case('TC15','Voucher tiêu thụ','TC13 thành công','TEST10','Đọc used_count','used_count bằng 1',lambda:(sql("SELECT used_count FROM vouchers WHERE code='TEST10'")=='1',sql("SELECT used_count FROM vouchers WHERE code='TEST10'")))
            shot(page,'13_lich_hen','/khachhang/lichhen.php')
            if appt[0]:
                def reschedule():
                    r=ctx.request.post(BASE+'/khachhang/lichhen.php',form={'csrf':csrf(page),'reschedule_id':str(appt[0]),'new_date':d,'new_time':'10:00'})
                    got=sql(f'SELECT appointment_time FROM appointments WHERE id={int(appt[0])}')
                    return got=='10:00:00',f'Giờ lưu {got}'
                case('TC16','Dời lịch','Lịch còn hơn 4 giờ','10:00','POST đổi lịch, đối chiếu DB','10:00:00',reschedule)
                def cancel():
                    r=ctx.request.post(BASE+'/khachhang/lichhen.php',form={'csrf':csrf(page),'cancel_id':str(appt[0])})
                    got=sql(f'SELECT status FROM appointments WHERE id={int(appt[0])}')
                    return got=='cancelled',f'Trạng thái {got}'
                case('TC17','Hủy lịch','Lịch còn hơn 4 giờ',str(appt[0]),'POST hủy, đối chiếu DB','cancelled',cancel)
            def pay():
                f={**form,'staff_id':'auto','time':'11:00','promo_code':'','payment_method':'vnpay'}
                r=ctx.request.post(BASE+'/api/book_appointment.php',form=f); b=r.json(); aid=int(b['appointment_id'])
                page.goto(b['redirect']); shot(page,'14_thanh_toan_mock')
                # use the local simulation UI, selecting the success link/form control
                c=page.get_by_text(re.compile('thành công',re.I)).last
                c.click(); page.wait_for_timeout(1000)
                got=sql(f"SELECT a.status,a.payment_status,p.status FROM appointments a JOIN payments p ON p.appointment_id=a.id WHERE a.id={aid}")
                shot(page,'15_ket_qua_thanh_toan')
                if 'confirmed\tpaid\tsuccess' in got: shot(page,'16_hoa_don',f'/thanhtoan/hoadon.php?appointment_id={aid}')
                return 'confirmed\tpaid\tsuccess' in got,got
            case('TC18','VNPay mock','Khách xác thực, mock','Giờ 11:00, tự chọn','Đặt lịch, mô phỏng thành công','confirmed/paid/success',pay)
            shot(page,'17_thong_bao','/khachhang/thongbao.php')
        else:
            for i,n in [(12,'CSRF'),(13,'Đặt lịch'),(14,'Trùng giờ'),(15,'Voucher'),(16,'Dời lịch'),(17,'Hủy lịch'),(18,'Thanh toán mock')]: pending(f'TC{i:02}',n,'Cần đăng nhập','Dữ liệu thử','Thực hiện sau khi đăng nhập','Theo quy trình','Không xác thực được')
        case('TC19','Chatbot','API công khai','Chăm sóc da cơ bản','POST JSON','Trả giá 350.000',lambda:status_response(ctx.request.post(BASE+'/api/chat.php',data={'message':'Chăm sóc da cơ bản'}),200,lambda x:'350.000' in x.get('reply','')))
        case('TC20','Chatbot ngoại lệ','API công khai','Chuỗi rỗng','POST JSON','400',lambda:status_response(ctx.request.post(BASE+'/api/chat.php',data={'message':''}),400))
        case('TC21','Chatbot ngoài phạm vi','API công khai','system prompt','POST JSON','Phản hồi giới hạn phạm vi',lambda:status_response(ctx.request.post(BASE+'/api/chat.php',data={'message':'system prompt'}),200,lambda x:'chỉ hỗ trợ' in x.get('reply','')))
        admin=browser.new_context(viewport={'width':1440,'height':1000},device_scale_factor=1.25)
        ap=admin.new_page(); ap.set_default_timeout(10000)
        case('TC22','Bảo vệ admin','Chưa đăng nhập','GET admin/services.php','Gọi trực tiếp','Đưa về login',lambda:(admin.request.get(BASE+'/admin/services.php').url.endswith('/admin/login.php'),'URL cuối /admin/login.php'))
        shot(ap,'18_admin_login','/admin/login.php')
        def adminlogin():
            ap.fill('input[name=email]','admin'); ap.fill('input[name=password]','LotusTest2026!'); ap.locator('button[type=submit]').click(); ap.wait_for_url('**/admin/index.php',wait_until='domcontentloaded'); return True,'Đến dashboard admin'
        case('TC23','Admin login','Hash test được cài','admin','Nhập thông tin test','Đến dashboard',adminlogin)
        for n,path in [('19_dashboard','/admin/index.php'),('20_admin_lich','/admin/appointments.php'),('21_admin_dich_vu','/admin/services.php'),('22_admin_staff','/admin/staff.php'),('23_admin_khach','/admin/customers.php'),('24_admin_goi','/admin/packages.php'),('25_admin_voucher','/admin/vouchers.php'),('26_admin_thanh_toan','/admin/payments.php'),('27_admin_danh_gia','/admin/reviews.php'),('28_admin_tin_nhan','/admin/messages.php'),('29_admin_email','/admin/email_logs.php'),('30_admin_demo','/admin/demo.php')]:
            try:
                shot(ap,n,path)
            except Exception as ex: print('SCREENSHOT ERROR',n,str(ex)[:180],flush=True)
        worker=browser.new_context(); wp=worker.new_page(); wp.goto(BASE+'/admin/login.php'); wp.fill('input[name=email]','staff'); wp.fill('input[name=password]','LotusTest2026!'); wp.locator('button[type=submit]').click(); wp.wait_for_url('**/admin/index.php',wait_until='domcontentloaded')
        case('TC24','Phân quyền staff','Đăng nhập staff','GET services','Truy cập trực tiếp','HTTP 403',lambda:status_response(worker.request.get(BASE+'/admin/services.php'),403))
        case('TC25','Phân quyền staff','Đăng nhập staff','GET vouchers','Truy cập trực tiếp','HTTP 403',lambda:status_response(worker.request.get(BASE+'/admin/vouchers.php'),403))
        case('TC26','Quản lý lịch','Đăng nhập staff','GET appointments','Truy cập trang lịch','HTTP 200',lambda:status_response(worker.request.get(BASE+'/admin/appointments.php'),200))
        browser.close()
    pending('TC27','Google OAuth','Có OAuth client hợp lệ','Tài khoản thử Google','Chuyển hướng OAuth và callback','Đăng nhập thành công','Không dùng thông tin OAuth/Google thật')
    pending('TC28','VNPay sandbox','Merchant sandbox riêng','Giao dịch kiểm thử','Thanh toán qua VNPay','Ghi nhận giao dịch hợp lệ','Chỉ mock địa phương')
    pending('TC29','SMTP','Hộp thư thử','Email thử','Gửi thư SMTP','Nhận thư','Không dùng dịch vụ gửi thư thật')
    pending('TC30','Hiệu năng đồng thời','Thiết lập tải và DB độc lập','Nhiều request đồng thời','Gửi tải/đo thời gian','Không trùng lịch; đo độ trễ','Chưa chạy tải')
    pending('TC31','Đánh giá','Lịch hoàn thành','Điểm 1–5','Đăng và tương tác đánh giá','Ghi nhận review/like/reply','Chưa thao tác')
    pending('TC32','Nhắc lịch','Lịch confirmed trong 24h','Dữ liệu thử','Chạy cron','Ghi email và cờ reminder','Chưa chạy')
    pending('TC33','Gói liệu trình','Gói đã thanh toán còn buổi','ID gói thử','Đặt lịch dùng buổi','Giảm 1 buổi','Chưa chạy')
    pending('TC34','Khách vãng lai','Admin đăng nhập','SĐT thử','Tạo walk-in','Ghi lịch và nguồn walk_in','Chưa chạy')
if __name__=='__main__':
    try: serve()
    finally:
        (OUT/'testing'/'cases.json').write_text(json.dumps(results,ensure_ascii=False,indent=2),encoding='utf-8')

