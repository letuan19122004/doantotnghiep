-- Migration: Hệ thống xếp hạng thành viên & ưu đãi theo cấp bậc
USE spa_booking;

ALTER TABLE customers
    ADD COLUMN IF NOT EXISTS membership_tier ENUM('member','silver','gold','vip') NOT NULL DEFAULT 'member' AFTER care_notes;

ALTER TABLE appointments
    ADD COLUMN IF NOT EXISTS member_tier VARCHAR(20) DEFAULT NULL AFTER discount_amount,
    ADD COLUMN IF NOT EXISTS member_discount DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER member_tier;
