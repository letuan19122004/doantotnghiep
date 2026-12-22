# Kết quả kiểm thử ngày 18/12/2026

- Môi trường: bản sao tại loopback, MariaDB 10.4.32, PHP 8.0.30, Playwright/Chrome. Schema thử, tài khoản thử, email local, VNPay mock. Không dùng dữ liệu cá nhân thật, không sửa mã nguồn gốc.
- Số ca: **36**, PASS **32**, FAIL **0**, Chưa thực hiện **4**.
- Đã sửa lỗi ở bộ test (đếm bảng, selector, hash bị cảnh báo, regex OTP), chạy lại. Bảng sau là kết quả cuối. Chưa kiểm thử tải đồng thời hoặc giao dịch ngoài.

| Mã | Chức năng | Mong đợi | Kết quả thực tế | Trạng thái | Ghi chú |
| --- | --- | --- | --- | --- | --- |
| TC01 | Cài đặt CSDL | 22 bảng | 22 bảng | PASS | Bản sao local, dữ liệu thử |
| TC02 | Cú pháp PHP | Không lỗi cú pháp | 68 tệp PHP, 0 lỗi cú pháp | PASS | Bản sao local, dữ liệu thử |
| TC03 | Truy cập công khai | HTTP 200 | HTTP 200; HTML trả về | PASS | Bản sao local, dữ liệu thử |
| TC04 | Phân quyền khách | 401 | HTTP 401; {'error': 'Vui lòng đăng nhập để đặt lịch', 'need_login': True} | PASS | Bản sao local, dữ liệu thử |
| TC05 | Kiểm tra tham số | 400 | HTTP 400; {'error': 'Thiếu tham số'} | PASS | Bản sao local, dữ liệu thử |
| TC06 | Lịch trống | Có 08:00 | HTTP 200; {'slots': ['08:00', '08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '12:00', '12:30', '13:00', '13:30', '14:00', '14:30', '15:00', '15:30', '16:00'], 'suggestions': []} | PASS | Bản sao local, dữ liệu thử |
| TC07 | Không nhận dịch vụ | 422 | HTTP 422; {'error': 'Chuyên viên không nhận liệu trình này.'} | PASS | Bản sao local, dữ liệu thử |
| TC08 | Voucher hợp lệ | Giảm 35000 còn 315000 | HTTP 200; {'valid': True, 'type': 'voucher', 'id': 1, 'code': 'TEST10', 'discount': 35000, 'final_price': 315000, 'label': 'Test voucher'} | PASS | Bản sao local, dữ liệu thử |
| TC09 | Voucher sai | 422 | HTTP 422; {'valid': False, 'error': 'Mã giảm giá hoặc thẻ quà không tồn tại.'} | PASS | Bản sao local, dữ liệu thử |
| TC10 | Đăng nhập khách | Có thông báo sai mật khẩu | Hiển thị thông báo khi nhập sai mật khẩu | PASS | Bản sao local, dữ liệu thử |
| TC11 | OTP đăng nhập | Đến trang tài khoản | Nhận mã trong nhật ký cục bộ, xác thực và chuyển đến tài khoản | PASS | Bản sao local, dữ liệu thử |
| TC12 | CSRF | 403 | HTTP 403; {'error': 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.'} | PASS | Bản sao local, dữ liệu thử |
| TC13 | Đặt lịch kèm voucher | pending/unpaid, 315000 | HTTP 200; pending	unpaid	315000.00 | PASS | Bản sao local, dữ liệu thử |
| TC14 | Chống trùng giờ | 409 | HTTP 409; {'error': 'Khung giờ này không còn trống. Vui lòng chọn giờ khác.'} | PASS | Bản sao local, dữ liệu thử |
| TC15 | Voucher tiêu thụ | used_count bằng 1 | 1 | PASS | Bản sao local, dữ liệu thử |
| TC16 | Dời lịch | 10:00:00 | Giờ lưu 10:00:00 | PASS | Bản sao local, dữ liệu thử |
| TC17 | Hủy lịch | cancelled | Trạng thái cancelled | PASS | Bản sao local, dữ liệu thử |
| TC18 | VNPay mock | confirmed/paid/success | confirmed	paid	success | PASS | Bản sao local, dữ liệu thử |
| TC19 | Chatbot | Trả giá 350.000 | HTTP 200; {'reply': 'Chăm sóc da cơ bản — 350.000 đ, 60 phút. Làm sạch sâu, dưỡng ẩm cho da mặt', 'session_id': '[phiên thử]'} | PASS | Bản sao local, dữ liệu thử |
| TC20 | Chatbot ngoại lệ | 400 | HTTP 400; {'error': 'Vui lòng nhập câu hỏi'} | PASS | Bản sao local, dữ liệu thử |
| TC21 | Chatbot ngoài phạm vi | Phản hồi giới hạn phạm vi | HTTP 200; {'reply': 'Mình chỉ hỗ trợ thông tin trên website Lotus Spa: liệu trình, giá, lịch trống, đặt lịch và các trang dành cho khách hàng. Các thao tác quản trị dữ liệu không có trong khung chat.', 'session_id': 'rinerm028i6jv | PASS | Bản sao local, dữ liệu thử |
| TC22 | Bảo vệ admin | Đưa về login | URL cuối /admin/login.php | PASS | Bản sao local, dữ liệu thử |
| TC23 | Admin login | Đến dashboard | Đến dashboard admin | PASS | Bản sao local, dữ liệu thử |
| TC24 | Phân quyền staff | HTTP 403 | HTTP 403; HTML trả về | PASS | Bản sao local, dữ liệu thử |
| TC25 | Phân quyền staff | HTTP 403 | HTTP 403; HTML trả về | PASS | Bản sao local, dữ liệu thử |
| TC26 | Quản lý lịch | HTTP 200 | HTTP 200; HTML trả về | PASS | Bản sao local, dữ liệu thử |
| TC27 | Google OAuth | Đăng nhập thành công | Chưa có bằng chứng | Chưa thực hiện | Không dùng thông tin OAuth/Google thật |
| TC28 | VNPay sandbox | Ghi nhận giao dịch hợp lệ | Chưa có bằng chứng | Chưa thực hiện | Chỉ mock địa phương |
| TC29 | SMTP | Nhận thư | Chưa có bằng chứng | Chưa thực hiện | Không dùng dịch vụ gửi thư thật |
| TC30 | Hiệu năng đồng thời | Không trùng lịch; đo độ trễ | Chưa có bằng chứng | Chưa thực hiện | Chưa chạy tải |
| TC31 | Đánh giá | Rating 5, is_verified=1 | 5	1	approved | PASS | Bản sao local, dữ liệu thử |
| TC32 | Nhắc lịch | reminder_sent = 1 | CLI exit 0; reminder_sent=1 | PASS | Bản sao local, dữ liệu thử |
| TC33 | Gói liệu trình | Còn hai buổi, paid | HTTP 200; 2	paid	active | PASS | Bản sao local, dữ liệu thử |
| TC34 | Khách vãng lai | walk_in/confirmed/paid và cash success | walk_in	confirmed	paid	success	cash | PASS | Bản sao local, dữ liệu thử |
| TC35 | Xuất doanh thu | HTTP 200, header CSV | HTTP 200; text/csv; charset=UTF-8 | PASS | Bản sao local, dữ liệu thử |
| TC36 | Giao diện chatbot | Phản hồi giá dịch vụ | Giao diện chứa giá 350.000 đồng từ dịch vụ | PASS | Bản sao local, dữ liệu thử |
