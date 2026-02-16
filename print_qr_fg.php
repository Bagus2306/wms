<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$id = isset($_GET['id']) ? $_GET['id'] : 0;

$database = new Database();
$db = $database->getConnection();

// Get item data
$query = "SELECT i.*, 
                 creator.username as created_by_username
          FROM fg_items i
          LEFT JOIN users creator ON i.created_by = creator.id
          WHERE i.id = :id";

$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    die('Item tidak ditemukan!');
}

// PERBAIKAN: Gunakan nama fungsi yang sama dengan di fg_items.php
function generateFGQRCode($sku, $nama_barang, $total_kg) {
    $data = "FG|{$sku}|{$nama_barang}|{$total_kg}kg";
    $size = "200x200";
    return "https://api.qrserver.com/v1/create-qr-code/?size={$size}&data=" . urlencode($data);
}

$qr_code = generateFGQRCode($item['sku'], $item['nama_barang'], $item['total_kg']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print QR Code - <?php echo $item['sku']; ?></title>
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
        
        .btn-print {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 10px;
        }
        
        .btn-close {
            background: #858796;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .jenis-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            color: white;
        }
        
        .jenis-chiller { background: #36b9cc; }
        .jenis-frozen { background: #4e73df; }
        
        .expired-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
        }
        
        .expired-180 { background: #f6c23e; color: #333; }
        .expired-365 { background: #1cc88a; color: white; }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn-print">
            <i class="bi bi-printer"></i> Print QR Code
        </button>
        <a href="fg_items.php" class="btn-close">
            <i class="bi bi-x-circle"></i> Kembali
        </a>
    </div>
    
    <div class="qr-label">
        <div class="header">
            <h4 style="margin: 0; font-size: 16px;">WMS SYSTEM</h4>
            <small>Finish Goods</small>
        </div>
        
        <img src="<?php echo $qr_code; ?>" class="qr-image" alt="QR Code">
        
        <div class="info">
            <div class="info-row">
                <span class="info-label">SKU:</span>
                <span class="info-value"><strong><?php echo $item['sku']; ?></strong></span>
            </div>
            <div class="info-row">
                <span class="info-label">Nama Barang:</span>
                <span class="info-value"><?php echo $item['nama_barang']; ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Satuan:</span>
                <span class="info-value"><?php echo $item['satuan_pcs']; ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Jumlah/Pack:</span>
                <span class="info-value"><?php echo $item['satuan_pack']; ?> pcs</span>
            </div>
            <div class="info-row">
                <span class="info-label">Gramasi/Pack:</span>
                <span class="info-value"><?php echo number_format($item['gramasi_per_pack']); ?> g</span>
            </div>
            <div class="info-row">
                <span class="info-label">Total Berat:</span>
                <span class="info-value"><strong><?php echo number_format($item['total_kg'], 2); ?> kg</strong></span>
            </div>
            <div class="info-row">
                <span class="info-label">Expired:</span>
                <span class="info-value">
                    <span class="expired-badge expired-<?php echo $item['expired_days']; ?>">
                        <?php echo $item['expired_days'] == 180 ? '6 Bulan' : '12 Bulan'; ?>
                    </span>
                </span>
            </div>
            <div class="info-row">
                <span class="info-label">Jenis:</span>
                <span class="info-value">
                    <span class="jenis-badge jenis-<?php echo strtolower($item['jenis_barang']); ?>">
                        <?php echo $item['jenis_barang']; ?>
                    </span>
                </span>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 15px; font-size: 10px;">
            <?php echo date('d/m/Y H:i'); ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>