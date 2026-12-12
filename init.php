<?php
require __DIR__ . '/../config/koneksi.php';

/* ---------- Helper umum ---------- */
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function inisial($n) { $n = trim((string)$n); return strtoupper(function_exists('mb_substr') ? mb_substr($n, 0, 1) : substr($n, 0, 1)) ?: 'U'; }
function redirect($url) { header('Location: ' . $url); exit; }
function flash($msg, $type = 'success') { $_SESSION['flash'][] = ['m' => $msg, 't' => $type]; }
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function user() { return $_SESSION['user'] ?? null; }
function is_admin() { return (user()['role'] ?? '') === 'Admin'; }
function require_admin() {
    if (!is_admin()) { flash('Halaman ini hanya untuk Administrator.', 'warning'); redirect('index.php'); }
}

const BULAN = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
function tgl($d) {
    if (!$d) return '-';
    $t = strtotime($d);
    return date('d', $t) . ' ' . BULAN[(int)date('n', $t)] . ' ' . date('Y', $t);
}
function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function badge_kondisi($k) {
    $map = ['Baik' => 'success', 'Rusak' => 'danger', 'Dalam Perbaikan' => 'warning'];
    $ic  = ['Baik' => 'check-circle-fill', 'Rusak' => 'x-circle-fill', 'Dalam Perbaikan' => 'tools'];
    return '<span class="chip chip-' . ($map[$k] ?? 'secondary') . '"><i class="bi bi-' . ($ic[$k] ?? 'dot') . '"></i> ' . e($k) . '</span>';
}

/* ---------- Autentikasi & CSRF ---------- */
if (!defined('PUBLIC_PAGE') && !user()) redirect('login.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        flash('Sesi formulir kedaluwarsa. Silakan ulangi.', 'warning');
        redirect(defined('PUBLIC_PAGE') ? basename($_SERVER['PHP_SELF']) : basename($_SERVER['PHP_SELF']));
    }
}

/* ---------- Ekspresi SQL stok (dipakai banyak halaman) ---------- */
// Jumlah unit yang sedang dipinjam untuk perangkat p
const SQL_DIPINJAM = "COALESCE((SELECT SUM(dp.jumlah) FROM detail_peminjaman dp JOIN peminjaman pm ON pm.id_peminjaman=dp.id_peminjaman WHERE dp.id_perangkat=p.id_perangkat AND pm.status='Dipinjam'),0)";
