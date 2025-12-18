<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";
$db = new DBConnection();
$conn = $db->get();

// --- SET USER LOGIN (sementara hardcode id 1) ---
$user_id = 1;

// --- PROSES TOGGLE STATUS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    $idmargin = $_POST['idmargin'];
    $current_status = $_POST['current_status'];
    $new_status = $current_status == 1 ? 0 : 1;
    
    $stmt = $conn->prepare("UPDATE margin_penjualan SET status = ? WHERE idmargin_penjualan = ?");
    $stmt->bind_param("ii", $new_status, $idmargin);
    
    if ($stmt->execute()) {
        $status_text = $new_status == 1 ? 'mengaktifkan' : 'menonaktifkan';
        logAktivitas($conn, $user_id, "Berhasil $status_text margin penjualan ID: $idmargin");
        $redirect_url = $_SERVER['PHP_SELF'] . "?mode=" . ($_GET['mode'] ?? 'all') . "&status_filter=" . ($_GET['status_filter'] ?? 'all') . "&success=1";
        header("Location: $redirect_url");
        exit;
    }
}

// --- MODE BERDASARKAN DROPDOWN ---
$mode = $_GET['mode'] ?? 'all';
$status_filter = $_GET['status_filter'] ?? 'all';

$view = match($mode) {
    'harian' => 'view_margin_harian',
    'mingguan' => 'view_margin_mingguan',
    'bulanan' => 'view_margin_bulanan',
    'tahunan' => 'view_margin_tahunan',
    default => 'view_margin_all'
};

// --- Catat aktivitas otomatis ---
logAktivitas($conn, $user_id, "Melihat data margin penjualan ($mode)");

// --- Ambil data tabel utama dengan filter status ---
$query = "
    SELECT 
        v.*,
        mp.status
    FROM $view v
    LEFT JOIN margin_penjualan mp ON v.idmargin_penjualan = mp.idmargin_penjualan
";

// Tambahkan filter status
if ($status_filter === 'aktif') {
    $query .= " WHERE mp.status = 1";
} elseif ($status_filter === 'nonaktif') {
    $query .= " WHERE mp.status = 0";
}

$query .= " ORDER BY v.tanggal DESC";

$result = $conn->query($query);

// --- Total Margin dengan filter status ---
$totalMarginQuery = "SELECT SUM(v.persen * 1000) AS total_margin FROM $view v LEFT JOIN margin_penjualan mp ON v.idmargin_penjualan = mp.idmargin_penjualan";
if ($status_filter === 'aktif') {
    $totalMarginQuery .= " WHERE mp.status = 1";
} elseif ($status_filter === 'nonaktif') {
    $totalMarginQuery .= " WHERE mp.status = 0";
}
$totalMargin = $conn->query($totalMarginQuery)->fetch_assoc()['total_margin'] ?? 0;

// --- Data grafik dengan filter status ---
$chartQuery = "
    SELECT DATE(v.tanggal) AS periode, SUM(v.persen * 1000) AS total
    FROM $view v
    LEFT JOIN margin_penjualan mp ON v.idmargin_penjualan = mp.idmargin_penjualan
";
if ($status_filter === 'aktif') {
    $chartQuery .= " WHERE mp.status = 1";
} elseif ($status_filter === 'nonaktif') {
    $chartQuery .= " WHERE mp.status = 0";
}
$chartQuery .= " GROUP BY DATE(v.tanggal) ORDER BY DATE(v.tanggal)";
$chartData = $conn->query($chartQuery)->fetch_all(MYSQLI_ASSOC);

// --- Hitung statistik ---
$countAktif = $conn->query("SELECT COUNT(*) as total FROM $view v LEFT JOIN margin_penjualan mp ON v.idmargin_penjualan = mp.idmargin_penjualan WHERE mp.status = 1")->fetch_assoc()['total'];
$countNonaktif = $conn->query("SELECT COUNT(*) as total FROM $view v LEFT JOIN margin_penjualan mp ON v.idmargin_penjualan = mp.idmargin_penjualan WHERE mp.status = 0")->fetch_assoc()['total'];
$countTotal = $countAktif + $countNonaktif;
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Margin Penjualan - Inventori.ID</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50 font-inter">
  <div class="max-w-7xl mx-auto mt-10 bg-white p-6 rounded-2xl shadow-md border border-blue-100">

    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div class="flex items-center space-x-3">
        <a href="../dashboard.php" 
           class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium flex items-center space-x-1 transition">
          <span>⬅️</span> <span>Kembali ke Dashboard</span>
        </a>
        <h2 class="text-2xl font-bold text-blue-800">📊 Margin Penjualan</h2>
      </div>
      <div class="flex items-center space-x-3">
        <div class="flex items-center space-x-2">
          <label for="statusFilter" class="text-sm text-gray-600">Status:</label>
          <select id="statusFilter" class="border border-blue-300 rounded-lg p-2 text-sm text-blue-800 bg-white">
            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>Semua</option>
            <option value="aktif" <?= $status_filter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= $status_filter === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
          </select>
        </div>
        <div class="flex items-center space-x-2">
          <label for="modeSwitch" class="text-sm text-gray-600">Periode:</label>
          <select id="modeSwitch" class="border border-blue-300 rounded-lg p-2 text-sm text-blue-800 bg-white">
            <option value="harian" <?= $mode === 'harian' ? 'selected' : '' ?>>Harian</option>
            <option value="mingguan" <?= $mode === 'mingguan' ? 'selected' : '' ?>>Mingguan</option>
            <option value="bulanan" <?= $mode === 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
            <option value="tahunan" <?= $mode === 'tahunan' ? 'selected' : '' ?>>Tahunan</option>
            <option value="all" <?= $mode === 'all' ? 'selected' : '' ?>>Semua</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Notifikasi Success -->
    <?php if (isset($_GET['success'])): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-center">
      <span class="mr-2">✅</span>
      <span>Status margin berhasil diubah!</span>
    </div>
    <?php endif; ?>

    <!-- JS Filter -->
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        const modeSwitch = document.getElementById('modeSwitch');
        const statusFilter = document.getElementById('statusFilter');
        
        function updateURL() {
          const mode = modeSwitch.value;
          const status = statusFilter.value;
          window.location.href = '?mode=' + mode + '&status_filter=' + status;
        }
        
        modeSwitch.addEventListener('change', updateURL);
        statusFilter.addEventListener('change', updateURL);
      });
    </script>

    <!-- Statistik Cards -->
    <div class="grid grid-cols-3 gap-4 mb-6">
      <div class="bg-gradient-to-br from-blue-50 to-blue-100 border border-blue-200 p-4 rounded-xl">
        <div class="text-blue-600 text-sm font-medium mb-1">Total Semua</div>
        <div class="text-blue-900 text-2xl font-bold"><?= $countTotal; ?></div>
        <div class="text-blue-500 text-xs mt-1">Data margin</div>
      </div>
      <div class="bg-gradient-to-br from-green-50 to-green-100 border border-green-200 p-4 rounded-xl">
        <div class="text-green-600 text-sm font-medium mb-1">Status Aktif</div>
        <div class="text-green-900 text-2xl font-bold"><?= $countAktif; ?></div>
        <div class="text-green-500 text-xs mt-1"><?= $countTotal > 0 ? round(($countAktif/$countTotal)*100, 1) : 0; ?>% dari total</div>
      </div>
      <div class="bg-gradient-to-br from-red-50 to-red-100 border border-red-200 p-4 rounded-xl">
        <div class="text-red-600 text-sm font-medium mb-1">Status Nonaktif</div>
        <div class="text-red-900 text-2xl font-bold"><?= $countNonaktif; ?></div>
        <div class="text-red-500 text-xs mt-1"><?= $countTotal > 0 ? round(($countNonaktif/$countTotal)*100, 1) : 0; ?>% dari total</div>
      </div>
    </div>

    <!-- Total Margin -->
    <div class="bg-blue-50 border border-blue-200 p-4 rounded-xl mb-6 flex justify-between items-center">
      <div>
        <span class="text-blue-900 font-semibold text-lg">Total Margin <?= ucfirst($mode); ?></span>
        <span class="text-blue-600 text-sm ml-2">
          (<?= $status_filter === 'all' ? 'Semua Status' : ($status_filter === 'aktif' ? 'Hanya Aktif' : 'Hanya Nonaktif'); ?>)
        </span>
      </div>
      <span class="text-blue-700 font-bold text-xl">Rp<?= number_format($totalMargin, 0, ',', '.'); ?></span>
    </div>

    <!-- Chart -->
    <div class="bg-white border border-blue-100 rounded-2xl p-6 mb-8">
      <h3 class="text-lg font-semibold text-blue-800 mb-4">📈 Grafik Margin Penjualan</h3>
      <canvas id="marginChart" height="100"></canvas>
    </div>

    <!-- Tabel Margin -->
    <div class="overflow-x-auto">
      <table class="w-full text-left border border-gray-200 rounded-lg">
        <thead class="bg-blue-100 text-blue-900">
          <tr>
            <th class="p-3">ID Margin</th>
            <th class="p-3">Tanggal</th>
            <th class="p-3">Persen</th>
            <th class="p-3">Status</th>
            <th class="p-3">Total Margin</th>
            <th class="p-3">User</th>
            <th class="p-3 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          if ($result->num_rows > 0):
            while($row = $result->fetch_assoc()): 
          ?>
          <tr class="border-t hover:bg-blue-50 transition">
            <td class="p-3"><?= $row['idmargin_penjualan']; ?></td>
            <td class="p-3"><?= date('d M Y', strtotime($row['tanggal'])); ?></td>
            <td class="p-3"><?= number_format($row['persen'], 1, ',', '.'); ?>%</td>
            <td class="p-3">
              <?= $row['status'] == 1
                ? '<span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm font-semibold">Aktif</span>'
                : '<span class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-sm font-semibold">Nonaktif</span>'; ?>
            </td>
            <td class="p-3 text-blue-700 font-bold">Rp<?= number_format(($row['persen'] ?? 0) * 1000, 0, ',', '.'); ?></td>
            <td class="p-3"><?= htmlspecialchars($row['iduser']); ?></td>
            <td class="p-3 text-center">
              <!-- Tombol Nonaktifkan/Aktifkan -->
              <form method="POST" class="inline-block" onsubmit="return confirm('Yakin ingin <?= $row['status'] == 1 ? 'menonaktifkan' : 'mengaktifkan'; ?> margin ini?');">
                <input type="hidden" name="idmargin" value="<?= $row['idmargin_penjualan']; ?>">
                <input type="hidden" name="current_status" value="<?= $row['status']; ?>">
                <button 
                  type="submit" 
                  name="toggle_status" 
                  class="<?= $row['status'] == 1 ? 'bg-gray-500 hover:bg-gray-600' : 'bg-green-500 hover:bg-green-600'; ?> text-white font-semibold px-4 py-1.5 rounded-lg text-sm transition">
                  <?= $row['status'] == 1 ? 'Nonaktifkan' : 'Aktifkan'; ?>
                </button>
              </form>
              
              <!-- Tombol Edit -->
              <button class="bg-yellow-400 hover:bg-yellow-500 text-white font-semibold px-4 py-1.5 rounded-lg text-sm transition ml-1">
                Edit
              </button>
              
              <!-- Tombol Hapus -->
              <button class="bg-red-500 hover:bg-red-600 text-white font-semibold px-4 py-1.5 rounded-lg text-sm transition ml-1">
                Hapus
              </button>
            </td>
          </tr>
          <?php 
            endwhile;
          else:
          ?>
          <tr>
            <td colspan="7" class="p-8 text-center text-gray-500">
              <div class="text-4xl mb-2">📭</div>
              <div>Tidak ada data margin dengan filter yang dipilih</div>
            </td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Chart.js -->
  <script>
    const chartLabels = <?= json_encode(array_column($chartData, 'periode')); ?>;
    const chartValues = <?= json_encode(array_column($chartData, 'total')); ?>;

    new Chart(document.getElementById('marginChart'), {
      type: 'line',
      data: {
        labels: chartLabels,
        datasets: [{
          label: 'Margin Penjualan (Rp)',
          data: chartValues,
          borderColor: '#3B82F6',
          backgroundColor: 'rgba(59,130,246,0.2)',
          fill: true,
          tension: 0.3,
          pointRadius: 4,
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        scales: {
          y: { 
            beginAtZero: true, 
            ticks: { 
              callback: v => 'Rp' + v.toLocaleString('id-ID') 
            } 
          },
          x: { 
            title: { 
              display: true, 
              text: 'Tanggal' 
            } 
          }
        },
        plugins: { 
          legend: { 
            position: 'bottom' 
          },
          tooltip: {
            callbacks: {
              label: function(context) {
                return 'Total: Rp' + context.parsed.y.toLocaleString('id-ID');
              }
            }
          }
        }
      }
    });
  </script>

</body>
</html>