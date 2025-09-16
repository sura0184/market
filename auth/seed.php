<?php
require __DIR__.'/../config.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $name='Admin';
  $user=trim($_POST['username'] ?? 'admin');
  $pass=$_POST['password'] ?? 'admin123';
  $hash=password_hash($pass, PASSWORD_BCRYPT);
  $role='admin';

  // Ensure table exists (in case db.sql wasn't imported yet)
  $conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'cashier',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB");

  $stmt=$conn->prepare("INSERT INTO users (name,username,password_hash,role) VALUES (?,?,?,?)");
  $stmt->bind_param("ssss",$name,$user,$hash,$role);
  if($stmt->execute()){ header('Location: ' . route('auth/login.php')); exit; }
  die("هەڵە: ".$conn->error);
}
?>
<!DOCTYPE html><html lang="ku"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= route('assets/css/style.css') ?>"></head><body>
<div class="app"><main class="content" style="margin:0 auto;max-width:420px;padding-top:10vh">
  <div class="card">
    <h2>دروستکردنی ئەدمین</h2>
    <form method="post" class="form-row">
      <input class="input" name="username" placeholder="ناوی بەکارهێنان (admin)" required>
      <input class="input" type="password" name="password" placeholder="وشەی نهێنی" required>
      <button class="btn brand">دروستکردن</button>
    </form>
  </div>
</main></div>
</body></html>
