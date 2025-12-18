<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";
$db = new DBConnection();
$conn = $db->get();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $vendor = $_POST['vendor'];
  $dibuat_oleh = $_POST['dibuat_oleh'];
  $subtotal = $_POST['subtotal'];
  $ppn = $_POST['ppn'];
  $total = $subtotal + $ppn;

  $query = $conn->prepare("INSERT INTO pengadaan (tanggal_pengadaan, nama_vendor, dibuat_oleh, subtotal_nilai, ppn, total_nilai)
                           VALUES (NOW(), ?, ?, ?, ?, ?)");
  $query->bind_param('ssddd', $vendor, $dibuat_oleh, $subtotal, $ppn, $total);
  $query->execute();

  logAktivitas($conn, 1, "Menambah data pengadaan baru ($vendor)");
  header("Location: index.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Tambah Pengadaan</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-10">
  <div class="max-w-lg mx-auto bg-white p-6 rounded-xl shadow-lg">
    <h2 class="text-2xl font-bold text-blue-700 mb-5">➕ Tambah Data Pengadaan</h2>
    <form method="POST">
      <div class="mb-4">
        <label class="block font-medium mb-1">Vendor</label>
        <input type="text" name="vendor" required class="w-full border p-2 rounded-md">
      </div>
      <div class="mb-4">
        <label class="block font-medium mb-1">Dibuat Oleh</label>
        <input type="text" name="dibuat_oleh" required class="w-full border p-2 rounded-md">
      </div>
      <div class="mb-4">
        <label class="block font-medium mb-1">Subtotal</label>
        <input type="number" step="0.01" name="subtotal" required class="w-full border p-2 rounded-md">
      </div>
      <div class="mb-4">
        <label class="block font-medium mb-1">PPN</label>
        <input type="number" step="0.01" name="ppn" required class="w-full border p-2 rounded-md">
      </div>
      <div class="flex justify-between mt-6">
        <a href="index.php" class="px-4 py-2 bg-gray-400 text-white rounded-lg">Kembali</a>
        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Simpan</button>
      </div>
    </form>
  </div>
</body>
</html>
