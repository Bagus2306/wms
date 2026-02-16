<?php
// ============================================
// INVENTORY/VIEW_ITEM.PHP - Detail Item (Raw/Packaging/Finish)
// ============================================
require_once dirname(__DIR__) . '/config/config.php';

if (!isLoggedIn()) {
    $redirect = (function_exists('base_url')) ? base_url('login.php') : '../login.php';
    header("Location: $redirect");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$type = isset($_GET['type']) ? $_GET['type'] : 'rm';
$id = isset($_GET['id']) ? $_GET['id'] : 0;
$sku = isset($_GET['sku']) ? $_GET['sku'] : '';

switch($type) {
    case 'rm':
        $table = 'rm_items';
        $inbound_table = 'rm_inbound';
        $outbound_table = 'rm_outbound';
        $title = 'Raw Material';
        $category = 'Raw Material';
        break;
    case 'pm':
        $table = 'pm_items';
        $inbound_table = 'pm_inbound';
        $outbound_table = 'pm_outbound';
        $title = 'Packaging Material';
        $category = 'Packaging Material';
        break;
    case 'fg':
        $table = 'fg_items';
        $inbound_table = 'fg_inbound';
        $outbound_table = 'fg_outbound';
        $title = 'Finish Goods';
        $category = 'Finish Goods';
        break;
    default:
        die('Tipe item tidak valid!');
}

try {
    if (!empty($sku)) {
        $query = "SELECT i.*, 
                         COALESCE(SUM(ib.quantity_diterima), 0) as total_masuk,
                         COALESCE(SUM(ob.quantity_keluar), 0) as total_keluar,
                         (COALESCE(SUM(ib.quantity_diterima), 0) - COALESCE(SUM(ob.quantity_keluar), 0)) as current_stock,
                         COUNT(DISTINCT ib.id) as total_inbound,
                         COUNT(DISTINCT ob.id) as total_outbound
                  FROM $table i
                  LEFT JOIN $inbound_table ib ON i.sku = ib.sku
                  LEFT JOIN $outbound_table ob ON i.sku = ob.sku
                  WHERE i.sku = :sku
                  GROUP BY i.id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':sku', $sku);
    } else {
        $query = "SELECT i.*, 
                         COALESCE(SUM(ib.quantity_diterima), 0) as total_masuk,
                         COALESCE(SUM(ob.quantity_keluar), 0) as total_keluar,
                         (COALESCE(SUM(ib.quantity_diterima), 0) - COALESCE(SUM(ob.quantity_keluar), 0)) as current_stock,
                         COUNT(DISTINCT ib.id) as total_inbound,
                         COUNT(DISTINCT ob.id) as total_outbound
                  FROM $table i
                  LEFT JOIN $inbound_table ib ON i.sku = ib.sku
                  LEFT JOIN $outbound_table ob ON i.sku = ob.sku
                  WHERE i.id = :id
                  GROUP BY i.id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
    }
    $stmt->execute();
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$item) die('Item tidak ditemukan!');
} catch (PDOException $e) {
    die("Error database: " . $e->getMessage());
}

// Recent inbound
$inbounds = [];
try {
    $q = $db->prepare("SELECT * FROM $inbound_table WHERE sku = :sku ORDER BY created_at DESC LIMIT 10");
    $q->bindParam(':sku', $item['sku']);
    $q->execute();
    $inbounds = $q->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Recent outbound
$outbounds = [];
try {
    $q = $db->prepare("SELECT * FROM $outbound_table WHERE sku = :sku ORDER BY created_at DESC LIMIT 10");
    $q->bindParam(':sku', $item['sku']);
    $q->execute();
    $outbounds = $q->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Locations (for FG only)
$locations = [];
if ($type == 'fg') {
    try {
        $q = $db->prepare("SELECT * FROM racking_locations WHERE current_item_id IN (SELECT id FROM fg_inbound WHERE sku = :sku) ORDER BY location_code");
        $q->bindParam(':sku', $item['sku']);
        $q->execute();
        $locations = $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
}

// QR Code
$qr_text = $item['sku'] . '|' . $item['nama_barang'];
$qr_code = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($qr_text);

function formatDate($date, $format = 'd/m/Y H:i:s') {
    if ($date && $date != '0000-00-00' && $date != '0000-00-00 00:00:00')
        return date($format, strtotime($date));
    return '-';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Item - <?php echo htmlspecialchars($item['sku']); ?> - WMS System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f8f9fc; padding: 30px; font-family: 'Segoe UI', sans-serif; }
        .container { max-width: 1400px; }
        .card { border-radius: 20px; border: none; box-shadow: 0 5px 20px rgba(0,0,0,0.05); margin-bottom: 30px; overflow: hidden; }
        .card-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 30px; border: none; }
        .card-header h5 { margin: 0; font-weight: 600; }
        .card-body { padding: 30px; }
        .info-table { width: 100%; }
        .info-table td { padding: 12px 15px; border-bottom: 1px solid #f0f0f0; }
        .info-table td:first-child { font-weight: 600; width: 200px; background: #f8f9fc; }
        .qr-img { width: 200px; height: 200px; object-fit: contain; border: 1px solid #e0e0e0; border-radius: 15px; padding: 10px; background: white; transition: 0.3s; cursor: pointer; }
        .qr-img:hover { transform: scale(1.5); box-shadow: 0 5px 20px rgba(0,0,0,0.2); z-index: 1000; }
        .badge-status { padding: 10px 20px; border-radius: 25px; font-size: 14px; font-weight: 600; }
        .stat-card { background: white; border-radius: 15px; padding: 20px; border-left: 5px solid; box-shadow: 0 5px 20px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; color: white; }
        .btn-action { padding: 10px 20px; border-radius: 12px; font-weight: 600; transition: 0.3s; }
        .btn-action:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .table thead th { background: #f8f9fc; color: #555; font-weight: 600; border-bottom: 2px solid #e0e0e0; padding: 12px; }
        .table tbody td { padding: 12px; vertical-align: middle; border-bottom: 1px solid #f0f0f0; }
        .progress { height: 8px; border-radius: 4px; margin-top: 8px; }
        @media print { .no-print { display: none; } .card { box-shadow: none; border: 1px solid #ddd; } .btn-action { display: none; } }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <div><h2 class="mb-1"><i class="bi bi-box"></i> Detail Item - <?php echo htmlspecialchars($item['sku']); ?></h2><p class="text-muted mb-0"><?php echo $title; ?></p></div>
            <div>
                <button onclick="window.print()" class="btn btn-primary btn-action"><i class="bi bi-printer"></i> Print</button>
                <a href="print_item_qr.php?type=<?php echo $type; ?>&id=<?php echo $item['id']; ?>" class="btn btn-warning btn-action" target="_blank"><i class="bi bi-qr-code"></i> Cetak QR</a>
                <a href="<?php echo $type; ?>_items.php?edit=<?php echo $item['id']; ?>" class="btn btn-success btn-action"><i class="bi bi-pencil"></i> Edit</a>
                <a href="<?php echo $type; ?>_items.php" class="btn btn-secondary btn-action"><i class="bi bi-arrow-left"></i> Kembali</a>
            </div>
        </div>
        
        <div class="row">
            <!-- Left Column -->
            <div class="col-lg-4">
                <!-- QR Code Card -->
                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-qr-code"></i> QR Code Item</h5></div>
                    <div class="card-body text-center">
                        <img src="<?php echo $qr_code; ?>" class="qr-img" alt="QR Code" onclick="window.open(this.src, '_blank', 'width=400,height=400')">
                        <div class="mt-3"><span class="fw-bold"><?php echo htmlspecialchars($item['sku']); ?></span><br><small class="text-muted">Klik QR untuk perbesar</small></div>
                        <div class="mt-3"><a href="print_item_qr.php?type=<?php echo $type; ?>&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-primary" target="_blank"><i class="bi bi-printer"></i> Cetak QR</a></div>
                    </div>
                </div>
                
                <!-- Stock Statistics -->
                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-pie-chart"></i> Statistik Stock</h5></div>
                    <div class="card-body">
                        <?php 
                        $stock_status = ($item['current_stock'] <= 0) ? 'danger' : (($item['current_stock'] < $item['reorder_point']) ? 'warning' : 'success');
                        $stock_text = ($item['current_stock'] <= 0) ? 'Habis' : (($item['current_stock'] < $item['reorder_point']) ? 'Menipis' : 'Aman');
                        $stock_percentage = ($item['max_stock'] > 0) ? min(100, ($item['current_stock'] / $item['max_stock']) * 100) : 0;
                        ?>
                        <div class="text-center mb-4">
                            <h1 class="display-4"><?php echo number_format($item['current_stock'], 0, ',', '.'); ?></h1>
                            <span class="badge bg-<?php echo $stock_status; ?> badge-status"><i class="bi bi-<?php echo $item['current_stock'] <= 0 ? 'x-circle' : ($item['current_stock'] < $item['reorder_point'] ? 'exclamation-triangle' : 'check-circle'); ?>"></i> Stock <?php echo $stock_text; ?></span>
                        </div>
                        <div class="mb-3"><div class="d-flex justify-content-between mb-1"><small>Stock vs Max Stock</small><small><?php echo round($stock_percentage,1); ?>%</small></div><div class="progress"><div class="progress-bar bg-<?php echo $stock_status; ?>" style="width: <?php echo $stock_percentage; ?>%"></div></div></div>
                        <table class="table table-sm">
                            <tr><td>Total Masuk:</td><td class="text-end"><strong><?php echo number_format($item['total_masuk'],0,',','.'); ?></strong></td></tr>
                            <tr><td>Total Keluar:</td><td class="text-end"><strong><?php echo number_format($item['total_keluar'],0,',','.'); ?></strong></td></tr>
                            <tr><td>Current Stock:</td><td class="text-end"><strong class="text-<?php echo $stock_status; ?>"><?php echo number_format($item['current_stock'],0,',','.'); ?></strong></td></tr>
                            <tr><td>Min Stock:</td><td class="text-end"><?php echo number_format($item['min_stock']); ?></td></tr>
                            <tr><td>Max Stock:</td><td class="text-end"><?php echo number_format($item['max_stock']); ?></td></tr>
                            <tr><td>Reorder Point:</td><td class="text-end"><?php echo number_format($item['reorder_point']); ?></td></tr>
                            <tr><td>Total Inbound:</td><td class="text-end"><?php echo $item['total_inbound']; ?>x</td></tr>
                            <tr><td>Total Outbound:</td><td class="text-end"><?php echo $item['total_outbound']; ?>x</td></tr>
                        </table>
                    </div>
                </div>
                
                <!-- Locations (FG only) -->
                <?php if($type == 'fg' && !empty($locations)): ?>
                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-grid-3x3"></i> Lokasi Penyimpanan</h5></div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <thead><tr><th>Location</th><th>Type</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach($locations as $l): ?>
                            <tr><td><?php echo $l['location_code']; ?></td><td><?php echo $l['location_type']; ?></td><td><span class="badge bg-<?php echo $l['status']=='Hijau'?'success':'danger'; ?>"><?php echo $l['status']; ?></span></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Right Column -->
            <div class="col-lg-8">
                <!-- Item Info -->
                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-info-circle"></i> Informasi Item</h5></div>
                    <div class="card-body">
                        <table class="info-table">
                            <tr><td>SKU</td><td><span class="fw-bold"><?php echo htmlspecialchars($item['sku']); ?></span></td></tr>
                            <tr><td>Nama Barang</td><td><?php echo htmlspecialchars($item['nama_barang']); ?></td></tr>
                            <tr><td>Kategori</td><td><?php echo $category; ?></td></tr>
                            <tr><td>Min Stock</td><td><?php echo number_format($item['min_stock']); ?></td></tr>
                            <tr><td>Max Stock</td><td><?php echo number_format($item['max_stock']); ?></td></tr>
                            <tr><td>Reorder Point</td><td><?php echo number_format($item['reorder_point']); ?> <?php if($item['current_stock'] < $item['reorder_point'] && $item['current_stock']>0): ?><span class="badge bg-warning ms-2">Perlu Order</span><?php endif; ?></td></tr>
                            <?php if($type=='fg'): ?>
                            <tr><td>Expired Date</td><td><?php echo $item['expired_date'] ? date('d/m/Y',strtotime($item['expired_date'])) : '-'; ?></td></tr>
                            <tr><td>Satuan</td><td><?php echo $item['satuan'] ?: '-'; ?></td></tr>
                            <tr><td>Berat per Pcs (kg)</td><td><?php echo isset($item['berat_kg_per_pcs']) ? number_format($item['berat_kg_per_pcs'],2).' kg' : '-'; ?></td></tr>
                            <?php endif; ?>
                            <tr><td>Status</td><td><?php if($item['is_active']): ?><span class="badge bg-success">Active</span><?php else: ?><span class="badge bg-danger">Inactive</span><?php endif; ?></td></tr>
                            <tr><td>Created At</td><td><?php echo formatDate($item['created_at']); ?></td></tr>
                        </table>
                    </div>
                </div>
                
                <!-- Recent Inbound -->
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-arrow-down-circle"></i> Riwayat Barang Masuk</h5>
                        <a href="<?php echo $type; ?>_inbound.php?sku=<?php echo urlencode($item['sku']); ?>" class="btn btn-sm btn-light" target="_blank">Lihat Semua</a>
                    </div>
                    <div class="card-body">
                        <?php if(count($inbounds)>0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Tanggal</th><th>No Pallet</th><th>Supplier</th><th>Qty</th><th>Checker</th><th>Exp Date</th><th>Action</th></tr></thead>
                                <tbody>
                                <?php foreach($inbounds as $in): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y',strtotime($in['tanggal_terima'])); ?></td>
                                    <td><?php echo $in['no_pallet']; ?></td>
                                    <td><?php echo $in['supplier_name']; ?></td>
                                    <td class="text-end"><?php echo number_format($in['quantity_diterima'],0,',','.'); ?></td>
                                    <td><?php echo $in['inisial_checker']; ?></td>
                                    <td><?php echo date('d/m/Y',strtotime($in['exp_date'])); ?></td>
                                    <td><a href="view_inbound.php?type=<?php echo $type; ?>&id=<?php echo $in['id']; ?>" class="btn btn-sm btn-info" target="_blank"><i class="bi bi-eye"></i></a></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4"><i class="bi bi-inbox" style="font-size:36px;color:#ccc;"></i><p class="text-muted mt-2">Belum ada transaksi barang masuk</p></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Recent Outbound -->
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-arrow-up-circle"></i> Riwayat Barang Keluar</h5>
                        <a href="<?php echo $type; ?>_outbound.php?sku=<?php echo urlencode($item['sku']); ?>" class="btn btn-sm btn-light" target="_blank">Lihat Semua</a>
                    </div>
                    <div class="card-body">
                        <?php if(count($outbounds)>0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Tanggal</th><th>Jam</th><th>No Outbound</th><th>Qty</th><th>Checker</th><th>Keterangan</th><th>Action</th></tr></thead>
                                <tbody>
                                <?php foreach($outbounds as $out): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y',strtotime($out['tanggal_keluar'])); ?></td>
                                    <td><?php echo $out['jam_keluar']; ?></td>
                                    <td><?php echo $out['outbound_number']; ?></td>
                                    <td class="text-end"><?php echo number_format($out['quantity_keluar'],0,',','.'); ?></td>
                                    <td><?php echo $out['inisial_checker']; ?></td>
                                    <td><?php echo $out['keterangan'] ?: '-'; ?></td>
                                    <td><a href="view_outbound.php?type=<?php echo $type; ?>&id=<?php echo $out['id']; ?>" class="btn btn-sm btn-info" target="_blank"><i class="bi bi-eye"></i></a></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4"><i class="bi bi-inbox" style="font-size:36px;color:#ccc;"></i><p class="text-muted mt-2">Belum ada transaksi barang keluar</p></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script><?php if(isset($_GET['print']) && $_GET['print']==1): ?>window.onload=()=>window.print();<?php endif; ?></script>
</body>
</html>