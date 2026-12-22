<?php
require_once __DIR__ . '/../config/config.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$isTokenMode = ($token !== '');
$tokenRecord = $isTokenMode ? findValidPasswordResetByToken($pdo, $token) : null;

$error = '';
$emailInput = mb_strtolower(trim((string) ($_POST['email'] ?? $_SESSION['password_reset_email'] ?? '')));
$otpInput = trim((string) ($_POST['otp'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang và thử lại.';
    } else {
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (strlen($newPassword) < 6) {
            $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } elseif ($isTokenMode) {
            if (!$tokenRecord) {
                $error = 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn. Vui lòng yêu cầu liên kết mới.';
            } else {
                $done = completePasswordReset($pdo, (int) $tokenRecord['id'], (int) $tokenRecord['customer_id'], $newPassword);
                if (!$done) {
                    $error = 'Liên kết đặt lại mật khẩu đã được sử dụng hoặc đã hết hạn. Vui lòng yêu cầu lại.';
                    $tokenRecord = null;
                } else {
                    sendPasswordChangedMail($tokenRecord['email'], (string) ($tokenRecord['full_name'] ?? ''), (int) $tokenRecord['customer_id']);
                    unset($_SESSION['password_reset_email'], $_SESSION['auth_otp'], $_SESSION['temp_login_user']);
                    redirect(SITE_URL . '/khachhang/dangnhap.php?msg=password_reset');
                }
            }
        } else {
            $verify = verifyPasswordResetOtp($pdo, $emailInput, $otpInput);
            if (!$verify['ok']) {
                $error = $verify['error'];
            } else {
                $reset = $verify['reset'];
                $done = completePasswordReset($pdo, (int) $reset['id'], (int) $reset['customer_id'], $newPassword);
                if (!$done) {
                    $error = 'Yêu cầu đặt lại mật khẩu đã hết hạn hoặc đã được sử dụng. Vui lòng gửi lại yêu cầu mới.';
                } else {
                    sendPasswordChangedMail($reset['email'], (string) ($reset['full_name'] ?? ''), (int) $reset['customer_id']);
                    unset($_SESSION['password_reset_email'], $_SESSION['auth_otp'], $_SESSION['temp_login_user']);
                    redirect(SITE_URL . '/khachhang/dangnhap.php?msg=password_reset');
                }
            }
        }
    }
}

$pageTitle = 'Đặt lại mật khẩu';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-split">
    <div class="auth-visual" style="background-image:url('<?= spaImg('about', 1400) ?>')">
        <div class="auth-visual-copy">
            <p class="eyebrow">Security</p>
            <h2>Thiết lập mật khẩu mới cho tài khoản của bạn.</h2>
            <p style="color:rgba(247,242,233,.8)">Nên chọn mật khẩu có tối thiểu 6 ký tự và không dùng chung với các dịch vụ khác.</p>
        </div>
    </div>
    <div class="auth-box">
        <div class="auth-page">
            <p class="eyebrow">New Password</p>
            <h1>Đặt lại mật khẩu</h1>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= clean($error) ?></div>
            <?php endif; ?>

            <?php if ($isTokenMode && !$tokenRecord): ?>
                <div class="alert alert-warning">
                    Liên kết đặt lại mật khẩu không hợp lệ, đã được sử dụng hoặc đã hết thời gian hiệu lực (15 phút).
                </div>
                <a href="<?= SITE_URL ?>/khachhang/quenmatkhau.php" class="btn-gold" style="width:100%;text-align:center;display:block">
                    Yêu cầu liên kết mới
                </a>
                <p style="margin-top:16px">
                    <a href="<?= SITE_URL ?>/khachhang/dangnhap.php">← Quay lại đăng nhập</a>
                </p>
            <?php elseif ($isTokenMode && $tokenRecord): ?>
                <p class="muted" style="font-size:14px;margin-bottom:16px">
                    Tài khoản: <strong style="color:var(--ink)"><?= clean($tokenRecord['email']) ?></strong>
                </p>
                <form method="post" class="auth-form">
                    <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                    <input type="hidden" name="token" value="<?= clean($token) ?>">
                    <label for="new-password">Mật khẩu mới</label>
                    <input id="new-password" type="password" name="new_password" required minlength="6" autofocus autocomplete="new-password" placeholder="Tối thiểu 6 ký tự">
                    <label for="confirm-password">Xác nhận mật khẩu mới</label>
                    <input id="confirm-password" type="password" name="confirm_password" required minlength="6" autocomplete="new-password" placeholder="Nhập lại mật khẩu mới">
                    <button type="submit" class="btn-gold" style="margin-top:20px;width:100%">Cập nhật mật khẩu mới</button>
                </form>
                <p style="margin-top:16px">
                    <a href="<?= SITE_URL ?>/khachhang/dangnhap.php">← Quay lại đăng nhập</a>
                </p>
            <?php else: ?>
                <p class="muted" style="font-size:14px;margin-bottom:16px">
                    Nhập email, mã xác nhận 6 chữ số đã gửi tới hộp thư của bạn và đặt mật khẩu mới.
                </p>
                <form method="post" class="auth-form">
                    <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                    <label for="otp-email">Email</label>
                    <input id="otp-email" type="email" name="email" required value="<?= clean($emailInput) ?>" placeholder="you@example.com">
                    <label for="otp-code">Mã xác nhận 6 chữ số</label>
                    <input id="otp-code" type="text" name="otp" required maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code" placeholder="••••••" class="otp-input" value="<?= clean($otpInput) ?>">
                    <label for="new-password">Mật khẩu mới</label>
                    <input id="new-password" type="password" name="new_password" required minlength="6" autocomplete="new-password" placeholder="Tối thiểu 6 ký tự">
                    <label for="confirm-password">Xác nhận mật khẩu mới</label>
                    <input id="confirm-password" type="password" name="confirm_password" required minlength="6" autocomplete="new-password" placeholder="Nhập lại mật khẩu mới">
                    <button type="submit" class="btn-gold" style="margin-top:20px;width:100%">Xác nhận &amp; Đặt lại mật khẩu</button>
                </form>
                <p style="margin-top:16px">
                    Chưa nhận được mã? <a href="<?= SITE_URL ?>/khachhang/quenmatkhau.php<?= $emailInput ? '?email=' . urlencode($emailInput) : '' ?>">Gửi lại yêu cầu</a><br>
                    <a href="<?= SITE_URL ?>/khachhang/dangnhap.php">← Quay lại đăng nhập</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
