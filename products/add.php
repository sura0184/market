<?php
require __DIR__.'/../include/auth.php';
require __DIR__.'/../config.php';
include __DIR__.'/../include/header.php';

/* Helpers */
function clean_int($v){ $v = trim((string)$v); return ($v === '' ? 0 : (int)$v); }
function is_date($s){ return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$s); }

$flash = ''; $err = '';

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save'])){
  $name   = trim($_POST['name'] ?? '');
  $bc     = trim($_POST['barcode'] ?? '');
  $price  = clean_int($_POST['price_iqd'] ?? '');
  $stock  = clean_int($_POST['stock'] ?? '');
  $inDate = $_POST['input_date'] ?? date('Y-m-d');
  $exDate = $_POST['expiry_date'] ?? '';            // optional
  $imagePath = '';                                  // store '' when no image

  // Basic validations
  if($name === '') { $err = 'ناوی کاڵا دا بنێ'; }
  elseif(!is_date($inDate)) { $err = 'بەرواری هاتنە ناو هەڵەیە'; }
  elseif($exDate !== '' && !is_date($exDate)) { $err = 'بەرواری بەسەرچوون هەڵەیە'; }
  elseif($exDate !== '' && strtotime($exDate) < strtotime($inDate)) { $err = 'بەسەرچوون نابێت پێش هاتنە ناو بێت'; }
  elseif($price < 0 || $stock < 0) { $err = 'نرخ/دانە نابێت منفی بێت'; }
  else {
    /* Handle image upload (optional) */
    if(!empty($_FILES['image']) && ($_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE)){
      if($_FILES['image']['error'] !== UPLOAD_ERR_OK){
        $err = 'هەڵە لە بارکردنی وێنە (کۆد '.$_FILES['image']['error'].')';
      } else {
        // Check type & size
        $allowed = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/gif'=>'gif', 'image/webp'=>'webp'];
        $finfo = @mime_content_type($_FILES['image']['tmp_name']);
        $ext = $allowed[$finfo] ?? null;
        $maxBytes = 2 * 1024 * 1024; // 2MB

        if(!$ext){ $err = 'جۆری وێنە پشتیوانی ناکرێت (تەنها: JPG/PNG/GIF/WebP)'; }
        elseif($_FILES['image']['size'] > $maxBytes){ $err = 'قەبارەی وێنە زۆر گەورەیە (سنوور 2MB)'; }
        else {
          $upDir = __DIR__ . '/../uploads';
          if(!is_dir($upDir)) @mkdir($upDir, 0777, true);
          $fname = 'prod_' . uniqid() . '.' . $ext;
          $dest = $upDir . '/' . $fname;
          if(move_uploaded_file($_FILES['image']['tmp_name'], $dest)){
            $imagePath = $fname; // save filename
          } else {
            $err = 'نەتوانرا وێنە بخێرایی بگوازرێتەوە (permissions)';
          }
        }
      }
    }
  }

  if($err===''){
    // Prepare expiry (NULL when empty)
    $exp = ($exDate==='') ? NULL : $exDate;

    // Insert (7 columns incl. image)
    $stmt = $conn->prepare("INSERT INTO products
      (name, barcode, price_iqd, stock, input_date, expiry_date, image)
      VALUES ($name,$bc,$price,$stock,$inDate,$exp,$imagePath)");

    // Ensure imagePath is a string (empty string if none)
    if($imagePath === null) $imagePath = '';

    $stmt->bind_param(
      "ssiisss",
      $name,            // s
      $bc,              // s
      $price,           // i
      $stock,           // i
      $inDate,          // s
      $exp,             // s (or NULL)
      $imagePath        // s ('' if not uploaded)
    );

    if($stmt->execute()){
      $flash = 'کاڵا زیاد کرا ✅';
    } else {
      $err = 'هەڵە لە تۆمارکردن: ' . $conn->error;
    }
  }
}
?>
<div class="card">
  <h2>➕ زیادکردنی کاڵا</h2>
  <?php if($flash): ?><p class="badge"><?= htmlspecialchars($flash) ?></p><?php endif; ?>
  <?php if($err): ?><p style="color:#d33"><?= htmlspecialchars($err) ?></p><?php endif; ?>

  <!-- IMPORTANT: enctype for file uploads -->
  <form method="post" enctype="multipart/form-data" class="form-row">
    <input class="input" type="text" name="name" placeholder="ناوی کاڵا" required>
    <input class="input" type="text" name="barcode" placeholder="بارکۆد (هەڵبژاردە)">
    <input class="input" type="number" name="price_iqd" placeholder="نرخ/ع.د" min="0" required>
    <input class="input" type="number" name="stock" placeholder="دانەی لەبەرگە" min="0" required>

    <input class="input" type="date" name="input_date" value="<?= date('Y-m-d') ?>" required>
    <input class="input" type="date" name="expiry_date" placeholder="تاریخی بەسەرچوون (هەڵبژاردە)">

    <input class="input" type="file" name="image" accept="image/*">

    <button class="btn brand" name="save">تۆمار</button>
  </form>
</div>

<div class="card">
  <h3>لیستی کاڵاکان</h3>
  <table class="table">
    <thead>
      <tr>
        <th>#</th><th>وێنە</th><th>ناو</th><th>بارکۆد</th>
        <th>نرخ</th><th>مەخزەن</th><th>هاتنە ناو</th><th>بەسەرچوون</th>
      </tr>
    </thead>
    <tbody>
<?php
$res=$conn->query("SELECT id,name,barcode,price_iqd,stock,input_date,expiry_date,image FROM products ORDER BY id DESC LIMIT 50");
$i=1; $today=date('Y-m-d');
while($row=$res->fetch_assoc()){
  $exp = $row['expiry_date']; $expClass='';
  if($exp){
    if($exp < $today) $expClass = "style='color:#d33;font-weight:600'";
    elseif($exp <= date('Y-m-d', strtotime('+14 days'))) $expClass = "style=\"color:#b68900\"";
  }
  echo "<tr>";
  echo "<td>".($i++)."</td>";
  echo "<td>";
    if(!empty($row['image'])){
      echo "<img src='".route('uploads/'.$row['image'])."' alt='' style='width:50px;height:auto;border-radius:4px'>";
    } else {
      echo "<span class='currency'>-</span>";
    }
  echo "</td>";
  echo "<td>".htmlspecialchars($row['name'])."</td>";
  echo "<td>".htmlspecialchars($row['barcode'])."</td>";
  echo "<td><script>document.write(formatIQD(".(int)$row['price_iqd']."))</script></td>";
  echo "<td>".(int)$row['stock']."</td>";
  echo "<td>".htmlspecialchars($row['input_date'])."</td>";
  echo "<td ".$expClass.">".htmlspecialchars($row['expiry_date'] ?? '')."</td>";
  echo "</tr>";
}
?>
    </tbody>
  </table>
</div>
<?php include __DIR__.'/../include/footer.php'; ?>
