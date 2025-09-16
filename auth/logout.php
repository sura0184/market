<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require __DIR__.'/../config.php';
session_destroy();
header('Location: ' . route('auth/login.php'));
exit();
