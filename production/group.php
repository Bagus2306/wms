<?php
// ============================================
// PRODUCTION/GROUP.PHP - Manajemen Group Produksi
// ============================================

require_once '../config/config.php';

if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// ============================================
// CEK DAN PERBAIKI STRUKTUR TABEL PRODUCTION_GROUPS
// ============================================
try {
    // Cek apakah tabel production_groups sudah ada
    $result = $db->query("SHOW TABLES LIKE 'production_groups'");
    if ($result->rowCount() == 0) {
        // Buat tabel production_groups dengan struktur lengkap
        $sql = "CREATE TABLE `production_groups` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `kode_group` varchar(10) NOT NULL,
            `nama_group` varchar(50) NOT NULL,
            `is_active` tinyint(1) DEFAULT 1,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `created_by` int(11) DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `kode_group` (`kode_group`),
            KEY `created_by` (`created_by`),
            CONSTRAINT `production_groups_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $db->exec($sql);
    } else {
        // Tabel sudah ada, cek dan tambahkan kolom yang mungkin hilang
        $required_columns = [
            'kode_group' => "ALTER TABLE production_groups ADD COLUMN kode_group varchar(10) NOT NULL FIRST",
            'nama_group' => "ALTER TABLE production_groups ADD COLUMN nama_group varchar(50) NOT NULL AFTER kode_group",
            'is_active' => "ALTER TABLE production_groups ADD COLUMN is_active tinyint(1) DEFAULT 1 AFTER nama_group",
            'created_at' => "ALTER TABLE production_groups ADD COLUMN created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER is_active",
            'created_by' => "ALTER TABLE production_groups ADD COLUMN created_by int(11) DEFAULT NULL AFTER created_at"
        ];
        
        foreach ($required_columns as $column => $alter_sql) {
            $check = $db->query("SHOW COLUMNS FROM production_groups LIKE '$column'");
            if ($check->rowCount() == 0) {
                $db->exec($alter_sql);
            }
        }
        
        // Tambahkan unique constraints jika belum ada
        try {
            $db->exec("ALTER TABLE production_groups ADD UNIQUE INDEX kode_group (kode_group)");
        } catch (PDOException $e) {
            // Abaikan jika duplicate key atau sudah ada
        }
        
        // Tambahkan foreign key jika kolom created_by sudah ada dan tabel users ada
        try {
            $db->exec("ALTER TABLE production_groups ADD CONSTRAINT production_groups_ibfk_1 FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL");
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
        
        // Cek apakah grup digunakan di tabel terkait (misal bpb) sebelum hapus
        $query = "SELECT COUNT(*) as total FROM bpb WHERE kode_group = (SELECT kode_group FROM production_groups WHERE id = :id)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total'] > 0) {
            $query = "UPDATE production_groups SET is_active = 0 WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                logActivity($_SESSION['user_id'], 'Deactivate Production Group', 'production_groups', $id);
                $success = "Grup berhasil dinonaktifkan!";
            }
        } else {
            $query = "DELETE FROM production_groups WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                logActivity($_SESSION['user_id'], 'Delete Production Group', 'production_groups', $id);
                $success = "Grup berhasil dihapus!";
            }
        }
        
        header("Location: group.php?success=deleted");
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
        
        $query = "UPDATE production_groups SET is_active = :status WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':status', $new_status);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Toggle Production Group Status', 'production_groups', $id);
            $success = "Status grup berhasil diubah!";
        }
        
        header("Location: group.php?success=toggled");
        exit();
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// HANDLE EDIT - GET DATA
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $query = "SELECT * FROM production_groups WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// HANDLE UPDATE
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    try {
        $id = $_POST['id'];
        $kode_group = strtoupper($_POST['kode_group']);
        $nama_group = $_POST['nama_group'];
        
        $query = "UPDATE production_groups SET 
                  kode_group = :kode_group,
                  nama_group = :nama_group
                  WHERE id = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':kode_group', $kode_group);
        $stmt->bindParam(':nama_group', $nama_group);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Update Production Group', 'production_groups', $id);
            $success = "Data grup berhasil diupdate!";
            header("Location: group.php?success=updated");
            exit();
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// HANDLE ADD
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    try {
        $kode_group = strtoupper($_POST['kode_group']);
        $nama_group = $_POST['nama_group'];
        
        $query = "SELECT COUNT(*) as total FROM production_groups WHERE kode_group = :kode_group";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':kode_group', $kode_group);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total'] > 0) {
            $error = "Kode Group sudah digunakan!";
        } else {
            $query = "INSERT INTO production_groups (kode_group, nama_group, created_by) 
                      VALUES (:kode_group, :nama_group, :created_by)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':kode_group', $kode_group);
            $stmt->bindParam(':nama_group', $nama_group);
            $stmt->bindParam(':created_by', $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $item_id = $db->lastInsertId();
                logActivity($_SESSION['user_id'], 'Add Production Group', 'production_groups', $item_id);
                $success = "Grup berhasil ditambahkan!";
                header("Location: group.php?success=added");
                exit();
            }
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// GET ALL DATA
$query = "SELECT g.*, creator.username as created_by_username
          FROM production_groups g
          LEFT JOIN users creator ON g.created_by = creator.id
          ORDER BY g.created_at DESC";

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
$pageTitle = 'Group Produksi - WMS System';

// Include header and sidebar
include '../layouts/header.php';
include '../layouts/sidebar.php';
?>

<!-- Content area -->
<div class="content">
    <div class="navbar-top">
        <h5 class="mb-0">
            <i class="bi bi-people me-2" style="color: #667eea;"></i> Manajemen Group Produksi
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
                        <p class="text-muted mb-1">Total Group</p>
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
        <h5 class="mb-4"><?php echo isset($edit_data) ? 'Edit Group' : 'Tambah Group Baru'; ?></h5>
        <form method="POST">
            <?php if (isset($edit_data)): ?>
                <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
            <?php endif; ?>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Kode Group</label>
                    <?php if (isset($edit_data)): ?>
                        <input type="text" class="form-control" value="<?php echo $edit_data['kode_group']; ?>" readonly>
                        <input type="hidden" name="kode_group" value="<?php echo $edit_data['kode_group']; ?>">
                    <?php else: ?>
                        <input type="text" class="form-control" name="kode_group" placeholder="Contoh: A, B, C, D" style="text-transform: uppercase;" maxlength="10" required>
                        <small class="text-muted">Gunakan huruf kapital, contoh: A, B, C, D</small>
                    <?php endif; ?>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nama Group</label>
                    <input type="text" class="form-control" name="nama_group" value="<?php echo isset($edit_data) ? $edit_data['nama_group'] : ''; ?>" placeholder="Contoh: Group A" required>
                </div>
                <div class="col-12 mt-3">
                    <?php if (isset($edit_data)): ?>
                        <button type="submit" name="update" class="btn btn-success">Update</button>
                        <a href="group.php" class="btn btn-secondary">Batal</a>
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
            <h5 class="mb-0">Daftar Group Produksi</h5>
            <span class="badge-total">Total: <?php echo count($items); ?> Data</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover" id="dataTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Group</th>
                        <th>Nama Group</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><strong><?php echo $item['kode_group']; ?></strong></td>
                        <td><?php echo $item['nama_group']; ?></td>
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