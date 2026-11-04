<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('pelapor');
$l = Laporan::find((int) ($_GET['id'] ?? 0));
if (!$l || (int) $l['id_user'] !== $u['id_user']) {
  http_response_code(404);
  exit('Laporan tidak ditemukan.');
}
layout_start($l['kode_laporan']);
?>

<div class="pagehead">
  <div>
    <h1><?= e($l['kode_laporan']) ?></h1>
    <p class="muted"><?= e(ucfirst($l['jenis_kekerasan'])) ?> - <?= e($l['wilayah']) ?></p>
  </div>
  <a href="<?= e(url('pelapor/riwayat.php')) ?>">Kembali ke riwayat</a>
</div>

<div class="grid g2">
  <div class="card">
    <h3>Perkembangan Laporan</h3>
    <?php render_timeline(Laporan::riwayat((int) $l['id_laporan'])); ?>
  </div>

  <div class="card">
    <h3>Ringkasan</h3>
    <p>Status: <?= badge($l['status']) ?></p>
    <p class="muted small">Waktu kejadian: <?= e(tgl($l['waktu_kejadian'], true)) ?>
      <br>Lokasi: <?= e($l['lokasi']) ?>
    </p>
    <p><?= nl2br(e($l['kronologi'])) ?></p>
    <?php if ($bk = BuktiPendukung::byLaporan((int) $l['id_laporan'])): ?><h3>Bukti</h3>
      <ul>
        <?php foreach ($bk as $b): ?>
          <li>
            <a href="<?= e(url('bukti.php?id=' . $b['id_bukti'])) ?>" target="_blank" rel="noopener"><?= e($b['nama_file']) ?></a>
            <span class="muted small">(<?= (int) $b['ukuran_file'] ?> KB)</span>
          </li>
        <?php endforeach; ?>
      </ul><?php endif; ?>
  </div>
</div>
<?php layout_end(); ?>