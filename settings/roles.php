<?php
// ============================================
// SETTINGS/ROLES.PHP - Manajemen Role
// ============================================
ob_start(); // Mulai output buffering untuk mencegah error headers already sent

require_once dirname(__DIR__) . '/config/config.php';

if (!isAdmin()) {
    $redirect = (function_exists('base_url')) ? base_url('index.php') : '../index.php';
    header("Location: $redirect");
    exit();
}

$pageTitle = 'Manajemen Role - WMS System';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar.php';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// ============================================
// CEK APAKAH TABEL roles ADA
// ============================================
try {
    $stmt = $db->query("SELECT 1 FROM roles LIMIT 1");
} catch (PDOException $e) {
    die("<div class='alert alert-danger' style='margin: 20px;'>"
        . "<h4 class='alert-heading'>Tabel 'roles' tidak ditemukan!</h4>"
        . "<p>Silakan jalankan SQL berikut untuk membuat tabel yang diperlukan:</p>"
        . "<pre style='background: #f8d7da; padding: 15px; border-radius: 5px;'>"
        . "CREATE TABLE IF NOT EXISTS `roles` (\n"
        . "    `id` INT AUTO_INCREMENT PRIMARY KEY,\n"
        . "    `role_name` VARCHAR(50) NOT NULL UNIQUE,\n"
        . "    `description` TEXT,\n"
        . "    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n"
        . "    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP\n"
        . ");\n\n"
        . "INSERT INTO `roles` (`role_name`, `description`) VALUES\n"
        . "('super admin', 'Super Administrator with full access to all system features'),\n"
        . "('admin', 'Administrator with full access'),\n"
        . "('supervisor', 'Supervisor with management access'),\n"
        . "('manager', 'Manager with operational oversight'),\n"
        . "('checker', 'Checker for inbound/outbound'),\n"
        . "('security', 'Security for residental'),\n"
        . "('qc', 'Quality Control for lab analysis and COA'),\n"
        . "('viewer', 'View-only access');"
        . "</pre>"
        . "<a href='' class='btn btn-danger'>Refresh Halaman</a>"
        . "</div>");
}

// ============================================
// HANDLE DELETE ROLE
// ============================================
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];

        // Ambil nama role
        $query = "SELECT role_name FROM roles WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $role_name = $stmt->fetchColumn();

        // Proteksi role super admin dan admin agar tidak bisa dihapus
        if ($role_name == 'super admin' || $role_name == 'admin') {
            $error = "Role 'super admin' dan 'admin' tidak dapat dihapus!";
        } else {
            // Cek apakah role masih digunakan oleh user
            $query = "SELECT COUNT(*) as total FROM users WHERE role = :role_name";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':role_name', $role_name);
            $stmt->execute();
            $user_count = $stmt->fetchColumn();

            if ($user_count > 0) {
                $error = "Role tidak dapat dihapus karena masih digunakan oleh $user_count user.";
            } else {
                // Hapus role (foreign key cascade akan menghapus permission terkait)
                $query = "DELETE FROM roles WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $id);
                if ($stmt->execute()) {
                    logActivity($_SESSION['user_id'], 'Delete Role', 'roles', $id);
                    $success = "Role berhasil dihapus!";
                }
            }
        }
        header("Location: roles.php?success=deleted");
        exit();
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE EDIT - GET DATA (via AJAX)
// ============================================
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $query = "SELECT * FROM roles WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode($edit_data);
        exit();
    }
}

// ============================================
// HANDLE UPDATE ROLE
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    try {
        $id = $_POST['id'];
        $role_name = trim($_POST['role_name']);
        $description = trim($_POST['description']);

        // Cek duplikasi nama role (kecuali dirinya sendiri)
        $query = "SELECT COUNT(*) as total FROM roles WHERE role_name = :role_name AND id != :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':role_name', $role_name);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            $error = "Nama role sudah digunakan!";
        } else {
            $query = "UPDATE roles SET role_name = :role_name, description = :description WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':role_name', $role_name);
            $stmt->bindParam(':description', $description);
            if ($stmt->execute()) {
                logActivity($_SESSION['user_id'], 'Update Role', 'roles', $id);
                $success = "Role berhasil diupdate!";
                header("Location: roles.php?success=updated");
                exit();
            }
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE ADD ROLE
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    try {
        $role_name = trim($_POST['role_name']);
        $description = trim($_POST['description']);

        // Cek duplikasi nama role
        $query = "SELECT COUNT(*) as total FROM roles WHERE role_name = :role_name";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':role_name', $role_name);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            $error = "Nama role sudah digunakan!";
        } else {
            $query = "INSERT INTO roles (role_name, description) VALUES (:role_name, :description)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':role_name', $role_name);
            $stmt->bindParam(':description', $description);
            if ($stmt->execute()) {
                $role_id = $db->lastInsertId();
                logActivity($_SESSION['user_id'], 'Add Role', 'roles', $role_id);
                $success = "Role berhasil ditambahkan!";
                header("Location: roles.php?success=added");
                exit();
            }
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// AMBIL SEMUA ROLE
// ============================================
$query = "SELECT * FROM roles ORDER BY id";
$stmt = $db->prepare($query);
$stmt->execute();
$roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung jumlah user per role
$user_counts = [];
foreach ($roles as $role) {
    $query = "SELECT COUNT(*) as total FROM users WHERE role = :role_name";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':role_name', $role['role_name']);
    $stmt->execute();
    $user_counts[$role['id']] = $stmt->fetchColumn();
}

// ============================================
// GET SUCCESS/ERROR MESSAGES
// ============================================
if (isset($_GET['success'])) {
    switch($_GET['success']) {
        case 'added': $success = "Role berhasil ditambahkan!"; break;
        case 'updated': $success = "Role berhasil diupdate!"; break;
        case 'deleted': $success = "Role berhasil dihapus!"; break;
    }
}
?>

<!-- Content area -->
<div class="content">
    <!-- Navbar top -->
    <div class="navbar-top">
        <div>
            <h5 class="mb-0"><i class="bi bi-person-badge me-2" style="color: #667eea;"></i> Manajemen Role</h5>
            <p class="text-muted mb-0 mt-1">Kelola role pengguna dan hak akses</p>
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

    <!-- Tombol Tambah Role -->
    <div class="mb-3">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRoleModal">
            <i class="bi bi-plus-circle"></i> Tambah Role Baru
        </button>
    </div>

    <!-- Tabel Daftar Role -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Daftar Role</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="rolesTable">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nama Role</th>
                            <th>Deskripsi</th>
                            <th>Jumlah User</th>
                            <th>Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($roles as $role): ?>
                        <tr>
                            <td><?php echo $role['id']; ?></td>
                            <td><span class="fw-bold"><?php echo htmlspecialchars($role['role_name']); ?></span></td>
                            <td><?php echo htmlspecialchars($role['description'] ?: '-'); ?></td>
                            <td><?php echo $user_counts[$role['id']] ?? 0; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($role['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="editRole(<?php echo $role['id']; ?>)" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a href="menu_access.php?role_id=<?php echo $role['id']; ?>" class="btn btn-sm btn-info" title="Atur Akses">
                                    <i class="bi bi-shield-lock"></i>
                                </a>
                                <?php 
                                $protected_roles = ['super admin', 'admin'];
                                if (in_array($role['role_name'], $protected_roles)): 
                                ?>
                                    <button class="btn btn-sm btn-secondary" disabled title="Role ini tidak dapat dihapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                <?php elseif ($user_counts[$role['id']] == 0): ?>
                                    <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $role['id']; ?>)" class="btn btn-sm btn-danger" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-secondary" disabled title="Tidak dapat dihapus (masih digunakan)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($roles)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <i class="bi bi-inbox fs-1"></i>
                                <p class="mt-2">Belum ada data role.</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Role -->
<div class="modal fade" id="addRoleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Tambah Role Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Role <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="role_name" required placeholder="Contoh: manager">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Deskripsi role..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Role -->
<div class="modal fade" id="editRoleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Edit Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Role <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="role_name" id="edit_role_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="update" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Fungsi untuk mengisi modal edit dengan data via AJAX
function editRole(id) {
    fetch('roles.php?edit=' + id + '&ajax=1')
        .then(response => response.json())
        .then(data => {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_role_name').value = data.role_name;
            document.getElementById('edit_description').value = data.description || '';
            var modal = new bootstrap.Modal(document.getElementById('editRoleModal'));
            modal.show();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Gagal mengambil data role.');
        });
}

function confirmDelete(id) {
    Swal.fire({
        title: 'Hapus Role?',
        text: "Role akan dihapus permanent!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74a3b',
        cancelButtonColor: '#858796',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '?delete=' + id;
        }
    });
}

$(document).ready(function() {
    $('#rolesTable').DataTable({
        pageLength: 25,
        order: [[0, 'asc']],
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Tidak ada data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            zeroRecords: "Tidak ditemukan data",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Next",
                previous: "Prev"
            }
        }
    });
});
</script>

<style>
.btn-sm i {
    font-size: 1rem;
}
</style>

<?php
$scripts = '
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
';
include dirname(__DIR__) . '/layouts/footer.php';
ob_end_flush(); // Kirim output buffer
?>