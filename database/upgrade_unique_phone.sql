-- Migration: Ràng buộc duy nhất (UNIQUE) cho số điện thoại khách hàng
USE spa_booking;

-- Chuẩn hóa chuỗi rỗng thành NULL (MySQL UNIQUE cho phép nhiều NULL)
UPDATE customers SET phone = NULL WHERE TRIM(COALESCE(phone, '')) = '';

-- Thay index thường bằng UNIQUE index trên cột phone
ALTER TABLE customers
    DROP INDEX IF EXISTS idx_customers_phone,
    ADD UNIQUE INDEX uq_customers_phone (phone);
