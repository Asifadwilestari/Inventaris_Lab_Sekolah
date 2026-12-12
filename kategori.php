<?php
require 'includes/init.php';
$pageTitle = 'Data Kategori';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'hapus') {
        try {
            $pdo->prepare("DELETE FROM kategori WHERE id_kategori=?")->execute([(int)($_POST['id'] ?? 0)]);
            flash('Kategori berhasil dihapus.');
        } catch (PDOException $e) {
            flash('Kategori tidak dapat dihapus karena masih dipakai oleh perangkat.', 'danger');
        }
    } else {
        $nama = trim($_POST['nama_kategori'] ?? '');
        $id = (int)($_POST['id_kategori'] ?? 0);
        if ($nama === '') {
            flash('Nama kategori wajib diisi.', 'warning');
        } else {
            try {
                if ($id > 0) { $pdo->prepare("UPDATE kategori SET nama_kategori=? WHERE id_kategori=?")->execute([$nama, $id]); flash('Kategori berhasil diperbarui.'); }
                else { $pdo->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)")->execute([$nama]); flash('Kategori baru berhasil ditambahkan.'); }
            } catch (PDOException $e) { flash('Nama kategori sudah ada.', 'danger'); }
        }
    }
    redirect('kategori.php');
}

$data = $pdo->query("SELECT k.*, COUNT(p.id_perangkat) AS jenis, COALESCE(SUM(p.jumlah),0) AS unit
                     FROM kategori k LEFT JOIN perangkat p ON p.id_kategori=k.id_kategori
                     GROUP BY k.id_kategori ORDER BY k.nama_kategori")->fetchAll();
require 'includes/header.php';
?>
<div class="card fade-in">
  <div class="card-head">
    <h5><i class="bi bi-tags-fill"></i> Daftar Kategori <span class="chip chip-primary"><?= count($data) ?></span></h5>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalForm"><i class="bi bi-plus-lg me-1"></i> Tambah Kategori</button>
  </div>
  <div class="dt-toolbar" data-for="tblKategori">
    <div class="input-icon"><i class="bi bi-search"></i><input class="form-control" data-search placeholder="Cari kategori..."></div>
    <select class="form-select" data-pagesize><option>10</option><option>25</option><option>50</option></select>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle" id="tblKategori" data-table>
      <thead><tr><th class="sortable" style="width:80px">ID</th><th class="sortable">Nama Kategori</th><th class="sortable">Jenis Perangkat</th><th class="sortable">Total Unit</th><th class="text-end" style="width:120px">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($data as $d): ?>
        <tr>
          <td><span class="kode">#<?= (int)$d['id_kategori'] ?></span></td>
          <td><strong><?= e($d['nama_kategori']) ?></strong></td>
          <td><?= (int)$d['jenis'] ?></td>
          <td><span class="chip chip-info"><i class="bi bi-box-seam"></i> <?= (int)$d['unit'] ?> unit</span></td>
          <td class="text-end text-nowrap">
            <button class="btn btn-soft edit" title="Edit" data-bs-toggle="modal" data-bs-target="#modalForm" data-row='<?= e(json_encode(['id_kategori' => $d['id_kategori'], 'nama_kategori' => $d['nama_kategori']])) ?>'><i class="bi bi-pencil-fill"></i></button>
            <button class="btn btn-soft del" title="Hapus" data-bs-toggle="modal" data-bs-target="#modalHapus" data-id="<?= (int)$d['id_kategori'] ?>" data-nama="<?= e($d['nama_kategori']) ?>"><i class="bi bi-trash3-fill"></i></button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="dt-foot"><span id="tblKategori-info"></span><div class="pager" id="tblKategori-pager"></div></div>
</div>

<div class="modal fade" id="modalForm" tabindex="-1" data-form-modal data-title-add="Tambah Kategori" data-title-edit="Edit Kategori">
  <div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="bi bi-tags-fill"></i><span></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_kategori" value="0">
      <label class="form-label">Nama Kategori</label>
      <input class="form-control" name="nama_kategori" required maxlength="100" placeholder="Contoh: Komputer">
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Simpan</button></div>
  </form></div>
</div>
<?php require 'includes/footer.php'; ?>
