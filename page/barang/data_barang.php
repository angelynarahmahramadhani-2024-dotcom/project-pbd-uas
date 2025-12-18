<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php"; // ✅ Tambahan log aktivitas otomatis

$db = new DBConnection();
$conn = $db->get();

// ==== SET USER LOGIN (sementara hardcode id 1) ====
$user_id = 1;

// Tentukan mode tampilan
$mode = $_GET['mode'] ?? 'all';
$view = ($mode === 'aktif') ? 'view_barang_aktif' : 'view_barang_all';

// Ambil data satuan untuk dropdown
$satuanRes = $conn->query("SELECT idsatuan, nama_satuan FROM satuan ORDER BY nama_satuan ASC");
$satuanList = [];
while ($s = $satuanRes->fetch_assoc()) $satuanList[] = $s;

// Tambah barang
if (isset($_POST['add'])) {
    $nama = trim($_POST['nama'] ?? '');
    $idsatuan = $_POST['satuan'] ?? null;
    $harga = $_POST['harga'] ?? 0;
    $jenis = $_POST['jenis'] ?? '';

    if ($nama && $idsatuan && $jenis) {
        $stmt = $conn->prepare("INSERT INTO barang (nama, idsatuan, harga, jenis, status) VALUES (?, ?, ?, ?, 1)");
        $stmt->bind_param("sids", $nama, $idsatuan, $harga, $jenis);
        $stmt->execute();

        // ✅ Log aktivitas otomatis
        logAktivitas($conn, $user_id, "Menambahkan barang baru: $nama");
    }
    header("Location: data_barang.php?mode=$mode");
    exit;
}

// Update barang
if (isset($_POST['update'])) {
    $id = $_POST['idbarang'] ?? null;
    $nama = trim($_POST['nama'] ?? '');
    $idsatuan = $_POST['satuan'] ?? null;
    $harga = $_POST['harga'] ?? 0;
    $jenis = $_POST['jenis'] ?? '';

    if ($id && $nama && $idsatuan && $jenis) {
        $stmt = $conn->prepare("UPDATE barang SET nama=?, idsatuan=?, harga=?, jenis=? WHERE idbarang=?");
        $stmt->bind_param("sidsi", $nama, $idsatuan, $harga, $jenis, $id);
        $stmt->execute();

        // ✅ Log aktivitas otomatis
        logAktivitas($conn, $user_id, "Memperbarui data barang: $nama");
    }
    header("Location: data_barang.php?mode=$mode");
    exit;
}

// Hapus barang
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // ✅ Ambil nama sebelum dihapus (agar bisa dilog)
    $res = $conn->query("SELECT nama FROM barang WHERE idbarang=$id");
    $barang = $res->fetch_assoc();
    $namaBarang = $barang['nama'] ?? 'Barang tidak diketahui';

    $conn->query("DELETE FROM barang WHERE idbarang=$id");

    // ✅ Log aktivitas otomatis
    logAktivitas($conn, $user_id, "Menghapus barang: $namaBarang");

    header("Location: data_barang.php?mode=$mode");
    exit;
}

// Toggle status aktif/nonaktif
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $status = (int)$_GET['status'];
    $newStatus = ($status == 1) ? 0 : 1;

    // ✅ Ambil nama barang untuk dicatat di log
    $res = $conn->query("SELECT nama FROM barang WHERE idbarang=$id");
    $barang = $res->fetch_assoc();
    $namaBarang = $barang['nama'] ?? 'Barang tidak diketahui';

    $conn->query("UPDATE barang SET status=$newStatus WHERE idbarang=$id");

    // ✅ Log aktivitas otomatis
    $statusText = ($newStatus == 1) ? 'Mengaktifkan' : 'Menonaktifkan';
    logAktivitas($conn, $user_id, "$statusText barang: $namaBarang");

    header("Location: data_barang.php?mode=$mode");
    exit;
}

// Ambil data dari view
$result = $conn->query("SELECT * FROM $view ORDER BY idbarang ASC");
?>


<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Data Barang - Inventori.ID</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    /* Switch */
    .switch { position: relative; display: inline-block; width: 60px; height: 32px; }
    .switch input { opacity: 0; width: 0; height: 0; }
    .slider {
      position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0;
      background-color: #d1d5db; transition: .4s; border-radius: 9999px;
    }
    .slider:before {
      position: absolute; content: ""; height: 24px; width: 24px;
      left: 4px; bottom: 4px; background-color: white;
      transition: .4s; border-radius: 50%;
    }
    input:checked + .slider { background-color: #3B82F6; }
    input:checked + .slider:before { transform: translateX(28px); }

    /* Card hover */
    table tr {
      transition: all 0.2s ease;
    }
    table tr:hover {
      transform: scale(1.005);
      box-shadow: 0 2px 8px rgba(30, 64, 175, 0.1);
      background-color: #f9fafc;
    }

    /* Smooth background gradient */
    body {
      background: linear-gradient(160deg, #f1f5ff 0%, #ffffff 100%);
    }
  </style>
</head>

<body class="font-inter min-h-screen text-gray-800">
  <div class="max-w-6xl mx-auto mt-10 bg-white/90 backdrop-blur-sm p-8 rounded-3xl shadow-xl border border-blue-100 transition-all hover:shadow-2xl">

    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
      <div class="flex items-center space-x-3">
        <a href="../dashboard.php"
           class="px-5 py-2.5 bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-700 hover:to-blue-600 text-white rounded-xl text-sm flex items-center space-x-2 transition shadow-md hover:shadow-lg">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
          <span>Kembali ke Dashboard</span>
        </a>
        <h2 class="text-3xl font-bold text-blue-900 flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 text-blue-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M3 12h18M3 17h18"/>
          </svg>
          Data Barang
        </h2>
      </div>
      <div class="flex items-center space-x-2">
        <span class="text-sm text-gray-600">Semua</span>
        <label class="switch scale-90">
          <input type="checkbox" id="viewSwitch" <?= $mode === 'aktif' ? 'checked' : ''; ?>>
          <span class="slider"></span>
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

    <!-- Form -->
    <form method="POST" class="grid grid-cols-6 gap-4 mb-8 bg-blue-50/60 border border-blue-200 rounded-2xl p-5 shadow-inner">
      <input type="hidden" name="idbarang" id="idbarang">
      <input type="text" name="nama" id="nama" placeholder="Nama Barang" required class="border border-blue-200 focus:ring-2 focus:ring-blue-300 rounded-lg p-2.5 bg-white/80 shadow-inner">
      
      <select name="satuan" id="satuan" required class="border border-blue-200 focus:ring-2 focus:ring-blue-300 rounded-lg p-2.5 bg-white/80 shadow-inner">
        <option value="">-- Pilih Satuan --</option>
        <?php foreach ($satuanList as $s): ?>
          <option value="<?= $s['idsatuan']; ?>"><?= htmlspecialchars($s['nama_satuan']); ?></option>
        <?php endforeach; ?>
      </select>
      
      <input type="number" name="harga" id="harga" placeholder="Harga" required class="border border-blue-200 focus:ring-2 focus:ring-blue-300 rounded-lg p-2.5 bg-white/80 shadow-inner">
      
      <select name="jenis" id="jenis" required class="border border-blue-200 focus:ring-2 focus:ring-blue-300 rounded-lg p-2.5 bg-white/80 shadow-inner">
        <option value="A">A - Alat Tulis</option>
        <option value="B">B - Bahan Pokok</option>
        <option value="C">C - Lainnya</option>
      </select>

      <button type="submit" name="add" id="btnSubmit"
              class="col-span-2 bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-700 hover:to-blue-600 text-white rounded-xl p-2.5 shadow-md hover:shadow-lg transition">
              Tambah Barang
      </button>
    </form>

    <!-- Tabel -->
    <div class="overflow-x-auto rounded-2xl border border-blue-100 shadow-inner">
      <table class="w-full text-sm border-collapse">
        <thead class="bg-blue-100/80 text-blue-900 font-semibold">
          <tr>
            <th class="p-3 text-center rounded-tl-xl">ID</th>
            <th class="p-3 text-left">Nama Barang</th>
            <th class="p-3 text-left">Satuan</th>
            <th class="p-3 text-left">Harga</th>
            <th class="p-3 text-left">Jenis</th>
            <?php if ($mode === 'all'): ?><th class="p-3 text-center">Status</th><?php endif; ?>
            <th class="p-3 text-center rounded-tr-xl">Aksi</th>
          </tr>
        </thead>
        <tbody class="bg-white/90">
          <?php while ($row = $result->fetch_assoc()): ?>
          <tr class="border-t border-blue-100 hover:bg-blue-50 transition-all duration-200">
            <td class="p-3 text-center font-medium text-gray-700"><?= $row['idbarang']; ?></td>
            <td class="p-3 font-semibold text-gray-800"><?= htmlspecialchars($row['nama_barang']); ?></td>
            <td class="p-3"><?= htmlspecialchars($row['nama_satuan']); ?></td>
            <td class="p-3 text-blue-700 font-medium">Rp<?= number_format($row['harga'], 0, ',', '.'); ?></td>
            <td class="p-3"><?= htmlspecialchars(ucfirst($row['jenis_barang'])); ?></td>

            <?php if ($mode === 'all'): ?>
              <td class="p-3 text-center">
                <?= ($row['status_ket'] === 'aktif')
                    ? '<span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-semibold">Aktif</span>'
                    : '<span class="px-3 py-1 bg-red-100 text-red-600 rounded-full text-xs font-semibold">Nonaktif</span>'; ?>
              </td>
            <?php endif; ?>

            <td class="p-3 text-center space-x-2">
              <?php if ($mode === 'all'): ?>
                <a href="?toggle=<?= $row['idbarang']; ?>&status=<?= ($row['status_ket'] === 'aktif' ? 1 : 0); ?>&mode=<?= $mode; ?>"
                   class="px-3 py-1.5 rounded-lg text-white text-xs font-medium shadow-sm hover:shadow transition 
                   <?= ($row['status_ket'] === 'aktif') ? 'bg-gray-400 hover:bg-gray-500' : 'bg-green-500 hover:bg-green-600'; ?>">
                   <?= ($row['status_ket'] === 'aktif') ? 'Nonaktifkan' : 'Aktifkan'; ?>
                </a>
              <?php endif; ?>

              <button
                onclick='editBarang(
                  <?= $row["idbarang"]; ?>,
                  <?= json_encode($row["nama_barang"]); ?>,
                  <?= json_encode($row["id_satuan"]); ?>,
                  <?= json_encode($row["harga"]); ?>,
                  <?= json_encode($row["jenis_barang"]); ?>)'
                class="px-3 py-1.5 bg-yellow-400 hover:bg-yellow-500 text-white rounded-lg text-xs shadow-sm hover:shadow transition">
                Edit
              </button>

              <a href="?delete=<?= $row['idbarang']; ?>&mode=<?= $mode; ?>"
                 onclick="return confirm('Yakin hapus data ini?')"
                 class="px-3 py-1.5 bg-red-500 hover:bg-red-600 text-white rounded-lg text-xs shadow-sm hover:shadow transition">
                 Hapus
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script>
    function editBarang(id, nama, satuan, harga, jenis) {
      document.getElementById('idbarang').value = id;
      document.getElementById('nama').value = nama;
      document.getElementById('satuan').value = satuan;
      document.getElementById('harga').value = harga;
      document.getElementById('jenis').value = jenis;

      const btn = document.getElementById('btnSubmit');
      btn.innerText = 'Update Barang';
      btn.name = 'update';
      btn.classList.add('from-yellow-500','to-yellow-400');
    }
  </script>
</body>
</html>
