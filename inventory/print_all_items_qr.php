<?php
// ============================================
// INVENTORY/PRINT_ALL_ITEMS_QR.PHP - Mencetak Semua QR Code Item
// ============================================
require_once dirname(__DIR__) . '/config/config.php';

if (!isLoggedIn()) {
    $redirect = (function_exists('base_url')) ? base_url('login.php') : '../login.php';
    header("Location: $redirect");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$type = isset($_GET['type']) ? $_GET['type'] : 'rm';

// Tentukan tabel berdasarkan tipe
switch ($type) {
    case 'rm':
        $table = 'rm_items';
        $title = 'Raw Material';
        break;
    case 'pm':
        $table = 'pm_items';
        $title = 'Packaging Material';
        break;
    case 'fg':
        // PERBAIKAN: gunakan tabel baru fg_database, bukan fg_items
        $table = 'fg_database';
        $title = 'Finish Goods';
        break;
    default:
        die('Tipe tidak valid.');
}

// Ambil semua item aktif
$query = "SELECT id, sku, nama_barang FROM $table WHERE is_active = 1 ORDER BY sku";
$stmt = $db->prepare($query);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Semua QR - <?php echo $title; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: #fff;
        }
        .print-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            page-break-inside: avoid;
        }
        .qr-item {
            border: 1px solid #ccc;
            padding: 15px;
            text-align: center;
            border-radius: 10px;
            page-break-inside: avoid;
        }
        .qr-img {
            width: 150px;
            height: 150px;
            object-fit: contain;
            margin-bottom: 10px;
        }
        .sku {
            font-weight: bold;
            font-size: 14px;
        }
        .nama {
            font-size: 12px;
            color: #555;
        }
        @media print {
            body { padding: 0; }
            .qr-item { border: 1px solid #000; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:20px;">
        <button onclick="window.print()" class="btn btn-primary">Cetak Semua</button>
        <button onclick="window.close()" class="btn btn-secondary">Tutup</button>
    </div>
    <div class="print-container">
        <?php foreach ($items as $item): 
            $qr_text = $item['sku'] . '|' . $item['nama_barang'];
            $qr_code = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($qr_text);
        ?>
        <div class="qr-item">
            <img src="<?php echo $qr_code; ?>" class="qr-img" alt="QR Code">
            <div class="sku"><?php echo htmlspecialchars($item['sku']); ?></div>
            <div class="nama"><?php echo htmlspecialchars($item['nama_barang']); ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if (empty($items)): ?>
        <p class="text-center">Tidak ada item aktif.</p>
    <?php endif; ?>
    <script>
        <?php if(isset($_GET['auto_print']) && $_GET['auto_print'] == 1): ?>
        window.onload = function() { window.print(); }
        <?php endif; ?>
    </script>
</body>
</html>