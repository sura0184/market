<?php
// file: include/sidebar.php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once __DIR__ . '/../config.php';
$active = $_GET['active'] ?? '';
?>
<aside class="sidebar">
  <div class="brand">
    <img src="<?= route('assets/img/logo.svg') ?>" alt="Logo">
  </div>
  <nav>
    <a class="<?= $active === 'sell' ? 'active' : '' ?>" href="<?= route('sales/new_sale.php?active=sell') ?>">🧾 فرۆشتن</a>
    <a class="<?= $active === 'add' ? 'active' : '' ?>" href="<?= route('products/add.php?active=add') ?>">➕ زیادکردنی
      کاڵا</a>
    <a class="<?= $active === 'stock' ? 'active' : '' ?>" href="<?= route('inventory/index.php?active=stock') ?>">📦
      مەخزەن</a>
    <a class="<?= $active === 'users' ? 'active' : '' ?>" href="<?= route('users/index.php?active=users') ?>">👥
      بەکارهێنەران</a>
    <a class="<?= $active === 'income' ? 'active' : '' ?>" href="<?= route('reports/income.php?active=income') ?>">💵
      داهات</a>
    <a class="<?= $active === 'settings' ? 'active' : '' ?>" href="<?= route('settings/index.php?active=settings') ?>">⚙️
      ڕێکخستن</a>
    <a href="<?= route('auth/logout.php') ?>">🚪 چونەدەرە</a>
    <a href="<?= route('receipts/print.php?sale_id=' . (int) ($_SESSION['last_sale_id'] ?? 0) . '&size=58') ?>">
      🧾 دوایین ڕەشیڤ
    </a>

  </nav>
  <div class="theme-toggle">
    <button id="themeBtn" type="button">🌞/🌙 گۆڕینی دۆخ</button>
    <div class="currency">ID: ع.د — IQD</div>
  </div>
</aside>