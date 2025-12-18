<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// --- SET USER LOGIN (sementara hardcode id 1) ---
$user_id = 1;

// --- Catat aktivitas saat halaman dibuka ---
logAktivitas($conn, $user_id, 'Melihat daftar role');

// --- Ambil data role ---
$result = $conn->query("SELECT * FROM v_role ORDER BY id_role ASC");

// --- Tambah role ---
if (isset($_POST['add'])) {
    $nama = trim($_POST['nama']);
    if ($nama !== "") {
        $stmt = $conn->prepare("INSERT INTO role (nama) VALUES (?)");
        $stmt->bind_param("s", $nama);
        $stmt->execute();

        // ✅ Log aktivitas
        logAktivitas($conn, $user_id, "Menambahkan role baru: $nama");
    }
    header("Location: data_role.php");
    exit;
}

// --- Update role ---
if (isset($_POST['update'])) {
    $id = $_POST['id_role'];
    $nama = trim($_POST['nama']);
    if ($id && $nama !== "") {
        $stmt = $conn->prepare("UPDATE role SET nama=? WHERE id_role=?");
        $stmt->bind_param("si", $nama, $id);
        $stmt->execute();

        // ✅ Log aktivitas
        logAktivitas($conn, $user_id, "Mengubah nama role menjadi: $nama");
    }
    header("Location: data_role.php");
    exit;
}

// --- Hapus role ---
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // Ambil nama sebelum dihapus untuk dicatat
    $res = $conn->query("SELECT nama FROM role WHERE id_role=$id");
    $role = $res->fetch_assoc();
    $namaRole = $role['nama'] ?? 'Role tidak diketahui';

    $conn->query("DELETE FROM role WHERE id_role=$id");

    // ✅ Log aktivitas
    logAktivitas($conn, $user_id, "Menghapus role: $namaRole");

    header("Location: data_role.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Data Role - Inventori.ID</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter">
  <div class="max-w-4xl mx-auto mt-10 bg-white p-6 rounded-2xl shadow-md border border-blue-100">

    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div class="flex items-center space-x-3">
        <a href="../dashboard.php"
           class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm flex items-center space-x-1 transition">
          <span>⬅️</span> <span>Kembali</span>
        </a>
        <h2 class="text-2xl font-bold text-blue-800 flex items-center gap-2">🧩 Data Role</h2>
      </div>
    </div>

    <!-- Form Tambah / Edit -->
    <form method="POST" class="grid grid-cols-3 gap-3 mb-6">
      <input type="hidden" name="id_role" id="id_role">
      <input type="text" name="nama" id="nama" placeholder="Nama Role" required class="border rounded-lg p-2 col-span-2">
      <button type="submit" name="add" id="btnSubmit"
              class="bg-blue-600 hover:bg-blue-700 text-white rounded-lg p-2 transition">Tambah</button>
    </form>

    <!-- Tabel -->
    <div class="overflow-x-auto">
      <table class="w-full text-left border border-gray-200 rounded-lg">
        <thead class="bg-blue-100 text-blue-900">
          <tr>
            <th class="p-3">ID</th>
            <th class="p-3">Nama Role</th>
            <th class="p-3 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
          <tr class="border-t hover:bg-blue-50 transition">
            <td class="p-3 font-semibold text-blue-800"><?= $row['id_role']; ?></td>
            <td class="p-3 text-gray-800"><?= htmlspecialchars($row['nama']); ?></td>
            <td class="p-3 text-center space-x-2">
              <button
                onclick='editRole(<?= $row["id_role"]; ?>, <?= json_encode($row["nama"]); ?>)'
                class="px-3 py-1 bg-yellow-400 hover:bg-yellow-500 text-white rounded-lg text-sm transition">
                Edit
              </button>
              <a href="?delete=<?= $row['id_role']; ?>"
                 onclick="return confirm('Yakin ingin menghapus role ini?')"
                 class="px-3 py-1 bg-red-500 hover:bg-red-600 text-white rounded-lg text-sm transition">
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
    function editRole(id, nama) {
      document.getElementById('id_role').value = id;
      document.getElementById('nama').value = nama;
      const btn = document.getElementById('btnSubmit');
      btn.innerText = 'Update';
      btn.name = 'update';
    }
  </script>
</body>
</html>