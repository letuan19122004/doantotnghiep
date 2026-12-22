<?php
require_once dirname(__DIR__) . '/khoitao.php';
$pageTitle = 'Dịch vụ';
$pageDesc = 'Bảng dịch vụ Lotus Spa: tìm kiếm, lọc theo danh mục, giá, thời lượng và xem đánh giá.';

$search = trim((string) ($_GET['q'] ?? ''));
$categorySlug = trim((string) ($_GET['category'] ?? ''));
$priceRange = $_GET['price'] ?? '';
$sort = $_GET['sort'] ?? 'default';

$categories = $pdo->query("SELECT * FROM service_categories ORDER BY id")->fetchAll();

$where = " WHERE s.status = 'active'";
$params = [];
if ($search !== '') {
    $where .= " AND (s.name LIKE ? OR s.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($categorySlug !== '') {
    $where .= " AND c.slug = ?";
    $params[] = $categorySlug;
}
if ($priceRange === 'under500') {
    $where .= " AND s.price < 500000";
} elseif ($priceRange === '500to1000') {
    $where .= " AND s.price BETWEEN 500000 AND 1000000";
} elseif ($priceRange === 'over1000') {
    $where .= " AND s.price > 1000000";
} else {
    $priceRange = '';
}

$orderBy = match ($sort) {
    'price_asc'  => 's.price ASC, s.id ASC',
    'price_desc' => 's.price DESC, s.id ASC',
    'rating'     => 'COALESCE(avg_rating, 0) DESC, review_count DESC, s.id ASC',
    default      => 's.category_id ASC, s.price ASC',
};

$stmt = $pdo->prepare("SELECT s.*, c.name AS category_name, c.slug AS category_slug,
        (SELECT ROUND(AVG(r.overall_rating), 1) FROM service_reviews r WHERE r.service_id = s.id AND r.status = 'approved') AS avg_rating,
        (SELECT COUNT(*) FROM service_reviews r WHERE r.service_id = s.id AND r.status = 'approved') AS review_count
    FROM services s
    LEFT JOIN service_categories c ON c.id = s.category_id
    $where
    ORDER BY $orderBy");
$stmt->execute($params);
$services = $stmt->fetchAll();

$isFiltered = $search !== '' || $categorySlug !== '' || $priceRange !== '' || $sort !== 'default';
$byCategory = [];
if (!$isFiltered) {
    foreach ($services as $s) {
        $byCategory[$s['category_id']][] = $s;
    }
}

require_once BASE_PATH . '/includes/header.php';
renderPageHero('Bảng dịch vụ', 'Tìm kiếm nhanh, xem đánh giá thực tế và giữ khung giờ trực tuyến.', 'facial');
?>
<div class="container pad-page">
    <form method="get" class="card" style="margin-bottom:24px;padding:18px">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,160px),1fr));gap:12px;align-items:end">
            <div>
                <label style="margin-top:0">Tìm dịch vụ</label>
                <input type="text" name="q" placeholder="Tên hoặc công dụng..." value="<?= clean($search) ?>">
            </div>
            <div>
                <label style="margin-top:0">Danh mục</label>
                <select name="category">
                    <option value="">Tất cả danh mục</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= clean($cat['slug']) ?>" <?= $categorySlug === $cat['slug'] ? 'selected' : '' ?>><?= clean($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="margin-top:0">Mức giá</label>
                <select name="price">
                    <option value="">Mọi mức giá</option>
                    <option value="under500" <?= $priceRange === 'under500' ? 'selected' : '' ?>>Dưới 500.000đ</option>
                    <option value="500to1000" <?= $priceRange === '500to1000' ? 'selected' : '' ?>>500.000đ – 1.000.000đ</option>
                    <option value="over1000" <?= $priceRange === 'over1000' ? 'selected' : '' ?>>Trên 1.000.000đ</option>
                </select>
            </div>
            <div>
                <label style="margin-top:0">Sắp xếp</label>
                <select name="sort">
                    <option value="default" <?= $sort === 'default' ? 'selected' : '' ?>>Theo danh mục</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
                    <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Đánh giá cao nhất</option>
                </select>
            </div>
            <div style="display:flex;gap:8px">
                <button type="submit" class="btn-gold" style="flex:1">Lọc</button>
                <?php if ($isFiltered): ?>
                    <a href="<?= pageUrl('dichvu/') ?>" class="btn-secondary">Đặt lại</a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <?php if (!$services): ?>
        <div class="empty-state">
            <p>Không tìm thấy dịch vụ nào phù hợp với bộ lọc hiện tại.</p>
            <a href="<?= pageUrl('dichvu/') ?>" class="btn-secondary">Xem toàn bộ dịch vụ</a>
        </div>
    <?php elseif ($isFiltered): ?>
        <p class="muted" style="margin-bottom:16px">Tìm thấy <strong><?= count($services) ?></strong> dịch vụ phù hợp.</p>
        <div class="service-grid">
            <?php foreach ($services as $s): ?>
            <article class="service-card">
                <a href="<?= pageUrl('dichvu/chitiet.php?slug=' . urlencode($s['slug'])) ?>">
                    <img src="<?= clean($s['image'] ?: spaImg('facial', 900)) ?>" alt="<?= clean($s['name']) ?>" loading="lazy">
                </a>
                <div class="card-body">
                    <span class="tag"><?= (int)$s['duration_minutes'] ?> phút<?= $s['category_name'] ? ' · ' . clean($s['category_name']) : '' ?></span>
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
    <?php else: ?>
        <div class="filter-bar">
            <a class="is-on" href="#menu">Tất cả</a>
            <?php foreach ($categories as $cat): ?>
                <?php if (empty($byCategory[$cat['id']])) continue; ?>
                <a href="#<?= clean($cat['slug']) ?>"><?= clean($cat['name']) ?></a>
            <?php endforeach; ?>
        </div>

        <div id="menu">
        <?php foreach ($categories as $cat): ?>
            <?php if (empty($byCategory[$cat['id']])) continue; ?>
            <h2 class="category-title" id="<?= clean($cat['slug']) ?>"><?= clean($cat['name']) ?></h2>
            <div class="service-grid">
                <?php foreach ($byCategory[$cat['id']] as $s): ?>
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
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require_once BASE_PATH . '/includes/footer.php'; ?>
