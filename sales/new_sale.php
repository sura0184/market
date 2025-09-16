<?php
require __DIR__.'/../include/auth.php';
require __DIR__.'/../config.php';
include __DIR__.'/../include/header.php';

if(!isset($_SESSION['cart'])) $_SESSION['cart']=[]; // each: id,name,price,qty
$is_admin = isset($_SESSION['user']['role']) && $_SESSION['user']['role']==='admin';

// ---------- helpers ----------
function cart_total(){
  $t=0; foreach($_SESSION['cart'] as $it){ $t += $it['qty']*$it['price']; } return $t;
}
function clamp_qty($n){ $n=(int)$n; return ($n<1?1:$n); }
function load_holds($conn){
  $uid = $_SESSION['user']['id'];
  $res = $conn->query("SELECT id, note, created_at FROM held_sales WHERE user_id=".(int)$uid." ORDER BY id DESC LIMIT 20");
  $rows=[]; while($r=$res->fetch_assoc()){ $rows[]=$r; } return $rows;
}

// ---------- actions ----------
if($_SERVER['REQUEST_METHOD']==='POST'){

  // clear all
  if(isset($_POST['clear'])){
    $_SESSION['cart'] = [];
    header('Location: '.route('sales/new_sale.php?active=sell')); exit;
  }

  // add item (by barcode OR selected product_id OR unique exact name)
  if(isset($_POST['add'])){
    $bc     = trim($_POST['barcode'] ?? '');
    $pid    = (int)($_POST['product_id'] ?? 0);
    $pname  = trim($_POST['product_name'] ?? '');
    $qty    = clamp_qty($_POST['qty'] ?? 1);
    $ovr    = isset($_POST['override_price']) ? (int)$_POST['override_price'] : null;

    $product = null;

    if($bc !== ''){
      $stmt = $conn->prepare("SELECT id,name,price_iqd FROM products WHERE barcode=? LIMIT 1");
      $stmt->bind_param("s",$bc); $stmt->execute(); $product = $stmt->get_result()->fetch_assoc();
    }
    if(!$product && $pid > 0){
      $stmt = $conn->prepare("SELECT id,name,price_iqd FROM products WHERE id=? LIMIT 1");
      $stmt->bind_param("i",$pid); $stmt->execute(); $product = $stmt->get_result()->fetch_assoc();
    }
    if(!$product && $pname !== ''){
      $stmt = $conn->prepare("SELECT id,name,price_iqd FROM products WHERE name=? LIMIT 2");
      $stmt->bind_param("s",$pname); $stmt->execute(); $rs = $stmt->get_result();
      if($rs->num_rows === 1){ $product = $rs->fetch_assoc(); }
    }

    if($product){
      $price = (int)$product['price_iqd'];
      if($is_admin && $ovr!==null && $ovr>=0){ $price = $ovr; } // admin-only override

      // if same product already in cart, just bump qty
      $merged = false;
      foreach($_SESSION['cart'] as &$it){
        if($it['id']==(int)$product['id']){
          $it['qty'] += $qty;
          if($is_admin && $ovr!==null && $ovr>=0) $it['price'] = $price;
          $merged = true; break;
        }
      }
      unset($it);

      if(!$merged){
        $_SESSION['cart'][] = [
          'id'    => (int)$product['id'],
          'name'  => $product['name'],
          'price' => $price,
          'qty'   => $qty
        ];
      }
    } else {
      $err = "کاڵا نەدۆزرایەوە (بارکۆد یان ناو/هەڵبژاردن ڕاست بکەوە)";
    }
  }

  // increase/decrease/remove line
  if(isset($_POST['inc'], $_POST['idx'])){ $idx=(int)$_POST['idx']; if(isset($_SESSION['cart'][$idx])) $_SESSION['cart'][$idx]['qty']++; }
  if(isset($_POST['dec'], $_POST['idx'])){ $idx=(int)$_POST['idx']; if(isset($_SESSION['cart'][$idx])) $_SESSION['cart'][$idx]['qty']=max(1,$_SESSION['cart'][$idx]['qty']-1); }
  if(isset($_POST['remove'], $_POST['idx'])){ $idx=(int)$_POST['idx']; if(isset($_SESSION['cart'][$idx])) array_splice($_SESSION['cart'],$idx,1); }

  // admin: update price on line
  if($is_admin && isset($_POST['update_price'], $_POST['idx'])){
    $idx=(int)$_POST['idx']; $np = (int)($_POST['new_price'] ?? -1);
    if(isset($_SESSION['cart'][$idx]) && $np>=0){ $_SESSION['cart'][$idx]['price'] = $np; }
  }

  // HOLD current cart
  if(isset($_POST['hold'])){
    if(!count($_SESSION['cart'])){
      $err = "هیچ کاڵایەک لە کارتەکەدا نییە بۆ پارک کردن.";
    } else {
      $note = trim($_POST['note'] ?? '');
      $uid = $_SESSION['user']['id'];
      $conn->begin_transaction();
      try{
        $stmt = $conn->prepare("INSERT INTO held_sales (user_id, note) VALUES (?,?)");
        $stmt->bind_param("is",$uid,$note); $stmt->execute();
        $hold_id = $stmt->insert_id;

        $stmt2 = $conn->prepare("INSERT INTO held_sale_items (hold_id,product_id,qty,price_iqd) VALUES (?,?,?,?)");
        foreach($_SESSION['cart'] as $it){
          $pid=$it['id']; $q=$it['qty']; $pr=$it['price'];
          $stmt2->bind_param("iiii",$hold_id,$pid,$q,$pr); $stmt2->execute();
        }
        $conn->commit();
        $_SESSION['cart']=[];
        $ok = "کارت پارک کرا (ID: $hold_id) ✅";
      }catch(Exception $e){
        $conn->rollback();
        $err = "نەتوانرا کارت پارک بکرێت: ".$e->getMessage();
      }
    }
  }

  // RESUME a hold
  if(isset($_POST['resume']) && isset($_POST['hold_id'])){
    $hid = (int)$_POST['hold_id'];
    // load items for this hold & make current cart = hold items
    $res = $conn->query("SELECT h.user_id FROM held_sales h WHERE h.id=".$hid." LIMIT 1");
    if($res && ($row=$res->fetch_assoc()) && (int)$row['user_id']===$_SESSION['user']['id']){
      $_SESSION['cart']=[];
      $rs = $conn->query("SELECT product_id, qty, price_iqd FROM held_sale_items WHERE hold_id=".$hid);
      while($r=$rs->fetch_assoc()){
        // also fetch product name for display
        $p = $conn->query("SELECT name FROM products WHERE id=".(int)$r['product_id']." LIMIT 1")->fetch_assoc();
        $_SESSION['cart'][] = [
          'id'    => (int)$r['product_id'],
          'name'  => $p ? $p['name'] : ('#'.$r['product_id']),
          'price' => (int)$r['price_iqd'],
          'qty'   => (int)$r['qty']
        ];
      }
      $ok = "کارت گەڕایەوە لە پارک";
    } else {
      $err = "ئەم پارکە بۆ تۆ نییە یان بوونی نییە.";
    }
  }

  // DELETE a hold
  if(isset($_POST['delete_hold']) && isset($_POST['hold_id'])){
    $hid = (int)$_POST['hold_id'];
    $conn->query("DELETE hs, hi FROM held_sales hs LEFT JOIN held_sale_items hi ON hi.hold_id=hs.id WHERE hs.id=".$hid." AND hs.user_id=".$_SESSION['user']['id']);
    $ok = "کارت پارک کراو سڕایەوە";
  }

  // checkout (finalize sale) → print receipt
  if(isset($_POST['checkout'])){
    $total = cart_total();
    if($total<=0){ $err="کارت بەتاڵە."; }
    else {
      $conn->begin_transaction();
      try{
        $stmt = $conn->prepare("INSERT INTO sales (user_id,total_iqd) VALUES (?,?)");
        $uid = $_SESSION['user']['id']; $ti = $total;
        $stmt->bind_param("ii",$uid,$ti); $stmt->execute();
        $sale_id = $stmt->insert_id;

        $stmt2 = $conn->prepare("INSERT INTO sale_items (sale_id,product_id,qty,price_iqd) VALUES (?,?,?,?)");
        foreach($_SESSION['cart'] as $it){
          $pid=$it['id']; $q=$it['qty']; $pr=$it['price'];
          $stmt2->bind_param("iiii",$sale_id,$pid,$q,$pr); $stmt2->execute();
          $conn->query("UPDATE products SET stock = stock - ".(int)$q." WHERE id=".(int)$pid);
        }
        
        $conn->commit();
        $_SESSION['cart']=[];
        $_SESSION['last_sale_id'] = $sale_id;
        // redirect to print receipt (58mm by default)
        header("Location: ".route("receipts/print.php?sale_id=".$sale_id."&size=58"));
        exit;
      }catch(Exception $e){
        $conn->rollback();
        $err = "هەڵە ڕوویدا: ".$e->getMessage();
      }
    }
  }
}
$holds = load_holds($conn);
?>
<style>
  .btn.icon{ padding:6px 10px; }
  .warn {padding:8px;border-radius:10px;margin-top:8px}
  .warn.expired{background:#ffe5e5;color:#8a1c1c;border:1px solid #f2b9b9}
  .warn.near{background:#fff5dd;color:#8a6a1c;border:1px solid #f0dfaa}
  .pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;border:1px solid var(--border)}
</style>

<div class="card">
  <h2>🧾 فرۆشتن</h2>

  <?php if(!empty($err)): ?><p style="color:#d33"><?= htmlspecialchars($err) ?></p><?php endif; ?>
  <?php if(!empty($ok)): ?><p class="badge"><?= htmlspecialchars($ok) ?></p><?php endif; ?>

  <!-- Add area (your existing barcode/name add UI stays the same) -->
  <form method="post" id="sellForm" autocomplete="off">
    <div class="form-row">
      <input class="input" type="text" name="barcode" id="barcode" placeholder="بارکۆد (سکان/نووسین)" style="min-width:220px">
      <input class="input" type="text" name="product_name" id="product_name" placeholder="گەڕان بە ناو" style="min-width:260px">
      <input type="hidden" name="product_id" id="product_id">
      <input class="input" type="number" step="1" name="qty" id="qty" value="1" placeholder="دانە" style="width:110px">
      <?php if($is_admin): ?>
        <input class="input" type="number" step="1" min="0" name="override_price" id="override_price" placeholder="نرخی تایبەتی (ADM)" style="width:160px">
      <?php endif; ?>
      <button class="btn brand" name="add">زیادکردن</button>
      <button class="btn" name="clear" formnovalidate>سڕینەوە</button>
    </div>
    <div id="expWarn" style="display:none"></div>
    <div id="searchResults" class="card" style="display:none;position:absolute;z-index:10;max-width:520px"></div>
  </form>

  <!-- CART TABLE -->
  <table class="table" style="margin-top:12px">
    <thead>
      <tr>
        <th>#</th><th>کاڵا</th><th style="width:170px">دانە</th><th>نرخ</th><th>کۆی گشتی</th><th>کردار</th>
      </tr>
    </thead>
    <tbody>
<?php
$total = 0; $i=0;
foreach($_SESSION['cart'] as $idx=>$it){
  $line = $it['qty'] * $it['price']; $total += $line;
  echo "<tr>";
  echo "<td>".(++$i)."</td>";
  echo "<td>".htmlspecialchars($it['name'])."</td>";

  echo "<td>";
  echo "<form method='post' style='display:inline-block;margin-right:6px'><input type='hidden' name='idx' value='".$idx."'><button class='btn icon' name='dec'>−</button></form>";
  echo "<span style='display:inline-block;min-width:36px;text-align:center'>".$it['qty']."</span>";
  echo "<form method='post' style='display:inline-block;margin-left:6px'><input type='hidden' name='idx' value='".$idx."'><button class='btn icon' name='inc'>+</button></form>";
  echo "</td>";

  echo "<td><script>document.write(formatIQD(".(int)$it['price']."))</script>";
  if($is_admin){
    echo "<form method='post' style='margin-top:6px;display:flex;gap:6px;align-items:center'>";
    echo "<input type='hidden' name='idx' value='".$idx."'>";
    echo "<input class='input' type='number' name='new_price' min='0' step='1' placeholder='نرخی نوێ' style='width:120px'>";
    echo "<button class='btn' name='update_price'>گۆرانکاری</button>";
    echo "</form>";
  }
  echo "</td>";

  echo "<td><script>document.write(formatIQD(".(int)$line."))</script></td>";
  echo "<td><form method='post'><input type='hidden' name='idx' value='".$idx."'><button class='btn' name='remove'>سڕینەوە</button></form></td>";
  echo "</tr>";
}
?>
    </tbody>
    <tfoot>
      <tr>
        <th colspan="4" style="text-align:end">کۆی گشتی</th>
        <th><script>document.write(formatIQD(<?= (int)$total ?>))</script></th>
        <th></th>
      </tr>
    </tfoot>
  </table>

  <!-- ACTIONS: CHECKOUT / HOLD  -->
  <form method="post" style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap">
    <button class="btn brand" name="checkout">تۆمارکردن + چاپ</button>
    <input class="input" type="text" name="note" placeholder="تێبینی بۆ پارک (هەڵبژاردە)" style="min-width:220px">
    <button class="btn" name="hold">پارککردن</button>
  </form>
</div>

<!-- HOLDS LIST -->
<div class="card">
  <h3>🧺 کارتە پارک کراوەکان</h3>
  <?php if(!count($holds)): ?>
    <p class="currency">هیچ پارکێک نییە.</p>
  <?php else: ?>
    <table class="table">
      <thead><tr><th>#</th><th>ID</th><th>تێبینی</th><th>ڕێکەوت</th><th>کردار</th></tr></thead>
      <tbody>
      <?php $i=1; foreach($holds as $h): ?>
        <tr>
          <td><?= $i++ ?></td>
          <td><?= (int)$h['id'] ?></td>
          <td><?= htmlspecialchars($h['note'] ?? '') ?></td>
          <td><?= htmlspecialchars($h['created_at']) ?></td>
          <td style="display:flex; gap:6px">
            <form method="post">
              <input type="hidden" name="hold_id" value="<?= (int)$h['id'] ?>">
              <button class="btn brand" name="resume">گەڕانەوە</button>
            </form>
            <form method="post" onsubmit="return confirm('دڵنیایت لە سڕینەوەی ئەم پارکە؟');">
              <input type="hidden" name="hold_id" value="<?= (int)$h['id'] ?>">
              <button class="btn" name="delete_hold">سڕینەوە</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php include __DIR__.'/../include/footer.php'; ?>
