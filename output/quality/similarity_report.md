# Đối chiếu trùng lặp với hai tài liệu mẫu

Phương pháp: python-docx đọc text XML (kể cả bảng), PyMuPDF đọc toàn bộ text layer của PDF. Unicode NFC, lowercase, token theo biểu thức từ; bỏ đoạn dưới 18 token để giảm nhiễu heading, tên trường/biểu mẫu bắt buộc. N-gram giao tập, Jaccard = giao/hợp, tỷ lệ phủ = giao/số n-gram khác nhau báo cáo. Không phải tỷ lệ đạo văn toàn Internet.

Phạm vi: 3016 đoạn/cell báo cáo, 195 đoạn dài; Word 21 đoạn dài, PDF 99 trang, 92 trang có ít nhất 18 token. Ảnh scan trang 3–7 không có text layer nội dung, chỉ kiểm tra trực quan cấu trúc; không OCR chữ ký.

| Nguồn | n | N-gram báo cáo | N-gram mẫu | Giao | Jaccard | Phủ trên báo cáo |
| --- | --- | --- | --- | --- | --- | --- |
| Mẫu Word | 5 | 7658 | 1021 | 6 | 0.0692% | 0.0783% |
| Mẫu Word | 8 | 7719 | 1037 | 0 | 0.0000% | 0.0000% |
| Mẫu Word | 12 | 7737 | 1040 | 0 | 0.0000% | 0.0000% |
| Mẫu PDF | 5 | 7658 | 15704 | 18 | 0.0771% | 0.2350% |
| Mẫu PDF | 8 | 7719 | 17055 | 0 | 0.0000% | 0.0000% |
| Mẫu PDF | 12 | 7737 | 17877 | 0 | 0.0000% | 0.0000% |

## Vị trí có ít nhất 3 n-gram 8 từ chung

Không phát hiện đoạn dài có ít nhất ba n-gram 8 từ chung theo ngưỡng này.

Các tương đồng hợp lệ gồm tên thành phần biểu mẫu, cấu trúc tiêu đề, thuật ngữ chuyên môn, tên trường và cụm yêu cầu chung. Đo lường không đánh giá được tương đồng ngữ nghĩa hay nguồn không truy cập.
