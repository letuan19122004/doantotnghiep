<?php

function clean($str) {
    return htmlspecialchars(trim($str ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatMoney($amount) {
    return number_format($amount, 0, ',', '.') . ' đ';
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function isCustomerLoggedIn() {
    return currentCustomerId() !== null;
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function requireCustomerLogin() {
    if (!isCustomerLoggedIn()) {
        redirect(SITE_URL . '/khachhang/dangnhap.php');
    }
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        redirect(SITE_URL . '/admin/login.php');
    }
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool {
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function safeRedirectUrl(?string $url, string $fallback): string {
    $url = trim((string) $url);
    if ($url === '') {
        return $fallback;
    }
    if (str_starts_with($url, SITE_URL)) {
        return $url;
    }
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        $basePath = rtrim((string) parse_url(SITE_URL, PHP_URL_PATH), '/');
        if ($basePath !== '' && str_starts_with($url, $basePath . '/')) {
            return $url;
        }
        return SITE_URL . $url;
    }
    return $fallback;
}

function currentCustomerId() {
    global $pdo;
    $sessionId = $_SESSION['customer_id'] ?? null;
    if (!$sessionId) {
        return null;
    }
    static $verifiedId = null;
    static $checkedFor = null;
    if ($checkedFor !== (int) $sessionId) {
        $checkedFor = (int) $sessionId;
        $stmt = $pdo->prepare("SELECT id FROM customers WHERE id = ? AND status = 'active'");
        $stmt->execute([$checkedFor]);
        $row = $stmt->fetchColumn();
        if ($row === false) {
            unset($_SESSION['customer_id'], $_SESSION['customer_name']);
            $verifiedId = null;
        } else {
            $verifiedId = (int) $row;
        }
    }
    return $verifiedId;
}

function normalizePhoneNumber(string $phone): string {
    return (string) preg_replace('/[\s.\-]+/', '', trim($phone));
}

function isCustomerPhoneTaken(PDO $pdo, string $phone, int $excludeCustomerId = 0): bool {
    $phone = normalizePhoneNumber($phone);
    if ($phone === '') {
        return false;
    }
    $stmt = $pdo->prepare("SELECT id FROM customers WHERE phone = ? AND id <> ? LIMIT 1");
    $stmt->execute([$phone, $excludeCustomerId]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Sinh mã giao dịch duy nhất cho thanh toán
 */
function generateTransactionCode() {
    return 'SPA' . date('YmdHis') . rand(100, 999);
}

const AUTH_OTP_COOLDOWN_SECONDS = 120;

function getEmailOtpCooldownRemaining(string $email, int $cooldownSeconds = AUTH_OTP_COOLDOWN_SECONDS): int {
    global $pdo;
    $normEmail = mb_strtolower(trim($email));
    if ($normEmail === '' || $cooldownSeconds <= 0) {
        return 0;
    }

    $remaining = 0;
    $lastSent = (int) ($_SESSION['auth_otp_last_sent'][$normEmail] ?? 0);
    if ($lastSent > 0) {
        $elapsed = time() - $lastSent;
        if ($elapsed >= 0 && $elapsed < $cooldownSeconds) {
            $remaining = max($remaining, $cooldownSeconds - $elapsed);
        }
    }

    if (isset($pdo) && $pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("SELECT GREATEST(0, ? - TIMESTAMPDIFF(SECOND, created_at, NOW())) AS rem
                FROM email_logs
                WHERE LOWER(to_email) = ? AND type = 'auth_otp' AND status != 'failed'
                  AND TIMESTAMPDIFF(SECOND, created_at, NOW()) < ?
                ORDER BY id DESC LIMIT 1");
            $stmt->execute([$cooldownSeconds, $normEmail, $cooldownSeconds]);
            $dbRem = $stmt->fetchColumn();
            if ($dbRem !== false && (int) $dbRem > 0) {
                $remaining = max($remaining, (int) $dbRem);
            }
        } catch (PDOException $e) {
            error_log('otp cooldown check: ' . $e->getMessage());
        }
    }

    return $remaining;
}

function hasActiveEmailOtp(string $email, string $action): bool {
    $otp = $_SESSION['auth_otp'] ?? null;
    if (!$otp) {
        return false;
    }
    $normEmail = mb_strtolower(trim($email));
    return mb_strtolower((string) ($otp['email'] ?? '')) === $normEmail
        && ($otp['action'] ?? '') === $action
        && (int) ($otp['expires_at'] ?? 0) > time()
        && (int) ($otp['attempts'] ?? 0) < 5;
}

function startEmailOTP($email, $action, $name = '', &$cooldownRemaining = 0) {
    $normEmail = mb_strtolower(trim((string) $email));
    $cooldownRemaining = getEmailOtpCooldownRemaining($normEmail, AUTH_OTP_COOLDOWN_SECONDS);
    if ($cooldownRemaining > 0) {
        return false;
    }

    $otp = (string) random_int(100000, 999999);
    if (!sendAuthOtpMail($normEmail, $otp, $action, $name)) {
        return false;
    }

    $now = time();
    $_SESSION['auth_otp'] = [
        'email' => $normEmail,
        'name' => (string) $name,
        'action' => $action,
        'code_hash' => password_hash($otp, PASSWORD_DEFAULT),
        'sent_at' => $now,
        'expires_at' => $now + 600,
        'attempts' => 0,
    ];
    $_SESSION['auth_otp_last_sent'][$normEmail] = $now;

    return true;
}

function checkOTP($inputOtp, $email, $action) {
    $otp = $_SESSION['auth_otp'] ?? null;
    $inputOtp = trim((string) $inputOtp);
    $normEmail = mb_strtolower(trim((string) $email));

    if (!$otp || mb_strtolower((string) ($otp['email'] ?? '')) !== $normEmail || ($otp['action'] ?? '') !== $action) {
        return false;
    }
    if (($otp['expires_at'] ?? 0) < time()) {
        unset($_SESSION['auth_otp']);
        return false;
    }
    if (!preg_match('/^\d{6}$/', $inputOtp)) {
        $_SESSION['auth_otp']['attempts'] = ($otp['attempts'] ?? 0) + 1;
        return false;
    }

    $_SESSION['auth_otp']['attempts'] = ($otp['attempts'] ?? 0) + 1;
    if ($_SESSION['auth_otp']['attempts'] > 5) {
        unset($_SESSION['auth_otp']);
        return false;
    }

    if (!password_verify($inputOtp, $otp['code_hash'] ?? '')) {
        return false;
    }

    unset($_SESSION['auth_otp']);
    return true;
}

function ensurePasswordResetsTable(PDO $pdo): void {
    static $ensured = false;
    if ($ensured) {
        return;
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        email VARCHAR(150) NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        otp_hash VARCHAR(255) NOT NULL,
        attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        expires_at DATETIME NOT NULL,
        used_at DATETIME DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
        INDEX idx_password_resets_email_expires (email, expires_at),
        INDEX idx_password_resets_customer (customer_id)
    ) ENGINE=InnoDB");
    $ensured = true;
}

function createPasswordReset(PDO $pdo, array $customer, int $ttlSeconds = 900, int $cooldownSeconds = AUTH_OTP_COOLDOWN_SECONDS): array {
    ensurePasswordResetsTable($pdo);

    $customerId = (int) $customer['id'];
    $email = mb_strtolower(trim((string) $customer['email']));

    if ($cooldownSeconds > 0) {
        $coolStmt = $pdo->prepare("SELECT GREATEST(0, ? - TIMESTAMPDIFF(SECOND, created_at, NOW())) AS remaining
            FROM password_resets
            WHERE customer_id = ? AND used_at IS NULL AND expires_at > NOW()
              AND TIMESTAMPDIFF(SECOND, created_at, NOW()) < ?
            ORDER BY id DESC LIMIT 1");
        $coolStmt->execute([$cooldownSeconds, $customerId, $cooldownSeconds]);
        $remaining = $coolStmt->fetchColumn();
        if ($remaining !== false && (int) $remaining > 0) {
            return ['ok' => false, 'cooldown' => (int) $remaining];
        }
    }

    $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE customer_id = ? AND used_at IS NULL")
        ->execute([$customerId]);

    $pdo->exec("DELETE FROM password_resets WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY)");

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $otp = (string) random_int(100000, 999999);
    $otpHash = password_hash($otp, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO password_resets (customer_id, email, token_hash, otp_hash, expires_at, created_at)
        VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND), NOW())");
    $stmt->execute([$customerId, $email, $tokenHash, $otpHash, $ttlSeconds]);

    return [
        'ok'    => true,
        'id'    => (int) $pdo->lastInsertId(),
        'token' => $token,
        'otp'   => $otp,
    ];
}

function cancelPasswordReset(PDO $pdo, int $resetId): void {
    ensurePasswordResetsTable($pdo);
    $pdo->prepare("DELETE FROM password_resets WHERE id = ?")->execute([$resetId]);
}

function findValidPasswordResetByToken(PDO $pdo, string $token): ?array {
    ensurePasswordResetsTable($pdo);
    $token = trim($token);
    if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
        return null;
    }
    $tokenHash = hash('sha256', strtolower($token));
    $stmt = $pdo->prepare("SELECT pr.id, pr.customer_id, pr.email, pr.expires_at, c.full_name, c.status
        FROM password_resets pr
        JOIN customers c ON c.id = pr.customer_id
        WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW() AND c.status = 'active'
        LIMIT 1");
    $stmt->execute([$tokenHash]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function verifyPasswordResetOtp(PDO $pdo, string $email, string $otp): array {
    ensurePasswordResetsTable($pdo);
    $email = mb_strtolower(trim($email));
    $otp = trim($otp);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Email không hợp lệ.'];
    }
    if (!preg_match('/^\d{6}$/', $otp)) {
        return ['ok' => false, 'error' => 'Mã xác nhận phải gồm đúng 6 chữ số.'];
    }

    $stmt = $pdo->prepare("SELECT pr.id, pr.customer_id, pr.email, pr.otp_hash, pr.attempts, pr.expires_at, c.full_name
        FROM password_resets pr
        JOIN customers c ON c.id = pr.customer_id
        WHERE LOWER(pr.email) = ? AND pr.used_at IS NULL AND pr.expires_at > NOW() AND c.status = 'active'
        ORDER BY pr.id DESC LIMIT 1");
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    if (!$row) {
        return ['ok' => false, 'error' => 'Mã xác nhận không chính xác hoặc đã hết hạn. Vui lòng yêu cầu mã mới.'];
    }

    $attempts = (int) $row['attempts'];
    if ($attempts >= 5) {
        $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = ?")->execute([$row['id']]);
        return ['ok' => false, 'error' => 'Bạn đã nhập sai mã quá 5 lần. Vui lòng yêu cầu gửi lại mã mới.'];
    }

    $newAttempts = $attempts + 1;
    $pdo->prepare("UPDATE password_resets SET attempts = ? WHERE id = ?")->execute([$newAttempts, $row['id']]);

    if (!password_verify($otp, (string) $row['otp_hash'])) {
        if ($newAttempts >= 5) {
            $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = ?")->execute([$row['id']]);
            return ['ok' => false, 'error' => 'Bạn đã nhập sai mã quá 5 lần. Vui lòng yêu cầu gửi lại mã mới.'];
        }
        $left = 5 - $newAttempts;
        return ['ok' => false, 'error' => "Mã xác nhận không chính xác (còn {$left} lần thử)."];
    }

    return ['ok' => true, 'reset' => $row];
}

function completePasswordReset(PDO $pdo, int $resetId, int $customerId, string $newPassword): bool {
    ensurePasswordResetsTable($pdo);
    $pdo->beginTransaction();
    try {
        $chk = $pdo->prepare("SELECT pr.id
            FROM password_resets pr
            JOIN customers c ON c.id = pr.customer_id
            WHERE pr.id = ? AND pr.customer_id = ? AND pr.used_at IS NULL AND pr.expires_at > NOW() AND c.status = 'active'
            FOR UPDATE");
        $chk->execute([$resetId, $customerId]);
        if (!$chk->fetchColumn()) {
            $pdo->rollBack();
            return false;
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE customers SET password = ? WHERE id = ? AND status = 'active'")
            ->execute([$hash, $customerId]);

        $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE customer_id = ? AND used_at IS NULL")
            ->execute([$customerId]);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('completePasswordReset: ' . $e->getMessage());
        return false;
    }
}

/**
 * Kiểm tra khung giờ có còn trống cho 1 nhân viên vào 1 ngày cụ thể không.
 * Trả về mảng các khung giờ rảnh (dạng "HH:MM") dựa trên lịch làm việc và
 * các lịch hẹn đã đặt, chia theo bước 30 phút.
 */
function parseAppointmentDate(string $date): ?DateTimeImmutable {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $parsed && $parsed->format('Y-m-d') === $date ? $parsed : null;
}

function lockAppointmentStaff(PDO $pdo, int $staffId): bool {
    $stmt = $pdo->prepare("SELECT id FROM staff WHERE id = ? FOR UPDATE");
    $stmt->execute([$staffId]);
    return (bool) $stmt->fetchColumn();
}

function getAvailableSlots(PDO $pdo, $staffId, $date, $durationMinutes, $excludeAppointmentId = 0) {
    if (!parseAppointmentDate($date) || $date < date('Y-m-d') || $durationMinutes <= 0) {
        return [];
    }
    $stmt = $pdo->prepare("SELECT status FROM staff WHERE id = ?");
    $stmt->execute([$staffId]);
    if ($stmt->fetchColumn() !== 'active') {
        return [];
    }
    $weekday = (int) date('w', strtotime($date));

    $stmt = $pdo->prepare("SELECT start_time, end_time FROM staff_schedule WHERE staff_id = ? AND weekday = ?");
    $stmt->execute([$staffId, $weekday]);
    $schedules = $stmt->fetchAll();

    if (!$schedules) return [];

    // Lấy các lịch hẹn đã có trong ngày của nhân viên này (chưa bị hủy)
    $stmt = $pdo->prepare("SELECT appointment_time, duration_minutes FROM appointments
        WHERE staff_id = ? AND appointment_date = ? AND status != 'cancelled' AND id <> ?");
    $stmt->execute([$staffId, $date, $excludeAppointmentId]);
    $booked = $stmt->fetchAll();

    $bookedRanges = [];
    foreach ($booked as $b) {
        $start = strtotime($date . ' ' . $b['appointment_time']);
        $end = $start + $b['duration_minutes'] * 60;
        $bookedRanges[] = [$start, $end];
    }

    // Kiểm tra ngày nghỉ lễ / nghỉ phép đột xuất của nhân viên hoặc toàn spa
    $offStmt = $pdo->prepare("SELECT start_time, end_time FROM staff_time_off
        WHERE off_date = ? AND (staff_id IS NULL OR staff_id = ?)");
    $offStmt->execute([$date, $staffId]);
    $timeOffs = $offStmt->fetchAll();
    foreach ($timeOffs as $off) {
        if ($off['start_time'] === null || $off['end_time'] === null) {
            return [];
        }
        $offStart = strtotime($date . ' ' . $off['start_time']);
        $offEnd = strtotime($date . ' ' . $off['end_time']);
        if ($offStart < $offEnd) {
            $bookedRanges[] = [$offStart, $offEnd];
        }
    }

    $slots = [];
    foreach ($schedules as $sch) {
        $cursor = strtotime($date . ' ' . $sch['start_time']);
        $endOfShift = strtotime($date . ' ' . $sch['end_time']);

        while ($cursor + $durationMinutes * 60 <= $endOfShift) {
            $slotEnd = $cursor + $durationMinutes * 60;
            $conflict = false;
            foreach ($bookedRanges as [$bStart, $bEnd]) {
                if ($cursor < $bEnd && $slotEnd > $bStart) {
                    $conflict = true;
                    break;
                }
            }
            // Không cho đặt giờ đã qua nếu là ngày hôm nay
            $isPast = ($date === date('Y-m-d') && $cursor <= time());

            if (!$conflict && !$isPast) {
                $slots[] = date('H:i', $cursor);
            }
            $cursor += 30 * 60; // bước nhảy 30 phút
        }
    }
    sort($slots);
    return array_values(array_unique($slots));
}

function getEligibleStaffForService(PDO $pdo, int $serviceId): array {
    $stmt = $pdo->prepare("SELECT st.id, st.full_name FROM staff st
        JOIN staff_services ss ON ss.staff_id = st.id
        WHERE ss.service_id = ? AND st.status = 'active'
        ORDER BY st.id");
    $stmt->execute([$serviceId]);
    return $stmt->fetchAll();
}

function getAggregatedAvailableSlots(PDO $pdo, int $serviceId, string $date, int $durationMinutes): array {
    $staffList = getEligibleStaffForService($pdo, $serviceId);
    $slotMap = [];
    foreach ($staffList as $st) {
        $slots = getAvailableSlots($pdo, (int) $st['id'], $date, $durationMinutes);
        foreach ($slots as $slot) {
            $slotMap[$slot][] = (int) $st['id'];
        }
    }
    ksort($slotMap);
    return $slotMap;
}

function pickBestAvailableStaff(PDO $pdo, int $serviceId, string $date, string $time, int $durationMinutes): ?array {
    $stmt = $pdo->prepare("SELECT st.id, st.full_name FROM staff st
        JOIN staff_services ss ON ss.staff_id = st.id
        WHERE ss.service_id = ? AND st.status = 'active'
        ORDER BY st.id FOR UPDATE");
    $stmt->execute([$serviceId]);
    $candidates = $stmt->fetchAll();

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM appointments
        WHERE staff_id = ? AND appointment_date = ? AND status != 'cancelled'");

    $best = null;
    $bestLoad = PHP_INT_MAX;
    foreach ($candidates as $st) {
        $slots = getAvailableSlots($pdo, (int) $st['id'], $date, $durationMinutes);
        if (!in_array($time, $slots, true)) {
            continue;
        }
        $countStmt->execute([(int) $st['id'], $date]);
        $load = (int) $countStmt->fetchColumn();
        if ($load < $bestLoad) {
            $bestLoad = $load;
            $best = $st;
        }
    }
    return $best;
}

function canCustomerModifyAppointment(array $appointment, int $minHours = 4): array {
    if (!in_array($appointment['status'] ?? '', ['pending', 'confirmed'], true)) {
        return ['allowed' => false, 'reason' => 'Chỉ có thể thay đổi lịch hẹn đang chờ xác nhận hoặc đã xác nhận.'];
    }
    $startTs = strtotime(($appointment['appointment_date'] ?? '') . ' ' . ($appointment['appointment_time'] ?? ''));
    if (!$startTs || $startTs <= time()) {
        return ['allowed' => false, 'reason' => 'Lịch hẹn đã qua thời gian thực hiện nên không thể thay đổi.'];
    }
    if (($startTs - time()) < $minHours * 3600) {
        return ['allowed' => false, 'reason' => "Chỉ hỗ trợ đổi hoặc hủy trực tuyến trước giờ hẹn ít nhất {$minHours} giờ. Vui lòng gọi hotline 1900 1234."];
    }
    return ['allowed' => true, 'reason' => ''];
}

function isSuperAdmin(): bool {
    return ($_SESSION['admin_role'] ?? 'staff') === 'super_admin';
}

function requireSuperAdmin(): void {
    requireAdminLogin();
    if (!isSuperAdmin()) {
        http_response_code(403);
        $pageTitle = 'Không có quyền truy cập';
        require_once BASE_PATH . '/admin/includes/admin_layout_top.php';
        echo '<div class="card"><h2>Không có quyền truy cập</h2><p>Chức năng này chỉ dành cho Quản trị viên (Chủ spa).</p><p><a href="' . SITE_URL . '/admin/appointments.php" class="btn-primary">Quay lại Lịch hẹn</a></p></div>';
        require_once BASE_PATH . '/admin/includes/admin_layout_bottom.php';
        exit;
    }
}

function appointmentFinalPrice(array $row): float {
    if (isset($row['final_price']) && $row['final_price'] !== null && $row['final_price'] !== '') {
        return max(0.0, (float) $row['final_price']);
    }
    return max(0.0, (float) ($row['price'] ?? 0));
}

function evaluatePromoCode(PDO $pdo, string $rawCode, float $orderAmount, bool $forUpdate = false): array {
    $code = strtoupper(trim($rawCode));
    if ($code === '') {
        return ['valid' => false, 'error' => 'Vui lòng nhập mã ưu đãi hoặc mã thẻ quà.'];
    }
    $lock = $forUpdate ? ' FOR UPDATE' : '';

    // 1. Kiểm tra bảng vouchers
    $stmt = $pdo->prepare("SELECT * FROM vouchers WHERE code = ? LIMIT 1$lock");
    $stmt->execute([$code]);
    if ($v = $stmt->fetch()) {
        $today = date('Y-m-d');
        if ($v['status'] !== 'active') {
            return ['valid' => false, 'error' => 'Mã giảm giá này hiện đang tạm ngưng.'];
        }
        if ($v['start_date'] && $today < $v['start_date']) {
            return ['valid' => false, 'error' => 'Mã giảm giá chưa đến ngày áp dụng.'];
        }
        if ($v['end_date'] && $today > $v['end_date']) {
            return ['valid' => false, 'error' => 'Mã giảm giá đã hết hạn sử dụng.'];
        }
        if ($v['usage_limit'] !== null && (int) $v['used_count'] >= (int) $v['usage_limit']) {
            return ['valid' => false, 'error' => 'Mã giảm giá đã hết lượt sử dụng.'];
        }
        if ($orderAmount < (float) $v['min_order']) {
            return ['valid' => false, 'error' => 'Áp dụng cho dịch vụ từ ' . formatMoney($v['min_order']) . ' trở lên.'];
        }
        $discount = $v['discount_type'] === 'percent'
            ? round($orderAmount * ((float) $v['discount_value'] / 100), -3)
            : (float) $v['discount_value'];
        if ($v['discount_type'] === 'percent' && $v['max_discount'] !== null) {
            $discount = min($discount, (float) $v['max_discount']);
        }
        $discount = min($orderAmount, max(0.0, $discount));
        return [
            'valid'       => true,
            'type'        => 'voucher',
            'id'          => (int) $v['id'],
            'code'        => $code,
            'discount'    => $discount,
            'final_price' => max(0.0, $orderAmount - $discount),
            'label'       => $v['name'],
        ];
    }

    // 2. Kiểm tra thẻ quà tặng (gift_cards)
    $gStmt = $pdo->prepare("SELECT * FROM gift_cards WHERE code = ? LIMIT 1$lock");
    $gStmt->execute([$code]);
    if ($g = $gStmt->fetch()) {
        $today = date('Y-m-d');
        if ($g['status'] === 'pending') {
            return ['valid' => false, 'error' => 'Thẻ quà tặng chưa được kích hoạt thanh toán.'];
        }
        if ($g['status'] !== 'active' || (float) $g['remaining_amount'] <= 0) {
            return ['valid' => false, 'error' => 'Thẻ quà tặng không khả dụng hoặc đã hết số dư.'];
        }
        if ($g['expires_at'] && $today > $g['expires_at']) {
            return ['valid' => false, 'error' => 'Thẻ quà tặng đã hết hạn.'];
        }
        $discount = min($orderAmount, (float) $g['remaining_amount']);
        $remainingAfter = max(0.0, (float) $g['remaining_amount'] - $discount);
        return [
            'valid'           => true,
            'type'            => 'gift_card',
            'id'              => (int) $g['id'],
            'code'            => $code,
            'discount'        => $discount,
            'remaining_after' => $remainingAfter,
            'final_price'     => max(0.0, $orderAmount - $discount),
            'label'           => 'Thẻ quà tặng (số dư ' . formatMoney($g['remaining_amount']) . ')',
        ];
    }

    return ['valid' => false, 'error' => 'Mã giảm giá hoặc thẻ quà không tồn tại.'];
}

function consumePromoCode(PDO $pdo, array $promo): void {
    if ($promo['type'] === 'voucher') {
        $pdo->prepare("UPDATE vouchers SET used_count = used_count + 1 WHERE id = ?")->execute([$promo['id']]);
        return;
    }
    $newRemaining = max(0.0, (float) ($promo['remaining_after'] ?? 0));
    $newStatus = $newRemaining <= 0 ? 'used' : 'active';
    $pdo->prepare("UPDATE gift_cards SET remaining_amount = ?, status = ? WHERE id = ?")
        ->execute([$newRemaining, $newStatus, $promo['id']]);
}

function adminRoleLabel(string $role): string {
    return $role === 'super_admin' ? 'Quản trị viên' : 'Nhân viên';
}

function renderPagination(int $page, int $totalPages, array $params = []): string {
    if ($totalPages <= 1) {
        return '';
    }
    $html = '<nav class="admin-pagination" aria-label="Phân trang">';
    for ($i = 1; $i <= $totalPages; $i++) {
        $query = http_build_query(array_merge($params, ['page' => $i]));
        $active = $i === $page ? ' class="is-active"' : '';
        $html .= '<a href="?' . clean($query) . '"' . $active . '>' . $i . '</a>';
    }
    $html .= '</nav>';
    return $html;
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function statusLabel($status) {
    $map = [
        'pending'   => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
        'unpaid'    => 'Chưa thanh toán',
        'paid'      => 'Đã thanh toán',
        'refunded'  => 'Hoàn tiền',
        'success'   => 'Thành công',
        'failed'    => 'Thất bại',
    ];
    return $map[$status] ?? $status;
}

function pageUrl($path = '') {
    return SITE_URL . '/trang/' . ltrim($path, '/');
}

function currentPagePath() {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $root = rtrim(str_replace('\\', '/', parse_url(SITE_URL, PHP_URL_PATH) ?: ''), '/');
    if ($root !== '' && strpos($script, $root) === 0) {
        return ltrim(substr($script, strlen($root)), '/');
    }
    return ltrim($script, '/');
}

function isActiveNav($files) {
    $current = currentPagePath();
    foreach ((array) $files as $file) {
        $file = ltrim(str_replace('\\', '/', $file), '/');
        if ($current === $file) return 'is-active';
        if (str_ends_with($file, '/') && str_starts_with($current, $file)) return 'is-active';
    }
    return '';
}

function spaImg($key, $w = 1600) {
    $url = SPA_IMG[$key] ?? SPA_IMG['hero'];
    if (str_contains($url, 'unsplash.com') && !str_contains($url, 'w=')) {
        $url .= (str_contains($url, '?') ? '&' : '?') . 'auto=format&fit=crop&w=' . (int)$w . '&q=80';
    }
    return $url;
}

function renderPageHero($title, $subtitle = '', $imageKey = 'hero_inner') {
    $image = spaImg($imageKey, 2000);
    ?>
    <section class="page-hero" style="background-image:url('<?= clean($image) ?>')">
        <div class="page-hero-veil"></div>
        <div class="container page-hero-inner">
            <p class="eyebrow">Lotus Spa</p>
            <h1><?= clean($title) ?></h1>
            <?php if ($subtitle): ?>
                <p class="page-hero-sub"><?= clean($subtitle) ?></p>
            <?php endif; ?>
        </div>
    </section>
    <?php
}

function findJournal($slug) {
    foreach (JOURNAL_POSTS as $post) {
        if ($post['slug'] === $slug) return $post;
    }
    return null;
}

function generateDefaultAvatar($fullName) {
    $initials = '';
    $parts = explode(' ', trim($fullName));
    if (count($parts) >= 2) {
        $initials = mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1);
    } else {
        $initials = mb_substr($fullName, 0, 2);
    }
    $initials = mb_strtoupper($initials);
    return 'https://ui-avatars.com/api/?name=' . urlencode($initials) . '&size=200&background=c9a961&color=fff&bold=true';
}

function getCustomerAvatarUrl($customer) {
    if (!empty($customer['avatar'])) {
        if (str_starts_with($customer['avatar'], 'http://') || str_starts_with($customer['avatar'], 'https://')) {
            return $customer['avatar'];
        }
        return SITE_URL . '/uploads/avatars/' . ltrim($customer['avatar'], '/');
    }
    return generateDefaultAvatar($customer['full_name'] ?? 'User');
}

function normalizeVietnameseText(string $text): string {
    $text = strtr(mb_strtolower($text, 'UTF-8'), ['đ' => 'd']);
    return preg_replace(
        ['/[àáạảãâầấậẩẫăằắặẳẵ]/u', '/[èéẹẻẽêềếệểễ]/u', '/[ìíịỉĩ]/u',
         '/[òóọỏõôồốộổỗơờớợởỡ]/u', '/[ùúụủũưừứựửữ]/u', '/[ỳýỵỷỹ]/u'],
        ['a', 'e', 'i', 'o', 'u', 'y'],
        $text
    );
}

function slugifyText(string $text, string $fallback = 'item'): string {
    return trim(preg_replace('/[^a-z0-9]+/', '-', normalizeVietnameseText($text)), '-') ?: $fallback;
}

function recordCashPayment(PDO $pdo, int $appointmentId, float $amount): void {
    $pdo->prepare("UPDATE payments SET status = 'failed' WHERE appointment_id = ? AND status = 'pending'")
        ->execute([$appointmentId]);
    if ($amount > 0) {
        $pdo->prepare("INSERT INTO payments (appointment_id, amount, method, transaction_code, status, paid_at)
            VALUES (?, ?, 'cash', ?, 'success', NOW())")
            ->execute([$appointmentId, $amount, 'CASH-' . $appointmentId . '-' . date('YmdHis')]);
    }
    $pdo->prepare("UPDATE appointments SET payment_status = 'paid',
        status = CASE WHEN status = 'pending' THEN 'confirmed' ELSE status END
        WHERE id = ?")->execute([$appointmentId]);
}

/**
 * Hệ thống xếp hạng thành viên & ưu đãi theo cấp bậc.
 */
function membershipTiers(): array {
    return [
        'member' => [
            'code'             => 'member',
            'level'            => 1,
            'name'             => 'Thành viên Mới',
            'short_name'       => 'Lv.1 · Mới',
            'min_spent'        => 0,
            'discount_percent' => 0,
            'tagline'          => 'Bắt đầu hành trình chăm sóc',
            'perks'            => [
                'Tích lũy chi tiêu tự động sau mỗi lần thanh toán',
                'Lưu hồ sơ da, dị ứng và lực tay ưa thích',
                'Đặt lịch online 24/7, đổi/hủy miễn phí trước 4 giờ',
            ],
        ],
        'silver' => [
            'code'             => 'silver',
            'level'            => 2,
            'name'             => 'Lotus Silver',
            'short_name'       => 'Lv.2 · Silver',
            'min_spent'        => 2000000,
            'discount_percent' => 5,
            'tagline'          => 'Dành cho khách ghé định kỳ',
            'perks'            => [
                'Giảm tự động 5% mọi dịch vụ khi đặt lịch',
                'Cộng dồn với mã giảm giá & thẻ quà tặng',
                'Ưu tiên chọn chuyên viên quen theo hồ sơ',
                'Quà sinh nhật: tặng 1 lần đắp mặt nạ dưỡng ẩm',
            ],
        ],
        'gold' => [
            'code'             => 'gold',
            'level'            => 3,
            'name'             => 'Lotus Gold',
            'short_name'       => 'Lv.3 · Gold',
            'min_spent'        => 5000000,
            'discount_percent' => 10,
            'featured'         => true,
            'tagline'          => 'Được yêu thích nhất',
            'perks'            => [
                'Giảm tự động 10% mọi dịch vụ khi đặt lịch',
                'Cộng dồn với mã giảm giá & thẻ quà tặng',
                'Ưu tiên giữ phòng giờ vàng cuối tuần',
                'Trà sen thượng hạng & phòng riêng chuẩn bị trước 15 phút',
                'Hỗ trợ đổi lịch linh hoạt qua hotline ưu tiên',
            ],
        ],
        'vip' => [
            'code'             => 'vip',
            'level'            => 4,
            'name'             => 'Lotus Private VIP',
            'short_name'       => 'Lv.4 · Private VIP',
            'min_spent'        => 12000000,
            'discount_percent' => 15,
            'tagline'          => 'Đặc quyền concierge cao cấp',
            'perks'            => [
                'Giảm tự động 15% toàn bộ menu dịch vụ',
                'Cộng dồn với mã giảm giá & thẻ quà tặng',
                'Ưu tiên cao nhất mọi khung giờ & phòng Couple',
                'Liệu trình cá nhân hóa theo hồ sơ da chuyên sâu',
                'Đường dây concierge chăm sóc riêng 24/7',
            ],
        ],
    ];
}

function getMembershipTierConfig(string $code): array {
    $tiers = membershipTiers();
    return $tiers[$code] ?? $tiers['member'];
}

function calculateMemberDiscount(float $orderAmount, int $discountPercent): float {
    if ($orderAmount <= 0 || $discountPercent <= 0) {
        return 0.0;
    }
    $discount = round($orderAmount * ($discountPercent / 100), -3);
    return min($orderAmount, max(0.0, $discount));
}

function getCustomerTotalSpent(PDO $pdo, int $customerId): float {
    $spent = 0.0;
    try {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(COALESCE(a.final_price, s.price)), 0)
            FROM appointments a
            JOIN services s ON s.id = a.service_id
            WHERE a.customer_id = ? AND a.payment_status = 'paid' AND a.status != 'cancelled'");
        $stmt->execute([$customerId]);
        $spent += (float) $stmt->fetchColumn();

        $pStmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount), 0)
            FROM customer_packages
            WHERE customer_id = ? AND payment_status = 'paid' AND status != 'cancelled'");
        $pStmt->execute([$customerId]);
        $spent += (float) $pStmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('getCustomerTotalSpent: ' . $e->getMessage());
    }
    return max(0.0, $spent);
}

function resolveMembershipTierCode(float $totalSpent, ?string $savedTier = null): string {
    $tiers = membershipTiers();
    $earned = 'member';
    foreach ($tiers as $code => $cfg) {
        if ($totalSpent >= $cfg['min_spent']) {
            $earned = $code;
        }
    }
    if ($savedTier && isset($tiers[$savedTier]) && $tiers[$savedTier]['level'] > $tiers[$earned]['level']) {
        return $savedTier;
    }
    return $earned;
}

function getCustomerMembershipInfo(PDO $pdo, int $customerId, ?string $savedTier = null): array {
    $tiers = membershipTiers();
    if ($savedTier === null) {
        try {
            $stmt = $pdo->prepare("SELECT membership_tier FROM customers WHERE id = ? LIMIT 1");
            $stmt->execute([$customerId]);
            $val = $stmt->fetchColumn();
            $savedTier = is_string($val) ? $val : 'member';
        } catch (PDOException $e) {
            $savedTier = 'member';
        }
    }

    $totalSpent = getCustomerTotalSpent($pdo, $customerId);
    $tierCode = resolveMembershipTierCode($totalSpent, $savedTier);

    if ($tierCode !== $savedTier) {
        try {
            $pdo->prepare("UPDATE customers SET membership_tier = ? WHERE id = ?")
                ->execute([$tierCode, $customerId]);
        } catch (PDOException $e) {
            // Cột chưa tồn tại trên DB cũ: bỏ qua an toàn
        }
    }

    $current = $tiers[$tierCode];
    $ordered = array_values($tiers);
    $nextTier = null;
    foreach ($ordered as $idx => $t) {
        if ($t['code'] === $tierCode && isset($ordered[$idx + 1])) {
            $nextTier = $ordered[$idx + 1];
            break;
        }
    }

    $amountToNext = $nextTier ? max(0.0, (float) $nextTier['min_spent'] - $totalSpent) : 0.0;
    if ($nextTier) {
        $span = max(1, $nextTier['min_spent'] - $current['min_spent']);
        $progress = (int) min(100, max(0, round((($totalSpent - $current['min_spent']) / $span) * 100)));
    } else {
        $progress = 100;
    }

    return [
        'code'             => $current['code'],
        'level'            => $current['level'],
        'name'             => $current['name'],
        'short_name'       => $current['short_name'],
        'discount_percent' => $current['discount_percent'],
        'tagline'          => $current['tagline'],
        'perks'            => $current['perks'],
        'total_spent'      => $totalSpent,
        'next_tier'        => $nextTier,
        'amount_to_next'   => $amountToNext,
        'progress_percent' => $progress,
    ];
}
