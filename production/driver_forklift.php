<?php
// ============================================
// PRODUCTION/DRIVER_FORKLIFT.PHP - Manajemen Driver Forklift
// ============================================

require_once '../config/config.php';

if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// ============================================
// CEK DAN PERBAIKI STRUKTUR TABEL DRIVER_FORKLIFT
// ============================================
try {
    // Cek apakah tabel driver_forklift sudah ada
    $result = $db->query("SHOW TABLES LIKE 'driver_forklift'");
    if ($result->rowCount() == 0) {
        // Buat tabel driver_forklift dengan struktur lengkap
        $sql = "CREATE TABLE `driver_forklift` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `driver_id` varchar(50) NOT NULL,
            `nama_driver` varchar(100) NOT NULL,
            `inisial_driver` varchar(5) NOT NULL,
            `is_active` tinyint(1) DEFAULT 1,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `created_by` int(11) DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `driver_id` (`driver_id`),
            UNIQUE KEY `inisial_driver` (`inisial_driver`),
            KEY `created_by` (`created_by`),
            CONSTRAINT `driver_forklift_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $db->exec($sql);
    } else {
        // Tabel sudah ada, cek dan tambahkan kolom yang mungkin hilang
        
        // Daftar kolom yang harus ada
        $required_columns = [
            'driver_id' => "ALTER TABLE driver_forklift ADD COLUMN driver_id varchar(50) NOT NULL FIRST",
            'nama_driver' => "ALTER TABLE driver_forklift ADD COLUMN nama_driver varchar(100) NOT NULL AFTER driver_id",
            'inisial_driver' => "ALTER TABLE driver_forklift ADD COLUMN inisial_driver varchar(5) NOT NULL AFTER nama_driver",
            'is_active' => "ALTER TABLE driver_forklift ADD COLUMN is_active tinyint(1) DEFAULT 1 AFTER inisial_driver",
            'created_at' => "ALTER TABLE driver_forklift ADD COLUMN created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER is_active",
            'created_by' => "ALTER TABLE driver_forklift ADD COLUMN created_by int(11) DEFAULT NULL AFTER created_at"
        ];
        
        foreach ($required_columns as $column => $alter_sql) {
            $check = $db->query("SHOW COLUMNS FROM driver_forklift LIKE '$column'");
            if ($check->rowCount() == 0) {
                $db->exec($alter_sql);
            }
        }
        
        // Tambahkan unique constraints jika belum ada
        try {
            $db->exec("ALTER TABLE driver_forklift ADD UNIQUE INDEX driver_id (driver_id)");
        } catch (PDOException $e) {
            // Abaikan jika duplicate key atau sudah ada
        }
        try {
            $db->exec("ALTER TABLE driver_forklift ADD UNIQUE INDEX inisial_driver (inisial_driver)");
        } catch (PDOException $e) {
            // Abaikan
        }
        
        // Tambahkan foreign key jika kolom created_by sudah ada dan tabel users ada
        try {
            $db->exec("ALTER TABLE driver_forklift ADD CONSTRAINT driver_forklift_ibfk_1 FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL");
        } catch (PDOException $e) {
            // Abaikan jika sudah ada atau gagal
        }
    }
} catch (PDOException $e) {
    die("Error database: " . $e->getMessage());
}

$success = '';
$error = '';

// HANDLE DELETE
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];
        
        // Cek apakah driver digunakan di tabel terkait (misal bpb) sebelum hapus
        $query = "SELECT COUNT(*) as total FROM bpb WHERE kode_driver = (SELECT inisial_driver FROM driver_forklift WHERE id = :id)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total'] > 0) {
            $query = "UPDATE driver_forklift SET is_active = 0 WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                logActivity($_SESSION['user_id'], 'Deactivate Driver Forklift', 'driver_forklift', $id);
                $success = "Driver berhasil dinonaktifkan!";
            }
        } else {
            $query = "DELETE FROM driver_forklift WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                logActivity($_SESSION['user_id'], 'Delete Driver Forklift', 'driver_forklift', $id);
                $success = "Driver berhasil dihapus!";
            }
        }
        
        header("Location: driver_forklift.php?success=deleted");
        exit();
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// HANDLE TOGGLE STATUS
if (isset($_GET['toggle'])) {
    try {
        $id = $_GET['toggle'];
        $status = $_GET['status'];
        
        $new_status = ($status == '1') ? 0 : 1;
        
        $query = "UPDATE driver_forklift SET is_active = :status WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':status', $new_status);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Toggle Driver Forklift Status', 'driver_forklift', $id);
            $success = "Status driver berhasil diubah!";
        }
        
        header("Location: driver_forklift.php?success=toggled");
        exit();
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// HANDLE EDIT - GET DATA
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $query = "SELECT * FROM driver_forklift WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// HANDLE UPDATE
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    try {
        $id = $_POST['id'];
        $driver_id = $_POST['driver_id'];
        $nama_driver = $_POST['nama_driver'];
        $inisial_driver = strtoupper($_POST['inisial_driver']);
        
        $query = "UPDATE driver_forklift SET 
                  nama_driver = :nama_driver,
                  inisial_driver = :inisial_driver
                  WHERE id = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':nama_driver', $nama_driver);
        $stmt->bindParam(':inisial_driver', $inisial_driver);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Update Driver Forklift', 'driver_forklift', $id);
            $success = "Data driver berhasil diupdate!";
            header("Location: driver_forklift.php?success=updated");
            exit();
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// HANDLE ADD
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    try {
        $driver_id = $_POST['driver_id'];
        $nama_driver = $_POST['nama_driver'];
        $inisial_driver = strtoupper($_POST['inisial_driver']);
        
        $query = "SELECT COUNT(*) as total FROM driver_forklift WHERE driver_id = :driver_id OR inisial_driver = :inisial_driver";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':driver_id', $driver_id);
        $stmt->bindParam(':inisial_driver', $inisial_driver);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total'] > 0) {
            $error = "ID Driver atau Inisial sudah digunakan!";
        } else {
            $query = "INSERT INTO driver_forklift (driver_id, nama_driver, inisial_driver, created_by) 
                      VALUES (:driver_id, :nama_driver, :inisial_driver, :created_by)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':driver_id', $driver_id);
            $stmt->bindParam(':nama_driver', $nama_driver);
            $stmt->bindParam(':inisial_driver', $inisial_driver);
            $stmt->bindParam(':created_by', $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $item_id = $db->lastInsertId();
                logActivity($_SESSION['user_id'], 'Add Driver Forklift', 'driver_forklift', $item_id);
                $success = "Driver berhasil ditambahkan!";
                header("Location: driver_forklift.php?success=added");
                exit();
            }
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// GET ALL DATA
$query = "SELECT d.*, creator.username as created_by_username
          FROM driver_forklift d
          LEFT JOIN users creator ON d.created_by = creator.id
          ORDER BY d.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// STATISTICS
$total = count($items);
$active = 0;
foreach ($items as $item) {
    if (isset($item['is_active']) && $item['is_active']) $active++;
}

// Set page title
$pageTitle = 'Driver Forklift - WMS System';

// Include header and sidebar
include '../layouts/header.php';
include '../layouts/sidebar.php';
?>

<!-- Content area -->
<div class="content">
    <div class="navbar-top">
        <h5 class="mb-0">
            <i class="bi bi-truck me-2" style="color: #667eea;"></i> Manajemen Driver Forklift
        </h5>
        <div>
            <span class="text-muted me-3">
                <i class="bi bi-calendar"></i> <?php echo date('d F Y'); ?>
            </span>
            <span class="badge bg-primary"><?php echo ucfirst($_SESSION['role']); ?></span>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show"><?php echo $success; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-md-4">
            <div class="stat-card" style="border-left-color: #4e73df;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Total Driver</p>
                        <h3 class="mb-0"><?php echo $total; ?></h3>
                    </div>
                    <div class="stat-icon" style="background: #4e73df;">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card" style="border-left-color: #1cc88a;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Aktif</p>
                        <h3 class="mb-0"><?php echo $active; ?></h3>
                    </div>
                    <div class="stat-icon" style="background: #1cc88a;">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card" style="border-left-color: #e74a3b;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Non-Aktif</p>
                        <h3 class="mb-0"><?php echo $total - $active; ?></h3>
                    </div>
                    <div class="stat-icon" style="background: #e74a3b;">
                        <i class="bi bi-x-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Card -->
    <div class="form-card">
        <h5 class="mb-4"><?php echo isset($edit_data) ? 'Edit Driver' : 'Tambah Driver Baru'; ?></h5>
        <form method="POST">
            <?php if (isset($edit_data)): ?>
                <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
            <?php endif; ?>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">ID Driver</label>
                    <?php if (isset($edit_data)): ?>
                        <input type="text" class="form-control" value="<?php echo $edit_data['driver_id']; ?>" readonly>
                        <input type="hidden" name="driver_id" value="<?php echo $edit_data['driver_id']; ?>">
                    <?php else: ?>
                        <input type="text" class="form-control" name="driver_id" placeholder="Contoh: DRV001" required>
                    <?php endif; ?>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Nama Driver</label>
                    <input type="text" class="form-control" name="nama_driver" value="<?php echo isset($edit_data) ? $edit_data['nama_driver'] : ''; ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Inisial</label>
                    <input type="text" class="form-control" name="inisial_driver" value="<?php echo isset($edit_data) ? $edit_data['inisial_driver'] : ''; ?>" style="text-transform: uppercase;" maxlength="5" required>
                </div>
                <div class="col-12 mt-3">
                    <?php if (isset($edit_data)): ?>
                        <button type="submit" name="update" class="btn btn-success">Update</button>
                        <a href="driver_forklift.php" class="btn btn-secondary">Batal</a>
                    <?php else: ?>
                        <button type="submit" name="add" class="btn btn-primary">Simpan</button>
                        <button type="reset" class="btn btn-outline-secondary">Reset</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- Table Card -->
    <div class="table-card">
        <div class="d-flex justify-content-between mb-4">
            <h5 class="mb-0">Daftar Driver Forklift</h5>
            <span class="badge-total">Total: <?php echo count($items); ?> Data</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover" id="dataTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Driver</th>
                        <th>Nama Driver</th>
                        <th>Inisial</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><strong><?php echo $item['driver_id']; ?></strong></td>
                        <td><?php echo $item['nama_driver']; ?></td>
                        <td><span class="inisial-badge"><?php echo $item['inisial_driver']; ?></span></td>
                        <td>
                            <?php if (isset($item['is_active']) && $item['is_active']): ?>
                                <span class="status-active">Aktif</span>
                            <?php else: ?>
                                <span class="status-inactive">Non-Aktif</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($item['created_at'])); ?></td>
                        <td>
                            <a href="?edit=<?php echo $item['id']; ?>" class="btn btn-sm btn-success action-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                            <a href="?toggle=<?php echo $item['id']; ?>&status=<?php echo isset($item['is_active']) ? $item['is_active'] : 0; ?>" class="btn btn-sm btn-warning action-btn" title="<?php echo (isset($item['is_active']) && $item['is_active']) ? 'Nonaktifkan' : 'Aktifkan'; ?>">
                                <i class="bi bi-<?php echo (isset($item['is_active']) && $item['is_active']) ? 'pause-circle' : 'play-circle'; ?>"></i>
                            </a>
                            <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $item['id']; ?>)" class="btn btn-sm btn-danger action-btn"><i class="bi bi-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Additional Scripts -->
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(document).ready(function() {
        $('#dataTable').DataTable({
            pageLength: 25,
            order: [[0, 'asc']],
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                infoEmpty: "Tidak ada data",
                infoFiltered: "(difilter dari _MAX_ total data)",
                zeroRecords: "Tidak ditemukan data yang cocok",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Next",
                    previous: "Prev"
                }
            }
        });
    });

    function confirmDelete(id) {
        Swal.fire({
            title: 'Yakin?',
            text: "Data akan dihapus!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e74a3b',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '?delete=' + id;
            }
        });
    }
</script>

<!-- Custom Styles for this page -->
<style>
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
    .btn {
        padding: 12px 25px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 14px;
        transition: all 0.3s;
        border: none;
    }
    .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
    .btn-success { background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%); color: white; }
    .btn-warning { background: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%); color: white; }
    .btn-danger { background: linear-gradient(135deg, #e74a3b 0%, #be2617 100%); color: white; }
    .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
    .action-btn {
        width: 36px;
        height: 36px;
        padding: 0;
        border-radius: 10px;
    }
    .badge-total {
        background: #667eea;
        color: white;
        padding: 10px 20px;
        border-radius: 20px;
    }
    .status-active {
        background: #d4edda;
        color: #155724;
        padding: 6px 12px;
        border-radius: 20px;
    }
    .status-inactive {
        background: #f8d7da;
        color: #721c24;
        padding: 6px 12px;
        border-radius: 20px;
    }
    .inisial-badge {
        background: #667eea;
        color: white;
        padding: 5px 12px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 14px;
    }
</style>

<?php
include '../layouts/footer.php';
?>