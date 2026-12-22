<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Trang chủ';
$pageDesc = 'Lotus Spa — Chăm sóc da, massage thư giãn và đặt lịch trực tuyến tiện lợi tại Quận 1.';

$services = $pdo->query("SELECT s.*,
    (SELECT ROUND(AVG(r.overall_rating), 1) FROM service_reviews r WHERE r.service_id = s.id AND r.status = 'approved') AS avg_rating,
    (SELECT COUNT(*) FROM service_reviews r WHERE r.service_id = s.id AND r.status = 'approved') AS review_count
    FROM services s WHERE s.status='active' ORDER BY s.price DESC LIMIT 6")->fetchAll();
$staff = $pdo->query("SELECT * FROM staff WHERE status='active' ORDER BY id LIMIT 4")->fetchAll();
$homePackages = $pdo->query("SELECT sp.*, sv.name AS service_name, sv.duration_minutes, sv.image AS service_image
    FROM service_packages sp JOIN services sv ON sv.id = sp.service_id
    WHERE sp.status='active' ORDER BY sp.price ASC LIMIT 3")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="hero" style="background-image:url('<?= spaImg('hero', 1600) ?>')">
    <div class="hero-veil"></div>
    <div class="container hero-inner">
        <p class="eyebrow">Lotus Spa · Quận 1, TP. HCM</p>
        <h1>Chăm sóc làn da và thư giãn cơ thể mỗi ngày.</h1>
        <p>Đặt lịch nhanh theo chuyên viên và khung giờ trống thực tế. Quy trình rõ ràng, giá niêm yết minh bạch, hỗ trợ đổi hoặc hủy lịch trước 4 giờ.</p>
        <div class="hero-actions">
            <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold btn-lg">Đặt lịch ngay</a>
            <a href="<?= pageUrl('dichvu/') ?>" class="btn-ghost btn-lg">Xem bảng dịch vụ</a>
        </div>
        <div class="hero-meta">
            <span>Mở cửa: 08:00 — 21:00</span>
            <span>Hotline: 1900 1234</span>
            <span>Đặt lịch trực tuyến 24/7</span>
        </div>
    </div>
</section>

<section class="stats">
    <div class="container stats-row">
        <div class="stat"><b>12+</b><span>Liệu trình chăm sóc</span></div>
        <div class="stat"><b>5</b><span>Chuyên viên kinh nghiệm</span></div>
        <div class="stat"><b>4 bước</b><span>Đặt lịch nhanh gọn</span></div>
        <div class="stat"><b>08:00–21:00</b><span>Phục vụ tất cả các ngày</span></div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Dịch vụ nổi bật</p>
            <h2>Liệu trình được khách hàng lựa chọn nhiều</h2>
            <p>Xem chi tiết thời lượng, mô tả và đặt khung giờ trống phù hợp với lịch trình của bạn.</p>
        </div>
        <div class="service-grid">
            <?php foreach ($services as $s): ?>
            <article class="service-card">
                <a href="<?= pageUrl('dichvu/chitiet.php?slug=' . urlencode($s['slug'])) ?>">
                    <img src="<?= clean($s['image'] ?: spaImg('facial', 900)) ?>" alt="<?= clean($s['name']) ?>" loading="lazy">
                </a>
                <div class="card-body">
                    <span class="tag"><?= (int)$s['duration_minutes'] ?> phút</span>
                    <h3><a href="<?= pageUrl('dichvu/chitiet.php?slug=' . urlencode($s['slug'])) ?>"><?= clean($s['name']) ?></a></h3>
                    <?php if ((int) $s['review_count'] > 0): ?>
                        <div style="font-size:13px;margin-bottom:6px"><span class="review-star-on">★</span> <strong><?= $s['avg_rating'] ?></strong> <span class="muted">(<?= (int) $s['review_count'] ?> đánh giá)</span></div>
                    <?php endif; ?>
                    <p><?= clean($s['description']) ?></p>
                    <p class="price"><?= formatMoney($s['price']) ?></p>
                    <div class="card-actions">
                        <a href="<?= pageUrl('dichvu/chitiet.php?slug=' . urlencode($s['slug'])) ?>" class="btn-secondary">Xem chi tiết</a>
                        <a href="<?= pageUrl('dat-lich.php?service_id=' . (int)$s['id']) ?>" class="btn-gold">Đặt lịch</a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <p class="text-center" style="margin-top:32px"><a href="<?= pageUrl('dichvu/') ?>" class="btn-secondary">Xem tất cả dịch vụ</a></p>
    </div>
</section>

<section class="section" style="background:var(--surface-soft)">
    <div class="container split">
        <div class="split-img">
            <img src="<?= spaImg('about', 1000) ?>" alt="Không gian chăm sóc tại Lotus Spa" loading="lazy">
        </div>
        <div class="split-copy">
            <p class="eyebrow">Về Lotus Spa</p>
            <h2>Dịch vụ tận tâm, rõ ràng và dễ đặt lịch.</h2>
            <p class="lead">Chúng tôi tập trung vào chất lượng trị liệu thực tế, không gian sạch sẽ, riêng tư và quy trình phục vụ thân thiện.</p>
            <p>Mỗi khách hàng đều được lưu lịch sử dịch vụ để chuyên viên nắm rõ tình trạng da và sở thích lực tay trong những lần ghé tiếp theo.</p>
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
                <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold">Đặt lịch ngay</a>
                <a href="<?= pageUrl('gioithieu.php') ?>" class="btn-secondary">Tìm hiểu thêm</a>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Gói liệu trình</p>
            <h2>Combo tiết kiệm theo nhu cầu</h2>
        </div>
        <div class="pack-grid">
            <?php foreach ($homePackages as $idx => $p): ?>
            <article class="pack-card <?= $idx === 1 ? 'featured' : '' ?>">
                <img src="<?= clean($p['service_image'] ?: spaImg('ritual', 900)) ?>" alt="<?= clean($p['name']) ?>" loading="lazy">
                <div class="card-body">
                    <span class="tag"><?= (int) $p['total_sessions'] ?> buổi · <?= (int) $p['duration_minutes'] ?> phút/buổi</span>
                    <h3><?= clean($p['name']) ?></h3>
                    <p><?= clean($p['description']) ?></p>
                    <ul>
                        <li>Áp dụng: <?= clean($p['service_name']) ?></li>
                        <li>Hạn dùng: <?= (int) $p['duration_days'] ?> ngày</li>
                    </ul>
                    <p class="price"><?= formatMoney($p['price']) ?></p>
                    <div class="card-actions">
                        <a href="<?= pageUrl('dichvu/goi.php') ?>" class="btn-secondary">Xem chi tiết</a>
                        <a href="<?= pageUrl('dichvu/goi.php') ?>" class="btn-gold">Đăng ký gói</a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" style="background:var(--surface-soft)">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Đội ngũ chuyên viên</p>
            <h2>Chuyên viên phụ trách trực tiếp</h2>
            <p>Bạn có thể chọn chuyên viên quen thuộc hoặc để hệ thống tự đề xuất người đang rảnh.</p>
        </div>
        <div class="team-grid">
            <?php foreach ($staff as $st): ?>
            <article class="team-card">
                <img src="<?= clean($st['avatar'] ?: spaImg('gold', 800)) ?>" alt="<?= clean($st['full_name']) ?>" loading="lazy">
                <div class="card-body">
                    <h3><?= clean($st['full_name']) ?></h3>
                    <p class="role">Chuyên viên trị liệu</p>
                    <p><?= clean($st['bio']) ?></p>
                    <div class="card-actions">
                        <a href="<?= pageUrl('dat-lich.php?staff_id=' . (int)$st['id']) ?>" class="btn-secondary">Đặt lịch cùng chuyên viên</a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <p class="text-center" style="margin-top:28px"><a href="<?= pageUrl('khampha/doingu.php') ?>" class="btn-secondary">Xem toàn bộ đội ngũ</a></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Đánh giá từ khách hàng</p>
            <h2>Trải nghiệm thực tế tại spa</h2>
        </div>
        <div class="quote-grid">
            <?php foreach (SPA_TESTIMONIALS as $t): ?>
            <blockquote class="quote">
                <p>“<?= clean($t['text']) ?>”</p>
                <footer><?= clean($t['name']) ?> · <?= clean($t['role']) ?></footer>
            </blockquote>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="cta-band">
    <div class="container">
        <p class="eyebrow">Đặt lịch trực tuyến</p>
        <h2>Sẵn sàng giữ khung giờ phù hợp với bạn?</h2>
        <p>Chọn dịch vụ, chuyên viên và khung giờ trống ngay trên website. Thanh toán tại spa hoặc qua VNPay.</p>
        <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold btn-lg">Đặt lịch ngay</a>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>


