<?php
// Debug mode - tampilkan semua error
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Pastikan tidak ada output sebelum header
ob_start();

try {
    require_once __DIR__ . "/../../config/connection.php";
} catch (Exception $e) {
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Error koneksi database: ' . $e->getMessage()
    ]);
    exit;
}

// Cek apakah file log_activity ada
$has_log_activity = false;
if (file_exists(__DIR__ . "/../../functions/log_activity.php")) {
    require_once __DIR__ . "/../../functions/log_activity.php";
    $has_log_activity = function_exists('log_activity');
}

// Hapus semua output buffer sebelumnya
ob_end_clean();

header('Content-Type: application/json');

$db = new DBConnection();
$conn = $db->get();

// Ambil data JSON dari request
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Debug: log data yang diterima
file_put_contents(__DIR__ . '/debug.log', date('Y-m-d H:i:s') . " - Data received: " . $json . "\n", FILE_APPEND);

if (!isset($data['detail']) || empty($data['detail'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Data detail penjualan kosong'
    ]);
    exit;
}

$user_id = 1; // Ganti dengan session user yang sedang login
$detail = $data['detail'];

// Mulai transaksi
$conn->begin_transaction();

try {
    // Ambil idmargin_penjualan yang aktif
    $margin_query = $conn->query("SELECT idmargin_penjualan FROM margin_penjualan WHERE status = 'Aktif' OR status = 1 LIMIT 1");
    $idmargin_penjualan = null;
    if ($margin_query && $row_margin = $margin_query->fetch_assoc()) {
        $idmargin_penjualan = $row_margin['idmargin_penjualan'];
    }
    
    // Hitung subtotal dan total
    $subtotal = 0;
    foreach ($detail as $item) {
        // subtotal per item = harga * jumlah * (1 + margin)
        $subtotal_item = $item['harga'] * $item['jumlah'] * (1 + $item['margin']);
        $subtotal += $subtotal_item;
    }
    
    // Hitung PPN (10% dari subtotal)
    $ppn = $subtotal * 0.1;
    
    // Total = subtotal + PPN
    $total = $subtotal + $ppn;
    
    // Debug: log perhitungan
    file_put_contents(__DIR__ . '/debug.log', 
        "Subtotal: $subtotal, PPN: $ppn, Total: $total, Margin ID: $idmargin_penjualan\n", 
        FILE_APPEND);
    
    // Insert ke tabel penjualan
    if ($idmargin_penjualan) {
        $stmt_penjualan = $conn->prepare("
            INSERT INTO penjualan (
                iduser, 
                subtotal_nilai, 
                ppn, 
                total_nilai,
                idmargin_penjualan,
                created_at
            ) VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt_penjualan->bind_param(
            'idddi',
            $user_id,
            $subtotal,
            $ppn,
            $total,
            $idmargin_penjualan
        );
    } else {
        $stmt_penjualan = $conn->prepare("
            INSERT INTO penjualan (
                iduser, 
                subtotal_nilai, 
                ppn, 
                total_nilai,
                created_at
            ) VALUES (?, ?, ?, ?, NOW())
        ");
        
        $stmt_penjualan->bind_param(
            'iddd',
            $user_id,
            $subtotal,
            $ppn,
            $total
        );
    }
    
    if (!$stmt_penjualan->execute()) {
        throw new Exception('Gagal menyimpan data penjualan: ' . $stmt_penjualan->error);
    }
    
    $idpenjualan = $conn->insert_id;
    
    // Debug: log insert penjualan berhasil
    file_put_contents(__DIR__ . '/debug.log', "Insert penjualan berhasil, ID: $idpenjualan\n", FILE_APPEND);
    
    // Insert detail penjualan
    $stmt_detail = $conn->prepare("
        INSERT INTO detail_penjualan (
            idpenjualan,
            idbarang,
            harga_satuan,
            jumlah,
            subtotal
        ) VALUES (?, ?, ?, ?, ?)
    ");
    
    foreach ($detail as $item) {
        $idbarang = $item['idbarang'];
        $harga_satuan = $item['harga'];
        $jumlah = $item['jumlah'];
        $margin = $item['margin'];
        
        // Hitung subtotal per item (harga * jumlah * (1 + margin))
        $subtotal_item = $harga_satuan * $jumlah * (1 + $margin);
        
        $stmt_detail->bind_param(
            'iidid',
            $idpenjualan,
            $idbarang,
            $harga_satuan,
            $jumlah,
            $subtotal_item
        );
        
        if (!$stmt_detail->execute()) {
            throw new Exception('Gagal menyimpan detail penjualan: ' . $stmt_detail->error);
        }
        
        // Debug: log detail
        file_put_contents(__DIR__ . '/debug.log', 
            "Detail: Barang $idbarang, Qty $jumlah, Subtotal $subtotal_item\n", 
            FILE_APPEND);
    }
    
    // Log activity (jika fungsi ada)
    if ($has_log_activity) {
        log_activity($conn, $user_id, 'create', 'penjualan', $idpenjualan, 'Membuat penjualan baru');
    }
    
    // Commit transaksi
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Penjualan berhasil disimpan',
        'idpenjualan' => $idpenjualan
    ]);
    
} catch (Exception $e) {
    // Rollback jika terjadi error
    $conn->rollback();
    
    // Debug: log error
    file_put_contents(__DIR__ . '/debug.log', 
        date('Y-m-d H:i:s') . " - ERROR: " . $e->getMessage() . "\n", 
        FILE_APPEND);
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>