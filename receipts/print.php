<?php
require __DIR__.'/../include/auth.php';
require __DIR__.'/../config.php';

// inputs
$sale_id = (int)($_GET['sale_id'] ?? 0);
$size = strtolower($_GET['size'] ?? '58'); // '58' or 'a4'

// shop name from settings
$market = 'یانۆ مارکێت';
$r=$conn->query("SELECT value FROM settings WHERE `key`='market_name'")->fetch_assoc();
if($r && !empty($r['value'])) $market = $r['value'];

// fetch sale + user
$stmt = $conn->prepare("SELECT s.id, s.total_iqd, s.created_at, u.name AS cashier
                        FROM sales s 
                        JOIN users u ON u.id=s.user_id
                        WHERE s.id=? LIMIT 1");
$stmt->bind_param("i",$sale_id);
$stmt->execute();
$s = $stmt->get_result()->fetch_assoc();
if(!$s){ die("Sale not found"); }

// fetch items
$it = $conn->query("SELECT si.product_id, si.qty, si.price_iqd, p.name 
                    FROM sale_items si 
                    LEFT JOIN products p ON p.id=si.product_id
                    WHERE si.sale_id=".$sale_id);

function fmtIQD($n){
  return number_format((int)$n, 0, '.', ',') . ' ع.د';
}
?>
<!DOCTYPE html>
<html lang="ku">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>ڕەشیڤ — <?= htmlspecialchars($market) ?></title>

<style>
  :root{ --fg:#111; --muted:#666; --border:#ddd; }
  body{ color:var(--fg); font-family: Arial, sans-serif; margin:0; padding:0; }
  .ticket{ margin:0 auto; }
  .center{text-align:center}
  .muted{color:var(--muted); font-size:12px}
  table{ width:100%; border-collapse:collapse; }
  th,td{ padding:6px 0; border-bottom:1px dashed var(--border); font-size:12px; }
  .total-row td{ border-top:2px solid #000; border-bottom:none; font-weight:bold; }
  .big{ font-size:16px; font-weight:bold; }
  .right{text-align:right}
  .nowrap{white-space:nowrap}

  /* 58mm thermal */
  <?php if($size==='58'): ?>
    @page { size: 58mm auto; margin: 6mm; }
    .ticket{ width: 48mm; padding:0; }
    .big{ font-size:14px; }
  <?php else: /* A4 */ ?>
    @page { size: A4; margin: 12mm; }
    .ticket{ width: 210mm; max-width:520px; padding: 8mm; border:1px solid var(--border); border-radius:8px; margin-top:12mm; }
    th,td{ font-size:14px; }
    .big{ font-size:18px; }
  <?php endif; ?>
</style>
</head>
<body>
<div class="ticket">
  <div class="center big"><?= htmlspecialchars($market) ?></div>
  <div class="center muted">ڕەشیڤی فرۆشتن</div>
  <hr>
  <div style="display:flex; justify-content:space-between; font-size:12px">
    <div>ناوی کاشێر: <?= htmlspecialchars($s['cashier']) ?></div>
    <div class="nowrap"><?= htmlspecialchars($s['created_at']) ?></div>
  </div>
  <div>ژمارەی ڕەشیڤ: #<?= (int)$s['id'] ?></div>

  <table style="margin-top:8px">
    <thead>
      <tr><th>کاڵا</th><th class="right">دانە</th><th class="right">نرخ</th><th class="right">کۆی</th></tr>
    </thead>
    <tbody>
      <?php while($row=$it->fetch_assoc()): 
        $line = (int)$row['qty'] * (int)$row['price_iqd']; ?>
        <tr>
          <td><?= htmlspecialchars($row['name'] ?? ('#'.$row['product_id'])) ?></td>
          <td class="right"><?= (int)$row['qty'] ?></td>
          <td class="right"><?= fmtIQD($row['price_iqd']) ?></td>
          <td class="right"><?= fmtIQD($line) ?></td>
        </tr>
      <?php endwhile; ?>
      <tr class="total-row"><td colspan="3" class="right">کۆی گشتی</td><td class="right"><?= fmtIQD($s['total_iqd']) ?></td></tr>
    </tbody>
  </table>

  <div class="center muted" style="margin-top:6px">سوپاس بۆ کڕینەکەت 😊</div>

  <?php if($size==='58'): ?>
    <div class="center muted" style="margin-top:6px">چاپ: 58mm</div>
  <?php else: ?>
    <div class="center muted" style="margin-top:6px">چاپ: A4</div>
  <?php endif; ?>
</div>

<script>
  // auto print
  window.addEventListener('load', ()=>{
    window.print();
  });
</script>
</body>
</html>
