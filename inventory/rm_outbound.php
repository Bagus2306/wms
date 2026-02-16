<?php
// ============================================
// INVENTORY/RM_OUTBOUND.PHP - Raw Material Outbound
// ============================================
require_once dirname(__DIR__) . '/config/config.php';

if (!isChecker()) {
    $redirect = (function_exists('base_url')) ? base_url('index.php') : '../index.php';
    header("Location: $redirect");
    exit();
}

$pageTitle = 'Raw Material Outbound - WMS System';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar.php';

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
// HANDLE EXPORT EXCEL
// ============================================
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    $query = "SELECT o.*, i.supplier_name, i.no_pallet as pallet_number
              FROM rm_outbound o
              LEFT JOIN rm_inbound i ON o.inbound_id = i.id
              WHERE DATE(o.tanggal_keluar) BETWEEN :start_date AND :end_date
              ORDER BY o.tanggal_keluar DESC, o.jam_keluar DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->execute();
    $export_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $filename = "outbound_rm_" . date('Ymd_His') . ".xls";
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    
    echo '<html><head><meta charset="UTF-8"></head><body>';
    echo '<table border="1">';
    echo '<tr><th>No</th><th>Tanggal Keluar</th><th>Jam Keluar</th><th>No Outbound</th><th>No Pallet</th><th>SKU</th><th>Nama Barang</th><th>Quantity</th><th>Checker</th><th>Keterangan</th><th>Supplier</th></tr>';
    
    $no = 1;
    $total_qty = 0;
    foreach ($export_data as $row) {
        $total_qty += $row['quantity_keluar'];
        echo '<tr>';
        echo '<td>' . $no++ . '</td>';
        echo '<td>' . date('d/m/Y', strtotime($row['tanggal_keluar'])) . '</td>';
        echo '<td>' . $row['jam_keluar'] . '</td>';
        echo '<td>' . $row['outbound_number'] . '</td>';
        echo '<td>' . $row['pallet_number'] . '</td>';
        echo '<td>' . $row['sku'] . '</td>';
        echo '<td>' . $row['nama_barang'] . '</td>';
        echo '<td>' . number_format($row['quantity_keluar'], 0, ',', '.') . '</td>';
        echo '<td>' . $row['inisial_checker'] . '</td>';
        echo '<td>' . ($row['keterangan'] ?: '-') . '</td>';
        echo '<td>' . ($row['supplier_name'] ?: '-') . '</td>';
        echo '</tr>';
    }
    echo '<tr><td colspan="7" style="text-align:right;"><strong>TOTAL</strong></td><td><strong>' . number_format($total_qty, 0, ',', '.') . '</strong></td><td colspan="3"></td></tr>';
    echo '</table></body></html>';
    exit();
}

// ============================================
// HANDLE EXPORT PDF & PRINT
// ============================================
if (isset($_GET['export']) && $_GET['export'] == 'pdf') {
    header("Location: ../print_outbound.php?type=pdf&start_date=$start_date&end_date=$end_date&auto_print=1");
    exit();
}
if (isset($_GET['export']) && $_GET['export'] == 'print') {
    header("Location: ../print_outbound.php?start_date=$start_date&end_date=$end_date");
    exit();
}

// ============================================
// HANDLE SCAN QR CODE
// ============================================
$scan_data = null;
if (isset($_GET['scan'])) {
    $qr_data = urldecode($_GET['scan']);
    $parts = explode('|', $qr_data);
    if (count($parts) >= 1) {
        $inbound_number = $parts[0];
        
        $query = "SELECT i.*, 
                         COALESCE(SUM(o.quantity_keluar), 0) as total_keluar,
                         (i.quantity_diterima - COALESCE(SUM(o.quantity_keluar), 0)) as stock_tersedia
                  FROM rm_inbound i
                  LEFT JOIN rm_outbound o ON i.id = o.inbound_id
                  WHERE i.inbound_number = :inbound_number
                  GROUP BY i.id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':inbound_number', $inbound_number);
        $stmt->execute();
        $scan_data = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// ============================================
// HANDLE SUBMIT OUTBOUND
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit'])) {
    try {
        $db->beginTransaction();
        
        $inbound_id = $_POST['inbound_id'];
        $quantity_keluar = $_POST['quantity_keluar'];
        $jam_keluar = $_POST['jam_keluar'];
        $tanggal_keluar = $_POST['tanggal_keluar'];
        $inisial_checker = $_POST['inisial_checker'];
        $keterangan = $_POST['keterangan'];
        
        $query = "SELECT i.*, 
                         COALESCE(SUM(o.quantity_keluar), 0) as total_keluar,
                         (i.quantity_diterima - COALESCE(SUM(o.quantity_keluar), 0)) as stock_tersedia
                  FROM rm_inbound i
                  LEFT JOIN rm_outbound o ON i.id = o.inbound_id
                  WHERE i.id = :id
                  GROUP BY i.id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $inbound_id);
        $stmt->execute();
        $inbound = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$inbound) {
            throw new Exception("Data inbound tidak ditemukan");
        }
        
        if ($quantity_keluar > $inbound['stock_tersedia']) {
            throw new Exception("Stock tidak mencukupi. Tersedia: " . $inbound['stock_tersedia']);
        }
        
        $outbound_number = generateOutboundNumber('rm');
        
        $query = "INSERT INTO rm_outbound (outbound_number, inbound_id, sku, nama_barang, 
                  quantity_keluar, jam_keluar, tanggal_keluar, no_pallet, inisial_checker, 
                  qr_code_scanned, keterangan, created_by) 
                  VALUES (:outbound_number, :inbound_id, :sku, :nama_barang, 
                  :quantity_keluar, :jam_keluar, :tanggal_keluar, :no_pallet, 
                  :inisial_checker, :qr_code_scanned, :keterangan, :created_by)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':outbound_number', $outbound_number);
        $stmt->bindParam(':inbound_id', $inbound_id);
        $stmt->bindParam(':sku', $inbound['sku']);
        $stmt->bindParam(':nama_barang', $inbound['nama_barang']);
        $stmt->bindParam(':quantity_keluar', $quantity_keluar);
        $stmt->bindParam(':jam_keluar', $jam_keluar);
        $stmt->bindParam(':tanggal_keluar', $tanggal_keluar);
        $stmt->bindParam(':no_pallet', $inbound['no_pallet']);
        $stmt->bindParam(':inisial_checker', $inisial_checker);
        $stmt->bindParam(':qr_code_scanned', $inbound['qr_code']);
        $stmt->bindParam(':keterangan', $keterangan);
        $stmt->bindParam(':created_by', $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $outbound_id = $db->lastInsertId();
            
            $stock_akhir = $inbound['stock_tersedia'] - $quantity_keluar;
            if ($stock_akhir <= 0) {
                $query = "UPDATE rm_inbound SET status = 'Out Stock' WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $inbound_id);
                $stmt->execute();
            }
            
            logActivity($_SESSION['user_id'], 'Create RM Outbound', 'rm_outbound', $outbound_id);
            $db->commit();
            
            $success = "Barang keluar berhasil diproses!";
            header("Location: rm_outbound.php?success=added");
            exit();
        }
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// GET AVAILABLE STOCK
// ============================================
$query = "SELECT 
            i.id,
            i.inbound_number,
            i.sku,
            i.nama_barang,
            i.supplier_name,
            i.quantity_diterima,
            i.no_pallet,
            i.exp_date,
            i.status,
            i.qr_code,
            COALESCE(SUM(o.quantity_keluar), 0) as total_keluar,
            (i.quantity_diterima - COALESCE(SUM(o.quantity_keluar), 0)) as stock_tersedia
          FROM rm_inbound i
          LEFT JOIN rm_outbound o ON i.id = o.inbound_id
          WHERE i.status IN ('In Stock', 'Block Stock')
          GROUP BY i.id
          HAVING stock_tersedia > 0
          ORDER BY i.exp_date ASC, i.created_at ASC";

$stmt = $db->prepare($query);
$stmt->execute();
$stocks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// GET OUTBOUND HISTORY WITH FILTER
// ============================================
$query = "SELECT o.*, i.supplier_name, i.no_pallet as pallet_number
          FROM rm_outbound o
          LEFT JOIN rm_inbound i ON o.inbound_id = i.id
          WHERE DATE(o.tanggal_keluar) BETWEEN :start_date AND :end_date
          ORDER BY o.tanggal_keluar DESC, o.jam_keluar DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
$stmt->execute();
$outbounds = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// GET TOTAL OUTBOUND
// ============================================
$query = "SELECT 
            COUNT(*) as total_transaksi,
            COALESCE(SUM(o.quantity_keluar), 0) as total_quantity
          FROM rm_outbound o
          WHERE DATE(o.tanggal_keluar) BETWEEN :start_date AND :end_date";

$stmt = $db->prepare($query);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
$stmt->execute();
$totals = $stmt->fetch(PDO::FETCH_ASSOC);

// ============================================
// GET CHECKERS FOR DROPDOWN
// ============================================
$query = "SELECT inisial_checker, nama_checker FROM checkers WHERE is_active = 1 ORDER BY nama_checker";
$stmt = $db->prepare($query);
$stmt->execute();
$checkers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// GET SUCCESS MESSAGE
// ============================================
if (isset($_GET['success'])) {
    $success = "Barang keluar berhasil diproses!";
}
?>

<!-- Content area -->
<div class="content">
    <div class="navbar-top">
        <div>
            <h5 class="mb-0"><i class="bi bi-arrow-up-circle me-2" style="color: #667eea;"></i> Raw Material - Barang Keluar</h5>
            <p class="text-muted mb-0 mt-1">Manajemen pengeluaran barang raw material</p>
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
        <h5 class="mb-4"><i class="bi bi-funnel me-2" style="color: #667eea;"></i> Filter Periode Barang Keluar</h5>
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
    
    <div class="row">
        <!-- Left Column: Scan QR -->
        <div class="col-lg-5">
            <div class="scan-card">
                <h5 class="mb-4"><i class="bi bi-qr-code-scan me-2" style="color: #667eea;"></i> Scan QR Code</h5>
                
                <div class="scan-buttons">
                    <button type="button" class="scan-btn scan-btn-camera" onclick="bukaKamera()">
                        <i class="bi bi-camera-fill"></i>
                        <span>Scan dengan Kamera</span>
                    </button>
                    <button type="button" class="scan-btn scan-btn-upload" onclick="bukaUpload()">
                        <i class="bi bi-file-earmark-image"></i>
                        <span>Upload Gambar</span>
                    </button>
                </div>
                
                <button type="button" class="scan-btn scan-btn-manual w-100" onclick="bukaManual()">
                    <i class="bi bi-pencil-square"></i>
                    <span>Input Manual QR Code</span>
                </button>
                
                <div class="mt-4 text-center text-muted">
                    <i class="bi bi-info-circle"></i>
                    <small>Scan QR Code dari label barang masuk menggunakan kamera HP/tablet</small>
                </div>
                
                <!-- Modal Scanner -->
                <div class="modal fade" id="modalScanner" tabindex="-1" data-bs-backdrop="static">
                    <div class="modal-dialog modal-lg modal-fullscreen-md-down">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"><i class="bi bi-camera-fill me-2"></i> Scan QR Code dengan Kamera</h5>
                                <button type="button" class="btn-close" onclick="hentikanKamera()" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-0">
                                <div class="scanner-container">
                                    <div id="video-preview"></div>
                                    <div class="scanner-overlay">
                                        <div class="scan-frame"></div>
                                    </div>
                                </div>
                                <div id="cameraStatus" class="camera-loading">
                                    <div class="spinner"></div>
                                    <p class="mt-2">Mengaktifkan kamera...</p>
                                    <p class="text-muted small">Pastikan Anda memberikan izin akses kamera</p>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <div class="row w-100">
                                    <div class="col-6">
                                        <button type="button" class="btn btn-secondary w-100" onclick="gantiKamera()">
                                            <i class="bi bi-arrow-repeat"></i> Ganti Kamera
                                        </button>
                                    </div>
                                    <div class="col-6">
                                        <button type="button" class="btn btn-danger w-100" onclick="hentikanKamera()" data-bs-dismiss="modal">
                                            <i class="bi bi-stop-circle"></i> Tutup
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Modal Input Manual -->
                <div class="modal fade" id="modalManual" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i> Input Manual QR Code</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Masukkan Inbound Number</label>
                                    <input type="text" class="form-control" id="manualInput" placeholder="Contoh: RM-IN20260211-1234">
                                    <small class="text-muted d-block mt-2">Format: INBOUND_NUMBER|NO_PALLET|SKU</small>
                                    <div class="mt-3">
                                        <label class="form-label">Atau paste seluruh data QR</label>
                                        <textarea class="form-control" id="manualQRData" rows="2" placeholder="Contoh: RM-IN20260211-1234|PAL-202602-7583|RM001"></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="button" class="btn btn-primary" onclick="prosesManual()">Proses</button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Hasil Scan -->
                <?php if($scan_data): ?>
                <div class="scan-result">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0 fw-bold">✓ Hasil Scan:</h6>
                        <span class="badge bg-light text-dark">Stock: <?php echo number_format($scan_data['stock_tersedia']); ?></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm text-white">
                            <tr><td width="120">No Pallet:</td><td><strong><?php echo $scan_data['no_pallet']; ?></strong></td></tr>
                            <tr><td>SKU:</td><td><?php echo $scan_data['sku']; ?></td></tr>
                            <tr><td>Nama Barang:</td><td><?php echo $scan_data['nama_barang']; ?></td></tr>
                            <tr><td>Supplier:</td><td><?php echo $scan_data['supplier_name']; ?></td></tr>
                            <tr><td>Exp Date:</td><td><?php echo date('d/m/Y', strtotime($scan_data['exp_date'])); ?></td></tr>
                        </table>
                    </div>
                    <button type="button" class="btn btn-light w-100 mt-2" onclick="pilihStock(<?php echo $scan_data['id']; ?>)">Pilih Stock Ini</button>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Right Column: Form Outbound -->
        <div class="col-lg-7">
            <div class="form-card">
                <h5 class="mb-4"><i class="bi bi-box-arrow-up me-2" style="color: #667eea;"></i> Form Barang Keluar</h5>
                
                <form method="POST" action="" id="outboundForm">
                    <div class="mb-4">
                        <label class="form-label">Pilih Stock</label>
                        <select class="form-select" name="inbound_id" id="inboundSelect" required>
                            <option value="">-- Pilih No Pallet / SKU --</option>
                            <?php foreach($stocks as $stock): ?>
                            <option value="<?php echo $stock['id']; ?>" 
                                    data-stock="<?php echo $stock['stock_tersedia']; ?>"
                                    data-nama="<?php echo $stock['nama_barang']; ?>"
                                    data-exp="<?php echo date('d/m/Y', strtotime($stock['exp_date'])); ?>"
                                    <?php echo ($scan_data && $scan_data['id'] == $stock['id']) ? 'selected' : ''; ?>>
                                <?php echo $stock['no_pallet']; ?> - <?php echo $stock['sku']; ?> - <?php echo $stock['nama_barang']; ?>
                                (Stock: <?php echo number_format($stock['stock_tersedia']); ?>)
                                <?php if(strtotime($stock['exp_date']) < time()): ?> ⚠️ EXPIRED <?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if(empty($stocks)): ?>
                        <div class="alert alert-warning mt-2">
                            <i class="bi bi-exclamation-triangle"></i> Tidak ada stock tersedia. 
                            <a href="rm_inbound.php" class="alert-link">Tambah barang masuk</a>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div id="stockInfo" class="mb-3" style="display: none;"></div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Quantity Keluar</label>
                            <input type="number" class="form-control" name="quantity_keluar" id="quantityOut" min="1" required>
                            <small class="text-muted">Maksimal stock tersedia</small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Jam Keluar</label>
                            <input type="time" class="form-control" name="jam_keluar" value="<?php echo date('H:i'); ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Tanggal Keluar</label>
                            <input type="date" class="form-control" name="tanggal_keluar" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Inisial Checker</label>
                            <select class="form-select" name="inisial_checker" required>
                                <option value="">-- Pilih Checker --</option>
                                <?php foreach($checkers as $checker): ?>
                                <option value="<?php echo $checker['inisial_checker']; ?>">
                                    <?php echo $checker['inisial_checker']; ?> - <?php echo $checker['nama_checker']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Keterangan</label>
                            <input type="text" class="form-control" name="keterangan" placeholder="No DO / Tujuan / dll">
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" name="submit" class="btn btn-primary" <?php echo empty($stocks) ? 'disabled' : ''; ?>>
                            <i class="bi bi-check-circle"></i> Proses Barang Keluar
                        </button>
                        <button type="reset" class="btn btn-outline-secondary ms-2">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Export & Summary -->
    <div class="filter-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5 class="mb-0"><i class="bi bi-download me-2" style="color: #667eea;"></i> Export Data</h5>
                <p class="text-muted mb-0">Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
            </div>
            <div class="col-md-6">
                <div class="export-buttons justify-content-md-end">
                    <a href="?export=excel&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="export-btn export-excel"><i class="bi bi-file-earmark-excel"></i> Excel</a>
                    <a href="?export=pdf&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="export-btn export-pdf"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                    <a href="?export=print&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="export-btn export-print" target="_blank"><i class="bi bi-printer"></i> Print</a>
                </div>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-md-6">
                <span class="badge-total"><i class="bi bi-calculator"></i> Total Transaksi: <?php echo number_format($totals['total_transaksi'] ?? 0); ?></span>
            </div>
            <div class="col-md-6">
                <span class="badge-total"><i class="bi bi-box"></i> Total Quantity: <?php echo number_format($totals['total_quantity'] ?? 0); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Outbound History -->
    <div class="table-card">
        <h5 class="mb-4"><i class="bi bi-clock-history me-2" style="color: #667eea;"></i> Riwayat Barang Keluar</h5>
        
        <div class="table-responsive">
            <table class="table table-hover" id="outboundTable">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jam</th>
                        <th>No Outbound</th>
                        <th>No Pallet</th>
                        <th>SKU</th>
                        <th>Nama Barang</th>
                        <th>Quantity</th>
                        <th>Checker</th>
                        <th>Supplier</th>
                        <th width="80">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($outbounds) > 0): ?>
                        <?php foreach($outbounds as $outbound): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($outbound['tanggal_keluar'])); ?></td>
                            <td><?php echo $outbound['jam_keluar']; ?></td>
                            <td><?php echo $outbound['outbound_number']; ?></td>
                            <td><?php echo $outbound['pallet_number']; ?></td>
                            <td><?php echo $outbound['sku']; ?></td>
                            <td><?php echo $outbound['nama_barang']; ?></td>
                            <td class="text-end fw-bold"><?php echo number_format($outbound['quantity_keluar'], 0, ',', '.'); ?></td>
                            <td><?php echo $outbound['inisial_checker']; ?></td>
                            <td><?php echo $outbound['supplier_name']; ?></td>
                            <td>
                                <a href="../view_outbound.php?type=rm&id=<?php echo $outbound['id']; ?>" class="btn btn-sm btn-info" target="_blank">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                                <h6 class="mt-3">Belum ada transaksi barang keluar</h6>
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
.filter-card, .scan-card, .form-card, .table-card {
    background: white;
    border-radius: 20px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    margin-bottom: 30px;
    border: 1px solid rgba(0,0,0,0.05);
}
.scan-buttons {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
}
@media (max-width: 768px) {
    .scan-buttons { flex-direction: column; gap: 10px; }
}
.scan-btn {
    flex: 1;
    padding: 18px;
    border-radius: 15px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    font-size: 16px;
    border: 2px solid transparent;
    transition: all 0.3s;
    color: white;
    cursor: pointer;
    border: none;
}
.scan-btn-camera { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.scan-btn-upload { background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%); }
.scan-btn-manual { background: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%); }
.scan-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
}
#video-preview {
    width: 100%;
    height: auto;
    border-radius: 15px;
    background: #000;
    min-height: 300px;
}
.scanner-container {
    background: #000;
    border-radius: 20px;
    overflow: hidden;
    position: relative;
    margin-top: 20px;
}
.scanner-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
}
.scan-frame {
    width: 250px;
    height: 250px;
    border: 2px solid #667eea;
    border-radius: 20px;
    box-shadow: 0 0 0 9999px rgba(0,0,0,0.5);
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0% { border-color: #667eea; }
    50% { border-color: #764ba2; }
    100% { border-color: #667eea; }
}
.scan-result {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 15px;
    padding: 25px;
    margin-top: 20px;
    color: white;
    animation: slideIn 0.5s ease;
}
@keyframes slideIn {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}
.camera-loading {
    text-align: center;
    padding: 40px;
}
.camera-loading .spinner {
    width: 50px;
    height: 50px;
    border: 5px solid #f3f3f3;
    border-top: 5px solid #667eea;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto 20px;
}
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
.modal-content {
    border-radius: 20px;
    border: none;
    overflow: hidden;
}
.modal-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    border: none;
}
.modal-header .btn-close {
    filter: brightness(0) invert(1);
}
.export-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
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
.badge-total {
    background: #667eea;
    color: white;
    padding: 10px 20px;
    border-radius: 20px;
    font-size: 14px;
    display: inline-block;
    margin-right: 10px;
}
</style>

<script>
// ========== SCANNER MENGGUNAKAN HTML5-QRCODE ==========
let html5QrCode = null;
let isScanning = false;
let selectedDeviceId = null;

// Cek apakah library sudah dimuat
if (typeof Html5Qrcode === 'undefined') {
    console.error('Library html5-qrcode tidak ditemukan!');
    alert('Library scanner gagal dimuat. Refresh halaman atau periksa koneksi internet.');
}

// Fungsi untuk memeriksa dukungan kamera dan protokol HTTPS
function cekDukunganKamera() {
    // Periksa apakah browser mendukung mediaDevices
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        return {
            supported: false,
            alasan: 'Browser tidak mendukung akses kamera. Gunakan browser modern seperti Chrome, Firefox, atau Safari.'
        };
    }
    
    const hostname = window.location.hostname;
    const isLocalhost = hostname === 'localhost' || hostname === '127.0.0.1';
    // Deteksi IP privat: 10.x.x.x, 192.168.x.x, 172.16.x.x - 172.31.x.x
    const isPrivateIP = /^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/.test(hostname);
    
    if (!isLocalhost && !isPrivateIP && window.location.protocol !== 'https:') {
        return {
            supported: false,
            alasan: 'Akses kamera memerlukan koneksi HTTPS untuk alamat publik. Gunakan HTTPS atau akses dari jaringan lokal (IP privat).'
        };
    }
    
    return { supported: true };
}

// Fungsi untuk meminta izin kamera dan mendapatkan daftar kamera
async function bukaKamera() {
    // Cek dukungan terlebih dahulu
    const cek = cekDukunganKamera();
    if (!cek.supported) {
        Swal.fire({
            icon: 'error',
            title: 'Kamera Tidak Tersedia',
            text: cek.alasan,
            confirmButtonText: 'OK'
        });
        return;
    }
    
    try {
        // Minta izin kamera (tanpa menampilkan video dulu)
        const stream = await navigator.mediaDevices.getUserMedia({ video: true });
        stream.getTracks().forEach(track => track.stop()); // Hentikan stream uji coba

        // Jika izin diberikan, lanjutkan buka modal
        if (html5QrCode && isScanning) {
            hentikanKamera();
        }
        
        let modal = new bootstrap.Modal(document.getElementById("modalScanner"));
        modal.show();
        
        // Dapatkan daftar kamera
        const devices = await Html5Qrcode.getCameras();
        if (devices && devices.length) {
            console.log('Kamera tersedia:', devices);
            // Pilih kamera belakang jika ada, jika tidak kamera pertama
            const backCamera = devices.find(d => d.label.toLowerCase().includes('back') || d.label.toLowerCase().includes('belakang') || d.label.toLowerCase().includes('rear'));
            selectedDeviceId = backCamera ? backCamera.id : devices[0].id;
            console.log('Menggunakan kamera ID:', selectedDeviceId);
            
            setTimeout(() => mulaiKamera(), 500);
        } else {
            throw new Error("Tidak ada kamera yang terdeteksi");
        }
    } catch (err) {
        console.error(err);
        let pesanError = '';
        if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
            pesanError = 'Izin kamera ditolak. Klik ikon gembok di address bar dan izinkan akses kamera, lalu coba lagi.';
        } else if (err.name === 'NotFoundError') {
            pesanError = 'Tidak ditemukan kamera. Pastikan perangkat Anda memiliki kamera.';
        } else if (err.name === 'NotReadableError') {
            pesanError = 'Kamera sedang digunakan oleh aplikasi lain. Tutup aplikasi lain dan coba lagi.';
        } else if (err.name === 'OverconstrainedError') {
            pesanError = 'Kamera tidak mendukung pengaturan yang diminta.';
        } else if (err.name === 'SecurityError') {
            pesanError = 'Akses kamera diblokir karena alasan keamanan. Pastikan halaman diakses melalui HTTPS atau localhost.';
        } else {
            pesanError = err.message || 'Tidak dapat mengakses kamera. Gunakan fitur Upload Gambar.';
        }
        
        Swal.fire({
            icon: 'error',
            title: 'Kamera Tidak Tersedia',
            text: pesanError,
            confirmButtonText: 'OK'
        });
    }
}

function mulaiKamera() {
    // Pastikan elemen video-preview ada dan bersih
    const videoContainer = document.getElementById("video-preview");
    if (!videoContainer) {
        console.error("Elemen video-preview tidak ditemukan");
        return;
    }
    videoContainer.innerHTML = '';

    // Pastikan library tersedia
    if (typeof Html5Qrcode === 'undefined') {
        document.getElementById("cameraStatus").innerHTML = '<div class="text-danger">Library scanner gagal dimuat. Refresh halaman.</div>';
        return;
    }

    if (!selectedDeviceId) {
        document.getElementById("cameraStatus").innerHTML = '<div class="text-danger">Tidak ada kamera yang dipilih.</div>';
        return;
    }

    // Inisialisasi Html5Qrcode
    html5QrCode = new Html5Qrcode("video-preview");

    const config = {
        fps: 10,
        qrbox: 250,
        aspectRatio: 1.0,
        showTorchButtonIfSupported: true,
        rememberLastUsedCamera: true,
        experimentalFeatures: {
            useBarCodeDetector: true
        }
    };

    document.getElementById("cameraStatus").style.display = "block";
    document.getElementById("cameraStatus").innerHTML = '<div class="spinner"></div><p class="mt-2">Mengaktifkan kamera...</p>';

    html5QrCode.start(
        selectedDeviceId,
        config,
        onQRDetected,
        (errorMessage) => {
            // Abaikan error scan biasa
        }
    ).then(() => {
        console.log('Kamera berhasil dimulai');
        isScanning = true;
        document.getElementById("cameraStatus").style.display = "none";
    }).catch((err) => {
        console.error("Gagal memulai kamera:", err);
        document.getElementById("cameraStatus").innerHTML = `<div class="text-danger">Gagal akses kamera: ${err}</div>`;
        Swal.fire({
            icon: 'warning',
            title: 'Kamera Tidak Dapat Diakses',
            text: 'Gunakan fitur "Upload Gambar" sebagai alternatif.',
            confirmButtonText: 'OK'
        });
    });
}

function onQRDetected(decodedText, decodedResult) {
    hentikanKamera();
    let modal = bootstrap.Modal.getInstance(document.getElementById("modalScanner"));
    if (modal) modal.hide();
    
    Swal.fire({
        icon: "success",
        title: "QR Code Terdeteksi!",
        text: decodedText.substring(0, 50) + "...",
        timer: 2000,
        showConfirmButton: false,
        toast: true,
        position: "top-end"
    });
    
    setTimeout(() => {
        window.location.href = "?scan=" + encodeURIComponent(decodedText);
    }, 1000);
}

function hentikanKamera() {
    if (html5QrCode && isScanning) {
        html5QrCode.stop().then(() => {
            html5QrCode.clear();
            html5QrCode = null;
            isScanning = false;
            console.log('Kamera dihentikan');
        }).catch((err) => {
            console.warn("Gagal stop kamera", err);
        });
    }
}

function gantiKamera() {
    if (!html5QrCode || !isScanning) return;
    
    // Ganti ke kamera lain (jika ada lebih dari satu)
    Html5Qrcode.getCameras().then(devices => {
        if (devices && devices.length > 1) {
            const currentIndex = devices.findIndex(d => d.id === selectedDeviceId);
            const nextIndex = (currentIndex + 1) % devices.length;
            selectedDeviceId = devices[nextIndex].id;
            console.log('Ganti ke kamera ID:', selectedDeviceId);
            hentikanKamera();
            setTimeout(() => mulaiKamera(), 500);
        } else {
            Swal.fire({
                icon: 'info',
                title: 'Hanya Satu Kamera',
                text: 'Tidak ada kamera lain untuk diganti.',
                timer: 1500,
                showConfirmButton: false
            });
        }
    }).catch(err => {
        console.error(err);
    });
}

function bukaUpload() {
    let input = document.createElement("input");
    input.type = "file";
    input.accept = "image/*";
    input.onchange = (e) => {
        let file = e.target.files[0];
        if (!file) return;
        
        Swal.fire({
            title: "Memproses...",
            allowOutsideClick: false,
            showConfirmButton: false,
            willOpen: () => Swal.showLoading()
        });
        
        Html5Qrcode.scanFile(file, true)
            .then(decodedText => {
                Swal.close();
                Swal.fire({
                    icon: "success",
                    title: "QR Code Terdeteksi!",
                    text: decodedText.substring(0, 50) + "...",
                    timer: 2000,
                    showConfirmButton: false
                });
                setTimeout(() => {
                    window.location.href = "?scan=" + encodeURIComponent(decodedText);
                }, 1000);
            })
            .catch(err => {
                Swal.close();
                Swal.fire({
                    icon: "error",
                    title: "Gagal",
                    text: "Tidak dapat membaca QR Code"
                });
            });
    };
    input.click();
}

function bukaManual() {
    new bootstrap.Modal(document.getElementById("modalManual")).show();
}

function prosesManual() {
    let data = document.getElementById("manualQRData").value.trim() || document.getElementById("manualInput").value.trim();
    if (data) {
        window.location.href = "?scan=" + encodeURIComponent(data);
    } else {
        Swal.fire({ icon: "warning", title: "Input Kosong" });
    }
}

function pilihStock(id) {
    document.getElementById("inboundSelect").value = id;
    updateStockInfo();
    document.getElementById("outboundForm").scrollIntoView({ behavior: "smooth" });
}

document.getElementById("inboundSelect").addEventListener("change", updateStockInfo);

function updateStockInfo() {
    let sel = document.getElementById("inboundSelect");
    let opt = sel.options[sel.selectedIndex];
    let info = document.getElementById("stockInfo");
    let qty = document.getElementById("quantityOut");
    if (sel.value) {
        let stock = opt.getAttribute("data-stock");
        info.innerHTML = `<div class="alert alert-info"><strong>Stock Tersedia:</strong> ${parseInt(stock).toLocaleString()}<br><small>Nama: ${opt.getAttribute("data-nama")}</small><br><small>Exp: ${opt.getAttribute("data-exp")}</small><br><small class="text-primary">Maksimal quantity: ${parseInt(stock).toLocaleString()}</small></div>`;
        info.style.display = "block";
        qty.max = stock;
        qty.value = "";
    } else {
        info.style.display = "none";
        qty.max = "";
    }
}

document.getElementById("quantityOut").addEventListener("input", function() {
    let sel = document.getElementById("inboundSelect");
    let opt = sel.options[sel.selectedIndex];
    let max = opt ? opt.getAttribute("data-stock") : 0;
    if (this.value > max) {
        this.setCustomValidity("Quantity melebihi stock!");
        this.classList.add("is-invalid");
    } else {
        this.setCustomValidity("");
        this.classList.remove("is-invalid");
    }
});

$(document).ready(function() {
    $("#outboundTable").DataTable({
        pageLength: 25,
        order: [[0, "desc"], [1, "desc"]],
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
    updateStockInfo();
    
    $("#modalScanner").on("hidden.bs.modal", function () {
        hentikanKamera();
    });
});
</script>

<?php
$scripts = '
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
<script src="https://unpkg.com/html5-qrcode@2.3.8/minified/html5-qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
';
include dirname(__DIR__) . '/layouts/footer.php';
?>