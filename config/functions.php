function generateEstimasiID() {
    $date = date('Ymd');
    $prefix = 'EST';
    
    global $db;
    $query = "SELECT COUNT(*) as total FROM estimasi_bongkar WHERE DATE(created_at) = CURDATE()";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $sequence = str_pad($result['total'] + 1, 4, '0', STR_PAD_LEFT);
    
    return $prefix . $date . $sequence;
}