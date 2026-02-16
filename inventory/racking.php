<?php
// ============================================
// INVENTORY/RACKING.PHP - Racking System Finish Goods
// ============================================
require_once dirname(__DIR__) . '/config/config.php';

if (!isLoggedIn()) {
    $redirect = (function_exists('base_url')) ? base_url('login.php') : '../login.php';
    header("Location: $redirect");
    exit();
}

$pageTitle = 'Racking System - Finish Goods';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar.php';

$database = new Database();
$db = $database->getConnection();

// Handle racking assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_racking'])) {
    try {
        $db->beginTransaction();
        
        $location_id = $_POST['location_id'];
        $inbound_id = $_POST['inbound_id'];
        
        // Get location
        $query = "SELECT * FROM racking_locations WHERE id = :id AND status = 'Merah'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $location_id);
        $stmt->execute();
        $location = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$location) {
            throw new Exception("Location tidak tersedia");
        }
        
        // Update location
        $query = "UPDATE racking_locations SET 
                  status = 'Hijau', 
                  current_item_id = (SELECT id FROM fg_inbound WHERE id = :inbound_id),
                  current_inbound_id = :inbound_id
                  WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $location_id);
        $stmt->bindParam(':inbound_id', $inbound_id);
        $stmt->execute();
        
        // Update inbound
        $query = "UPDATE fg_inbound SET 
                  location_id = :location_id,
                  location_code = :location_code
                  WHERE id = :inbound_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':location_id', $location_id);
        $stmt->bindParam(':location_code', $location['location_code']);
        $stmt->bindParam(':inbound_id', $inbound_id);
        $stmt->execute();
        
        logActivity($_SESSION['user_id'], 'Assign Racking', 'racking_locations', $location_id);
        
        $db->commit();
        $success = "Barang berhasil ditempatkan di " . $location['location_code'];
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = $e->getMessage();
    }
}

// Get racking locations summary
$query = "SELECT 
            location_type,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'Hijau' THEN 1 ELSE 0 END) as terisi,
            SUM(CASE WHEN status = 'Merah' THEN 1 ELSE 0 END) as kosong
          FROM racking_locations
          GROUP BY location_type";
$stmt = $db->prepare($query);
$stmt->execute();
$summaries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all racking locations
$query = "SELECT r.*, 
                 i.sku, i.nama_barang, i.no_pallet, i.exp_date, i.kode_produksi,
                 i.quantity_diterima,
                 COALESCE(SUM(o.quantity_keluar), 0) as total_keluar,
                 i.quantity_diterima - COALESCE(SUM(o.quantity_keluar), 0) as stock_tersedia
          FROM racking_locations r
          LEFT JOIN fg_inbound i ON r.current_inbound_id = i.id
          LEFT JOIN fg_outbound o ON i.id = o.inbound_id
          GROUP BY r.id
          ORDER BY r.location_code";
$stmt = $db->prepare($query);
$stmt->execute();
$locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unassigned inbound
$query = "SELECT * FROM fg_inbound 
          WHERE location_id IS NULL AND status = 'Release' 
          ORDER BY created_at";
$stmt = $db->prepare($query);
$stmt->execute();
$unassigned = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="content">
    <div class="navbar-top">
        <h5 class="mb-0">
            <i class="bi bi-grid-3x3 me-2" style="color: #667eea;"></i> Racking Management - Finish Goods
        </h5>
        <div>
            <span class="text-muted me-3">
                <i class="bi bi-calendar"></i> <?php echo date('d F Y'); ?>
            </span>
            <span class="badge bg-primary"><?php echo ucfirst($_SESSION['role']); ?></span>
        </div>
    </div>
    
    <?php if(isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Summary -->
    <div class="row mb-4">
        <?php 
        $total_capacity = 257; // Total kapasitas gudang
        $total_used = 0;
        foreach($summaries as $sum) {
            $total_used += $sum['terisi'];
        }
        ?>
        <div class="col-md-4">
            <div class="stat-card" style="border-left-color: #4e73df;">
                <h6 class="text-muted">Total Kapasitas</h6>
                <h3><?php echo $total_capacity; ?></h3>
                <small>Pallet</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card" style="border-left-color: #1cc88a;">
                <h6 class="text-muted">Terisi</h6>
                <h3><?php echo $total_used; ?></h3>
                <small class="text-success"><?php echo round(($total_used/$total_capacity)*100); ?>%</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card" style="border-left-color: #e74a3b;">
                <h6 class="text-muted">Kosong</h6>
                <h3><?php echo $total_capacity - $total_used; ?></h3>
                <small class="text-danger">Tersedia</small>
            </div>
        </div>
    </div>
    
    <!-- Location Summary by Type -->
    <div class="row mb-4">
        <?php foreach($summaries as $summary): ?>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <h6 class="card-title"><?php echo $summary['location_type']; ?></h6>
                    <div class="d-flex justify-content-between mt-2">
                        <span>Total: <?php echo $summary['total']; ?></span>
                        <span class="text-success">Terisi: <?php echo $summary['terisi']; ?></span>
                        <span class="text-danger">Kosong: <?php echo $summary['kosong']; ?></span>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Unassigned Items -->
    <?php if(count($unassigned) > 0): ?>
    <div class="card mb-4">
        <div class="card-header bg-warning">
            <h5 class="mb-0">Barang Belum Ditempatkan</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No Pallet</th>
                            <th>SKU</th>
                            <th>Nama Barang</th>
                            <th>Quantity</th>
                            <th>Exp Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($unassigned as $item): ?>
                        <tr>
                            <td><?php echo $item['no_pallet']; ?></td>
                            <td><?php echo $item['sku']; ?></td>
                            <td><?php echo $item['nama_barang']; ?></td>
                            <td><?php echo $item['quantity_diterima']; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($item['exp_date'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary" 
                                        onclick="showAssignModal(<?php echo $item['id']; ?>)">
                                    <i class="bi bi-pin-map"></i> Tempatkan
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Racking Grid by Zone -->
    <?php 
    $zones = ['HFD Luar', 'Anteroom', 'HFD Dalam'];
    foreach($zones as $zone): 
    $zone_locations = array_filter($locations, function($loc) use ($zone) {
        return $loc['zone'] == $zone;
    });
    if(count($zone_locations) > 0):
    ?>
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><?php echo $zone; ?></h5>
        </div>
        <div class="card-body">
            <div class="racking-grid">
                <?php foreach($zone_locations as $location): ?>
                <div class="racking-item <?php echo strtolower($location['status']); ?>"
                     onclick="viewLocation(<?php echo $location['id']; ?>)">
                    <div class="location-code"><?php echo $location['location_code']; ?></div>
                    <div class="status-badge badge bg-<?php echo $location['status'] == 'Hijau' ? 'success' : 'danger'; ?>">
                        <?php echo $location['status']; ?>
                    </div>
                    <?php if($location['status'] == 'Hijau'): ?>
                        <div class="mt-2 small">
                            <div><strong><?php echo $location['sku']; ?></strong></div>
                            <div><?php echo substr($location['nama_barang'], 0, 15); ?>...</div>
                            <div>Stock: <?php echo $location['stock_tersedia']; ?></div>
                            <div>Exp: <?php echo date('d/m', strtotime($location['exp_date'])); ?></div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php 
    endif;
    endforeach; 
    ?>
</div>

<!-- Assign Modal -->
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Tempatkan Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="assign_racking" value="1">
                    <input type="hidden" name="inbound_id" id="inbound_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Pilih Lokasi Racking</label>
                        <select class="form-select" name="location_id" required>
                            <option value="">Pilih lokasi</option>
                            <?php foreach($locations as $loc): ?>
                            <?php if($loc['status'] == 'Merah'): ?>
                            <option value="<?php echo $loc['id']; ?>">
                                <?php echo $loc['location_code']; ?> - <?php echo $loc['location_type']; ?>
                            </option>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.racking-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 15px;
    margin-top: 20px;
}
.racking-item {
    background: white;
    border-radius: 10px;
    padding: 15px;
    text-align: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    cursor: pointer;
    transition: all 0.3s;
}
.racking-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}
.racking-item.hijau {
    border: 2px solid #28a745;
    background: #f0fff4;
}
.racking-item.merah {
    border: 2px solid #dc3545;
    background: #fff5f5;
}
.location-code {
    font-size: 14px;
    font-weight: bold;
    color: #333;
    margin-bottom: 10px;
}
.status-badge {
    font-size: 12px;
    padding: 5px 10px;
    border-radius: 15px;
}
.capacity-info {
    font-size: 12px;
    color: #666;
}
.summary-card {
    background: white;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 20px;
    border-left: 5px solid;
}
</style>

<script>
function showAssignModal(inbound_id) {
    document.getElementById('inbound_id').value = inbound_id;
    var modal = new bootstrap.Modal(document.getElementById('assignModal'));
    modal.show();
}

function viewLocation(location_id) {
    // View location details
    alert('Location ID: ' + location_id + ' - Detail view coming soon');
}
</script>

<?php
$scripts = '
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
';
include dirname(__DIR__) . '/layouts/footer.php';
?>