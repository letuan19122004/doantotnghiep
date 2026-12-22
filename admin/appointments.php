<?php
require_once __DIR__ . '/../config/config.php';
requireAdminLogin();
$pageTitle = 'Lịch hẹn';

$statuses = ['pending', 'confirmed', 'completed', 'cancelled'];
$today = date('Y-m-d');
$selectedDate = parseAppointmentDate($_GET['date'] ?? '') ?? new DateTimeImmutable($today);
$view = ($_GET['view'] ?? '') === 'week' ? 'week' : 'day';
$filterStatus = $_GET['status'] ?? '';
if (!in_array($filterStatus, $statuses, true)) {
    $filterStatus = '';
}
$filterStaff = max(0, (int) ($_GET['staff_id'] ?? 0));
$searchCustomer = trim((string) ($_GET['q'] ?? ''));
$days = $view === 'week' ? 7 : 1;
$start = $view === 'week' ? $selectedDate->modify('monday this week') : $selectedDate;
$end = $start->modify('+' . ($days - 1) . ' days');
$filters = ['view' => $view, 'date' => $selectedDate->format('Y-m-d'), 'status' => $filterStatus, 'staff_id' => $filterStaff, 'q' => $searchCustomer];
$calendarUrl = static function (array $changes = []) use ($filters): string {
    return SITE_URL . '/admin/appointments.php?' . http_build_query(array_replace($filters, $changes));
};

$_SESSION['appointment_csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['appointment_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
    }

    $action = $_POST['action'] ?? '';

    // 1. Tạo lịch hẹn hộ khách gọi điện / đến quầy (Walk-in & Hotline)
    if ($action === 'create_walkin') {
        $phone = trim((string) ($_POST['walkin_phone'] ?? ''));
        $fullName = trim((string) ($_POST['walkin_name'] ?? ''));
        $serviceId = (int) ($_POST['walkin_service_id'] ?? 0);
        $rawStaff = trim((string) ($_POST['walkin_staff_id'] ?? ''));
        $isAutoStaff = $rawStaff === 'auto';
        $wStaffId = $isAutoStaff ? 0 : (int) $rawStaff;
        $wDate = trim((string) ($_POST['walkin_date'] ?? ''));
        $wTime = trim((string) ($_POST['walkin_time'] ?? ''));
        $wNote = trim((string) ($_POST['walkin_note'] ?? ''));
        $wPromo = strtoupper(trim((string) ($_POST['walkin_promo'] ?? '')));
        $wPaidNow = !empty($_POST['walkin_paid_now']);

        if (!preg_match('/^0\d{9,10}$/', $phone) || $fullName === '' || !$serviceId || (!$isAutoStaff && !$wStaffId)
            || !parseAppointmentDate($wDate) || !preg_match('/^\d{2}:\d{2}$/D', $wTime)) {
            $_SESSION['appointment_feedback'] = ['Vui lòng nhập đầy đủ SĐT (0..., 10–11 số), họ tên, dịch vụ, chuyên viên, ngày và giờ.', false];
            redirect($calendarUrl());
        }

        $pdo->beginTransaction();
        try {
            $svcStmt = $pdo->prepare("SELECT * FROM services WHERE id = ? AND status = 'active'");
            $svcStmt->execute([$serviceId]);
            $svc = $svcStmt->fetch();
            if (!$svc) {
                throw new DomainException('Dịch vụ không tồn tại hoặc đang ngừng.');
            }

            // Tìm khách theo SĐT hoặc tạo hồ sơ khách walk-in mới
            $cStmt = $pdo->prepare("SELECT id, status FROM customers WHERE phone = ? ORDER BY id ASC LIMIT 1");
            $cStmt->execute([$phone]);
            $cust = $cStmt->fetch();
            if ($cust) {
                if ($cust['status'] === 'blocked') {
                    throw new DomainException('Tài khoản khách hàng này đang bị khóa.');
                }
                $wCustomerId = (int) $cust['id'];
            } else {
                $insCust = $pdo->prepare("INSERT INTO customers (full_name, email, phone, password, status) VALUES (?, NULL, ?, NULL, 'active')");
                $insCust->execute([$fullName, $phone]);
                $wCustomerId = (int) $pdo->lastInsertId();
            }

            if ($isAutoStaff) {
                $picked = pickBestAvailableStaff($pdo, $serviceId, $wDate, $wTime, (int) $svc['duration_minutes']);
                if (!$picked) {
                    throw new DomainException('Khung giờ này hiện không còn chuyên viên trống.');
                }
                $wStaffId = (int) $picked['id'];
            } else {
                $staffOk = lockAppointmentStaff($pdo, $wStaffId);
                $stCheck = $pdo->prepare("SELECT 1 FROM staff st JOIN staff_services ss ON ss.staff_id = st.id
                    WHERE st.id = ? AND ss.service_id = ? AND st.status = 'active'");
                $stCheck->execute([$wStaffId, $serviceId]);
                if (!$staffOk || !$stCheck->fetchColumn()) {
                    throw new DomainException('Chuyên viên không nhận dịch vụ này.');
                }
                if (!in_array($wTime, getAvailableSlots($pdo, $wStaffId, $wDate, (int) $svc['duration_minutes']), true)) {
                    throw new DomainException('Khung giờ này không còn trống hoặc nằm ngoài lịch làm việc.');
                }
            }

            $origPrice = (float) $svc['price'];
            $discountAmt = 0.0;
            $finalPrice = $origPrice;
            $vCode = null;
            $gCode = null;

            if ($wPromo !== '') {
                $promo = evaluatePromoCode($pdo, $wPromo, $origPrice, true);
                if (!$promo['valid']) {
                    throw new DomainException($promo['error']);
                }
                $discountAmt = $promo['discount'];
                $finalPrice = $promo['final_price'];
                if ($promo['type'] === 'voucher') {
                    $vCode = $promo['code'];
                } else {
                    $gCode = $promo['code'];
                }
                consumePromoCode($pdo, $promo);
            }

            $payStatus = ($wPaidNow || $finalPrice <= 0) ? 'paid' : 'unpaid';
            $insApp = $pdo->prepare("INSERT INTO appointments
                (customer_id, service_id, staff_id, appointment_date, appointment_time, duration_minutes,
                 original_price, discount_amount, final_price, voucher_code, gift_card_code, booking_source,
                 note, status, payment_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'walk_in', ?, 'confirmed', ?)");
            $insApp->execute([
                $wCustomerId, $serviceId, $wStaffId, $wDate, $wTime, (int) $svc['duration_minutes'],
                $origPrice, $discountAmt, $finalPrice, $vCode, $gCode,
                $wNote, $payStatus,
            ]);
            $newAppId = (int) $pdo->lastInsertId();

            if ($wPaidNow && $finalPrice > 0) {
                $pdo->prepare("INSERT INTO payments (appointment_id, amount, method, transaction_code, status, paid_at)
                    VALUES (?, ?, 'cash', ?, 'success', NOW())")
                    ->execute([$newAppId, $finalPrice, 'CASH-' . $newAppId . '-' . date('YmdHis')]);
            }

            $pdo->commit();
            $_SESSION['appointment_feedback'] = ['Đã tạo lịch hẹn #' . $newAppId . ' cho khách ' . $fullName . '.', true];
            redirect($calendarUrl(['date' => $wDate]));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $msg = $e instanceof DomainException ? $e->getMessage() : 'Không thể tạo lịch hẹn.';
            if (!$e instanceof DomainException) error_log('Admin walkin booking: ' . $e->getMessage());
            $_SESSION['appointment_feedback'] = [$msg, false];
            redirect($calendarUrl());
        }
    }

    // 2. Cập nhật lịch hẹn hiện có
    $id = (int) ($_POST['appointment_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $newDate = (string) ($_POST['new_date'] ?? '');
    $newTime = (string) ($_POST['new_time'] ?? '');
    $stmt = $pdo->prepare('SELECT staff_id FROM appointments WHERE id = ?');
    $stmt->execute([$id]);
    $staffId = $stmt->fetchColumn();
    $feedback = 'Lịch hẹn không còn tồn tại.';
    $success = false;
    $destination = [];

    if ($staffId !== false) {
        try {
            $pdo->beginTransaction();
            if ($staffId !== null) {
                lockAppointmentStaff($pdo, (int) $staffId);
            }
            $stmt = $pdo->prepare('SELECT * FROM appointments WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $appointment = $stmt->fetch();
            if (!$appointment) {
                $feedback = 'Lịch hẹn không còn tồn tại.';
            } elseif ($action === 'reschedule') {
                if (!in_array($appointment['status'], ['pending', 'confirmed'], true) || !$staffId) {
                    $feedback = 'Chỉ có thể dời lịch đang chờ hoặc đã xác nhận và có chuyên viên.';
                } elseif (!in_array($newTime, getAvailableSlots($pdo, $staffId, $newDate, $appointment['duration_minutes'], $id), true)) {
                    $feedback = 'Giờ mới đã qua, nằm ngoài ca làm hoặc trùng lịch. Hãy chọn khung giờ khác.';
                } else {
                    if ($newDate !== $appointment['appointment_date'] || $newTime !== substr($appointment['appointment_time'], 0, 5)) {
                        $pdo->prepare('UPDATE appointments SET appointment_date = ?, appointment_time = ?, reminder_sent = 0 WHERE id = ?')
                            ->execute([$newDate, $newTime, $id]);
                    }
                    $destination = ['date' => $newDate];
                    $feedback = 'Đã dời lịch hẹn.';
                    $success = true;
                }
            } elseif ($action === 'status' && in_array($status, $statuses, true)) {
                $restoring = $appointment['status'] === 'cancelled' && $status !== 'cancelled';
                if ($restoring && (!$staffId || !in_array(substr($appointment['appointment_time'], 0, 5),
                    getAvailableSlots($pdo, $staffId, $appointment['appointment_date'], $appointment['duration_minutes'], $id), true))) {
                    $feedback = 'Không thể mở lại vì khung giờ cũ không còn khả dụng.';
                } else {
                    $pdo->prepare('UPDATE appointments SET status = ? WHERE id = ?')->execute([$status, $id]);
                    if ($status === 'cancelled' && $appointment['status'] !== 'cancelled') {
                        $pdo->prepare("UPDATE payments SET status = 'failed' WHERE appointment_id = ? AND status = 'pending'")->execute([$id]);
                        if (!empty($appointment['customer_package_id'])) {
                            $pdo->prepare("UPDATE customer_packages SET remaining_sessions = remaining_sessions + 1, status = 'active' WHERE id = ?")
                                ->execute([(int) $appointment['customer_package_id']]);
                        }
                    }
                    if ($filterStatus && $filterStatus !== $status) {
                        $destination = ['status' => ''];
                    }
                    $feedback = 'Đã cập nhật trạng thái lịch hẹn.';
                    $success = true;
                }
            } elseif ($action === 'mark_paid') {
                if ($appointment['status'] === 'cancelled') {
                    $feedback = 'Không thể thu tiền cho lịch hẹn đã hủy.';
                } elseif ($appointment['payment_status'] === 'paid') {
                    $feedback = 'Lịch hẹn này đã được thanh toán trước đó.';
                } else {
                    $priceStmt = $pdo->prepare('SELECT price FROM services WHERE id = ?');
                    $priceStmt->execute([$appointment['service_id']]);
                    $servicePrice = (float) ($priceStmt->fetchColumn() ?: 0);
                    $amount = appointmentFinalPrice([
                        'final_price' => $appointment['final_price'],
                        'price' => $servicePrice,
                    ]);

                    recordCashPayment($pdo, $id, $amount);
                    $feedback = 'Đã ghi nhận thanh toán tiền mặt.';
                    $success = true;
                }
            } else {
                $feedback = 'Thao tác không hợp lệ.';
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin appointment update: ' . $error->getMessage());
            $feedback = 'Không thể lưu thay đổi. Vui lòng thử lại.';
        }
    }

    $_SESSION['appointment_feedback'] = [$feedback, $success];
    redirect($calendarUrl($success ? $destination : []));
}

$feedback = $_SESSION['appointment_feedback'] ?? null;
unset($_SESSION['appointment_feedback']);

$activeServices = $pdo->query("SELECT id, name, duration_minutes, price FROM services WHERE status = 'active' ORDER BY name")->fetchAll();
$staff = $pdo->query("SELECT id, full_name, status FROM staff ORDER BY full_name")->fetchAll();
$stmt = $pdo->prepare("SELECT a.*, c.full_name AS customer_name, c.phone, c.care_notes, s.name AS service_name, s.price AS service_price
    FROM appointments a
    JOIN customers c ON c.id = a.customer_id
    JOIN services s ON s.id = a.service_id
    WHERE a.appointment_date BETWEEN ? AND ?
    ORDER BY a.appointment_date, a.appointment_time, a.id");
$stmt->execute([$start->format('Y-m-d'), $end->format('Y-m-d')]);
$calendar = [];
foreach ($stmt->fetchAll() as $appointment) {
    $calendar[(int) $appointment['staff_id']][$appointment['appointment_date']][] = $appointment;
}
$shifts = [];
foreach ($pdo->query('SELECT staff_id, weekday, start_time, end_time FROM staff_schedule ORDER BY start_time')->fetchAll() as $shift) {
    $shifts[$shift['staff_id']][$shift['weekday']][] = $shift;
}

function calendarFreeRanges(string $day, array $shifts, array $appointments): array {
    $ranges = [];
    foreach ($shifts as $shift) {
        $cursor = max(time(), strtotime($day . ' ' . $shift['start_time']));
        $shiftEnd = strtotime($day . ' ' . $shift['end_time']);
        foreach ($appointments as $appointment) {
            if ($appointment['status'] === 'cancelled') continue;
            $start = strtotime($day . ' ' . $appointment['appointment_time']);
            if ($start >= $shiftEnd) break;
            if ($start > $cursor) {
                $ranges[] = date('H:i', $cursor) . '–' . date('H:i', $start);
            }
            $cursor = max($cursor, $start + $appointment['duration_minutes'] * 60);
        }
        if ($cursor < $shiftEnd) {
            $ranges[] = date('H:i', $cursor) . '–' . date('H:i', $shiftEnd);
        }
    }
    return $ranges;
}
if (isset($calendar[0])) {
    $staff[] = ['id' => 0, 'full_name' => 'Chưa có chuyên viên', 'status' => 'active'];
}
$visibleStaff = array_filter($staff, static function ($person) use ($filterStaff, $calendar) {
    return $filterStaff
        ? (int) $person['id'] === $filterStaff
        : $person['status'] === 'active' || isset($calendar[$person['id']]);
});

require_once __DIR__ . '/includes/admin_layout_top.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px">
    <h1 style="margin:0">Quản lý lịch hẹn</h1>
    <button type="button" class="btn-primary" onclick="const box=document.getElementById('walkin-box'); box.style.display=box.style.display==='none'?'block':'none';">+ Tạo lịch hẹn (Khách gọi / Walk-in)</button>
</div>

<?php if ($feedback): ?>
    <div role="status" class="alert <?= $feedback[1] ? 'alert-success' : 'alert-error' ?>"><?= clean($feedback[0]) ?></div>
<?php endif; ?>

<div id="walkin-box" class="card" style="display:none;margin-bottom:20px">
    <h3>Tạo lịch hẹn cho khách gọi điện / đến quầy</h3>
    <form method="post" id="walkin-form">
        <input type="hidden" name="csrf" value="<?= $_SESSION['appointment_csrf'] ?>">
        <input type="hidden" name="action" value="create_walkin">
        <div class="form-row">
            <div>
                <label>Số điện thoại khách <span style="color:var(--error)">*</span></label>
                <input type="tel" name="walkin_phone" required pattern="0[0-9]{9,10}" maxlength="11" placeholder="0912345678">
            </div>
            <div>
                <label>Họ tên khách <span style="color:var(--error)">*</span></label>
                <input type="text" name="walkin_name" required placeholder="Tên khách hàng">
            </div>
            <div>
                <label>Dịch vụ <span style="color:var(--error)">*</span></label>
                <select name="walkin_service_id" id="walkin-service" required onchange="loadWalkinStaff()">
                    <option value="">— Chọn dịch vụ —</option>
                    <?php foreach ($activeServices as $sv): ?>
                        <option value="<?= (int) $sv['id'] ?>"><?= clean($sv['name']) ?> — <?= formatMoney($sv['price']) ?> (<?= (int) $sv['duration_minutes'] ?>')</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label>Chuyên viên <span style="color:var(--error)">*</span></label>
                <select name="walkin_staff_id" id="walkin-staff" required onchange="loadWalkinSlots()">
                    <option value="">— Chọn dịch vụ trước —</option>
                </select>
            </div>
            <div>
                <label>Ngày hẹn <span style="color:var(--error)">*</span></label>
                <input type="date" name="walkin_date" id="walkin-date" min="<?= $today ?>" value="<?= max($today, $filters['date']) ?>" required onchange="loadWalkinSlots()">
            </div>
            <div>
                <label>Giờ trống <span style="color:var(--error)">*</span></label>
                <select name="walkin_time" id="walkin-time" required>
                    <option value="">— Chọn chuyên viên &amp; ngày —</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label>Mã giảm giá / Thẻ quà (nếu có)</label>
                <input type="text" name="walkin_promo" placeholder="LOTUS10 hoặc GIFT-..." style="text-transform:uppercase">
            </div>
            <div style="flex:2">
                <label>Ghi chú buổi hẹn</label>
                <input type="text" name="walkin_note" placeholder="Yêu cầu của khách...">
            </div>
        </div>
        <div style="margin-top:12px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
            <label class="staff-check-item">
                <input type="checkbox" name="walkin_paid_now" value="1">
                <span>Đã thu tiền mặt ngay tại quầy</span>
            </label>
            <button type="submit" class="btn-primary">Lưu lịch hẹn</button>
        </div>
    </form>
</div>

<form method="get" class="filter-bar">
    <div>
        <label for="calendar-view">Chế độ xem</label>
        <select id="calendar-view" name="view">
            <option value="day" <?= $view === 'day' ? 'selected' : '' ?>>Ngày</option>
            <option value="week" <?= $view === 'week' ? 'selected' : '' ?>>Tuần</option>
        </select>
    </div>
    <div><label for="calendar-date">Ngày</label><input id="calendar-date" type="date" name="date" value="<?= $filters['date'] ?>" required></div>
    <div>
        <label for="calendar-staff">Chuyên viên</label>
        <select id="calendar-staff" name="staff_id">
            <option value="0">Tất cả</option>
            <?php foreach ($staff as $person): ?>
                <?php if (!(int) $person['id']) continue; ?>
                <option value="<?= (int) $person['id'] ?>" <?= $filterStaff === (int) $person['id'] ? 'selected' : '' ?>><?= clean($person['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="calendar-status">Trạng thái</label>
        <select id="calendar-status" name="status">
            <option value="">Tất cả</option>
            <?php foreach ($statuses as $status): ?>
                <option value="<?= $status ?>" <?= $filterStatus === $status ? 'selected' : '' ?>><?= statusLabel($status) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="calendar-q">Tìm khách / SĐT</label>
        <input id="calendar-q" type="text" name="q" placeholder="Tên hoặc SĐT..." value="<?= clean($searchCustomer) ?>">
    </div>
    <div><button type="submit" class="btn-primary">Xem lịch</button></div>
</form>

<nav class="appointment-navigation" aria-label="Điều hướng lịch">
    <a class="btn-secondary" href="<?= clean($calendarUrl(['date' => $start->modify("-$days days")->format('Y-m-d')])) ?>">← <?= $view === 'week' ? 'Tuần trước' : 'Ngày trước' ?></a>
    <a class="btn-secondary" href="<?= clean($calendarUrl(['date' => $today])) ?>">Hôm nay</a>
    <a class="btn-secondary" href="<?= clean($calendarUrl(['date' => $start->modify("+$days days")->format('Y-m-d')])) ?>"><?= $view === 'week' ? 'Tuần sau' : 'Ngày sau' ?> →</a>
    <span class="appointment-nav-spacer" aria-hidden="true"></span>
    <a class="btn-small <?= $filterStatus === '' ? 'btn-primary' : 'btn-secondary' ?>" href="<?= clean($calendarUrl(['status' => ''])) ?>">Tất cả</a>
    <a class="btn-small <?= $filterStatus === 'pending' ? 'btn-primary' : 'btn-secondary' ?>" href="<?= clean($calendarUrl(['status' => 'pending'])) ?>">Chờ xác nhận</a>
    <a class="btn-small <?= $filterStatus === 'confirmed' ? 'btn-primary' : 'btn-secondary' ?>" href="<?= clean($calendarUrl(['status' => 'confirmed'])) ?>">Đã xác nhận</a>
    <a class="btn-small <?= $filterStatus === 'completed' ? 'btn-primary' : 'btn-secondary' ?>" href="<?= clean($calendarUrl(['status' => 'completed'])) ?>">Hoàn thành</a>
</nav>

<div class="appointment-calendar">
    <table class="data-table">
        <thead><tr>
            <th scope="col">Chuyên viên</th>
            <?php for ($offset = 0; $offset < $days; $offset++): ?>
                <?php $columnDate = $start->modify("+$offset days"); ?>
                <th scope="col"><?= ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'][(int) $columnDate->format('w')] ?> · <?= $columnDate->format('d/m/Y') ?></th>
            <?php endfor; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($visibleStaff as $person): ?>
            <tr>
                <th scope="row"><?= clean($person['full_name']) ?></th>
                <?php for ($offset = 0; $offset < $days; $offset++): ?>
                    <?php
                    $columnDate = $start->modify("+$offset days");
                    $day = $columnDate->format('Y-m-d');
                    $shift = $shifts[$person['id']][$columnDate->format('w')] ?? [];
                    $appointments = $calendar[$person['id']][$day] ?? [];
                    $shiftLabels = array_map(static fn ($item) => substr($item['start_time'], 0, 5) . '–' . substr($item['end_time'], 0, 5), $shift);
                    $freeRanges = $day >= $today ? calendarFreeRanges($day, $shift, $appointments) : [];
                    if ($filterStatus) {
                        $appointments = array_filter($appointments, static fn ($item) => $item['status'] === $filterStatus);
                    }
                    if ($searchCustomer !== '') {
                        $needle = mb_strtolower($searchCustomer);
                        $appointments = array_filter($appointments, static function ($item) use ($needle) {
                            return str_contains(mb_strtolower($item['customer_name']), $needle)
                                || str_contains(mb_strtolower((string) $item['phone']), $needle);
                        });
                    }
                    ?>
                    <td>
                        <small><?= $shiftLabels ? 'Ca ' . clean(implode(', ', $shiftLabels)) : 'Chưa có ca' ?></small>
                        <?php if ($shift && $day >= $today): ?>
                            <div><small><?= $freeRanges ? 'Trống ' . clean(implode(', ', $freeRanges)) : 'Không còn khoảng trống' ?></small></div>
                        <?php endif; ?>
                        <?php if (!$appointments): ?><p class="appointment-empty">Không có lịch<?= $filterStatus ? ' phù hợp' : '' ?>.</p><?php endif; ?>
                        <?php foreach ($appointments as $appointment): ?>
                            <?php
                            $time = substr($appointment['appointment_time'], 0, 5);
                            $endTime = date('H:i', strtotime($day . ' ' . $time) + $appointment['duration_minutes'] * 60);
                            $id = (int) $appointment['id'];
                            $payAmount = appointmentFinalPrice([
                                'final_price' => $appointment['final_price'],
                                'price' => $appointment['service_price'],
                            ]);
                            ?>
                            <article class="appointment-card appointment-card--<?= clean($appointment['status']) ?>">
                                <strong><?= $time ?>–<?= $endTime ?> · <?= clean($appointment['customer_name']) ?></strong>
                                <div><?= clean($appointment['service_name']) ?> · <?= clean($appointment['phone']) ?></div>
                                <div style="font-size:12px;color:#5b6875;margin:2px 0 6px">
                                    <?= formatMoney($payAmount) ?>
                                    <?= $appointment['booking_source'] === 'walk_in' ? ' · Tại quầy/Hotline' : '' ?>
                                    <?= $appointment['customer_package_id'] ? ' · Dùng gói' : '' ?>
                                </div>
                                <?php if (!empty($appointment['care_notes'])): ?>
                                    <div style="font-size:12px;background:#fef3c7;color:#92400e;padding:4px 8px;border-radius:6px;margin-bottom:6px">
                                        Lưu ý da/lực: <?= clean($appointment['care_notes']) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($appointment['note'])): ?>
                                    <div style="font-size:12px;color:#475569;margin-bottom:6px">Ghi chú: <?= clean($appointment['note']) ?></div>
                                <?php endif; ?>
                                <span class="badge badge-<?= clean($appointment['status']) ?>"><?= statusLabel($appointment['status']) ?></span>
                                <span class="badge badge-<?= clean($appointment['payment_status']) ?>"><?= statusLabel($appointment['payment_status']) ?></span>
                                <?php if ($appointment['status'] === 'pending'): ?>
                                    <form method="post">
                                        <input type="hidden" name="csrf" value="<?= $_SESSION['appointment_csrf'] ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $id ?>">
                                        <input type="hidden" name="status" value="confirmed">
                                        <button name="action" value="status" class="btn-small btn-primary">Xác nhận</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($appointment['payment_status'] === 'unpaid' && $appointment['status'] !== 'cancelled'): ?>
                                    <form method="post" onsubmit="return confirm('Xác nhận khách đã thanh toán tiền mặt <?= formatMoney($payAmount) ?>?');">
                                        <input type="hidden" name="csrf" value="<?= $_SESSION['appointment_csrf'] ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $id ?>">
                                        <button name="action" value="mark_paid" class="btn-small btn-secondary">Thu tiền mặt</button>
                                    </form>
                                <?php elseif ($appointment['payment_status'] === 'paid'): ?>
                                    <div style="margin-top:6px"><a href="<?= SITE_URL ?>/thanhtoan/hoadon.php?appointment_id=<?= $id ?>" target="_blank" class="btn-small btn-secondary">In hóa đơn</a></div>
                                <?php endif; ?>
                                <details>
                                    <summary>Cập nhật lịch #<?= $id ?></summary>
                                    <form method="post">
                                        <input type="hidden" name="csrf" value="<?= $_SESSION['appointment_csrf'] ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $id ?>">
                                        <label>Trạng thái
                                            <select name="status">
                                                <?php foreach ($statuses as $status): ?>
                                                    <option value="<?= $status ?>" <?= $appointment['status'] === $status ? 'selected' : '' ?>><?= statusLabel($status) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                        <button name="action" value="status" class="btn-small btn-secondary">Lưu trạng thái</button>
                                    </form>
                                    <?php if ($appointment['staff_id'] && in_array($appointment['status'], ['pending', 'confirmed'], true)): ?>
                                        <form method="post">
                                            <input type="hidden" name="csrf" value="<?= $_SESSION['appointment_csrf'] ?>">
                                            <input type="hidden" name="appointment_id" value="<?= $id ?>">
                                            <label>Ngày mới <input type="date" name="new_date" min="<?= $today ?>" value="<?= max($today, $day) ?>" required></label>
                                            <label>Giờ mới <input type="time" name="new_time" value="<?= $time ?>" required></label>
                                            <button name="action" value="reschedule" class="btn-small btn-secondary">Dời lịch</button>
                                        </form>
                                    <?php endif; ?>
                                </details>
                            </article>
                        <?php endforeach; ?>
                    </td>
                <?php endfor; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (!$visibleStaff): ?><tr><td colspan="<?= $days + 1 ?>">Không có chuyên viên phù hợp.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<script>
const ADMIN_SITE_URL = <?= json_encode(SITE_URL) ?>;
async function loadWalkinStaff() {
    const svc = document.getElementById('walkin-service').value;
    const stSelect = document.getElementById('walkin-staff');
    const timeSelect = document.getElementById('walkin-time');
    timeSelect.innerHTML = '<option value="">— Chọn chuyên viên & ngày —</option>';
    if (!svc) {
        stSelect.innerHTML = '<option value="">— Chọn dịch vụ trước —</option>';
        return;
    }
    stSelect.innerHTML = '<option value="">Đang tải...</option>';
    const res = await fetch(ADMIN_SITE_URL + '/api/get_staff.php?service_id=' + encodeURIComponent(svc));
    const data = await res.json();
    stSelect.innerHTML = '';
    if (!data.staff || !data.staff.length) {
        stSelect.add(new Option('Chưa có chuyên viên', ''));
        return;
    }
    stSelect.add(new Option('Tự chọn chuyên viên rảnh', 'auto'));
    data.staff.forEach(p => stSelect.add(new Option(p.full_name, p.id)));
    loadWalkinSlots();
}
async function loadWalkinSlots() {
    const svc = document.getElementById('walkin-service').value;
    const st = document.getElementById('walkin-staff').value;
    const dt = document.getElementById('walkin-date').value;
    const timeSelect = document.getElementById('walkin-time');
    if (!svc || !st || !dt) return;
    timeSelect.innerHTML = '<option value="">Đang tải giờ trống...</option>';
    const qs = new URLSearchParams({service_id: svc, staff_id: st, date: dt});
    const res = await fetch(ADMIN_SITE_URL + '/api/check_availability.php?' + qs);
    const data = await res.json();
    timeSelect.innerHTML = '';
    if (!data.slots || !data.slots.length) {
        timeSelect.add(new Option('Không còn giờ trống', ''));
        return;
    }
    data.slots.forEach(slot => timeSelect.add(new Option(slot, slot)));
}
</script>
<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
