<?php
require_once dirname(__DIR__) . '/khoitao.php';
requireCustomerLogin();

$serviceId = (int)($_GET['service_id'] ?? 0);
if (!$serviceId) {
    header('Location: ' . SITE_URL . '/trang/dichvu/');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM services WHERE id = ? AND status = 'active'");
$stmt->execute([$serviceId]);
$service = $stmt->fetch();

if (!$service) {
    header('Location: ' . SITE_URL . '/trang/dichvu/');
    exit;
}

$customerId = currentCustomerId();
$checkStmt = $pdo->prepare("SELECT COUNT(*) FROM service_reviews WHERE service_id = ? AND customer_id = ?");
$checkStmt->execute([$serviceId, $customerId]);
$hasReviewed = $checkStmt->fetchColumn() > 0;

$verifiedStmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE service_id = ? AND customer_id = ? AND status = 'completed'");
$verifiedStmt->execute([$serviceId, $customerId]);
$hasCompleted = $verifiedStmt->fetchColumn() > 0;

$appointmentId = (int) ($_GET['appointment_id'] ?? 0);
if ($appointmentId) {
    $stmt = $pdo->prepare("SELECT 1 FROM appointments
        WHERE id = ? AND service_id = ? AND customer_id = ? AND status = 'completed'");
    $stmt->execute([$appointmentId, $serviceId, $customerId]);
    if (!$stmt->fetchColumn()) {
        redirect(SITE_URL . '/khachhang/lichhen.php');
    }
    $hasCompleted = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$hasReviewed) {
    $overallRating = (int)($_POST['overall_rating'] ?? 0);
    $reviewText = trim($_POST['review_text'] ?? '');

    $qualityRating = (int)($_POST['criteria_chat_luong'] ?? 0);
    $skillRating = (int)($_POST['criteria_tay_nghe'] ?? 0);
    $attitudeRating = (int)($_POST['criteria_thai_do'] ?? 0);
    $hygieneRating = (int)($_POST['criteria_ve_sinh'] ?? 0);
    $spaceRating = (int)($_POST['criteria_khong_gian'] ?? 0);
    $priceRating = (int)($_POST['criteria_gia_ca'] ?? 0);
    $effectivenessRating = (int)($_POST['criteria_hieu_qua'] ?? 0);

    $errors = [];
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
    }
    if ($overallRating < 1 || $overallRating > 5) $errors[] = 'Vui lòng chọn số sao tổng thể';
    if (empty($reviewText)) $errors[] = 'Vui lòng nhập nội dung đánh giá';

    $criteriaRatings = [$qualityRating, $skillRating, $attitudeRating, $hygieneRating, $spaceRating, $priceRating, $effectivenessRating];
    foreach ($criteriaRatings as $val) {
        if ($val < 1 || $val > 5) {
            $errors[] = 'Vui lòng chấm điểm đầy đủ các tiêu chí';
            break;
        }
    }

    $validatedImages = [];
    if (!empty($_FILES['images']['name'][0])) {
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $fileCount = 0;
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        foreach ($_FILES['images']['name'] as $key => $name) {
            $errCode = $_FILES['images']['error'][$key] ?? UPLOAD_ERR_NO_FILE;
            if ($errCode === UPLOAD_ERR_NO_FILE) continue;
            $fileCount++;
            if ($fileCount > 5) {
                $errors[] = 'Chỉ được tải lên tối đa 5 ảnh.';
                break;
            }
            if ($errCode !== UPLOAD_ERR_OK) {
                $errors[] = 'Có ảnh tải lên thất bại. Vui lòng thử lại.';
                break;
            }
            $tmpName = $_FILES['images']['tmp_name'][$key];
            $size = (int) $_FILES['images']['size'][$key];
            $mime = $finfo ? finfo_file($finfo, $tmpName) : '';
            if (!isset($allowedMimes[$mime]) || !@getimagesize($tmpName)) {
                $errors[] = 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WEBP.';
                break;
            }
            if ($size > 5 * 1024 * 1024) {
                $errors[] = 'Mỗi ảnh không được vượt quá 5MB.';
                break;
            }
            $validatedImages[] = ['tmp_name' => $tmpName, 'ext' => $allowedMimes[$mime], 'key' => $key];
        }
        if ($finfo) finfo_close($finfo);
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            // Tuần tự hóa các lượt gửi của cùng khách, kể cả khi bảng cũ chưa có khóa duy nhất.
            $lock = $pdo->prepare("SELECT id FROM customers WHERE id = ? FOR UPDATE");
            $lock->execute([$customerId]);
            $lock->fetchColumn();
            $checkStmt->execute([$serviceId, $customerId]);
            if ($checkStmt->fetchColumn() > 0) {
                $pdo->rollBack();
                redirect(SITE_URL . '/trang/dichvu/danhgia.php?slug=' . urlencode($service['slug']));
            }

            $criteriaJson = json_encode([
                'chat_luong_dich_vu' => $qualityRating,
                'tay_nghe' => $skillRating,
                'thai_do' => $attitudeRating,
                've_sinh' => $hygieneRating,
                'khong_gian' => $spaceRating,
                'gia_ca' => $priceRating,
                'hieu_qua' => $effectivenessRating
            ]);

            $insertStmt = $pdo->prepare("INSERT INTO service_reviews
                (service_id, customer_id, appointment_id, overall_rating, criteria_ratings, content, is_verified, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'approved', NOW())");
            $insertStmt->execute([
                $serviceId, $customerId, $appointmentId ?: null, $overallRating,
                $criteriaJson, $reviewText,
                $hasCompleted ? 1 : 0
            ]);

            $reviewId = $pdo->lastInsertId();

            if ($validatedImages) {
                $uploadDir = BASE_PATH . '/uploads/reviews/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                foreach ($validatedImages as $img) {
                    $filename = 'review_' . $reviewId . '_' . time() . '_' . $img['key'] . '_' . bin2hex(random_bytes(3)) . '.' . $img['ext'];
                    if (move_uploaded_file($img['tmp_name'], $uploadDir . $filename)) {
                        $imgStmt = $pdo->prepare("INSERT INTO review_images (review_id, image_path) VALUES (?, ?)");
                        $imgStmt->execute([$reviewId, $filename]);
                    }
                }
            }

            $pdo->commit();
            header('Location: ' . SITE_URL . '/trang/dichvu/danhgia.php?slug=' . urlencode($service['slug']));
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Có lỗi xảy ra khi lưu đánh giá';
        }
    }
}

$pageTitle = 'Viết đánh giá - ' . $service['name'];
require_once BASE_PATH . '/includes/header.php';
?>

<div class="container pad-page" style="max-width:740px">
    <div class="review-form-card">
        <h1 style="font-size:30px">Viết đánh giá</h1>
        <p class="muted">Dịch vụ: <strong style="color:var(--ink)"><?= clean($service['name']) ?></strong></p>

        <?php if ($hasReviewed): ?>
            <div class="alert alert-info">
                Bạn đã đánh giá dịch vụ này rồi. <a href="<?= SITE_URL ?>/trang/dichvu/danhgia.php?slug=<?= urlencode($service['slug']) ?>" style="font-weight:600;text-decoration:underline">Xem đánh giá</a>
            </div>
        <?php else: ?>
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul style="margin:0;padding-left:18px"><?php foreach ($errors as $e) echo '<li>' . clean($e) . '</li>'; ?></ul>
                </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                <div style="margin-bottom:20px">
                    <label>Đánh giá tổng thể <span style="color:var(--error)">*</span></label>
                    <div class="star-rating-input">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" name="overall_rating" id="overall_<?= $i ?>" value="<?= $i ?>" <?= (int)($_POST['overall_rating'] ?? 0) === $i ? 'checked' : '' ?> required>
                            <label for="overall_<?= $i ?>">★</label>
                        <?php endfor; ?>
                    </div>
                </div>

                <h3 style="margin-top:24px;margin-bottom:12px">Đánh giá theo tiêu chí</h3>
                <div class="review-criteria-grid" style="margin-bottom:20px">
                <?php
                $criteria = [
                    'chat_luong' => 'Chất lượng dịch vụ',
                    'tay_nghe' => 'Tay nghề',
                    'thai_do' => 'Thái độ phục vụ',
                    've_sinh' => 'Vệ sinh',
                    'khong_gian' => 'Không gian',
                    'gia_ca' => 'Giá cả',
                    'hieu_qua' => 'Hiệu quả sau liệu trình'
                ];
                foreach ($criteria as $key => $label):
                ?>
                <div class="review-criteria-item">
                    <label style="margin:0 0 6px"><?= $label ?> <span style="color:var(--error)">*</span></label>
                    <div class="star-rating-input" style="font-size:24px;justify-content:flex-end">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" name="criteria_<?= $key ?>" id="<?= $key ?>_<?= $i ?>" value="<?= $i ?>" <?= (int)($_POST['criteria_' . $key] ?? 0) === $i ? 'checked' : '' ?> required>
                            <label for="<?= $key ?>_<?= $i ?>">★</label>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                </div>

                <label for="review_text">Nội dung đánh giá <span style="color:var(--error)">*</span></label>
                <textarea id="review_text" name="review_text" rows="5" required placeholder="Chia sẻ trải nghiệm của bạn về dịch vụ..."><?= clean($_POST['review_text'] ?? '') ?></textarea>

                <label for="images">Hình ảnh (tối đa 5 ảnh, mỗi ảnh &lt; 5MB)</label>
                <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
                <small class="muted">Định dạng: JPG, PNG, WEBP</small>

                <?php if (!$hasCompleted): ?>
                    <p class="alert alert-warning">
                        Dấu tích xanh “Đã sử dụng dịch vụ” sẽ xuất hiện khi spa cập nhật lịch hẹn của bạn thành “Hoàn thành”.
                        Bạn vẫn có thể gửi đánh giá và xem trạng thái trong <a href="<?= SITE_URL ?>/khachhang/lichhen.php" style="text-decoration:underline">Lịch hẹn của tôi</a>.
                    </p>
                <?php endif; ?>

                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:20px">
                    <button type="submit" class="btn-gold">Gửi đánh giá</button>
                    <a href="<?= SITE_URL ?>/trang/dichvu/chitiet.php?slug=<?= urlencode($service['slug']) ?>" class="btn-secondary">Hủy</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
