<?php
require_once __DIR__ . '/../config/config.php';
requireAdminLogin();
$pageTitle = 'Liên hệ & Quà tặng';

$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$where = ' WHERE 1=1';
$params = [];
if ($search !== '') {
    $where .= ' AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ? OR subject LIKE ? OR message LIKE ?)';
    $params = array_fill(0, 5, "%$search%");
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM contact_messages $where");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT * FROM contact_messages $where ORDER BY created_at DESC, id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$messages = $stmt->fetchAll();

$subscribers = $pdo->query("SELECT * FROM subscribers ORDER BY created_at DESC LIMIT 50")->fetchAll();

require_once __DIR__ . '/includes/admin_layout_top.php';
?>
<h1>Liên hệ, yêu cầu thẻ quà &amp; bản tin</h1>

<form method="get" class="filter-bar">
    <div><label>Tìm tin nhắn</label><input type="text" name="q" placeholder="Tên, email, SĐT, chủ đề..." value="<?= clean($search) ?>"></div>
    <div><button type="submit" class="btn-primary">Tìm</button></div>
    <?php if ($search !== ''): ?>
        <div><a href="<?= SITE_URL ?>/admin/messages.php" class="btn-secondary">Xóa lọc</a></div>
    <?php endif; ?>
</form>

<div class="table-wrap">
<table class="data-table">
    <thead><tr><th>Thời gian</th><th>Khách hàng</th><th>Chủ đề</th><th>Nội dung</th></tr></thead>
    <tbody>
    <?php foreach ($messages as $m): ?>
        <tr>
            <td><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></td>
            <td>
                <strong><?= clean($m['full_name']) ?></strong><br>
                <small class="muted"><?= clean($m['email']) ?><?= $m['phone'] ? ' · ' . clean($m['phone']) : '' ?></small>
            </td>
            <td><strong><?= clean($m['subject'] ?: 'Liên hệ') ?></strong></td>
            <td><?= nl2br(clean($m['message'])) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$messages): ?><tr><td colspan="4">Chưa có tin nhắn liên hệ nào.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?= renderPagination($page, $totalPages, ['q' => $search]) ?>

<div class="card" style="margin-top:24px">
    <h3>Khách đăng ký bản tin (<?= count($subscribers) ?> gần nhất)</h3>
    <?php if (!$subscribers): ?>
        <p class="muted">Chưa có người đăng ký bản tin.</p>
    <?php else: ?>
        <ul class="admin-compact-list">
            <?php foreach ($subscribers as $sub): ?>
                <li>
                    <span><?= clean($sub['email']) ?></span>
                    <small class="muted"><?= date('d/m/Y H:i', strtotime($sub['created_at'])) ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
