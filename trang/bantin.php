<?php
require_once __DIR__ . '/khoitao.php';
$pageTitle = 'Nhật ký theo mùa';
$email = trim($_POST['email'] ?? '');
$ok = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT IGNORE INTO subscribers (email) VALUES (?)");
            $stmt->execute([$email]);
            $ok = true;
        } catch (PDOException $e) {
            $error = 'Không đăng ký được lúc này.';
        }
    }
}

require_once BASE_PATH . '/includes/header.php';
renderPageHero('Nhật ký theo mùa', 'Một lá thư mỗi tháng — không spam, không mã giảm giá ồn ào.', 'lotus');
?>
<div class="container pad-page" style="max-width:640px">
    <?php if ($ok): ?>
        <div class="alert alert-success">Đã ghi nhận <?= clean($email) ?>. Lá thư mùa thu sẽ tới hộp thư của bạn.</div>
    <?php else: ?>
        <?php if ($error): ?><div class="alert alert-error"><?= clean($error) ?></div><?php endif; ?>
        <form method="post" class="gift-form">
            <label>Email</label>
            <input type="email" name="email" required value="<?= clean($email) ?>">
            <button type="submit" class="btn-gold" style="margin-top:20px">Đăng ký</button>
        </form>
    <?php endif; ?>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
