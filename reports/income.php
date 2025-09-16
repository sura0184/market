<?php
require __DIR__.'/../include/auth.php';
require __DIR__.'/../config.php';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
include __DIR__.'/../include/header.php';
$stmt=$conn->prepare("SELECT COALESCE(SUM(total_iqd),0) s FROM sales WHERE DATE(created_at) BETWEEN ? AND ?");
$stmt->bind_param("ss",$from,$to); $stmt->execute(); $s=$stmt->get_result()->fetch_assoc()['s'] ?? 0;
?>
<div class="card">
  <h2>💵 داهات</h2>
  <form method="get" class="form-row">
    <input class="input" type="date" name="from" value="<?= htmlspecialchars($from) ?>">
    <input class="input" type="date" name="to" value="<?= htmlspecialchars($to) ?>">
    <button class="btn brand">پشکنین</button>
  </form>
  <h3><script>document.write(formatIQD(<?= (int)$s ?>))</script></h3>
</div>
<?php include __DIR__.'/../include/footer.php'; ?>
