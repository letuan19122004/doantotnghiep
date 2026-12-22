<?php
require_once dirname(__DIR__) . '/khoitao.php';
$pageTitle = 'Gói liệu trình';
$pageDesc = 'Các gói liệu trình nhiều buổi tiết kiệm và theo dõi số buổi còn lại tại Lotus Spa.';

$feedback = $_SESSION['package_feedback'] ?? null;
unset($_SESSION['package_feedback']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['package_id'])) {
    requireCustomerLogin();
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        $_SESSION['package_feedback'] = ['Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.', false];
        redirect(pageUrl('dichvu/goi.php'));
    }

    $pkgId = (int) $_POST['package_id'];
    $stmt = $pdo->prepare("SELECT * FROM service_packages WHERE id = ? AND status = 'active'");
    $stmt->execute([$pkgId]);
    $pkg = $stmt->fetch();

    if (!$pkg) {
        $_SESSION['package_feedback'] = ['Gói liệu trình không tồn tại hoặc đã ngừng áp dụng.', false];
    } else {
        $expiresAt = date('Y-m-d', strtotime('+' . (int) $pkg['duration_days'] . ' days'));
        $pdo->prepare("INSERT INTO customer_packages
            (customer_id, package_id, total_sessions, remaining_sessions, paid_amount, payment_status, expires_at, status)
            VALUES (?, ?, ?, ?, ?, 'unpaid', ?, 'active')")
            ->execute([
                currentCustomerId(), $pkg['id'], $pkg['total_sessions'],
                $pkg['total_sessions'], $pkg['price'], $expiresAt,
            ]);
        $_SESSION['package_feedback'] = [
            'Đã đăng ký gói "' . $pkg['name'] . '". Vui lòng thanh toán tại quầy spa để kích hoạt số buổi sử dụng.',
            true,
        ];
    }
    redirect(pageUrl('dichvu/goi.php'));
}

$packages = $pdo->query("SELECT sp.*, s.name AS service_name, s.duration_minutes, s.image AS service_image
    FROM service_packages sp
    JOIN services s ON s.id = sp.service_id
    WHERE sp.status = 'active'
    ORDER BY sp.price ASC")->fetchAll();

$myPackages = [];
if (isCustomerLoggedIn()) {
    $stmt = $pdo->prepare("SELECT cp.*, sp.name AS package_name, sp.service_id, s.name AS service_name
        FROM customer_packages cp
        JOIN service_packages sp ON sp.id = cp.package_id
        JOIN services s ON s.id = sp.service_id
        WHERE cp.customer_id = ?
        ORDER BY cp.id DESC");
    $stmt->execute([currentCustomerId()]);
    $myPackages = $stmt->fetchAll();
}

require_once BASE_PATH . '/includes/header.php';
renderPageHero('Gói liệu trình', 'Mua theo gói nhiều buổi tiết kiệm chi phí và theo dõi số buổi còn lại dễ dàng.', 'ritual');
?>
<div class="container pad-page">
    <?php if ($feedback): ?>
        <div class="alert <?= $feedback[1] ? 'alert-success' : 'alert-error' ?>"><?= clean($feedback[0]) ?></div>
    <?php endif; ?>

    <?php if ($myPackages): ?>
    <div class="card" style="margin-bottom:32px">
        <p class="eyebrow">Gói của tôi</p>
        <h3>Gói liệu trình bạn đã đăng ký</h3>
        <div class="table-wrap" style="margin-bottom:0">
        <table class="data-table" style="margin-bottom:0">
            <thead><tr><th>Tên gói</th><th>Dịch vụ áp dụng</th><th>Số buổi còn lại</th><th>Thanh toán</th><th>Hạn dùng</th><th>Đặt buổi</th></tr></thead>
            <tbody>
            <?php foreach ($myPackages as $mp): ?>
                <tr>
                    <td><strong><?= clean($mp['package_name']) ?></strong></td>
                    <td><?= clean($mp['service_name']) ?></td>
                    <td><strong><?= (int) $mp['remaining_sessions'] ?></strong> / <?= (int) $mp['total_sessions'] ?> buổi</td>
                    <td><span class="badge badge-<?= $mp['payment_status'] === 'paid' ? 'paid' : 'unpaid' ?>"><?= $mp['payment_status'] === 'paid' ? 'Đã kích hoạt' : 'Chờ thanh toán tại spa' ?></span></td>
                    <td><?= $mp['expires_at'] ? date('d/m/Y', strtotime($mp['expires_at'])) : 'Không giới hạn' ?></td>
                    <td>
                        <?php if ($mp['payment_status'] === 'paid' && $mp['status'] === 'active' && (int) $mp['remaining_sessions'] > 0): ?>
                            <a href="<?= pageUrl('dat-lich.php?service_id=' . (int) $mp['service_id'] . '&amp;package_id=' . (int) $mp['id']) ?>" class="btn-small btn-gold">Đặt lịch ngay</a>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="pack-grid">
        <?php foreach ($packages as $idx => $p): ?>
        <article class="pack-card <?= $idx === 1 ? 'featured' : '' ?>">
            <img src="<?= clean($p['service_image'] ?: spaImg('ritual', 900)) ?>" alt="<?= clean($p['name']) ?>">
            <div class="card-body">
                <span class="tag"><?= (int) $p['total_sessions'] ?> buổi · <?= (int) $p['duration_minutes'] ?> phút/buổi</span>
                <h3><?= clean($p['name']) ?></h3>
                <p><?= clean($p['description']) ?></p>
                <ul>
                    <li>Áp dụng cho: <?= clean($p['service_name']) ?></li>
                    <li>Thời hạn sử dụng: <?= (int) $p['duration_days'] ?> ngày</li>
                    <li>Trừ buổi tự động khi đặt lịch online</li>
                </ul>
                <p class="price"><?= formatMoney($p['price']) ?></p>
                <div class="card-actions">
                    <?php if (isCustomerLoggedIn()): ?>
                        <form method="post" style="width:100%" onsubmit="return confirm('Đăng ký gói <?= clean($p['name']) ?> (<?= formatMoney($p['price']) ?>)?');">
                            <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                            <input type="hidden" name="package_id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="btn-gold" style="width:100%">Đăng ký gói này</button>
                        </form>
                    <?php else: ?>
                        <a href="<?= SITE_URL ?>/khachhang/dangnhap.php?redirect=<?= urlencode(pageUrl('dichvu/goi.php')) ?>" class="btn-gold" style="width:100%">Đăng nhập để đăng ký gói</a>
                    <?php endif; ?>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
