<?php
require_once __DIR__ . "/../../classes/Stok.php";

$result = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idbarang = $_POST['idbarang'];
    $jenis = $_POST['jenis'];
    $jumlah = $_POST['jumlah'];

    $stok = new Stok();
    $result = $stok->updateStok($idbarang, $jenis, $jumlah);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Update Stok Barang</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #a5b4fc, #fbcfe8);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .card {
      background: #fff;
      border-radius: 20px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.1);
      padding: 30px;
      width: 500px;
    }
    h2 {
      text-align: center;
      color: #1e3a8a;
      font-weight: 600;
      margin-bottom: 20px;
    }
    .btn-custom {
      background: linear-gradient(to right, #2563eb, #ec4899);
      border: none;
      color: white;
      font-weight: 600;
      width: 100%;
    }
    table {
      font-size: 14px;
    }
  </style>
</head>
<body>
  <div class="card">
    <h2>📦 Update Stok Barang</h2>
    <form method="POST">
      <div class="mb-3">
        <label class="form-label">ID Barang</label>
        <input type="number" name="idbarang" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Jenis Transaksi</label>
        <select name="jenis" class="form-select" required>
          <option value="M">Masuk</option>
          <option value="K">Keluar</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Jumlah</label>
        <input type="number" name="jumlah" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-custom">Proses Update</button>
    </form>

    <?php if (!empty($result)): ?>
      <hr>
      <h5 class="text-center mt-3">📊 Hasil Update Stok</h5>
      <table class="table table-bordered table-striped mt-2">
        <thead class="table-primary text-center">
          <tr>
            <th>ID Barang</th>
            <th>Jenis Transaksi</th>
            <th>Stok Lama</th>
            <th>Jumlah</th>
            <th>Stok Baru</th>
          </tr>
        </thead>
        <tbody class="text-center">
          <?php foreach ($result as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['ID Barang']) ?></td>
            <td><?= htmlspecialchars($row['Jenis Transaksi']) ?></td>
            <td><?= htmlspecialchars($row['Stok Lama']) ?></td>
            <td><?= htmlspecialchars($row['Jumlah']) ?></td>
            <td><?= htmlspecialchars($row['Stok Baru']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</body>
</html>
