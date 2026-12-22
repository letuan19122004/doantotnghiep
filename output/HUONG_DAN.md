# Hướng dẫn sử dụng bộ báo cáo Lotus Spa

B?n b?n giao ng?y 19/12/2026 d?ng kh? A4 v? Times New Roman c? 13 cho to?n b? v?n b?n Word. B?n PDF xu?t t? Microsoft Word g?m 70 trang, t?nh c? b?a v? ph? l?c. C?c s? trang trong h? s? ki?m tra tr??c ng?y n?y thu?c c?c phi?n b?n c?. ?nh ch?p giao di?n, logo v? s? ?? gi? nguy?n ch? trong ?nh.

- Mở **Bao_Cao_Do_An_Tot_Nghiep_FINAL.docx** để chỉnh sửa nội dung, Word thứ hai là bản tương ứng. PDF nếu có là bản xuất để rà in.
- Đã cập nhật hai bìa theo ảnh sinh viên cung cấp: khóa 2022–2026, ngành Kỹ thuật phần mềm, giảng viên hướng dẫn Nguyễn Thành Trung. Trước khi nộp, bổ sung quyết định giao đề tài và các phiếu ký chính thức, đọc lại lời cam đoan và lời cảm ơn.
- Sau chỉnh sửa, cập nhật toàn bộ trường bằng Ctrl+A, F9 trong Word, kiểm tra mục lục, danh mục hình/bảng và trang trước khi in.
- analysis/ gồm mẫu, dự án và bảng truy vết; diagrams/ có PNG và mã Mermaid; scripts/generate_diagrams.py là nguồn dựng PNG; screenshots/ là ảnh thực nghiệm; testing/test_cases.xlsx là ca kiểm thử; quality/ là hồ sơ kiểm tra.
- Tái tạo trên máy đã có Python với python-docx, Pillow, pypdf/PyMuPDF, openpyxl: chạy scripts/generate_diagrams.py, scripts/generate_report.py, scripts/export_word.py (Windows có Word/pywin32), scripts/generate_support.py. Dữ liệu thử lấy từ testing/cases.json, ảnh chụp thực tế không tự dựng.
- Chạy scripts/setup_test_env.py để dựng bản sao riêng trước khi chạy scripts/run_tests.py và extend_tests.py (cổng 18765/18767, schema và tài khoản thử). Không chạy bằng CSDL sản xuất; dừng đúng hai tiến trình thử đã được in sau khi xong. Kết quả 32 PASS, 0 FAIL, 4 chưa thực hiện.
- Thông tin thiếu và giới hạn kiểm tra ghi trong quality/completeness_checklist.md. Cần bổ sung ảnh thực tế của luồng chưa chụp và ca dịch vụ ngoài khi đủ điều kiện. Chưa kiểm tra Turnitin/iThenticate.
