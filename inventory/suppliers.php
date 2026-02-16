<?php
// ============================================
// INVENTORY/SUPPLIERS.PHP - Manajemen Supplier
// ============================================
ob_start();

require_once dirname(__DIR__) . '/config/config.php';

if (!isChecker()) {
    $redirect = (function_exists('base_url')) ? base_url('index.php') : '../index.php';
    header("Location: $redirect");
    exit();
}

$pageTitle = 'Manajemen Supplier - WMS System';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// ============================================
// CEK DAN PERBAIKI STRUKTUR TABEL suppliers
// ============================================
$tableExists = true;
try {
    $db->query("SELECT 1 FROM suppliers LIMIT 1");
} catch (PDOException $e) {
    $tableExists = false;
    // Tabel belum ada, buat baru
    $sql = "CREATE TABLE IF NOT EXISTS suppliers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        supplier_id VARCHAR(50) NOT NULL UNIQUE,
        nama_supplier VARCHAR(200) NOT NULL,
        alamat TEXT,
        telepon VARCHAR(20),
        email VARCHAR(100),
        is_active TINYINT(1) DEFAULT 1,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $db->exec($sql);
}

if ($tableExists) {
    // Tabel sudah ada, cek apakah kolom telepon dan email ada
    $columns = $db->query("SHOW COLUMNS FROM suppliers")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('telepon', $columns)) {
        $db->exec("ALTER TABLE suppliers ADD COLUMN telepon VARCHAR(20) AFTER alamat");
    }
    if (!in_array('email', $columns)) {
        $db->exec("ALTER TABLE suppliers ADD COLUMN email VARCHAR(100) AFTER telepon");
    }
}

// ============================================
// HANDLE DELETE (soft delete)
// ============================================
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];
        $stmt = $db->prepare("UPDATE suppliers SET is_active = 0 WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        logActivity($_SESSION['user_id'], 'Deactivate Supplier', 'suppliers', $id);
        $success = "Supplier berhasil dinonaktifkan!";
        header("Location: suppliers.php?success=deleted");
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
        $stmt = $db->prepare("UPDATE suppliers SET is_active = :status WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':status', $new);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Toggle Supplier Status', 'suppliers', $id);
            $success = "Status supplier berhasil diubah!";
        }
        header("Location: suppliers.php?success=toggled");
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
    $stmt = $db->prepare("SELECT * FROM suppliers WHERE id = :id");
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
        $supplier_id = $_POST['supplier_id'];
        $nama = $_POST['nama_supplier'];
        $alamat = $_POST['alamat'];
        $telepon = $_POST['telepon'];
        $email = $_POST['email'];

        $stmt = $db->prepare("UPDATE suppliers SET supplier_id=:supplier_id, nama_supplier=:nama, alamat=:alamat, telepon=:telepon, email=:email WHERE id=:id");
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':supplier_id', $supplier_id);
        $stmt->bindParam(':nama', $nama);
        $stmt->bindParam(':alamat', $alamat);
        $stmt->bindParam(':telepon', $telepon);
        $stmt->bindParam(':email', $email);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Update Supplier', 'suppliers', $id);
            $success = "Supplier berhasil diupdate!";
            header("Location: suppliers.php?success=updated");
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
        $supplier_id = $_POST['supplier_id'];
        $nama = $_POST['nama_supplier'];
        $alamat = $_POST['alamat'];
        $telepon = $_POST['telepon'];
        $email = $_POST['email'];

        // Cek duplikasi supplier_id
        $stmt = $db->prepare("SELECT COUNT(*) FROM suppliers WHERE supplier_id = :supplier_id");
        $stmt->bindParam(':supplier_id', $supplier_id);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            $error = "Supplier ID sudah digunakan!";
        } else {
            $stmt = $db->prepare("INSERT INTO suppliers (supplier_id, nama_supplier, alamat, telepon, email, created_by) VALUES (:supplier_id, :nama, :alamat, :telepon, :email, :user)");
            $stmt->bindParam(':supplier_id', $supplier_id);
            $stmt->bindParam(':nama', $nama);
            $stmt->bindParam(':alamat', $alamat);
            $stmt->bindParam(':telepon', $telepon);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':user', $_SESSION['user_id']);
            if ($stmt->execute()) {
                $item_id = $db->lastInsertId();
                logActivity($_SESSION['user_id'], 'Add Supplier', 'suppliers', $item_id);
                $success = "Supplier berhasil ditambahkan!";
                header("Location: suppliers.php?success=added");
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
    $items = $db->query("SELECT * FROM suppliers ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    $filename = "suppliers_" . date('Ymd_His') . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($output, ['Supplier ID','Nama Supplier','Alamat','Telepon','Email','Status','Created At']);
    foreach ($items as $i) {
        fputcsv($output, [
            $i['supplier_id'],
            $i['nama_supplier'],
            $i['alamat'] ?? '',
            $i['telepon'] ?? '',
            $i['email'] ?? '',
            $i['is_active'] ? 'Active' : 'Inactive',
            date('d/m/Y H:i', strtotime($i['created_at']))
        ]);
    }
    fclose($output);
    exit();
}

// ============================================
// GET ALL SUPPLIERS
// ============================================
$query = "SELECT * FROM suppliers ORDER BY created_at DESC";
$suppliers = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// SUCCESS MESSAGES
// ============================================
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'added': $success = "Supplier berhasil ditambahkan!"; break;
        case 'updated': $success = "Supplier berhasil diupdate!"; break;
        case 'deleted': $success = "Supplier berhasil dinonaktifkan!"; break;
        case 'toggled': $success = "Status supplier berhasil diubah!"; break;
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
            <h5 class="mb-0"><i class="bi bi-building me-2" style="color: #667eea;"></i> Manajemen Supplier</h5>
            <p class="text-muted mb-0 mt-1">Kelola data supplier / pemasok</p>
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
        <div class="col-md-4">
            <div class="stat-card" style="border-left-color: #4e73df;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Total Supplier</p>
                        <h3 class="mb-0"><?php echo count($suppliers); ?></h3>
                    </div>
                    <div class="stat-icon" style="background: #4e73df;"><i class="bi bi-building"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card" style="border-left-color: #1cc88a;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Aktif</p>
                        <h3 class="mb-0">
                            <?php 
                            $active = array_filter($suppliers, function($item) { return $item['is_active'] == 1; });
                            echo count($active);
                            ?>
                        </h3>
                    </div>
                    <div class="stat-icon" style="background: #1cc88a;"><i class="bi bi-check-circle"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card" style="border-left-color: #e74a3b;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Non-Aktif</p>
                        <h3 class="mb-0">
                            <?php 
                            $inactive = array_filter($suppliers, function($item) { return $item['is_active'] == 0; });
                            echo count($inactive);
                            ?>
                        </h3>
                    </div>
                    <div class="stat-icon" style="background: #e74a3b;"><i class="bi bi-x-circle"></i></div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Form Input/Edit -->
    <div class="form-card">
        <h5 class="mb-4">
            <i class="bi bi-<?php echo $edit_data ? 'pencil-square' : 'plus-circle'; ?> me-2" style="color: #667eea;"></i>
            <?php echo $edit_data ? 'Edit Supplier' : 'Tambah Supplier Baru'; ?>
        </h5>
        
        <form method="POST" action="" id="supplierForm">
            <?php if($edit_data): ?>
                <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">Supplier ID <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="supplier_id" 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['supplier_id']) : ''; ?>" 
                           placeholder="Contoh: SPL001" 
                           <?php echo $edit_data ? 'readonly' : 'required'; ?>>
                    <?php if($edit_data): ?>
                        <small class="text-muted">Supplier ID tidak dapat diubah</small>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Nama Supplier <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="nama_supplier" 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['nama_supplier']) : ''; ?>" 
                           placeholder="Nama supplier" required>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Telepon</label>
                    <input type="text" class="form-control" name="telepon" 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['telepon']) : ''; ?>" 
                           placeholder="No. telepon">
                </div>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['email']) : ''; ?>" 
                           placeholder="email@example.com">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" name="alamat" rows="2" placeholder="Alamat lengkap"><?php echo $edit_data ? htmlspecialchars($edit_data['alamat']) : ''; ?></textarea>
                </div>
                
                <div class="col-12 mt-3">
                    <?php if($edit_data): ?>
                        <button type="submit" name="update" class="btn btn-success">
                            <i class="bi bi-check-circle me-2"></i> Update Supplier
                        </button>
                        <a href="suppliers.php" class="btn btn-secondary ms-2">
                            <i class="bi bi-x-circle me-2"></i> Batal
                        </a>
                    <?php else: ?>
                        <button type="submit" name="add" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i> Tambah Supplier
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
        <button onclick="window.print()" class="btn btn-secondary">
            <i class="bi bi-printer-fill"></i> Print Halaman
        </button>
        <a href="suppliers.php" class="btn btn-primary">
            <i class="bi bi-arrow-clockwise"></i> Refresh
        </a>
    </div>
    
    <!-- Table List -->
    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">
                <i class="bi bi-list-ul me-2" style="color: #667eea;"></i>
                Daftar Supplier
            </h5>
            <span class="badge bg-info text-dark p-3">
                <i class="bi bi-database"></i> Total: <?php echo count($suppliers); ?> Supplier
            </span>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover" id="suppliersTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Supplier ID</th>
                        <th>Nama Supplier</th>
                        <th>Telepon</th>
                        <th>Email</th>
                        <th>Alamat</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th width="180">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($suppliers) > 0): ?>
                        <?php $no = 1; ?>
                        <?php foreach($suppliers as $supplier): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><span class="fw-bold"><?php echo htmlspecialchars($supplier['supplier_id']); ?></span></td>
                            <td><?php echo htmlspecialchars($supplier['nama_supplier']); ?></td>
                            <td><?php echo htmlspecialchars($supplier['telepon'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($supplier['email'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars(substr($supplier['alamat'] ?? '', 0, 50)) . (strlen($supplier['alamat'] ?? '') > 50 ? '...' : ''); ?></td>
                            <td>
                                <?php if($supplier['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($supplier['created_at'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="?edit=<?php echo $supplier['id']; ?>" class="btn btn-sm btn-success action-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <a href="?toggle=<?php echo $supplier['id']; ?>&status=<?php echo $supplier['is_active']; ?>" class="btn btn-sm btn-secondary action-btn" title="<?php echo $supplier['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>" onclick="return confirm('<?php echo $supplier['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?> supplier ini?')"><i class="bi bi-<?php echo $supplier['is_active'] ? 'pause-circle' : 'play-circle'; ?>"></i></a>
                                    <?php if($supplier['is_active']): ?>
                                        <a href="?delete=<?php echo $supplier['id']; ?>" class="btn btn-sm btn-danger action-btn" title="Nonaktifkan" onclick="return confirm('Yakin ingin menonaktifkan supplier ini?')"><i class="bi bi-trash"></i></a>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-secondary action-btn" disabled><i class="bi bi-trash"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                                <h6 class="mt-3">Belum ada data supplier</h6>
                                <p class="text-muted">Silakan tambah supplier baru menggunakan form di atas</p>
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
$(document).ready(function() {
    $('#suppliersTable').DataTable({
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
    
    $('#resetBtn').click(function(e) {
        e.preventDefault();
        document.getElementById('supplierForm').reset();
    });
    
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