<?php
require_once __DIR__ . '/khoitao.php';
$pageTitle = 'Đặt lịch';
$pageDesc = 'Đặt lịch Lotus Spa: chọn liệu trình, chuyên viên, ngày và khung giờ trống.';

$services = $pdo->query("SELECT * FROM services WHERE status='active' ORDER BY name")->fetchAll();
$preselectedService = (int) ($_GET['service_id'] ?? 0);
$preselectedStaff = (int) ($_GET['staff_id'] ?? 0);
$preselectedPackage = (int) ($_GET['package_id'] ?? 0);
$requestedDate = trim((string) ($_GET['date'] ?? ''));
$today = date('Y-m-d');
$preselectedDate = parseAppointmentDate($requestedDate) && $requestedDate >= $today ? $requestedDate : $today;
$requestedTime = trim((string) ($_GET['time'] ?? ''));
$preselectedTime = $preselectedDate === $requestedDate && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $requestedTime)
    ? $requestedTime : '';
$bookingParams = array_filter([
    'service_id' => $preselectedService,
    'staff_id' => $preselectedStaff,
    'package_id' => $preselectedPackage,
    'date' => $preselectedDate === $requestedDate ? $preselectedDate : '',
    'time' => $preselectedTime,
]);
$bookingReturn = pageUrl('dat-lich.php' . ($bookingParams ? '?' . http_build_query($bookingParams) : ''));
$selectedName = '';
$selectedPrice = '';
$selectedRawPrice = 0;
$selectedDuration = '';
foreach ($services as $s) {
    if ((int)$s['id'] === $preselectedService) {
        $selectedName = $s['name'];
        $selectedPrice = formatMoney($s['price']);
        $selectedRawPrice = (float) $s['price'];
        $selectedDuration = $s['duration_minutes'] . ' phút';
    }
}

$bookingCustomer = null;
$bookingMembership = null;
$customerPackages = [];
if (isCustomerLoggedIn()) {
    $cid = (int) currentCustomerId();
    $cStmt = $pdo->prepare("SELECT full_name, email, phone, care_notes, membership_tier FROM customers WHERE id = ?");
    $cStmt->execute([$cid]);
    $bookingCustomer = $cStmt->fetch() ?: null;

    if ($bookingCustomer) {
        $bookingMembership = getCustomerMembershipInfo($pdo, $cid, $bookingCustomer['membership_tier'] ?? null);
        $pStmt = $pdo->prepare("SELECT cp.id, cp.remaining_sessions, cp.total_sessions, sp.name AS package_name, sp.service_id
            FROM customer_packages cp
            JOIN service_packages sp ON sp.id = cp.package_id
            WHERE cp.customer_id = ? AND cp.payment_status = 'paid' AND cp.status = 'active'
              AND cp.remaining_sessions > 0 AND (cp.expires_at IS NULL OR cp.expires_at >= CURDATE())");
        $pStmt->execute([$cid]);
        $customerPackages = $pStmt->fetchAll();
    }
}

require_once BASE_PATH . '/includes/header.php';
renderPageHero('Đặt lịch', 'Chọn liệu trình, chuyên viên và khung giờ trống thực tế.', 'booking');
?>
<div class="container booking-wrap">
    <form id="booking-form" class="booking-form">
        <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
        <p class="eyebrow">Đặt lịch trực tuyến</p>
        <h2>Giữ một khung giờ</h2>
        <div class="steps" id="booking-steps">
            <span class="on" data-step="1">1. Liệu trình</span>
            <span data-step="2">2. Chuyên viên</span>
            <span data-step="3">3. Ngày</span>
            <span data-step="4">4. Giờ</span>
        </div>

        <?php if (!$bookingCustomer): ?>
            <div class="alert alert-info">
                Vui lòng <a href="<?= SITE_URL ?>/khachhang/dangnhap.php?redirect=<?= urlencode($bookingReturn) ?>" style="font-weight:600;text-decoration:underline">đăng nhập</a>
                hoặc <a href="<?= SITE_URL ?>/khachhang/dangky.php" style="font-weight:600;text-decoration:underline">tạo tài khoản</a> để xác nhận đặt lịch.
            </div>
        <?php else: ?>
            <div class="booking-customer-card">
                <div>
                    <small>Thông tin khách hàng</small>
                    <strong><?= clean($bookingCustomer['full_name']) ?></strong>
                    <span><?= clean($bookingCustomer['phone'] ?: 'Chưa có SĐT') ?> · <?= clean($bookingCustomer['email']) ?></span>
                    <?php if ($bookingMembership): ?>
                        <div style="margin-top:6px;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                            <span class="tier-badge tier-<?= clean($bookingMembership['code']) ?>"><?= clean($bookingMembership['short_name']) ?></span>
                            <?php if ($bookingMembership['discount_percent'] > 0): ?>
                                <span style="font-size:12px;color:var(--success);font-weight:600">Tự động giảm <?= (int) $bookingMembership['discount_percent'] ?>% mọi dịch vụ</span>
                            <?php else: ?>
                                <a href="<?= pageUrl('khampha/thanhvien.php') ?>" style="font-size:12px;color:var(--primary)">Xem quyền lợi nâng hạng →</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($bookingCustomer['care_notes'])): ?>
                        <div class="muted" style="font-size:12px;margin-top:2px">Lưu ý hồ sơ: <?= clean($bookingCustomer['care_notes']) ?></div>
                    <?php endif; ?>
                </div>
                <a href="<?= SITE_URL ?>/khachhang/taikhoan.php" class="booking-edit-link">Cập nhật</a>
            </div>
        <?php endif; ?>

        <label for="service_id">1. Chọn liệu trình</label>
        <select id="service_id" name="service_id" required>
            <option value="">— Chọn liệu trình —</option>
            <?php foreach ($services as $s): ?>
                <option value="<?= (int)$s['id'] ?>"
                    data-duration="<?= (int)$s['duration_minutes'] ?>"
                    data-name="<?= clean($s['name']) ?>"
                    data-price="<?= formatMoney($s['price']) ?>"
                    data-raw-price="<?= (float) $s['price'] ?>"
                    <?= $preselectedService === (int)$s['id'] ? 'selected' : '' ?>>
                    <?= clean($s['name']) ?> — <?= formatMoney($s['price']) ?> (<?= (int)$s['duration_minutes'] ?> phút)
                </option>
            <?php endforeach; ?>
        </select>

        <?php if ($customerPackages): ?>
        <div id="package-use-wrap" style="display:none">
            <label for="customer_package_id">Sử dụng gói liệu trình đã mua (miễn phí buổi này)</label>
            <select id="customer_package_id" name="customer_package_id">
                <option value="">Không dùng gói (thanh toán bình thường)</option>
                <?php foreach ($customerPackages as $cp): ?>
                    <option value="<?= (int) $cp['id'] ?>" data-service-id="<?= (int) $cp['service_id'] ?>" <?= $preselectedPackage === (int) $cp['id'] ? 'selected' : '' ?>>
                        <?= clean($cp['package_name']) ?> (còn <?= (int) $cp['remaining_sessions'] ?>/<?= (int) $cp['total_sessions'] ?> buổi)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>

        <label for="staff_id">2. Chọn chuyên viên</label>
        <select id="staff_id" name="staff_id" required>
            <option value="">— Chọn liệu trình trước —</option>
        </select>

        <label for="date">3. Chọn ngày</label>
        <input type="date" id="date" name="date" min="<?= clean($today) ?>" value="<?= clean($preselectedDate) ?>" required>

        <label>4. Khung giờ còn trống</label>
        <div id="time-slots" class="time-slots" aria-live="polite">
            <p class="muted">Chọn liệu trình, chuyên viên và ngày.</p>
        </div>
        <input type="hidden" id="time" name="time" data-preselected="<?= clean($preselectedTime) ?>" required>

        <label for="promo_code">Mã giảm giá hoặc Thẻ quà tặng (không bắt buộc)</label>
        <div class="promo-input-row">
            <input type="text" id="promo_code" name="promo_code" placeholder="VD: LOTUS10 hoặc GIFT-XXXXXX" style="text-transform:uppercase">
            <button type="button" id="apply-promo-btn" class="btn-secondary" style="white-space:nowrap">Áp dụng</button>
        </div>
        <div id="promo-status" class="muted" style="margin-top:6px;font-size:13px"></div>

        <label for="note">Ghi chú cho buổi hẹn</label>
        <textarea id="note" name="note" rows="3" maxlength="1000" placeholder="Dị ứng, lực tay, yêu cầu riêng..."></textarea>

        <div id="payment-method-wrap">
            <label for="payment_method">Hình thức thanh toán</label>
            <select id="payment_method" name="payment_method">
                <option value="cash">Thanh toán tại spa (tiền mặt)</option>
                <option value="bank_qr">Chuyển khoản QR ngân hàng (VietQR)</option>
                <option value="vnpay">Thanh toán online qua VNPay <?= VNPAY_MODE === 'mock' ? '(cổng thử nghiệm)' : '(sandbox)' ?></option>
            </select>
            <p id="payment-hint" class="muted" style="margin-top:6px;font-size:13px"
               data-cash="Thanh toán trực tiếp tại quầy lễ tân khi đến spa."
               data-bank-qr="Sau khi bấm Xác nhận đặt lịch, hệ thống sẽ mở ngay màn hình chọn ngân hàng &amp; mã VietQR kèm đúng số tiền và nội dung chuyển khoản."
               data-vnpay="<?= clean(VNPAY_MODE === 'mock'
                    ? 'VNPay đang chạy ở chế độ thử nghiệm trên máy local, không trừ tiền thật.'
                    : 'VNPay sandbox: thẻ thử NCB 9704198526191432198 — NGUYEN VAN A — 07/15 — OTP 123456.') ?>">
                Thanh toán trực tiếp tại quầy lễ tân khi đến spa.
            </p>
        </div>

        <div id="booking-message" role="status"></div>
        <button type="submit" class="btn-gold btn-lg" <?= $bookingCustomer ? '' : 'disabled' ?>>Xác nhận đặt lịch</button>
    </form>

    <aside class="booking-summary">
        <p class="eyebrow">Tóm tắt đặt lịch</p>
        <h3 id="sum-name"><?= $selectedName ? clean($selectedName) : 'Chưa chọn liệu trình' ?></h3>
        <p id="sum-meta"><?= $selectedPrice ? ($selectedPrice . ' · ' . $selectedDuration) : 'Giá và thời lượng sẽ hiện khi bạn chọn.' ?></p>
        <p id="sum-staff"></p>
        <p id="sum-time" aria-live="polite"></p>
        <p id="sum-member-discount" style="color:var(--primary);font-weight:600"></p>
        <p id="sum-discount" style="color:var(--success);font-weight:600"></p>
        <p id="sum-total" style="color:var(--primary-text);font-weight:700;font-size:17px"><?= $selectedRawPrice > 0 ? 'Thanh toán: ' . formatMoney($selectedRawPrice) : '' ?></p>
        <p>Đổi hoặc huỷ miễn phí trước 4 giờ. Vui lòng đến sớm 10 phút trước giờ hẹn.</p>
        <p>Hotline hỗ trợ: <strong style="color:var(--primary)">1900 1234</strong></p>
    </aside>
</div>
<script>
const SITE_URL = "<?= SITE_URL ?>";
const IS_LOGGED_IN = <?= $bookingCustomer ? 'true' : 'false' ?>;
const PRESELECTED_STAFF_ID = <?= $preselectedStaff ?>;
const MEMBER_DISCOUNT_PERCENT = <?= $bookingMembership ? (int) $bookingMembership['discount_percent'] : 0 ?>;
const MEMBER_TIER_NAME = <?= json_encode($bookingMembership ? $bookingMembership['name'] : '') ?>;
</script>
<script src="<?= SITE_URL ?>/assets/js/booking.js?v=<?= filemtime(BASE_PATH . '/assets/js/booking.js') ?>"></script>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
