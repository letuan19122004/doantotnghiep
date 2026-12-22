<?php
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['google_pending_customer'])) {
    redirect(SITE_URL . '/khachhang/dangnhap.php');
}

$customer = $_SESSION['google_pending_customer'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
    } else {
        $phone = normalizePhoneNumber((string) ($_POST['phone'] ?? ''));

        if (!preg_match('/^0\d{9,10}$/', $phone)) {
            $error = 'Số điện thoại không hợp lệ (phải bắt đầu bằng 0, 10-11 số).';
        } elseif (isCustomerPhoneTaken($pdo, $phone, (int) $customer['id'])) {
            $error = 'Số điện thoại này đã được sử dụng bởi một tài khoản khác.';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE customers SET phone = ? WHERE id = ?");
                $stmt->execute([$phone, $customer['id']]);
                $customer['phone'] = $phone;
                unset($_SESSION['google_pending_customer']);
                googleCompleteLogin($customer);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = 'Số điện thoại này đã được sử dụng bởi một tài khoản khác.';
                } else {
                    throw $e;
                }
            }
        }
    }
}

$pageTitle = 'Cập nhật số điện thoại';
require_once BASE_PATH . '/includes/header.php';
?>
<div class="auth-split">
    <div class="auth-visual" style="background-image:url('<?= spaImg('about', 1400) ?>')">
        <div class="auth-visual-copy">
            <p class="eyebrow">Welcome</p>
            <h2>Chào <?= clean($customer['full_name']) ?>!</h2>
        </div>
    </div>
    <div class="auth-box">
        <div class="auth-page">
            <p class="eyebrow">One more step</p>
            <h1>Cập nhật số điện thoại</h1>
            <p style="color:#7a7166;font-size:14px;margin-bottom:20px">
                Để hoàn tất đăng ký, vui lòng nhập số điện thoại của bạn.
            </p>
            <p style="font-size:14px;color:#7a7166;margin-bottom:8px">
                Xin chào <strong><?= clean($customer['full_name']) ?></strong> (<?= clean($customer['email']) ?>)
            </p>
            <?php if ($error): ?><div class="alert alert-error"><?= clean($error) ?></div><?php endif; ?>
            <form method="post" class="auth-form">
                <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                <label>Số điện thoại <span style="color:red">*</span></label>
                <input type="tel" name="phone" required pattern="0[0-9]{9,10}" maxlength="11"
                       placeholder="0912345678" value="<?= clean($_POST['phone'] ?? '') ?>">
                <button type="submit" class="btn-gold" style="margin-top:20px">Hoàn tất</button>
            </form>
        </div>
    </div>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
