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

// LOG aktivitas
logAktivitas($conn, $user_id, "Melihat daftar data penerimaan");

// ==================== HAPUS =====================
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    
    // Cek apakah penerimaan memiliki detail
    $check = $conn->query("SELECT COUNT(*) as jml FROM detail_penerimaan WHERE idpenerimaan = $id");
    $count = $check->fetch_assoc()['jml'];
    
    if ($count > 0) {
        echo "<script>alert('Tidak dapat menghapus! Penerimaan masih memiliki $count item detail.\\nHapus semua detail terlebih dahulu.'); window.location='data_penerimaan.php';</script>";
        exit;
    }
    
    $conn->query("DELETE FROM penerimaan WHERE idpenerimaan = $id");
    logAktivitas($conn, $user_id, "Menghapus data penerimaan ID $id");

    echo "<script>alert('Data penerimaan berhasil dihapus!'); window.location='data_penerimaan.php';</script>";
    exit;
}

// ==================== TAMBAH =====================
if (isset($_POST['tambah_penerimaan'])) {
    $pengadaan_id = intval($_POST['pengadaan_idpengadaan']);
    
    // Validasi pengadaan ada
    $check = $conn->query("SELECT idpengadaan FROM pengadaan WHERE idpengadaan = $pengadaan_id");
    if ($check->num_rows === 0) {
        echo "<script>alert('Pengadaan tidak ditemukan!'); history.back();</script>";
        exit;
    }

    // Insert dengan status 'A' untuk Pending (akan diupdate otomatis oleh trigger saat ada item)
    $stmt = $conn->prepare("INSERT INTO penerimaan (iduser, idpengadaan, status) VALUES (?, ?, 'A')");
    $stmt->bind_param("ii", $user_id, $pengadaan_id);

    if ($stmt->execute()) {
        $last_id = $conn->insert_id;
        logAktivitas($conn, $user_id, "Menambah penerimaan baru ID $last_id untuk pengadaan ID $pengadaan_id");
        header("Location: detail_penerimaan.php?idpenerimaan=" . $last_id);
        exit;
    } else {
        echo "<script>alert('Gagal menambah penerimaan: " . $conn->error . "');</script>";
    }
}

// ==================== POPUP PENGADAAN =====================
$pengadaan = $conn->query("
    SELECT 
        pg.idpengadaan,
        pg.timestamp AS pengadaan_timestamp,
        pg.total_nilai,
        pg.status,
        v.nama_vendor,
        (SELECT COALESCE(SUM(jumlah), 0) FROM detail_pengadaan WHERE idpengadaan = pg.idpengadaan) AS total_qty_pengadaan,
        (SELECT COALESCE(SUM(dp.jumlah_terima), 0) 
         FROM detail_penerimaan dp 
         JOIN penerimaan p ON dp.idpenerimaan = p.idpenerimaan 
         WHERE p.idpengadaan = pg.idpengadaan) AS total_qty_diterima
    FROM pengadaan pg
    JOIN vendor v ON pg.vendor_idvendor = v.idvendor
    WHERE pg.status != 'C'
    ORDER BY pg.idpengadaan DESC
");

// ==================== FILTER STATUS =====================
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// ==================== DATA TABEL =====================
$where_clause = "";
if ($filter_status !== 'all') {
    $where_clause = " WHERE p.status = '" . $conn->real_escape_string($filter_status) . "'";
}

$result = $conn->query("
    SELECT 
        p.idpenerimaan,
        p.created_at,
        p.status,
        pg.idpengadaan,
        v.nama_vendor,
        u.username
    FROM penerimaan p
    JOIN pengadaan pg ON p.idpengadaan = pg.idpengadaan
    JOIN vendor v ON pg.vendor_idvendor = v.idvendor
    JOIN user u ON p.iduser = u.iduser
    $where_clause
    ORDER BY p.idpenerimaan DESC
");

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Data Penerimaan - Inventori.ID</title>
<script src="https://cdn.tailwindcss.com"></script>

<style>
.modal-small {
    width: 600px;
    max-height: 550px;
    overflow-y: auto;
}
</style>

<script>
function openPengadaanModal() {
  document.getElementById('pengadaanModal').classList.remove('hidden');
}
function closePengadaanModal() {
  document.getElementById('pengadaanModal').classList.add('hidden');
}
function pilihPengadaan(id) {
  document.getElementById('pengadaan_idpengadaan').value = id;
  document.getElementById('pengadaan_display').value = "ID #" + id;
  closePengadaanModal();
}

// Close modal dengan ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePengadaanModal();
    }
});
</script>

</head>
<body class="bg-gray-50 font-inter">

<div class="max-w-6xl mx-auto mt-10 bg-white p-6 rounded-2xl shadow-md">

  <div class="flex justify-between items-center mb-6">
    <a href="../dashboard.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">⬅ Dashboard</a>
    <h2 class="text-2xl font-bold text-blue-800">📥 Data Penerimaan</h2>
  </div>

  <!-- Filter Status -->
  <div class="mb-4 bg-white p-4 rounded-lg shadow-sm border border-gray-200">
    <form method="GET" class="flex items-center gap-3">
      <label class="font-semibold text-gray-700">🔍 Filter Status:</label>
      <select name="status" onchange="this.form.submit()" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>Semua Status</option>
        <option value="A" <?= $filter_status === 'A' ? 'selected' : '' ?>>⏳ Pending</option>
        <option value="P" <?= $filter_status === 'P' ? 'selected' : '' ?>>🔄 Proses</option>
        <option value="S" <?= $filter_status === 'S' ? 'selected' : '' ?>>✓ Selesai</option>
      </select>
      <?php if ($filter_status !== 'all'): ?>
        <a href="data_penerimaan.php" class="px-3 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 text-sm">✕ Reset</a>
      <?php endif; ?>
      <span class="text-sm text-gray-600 ml-auto">
        Menampilkan: <strong><?= $result->num_rows ?></strong> data
      </span>
    </form>
  </div>

  <!-- Info Box -->
  <div class="mb-4 bg-indigo-50 border-l-4 border-indigo-500 p-3 rounded text-sm">
    <p class="font-semibold text-indigo-800">ℹ Informasi Status Penerimaan:</p>
    <ul class="text-indigo-700 mt-1 space-y-1 ml-4 list-disc">
      <li><strong>⏳ Pending:</strong> Belum ada item barang yang diterima</li>
      <li><strong>🔄 Proses:</strong> Barang sudah diterima tapi masih sebagian (belum lengkap)</li>
      <li><strong>✓ Selesai:</strong> Semua barang dari pengadaan sudah diterima lengkap</li>
      <li class="text-indigo-600 font-semibold mt-2">Status diupdate otomatis oleh sistem berdasarkan qty barang yang diterima</li>
    </ul>
  </div>

  <!-- FORM TAMBAH -->
  <div class="bg-blue-50 p-4 rounded-lg mb-8">
    <h3 class="font-semibold text-blue-800 mb-3">➕ Tambah Data Penerimaan</h3>

    <form method="POST" class="grid grid-cols-2 gap-4" onsubmit="return validateForm()">
      <div>
        <label class="font-medium text-sm">Pilih Pengadaan <span class="text-red-600">*</span></label>
        <div class="flex gap-2">
          <input type="hidden" name="pengadaan_idpengadaan" id="pengadaan_idpengadaan" required>
          <input type="text" id="pengadaan_display" readonly placeholder="Klik tombol untuk memilih" class="w-full p-2 border rounded bg-gray-100">
          <button type="button" onclick="openPengadaanModal()" class="bg-blue-600 text-white px-3 py-2 rounded-lg hover:bg-blue-700">Pilih</button>
        </div>
      </div>

      <div>
        <label class="font-medium text-sm">User</label>
        <input type="text" readonly value="User ID: <?= $user_id ?>" class="w-full p-2 border rounded bg-gray-100">
      </div>

      <div class="col-span-2 text-right mt-2">
        <button type="submit" name="tambah_penerimaan" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">💾 Simpan</button>
      </div>

    </form>
  </div>

  <!-- MODAL PENGADAAN -->
  <div id="pengadaanModal" class="hidden fixed inset-0 bg-black/40 flex justify-center items-center z-50" onclick="if(event.target === this) closePengadaanModal()">
    <div class="bg-white rounded-2xl p-5 modal-small shadow-lg">
      <h2 class="text-lg font-bold mb-3">Pilih Pengadaan</h2>

      <table class="w-full border text-sm">
        <thead class="bg-blue-100 sticky top-0">
          <tr>
            <th class="p-2 text-left">Detail Pengadaan</th>
            <th class="p-2 text-center">Progress</th>
            <th class="p-2 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($pengadaan->num_rows > 0): ?>
            <?php while ($p = $pengadaan->fetch_assoc()): 
              $progress = $p['total_qty_pengadaan'] > 0 
                ? round(($p['total_qty_diterima'] / $p['total_qty_pengadaan']) * 100, 1) 
                : 0;
              
              $status_badge = '';
              $status_class = '';
              $status_lower = strtolower(trim($p['status']));
              
              if ($status_lower == 's' || $status_lower == 'selesai') {
                $status_badge = '<span class="px-2 py-1 bg-green-200 text-green-800 rounded text-xs font-semibold">✓ Selesai</span>';
                $status_class = 'bg-green-50';
              } elseif ($status_lower == 'p' || $status_lower == 'proses') {
                $status_badge = '<span class="px-2 py-1 bg-blue-200 text-blue-800 rounded text-xs font-semibold">🔄 Proses</span>';
                $status_class = 'bg-blue-50';
              } else {
                $status_badge = '<span class="px-2 py-1 bg-yellow-200 text-yellow-800 rounded text-xs font-semibold">⏳ Pending</span>';
                $status_class = 'bg-yellow-50';
              }
            ?>
          <tr class="border-t hover:bg-blue-50 <?= $status_class ?>">
            <td class="p-2">
              <div class="font-semibold text-blue-700">
                #<?= $p['idpengadaan'] ?> - <?= htmlspecialchars($p['nama_vendor']) ?>
              </div>
              <div class="text-gray-600 text-xs mt-1">
                Rp<?= number_format($p['total_nilai'],0,',','.') ?> • <?= $status_badge ?><br>
                <small class="text-gray-500"><?= date('d M Y H:i', strtotime($p['pengadaan_timestamp'])) ?></small>
              </div>
            </td>
            <td class="p-2 text-center">
              <div class="text-xs font-semibold mb-1"><?= $progress ?>%</div>
              <div class="w-full bg-gray-200 rounded-full h-2">
                <div class="<?= $progress >= 100 ? 'bg-green-600' : 'bg-blue-600' ?> h-2 rounded-full" style="width: <?= min($progress, 100) ?>%"></div>
              </div>
              <div class="text-xs text-gray-600 mt-1">
                <?= number_format($p['total_qty_diterima']) ?> / <?= number_format($p['total_qty_pengadaan']) ?>
              </div>
            </td>
            <td class="p-2 text-center">
              <button onclick="pilihPengadaan('<?= $p['idpengadaan'] ?>')" 
                      class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                Pilih
              </button>
            </td>
          </tr>
          <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="3" class="p-4 text-center text-gray-500">Tidak ada pengadaan</td></tr>
          <?php endif; ?>
        </tbody>
      </table>

      <div class="text-right mt-4">
        <button onclick="closePengadaanModal()" class="px-3 py-2 bg-gray-400 rounded hover:bg-gray-500 text-white">Tutup</button>
      </div>
    </div>
  </div>

  <!-- TABEL DATA PENERIMAAN -->
  <div class="overflow-x-auto mt-6">
    <table class="w-full border rounded text-sm">
      <thead class="bg-blue-100">
        <tr>
          <th class="p-3">ID</th>
          <th class="p-3">Tanggal</th>
          <th class="p-3">Vendor</th>
          <th class="p-3">User</th>
          <th class="p-3 text-center">Status</th>
          <th class="p-3 text-center">Aksi</th>
        </tr>
      </thead>

      <tbody>
        <?php if ($result->num_rows > 0): ?>
          <?php while ($row = $result->fetch_assoc()): 
            // Badge status penerimaan
            $status_lower = strtolower(trim($row['status']));
            if ($status_lower == 's' || $status_lower == 'selesai') {
              $status_badge = '<span class="px-4 py-2 bg-green-200 text-green-800 rounded-full text-sm font-semibold">✓ Selesai</span>';
              $row_class = 'bg-green-50';
            } elseif ($status_lower == 'p' || $status_lower == 'proses') {
              $status_badge = '<span class="px-4 py-2 bg-blue-200 text-blue-800 rounded-full text-sm font-semibold">🔄 Proses</span>';
              $row_class = 'bg-blue-50';
            } else {
              $status_badge = '<span class="px-4 py-2 bg-yellow-200 text-yellow-800 rounded-full text-sm font-semibold">⏳ Pending</span>';
              $row_class = 'bg-yellow-50';
            }
          ?>
        <tr class="border-t hover:bg-gray-100 <?= $row_class ?>">
          <td class="p-3 font-semibold text-blue-700 text-base">#<?= $row['idpenerimaan'] ?></td>
          <td class="p-3">
            <div class="font-medium"><?= date('d M Y', strtotime($row['created_at'])) ?></div>
            <div class="text-xs text-gray-500"><?= date('H:i', strtotime($row['created_at'])) ?></div>
          </td>
          <td class="p-3">
            <div class="font-semibold text-gray-800"><?= htmlspecialchars($row['nama_vendor']) ?></div>
            <div class="text-xs text-gray-500">Pengadaan #<?= $row['idpengadaan'] ?></div>
          </td>
          <td class="p-3 font-medium"><?= htmlspecialchars($row['username']) ?></td>
          <td class="p-3 text-center"><?= $status_badge ?></td>
          <td class="p-3 text-center">
            <div class="flex gap-2 justify-center">
              <a href="detail_penerimaan.php?idpenerimaan=<?= $row['idpenerimaan'] ?>&view=true" 
                 class="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 text-sm font-medium">
                📄 Detail
              </a>
            </div>
          </td>
        </tr>
        <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="6" class="p-6 text-center text-gray-500">Belum ada data penerimaan</td></tr>
        <?php endif; ?>
      </tbody>

    </table>
  </div>

  <!-- Legend -->
  <div class="mt-4 p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg border border-blue-200">
    <p class="font-semibold mb-3 text-blue-900">📋 Penjelasan Status Penerimaan:</p>
    <div class="grid grid-cols-3 gap-4">
      <div class="bg-white p-3 rounded-lg border border-yellow-200">
        <div class="flex items-center gap-2 mb-1">
          <span class="px-2 py-1 bg-yellow-200 text-yellow-800 rounded font-semibold text-xs">⏳ Pending</span>
        </div>
        <p class="text-xs text-gray-600 mt-2">Belum ada item barang yang diterima sama sekali</p>
      </div>
      <div class="bg-white p-3 rounded-lg border border-blue-200">
        <div class="flex items-center gap-2 mb-1">
          <span class="px-2 py-1 bg-blue-200 text-blue-800 rounded font-semibold text-xs">🔄 Proses</span>
        </div>
        <p class="text-xs text-gray-600 mt-2">Barang sudah diterima sebagian, tapi masih belum lengkap</p>
      </div>
      <div class="bg-white p-3 rounded-lg border border-green-200">
        <div class="flex items-center gap-2 mb-1">
          <span class="px-2 py-1 bg-green-200 text-green-800 rounded font-semibold text-xs">✓ Selesai</span>
        </div>
        <p class="text-xs text-gray-600 mt-2">Semua qty barang dari pengadaan sudah diterima lengkap</p>
      </div>
    </div>
    <div class="mt-3 p-2 bg-blue-100 rounded text-xs text-blue-800">
      <strong>💡 Catatan:</strong> Status pengadaan bisa dilihat di halaman <strong>Data Pengadaan</strong>
    </div>
  </div>

</div>

<script>
function validateForm() {
  const pengadaanId = document.getElementById('pengadaan_idpengadaan').value;
  if (!pengadaanId) {
    alert('Silakan pilih pengadaan terlebih dahulu!');
    return false;
  }
  return true;
}
</script>

</body>
</html>