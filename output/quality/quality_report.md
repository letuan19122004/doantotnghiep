# Báo cáo kiểm tra chất lượng

Đối chiếu DOCX hợp lệ bằng python-docx; 872 paragraph cấp thân, 67 bảng, 52 ảnh. Kiểm tra có đủ 6 Heading 1, 26 đặc tả, 22 bảng CSDL, nguồn tham khảo, biểu mẫu, phụ lục. PDF xuất từ Word có 120 trang. Lỗi trường tìm được bằng text: không phát hiện. Đã render 120 trang ở 96 dpi, kiểm tra đường biên, lỗi field và trang rỗng; số cảnh báo tự động: 0.

Mã nguồn PHP đã kiểm cú pháp 68 tệp, schema 22 bảng import thành công. Kiểm thử 36 ca, 32 PASS, 0 FAIL, 4 chưa thực hiện. Vị trí và kết quả cụ thể ở testing. Tương đồng đo bằng n-gram, trùng lặp nội bộ ở similarity_report.md và duplicate_passages.md. Chưa có cơ sở để cam kết mức đạo văn hoặc phát hiện AI.

Các phần cần sinh viên xác nhận gồm GVHD, niên khóa, tên ngành/CTĐT, quyết định chính thức, nhận xét, lời cam đoan và chữ ký. Kiểm thử Google OAuth, VNPay sandbox thật, SMTP, hiệu năng và tương thích đầy đủ thiết bị cần môi trường riêng.

## Kiểm tra trực quan bản PDF cuối

Đã xem bảng ảnh thu nhỏ của toàn bộ 120 trang render 96 dpi, mở riêng các trang đại diện của bìa, phiếu nhận xét, mục lục, chương 1, bảng use case, ERD, từ điển dữ liệu, ảnh chatbot, bảng kiểm thử và tài liệu tham khảo ở kích thước render gốc. Đã sửa ERD nhật ký không được chèn, nhãn mong đợi TC01 23 thành 22 bảng, viền/bố cục hồ sơ, giãn cách nhãn nhận xét, kiểu chữ Heading và nhãn ràng buộc bảng bị tách. Render lại bản cuối, xác nhận có ERD nhật ký, không có placeholder hình, không có trường lỗi, không phát hiện vùng ngoài trang hoặc trang rỗng ngoài hồ sơ chờ bổ sung. Các bảng dài tiếp tục qua trang với header lặp. Một số hình chiếm một trang riêng để giữ kích thước in đủ đọc; trang quyết định chờ tài liệu có thẩm quyền.

Giới hạn: đã xem tổng quan toàn bộ trang và xem chi tiết các trang đại diện, không tuyên bố OCR hoặc rà từng chữ ở 100% trên mọi trang. Word và PDF cuối cùng được xuất trong một phiên; hai bản Word có SHA-256 giống nhau. Các cảnh báo đã phát hiện được sửa trong bản cuối.
