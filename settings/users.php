<?php
// ============================================
// SETTINGS/USERS.PHP - Manajemen Users dengan Role dari Database
// ============================================
ob_start();
require_once dirname(__DIR__) . '/config/config.php';

if (!isAdmin()) {
    $redirect = (function_exists('base_url')) ? base_url('index.php') : '../index.php';
    header("Location: $redirect");
    exit();
}

$pageTitle = 'Manajemen Users - WMS System';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar.php';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// ============================================
// AMBIL DAFTAR ROLE DARI TABEL roles
// ============================================
$roles = [];
try {
    $query = "SELECT id, role_name FROM roles ORDER BY id";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Tabel 'roles' tidak ditemukan. Silakan jalankan script SQL untuk membuat tabel roles terlebih dahulu.";
}

// ============================================
// HANDLE DELETE USER
// ============================================
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];
        
        // Cek apakah user adalah admin terakhir
        $query = "SELECT COUNT(*) as total FROM users WHERE role = 'admin' AND is_active = 1";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $admin_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $query = "SELECT role FROM users WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user['role'] == 'admin' && $admin_count <= 1) {
            $error = "Tidak dapat menghapus admin terakhir!";
        } else {
            // Soft delete - set is_active = 0
            $query = "UPDATE users SET is_active = 0 WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                logActivity($_SESSION['user_id'], 'Deactivate User', 'users', $id);
                $success = "User berhasil dinonaktifkan!";
            }
        }
        
        header("Location: users.php?success=deleted");
        exit();
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE TOGGLE STATUS
// ============================================
if (isset($_GET['toggle'])) {
    try {
        $id = $_GET['toggle'];
        $status = $_GET['status'];
        
        if ($status == '1') {
            $query = "SELECT role FROM users WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user['role'] == 'admin') {
                $query = "SELECT COUNT(*) as total FROM users WHERE role = 'admin' AND is_active = 1";
                $stmt = $db->prepare($query);
                $stmt->execute();
                $admin_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                
                if ($admin_count <= 1) {
                    $error = "Tidak dapat menonaktifkan admin terakhir!";
                    header("Location: users.php?error=last_admin");
                    exit();
                }
            }
        }
        
        $new_status = ($status == '1') ? 0 : 1;
        
        $query = "UPDATE users SET is_active = :status WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':status', $new_status);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Toggle User Status', 'users', $id);
            $success = "Status user berhasil diubah!";
        }
        
        header("Location: users.php?success=toggled");
        exit();
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE RESET PASSWORD
// ============================================
if (isset($_GET['reset'])) {
    try {
        $id = $_GET['reset'];
        $default_password = password_hash('123456', PASSWORD_DEFAULT);
        $query = "UPDATE users SET password = :password WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':password', $default_password);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Reset Password', 'users', $id);
            $success = "Password berhasil direset ke 123456!";
        }
        header("Location: users.php?success=reset");
        exit();
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE EDIT - GET DATA
// ============================================
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $query = "SELECT * FROM users WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ============================================
// HANDLE UPDATE USER
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    try {
        $id = $_POST['id'];
        $username = $_POST['username'];
        $full_name = $_POST['full_name'];
        $email = $_POST['email'];
        $role = $_POST['role'];
        
        // Validasi panjang role
        if (strlen($role) > 50) {
            $error = "Nama role terlalu panjang!";
        } else {
            // Cek duplicate username
            $query = "SELECT COUNT(*) as total FROM users WHERE username = :username AND id != :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            if ($stmt->fetchColumn() > 0) {
                $error = "Username sudah digunakan!";
            } else {
                // Cek apakah mengubah role admin terakhir
                $query = "SELECT role FROM users WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $id);
                $stmt->execute();
                $old_role = $stmt->fetchColumn();
                
                if ($old_role == 'admin' && $role != 'admin') {
                    $query = "SELECT COUNT(*) as total FROM users WHERE role = 'admin' AND is_active = 1";
                    $stmt = $db->prepare($query);
                    $stmt->execute();
                    $admin_count = $stmt->fetchColumn();
                    if ($admin_count <= 1) {
                        $error = "Tidak dapat mengubah role admin terakhir!";
                    }
                }
                
                if (empty($error)) {
                    $query = "UPDATE users SET username = :username, full_name = :full_name, email = :email, role = :role WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':id', $id);
                    $stmt->bindParam(':username', $username);
                    $stmt->bindParam(':full_name', $full_name);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':role', $role);
                    if ($stmt->execute()) {
                        logActivity($_SESSION['user_id'], 'Update User', 'users', $id);
                        $success = "Data user berhasil diupdate!";
                        header("Location: users.php?success=updated");
                        exit();
                    }
                }
            }
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE ADD USER (dengan validasi)
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    try {
        $username = trim($_POST['username']);
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $role = trim($_POST['role']);
        
        // Validasi panjang role (misal maksimal 50 karakter)
        if (strlen($role) > 50) {
            $error = "Nama role terlalu panjang!";
        } else {
            // Cek duplicate username
            $query = "SELECT COUNT(*) as total FROM users WHERE username = :username";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            if ($stmt->fetchColumn() > 0) {
                $error = "Username sudah digunakan!";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $query = "INSERT INTO users (username, password, full_name, email, role) 
                          VALUES (:username, :password, :full_name, :email, :role)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':username', $username);
                $stmt->bindParam(':password', $hashed_password);
                $stmt->bindParam(':full_name', $full_name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':role', $role);
                if ($stmt->execute()) {
                    $user_id = $db->lastInsertId();
                    logActivity($_SESSION['user_id'], 'Add User', 'users', $user_id);
                    $success = "User berhasil ditambahkan!";
                    header("Location: users.php?success=added");
                    exit();
                }
            }
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE CHANGE PASSWORD (SELF)
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    try {
        $user_id = $_SESSION['user_id'];
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        $query = "SELECT password FROM users WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!password_verify($current_password, $user['password'])) {
            $error = "Password saat ini salah!";
        } elseif ($new_password != $confirm_password) {
            $error = "Konfirmasi password tidak cocok!";
        } elseif (strlen($new_password) < 6) {
            $error = "Password minimal 6 karakter!";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $query = "UPDATE users SET password = :password WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $user_id);
            $stmt->bindParam(':password', $hashed_password);
            if ($stmt->execute()) {
                logActivity($_SESSION['user_id'], 'Change Password', 'users', $user_id);
                $success = "Password berhasil diubah!";
            }
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE IMPORT EXCEL (disederhanakan)
// ============================================
if (isset($_POST['import'])) {
    $success = "Fitur import dalam pengembangan.";
}

// ============================================
// HANDLE EXPORT EXCEL
// ============================================
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    $query = "SELECT * FROM users ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $filename = "users_" . date('Ymd_His') . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    fputcsv($output, ['Username', 'Full Name', 'Email', 'Role', 'Status', 'Last Login', 'Created At']);
    
    foreach ($users as $row) {
        fputcsv($output, [
            $row['username'],
            $row['full_name'],
            $row['email'] ?? '-',
            $row['role'],
            $row['is_active'] ? 'Active' : 'Inactive',
            $row['last_login'] ? date('d/m/Y H:i', strtotime($row['last_login'])) : '-',
            date('d/m/Y H:i', strtotime($row['created_at']))
        ]);
    }
    
    fclose($output);
    exit();
}

// ============================================
// HANDLE EXPORT PDF & PRINT
// ============================================
if (isset($_GET['export']) && $_GET['export'] == 'pdf') {
    header("Location: print_users.php?type=pdf");
    exit();
}
if (isset($_GET['export']) && $_GET['export'] == 'print') {
    header("Location: print_users.php");
    exit();
}

// ============================================
// GET ALL USERS (tanpa created_by)
// ============================================
$query = "SELECT u.*, NULL as created_by_username FROM users u ORDER BY u.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// GET STATISTICS
// ============================================
$query = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive,
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin,
            SUM(CASE WHEN role = 'supervisor' THEN 1 ELSE 0 END) as supervisor,
            SUM(CASE WHEN role = 'checker' THEN 1 ELSE 0 END) as checker,
            SUM(CASE WHEN role = 'security' THEN 1 ELSE 0 END) as security,
            SUM(CASE WHEN role = 'viewer' THEN 1 ELSE 0 END) as viewer
          FROM users";
$stmt = $db->prepare($query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// ============================================
// GET SUCCESS MESSAGES
// ============================================
if (isset($_GET['success'])) {
    switch($_GET['success']) {
        case 'added': $success = "User berhasil ditambahkan!"; break;
        case 'updated': $success = "Data user berhasil diupdate!"; break;
        case 'deleted': $success = "User berhasil dinonaktifkan!"; break;
        case 'toggled': $success = "Status user berhasil diubah!"; break;
        case 'reset': $success = "Password berhasil direset ke 123456!"; break;
    }
}
if (isset($_GET['error'])) {
    switch($_GET['error']) {
        case 'last_admin': $error = "Tidak dapat menonaktifkan admin terakhir!"; break;
    }
}
?>

<!-- Content area -->
<div class="content">
    <div class="navbar-top">
        <div>
            <h5 class="mb-0"><i class="bi bi-people me-2" style="color: #667eea;"></i> Manajemen Users</h5>
            <p class="text-muted mb-0 mt-1">Kelola data pengguna dan hak akses</p>
        </div>
        <div>
            <span class="badge bg-primary p-3"><i class="bi bi-calendar"></i> <?php echo date('d F Y'); ?></span>
        </div>
    </div>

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

    <div class="profile-card">
        <div class="row align-items-center">
            <div class="col-md-2 text-center">
                <div class="profile-icon mx-auto"><i class="bi bi-person-circle"></i></div>
            </div>
            <div class="col-md-6">
                <h4><?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?></h4>
                <p class="mb-1"><i class="bi bi-person-badge"></i> @<?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></p>
                <p class="mb-0"><i class="bi bi-shield"></i> Role: <?php echo ucfirst($_SESSION['role'] ?? ''); ?></p>
            </div>
            <div class="col-md-4 text-end">
                <button type="button" class="btn btn-light" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                    <i class="bi bi-key"></i> Ubah Password
                </button>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #4e73df;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Total Users</p>
                        <h3 class="mb-0"><?php echo $stats['total'] ?? 0; ?></h3>
                        <small class="text-muted">Aktif: <?php echo $stats['active'] ?? 0; ?></small>
                    </div>
                    <div class="stat-icon" style="background: #4e73df;"><i class="bi bi-people"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #e74a3b;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Admin</p>
                        <h3 class="mb-0"><?php echo $stats['admin'] ?? 0; ?></h3>
                        <small class="text-muted">Supervisor: <?php echo $stats['supervisor'] ?? 0; ?></small>
                    </div>
                    <div class="stat-icon" style="background: #e74a3b;"><i class="bi bi-shield"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #4e73df;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Checker</p>
                        <h3 class="mb-0"><?php echo $stats['checker'] ?? 0; ?></h3>
                        <small class="text-muted">Security: <?php echo $stats['security'] ?? 0; ?></small>
                    </div>
                    <div class="stat-icon" style="background: #4e73df;"><i class="bi bi-person-badge"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #858796;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Viewer</p>
                        <h3 class="mb-0"><?php echo $stats['viewer'] ?? 0; ?></h3>
                        <small class="text-muted">Non-Aktif: <?php echo $stats['inactive'] ?? 0; ?></small>
                    </div>
                    <div class="stat-icon" style="background: #858796;"><i class="bi bi-eye"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="form-card">
        <h5 class="mb-4">
            <i class="bi bi-<?php echo isset($edit_data) ? 'pencil-square' : 'person-plus'; ?> me-2" style="color: #667eea;"></i>
            <?php echo isset($edit_data) ? 'Edit User' : 'Tambah User Baru'; ?>
        </h5>
        <form method="POST" action="">
            <?php if(isset($edit_data)): ?>
                <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
            <?php endif; ?>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Username <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="username" 
                           value="<?php echo isset($edit_data) ? htmlspecialchars($edit_data['username']) : ''; ?>" 
                           placeholder="username" 
                           <?php echo isset($edit_data) ? 'readonly' : 'required'; ?>>
                    <?php if(isset($edit_data)): ?>
                        <small class="text-muted">Username tidak dapat diubah</small>
                    <?php endif; ?>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="full_name" 
                           value="<?php echo isset($edit_data) ? htmlspecialchars($edit_data['full_name']) : ''; ?>" 
                           placeholder="Nama lengkap" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" 
                           value="<?php echo isset($edit_data) ? htmlspecialchars($edit_data['email']) : ''; ?>" 
                           placeholder="email@example.com">
                </div>
                <?php if(!isset($edit_data)): ?>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" name="password" 
                           placeholder="Minimal 6 karakter" minlength="6" required>
                    <small class="text-muted">Default: 123456</small>
                </div>
                <?php endif; ?>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Role <span class="text-danger">*</span></label>
                    <select class="form-select" name="role" required>
                        <option value="">-- Pilih Role --</option>
                        <?php foreach ($roles as $role): ?>
                        <option value="<?php echo htmlspecialchars($role['role_name']); ?>" 
                            <?php echo (isset($edit_data) && $edit_data['role'] == $role['role_name']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($role['role_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 mt-3">
                    <?php if(isset($edit_data)): ?>
                        <button type="submit" name="update" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Update User
                        </button>
                        <a href="users.php" class="btn btn-secondary ms-2">
                            <i class="bi bi-x-circle"></i> Batal
                        </a>
                    <?php else: ?>
                        <button type="submit" name="add" class="btn btn-primary">
                            <i class="bi bi-save"></i> Tambah User
                        </button>
                        <button type="reset" class="btn btn-outline-secondary ms-2">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="import-card" onclick="document.getElementById('file_import').click()">
                <i class="bi bi-cloud-upload" style="font-size: 36px; color: #667eea;"></i>
                <h6 class="mt-2">Import Data Users</h6>
                <p class="text-muted small mb-0">Klik untuk upload file CSV</p>
                <form method="POST" enctype="multipart/form-data" id="importForm">
                    <input type="file" name="file_excel" id="file_import" accept=".csv" style="display: none;" onchange="this.form.submit()">
                    <input type="hidden" name="import" value="1">
                </form>
            </div>
            <small class="text-muted">Format CSV: Username, Nama Lengkap, Email, Password, Role</small>
        </div>
        <div class="col-md-6">
            <div class="export-buttons">
                <a href="?export=excel" class="export-btn export-excel"><i class="bi bi-file-earmark-excel"></i> Excel</a>
                <a href="?export=pdf" class="export-btn export-pdf"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                <a href="?export=print" class="export-btn export-print" target="_blank"><i class="bi bi-printer"></i> Print</a>
            </div>
        </div>
    </div>

    <div class="table-card mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0"><i class="bi bi-list-ul me-2" style="color: #667eea;"></i> Daftar Users</h5>
            <span class="badge-total"><i class="bi bi-database"></i> Total: <?php echo count($users); ?> Users</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover" id="usersTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Dibuat Oleh</th>
                        <th width="180">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($users) > 0): ?>
                        <?php $no = 1; ?>
                        <?php foreach($users as $user): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td>
                                <span class="fw-bold"><?php echo htmlspecialchars($user['username']); ?></span>
                                <?php if($user['id'] == $_SESSION['user_id']): ?>
                                    <span class="badge bg-info">Anda</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email'] ?: '-'); ?></td>
                            <td>
                                <span class="role-badge role-<?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if($user['is_active']): ?>
                                    <span class="status-badge status-active"><i class="bi bi-check-circle"></i> Aktif</span>
                                <?php else: ?>
                                    <span class="status-badge status-inactive"><i class="bi bi-x-circle"></i> Non-Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : '-'; ?></td>
                            <td><?php echo $user['created_by_username'] ?: '-'; ?></td>
                            <td>
                                <div class="action-buttons">
                                    <?php if($user['id'] != $_SESSION['user_id']): ?>
                                        <a href="?edit=<?php echo $user['id']; ?>" class="btn btn-sm btn-success action-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <a href="javascript:void(0)" onclick="confirmReset(<?php echo $user['id']; ?>)" class="btn btn-sm btn-warning action-btn" title="Reset Password"><i class="bi bi-key"></i></a>
                                        <a href="?toggle=<?php echo $user['id']; ?>&status=<?php echo $user['is_active']; ?>" class="btn btn-sm btn-info action-btn" title="<?php echo $user['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>">
                                            <i class="bi bi-<?php echo $user['is_active'] ? 'pause-circle' : 'play-circle'; ?>"></i>
                                        </a>
                                        <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $user['id']; ?>)" class="btn btn-sm btn-danger action-btn" title="Nonaktifkan"><i class="bi bi-trash"></i></a>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-secondary action-btn" disabled><i class="bi bi-pencil"></i></button>
                                        <button class="btn btn-sm btn-secondary action-btn" disabled><i class="bi bi-key"></i></button>
                                        <button class="btn btn-sm btn-secondary action-btn" disabled><i class="bi bi-pause-circle"></i></button>
                                        <button class="btn btn-sm btn-secondary action-btn" disabled><i class="bi bi-trash"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="9" class="text-center py-5"><i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i><h6 class="mt-3">Belum ada data user</h6></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Change Password -->
<div class="modal fade" id="changePasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-key me-2"></i> Ubah Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Password Saat Ini</label>
                        <input type="password" class="form-control" name="current_password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" class="form-control" name="new_password" minlength="6" required>
                        <small class="text-muted">Minimal 6 karakter</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" class="form-control" name="confirm_password" minlength="6" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="change_password" class="btn btn-primary">Ubah Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.profile-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 20px; padding: 25px; margin-bottom: 30px; }
.profile-icon { width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 40px; }
.stat-card { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); margin-bottom: 30px; border-left: 5px solid; transition: all 0.3s; height: 100%; }
.stat-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
.stat-icon { width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 24px; color: white; }
.form-card, .table-card { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); margin-bottom: 30px; border: 1px solid rgba(0,0,0,0.05); }
.import-card { background: #f8f9fc; border: 2px dashed #667eea; border-radius: 15px; padding: 20px; text-align: center; cursor: pointer; transition: all 0.3s; }
.import-card:hover { background: #e8f0fe; border-color: #764ba2; }
.export-buttons { display: flex; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
.export-btn { padding: 10px 20px; border-radius: 10px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; border: none; color: white; transition: all 0.3s; text-decoration: none; }
.export-excel { background: #1cc88a; }
.export-pdf { background: #e74a3b; }
.export-print { background: #36b9cc; }
.export-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); color: white; }
.action-buttons { display: flex; gap: 5px; flex-wrap: wrap; }
.action-btn { width: 36px; height: 36px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 10px; font-size: 14px; }
.badge-total { background: #667eea; color: white; padding: 10px 20px; border-radius: 20px; font-size: 14px; display: inline-block; }
.status-badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; display: inline-block; }
.status-active { background: #d4edda; color: #155724; }
.status-inactive { background: #f8d7da; color: #721c24; }
.role-badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; color: white; display: inline-block; }
.role-admin { background: #e74a3b; }
.role-supervisor { background: #f6c23e; color: #333; }
.role-checker { background: #4e73df; }
.role-security { background: #1cc88a; }
.role-viewer { background: #858796; }
.role-super_admin { background: #e74a3b; }
.role-manager { background: #36b9cc; }
.role-qc { background: #1cc88a; }
</style>

<script>
function confirmDelete(id) {
    Swal.fire({
        title: 'Nonaktifkan User?',
        text: "User akan dinonaktifkan dan tidak dapat login!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74a3b',
        cancelButtonColor: '#858796',
        confirmButtonText: 'Ya, Nonaktifkan!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '?delete=' + id;
        }
    });
}
function confirmReset(id) {
    Swal.fire({
        title: 'Reset Password?',
        text: "Password akan direset ke 123456!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#f6c23e',
        cancelButtonColor: '#858796',
        confirmButtonText: 'Ya, Reset!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '?reset=' + id;
        }
    });
}
$(document).ready(function() {
    $('#usersTable').DataTable({
        pageLength: 25,
        order: [[0, 'asc']],
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Tidak ada data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            zeroRecords: "Tidak ditemukan data",
            paginate: { first: "Pertama", last: "Terakhir", next: "Next", previous: "Prev" }
        }
    });
});
</script>

<?php
$scripts = '
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
';
include dirname(__DIR__) . '/layouts/footer.php';
ob_end_flush();
?>