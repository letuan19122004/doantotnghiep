# Phân tích hệ thống Lotus Spa

**Tên đề tài theo BM-05:** Xây dựng website quản lý, đặt lịch dịch vụ Spa tích hợp trợ lý ảo AI hỗ trợ tư vấn khách hàng. Sinh viên Lê Anh Tuấn, MSSV 2224801030317, lớp D22KTPM02. Niên khóa, tên ngành/CTĐT chính thức, GVHD và quyết định đề tài còn cần xác nhận.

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

Schema có 22 bảng. Tất cả InnoDB, utf8mb4. Danh sách:

| Bảng | Vai trò |
| --- | --- |
| admins | Danh tính và vai trò tài khoản quản trị, tách khỏi nhân viên làm dịch vụ. |
| customers | Hồ sơ khách đã đăng ký hoặc khách vãng lai, xác thực và ghi chú chăm sóc. |
| service_categories | Nhóm dịch vụ để phân loại danh mục và đường dẫn. |
| services | Thông tin liệu trình, thời lượng và giá hiện hành dùng để tra cứu và đặt lịch. |
| staff | Hồ sơ chuyên viên thực hiện dịch vụ và tình trạng nhận lịch. |
| staff_services | Bảng kết nối nhiều-nhiều giữa chuyên viên và dịch vụ. |
| staff_schedule | Ca làm theo thứ trong tuần của từng chuyên viên. |
| staff_time_off | Khoảng nghỉ riêng hoặc toàn spa theo ngày, có thể nghỉ trọn ngày. |
| service_packages | Gói liệu trình gồm nhiều buổi của một dịch vụ. |
| customer_packages | Gói đã đăng ký của khách, theo dõi số buổi còn và thanh toán. |
| gift_cards | Thẻ quà tặng với số dư, người mua, người nhận và trạng thái kích hoạt. |
| vouchers | Mã giảm giá với loại giảm, mức tối thiểu, giới hạn và thời gian áp dụng. |
| appointments | Trung tâm nghiệp vụ đặt lịch, lưu chuyên viên, giá, thời điểm và trạng thái. |
| payments | Bản ghi từng lần thanh toán lịch, số tiền, phương thức và mã giao dịch. |
| chat_logs | Tin nhắn hội thoại chatbot theo phiên và khách hàng nếu đã xác thực. |
| email_logs | Nhật ký thư, bao gồm chế độ lưu cục bộ và trạng thái gửi. |
| contact_messages | Yêu cầu tư vấn và thông điệp gửi từ website. |
| subscribers | Danh sách email đăng ký bản tin. |
| service_reviews | Điểm và nội dung đánh giá, liên kết dịch vụ, khách và lịch nếu có. |
| review_images | Đường dẫn từng ảnh thuộc một đánh giá. |
| review_likes | Liên kết khách và đánh giá đã thích, duy nhất theo cặp khóa. |
| review_replies | Nội dung trả lời của khách hoặc admin cho một đánh giá. |

Các quan hệ vật lý:

| Bảng hoặc khối DDL | Ràng buộc FK |
| --- | --- |
| services | FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE SET NULL |
| staff_services | FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE<br>FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE |
| staff_schedule | FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE |
| staff_time_off | FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE |
| service_packages | FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT |
| customer_packages | FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE<br>FOREIGN KEY (package_id) REFERENCES service_packages(id) ON DELETE RESTRICT |
| appointments | FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE<br>FOREIGN KEY (service_id) REFERENCES services(id)<br>FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL |
| payments | FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE |
| chat_logs | FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL |
| service_reviews | FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE<br>FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE<br>FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL |
| review_images | FOREIGN KEY (review_id) REFERENCES service_reviews(id) ON DELETE CASCADE |
| review_likes | FOREIGN KEY (review_id) REFERENCES service_reviews(id) ON DELETE CASCADE<br>FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE |
| review_replies | FOREIGN KEY (review_id) REFERENCES service_reviews(id) ON DELETE CASCADE<br>FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE<br>FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE |

appointments.customer_package_id, voucher_code, gift_card_code là liên hệ logic. email_logs.customer_id không khai báo FK. Mã transaction_code có index, chưa UNIQUE. review_likes và staff_services PK ghép, review UNIQUE(customer_id,service_id). Migration bổ sung các trường SME; seed upgrade tham chiếu service_id=4, cần kiểm tra dữ liệu khi nâng cấp.

## Kiểm thử và cơ sở kết luận

36 test case, 32 PASS, 0 FAIL, 4 chưa thực hiện. Dùng bản sao app và DB sạch cổng loopback, không động vào CSDL thật. Bằng chứng: testing/cases.json, test_cases.xlsx, screenshots. Chưa kiểm thử dịch vụ ngoài, tải đồng thời và tương thích đầy đủ mobile. Các chức năng có mã nhưng chưa thử được ghi là phạm vi chưa nghiệm thu.
