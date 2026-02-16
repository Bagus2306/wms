<?php
require_once 'config/config.php';

if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// ============================================
// HANDLE DELETE CHECKER
// ============================================
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];
        
        // Cek apakah checker sudah digunakan di inbound/outbound
        $query = "SELECT 
                    (SELECT COUNT(*) FROM rm_inbound WHERE inisial_checker = (SELECT inisial_checker FROM checkers WHERE id = :id)) as rm_inbound,
                    (SELECT COUNT(*) FROM pm_inbound WHERE inisial_checker = (SELECT inisial_checker FROM checkers WHERE id = :id2)) as pm_inbound,
                    (SELECT COUNT(*) FROM fg_inbound WHERE inisial_checker = (SELECT inisial_checker FROM checkers WHERE id = :id3)) as fg_inbound,
                    (SELECT COUNT(*) FROM rm_outbound WHERE inisial_checker = (SELECT inisial_checker FROM checkers WHERE id = :id4)) as rm_outbound,
                    (SELECT COUNT(*) FROM pm_outbound WHERE inisial_checker = (SELECT inisial_checker FROM checkers WHERE id = :id5)) as pm_outbound,
                    (SELECT COUNT(*) FROM fg_outbound WHERE inisial_checker = (SELECT inisial_checker FROM checkers WHERE id = :id6)) as fg_outbound";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':id2', $id);
        $stmt->bindParam(':id3', $id);
        $stmt->bindParam(':id4', $id);
        $stmt->bindParam(':id5', $id);
        $stmt->bindParam(':id6', $id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $total_used = array_sum($result);
        
        if ($total_used > 0) {
            // Soft delete - set is_active = 0
            $query = "UPDATE checkers SET is_active = 0 WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                logActivity($_SESSION['user_id'], 'Deactivate Checker', 'checkers', $id);
                $success = "Checker berhasil dinonaktifkan!";
            }
        } else {
            // Hard delete - hapus permanent
            $query = "DELETE FROM checkers WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                logActivity($_SESSION['user_id'], 'Delete Checker', 'checkers', $id);
                $success = "Checker berhasil dihapus!";
            }
        }
        
        header("Location: checkers.php?success=deleted");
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
        
        $new_status = ($status == '1') ? 0 : 1;
        
        $query = "UPDATE checkers SET is_active = :status WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':status', $new_status);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Toggle Checker Status', 'checkers', $id);
            $success = "Status checker berhasil diubah!";
        }
        
        header("Location: checkers.php?success=toggled");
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
    $query = "SELECT * FROM checkers WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ============================================
// HANDLE UPDATE CHECKER
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    try {
        $id = $_POST['id'];
        $checker_id = $_POST['checker_id'];
        $nama_checker = $_POST['nama_checker'];
        $inisial_checker = strtoupper($_POST['inisial_checker']);
        
        // Cek duplicate checker_id
        $query = "SELECT COUNT(*) as total FROM checkers WHERE checker_id = :checker_id AND id != :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':checker_id', $checker_id);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total'] > 0) {
            $error = "ID Checker sudah digunakan!";
        } else {
            // Cek duplicate inisial
            $query = "SELECT COUNT(*) as total FROM checkers WHERE inisial_checker = :inisial AND id != :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':inisial', $inisial_checker);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['total'] > 0) {
                $error = "Inisial checker sudah digunakan!";
            } else {
                $query = "UPDATE checkers SET 
                          checker_id = :checker_id,
                          nama_checker = :nama_checker,
                          inisial_checker = :inisial_checker
                          WHERE id = :id";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $id);
                $stmt->bindParam(':checker_id', $checker_id);
                $stmt->bindParam(':nama_checker', $nama_checker);
                $stmt->bindParam(':inisial_checker', $inisial_checker);
                
                if ($stmt->execute()) {
                    logActivity($_SESSION['user_id'], 'Update Checker', 'checkers', $id);
                    $success = "Data checker berhasil diupdate!";
                    header("Location: checkers.php?success=updated");
                    exit();
                }
            }
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE ADD CHECKER
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    try {
        $checker_id = $_POST['checker_id'];
        $nama_checker = $_POST['nama_checker'];
        $inisial_checker = strtoupper($_POST['inisial_checker']);
        
        // Cek duplicate checker_id
        $query = "SELECT COUNT(*) as total FROM checkers WHERE checker_id = :checker_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':checker_id', $checker_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total'] > 0) {
            $error = "ID Checker sudah digunakan!";
        } else {
            // Cek duplicate inisial
            $query = "SELECT COUNT(*) as total FROM checkers WHERE inisial_checker = :inisial";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':inisial', $inisial_checker);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['total'] > 0) {
                $error = "Inisial checker sudah digunakan!";
            } else {
                $query = "INSERT INTO checkers (checker_id, nama_checker, inisial_checker, created_by) 
                          VALUES (:checker_id, :nama_checker, :inisial_checker, :created_by)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':checker_id', $checker_id);
                $stmt->bindParam(':nama_checker', $nama_checker);
                $stmt->bindParam(':inisial_checker', $inisial_checker);
                $stmt->bindParam(':created_by', $_SESSION['user_id']);
                
                if ($stmt->execute()) {
                    $checker_id_db = $db->lastInsertId();
                    logActivity($_SESSION['user_id'], 'Add Checker', 'checkers', $checker_id_db);
                    $success = "Checker berhasil ditambahkan!";
                    header("Location: checkers.php?success=added");
                    exit();
                }
            }
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE IMPORT EXCEL
// ============================================
if (isset($_POST['import'])) {
    if ($_FILES['file_excel']['name']) {
        $filename = $_FILES['file_excel']['tmp_name'];
        $file_ext = pathinfo($_FILES['file_excel']['name'], PATHINFO_EXTENSION);
        
        if ($file_ext == 'csv') {
            // Process CSV
            $file = fopen($filename, "r");
            $header = fgetcsv($file); // Skip header
            
            $success_count = 0;
            $error_count = 0;
            
            while (($row = fgetcsv($file)) !== FALSE) {
                $checker_id = $row[0];
                $nama_checker = $row[1];
                $inisial_checker = strtoupper($row[2]);
                
                // Cek duplicate
                $query = "SELECT COUNT(*) as total FROM checkers WHERE checker_id = :checker_id OR inisial_checker = :inisial";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':checker_id', $checker_id);
                $stmt->bindParam(':inisial', $inisial_checker);
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result['total'] == 0) {
                    $query = "INSERT INTO checkers (checker_id, nama_checker, inisial_checker, created_by) 
                              VALUES (:checker_id, :nama_checker, :inisial_checker, :created_by)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':checker_id', $checker_id);
                    $stmt->bindParam(':nama_checker', $nama_checker);
                    $stmt->bindParam(':inisial_checker', $inisial_checker);
                    $stmt->bindParam(':created_by', $_SESSION['user_id']);
                    
                    if ($stmt->execute()) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                } else {
                    $error_count++;
                }
            }
            fclose($file);
            
            $success = "Import selesai! Berhasil: $success_count, Gagal: $error_count";
        } else {
            $error = "Format file harus CSV!";
        }
    } else {
        $error = "Pilih file terlebih dahulu!";
    }
}

// ============================================
// HANDLE EXPORT EXCEL
// ============================================
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    $query = "SELECT * FROM checkers ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $checkers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $filename = "checkers_" . date('Ymd_His') . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel
    
    // Header
    fputcsv($output, ['ID Checker', 'Nama Checker', 'Inisial', 'Status', 'Created At']);
    
    // Data
    foreach ($checkers as $row) {
        fputcsv($output, [
            $row['checker_id'],
            $row['nama_checker'],
            $row['inisial_checker'],
            $row['is_active'] ? 'Active' : 'Inactive',
            date('d/m/Y H:i', strtotime($row['created_at']))
        ]);
    }
    
    fclose($output);
    exit();
}

// ============================================
// HANDLE EXPORT PDF (via print)
// ============================================
if (isset($_GET['export']) && $_GET['export'] == 'pdf') {
    header("Location: print_checkers.php?type=pdf");
    exit();
}

// ============================================
// HANDLE PRINT
// ============================================
if (isset($_GET['export']) && $_GET['export'] == 'print') {
    header("Location: print_checkers.php");
    exit();
}

// ============================================
// GET ALL CHECKERS
// ============================================
$query = "SELECT c.*, 
                 (SELECT COUNT(*) FROM rm_inbound WHERE inisial_checker = c.inisial_checker) as total_rm_inbound,
                 (SELECT COUNT(*) FROM pm_inbound WHERE inisial_checker = c.inisial_checker) as total_pm_inbound,
                 (SELECT COUNT(*) FROM fg_inbound WHERE inisial_checker = c.inisial_checker) as total_fg_inbound,
                 (SELECT COUNT(*) FROM rm_outbound WHERE inisial_checker = c.inisial_checker) as total_rm_outbound,
                 (SELECT COUNT(*) FROM pm_outbound WHERE inisial_checker = c.inisial_checker) as total_pm_outbound,
                 (SELECT COUNT(*) FROM fg_outbound WHERE inisial_checker = c.inisial_checker) as total_fg_outbound
          FROM checkers c
          ORDER BY c.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute();
$checkers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// GET STATISTICS
// ============================================
$query = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive
          FROM checkers";
$stmt = $db->prepare($query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// ============================================
// GET SUCCESS MESSAGE
// ============================================
if (isset($_GET['success'])) {
    switch($_GET['success']) {
        case 'added':
            $success = "Checker berhasil ditambahkan!";
            break;
        case 'updated':
            $success = "Data checker berhasil diupdate!";
            break;
        case 'deleted':
            $success = "Checker berhasil dihapus!";
            break;
        case 'toggled':
            $success = "Status checker berhasil diubah!";
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Manajemen Checker - WMS System</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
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
        }
        
        .content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
            background: #f8f9fc;
        }
        
        /* Responsive untuk mobile */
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
        
        @media (max-width: 768px) {
            .sidebar { width: 100%; }
            .content { padding: 12px; }
            .btn { 
                width: 100%; 
                margin-bottom: 10px;
                padding: 14px 20px;
                font-size: 16px;
            }
            .form-card, .table-card, .stat-card { padding: 20px; }
            .export-buttons {
                flex-direction: column;
            }
            .export-btn {
                width: 100%;
                margin-bottom: 8px;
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
        
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            border-left: 5px solid;
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .form-card, .table-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .form-label {
            font-weight: 600;
            color: #555;
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            border-radius: 12px;
            border: 1px solid #e0e0e0;
            padding: 12px 15px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        
        .btn {
            padding: 12px 25px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            border: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);
            color: white;
        }
        
        .btn-info {
            background: linear-gradient(135deg, #36b9cc 0%, #258391 100%);
            color: white;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #e74a3b 0%, #be2617 100%);
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        /* Export Buttons */
        .export-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        
        .export-btn {
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            color: white;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .export-excel { background: #1cc88a; }
        .export-pdf { background: #e74a3b; }
        .export-print { background: #36b9cc; }
        .export-csv { background: #f6c23e; color: #333; }
        
        .export-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            color: white;
        }
        
        .export-csv:hover { color: #333; }
        
        /* Table */
        .table {
            margin-bottom: 0;
        }
        
        .table thead th {
            background: #f8f9fc;
            color: #555;
            font-weight: 600;
            border-bottom: 2px solid #e0e0e0;
            padding: 15px;
            white-space: nowrap;
        }
        
        .table tbody td {
            padding: 12px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .table tbody tr:hover {
            background: #f8f9fc;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            width: 36px;
            height: 36px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 14px;
        }
        
        .badge-total {
            background: #667eea;
            color: white;
            padding: 10px 20px;
            border-radius: 20px;
            font-size: 14px;
            display: inline-block;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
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
        
        .import-card {
            background: #f8f9fc;
            border: 2px dashed #667eea;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .import-card:hover {
            background: #e8f0fe;
            border-color: #764ba2;
        }
        
        .inisial-badge {
            font-size: 16px;
            font-weight: bold;
            background: #667eea;
            color: white;
            padding: 8px 15px;
            border-radius: 25px;
            display: inline-block;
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
                    <li><a href="checkers.php" class="active"><i class="bi bi-person-badge"></i> Checkers</a></li>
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
                    <h5 class="mb-0"><i class="bi bi-person-badge me-2" style="color: #667eea;"></i> Manajemen Checker</h5>
                    <p class="text-muted mb-0 mt-1">Kelola data checker / quality control</p>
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
            
            <!-- Statistics Cards -->
            <div class="row">
                <div class="col-md-4">
                    <div class="stat-card" style="border-left-color: #4e73df;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Total Checker</p>
                                <h3 class="mb-0"><?php echo $stats['total']; ?></h3>
                                <small class="text-muted">Semua checker</small>
                            </div>
                            <div class="stat-icon" style="background: #4e73df;">
                                <i class="bi bi-person-badge"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="stat-card" style="border-left-color: #1cc88a;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Aktif</p>
                                <h3 class="mb-0"><?php echo $stats['active']; ?></h3>
                                <small class="text-muted">Checker aktif</small>
                            </div>
                            <div class="stat-icon" style="background: #1cc88a;">
                                <i class="bi bi-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="stat-card" style="border-left-color: #e74a3b;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Non-Aktif</p>
                                <h3 class="mb-0"><?php echo $stats['inactive']; ?></h3>
                                <small class="text-muted">Checker tidak aktif</small>
                            </div>
                            <div class="stat-icon" style="background: #e74a3b;">
                                <i class="bi bi-x-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Form Input/Edit -->
            <div class="form-card">
                <h5 class="mb-4">
                    <i class="bi bi-<?php echo $edit_data ? 'pencil-square' : 'plus-circle'; ?> me-2" style="color: #667eea;"></i>
                    <?php echo $edit_data ? 'Edit Checker' : 'Tambah Checker Baru'; ?>
                </h5>
                
                <form method="POST" action="">
                    <?php if($edit_data): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">ID Checker <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="checker_id" 
                                   value="<?php echo $edit_data ? $edit_data['checker_id'] : ''; ?>" 
                                   placeholder="Contoh: CHK001" 
                                   <?php echo $edit_data ? 'readonly' : 'required'; ?>>
                            <?php if($edit_data): ?>
                                <small class="text-muted">ID Checker tidak dapat diubah</small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Nama Checker <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_checker" 
                                   value="<?php echo $edit_data ? $edit_data['nama_checker'] : ''; ?>" 
                                   placeholder="Nama lengkap" required>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Inisial <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="inisial_checker" 
                                   value="<?php echo $edit_data ? $edit_data['inisial_checker'] : ''; ?>" 
                                   placeholder="Contoh: AF" 
                                   style="text-transform: uppercase;"
                                   maxlength="10"
                                   required>
                            <small class="text-muted">Maksimal 10 karakter, otomatis huruf besar</small>
                        </div>
                        
                        <div class="col-12 mt-3">
                            <?php if($edit_data): ?>
                                <button type="submit" name="update" class="btn btn-success">
                                    <i class="bi bi-check-circle"></i> Update Checker
                                </button>
                                <a href="checkers.php" class="btn btn-secondary ms-2">
                                    <i class="bi bi-x-circle"></i> Batal
                                </a>
                            <?php else: ?>
                                <button type="submit" name="add" class="btn btn-primary">
                                    <i class="bi bi-save"></i> Tambah Checker
                                </button>
                                <button type="reset" class="btn btn-outline-secondary ms-2">
                                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Import & Export Section -->
            <div class="row">
                <div class="col-md-6">
                    <div class="import-card" onclick="document.getElementById('file_import').click()">
                        <i class="bi bi-cloud-upload" style="font-size: 36px; color: #667eea;"></i>
                        <h6 class="mt-2">Import Data Checker</h6>
                        <p class="text-muted small mb-0">Klik untuk upload file CSV</p>
                        <form method="POST" enctype="multipart/form-data" id="importForm">
                            <input type="file" name="file_excel" id="file_import" accept=".csv" style="display: none;" onchange="this.form.submit()">
                            <input type="hidden" name="import" value="1">
                        </form>
                    </div>
                    <small class="text-muted">Format CSV: ID Checker, Nama Checker, Inisial</small>
                </div>
                
                <div class="col-md-6">
                    <div class="export-buttons">
                        <a href="?export=excel" class="export-btn export-excel">
                            <i class="bi bi-file-earmark-excel"></i> Export Excel
                        </a>
                        <a href="?export=pdf" class="export-btn export-pdf">
                            <i class="bi bi-file-earmark-pdf"></i> Export PDF
                        </a>
                        <a href="?export=print" class="export-btn export-print" target="_blank">
                            <i class="bi bi-printer"></i> Print
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Table List -->
            <div class="table-card mt-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="mb-0">
                        <i class="bi bi-list-ul me-2" style="color: #667eea;"></i>
                        Daftar Checker
                    </h5>
                    <span class="badge-total">
                        <i class="bi bi-database"></i> Total: <?php echo count($checkers); ?> Checker
                    </span>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover" id="checkersTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>ID Checker</th>
                                <th>Nama Checker</th>
                                <th>Inisial</th>
                                <th>Status</th>
                                <th>Total Transaksi</th>
                                <th>Created At</th>
                                <th width="150">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($checkers) > 0): ?>
                                <?php $no = 1; ?>
                                <?php foreach($checkers as $checker): ?>
                                <?php 
                                    $total_transaksi = $checker['total_rm_inbound'] + $checker['total_pm_inbound'] + $checker['total_fg_inbound'] +
                                                      $checker['total_rm_outbound'] + $checker['total_pm_outbound'] + $checker['total_fg_outbound'];
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <span class="fw-bold"><?php echo htmlspecialchars($checker['checker_id']); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($checker['nama_checker']); ?></td>
                                    <td>
                                        <span class="inisial-badge"><?php echo htmlspecialchars($checker['inisial_checker']); ?></span>
                                    </td>
                                    <td>
                                        <?php if($checker['is_active']): ?>
                                            <span class="status-badge status-active">
                                                <i class="bi bi-check-circle"></i> Aktif
                                            </span>
                                        <?php else: ?>
                                            <span class="status-badge status-inactive">
                                                <i class="bi bi-x-circle"></i> Non-Aktif
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-info text-dark">
                                            <?php echo $total_transaksi; ?> transaksi
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($checker['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <!-- Edit -->
                                            <a href="?edit=<?php echo $checker['id']; ?>" 
                                               class="btn btn-sm btn-success action-btn" 
                                               title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            
                                            <!-- Toggle Status -->
                                            <a href="?toggle=<?php echo $checker['id']; ?>&status=<?php echo $checker['is_active']; ?>" 
                                               class="btn btn-sm btn-warning action-btn" 
                                               title="<?php echo $checker['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>">
                                                <i class="bi bi-<?php echo $checker['is_active'] ? 'pause-circle' : 'play-circle'; ?>"></i>
                                            </a>
                                            
                                            <!-- Delete -->
                                            <?php if($total_transaksi == 0): ?>
                                                <a href="javascript:void(0)" 
                                                   onclick="confirmDelete(<?php echo $checker['id']; ?>)" 
                                                   class="btn btn-sm btn-danger action-btn" 
                                                   title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-secondary action-btn" 
                                                        title="Tidak dapat dihapus (sudah memiliki transaksi)"
                                                        disabled>
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                                        <h6 class="mt-3">Belum ada data checker</h6>
                                        <p class="text-muted">Silakan tambah checker menggunakan form di atas</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Confirm Delete
        function confirmDelete(id) {
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Data checker akan dihapus permanent!",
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
        
        // Initialize DataTable
        $(document).ready(function() {
            $('#checkersTable').DataTable({
                pageLength: 25,
                order: [[6, 'desc']],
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
            
            // Auto uppercase untuk field inisial
            $('input[name="inisial_checker"]').on('input', function() {
                this.value = this.value.toUpperCase();
            });
        });
    </script>
</body>
</html>