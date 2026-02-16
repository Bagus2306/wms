<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get all active items
$query = "SELECT * FROM fg_items WHERE is_active = 1 ORDER BY sku ASC";
$stmt = $db->prepare($query);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// PERBAIKAN: Gunakan nama fungsi yang sama dengan di fg_items.php
function generateFGQRCode($sku, $nama_barang, $total_kg) {
    $data = "FG|{$sku}|{$nama_barang}|{$total_kg}kg";
    $size = "100x100";
    return "https://api.qrserver.com/v1/create-qr-code/?size={$size}&data=" . urlencode($data);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print All QR Codes - Finish Goods</title>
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
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            padding: 20px;
        }
        
        .qr-item {
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            page-break-inside: avoid;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .qr-image {
            width: 100px;
            height: 100px;
            margin: 10px auto;
            display: block;
        }
        
        .sku {
            font-weight: bold;
            font-size: 14px;
            color: #333;
            margin-bottom: 5px;
        }
        
        .nama {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .berat {
            font-size: 12px;
            color: #667eea;
            font-weight: 600;
        }
        
        .jenis {
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 12px;
            display: inline-block;
            margin-top: 5px;
            color: white;
        }
        
        .jenis-chiller { background: #36b9cc; }
        .jenis-frozen { background: #4e73df; }
        
        .no-print {
            text-align: center;
            margin: 20px;
            padding: 20px;
        }
        
        .btn-print {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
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
        <button onclick="window.print()" class="btn-print">
            <i class="bi bi-printer"></i> Print All QR Codes
        </button>
        <a href="fg_items.php" style="margin-left: 15px; color: #666;">Kembali</a>
    </div>
    
    <h3 style="text-align: center; margin: 20px 0;">Daftar QR Code - Finish Goods</h3>
    <p style="text-align: center; color: #666; margin-bottom: 30px;">Total: <?php echo count($items); ?> Items</p>
    
    <div class="qr-grid">
        <?php foreach($items as $item): 
            $qr_code = generateFGQRCode($item['sku'], $item['nama_barang'], $item['total_kg']);
        ?>
        <div class="qr-item">
            <div class="sku"><?php echo $item['sku']; ?></div>
            <div class="nama"><?php echo $item['nama_barang']; ?></div>
            <img src="<?php echo $qr_code; ?>" class="qr-image" alt="QR Code">
            <div class="berat"><?php echo number_format($item['total_kg'], 2); ?> kg</div>
            <div>
                <span class="jenis jenis-<?php echo strtolower($item['jenis_barang']); ?>">
                    <?php echo $item['jenis_barang']; ?>
                </span>
            </div>
            <div style="font-size: 10px; color: #999; margin-top: 5px;">
                <?php echo $item['expired_days'] == 180 ? '6 Bulan' : '12 Bulan'; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div style="text-align: center; margin-top: 30px; color: #999; font-size: 12px;">
        Dicetak: <?php echo date('d/m/Y H:i:s'); ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>