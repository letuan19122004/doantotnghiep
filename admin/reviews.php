<?php
require_once __DIR__ . '/../config/config.php';
requireAdminLogin();
$pageTitle = 'Đánh giá & Phản hồi';

$feedback = $_SESSION['reviews_feedback'] ?? null;
unset($_SESSION['reviews_feedback']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
    }

    $action = $_POST['action'] ?? '';
    $reviewId = (int) ($_POST['review_id'] ?? 0);

    if ($action === 'set_status') {
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['approved', 'pending', 'rejected'], true) && $reviewId) {
            $pdo->prepare("UPDATE service_reviews SET status = ? WHERE id = ?")->execute([$status, $reviewId]);
            $_SESSION['reviews_feedback'] = ['Đã cập nhật trạng thái đánh giá #' . $reviewId . '.', true];
        }
        redirect(SITE_URL . '/admin/reviews.php');
    }

    if ($action === 'reply') {
        $replyText = trim((string) ($_POST['reply_text'] ?? ''));
        if ($replyText === '' || mb_strlen($replyText) > 2000) {
            $_SESSION['reviews_feedback'] = ['Nội dung phản hồi phải từ 1 đến 2000 ký tự.', false];
        } else {
            $chk = $pdo->prepare("SELECT id FROM service_reviews WHERE id = ?");
            $chk->execute([$reviewId]);
            if ($chk->fetchColumn()) {
                $pdo->prepare("INSERT INTO review_replies (review_id, admin_id, reply_text, created_at) VALUES (?, ?, ?, NOW())")
                    ->execute([$reviewId, (int) $_SESSION['admin_id'], $replyText]);
                $_SESSION['reviews_feedback'] = ['Đã gửi phản hồi của Spa tới đánh giá #' . $reviewId . '.', true];
            }
        }
        redirect(SITE_URL . '/admin/reviews.php');
    }
}

$filterStatus = $_GET['status'] ?? '';
if (!in_array($filterStatus, ['approved', 'pending', 'rejected'], true)) $filterStatus = '';
$filterService = max(0, (int) ($_GET['service_id'] ?? 0));
$filterRating = max(0, min(5, (int) ($_GET['rating'] ?? 0)));
$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = ' WHERE 1=1';
$params = [];
if ($filterStatus !== '') {
    $where .= ' AND r.status = ?';
    $params[] = $filterStatus;
}
if ($filterService > 0) {
    $where .= ' AND r.service_id = ?';
    $params[] = $filterService;
}
if ($filterRating > 0) {
    $where .= ' AND r.overall_rating = ?';
    $params[] = $filterRating;
}
if ($search !== '') {
    $where .= ' AND (c.full_name LIKE ? OR r.content LIKE ? OR s.name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM service_reviews r
    JOIN customers c ON c.id = r.customer_id
    JOIN services s ON s.id = r.service_id $where");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT r.*, c.full_name AS customer_name, c.email, s.name AS service_name, s.slug AS service_slug
    FROM service_reviews r
    JOIN customers c ON c.id = r.customer_id
    JOIN services s ON s.id = r.service_id
    $where
    ORDER BY r.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$reviews = $stmt->fetchAll();

$servicesList = $pdo->query("SELECT id, name FROM services ORDER BY name")->fetchAll();
$repliesMap = [];
if ($reviews) {
    $ids = array_map(static fn ($r) => (int) $r['id'], $reviews);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $repStmt = $pdo->prepare("SELECT rr.*, COALESCE(c.full_name, a.full_name) AS author_name
        FROM review_replies rr
        LEFT JOIN customers c ON c.id = rr.customer_id
        LEFT JOIN admins a ON a.id = rr.admin_id
        WHERE rr.review_id IN ($placeholders)
        ORDER BY rr.created_at ASC");
    $repStmt->execute($ids);
    foreach ($repStmt->fetchAll() as $rep) {
        $repliesMap[$rep['review_id']][] = $rep;
    }
}

require_once __DIR__ . '/includes/admin_layout_top.php';
?>
<h1>Quản lý đánh giá &amp; phản hồi</h1>

<?php if ($feedback): ?>
    <div class="alert <?= $feedback[1] ? 'alert-success' : 'alert-error' ?>"><?= clean($feedback[0]) ?></div>
<?php endif; ?>

<form method="get" class="filter-bar">
    <div><label>Tìm kiếm</label><input type="text" name="q" placeholder="Khách hàng, nội dung..." value="<?= clean($search) ?>"></div>
    <div>
        <label>Dịch vụ</label>
        <select name="service_id">
            <option value="0">Tất cả</option>
            <?php foreach ($servicesList as $sv): ?>
                <option value="<?= (int) $sv['id'] ?>" <?= $filterService === (int) $sv['id'] ? 'selected' : '' ?>><?= clean($sv['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label>Số sao</label>
        <select name="rating">
            <option value="0">Tất cả</option>
            <?php for ($s = 5; $s >= 1; $s--): ?>
                <option value="<?= $s ?>" <?= $filterRating === $s ? 'selected' : '' ?>><?= $s ?> sao</option>
            <?php endfor; ?>
        </select>
    </div>
    <div>
        <label>Trạng thái</label>
        <select name="status">
            <option value="">Tất cả</option>
            <option value="approved" <?= $filterStatus === 'approved' ? 'selected' : '' ?>>Hiển thị</option>
            <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
            <option value="rejected" <?= $filterStatus === 'rejected' ? 'selected' : '' ?>>Đã ẩn</option>
        </select>
    </div>
    <div><button type="submit" class="btn-primary">Lọc</button></div>
    <?php if ($search !== '' || $filterService || $filterRating || $filterStatus !== ''): ?>
        <div><a href="<?= SITE_URL ?>/admin/reviews.php" class="btn-secondary">Xóa lọc</a></div>
    <?php endif; ?>
</form>

<?php if (!$reviews): ?>
    <div class="card"><p class="muted">Không có đánh giá nào phù hợp.</p></div>
<?php else: ?>
    <?php foreach ($reviews as $r):
        $badgeClass = $r['status'] === 'approved' ? 'confirmed' : ($r['status'] === 'rejected' ? 'cancelled' : 'pending');
        $statusText = $r['status'] === 'approved' ? 'Hiển thị' : ($r['status'] === 'rejected' ? 'Đã ẩn' : 'Chờ duyệt');
    ?>
    <article class="card" style="margin-bottom:16px">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:10px">
            <div>
                <strong><?= clean($r['customer_name']) ?></strong>
                <span class="muted">· <?= clean($r['email']) ?> · <?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></span><br>
                <span>Dịch vụ: <a href="<?= pageUrl('dichvu/danhgia.php?slug=' . urlencode($r['service_slug'])) ?>" target="_blank" rel="noopener"><strong><?= clean($r['service_name']) ?></strong> ↗</a></span>
                <span style="color:#f59e0b;margin-left:8px"><?= str_repeat('★', (int) $r['overall_rating']) . str_repeat('☆', 5 - (int) $r['overall_rating']) ?></span>
                <?php if ($r['is_verified']): ?><span class="badge badge-confirmed">Đã trải nghiệm</span><?php endif; ?>
            </div>
            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
                <span class="badge badge-<?= $badgeClass ?>"><?= $statusText ?></span>
                <form method="post" style="display:inline">
                    <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                    <input type="hidden" name="review_id" value="<?= (int) $r['id'] ?>">
                    <input type="hidden" name="action" value="set_status">
                    <?php if ($r['status'] !== 'approved'): ?>
                        <button type="submit" name="status" value="approved" class="btn-small btn-primary">Duyệt hiện</button>
                    <?php endif; ?>
                    <?php if ($r['status'] !== 'rejected'): ?>
                        <button type="submit" name="status" value="rejected" class="btn-small btn-danger">Ẩn</button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        <p style="margin:8px 0 12px"><?= nl2br(clean($r['content'])) ?></p>

        <?php if (!empty($repliesMap[$r['id']])): ?>
            <div style="border-left:3px solid var(--line-strong);padding-left:14px;margin:12px 0">
                <?php foreach ($repliesMap[$r['id']] as $rep): ?>
                    <p style="margin:6px 0;font-size:14px">
                        <strong><?= clean($rep['author_name'] ?? 'Quản trị viên') ?></strong>
                        <?= !empty($rep['admin_id']) ? '<span class="badge badge-confirmed">Spa</span>' : '' ?>:
                        <?= nl2br(clean($rep['reply_text'])) ?>
                        <small class="muted"> · <?= date('d/m/Y H:i', strtotime($rep['created_at'])) ?></small>
                    </p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" style="display:flex;gap:8px;align-items:end;margin-top:12px">
            <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
            <input type="hidden" name="review_id" value="<?= (int) $r['id'] ?>">
            <input type="hidden" name="action" value="reply">
            <div style="flex:1">
                <input type="text" name="reply_text" required maxlength="2000" placeholder="Trả lời khách hàng với tư cách Lotus Spa...">
            </div>
            <button type="submit" class="btn-small btn-secondary">Gửi phản hồi</button>
        </form>
    </article>
    <?php endforeach; ?>
    <?= renderPagination($page, $totalPages, ['q' => $search, 'service_id' => $filterService, 'rating' => $filterRating, 'status' => $filterStatus]) ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
