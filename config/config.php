<?php
// ============================================
// CONFIG.PHP - Konfigurasi Database dan Fungsi Umum
// ============================================

// Mulai session hanya jika belum aktif
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Jakarta');

// URL
define('BASE_URL', 'http://localhost/wms');

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'wms_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// Load database class
require_once 'database.php';

/**
 * Mengembalikan role user yang sedang login dalam huruf kecil.
 * Jika tidak ada, mengembalikan string kosong.
 */
function getCurrentRole() {
    return isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';
}

/**
 * Cek apakah user sudah login
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Cek apakah user adalah admin (termasuk superadmin)
 */
function isAdmin() {
    $role = getCurrentRole();
    return in_array($role, ['admin', 'superadmin']);
}

/**
 * Cek apakah user adalah supervisor (termasuk admin dan superadmin)
 */
function isSupervisor() {
    $role = getCurrentRole();
    return in_array($role, ['admin', 'superadmin', 'supervisor']);
}

/**
 * Cek apakah user adalah checker (termasuk admin, superadmin, supervisor)
 */
function isChecker() {
    $role = getCurrentRole();
    return in_array($role, ['admin', 'superadmin', 'supervisor', 'checker']);
}

/**
 * Cek apakah user adalah security (termasuk admin, superadmin)
 */
function isSecurity() {
    $role = getCurrentRole();
    return in_array($role, ['admin', 'superadmin', 'security']);
}

/**
 * Catat aktivitas user ke dalam log
 */
function logActivity($user_id, $action, $table_name = null, $record_id = null, $old_data = null, $new_data = null) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "INSERT INTO user_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address, user_agent) 
                  VALUES (:user_id, :action, :table_name, :record_id, :old_data, :new_data, :ip_address, :user_agent)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':action', $action);
        $stmt->bindParam(':table_name', $table_name);
        $stmt->bindParam(':record_id', $record_id);
        $stmt->bindParam(':old_data', $old_data);
        $stmt->bindParam(':new_data', $new_data);
        $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
        $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
        $stmt->execute();
    } catch (Exception $e) {
        // Silent fail
    }
}

// Fungsi QR Code dengan API yang lebih stabil
function generateQRCode($data) {
    // Format data untuk QR
    $qr_text = '';
    if (is_array($data)) {
        $qr_text = $data['inbound_number'] . '|' . $data['no_pallet'] . '|' . $data['sku'];
    } else {
        $qr_text = $data;
    }
    
    // Gunakan API QR Code Server yang lebih stabil
    $size = "200x200";
    $qr_code_url = "https://api.qrserver.com/v1/create-qr-code/?size={$size}&data=" . urlencode($qr_text);
    
    return $qr_code_url;
}

// Fungsi alternatif jika API utama error
function generateQRCodeBackup($data) {
    $qr_text = urlencode($data);
    return "https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl={$qr_text}&choe=UTF-8";
}

function generateInboundNumber($type) {
    $prefix = '';
    switch($type) {
        case 'rm': $prefix = 'RM'; break;
        case 'pm': $prefix = 'PM'; break;
        case 'fg': $prefix = 'FG'; break;
    }
    return $prefix . '-IN-' . date('Ymd') . '-' . rand(1000, 9999);
}

function generateOutboundNumber($type) {
    $prefix = '';
    switch($type) {
        case 'rm': $prefix = 'RM'; break;
        case 'pm': $prefix = 'PM'; break;
        case 'fg': $prefix = 'FG'; break;
    }
    return $prefix . '-OUT-' . date('Ymd') . '-' . rand(1000, 9999);
}

function generateNoPallet() {
    return 'PAL-' . date('Ym') . '-' . rand(1000, 9999);
}

function generateResidentalID() {
    return 'RES-' . date('Ymd') . '-' . rand(1000, 9999);
}

function getConnection() {
    $database = new Database();
    return $database->getConnection();
}

function formatTanggal($date) {
    return date('d/m/Y', strtotime($date));
}

function formatRupiah($number) {
    return number_format($number, 0, ',', '.');
}
?>