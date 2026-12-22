<?php
require_once __DIR__ . '/../config/config.php';
requireAdminLogin();
$pageTitle = 'Thanh toán';

$feedback = $_SESSION['payments_feedback'] ?? null;
unset($_SESSION['payments_feedback']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'confirm_cash') {
        $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT a.*, s.price FROM appointments a JOIN services s ON s.id = a.service_id WHERE a.id = ? FOR UPDATE");
            $stmt->execute([$appointmentId]);
            $app = $stmt->fetch();
            if (!$app || $app['status'] === 'cancelled' || $app['payment_status'] === 'paid') {
                $pdo->rollBack();
                $_SESSION['payments_feedback'] = ['Lịch hẹn không hợp lệ hoặc đã được thanh toán.', false];
            } else {
                $payable = appointmentFinalPrice($app);
                recordCashPayment($pdo, $appointmentId, $payable);
                $pdo->commit();
                $_SESSION['payments_feedback'] = ['Đã xác nhận thu tiền mặt cho lịch hẹn #' . $appointmentId . '.', true];
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Admin confirm cash: ' . $e->getMessage());
            $_SESSION['payments_feedback'] = ['Không thể cập nhật thanh toán.', false];
        }
        redirect(SITE_URL . '/admin/payments.php');
    }

    if ($action === 'mark_failed') {
        $paymentId = (int) ($_POST['payment_id'] ?? 0);
        $pdo->prepare("UPDATE payments SET status = 'failed' WHERE id = ? AND status = 'pending'")->execute([$paymentId]);
        $_SESSION['payments_feedback'] = ['Đã đóng giao dịch chờ #' . $paymentId . '.', true];
        redirect(SITE_URL . '/admin/payments.php');
    }
}

$filterStatus = $_GET['status'] ?? '';
if (!in_array($filterStatus, ['pending', 'success', 'failed'], true)) $filterStatus = '';
$filterMethod = $_GET['method'] ?? '';
if (!in_array($filterMethod, ['vnpay', 'cash', 'momo'], true)) $filterMethod = '';
$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$where = ' WHERE 1=1';
$params = [];
if ($filterStatus !== '') {
    $where .= ' AND p.status = ?';
    $params[] = $filterStatus;
}
if ($filterMethod !== '') {
    $where .= ' AND p.method = ?';
    $params[] = $filterMethod;
}
if ($search !== '') {
    $where .= ' AND (p.transaction_code LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM payments p
    JOIN appointments a ON a.id = p.appointment_id
    JOIN customers c ON c.id = a.customer_id
    $where");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT p.*, a.appointment_date, a.appointment_time, a.status AS app_status,
        s.name AS service_name, c.full_name AS customer_name, c.phone
    FROM payments p
    JOIN appointments a ON a.id = p.appointment_id
    JOIN services s ON s.id = a.service_id
    JOIN customers c ON c.id = a.customer_id
    $where
    ORDER BY p.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$payments = $stmt->fetchAll();

$unpaidAppointments = $pdo->query("SELECT a.id, a.appointment_date, a.appointment_time, a.status, a.final_price,
        s.name AS service_name, s.price, c.full_name AS customer_name, c.phone
    FROM appointments a
    JOIN services s ON s.id = a.service_id
    JOIN customers c ON c.id = a.customer_id
    WHERE a.payment_status = 'unpaid' AND a.status != 'cancelled'
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 20")->fetchAll();

require_once __DIR__ . '/includes/admin_layout_top.php';
?>
<h1>Quản lý thanh toán</h1>

<?php if ($feedback): ?>
    <div class="alert <?= $feedback[1] ? 'alert-success' : 'alert-error' ?>"><?= clean($feedback[0]) ?></div>
<?php endif; ?>

<?php if ($unpaidAppointments): ?>
<div class="card" style="margin-bottom:24px">
    <h3>Lịch hẹn chưa thanh toán (thu tiền tại Maison)</h3>
    <div class="table-wrap">
    <table class="data-table">
        <thead><tr><th>Lịch #</th><th>Khách hàng</th><th>Dịch vụ</th><th>Thời gian</th><th>Số tiền</th><th>Trạng thái lịch</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($unpaidAppointments as $u): $uPay = appointmentFinalPrice($u); ?>
            <tr>
                <td>#<?= (int) $u['id'] ?></td>
                <td><strong><?= clean($u['customer_name']) ?></strong><br><small class="muted"><?= clean($u['phone']) ?></small></td>
                <td><?= clean($u['service_name']) ?></td>
                <td><?= date('d/m/Y', strtotime($u['appointment_date'])) ?> · <?= substr($u['appointment_time'], 0, 5) ?></td>
                <td><strong><?= formatMoney($uPay) ?></strong></td>
                <td><span class="badge badge-<?= clean($u['status']) ?>"><?= statusLabel($u['status']) ?></span></td>
                <td>
                    <form method="post" onsubmit="return confirm('Xác nhận đã thu <?= formatMoney($uPay) ?> tiền mặt cho lịch #<?= (int) $u['id'] ?>?');">
                        <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                        <input type="hidden" name="appointment_id" value="<?= (int) $u['id'] ?>">
                        <button type="submit" name="action" value="confirm_cash" class="btn-small btn-primary">Xác nhận thu tiền</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<h2>Lịch sử giao dịch</h2>
<form method="get" class="filter-bar">
    <div><label>Tìm kiếm</label><input type="text" name="q" placeholder="Mã GD, tên, SĐT..." value="<?= clean($search) ?>"></div>
    <div>
        <label>Phương thức</label>
        <select name="method">
            <option value="">Tất cả</option>
            <option value="vnpay" <?= $filterMethod === 'vnpay' ? 'selected' : '' ?>>VNPay</option>
            <option value="cash" <?= $filterMethod === 'cash' ? 'selected' : '' ?>>Tiền mặt</option>
            <option value="momo" <?= $filterMethod === 'momo' ? 'selected' : '' ?>>MoMo</option>
        </select>
    </div>
    <div>
        <label>Trạng thái</label>
        <select name="status">
            <option value="">Tất cả</option>
            <option value="success" <?= $filterStatus === 'success' ? 'selected' : '' ?>>Thành công</option>
            <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : '' ?>>Đang chờ</option>
            <option value="failed" <?= $filterStatus === 'failed' ? 'selected' : '' ?>>Thất bại</option>
        </select>
    </div>
    <div><button type="submit" class="btn-primary">Lọc</button></div>
    <?php if ($search !== '' || $filterStatus !== '' || $filterMethod !== ''): ?>
        <div><a href="<?= SITE_URL ?>/admin/payments.php" class="btn-secondary">Xóa lọc</a></div>
    <?php endif; ?>
</form>

<div class="table-wrap">
<table class="data-table">
    <thead><tr><th>Mã GD</th><th>Khách hàng</th><th>Dịch vụ</th><th>Phương thức</th><th>Số tiền</th><th>Trạng thái</th><th>Thời gian TT</th><th>Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($payments as $p): ?>
        <tr>
            <td><code><?= clean($p['transaction_code'] ?: ('#' . $p['id'])) ?></code></td>
            <td><strong><?= clean($p['customer_name']) ?></strong><br><small class="muted"><?= clean($p['phone']) ?></small></td>
            <td><?= clean($p['service_name']) ?><br><small class="muted">Lịch #<?= (int) $p['appointment_id'] ?></small></td>
            <td><?= strtoupper(clean($p['method'])) ?></td>
            <td><strong><?= formatMoney($p['amount']) ?></strong></td>
            <td><span class="badge badge-<?= $p['status'] === 'success' ? 'confirmed' : ($p['status'] === 'failed' ? 'cancelled' : 'pending') ?>"><?= statusLabel($p['status']) ?></span></td>
            <td><?= $p['paid_at'] ? date('d/m/Y H:i', strtotime($p['paid_at'])) : '—' ?></td>
            <td>
                <?php if ($p['status'] === 'success'): ?>
                    <a href="<?= SITE_URL ?>/thanhtoan/hoadon.php?payment_id=<?= (int) $p['id'] ?>" target="_blank" class="btn-small btn-secondary">In hóa đơn</a>
                <?php elseif ($p['status'] === 'pending'): ?>
                    <form method="post" onsubmit="return confirm('Đóng giao dịch chờ này thành thất bại?');">
                        <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                        <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                        <button type="submit" name="action" value="mark_failed" class="btn-small btn-danger">Đóng</button>
                    </form>
                <?php else: ?>
                    <span class="muted">—</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$payments): ?><tr><td colspan="8">Chưa có giao dịch phù hợp.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?= renderPagination($page, $totalPages, ['q' => $search, 'status' => $filterStatus, 'method' => $filterMethod]) ?>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
