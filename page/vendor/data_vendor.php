<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";
$db = new DBConnection();
$conn = $db->get();

// --- SET USER LOGIN (sementara hardcode id 1) ---
$user_id = 1;

// --- MODE VIEW: aktif / all ---
$mode = isset($_GET['mode']) && $_GET['mode'] === 'aktif' ? 'aktif' : 'all';
$view = $mode === 'aktif' ? 'view_vendor_aktif' : 'view_vendor_all';

// --- CREATE ---
if (isset($_POST['add'])) {
    $nama = $_POST['nama'];
    $badan = $_POST['badan_hukum'];
    $status = 1;
    $conn->query("INSERT INTO vendor (nama_vendor, badan_hukum, status) VALUES ('$nama', '$badan', '$status')");

    // ✅ Log aktivitas otomatis
    logAktivitas($conn, $user_id, "Menambahkan vendor baru: $nama ($badan)");

    header("Location: data_vendor.php?mode=$mode");
    exit;
}

// --- UPDATE ---
if (isset($_POST['update'])) {
    $id = $_POST['idvendor'];
    $nama = $_POST['nama'];
    $badan = $_POST['badan_hukum'];
    $conn->query("UPDATE vendor SET nama_vendor='$nama', badan_hukum='$badan' WHERE idvendor='$id'");

    // ✅ Log aktivitas otomatis
    logAktivitas($conn, $user_id, "Memperbarui data vendor: $nama ($badan)");

    header("Location: data_vendor.php?mode=$mode");
    exit;
}

// --- TOGGLE STATUS ---
if (isset($_GET['toggle'])) {
    $id = $_GET['toggle'];
    $statusNow = $_GET['status'];
    $newStatus = ($statusNow == 1) ? 0 : 1;

    // Ambil nama vendor buat log
    $res = $conn->query("SELECT nama_vendor FROM vendor WHERE idvendor='$id'");
    $vn = $res->fetch_assoc()['nama_vendor'] ?? 'Vendor tidak diketahui';

    $conn->query("UPDATE vendor SET status='$newStatus' WHERE idvendor='$id'");

    // ✅ Log aktivitas otomatis
    $aksi = ($newStatus == 1) ? "Mengaktifkan vendor" : "Menonaktifkan vendor";
    logAktivitas($conn, $user_id, "$aksi: $vn");

    header("Location: data_vendor.php?mode=$mode");
    exit;
}

// --- DELETE ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    // Ambil nama vendor sebelum dihapus
    $res = $conn->query("SELECT nama_vendor FROM vendor WHERE idvendor='$id'");
    $vn = $res->fetch_assoc()['nama_vendor'] ?? 'Vendor tidak diketahui';

    $conn->query("DELETE FROM vendor WHERE idvendor='$id'");

    // ✅ Log aktivitas otomatis
    logAktivitas($conn, $user_id, "Menghapus vendor: $vn");

    header("Location: data_vendor.php?mode=$mode");
    exit;
}

// --- READ DATA ---
$result = $conn->query("SELECT * FROM $view ORDER BY idvendor ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Data Vendor - Inventori.ID</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .switch { position: relative; display: inline-block; width: 60px; height: 32px; }
    .switch input { opacity: 0; width: 0; height: 0; }
    .slider {
      position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0;
      background-color: #d1d5db; transition: .4s; border-radius: 9999px;
    }
    .slider:before {
      position: absolute; content: ""; height: 24px; width: 24px;
      left: 4px; bottom: 4px; background-color: white; transition: .4s; border-radius: 50%;
    }
    input:checked + .slider { background-color: #3B82F6; }
    input:checked + .slider:before { transform: translateX(28px); }
  </style>
</head>
<body class="bg-gray-50 font-inter">
  <div class="max-w-5xl mx-auto mt-10 bg-white p-6 rounded-2xl shadow-md border border-blue-100">

    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div class="flex items-center space-x-3">
        <a href="../dashboard.php"
           class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium flex items-center space-x-1 transition">
          <span>⬅️</span> <span>Kembali ke Dashboard</span>
        </a>
        <h2 class="text-2xl font-bold text-blue-800">🏢 Data Vendor</h2>
      </div>

      <!-- Switch -->
      <div class="flex items-center space-x-2">
        <span class="text-sm text-gray-600">Semua</span>
        <label class="switch">
          <input type="checkbox" id="viewSwitch" <?= $mode === 'aktif' ? 'checked' : ''; ?>>
          <span class="slider"></span>
        </label>
        <span class="text-sm text-gray-600">Aktif</span>
      </div>
    </div>

    <!-- JS SWITCH -->
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('viewSwitch').addEventListener('change', function() {
          window.location.href = '?mode=' + (this.checked ? 'aktif' : 'all');
        });
      });
    </script>

    <!-- Form Tambah / Edit Vendor -->
    <form method="POST" class="grid grid-cols-4 gap-3 mb-6">
      <input type="hidden" name="idvendor" id="idvendor">
      <input type="text" name="nama" id="nama" placeholder="Nama Vendor" required class="border rounded-lg p-2">
      <select name="badan_hukum" id="badan_hukum" class="border rounded-lg p-2">
        <option value="P">PT</option>
        <option value="C">CV</option>
        <option value="U">UD</option> 
      </select>
      <button type="submit" name="add" id="btnSubmit" class="bg-blue-600 hover:bg-blue-700 text-white rounded-lg p-2 col-span-1">Tambah</button>
    </form>

    <!-- Tabel Vendor -->
    <div class="overflow-x-auto">
      <table class="w-full text-left border border-gray-200 rounded-lg">
        <thead class="bg-blue-100 text-blue-900">
          <tr>
            <th class="p-3">ID</th>
            <th class="p-3">Nama Vendor</th>
            <th class="p-3">Badan Hukum</th>
            <?php if ($mode === 'all'): ?><th class="p-3">Status</th><?php endif; ?>
            <th class="p-3 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = $result->fetch_assoc()): ?>
          <tr class="border-t hover:bg-blue-50">
            <td class="p-3"><?= $row['idvendor']; ?></td>
            <td class="p-3"><?= htmlspecialchars($row['nama_vendor']); ?></td>
            <td class="p-3"><?= htmlspecialchars($row['badan_hukum']); ?></td>

            <?php if ($mode === 'all'): ?>
              <td class="p-3">
                <?= ($row['status_ket'] === 'aktif')
                    ? '<span class="text-green-600 font-semibold">Aktif</span>'
                    : '<span class="text-red-600 font-semibold">Nonaktif</span>'; ?>
              </td>
            <?php endif; ?>

            <td class="p-3 text-center space-x-2">
              <?php if ($mode === 'all'): ?>
                <a href="?toggle=<?= $row['idvendor']; ?>&status=<?= ($row['status_ket'] === 'aktif' ? 1 : 0); ?>&mode=<?= $mode; ?>"
                   class="px-3 py-1 rounded-lg <?= ($row['status_ket'] === 'aktif') ? 'bg-gray-400 hover:bg-gray-500' : 'bg-green-500 hover:bg-green-600'; ?> text-white text-sm">
                   <?= ($row['status_ket'] === 'aktif') ? 'Nonaktifkan' : 'Aktifkan'; ?>
                </a>
              <?php endif; ?>

              <button
                onclick='editVendor(
                  <?= $row["idvendor"]; ?>,
                  <?= json_encode($row["nama_vendor"]); ?>,
                  <?= json_encode($row["badan_hukum"]); ?>)'
                class="px-3 py-1 bg-yellow-400 hover:bg-yellow-500 text-white rounded-lg text-sm">
                Edit
              </button>

              <a href="?delete=<?= $row['idvendor']; ?>&mode=<?= $mode; ?>"
                 onclick="return confirm('Yakin hapus data ini?')"
                 class="px-3 py-1 bg-red-500 hover:bg-red-600 text-white rounded-lg text-sm">
                 Hapus
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Script Edit -->
  <script>
    function editVendor(id, nama, badan) {
      document.getElementById('idvendor').value = id;
      document.getElementById('nama').value = nama;
      document.getElementById('badan_hukum').value = badan;

      const btn = document.getElementById('btnSubmit');
      btn.innerText = 'Update';
      btn.name = 'update';
    }
  </script>
</body>
</html>