<?php
require 'includes/init.php';
require_admin();
$pageTitle = 'Manajemen Pengguna';
$me = user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['aksi'] ?? '') === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === $me) flash('Anda tidak dapat menghapus akun yang sedang dipakai.', 'warning');
        else { $pdo->prepare("DELETE FROM users WHERE id_user=?")->execute([$id]); flash('Pengguna berhasil dihapus.'); }
        redirect('pengguna.php');
    }
    $id = (int)($_POST['id_user'] ?? 0);
    $username = strtolower(trim($_POST['username'] ?? ''));
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $role = in_array($_POST['role'] ?? '', ['Admin', 'Petugas'], true) ? $_POST['role'] : 'Petugas';
    $pw = $_POST['password'] ?? '';
    if (!preg_match('/^[a-z0-9_.]{3,50}$/', $username) || $nama === '') {
        flash('Username 3–50 karakter (huruf kecil, angka, titik, garis bawah) dan nama lengkap wajib diisi.', 'warning');
    } elseif ($id === 0 && strlen($pw) < 6) {
        flash('Password minimal 6 karakter.', 'warning');
    } elseif ($pw !== '' && strlen($pw) < 6) {
        flash('Password baru minimal 6 karakter.', 'warning');
    } else {
        try {
            if ($id > 0) {
                if ($id === $me && $role !== 'Admin') { $role = 'Admin'; flash('Peran akun Anda sendiri tidak dapat diturunkan.', 'info'); }
                $pdo->prepare("UPDATE users SET username=?,nama_lengkap=?,role=? WHERE id_user=?")->execute([$username, $nama, $role, $id]);
                if ($pw !== '') $pdo->prepare("UPDATE users SET password_hash=? WHERE id_user=?")->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
                if ($id === $me) { $_SESSION['user']['username'] = $username; $_SESSION['user']['nama_lengkap'] = $nama; }
                flash('Data pengguna berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO users (username,nama_lengkap,password_hash,role) VALUES (?,?,?,?)")->execute([$username, $nama, password_hash($pw, PASSWORD_DEFAULT), $role]);
                flash('Pengguna baru berhasil ditambahkan.');
            }
        } catch (PDOException $e) { flash('Username sudah dipakai.', 'danger'); }
    }
    redirect('pengguna.php');
}
$data = $pdo->query("SELECT * FROM users ORDER BY role, nama_lengkap")->fetchAll();
require 'includes/header.php';
?>
<div class="card fade-in">
  <div class="card-head">
    <h5><i class="bi bi-people-fill"></i> Daftar Pengguna <span class="chip chip-primary"><?= count($data) ?></span></h5>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalForm"><i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna</button>
  </div>
  <div class="dt-toolbar" data-for="tblUser"><div class="input-icon"><i class="bi bi-search"></i><input class="form-control" data-search placeholder="Cari pengguna..."></div></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle" id="tblUser" data-table>
      <thead><tr><th class="sortable">Pengguna</th><th class="sortable">Username</th><th class="sortable">Peran</th><th class="sortable">Dibuat</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($data as $d): ?>
        <tr>
          <td><div class="d-flex align-items-center gap-2"><span class="avatar"><?= e(inisial($d['nama_lengkap'])) ?></span><strong><?= e($d['nama_lengkap']) ?></strong><?php if ((int)$d['id_user'] === $me): ?><span class="chip chip-info">Anda</span><?php endif; ?></div></td>
          <td><span class="kode"><?= e($d['username']) ?></span></td>
          <td><span class="chip chip-<?= $d['role'] === 'Admin' ? 'primary' : 'success' ?>"><i class="bi bi-<?= $d['role'] === 'Admin' ? 'shield-fill-check' : 'person-badge-fill' ?>"></i> <?= e($d['role']) ?></span></td>
          <td data-v="<?= e($d['created_at']) ?>"><small><?= tgl($d['created_at']) ?></small></td>
          <td class="text-end text-nowrap">
            <button class="btn btn-soft edit" title="Edit" data-bs-toggle="modal" data-bs-target="#modalForm" data-row='<?= e(json_encode(['id_user' => $d['id_user'], 'username' => $d['username'], 'nama_lengkap' => $d['nama_lengkap'], 'role' => $d['role']])) ?>'><i class="bi bi-pencil-fill"></i></button>
            <?php if ((int)$d['id_user'] !== $me): ?><button class="btn btn-soft del" title="Hapus" data-bs-toggle="modal" data-bs-target="#modalHapus" data-id="<?= (int)$d['id_user'] ?>" data-nama="<?= e($d['nama_lengkap']) ?>"><i class="bi bi-trash3-fill"></i></button><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="dt-foot"><span id="tblUser-info"></span><div class="pager" id="tblUser-pager"></div></div>
</div>

<div class="modal fade" id="modalForm" tabindex="-1" data-form-modal data-title-add="Tambah Pengguna" data-title-edit="Edit Pengguna">
  <div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="bi bi-person-fill-gear"></i><span></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_user" value="0">
      <div class="mb-3"><label class="form-label">Nama Lengkap</label><input class="form-control" name="nama_lengkap" required maxlength="100"></div>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Username</label><input class="form-control" name="username" required maxlength="50" pattern="[a-zA-Z0-9_.]{3,50}" placeholder="huruf/angka"></div>
        <div class="col-md-6"><label class="form-label">Peran</label><select class="form-select" name="role"><option>Petugas</option><option>Admin</option></select></div>
        <div class="col-12"><label class="form-label">Password</label><input type="password" class="form-control" name="password" minlength="6" autocomplete="new-password" placeholder="Min. 6 karakter (kosongkan jika tidak diubah)"></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Simpan</button></div>
  </form></div>
</div>
<?php require 'includes/footer.php'; ?>
