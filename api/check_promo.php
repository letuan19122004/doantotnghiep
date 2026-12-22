<?php
require_once __DIR__ . '/../config/config.php';

$serviceId = (int) ($_GET['service_id'] ?? 0);
$code = trim((string) ($_GET['code'] ?? ''));

if (!$serviceId) {
    jsonResponse(['valid' => false, 'error' => 'Vui lòng chọn liệu trình trước khi áp dụng mã.'], 400);
}

$stmt = $pdo->prepare("SELECT price FROM services WHERE id = ? AND status = 'active'");
$stmt->execute([$serviceId]);
$price = $stmt->fetchColumn();
if ($price === false) {
    jsonResponse(['valid' => false, 'error' => 'Dịch vụ không tồn tại.'], 404);
}

$result = evaluatePromoCode($pdo, $code, (float) $price);
jsonResponse($result, $result['valid'] ? 200 : 422);
