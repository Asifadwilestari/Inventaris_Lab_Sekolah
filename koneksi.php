<?php
if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set('Asia/Jakarta');

$host = 'localhost';
$db   = 'db_inventaris_lab_sekolah';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die('<h3 style="font-family:sans-serif">Koneksi database gagal</h3><p style="font-family:sans-serif">Pastikan MySQL sudah menyala dan file <b>database.sql</b> sudah diimpor.<br><small>' . htmlspecialchars($e->getMessage()) . '</small></p>');
}
