<?php
require_once __DIR__ . '/khoitao.php';
$pageTitle = 'Câu chuyện Maison';
$pageDesc = 'Lotus Spa khởi nguồn 2016 trên Đường Hoa Sen — biệt thự trị liệu, không phải chuỗi.';
require_once BASE_PATH . '/includes/header.php';
renderPageHero('Câu chuyện Maison', 'Một căn biệt thự. Không franchise. Sen, đá, vàng — và khoảng im được giữ rất chặt.', 'lotus');
?>
<section class="section">
    <div class="container split">
        <div class="split-copy">
            <p class="eyebrow">2016 — 2026</p>
            <h2>Không mở thêm chi nhánh<br>để giữ đúng một nhịp.</h2>
            <p class="lead">Lotus bắt đầu bằng hai giường và một vườn sen sau nhà. Khách đầu tiên là hàng xóm. Mười năm sau, chúng tôi vẫn chỉ có một địa chỉ — Quận 1, Đường Hoa Sen.</p>
            <p>Maison không bán “combo tháng”. Chúng tôi soạn liệu trình theo làn da, lực tay, và ngày trong tuần bạn thực sự cần được nâng đỡ. Concierge nhớ dị ứng. Chuyên viên không đổi mỗi lần bạn đến.</p>
        </div>
        <div class="split-img">
            <img src="<?= spaImg('about2', 1200) ?>" alt="Nến và đá muối tại Lotus">
        </div>
    </div>
</section>

<section class="section" style="background:var(--ivory)">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Timeline</p>
            <h2>Những cột mốc im lặng</h2>
        </div>
        <div class="timeline">
            <?php foreach (SPA_TIMELINE as $t): ?>
            <div class="tl-item">
                <div class="year"><?= clean($t['year']) ?></div>
                <div>
                    <h3><?= clean($t['title']) ?></h3>
                    <p><?= clean($t['text']) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container split">
        <div class="split-img">
            <img src="<?= spaImg('tea', 1200) ?>" alt="Trà sen chào đón">
        </div>
        <div class="split-copy">
            <p class="eyebrow">Nghi thức</p>
            <h2>Trà sen, rồi mới đến giường.</h2>
            <p>Mỗi lần đặt lịch, bạn được giữ phòng 15 phút trước giờ trị liệu: thay đồ lanh, uống trà, không điện thoại. Chúng tôi không bật TV, không hỏi “chị làm nghề gì” khi bạn đang nhắm mắt.</p>
            <p>Vật liệu: khăn Ý, đá Himalaya, vàng 24K dược mỹ phẩm, tảo Nha Trang, sen Huế. Nếu một mùi hương làm bạn khó chịu — nói một lần, hồ sơ sẽ nhớ.</p>
            <a href="<?= pageUrl('khampha/khonggian.php') ?>" class="btn-secondary">Xem không gian</a>
        </div>
    </div>
</section>

<section class="cta-band">
    <p class="eyebrow">Visit</p>
    <h2>Ghé Maison lần đầu</h2>
    <p>Nên đặt Ritual Signature — 90 phút để hiểu nhịp của Lotus trước khi chọn Gold hay Couple.</p>
    <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold btn-lg">Đặt Ritual Signature</a>
</section>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
