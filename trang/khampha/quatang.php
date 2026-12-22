<?php
require_once dirname(__DIR__) . '/khoitao.php';
$pageTitle = 'Thẻ quà tặng';
$pageDesc = 'Đặt thẻ quà tặng Lotus Spa — dùng mã thẻ trừ trực tiếp khi đặt lịch.';

$ok = false;
$issuedCode = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $recipient = trim((string) ($_POST['recipient_name'] ?? ''));
    $amount = (float) ($_POST['amount'] ?? 0);
    $message = trim((string) ($_POST['message'] ?? ''));

    if (!$name || !$email || !in_array((int) $amount, [500000, 1500000, 3000000], true)) {
        $error = 'Vui lòng điền tên, email và mệnh giá hợp lệ.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } else {
        $pdo->beginTransaction();
        try {
            $code = 'GIFT-' . strtoupper(bin2hex(random_bytes(3)));
            $expiresAt = date('Y-m-d', strtotime('+365 days'));

            $gStmt = $pdo->prepare("INSERT INTO gift_cards
                (code, amount, remaining_amount, buyer_name, buyer_email, buyer_phone, recipient_name, message, status, expires_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
            $gStmt->execute([$code, $amount, $amount, $name, $email, $phone, $recipient ?: null, $message ?: null, $expiresAt]);

            $stmt = $pdo->prepare("INSERT INTO contact_messages (full_name, email, phone, subject, message) VALUES (?,?,?,?,?)");
            $stmt->execute([
                $name, $email, $phone,
                'Đặt thẻ quà ' . formatMoney($amount) . ' (' . $code . ')',
                ($recipient ? "Người nhận: $recipient\n" : '') . ($message ?: 'Yêu cầu thẻ quà tặng'),
            ]);
            $pdo->commit();
            $issuedCode = $code;
            $ok = true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Gift card order error: ' . $e->getMessage());
            $error = 'Không gửi được yêu cầu. Vui lòng gọi 1900 1234.';
        }
    }
}

require_once BASE_PATH . '/includes/header.php';
renderPageHero('Thẻ quà tặng', 'Tặng trải nghiệm thư giãn với mã thẻ quà dùng trực tiếp khi đặt lịch.', 'tea');
?>
<div class="container pad-page">
    <div class="gift-grid">
        <div class="gift-card">
            <span class="tag">Cơ bản</span>
            <h3>500.000đ</h3>
            <p>Phù hợp chăm sóc da cơ bản hoặc thư giãn chân thảo mộc.</p>
        </div>
        <div class="gift-card">
            <span class="tag">Phổ biến</span>
            <h3>1.500.000đ</h3>
            <p>Phù hợp Gold Facial, Hot Stone hoặc combo chăm sóc toàn thân.</p>
        </div>
        <div class="gift-card">
            <span class="tag">Cao cấp</span>
            <h3>3.000.000đ</h3>
            <p>Dùng trừ dần nhiều lần trong thời hạn 12 tháng.</p>
        </div>
    </div>

    <?php if ($ok): ?>
        <div class="alert alert-success" style="max-width:640px;margin:0 auto">
            <strong>Đã ghi nhận yêu cầu thẻ quà tặng!</strong><br>
            Mã thẻ của bạn là: <code style="font-size:16px;font-weight:700"><?= clean($issuedCode) ?></code><br>
            Sau khi thanh toán tại spa hoặc chuyển khoản xác nhận, nhân viên sẽ kích hoạt mã để người nhận nhập trực tiếp khi đặt lịch.
        </div>
    <?php else: ?>
        <?php if ($error): ?><div class="alert alert-error" style="max-width:640px;margin:0 auto 16px"><?= clean($error) ?></div><?php endif; ?>
        <form method="post" class="gift-form" style="max-width:640px;margin:0 auto">
            <p class="eyebrow">Đăng ký thẻ quà</p>
            <h2>Đặt thẻ quà tặng</h2>
            <label>Họ tên người đặt</label>
            <input type="text" name="full_name" required value="<?= clean($_POST['full_name'] ?? '') ?>">
            <label>Email</label>
            <input type="email" name="email" required value="<?= clean($_POST['email'] ?? '') ?>">
            <label>Điện thoại</label>
            <input type="text" name="phone" value="<?= clean($_POST['phone'] ?? '') ?>">
            <label>Tên người nhận (không bắt buộc)</label>
            <input type="text" name="recipient_name" value="<?= clean($_POST['recipient_name'] ?? '') ?>">
            <label>Mệnh giá</label>
            <select name="amount" required>
                <option value="500000">500.000đ</option>
                <option value="1500000">1.500.000đ</option>
                <option value="3000000">3.000.000đ</option>
            </select>
            <label>Lời chúc (không bắt buộc)</label>
            <textarea name="message" rows="3" placeholder="Viết lời nhắn gửi đến người nhận..."><?= clean($_POST['message'] ?? '') ?></textarea>
            <button type="submit" class="btn-gold" style="margin-top:20px">Gửi yêu cầu tạo thẻ</button>
        </form>
    <?php endif; ?>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
