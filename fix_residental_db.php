<?php
require_once 'config/config.php';

if (!isAdmin()) {
    die("Akses ditolak! Hanya admin yang dapat menjalankan script ini.");
}

$database = new Database();
$db = $database->getConnection();

echo "<!DOCTYPE html>
<html>
<head>
    <title>Fix Residental Database</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css' rel='stylesheet'>
    <style>
        body { padding: 30px; background: #f8f9fc; }
        .card { border-radius: 20px; padding: 30px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .success { color: #1cc88a; }
        .error { color: #e74a3b; }
        pre { background: #f8f9fc; padding: 15px; border-radius: 10px; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='card'>
            <h2 class='mb-4'>🔧 Fix Residental Database</h2>";

// 1. Cek apakah tabel residental_time ada
try {
    $db->query("SELECT 1 FROM residental_time LIMIT 1");
    echo "<p class='success'>✓ Tabel residental_time sudah ada</p>";
} catch (Exception $e) {
    echo "<p class='error'>✗ Tabel residental_time tidak ditemukan! Membuat tabel...</p>";
    
    // Buat tabel residental_time
    $query = "CREATE TABLE IF NOT EXISTS residental_time (
        id INT PRIMARY KEY AUTO_INCREMENT,
        residental_id VARCHAR(50) UNIQUE NOT NULL,
        no_mobil VARCHAR(50) NOT NULL,
        material_type ENUM('Raw Material', 'Packaging Material', 'Finish Goods') NOT NULL,
        kedatangan_registrasi DATETIME NOT NULL,
        mulai_proses_bongkar DATETIME NULL,
        selesai_bongkar DATETIME NULL,
        jumlah_personil INT NULL DEFAULT 0,
        status VARCHAR(50) DEFAULT 'Waiting',
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        
        -- Finish Goods fields
        nomor_so VARCHAR(50) NULL,
        nomor_do VARCHAR(50) NULL,
        jam_berangkat TIME NULL,
        tujuan VARCHAR(100) NULL,
        kode VARCHAR(50) NULL,
        nama_material VARCHAR(200) NULL,
        kode_produksi VARCHAR(50) NULL,
        in_car INT NULL,
        in_pack INT NULL,
        no_segel VARCHAR(50) NULL,
        no_shipment VARCHAR(50) NULL,
        status_change_shipment VARCHAR(20) NULL,
        satuan_gramasi DECIMAL(10,2) NULL,
        total_berat DECIMAL(15,2) NULL,
        produktivitas DECIMAL(15,4) NULL,
        
        -- Raw Material fields
        nama_barang VARCHAR(200) NULL,
        qty_barang DECIMAL(15,2) NULL,
        keterangan TEXT NULL,
        residental_time DECIMAL(15,4) NULL,
        
        -- Packaging Material fields
        mobil_ke INT NULL DEFAULT 1,
        residental_time_pm DECIMAL(15,4) NULL,
        
        -- Time fields
        satuan_jam TIME NULL,
        satuan_menit INT NULL,
        durasi TIME NULL
    )";
    
    $db->exec($query);
    echo "<p class='success'>✓ Tabel residental_time berhasil dibuat</p>";
}

// 2. Perbaiki struktur kolom
echo "<h5 class='mt-4'>Memperbaiki struktur kolom...</h5>";

$fixes = [
    "ALTER TABLE residental_time MODIFY COLUMN in_car INT NULL",
    "ALTER TABLE residental_time MODIFY COLUMN in_pack INT NULL",
    "ALTER TABLE residental_time MODIFY COLUMN mobil_ke INT NULL DEFAULT 1",
    "ALTER TABLE residental_time MODIFY COLUMN jumlah_personil INT NULL DEFAULT 0",
    "ALTER TABLE residental_time MODIFY COLUMN satuan_menit INT NULL",
    "ALTER TABLE residental_time MODIFY COLUMN qty_barang DECIMAL(15,2) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN total_berat DECIMAL(15,2) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN satuan_gramasi DECIMAL(10,2) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN produktivitas DECIMAL(15,4) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN residental_time DECIMAL(15,4) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN residental_time_pm DECIMAL(15,4) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN nomor_so VARCHAR(50) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN nomor_do VARCHAR(50) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN jam_berangkat TIME NULL",
    "ALTER TABLE residental_time MODIFY COLUMN tujuan VARCHAR(100) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN kode VARCHAR(50) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN nama_material VARCHAR(200) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN kode_produksi VARCHAR(50) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN no_segel VARCHAR(50) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN no_shipment VARCHAR(50) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN status_change_shipment VARCHAR(20) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN nama_barang VARCHAR(200) NULL",
    "ALTER TABLE residental_time MODIFY COLUMN keterangan TEXT NULL",
    "ALTER TABLE residental_time MODIFY COLUMN satuan_jam TIME NULL",
    "ALTER TABLE residental_time MODIFY COLUMN durasi TIME NULL"
];

foreach ($fixes as $fix) {
    try {
        $db->exec($fix);
        echo "<p class='success'>✓ " . substr($fix, 0, 50) . "...</p>";
    } catch (Exception $e) {
        echo "<p class='error'>✗ " . $e->getMessage() . "</p>";
    }
}

// 3. Insert data default untuk testing
echo "<h5 class='mt-4'>Insert data sample...</h5>";

try {
    // Cek apakah sudah ada data
    $stmt = $db->query("SELECT COUNT(*) as total FROM residental_time");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    if ($count == 0) {
        // Insert sample data untuk Finish Goods
        $query = "INSERT INTO residental_time (residental_id, no_mobil, material_type, kedatangan_registrasi, jumlah_personil, status) VALUES 
                  ('RES-20260212-1001', 'B 9823 UEW', 'Finish Goods', '2026-02-12 08:30:00', 4, 'Selesai'),
                  ('RES-20260212-1002', 'B 9927 BCV', 'Raw Material', '2026-02-12 09:15:00', 3, 'Selesai'),
                  ('RES-20260212-1003', 'A 8137 ZM', 'Packaging Material', '2026-02-12 10:00:00', 3, 'Selesai')";
        $db->exec($query);
        echo "<p class='success'>✓ Data sample berhasil ditambahkan</p>";
    } else {
        echo "<p class='success'>✓ Sudah ada $count data residental</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>✗ " . $e->getMessage() . "</p>";
}

echo "<div class='mt-4'>
        <a href='residental.php' class='btn btn-primary'>Go to Residental Page</a>
        <a href='javascript:history.back()' class='btn btn-secondary ms-2'>Back</a>
      </div>";

echo "</div></div></body></html>";
?>