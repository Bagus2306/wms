<?php
// ============================================
// INVENTORY/RM_INBOUND.PHP - Raw Material Inbound
// ============================================
ob_start();

require_once dirname(__DIR__) . '/config/config.php';

if (!isChecker()) {
    $redirect = (function_exists('base_url')) ? base_url('index.php') : '../index.php';
    header("Location: $redirect");
    exit();
}

$pageTitle = 'Raw Material Inbound - WMS System';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// ============================================
// FILTER PERIODE
// ============================================
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// ============================================
// HANDLE DELETE
// ============================================
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];
        // Cek apakah sudah ada outbound
        $stmt = $db->prepare("SELECT COUNT(*) FROM rm_outbound WHERE inbound_id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            $error = "Tidak dapat menghapus karena sudah memiliki transaksi keluar!";
        } else {
            $stmt = $db->prepare("DELETE FROM rm_inbound WHERE id = :id");
            $stmt->bindParam(':id', $id);
            if ($stmt->execute()) {
                logActivity($_SESSION['user_id'], 'Delete RM Inbound', 'rm_inbound', $id);
                $success = "Data berhasil dihapus!";
            }
        }
        header("Location: rm_inbound.php?success=deleted");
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
    $stmt = $db->prepare("SELECT * FROM rm_inbound WHERE id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ============================================
// HANDLE UPDATE
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    try {
        $id = $_POST['id'];
        $exp_date = $_POST['exp_date'];
        $quantity = $_POST['quantity_diterima'];
        $allergen = $_POST['allergen'];
        $inisial_checker = $_POST['inisial_checker'];
        $kode_produksi = $_POST['kode_produksi'];
        if (empty($kode_produksi)) $kode_produksi = date('dmy');

        $stmt = $db->prepare("UPDATE rm_inbound SET exp_date=:exp_date, quantity_diterima=:quantity, allergen=:allergen, inisial_checker=:inisial_checker, kode_produksi=:kode_produksi WHERE id=:id");
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':exp_date', $exp_date);
        $stmt->bindParam(':quantity', $quantity);
        $stmt->bindParam(':allergen', $allergen);
        $stmt->bindParam(':inisial_checker', $inisial_checker);
        $stmt->bindParam(':kode_produksi', $kode_produksi);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Update RM Inbound', 'rm_inbound', $id);
            $success = "Data berhasil diupdate! Kode Produksi: " . $kode_produksi;
            header("Location: rm_inbound.php?success=updated");
            exit();
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE INSERT
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit'])) {
    try {
        $db->beginTransaction();
        $sku = $_POST['sku'];
        $supplier_id = $_POST['supplier_id'];
        $exp_date = $_POST['exp_date'];
        $tanggal_terima = $_POST['tanggal_terima'];
        $quantity = $_POST['quantity_diterima'];
        $allergen = $_POST['allergen'];
        $inisial_checker = $_POST['inisial_checker'];
        $kode_produksi = $_POST['kode_produksi'];
        if (empty($kode_produksi)) $kode_produksi = date('dmy');

        // Ambil nama barang
        $stmt = $db->prepare("SELECT nama_barang FROM rm_items WHERE sku = :sku");
        $stmt->bindParam(':sku', $sku);
        $stmt->execute();
        $nama_barang = $stmt->fetchColumn();

        // Ambil nama supplier
        $stmt = $db->prepare("SELECT nama_supplier FROM suppliers WHERE supplier_id = :supplier_id");
        $stmt->bindParam(':supplier_id', $supplier_id);
        $stmt->execute();
        $supplier_name = $stmt->fetchColumn();

        $inbound_number = generateInboundNumber('rm');
        $no_pallet = 'PAL-' . date('Ym') . rand(1000, 9999);
        $qr_text = $inbound_number . '|' . $no_pallet . '|' . $sku . '|' . $nama_barang . '|' . $kode_produksi;
        $qr_code = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($qr_text);

        $query = "INSERT INTO rm_inbound (inbound_number, sku, nama_barang, supplier_id, supplier_name, exp_date, tanggal_terima, quantity_diterima, no_pallet, allergen, inisial_checker, kode_produksi, qr_code, created_by) VALUES (:inbound_number, :sku, :nama_barang, :supplier_id, :supplier_name, :exp_date, :tanggal_terima, :quantity, :no_pallet, :allergen, :inisial_checker, :kode_produksi, :qr_code, :created_by)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':inbound_number', $inbound_number);
        $stmt->bindParam(':sku', $sku);
        $stmt->bindParam(':nama_barang', $nama_barang);
        $stmt->bindParam(':supplier_id', $supplier_id);
        $stmt->bindParam(':supplier_name', $supplier_name);
        $stmt->bindParam(':exp_date', $exp_date);
        $stmt->bindParam(':tanggal_terima', $tanggal_terima);
        $stmt->bindParam(':quantity', $quantity);
        $stmt->bindParam(':no_pallet', $no_pallet);
        $stmt->bindParam(':allergen', $allergen);
        $stmt->bindParam(':inisial_checker', $inisial_checker);
        $stmt->bindParam(':kode_produksi', $kode_produksi);
        $stmt->bindParam(':qr_code', $qr_code);
        $stmt->bindParam(':created_by', $_SESSION['user_id']);
        if ($stmt->execute()) {
            $inbound_id = $db->lastInsertId();
            logActivity($_SESSION['user_id'], 'Create RM Inbound', 'rm_inbound', $inbound_id);
            $db->commit();
            $success = "Barang masuk berhasil ditambahkan! Kode Produksi: " . $kode_produksi;
            header("Location: rm_inbound.php?success=added");
            exit();
        }
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE EXPORT EXCEL
// ============================================
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    $query = "SELECT i.*, COALESCE(SUM(o.quantity_keluar),0) as total_keluar, (i.quantity_diterima - COALESCE(SUM(o.quantity_keluar),0)) as stock_tersedia FROM rm_inbound i LEFT JOIN rm_outbound o ON i.id = o.inbound_id WHERE DATE(i.tanggal_terima) BETWEEN :start AND :end GROUP BY i.id ORDER BY i.tanggal_terima DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':start', $start_date);
    $stmt->bindParam(':end', $end_date);
    $stmt->execute();
    $export_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $filename = "inbound_rm_" . date('Ymd_His') . ".xls";
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    echo '<html><head><meta charset="UTF-8"><style>th{background:#667eea;color:white;padding:10px;}td{padding:8px;border:1px solid #ddd;}</style></head><body>';
    echo '<h2>LAPORAN BARANG MASUK - RAW MATERIAL</h2>';
    echo '<p>Periode: ' . date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)) . '</p>';
    echo '<p>Tanggal Export: ' . date('d/m/Y H:i:s') . '</p>';
    echo '<table border="1"><thead><tr><th>No</th><th>Tanggal Terima</th><th>No Pallet</th><th>SKU</th><th>Nama Barang</th><th>Supplier</th><th>Quantity (kg)</th><th>Stock Tersedia (kg)</th><th>Exp Date</th><th>Checker</th><th>Allergen</th><th>Kode Produksi</th><th>Status</th></tr></thead><tbody>';
    $no = 1; $total_qty = 0; $total_stock = 0;
    foreach ($export_data as $row) {
        $total_qty += $row['quantity_diterima'];
        $total_stock += $row['stock_tersedia'];
        echo '<tr>';
        echo '<td>' . $no++ . '</td>';
        echo '<td>' . date('d/m/Y', strtotime($row['tanggal_terima'])) . '</td>';
        echo '<td>' . $row['no_pallet'] . '</td>';
        echo '<td>' . $row['sku'] . '</td>';
        echo '<td>' . $row['nama_barang'] . '</td>';
        echo '<td>' . $row['supplier_name'] . '</td>';
        echo '<td style="text-align:right;">' . number_format($row['quantity_diterima'],2,',','.') . '</td>';
        echo '<td style="text-align:right;">' . number_format($row['stock_tersedia'],2,',','.') . '</td>';
        echo '<td>' . date('d/m/Y', strtotime($row['exp_date'])) . '</td>';
        echo '<td>' . $row['inisial_checker'] . '</td>';
        echo '<td>' . $row['allergen'] . '</td>';
        echo '<td>' . ($row['kode_produksi'] ?: '-') . '</td>';
        echo '<td>' . $row['status'] . '</td>';
        echo '</tr>';
    }
    echo '<tr style="font-weight:bold;background:#f8f9fc;"><td colspan="6" style="text-align:right;">TOTAL</td><td>' . number_format($total_qty,2,',','.') . '</td><td>' . number_format($total_stock,2,',','.') . '</td><td colspan="5"></td></tr>';
    echo '</tbody></table></body></html>';
    exit();
}

// ============================================
// HANDLE EXPORT PDF & PRINT
// ============================================
if (isset($_GET['export']) && $_GET['export'] == 'pdf') {
    header("Location: ../print_inbound.php?type=pdf&start_date=$start_date&end_date=$end_date&auto_print=1");
    exit();
}
if (isset($_GET['export']) && $_GET['export'] == 'print') {
    header("Location: ../print_inbound.php?start_date=$start_date&end_date=$end_date");
    exit();
}

// ============================================
// GET DROPDOWN DATA
// ============================================
$items = $db->query("SELECT sku, nama_barang FROM rm_items WHERE is_active = 1 ORDER BY sku")->fetchAll(PDO::FETCH_ASSOC);
$suppliers = $db->query("SELECT supplier_id, nama_supplier FROM suppliers WHERE is_active = 1 ORDER BY nama_supplier")->fetchAll(PDO::FETCH_ASSOC);
$checkers = $db->query("SELECT inisial_checker, nama_checker FROM checkers WHERE is_active = 1 ORDER BY nama_checker")->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// GET INBOUND LIST
// ============================================
$query = "SELECT i.*, COALESCE(SUM(o.quantity_keluar),0) as total_keluar, (i.quantity_diterima - COALESCE(SUM(o.quantity_keluar),0)) as stock_tersedia FROM rm_inbound i LEFT JOIN rm_outbound o ON i.id = o.inbound_id WHERE DATE(i.tanggal_terima) BETWEEN :start AND :end GROUP BY i.id ORDER BY i.tanggal_terima DESC, i.created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':start', $start_date);
$stmt->bindParam(':end', $end_date);
$stmt->execute();
$inbounds = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// TOTALS
// ============================================
$total_quantity = $db->prepare("SELECT COALESCE(SUM(quantity_diterima),0) FROM rm_inbound WHERE DATE(tanggal_terima) BETWEEN :start AND :end");
$total_quantity->bindParam(':start', $start_date);
$total_quantity->bindParam(':end', $end_date);
$total_quantity->execute();
$total_quantity = $total_quantity->fetchColumn();

$total_stock = $db->prepare("SELECT COALESCE(SUM(i.quantity_diterima - COALESCE(o.total_keluar,0)),0) FROM rm_inbound i LEFT JOIN (SELECT inbound_id, SUM(quantity_keluar) as total_keluar FROM rm_outbound GROUP BY inbound_id) o ON i.id = o.inbound_id WHERE DATE(i.tanggal_terima) BETWEEN :start AND :end");
$total_stock->bindParam(':start', $start_date);
$total_stock->bindParam(':end', $end_date);
$total_stock->execute();
$total_stock = $total_stock->fetchColumn();

$total_transaksi = count($inbounds);

// ============================================
// SUCCESS MESSAGES
// ============================================
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'added': $success = "Barang masuk berhasil ditambahkan!"; break;
        case 'updated': $success = "Data berhasil diupdate!"; break;
        case 'deleted': $success = "Data berhasil dihapus!"; break;
    }
}

// ============================================
// SETELAH SEMUA PROSES, BARU INCLUDE HEADER & SIDEBAR
// ============================================
include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar.php';
?>

<div class="content">
    <div class="navbar-top">
        <div>
            <h5 class="mb-0"><i class="bi bi-arrow-down-circle me-2" style="color: #667eea;"></i> Raw Material - Barang Masuk</h5>
            <p class="text-muted mb-0 mt-1">Manajemen penerimaan barang raw material (dalam kg)</p>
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

    <!-- Filter Periode -->
    <div class="filter-card">
        <h5 class="mb-4"><i class="bi bi-funnel me-2" style="color: #667eea;"></i> Filter Periode Barang Masuk</h5>
        <form method="GET" class="row align-items-end">
            <div class="col-md-4 mb-3">
                <label class="form-label">Tanggal Awal</label>
                <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Tanggal Akhir</label>
                <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
            </div>
            <div class="col-md-4 mb-3">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Tampilkan</button>
            </div>
        </form>
    </div>

    <!-- Form Input/Edit -->
    <div class="form-card">
        <h5 class="mb-4">
            <i class="bi bi-<?php echo $edit_data ? 'pencil-square' : 'plus-circle'; ?> me-2" style="color: #667eea;"></i>
            <?php echo $edit_data ? 'Edit Barang Masuk' : 'Tambah Barang Masuk'; ?>
        </h5>

        <form method="POST" action="" id="itemForm">
            <?php if($edit_data): ?>
                <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
            <?php endif; ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">SKU Barang</label>
                    <?php if($edit_data): ?>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($edit_data['sku'] . ' - ' . $edit_data['nama_barang']); ?>" readonly>
                        <input type="hidden" name="sku" value="<?php echo $edit_data['sku']; ?>">
                        <input type="hidden" name="supplier_id" value="<?php echo $edit_data['supplier_id']; ?>">
                    <?php else: ?>
                        <select class="form-select" name="sku" required>
                            <option value="">-- Pilih SKU --</option>
                            <?php foreach($items as $item): ?>
                            <option value="<?php echo $item['sku']; ?>"><?php echo $item['sku']; ?> - <?php echo $item['nama_barang']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Supplier</label>
                    <?php if($edit_data): ?>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($edit_data['supplier_name']); ?>" readonly>
                    <?php else: ?>
                        <select class="form-select" name="supplier_id" required>
                            <option value="">-- Pilih Supplier --</option>
                            <?php foreach($suppliers as $supplier): ?>
                            <option value="<?php echo $supplier['supplier_id']; ?>"><?php echo $supplier['nama_supplier']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <div class="col-md-3 mb-3">
                    <label class="form-label">Expired Date</label>
                    <input type="date" class="form-control" name="exp_date" value="<?php echo $edit_data ? $edit_data['exp_date'] : ''; ?>" required>
                </div>

                <div class="col-md-3 mb-3">
                    <label class="form-label">Tanggal Terima</label>
                    <?php if($edit_data): ?>
                        <input type="date" class="form-control" name="tanggal_terima" value="<?php echo $edit_data['tanggal_terima']; ?>" readonly>
                    <?php else: ?>
                        <input type="date" class="form-control" name="tanggal_terima" value="<?php echo date('Y-m-d'); ?>" required>
                    <?php endif; ?>
                </div>

                <div class="col-md-3 mb-3">
                    <label class="form-label">Quantity (kg)</label>
                    <input type="number" class="form-control" name="quantity_diterima" value="<?php echo $edit_data ? $edit_data['quantity_diterima'] : ''; ?>" step="0.01" min="0" required>
                </div>

                <div class="col-md-3 mb-3">
                    <label class="form-label">Allergen</label>
                    <select class="form-select" name="allergen">
                        <option value="Non Allergen" <?php echo ($edit_data && $edit_data['allergen'] == 'Non Allergen') ? 'selected' : ''; ?>>Non Allergen</option>
                        <option value="Allergen" <?php echo ($edit_data && $edit_data['allergen'] == 'Allergen') ? 'selected' : ''; ?>>Allergen</option>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Inisial Checker</label>
                    <?php if($edit_data): ?>
                        <select class="form-select" name="inisial_checker" required>
                            <option value="">-- Pilih Checker --</option>
                            <?php foreach($checkers as $checker): ?>
                            <option value="<?php echo $checker['inisial_checker']; ?>" <?php echo ($edit_data['inisial_checker'] == $checker['inisial_checker']) ? 'selected' : ''; ?>><?php echo $checker['inisial_checker']; ?> - <?php echo $checker['nama_checker']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <select class="form-select" name="inisial_checker" required>
                            <option value="">-- Pilih Checker --</option>
                            <?php foreach($checkers as $checker): ?>
                            <option value="<?php echo $checker['inisial_checker']; ?>"><?php echo $checker['inisial_checker']; ?> - <?php echo $checker['nama_checker']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Kode Produksi</label>
                    <?php if($edit_data): ?>
                        <input type="text" class="form-control" name="kode_produksi" value="<?php echo htmlspecialchars($edit_data['kode_produksi']); ?>" placeholder="Contoh: ddmmyy">
                        <small class="text-muted">Format: ddmmyy</small>
                    <?php else: ?>
                        <input type="text" class="form-control" name="kode_produksi" value="<?php echo date('dmy'); ?>" placeholder="Kosongkan untuk generate otomatis">
                        <small class="text-muted">Format: ddmmyy (contoh: <?php echo date('dmy'); ?>)</small>
                    <?php endif; ?>
                </div>

                <?php if($edit_data): ?>
                <div class="col-md-4 mb-3">
                    <label class="form-label">No Pallet</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($edit_data['no_pallet']); ?>" readonly>
                </div>
                <?php endif; ?>

                <div class="col-12 mt-3">
                    <?php if($edit_data): ?>
                        <button type="submit" name="update" class="btn btn-success"><i class="bi bi-check-circle"></i> Update Data</button>
                        <a href="rm_inbound.php" class="btn btn-secondary ms-2"><i class="bi bi-x-circle"></i> Batal</a>
                    <?php else: ?>
                        <button type="submit" name="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan & Generate QR</button>
                        <button type="reset" class="btn btn-outline-secondary ms-2" id="resetBtn"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- Export & Summary -->
    <div class="filter-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5 class="mb-0"><i class="bi bi-download me-2" style="color: #667eea;"></i> Export Data</h5>
                <p class="text-muted mb-0">Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
            </div>
            <div class="col-md-6">
                <div class="export-buttons">
                    <a href="?export=excel&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="export-btn export-excel"><i class="bi bi-file-earmark-excel"></i> Excel</a>
                    <a href="?export=pdf&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="export-btn export-pdf"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                    <a href="?export=print&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="export-btn export-print" target="_blank"><i class="bi bi-printer"></i> Print</a>
                </div>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-md-4">
                <span class="badge-total"><i class="bi bi-calculator"></i> Total Transaksi: <?php echo number_format($total_transaksi); ?></span>
            </div>
            <div class="col-md-4">
                <span class="badge-total"><i class="bi bi-box"></i> Total Quantity: <?php echo number_format($total_quantity,2,',','.'); ?> kg</span>
            </div>
            <div class="col-md-4">
                <span class="badge-total"><i class="bi bi-boxes"></i> Total Stock: <?php echo number_format($total_stock,2,',','.'); ?> kg</span>
            </div>
        </div>
    </div>

    <!-- Table List -->
    <div class="table-card">
        <h5 class="mb-4"><i class="bi bi-clock-history me-2" style="color: #667eea;"></i> Riwayat Barang Masuk</h5>

        <div class="table-responsive">
            <table class="table table-hover" id="inboundTable">
                <thead>
                    <tr>
                        <th>No Pallet</th>
                        <th>SKU</th>
                        <th>Nama Barang</th>
                        <th>Supplier</th>
                        <th>Qty (kg)</th>
                        <th>Stock (kg)</th>
                        <th>Exp Date</th>
                        <th>Checker</th>
                        <th>QR Code</th>
                        <th width="150">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($inbounds) > 0): ?>
                        <?php foreach($inbounds as $inbound): ?>
                        <?php
                            $stock_class = '';
                            $stock_text = '';
                            if ($inbound['stock_tersedia'] <= 0) {
                                $stock_class = 'stock-out';
                                $stock_text = 'Habis';
                            } elseif ($inbound['stock_tersedia'] < 100) {
                                $stock_class = 'stock-low';
                                $stock_text = 'Menipis';
                            } else {
                                $stock_class = 'stock-ok';
                                $stock_text = 'Tersedia';
                            }
                        ?>
                        <tr>
                            <td><span class="fw-bold"><?php echo htmlspecialchars($inbound['no_pallet']); ?></span></td>
                            <td><?php echo htmlspecialchars($inbound['sku']); ?></td>
                            <td><?php echo htmlspecialchars($inbound['nama_barang']); ?></td>
                            <td><?php echo htmlspecialchars($inbound['supplier_name']); ?></td>
                            <td class="text-end"><?php echo number_format($inbound['quantity_diterima'],2,',','.'); ?></td>
                            <td>
                                <span class="stock-badge <?php echo $stock_class; ?>">
                                    <?php echo number_format($inbound['stock_tersedia'],2,',','.'); ?> (<?php echo $stock_text; ?>)
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($inbound['exp_date'])); ?></td>
                            <td><?php echo $inbound['inisial_checker']; ?></td>
                            <td>
                                <?php if($inbound['qr_code']): ?>
                                    <img src="<?php echo htmlspecialchars($inbound['qr_code']); ?>" class="qr-img" alt="QR Code" onclick="window.open(this.src, '_blank', 'width=400,height=400')" title="Klik untuk perbesar">
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <!-- View Detail -->
                                    <a href="../view_inbound.php?type=rm&id=<?php echo $inbound['id']; ?>" class="btn btn-sm btn-info action-btn" title="View Detail" target="_blank"><i class="bi bi-eye"></i></a>
                                    <!-- Print QR Code -->
                                    <a href="../print_qr.php?type=rm&id=<?php echo $inbound['id']; ?>" class="btn btn-sm btn-warning action-btn" title="Print QR Code" target="_blank"><i class="bi bi-printer"></i></a>
                                    <?php if($inbound['total_keluar'] == 0): ?>
                                        <!-- Edit -->
                                        <a href="?edit=<?php echo $inbound['id']; ?>" class="btn btn-sm btn-success action-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <!-- Delete -->
                                        <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $inbound['id']; ?>)" class="btn btn-sm btn-danger action-btn" title="Hapus"><i class="bi bi-trash"></i></a>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-secondary action-btn" disabled title="Tidak dapat diubah (sudah ada transaksi keluar)"><i class="bi bi-pencil"></i></button>
                                        <button class="btn btn-sm btn-secondary action-btn" disabled title="Tidak dapat dihapus (sudah ada transaksi keluar)"><i class="bi bi-trash"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <i class="bi bi-inbox" style="font-size:48px; color:#ccc;"></i>
                                <h6 class="mt-3">Belum ada data barang masuk</h6>
                                <p class="text-muted">Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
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
.qr-img {
    width: 50px;
    height: 50px;
    object-fit: contain;
    cursor: pointer;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    padding: 3px;
    background: white;
    transition: all 0.3s;
}
.qr-img:hover {
    transform: scale(2);
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    position: relative;
    z-index: 1000;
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
    margin-right: 10px;
}
.stock-badge {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    display: inline-block;
}
.stock-low {
    background: #fff3cd;
    color: #856404;
}
.stock-out {
    background: #f8d7da;
    color: #721c24;
}
.stock-ok {
    background: #d4edda;
    color: #155724;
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
function confirmDelete(id) {
    Swal.fire({
        title: 'Apakah Anda yakin?',
        text: "Data yang dihapus tidak dapat dikembalikan!",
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
    $('#inboundTable').DataTable({
        pageLength: 25,
        order: [[0, 'desc']],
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