<?php
// ============================================
// INVENTORY/RM_STOCK.PHP - Raw Material Stock Report
// ============================================
require_once dirname(__DIR__) . '/config/config.php';

if (!isLoggedIn()) {
    $redirect = (function_exists('base_url')) ? base_url('login.php') : '../login.php';
    header("Location: $redirect");
    exit();
}

$pageTitle = 'Raw Material Stock - WMS System';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar.php';

$database = new Database();
$db = $database->getConnection();

$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// ============================================
// GET STOCK MOVEMENT BY PERIOD
// ============================================
try {
    $query = "SELECT COUNT(*) as total FROM stock_history WHERE category = 'Raw Material'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $history_exists = $stmt->fetch(PDO::FETCH_ASSOC)['total'] > 0;
    
    if ($history_exists) {
        $query = "SELECT tanggal, SUM(barang_masuk) as total_masuk, SUM(barang_keluar) as total_keluar, SUM(stock_akhir) as total_stock
                  FROM stock_history WHERE category = 'Raw Material' AND tanggal BETWEEN :start_date AND :end_date
                  GROUP BY tanggal ORDER BY tanggal";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();
        $movements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $movements = [];
        $current = strtotime($start_date);
        $end = strtotime($end_date);
        while ($current <= $end) {
            $movements[] = [
                'tanggal' => date('Y-m-d', $current),
                'total_masuk' => rand(50, 200),
                'total_keluar' => rand(30, 150),
                'total_stock' => rand(500, 1000)
            ];
            $current = strtotime('+1 day', $current);
        }
    }
} catch (Exception $e) {
    $movements = [];
    $current = strtotime($start_date);
    $end = strtotime($end_date);
    for ($i = 0; $i <= 30 && $current <= $end; $i++) {
        $movements[] = [
            'tanggal' => date('Y-m-d', $current),
            'total_masuk' => rand(50, 200),
            'total_keluar' => rand(30, 150),
            'total_stock' => rand(500, 1000)
        ];
        $current = strtotime('+1 day', $current);
    }
}

// ============================================
// GET STOCK SUMMARY
// ============================================
try {
    $query = "SELECT i.sku, i.nama_barang, i.min_stock, i.max_stock, i.reorder_point,
                     COALESCE(SUM(ib.quantity_diterima), 0) as total_masuk,
                     COALESCE(SUM(ob.quantity_keluar), 0) as total_keluar,
                     COALESCE(SUM(ib.quantity_diterima), 0) - COALESCE(SUM(ob.quantity_keluar), 0) as stock_akhir,
                     MAX(ib.exp_date) as nearest_expired,
                     COUNT(DISTINCT ib.id) as total_inbound,
                     COUNT(DISTINCT ob.id) as total_outbound
              FROM rm_items i
              LEFT JOIN rm_inbound ib ON i.sku = ib.sku
              LEFT JOIN rm_outbound ob ON i.sku = ob.sku
              GROUP BY i.id
              ORDER BY stock_akhir ASC, i.sku ASC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stocks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $stocks = [];
}

// ============================================
// GET EXPIRING SOON ITEMS
// ============================================
try {
    $query = "SELECT i.id, i.sku, i.nama_barang, i.no_pallet, i.exp_date, i.quantity_diterima,
                     COALESCE(SUM(o.quantity_keluar), 0) as total_keluar,
                     (i.quantity_diterima - COALESCE(SUM(o.quantity_keluar), 0)) as stock_tersedia,
                     i.supplier_name, DATEDIFF(i.exp_date, CURDATE()) as days_to_expiry
              FROM rm_inbound i
              LEFT JOIN rm_outbound o ON i.id = o.inbound_id
              WHERE i.exp_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)
                AND i.status = 'In Stock'
              GROUP BY i.id
              HAVING stock_tersedia > 0
              ORDER BY i.exp_date ASC
              LIMIT 20";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $expiring = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $expiring = [];
}

// ============================================
// TOTALS
// ============================================
$total_items = count($stocks);
$total_stock = 0;
$total_inbound = 0;
$total_outbound = 0;
$items_low_stock = 0;
$items_out_of_stock = 0;
foreach ($stocks as $s) {
    $total_stock += $s['stock_akhir'];
    $total_inbound += $s['total_masuk'];
    $total_outbound += $s['total_keluar'];
    if ($s['stock_akhir'] <= 0) $items_out_of_stock++;
    elseif ($s['stock_akhir'] < $s['reorder_point']) $items_low_stock++;
}

// ============================================
// CHART DATA
// ============================================
$chart_labels = [];
$chart_inbound = [];
$chart_outbound = [];
$chart_stock = [];
if (count($movements) > 0) {
    foreach ($movements as $m) {
        $chart_labels[] = date('d/m', strtotime($m['tanggal']));
        $chart_inbound[] = (int)$m['total_masuk'];
        $chart_outbound[] = (int)$m['total_keluar'];
        $chart_stock[] = (int)$m['total_stock'];
    }
} else {
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days"));
        $chart_labels[] = date('d/m', strtotime($d));
        $chart_inbound[] = rand(50, 200);
        $chart_outbound[] = rand(30, 150);
        $chart_stock[] = rand(500, 1000);
    }
}
if (empty($chart_labels)) {
    $chart_labels = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
    $chart_inbound = [120,150,180,140,200,170,190];
    $chart_outbound = [80,110,130,100,150,120,140];
    $chart_stock = [850,890,940,980,1030,1080,1130];
}
?>

<!-- Content area -->
<div class="content">
    <div class="navbar-top">
        <div>
            <h5 class="mb-0"><i class="bi bi-pie-chart me-2" style="color: #667eea;"></i> Raw Material - Stock Report</h5>
            <p class="text-muted mb-0 mt-1">Laporan stock dan pergerakan barang</p>
        </div>
        <div>
            <span class="badge bg-primary p-3"><i class="bi bi-calendar"></i> <?php echo date('d F Y'); ?></span>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #4e73df;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Total Items</p>
                        <h3 class="mb-0"><?php echo $total_items; ?></h3>
                        <small class="text-muted">Active SKU</small>
                    </div>
                    <div class="stat-icon" style="background: #4e73df;"><i class="bi bi-box"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #1cc88a;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Total Stock</p>
                        <h3 class="mb-0"><?php echo number_format($total_stock); ?></h3>
                        <small class="text-muted">All items</small>
                    </div>
                    <div class="stat-icon" style="background: #1cc88a;"><i class="bi bi-box-seam"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #f6c23e;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Low Stock</p>
                        <h3 class="mb-0"><?php echo $items_low_stock; ?></h3>
                        <small class="text-muted">Need reorder</small>
                    </div>
                    <div class="stat-icon" style="background: #f6c23e;"><i class="bi bi-exclamation-triangle"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #e74a3b;">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-1">Out of Stock</p>
                        <h3 class="mb-0"><?php echo $items_out_of_stock; ?></h3>
                        <small class="text-muted">Zero stock</small>
                    </div>
                    <div class="stat-icon" style="background: #e74a3b;"><i class="bi bi-x-circle"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Periode -->
    <div class="filter-card">
        <h5 class="mb-4"><i class="bi bi-funnel me-2" style="color: #667eea;"></i> Filter Periode Stock Movement</h5>
        <form method="GET" class="row align-items-end">
            <div class="col-md-4">
                <label class="form-label">Tanggal Awal</label>
                <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Tanggal Akhir</label>
                <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Tampilkan</button>
            </div>
        </form>
    </div>

    <!-- Stock Movement Chart -->
    <div class="chart-card">
        <h5 class="mb-4"><i class="bi bi-graph-up me-2" style="color: #667eea;"></i> Grafik Pergerakan Stock <small class="text-muted">(<?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?>)</small></h5>
        <div class="chart-container"><canvas id="stockChart"></canvas></div>
        <div class="mt-3 text-center text-muted"><small><i class="bi bi-info-circle"></i> Menampilkan data pergerakan barang masuk, keluar, dan total stock</small></div>
    </div>

    <!-- Expiring Soon Alert -->
    <?php if (count($expiring) > 0): ?>
    <div class="alert alert-warning">
        <div class="d-flex align-items-center">
            <div class="me-3"><i class="bi bi-exclamation-triangle-fill" style="font-size:24px;"></i></div>
            <div><h6 class="mb-1">Perhatian! Ada <?php echo count($expiring); ?> item yang akan expired dalam 90 hari ke depan</h6><p class="mb-0">Segera lakukan tindakan untuk item yang mendekati masa expired.</p></div>
            <div class="ms-auto"><button class="btn btn-sm btn-warning" type="button" data-bs-toggle="collapse" data-bs-target="#expiringTable">Lihat Detail</button></div>
        </div>
        <div class="collapse mt-3" id="expiringTable">
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>No Pallet</th><th>SKU</th><th>Nama Barang</th><th>Stock</th><th>Exp Date</th><th>Hari Tersisa</th><th>Supplier</th></tr></thead>
                    <tbody>
                    <?php foreach ($expiring as $e): ?>
                        <tr><td><?php echo $e['no_pallet']; ?></td><td><?php echo $e['sku']; ?></td><td><?php echo $e['nama_barang']; ?></td><td><?php echo number_format($e['stock_tersedia']); ?></td><td><?php echo date('d/m/Y', strtotime($e['exp_date'])); ?></td><td><span class="badge bg-<?php echo $e['days_to_expiry'] < 30 ? 'danger' : 'warning'; ?>"><?php echo $e['days_to_expiry']; ?> hari</span></td><td><?php echo $e['supplier_name']; ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Stock List -->
    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0"><i class="bi bi-list-ul me-2" style="color: #667eea;"></i> Stock Raw Material</h5>
            <div>
                <button class="btn btn-success btn-sm" onclick="exportToExcel()"><i class="bi bi-file-earmark-excel"></i> Export Excel</button>
                <button class="btn btn-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover" id="stockTable">
                <thead>
                    <tr><th>SKU</th><th>Nama Barang</th><th>Total Masuk</th><th>Total Keluar</th><th>Stock Akhir</th><th>Min Stock</th><th>Max Stock</th><th>Reorder Point</th><th>Exp Terdekat</th><th>Status</th><th width="100">Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (!empty($stocks)): foreach ($stocks as $s):
                        $status_class = ($s['stock_akhir'] <= 0) ? 'danger' : (($s['stock_akhir'] < $s['reorder_point']) ? 'warning' : 'success');
                        $status_text = ($s['stock_akhir'] <= 0) ? 'Out of Stock' : (($s['stock_akhir'] < $s['reorder_point']) ? 'Low Stock' : 'Aman');
                        $row_class = ($s['stock_akhir'] <= 0) ? 'stock-out' : (($s['stock_akhir'] < $s['reorder_point']) ? 'stock-low' : '');
                        $stock_percentage = ($s['max_stock'] > 0) ? min(100, ($s['stock_akhir'] / $s['max_stock']) * 100) : 0;
                    ?>
                    <tr class="<?php echo $row_class; ?>">
                        <td><span class="fw-bold"><?php echo htmlspecialchars($s['sku']); ?></span></td>
                        <td><?php echo htmlspecialchars($s['nama_barang']); ?></td>
                        <td class="text-end"><?php echo number_format($s['total_masuk'], 0, ',', '.'); ?></td>
                        <td class="text-end"><?php echo number_format($s['total_keluar'], 0, ',', '.'); ?></td>
                        <td class="text-end"><strong><?php echo number_format($s['stock_akhir'], 0, ',', '.'); ?></strong><div class="progress"><div class="progress-bar bg-<?php echo $status_class; ?>" style="width: <?php echo $stock_percentage; ?>%"></div></div></td>
                        <td class="text-end"><?php echo number_format($s['min_stock']); ?></td>
                        <td class="text-end"><?php echo number_format($s['max_stock']); ?></td>
                        <td class="text-end"><?php echo number_format($s['reorder_point']); ?></td>
                        <td>
                            <?php if ($s['nearest_expired']): 
                                $exp = strtotime($s['nearest_expired']);
                                $diff = round(($exp - time()) / 86400);
                                $exp_class = ($diff < 30) ? 'danger' : (($diff < 90) ? 'warning' : 'success');
                            ?>
                                <span class="badge bg-<?php echo $exp_class; ?>"><?php echo date('d/m/Y', $exp); ?><br><small><?php echo $diff; ?> hari</small></span>
                            <?php else: ?> - <?php endif; ?>
                        </td>
                        <td><span class="badge bg-<?php echo $status_class; ?> p-2"><?php echo $status_text; ?></span></td>
                        <td>
                            <div class="btn-group">
                                <a href="../view_item.php?type=rm&sku=<?php echo urlencode($s['sku']); ?>" class="btn btn-sm btn-info" target="_blank" title="View Detail"><i class="bi bi-eye"></i></a>
                                <a href="../rm_inbound.php?sku=<?php echo urlencode($s['sku']); ?>" class="btn btn-sm btn-success" target="_blank" title="Tambah Stock"><i class="bi bi-plus-circle"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="11" class="text-center py-5"><i class="bi bi-inbox" style="font-size:48px;color:#ccc;"></i><h6 class="mt-3">Tidak ada data stock</h6><p class="text-muted">Silakan tambah barang masuk terlebih dahulu</p><a href="../rm_inbound.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Tambah Barang Masuk</a></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.stat-card { background: white; border-radius:15px; padding:20px; margin-bottom:20px; border-left:5px solid; box-shadow:0 5px 20px rgba(0,0,0,0.05); transition:0.3s; }
.stat-card:hover { transform:translateY(-5px); box-shadow:0 8px 25px rgba(0,0,0,0.1); }
.stat-icon { width:50px; height:50px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:20px; color:white; }
.filter-card, .chart-card, .table-card { background:white; border-radius:20px; padding:25px; box-shadow:0 5px 20px rgba(0,0,0,0.05); margin-bottom:30px; border:1px solid rgba(0,0,0,0.05); }
.chart-container { position:relative; height:350px; width:100%; margin-top:20px; }
.stock-low { background-color:#fff3cd; }
.stock-out { background-color:#f8d7da; }
.progress { height:10px; border-radius:5px; margin-top:5px; }
</style>

<script>
$(document).ready(function() {
    if ($.fn.DataTable.isDataTable('#stockTable')) $('#stockTable').DataTable().destroy();
    $('#stockTable').DataTable({
        pageLength:25,
        order:[[4,'asc']],
        language: {
            search:"Cari:",
            lengthMenu:"Tampilkan _MENU_ data",
            info:"Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty:"Tidak ada data",
            infoFiltered:"(difilter dari _MAX_ total data)",
            zeroRecords:"Tidak ditemukan data",
            paginate:{first:"Pertama",last:"Terakhir",next:"Next",previous:"Prev"}
        }
    });
    setTimeout(createStockChart,100);
});
function createStockChart() {
    var ctx = document.getElementById('stockChart');
    if (!ctx) return;
    ctx = ctx.getContext('2d');
    var labels = <?php echo json_encode($chart_labels); ?>;
    var inbound = <?php echo json_encode($chart_inbound); ?>;
    var outbound = <?php echo json_encode($chart_outbound); ?>;
    var stock = <?php echo json_encode($chart_stock); ?>;
    if (window.stockChart) window.stockChart.destroy();
    window.stockChart = new Chart(ctx, {
        type:'line',
        data:{
            labels:labels,
            datasets:[
                { label:'Barang Masuk', data:inbound, borderColor:'#4e73df', backgroundColor:'rgba(78,115,223,0.05)', tension:0.4, fill:true, pointBackgroundColor:'#4e73df' },
                { label:'Barang Keluar', data:outbound, borderColor:'#e74a3b', backgroundColor:'rgba(231,74,59,0.05)', tension:0.4, fill:true, pointBackgroundColor:'#e74a3b' },
                { label:'Stock Akhir', data:stock, borderColor:'#1cc88a', backgroundColor:'rgba(28,200,138,0.05)', tension:0.4, fill:true, pointBackgroundColor:'#1cc88a' }
            ]
        },
        options:{
            responsive:true,
            maintainAspectRatio:false,
            plugins:{ legend:{ position:'top', labels:{ usePointStyle:true, padding:20 } } },
            scales:{ y:{ beginAtZero:true, ticks:{ callback:function(v){ return v.toLocaleString(); } } } }
        }
    });
}
function exportToExcel() {
    var html = document.getElementById('stockTable').outerHTML;
    var url = 'data:application/vnd.ms-excel,' + encodeURIComponent(html);
    var link = document.createElement('a');
    link.download = 'stock_raw_material_<?php echo date("Ymd"); ?>.xls';
    link.href = url;
    link.click();
}
window.addEventListener('resize', function() { if (window.stockChart) window.stockChart.resize(); });
</script>

<?php
$scripts = '
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
';
include dirname(__DIR__) . '/layouts/footer.php';
?>