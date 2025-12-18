<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();
$user_id = 1;

// Catat aktivitas
logAktivitas($conn, $user_id, 'Melihat kartu stok');

// Filter
$filter_barang = isset($_GET['idbarang']) ? intval($_GET['idbarang']) : 0;
$filter_transaksi = isset($_GET['jenis_transaksi']) ? $_GET['jenis_transaksi'] : '';

// Query kartu stok dengan join ke tabel barang dan satuan
$query = "
    SELECT 
        k.idkartu_stok,
        k.jenis_transaksi,
        k.masuk,
        k.keluar,
        k.stock,
        k.created_at,
        k.idtransaksi,
        b.nama AS nama_barang,
        b.jenis AS jenis_barang,
        s.nama_satuan AS satuan,
        b.idbarang
    FROM kartu_stok k
    JOIN barang b ON k.idbarang = b.idbarang
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE 1=1
";

// Apply filters
if ($filter_barang > 0) {
    $query .= " AND b.idbarang = $filter_barang";
}

if ($filter_transaksi != '') {
    $query .= " AND k.jenis_transaksi = '$filter_transaksi'";
}

$query .= " ORDER BY k.created_at DESC, k.idkartu_stok DESC LIMIT 100";

$result = $conn->query($query);

// Ambil daftar barang untuk filter
$barang_list = $conn->query("SELECT idbarang, nama, jenis FROM barang ORDER BY nama ASC");

// Hitung total per jenis transaksi
$count_all = $conn->query("SELECT COUNT(*) as total FROM kartu_stok")->fetch_assoc()['total'];
$count_masuk = $conn->query("SELECT COUNT(*) as total FROM kartu_stok WHERE jenis_transaksi = 'M'")->fetch_assoc()['total'];
$count_keluar = $conn->query("SELECT COUNT(*) as total FROM kartu_stok WHERE jenis_transaksi = 'K'")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Stok - Inventori.ID</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter">

<div class="max-w-7xl mx-auto mt-10 bg-white p-6 rounded-2xl shadow-md border border-blue-100">

    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div class="flex items-center space-x-3">
            <a href="../dashboard.php" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium flex items-center space-x-1 transition">
                <span>⬅️</span> <span>Kembali ke Dashboard</span>
            </a>
            <h2 class="text-2xl font-bold text-blue-800">📊 Kartu Stok</h2>
        </div>
    </div>

    <!-- Info Box -->
    <div class="mb-6 bg-indigo-50 border-l-4 border-indigo-500 p-3 rounded text-sm">
        <p class="font-semibold text-indigo-800">ℹ️ Informasi Kartu Stok:</p>
        <ul class="text-indigo-700 mt-1 space-y-1 ml-4 list-disc">
            <li><strong>Masuk:</strong> Transaksi dari penerimaan barang (+)</li>
            <li><strong>Keluar:</strong> Transaksi dari penjualan barang (-)</li>
            <li><strong>Stock:</strong> Saldo stok setelah transaksi (dihitung otomatis)</li>
            <li class="text-indigo-600 font-semibold">Data diurutkan dari transaksi terbaru, maksimal 100 data</li>
        </ul>
    </div>

    <!-- Filter Quick Stats -->
    <div class="mb-6 bg-gradient-to-r from-blue-50 to-indigo-50 p-4 rounded-xl border border-blue-200">
        <p class="font-semibold text-blue-900 mb-3">📈 Statistik Transaksi:</p>
        <div class="grid grid-cols-3 gap-4">
            <div class="bg-white p-3 rounded-lg border border-gray-200 text-center">
                <div class="text-2xl font-bold text-blue-600"><?= number_format($count_all) ?></div>
                <div class="text-xs text-gray-600 mt-1">Total Transaksi</div>
            </div>
            <div class="bg-white p-3 rounded-lg border border-green-200 text-center">
                <div class="text-2xl font-bold text-green-600"><?= number_format($count_masuk) ?></div>
                <div class="text-xs text-gray-600 mt-1">Transaksi Masuk</div>
            </div>
            <div class="bg-white p-3 rounded-lg border border-red-200 text-center">
                <div class="text-2xl font-bold text-red-600"><?= number_format($count_keluar) ?></div>
                <div class="text-xs text-gray-600 mt-1">Transaksi Keluar</div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="bg-blue-50 p-4 rounded-lg mb-6">
        <h3 class="font-semibold text-blue-800 mb-3">🔍 Filter Data</h3>
        <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            
            <!-- Filter by Barang -->
            <div>
                <label class="block text-sm font-medium mb-1">Filter by Barang</label>
                <select name="idbarang" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="0">-- Semua Barang --</option>
                    <?php 
                    $barang_list->data_seek(0);
                    while ($b = $barang_list->fetch_assoc()): 
                    ?>
                        <option value="<?= $b['idbarang']; ?>" <?= $filter_barang == $b['idbarang'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($b['nama']); ?> - <?= htmlspecialchars($b['jenis']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- Filter by Jenis Transaksi -->
            <div>
                <label class="block text-sm font-medium mb-1">Filter by Jenis Transaksi</label>
                <select name="jenis_transaksi" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">-- Semua Transaksi --</option>
                    <option value="M" <?= $filter_transaksi == 'M' ? 'selected' : ''; ?>>Masuk</option>
                    <option value="K" <?= $filter_transaksi == 'K' ? 'selected' : ''; ?>>Keluar</option>
                </select>
            </div>

            <!-- Buttons -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 px-6 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600 transition font-medium">
                    🔍 Filter
                </button>
                <a href="?" class="px-6 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition font-medium">
                    ✖ Reset
                </a>
            </div>
        </form>
        
        <?php if ($filter_barang > 0 || $filter_transaksi != ''): ?>
        <div class="mt-3 text-sm text-blue-700">
            <span class="font-semibold">Filter Aktif:</span> 
            <?php if ($filter_barang > 0): ?>
                <span class="px-2 py-1 bg-blue-200 rounded text-xs">Barang ID: <?= $filter_barang ?></span>
            <?php endif; ?>
            <?php if ($filter_transaksi != ''): ?>
                <span class="px-2 py-1 bg-blue-200 rounded text-xs">
                    <?= $filter_transaksi == 'M' ? '📥 Masuk' : '📤 Keluar' ?>
                </span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Table Section -->
    <div class="overflow-x-auto">
        <table class="w-full text-left border border-gray-200 rounded-lg text-sm">
            <thead class="bg-blue-100 text-blue-900">
                <tr>
                    <th class="p-3">ID</th>
                    <th class="p-3">JENIS TRANSAKSI</th>
                    <th class="p-3 text-center">MASUK</th>
                    <th class="p-3 text-center">KELUAR</th>
                    <th class="p-3 text-center">STOCK</th>
                    <th class="p-3">CREATED AT</th>
                    <th class="p-3">NAMA BARANG</th>
                    <th class="p-3">JENIS BARANG</th>
                    <th class="p-3">SATUAN</th>
                    <th class="p-3 text-center">ID TRANSAKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr class="border-t hover:bg-gray-50 transition">
                        <!-- ID -->
                        <td class="p-3 font-medium text-blue-800">
                            #<?= $row['idkartu_stok']; ?>
                        </td>
                        
                        <!-- JENIS TRANSAKSI -->
                        <td class="p-3">
                            <?php if ($row['jenis_transaksi'] == 'M'): ?>
                                <span class="px-3 py-1 text-xs font-semibold text-green-800 bg-green-100 rounded-full">
                                    📥 Masuk
                                </span>
                            <?php else: ?>
                                <span class="px-3 py-1 text-xs font-semibold text-red-800 bg-red-100 rounded-full">
                                    📤 Keluar
                                </span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- MASUK -->
                        <td class="p-3 text-center">
                            <?php if ($row['masuk'] > 0): ?>
                                <span class="text-sm font-semibold text-green-600">
                                    +<?= number_format($row['masuk']); ?>
                                </span>
                            <?php else: ?>
                                <span class="text-sm text-gray-400">-</span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- KELUAR -->
                        <td class="p-3 text-center">
                            <?php if ($row['keluar'] > 0): ?>
                                <span class="text-sm font-semibold text-red-600">
                                    -<?= number_format($row['keluar']); ?>
                                </span>
                            <?php else: ?>
                                <span class="text-sm text-gray-400">-</span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- STOCK -->
                        <td class="p-3 text-center">
                            <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded font-bold text-sm">
                                <?= number_format($row['stock']); ?>
                            </span>
                        </td>
                        
                        <!-- CREATED AT -->
                        <td class="p-3">
                            <div class="font-medium"><?= date('d M Y', strtotime($row['created_at'])); ?></div>
                            <div class="text-xs text-gray-500"><?= date('H:i:s', strtotime($row['created_at'])); ?></div>
                        </td>
                        
                        <!-- NAMA BARANG -->
                        <td class="p-3 font-medium">
                            <?= htmlspecialchars($row['nama_barang']); ?>
                        </td>
                        
                        <!-- JENIS BARANG -->
                        <td class="p-3 text-gray-600">
                            <?= htmlspecialchars($row['jenis_barang']); ?>
                        </td>
                        
                        <!-- SATUAN -->
                        <td class="p-3 text-gray-600">
                            <?= htmlspecialchars($row['satuan'] ?? '-'); ?>
                        </td>
                        
                        <!-- ID TRANSAKSI -->
                        <td class="p-3 text-center text-gray-600">
                            <span class="px-2 py-1 bg-gray-100 rounded text-xs">#<?= $row['idtransaksi']; ?></span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="text-center text-gray-500 py-8">
                            <div class="flex flex-col items-center">
                                <span class="text-4xl mb-2">📦</span>
                                <p class="text-lg font-medium">Tidak ada data kartu stok</p>
                                <p class="text-sm text-gray-400 mt-1">Data akan muncul setelah ada transaksi penerimaan atau penjualan</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Footer Info -->
    <?php if ($result->num_rows > 0): ?>
    <div class="mt-4 px-4 py-3 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-600 flex justify-between items-center">
        <span>📄 Menampilkan <strong><?= $result->num_rows; ?></strong> data terakhir</span>
        <span class="text-xs text-gray-500">Maksimal 100 transaksi terbaru</span>
    </div>
    <?php endif; ?>

    <!-- Legend -->
    <div class="mt-4 p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg border border-blue-200">
        <p class="font-semibold mb-3 text-blue-900">📋 Penjelasan Kolom:</p>
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-white p-3 rounded-lg border border-green-200">
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2 py-1 bg-green-200 text-green-800 rounded font-semibold text-xs">📥 Masuk</span>
                </div>
                <p class="text-xs text-gray-600 mt-2">Barang masuk dari penerimaan, stok bertambah (+)</p>
            </div>
            <div class="bg-white p-3 rounded-lg border border-red-200">
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2 py-1 bg-red-200 text-red-800 rounded font-semibold text-xs">📤 Keluar</span>
                </div>
                <p class="text-xs text-gray-600 mt-2">Barang keluar dari penjualan, stok berkurang (-)</p>
            </div>
        </div>
        <div class="mt-3 bg-white p-3 rounded-lg border border-blue-200">
            <p class="text-xs text-gray-700">
                <strong>Stock:</strong> Menampilkan saldo stok <strong>setelah transaksi</strong> dilakukan. 
                Sistem menghitung otomatis: Stock Sebelumnya + Masuk - Keluar = Stock Saat Ini
            </p>
        </div>
    </div>

</div>

</body>
</html>
<?php $conn->close();