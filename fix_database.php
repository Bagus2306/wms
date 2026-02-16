<?php
require_once 'config/config.php';

if (!isAdmin()) {
    die('Akses ditolak! Hanya admin yang dapat menjalankan script ini.');
}

$database = new Database();
$db = $database->getConnection();

echo "<!DOCTYPE html>
<html>
<head>
    <title>Fix Database - WMS System</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css' rel='stylesheet'>
    <style>
        body { padding: 30px; background: #f8f9fc; }
        .card { border-radius: 20px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='card p-4'>
            <h2 class='mb-4'>Database Fix Tool</h2>";

// Function to execute query
function runQuery($db, $query, $description) {
    echo "<div class='mb-3'>";
    echo "<strong>$description</strong><br>";
    try {
        $db->exec($query);
        echo "<span class='success'>✓ SUCCESS</span>";
    } catch (PDOException $e) {
        echo "<span class='error'>✗ ERROR: " . $e->getMessage() . "</span>";
    }
    echo "</div>";
}

// 1. Check and create rm_outbound table
runQuery($db, "
    CREATE TABLE IF NOT EXISTS rm_outbound (
        id INT PRIMARY KEY AUTO_INCREMENT,
        outbound_number VARCHAR(50) UNIQUE NOT NULL,
        inbound_id INT NOT NULL,
        sku VARCHAR(50) NOT NULL,
        nama_barang VARCHAR(200) NOT NULL,
        quantity_keluar INT NOT NULL,
        jam_keluar TIME NOT NULL,
        tanggal_keluar DATE NOT NULL,
        no_pallet VARCHAR(50),
        inisial_checker VARCHAR(10),
        qr_code_scanned TEXT,
        keterangan TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (inbound_id) REFERENCES rm_inbound(id) ON DELETE CASCADE
    )
", "Create rm_outbound table");

// 2. Check and create pm_outbound table
runQuery($db, "
    CREATE TABLE IF NOT EXISTS pm_outbound (
        id INT PRIMARY KEY AUTO_INCREMENT,
        outbound_number VARCHAR(50) UNIQUE NOT NULL,
        inbound_id INT NOT NULL,
        sku VARCHAR(50) NOT NULL,
        nama_barang VARCHAR(200) NOT NULL,
        quantity_keluar INT NOT NULL,
        jam_keluar TIME NOT NULL,
        tanggal_keluar DATE NOT NULL,
        no_pallet VARCHAR(50),
        inisial_checker VARCHAR(10),
        qr_code_scanned TEXT,
        keterangan TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (inbound_id) REFERENCES pm_inbound(id) ON DELETE CASCADE
    )
", "Create pm_outbound table");

// 3. Check and create fg_outbound table
runQuery($db, "
    CREATE TABLE IF NOT EXISTS fg_outbound (
        id INT PRIMARY KEY AUTO_INCREMENT,
        outbound_number VARCHAR(50) UNIQUE NOT NULL,
        inbound_id INT NOT NULL,
        sku VARCHAR(50) NOT NULL,
        nama_barang VARCHAR(200) NOT NULL,
        quantity_keluar INT NOT NULL,
        jam_keluar TIME NOT NULL,
        tanggal_keluar DATE NOT NULL,
        no_pallet VARCHAR(50),
        inisial_checker VARCHAR(10),
        qr_code_scanned TEXT,
        location_id INT,
        location_code VARCHAR(50),
        keterangan TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (inbound_id) REFERENCES fg_inbound(id) ON DELETE CASCADE
    )
", "Create fg_outbound table");

// 4. Verify tables
echo "<div class='mt-4'>";
echo "<h5>Verification:</h5>";
$tables = ['rm_inbound', 'rm_outbound', 'pm_inbound', 'pm_outbound', 'fg_inbound', 'fg_outbound'];
foreach ($tables as $table) {
    try {
        $result = $db->query("SELECT COUNT(*) as total FROM $table");
        $count = $result->fetch(PDO::FETCH_ASSOC)['total'];
        echo "<div>✓ Table <strong>$table</strong> exists - $count records</div>";
    } catch (Exception $e) {
        echo "<div>✗ Table <strong>$table</strong> missing</div>";
    }
}
echo "</div>";

echo "<div class='mt-4'>
        <a href='rm_inbound.php' class='btn btn-primary'>Go to RM Inbound</a>
        <a href='view_inbound.php?type=rm&id=1' class='btn btn-info'>Test View Inbound</a>
      </div>";

echo "</div></div></body></html>";
?>