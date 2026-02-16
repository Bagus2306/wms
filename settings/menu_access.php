<?php
// ============================================
// SETTINGS/MENU_ACCESS.PHP - Manajemen Akses Menu per Role
// ============================================
require_once dirname(__DIR__) . '/config/config.php';

if (!isAdmin()) {
    $redirect = (function_exists('base_url')) ? base_url('index.php') : '../index.php';
    header("Location: $redirect");
    exit();
}

$pageTitle = 'Manajemen Akses Menu - WMS System';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar.php';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// ============================================
// AMBIL DAFTAR ROLE
// ============================================
$query = "SELECT * FROM roles ORDER BY id";
$stmt = $db->prepare($query);
$stmt->execute();
$roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// DAFTAR MENU (hardcoded sesuai sidebar)
// ============================================
$menus = [
    ['id' => 1, 'menu_name' => 'Dashboard', 'parent' => null],
    ['id' => 2, 'menu_name' => 'Raw Material', 'parent' => null],
    ['id' => 3, 'menu_name' => 'RM - Master Item', 'parent' => 2],
    ['id' => 4, 'menu_name' => 'RM - Barang Masuk', 'parent' => 2],
    ['id' => 5, 'menu_name' => 'RM - Barang Keluar', 'parent' => 2],
    ['id' => 6, 'menu_name' => 'RM - Stock Report', 'parent' => 2],
    ['id' => 7, 'menu_name' => 'Packaging Material', 'parent' => null],
    ['id' => 8, 'menu_name' => 'PM - Master Item', 'parent' => 7],
    ['id' => 9, 'menu_name' => 'PM - Barang Masuk', 'parent' => 7],
    ['id' => 10, 'menu_name' => 'PM - Barang Keluar', 'parent' => 7],
    ['id' => 11, 'menu_name' => 'Finish Goods', 'parent' => null],
    ['id' => 12, 'menu_name' => 'FG - Barang Masuk', 'parent' => 11],
    ['id' => 13, 'menu_name' => 'FG - Barang Keluar', 'parent' => 11],
    ['id' => 14, 'menu_name' => 'FG - Racking', 'parent' => 11],
    ['id' => 15, 'menu_name' => 'FG - Lab Release', 'parent' => 11],
    ['id' => 16, 'menu_name' => 'FG - Stock Report', 'parent' => 11],
    ['id' => 17, 'menu_name' => 'Production', 'parent' => null],
    ['id' => 18, 'menu_name' => 'SPV Produksi', 'parent' => 17],
    ['id' => 19, 'menu_name' => 'Driver Forklift', 'parent' => 17],
    ['id' => 20, 'menu_name' => 'Group', 'parent' => 17],
    ['id' => 21, 'menu_name' => 'Checker Produksi', 'parent' => 17],
    ['id' => 22, 'menu_name' => 'Input BPB', 'parent' => 17],
    ['id' => 23, 'menu_name' => 'Monitoring BPB', 'parent' => 17],
    ['id' => 24, 'menu_name' => 'Dashboard Produksi', 'parent' => 17],
    ['id' => 25, 'menu_name' => 'Quality Control', 'parent' => null],
    ['id' => 26, 'menu_name' => 'QC - Pending Analysis', 'parent' => 25],
    ['id' => 27, 'menu_name' => 'QC - Lab Analysis', 'parent' => 25],
    ['id' => 28, 'menu_name' => 'QC - COA Release', 'parent' => 25],
    ['id' => 29, 'menu_name' => 'QC - COA History', 'parent' => 25],
    ['id' => 30, 'menu_name' => 'Master Data', 'parent' => null],
    ['id' => 31, 'menu_name' => 'Database FG', 'parent' => 30],
    ['id' => 32, 'menu_name' => 'Supplier', 'parent' => 30],
    ['id' => 33, 'menu_name' => 'Settings', 'parent' => null],
    ['id' => 34, 'menu_name' => 'Settings - Akses Menu', 'parent' => 33],
    ['id' => 35, 'menu_name' => 'Settings - User Management', 'parent' => 33],
    ['id' => 36, 'menu_name' => 'Settings - Create User', 'parent' => 33],
    ['id' => 37, 'menu_name' => 'Settings - Role Management', 'parent' => 33],
    ['id' => 38, 'menu_name' => 'Settings - Create Role', 'parent' => 33],
    ['id' => 39, 'menu_name' => 'Settings - Permissions', 'parent' => 33],
    ['id' => 40, 'menu_name' => 'Settings - Parameter', 'parent' => 33],
    ['id' => 41, 'menu_name' => 'Settings - Activity Logs', 'parent' => 33],
];

// Fungsi membangun tree menu
function buildMenuTree($menus, $parentId = null) {
    $branch = [];
    foreach ($menus as $menu) {
        if ($menu['parent'] == $parentId) {
            $children = buildMenuTree($menus, $menu['id']);
            if ($children) {
                $menu['children'] = $children;
            }
            $branch[] = $menu;
        }
    }
    return $branch;
}
$menuTree = buildMenuTree($menus);

// ============================================
// HANDLE PILIH ROLE
// ============================================
$selected_role_id = isset($_GET['role_id']) ? (int)$_GET['role_id'] : (count($roles) > 0 ? $roles[0]['id'] : 0);
$selected_role_name = '';
foreach ($roles as $r) {
    if ($r['id'] == $selected_role_id) {
        $selected_role_name = $r['role_name'];
        break;
    }
}

// ============================================
// HANDLE SIMPAN PERMISSION
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_permissions'])) {
    try {
        $role_id = $_POST['role_id'];
        $permissions = $_POST['perms'] ?? [];

        // Hapus semua permission lama untuk role ini
        $query = "DELETE FROM role_permissions WHERE role_id = :role_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':role_id', $role_id);
        $stmt->execute();

        // Insert permission baru
        $insert = "INSERT INTO role_permissions (role_id, menu_id, can_access, can_create, can_modify, can_delete) VALUES (:role_id, :menu_id, :access, :create, :modify, :delete)";
        $stmt = $db->prepare($insert);

        foreach ($permissions as $menu_id => $perms) {
            $access = isset($perms['access']) ? 1 : 0;
            $create = isset($perms['create']) ? 1 : 0;
            $modify = isset($perms['modify']) ? 1 : 0;
            $delete = isset($perms['delete']) ? 1 : 0;

            $stmt->bindParam(':role_id', $role_id);
            $stmt->bindParam(':menu_id', $menu_id);
            $stmt->bindParam(':access', $access);
            $stmt->bindParam(':create', $create);
            $stmt->bindParam(':modify', $modify);
            $stmt->bindParam(':delete', $delete);
            $stmt->execute();
        }

        logActivity($_SESSION['user_id'], 'Update Menu Access', 'role_permissions', $role_id);
        $success = "Hak akses untuk role <strong>" . htmlspecialchars($selected_role_name) . "</strong> berhasil disimpan!";
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// AMBIL PERMISSION YANG SUDAH ADA
// ============================================
$existing_perms = [];
if ($selected_role_id) {
    $query = "SELECT menu_id, can_access, can_create, can_modify, can_delete FROM role_permissions WHERE role_id = :role_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':role_id', $selected_role_id);
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $existing_perms[$row['menu_id']] = [
            'access' => $row['can_access'],
            'create' => $row['can_create'],
            'modify' => $row['can_modify'],
            'delete' => $row['can_delete']
        ];
    }
}
?>

<!-- Content area -->
<div class="content">
    <!-- Navbar top -->
    <div class="navbar-top">
        <div>
            <h5 class="mb-0"><i class="bi bi-diagram-3 me-2" style="color: #667eea;"></i> Manajemen Akses Menu</h5>
            <p class="text-muted mb-0 mt-1">Atur hak akses setiap role terhadap menu dan fitur</p>
        </div>
        <div>
            <span class="badge bg-primary p-3"><i class="bi bi-calendar"></i> <?php echo date('d F Y'); ?></span>
        </div>
    </div>

    <!-- Alert messages -->
    <?php if($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Pilih Role -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Pilih Role</label>
                    <select class="form-select" name="role_id" onchange="this.form.submit()">
                        <?php foreach ($roles as $role): ?>
                        <option value="<?php echo $role['id']; ?>" <?php echo $role['id'] == $selected_role_id ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($role['role_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary">Tampilkan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Form Permissions -->
    <?php if ($selected_role_id): ?>
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Pengaturan Akses Menu untuk Role: <strong><?php echo htmlspecialchars($selected_role_name); ?></strong></h5>
        </div>
        <div class="card-body">
            <form method="POST" id="permissionForm">
                <input type="hidden" name="role_id" value="<?php echo $selected_role_id; ?>">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-light">
                            <tr>
                                <th width="300">Menu Name</th>
                                <th class="text-center">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="checkAllAccess" onclick="toggleAll('access')">
                                        <label class="form-check-label" for="checkAllAccess">All</label>
                                    </div>
                                    <small>Can Access</small>
                                </th>
                                <th class="text-center">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="checkAllCreate" onclick="toggleAll('create')">
                                        <label class="form-check-label" for="checkAllCreate">All</label>
                                    </div>
                                    <small>Can Create</small>
                                </th>
                                <th class="text-center">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="checkAllModify" onclick="toggleAll('modify')">
                                        <label class="form-check-label" for="checkAllModify">All</label>
                                    </div>
                                    <small>Can Modify</small>
                                </th>
                                <th class="text-center">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="checkAllDelete" onclick="toggleAll('delete')">
                                        <label class="form-check-label" for="checkAllDelete">All</label>
                                    </div>
                                    <small>Can Delete</small>
                                </th>
                                <th class="text-center">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="checkAllRestricted" onclick="toggleAll('restricted')">
                                        <label class="form-check-label" for="checkAllRestricted">All</label>
                                    </div>
                                    <small>Restricted</small>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Fungsi rekursif untuk menampilkan menu tree
                            function renderMenuRow($menu, $existing_perms, $level = 0) {
                                $indent = str_repeat('&nbsp;&nbsp;&nbsp;', $level);
                                $menu_id = $menu['id'];
                                $access_checked = isset($existing_perms[$menu_id]['access']) && $existing_perms[$menu_id]['access'] ? 'checked' : '';
                                $create_checked = isset($existing_perms[$menu_id]['create']) && $existing_perms[$menu_id]['create'] ? 'checked' : '';
                                $modify_checked = isset($existing_perms[$menu_id]['modify']) && $existing_perms[$menu_id]['modify'] ? 'checked' : '';
                                $delete_checked = isset($existing_perms[$menu_id]['delete']) && $existing_perms[$menu_id]['delete'] ? 'checked' : '';

                                $restricted_checked = (!$access_checked && !$create_checked && !$modify_checked && !$delete_checked) ? 'checked' : '';

                                echo '<tr>';
                                echo '<td>' . $indent . ' ' . htmlspecialchars($menu['menu_name']) . '</td>';
                                echo '<td class="text-center">';
                                echo '<input class="form-check-input permission-access" type="checkbox" name="perms[' . $menu_id . '][access]" value="1" ' . $access_checked . ' onchange="updateRestricted(' . $menu_id . ')">';
                                echo '</td>';
                                echo '<td class="text-center">';
                                echo '<input class="form-check-input permission-create" type="checkbox" name="perms[' . $menu_id . '][create]" value="1" ' . $create_checked . ' onchange="updateRestricted(' . $menu_id . ')">';
                                echo '</td>';
                                echo '<td class="text-center">';
                                echo '<input class="form-check-input permission-modify" type="checkbox" name="perms[' . $menu_id . '][modify]" value="1" ' . $modify_checked . ' onchange="updateRestricted(' . $menu_id . ')">';
                                echo '</td>';
                                echo '<td class="text-center">';
                                echo '<input class="form-check-input permission-delete" type="checkbox" name="perms[' . $menu_id . '][delete]" value="1" ' . $delete_checked . ' onchange="updateRestricted(' . $menu_id . ')">';
                                echo '</td>';
                                echo '<td class="text-center">';
                                echo '<input class="form-check-input permission-restricted" type="checkbox" id="restricted_' . $menu_id . '" onchange="toggleRestricted(' . $menu_id . ')" ' . $restricted_checked . '>';
                                echo '</td>';
                                echo '</tr>';

                                if (isset($menu['children'])) {
                                    foreach ($menu['children'] as $child) {
                                        renderMenuRow($child, $existing_perms, $level + 1);
                                    }
                                }
                            }

                            foreach ($menuTree as $menu) {
                                renderMenuRow($menu, $existing_perms, 0);
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <button type="submit" name="save_permissions" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Perubahan</button>
                    <a href="roles.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali ke Daftar Role</a>
                </div>
            </form>
        </div>
    </div>
    <?php else: ?>
    <div class="alert alert-warning">Belum ada role yang tersedia. Silakan tambah role terlebih dahulu.</div>
    <?php endif; ?>
</div>

<script>
// Fungsi untuk toggle semua checkbox pada kolom tertentu
function toggleAll(perm) {
    let checked = document.getElementById('checkAll' + perm.charAt(0).toUpperCase() + perm.slice(1)).checked;
    let checkboxes = document.querySelectorAll('.permission-' + perm);
    checkboxes.forEach(cb => cb.checked = checked);
    // Update restricted status untuk setiap baris
    document.querySelectorAll('[id^="restricted_"]').forEach(rest => {
        let menuId = rest.id.replace('restricted_', '');
        updateRestricted(menuId);
    });
}

// Fungsi untuk mengupdate checkbox restricted berdasarkan permission lain
function updateRestricted(menuId) {
    let access = document.querySelector('input[name="perms[' + menuId + '][access]"]');
    let create = document.querySelector('input[name="perms[' + menuId + '][create]"]');
    let modify = document.querySelector('input[name="perms[' + menuId + '][modify]"]');
    let deletePerm = document.querySelector('input[name="perms[' + menuId + '][delete]"]');
    let restricted = document.getElementById('restricted_' + menuId);

    if (access && create && modify && deletePerm && restricted) {
        if (access.checked || create.checked || modify.checked || deletePerm.checked) {
            restricted.checked = false;
        } else {
            restricted.checked = true;
        }
    }
}

// Fungsi untuk toggle restricted: jika dicentang, semua permission lain tidak dicentang
function toggleRestricted(menuId) {
    let restricted = document.getElementById('restricted_' + menuId);
    let access = document.querySelector('input[name="perms[' + menuId + '][access]"]');
    let create = document.querySelector('input[name="perms[' + menuId + '][create]"]');
    let modify = document.querySelector('input[name="perms[' + menuId + '][modify]"]');
    let deletePerm = document.querySelector('input[name="perms[' + menuId + '][delete]"]');

    if (restricted && restricted.checked) {
        if (access) access.checked = false;
        if (create) create.checked = false;
        if (modify) modify.checked = false;
        if (deletePerm) deletePerm.checked = false;
    }
}

// Panggil updateRestricted untuk semua menu saat halaman dimuat
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('[id^="restricted_"]').forEach(rest => {
        let menuId = rest.id.replace('restricted_', '');
        updateRestricted(menuId);
    });
});
</script>

<style>
/* Tambahan style untuk tabel permission */
.table th, .table td {
    vertical-align: middle;
}
.permission-access, .permission-create, .permission-modify, .permission-delete, .permission-restricted {
    transform: scale(1.2);
    cursor: pointer;
}
</style>

<?php
$scripts = '
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
';
include dirname(__DIR__) . '/layouts/footer.php';
?>