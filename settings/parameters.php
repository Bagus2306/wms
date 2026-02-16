<?php
// ============================================
// SETTINGS/PARAMETERS.PHP - Parameter Estimasi Kebutuhan
// ============================================
require_once dirname(__DIR__) . '/config/config.php';

if (!isAdmin()) {
    header("Location: " . (function_exists('base_url') ? base_url('index.php') : '/wms/index.php'));
    exit();
}

$pageTitle = 'Parameter Estimasi Kebutuhan - WMS System';

// Include header dan sidebar
include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar.php';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// ============================================
// HANDLE DELETE PARAMETER
// ============================================
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];
        
        $query = "DELETE FROM estimasi_parameters WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Delete Parameter', 'estimasi_parameters', $id);
            $success = "Parameter berhasil dihapus!";
        }
        
        header("Location: parameters.php?success=deleted");
        exit();
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE EDIT - GET DATA
// ============================================
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $query = "SELECT * FROM estimasi_parameters WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ============================================
// HANDLE UPDATE PARAMETER
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    try {
        $id = $_POST['id'];
        $material_type = $_POST['material_type'];
        $parameter_name = $_POST['parameter_name'];
        $parameter_value = $_POST['parameter_value'];
        $description = $_POST['description'];
        
        $query = "UPDATE estimasi_parameters SET 
                  material_type = :material_type,
                  parameter_name = :parameter_name,
                  parameter_value = :parameter_value,
                  description = :description,
                  updated_by = :updated_by
                  WHERE id = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':material_type', $material_type);
        $stmt->bindParam(':parameter_name', $parameter_name);
        $stmt->bindParam(':parameter_value', $parameter_value);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':updated_by', $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Update Parameter', 'estimasi_parameters', $id);
            $success = "Parameter berhasil diupdate!";
            header("Location: parameters.php?success=updated");
            exit();
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE ADD PARAMETER
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    try {
        $material_type = $_POST['material_type'];
        $parameter_name = $_POST['parameter_name'];
        $parameter_value = $_POST['parameter_value'];
        $description = $_POST['description'];
        
        // Jika memilih Custom, gunakan nilai dari custom_parameter_name
        if ($parameter_name == 'Custom' && isset($_POST['custom_parameter_name']) && !empty($_POST['custom_parameter_name'])) {
            $parameter_name = $_POST['custom_parameter_name'];
        }
        
        // Cek duplicate parameter name per material type
        $query = "SELECT COUNT(*) as total FROM estimasi_parameters 
                  WHERE material_type = :material_type AND parameter_name = :parameter_name";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':material_type', $material_type);
        $stmt->bindParam(':parameter_name', $parameter_name);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total'] > 0) {
            $error = "Parameter dengan nama tersebut sudah ada untuk tipe material ini!";
        } else {
            $query = "INSERT INTO estimasi_parameters (material_type, parameter_name, parameter_value, description, updated_by) 
                      VALUES (:material_type, :parameter_name, :parameter_value, :description, :updated_by)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':material_type', $material_type);
            $stmt->bindParam(':parameter_name', $parameter_name);
            $stmt->bindParam(':parameter_value', $parameter_value);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':updated_by', $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $param_id = $db->lastInsertId();
                logActivity($_SESSION['user_id'], 'Add Parameter', 'estimasi_parameters', $param_id);
                $success = "Parameter berhasil ditambahkan!";
                header("Location: parameters.php?success=added");
                exit();
            }
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE RESET TO DEFAULT
// ============================================
if (isset($_GET['reset'])) {
    try {
        // Hapus semua parameter
        $query = "DELETE FROM estimasi_parameters";
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        // Insert default parameters
        $default_params = [
            ['Raw Material', 'Safety Stock', 30, 'Safety stock in days'],
            ['Raw Material', 'Lead Time', 7, 'Supplier lead time in days'],
            ['Raw Material', 'Reorder Point', 50, 'Minimum stock before reorder'],
            ['Raw Material', 'Order Frequency', 14, 'Reorder every X days'],
            ['Raw Material', 'Max Stock Level', 500, 'Maximum stock capacity'],
            ['Raw Material', 'Min Stock Level', 20, 'Minimum stock before emergency'],
            ['Packaging Material', 'Safety Stock', 20, 'Safety stock in days'],
            ['Packaging Material', 'Lead Time', 5, 'Supplier lead time in days'],
            ['Packaging Material', 'Reorder Point', 40, 'Minimum stock before reorder'],
            ['Packaging Material', 'Order Frequency', 10, 'Reorder every X days'],
            ['Packaging Material', 'Max Stock Level', 300, 'Maximum stock capacity'],
            ['Packaging Material', 'Min Stock Level', 15, 'Minimum stock before emergency']
        ];
        
        foreach ($default_params as $param) {
            $query = "INSERT INTO estimasi_parameters (material_type, parameter_name, parameter_value, description, updated_by) 
                      VALUES (:material_type, :parameter_name, :parameter_value, :description, :updated_by)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':material_type', $param[0]);
            $stmt->bindParam(':parameter_name', $param[1]);
            $stmt->bindParam(':parameter_value', $param[2]);
            $stmt->bindParam(':description', $param[3]);
            $stmt->bindParam(':updated_by', $_SESSION['user_id']);
            $stmt->execute();
        }
        
        logActivity($_SESSION['user_id'], 'Reset Parameters to Default', 'estimasi_parameters', 0);
        $success = "Parameter berhasil direset ke default!";
        header("Location: parameters.php?success=reset");
        exit();
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ============================================
// HANDLE IMPORT EXCEL
// ============================================
if (isset($_POST['import'])) {
    if ($_FILES['file_excel']['name']) {
        $filename = $_FILES['file_excel']['tmp_name'];
        $file_ext = pathinfo($_FILES['file_excel']['name'], PATHINFO_EXTENSION);
        
        if ($file_ext == 'csv') {
            $file = fopen($filename, "r");
            $header = fgetcsv($file);
            
            $success_count = 0;
            $error_count = 0;
            
            while (($row = fgetcsv($file)) !== FALSE) {
                $material_type = $row[0];
                $parameter_name = $row[1];
                $parameter_value = $row[2];
                $description = isset($row[3]) ? $row[3] : '';
                
                // Validasi material type
                if (!in_array($material_type, ['Raw Material', 'Packaging Material'])) {
                    $error_count++;
                    continue;
                }
                
                // Cek duplicate
                $query = "SELECT COUNT(*) as total FROM estimasi_parameters 
                          WHERE material_type = :material_type AND parameter_name = :parameter_name";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':material_type', $material_type);
                $stmt->bindParam(':parameter_name', $parameter_name);
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result['total'] == 0) {
                    $query = "INSERT INTO estimasi_parameters (material_type, parameter_name, parameter_value, description, updated_by) 
                              VALUES (:material_type, :parameter_name, :parameter_value, :description, :updated_by)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':material_type', $material_type);
                    $stmt->bindParam(':parameter_name', $parameter_name);
                    $stmt->bindParam(':parameter_value', $parameter_value);
                    $stmt->bindParam(':description', $description);
                    $stmt->bindParam(':updated_by', $_SESSION['user_id']);
                    
                    if ($stmt->execute()) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                } else {
                    $error_count++;
                }
            }
            fclose($file);
            
            $success = "Import selesai! Berhasil: $success_count, Gagal: $error_count";
        } else {
            $error = "Format file harus CSV!";
        }
    } else {
        $error = "Pilih file terlebih dahulu!";
    }
}

// ============================================
// HANDLE EXPORT EXCEL
// ============================================
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    $query = "SELECT p.*, u.username as updated_by_username 
              FROM estimasi_parameters p
              LEFT JOIN users u ON p.updated_by = u.id
              ORDER BY p.material_type, p.parameter_name";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $parameters = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $filename = "estimasi_parameters_" . date('Ymd_His') . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    fputcsv($output, ['Material Type', 'Parameter Name', 'Parameter Value', 'Description', 'Last Updated By', 'Last Updated']);
    
    foreach ($parameters as $row) {
        fputcsv($output, [
            $row['material_type'],
            $row['parameter_name'],
            $row['parameter_value'],
            $row['description'],
            $row['updated_by_username'] ?: '-',
            $row['updated_at'] ? date('d/m/Y H:i', strtotime($row['updated_at'])) : '-'
        ]);
    }
    
    fclose($output);
    exit();
}

// ============================================
// HANDLE EXPORT PDF
// ============================================
if (isset($_GET['export']) && $_GET['export'] == 'pdf') {
    header("Location: print_parameters.php?type=pdf");
    exit();
}

// ============================================
// HANDLE PRINT
// ============================================
if (isset($_GET['export']) && $_GET['export'] == 'print') {
    header("Location: print_parameters.php");
    exit();
}

// ============================================
// GET ALL PARAMETERS
// ============================================
$query = "SELECT p.*, u.username as updated_by_username 
          FROM estimasi_parameters p
          LEFT JOIN users u ON p.updated_by = u.id
          ORDER BY p.material_type, p.parameter_name";

$stmt = $db->prepare($query);
$stmt->execute();
$parameters = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// GET STATISTICS
// ============================================
$query = "SELECT 
            material_type,
            COUNT(*) as total,
            AVG(parameter_value) as avg_value,
            MIN(parameter_value) as min_value,
            MAX(parameter_value) as max_value
          FROM estimasi_parameters
          GROUP BY material_type";

$stmt = $db->prepare($query);
$stmt->execute();
$stats_by_type = $stmt->fetchAll(PDO::FETCH_ASSOC);

$query = "SELECT 
            COUNT(*) as total,
            COUNT(DISTINCT material_type) as total_types,
            COUNT(DISTINCT parameter_name) as total_parameters
          FROM estimasi_parameters";

$stmt = $db->prepare($query);
$stmt->execute();
$global_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// ============================================
// GET PARAMETER GROUPS
// ============================================
$rm_parameters = [];
$pm_parameters = [];

foreach ($parameters as $param) {
    if ($param['material_type'] == 'Raw Material') {
        $rm_parameters[] = $param;
    } else {
        $pm_parameters[] = $param;
    }
}

// ============================================
// GET SUCCESS MESSAGE
// ============================================
if (isset($_GET['success'])) {
    switch($_GET['success']) {
        case 'added':
            $success = "Parameter berhasil ditambahkan!";
            break;
        case 'updated':
            $success = "Parameter berhasil diupdate!";
            break;
        case 'deleted':
            $success = "Parameter berhasil dihapus!";
            break;
        case 'reset':
            $success = "Parameter berhasil direset ke default!";
            break;
    }
}
?>

<!-- Content area -->
<div class="content">
    <div class="navbar-top">
        <div>
            <h5 class="mb-0"><i class="bi bi-sliders me-2" style="color: #667eea;"></i> Parameter Estimasi Kebutuhan</h5>
            <p class="text-muted mb-0 mt-1">Kelola parameter untuk perhitungan estimasi kebutuhan bahan</p>
        </div>
        <div>
            <span class="badge bg-primary p-3"><i class="bi bi-calendar"></i> <?php echo date('d F Y'); ?></span>
        </div>
    </div>
    
    <?php if($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #4e73df;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Total Parameter</p>
                        <h3 class="mb-0"><?php echo $global_stats['total']; ?></h3>
                        <small class="text-muted">Semua parameter</small>
                    </div>
                    <div class="stat-icon" style="background: #4e73df;">
                        <i class="bi bi-sliders"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #1cc88a;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Tipe Material</p>
                        <h3 class="mb-0"><?php echo $global_stats['total_types']; ?></h3>
                        <small class="text-muted">RM & PM</small>
                    </div>
                    <div class="stat-icon" style="background: #1cc88a;">
                        <i class="bi bi-boxes"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #36b9cc;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Jenis Parameter</p>
                        <h3 class="mb-0"><?php echo $global_stats['total_parameters']; ?></h3>
                        <small class="text-muted">Unique names</small>
                    </div>
                    <div class="stat-icon" style="background: #36b9cc;">
                        <i class="bi bi-tags"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="stat-card" style="border-left-color: #f6c23e;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Raw Material</p>
                        <h3 class="mb-0"><?php echo count($rm_parameters); ?></h3>
                        <small class="text-muted">Packaging: <?php echo count($pm_parameters); ?></small>
                    </div>
                    <div class="stat-icon" style="background: #f6c23e;">
                        <i class="bi bi-box"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Form Input/Edit -->
    <div class="form-card">
        <h5 class="mb-4">
            <i class="bi bi-<?php echo $edit_data ? 'pencil-square' : 'plus-circle'; ?> me-2" style="color: #667eea;"></i>
            <?php echo $edit_data ? 'Edit Parameter' : 'Tambah Parameter Baru'; ?>
        </h5>
        
        <form method="POST" action="" id="parameterForm">
            <?php if($edit_data): ?>
                <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Material Type <span class="text-danger">*</span></label>
                    <select class="form-select" name="material_type" required>
                        <option value="">-- Pilih Tipe Material --</option>
                        <option value="Raw Material" <?php echo ($edit_data && $edit_data['material_type'] == 'Raw Material') ? 'selected' : ''; ?>>Raw Material</option>
                        <option value="Packaging Material" <?php echo ($edit_data && $edit_data['material_type'] == 'Packaging Material') ? 'selected' : ''; ?>>Packaging Material</option>
                    </select>
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Parameter Name <span class="text-danger">*</span></label>
                    <?php if($edit_data): ?>
                        <input type="text" class="form-control" name="parameter_name" 
                               value="<?php echo $edit_data['parameter_name']; ?>" 
                               placeholder="Contoh: Safety Stock" readonly>
                        <small class="text-muted">Nama parameter tidak dapat diubah</small>
                    <?php else: ?>
                        <select class="form-select" name="parameter_name" id="parameter_name" required>
                            <option value="">-- Pilih Parameter --</option>
                            <option value="Safety Stock">Safety Stock</option>
                            <option value="Lead Time">Lead Time</option>
                            <option value="Reorder Point">Reorder Point</option>
                            <option value="Order Frequency">Order Frequency</option>
                            <option value="Max Stock Level">Max Stock Level</option>
                            <option value="Min Stock Level">Min Stock Level</option>
                            <option value="Economic Order Quantity">Economic Order Quantity</option>
                            <option value="Safety Factor">Safety Factor</option>
                            <option value="Demand Variability">Demand Variability</option>
                            <option value="Custom">Custom Parameter</option>
                        </select>
                        <div id="custom_param_container" style="display: none;" class="mt-2">
                            <input type="text" class="form-control" name="custom_parameter_name" id="custom_parameter_name" placeholder="Masukkan nama parameter custom">
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Parameter Value <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" name="parameter_value" 
                           value="<?php echo $edit_data ? $edit_data['parameter_value'] : ''; ?>" 
                           placeholder="Nilai parameter" min="0" step="0.01" required>
                </div>
                
                <div class="col-md-12 mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="2" 
                              placeholder="Deskripsi parameter (contoh: Safety stock dalam hari)"><?php echo $edit_data ? $edit_data['description'] : ''; ?></textarea>
                </div>
                
                <div class="col-12 mt-3">
                    <?php if($edit_data): ?>
                        <button type="submit" name="update" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Update Parameter
                        </button>
                        <a href="parameters.php" class="btn btn-secondary ms-2">
                            <i class="bi bi-x-circle"></i> Batal
                        </a>
                    <?php else: ?>
                        <button type="submit" name="add" class="btn btn-primary">
                            <i class="bi bi-save"></i> Tambah Parameter
                        </button>
                        <button type="reset" class="btn btn-outline-secondary ms-2">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Import & Export Section -->
    <div class="row">
        <div class="col-md-6">
            <div class="import-card" onclick="document.getElementById('file_import').click()">
                <i class="bi bi-cloud-upload" style="font-size: 36px; color: #667eea;"></i>
                <h6 class="mt-2">Import Data Parameter</h6>
                <p class="text-muted small mb-0">Klik untuk upload file CSV</p>
                <form method="POST" enctype="multipart/form-data" id="importForm">
                    <input type="file" name="file_excel" id="file_import" accept=".csv" style="display: none;" onchange="this.form.submit()">
                    <input type="hidden" name="import" value="1">
                </form>
            </div>
            <small class="text-muted">Format CSV: Material Type, Parameter Name, Parameter Value, Description</small>
        </div>
        
        <div class="col-md-6">
            <div class="export-buttons">
                <a href="?export=excel" class="export-btn export-excel">
                    <i class="bi bi-file-earmark-excel"></i> Export Excel
                </a>
                <a href="?export=pdf" class="export-btn export-pdf">
                    <i class="bi bi-file-earmark-pdf"></i> Export PDF
                </a>
                <a href="?export=print" class="export-btn export-print" target="_blank">
                    <i class="bi bi-printer"></i> Print
                </a>
                <a href="javascript:void(0)" onclick="confirmReset()" class="export-btn reset-btn">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset Default
                </a>
            </div>
        </div>
    </div>
    
    <!-- Parameter Statistics by Type -->
    <div class="row mt-4">
        <?php foreach ($stats_by_type as $stat): ?>
        <div class="col-md-6">
            <div class="stat-card" style="border-left-color: <?php echo $stat['material_type'] == 'Raw Material' ? '#4e73df' : '#1cc88a'; ?>;">
                <h6 class="mb-3"><?php echo $stat['material_type']; ?></h6>
                <div class="row">
                    <div class="col-4 text-center">
                        <small class="text-muted d-block">Total</small>
                        <span class="fw-bold"><?php echo $stat['total']; ?></span>
                    </div>
                    <div class="col-4 text-center">
                        <small class="text-muted d-block">Average</small>
                        <span class="fw-bold"><?php echo round($stat['avg_value'], 1); ?></span>
                    </div>
                    <div class="col-4 text-center">
                        <small class="text-muted d-block">Range</small>
                        <span class="fw-bold"><?php echo $stat['min_value']; ?> - <?php echo $stat['max_value']; ?></span>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Parameters Display - Tabbed View -->
    <div class="table-card mt-2">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">
                <i class="bi bi-list-ul me-2" style="color: #667eea;"></i>
                Daftar Parameter Estimasi
            </h5>
            <span class="badge-total">
                <i class="bi bi-database"></i> Total: <?php echo count($parameters); ?> Parameter
            </span>
        </div>
        
        <!-- Parameter Tabs -->
        <div class="parameter-tabs">
            <div class="parameter-tab active" onclick="showParameters('all')" id="tab-all">
                <i class="bi bi-grid"></i>
                <h6 class="mb-0">Semua Parameter</h6>
            </div>
            <div class="parameter-tab" onclick="showParameters('rm')" id="tab-rm">
                <i class="bi bi-box"></i>
                <h6 class="mb-0">Raw Material</h6>
                <small><?php echo count($rm_parameters); ?> parameter</small>
            </div>
            <div class="parameter-tab" onclick="showParameters('pm')" id="tab-pm">
                <i class="bi bi-box-seam"></i>
                <h6 class="mb-0">Packaging Material</h6>
                <small><?php echo count($pm_parameters); ?> parameter</small>
            </div>
        </div>
        
        <!-- All Parameters Table -->
        <div id="all-parameters">
            <div class="table-responsive">
                <table class="table table-hover" id="parametersTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Material Type</th>
                            <th>Parameter Name</th>
                            <th>Value</th>
                            <th>Description</th>
                            <th>Last Updated</th>
                            <th>Updated By</th>
                            <th width="120">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($parameters) > 0): ?>
                            <?php $no = 1; ?>
                            <?php foreach($parameters as $param): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $param['material_type'] == 'Raw Material' ? 'primary' : 'success'; ?>">
                                        <?php echo $param['material_type'] == 'Raw Material' ? 'RM' : 'PM'; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-bold"><?php echo htmlspecialchars($param['parameter_name']); ?></span>
                                </td>
                                <td>
                                    <span class="value-badge" style="background: <?php echo $param['material_type'] == 'Raw Material' ? '#4e73df' : '#1cc88a'; ?>;">
                                        <?php echo $param['parameter_value']; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($param['description'] ?: '-'); ?></td>
                                <td><?php echo $param['updated_at'] ? date('d/m/Y H:i', strtotime($param['updated_at'])) : '-'; ?></td>
                                <td><?php echo $param['updated_by_username'] ?: '-'; ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <!-- Edit -->
                                        <a href="?edit=<?php echo $param['id']; ?>" 
                                           class="btn btn-sm btn-success action-btn" 
                                           title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        
                                        <!-- Delete -->
                                        <a href="javascript:void(0)" 
                                           onclick="confirmDelete(<?php echo $param['id']; ?>)" 
                                           class="btn btn-sm btn-danger action-btn" 
                                           title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                                    <h6 class="mt-3">Belum ada data parameter</h6>
                                    <p class="text-muted">Silakan tambah parameter menggunakan form di atas atau reset ke default</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Raw Material Parameters (Card View) -->
        <div id="rm-parameters" style="display: none;">
            <div class="row">
                <?php if (count($rm_parameters) > 0): ?>
                    <?php foreach($rm_parameters as $param): ?>
                    <div class="col-md-6">
                        <div class="parameter-card parameter-rm">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="parameter-name"><?php echo $param['parameter_name']; ?></div>
                                    <div class="parameter-value">
                                        <?php echo $param['parameter_value']; ?>
                                        <span class="parameter-unit">
                                            <?php 
                                                if (strpos($param['parameter_name'], 'Stock') !== false) echo 'hari';
                                                elseif (strpos($param['parameter_name'], 'Lead Time') !== false) echo 'hari';
                                                elseif (strpos($param['parameter_name'], 'Quantity') !== false) echo 'unit';
                                                elseif (strpos($param['parameter_name'], 'Level') !== false) echo 'unit';
                                                else echo '';
                                            ?>
                                        </span>
                                    </div>
                                    <div class="parameter-desc"><?php echo $param['description'] ?: '-'; ?></div>
                                    <div class="parameter-meta">
                                        <i class="bi bi-clock"></i> <?php echo $param['updated_at'] ? date('d/m/Y', strtotime($param['updated_at'])) : '-'; ?>
                                        <i class="bi bi-person ms-3"></i> <?php echo $param['updated_by_username'] ?: '-'; ?>
                                    </div>
                                </div>
                                <div>
                                    <div class="action-buttons">
                                        <a href="?edit=<?php echo $param['id']; ?>" class="btn btn-sm btn-outline-success" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $param['id']; ?>)" class="btn btn-sm btn-outline-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                        <h6 class="mt-3">Belum ada parameter untuk Raw Material</h6>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Packaging Material Parameters (Card View) -->
        <div id="pm-parameters" style="display: none;">
            <div class="row">
                <?php if (count($pm_parameters) > 0): ?>
                    <?php foreach($pm_parameters as $param): ?>
                    <div class="col-md-6">
                        <div class="parameter-card parameter-pm">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="parameter-name"><?php echo $param['parameter_name']; ?></div>
                                    <div class="parameter-value">
                                        <?php echo $param['parameter_value']; ?>
                                        <span class="parameter-unit">
                                            <?php 
                                                if (strpos($param['parameter_name'], 'Stock') !== false) echo 'hari';
                                                elseif (strpos($param['parameter_name'], 'Lead Time') !== false) echo 'hari';
                                                elseif (strpos($param['parameter_name'], 'Quantity') !== false) echo 'unit';
                                                elseif (strpos($param['parameter_name'], 'Level') !== false) echo 'unit';
                                                else echo '';
                                            ?>
                                        </span>
                                    </div>
                                    <div class="parameter-desc"><?php echo $param['description'] ?: '-'; ?></div>
                                    <div class="parameter-meta">
                                        <i class="bi bi-clock"></i> <?php echo $param['updated_at'] ? date('d/m/Y', strtotime($param['updated_at'])) : '-'; ?>
                                        <i class="bi bi-person ms-3"></i> <?php echo $param['updated_by_username'] ?: '-'; ?>
                                    </div>
                                </div>
                                <div>
                                    <div class="action-buttons">
                                        <a href="?edit=<?php echo $param['id']; ?>" class="btn btn-sm btn-outline-success" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $param['id']; ?>)" class="btn btn-sm btn-outline-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                        <h6 class="mt-3">Belum ada parameter untuk Packaging Material</h6>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Parameter Usage Guide -->
    <div class="table-card mt-4">
        <h5 class="mb-4">
            <i class="bi bi-info-circle me-2" style="color: #667eea;"></i>
            Panduan Penggunaan Parameter
        </h5>
        
        <div class="row">
            <div class="col-md-4">
                <div class="d-flex align-items-start mb-3">
                    <div style="background: #4e73df; color: white; width: 30px; height: 30px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="bi bi-1-circle"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">Safety Stock</h6>
                        <p class="text-muted small">Stok pengaman dalam hari. Digunakan untuk menghitung minimum stock yang harus tersedia untuk mengantisipasi fluktuasi permintaan.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex align-items-start mb-3">
                    <div style="background: #1cc88a; color: white; width: 30px; height: 30px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="bi bi-2-circle"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">Lead Time</h6>
                        <p class="text-muted small">Waktu tunggu pengiriman dari supplier dalam hari. Digunakan untuk menghitung kapan harus melakukan pemesanan.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex align-items-start mb-3">
                    <div style="background: #36b9cc; color: white; width: 30px; height: 30px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="bi bi-3-circle"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">Reorder Point</h6>
                        <p class="text-muted small">Titik pemesanan kembali. Saat stok mencapai level ini, sistem akan merekomendasikan untuk melakukan repeat order.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex align-items-start mb-3">
                    <div style="background: #f6c23e; color: white; width: 30px; height: 30px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="bi bi-4-circle"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">Order Frequency</h6>
                        <p class="text-muted small">Frekuensi pemesanan dalam hari. Menentukan seberapa sering sistem menyarankan untuk melakukan pemesanan.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex align-items-start mb-3">
                    <div style="background: #e74a3b; color: white; width: 30px; height: 30px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="bi bi-5-circle"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">Max Stock Level</h6>
                        <p class="text-muted small">Batas maksimal stok yang direkomendasikan. Digunakan untuk menghindari kelebihan stok.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex align-items-start mb-3">
                    <div style="background: #858796; color: white; width: 30px; height: 30px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="bi bi-6-circle"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">Min Stock Level</h6>
                        <p class="text-muted small">Batas minimal stok darurat. Jika stok mencapai level ini, sistem akan memberikan alert kritis.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.stat-card {
    background: white;
    border-radius: 20px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    margin-bottom: 30px;
    border-left: 5px solid;
    transition: all 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: white;
}

.form-card, .table-card {
    background: white;
    border-radius: 20px;
    padding: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    margin-bottom: 30px;
    border: 1px solid rgba(0,0,0,0.05);
}

.export-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    justify-content: flex-end;
}

.export-btn {
    padding: 10px 20px;
    border-radius: 10px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: none;
    color: white;
    transition: all 0.3s;
    text-decoration: none;
}

.export-excel { background: #1cc88a; }
.export-pdf { background: #e74a3b; }
.export-print { background: #36b9cc; }
.reset-btn { background: #f6c23e; color: #333; }

.export-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    color: white;
}

.import-card {
    background: #f8f9fc;
    border: 2px dashed #667eea;
    border-radius: 15px;
    padding: 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
}

.import-card:hover {
    background: #e8f0fe;
    border-color: #764ba2;
}

.badge-total {
    background: #667eea;
    color: white;
    padding: 10px 20px;
    border-radius: 20px;
    font-size: 14px;
    display: inline-block;
}

.parameter-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.parameter-tab {
    flex: 1;
    padding: 15px;
    border-radius: 15px;
    background: white;
    border: 1px solid #e0e0e0;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
}

.parameter-tab.active {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-color: transparent;
}

.parameter-tab i {
    font-size: 24px;
    margin-bottom: 5px;
}

.parameter-card {
    background: white;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 15px;
    border-left: 4px solid;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    transition: all 0.3s;
}

.parameter-card:hover {
    transform: translateX(5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.parameter-rm { border-left-color: #4e73df; }
.parameter-pm { border-left-color: #1cc88a; }

.parameter-name {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    margin-bottom: 5px;
}

.parameter-value {
    font-size: 24px;
    font-weight: 700;
    color: #667eea;
    margin-bottom: 5px;
}

.value-badge {
    background: #667eea;
    color: white;
    padding: 8px 15px;
    border-radius: 25px;
    font-size: 20px;
    font-weight: 700;
    display: inline-block;
}

.parameter-unit {
    font-size: 14px;
    color: #666;
    margin-left: 5px;
}

.parameter-desc {
    font-size: 13px;
    color: #888;
    margin-bottom: 10px;
}

.parameter-meta {
    font-size: 12px;
    color: #999;
    border-top: 1px solid #f0f0f0;
    padding-top: 10px;
}

.action-buttons {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}

.action-btn {
    width: 36px;
    height: 36px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    font-size: 14px;
}

.alert {
    border-radius: 15px;
    border: none;
    padding: 20px 25px;
    animation: slideIn 0.5s ease;
}

@keyframes slideIn {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>

<script>
// Confirm Delete
function confirmDelete(id) {
    Swal.fire({
        title: 'Apakah Anda yakin?',
        text: "Parameter akan dihapus permanent!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74a3b',
        cancelButtonColor: '#858796',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '?delete=' + id;
        }
    });
}

// Confirm Reset to Default
function confirmReset() {
    Swal.fire({
        title: 'Reset ke Default?',
        text: "Semua parameter akan direset ke nilai default!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#f6c23e',
        cancelButtonColor: '#858796',
        confirmButtonText: 'Ya, Reset!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '?reset=1';
        }
    });
}

// Show/Hide Custom Parameter Input
$(document).ready(function() {
    $('#parameter_name').change(function() {
        if ($(this).val() == 'Custom') {
            $('#custom_param_container').show();
            $('#custom_parameter_name').prop('required', true);
        } else {
            $('#custom_param_container').hide();
            $('#custom_parameter_name').prop('required', false);
        }
    });
    
    // Initialize DataTable
    $('#parametersTable').DataTable({
        pageLength: 25,
        order: [[0, 'asc']],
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

// Tab switching
function showParameters(type) {
    // Hide all
    document.getElementById('all-parameters').style.display = 'none';
    document.getElementById('rm-parameters').style.display = 'none';
    document.getElementById('pm-parameters').style.display = 'none';
    
    // Remove active class from all tabs
    document.getElementById('tab-all').classList.remove('active');
    document.getElementById('tab-rm').classList.remove('active');
    document.getElementById('tab-pm').classList.remove('active');
    
    // Show selected
    if (type == 'all') {
        document.getElementById('all-parameters').style.display = 'block';
        document.getElementById('tab-all').classList.add('active');
    } else if (type == 'rm') {
        document.getElementById('rm-parameters').style.display = 'block';
        document.getElementById('tab-rm').classList.add('active');
    } else if (type == 'pm') {
        document.getElementById('pm-parameters').style.display = 'block';
        document.getElementById('tab-pm').classList.add('active');
    }
}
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