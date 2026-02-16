<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Get filter periode dari URL
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$type = isset($_GET['type']) ? $_GET['type'] : 'print';
$auto_print = isset($_GET['auto_print']) ? $_GET['auto_print'] : 0;

$database = new Database();
$db = $database->getConnection();

// Get data for print
$query = "SELECT o.*, i.supplier_name, i.no_pallet as pallet_number
          FROM rm_outbound o
          LEFT JOIN rm_inbound i ON o.inbound_id = i.id
          WHERE DATE(o.tanggal_keluar) BETWEEN :start_date AND :end_date
          ORDER BY o.tanggal_keluar DESC, o.jam_keluar DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get totals
$total_qty = 0;
$total_transaksi = count($data);
foreach ($data as $row) {
    $total_qty += $row['quantity_keluar'];
}

// Jika type PDF, tampilkan dalam format HTML untuk di-save sebagai PDF via browser
$is_pdf_mode = ($type == 'pdf');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_pdf_mode ? 'PDF' : 'Print'; ?> - Outbound Raw Material</title>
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
            font-size: 12px;
        }
        
        th {
            background: #667eea;
            color: white;
            padding: 12px;
            font-size: 12px;
            text-align: center;
        }
        
        td {
            padding: 8px;
            border: 1px solid #ddd;
            font-size: 11px;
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
        
        .total-row {
            font-weight: bold;
            background: #e8e8e8;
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
            
            .info {
                border: 1px solid #000;
            }
        }
    </style>
</head>
<body>
    <?php if ($is_pdf_mode): ?>
    <div class="pdf-instruction">
        <strong>📄 PDF Mode</strong><br>
        <small>Klik kanan → Save as PDF</small>
    </div>
    <?php endif; ?>
    
    <button onclick="window.print()" class="print-button">
        <i class="bi bi-printer"></i> <?php echo $is_pdf_mode ? 'Save as PDF' : 'Print'; ?>
    </button>
    
    <div class="header">
        <h1>WMS SYSTEM</h1>
        <h3>LAPORAN BARANG KELUAR - RAW MATERIAL</h3>
        <p>Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> s/d <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
    </div>
    
    <div class="info">
        <table>
            <tr>
                <td width="150"><strong>Tanggal Cetak</strong></td>
                <td>: <?php echo date('d/m/Y H:i:s'); ?></td>
                <td width="150"><strong>Total Transaksi</strong></td>
                <td>: <?php echo number_format($total_transaksi); ?></td>
            </tr>
            <tr>
                <td><strong>Dicetak Oleh</strong></td>
                <td>: <?php echo $_SESSION['full_name']; ?> (<?php echo $_SESSION['username']; ?>)</td>
                <td><strong>Total Quantity</strong></td>
                <td>: <?php echo number_format($total_qty); ?></td>
            </tr>
        </table>
    </div>
    
    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="8%">Tanggal</th>
                <th width="6%">Jam</th>
                <th width="12%">No Outbound</th>
                <th width="10%">No Pallet</th>
                <th width="8%">SKU</th>
                <th width="15%">Nama Barang</th>
                <th width="8%">Quantity</th>
                <th width="6%">Checker</th>
                <th width="12%">Supplier</th>
                <th width="10%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($data) > 0): ?>
                <?php $no = 1; ?>
                <?php foreach($data as $row): ?>
                <tr>
                    <td style="text-align: center;"><?php echo $no++; ?></td>
                    <td style="text-align: center;"><?php echo date('d/m/Y', strtotime($row['tanggal_keluar'])); ?></td>
                    <td style="text-align: center;"><?php echo $row['jam_keluar']; ?></td>
                    <td style="text-align: center;"><?php echo $row['outbound_number']; ?></td>
                    <td style="text-align: center;"><?php echo $row['pallet_number']; ?></td>
                    <td style="text-align: center;"><?php echo $row['sku']; ?></td>
                    <td><?php echo $row['nama_barang']; ?></td>
                    <td style="text-align: right;"><?php echo number_format($row['quantity_keluar'], 0, ',', '.'); ?></td>
                    <td style="text-align: center;"><?php echo $row['inisial_checker']; ?></td>
                    <td><?php echo $row['supplier_name'] ?: '-'; ?></td>
                    <td><?php echo $row['keterangan'] ?: '-'; ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="7" style="text-align: right;"><strong>TOTAL</strong></td>
                    <td style="text-align: right;"><strong><?php echo number_format($total_qty, 0, ',', '.'); ?></strong></td>
                    <td colspan="3"></td>
                </tr>
            <?php else: ?>
                <tr>
                    <td colspan="11" style="text-align: center; padding: 50px;">
                        <strong>TIDAK ADA DATA</strong><br>
                        <small>Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?></small>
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