<?php
require_once __DIR__ . '/../config/config.php';

$rawStaffId = trim((string) ($_GET['staff_id'] ?? ''));
$isAutoStaff = $rawStaffId === 'auto';
$staffId = $isAutoStaff ? 0 : (int) $rawStaffId;
$date = trim((string) ($_GET['date'] ?? ''));
$serviceId = (int) ($_GET['service_id'] ?? 0);

$requestedDate = parseAppointmentDate($date);
if ((!$isAutoStaff && !$staffId) || !$requestedDate || !$serviceId) {
    jsonResponse(['error' => 'Thiếu tham số'], 400);
}

if (strtotime($date) < strtotime(date('Y-m-d'))) {
    jsonResponse(['slots' => [], 'suggestions' => []]);
}

$stmt = $pdo->prepare("SELECT duration_minutes FROM services WHERE id = ? AND status = 'active'");
$stmt->execute([$serviceId]);
$service = $stmt->fetch();

if (!$service) {
    jsonResponse(['error' => 'Dịch vụ không tồn tại'], 404);
}

$duration = (int) $service['duration_minutes'];

if ($isAutoStaff) {
    $eligibleStaff = getEligibleStaffForService($pdo, $serviceId);
    if (!$eligibleStaff) {
        jsonResponse(['error' => 'Hiện chưa có chuyên viên phụ trách liệu trình này.'], 422);
    }
    $slotMap = getAggregatedAvailableSlots($pdo, $serviceId, $date, $duration);
    $slots = array_keys($slotMap);
    $slotCounts = array_map('count', $slotMap);
    $suggestions = [];
    if (!$slots && isset($_GET['suggest'])) {
        for ($offset = 1; $offset <= 14 && count($suggestions) < 3; $offset++) {
            $nextDate = $requestedDate->modify("+$offset days")->format('Y-m-d');
            $nextMap = getAggregatedAvailableSlots($pdo, $serviceId, $nextDate, $duration);
            if ($nextMap) {
                $nextTimes = array_keys($nextMap);
                $suggestions[] = ['date' => $nextDate, 'first_slot' => $nextTimes[0]];
            }
        }
    }
    jsonResponse(['slots' => $slots, 'slot_counts' => $slotCounts, 'suggestions' => $suggestions]);
}

$stmt = $pdo->prepare("SELECT 1 FROM staff st JOIN staff_services ss ON ss.staff_id = st.id
    WHERE st.id = ? AND ss.service_id = ? AND st.status = 'active'");
$stmt->execute([$staffId, $serviceId]);
if (!$stmt->fetchColumn()) {
    jsonResponse(['error' => 'Chuyên viên không nhận liệu trình này.'], 422);
}

$slots = getAvailableSlots($pdo, $staffId, $date, $duration);
$suggestions = [];
if (!$slots && isset($_GET['suggest'])) {
    for ($offset = 1; $offset <= 14 && count($suggestions) < 3; $offset++) {
        $nextDate = $requestedDate->modify("+$offset days")->format('Y-m-d');
        $nextSlots = getAvailableSlots($pdo, $staffId, $nextDate, $duration);
        if ($nextSlots) {
            $suggestions[] = ['date' => $nextDate, 'first_slot' => $nextSlots[0]];
        }
    }
}
jsonResponse(['slots' => $slots, 'suggestions' => $suggestions]);
