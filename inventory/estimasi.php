<?php
require_once 'config/config.php';

if (!isSecurity()) {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// ============================================
// FILTER PERIODE
// ============================================
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$material_type = isset($_GET['material_type']) ? $_GET['material_type'] : 'all';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// ============================================
// HANDLE DELETE ESTIMASI
// ============================================
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];
        
        $query = "DELETE FROM estimasi_bongkar WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Delete Estimasi', 'estimasi_bongkar', $id);
            $success = "Data estimasi berhasil dihapus!";
        }
        
        header("Location: estimasi.php?success=deleted");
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
    $query = "SELECT * FROM estimasi_bongkar WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ============================================
// HANDLE UPDATE ESTIMASI
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    try {
        $id = $_POST['id'];
        $no_mobil = $_POST['no_mobil'];
        $material_type = $_POST['material_type'];
        $estimasi_mulai = $_POST['estimasi_mulai'];
        $estimasi_selesai = $_POST['estimasi_selesai'];
        $estimasi_durasi_menit = $_POST['estimasi_durasi_menit'];
        $estimasi_durasi_jam = $_POST['estimasi_durasi_jam'];
        $jumlah_personil = !empty($_POST['jumlah_personil']) ? $_POST['jumlah_personil'] : 4;
        $status = $_POST['status'];
        
        // Detail fields based on material type
        $nomor_so = !empty($_POST['nomor_so']) ? $_POST['nomor_so'] : null;
        $nomor_do = !empty($_POST['nomor_do']) ? $_POST['nomor_do'] : null;
        $tujuan = !empty($_POST['tujuan']) ? $_POST['tujuan'] : null;
        $nama_material = !empty($_POST['nama_material']) ? $_POST['nama_material'] : null;
        $total_berat = !empty($_POST['total_berat']) ? $_POST['total_berat'] : null;
        $satuan_gramasi = !empty($_POST['satuan_gramasi']) ? $_POST['satuan_gramasi'] : null;
        
        $nama_barang = !empty($_POST['nama_barang']) ? $_POST['nama_barang'] : null;
        $qty_barang = !empty($_POST['qty_barang']) ? $_POST['qty_barang'] : null;
        $mobil_ke = !empty($_POST['mobil_ke']) ? $_POST['mobil_ke'] : 1;
        
        $keterangan = !empty($_POST['keterangan']) ? $_POST['keterangan'] : null;
        
        // Hitung produktivitas estimasi
        $estimasi_produktivitas = 0;
        $estimasi_residental_time = 0;
        $estimasi_residental_time_pm = 0;
        
        if ($material_type == 'Finish Goods' && $total_berat && $estimasi_durasi_menit && $jumlah_personil && $estimasi_durasi_menit > 0) {
            $estimasi_produktivitas = $total_berat / ($estimasi_durasi_menit * $jumlah_personil);
        }
        
        if ($material_type == 'Raw Material' && $qty_barang && $estimasi_durasi_menit && $jumlah_personil && $estimasi_durasi_menit > 0) {
            $estimasi_residental_time = $qty_barang / ($estimasi_durasi_menit * $jumlah_personil);
        }
        
        if ($material_type == 'Packaging Material' && $qty_barang && $estimasi_durasi_menit && $jumlah_personil && $estimasi_durasi_menit > 0) {
            $estimasi_residental_time_pm = $qty_barang / ($estimasi_durasi_menit * $jumlah_personil);
        }
        
        $query = "UPDATE estimasi_bongkar SET 
                  no_mobil = :no_mobil,
                  material_type = :material_type,
                  estimasi_mulai = :estimasi_mulai,
                  estimasi_selesai = :estimasi_selesai,
                  estimasi_durasi_menit = :estimasi_durasi_menit,
                  estimasi_durasi_jam = :estimasi_durasi_jam,
                  jumlah_personil = :jumlah_personil,
                  status = :status,
                  nomor_so = :nomor_so,
                  nomor_do = :nomor_do,
                  tujuan = :tujuan,
                  nama_material = :nama_material,
                  total_berat = :total_berat,
                  satuan_gramasi = :satuan_gramasi,
                  nama_barang = :nama_barang,
                  qty_barang = :qty_barang,
                  mobil_ke = :mobil_ke,
                  keterangan = :keterangan,
                  estimasi_produktivitas = :estimasi_produktivitas,
                  estimasi_residental_time = :estimasi_residental_time,
                  estimasi_residental_time_pm = :estimasi_residental_time_pm
                  WHERE id = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':no_mobil', $no_mobil);
        $stmt->bindParam(':material_type', $material_type);
        $stmt->bindParam(':estimasi_mulai', $estimasi_mulai);
        $stmt->bindParam(':estimasi_selesai', $estimasi_selesai);
        $stmt->bindParam(':estimasi_durasi_menit', $estimasi_durasi_menit);
        $stmt->bindParam(':estimasi_durasi_jam', $estimasi_durasi_jam);
        $stmt->bindParam(':jumlah_personil', $jumlah_personil);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':nomor_so', $nomor_so);
        $stmt->bindParam(':nomor_do', $nomor_do);
        $stmt->bindParam(':tujuan', $tujuan);
        $stmt->bindParam(':nama_material', $nama_material);
        $stmt->bindParam(':total_berat', $total_berat);
        $stmt->bindParam(':satuan_gramasi', $satuan_gramasi);
        $stmt->bindParam(':nama_barang', $nama_barang);
        $stmt->bindParam(':qty_barang', $qty_barang);
        $stmt->bindParam(':mobil_ke', $mobil_ke);
        $stmt->bindParam(':keterangan', $keterangan);
        $stmt->bindParam(':estimasi_produktivitas', $estimasi_produktivitas);
        $stmt->bindParam(':estimasi_residental_time', $estimasi_residental_time);
        $stmt->bindParam(':estimasi_residental_time_pm', $estimasi_residental_time_pm);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Update Estimasi', 'estimasi_bongkar', $id);
            $success = "Data estimasi berhasil diupdate!";
            header("Location: estimasi.php?success=updated");
            exit();
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE ADD ESTIMASI
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    try {
        $no_mobil = $_POST['no_mobil'];
        $material_type = $_POST['material_type'];
        $estimasi_mulai = $_POST['estimasi_mulai'];
        $estimasi_selesai = $_POST['estimasi_selesai'];
        $estimasi_durasi_menit = $_POST['estimasi_durasi_menit'];
        $estimasi_durasi_jam = $_POST['estimasi_durasi_jam'];
        $jumlah_personil = !empty($_POST['jumlah_personil']) ? $_POST['jumlah_personil'] : 4;
        
        // Detail fields based on material type
        $nomor_so = !empty($_POST['nomor_so']) ? $_POST['nomor_so'] : null;
        $nomor_do = !empty($_POST['nomor_do']) ? $_POST['nomor_do'] : null;
        $tujuan = !empty($_POST['tujuan']) ? $_POST['tujuan'] : null;
        $nama_material = !empty($_POST['nama_material']) ? $_POST['nama_material'] : null;
        $total_berat = !empty($_POST['total_berat']) ? $_POST['total_berat'] : null;
        $satuan_gramasi = !empty($_POST['satuan_gramasi']) ? $_POST['satuan_gramasi'] : null;
        
        $nama_barang = !empty($_POST['nama_barang']) ? $_POST['nama_barang'] : null;
        $qty_barang = !empty($_POST['qty_barang']) ? $_POST['qty_barang'] : null;
        $mobil_ke = !empty($_POST['mobil_ke']) ? $_POST['mobil_ke'] : 1;
        
        $keterangan = !empty($_POST['keterangan']) ? $_POST['keterangan'] : null;
        
        // Hitung produktivitas estimasi
        $estimasi_produktivitas = 0;
        $estimasi_residental_time = 0;
        $estimasi_residental_time_pm = 0;
        
        if ($material_type == 'Finish Goods' && $total_berat && $estimasi_durasi_menit && $jumlah_personil && $estimasi_durasi_menit > 0) {
            $estimasi_produktivitas = $total_berat / ($estimasi_durasi_menit * $jumlah_personil);
        }
        
        if ($material_type == 'Raw Material' && $qty_barang && $estimasi_durasi_menit && $jumlah_personil && $estimasi_durasi_menit > 0) {
            $estimasi_residental_time = $qty_barang / ($estimasi_durasi_menit * $jumlah_personil);
        }
        
        if ($material_type == 'Packaging Material' && $qty_barang && $estimasi_durasi_menit && $jumlah_personil && $estimasi_durasi_menit > 0) {
            $estimasi_residental_time_pm = $qty_barang / ($estimasi_durasi_menit * $jumlah_personil);
        }
        
        $estimasi_id = generateEstimasiID();
        
        $query = "INSERT INTO estimasi_bongkar (
                    estimasi_id, no_mobil, material_type, 
                    estimasi_mulai, estimasi_selesai, estimasi_durasi_menit, estimasi_durasi_jam,
                    jumlah_personil, status, created_by,
                    nomor_so, nomor_do, tujuan, nama_material, total_berat, satuan_gramasi,
                    nama_barang, qty_barang, mobil_ke, keterangan,
                    estimasi_produktivitas, estimasi_residental_time, estimasi_residental_time_pm
                  ) VALUES (
                    :estimasi_id, :no_mobil, :material_type,
                    :estimasi_mulai, :estimasi_selesai, :estimasi_durasi_menit, :estimasi_durasi_jam,
                    :jumlah_personil, 'Aktif', :created_by,
                    :nomor_so, :nomor_do, :tujuan, :nama_material, :total_berat, :satuan_gramasi,
                    :nama_barang, :qty_barang, :mobil_ke, :keterangan,
                    :estimasi_produktivitas, :estimasi_residental_time, :estimasi_residental_time_pm
                  )";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':estimasi_id', $estimasi_id);
        $stmt->bindParam(':no_mobil', $no_mobil);
        $stmt->bindParam(':material_type', $material_type);
        $stmt->bindParam(':estimasi_mulai', $estimasi_mulai);
        $stmt->bindParam(':estimasi_selesai', $estimasi_selesai);
        $stmt->bindParam(':estimasi_durasi_menit', $estimasi_durasi_menit);
        $stmt->bindParam(':estimasi_durasi_jam', $estimasi_durasi_jam);
        $stmt->bindParam(':jumlah_personil', $jumlah_personil);
        $stmt->bindParam(':created_by', $_SESSION['user_id']);
        
        $stmt->bindParam(':nomor_so', $nomor_so);
        $stmt->bindParam(':nomor_do', $nomor_do);
        $stmt->bindParam(':tujuan', $tujuan);
        $stmt->bindParam(':nama_material', $nama_material);
        $stmt->bindParam(':total_berat', $total_berat);
        $stmt->bindParam(':satuan_gramasi', $satuan_gramasi);
        
        $stmt->bindParam(':nama_barang', $nama_barang);
        $stmt->bindParam(':qty_barang', $qty_barang);
        $stmt->bindParam(':mobil_ke', $mobil_ke);
        $stmt->bindParam(':keterangan', $keterangan);
        
        $stmt->bindParam(':estimasi_produktivitas', $estimasi_produktivitas);
        $stmt->bindParam(':estimasi_residental_time', $estimasi_residental_time);
        $stmt->bindParam(':estimasi_residental_time_pm', $estimasi_residental_time_pm);
        
        if ($stmt->execute()) {
            $estimasi_id_db = $db->lastInsertId();
            logActivity($_SESSION['user_id'], 'Add Estimasi', 'estimasi_bongkar', $estimasi_id_db);
            $success = "Estimasi bongkar berhasil ditambahkan!";
            header("Location: estimasi.php?success=added");
            exit();
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// GET ALL ESTIMASI DATA WITH FILTER
// ============================================
$material_filter = "";
if ($material_type != 'all') {
    $material_filter = " AND e.material_type = :material_type";
}

$status_filter_sql = "";
if ($status_filter != 'all') {
    $status_filter_sql = " AND e.status = :status";
}

$query = "SELECT e.*, 
                 u.username as created_by_username,
                 WEEK(e.created_at, 1) as week_number,
                 YEAR(e.created_at) as year_number
          FROM estimasi_bongkar e
          LEFT JOIN users u ON e.created_by = u.id
          WHERE DATE(e.created_at) BETWEEN :start_date AND :end_date
          $material_filter
          $status_filter_sql
          ORDER BY e.created_at DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
if ($material_type != 'all') {
    $stmt->bindParam(':material_type', $material_type);
}
if ($status_filter != 'all') {
    $stmt->bindParam(':status', $status_filter);
}
$stmt->execute();
$estimasis = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// GET STATISTICS SUMMARY
// ============================================
$query_stats = "SELECT 
                  COUNT(*) as total,
                  SUM(CASE WHEN material_type = 'Raw Material' THEN 1 ELSE 0 END) as total_rm,
                  SUM(CASE WHEN material_type = 'Packaging Material' THEN 1 ELSE 0 END) as total_pm,
                  SUM(CASE WHEN material_type = 'Finish Goods' THEN 1 ELSE 0 END) as total_fg,
                  SUM(CASE WHEN status = 'Aktif' THEN 1 ELSE 0 END) as aktif,
                  SUM(CASE WHEN status = 'Terealisasi' THEN 1 ELSE 0 END) as terealisasi,
                  SUM(CASE WHEN status = 'Dibatalkan' THEN 1 ELSE 0 END) as dibatalkan,
                  AVG(estimasi_durasi_menit) as avg_durasi,
                  SUM(estimasi_durasi_menit) as total_durasi,
                  SUM(jumlah_personil) as total_personil,
                  SUM(total_berat) as total_berat_fg,
                  SUM(qty_barang) as total_qty_rm_pm
                FROM estimasi_bongkar
                WHERE DATE(created_at) BETWEEN :start_date AND :end_date";

$stmt_stats = $db->prepare($query_stats);
$stmt_stats->bindParam(':start_date', $start_date);
$stmt_stats->bindParam(':end_date', $end_date);
$stmt_stats->execute();
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

// ============================================
// GET TODAY'S STATISTICS
// ============================================
$query_today = "SELECT COUNT(*) as total_hari_ini
                FROM estimasi_bongkar
                WHERE DATE(created_at) = CURDATE()";

$stmt_today = $db->prepare($query_today);
$stmt_today->execute();
$today_stats = $stmt_today->fetch(PDO::FETCH_ASSOC);

// ============================================
// GET SUCCESS MESSAGE
// ============================================
if (isset($_GET['success'])) {
    switch($_GET['success']) {
        case 'added':
            $success = "Estimasi bongkar berhasil ditambahkan!";
            break;
        case 'updated':
            $success = "Data estimasi berhasil diupdate!";
            break;
        case 'deleted':
            $success = "Data estimasi berhasil dihapus!";
            break;
    }
}

// Group data by material type for display
$fg_data = [];
$rm_data = [];
$pm_data = [];

foreach ($estimasis as $row) {
    if ($row['material_type'] == 'Finish Goods') {
        $fg_data[] = $row;
    } elseif ($row['material_type'] == 'Raw Material') {
        $rm_data[] = $row;
    } elseif ($row['material_type'] == 'Packaging Material') {
        $pm_data[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Estimasi Bongkar - WMS System</title>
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
            z-index: 1000;
        }
        
        .content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
            background: #f8f9fc;
            min-height: 100vh;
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
        
        .filter-card, .form-card, .table-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            border-left: 5px solid;
            transition: all 0.3s;
            height: 100%;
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
        
        .btn-secondary {
            background: linear-gradient(135deg, #858796 0%, #6e707e 100%);
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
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
        
        .export-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            color: white;
        }
        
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
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }
        
        .status-aktif {
            background: #cce5ff;
            color: #004085;
        }
        
        .status-terealisasi {
            background: #d4edda;
            color: #155724;
        }
        
        .status-dibatalkan {
            background: #f8d7da;
            color: #721c24;
        }
        
        .material-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            color: white;
        }
        
        .material-rm { background: #4e73df; }
        .material-pm { background: #1cc88a; }
        .material-fg { background: #36b9cc; }
        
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
        
        .vehicle-plate {
            background: #f8f9fc;
            border: 2px solid #667eea;
            border-radius: 10px;
            padding: 4px 10px;
            font-weight: 700;
            font-size: 13px;
            display: inline-block;
        }
        
        .tab-container {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .tab-btn {
            padding: 12px 25px;
            border-radius: 25px;
            background: white;
            border: 1px solid #e0e0e0;
            color: #666;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .tab-btn.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: transparent;
        }
        
        .tab-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .week-badge {
            background: #858796;
            color: white;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 11px;
            display: inline-block;
        }
        
        .no-data {
            text-align: center;
            padding: 50px;
            background: #f8f9fc;
            border-radius: 15px;
            color: #999;
        }
        
        .no-data i {
            font-size: 64px;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .duration-input-group {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .duration-input {
            flex: 1;
        }
        
        .estimasi-badge {
            background: #667eea;
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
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
                        OPERATIONS
                    </li>
                    <li><a href="residental.php"><i class="bi bi-truck"></i> Residentals</a></li>
                    <li><a href="estimasi.php" class="active"><i class="bi bi-clock-history"></i> Estimasi Bongkar</a></li>
                    
                    <li style="margin-top: 20px; color: rgba(255,255,255,0.5); font-size: 12px; padding-left: 15px;">
                        RAW MATERIAL
                    </li>
                    <li><a href="rm_items.php"><i class="bi bi-database"></i> Master Item</a></li>
                    <li><a href="rm_inbound.php"><i class="bi bi-arrow-down-circle"></i> Barang Masuk</a></li>
                    <li><a href="rm_outbound.php"><i class="bi bi-arrow-up-circle"></i> Barang Keluar</a></li>
                    <li><a href="rm_stock.php"><i class="bi bi-pie-chart"></i> Stock Report</a></li>
                    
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
                    <h5 class="mb-0"><i class="bi bi-clock-history me-2" style="color: #667eea;"></i> Estimasi Bongkar</h5>
                    <p class="text-muted mb-0 mt-1">Manajemen estimasi waktu bongkar kendaraan</p>
                </div>
                <div>
                    <span class="badge bg-primary p-3">
                        <i class="bi bi-calendar"></i> <?php echo date('d F Y'); ?>
                        <span class="ms-2 bg-white text-primary px-2 py-1 rounded-pill">
                            <i class="bi bi-clock-history"></i> <?php echo $today_stats['total_hari_ini'] ?? 0; ?> Hari Ini
                        </span>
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
            
            <!-- Filter Periode -->
            <div class="filter-card">
                <h5 class="mb-4"><i class="bi bi-funnel me-2" style="color: #667eea;"></i> Filter Estimasi</h5>
                <form method="GET" class="row align-items-end">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Tanggal Awal</label>
                        <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Tanggal Akhir</label>
                        <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Tipe Material</label>
                        <select class="form-select" name="material_type">
                            <option value="all" <?php echo $material_type == 'all' ? 'selected' : ''; ?>>Semua Tipe</option>
                            <option value="Raw Material" <?php echo $material_type == 'Raw Material' ? 'selected' : ''; ?>>Raw Material</option>
                            <option value="Packaging Material" <?php echo $material_type == 'Packaging Material' ? 'selected' : ''; ?>>Packaging Material</option>
                            <option value="Finish Goods" <?php echo $material_type == 'Finish Goods' ? 'selected' : ''; ?>>Finish Goods</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>Semua Status</option>
                            <option value="Aktif" <?php echo $status_filter == 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="Terealisasi" <?php echo $status_filter == 'Terealisasi' ? 'selected' : ''; ?>>Terealisasi</option>
                            <option value="Dibatalkan" <?php echo $status_filter == 'Dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Tampilkan
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row">
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card" style="border-left-color: #4e73df;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Total Estimasi</p>
                                <h3 class="mb-0"><?php echo $stats['total'] ?? 0; ?></h3>
                                <small class="text-muted">
                                    RM: <?php echo $stats['total_rm'] ?? 0; ?> | 
                                    PM: <?php echo $stats['total_pm'] ?? 0; ?> | 
                                    FG: <?php echo $stats['total_fg'] ?? 0; ?>
                                </small>
                            </div>
                            <div class="stat-icon" style="background: #4e73df;">
                                <i class="bi bi-clock-history"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card" style="border-left-color: #1cc88a;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Total Berat/QTY</p>
                                <h3 class="mb-0"><?php echo number_format(($stats['total_berat_fg'] ?? 0) + ($stats['total_qty_rm_pm'] ?? 0)); ?></h3>
                                <small class="text-muted">
                                    FG: <?php echo number_format($stats['total_berat_fg'] ?? 0); ?> |
                                    RM/PM: <?php echo number_format($stats['total_qty_rm_pm'] ?? 0); ?>
                                </small>
                            </div>
                            <div class="stat-icon" style="background: #1cc88a;">
                                <i class="bi bi-box"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card" style="border-left-color: #f6c23e;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Total Estimasi Durasi</p>
                                <h3 class="mb-0"><?php echo round($stats['total_durasi'] ?? 0); ?> menit</h3>
                                <small class="text-muted">
                                    Rata-rata: <?php echo round($stats['avg_durasi'] ?? 0); ?> menit
                                </small>
                            </div>
                            <div class="stat-icon" style="background: #f6c23e;">
                                <i class="bi bi-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card" style="border-left-color: #36b9cc;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Status</p>
                                <h3 class="mb-0">
                                    <span class="badge bg-primary"><?php echo $stats['aktif'] ?? 0; ?></span>
                                    <span class="badge bg-success"><?php echo $stats['terealisasi'] ?? 0; ?></span>
                                    <span class="badge bg-danger"><?php echo $stats['dibatalkan'] ?? 0; ?></span>
                                </h3>
                                <small class="text-muted">Aktif | Terealisasi | Dibatalkan</small>
                            </div>
                            <div class="stat-icon" style="background: #36b9cc;">
                                <i class="bi bi-bar-chart"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Form Input/Edit -->
            <div class="form-card">
                <h5 class="mb-4">
                    <i class="bi bi-<?php echo isset($edit_data) ? 'pencil-square' : 'plus-circle'; ?> me-2" style="color: #667eea;"></i>
                    <?php echo isset($edit_data) ? 'Edit Estimasi Bongkar' : 'Tambah Estimasi Bongkar'; ?>
                </h5>
                
                <form method="POST" action="" id="estimasiForm">
                    <?php if(isset($edit_data)): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">No. Mobil <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="no_mobil" 
                                   value="<?php echo isset($edit_data) ? $edit_data['no_mobil'] : ''; ?>" 
                                   placeholder="Contoh: B 1234 XYZ" required>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Tipe Material <span class="text-danger">*</span></label>
                            <select class="form-select" name="material_type" id="material_type" required onchange="toggleMaterialFields()">
                                <option value="">-- Pilih Tipe --</option>
                                <option value="Raw Material" <?php echo (isset($edit_data) && $edit_data['material_type'] == 'Raw Material') ? 'selected' : ''; ?>>Raw Material</option>
                                <option value="Packaging Material" <?php echo (isset($edit_data) && $edit_data['material_type'] == 'Packaging Material') ? 'selected' : ''; ?>>Packaging Material</option>
                                <option value="Finish Goods" <?php echo (isset($edit_data) && $edit_data['material_type'] == 'Finish Goods') ? 'selected' : ''; ?>>Finish Goods</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Estimasi Mulai <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" name="estimasi_mulai" 
                                   id="estimasi_mulai"
                                   value="<?php echo isset($edit_data) ? date('Y-m-d\TH:i', strtotime($edit_data['estimasi_mulai'])) : date('Y-m-d\TH:i', strtotime('+1 hour')); ?>" 
                                   required onchange="hitungEstimasiDurasi()">
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Estimasi Selesai <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" name="estimasi_selesai" 
                                   id="estimasi_selesai"
                                   value="<?php echo isset($edit_data) ? date('Y-m-d\TH:i', strtotime($edit_data['estimasi_selesai'])) : date('Y-m-d\TH:i', strtotime('+3 hour')); ?>" 
                                   required onchange="hitungEstimasiDurasi()">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Estimasi Durasi (Jam)</label>
                            <input type="text" class="form-control" name="estimasi_durasi_jam" 
                                   id="estimasi_durasi_jam"
                                   value="<?php echo isset($edit_data) ? $edit_data['estimasi_durasi_jam'] : ''; ?>" 
                                   readonly placeholder="00:00:00">
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Estimasi Durasi (Menit)</label>
                            <input type="number" class="form-control" name="estimasi_durasi_menit" 
                                   id="estimasi_durasi_menit"
                                   value="<?php echo isset($edit_data) ? $edit_data['estimasi_durasi_menit'] : ''; ?>" 
                                   readonly placeholder="0">
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Jumlah Personil</label>
                            <input type="number" class="form-control" name="jumlah_personil" 
                                   value="<?php echo isset($edit_data) ? $edit_data['jumlah_personil'] : '4'; ?>" 
                                   placeholder="Jumlah pekerja" min="1" required>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="status_select">
                                <option value="Aktif" <?php echo (isset($edit_data) && $edit_data['status'] == 'Aktif') ? 'selected' : ''; ?>>Aktif</option>
                                <option value="Terealisasi" <?php echo (isset($edit_data) && $edit_data['status'] == 'Terealisasi') ? 'selected' : ''; ?>>Terealisasi</option>
                                <option value="Dibatalkan" <?php echo (isset($edit_data) && $edit_data['status'] == 'Dibatalkan') ? 'selected' : ''; ?>>Dibatalkan</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Finish Goods Fields -->
                    <div id="finish_goods_fields" style="display: <?php echo (isset($edit_data) && $edit_data['material_type'] == 'Finish Goods') ? 'block' : 'none'; ?>;">
                        <h6 class="mt-4 mb-3" style="color: #667eea;"><i class="bi bi-box"></i> Detail Finish Goods</h6>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nomor SO</label>
                                <input type="text" class="form-control" name="nomor_so" 
                                       value="<?php echo isset($edit_data) ? $edit_data['nomor_so'] : ''; ?>" 
                                       placeholder="1100003385">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nomor DO</label>
                                <input type="text" class="form-control" name="nomor_do" 
                                       value="<?php echo isset($edit_data) ? $edit_data['nomor_do'] : ''; ?>" 
                                       placeholder="2100052942">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Tujuan</label>
                                <input type="text" class="form-control" name="tujuan" 
                                       value="<?php echo isset($edit_data) ? $edit_data['tujuan'] : ''; ?>" 
                                       placeholder="MS KACS">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nama Material</label>
                                <input type="text" class="form-control" name="nama_material" 
                                       value="<?php echo isset($edit_data) ? $edit_data['nama_material'] : ''; ?>" 
                                       placeholder="KANZLER SINGLES ORIGINAL NEW">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Total Berat</label>
                                <input type="number" class="form-control" name="total_berat" 
                                       value="<?php echo isset($edit_data) ? $edit_data['total_berat'] : ''; ?>" 
                                       placeholder="11466" min="0">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Satuan Gramasi</label>
                                <input type="number" class="form-control" name="satuan_gramasi" 
                                       value="<?php echo isset($edit_data) ? $edit_data['satuan_gramasi'] : ''; ?>" 
                                       placeholder="7.8" step="0.1">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> Estimasi Produktivitas: 
                                    <strong id="estimasi_produktivitas_text">
                                        <?php 
                                            if (isset($edit_data) && $edit_data['estimasi_produktivitas'] > 0) {
                                                echo number_format($edit_data['estimasi_produktivitas'], 4) . ' kg/menit/orang';
                                            } else {
                                                echo 'Belum dihitung';
                                            }
                                        ?>
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Raw Material Fields -->
                    <div id="raw_material_fields" style="display: <?php echo (isset($edit_data) && $edit_data['material_type'] == 'Raw Material') ? 'block' : 'none'; ?>;">
                        <h6 class="mt-4 mb-3" style="color: #667eea;"><i class="bi bi-box"></i> Detail Raw Material</h6>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nama Barang</label>
                                <input type="text" class="form-control" name="nama_barang" 
                                       value="<?php echo isset($edit_data) ? $edit_data['nama_barang'] : ''; ?>" 
                                       placeholder="PUTIH TELUR">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">QTY Barang (kg)</label>
                                <input type="number" class="form-control" name="qty_barang" 
                                       value="<?php echo isset($edit_data) ? $edit_data['qty_barang'] : ''; ?>" 
                                       placeholder="1596" min="0">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Keterangan</label>
                                <input type="text" class="form-control" name="keterangan" 
                                       value="<?php echo isset($edit_data) ? $edit_data['keterangan'] : ''; ?>" 
                                       placeholder="OFF HARI MINGGU">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> Estimasi Residental Time: 
                                    <strong id="estimasi_residental_time_text">
                                        <?php 
                                            if (isset($edit_data) && $edit_data['estimasi_residental_time'] > 0) {
                                                echo number_format($edit_data['estimasi_residental_time'], 4) . ' kg/menit/orang';
                                            } else {
                                                echo 'Belum dihitung';
                                            }
                                        ?>
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Packaging Material Fields -->
                    <div id="packaging_material_fields" style="display: <?php echo (isset($edit_data) && $edit_data['material_type'] == 'Packaging Material') ? 'block' : 'none'; ?>;">
                        <h6 class="mt-4 mb-3" style="color: #667eea;"><i class="bi bi-box-seam"></i> Detail Packaging Material</h6>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Mobil Ke -</label>
                                <input type="number" class="form-control" name="mobil_ke" 
                                       value="<?php echo isset($edit_data) ? $edit_data['mobil_ke'] : '1'; ?>" 
                                       placeholder="1" min="1">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">QTY Barang</label>
                                <input type="number" class="form-control" name="qty_barang" 
                                       value="<?php echo isset($edit_data) ? $edit_data['qty_barang'] : ''; ?>" 
                                       placeholder="35258" min="0">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Keterangan</label>
                                <input type="text" class="form-control" name="keterangan" 
                                       value="<?php echo isset($edit_data) ? $edit_data['keterangan'] : ''; ?>" 
                                       placeholder="Keterangan">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> Estimasi Residental Time PM: 
                                    <strong id="estimasi_residental_time_pm_text">
                                        <?php 
                                            if (isset($edit_data) && $edit_data['estimasi_residental_time_pm'] > 0) {
                                                echo number_format($edit_data['estimasi_residental_time_pm'], 4) . ' unit/menit/orang';
                                            } else {
                                                echo 'Belum dihitung';
                                            }
                                        ?>
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-12 mt-4">
                        <?php if(isset($edit_data)): ?>
                            <button type="submit" name="update" class="btn btn-success">
                                <i class="bi bi-check-circle"></i> Update Estimasi
                            </button>
                            <a href="estimasi.php" class="btn btn-secondary ms-2">
                                <i class="bi bi-x-circle"></i> Batal
                            </a>
                        <?php else: ?>
                            <button type="submit" name="add" class="btn btn-primary">
                                <i class="bi bi-save"></i> Simpan Estimasi
                            </button>
                            <button type="reset" class="btn btn-outline-secondary ms-2">
                                <i class="bi bi-arrow-counterclockwise"></i> Reset
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <!-- JavaScript Functions -->
            <script>
            function hitungEstimasiDurasi() {
                const mulai = document.getElementById('estimasi_mulai');
                const selesai = document.getElementById('estimasi_selesai');
                const durasiJam = document.getElementById('estimasi_durasi_jam');
                const durasiMenit = document.getElementById('estimasi_durasi_menit');
                
                if (mulai && selesai && mulai.value && selesai.value) {
                    const startTime = new Date(mulai.value).getTime();
                    const endTime = new Date(selesai.value).getTime();
                    
                    if (endTime > startTime) {
                        const diffMs = endTime - startTime;
                        const diffMenit = Math.floor(diffMs / (1000 * 60));
                        const jam = Math.floor(diffMenit / 60);
                        const menit = diffMenit % 60;
                        const detik = Math.floor((diffMs % (1000 * 60)) / 1000);
                        const formatJam = `${jam.toString().padStart(2, '0')}:${menit.toString().padStart(2, '0')}:${detik.toString().padStart(2, '0')}`;
                        
                        durasiJam.value = formatJam;
                        durasiMenit.value = diffMenit;
                        
                        // Hitung estimasi produktivitas jika field tersedia
                        hitungEstimasiProduktivitas();
                    } else {
                        alert('Waktu selesai harus lebih besar dari waktu mulai!');
                        selesai.value = '';
                        durasiJam.value = '';
                        durasiMenit.value = '';
                    }
                }
            }
            
            function hitungEstimasiProduktivitas() {
                const materialType = document.getElementById('material_type').value;
                const durasiMenit = document.getElementById('estimasi_durasi_menit').value;
                const jumlahPersonil = document.querySelector('input[name="jumlah_personil"]').value;
                
                if (!durasiMenit || !jumlahPersonil || durasiMenit <= 0) return;
                
                if (materialType === 'Finish Goods') {
                    const totalBerat = document.querySelector('input[name="total_berat"]').value;
                    if (totalBerat && totalBerat > 0) {
                        const produktivitas = totalBerat / (durasiMenit * jumlahPersonil);
                        document.getElementById('estimasi_produktivitas_text').innerHTML = 
                            produktivitas.toFixed(4) + ' kg/menit/orang';
                    }
                } else if (materialType === 'Raw Material') {
                    const qtyBarang = document.querySelector('input[name="qty_barang"]').value;
                    if (qtyBarang && qtyBarang > 0) {
                        const residentalTime = qtyBarang / (durasiMenit * jumlahPersonil);
                        document.getElementById('estimasi_residental_time_text').innerHTML = 
                            residentalTime.toFixed(4) + ' kg/menit/orang';
                    }
                } else if (materialType === 'Packaging Material') {
                    const qtyBarang = document.querySelector('input[name="qty_barang"]').value;
                    if (qtyBarang && qtyBarang > 0) {
                        const residentalTimePm = qtyBarang / (durasiMenit * jumlahPersonil);
                        document.getElementById('estimasi_residental_time_pm_text').innerHTML = 
                            residentalTimePm.toFixed(4) + ' unit/menit/orang';
                    }
                }
            }
            
            function toggleMaterialFields() {
                const type = document.getElementById('material_type').value;
                
                document.getElementById('finish_goods_fields').style.display = 'none';
                document.getElementById('raw_material_fields').style.display = 'none';
                document.getElementById('packaging_material_fields').style.display = 'none';
                
                if (type === 'Finish Goods') {
                    document.getElementById('finish_goods_fields').style.display = 'block';
                } else if (type === 'Raw Material') {
                    document.getElementById('raw_material_fields').style.display = 'block';
                } else if (type === 'Packaging Material') {
                    document.getElementById('packaging_material_fields').style.display = 'block';
                }
                
                hitungEstimasiProduktivitas();
            }
            
            function confirmDelete(id) {
                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: "Data estimasi akan dihapus permanent!",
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
            
            document.addEventListener('DOMContentLoaded', function() {
                if (document.getElementById('estimasi_mulai')) {
                    hitungEstimasiDurasi();
                }
                
                const materialType = document.getElementById('material_type');
                if (materialType) {
                    toggleMaterialFields();
                    materialType.addEventListener('change', toggleMaterialFields);
                }
                
                // Add event listeners for input changes to recalculate productivity
                const inputs = document.querySelectorAll('input[name="total_berat"], input[name="qty_barang"], input[name="jumlah_personil"]');
                inputs.forEach(input => {
                    input.addEventListener('change', hitungEstimasiProduktivitas);
                    input.addEventListener('keyup', hitungEstimasiProduktivitas);
                });
            });
            </script>
            
            <!-- Export & Summary -->
            <div class="filter-card">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="mb-0"><i class="bi bi-download me-2" style="color: #667eea;"></i> Export Data Estimasi</h5>
                        <p class="text-muted mb-0">Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
                        <p class="text-muted">Tipe: <?php echo $material_type == 'all' ? 'Semua Tipe' : $material_type; ?> | Status: <?php echo $status_filter == 'all' ? 'Semua Status' : $status_filter; ?></p>
                    </div>
                    <div class="col-md-6">
                        <div class="export-buttons">
                            <a href="export_estimasi.php?type=excel&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=<?php echo $material_type; ?>&status=<?php echo $status_filter; ?>" 
                               class="export-btn export-excel">
                                <i class="bi bi-file-earmark-excel"></i> Export Excel
                            </a>
                            <a href="export_estimasi.php?type=pdf&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=<?php echo $material_type; ?>&status=<?php echo $status_filter; ?>" 
                               class="export-btn export-pdf">
                                <i class="bi bi-file-earmark-pdf"></i> Export PDF
                            </a>
                            <a href="export_estimasi.php?type=print&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=<?php echo $material_type; ?>&status=<?php echo $status_filter; ?>" 
                               class="export-btn export-print" target="_blank">
                                <i class="bi bi-printer"></i> Print
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tabs for Material Type -->
            <div class="tab-container">
                <a href="?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=all&status=<?php echo $status_filter; ?>" 
                   class="tab-btn <?php echo $material_type == 'all' ? 'active' : ''; ?>">
                    <i class="bi bi-grid"></i> Semua Data (<?php echo count($estimasis); ?>)
                </a>
                <a href="?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=Finish Goods&status=<?php echo $status_filter; ?>" 
                   class="tab-btn <?php echo $material_type == 'Finish Goods' ? 'active' : ''; ?>">
                    <i class="bi bi-box"></i> Finish Goods (<?php echo count($fg_data); ?>)
                </a>
                <a href="?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=Raw Material&status=<?php echo $status_filter; ?>" 
                   class="tab-btn <?php echo $material_type == 'Raw Material' ? 'active' : ''; ?>">
                    <i class="bi bi-box"></i> Raw Material (<?php echo count($rm_data); ?>)
                </a>
                <a href="?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=Packaging Material&status=<?php echo $status_filter; ?>" 
                   class="tab-btn <?php echo $material_type == 'Packaging Material' ? 'active' : ''; ?>">
                    <i class="bi bi-box-seam"></i> Packaging Material (<?php echo count($pm_data); ?>)
                </a>
            </div>
            
            <!-- Data Tables - Selalu Tampil Sesuai Filter -->
            <?php if ($material_type == 'all' || $material_type == 'Finish Goods'): ?>
            <div class="table-card">
                <h5 class="mb-4"><i class="bi bi-box me-2" style="color: #667eea;"></i> Estimasi Finish Goods</h5>
                <?php if (count($fg_data) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="fgDataTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>ID Estimasi</th>
                                <th>Tgl Estimasi</th>
                                <th>No. Mobil</th>
                                <th>Nomor SO</th>
                                <th>Nomor DO</th>
                                <th>Tujuan</th>
                                <th>Nama Material</th>
                                <th>Total Berat</th>
                                <th>Estimasi Mulai</th>
                                <th>Estimasi Selesai</th>
                                <th>Durasi</th>
                                <th>Personil</th>
                                <th>Estimasi Produktivitas</th>
                                <th>Status</th>
                                <th>Week</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; ?>
                            <?php foreach($fg_data as $row): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><span class="estimasi-badge"><?php echo $row['estimasi_id']; ?></span></td>
                                <td><?php echo date('d-M-y', strtotime($row['created_at'])); ?></td>
                                <td><span class="vehicle-plate"><?php echo $row['no_mobil']; ?></span></td>
                                <td><?php echo $row['nomor_so'] ?? '-'; ?></td>
                                <td><?php echo $row['nomor_do'] ?? '-'; ?></td>
                                <td><?php echo $row['tujuan'] ?? '-'; ?></td>
                                <td><?php echo $row['nama_material'] ?? '-'; ?></td>
                                <td class="text-end"><?php echo $row['total_berat'] ? number_format($row['total_berat']) : '-'; ?></td>
                                <td><?php echo date('d-m-Y H:i', strtotime($row['estimasi_mulai'])); ?></td>
                                <td><?php echo date('d-m-Y H:i', strtotime($row['estimasi_selesai'])); ?></td>
                                <td><?php echo $row['estimasi_durasi_jam'] ? substr($row['estimasi_durasi_jam'], 0, 5) : '-'; ?> (<?php echo $row['estimasi_durasi_menit']; ?> min)</td>
                                <td class="text-center"><?php echo $row['jumlah_personil']; ?> Org</td>
                                <td class="text-end"><?php echo $row['estimasi_produktivitas'] ? number_format($row['estimasi_produktivitas'], 4) : '-'; ?></td>
                                <td>
                                    <?php 
                                        $status_class = '';
                                        if ($row['status'] == 'Aktif') $status_class = 'status-aktif';
                                        elseif ($row['status'] == 'Terealisasi') $status_class = 'status-terealisasi';
                                        elseif ($row['status'] == 'Dibatalkan') $status_class = 'status-dibatalkan';
                                    ?>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </td>
                                <td><span class="week-badge">Week <?php echo $row['week_number']; ?></span></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning action-btn" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="view_estimasi.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info action-btn" title="View Detail" target="_blank">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if(isAdmin()): ?>
                                        <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $row['id']; ?>)" class="btn btn-sm btn-danger action-btn" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="no-data">
                    <i class="bi bi-inbox"></i>
                    <h6 class="mt-3">Belum ada estimasi Finish Goods</h6>
                    <p class="text-muted">Silakan tambah estimasi Finish Goods menggunakan form di atas</p>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <?php if ($material_type == 'all' || $material_type == 'Raw Material'): ?>
            <div class="table-card">
                <h5 class="mb-4"><i class="bi bi-box me-2" style="color: #667eea;"></i> Estimasi Raw Material</h5>
                <?php if (count($rm_data) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="rmDataTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>ID Estimasi</th>
                                <th>Tgl Estimasi</th>
                                <th>No. Mobil</th>
                                <th>Nama Barang</th>
                                <th>QTY (kg)</th>
                                <th>Estimasi Mulai</th>
                                <th>Estimasi Selesai</th>
                                <th>Durasi</th>
                                <th>Personil</th>
                                <th>Estimasi Residental Time</th>
                                <th>Status</th>
                                <th>Week</th>
                                <th>Keterangan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; ?>
                            <?php foreach($rm_data as $row): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><span class="estimasi-badge"><?php echo $row['estimasi_id']; ?></span></td>
                                <td><?php echo date('d-M-y', strtotime($row['created_at'])); ?></td>
                                <td><span class="vehicle-plate"><?php echo $row['no_mobil']; ?></span></td>
                                <td><?php echo $row['nama_barang'] ?? '-'; ?></td>
                                <td class="text-end"><?php echo $row['qty_barang'] ? number_format($row['qty_barang']) . ' Kg' : '-'; ?></td>
                                <td><?php echo date('d-m-Y H:i', strtotime($row['estimasi_mulai'])); ?></td>
                                <td><?php echo date('d-m-Y H:i', strtotime($row['estimasi_selesai'])); ?></td>
                                <td><?php echo $row['estimasi_durasi_jam'] ? substr($row['estimasi_durasi_jam'], 0, 5) : '-'; ?> (<?php echo $row['estimasi_durasi_menit']; ?> min)</td>
                                <td class="text-center"><?php echo $row['jumlah_personil']; ?> Org</td>
                                <td class="text-end"><?php echo $row['estimasi_residental_time'] ? number_format($row['estimasi_residental_time'], 4) : '-'; ?></td>
                                <td>
                                    <?php 
                                        $status_class = '';
                                        if ($row['status'] == 'Aktif') $status_class = 'status-aktif';
                                        elseif ($row['status'] == 'Terealisasi') $status_class = 'status-terealisasi';
                                        elseif ($row['status'] == 'Dibatalkan') $status_class = 'status-dibatalkan';
                                    ?>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </td>
                                <td><span class="week-badge">Week <?php echo $row['week_number']; ?></span></td>
                                <td><?php echo $row['keterangan'] ?? '-'; ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning action-btn" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="view_estimasi.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info action-btn" title="View Detail" target="_blank">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if(isAdmin()): ?>
                                        <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $row['id']; ?>)" class="btn btn-sm btn-danger action-btn" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="no-data">
                    <i class="bi bi-inbox"></i>
                    <h6 class="mt-3">Belum ada estimasi Raw Material</h6>
                    <p class="text-muted">Silakan tambah estimasi Raw Material menggunakan form di atas</p>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <?php if ($material_type == 'all' || $material_type == 'Packaging Material'): ?>
            <div class="table-card">
                <h5 class="mb-4"><i class="bi bi-box-seam me-2" style="color: #667eea;"></i> Estimasi Packaging Material</h5>
                <?php if (count($pm_data) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="pmDataTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>ID Estimasi</th>
                                <th>Tgl Estimasi</th>
                                <th>No. Mobil</th>
                                <th>Mobil Ke -</th>
                                <th>QTY</th>
                                <th>Estimasi Mulai</th>
                                <th>Estimasi Selesai</th>
                                <th>Durasi</th>
                                <th>Personil</th>
                                <th>Estimasi Residental Time PM</th>
                                <th>Status</th>
                                <th>Week</th>
                                <th>Keterangan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; ?>
                            <?php foreach($pm_data as $row): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><span class="estimasi-badge"><?php echo $row['estimasi_id']; ?></span></td>
                                <td><?php echo date('d-M-y', strtotime($row['created_at'])); ?></td>
                                <td><span class="vehicle-plate"><?php echo $row['no_mobil']; ?></span></td>
                                <td class="text-center"><?php echo $row['mobil_ke'] ?? '1'; ?></td>
                                <td class="text-end"><?php echo $row['qty_barang'] ? number_format($row['qty_barang']) : '-'; ?></td>
                                <td><?php echo date('d-m-Y H:i', strtotime($row['estimasi_mulai'])); ?></td>
                                <td><?php echo date('d-m-Y H:i', strtotime($row['estimasi_selesai'])); ?></td>
                                <td><?php echo $row['estimasi_durasi_jam'] ? substr($row['estimasi_durasi_jam'], 0, 5) : '-'; ?> (<?php echo $row['estimasi_durasi_menit']; ?> min)</td>
                                <td class="text-center"><?php echo $row['jumlah_personil']; ?> Org</td>
                                <td class="text-end"><?php echo $row['estimasi_residental_time_pm'] ? number_format($row['estimasi_residental_time_pm'], 4) : '-'; ?></td>
                                <td>
                                    <?php 
                                        $status_class = '';
                                        if ($row['status'] == 'Aktif') $status_class = 'status-aktif';
                                        elseif ($row['status'] == 'Terealisasi') $status_class = 'status-terealisasi';
                                        elseif ($row['status'] == 'Dibatalkan') $status_class = 'status-dibatalkan';
                                    ?>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </td>
                                <td><span class="week-badge">Week <?php echo $row['week_number']; ?></span></td>
                                <td><?php echo $row['keterangan'] ?? '-'; ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning action-btn" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="view_estimasi.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info action-btn" title="View Detail" target="_blank">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if(isAdmin()): ?>
                                        <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $row['id']; ?>)" class="btn btn-sm btn-danger action-btn" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="no-data">
                    <i class="bi bi-inbox"></i>
                    <h6 class="mt-3">Belum ada estimasi Packaging Material</h6>
                    <p class="text-muted">Silakan tambah estimasi Packaging Material menggunakan form di atas</p>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
    $(document).ready(function() {
        // Initialize DataTables
        if ($.fn.DataTable.isDataTable('#fgDataTable')) {
            $('#fgDataTable').DataTable().destroy();
        }
        $('#fgDataTable').DataTable({
            pageLength: 25,
            order: [[2, 'desc']],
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
        
        $('#rmDataTable').DataTable({
            pageLength: 25,
            order: [[2, 'desc']],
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
        
        $('#pmDataTable').DataTable({
            pageLength: 25,
            order: [[2, 'desc']],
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
</body>
</html>