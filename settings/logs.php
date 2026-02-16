<?php
// ============================================
// SETTINGS/LOGS.PHP - Activity Logs
// ============================================
require_once dirname(__DIR__) . '/config/config.php';

if (!isAdmin()) {
    // Jika base_url tidak didefinisikan, gunakan path relatif
    $redirect = (function_exists('base_url')) ? base_url('index.php') : '../index.php';
    header("Location: $redirect");
    exit();
}

$pageTitle = 'Activity Logs - WMS System';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar.php';

$database = new Database();
$db = $database->getConnection();

// Get logs with filter
$user_id = isset($_GET['user_id']) ? $_GET['user_id'] : '';
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

$query = "SELECT l.*, u.username, u.full_name 
          FROM user_logs l
          LEFT JOIN users u ON l.user_id = u.id
          WHERE DATE(l.created_at) = :date";
          
if ($user_id) {
    $query .= " AND l.user_id = :user_id";
}

$query .= " ORDER BY l.created_at DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':date', $date);
if ($user_id) {
    $stmt->bindParam(':user_id', $user_id);
}
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get users for filter
$query = "SELECT id, username, full_name FROM users ORDER BY username";
$stmt = $db->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Content area -->
<div class="content">
    <div class="navbar-top">
        <div>
            <h5 class="mb-0"><i class="bi bi-journal-text me-2" style="color: #667eea;"></i> Activity Logs</h5>
            <p class="text-muted mb-0 mt-1">Riwayat aktivitas pengguna dalam sistem</p>
        </div>
        <div>
            <span class="badge bg-primary p-3"><i class="bi bi-calendar"></i> <?php echo date('d F Y'); ?></span>
        </div>
    </div>

    <!-- Filter -->
    <div class="filter-card">
        <h5 class="mb-4"><i class="bi bi-funnel me-2" style="color: #667eea;"></i> Filter Logs</h5>
        <form method="GET" class="row align-items-end">
            <div class="col-md-4">
                <label class="form-label">Tanggal</label>
                <input type="date" class="form-control" name="date" value="<?php echo $date; ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">User</label>
                <select class="form-select" name="user_id">
                    <option value="">Semua User</option>
                    <?php foreach($users as $user): ?>
                    <option value="<?php echo $user['id']; ?>" <?php echo $user_id == $user['id'] ? 'selected' : ''; ?>>
                        <?php echo $user['username']; ?> - <?php echo $user['full_name']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Tampilkan
                </button>
            </div>
        </form>
    </div>

    <!-- Logs Table -->
    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">
                <i class="bi bi-clock-history me-2" style="color: #667eea;"></i>
                Riwayat Aktivitas - <?php echo date('d F Y', strtotime($date)); ?>
            </h5>
            <span class="badge-total">
                <i class="bi bi-database"></i> Total: <?php echo count($logs); ?> Logs
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover" id="logsTable">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Table</th>
                        <th>Record ID</th>
                        <th>IP Address</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($logs) > 0): ?>
                        <?php foreach($logs as $log): ?>
                        <tr>
                            <td><?php echo date('H:i:s', strtotime($log['created_at'])); ?></td>
                            <td>
                                <span class="fw-bold"><?php echo htmlspecialchars($log['username']); ?></span><br>
                                <small class="text-muted"><?php echo htmlspecialchars($log['full_name']); ?></small>
                            </td>
                            <td>
                                <?php
                                $badge_class = 'secondary';
                                if (strpos($log['action'], 'Add') !== false) $badge_class = 'success';
                                if (strpos($log['action'], 'Update') !== false) $badge_class = 'warning';
                                if (strpos($log['action'], 'Delete') !== false) $badge_class = 'danger';
                                if (strpos($log['action'], 'Login') !== false) $badge_class = 'info';
                                if (strpos($log['action'], 'Logout') !== false) $badge_class = 'secondary';
                                ?>
                                <span class="badge bg-<?php echo $badge_class; ?>"><?php echo $log['action']; ?></span>
                            </td>
                            <td><?php echo $log['table_name']; ?></td>
                            <td><?php echo $log['record_id']; ?></td>
                            <td><code><?php echo $log['ip_address']; ?></code></td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick='showDetail(<?php echo json_encode($log); ?>)' title="Lihat Detail">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                                <h6 class="mt-3">Tidak ada log aktivitas</h6>
                                <p class="text-muted">Untuk tanggal <?php echo date('d F Y', strtotime($date)); ?></p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Detail -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detail Log</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="fw-bold">Old Data:</label>
                    <pre id="oldData" class="bg-light p-2 rounded" style="max-height: 200px; overflow: auto;"></pre>
                </div>
                <div class="mb-3">
                    <label class="fw-bold">New Data:</label>
                    <pre id="newData" class="bg-light p-2 rounded" style="max-height: 200px; overflow: auto;"></pre>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<style>
.filter-card, .table-card {
    background: white;
    border-radius: 20px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    margin-bottom: 30px;
    border: 1px solid rgba(0,0,0,0.05);
}

.badge-total {
    background: #667eea;
    color: white;
    padding: 10px 20px;
    border-radius: 20px;
    font-size: 14px;
    display: inline-block;
}

pre {
    white-space: pre-wrap;
    word-wrap: break-word;
    font-size: 12px;
}

.table th {
    background: #f8f9fc;
    color: #555;
    font-weight: 600;
}
</style>

<script>
function showDetail(log) {
    document.getElementById('oldData').textContent = log.old_data || 'Tidak ada data lama';
    document.getElementById('newData').textContent = log.new_data || 'Tidak ada data baru';
    
    var modal = new bootstrap.Modal(document.getElementById('detailModal'));
    modal.show();
}

$(document).ready(function() {
    $('#logsTable').DataTable({
        pageLength: 50,
        order: [[0, 'desc']],
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Tidak ada data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            zeroRecords: "Tidak ditemukan data",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Next",
                previous: "Prev"
            }
        }
    });
});
</script>

<?php
$scripts = '
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
';
include dirname(__DIR__) . '/layouts/footer.php';
?>