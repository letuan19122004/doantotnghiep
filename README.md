# Lotus Spa — Website Đặt Lịch Hẹn Spa & Quản Lý Vận Hành

Website đặt lịch và quản lý vận hành cho **Lotus Spa**, xây dựng bằng **PHP thuần + MySQL**, tương thích hoàn chỉnh trên **PC, tablet và điện thoại** (Responsive Web Design).

## Tính năng chính

### Khách hàng
- **Trang công khai:** trang chủ, bảng dịch vụ (lọc theo danh mục, mức giá, đánh giá), chi tiết dịch vụ, đánh giá có ảnh/phản hồi, gói liệu trình, thẻ quà tặng, đội ngũ chuyên viên, không gian, thành viên, nhật ký và liên hệ.
- **Đặt lịch trực tuyến:** chọn liệu trình → chuyên viên (hoặc tự đề xuất chuyên viên rảnh ít tải nhất) → ngày → khung giờ trống thực tế, áp dụng mã giảm giá/thẻ quà/gói liệu trình và thanh toán tại spa hoặc VNPay.
- **Tài khoản & xác thực bảo mật:** đăng ký/đăng nhập (kiểm tra trùng email & số điện thoại, xác thực OTP qua email có chống spam 120 giây/lần), đăng nhập Google OAuth 2.0, **Quên mật khẩu / Đặt lại mật khẩu** (qua liên kết bảo mật hoặc mã 6 số), quản lý hồ sơ chăm sóc, lịch hẹn (đổi/hủy trước 4 giờ), hộp thư thông báo và hóa đơn điện tử.
- **Chatbot AI tư vấn:** widget chat nổi (chuyển dạng full-screen thích ứng bàn phím ảo trên mobile) hỗ trợ hỏi liệu trình, giá và kiểm tra lịch trống.

### Quản trị viên & Nhân viên (`/admin`)
- Phân quyền rõ ràng giữa `super_admin` và `staff`.
- Dashboard thống kê doanh thu (ngày/tháng/năm/khoảng ngày, biểu đồ tỷ trọng dịch vụ, hiệu suất chuyên viên, xuất CSV).
- Quản lý lịch hẹn theo ngày/tuần (bao gồm đặt lịch khách tại quầy walk-in), thanh toán, gói liệu trình & thẻ quà tặng, dịch vụ & danh mục, nhân viên & lịch làm việc/ngày nghỉ phép, mã giảm giá, khách hàng & ghi chú chăm sóc, đánh giá, liên hệ và nhật ký email.

---

## Công nghệ sử dụng

- **Backend:** PHP 8.x (PDO, native SMTP client, Google OAuth 2.0 via cURL, CSRF protection)
- **Database:** MySQL / MariaDB (`utf8mb4`)
- **Frontend:** HTML5, CSS3 (Grid, Flexbox, Responsive PC/Tablet/Mobile), Vanilla JavaScript
- **AI Chatbot (tùy chọn):** Ollama local API kèm fallback truy vấn dữ liệu trực tiếp từ website/DB
- **Thanh toán:** VNPay (hỗ trợ chế độ `mock` local và `sandbox`/production)
- **Dependency bên ngoài:** Không yêu cầu Composer hoặc Node.js để chạy ứng dụng web cốt lõi.

---

## Yêu cầu môi trường

- PHP >= 8.0 với các extension: `pdo_mysql`, `curl`, `mbstring`, `session`, `openssl`
- MySQL >= 5.7 hoặc MariaDB >= 10.4
- Apache (khuyến nghị XAMPP / Laragon có bật `mod_rewrite` cho `.htaccess`)

---

## Hướng dẫn cài đặt và chạy local

### Bước 1 — Clone mã nguồn
Đặt thư mục dự án vào web root (ví dụ `C:\xampp\htdocs\spa-booking`).

### Bước 2 — Tạo và import cơ sở dữ liệu
Import bằng charset `utf8mb4` để hiển thị tiếng Việt chính xác:

```bash
mysql -u root -p --default-character-set=utf8mb4 < database/schema.sql
```

*(Tùy chọn)* Nạp thêm dữ liệu dịch vụ mẫu mở rộng:
```bash
mysql -u root -p --default-character-set=utf8mb4 spa_booking < database/seed_luxury.sql
```

Nếu nâng cấp từ database cũ đã có sẵn dữ liệu, chạy lần lượt các file migration trong `database/`:
1. `database/upgrade_sme_features.sql`
2. `database/upgrade_password_reset.sql`
3. `database/upgrade_unique_phone.sql`

### Bước 3 — Cấu hình kết nối database và bí mật local
1. **Kết nối database** ([config/database.php](config/database.php)): mặc định đọc từ biến môi trường `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` (mặc định local XAMPP: `localhost`, `spa_booking`, `root`, mật khẩu rỗng).
2. **File bí mật local:** sao chép `config/secrets.example.php` thành `config/secrets.php` và điền thông tin của bạn:
   ```bash
   cp config/secrets.example.php config/secrets.php
   ```
   Các tham số hỗ trợ trong `config/secrets.php` (hoặc biến môi trường tương ứng):
   - `MAIL_DRIVER` (`file` để lưu HTML vào `storage/mail/` khi dev offline, hoặc `smtp` để gửi Gmail thật)
   - `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM_NAME`
   - `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`
   - `VNPAY_MODE` (`mock` cho cổng thử nghiệm local, `sandbox` hoặc production), `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET`
   - `OLLAMA_URL`, `OLLAMA_MODEL` (tùy chọn cho chatbot AI)
3. **Đường dẫn gốc:** kiểm tra `SITE_URL` trong `config/config.php` (mặc định `http://localhost/spa-booking`, không có dấu `/` ở cuối).

> **Lưu ý bảo mật:** `config/secrets.php` và `.env` đã nằm trong `.gitignore`. Tuyệt đối không commit mật khẩu, App Password, OAuth Secret hay khóa ký VNPay lên GitHub.

### Bước 4 — Tạo mật khẩu tài khoản quản trị lần đầu
File `database/schema.sql` tạo sẵn tài khoản mẫu `admin` (`super_admin`) và `staff` với mật khẩu rỗng. Tạo mật khẩu hash bằng PHP và cập nhật trước khi đăng nhập `/admin/login.php`:

```bash
php -r "echo password_hash('MAT_KHAU_MANH_CUA_BAN', PASSWORD_DEFAULT) . PHP_EOL;"
```

```sql
UPDATE admins SET password = '<HASH_VUA_TAO>' WHERE username = 'admin';
```

### Bước 5 — Truy cập ứng dụng
- Trang khách hàng: `http://localhost/spa-booking/`
- Trang quản trị: `http://localhost/spa-booking/admin/login.php`

### Bước 6 — Cron job nhắc lịch hẹn (tùy chọn)
Thiết lập cron chạy mỗi giờ để gửi email nhắc khách trước lịch hẹn 24 giờ:
```cron
0 * * * * php /duong-dan-toi/spa-booking/cron/send_reminders.php
```

---

## Cấu trúc thư mục

```text
spa-booking/
├── index.php               # Trang chủ
├── .htaccess               # Bảo vệ file nhạy cảm & rewrite URL cũ
├── .gitignore              # Loại trừ secrets, uploads, cache, runtime mail
├── admin/                  # Khu vực quản trị & nhân viên
├── api/                    # API JSON (đặt lịch, giờ trống, voucher, chat, đánh giá)
├── assets/                 # CSS (style.css, admin.css) và JS (main.js, booking.js, chatbot.js)
├── config/                 # Cấu hình chung, DB và secrets.example.php
├── cron/                   # Script nhắc lịch hẹn tự động
├── database/               # schema.sql, seed_luxury.sql và các file migration
├── includes/               # Layout chung, hàm tiện ích, mailer, Google OAuth, VNPay, chatbot
├── khachhang/              # Đăng nhập, đăng ký, quên/đặt lại mật khẩu, hồ sơ, lịch hẹn, hộp thư
├── storage/mail/           # Lưu bản sao email HTML khi chạy local (bỏ qua trên Git)
├── thanhtoan/              # VNPay, cổng thử nghiệm local, kết quả thanh toán, hóa đơn
├── trang/                  # Trang dịch vụ, đặt lịch, gói, đánh giá, khám phá, nhật ký, OTP
└── uploads/                # Ảnh đại diện & ảnh đánh giá do người dùng tải lên (bỏ qua trên Git)
```

---

## Danh sách kiểm tra bảo mật trước khi deploy production

- [ ] Không commit `config/secrets.php`, `.env`, dữ liệu khách hàng hoặc database dump thực tế.
- [ ] Đặt mật khẩu mạnh riêng cho tài khoản `admin` và `staff`.
- [ ] Bật HTTPS toàn trang trước khi chuyển VNPay sang môi trường production.
- [ ] Đảm bảo máy chủ chặn thực thi PHP trong thư mục `uploads/` và chặn truy cập trực tiếp `config/`, `storage/` (đã kèm `.htaccess` cho Apache).
