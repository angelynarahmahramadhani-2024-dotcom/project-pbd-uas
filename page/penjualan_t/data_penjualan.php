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

// --- Catat aktivitas saat halaman dibuka ---
logAktivitas($conn, $user_id, 'Melihat daftar data penjualan');

// --- Ambil data dari view_penjualan ---
$result = $conn->query("SELECT * FROM view_penjualan ORDER BY idpenjualan DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Data Penjualan - Inventori.ID</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter">
  <div class="max-w-6xl mx-auto mt-10 bg-white p-6 rounded-2xl shadow-md border border-blue-100">

    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div class="flex items-center space-x-3">
        <a href="../dashboard.php" 
           class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium flex items-center space-x-1 transition">
          <span>⬅</span> <span>Kembali ke Dashboard</span>
        </a>
        <h2 class="text-2xl font-bold text-blue-800">💰 Data Penjualan</h2>
      </div>
      <a href="tambah_penjualan.php" 
         class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium flex items-center space-x-1 transition">
        <span>➕</span> <span>Tambah Penjualan</span>
      </a>
    </div>

    <!-- Tabel Penjualan -->
    <div class="overflow-x-auto">
      <table class="w-full text-left border border-gray-200 rounded-lg">
        <thead class="bg-blue-100 text-blue-900">
          <tr>
            <th class="p-3">ID</th>
            <th class="p-3">Tanggal</th>
            <th class="p-3">User</th>
            <th class="p-3">Margin</th>
            <th class="p-3">Subtotal</th>
            <th class="p-3">PPN</th>
            <th class="p-3">Total Nilai</th>
            <th class="p-3">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($result && $result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
              <?php
                // Auto-detect format margin
                $margin_value = floatval($row['margin_persen'] ?? 0);
                // Jika nilai > 1, berarti sudah dalam format persen (10.5)
                // Jika nilai <= 1, berarti dalam format desimal (0.105), perlu dikali 100
                $margin_display = ($margin_value > 1) ? $margin_value : ($margin_value * 100);
              ?>
              <tr class="border-t hover:bg-blue-50 transition">
                <td class="p-3 font-medium text-blue-800">#<?= $row['idpenjualan']; ?></td>
                <td class="p-3"><?= date('d M Y H:i', strtotime($row['tanggal_penjualan'])); ?></td>
                <td class="p-3 text-gray-700"><?= htmlspecialchars($row['dibuat_oleh'] ?? 'admin'); ?></td>
                <td class="p-3 text-blue-700 font-semibold"><?= number_format($margin_display, 1); ?>%</td>
                <td class="p-3 text-gray-800 font-medium">Rp<?= number_format($row['subtotal_nilai'] ?? 0, 0, ',', '.'); ?></td>
                <td class="p-3 text-gray-800">Rp<?= number_format($row['ppn'] ?? 0, 0, ',', '.'); ?></td>
                <td class="p-3 font-bold text-blue-700">Rp<?= number_format($row['total_nilai'] ?? 0, 0, ',', '.'); ?></td>
                <td class="p-3">
                  <a href="detail_penjualan.php?id=<?= $row['idpenjualan']; ?>" 
                     class="text-blue-600 hover:text-blue-800 text-sm font-medium transition hover:underline">
                    👁 Detail
                  </a>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="8" class="text-center text-gray-500 py-6">Belum ada data penjualan</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</body>
</html>