<?php
// page_template.php - Template untuk halaman baru
require_once 'config/config.php';

// Cek login
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Set page title
$pageTitle = 'Judul Halaman';

// Include header
include 'layouts/header.php';

// Include sidebar
include 'layouts/sidebar.php';
?>

<div class="content">
    <div class="navbar-top">
        <h5 class="mb-0">
            <i class="bi bi-[icon] me-2"></i> Judul Halaman
        </h5>
        <div>
            <span class="text-muted me-3">
                <i class="bi bi-calendar"></i> <?php echo date('d F Y'); ?>
            </span>
            <span class="badge bg-primary"><?php echo ucfirst($_SESSION['role']); ?></span>
        </div>
    </div>
    
    <h2 class="page-title">Judul Halaman</h2>
    
    <!-- KONTEN HALAMAN DI SINI -->
    <div class="row">
        <div class="col-12">
            <div class="table-container">
                <!-- Isi konten -->
            </div>
        </div>
    </div>
    
</div>

<?php
// Script tambahan jika diperlukan
$scripts = '
<script>
// JavaScript khusus halaman ini
</script>
';

include 'layouts/footer.php';
?>