<?php
// ============================================
// INVENTORY/FG_DATABASE.PHP - Database Finish Goods
// ============================================
ob_start();

require_once dirname(__DIR__) . '/config/config.php';

if (!isChecker()) {
    $redirect = (function_exists('base_url')) ? base_url('index.php') : '../index.php';
    header("Location: $redirect");
    exit();
}

$pageTitle = 'Database Finish Goods - WMS System';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// ============================================
// CEK TABEL fg_database, BUAT JIKA BELUM ADA
// ============================================
try {
    $db->query("SELECT 1 FROM fg_database LIMIT 1");
} catch (PDOException $e) {
    $sql = "CREATE TABLE IF NOT EXISTS fg_database (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sku VARCHAR(50) NOT NULL UNIQUE,
        nama_barang VARCHAR(200) NOT NULL,
        satuan_isi INT NOT NULL COMMENT 'Jumlah unit per kemasan',
        jenis ENUM('karton','pack','pcs') NOT NULL,
        expired_type ENUM('chiller','frozen') NOT NULL,
        gramasi_satuan DECIMAL(10,2) NOT NULL COMMENT 'Gram per unit',
        total_berat DECIMAL(10,2) NOT NULL COMMENT 'Berat total dalam kg',
        is_active TINYINT(1) DEFAULT 1,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $db->exec($sql);
}

// ============================================
// HANDLE DELETE (soft delete)
// ============================================
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];
        $stmt = $db->prepare("UPDATE fg_database SET is_active = 0 WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        logActivity($_SESSION['user_id'], 'Deactivate FG Database', 'fg_database', $id);
        $success = "Item berhasil dinonaktifkan!";
        header("Location: fg_database.php?success=deleted");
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
        $new = ($status == '1') ? 0 : 1;
        $stmt = $db->prepare("UPDATE fg_database SET is_active = :status WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':status', $new);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Toggle FG Database Status', 'fg_database', $id);
            $success = "Status berhasil diubah!";
        }
        header("Location: fg_database.php?success=toggled");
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
    $stmt = $db->prepare("SELECT * FROM fg_database WHERE id = :id");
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
        $sku = $_POST['sku'];
        $nama = $_POST['nama_barang'];
        $satuan_isi = $_POST['satuan_isi'];
        $jenis = $_POST['jenis'];
        $expired_type = $_POST['expired_type'];
        $gramasi = $_POST['gramasi_satuan'];
        $total_berat = ($satuan_isi * $gramasi) / 1000;

        $stmt = $db->prepare("UPDATE fg_database SET sku=:sku, nama_barang=:nama, satuan_isi=:satuan_isi, jenis=:jenis, expired_type=:expired_type, gramasi_satuan=:gramasi, total_berat=:total_berat WHERE id=:id");
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':sku', $sku);
        $stmt->bindParam(':nama', $nama);
        $stmt->bindParam(':satuan_isi', $satuan_isi);
        $stmt->bindParam(':jenis', $jenis);
        $stmt->bindParam(':expired_type', $expired_type);
        $stmt->bindParam(':gramasi', $gramasi);
        $stmt->bindParam(':total_berat', $total_berat);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Update FG Database', 'fg_database', $id);
            $success = "Item berhasil diupdate!";
            header("Location: fg_database.php?success=updated");
            exit();
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE ADD
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    try {
        $sku = $_POST['sku'];
        $nama = $_POST['nama_barang'];
        $satuan_isi = $_POST['satuan_isi'];
        $jenis = $_POST['jenis'];
        $expired_type = $_POST['expired_type'];
        $gramasi = $_POST['gramasi_satuan'];
        $total_berat = ($satuan_isi * $gramasi) / 1000;

        // Cek duplikasi SKU
        $stmt = $db->prepare("SELECT COUNT(*) FROM fg_database WHERE sku = :sku");
        $stmt->bindParam(':sku', $sku);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            $error = "SKU sudah digunakan!";
        } else {
            $stmt = $db->prepare("INSERT INTO fg_database (sku, nama_barang, satuan_isi, jenis, expired_type, gramasi_satuan, total_berat, created_by) VALUES (:sku, :nama, :satuan_isi, :jenis, :expired_type, :gramasi, :total_berat, :user)");
            $stmt->bindParam(':sku', $sku);
            $stmt->bindParam(':nama', $nama);
            $stmt->bindParam(':satuan_isi', $satuan_isi);
            $stmt->bindParam(':jenis', $jenis);
            $stmt->bindParam(':expired_type', $expired_type);
            $stmt->bindParam(':gramasi', $gramasi);
            $stmt->bindParam(':total_berat', $total_berat);
            $stmt->bindParam(':user', $_SESSION['user_id']);
            if ($stmt->execute()) {
                $item_id = $db->lastInsertId();
                logActivity($_SESSION['user_id'], 'Add FG Database', 'fg_database', $item_id);
                $success = "Item berhasil ditambahkan!";
                header("Location: fg_database.php?success=added");
                exit();
            }
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE EXPORT
// ============================================
if (isset($_GET['export'])) {
    $items = $db->query("SELECT * FROM fg_database ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    $filename = "fg_database_" . date('Ymd_His') . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($output, ['SKU','Nama Barang','Satuan Isi','Jenis','Tipe Expired','Gramasi (gram)','Total Berat (kg)','Status','Created At']);
    foreach ($items as $i) {
        fputcsv($output, [
            $i['sku'],
            $i['nama_barang'],
            $i['satuan_isi'],
            $i['jenis'],
            $i['expired_type'],
            number_format($i['gramasi_satuan'], 2, '.', ''),
            number_format($i['total_berat'], 2, '.', ''),
            $i['is_active'] ? 'Active' : 'Inactive',
            date('d/m/Y H:i', strtotime($i['created_at']))
        ]);
    }
    fclose($output);
    exit();
}

// ============================================
// GET ALL ITEMS
// ============================================
$query = "SELECT * FROM fg_database ORDER BY created_at DESC";
$items = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// SUCCESS MESSAGES
// ============================================
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'added': $success = "Item berhasil ditambahkan!"; break;
        case 'updated': $success = "Item berhasil diupdate!"; break;
        case 'deleted': $success = "Item berhasil dinonaktifkan!"; break;
        case 'toggled': $success = "Status berhasil diubah!"; break;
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
            <h5 class="mb-0"><i class="bi bi-database me-2" style="color: #667eea;"></i> Database Finish Goods</h5>
            <p class="text-muted mb-0 mt-1">Manajemen data finish goods (SKU, gramasi, expired)</p>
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
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stat-card" style="border-left-color: #4e73df;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Total Items</p>
                        <h3 class="mb-0"><?php echo count($items); ?></h3>
                    </div>
                    <div class="stat-icon" style="background: #4e73df;"><i class="bi bi-box"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="border-left-color: #1cc88a;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Active Items</p>
                        <h3 class="mb-0">
                            <?php 
                            $active = array_filter($items, function($item) { return $item['is_active'] == 1; });
                            echo count($active);
                            ?>
                        </h3>
                    </div>
                    <div class="stat-icon" style="background: #1cc88a;"><i class="bi bi-check-circle"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="border-left-color: #36b9cc;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Chiller</p>
                        <h3 class="mb-0">
                            <?php 
                            $chiller = array_filter($items, function($item) { return $item['expired_type'] == 'chiller'; });
                            echo count($chiller);
                            ?>
                        </h3>
                    </div>
                    <div class="stat-icon" style="background: #36b9cc;"><i class="bi bi-thermometer-half"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="border-left-color: #f6c23e;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Frozen</p>
                        <h3 class="mb-0">
                            <?php 
                            $frozen = array_filter($items, function($item) { return $item['expired_type'] == 'frozen'; });
                            echo count($frozen);
                            ?>
                        </h3>
                    </div>
                    <div class="stat-icon" style="background: #f6c23e;"><i class="bi bi-snow"></i></div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Form Input/Edit -->
    <div class="form-card">
        <h5 class="mb-4">
            <i class="bi bi-<?php echo $edit_data ? 'pencil-square' : 'plus-circle'; ?> me-2" style="color: #667eea;"></i>
            <?php echo $edit_data ? 'Edit Item' : 'Tambah Item Baru'; ?>
        </h5>
        
        <form method="POST" action="" id="itemForm">
            <?php if($edit_data): ?>
                <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">SKU <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="sku" 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['sku']) : ''; ?>" 
                           placeholder="Contoh: FG001" 
                           <?php echo $edit_data ? 'readonly' : 'required'; ?>>
                    <?php if($edit_data): ?>
                        <small class="text-muted">SKU tidak dapat diubah</small>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Nama Barang <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="nama_barang" 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['nama_barang']) : ''; ?>" 
                           placeholder="Nama barang" required>
                </div>
                
                <div class="col-md-2 mb-3">
                    <label class="form-label">Satuan Isi</label>
                    <input type="number" class="form-control" name="satuan_isi" id="satuan_isi"
                           value="<?php echo $edit_data ? $edit_data['satuan_isi'] : '1'; ?>" 
                           min="1" required>
                    <small class="text-muted">Jumlah unit per kemasan</small>
                </div>
                
                <div class="col-md-2 mb-3">
                    <label class="form-label">Jenis</label>
                    <select class="form-select" name="jenis" required>
                        <option value="">-- Pilih --</option>
                        <option value="karton" <?php echo ($edit_data && $edit_data['jenis'] == 'karton') ? 'selected' : ''; ?>>Karton</option>
                        <option value="pack" <?php echo ($edit_data && $edit_data['jenis'] == 'pack') ? 'selected' : ''; ?>>Pack</option>
                        <option value="pcs" <?php echo ($edit_data && $edit_data['jenis'] == 'pcs') ? 'selected' : ''; ?>>Pcs</option>
                    </select>
                </div>
                
                <div class="col-md-2 mb-3">
                    <label class="form-label">Tipe Expired</label>
                    <select class="form-select" name="expired_type" required>
                        <option value="">-- Pilih --</option>
                        <option value="chiller" <?php echo ($edit_data && $edit_data['expired_type'] == 'chiller') ? 'selected' : ''; ?>>Chiller (181 hari)</option>
                        <option value="frozen" <?php echo ($edit_data && $edit_data['expired_type'] == 'frozen') ? 'selected' : ''; ?>>Frozen (365 hari)</option>
                    </select>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Gramasi Satuan (gram)</label>
                    <input type="number" class="form-control" name="gramasi_satuan" id="gramasi_satuan"
                           value="<?php echo $edit_data ? number_format($edit_data['gramasi_satuan'], 2, '.', '') : ''; ?>" 
                           step="0.01" min="0" required>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Total Berat (kg)</label>
                    <input type="text" class="form-control" id="total_berat_display" 
                           value="<?php echo $edit_data ? number_format($edit_data['total_berat'], 2, ',', '.') : ''; ?>" 
                           readonly>
                    <small class="text-muted">Otomatis = (Satuan Isi × Gramasi) / 1000</small>
                </div>
                
                <div class="col-12 mt-3">
                    <?php if($edit_data): ?>
                        <button type="submit" name="update" class="btn btn-success">
                            <i class="bi bi-check-circle me-2"></i> Update Item
                        </button>
                        <a href="fg_database.php" class="btn btn-secondary ms-2">
                            <i class="bi bi-x-circle me-2"></i> Batal
                        </a>
                    <?php else: ?>
                        <button type="submit" name="add" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i> Tambah Item
                        </button>
                        <button type="reset" class="btn btn-outline-secondary ms-2" id="resetBtn">
                            <i class="bi bi-arrow-counterclockwise me-2"></i> Reset
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Toolbar -->
    <div class="toolbar">
        <a href="?export=1" class="btn btn-success">
            <i class="bi bi-file-earmark-excel"></i> Export Excel
        </a>
        <a href="print_all_items_qr.php?type=fg" class="btn btn-info" target="_blank">
            <i class="bi bi-qr-code"></i> Print Semua QR
        </a>
        <button onclick="window.print()" class="btn btn-secondary">
            <i class="bi bi-printer-fill"></i> Print Halaman
        </button>
        <a href="fg_database.php" class="btn btn-primary">
            <i class="bi bi-arrow-clockwise"></i> Refresh
        </a>
    </div>
    
    <!-- Table List -->
    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">
                <i class="bi bi-list-ul me-2" style="color: #667eea;"></i>
                Daftar Finish Goods
            </h5>
            <span class="badge bg-info text-dark p-3">
                <i class="bi bi-database"></i> Total: <?php echo count($items); ?> Items
            </span>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover" id="itemsTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>SKU</th>
                        <th>Nama Barang</th>
                        <th>Satuan Isi</th>
                        <th>Jenis</th>
                        <th>Tipe Expired</th>
                        <th>Gramasi (g)</th>
                        <th>Total Berat (kg)</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th width="180">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($items) > 0): ?>
                        <?php $no = 1; ?>
                        <?php foreach($items as $item): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><span class="fw-bold"><?php echo htmlspecialchars($item['sku']); ?></span></td>
                            <td><?php echo htmlspecialchars($item['nama_barang']); ?></td>
                            <td class="text-center"><?php echo $item['satuan_isi']; ?></td>
                            <td><?php echo ucfirst($item['jenis']); ?></td>
                            <td>
                                <?php if($item['expired_type'] == 'chiller'): ?>
                                    <span class="badge bg-info">Chiller (181 hr)</span>
                                <?php else: ?>
                                    <span class="badge bg-primary">Frozen (365 hr)</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end"><?php echo number_format($item['gramasi_satuan'], 2, ',', '.'); ?></td>
                            <td class="text-end"><?php echo number_format($item['total_berat'], 2, ',', '.'); ?></td>
                            <td>
                                <?php if($item['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($item['created_at'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="?edit=<?php echo $item['id']; ?>" class="btn btn-sm btn-success action-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <a href="?toggle=<?php echo $item['id']; ?>&status=<?php echo $item['is_active']; ?>" class="btn btn-sm btn-secondary action-btn" title="<?php echo $item['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>" onclick="return confirm('<?php echo $item['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?> item ini?')"><i class="bi bi-<?php echo $item['is_active'] ? 'pause-circle' : 'play-circle'; ?>"></i></a>
                                    <?php if($item['is_active']): ?>
                                        <a href="?delete=<?php echo $item['id']; ?>" class="btn btn-sm btn-danger action-btn" title="Nonaktifkan" onclick="return confirm('Yakin ingin menonaktifkan item ini?')"><i class="bi bi-trash"></i></a>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-secondary action-btn" disabled><i class="bi bi-trash"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="11" class="text-center py-5">
                                <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                                <h6 class="mt-3">Belum ada data finish goods</h6>
                                <p class="text-muted">Silakan tambah item baru menggunakan form di atas</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.stat-card {
    background: white;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 20px;
    border-left: 5px solid;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}
.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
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
.toolbar {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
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
</style>

<script>
function hitungTotalBerat() {
    let satuan = parseFloat(document.getElementById('satuan_isi').value) || 0;
    let gramasi = parseFloat(document.getElementById('gramasi_satuan').value) || 0;
    let total = (satuan * gramasi) / 1000;
    document.getElementById('total_berat_display').value = total.toFixed(2).replace('.', ',');
}

$(document).ready(function() {
    $('#itemsTable').DataTable({
        pageLength: 25,
        order: [[0, 'asc']],
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Tidak ada data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            zeroRecords: "Tidak ditemukan data yang cocok",
            paginate: { first: "Pertama", last: "Terakhir", next: "Next", previous: "Prev" }
        }
    });
    
    // Hitung otomatis saat input berubah
    $('#satuan_isi, #gramasi_satuan').on('input', function() {
        hitungTotalBerat();
    });
    
    // Jika edit, tampilkan total yang sudah ada
    <?php if($edit_data): ?>
        hitungTotalBerat();
    <?php endif; ?>
    
    // Reset button: bersihkan form dan hitung ulang total berdasarkan nilai default
    $('#resetBtn').click(function(e) {
        e.preventDefault();
        document.getElementById('itemForm').reset();
        // Setelah reset, hitung ulang total (satuan_isi menjadi 1, gramasi_satuan menjadi kosong -> total 0)
        hitungTotalBerat();
    });
    
    // Panggil hitungTotalBerat saat halaman dimuat untuk mode add (agar total terisi jika ada default)
    <?php if(!$edit_data): ?>
        hitungTotalBerat();
    <?php endif; ?>
    
    setTimeout(function() { $('.alert').fadeOut('slow'); }, 5000);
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