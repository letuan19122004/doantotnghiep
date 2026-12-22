<?php
require_once __DIR__ . '/../config/config.php';
requireCustomerLogin();

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([currentCustomerId()]);
$customer = $stmt->fetch();
if (!$customer) {
    redirect(SITE_URL . '/khachhang/dangnhap.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
    } elseif (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['avatar'];
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $maxSize = 5 * 1024 * 1024; // 5MB
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) finfo_close($finfo);

        if (!isset($allowedMimes[$detectedMime]) || !@getimagesize($file['tmp_name'])) {
            $error = 'Chỉ chấp nhận file ảnh JPG, PNG hoặc WebP hợp lệ';
        } elseif ($file['size'] > $maxSize) {
            $error = 'File không được vượt quá 5MB';
        } else {
            $uploadDir = __DIR__ . '/../uploads/avatars/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Xóa avatar cũ nếu không phải URL Google
            if (!empty($customer['avatar']) && !str_starts_with($customer['avatar'], 'http')) {
                $oldFile = $uploadDir . basename($customer['avatar']);
                if (file_exists($oldFile)) {
                    unlink($oldFile);
                }
            }

            $extension = $allowedMimes[$detectedMime];
            $filename = 'avatar_' . currentCustomerId() . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
            $destination = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $stmt = $pdo->prepare("UPDATE customers SET avatar = ? WHERE id = ?");
                $stmt->execute([$filename, currentCustomerId()]);
                $success = 'Cập nhật avatar thành công!';

                // Refresh customer data
                $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
                $stmt->execute([currentCustomerId()]);
                $customer = $stmt->fetch();
            } else {
                $error = 'Không thể upload file. Vui lòng thử lại.';
            }
        }
    } else {
        $error = 'Vui lòng chọn một file ảnh';
    }
}

$pageTitle = 'Thay đổi avatar';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container pad-page" style="max-width:560px">
    <div class="card">
        <a href="<?= SITE_URL ?>/khachhang/taikhoan.php" style="color:var(--primary); font-weight:600; font-size:14px; display:inline-block; margin-bottom:16px;">← Quay lại tài khoản</a>

        <p class="eyebrow">Hồ sơ cá nhân</p>
        <h2>Thay đổi avatar</h2>

        <div style="text-align:center; margin:24px 0;">
            <img src="<?= clean(getCustomerAvatarUrl($customer)) ?>" alt="Avatar" class="avatar" style="width:136px; height:136px; margin:0 auto; border:3px solid var(--primary-soft);">
            <p class="muted" style="margin-top:10px;">Avatar hiện tại</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= clean($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= clean($success) ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="auth-form">
            <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
            <label>Chọn ảnh mới (JPG, PNG, WebP - tối đa 5MB)</label>
            <input type="file" name="avatar" accept="image/jpeg,image/png,image/jpg,image/webp" required style="padding:10px; border:1px solid #d5c8b5; background:#fff;">

            <button type="submit" class="btn-gold" style="margin-top:24px; width:100%;">Upload avatar</button>
        </form>

        <div style="margin-top:24px; padding-top:18px; border-top:1px solid var(--line);">
            <p class="muted" style="margin:0">
                Ảnh đại diện sẽ hiển thị trên thanh điều hướng và phần đánh giá dịch vụ.
            </p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
