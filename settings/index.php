<?php
require __DIR__.'/../include/auth.php';
require __DIR__.'/../config.php';
include __DIR__.'/../include/header.php';
?>
<div class="card">
  <h2>⚙️ ڕێکخستن</h2>
  <form method="post" class="form-row">
    <input class="input" type="text" name="market_name" placeholder="ناوی مارکێت" value="<?php
      $r=$conn->query("SELECT value FROM settings WHERE `key`='market_name'")->fetch_assoc();
      echo htmlspecialchars($r['value'] ?? 'یانۆ مارکێت');
    ?>">
    <button class="btn brand" name="save">خەزن</button>
  </form>
<?php
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save'])){
  $name=trim($_POST['market_name']);
  $conn->query("INSERT INTO settings (`key`,`value`) VALUES ('market_name','". $conn->real_escape_string($name) ."')
                ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)");
  echo "<p class='badge'>خەزن کرا ✅</p>";
}
?>
</div>
<?php include __DIR__.'/../include/footer.php'; ?>
