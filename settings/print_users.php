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

// Get all users
$query = "SELECT u.*, 
                 creator.username as created_by_username
          FROM users u
          LEFT JOIN users creator ON u.created_by = creator.id
          ORDER BY u.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$query = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive,
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin,
            SUM(CASE WHEN role = 'supervisor' THEN 1 ELSE 0 END) as supervisor,
            SUM(CASE WHEN role = 'checker' THEN 1 ELSE 0 END) as checker,
            SUM(CASE WHEN role = 'security' THEN 1 ELSE 0 END) as security,
            SUM(CASE WHEN role = 'viewer' THEN 1 ELSE 0 END) as viewer
          FROM users";
$stmt = $db->prepare($query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $type == 'pdf' ? 'PDF' : 'Print'; ?> - Daftar Users</title>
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
        
        .status-active {
            color: #155724;
            font-weight: bold;
        }
        
        .status-inactive {
            color: #721c24;
            font-weight: bold;
        }
        
        .role-badge {
            padding: 3px 8px;
            border-radius: 12px;
            color: white;
            font-weight: bold;
            display: inline-block;
        }
        
        .role-admin { background: #e74a3b; }
        .role-supervisor { background: #f6c23e; color: #333; }
        .role-checker { background: #4e73df; }
        .role-security { background: #1cc88a; }
        .role-viewer { background: #858796; }
        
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
            
            .role-badge {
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
        <h3>LAPORAN DATA USERS</h3>
        <p>Tanggal Cetak: <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>
    
    <div class="info">
        <table>
            <tr>
                <td width="150"><strong>Total Users</strong></td>
                <td>: <?php echo $stats['total']; ?> orang</td>
                <td width="150"><strong>Users Aktif</strong></td>
                <td>: <?php echo $stats['active']; ?> orang</td>
            </tr>
            <tr>
                <td><strong>Admin</strong></td>
                <td>: <?php echo $stats['admin']; ?> orang</td>
                <td><strong>Supervisor</strong></td>
                <td>: <?php echo $stats['supervisor']; ?> orang</td>
            </tr>
            <tr>
                <td><strong>Checker</strong></td>
                <td>: <?php echo $stats['checker']; ?> orang</td>
                <td><strong>Security</strong></td>
                <td>: <?php echo $stats['security']; ?> orang</td>
            </tr>
            <tr>
                <td><strong>Viewer</strong></td>
                <td>: <?php echo $stats['viewer']; ?> orang</td>
                <td><strong>Dicetak Oleh</strong></td>
                <td>: <?php echo $_SESSION['full_name']; ?></td>
            </tr>
        </table>
    </div>
    
    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="12%">Username</th>
                <th width="20%">Full Name</th>
                <th width="20%">Email</th>
                <th width="10%">Role</th>
                <th width="10%">Status</th>
                <th width="23%">Last Login</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($users) > 0): ?>
                <?php $no = 1; ?>
                <?php foreach($users as $user): ?>
                <tr>
                    <td style="text-align: center;"><?php echo $no++; ?></td>
                    <td style="text-align: center;"><?php echo $user['username']; ?></td>
                    <td><?php echo $user['full_name']; ?></td>
                    <td><?php echo $user['email'] ?: '-'; ?></td>
                    <td style="text-align: center;">
                        <span class="role-badge role-<?php echo $user['role']; ?>">
                            <?php echo ucfirst($user['role']); ?>
                        </span>
                    </td>
                    <td style="text-align: center;">
                        <?php if($user['is_active']): ?>
                            <span class="status-active">Aktif</span>
                        <?php else: ?>
                            <span class="status-inactive">Non-Aktif</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                        <?php echo $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : '-'; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 50px;">
                        <strong>TIDAK ADA DATA</strong>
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