<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get residental data
$query = "SELECT r.*, 
                 u.username as created_by_username,
                 TIMESTAMPDIFF(MINUTE, r.mulai_proses_bongkar, r.selesai_bongkar) as durasi_menit
          FROM residental_time r
          LEFT JOIN users u ON r.created_by = u.id
          WHERE r.id = :id";

$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$residental = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$residental) {
    die("Data residental tidak ditemukan!");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Residental - <?php echo $residental['no_mobil']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fc;
            padding: 30px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .container {
            max-width: 900px;
        }
        
        .card {
            border-radius: 20px;
            border: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            border: none;
        }
        
        .card-header h5 {
            margin: 0;
            font-weight: 600;
        }
        
        .card-body {
            padding: 30px;
        }
        
        .info-table {
            width: 100%;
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
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 600;
        }
        
        .status-waiting {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-proses {
            background: #cce5ff;
            color: #004085;
        }
        
        .status-selesai {
            background: #d4edda;
            color: #155724;
        }
        
        .vehicle-plate {
            background: #f8f9fc;
            border: 2px solid #667eea;
            border-radius: 10px;
            padding: 10px 20px;
            font-size: 24px;
            font-weight: 700;
            display: inline-block;
            margin-bottom: 20px;
        }
        
        .material-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            color: white;
        }
        
        .material-rm { background: #4e73df; }
        .material-pm { background: #1cc88a; }
        .material-fg { background: #36b9cc; }
        
        .durasi-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
        }
        
        .durasi-angka {
            font-size: 36px;
            font-weight: 700;
        }
        
        .btn-action {
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        @media print {
            .no-print {
                display: none;
            }
            .card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
            .vehicle-plate {
                border: 1px solid #000;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <div>
                <h2 class="mb-1"><i class="bi bi-truck"></i> Detail Residental</h2>
                <p class="text-muted mb-0">Informasi lengkap residental time</p>
            </div>
            <div>
                <a href="residental.php" class="btn btn-secondary btn-action">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
                <?php if($residental['status'] != 'Selesai'): ?>
                <a href="residental.php?edit=<?php echo $residental['id']; ?>" class="btn btn-warning btn-action">
                    <i class="bi bi-pencil"></i> Edit
                </a>
                <?php endif; ?>
                <button onclick="window.print()" class="btn btn-primary btn-action">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>
        
        <!-- Vehicle Info -->
        <div class="text-center mb-4">
            <div class="vehicle-plate">
                <?php echo $residental['no_mobil']; ?>
            </div>
            <div class="mt-2">
                <span class="material-badge material-<?php 
                    echo $residental['material_type'] == 'Raw Material' ? 'rm' : 
                        ($residental['material_type'] == 'Packaging Material' ? 'pm' : 'fg'); 
                ?>">
                    <?php echo $residental['material_type']; ?>
                </span>
                
                <?php if($residental['status'] == 'Waiting'): ?>
                    <span class="status-badge status-waiting ms-2">
                        <i class="bi bi-clock"></i> Waiting
                    </span>
                <?php elseif($residental['status'] == 'Proses Bongkar'): ?>
                    <span class="status-badge status-proses ms-2">
                        <i class="bi bi-arrow-repeat"></i> Proses Bongkar
                    </span>
                <?php else: ?>
                    <span class="status-badge status-selesai ms-2">
                        <i class="bi bi-check-circle"></i> Selesai
                    </span>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="row">
            <!-- Main Info -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informasi Residental</h5>
                    </div>
                    <div class="card-body">
                        <table class="info-table">
                            <tr>
                                <td>Residental ID</td>
                                <td><strong><?php echo $residental['residental_id']; ?></strong></td>
                            </tr>
                            <tr>
                                <td>No. Mobil</td>
                                <td><?php echo $residental['no_mobil']; ?></td>
                            </tr>
                            <tr>
                                <td>Tipe Material</td>
                                <td><?php echo $residental['material_type']; ?></td>
                            </tr>
                            <tr>
                                <td>Jumlah Personil</td>
                                <td><?php echo $residental['jumlah_personil'] ?: '0'; ?> orang</td>
                            </tr>
                            <tr>
                                <td>Status</td>
                                <td><?php echo $residental['status']; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- Timeline -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-clock-history"></i> Timeline</h5>
                    </div>
                    <div class="card-body">
                        <table class="info-table">
                            <tr>
                                <td>Kedatangan / Registrasi</td>
                                <td><strong><?php echo date('d/m/Y H:i:s', strtotime($residental['kedatangan_registrasi'])); ?></strong></td>
                            </tr>
                            <tr>
                                <td>Mulai Proses Bongkar</td>
                                <td>
                                    <?php if($residental['mulai_proses_bongkar']): ?>
                                        <?php echo date('d/m/Y H:i:s', strtotime($residental['mulai_proses_bongkar'])); ?>
                                    <?php else: ?>
                                        <span class="text-muted">Belum dimulai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td>Selesai Bongkar</td>
                                <td>
                                    <?php if($residental['selesai_bongkar']): ?>
                                        <?php echo date('d/m/Y H:i:s', strtotime($residental['selesai_bongkar'])); ?>
                                    <?php else: ?>
                                        <span class="text-muted">Belum selesai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td>Created At</td>
                                <td><?php echo date('d/m/Y H:i:s', strtotime($residental['created_at'])); ?></td>
                            </tr>
                            <tr>
                                <td>Created By</td>
                                <td><?php echo $residental['created_by_username'] ?: '-'; ?></td>
                            </tr>
                            <?php if($residental['updated_at']): ?>
                            <tr>
                                <td>Last Updated</td>
                                <td><?php echo date('d/m/Y H:i:s', strtotime($residental['updated_at'])); ?></td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Durasi Card -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-hourglass-split"></i> Durasi Bongkar</h5>
                    </div>
                    <div class="card-body">
                        <div class="durasi-box">
                            <?php if($residental['durasi_menit']): ?>
                                <div class="durasi-angka"><?php echo $residental['durasi_menit']; ?></div>
                                <div>menit</div>
                                <div class="mt-2">
                                    <?php 
                                        $jam = floor($residental['durasi_menit'] / 60);
                                        $menit = $residental['durasi_menit'] % 60;
                                        if ($jam > 0) {
                                            echo "({$jam} jam {$menit} menit)";
                                        }
                                    ?>
                                </div>
                            <?php elseif($residental['mulai_proses_bongkar'] && !$residental['selesai_bongkar']): ?>
                                <div class="durasi-angka">Proses</div>
                                <div>Bongkar sedang berlangsung</div>
                            <?php else: ?>
                                <div class="durasi-angka">-</div>
                                <div>Belum ada data</div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if($residental['status'] == 'Waiting'): ?>
                        <div class="mt-4 text-center">
                            <a href="residental.php?start=<?php echo $residental['id']; ?>" class="btn btn-primary w-100">
                                <i class="bi bi-play-fill"></i> Mulai Bongkar
                            </a>
                        </div>
                        <?php elseif($residental['status'] == 'Proses Bongkar'): ?>
                        <div class="mt-4 text-center">
                            <a href="residental.php?finish=<?php echo $residental['id']; ?>" class="btn btn-success w-100">
                                <i class="bi bi-stop-fill"></i> Selesai Bongkar
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="card mt-4 no-print">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-gear"></i> Aksi</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <?php if($residental['status'] != 'Selesai'): ?>
                            <a href="residental.php?edit=<?php echo $residental['id']; ?>" class="btn btn-warning">
                                <i class="bi bi-pencil"></i> Edit Data
                            </a>
                            <?php endif; ?>
                            
                            <?php if(isAdmin()): ?>
                            <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $residental['id']; ?>)" class="btn btn-danger">
                                <i class="bi bi-trash"></i> Hapus Data
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Data residental akan dihapus permanent!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e74a3b',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'residental.php?delete=' + id;
                }
            });
        }
    </script>
</body>
</html>