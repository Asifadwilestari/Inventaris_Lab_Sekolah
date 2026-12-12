<?php
define('PUBLIC_PAGE', true);
require 'includes/init.php';
if (user()) redirect('index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=?");
    $stmt->execute([$username]);
    $u = $stmt->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id_user'], 'username' => $u['username'], 'nama_lengkap' => $u['nama_lengkap'], 'role' => $u['role']];
        flash('Selamat datang kembali, ' . $u['nama_lengkap'] . '!', 'success');
        redirect('index.php');
    }
    flash('Username atau password salah.', 'danger');
    redirect('login.php');
}
?>
<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk | Inventaris Lab Sekolah</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body class="login-body">
  <span class="bubble" style="width:260px;height:260px;left:-60px;top:-60px"></span>
  <span class="bubble" style="width:180px;height:180px;right:8%;top:12%;animation-delay:1s"></span>
  <span class="bubble" style="width:340px;height:340px;right:-110px;bottom:-110px;animation-delay:2s"></span>
  <span class="bubble" style="width:120px;height:120px;left:12%;bottom:10%;animation-delay:3s"></span>

  <div class="login-card">
    <div class="text-center mb-4">
      <div class="login-logo"><i class="bi bi-motherboard-fill"></i></div>
      <h3 class="mb-1">Inventaris Lab Sekolah</h3>
      <p class="text-muted mb-0">Masuk untuk mengelola perangkat laboratorium</p>
    </div>
    <form method="post" autocomplete="on">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Username</label>
        <div class="input-icon"><i class="bi bi-person-fill"></i><input class="form-control" name="username" required autofocus placeholder="Masukkan username"></div>
      </div>
      <div class="mb-4">
        <label class="form-label">Password</label>
        <div class="input-icon position-relative"><i class="bi bi-lock-fill"></i>
          <input class="form-control" type="password" name="password" id="pw" required placeholder="Masukkan password">
          <button type="button" class="pw-eye" id="pwEye" aria-label="Tampilkan password"><i class="bi bi-eye-fill" style="position:static;transform:none"></i></button>
        </div>
      </div>
      <button class="btn btn-primary w-100 py-2 fs-6"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk</button>
    </form>
    <p class="text-center text-muted small mt-4 mb-0">Akun awal: <b>admin / admin123</b> atau <b>petugas / petugas123</b></p>
  </div>

  <div class="toast-container position-fixed top-0 end-0 p-3" id="toastBox" style="z-index:2000"></div>
  <script>window.FLASH = <?= json_encode($_SESSION['flash'] ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
  <?php unset($_SESSION['flash']); ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/app.js"></script>
  <script>
    document.getElementById('pwEye').addEventListener('click', function () {
      var i = document.getElementById('pw'), s = i.type === 'password'; i.type = s ? 'text' : 'password';
      this.firstElementChild.className = s ? 'bi bi-eye-slash-fill' : 'bi bi-eye-fill';
    });
  </script>
</body>
</html>
