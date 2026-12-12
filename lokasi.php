<?php
require 'includes/init.php';
$pageTitle = 'Data Lokasi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'hapus') {
        try {
            $pdo->prepare("DELETE FROM lokasi WHERE id_lokasi=?")->execute([(int)($_POST['id'] ?? 0)]);
            flash('Lokasi berhasil dihapus.');
        } catch (PDOException $e) {
            flash('Lokasi tidak dapat dihapus karena masih dipakai oleh perangkat.', 'danger');
        }
    } else {
        $nama = trim($_POST['nama_lokasi'] ?? '');
        $id = (int)($_POST['id_lokasi'] ?? 0);
        if ($nama === '') {
            flash('Nama lokasi wajib diisi.', 'warning');
        } else {
            try {
                if ($id > 0) { $pdo->prepare("UPDATE lokasi SET nama_lokasi=? WHERE id_lokasi=?")->execute([$nama, $id]); flash('Lokasi berhasil diperbarui.'); }
                else { $pdo->prepare("INSERT INTO lokasi (nama_lokasi) VALUES (?)")->execute([$nama]); flash('Lokasi baru berhasil ditambahkan.'); }
            } catch (PDOException $e) { flash('Nama lokasi sudah ada.', 'danger'); }
        }
    }
    redirect('lokasi.php');
}

$data = $pdo->query("SELECT k.*, COUNT(p.id_perangkat) AS jenis, COALESCE(SUM(p.jumlah),0) AS unit
                     FROM lokasi k LEFT JOIN perangkat p ON p.id_lokasi=k.id_lokasi
                     GROUP BY k.id_lokasi ORDER BY k.nama_lokasi")->fetchAll();
require 'includes/header.php';
?>
<div class="card fade-in">
  <div class="card-head">
    <h5><i class="bi bi-geo-alt-fill"></i> Daftar Lokasi <span class="chip chip-primary"><?= count($data) ?></span></h5>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalForm"><i class="bi bi-plus-lg me-1"></i> Tambah Lokasi</button>
  </div>
  <div class="dt-toolbar" data-for="tblLokasi">
    <div class="input-icon"><i class="bi bi-search"></i><input class="form-control" data-search placeholder="Cari lokasi..."></div>
    <select class="form-select" data-pagesize><option>10</option><option>25</option><option>50</option></select>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle" id="tblLokasi" data-table>
      <thead><tr><th class="sortable" style="width:80px">ID</th><th class="sortable">Nama Lokasi</th><th class="sortable">Jenis Perangkat</th><th class="sortable">Total Unit</th><th class="text-end" style="width:120px">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($data as $d): ?>
        <tr>
          <td><span class="kode">#<?= (int)$d['id_lokasi'] ?></span></td>
          <td><strong><?= e($d['nama_lokasi']) ?></strong></td>
          <td><?= (int)$d['jenis'] ?></td>
          <td><span class="chip chip-info"><i class="bi bi-box-seam"></i> <?= (int)$d['unit'] ?> unit</span></td>
          <td class="text-end text-nowrap">
            <button class="btn btn-soft edit" title="Edit" data-bs-toggle="modal" data-bs-target="#modalForm" data-row='<?= e(json_encode(['id_lokasi' => $d['id_lokasi'], 'nama_lokasi' => $d['nama_lokasi']])) ?>'><i class="bi bi-pencil-fill"></i></button>
            <button class="btn btn-soft del" title="Hapus" data-bs-toggle="modal" data-bs-target="#modalHapus" data-id="<?= (int)$d['id_lokasi'] ?>" data-nama="<?= e($d['nama_lokasi']) ?>"><i class="bi bi-trash3-fill"></i></button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="dt-foot"><span id="tblLokasi-info"></span><div class="pager" id="tblLokasi-pager"></div></div>
</div>

<div class="modal fade" id="modalForm" tabindex="-1" data-form-modal data-title-add="Tambah Lokasi" data-title-edit="Edit Lokasi">
  <div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="bi bi-geo-alt-fill"></i><span></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_lokasi" value="0">
      <label class="form-label">Nama Lokasi</label>
      <input class="form-control" name="nama_lokasi" required maxlength="100" placeholder="Contoh: Laboratorium 1">
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Simpan</button></div>
  </form></div>
</div>
<?php require 'includes/footer.php'; ?>
