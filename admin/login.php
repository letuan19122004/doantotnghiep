<?php
require_once __DIR__ . '/../config/config.php';
$error = '';

if (isAdminLoggedIn()) {
    redirect(SITE_URL . '/admin/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? OR LOWER(email) = LOWER(?)");
    $stmt->execute([$login, $login]);
    $admin = $stmt->fetch();

    if (!$admin || empty($admin['password']) || !password_verify($password, (string) $admin['password'])) {
        $error = 'Email hoặc mật khẩu không đúng';
    } else {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        $_SESSION['admin_role'] = $admin['role'];
        redirect(SITE_URL . '/admin/index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>Đăng nhập quản trị - <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= filemtime(BASE_PATH . '/assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=<?= filemtime(BASE_PATH . '/assets/css/admin.css') ?>">
</head>
<body class="admin-login-body">
    <div class="admin-login-box">
        <p class="eyebrow" style="margin-bottom:6px">Lotus Spa</p>
        <h1>Đăng nhập quản trị</h1>
        <?php if ($error): ?><div class="alert alert-error"><?= clean($error) ?></div><?php endif; ?>
        <form method="post">
            <label>Email hoặc tên đăng nhập</label>
            <input type="text" name="email" required autofocus autocapitalize="none" spellcheck="false" autocomplete="username">
            <label>Mật khẩu</label>
            <input type="password" name="password" required>
            <button type="submit" class="btn-primary btn-lg" style="width:100%;margin-top:18px">Đăng nhập</button>
        </form>
    </div>
</body>
</html>
