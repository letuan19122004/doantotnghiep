<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
session_start();

define('SITE_NAME', 'Lotus Spa');
define('SITE_URL', 'http://localhost/spa-booking');
define('BASE_PATH', dirname(__DIR__));

if (is_file(__DIR__ . '/secrets.php')) {
    require_once __DIR__ . '/secrets.php';
}

if (!defined('OLLAMA_URL')) define('OLLAMA_URL', getenv('OLLAMA_URL') ?: 'http://127.0.0.1:11435');
if (!defined('OLLAMA_MODEL')) define('OLLAMA_MODEL', getenv('OLLAMA_MODEL') ?: 'qwen3:4b-instruct');

if (!defined('MAIL_DRIVER')) define('MAIL_DRIVER', 'smtp');
if (!defined('SMTP_HOST')) define('SMTP_HOST', 'smtp.gmail.com');
if (!defined('SMTP_PORT')) define('SMTP_PORT', 587);
if (!defined('SMTP_USER')) define('SMTP_USER', getenv('SMTP_USER') ?: '');
if (!defined('SMTP_PASS')) define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
if (!defined('SMTP_FROM_NAME')) define('SMTP_FROM_NAME', 'LOTUS SPA LUXURY');

if (!defined('VNPAY_MODE')) define('VNPAY_MODE', 'mock');
if (!defined('VNPAY_TMN_CODE')) define('VNPAY_TMN_CODE', 'LOTUSSPA01');
if (!defined('VNPAY_HASH_SECRET')) define('VNPAY_HASH_SECRET', getenv('VNPAY_HASH_SECRET') ?: '');
if (!defined('VNPAY_URL')) define('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html');
if (!defined('VNPAY_RETURN_URL')) define('VNPAY_RETURN_URL', SITE_URL . '/thanhtoan/ketqua-vnpay.php');

// Tài khoản nhận tiền chuyển khoản qua mã VietQR — ĐANG LÀ STK MẪU, thay bằng tài khoản thật khi chạy chính thức
if (!defined('BANK_QR_BIN')) define('BANK_QR_BIN', '970422');            // Mã BIN ngân hàng nhận (970422 = MB Bank)
if (!defined('BANK_QR_ACCOUNT_NO')) define('BANK_QR_ACCOUNT_NO', '0123456789999');
if (!defined('BANK_QR_ACCOUNT_NAME')) define('BANK_QR_ACCOUNT_NAME', 'LOTUS SPA LUXURY');
if (!defined('BANK_QR_BANK_NAME')) define('BANK_QR_BANK_NAME', 'MB Bank (Ngân hàng Quân Đội)');

if (!defined('GOOGLE_CLIENT_ID')) define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
if (!defined('GOOGLE_CLIENT_SECRET')) define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
if (!defined('GOOGLE_REDIRECT_URI')) define('GOOGLE_REDIRECT_URI', SITE_URL . '/khachhang/google_callback.php');

require_once __DIR__ . '/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/content.php';
require_once BASE_PATH . '/includes/vnpay.php';
require_once BASE_PATH . '/includes/mailer.php';
require_once BASE_PATH . '/includes/google_oauth.php';
