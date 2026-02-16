<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$type = isset($_GET['type']) ? $_GET['type'] : 'rm';
$id = isset($_GET['id']) ? $_GET['id'] : 0;

$database = new Database();
$db = $database->getConnection();

// PERBAIKAN: Definisi nama tabel dan satuan yang benar
switch($type) {
    case 'rm':
        $table = 'rm_inbound';
        $outbound_table = 'rm_outbound';
        $title = 'Raw Material';
        $satuan = 'Kg'; // Raw Material menggunakan Kg
        break;
    case 'pm':
        $table = 'pm_inbound';
        $outbound_table = 'pm_outbound';
        $title = 'Packaging Material';
        $satuan = 'pcs'; // Packaging Material umumnya pcs
        break;
    case 'fg':
        $table = 'fg_inbound';
        $outbound_table = 'fg_outbound';
        $title = 'Finish Goods';
        $satuan = 'pcs'; // Finish Goods umumnya pcs
        break;
    default:
        die('Invalid type');
}

// PERBAIKAN: Query dengan JOIN yang benar
$query = "SELECT i.*, 
                 COALESCE(SUM(o.quantity_keluar), 0) as total_keluar,
                 (i.quantity_diterima - COALESCE(SUM(o.quantity_keluar), 0)) as stock_tersedia
          FROM $table i
          LEFT JOIN $outbound_table o ON i.id = o.inbound_id
          WHERE i.id = :id
          GROUP BY i.id";

$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die('Data tidak ditemukan');
}

// Get item details - PERBAIKAN: Table items yang benar
$items_table = '';
switch($type) {
    case 'rm': $items_table = 'rm_items'; break;
    case 'pm': $items_table = 'pm_items'; break;
    case 'fg': $items_table = 'fg_items'; break;
}

$query = "SELECT * FROM $items_table WHERE sku = :sku";
$stmt = $db->prepare($query);
$stmt->bindParam(':sku', $data['sku']);
$stmt->execute();
$item = $stmt->fetch(PDO::FETCH_ASSOC);

// PERBAIKAN: Get outbound history dengan nama tabel yang benar
$query = "SELECT * FROM $outbound_table WHERE inbound_id = :id ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$outbounds = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Inbound - <?php echo $title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fc;
            padding: 30px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .card {
            border-radius: 20px;
            border: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px 20px 0 0 !important;
            padding: 20px 30px;
            border: none;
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
        .qr-img {
            width: 200px;
            height: 200px;
            object-fit: contain;
            border: 1px solid #e0e0e0;
            border-radius: 15px;
            padding: 10px;
            background: white;
        }
        .badge-status {
            padding: 10px 20px;
            border-radius: 25px;
            font-size: 14px;
        }
        .btn-action {
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 600;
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
            <h2>
                <i class="bi bi-box-arrow-in-down"></i>
                Detail Barang Masuk - <?php echo $title; ?>
            </h2>
            <div>
                <button onclick="window.print()" class="btn btn-primary btn-action">
                    <i class="bi bi-printer"></i> Print
                </button>
                <a href="/wms/inventory/<?php echo $type; ?>_inbound.php" class="btn btn-secondary btn-action">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
                <button onclick="window.close()" class="btn btn-danger btn-action">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
        
        <div class="row">
            <!-- Kolom Kiri: QR Code & Status -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-qr-code"></i> QR Code
                        </h5>
                    </div>
                    <div class="card-body text-center">
                        <?php if($data['qr_code']): ?>
                            <img src="<?php echo htmlspecialchars($data['qr_code']); ?>" 
                                 class="qr-img" 
                                 alt="QR Code"
                                 onclick="window.open(this.src, '_blank', 'width=400,height=400')">
                            <div class="mt-3">
                                <strong><?php echo $data['no_pallet']; ?></strong>
                                <br>
                                <small class="text-muted">Klik untuk perbesar</small>
                            </div>
                        <?php else: ?>
                            <div class="py-4">
                                <i class="bi bi-qr-code" style="font-size: 100px; color: #ccc;"></i>
                                <p class="text-muted mt-3">QR Code tidak tersedia</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-pie-chart"></i> Status Stock
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php 
                        $stock = $data['quantity_diterima'] - ($data['total_keluar'] ?? 0);
                        $percentage = $stock > 0 ? ($stock / $data['quantity_diterima']) * 100 : 0;
                        $stock_status = $stock <= 0 ? 'danger' : ($stock < 100 ? 'warning' : 'success');
                        $status_text = $stock <= 0 ? 'Habis' : ($stock < 100 ? 'Menipis' : 'Tersedia');
                        ?>
                        
                        <div class="text-center mb-4">
                            <h1 class="display-4"><?php echo number_format($stock, 0, ',', '.'); ?> <?php echo $satuan; ?></h1>
                            <span class="badge bg-<?php echo $stock_status; ?> badge-status">
                                <i class="bi bi-<?php echo $stock <= 0 ? 'x-circle' : ($stock < 100 ? 'exclamation-triangle' : 'check-circle'); ?>"></i>
                                Stock <?php echo $status_text; ?>
                            </span>
                        </div>
                        
                        <div class="progress mb-3" style="height: 25px;">
                            <div class="progress-bar bg-<?php echo $stock_status; ?>" 
                                 style="width: <?php echo $percentage; ?>%; font-size: 14px; font-weight: 600;">
                                <?php echo round($percentage, 1); ?>%
                            </div>
                        </div>
                        
                        <table class="table table-sm">
                            <tr>
                                <td>Total Diterima:</td>
                                <td class="text-end"><strong><?php echo number_format($data['quantity_diterima'], 0, ',', '.'); ?> <?php echo $satuan; ?></strong></td>
                            </tr>
                            <tr>
                                <td>Total Keluar:</td>
                                <td class="text-end"><strong><?php echo number_format($data['total_keluar'] ?? 0, 0, ',', '.'); ?> <?php echo $satuan; ?></strong></td>
                            </tr>
                            <tr>
                                <td>Sisa Stock:</td>
                                <td class="text-end"><strong class="text-<?php echo $stock_status; ?>"><?php echo number_format($stock, 0, ',', '.'); ?> <?php echo $satuan; ?></strong></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- Tombol Aksi -->
                <div class="d-grid gap-2 no-print">
                    <a href="print_qr.php?type=<?php echo $type; ?>&id=<?php echo $data['id']; ?>" 
                       class="btn btn-warning btn-action" target="_blank">
                        <i class="bi bi-printer"></i> Cetak QR Code
                    </a>
                    <?php if($stock > 0): ?>
                    <a href="<?php echo $type; ?>_outbound.php?scan=<?php echo urlencode($data['inbound_number']); ?>" 
                       class="btn btn-success btn-action">
                        <i class="bi bi-arrow-up-circle"></i> Proses Barang Keluar
                    </a>
                    <?php endif; ?>
                    <?php if(isChecker() && $stock == $data['quantity_diterima']): ?>
                    <a href="?edit=<?php echo $data['id']; ?>" 
                       class="btn btn-primary btn-action">
                        <i class="bi bi-pencil"></i> Edit Data
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Kolom Kanan: Informasi Detail -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-info-circle"></i> Informasi Barang
                        </h5>
                    </div>
                    <div class="card-body">
                        <table class="info-table">
                            <tr>
                                <td>No Pallet</td>
                                <td>
                                    <span class="fw-bold" style="font-size: 16px;"><?php echo htmlspecialchars($data['no_pallet']); ?></span>
                                </td>
                            </tr>
                            <tr>
                                <td>Inbound Number</td>
                                <td><?php echo htmlspecialchars($data['inbound_number']); ?></td>
                            </tr>
                            <tr>
                                <td>SKU</td>
                                <td><?php echo htmlspecialchars($data['sku']); ?></td>
                            </tr>
                            <tr>
                                <td>Nama Barang</td>
                                <td><?php echo htmlspecialchars($data['nama_barang']); ?></td>
                            </tr>
                            <tr>
                                <td>Supplier</td>
                                <td><?php echo htmlspecialchars($data['supplier_name']); ?></td>
                            </tr>
                            <tr>
                                <td>Quantity Diterima</td>
                                <td><?php echo number_format($data['quantity_diterima'], 0, ',', '.'); ?> <?php echo $satuan; ?></td>
                            </tr>
                            <tr>
                                <td>Expired Date</td>
                                <td>
                                    <?php 
                                    $exp_date = strtotime($data['exp_date']);
                                    $today = strtotime(date('Y-m-d'));
                                    $days_diff = round(($exp_date - $today) / (60 * 60 * 24));
                                    $exp_class = $days_diff < 30 ? 'danger' : ($days_diff < 90 ? 'warning' : 'success');
                                    ?>
                                    <span class="badge bg-<?php echo $exp_class; ?>">
                                        <?php echo date('d/m/Y', strtotime($data['exp_date'])); ?>
                                        (<?php echo $days_diff; ?> hari lagi)
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td>Tanggal Terima</td>
                                <td><?php echo date('d/m/Y', strtotime($data['tanggal_terima'])); ?></td>
                            </tr>
                            <tr>
                                <td>Allergen</td>
                                <td>
                                    <span class="badge bg-<?php echo $data['allergen'] == 'Allergen' ? 'danger' : 'success'; ?>">
                                        <?php echo $data['allergen']; ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td>Inisial Checker</td>
                                <td><?php echo htmlspecialchars($data['inisial_checker']); ?></td>
                            </tr>
                            <!-- PERBAIKAN: Tampilan Kode Produksi dengan format ddmmyy -->
                            <tr>
                                <td>Kode Produksi</td>
                                <td>
                                    <strong><?php echo !empty($data['kode_produksi']) ? $data['kode_produksi'] : date('dmy', strtotime($data['created_at'])); ?></strong>
                                    <?php if(empty($data['kode_produksi'])): ?>
                                        <span class="badge bg-info">Auto-generated</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td>Status</td>
                                <td>
                                    <span class="badge bg-<?php echo $data['status'] == 'In Stock' ? 'success' : 'secondary'; ?>">
                                        <?php echo $data['status']; ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td>Created At</td>
                                <td><?php echo date('d/m/Y H:i:s', strtotime($data['created_at'])); ?></td>
                            </tr>
                            <tr>
                                <td>Created By</td>
                                <td>
                                    <?php 
                                    $user_query = "SELECT username FROM users WHERE id = :id";
                                    $user_stmt = $db->prepare($user_query);
                                    $user_stmt->bindParam(':id', $data['created_by']);
                                    $user_stmt->execute();
                                    $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
                                    echo $user ? $user['username'] : '-';
                                    ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- Riwayat Barang Keluar -->
                <?php if(count($outbounds) > 0): ?>
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-arrow-up-circle"></i> Riwayat Barang Keluar
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Jam</th>
                                        <th>No Outbound</th>
                                        <th>Quantity</th>
                                        <th>Checker</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($outbounds as $out): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($out['tanggal_keluar'])); ?></td>
                                        <td><?php echo $out['jam_keluar']; ?></td>
                                        <td><?php echo $out['outbound_number']; ?></td>
                                        <td class="text-end fw-bold"><?php echo number_format($out['quantity_keluar'], 0, ',', '.'); ?> <?php echo $satuan; ?></td>
                                        <td><?php echo $out['inisial_checker']; ?></td>
                                        <td><?php echo $out['keterangan'] ?: '-'; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-info">
                                        <td colspan="3" class="text-end fw-bold">Total Keluar:</td>
                                        <td class="text-end fw-bold">
                                            <?php 
                                            $total = array_sum(array_column($outbounds, 'quantity_keluar'));
                                            echo number_format($total, 0, ',', '.'); ?> <?php echo $satuan; ?>
                                        </td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="card mt-4">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                        <h6 class="mt-3">Belum ada transaksi barang keluar</h6>
                        <p class="text-muted">Barang masih tersimpan di gudang</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto print dialog jika parameter print=1
        <?php if(isset($_GET['print']) && $_GET['print'] == 1): ?>
        window.onload = function() {
            window.print();
        }
        <?php endif; ?>
    </script>
</body>
</html>