<?php
// file: include/header.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config.php';
?>
<!DOCTYPE html>
<html lang="ku">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>یانۆ مارکێت | POS</title>
<link rel="stylesheet" href="<?= route('assets/css/style.css') ?>">
<script defer src="<?= route('assets/js/app.js') ?>"></script>
</head>
<body>
<div class="app">
  <?php include __DIR__.'/sidebar.php'; ?>
  <main class="content">
    <header class="topbar">
      <h1>یانۆ مارکێت — سیستەمی کاشێر</h1>
      <div class="spacer"></div>
      <?php if(isset($_SESSION['user'])): ?>
        <div class="user-box">👤 <?= htmlspecialchars($_SESSION['user']['name']) ?></div>
      <?php endif; ?>
    </header>
    <section class="page">
