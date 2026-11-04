<?php
require __DIR__ . '/includes/bootstrap.php';
if ($u = current_user()) redirect(home_for($u));
$err = [];
$old = ['nama' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $old = ['nama' => trim($_POST['nama'] ?? ''), 'email' => trim($_POST['email'] ?? '')];
  $pw = $_POST['password'] ?? '';
  if ($old['nama'] === '' || mb_strlen($old['nama']) > 100) $err['nama'] = 'Nama wajib diisi (maks. 100 karakter).';
  if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Format email tidak valid.';
  elseif (User::emailAda($old['email'])) $err['email'] = 'Email sudah terdaftar.';
  if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) $err['password'] = 'Kata sandi minimal 8 karakter, mengandung huruf dan angka.';
  elseif ($pw !== ($_POST['password_confirmation'] ?? '')) $err['password'] = 'Konfirmasi kata sandi tidak cocok.';
  if (!$err) {
    $id = User::register($old['nama'], $old['email'], $pw);
    session_regenerate_id(true);
    $_SESSION['user'] = ['id_user' => $id, 'nama' => $old['nama'], 'email' => $old['email'], 'role' => 'pelapor'];
    flash('ok', 'Akun aktif. Selamat datang di SAFE VOICE.');
    redirect('pelapor/riwayat.php');
  }
}
layout_start('Daftar'); ?>
<div class="center">
  <div class="authbox card">
    <h1>Daftar akun pelapor</h1>
    <p class="muted">Akun memungkinkan Anda melihat riwayat dan perkembangan laporan.</p>

    <form method="POST"><?= csrf_field() ?>
      <label for="nama">Nama</label>
      <input id="nama" type="text" name="nama" value="<?= e($old['nama']) ?>" required>
      <?php if (isset($err['nama'])): ?><div class="err"><?= e($err['nama']) ?></div>
      <?php endif; ?>
      <label for="email">Email</label>
      <input id="email" type="email" name="email" value="<?= e($old['email']) ?>" required>
      <?php if (isset($err['email'])): ?><div class="err"><?= e($err['email']) ?></div>
      <?php endif; ?>
      <label for="password">Kata sandi
        <span class="opt">(min. 8 karakter, huruf dan angka)</span>
      </label>
      <input id="password" type="password" name="password" required>
      <label for="pc">Ulangi kata sandi</label>
      <input id="pc" type="password" name="password_confirmation" required>
      <?php if (isset($err['password'])): ?><div class="err"><?= e($err['password']) ?></div>
      <?php endif; ?>
      <button class="btn mt" style="width:100%">Buat akun</button>
    </form>

    <p class="small mt">Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a></p>
  </div>
</div>
<?php layout_end();
