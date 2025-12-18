<?php
function logAktivitas($conn, $user_id, $deskripsi) {
  if (!$conn) return;

  // Cek apakah tabel aktivitas sudah ada
  $cek = $conn->query("SHOW TABLES LIKE 'aktivitas'");
  if ($cek->num_rows == 0) {
    $conn->query("
      CREATE TABLE IF NOT EXISTS aktivitas (
        idaktivitas INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        deskripsi VARCHAR(255) NOT NULL,
        waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES user(iduser)
      )
    ");
  }

  // Simpan log aktivitas
  $stmt = $conn->prepare("INSERT INTO aktivitas (user_id, deskripsi) VALUES (?, ?)");
  $stmt->bind_param("is", $user_id, $deskripsi);
  $stmt->execute();
  $stmt->close();
}
?>
