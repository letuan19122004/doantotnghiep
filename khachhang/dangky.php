<?php
require_once __DIR__ . '/../config/config.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = normalizePhoneNumber((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (!$fullName || !$email || !$phone || !$password) {
        $error = 'Vui lòng điền đầy đủ thông tin';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ';
    } elseif (!preg_match('/^0\d{9,10}$/', $phone)) {
        $error = 'Số điện thoại không hợp lệ (phải bắt đầu bằng 0, 10–11 số)';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự';
    } elseif ($password !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM customers WHERE LOWER(email) = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email này đã được đăng ký';
        } elseif (isCustomerPhoneTaken($pdo, $phone)) {
            $error = 'Số điện thoại này đã được đăng ký';
        } else {
            $_SESSION['temp_register_user'] = [
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'password' => password_hash($password, PASSWORD_DEFAULT),
            ];

            $cooldown = 0;
            if (startEmailOTP($email, 'register', $fullName, $cooldown)) {
                redirect(SITE_URL . '/trang/xac-thuc-otp.php');
            }

            if ($cooldown > 0) {
                if (hasActiveEmailOtp($email, 'register')) {
                    redirect(SITE_URL . '/trang/xac-thuc-otp.php?cooldown=1');
                }
                unset($_SESSION['temp_register_user']);
                $error = "Bạn vừa yêu cầu mã xác thực gần đây. Vui lòng chờ {$cooldown} giây trước khi gửi lại mã mới.";
            } else {
                unset($_SESSION['temp_register_user']);
                $error = 'Không gửi được mã xác thực. Vui lòng thử lại sau.';
            }
        }
    }
}

$pageTitle = 'Đăng ký';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-split">
    <div class="auth-visual" style="background-image:url('<?= spaImg('about', 1400) ?>')">
        <div class="auth-visual-copy">
            <p class="eyebrow">Join</p>
            <h2>Một hồ sơ. Mọi liệu trình về sau đều nhớ bạn.</h2>
        </div>
    </div>
    <div class="auth-box">
        <div class="auth-page">
            <p class="eyebrow">Create</p>
            <h1>Đăng ký</h1>
            <?php if ($error): ?><div class="alert alert-error"><?= clean($error) ?></div><?php endif; ?>
            <form method="post" class="auth-form">
                <label>Họ và tên</label>
                <input type="text" name="full_name" required value="<?= clean($_POST['full_name'] ?? '') ?>">
                <label>Email</label>
                <input type="email" name="email" required value="<?= clean($_POST['email'] ?? '') ?>">
                <label>Số điện thoại</label>
                <input type="text" name="phone" required pattern="0[0-9]{9,10}" maxlength="11" placeholder="0912345678" value="<?= clean($_POST['phone'] ?? '') ?>">
                <label>Mật khẩu</label>
                <input type="password" name="password" required minlength="6">
                <label>Xác nhận mật khẩu</label>
                <input type="password" name="confirm_password" required minlength="6">
                <button type="submit" class="btn-gold" style="margin-top:20px">Tạo tài khoản</button>
            </form>
            <div class="auth-divider"><span>hoặc</span></div>
            <a href="<?= SITE_URL ?>/khachhang/google_login.php<?= !empty($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '' ?>" class="btn-google">
                <svg width="18" height="18" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09A6.97 6.97 0 0 1 5.48 12c0-.72.13-1.43.36-2.09V7.07H2.18A11 11 0 0 0 1 12c0 1.78.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                Tiếp tục với Google
            </a>
            <p>Đã có tài khoản? <a href="<?= SITE_URL ?>/khachhang/dangnhap.php">Đăng nhập</a></p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
