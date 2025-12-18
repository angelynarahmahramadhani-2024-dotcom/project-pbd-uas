<?php
require_once "../../config/DBConnection.php"; // pastikan ini benar

$db = new DBConnection();
$conn = $db->get();

// Jika tombol submit ditekan
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id_pengadaan = $_POST['id_pengadaan'];
    $tgl_terima   = $_POST['tgl_terima'];
    $jumlah       = $_POST['jumlah'];
    $keterangan   = $_POST['keterangan'];

    // Query insert
    $sql = "INSERT INTO penerimaan (id_pengadaan, tanggal_terima, jumlah, keterangan) 
            VALUES ('$id_pengadaan', '$tgl_terima', '$jumlah', '$keterangan')";
    
    if ($conn->query($sql)) {
        echo "<script>alert('Data penerimaan berhasil ditambahkan'); 
              window.location='data_penerimaan.php';</script>";
    } else {
        echo "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Tambah Penerimaan</title>
</head>
<body>

<h2>Tambah Penerimaan</h2>

<form method="POST">

    <label>ID Pengadaan</label><br>
    <input type="text" name="id_pengadaan" required><br><br>

    <label>Tanggal Terima</label><br>
    <input type="date" name="tgl_terima" required><br><br>

    <label>Jumlah</label><br>
    <input type="number" name="jumlah" required><br><br>

    <label>Keterangan</label><br>
    <textarea name="keterangan"></textarea><br><br>

    <button type="submit">Simpan</button>

</form>

</body>
</html>
