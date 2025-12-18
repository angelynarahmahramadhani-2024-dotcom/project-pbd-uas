<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// --- SET USER LOGIN (sementara hardcode id 1) ---
$user_id = 1;

// --- Catat aktivitas saat halaman dibuka ---
logAktivitas($conn, $user_id, 'Melihat daftar user');

// Ambil data role untuk dropdown
$roles = $conn->query("SELECT idrole, nama_role FROM role ORDER BY nama_role ASC");

// Tambah user
if (isset($_POST['add'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $idrole = $_POST['idrole'];

    if ($username && $password && $idrole) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO user (username, password, idrole) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $username, $hashed, $idrole);
        $stmt->execute();

        // ✅ Log aktivitas
        logAktivitas($conn, $user_id, "Menambahkan user baru: $username");
    }
    header("Location: data_user.php");
    exit;
}

// Update user
if (isset($_POST['update'])) {
    $id = $_POST['iduser'];
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $idrole = $_POST['idrole'];

    if ($id && $username && $idrole) {
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE user SET username=?, password=?, idrole=? WHERE iduser=?");
            $stmt->bind_param("ssii", $username, $hashed, $idrole, $id);
        } else {
            $stmt = $conn->prepare("UPDATE user SET username=?, idrole=? WHERE iduser=?");
            $stmt->bind_param("sii", $username, $idrole, $id);
        }
        $stmt->execute();

        // ✅ Log aktivitas
        logAktivitas($conn, $user_id, "Mengubah data user: $username");
    }
    header("Location: data_user.php");
    exit;
}

// Hapus user
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // Ambil username sebelum dihapus
    $res = $conn->query("SELECT username FROM user WHERE iduser=$id");
    $user = $res->fetch_assoc();
    $uname = $user['username'] ?? 'User tidak diketahui';

    $conn->query("DELETE FROM user WHERE iduser=$id");

    // ✅ Log aktivitas
    logAktivitas($conn, $user_id, "Menghapus user: $uname");

    header("Location: data_user.php");
    exit;
}

// Ambil data user (join role)
$result = $conn->query("
    SELECT u.iduser, u.username, r.nama_role AS role
    FROM user u
    JOIN role r ON u.idrole = r.idrole
    ORDER BY u.iduser ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Data User - Inventori.ID</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter">
  <div class="max-w-5xl mx-auto mt-10 bg-white p-6 rounded-2xl shadow-md border border-blue-100">

    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div class="flex items-center space-x-3">
        <a href="../dashboard.php"
           class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm flex items-center space-x-1 transition">
          <span>⬅️</span> <span>Kembali</span>
        </a>
        <h2 class="text-2xl font-bold text-blue-800 flex items-center gap-2">👥 Data User</h2>
      </div>
    </div>

    <!-- Form Tambah / Edit -->
    <form method="POST" class="grid grid-cols-4 gap-3 mb-6">
      <input type="hidden" name="iduser" id="iduser">
      <input type="text" name="username" id="username" placeholder="Username" required class="border rounded-lg p-2">
      <input type="password" name="password" id="password" placeholder="Password (kosongkan jika tidak diubah)" class="border rounded-lg p-2">
      <select name="idrole" id="idrole" required class="border rounded-lg p-2">
        <option value="">-- Pilih Role --</option>
        <?php while ($r = $roles->fetch_assoc()): ?>
          <option value="<?= $r['idrole']; ?>"><?= htmlspecialchars($r['nama_role']); ?></option>
        <?php endwhile; ?>
      </select>
      <button type="submit" name="add" id="btnSubmit"
              class="bg-blue-600 hover:bg-blue-700 text-white rounded-lg p-2 transition">Tambah</button>
    </form>

    <!-- Tabel -->
    <div class="overflow-x-auto">
      <table class="w-full text-left border border-gray-200 rounded-lg">
        <thead class="bg-blue-100 text-blue-900">
          <tr>
            <th class="p-3">ID</th>
            <th class="p-3">Username</th>
            <th class="p-3">Role</th>
            <th class="p-3 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
          <tr class="border-t hover:bg-blue-50 transition">
            <td class="p-3 font-semibold text-blue-800"><?= $row['iduser']; ?></td>
            <td class="p-3 text-gray-800"><?= htmlspecialchars($row['username']); ?></td>
            <td class="p-3 text-blue-700 font-medium"><?= htmlspecialchars($row['role']); ?></td>
            <td class="p-3 text-center space-x-2">
              <button
                onclick='editUser(<?= $row["iduser"]; ?>, <?= json_encode($row["username"]); ?>, <?= json_encode($row["role"]); ?>)'
                class="px-3 py-1 bg-yellow-400 hover:bg-yellow-500 text-white rounded-lg text-sm transition">
                Edit
              </button>
              <a href="?delete=<?= $row['iduser']; ?>"
                 onclick="return confirm('Yakin ingin menghapus user ini?')"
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
    function editUser(id, username, roleName) {
      document.getElementById('iduser').value = id;
      document.getElementById('username').value = username;
      document.getElementById('password').value = "";
      const select = document.getElementById('idrole');
      for (let opt of select.options) {
        if (opt.text === roleName) {
          opt.selected = true;
          break;
        }
      }
      const btn = document.getElementById('btnSubmit');
      btn.innerText = 'Update';
      btn.name = 'update';
    }
  </script>
</body>
</html>