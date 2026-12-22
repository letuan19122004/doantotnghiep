<?php
require_once __DIR__ . '/khoitao.php';
$pageTitle = 'Liên hệ';
$pageDesc = 'Lotus Spa — 123 Đường Hoa Sen, Quận 1. Hotline 1900 1234.';

$ok = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $subject = trim((string) ($_POST['subject'] ?? 'Liên hệ từ website'));
    $message = trim((string) ($_POST['message'] ?? ''));
    if (!$name || !$email || !$message) {
        $error = 'Vui lòng điền họ tên, email và nội dung.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (full_name, email, phone, subject, message) VALUES (?,?,?,?,?)");
            $stmt->execute([$name, $email, $phone, $subject, $message]);
            $ok = true;
        } catch (PDOException $e) {
            $error = 'Không gửi được. Vui lòng gọi hotline 1900 1234.';
        }
    }
}

require_once BASE_PATH . '/includes/header.php';
renderPageHero('Liên hệ concierge', 'Đặt câu hỏi, hẹn xem Maison, hoặc nhờ soạn liệu trình riêng.', 'about');
?>
<div class="container contact-grid">
    <div>
        <p class="eyebrow">Maison</p>
        <h2>Ghé, gọi, hoặc viết.</h2>
        <div class="info-list">
            <p><strong>Địa chỉ</strong><?= clean(SPA_PUBLIC_CONTACT['address']) ?></p>
            <p><strong>Hotline</strong><?= clean(SPA_PUBLIC_CONTACT['phone']) ?></p>
            <p><strong>Email</strong><?= clean(SPA_PUBLIC_CONTACT['email']) ?></p>
        </div>
        <table class="hours-table">
            <tr><td>Thứ 2 — Thứ 6</td><td><?= clean(SPA_PUBLIC_CONTACT['weekday_hours']) ?></td></tr>
            <tr><td>Thứ 7 — Chủ nhật</td><td><?= clean(SPA_PUBLIC_CONTACT['weekend_hours']) ?></td></tr>
            <tr><td>Walk-in</td><td>Chỉ nhận nếu còn giường</td></tr>
        </table>
        <iframe class="map-embed" title="Bản đồ Lotus Spa" src="https://maps.google.com/maps?q=Ho%20Chi%20Minh%20District%201&t=&z=14&ie=UTF8&iwloc=&output=embed" loading="lazy"></iframe>
    </div>
    <div>
        <?php if ($ok): ?>
            <div class="alert alert-success">Đã nhận lời nhắn. Concierge phản hồi trong giờ mở cửa.</div>
        <?php else: ?>
            <?php if ($error): ?><div class="alert alert-error"><?= clean($error) ?></div><?php endif; ?>
            <form method="post" class="contact-form">
                <p class="eyebrow">Write</p>
                <h2>Gửi lời nhắn</h2>
                <label>Họ và tên</label>
                <input type="text" name="full_name" required value="<?= clean($_POST['full_name'] ?? '') ?>">
                <label>Email</label>
                <input type="email" name="email" required value="<?= clean($_POST['email'] ?? '') ?>">
                <label>Điện thoại</label>
                <input type="text" name="phone" value="<?= clean($_POST['phone'] ?? '') ?>">
                <label>Chủ đề</label>
                <select name="subject">
                    <option>Đặt lịch / đổi lịch</option>
                    <option>Tư vấn liệu trình</option>
                    <option>Thành viên Lotus</option>
                    <option>Thẻ quà tặng</option>
                    <option>Khác</option>
                </select>
                <label>Nội dung</label>
                <textarea name="message" rows="5" required><?= clean($_POST['message'] ?? '') ?></textarea>
                <button type="submit" class="btn-gold" style="margin-top:20px">Gửi</button>
            </form>
        <?php endif; ?>
        <p class="muted" style="margin-top:16px">Hoặc chat với trợ lý AI ở góc phải màn hình — trả lời tức thì về giá, giờ, chuyên viên.</p>
    </div>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
