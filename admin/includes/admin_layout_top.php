<?php
require_once __DIR__ . '/../../config/config.php';
requireAdminLogin();
$currentPage = basename($_SERVER['PHP_SELF']);
$adminRole = $_SESSION['admin_role'] ?? 'staff';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= isset($pageTitle) ? clean($pageTitle) . ' - Quản trị' : 'Quản trị' ?> - <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= filemtime(BASE_PATH . '/assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=<?= filemtime(BASE_PATH . '/assets/css/admin.css') ?>">
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <div class="admin-backdrop" id="admin-backdrop" aria-hidden="true"></div>
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Menu quản trị">
        <div class="admin-logo">
            <span class="admin-logo-mark">✿</span>
            <div style="flex:1;min-width:0">
                <strong><?= SITE_NAME ?></strong>
                <small>Quản lý Spa</small>
            </div>
            <button type="button" class="admin-close-btn" id="admin-close-btn" aria-label="Đóng menu quản trị">×</button>
        </div>
        <nav>
            <a href="<?= SITE_URL ?>/admin/index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Tổng quan</a>
            <a href="<?= SITE_URL ?>/admin/appointments.php" class="<?= $currentPage === 'appointments.php' ? 'active' : '' ?>">Lịch hẹn</a>
            <a href="<?= SITE_URL ?>/admin/payments.php" class="<?= $currentPage === 'payments.php' ? 'active' : '' ?>">Thanh toán</a>
            <a href="<?= SITE_URL ?>/admin/packages.php" class="<?= $currentPage === 'packages.php' ? 'active' : '' ?>">Gói &amp; Thẻ quà</a>
            <?php if (isSuperAdmin()): ?>
                <a href="<?= SITE_URL ?>/admin/services.php" class="<?= $currentPage === 'services.php' ? 'active' : '' ?>">Dịch vụ &amp; Danh mục</a>
                <a href="<?= SITE_URL ?>/admin/staff.php" class="<?= $currentPage === 'staff.php' ? 'active' : '' ?>">Nhân viên &amp; Ca làm</a>
                <a href="<?= SITE_URL ?>/admin/vouchers.php" class="<?= $currentPage === 'vouchers.php' ? 'active' : '' ?>">Mã giảm giá</a>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/admin/customers.php" class="<?= $currentPage === 'customers.php' ? 'active' : '' ?>">Khách hàng</a>
            <a href="<?= SITE_URL ?>/admin/reviews.php" class="<?= $currentPage === 'reviews.php' ? 'active' : '' ?>">Đánh giá</a>
            <a href="<?= SITE_URL ?>/admin/messages.php" class="<?= $currentPage === 'messages.php' ? 'active' : '' ?>">Liên hệ &amp; Quà tặng</a>
            <a href="<?= SITE_URL ?>/admin/email_logs.php" class="<?= $currentPage === 'email_logs.php' ? 'active' : '' ?>">Nhật ký email</a>
            <?php if (isLocalDemoEnabled() && isSuperAdmin()): ?>
                <a href="<?= SITE_URL ?>/admin/demo.php" class="<?= $currentPage === 'demo.php' ? 'active' : '' ?>">Kịch bản demo</a>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/index.php" target="_blank" rel="noopener">Xem website ↗</a>
            <a href="<?= SITE_URL ?>/admin/logout.php">Đăng xuất</a>
        </nav>
    </aside>
    <main class="admin-main">
        <div class="admin-topbar">
            <button type="button" class="admin-menu-btn" id="admin-menu-btn" aria-label="Mở menu quản trị" aria-expanded="false" aria-controls="admin-sidebar">☰</button>
            <div class="admin-topbar-user">
                <span>Xin chào, <strong><?= clean($_SESSION['admin_name'] ?? 'Admin') ?></strong></span>
                <span class="admin-role-pill"><?= clean(adminRoleLabel($adminRole)) ?></span>
            </div>
        </div>
        <div class="admin-content">
