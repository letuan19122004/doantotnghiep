"""Check all exported pages and create temporary review contact sheets."""
from pathlib import Path
import os,re,json,collections,hashlib
import pymupdf
from PIL import Image,ImageDraw
root=Path(__file__).resolve().parents[1]
pdf=pymupdf.open(root/'Bao_Cao_Do_An_Tot_Nghiep.pdf')
temp=Path(os.environ.get('TEMP',str(root)))/'lotus-report-render'
temp.mkdir(parents=True,exist_ok=True)
findings=[];meta=[]
for idx,pg in enumerate(pdf,1):
    text=pg.get_text(); blocks=pg.get_text('blocks');
    # Footer excluded; check text outside the page rectangle and empty pages.
    bad=[(round(b[0],1),round(b[1],1),round(b[2],1),round(b[3],1)) for b in blocks if b[0]<0 or b[1]<0 or b[2]>pg.rect.width+1 or b[3]>pg.rect.height+1]
    if bad:findings.append(f'Page {idx}: content beyond page bounds {bad}')
    if re.search(r'Error!|Lỗi!|Bookmark not defined|No table of figures entries',text):findings.append(f'Page {idx}: possible broken field')
    if len(re.findall(r'\w+',text))<3 and not pg.get_images():findings.append(f'Page {idx}: nearly empty')
    pix=pg.get_pixmap(matrix=pymupdf.Matrix(1.333,1.333));pix.save(temp/f'page-{idx:03}.png')
    meta.append({'page':idx,'words':len(re.findall(r'\w+',text)),'images':len(pg.get_images()),'first':text.splitlines()[:3]})
for start in range(1,len(pdf)+1,12):
    end=min(start+11,len(pdf));sheet=Image.new('RGB',(1600,1360),'#eeeeee');d=ImageDraw.Draw(sheet)
    for i,n in enumerate(range(start,end+1)):
        with Image.open(temp/f'page-{n:03}.png') as page:
            page.thumbnail((390,420));x=(i%4)*400+(400-page.width)//2;y=(i//4)*450+4;sheet.paste(page,(x,y));d.text(((i%4)*400+10,(i//4)*450+430),f'Page {n}',fill='black')
    sheet.save(temp/f'contact-{start:03}-{end:03}.png')
(temp/'checks.json').write_text(json.dumps({'pages':len(pdf),'pdf_sha256':hashlib.sha256((root/'Bao_Cao_Do_An_Tot_Nghiep.pdf').read_bytes()).hexdigest(),'findings':findings,'meta':meta},ensure_ascii=False,indent=2),encoding='utf-8')
print('Rendered',len(pdf),'pages at 96 dpi; contact sheets and checks',temp)
print('Findings:',findings)
