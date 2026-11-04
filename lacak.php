<?php
require __DIR__ . '/includes/bootstrap.php';
if (($u = current_user()) && $u['role'] === 'admin') redirect('admin/dashboard.php');
$kode = trim($_GET['kode'] ?? '');
$lap = null;
if ($kode !== '') {
  // batasi percobaan untuk mencegah tebak kode: 30 per 10 menit per sesi
  $_SESSION['lacak'] = array_filter($_SESSION['lacak'] ?? [], fn($t) => $t > time() - 600);
  if (count($_SESSION['lacak']) >= 30) {
    http_response_code(429);
    exit('Terlalu banyak percobaan. Coba lagi nanti.');
  }
  $_SESSION['lacak'][] = time();
  $lap = Laporan::findByKode($kode);
}
layout_start('Lacak laporan', '760px'); ?>
<h1>Lacak laporan</h1>
<strong>Pantau perkembangan laporan menggunakan kode pelacakan.</strong>
<form method="GET" class="card mb">
  <label for="kode" style="margin-top:0">Kode laporan</label>
  <input id="kode" type="text" name="kode" value="<?= e($kode) ?>" placeholder="SV-20261031-ABC123" required>
  <button class="btn mt">Cek status</button>
</form>
<?php if ($kode !== '' && !$lap): ?>
  <div class="flash bad">Laporan dengan kode tersebut tidak ditemukan. Periksa kembali penulisan kode.</div>
<?php elseif ($lap): ?>
  <div class="card">
    <h3><?= e($lap['kode_laporan']) ?></h3>
    <p>Status saat ini: <?= badge($lap['status']) ?></p>
    <p class="muted small">Dikirim <?= e(tgl($lap['created_at'], true)) ?></p>
    <?php render_timeline(Laporan::riwayat((int) $lap['id_laporan'])); ?>
  </div>
<?php endif;
layout_end('760px');
