# Lotus Spa – Website đặt lịch hẹn spa tích hợp AI hỗ trợ khách hàng

Website đặt lịch spa hoàn chỉnh bằng **PHP thuần + MySQL**, có:
- Trang public: trang chủ, dịch vụ, đánh giá dịch vụ, đặt lịch online (chọn dịch vụ → nhân viên → ngày → khung giờ trống)
- Tài khoản khách hàng: đăng ký, đăng nhập (OTP email & Google OAuth), xem/hủy lịch hẹn
- **Chatbot Lotus Spa** trả lời từ dữ liệu dịch vụ, lịch trống và các trang của website (widget chat nổi ở mọi trang)
- Thanh toán online qua **VNPay** (sandbox sẵn sàng, chỉ cần đổi thông tin merchant)
- Trang quản trị (admin): dashboard thống kê, quản lý lịch hẹn / dịch vụ / nhân viên / khách hàng
- Cron job gửi email nhắc lịch hẹn tự động trước 24 giờ

Toàn bộ code đã được kiểm tra cú pháp (`php -l`) và **test thực tế end-to-end** (đăng ký, đặt lịch, chống trùng giờ, đăng nhập admin, chatbot fallback) trên PHP 8.3 + MariaDB.

---

## 1. Yêu cầu hệ thống

- PHP >= 8.0 với các extension: `pdo_mysql`, `curl`, `mbstring`, `session` (hầu hết hosting shared đều có sẵn)
- MySQL/MariaDB >= 5.7
- (Tùy chọn) Composer + PHPMailer nếu muốn gửi email qua SMTP đáng tin cậy hơn hàm `mail()` mặc định

## 2. Cài đặt

### Bước 1 — Import database
**Quan trọng:** phải import với charset `utf8mb4` để tiếng Việt không bị lỗi font:

```bash
mysql -u root -p --default-character-set=utf8mb4 < database/schema.sql
```

Hoặc nếu dùng phpMyAdmin: khi import file `schema.sql`, chọn **Character set = utf8mb4** trước khi bấm Go.

Dữ liệu mẫu đã có sẵn: 3 dịch vụ, 2 nhân viên, 1 tài khoản admin.

### Bước 2 — Cấu hình kết nối database
Sửa file `config/database.php`:
```php
$DB_HOST = 'localhost';
$DB_NAME = 'spa_booking';
$DB_USER = 'root_hoac_user_cua_ban';
$DB_PASS = 'mat_khau_cua_ban';
```

### Bước 3 — Cấu hình chung
Sửa file `config/config.php`:
- `SITE_URL`: đổi thành domain thật (ví dụ `https://spacuaban.com`), **không có dấu `/` ở cuối**
- Thông tin SMTP (email) và VNPay (thanh toán) — xem chi tiết bên dưới

### Bước 4 — Đăng nhập admin lần đầu
- URL: `http://your-domain.com/admin/login.php`
- Tài khoản mẫu `admin` được tạo nhưng không có mật khẩu mặc định. Hãy đặt mật khẩu riêng trước khi đăng nhập.
- Có thể đăng nhập bằng **username hoặc email**: `admin` hoặc `admin@lotusspa.local` (email không phân biệt hoa/thường).
- Muốn dùng Gmail của bạn để đăng nhập, gán email đó cho tài khoản admin:
```sql
UPDATE admins SET email = 'ban@gmail.com' WHERE username = 'admin';
```
- **Đổi mật khẩu ngay** bằng cách chạy lệnh SQL sau với mật khẩu mới của bạn:
```sql
UPDATE admins SET password = '$2y$10$HASH_MOI_CUA_BAN' WHERE username = 'admin';
```
Tạo hash mới bằng PHP: `php -r "echo password_hash('mat_khau_moi', PASSWORD_DEFAULT);"`

---

## 3. Cấu hình thanh toán VNPay

1. Đăng ký tài khoản merchant sandbox tại https://sandbox.vnpayment.vn/devreportal/
2. Lấy `vnp_TmnCode` và `Hash Secret`, cấu hình `VNPAY_TMN_CODE` và biến môi trường `VNPAY_HASH_SECRET` trên máy chủ:
```php
define('VNPAY_TMN_CODE', 'MA_CUA_BAN');
define('VNPAY_HASH_SECRET', getenv('VNPAY_HASH_SECRET') ?: '');
```
3. Khi go-live thật, đổi `VNPAY_URL` từ sandbox sang URL production của VNPay và dùng merchant thật.

## 4. Cấu hình email nhắc lịch (cron job)

1. Sửa `SMTP_HOST`, `SMTP_USER`, `SMTP_PASS` trong `config/config.php` (Gmail cần dùng "Mật khẩu ứng dụng", không dùng mật khẩu thường)
2. Khuyến nghị cài PHPMailer để gửi ổn định qua SMTP:
```bash
composer require phpmailer/phpmailer
```
Sau đó mở `cron/send_reminders.php`, bỏ comment đoạn code PHPMailer mẫu và comment dòng dùng `mail()` mặc định.

3. Thiết lập cron job chạy mỗi giờ (trên cPanel/hosting: mục "Cron Jobs"):
```
0 * * * * php /duong-dan-toi/spa-booking/cron/send_reminders.php
```

## 5. Cấu trúc thư mục

```
spa-booking/
├── index.php           # Trang chủ
├── trang/              # Trang public
│   ├── gioithieu.php
│   ├── dat-lich.php
│   ├── lienhe.php
│   ├── bantin.php
│   ├── dichvu/         # Menu + chi tiết + gói liệu trình
│   ├── khampha/        # Đội ngũ, không gian, thành viên, thẻ quà
│   └── nhatky/         # Nhật ký sắc đẹp
├── admin/              # Trang quản trị
├── api/                # API AJAX (chat, đặt lịch, giờ trống...)
├── assets/             # CSS, JS
├── config/             # Database, site, API keys
├── khachhang/          # Tài khoản khách hàng
├── cron/               # Cron nhắc lịch
├── database/           # schema.sql
├── includes/           # Header / footer / hàm dùng chung
├── thanhtoan/          # VNPay
└── uploads/
```

## 6. Bảo mật trước khi lên production

- [ ] Đổi mật khẩu admin mặc định
- [ ] Đặt `VNPAY_HASH_SECRET`, `SMTP_PASS`, `GOOGLE_CLIENT_SECRET` trong `config/secrets.php` hoặc biến môi trường, không commit lên Git public
- [ ] Bật HTTPS cho toàn bộ site (bắt buộc với VNPay production)
- [ ] Giới hạn quyền ghi thư mục `uploads/` (chỉ cho phép ảnh, giới hạn dung lượng)
- [ ] Cân nhắc thêm giới hạn tần suất gọi API chat

## 7. Những gì có thể mở rộng thêm

- Đăng nhập qua Facebook
- Chương trình tích điểm/khuyến mãi
- Thông báo qua SMS (tích hợp eSMS, Twilio...)
- Multi-location (nhiều chi nhánh spa)

---
Nếu cần hỗ trợ thêm tính năng, chỉnh sửa giao diện, hoặc deploy lên hosting cụ thể, cứ hỏi tiếp nhé!
