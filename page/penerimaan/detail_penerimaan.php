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

// === Validasi ID ===
if (!isset($_GET['idpenerimaan'])) {
    echo "<script>alert('ID penerimaan tidak ditemukan.'); window.location='data_penerimaan.php';</script>";
    exit;
}

$idpenerimaan = intval($_GET['idpenerimaan']);

// === Check View Mode ===
$view_mode = isset($_GET['view']) && $_GET['view'] === 'true';

// === Ambil Data Header Penerimaan ===
$stmt = $conn->prepare("
    SELECT p.idpenerimaan,
           p.created_at,
           p.status,
           p.idpengadaan,
           u.username,
           v.nama_vendor,
           pg.total_nilai,
           pg.status AS pengadaan_status,
           (SELECT COALESCE(SUM(jumlah), 0) FROM detail_pengadaan WHERE idpengadaan = pg.idpengadaan) AS total_qty_pengadaan,
           (SELECT COALESCE(SUM(jumlah_terima), 0) FROM detail_penerimaan dp2 
            JOIN penerimaan p2 ON dp2.idpenerimaan = p2.idpenerimaan 
            WHERE p2.idpengadaan = pg.idpengadaan) AS total_qty_diterima
    FROM penerimaan p
    JOIN pengadaan pg ON p.idpengadaan = pg.idpengadaan
    JOIN vendor v ON pg.vendor_idvendor = v.idvendor
    JOIN user u ON p.iduser = u.iduser
    WHERE p.idpenerimaan = ?
");
$stmt->bind_param("i", $idpenerimaan);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('Data tidak ditemukan.'); window.location='data_penerimaan.php';</script>";
    exit;
}

$header = $result->fetch_assoc();
$pengadaan_id = $header['idpengadaan'];

logAktivitas($conn, $user_id, "Melihat detail penerimaan ID $idpenerimaan");

// =====================================================
// ===== Fungsi Helper untuk Qty =====
// =====================================================
function getQtyPengadaan($conn, $pengadaan_id, $produk_id)
{
    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(jumlah), 0) AS jml
        FROM detail_pengadaan
        WHERE idpengadaan = ? AND idbarang = ?
    ");
    $stmt->bind_param("ii", $pengadaan_id, $produk_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['jml'];
}

function getQtyDiterima($conn, $pengadaan_id, $produk_id)
{
    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(dp.jumlah_terima), 0) AS jml
        FROM detail_penerimaan dp
        JOIN penerimaan p ON dp.idpenerimaan = p.idpenerimaan
        WHERE p.idpengadaan = ? AND dp.barang_idbarang = ?
    ");
    $stmt->bind_param("ii", $pengadaan_id, $produk_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['jml'];
}

// =====================================================
// =============== PROSES TAMBAH ITEM ===================
// =====================================================
if (isset($_POST['tambah_item']) && !$view_mode) {
    $produk_id = intval($_POST['produk_idproduk']);
    $qty = intval($_POST['qty']);
    $harga = floatval($_POST['harga']);

    // Validasi input
    if ($produk_id <= 0 || $qty <= 0 || $harga < 0) {
        echo "<script>alert('Data tidak valid!'); history.back();</script>";
        exit;
    }

    // Ambil qty pengadaan dan sudah diterima
    $qty_pengadaan = getQtyPengadaan($conn, $pengadaan_id, $produk_id);
    $qty_diterima = getQtyDiterima($conn, $pengadaan_id, $produk_id);
    $qty_sisa = $qty_pengadaan - $qty_diterima;

    // Validasi qty tidak melebihi sisa
    if ($qty > $qty_sisa) {
        echo "<script>alert('Qty melebihi jumlah pengadaan!\\nDipesan: $qty_pengadaan\\nSudah diterima: $qty_diterima\\nSisa: $qty_sisa'); history.back();</script>";
        exit;
    }

    $sub_total = $qty * $harga;

    // Insert detail penerimaan (trigger akan update status otomatis)
    $stmt = $conn->prepare("
        INSERT INTO detail_penerimaan (idpenerimaan, barang_idbarang, jumlah_terima, harga_satuan_terima, sub_total_terima)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("iiidd", $idpenerimaan, $produk_id, $qty, $harga, $sub_total);

    if ($stmt->execute()) {
        logAktivitas($conn, $user_id, "Menambah item pada penerimaan ID $idpenerimaan (Barang ID: $produk_id, Qty: $qty)");
        echo "<script>alert('Item berhasil ditambahkan!\\nStatus akan diupdate otomatis oleh sistem.'); window.location='detail_penerimaan.php?idpenerimaan=$idpenerimaan';</script>";
    } else {
        echo "<script>alert('Gagal menambahkan item: " . $conn->error . "'); history.back();</script>";
    }
    exit;
}

// =====================================================
// ================= PROSES HAPUS ITEM =================
// =====================================================
if (isset($_GET['hapus']) && !$view_mode) {
    $hapus = intval($_GET['hapus']);

    // Cek apakah detail ada
    $stmt = $conn->prepare("SELECT iddetail_penerimaan FROM detail_penerimaan WHERE iddetail_penerimaan = ?");
    $stmt->bind_param("i", $hapus);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows === 0) {
        echo "<script>alert('Data tidak ditemukan!'); history.back();</script>";
        exit;
    }

    // Hapus detail (trigger akan update status otomatis)
    $stmt = $conn->prepare("DELETE FROM detail_penerimaan WHERE iddetail_penerimaan = ?");
    $stmt->bind_param("i", $hapus);

    if ($stmt->execute()) {
        logAktivitas($conn, $user_id, "Menghapus item ID $hapus dari penerimaan ID $idpenerimaan");
        echo "<script>alert('Item berhasil dihapus!\\nStatus akan diupdate otomatis oleh sistem.'); window.location='detail_penerimaan.php?idpenerimaan=$idpenerimaan';</script>";
    } else {
        echo "<script>alert('Gagal menghapus item: " . $conn->error . "'); history.back();</script>";
    }
    exit;
}

// =====================================================
// ========== AMBIL DATA QTY PER BARANG ================
// =====================================================
$stmt = $conn->prepare("
    SELECT 
        b.idbarang,
        b.nama,
        COALESCE(SUM(dp.jumlah), 0) AS qty_pengadaan,
        COALESCE((
            SELECT SUM(dpr.jumlah_terima) 
            FROM detail_penerimaan dpr 
            JOIN penerimaan pr ON dpr.idpenerimaan = pr.idpenerimaan
            WHERE dpr.barang_idbarang = b.idbarang 
            AND pr.idpengadaan = ?
        ), 0) AS qty_diterima
    FROM barang b
    JOIN detail_pengadaan dp ON b.idbarang = dp.idbarang
    WHERE dp.idpengadaan = ?
    GROUP BY b.idbarang, b.nama
    ORDER BY b.nama ASC
");
$stmt->bind_param("ii", $pengadaan_id, $pengadaan_id);
$stmt->execute();
$qty_per_barang = $stmt->get_result();

// =====================================================
// ================== AMBIL DATA ITEM ===================
// =====================================================
$stmt = $conn->prepare("
    SELECT 
        d.iddetail_penerimaan AS iddetail, 
        b.nama, 
        d.jumlah_terima AS qty, 
        d.harga_satuan_terima AS harga, 
        d.sub_total_terima AS total
    FROM detail_penerimaan d
    JOIN barang b ON d.barang_idbarang = b.idbarang
    WHERE d.idpenerimaan = ?
    ORDER BY d.iddetail_penerimaan DESC
");
$stmt->bind_param("i", $idpenerimaan);
$stmt->execute();
$items = $stmt->get_result();

// =====================================================
// ================= DATA PRODUK MODAL =================
// =====================================================
$stmt = $conn->prepare("
    SELECT DISTINCT b.idbarang, b.nama, b.harga
    FROM barang b
    JOIN detail_pengadaan dp ON dp.idbarang = b.idbarang
    WHERE dp.idpengadaan = ?
    ORDER BY b.nama ASC
");
$stmt->bind_param("i", $pengadaan_id);
$stmt->execute();
$produk = $stmt->get_result();

// Hitung progress penerimaan
$progress_persen = $header['total_qty_pengadaan'] > 0 
    ? round(($header['total_qty_diterima'] / $header['total_qty_pengadaan']) * 100, 2) 
    : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penerimaan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100">

<div class="container mx-auto p-6">

  <!-- HEADER -->
  <div class="flex justify-between items-center mb-4">
    <a href="data_penerimaan.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">⬅️ Kembali</a>
    <div class="flex items-center gap-3">
      <?php if ($view_mode): ?>
      <span class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg font-semibold border-2 border-gray-400">👁️ Mode Lihat Saja</span>
      <?php endif; ?>
      <h2 class="text-2xl font-bold text-blue-700">📦 Detail Penerimaan #<?= $header['idpenerimaan']; ?></h2>
    </div>
  </div>

  <!-- INFO -->
  <div class="bg-blue-50 p-4 rounded-lg mb-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-3">
      <div>
        <p><b>Vendor:</b> <?= htmlspecialchars($header['nama_vendor']); ?></p>
        <p><b>User:</b> <?= htmlspecialchars($header['username']); ?></p>
        <p><b>Tanggal:</b> <?= date('d M Y H:i', strtotime($header['created_at'])); ?></p>
      </div>
      <div>
        <p><b>Status Penerimaan:</b>
          <?php 
          $status_lower = strtolower(trim($header['status']));
          if ($status_lower == 's' || $status_lower == 'selesai') {
            echo '<span class="px-3 py-1 bg-green-200 text-green-800 rounded-full font-semibold">✓ Selesai</span>';
          } elseif ($status_lower == 'p' || $status_lower == 'proses') {
            echo '<span class="px-3 py-1 bg-blue-200 text-blue-800 rounded-full font-semibold">🔄 Proses</span>';
          } else {
            echo '<span class="px-3 py-1 bg-yellow-200 text-yellow-800 rounded-full font-semibold">⏳ Pending</span>';
          }
          ?>
        </p>
        <p><b>Status Pengadaan:</b>
          <?php 
          $status_pengadaan = strtolower(trim($header['pengadaan_status']));
          if ($status_pengadaan == 's' || $status_pengadaan == 'selesai') {
            echo '<span class="px-3 py-1 bg-green-200 text-green-800 rounded-full font-semibold">✓ Selesai</span>';
          } elseif ($status_pengadaan == 'p' || $status_pengadaan == 'proses') {
            echo '<span class="px-3 py-1 bg-blue-200 text-blue-800 rounded-full font-semibold">🔄 Proses</span>';
          } else {
            echo '<span class="px-3 py-1 bg-gray-200 text-gray-800 rounded-full font-semibold">⏸ Pending</span>';
          }
          ?>
        </p>
      </div>
    </div>

    <!-- Progress Bar -->
    <div class="mt-3">
      <div class="flex justify-between text-sm mb-1">
        <span><b>Progress Penerimaan:</b></span>
        <span class="font-semibold"><?= $header['total_qty_diterima'] ?> / <?= $header['total_qty_pengadaan'] ?> (<?= $progress_persen ?>%)</span>
      </div>
      <div class="w-full bg-gray-200 rounded-full h-3">
        <div class="<?= $progress_persen >= 100 ? 'bg-green-600' : 'bg-blue-600' ?> h-3 rounded-full transition-all duration-300" style="width: <?= min($progress_persen, 100) ?>%"></div>
      </div>
    </div>
  </div>

  <!-- FORM TAMBAH ITEM -->
  <?php if (!$view_mode): ?>
  <div class="bg-green-50 p-4 rounded-lg mb-6">
    <h3 class="font-semibold text-green-700 mb-3">➕ Tambah Item Penerimaan</h3>

    <!-- INFO TOTAL PENGADAAN & QTY PER BARANG -->
    <div class="bg-blue-100 border-l-4 border-blue-500 p-3 mb-4 rounded">
      <div class="grid grid-cols-2 gap-4 mb-4">
        <div>
          <p><b>📦 Total Qty Pengadaan:</b></p>
          <p class="text-2xl font-bold text-blue-700"><?= number_format($header['total_qty_pengadaan'],0,',','.') ?> pcs</p>
        </div>
        <div>
          <p><b>💰 Total Nilai Pengadaan:</b></p>
          <p class="text-2xl font-bold text-blue-700">Rp<?= number_format($header['total_nilai'],0,',','.') ?></p>
        </div>
      </div>

      <!-- TABEL QTY PER BARANG -->
      <div class="bg-white rounded-lg p-3 mt-3">
        <p class="font-semibold text-blue-800 mb-2">📋 Detail Qty Per Barang:</p>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-blue-50">
              <tr>
                <th class="p-2 text-left">Nama Barang</th>
                <th class="p-2 text-center">Dipesan</th>
                <th class="p-2 text-center">Diterima</th>
                <th class="p-2 text-center">Sisa</th>
                <th class="p-2 text-center">Status</th>
              </tr>
            </thead>
            <tbody id="qty_table_body">
              <?php if ($qty_per_barang->num_rows > 0): ?>
                <?php while ($qb = $qty_per_barang->fetch_assoc()): 
                  $sisa = $qb['qty_pengadaan'] - $qb['qty_diterima'];
                  $status_badge = '';
                  if ($sisa == 0) {
                    $status_badge = '<span class="px-2 py-1 bg-green-200 text-green-800 rounded text-xs">✓ Lengkap</span>';
                  } elseif ($qb['qty_diterima'] > 0) {
                    $status_badge = '<span class="px-2 py-1 bg-yellow-200 text-yellow-800 rounded text-xs">⏳ Parsial</span>';
                  } else {
                    $status_badge = '<span class="px-2 py-1 bg-gray-200 text-gray-800 rounded text-xs">⏸ Belum</span>';
                  }
                ?>
                <tr class="border-t hover:bg-blue-50" data-barang-id="<?= $qb['idbarang'] ?>">
                  <td class="p-2"><?= htmlspecialchars($qb['nama']) ?></td>
                  <td class="p-2 text-center qty-pengadaan"><?= number_format($qb['qty_pengadaan'],0,',','.') ?></td>
                  <td class="p-2 text-center font-semibold text-green-700 qty-diterima" data-original="<?= $qb['qty_diterima'] ?>"><?= number_format($qb['qty_diterima'],0,',','.') ?></td>
                  <td class="p-2 text-center font-semibold text-blue-700 qty-sisa" data-original="<?= $sisa ?>"><?= number_format($sisa,0,',','.') ?></td>
                  <td class="p-2 text-center"><?= $status_badge ?></td>
                </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr><td colspan="5" class="p-3 text-center text-gray-500">Tidak ada data</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- INFO QTY PENGADAAN PER BARANG (Dynamic) -->
    <div id="info_qty" class="hidden bg-yellow-100 border-l-4 border-yellow-500 p-3 mb-4 rounded">
      <p class="font-semibold text-yellow-800 mb-2">📊 Informasi Barang yang Dipilih:</p>
      <div id="qty_details"></div>
    </div>

    <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4" onsubmit="return validateForm()">
      
      <!-- Produk -->
      <div class="md:col-span-2">
        <label class="text-sm font-medium">Produk <span class="text-red-600">*</span></label>
        <div class="flex gap-2 mt-1">
          <input type="hidden" name="produk_idproduk" id="produk_idproduk" required>
          <input type="text" id="nama_produk_display" readonly placeholder="Klik untuk memilih produk" class="w-full p-2 border rounded bg-gray-100 cursor-not-allowed">
          <button type="button" onclick="openProdukModal()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 whitespace-nowrap">Pilih Produk</button>
        </div>
      </div>

      <!-- Qty -->
      <div>
        <label class="text-sm font-medium">Qty <span class="text-red-600">*</span></label>
        <input type="number" name="qty" id="qty" min="1" required class="w-full p-2 border rounded mt-1" placeholder="0" oninput="updateQtyInfo()">
      </div>

      <!-- Harga -->
      <div>
        <label class="text-sm font-medium">Harga Satuan</label>
        <input type="number" name="harga" id="harga" min="0" step="0.01" required class="w-full p-2 border rounded mt-1" placeholder="0">
      </div>

      <div class="md:col-span-4 text-right">
        <button type="submit" name="tambah_item" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700">➕ Tambah Item</button>
      </div>

    </form>
  </div>
  <?php endif; ?>

  <!-- MODAL PRODUK -->
  <div id="produkModal" class="hidden fixed inset-0 bg-black/50 flex justify-center items-center z-50">
    <div class="bg-white p-6 rounded-xl shadow-xl w-[90%] max-w-[600px] max-h-[80vh] overflow-auto">

      <h2 class="text-xl font-bold text-blue-700 mb-4">Pilih Produk</h2>

      <table class="w-full border">
        <thead class="bg-blue-100 sticky top-0">
          <tr>
            <th class="p-2 text-left">Produk</th>
            <th class="p-2 text-right">Harga Beli</th>
            <th class="p-2 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>

          <?php if ($produk->num_rows > 0): ?>
            <?php while ($p = $produk->fetch_assoc()): ?>
              <tr class="border-t hover:bg-blue-50">
                <td class="p-2"><?= htmlspecialchars($p['nama']) ?></td>
                <td class="p-2 text-right">Rp<?= number_format($p['harga'],0,',','.') ?></td>
                <td class="p-2 text-center">
                  <button 
                    onclick="pilihProduk(
                        <?= $p['idbarang'] ?>,
                        '<?= addslashes($p['nama']) ?>',
                        <?= $p['harga'] ?>
                    )"
                    class="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700">
                    Pilih
                  </button>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="3" class="p-4 text-center text-gray-500">Tidak ada produk</td></tr>
          <?php endif; ?>

        </tbody>
      </table>

      <div class="text-right mt-4">
        <button onclick="closeProdukModal()" class="px-4 py-2 bg-gray-400 text-white rounded hover:bg-gray-500">Tutup</button>
      </div>

    </div>
  </div>

  <!-- TABEL ITEM -->
  <h3 class="text-lg font-semibold text-blue-700 mb-2">📋 Daftar Barang Diterima</h3>

  <div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="w-full">
      <thead class="bg-blue-100">
        <tr>
          <th class="p-3 text-left">Produk</th>
          <th class="p-3 text-center">Qty</th>
          <th class="p-3 text-right">Harga</th>
          <th class="p-3 text-right">Total</th>
          <th class="p-3 text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>

        <?php 
        if ($items->num_rows > 0):
          $grand_total = 0;
          while ($i = $items->fetch_assoc()):
            $grand_total += $i['total'];
        ?>
        <tr class="border-t hover:bg-blue-50">
          <td class="p-3"><?= htmlspecialchars($i['nama']) ?></td>
          <td class="p-3 text-center"><?= number_format($i['qty'],0,',','.') ?></td>
          <td class="p-3 text-right">Rp<?= number_format($i['harga'],0,',','.') ?></td>
          <td class="p-3 text-right font-semibold text-blue-700">Rp<?= number_format($i['total'],0,',','.') ?></td>
          <td class="p-3 text-center">
            <?php if (!$view_mode): ?>
            <a onclick="return confirm('Yakin ingin menghapus item ini?\\nStatus penerimaan akan diupdate otomatis.')" 
               href="?idpenerimaan=<?= $idpenerimaan ?>&hapus=<?= $i['iddetail'] ?>" 
               class="text-red-600 hover:underline">🗑️ Hapus</a>
            <?php else: ?>
            <span class="text-gray-400">-</span>
            <?php endif; ?>
          </td>
        </tr>

        <?php endwhile; ?>

        <!-- Total -->
        <tr class="bg-blue-50 font-bold">
          <td colspan="3" class="p-3 text-right">TOTAL:</td>
          <td class="p-3 text-right text-blue-700">Rp<?= number_format($grand_total,0,',','.') ?></td>
          <td></td>
        </tr>

        <?php else: ?>
        <tr><td colspan="5" class="p-6 text-center text-gray-500">Belum ada item</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Info Trigger -->
  <div class="mt-4 bg-indigo-50 border-l-4 border-indigo-500 p-3 rounded text-sm">
    <p class="font-semibold text-indigo-800">ℹ️ Informasi Sistem:</p>
    <p class="text-indigo-700 mt-1">Status penerimaan dan pengadaan akan diupdate secara otomatis oleh sistem saat Anda menambah atau menghapus item.</p>
  </div>

</div>

<script>
// Variable global untuk menyimpan data qty
let currentQtyData = {
    pengadaan: 0,
    diterima: 0,
    sisa: 0
};

function openProdukModal() {
    document.getElementById('produkModal').classList.remove('hidden');
}

function closeProdukModal() {
    document.getElementById('produkModal').classList.add('hidden');
}

function pilihProduk(id, nama, harga) {
    // Reset highlight dari row sebelumnya
    document.querySelectorAll('#qty_table_body tr').forEach(row => {
        row.classList.remove('bg-yellow-100');
    });
    
    document.getElementById('produk_idproduk').value = id;
    document.getElementById('nama_produk_display').value = nama;
    document.getElementById('harga').value = harga;
    document.getElementById('qty').value = '';

    // Ambil data dari tabel langsung
    const row = document.querySelector(`tr[data-barang-id="${id}"]`);
    if (row) {
        const qtyPengadaanText = row.querySelector('.qty-pengadaan').textContent.replace(/\./g, '').trim();
        const qtyDiterimaOriginal = parseInt(row.querySelector('.qty-diterima').dataset.original) || 0;
        const qtySisaOriginal = parseInt(row.querySelector('.qty-sisa').dataset.original) || 0;
        
        // Simpan data ke variable global
        currentQtyData = {
            pengadaan: parseInt(qtyPengadaanText),
            diterima: qtyDiterimaOriginal,
            sisa: qtySisaOriginal
        };

        console.log('Data qty loaded:', currentQtyData);

        // Tampilkan info
        document.getElementById('info_qty').classList.remove('hidden');
        updateQtyDisplay();

        // Set max value untuk input qty
        document.getElementById('qty').setAttribute("max", currentQtyData.sisa);

        // Highlight row yang dipilih
        row.classList.add('bg-yellow-100');
    }

    closeProdukModal();
}

function updateQtyDisplay() {
    const qtyInput = parseInt(document.getElementById('qty').value) || 0;
    const sisaSetelahInput = currentQtyData.sisa - qtyInput;
    
    let sisaClass = 'text-green-700';
    let sisaIcon = '✓';
    if (sisaSetelahInput < 0) {
        sisaClass = 'text-red-700';
        sisaIcon = '⚠️';
    } else if (sisaSetelahInput === 0) {
        sisaClass = 'text-blue-700';
        sisaIcon = '✓';
    } else {
        sisaIcon = '🔄';
    }

    document.getElementById('qty_details').innerHTML = `
        <div class="grid grid-cols-2 gap-2">
            <div>
                <p><b>📦 Total Dipesan:</b></p>
                <p class="text-xl font-bold text-blue-700">${currentQtyData.pengadaan.toLocaleString('id-ID')} pcs</p>
            </div>
            <div>
                <p><b>✅ Sudah Diterima:</b></p>
                <p class="text-xl font-bold text-gray-700">${currentQtyData.diterima.toLocaleString('id-ID')} pcs</p>
            </div>
            <div>
                <p><b>🔄 Sisa Bisa Diterima:</b></p>
                <p class="text-xl font-bold text-yellow-700">${currentQtyData.sisa.toLocaleString('id-ID')} pcs</p>
            </div>
            <div>
                <p><b>➡️ Akan Diterima Sekarang:</b></p>
                <p class="text-xl font-bold text-indigo-700">${qtyInput.toLocaleString('id-ID')} pcs</p>
            </div>
        </div>
        <div class="mt-3 pt-3 border-t border-yellow-300">
            <p><b>${sisaIcon} Sisa Setelah Input Ini:</b></p>
            <p class="text-2xl font-bold ${sisaClass}">${sisaSetelahInput.toLocaleString('id-ID')} pcs</p>
            ${sisaSetelahInput < 0 ? '<p class="text-red-600 text-sm mt-1">⚠️ Melebihi jumlah yang dipesan!</p>' : ''}
            ${sisaSetelahInput === 0 ? '<p class="text-green-600 text-sm mt-1">✓ Penerimaan akan lengkap!</p>' : ''}
        </div>
    `;

    // UPDATE TABEL QTY PER BARANG
    updateTableQty();
}

function updateTableQty() {
    const produkId = document.getElementById('produk_idproduk').value;
    const qtyInput = parseInt(document.getElementById('qty').value) || 0;
    
    if (!produkId) return;
    
    // Cari row yang sesuai
    const row = document.querySelector(`tr[data-barang-id="${produkId}"]`);
    if (!row) return;
    
    const qtyDiterimaCell = row.querySelector('.qty-diterima');
    const qtySisaCell = row.querySelector('.qty-sisa');
    
    const originalDiterima = parseInt(qtyDiterimaCell.dataset.original);
    const originalSisa = parseInt(qtySisaCell.dataset.original);
    
    const newDiterima = originalDiterima + qtyInput;
    const newSisa = originalSisa - qtyInput;
    
    // Update tampilan dengan highlight
    qtyDiterimaCell.innerHTML = `${newDiterima.toLocaleString('id-ID')} <span class="text-xs text-indigo-600">(+${qtyInput})</span>`;
    qtySisaCell.innerHTML = newSisa.toLocaleString('id-ID');
    
    // Ubah warna berdasarkan kondisi
    if (newSisa < 0) {
        qtySisaCell.classList.remove('text-blue-700', 'text-green-700');
        qtySisaCell.classList.add('text-red-700');
    } else if (newSisa === 0) {
        qtySisaCell.classList.remove('text-blue-700', 'text-red-700');
        qtySisaCell.classList.add('text-green-700');
    } else {
        qtySisaCell.classList.remove('text-red-700', 'text-green-700');
        qtySisaCell.classList.add('text-blue-700');
    }
    
    // Highlight row
    row.classList.add('bg-yellow-100');
}

function updateQtyInfo() {
    if (currentQtyData.sisa > 0) {
        updateQtyDisplay();
    }
}

function validateForm() {
    const produkId = document.getElementById('produk_idproduk').value;
    const qty = parseInt(document.getElementById('qty').value) || 0;
    const harga = parseFloat(document.getElementById('harga').value) || 0;
    
    if (!produkId) {
        alert('Silakan pilih produk terlebih dahulu!');
        return false;
    }
    
    if (qty <= 0) {
        alert('Qty harus lebih dari 0!');
        return false;
    }
    
    if (qty > currentQtyData.sisa) {
        alert(`Qty melebihi jumlah yang tersisa!\n\nDipesan: ${currentQtyData.pengadaan} pcs\nSudah diterima: ${currentQtyData.diterima} pcs\nSisa: ${currentQtyData.sisa} pcs\n\nMaksimal yang bisa diterima: ${currentQtyData.sisa} pcs`);
        return false;
    }
    
    if (harga < 0) {
        alert('Harga tidak boleh negatif!');
        return false;
    }
    
    return confirm(`Konfirmasi penambahan item:\n\nProduk: ${document.getElementById('nama_produk_display').value}\nQty: ${qty} pcs\nHarga: Rp ${harga.toLocaleString('id-ID')}\nTotal: Rp ${(qty * harga).toLocaleString('id-ID')}\n\nLanjutkan?`);
}

// Close modal when clicking outside
document.getElementById('produkModal').addEventListener('click', function(e) {
    if (e.target === this) closeProdukModal();
});

// Keyboard shortcut: ESC to close modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeProdukModal();
    }
});
</script>

</body>
</html>

<?php $conn->close(); ?>