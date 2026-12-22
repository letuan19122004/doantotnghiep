<?php
require_once __DIR__ . '/khoitao.php';

if (empty($_SESSION['auth_otp'])) {
    header('Location: ' . SITE_URL);
    exit;
}

$error = '';
$action = $_SESSION['auth_otp']['action'];
$email = $_SESSION['auth_otp']['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
    } else {
        $inputOtp = $_POST['otp'] ?? '';

        if (checkOTP($inputOtp, $email, $action)) {
            if ($action === 'register') {
                $reg = $_SESSION['temp_register_user'] ?? null;
                if ($reg) {
                    $chk = $pdo->prepare("SELECT id FROM customers WHERE LOWER(email) = ?");
                    $chk->execute([mb_strtolower($reg['email'])]);
                    if ($chk->fetch()) {
                        unset($_SESSION['temp_register_user']);
                        $error = 'Email này đã được đăng ký trước đó. Vui lòng đăng nhập.';
                    } else {
                        $defaultAvatar = generateDefaultAvatar($reg['full_name']);
                        $stmt = $pdo->prepare("INSERT INTO customers (full_name, email, phone, password, avatar) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$reg['full_name'], $reg['email'], $reg['phone'], $reg['password'], $defaultAvatar]);

                        session_regenerate_id(true);
                        $_SESSION['customer_id'] = $pdo->lastInsertId();
                        $_SESSION['customer_name'] = $reg['full_name'];
                        unset($_SESSION['temp_register_user']);
                        redirect(SITE_URL . '/khachhang/taikhoan.php?msg=registered');
                    }
                } else {
                    redirect(SITE_URL . '/khachhang/dangky.php');
                }

            } elseif ($action === 'login') {
                $user = $_SESSION['temp_login_user'] ?? null;
                if ($user) {
                    session_regenerate_id(true);
                    $_SESSION['customer_id'] = $user['id'];
                    $_SESSION['customer_name'] = $user['full_name'];
                    unset($_SESSION['temp_login_user']);
                }
                $redirectTo = safeRedirectUrl(
                    $_SESSION['login_redirect_to'] ?? '',
                    SITE_URL . '/khachhang/taikhoan.php'
                );
                unset($_SESSION['login_redirect_to']);
                redirect($redirectTo);
            }
        } else {
            $error = 'Mã OTP không chính xác hoặc đã hết thời gian hiệu lực.';
        }
    }
}

$pageTitle = 'Xác thực OTP';
require_once BASE_PATH . '/includes/header.php';
?>

<div class="container pad-page" style="max-width:440px">
    <div class="otp-card">
        <h2 style="text-align:center;margin-bottom:8px">Xác thực tài khoản</h2>
        <p class="muted" style="text-align:center;margin-bottom:20px">
            Mã OTP gồm 6 chữ số đã được gửi đến hộp thư<br><strong style="color:var(--ink)"><?= htmlspecialchars($email) ?></strong>
        </p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= clean($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
            <div style="margin-bottom:18px">
                <input type="text" name="otp" maxlength="6" pattern="[0-9]{6}" required autofocus
                       placeholder="••••••" class="otp-input">
            </div>
            <button type="submit" class="btn-gold btn-lg" style="width:100%">
                Xác thực &amp; Hoàn tất
            </button>
        </form>
    </div>
</div>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>