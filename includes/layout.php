<?php
function layout_start(string $title, string $width = ''): void
{
  $u = current_user();
  $theme = $u ? ($u['role'] === 'admin' ? 'admin' : 'pelapor') : 'public';
  $cur = basename($_SERVER['SCRIPT_NAME']);
  $on = fn(string $f, bool $extra = true) => ($cur === $f && $extra) ? 'on' : '';
?>

  <!DOCTYPE html>
  <html lang="id">

  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - SAFE VOICE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/safevoice.css?v=header20261110')) ?>">
  </head>

  <body class="theme-<?= $theme ?>">
    <?php if ($theme === 'public'): ?>
      <header class="topbar">
        <div class="wrap">
          <a class="brand" href="<?= e(url('index.php')) ?>">SAFE VOICE</a>
          <nav><a href="<?= e(url('kontak.php')) ?>">Kontak darurat</a><a href="<?= e(url('lacak.php')) ?>">Lacak laporan</a>
            <a href="<?= e(url('login.php')) ?>">Masuk</a>
          </nav>
        </div>
      </header>
      <main>
      <?php else: ?>
        <div class="shell">
          <aside class="side">
            <a class="brand" href="<?= e(url(home_for($u))) ?>">SAFE VOICE</a>
            <div class="role"><?= e($u['nama']) ?> (<?= $theme === 'admin' ? 'Admin' : 'Pelapor' ?>)</div>
            <?php if ($theme === 'admin'): $dar = ($_GET['urgensi'] ?? '') === 'Darurat'; ?>
              <a href="<?= e(url('admin/dashboard.php')) ?>" class="<?= $on('dashboard.php') ?>">Dashboard</a>
              <a href="<?= e(url('admin/laporan.php')) ?>" class="<?= ($cur === 'laporan.php' || $cur === 'detail.php') && !$dar ? 'on' : '' ?>">Laporan masuk</a>
              <a href="<?= e(url('admin/laporan.php?urgensi=Darurat')) ?>" class="<?= $cur === 'laporan.php' && $dar ? 'on' : '' ?>">Laporan darurat</a>
            <?php else: ?>
              <a href="<?= e(url('pelapor/riwayat.php')) ?>" class="<?= in_array($cur, ['riwayat.php', 'detail.php']) ? 'on' : '' ?>">Riwayat laporan</a>
              <a href="<?= e(url('lapor.php')) ?>" class="<?= $on('lapor.php') ?>">Buat laporan</a>
              <a href="<?= e(url('kontak.php')) ?>" class="<?= $on('kontak.php') ?>">Kontak darurat</a>
              <a href="<?= e(url('lacak.php')) ?>" class="<?= $on('lacak.php') ?>">Lacak dengan kode</a>
            <?php endif; ?>
            <div class="grow"></div>
            <form method="POST" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button>Keluar</button></form>
          </aside>
          <main class="main">
        <?php endif;
      if ($m = flash('ok')) echo '<div class="flash" role="status">' . e($m) . '</div>';
      if ($m = flash('err')) echo '<div class="flash bad" role="alert">' . e($m) . '</div>';
      echo $width ? '<div class="' . ($theme === 'public' ? 'wrap section' : '') . '" style="max-width:' . e($width) . '">' : '';
    }

    function layout_end(string $width = ''): void
    {
      echo $width ? '</div>' : '';
      if (!current_user()) echo '</main><footer class="foot">SAFE VOICE - Sistem Informasi Pengaduan KDRT. Bila Anda dalam bahaya langsung, hubungi 110 atau 129.</footer>';
      else echo '</main></div>';
      echo '</body></html>';
    }
