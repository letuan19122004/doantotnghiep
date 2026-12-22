<?php
require_once __DIR__ . '/khoitao.php';

if (empty($_SESSION['auth_otp'])) {
    header('Location: ' . SITE_URL);
    exit;
}

$error = '';
$info = '';
$success = '';
$action = $_SESSION['auth_otp']['action'];
$email = $_SESSION['auth_otp']['email'];
$name = (string) ($_SESSION['auth_otp']['name'] ?? '');
if ($name === '') {
    if ($action === 'login') {
        $name = (string) ($_SESSION['temp_login_user']['full_name'] ?? '');
    } elseif ($action === 'register') {
        $name = (string) ($_SESSION['temp_register_user']['full_name'] ?? '');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
    } elseif (isset($_POST['resend_otp'])) {
        $cooldown = 0;
        if (startEmailOTP($email, $action, $name, $cooldown)) {
            $success = 'Đã gửi lại mã xác thực mới đến hộp thư của bạn.';
        } elseif ($cooldown > 0) {
            $error = "Bạn chỉ có thể gửi lại mã sau mỗi " . AUTH_OTP_COOLDOWN_SECONDS . " giây. Vui lòng chờ {$cooldown} giây.";
        } else {
            $error = 'Không gửi được mã xác thực. Vui lòng thử lại sau.';
        }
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
                    } elseif (isCustomerPhoneTaken($pdo, (string) ($reg['phone'] ?? ''))) {
                        unset($_SESSION['temp_register_user']);
                        $error = 'Số điện thoại này đã được đăng ký trước đó. Vui lòng sử dụng số điện thoại khác.';
                    } else {
                        try {
                            $defaultAvatar = generateDefaultAvatar($reg['full_name']);
                            $stmt = $pdo->prepare("INSERT INTO customers (full_name, email, phone, password, avatar) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$reg['full_name'], $reg['email'], normalizePhoneNumber((string) $reg['phone']), $reg['password'], $defaultAvatar]);

                            session_regenerate_id(true);
                            $_SESSION['customer_id'] = $pdo->lastInsertId();
                            $_SESSION['customer_name'] = $reg['full_name'];
                            unset($_SESSION['temp_register_user']);
                            redirect(SITE_URL . '/khachhang/taikhoan.php?msg=registered');
                        } catch (PDOException $e) {
                            if ($e->getCode() === '23000') {
                                unset($_SESSION['temp_register_user']);
                                $error = 'Email hoặc số điện thoại này đã được đăng ký trước đó.';
                            } else {
                                throw $e;
                            }
                        }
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

$cooldownRemaining = getEmailOtpCooldownRemaining($email, AUTH_OTP_COOLDOWN_SECONDS);
if (($_GET['cooldown'] ?? '') === '1' && $cooldownRemaining > 0 && !$error && !$success) {
    $info = "Mã xác thực đã gửi trước đó vẫn còn hiệu lực. Vui lòng nhập mã đã nhận hoặc chờ {$cooldownRemaining} giây để gửi mã mới.";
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
        <?php if ($success): ?>
            <div class="alert alert-success"><?= clean($success) ?></div>
        <?php endif; ?>
        <?php if ($info): ?>
            <div class="alert alert-info"><?= clean($info) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
            <div style="margin-bottom:18px">
                <input type="text" name="otp" maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code" required autofocus
                       placeholder="••••••" class="otp-input">
            </div>
            <button type="submit" class="btn-gold btn-lg" style="width:100%">
                Xác thực &amp; Hoàn tất
            </button>
        </form>

        <form method="POST" action="" style="margin-top:16px;text-align:center">
            <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
            <input type="hidden" name="resend_otp" value="1">
            <button type="submit" id="resend-otp-btn" class="btn-secondary" style="width:100%"
                    data-cooldown="<?= (int) $cooldownRemaining ?>"
                    <?= $cooldownRemaining > 0 ? 'disabled' : '' ?>>
                <?php if ($cooldownRemaining > 0): ?>
                    Gửi lại mã sau <span id="resend-otp-countdown"><?= (int) $cooldownRemaining ?></span>s
                <?php else: ?>
                    Gửi lại mã xác thực
                <?php endif; ?>
            </button>
            <p class="muted" style="font-size:12px;margin-top:8px">
                Giới hạn gửi tối đa 1 mã mỗi <?= AUTH_OTP_COOLDOWN_SECONDS ?> giây để bảo vệ tài khoản.
            </p>
        </form>
    </div>
</div>

<script>
(function () {
    var btn = document.getElementById('resend-otp-btn');
    if (!btn) return;
    var left = parseInt(btn.getAttribute('data-cooldown') || '0', 10);
    if (left <= 0) return;

    var timer = setInterval(function () {
        left -= 1;
        if (left <= 0) {
            clearInterval(timer);
            btn.disabled = false;
            btn.textContent = 'Gửi lại mã xác thực';
            return;
        }
        var span = document.getElementById('resend-otp-countdown');
        if (span) {
            span.textContent = String(left);
        } else {
            btn.textContent = 'Gửi lại mã sau ' + left + 's';
        }
    }, 1000);
})();
</script>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
