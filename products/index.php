<?php
require __DIR__.'/../include/auth.php';
require __DIR__.'/../config.php';
include __DIR__.'/../include/header.php';
$res=$conn->query("SELECT id,name,barcode,price_iqd,stock,image FROM products ORDER BY id DESC LIMIT 200");
?>
<div class="card">
  <h2>کاڵاکان</h2>
  <p><a class="btn brand" href="<?= route('products/add.php?active=add') ?>">➕ زیادکردنی کاڵا</a></p>
  <table class="table">
    <thead><tr><th>#</th><th>وێنە</th><th>ناو</th><th>بارکۆد</th><th>نرخ</th><th>مەخزەن</th><th>کردار</th></tr></thead>
    <tbody>
      <?php $i=1; while($r=$res->fetch_assoc()): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td>
          <?php if(!empty($r['image'])): ?>
            <img src="<?= route('uploads/'.$r['image']) ?>" style="width:50px;height:auto;border-radius:4px">
          <?php else: ?><span class="currency">-</span><?php endif; ?>
        </td>
        <td><?= htmlspecialchars($r['name']) ?></td>
        <td><?= htmlspecialchars($r['barcode']) ?></td>
        <td><script>document.write(formatIQD(<?= (int)$r['price_iqd'] ?>))</script></td>
        <td><?= (int)$r['stock'] ?></td>
        <td><a class="btn" href="<?= route('products/edit.php?id='.(int)$r['id']) ?>">دەستکاریکردن</a></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>
<?php include __DIR__.'/../include/footer.php'; ?>
