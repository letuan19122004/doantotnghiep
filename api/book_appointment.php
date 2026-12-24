<?php
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Phương thức không hợp lệ'], 405);
}

if (!isCustomerLoggedIn()) {
    jsonResponse(['error' => 'Vui lòng đăng nhập để đặt lịch', 'need_login' => true], 401);
}

if (!verifyCsrf($_POST['csrf'] ?? null)) {
    jsonResponse(['error' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.'], 403);
}

$customerId = (int) currentCustomerId();
$serviceId = (int) ($_POST['service_id'] ?? 0);
$rawStaffId = trim((string) ($_POST['staff_id'] ?? ''));
$isAutoStaff = $rawStaffId === 'auto';
$staffId = $isAutoStaff ? 0 : (int) $rawStaffId;
$date = trim((string) ($_POST['date'] ?? ''));
$time = trim((string) ($_POST['time'] ?? ''));
$note = trim((string) ($_POST['note'] ?? ''));
$promoCode = strtoupper(trim((string) ($_POST['promo_code'] ?? '')));
$customerPackageId = (int) ($_POST['customer_package_id'] ?? 0);
$paymentMethod = trim((string) ($_POST['payment_method'] ?? 'cash'));
if (!in_array($paymentMethod, ['cash', 'bank_qr', 'vnpay'], true)) {
    $paymentMethod = 'cash';
}
if (mb_strlen($note) > 1000) {
    jsonResponse(['error' => 'Ghi chú tối đa 1000 ký tự'], 400);
}

if (!$serviceId || (!$isAutoStaff && !$staffId) || !parseAppointmentDate($date) || !preg_match('/^\d{2}:\d{2}$/D', $time)) {
    jsonResponse(['error' => 'Vui lòng điền đầy đủ thông tin đặt lịch'], 400);
}

$stmt = $pdo->prepare("SELECT * FROM services WHERE id = ? AND status = 'active'");
$stmt->execute([$serviceId]);
$service = $stmt->fetch();
if (!$service) {
    jsonResponse(['error' => 'Dịch vụ không hợp lệ'], 404);
}

$originalPrice = (float) $service['price'];
$discountAmount = 0.0;
$memberDiscount = 0.0;
$appliedMemberTier = null;
$finalPrice = $originalPrice;
$appliedVoucherCode = null;
$appliedGiftCardCode = null;
$appliedPackageId = null;
$memberInfo = getCustomerMembershipInfo($pdo, $customerId);

$pdo->beginTransaction();
try {
    if ($isAutoStaff) {
        $picked = pickBestAvailableStaff($pdo, $serviceId, $date, $time, (int) $service['duration_minutes']);
        if (!$picked) {
            $pdo->rollBack();
            jsonResponse(['error' => 'Khung giờ này hiện không còn chuyên viên trống. Vui lòng chọn giờ khác.'], 409);
        }
        $staffId = (int) $picked['id'];
    } else {
        $staffExists = lockAppointmentStaff($pdo, $staffId);
        $stmt = $pdo->prepare("SELECT 1 FROM staff st JOIN staff_services ss ON ss.staff_id = st.id
            WHERE st.id = ? AND ss.service_id = ? AND st.status = 'active'");
        $stmt->execute([$staffId, $serviceId]);
        if (!$staffExists || !$stmt->fetchColumn()) {
            $pdo->rollBack();
            jsonResponse(['error' => 'Chuyên viên không nhận liệu trình này.'], 422);
        }
        if (!in_array($time, getAvailableSlots($pdo, $staffId, $date, (int) $service['duration_minutes']), true)) {
            $pdo->rollBack();
            jsonResponse(['error' => 'Khung giờ này không còn trống. Vui lòng chọn giờ khác.'], 409);
        }
    }

    // Ưu tiên 1: Sử dụng 1 buổi từ gói liệu trình đã mua & thanh toán
    if ($customerPackageId > 0) {
        $pkgStmt = $pdo->prepare("SELECT cp.*, sp.service_id
            FROM customer_packages cp
            JOIN service_packages sp ON sp.id = cp.package_id
            WHERE cp.id = ? AND cp.customer_id = ? FOR UPDATE");
        $pkgStmt->execute([$customerPackageId, $customerId]);
        $pkg = $pkgStmt->fetch();
        if (!$pkg || (int) $pkg['service_id'] !== $serviceId || $pkg['payment_status'] !== 'paid'
            || $pkg['status'] !== 'active' || (int) $pkg['remaining_sessions'] <= 0
            || ($pkg['expires_at'] && date('Y-m-d') > $pkg['expires_at'])
        ) {
            $pdo->rollBack();
            jsonResponse(['error' => 'Gói liệu trình không hợp lệ hoặc đã hết số buổi sử dụng.'], 422);
        }
        $newRemaining = (int) $pkg['remaining_sessions'] - 1;
        $newStatus = $newRemaining === 0 ? 'completed' : 'active';
        $pdo->prepare("UPDATE customer_packages SET remaining_sessions = ?, status = ? WHERE id = ?")
            ->execute([$newRemaining, $newStatus, $customerPackageId]);

        $discountAmount = $originalPrice;
        $finalPrice = 0.0;
        $appliedPackageId = $customerPackageId;
    } else {
        // Ưu đãi tự động theo hạng thành viên
        $memberDiscount = calculateMemberDiscount($originalPrice, (int) $memberInfo['discount_percent']);
        if ($memberDiscount > 0) {
            $appliedMemberTier = $memberInfo['code'];
        }
        $afterMemberPrice = max(0.0, $originalPrice - $memberDiscount);
        $promoDiscount = 0.0;

        if ($promoCode !== '' && $afterMemberPrice > 0) {
            // Cộng dồn mã giảm giá hoặc thẻ quà tặng trên phần còn lại
            $promo = evaluatePromoCode($pdo, $promoCode, $afterMemberPrice, true);
            if (!$promo['valid']) {
                $pdo->rollBack();
                jsonResponse(['error' => $promo['error']], 422);
            }
            $promoDiscount = $promo['discount'];
            if ($promo['type'] === 'voucher') {
                $appliedVoucherCode = $promo['code'];
            } else {
                $appliedGiftCardCode = $promo['code'];
            }
            consumePromoCode($pdo, $promo);
        }

        $discountAmount = $memberDiscount + $promoDiscount;
        $finalPrice = max(0.0, $originalPrice - $discountAmount);
    }

    $initialStatus = $finalPrice <= 0 ? 'confirmed' : 'pending';
    $initialPaymentStatus = $finalPrice <= 0 ? 'paid' : 'unpaid';

    $stmt = $pdo->prepare("INSERT INTO appointments
        (customer_id, service_id, staff_id, appointment_date, appointment_time, duration_minutes,
         original_price, discount_amount, member_tier, member_discount, final_price, voucher_code, gift_card_code, customer_package_id, booking_source,
         note, status, payment_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'online', ?, ?, ?)");
    $stmt->execute([
        $customerId, $serviceId, $staffId, $date, $time, $service['duration_minutes'],
        $originalPrice, $discountAmount, $appliedMemberTier, $memberDiscount, $finalPrice, $appliedVoucherCode, $appliedGiftCardCode, $appliedPackageId,
        $note, $initialStatus, $initialPaymentStatus,
    ]);
    $appointmentId = $pdo->lastInsertId();
    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Booking error: ' . $e->getMessage());
    jsonResponse(['error' => 'Có lỗi xảy ra, vui lòng thử lại'], 500);
}

try {
    $stmt = $pdo->prepare("SELECT c.full_name, c.email, st.full_name AS staff_name
        FROM customers c LEFT JOIN staff st ON st.id = ? WHERE c.id = ?");
    $stmt->execute([$staffId, $customerId]);
    $info = $stmt->fetch();
    if ($info && !empty($info['email'])) {
        notifyBookingCreated([
            'customer_id'      => $customerId,
            'full_name'        => $info['full_name'],
            'email'            => $info['email'],
            'staff_name'       => $info['staff_name'],
            'service_name'     => $service['name'],
            'appointment_date' => $date,
            'appointment_time' => $time,
            'payment_method'   => $finalPrice <= 0 ? 'cash' : $paymentMethod,
        ]);
    }
} catch (Exception $e) {
    error_log('Booking mail error: ' . $e->getMessage());
}

if ($paymentMethod === 'vnpay' && $finalPrice > 0) {
    jsonResponse([
        'success' => true,
        'appointment_id' => $appointmentId,
        'redirect' => SITE_URL . '/thanhtoan/vnpay.php?appointment_id=' . $appointmentId,
    ]);
}

if ($paymentMethod === 'bank_qr' && $finalPrice > 0) {
    jsonResponse([
        'success' => true,
        'appointment_id' => $appointmentId,
        'redirect' => SITE_URL . '/khachhang/lichhen.php?booked=1&pay_qr=' . $appointmentId,
    ]);
}

jsonResponse([
    'success' => true,
    'appointment_id' => $appointmentId,
    'redirect' => SITE_URL . '/khachhang/lichhen.php?booked=1',
]);
