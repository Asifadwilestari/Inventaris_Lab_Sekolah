<?php
require 'includes/init.php';
$pageTitle = 'Profil & Password';
$id = user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'profil') {
        $nama = trim($_POST['nama_lengkap'] ?? '');
        if ($nama === '') flash('Nama lengkap wajib diisi.', 'warning');
        else { $pdo->prepare("UPDATE users SET nama_lengkap=? WHERE id_user=?")->execute([$nama, $id]); $_SESSION['user']['nama_lengkap'] = $nama; flash('Profil berhasil diperbarui.'); }
    } elseif ($aksi === 'password') {
        $q = $pdo->prepare("SELECT password_hash FROM users WHERE id_user=?"); $q->execute([$id]);
        $baru = $_POST['password_baru'] ?? '';
        if (!password_verify($_POST['password_lama'] ?? '', (string)$q->fetchColumn())) flash('Password lama tidak sesuai.', 'danger');
        elseif (strlen($baru) < 6) flash('Password baru minimal 6 karakter.', 'warning');
        elseif ($baru !== ($_POST['password_konfirmasi'] ?? '')) flash('Konfirmasi password tidak cocok.', 'warning');
        else { $pdo->prepare("UPDATE users SET password_hash=? WHERE id_user=?")->execute([password_hash($baru, PASSWORD_DEFAULT), $id]); flash('Password berhasil diganti.'); }
    }
    redirect('profil.php');
}
$u = $pdo->prepare("SELECT * FROM users WHERE id_user=?"); $u->execute([$id]); $u = $u->fetch();
require 'includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-5 fade-in d1"><div class="card h-100"><div class="card-head"><h5><i class="bi bi-person-circle"></i> Profil Saya</h5></div><div class="card-body-pad">
    <div class="text-center mb-3"><span class="avatar mx-auto" style="width:84px;height:84px;font-size:2.2rem"><?= e(inisial($u['nama_lengkap'])) ?></span>
      <div class="mt-2"><span class="chip chip-<?= $u['role'] === 'Admin' ? 'primary' : 'success' ?>"><?= e($u['role']) ?></span></div></div>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
      <div class="mb-3"><label class="form-label">Username</label><input class="form-control" value="<?= e($u['username']) ?>" disabled></div>
      <div class="mb-3"><label class="form-label">Nama Lengkap</label><input class="form-control" name="nama_lengkap" required maxlength="100" value="<?= e($u['nama_lengkap']) ?>"></div>
      <button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Simpan Profil</button>
    </form>
  </div></div></div>
  <div class="col-lg-7 fade-in d2"><div class="card h-100"><div class="card-head"><h5><i class="bi bi-shield-lock-fill"></i> Ganti Password</h5></div><div class="card-body-pad">
    <form method="post" class="row g-3"><?= csrf_field() ?><input type="hidden" name="aksi" value="password">
      <div class="col-12"><label class="form-label">Password Lama</label><input type="password" class="form-control" name="password_lama" required autocomplete="current-password"></div>
      <div class="col-md-6"><label class="form-label">Password Baru</label><input type="password" class="form-control" name="password_baru" required minlength="6" autocomplete="new-password"></div>
      <div class="col-md-6"><label class="form-label">Konfirmasi Password Baru</label><input type="password" class="form-control" name="password_konfirmasi" required minlength="6" autocomplete="new-password"></div>
      <div class="col-12"><button class="btn btn-primary"><i class="bi bi-key-fill me-1"></i> Ganti Password</button></div>
    </form>
  </div></div></div>
</div>
<?php require 'includes/footer.php'; ?>
