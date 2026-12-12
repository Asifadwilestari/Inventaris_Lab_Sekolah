<?php
require 'includes/init.php';
$pageTitle = 'Laporan';

$dari = $_GET['dari'] ?? date('Y-m-01', strtotime('-5 month'));
$sampai = $_GET['sampai'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) $dari = date('Y-m-01', strtotime('-5 month'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) $sampai = date('Y-m-d');
if ($dari > $sampai) [$dari, $sampai] = [$sampai, $dari];
$rentang = [$dari, $sampai];

$kategori = $pdo->query("SELECT k.nama_kategori,COUNT(p.id_perangkat) AS jumlah_jenis,COALESCE(SUM(p.jumlah),0) AS total_unit FROM kategori k LEFT JOIN perangkat p ON k.id_kategori=p.id_kategori GROUP BY k.id_kategori,k.nama_kategori ORDER BY k.nama_kategori")->fetchAll();
$semua = $pdo->query("SELECT p.kode_inventaris,p.nama_perangkat,p.kondisi,p.jumlah,k.nama_kategori,l.nama_lokasi," . SQL_DIPINJAM . " AS dipinjam FROM perangkat p JOIN kategori k ON p.id_kategori=k.id_kategori JOIN lokasi l ON p.id_lokasi=l.id_lokasi ORDER BY k.nama_kategori,p.nama_perangkat")->fetchAll();
$rusak = $pdo->query("SELECT p.nama_perangkat,p.kondisi,p.jumlah,k.nama_kategori,l.nama_lokasi FROM perangkat p JOIN kategori k ON p.id_kategori=k.id_kategori JOIN lokasi l ON p.id_lokasi=l.id_lokasi WHERE p.kondisi<>'Baik' ORDER BY p.kondisi,p.nama_perangkat")->fetchAll();
$aktif = $pdo->query("SELECT pm.nama_peminjam,pm.tanggal_pinjam,pm.tanggal_jatuh_tempo,p.nama_perangkat,dp.jumlah,DATEDIFF(CURDATE(),pm.tanggal_jatuh_tempo) AS telat FROM peminjaman pm JOIN detail_peminjaman dp ON pm.id_peminjaman=dp.id_peminjaman JOIN perangkat p ON dp.id_perangkat=p.id_perangkat WHERE pm.status='Dipinjam' ORDER BY pm.tanggal_pinjam DESC")->fetchAll();
$stmt = $pdo->prepare("SELECT pm.nama_peminjam,pm.tanggal_pinjam,pm.tanggal_kembali,pm.status,p.nama_perangkat,dp.jumlah FROM peminjaman pm JOIN detail_peminjaman dp ON pm.id_peminjaman=dp.id_peminjaman JOIN perangkat p ON dp.id_perangkat=p.id_perangkat WHERE pm.tanggal_pinjam BETWEEN ? AND ? ORDER BY pm.tanggal_pinjam DESC");
$stmt->execute($rentang); $riwayat = $stmt->fetchAll();
$sering = $pdo->query("SELECT p.nama_perangkat,COALESCE(SUM(dp.jumlah),0) AS total_dipinjam FROM perangkat p LEFT JOIN detail_peminjaman dp ON p.id_perangkat=dp.id_perangkat GROUP BY p.id_perangkat,p.nama_perangkat ORDER BY total_dipinjam DESC,p.nama_perangkat LIMIT 10")->fetchAll();
$stmt = $pdo->prepare("SELECT r.tanggal,r.jenis,r.biaya,p.nama_perangkat,r.keterangan FROM perawatan r JOIN perangkat p ON r.id_perangkat=p.id_perangkat WHERE r.tanggal BETWEEN ? AND ? ORDER BY r.tanggal DESC");
$stmt->execute($rentang); $rawat = $stmt->fetchAll();
$totalBiaya = array_sum(array_column($rawat, 'biaya'));

/* ---------- Ekspor CSV (dibuka di Excel) ---------- */
if (($_GET['export'] ?? '') === 'excel') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename=laporan_inventaris_' . date('Ymd_His') . '.csv');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    $sec = function ($judul, $head, $rows) use ($out) { fputcsv($out, []); fputcsv($out, [$judul]); fputcsv($out, $head); foreach ($rows as $r) fputcsv($out, $r); };
    fputcsv($out, ['LAPORAN INVENTARIS LABORATORIUM SEKOLAH']); fputcsv($out, ['Periode', tgl($dari) . ' s/d ' . tgl($sampai)]);
    $sec('JUMLAH PERANGKAT BERDASARKAN KATEGORI', ['Kategori', 'Jumlah Jenis', 'Total Unit'], array_map(fn($d) => [$d['nama_kategori'], $d['jumlah_jenis'], $d['total_unit']], $kategori));
    $sec('DAFTAR SELURUH PERANGKAT', ['Kode', 'Perangkat', 'Kategori', 'Lokasi', 'Kondisi', 'Jumlah', 'Dipinjam'], array_map(fn($d) => [$d['kode_inventaris'], $d['nama_perangkat'], $d['nama_kategori'], $d['nama_lokasi'], $d['kondisi'], $d['jumlah'], $d['dipinjam']], $semua));
    $sec('PERANGKAT RUSAK / DALAM PERBAIKAN', ['Perangkat', 'Kategori', 'Lokasi', 'Kondisi', 'Jumlah'], array_map(fn($d) => [$d['nama_perangkat'], $d['nama_kategori'], $d['nama_lokasi'], $d['kondisi'], $d['jumlah']], $rusak));
    $sec('PEMINJAMAN YANG MASIH BERLANGSUNG', ['Peminjam', 'Perangkat', 'Jumlah', 'Tanggal Pinjam', 'Jatuh Tempo'], array_map(fn($d) => [$d['nama_peminjam'], $d['nama_perangkat'], $d['jumlah'], $d['tanggal_pinjam'], $d['tanggal_jatuh_tempo']], $aktif));
    $sec('RIWAYAT PEMINJAMAN PERIODE', ['Peminjam', 'Perangkat', 'Jumlah', 'Tanggal Pinjam', 'Tanggal Kembali', 'Status'], array_map(fn($d) => [$d['nama_peminjam'], $d['nama_perangkat'], $d['jumlah'], $d['tanggal_pinjam'], $d['tanggal_kembali'], $d['status']], $riwayat));
    $sec('PERANGKAT PALING SERING DIPINJAM', ['Perangkat', 'Total Dipinjam'], array_map(fn($d) => [$d['nama_perangkat'], $d['total_dipinjam']], $sering));
    $sec('RIWAYAT PERAWATAN PERIODE', ['Tanggal', 'Perangkat', 'Jenis', 'Biaya', 'Keterangan'], array_map(fn($d) => [$d['tanggal'], $d['nama_perangkat'], $d['jenis'], $d['biaya'], $d['keterangan']], $rawat));
    fclose($out); exit;
}

function tabel($id, $head, $rows, $kosong = 'Tidak ada data.') {
    echo '<div class="table-responsive"><table class="table table-hover align-middle" id="' . $id . '"><thead><tr>';
    foreach ($head as $h) echo '<th>' . e($h) . '</th>';
    echo '</tr></thead><tbody>';
    if (!$rows) echo '<tr class="empty-row"><td colspan="' . count($head) . '"><i class="bi bi-inbox"></i>' . e($kosong) . '</td></tr>';
    foreach ($rows as $r) { echo '<tr>'; foreach ($r as $c) echo '<td>' . $c . '</td>'; echo '</tr>'; }
    echo '</tbody></table></div>';
}
require 'includes/header.php';
?>
<div class="print-only mb-3 text-center">
  <h2 class="mb-0">LAPORAN INVENTARIS LABORATORIUM SEKOLAH</h2>
  <p class="mb-0">Periode: <?= tgl($dari) ?> s/d <?= tgl($sampai) ?> &nbsp;•&nbsp; Dicetak: <?= tgl(date('Y-m-d')) ?> oleh <?= e(user()['nama_lengkap']) ?></p><hr>
</div>

<div class="card mb-4 no-print fade-in">
  <div class="card-body-pad pt-3">
    <form method="get" class="row g-3 align-items-end">
      <div class="col-md-3"><label class="form-label">Dari Tanggal</label><input type="date" class="form-control" name="dari" value="<?= e($dari) ?>"></div>
      <div class="col-md-3"><label class="form-label">Sampai Tanggal</label><input type="date" class="form-control" name="sampai" value="<?= e($sampai) ?>"></div>
      <div class="col-md-6 d-flex flex-wrap gap-2">
        <button class="btn btn-primary"><i class="bi bi-funnel-fill me-1"></i> Terapkan</button>
        <a class="btn btn-light" href="laporan.php"><i class="bi bi-arrow-counterclockwise"></i></a>
        <a class="btn btn-success" href="laporan.php?export=excel&dari=<?= e($dari) ?>&sampai=<?= e($sampai) ?>"><i class="bi bi-file-earmark-excel-fill me-1"></i> Ekspor Excel</a>
        <button type="button" class="btn btn-danger" onclick="window.print()"><i class="bi bi-file-earmark-pdf-fill me-1"></i> Cetak / PDF</button>
      </div>
    </form>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3 fade-in d1"><div class="stat g-indigo"><div class="ico"><i class="bi bi-boxes"></i></div><div class="num" data-count="<?= array_sum(array_column($kategori, 'total_unit')) ?>">0</div><div class="lbl">Total Unit Perangkat</div></div></div>
  <div class="col-6 col-xl-3 fade-in d2"><div class="stat g-amber"><div class="ico"><i class="bi bi-arrow-left-right"></i></div><div class="num" data-count="<?= count($riwayat) ?>">0</div><div class="lbl">Item Dipinjam (Periode)</div></div></div>
  <div class="col-6 col-xl-3 fade-in d3"><div class="stat g-teal"><div class="ico"><i class="bi bi-tools"></i></div><div class="num" data-count="<?= count($rawat) ?>">0</div><div class="lbl">Perawatan (Periode)</div></div></div>
  <div class="col-6 col-xl-3 fade-in d4"><div class="stat g-pink"><div class="ico"><i class="bi bi-cash-coin"></i></div><div class="num" style="font-size:1.45rem;padding:7px 0"><?= rupiah($totalBiaya) ?></div><div class="lbl">Biaya Perawatan</div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-6"><div class="card h-100"><div class="card-head"><h5><i class="bi bi-tags-fill"></i> Perangkat per Kategori</h5></div><div class="card-body-pad">
    <?php tabel('t1', ['Kategori', 'Jenis', 'Total Unit'], array_map(fn($d) => [e($d['nama_kategori']), (int)$d['jumlah_jenis'], '<b>' . (int)$d['total_unit'] . '</b>'], $kategori)); ?></div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-head"><h5><i class="bi bi-trophy-fill"></i> Paling Sering Dipinjam</h5></div><div class="card-body-pad">
    <?php tabel('t2', ['Perangkat', 'Total Dipinjam'], array_map(fn($d) => [e($d['nama_perangkat']), '<span class="chip chip-primary">' . (int)$d['total_dipinjam'] . ' unit</span>'], $sering)); ?></div></div></div>
  <div class="col-12"><div class="card"><div class="card-head"><h5><i class="bi bi-clipboard-data-fill"></i> Daftar Seluruh Perangkat</h5></div><div class="card-body-pad">
    <?php tabel('t3', ['Kode', 'Perangkat', 'Kategori', 'Lokasi', 'Kondisi', 'Jumlah', 'Dipinjam'], array_map(fn($d) => ['<span class="kode">' . e($d['kode_inventaris'] ?: '-') . '</span>', e($d['nama_perangkat']), e($d['nama_kategori']), e($d['nama_lokasi']), badge_kondisi($d['kondisi']), (int)$d['jumlah'], (int)$d['dipinjam']], $semua)); ?></div></div></div>
  <div class="col-12"><div class="card"><div class="card-head"><h5><i class="bi bi-exclamation-triangle-fill"></i> Perangkat Rusak / Dalam Perbaikan</h5></div><div class="card-body-pad">
    <?php tabel('t4', ['Perangkat', 'Kategori', 'Lokasi', 'Kondisi', 'Jumlah'], array_map(fn($d) => [e($d['nama_perangkat']), e($d['nama_kategori']), e($d['nama_lokasi']), badge_kondisi($d['kondisi']), (int)$d['jumlah']], $rusak), 'Tidak ada perangkat bermasalah.'); ?></div></div></div>
  <div class="col-12"><div class="card"><div class="card-head"><h5><i class="bi bi-hourglass-split"></i> Peminjaman yang Masih Berlangsung</h5></div><div class="card-body-pad">
    <?php tabel('t5', ['Peminjam', 'Perangkat', 'Jumlah', 'Tgl Pinjam', 'Jatuh Tempo', 'Status'], array_map(function ($d) {
        $late = $d['tanggal_jatuh_tempo'] && $d['telat'] > 0;
        return [e($d['nama_peminjam']), e($d['nama_perangkat']), (int)$d['jumlah'], tgl($d['tanggal_pinjam']), tgl($d['tanggal_jatuh_tempo']),
                $late ? '<span class="chip chip-danger">Terlambat ' . (int)$d['telat'] . ' hari</span>' : '<span class="chip chip-warning">Dipinjam</span>'];
    }, $aktif), 'Tidak ada peminjaman aktif.'); ?></div></div></div>
  <div class="col-12"><div class="card"><div class="card-head"><h5><i class="bi bi-journal-text"></i> Riwayat Peminjaman <small class="text-muted fw-normal">(<?= tgl($dari) ?> – <?= tgl($sampai) ?>)</small></h5></div><div class="card-body-pad">
    <?php tabel('t6', ['Peminjam', 'Perangkat', 'Jumlah', 'Tgl Pinjam', 'Tgl Kembali', 'Status'], array_map(fn($d) => [e($d['nama_peminjam']), e($d['nama_perangkat']), (int)$d['jumlah'], tgl($d['tanggal_pinjam']), tgl($d['tanggal_kembali']),
        $d['status'] === 'Dikembalikan' ? '<span class="chip chip-success">Dikembalikan</span>' : '<span class="chip chip-warning">Dipinjam</span>'], $riwayat), 'Tidak ada peminjaman pada periode ini.'); ?></div></div></div>
  <div class="col-12"><div class="card"><div class="card-head"><h5><i class="bi bi-tools"></i> Riwayat Perawatan <small class="text-muted fw-normal">(<?= tgl($dari) ?> – <?= tgl($sampai) ?>)</small></h5></div><div class="card-body-pad">
    <?php tabel('t7', ['Tanggal', 'Perangkat', 'Jenis', 'Biaya', 'Keterangan'], array_map(fn($d) => [tgl($d['tanggal']), e($d['nama_perangkat']), e($d['jenis']), $d['biaya'] > 0 ? rupiah($d['biaya']) : '-', e($d['keterangan'])], $rawat), 'Tidak ada perawatan pada periode ini.'); ?></div></div></div>
</div>
<?php require 'includes/footer.php'; ?>
