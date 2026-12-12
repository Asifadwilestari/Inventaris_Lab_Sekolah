<?php
require 'config/koneksi.php';
$_SESSION = [];
session_destroy();
session_start();
$_SESSION['flash'][] = ['m' => 'Anda berhasil keluar.', 't' => 'info'];
header('Location: login.php');
exit;
