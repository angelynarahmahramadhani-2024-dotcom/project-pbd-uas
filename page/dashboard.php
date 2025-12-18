<?php
session_start();
require_once __DIR__ . "/../config/connection.php";
$db = new DBConnection();
$conn = $db->get();
require_once __DIR__ . "/../functions/log_activity.php";

// ==== CEK LOGIN ====
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

// ==== SET USER LOGIN DARI SESSION ====
$user_id = $_SESSION['user_id'];

// ==== AMBIL DATA USER DENGAN ROLE ====
$result = $conn->query("
  SELECT 
    u.iduser,
    u.username,
    r.nama_role AS role
  FROM user u
  JOIN role r ON u.idrole = r.idrole
  WHERE u.iduser = $user_id
");
$user = $result->fetch_assoc();
$username = $user['username'];
$role = $user['role'];

// ==== UPDATE PROFIL ====
if (isset($_POST['updateProfile'])) {
  $newUsername = $_POST['username'];
  $newPassword = $_POST['password'];

  if (!empty($newPassword)) {
    $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
    $update = $conn->prepare("UPDATE user SET username=?, password=? WHERE iduser=?");
    $update->bind_param("ssi", $newUsername, $hashed, $user_id);
  } else {
    $update = $conn->prepare("UPDATE user SET username=? WHERE iduser=?");
    $update->bind_param("si", $newUsername, $user_id);
  }

  if ($update->execute()) {
    logAktivitas($conn, $user_id, 'Memperbarui profil');
    echo "<script>alert('Profil berhasil diperbarui!'); window.location='dashboard.php';</script>";
    exit;
  } else {
    echo "<script>alert('Gagal memperbarui profil.');</script>";
  }
}

// ==== AUTO UPDATE DASHBOARD DARI DATABASE ====
$totalBarang = 0;
$q1 = $conn->query("SELECT COUNT(*) AS total FROM barang");
if ($q1 && $r = $q1->fetch_assoc()) $totalBarang = $r['total'];

$totalVendor = 0;
if ($conn->query("SHOW TABLES LIKE 'vendor'")->num_rows > 0) {
  $q2 = $conn->query("SELECT COUNT(*) AS total FROM vendor");
  if ($q2 && $r = $q2->fetch_assoc()) $totalVendor = $r['total'];
}

$totalPenjualan = 0;
if ($conn->query("SHOW TABLES LIKE 'penjualan'")->num_rows > 0) {
  $q3 = $conn->query("SELECT COUNT(*) AS total FROM penjualan");
  if ($q3 && $r = $q3->fetch_assoc()) $totalPenjualan = $r['total'];
}

$recentActivities = [];
if ($conn->query("SHOW TABLES LIKE 'aktivitas'")->num_rows > 0) {
  $q4 = $conn->query("
    SELECT 
      a.deskripsi AS activity,
      u.username AS user,
      DATE_FORMAT(a.waktu, '%H:%i') AS time
    FROM aktivitas a
    JOIN user u ON a.user_id = u.iduser
    ORDER BY a.waktu DESC
    LIMIT 5
  ");
  while ($row = $q4->fetch_assoc()) $recentActivities[] = $row;
}

$lowStock = [];
$cols = $conn->query("SHOW COLUMNS FROM barang");
$availableCols = [];
while ($c = $cols->fetch_assoc()) $availableCols[] = $c['Field'];

if (in_array('stok', $availableCols) && in_array('min_stok', $availableCols)) {
  $q5 = $conn->query("
    SELECT nama AS item, stok AS stock, min_stok AS min
    FROM barang
    WHERE stok <= min_stok
    ORDER BY stok ASC
    LIMIT 5
  ");
  while ($r = $q5->fetch_assoc()) $lowStock[] = $r;
}

if (empty($recentActivities)) {
  $recentActivities = [
    ['time' => '09:30', 'activity' => 'Tambah barang baru', 'user' => 'admin'],
    ['time' => '10:15', 'activity' => 'Update vendor', 'user' => 'admin'],
    ['time' => '11:00', 'activity' => 'Input penjualan', 'user' => 'admin'],
    ['time' => '14:30', 'activity' => 'Cek kartu stok', 'user' => 'admin']
  ];
}

if (empty($lowStock)) {
  $lowStock = [
    ['item' => 'Laptop Asus', 'stock' => 2, 'min' => 5],
    ['item' => 'Mouse Wireless', 'stock' => 3, 'min' => 10],
    ['item' => 'Keyboard Mechanical', 'stock' => 1, 'min' => 5]
  ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard SuperAdmin - Inventori.ID</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
    * {
      font-family: 'Poppins', sans-serif;
    }
    
    body {
      background: #0f172a;
      position: relative;
      overflow-x: hidden;
    }

    body::before {
      content: '';
      position: fixed;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: radial-gradient(circle at 20% 50%, rgba(59, 130, 246, 0.15) 0%, transparent 50%),
                  radial-gradient(circle at 80% 80%, rgba(147, 51, 234, 0.15) 0%, transparent 50%),
                  radial-gradient(circle at 40% 20%, rgba(14, 165, 233, 0.1) 0%, transparent 50%);
      animation: float 20s ease-in-out infinite;
      z-index: 0;
    }

    @keyframes float {
      0%, 100% { transform: translate(0, 0) rotate(0deg); }
      33% { transform: translate(30px, -30px) rotate(5deg); }
      66% { transform: translate(-20px, 20px) rotate(-5deg); }
    }

    .content-wrapper {
      position: relative;
      z-index: 1;
    }

    .neon-card {
      background: rgba(15, 23, 42, 0.7);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(59, 130, 246, 0.2);
      position: relative;
      overflow: hidden;
    }

    .neon-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(59, 130, 246, 0.1), transparent);
      transition: 0.5s;
    }

    .neon-card:hover::before {
      left: 100%;
    }

    .stat-card {
      transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    .stat-card:hover {
      transform: translateY(-10px) scale(1.02);
      box-shadow: 0 20px 60px rgba(59, 130, 246, 0.3);
    }

    .glow-text {
      text-shadow: 0 0 20px rgba(59, 130, 246, 0.5);
    }

    .sidebar {
      background: linear-gradient(180deg, rgba(15, 23, 42, 0.95) 0%, rgba(30, 41, 59, 0.95) 100%);
      backdrop-filter: blur(10px);
      border-right: 1px solid rgba(59, 130, 246, 0.2);
    }

    .menu-item {
      position: relative;
      transition: all 0.3s ease;
    }

    .menu-item::before {
      content: '';
      position: absolute;
      left: 0;
      top: 50%;
      transform: translateY(-50%);
      width: 3px;
      height: 0;
      background: linear-gradient(180deg, #3b82f6, #8b5cf6);
      transition: height 0.3s ease;
    }

    .menu-item:hover::before,
    .menu-item.active::before {
      height: 60%;
    }

    .progress-bar {
      background: linear-gradient(90deg, #3b82f6, #8b5cf6, #ec4899);
      background-size: 200% 100%;
      animation: shimmer 2s infinite;
    }

    @keyframes shimmer {
      0% { background-position: 200% 0; }
      100% { background-position: -200% 0; }
    }

    .floating {
      animation: floating 3s ease-in-out infinite;
    }

    @keyframes floating {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-10px); }
    }

    .pulse-glow {
      animation: pulse-glow 2s ease-in-out infinite;
    }

    @keyframes pulse-glow {
      0%, 100% {
        box-shadow: 0 0 20px rgba(59, 130, 246, 0.4);
      }
      50% {
        box-shadow: 0 0 40px rgba(59, 130, 246, 0.6);
      }
    }
  </style>
</head>
<body>
  <div class="flex h-screen content-wrapper">
    
    <!-- Sidebar -->
    <div class="w-72 sidebar fixed h-full overflow-y-auto">
      <div class="p-6 border-b border-blue-500/20">
        <div class="flex items-center gap-3 mb-1">
          <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-purple-600 rounded-2xl flex items-center justify-center shadow-lg pulse-glow">
            <svg class="w-7 h-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
          </div>
          <div>
            <h2 class="text-xl font-bold text-white glow-text">Inventori.ID</h2>
            <p class="text-xs text-blue-300">SuperAdmin Panel</p>
          </div>
        </div>
      </div>

      <nav class="p-4 space-y-2">
        <a href="dashboard.php" class="menu-item active flex items-center gap-3 px-4 py-3 rounded-xl text-white bg-gradient-to-r from-blue-600/20 to-purple-600/20 hover:from-blue-600/30 hover:to-purple-600/30">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
          </svg>
          <span class="font-semibold">Dashboard</span>
        </a>

        <div class="pt-4">
          <p class="text-xs font-bold text-blue-400 uppercase tracking-wider mb-2 px-4">Data Master</p>
          
          <a href="barang/data_barang.php" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-blue-500/10">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
            <span>Data Barang</span>
          </a>

          <a href="vendor/data_vendor.php" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-blue-500/10">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
            <span>Data Vendor</span>
          </a>

          <a href="satuan/data_satuan.php" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-blue-500/10">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
            </svg>
            <span>Data Satuan</span>
          </a>

          <a href="user/data_user.php" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-blue-500/10">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
            <span>Data User</span>
          </a>

          <a href="role/data_role.php" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-blue-500/10">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
            </svg>
            <span>Data Role</span>
          </a>

          <a href="penjualan/data_margin.php" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-blue-500/10">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            <span>Margin Penjualan</span>
          </a>
        </div>

        <div class="pt-4">
          <p class="text-xs font-bold text-blue-400 uppercase tracking-wider mb-2 px-4">Transaksi</p>
          
          <a href="pengadaan/data_pengadaan.php" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-blue-500/10">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
            <span>Data Pengadaan</span>
          </a>

          <a href="penerimaan/data_penerimaan.php" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-blue-500/10">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
            </svg>
            <span>Data Penerimaan</span>
          </a>

          <a href="penjualan_t/data_penjualan.php" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-blue-500/10">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
            <span>Data Penjualan</span>
          </a>

          <a href="retur/data_retur.php" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-blue-500/10">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 15v-1a4 4 0 00-4-4H8m0 0l3 3m-3-3l3-3m9 14V5a2 2 0 00-2-2H6a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z" />
            </svg>
            <span>Data Retur</span>
          </a>

          <a href="stok/transaksi_stok.php" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-blue-500/10">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            <span>Kartu Stok</span>
          </a>
        </div>

        <div class="pt-4 border-t border-blue-500/20 mt-4">
          <a href="logout.php" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl text-red-400 hover:text-red-300 hover:bg-red-500/10">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            <span class="font-semibold">Logout</span>
          </a>
        </div>
      </nav>
    </div>

    <!-- Main Content -->
    <div class="flex-1 ml-72 overflow-auto p-8">
      
      <!-- Header -->
      <header class="neon-card rounded-3xl p-6 mb-8">
        <div class="flex justify-between items-center">
          <div>
            <div class="flex items-center gap-3 mb-2">
              <h1 class="text-4xl font-bold text-white glow-text">Selamat Datang, <?= htmlspecialchars($username); ?>!</h1>
              <span class="floating text-3xl">👋</span>
            </div>
            <p class="text-blue-300 text-lg">Kelola sistem inventori Anda dengan mudah dan efisien</p>
          </div>

          <div class="relative">
            <button id="profileBtn" class="flex items-center gap-4 px-4 py-3 rounded-2xl bg-gradient-to-r from-blue-600/20 to-purple-600/20 hover:from-blue-600/30 hover:to-purple-600/30 border border-blue-500/30 transition group">
              <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-purple-600 rounded-xl flex items-center justify-center shadow-lg pulse-glow">
                <span class="text-white font-bold text-xl"><?= strtoupper(substr($username, 0, 1)); ?></span>
              </div>
              <div class="text-left">
                <div class="text-white font-bold"><?= htmlspecialchars($username); ?></div>
                <div class="text-blue-300 text-sm"><?= htmlspecialchars($role); ?></div>
              </div>
              <svg class="w-5 h-5 text-blue-400 group-hover:text-blue-300 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>

            <div id="profileMenu" class="hidden absolute right-0 mt-3 w-64 neon-card rounded-2xl shadow-2xl overflow-hidden z-50">
              <div class="p-4 bg-gradient-to-r from-blue-600/20 to-purple-600/20 border-b border-blue-500/30">
                <p class="text-xs text-blue-400 font-bold uppercase tracking-wider">System Info</p>
              </div>
              <div class="p-3 space-y-2">
                <div class="flex items-center gap-2 text-sm text-gray-300 px-3 py-2">
                  <div class="w-2 h-2 bg-green-500 rounded-full pulse-glow"></div>
                  Database: Connected
                </div>
                <div class="flex items-center gap-2 text-sm text-gray-300 px-3 py-2">
                  <div class="w-2 h-2 bg-green-500 rounded-full pulse-glow"></div>
                  Status: Active
                </div>
              </div>
              <div class="border-t border-blue-500/30">
                <button id="editBtn" class="w-full text-left px-4 py-3 text-blue-400 hover:text-blue-300 hover:bg-blue-500/10 transition flex items-center gap-2">
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                  </svg>
                  <span class="font-medium">Edit Profile</span>
                </button>
                <a href="logout.php" class="block px-4 py-3 text-red-400 hover:text-red-300 hover:bg-red-500/10 transition flex items-center gap-2">
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                  </svg>
                  <span class="font-medium">Logout</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </header>

      <!-- Stats -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="stat-card neon-card rounded-3xl p-6 relative overflow-hidden">
          <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-blue-500/30 to-transparent rounded-full blur-2xl"></div>
          <div class="relative">
            <div class="flex items-center justify-between mb-4">
              <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-cyan-500 rounded-2xl flex items-center justify-center shadow-lg floating">
                <svg class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
              </div>
              <div class="text-right">
                <div class="text-5xl font-bold text-white glow-text"><?= $totalBarang; ?></div>
              </div>
            </div>
            <h3 class="text-gray-300 font-semibold text-lg mb-1">Total Barang</h3>
            <p class="text-blue-400 text-sm">Item dalam sistem</p>
          </div>
        </div>

        <div class="stat-card neon-card rounded-3xl p-6 relative overflow-hidden">
          <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-purple-500/30 to-transparent rounded-full blur-2xl"></div>
          <div class="relative">
            <div class="flex items-center justify-between mb-4">
              <div class="w-16 h-16 bg-gradient-to-br from-purple-500 to-pink-500 rounded-2xl flex items-center justify-center shadow-lg floating" style="animation-delay: 0.5s;">
                <svg class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
              </div>
              <div class="text-right">
                <div class="text-5xl font-bold text-white glow-text"><?= $totalVendor; ?></div>
              </div>
            </div>
            <h3 class="text-gray-300 font-semibold text-lg mb-1">Total Vendor</h3>
            <p class="text-purple-400 text-sm">Mitra supplier</p>
          </div>
        </div>

        <div class="stat-card neon-card rounded-3xl p-6 relative overflow-hidden">
          <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-cyan-500/30 to-transparent rounded-full blur-2xl"></div>
          <div class="relative">
            <div class="flex items-center justify-between mb-4">
              <div class="w-16 h-16 bg-gradient-to-br from-cyan-500 to-blue-500 rounded-2xl flex items-center justify-center shadow-lg floating" style="animation-delay: 1s;">
                <svg class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                </svg>
              </div>
              <div class="text-right">
                <div class="text-5xl font-bold text-white glow-text"><?= $totalPenjualan; ?></div>
              </div>
            </div>
            <h3 class="text-gray-300 font-semibold text-lg mb-1">Total Penjualan</h3>
            <p class="text-cyan-400 text-sm">Transaksi berhasil</p>
          </div>
        </div>
      </div>

      <!-- Menu Utama -->
      <div class="mb-8">
        <h2 class="text-3xl font-bold text-white glow-text mb-6">Menu Utama</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          
          <a href="barang/data_barang.php" class="neon-card rounded-3xl p-6 hover:scale-105 transition-all group">
            <div class="flex items-start gap-4">
              <div class="w-14 h-14 bg-gradient-to-br from-blue-500/20 to-cyan-500/20 border border-blue-500/30 rounded-2xl flex items-center justify-center group-hover:scale-110 transition">
                <svg class="w-7 h-7 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
              </div>
              <div class="flex-1">
                <h3 class="text-xl font-bold text-white mb-2 group-hover:text-blue-400 transition">Kelola Barang</h3>
                <p class="text-gray-400 text-sm">Tambah, edit, dan hapus data barang dalam sistem</p>
              </div>
              <svg class="w-6 h-6 text-gray-500 group-hover:text-blue-400 group-hover:translate-x-2 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
              </svg>
            </div>
          </a>

          <a href="vendor/data_vendor.php" class="neon-card rounded-3xl p-6 hover:scale-105 transition-all group">
            <div class="flex items-start gap-4">
              <div class="w-14 h-14 bg-gradient-to-br from-purple-500/20 to-pink-500/20 border border-purple-500/30 rounded-2xl flex items-center justify-center group-hover:scale-110 transition">
                <svg class="w-7 h-7 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
              </div>
              <div class="flex-1">
                <h3 class="text-xl font-bold text-white mb-2 group-hover:text-purple-400 transition">Kelola Vendor</h3>
                <p class="text-gray-400 text-sm">Manajemen data vendor dan supplier</p>
              </div>
              <svg class="w-6 h-6 text-gray-500 group-hover:text-purple-400 group-hover:translate-x-2 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
              </svg>
            </div>
          </a>

          <a href="penjualan_t/data_penjualan.php" class="neon-card rounded-3xl p-6 hover:scale-105 transition-all group">
            <div class="flex items-start gap-4">
              <div class="w-14 h-14 bg-gradient-to-br from-cyan-500/20 to-blue-500/20 border border-cyan-500/30 rounded-2xl flex items-center justify-center group-hover:scale-110 transition">
                <svg class="w-7 h-7 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
              </div>
              <div class="flex-1">
                <h3 class="text-xl font-bold text-white mb-2 group-hover:text-cyan-400 transition">Data Penjualan</h3>
                <p class="text-gray-400 text-sm">Input dan lihat data penjualan</p>
              </div>
              <svg class="w-6 h-6 text-gray-500 group-hover:text-cyan-400 group-hover:translate-x-2 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
              </svg>
            </div>
          </a>

          <a href="stok/kartu_stok.php" class="neon-card rounded-3xl p-6 hover:scale-105 transition-all group">
            <div class="flex items-start gap-4">
              <div class="w-14 h-14 bg-gradient-to-br from-indigo-500/20 to-purple-500/20 border border-indigo-500/30 rounded-2xl flex items-center justify-center group-hover:scale-110 transition">
                <svg class="w-7 h-7 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
              </div>
              <div class="flex-1">
                <h3 class="text-xl font-bold text-white mb-2 group-hover:text-indigo-400 transition">Kartu Stok</h3>
                <p class="text-gray-400 text-sm">Monitor stok barang real-time</p>
              </div>
              <svg class="w-6 h-6 text-gray-500 group-hover:text-indigo-400 group-hover:translate-x-2 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
              </svg>
            </div>
          </a>
        </div>
      </div>

      <!-- Stok Menipis & Aktivitas -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        

        <!-- Aktivitas Terbaru -->
        <div class="neon-card rounded-3xl p-6">
          <div class="flex items-center justify-between mb-6">
            <h3 class="text-2xl font-bold text-white glow-text">Aktivitas Terbaru 📋</h3>
            <div class="w-10 h-10 bg-blue-500/20 border border-blue-500/30 rounded-xl flex items-center justify-center">
              <svg class="w-5 h-5 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
          </div>

          <div class="space-y-3">
            <?php foreach ($recentActivities as $activity): ?>
              <div class="bg-gradient-to-r from-blue-500/10 to-purple-500/10 border border-blue-500/20 rounded-2xl p-4 hover:border-blue-500/40 transition group">
                <div class="flex items-center gap-4">
                  <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-purple-600 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition">
                    <span class="text-white font-bold text-sm"><?= $activity['time']; ?></span>
                  </div>
                  <div class="flex-1">
                    <div class="font-semibold text-white mb-1"><?= htmlspecialchars($activity['activity']); ?></div>
                    <div class="text-xs text-gray-400 flex items-center gap-1">
                      <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                      </svg>
                      oleh <span class="font-medium text-blue-400"><?= htmlspecialchars($activity['user']); ?></span>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- Modal Edit Profile -->
  <div id="modalProfile" class="hidden fixed inset-0 bg-black/80 backdrop-blur-md flex justify-center items-center z-50 p-4">
    <div class="neon-card rounded-3xl w-full max-w-md p-8 transform transition-all">
      <div class="flex items-center gap-3 mb-6">
        <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-purple-600 rounded-2xl flex items-center justify-center pulse-glow">
          <svg class="w-7 h-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
          </svg>
        </div>
        <h2 class="text-3xl font-bold text-white glow-text">Edit Profile</h2>
      </div>

      <form method="POST" action="" class="space-y-6">
        <div>
          <label class="block text-sm font-bold text-gray-300 mb-2">Username</label>
          <input type="text" name="username" value="<?= htmlspecialchars($username); ?>" required 
            class="w-full bg-gray-800/50 border border-blue-500/30 rounded-xl px-4 py-3 text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
        </div>

        <div>
          <label class="block text-sm font-bold text-gray-300 mb-2">Password Baru</label>
          <input type="password" name="password" placeholder="Kosongkan jika tidak diubah"
            class="w-full bg-gray-800/50 border border-blue-500/30 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
          <p class="text-xs text-gray-400 mt-2">* Kosongkan jika tidak ingin mengubah password</p>
        </div>

        <div class="flex gap-3 pt-4 border-t border-blue-500/20">
          <button type="button" id="cancelBtn" 
            class="flex-1 px-6 py-3 bg-gray-700/50 hover:bg-gray-700 border border-gray-600/50 rounded-xl font-semibold text-gray-300 transition">
            Batal
          </button>
          <button type="submit" name="updateProfile" 
            class="flex-1 px-6 py-3 bg-gradient-to-r from-blue-500 to-purple-600 hover:from-blue-600 hover:to-purple-700 rounded-xl font-semibold text-white shadow-lg hover:shadow-xl transition pulse-glow">
            Simpan
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    // Modal Profile
    const modal = document.getElementById("modalProfile");
    const editBtn = document.getElementById("editBtn");
    const cancelBtn = document.getElementById("cancelBtn");
    
    editBtn.addEventListener("click", () => modal.classList.remove("hidden"));
    cancelBtn.addEventListener("click", () => modal.classList.add("hidden"));

    // Profile Dropdown
    const profileBtn = document.getElementById('profileBtn');
    const profileMenu = document.getElementById('profileMenu');
    
    profileBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      profileMenu.classList.toggle('hidden');
    });
    
    window.addEventListener('click', (e) => {
      if (!profileBtn.contains(e.target) && !profileMenu.contains(e.target)) {
        profileMenu.classList.add('hidden');
      }
    });

    // Close modal on outside click
    modal.addEventListener('click', (e) => {
      if (e.target === modal) modal.classList.add("hidden");
    });
  </script>
</body>
</html>