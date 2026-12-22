<?php
require_once __DIR__ . '/../config/config.php';

$error = '';
$info = '';
$sentSuccess = false;
$submittedEmail = trim((string) ($_POST['email'] ?? $_GET['email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang và thử lại.';
    } else {
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $submittedEmail = $email;

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Vui lòng nhập địa chỉ email hợp lệ.';
        } else {
            $stmt = $pdo->prepare("SELECT id, full_name, email, status FROM customers WHERE LOWER(email) = ? LIMIT 1");
            $stmt->execute([$email]);
            $customer = $stmt->fetch();

            if ($customer && $customer['status'] === 'active' && !isDemoCustomerEmail((string) $customer['email'])) {
                $res = createPasswordReset($pdo, $customer);
                if (!$res['ok']) {
                    $wait = (int) ($res['cooldown'] ?? AUTH_OTP_COOLDOWN_SECONDS);
                    $_SESSION['password_reset_email'] = $customer['email'];
                    $info = "Yêu cầu vừa được gửi. Vui lòng kiểm tra hộp thư (kể cả mục Spam) hoặc gửi lại sau {$wait} giây.";
                } else {
                    $resetUrl = SITE_URL . '/khachhang/datlaimatkhau.php?token=' . urlencode($res['token']);
                    $mailOk = sendPasswordResetMail(
                        $customer['email'],
                        $resetUrl,
                        $res['otp'],
                        (string) ($customer['full_name'] ?? ''),
                        (int) $customer['id']
                    );
                    if (!$mailOk) {
                        cancelPasswordReset($pdo, (int) $res['id']);
                        $error = 'Không gửi được email đặt lại mật khẩu lúc này. Vui lòng thử lại sau.';
                    } else {
                        $_SESSION['password_reset_email'] = $customer['email'];
                        $sentSuccess = true;
                    }
                }
            } else {
                // Giữ thông báo trung tính để không lộ email nào đã đăng ký trong hệ thống
                $_SESSION['password_reset_email'] = $email;
                $sentSuccess = true;
            }
        }
    }
}

$pageTitle = 'Quên mật khẩu';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-split">
    <div class="auth-visual" style="background-image:url('<?= spaImg('ritual', 1400) ?>')">
        <div class="auth-visual-copy">
            <p class="eyebrow">Recovery</p>
            <h2>Khôi phục quyền truy cập nhanh chóng và an toàn.</h2>
            <p style="color:rgba(247,242,233,.8)">Nhập email đã đăng ký để nhận liên kết và mã xác nhận đặt lại mật khẩu có hiệu lực trong 15 phút.</p>
        </div>
    </div>
    <div class="auth-box">
        <div class="auth-page">
            <p class="eyebrow">Reset Password</p>
            <h1>Quên mật khẩu</h1>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= clean($error) ?></div>
            <?php endif; ?>

            <?php if ($info): ?>
                <div class="alert alert-info"><?= clean($info) ?></div>
            <?php endif; ?>

            <?php if ($sentSuccess): ?>
                <div class="alert alert-success">
                    Nếu email <strong><?= clean($submittedEmail) ?></strong> tồn tại trong hệ thống, chúng tôi đã gửi liên kết và mã xác nhận 6 chữ số. Vui lòng kiểm tra hộp thư đến (kể cả mục Spam).
                </div>
                <p class="muted" style="font-size:14px;margin-bottom:18px">
                    Bạn có thể bấm trực tiếp vào nút <strong>Đặt lại mật khẩu</strong> trong email, hoặc nhập mã 6 chữ số ngay trên trang web.
                </p>
                <a href="<?= SITE_URL ?>/khachhang/datlaimatkhau.php" class="btn-gold" style="width:100%;text-align:center;display:block">
                    Nhập mã xác nhận &amp; Đặt lại mật khẩu
                </a>
                <p style="margin-top:16px">
                    Chưa thấy email? <a href="<?= SITE_URL ?>/khachhang/quenmatkhau.php?email=<?= urlencode($submittedEmail) ?>">Thử lại</a>
                    · <a href="<?= SITE_URL ?>/khachhang/dangnhap.php">Quay lại đăng nhập</a>
                </p>
            <?php else: ?>
                <p class="muted" style="font-size:14px;margin-bottom:16px">
                    Nhập email tài khoản của bạn. Chúng tôi sẽ gửi liên kết và mã xác nhận để đặt lại mật khẩu mới.
                </p>
                <form method="post" class="auth-form">
                    <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                    <label for="reset-email">Email đã đăng ký</label>
                    <input id="reset-email" type="email" name="email" required autofocus placeholder="you@example.com" value="<?= clean($submittedEmail) ?>">
                    <button type="submit" class="btn-gold" style="margin-top:20px;width:100%">Gửi yêu cầu đặt lại mật khẩu</button>
                </form>
                <?php if ($info): ?>
                    <p style="margin-top:14px">
                        <a href="<?= SITE_URL ?>/khachhang/datlaimatkhau.php" class="btn-secondary" style="width:100%;text-align:center;display:block">
                            Đã có mã 6 số? Nhập mã ngay
                        </a>
                    </p>
                <?php endif; ?>
                <p style="margin-top:18px">
                    Đã có mã xác nhận? <a href="<?= SITE_URL ?>/khachhang/datlaimatkhau.php">Nhập mã đặt lại</a><br>
                    Nhớ lại mật khẩu? <a href="<?= SITE_URL ?>/khachhang/dangnhap.php">Quay lại đăng nhập</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
