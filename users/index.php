<?php
require __DIR__.'/../include/auth.php';
require __DIR__.'/../config.php';
include __DIR__.'/../include/header.php';
?>
<div class="card">
  <h2>👥 بەکارهێنەران</h2>
  <form method="post" class="form-row">
    <input class="input" type="text" name="name" placeholder="ناو" required>
    <input class="input" type="text" name="username" placeholder="ناوی بەکارهێنان" required>
    <input class="input" type="password" name="password" placeholder="وشەی نهێنی" required>
    <select class="select" name="role">
      <option value="admin">سەرپەرست</option>
      <option value="cashier">کاشێر</option>
      <option value="staff">ستاف</option>
    </select>
    <button class="btn brand" name="create">زیادکردن</button>
  </form>
<?php
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['create'])){
  $name=trim($_POST['name']); $user=trim($_POST['username']); $pass=password_hash($_POST['password'], PASSWORD_BCRYPT);
  $role=$_POST['role'];
  $stmt=$conn->prepare("INSERT INTO users (name,username,password_hash,role) VALUES (?,?,?,?)");
  $stmt->bind_param("ssss",$name,$user,$pass,$role);
  echo $stmt->execute() ? "<p class='badge'>بەکارهێنەر زیاد کرا ✅</p>" : "<p style='color:red'>هەڵە: ".$conn->error."</p>";
}
?>
</div>
<div class="card">
  <table class="table">
    <thead><tr><th>#</th><th>ناو</th><th>ناوی بەکارهێنان</th><th>ڕۆڵ</th></tr></thead>
    <tbody>
<?php
$res=$conn->query("SELECT id,name,username,role FROM users ORDER BY id DESC");
$i=1; while($u=$res->fetch_assoc()){
  echo "<tr><td>".($i++)."</td><td>".htmlspecialchars($u['name'])."</td><td>".htmlspecialchars($u['username'])."</td><td>".htmlspecialchars($u['role'])."</td></tr>";
}
?>
    </tbody>
  </table>
</div>
<?php include __DIR__.'/../include/footer.php'; ?>
