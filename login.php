<?php
require __DIR__ . '/includes/bootstrap.php';
if ($u = current_user()) redirect(home_for($u));
$err = null;
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    if (($_SESSION['lock_until'] ?? 0) > time()) {
        $err = 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || ($_POST['password'] ?? '') === '') {
        $err = 'Format email atau kata sandi tidak valid.';
    } elseif ($user = User::login($email, $_POST['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        unset($_SESSION['fail'], $_SESSION['lock_until']);
        redirect(home_for($user));
    } else {
        $_SESSION['fail'] = ($_SESSION['fail'] ?? 0) + 1;
        if ($_SESSION['fail'] >= 5) {
            $_SESSION['lock_until'] = time() + 300;
            $_SESSION['fail'] = 0;
        }
        $err = 'Email atau kata sandi tidak valid.';
    }
}
layout_start('Masuk'); ?>
<div class="center">
    <div class="authbox card">
        <h1>Masuk</h1>
        <p class="muted">Untuk pelapor dan admin SAFE VOICE.</p>
        <form method="POST"><?= csrf_field() ?>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="<?= e($email) ?>" required autofocus>
            <label for="password">Kata sandi</label>
            <input id="password" type="password" name="password" required>
            <?php if ($err): ?><div class="err"><?= e($err) ?></div>
            <?php endif; ?>

            <button class="btn mt" style="width:100%">Masuk</button>
        </form>
        <p class="small mt">Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar sebagai pelapor</a>. Atau <a href="<?= e(url('lapor.php')) ?>">lapor tanpa akun</a>.</p>
    </div>
</div>
<?php layout_end();
