<?php
// file: products/search_api.php
require __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');
if ($q === '') { echo json_encode(['ok'=>true,'items'=>[]]); exit; }

// search by name or barcode (prefix match first, then contains)
$sql = "
  SELECT id, name, barcode, price_iqd, stock
  FROM products
  WHERE name LIKE CONCAT(?, '%') OR barcode LIKE CONCAT(?, '%')
  ORDER BY 
    (CASE WHEN barcode = ? THEN 0 ELSE 1 END),         -- exact barcode top
    (CASE WHEN name    = ? THEN 0 ELSE 1 END),         -- exact name top
    name ASC
  LIMIT 10
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssss", $q, $q, $q, $q);
$stmt->execute();
$res = $stmt->get_result();

$items = [];
while ($r = $res->fetch_assoc()) {
  $items[] = [
    'id'      => (int)$r['id'],
    'name'    => $r['name'],
    'barcode' => $r['barcode'],
    'price'   => (int)$r['price_iqd'],
    'stock'   => (int)$r['stock'],
  ];
}
echo json_encode(['ok'=>true,'items'=>$items]);
