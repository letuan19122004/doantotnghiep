<?php
require_once __DIR__ . '/../config/config.php';
requireSuperAdmin();
$pageTitle = 'Nhân viên & Ca làm';

$weekdays = [1 => 'Thứ 2', 2 => 'Thứ 3', 3 => 'Thứ 4', 4 => 'Thứ 5', 5 => 'Thứ 6', 6 => 'Thứ 7', 0 => 'Chủ nhật'];
$error = '';
$success = $_SESSION['staff_feedback'] ?? '';
unset($_SESSION['staff_feedback']);
$editStaff = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
    } elseif (isset($_POST['delete_id'])) {
        $pdo->prepare("DELETE FROM staff WHERE id = ?")->execute([(int) $_POST['delete_id']]);
        $_SESSION['staff_feedback'] = 'Đã xóa nhân viên.';
        redirect(SITE_URL . '/admin/staff.php');
    } elseif (isset($_POST['timeoff_action'])) {
        if ($_POST['timeoff_action'] === 'delete') {
            $offId = (int) ($_POST['off_id'] ?? 0);
            $pdo->prepare("DELETE FROM staff_time_off WHERE id = ?")->execute([$offId]);
            $_SESSION['staff_feedback'] = 'Đã xóa lịch nghỉ.';
            redirect(SITE_URL . '/admin/staff.php');
        } else {
            $offStaffId = (int) ($_POST['off_staff_id'] ?? 0) ?: null;
            $offDate = trim((string) ($_POST['off_date'] ?? ''));
            $offFullDay = !empty($_POST['off_full_day']);
            $offStart = trim((string) ($_POST['off_start'] ?? ''));
            $offEnd = trim((string) ($_POST['off_end'] ?? ''));
            $offReason = trim((string) ($_POST['off_reason'] ?? ''));

            if (!parseAppointmentDate($offDate)) {
                $error = 'Vui lòng chọn ngày nghỉ hợp lệ.';
            } elseif (!$offFullDay && (!preg_match('/^\d{2}:\d{2}$/', $offStart) || !preg_match('/^\d{2}:\d{2}$/', $offEnd) || $offStart >= $offEnd)) {
                $error = 'Giờ bắt đầu nghỉ phải trước giờ kết thúc.';
            } else {
                $pdo->prepare("INSERT INTO staff_time_off (staff_id, off_date, start_time, end_time, reason) VALUES (?, ?, ?, ?, ?)")
                    ->execute([
                        $offStaffId, $offDate,
                        $offFullDay ? null : $offStart . ':00',
                        $offFullDay ? null : $offEnd . ':00',
                        $offReason ?: null,
                    ]);
                $_SESSION['staff_feedback'] = 'Đã thêm ngày nghỉ vào lịch làm việc.';
                redirect(SITE_URL . '/admin/staff.php');
            }
        }
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $bio = trim((string) ($_POST['bio'] ?? ''));
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $serviceIds = array_map('intval', $_POST['service_ids'] ?? []);
        $schedActive = $_POST['sched_active'] ?? [];
        $schedStart = $_POST['sched_start'] ?? [];
        $schedEnd = $_POST['sched_end'] ?? [];

        $newSchedule = [];
        foreach ($weekdays as $dayKey => $dayLabel) {
            if (!empty($schedActive[$dayKey])) {
                $st = trim((string) ($schedStart[$dayKey] ?? '09:00'));
                $en = trim((string) ($schedEnd[$dayKey] ?? '18:00'));
                if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $st) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $en) || $st >= $en) {
                    $error = "Giờ làm việc của $dayLabel không hợp lệ (giờ bắt đầu phải trước giờ kết thúc).";
                    break;
                }
                $newSchedule[] = [$dayKey, strlen($st) === 5 ? $st . ':00' : $st, strlen($en) === 5 ? $en . ':00' : $en];
            }
        }

        if (!$error && !$fullName) {
            $error = 'Vui lòng nhập tên nhân viên.';
        } elseif (!$error) {
            $pdo->beginTransaction();
            try {
                $isEdit = $id > 0;
                if ($isEdit) {
                    $stmt = $pdo->prepare("UPDATE staff SET full_name=?, phone=?, email=?, bio=?, status=? WHERE id=?");
                    $stmt->execute([$fullName, $phone, $email, $bio, $status, $id]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO staff (full_name, phone, email, bio, status) VALUES (?,?,?,?,?)");
                    $stmt->execute([$fullName, $phone, $email, $bio, $status]);
                    $id = (int) $pdo->lastInsertId();
                }
                $pdo->prepare("DELETE FROM staff_services WHERE staff_id = ?")->execute([$id]);
                $stmt = $pdo->prepare("INSERT INTO staff_services (staff_id, service_id) VALUES (?,?)");
                foreach ($serviceIds as $sid) {
                    if ($sid) $stmt->execute([$id, $sid]);
                }

                $pdo->prepare("DELETE FROM staff_schedule WHERE staff_id = ?")->execute([$id]);
                $schStmt = $pdo->prepare("INSERT INTO staff_schedule (staff_id, weekday, start_time, end_time) VALUES (?,?,?,?)");
                foreach ($newSchedule as [$wk, $st, $en]) {
                    $schStmt->execute([$id, $wk, $st, $en]);
                }
                $pdo->commit();
                $_SESSION['staff_feedback'] = $isEdit ? 'Đã cập nhật nhân viên và ca làm.' : 'Đã lưu thông tin nhân viên và ca làm.';
                redirect(SITE_URL . '/admin/staff.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Admin staff save: ' . $e->getMessage());
                $error = 'Không thể lưu thông tin nhân viên.';
            }
        }
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editStaff = $stmt->fetch();
    if ($editStaff) {
        $stmt = $pdo->prepare("SELECT service_id FROM staff_services WHERE staff_id = ?");
        $stmt->execute([$editStaff['id']]);
        $editStaff['service_ids'] = array_column($stmt->fetchAll(), 'service_id');

        $schStmt = $pdo->prepare("SELECT weekday, start_time, end_time FROM staff_schedule WHERE staff_id = ?");
        $schStmt->execute([$editStaff['id']]);
        $editStaff['schedule'] = [];
        foreach ($schStmt->fetchAll() as $row) {
            $editStaff['schedule'][(int) $row['weekday']] = [
                'start' => substr($row['start_time'], 0, 5),
                'end'   => substr($row['end_time'], 0, 5),
            ];
        }
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$filterStatus = $_GET['status'] ?? '';
if (!in_array($filterStatus, ['active', 'inactive'], true)) $filterStatus = '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = ' WHERE 1=1';
$params = [];
if ($search !== '') {
    $where .= ' AND (full_name LIKE ? OR phone LIKE ? OR email LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filterStatus !== '') {
    $where .= ' AND status = ?';
    $params[] = $filterStatus;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM staff $where");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$allServices = $pdo->query("SELECT * FROM services WHERE status='active' ORDER BY name")->fetchAll();
$stmt = $pdo->prepare("SELECT * FROM staff $where ORDER BY id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$staffList = $stmt->fetchAll();

$scheduleSummary = [];
foreach ($pdo->query("SELECT staff_id, weekday, start_time, end_time FROM staff_schedule ORDER BY FIELD(weekday,1,2,3,4,5,6,0)")->fetchAll() as $row) {
    $scheduleSummary[$row['staff_id']][] = ($weekdays[(int)$row['weekday']] ?? '') . ' (' . substr($row['start_time'], 0, 5) . '–' . substr($row['end_time'], 0, 5) . ')';
}

$allStaffForTimeOff = $pdo->query("SELECT id, full_name FROM staff ORDER BY full_name")->fetchAll();
$timeOffs = $pdo->query("SELECT t.*, s.full_name AS staff_name
    FROM staff_time_off t
    LEFT JOIN staff s ON s.id = t.staff_id
    WHERE t.off_date >= CURDATE()
    ORDER BY t.off_date ASC, t.id DESC")->fetchAll();

require_once __DIR__ . '/includes/admin_layout_top.php';
?>
<h1>Quản lý nhân viên &amp; ca làm việc</h1>

<?php if ($success): ?><div class="alert alert-success"><?= clean($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= clean($error) ?></div><?php endif; ?>

<div class="card" style="margin-bottom:24px;">
    <h3><?= $editStaff ? 'Sửa nhân viên' : 'Thêm nhân viên mới' ?></h3>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= $editStaff['id'] ?? '' ?>">
        <div class="form-row">
            <div><label>Họ tên</label><input type="text" name="full_name" required value="<?= clean($editStaff['full_name'] ?? '') ?>"></div>
            <div><label>Điện thoại</label><input type="text" name="phone" value="<?= clean($editStaff['phone'] ?? '') ?>"></div>
            <div><label>Email</label><input type="email" name="email" value="<?= clean($editStaff['email'] ?? '') ?>"></div>
            <div>
                <label>Trạng thái</label>
                <select name="status">
                    <option value="active" <?= ($editStaff['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang làm việc</option>
                    <option value="inactive" <?= ($editStaff['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Ngừng làm việc</option>
                </select>
            </div>
        </div>
        <label>Giới thiệu</label>
        <textarea name="bio" rows="2"><?= clean($editStaff['bio'] ?? '') ?></textarea>

        <label>Dịch vụ có thể thực hiện</label>
        <div class="staff-check-grid">
        <?php foreach ($allServices as $s): ?>
            <label class="staff-check-item">
                <input type="checkbox" name="service_ids[]" value="<?= (int) $s['id'] ?>"
                    <?= in_array($s['id'], $editStaff['service_ids'] ?? []) ? 'checked' : '' ?>>
                <span><?= clean($s['name']) ?></span>
            </label>
        <?php endforeach; ?>
        </div>

        <label>Ca làm việc trong tuần (không chọn = nghỉ ngày đó)</label>
        <div class="schedule-grid">
        <?php foreach ($weekdays as $dayKey => $dayLabel):
            $existing = $editStaff['schedule'][$dayKey] ?? null;
            $checked = $editStaff ? ($existing !== null) : ($dayKey >= 1 && $dayKey <= 5);
            $startVal = $existing['start'] ?? '09:00';
            $endVal = $existing['end'] ?? '18:00';
        ?>
            <div class="schedule-row">
                <label class="staff-check-item">
                    <input type="checkbox" name="sched_active[<?= $dayKey ?>]" value="1" <?= $checked ? 'checked' : '' ?>>
                    <span><?= $dayLabel ?></span>
                </label>
                <div class="schedule-times">
                    <input type="time" name="sched_start[<?= $dayKey ?>]" value="<?= clean($startVal) ?>">
                    <span>–</span>
                    <input type="time" name="sched_end[<?= $dayKey ?>]" value="<?= clean($endVal) ?>">
                </div>
            </div>
        <?php endforeach; ?>
        </div>

        <div style="margin-top:18px;display:flex;gap:8px;flex-wrap:wrap">
            <button type="submit" class="btn-primary"><?= $editStaff ? 'Cập nhật nhân viên' : 'Thêm mới' ?></button>
            <?php if ($editStaff): ?><a href="<?= SITE_URL ?>/admin/staff.php" class="btn-secondary">Hủy</a><?php endif; ?>
        </div>
    </form>
</div>

<form method="get" class="filter-bar">
    <div><label>Tìm nhân viên</label><input type="text" name="q" placeholder="Tên, SĐT, email..." value="<?= clean($search) ?>"></div>
    <div>
        <label>Trạng thái</label>
        <select name="status">
            <option value="">Tất cả</option>
            <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>>Đang làm</option>
            <option value="inactive" <?= $filterStatus === 'inactive' ? 'selected' : '' ?>>Nghỉ</option>
        </select>
    </div>
    <div><button type="submit" class="btn-primary">Lọc</button></div>
    <?php if ($search !== '' || $filterStatus !== ''): ?>
        <div><a href="<?= SITE_URL ?>/admin/staff.php" class="btn-secondary">Xóa lọc</a></div>
    <?php endif; ?>
</form>

<div class="table-wrap">
<table class="data-table">
    <thead><tr><th>Họ tên</th><th>Liên hệ</th><th>Ca làm trong tuần</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($staffList as $s): ?>
        <tr>
            <td><strong><?= clean($s['full_name']) ?></strong></td>
            <td><?= clean($s['phone']) ?><br><small class="muted"><?= clean($s['email']) ?></small></td>
            <td><small><?= !empty($scheduleSummary[$s['id']]) ? clean(implode(' · ', $scheduleSummary[$s['id']])) : 'Chưa xếp ca' ?></small></td>
            <td><span class="badge badge-<?= $s['status'] === 'active' ? 'confirmed' : 'cancelled' ?>"><?= $s['status'] === 'active' ? 'Đang làm' : 'Nghỉ' ?></span></td>
            <td>
                <a href="?edit=<?= (int) $s['id'] ?>" class="btn-small btn-secondary">Sửa</a>
                <form method="post" style="display:inline" onsubmit="return confirm('Xóa nhân viên này?');">
                    <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                    <input type="hidden" name="delete_id" value="<?= (int) $s['id'] ?>">
                    <button type="submit" class="btn-small btn-danger">Xóa</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$staffList): ?><tr><td colspan="5">Không có nhân viên phù hợp.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?= renderPagination($page, $totalPages, ['q' => $search, 'status' => $filterStatus]) ?>

<div class="card" style="margin-top:24px">
    <h3>Ngày nghỉ phép đột xuất &amp; Ngày nghỉ lễ</h3>
    <p class="muted">Khung giờ nghỉ tại đây sẽ tự động khóa lịch đặt trực tuyến của khách hàng vào đúng ngày đó.</p>
    <form method="post" class="filter-bar">
        <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
        <input type="hidden" name="timeoff_action" value="add">
        <div>
            <label>Đối tượng</label>
            <select name="off_staff_id">
                <option value="0">Toàn bộ Spa (Ngày lễ)</option>
                <?php foreach ($allStaffForTimeOff as $st): ?>
                    <option value="<?= (int) $st['id'] ?>"><?= clean($st['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Ngày nghỉ</label>
            <input type="date" name="off_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div>
            <label class="staff-check-item" style="margin-top:20px">
                <input type="checkbox" name="off_full_day" value="1" checked onchange="document.getElementById('off-hours-wrap').style.display=this.checked?'none':'flex'">
                <span>Nghỉ cả ngày</span>
            </label>
        </div>
        <div id="off-hours-wrap" style="display:none;flex-direction:row;flex-wrap:wrap;gap:8px;align-items:end">
            <div><label>Từ giờ</label><input type="time" name="off_start" value="08:00"></div>
            <div><label>Đến giờ</label><input type="time" name="off_end" value="12:00"></div>
        </div>
        <div style="flex:1;min-width:min(100%,160px)">
            <label>Lý do</label>
            <input type="text" name="off_reason" placeholder="VD: Nghỉ phép, Lễ 30/4...">
        </div>
        <div><button type="submit" class="btn-primary">Thêm ngày nghỉ</button></div>
    </form>

    <?php if (!$timeOffs): ?>
        <p class="muted" style="margin:0">Chưa có ngày nghỉ sắp tới.</p>
    <?php else: ?>
        <div class="table-wrap" style="margin-bottom:0">
        <table class="data-table">
            <thead><tr><th>Ngày</th><th>Áp dụng cho</th><th>Thời gian</th><th>Lý do</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($timeOffs as $off): ?>
                <tr>
                    <td><strong><?= date('d/m/Y', strtotime($off['off_date'])) ?></strong></td>
                    <td><?= $off['staff_name'] ? clean($off['staff_name']) : '<span class="badge badge-pending">Toàn bộ Spa</span>' ?></td>
                    <td><?= $off['start_time'] ? substr($off['start_time'], 0, 5) . ' – ' . substr($off['end_time'], 0, 5) : 'Cả ngày' ?></td>
                    <td><?= clean($off['reason'] ?: '—') ?></td>
                    <td>
                        <form method="post" style="display:inline" onsubmit="return confirm('Xóa ngày nghỉ này?');">
                            <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                            <input type="hidden" name="timeoff_action" value="delete">
                            <input type="hidden" name="off_id" value="<?= (int) $off['id'] ?>">
                            <button type="submit" class="btn-small btn-danger">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
