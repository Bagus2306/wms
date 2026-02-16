<?php
// ============================================
// INVENTORY/FG_RELEASE.PHP - Lab Release Finish Goods
// ============================================
require_once dirname(__DIR__) . '/config/config.php';

if (!isSupervisor()) {
    $redirect = (function_exists('base_url')) ? base_url('index.php') : '../index.php';
    header("Location: $redirect");
    exit();
}

$pageTitle = 'Lab Release - WMS System';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar.php';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// Handle release
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $db->beginTransaction();
        
        $inbound_id = $_POST['inbound_id'];
        
        $query = "UPDATE fg_inbound SET 
                  status = 'Release',
                  lab_release_date = NOW(),
                  lab_released_by = :user_id
                  WHERE id = :id AND status = 'Block Stock'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $inbound_id);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Release FG', 'fg_inbound', $inbound_id);
            $db->commit();
            $success = "Barang berhasil di-release";
        }
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = $e->getMessage();
    }
}

// Get blocked stock
$query = "SELECT * FROM fg_inbound 
          WHERE status = 'Block Stock' 
          AND tanggal_terima >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
          ORDER BY created_at";
$stmt = $db->prepare($query);
$stmt->execute();
$blocked_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get released stock
$query = "SELECT * FROM fg_inbound 
          WHERE status = 'Release'
          AND lab_release_date IS NOT NULL
          ORDER BY lab_release_date DESC
          LIMIT 20";
$stmt = $db->prepare($query);
$stmt->execute();
$released_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Content area -->
<div class="content">
    <div class="navbar-top">
        <div>
            <h5 class="mb-0"><i class="bi bi-check-circle me-2" style="color: #667eea;"></i> Lab Release - Finish Goods</h5>
            <p class="text-muted mb-0 mt-1">Manajemen release barang dari laboratorium</p>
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
    
    <!-- Block Stock -->
    <div class="card mb-4">
        <div class="card-header bg-warning">
            <h5 class="mb-0"><i class="bi bi-clock"></i> Block Stock (Menunggu Release Lab)</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>No Pallet</th>
                            <th>SKU</th>
                            <th>Nama Barang</th>
                            <th>Quantity</th>
                            <th>Tanggal Terima</th>
                            <th>Waktu</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($blocked_items) > 0): ?>
                            <?php foreach($blocked_items as $item): ?>
                            <tr>
                                <td><span class="fw-bold"><?php echo $item['no_pallet']; ?></span></td>
                                <td><?php echo $item['sku']; ?></td>
                                <td><?php echo $item['nama_barang']; ?></td>
                                <td class="text-end"><?php echo number_format($item['quantity_diterima']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($item['tanggal_terima'])); ?></td>
                                <td>
                                    <?php 
                                    $hours = round((time() - strtotime($item['created_at'])) / 3600);
                                    echo $hours . " jam yang lalu";
                                    ?>
                                </td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="inbound_id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" class="btn btn-success btn-sm">
                                            <i class="bi bi-check-circle"></i> Release
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <i class="bi bi-check-circle text-success" style="font-size: 24px;"></i>
                                    <p class="mt-2 mb-0">Tidak ada barang yang menunggu release</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Released Stock -->
    <div class="card">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0"><i class="bi bi-check-circle"></i> Released Stock</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>No Pallet</th>
                            <th>SKU</th>
                            <th>Nama Barang</th>
                            <th>Quantity</th>
                            <th>Release Date</th>
                            <th>Released By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($released_items) > 0): ?>
                            <?php foreach($released_items as $item): ?>
                            <tr>
                                <td><span class="fw-bold"><?php echo $item['no_pallet']; ?></span></td>
                                <td><?php echo $item['sku']; ?></td>
                                <td><?php echo $item['nama_barang']; ?></td>
                                <td class="text-end"><?php echo number_format($item['quantity_diterima']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($item['lab_release_date'])); ?></td>
                                <td><?php echo $item['lab_released_by']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="bi bi-inbox" style="font-size: 24px;"></i>
                                    <p class="mt-2 mb-0">Belum ada barang yang di-release</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
$scripts = '
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
';
include dirname(__DIR__) . '/layouts/footer.php';
?>