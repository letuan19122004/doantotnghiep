<?php
require_once __DIR__ . '/../config/config.php';
requireSuperAdmin();
$pageTitle = 'Dịch vụ & Danh mục';

$error = '';
$success = $_SESSION['services_feedback'] ?? '';
unset($_SESSION['services_feedback']);
$editService = null;
$editCategory = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? null)) {
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
    } elseif (isset($_POST['cat_action'])) {
        $catAction = $_POST['cat_action'];
        if ($catAction === 'delete') {
            $catId = (int) ($_POST['cat_id'] ?? 0);
            $pdo->prepare("DELETE FROM service_categories WHERE id = ?")->execute([$catId]);
            $_SESSION['services_feedback'] = 'Đã xóa danh mục (các dịch vụ thuộc danh mục này vẫn được giữ nguyên).';
            redirect(SITE_URL . '/admin/services.php');
        } else {
            $catId = (int) ($_POST['cat_id'] ?? 0);
            $catName = trim((string) ($_POST['cat_name'] ?? ''));
            if ($catName === '') {
                $error = 'Vui lòng nhập tên danh mục.';
            } else {
                $catSlug = slugifyText($catName);
                try {
                    if ($catId) {
                        $pdo->prepare("UPDATE service_categories SET name = ?, slug = ? WHERE id = ?")
                            ->execute([$catName, $catSlug . '-' . $catId, $catId]);
                        $_SESSION['services_feedback'] = 'Đã cập nhật danh mục.';
                    } else {
                        $pdo->prepare("INSERT INTO service_categories (name, slug) VALUES (?, ?)")
                            ->execute([$catName, $catSlug . '-' . time()]);
                        $_SESSION['services_feedback'] = 'Đã thêm danh mục mới.';
                    }
                    redirect(SITE_URL . '/admin/services.php');
                } catch (PDOException $e) {
                    $error = 'Tên hoặc slug danh mục bị trùng.';
                }
            }
        }
    } elseif (isset($_POST['delete_id'])) {
        try {
            $pdo->prepare("DELETE FROM services WHERE id = ?")->execute([(int) $_POST['delete_id']]);
            $_SESSION['services_feedback'] = 'Đã xóa dịch vụ.';
            redirect(SITE_URL . '/admin/services.php');
        } catch (PDOException $e) {
            $error = 'Không thể xóa dịch vụ đang có lịch hẹn. Hãy chuyển trạng thái sang "Ngừng hoạt động".';
        }
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;
        $description = trim((string) ($_POST['description'] ?? ''));
        $duration = (int) ($_POST['duration_minutes'] ?? 60);
        $price = (float) ($_POST['price'] ?? 0);
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $slug = slugifyText($name);

        if (!$name || $price < 0 || $duration <= 0) {
            $error = 'Vui lòng nhập thông tin dịch vụ hợp lệ.';
        } elseif ($id) {
            $stmt = $pdo->prepare("UPDATE services SET category_id=?, name=?, slug=?, description=?, duration_minutes=?, price=?, status=? WHERE id=?");
            $stmt->execute([$categoryId, $name, $slug . '-' . $id, $description, $duration, $price, $status, $id]);
            $_SESSION['services_feedback'] = 'Đã cập nhật dịch vụ.';
            redirect(SITE_URL . '/admin/services.php');
        } else {
            $stmt = $pdo->prepare("INSERT INTO services (category_id, name, slug, description, duration_minutes, price, status) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$categoryId, $name, $slug . '-' . time(), $description, $duration, $price, $status]);
            $_SESSION['services_feedback'] = 'Đã thêm dịch vụ mới.';
            redirect(SITE_URL . '/admin/services.php');
        }
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editService = $stmt->fetch();
}
if (isset($_GET['edit_cat'])) {
    $stmt = $pdo->prepare("SELECT * FROM service_categories WHERE id = ?");
    $stmt->execute([(int) $_GET['edit_cat']]);
    $editCategory = $stmt->fetch();
}

$search = trim((string) ($_GET['q'] ?? ''));
$filterCat = max(0, (int) ($_GET['category_id'] ?? 0));
$filterStatus = $_GET['status'] ?? '';
if (!in_array($filterStatus, ['active', 'inactive'], true)) $filterStatus = '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = ' WHERE 1=1';
$params = [];
if ($search !== '') {
    $where .= ' AND (s.name LIKE ? OR s.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filterCat > 0) {
    $where .= ' AND s.category_id = ?';
    $params[] = $filterCat;
}
if ($filterStatus !== '') {
    $where .= ' AND s.status = ?';
    $params[] = $filterStatus;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM services s $where");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$categories = $pdo->query("SELECT sc.*, COUNT(s.id) AS service_count
    FROM service_categories sc
    LEFT JOIN services s ON s.category_id = sc.id
    GROUP BY sc.id ORDER BY sc.id")->fetchAll();

$stmt = $pdo->prepare("SELECT s.*, sc.name AS category_name
    FROM services s
    LEFT JOIN service_categories sc ON sc.id = s.category_id
    $where ORDER BY s.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$services = $stmt->fetchAll();

require_once __DIR__ . '/includes/admin_layout_top.php';
?>
<h1>Quản lý dịch vụ &amp; danh mục</h1>

<?php if ($success): ?><div class="alert alert-success"><?= clean($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= clean($error) ?></div><?php endif; ?>

<div class="admin-two-col">
    <div class="card">
        <h3><?= $editService ? 'Sửa dịch vụ' : 'Thêm dịch vụ mới' ?></h3>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= $editService['id'] ?? '' ?>">
            <div class="form-row">
                <div>
                    <label>Tên dịch vụ</label>
                    <input type="text" name="name" required value="<?= clean($editService['name'] ?? '') ?>">
                </div>
                <div>
                    <label>Danh mục</label>
                    <select name="category_id">
                        <option value="">-- Không danh mục --</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ($editService['category_id'] ?? null) == $c['id'] ? 'selected' : '' ?>><?= clean($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <label>Mô tả</label>
            <textarea name="description" rows="2"><?= clean($editService['description'] ?? '') ?></textarea>
            <div class="form-row">
                <div><label>Thời gian (phút)</label><input type="number" name="duration_minutes" min="5" required value="<?= clean($editService['duration_minutes'] ?? 60) ?>"></div>
                <div><label>Giá (đ)</label><input type="number" name="price" min="0" step="1000" required value="<?= clean($editService['price'] ?? 0) ?>"></div>
                <div>
                    <label>Trạng thái</label>
                    <select name="status">
                        <option value="active" <?= ($editService['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                        <option value="inactive" <?= ($editService['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Ngừng hoạt động</option>
                    </select>
                </div>
            </div>
            <div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap">
                <button type="submit" class="btn-primary"><?= $editService ? 'Cập nhật dịch vụ' : 'Thêm mới' ?></button>
                <?php if ($editService): ?><a href="<?= SITE_URL ?>/admin/services.php" class="btn-secondary">Hủy</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h3><?= $editCategory ? 'Sửa danh mục' : 'Danh mục dịch vụ' ?></h3>
        <form method="post" class="admin-inline-form" style="margin-bottom:16px">
            <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
            <input type="hidden" name="cat_action" value="save">
            <input type="hidden" name="cat_id" value="<?= $editCategory['id'] ?? '' ?>">
            <div style="flex:1">
                <label>Tên danh mục</label>
                <input type="text" name="cat_name" required placeholder="VD: Chăm sóc da mặt" value="<?= clean($editCategory['name'] ?? '') ?>">
            </div>
            <button type="submit" class="btn-primary"><?= $editCategory ? 'Lưu' : 'Thêm' ?></button>
            <?php if ($editCategory): ?><a href="<?= SITE_URL ?>/admin/services.php" class="btn-secondary">Hủy</a><?php endif; ?>
        </form>
        <ul class="admin-compact-list">
            <?php foreach ($categories as $c): ?>
                <li>
                    <span><strong><?= clean($c['name']) ?></strong> <small class="muted">(<?= (int) $c['service_count'] ?> dịch vụ)</small></span>
                    <span>
                        <a href="?edit_cat=<?= (int) $c['id'] ?>" class="btn-small btn-secondary">Sửa</a>
                        <form method="post" style="display:inline" onsubmit="return confirm('Xóa danh mục này?');">
                            <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                            <input type="hidden" name="cat_action" value="delete">
                            <input type="hidden" name="cat_id" value="<?= (int) $c['id'] ?>">
                            <button type="submit" class="btn-small btn-danger">Xóa</button>
                        </form>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<form method="get" class="filter-bar">
    <div><label>Tìm dịch vụ</label><input type="text" name="q" placeholder="Tên hoặc mô tả..." value="<?= clean($search) ?>"></div>
    <div>
        <label>Danh mục</label>
        <select name="category_id">
            <option value="0">Tất cả</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $filterCat === (int) $c['id'] ? 'selected' : '' ?>><?= clean($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label>Trạng thái</label>
        <select name="status">
            <option value="">Tất cả</option>
            <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>>Hoạt động</option>
            <option value="inactive" <?= $filterStatus === 'inactive' ? 'selected' : '' ?>>Ngừng</option>
        </select>
    </div>
    <div><button type="submit" class="btn-primary">Lọc</button></div>
    <?php if ($search !== '' || $filterCat || $filterStatus !== ''): ?>
        <div><a href="<?= SITE_URL ?>/admin/services.php" class="btn-secondary">Xóa lọc</a></div>
    <?php endif; ?>
</form>

<div class="table-wrap">
<table class="data-table">
    <thead><tr><th>Tên</th><th>Danh mục</th><th>Thời gian</th><th>Giá</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($services as $s): ?>
        <tr>
            <td><strong><?= clean($s['name']) ?></strong></td>
            <td><?= clean($s['category_name'] ?? '-') ?></td>
            <td><?= (int) $s['duration_minutes'] ?> phút</td>
            <td><?= formatMoney($s['price']) ?></td>
            <td><span class="badge badge-<?= $s['status'] === 'active' ? 'confirmed' : 'cancelled' ?>"><?= $s['status'] === 'active' ? 'Hoạt động' : 'Ngừng' ?></span></td>
            <td>
                <a href="?edit=<?= (int) $s['id'] ?>" class="btn-small btn-secondary">Sửa</a>
                <form method="post" style="display:inline" onsubmit="return confirm('Xóa dịch vụ này?');">
                    <input type="hidden" name="csrf" value="<?= clean(csrfToken()) ?>">
                    <input type="hidden" name="delete_id" value="<?= (int) $s['id'] ?>">
                    <button type="submit" class="btn-small btn-danger">Xóa</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$services): ?><tr><td colspan="6">Không có dịch vụ phù hợp.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?= renderPagination($page, $totalPages, ['q' => $search, 'category_id' => $filterCat, 'status' => $filterStatus]) ?>

<?php require_once __DIR__ . '/includes/admin_layout_bottom.php'; ?>
