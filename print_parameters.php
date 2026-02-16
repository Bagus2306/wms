<?php
require_once 'config/config.php';

if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$type = isset($_GET['type']) ? $_GET['type'] : 'print';
$auto_print = isset($_GET['auto_print']) ? $_GET['auto_print'] : 0;

// Get all parameters
$query = "SELECT p.*, u.username as updated_by_username 
          FROM estimasi_parameters p
          LEFT JOIN users u ON p.updated_by = u.id
          ORDER BY p.material_type, p.parameter_name";

$stmt = $db->prepare($query);
$stmt->execute();
$parameters = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$query = "SELECT 
            COUNT(*) as total,
            COUNT(DISTINCT material_type) as total_types,
            COUNT(DISTINCT parameter_name) as total_parameters,
            AVG(CASE WHEN material_type = 'Raw Material' THEN parameter_value END) as avg_rm,
            AVG(CASE WHEN material_type = 'Packaging Material' THEN parameter_value END) as avg_pm
          FROM estimasi_parameters";

$stmt = $db->prepare($query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Group parameters
$rm_parameters = [];
$pm_parameters = [];

foreach ($parameters as $param) {
    if ($param['material_type'] == 'Raw Material') {
        $rm_parameters[] = $param;
    } else {
        $pm_parameters[] = $param;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $type == 'pdf' ? 'PDF' : 'Print'; ?> - Parameter Estimasi Kebutuhan</title>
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
        
        .section-title {
            font-size: 18px;
            font-weight: bold;
            margin: 30px 0 15px 0;
            padding-bottom: 5px;
            border-bottom: 2px solid #667eea;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            font-size: 11px;
        }
        
        th {
            background: #667eea;
            color: white;
            padding: 10px;
            font-size: 11px;
            text-align: center;
        }
        
        td {
            padding: 8px;
            border: 1px solid #ddd;
            font-size: 10px;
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
        
        .value-highlight {
            font-weight: bold;
            color: #667eea;
            font-size: 14px;
        }
        
        .badge-rm {
            background: #4e73df;
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 10px;
        }
        
        .badge-pm {
            background: #1cc88a;
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 10px;
        }
        
        .summary-box {
            background: #f8f9fc;
            border: 1px solid #667eea;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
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
            
            .badge-rm, .badge-pm {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .info {
                border: 1px solid #000;
            }
            
            .summary-box {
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
        <h3>PARAMETER ESTIMASI KEBUTUHAN</h3>
        <p>Tanggal Cetak: <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>
    
    <div class="info">
        <table>
            <tr>
                <td width="150"><strong>Total Parameter</strong></td>
                <td>: <?php echo $stats['total']; ?> parameter</td>
                <td width="150"><strong>Jenis Parameter</strong></td>
                <td>: <?php echo $stats['total_parameters']; ?> jenis</td>
            </tr>
            <tr>
                <td><strong>Raw Material</strong></td>
                <td>: <?php echo count($rm_parameters); ?> parameter</td>
                <td><strong>Rata-rata (RM)</strong></td>
                <td>: <?php echo round($stats['avg_rm'], 1); ?></td>
            </tr>
            <tr>
                <td><strong>Packaging Material</strong></td>
                <td>: <?php echo count($pm_parameters); ?> parameter</td>
                <td><strong>Rata-rata (PM)</strong></td>
                <td>: <?php echo round($stats['avg_pm'], 1); ?></td>
            </tr>
            <tr>
                <td><strong>Dicetak Oleh</strong></td>
                <td>: <?php echo $_SESSION['full_name']; ?> (<?php echo $_SESSION['username']; ?>)</td>
                <td><strong>Periode</strong></td>
                <td>: <?php echo date('F Y'); ?></td>
            </tr>
        </table>
    </div>
    
    <!-- Raw Material Parameters -->
    <div class="section-title">RAW MATERIAL PARAMETERS</div>
    
    <?php if (count($rm_parameters) > 0): ?>
    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="25%">Parameter Name</th>
                <th width="15%">Value</th>
                <th width="40%">Description</th>
                <th width="15%">Last Updated</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; ?>
            <?php foreach($rm_parameters as $param): ?>
            <tr>
                <td style="text-align: center;"><?php echo $no++; ?></td>
                <td><span class="badge-rm">RM</span> <?php echo $param['parameter_name']; ?></td>
                <td style="text-align: center;"><span class="value-highlight"><?php echo $param['parameter_value']; ?></span></td>
                <td><?php echo $param['description'] ?: '-'; ?></td>
                <td style="text-align: center;"><?php echo $param['updated_at'] ? date('d/m/Y', strtotime($param['updated_at'])) : '-'; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="text-align: center; padding: 20px; background: #f8f9fc;">Tidak ada parameter untuk Raw Material</p>
    <?php endif; ?>
    
    <!-- Packaging Material Parameters -->
    <div class="section-title">PACKAGING MATERIAL PARAMETERS</div>
    
    <?php if (count($pm_parameters) > 0): ?>
    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="25%">Parameter Name</th>
                <th width="15%">Value</th>
                <th width="40%">Description</th>
                <th width="15%">Last Updated</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; ?>
            <?php foreach($pm_parameters as $param): ?>
            <tr>
                <td style="text-align: center;"><?php echo $no++; ?></td>
                <td><span class="badge-pm">PM</span> <?php echo $param['parameter_name']; ?></td>
                <td style="text-align: center;"><span class="value-highlight"><?php echo $param['parameter_value']; ?></span></td>
                <td><?php echo $param['description'] ?: '-'; ?></td>
                <td style="text-align: center;"><?php echo $param['updated_at'] ? date('d/m/Y', strtotime($param['updated_at'])) : '-'; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="text-align: center; padding: 20px; background: #f8f9fc;">Tidak ada parameter untuk Packaging Material</p>
    <?php endif; ?>
    
    <!-- Summary Box -->
    <div class="summary-box">
        <h4 style="margin-bottom: 15px;">Ringkasan Parameter</h4>
        <table style="width: 100%; margin-bottom: 0;">
            <tr>
                <td><strong>Safety Stock (RM):</strong></td>
                <td>
                    <?php 
                        $ss_rm = array_filter($rm_parameters, function($p) { return $p['parameter_name'] == 'Safety Stock'; });
                        echo count($ss_rm) > 0 ? reset($ss_rm)['parameter_value'] . ' hari' : '-';
                    ?>
                </td>
                <td><strong>Safety Stock (PM):</strong></td>
                <td>
                    <?php 
                        $ss_pm = array_filter($pm_parameters, function($p) { return $p['parameter_name'] == 'Safety Stock'; });
                        echo count($ss_pm) > 0 ? reset($ss_pm)['parameter_value'] . ' hari' : '-';
                    ?>
                </td>
            </tr>
            <tr>
                <td><strong>Lead Time (RM):</strong></td>
                <td>
                    <?php 
                        $lt_rm = array_filter($rm_parameters, function($p) { return $p['parameter_name'] == 'Lead Time'; });
                        echo count($lt_rm) > 0 ? reset($lt_rm)['parameter_value'] . ' hari' : '-';
                    ?>
                </td>
                <td><strong>Lead Time (PM):</strong></td>
                <td>
                    <?php 
                        $lt_pm = array_filter($pm_parameters, function($p) { return $p['parameter_name'] == 'Lead Time'; });
                        echo count($lt_pm) > 0 ? reset($lt_pm)['parameter_value'] . ' hari' : '-';
                    ?>
                </td>
            </tr>
            <tr>
                <td><strong>Reorder Point (RM):</strong></td>
                <td>
                    <?php 
                        $rop_rm = array_filter($rm_parameters, function($p) { return $p['parameter_name'] == 'Reorder Point'; });
                        echo count($rop_rm) > 0 ? reset($rop_rm)['parameter_value'] . ' unit' : '-';
                    ?>
                </td>
                <td><strong>Reorder Point (PM):</strong></td>
                <td>
                    <?php 
                        $rop_pm = array_filter($pm_parameters, function($p) { return $p['parameter_name'] == 'Reorder Point'; });
                        echo count($rop_pm) > 0 ? reset($rop_pm)['parameter_value'] . ' unit' : '-';
                    ?>
                </td>
            </tr>
        </table>
    </div>
    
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