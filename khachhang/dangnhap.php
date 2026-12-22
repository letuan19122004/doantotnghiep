<?php
require_once __DIR__ . '/../config/config.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM customers WHERE LOWER(email) = ?");
    $stmt->execute([$email]);
    $customer = $stmt->fetch();

    if (!$customer || empty($customer['password']) || !password_verify($password, (string) $customer['password'])) {
        $error = 'Email hoặc mật khẩu không đúng';
    } elseif ($customer['status'] === 'blocked') {
        $error = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ hotline.';
    } else {
        $_SESSION['temp_login_user'] = [
            'id' => $customer['id'],
            'full_name' => $customer['full_name'],
        ];
        $_SESSION['login_redirect_to'] = safeRedirectUrl(
            $_GET['redirect'] ?? '',
            SITE_URL . '/khachhang/taikhoan.php'
        );

        $cooldown = 0;
        if (startEmailOTP($customer['email'], 'login', $customer['full_name'], $cooldown)) {
            redirect(SITE_URL . '/trang/xac-thuc-otp.php');
        }

        if ($cooldown > 0) {
            if (hasActiveEmailOtp($customer['email'], 'login')) {
                redirect(SITE_URL . '/trang/xac-thuc-otp.php?cooldown=1');
            }
            unset($_SESSION['temp_login_user'], $_SESSION['login_redirect_to']);
            $error = "Bạn vừa yêu cầu mã xác thực gần đây. Vui lòng chờ {$cooldown} giây trước khi gửi lại mã mới.";
        } else {
            unset($_SESSION['temp_login_user'], $_SESSION['login_redirect_to']);
            $error = 'Không gửi được mã xác thực. Vui lòng thử lại sau.';
        }
    }
}

$pageTitle = 'Đăng nhập';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-split">
    <div class="auth-visual" style="background-image:url('<?= spaImg('ritual', 1400) ?>')">
        <div class="auth-visual-copy">
            <p class="eyebrow">Member</p>
            <h2>Tài khoản để giữ giờ, nhớ da, nhớ lực tay.</h2>
            <p style="color:rgba(247,242,233,.8)">Đăng nhập để đặt lịch, xem lịch sử và thanh toán VNPay.</p>
        </div>
    </div>
    <div class="auth-box">
        <div class="auth-page">
            <p class="eyebrow">Sign in</p>
            <h1>Đăng nhập</h1>
            <?php if (($_GET['msg'] ?? '') === 'password_reset'): ?>
                <div class="alert alert-success">Đặt lại mật khẩu thành công! Vui lòng đăng nhập bằng mật khẩu mới.</div>
            <?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><?= clean($error) ?></div><?php endif; ?>
            <form method="post" class="auth-form">
                <label for="login-email">Email</label>
                <input id="login-email" type="email" name="email" required value="<?= clean($_POST['email'] ?? '') ?>">
                <div class="auth-label-row">
                    <label for="login-password">Mật khẩu</label>
                    <a href="<?= SITE_URL ?>/khachhang/quenmatkhau.php" class="auth-forgot-link">Quên mật khẩu?</a>
                </div>
                <input id="login-password" type="password" name="password" required>
                <button type="submit" class="btn-gold" style="margin-top:20px">Đăng nhập</button>
            </form>
            <div class="auth-divider"><span>hoặc</span></div>
            <a href="<?= SITE_URL ?>/khachhang/google_login.php<?= !empty($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '' ?>" class="btn-google">
                <svg width="18" height="18" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09A6.97 6.97 0 0 1 5.48 12c0-.72.13-1.43.36-2.09V7.07H2.18A11 11 0 0 0 1 12c0 1.78.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                Tiếp tục với Google
            </a>
            <p>Chưa có tài khoản? <a href="<?= SITE_URL ?>/khachhang/dangky.php">Đăng ký</a></p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
