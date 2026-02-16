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

// Get item data
$table = ($type == 'rm') ? 'rm_items' : (($type == 'pm') ? 'pm_items' : 'fg_items');
$title = ($type == 'rm') ? 'Raw Material' : (($type == 'pm') ? 'Packaging Material' : 'Finish Goods');

$query = "SELECT * FROM $table WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    die('Item tidak ditemukan');
}

// Generate QR Code for item
$qr_text = $item['sku'] . '|' . $item['nama_barang'];
$qr_code = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($qr_text);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print QR - <?php echo $item['sku']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none;
            }
            @page {
                size: 60mm 80mm;
                margin: 5mm;
            }
            body {
                font-family: 'Courier New', monospace;
                font-size: 11px;
            }
        }
        
        .qr-label {
            width: 60mm;
            margin: 0 auto;
            padding: 10px;
            border: 1px solid #000;
            text-align: center;
            page-break-after: always;
        }
        
        .qr-image {
            width: 50mm;
            height: 50mm;
            margin: 5mm auto;
            display: block;
        }
        
        .info {
            text-align: left;
            margin-top: 10px;
            border-top: 1px solid #000;
            padding-top: 10px;
        }
        
        .no-print {
            text-align: center;
            margin: 20px;
            padding: 20px;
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
        <h5 style="margin: 0;">WMS SYSTEM</h5>
        <small><?php echo $title; ?></small>
        
        <img src="<?php echo $qr_code; ?>" class="qr-image" alt="QR Code">
        
        <div class="info">
            <strong><?php echo $item['sku']; ?></strong><br>
            <?php echo $item['nama_barang']; ?><br>
            <hr style="margin: 5px 0;">
            <small>
                Min: <?php echo $item['min_stock']; ?> | 
                Max: <?php echo $item['max_stock']; ?><br>
                Reorder: <?php echo $item['reorder_point']; ?>
            </small>
        </div>
        
        <div style="margin-top: 10px; font-size: 9px;">
            <?php echo date('d/m/Y H:i'); ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>