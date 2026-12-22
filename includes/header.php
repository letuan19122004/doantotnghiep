<?php require_once __DIR__ . '/../config/config.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= isset($pageTitle) ? clean($pageTitle) . ' — ' . SITE_NAME : SITE_NAME ?></title>
<meta name="description" content="<?= clean($pageDesc ?? 'Lotus Spa — maison de beauté tại Sài Gòn. Massage trị liệu, chăm sóc da, liệu trình vàng và không gian riêng tư.') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= filemtime(BASE_PATH . '/assets/css/style.css') ?>">
</head>
<body>
<?php if (isDemoCustomerSession()): ?>
    <div class="announce-bar">Đang xem với tài khoản khách demo · <a href="<?= SITE_URL ?>/admin/demo.php">Về quản trị Demo</a></div>
<?php endif; ?>
<div class="announce-bar" id="announce-bar">
    Ưu đãi mùa thu — giảm 20% liệu trình Lotus Gold đến 30/09
    <button type="button" id="announce-close" aria-label="Đóng">×</button>
</div>
<header class="site-header" id="site-header">
    <div class="container">
        <div class="topbar">
            <span>123 Đường Hoa Sen, Quận 1, TP. Hồ Chí Minh</span>
            <span>08:00 — 21:00 · Tất cả các ngày</span>
            <a href="tel:19001234">Hotline 1900 1234</a>
        </div>
        <div class="header-inner">
            <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Mở menu" aria-expanded="false" aria-controls="main-nav"><span></span></button>
            <a href="<?= SITE_URL ?>/index.php" class="logo">
                <span class="logo-mark">✿</span>
                <span class="logo-text">
                    <strong>LOTUS SPA</strong>
                    <small>Chăm sóc &amp; Thư giãn</small>
                </span>
            </a>
            <div class="nav-backdrop" id="nav-backdrop" aria-hidden="true"></div>
            <nav class="main-nav" id="main-nav" aria-label="Điều hướng chính">
                <div class="nav-drawer-head">
                    <a href="<?= SITE_URL ?>/index.php" class="logo">
                        <span class="logo-mark">✿</span>
                        <span class="logo-text">
                            <strong>LOTUS SPA</strong>
                            <small>Chăm sóc &amp; Thư giãn</small>
                        </span>
                    </a>
                    <button type="button" class="nav-close" id="nav-close" aria-label="Đóng menu">×</button>
                </div>
                <a href="<?= SITE_URL ?>/index.php" class="<?= isActiveNav('index.php') ?>">Trang chủ</a>
                <div class="has-sub <?= isActiveNav(['trang/dichvu/index.php','trang/dichvu/chitiet.php']) ?>">
                    <div class="nav-sub-row">
                        <a class="nav-link" href="<?= pageUrl('dichvu/') ?>">Dịch vụ</a>
                        <button type="button" class="sub-toggle" aria-expanded="false" aria-label="Mở danh mục Dịch vụ">▾</button>
                    </div>
                    <div class="submenu">
                        <a href="<?= pageUrl('dichvu/') ?>">Toàn bộ menu</a>
                        <a href="<?= pageUrl('dichvu/') ?>#cham-soc-da-mat">Chăm sóc da</a>
                        <a href="<?= pageUrl('dichvu/') ?>#massage-toan-than">Massage trị liệu</a>
                        <a href="<?= pageUrl('dichvu/') ?>#cham-soc-co-the">Chăm sóc cơ thể</a>
                        <a href="<?= pageUrl('dichvu/goi.php') ?>">Gói liệu trình</a>
                    </div>
                </div>
                <a href="<?= pageUrl('dichvu/goi.php') ?>" class="<?= isActiveNav('trang/dichvu/goi.php') ?>">Gói liệu trình</a>
                <div class="has-sub <?= isActiveNav(['trang/gioithieu.php','trang/khampha/','trang/nhatky/']) ?>">
                    <div class="nav-sub-row">
                        <a class="nav-link" href="<?= pageUrl('gioithieu.php') ?>">Khám phá</a>
                        <button type="button" class="sub-toggle" aria-expanded="false" aria-label="Mở danh mục Khám phá">▾</button>
                    </div>
                    <div class="submenu">
                        <a href="<?= pageUrl('gioithieu.php') ?>">Câu chuyện Maison</a>
                        <a href="<?= pageUrl('khampha/doingu.php') ?>">Đội ngũ chuyên viên</a>
                        <a href="<?= pageUrl('khampha/khonggian.php') ?>">Không gian</a>
                        <a href="<?= pageUrl('khampha/thanhvien.php') ?>">Thành viên Lotus</a>
                        <a href="<?= pageUrl('khampha/quatang.php') ?>">Thẻ quà tặng</a>
                        <a href="<?= pageUrl('nhatky/') ?>">Nhật ký sắc đẹp</a>
                    </div>
                </div>
                <a href="<?= pageUrl('lienhe.php') ?>" class="<?= isActiveNav('trang/lienhe.php') ?>">Liên hệ</a>
                <div class="nav-mobile-only">
                    <?php if (isCustomerLoggedIn()): ?>
                        <a href="<?= SITE_URL ?>/khachhang/taikhoan.php">Tài khoản của tôi</a>
                        <a href="<?= SITE_URL ?>/khachhang/lichhen.php">Lịch hẹn của tôi</a>
                        <a href="<?= SITE_URL ?>/khachhang/thongbao.php">Thông báo</a>
                        <a href="<?= SITE_URL ?>/khachhang/dangxuat.php">Đăng xuất</a>
                    <?php else: ?>
                        <a href="<?= SITE_URL ?>/khachhang/dangnhap.php">Đăng nhập</a>
                        <a href="<?= SITE_URL ?>/khachhang/dangky.php">Đăng ký</a>
                    <?php endif; ?>
                </div>
            </nav>
            <div class="header-actions">
                <?php
                $loggedCustomer = null;
                if (isCustomerLoggedIn()) {
                    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ? AND status = 'active'");
                    $stmt->execute([currentCustomerId()]);
                    $loggedCustomer = $stmt->fetch() ?: null;
                }
                if ($loggedCustomer):
                ?>
                    <a class="hide-sm" href="<?= SITE_URL ?>/khachhang/thongbao.php" title="Thông báo">Thông báo</a>
                    <a class="hide-sm user-profile-link" href="<?= SITE_URL ?>/khachhang/taikhoan.php">
                        <img src="<?= clean(getCustomerAvatarUrl($loggedCustomer)) ?>" alt="<?= clean($loggedCustomer['full_name']) ?>" class="header-avatar" width="32" height="32">
                        <span><?= clean($loggedCustomer['full_name']) ?></span>
                    </a>
                <?php else: ?>
                    <a class="hide-sm" href="<?= SITE_URL ?>/khachhang/dangnhap.php">Đăng nhập</a>
                <?php endif; ?>
                <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold">Đặt lịch</a>
            </div>
        </div>
    </div>
</header>
<main>
