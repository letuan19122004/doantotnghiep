<?php
/**
 * Cổng VNPay ảo — mô phỏng trang thanh toán sandbox trên XAMPP.
 */
require_once __DIR__ . '/../config/config.php';
requireCustomerLogin();

$txn = clean($_GET['txn'] ?? $_POST['txn'] ?? '');
$stmt = $pdo->prepare("SELECT p.*, a.customer_id, a.id AS appointment_id, s.name AS service_name, s.price
    FROM payments p
    JOIN appointments a ON a.id = p.appointment_id
    JOIN services s ON s.id = a.service_id
    WHERE p.transaction_code = ? AND a.customer_id = ?");
$stmt->execute([$txn, currentCustomerId()]);
$payment = $stmt->fetch();

if (!$payment) {
    die('Không tìm thấy giao dịch sandbox.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = ($_POST['result'] ?? '') === 'success' ? '00' : '24';
    $params = [
        'vnp_Amount' => (int) round(((float) $payment['amount']) * 100),
        'vnp_BankCode' => 'NCB',
        'vnp_BankTranNo' => 'MOCK' . date('YmdHis'),
        'vnp_CardType' => 'ATM',
        'vnp_OrderInfo' => 'Thanh toan lich hen #' . $payment['appointment_id'],
        'vnp_PayDate' => date('YmdHis'),
        'vnp_ResponseCode' => $result,
        'vnp_TmnCode' => VNPAY_TMN_CODE,
        'vnp_TransactionNo' => (string) random_int(10000000, 99999999),
        'vnp_TransactionStatus' => $result,
        'vnp_TxnRef' => $txn,
    ];
    $params['vnp_SecureHash'] = vnpaySign($params);
    redirect(VNPAY_RETURN_URL . '?' . http_build_query($params));
}

$pageTitle = 'VNPay Sandbox';
require_once BASE_PATH . '/includes/header.php';
?>
<div class="container pad-page" style="max-width:640px">
    <div class="gift-form">
        <p class="eyebrow">VNPay · Mock sandbox</p>
        <h1>Cổng thanh toán ảo</h1>
        <p>Đây là mô phỏng VNPay trên máy local — không trừ tiền thật. Chọn kết quả để quay về website.</p>
        <p><strong>Liệu trình:</strong> <?= clean($payment['service_name']) ?><br>
           <strong>Số tiền:</strong> <?= formatMoney($payment['amount']) ?><br>
           <strong>Mã GD:</strong> <?= clean($txn) ?></p>
        <p class="muted">Thẻ demo (sandbox thật): 9704198526191432198 · NGUYEN VAN A · 07/15 · OTP 123456</p>
        <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
            <input type="hidden" name="txn" value="<?= clean($txn) ?>">
            <button type="submit" name="result" value="success" class="btn-gold" style="flex:1 1 180px">Thanh toán thành công</button>
            <button type="submit" name="result" value="fail" class="btn-secondary" style="flex:1 1 150px">Huỷ giao dịch</button>
        </form>
    </div>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
