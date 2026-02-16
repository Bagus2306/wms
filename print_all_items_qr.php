<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$type = isset($_GET['type']) ? $_GET['type'] : 'rm';

$database = new Database();
$db = $database->getConnection();

// Get all items
$table = ($type == 'rm') ? 'rm_items' : (($type == 'pm') ? 'pm_items' : 'fg_items');
$title = ($type == 'rm') ? 'Raw Material' : (($type == 'pm') ? 'Packaging Material' : 'Finish Goods');

$query = "SELECT * FROM $table WHERE is_active = 1 ORDER BY sku";
$stmt = $db->prepare($query);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print All QR - <?php echo $title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none;
            }
            @page {
                size: A4;
                margin: 10mm;
            }
        }
        
        .qr-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            padding: 10px;
        }
        
        .qr-item {
            border: 1px solid #000;
            padding: 10px;
            text-align: center;
            page-break-inside: avoid;
        }
        
        .qr-image {
            width: 80px;
            height: 80px;
            margin: 5px auto;
            display: block;
        }
        
        .no-print {
            text-align: center;
            margin: 20px;
            padding: 20px;
        }
        
        @media (max-width: 768px) {
            .qr-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="bi bi-printer"></i> Print All QR Codes
        </button>
        <a href="javascript:window.close()" class="btn btn-secondary">
            <i class="bi bi-x-circle"></i> Tutup
        </a>
    </div>
    
    <div class="qr-grid">
        <?php foreach($items as $item): 
            $qr_text = $item['sku'] . '|' . $item['nama_barang'];
            $qr_code = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($qr_text);
        ?>
        <div class="qr-item">
            <strong><?php echo $item['sku']; ?></strong><br>
            <small><?php echo $item['nama_barang']; ?></small>
            <img src="<?php echo $qr_code; ?>" class="qr-image" alt="QR Code">
            <small style="font-size: 8px;">
                Min: <?php echo $item['min_stock']; ?> | 
                Max: <?php echo $item['max_stock']; ?>
            </small>
        </div>
        <?php endforeach; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>