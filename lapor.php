<?php
require __DIR__ . '/includes/bootstrap.php';
$u = current_user();
if ($u && $u['role'] === 'admin') {
  http_response_code(403);
  exit('Admin tidak membuat laporan.');
}
$f = [
  'jenis_kekerasan' => '',
  'kronologi' => '',
  'waktu_kejadian' => '',
  'lokasi' => '',
  'wilayah' => '',
  'identitas_korban' => '',
  'identitas_pelaku' => '',
  'hubungan_korban_pelaku' => '',
  'nama_pelapor' => '',
  'kontak_pelapor' => '',
  'kondisi_bahaya' => ''
];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  foreach ($f as $k => $_) $f[$k] = trim((string) ($_POST[$k] ?? ''));
  $files = BuktiPendukung::daftarDariRequest();

  if (!in_array($f['jenis_kekerasan'], Laporan::JENIS, true)) $err['jenis_kekerasan'] = 'Pilih jenis kekerasan.';
  if (mb_strlen($f['kronologi']) < 20) $err['kronologi'] = 'Kronologi minimal 20 karakter.';
  $ts = strtotime($f['waktu_kejadian']);
  if (!$ts || $ts > time()) $err['waktu_kejadian'] = 'Waktu kejadian wajib diisi dan tidak boleh di masa depan.';
  if ($f['lokasi'] === '' || mb_strlen($f['lokasi']) > 255) $err['lokasi'] = 'Lokasi wajib diisi.';
  if ($f['wilayah'] === '' || mb_strlen($f['wilayah']) > 100) $err['wilayah'] = 'Wilayah wajib diisi.';
  foreach (['identitas_korban' => 500, 'identitas_pelaku' => 500, 'hubungan_korban_pelaku' => 100, 'nama_pelapor' => 100, 'kontak_pelapor' => 150] as $k => $max)
    if (mb_strlen($f[$k]) > $max) $err[$k] = "Maksimal $max karakter.";
  if ($m = BuktiPendukung::validasi($files)) $err['bukti'] = $m;
  if (!captcha_check($_POST['captcha'] ?? '')) $err['captcha'] = 'Jawaban CAPTCHA salah. Silakan coba soal yang baru.';

  if (!$err) {
    $f['waktu_kejadian'] = date('Y-m-d H:i:s', $ts);
    if ($u) $f['nama_pelapor'] = $f['kontak_pelapor'] = '';
    try {
      $kode = Laporan::buatLaporan($f, $u['id_user'] ?? null, $files);
      $_SESSION['kode_baru'] = ['kode' => $kode, 'darurat' => $f['kondisi_bahaya'] === '1'];
      redirect('berhasil.php');
    } catch (Throwable $e) {
      $err['umum'] = DEBUG ? $e->getMessage() : 'Laporan gagal disimpan. Silakan coba lagi.';
    }
  }
}
$captcha = captcha_generate();
$er = fn($k) => isset($err[$k]) ? '<div class="err">' . e($err[$k]) . '</div>' : '';
layout_start('Buat laporan', '820px'); ?>

<div class="pagehead">
  <div>
    <h1>Formulir pengaduan KDRT</h1>
    <strong>Buat Pengaduan
      Sampaikan laporan melalui formulir pengaduan.
    </strong>
    <p class="muted"><?= $u ? 'Laporan ini tertaut ke akun Anda dan dapat dilihat di riwayat.' : 'Anda melapor tanpa akun (anonim). Simpan kode laporan di akhir proses.' ?></p>
  </div>
</div>

<form method="POST" enctype="multipart/form-data" class="card"><?= csrf_field() ?>
  <?= $er('umum') ?>
  <label class="check" style="background:#fef2f2;padding:12px;border-radius:8px">
    <input type="checkbox" name="kondisi_bahaya" value="1" <?= $f['kondisi_bahaya'] === '1' ? 'checked' : '' ?>>
    <span>Korban atau saya sedang berada dalam kondisi bahaya saat ini. Laporan akan ditandai darurat dan diprioritaskan.</span>
  </label>
  <label for="jenis">Jenis kekerasan</label>
  <select id="jenis" name="jenis_kekerasan" required>
    <option value="">Pilih jenis</option>
    <?php foreach (Laporan::JENIS as $j): ?>
      <option value="<?= e($j) ?>" <?= $f['jenis_kekerasan'] === $j ? 'selected' : '' ?>><?= e(ucfirst($j)) ?></option><?php endforeach; ?>
  </select><?= $er('jenis_kekerasan') ?>
  <label for="kronologi">Kronologi kejadian</label>
  <textarea id="kronologi" name="kronologi" required><?= e($f['kronologi']) ?></textarea><?= $er('kronologi') ?>
  <div class="grid g2">
    <div><label for="waktu">Waktu kejadian</label>
      <input id="waktu" type="datetime-local" name="waktu_kejadian" value="<?= e($f['waktu_kejadian']) ?>" max="<?= date('Y-m-d\TH:i') ?>" required><?= $er('waktu_kejadian') ?>
    </div>
    <div><label for="wilayah">Wilayah <span class="opt">(kota/kabupaten)</span></label>
      <input id="wilayah" type="text" name="wilayah" value="<?= e($f['wilayah']) ?>" required><?= $er('wilayah') ?>
    </div>
  </div>
  <label for="lokasi">Lokasi kejadian</label>
  <input id="lokasi" type="text" name="lokasi" value="<?= e($f['lokasi']) ?>" required><?= $er('lokasi') ?>
  <div class="grid g2">
    <div>
      <label for="ik">Identitas korban <span class="opt">(opsional)</span></label>
      <input id="ik" type="text" name="identitas_korban" value="<?= e($f['identitas_korban']) ?>"><?= $er('identitas_korban') ?>
    </div>
    <div>
      <label for="ip">Identitas pelaku <span class="opt">(opsional)</span></label>
      <input id="ip" type="text" name="identitas_pelaku" value="<?= e($f['identitas_pelaku']) ?>"><?= $er('identitas_pelaku') ?>
    </div>
  </div>
  <label for="hub">Hubungan korban dan pelaku <span class="opt">(opsional)</span></label>
  <input id="hub" type="text" name="hubungan_korban_pelaku" value="<?= e($f['hubungan_korban_pelaku']) ?>" placeholder="Contoh: suami, ayah, ipar"><?= $er('hubungan_korban_pelaku') ?>
  <?php if (!$u): ?>
    <div class="grid g2">
      <div>
        <label for="np">Nama pelapor <span class="opt">(opsional)</span></label>
        <input id="np" type="text" name="nama_pelapor" value="<?= e($f['nama_pelapor']) ?>">
      </div>
      <div>
        <label for="kp">Kontak pelapor <span class="opt">(opsional)</span></label>
        <input id="kp" type="text" name="kontak_pelapor" value="<?= e($f['kontak_pelapor']) ?>">
      </div>
    </div>
    <p class="small muted">Kosongkan bila ingin tetap anonim. Kontak hanya wajib bila Anda ingin dihubungi petugas.</p>
  <?php endif; ?>
  <label for="bukti">Bukti pendukung <span class="opt">(opsional, JPG/JPEG/PNG/PDF, maks. 5 berkas @ 5 MB)</span></label>
  <input id="bukti" type="file" name="bukti[]" multiple accept=".jpg,.jpeg,.png,.pdf"><?= $er('bukti') ?>
  <label for="captcha">Verifikasi: berapa hasil <?= e($captcha) ?> ?</label>
  <input id="captcha" type="number" name="captcha" required autocomplete="off" style="max-width:160px"><?= $er('captcha') ?>
  <button class="btn mt">Kirim laporan</button>
</form>
<?php layout_end('820px');
