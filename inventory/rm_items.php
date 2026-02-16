<?php
// ============================================
// INVENTORY/RM_ITEMS.PHP - Master Item Raw Material (dengan satuan kg untuk min/max/reorder)
// ============================================
ob_start();

require_once dirname(__DIR__) . '/config/config.php';

if (!isChecker()) {
    $redirect = (function_exists('base_url')) ? base_url('index.php') : '../index.php';
    header("Location: $redirect");
    exit();
}

$pageTitle = 'Master Item - Raw Material - WMS System';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// ============================================
// HANDLE DELETE ITEM
// ============================================
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];
        $stmt = $db->prepare("SELECT COUNT(*) FROM rm_inbound WHERE sku = (SELECT sku FROM rm_items WHERE id = :id)");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            $stmt = $db->prepare("UPDATE rm_items SET is_active = 0 WHERE id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            logActivity($_SESSION['user_id'], 'Deactivate RM Item', 'rm_items', $id);
            $success = "Item berhasil dinonaktifkan!";
        } else {
            $stmt = $db->prepare("DELETE FROM rm_items WHERE id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            logActivity($_SESSION['user_id'], 'Delete RM Item', 'rm_items', $id);
            $success = "Item berhasil dihapus!";
        }
        header("Location: rm_items.php?success=deleted");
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
        $stmt = $db->prepare("UPDATE rm_items SET is_active = :status WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':status', $new);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Toggle RM Item Status', 'rm_items', $id);
            $success = "Status item berhasil diubah!";
        }
        header("Location: rm_items.php?success=toggled");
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
    $stmt = $db->prepare("SELECT * FROM rm_items WHERE id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ============================================
// HANDLE UPDATE ITEM
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    try {
        $id = $_POST['id'];
        $sku = $_POST['sku']; // read-only
        $nama = $_POST['nama_barang'];
        $category = $_POST['category'];
        $min = $_POST['min_stock'];
        $max = $_POST['max_stock'];
        $rop = $_POST['reorder_point'];

        $stmt = $db->prepare("UPDATE rm_items SET nama_barang=:nama, category=:category, min_stock=:min, max_stock=:max, reorder_point=:rop WHERE id=:id");
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':nama', $nama);
        $stmt->bindParam(':category', $category);
        $stmt->bindParam(':min', $min);
        $stmt->bindParam(':max', $max);
        $stmt->bindParam(':rop', $rop);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Update RM Item', 'rm_items', $id);
            $success = "Item berhasil diupdate!";
            header("Location: rm_items.php?success=updated");
            exit();
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE ADD ITEM
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_item'])) {
    try {
        $sku = $_POST['sku'];
        $nama = $_POST['nama_barang'];
        $category = $_POST['category'];
        $min = $_POST['min_stock'];
        $max = $_POST['max_stock'];
        $rop = $_POST['reorder_point'];

        // Cek duplikasi SKU
        $stmt = $db->prepare("SELECT COUNT(*) FROM rm_items WHERE sku = :sku");
        $stmt->bindParam(':sku', $sku);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            $error = "SKU sudah digunakan!";
        } else {
            $stmt = $db->prepare("INSERT INTO rm_items (sku, nama_barang, category, min_stock, max_stock, reorder_point, created_by) VALUES (:sku, :nama, :category, :min, :max, :rop, :user)");
            $stmt->bindParam(':sku', $sku);
            $stmt->bindParam(':nama', $nama);
            $stmt->bindParam(':category', $category);
            $stmt->bindParam(':min', $min);
            $stmt->bindParam(':max', $max);
            $stmt->bindParam(':rop', $rop);
            $stmt->bindParam(':user', $_SESSION['user_id']);
            if ($stmt->execute()) {
                $item_id = $db->lastInsertId();
                logActivity($_SESSION['user_id'], 'Add RM Item', 'rm_items', $item_id);
                $success = "Item berhasil ditambahkan!";
                header("Location: rm_items.php?success=added");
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
    $items = $db->query("SELECT * FROM rm_items ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    $filename = "raw_material_items_" . date('Ymd_His') . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($output, ['SKU','Nama Barang','Category','Min Stock (kg)','Max Stock (kg)','Reorder Point (kg)','Current Stock (kg)','Status','Created At','Created By']);
    foreach ($items as $i) {
        fputcsv($output, [
            $i['sku'],
            $i['nama_barang'],
            $i['category'] ?? 'Raw Material',
            number_format($i['min_stock'], 2, '.', ''),
            number_format($i['max_stock'], 2, '.', ''),
            number_format($i['reorder_point'], 2, '.', ''),
            number_format($i['current_stock'] ?? 0, 2, '.', ''),
            $i['is_active'] ? 'Active' : 'Inactive',
            date('d/m/Y H:i', strtotime($i['created_at'])),
            $i['created_by']
        ]);
    }
    fclose($output);
    exit();
}

// ============================================
// HANDLE PRINT QR (SATU ITEM)
// ============================================
if (isset($_GET['print_qr'])) {
    $id = $_GET['print_qr'];
    header("Location: print_item_qr.php?type=rm&id=" . $id);
    exit();
}

// ============================================
// HANDLE PRINT ALL QR
// ============================================
if (isset($_GET['print_all_qr'])) {
    header("Location: print_all_items_qr.php?type=rm");
    exit();
}

// ============================================
// GET ALL ITEMS WITH STOCK INFO
// ============================================
$query = "SELECT i.*, 
                 COALESCE(SUM(ib.quantity_diterima), 0) as total_masuk,
                 COALESCE(SUM(ob.quantity_keluar), 0) as total_keluar,
                 (COALESCE(SUM(ib.quantity_diterima), 0) - COALESCE(SUM(ob.quantity_keluar), 0)) as current_stock,
                 COUNT(DISTINCT ib.id) as total_inbound,
                 COUNT(DISTINCT ob.id) as total_outbound
          FROM rm_items i
          LEFT JOIN rm_inbound ib ON i.sku = ib.sku
          LEFT JOIN rm_outbound ob ON i.sku = ob.sku
          GROUP BY i.id
          ORDER BY i.created_at DESC";
$items = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// SUCCESS MESSAGES
// ============================================
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'added': $success = "Item berhasil ditambahkan!"; break;
        case 'updated': $success = "Item berhasil diupdate!"; break;
        case 'deleted': $success = "Item berhasil dihapus!"; break;
        case 'toggled': $success = "Status item berhasil diubah!"; break;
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
            <h5 class="mb-0"><i class="bi bi-database me-2" style="color: #667eea;"></i> Master Item - Raw Material</h5>
            <p class="text-muted mb-0 mt-1">Manajemen data item raw material (satuan kg untuk stok)</p>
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
                    <div class="stat-icon" style="background: #4e73df;">
                        <i class="bi bi-box"></i>
                    </div>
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
                    <div class="stat-icon" style="background: #1cc88a;">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="border-left-color: #f6c23e;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Need Reorder</p>
                        <h3 class="mb-0">
                            <?php 
                            $reorder = array_filter($items, function($item) { 
                                return $item['current_stock'] < $item['reorder_point']; 
                            });
                            echo count($reorder);
                            ?>
                        </h3>
                    </div>
                    <div class="stat-icon" style="background: #f6c23e;">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="border-left-color: #e74a3b;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Out of Stock</p>
                        <h3 class="mb-0">
                            <?php 
                            $outofstock = array_filter($items, function($item) { 
                                return $item['current_stock'] <= 0; 
                            });
                            echo count($outofstock);
                            ?>
                        </h3>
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
            <?php echo $edit_data ? 'Edit Item' : 'Tambah Item Baru'; ?>
        </h5>
        
        <form method="POST" action="">
            <?php if($edit_data): ?>
                <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">SKU <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="sku" 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['sku']) : ''; ?>" 
                           placeholder="Contoh: RM001" 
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
                    <label class="form-label">Category</label>
                    <input type="text" class="form-control" name="category" 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['category']) : 'Raw Material'; ?>" 
                           placeholder="Raw Material">
                </div>
                
                <!-- Min Stock (kg) -->
                <div class="col-md-2 mb-3">
                    <label class="form-label">Min Stock (kg)</label>
                    <input type="number" class="form-control" name="min_stock" 
                           value="<?php echo $edit_data ? number_format($edit_data['min_stock'], 2, '.', '') : '10.00'; ?>" 
                           step="0.01" min="0">
                </div>
                
                <!-- Max Stock (kg) -->
                <div class="col-md-2 mb-3">
                    <label class="form-label">Max Stock (kg)</label>
                    <input type="number" class="form-control" name="max_stock" 
                           value="<?php echo $edit_data ? number_format($edit_data['max_stock'], 2, '.', '') : '1000.00'; ?>" 
                           step="0.01" min="0">
                </div>
                
                <!-- Reorder Point (kg) -->
                <div class="col-md-2 mb-3">
                    <label class="form-label">Reorder Point (kg)</label>
                    <input type="number" class="form-control" name="reorder_point" 
                           value="<?php echo $edit_data ? number_format($edit_data['reorder_point'], 2, '.', '') : '50.00'; ?>" 
                           step="0.01" min="0">
                </div>
                
                <div class="col-12 mt-3">
                    <?php if($edit_data): ?>
                        <button type="submit" name="update" class="btn btn-success">
                            <i class="bi bi-check-circle me-2"></i> Update Item
                        </button>
                        <a href="rm_items.php" class="btn btn-secondary ms-2">
                            <i class="bi bi-x-circle me-2"></i> Batal
                        </a>
                    <?php else: ?>
                        <button type="submit" name="add_item" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i> Tambah Item
                        </button>
                        <button type="reset" class="btn btn-outline-secondary ms-2">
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
        <a href="?print_all_qr=1" class="btn btn-info" target="_blank">
            <i class="bi bi-printer"></i> Cetak Semua QR
        </a>
        <button onclick="window.print()" class="btn btn-secondary">
            <i class="bi bi-printer-fill"></i> Print Halaman
        </button>
        <a href="rm_items.php" class="btn btn-primary">
            <i class="bi bi-arrow-clockwise"></i> Refresh
        </a>
    </div>
    
    <!-- Table List -->
    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">
                <i class="bi bi-list-ul me-2" style="color: #667eea;"></i>
                Daftar Item Raw Material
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
                        <th>Category</th>
                        <th>Min Stock (kg)</th>
                        <th>Max Stock (kg)</th>
                        <th>Reorder Point (kg)</th>
                        <th>Current Stock (kg)</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th width="200">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($items) > 0): ?>
                        <?php $no = 1; ?>
                        <?php foreach($items as $item): ?>
                        <?php 
                            $stock_class = '';
                            if ($item['current_stock'] <= 0) {
                                $stock_class = 'danger';
                            } elseif ($item['current_stock'] < $item['reorder_point']) {
                                $stock_class = 'warning';
                            } else {
                                $stock_class = 'success';
                            }
                        ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td>
                                <span class="fw-bold"><?php echo htmlspecialchars($item['sku']); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($item['nama_barang']); ?></td>
                            <td><?php echo htmlspecialchars($item['category'] ?? 'Raw Material'); ?></td>
                            <td class="text-end"><?php echo number_format($item['min_stock'], 2, ',', '.'); ?></td>
                            <td class="text-end"><?php echo number_format($item['max_stock'], 2, ',', '.'); ?></td>
                            <td class="text-end"><?php echo number_format($item['reorder_point'], 2, ',', '.'); ?></td>
                            <td class="text-end">
                                <span class="badge bg-<?php echo $stock_class; ?> p-2">
                                    <?php echo number_format($item['current_stock'], 2, ',', '.'); ?> kg
                                </span>
                            </td>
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
                                    <a href="../view_item.php?type=rm&id=<?php echo $item['id']; ?>" 
                                       class="btn btn-sm btn-info action-btn" 
                                       title="View Detail"
                                       target="_blank">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    
                                    <a href="?edit=<?php echo $item['id']; ?>" 
                                       class="btn btn-sm btn-success action-btn" 
                                       title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    
                                    <a href="print_item_qr.php?type=rm&id=<?php echo $item['id']; ?>" 
                                       class="btn btn-sm btn-warning action-btn" 
                                       title="Print QR Code"
                                       target="_blank">
                                        <i class="bi bi-qr-code"></i>
                                    </a>
                                    
                                    <a href="?toggle=<?php echo $item['id']; ?>&status=<?php echo $item['is_active']; ?>" 
                                       class="btn btn-sm btn-secondary action-btn" 
                                       title="<?php echo $item['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>"
                                       onclick="return confirm('<?php echo $item['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?> item ini?')">
                                        <i class="bi bi-<?php echo $item['is_active'] ? 'pause-circle' : 'play-circle'; ?>"></i>
                                    </a>
                                    
                                    <?php if($item['total_inbound'] == 0): ?>
                                        <a href="?delete=<?php echo $item['id']; ?>" 
                                           class="btn btn-sm btn-danger action-btn" 
                                           title="Hapus"
                                           onclick="return confirm('Yakin ingin menghapus item ini?')">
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
                            <td colspan="11" class="text-center py-5">
                                <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                                <h6 class="mt-3">Belum ada data item</h6>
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
$(document).ready(function() {
    $('#itemsTable').DataTable({
        pageLength: 25,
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
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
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