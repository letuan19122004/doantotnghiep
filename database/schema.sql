
CREATE DATABASE IF NOT EXISTS spa_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE spa_booking;


CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) DEFAULT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('super_admin','staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) DEFAULT NULL UNIQUE,
    google_id VARCHAR(64) DEFAULT NULL UNIQUE,
    phone VARCHAR(20) DEFAULT NULL UNIQUE,
    password VARCHAR(255) DEFAULT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    care_notes TEXT DEFAULT NULL,
    membership_tier ENUM('member','silver','gold','vip') NOT NULL DEFAULT 'member',
    status ENUM('active','blocked') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    email VARCHAR(150) NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    otp_hash VARCHAR(255) NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    INDEX idx_password_resets_email_expires (email, expires_at),
    INDEX idx_password_resets_customer (customer_id)
) ENGINE=InnoDB;


CREATE TABLE service_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB;


CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT DEFAULT NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description TEXT,
    duration_minutes INT NOT NULL DEFAULT 60,
    price DECIMAL(12,2) NOT NULL DEFAULT 0,
    image VARCHAR(255) DEFAULT NULL,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;


CREATE TABLE staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(150),
    avatar VARCHAR(255) DEFAULT NULL,
    bio TEXT,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE staff_services (
    staff_id INT NOT NULL,
    service_id INT NOT NULL,
    PRIMARY KEY (staff_id, service_id),
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE staff_schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    weekday TINYINT NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE staff_time_off (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT DEFAULT NULL,
    off_date DATE NOT NULL,
    start_time TIME DEFAULT NULL,
    end_time TIME DEFAULT NULL,
    reason VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    INDEX idx_staff_time_off_lookup (off_date, staff_id)
) ENGINE=InnoDB;

CREATE TABLE service_packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description TEXT,
    service_id INT NOT NULL,
    total_sessions INT NOT NULL DEFAULT 3,
    price DECIMAL(12,2) NOT NULL DEFAULT 0,
    duration_days INT NOT NULL DEFAULT 365,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE customer_packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    package_id INT NOT NULL,
    total_sessions INT NOT NULL,
    remaining_sessions INT NOT NULL,
    paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    payment_status ENUM('unpaid','paid') DEFAULT 'unpaid',
    expires_at DATE DEFAULT NULL,
    status ENUM('active','completed','cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (package_id) REFERENCES service_packages(id) ON DELETE RESTRICT,
    INDEX idx_customer_packages_active (customer_id, status, remaining_sessions)
) ENGINE=InnoDB;

CREATE TABLE gift_cards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(32) NOT NULL UNIQUE,
    amount DECIMAL(12,2) NOT NULL,
    remaining_amount DECIMAL(12,2) NOT NULL,
    buyer_name VARCHAR(100) NOT NULL,
    buyer_email VARCHAR(150) NOT NULL,
    buyer_phone VARCHAR(20) DEFAULT NULL,
    recipient_name VARCHAR(100) DEFAULT NULL,
    message TEXT DEFAULT NULL,
    status ENUM('pending','active','used','cancelled') DEFAULT 'pending',
    expires_at DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_gift_cards_status (status)
) ENGINE=InnoDB;

CREATE TABLE vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
    discount_value DECIMAL(12,2) NOT NULL,
    min_order DECIMAL(12,2) NOT NULL DEFAULT 0,
    max_discount DECIMAL(12,2) DEFAULT NULL,
    usage_limit INT DEFAULT NULL,
    used_count INT NOT NULL DEFAULT 0,
    start_date DATE DEFAULT NULL,
    end_date DATE DEFAULT NULL,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_vouchers_status_dates (status, start_date, end_date)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng lịch hẹn
-- --------------------------------------------------------
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    service_id INT NOT NULL,
    staff_id INT DEFAULT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    duration_minutes INT NOT NULL DEFAULT 60,
    original_price DECIMAL(12,2) DEFAULT NULL,
    discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    member_tier VARCHAR(20) DEFAULT NULL,
    member_discount DECIMAL(12,2) NOT NULL DEFAULT 0,
    final_price DECIMAL(12,2) DEFAULT NULL,
    voucher_code VARCHAR(40) DEFAULT NULL,
    gift_card_code VARCHAR(32) DEFAULT NULL,
    customer_package_id INT DEFAULT NULL,
    booking_source ENUM('online','walk_in') NOT NULL DEFAULT 'online',
    status ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
    payment_status ENUM('unpaid','paid','refunded') DEFAULT 'unpaid',
    note TEXT,
    reminder_sent TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id),
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL,
    INDEX idx_appointments_staff_date_status (staff_id, appointment_date, status),
    INDEX idx_appointments_customer_date (customer_id, appointment_date)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng thanh toán
-- --------------------------------------------------------
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    method ENUM('vnpay','momo','cash') DEFAULT 'vnpay',
    transaction_code VARCHAR(100) DEFAULT NULL,
    status ENUM('pending','success','failed') DEFAULT 'pending',
    paid_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    INDEX idx_payments_transaction_code (transaction_code),
    INDEX idx_payments_status_paid (status, paid_at)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng lịch sử chat với AI
-- --------------------------------------------------------
CREATE TABLE chat_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(100) NOT NULL,
    customer_id INT DEFAULT NULL,
    sender ENUM('user','ai') NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    INDEX idx_chat_logs_session (session_id, id)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng nhật ký email
-- --------------------------------------------------------
CREATE TABLE email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT DEFAULT NULL,
    to_email VARCHAR(150) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body_html MEDIUMTEXT,
    type VARCHAR(50) DEFAULT 'general',
    status ENUM('logged','sent','failed') DEFAULT 'logged',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_logs_type (type),
    INDEX idx_email_logs_created (created_at),
    INDEX idx_email_logs_customer (customer_id),
    INDEX idx_email_logs_to_email (to_email)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng liên hệ & đăng ký bản tin
-- --------------------------------------------------------
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    subject VARCHAR(200) DEFAULT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng đánh giá dịch vụ
-- --------------------------------------------------------
CREATE TABLE service_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    customer_id INT NOT NULL,
    appointment_id INT DEFAULT NULL,
    overall_rating TINYINT NOT NULL CHECK (overall_rating BETWEEN 1 AND 5),
    criteria_ratings JSON DEFAULT NULL,
    content TEXT DEFAULT NULL,
    images JSON DEFAULT NULL,
    status ENUM('pending','approved','rejected') DEFAULT 'approved',
    is_verified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
    UNIQUE KEY unique_customer_service (customer_id, service_id),
    INDEX idx_service_status (service_id, status, created_at DESC),
    INDEX idx_service_reviews_customer (customer_id),
    INDEX idx_service_reviews_verified (is_verified)
) ENGINE=InnoDB;

CREATE TABLE review_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    review_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (review_id) REFERENCES service_reviews(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE review_likes (
    review_id INT NOT NULL,
    customer_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (review_id, customer_id),
    FOREIGN KEY (review_id) REFERENCES service_reviews(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE review_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    review_id INT NOT NULL,
    customer_id INT DEFAULT NULL,
    admin_id INT DEFAULT NULL,
    reply_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (review_id) REFERENCES service_reviews(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    CHECK ((customer_id IS NOT NULL AND admin_id IS NULL) OR (customer_id IS NULL AND admin_id IS NOT NULL))
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Dữ liệu mẫu
-- --------------------------------------------------------
INSERT INTO admins (username, email, password, full_name, role) VALUES
('admin', 'admin@lotusspa.local', '', 'Quản trị viên', 'super_admin'),
('staff', 'staff@lotusspa.local', '', 'Nhân viên quản trị', 'staff');
-- Tài khoản mẫu không có mật khẩu mặc định. Đặt password hash riêng trước khi đăng nhập.

INSERT INTO service_categories (name, slug) VALUES
('Chăm sóc da mặt', 'cham-soc-da-mat'),
('Massage toàn thân', 'massage-toan-than'),
('Chăm sóc móng', 'cham-soc-mong');

INSERT INTO services (category_id, name, slug, description, duration_minutes, price) VALUES
(1, 'Chăm sóc da cơ bản', 'cham-soc-da-co-ban', 'Làm sạch sâu, dưỡng ẩm cho da mặt', 60, 350000),
(2, 'Massage thư giãn toàn thân', 'massage-thu-gian', 'Massage giảm căng thẳng, phục hồi năng lượng', 90, 500000),
(3, 'Chăm sóc móng tay/chân', 'cham-soc-mong', 'Cắt tỉa, sơn gel móng tay chân', 45, 250000);

INSERT INTO staff (full_name, phone, email, bio) VALUES
('Nguyễn Thị Lan', '0901234567', 'lan@spa.vn', 'Chuyên viên chăm sóc da 5 năm kinh nghiệm'),
('Trần Văn Minh', '0912345678', 'minh@spa.vn', 'Chuyên viên massage trị liệu');

INSERT INTO staff_services (staff_id, service_id) VALUES (1,1),(2,2),(1,3),(2,3);

INSERT INTO staff_schedule (staff_id, weekday, start_time, end_time) VALUES
(1,1,'08:00:00','17:00:00'),(1,2,'08:00:00','17:00:00'),(1,3,'08:00:00','17:00:00'),
(1,4,'08:00:00','17:00:00'),(1,5,'08:00:00','17:00:00'),
(2,1,'09:00:00','18:00:00'),(2,2,'09:00:00','18:00:00'),(2,3,'09:00:00','18:00:00'),
(2,4,'09:00:00','18:00:00'),(2,5,'09:00:00','18:00:00'),(2,6,'09:00:00','13:00:00');
