<?php
// ============================================
// PRINT_INBOUND.PHP - Laporan Barang Masuk PDF/Print
// ============================================
require_once 'config/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$type = isset($_GET['type']) ? $_GET['type'] : 'rm';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$auto_print = isset($_GET['auto_print']) ? $_GET['auto_print'] : 0;

$title = 'Raw Material';
$table = 'rm_inbound';

$query = "SELECT i.*, 
                 COALESCE(SUM(o.quantity_keluar),0) as total_keluar,
                 (i.quantity_diterima - COALESCE(SUM(o.quantity_keluar),0)) as stock_tersedia
          FROM $table i
          LEFT JOIN rm_outbound o ON i.id = o.inbound_id
          WHERE DATE(i.tanggal_terima) BETWEEN :start AND :end
          GROUP BY i.id
          ORDER BY i.tanggal_terima DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':start', $start_date);
$stmt->bindParam(':end', $end_date);
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_qty = 0;
$total_stock = 0;
foreach ($data as $row) {
    $total_qty += $row['quantity_diterima'];
    $total_stock += $row['stock_tersedia'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Barang Masuk - <?php echo $title; ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; padding: 20px; }
        h2 { text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #667eea; color: white; padding: 10px; text-align: center; }
        td { padding: 8px; border: 1px solid #ddd; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .total-row { font-weight: bold; background: #f8f9fc; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:20px;">
        <button onclick="window.print()" class="btn btn-primary">Cetak</button>
        <button onclick="window.close()" class="btn btn-secondary">Tutup</button>
    </div>
    <h2>LAPORAN BARANG MASUK - <?php echo $title; ?></h2>
    <p>Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
    <p>Tanggal Cetak: <?php echo date('d/m/Y H:i:s'); ?></p>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal Terima</th>
                <th>No Pallet</th>
                <th>SKU</th>
                <th>Nama Barang</th>
                <th>Supplier</th>
                <th>Qty (kg)</th>
                <th>Stock (kg)</th>
                <th>Exp Date</th>
                <th>Checker</th>
                <th>Kode Produksi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no=1; foreach($data as $row): ?>
            <tr>
                <td class="text-center"><?php echo $no++; ?></td>
                <td class="text-center"><?php echo date('d/m/Y', strtotime($row['tanggal_terima'])); ?></td>
                <td class="text-center"><?php echo $row['no_pallet']; ?></td>
                <td class="text-center"><?php echo $row['sku']; ?></td>
                <td><?php echo $row['nama_barang']; ?></td>
                <td><?php echo $row['supplier_name']; ?></td>
                <td class="text-end"><?php echo number_format($row['quantity_diterima'],2,',','.'); ?></td>
                <td class="text-end"><?php echo number_format($row['stock_tersedia'],2,',','.'); ?></td>
                <td class="text-center"><?php echo date('d/m/Y', strtotime($row['exp_date'])); ?></td>
                <td class="text-center"><?php echo $row['inisial_checker']; ?></td>
                <td class="text-center"><?php echo $row['kode_produksi'] ?: '-'; ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td colspan="6" class="text-end">TOTAL</td>
                <td class="text-end"><?php echo number_format($total_qty,2,',','.'); ?></td>
                <td class="text-end"><?php echo number_format($total_stock,2,',','.'); ?></td>
                <td colspan="3"></td>
            </tr>
        </tbody>
    </table>

    <script>
        <?php if($auto_print): ?>
        window.onload = function() { window.print(); }
        <?php endif; ?>
    </script>
</body>
</html>