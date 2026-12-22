<?php
require_once __DIR__ . '/../config/config.php';
if (isCustomerLoggedIn()) redirect(SITE_URL . '/khachhang/taikhoan.php');
if (!googleIsConfigured()) {
    $pageTitle = 'Đăng nhập Google';
    require_once BASE_PATH . '/includes/header.php';
    echo '<div class="container pad-page" style="max-width:560px"><div class="alert alert-error">Đăng nhập Google chưa được cấu hình (thiếu GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET trong config/secrets.php).</div><p><a href="' . SITE_URL . '/khachhang/dangnhap.php" class="btn-secondary">Quay lại đăng nhập</a></p></div>';
    require_once BASE_PATH . '/includes/footer.php';
    exit;
}
$url = googleBuildAuthUrl();
redirect($url);