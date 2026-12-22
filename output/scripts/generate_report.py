"""Build the editable Lotus Spa report from source schema and verified evidence."""
import json, re, shutil, collections, zipfile, os
from pathlib import Path
from docx import Document
from docx.shared import Pt, Cm, Inches, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH as A
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.enum.style import WD_STYLE_TYPE
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from PIL import Image
from report_content import *

ROOT=Path(__file__).resolve().parents[2]
OUT=ROOT/'output'
TEMPLATE=next(Path.home().joinpath('Downloads').glob('MA*U BA*O CA*O TO*T NGHIE*P.docx'),None)
SCHEMA=(ROOT/'database/schema.sql').read_text(encoding='utf-8')
TABLES={m.group(1):m.group(2) for m in re.finditer(r'CREATE TABLE\s+(\w+)\s*\((.*?)\)\s*ENGINE=InnoDB',SCHEMA,re.S)}
CASES=json.loads((OUT/'testing'/'cases.json').read_text(encoding='utf-8'))
for case in CASES:
    if case[6].startswith('HTTP') and '<!DOCTYPE html>' in case[6]:
        case[6]=case[6].split(';')[0]+'; HTML trả về'
    case[6]=re.sub(r"'session_id': '[^']+'","'session_id': '[phiên thử]'",case[6])
COUNTS=collections.Counter(r[7] for r in CASES)
D=Document()

def el(tag,attrs=None):
    e=OxmlElement(tag)
    for k,v in (attrs or {}).items(): e.set(qn(k),str(v))
    return e

def font(run,size=None,bold=None,italic=None):
    run.font.name='Times New Roman'
    if size: run.font.size=Pt(size)
    if bold is not None: run.bold=bold
    if italic is not None: run.italic=italic
    run.font.color.rgb=RGBColor(0,0,0)
    rf=run._element.get_or_add_rPr().rFonts
    for key in list(rf.attrib):
        if 'theme' in key.lower():del rf.attrib[key]
    for key in ('ascii','hAnsi','eastAsia','cs'):rf.set(qn('w:'+key),'Times New Roman')

def sty(name,size,bold=False,align=A.LEFT,first=0,after=4,line=1.3):
    s=D.styles[name] if name in D.styles else D.styles.add_style(name,WD_STYLE_TYPE.PARAGRAPH)
    s.font.name='Times New Roman'; s.font.size=Pt(size);s.font.bold=bold;s.font.color.rgb=RGBColor(0,0,0)
    rf=s.element.get_or_add_rPr().rFonts
    for key in list(rf.attrib):
        if 'theme' in key.lower():del rf.attrib[key]
    for key in ('ascii','hAnsi','eastAsia','cs'):rf.set(qn('w:'+key),'Times New Roman')
    q=s.paragraph_format;q.space_after=Pt(after);q.space_before=Pt(0);q.line_spacing=line;q.first_line_indent=Cm(first);q.alignment=align
    return s

sty('Normal',13,False,A.JUSTIFY,1,3,1.15)
for i in range(1,4):
    s=sty(f'Heading {i}',16 if i==1 else 13,True,A.CENTER if i==1 else A.LEFT,0,3,1.05)
    s.paragraph_format.keep_with_next=True;s.paragraph_format.space_before=Pt(5 if i>1 else 0)
sty('FrontHeading',16,True,A.CENTER,0,8,1.05).paragraph_format.keep_with_next=True
sty('Caption',11.5,False,A.CENTER,0,1,1.0).font.italic=True
sty('FigureSource',10.5,False,A.RIGHT,0,2,1.0).font.italic=True
sty('FigureComment',11.5,False,A.JUSTIFY,.6,3,1.05)
sty('TableBody',11,False,A.LEFT,0,0,1.0)
sty('Cover',14,True,A.CENTER,0,5,1.15)
sty('Code',11,False,A.LEFT,0,0,1.0)
for name in ['TOC 1','TOC 2','TOC 3','Table of Figures']: sty(name,11.5,False,A.LEFT,0,0,1.0)
D.core_properties.title=TITLE;D.core_properties.author=STUDENT
nr=D.part.numbering_part.element
an=el('w:abstractNum',{'w:abstractNumId':90});an.append(el('w:multiLevelType',{'w:val':'multilevel'}))
for i in range(3):
    lv=el('w:lvl',{'w:ilvl':i});lv.append(el('w:start',{'w:val':1}));lv.append(el('w:numFmt',{'w:val':'decimal'}));lv.append(el('w:pStyle',{'w:val':f'Heading{i+1}'}));lv.append(el('w:lvlText',{'w:val':['CHƯƠNG %1.','%1.%2.','%1.%2.%3.'][i]}));lv.append(el('w:suff',{'w:val':'space'}));lv.append(el('w:lvlJc',{'w:val':'left'}));rpr=el('w:rPr');rpr.append(el('w:rFonts',{'w:ascii':'Times New Roman','w:hAnsi':'Times New Roman','w:eastAsia':'Times New Roman','w:cs':'Times New Roman'}));lv.append(rpr);an.append(lv)
nr.append(an);num=el('w:num',{'w:numId':90});num.append(el('w:abstractNumId',{'w:val':90}));nr.append(num)
for i in range(3):
    np=el('w:numPr');np.append(el('w:ilvl',{'w:val':i}));np.append(el('w:numId',{'w:val':90}));D.styles[f'Heading {i+1}'].element.get_or_add_pPr().append(np)

def field(p,instruction,cache=''):
    r=p.add_run();r._r.append(el('w:fldChar',{'w:fldCharType':'begin'}));it=el('w:instrText',{'xml:space':'preserve'});it.text=' '+instruction+' ';r._r.append(it);r._r.append(el('w:fldChar',{'w:fldCharType':'separate'}));t=el('w:t');t.text=cache;r._r.append(t);r._r.append(el('w:fldChar',{'w:fldCharType':'end'}));return r

def setup(sec,fmt=None):
    sec.page_width=Inches(8.5);sec.page_height=Inches(11);sec.top_margin=sec.bottom_margin=sec.left_margin=sec.right_margin=Inches(1);sec.header_distance=sec.footer_distance=Inches(.5)
    sec.footer.is_linked_to_previous=False
    for old in sec._sectPr.findall(qn('w:pgBorders'))+sec._sectPr.findall(qn('w:pgNumType')):sec._sectPr.remove(old)
    sec.footer.paragraphs[0].text=''
    if fmt:
        sec._sectPr.append(el('w:pgNumType',{'w:fmt':fmt,'w:start':1}))
        p=sec.footer.paragraphs[0];p.alignment=A.CENTER;field(p,'PAGE','1')

def p(t='',style='Normal',align=None,size=None,bold=False):
    q=D.add_paragraph(style=style);r=q.add_run(t)
    if size or bold:font(r,size,bold if bold else None)
    if align is not None:q.alignment=align;q.paragraph_format.first_line_indent=Cm(0)
    return q
def prose(*texts):
    for t in texts:p(t)
def front(t,new=True):
    q=p(t,'FrontHeading')
    if new:q.paragraph_format.page_break_before=True
    return q
CH=FIG=TAB=0
def h1(t,first=False):
    global CH,FIG,TAB
    CH+=1;FIG=TAB=0
    q=D.add_heading(t,1)
    for run in q.runs: font(run,16,True)
    if not first:q.paragraph_format.page_break_before=True
    return q
def h2(t):
    q=D.add_heading(t,2)
    for run in q.runs: font(run,13,True)
    return q
def h3(t):
    q=D.add_heading(t,3)
    for run in q.runs: font(run,13,True)
    return q
def cap(kind,title):
    global FIG,TAB
    if kind=='Hình':FIG+=1;n=FIG
    else:TAB+=1;n=TAB
    q=D.add_paragraph(style='Caption');q.paragraph_format.keep_with_next=True
    bid=CH*1000+(500 if kind=='Hình' else 0)+n
    q._p.append(el('w:bookmarkStart',{'w:id':bid,'w:name':f'exhibit_{bid}'}))
    q.add_run(f'{kind} {CH}.');field(q,'SEQ '+kind+(r' \r 1' if n==1 else r' \n'),str(n));q.add_run(': '+title)
    q._p.append(el('w:bookmarkEnd',{'w:id':bid}))
    return f'exhibit_{bid}'
def table(headers,rows,widths=None,title=None,small=False,font_size=None):
    if title:cap('Bảng',title)
    t=D.add_table(rows=1,cols=len(headers));t.style='Table Grid';t.alignment=WD_TABLE_ALIGNMENT.CENTER;t.autofit=False
    margins=el('w:tblCellMar')
    for side in ('top','bottom','left','right'):margins.append(el('w:'+side,{'w:w':'25' if side in ('top','bottom') else '65','w:type':'dxa'}))
    t._tbl.tblPr.append(margins)
    if not widths:widths=[16.4/len(headers)]*len(headers)
    for col,w in zip(t.columns,widths):col.width=Cm(w)
    def fill(row,vals,head=False):
        for i,(c,v) in enumerate(zip(row.cells,vals)):
            c.width=Cm(widths[i]);c.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.TOP
            q=c.paragraphs[0];q.style='TableBody';r=q.add_run(str(v));font(r,font_size or (10.5 if small else 11),head)
            if head:
                c._tc.get_or_add_tcPr().append(el('w:shd',{'w:fill':'E6EEF1'}));q.alignment=A.CENTER;q.paragraph_format.keep_with_next=True
        row._tr.get_or_add_trPr().append(el('w:cantSplit'))
    fill(t.rows[0],headers,True);t.rows[0]._tr.get_or_add_trPr().append(el('w:tblHeader',{'w:val':'true'}))
    for v in rows:fill(t.add_row(),v)
    return t
def figure(name,title,desc=None,folder='diagrams'):
    file=OUT/folder/(name+'.png')
    if not file.exists():p('[Cần bổ sung ảnh: '+title+']');return
    with Image.open(file) as im:w,h=im.size
    q=p('',align=A.CENTER);q.paragraph_format.keep_with_next=True;q.paragraph_format.space_after=Pt(0)
    if folder=='screenshots':width=min(12.0,8.0*w/h)
    else:width=min(14.2,10.3*w/h)
    q.add_run().add_picture(str(file),width=Cm(width))
    bookmark=cap('Hình',title)
    source='Nguồn: sơ đồ xây dựng từ mã nguồn và lược đồ dữ liệu.' if folder=='diagrams' else 'Nguồn: ảnh chụp bản sao kiểm thử Lotus Spa ngày 18/12/2026.'
    q=p(source,'FigureSource',align=A.RIGHT,size=10.5);q.runs[0].italic=True
    if desc:
        q.paragraph_format.keep_with_next=True
        p(desc,'FigureComment')
    return bookmark
REPRESENTATIVE_SCREENSHOTS={
    '01_trang_chu','03_chi_tiet','10_otp','12_dat_lich','13_lich_hen','34_chatbot',
    '32_goi_lich','15_ket_qua_thanh_toan','33_viet_danh_gia',
    '19_dashboard','31_walkin','21_admin_dich_vu','22_admin_staff',
    '25_admin_voucher','26_admin_thanh_toan','29_admin_email',
}
def sc(name,title,desc=None):
    if name in REPRESENTATIVE_SCREENSHOTS:
        return figure(name,title,desc,'screenshots')
    if desc:prose(desc)
def codeblock(t):
    for ln in t.splitlines():p(ln,'Code')

def cover():
    p('TRƯỜNG ĐẠI HỌC THỦ DẦU MỘT','Cover',size=16);p('VIỆN CÔNG NGHỆ SỐ','Cover',size=16);p('************','Cover')
    logo=OUT/'analysis'/'_logo.png'
    if TEMPLATE:
        with zipfile.ZipFile(TEMPLATE) as z:logo.write_bytes(z.read('word/media/image1.png'))
    if logo.exists():
        q=p('',align=A.CENTER);q.paragraph_format.space_before=Pt(22);q.paragraph_format.space_after=Pt(25);q.add_run().add_picture(str(logo),width=Cm(8.5))
    q=p('BÁO CÁO TỐT NGHIỆP','Cover',size=20);q.paragraph_format.space_after=Pt(28)
    p('ĐỀ TÀI','Cover',size=14);q=p(TITLE.upper(),'Cover',size=15);q.paragraph_format.space_after=Pt(27)
    for line in [f'Sinh viên thực hiện: {STUDENT}',f'Mã số sinh viên: {SID}',f'Lớp: {CLASS}','Khóa: [NIÊN KHÓA]','Ngành/CTĐT: [XÁC NHẬN TÊN CHÍNH THỨC]','Giảng viên hướng dẫn: [HỌ TÊN, HỌC VỊ]']:
        q=p(line,'Cover',A.LEFT,13);q.paragraph_format.left_indent=Cm(4.5)
    q=p('Thành phố Hồ Chí Minh, tháng 12 năm 2026','Cover',size=13);q.paragraph_format.space_before=Pt(85)

def frontmatter():
    setup(D.sections[0]);cover();setup(D.add_section(WD_SECTION.NEW_PAGE),'lowerRoman');cover()
    front('QUYẾT ĐỊNH THỰC HIỆN BÁO CÁO TỐT NGHIỆP')
    p('[CHÈN QUYẾT ĐỊNH GIAO ĐỀ TÀI DO NHÀ TRƯỜNG BAN HÀNH VÀ TRANG DANH SÁCH CỦA SINH VIÊN.]',bold=True)
    front('PHIẾU NHẬN XÉT');p('(Dành cho giảng viên hướng dẫn)',align=A.CENTER)
    table(['Thông tin','Nội dung'],[['Sinh viên',STUDENT],['MSSV',SID],['Lớp',CLASS],['Đề tài',TITLE],['Giảng viên hướng dẫn','[HỌ TÊN, HỌC VỊ]']],[4,12.4])
    for t in ['Nội dung và kết quả thực hiện','Hình thức trình bày','Năng lực và thái độ','Kết luận/đề nghị']:
        p(t,align=A.LEFT,bold=True);p('........................................................................................................',align=A.LEFT);p('........................................................................................................',align=A.LEFT)
    p('Ngày .... tháng .... năm 2026',align=A.RIGHT);p('GIẢNG VIÊN HƯỚNG DẪN\n(Ký và ghi rõ họ tên)',align=A.RIGHT,bold=True);p(' ',size=24)
    heading=front('PHIẾU THEO DÕI TIẾN ĐỘ THỰC HIỆN BÁO CÁO TỐT NGHIỆP')
    for run in heading.runs:font(run,13,True)
    p(f'Sinh viên: {STUDENT} – MSSV {SID} – Lớp {CLASS}. Nguồn: phiếu BM-05; cần xác nhận và ký trên biểu mẫu chính thức.',align=A.LEFT,size=11)
    bm=Document(ROOT/'BM - 05 THEO DOI TIEN DO.docx');rows=[[c.text for c in r.cells] for r in bm.tables[0].rows]
    table(['Tuần','Ngày','Kế hoạch thực hiện','Đánh giá','Nhận xét CBHD (ký tên)'],rows[1:],[1.0,3.0,8.1,1.9,2.4],small=True,font_size=10)
    q=p('Giảng viên hướng dẫn (Ký, ghi rõ họ tên)               Sinh viên thực hiện (Ký, ghi rõ họ tên)',align=A.CENTER,size=10.5);q.paragraph_format.space_before=Pt(4)
    front('LỜI CAM ĐOAN')
    prose('Tôi, Lê Anh Tuấn, trình bày báo cáo tốt nghiệp về hệ thống quản lý và đặt lịch dịch vụ Lotus Spa. Nội dung kỹ thuật được đối chiếu với mã nguồn, cấu trúc cơ sở dữ liệu và kết quả thực nghiệm lưu kèm báo cáo. Các nguồn kiến thức bên ngoài được ghi trong danh mục tài liệu tham khảo.','Tôi có trách nhiệm rà soát nội dung, xác nhận mức độ đóng góp của bản thân, điều kiện thực nghiệm và thông tin cá nhân trước khi ký bản chính thức. Tôi chịu trách nhiệm về nội dung đã xác nhận.')
    p('Thành phố Hồ Chí Minh, ngày .... tháng .... năm 2026',align=A.RIGHT);p('Người thực hiện\n(Ký và ghi rõ họ tên)',align=A.RIGHT);p(' ',size=28);p(STUDENT,align=A.RIGHT,bold=True)
    front('LỜI CẢM ƠN')
    prose('Em trân trọng những kiến thức và sự hướng dẫn của các thầy cô trong thời gian học tập tại Viện Công nghệ số của Trường Đại học Thủ Dầu Một. Khi xây dựng Lotus Spa, em có cơ hội vận dụng các môn lập trình web, phân tích hệ thống và cơ sở dữ liệu.','Qua việc hoàn thiện báo cáo, em hệ thống hóa cách tổ chức dữ liệu, quy tắc đặt lịch và phương pháp kiểm tra phần mềm. Em biết ơn giảng viên về những góp ý giúp em nhìn nhận các vấn đề cần điều chỉnh và hoàn thiện đề tài.')
    front('TÓM TẮT')
    prose('Đề tài xây dựng website Lotus Spa phục vụ khách hàng tìm hiểu dịch vụ, đặt lịch trực tuyến và quản trị viên theo dõi hoạt động của spa. Bài toán trọng tâm là xác định khung giờ còn đủ thời lượng, phù hợp phân công, ca làm và thời gian nghỉ của chuyên viên, đồng thời lưu thông tin lịch hẹn, giá và kết quả thanh toán.',
          'Website sử dụng PHP, MySQL/MariaDB, HTML, CSS và JavaScript. Mô hình dữ liệu quan hệ lưu danh mục, khách, chuyên viên, lịch làm việc, lịch hẹn, gói, thẻ quà, voucher, đánh giá, thanh toán và thông báo. API tìm giờ trống được dùng cho chuyên viên cụ thể và phân bổ tự động. Khi ghi lịch, server kiểm tra lại tính khả dụng trong transaction.',
          'Trợ lý ảo tư vấn dựa trên dữ liệu và tập quy tắc nhận diện câu hỏi. Phiên bản API chatbot hiện tại chưa sử dụng mô hình ngôn ngữ, dù có cấu hình và tệp thử nghiệm Ollama. Kết nối Google OAuth, VNPay và SMTP được phân tích theo mã hiện có và phạm vi thực nghiệm.',
          f'Đợt thực nghiệm ngày 18/12/2026 trên bản sao độc lập ghi nhận {COUNTS["PASS"]} ca đạt, {COUNTS["FAIL"]} ca không đạt và {COUNTS["Chưa thực hiện"]} ca chưa thực hiện. Các nhóm đã kiểm tra gồm khởi tạo {len(TABLES)} bảng, cú pháp, OTP, đặt/dời/hủy lịch, thanh toán mô phỏng, quyền truy cập và chatbot.',
          'Báo cáo gồm sáu chương: tổng quan, công nghệ sử dụng, phân tích và thiết kế hệ thống, thiết kế cơ sở dữ liệu, cài đặt và thực nghiệm, kết luận và kiến nghị.')
    front('MỤC LỤC');field(p('','TOC 1'),r'TOC \o "1-2" \t "FrontHeading,1" \h \z','Cập nhật mục lục trong Word')
    front('DANH MỤC TỪ VIẾT TẮT')
    terms=[('AI','Artificial Intelligence – trí tuệ nhân tạo'),('API','Application Programming Interface – giao diện lập trình'),('AJAX','Yêu cầu HTTP bất đồng bộ'),('CSDL','Cơ sở dữ liệu'),('CSRF','Cross-Site Request Forgery – giả mạo yêu cầu liên trang'),('ERD','Entity Relationship Diagram – mô hình thực thể liên kết'),('FK','Foreign Key – khóa ngoại'),('HTTP','Hypertext Transfer Protocol'),('JSON','JavaScript Object Notation'),('LLM','Large Language Model – mô hình ngôn ngữ lớn'),('OAuth','Open Authorization'),('OTP','One-Time Password – mã xác thực một lần'),('PDO','PHP Data Objects'),('PK','Primary Key – khóa chính'),('SQL','Structured Query Language'),('SMTP','Simple Mail Transfer Protocol'),('UML','Unified Modeling Language'),('VND','Đồng Việt Nam')]
    table(['STT','Viết tắt','Ý nghĩa'],[[i+1,a,b] for i,(a,b) in enumerate(terms)],[1.5,3.4,11.5])
    front('DANH MỤC BẢNG');field(p('','Table of Figures'),r'TOC \h \z \c "Bảng"','Cập nhật danh mục bảng')
    front('DANH MỤC HÌNH');field(p('','Table of Figures'),r'TOC \h \z \c "Hình"','Cập nhật danh mục hình')
    setup(D.add_section(WD_SECTION.NEW_PAGE),'decimal')

def parse_fields(t,body):
    fks={a:b+'.'+c for a,b,c in re.findall(r'FOREIGN KEY\s*\((\w+)\)\s*REFERENCES\s+(\w+)\((\w+)\)',body,re.I)}
    pks=set()
    for x in re.findall(r'^\s*PRIMARY KEY\s*\(([^)]+)\)',body,re.M):pks.update(n.strip() for n in x.split(','))
    rows=[]
    for line in body.splitlines():
        m=re.match(r'^(\w+)\s+((?:VARCHAR|CHAR|DECIMAL|TINYINT|ENUM)\([^)]*\)|INT|TINYINT|MEDIUMTEXT|TEXT|DATE|TIME|TIMESTAMP|JSON)(?=\s|$)(.*)$',line.strip().rstrip(','),re.I)
        if not m:continue
        name,typ,rest=m.groups();default=re.search(r"\bDEFAULT\s+('[^']*'|[^\s,]+)",rest)
        keys=[]
        if 'PRIMARY KEY' in rest or name in pks:keys.append('PK')
        if name in fks:keys.append('FK → '+fks[name])
        for x in ['UNIQUE','AUTO_INCREMENT']:
            if x in rest:keys.append(x)
        keys.append('NOT NULL' if 'NOT NULL' in rest or 'PRIMARY KEY' in rest or name in pks else 'NULL')
        if 'CHECK' in rest:keys.append(rest[rest.index('CHECK'):])
        if 'ON UPDATE' in rest:keys.append(rest[rest.index('ON UPDATE'):])
        rows.append([name,typ,', '.join(keys),default.group(1) if default else '—',FIELDS.get(name,'Thông tin '+name)])
    return rows

def finish():
    front('TÀI LIỆU THAM KHẢO')
    for i,(org,title,url) in enumerate(REFERENCES,1):
        p(f'[{i}] {org}, “{title}”. [Trực tuyến]. Địa chỉ: {url}. [Truy cập 18/12/2026].',align=A.LEFT,size=12)
    p('Nguồn tư liệu dự án gồm README.md, database/schema.sql, database/upgrade_sme_features.sql, mã PHP/JS và phiếu BM-05 trong thư mục spa-booking.',size=12)
    front('PHỤ LỤC A. HƯỚNG DẪN CÀI ĐẶT VÀ SỬ DỤNG')
    prose('Chuẩn bị PHP từ phiên bản 8.0 cùng PDO MySQL, cURL, mbstring và session, MySQL/MariaDB tương thích, Apache/XAMPP hoặc môi trường chạy PHP. Tạo CSDL mới bằng schema.sql, thiết lập config/database.php và SITE_URL. Tạo hash mật khẩu riêng cho tài khoản admin mẫu rồi truy cập admin/login.php. Kiểm tra dữ liệu mẫu trước khi trình diễn.',
          'Khi trình diễn cục bộ, dùng VNPAY_MODE=mock và mail lưu log. Nếu sử dụng Google OAuth, VNPay hoặc SMTP thật, cấu hình thông tin hợp lệ do nhà cung cấp cấp và lưu bí mật theo chính sách máy chủ.',
          'Khách mở trang chủ, chọn liệu trình, đăng nhập/xác thực, chọn chuyên viên hoặc auto, ngày giờ, ưu đãi nếu có và cách thanh toán. Trong tài khoản, xem và dời/hủy lịch theo điều kiện. Admin đăng nhập, lọc lịch, kiểm tra thông tin và cập nhật trạng thái. Super admin quản lý danh mục và ca làm. Tác vụ cron chạy định kỳ để nhắc lịch.')
    front('PHỤ LỤC B. API VÀ MÃ NGUỒN',new=False)
    prose('Tài liệu đối chiếu điểm vào nằm trong output/analysis/requirements_mapping.md. API chính được mô tả trong Chương 3. Workbook kiểm thử và ảnh nằm trong output/testing và output/screenshots. Mã nguồn sơ đồ trong output/diagrams và output/scripts/generate_diagrams.py.')
    codeblock("""// Khung xử lý rút gọn từ api/book_appointment.php
$pdo->beginTransaction();
try {
    // Kiểm tra giờ, ưu đãi; cập nhật dữ liệu lịch.
    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['error' => 'Có lỗi xảy ra, vui lòng thử lại'], 500);
}""")
    prose('Đoạn minh họa trình bày cấu trúc transaction. Các câu lệnh kiểm tra nghiệp vụ đầy đủ có trong mã gốc.')
    front('PHỤ LỤC C. TÀI LIỆU KÈM THEO',new=False)
    prose('Hồ sơ bàn giao gồm báo cáo Word, PDF nếu xuất được, phân tích mẫu/dự án, bảng truy vết, workbook test case, kết quả thử, ảnh và mã nguồn sơ đồ, hồ sơ kiểm duyệt. Quyết định giao đề tài và phiếu nhận xét cần bổ sung bản chính thức đã được xác nhận.')
    D.settings.element.append(el('w:updateFields',{'w:val':'true'}))
    path=Path(os.environ.get('LOTUS_REPORT_DOCX',str(OUT/'Bao_Cao_Do_An_Tot_Nghiep_FINAL.docx')));D.save(path)
    if path==OUT/'Bao_Cao_Do_An_Tot_Nghiep_FINAL.docx':shutil.copyfile(path,OUT/'Bao_Cao_Do_An_Tot_Nghiep.docx')
    print(f'Created {path.name}: {len(D.paragraphs)} paragraphs, {len(D.tables)} tables, {len(TABLES)} database tables.')

if __name__=='__main__':
    frontmatter()
    # Chapter script uses the same documented helpers and verified evidence.
    exec(compile((Path(__file__).parent/'chapters.py').read_text(encoding='utf-8-sig'),'chapters.py','exec'))
    finish()
