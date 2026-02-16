<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$type = isset($_GET['type']) ? $_GET['type'] : 'print';
$auto_print = isset($_GET['auto_print']) ? $_GET['auto_print'] : 0;

// Get all FG items
$query = "SELECT i.*, 
                 creator.username as created_by_username,
                 COALESCE(SUM(ib.quantity_diterima), 0) - COALESCE(SUM(ob.quantity_keluar), 0) as current_stock
          FROM fg_items i
          LEFT JOIN fg_inbound ib ON i.sku = ib.sku
          LEFT JOIN fg_outbound ob ON i.sku = ob.sku
          LEFT JOIN users creator ON i.created_by = creator.id
          GROUP BY i.id
          ORDER BY i.sku ASC";

$stmt = $db->prepare($query);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$total_items = count($items);
$total_active = 0;
$total_chiller = 0;
$total_frozen = 0;
$total_expired_6 = 0;
$total_expired_12 = 0;
$total_stock = 0;

foreach ($items as $item) {
    if ($item['is_active']) $total_active++;
    if ($item['jenis_barang'] == 'Chiller') $total_chiller++;
    if ($item['jenis_barang'] == 'Frozen') $total_frozen++;
    if ($item['expired_month'] == 6) $total_expired_6++;
    if ($item['expired_month'] == 12) $total_expired_12++;
    $total_stock += $item['current_stock'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $type == 'pdf' ? 'PDF' : 'Print'; ?> - Daftar Finish Goods</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', monospace, Arial, sans-serif;
            background: white;
            padding: 20px;
            font-size: 11px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #000;
            padding-bottom: 20px;
        }
        
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .header h3 {
            font-size: 18px;
            margin-bottom: 10px;
            font-weight: normal;
        }
        
        .info {
            margin-bottom: 30px;
            padding: 15px;
            background: #f8f9fc;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .info table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .info td {
            padding: 5px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            font-size: 10px;
        }
        
        th {
            background: #667eea;
            color: white;
            padding: 8px;
            text-align: center;
        }
        
        td {
            padding: 6px;
            border: 1px solid #ddd;
        }
        
        tr:nth-child(even) {
            background: #f8f9fc;
        }
        
        .footer {
            margin-top: 50px;
            text-align: right;
        }
        
        .signature {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
        }
        
        .signature div {
            width: 200px;
        }
        
        .print-button {
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 15px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            z-index: 9999;
        }
        
        .print-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        }
        
        .pdf-instruction {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #f8d7da;
            color: #721c24;
            padding: 15px 25px;
            border-radius: 10px;
            border: 1px solid #f5c6cb;
            z-index: 9999;
        }
        
        .status-active {
            color: #155724;
            font-weight: bold;
        }
        
        .status-inactive {
            color: #721c24;
            font-weight: bold;
        }
        
        .jenis-chiller {
            background: #36b9cc;
            color: white;
            padding: 2px 6px;
            border-radius: 12px;
            font-size: 9px;
        }
        
        .jenis-frozen {
            background: #4e73df;
            color: white;
            padding: 2px 6px;
            border-radius: 12px;
            font-size: 9px;
        }
        
        .expired-6 {
            background: #f6c23e;
            color: #333;
            padding: 2px 6px;
            border-radius: 12px;
            font-size: 9px;
        }
        
        .expired-12 {
            background: #1cc88a;
            color: white;
            padding: 2px 6px;
            border-radius: 12px;
            font-size: 9px;
        }
        
        @media print {
            .print-button, .pdf-instruction {
                display: none;
            }
            
            th {
                background: #000 !important;
                color: white !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .jenis-chiller, .jenis-frozen, .expired-6, .expired-12 {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .info {
                border: 1px solid #000;
            }
        }
    </style>
</head>
<body>
    <?php if ($type == 'pdf'): ?>
    <div class="pdf-instruction">
        <strong>📄 PDF Mode</strong><br>
        <small>Klik kanan → Save as PDF</small>
    </div>
    <?php endif; ?>
    
    <button onclick="window.print()" class="print-button">
        <i class="bi bi-printer"></i> <?php echo $type == 'pdf' ? 'Save as PDF' : 'Print'; ?>
    </button>
    
    <div class="header">
        <h1>WMS SYSTEM</h1>
        <h3>DAFTAR ITEM FINISH GOODS</h3>
        <p>Tanggal Cetak: <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>
    
    <div class="info">
        <table>
            <tr>
                <td width="150"><strong>Total Items</strong></td>
                <td>: <?php echo $total_items; ?> produk</td>
                <td width="150"><strong>Items Aktif</strong></td>
                <td>: <?php echo $total_active; ?> produk</td>
            </tr>
            <tr>
                <td><strong>Chiller</strong></td>
                <td>: <?php echo $total_chiller; ?> produk</td>
                <td><strong>Frozen</strong></td>
                <td>: <?php echo $total_frozen; ?> produk</td>
            </tr>
            <tr>
                <td><strong>Expired 6 Bulan</strong></td>
                <td>: <?php echo $total_expired_6; ?> produk</td>
                <td><strong>Expired 12 Bulan</strong></td>
                <td>: <?php echo $total_expired_12; ?> produk</td>
            </tr>
            <tr>
                <td><strong>Total Stock</strong></td>
                <td>: <?php echo number_format($total_stock); ?> unit</td>
                <td><strong>Dicetak Oleh</strong></td>
                <td>: <?php echo $_SESSION['full_name']; ?></td>
            </tr>
        </table>
    </div>
    
    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="10%">SKU</th>
                <th width="20%">Nama Barang</th>
                <th width="8%">Satuan</th>
                <th width="10%">Expired</th>
                <th width="10%">Gramasi/Pack</th>
                <th width="10%">Total Gramasi</th>
                <th width="8%">Jenis</th>
                <th width="10%">Stock</th>
                <th width="9%">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($items) > 0): ?>
                <?php $no = 1; ?>
                <?php foreach($items as $item): ?>
                <tr>
                    <td style="text-align: center;"><?php echo $no++; ?></td>
                    <td style="text-align: center;"><?php echo $item['sku']; ?></td>
                    <td><?php echo $item['nama_barang']; ?></td>
                    <td style="text-align: center;"><?php echo $item['satuan']; ?></td>
                    <td style="text-align: center;">
                        <span class="expired-<?php echo $item['expired_month']; ?>">
                            <?php echo $item['expired_month']; ?> Bulan
                        </span>
                        <br>
                        <small><?php echo date('d/m/Y', strtotime($item['expired_date'])); ?></small>
                    </td>
                    <td style="text-align: right;"><?php echo number_format($item['gramasi_per_pack']); ?> g</td>
                    <td style="text-align: right;"><?php echo number_format($item['total_gramasi']); ?> g</td>
                    <td style="text-align: center;">
                        <span class="jenis-<?php echo strtolower($item['jenis_barang']); ?>">
                            <?php echo $item['jenis_barang']; ?>
                        </span>
                    </td>
                    <td style="text-align: right;">
                        <?php echo number_format($item['current_stock']); ?>
                        <br>
                        <small>Min: <?php echo $item['min_stock']; ?> | Max: <?php echo $item['max_stock']; ?></small>
                    </td>
                    <td style="text-align: center;">
                        <?php if($item['is_active']): ?>
                            <span class="status-active">Aktif</span>
                        <?php else: ?>
                            <span class="status-inactive">Non-Aktif</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="10" style="text-align: center; padding: 50px;">
                        <strong>TIDAK ADA DATA</strong>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div class="signature">
        <div>
            <p>Mengetahui,</p>
            <p>Supervisor</p>
            <br><br><br>
            <p>(_____________________)</p>
        </div>
        <div>
            <p>Dibuat oleh,</p>
            <p><?php echo $_SESSION['full_name']; ?></p>
            <br><br><br>
            <p>(_____________________)</p>
        </div>
    </div>
    
    <?php if ($auto_print): ?>
    <script>
        window.onload = function() {
            window.print();
        }
    </script>
    <?php endif; ?>
</body>
</html>