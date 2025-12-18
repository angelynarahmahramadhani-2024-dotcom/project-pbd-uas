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

// Ambil ID Pengadaan
$idpengadaan = isset($_GET['idpengadaan']) ? intval($_GET['idpengadaan']) : 0;

// CEK MODE: edit atau view
// Jika dari tambah pengadaan baru: mode=edit (bisa tambah/hapus barang)
// Jika dari tabel klik detail: mode=view atau tidak ada parameter (hanya bisa lihat)
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'view';

if ($idpengadaan <= 0) {
  echo "<script>alert('ID Pengadaan tidak valid!'); window.location='data_pengadaan.php';</script>";
  exit;
}

// Catat aktivitas
logAktivitas($conn, $user_id, "Melihat detail pengadaan ID $idpengadaan");

// === HAPUS DETAIL BARANG (hanya jika mode edit) ===
if (isset($_GET['hapus_detail']) && $mode == 'edit') {
  $id_detail = intval($_GET['hapus_detail']);
  $conn->query("DELETE FROM detail_pengadaan WHERE iddetail_pengadaan = $id_detail");
  logAktivitas($conn, $user_id, "Menghapus detail pengadaan ID $id_detail");
  echo "<script>alert('Detail barang berhasil dihapus!'); window.location='detail_pengadaan.php?idpengadaan=$idpengadaan&mode=edit';</script>";
  exit;
}

// === TAMBAH DETAIL BARANG (hanya jika mode edit) ===
if (isset($_POST['tambah_detail']) && $mode == 'edit') {
  $barang_id = intval($_POST['idbarang']);
  $harga = floatval($_POST['harga_satuan']);
  $jumlah = intval($_POST['jumlah']);
  $subtotal = $harga * $jumlah;
  
  // Ambil idsatuan dari barang
  $satuan_query = $conn->query("SELECT idsatuan FROM barang WHERE idbarang = $barang_id");
  $satuan_data = $satuan_query->fetch_assoc();
  $satuan_id = $satuan_data['idsatuan'];
  
  $stmt = $conn->prepare("INSERT INTO detail_pengadaan (idpengadaan, idbarang, jumlah, harga_satuan, sub_total) VALUES (?, ?, ?, ?, ?)");
  $stmt->bind_param("iiidd", $idpengadaan, $barang_id, $jumlah, $harga, $subtotal);
  
  if ($stmt->execute()) {
    logAktivitas($conn, $user_id, "Menambah detail barang ke pengadaan ID $idpengadaan");
    echo "<script>alert('✅ Barang berhasil ditambahkan!'); window.location='detail_pengadaan.php?idpengadaan=$idpengadaan&mode=edit';</script>";
  } else {
    echo "<script>alert('❌ Gagal menambah barang: " . $conn->error . "');</script>";
  }
  exit;
}

// Ambil data pengadaan
$query = "SELECT 
  p.idpengadaan,
  p.timestamp,
  p.subtotal_nilai,
  p.ppn,
  p.total_nilai,
  p.status,
  v.nama_vendor,
  v.badan_hukum,
  u.username
FROM pengadaan p
JOIN vendor v ON p.vendor_idvendor = v.idvendor
JOIN user u ON p.user_iduser = u.iduser
WHERE p.idpengadaan = $idpengadaan";

$result = $conn->query($query);

if ($result->num_rows == 0) {
  echo "<script>alert('Data pengadaan tidak ditemukan!'); window.location='data_pengadaan.php';</script>";
  exit;
}

$pengadaan = $result->fetch_assoc();

// Cek apakah pengadaan sudah dibatalkan
$is_cancelled = (strtolower(trim($pengadaan['status'])) == 'c' || strtolower(trim($pengadaan['status'])) == 'cancelled');

// Ambil detail barang pengadaan
$detail_query = "SELECT 
  d.iddetail_pengadaan,
  b.nama AS nama_barang,
  s.nama_satuan,
  d.harga_satuan,
  d.jumlah,
  (d.harga_satuan * d.jumlah) AS subtotal
FROM detail_pengadaan d
JOIN barang b ON b.idbarang = d.idbarang
JOIN satuan s ON s.idsatuan = b.idsatuan
WHERE d.idpengadaan = $idpengadaan
ORDER BY d.iddetail_pengadaan ASC";

$detail_result = $conn->query($detail_query);

// Hitung progress penerimaan
$progress_query = "SELECT 
  COALESCE(SUM(dp.jumlah), 0) as total_order,
  COALESCE((
    SELECT SUM(dpr.jumlah_terima) 
    FROM detail_penerimaan dpr 
    JOIN penerimaan pr ON dpr.idpenerimaan = pr.idpenerimaan 
    WHERE pr.idpengadaan = $idpengadaan
  ), 0) as total_diterima
FROM detail_pengadaan dp
WHERE dp.idpengadaan = $idpengadaan";

$progress_result = $conn->query($progress_query);
$progress_data = $progress_result->fetch_assoc();
$progress = $progress_data['total_order'] > 0 
  ? round(($progress_data['total_diterima'] / $progress_data['total_order']) * 100, 1) 
  : 0;

// Tentukan status badge
$status_lower = strtolower(trim($pengadaan['status']));
if ($status_lower == 'c' || $status_lower == 'cancelled') {
  $status_badge = '<span class="px-3 py-1 rounded-full text-xs font-semibold bg-red-200 text-red-800">❌ Cancelled</span>';
} elseif ($status_lower == 's' || $status_lower == 'selesai') {
  $status_badge = '<span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-200 text-green-800">✓ Selesai</span>';
} elseif ($status_lower == 'p' || $status_lower == 'proses') {
  $status_badge = '<span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-200 text-blue-800">🔄 Proses</span>';
} else {
  $status_badge = '<span class="px-3 py-1 rounded-full text-xs font-semibold bg-yellow-200 text-yellow-800">⏸ Pending</span>';
}

// Ambil daftar barang untuk dropdown (hanya jika mode edit)
if ($mode == 'edit') {
  $barang_list = $conn->query("SELECT idbarang, nama, harga FROM barang ORDER BY nama ASC");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Detail Pengadaan #<?= $idpengadaan ?> - Inventori.ID</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
  <div class="max-w-7xl mx-auto mt-10 bg-white p-6 rounded-2xl shadow-md border border-blue-100">
    
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div>
        <h2 class="text-2xl font-bold text-blue-800">📦 Detail Pengadaan #<?= $idpengadaan ?></h2>
        <p class="text-sm text-gray-500 mt-1">Tanggal: <?= date('d M Y, H:i', strtotime($pengadaan['timestamp'])) ?> WIB</p>
        <div class="mt-2">
          <?php if ($mode == 'edit'): ?>
            <span class="inline-block px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-semibold">
              ✏ Mode Edit - Bisa Tambah/Hapus Barang
            </span>
          <?php else: ?>
            <span class="inline-block px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-xs font-semibold">
              👁 Mode Lihat - Hanya Baca
            </span>
          <?php endif; ?>
        </div>
      </div>
      <a href="data_pengadaan.php" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium flex items-center gap-2 transition">
        <span>⬅</span> Kembali
      </a>
    </div>

    <?php if ($is_cancelled): ?>
    <!-- Alert Cancelled -->
    <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded">
      <div class="flex items-center">
        <span class="text-3xl mr-3">⚠</span>
        <div>
          <p class="font-bold text-red-800 text-lg">Pengadaan Dibatalkan</p>
          <p class="text-red-700 text-sm mt-1">Pengadaan ini sudah dibatalkan dan tidak dapat diproses lebih lanjut.</p>
          <p class="text-red-600 text-xs mt-2">Data tetap tersimpan untuk keperluan histori transaksi.</p>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Info Box -->
    <div class="grid grid-cols-3 gap-4 mb-6">
      <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
        <p class="text-sm text-gray-600 mb-1">Vendor</p>
        <p class="font-bold text-blue-800"><?= htmlspecialchars($pengadaan['nama_vendor']) ?></p>
        <p class="text-xs text-gray-500 mt-1"><?= htmlspecialchars($pengadaan['badan_hukum']) ?></p>
      </div>
      <div class="bg-green-50 p-4 rounded-lg border border-green-200">
        <p class="text-sm text-gray-600 mb-1">User Input</p>
        <p class="font-bold text-green-800"><?= htmlspecialchars($pengadaan['username']) ?></p>
      </div>
      <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
        <p class="text-sm text-gray-600 mb-1">Status</p>
        <div class="mt-1"><?= $status_badge ?></div>
      </div>
    </div>

    <!-- Progress Penerimaan -->
    <?php if (!$is_cancelled): ?>
    <div class="mb-6 bg-gradient-to-r from-blue-50 to-indigo-50 p-4 rounded-lg border border-blue-200">
      <div class="flex justify-between items-center mb-2">
        <p class="font-semibold text-blue-800">📊 Progress Penerimaan</p>
        <span class="text-sm font-bold text-blue-700"><?= $progress ?>%</span>
      </div>
      <div class="w-full bg-gray-200 rounded-full h-3">
        <div class="<?= $progress >= 100 ? 'bg-green-600' : ($progress > 0 ? 'bg-blue-600' : 'bg-gray-400') ?> h-3 rounded-full transition-all" style="width: <?= min($progress, 100) ?>%"></div>
      </div>
      <p class="text-xs text-gray-600 mt-2">
        Diterima: <strong><?= number_format($progress_data['total_diterima']) ?></strong> dari 
        <strong><?= number_format($progress_data['total_order']) ?></strong> item
      </p>
    </div>
    <?php endif; ?>

    <!-- Form Tambah Barang - HANYA MUNCUL JIKA MODE EDIT -->
    <?php if ($mode == 'edit' && !$is_cancelled): ?>
    <div class="bg-green-50 p-5 rounded-lg mb-6 border border-green-200">
      <h3 class="font-semibold text-green-800 mb-4">➕ Tambah Barang ke Pengadaan</h3>
      <form method="POST" id="formTambah" class="grid grid-cols-4 gap-3 items-end">
        <div class="col-span-2">
          <label class="block text-sm font-medium mb-1">Barang *</label>
          <select name="idbarang" id="barang" required class="w-full border border-gray-300 rounded-md p-2 bg-white">
            <option value="">-- Pilih Barang --</option>
            <?php while ($b = $barang_list->fetch_assoc()): ?>
              <option value="<?= $b['idbarang'] ?>" data-harga="<?= $b['harga'] ?>">
                <?= htmlspecialchars($b['nama']) ?> - Rp <?= number_format($b['harga'], 0, ',', '.') ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Harga Satuan *</label>
          <input type="number" name="harga_satuan" id="harga_satuan" required min="0" class="w-full border border-gray-300 rounded-md p-2">
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Jumlah *</label>
          <input type="number" name="jumlah" id="jumlah" required min="1" class="w-full border border-gray-300 rounded-md p-2">
        </div>
        <div class="col-span-4 text-right mt-2">
          <button type="submit" name="tambah_detail" class="px-5 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-medium transition">
            + Tambah
          </button>
        </div>
      </form>
    </div>
    <?php endif; ?>

    <!-- Tabel Detail Barang -->
    <div class="mb-6">
      <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2">
        <span>📦</span> Detail Barang Pengadaan
      </h3>
      
      <?php if ($detail_result->num_rows > 0): ?>
        <div class="overflow-x-auto">
          <table class="w-full border border-gray-200 rounded-lg text-sm">
            <thead class="bg-blue-100 text-blue-900">
              <tr>
                <th class="p-3 text-left">No</th>
                <th class="p-3 text-left">Nama Barang</th>
                <th class="p-3 text-center">Satuan</th>
                <th class="p-3 text-right">Harga Satuan</th>
                <th class="p-3 text-center">Jumlah</th>
                <th class="p-3 text-right">Subtotal</th>
                <?php if ($mode == 'edit' && !$is_cancelled): ?>
                  <th class="p-3 text-center">Aksi</th>
                <?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php 
              $no = 1;
              $total_qty = 0;
              $grand_total = 0;
              while ($detail = $detail_result->fetch_assoc()): 
                $total_qty += $detail['jumlah'];
                $grand_total += $detail['subtotal'];
              ?>
                <tr class="border-t hover:bg-blue-50 transition">
                  <td class="p-3 font-medium"><?= $no++ ?></td>
                  <td class="p-3 font-medium"><?= htmlspecialchars($detail['nama_barang']) ?></td>
                  <td class="p-3 text-center"><?= htmlspecialchars($detail['nama_satuan']) ?></td>
                  <td class="p-3 text-right">Rp <?= number_format($detail['harga_satuan'], 0, ',', '.') ?></td>
                  <td class="p-3 text-center font-semibold"><?= number_format($detail['jumlah']) ?></td>
                  <td class="p-3 text-right font-semibold text-blue-700">Rp <?= number_format($detail['subtotal'], 0, ',', '.') ?></td>
                  <?php if ($mode == 'edit' && !$is_cancelled): ?>
                    <td class="p-3 text-center">
                      <a href="?idpengadaan=<?= $idpengadaan ?>&mode=edit&hapus_detail=<?= $detail['iddetail_pengadaan'] ?>" 
                         onclick="return confirm('Hapus barang ini?')"
                         class="px-3 py-1 bg-red-500 text-white rounded hover:bg-red-600 text-xs font-medium">
                        🗑 Hapus
                      </a>
                    </td>
                  <?php endif; ?>
                </tr>
              <?php endwhile; ?>
              
              <!-- Total Row -->
              <tr class="bg-gray-50 font-bold border-t-2 border-gray-300">
                <td colspan="4" class="p-3 text-right">Total:</td>
                <td class="p-3 text-center text-blue-700"><?= number_format($total_qty) ?> Item</td>
                <td class="p-3 text-right text-blue-700">Rp <?= number_format($grand_total, 0, ',', '.') ?></td>
                <?php if ($mode == 'edit' && !$is_cancelled): ?>
                  <td></td>
                <?php endif; ?>
              </tr>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-8 text-center">
          <span class="text-5xl">📭</span>
          <p class="text-gray-600 mt-3 text-lg">Belum ada detail barang untuk pengadaan ini</p>
          <?php if ($mode == 'edit' && !$is_cancelled): ?>
            <p class="text-sm text-gray-500 mt-2">Gunakan form di atas untuk menambah barang</p>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Ringkasan Pembayaran -->
    <div class="bg-gradient-to-r from-indigo-50 to-blue-50 p-6 rounded-lg border border-indigo-200">
      <h3 class="font-bold text-indigo-800 mb-4 flex items-center gap-2">
        <span>💰</span> Ringkasan Pembayaran
      </h3>
      <div class="space-y-3">
        <div class="flex justify-between items-center">
          <span class="text-gray-700">Subtotal:</span>
          <span class="font-semibold text-lg">Rp <?= number_format($pengadaan['subtotal_nilai'], 0, ',', '.') ?></span>
        </div>
        <div class="flex justify-between items-center">
          <span class="text-gray-700">PPN (10%):</span>
          <span class="font-semibold text-lg">Rp <?= number_format($pengadaan['ppn'], 0, ',', '.') ?></span>
        </div>
        <div class="border-t-2 border-indigo-300 pt-3 flex justify-between items-center">
          <span class="font-bold text-indigo-900 text-lg">Total:</span>
          <span class="font-bold text-2xl text-indigo-900">Rp <?= number_format($pengadaan['total_nilai'], 0, ',', '.') ?></span>
        </div>
      </div>
    </div>

    <!-- Info Note -->
    <div class="mt-6 bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
      <p class="text-sm text-blue-800">
        <strong>ℹ Informasi:</strong> 
        <?php if ($mode == 'edit'): ?>
          Mode edit aktif - Anda dapat menambah/hapus barang. Total nilai akan terupdate otomatis oleh database trigger.
        <?php else: ?>
          Mode lihat - Halaman ini hanya untuk melihat detail pengadaan. Tidak dapat menambah/mengubah data.
        <?php endif; ?>
      </p>
    </div>

  </div>

  <?php if ($mode == 'edit'): ?>
  <script>
    // Auto-fill harga satuan ketika memilih barang
    document.getElementById('barang').addEventListener('change', function() {
      const harga = this.options[this.selectedIndex].getAttribute('data-harga');
      document.getElementById('harga_satuan').value = harga || '';
    });

    // Validasi form sebelum submit
    document.getElementById('formTambah').addEventListener('submit', function(e) {
      const barang = document.getElementById('barang').value;
      const harga = document.getElementById('harga_satuan').value;
      const jumlah = document.getElementById('jumlah').value;

      if (!barang || !harga || !jumlah) {
        e.preventDefault();
        alert('⚠ Mohon lengkapi semua field!');
        return false;
      }

      if (parseFloat(harga) <= 0 || parseInt(jumlah) <= 0) {
        e.preventDefault();
        alert('⚠ Harga dan jumlah harus lebih dari 0!');
        return false;
      }
    });
  </script>
  <?php endif; ?>

</body>
</html>