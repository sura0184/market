<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require __DIR__.'/../config.php';
if(isset($_SESSION['user'])){ header('Location: ' . route('index.php')); exit(); }
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $user=trim($_POST['username'] ?? '');
  $pass=$_POST['password'] ?? '';
  $stmt=$conn->prepare("SELECT id,name,username,password_hash,role FROM users WHERE username=? LIMIT 1");
  $stmt->bind_param("s",$user); $stmt->execute(); $u=$stmt->get_result()->fetch_assoc();
  if($u && password_verify($pass,$u['password_hash'])){
    $_SESSION['user']=['id'=>$u['id'],'name'=>$u['name'],'role'=>$u['role']];
    header('Location: ' . route('index.php')); exit();
  } else { $error='ناوی بەکارهێنان یان وشەی نهێنی هەڵەیە'; }
}
?>
<!DOCTYPE html><html lang="ku"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>چوونەژوورەوە — یانۆ مارکێت</title>
<link rel="stylesheet" href="<?= route('assets/css/style.css') ?>">
<script defer src="<?= route('assets/js/app.js') ?>"></script>
</head><body>
<div class="app">
  <main class="content" style="margin:0 auto;max-width:420px;padding-top:10vh">
    <div class="card">
      <h2>چوونەژوورەوە</h2>
      <?php if($error): ?><p style="color:red"><?= htmlspecialchars($error) ?></p><?php endif; ?>
      <form method="post" class="form-row">
        <input class="input" name="username" placeholder="ناوی بەکارهێنان" required>
        <input class="input" type="password" name="password" placeholder="وشەی نهێنی" required>
        <button class="btn brand" type="submit">چوونەژوورەوە</button>
      </form>
      <p class="currency">ئەدمین نییە؟ <a href="<?= route('auth/seed.php') ?>">دروستکردنی ئەدمین</a></p>
    </div>
  </main>
</div>
</body></html>
