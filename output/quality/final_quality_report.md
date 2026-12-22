# Kiểm duyệt tổng thể

## Kiểm tra bản bàn giao hiện hành

Bản hiện hành có 68 trang tính từ Chương 1 đến hết phụ lục (số 1–68). Phần trước Chương 1 gồm 15 trang, trong đó bìa ngoài không in số và 14 trang tiếp theo đánh số i–xiv. Tổng số trang thực tế trong Word và PDF là 83. Chương 1 ở trang thứ 16 của tệp. Bảng 5.3 trình bày đủ 36 ca trong hồ sơ kiểm thử, gồm 32 ca đạt và 4 ca chưa thực hiện. Đã đối chiếu chân trang, đường viền hai bìa, phông chữ trên bản PDF và 36 dòng nguồn hình. Các số liệu dàn trang dưới đây thuộc đợt kiểm tra phiên bản trước.

Đây là bảng tự đánh giá biên tập định tính, không phải kết quả chấm trường, phần mềm đạo văn hoặc AI detector. Điểm phản ánh phần đã có bằng chứng và các giới hạn còn lại.

| Chương | Văn phong /20 | Nguyên bản /20 | Kỹ thuật /20 | Liên quan /15 | Logic /10 | Chính tả /5 | Trích dẫn /10 | Tổng | Ghi chú |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | 19 | 20 | 19 | 15 | 9 | 5 | 9 | 96 | Không có khảo sát định lượng; mô tả phạm vi từ dự án. |
| 2 | 19 | 19 | 19 | 15 | 9 | 5 | 10 | 96 | Nguồn chính thức và liên hệ mã; chưa có LLM tại route. |
| 3 | 18 | 20 | 19 | 15 | 9 | 5 | 9 | 95 | 26 UC, sơ đồ, đối chiếu điểm vào; cần rà thao tác ngoại lệ ngoài ca chạy. |
| 4 | 19 | 20 | 20 | 15 | 9 | 5 | 9 | 97 | Từ điển toàn bộ schema, FK và liên hệ logic. |
| 5 | 18 | 20 | 19 | 15 | 9 | 5 | 9 | 95 | 32 ca có bằng chứng, 4 ca chưa thực hiện đã được ghi đúng phạm vi. |
| 6 | 19 | 20 | 19 | 15 | 9 | 5 | 9 | 96 | Hạn chế và kiến nghị dựa bằng chứng. |

Chương 5 đạt mục tiêu biên tập nội bộ sau khi bổ sung các ca walk-in, gói, đánh giá, cron, CSV và chatbot, đồng thời ghi đúng giới hạn thực nghiệm. Điểm biên tập không đồng nghĩa hoàn tất nghiệm thu hệ thống. Trạng thái hồ sơ cuối: 32 ca PASS, 0 FAIL, 4 chưa thực hiện. Các tài liệu còn thiếu cần xác nhận trước khi ký/nộp. PDF xuất từ Word có 120 trang. Lỗi trường tìm được bằng text: không phát hiện. Đã render 120 trang ở 96 dpi, kiểm tra đường biên, lỗi field và trang rỗng; số cảnh báo tự động: 0.

Mười vòng kiểm duyệt được bao quát bởi: đối chiếu kỹ thuật, văn phong, tính nguyên bản, so hai mẫu, trích dẫn, nội bộ, chính tả, logic chương, kiểm định định dạng và tổng thể. Kiểm tra trình bày trực quan chỉ được xác nhận nếu đã có kết quả render trong quality_report.md.
