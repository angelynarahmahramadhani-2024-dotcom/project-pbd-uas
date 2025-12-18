<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// --- SET USER LOGIN (sementara hardcode id 1) ---
$user_id = 1;

// --- Catat aktivitas saat halaman dibuka ---
logAktivitas($conn, $user_id, 'Melihat daftar data satuan');

// Tentukan mode tampilan
$mode = isset($_GET['mode']) && $_GET['mode'] === 'aktif' ? 'aktif' : 'all';
$view = $mode === 'aktif' ? 'view_satuan_aktif' : 'view_satuan_all';

// Tambah
if (isset($_POST['add'])) {
  $nama = trim($_POST['nama']);
  if ($nama !== "") {
    $stmt = $conn->prepare("INSERT INTO satuan (nama_satuan, status) VALUES (?, 1)");
    $stmt->bind_param("s", $nama);
    $stmt->execute();

    // ✅ Log aktivitas
    logAktivitas($conn, $user_id, "Menambahkan satuan baru: $nama");
  }
  header("Location: data_satuan.php?mode=$mode");
  exit;
}

// Update
if (isset($_POST['update'])) {
  $id = $_POST['idsatuan'];
  $nama = trim($_POST['nama']);
  if ($id && $nama !== "") {
    $stmt = $conn->prepare("UPDATE satuan SET nama_satuan=? WHERE idsatuan=?");
    $stmt->bind_param("si", $nama, $id);
    $stmt->execute();

    // ✅ Log aktivitas
    logAktivitas($conn, $user_id, "Mengubah nama satuan menjadi: $nama");
  }
  header("Location: data_satuan.php?mode=$mode");
  exit;
}

// Toggle
if (isset($_GET['toggle'])) {
  $id = $_GET['toggle'];
  $statusNow = $_GET['status'];
  $newStatus = ($statusNow == 1) ? 0 : 1;

  // Ambil nama untuk log
  $r = $conn->query("SELECT nama_satuan FROM satuan WHERE idsatuan=$id");
  $namaSatuan = $r->fetch_assoc()['nama_satuan'] ?? 'Satuan tidak diketahui';

  $conn->query("UPDATE satuan SET status='$newStatus' WHERE idsatuan='$id'");

  // ✅ Log aktivitas
  $statusText = ($newStatus == 1) ? 'Mengaktifkan' : 'Menonaktifkan';
  logAktivitas($conn, $user_id, "$statusText satuan: $namaSatuan");

  header("Location: data_satuan.php?mode=$mode");
  exit;
}

// Delete
if (isset($_GET['delete'])) {
  $id = $_GET['delete'];

  // Ambil nama sebelum dihapus
  $r = $conn->query("SELECT nama_satuan FROM satuan WHERE idsatuan=$id");
  $namaSatuan = $r->fetch_assoc()['nama_satuan'] ?? 'Satuan tidak diketahui';

  $conn->query("DELETE FROM satuan WHERE idsatuan='$id'");

  // ✅ Log aktivitas
  logAktivitas($conn, $user_id, "Menghapus satuan: $namaSatuan");

  header("Location: data_satuan.php?mode=$mode");
  exit;
}

$result = $conn->query("SELECT * FROM $view ORDER BY idsatuan ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Data Satuan - Inventori.ID</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter">
<div class="max-w-5xl mx-auto mt-10 bg-white p-6 rounded-2xl shadow-md border border-blue-100">
  <div class="flex justify-between items-center mb-6">
    <div class="flex items-center space-x-3">
      <a href="../dashboard.php" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium flex items-center space-x-1 transition">
        <span>⬅️</span> <span>Kembali ke Dashboard</span>
      </a>
      <h2 class="text-2xl font-bold text-blue-800">📏 Data Satuan</h2>
    </div>
    <div class="flex items-center space-x-2">
      <span class="text-sm text-gray-600">Semua</span>
      <label class="switch relative inline-block w-14 h-7">
        <input type="checkbox" id="viewSwitch" class="opacity-0 w-0 h-0" <?= $mode === 'aktif' ? 'checked' : ''; ?>>
        <span class="absolute cursor-pointer inset-0 bg-gray-300 rounded-full before:content-[''] before:absolute before:w-5 before:h-5 before:left-1 before:bottom-1 before:bg-white before:rounded-full before:transition-all peer-checked:bg-blue-600 peer-checked:before:translate-x-7"></span>
      </label>
      <span class="text-sm text-gray-600">Aktif</span>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      document.getElementById('viewSwitch').addEventListener('change', function() {
        window.location.href = '?mode=' + (this.checked ? 'aktif' : 'all');
      });
    });
  </script>

  <!-- FORM TAMBAH / EDIT -->
  <form method="POST" class="grid grid-cols-4 gap-3 mb-6">
    <input type="hidden" name="idsatuan" id="idsatuan">
    <input type="text" name="nama" id="nama" placeholder="Nama Satuan" required class="border rounded-lg p-2 col-span-3">
    <button type="submit" name="add" id="btnSubmit" class="bg-blue-600 hover:bg-blue-700 text-white rounded-lg p-2 transition">Tambah</button>
  </form>

  <div class="overflow-x-auto">
    <table class="w-full text-left border border-gray-200 rounded-lg">
      <thead class="bg-blue-100 text-blue-900">
        <tr>
          <th class="p-3">ID</th>
          <th class="p-3">Nama Satuan</th>
          <?php if ($mode === 'all'): ?><th class="p-3">Status</th><?php endif; ?>
          <th class="p-3 text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php while($row = $result->fetch_assoc()): ?>
        <tr class="border-t hover:bg-blue-50 transition">
          <td class="p-3 font-semibold text-blue-800"><?= $row['idsatuan']; ?></td>
          <td class="p-3 text-gray-800"><?= htmlspecialchars($row['nama_satuan']); ?></td>
          <?php if ($mode === 'all'): ?>
            <td class="p-3">
              <?= ($row['status_ket'] === 'aktif') ? 
              '<span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm font-semibold">Aktif</span>' : 
              '<span class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-sm font-semibold">Nonaktif</span>'; ?>
            </td>
          <?php endif; ?>
          <td class="p-3 text-center space-x-2">
            <?php if ($mode === 'all'): ?>
              <a href="?toggle=<?= $row['idsatuan']; ?>&status=<?= ($row['status_ket'] === 'aktif' ? 1 : 0); ?>&mode=<?= $mode; ?>"
                 class="px-3 py-1 rounded-lg <?= ($row['status_ket'] === 'aktif') ? 'bg-gray-400 hover:bg-gray-500' : 'bg-green-500 hover:bg-green-600'; ?> text-white text-sm transition">
                 <?= ($row['status_ket'] === 'aktif') ? 'Nonaktifkan' : 'Aktifkan'; ?>
              </a>
            <?php endif; ?>
            <button onclick='editSatuan(<?= $row["idsatuan"]; ?>, <?= json_encode($row["nama_satuan"]); ?>)'
                    class="px-3 py-1 bg-yellow-400 hover:bg-yellow-500 text-white rounded-lg text-sm transition">Edit</button>
            <a href="?delete=<?= $row['idsatuan']; ?>&mode=<?= $mode; ?>"
               onclick="return confirm('Yakin hapus data ini?')"
               class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm transition">Hapus</a>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function editSatuan(id, nama) {
  document.getElementById('idsatuan').value = id;
  document.getElementById('nama').value = nama;
  const btn = document.getElementById('btnSubmit');
  btn.innerText = 'Update';
  btn.name = 'update';
}
</script>
</body>
</html>
