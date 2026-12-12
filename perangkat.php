<?php
require 'includes/init.php';
$pageTitle = 'Data Perangkat';
$kondisiList = ['Baik', 'Rusak', 'Dalam Perbaikan'];

/* ---------- Proses POST: hapus / simpan ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['aksi'] ?? '') === 'hapus') {
        try {
            $pdo->prepare("DELETE FROM perangkat WHERE id_perangkat=?")->execute([(int)($_POST['id'] ?? 0)]);
            flash('Perangkat berhasil dihapus.');
        } catch (PDOException $e) {
            flash('Perangkat tidak dapat dihapus karena sudah tercatat pada transaksi peminjaman atau perawatan.', 'danger');
        }
        redirect('perangkat.php');
    }

    $id = (int)($_POST['id_perangkat'] ?? 0);
    $nama = trim($_POST['nama_perangkat'] ?? '');
    $kode = strtoupper(trim($_POST['kode_inventaris'] ?? ''));
    $kat = (int)($_POST['id_kategori'] ?? 0);
    $lok = (int)($_POST['id_lokasi'] ?? 0);
    $kondisi = $_POST['kondisi'] ?? 'Baik';
    $jumlah = (int)($_POST['jumlah'] ?? 1);
    $masuk = ($_POST['tanggal_masuk'] ?? '') !== '' ? $_POST['tanggal_masuk'] : null;
    $ket = trim($_POST['keterangan'] ?? '');

    if ($nama === '' || $kat < 1 || $lok < 1 || $jumlah < 1 || !in_array($kondisi, $kondisiList, true)) {
        flash('Mohon lengkapi data perangkat dengan benar.', 'warning');
        redirect('perangkat.php');
    }
    try {
        if ($id > 0) {
            $q = $pdo->prepare("SELECT COALESCE(SUM(dp.jumlah),0) FROM detail_peminjaman dp JOIN peminjaman pm ON pm.id_peminjaman=dp.id_peminjaman WHERE dp.id_perangkat=? AND pm.status='Dipinjam'");
            $q->execute([$id]); $dipinjam = (int)$q->fetchColumn();
            if ($jumlah < $dipinjam) {
                flash("Jumlah unit tidak boleh lebih kecil dari unit yang sedang dipinjam ($dipinjam).", 'warning');
                redirect('perangkat.php');
            }
            $pdo->prepare("UPDATE perangkat SET kode_inventaris=?,nama_perangkat=?,id_kategori=?,id_lokasi=?,kondisi=?,jumlah=?,tanggal_masuk=?,keterangan=? WHERE id_perangkat=?")
                ->execute([$kode ?: null, $nama, $kat, $lok, $kondisi, $jumlah, $masuk, $ket ?: null, $id]);
            flash('Data perangkat berhasil diperbarui.');
        } else {
            $pdo->prepare("INSERT INTO perangkat (kode_inventaris,nama_perangkat,id_kategori,id_lokasi,kondisi,jumlah,tanggal_masuk,keterangan) VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$kode ?: null, $nama, $kat, $lok, $kondisi, $jumlah, $masuk, $ket ?: null]);
            $newId = (int)$pdo->lastInsertId();
            if ($kode === '') $pdo->prepare("UPDATE perangkat SET kode_inventaris=? WHERE id_perangkat=?")->execute([sprintf('INV-%03d', $newId), $newId]);
            flash('Perangkat baru berhasil ditambahkan.');
        }
    } catch (PDOException $e) {
        flash(($e->errorInfo[1] ?? 0) == 1062 ? 'Kode inventaris sudah dipakai perangkat lain.' : 'Gagal menyimpan perangkat.', 'danger');
    }
    redirect('perangkat.php');
}

$kategori = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
$lokasi = $pdo->query("SELECT * FROM lokasi ORDER BY nama_lokasi")->fetchAll();
$data = $pdo->query("SELECT p.*, k.nama_kategori, l.nama_lokasi, " . SQL_DIPINJAM . " AS dipinjam
                     FROM perangkat p JOIN kategori k ON k.id_kategori=p.id_kategori JOIN lokasi l ON l.id_lokasi=p.id_lokasi
                     ORDER BY p.id_perangkat DESC")->fetchAll();

/* ---------- Ekspor CSV ---------- */
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename=daftar_perangkat_' . date('Ymd_His') . '.csv');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Kode', 'Perangkat', 'Kategori', 'Lokasi', 'Kondisi', 'Jumlah', 'Dipinjam', 'Tersedia', 'Tanggal Masuk', 'Keterangan']);
    foreach ($data as $d) {
        $tersedia = $d['kondisi'] === 'Baik' ? max(0, $d['jumlah'] - $d['dipinjam']) : 0;
        fputcsv($out, [$d['kode_inventaris'], $d['nama_perangkat'], $d['nama_kategori'], $d['nama_lokasi'], $d['kondisi'], $d['jumlah'], $d['dipinjam'], $tersedia, $d['tanggal_masuk'], $d['keterangan']]);
    }
    fclose($out); exit;
}

$sum = ['jenis' => count($data), 'unit' => 0, 'baik' => 0, 'masalah' => 0];
foreach ($data as $d) { $sum['unit'] += $d['jumlah']; if ($d['kondisi'] === 'Baik') $sum['baik'] += $d['jumlah']; else $sum['masalah'] += $d['jumlah']; }
require 'includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3 fade-in d1"><div class="stat g-indigo"><div class="ico"><i class="bi bi-pc-display-horizontal"></i></div><div class="num" data-count="<?= $sum['jenis'] ?>">0</div><div class="lbl">Jenis Perangkat</div></div></div>
  <div class="col-6 col-xl-3 fade-in d2"><div class="stat g-sky"><div class="ico"><i class="bi bi-boxes"></i></div><div class="num" data-count="<?= $sum['unit'] ?>">0</div><div class="lbl">Total Unit</div></div></div>
  <div class="col-6 col-xl-3 fade-in d3"><div class="stat g-green"><div class="ico"><i class="bi bi-check2-circle"></i></div><div class="num" data-count="<?= $sum['baik'] ?>">0</div><div class="lbl">Unit Kondisi Baik</div></div></div>
  <div class="col-6 col-xl-3 fade-in d4"><div class="stat g-red"><div class="ico"><i class="bi bi-exclamation-triangle"></i></div><div class="num" data-count="<?= $sum['masalah'] ?>">0</div><div class="lbl">Unit Bermasalah</div></div></div>
</div>

<div class="card fade-in d5">
  <div class="card-head">
    <h5><i class="bi bi-pc-display-horizontal"></i> Daftar Perangkat</h5>
    <div class="d-flex gap-2">
      <a class="btn btn-light" href="perangkat.php?export=csv"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor Excel</a>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalForm"><i class="bi bi-plus-lg me-1"></i> Tambah Perangkat</button>
    </div>
  </div>
  <div class="dt-toolbar" data-for="tblPerangkat">
    <div class="input-icon"><i class="bi bi-search"></i><input class="form-control" data-search placeholder="Cari nama, kode, kategori, lokasi..."></div>
    <select class="form-select" data-col="3"><option value="">Semua Kategori</option><?php foreach ($kategori as $k): ?><option><?= e($k['nama_kategori']) ?></option><?php endforeach; ?></select>
    <select class="form-select" data-col="4"><option value="">Semua Lokasi</option><?php foreach ($lokasi as $l): ?><option><?= e($l['nama_lokasi']) ?></option><?php endforeach; ?></select>
    <select class="form-select" data-col="5"><option value="">Semua Kondisi</option><?php foreach ($kondisiList as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select>
    <button class="btn btn-light" data-reset title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></button>
    <select class="form-select ms-auto" data-pagesize><option>10</option><option>25</option><option>50</option></select>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle" id="tblPerangkat" data-table>
      <thead><tr>
        <th class="sortable">ID</th><th class="sortable">Kode</th><th class="sortable">Perangkat</th><th class="sortable">Kategori</th><th class="sortable">Lokasi</th>
        <th class="sortable">Kondisi</th><th class="sortable">Ketersediaan</th><th class="sortable">Masuk</th><th class="text-end">Aksi</th>
      </tr></thead>
      <tbody>
      <?php foreach ($data as $d):
        $tersedia = max(0, $d['jumlah'] - $d['dipinjam']);
        $pct = $d['jumlah'] > 0 ? round($tersedia / $d['jumlah'] * 100) : 0;
        $row = ['id_perangkat' => $d['id_perangkat'], 'kode_inventaris' => $d['kode_inventaris'], 'nama_perangkat' => $d['nama_perangkat'], 'id_kategori' => $d['id_kategori'],
                'id_lokasi' => $d['id_lokasi'], 'kondisi' => $d['kondisi'], 'jumlah' => $d['jumlah'], 'tanggal_masuk' => $d['tanggal_masuk'], 'keterangan' => $d['keterangan']];
      ?>
        <tr>
          <td><?= (int)$d['id_perangkat'] ?></td>
          <td><span class="kode"><?= e($d['kode_inventaris'] ?: '-') ?></span></td>
          <td><strong><?= e($d['nama_perangkat']) ?></strong><?php if ($d['keterangan']): ?><br><small class="text-muted"><?= e($d['keterangan']) ?></small><?php endif; ?></td>
          <td data-v="<?= e($d['nama_kategori']) ?>"><span class="chip chip-primary"><?= e($d['nama_kategori']) ?></span></td>
          <td data-v="<?= e($d['nama_lokasi']) ?>"><i class="bi bi-geo-alt text-muted"></i> <?= e($d['nama_lokasi']) ?></td>
          <td data-v="<?= e($d['kondisi']) ?>"><?= badge_kondisi($d['kondisi']) ?></td>
          <td data-v="<?= $d['kondisi'] === 'Baik' ? $tersedia : 0 ?>" style="min-width:150px">
            <?php if ($d['kondisi'] === 'Baik'): ?>
              <small><b><?= $tersedia ?></b> dari <?= (int)$d['jumlah'] ?> unit tersedia</small>
              <div class="progress mt-1"><div class="progress-bar <?= $pct <= 25 ? 'low' : '' ?>" data-w="<?= $pct ?>" style="width:0"></div></div>
            <?php else: ?><small class="text-muted"><?= (int)$d['jumlah'] ?> unit — tidak dapat dipinjam</small><?php endif; ?>
          </td>
          <td data-v="<?= e($d['tanggal_masuk'] ?? '') ?>"><small><?= tgl($d['tanggal_masuk']) ?></small></td>
          <td class="text-end text-nowrap">
            <button class="btn btn-soft edit" title="Edit" data-bs-toggle="modal" data-bs-target="#modalForm" data-row='<?= e(json_encode($row)) ?>'><i class="bi bi-pencil-fill"></i></button>
            <button class="btn btn-soft del" title="Hapus" data-bs-toggle="modal" data-bs-target="#modalHapus" data-id="<?= (int)$d['id_perangkat'] ?>" data-nama="<?= e($d['nama_perangkat']) ?>"><i class="bi bi-trash3-fill"></i></button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="dt-foot"><span id="tblPerangkat-info"></span><div class="pager" id="tblPerangkat-pager"></div></div>
</div>

<div class="modal fade" id="modalForm" tabindex="-1" data-form-modal data-title-add="Tambah Perangkat" data-title-edit="Edit Perangkat">
  <div class="modal-dialog modal-dialog-centered modal-lg"><form method="post" class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="bi bi-pc-display-horizontal"></i><span></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_perangkat" value="0">
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Kode Inventaris</label><input class="form-control" name="kode_inventaris" maxlength="30" placeholder="Otomatis jika kosong"></div>
        <div class="col-md-8"><label class="form-label">Nama Perangkat <span class="text-danger">*</span></label><input class="form-control" name="nama_perangkat" required maxlength="150" placeholder="Contoh: Komputer ASUS"></div>
        <div class="col-md-6"><label class="form-label">Kategori <span class="text-danger">*</span></label>
          <select class="form-select" name="id_kategori" required><option value="">Pilih kategori</option><?php foreach ($kategori as $k): ?><option value="<?= (int)$k['id_kategori'] ?>"><?= e($k['nama_kategori']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6"><label class="form-label">Lokasi <span class="text-danger">*</span></label>
          <select class="form-select" name="id_lokasi" required><option value="">Pilih lokasi</option><?php foreach ($lokasi as $l): ?><option value="<?= (int)$l['id_lokasi'] ?>"><?= e($l['nama_lokasi']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label">Kondisi</label>
          <select class="form-select" name="kondisi"><?php foreach ($kondisiList as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label">Jumlah Unit <span class="text-danger">*</span></label><input type="number" min="1" class="form-control" name="jumlah" required value="1"></div>
        <div class="col-md-4"><label class="form-label">Tanggal Masuk</label><input type="date" class="form-control" name="tanggal_masuk"></div>
        <div class="col-12"><label class="form-label">Keterangan</label><textarea class="form-control" name="keterangan" rows="2" maxlength="255" placeholder="Catatan tambahan perangkat"></textarea></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Simpan</button></div>
  </form></div>
</div>
<?php require 'includes/footer.php'; ?>
