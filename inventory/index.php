<?php
require __DIR__.'/../include/auth.php';
require __DIR__.'/../config.php';
include __DIR__.'/../include/header.php';
?>
<div class="card">
  <h2>📦 مەخزەن</h2>
  <table class="table">
    <thead>
      <tr>
        <th>#</th><th>وێنە</th><th>ناو</th><th>بارکۆد</th>
        <th>نرخ</th><th>مەخزەن</th><th>هاتنە ناو</th><th>بەسەرچوون</th>
      </tr>
    </thead>
    <tbody>
<?php
$res=$conn->query("SELECT id,name,barcode,price_iqd,stock,input_date,expiry_date,image FROM products ORDER BY name ASC");
$i=1; $today=date('Y-m-d');
while($r=$res->fetch_assoc()){
  $exp = $r['expiry_date']; $expClass='';
  if($exp){
    if($exp < $today) $expClass = "style='color:#d33;font-weight:600'";
    elseif($exp <= date('Y-m-d', strtotime('+14 days'))) $expClass = "style=\"color:#b68900\"";
  }
  echo "<tr>";
  echo "<td>".($i++)."</td>";
  echo "<td>";
    if(!empty($r['image'])){
      echo "<img src='".route('uploads/'.$r['image'])."' alt='' style='width:50px;height:auto;border-radius:4px'>";
    } else {
      echo "<span class='currency'>-</span>";
    }
  echo "</td>";
  echo "<td>".htmlspecialchars($r['name'])."</td>";
  echo "<td>".htmlspecialchars($r['barcode'])."</td>";
  echo "<td><script>document.write(formatIQD(".(int)$r['price_iqd']."))</script></td>";
  echo "<td>".(int)$r['stock']."</td>";
  echo "<td>".htmlspecialchars($r['input_date'])."</td>";
  echo "<td ".$expClass.">".htmlspecialchars($r['expiry_date'] ?? '')."</td>";
  echo "</tr>";
}
?>
    </tbody>
  </table>
</div>
<?php include __DIR__.'/../include/footer.php'; ?>
