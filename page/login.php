<?php
session_start();
require_once __DIR__ . "/../config/connection.php";

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

// Proses Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = new DBConnection();
    $conn = $db->get();
    
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    // Query user
    $stmt = $conn->prepare("SELECT iduser, username, password, idrole FROM user WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Verifikasi password (cek plain text dulu, baru hash)
        if ($password === $user['password'] || password_verify($password, $user['password'])) {
            // Set session
            $_SESSION['user_id'] = $user['iduser'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['idrole'] = $user['idrole'];
            
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Username atau password salah!";
        }
    } else {
        $error = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Inventori.ID</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #1E3A8A, #60A5FA);
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .login-card {
      background: #fff;
      border-radius: 15px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.1);
      width: 380px;
      padding: 40px 35px;
    }
    .login-card h3 {
      font-weight: 700;
      color: #1E3A8A;
      text-align: center;
      margin-bottom: 30px;
    }
    .form-control {
      border-radius: 10px;
      padding: 12px;
      border: 1px solid #d1d5db;
    }
    .btn-login {
      background: linear-gradient(90deg, #1E3A8A, #3B82F6);
      border: none;
      color: white;
      width: 100%;
      padding: 12px;
      border-radius: 10px;
      font-weight: 600;
      margin-top: 10px;
      transition: 0.3s;
    }
    .btn-login:hover {
      transform: translateY(-3px);
      box-shadow: 0 6px 14px rgba(30, 58, 138, 0.3);
    }
    .text-muted a {
      color: #2563eb;
      text-decoration: none;
    }
    .alert {
      border-radius: 10px;
      margin-bottom: 20px;
    }
  </style>
</head>
<body>
  <div class="login-card" data-aos="zoom-in">
    <h3>Masuk ke Sistem</h3>
    
    <?php if (isset($error)): ?>
      <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <form method="POST">
      <div class="mb-3">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" placeholder="Masukkan username" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
      </div>
      <button type="submit" class="btn-login">Login</button>
    </form>
    <p class="text-center text-muted mt-3">© <?= date('Y') ?> Inventori.ID</p>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <script>AOS.init({ duration: 800, once: true });</script>
</body>
</html>