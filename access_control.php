<?php
require_once 'config/config.php';
require_once 'config/permission.php';

if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$perm = new Permission($_SESSION['user_id']);

$success = '';
$error = '';

// ============================================
// HANDLE UPDATE PERMISSIONS
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_permissions'])) {
    try {
        $role_id = $_POST['role_id'];
        $permissions = $_POST['permissions'] ?? [];
        
        $db->beginTransaction();
        
        // Hapus permission lama
        $query = "DELETE FROM permissions WHERE role_id = :role_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':role_id', $role_id);
        $stmt->execute();
        
        // Insert permission baru
        foreach ($permissions as $menu_id => $actions) {
            $can_view = isset($actions['view']) ? 1 : 0;
            $can_create = isset($actions['create']) ? 1 : 0;
            $can_edit = isset($actions['edit']) ? 1 : 0;
            $can_delete = isset($actions['delete']) ? 1 : 0;
            $can_export = isset($actions['export']) ? 1 : 0;
            $can_print = isset($actions['print']) ? 1 : 0;
            
            // Pastikan minimal can_view = 1 jika menu diaktifkan
            if ($can_view == 0 && ($can_create == 1 || $can_edit == 1 || $can_delete == 1 || $can_export == 1 || $can_print == 1)) {
                $can_view = 1;
            }
            
            $query = "INSERT INTO permissions (role_id, menu_id, can_view, can_create, can_edit, can_delete, can_export, can_print) 
                      VALUES (:role_id, :menu_id, :can_view, :can_create, :can_edit, :can_delete, :can_export, :can_print)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':role_id', $role_id);
            $stmt->bindParam(':menu_id', $menu_id);
            $stmt->bindParam(':can_view', $can_view);
            $stmt->bindParam(':can_create', $can_create);
            $stmt->bindParam(':can_edit', $can_edit);
            $stmt->bindParam(':can_delete', $can_delete);
            $stmt->bindParam(':can_export', $can_export);
            $stmt->bindParam(':can_print', $can_print);
            $stmt->execute();
        }
        
        logActivity($_SESSION['user_id'], 'Update Permissions', 'permissions', $role_id);
        $db->commit();
        $success = "Hak akses untuk role berhasil diperbarui!";
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE RESET TO DEFAULT
// ============================================
if (isset($_GET['reset'])) {
    try {
        $role_id = $_GET['reset'];
        
        // Hapus permission lama
        $query = "DELETE FROM permissions WHERE role_id = :role_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':role_id', $role_id);
        $stmt->execute();
        
        // Insert default permissions berdasarkan role
        if ($role_id == 1) { // Admin
            $query = "INSERT INTO permissions (role_id, menu_id, can_view, can_create, can_edit, can_delete, can_export, can_print)
                      SELECT 1, menu_id, 1, 1, 1, 1, 1, 1 FROM menu";
            $stmt = $db->prepare($query);
            $stmt->execute();
        } elseif ($role_id == 2) { // Supervisor
            $query = "INSERT INTO permissions (role_id, menu_id, can_view, can_create, can_edit, can_delete, can_export, can_print) VALUES
                      (2, 'dashboard', 1, 0, 0, 0, 0, 0),
                      (2, 'raw_material', 1, 0, 0, 0, 0, 0),
                      (2, 'rm_items', 1, 0, 0, 0, 0, 1),
                      (2, 'rm_inbound', 1, 1, 0, 0, 1, 1),
                      (2, 'rm_outbound', 1, 1, 0, 0, 1, 1),
                      (2, 'rm_stock', 1, 0, 0, 0, 1, 1),
                      (2, 'packaging_material', 1, 0, 0, 0, 0, 0),
                      (2, 'pm_items', 1, 0, 0, 0, 0, 1),
                      (2, 'pm_inbound', 1, 1, 0, 0, 1, 1),
                      (2, 'pm_outbound', 1, 1, 0, 0, 1, 1),
                      (2, 'pm_stock', 1, 0, 0, 0, 1, 1),
                      (2, 'finish_goods', 1, 0, 0, 0, 0, 0),
                      (2, 'fg_items', 1, 0, 0, 0, 0, 1),
                      (2, 'fg_inbound', 1, 1, 0, 0, 1, 1),
                      (2, 'fg_outbound', 1, 1, 0, 0, 1, 1),
                      (2, 'racking', 1, 1, 0, 0, 0, 1),
                      (2, 'fg_release', 1, 1, 0, 0, 0, 1),
                      (2, 'fg_stock', 1, 0, 0, 0, 1, 1),
                      (2, 'production', 1, 0, 0, 0, 0, 0),
                      (2, 'prod_dashboard', 1, 0, 0, 0, 0, 1),
                      (2, 'prod_spv_produksi', 1, 0, 0, 0, 0, 1),
                      (2, 'prod_driver_forklift', 1, 0, 0, 0, 0, 1),
                      (2, 'prod_group_produksi', 1, 0, 0, 0, 0, 1),
                      (2, 'prod_checker_produksi', 1, 0, 0, 0, 0, 1),
                      (2, 'prod_bpb', 1, 1, 0, 0, 1, 1),
                      (2, 'prod_monitoring', 1, 0, 0, 0, 1, 1),
                      (2, 'residental', 1, 1, 0, 0, 1, 1),
                      (2, 'estimasi', 1, 0, 0, 0, 1, 1)";
            $stmt = $db->prepare($query);
            $stmt->execute();
        } elseif ($role_id == 3) { // Checker
            $query = "INSERT INTO permissions (role_id, menu_id, can_view, can_create, can_edit, can_delete, can_export, can_print) VALUES
                      (3, 'dashboard', 1, 0, 0, 0, 0, 0),
                      (3, 'rm_inbound', 1, 1, 0, 0, 1, 1),
                      (3, 'rm_outbound', 1, 1, 0, 0, 1, 1),
                      (3, 'rm_stock', 1, 0, 0, 0, 1, 1),
                      (3, 'pm_inbound', 1, 1, 0, 0, 1, 1),
                      (3, 'pm_outbound', 1, 1, 0, 0, 1, 1),
                      (3, 'pm_stock', 1, 0, 0, 0, 1, 1),
                      (3, 'fg_inbound', 1, 1, 0, 0, 1, 1),
                      (3, 'fg_outbound', 1, 1, 0, 0, 1, 1),
                      (3, 'racking', 1, 1, 0, 0, 0, 1),
                      (3, 'fg_stock', 1, 0, 0, 0, 1, 1),
                      (3, 'prod_dashboard', 1, 0, 0, 0, 0, 1),
                      (3, 'prod_bpb', 1, 1, 0, 0, 1, 1),
                      (3, 'prod_monitoring', 1, 0, 0, 0, 1, 1),
                      (3, 'residental', 1, 0, 0, 0, 1, 1),
                      (3, 'estimasi', 1, 0, 0, 0, 1, 1)";
            $stmt = $db->prepare($query);
            $stmt->execute();
        } elseif ($role_id == 4) { // Security
            $query = "INSERT INTO permissions (role_id, menu_id, can_view, can_create, can_edit, can_delete, can_export, can_print) VALUES
                      (4, 'dashboard', 1, 0, 0, 0, 0, 0),
                      (4, 'residental', 1, 1, 1, 0, 1, 1)";
            $stmt = $db->prepare($query);
            $stmt->execute();
        } elseif ($role_id == 5) { // Viewer
            $query = "INSERT INTO permissions (role_id, menu_id, can_view, can_create, can_edit, can_delete, can_export, can_print) VALUES
                      (5, 'dashboard', 1, 0, 0, 0, 0, 0),
                      (5, 'rm_stock', 1, 0, 0, 0, 1, 1),
                      (5, 'pm_stock', 1, 0, 0, 0, 1, 1),
                      (5, 'fg_stock', 1, 0, 0, 0, 1, 1),
                      (5, 'prod_dashboard', 1, 0, 0, 0, 0, 1),
                      (5, 'prod_monitoring', 1, 0, 0, 0, 1, 1),
                      (5, 'residental', 1, 0, 0, 0, 1, 1),
                      (5, 'estimasi', 1, 0, 0, 0, 1, 1)";
            $stmt = $db->prepare($query);
            $stmt->execute();
        }
        
        logActivity($_SESSION['user_id'], 'Reset Permissions', 'permissions', $role_id);
        $success = "Hak akses berhasil direset ke default!";
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE COPY PERMISSIONS
// ============================================
if (isset($_GET['copy_from']) && isset($_GET['copy_to'])) {
    try {
        $from_role = $_GET['copy_from'];
        $to_role = $_GET['copy_to'];
        
        $db->beginTransaction();
        
        // Hapus permission target
        $query = "DELETE FROM permissions WHERE role_id = :role_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':role_id', $to_role);
        $stmt->execute();
        
        // Copy dari source
        $query = "INSERT INTO permissions (role_id, menu_id, can_view, can_create, can_edit, can_delete, can_export, can_print)
                  SELECT :to_role, menu_id, can_view, can_create, can_edit, can_delete, can_export, can_print
                  FROM permissions WHERE role_id = :from_role";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':to_role', $to_role);
        $stmt->bindParam(':from_role', $from_role);
        $stmt->execute();
        
        $db->commit();
        $success = "Hak akses berhasil disalin!";
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// GET DATA - PERBAIKAN SEMUA QUERY
// ============================================
$selected_role = isset($_GET['role']) ? $_GET['role'] : 2; // Default Supervisor

// PERBAIKAN: Get all roles - tanpa JOIN yang menyebabkan ambigu
$roles = [
    ['role_id' => 1, 'role_name' => 'Administrator', 'user_count' => 0],
    ['role_id' => 2, 'role_name' => 'Supervisor', 'user_count' => 0],
    ['role_id' => 3, 'role_name' => 'Checker', 'user_count' => 0],
    ['role_id' => 4, 'role_name' => 'Security', 'user_count' => 0],
    ['role_id' => 5, 'role_name' => 'Viewer', 'user_count' => 0]
];

// Hitung user per role
foreach ($roles as $key => $role) {
    $query = "SELECT COUNT(*) as total FROM users WHERE role = :role AND is_active = 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':role', $role['role_id']);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $roles[$key]['user_count'] = $result['total'];
}

// Get all menus with parent info
$query = "SELECT m.*, p.menu_name as parent_name
          FROM menu m
          LEFT JOIN menu p ON m.parent_id = p.id
          WHERE m.is_active = 1
          ORDER BY m.menu_order";
$stmt = $db->prepare($query);
$stmt->execute();
$all_menus = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get permissions for selected role
$query = "SELECT * FROM permissions WHERE role_id = :role_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':role_id', $selected_role);
$stmt->execute();
$permissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$perm_map = [];
foreach ($permissions as $p) {
    $perm_map[$p['menu_id']] = [
        'view' => (int)$p['can_view'],
        'create' => (int)$p['can_create'],
        'edit' => (int)$p['can_edit'],
        'delete' => (int)$p['can_delete'],
        'export' => (int)$p['can_export'],
        'print' => (int)$p['can_print']
    ];
}

// PERBAIKAN: Get users with this role - tanpa JOIN
$query = "SELECT id, username, full_name, last_login 
          FROM users 
          WHERE role = :role AND is_active = 1 
          ORDER BY full_name";
$stmt = $db->prepare($query);
$stmt->bindParam(':role', $selected_role);
$stmt->execute();
$users_with_role = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Manajemen Hak Akses - WMS System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            background: #f8f9fc; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .wrapper { display: flex; }
        
        .sidebar {
            width: 280px;
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            position: fixed;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
            z-index: 1000;
        }
        
        .content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
            background: #f8f9fc;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 100%;
                position: relative;
                min-height: auto;
            }
            .content {
                margin-left: 0;
                padding: 15px;
            }
            .wrapper {
                flex-direction: column;
            }
        }
        
        .sidebar-header {
            padding: 25px;
            background: rgba(0,0,0,0.1);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header h3 {
            color: white;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .sidebar-menu {
            padding: 20px;
        }
        
        .sidebar-menu ul {
            list-style: none;
            padding: 0;
        }
        
        .sidebar-menu ul li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu ul li a {
            padding: 12px 15px;
            display: block;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .sidebar-menu ul li a:hover {
            background: rgba(255,255,255,0.15);
            color: white;
            transform: translateX(5px);
        }
        
        .sidebar-menu ul li a.active {
            background: rgba(255,255,255,0.2);
            color: white;
            font-weight: 600;
        }
        
        .sidebar-menu ul li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .navbar-top {
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .role-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .role-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            border-left: 5px solid;
            transition: all 0.3s;
            cursor: pointer;
            position: relative;
        }
        
        .role-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .role-card.active {
            border-left-color: #667eea;
            background: linear-gradient(135deg, #f8f9fc 0%, #ffffff 100%);
            box-shadow: 0 5px 20px rgba(102,126,234,0.2);
        }
        
        .role-card .role-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-bottom: 15px;
        }
        
        .role-badge {
            position: absolute;
            top: 15px;
            right: 15px;
        }
        
        .permission-container {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .menu-group {
            margin-bottom: 25px;
            border: 1px solid #e0e0e0;
            border-radius: 15px;
            overflow: hidden;
        }
        
        .menu-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .menu-header i {
            font-size: 20px;
        }
        
        .menu-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
        }
        
        .menu-item:last-child {
            border-bottom: none;
        }
        
        .menu-item:hover {
            background: #f8f9fc;
        }
        
        .menu-info {
            display: flex;
            align-items: center;
            gap: 15px;
            flex: 1;
        }
        
        .menu-icon {
            width: 36px;
            height: 36px;
            background: #f8f9fc;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #667eea;
        }
        
        .menu-title {
            font-weight: 600;
        }
        
        .menu-url {
            font-size: 12px;
            color: #999;
        }
        
        .permission-checkbox {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .form-check {
            padding: 5px 10px;
            border-radius: 8px;
            background: #f8f9fc;
            margin-right: 0;
        }
        
        .form-check-input {
            cursor: pointer;
        }
        
        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }
        
        .form-check-label {
            cursor: pointer;
            font-size: 13px;
        }
        
        .btn-action {
            padding: 8px 16px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .user-list {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .user-badge {
            background: #e8f0fe;
            color: #667eea;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
        }
        
        .alert {
            border-radius: 15px;
            border: none;
            padding: 20px 25px;
            animation: slideIn 0.5s ease;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .select-all-bar {
            background: #f8f9fc;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .badge-permission {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 11px;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>WMS System</h3>
                <p style="color: rgba(255,255,255,0.8); margin: 0;">Warehouse Management</p>
            </div>
            
            <div class="sidebar-menu">
                <ul>
                    <li><a href="index.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                    
                    <li style="margin-top: 20px; color: rgba(255,255,255,0.5); font-size: 12px; padding-left: 15px;">
                        ADMINISTRATOR
                    </li>
                    <li><a href="users.php"><i class="bi bi-people"></i> Users</a></li>
                    <li><a href="access_control.php" class="active"><i class="bi bi-shield-lock"></i> Hak Akses</a></li>
                    <li><a href="checkers.php"><i class="bi bi-person-badge"></i> Checkers</a></li>
                    <li><a href="suppliers.php"><i class="bi bi-building"></i> Suppliers</a></li>
                    <li><a href="spv.php"><i class="bi bi-person-check"></i> Supervisor</a></li>
                    <li><a href="parameters.php"><i class="bi bi-sliders"></i> Parameters</a></li>
                    <li><a href="logs.php"><i class="bi bi-journal-text"></i> Activity Logs</a></li>
                    
                    <li style="margin-top: 20px;"><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                </ul>
                
                <div style="position: absolute; bottom: 30px; left: 25px; right: 25px;">
                    <hr style="border-color: rgba(255,255,255,0.1);">
                    <div style="color: rgba(255,255,255,0.8);">
                        <i class="bi bi-person-circle"></i> <?php echo $_SESSION['full_name']; ?><br>
                        <span style="font-size: 12px; color: rgba(255,255,255,0.6);">
                            <?php echo ucfirst($_SESSION['role']); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Content -->
        <div class="content">
            <div class="navbar-top">
                <div>
                    <h5 class="mb-0"><i class="bi bi-shield-lock me-2" style="color: #667eea;"></i> Manajemen Hak Akses</h5>
                    <p class="text-muted mb-0 mt-1">Atur permission untuk setiap role pengguna</p>
                </div>
                <div>
                    <span class="badge bg-primary p-3">
                        <i class="bi bi-calendar"></i> <?php echo date('d F Y'); ?>
                    </span>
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
            
            <!-- Role Cards -->
            <div class="role-cards">
                <?php foreach($roles as $role): 
                    $colors = [
                        1 => ['#4e73df', 'bi-shield'],
                        2 => ['#1cc88a', 'bi-person-badge'],
                        3 => ['#36b9cc', 'bi-person-check'],
                        4 => ['#f6c23e', 'bi-shield-lock'],
                        5 => ['#858796', 'bi-eye']
                    ];
                    $color = $colors[$role['role_id']][0];
                    $icon = $colors[$role['role_id']][1];
                    $is_active = ($selected_role == $role['role_id']) ? 'active' : '';
                ?>
                <div class="role-card <?php echo $is_active; ?>" style="border-left-color: <?php echo $color; ?>;" onclick="location.href='?role=<?php echo $role['role_id']; ?>'">
                    <div class="role-icon" style="background: <?php echo $color; ?>;">
                        <i class="bi <?php echo $icon; ?>"></i>
                    </div>
                    <h6 class="mb-1"><?php echo $role['role_name']; ?></h6>
                    <p class="text-muted mb-0 small"><?php echo $role['user_count']; ?> users</p>
                    <span class="role-badge badge bg-<?php 
                        echo $role['role_id'] == 1 ? 'danger' : 
                            ($role['role_id'] == 2 ? 'success' : 
                            ($role['role_id'] == 3 ? 'info' : 
                            ($role['role_id'] == 4 ? 'warning' : 'secondary'))); 
                    ?>">
                        <?php echo $role['role_id']; ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Users with this role -->
            <div class="user-list">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0">
                        <i class="bi bi-people me-2" style="color: #667eea;"></i>
                        Users dengan role ini
                    </h6>
                    <span class="user-badge">
                        <i class="bi bi-person"></i> <?php echo count($users_with_role); ?> users
                    </span>
                </div>
                <?php if(count($users_with_role) > 0): ?>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach($users_with_role as $user): ?>
                        <span class="badge bg-light text-dark p-2">
                            <i class="bi bi-person-circle"></i> <?php echo $user['full_name']; ?>
                            <small class="text-muted">(@<?php echo $user['username']; ?>)</small>
                        </span>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0 small">Tidak ada user dengan role ini</p>
                <?php endif; ?>
            </div>
            
            <!-- Action Buttons -->
            <div class="d-flex justify-content-between align-items-center mb-3 mt-3">
                <h5 class="mb-0">
                    <i class="bi bi-gear me-2" style="color: #667eea;"></i>
                    Konfigurasi Permission
                </h5>
                <div>
                    <button type="button" class="btn btn-warning btn-action me-2" onclick="confirmReset(<?php echo $selected_role; ?>)">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset ke Default
                    </button>
                    <div class="btn-group">
                        <button type="button" class="btn btn-info btn-action dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="bi bi-copy"></i> Copy Permission
                        </button>
                        <ul class="dropdown-menu">
                            <?php foreach($roles as $role): ?>
                            <?php if($role['role_id'] != $selected_role): ?>
                            <li>
                                <a class="dropdown-item" href="?copy_from=<?php echo $selected_role; ?>&copy_to=<?php echo $role['role_id']; ?>">
                                    Copy ke <?php echo $role['role_name']; ?>
                                </a>
                            </li>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Permission Form -->
            <form method="POST" action="" id="permissionForm">
                <input type="hidden" name="role_id" value="<?php echo $selected_role; ?>">
                
                <div class="permission-container">
                    <!-- SELECT ALL BAR -->
                    <div class="select-all-bar">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="selectAllView" onchange="toggleAllView(this.checked)">
                            <label class="form-check-label fw-bold" for="selectAllView">
                                <i class="bi bi-eye"></i> Select All View
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="selectAllCreate" onchange="toggleAllCreate(this.checked)">
                            <label class="form-check-label fw-bold" for="selectAllCreate">
                                <i class="bi bi-plus-circle"></i> Select All Create
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="selectAllEdit" onchange="toggleAllEdit(this.checked)">
                            <label class="form-check-label fw-bold" for="selectAllEdit">
                                <i class="bi bi-pencil"></i> Select All Edit
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="selectAllDelete" onchange="toggleAllDelete(this.checked)">
                            <label class="form-check-label fw-bold" for="selectAllDelete">
                                <i class="bi bi-trash"></i> Select All Delete
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="selectAllExport" onchange="toggleAllExport(this.checked)">
                            <label class="form-check-label fw-bold" for="selectAllExport">
                                <i class="bi bi-file-earmark-excel"></i> Select All Export
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="selectAllPrint" onchange="toggleAllPrint(this.checked)">
                            <label class="form-check-label fw-bold" for="selectAllPrint">
                                <i class="bi bi-printer"></i> Select All Print
                            </label>
                        </div>
                    </div>
                    
                    <!-- DASHBOARD -->
                    <?php 
                    $dashboard_menu = null;
                    foreach($all_menus as $menu):
                        if ($menu['menu_id'] == 'dashboard'):
                            $dashboard_menu = $menu;
                            break;
                        endif;
                    endforeach;
                    
                    if ($dashboard_menu):
                    ?>
                    <div class="menu-group">
                        <div class="menu-header">
                            <i class="bi bi-speedometer2"></i>
                            <span>DASHBOARD</span>
                        </div>
                        <?php
                        $view_checked = isset($perm_map['dashboard']['view']) && $perm_map['dashboard']['view'] == 1 ? 'checked' : '';
                        $print_checked = isset($perm_map['dashboard']['print']) && $perm_map['dashboard']['print'] == 1 ? 'checked' : '';
                        ?>
                        <div class="menu-item">
                            <div class="menu-info">
                                <div class="menu-icon">
                                    <i class="bi bi-speedometer2"></i>
                                </div>
                                <div>
                                    <div class="menu-title">Dashboard</div>
                                    <div class="menu-url">index.php</div>
                                </div>
                            </div>
                            <div class="permission-checkbox">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[dashboard][view]" id="view_dashboard" value="1" <?php echo $view_checked; ?>>
                                    <label class="form-check-label" for="view_dashboard"><i class="bi bi-eye"></i> View</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[dashboard][print]" id="print_dashboard" value="1" <?php echo $print_checked; ?>>
                                    <label class="form-check-label" for="print_dashboard"><i class="bi bi-printer"></i> Print</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- RAW MATERIAL SECTION -->
                    <?php 
                    $raw_material_menu = null;
                    foreach($all_menus as $menu):
                        if ($menu['menu_id'] == 'raw_material'):
                            $raw_material_menu = $menu;
                            break;
                        endif;
                    endforeach;
                    
                    if ($raw_material_menu):
                    ?>
                    <div class="menu-group">
                        <div class="menu-header">
                            <i class="bi bi-box"></i>
                            <span>RAW MATERIAL</span>
                            <span class="badge bg-light text-dark ms-2">raw_material</span>
                        </div>
                        
                        <?php 
                        $child_menus = ['rm_items', 'rm_inbound', 'rm_outbound', 'rm_stock'];
                        foreach($all_menus as $menu):
                            if (in_array($menu['menu_id'], $child_menus)):
                                $view_checked = isset($perm_map[$menu['menu_id']]['view']) && $perm_map[$menu['menu_id']]['view'] == 1 ? 'checked' : '';
                                $create_checked = isset($perm_map[$menu['menu_id']]['create']) && $perm_map[$menu['menu_id']]['create'] == 1 ? 'checked' : '';
                                $edit_checked = isset($perm_map[$menu['menu_id']]['edit']) && $perm_map[$menu['menu_id']]['edit'] == 1 ? 'checked' : '';
                                $delete_checked = isset($perm_map[$menu['menu_id']]['delete']) && $perm_map[$menu['menu_id']]['delete'] == 1 ? 'checked' : '';
                                $export_checked = isset($perm_map[$menu['menu_id']]['export']) && $perm_map[$menu['menu_id']]['export'] == 1 ? 'checked' : '';
                                $print_checked = isset($perm_map[$menu['menu_id']]['print']) && $perm_map[$menu['menu_id']]['print'] == 1 ? 'checked' : '';
                        ?>
                        <div class="menu-item">
                            <div class="menu-info">
                                <div class="menu-icon">
                                    <i class="bi <?php echo $menu['menu_icon']; ?>"></i>
                                </div>
                                <div>
                                    <div class="menu-title"><?php echo $menu['menu_name']; ?></div>
                                    <div class="menu-url"><?php echo $menu['menu_url']; ?></div>
                                </div>
                            </div>
                            <div class="permission-checkbox">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][view]" id="view_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $view_checked; ?>>
                                    <label class="form-check-label" for="view_<?php echo $menu['menu_id']; ?>"><i class="bi bi-eye"></i> View</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][create]" id="create_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $create_checked; ?>>
                                    <label class="form-check-label" for="create_<?php echo $menu['menu_id']; ?>"><i class="bi bi-plus-circle"></i> Create</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][edit]" id="edit_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $edit_checked; ?>>
                                    <label class="form-check-label" for="edit_<?php echo $menu['menu_id']; ?>"><i class="bi bi-pencil"></i> Edit</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][delete]" id="delete_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $delete_checked; ?>>
                                    <label class="form-check-label" for="delete_<?php echo $menu['menu_id']; ?>"><i class="bi bi-trash"></i> Delete</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][export]" id="export_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $export_checked; ?>>
                                    <label class="form-check-label" for="export_<?php echo $menu['menu_id']; ?>"><i class="bi bi-file-earmark-excel"></i> Export</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][print]" id="print_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $print_checked; ?>>
                                    <label class="form-check-label" for="print_<?php echo $menu['menu_id']; ?>"><i class="bi bi-printer"></i> Print</label>
                                </div>
                            </div>
                        </div>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- PACKAGING MATERIAL SECTION -->
                    <?php 
                    $packaging_menu = null;
                    foreach($all_menus as $menu):
                        if ($menu['menu_id'] == 'packaging_material'):
                            $packaging_menu = $menu;
                            break;
                        endif;
                    endforeach;
                    
                    if ($packaging_menu):
                    ?>
                    <div class="menu-group">
                        <div class="menu-header">
                            <i class="bi bi-box-seam"></i>
                            <span>PACKAGING MATERIAL</span>
                            <span class="badge bg-light text-dark ms-2">packaging_material</span>
                        </div>
                        
                        <?php 
                        $child_menus = ['pm_items', 'pm_inbound', 'pm_outbound', 'pm_stock'];
                        foreach($all_menus as $menu):
                            if (in_array($menu['menu_id'], $child_menus)):
                                $view_checked = isset($perm_map[$menu['menu_id']]['view']) && $perm_map[$menu['menu_id']]['view'] == 1 ? 'checked' : '';
                                $create_checked = isset($perm_map[$menu['menu_id']]['create']) && $perm_map[$menu['menu_id']]['create'] == 1 ? 'checked' : '';
                                $edit_checked = isset($perm_map[$menu['menu_id']]['edit']) && $perm_map[$menu['menu_id']]['edit'] == 1 ? 'checked' : '';
                                $delete_checked = isset($perm_map[$menu['menu_id']]['delete']) && $perm_map[$menu['menu_id']]['delete'] == 1 ? 'checked' : '';
                                $export_checked = isset($perm_map[$menu['menu_id']]['export']) && $perm_map[$menu['menu_id']]['export'] == 1 ? 'checked' : '';
                                $print_checked = isset($perm_map[$menu['menu_id']]['print']) && $perm_map[$menu['menu_id']]['print'] == 1 ? 'checked' : '';
                        ?>
                        <div class="menu-item">
                            <div class="menu-info">
                                <div class="menu-icon">
                                    <i class="bi <?php echo $menu['menu_icon']; ?>"></i>
                                </div>
                                <div>
                                    <div class="menu-title"><?php echo $menu['menu_name']; ?></div>
                                    <div class="menu-url"><?php echo $menu['menu_url']; ?></div>
                                </div>
                            </div>
                            <div class="permission-checkbox">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][view]" id="view_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $view_checked; ?>>
                                    <label class="form-check-label" for="view_<?php echo $menu['menu_id']; ?>"><i class="bi bi-eye"></i> View</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][create]" id="create_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $create_checked; ?>>
                                    <label class="form-check-label" for="create_<?php echo $menu['menu_id']; ?>"><i class="bi bi-plus-circle"></i> Create</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][edit]" id="edit_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $edit_checked; ?>>
                                    <label class="form-check-label" for="edit_<?php echo $menu['menu_id']; ?>"><i class="bi bi-pencil"></i> Edit</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][delete]" id="delete_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $delete_checked; ?>>
                                    <label class="form-check-label" for="delete_<?php echo $menu['menu_id']; ?>"><i class="bi bi-trash"></i> Delete</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][export]" id="export_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $export_checked; ?>>
                                    <label class="form-check-label" for="export_<?php echo $menu['menu_id']; ?>"><i class="bi bi-file-earmark-excel"></i> Export</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][print]" id="print_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $print_checked; ?>>
                                    <label class="form-check-label" for="print_<?php echo $menu['menu_id']; ?>"><i class="bi bi-printer"></i> Print</label>
                                </div>
                            </div>
                        </div>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- FINISH GOODS SECTION -->
                    <?php 
                    $finish_goods_menu = null;
                    foreach($all_menus as $menu):
                        if ($menu['menu_id'] == 'finish_goods'):
                            $finish_goods_menu = $menu;
                            break;
                        endif;
                    endforeach;
                    
                    if ($finish_goods_menu):
                    ?>
                    <div class="menu-group">
                        <div class="menu-header">
                            <i class="bi bi-cube"></i>
                            <span>FINISH GOODS</span>
                            <span class="badge bg-light text-dark ms-2">finish_goods</span>
                        </div>
                        
                        <?php 
                        $child_menus = ['fg_items', 'fg_inbound', 'fg_outbound', 'racking', 'fg_release', 'fg_stock'];
                        foreach($all_menus as $menu):
                            if (in_array($menu['menu_id'], $child_menus)):
                                $view_checked = isset($perm_map[$menu['menu_id']]['view']) && $perm_map[$menu['menu_id']]['view'] == 1 ? 'checked' : '';
                                $create_checked = isset($perm_map[$menu['menu_id']]['create']) && $perm_map[$menu['menu_id']]['create'] == 1 ? 'checked' : '';
                                $edit_checked = isset($perm_map[$menu['menu_id']]['edit']) && $perm_map[$menu['menu_id']]['edit'] == 1 ? 'checked' : '';
                                $delete_checked = isset($perm_map[$menu['menu_id']]['delete']) && $perm_map[$menu['menu_id']]['delete'] == 1 ? 'checked' : '';
                                $export_checked = isset($perm_map[$menu['menu_id']]['export']) && $perm_map[$menu['menu_id']]['export'] == 1 ? 'checked' : '';
                                $print_checked = isset($perm_map[$menu['menu_id']]['print']) && $perm_map[$menu['menu_id']]['print'] == 1 ? 'checked' : '';
                        ?>
                        <div class="menu-item">
                            <div class="menu-info">
                                <div class="menu-icon">
                                    <i class="bi <?php echo $menu['menu_icon']; ?>"></i>
                                </div>
                                <div>
                                    <div class="menu-title"><?php echo $menu['menu_name']; ?></div>
                                    <div class="menu-url"><?php echo $menu['menu_url']; ?></div>
                                </div>
                            </div>
                            <div class="permission-checkbox">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][view]" id="view_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $view_checked; ?>>
                                    <label class="form-check-label" for="view_<?php echo $menu['menu_id']; ?>"><i class="bi bi-eye"></i> View</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][create]" id="create_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $create_checked; ?>>
                                    <label class="form-check-label" for="create_<?php echo $menu['menu_id']; ?>"><i class="bi bi-plus-circle"></i> Create</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][edit]" id="edit_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $edit_checked; ?>>
                                    <label class="form-check-label" for="edit_<?php echo $menu['menu_id']; ?>"><i class="bi bi-pencil"></i> Edit</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][delete]" id="delete_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $delete_checked; ?>>
                                    <label class="form-check-label" for="delete_<?php echo $menu['menu_id']; ?>"><i class="bi bi-trash"></i> Delete</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][export]" id="export_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $export_checked; ?>>
                                    <label class="form-check-label" for="export_<?php echo $menu['menu_id']; ?>"><i class="bi bi-file-earmark-excel"></i> Export</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][print]" id="print_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $print_checked; ?>>
                                    <label class="form-check-label" for="print_<?php echo $menu['menu_id']; ?>"><i class="bi bi-printer"></i> Print</label>
                                </div>
                            </div>
                        </div>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- PRODUCTION SECTION -->
                    <?php 
                    $production_menu = null;
                    foreach($all_menus as $menu):
                        if ($menu['menu_id'] == 'production'):
                            $production_menu = $menu;
                            break;
                        endif;
                    endforeach;
                    
                    if ($production_menu):
                    ?>
                    <div class="menu-group">
                        <div class="menu-header">
                            <i class="bi bi-gear"></i>
                            <span>PRODUCTION</span>
                            <span class="badge bg-light text-dark ms-2">production</span>
                        </div>
                        
                        <?php 
                        $child_menus = ['prod_dashboard', 'prod_spv_produksi', 'prod_driver_forklift', 'prod_group_produksi', 'prod_checker_produksi', 'prod_bpb', 'prod_monitoring'];
                        foreach($all_menus as $menu):
                            if (in_array($menu['menu_id'], $child_menus)):
                                $view_checked = isset($perm_map[$menu['menu_id']]['view']) && $perm_map[$menu['menu_id']]['view'] == 1 ? 'checked' : '';
                                $create_checked = isset($perm_map[$menu['menu_id']]['create']) && $perm_map[$menu['menu_id']]['create'] == 1 ? 'checked' : '';
                                $edit_checked = isset($perm_map[$menu['menu_id']]['edit']) && $perm_map[$menu['menu_id']]['edit'] == 1 ? 'checked' : '';
                                $delete_checked = isset($perm_map[$menu['menu_id']]['delete']) && $perm_map[$menu['menu_id']]['delete'] == 1 ? 'checked' : '';
                                $export_checked = isset($perm_map[$menu['menu_id']]['export']) && $perm_map[$menu['menu_id']]['export'] == 1 ? 'checked' : '';
                                $print_checked = isset($perm_map[$menu['menu_id']]['print']) && $perm_map[$menu['menu_id']]['print'] == 1 ? 'checked' : '';
                        ?>
                        <div class="menu-item">
                            <div class="menu-info">
                                <div class="menu-icon">
                                    <i class="bi <?php echo $menu['menu_icon']; ?>"></i>
                                </div>
                                <div>
                                    <div class="menu-title"><?php echo $menu['menu_name']; ?></div>
                                    <div class="menu-url"><?php echo $menu['menu_url']; ?></div>
                                </div>
                            </div>
                            <div class="permission-checkbox">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][view]" id="view_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $view_checked; ?>>
                                    <label class="form-check-label" for="view_<?php echo $menu['menu_id']; ?>"><i class="bi bi-eye"></i> View</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][create]" id="create_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $create_checked; ?>>
                                    <label class="form-check-label" for="create_<?php echo $menu['menu_id']; ?>"><i class="bi bi-plus-circle"></i> Create</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][edit]" id="edit_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $edit_checked; ?>>
                                    <label class="form-check-label" for="edit_<?php echo $menu['menu_id']; ?>"><i class="bi bi-pencil"></i> Edit</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][delete]" id="delete_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $delete_checked; ?>>
                                    <label class="form-check-label" for="delete_<?php echo $menu['menu_id']; ?>"><i class="bi bi-trash"></i> Delete</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][export]" id="export_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $export_checked; ?>>
                                    <label class="form-check-label" for="export_<?php echo $menu['menu_id']; ?>"><i class="bi bi-file-earmark-excel"></i> Export</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][print]" id="print_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $print_checked; ?>>
                                    <label class="form-check-label" for="print_<?php echo $menu['menu_id']; ?>"><i class="bi bi-printer"></i> Print</label>
                                </div>
                            </div>
                        </div>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- OTHER MENUS -->
                    <?php 
                    $other_menus = ['residental', 'estimasi'];
                    $has_other = false;
                    foreach($other_menus as $menu_id):
                        foreach($all_menus as $menu):
                            if ($menu['menu_id'] == $menu_id):
                                $has_other = true;
                                break 2;
                            endif;
                        endforeach;
                    endforeach;
                    
                    if ($has_other):
                    ?>
                    <div class="menu-group">
                        <div class="menu-header">
                            <i class="bi bi-grid"></i>
                            <span>OTHER MENUS</span>
                        </div>
                        
                        <?php 
                        foreach($all_menus as $menu):
                            if (in_array($menu['menu_id'], $other_menus)):
                                $view_checked = isset($perm_map[$menu['menu_id']]['view']) && $perm_map[$menu['menu_id']]['view'] == 1 ? 'checked' : '';
                                $create_checked = isset($perm_map[$menu['menu_id']]['create']) && $perm_map[$menu['menu_id']]['create'] == 1 ? 'checked' : '';
                                $edit_checked = isset($perm_map[$menu['menu_id']]['edit']) && $perm_map[$menu['menu_id']]['edit'] == 1 ? 'checked' : '';
                                $delete_checked = isset($perm_map[$menu['menu_id']]['delete']) && $perm_map[$menu['menu_id']]['delete'] == 1 ? 'checked' : '';
                                $export_checked = isset($perm_map[$menu['menu_id']]['export']) && $perm_map[$menu['menu_id']]['export'] == 1 ? 'checked' : '';
                                $print_checked = isset($perm_map[$menu['menu_id']]['print']) && $perm_map[$menu['menu_id']]['print'] == 1 ? 'checked' : '';
                        ?>
                        <div class="menu-item">
                            <div class="menu-info">
                                <div class="menu-icon">
                                    <i class="bi <?php echo $menu['menu_icon']; ?>"></i>
                                </div>
                                <div>
                                    <div class="menu-title"><?php echo $menu['menu_name']; ?></div>
                                    <div class="menu-url"><?php echo $menu['menu_url']; ?></div>
                                </div>
                            </div>
                            <div class="permission-checkbox">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][view]" id="view_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $view_checked; ?>>
                                    <label class="form-check-label" for="view_<?php echo $menu['menu_id']; ?>"><i class="bi bi-eye"></i> View</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][create]" id="create_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $create_checked; ?>>
                                    <label class="form-check-label" for="create_<?php echo $menu['menu_id']; ?>"><i class="bi bi-plus-circle"></i> Create</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][edit]" id="edit_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $edit_checked; ?>>
                                    <label class="form-check-label" for="edit_<?php echo $menu['menu_id']; ?>"><i class="bi bi-pencil"></i> Edit</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][delete]" id="delete_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $delete_checked; ?>>
                                    <label class="form-check-label" for="delete_<?php echo $menu['menu_id']; ?>"><i class="bi bi-trash"></i> Delete</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][export]" id="export_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $export_checked; ?>>
                                    <label class="form-check-label" for="export_<?php echo $menu['menu_id']; ?>"><i class="bi bi-file-earmark-excel"></i> Export</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][print]" id="print_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $print_checked; ?>>
                                    <label class="form-check-label" for="print_<?php echo $menu['menu_id']; ?>"><i class="bi bi-printer"></i> Print</label>
                                </div>
                            </div>
                        </div>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- ADMINISTRATOR SECTION - ONLY VISIBLE TO ADMIN -->
                    <?php if($_SESSION['role'] == 1 || $_SESSION['role'] == 'admin'): ?>
                    <?php 
                    $admin_menu = null;
                    foreach($all_menus as $menu):
                        if ($menu['menu_id'] == 'administrator'):
                            $admin_menu = $menu;
                            break;
                        endif;
                    endforeach;
                    
                    if ($admin_menu):
                    ?>
                    <div class="menu-group">
                        <div class="menu-header">
                            <i class="bi bi-gear"></i>
                            <span>ADMINISTRATOR</span>
                            <span class="badge bg-danger text-white ms-2">Admin Only</span>
                        </div>
                        
                        <?php 
                        $child_menus = ['users', 'checkers', 'suppliers', 'spv', 'parameters', 'logs', 'access_control'];
                        foreach($all_menus as $menu):
                            if (in_array($menu['menu_id'], $child_menus)):
                                $view_checked = isset($perm_map[$menu['menu_id']]['view']) && $perm_map[$menu['menu_id']]['view'] == 1 ? 'checked' : '';
                                $create_checked = isset($perm_map[$menu['menu_id']]['create']) && $perm_map[$menu['menu_id']]['create'] == 1 ? 'checked' : '';
                                $edit_checked = isset($perm_map[$menu['menu_id']]['edit']) && $perm_map[$menu['menu_id']]['edit'] == 1 ? 'checked' : '';
                                $delete_checked = isset($perm_map[$menu['menu_id']]['delete']) && $perm_map[$menu['menu_id']]['delete'] == 1 ? 'checked' : '';
                                $export_checked = isset($perm_map[$menu['menu_id']]['export']) && $perm_map[$menu['menu_id']]['export'] == 1 ? 'checked' : '';
                                $print_checked = isset($perm_map[$menu['menu_id']]['print']) && $perm_map[$menu['menu_id']]['print'] == 1 ? 'checked' : '';
                        ?>
                        <div class="menu-item">
                            <div class="menu-info">
                                <div class="menu-icon">
                                    <i class="bi <?php echo $menu['menu_icon']; ?>"></i>
                                </div>
                                <div>
                                    <div class="menu-title"><?php echo $menu['menu_name']; ?></div>
                                    <div class="menu-url"><?php echo $menu['menu_url']; ?></div>
                                </div>
                            </div>
                            <div class="permission-checkbox">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][view]" id="view_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $view_checked; ?>>
                                    <label class="form-check-label" for="view_<?php echo $menu['menu_id']; ?>"><i class="bi bi-eye"></i> View</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][create]" id="create_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $create_checked; ?>>
                                    <label class="form-check-label" for="create_<?php echo $menu['menu_id']; ?>"><i class="bi bi-plus-circle"></i> Create</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][edit]" id="edit_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $edit_checked; ?>>
                                    <label class="form-check-label" for="edit_<?php echo $menu['menu_id']; ?>"><i class="bi bi-pencil"></i> Edit</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][delete]" id="delete_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $delete_checked; ?>>
                                    <label class="form-check-label" for="delete_<?php echo $menu['menu_id']; ?>"><i class="bi bi-trash"></i> Delete</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][export]" id="export_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $export_checked; ?>>
                                    <label class="form-check-label" for="export_<?php echo $menu['menu_id']; ?>"><i class="bi bi-file-earmark-excel"></i> Export</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[<?php echo $menu['menu_id']; ?>][print]" id="print_<?php echo $menu['menu_id']; ?>" value="1" <?php echo $print_checked; ?>>
                                    <label class="form-check-label" for="print_<?php echo $menu['menu_id']; ?>"><i class="bi bi-printer"></i> Print</label>
                                </div>
                            </div>
                        </div>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                    
                    <div class="text-center mt-4">
                        <button type="submit" name="update_permissions" class="btn btn-primary btn-lg px-5">
                            <i class="bi bi-save"></i> Simpan Permission
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Toggle All View
        function toggleAllView(checked) {
            $('input[name*="[view]"]').prop('checked', checked);
        }
        
        // Toggle All Create
        function toggleAllCreate(checked) {
            $('input[name*="[create]"]').prop('checked', checked);
        }
        
        // Toggle All Edit
        function toggleAllEdit(checked) {
            $('input[name*="[edit]"]').prop('checked', checked);
        }
        
        // Toggle All Delete
        function toggleAllDelete(checked) {
            $('input[name*="[delete]"]').prop('checked', checked);
        }
        
        // Toggle All Export
        function toggleAllExport(checked) {
            $('input[name*="[export]"]').prop('checked', checked);
        }
        
        // Toggle All Print
        function toggleAllPrint(checked) {
            $('input[name*="[print]"]').prop('checked', checked);
        }
        
        // Auto enable view if create/edit/delete selected
        $(document).on('change', 'input[name*="[create]"], input[name*="[edit]"], input[name*="[delete]"]', function() {
            let menuId = $(this).attr('id').replace('create_', '').replace('edit_', '').replace('delete_', '');
            let viewCheckbox = $('#view_' + menuId);
            
            if ($(this).prop('checked') && !viewCheckbox.prop('checked')) {
                viewCheckbox.prop('checked', true);
            }
        });
        
        // Confirm Reset
        function confirmReset(roleId) {
            Swal.fire({
                title: 'Reset Permission?',
                text: "Semua permission akan direset ke default!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f6c23e',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Ya, Reset!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '?reset=' + roleId;
                }
            });
        }
    </script>
</body>
</html>