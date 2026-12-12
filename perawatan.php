<?php
require 'includes/init.php';
$pageTitle = 'Data Perawatan';
$jenisList = ['Rutin', 'Perbaikan', 'Penggantian Komponen'];
$kondisiList = ['Baik', 'Rusak', 'Dalam Perbaikan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['aksi'] ?? '') === 'hapus') {
        try { $pdo->prepare("DELETE FROM perawatan WHERE id_perawatan=?")->execute([(int)($_POST['id'] ?? 0)]); flash('Riwayat perawatan berhasil dihapus.'); }
        catch (PDOException $e) { flash('Riwayat perawatan gagal dihapus.', 'danger'); }
        redirect('perawatan.php');
    }
    $id = (int)($_POST['id_perawatan'] ?? 0);
    $idp = (int)($_POST['id_perangkat'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? '';
    $jenis = $_POST['jenis'] ?? 'Rutin';
    $biaya = max(0, (int)preg_replace('/\D/', '', $_POST['biaya'] ?? '0'));
    $ket = trim($_POST['keterangan'] ?? '');
    $setKondisi = $_POST['set_kondisi'] ?? '';
    if ($idp > 0 && $tanggal !== '' && $ket !== '' && in_array($jenis, $jenisList, true)) {
        try {
            $pdo->beginTransaction();
            if ($id > 0) {
                $pdo->prepare("UPDATE perawatan SET id_perangkat=?,tanggal=?,jenis=?,biaya=?,keterangan=? WHERE id_perawatan=?")->execute([$idp, $tanggal, $jenis, $biaya, $ket, $id]);
                $msg = 'Data perawatan berhasil diperbarui.';
            } else {
                $pdo->prepare("INSERT INTO perawatan (id_perangkat,tanggal,jenis,biaya,keterangan) VALUES (?,?,?,?,?)")->execute([$idp, $tanggal, $jenis, $biaya, $ket]);
                $msg = 'Riwayat perawatan berhasil ditambahkan.';
            }
            if (in_array($setKondisi, $kondisiList, true)) {
                $pdo->prepare("UPDATE perangkat SET kondisi=? WHERE id_perangkat=?")->execute([$setKondisi, $idp]);
                $msg .= " Kondisi perangkat diubah menjadi $setKondisi.";
            }
            $pdo->commit(); flash($msg);
        } catch (PDOException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('Gagal menyimpan data perawatan.', 'danger'); }
    } else flash('Mohon lengkapi seluruh data perawatan.', 'warning');
    redirect('perawatan.php');
}

$perangkat = $pdo->query("SELECT id_perangkat,nama_perangkat,kondisi FROM perangkat ORDER BY nama_perangkat")->fetchAll();
$data = $pdo->query("SELECT r.*,p.nama_perangkat,p.kondisi FROM perawatan r JOIN perangkat p ON r.id_perangkat=p.id_perangkat ORDER BY r.tanggal DESC, r.id_perawatan DESC")->fetchAll();
$totalBiaya = array_sum(array_column($data, 'biaya'));
$bulanIni = count(array_filter($data, fn($d) => substr($d['tanggal'], 0, 7) === date('Y-m')));
$sedang = (int)$pdo->query("SELECT COUNT(*) FROM perangkat WHERE kondisi='Dalam Perbaikan'")->fetchColumn();
$jenisChip = ['Rutin' => ['info', 'arrow-repeat'], 'Perbaikan' => ['warning', 'wrench-adjustable'], 'Penggantian Komponen' => ['primary', 'cpu']];
require 'includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3 fade-in d1"><div class="stat g-indigo"><div class="ico"><i class="bi bi-clipboard2-pulse"></i></div><div class="num" data-count="<?= count($data) ?>">0</div><div class="lbl">Total Riwayat</div></div></div>
  <div class="col-6 col-xl-3 fade-in d2"><div class="stat g-teal"><div class="ico"><i class="bi bi-calendar-check"></i></div><div class="num" data-count="<?= $bulanIni ?>">0</div><div class="lbl">Perawatan Bulan Ini</div></div></div>
  <div class="col-6 col-xl-3 fade-in d3"><div class="stat g-amber"><div class="ico"><i class="bi bi-wrench-adjustable-circle"></i></div><div class="num" data-count="<?= $sedang ?>">0</div><div class="lbl">Jenis Dalam Perbaikan</div></div></div>
  <div class="col-6 col-xl-3 fade-in d4"><div class="stat g-pink"><div class="ico"><i class="bi bi-cash-coin"></i></div><div class="num" style="font-size:1.45rem;padding:7px 0"><?= rupiah($totalBiaya) ?></div><div class="lbl">Total Biaya Perawatan</div></div></div>
</div>

<div class="card fade-in d5">
  <div class="card-head">
    <h5><i class="bi bi-tools"></i> Riwayat Perawatan</h5>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalForm"><i class="bi bi-plus-lg me-1"></i> Tambah Perawatan</button>
  </div>
  <div class="dt-toolbar" data-for="tblRawat">
    <div class="input-icon"><i class="bi bi-search"></i><input class="form-control" data-search placeholder="Cari perangkat atau keterangan..."></div>
    <select class="form-select" data-col="3"><option value="">Semua Jenis</option><?php foreach ($jenisList as $j): ?><option><?= e($j) ?></option><?php endforeach; ?></select>
    <button class="btn btn-light" data-reset title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></button>
    <select class="form-select ms-auto" data-pagesize><option>10</option><option>25</option><option>50</option></select>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle" id="tblRawat" data-table>
      <thead><tr><th class="sortable">ID</th><th class="sortable">Tanggal</th><th class="sortable">Perangkat</th><th class="sortable">Jenis</th><th class="sortable">Biaya</th><th>Keterangan</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($data as $d): [$cls, $ic] = $jenisChip[$d['jenis']] ?? ['secondary', 'dot']; ?>
        <tr>
          <td><?= (int)$d['id_perawatan'] ?></td>
          <td data-v="<?= e($d['tanggal']) ?>"><small><?= tgl($d['tanggal']) ?></small></td>
          <td><strong><?= e($d['nama_perangkat']) ?></strong><br><?= badge_kondisi($d['kondisi']) ?></td>
          <td data-v="<?= e($d['jenis']) ?>"><span class="chip chip-<?= $cls ?>"><i class="bi bi-<?= $ic ?>"></i> <?= e($d['jenis']) ?></span></td>
          <td data-v="<?= (int)$d['biaya'] ?>"><?= $d['biaya'] > 0 ? rupiah($d['biaya']) : '<span class="text-muted">-</span>' ?></td>
          <td style="max-width:320px"><?= e($d['keterangan']) ?></td>
          <td class="text-end text-nowrap">
            <button class="btn btn-soft edit" title="Edit" data-bs-toggle="modal" data-bs-target="#modalForm" data-row='<?= e(json_encode(['id_perawatan' => $d['id_perawatan'], 'id_perangkat' => $d['id_perangkat'], 'tanggal' => $d['tanggal'], 'jenis' => $d['jenis'], 'biaya' => $d['biaya'], 'keterangan' => $d['keterangan']])) ?>'><i class="bi bi-pencil-fill"></i></button>
            <button class="btn btn-soft del" title="Hapus" data-bs-toggle="modal" data-bs-target="#modalHapus" data-id="<?= (int)$d['id_perawatan'] ?>" data-nama="<?= e($d['nama_perangkat'] . ' — ' . tgl($d['tanggal'])) ?>"><i class="bi bi-trash3-fill"></i></button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="dt-foot"><span id="tblRawat-info"></span><div class="pager" id="tblRawat-pager"></div></div>
</div>

<div class="modal fade" id="modalForm" tabindex="-1" data-form-modal data-title-add="Tambah Riwayat Perawatan" data-title-edit="Edit Riwayat Perawatan">
  <div class="modal-dialog modal-dialog-centered modal-lg"><form method="post" class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="bi bi-tools"></i><span></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_perawatan" value="0">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Perangkat <span class="text-danger">*</span></label>
          <select class="form-select" name="id_perangkat" required><option value="">Pilih perangkat</option><?php foreach ($perangkat as $p): ?><option value="<?= (int)$p['id_perangkat'] ?>"><?= e($p['nama_perangkat']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label">Tanggal <span class="text-danger">*</span></label><input type="date" class="form-control" name="tanggal" required></div>
        <div class="col-md-3"><label class="form-label">Jenis</label><select class="form-select" name="jenis"><?php foreach ($jenisList as $j): ?><option><?= e($j) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label">Biaya (Rp)</label><input type="number" min="0" step="1000" class="form-control" name="biaya" value="0"></div>
        <div class="col-md-8"><label class="form-label">Ubah Kondisi Perangkat Setelahnya</label>
          <select class="form-select" name="set_kondisi"><option value="">— Tidak diubah —</option><?php foreach ($kondisiList as $k): ?><option><?= e($k) ?></option><?php endforeach; ?></select></div>
        <div class="col-12"><label class="form-label">Keterangan <span class="text-danger">*</span></label><textarea class="form-control" name="keterangan" rows="3" required placeholder="Apa yang dikerjakan?"></textarea></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Simpan</button></div>
  </form></div>
</div>
<?php
$extraScript = '<script>document.getElementById("modalForm").addEventListener("formfill",function(e){ if(!e.detail){ this.querySelector("[name=tanggal]").value=' . json_encode(date('Y-m-d')) . '; } });</script>';
require 'includes/footer.php'; ?>
