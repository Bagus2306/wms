<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$material_type = isset($_GET['material_type']) ? $_GET['material_type'] : 'all';
$type = isset($_GET['type']) ? $_GET['type'] : 'print';
$auto_print = isset($_GET['auto_print']) ? $_GET['auto_print'] : 0;

// Get data based on filter
$material_filter = "";
if ($material_type != 'all') {
    $material_filter = " AND r.material_type = :material_type";
}

$query = "SELECT r.*, 
                 u.username as created_by_username,
                 WEEK(r.kedatangan_registrasi) as week_number
          FROM residental_time r
          LEFT JOIN users u ON r.created_by = u.id
          WHERE DATE(r.kedatangan_registrasi) BETWEEN :start_date AND :end_date
          $material_filter
          ORDER BY r.kedatangan_registrasi DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
if ($material_type != 'all') {
    $stmt->bindParam(':material_type', $material_type);
}
$stmt->execute();
$residentials = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by material type
$fg_data = [];
$rm_data = [];
$pm_data = [];

foreach ($residentials as $row) {
    if ($row['material_type'] == 'Finish Goods') {
        $fg_data[] = $row;
    } elseif ($row['material_type'] == 'Raw Material') {
        $rm_data[] = $row;
    } elseif ($row['material_type'] == 'Packaging Material') {
        $pm_data[] = $row;
    }
}

// Get statistics
$query_stats = "SELECT 
                  COUNT(*) as total,
                  SUM(CASE WHEN material_type = 'Raw Material' THEN 1 ELSE 0 END) as total_rm,
                  SUM(CASE WHEN material_type = 'Packaging Material' THEN 1 ELSE 0 END) as total_pm,
                  SUM(CASE WHEN material_type = 'Finish Goods' THEN 1 ELSE 0 END) as total_fg
                FROM residental_time
                WHERE DATE(kedatangan_registrasi) BETWEEN :start_date AND :end_date";

$stmt_stats = $db->prepare($query_stats);
$stmt_stats->bindParam(':start_date', $start_date);
$stmt_stats->bindParam(':end_date', $end_date);
$stmt_stats->execute();
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $type == 'pdf' ? 'PDF' : 'Print'; ?> - Laporan Residental Time</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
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
        .header h1 { font-size: 24px; margin-bottom: 5px; }
        .header h3 { font-size: 18px; margin-bottom: 10px; font-weight: normal; }
        .info {
            margin-bottom: 30px;
            padding: 15px;
            background: #f8f9fc;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .info table { width: 100%; border-collapse: collapse; }
        .info td { padding: 5px; }
        .section-title {
            font-size: 16px;
            font-weight: bold;
            margin: 30px 0 15px 0;
            padding-bottom: 5px;
            border-bottom: 2px solid #667eea;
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
        tr:nth-child(even) { background: #f8f9fc; }
        .footer { margin-top: 50px; text-align: right; }
        .signature {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
        }
        .signature div { width: 200px; }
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
            z-index: 9999;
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
        .vehicle-plate {
            font-weight: bold;
            border: 1px solid #667eea;
            padding: 2px 6px;
            border-radius: 4px;
        }
        .week-badge {
            background: #858796;
            color: white;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 9px;
        }
        @media print {
            .print-button, .pdf-instruction { display: none; }
            th { background: #000 !important; color: white !important; -webkit-print-color-adjust: exact; }
            .vehicle-plate { border: 1px solid #000; }
            .week-badge { background: #000 !important; }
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
        <?php echo $type == 'pdf' ? 'Save as PDF' : 'Print'; ?>
    </button>
    
    <div class="header">
        <h1>WMS SYSTEM</h1>
        <h3>LAPORAN RESIDENTAL TIME</h3>
        <p>Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
        <p>Tipe Material: <?php echo $material_type == 'all' ? 'Semua Tipe' : $material_type; ?></p>
    </div>
    
    <div class="info">
        <table>
            <tr>
                <td width="150"><strong>Total Kendaraan</strong></td>
                <td>: <?php echo $stats['total'] ?? 0; ?></td>
                <td width="150"><strong>Raw Material</strong></td>
                <td>: <?php echo $stats['total_rm'] ?? 0; ?></td>
            </tr>
            <tr>
                <td><strong>Packaging Material</strong></td>
                <td>: <?php echo $stats['total_pm'] ?? 0; ?></td>
                <td><strong>Finish Goods</strong></td>
                <td>: <?php echo $stats['total_fg'] ?? 0; ?></td>
            </tr>
            <tr>
                <td><strong>Dicetak Oleh</strong></td>
                <td>: <?php echo $_SESSION['full_name']; ?></td>
                <td><strong>Tanggal Cetak</strong></td>
                <td>: <?php echo date('d/m/Y H:i:s'); ?></td>
            </tr>
        </table>
    </div>
    
    <!-- FINISH GOODS -->
    <div class="section-title">FINISH GOODS</div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>No. Mobil</th>
                <th>Nomor SO</th>
                <th>Nomor DO</th>
                <th>Jam Berangkat</th>
                <th>Tujuan</th>
                <th>Kode</th>
                <th>Nama Material</th>
                <th>Kode Produksi</th>
                <th>In Car</th>
                <th>In Pack</th>
                <th>No Segel</th>
                <th>No Shipment</th>
                <th>Status</th>
                <th>Week</th>
                <th>Gramasi</th>
                <th>Total Berat</th>
                <th>Start</th>
                <th>End</th>
                <th>Personil</th>
                <th>Durasi</th>
                <th>Menit</th>
                <th>Produktivitas</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($fg_data) > 0): ?>
                <?php $no = 1; ?>
                <?php foreach($fg_data as $row): ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo date('d-M-y', strtotime($row['kedatangan_registrasi'])); ?></td>
                    <td><span class="vehicle-plate"><?php echo $row['no_mobil']; ?></span></td>
                    <td><?php echo $row['nomor_so'] ?? ''; ?></td>
                    <td><?php echo $row['nomor_do'] ?? ''; ?></td>
                    <td><?php echo $row['jam_berangkat'] ? date('H:i', strtotime($row['jam_berangkat'])) : ''; ?></td>
                    <td><?php echo $row['tujuan'] ?? ''; ?></td>
                    <td><?php echo $row['kode'] ?? ''; ?></td>
                    <td><?php echo $row['nama_material'] ?? ''; ?></td>
                    <td><?php echo $row['kode_produksi'] ?? ''; ?></td>
                    <td style="text-align: right;"><?php echo number_format($row['in_car'] ?? 0); ?></td>
                    <td style="text-align: right;"><?php echo number_format($row['in_pack'] ?? 0); ?></td>
                    <td><?php echo $row['no_segel'] ?? ''; ?></td>
                    <td><?php echo $row['no_shipment'] ?? ''; ?></td>
                    <td><?php echo $row['status_change_shipment'] ?? ''; ?></td>
                    <td><span class="week-badge">Week <?php echo date('W', strtotime($row['kedatangan_registrasi'])); ?></span></td>
                    <td style="text-align: right;"><?php echo $row['satuan_gramasi'] ?? ''; ?></td>
                    <td style="text-align: right;"><?php echo number_format($row['total_berat'] ?? 0); ?></td>
                    <td><?php echo $row['mulai_proses_bongkar'] ? date('H:i', strtotime($row['mulai_proses_bongkar'])) : ''; ?></td>
                    <td><?php echo $row['selesai_bongkar'] ? date('H:i', strtotime($row['selesai_bongkar'])) : ''; ?></td>
                    <td style="text-align: center;"><?php echo $row['jumlah_personil']; ?></td>
                    <td><?php echo $row['durasi'] ? substr($row['durasi'], 0, 5) : ''; ?></td>
                    <td style="text-align: right;"><?php echo $row['satuan_menit'] ?? '0'; ?></td>
                    <td style="text-align: right;"><?php echo number_format($row['produktivitas'] ?? 0, 4); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="24" style="text-align: center;">Tidak ada data Finish Goods</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- RAW MATERIAL -->
    <div class="section-title">RAW MATERIAL</div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Nama Barang</th>
                <th>QTY (kg)</th>
                <th>Plat Mobil</th>
                <th>Mulai</th>
                <th>Selesai</th>
                <th>Jam</th>
                <th>Menit</th>
                <th>Personil</th>
                <th>Residental Time</th>
                <th>Week</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rm_data) > 0): ?>
                <?php $no = 1; ?>
                <?php foreach($rm_data as $row): ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo date('d-M-y', strtotime($row['kedatangan_registrasi'])); ?></td>
                    <td><?php echo $row['nama_barang'] ?? ($row['hari_minggu'] ? 'OFF HARI MINGGU' : '-'); ?></td>
                    <td style="text-align: right;"><?php echo $row['qty_barang'] ? number_format($row['qty_barang'], 0) . ' Kg' : '0 Kg'; ?></td>
                    <td><span class="vehicle-plate"><?php echo $row['no_mobil']; ?></span></td>
                    <td><?php echo $row['mulai_proses_bongkar'] ? date('H:i:s', strtotime($row['mulai_proses_bongkar'])) : ''; ?></td>
                    <td><?php echo $row['selesai_bongkar'] ? date('H:i:s', strtotime($row['selesai_bongkar'])) : ''; ?></td>
                    <td><?php echo $row['satuan_jam'] ?: '0:00:00'; ?></td>
                    <td style="text-align: right;"><?php echo $row['satuan_menit'] ?? '0'; ?></td>
                    <td style="text-align: center;"><?php echo $row['jumlah_personil']; ?> Org</td>
                    <td style="text-align: right;"><?php echo number_format($row['residental_time'] ?? 0, 2); ?></td>
                    <td><span class="week-badge">Week <?php echo date('W', strtotime($row['kedatangan_registrasi'])); ?></span></td>
                    <td><?php echo $row['keterangan'] ?? ''; ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="13" style="text-align: center;">Tidak ada data Raw Material</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- PACKAGING MATERIAL -->
    <div class="section-title">PACKAGING MATERIAL</div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Mobil Ke -</th>
                <th>QTY (kg/pcs/mtr)</th>
                <th>Plat Mobil</th>
                <th>Mulai</th>
                <th>Selesai</th>
                <th>Jam</th>
                <th>Menit</th>
                <th>Personil</th>
                <th>Residental Time</th>
                <th>Week</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($pm_data) > 0): ?>
                <?php $no = 1; ?>
                <?php foreach($pm_data as $row): ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo date('d-M-y', strtotime($row['kedatangan_registrasi'])); ?></td>
                    <td style="text-align: center;"><?php echo $row['mobil_ke'] ?? '1'; ?></td>
                    <td style="text-align: right;"><?php echo number_format($row['qty_barang'] ?? 0); ?></td>
                    <td><span class="vehicle-plate"><?php echo $row['no_mobil']; ?></span></td>
                    <td><?php echo $row['mulai_proses_bongkar'] ? date('H:i:s', strtotime($row['mulai_proses_bongkar'])) : ''; ?></td>
                    <td><?php echo $row['selesai_bongkar'] ? date('H:i:s', strtotime($row['selesai_bongkar'])) : ''; ?></td>
                    <td><?php echo $row['satuan_jam'] ?: '0:00:00'; ?></td>
                    <td style="text-align: right;"><?php echo $row['satuan_menit'] ?? '0'; ?></td>
                    <td style="text-align: center;"><?php echo $row['jumlah_personil']; ?> Org</td>
                    <td style="text-align: right;"><?php echo number_format($row['residental_time_pm'] ?? 0, 2); ?></td>
                    <td><span class="week-badge">Week <?php echo date('W', strtotime($row['kedatangan_registrasi'])); ?></span></td>
                    <td><?php echo $row['keterangan'] ?? ''; ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="13" style="text-align: center;">Tidak ada data Packaging Material</td></tr>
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
    <script>window.onload = function() { window.print(); }</script>
    <?php endif; ?>
</body>
</html>