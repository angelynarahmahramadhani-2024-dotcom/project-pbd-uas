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

// Catat aktivitas
logAktivitas($conn, $user_id, 'Melihat daftar data pengadaan');

// === CANCEL PENGADAAN ===
if (isset($_GET['cancel'])) {
  $id = intval($_GET['cancel']);
  
  // Cek status pengadaan
  $check = $conn->query("SELECT status FROM pengadaan WHERE idpengadaan = $id");
  $data = $check->fetch_assoc();
  
  if (strtolower($data['status']) == 'c' || strtolower($data['status']) == 'cancelled') {
    echo "<script>alert('Pengadaan ini sudah dibatalkan sebelumnya!'); window.location='data_pengadaan.php';</script>";
    exit;
  }
  
  // Cek apakah sudah ada penerimaan
  $check_terima = $conn->query("SELECT COUNT(*) as jml FROM penerimaan WHERE idpengadaan = $id");
  $jml_terima = $check_terima->fetch_assoc()['jml'];
  
  if ($jml_terima > 0) {
    echo "<script>alert('Tidak dapat membatalkan!\\nPengadaan ini sudah memiliki $jml_terima penerimaan barang.\\nHapus data penerimaan terlebih dahulu.'); window.location='data_pengadaan.php';</script>";
    exit;
  }
  ?>
  <!DOCTYPE html>
  <html lang="id">
  <head>
    <meta charset="UTF-8">
    <title>Batalkan Pengadaan</title>
    <script src="https://cdn.tailwindcss.com"></script>
  </head>
  <body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl shadow-xl p-8 max-w-md w-full border border-red-200">
        <div class="text-center mb-6">
          <div class="inline-flex items-center justify-center w-16 h-16 bg-red-100 rounded-full mb-4">
            <span class="text-3xl">⚠</span>
          </div>
          <h2 class="text-2xl font-bold text-red-800">Batalkan Pengadaan</h2>
          <p class="text-gray-600 mt-2">Pengadaan ID: <strong>#<?= $id ?></strong></p>
        </div>
        
        <form method="POST" action="data_pengadaan.php">
          <input type="hidden" name="id_pengadaan" value="<?= $id ?>">
          
          <div class="bg-yellow-50 border-l-4 border-yellow-500 p-3 mb-4 rounded">
            <p class="text-sm text-yellow-800">
              <strong>⚠ Perhatian:</strong>
            </p>
            <ul class="text-xs text-yellow-700 mt-2 space-y-1 ml-4 list-disc">
              <li>Status akan berubah menjadi "Cancelled"</li>
              <li>Data pengadaan tetap tersimpan dalam histori</li>
              <li>Pengadaan yang sudah dibatalkan tidak dapat diproses lagi</li>
            </ul>
          </div>
          
          <div class="flex gap-3">
            <a href="data_pengadaan.php" 
               class="flex-1 px-4 py-3 bg-gray-400 hover:bg-gray-500 text-white rounded-lg font-medium text-center transition">
              Kembali
            </a>
            <button type="submit" name="confirm_cancel"
                    class="flex-1 px-4 py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium transition">
              Ya, Batalkan
            </button>
          </div>
        </form>
      </div>
    </div>
  </body>
  </html>
  <?php
  exit;
}

// === PROSES CONFIRM CANCEL ===
if (isset($_POST['confirm_cancel'])) {
  $id = intval($_POST['id_pengadaan']);
  
  // Update status menjadi 'C' (Cancelled)
  $sql = "UPDATE pengadaan SET status = 'C' WHERE idpengadaan = $id";
  
  if ($conn->query($sql)) {
    logAktivitas($conn, $user_id, "Membatalkan pengadaan ID $id");
    echo "<script>alert('✅ Pengadaan berhasil dibatalkan!\\nStatus diubah menjadi CANCELLED.\\nHistori transaksi tetap tersimpan.'); window.location='data_pengadaan.php';</script>";
  } else {
    echo "<script>alert('❌ Gagal membatalkan pengadaan: " . $conn->error . "'); window.location='data_pengadaan.php';</script>";
  }
  exit;
}

// === Hapus data pengadaan ===
if (isset($_GET['hapus'])) {
  $id = intval($_GET['hapus']);
  
  // Cek apakah pengadaan sudah dibatalkan
  $check_cancel = $conn->query("SELECT status FROM pengadaan WHERE idpengadaan = $id");
  $cancel_data = $check_cancel->fetch_assoc();
  
  if (strtolower($cancel_data['status']) == 'c' || strtolower($cancel_data['status']) == 'cancelled') {
    echo "<script>alert('⚠ Tidak dapat menghapus!\\nPengadaan ini sudah dibatalkan.\\nData yang dibatalkan harus tetap tersimpan untuk histori.'); window.location='data_pengadaan.php';</script>";
    exit;
  }
  
  // Cek apakah ada detail pengadaan
  $check_detail = $conn->query("SELECT COUNT(*) as jml FROM detail_pengadaan WHERE idpengadaan = $id");
  $count_detail = $check_detail->fetch_assoc()['jml'];
  
  // Cek apakah ada penerimaan
  $check_penerimaan = $conn->query("SELECT COUNT(*) as jml FROM penerimaan WHERE idpengadaan = $id");
  $count_penerimaan = $check_penerimaan->fetch_assoc()['jml'];
  
  if ($count_detail > 0 || $count_penerimaan > 0) {
    echo "<script>alert('Tidak dapat menghapus!\\nPengadaan ini memiliki:\\n- $count_detail detail item\\n- $count_penerimaan penerimaan\\n\\nHapus semua data terkait terlebih dahulu atau gunakan fitur CANCEL.'); window.location='data_pengadaan.php';</script>";
    exit;
  }
  
  $conn->query("DELETE FROM pengadaan WHERE idpengadaan = $id");
  logAktivitas($conn, $user_id, "Menghapus data pengadaan ID $id");
  echo "<script>alert('Data pengadaan berhasil dihapus!'); window.location='data_pengadaan.php';</script>";
  exit;
}

// Tambah pengadaan via SP
if (isset($_POST['tambah_pengadaan'])) {
  $vendor_id = intval($_POST['vendor_idvendor']);
  
  // Validasi vendor
  if ($vendor_id <= 0) {
    echo "<script>alert('Silakan pilih vendor!'); history.back();</script>";
    exit;
  }

  // panggil SP yang sekarang cuma butuh 2 argumen
  $stmt = $conn->prepare("CALL insert_pengadaan(?, ?)");
  $stmt->bind_param("ii", $user_id, $vendor_id);

  if ($stmt->execute()) {
    $res = $conn->query("SELECT MAX(idpengadaan) AS last_id FROM pengadaan WHERE user_iduser = $user_id");
    $row = $res->fetch_assoc();
    logAktivitas($conn, $user_id, "Menambah pengadaan baru ID " . $row['last_id']);
    header("Location: detail_pengadaan.php?idpengadaan=" . $row['last_id'] . "&mode=edit");
    exit;
  } else {
    echo "<script>alert('Gagal menambah pengadaan: " . $conn->error . "');</script>";
  }
}

// Ambil HANYA vendor AKTIF untuk popup
$vendors = $conn->query("
  SELECT idvendor, nama_vendor, badan_hukum, status 
  FROM vendor 
  WHERE status IN (1, '1', 'A', 'aktif')
  ORDER BY nama_vendor ASC
");

// Ambil data pengadaan dengan informasi progress penerimaan
$result = $conn->query("
  SELECT 
    p.idpengadaan, 
    p.timestamp, 
    v.nama_vendor, 
    u.username,
    p.subtotal_nilai, 
    p.ppn, 
    p.total_nilai, 
    p.status,
    (SELECT COALESCE(SUM(jumlah), 0) FROM detail_pengadaan WHERE idpengadaan = p.idpengadaan) AS total_qty_pengadaan,
    (SELECT COALESCE(SUM(dp.jumlah_terima), 0) 
     FROM detail_penerimaan dp 
     JOIN penerimaan pr ON dp.idpenerimaan = pr.idpenerimaan 
     WHERE pr.idpengadaan = p.idpengadaan) AS total_qty_diterima
  FROM pengadaan p
  JOIN vendor v ON p.vendor_idvendor = v.idvendor
  JOIN user u ON p.user_iduser = u.iduser
  ORDER BY p.idpengadaan DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Data Pengadaan - Inventori.ID</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    function openVendorModal() {
      document.getElementById('vendorModal').classList.remove('hidden');
    }
    function closeVendorModal() {
      document.getElementById('vendorModal').classList.add('hidden');
    }
    function pilihVendor(id, nama) {
      document.getElementById('vendor_idvendor').value = id;
      document.getElementById('nama_vendor_display').value = nama;
      closeVendorModal();
    }
    function validateForm() {
      const vendorId = document.getElementById('vendor_idvendor').value;
      if (!vendorId) {
        alert('Silakan pilih vendor terlebih dahulu!');
        return false;
      }
      return true;
    }
    
    function confirmCancel(id, vendor) {
      if (confirm('⚠ Batalkan pengadaan dari ' + vendor + '?\n\nStatus akan diubah menjadi CANCELLED.\nData tetap tersimpan dalam histori.')) {
        window.location.href = 'data_pengadaan.php?cancel=' + id;
      }
    }
    
    // Close modal dengan ESC
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closeVendorModal();
      }
    });
  </script>
</head>
<body class="bg-gray-50 font-inter">
  <div class="max-w-7xl mx-auto mt-10 bg-white p-6 rounded-2xl shadow-md border border-blue-100">

    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div class="flex items-center space-x-3">
        <a href="../dashboard.php" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium flex items-center space-x-1 transition">
          <span>⬅</span> <span>Kembali ke Dashboard</span>
        </a>
        <h2 class="text-2xl font-bold text-blue-800">📦 Data Pengadaan</h2>
      </div>
    </div>

    <!-- Info Box -->
    <div class="mb-4 bg-indigo-50 border-l-4 border-indigo-500 p-3 rounded text-sm">
      <p class="font-semibold text-indigo-800">ℹ Informasi Sistem:</p>
      <ul class="text-indigo-700 mt-1 space-y-1 ml-4 list-disc">
        <li><strong>⏸ Pending:</strong> Belum ada barang yang diterima (0%)</li>
        <li><strong>🔄 Proses:</strong> Barang sudah diterima sebagian (1-99%)</li>
        <li><strong>✓ Selesai:</strong> Semua barang sudah diterima lengkap (100%)</li>
        <li><strong>❌ Cancelled:</strong> Pengadaan dibatalkan, histori tetap tersimpan</li>
        <li class="text-indigo-600 font-semibold mt-2">Status akan diupdate otomatis oleh sistem berdasarkan progress penerimaan</li>
      </ul>
    </div>

    <!-- Form Tambah Pengadaan -->
    <div class="bg-blue-50 p-4 rounded-lg mb-8">
      <h3 class="font-semibold text-blue-800 mb-3">➕ Tambah Data Pengadaan</h3>
      <form method="POST" class="grid grid-cols-2 gap-4" onsubmit="return validateForm()">
        <!-- Pilih Vendor -->
        <div>
          <label class="block text-sm font-medium mb-1">Vendor <span class="text-red-600">*</span></label>
          <div class="flex gap-2">
            <input type="hidden" name="vendor_idvendor" id="vendor_idvendor" required>
            <input type="text" id="nama_vendor_display" readonly placeholder="Klik tombol untuk memilih" class="w-full border border-gray-300 rounded-md p-2 bg-gray-100 text-gray-700">
            <button type="button" onclick="openVendorModal()" class="px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Pilih</button>
          </div>
        </div>

        <!-- User -->
        <div>
          <label class="block text-sm font-medium mb-1">User</label>
          <input type="text" readonly value="User ID: <?= $user_id ?>" class="w-full border border-gray-300 rounded-md p-2 bg-gray-100 text-gray-700">
        </div>

        <!-- Tombol -->
        <div class="col-span-2 text-right mt-2">
          <button type="submit" name="tambah_pengadaan" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">💾 Simpan</button>
        </div>
      </form>
      <p class="text-xs text-gray-500 mt-2">ℹ Pilih vendor aktif terlebih dahulu sebelum menyimpan pengadaan.</p>
    </div>

    <!-- Modal Popup Vendor -->
    <div id="vendorModal" class="hidden fixed inset-0 bg-black/50 flex justify-center items-center z-50" onclick="if(event.target === this) closeVendorModal()">
      <div class="bg-white rounded-2xl w-[700px] p-6 shadow-xl">
        <h2 class="text-xl font-bold text-blue-700 mb-4">Pilih Vendor (Hanya Vendor Aktif)</h2>
        <table class="w-full border border-gray-200 rounded-lg">
          <thead class="bg-blue-100 text-blue-900">
            <tr>
              <th class="p-2 text-left">Nama Vendor</th>
              <th class="p-2 text-left">Badan Hukum</th>
              <th class="p-2 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($vendors->num_rows > 0): ?>
              <?php while ($v = $vendors->fetch_assoc()): ?>
                <tr class="border-t hover:bg-blue-50 transition">
                  <td class="p-2"><?= htmlspecialchars($v['nama_vendor']); ?></td>
                  <td class="p-2"><?= htmlspecialchars($v['badan_hukum']); ?></td>
                  <td class="p-2 text-center">
                    <button type="button" onclick="pilihVendor('<?= $v['idvendor']; ?>', '<?= htmlspecialchars($v['nama_vendor']); ?>')" class="px-3 py-1 bg-blue-600 text-white rounded-md hover:bg-blue-700">Pilih</button>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="3" class="p-4 text-center text-gray-500">
                  <div class="py-4">
                    <p class="text-lg font-semibold">⚠ Tidak ada vendor aktif</p>
                    <p class="text-sm mt-2">Silakan aktifkan vendor terlebih dahulu di menu Data Vendor</p>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
        <div class="flex justify-end mt-4">
          <button onclick="closeVendorModal()" class="px-3 py-2 bg-gray-400 rounded-lg hover:bg-gray-500 text-white">Tutup</button>
        </div>
      </div>
    </div>

    <!-- Tabel Data Pengadaan -->
    <div class="overflow-x-auto mt-6">
      <table class="w-full text-left border border-gray-200 rounded-lg text-sm">
        <thead class="bg-blue-100 text-blue-900">
          <tr>
            <th class="p-3">ID</th>
            <th class="p-3">Tanggal</th>
            <th class="p-3">Vendor</th>
            <th class="p-3">User</th>
            <th class="p-3">Subtotal</th>
            <th class="p-3">PPN</th>
            <th class="p-3">Total</th>
            <th class="p-3 text-center">Progress</th>
            <th class="p-3 text-center">Status</th>
            <th class="p-3 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): 
              // Hitung progress
              $progress = $row['total_qty_pengadaan'] > 0 
                ? round(($row['total_qty_diterima'] / $row['total_qty_pengadaan']) * 100, 1) 
                : 0;
              
              // Cek status
              $status_lower = strtolower(trim($row['status']));
              
              if ($status_lower == 'c' || $status_lower == 'cancelled') {
                $status_badge = '<span class="px-3 py-1 rounded-full text-xs font-semibold bg-red-200 text-red-800">❌ Cancelled</span>';
                $row_class = 'bg-red-50 hover:bg-red-100';
                $is_cancelled = true;
              } elseif ($status_lower == 's' || $status_lower == 'selesai') {
                $status_badge = '<span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-200 text-green-800">✓ Selesai</span>';
                $row_class = 'bg-green-50 hover:bg-green-100';
                $is_cancelled = false;
              } elseif ($status_lower == 'p' || $status_lower == 'proses') {
                $status_badge = '<span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-200 text-blue-800">🔄 Proses</span>';
                $row_class = 'bg-blue-50 hover:bg-blue-100';
                $is_cancelled = false;
              } else {
                $status_badge = '<span class="px-3 py-1 rounded-full text-xs font-semibold bg-yellow-200 text-yellow-800">⏸ Pending</span>';
                $row_class = 'bg-yellow-50 hover:bg-yellow-100';
                $is_cancelled = false;
              }
            ?>
              <tr class="border-t <?= $row_class ?> transition">
                <td class="p-3 font-medium text-blue-800">#<?= $row['idpengadaan']; ?></td>
                <td class="p-3">
                  <div class="font-medium"><?= date('d M Y', strtotime($row['timestamp'])); ?></div>
                  <div class="text-xs text-gray-500"><?= date('H:i', strtotime($row['timestamp'])); ?></div>
                </td>
                <td class="p-3 font-medium"><?= htmlspecialchars($row['nama_vendor']); ?></td>
                <td class="p-3"><?= htmlspecialchars($row['username']); ?></td>
                <td class="p-3">Rp<?= number_format($row['subtotal_nilai'], 0, ',', '.'); ?></td>
                <td class="p-3">Rp<?= number_format($row['ppn'], 0, ',', '.'); ?></td>
                <td class="p-3 font-semibold text-blue-700">Rp<?= number_format($row['total_nilai'], 0, ',', '.'); ?></td>
                <td class="p-3">
                  <?php if ($is_cancelled): ?>
                    <div class="text-center text-xs text-red-600 font-semibold">
                      Dibatalkan
                    </div>
                  <?php else: ?>
                    <div class="text-xs font-semibold text-center mb-1"><?= $progress ?>%</div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                      <div class="<?= $progress >= 100 ? 'bg-green-600' : ($progress > 0 ? 'bg-blue-600' : 'bg-gray-400') ?> h-2 rounded-full transition-all" style="width: <?= min($progress, 100) ?>%"></div>
                    </div>
                    <div class="text-xs text-gray-600 text-center mt-1">
                      <?= number_format($row['total_qty_diterima']) ?> / <?= number_format($row['total_qty_pengadaan']) ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="p-3 text-center">
                  <?= $status_badge ?>
                </td>
                <td class="p-3 text-center">
                  <div class="flex gap-2 justify-center flex-wrap">
                    <a href="detail_pengadaan.php?idpengadaan=<?= $row['idpengadaan'] ?>" 
                       class="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 text-sm font-medium">
                      📄 Detail
                    </a>
                    <?php if (!$is_cancelled): ?>
                      <button onclick="confirmCancel(<?= $row['idpengadaan'] ?>, '<?= htmlspecialchars($row['nama_vendor']) ?>')" 
                              class="px-3 py-1 bg-orange-500 text-white rounded hover:bg-orange-600 text-sm font-medium">
                        🚫 Cancel
                      </button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="10" class="text-center text-gray-500 py-6">Belum ada data pengadaan</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Legend -->
    <div class="mt-4 p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg border border-blue-200">
      <p class="font-semibold mb-3 text-blue-900">📋 Penjelasan Status Pengadaan:</p>
      <div class="grid grid-cols-4 gap-4">
        <div class="bg-white p-3 rounded-lg border border-yellow-200">
          <div class="flex items-center gap-2 mb-1">
            <span class="px-2 py-1 bg-yellow-200 text-yellow-800 rounded font-semibold text-xs">⏸ Pending</span>
          </div>
          <p class="text-xs text-gray-600 mt-2">Belum ada barang yang diterima (0%)</p>
        </div>
        <div class="bg-white p-3 rounded-lg border border-blue-200">
          <div class="flex items-center gap-2 mb-1">
            <span class="px-2 py-1 bg-blue-200 text-blue-800 rounded font-semibold text-xs">🔄 Proses</span>
          </div>
          <p class="text-xs text-gray-600 mt-2">Sebagian barang sudah diterima (1-99%)</p>
        </div>
        <div class="bg-white p-3 rounded-lg border border-green-200">
          <div class="flex items-center gap-2 mb-1">
            <span class="px-2 py-1 bg-green-200 text-green-800 rounded font-semibold text-xs">✓ Selesai</span>
          </div>
          <p class="text-xs text-gray-600 mt-2">Semua barang sudah diterima lengkap (100%)</p>
        </div>
        <div class="bg-white p-3 rounded-lg border border-red-200">
          <div class="flex items-center gap-2 mb-1">
            <span class="px-2 py-1 bg-red-200 text-red-800 rounded font-semibold text-xs">❌ Cancelled</span>
          </div>
          <p class="text-xs text-gray-600 mt-2">Pengadaan dibatalkan, histori tetap tersimpan</p>
        </div>
      </div>
    </div>

  </div>
</body>
</html>