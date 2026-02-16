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

// Define table names
switch($type) {
    case 'rm':
        $table = 'rm_outbound';
        $inbound_table = 'rm_inbound';
        $title = 'Raw Material';
        break;
    case 'pm':
        $table = 'pm_outbound';
        $inbound_table = 'pm_inbound';
        $title = 'Packaging Material';
        break;
    case 'fg':
        $table = 'fg_outbound';
        $inbound_table = 'fg_inbound';
        $title = 'Finish Goods';
        break;
    default:
        die('Invalid type');
}

// Get outbound data
$query = "SELECT o.*, i.supplier_name, i.no_pallet as pallet_number, i.exp_date, i.qr_code
          FROM $table o
          LEFT JOIN $inbound_table i ON o.inbound_id = i.id
          WHERE o.id = :id";

$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die('Data tidak ditemukan');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Outbound - <?php echo $title; ?></title>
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
        .info-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        .info-table td:first-child {
            font-weight: 600;
            width: 200px;
            background: #f8f9fc;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <h2>
                <i class="bi bi-arrow-up-circle"></i>
                Detail Barang Keluar - <?php echo $title; ?>
            </h2>
            <div>
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="bi bi-printer"></i> Print
                </button>
                <a href="<?php echo $type; ?>_outbound.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Informasi Barang Keluar</h5>
            </div>
            <div class="card-body">
                <table class="info-table">
                    <tr>
                        <td>No Outbound</td>
                        <td><strong><?php echo $data['outbound_number']; ?></strong></td>
                    </tr>
                    <tr>
                        <td>Tanggal Keluar</td>
                        <td><?php echo date('d/m/Y', strtotime($data['tanggal_keluar'])); ?></td>
                    </tr>
                    <tr>
                        <td>Jam Keluar</td>
                        <td><?php echo $data['jam_keluar']; ?></td>
                    </tr>
                    <tr>
                        <td>No Pallet Asal</td>
                        <td><?php echo $data['pallet_number']; ?></td>
                    </tr>
                    <tr>
                        <td>SKU</td>
                        <td><?php echo $data['sku']; ?></td>
                    </tr>
                    <tr>
                        <td>Nama Barang</td>
                        <td><?php echo $data['nama_barang']; ?></td>
                    </tr>
                    <tr>
                        <td>Quantity Keluar</td>
                        <td><strong><?php echo number_format($data['quantity_keluar'], 0, ',', '.'); ?></strong></td>
                    </tr>
                    <tr>
                        <td>Supplier</td>
                        <td><?php echo $data['supplier_name'] ?? '-'; ?></td>
                    </tr>
                    <tr>
                        <td>Expired Date</td>
                        <td><?php echo $data['exp_date'] ? date('d/m/Y', strtotime($data['exp_date'])) : '-'; ?></td>
                    </tr>
                    <tr>
                        <td>Inisial Checker</td>
                        <td><?php echo $data['inisial_checker']; ?></td>
                    </tr>
                    <tr>
                        <td>Keterangan</td>
                        <td><?php echo $data['keterangan'] ?: '-'; ?></td>
                    </tr>
                    <tr>
                        <td>Created At</td>
                        <td><?php echo date('d/m/Y H:i:s', strtotime($data['created_at'])); ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>