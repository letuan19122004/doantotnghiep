<?php
require_once dirname(__DIR__) . '/khoitao.php';
$pageTitle = 'Đội ngũ';
$pageDesc = 'Chuyên viên cố định của Lotus Spa — da, massage, hot stone, aroma.';
$staff = $pdo->query("SELECT * FROM staff WHERE status='active' ORDER BY id")->fetchAll();
require_once BASE_PATH . '/includes/header.php';
renderPageHero('Đội ngũ', 'Năm người. Không freelancer. Hồ sơ da và lực tay được ghi sau mỗi buổi.', 'gold');
?>
<div class="container pad-page">
    <div class="section-head">
        <p class="eyebrow">Artisans</p>
        <h2>Đôi tay bạn sẽ nhớ tên</h2>
        <p>Khi đặt lịch, hãy chọn đúng người. Lotus không xoay ca ngẫu nhiên.</p>
    </div>
    <div class="team-grid">
        <?php foreach ($staff as $st): ?>
        <article class="team-card">
            <img src="<?= clean($st['avatar'] ?: spaImg('gold', 800)) ?>" alt="<?= clean($st['full_name']) ?>">
            <div class="card-body">
                <h3><?= clean($st['full_name']) ?></h3>
                <p class="role">Chuyên viên</p>
                <p><?= clean($st['bio']) ?></p>
                <a href="<?= pageUrl('dat-lich.php?staff_id=' . (int)$st['id']) ?>" class="btn-secondary">Đặt với <?= clean(explode(' ', $st['full_name'])[0]) ?></a>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
