<?php
require 'includes/init.php';
$pageTitle = 'Dashboard';
$useChart = true;
$one = fn($sql) => (int)$pdo->query($sql)->fetchColumn();

$jenis = $one("SELECT COUNT(*) FROM perangkat");
$unit = $one("SELECT COALESCE(SUM(jumlah),0) FROM perangkat");
$tersedia = $one("SELECT COALESCE(SUM(GREATEST(p.jumlah-" . SQL_DIPINJAM . ",0)),0) FROM perangkat p WHERE p.kondisi='Baik'");
$dipinjamUnit = $one("SELECT COALESCE(SUM(dp.jumlah),0) FROM detail_peminjaman dp JOIN peminjaman pm ON pm.id_peminjaman=dp.id_peminjaman WHERE pm.status='Dipinjam'");
$aktif = $one("SELECT COUNT(*) FROM peminjaman WHERE status='Dipinjam'");
$telat = $one("SELECT COUNT(*) FROM peminjaman WHERE status='Dipinjam' AND tanggal_jatuh_tempo IS NOT NULL AND tanggal_jatuh_tempo < CURDATE()");
$masalah = $one("SELECT COALESCE(SUM(jumlah),0) FROM perangkat WHERE kondisi<>'Baik'");
$nKategori = $one("SELECT COUNT(*) FROM kategori");
$nLokasi = $one("SELECT COUNT(*) FROM lokasi");

// Grafik
$kondisi = $pdo->query("SELECT kondisi, SUM(jumlah) n FROM perangkat GROUP BY kondisi")->fetchAll(PDO::FETCH_KEY_PAIR);
$perKategori = $pdo->query("SELECT k.nama_kategori, COALESCE(SUM(p.jumlah),0) n FROM kategori k LEFT JOIN perangkat p ON p.id_kategori=k.id_kategori GROUP BY k.id_kategori ORDER BY n DESC, k.nama_kategori LIMIT 8")->fetchAll();
$tren = $pdo->query("SELECT DATE_FORMAT(tanggal_pinjam,'%Y-%m') ym, COUNT(*) n FROM peminjaman WHERE tanggal_pinjam >= DATE_SUB(DATE_FORMAT(CURDATE(),'%Y-%m-01'), INTERVAL 5 MONTH) GROUP BY ym")->fetchAll(PDO::FETCH_KEY_PAIR);
$labelBulan = $dataBulan = [];
for ($i = 5; $i >= 0; $i--) {
    $t = strtotime("first day of -$i month");
    $labelBulan[] = BULAN[(int)date('n', $t)] . ' ' . date('y', $t);
    $dataBulan[] = (int)($tren[date('Y-m', $t)] ?? 0);
}

// Daftar
$jatuhTempo = $pdo->query("SELECT pm.id_peminjaman, pm.nama_peminjam, pm.tanggal_jatuh_tempo, DATEDIFF(CURDATE(), pm.tanggal_jatuh_tempo) telat,
    GROUP_CONCAT(CONCAT(p.nama_perangkat,' ×',dp.jumlah) SEPARATOR ', ') barang
    FROM peminjaman pm JOIN detail_peminjaman dp ON dp.id_peminjaman=pm.id_peminjaman JOIN perangkat p ON p.id_perangkat=dp.id_perangkat
    WHERE pm.status='Dipinjam' GROUP BY pm.id_peminjaman ORDER BY (pm.tanggal_jatuh_tempo IS NULL), pm.tanggal_jatuh_tempo LIMIT 5")->fetchAll();
$bermasalah = $pdo->query("SELECT nama_perangkat, kondisi, jumlah, keterangan FROM perangkat WHERE kondisi<>'Baik' ORDER BY kondisi, nama_perangkat LIMIT 5")->fetchAll();
$menipis = $pdo->query("SELECT p.nama_perangkat, p.jumlah, GREATEST(p.jumlah-" . SQL_DIPINJAM . ",0) tersedia FROM perangkat p WHERE p.kondisi='Baik' HAVING tersedia <= 1 ORDER BY tersedia, p.nama_perangkat LIMIT 5")->fetchAll();
$rawat = $pdo->query("SELECT r.tanggal, r.jenis, r.keterangan, p.nama_perangkat FROM perawatan r JOIN perangkat p ON p.id_perangkat=r.id_perangkat ORDER BY r.tanggal DESC, r.id_perawatan DESC LIMIT 5")->fetchAll();

$jam = (int)date('G');
$salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
require 'includes/header.php';
?>
<div class="hero mb-4 fade-in">
  <div class="row align-items-center g-3">
    <div class="col-lg-8">
      <h2><?= $salam ?>, <?= e(explode(' ', user()['nama_lengkap'])[0]) ?>! 👋</h2>
      <p>Pantau seluruh perangkat laboratorium, peminjaman, dan perawatan dalam satu tempat.
        <?php if ($telat > 0): ?><br><b><i class="bi bi-alarm-fill"></i> Ada <?= $telat ?> peminjaman yang sudah melewati batas kembali.</b><?php else: ?><br><b><i class="bi bi-emoji-smile"></i> Semua peminjaman aman, tidak ada yang terlambat.</b><?php endif; ?></p>
    </div>
    <div class="col-lg-4 text-lg-end">
      <a href="peminjaman.php" class="btn btn-white me-1"><i class="bi bi-plus-circle-fill me-1"></i> Peminjaman</a>
      <a href="perangkat.php" class="btn btn-white"><i class="bi bi-pc-display-horizontal me-1"></i> Perangkat</a>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php
  $cards = [
    ['Jenis Perangkat', $jenis, 'pc-display-horizontal', 'g-indigo', 'perangkat.php'],
    ['Total Unit', $unit, 'boxes', 'g-sky', 'perangkat.php'],
    ['Stok Tersedia', $tersedia, 'check2-circle', 'g-green', 'perangkat.php'],
    ['Unit Sedang Dipinjam', $dipinjamUnit, 'hourglass-split', 'g-amber', 'peminjaman.php'],
    ['Peminjaman Aktif', $aktif, 'arrow-left-right', 'g-violet', 'peminjaman.php'],
    ['Peminjaman Terlambat', $telat, 'alarm', 'g-red', 'peminjaman.php'],
    ['Unit Bermasalah', $masalah, 'exclamation-triangle', 'g-pink', 'perangkat.php'],
    ['Kategori / Lokasi', $nKategori . ' / ' . $nLokasi, 'diagram-3', 'g-teal', 'kategori.php'],
  ];
  foreach ($cards as $i => [$lbl, $val, $ico, $g, $href]): ?>
    <div class="col-6 col-lg-3 fade-in d<?= $i + 1 ?>">
      <a href="<?= $href ?>" class="stat <?= $g ?>">
        <div class="ico"><i class="bi bi-<?= $ico ?>"></i></div>
        <div class="num" <?= is_int($val) ? 'data-count="' . $val . '"' : '' ?>><?= is_int($val) ? 0 : e($val) ?></div>
        <div class="lbl"><?= e($lbl) ?></div>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-4 fade-in d2"><div class="card h-100 hover-lift"><div class="card-head"><h5><i class="bi bi-pie-chart-fill"></i> Kondisi Perangkat</h5></div><div class="card-body-pad"><div class="chart-box"><canvas id="cKondisi"></canvas></div></div></div></div>
  <div class="col-lg-4 fade-in d3"><div class="card h-100 hover-lift"><div class="card-head"><h5><i class="bi bi-bar-chart-fill"></i> Unit per Kategori</h5></div><div class="card-body-pad"><div class="chart-box"><canvas id="cKategori"></canvas></div></div></div></div>
  <div class="col-lg-4 fade-in d4"><div class="card h-100 hover-lift"><div class="card-head"><h5><i class="bi bi-graph-up-arrow"></i> Peminjaman 6 Bulan</h5></div><div class="card-body-pad"><div class="chart-box"><canvas id="cTren"></canvas></div></div></div></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-6 fade-in d3"><div class="card h-100"><div class="card-head"><h5><i class="bi bi-alarm"></i> Jatuh Tempo Terdekat</h5><a href="peminjaman.php" class="small fw-semibold">Lihat semua</a></div><div class="card-body-pad">
    <?php if (!$jatuhTempo): ?><p class="text-muted text-center py-4 mb-0"><i class="bi bi-emoji-sunglasses fs-2 d-block"></i>Tidak ada peminjaman aktif.</p><?php else: ?>
    <ul class="mini-list"><?php foreach ($jatuhTempo as $j):
      $late = $j['tanggal_jatuh_tempo'] && $j['telat'] > 0; $c = $late ? '#b91c1c' : ($j['tanggal_jatuh_tempo'] ? '#b45309' : '#1d4ed8'); ?>
      <li><span class="mini-ico" style="--c:<?= $c ?>"><i class="bi bi-<?= $late ? 'alarm-fill' : 'person-fill' ?>"></i></span>
        <div class="grow"><strong><?= e($j['nama_peminjam']) ?></strong><small class="text-truncate d-block"><?= e($j['barang']) ?></small></div>
        <?php if (!$j['tanggal_jatuh_tempo']): ?><span class="chip chip-secondary">Tanpa batas</span>
        <?php elseif ($late): ?><span class="chip chip-danger">Telat <?= (int)$j['telat'] ?> hari</span>
        <?php else: ?><span class="chip chip-warning"><?= $j['telat'] == 0 ? 'Hari ini' : (-$j['telat']) . ' hari lagi' ?></span><?php endif; ?></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </div></div></div>

  <div class="col-lg-6 fade-in d4"><div class="card h-100"><div class="card-head"><h5><i class="bi bi-exclamation-triangle-fill"></i> Perangkat Bermasalah</h5><a href="perangkat.php" class="small fw-semibold">Lihat semua</a></div><div class="card-body-pad">
    <?php if (!$bermasalah): ?><p class="text-muted text-center py-4 mb-0"><i class="bi bi-patch-check-fill fs-2 d-block text-success"></i>Semua perangkat dalam kondisi baik.</p><?php else: ?>
    <ul class="mini-list"><?php foreach ($bermasalah as $b): $c = $b['kondisi'] === 'Rusak' ? '#b91c1c' : '#b45309'; ?>
      <li><span class="mini-ico" style="--c:<?= $c ?>"><i class="bi bi-<?= $b['kondisi'] === 'Rusak' ? 'x-octagon-fill' : 'tools' ?>"></i></span>
        <div class="grow"><strong><?= e($b['nama_perangkat']) ?></strong><small class="text-truncate d-block"><?= e($b['keterangan'] ?: 'Tanpa keterangan') ?></small></div>
        <div class="text-end"><?= badge_kondisi($b['kondisi']) ?><small class="d-block text-muted"><?= (int)$b['jumlah'] ?> unit</small></div></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </div></div></div>

  <div class="col-lg-6 fade-in d5"><div class="card h-100"><div class="card-head"><h5><i class="bi bi-battery-half"></i> Stok Hampir Habis</h5></div><div class="card-body-pad">
    <?php if (!$menipis): ?><p class="text-muted text-center py-4 mb-0"><i class="bi bi-box2-heart-fill fs-2 d-block text-success"></i>Stok semua perangkat masih aman.</p><?php else: ?>
    <ul class="mini-list"><?php foreach ($menipis as $m): ?>
      <li><span class="mini-ico" style="--c:<?= $m['tersedia'] == 0 ? '#b91c1c' : '#c2410c' ?>"><i class="bi bi-box-seam-fill"></i></span>
        <div class="grow"><strong><?= e($m['nama_perangkat']) ?></strong><small>Total <?= (int)$m['jumlah'] ?> unit</small></div>
        <span class="chip chip-<?= $m['tersedia'] == 0 ? 'danger' : 'warning' ?>"><?= $m['tersedia'] == 0 ? 'Habis dipinjam' : 'Sisa ' . (int)$m['tersedia'] ?></span></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </div></div></div>

  <div class="col-lg-6 fade-in d6"><div class="card h-100"><div class="card-head"><h5><i class="bi bi-tools"></i> Perawatan Terbaru</h5><a href="perawatan.php" class="small fw-semibold">Lihat semua</a></div><div class="card-body-pad">
    <?php if (!$rawat): ?><p class="text-muted text-center py-4 mb-0">Belum ada riwayat perawatan.</p><?php else: ?>
    <ul class="mini-list"><?php foreach ($rawat as $r): ?>
      <li><span class="mini-ico" style="--c:#c2410c"><i class="bi bi-wrench-adjustable"></i></span>
        <div class="grow"><strong><?= e($r['nama_perangkat']) ?></strong><small class="text-truncate d-block"><?= e($r['keterangan']) ?></small></div>
        <div class="text-end"><span class="chip chip-info"><?= e($r['jenis']) ?></span><small class="d-block text-muted"><?= tgl($r['tanggal']) ?></small></div></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </div></div></div>
</div>

<?php
$extraScript = '<script>
(function(){
  var K = ' . json_encode(['Baik' => (int)($kondisi['Baik'] ?? 0), 'Rusak' => (int)($kondisi['Rusak'] ?? 0), 'Dalam Perbaikan' => (int)($kondisi['Dalam Perbaikan'] ?? 0)]) . ',
      KAT = ' . json_encode($perKategori, JSON_HEX_TAG) . ',
      BL = ' . json_encode($labelBulan) . ', DB = ' . json_encode($dataBulan) . ', charts = [];
  function css(v){ return getComputedStyle(document.documentElement).getPropertyValue(v).trim(); }
  function build(){
    charts.forEach(function(c){ c.destroy(); }); charts = [];
    var txt = css("--muted"), grid = css("--border");
    Chart.defaults.font.family = "Plus Jakarta Sans, system-ui, sans-serif"; Chart.defaults.color = txt;
    charts.push(new Chart(document.getElementById("cKondisi"), { type: "doughnut",
      data: { labels: Object.keys(K), datasets: [{ data: Object.values(K), backgroundColor: ["#15803d","#b91c1c","#d97706"], borderColor: css("--surface"), borderWidth: 4, hoverOffset: 10 }] },
      options: { maintainAspectRatio: false, cutout: "66%", plugins: { legend: { position: "bottom", labels: { usePointStyle: true, padding: 16 } } }, animation: { animateRotate: true, duration: 1200 } } }));
    var cv = document.getElementById("cKategori").getContext("2d"), g = cv.createLinearGradient(0,0,0,260); g.addColorStop(0,"#475569"); g.addColorStop(1,"#1d4ed8");
    charts.push(new Chart(document.getElementById("cKategori"), { type: "bar",
      data: { labels: KAT.map(function(x){return x.nama_kategori;}), datasets: [{ label: "Unit", data: KAT.map(function(x){return +x.n;}), backgroundColor: "#1d4ed8", borderRadius: 4, maxBarThickness: 34 }] },
      options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { grid: { display: false }, ticks: { maxRotation: 45 } }, y: { beginAtZero: true, grid: { color: grid } } }, animation: { duration: 1200 } } }));
    var cv2 = document.getElementById("cTren").getContext("2d"), g2 = cv2.createLinearGradient(0,0,0,260); g2.addColorStop(0,"rgba(190,18,60,.45)"); g2.addColorStop(1,"rgba(190,18,60,0)");
    charts.push(new Chart(document.getElementById("cTren"), { type: "line",
      data: { labels: BL, datasets: [{ label: "Transaksi", data: DB, fill: true, backgroundColor: "rgba(29,78,216,.10)", borderColor: "#1d4ed8", borderWidth: 3, tension: .4, pointRadius: 5, pointBackgroundColor: "#fff", pointBorderColor: "#1d4ed8", pointBorderWidth: 3, pointHoverRadius: 8 }] },
      options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: grid } } }, animation: { duration: 1400 } } }));
  }
  build(); document.addEventListener("themechange", build);
})();
</script>';
require 'includes/footer.php'; ?>
