<?php
require __DIR__.'/include/auth.php';
require __DIR__.'/config.php';
include __DIR__.'/include/header.php';

$today = date('Y-m-d');
$q = $conn->query("SELECT COALESCE(SUM(total_iqd),0) AS s FROM sales WHERE DATE(created_at)='$today'");
$sum = (int)($q ? $q->fetch_assoc()['s'] : 0);
$q2 = $conn->query("SELECT COUNT(*) c FROM products");
$c = (int)($q2?$q2->fetch_assoc()['c']:0);
?>
<div class="card">
  <h2>داشبۆرد</h2>
  <div class="form-row">
    <div class="card" style="flex:1">
      <div>فرۆشنی ئەمرۆ</div>
      <h3 id="todaySale"></h3>
      <script>document.getElementById('todaySale').textContent = formatIQD(<?= $sum ?>);</script>
    </div>
    <div class="card" style="flex:1">
      <div>ژ. کاڵا</div>
      <h3><?= $c ?></h3>
    </div>
  </div>
</div>
<?php include __DIR__.'/include/footer.php'; ?>
