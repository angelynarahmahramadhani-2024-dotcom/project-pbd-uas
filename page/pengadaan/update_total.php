<?php
require_once __DIR__ . "/../../classes/Pengadaan.php";

$result = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idpengadaan = $_POST['idpengadaan'];
    $subtotal = $_POST['subtotal'];
    $ppn = $_POST['ppn'];

    $pengadaan = new Pengadaan();
    $result = $pengadaan->updateTotal($idpengadaan, $subtotal, $ppn);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Update Total Pengadaan</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #93c5fd, #f9a8d4);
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
    <h2>🧾 Update Total Pengadaan</h2>
    <form method="POST">
      <div class="mb-3">
        <label class="form-label">ID Pengadaan</label>
        <input type="number" name="idpengadaan" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Subtotal</label>
        <input type="number" name="subtotal" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">PPN</label>
        <input type="number" name="ppn" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-custom">Proses Update</button>
    </form>

    <?php if (!empty($result)): ?>
      <hr>
      <h5 class="text-center mt-3">📊 Hasil Proses SP</h5>
      <table class="table table-bordered table-striped mt-2">
        <thead class="table-primary text-center">
          <tr>
            <th>ID</th>
            <th>Subtotal Lama</th>
            <th>PPN Lama</th>
            <th>Total Lama</th>
            <th>Subtotal Baru</th>
            <th>PPN Baru</th>
            <th>Total Baru</th>
          </tr>
        </thead>
        <tbody class="text-center">
          <?php foreach ($result as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['ID Pengadaan']) ?></td>
            <td><?= htmlspecialchars($row['Subtotal Lama']) ?></td>
            <td><?= htmlspecialchars($row['PPN Lama']) ?></td>
            <td><?= htmlspecialchars($row['Total Lama']) ?></td>
            <td><?= htmlspecialchars($row['Subtotal Baru']) ?></td>
            <td><?= htmlspecialchars($row['PPN Baru']) ?></td>
            <td><?= htmlspecialchars($row['Total Baru']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</body>
</html>
