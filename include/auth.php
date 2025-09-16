<?php
// file: include/auth.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config.php';
if (!isset($_SESSION['user'])) {
  header('Location: ' . route('auth/login.php'));
  exit();
}
