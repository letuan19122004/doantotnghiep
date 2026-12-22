<?php
require_once dirname(__DIR__) . '/khoitao.php';

$slug = trim($_GET['slug'] ?? '');
$stmt = $pdo->prepare("SELECT s.*, c.name AS category_name, c.slug AS category_slug
    FROM services s LEFT JOIN service_categories c ON c.id = s.category_id
    WHERE s.slug = ? AND s.status = 'active'");
$stmt->execute([$slug]);
$service = $stmt->fetch();

if (!$service) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy liệu trình';
    require_once BASE_PATH . '/includes/header.php';
    echo '<div class="container pad-page"><h1>Liệu trình không tồn tại</h1><p><a href="' . pageUrl('dichvu/') . '">Quay lại menu</a></p></div>';
    require_once BASE_PATH . '/includes/footer.php';
    exit;
}

$stmt = $pdo->prepare("SELECT st.* FROM staff st
    JOIN staff_services ss ON ss.staff_id = st.id
    WHERE ss.service_id = ? AND st.status = 'active'");
$stmt->execute([$service['id']]);
$staffList = $stmt->fetchAll();

$related = $pdo->prepare("SELECT * FROM services WHERE status='active' AND category_id = ? AND id != ? LIMIT 3");
$related->execute([$service['category_id'], $service['id']]);
$relatedServices = $related->fetchAll();

// Get review statistics
$reviewStats = $pdo->prepare("SELECT AVG(overall_rating) as avg_rating, COUNT(*) as total_reviews
    FROM service_reviews WHERE service_id = ? AND status = 'approved'");
$reviewStats->execute([$service['id']]);
$stats = $reviewStats->fetch();
$avgRating = $stats['avg_rating'] !== null ? round((float)$stats['avg_rating'], 1) : 0;
$totalReviews = (int)$stats['total_reviews'];

$pageTitle = $service['name'];
$pageDesc = $service['description'];
require_once BASE_PATH . '/includes/header.php';
renderPageHero($service['name'], ($service['category_name'] ?: 'Liệu trình') . ' · ' . $service['duration_minutes'] . ' phút', 'hero_inner');
?>
<div class="container pad-page">
    <div class="split">
        <div class="split-img">
            <img src="<?= clean($service['image'] ?: spaImg('facial', 1200)) ?>" alt="<?= clean($service['name']) ?>">
            <span class="frame"></span>
        </div>
        <div class="split-copy">
            <p class="eyebrow"><?= clean($service['category_name'] ?? 'Liệu trình') ?></p>
            <h2><?= clean($service['name']) ?></h2>
            <p class="lead"><?= clean($service['description']) ?></p>
            <p class="price"><?= formatMoney($service['price']) ?> <small>/ <?= (int)$service['duration_minutes'] ?> phút</small></p>
            <p>Giữ phòng riêng, khăn lanh, trà sen. Có thể ghi chú dị ứng hoặc lực tay khi đặt lịch. Huỷ miễn phí trước 4 giờ.</p>
            <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
                <a href="<?= pageUrl('dat-lich.php?service_id=' . (int)$service['id']) ?>" class="btn-gold">Đặt liệu trình này</a>
                <a href="<?= pageUrl('dichvu/danhgia.php?slug=' . urlencode($service['slug'])) ?>" class="btn-outline" style="display:inline-flex; align-items:center; gap:6px;">
                    <?php if ($totalReviews > 0): ?>
                        <span style="color:#f5a623;">★</span> <?= $avgRating ?> (<?= $totalReviews ?> đánh giá)
                    <?php else: ?>
                        ☆ Xem đánh giá
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </div>

    <?php if ($staffList): ?>
    <h2 class="category-title">Chuyên viên thực hiện</h2>
    <div class="team-grid">
        <?php foreach ($staffList as $st): ?>
        <article class="team-card">
            <img src="<?= clean($st['avatar'] ?: spaImg('gold', 800)) ?>" alt="<?= clean($st['full_name']) ?>">
            <div class="card-body">
                <h3><?= clean($st['full_name']) ?></h3>
                <p><?= clean($st['bio']) ?></p>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($relatedServices): ?>
    <h2 class="category-title">Cùng nhóm liệu trình</h2>
    <div class="service-grid">
        <?php foreach ($relatedServices as $s): ?>
        <article class="service-card">
            <a href="<?= pageUrl('dichvu/chitiet.php?slug=' . urlencode($s['slug'])) ?>">
                <img src="<?= clean($s['image'] ?: spaImg('facial', 900)) ?>" alt="<?= clean($s['name']) ?>">
            </a>
            <div class="card-body">
                <h3><a href="<?= pageUrl('dichvu/chitiet.php?slug=' . urlencode($s['slug'])) ?>"><?= clean($s['name']) ?></a></h3>
                <p class="price"><?= formatMoney($s['price']) ?></p>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
