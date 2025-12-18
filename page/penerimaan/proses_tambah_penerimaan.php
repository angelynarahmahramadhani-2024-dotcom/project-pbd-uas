<?php
include '../../connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $idpengadaan = $_POST['idpengadaan'];
    $timestamp   = $_POST['timestamp'];

    // validasi
    if (empty($idpengadaan)) {
        die("ID Pengadaan tidak boleh kosong!");
    }

    // insert penerimaan
    $stmt = $koneksi->prepare("
        INSERT INTO penerimaan (idpengadaan, timestamp, status)
        VALUES (?, ?, 'Diterima')
    ");

    $stmt->bind_param("is", $idpengadaan, $timestamp);

    if ($stmt->execute()) {
        echo "<script>
                alert('Penerimaan berhasil ditambahkan!');
                window.location.href='data_penerimaan.php';
              </script>";
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>
