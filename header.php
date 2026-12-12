<?php
$pageTitle = $pageTitle ?? 'Inventaris Lab';
$current = basename($_SERVER['PHP_SELF']);
$terlambat = (int)$pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status='Dipinjam' AND tanggal_jatuh_tempo IS NOT NULL AND tanggal_jatuh_tempo < CURDATE()")->fetchColumn();
$menu = [
  'Utama' => [['index.php','Dashboard','speedometer2','#1d4ed8']],
  'Master Data' => [
    ['kategori.php','Kategori','tags-fill','#be123c'],
    ['lokasi.php','Lokasi','geo-alt-fill','#0f766e'],
    ['perangkat.php','Perangkat','pc-display-horizontal','#b45309'],
  ],
  'Transaksi' => [
    ['peminjaman.php','Peminjaman','arrow-left-right','#3b82f6'],
    ['perawatan.php','Perawatan','tools','#c2410c'],
  ],
  'Laporan' => [['laporan.php','Laporan','file-earmark-bar-graph-fill','#15803d']],
];
if (is_admin()) $menu['Sistem'] = [['pengguna.php','Pengguna','people-fill','#475569']];
$u = user();
$inisial = inisial($u['nama_lengkap'] ?? 'U');
?>
<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | Inventaris Lab Sekolah</title>
  <script>document.documentElement.setAttribute('data-bs-theme', (function(){try{return localStorage.getItem('tema')||'light'}catch(e){return 'light'}})());</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<div class="app-bg"></div>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="sidebar">
  <a href="index.php" class="brand">
    <span class="brand-logo"><i class="bi bi-motherboard-fill"></i></span>
    <span><strong>Inventaris Lab</strong><small>Sekolah</small></span>
  </a>
  <nav class="side-nav">
    <?php foreach ($menu as $grup => $items): ?>
      <div class="side-group"><?= e($grup) ?></div>
      <?php foreach ($items as [$file, $label, $icon, $warna]): ?>
        <a href="<?= $file ?>" class="side-link <?= $current === $file ? 'active' : '' ?>" style="--c:<?= $warna ?>">
          <span class="side-ico"><i class="bi bi-<?= $icon ?>"></i></span>
          <span><?= e($label) ?></span>
          <?php if ($file === 'peminjaman.php' && $terlambat > 0): ?>
            <span class="side-badge" title="Peminjaman terlambat"><?= $terlambat ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <i class="bi bi-stars"></i> Kelola lab jadi lebih mudah &amp; rapi
  </div>
</aside>

<div class="content-wrap">
  <header class="topbar no-print">
    <button class="icon-btn d-lg-none" id="sidebarToggle" aria-label="Menu"><i class="bi bi-list"></i></button>
    <div class="topbar-title">
      <h1><?= e($pageTitle) ?></h1>
      <span class="text-muted small d-none d-sm-inline"><i class="bi bi-calendar3"></i> <?= tgl(date('Y-m-d')) ?></span>
    </div>
    <div class="topbar-actions">
      <button class="icon-btn" id="themeToggle" title="Ganti tema" aria-label="Ganti tema"><i class="bi bi-moon-stars-fill"></i></button>
      <div class="dropdown">
        <button class="user-pill dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
          <span class="avatar"><?= e($inisial) ?></span>
          <span class="d-none d-md-block text-start lh-sm"><strong><?= e($u['nama_lengkap']) ?></strong><small><?= e($u['role']) ?></small></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0">
          <li><a class="dropdown-item" href="profil.php"><i class="bi bi-person-gear me-2"></i>Profil &amp; Password</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
        </ul>
      </div>
    </div>
  </header>
  <main class="page">
