<?php
/**
 * Hộp thư thông báo của khách — đọc lại các email hệ thống đã gửi/lưu.
 */
require_once __DIR__ . '/../config/config.php';
requireCustomerLogin();

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([currentCustomerId()]);
$customer = $stmt->fetch();
if (!$customer) {
    redirect(SITE_URL . '/khachhang/dangnhap.php');
}

$typeLabels = [
    'auth_otp'              => 'Mã xác thực OTP',
    'password_reset'        => 'Đặt lại mật khẩu',
    'password_changed'      => 'Đổi mật khẩu',
    'booking_created'       => 'Xác nhận đặt lịch',
    'appointment_rescheduled' => 'Đổi lịch hẹn',
    'payment_success'       => 'Thanh toán thành công',
    'payment_failed'        => 'Thanh toán chưa xong',
    'appointment_cancelled' => 'Đã huỷ lịch hẹn',
    'appointment_reminder'  => 'Nhắc lịch hẹn',
    'general'               => 'Thông báo',
];

$openId = (int) ($_GET['open'] ?? 0);

$stmt = $pdo->prepare("SELECT id, to_email, subject, body_html, type, status, created_at
    FROM email_logs
    WHERE customer_id = ? OR to_email = ?
    ORDER BY created_at DESC, id DESC
    LIMIT 100");
$stmt->execute([currentCustomerId(), $customer['email']]);
$mails = $stmt->fetchAll();

$open = null;
foreach ($mails as $m) {
    if ((int) $m['id'] === $openId) {
        $open = $m;
        break;
    }
}

$pageTitle = 'Thông báo';
require_once __DIR__ . '/../includes/header.php';
renderPageHero('Thông báo', 'Mọi email Maison gửi cho bạn: xác nhận, thanh toán, nhắc lịch.', 'hero_inner');
?>
<div class="container pad-page">
    <div class="inbox-grid">
        <div class="inbox-list">
            <p class="eyebrow">Inbox · <?= count($mails) ?> thư</p>
            <?php if (!$mails): ?>
                <p>Chưa có thông báo nào. Sau khi <a href="<?= pageUrl('dat-lich.php') ?>">đặt lịch</a>, email xác nhận sẽ xuất hiện ở đây.</p>
            <?php else: ?>
                <ul class="mail-list">
                    <?php foreach ($mails as $m): ?>
                        <li class="<?= (int)$m['id'] === $openId ? 'active' : '' ?>">
                            <a href="?open=<?= (int)$m['id'] ?>">
                                <span class="mail-type"><?= clean($typeLabels[$m['type']] ?? $m['type']) ?></span>
                                <strong><?= clean($m['subject']) ?></strong>
                                <span class="mail-date"><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?>
                                    · <?= $m['status'] === 'sent' ? 'đã gửi' : ($m['status'] === 'failed' ? 'gửi lỗi' : 'đã lưu') ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="inbox-view">
            <?php if ($open): ?>
                <p class="eyebrow"><?= clean($typeLabels[$open['type']] ?? $open['type']) ?> · <?= date('d/m/Y H:i', strtotime($open['created_at'])) ?></p>
                <h2><?= clean($open['subject']) ?></h2>
                <p class="muted">Đến: <?= clean($open['to_email']) ?></p>
                <iframe class="mail-frame" sandbox="" srcdoc="<?= htmlspecialchars($open['body_html'], ENT_QUOTES, 'UTF-8') ?>" title="Nội dung email"></iframe>
            <?php else: ?>
                <p class="eyebrow">Preview</p>
                <h2>Chọn một thông báo</h2>
                <p>Bấm vào thư ở danh sách bên cạnh để xem nội dung đầy đủ.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
