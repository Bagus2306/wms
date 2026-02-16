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

// Get data berdasarkan type
$table = '';
$title = '';

switch($type) {
    case 'rm':
        $table = 'rm_inbound';
        $title = 'Raw Material';
        break;
    case 'pm':
        $table = 'pm_inbound';
        $title = 'Packaging Material';
        break;
    case 'fg':
        $table = 'fg_inbound';
        $title = 'Finish Goods';
        break;
    default:
        die('Invalid type');
}

$query = "SELECT * FROM $table WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die('Data tidak ditemukan');
}

// PERBAIKAN: Format kode produksi jika kosong
$kode_produksi = !empty($data['kode_produksi']) ? $data['kode_produksi'] : date('dmy', strtotime($data['created_at']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print QR Code - <?php echo $title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none;
            }
            @page {
                size: 80mm 100mm;
                margin: 5mm;
            }
            body {
                font-family: 'Courier New', monospace;
                font-size: 12px;
            }
        }
        
        .qr-label {
            width: 80mm;
            margin: 0 auto;
            padding: 10px;
            border: 1px dashed #000;
            text-align: center;
            page-break-after: always;
        }
        
        .qr-image {
            width: 60mm;
            height: 60mm;
            margin: 5mm auto;
            display: block;
        }
        
        .info {
            text-align: left;
            margin-top: 10px;
            border-top: 1px solid #000;
            padding-top: 10px;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 5px;
        }
        
        .info-label {
            width: 40%;
            font-weight: bold;
        }
        
        .info-value {
            width: 60%;
        }
        
        .header {
            text-align: center;
            margin-bottom: 10px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        
        .no-print {
            text-align: center;
            margin: 20px;
            padding: 20px;
        }
        
        .kode-produksi {
            font-size: 16px;
            font-weight: bold;
            background: #000;
            color: #fff;
            padding: 5px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="bi bi-printer"></i> Print QR Code
        </button>
        <a href="javascript:window.close()" class="btn btn-secondary">
            <i class="bi bi-x-circle"></i> Tutup
        </a>
    </div>
    
    <div class="qr-label">
        <div class="header">
            <h4 style="margin: 0; font-size: 16px;">WMS SYSTEM</h4>
            <small><?php echo $title; ?></small>
        </div>
        
        <?php if($data['qr_code']): ?>
            <img src="<?php echo htmlspecialchars($data['qr_code']); ?>" class="qr-image" alt="QR Code">
        <?php endif; ?>
        
        <div class="info">
            <div class="info-row">
                <span class="info-label">No Pallet:</span>
                <span class="info-value"><strong><?php echo $data['no_pallet']; ?></strong></span>
            </div>
            <div class="info-row">
                <span class="info-label">SKU:</span>
                <span class="info-value"><?php echo $data['sku']; ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Nama Barang:</span>
                <span class="info-value"><?php echo $data['nama_barang']; ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Quantity:</span>
                <span class="info-value"><?php echo number_format($data['quantity_diterima']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Exp Date:</span>
                <span class="info-value"><?php echo date('d/m/Y', strtotime($data['exp_date'])); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Checker:</span>
                <span class="info-value"><?php echo $data['inisial_checker']; ?></span>
            </div>
            <!-- PERBAIKAN: Tampilkan kode produksi dengan format ddmmyy -->
            <div class="info-row">
                <span class="info-label">Kode Produksi:</span>
                <span class="info-value"><strong><?php echo $kode_produksi; ?></strong></span>
            </div>
        </div>
        
        <!-- PERBAIKAN: Tampilkan kode produksi besar di bawah -->
        <div class="kode-produksi">
            <?php echo $kode_produksi; ?>
        </div>
        
        <div style="text-align: center; margin-top: 15px; font-size: 10px;">
            <?php echo date('d/m/Y H:i'); ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto print
        window.onload = function() {
            // window.print();
        }
    </script>
</body>
</html>