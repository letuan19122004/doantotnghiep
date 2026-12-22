# Phân tích hai mẫu báo cáo tốt nghiệp

## Nguồn và cách kiểm tra

- Mẫu chính thức Word: MẪU BÁO CÁO TỐT NGHIỆP.docx. Đọc cả thân văn bản, bảng, section, style, media và caption bằng python-docx/OOXML. 242 đoạn văn/cell có chữ, 4 bảng, 3 section. Logo trường lấy từ word/media/image1.png (671×260).
- Báo cáo mẫu hoàn chỉnh PDF: Mẫu_Đoàn Gia Bảo_D21CNTT06.pdf. PyMuPDF trích xuất toàn bộ 99 trang. Đã xem trực quan trang bìa, các trang hồ sơ scan 3–7 và các trang đại diện chương, use case, triển khai, kiểm thử và phụ lục. Trang scan chỉ có số trang ở text layer, nội dung chữ trong ảnh được xem trực quan để nhận dạng loại biểu mẫu.
- Các báo cáo Lotus Spa cũ trong repo được dùng làm tư liệu định hướng, không được xem là bằng chứng cập nhật. Mục Gemini/AI của bản cũ được kiểm tra lại trực tiếp với API hiện hành.

## Đối chiếu cấu trúc

| Thành phần | Word mẫu | PDF mẫu | Áp dụng |
| --- | --- | --- | --- |
| Bìa | Hai bìa, trường/viện, logo, tên đề tài, sinh viên, lớp, khóa, ngành, GVHD | Bìa ngoài và bìa phụ trang 1–2 | Hai bìa, logo trường từ mẫu, thông tin BM-05; phần thiếu dùng placeholder |
| Hồ sơ | Quyết định, phiếu nhận xét, phiếu theo dõi | Trang 3–7 có quyết định và danh sách, phiếu nhận xét, phiếu tiến độ scan | Quyết định chờ bản chính; phiếu nhận xét trống, dữ liệu phiếu BM-05 hiện có |
| Phần đầu | Cam đoan, cảm ơn, tóm tắt, mục lục, danh mục từ viết tắt/bảng/hình | Trang 8–19, đánh số La Mã | Đầy đủ các phần, trường mục lục tự động |
| Chương 1 | Tổng quan: tên, lý do, mục tiêu, phương pháp, phạm vi, đối tượng | Trang vật lý 20–23 | Theo cấu trúc chung và quy trình nghiệp vụ |
| Chương 2 | Công nghệ sử dụng | Trang 24–26 | PHP/PDO, MariaDB, HTML/CSS/JS, session/OTP, OAuth, VNPay, mail, chatbot theo quy tắc |
| Chương 3 | Phân tích, thiết kế: yêu cầu, use case, đặc tả, hoạt động, tuần tự | Trang 27–58, gồm thiết kế CSDL cuối chương | Chương 3 gồm 26 UC, sơ đồ và API; chuyển từ điển vật lý sang chương 4 theo Word |
| CSDL | Chương 4 riêng, ERD, chi tiết từng bảng | Mục 3.6 và phụ lục bảng trang 85–99 | Chương 4 riêng, toàn bộ 22 bảng và các ràng buộc |
| Triển khai, kiểm thử | Chương 5 giao diện và thực nghiệm | Chương 4 trang 59–80, test case nhiều trang | Chương 5 mô tả module, ảnh thật, kết quả test |
| Kết luận | Chương kết luận/kiến nghị, mẫu có tiêu đề lặp số 5 dù tóm tắt 6 chương | Chương 5 trang 81–83 | Chương 6, sửa tính nhất quán đánh số |
| Tham khảo, phụ lục | Nguồn dạng số [n], tên, địa chỉ và ngày truy cập | Trang 84 tham khảo, 85–99 phụ lục bảng | Nguồn [n], hướng dẫn cài và API/mã nguồn kèm theo |

## Định dạng

- Word: Letter 21,59 × 27,94 cm; trên/dưới/trái/phải 2,54 cm; header và footer 1,27 cm. 3 section; trang đầu có viền, phần đầu số La Mã thường, thân số Ả Rập bắt đầu 1. Bìa trường/viện 16 pt, tiêu đề 20 pt, tên đề tài 14 pt, thông tin 13 pt. Heading 1 Times New Roman 16 pt căn giữa. Mẫu có nhiều tiêu đề List Paragraph với numbering và định dạng trực tiếp, không đồng đều về cấp Heading. Caption mẫu dùng định dạng trực tiếp và đánh số theo chương. Bảng yêu cầu có trường, kiểu và ghi chú.
- PDF: khổ A4 595.32 × 841.92 pt; văn bản chủ yếu Times New Roman 14 pt, tiêu đề đậm, căn đều, đoạn thụt đầu dòng. Vùng nội dung trang 20 khoảng x=99–542 pt; lề trái xấp xỉ 3,5 cm, phải xấp xỉ 1,9 cm. Số trang ở chân trang giữa. Các hình/biểu đồ có caption dưới và bảng có caption trên. Phần phụ lục bảng kéo dài nhiều trang. Font thường gặp: TimesNewRomanPSMT 14.0 pt (3932 spans), TimesNewRomanPS-BoldMT 14.0 pt (547 spans), TimesNewRomanPS-ItalicMT 14.0 pt (342 spans), Aptos 12.0 pt (209 spans), TimesNewRomanPS-BoldItal 14.0 pt (206 spans), ArialMT 14.0 pt (154 spans).
- Lựa chọn: khổ Letter và lề 2,54 cm theo mẫu Word chính thức; thân Times New Roman 14 pt, giãn dòng 1,3 và thụt 1 cm; Heading thực, bảng 10,7–11,5 pt để giữ đủ chiều rộng. Hai mẫu khác nhau về giấy và số chương, cách chọn trên giữ quy định của mẫu chính thức, đồng thời giữ độ sâu của PDF.
- Báo cáo PDF mẫu có 99 trang, trong đó 19 trang phần đầu và 80 trang thân/phụ lục. Số trang không phải tiêu chí sao chép; độ chi tiết được phản ánh bằng đặc tả, từ điển dữ liệu, sơ đồ và bằng chứng thử.

## Giới hạn

Không sao chép tên, chữ ký, số liệu hoặc nội dung nghiên cứu của mẫu khác. Các trang scan hồ sơ cá nhân không được OCR để lấy thông tin sinh viên khác.
