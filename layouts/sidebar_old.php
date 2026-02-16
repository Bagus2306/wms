<?php
// Sidebar navigation items
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-header">
        <h3>WMS System</h3>
        <p>Warehouse Management</p>
    </div>
    
    <div class="menu-section">
        <div class="menu-title">Main</div>
    </div>
    <ul>
        <li>
            <a href="index.php" class="<?php echo $currentPage == 'index.php' ? 'active' : ''; ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>
    </ul>
    
    <div class="menu-section">
        <div class="menu-title">Raw Material</div>
    </div>
    <ul>
        <li>
            <a href="rm_items.php" class="<?php echo $currentPage == 'rm_items.php' ? 'active' : ''; ?>">
                <i class="bi bi-database"></i> Master Item
            </a>
        </li>
        <li>
            <a href="rm_inbound.php" class="<?php echo $currentPage == 'rm_inbound.php' ? 'active' : ''; ?>">
                <i class="bi bi-arrow-down-circle"></i> Barang Masuk
            </a>
        </li>
        <li>
            <a href="rm_outbound.php" class="<?php echo $currentPage == 'rm_outbound.php' ? 'active' : ''; ?>">
                <i class="bi bi-arrow-up-circle"></i> Barang Keluar
            </a>
        </li>
        <li>
            <a href="rm_stock.php" class="<?php echo $currentPage == 'rm_stock.php' ? 'active' : ''; ?>">
                <i class="bi bi-pie-chart"></i> Stock Report
            </a>
        </li>
    </ul>
    
    <div class="menu-section">
        <div class="menu-title">Packaging Material</div>
    </div>
    <ul>
        <li>
            <a href="pm_items.php" class="<?php echo $currentPage == 'pm_items.php' ? 'active' : ''; ?>">
                <i class="bi bi-database"></i> Master Item
            </a>
        </li>
        <li>
            <a href="pm_inbound.php" class="<?php echo $currentPage == 'pm_inbound.php' ? 'active' : ''; ?>">
                <i class="bi bi-arrow-down-circle"></i> Barang Masuk
            </a>
        </li>
        <li>
            <a href="pm_outbound.php" class="<?php echo $currentPage == 'pm_outbound.php' ? 'active' : ''; ?>">
                <i class="bi bi-arrow-up-circle"></i> Barang Keluar
            </a>
        </li>
        <li>
            <a href="pm_stock.php" class="<?php echo $currentPage == 'pm_stock.php' ? 'active' : ''; ?>">
                <i class="bi bi-pie-chart"></i> Stock Report
            </a>
        </li>
    </ul>
    
    <div class="menu-section">
        <div class="menu-title">Finish Goods</div>
    </div>
    <ul>
        <li>
            <a href="fg_items.php" class="<?php echo $currentPage == 'fg_items.php' ? 'active' : ''; ?>">
                <i class="bi bi-database"></i> Master Item
            </a>
        </li>
        <li>
            <a href="fg_inbound.php" class="<?php echo $currentPage == 'fg_inbound.php' ? 'active' : ''; ?>">
                <i class="bi bi-arrow-down-circle"></i> Barang Masuk
            </a>
        </li>
        <li>
            <a href="fg_outbound.php" class="<?php echo $currentPage == 'fg_outbound.php' ? 'active' : ''; ?>">
                <i class="bi bi-arrow-up-circle"></i> Barang Keluar
            </a>
        </li>
        <li>
            <a href="racking.php" class="<?php echo $currentPage == 'racking.php' ? 'active' : ''; ?>">
                <i class="bi bi-grid-3x3"></i> Racking
            </a>
        </li>
        <li>
            <a href="fg_release.php" class="<?php echo $currentPage == 'fg_release.php' ? 'active' : ''; ?>">
                <i class="bi bi-check-circle"></i> Lab Release
            </a>
        </li>
        <li>
            <a href="fg_stock.php" class="<?php echo $currentPage == 'fg_stock.php' ? 'active' : ''; ?>">
                <i class="bi bi-pie-chart"></i> Stock Report
            </a>
        </li>
    </ul>
    
    <div class="menu-section">
        <div class="menu-title">Operations</div>
    </div>
    <ul>
        <li>
            <a href="residental.php" class="<?php echo $currentPage == 'residental.php' ? 'active' : ''; ?>">
                <i class="bi bi-truck"></i> Residentals
            </a>
        </li>
        <li>
            <a href="estimasi.php" class="<?php echo $currentPage == 'estimasi.php' ? 'active' : ''; ?>">
                <i class="bi bi-calculator"></i> Estimasi Kebutuhan
            </a>
        </li>
    </ul>
    
    <?php if(isAdmin()): ?>
    <div class="menu-section">
        <div class="menu-title">Administrator</div>
    </div>
    <ul>
        <li>
            <a href="users.php" class="<?php echo $currentPage == 'users.php' ? 'active' : ''; ?>">
                <i class="bi bi-people"></i> Users
            </a>
        </li>
        <li>
            <a href="checkers.php" class="<?php echo $currentPage == 'checkers.php' ? 'active' : ''; ?>">
                <i class="bi bi-person-badge"></i> Checkers
            </a>
        </li>
        <li>
            <a href="suppliers.php" class="<?php echo $currentPage == 'suppliers.php' ? 'active' : ''; ?>">
                <i class="bi bi-building"></i> Suppliers
            </a>
        </li>
        <li>
            <a href="spv.php" class="<?php echo $currentPage == 'spv.php' ? 'active' : ''; ?>">
                <i class="bi bi-person-check"></i> Supervisor
            </a>
        </li>
        <li>
            <a href="parameters.php" class="<?php echo $currentPage == 'parameters.php' ? 'active' : ''; ?>">
                <i class="bi bi-sliders"></i> Parameters
            </a>
        </li>
        <li>
            <a href="logs.php" class="<?php echo $currentPage == 'logs.php' ? 'active' : ''; ?>">
                <i class="bi bi-journal-text"></i> Activity Logs
            </a>
        </li>
    </ul>
    <?php endif; ?>
    
    <ul>
        <li>
            <a href="logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </li>
    </ul>
    
    <div style="padding: 20px; color: rgba(255,255,255,0.5); font-size: 12px; text-align: center; margin-top: 20px;">
        <hr style="border-color: rgba(255,255,255,0.1);">
        <p>Welcome, <?php echo $_SESSION['full_name'] ?? 'User'; ?></p>
        <p><?php echo isset($_SESSION['role']) ? ucfirst($_SESSION['role']) : ''; ?></p>
        <p>© 2024 WMS System</p>
    </div>
</div>

<style>
.sidebar {
    width: 250px;
    min-height: 100vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    transition: all 0.3s;
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    overflow-y: auto;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
}

.sidebar .sidebar-header {
    padding: 20px;
    background: rgba(0,0,0,0.1);
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.sidebar .sidebar-header h3 {
    color: white;
    margin: 0;
    font-size: 24px;
    font-weight: 600;
}

.sidebar .sidebar-header p {
    color: rgba(255,255,255,0.8);
    margin: 5px 0 0 0;
    font-size: 14px;
}

.sidebar ul {
    list-style: none;
    padding: 20px 0;
    margin: 0;
}

.sidebar ul li {
    padding: 0;
    margin: 5px 0;
}

.sidebar ul li a {
    padding: 12px 20px;
    display: block;
    color: rgba(255,255,255,0.8);
    text-decoration: none;
    transition: all 0.3s;
    border-left: 3px solid transparent;
}

.sidebar ul li a:hover {
    color: white;
    background: rgba(255,255,255,0.1);
    border-left-color: white;
    transform: translateX(5px);
}

.sidebar ul li a.active {
    color: white;
    background: rgba(255,255,255,0.2);
    border-left-color: white;
}

.sidebar ul li a i {
    margin-right: 10px;
    width: 20px;
    text-align: center;
}

.menu-section {
    margin-top: 20px;
    padding: 0 20px;
}

.menu-title {
    color: rgba(255,255,255,0.5);
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 10px;
}
</style>