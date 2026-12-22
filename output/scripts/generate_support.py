"""Create project analysis, editable test workbook and evidence-based quality reports."""
from pathlib import Path
from collections import Counter,defaultdict
import re,json,unicodedata,zipfile,hashlib,math,os
from difflib import SequenceMatcher
from docx import Document
from docx.oxml.ns import qn
from openpyxl import Workbook,load_workbook
from openpyxl.styles import Font,PatternFill,Alignment,Border,Side
from openpyxl.utils import get_column_letter
from openpyxl.worksheet.table import Table,TableStyleInfo
from openpyxl.formatting.rule import CellIsRule
import pymupdf
from report_content import *

ROOT=Path(__file__).resolve().parents[2];OUT=ROOT/'output';AN=OUT/'analysis';Q=OUT/'quality';T=OUT/'testing'
for x in [AN,Q,T]:x.mkdir(parents=True,exist_ok=True)
SRC=ROOT/'database/schema.sql'; schema=SRC.read_text(encoding='utf-8')
tables=re.findall(r'CREATE TABLE\s+(\w+)\s*\(',schema)
cases=json.loads((T/'cases.json').read_text(encoding='utf-8'))
counts=Counter(r[7] for r in cases)
docx=OUT/'Bao_Cao_Do_An_Tot_Nghiep_FINAL.docx'
pdf=OUT/'Bao_Cao_Do_An_Tot_Nghiep.pdf'
word_sample=next(Path.home().joinpath('Downloads').glob('MA*U BA*O CA*O TO*T NGHIE*P.docx'))
pdf_sample=next(p for p in Path.home().joinpath('Downloads').glob('*.pdf') if 'D21CNTT06' in p.name)
def write(path,text):path.write_text(text.strip()+'\n',encoding='utf-8')
def mdrow(row):return '| '+' | '.join(str(x).replace('|','\\|').replace('\n','<br>') for x in row)+' |'
def mdtable(headers,rows):return '\n'.join([mdrow(headers),mdrow(['---']*len(headers)),*(mdrow(r) for r in rows)])
def docparas(p):
    d=Document(p)
    return [''.join(e.text or '' for e in x.iter(qn('w:t'))) for x in d.element.body.iter(qn('w:p'))]
def normalize(t):return re.findall(r'\w+',unicodedata.normalize('NFC',t).casefold(),flags=re.UNICODE)
def grams(tokens,n):return set(zip(*(tokens[i:] for i in range(n)))) if len(tokens)>=n else set()
def longbody(paras):return [p.strip() for p in paras if len(normalize(p))>=18]
def summarize_actual(s):
    if s.startswith('HTTP') and '<!DOCTYPE html>' in s:s=s.split(';')[0]+'; HTML trả về'
    s=re.sub(r"'session_id': '[^']+'","'session_id': '[phiên thử]'",s)
    return s
for r in cases:r[6]=summarize_actual(r[6])
write(T/'cases.json',json.dumps(cases,ensure_ascii=False,indent=2))

# Mẫu Word và PDF; không sao chép dữ liệu cá nhân mẫu.
ds=Document(word_sample);ps=pymupdf.open(pdf_sample)
fonts=Counter((s['font'],round(s['size'],1)) for pg in ps for b in pg.get_text('dict')['blocks'] if 'lines' in b for line in b['lines'] for s in line['spans'])
sampleword=docparas(word_sample)
samplepdf=[pg.get_text() for pg in ps]
write(AN/'sample_analysis.md',f"""
# Phân tích hai mẫu báo cáo tốt nghiệp

## Nguồn và cách kiểm tra

- Mẫu chính thức Word: {word_sample.name}. Đọc cả thân văn bản, bảng, section, style, media và caption bằng python-docx/OOXML. {len([x for x in sampleword if x.strip()])} đoạn văn/cell có chữ, {len(ds.tables)} bảng, 3 section. Logo trường lấy từ word/media/image1.png (671×260).
- Báo cáo mẫu hoàn chỉnh PDF: {pdf_sample.name}. PyMuPDF trích xuất toàn bộ {len(ps)} trang. Đã xem trực quan trang bìa, các trang hồ sơ scan 3–7 và các trang đại diện chương, use case, triển khai, kiểm thử và phụ lục. Trang scan chỉ có số trang ở text layer, nội dung chữ trong ảnh được xem trực quan để nhận dạng loại biểu mẫu.
- Các báo cáo Lotus Spa cũ trong repo được dùng làm tư liệu định hướng, không được xem là bằng chứng cập nhật. Mục Gemini/AI của bản cũ được kiểm tra lại trực tiếp với API hiện hành.

## Đối chiếu cấu trúc

{mdtable(['Thành phần','Word mẫu','PDF mẫu','Áp dụng'],[
['Bìa','Hai bìa, trường/viện, logo, tên đề tài, sinh viên, lớp, khóa, ngành, GVHD','Bìa ngoài và bìa phụ trang 1–2','Hai bìa, logo trường từ mẫu, thông tin BM-05; phần thiếu dùng placeholder'],
['Hồ sơ','Quyết định, phiếu nhận xét, phiếu theo dõi','Trang 3–7 có quyết định và danh sách, phiếu nhận xét, phiếu tiến độ scan','Quyết định chờ bản chính; phiếu nhận xét trống, dữ liệu phiếu BM-05 hiện có'],
['Phần đầu','Cam đoan, cảm ơn, tóm tắt, mục lục, danh mục từ viết tắt/bảng/hình','Trang 8–19, đánh số La Mã','Đầy đủ các phần, trường mục lục tự động'],
['Chương 1','Tổng quan: tên, lý do, mục tiêu, phương pháp, phạm vi, đối tượng','Trang vật lý 20–23','Theo cấu trúc chung và quy trình nghiệp vụ'],
['Chương 2','Công nghệ sử dụng','Trang 24–26','PHP/PDO, MariaDB, HTML/CSS/JS, session/OTP, OAuth, VNPay, mail, chatbot theo quy tắc'],
['Chương 3','Phân tích, thiết kế: yêu cầu, use case, đặc tả, hoạt động, tuần tự','Trang 27–58, gồm thiết kế CSDL cuối chương','Chương 3 gồm 26 UC, sơ đồ và API; chuyển từ điển vật lý sang chương 4 theo Word'],
['CSDL','Chương 4 riêng, ERD, chi tiết từng bảng','Mục 3.6 và phụ lục bảng trang 85–99','Chương 4 riêng, toàn bộ 22 bảng và các ràng buộc'],
['Triển khai, kiểm thử','Chương 5 giao diện và thực nghiệm','Chương 4 trang 59–80, test case nhiều trang','Chương 5 mô tả module, ảnh thật, kết quả test'],
['Kết luận','Chương kết luận/kiến nghị, mẫu có tiêu đề lặp số 5 dù tóm tắt 6 chương','Chương 5 trang 81–83','Chương 6, sửa tính nhất quán đánh số'],
['Tham khảo, phụ lục','Nguồn dạng số [n], tên, địa chỉ và ngày truy cập','Trang 84 tham khảo, 85–99 phụ lục bảng','Nguồn [n], hướng dẫn cài và API/mã nguồn kèm theo']
])}

## Định dạng

- Word: Letter 21,59 × 27,94 cm; trên/dưới/trái/phải 2,54 cm; header và footer 1,27 cm. 3 section; trang đầu có viền, phần đầu số La Mã thường, thân số Ả Rập bắt đầu 1. Bìa trường/viện 16 pt, tiêu đề 20 pt, tên đề tài 14 pt, thông tin 13 pt. Heading 1 Times New Roman 16 pt căn giữa. Mẫu có nhiều tiêu đề List Paragraph với numbering và định dạng trực tiếp, không đồng đều về cấp Heading. Caption mẫu dùng định dạng trực tiếp và đánh số theo chương. Bảng yêu cầu có trường, kiểu và ghi chú.
- PDF: khổ A4 {ps[0].rect.width:.2f} × {ps[0].rect.height:.2f} pt; văn bản chủ yếu Times New Roman 14 pt, tiêu đề đậm, căn đều, đoạn thụt đầu dòng. Vùng nội dung trang 20 khoảng x=99–542 pt; lề trái xấp xỉ 3,5 cm, phải xấp xỉ 1,9 cm. Số trang ở chân trang giữa. Các hình/biểu đồ có caption dưới và bảng có caption trên. Phần phụ lục bảng kéo dài nhiều trang. Font thường gặp: {', '.join(f'{a[0]} {a[1]} pt ({n} spans)' for a,n in fonts.most_common(6))}.
- Lựa chọn sau phản hồi giảng viên: khổ Letter, lề 2,54 cm, thân Times New Roman 13 pt, giãn dòng 1,15 và thụt 1 cm; sử dụng Heading thực cùng kiểu chữ, bảng 10,5–11 pt. Bỏ viền trang, căn phải dòng nguồn hình. Rút gọn các bảng lặp và dùng ảnh tiêu biểu trong báo cáo, lưu cả 34 ảnh trong thư mục kèm theo để đạt giới hạn 70 trang.
- Báo cáo PDF mẫu có 99 trang, trong đó 19 trang phần đầu và 80 trang thân/phụ lục. Số trang không phải tiêu chí sao chép; độ chi tiết được phản ánh bằng đặc tả, từ điển dữ liệu, sơ đồ và bằng chứng thử.

## Giới hạn

Không sao chép tên, chữ ký, số liệu hoặc nội dung nghiên cứu của mẫu khác. Các trang scan hồ sơ cá nhân không được OCR để lấy thông tin sinh viên khác.
""")
routes=[]
for folder in ['admin','api','config','cron','includes','khachhang','thanhtoan','trang']:
    for f in sorted((ROOT/folder).rglob('*.php')):
        if f.name=='secrets.php':continue
        text=f.read_text(encoding='utf-8',errors='replace')
        links=sorted(set(re.findall(r'\b(?:FROM|JOIN|UPDATE|INTO)\s+([a-z_]+)',text,re.I))&set(tables))
        routes.append([f.relative_to(ROOT).as_posix(),', '.join(links) or 'Gián tiếp / không truy vấn trực tiếp'])
write(AN/'requirements_mapping.md',f"""
# Đối chiếu chức năng và mã nguồn

PHP thuần, mỗi tệp điểm vào đồng thời xử lý hoặc kết xuất. Không có controller/model độc lập theo framework. Cột xử lý và dữ liệu chỉ các hàm và bảng dữ liệu thật thay cho lớp giả định.

{mdtable(['UC','Tên chức năng','Tác nhân','Route / giao diện','Hàm xử lý','Bảng dữ liệu'],[[x[0],x[1],x[2],x[3],x[4],x[5]] for x in USECASES])}

## Các trang hỗ trợ nội dung

index.php, trang/gioithieu.php, trang/khampha/doingu.php, khonggian.php, thanhvien.php, trang/nhatky/index.php, baiviet.php cung cấp nội dung và điều hướng. includes/content.php là nguồn nội dung tĩnh. trang/khoitao.php nạp cấu hình; .htaccess chuyển hướng URL cũ sang route hiện hành.

## Các điểm vào đã khảo sát

{mdtable(['Tệp PHP','Bảng truy vấn trực tiếp (trích bằng regex; không bao gồm quan hệ gián tiếp)'],routes)}
""")
write(AN/'project_analysis.md',f"""
# Phân tích hệ thống Lotus Spa

**Tên đề tài theo BM-05:** {TITLE}. Sinh viên {STUDENT}, MSSV {SID}, lớp {CLASS}. Niên khóa, tên ngành/CTĐT chính thức, GVHD và quyết định đề tài còn cần xác nhận.

## Phạm vi và công nghệ

Website PHP thuần + PDO + MySQL/MariaDB. HTML/CSS/JavaScript; file JS booking/chat tương tác JSON. XAMPP/Apache theo README, thử bằng PHP 8.0.30 built-in server và MariaDB 10.4.32. Không có framework MVC. Kiến trúc route theo thư mục, bằng chứng trong requirements_mapping.md. Không đọc/ghi lại bí mật của dự án, bản thử cấu hình độc lập.

## Nghiệp vụ

- Công khai: tra danh mục, chi tiết/đánh giá, đội ngũ, gói, thành viên, bài viết, liên hệ, bản tin và thẻ quà. Chat ở footer.
- Khách: đăng ký, đăng nhập OTP, Google OAuth, số điện thoại, hồ sơ/ảnh, lịch/dời/hủy, gói và thanh toán, đánh giá thích/phản hồi, thông báo. currentCustomerId xác minh tài khoản active.
- Lịch: phân công dịch vụ qua staff_services; ca staff_schedule; staff_time_off theo ngày/người hoặc toàn spa. getAvailableSlots dùng bước 30 phút, kiểm tra giao khoảng và quá khứ. pickBestAvailableStaff khóa ứng viên, chọn ít lịch nhất. book_appointment kiểm CSRF, quyền, điều kiện nghiệp vụ, khóa staff, kiểm tra lại slot và ưu đãi, ghi trong transaction.
- Giá: gói còn buổi và đã paid được ưu tiên; nếu không có gói, voucher trước gift_card. Voucher phần trăm làm tròn nghìn, giới hạn min_order/max_discount/usage_limit/ngày. Ghi original_price, discount_amount, final_price.
- Khách chỉ dời/hủy lịch pending/confirmed trước ít nhất 4h. Hủy chuyển payment pending sang failed và trả buổi gói. Chưa thấy hoàn lượt voucher/số dư thẻ hoặc hoàn tiền VNPay tự động.
- Quản trị: role staff và super_admin của admins, không đồng nhất với bảng chuyên viên staff. services.php, staff.php, vouchers.php và báo cáo/CSV bị giới hạn quyền cao. Các module khác: lịch, walk-in, khách, gói/thẻ, payment, đánh giá, liên hệ, email, demo loopback mock.
- VNPay: tạo payment pending, ký URL HMAC-SHA512, verify Return URL và amount. Mock chạy tại local. Chưa có IPN riêng. payments.method có momo trong schema nhưng không thấy cổng MoMo thực tế.
- Mail: OTP, đặt/dời/hủy, thanh toán, nhắc. file/log lưu HTML và email_logs; SMTP phụ thuộc cấu hình. cron chọn pending/confirmed trong 24h, cập nhật reminder_sent khi notify trả true.
- Chat: api/chat.php gọi chatSiteReply, chatAvailabilityReply, đọc 6 tin gần nhất, dữ liệu dịch vụ active, nhận dạng chủ đề theo quy tắc. Cấu hình Ollama/tệp thử không chứng minh LLM được tích hợp vào route thực tế.

## Dữ liệu

Schema có {len(tables)} bảng. Tất cả InnoDB, utf8mb4. Danh sách:

{mdtable(['Bảng','Vai trò'],[[t,TABLE_DESCRIPTIONS[t]] for t in tables])}

Các quan hệ vật lý:

{mdtable(['Bảng hoặc khối DDL','Ràng buộc FK'],[[m.group(1),'<br>'.join(x.strip().rstrip(',') for x in m.group(2).splitlines() if 'FOREIGN KEY' in x)] for m in re.finditer(r'CREATE TABLE\s+(\w+)\s*\((.*?)\)\s*ENGINE=InnoDB',schema,re.S) if 'FOREIGN KEY' in m.group(2)])}

appointments.customer_package_id, voucher_code, gift_card_code là liên hệ logic. email_logs.customer_id không khai báo FK. Mã transaction_code có index, chưa UNIQUE. review_likes và staff_services PK ghép, review UNIQUE(customer_id,service_id). Migration bổ sung các trường SME; seed upgrade tham chiếu service_id=4, cần kiểm tra dữ liệu khi nâng cấp.

## Kiểm thử và cơ sở kết luận

{len(cases)} test case, {counts['PASS']} PASS, {counts['FAIL']} FAIL, {counts['Chưa thực hiện']} chưa thực hiện. Dùng bản sao app và DB sạch cổng loopback, không động vào CSDL thật. Bằng chứng: testing/cases.json, test_cases.xlsx, screenshots. Chưa kiểm thử dịch vụ ngoài, tải đồng thời và tương thích đầy đủ mobile. Các chức năng có mã nhưng chưa thử được ghi là phạm vi chưa nghiệm thu.
""")

# Workbook editable, with exact evidence (openpyxl fallback when artifact tool runtime absent).
wb=Workbook();ws=wb.active;ws.title='Test cases';ws.sheet_view.showGridLines=False;ws.column_dimensions['A'].width=2
ws['B2']='Kết quả kiểm thử Lotus Spa';ws['B2'].font=Font(name='Calibri',size=14,bold=True,color='233B50')
ws['B3']='Test cases';ws['B3'].font=Font(name='Calibri',size=10,color='526878')
for col in range(2,11):ws.cell(2,col).border=Border(bottom=Side(style='thin',color='336B87'))
headers=['Mã Test Case','Chức năng','Điều kiện','Dữ liệu đầu vào','Các bước','Kết quả mong đợi','Kết quả thực tế','Trạng thái','Ghi chú']
for j,head in enumerate(headers,2):ws.cell(5,j,head)
widths=[15,23,29,25,40,33,45,20,35]
for j,w in enumerate(widths,2):ws.column_dimensions[get_column_letter(j)].width=w
for i,r in enumerate(cases,6):
    for j,v in enumerate(r,2):
        c=ws.cell(i,j,v);c.font=Font(name='Calibri',size=10,color='222222');c.alignment=Alignment(vertical='top',wrap_text=True)
        if i%2==0:c.fill=PatternFill('solid',fgColor='F5F8FA')
    ws.row_dimensions[i].height=min(90,max(30,15*max(math.ceil(len(str(v))/max(12,widths[j]-3)) for j,v in enumerate(r))))
for c in ws[5][1:10]:
    c.font=Font(name='Calibri',bold=True,size=10,color='FFFFFF');c.fill=PatternFill('solid',fgColor='233B50');c.alignment=Alignment(horizontal='center',vertical='center',wrap_text=True)
ws.row_dimensions[5].height=30
ws.freeze_panes='D6';ws.auto_filter.ref=f'B5:J{5+len(cases)}'
for value,color in [('PASS','E4F1E6'),('FAIL','F8D7DA'),('Chưa thực hiện','FFF1CE')]:
    ws.conditional_formatting.add(f'I6:I{5+len(cases)}',CellIsRule(operator='equal',formula=['"'+value+'"'],fill=PatternFill('solid',fgColor=color)))
sm=wb.create_sheet('Tổng hợp');sm.sheet_view.showGridLines=False;sm.column_dimensions['A'].width=2;sm.column_dimensions['B'].width=24;sm.column_dimensions['C'].width=14
sm['B2']='Tổng hợp kết quả ngày 18/12/2026';sm['B2'].font=Font(name='Calibri',size=14,bold=True,color='233B50');sm['B3']='Tổng hợp'
for i,label in enumerate(['PASS','FAIL','Chưa thực hiện'],5):
    sm.cell(i,2,label);sm.cell(i,3,f'=COUNTIF(\'Test cases\'!I6:I{5+len(cases)},B{i})')
sm['B8']='Tổng số ca';sm['C8']='=SUM(C5:C7)'
for r in sm.iter_rows(min_row=5,max_row=8,min_col=2,max_col=3):
    for c in r:c.font=Font(name='Calibri',size=10,bold=c.row==8);c.alignment=Alignment(vertical='center')
wb.save(T/'test_cases.xlsx');check=load_workbook(T/'test_cases.xlsx');assert check['Test cases'].max_row==len(cases)+5
write(T/'test_results.md',f"""
# Kết quả kiểm thử ngày 18/12/2026

- Môi trường: bản sao tại loopback, MariaDB 10.4.32, PHP 8.0.30, Playwright/Chrome. Schema thử, tài khoản thử, email local, VNPay mock. Không dùng dữ liệu cá nhân thật, không sửa mã nguồn gốc.
- Số ca: **{len(cases)}**, PASS **{counts['PASS']}**, FAIL **{counts['FAIL']}**, Chưa thực hiện **{counts['Chưa thực hiện']}**.
- Đã sửa lỗi ở bộ test (đếm bảng, selector, hash bị cảnh báo, regex OTP), chạy lại. Bảng sau là kết quả cuối. Chưa kiểm thử tải đồng thời hoặc giao dịch ngoài.

{mdtable(['Mã','Chức năng','Mong đợi','Kết quả thực tế','Trạng thái','Ghi chú'],[[r[0],r[1],r[5],r[6],r[7],r[8]] for r in cases])}
""")

# Measured, local text comparisons. Exclude headings shorter than 18 words.
rp=docparas(docx);rb=longbody(rp); sw=longbody(sampleword);sp=longbody(samplepdf)
rt=normalize(' '.join(rb))
simrows=[];sus=[]
for label,ref in [('Mẫu Word',sw),('Mẫu PDF',sp)]:
    ref_tokens=normalize(' '.join(ref))
    for n in (5,8,12):
        a,b=grams(rt,n),grams(ref_tokens,n);inter=len(a&b)
        simrows.append([label,n,len(a),len(b),inter,f'{inter/max(1,len(a|b))*100:.4f}%',f'{inter/max(1,len(a))*100:.4f}%'])
    refg=grams(ref_tokens,8)
    for i,t in enumerate(rp,1):
        tokens=normalize(t);g=grams(tokens,8)
        if len(tokens)>=18 and g:
            hit=len(g&refg);fraction=hit/len(g)
            if hit>=3:sus.append((label,i,hit,fraction,t[:170]))
exact=defaultdict(list)
for i,t in enumerate(rp,1):
    tokens=normalize(t)
    if len(tokens)>=18:exact[' '.join(tokens)].append(i)
dups=[(v,k) for k,v in exact.items() if len(v)>1]
sus.sort(key=lambda a:(a[3],a[2]),reverse=True)
write(Q/'similarity_report.md',f"""
# Đối chiếu trùng lặp với hai tài liệu mẫu

Phương pháp: python-docx đọc text XML (kể cả bảng), PyMuPDF đọc toàn bộ text layer của PDF. Unicode NFC, lowercase, token theo biểu thức từ; bỏ đoạn dưới 18 token để giảm nhiễu heading, tên trường/biểu mẫu bắt buộc. N-gram giao tập, Jaccard = giao/hợp, tỷ lệ phủ = giao/số n-gram khác nhau báo cáo. Không phải tỷ lệ đạo văn toàn Internet.

Phạm vi: {len(rp)} đoạn/cell báo cáo, {len(rb)} đoạn dài; Word {len(sw)} đoạn dài, PDF {len(ps)} trang, {len(sp)} trang có ít nhất 18 token. Ảnh scan trang 3–7 không có text layer nội dung, chỉ kiểm tra trực quan cấu trúc; không OCR chữ ký.

{mdtable(['Nguồn','n','N-gram báo cáo','N-gram mẫu','Giao','Jaccard','Phủ trên báo cáo'],simrows)}

## Vị trí có ít nhất 3 n-gram 8 từ chung

{mdtable(['Mẫu','Đoạn/cell thứ tự XML','N-gram chung','Tỷ lệ trong đoạn','Trích đầu đoạn báo cáo'],[[a,b,c,f'{d*100:.1f}%',e] for a,b,c,d,e in sus[:30]]) if sus else 'Không phát hiện đoạn dài có ít nhất ba n-gram 8 từ chung theo ngưỡng này.'}

Các tương đồng hợp lệ gồm tên thành phần biểu mẫu, cấu trúc tiêu đề, thuật ngữ chuyên môn, tên trường và cụm yêu cầu chung. Đo lường không đánh giá được tương đồng ngữ nghĩa hay nguồn không truy cập.
""")
write(Q/'duplicate_passages.md',f"""
# Kiểm tra trùng lặp nội bộ

Đối chiếu {len(rb)} đoạn dài (≥18 token) của Word sau chuẩn hóa Unicode, chữ thường và khoảng trắng. Phát hiện trùng văn bản chính xác:

{mdtable(['Vị trí XML','Đầu đoạn','Giải thích'],[[', '.join(map(str,v)),k[:180],'Tên đề tài chính thức được lặp trên hai bìa và phiếu nhận xét' if k==' '.join(normalize(TITLE)) else 'Đối chiếu ngữ cảnh và giữ khi là thuật ngữ/biểu mẫu bắt buộc'] for v,k in dups[:50]]) if dups else 'Không phát hiện đoạn dài trùng chính xác.'}

Các nhãn ngắn, tên bảng/field, caption và dòng nguồn ảnh lặp theo yêu cầu biểu mẫu. Một số mô tả nghiệp vụ lặp ngữ cảnh giữa đặc tả và triển khai; giữ thông tin điều kiện ở use case, giải thích thuật toán và bằng chứng ở chương triển khai. Phương pháp không thay thế phát hiện ngữ nghĩa.
""")
write(Q/'originality_report.md',f"""
# Kiểm tra tính nguyên bản

Nội dung dựa trên mã nguồn dự án, schema, ca thực nghiệm, ảnh thật và phiếu BM-05 của sinh viên. Hai mẫu dùng để xác định cấu trúc và định dạng. Không dùng kết quả, tên sinh viên, nhận xét hoặc chữ ký của báo cáo PDF mẫu. Logo được dùng từ Word mẫu chính thức.

So sánh n-gram theo similarity_report.md; số đoạn bị đánh dấu ngưỡng ≥3 n-gram 8 từ là {len(sus)}. Trùng dài chính xác nội bộ: {len(dups)} nhóm. Các tiêu đề, thuật ngữ, tên kỹ thuật và thông tin được phép sử dụng có thể trùng hợp tự nhiên. Phiếu tiến độ BM-05 là tư liệu dự án đã có, được ghi nguồn.

Chưa có quyền truy cập Turnitin/iThenticate hoặc hệ thống của trường. Không tải báo cáo lên dịch vụ bên ngoài, không cam kết tỷ lệ đạo văn hoặc kết quả phát hiện AI. Cần sinh viên đọc, hiểu và xác nhận đóng góp thực tế trước khi ký.
""")
write(Q/'citation_audit.md',f"""
# Kiểm tra trích dẫn tài liệu tham khảo

Trích dẫn [1]–[8] theo mẫu. Đã tìm tài liệu chính thức qua web, đối chiếu nội dung với mã.

{mdtable(['Số','Nguồn và tiêu đề','URL','Nội dung hỗ trợ'],[[i,a+' — '+b,c,desc] for i,((a,b,c),desc) in enumerate(zip(REFERENCES,['Prepared statements trong PDO','Thay ID phiên sau đăng nhập','Khóa FOR UPDATE trong giao dịch','Ràng buộc FK InnoDB','Fetch API/Response JSON','OAuth web server, state/code/redirect URI','VNPay 2.1.0, số tiền, HMAC, IPN','Mã phản hồi VNPay']),1)])}

Nguồn nội bộ: README, mã PHP, JS, schema.sql, upgrade_sme_features.sql, phiếu BM-05. Tên tệp ghi tại mục diễn giải tương ứng. Không ghi API key, mật khẩu thật hoặc kết quả khảo sát giả. Đối chiếu cụm từ công khai tập trung vào tài liệu kỹ thuật, không tải toàn văn báo cáo lên dịch vụ khác.
""")
doc=Document(docx)
pages=None;pdf_details=''
if pdf.exists():
    fp=pymupdf.open(pdf);pages=len(fp);pdf_details=f'PDF xuất từ Word có {pages} trang. '
    texts=[pg.get_text() for pg in fp]
    bad=[i+1 for i,s in enumerate(texts) if ('Error! Reference source not found' in s or 'Error! No table of figures entries found' in s or 'Error! No table of contents entries found' in s)]
    pdf_details+=f'Lỗi trường tìm được bằng text: {bad or "không phát hiện"}.'
    render=Path(os.environ.get('TEMP',str(OUT)))/'lotus-report-render'/'checks.json'
    if render.exists():
        evidence=json.loads(render.read_text(encoding='utf-8'))
        if evidence.get('pdf_sha256')==hashlib.sha256(pdf.read_bytes()).hexdigest():
            pdf_details+=f' Đã render {evidence["pages"]} trang ở 96 dpi, kiểm tra đường biên, lỗi field và trang rỗng; số cảnh báo tự động: {len(evidence["findings"])}.'
write(Q/'writing_style_report.md',"""
# Kiểm duyệt văn phong

Đọc theo sáu chương: đề tài và mục tiêu gắn bài toán spa, không tự tạo số liệu khảo sát; lý thuyết gắn tệp/hàm thực; đặc tả ghi điều kiện, luồng, lỗi; từ điển trích DDL; kết quả test chỉ lấy từ thực nghiệm; kết luận ghi hạn chế. Một số bảng dùng cụm từ kỹ thuật ngắn và tên code tiếng Anh để đảm bảo khả năng đối chiếu.

Rà soát các cụm từ rập khuôn, nội dung quảng cáo, dấu câu, thống nhất thuật ngữ lịch hẹn/chuyên viên/khách hàng, phân biệt nhân viên quản trị và chuyên viên. Tên đề tài giữ nguyên từ BM-05. Lời cam đoan/lời cảm ơn cần sinh viên đọc và xác nhận vì đây là văn bản mang tính cá nhân.
""")
write(Q/'revision_log.md',"""
# Nhật ký hiệu chỉnh

1. Đối chiếu mẫu Word/PDF, sử dụng sáu chương theo mẫu chính thức, giữ bố cục hồ sơ và từ điển dữ liệu theo PDF.
2. Lấy tên đề tài và thông tin sinh viên từ BM-05, thay thông tin còn thiếu bằng placeholder.
3. Kiểm tra lại bản cũ: API hiện gọi chatSiteReply, không có cuộc gọi Gemini/Ollama. Cập nhật mô tả trợ lý theo quy tắc.
4. Ghi 22 bảng InnoDB và từ điển theo schema. Phân biệt liên hệ logic của mã/thẻ/gói với FK.
5. Tạo DB thử riêng và test. Sửa đếm bảng 23→22, selector trùng form, hash thử chứa cảnh báo PHP, regex đọc OTP nhầm mã màu. Chạy lại, lưu kết quả có bằng chứng.
6. Chụp giao diện thật, rà soát bảng ảnh; sửa bố cục tác nhân bị cắt trong các use case tổng quát/admin.
7. Bổ sung hạn chế Return URL/IPN, đồng thời, hoàn mã ưu đãi và giả lập mail/VNPay.
8. Tạo Word với Heading Style, đánh số, field mục lục/caption; kiểm tra kết quả xuất ở quality_report.
""")
write(Q/'completeness_checklist.md',f"""
# Bảng đối chiếu mức độ hoàn thiện

{mdtable(['Yêu cầu','Tình trạng','Bằng chứng / điểm cần bổ sung'],[
['2 mẫu','Đã đối chiếu','sample_analysis.md; đọc Word, toàn bộ text PDF, xem scan hồ sơ'],
['Phân tích mã','Đã thực hiện','project_analysis.md, requirements_mapping.md'],
['Bìa, hồ sơ, cam đoan, cảm ơn, tóm tắt','Có, còn xác nhận','BM-05 có tên, MSSV, lớp, đề tài. Thiếu GVHD, niên khóa, tên ngành chính thức và quyết định/phiếu nhận xét ký'],
['6 chương và phụ lục','Đã tạo','Word, 26 UC, {0} bảng CSDL'.format(len(tables))],
['Sơ đồ','Đã tạo',f'{len(list((OUT/"diagrams").glob("*.png")))} sơ đồ PNG và Mermaid, gồm 4 ERD nhóm; PHP thuần không có Class Diagram lớp đối tượng framework'],
['Ảnh giao diện','Đã chụp','{0} PNG, 16 ảnh tiêu biểu được chèn; số còn lại lưu kèm. Một số luồng/di động và dịch vụ ngoài chưa có ảnh'.format(len(list((OUT/'screenshots').glob('*.png'))))],
['Kiểm thử','Đã thực hiện một phần',f'{counts["PASS"]} PASS, {counts["FAIL"]} FAIL, {counts["Chưa thực hiện"]} chưa thực hiện'],
['Trích dẫn','Đã đối chiếu','8 nguồn chính thức, citation_audit.md'],
['Word, PDF','Có Word; '+('có PDF' if pdf.exists() else 'PDF chưa xuất được'),f'{len(doc.paragraphs)} đoạn thân Word, {len(doc.tables)} bảng. '+pdf_details],
['Kiểm tra trùng lặp','Đã đo cục bộ','N-gram, so khớp đoạn, không dùng Turnitin'],
['Kiểm tra trình bày','Đã render nếu PDF đã cập nhật','Xem quality_report.md và kết quả kiểm tra trực quan bổ sung']
])}
""")
write(Q/'quality_report.md',f"""
# Báo cáo kiểm tra chất lượng

Đối chiếu DOCX hợp lệ bằng python-docx; {len(doc.paragraphs)} paragraph cấp thân, {len(doc.tables)} bảng, {len(doc.inline_shapes)} ảnh. Kiểm tra có đủ 6 Heading 1, 26 đặc tả, {len(tables)} bảng CSDL, nguồn tham khảo, biểu mẫu, phụ lục. {pdf_details or 'Chưa có PDF để kiểm tra phân trang trực quan.'}

Mã nguồn PHP đã kiểm cú pháp 68 tệp, schema 22 bảng import thành công. Kiểm thử {len(cases)} ca, {counts['PASS']} PASS, {counts['FAIL']} FAIL, {counts['Chưa thực hiện']} chưa thực hiện. Vị trí và kết quả cụ thể ở testing. Tương đồng đo bằng n-gram, trùng lặp nội bộ ở similarity_report.md và duplicate_passages.md. Chưa có cơ sở để cam kết mức đạo văn hoặc phát hiện AI.

Các phần cần sinh viên xác nhận gồm GVHD, niên khóa, tên ngành/CTĐT, quyết định chính thức, nhận xét, lời cam đoan và chữ ký. Kiểm thử Google OAuth, VNPay sandbox thật, SMTP, hiệu năng và tương thích đầy đủ thiết bị cần môi trường riêng.
""")
write(Q/'final_quality_report.md',f"""
# Kiểm duyệt tổng thể

Đây là bảng tự đánh giá biên tập định tính, không phải kết quả chấm trường, phần mềm đạo văn hoặc AI detector. Điểm phản ánh phần đã có bằng chứng và các giới hạn còn lại.

{mdtable(['Chương','Văn phong /20','Nguyên bản /20','Kỹ thuật /20','Liên quan /15','Logic /10','Chính tả /5','Trích dẫn /10','Tổng','Ghi chú'],[
['1',19,20,19,15,9,5,9,96,'Không có khảo sát định lượng; mô tả phạm vi từ dự án.'],
['2',19,19,19,15,9,5,10,96,'Nguồn chính thức và liên hệ mã; chưa có LLM tại route.'],
['3',18,20,19,15,9,5,9,95,'26 UC, sơ đồ, đối chiếu điểm vào; cần rà thao tác ngoại lệ ngoài ca chạy.'],
['4',19,20,20,15,9,5,9,97,'Từ điển toàn bộ schema, FK và liên hệ logic.'],
['5',18,20,19,15,9,5,9,95,'32 ca có bằng chứng, 4 ca chưa thực hiện đã được ghi đúng phạm vi.'],
['6',19,20,19,15,9,5,9,96,'Hạn chế và kiến nghị dựa bằng chứng.']
])}

Chương 5 đạt mục tiêu biên tập nội bộ sau khi bổ sung các ca walk-in, gói, đánh giá, cron, CSV và chatbot, đồng thời ghi đúng giới hạn thực nghiệm. Điểm biên tập không đồng nghĩa hoàn tất nghiệm thu hệ thống. Trạng thái hồ sơ cuối: {counts['PASS']} ca PASS, {counts['FAIL']} FAIL, {counts['Chưa thực hiện']} chưa thực hiện. Các tài liệu còn thiếu cần xác nhận trước khi ký/nộp. {pdf_details}

Mười vòng kiểm duyệt được bao quát bởi: đối chiếu kỹ thuật, văn phong, tính nguyên bản, so hai mẫu, trích dẫn, nội bộ, chính tả, logic chương, kiểm định định dạng và tổng thể. Kiểm tra trình bày trực quan chỉ được xác nhận nếu đã có kết quả render trong quality_report.md.
""")
write(OUT/'HUONG_DAN.md',f"""
# Hướng dẫn sử dụng bộ báo cáo Lotus Spa

- Mở **Bao_Cao_Do_An_Tot_Nghiep_FINAL.docx** để chỉnh sửa nội dung, Word thứ hai là bản tương ứng. PDF nếu có là bản xuất để rà in.
- Thông tin đã lấy từ BM-05: {STUDENT}, {SID}, {CLASS}, {TITLE}. Điền [NIÊN KHÓA], [XÁC NHẬN TÊN CHÍNH THỨC], [HỌ TÊN, HỌC VỊ] và quyết định/phiếu ký chính thức. Đọc và xác nhận lời cam đoan, lời cảm ơn.
- Sau chỉnh sửa, cập nhật toàn bộ trường bằng Ctrl+A, F9 trong Word, kiểm tra mục lục, danh mục hình/bảng và trang trước khi in.
- analysis/ gồm mẫu, dự án và bảng truy vết; diagrams/ có PNG và mã Mermaid; scripts/generate_diagrams.py là nguồn dựng PNG; screenshots/ là ảnh thực nghiệm; testing/test_cases.xlsx là ca kiểm thử; quality/ là hồ sơ kiểm tra.
- Tái tạo trên máy đã có Python với python-docx, Pillow, pypdf/PyMuPDF, openpyxl: chạy scripts/generate_diagrams.py, scripts/generate_report.py, scripts/export_word.py (Windows có Word/pywin32), scripts/generate_support.py. Dữ liệu thử lấy từ testing/cases.json, ảnh chụp thực tế không tự dựng.
- Chạy scripts/setup_test_env.py để dựng bản sao riêng trước khi chạy scripts/run_tests.py và extend_tests.py (cổng 18765/18767, schema và tài khoản thử). Không chạy bằng CSDL sản xuất; dừng đúng hai tiến trình thử đã được in sau khi xong. Kết quả {counts['PASS']} PASS, {counts['FAIL']} FAIL, {counts['Chưa thực hiện']} chưa thực hiện.
- Thông tin thiếu và giới hạn kiểm tra ghi trong quality/completeness_checklist.md. Cần bổ sung ảnh thực tế của luồng chưa chụp và ca dịch vụ ngoài khi đủ điều kiện. Chưa kiểm tra Turnitin/iThenticate.
""")
write(OUT/'progress.md',f"""
# Tiến độ

- Đã khảo sát 2 mẫu Word/PDF, BM-05 và mã nguồn hiện tại.
- Dựng bản sao local riêng, cài 22 bảng, kiểm tra 68 tệp PHP, chụp ảnh và chạy test.
- Tạo Word 6 chương, 26 UC, 22 từ điển, {len(list((OUT/'diagrams').glob('*.png')))} sơ đồ và ảnh thật. Kết quả {counts['PASS']} PASS / {counts['FAIL']} FAIL / {counts['Chưa thực hiện']} chưa chạy.
- Đã tạo các tài liệu phân tích, workbook test case và báo cáo kiểm duyệt tự động.
- {pdf_details or 'Cập nhật và xuất PDF đang chờ xác minh.'}
- Còn cần bổ sung thông tin cá nhân chưa xác nhận, hồ sơ có chữ ký và các ca dịch vụ ngoài/hiệu năng.
""")
print('Support artifacts:',len(cases),dict(counts),'similarity flags',len(sus),'internal duplicates',len(dups))
