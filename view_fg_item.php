<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$id = isset($_GET['id']) ? $_GET['id'] : 0;
$sku = isset($_GET['sku']) ? $_GET['sku'] : '';

// Get item data
if (!empty($sku)) {
    $query = "SELECT i.*, 
                     creator.username as created_by_username,
                     COALESCE(SUM(ib.quantity_diterima), 0) as total_masuk,
                     COALESCE(SUM(ob.quantity_keluar), 0) as total_keluar,
                     (COALESCE(SUM(ib.quantity_diterima), 0) - COALESCE(SUM(ob.quantity_keluar), 0)) as current_stock
              FROM fg_items i
              LEFT JOIN fg_inbound ib ON i.sku = ib.sku
              LEFT JOIN fg_outbound ob ON i.sku = ob.sku
              LEFT JOIN users creator ON i.created_by = creator.id
              WHERE i.sku = :sku
              GROUP BY i.id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':sku', $sku);
} else {
    $query = "SELECT i.*, 
                     creator.username as created_by_username,
                     COALESCE(SUM(ib.quantity_diterima), 0) as total_masuk,
                     COALESCE(SUM(ob.quantity_keluar), 0) as total_keluar,
                     (COALESCE(SUM(ib.quantity_diterima), 0) - COALESCE(SUM(ob.quantity_keluar), 0)) as current_stock
              FROM fg_items i
              LEFT JOIN fg_inbound ib ON i.sku = ib.sku
              LEFT JOIN fg_outbound ob ON i.sku = ob.sku
              LEFT JOIN users creator ON i.created_by = creator.id
              WHERE i.id = :id
              GROUP BY i.id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
}

$stmt->execute();
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    die('Item tidak ditemukan!');
}

// Get recent inbound
$query = "SELECT * FROM fg_inbound WHERE sku = :sku ORDER BY created_at DESC LIMIT 10";
$stmt = $db->prepare($query);
$stmt->bindParam(':sku', $item['sku']);
$stmt->execute();
$inbounds = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent outbound
$query = "SELECT * FROM fg_outbound WHERE sku = :sku ORDER BY created_at DESC LIMIT 10";
$stmt = $db->prepare($query);
$stmt->bindParam(':sku', $item['sku']);
$stmt->execute();
$outbounds = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get racking locations
$query = "SELECT * FROM racking_locations 
          WHERE current_item_id IN (SELECT id FROM fg_inbound WHERE sku = :sku)
          ORDER BY location_code";
$stmt = $db->prepare($query);
$stmt->bindParam(':sku', $item['sku']);
$stmt->execute();
$locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Item - <?php echo $item['sku']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fc;
            padding: 30px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .container {
            max-width: 1200px;
        }
        
        .card {
            border-radius: 20px;
            border: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            border: none;
        }
        
        .card-header h5 {
            margin: 0;
            font-weight: 600;
        }
        
        .card-body {
            padding: 30px;
        }
        
        .info-table {
            width: 100%;
        }
        
        .info-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .info-table td:first-child {
            font-weight: 600;
            width: 200px;
            background: #f8f9fc;
        }
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 600;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .jenis-badge {
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 600;
            color: white;
        }
        
        .jenis-chiller { background: #36b9cc; }
        .jenis-frozen { background: #4e73df; }
        
        .expired-badge {
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 600;
        }
        
        .expired-6 { background: #f6c23e; color: #333; }
        .expired-12 { background: #1cc88a; color: white; }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            border-left: 5px solid;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            height: 100%;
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
        
        .total-gramasi {
            font-size: 24px;
            font-weight: 700;
            color: #667eea;
        }
        
        .btn-action {
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        @media print {
            .no-print {
                display: none;
            }
            .card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <div>
                <h2 class="mb-1"><i class="bi bi-box"></i> Detail Finish Goods</h2>
                <p class="text-muted mb-0">Informasi lengkap item finish goods</p>
            </div>
            <div>
                <a href="fg_items.php" class="btn btn-secondary btn-action">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
                <a href="fg_items.php?edit=<?php echo $item['id']; ?>" class="btn btn-warning btn-action">
                    <i class="bi bi-pencil"></i> Edit
                </a>
                <button onclick="window.print()" class="btn btn-primary btn-action">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>
        
        <div class="row">
            <!-- Left Column - Item Info -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informasi Item</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <span class="total-gramasi"><?php echo number_format($item['total_gramasi']); ?> g</span>
                            <p class="text-muted mb-0">Total Gramasi per Pack</p>
                        </div>
                        
                        <table class="info-table">
                            <tr>
                                <td>SKU</td>
                                <td><strong><?php echo $item['sku']; ?></strong></td>
                            </tr>
                            <tr>
                                <td>Nama Barang</td>
                                <td><?php echo $item['nama_barang']; ?></td>
                            </tr>
                            <tr>
                                <td>Satuan Pack</td>
                                <td><?php echo $item['satuan']; ?></td>
                            </tr>
                            <tr>
                                <td>Gramasi per Pack</td>
                                <td><?php echo number_format($item['gramasi_per_pack']); ?> gram</td>
                            </tr>
                            <tr>
                                <td>Jenis Barang</td>
                                <td>
                                    <span class="jenis-badge jenis-<?php echo strtolower($item['jenis_barang']); ?>">
                                        <?php echo $item['jenis_barang']; ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td>Expired</td>
                                <td>
                                    <span class="expired-badge expired-<?php echo $item['expired_month']; ?>">
                                        <?php echo $item['expired_month']; ?> Bulan
                                    </span>
                                    <br>
                                    <small class="text-muted"><?php echo date('d/m/Y', strtotime($item['expired_date'])); ?></small>
                                </td>
                            </tr>
                            <tr>
                                <td>Min Stock</td>
                                <td><?php echo $item['min_stock']; ?> <?php echo $item['satuan']; ?></td>
                            </tr>
                            <tr>
                                <td>Max Stock</td>
                                <td><?php echo $item['max_stock']; ?> <?php echo $item['satuan']; ?></td>
                            </tr>
                            <tr>
                                <td>Status</td>
                                <td>
                                    <?php if($item['is_active']): ?>
                                        <span class="status-badge status-active">
                                            <i class="bi bi-check-circle"></i> Aktif
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-inactive">
                                            <i class="bi bi-x-circle"></i> Non-Aktif
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td>Created At</td>
                                <td><?php echo date('d/m/Y H:i:s', strtotime($item['created_at'])); ?></td>
                            </tr>
                            <tr>
                                <td>Created By</td>
                                <td><?php echo $item['created_by_username'] ?: '-'; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Right Column - Statistics & Transactions -->
            <div class="col-md-8">
                <!-- Stock Statistics -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="stat-card" style="border-left-color: #4e73df;">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <p class="text-muted mb-1">Current Stock</p>
                                    <h3 class="mb-0"><?php echo number_format($item['current_stock']); ?></h3>
                                    <small class="text-muted"><?php echo $item['satuan']; ?></small>
                                </div>
                                <div class="stat-icon" style="background: #4e73df;">
                                    <i class="bi bi-box"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="stat-card" style="border-left-color: #1cc88a;">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <p class="text-muted mb-1">Total Transaksi</p>
                                    <h3 class="mb-0"><?php echo $item['total_masuk'] + $item['total_keluar']; ?></h3>
                                    <small class="text-muted">
                                        In: <?php echo $item['total_inbound']; ?> | Out: <?php echo $item['total_outbound']; ?>
                                    </small>
                                </div>
                                <div class="stat-icon" style="background: #1cc88a;">
                                    <i class="bi bi-arrow-left-right"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 mt-3">
                        <div class="stat-card" style="border-left-color: #f6c23e;">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <p class="text-muted mb-1">Total Masuk</p>
                                    <h3 class="mb-0"><?php echo number_format($item['total_masuk']); ?></h3>
                                    <small class="text-muted"><?php echo $item['satuan']; ?></small>
                                </div>
                                <div class="stat-icon" style="background: #f6c23e;">
                                    <i class="bi bi-arrow-down-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 mt-3">
                        <div class="stat-card" style="border-left-color: #e74a3b;">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <p class="text-muted mb-1">Total Keluar</p>
                                    <h3 class="mb-0"><?php echo number_format($item['total_keluar']); ?></h3>
                                    <small class="text-muted"><?php echo $item['satuan']; ?></small>
                                </div>
                                <div class="stat-icon" style="background: #e74a3b;">
                                    <i class="bi bi-arrow-up-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Racking Locations -->
                <?php if(count($locations) > 0): ?>
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-grid-3x3"></i> Lokasi Penyimpanan</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Location Code</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($locations as $loc): ?>
                                    <tr>
                                        <td><?php echo $loc['location_code']; ?></td>
                                        <td><?php echo $loc['location_type']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $loc['status'] == 'Hijau' ? 'success' : 'danger'; ?>">
                                                <?php echo $loc['status']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Recent Inbound -->
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-arrow-down-circle"></i> Barang Masuk Terakhir</h5>
                        <a href="fg_inbound.php?sku=<?php echo urlencode($item['sku']); ?>" class="btn btn-sm btn-light">Lihat Semua</a>
                    </div>
                    <div class="card-body">
                        <?php if(count($inbounds) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>No Pallet</th>
                                        <th>Qty</th>
                                        <th>Exp Date</th>
                                        <th>Checker</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($inbounds as $in): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($in['tanggal_terima'])); ?></td>
                                        <td><?php echo $in['no_pallet']; ?></td>
                                        <td class="text-end"><?php echo number_format($in['quantity_diterima']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($in['exp_date'])); ?></td>
                                        <td><?php echo $in['inisial_checker']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-muted text-center mb-0">Belum ada transaksi barang masuk</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Recent Outbound -->
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-arrow-up-circle"></i> Barang Keluar Terakhir</h5>
                        <a href="fg_outbound.php?sku=<?php echo urlencode($item['sku']); ?>" class="btn btn-sm btn-light">Lihat Semua</a>
                    </div>
                    <div class="card-body">
                        <?php if(count($outbounds) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Jam</th>
                                        <th>No Outbound</th>
                                        <th>Qty</th>
                                        <th>Checker</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($outbounds as $out): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($out['tanggal_keluar'])); ?></td>
                                        <td><?php echo $out['jam_keluar']; ?></td>
                                        <td><?php echo $out['outbound_number']; ?></td>
                                        <td class="text-end"><?php echo number_format($out['quantity_keluar']); ?></td>
                                        <td><?php echo $out['inisial_checker']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-muted text-center mb-0">Belum ada transaksi barang keluar</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>