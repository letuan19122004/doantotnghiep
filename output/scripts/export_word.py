"""Update the Word fields and export using installed Microsoft Word."""
from pathlib import Path
import shutil
import time
import subprocess
import os
import win32com.client

root=Path(__file__).resolve().parents[1]
docx=Path(os.environ.get('LOTUS_REPORT_DOCX',str(root/'Bao_Cao_Do_An_Tot_Nghiep_FINAL.docx')))
pdf=Path(os.environ.get('LOTUS_REPORT_PDF',str(root/'Bao_Cao_Do_An_Tot_Nghiep.pdf')))
save_target=Path(os.environ.get('LOTUS_REPORT_SAVED_DOCX',str(docx)))
try:
    word=win32com.client.GetActiveObject('Word.Application')
    _=word.Documents.Count
    owns_word=False
except Exception:
    # Office COM can fail to activate from a background PowerShell process.
    # Launch Word in its normal user session, then acquire the exact document.
    subprocess.Popen([r'C:\Program Files\Microsoft Office\Root\Office16\WINWORD.EXE','/q','/n',str(docx)],creationflags=0x08000000)
    word=None
    for attempt in range(60):
        try:
            candidate=win32com.client.GetActiveObject('Word.Application')
            _=candidate.Documents.Count
            word=candidate
            break
        except Exception:time.sleep(.5)
    if word is None:raise RuntimeError('Microsoft Word did not register an automation object')
    owns_word=False
if owns_word:
    word.Visible=False
    word.DisplayAlerts=0
doc=None
try:
    for idx in range(1,word.Documents.Count+1):
        item=word.Documents.Item(idx)
        if Path(item.FullName).resolve()==docx.resolve():
            doc=item
            break
    if doc is None:
        word.Documents.Open(str(docx),ConfirmConversions=False,ReadOnly=save_target.resolve()!=docx.resolve(),AddToRecentFiles=False)
        for attempt in range(40):
            for idx in range(1,word.Documents.Count+1):
                item=word.Documents.Item(idx)
                if Path(item.FullName).resolve()==docx.resolve():
                    doc=item
                    break
            if doc is not None: break
            time.sleep(.25)
    if doc is None: raise RuntimeError('Could not obtain the target Word document')
    doc.Repaginate()
    doc.Fields.Update()
    # Update fields and table pagination after the first layout pass.
    for _ in range(3):
        doc.Repaginate()
        for toc in doc.TablesOfContents: toc.Update()
        for tof in doc.TablesOfFigures: tof.Update()
        doc.Fields.Update()
    # Compact the automatically generated contents and lists without changing
    # their field structure or the legibility of body text.
    def compact_indexes():
        for indexes in (doc.TablesOfContents,doc.TablesOfFigures):
            for index in indexes:
                span=index.Range
                span.Font.Name='Times New Roman';span.Font.Size=11.5
                fmt=span.ParagraphFormat
                fmt.SpaceBefore=0;fmt.SpaceAfter=0;fmt.LineSpacingRule=0
    compact_indexes()
    for _ in range(2):
        doc.Repaginate()
        for toc in doc.TablesOfContents:toc.UpdatePageNumbers()
        for tof in doc.TablesOfFigures:tof.UpdatePageNumbers()
        compact_indexes()
    # Force the same typeface over all generated fields, body, tables and headings.
    doc.Content.Font.Name='Times New Roman'
    doc.Content.Font.NameAscii='Times New Roman'
    for section in doc.Sections:
        for footer in section.Footers:
            if footer.Exists:footer.Range.Font.Name='Times New Roman'
    doc.Repaginate()
    print("Pages:",doc.ComputeStatistics(2),"TOC:",doc.TablesOfContents.Count,"TOF:",doc.TablesOfFigures.Count)
    if save_target.resolve()!=docx.resolve():doc.SaveAs2(str(save_target),FileFormat=16)
    else:doc.Save()
    doc.ExportAsFixedFormat(str(pdf),17,OpenAfterExport=False)
finally:
    if doc is not None:doc.Close(False)
    if owns_word: word.Quit()
if docx==root/'Bao_Cao_Do_An_Tot_Nghiep_FINAL.docx':shutil.copyfile(docx,root/'Bao_Cao_Do_An_Tot_Nghiep.docx')
print("Exported",pdf)
