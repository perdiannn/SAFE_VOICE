<?php
require __DIR__ . '/includes/bootstrap.php';
$baru = $_SESSION['kode_baru'] ?? null;
unset($_SESSION['kode_baru']); // ditampilkan sekali
if (!$baru) redirect('index.php');
layout_start('Laporan terkirim', '820px');
?>

<div class="card">
  <span class="pill">Laporan terkirim</span>
  <h1 class="mt">Terima kasih atas keberanian Anda.</h1>
  <p>Simpan kode berikut untuk memantau status laporan. Kode ini hanya ditampilkan sekali.</p>
  <p style="font-size:1.8rem;font-weight:700;letter-spacing:1px;background:var(--soft);padding:14px 18px;border-radius:10px;display:inline-block;user-select:all"><?= e($baru['kode']) ?></p>
  <p>
    <a href="<?= e(url('lacak.php?kode=' . urlencode($baru['kode']))) ?>">Lihat status laporan</a>
  </p>
</div>

<?php if ($baru['darurat']): ?>
  <div class="alertbox mt">
    <h3>Anda menandai kondisi bahaya</h3>
    <p>Laporan Anda diprioritaskan. Untuk keselamatan segera, hubungi layanan berikut:</p>
    <?php render_kontak(KontakDarurat::tampilkan()); ?>
  </div>
<?php endif;
layout_end('820px');
