<?php
require_once __DIR__ . '/../classes/User.php';
$userObj = new User();
$msg = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if($userObj->register($_POST['username'],$_POST['password']))
    $msg="Berhasil daftar! Silakan login.";
  else $msg="Gagal daftar.";
}
?>
<!DOCTYPE html>
<html lang="id"><head>
<meta charset="UTF-8"><link href="../assets/css/style.css" rel="stylesheet">
<title>Register</title></head><body>
<div style="width:360px;margin:100px auto;" class="card">
  <h3>Daftar Akun</h3>
  <?php if($msg): ?><p><?= $msg ?></p><?php endif; ?>
  <form method="post">
    <label>Username</label><input class="form-control" name="username" required>
    <label>Password</label><input type="password" class="form-control" name="password" required><br>
    <button class="btn-primary">Daftar</button>
    <a href="login.php" class="btn-secondary">Kembali</a>
  </form>
</div>
</body></html>
