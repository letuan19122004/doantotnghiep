<?php
require_once dirname(__DIR__) . '/trang/khoitao.php';

header('Content-Type: application/json');

if (!isCustomerLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = [];
}
if (!verifyCsrf($input['csrf'] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.']);
    exit;
}

$action = $input['action'] ?? '';
$reviewId = (int)($input['review_id'] ?? 0);
$customerId = currentCustomerId();

if (!$reviewId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID không hợp lệ']);
    exit;
}

try {
    $reviewStmt = $pdo->prepare("SELECT id FROM service_reviews WHERE id = ? AND status = 'approved'");
    $reviewStmt->execute([$reviewId]);
    if (!$reviewStmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Đánh giá không tồn tại']);
        exit;
    }

    switch ($action) {
        case 'like':
            $checkStmt = $pdo->prepare("SELECT 1 FROM review_likes WHERE review_id = ? AND customer_id = ?");
            $checkStmt->execute([$reviewId, $customerId]);

            if ($checkStmt->fetch()) {
                $deleteStmt = $pdo->prepare("DELETE FROM review_likes WHERE review_id = ? AND customer_id = ?");
                $deleteStmt->execute([$reviewId, $customerId]);
                $liked = false;
            } else {
                $insertStmt = $pdo->prepare("INSERT INTO review_likes (review_id, customer_id, created_at) VALUES (?, ?, NOW())");
                $insertStmt->execute([$reviewId, $customerId]);
                $liked = true;
            }

            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM review_likes WHERE review_id = ?");
            $countStmt->execute([$reviewId]);
            $likeCount = $countStmt->fetchColumn();

            echo json_encode([
                'success' => true,
                'liked' => $liked,
                'like_count' => $likeCount
            ]);
            break;

        case 'reply':
            $content = trim((string) ($input['content'] ?? $_POST['content'] ?? ''));
            if (empty($content)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Nội dung trả lời không được để trống']);
                exit;
            }
            if (mb_strlen($content) > 2000) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Nội dung trả lời tối đa 2000 ký tự']);
                exit;
            }

            $insertStmt = $pdo->prepare("INSERT INTO review_replies (review_id, customer_id, reply_text, created_at) VALUES (?, ?, ?, NOW())");
            $insertStmt->execute([$reviewId, $customerId, $content]);

            echo json_encode([
                'success' => true,
                'message' => 'Đã gửi trả lời'
            ]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Đã có lỗi xảy ra']);
}
