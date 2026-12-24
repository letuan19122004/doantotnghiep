<?php
require_once __DIR__ . '/../config/config.php';
requireCustomerLogin();

$customerId = currentCustomerId();
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customerId]);
$customer = $stmt->fetch();
if (!$customer) {
    redirect(SITE_URL . '/khachhang/dangnhap.php');
}
$membership = getCustomerMembershipInfo($pdo, (int) $customerId, $customer['membership_tier'] ?? null);

$profileError = '';
$profileSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        $profileError = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
    } else {
        $newName = trim((string) ($_POST['full_name'] ?? ''));
        $newPhone = normalizePhoneNumber((string) ($_POST['phone'] ?? ''));
        $newCareNotes = trim((string) ($_POST['care_notes'] ?? ''));
        if ($newName === '' || mb_strlen($newName) > 100) {
            $profileError = 'Vui lòng nhập họ tên hợp lệ (tối đa 100 ký tự).';
        } elseif (!preg_match('/^0\d{9,10}$/', $newPhone)) {
            $profileError = 'Số điện thoại không hợp lệ (bắt đầu bằng 0, 10–11 số).';
        } elseif (isCustomerPhoneTaken($pdo, $newPhone, (int) $customerId)) {
            $profileError = 'Số điện thoại này đã được sử dụng bởi một tài khoản khác.';
        } elseif (mb_strlen($newCareNotes) > 1000) {
            $profileError = 'Ghi chú chăm sóc tối đa 1000 ký tự.';
        } else {
            try {
                $pdo->prepare("UPDATE customers SET full_name = ?, phone = ?, care_notes = ? WHERE id = ?")
                    ->execute([$newName, $newPhone, $newCareNotes ?: null, $customerId]);
                $_SESSION['customer_name'] = $newName;
                $customer['full_name'] = $newName;
                $customer['phone'] = $newPhone;
                $customer['care_notes'] = $newCareNotes;
                $profileSuccess = 'Đã cập nhật thông tin hồ sơ.';
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $profileError = 'Số điện thoại này đã được sử dụng bởi một tài khoản khác.';
                } else {
                    throw $e;
                }
            }
        }
    }
}

$stmt = $pdo->prepare("SELECT a.*, s.name AS service_name, st.full_name AS staff_name FROM appointments a
    JOIN services s ON s.id = a.service_id
    LEFT JOIN staff st ON st.id = a.staff_id
    WHERE a.customer_id = ? AND a.appointment_date >= CURDATE() AND a.status != 'cancelled'
    ORDER BY a.appointment_date, a.appointment_time LIMIT 4");
$stmt->execute([$customerId]);
$upcoming = $stmt->fetchAll();

// Thông báo email gần nhất
$mailCount = 0;
$recentMails = [];
try {
    $stmt = $pdo->prepare("SELECT id, subject, type, created_at FROM email_logs
        WHERE customer_id = ? OR to_email = ?
        ORDER BY created_at DESC, id DESC LIMIT 3");
    $stmt->execute([$customerId, $customer['email']]);
    $recentMails = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM email_logs WHERE customer_id = ? OR to_email = ?");
    $stmt->execute([$customerId, $customer['email']]);
    $mailCount = (int) $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log('dashboard mails: ' . $e->getMessage());
}

$activePackages = [];
try {
    $pStmt = $pdo->prepare("SELECT cp.*, sp.name AS package_name, sp.service_id, s.name AS service_name
        FROM customer_packages cp
        JOIN service_packages sp ON sp.id = cp.package_id
        JOIN services s ON s.id = sp.service_id
        WHERE cp.customer_id = ? AND cp.status = 'active' AND cp.remaining_sessions > 0
        ORDER BY cp.payment_status = 'paid' DESC, cp.id DESC");
    $pStmt->execute([$customerId]);
    $activePackages = $pStmt->fetchAll();
} catch (PDOException $e) {
    error_log('dashboard packages: ' . $e->getMessage());
}

$pageTitle = 'Tài khoản của tôi';
require_once __DIR__ . '/../includes/header.php';
renderPageHero('Xin chào, ' . $customer['full_name'], 'Hồ sơ, lịch sắp tới, và lối tắt vào Maison.', 'hero_inner');
?>
<div class="container pad-page">
    <?php if (($_GET['msg'] ?? '') === 'registered'): ?>
        <div class="alert alert-success">Đăng ký thành công! Chào mừng bạn đến với Lotus Spa.</div>
    <?php endif; ?>

    <div class="member-status-card tier-card-<?= clean($membership['code']) ?>">
        <div class="member-status-top">
            <div>
                <p class="eyebrow" style="margin-bottom:4px">Hạng thành viên Lotus</p>
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                    <h2 style="margin:0"><?= clean($membership['name']) ?></h2>
                    <span class="tier-badge tier-<?= clean($membership['code']) ?>"><?= clean($membership['short_name']) ?></span>
                </div>
                <p class="muted" style="margin:6px 0 0">
                    Tổng chi tiêu tích lũy: <strong style="color:var(--ink)"><?= formatMoney($membership['total_spent']) ?></strong>
                    <?php if ($membership['discount_percent'] > 0): ?>
                        · Ưu đãi hiện tại: <strong style="color:var(--primary)">Giảm <?= (int) $membership['discount_percent'] ?>% tự động</strong> mọi dịch vụ
                    <?php else: ?>
                        · Tích lũy từ <strong>2.000.000 đ</strong> để nhận ưu đãi giảm giá tự động
                    <?php endif; ?>
                </p>
            </div>
            <a href="<?= pageUrl('khampha/thanhvien.php') ?>" class="btn-secondary">Xem bảng quyền lợi →</a>
        </div>

        <div class="tier-progress-wrap">
            <div class="tier-progress-head">
                <?php if ($membership['next_tier']): ?>
                    <span>Tiến độ lên <strong><?= clean($membership['next_tier']['name']) ?></strong> (giảm <?= (int) $membership['next_tier']['discount_percent'] ?>%)</span>
                    <span>Còn thiếu <strong><?= formatMoney($membership['amount_to_next']) ?></strong></span>
                <?php else: ?>
                    <span>Bạn đã đạt <strong>hạng thành viên cao nhất</strong> tại Lotus Spa!</span>
                    <strong>100%</strong>
                <?php endif; ?>
            </div>
            <div class="tier-progress-bar" role="progressbar" aria-valuenow="<?= (int) $membership['progress_percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="tier-progress-fill" style="width:<?= (int) $membership['progress_percent'] ?>%"></div>
            </div>
        </div>

        <ul class="member-perks-inline">
            <?php foreach ($membership['perks'] as $perk): ?>
                <li><?= clean($perk) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="dashboard-grid">
        <div class="card">
            <p class="eyebrow">Profile</p>
            <h3>Hồ sơ</h3>
            <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:20px; padding-bottom:20px; border-bottom:1px solid var(--line);">
                <img src="<?= clean(getCustomerAvatarUrl($customer)) ?>" alt="<?= clean($customer['full_name']) ?>" class="avatar" style="width:72px; height:72px; border:2px solid var(--primary-soft); flex-shrink:0;">
                <div style="min-width:0; flex:1">
                    <h4 style="margin:0 0 4px 0; font-size:18px; overflow-wrap:anywhere"><?= clean($customer['full_name']) ?></h4>
                    <a href="<?= SITE_URL ?>/khachhang/sua-avatar.php" style="color:var(--primary); font-size:14px; font-weight:600;">Thay đổi avatar →</a>
                </div>
            </div>
            <?php if ($profileError): ?><div class="alert alert-error"><?= clean($profileError) ?></div><?php endif; ?>
            <?php if ($profileSuccess): ?><div class="alert alert-success"><?= clean($profileSuccess) ?></div><?php endif; ?>
            <p><strong>Email:</strong> <?= clean($customer['email']) ?></p>
            <form method="post" style="margin-bottom:20px">
                <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                <input type="hidden" name="update_profile" value="1">
                <label>Họ và tên</label>
                <input type="text" name="full_name" required maxlength="100" value="<?= clean($customer['full_name']) ?>">
                <label>Số điện thoại</label>
                <input type="tel" name="phone" required pattern="0[0-9]{9,10}" maxlength="11" value="<?= clean($customer['phone'] ?? '') ?>">
                <label>Lưu ý chăm sóc (loại da, dị ứng, lực tay...)</label>
                <textarea name="care_notes" rows="2" maxlength="1000" placeholder="VD: Da nhạy cảm, thích lực tay nhẹ..."><?= clean($customer['care_notes'] ?? '') ?></textarea>
                <button type="submit" class="btn-secondary" style="margin-top:14px;width:100%">Lưu hồ sơ</button>
            </form>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold">Đặt lịch mới</a>
                <a href="<?= SITE_URL ?>/khachhang/dangxuat.php" class="btn-secondary">Đăng xuất</a>
            </div>
        </div>

        <div class="card">
            <p class="eyebrow">Upcoming</p>
            <h3>Lịch hẹn sắp tới</h3>
            <?php if (!$upcoming): ?>
                <p>Chưa có lịch. <a href="<?= pageUrl('dat-lich.php') ?>">Giữ một khung giờ</a>.</p>
            <?php else: ?>
                <ul class="appointment-list">
                <?php foreach ($upcoming as $a): ?>
                    <li>
                        <strong><?= clean($a['service_name']) ?></strong><br>
                        <?= date('d/m/Y', strtotime($a['appointment_date'])) ?> · <?= substr($a['appointment_time'],0,5) ?>
                        <?= $a['staff_name'] ? ' · ' . clean($a['staff_name']) : '' ?>
                        <span class="badge badge-<?= clean($a['status']) ?>"><?= statusLabel($a['status']) ?></span>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/khachhang/lichhen.php">Quản lý / đổi / hủy lịch →</a>
        </div>

        <div class="card">
            <p class="eyebrow">Inbox</p>
            <h3>Thông báo <?= $mailCount ? '(' . $mailCount . ')' : '' ?></h3>
            <?php if (!$recentMails): ?>
                <p>Chưa có email nào. Xác nhận đặt lịch, thanh toán và nhắc lịch sẽ hiện ở đây.</p>
            <?php else: ?>
                <ul class="appointment-list">
                <?php foreach ($recentMails as $m): ?>
                    <li>
                        <a href="<?= SITE_URL ?>/khachhang/thongbao.php?open=<?= (int)$m['id'] ?>"><?= clean($m['subject']) ?></a><br>
                        <span class="muted"><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></span>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/khachhang/thongbao.php">Mở hộp thư →</a>
        </div>

        <div class="card">
            <p class="eyebrow">Gói liệu trình</p>
            <h3>Gói của tôi</h3>
            <?php if (!$activePackages): ?>
                <p>Bạn chưa đăng ký gói liệu trình nhiều buổi nào.</p>
            <?php else: ?>
                <ul class="appointment-list">
                <?php foreach ($activePackages as $ap): ?>
                    <li>
                        <strong><?= clean($ap['package_name']) ?></strong>
                        <span class="muted">· <?= clean($ap['service_name']) ?></span><br>
                        Còn <strong><?= (int) $ap['remaining_sessions'] ?>/<?= (int) $ap['total_sessions'] ?></strong> buổi
                        <?php if (!empty($ap['expires_at'])): ?>
                            · <span class="muted">HSD: <?= date('d/m/Y', strtotime($ap['expires_at'])) ?></span>
                        <?php endif; ?>
                        · <span class="badge badge-<?= $ap['payment_status'] === 'paid' ? 'paid' : 'unpaid' ?>"><?= $ap['payment_status'] === 'paid' ? 'Đã kích hoạt' : 'Chờ kích hoạt' ?></span>
                        <?php if ($ap['payment_status'] === 'paid' && (empty($ap['expires_at']) || $ap['expires_at'] >= date('Y-m-d'))): ?>
                            <br><a href="<?= pageUrl('dat-lich.php?service_id=' . (int) $ap['service_id'] . '&amp;package_id=' . (int) $ap['id']) ?>" style="font-size:13px">Đặt lịch bằng gói →</a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <a href="<?= pageUrl('dichvu/goi.php') ?>">Xem các gói liệu trình →</a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
