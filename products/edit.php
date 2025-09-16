<?php
require __DIR__ . '/../include/auth.php';
require __DIR__ . '/../config.php';

function is_date($s)
{
    return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $s);
}
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    die('کاڵا نەدۆزرایەوە');
}

$flash = '';
$err = '';

// Load current product
$stmt = $conn->prepare("SELECT id,name,barcode,price_iqd,stock,input_date,expiry_date,image FROM products WHERE id=? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
if (!$p) {
    die('کاڵا بوونی نییە');
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $name = trim($_POST['name'] ?? $p['name']);
    $barcode = trim($_POST['barcode'] ?? $p['barcode']);
    $price = (int) ($_POST['price_iqd'] ?? $p['price_iqd']);
    $stock = (int) ($_POST['stock'] ?? $p['stock']);
    $inDate = $_POST['input_date'] ?? $p['input_date'];
    $exDate = $_POST['expiry_date'] ?? $p['expiry_date'];
    $removeImg = isset($_POST['remove_image']);
    $newImage = $p['image']; // default keep old

    if ($name === '') {
        $err = 'ناوی کاڵا دا بنێ';
    } elseif (!is_date($inDate)) {
        $err = 'بەرواری هاتنە ناو هەڵەیە';
    } elseif ($exDate !== '' && !is_date($exDate)) {
        $err = 'بەرواری بەسەرچوون هەڵەیە';
    } elseif ($exDate !== '' && strtotime($exDate) < strtotime($inDate)) {
        $err = 'بەسەرچوون نابێت پێش هاتنە ناو بێت';
    } else {
        // handle image
        if ($removeImg) {
            // optionally delete old file
            if (!empty($p['image'])) {
                $old = __DIR__ . '/../uploads/' . $p['image'];
                if (is_file($old))
                    @unlink($old);
            }
            $newImage = '';
        }
        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
                $finfo = @mime_content_type($_FILES['image']['tmp_name']);
                $ext = $allowed[$finfo] ?? null;
                if ($ext) {
                    $up = __DIR__ . '/../uploads';
                    if (!is_dir($up))
                        @mkdir($up, 0777, true);
                    $fname = 'prod_' . uniqid() . '.' . $ext;
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $up . '/' . $fname)) {
                        // delete old file if existed
                        if (!empty($p['image'])) {
                            $old = $up . '/' . $p['image'];
                            if (is_file($old))
                                @unlink($old);
                        }
                        $newImage = $fname;
                    } else {
                        $err = 'بارکردنی وێنە شکستی هێنا';
                    }
                } else {
                    $err = 'جۆری وێنە پشتیوانی ناکرێت';
                }
            } else {
                $err = 'هەڵە لە بارکردنی وێنە (کۆد ' . $_FILES['image']['error'] . ')';
            }
        }

        if ($err === '') {
            $exp = ($exDate === '') ? NULL : $exDate;
            $stmt = $conn->prepare("UPDATE products
        SET name=?, barcode=?, price_iqd=?, stock=?, input_date=?, expiry_date=?, image=?
        WHERE id=?");
            $stmt->bind_param("ssiisssi", $name, $barcode, $price, $stock, $inDate, $exp, $newImage, $id);
            if ($stmt->execute()) {
                $flash = 'گۆرانکاری خەزن کرا ✅';
                // reload fresh values
                $stmt2 = $conn->prepare("SELECT id,name,barcode,price_iqd,stock,input_date,expiry_date,image FROM products WHERE id=? LIMIT 1");
                $stmt2->bind_param("i", $id);
                $stmt2->execute();
                $p = $stmt2->get_result()->fetch_assoc();
            } else {
                $err = 'هەڵە: ' . $conn->error;
            }
        }
    }
}

include __DIR__ . '/../include/header.php';
?>
<div class="card">
    <h2>دەستکاریکردنی کاڵا #<?= (int) $p['id'] ?></h2>
    <?php if ($flash): ?>
        <p class="badge"><?= htmlspecialchars($flash) ?></p><?php endif; ?>
    <?php if ($err): ?>
        <p style="color:#d33"><?= htmlspecialchars($err) ?></p><?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="form-row">
        <div style="display:flex; gap:16px; align-items:flex-start; flex-wrap:wrap">
            <div>
                <label class="currency">وێنەی هەنووکەی</label><br>
                <?php if (!empty($p['image'])): ?>
                    <img src="<?= route('uploads/' . $p['image']) ?>" style="width:120px;height:auto;border-radius:6px"><br>
                    <label style="font-size:12px; display:inline-block; margin-top:6px">
                        <input type="checkbox" name="remove_image"> سڕینەوەی وێنە
                    </label>
                <?php else: ?>
                    <span class="currency">وێنە نییە</span>
                <?php endif; ?>
            </div>
            <div style="min-width:260px">
                <label class="currency">وێنەی نوێ (هەڵبژاردە)</label>
                <input class="input" type="file" name="image" accept="image/*">
            </div>
        </div>

        <input class="input" type="text" name="name" value="<?= htmlspecialchars($p['name']) ?>" placeholder="ناوی کاڵا"
            required>
        <input class="input" type="text" name="barcode" value="<?= htmlspecialchars($p['barcode']) ?>"
            placeholder="بارکۆد">
        <input class="input" type="number" name="price_iqd" value="<?= (int) $p['price_iqd'] ?>" placeholder="نرخ/ع.د"
            min="0" required>
        <input class="input" type="number" name="stock" value="<?= (int) $p['stock'] ?>" placeholder="دانەی لەبەرگە"
            min="0" required>
        <input class="input" type="date" name="input_date" value="<?= htmlspecialchars($p['input_date']) ?>" required>
        <input class="input" type="date" name="expiry_date" value="<?= htmlspecialchars($p['expiry_date'] ?? '') ?>"
            placeholder="بەسەرچوون (هەڵبژاردە)">
        <div style="display:flex; gap:8px; flex-wrap:wrap">
            <button class="btn brand" name="save">خەزن</button>
            <a class="btn" href="<?= route('products/index.php') ?>">گەڕانەوە</a>
        </div>
    </form>
</div>
<?php include __DIR__ . '/../include/footer.php'; ?>