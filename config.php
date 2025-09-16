<?php
// file: config.php
// --- DB (XAMPP defaults) ---
$DB_HOST = "127.0.0.1";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "yanou_pos";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_errno) {
  die("DB failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// --- Project Root URL (ALWAYS the folder where THIS config.php lives) ---
$docroot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])), '/');
$projdir = rtrim(str_replace('\\', '/', realpath(__DIR__)), '/');
$BASE_URL = substr($projdir, strlen($docroot));
if ($BASE_URL === false)
  $BASE_URL = '';
$BASE_URL = $BASE_URL ? $BASE_URL : ''; // "" if in webroot, else "/yanou-pos"

// --- helper to build URLs safely ---
if (!function_exists('route')) {
  function route($path)
  {
    global $BASE_URL;
    return rtrim($BASE_URL, '/') . '/' . ltrim($path, '/');
  }
}

