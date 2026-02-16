<?php
// ============================================
// INDEX.PHP - Dashboard WMS System
// ============================================
require_once 'config/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$pageTitle = 'Dashboard - WMS System';

// Debug role (opsional, bisa dihapus setelah testing)
// echo '<!-- Role saat ini: ' . htmlspecialchars($_SESSION['role'] ?? 'unknown') . ' -->';

include 'layouts/header.php';
include 'layouts/sidebar.php';

$db = getConnection();

// Get summary statistics
$stats = [];

// Total Raw Material Stock
$query = "SELECT COALESCE(SUM(ib.quantity_diterima) - COALESCE(SUM(ob.quantity_keluar), 0), 0) as total 
          FROM rm_items i
          LEFT JOIN rm_inbound ib ON i.sku = ib.sku
          LEFT JOIN rm_outbound ob ON i.sku = ob.sku";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['rm_stock'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total Packaging Material Stock
$query = "SELECT COALESCE(SUM(ib.quantity_diterima) - COALESCE(SUM(ob.quantity_keluar), 0), 0) as total 
          FROM pm_items i
          LEFT JOIN pm_inbound ib ON i.sku = ib.sku
          LEFT JOIN pm_outbound ob ON i.sku = ob.sku";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['pm_stock'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// ============================================
// Total Finish Goods Stock (menggunakan fg_database)
// ============================================
try {
    // Cek apakah tabel fg_database ada
    $query = "SELECT 1 FROM fg_database LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    // Jika ada, hitung total stok finish goods
    $query = "SELECT COALESCE(SUM(ib.quantity_diterima) - COALESCE(SUM(ob.quantity_keluar), 0), 0) as total 
              FROM fg_database i
              LEFT JOIN fg_inbound ib ON i.sku = ib.sku
              LEFT JOIN fg_outbound ob ON i.sku = ob.sku";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['fg_stock'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch (PDOException $e) {
    $stats['fg_stock'] = 0;
}

// Today's Inbound
$query = "SELECT 
            (SELECT COUNT(*) FROM rm_inbound WHERE DATE(tanggal_terima) = CURDATE()) as rm_in,
            (SELECT COUNT(*) FROM pm_inbound WHERE DATE(tanggal_terima) = CURDATE()) as pm_in,
            (SELECT COUNT(*) FROM fg_inbound WHERE DATE(tanggal_terima) = CURDATE()) as fg_in";
$stmt = $db->prepare($query);
$stmt->execute();
$inbound_today = $stmt->fetch(PDO::FETCH_ASSOC);
$stats['inbound_today'] = array_sum($inbound_today);

// Today's Outbound
$query = "SELECT 
            (SELECT COUNT(*) FROM rm_outbound WHERE DATE(tanggal_keluar) = CURDATE()) as rm_out,
            (SELECT COUNT(*) FROM pm_outbound WHERE DATE(tanggal_keluar) = CURDATE()) as pm_out,
            (SELECT COUNT(*) FROM fg_outbound WHERE DATE(tanggal_keluar) = CURDATE()) as fg_out";
$stmt = $db->prepare($query);
$stmt->execute();
$outbound_today = $stmt->fetch(PDO::FETCH_ASSOC);
$stats['outbound_today'] = array_sum($outbound_today);

// Residentals Today
$query = "SELECT COUNT(*) as total FROM residental_time WHERE DATE(created_at) = CURDATE()";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['residental_today'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Estimasi Kebutuhan Raw Material
$query = "SELECT i.*, 
                 COALESCE(SUM(ib.quantity_diterima) - COALESCE(SUM(ob.quantity_keluar), 0), 0) as stock,
                 COALESCE(i.reorder_point, 50) as reorder_point
          FROM rm_items i
          LEFT JOIN rm_inbound ib ON i.sku = ib.sku
          LEFT JOIN rm_outbound ob ON i.sku = ob.sku
          GROUP BY i.id
          HAVING stock < reorder_point
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$estimasi_rm = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Residentals Today List
$query = "SELECT * FROM residental_time WHERE DATE(created_at) = CURDATE() ORDER BY created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$residentials = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare data for pie chart (ensure they are numbers)
$rm_stock = (float)$stats['rm_stock'] ?: 100;
$pm_stock = (float)$stats['pm_stock'] ?: 80;
$fg_stock = (float)$stats['fg_stock'] ?: 60;
?>

<!-- Content area - tambahkan class main-content agar kompatibel dengan sidebar.js -->
<div class="main-content content">
    <div class="navbar-top">
        <h5 class="mb-0">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
        </h5>
        <div>
            <span class="text-muted me-3">
                <i class="bi bi-calendar"></i> <?php echo date('d F Y'); ?>
            </span>
            <span class="badge bg-primary"><?php echo ucfirst($_SESSION['role']); ?></span>
        </div>
    </div>

    <h2 class="page-title">Dashboard Overview</h2>

    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #4e73df;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Raw Material</p>
                        <h3 class="mb-0"><?php echo number_format($stats['rm_stock']); ?></h3>
                        <small class="text-muted">Total Stock</small>
                    </div>
                    <div class="stat-icon" style="background: #4e73df;">
                        <i class="bi bi-box"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #1cc88a;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Packaging</p>
                        <h3 class="mb-0"><?php echo number_format($stats['pm_stock']); ?></h3>
                        <small class="text-muted">Total Stock</small>
                    </div>
                    <div class="stat-icon" style="background: #1cc88a;">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #36b9cc;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Finish Goods</p>
                        <h3 class="mb-0"><?php echo number_format($stats['fg_stock']); ?></h3>
                        <small class="text-muted">Total Stock</small>
                    </div>
                    <div class="stat-icon" style="background: #36b9cc;">
                        <i class="bi bi-cube"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #f6c23e;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Today's Activity</p>
                        <h3 class="mb-0"><?php echo $stats['inbound_today'] + $stats['outbound_today']; ?></h3>
                        <small>In: <?php echo $stats['inbound_today']; ?> | Out: <?php echo $stats['outbound_today']; ?></small>
                    </div>
                    <div class="stat-icon" style="background: #f6c23e;">
                        <i class="bi bi-activity"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row">
        <div class="col-xl-8">
            <div class="chart-container">
                <h5 class="mb-4">
                    <i class="bi bi-graph-up me-2"></i> Stock Movement
                    <small class="text-muted">Last 7 Days</small>
                </h5>
                <div style="height: 300px;">
                    <canvas id="stockChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="chart-container">
                <h5 class="mb-4">
                    <i class="bi bi-pie-chart me-2"></i> Stock Distribution
                </h5>
                <div style="height: 300px;">
                    <canvas id="pieChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables Row -->
    <div class="row">
        <div class="col-xl-6">
            <div class="table-container">
                <h5 class="mb-4">
                    <i class="bi bi-exclamation-triangle me-2 text-warning"></i> Estimasi Kebutuhan
                    <small class="text-muted">Raw Material</small>
                </h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Nama Barang</th>
                                <th>Stock</th>
                                <th>Reorder Point</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($estimasi_rm as $item): ?>
                            <tr>
                                <td><span class="fw-bold"><?php echo $item['sku']; ?></span></td>
                                <td><?php echo $item['nama_barang']; ?></td>
                                <td><?php echo number_format($item['stock']); ?></td>
                                <td><?php echo $item['reorder_point']; ?></td>
                                <td>
                                    <span class="badge bg-warning text-dark">Need Reorder</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(count($estimasi_rm) == 0): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4">
                                    <i class="bi bi-check-circle text-success" style="font-size: 24px;"></i>
                                    <p class="mt-2 mb-0">Semua stock dalam kondisi aman</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="table-container">
                <h5 class="mb-4">
                    <i class="bi bi-truck me-2 text-primary"></i> Residentals Today
                </h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>No Mobil</th>
                                <th>Type</th>
                                <th>Registrasi</th>
                                <th>Status</th>
                                <th>Personil</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($residentials as $res): ?>
                            <tr>
                                <td><span class="fw-bold"><?php echo $res['no_mobil']; ?></span></td>
                                <td><?php echo $res['material_type']; ?></td>
                                <td><?php echo date('H:i', strtotime($res['kedatangan_registrasi'])); ?></td>
                                <td>
                                    <?php if($res['selesai_bongkar']): ?>
                                        <span class="badge bg-success">Selesai</span>
                                    <?php elseif($res['mulai_proses_bongkar']): ?>
                                        <span class="badge bg-primary">Proses</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Waiting</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $res['jumlah_personil']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(count($residentials) == 0): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4">
                                    <i class="bi bi-calendar text-muted" style="font-size: 24px;"></i>
                                    <p class="mt-2 mb-0">Tidak ada residental hari ini</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Simple charts for demo
    var ctx = document.getElementById('stockChart').getContext('2d');
    var stockChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
            datasets: [{
                label: 'Barang Masuk',
                data: [12, 19, 15, 17, 14, 13, 15],
                borderColor: '#4e73df',
                backgroundColor: 'rgba(78, 115, 223, 0.05)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Barang Keluar',
                data: [8, 12, 10, 15, 11, 9, 12],
                borderColor: '#1cc88a',
                backgroundColor: 'rgba(28, 200, 138, 0.05)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            }
        }
    });

    var ctx2 = document.getElementById('pieChart').getContext('2d');
    var pieChart = new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: ['Raw Material', 'Packaging', 'Finish Goods'],
            datasets: [{
                data: [
                    <?php echo $rm_stock; ?>,
                    <?php echo $pm_stock; ?>,
                    <?php echo $fg_stock; ?>
                ],
                backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            },
            cutout: '70%'
        }
    });
</script>

<?php
include 'layouts/footer.php';
?>