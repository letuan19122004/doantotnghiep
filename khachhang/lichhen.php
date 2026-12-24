<?php
require_once __DIR__ . '/../config/config.php';
requireCustomerLogin();

$customerId = currentCustomerId();
$feedback = $_SESSION['lichhen_feedback'] ?? null;
unset($_SESSION['lichhen_feedback']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
    }

    if (isset($_POST['cancel_id'])) {
        $cancelId = (int) $_POST['cancel_id'];
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT a.*, s.name AS service_name, c.full_name, c.email
                FROM appointments a
                JOIN services s ON s.id = a.service_id
                JOIN customers c ON c.id = a.customer_id
                WHERE a.id = ? AND a.customer_id = ? FOR UPDATE");
            $stmt->execute([$cancelId, $customerId]);
            $row = $stmt->fetch();

            if (!$row) {
                $pdo->rollBack();
                $_SESSION['lichhen_feedback'] = ['Không tìm thấy lịch hẹn.', false];
            } else {
                $check = canCustomerModifyAppointment($row, 4);
                if (!$check['allowed']) {
                    $pdo->rollBack();
                    $_SESSION['lichhen_feedback'] = [$check['reason'], false];
                } else {
                    $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?")->execute([$cancelId]);
                    $pdo->prepare("UPDATE payments SET status = 'failed' WHERE appointment_id = ? AND status = 'pending'")->execute([$cancelId]);
                    if (!empty($row['customer_package_id'])) {
                        $pdo->prepare("UPDATE customer_packages SET remaining_sessions = remaining_sessions + 1, status = 'active' WHERE id = ?")
                            ->execute([(int) $row['customer_package_id']]);
                    }
                    $pdo->commit();
                    notifyCancelled($row);
                    $_SESSION['lichhen_feedback'] = ['Đã hủy lịch hẹn thành công.', true];
                }
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Customer cancel error: ' . $e->getMessage());
            $_SESSION['lichhen_feedback'] = ['Không thể hủy lịch lúc này. Vui lòng thử lại.', false];
        }
        redirect(SITE_URL . '/khachhang/lichhen.php');
    }

    if (isset($_POST['reschedule_id'])) {
        $resId = (int) $_POST['reschedule_id'];
        $newDate = trim((string) ($_POST['new_date'] ?? ''));
        $newTime = trim((string) ($_POST['new_time'] ?? ''));

        if (!parseAppointmentDate($newDate) || !preg_match('/^\d{2}:\d{2}$/D', $newTime)) {
            $_SESSION['lichhen_feedback'] = ['Vui lòng chọn ngày và khung giờ mới hợp lệ.', false];
            redirect(SITE_URL . '/khachhang/lichhen.php');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT a.*, s.name AS service_name, c.full_name, c.email, st.full_name AS staff_name
                FROM appointments a
                JOIN services s ON s.id = a.service_id
                JOIN customers c ON c.id = a.customer_id
                LEFT JOIN staff st ON st.id = a.staff_id
                WHERE a.id = ? AND a.customer_id = ? FOR UPDATE");
            $stmt->execute([$resId, $customerId]);
            $row = $stmt->fetch();

            if (!$row || !$row['staff_id']) {
                $pdo->rollBack();
                $_SESSION['lichhen_feedback'] = ['Lịch hẹn không đủ điều kiện đổi trực tuyến.', false];
            } else {
                $check = canCustomerModifyAppointment($row, 4);
                if (!$check['allowed']) {
                    $pdo->rollBack();
                    $_SESSION['lichhen_feedback'] = [$check['reason'], false];
                } else {
                    lockAppointmentStaff($pdo, (int) $row['staff_id']);
                    $available = getAvailableSlots($pdo, (int) $row['staff_id'], $newDate, (int) $row['duration_minutes'], $resId);
                    if (!in_array($newTime, $available, true)) {
                        $pdo->rollBack();
                        $_SESSION['lichhen_feedback'] = ['Khung giờ mới không còn trống hoặc ngoài ca làm của chuyên viên.', false];
                    } else {
                        $pdo->prepare("UPDATE appointments SET appointment_date = ?, appointment_time = ?, reminder_sent = 0 WHERE id = ?")
                            ->execute([$newDate, $newTime, $resId]);
                        $pdo->commit();
                        $row['appointment_date'] = $newDate;
                        $row['appointment_time'] = $newTime;
                        notifyRescheduled($row);
                        $_SESSION['lichhen_feedback'] = ['Đã đổi lịch hẹn sang ' . $newTime . ' ngày ' . date('d/m/Y', strtotime($newDate)) . '.', true];
                    }
                }
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Customer reschedule error: ' . $e->getMessage());
            $_SESSION['lichhen_feedback'] = ['Không thể đổi lịch lúc này. Vui lòng thử lại.', false];
        }
        redirect(SITE_URL . '/khachhang/lichhen.php');
    }
}

$filter = $_GET['filter'] ?? 'all';
$whereFilter = '';
if ($filter === 'upcoming') {
    $whereFilter = " AND a.appointment_date >= CURDATE() AND a.status IN ('pending','confirmed')";
} elseif ($filter === 'completed') {
    $whereFilter = " AND a.status = 'completed'";
} elseif ($filter === 'cancelled') {
    $whereFilter = " AND a.status = 'cancelled'";
} else {
    $filter = 'all';
}

$stmt = $pdo->prepare("SELECT a.*, s.name AS service_name, s.price, s.slug AS service_slug, s.status AS service_status, st.full_name AS staff_name,
        EXISTS (SELECT 1 FROM service_reviews r WHERE r.service_id = a.service_id AND r.customer_id = a.customer_id) AS has_review
    FROM appointments a
    JOIN services s ON s.id = a.service_id
    LEFT JOIN staff st ON st.id = a.staff_id
    WHERE a.customer_id = ? $whereFilter
    ORDER BY a.appointment_date DESC, a.appointment_time DESC");
$stmt->execute([$customerId]);
$appointments = $stmt->fetchAll();

$myPackages = [];
try {
    $pkgStmt = $pdo->prepare("SELECT cp.*, sp.name AS package_name, sp.service_id, s.name AS service_name, s.status AS service_status
        FROM customer_packages cp
        JOIN service_packages sp ON sp.id = cp.package_id
        JOIN services s ON s.id = sp.service_id
        WHERE cp.customer_id = ? AND cp.status = 'active' AND cp.remaining_sessions > 0
        ORDER BY cp.payment_status = 'paid' DESC, cp.id DESC");
    $pkgStmt->execute([$customerId]);
    $myPackages = $pkgStmt->fetchAll();
} catch (PDOException $e) {
    error_log('lichhen packages: ' . $e->getMessage());
}

$pageTitle = 'Lịch hẹn của tôi';
require_once __DIR__ . '/../includes/header.php';
renderPageHero('Lịch hẹn của tôi', 'Đổi hoặc huỷ miễn phí trước 4 giờ. Thanh toán tại Maison hoặc VNPay.', 'booking');
?>
<div class="container pad-page">
    <?php if (isset($_GET['booked'])): ?>
        <div class="alert alert-success">Đặt lịch thành công! Email xác nhận đã được gửi đến hộp thư của bạn.</div>
    <?php endif; ?>
    <?php if ($feedback): ?>
        <div class="alert <?= $feedback[1] ? 'alert-success' : 'alert-error' ?>"><?= clean($feedback[0]) ?></div>
    <?php endif; ?>

    <?php if ($myPackages): ?>
    <div class="card" style="margin-bottom:24px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px">
            <div>
                <p class="eyebrow" style="margin-bottom:2px">Gói liệu trình của tôi</p>
                <h3 style="margin:0">Số buổi liệu trình còn lại</h3>
            </div>
            <a href="<?= pageUrl('dichvu/goi.php') ?>" class="btn-small btn-secondary">Xem tất cả gói</a>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:12px">
            <?php foreach ($myPackages as $mp):
                $isPaidPkg = $mp['payment_status'] === 'paid';
                $isExpiredPkg = !empty($mp['expires_at']) && $mp['expires_at'] < date('Y-m-d');
            ?>
                <div style="border:1px solid var(--line);border-radius:10px;padding:14px;background:var(--surface-soft, #f8faf9);display:flex;flex-direction:column;justify-content:space-between;gap:10px">
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
                            <strong><?= clean($mp['package_name']) ?></strong>
                            <span class="badge badge-<?= $isPaidPkg ? 'paid' : 'unpaid' ?>"><?= $isPaidPkg ? 'Đã kích hoạt' : 'Chờ kích hoạt' ?></span>
                        </div>
                        <div class="muted" style="font-size:13px;margin-top:4px"><?= clean($mp['service_name']) ?></div>
                        <div style="margin-top:8px;font-size:14px">
                            Còn <strong style="color:var(--primary);font-size:16px"><?= (int) $mp['remaining_sessions'] ?></strong> / <?= (int) $mp['total_sessions'] ?> buổi
                            <?php if ($mp['expires_at']): ?>
                                · <span class="muted" style="font-size:12px">HSD: <?= date('d/m/Y', strtotime($mp['expires_at'])) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($isPaidPkg && !$isExpiredPkg && $mp['service_status'] === 'active'): ?>
                        <a href="<?= pageUrl('dat-lich.php?service_id=' . (int) $mp['service_id'] . '&amp;package_id=' . (int) $mp['id']) ?>" class="btn-small btn-gold" style="align-self:flex-start">Đặt lịch bằng gói →</a>
                    <?php elseif (!$isPaidPkg): ?>
                        <span class="muted" style="font-size:12px">Thanh toán tại spa để bắt đầu đặt buổi.</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="filter-bar" style="justify-content:space-between;align-items:center">
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="?filter=all" class="<?= $filter === 'all' ? 'is-on' : '' ?>">Tất cả</a>
            <a href="?filter=upcoming" class="<?= $filter === 'upcoming' ? 'is-on' : '' ?>">Sắp tới</a>
            <a href="?filter=completed" class="<?= $filter === 'completed' ? 'is-on' : '' ?>">Hoàn thành</a>
            <a href="?filter=cancelled" class="<?= $filter === 'cancelled' ? 'is-on' : '' ?>">Đã hủy</a>
        </div>
        <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold">+ Đặt lịch mới</a>
    </div>

    <?php if (!$appointments): ?>
        <div class="empty-state">
            <p>Không có lịch hẹn nào trong mục này.</p>
            <a href="<?= pageUrl('dat-lich.php') ?>" class="btn-gold">Giữ một khung giờ ngay</a>
        </div>
    <?php else: ?>
    <div class="table-wrap responsive-cards-table">
    <table class="data-table">
        <thead>
            <tr><th>Dịch vụ</th><th>Chuyên viên</th><th>Thời gian</th><th>Giá</th><th>Trạng thái</th><th>Thanh toán</th><th>Thao tác</th></tr>
        </thead>
        <tbody>
        <?php foreach ($appointments as $a):
            $modifyCheck = canCustomerModifyAppointment($a, 4);
            $canModify = $modifyCheck['allowed'];
            $timeShort = substr($a['appointment_time'], 0, 5);
        ?>
            <tr>
                <td data-label="Dịch vụ">
                    <div>
                        <strong><?= clean($a['service_name']) ?></strong><br>
                        <small class="muted"><?= (int) $a['duration_minutes'] ?> phút</small>
                    </div>
                </td>
                <td data-label="Chuyên viên"><?= clean($a['staff_name'] ?? 'Chưa phân công') ?></td>
                <td data-label="Thời gian">
                    <div>
                        <?= date('d/m/Y', strtotime($a['appointment_date'])) ?><br>
                        <strong><?= $timeShort ?></strong>
                    </div>
                </td>
                <td data-label="Giá">
                    <div>
                        <?php
                        $finalCost = appointmentFinalPrice($a);
                        $origCost = $a['original_price'] !== null ? (float) $a['original_price'] : (float) $a['price'];
                        ?>
                        <?php if ($finalCost < $origCost): ?>
                            <small class="muted" style="text-decoration:line-through"><?= formatMoney($origCost) ?></small><br>
                            <strong><?= formatMoney($finalCost) ?></strong>
                        <?php else: ?>
                            <?= formatMoney($finalCost) ?>
                        <?php endif; ?>
                        <?php if (!empty($a['customer_package_id'])): ?>
                            <br><small class="muted">Dùng gói liệu trình</small>
                        <?php endif; ?>
                    </div>
                </td>
                <td data-label="Trạng thái"><span class="badge badge-<?= clean($a['status']) ?>"><?= statusLabel($a['status']) ?></span></td>
                <td data-label="Thanh toán"><span class="badge badge-<?= clean($a['payment_status']) ?>"><?= statusLabel($a['payment_status']) ?></span></td>
                <td data-label="Thao tác" class="cell-actions">
                    <div class="table-actions">
                        <?php if ($a['payment_status'] === 'paid'): ?>
                            <a href="<?= SITE_URL ?>/thanhtoan/hoadon.php?appointment_id=<?= (int) $a['id'] ?>" target="_blank" class="btn-small btn-secondary">Hóa đơn</a>
                        <?php endif; ?>
                        <?php if ($a['payment_status'] === 'unpaid' && in_array($a['status'], ['pending', 'confirmed'], true)): ?>
                            <button type="button" class="btn-small btn-primary"
                                onclick="openPayModal(<?= (int) $a['id'] ?>, <?= (int) round($finalCost) ?>)">Thanh toán</button>
                        <?php endif; ?>
                        <?php if ($canModify && $a['staff_id'] && $a['service_status'] === 'active'): ?>
                            <button type="button" class="btn-small btn-secondary" onclick="toggleReschedule(<?= (int) $a['id'] ?>)">Đổi lịch</button>
                        <?php endif; ?>
                        <?php if ($canModify): ?>
                            <form method="post" style="display:inline" onsubmit="return confirm('Bạn chắc chắn muốn hủy lịch hẹn này?');">
                                <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                                <input type="hidden" name="cancel_id" value="<?= (int) $a['id'] ?>">
                                <button type="submit" class="btn-small btn-danger">Hủy</button>
                            </form>
                        <?php elseif (in_array($a['status'], ['pending', 'confirmed'], true)): ?>
                            <span class="muted" title="<?= clean($modifyCheck['reason']) ?>" style="font-size:12px">Gọi 1900 1234 để đổi/hủy</span>
                        <?php endif; ?>
                        <?php if ($a['service_status'] === 'active'): ?>
                            <a href="<?= pageUrl('dat-lich.php?service_id=' . (int) $a['service_id']) ?>" class="btn-small btn-secondary">Đặt lại</a>
                            <?php if ($a['status'] === 'completed' && !$a['has_review']): ?>
                                <a href="<?= pageUrl('dichvu/viet-danhgia.php?service_id=' . (int) $a['service_id'] . '&amp;appointment_id=' . (int) $a['id']) ?>" class="btn-small btn-gold">Viết đánh giá</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php if ($canModify && $a['staff_id'] && $a['service_status'] === 'active'): ?>
                    <form method="post" id="reschedule-form-<?= (int) $a['id'] ?>" class="reschedule-inline" style="display:none">
                        <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                        <input type="hidden" name="reschedule_id" value="<?= (int) $a['id'] ?>">
                        <label>Ngày mới</label>
                        <input type="date" name="new_date" min="<?= date('Y-m-d') ?>" value="<?= max(date('Y-m-d'), $a['appointment_date']) ?>"
                            onchange="loadRescheduleSlots(<?= (int) $a['id'] ?>, <?= (int) $a['service_id'] ?>, <?= (int) $a['staff_id'] ?>, this.value)" required>
                        <label>Giờ mới</label>
                        <select name="new_time" id="reschedule-slots-<?= (int) $a['id'] ?>" required>
                            <option value="">Chọn ngày để tải giờ trống...</option>
                        </select>
                        <div style="display:flex;gap:8px;margin-top:8px">
                            <button type="submit" class="btn-small btn-gold">Xác nhận đổi</button>
                            <button type="button" class="btn-small btn-secondary" onclick="toggleReschedule(<?= (int) $a['id'] ?>)">Đóng</button>
                        </div>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
<script>
const RESCHEDULE_SITE_URL = <?= json_encode(SITE_URL) ?>;
function toggleReschedule(id) {
    const form = document.getElementById('reschedule-form-' + id);
    if (!form) return;
    const isHidden = form.style.display === 'none';
    form.style.display = isHidden ? 'block' : 'none';
    if (isHidden) {
        const dateInput = form.querySelector('input[name="new_date"]');
        if (dateInput) dateInput.dispatchEvent(new Event('change'));
    }
}
async function loadRescheduleSlots(id, serviceId, staffId, date) {
    const select = document.getElementById('reschedule-slots-' + id);
    if (!select || !date) return;
    select.innerHTML = '<option value="">Đang tải giờ trống...</option>';
    try {
        const qs = new URLSearchParams({service_id: serviceId, staff_id: staffId, date});
        const res = await fetch(RESCHEDULE_SITE_URL + '/api/check_availability.php?' + qs);
        const data = await res.json();
        select.innerHTML = '';
        if (!data.slots || !data.slots.length) {
            select.innerHTML = '<option value="">Ngày này không còn giờ trống</option>';
            return;
        }
        data.slots.forEach(s => {
            const opt = new Option(s, s);
            select.add(opt);
        });
    } catch {
        select.innerHTML = '<option value="">Lỗi tải khung giờ</option>';
    }
}
</script>

<div id="pay-modal" class="pay-modal" hidden>
    <div class="pay-modal-box" role="dialog" aria-modal="true" aria-labelledby="pay-modal-title">
        <button type="button" class="pay-modal-close" onclick="closePayModal()" aria-label="Đóng">×</button>
        <div id="pay-step-banks">
            <h3 id="pay-modal-title">Chọn ngân hàng thanh toán</h3>
            <p class="muted">Số tiền: <strong class="pay-amount"></strong></p>
            <input type="search" id="pay-bank-search" class="pay-bank-search" placeholder="Tìm ngân hàng..." oninput="filterBanks(this.value)">
            <div id="pay-bank-list" class="pay-bank-list"></div>
            <p style="margin-top:14px;text-align:center"><a id="pay-vnpay-link" href="#" class="btn-small btn-secondary">Hoặc thanh toán qua VNPay</a></p>
        </div>
        <div id="pay-step-qr" hidden>
            <button type="button" class="btn-small btn-secondary" onclick="showBankStep()">← Chọn ngân hàng khác</button>
            <h3 style="margin-top:12px">Quét mã QR để thanh toán</h3>
            <p class="muted" id="pay-qr-bank"></p>
            <img id="pay-qr-img" class="pay-qr-img" alt="Mã QR thanh toán">
            <div class="pay-qr-info">
                <div><span>Số tiền</span><strong class="pay-amount"></strong></div>
                <div><span>Ngân hàng nhận</span><strong><?= clean(BANK_QR_BANK_NAME) ?></strong></div>
                <div><span>Số tài khoản</span><strong><?= clean(BANK_QR_ACCOUNT_NO) ?></strong></div>
                <div><span>Chủ tài khoản</span><strong><?= clean(BANK_QR_ACCOUNT_NAME) ?></strong></div>
                <div><span>Nội dung</span><strong id="pay-qr-note"></strong></div>
            </div>
            <a id="pay-open-app" class="btn-small btn-primary" target="_blank" rel="noopener" style="display:block;text-align:center;margin-top:12px">Mở ứng dụng ngân hàng</a>
            <p class="muted" style="font-size:12px;margin-top:10px">Vui lòng giữ nguyên nội dung chuyển khoản. Spa sẽ xác nhận thanh toán sau khi nhận được tiền.</p>
        </div>
    </div>
</div>
<style>
.pay-modal { position: fixed; inset: 0; background: rgba(15,23,42,.55); display: flex; align-items: center; justify-content: center; z-index: 1000; padding: 16px; }
.pay-modal[hidden] { display: none; }
.pay-modal-box { background: #fff; border-radius: 14px; width: 100%; max-width: 520px; max-height: 90vh; overflow-y: auto; padding: 24px; position: relative; }
.pay-modal-close { position: absolute; top: 8px; right: 10px; border: 0; background: none; font-size: 26px; cursor: pointer; line-height: 1; width: 44px; height: 44px; display: grid; place-items: center; }
.pay-bank-search { width: 100%; padding: 10px 12px; border: 1px solid #dde6e3; border-radius: 8px; margin: 8px 0 12px; }
.pay-bank-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 104px), 1fr)); gap: 10px; }
.pay-bank-item { border: 1px solid #dde6e3; border-radius: 10px; background: #fff; padding: 10px 6px; cursor: pointer; display: flex; flex-direction: column; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; text-align: center; }
.pay-bank-item:hover { border-color: #2f7a6d; box-shadow: 0 2px 8px rgba(47,122,109,.15); }
.pay-bank-item img { width: 72px; height: 32px; object-fit: contain; }
.pay-qr-img { display: block; width: 100%; max-width: 300px; margin: 10px auto; }
.pay-qr-info div { display: flex; justify-content: space-between; gap: 12px; padding: 6px 0; border-bottom: 1px dashed #e2e8f0; font-size: 14px; }
.pay-qr-info span { color: #64748b; }
</style>
<script>
const PAY_CFG = {
    bin: <?= json_encode(BANK_QR_BIN) ?>,
    acc: <?= json_encode(BANK_QR_ACCOUNT_NO) ?>,
    name: <?= json_encode(BANK_QR_ACCOUNT_NAME) ?>,
    vnpay: <?= json_encode(SITE_URL . '/thanhtoan/vnpay.php?appointment_id=') ?>
};
const VN_BANKS = [
    ['Vietcombank','VCB','vcb'],['VietinBank','ICB','icb'],['BIDV','BIDV','bidv'],['Agribank','VBA','vba'],
    ['Techcombank','TCB','tcb'],['MB Bank','MB','mb'],['ACB','ACB','acb'],['VPBank','VPB','vpb'],
    ['TPBank','TPB','tpb'],['Sacombank','STB','stb'],['HDBank','HDB','hdb'],['VIB','VIB','vib'],
    ['SHB','SHB','shb'],['Eximbank','EIB','eib'],['MSB','MSB','msb'],['OCB','OCB','ocb'],
    ['SeABank','SEAB','seab'],['LPBank','LPB','lpb'],['Nam A Bank','NAB','nab'],['Bac A Bank','BAB','bab'],
    ['ABBANK','ABB','abb'],['VietABank','VAB','vab'],['PVcomBank','PVCB','pvcb'],['Kienlongbank','KLB','klb'],
    ['BaoViet Bank','BVB','bvb'],['Saigonbank','SGICB','sgicb'],['NCB','NCB','ncb'],['VietBank','VIETBANK','vietbank'],
    ['SCB','SCB','scb'],['Cake by VPBank','CAKE','cake'],['Timo','TIMO','timo'],['Ubank','UBANK','ubank']
];
let payCtx = { id: 0, amount: 0 };

function fmtVnd(n) { return n.toLocaleString('vi-VN') + ' ₫'; }

function renderBanks(list) {
    const box = document.getElementById('pay-bank-list');
    box.innerHTML = '';
    list.forEach(([name, code, app]) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pay-bank-item';
        btn.innerHTML = `<img src="https://api.vietqr.io/img/${code}.png" alt="" loading="lazy" onerror="this.style.visibility='hidden'"><span></span>`;
        btn.querySelector('span').textContent = name;
        btn.onclick = () => showQr(name, app);
        box.appendChild(btn);
    });
}

function filterBanks(q) {
    q = q.trim().toLowerCase();
    renderBanks(VN_BANKS.filter(b => b[0].toLowerCase().includes(q) || b[1].toLowerCase().includes(q)));
}

function openPayModal(id, amount) {
    payCtx = { id, amount };
    document.querySelectorAll('.pay-amount').forEach(el => el.textContent = fmtVnd(amount));
    document.getElementById('pay-vnpay-link').href = PAY_CFG.vnpay + id;
    document.getElementById('pay-bank-search').value = '';
    renderBanks(VN_BANKS);
    showBankStep();
    document.getElementById('pay-modal').hidden = false;
}

function closePayModal() { document.getElementById('pay-modal').hidden = true; }

function showBankStep() {
    document.getElementById('pay-step-banks').hidden = false;
    document.getElementById('pay-step-qr').hidden = true;
}

function showQr(bankName, app) {
    const note = 'LOTUS' + payCtx.id;
    const qs = new URLSearchParams({ amount: payCtx.amount, addInfo: note, accountName: PAY_CFG.name });
    document.getElementById('pay-qr-img').src =
        `https://img.vietqr.io/image/${PAY_CFG.bin}-${PAY_CFG.acc}-compact2.png?${qs}`;
    document.getElementById('pay-qr-note').textContent = note;
    document.getElementById('pay-qr-bank').textContent = 'Mở ứng dụng ' + bankName + ' và quét mã bên dưới';
    document.getElementById('pay-open-app').href = `https://dl.vietqr.io/pay?app=${app}`;
    document.getElementById('pay-step-banks').hidden = true;
    document.getElementById('pay-step-qr').hidden = false;
}

document.getElementById('pay-modal').addEventListener('click', e => { if (e.target.id === 'pay-modal') closePayModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closePayModal(); });
<?php
$autoPayQrId = (int) ($_GET['pay_qr'] ?? 0);
$autoPayQrAmount = 0;
if ($autoPayQrId > 0) {
    foreach ($appointments as $a) {
        if ((int) $a['id'] === $autoPayQrId
            && $a['payment_status'] === 'unpaid'
            && in_array($a['status'], ['pending', 'confirmed'], true)
        ) {
            $autoPayQrAmount = (int) round(appointmentFinalPrice($a));
            break;
        }
    }
}
if ($autoPayQrId > 0 && $autoPayQrAmount > 0):
?>
openPayModal(<?= $autoPayQrId ?>, <?= $autoPayQrAmount ?>);
<?php endif; ?>
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
