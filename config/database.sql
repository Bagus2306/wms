-- =====================================================
-- DROP TABLES IF EXISTS (URUTAN HARUS BENAR)
-- =====================================================
DROP TABLE IF EXISTS fg_outbound;
DROP TABLE IF EXISTS fg_inbound;
DROP TABLE IF EXISTS racking_locations;
DROP TABLE IF EXISTS fg_items;
DROP TABLE IF EXISTS pm_outbound;
DROP TABLE IF EXISTS pm_inbound;
DROP TABLE IF EXISTS pm_items;
DROP TABLE IF EXISTS rm_outbound;
DROP TABLE IF EXISTS rm_inbound;
DROP TABLE IF EXISTS rm_items;
DROP TABLE IF EXISTS residental_time;
DROP TABLE IF EXISTS estimasi_parameters;
DROP TABLE IF EXISTS stock_history;
DROP TABLE IF EXISTS user_logs;
DROP TABLE IF EXISTS checkers;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS spv;
DROP TABLE IF EXISTS users;

-- =====================================================
-- CREATE DATABASE
-- =====================================================
CREATE DATABASE IF NOT EXISTS wms_system;
USE wms_system;

-- =====================================================
-- USERS & AUTHENTICATION TABLES
-- =====================================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    full_name VARCHAR(100),
    role ENUM('admin', 'supervisor', 'checker', 'security', 'viewer') NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE user_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(255),
    table_name VARCHAR(50),
    record_id INT,
    old_data JSON,
    new_data JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- MASTER DATA TABLES
-- =====================================================
CREATE TABLE checkers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    checker_id VARCHAR(20) UNIQUE NOT NULL,
    nama_checker VARCHAR(100) NOT NULL,
    inisial_checker VARCHAR(10) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE suppliers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    supplier_id VARCHAR(20) UNIQUE NOT NULL,
    nama_supplier VARCHAR(100) NOT NULL,
    alamat TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    inisial_checker VARCHAR(10),
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE spv (
    id INT PRIMARY KEY AUTO_INCREMENT,
    spv_id VARCHAR(20) UNIQUE NOT NULL,
    nama_spv VARCHAR(100) NOT NULL,
    inisial_spv VARCHAR(10) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- =====================================================
-- RAW MATERIAL TABLES
-- =====================================================
CREATE TABLE rm_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sku VARCHAR(50) UNIQUE NOT NULL,
    nama_barang VARCHAR(200) NOT NULL,
    category VARCHAR(50) DEFAULT 'Raw Material',
    min_stock INT DEFAULT 10,
    max_stock INT DEFAULT 1000,
    reorder_point INT DEFAULT 50,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- PERBAIKAN: Ubah qr_code dari VARCHAR(255) menjadi TEXT
CREATE TABLE rm_inbound (
    id INT PRIMARY KEY AUTO_INCREMENT,
    inbound_number VARCHAR(50) UNIQUE NOT NULL,
    sku VARCHAR(50) NOT NULL,
    nama_barang VARCHAR(200) NOT NULL,
    supplier_id VARCHAR(20),
    supplier_name VARCHAR(100),
    exp_date DATE,
    tanggal_terima DATE NOT NULL,
    quantity_diterima INT NOT NULL,
    no_pallet VARCHAR(50) NOT NULL,
    allergen ENUM('Allergen', 'Non Allergen') NOT NULL,
    inisial_checker VARCHAR(10),
    kode_produksi VARCHAR(100),
    timestamp_inbound DATETIME DEFAULT CURRENT_TIMESTAMP,
    qr_code TEXT,  -- DIUBAH dari VARCHAR(255) menjadi TEXT
    is_printed BOOLEAN DEFAULT FALSE,
    status VARCHAR(20) DEFAULT 'In Stock',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sku) REFERENCES rm_items(sku),
    FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE rm_outbound (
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
    qr_code_scanned TEXT,  -- DIUBAH menjadi TEXT
    keterangan TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inbound_id) REFERENCES rm_inbound(id),
    FOREIGN KEY (sku) REFERENCES rm_items(sku),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- =====================================================
-- PACKAGING MATERIAL TABLES
-- =====================================================
CREATE TABLE pm_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sku VARCHAR(50) UNIQUE NOT NULL,
    nama_barang VARCHAR(200) NOT NULL,
    category VARCHAR(50) DEFAULT 'Packaging Material',
    min_stock INT DEFAULT 10,
    max_stock INT DEFAULT 1000,
    reorder_point INT DEFAULT 50,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- PERBAIKAN: Ubah qr_code dari VARCHAR(255) menjadi TEXT
CREATE TABLE pm_inbound (
    id INT PRIMARY KEY AUTO_INCREMENT,
    inbound_number VARCHAR(50) UNIQUE NOT NULL,
    sku VARCHAR(50) NOT NULL,
    nama_barang VARCHAR(200) NOT NULL,
    supplier_id VARCHAR(20),
    supplier_name VARCHAR(100),
    exp_date DATE,
    tanggal_terima DATE NOT NULL,
    quantity_diterima INT NOT NULL,
    no_pallet VARCHAR(50) NOT NULL,
    allergen ENUM('Allergen', 'Non Allergen') NOT NULL,
    inisial_checker VARCHAR(10),
    kode_produksi VARCHAR(100),
    timestamp_inbound DATETIME DEFAULT CURRENT_TIMESTAMP,
    qr_code TEXT,  -- DIUBAH dari VARCHAR(255) menjadi TEXT
    is_printed BOOLEAN DEFAULT FALSE,
    status VARCHAR(20) DEFAULT 'In Stock',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sku) REFERENCES pm_items(sku),
    FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE pm_outbound (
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
    qr_code_scanned TEXT,  -- DIUBAH menjadi TEXT
    keterangan TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inbound_id) REFERENCES pm_inbound(id),
    FOREIGN KEY (sku) REFERENCES pm_items(sku),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- =====================================================
-- FINISH GOODS TABLES
-- =====================================================
CREATE TABLE fg_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sku VARCHAR(50) UNIQUE NOT NULL,
    nama_barang VARCHAR(200) NOT NULL,
    expired_date DATE,
    satuan VARCHAR(20),
    berat_kg_per_pcs DECIMAL(10,2),
    category VARCHAR(50) DEFAULT 'Finish Goods',
    min_stock INT DEFAULT 10,
    max_stock INT DEFAULT 1000,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE racking_locations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    location_code VARCHAR(50) UNIQUE NOT NULL,
    location_type ENUM('Drive In', 'Floor', 'Anteroom', 'HFD Luar', 'HFD Dalam') NOT NULL,
    zone VARCHAR(50),
    capacity INT DEFAULT 1,
    status ENUM('Hijau', 'Merah') DEFAULT 'Merah',
    current_item_id INT,
    current_inbound_id INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- PERBAIKAN: Ubah qr_code dari VARCHAR(255) menjadi TEXT
CREATE TABLE fg_inbound (
    id INT PRIMARY KEY AUTO_INCREMENT,
    inbound_number VARCHAR(50) UNIQUE NOT NULL,
    sku VARCHAR(50) NOT NULL,
    nama_barang VARCHAR(200) NOT NULL,
    kode_produksi VARCHAR(100),
    kode_spv VARCHAR(50),
    exp_date DATE NOT NULL,
    tanggal_terima DATE NOT NULL,
    quantity_diterima INT NOT NULL,
    no_pallet VARCHAR(50) NOT NULL,
    allergen ENUM('Allergen', 'Non Allergen') NOT NULL,
    inisial_checker VARCHAR(10),
    timestamp_inbound DATETIME DEFAULT CURRENT_TIMESTAMP,
    location_id INT,
    location_code VARCHAR(50),
    qr_code TEXT,  -- DIUBAH dari VARCHAR(255) menjadi TEXT
    is_printed BOOLEAN DEFAULT FALSE,
    status ENUM('Block Stock', 'Release', 'In Stock') DEFAULT 'Block Stock',
    lab_release_date DATETIME,
    lab_released_by INT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sku) REFERENCES fg_items(sku),
    FOREIGN KEY (location_id) REFERENCES racking_locations(id),
    FOREIGN KEY (lab_released_by) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE fg_outbound (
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
    qr_code_scanned TEXT,  -- DIUBAH menjadi TEXT
    location_id INT,
    location_code VARCHAR(50),
    keterangan TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inbound_id) REFERENCES fg_inbound(id),
    FOREIGN KEY (sku) REFERENCES fg_items(sku),
    FOREIGN KEY (location_id) REFERENCES racking_locations(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- =====================================================
-- RESIDENTAL TIME TABLES
-- =====================================================
CREATE TABLE residental_time (
    id INT PRIMARY KEY AUTO_INCREMENT,
    residental_id VARCHAR(50) UNIQUE NOT NULL,
    no_mobil VARCHAR(50) NOT NULL,
    material_type ENUM('Raw Material', 'Packaging Material', 'Finish Goods') NOT NULL,
    kedatangan_registrasi DATETIME NOT NULL,
    mulai_proses_bongkar DATETIME,
    selesai_bongkar DATETIME,
    jumlah_personil INT DEFAULT 0,
    status VARCHAR(50) DEFAULT 'Waiting',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- =====================================================
-- ESTIMASI KEBUTUHAN PARAMETERS
-- =====================================================
CREATE TABLE estimasi_parameters (
    id INT PRIMARY KEY AUTO_INCREMENT,
    material_type ENUM('Raw Material', 'Packaging Material') NOT NULL,
    parameter_name VARCHAR(100) NOT NULL,
    parameter_value INT NOT NULL,
    description TEXT,
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES users(id)
);

-- =====================================================
-- STOCK HISTORY
-- =====================================================
CREATE TABLE stock_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sku VARCHAR(50) NOT NULL,
    nama_barang VARCHAR(200),
    category VARCHAR(50),
    tanggal DATE NOT NULL,
    barang_masuk INT DEFAULT 0,
    barang_keluar INT DEFAULT 0,
    stock_akhir INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- INSERT INITIAL DATA
-- =====================================================

-- Insert Users (password: 123456)
INSERT INTO users (username, password, full_name, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin'),
('supervisor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Supervisor', 'supervisor'),
('checker', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Checker', 'checker'),
('security', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Security', 'security'),
('viewer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Viewer', 'viewer');

-- Insert Checkers
INSERT INTO checkers (checker_id, nama_checker, inisial_checker) VALUES
('CHK001', 'Ahmad Fauzi', 'AF'),
('CHK002', 'Budi Santoso', 'BS'),
('CHK003', 'Citra Dewi', 'CD');

-- Insert Suppliers
INSERT INTO suppliers (supplier_id, nama_supplier, inisial_checker) VALUES
('SUP001', 'PT Sumber Makmur', 'SM'),
('SUP002', 'CV Berkah Jaya', 'BJ'),
('SUP003', 'PT Indofood Sukses', 'IF');

-- Insert SPV
INSERT INTO spv (spv_id, nama_spv, inisial_spv) VALUES
('SPV001', 'Dian Purnama', 'DP'),
('SPV002', 'Eko Prasetyo', 'EP');

-- Insert Estimasi Parameters
INSERT INTO estimasi_parameters (material_type, parameter_name, parameter_value, description) VALUES
('Raw Material', 'Safety Stock', 30, 'Safety stock in days'),
('Raw Material', 'Lead Time', 7, 'Supplier lead time in days'),
('Raw Material', 'Reorder Point', 50, 'Minimum stock before reorder'),
('Packaging Material', 'Safety Stock', 20, 'Safety stock in days'),
('Packaging Material', 'Lead Time', 5, 'Supplier lead time in days'),
('Packaging Material', 'Reorder Point', 40, 'Minimum stock before reorder');

-- Insert Racking Locations for Finish Goods
INSERT INTO racking_locations (location_code, location_type, zone, status) VALUES
('HFD-LUAR-DRIVE-001', 'Drive In', 'HFD Luar', 'Merah'),
('HFD-LUAR-DRIVE-002', 'Drive In', 'HFD Luar', 'Merah'),
('HFD-LUAR-FLOOR-001', 'Floor', 'HFD Luar', 'Merah'),
('HFD-LUAR-FLOOR-002', 'Floor', 'HFD Luar', 'Merah'),
('ANTEROOM-001', 'Anteroom', 'Anteroom', 'Merah'),
('ANTEROOM-002', 'Anteroom', 'Anteroom', 'Merah'),
('HFD-DALAM-001', 'HFD Dalam', 'HFD Dalam', 'Merah'),
('HFD-DALAM-002', 'HFD Dalam', 'HFD Dalam', 'Merah');

-- Insert Raw Material Items
INSERT INTO rm_items (sku, nama_barang, min_stock, max_stock, reorder_point) VALUES
('RM001', 'Tepung Terigu', 50, 500, 100),
('RM002', 'Gula Pasir', 40, 400, 80),
('RM003', 'Minyak Goreng', 30, 300, 60),
('RM004', 'Telur', 20, 200, 40),
('RM005', 'Mentega', 25, 250, 50);

-- Insert Packaging Material Items
INSERT INTO pm_items (sku, nama_barang, min_stock, max_stock, reorder_point) VALUES
('PM001', 'Karton Box', 100, 1000, 200),
('PM002', 'Plastic Wrap', 50, 500, 100),
('PM003', 'Sticker Label', 200, 2000, 400),
('PM004', 'Tape', 80, 800, 150),
('PM005', 'Pallet Kayu', 30, 300, 60);

-- Insert Finish Goods Items
INSERT INTO fg_items (sku, nama_barang, expired_date, satuan, berat_kg_per_pcs) VALUES
('FG001', 'Roti Tawar', '2024-12-31', 'Pcs', 0.5),
('FG002', 'Biskuit Coklat', '2025-06-30', 'Pcs', 0.25),
('FG003', 'Kue Kering', '2025-03-31', 'Pcs', 0.3),
('FG004', 'Donat', '2024-11-30', 'Pcs', 0.4),
('FG005', 'Pie Buah', '2024-10-31', 'Pcs', 0.35);