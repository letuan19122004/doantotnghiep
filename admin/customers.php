<?php
require_once __DIR__ . '/../config/config.php';
requireAdminLogin();
$pageTitle = 'Khách hàng';

$feedback = $_SESSION['customers_feedback'] ?? null;
unset($_SESSION['customers_feedback']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
    }

    $redirectUrl = SITE_URL . '/admin/customers.php?' . http_build_query([
        'q' => $_GET['q'] ?? '',
        'status' => $_GET['status'] ?? '',
        'page' => $_GET['page'] ?? 1,
    ]);

    if (isset($_POST['toggle_status'])) {
        $id = (int) ($_POST['customer_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT status FROM customers WHERE id = ?");
        $stmt->execute([$id]);
        $current = $stmt->fetchColumn();
        if ($current !== false) {
            $new = $current === 'active' ? 'blocked' : 'active';
            $pdo->prepare("UPDATE customers SET status = ? WHERE id = ?")->execute([$new, $id]);
            $_SESSION['customers_feedback'] = ['Đã cập nhật trạng thái tài khoản.', true];
        }
        redirect($redirectUrl);
    }

    if (isset($_POST['save_notes'])) {
        $id = (int) ($_POST['customer_id'] ?? 0);
        $notes = trim((string) ($_POST['care_notes'] ?? ''));
        $pdo->prepare("UPDATE customers SET care_notes = ? WHERE id = ?")
            ->execute([$notes !== '' ? $notes : null, $id]);
        $_SESSION['customers_feedback'] = ['Đã lưu ghi chú chăm sóc khách hàng.', true];
        redirect($redirectUrl);
    }

    if (isset($_POST['set_tier']) && isSuperAdmin()) {
        $id = (int) ($_POST['customer_id'] ?? 0);
        $newTier = trim((string) ($_POST['membership_tier'] ?? 'member'));
        $validTiers = array_keys(membershipTiers());
        if ($id > 0 && in_array($newTier, $validTiers, true)) {
            $pdo->prepare("UPDATE customers SET membership_tier = ? WHERE id = ?")
                ->execute([$newTier, $id]);
            $tierCfg = getMembershipTierConfig($newTier);
            $_SESSION['customers_feedback'] = ['Đã cập nhật hạng thành viên thành ' . $tierCfg['name'] . '.', true];
        }
        redirect($redirectUrl);
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$filterStatus = $_GET['status'] ?? '';
if (!in_array($filterStatus, ['active', 'blocked'], true)) $filterStatus = '';
$filterTier = $_GET['tier'] ?? '';
$allTiers = membershipTiers();
if (!isset($allTiers[$filterTier])) $filterTier = '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$where = ' WHERE 1=1';
$params = [];
if ($search !== '') {
    $where .= " AND (c.full_name LIKE ? OR c.email LIKE ? OR c.phone LIKE ? OR c.care_notes LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%", "%$search%"];
}
if ($filterStatus !== '') {
    $where .= " AND c.status = ?";
    $params[] = $filterStatus;
}
if ($filterTier !== '') {
    $where .= " AND c.membership_tier = ?";
    $params[] = $filterTier;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers c $where");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT c.*, COUNT(a.id) AS total_appointments,
        COALESCE(SUM(CASE WHEN a.payment_status = 'paid' AND a.status != 'cancelled' THEN COALESCE(a.final_price, s.price) ELSE 0 END), 0)
        + COALESCE((SELECT SUM(cp.paid_amount) FROM customer_packages cp WHERE cp.customer_id = c.id AND cp.payment_status = 'paid' AND cp.status != 'cancelled'), 0) AS total_spent
        FROM customers c
        LEFT JOIN appointments a ON a.customer_id = c.id
        LEFT JOIN services s ON s.id = a.service_id
        $where
        GROUP BY c.id ORDER BY total_spent DESC, c.created_at DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

require_once __DIR__ . '/includes/admin_layout_top.php';
?>
<h1>Quản lý khách hàng &amp; hồ sơ chăm sóc</h1>

<?php if ($feedback): ?>
    <div class="alert <?= $feedback[1] ? 'alert-success' : 'alert-error' ?>"><?= clean($feedback[0]) ?></div>
<?php endif; ?>

<form method="get" class="filter-bar">
    <div><label>Tìm kiếm</label><input type="text" name="q" placeholder="Tên, email, SĐT, ghi chú..." value="<?= clean($search) ?>"></div>
    <div>
        <label>Hạng thành viên</label>
        <select name="tier">
            <option value="">Tất cả hạng</option>
            <?php foreach ($allTiers as $tCode => $tCfg): ?>
                <option value="<?= clean($tCode) ?>" <?= $filterTier === $tCode ? 'selected' : '' ?>><?= clean($tCfg['short_name']) ?> (-<?= (int) $tCfg['discount_percent'] ?>%)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label>Trạng thái</label>
        <select name="status">
            <option value="">Tất cả</option>
            <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>>Hoạt động</option>
            <option value="blocked" <?= $filterStatus === 'blocked' ? 'selected' : '' ?>>Đã khóa</option>
        </select>
    </div>
    <div><button type="submit" class="btn-primary">Lọc</button></div>
    <?php if ($search !== '' || $filterStatus !== '' || $filterTier !== ''): ?>
        <div><a href="<?= SITE_URL ?>/admin/customers.php" class="btn-secondary">Xóa lọc</a></div>
    <?php endif; ?>
</form>

<div class="table-wrap">
<table class="data-table">
    <thead><tr><th>Khách hàng</th><th>Liên hệ</th><th>Hạng thành viên</th><th>Số lịch / Chi tiêu</th><th>Hồ sơ da &amp; lưu ý chăm sóc</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($customers as $c):
        $resolvedTier = resolveMembershipTierCode((float) $c['total_spent'], $c['membership_tier'] ?? 'member');
        $tierCfg = getMembershipTierConfig($resolvedTier);
    ?>
        <tr>
            <td><strong><?= clean($c['full_name']) ?></strong></td>
            <td><?= clean($c['phone'] ?: '—') ?><br><small class="muted"><?= clean($c['email'] ?: 'Khách tại quầy') ?></small></td>
            <td style="min-width:170px">
                <span class="tier-badge tier-<?= clean($resolvedTier) ?>"><?= clean($tierCfg['short_name']) ?></span>
                <?php if ($tierCfg['discount_percent'] > 0): ?>
                    <small class="muted" style="display:block;margin-top:4px">Giảm <?= (int) $tierCfg['discount_percent'] ?>%</small>
                <?php endif; ?>
                <?php if (isSuperAdmin()): ?>
                    <form method="post" style="display:flex;gap:4px;align-items:center;margin-top:6px">
                        <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                        <input type="hidden" name="customer_id" value="<?= (int) $c['id'] ?>">
                        <select name="membership_tier" style="padding:4px 6px;font-size:12px;min-height:30px">
                            <?php foreach ($allTiers as $tCode => $tOpt): ?>
                                <option value="<?= clean($tCode) ?>" <?= $resolvedTier === $tCode ? 'selected' : '' ?>><?= clean($tOpt['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="set_tier" class="btn-small btn-secondary" style="padding:4px 8px;min-height:30px">Đổi</button>
                    </form>
                <?php endif; ?>
            </td>
            <td><?= (int) $c['total_appointments'] ?> lịch<br><strong><?= formatMoney($c['total_spent']) ?></strong></td>
            <td style="min-width:250px">
                <form method="post" style="display:flex;gap:6px;align-items:center">
                    <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                    <input type="hidden" name="customer_id" value="<?= (int) $c['id'] ?>">
                    <input type="text" name="care_notes" value="<?= clean($c['care_notes'] ?? '') ?>" placeholder="Loại da, dị ứng, lực tay...">
                    <button type="submit" name="save_notes" class="btn-small btn-secondary">Lưu</button>
                </form>
            </td>
            <td><span class="badge badge-<?= $c['status'] === 'active' ? 'confirmed' : 'cancelled' ?>"><?= $c['status'] === 'active' ? 'Hoạt động' : 'Đã khóa' ?></span></td>
            <td>
                <form method="post" style="display:inline">
                    <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                    <input type="hidden" name="customer_id" value="<?= (int) $c['id'] ?>">
                    <button type="submit" name="toggle_status" class="btn-small <?= $c['status'] === 'active' ? 'btn-danger' : 'btn-primary' ?>"
                        onclick="return confirm('<?= $c['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?> tài khoản này?');">
                        <?= $c['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?>
                    </button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$customers): ?><tr><td colspan="7">Không tìm thấy khách hàng nào.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?= renderPagination($page, $totalPages, ['q' => $search, 'status' => $filterStatus, 'tier' => $filterTier]) ?>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
