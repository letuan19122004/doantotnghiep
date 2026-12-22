<?php
/**
 * Nhật ký email hệ thống — xem lại mọi thông báo đã gửi/lưu.
 */
$pageTitle = 'Nhật ký email';
require_once __DIR__ . '/includes/admin_layout_top.php';

$types = [
    'auth_otp'              => 'Mã xác thực OTP',
    'password_reset'        => 'Đặt lại mật khẩu',
    'password_changed'      => 'Đổi mật khẩu',
    'booking_created'       => 'Xác nhận đặt lịch',
    'appointment_rescheduled' => 'Đổi lịch hẹn',
    'payment_success'       => 'Thanh toán thành công',
    'payment_failed'        => 'Thanh toán thất bại',
    'appointment_cancelled' => 'Huỷ lịch hẹn',
    'appointment_reminder'  => 'Nhắc lịch hẹn',
    'general'               => 'Khác',
];

$filterType = clean($_GET['type'] ?? '');
$search = clean($_GET['q'] ?? '');
$viewId = (int) ($_GET['view'] ?? 0);

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$where = ' WHERE 1=1';
$params = [];
if ($filterType !== '') {
    $where .= " AND type = ?";
    $params[] = $filterType;
}
if ($search !== '') {
    $where .= " AND (to_email LIKE ? OR subject LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM email_logs $where");
$countStmt->execute($params);
$totalPages = max(1, (int) ceil((int) $countStmt->fetchColumn() / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT id, customer_id, to_email, subject, type, status, created_at FROM email_logs $where ORDER BY created_at DESC, id DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$stats = $pdo->query("SELECT type, COUNT(*) AS total FROM email_logs GROUP BY type")->fetchAll();

$viewMail = null;
if ($viewId) {
    $stmt = $pdo->prepare("SELECT * FROM email_logs WHERE id = ?");
    $stmt->execute([$viewId]);
    $viewMail = $stmt->fetch();
}
?>
<h1>Nhật ký email</h1>
<p class="muted">Chế độ gửi hiện tại: <strong><?= MAIL_DRIVER ?></strong>
    <?= MAIL_DRIVER === 'file' ? '(lưu HTML vào storage/mail + bảng email_logs, không gửi ra ngoài)' : '(gửi qua SMTP ' . SMTP_HOST . ')' ?>
</p>

<div class="filter-bar">
    <?php foreach ($stats as $s): ?>
        <div><label><?= clean($types[$s['type']] ?? $s['type']) ?></label><strong><?= (int)$s['total'] ?></strong></div>
    <?php endforeach; ?>
    <?php if (!$stats): ?><div><label>Chưa có email nào</label></div><?php endif; ?>
</div>

<form method="get" class="filter-bar">
    <div>
        <label>Loại</label>
        <select name="type">
            <option value="">— Tất cả —</option>
            <?php foreach ($types as $k => $v): ?>
                <option value="<?= $k ?>" <?= $filterType === $k ? 'selected' : '' ?>><?= clean($v) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div><label>Tìm kiếm</label><input type="text" name="q" placeholder="Email hoặc tiêu đề..." value="<?= clean($search) ?>"></div>
    <div><button type="submit" class="btn-primary">Lọc</button></div>
    <div><a href="<?= SITE_URL ?>/admin/email_logs.php" class="btn-small">Xoá lọc</a></div>
</form>

<?php if ($viewMail): ?>
    <h2>Nội dung thư #<?= (int)$viewMail['id'] ?></h2>
    <p><strong>Đến:</strong> <?= clean($viewMail['to_email']) ?> ·
       <strong>Tiêu đề:</strong> <?= clean($viewMail['subject']) ?> ·
       <strong>Lúc:</strong> <?= date('d/m/Y H:i:s', strtotime($viewMail['created_at'])) ?></p>
    <iframe class="admin-mail-iframe" sandbox=""
        srcdoc="<?= htmlspecialchars($viewMail['body_html'], ENT_QUOTES, 'UTF-8') ?>" title="Nội dung email"></iframe>
    <p><a href="<?= SITE_URL ?>/admin/email_logs.php" class="btn-small">← Về danh sách</a></p>
<?php endif; ?>

<div class="table-wrap">
<table class="data-table">
    <thead><tr><th>#</th><th>Thời gian</th><th>Người nhận</th><th>Loại</th><th>Tiêu đề</th><th>Trạng thái</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($logs as $l): ?>
        <tr>
            <td><?= (int)$l['id'] ?></td>
            <td><?= date('d/m/Y H:i', strtotime($l['created_at'])) ?></td>
            <td><?= clean($l['to_email']) ?></td>
            <td><?= clean($types[$l['type']] ?? $l['type']) ?></td>
            <td><?= clean($l['subject']) ?></td>
            <td><span class="badge badge-<?= $l['status'] === 'failed' ? 'cancelled' : ($l['status'] === 'sent' ? 'confirmed' : 'pending') ?>">
                <?= $l['status'] === 'sent' ? 'Đã gửi' : ($l['status'] === 'failed' ? 'Lỗi' : 'Đã lưu') ?></span></td>
            <td><a href="?view=<?= (int)$l['id'] ?>" class="btn-small btn-primary">Xem</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$logs): ?><tr><td colspan="7">Không có email nào khớp bộ lọc.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?= renderPagination($page, $totalPages, ['type' => $filterType, 'q' => $search]) ?>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
