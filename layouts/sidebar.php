<?php
// ============================================
// LAYOUTS/SIDEBAR.PHP - Sidebar Navigasi
// ============================================

// Pastikan session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include konfigurasi dengan path absolut
require_once __DIR__ . '/../config/config.php';
// Jika ada file permission, include
if (file_exists(__DIR__ . '/../config/permission.php')) {
    require_once __DIR__ . '/../config/permission.php';
}

if (!isLoggedIn()) {
    header("Location: /wms/login.php");
    exit();
}

// ============================================
// AMBIL DATA USER
// ============================================
$database = new Database();
$db = $database->getConnection();

$full_name = $_SESSION['full_name'] ?? 'User';
$role = $_SESSION['role'] ?? 'Operator';
$role_lower = strtolower($role); // untuk pengecekan case-insensitive
$user_id = $_SESSION['user_id'] ?? 0;

// Tentukan halaman aktif
$current_page = basename($_SERVER['PHP_SELF']);
$current_path = $_SERVER['REQUEST_URI'];

// Fungsi untuk menentukan apakah menu sedang aktif
if (!function_exists('sidebar_isMenuActive')) {
    function sidebar_isMenuActive($paths) {
        global $current_path;
        foreach ($paths as $path) {
            if (strpos($current_path, $path) !== false) {
                return true;
            }
        }
        return false;
    }
}

// Status dropdown untuk setiap kategori
$rm_active = sidebar_isMenuActive(['inventory/rm_items', 'inventory/rm_inbound', 'inventory/rm_outbound', 'inventory/rm_stock']) ? 'show' : '';
$pm_active = sidebar_isMenuActive(['inventory/pm_items', 'inventory/pm_inbound', 'inventory/pm_outbound']) ? 'show' : '';
$fg_active = sidebar_isMenuActive(['inventory/fg_inbound', 'inventory/fg_outbound', 'inventory/racking', 'inventory/fg_release', 'inventory/fg_stock']) ? 'show' : '';
$prod_active = sidebar_isMenuActive(['production/spv_produksi', 'production/driver_forklift', 'production/group', 'production/checker_produksi', 'production/input_bpb', 'production/monitoring_bpb', 'production/dashboard_produksi']) ? 'show' : '';
$qc_active = sidebar_isMenuActive(['qc/pending_analysis', 'qc/lab_analysis', 'qc/coa_release', 'qc/coa_history']) ? 'show' : '';
$operation_active = sidebar_isMenuActive(['inventory/residental', 'inventory/kedatangan']) ? 'show' : '';
$master_active = sidebar_isMenuActive(['inventory/fg_database', 'inventory/suppliers']) ? 'show' : '';
$settings_active = sidebar_isMenuActive(['settings/menu_access', 'settings/users', 'settings/roles', 'settings/permissions', 'settings/parameters', 'settings/logs']) ? 'show' : '';

// Definisikan role yang memiliki akses ke Settings (gunakan lowercase untuk konsistensi)
$admin_roles = ['admin', 'superadmin', 'supervisor']; // sesuaikan dengan kebutuhan
$can_access_settings = in_array($role_lower, $admin_roles);
?>

<!-- Sidebar Toggle Button for Mobile -->
<button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
    <i class="bi bi-list"></i>
</button>

<!-- Sidebar Overlay for Mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h3 class="mb-0">WMS System</h3>
                <p class="text-white-50 mb-0">Warehouse Management</p>
            </div>
            <button class="sidebar-close d-lg-none" id="sidebarClose" aria-label="Close sidebar">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>
    
    <!-- Scrollable content -->
    <div class="sidebar-content">
        <!-- User Info for Mobile -->
        <div class="user-info-mobile d-lg-none">
            <div class="d-flex align-items-center">
                <div class="user-avatar">
                    <i class="bi bi-person-circle"></i>
                </div>
                <div class="ms-3">
                    <div class="fw-bold"><?php echo htmlspecialchars($full_name); ?></div>
                    <small><?php echo ucfirst($role); ?></small>
                </div>
            </div>
        </div>
        
        <!-- Main Menu -->
        <ul class="sidebar-menu">
            <!-- Dashboard -->
            <li class="menu-item">
                <a href="/wms/index.php" class="<?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            
            <!-- RAW MATERIAL SECTION -->
            <li class="menu-section">
                <div class="menu-section-header" data-category="rm">
                    <span class="menu-section-title">
                        <i class="bi bi-box-seam"></i>
                        RAW MATERIAL
                    </span>
                    <i class="bi bi-chevron-<?php echo $rm_active ? 'up' : 'down'; ?> dropdown-icon"></i>
                </div>
                <ul class="submenu <?php echo $rm_active; ?>" id="submenu-rm">
                    <li class="menu-item">
                        <a href="/wms/inventory/rm_items.php" class="<?php echo strpos($current_path, 'rm_items') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-database"></i>
                            <span>Master Item</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/inventory/rm_inbound.php" class="<?php echo strpos($current_path, 'rm_inbound') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-arrow-down-circle"></i>
                            <span>Barang Masuk</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/inventory/rm_outbound.php" class="<?php echo strpos($current_path, 'rm_outbound') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-arrow-up-circle"></i>
                            <span>Barang Keluar</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/inventory/rm_stock.php" class="<?php echo strpos($current_path, 'rm_stock') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-pie-chart"></i>
                            <span>Stock Report</span>
                        </a>
                    </li>
                </ul>
            </li>
            
            <!-- PACKAGING MATERIAL SECTION -->
            <li class="menu-section">
                <div class="menu-section-header" data-category="pm">
                    <span class="menu-section-title">
                        <i class="bi bi-box"></i>
                        PACKAGING MATERIAL
                    </span>
                    <i class="bi bi-chevron-<?php echo $pm_active ? 'up' : 'down'; ?> dropdown-icon"></i>
                </div>
                <ul class="submenu <?php echo $pm_active; ?>" id="submenu-pm">
                    <li class="menu-item">
                        <a href="/wms/inventory/pm_items.php" class="<?php echo strpos($current_path, 'pm_items') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-database"></i>
                            <span>Master Item</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/inventory/pm_inbound.php" class="<?php echo strpos($current_path, 'pm_inbound') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-arrow-down-circle"></i>
                            <span>Barang Masuk</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/inventory/pm_outbound.php" class="<?php echo strpos($current_path, 'pm_outbound') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-arrow-up-circle"></i>
                            <span>Barang Keluar</span>
                        </a>
                    </li>
                </ul>
            </li>
            
            <!-- FINISH GOODS SECTION -->
            <li class="menu-section">
                <div class="menu-section-header" data-category="fg">
                    <span class="menu-section-title">
                        <i class="bi bi-gift"></i>
                        FINISH GOODS
                    </span>
                    <i class="bi bi-chevron-<?php echo $fg_active ? 'up' : 'down'; ?> dropdown-icon"></i>
                </div>
                <ul class="submenu <?php echo $fg_active; ?>" id="submenu-fg">
                    <li class="menu-item">
                        <a href="/wms/inventory/fg_inbound.php" class="<?php echo strpos($current_path, 'fg_inbound') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-arrow-down-circle"></i>
                            <span>Barang Masuk</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/inventory/fg_outbound.php" class="<?php echo strpos($current_path, 'fg_outbound') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-arrow-up-circle"></i>
                            <span>Barang Keluar</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/inventory/racking.php" class="<?php echo strpos($current_path, 'racking') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-grid-3x3"></i>
                            <span>Racking</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/inventory/fg_release.php" class="<?php echo strpos($current_path, 'fg_release') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-check-circle"></i>
                            <span>Lab Release</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/inventory/fg_stock.php" class="<?php echo strpos($current_path, 'fg_stock') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-pie-chart"></i>
                            <span>Stock Report</span>
                        </a>
                    </li>
                </ul>
            </li>
            
            <!-- PRODUCTION SECTION -->
            <li class="menu-section">
                <div class="menu-section-header" data-category="prod">
                    <span class="menu-section-title">
                        <i class="bi bi-gear"></i>
                        PRODUCTION
                    </span>
                    <i class="bi bi-chevron-<?php echo $prod_active ? 'up' : 'down'; ?> dropdown-icon"></i>
                </div>
                <ul class="submenu <?php echo $prod_active; ?>" id="submenu-prod">
                    <li class="menu-item">
                        <a href="/wms/production/spv_produksi.php" class="<?php echo strpos($current_path, 'spv_produksi') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-person-badge"></i>
                            <span>SPV Produksi</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/production/driver_forklift.php" class="<?php echo strpos($current_path, 'driver_forklift') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-truck"></i>
                            <span>Driver Forklift</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/production/group.php" class="<?php echo strpos($current_path, 'group') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-people"></i>
                            <span>Group</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/production/checker_produksi.php" class="<?php echo strpos($current_path, 'checker_produksi') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-person-check"></i>
                            <span>Checker Produksi</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/production/input_bpb.php" class="<?php echo strpos($current_path, 'input_bpb') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-file-text"></i>
                            <span>Input BPB</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/production/monitoring_bpb.php" class="<?php echo strpos($current_path, 'monitoring_bpb') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-eye"></i>
                            <span>Monitoring</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/production/dashboard_produksi.php" class="<?php echo strpos($current_path, 'dashboard_produksi') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-bar-chart"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                </ul>
            </li>
            
            <!-- QUALITY CONTROL SECTION -->
            <li class="menu-section">
                <div class="menu-section-header" data-category="qc">
                    <span class="menu-section-title">
                        <i class="bi bi-clipboard-data"></i>
                        QUALITY CONTROL
                    </span>
                    <i class="bi bi-chevron-<?php echo $qc_active ? 'up' : 'down'; ?> dropdown-icon"></i>
                </div>
                <ul class="submenu <?php echo $qc_active; ?>" id="submenu-qc">
                    <li class="menu-item">
                        <a href="/wms/qc/pending_analysis.php" class="<?php echo strpos($current_path, 'pending_analysis') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-hourglass-split"></i>
                            <span>Pending Analysis</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/qc/lab_analysis.php" class="<?php echo strpos($current_path, 'lab_analysis') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-flask"></i>
                            <span>Lab Analysis</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/qc/coa_release.php" class="<?php echo strpos($current_path, 'coa_release') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-file-earmark-check"></i>
                            <span>COA Release</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/qc/coa_history.php" class="<?php echo strpos($current_path, 'coa_history') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-clock-history"></i>
                            <span>COA History</span>
                        </a>
                    </li>
                </ul>
            </li>
            
            <!-- OPERATION SECTION -->
            <li class="menu-section">
                <div class="menu-section-header" data-category="operation">
                    <span class="menu-section-title">
                        <i class="bi bi-truck"></i>
                        OPERATION
                    </span>
                    <i class="bi bi-chevron-<?php echo $operation_active ? 'up' : 'down'; ?> dropdown-icon"></i>
                </div>
                <ul class="submenu <?php echo $operation_active; ?>" id="submenu-operation">
                    <li class="menu-item">
                        <a href="/wms/inventory/residental.php" class="<?php echo strpos($current_path, 'residental') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-house"></i>
                            <span>Residental Time</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/inventory/kedatangan.php" class="<?php echo strpos($current_path, 'kedatangan') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-clock"></i>
                            <span>Kedatangan Mobil</span>
                        </a>
                    </li>
                </ul>
            </li>
            
            <!-- MASTER DATA SECTION -->
            <li class="menu-section">
                <div class="menu-section-header" data-category="master">
                    <span class="menu-section-title">
                        <i class="bi bi-database"></i>
                        MASTER DATA
                    </span>
                    <i class="bi bi-chevron-<?php echo $master_active ? 'up' : 'down'; ?> dropdown-icon"></i>
                </div>
                <ul class="submenu <?php echo $master_active; ?>" id="submenu-master">
                    <li class="menu-item">
                        <a href="/wms/inventory/fg_database.php" class="<?php echo strpos($current_path, 'fg_database') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-box"></i>
                            <span>Database Finish Goods</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/inventory/suppliers.php" class="<?php echo strpos($current_path, 'suppliers') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-building"></i>
                            <span>Supplier</span>
                        </a>
                    </li>
                </ul>
            </li>
            
            <!-- SETTINGS SECTION -->
            <?php if ($can_access_settings): ?>
            <li class="menu-section">
                <div class="menu-section-header" data-category="settings">
                    <span class="menu-section-title">
                        <i class="bi bi-gear-wide-connected"></i>
                        SETTINGS
                    </span>
                    <i class="bi bi-chevron-<?php echo $settings_active ? 'up' : 'down'; ?> dropdown-icon"></i>
                </div>
                <ul class="submenu <?php echo $settings_active; ?>" id="submenu-settings">
                    <li class="menu-item">
                        <a href="/wms/settings/menu_access.php" class="<?php echo strpos($current_path, 'menu_access') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-diagram-3"></i>
                            <span>Akses Menu</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/settings/users.php" class="<?php echo strpos($current_path, 'users.php') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-people"></i>
                            <span>User Management</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/settings/roles.php" class="<?php echo strpos($current_path, 'roles') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-person-badge"></i>
                            <span>Role</span>
                        </a>
                    </li>                  
                    <li class="menu-item">
                        <a href="/wms/settings/permissions.php" class="<?php echo strpos($current_path, 'permissions') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-shield-check"></i>
                            <span>Permissions</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/settings/parameters.php" class="<?php echo strpos($current_path, 'parameters') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-sliders"></i>
                            <span>Parameter</span>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="/wms/settings/logs.php" class="<?php echo strpos($current_path, 'logs') !== false ? 'active' : ''; ?>">
                            <i class="bi bi-journal-text"></i>
                            <span>Activity Logs</span>
                        </a>
                    </li>
                </ul>
            </li>
            <?php endif; ?>
            
            <!-- Logout -->
            <li class="menu-item mt-3">
                <a href="/wms/logout.php" class="logout-btn">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
        
        <!-- User Info for Desktop -->
        <div class="user-info d-none d-lg-block">
            <hr>
            <div class="d-flex align-items-center">
                <i class="bi bi-person-circle me-2" style="font-size: 20px;"></i>
                <div>
                    <div class="fw-bold"><?php echo htmlspecialchars($full_name); ?></div>
                    <small>
                        <?php echo ucfirst($role); ?>
                        <?php if ($can_access_settings): ?>
                            <span class="badge bg-warning text-dark ms-1">Admin</span>
                        <?php endif; ?>
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* ============================================
   SIDEBAR STYLES - Responsif dan Rapi
============================================ */
.sidebar {
    width: 280px;
    height: 100vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1050;
    transition: all 0.3s ease;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;
}

.sidebar.collapsed {
    width: 80px;
}

.sidebar.collapsed .sidebar-header h3,
.sidebar.collapsed .sidebar-header p,
.sidebar.collapsed .menu-section-title span,
.sidebar.collapsed .menu-item span,
.sidebar.collapsed .user-info,
.sidebar.collapsed .dropdown-icon {
    display: none;
}

.sidebar.collapsed .menu-section-header {
    justify-content: center;
    padding: 15px;
}

.sidebar.collapsed .menu-section-title i {
    margin: 0;
    font-size: 1.2rem;
}

.sidebar.collapsed .menu-item a {
    justify-content: center;
    padding: 15px;
}

.sidebar.collapsed .menu-item a i {
    margin: 0;
    font-size: 1.2rem;
}

.sidebar.collapsed .submenu {
    display: none;
}

.sidebar-content {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 20px;
}

.sidebar-content::-webkit-scrollbar {
    width: 5px;
}
.sidebar-content::-webkit-scrollbar-track {
    background: rgba(255,255,255,0.1);
}
.sidebar-content::-webkit-scrollbar-thumb {
    background: rgba(255,255,255,0.3);
    border-radius: 5px;
}
.sidebar-content::-webkit-scrollbar-thumb:hover {
    background: rgba(255,255,255,0.5);
}

.sidebar-header {
    padding: 20px;
    background: rgba(0,0,0,0.1);
    border-bottom: 1px solid rgba(255,255,255,0.1);
    flex-shrink: 0;
}
.sidebar-header h3 {
    color: white;
    font-weight: 700;
    margin-bottom: 5px;
    font-size: 1.25rem;
}
.sidebar-header p {
    font-size: 0.875rem;
    opacity: 0.8;
}

.sidebar-close {
    background: transparent;
    border: none;
    color: white;
    font-size: 1.5rem;
    cursor: pointer;
    display: none;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    align-items: center;
    justify-content: center;
}
.sidebar-close:hover {
    background: rgba(255,255,255,0.1);
}

.sidebar-menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

.menu-section {
    margin-bottom: 5px;
}

.menu-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 15px;
    cursor: pointer;
    border-radius: 10px;
    transition: all 0.3s;
    user-select: none;
}
.menu-section-header:hover {
    background: rgba(255,255,255,0.1);
}

.menu-section-title {
    font-size: 0.875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: rgba(255,255,255,0.7);
    display: flex;
    align-items: center;
    gap: 8px;
}
.menu-section-title i {
    font-size: 1rem;
}

.dropdown-icon {
    font-size: 0.875rem;
    color: rgba(255,255,255,0.5);
    transition: transform 0.3s;
}

.submenu {
    list-style: none;
    padding-left: 15px;
    margin: 0;
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s ease-out;
}
.submenu.show {
    max-height: 500px;
    transition: max-height 0.5s ease-in;
}

.menu-item {
    margin-bottom: 2px;
}
.menu-item a {
    padding: 12px 15px;
    display: flex;
    align-items: center;
    color: rgba(255,255,255,0.8);
    text-decoration: none;
    border-radius: 10px;
    transition: all 0.3s;
    white-space: nowrap;
}
.menu-item a:hover {
    background: rgba(255,255,255,0.15);
    color: white;
    transform: translateX(5px);
}
.menu-item a.active {
    background: rgba(255,255,255,0.2);
    color: white;
    font-weight: 600;
}
.menu-item a i {
    margin-right: 10px;
    width: 20px;
    text-align: center;
    font-size: 1.1rem;
}
.menu-item a span {
    font-size: 0.9375rem;
}

/* Special styling untuk menu tertentu */
.menu-section[data-category="settings"] .menu-section-title {
    color: #ffd700;
}
.menu-section[data-category="settings"] .menu-section-title i {
    color: #ffd700;
}
.menu-section[data-category="master"] .menu-section-title {
    color: #36b9cc;
}
.menu-section[data-category="master"] .menu-section-title i {
    color: #36b9cc;
}

.logout-btn {
    background: rgba(231,74,59,0.2) !important;
    border: 1px solid rgba(231,74,59,0.3);
}
.logout-btn:hover {
    background: rgba(231,74,59,0.3) !important;
    transform: none !important;
}

.user-info {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid rgba(255,255,255,0.1);
}
.user-info hr {
    border-color: rgba(255,255,255,0.1);
    margin: 15px 0;
}

.user-info-mobile {
    display: none;
    padding: 15px;
    background: rgba(0,0,0,0.1);
    border-radius: 10px;
    margin-bottom: 20px;
}
.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255,255,255,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.sidebar-toggle {
    position: fixed;
    top: 15px;
    left: 15px;
    z-index: 1040;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    width: 45px;
    height: 45px;
    border-radius: 10px;
    display: none;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    cursor: pointer;
    box-shadow: 0 5px 15px rgba(102,126,234,0.4);
    border: none;
    transition: all 0.3s;
}
.sidebar-toggle:hover {
    transform: scale(1.05);
    box-shadow: 0 8px 20px rgba(102,126,234,0.5);
}
.sidebar-toggle:active {
    transform: scale(0.95);
}

.sidebar-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    z-index: 1045;
    display: none;
    opacity: 0;
    transition: opacity 0.3s ease;
}
.sidebar-overlay.show {
    display: block;
    opacity: 1;
}

/* Konten utama */
.main-content {
    margin-left: 280px;
    transition: margin-left 0.3s ease;
    min-height: 100vh;
    background: #f8f9fc;
}
.main-content.expanded {
    margin-left: 80px;
}

/* ============================================
   PERBAIKAN: PAKSA SEMUA LINK DI SIDEBAR AGAR BISA DIKLIK
============================================ */
.sidebar-menu a,
.sidebar-menu a * {
    pointer-events: auto !important;
    cursor: pointer !important;
    position: relative;
    z-index: 1060;
}

/* Responsif untuk layar kecil */
@media (max-width: 991.98px) {
    .sidebar {
        left: -280px;
        box-shadow: none;
    }
    .sidebar.show {
        left: 0;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
    }
    .sidebar.collapsed {
        width: 280px;
        left: -280px;
    }
    .sidebar.collapsed.show {
        left: 0;
    }
    .sidebar.collapsed .sidebar-header h3,
    .sidebar.collapsed .sidebar-header p,
    .sidebar.collapsed .menu-section-title span,
    .sidebar.collapsed .menu-item span,
    .sidebar.collapsed .user-info,
    .sidebar.collapsed .dropdown-icon {
        display: block;
    }
    .sidebar.collapsed .menu-section-header {
        justify-content: space-between;
        padding: 12px 15px;
    }
    .sidebar.collapsed .menu-section-title i {
        margin-right: 10px;
    }
    .sidebar.collapsed .menu-item a {
        justify-content: flex-start;
        padding: 12px 15px;
    }
    .sidebar.collapsed .menu-item a i {
        margin-right: 10px;
    }
    .sidebar.collapsed .submenu {
        display: block;
    }
    .sidebar-toggle {
        display: flex;
    }
    .sidebar-close {
        display: flex;
    }
    .user-info-mobile {
        display: block;
    }
    .main-content {
        margin-left: 0;
        padding-top: 70px;
    }
    .main-content.expanded {
        margin-left: 0;
    }
    .sidebar-content {
        height: calc(100vh - 70px);
        padding-bottom: 20px;
    }
}

@media (max-width: 575.98px) {
    .sidebar {
        width: 100%;
        left: -100%;
    }
    .sidebar.show {
        left: 0;
    }
    .sidebar-header {
        padding: 15px;
    }
    .sidebar-content {
        padding: 15px;
        height: calc(100vh - 70px);
    }
    .menu-item a {
        padding: 15px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Elemen sidebar
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const mainContent = document.querySelector('.main-content');
    
    // Dropdown menu - pastikan elemen ada
    const menuSections = document.querySelectorAll('.menu-section-header');
    menuSections.forEach(header => {
        header.addEventListener('click', function(e) {
            e.preventDefault();
            const category = this.dataset.category;
            const submenu = document.getElementById(`submenu-${category}`);
            const icon = this.querySelector('.dropdown-icon');
            
            if (submenu) {
                submenu.classList.toggle('show');
                if (icon) {
                    if (submenu.classList.contains('show')) {
                        icon.classList.remove('bi-chevron-down');
                        icon.classList.add('bi-chevron-up');
                    } else {
                        icon.classList.remove('bi-chevron-up');
                        icon.classList.add('bi-chevron-down');
                    }
                }
                // Simpan state dropdown ke localStorage
                try {
                    const dropdownState = JSON.parse(localStorage.getItem('sidebarDropdowns') || '{}');
                    dropdownState[category] = submenu.classList.contains('show');
                    localStorage.setItem('sidebarDropdowns', JSON.stringify(dropdownState));
                } catch (e) {
                    console.warn('LocalStorage error:', e);
                }
            }
        });
    });
    
    // Muat state dropdown yang tersimpan
    try {
        const savedState = JSON.parse(localStorage.getItem('sidebarDropdowns') || '{}');
        Object.keys(savedState).forEach(category => {
            const submenu = document.getElementById(`submenu-${category}`);
            const icon = document.querySelector(`[data-category="${category}"] .dropdown-icon`);
            if (submenu && savedState[category]) {
                submenu.classList.add('show');
                if (icon) {
                    icon.classList.remove('bi-chevron-down');
                    icon.classList.add('bi-chevron-up');
                }
            }
        });
    } catch (e) {}
    
    // State sidebar collapsed untuk desktop
    if (window.innerWidth > 991.98) {
        try {
            const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (sidebarCollapsed) {
                sidebar.classList.add('collapsed');
                if (mainContent) mainContent.classList.add('expanded');
            }
        } catch (e) {}
    }
    
    // Fungsi toggle sidebar
    function toggleSidebar() {
        if (window.innerWidth <= 991.98) {
            // Mobile: geser sidebar masuk/keluar
            sidebar.classList.toggle('show');
            if (sidebarOverlay) sidebarOverlay.classList.toggle('show');
            document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
        } else {
            // Desktop: collapse/expand
            sidebar.classList.toggle('collapsed');
            if (mainContent) mainContent.classList.toggle('expanded');
            try {
                localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
            } catch (e) {}
        }
    }
    
    // Event listeners dengan pengecekan null
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', toggleSidebar);
    }
    if (sidebarClose) {
        sidebarClose.addEventListener('click', function() {
            sidebar.classList.remove('show');
            if (sidebarOverlay) sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        });
    }
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        });
    }
    
    // Resize handler
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            if (window.innerWidth > 991.98) {
                // Desktop mode
                sidebar.classList.remove('show');
                if (sidebarOverlay) sidebarOverlay.classList.remove('show');
                document.body.style.overflow = '';
                try {
                    const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
                    if (sidebarCollapsed) {
                        sidebar.classList.add('collapsed');
                        if (mainContent) mainContent.classList.add('expanded');
                    } else {
                        sidebar.classList.remove('collapsed');
                        if (mainContent) mainContent.classList.remove('expanded');
                    }
                } catch (e) {}
            } else {
                // Mobile mode
                sidebar.classList.remove('collapsed');
                if (mainContent) mainContent.classList.remove('expanded');
            }
        }, 250);
    });
    
    // Tutup sidebar saat link diklik di mobile (pastikan link bisa diklik)
    const sidebarLinks = document.querySelectorAll('.sidebar-menu a');
    sidebarLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            // Jangan prevent default, biarkan link bekerja
            if (window.innerWidth <= 991.98) {
                sidebar.classList.remove('show');
                if (sidebarOverlay) sidebarOverlay.classList.remove('show');
                document.body.style.overflow = '';
            }
        });
    });
    
    // Mencegah scroll menyebar saat scroll di sidebar
    const sidebarContent = document.querySelector('.sidebar-content');
    if (sidebarContent) {
        sidebarContent.addEventListener('wheel', function(e) {
            e.stopPropagation();
        });
    }
});
</script>