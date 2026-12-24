-- Migration: Bổ sung hồ sơ chăm sóc khách hàng, ngày nghỉ nhân viên, gói liệu trình, thẻ quà tặng và mã giảm giá
USE spa_booking;

-- 1. Hồ sơ chăm sóc dài hạn & hỗ trợ khách walk-in không có email
ALTER TABLE customers
    MODIFY COLUMN email VARCHAR(150) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS care_notes TEXT DEFAULT NULL AFTER avatar;

CREATE INDEX IF NOT EXISTS idx_customers_phone ON customers(phone);

-- 2. Ngày nghỉ phép đột xuất / ngày nghỉ lễ của spa
CREATE TABLE IF NOT EXISTS staff_time_off (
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

-- 3. Gói liệu trình nhiều buổi & theo dõi gói khách đã mua
CREATE TABLE IF NOT EXISTS service_packages (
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

CREATE TABLE IF NOT EXISTS customer_packages (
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

-- 4. Thẻ quà tặng
CREATE TABLE IF NOT EXISTS gift_cards (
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

-- 5. Mã giảm giá (Vouchers)
CREATE TABLE IF NOT EXISTS vouchers (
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

-- 6. Lưu thông tin giảm giá / gói / thẻ quà / nguồn đặt lịch trên appointments
ALTER TABLE appointments
    ADD COLUMN IF NOT EXISTS original_price DECIMAL(12,2) DEFAULT NULL AFTER duration_minutes,
    ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER original_price,
    ADD COLUMN IF NOT EXISTS final_price DECIMAL(12,2) DEFAULT NULL AFTER discount_amount,
    ADD COLUMN IF NOT EXISTS voucher_code VARCHAR(40) DEFAULT NULL AFTER final_price,
    ADD COLUMN IF NOT EXISTS gift_card_code VARCHAR(32) DEFAULT NULL AFTER voucher_code,
    ADD COLUMN IF NOT EXISTS customer_package_id INT DEFAULT NULL AFTER gift_card_code,
    ADD COLUMN IF NOT EXISTS booking_source ENUM('online','walk_in') NOT NULL DEFAULT 'online' AFTER customer_package_id;

-- 7. Dữ liệu mẫu gói liệu trình & mã giảm giá khởi tạo
INSERT IGNORE INTO service_packages (id, name, slug, description, service_id, total_sessions, price, duration_days, status) VALUES
(1, 'Gói Chăm Sóc Da 3 Buổi', 'goi-cham-soc-da-3-buoi', 'Liệu trình làm sạch sâu và cấp ẩm định kỳ 3 buổi cho làn da khỏe mịn.', 1, 3, 950000, 180, 'active'),
(2, 'Gói Massage Thư Giãn 5 Buổi', 'goi-massage-thu-gian-5-buoi', 'Tiết kiệm chi phí cho khách hàng massage giảm căng cơ hàng tuần.', 2, 5, 2200000, 365, 'active'),
(3, 'Gói Gold Facial 24K 3 Buổi', 'goi-gold-facial-3-buoi', 'Phục hồi và nâng cơ da chuyên sâu 3 buổi chuẩn bị cho sự kiện.', 4, 3, 3300000, 180, 'active'),
(4, 'Gói Hot Stone Trị Liệu 4 Buổi', 'goi-hot-stone-4-buoi', 'Trị liệu đá nóng Himalaya chuyên sâu 4 buổi giúp ngủ ngon và giảm đau mỏi vai gáy.', 6, 4, 2750000, 240, 'active'),
(5, 'Gói Detox Tảo Biển 3 Buổi', 'goi-detox-tao-bien-3-buoi', 'Thanh lọc cơ thể và làm mịn da toàn thân với tảo Nha Trang & muối hồng 3 buổi.', 8, 3, 2250000, 180, 'active'),
(6, 'Gói Aroma Ritual 5 Buổi', 'goi-aroma-ritual-5-buoi', 'Liệu pháp tinh dầu kết hợp xông hơi thảo mộc 5 buổi giúp tái tạo năng lượng định kỳ.', 9, 5, 3050000, 365, 'active');

INSERT IGNORE INTO vouchers (code, name, discount_type, discount_value, min_order, max_discount, usage_limit, start_date, end_date, status) VALUES
('LOTUS10', 'Ưu đãi khách hàng mới giảm 10%', 'percent', 10, 300000, 150000, 200, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'active'),
('CHAO50K', 'Giảm trực tiếp 50.000đ cho đơn từ 450.000đ', 'fixed', 50000, 450000, NULL, 100, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'active');
