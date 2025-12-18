<?php
session_start();
require_once __DIR__ . "/../../config/connection.php";

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$db = new DBConnection();
$conn = $db->get();
$user_id = $_SESSION['user_id'];

// Ambil margin penjualan yang aktif
$margin_query = $conn->query("SELECT persen FROM margin_penjualan WHERE status = 'Aktif' OR status = 1 LIMIT 1");
$margin_default = 0.10; // Default 10%
if ($margin_query && $row_margin = $margin_query->fetch_assoc()) {
    $persen = floatval($row_margin['persen']);
    // Jika > 1, berarti format persen (10.5), konversi ke desimal
    $margin_default = ($persen > 1) ? ($persen / 100) : $persen;
}

// Ambil data barang
$barang_result = $conn->query("
  SELECT 
    b.idbarang, 
    b.nama as nama_barang, 
    b.harga, 
    b.jenis,
    b.idsatuan,
    COALESCE(s.nama_satuan, 'unit') as nama_satuan
  FROM barang b
  LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
  WHERE b.status = 1
  ORDER BY b.nama ASC
");

$barang_data = [];
if ($barang_result) {
    while ($row = $barang_result->fetch_assoc()) {
        $row['margin_penjualan'] = $margin_default;
        $barang_data[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tambah Penjualan - Inventori.ID</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen font-sans">
  
  <div class="container mx-auto px-4 py-8 max-w-6xl">
    
    <!-- Header -->
    <div class="bg-white rounded-2xl shadow-xl p-6 mb-6 border-l-8 border-blue-600">
      <div class="flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <span class="text-4xl">🛒</span>
            <span>Tambah Penjualan Baru</span>
          </h1>
          <p class="text-gray-600 mt-2">Buat transaksi penjualan dengan detail barang</p>
        </div>
        <a href="data_penjualan.php" 
           class="px-6 py-3 bg-gray-600 hover:bg-gray-700 text-white rounded-xl font-semibold transition-all transform hover:scale-105 shadow-lg">
          ⬅ Kembali
        </a>
      </div>
    </div>

    <!-- Info Box -->
    <div class="bg-gradient-to-r from-blue-500 to-indigo-600 rounded-2xl shadow-xl p-6 mb-6 text-white">
      <div class="flex items-start gap-4">
        <div class="text-4xl">ℹ</div>
        <div>
          <h3 class="font-bold text-xl mb-2">Informasi Penting</h3>
          <ul class="space-y-1 text-blue-50">
            <li>• Margin penjualan: <?= number_format($margin_default * 100, 1) ?>% (sesuai pengaturan)</li>
            <li>• PPN 10% dihitung dari total setelah margin</li>
            <li>• Pastikan jumlah barang yang diinput sudah sesuai</li>
          </ul>
        </div>
      </div>
    </div>

    <!-- Form Pilih Barang -->
    <div class="bg-white rounded-2xl shadow-xl p-6 mb-6">
      <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center gap-2">
        <span class="text-3xl">📦</span>
        <span>Pilih Barang</span>
      </h2>
      
      <div class="grid md:grid-cols-12 gap-4 items-end">
        <div class="md:col-span-5">
          <label class="block text-sm font-semibold text-gray-700 mb-2">Nama Barang</label>
          <select id="pilih_barang" 
                  class="w-full px-4 py-3 border-2 border-gray-300 rounded-xl focus:ring-4 focus:ring-blue-300 focus:border-blue-500 transition-all text-gray-700">
            <option value="">-- Pilih Barang --</option>
            <?php foreach($barang_data as $barang): ?>
              <option 
                value="<?= $barang['idbarang']; ?>"
                data-nama="<?= htmlspecialchars($barang['nama_barang']); ?>"
                data-harga="<?= $barang['harga']; ?>"
                data-margin="<?= $barang['margin_penjualan']; ?>"
                data-satuan="<?= htmlspecialchars($barang['nama_satuan'] ?? 'unit'); ?>">
                <?= htmlspecialchars($barang['nama_barang']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        
        <div class="md:col-span-2">
          <label class="block text-sm font-semibold text-gray-700 mb-2">Jumlah</label>
          <input type="number" 
                 id="jumlah_barang" 
                 min="1" 
                 value="1" 
                 class="w-full px-4 py-3 border-2 border-gray-300 rounded-xl focus:ring-4 focus:ring-blue-300 focus:border-blue-500 transition-all text-center font-bold text-lg">
        </div>
        
        <div class="md:col-span-2">
          <label class="block text-sm font-semibold text-gray-700 mb-2">Harga Satuan</label>
          <input type="text" 
                 id="harga_display" 
                 readonly 
                 class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl bg-gray-100 text-gray-600 font-semibold">
        </div>
        
        <div class="md:col-span-1">
          <label class="block text-sm font-semibold text-gray-700 mb-2">Margin</label>
          <input type="text" 
                 id="margin_display" 
                 readonly 
                 class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl bg-gray-100 text-blue-600 font-bold text-center">
        </div>
        
        <div class="md:col-span-2">
          <button type="button" 
                  onclick="tambahBarang()" 
                  class="w-full px-4 py-3 bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 text-white rounded-xl font-bold text-lg transition-all transform hover:scale-105 shadow-lg">
            ➕ Tambah
          </button>
        </div>
      </div>
    </div>

    <!-- Tabel Detail Penjualan -->
    <div class="bg-white rounded-2xl shadow-xl p-6 mb-6">
      <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center gap-2">
        <span class="text-3xl">📋</span>
        <span>Detail Penjualan</span>
      </h2>
      
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead>
            <tr class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white">
              <th class="px-4 py-3 text-left rounded-tl-xl">No</th>
              <th class="px-4 py-3 text-left">Nama Barang</th>
              <th class="px-4 py-3 text-center">Jumlah</th>
              <th class="px-4 py-3 text-right">Harga Satuan</th>
              <th class="px-4 py-3 text-center">Margin</th>
              <th class="px-4 py-3 text-right">Subtotal</th>
              <th class="px-4 py-3 text-center rounded-tr-xl">Aksi</th>
            </tr>
          </thead>
          <tbody id="tbody_detail">
            <tr id="row_kosong">
              <td colspan="7" class="text-center py-12 text-gray-400">
                <div class="text-6xl mb-3">🛍</div>
                <p class="text-lg font-semibold">Belum ada barang yang dipilih</p>
                <p class="text-sm">Pilih barang untuk menambahkannya ke keranjang</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Summary & Simpan -->
    <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl shadow-2xl p-8 text-white">
      <h2 class="text-2xl font-bold mb-6 flex items-center gap-2">
        <span class="text-3xl">💰</span>
        <span>Ringkasan Pembayaran</span>
      </h2>
      
      <div class="space-y-4 mb-6">
        <div class="flex justify-between items-center text-lg">
          <span class="font-medium">Subtotal (setelah margin):</span>
          <span class="font-bold text-2xl" id="subtotal_display">Rp 0</span>
        </div>
        <div class="flex justify-between items-center text-lg">
          <span class="font-medium">PPN (10%):</span>
          <span class="font-bold text-2xl" id="ppn_display">Rp 0</span>
        </div>
        <div class="border-t-2 border-white/30 pt-4">
          <div class="flex justify-between items-center">
            <span class="font-bold text-xl">TOTAL PEMBAYARAN:</span>
            <span class="font-bold text-4xl" id="total_display">Rp 0</span>
          </div>
        </div>
      </div>

      <button type="button" 
              onclick="simpanPenjualan()" 
              id="btn_simpan"
              class="w-full px-6 py-4 bg-white text-blue-700 rounded-xl font-bold text-xl transition-all transform hover:scale-105 shadow-2xl hover:shadow-white/20 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none">
        💾 Simpan Penjualan
      </button>
    </div>

  </div>

  <script>
    let detailPenjualan = [];

    document.getElementById('pilih_barang').addEventListener('change', function() {
      const selected = this.options[this.selectedIndex];
      const harga = selected.getAttribute('data-harga');
      const margin = selected.getAttribute('data-margin');
      
      if (harga && margin) {
        document.getElementById('harga_display').value = 'Rp ' + parseInt(harga).toLocaleString('id-ID');
        document.getElementById('margin_display').value = (parseFloat(margin) * 100).toFixed(1) + '%';
      } else {
        document.getElementById('harga_display').value = '';
        document.getElementById('margin_display').value = '';
      }
    });

    function tambahBarang() {
      const select = document.getElementById('pilih_barang');
      const selected = select.options[select.selectedIndex];
      const jumlah = parseInt(document.getElementById('jumlah_barang').value);

      if (!selected.value) {
        alert('⚠ Pilih barang terlebih dahulu!');
        return;
      }

      if (jumlah < 1 || isNaN(jumlah)) {
        alert('⚠ Jumlah harus minimal 1!');
        return;
      }

      const idbarang = parseInt(selected.value);
      const nama = selected.getAttribute('data-nama');
      const harga = parseFloat(selected.getAttribute('data-harga'));
      const margin = parseFloat(selected.getAttribute('data-margin'));
      const satuan = selected.getAttribute('data-satuan');

      const existing = detailPenjualan.find(item => item.idbarang === idbarang);
      
      if (existing) {
        existing.jumlah += jumlah;
      } else {
        detailPenjualan.push({
          idbarang,
          nama,
          harga,
          jumlah,
          margin,
          satuan
        });
      }

      renderTabel();
      hitungTotal();
      
      select.value = '';
      document.getElementById('jumlah_barang').value = 1;
      document.getElementById('harga_display').value = '';
      document.getElementById('margin_display').value = '';
      select.focus();
    }

    function hapusBarang(index) {
      if (confirm('🗑 Hapus barang ini dari keranjang?')) {
        detailPenjualan.splice(index, 1);
        renderTabel();
        hitungTotal();
      }
    }

    function renderTabel() {
      const tbody = document.getElementById('tbody_detail');

      if (detailPenjualan.length === 0) {
        tbody.innerHTML = `
          <tr>
            <td colspan="7" class="text-center py-12 text-gray-400">
              <div class="text-6xl mb-3">🛍</div>
              <p class="text-lg font-semibold">Belum ada barang yang dipilih</p>
              <p class="text-sm">Pilih barang untuk menambahkannya ke keranjang</p>
            </td>
          </tr>
        `;
        return;
      }
      
      let html = '';
      detailPenjualan.forEach((item, index) => {
        const subtotal = item.harga * item.jumlah * (1 + item.margin);
        const bgClass = index % 2 === 0 ? 'bg-gray-50' : 'bg-white';
        
        html += `
          <tr class="${bgClass} hover:bg-blue-50 transition-colors">
            <td class="px-4 py-3 text-center font-bold text-gray-600">${index + 1}</td>
            <td class="px-4 py-3 font-semibold text-gray-800">${item.nama}</td>
            <td class="px-4 py-3 text-center">
              <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full font-bold">
                ${item.jumlah} ${item.satuan}
              </span>
            </td>
            <td class="px-4 py-3 text-right font-semibold text-gray-700">
              Rp ${item.harga.toLocaleString('id-ID')}
            </td>
            <td class="px-4 py-3 text-center">
              <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full font-bold">
                ${(item.margin * 100).toFixed(1)}%
              </span>
            </td>
            <td class="px-4 py-3 text-right font-bold text-blue-700 text-lg">
              Rp ${Math.round(subtotal).toLocaleString('id-ID')}
            </td>
            <td class="px-4 py-3 text-center">
              <button onclick="hapusBarang(${index})" 
                      class="px-3 py-1 bg-red-500 hover:bg-red-600 text-white rounded-lg font-semibold transition-all transform hover:scale-110">
                🗑 Hapus
              </button>
            </td>
          </tr>
        `;
      });

      tbody.innerHTML = html;
    }

    function hitungTotal() {
      const subtotal = detailPenjualan.reduce((sum, item) => {
        return sum + (item.harga * item.jumlah * (1 + item.margin));
      }, 0);

      const ppn = subtotal * 0.1;
      const total = subtotal + ppn;

      document.getElementById('subtotal_display').textContent = 
        'Rp ' + Math.round(subtotal).toLocaleString('id-ID');
      document.getElementById('ppn_display').textContent = 
        'Rp ' + Math.round(ppn).toLocaleString('id-ID');
      document.getElementById('total_display').textContent = 
        'Rp ' + Math.round(total).toLocaleString('id-ID');
      
      document.getElementById('btn_simpan').disabled = detailPenjualan.length === 0;
    }

    function simpanPenjualan() {
      if (detailPenjualan.length === 0) {
        alert('⚠ Tambahkan minimal 1 barang ke keranjang!');
        return;
      }

      if (!confirm('💾 Simpan penjualan ini?\n\nPastikan semua data sudah benar.')) {
        return;
      }

      const btnSimpan = document.getElementById('btn_simpan');
      btnSimpan.disabled = true;
      btnSimpan.textContent = '⏳ Menyimpan...';

      fetch('proses_penjualan.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          detail: detailPenjualan
        })
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert('✅ Penjualan berhasil disimpan!\n\nID Penjualan: #' + data.idpenjualan);
          window.location.href = 'data_penjualan.php';
        } else {
          alert('❌ Error: ' + data.message);
          btnSimpan.disabled = false;
          btnSimpan.textContent = '💾 Simpan Penjualan';
        }
      })
      .catch(error => {
        alert('❌ Terjadi kesalahan: ' + error);
        btnSimpan.disabled = false;
        btnSimpan.textContent = '💾 Simpan Penjualan';
      });
    }

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Enter') {
        const active = document.activeElement;
        if (active.id === 'pilih_barang' || active.id === 'jumlah_barang') {
          e.preventDefault();
          tambahBarang();
        }
      }
    });

    hitungTotal();
  </script>
</body>
</html>