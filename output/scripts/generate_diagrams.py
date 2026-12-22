from pathlib import Path
from PIL import Image,ImageDraw,ImageFont
import re,json,math,textwrap
ROOT=Path(__file__).resolve().parents[2]; OUT=ROOT/'output'/'diagrams'; OUT.mkdir(parents=True,exist_ok=True)
FONT='C:/Windows/Fonts/times.ttf'; BOLD='C:/Windows/Fonts/timesbd.ttf'
def font(s=25,b=False): return ImageFont.truetype(BOLD if b else FONT,s)
def wrap(text,n=24): return '\n'.join(textwrap.wrap(text,width=n,break_long_words=False))
def canvas(title,w=1600,h=1050):
    im=Image.new('RGB',(w,h),'white'); d=ImageDraw.Draw(im)
    d.text((w/2,40),title,font=font(35,True),fill='#17263c',anchor='mt'); return im,d
def box(d,x,y,w,h,label,shape='rect',fill='#eaf2f7',size=27):
    if shape=='ellipse':d.ellipse((x,y,x+w,y+h),fill=fill,outline='#243a50',width=3)
    elif shape=='diamond':d.polygon([(x+w/2,y),(x+w,y+h/2),(x+w/2,y+h),(x,y+h/2)],fill=fill,outline='#243a50',width=3)
    else:d.rounded_rectangle((x,y,x+w,y+h),radius=12,fill=fill,outline='#243a50',width=3)
    d.multiline_text((x+w/2,y+h/2),label,font=font(size),fill='#102137',anchor='mm',align='center',spacing=4)
def arrow(d,a,b,label='',dashed=False):
    x,y=a; u,v=b; theta=math.atan2(v-y,u-x)
    if dashed:
        n=max(1,int(math.hypot(u-x,v-y)//18))
        for i in range(0,n,2):
            t=i/n;q=min((i+1)/n,1);d.line((x+(u-x)*t,y+(v-y)*t,x+(u-x)*q,y+(v-y)*q),fill='#425369',width=3)
    else:d.line((x,y,u,v),fill='#425369',width=3)
    d.polygon([(u,v),(u-14*math.cos(theta-.45),v-14*math.sin(theta-.45)),(u-14*math.cos(theta+.45),v-14*math.sin(theta+.45))],fill='#425369')
    if label:
        mx,my=(x+u)/2,(y+v)/2
        bb=d.textbbox((mx,my-12),label,font=font(22),anchor='ms')
        d.rectangle((bb[0]-4,bb[1]-3,bb[2]+4,bb[3]+2),fill='white')
        d.text((mx,my-12),label,font=font(22),fill='#17263c',anchor='ms')
def save(im,name,source):
    im.save(OUT/(name+'.png'));(OUT/(name+'.mmd')).write_text(source,encoding='utf-8')
def actor(d,x,y,label):
    d.ellipse((x-23,y-60,x+23,y-14),outline='#17263c',width=4);d.line((x,y-14,x,y+45),fill='#17263c',width=4);d.line((x-45,y+5,x+45,y+5),fill='#17263c',width=4);d.line((x,y+45,x-36,y+90),fill='#17263c',width=4);d.line((x,y+45,x+36,y+90),fill='#17263c',width=4);d.text((x,y+112),label,font=font(25,True),anchor='ma',fill='#17263c')
def usecase(name,title,actors,groups):
    w=1600
    if len(actors)==1:
        n=len(groups[0]);h=180+n*108; im,d=canvas(title,w,h);d.rectangle((335,105,1540,h-35),outline='#748396',width=3);d.text((355,115),'Lotus Spa',font=font(24,True),fill='#17263c');actor(d,150,h/2-50,actors[0]);src=['flowchart LR','A0["'+actors[0]+'"]']
        for j,item in enumerate(groups[0]):
            x=520;y=155+j*108;box(d,x,y,800,80,wrap(item,42),'ellipse',size=27);d.line((206,h/2-45,x,y+40),fill='#7e8c99',width=2);src.append(f'A0 --- U{j}(("{item}"))')
    else:
        lane=280;h=150+lane*len(actors);im,d=canvas(title,w,h);d.rectangle((315,105,1540,h-30),outline='#748396',width=3);d.text((335,115),'Lotus Spa',font=font(24,True),fill='#17263c');src=['flowchart LR']
        for i,(a,items) in enumerate(zip(actors,groups)):
            y=155+i*lane; actor(d,145,y+65,a);src.append(f'A{i}["{a}"]')
            for j,item in enumerate(items):
                n=len(items);bw=1150/n-12;x=350+j*(1150/n);box(d,x,y+87,bw,110,wrap(item,17),'ellipse',size=22);d.line((200,y+70,x+bw/2,y+87),fill='#7e8c99',width=2);src.append(f'A{i} --- U{i}_{j}(("{item}"))')
            if i<len(actors)-1:d.line((335,y+lane-18,1520,y+lane-18),fill='#d8e0e6',width=2)
    save(im,name,'\n'.join(src))
def sequence(name,title,actors,events):
    w=1600; h=200+len(events)*100; im,d=canvas(title,w,h); xs=[170+i*(w-340)/(len(actors)-1) for i in range(len(actors))]; src=['sequenceDiagram']+[f'participant P{i} as {a}' for i,a in enumerate(actors)]
    for i,a in enumerate(actors):
        box(d,xs[i]-143,108,286,82,wrap(a,22),size=23)
        d.line((xs[i],190,xs[i],h-35),fill='#a2aab0',width=2)
    for i,(a,b,label,ret) in enumerate(events):
        y=245+i*100; arrow(d,(xs[a],y),(xs[b],y),label,ret); src.append(f'P{a}'+('-->>' if ret else '->>')+f'P{b}: {label}')
    save(im,name,'\n'.join(src))
def flow(name,title,items,links,w=1600,h=1050):
    im,d=canvas(title,w,h); src=['flowchart TD']; coords={}
    for id,x,y,bw,bh,label,shape in items: coords[id]=(x,y,bw,bh); box(d,x,y,bw,bh,wrap(label,32),shape,size=24); src.append(f'{id}'+('{'+label+'}' if shape=='diamond' else '["'+label+'"]'))
    for a,b,lab in links:
        x,y,bw,bh=coords[a]; u,v,cw,ch=coords[b]; dx=u+cw/2-(x+bw/2);dy=v+ch/2-(y+bh/2)
        if abs(dx)>abs(dy)*.8: start=(x+bw if dx>0 else x,y+bh/2);end=(u if dx>0 else u+cw,v+ch/2)
        else: start=(x+bw/2,y+bh if dy>0 else y);end=(u+cw/2,v if dy>0 else v+ch)
        arrow(d,start,end,lab);src.append(f'{a} -->'+(f'|{lab}|' if lab else '')+f' {b}')
    save(im,name,'\n'.join(src))
def erd(name,title,tables,relations):
    w=1600; h=1050; im,d=canvas(title,w,h); src=['erDiagram']; coords={}
    for t,x,y,fields in tables:
        bw=350; bh=60+len(fields)*36;coords[t]=(x,y,bw,bh)
        d.rectangle((x,y,x+bw,y+bh),outline='#243a50',width=3,fill='#f6f8fa');d.rectangle((x,y,x+bw,y+49),fill='#d4e3ec',outline='#243a50',width=2);d.text((x+10,y+10),t,font=font(27,True),fill='#17263c')
        for i,f in enumerate(fields):d.text((x+12,y+57+i*36),f,font=font(23),fill='#17263c')
        src.append(f'    {t} {{')
        for f in fields:
            key=' PK, FK' if f.startswith('PK FK') else ' PK' if f.startswith('PK') else ' FK' if f.startswith('FK') else ''
            for field_name in f.replace('PK ','').replace('FK ','').split(' / '):
                safe=re.sub(r'[^A-Za-z0-9_]','_',field_name).strip('_')
                src.append('        string '+safe+key)
        src.append('    }')
    for a,b,lab in relations:
        x,y,bw,bh=coords[a];u,v,cw,ch=coords[b];dx=u+cw/2-x-bw/2;dy=v+ch/2-y-bh/2
        if abs(dx)>abs(dy):s=(x+bw if dx>0 else x,y+bh/2);e=(u if dx>0 else u+cw,v+ch/2)
        else:s=(x+bw/2,y+bh if dy>0 else y);e=(u+cw/2,v if dy>0 else v+ch)
        arrow(d,s,e,lab);src.append(f'    {a} '+('||..o{' if lab=='logic' else '||--o{')+f' {b} : "{lab}"')
    save(im,name,'\n'.join(src))
def build():
    flow('01_architecture','Kiến trúc Lotus Spa',[
      ('A',50,150,420,125,'Trình duyệt khách hàng','rect'),('B',1120,150,420,125,'Trình duyệt quản trị','rect'),('C',560,140,480,130,'Apache / PHP: trang, khachhang, admin, api','rect'),
      ('D',560,360,480,150,'includes: nghiệp vụ, phiên, xác thực, mail, thanh toán','rect'),('E',560,640,480,120,'MariaDB / PDO','rect'),('F',55,610,410,135,'Google OAuth / VNPay / SMTP (tùy cấu hình)','rect'),('G',1120,610,410,135,'cron và storage/mail','rect')],
      [('A','C','HTTP'),('B','C','HTTP'),('C','D',''),('D','E','SQL'),('D','F',''),('D','G','')],h=860)
    usecase('02_usecase_overview','Use Case tổng quát',['Khách truy cập','Khách hàng','Quản trị'],[
      ['Xem danh mục dịch vụ','Xem giờ khả dụng','Tư vấn, liên hệ','Đăng ký / đăng nhập'],
      ['Đặt, dời, hủy lịch','Thanh toán / hóa đơn','Tài khoản / thông báo','Gói và đánh giá'],
      ['Lịch và khách hàng','Thanh toán / đánh giá','Danh mục / chuyên viên','Ưu đãi / báo cáo']])
    usecase('03_usecase_customer','Use Case khách hàng',['Khách hàng'],[['Xác thực OTP hoặc Google','Cập nhật hồ sơ / avatar','Tra cứu lịch, đặt lịch','Áp voucher / thẻ hoặc gói','Thanh toán và xem hóa đơn','Dời / hủy lịch','Đăng ký gói, viết đánh giá','Xem thông báo']])
    usecase('04_usecase_admin','Use Case quản trị',['Nhân viên quản trị','Super admin'],[['Xem dashboard','Tạo lịch walk-in / cập nhật lịch','Thu tiền / xem giao dịch','Hồ sơ khách, gói và quà','Kiểm duyệt đánh giá, tin nhắn'],['Quản lý dịch vụ / danh mục','Quản lý phân công / ngày nghỉ','Quản lý voucher','Báo cáo doanh thu và CSV']])
    flow('05_activity_booking','Activity đặt lịch',[
      ('A',530,105,540,90,'Bắt đầu: khách chọn liệu trình, ngày','ellipse'),('B',530,245,540,95,'Lấy danh sách khung giờ khả dụng','rect'),
      ('C',535,390,530,120,'Khách đã đăng nhập và CSRF hợp lệ?','diamond'),('D',65,420,350,90,'Yêu cầu đăng nhập / báo lỗi','rect'),
      ('E',530,560,540,95,'Mở transaction; khóa chuyên viên','rect'),('F',535,705,530,120,'Giờ còn trống và ưu đãi hợp lệ?','diamond'),('G',1140,720,410,90,'Rollback, phản hồi lỗi','rect'),('H',530,880,540,95,'Ghi lịch, cập nhật ưu đãi; commit','rect'),('I',530,1020,540,95,'Trả URL lịch hẹn hoặc thanh toán','ellipse')],
      [('A','B',''),('B','C',''),('C','D','Không'),('C','E','Có'),('E','F',''),('F','G','Không'),('F','H','Có'),('H','I','')],h=1170)
    sequence('06_sequence_booking','Sequence tạo lịch',['Trình duyệt','book_appointment.php','functions.php','MariaDB'],[(0,1,'POST + CSRF',False),(1,3,'SELECT dịch vụ',False),(3,1,'Giá, thời lượng',True),(1,2,'Khóa và kiểm tra khung giờ',False),(2,3,'SELECT ... FOR UPDATE / lịch',False),(3,2,'Ca, lịch bận / nghỉ',True),(2,1,'Khả dụng',True),(1,3,'INSERT lịch; cập nhật ưu đãi; COMMIT',False),(1,0,'JSON success + redirect',True)])
    sequence('07_sequence_payment','Sequence thanh toán',['Khách','vnpay.php / mock','ketqua-vnpay.php','MariaDB'],[(0,1,'Yêu cầu thanh toán lịch',False),(1,3,'Tạo payments pending',False),(1,0,'Chuyển đến cổng',True),(0,2,'Return URL có chữ ký',False),(2,3,'Tra mã giao dịch, số tiền',False),(3,2,'Giao dịch',True),(2,3,'Cập nhật success / paid',False),(2,0,'Trang kết quả, hóa đơn',True)])
    sequence('08_sequence_otp','Sequence đăng nhập OTP',['Khách','dangnhap.php','mailer / OTP','MariaDB'],[(0,1,'Email và mật khẩu',False),(1,3,'Tra tài khoản',False),(3,1,'Hash, trạng thái',True),(1,2,'Tạo OTP; gửi hoặc lưu mail',False),(2,3,'Ghi email_logs',False),(1,0,'Chuyển trang xác thực',True),(0,2,'Mã OTP + CSRF',False),(2,0,'Phiên khách sau xác thực',True)])
    flow('09_activity_chat','Activity chatbot theo quy tắc',[
       ('A',520,110,560,90,'Nhận câu hỏi JSON','ellipse'),('B',520,260,560,90,'Kiểm tra độ dài; đọc 6 tin gần nhất','rect'),('C',520,415,560,120,'Có yêu cầu ngoài phạm vi?','diamond'),('D',55,430,365,95,'Trả giới hạn hỗ trợ','rect'),
       ('E',520,600,560,105,'Nhận diện giờ trống / dịch vụ / chủ đề','rect'),('F',520,765,560,105,'Truy vấn dữ liệu hoặc chọn liên kết','rect'),('G',520,930,560,90,'Ghi 2 tin và trả JSON','ellipse')],[('A','B',''),('B','C',''),('C','D','Có'),('C','E','Không'),('E','F',''),('F','G',''),('D','G','')],h=1080)
    erd('10_erd_booking','ERD lịch hẹn và phân công',[
       ('service_categories',25,110,['PK id','name','slug']),('services',25,440,['PK id','FK category_id','duration_minutes','price']),
       ('staff_services',485,110,['PK FK staff_id','PK FK service_id']),('staff',485,440,['PK id','full_name','status']),
       ('staff_schedule',950,105,['PK id','FK staff_id','weekday','start_time / end_time']),('staff_time_off',950,420,['PK id','FK staff_id','off_date','start_time / end_time']),
       ('customers',25,810,['PK id','email','status']),('appointments',485,760,['PK id','FK customer_id','FK service_id','FK staff_id','appointment_date / time']),('payments',1190,800,['PK id','FK appointment_id','amount','status'])],[('service_categories','services','1 : N'),('services','staff_services','1 : N'),('staff','staff_services','1 : N'),('staff','staff_schedule','1 : N'),('staff','staff_time_off','1 : N'),('customers','appointments','1 : N'),('services','appointments','1 : N'),('staff','appointments','1 : N'),('appointments','payments','1 : N')])
    erd('11_erd_packages','ERD gói liệu trình và mã ưu đãi', [
      ('services',70,125,['PK id','name','price']),('service_packages',590,125,['PK id','FK service_id','total_sessions','price']),
      ('customers',70,520,['PK id','email']),('customer_packages',590,520,['PK id','FK customer_id','FK package_id','remaining_sessions','payment_status']),
      ('appointments',1150,520,['PK id','customer_package_id','voucher_code','gift_card_code']),('vouchers',1150,110,['PK id','code (UNIQUE)','used_count']),('gift_cards',1150,820,['PK id','code (UNIQUE)','remaining_amount'])],
      [('services','service_packages','1 : N'),('service_packages','customer_packages','1 : N'),('customers','customer_packages','1 : N'),('customer_packages','appointments','logic'),('vouchers','appointments','logic'),('gift_cards','appointments','logic')])
    erd('12_erd_reviews','ERD phản hồi dịch vụ',[
      ('services',30,110,['PK id','name']),('customers',610,110,['PK id','email']),('admins',1190,110,['PK id','role']),
      ('appointments',30,500,['PK id','FK customer_id']),('service_reviews',610,400,['PK id','FK service_id','FK customer_id','FK appointment_id','overall_rating','status']),
      ('review_images',30,810,['PK id','FK review_id','image_path']),('review_likes',610,840,['PK FK review_id','PK FK customer_id']),('review_replies',1190,680,['PK id','FK review_id','FK customer_id','FK admin_id','reply_text'])],
      [('services','service_reviews','1 : N'),('customers','service_reviews','1 : N'),('appointments','service_reviews','1 : N'),('service_reviews','review_images','1 : N'),('service_reviews','review_likes','1 : N'),('customers','review_likes','1 : N'),('service_reviews','review_replies','1 : N'),('admins','review_replies','1 : N'),('customers','review_replies','1 : N')])
    flow('13_deployment','Sơ đồ triển khai local',[
       ('A',80,180,400,135,'Máy khách: trình duyệt','rect'),('B',620,180,400,135,'Máy local: server PHP / Apache','rect'),('C',1150,180,400,135,'MariaDB: spa_booking','rect'),
       ('D',620,480,400,135,'Tệp PHP, assets, uploads','rect'),('E',80,480,400,135,'Cron CLI và nhật ký email','rect'),('F',1150,480,400,135,'OAuth / VNPay / SMTP khi cấu hình','rect')],
       [('A','B','HTTP'),('B','C','PDO'),('B','D',''),('D','E',''),('B','F','HTTPS / SMTP')],h=710)
    flow('14_permissions','Quyền truy cập quản trị',[
       ('A',530,120,540,95,'Đăng nhập admin, lưu admin_role','rect'),('B',530,330,540,120,'role = super_admin?','diamond'),
       ('C',50,590,650,125,'staff: lịch, khách, giao dịch, gói, đánh giá','rect'),('D',900,590,650,125,'super_admin: quyền staff + dịch vụ, nhân viên, voucher, báo cáo','rect')],
       [('A','B',''),('B','C','Không'),('B','D','Có')],h=800)
    flow('15_state','Trạng thái lịch hẹn',[
       ('A',560,125,480,105,'pending / unpaid','ellipse'),('B',560,365,480,105,'confirmed / paid hoặc unpaid','ellipse'),('C',1050,610,450,105,'completed','ellipse'),('D',80,610,450,105,'cancelled','ellipse')],
       [('A','B','Xác nhận / thanh toán'),('A','D','Hủy'),('B','D','Hủy'),('B','C','Hoàn thành')],h=800)
    erd('16_erd_logs','ERD nhật ký và liên hệ',[
      ('customers',620,110,['PK id','email','status']),('chat_logs',100,380,['PK id','FK customer_id','session_id','sender','message']),
      ('email_logs',1120,380,['PK id','customer_id','to_email','subject','status']),('contact_messages',100,790,['PK id','full_name','email','message']),('subscribers',1120,790,['PK id','email (UNIQUE)'])],
      [('customers','chat_logs','1 : N'),('customers','email_logs','logic')])
if __name__=='__main__':build()

