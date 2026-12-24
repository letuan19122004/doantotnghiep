<?php
require_once __DIR__ . '/../config/config.php';

$isAdmin = isAdminLoggedIn();
$customerId = currentCustomerId();
if (!$isAdmin && !$customerId) {
    redirect(SITE_URL . '/khachhang/dangnhap.php');
}

$appointmentId = (int) ($_GET['appointment_id'] ?? 0);
$paymentId = (int) ($_GET['payment_id'] ?? 0);

$sql = "SELECT a.*, s.name AS service_name, s.price AS service_price, st.full_name AS staff_name,
        c.full_name AS customer_name, c.phone AS customer_phone, c.email AS customer_email,
        p.id AS pay_id, p.amount AS paid_amount, p.method, p.transaction_code, p.paid_at, p.status AS pay_status
    FROM appointments a
    JOIN services s ON s.id = a.service_id
    JOIN customers c ON c.id = a.customer_id
    LEFT JOIN staff st ON st.id = a.staff_id
    LEFT JOIN payments p ON p.appointment_id = a.id AND p.status = 'success'
    WHERE ";
$params = [];
if ($paymentId > 0) {
    $sql .= "p.id = ?";
    $params[] = $paymentId;
} else {
    $sql .= "a.id = ?";
    $params[] = $appointmentId;
}
if (!$isAdmin) {
    $sql .= " AND a.customer_id = ?";
    $params[] = $customerId;
}
$sql .= " ORDER BY p.id DESC LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    die('Không tìm thấy hóa đơn hợp lệ.');
}

$origPrice = $row['original_price'] !== null ? (float) $row['original_price'] : (float) $row['service_price'];
$discount = (float) ($row['discount_amount'] ?? 0);
$finalPrice = $row['paid_amount'] !== null ? (float) $row['paid_amount'] : appointmentFinalPrice([
    'final_price' => $row['final_price'],
    'price' => $row['service_price'],
]);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>Hóa đơn #<?= (int) $row['id'] ?> - <?= SITE_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
body { font-family: "Be Vietnam Pro", system-ui, sans-serif; background: #f4f7f6; color: #1e293b; margin: 0; padding: calc(20px + env(safe-area-inset-top, 0px)) 16px calc(24px + env(safe-area-inset-bottom, 0px)); }
.receipt { max-width: 640px; margin: 0 auto; background: #fff; border: 1px solid #dde6e3; border-radius: 12px; padding: 32px; overflow-wrap: anywhere; }
.receipt-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 1px solid #dde6e3; padding-bottom: 18px; margin-bottom: 20px; }
.receipt-brand strong { font-size: 20px; color: #1c4e46; display: block; }
.receipt-brand small { color: #5b6875; font-size: 13px; }
.receipt-meta { text-align: right; font-size: 13px; color: #5b6875; }
.receipt-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 20px; font-size: 14px; }
.receipt-table-wrap { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
.receipt-table { width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 14px; }
.receipt-table th, .receipt-table td { padding: 10px 8px; border-bottom: 1px solid #eef3f1; text-align: left; }
.receipt-table th { color: #5b6875; font-weight: 600; background: #f8faf9; }
.receipt-table .num { text-align: right; white-space: nowrap; }
.receipt-total { margin-top: 14px; border-top: 2px solid #dde6e3; padding-top: 12px; font-size: 15px; }
.receipt-total-row { display: flex; justify-content: space-between; gap: 12px; margin: 6px 0; }
.receipt-total-row.grand { font-size: 18px; font-weight: 700; color: #1c4e46; margin-top: 10px; }
.receipt-actions { max-width: 640px; margin: 0 auto 16px; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
.btn { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 10px 18px; border-radius: 8px; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; border: 1px solid #c5d4cf; background: #fff; color: #1e293b; }
.btn-primary { background: #2f7a6d; border-color: #2f7a6d; color: #fff; }
@media print {
    body { background: #fff; padding: 0; }
    .receipt { border: none; border-radius: 0; padding: 0; max-width: 100%; }
    .receipt-actions { display: none; }
}
@media (max-width: 560px) {
    body { padding: 14px 12px 24px; }
    .receipt { padding: 20px 16px; }
    .receipt-grid, .receipt-head { grid-template-columns: 1fr; flex-direction: column; }
    .receipt-meta { text-align: left; }
    .receipt-total-row.grand { font-size: 16px; }
    .receipt-actions .btn { flex: 1 1 auto; }
}
</style>
</head>
<body>
<div class="receipt-actions">
    <a href="<?= $isAdmin ? SITE_URL . '/admin/payments.php' : SITE_URL . '/khachhang/lichhen.php' ?>" class="btn">← Quay lại</a>
    <button type="button" onclick="window.print()" class="btn btn-primary">In hóa đơn</button>
</div>
<div class="receipt">
    <div class="receipt-head">
        <div class="receipt-brand">
            <strong><?= SITE_NAME ?></strong>
            <small>123 Đường Hoa Sen, Quận 1, TP. Hồ Chí Minh<br>Hotline: 1900 1234 · cskh@spa.vn</small>
        </div>
        <div class="receipt-meta">
            <div><strong style="font-size:16px;color:#1e293b">PHIẾU THANH TOÁN</strong></div>
            <div>Mã lịch hẹn: #<?= (int) $row['id'] ?></div>
            <div>Mã giao dịch: <?= clean($row['transaction_code'] ?: 'Chưa có') ?></div>
            <div>Ngày thanh toán: <?= $row['paid_at'] ? date('d/m/Y H:i', strtotime($row['paid_at'])) : date('d/m/Y H:i') ?></div>
        </div>
    </div>

    <div class="receipt-grid">
        <div>
            <strong>Khách hàng</strong><br>
            <?= clean($row['customer_name']) ?><br>
            <?= clean($row['customer_phone'] ?: '—') ?><?= $row['customer_email'] ? ' · ' . clean($row['customer_email']) : '' ?>
        </div>
        <div>
            <strong>Thông tin buổi hẹn</strong><br>
            Ngày giờ: <?= date('d/m/Y', strtotime($row['appointment_date'])) ?> lúc <?= substr($row['appointment_time'], 0, 5) ?><br>
            Chuyên viên: <?= clean($row['staff_name'] ?? 'Chưa phân công') ?>
        </div>
    </div>

    <div class="receipt-table-wrap">
    <table class="receipt-table">
        <thead>
            <tr><th>Dịch vụ</th><th>Thời lượng</th><th class="num">Đơn giá</th></tr>
        </thead>
        <tbody>
            <tr>
                <td><?= clean($row['service_name']) ?></td>
                <td><?= (int) $row['duration_minutes'] ?> phút</td>
                <td class="num"><?= formatMoney($origPrice) ?></td>
            </tr>
        </tbody>
    </table>
    </div>

    <div class="receipt-total">
        <div class="receipt-total-row"><span>Tạm tính</span><span><?= formatMoney($origPrice) ?></span></div>
        <?php
        $memberDisc = (float) ($row['member_discount'] ?? 0);
        $otherDisc = max(0.0, $discount - $memberDisc);
        ?>
        <?php if ($memberDisc > 0):
            $tierCfg = getMembershipTierConfig((string) ($row['member_tier'] ?? 'member'));
        ?>
            <div class="receipt-total-row">
                <span>Ưu đãi thành viên (<?= clean($tierCfg['name']) ?> -<?= (int) $tierCfg['discount_percent'] ?>%)</span>
                <span>-<?= formatMoney($memberDisc) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($otherDisc > 0): ?>
            <div class="receipt-total-row">
                <span>Giảm giá
                    <?php if ($row['customer_package_id']): ?>(Dùng buổi trong gói liệu trình)
                    <?php elseif ($row['voucher_code']): ?>(Mã <?= clean($row['voucher_code']) ?>)
                    <?php elseif ($row['gift_card_code']): ?>(Thẻ quà <?= clean($row['gift_card_code']) ?>)
                    <?php endif; ?>
                </span>
                <span>-<?= formatMoney($otherDisc) ?></span>
            </div>
        <?php endif; ?>
        <div class="receipt-total-row grand">
            <span>Tổng thanh toán (<?= $row['payment_status'] === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' ?>)</span>
            <span><?= formatMoney($finalPrice) ?></span>
        </div>
        <?php if (!empty($row['method'])): ?>
            <div class="receipt-total-row" style="font-size:13px;color:#5b6875">
                <span>Phương thức</span>
                <span><?= strtoupper(clean($row['method'])) ?></span>
            </div>
        <?php endif; ?>
    </div>
    <p style="margin-top:24px;text-align:center;font-size:13px;color:#5b6875">Cảm ơn quý khách đã tin tưởng sử dụng dịch vụ tại <?= SITE_NAME ?>!</p>
</div>
</body>
</html>
