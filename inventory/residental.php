<?php
require_once 'config/config.php';

if (!isSecurity()) {
    header("Location: index.php");
    exit();
}

$pageTitle = 'Residental Time - WMS System';

include 'layouts/header.php';
include 'layouts/sidebar.php';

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

// ============================================
// HANDLE DELETE RESIDENTAL
// ============================================
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];
        
        $query = "DELETE FROM residental_time WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Delete Residental', 'residental_time', $id);
            $success = "Data residental berhasil dihapus!";
        }
        
        header("Location: residental.php?success=deleted");
        exit();
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE START UNLOADING
// ============================================
if (isset($_GET['start'])) {
    try {
        $id = $_GET['start'];
        
        $query = "UPDATE residental_time SET 
                  mulai_proses_bongkar = NOW(),
                  status = 'Proses Bongkar'
                  WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Start Unloading', 'residental_time', $id);
            $success = "Proses bongkar dimulai!";
        }
        
        header("Location: residental.php?success=started");
        exit();
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE FINISH UNLOADING
// ============================================
if (isset($_GET['finish'])) {
    try {
        $id = $_GET['finish'];
        
        $query = "UPDATE residental_time SET 
                  selesai_bongkar = NOW(),
                  status = 'Selesai',
                  satuan_jam = TIMEDIFF(NOW(), mulai_proses_bongkar),
                  satuan_menit = TIMESTAMPDIFF(MINUTE, mulai_proses_bongkar, NOW()),
                  durasi = TIMEDIFF(NOW(), mulai_proses_bongkar)
                  WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            // Hitung ulang produktivitas
            $query_calc = "SELECT * FROM residental_time WHERE id = :id";
            $stmt_calc = $db->prepare($query_calc);
            $stmt_calc->bindParam(':id', $id);
            $stmt_calc->execute();
            $data = $stmt_calc->fetch(PDO::FETCH_ASSOC);
            
            if ($data) {
                $produktivitas = 0;
                $residental_time = 0;
                $residental_time_pm = 0;
                
                if ($data['material_type'] == 'Finish Goods' && $data['total_berat'] && $data['satuan_menit'] && $data['jumlah_personil'] && $data['satuan_menit'] > 0) {
                    $produktivitas = $data['total_berat'] / ($data['satuan_menit'] * $data['jumlah_personil']);
                }
                
                if ($data['material_type'] == 'Raw Material' && $data['qty_barang'] && $data['satuan_menit'] && $data['jumlah_personil'] && $data['satuan_menit'] > 0) {
                    $residental_time = $data['qty_barang'] / ($data['satuan_menit'] * $data['jumlah_personil']);
                }
                
                if ($data['material_type'] == 'Packaging Material' && $data['qty_barang'] && $data['satuan_menit'] && $data['jumlah_personil'] && $data['satuan_menit'] > 0) {
                    $residental_time_pm = $data['qty_barang'] / ($data['satuan_menit'] * $data['jumlah_personil']);
                }
                
                $query_update = "UPDATE residental_time SET 
                                produktivitas = :produktivitas,
                                residental_time = :residental_time,
                                residental_time_pm = :residental_time_pm
                                WHERE id = :id";
                $stmt_update = $db->prepare($query_update);
                $stmt_update->bindParam(':produktivitas', $produktivitas);
                $stmt_update->bindParam(':residental_time', $residental_time);
                $stmt_update->bindParam(':residental_time_pm', $residental_time_pm);
                $stmt_update->bindParam(':id', $id);
                $stmt_update->execute();
            }
            
            logActivity($_SESSION['user_id'], 'Finish Unloading', 'residental_time', $id);
            $success = "Proses bongkar selesai!";
        }
        
        header("Location: residental.php?success=finished");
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
    $query = "SELECT * FROM residental_time WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ============================================
// HANDLE UPDATE RESIDENTAL
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    try {
        $id = $_POST['id'];
        $no_mobil = $_POST['no_mobil'];
        $material_type = $_POST['material_type'];
        $jumlah_personil = !empty($_POST['jumlah_personil']) ? $_POST['jumlah_personil'] : 0;
        $status = $_POST['status'];
        
        $nomor_so = !empty($_POST['nomor_so']) ? $_POST['nomor_so'] : null;
        $nomor_do = !empty($_POST['nomor_do']) ? $_POST['nomor_do'] : null;
        $jam_berangkat = !empty($_POST['jam_berangkat']) ? $_POST['jam_berangkat'] : null;
        $tujuan = !empty($_POST['tujuan']) ? $_POST['tujuan'] : null;
        $kode = !empty($_POST['kode']) ? $_POST['kode'] : null;
        $nama_material = !empty($_POST['nama_material']) ? $_POST['nama_material'] : null;
        $kode_produksi = !empty($_POST['kode_produksi']) ? $_POST['kode_produksi'] : null;
        $in_car = !empty($_POST['in_car']) ? $_POST['in_car'] : null;
        $in_pack = !empty($_POST['in_pack']) ? $_POST['in_pack'] : null;
        $no_segel = !empty($_POST['no_segel']) ? $_POST['no_segel'] : null;
        $no_shipment = !empty($_POST['no_shipment']) ? $_POST['no_shipment'] : null;
        $status_change_shipment = !empty($_POST['status_change_shipment']) ? $_POST['status_change_shipment'] : null;
        $satuan_gramasi = !empty($_POST['satuan_gramasi']) ? $_POST['satuan_gramasi'] : null;
        $total_berat = !empty($_POST['total_berat']) ? $_POST['total_berat'] : null;
        
        $nama_barang = !empty($_POST['nama_barang']) ? $_POST['nama_barang'] : null;
        $qty_barang = !empty($_POST['qty_barang']) ? $_POST['qty_barang'] : null;
        $keterangan = !empty($_POST['keterangan']) ? $_POST['keterangan'] : null;
        
        $mobil_ke = !empty($_POST['mobil_ke']) ? $_POST['mobil_ke'] : 1;
        
        $mulai_proses_bongkar = !empty($_POST['mulai_proses_bongkar']) ? $_POST['mulai_proses_bongkar'] : null;
        $selesai_bongkar = !empty($_POST['selesai_bongkar']) ? $_POST['selesai_bongkar'] : null;
        $satuan_jam = !empty($_POST['satuan_jam']) ? $_POST['satuan_jam'] : null;
        $satuan_menit = !empty($_POST['satuan_menit']) ? $_POST['satuan_menit'] : 0;
        $durasi = $satuan_jam;
        
        $produktivitas = 0;
        if ($material_type == 'Finish Goods' && $total_berat && $satuan_menit && $jumlah_personil && $satuan_menit > 0) {
            $produktivitas = $total_berat / ($satuan_menit * $jumlah_personil);
        }
        
        $residental_time = 0;
        if ($material_type == 'Raw Material' && $qty_barang && $satuan_menit && $jumlah_personil && $satuan_menit > 0) {
            $residental_time = $qty_barang / ($satuan_menit * $jumlah_personil);
        }
        
        $residental_time_pm = 0;
        if ($material_type == 'Packaging Material' && $qty_barang && $satuan_menit && $jumlah_personil && $satuan_menit > 0) {
            $residental_time_pm = $qty_barang / ($satuan_menit * $jumlah_personil);
        }
        
        $query = "UPDATE residental_time SET 
                  no_mobil = :no_mobil,
                  material_type = :material_type,
                  jumlah_personil = :jumlah_personil,
                  status = :status,
                  nomor_so = :nomor_so,
                  nomor_do = :nomor_do,
                  jam_berangkat = :jam_berangkat,
                  tujuan = :tujuan,
                  kode = :kode,
                  nama_material = :nama_material,
                  kode_produksi = :kode_produksi,
                  in_car = :in_car,
                  in_pack = :in_pack,
                  no_segel = :no_segel,
                  no_shipment = :no_shipment,
                  status_change_shipment = :status_change_shipment,
                  satuan_gramasi = :satuan_gramasi,
                  total_berat = :total_berat,
                  nama_barang = :nama_barang,
                  qty_barang = :qty_barang,
                  keterangan = :keterangan,
                  mobil_ke = :mobil_ke,
                  mulai_proses_bongkar = :mulai_proses_bongkar,
                  selesai_bongkar = :selesai_bongkar,
                  satuan_jam = :satuan_jam,
                  satuan_menit = :satuan_menit,
                  durasi = :durasi,
                  produktivitas = :produktivitas,
                  residental_time = :residental_time,
                  residental_time_pm = :residental_time_pm
                  WHERE id = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':no_mobil', $no_mobil);
        $stmt->bindParam(':material_type', $material_type);
        $stmt->bindParam(':jumlah_personil', $jumlah_personil);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':nomor_so', $nomor_so);
        $stmt->bindParam(':nomor_do', $nomor_do);
        $stmt->bindParam(':jam_berangkat', $jam_berangkat);
        $stmt->bindParam(':tujuan', $tujuan);
        $stmt->bindParam(':kode', $kode);
        $stmt->bindParam(':nama_material', $nama_material);
        $stmt->bindParam(':kode_produksi', $kode_produksi);
        $stmt->bindParam(':in_car', $in_car);
        $stmt->bindParam(':in_pack', $in_pack);
        $stmt->bindParam(':no_segel', $no_segel);
        $stmt->bindParam(':no_shipment', $no_shipment);
        $stmt->bindParam(':status_change_shipment', $status_change_shipment);
        $stmt->bindParam(':satuan_gramasi', $satuan_gramasi);
        $stmt->bindParam(':total_berat', $total_berat);
        $stmt->bindParam(':nama_barang', $nama_barang);
        $stmt->bindParam(':qty_barang', $qty_barang);
        $stmt->bindParam(':keterangan', $keterangan);
        $stmt->bindParam(':mobil_ke', $mobil_ke);
        $stmt->bindParam(':mulai_proses_bongkar', $mulai_proses_bongkar);
        $stmt->bindParam(':selesai_bongkar', $selesai_bongkar);
        $stmt->bindParam(':satuan_jam', $satuan_jam);
        $stmt->bindParam(':satuan_menit', $satuan_menit);
        $stmt->bindParam(':durasi', $durasi);
        $stmt->bindParam(':produktivitas', $produktivitas);
        $stmt->bindParam(':residental_time', $residental_time);
        $stmt->bindParam(':residental_time_pm', $residental_time_pm);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Update Residental', 'residental_time', $id);
            $success = "Data residental berhasil diupdate!";
            header("Location: residental.php?success=updated");
            exit();
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE ADD RESIDENTAL
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    try {
        $no_mobil = $_POST['no_mobil'];
        $material_type = $_POST['material_type'];
        $kedatangan_registrasi = $_POST['kedatangan_registrasi'];
        $jumlah_personil = !empty($_POST['jumlah_personil']) ? $_POST['jumlah_personil'] : 0;
        
        $nomor_so = !empty($_POST['nomor_so']) ? $_POST['nomor_so'] : null;
        $nomor_do = !empty($_POST['nomor_do']) ? $_POST['nomor_do'] : null;
        $jam_berangkat = !empty($_POST['jam_berangkat']) ? $_POST['jam_berangkat'] : null;
        $tujuan = !empty($_POST['tujuan']) ? $_POST['tujuan'] : null;
        $kode = !empty($_POST['kode']) ? $_POST['kode'] : null;
        $nama_material = !empty($_POST['nama_material']) ? $_POST['nama_material'] : null;
        $kode_produksi = !empty($_POST['kode_produksi']) ? $_POST['kode_produksi'] : null;
        $in_car = !empty($_POST['in_car']) ? $_POST['in_car'] : null;
        $in_pack = !empty($_POST['in_pack']) ? $_POST['in_pack'] : null;
        $no_segel = !empty($_POST['no_segel']) ? $_POST['no_segel'] : null;
        $no_shipment = !empty($_POST['no_shipment']) ? $_POST['no_shipment'] : null;
        $status_change_shipment = !empty($_POST['status_change_shipment']) ? $_POST['status_change_shipment'] : null;
        $satuan_gramasi = !empty($_POST['satuan_gramasi']) ? $_POST['satuan_gramasi'] : null;
        $total_berat = !empty($_POST['total_berat']) ? $_POST['total_berat'] : null;
        
        $nama_barang = !empty($_POST['nama_barang']) ? $_POST['nama_barang'] : null;
        $qty_barang = !empty($_POST['qty_barang']) ? $_POST['qty_barang'] : null;
        $keterangan = !empty($_POST['keterangan']) ? $_POST['keterangan'] : null;
        
        $mobil_ke = !empty($_POST['mobil_ke']) ? $_POST['mobil_ke'] : 1;
        
        $mulai_proses_bongkar = !empty($_POST['mulai_proses_bongkar']) ? $_POST['mulai_proses_bongkar'] : null;
        $selesai_bongkar = !empty($_POST['selesai_bongkar']) ? $_POST['selesai_bongkar'] : null;
        
        $satuan_jam = null;
        $satuan_menit = null;
        $durasi = null;
        $produktivitas = 0;
        $residental_time = 0;
        $residental_time_pm = 0;
        
        if ($mulai_proses_bongkar && $selesai_bongkar) {
            $start = strtotime($mulai_proses_bongkar);
            $end = strtotime($selesai_bongkar);
            $diff_menit = round(($end - $start) / 60);
            
            if ($diff_menit > 0) {
                $jam = floor($diff_menit / 60);
                $menit = $diff_menit % 60;
                $detik = 0;
                $satuan_jam = sprintf("%02d:%02d:%02d", $jam, $menit, $detik);
                $satuan_menit = $diff_menit;
                $durasi = $satuan_jam;
                
                if ($material_type == 'Finish Goods' && $total_berat && $jumlah_personil) {
                    $produktivitas = $total_berat / ($diff_menit * $jumlah_personil);
                }
                
                if ($material_type == 'Raw Material' && $qty_barang && $jumlah_personil) {
                    $residental_time = $qty_barang / ($diff_menit * $jumlah_personil);
                }
                
                if ($material_type == 'Packaging Material' && $qty_barang && $jumlah_personil) {
                    $residental_time_pm = $qty_barang / ($diff_menit * $jumlah_personil);
                }
            }
        }
        
        $residental_id = generateResidentalID();
        
        $query = "INSERT INTO residental_time (
                    residental_id, no_mobil, material_type, kedatangan_registrasi, 
                    jumlah_personil, status, created_by,
                    nomor_so, nomor_do, jam_berangkat, tujuan, kode, nama_material,
                    kode_produksi, in_car, in_pack, no_segel, no_shipment,
                    status_change_shipment, satuan_gramasi, total_berat,
                    nama_barang, qty_barang, keterangan, mobil_ke,
                    mulai_proses_bongkar, selesai_bongkar, satuan_jam, satuan_menit, durasi,
                    produktivitas, residental_time, residental_time_pm
                  ) VALUES (
                    :residental_id, :no_mobil, :material_type, :kedatangan_registrasi,
                    :jumlah_personil, 'Waiting', :created_by,
                    :nomor_so, :nomor_do, :jam_berangkat, :tujuan, :kode, :nama_material,
                    :kode_produksi, :in_car, :in_pack, :no_segel, :no_shipment,
                    :status_change_shipment, :satuan_gramasi, :total_berat,
                    :nama_barang, :qty_barang, :keterangan, :mobil_ke,
                    :mulai_proses_bongkar, :selesai_bongkar, :satuan_jam, :satuan_menit, :durasi,
                    :produktivitas, :residental_time, :residental_time_pm
                  )";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':residental_id', $residental_id);
        $stmt->bindParam(':no_mobil', $no_mobil);
        $stmt->bindParam(':material_type', $material_type);
        $stmt->bindParam(':kedatangan_registrasi', $kedatangan_registrasi);
        $stmt->bindParam(':jumlah_personil', $jumlah_personil);
        $stmt->bindParam(':created_by', $_SESSION['user_id']);
        
        $stmt->bindParam(':nomor_so', $nomor_so);
        $stmt->bindParam(':nomor_do', $nomor_do);
        $stmt->bindParam(':jam_berangkat', $jam_berangkat);
        $stmt->bindParam(':tujuan', $tujuan);
        $stmt->bindParam(':kode', $kode);
        $stmt->bindParam(':nama_material', $nama_material);
        $stmt->bindParam(':kode_produksi', $kode_produksi);
        $stmt->bindParam(':in_car', $in_car);
        $stmt->bindParam(':in_pack', $in_pack);
        $stmt->bindParam(':no_segel', $no_segel);
        $stmt->bindParam(':no_shipment', $no_shipment);
        $stmt->bindParam(':status_change_shipment', $status_change_shipment);
        $stmt->bindParam(':satuan_gramasi', $satuan_gramasi);
        $stmt->bindParam(':total_berat', $total_berat);
        
        $stmt->bindParam(':nama_barang', $nama_barang);
        $stmt->bindParam(':qty_barang', $qty_barang);
        $stmt->bindParam(':keterangan', $keterangan);
        
        $stmt->bindParam(':mobil_ke', $mobil_ke);
        
        $stmt->bindParam(':mulai_proses_bongkar', $mulai_proses_bongkar);
        $stmt->bindParam(':selesai_bongkar', $selesai_bongkar);
        $stmt->bindParam(':satuan_jam', $satuan_jam);
        $stmt->bindParam(':satuan_menit', $satuan_menit);
        $stmt->bindParam(':durasi', $durasi);
        $stmt->bindParam(':produktivitas', $produktivitas);
        $stmt->bindParam(':residental_time', $residental_time);
        $stmt->bindParam(':residental_time_pm', $residental_time_pm);
        
        if ($stmt->execute()) {
            $residental_id_db = $db->lastInsertId();
            logActivity($_SESSION['user_id'], 'Add Residental', 'residental_time', $residental_id_db);
            $success = "Registrasi kendaraan berhasil!";
            header("Location: residental.php?success=added");
            exit();
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// GET ALL RESIDENTAL DATA WITH FILTER
// ============================================
$material_filter = "";
if ($material_type != 'all') {
    $material_filter = " AND r.material_type = :material_type";
}

$query = "SELECT r.*, 
                 u.username as created_by_username,
                 TIMESTAMPDIFF(MINUTE, r.mulai_proses_bongkar, r.selesai_bongkar) as durasi_menit_calc,
                 WEEK(r.kedatangan_registrasi, 1) as week_number,
                 YEAR(r.kedatangan_registrasi) as year_number
          FROM residental_time r
          LEFT JOIN users u ON r.created_by = u.id
          WHERE DATE(r.kedatangan_registrasi) BETWEEN :start_date AND :end_date
          $material_filter
          ORDER BY r.kedatangan_registrasi DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
if ($material_type != 'all') {
    $stmt->bindParam(':material_type', $material_type);
}
$stmt->execute();
$residentials = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// GET STATISTICS SUMMARY
// ============================================
$query_stats = "SELECT 
                  COUNT(*) as total,
                  SUM(CASE WHEN material_type = 'Raw Material' THEN 1 ELSE 0 END) as total_rm,
                  SUM(CASE WHEN material_type = 'Packaging Material' THEN 1 ELSE 0 END) as total_pm,
                  SUM(CASE WHEN material_type = 'Finish Goods' THEN 1 ELSE 0 END) as total_fg,
                  SUM(CASE WHEN status = 'Waiting' THEN 1 ELSE 0 END) as waiting,
                  SUM(CASE WHEN status = 'Proses Bongkar' THEN 1 ELSE 0 END) as proses,
                  SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) as selesai,
                  AVG(TIMESTAMPDIFF(MINUTE, mulai_proses_bongkar, selesai_bongkar)) as avg_durasi,
                  SUM(TIMESTAMPDIFF(MINUTE, mulai_proses_bongkar, selesai_bongkar)) as total_durasi,
                  SUM(jumlah_personil) as total_personil,
                  SUM(total_berat) as total_berat_fg,
                  SUM(qty_barang) as total_qty_rm_pm
                FROM residental_time
                WHERE DATE(kedatangan_registrasi) BETWEEN :start_date AND :end_date";

$stmt_stats = $db->prepare($query_stats);
$stmt_stats->bindParam(':start_date', $start_date);
$stmt_stats->bindParam(':end_date', $end_date);
$stmt_stats->execute();
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

// ============================================
// GET TODAY'S STATISTICS
// ============================================
$query_today = "SELECT COUNT(*) as total_hari_ini
                FROM residental_time
                WHERE DATE(kedatangan_registrasi) = CURDATE()";

$stmt_today = $db->prepare($query_today);
$stmt_today->execute();
$today_stats = $stmt_today->fetch(PDO::FETCH_ASSOC);

// ============================================
// GET SUCCESS MESSAGE
// ============================================
if (isset($_GET['success'])) {
    switch($_GET['success']) {
        case 'added':
            $success = "Registrasi kendaraan berhasil ditambahkan!";
            break;
        case 'updated':
            $success = "Data residental berhasil diupdate!";
            break;
        case 'deleted':
            $success = "Data residental berhasil dihapus!";
            break;
        case 'started':
            $success = "Proses bongkar dimulai!";
            break;
        case 'finished':
            $success = "Proses bongkar selesai!";
            break;
    }
}

// Group data by material type for display
$fg_data = [];
$rm_data = [];
$pm_data = [];

foreach ($residentials as $row) {
    if ($row['material_type'] == 'Finish Goods') {
        $fg_data[] = $row;
    } elseif ($row['material_type'] == 'Raw Material') {
        $rm_data[] = $row;
    } elseif ($row['material_type'] == 'Packaging Material') {
        $pm_data[] = $row;
    }
}
?>

<div class="content">
    <div class="navbar-top">
        <div>
            <h5 class="mb-0"><i class="bi bi-truck me-2" style="color: #667eea;"></i> Residental Time Management</h5>
            <p class="text-muted mb-0 mt-1">Manajemen waktu bongkar kendaraan di gudang</p>
        </div>
        <div>
            <span class="badge bg-primary p-3">
                <i class="bi bi-calendar"></i> <?php echo date('d F Y'); ?>
                <span class="ms-2 bg-white text-primary px-2 py-1 rounded-pill">
                    <i class="bi bi-truck"></i> <?php echo $today_stats['total_hari_ini'] ?? 0; ?> Hari Ini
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
        <h5 class="mb-4"><i class="bi bi-funnel me-2" style="color: #667eea;"></i> Filter Periode & Tipe Material</h5>
        <form method="GET" class="row align-items-end">
            <div class="col-md-3 mb-3">
                <label class="form-label">Tanggal Awal</label>
                <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Tanggal Akhir</label>
                <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Tipe Material</label>
                <select class="form-select" name="material_type">
                    <option value="all" <?php echo $material_type == 'all' ? 'selected' : ''; ?>>Semua Tipe</option>
                    <option value="Raw Material" <?php echo $material_type == 'Raw Material' ? 'selected' : ''; ?>>Raw Material</option>
                    <option value="Packaging Material" <?php echo $material_type == 'Packaging Material' ? 'selected' : ''; ?>>Packaging Material</option>
                    <option value="Finish Goods" <?php echo $material_type == 'Finish Goods' ? 'selected' : ''; ?>>Finish Goods</option>
                </select>
            </div>
            <div class="col-md-3 mb-3">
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
                        <p class="text-muted mb-1">Total Kendaraan</p>
                        <h3 class="mb-0"><?php echo $stats['total'] ?? 0; ?></h3>
                        <small class="text-muted">
                            RM: <?php echo $stats['total_rm'] ?? 0; ?> | 
                            PM: <?php echo $stats['total_pm'] ?? 0; ?> | 
                            FG: <?php echo $stats['total_fg'] ?? 0; ?>
                        </small>
                    </div>
                    <div class="stat-icon" style="background: #4e73df;">
                        <i class="bi bi-truck"></i>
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
                        <p class="text-muted mb-1">Total Durasi</p>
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
                            <span class="badge bg-warning"><?php echo $stats['waiting'] ?? 0; ?></span>
                            <span class="badge bg-primary"><?php echo $stats['proses'] ?? 0; ?></span>
                            <span class="badge bg-success"><?php echo $stats['selesai'] ?? 0; ?></span>
                        </h3>
                        <small class="text-muted">Waiting | Proses | Selesai</small>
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
            <?php echo isset($edit_data) ? 'Edit Residental' : 'Registrasi Kendaraan Baru'; ?>
        </h5>
        
        <form method="POST" action="" id="residentalForm">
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
                    <label class="form-label">Tanggal/Jam Kedatangan <span class="text-danger">*</span></label>
                    <input type="datetime-local" class="form-control" name="kedatangan_registrasi" 
                           value="<?php echo isset($edit_data) ? date('Y-m-d\TH:i', strtotime($edit_data['kedatangan_registrasi'])) : date('Y-m-d\TH:i'); ?>" 
                           required>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Jumlah Personil</label>
                    <input type="number" class="form-control" name="jumlah_personil" 
                           value="<?php echo isset($edit_data) ? $edit_data['jumlah_personil'] : '4'; ?>" 
                           placeholder="Jumlah pekerja" min="0">
                </div>
            </div>
            
            <!-- Waktu Bongkar Fields untuk Edit -->
            <?php if(isset($edit_data)): ?>
            <div class="row mt-4">
                <h6 class="mb-3" style="color: #667eea;"><i class="bi bi-clock"></i> Waktu Bongkar</h6>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Mulai Unloading</label>
                    <input type="datetime-local" class="form-control" name="mulai_proses_bongkar" 
                           id="mulai_bongkar_edit"
                           value="<?php echo $edit_data['mulai_proses_bongkar'] ? date('Y-m-d\TH:i', strtotime($edit_data['mulai_proses_bongkar'])) : ''; ?>"
                           onchange="hitungDurasiEdit()">
                </div>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Selesai Unloading</label>
                    <input type="datetime-local" class="form-control" name="selesai_bongkar" 
                           id="selesai_bongkar_edit"
                           value="<?php echo $edit_data['selesai_bongkar'] ? date('Y-m-d\TH:i', strtotime($edit_data['selesai_bongkar'])) : ''; ?>"
                           onchange="hitungDurasiEdit()">
                </div>
                
                <div class="col-md-2 mb-3">
                    <label class="form-label">Satuan Jam</label>
                    <input type="text" class="form-control" name="satuan_jam" 
                           id="satuan_jam_edit"
                           value="<?php echo $edit_data['satuan_jam']; ?>" 
                           readonly>
                </div>
                
                <div class="col-md-2 mb-3">
                    <label class="form-label">Satuan Menit</label>
                    <input type="number" class="form-control" name="satuan_menit" 
                           id="satuan_menit_edit"
                           value="<?php echo $edit_data['satuan_menit']; ?>" 
                           readonly>
                </div>
                
                <div class="col-md-2 mb-3">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status" id="status_select">
                        <option value="Waiting" <?php echo $edit_data['status'] == 'Waiting' ? 'selected' : ''; ?>>Waiting</option>
                        <option value="Proses Bongkar" <?php echo $edit_data['status'] == 'Proses Bongkar' ? 'selected' : ''; ?>>Proses Bongkar</option>
                        <option value="Selesai" <?php echo $edit_data['status'] == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                    </select>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Waktu Bongkar Fields untuk Add (Hidden by default) -->
            <?php if(!isset($edit_data)): ?>
            <div class="row mt-4" id="waktu_bongkar_fields" style="display: none;">
                <h6 class="mb-3" style="color: #667eea;"><i class="bi bi-clock"></i> Waktu Bongkar (Opsional)</h6>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Mulai Unloading</label>
                    <input type="datetime-local" class="form-control" name="mulai_proses_bongkar" 
                           id="mulai_bongkar_add"
                           onchange="hitungDurasiAdd()">
                </div>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Selesai Unloading</label>
                    <input type="datetime-local" class="form-control" name="selesai_bongkar" 
                           id="selesai_bongkar_add"
                           onchange="hitungDurasiAdd()">
                </div>
                
                <div class="col-md-2 mb-3">
                    <label class="form-label">Satuan Jam</label>
                    <input type="text" class="form-control" name="satuan_jam" 
                           id="satuan_jam_add" readonly>
                </div>
                
                <div class="col-md-2 mb-3">
                    <label class="form-label">Satuan Menit</label>
                    <input type="number" class="form-control" name="satuan_menit" 
                           id="satuan_menit_add" readonly>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Finish Goods Fields -->
            <div id="finish_goods_fields" style="display: <?php echo (isset($edit_data) && $edit_data['material_type'] == 'Finish Goods') ? 'block' : 'none'; ?>;">
                <h6 class="mt-4 mb-3" style="color: #667eea;"><i class="bi bi-box"></i> Detail Finish Goods</h6>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Nomor SO</label>
                        <input type="text" class="form-control" name="nomor_so" 
                               value="<?php echo isset($edit_data) ? $edit_data['nomor_so'] : ''; ?>" 
                               placeholder="1100003385">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Nomor DO</label>
                        <input type="text" class="form-control" name="nomor_do" 
                               value="<?php echo isset($edit_data) ? $edit_data['nomor_do'] : ''; ?>" 
                               placeholder="2100052942">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Jam Berangkat</label>
                        <input type="time" class="form-control" name="jam_berangkat" 
                               value="<?php echo isset($edit_data) && $edit_data['jam_berangkat'] ? date('H:i', strtotime($edit_data['jam_berangkat'])) : ''; ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Tujuan</label>
                        <input type="text" class="form-control" name="tujuan" 
                               value="<?php echo isset($edit_data) ? $edit_data['tujuan'] : ''; ?>" 
                               placeholder="MS KACS">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Kode</label>
                        <input type="text" class="form-control" name="kode" 
                               value="<?php echo isset($edit_data) ? $edit_data['kode'] : ''; ?>" 
                               placeholder="KM-045">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Nama Material</label>
                        <input type="text" class="form-control" name="nama_material" 
                               value="<?php echo isset($edit_data) ? $edit_data['nama_material'] : ''; ?>" 
                               placeholder="KANZLER SINGLES ORIGINAL NEW">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Kode Produksi</label>
                        <input type="text" class="form-control" name="kode_produksi" 
                               value="<?php echo isset($edit_data) ? $edit_data['kode_produksi'] : ''; ?>" 
                               placeholder="28-Jan-26">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">In Car</label>
                        <input type="number" class="form-control" name="in_car" 
                               value="<?php echo isset($edit_data) ? $edit_data['in_car'] : ''; ?>" 
                               placeholder="1470" min="0">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">In Pack</label>
                        <input type="number" class="form-control" name="in_pack" 
                               value="<?php echo isset($edit_data) ? $edit_data['in_pack'] : ''; ?>" 
                               placeholder="176400" min="0">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">No Segel</label>
                        <input type="text" class="form-control" name="no_segel" 
                               value="<?php echo isset($edit_data) ? $edit_data['no_segel'] : ''; ?>" 
                               placeholder="INV-CKP 1148">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">No Shipment</label>
                        <input type="text" class="form-control" name="no_shipment" 
                               value="<?php echo isset($edit_data) ? $edit_data['no_shipment'] : ''; ?>" 
                               placeholder="4100033334">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Status Shipment</label>
                        <select class="form-select" name="status_change_shipment">
                            <option value="">-- Pilih --</option>
                            <option value="DONE" <?php echo (isset($edit_data) && $edit_data['status_change_shipment'] == 'DONE') ? 'selected' : ''; ?>>DONE</option>
                            <option value="PROCESS" <?php echo (isset($edit_data) && $edit_data['status_change_shipment'] == 'PROCESS') ? 'selected' : ''; ?>>PROCESS</option>
                            <option value="PENDING" <?php echo (isset($edit_data) && $edit_data['status_change_shipment'] == 'PENDING') ? 'selected' : ''; ?>>PENDING</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Satuan Gramasi</label>
                        <input type="number" class="form-control" name="satuan_gramasi" 
                               value="<?php echo isset($edit_data) ? $edit_data['satuan_gramasi'] : ''; ?>" 
                               placeholder="7.8" step="0.1">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Total Berat</label>
                        <input type="number" class="form-control" name="total_berat" 
                               value="<?php echo isset($edit_data) ? $edit_data['total_berat'] : ''; ?>" 
                               placeholder="11466" min="0">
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
            </div>
            
            <div class="col-12 mt-4">
                <?php if(isset($edit_data)): ?>
                    <button type="submit" name="update" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Update Data
                    </button>
                    <a href="residental.php" class="btn btn-secondary ms-2">
                        <i class="bi bi-x-circle"></i> Batal
                    </a>
                <?php else: ?>
                    <button type="submit" name="add" class="btn btn-primary">
                        <i class="bi bi-save"></i> Registrasi Kendaraan
                    </button>
                    <button type="reset" class="btn btn-outline-secondary ms-2">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <!-- Export & Summary -->
    <div class="filter-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5 class="mb-0"><i class="bi bi-download me-2" style="color: #667eea;"></i> Export Data</h5>
                <p class="text-muted mb-0">Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
                <p class="text-muted">Tipe: <?php echo $material_type == 'all' ? 'Semua Tipe' : $material_type; ?></p>
            </div>
            <div class="col-md-6">
                <div class="export-buttons">
                    <a href="export_residental.php?type=excel&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=<?php echo $material_type; ?>" 
                       class="export-btn export-excel">
                        <i class="bi bi-file-earmark-excel"></i> Export Excel
                    </a>
                    <a href="export_residental.php?type=pdf&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=<?php echo $material_type; ?>" 
                       class="export-btn export-pdf">
                        <i class="bi bi-file-earmark-pdf"></i> Export PDF
                    </a>
                    <a href="export_residental.php?type=print&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=<?php echo $material_type; ?>" 
                       class="export-btn export-print" target="_blank">
                        <i class="bi bi-printer"></i> Print
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Tabs for Material Type -->
    <div class="tab-container">
        <a href="?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=all" 
           class="tab-btn <?php echo $material_type == 'all' ? 'active' : ''; ?>">
            <i class="bi bi-grid"></i> Semua Data (<?php echo count($residentials); ?>)
        </a>
        <a href="?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=Finish Goods" 
           class="tab-btn <?php echo $material_type == 'Finish Goods' ? 'active' : ''; ?>">
            <i class="bi bi-box"></i> Finish Goods (<?php echo count($fg_data); ?>)
        </a>
        <a href="?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=Raw Material" 
           class="tab-btn <?php echo $material_type == 'Raw Material' ? 'active' : ''; ?>">
            <i class="bi bi-box"></i> Raw Material (<?php echo count($rm_data); ?>)
        </a>
        <a href="?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&material_type=Packaging Material" 
           class="tab-btn <?php echo $material_type == 'Packaging Material' ? 'active' : ''; ?>">
            <i class="bi bi-box-seam"></i> Packaging Material (<?php echo count($pm_data); ?>)
        </a>
    </div>
    
    <!-- Data Tables - Selalu Tampil Sesuai Filter -->
    <?php if ($material_type == 'all' || $material_type == 'Finish Goods'): ?>
    <div class="table-card">
        <h5 class="mb-4"><i class="bi bi-box me-2" style="color: #667eea;"></i> Data Finish Goods</h5>
        <?php if (count($fg_data) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover" id="fgDataTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>No. Mobil</th>
                        <th>Nomor SO</th>
                        <th>Nomor DO</th>
                        <th>Jam Berangkat</th>
                        <th>Tujuan</th>
                        <th>Kode</th>
                        <th>Nama Material</th>
                        <th>Kode Produksi</th>
                        <th>In Car</th>
                        <th>In Pack</th>
                        <th>No Segel</th>
                        <th>No Shipment</th>
                        <th>Status</th>
                        <th>Week</th>
                        <th>Gramasi</th>
                        <th>Total Berat</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Personil</th>
                        <th>Durasi</th>
                        <th>Menit</th>
                        <th>Produktivitas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; ?>
                    <?php foreach($fg_data as $row): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo date('d-M-y', strtotime($row['kedatangan_registrasi'])); ?></td>
                        <td><span class="vehicle-plate"><?php echo $row['no_mobil']; ?></span></td>
                        <td><?php echo $row['nomor_so'] ?? '-'; ?></td>
                        <td><?php echo $row['nomor_do'] ?? '-'; ?></td>
                        <td><?php echo $row['jam_berangkat'] ? date('H:i', strtotime($row['jam_berangkat'])) : '-'; ?></td>
                        <td><?php echo $row['tujuan'] ?? '-'; ?></td>
                        <td><?php echo $row['kode'] ?? '-'; ?></td>
                        <td><?php echo $row['nama_material'] ?? '-'; ?></td>
                        <td><?php echo $row['kode_produksi'] ?? '-'; ?></td>
                        <td class="text-end"><?php echo $row['in_car'] ? number_format($row['in_car']) : '-'; ?></td>
                        <td class="text-end"><?php echo $row['in_pack'] ? number_format($row['in_pack']) : '-'; ?></td>
                        <td><?php echo $row['no_segel'] ?? '-'; ?></td>
                        <td><?php echo $row['no_shipment'] ?? '-'; ?></td>
                        <td><?php echo $row['status_change_shipment'] ?? '-'; ?></td>
                        <td><span class="week-badge">Week <?php echo $row['week_number']; ?></span></td>
                        <td class="text-end"><?php echo $row['satuan_gramasi'] ?? '-'; ?></td>
                        <td class="text-end"><?php echo $row['total_berat'] ? number_format($row['total_berat']) : '-'; ?></td>
                        <td><?php echo $row['mulai_proses_bongkar'] ? date('H:i', strtotime($row['mulai_proses_bongkar'])) : '-'; ?></td>
                        <td><?php echo $row['selesai_bongkar'] ? date('H:i', strtotime($row['selesai_bongkar'])) : '-'; ?></td>
                        <td class="text-center"><?php echo $row['jumlah_personil']; ?></td>
                        <td><?php echo $row['durasi'] ? substr($row['durasi'], 0, 5) : '-'; ?></td>
                        <td class="text-end"><?php echo $row['satuan_menit'] ?? '0'; ?></td>
                        <td class="text-end"><?php echo $row['produktivitas'] ? number_format($row['produktivitas'], 4) : '-'; ?></td>
                        <td>
                            <div class="action-buttons">
                                <?php if($row['status'] == 'Waiting'): ?>
                                    <a href="?start=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary action-btn" title="Mulai Bongkar">
                                        <i class="bi bi-play-fill"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if($row['status'] == 'Proses Bongkar'): ?>
                                    <a href="?finish=<?php echo $row['id']; ?>" class="btn btn-sm btn-success action-btn" title="Selesai Bongkar">
                                        <i class="bi bi-stop-fill"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning action-btn" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="view_residental.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info action-btn" title="View Detail" target="_blank">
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
            <h6 class="mt-3">Belum ada data Finish Goods</h6>
            <p class="text-muted">Silakan registrasi kendaraan Finish Goods menggunakan form di atas</p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <?php if ($material_type == 'all' || $material_type == 'Raw Material'): ?>
    <div class="table-card">
        <h5 class="mb-4"><i class="bi bi-box me-2" style="color: #667eea;"></i> Data Raw Material</h5>
        <?php if (count($rm_data) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover" id="rmDataTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Nama Barang</th>
                        <th>QTY (kg)</th>
                        <th>Plat Mobil</th>
                        <th>Mulai</th>
                        <th>Selesai</th>
                        <th>Jam</th>
                        <th>Menit</th>
                        <th>Personil</th>
                        <th>Residental Time</th>
                        <th>Week</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; ?>
                    <?php foreach($rm_data as $row): ?>
                    <?php 
                        $hari = date('N', strtotime($row['kedatangan_registrasi']));
                        $is_sunday = ($hari == 7 && empty($row['nama_barang']));
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo date('d-M-y', strtotime($row['kedatangan_registrasi'])); ?></td>
                        <td><?php echo $is_sunday ? 'OFF HARI MINGGU' : ($row['nama_barang'] ?? '-'); ?></td>
                        <td class="text-end"><?php echo $is_sunday ? '0 Kg' : ($row['qty_barang'] ? number_format($row['qty_barang']) . ' Kg' : '-'); ?></td>
                        <td><span class="vehicle-plate"><?php echo $row['no_mobil']; ?></span></td>
                        <td><?php echo $row['mulai_proses_bongkar'] ? date('H:i:s', strtotime($row['mulai_proses_bongkar'])) : '-'; ?></td>
                        <td><?php echo $row['selesai_bongkar'] ? date('H:i:s', strtotime($row['selesai_bongkar'])) : '-'; ?></td>
                        <td><?php echo $row['satuan_jam'] ?: '0:00:00'; ?></td>
                        <td class="text-end"><?php echo $row['satuan_menit'] ?? '0'; ?></td>
                        <td class="text-center"><?php echo $row['jumlah_personil']; ?> Org</td>
                        <td class="text-end"><?php echo $row['residental_time'] ? number_format($row['residental_time'], 2) : '0.00'; ?></td>
                        <td><span class="week-badge">Week <?php echo $row['week_number']; ?></span></td>
                        <td><?php echo $row['keterangan'] ?? '-'; ?></td>
                        <td>
                            <div class="action-buttons">
                                <?php if($row['status'] == 'Waiting' && !$is_sunday): ?>
                                    <a href="?start=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary action-btn" title="Mulai Bongkar">
                                        <i class="bi bi-play-fill"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if($row['status'] == 'Proses Bongkar'): ?>
                                    <a href="?finish=<?php echo $row['id']; ?>" class="btn btn-sm btn-success action-btn" title="Selesai Bongkar">
                                        <i class="bi bi-stop-fill"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if(!$is_sunday): ?>
                                <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning action-btn" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <?php endif; ?>
                                <a href="view_residental.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info action-btn" title="View Detail" target="_blank">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php if(isAdmin() && !$is_sunday): ?>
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
            <h6 class="mt-3">Belum ada data Raw Material</h6>
            <p class="text-muted">Silakan registrasi kendaraan Raw Material menggunakan form di atas</p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <?php if ($material_type == 'all' || $material_type == 'Packaging Material'): ?>
    <div class="table-card">
        <h5 class="mb-4"><i class="bi bi-box-seam me-2" style="color: #667eea;"></i> Data Packaging Material</h5>
        <?php if (count($pm_data) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover" id="pmDataTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Mobil Ke -</th>
                        <th>QTY</th>
                        <th>Plat Mobil</th>
                        <th>Mulai</th>
                        <th>Selesai</th>
                        <th>Jam</th>
                        <th>Menit</th>
                        <th>Personil</th>
                        <th>Residental Time</th>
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
                        <td><?php echo date('d-M-y', strtotime($row['kedatangan_registrasi'])); ?></td>
                        <td class="text-center"><?php echo $row['mobil_ke'] ?? '1'; ?></td>
                        <td class="text-end"><?php echo $row['qty_barang'] ? number_format($row['qty_barang']) : '-'; ?></td>
                        <td><span class="vehicle-plate"><?php echo $row['no_mobil']; ?></span></td>
                        <td><?php echo $row['mulai_proses_bongkar'] ? date('H:i:s', strtotime($row['mulai_proses_bongkar'])) : '-'; ?></td>
                        <td><?php echo $row['selesai_bongkar'] ? date('H:i:s', strtotime($row['selesai_bongkar'])) : '-'; ?></td>
                        <td><?php echo $row['satuan_jam'] ?: '0:00:00'; ?></td>
                        <td class="text-end"><?php echo $row['satuan_menit'] ?? '0'; ?></td>
                        <td class="text-center"><?php echo $row['jumlah_personil']; ?> Org</td>
                        <td class="text-end"><?php echo $row['residental_time_pm'] ? number_format($row['residental_time_pm'], 2) : '0.00'; ?></td>
                        <td><span class="week-badge">Week <?php echo $row['week_number']; ?></span></td>
                        <td><?php echo $row['keterangan'] ?? '-'; ?></td>
                        <td>
                            <div class="action-buttons">
                                <?php if($row['status'] == 'Waiting'): ?>
                                    <a href="?start=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary action-btn" title="Mulai Bongkar">
                                        <i class="bi bi-play-fill"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if($row['status'] == 'Proses Bongkar'): ?>
                                    <a href="?finish=<?php echo $row['id']; ?>" class="btn btn-sm btn-success action-btn" title="Selesai Bongkar">
                                        <i class="bi bi-stop-fill"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning action-btn" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="view_residental.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info action-btn" title="View Detail" target="_blank">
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
            <h6 class="mt-3">Belum ada data Packaging Material</h6>
            <p class="text-muted">Silakan registrasi kendaraan Packaging Material menggunakan form di atas</p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<style>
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
    color: #667eea;
}

.tab-btn.active:hover {
    color: white;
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

.vehicle-plate {
    background: #f8f9fc;
    border: 2px solid #667eea;
    border-radius: 10px;
    padding: 4px 10px;
    font-weight: 700;
    font-size: 13px;
    display: inline-block;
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

.summary-card {
    background: white;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 20px;
    border: 1px solid #e0e0e0;
}

.stat-card {
    background: white;
    border-radius: 15px;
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

.filter-card, .form-card, .table-card {
    background: white;
    border-radius: 20px;
    padding: 25px;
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

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102,126,234,0.4);
}

.btn-success {
    background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);
    color: white;
}

.btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(28,200,138,0.4);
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
</style>

<script>
function hitungDurasiEdit() {
    const mulai = document.getElementById('mulai_bongkar_edit');
    const selesai = document.getElementById('selesai_bongkar_edit');
    const satuanJam = document.getElementById('satuan_jam_edit');
    const satuanMenit = document.getElementById('satuan_menit_edit');
    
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
            
            satuanJam.value = formatJam;
            satuanMenit.value = diffMenit;
            
            const statusSelect = document.getElementById('status_select');
            if (statusSelect && statusSelect.value !== 'Selesai') {
                statusSelect.value = 'Proses Bongkar';
            }
        } else {
            alert('Waktu selesai harus lebih besar dari waktu mulai!');
            selesai.value = '';
        }
    }
}

function hitungDurasiAdd() {
    const mulai = document.getElementById('mulai_bongkar_add');
    const selesai = document.getElementById('selesai_bongkar_add');
    const satuanJam = document.getElementById('satuan_jam_add');
    const satuanMenit = document.getElementById('satuan_menit_add');
    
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
            
            satuanJam.value = formatJam;
            satuanMenit.value = diffMenit;
        } else {
            alert('Waktu selesai harus lebih besar dari waktu mulai!');
            selesai.value = '';
        }
    }
}

function toggleMaterialFields() {
    const type = document.getElementById('material_type').value;
    const waktuFields = document.getElementById('waktu_bongkar_fields');
    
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
    
    <?php if(!isset($edit_data)): ?>
    if (waktuFields) {
        if (type) {
            waktuFields.style.display = 'flex';
            waktuFields.style.flexWrap = 'wrap';
        } else {
            waktuFields.style.display = 'none';
        }
    }
    <?php endif; ?>
}

function confirmDelete(id) {
    Swal.fire({
        title: 'Apakah Anda yakin?',
        text: "Data residental akan dihapus permanent!",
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
    if (document.getElementById('mulai_bongkar_edit')) {
        hitungDurasiEdit();
    }
    
    const materialType = document.getElementById('material_type');
    if (materialType) {
        toggleMaterialFields();
        materialType.addEventListener('change', toggleMaterialFields);
    }
});
</script>

<?php
$scripts = '
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize DataTables
    if ($.fn.DataTable.isDataTable("#fgDataTable")) {
        $("#fgDataTable").DataTable().destroy();
    }
    $("#fgDataTable").DataTable({
        pageLength: 25,
        order: [[1, "desc"]],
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
    
    $("#rmDataTable").DataTable({
        pageLength: 25,
        order: [[1, "desc"]],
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
    
    $("#pmDataTable").DataTable({
        pageLength: 25,
        order: [[1, "desc"]],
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

// Auto refresh setiap 60 detik untuk update status
setTimeout(function() {
    location.reload();
}, 60000);
</script>
';

include 'layouts/footer.php';
?>