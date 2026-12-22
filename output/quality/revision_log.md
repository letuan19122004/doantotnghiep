# Nhật ký hiệu chỉnh

1. Đối chiếu mẫu Word/PDF, sử dụng sáu chương theo mẫu chính thức, giữ bố cục hồ sơ và từ điển dữ liệu theo PDF.
2. Lấy tên đề tài và thông tin sinh viên từ BM-05, thay thông tin còn thiếu bằng placeholder.
3. Kiểm tra lại bản cũ: API hiện gọi chatSiteReply, không có cuộc gọi Gemini/Ollama. Cập nhật mô tả trợ lý theo quy tắc.
4. Ghi 22 bảng InnoDB và từ điển theo schema. Phân biệt liên hệ logic của mã/thẻ/gói với FK.
5. Tạo DB thử riêng và test. Sửa đếm bảng 23→22, selector trùng form, hash thử chứa cảnh báo PHP, regex đọc OTP nhầm mã màu. Chạy lại, lưu kết quả có bằng chứng.
6. Chụp giao diện thật, rà soát bảng ảnh; sửa bố cục tác nhân bị cắt trong các use case tổng quát/admin.
7. Bổ sung hạn chế Return URL/IPN, đồng thời, hoàn mã ưu đãi và giả lập mail/VNPay.
8. Tạo Word với Heading Style, đánh số, field mục lục/caption; kiểm tra kết quả xuất ở quality_report.
9. Bổ sung 6 ca thực nghiệm (đánh giá, cron, gói, walk-in, export CSV, widget chatbot), sửa trường appointment_id và chạy lại ca đánh giá. Kết quả cuối 32 PASS, 4 chưa thực hiện.
10. Sau khi xuất PDF, sửa nhãn kỳ vọng TC01, thêm ERD nhật ký và sửa biến tên đầu ra trong generator. Biên tập lại lời cảm ơn để giảm n-gram trùng mẫu, giữ tên đề tài chính thức lặp trên biểu mẫu.
11. Sửa căn chữ phiếu nhận xét, font Heading, trình bày ràng buộc SQL và cập nhật tham chiếu bằng Word. Render lần cuối 120 trang, kiểm tra hình thu nhỏ toàn bộ và trang đại diện kích thước gốc. Không phát hiện lỗi trường hay vùng tràn lề trong kiểm tra tự động.
