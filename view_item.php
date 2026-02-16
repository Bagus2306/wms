<?php
// ============================================
// VIEW_ITEM.PHP - Detail Item (Raw Material)
// ============================================
require_once 'config/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$type = isset($_GET['type']) ? $_GET['type'] : 'rm';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($type != 'rm' || $id == 0) {
    die("Parameter tidak valid.");
}

// Ambil data item dari rm_items
$query = "SELECT i.*, 
                 COALESCE(SUM(ib.quantity_diterima), 0) as total_masuk,
                 COALESCE(SUM(ob.quantity_keluar), 0) as total_keluar,
                 (COALESCE(SUM(ib.quantity_diterima), 0) - COALESCE(SUM(ob.quantity_keluar), 0)) as current_stock,
                 COUNT(DISTINCT ib.id) as total_inbound,
                 COUNT(DISTINCT ob.id) as total_outbound
          FROM rm_items i
          LEFT JOIN rm_inbound ib ON i.sku = ib.sku
          LEFT JOIN rm_outbound ob ON i.sku = ob.sku
          WHERE i.id = :id
          GROUP BY i.id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    die("Item tidak ditemukan.");
}

// Ambil riwayat inbound
$query = "SELECT * FROM rm_inbound WHERE sku = :sku ORDER BY created_at DESC LIMIT 10";
$stmt = $db->prepare($query);
$stmt->bindParam(':sku', $item['sku']);
$stmt->execute();
$inbounds = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil riwayat outbound
$query = "SELECT * FROM rm_outbound WHERE sku = :sku ORDER BY created_at DESC LIMIT 10";
$stmt = $db->prepare($query);
$stmt->bindParam(':sku', $item['sku']);
$stmt->execute();
$outbounds = $stmt->fetchAll(PDO::FETCH_ASSOC);

// QR Code
$qr_text = $item['sku'] . '|' . $item['nama_barang'];
$qr_code = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($qr_text);

function formatNumber($num, $decimals = 2) {
    return number_format($num, $decimals, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Item - <?php echo htmlspecialchars($item['sku']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f8f9fc; padding: 30px; font-family: 'Segoe UI', sans-serif; }
        .card { border-radius: 20px; border: none; box-shadow: 0 5px 20px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .card-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 20px 20px 0 0; padding: 20px 30px; }
        .info-table td { padding: 12px 15px; border-bottom: 1px solid #f0f0f0; }
        .info-table td:first-child { font-weight: 600; width: 200px; background: #f8f9fc; }
        .qr-img { width: 200px; height: 200px; object-fit: contain; border: 1px solid #e0e0e0; border-radius: 15px; padding: 10px; background: white; cursor: pointer; transition: 0.3s; }
        .qr-img:hover { transform: scale(1.5); box-shadow: 0 5px 20px rgba(0,0,0,0.2); z-index: 1000; }
        .badge-status { padding: 10px 20px; border-radius: 25px; font-size: 14px; }
        .stat-card { background: white; border-radius: 15px; padding: 20px; border-left: 5px solid; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .btn-action { padding: 10px 20px; border-radius: 12px; font-weight: 600; transition: 0.3s; }
        .btn-action:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <h2><i class="bi bi-box"></i> Detail Item - <?php echo htmlspecialchars($item['sku']); ?></h2>
            <div>
                <button onclick="window.print()" class="btn btn-primary btn-action"><i class="bi bi-printer"></i> Print</button>
                <a href="print_item_qr.php?type=rm&id=<?php echo $item['id']; ?>" class="btn btn-warning btn-action" target="_blank"><i class="bi bi-qr-code"></i> Cetak QR</a>
                <a href="inventory/rm_items.php?edit=<?php echo $item['id']; ?>" class="btn btn-success btn-action"><i class="bi bi-pencil"></i> Edit</a>
                <a href="inventory/rm_items.php" class="btn btn-secondary btn-action"><i class="bi bi-arrow-left"></i> Kembali</a>
            </div>
        </div>

        <div class="row">
            <!-- Kolom Kiri: QR & Statistik -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-qr-code"></i> QR Code</h5></div>
                    <div class="card-body text-center">
                        <img src="<?php echo $qr_code; ?>" class="qr-img" alt="QR Code" onclick="window.open(this.src, '_blank', 'width=400,height=400')">
                        <div class="mt-3"><span class="fw-bold"><?php echo htmlspecialchars($item['sku']); ?></span><br><small class="text-muted">Klik QR untuk perbesar</small></div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-pie-chart"></i> Statistik Stok</h5></div>
                    <div class="card-body">
                        <?php 
                        $stock_class = $item['current_stock'] <= 0 ? 'danger' : ($item['current_stock'] < $item['reorder_point'] ? 'warning' : 'success');
                        $stock_text = $item['current_stock'] <= 0 ? 'Habis' : ($item['current_stock'] < $item['reorder_point'] ? 'Menipis' : 'Aman');
                        $stock_percentage = $item['max_stock'] > 0 ? min(100, ($item['current_stock'] / $item['max_stock']) * 100) : 0;
                        ?>
                        <div class="text-center mb-4">
                            <h1 class="display-4"><?php echo formatNumber($item['current_stock']); ?> kg</h1>
                            <span class="badge bg-<?php echo $stock_class; ?> badge-status"><i class="bi bi-<?php echo $item['current_stock'] <= 0 ? 'x-circle' : ($item['current_stock'] < $item['reorder_point'] ? 'exclamation-triangle' : 'check-circle'); ?>"></i> Stok <?php echo $stock_text; ?></span>
                        </div>
                        <div class="mb-3"><div class="d-flex justify-content-between"><small>Stok vs Max</small><small><?php echo round($stock_percentage,1); ?>%</small></div><div class="progress"><div class="progress-bar bg-<?php echo $stock_class; ?>" style="width:<?php echo $stock_percentage; ?>%"></div></div></div>
                        <table class="table table-sm">
                            <tr><td>Total Masuk:</td><td class="text-end"><?php echo formatNumber($item['total_masuk'],0); ?> kg</td></tr>
                            <tr><td>Total Keluar:</td><td class="text-end"><?php echo formatNumber($item['total_keluar'],0); ?> kg</td></tr>
                            <tr><td>Stok Saat Ini:</td><td class="text-end"><strong class="text-<?php echo $stock_class; ?>"><?php echo formatNumber($item['current_stock']); ?> kg</strong></td></tr>
                            <tr><td>Min Stok:</td><td class="text-end"><?php echo formatNumber($item['min_stock']); ?> kg</td></tr>
                            <tr><td>Max Stok:</td><td class="text-end"><?php echo formatNumber($item['max_stock']); ?> kg</td></tr>
                            <tr><td>Reorder Point:</td><td class="text-end"><?php echo formatNumber($item['reorder_point']); ?> kg</td></tr>
                            <tr><td>Total Inbound:</td><td class="text-end"><?php echo $item['total_inbound']; ?>x</td></tr>
                            <tr><td>Total Outbound:</td><td class="text-end"><?php echo $item['total_outbound']; ?>x</td></tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Detail & Riwayat -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-info-circle"></i> Informasi Item</h5></div>
                    <div class="card-body">
                        <table class="info-table">
                            <tr><td>SKU</td><td><span class="fw-bold"><?php echo htmlspecialchars($item['sku']); ?></span></td></tr>
                            <tr><td>Nama Barang</td><td><?php echo htmlspecialchars($item['nama_barang']); ?></td></tr>
                            <tr><td>Kategori</td><td><?php echo htmlspecialchars($item['category'] ?? 'Raw Material'); ?></td></tr>
                            <tr><td>Min Stok</td><td><?php echo formatNumber($item['min_stock']); ?> kg</td></tr>
                            <tr><td>Max Stok</td><td><?php echo formatNumber($item['max_stock']); ?> kg</td></tr>
                            <tr><td>Reorder Point</td><td><?php echo formatNumber($item['reorder_point']); ?> kg <?php if($item['current_stock'] < $item['reorder_point'] && $item['current_stock']>0): ?><span class="badge bg-warning ms-2">Perlu Order</span><?php endif; ?></td></tr>
                            <tr><td>Status</td><td><?php if($item['is_active']): ?><span class="badge bg-success">Aktif</span><?php else: ?><span class="badge bg-danger">Nonaktif</span><?php endif; ?></td></tr>
                            <tr><td>Dibuat Pada</td><td><?php echo date('d/m/Y H:i', strtotime($item['created_at'])); ?></td></tr>
                        </table>
                    </div>
                </div>

                <!-- Riwayat Barang Masuk -->
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-arrow-down-circle"></i> Riwayat Barang Masuk</h5>
                        <a href="inventory/rm_inbound.php?sku=<?php echo urlencode($item['sku']); ?>" class="btn btn-sm btn-light">Lihat Semua</a>
                    </div>
                    <div class="card-body">
                        <?php if(count($inbounds)>0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead><tr><th>Tanggal</th><th>No Pallet</th><th>Supplier</th><th>Qty (kg)</th><th>Checker</th><th>Exp Date</th><th>Aksi</th></tr></thead>
                                <tbody>
                                <?php foreach($inbounds as $in): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($in['tanggal_terima'])); ?></td>
                                    <td><?php echo $in['no_pallet']; ?></td>
                                    <td><?php echo $in['supplier_name']; ?></td>
                                    <td class="text-end"><?php echo number_format($in['quantity_diterima'],0,',','.'); ?></td>
                                    <td><?php echo $in['inisial_checker']; ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($in['exp_date'])); ?></td>
                                    <td><a href="inventory/view_inbound.php?type=rm&id=<?php echo $in['id']; ?>" class="btn btn-sm btn-info" target="_blank"><i class="bi bi-eye"></i></a></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-muted text-center">Belum ada transaksi barang masuk.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Riwayat Barang Keluar -->
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-arrow-up-circle"></i> Riwayat Barang Keluar</h5>
                        <a href="inventory/rm_outbound.php?sku=<?php echo urlencode($item['sku']); ?>" class="btn btn-sm btn-light">Lihat Semua</a>
                    </div>
                    <div class="card-body">
                        <?php if(count($outbounds)>0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead><tr><th>Tanggal</th><th>Jam</th><th>No Outbound</th><th>Qty (kg)</th><th>Checker</th><th>Keterangan</th><th>Aksi</th></tr></thead>
                                <tbody>
                                <?php foreach($outbounds as $out): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($out['tanggal_keluar'])); ?></td>
                                    <td><?php echo $out['jam_keluar']; ?></td>
                                    <td><?php echo $out['outbound_number']; ?></td>
                                    <td class="text-end"><?php echo number_format($out['quantity_keluar'],0,',','.'); ?></td>
                                    <td><?php echo $out['inisial_checker']; ?></td>
                                    <td><?php echo $out['keterangan'] ?: '-'; ?></td>
                                    <td><a href="inventory/view_outbound.php?type=rm&id=<?php echo $out['id']; ?>" class="btn btn-sm btn-info" target="_blank"><i class="bi bi-eye"></i></a></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-muted text-center">Belum ada transaksi barang keluar.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>