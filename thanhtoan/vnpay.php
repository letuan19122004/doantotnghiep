<?php
require_once __DIR__ . '/../config/config.php';
requireCustomerLogin();

$appointmentId = (int) ($_GET['appointment_id'] ?? 0);

$stmt = $pdo->prepare("SELECT a.*, s.name AS service_name, s.price FROM appointments a
    JOIN services s ON s.id = a.service_id
    WHERE a.id = ? AND a.customer_id = ?");
$stmt->execute([$appointmentId, currentCustomerId()]);
$appointment = $stmt->fetch();

if (!$appointment) {
    die('Không tìm thấy lịch hẹn.');
}
if ($appointment['status'] === 'cancelled') {
    redirect(SITE_URL . '/khachhang/lichhen.php');
}
if ($appointment['payment_status'] === 'paid') {
    redirect(SITE_URL . '/khachhang/lichhen.php');
}

$txnRef = generateTransactionCode();
$payable = appointmentFinalPrice($appointment);
if ($payable <= 0) {
    redirect(SITE_URL . '/khachhang/lichhen.php');
}
$amount = (int) round($payable * 100);

// Dọn các lần thử trước còn treo để không sinh rác trong bảng payments
$pdo->prepare("UPDATE payments SET status='failed' WHERE appointment_id = ? AND status='pending'")
    ->execute([$appointmentId]);

$stmt = $pdo->prepare("INSERT INTO payments (appointment_id, amount, method, transaction_code, status)
    VALUES (?, ?, 'vnpay', ?, 'pending')");
$stmt->execute([$appointmentId, $payable, $txnRef]);

if (VNPAY_MODE === 'mock') {
    redirect(SITE_URL . '/thanhtoan/thu-nghiem.php?txn=' . urlencode($txnRef));
}

$inputData = [
    'vnp_Version' => '2.1.0',
    'vnp_TmnCode' => VNPAY_TMN_CODE,
    'vnp_Amount' => $amount,
    'vnp_Command' => 'pay',
    'vnp_CreateDate' => date('YmdHis'),
    'vnp_CurrCode' => 'VND',
    'vnp_IpAddr' => vnpayClientIp(),
    'vnp_Locale' => 'vn',
    'vnp_OrderInfo' => 'Thanh toan lich hen #' . $appointmentId . ' - ' . $appointment['service_name'],
    'vnp_OrderType' => 'other',
    'vnp_ReturnUrl' => VNPAY_RETURN_URL,
    'vnp_TxnRef' => $txnRef,
    'vnp_ExpireDate' => date('YmdHis', time() + 15 * 60),
];

redirect(vnpayBuildPayUrl($inputData));
