<?php
/**
 * File mẫu cấu hình bí mật local — sao chép thành `config/secrets.php` và điền giá trị thực tế.
 * Lưu ý: `config/secrets.php` đã được đưa vào `.gitignore`, tuyệt đối không commit lên GitHub.
 */

// Cấu hình gửi email: 'file' (lưu HTML vào storage/mail để dev offline) hoặc 'smtp' (gửi Gmail thật)
define('MAIL_DRIVER', 'file');
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-spa-email@gmail.com');
define('SMTP_PASS', 'your-16-char-app-password');
define('SMTP_FROM_NAME', 'LOTUS SPA');

// Cấu hình Google OAuth 2.0 (tùy chọn)
define('GOOGLE_CLIENT_ID', '');
define('GOOGLE_CLIENT_SECRET', '');

// Cấu hình thanh toán VNPay: 'mock' (cổng ảo local) hoặc 'sandbox' / production
define('VNPAY_MODE', 'mock');
define('VNPAY_TMN_CODE', 'LOTUSSPA01');
define('VNPAY_HASH_SECRET', '');

// Cấu hình AI Chatbot Ollama local (tùy chọn)
define('OLLAMA_URL', 'http://127.0.0.1:11435');
define('OLLAMA_MODEL', 'qwen3:4b-instruct');
