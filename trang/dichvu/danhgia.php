<?php
require_once dirname(__DIR__) . '/khoitao.php';

$slug = trim($_GET['slug'] ?? '');
$stmt = $pdo->prepare("SELECT s.*, c.name AS category_name FROM services s
    LEFT JOIN service_categories c ON c.id = s.category_id
    WHERE s.slug = ? AND s.status = 'active'");
$stmt->execute([$slug]);
$service = $stmt->fetch();

if (!$service) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy liệu trình';
    require_once BASE_PATH . '/includes/header.php';
    echo '<div class="container pad-page"><h1>Liệu trình không tồn tại</h1></div>';
    require_once BASE_PATH . '/includes/footer.php';
    exit;
}

$hasReviewed = false;
if (isCustomerLoggedIn()) {
    $chk = $pdo->prepare("SELECT COUNT(*) FROM service_reviews WHERE service_id = ? AND customer_id = ?");
    $chk->execute([$service['id'], currentCustomerId()]);
    $hasReviewed = $chk->fetchColumn() > 0;
}

// Fetch all approved reviews once, then aggregate stats & batch-load images/replies (avoids N+1 queries)
$reviewStmt = $pdo->prepare("SELECT r.*, c.full_name, c.avatar,
    EXISTS(SELECT 1 FROM appointments a WHERE a.customer_id = r.customer_id
        AND a.service_id = r.service_id AND a.status = 'completed') as is_verified,
    (SELECT COUNT(*) FROM review_likes WHERE review_id = r.id) as like_count
    FROM service_reviews r
    JOIN customers c ON c.id = r.customer_id
    WHERE r.service_id = ? AND r.status = 'approved'
    ORDER BY r.created_at DESC");
$reviewStmt->execute([$service['id']]);
$reviews = $reviewStmt->fetchAll();

$criteriaKeys = ['chat_luong_dich_vu', 'tay_nghe', 'thai_do', 've_sinh', 'khong_gian', 'gia_ca', 'hieu_qua'];
$criteriaSums = array_fill_keys($criteriaKeys, 0);
$criteriaCounts = array_fill_keys($criteriaKeys, 0);
$distribution = [];
$ratingSum = 0;

foreach ($reviews as $rev) {
    $star = (int) $rev['overall_rating'];
    $ratingSum += $star;
    $distribution[$star] = ($distribution[$star] ?? 0) + 1;
    if (!empty($rev['criteria_ratings'])) {
        $ratings = json_decode($rev['criteria_ratings'], true);
        if (is_array($ratings)) {
            foreach ($ratings as $key => $value) {
                if (isset($criteriaSums[$key]) && $value > 0) {
                    $criteriaSums[$key] += $value;
                    $criteriaCounts[$key]++;
                }
            }
        }
    }
}

$totalReviews = count($reviews);
$avgRating = $totalReviews > 0 ? round($ratingSum / $totalReviews, 1) : 0;
$criteriaAverages = [];
foreach ($criteriaKeys as $key) {
    $criteriaAverages[$key] = $criteriaCounts[$key] > 0 ? $criteriaSums[$key] / $criteriaCounts[$key] : 0;
}

$imagesByReview = [];
$repliesByReview = [];
if ($reviews) {
    $reviewIds = array_map(static fn ($r) => (int) $r['id'], $reviews);
    $placeholders = implode(',', array_fill(0, count($reviewIds), '?'));

    $imgStmt = $pdo->prepare("SELECT review_id, image_path FROM review_images WHERE review_id IN ($placeholders)");
    $imgStmt->execute($reviewIds);
    foreach ($imgStmt->fetchAll() as $imgRow) {
        $imagesByReview[(int) $imgRow['review_id']][] = $imgRow['image_path'];
    }

    $repStmt = $pdo->prepare("SELECT rr.*, COALESCE(c.full_name, a.full_name) AS full_name, c.avatar
        FROM review_replies rr
        LEFT JOIN customers c ON c.id = rr.customer_id
        LEFT JOIN admins a ON a.id = rr.admin_id
        WHERE rr.review_id IN ($placeholders) ORDER BY rr.created_at ASC");
    $repStmt->execute($reviewIds);
    foreach ($repStmt->fetchAll() as $repRow) {
        $repliesByReview[(int) $repRow['review_id']][] = $repRow;
    }
}

$pageTitle = 'Đánh giá ' . $service['name'];
require_once BASE_PATH . '/includes/header.php';
?>
<div class="container pad-page">
    <div style="margin-bottom:24px;">
        <a href="<?= pageUrl('dichvu/chitiet.php?slug=' . urlencode($slug)) ?>" style="color:var(--primary);font-weight:600;">&larr; Quay lại dịch vụ</a>
    </div>

    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:28px;">
        <div>
            <h1 style="margin-bottom:6px;">Đánh giá <?= clean($service['name']) ?></h1>
            <p class="muted" style="margin:0;"><?= clean($service['category_name'] ?: 'Dịch vụ spa') ?></p>
        </div>
        <?php if (!isCustomerLoggedIn()): ?>
            <a href="<?= SITE_URL ?>/khachhang/dangnhap.php?redirect=<?= urlencode(SITE_URL . '/trang/dichvu/viet-danhgia.php?service_id=' . $service['id']) ?>" class="btn-gold">Đăng nhập để đánh giá</a>
        <?php elseif ($hasReviewed): ?>
            <span class="btn-secondary" style="cursor:default">Bạn đã đánh giá</span>
        <?php else: ?>
            <a href="<?= SITE_URL ?>/trang/dichvu/viet-danhgia.php?service_id=<?= $service['id'] ?>" class="btn-gold">Viết đánh giá</a>
        <?php endif; ?>
    </div>

    <?php if ($totalReviews > 0): ?>
    <div class="review-summary-card">
        <div class="review-summary-grid">
            <div style="text-align:center;">
                <div class="review-score-num"><?= $avgRating ?></div>
                <div style="margin:10px 0; font-size:20px;">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span class="<?= $i <= round($avgRating) ? 'review-star-on' : 'review-star-off' ?>">★</span>
                    <?php endfor; ?>
                </div>
                <div class="muted"><?= $totalReviews ?> đánh giá</div>
            </div>

            <div>
                <?php for ($star = 5; $star >= 1; $star--):
                    $count = $distribution[$star] ?? 0;
                    $percent = $totalReviews > 0 ? round(($count / $totalReviews) * 100) : 0;
                ?>
                    <div class="review-dist-row">
                        <span style="width:46px;color:var(--muted)"><?= $star ?> sao</span>
                        <div class="review-dist-bar">
                            <div class="review-dist-fill" style="width:<?= $percent ?>%;"></div>
                        </div>
                        <span style="width:46px;text-align:right;color:var(--muted)"><?= $percent ?>%</span>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <div class="review-criteria-box">
        <h2 style="font-size:20px; margin-bottom:18px;">Đánh giá theo tiêu chí</h2>
        <div class="review-criteria-grid">
            <?php
            $criteriaDisplay = [
                ['label' => 'Chất lượng dịch vụ', 'key' => 'chat_luong_dich_vu'],
                ['label' => 'Tay nghề', 'key' => 'tay_nghe'],
                ['label' => 'Thái độ phục vụ', 'key' => 'thai_do'],
                ['label' => 'Vệ sinh', 'key' => 've_sinh'],
                ['label' => 'Không gian', 'key' => 'khong_gian'],
                ['label' => 'Giá cả', 'key' => 'gia_ca'],
                ['label' => 'Hiệu quả sau liệu trình', 'key' => 'hieu_qua']
            ];
            foreach ($criteriaDisplay as $c):
                $val = round($criteriaAverages[$c['key']], 1);
            ?>
            <div class="review-criteria-item">
                <small><?= $c['label'] ?></small>
                <strong><?= $val ?></strong> <span class="muted">/ 5.0</span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <h2 style="font-size:20px; margin-bottom:18px;">Nhận xét của khách hàng</h2>
    <?php foreach ($reviews as $review): ?>
    <div class="review-card">
        <div style="display:flex; gap:14px; align-items:flex-start;">
            <img src="<?= clean(getCustomerAvatarUrl($review)) ?>" alt="<?= clean($review['full_name']) ?>"
                class="avatar" style="width:44px; height:44px; flex-shrink:0;">
            <div style="flex:1; min-width:0;">
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                    <strong style="font-size:15px;"><?= clean($review['full_name']) ?></strong>
                    <?php if ($review['is_verified']): ?>
                        <span class="review-verified-pill">✓ Đã sử dụng dịch vụ</span>
                    <?php endif; ?>
                </div>
                <div style="margin-bottom:8px;">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span class="<?= $i <= $review['overall_rating'] ? 'review-star-on' : 'review-star-off' ?>" style="font-size:16px;">★</span>
                    <?php endfor; ?>
                </div>
                <p style="color:var(--ink); margin-bottom:10px;"><?= nl2br(clean($review['content'])) ?></p>

                <?php
                if (!empty($review['images'])):
                    $images = json_decode($review['images'], true);
                    if ($images && is_array($images)):
                ?>
                <div class="review-images-grid">
                    <?php foreach ($images as $img): ?>
                        <img src="<?= clean(SITE_URL . '/uploads/reviews/' . ltrim($img, '/')) ?>" alt="Ảnh đánh giá">
                    <?php endforeach; ?>
                </div>
                <?php
                    endif;
                else:
                    $fallbackImages = $imagesByReview[(int) $review['id']] ?? [];
                    if ($fallbackImages):
                ?>
                <div class="review-images-grid">
                    <?php foreach ($fallbackImages as $img): ?>
                        <img src="<?= clean(SITE_URL . '/uploads/reviews/' . ltrim($img, '/')) ?>" alt="Ảnh đánh giá">
                    <?php endforeach; ?>
                </div>
                <?php endif; endif; ?>

                <div style="display:flex; align-items:center; gap:12px; font-size:13px; color:var(--muted); flex-wrap:wrap;">
                    <span><?= date('d/m/Y H:i', strtotime($review['created_at'])) ?></span>
                    <button type="button" onclick="likeReview(<?= $review['id'] ?>)" class="btn-small btn-secondary">
                        Hữu ích (<span id="like-count-<?= $review['id'] ?>"><?= $review['like_count'] ?></span>)
                    </button>
                    <button type="button" onclick="toggleReply(<?= $review['id'] ?>)" class="btn-small btn-secondary">
                        Trả lời
                    </button>
                </div>

                <div id="reply-box-<?= $review['id'] ?>" class="review-reply-box" style="display:none;">
                    <textarea id="reply-content-<?= $review['id'] ?>" rows="3" placeholder="Nhập câu trả lời..."></textarea>
                    <div style="margin-top:8px; display:flex; gap:8px;">
                        <button type="button" onclick="submitReply(<?= $review['id'] ?>)" class="btn-small btn-gold">Gửi</button>
                        <button type="button" onclick="toggleReply(<?= $review['id'] ?>)" class="btn-small btn-secondary">Hủy</button>
                    </div>
                </div>

                <?php
                $replies = $repliesByReview[(int) $review['id']] ?? [];

                if ($replies):
                ?>
                <div class="review-replies-list">
                    <?php foreach ($replies as $reply): ?>
                    <div style="margin-bottom:10px;">
                        <div style="display:flex; gap:8px; align-items:flex-start;">
                            <?php if ($reply['customer_id']): ?>
                                <img src="<?= clean(getCustomerAvatarUrl($reply)) ?>" alt="" class="avatar" style="width:30px; height:30px; flex-shrink:0;">
                            <?php endif; ?>
                            <div>
                                <strong style="font-size:14px;"><?= clean($reply['full_name'] ?? 'Quản trị viên') ?><?= !empty($reply['admin_id']) ? ' <span class="badge badge-confirmed">Spa</span>' : '' ?></strong>
                                <p style="color:var(--ink); font-size:14px; margin:4px 0;"><?= nl2br(clean($reply['reply_text'] ?? $reply['content'] ?? '')) ?></p>
                                <span class="muted" style="font-size:12px;"><?= date('d/m/Y H:i', strtotime($reply['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <?php else: ?>
    <div class="empty-state">
        <p style="font-size:17px; color:var(--ink); margin-bottom:8px;">Chưa có đánh giá nào</p>
        <p style="margin-bottom:20px;">Hãy là người đầu tiên chia sẻ trải nghiệm về dịch vụ này.</p>
        <?php if (!isCustomerLoggedIn()): ?>
            <a href="<?= SITE_URL ?>/khachhang/dangnhap.php?redirect=<?= urlencode(SITE_URL . '/trang/dichvu/viet-danhgia.php?service_id=' . $service['id']) ?>" class="btn-gold">Đăng nhập để đánh giá</a>
        <?php elseif (!$hasReviewed): ?>
            <a href="<?= SITE_URL ?>/trang/dichvu/viet-danhgia.php?service_id=<?= $service['id'] ?>" class="btn-gold">Viết đánh giá ngay</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<script>
const REVIEW_CSRF = <?= json_encode(csrfToken()) ?>;

function likeReview(reviewId) {
    fetch('<?= SITE_URL ?>/api/review-actions.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'like', review_id: reviewId, csrf: REVIEW_CSRF})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            document.getElementById('like-count-' + reviewId).textContent = data.like_count;
        } else {
            alert(data.message || 'Có lỗi xảy ra');
        }
    });
}

function toggleReply(reviewId) {
    const box = document.getElementById('reply-box-' + reviewId);
    box.style.display = box.style.display === 'none' ? 'block' : 'none';
}

function submitReply(reviewId) {
    const content = document.getElementById('reply-content-' + reviewId).value.trim();
    if (!content) return alert('Vui lòng nhập nội dung trả lời');

    fetch('<?= SITE_URL ?>/api/review-actions.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'reply', review_id: reviewId, content: content, csrf: REVIEW_CSRF})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Có lỗi xảy ra');
        }
    });
}
</script>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
