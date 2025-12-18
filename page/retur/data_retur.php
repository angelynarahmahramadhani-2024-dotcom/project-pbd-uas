<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// --- SET USER LOGIN (sementara hardcode id 1) ---
$user_id = 1;

// --- Catat aktivitas saat halaman dibuka ---
logAktivitas($conn, $user_id, 'Melihat daftar data retur barang');

// --- Ambil data dari view_retur_barang ---
$result = $conn->query("SELECT * FROM view_retur_barang ORDER BY idretur DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Data Retur Barang - Inventori.ID</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter">
  <div class="max-w-6xl mx-auto mt-10 bg-white p-6 rounded-2xl shadow-md border border-blue-100">

    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div class="flex items-center space-x-3">
        <a href="../dashboard.php" 
           class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium flex items-center space-x-1 transition">
          <span>⬅️</span> <span>Kembali ke Dashboard</span>
        </a>
        <h2 class="text-2xl font-bold text-blue-800">♻️ Data Retur Barang</h2>
      </div>
    </div>

    <!-- Tabel Retur -->
    <div class="overflow-x-auto">
      <table class="w-full text-left border border-gray-200 rounded-lg shadow-sm">
        <thead class="bg-blue-100 text-blue-900">
          <tr>
            <th class="p-3">ID</th>
            <th class="p-3">Tanggal Retur</th>
            <th class="p-3">ID Penerimaan</th>
            <th class="p-3">ID Pengadaan</th>
            <th class="p-3">Nilai Pengadaan</th>
            <th class="p-3">Status Penerimaan</th>
            <th class="p-3">Dibuat Oleh</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($result && $result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
              <tr class="border-t hover:bg-blue-50 transition">
                <td class="p-3 font-semibold text-blue-800">#<?= $row['idretur']; ?></td>
                <td class="p-3"><?= date('d M Y H:i', strtotime($row['tanggal_retur'])); ?></td>
                <td class="p-3 text-gray-700">#<?= $row['idpenerimaan']; ?></td>
                <td class="p-3 text-gray-700">#<?= $row['idpengadaan']; ?></td>
                <td class="p-3 text-blue-700 font-medium">Rp<?= number_format($row['nilai_pengadaan'], 0, ',', '.'); ?></td>
                <td class="p-3">
                  <?php if ($row['status_penerimaan'] == '1'): ?>
                    <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm font-semibold">Diterima</span>
                  <?php else: ?>
                    <span class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-sm font-semibold">Tidak Diterima</span>
                  <?php endif; ?>
                </td>
                <td class="p-3 text-gray-800"><?= htmlspecialchars($row['dibuat_oleh']); ?></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" class="text-center text-gray-500 py-6">Belum ada data retur</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</body>
</html>
