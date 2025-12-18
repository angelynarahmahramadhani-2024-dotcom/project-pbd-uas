<?php
session_start();
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$db = new DBConnection();
$conn = $db->get();
$user_id = $_SESSION['user_id'];

// Ambil ID penjualan dari URL
$idpenjualan = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($idpenjualan <= 0) {
    header('Location: data_penjualan.php');
    exit;
}

// Ambil data header penjualan
$query_header = $conn->prepare("
    SELECT 
        p.idpenjualan,
        p.created_at,
        p.subtotal_nilai,
        p.ppn,
        p.total_nilai,
        p.iduser,
        mp.persen as margin_persen
    FROM penjualan p
    LEFT JOIN margin_penjualan mp ON p.idmargin_penjualan = mp.idmargin_penjualan
    WHERE p.idpenjualan = ?
");
$query_header->bind_param('i', $idpenjualan);
$query_header->execute();
$result_header = $query_header->get_result();

if ($result_header->num_rows === 0) {
    header('Location: data_penjualan.php');
    exit;
}

$header = $result_header->fetch_assoc();

// Ambil detail penjualan
$query_detail = $conn->prepare("
    SELECT 
        dp.iddetail_penjualan,
        dp.harga_satuan,
        dp.jumlah,
        dp.subtotal,
        b.nama as nama_barang,
        s.nama_satuan
    FROM detail_penjualan dp
    LEFT JOIN barang b ON dp.idbarang = b.idbarang
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE dp.idpenjualan = ?
    ORDER BY dp.iddetail_penjualan ASC
");
$query_detail->bind_param('i', $idpenjualan);
$query_detail->execute();
$result_detail = $query_detail->get_result();

// Auto-detect format margin
$margin_value = floatval($header['margin_persen'] ?? 0);
$margin_display = ($margin_value > 1) ? $margin_value : ($margin_value * 100);

logAktivitas($conn, $user_id, "Melihat detail penjualan #$idpenjualan");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Detail Penjualan #<?= $idpenjualan; ?> - Inventori.ID</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen font-sans">
  
  <div class="container mx-auto px-4 py-8 max-w-6xl">
    
    <!-- Header -->
    <div class="bg-white rounded-2xl shadow-xl p-6 mb-6 border-l-8 border-blue-600">
      <div class="flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <span class="text-4xl">📋</span>
            <span>Detail Penjualan #<?= $idpenjualan; ?></span>
          </h1>
          <p class="text-gray-600 mt-2">
            Tanggal: <?= date('d F Y, H:i', strtotime($header['created_at'])); ?> WIB
          </p>
        </div>
        <a href="data_penjualan.php" 
           class="px-6 py-3 bg-gray-600 hover:bg-gray-700 text-white rounded-xl font-semibold transition-all transform hover:scale-105 shadow-lg">
          ⬅ Kembali
        </a>
      </div>
    </div>

    <!-- Info Box -->
    <div class="grid md:grid-cols-3 gap-4 mb-6">
      <div class="bg-white rounded-xl shadow-lg p-5 border-l-4 border-blue-500">
        <div class="text-sm text-gray-600 mb-1">Margin Penjualan</div>
        <div class="text-2xl font-bold text-blue-700"><?= number_format($margin_display, 1); ?>%</div>
      </div>
      <div class="bg-white rounded-xl shadow-lg p-5 border-l-4 border-green-500">
        <div class="text-sm text-gray-600 mb-1">Subtotal</div>
        <div class="text-2xl font-bold text-green-700">Rp <?= number_format($header['subtotal_nilai'], 0, ',', '.'); ?></div>
      </div>
      <div class="bg-white rounded-xl shadow-lg p-5 border-l-4 border-purple-500">
        <div class="text-sm text-gray-600 mb-1">PPN (10%)</div>
        <div class="text-2xl font-bold text-purple-700">Rp <?= number_format($header['ppn'], 0, ',', '.'); ?></div>
      </div>
    </div>

    <!-- Detail Barang -->
    <div class="bg-white rounded-2xl shadow-xl p-6 mb-6">
      <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center gap-2">
        <span class="text-3xl">📦</span>
        <span>Detail Barang</span>
      </h2>
      
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead>
            <tr class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white">
              <th class="px-4 py-3 text-left rounded-tl-xl">No</th>
              <th class="px-4 py-3 text-left">Nama Barang</th>
              <th class="px-4 py-3 text-center">Jumlah</th>
              <th class="px-4 py-3 text-right">Harga Satuan</th>
              <th class="px-4 py-3 text-right rounded-tr-xl">Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <?php 
            $no = 1;
            $total_qty = 0;
            while($detail = $result_detail->fetch_assoc()): 
              $total_qty += $detail['jumlah'];
              $bgClass = $no % 2 === 0 ? 'bg-gray-50' : 'bg-white';
            ?>
              <tr class="<?= $bgClass; ?> hover:bg-blue-50 transition-colors">
                <td class="px-4 py-3 text-center font-bold text-gray-600"><?= $no++; ?></td>
                <td class="px-4 py-3 font-semibold text-gray-800">
                  <?= htmlspecialchars($detail['nama_barang'] ?? 'Unknown'); ?>
                </td>
                <td class="px-4 py-3 text-center">
                  <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full font-bold">
                    <?= $detail['jumlah']; ?> <?= htmlspecialchars($detail['nama_satuan'] ?? 'unit'); ?>
                  </span>
                </td>
                <td class="px-4 py-3 text-right font-semibold text-gray-700">
                  Rp <?= number_format($detail['harga_satuan'], 0, ',', '.'); ?>
                </td>
                <td class="px-4 py-3 text-right font-bold text-blue-700 text-lg">
                  Rp <?= number_format($detail['subtotal'], 0, ',', '.'); ?>
                </td>
              </tr>
            <?php endwhile; ?>
            
            <tr class="bg-gray-100 font-bold">
              <td colspan="2" class="px-4 py-3 text-right">Total:</td>
              <td class="px-4 py-3 text-center">
                <span class="bg-blue-600 text-white px-3 py-1 rounded-full">
                  <?= $total_qty; ?> Item
                </span>
              </td>
              <td colspan="2" class="px-4 py-3"></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Summary Pembayaran -->
    <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl shadow-2xl p-8 text-white">
      <h2 class="text-2xl font-bold mb-6 flex items-center gap-2">
        <span class="text-3xl">💰</span>
        <span>Ringkasan Pembayaran</span>
      </h2>
      
      <div class="space-y-4">
        <div class="flex justify-between items-center text-lg">
          <span class="font-medium">Subtotal (setelah margin <?= number_format($margin_display, 1); ?>%):</span>
          <span class="font-bold text-2xl">Rp <?= number_format($header['subtotal_nilai'], 0, ',', '.'); ?></span>
        </div>
        <div class="flex justify-between items-center text-lg">
          <span class="font-medium">PPN (10%):</span>
          <span class="font-bold text-2xl">Rp <?= number_format($header['ppn'], 0, ',', '.'); ?></span>
        </div>
        <div class="border-t-2 border-white/30 pt-4">
          <div class="flex justify-between items-center">
            <span class="font-bold text-xl">TOTAL PEMBAYARAN:</span>
            <span class="font-bold text-4xl">Rp <?= number_format($header['total_nilai'], 0, ',', '.'); ?></span>
          </div>
        </div>
      </div>
    </div>

  </div>

</body>
</html>