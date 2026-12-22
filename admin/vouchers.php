<?php
require_once __DIR__ . '/../config/config.php';
requireSuperAdmin();
$pageTitle = 'Mã giảm giá';

$feedback = $_SESSION['voucher_feedback'] ?? null;
unset($_SESSION['voucher_feedback']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE vouchers SET status = IF(status='active','inactive','active') WHERE id = ?")->execute([$id]);
        $_SESSION['voucher_feedback'] = ['Đã cập nhật trạng thái mã giảm giá.', true];
        redirect(SITE_URL . '/admin/vouchers.php');
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM vouchers WHERE id = ?")->execute([$id]);
        $_SESSION['voucher_feedback'] = ['Đã xóa mã giảm giá.', true];
        redirect(SITE_URL . '/admin/vouchers.php');
    } else {
        $code = strtoupper(preg_replace('/[^A-Z0-9_-]/', '', strtoupper(trim((string) ($_POST['code'] ?? '')))));
        $name = trim((string) ($_POST['name'] ?? ''));
        $type = ($_POST['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
        $val = (float) ($_POST['discount_value'] ?? 0);
        $minOrder = max(0, (float) ($_POST['min_order'] ?? 0));
        $maxDiscount = ($_POST['max_discount'] ?? '') !== '' ? max(0, (float) $_POST['max_discount']) : null;
        $usageLimit = ($_POST['usage_limit'] ?? '') !== '' ? max(1, (int) $_POST['usage_limit']) : null;
        $startDate = trim((string) ($_POST['start_date'] ?? '')) ?: null;
        $endDate = trim((string) ($_POST['end_date'] ?? '')) ?: null;

        if ($code === '' || $name === '' || $val <= 0 || ($type === 'percent' && $val > 100)) {
            $error = 'Vui lòng nhập mã (chữ/số), tên chương trình và mức giảm hợp lệ.';
        } else {
            try {
                $pdo->prepare("INSERT INTO vouchers
                    (code, name, discount_type, discount_value, min_order, max_discount, usage_limit, start_date, end_date, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')")
                    ->execute([$code, $name, $type, $val, $minOrder, $maxDiscount, $usageLimit, $startDate, $endDate]);
                $_SESSION['voucher_feedback'] = ['Đã tạo mã giảm giá ' . $code . '.', true];
                redirect(SITE_URL . '/admin/vouchers.php');
            } catch (PDOException $e) {
                $error = 'Mã giảm giá "' . $code . '" đã tồn tại.';
            }
        }
    }
}

$vouchers = $pdo->query("SELECT * FROM vouchers ORDER BY id DESC")->fetchAll();
require_once __DIR__ . '/includes/admin_layout_top.php';
?>
<h1>Quản lý mã giảm giá</h1>

<?php if ($feedback): ?><div class="alert <?= $feedback[1] ? 'alert-success' : 'alert-error' ?>"><?= clean($feedback[0]) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= clean($error) ?></div><?php endif; ?>

<div class="card" style="margin-bottom:24px">
    <h3>Tạo mã giảm giá mới</h3>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
        <div class="form-row">
            <div><label>Mã code</label><input type="text" name="code" required placeholder="VD: SUMMER20" style="text-transform:uppercase"></div>
            <div style="flex:2"><label>Tên chương trình</label><input type="text" name="name" required placeholder="Ưu đãi mùa hè giảm 20%"></div>
            <div>
                <label>Loại giảm</label>
                <select name="discount_type">
                    <option value="percent">Theo phần trăm (%)</option>
                    <option value="fixed">Số tiền cố định (đ)</option>
                </select>
            </div>
            <div><label>Giá trị giảm</label><input type="number" name="discount_value" min="1" required placeholder="10 hoặc 50000"></div>
        </div>
        <div class="form-row">
            <div><label>Đơn tối thiểu (đ)</label><input type="number" name="min_order" min="0" step="10000" value="0"></div>
            <div><label>Giảm tối đa (đ, nếu %)</label><input type="number" name="max_discount" min="0" step="10000" placeholder="Để trống nếu không giới hạn"></div>
            <div><label>Giới hạn lượt dùng</label><input type="number" name="usage_limit" min="1" placeholder="Không giới hạn"></div>
            <div><label>Từ ngày</label><input type="date" name="start_date" value="<?= date('Y-m-d') ?>"></div>
            <div><label>Đến ngày</label><input type="date" name="end_date"></div>
        </div>
        <button type="submit" class="btn-primary" style="margin-top:16px">Tạo mã giảm giá</button>
    </form>
</div>

<div class="table-wrap">
<table class="data-table">
    <thead><tr><th>Mã</th><th>Chương trình</th><th>Mức giảm</th><th>Đơn tối thiểu</th><th>Đã dùng</th><th>Hiệu lực</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($vouchers as $v): ?>
        <tr>
            <td><code><strong><?= clean($v['code']) ?></strong></code></td>
            <td><?= clean($v['name']) ?></td>
            <td>
                <?= $v['discount_type'] === 'percent' ? ((float)$v['discount_value'] . '%') : formatMoney($v['discount_value']) ?>
                <?= $v['max_discount'] ? '<br><small class="muted">Tối đa ' . formatMoney($v['max_discount']) . '</small>' : '' ?>
            </td>
            <td><?= formatMoney($v['min_order']) ?></td>
            <td><?= (int) $v['used_count'] ?><?= $v['usage_limit'] ? ' / ' . (int) $v['usage_limit'] : '' ?></td>
            <td><small><?= $v['start_date'] ? date('d/m/Y', strtotime($v['start_date'])) : '—' ?> → <?= $v['end_date'] ? date('d/m/Y', strtotime($v['end_date'])) : '∞' ?></small></td>
            <td><span class="badge badge-<?= $v['status'] === 'active' ? 'confirmed' : 'cancelled' ?>"><?= $v['status'] === 'active' ? 'Đang chạy' : 'Tạm ngưng' ?></span></td>
            <td>
                <form method="post" style="display:inline">
                    <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                    <button type="submit" name="action" value="toggle" class="btn-small btn-secondary"><?= $v['status'] === 'active' ? 'Tắt' : 'Bật' ?></button>
                    <button type="submit" name="action" value="delete" class="btn-small btn-danger" onclick="return confirm('Xóa mã giảm giá này?');">Xóa</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
