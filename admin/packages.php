<?php
require_once __DIR__ . '/../config/config.php';
requireAdminLogin();
$pageTitle = 'Gói liệu trình & Thẻ quà';

$feedback = $_SESSION['pkg_admin_feedback'] ?? null;
unset($_SESSION['pkg_admin_feedback']);
$isSuper = isSuperAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
    }

    $action = $_POST['action'] ?? '';

    // 1. Tạo / cập nhật gói liệu trình (chỉ super_admin)
    if ($action === 'save_package') {
        if (!$isSuper) {
            $_SESSION['pkg_admin_feedback'] = ['Chỉ quản trị viên mới được chỉnh sửa gói liệu trình.', false];
            redirect(SITE_URL . '/admin/packages.php');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        $sessions = max(1, (int) ($_POST['total_sessions'] ?? 3));
        $price = max(0, (float) ($_POST['price'] ?? 0));
        $days = max(1, (int) ($_POST['duration_days'] ?? 365));
        $desc = trim((string) ($_POST['description'] ?? ''));
        if ($name === '' || !$serviceId) {
            $_SESSION['pkg_admin_feedback'] = ['Vui lòng nhập tên gói và dịch vụ áp dụng.', false];
        } else {
            $slug = slugifyText($name, 'goi');
            $pdo->prepare("INSERT INTO service_packages (name, slug, description, service_id, total_sessions, price, duration_days, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active')")
                ->execute([$name, $slug . '-' . time(), $desc, $serviceId, $sessions, $price, $days]);
            $_SESSION['pkg_admin_feedback'] = ['Đã thêm gói liệu trình mới.', true];
        }
        redirect(SITE_URL . '/admin/packages.php');
    }

    if ($action === 'toggle_package') {
        if (!$isSuper) {
            $_SESSION['pkg_admin_feedback'] = ['Chỉ quản trị viên mới được thay đổi trạng thái gói.', false];
            redirect(SITE_URL . '/admin/packages.php');
        }
        $id = (int) ($_POST['package_id'] ?? 0);
        $pdo->prepare("UPDATE service_packages SET status = IF(status='active','inactive','active') WHERE id = ?")->execute([$id]);
        $_SESSION['pkg_admin_feedback'] = ['Đã cập nhật trạng thái gói.', true];
        redirect(SITE_URL . '/admin/packages.php');
    }

    // 2. Xác nhận thanh toán gói khách đã đăng ký
    if ($action === 'activate_customer_package') {
        $cpId = (int) ($_POST['cp_id'] ?? 0);
        $pdo->prepare("UPDATE customer_packages SET payment_status = 'paid' WHERE id = ? AND payment_status = 'unpaid'")->execute([$cpId]);
        $_SESSION['pkg_admin_feedback'] = ['Đã kích hoạt gói liệu trình cho khách hàng.', true];
        redirect(SITE_URL . '/admin/packages.php');
    }

    // 3. Kích hoạt / hủy thẻ quà tặng
    if ($action === 'gift_status') {
        $gid = (int) ($_POST['gift_id'] ?? 0);
        $newStatus = $_POST['status'] ?? '';
        if (in_array($newStatus, ['active', 'cancelled'], true) && $gid) {
            $pdo->prepare("UPDATE gift_cards SET status = ? WHERE id = ?")->execute([$newStatus, $gid]);
            $_SESSION['pkg_admin_feedback'] = ['Đã cập nhật trạng thái thẻ quà.', true];
        }
        redirect(SITE_URL . '/admin/packages.php');
    }

    // 4. Phát hành nhanh thẻ quà tại quầy
    if ($action === 'create_gift') {
        $buyerName = trim((string) ($_POST['buyer_name'] ?? 'Khách tại quầy'));
        $buyerEmail = trim((string) ($_POST['buyer_email'] ?? 'walkin@lotusspa.local'));
        $amount = max(100000, (float) ($_POST['amount'] ?? 500000));
        $recipient = trim((string) ($_POST['recipient_name'] ?? ''));
        $code = 'GIFT-' . strtoupper(bin2hex(random_bytes(3)));
        $expiresAt = date('Y-m-d', strtotime('+365 days'));
        $pdo->prepare("INSERT INTO gift_cards (code, amount, remaining_amount, buyer_name, buyer_email, recipient_name, status, expires_at)
            VALUES (?, ?, ?, ?, ?, ?, 'active', ?)")
            ->execute([$code, $amount, $amount, $buyerName, $buyerEmail, $recipient ?: null, $expiresAt]);
        $_SESSION['pkg_admin_feedback'] = ['Đã phát hành thẻ quà mã ' . $code . ' (' . formatMoney($amount) . ').', true];
        redirect(SITE_URL . '/admin/packages.php');
    }
}

$activeServices = $pdo->query("SELECT id, name FROM services WHERE status = 'active' ORDER BY name")->fetchAll();
$packages = $pdo->query("SELECT sp.*, s.name AS service_name FROM service_packages sp JOIN services s ON s.id = sp.service_id ORDER BY sp.id DESC")->fetchAll();
$customerPackages = $pdo->query("SELECT cp.*, c.full_name AS customer_name, c.phone, sp.name AS package_name
    FROM customer_packages cp
    JOIN customers c ON c.id = cp.customer_id
    JOIN service_packages sp ON sp.id = cp.package_id
    ORDER BY cp.id DESC LIMIT 30")->fetchAll();
$giftCards = $pdo->query("SELECT * FROM gift_cards ORDER BY id DESC LIMIT 30")->fetchAll();

require_once __DIR__ . '/includes/admin_layout_top.php';
?>
<h1>Quản lý gói liệu trình &amp; thẻ quà tặng</h1>

<?php if ($feedback): ?>
    <div class="alert <?= $feedback[1] ? 'alert-success' : 'alert-error' ?>"><?= clean($feedback[0]) ?></div>
<?php endif; ?>

<div class="admin-two-col">
    <?php if ($isSuper): ?>
    <div class="card">
        <h3>Thêm gói liệu trình mới</h3>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
            <input type="hidden" name="action" value="save_package">
            <div class="form-row">
                <div><label>Tên gói</label><input type="text" name="name" required placeholder="VD: Gói Chăm Sóc Da 5 Buổi"></div>
                <div>
                    <label>Dịch vụ áp dụng</label>
                    <select name="service_id" required>
                        <?php foreach ($activeServices as $sv): ?>
                            <option value="<?= (int) $sv['id'] ?>"><?= clean($sv['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div><label>Số buổi</label><input type="number" name="total_sessions" min="1" value="3" required></div>
                <div><label>Giá trọn gói (đ)</label><input type="number" name="price" min="0" step="10000" value="950000" required></div>
                <div><label>Hạn dùng (ngày)</label><input type="number" name="duration_days" min="30" value="365" required></div>
            </div>
            <label>Mô tả</label>
            <textarea name="description" rows="2"></textarea>
            <button type="submit" class="btn-primary" style="margin-top:14px">Thêm gói liệu trình</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="card">
        <h3>Phát hành nhanh thẻ quà tặng tại quầy</h3>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
            <input type="hidden" name="action" value="create_gift">
            <div class="form-row">
                <div><label>Người mua</label><input type="text" name="buyer_name" required placeholder="Tên khách mua"></div>
                <div><label>Email</label><input type="email" name="buyer_email" required placeholder="email@example.com"></div>
            </div>
            <div class="form-row">
                <div><label>Mệnh giá (đ)</label><input type="number" name="amount" min="100000" step="50000" value="500000" required></div>
                <div><label>Người nhận (nếu có)</label><input type="text" name="recipient_name" placeholder="Tên người nhận"></div>
            </div>
            <button type="submit" class="btn-primary" style="margin-top:14px">Tạo &amp; Kích hoạt thẻ quà</button>
        </form>
    </div>
</div>

<h2>Danh sách gói liệu trình</h2>
<div class="table-wrap">
<table class="data-table">
    <thead><tr><th>Tên gói</th><th>Dịch vụ</th><th>Số buổi</th><th>Giá</th><th>Hạn dùng</th><th>Trạng thái</th><?php if ($isSuper): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($packages as $p): ?>
        <tr>
            <td><strong><?= clean($p['name']) ?></strong></td>
            <td><?= clean($p['service_name']) ?></td>
            <td><?= (int) $p['total_sessions'] ?> buổi</td>
            <td><strong><?= formatMoney($p['price']) ?></strong></td>
            <td><?= (int) $p['duration_days'] ?> ngày</td>
            <td><span class="badge badge-<?= $p['status'] === 'active' ? 'confirmed' : 'cancelled' ?>"><?= $p['status'] === 'active' ? 'Đang bán' : 'Tạm ngưng' ?></span></td>
            <?php if ($isSuper): ?>
            <td>
                <form method="post" style="display:inline">
                    <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                    <input type="hidden" name="action" value="toggle_package">
                    <input type="hidden" name="package_id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="btn-small btn-secondary"><?= $p['status'] === 'active' ? 'Ngưng' : 'Mở bán' ?></button>
                </form>
            </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<h2>Gói khách hàng đã đăng ký</h2>
<div class="table-wrap">
<table class="data-table">
    <thead><tr><th>Khách hàng</th><th>Gói</th><th>Số buổi còn</th><th>Giá</th><th>Thanh toán</th><th>Hết hạn</th><th>Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($customerPackages as $cp): ?>
        <tr>
            <td><strong><?= clean($cp['customer_name']) ?></strong><br><small class="muted"><?= clean($cp['phone']) ?></small></td>
            <td><?= clean($cp['package_name']) ?></td>
            <td><strong><?= (int) $cp['remaining_sessions'] ?></strong> / <?= (int) $cp['total_sessions'] ?></td>
            <td><?= formatMoney($cp['paid_amount']) ?></td>
            <td><span class="badge badge-<?= $cp['payment_status'] === 'paid' ? 'paid' : 'unpaid' ?>"><?= $cp['payment_status'] === 'paid' ? 'Đã kích hoạt' : 'Chưa thanh toán' ?></span></td>
            <td><?= $cp['expires_at'] ? date('d/m/Y', strtotime($cp['expires_at'])) : '—' ?></td>
            <td>
                <?php if ($cp['payment_status'] === 'unpaid'): ?>
                    <form method="post" onsubmit="return confirm('Xác nhận khách đã thanh toán gói này để kích hoạt sử dụng?');">
                        <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                        <input type="hidden" name="action" value="activate_customer_package">
                        <input type="hidden" name="cp_id" value="<?= (int) $cp['id'] ?>">
                        <button type="submit" class="btn-small btn-primary">Xác nhận &amp; Kích hoạt</button>
                    </form>
                <?php else: ?>
                    <span class="muted">Đang dùng</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$customerPackages): ?><tr><td colspan="7">Chưa có khách nào đăng ký gói.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>

<h2>Danh sách thẻ quà tặng</h2>
<div class="table-wrap">
<table class="data-table">
    <thead><tr><th>Mã thẻ</th><th>Người mua / Nhận</th><th>Mệnh giá</th><th>Số dư còn</th><th>Trạng thái</th><th>Hết hạn</th><th>Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($giftCards as $g): ?>
        <tr>
            <td><code><strong><?= clean($g['code']) ?></strong></code></td>
            <td><?= clean($g['buyer_name']) ?><?= $g['recipient_name'] ? ' → ' . clean($g['recipient_name']) : '' ?><br><small class="muted"><?= clean($g['buyer_email']) ?></small></td>
            <td><?= formatMoney($g['amount']) ?></td>
            <td><strong><?= formatMoney($g['remaining_amount']) ?></strong></td>
            <td><span class="badge badge-<?= $g['status'] === 'active' ? 'confirmed' : ($g['status'] === 'pending' ? 'pending' : ($g['status'] === 'used' ? 'completed' : 'cancelled')) ?>"><?= clean($g['status']) ?></span></td>
            <td><?= $g['expires_at'] ? date('d/m/Y', strtotime($g['expires_at'])) : '—' ?></td>
            <td>
                <?php if ($g['status'] === 'pending'): ?>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                        <input type="hidden" name="action" value="gift_status">
                        <input type="hidden" name="gift_id" value="<?= (int) $g['id'] ?>">
                        <button type="submit" name="status" value="active" class="btn-small btn-primary">Kích hoạt</button>
                        <button type="submit" name="status" value="cancelled" class="btn-small btn-danger">Hủy</button>
                    </form>
                <?php else: ?>
                    <span class="muted">—</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$giftCards): ?><tr><td colspan="7">Chưa có thẻ quà tặng nào.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
