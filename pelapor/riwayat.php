<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('pelapor');
$page = max(1, (int) ($_GET['page'] ?? 1));
$r = Laporan::cariDanFilter([], $page, 10, $u['id_user']);
layout_start('Riwayat laporan');
?>

<div class="pagehead">
  <div>
    <h1>Riwayat laporan</h1>
    <p class="muted">Seluruh laporan yang Anda kirim dengan akun ini.</p>
  </div>
  <a class="btn" href="<?= e(url('lapor.php')) ?>">Buat laporan baru</a>
</div>

<div class="card tablewrap">
  <table>
    <thead>
      <tr>
        <th>Kode</th>
        <th>Jenis</th>
        <th>Tanggal</th>
        <th>Status</th>
        <th></th>
      </tr>
    </thead>
    <tbody>

      <?php foreach ($r['rows'] as $l): ?>
        <tr>
          <td>
            <strong><?= e($l['kode_laporan']) ?></strong>
          </td>
          <td><?= e(ucfirst($l['jenis_kekerasan'])) ?></td>
          <td><?= e(tgl($l['created_at'])) ?></td>
          <td><?= badge($l['status']) ?></td>
          <td><a href="<?= e(url('pelapor/detail.php?id=' . $l['id_laporan'])) ?>">Lihat status</a></td>
        </tr>

      <?php endforeach;
      if (!$r['rows']): ?>
        <tr>
          <td colspan="5" class="muted">Belum ada laporan.
            <a href="<?= e(url('lapor.php')) ?>">Buat laporan pertama Anda</a>.
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php render_pagination($r['total'], $page, 10);
layout_end();
