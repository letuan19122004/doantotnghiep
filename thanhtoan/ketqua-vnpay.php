<?php
require_once __DIR__ . '/../config/config.php';

$vnpData = $_GET;
$pageTitle = 'Kết quả thanh toán';

if (!vnpayVerify($vnpData)) {
    require_once BASE_PATH . '/includes/header.php';
    renderPageHero('Thanh toán', 'Chữ ký không hợp lệ — giao dịch không được xác thực.');
    echo '<div class="container pad-page"><div class="alert alert-error">Chữ ký VNPay không hợp lệ.</div></div>';
    require_once BASE_PATH . '/includes/footer.php';
    exit;
}

$txnRef = $vnpData['vnp_TxnRef'] ?? '';
$responseCode = $vnpData['vnp_ResponseCode'] ?? '';
$returnedAmount = isset($vnpData['vnp_Amount']) ? (int) $vnpData['vnp_Amount'] : null;

$stmt = $pdo->prepare("SELECT p.*, a.customer_id, a.appointment_date, a.appointment_time,
        s.name AS service_name, s.price, c.full_name, c.email
    FROM payments p
    JOIN appointments a ON a.id = p.appointment_id
    JOIN services s ON s.id = a.service_id
    JOIN customers c ON c.id = a.customer_id
    WHERE p.transaction_code = ?");
$stmt->execute([$txnRef]);
$payment = $stmt->fetch();

require_once BASE_PATH . '/includes/header.php';

if (!$payment) {
    renderPageHero('Thanh toán', 'Không tìm thấy giao dịch.');
    echo '<div class="container pad-page"><div class="alert alert-error">Không tìm thấy giao dịch tương ứng.</div></div>';
    require_once BASE_PATH . '/includes/footer.php';
    exit;
}

$payload = [
    'full_name' => $payment['full_name'],
    'email' => $payment['email'],
    'service_name' => $payment['service_name'],
    'price' => $payment['amount'],
    'transaction_code' => $txnRef,
    'customer_id' => $payment['customer_id'],
];

$expectedAmount = (int) round(((float) $payment['amount']) * 100);
if ($responseCode === '00' && $returnedAmount !== $expectedAmount) {
    renderPageHero('Thanh toán', 'Số tiền giao dịch không khớp.');
    echo '<div class="container pad-page"><div class="alert alert-error">Số tiền VNPay trả về không khớp với giao dịch.</div></div>';
    require_once BASE_PATH . '/includes/footer.php';
    exit;
}

if ($responseCode === '00') {
    if ($payment['status'] !== 'success') {
        $pdo->prepare("UPDATE payments SET status='success', paid_at=NOW() WHERE id=?")->execute([$payment['id']]);
        $pdo->prepare("UPDATE appointments SET payment_status='paid',
            status=CASE WHEN status='pending' THEN 'confirmed' ELSE status END WHERE id=?")
            ->execute([$payment['appointment_id']]);
        notifyPaymentSuccess($payload);
    }
    renderPageHero('Thanh toán thành công', 'Lịch hẹn đã được xác nhận.');
    $confirmation = isDemoCustomerEmail($payment['email'])
        ? 'Đã ghi nhận thanh toán thử vào báo cáo doanh thu.'
        : 'Đã nhận thanh toán VNPay. Email xác nhận đã được gửi / lưu vào hộp thư.';
    echo '<div class="container pad-page text-center">
        <div class="alert alert-success">' . $confirmation . '</div>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
            <a href="' . SITE_URL . '/thanhtoan/hoadon.php?appointment_id=' . (int)$payment['appointment_id'] . '" class="btn-secondary">Xem / In hóa đơn</a>
            <a href="' . SITE_URL . '/khachhang/lichhen.php" class="btn-gold">Xem lịch hẹn</a>
        </div>
    </div>';
} else {
    if ($payment['status'] === 'pending') {
        $pdo->prepare("UPDATE payments SET status='failed' WHERE id=?")->execute([$payment['id']]);
        notifyPaymentFailed($payload);
    }
    renderPageHero('Thanh toán chưa hoàn tất', 'Bạn có thể thử lại hoặc trả tại Maison.');
    echo '<div class="container pad-page text-center">
        <div class="alert alert-error">Giao dịch bị huỷ hoặc không thành công.</div>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
            <a href="' . SITE_URL . '/thanhtoan/vnpay.php?appointment_id=' . (int)$payment['appointment_id'] . '" class="btn-gold">Thử lại VNPay</a>
            <a href="' . SITE_URL . '/khachhang/lichhen.php" class="btn-secondary">Quay lại</a>
        </div>
    </div>';
}

require_once BASE_PATH . '/includes/footer.php';
