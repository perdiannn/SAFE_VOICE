<?php
// 1. INISIALISASI DAN VALIDASI AKSES
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');
$id = (int) ($_GET['id'] ?? 0);
$l = Laporan::find($id);
// Periksa apakah laporan tersedia
if (!$l) {
    http_response_code(404);
    exit('Laporan tidak ditemukan.');
}
$err = null;

// 2. PROSES FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';

    // A. VERIFIKASI DAN PERBARUI STATUS
    if ($aksi === 'status') {
        $st = $_POST['status'] ?? '';
        $ur = $_POST['tingkat_urgensi'] ?? '';
        $ket = trim($_POST['keterangan'] ?? '');
        // Validasi status dan tingkat urgensi
        if (
            !in_array($st, Laporan::STATUS, true) ||
            !in_array($ur, Laporan::URGENSI, true)
        ) {
            $err = 'Status atau urgensi tidak valid.';
            // Alasan penolakan wajib diisi
        } elseif ($st === 'Ditolak' && $ket === '') {
            $err = 'Alasan penolakan wajib diisi.';
            // Validasi panjang keterangan
        } elseif (mb_strlen($ket) > 1000) {
            $err = 'Keterangan maksimal 1000 karakter.';
        } else {
            // Simpan perubahan status laporan
            Laporan::perbaruiStatus(
                $id,
                $st,
                $ket,
                $admin['id_user'],
                $ur
            );
            flash('ok', 'Status laporan diperbarui.');
            redirect('admin/detail.php?id=' . $id);
        }

        // B. TERUSKAN LAPORAN KE PIHAK BERWENANG
    } elseif ($aksi === 'teruskan') {
        $err = PenerusanLaporan::teruskan(
            $l,
            (int) ($_POST['id_lembaga'] ?? 0),
            $admin['id_user']
        );
        if (!$err) {
            flash('ok', 'Laporan berhasil diteruskan.');
            redirect('admin/detail.php?id=' . $id);
        }
    }
    // Ambil kembali data laporan terbaru
    $l = Laporan::find($id);
}

// 3. AMBIL DATA LEMBAGA
$lembaga = PihakBerwenang::semua();

// 4. TAMPILAN HALAMAN DETAIL LAPORAN
layout_start($l['kode_laporan']);
?>
<div class="report-detail-page">
<!-- HEADER DETAIL LAPORAN -->
<div class="pagehead">
    <div>
        <a href="<?= e(url('admin/laporan.php')) ?>">
            Kembali ke daftar
        </a>
        <h1><?= e($l['kode_laporan']) ?></h1>
        <div class="detail-status-summary" aria-label="Ringkasan kondisi laporan">
            <span class="detail-status-item urgency-item">
                <span class="detail-status-label">Urgensi</span>
                <?= badge($l['tingkat_urgensi']) ?>
            </span>
            <span class="detail-status-item status-item">
                <span class="detail-status-label">Status</span>
                <?= badge($l['status']) ?>
            </span>
            <?php if ($l['kondisi_bahaya']): ?>
                <span class="detail-status-item danger-flag-item">
                    <span class="detail-status-label">Peringatan</span>
                    <span class="badge badge-darurat">Pelapor menandai kondisi bahaya</span>
                </span>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- PESAN ERROR -->
<?php if ($err): ?>
    <div class="flash bad" role="alert">
        <?= e($err) ?>
    </div>
<?php endif; ?>

<!-- KONTEN UTAMA -->
<div class="grid g2">
    <!-- KOLOM KIRI: DETAIL LAPORAN -->
    <div class="card">
        <h3>Detail laporan</h3>
        <div class="tablewrap">
        <table>
            <tbody>
                <tr>
                    <th>Jenis</th>
                    <td>
                        <?= e(ucfirst($l['jenis_kekerasan'])) ?>
                    </td>
                </tr>
                <tr>
                    <th>Waktu kejadian</th>
                    <td>
                        <?= e(tgl($l['waktu_kejadian'], true)) ?>
                    </td>
                </tr>
                <tr>
                    <th>Lokasi</th>
                    <td>
                        <?= e($l['lokasi']) ?>,
                        <?= e($l['wilayah']) ?>
                    </td>
                </tr>
                <tr>
                    <th>Korban</th>
                    <td>
                        <?= e($l['identitas_korban'] ?: '-') ?>
                    </td>
                </tr>
                <tr>
                    <th>Pelaku</th>
                    <td>
                        <?= e($l['identitas_pelaku'] ?: '-') ?>
                    </td>
                </tr>
                <tr>
                    <th>Hubungan</th>
                    <td>
                        <?= e($l['hubungan_korban_pelaku'] ?: '-') ?>
                    </td>
                </tr>
                <tr>
                    <th>Pelapor</th>
                    <td>
                        <?php if ($l['id_user']): ?>
                            <?= e(
                                $l['nama_akun'] .
                                    ' (' . $l['email_akun'] . ')'
                            ) ?>

                        <?php else: ?>
                            Anonim
                            <?= e(
                                trim(
                                    $l['nama_pelapor'] . ' ' .
                                        $l['kontak_pelapor']
                                )
                            ) ?>
                        <?php endif; ?>
                    </td>
                </tr>
            </tbody>
        </table>
        </div>

        <!-- KRONOLOGI KEJADIAN -->
        <h3 class="mt">Kronologi</h3>
        <p>
            <?= nl2br(e($l['kronologi'])) ?>
        </p>

        <!-- BUKTI PENDUKUNG -->
        <h3>Bukti pendukung</h3>
        <?php
        $bukti = BuktiPendukung::byLaporan($id);
        ?>
        <?php if ($bukti): ?>
            <?php foreach ($bukti as $b): ?>
                <div>
                    <a
                        href="<?= e(url('bukti.php?id=' . $b['id_bukti'])) ?>"
                        target="_blank"
                        rel="noopener">
                        <?= e($b['nama_file']) ?>
                    </a>
                    <span class="muted small">
                        <?= e(strtoupper($b['tipe_file'])) ?>,
                        <?= (int) $b['ukuran_file'] ?> KB
                    </span>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="muted">
                Tidak ada bukti dilampirkan.
            </p>
        <?php endif; ?>
    </div>

    <!-- KOLOM KANAN: PENGELOLAAN LAPORAN   -->

    <div class="grid" style="align-content: start">
        <!-- FORM VERIFIKASI DAN STATUS -->
        <form class="card" method="POST">
            <?= csrf_field() ?>
            <input
                type="hidden"
                name="aksi"
                value="status">
            <h3>Verifikasi dan perbarui status</h3>
            <label for="status">
                Status
            </label>
            <select id="status" name="status">
                <?php foreach (Laporan::STATUS as $s): ?>
                    <option
                        value="<?= e($s) ?>"
                        <?= $l['status'] === $s ? 'selected' : '' ?>>
                        <?= e($s) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="urg">
                Tingkat urgensi
            </label>
            <select id="urg" name="tingkat_urgensi">
                <?php foreach (Laporan::URGENSI as $s): ?>
                    <option
                        value="<?= e($s) ?>"
                        <?= $l['tingkat_urgensi'] === $s ? 'selected' : '' ?>>
                        <?= e($s) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="ket">
                Keterangan
                <span class="opt">
                    (wajib bila Ditolak; terlihat oleh pelapor)
                </span>
            </label>
            <textarea
                id="ket"
                name="keterangan"
                style="min-height: 80px"></textarea>

            <button class="btn mt" type="submit">
                Simpan perubahan
            </button>
        </form>

        <!-- FORM PENERUSAN LAPORAN -->
        <form class="card" method="POST">
            <?= csrf_field() ?>
            <input
                type="hidden"
                name="aksi"
                value="teruskan">
            <h3>Teruskan ke pihak berwenang</h3>
            <select
                id="id_lembaga_select"
                name="id_lembaga"
                aria-label="Lembaga tujuan"
                required>
                <?php foreach ($lembaga as $p): ?>
                    <option value="<?= (int) $p['id_lembaga'] ?>">
                        <?= e($p['nama_lembaga']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="detail-forward-actions mt">
                <button class="btn" type="submit">
                    Teruskan laporan
                </button>
                <?php $firstLembagaId = $lembaga ? (int) $lembaga[0]['id_lembaga'] : 0; ?>
                <a
                    id="btn-preview-lembaga"
                    class="btn ghost"
                    data-base-url="<?= e(url('admin/cetak.php?id_laporan=' . $id)) ?>"
                    href="<?= e(url('admin/cetak.php?id_laporan=' . $id . ($firstLembagaId ? '&id_lembaga=' . $firstLembagaId : ''))) ?>">
                    Preview &amp; cetak
                </a>
            </div>

            <!-- RIWAYAT PENERUSAN -->
            <?php $riwayatPenerusan = PenerusanLaporan::byLaporan($id); ?>
            <?php if ($riwayatPenerusan): ?>
                <div class="forward-history mt">
                    <?php foreach ($riwayatPenerusan as $p): ?>
                        <div class="forward-history-item">
                            <span class="small muted">
                                Diteruskan ke
                                <strong><?= e($p['nama_lembaga']) ?></strong>
                                pada
                                <?= e(tgl($p['waktu_diteruskan'], true)) ?>
                            </span>
                            <a
                                class="forward-print-link"
                                href="<?= e(url('admin/cetak.php?id_penerusan=' . (int) $p['id_penerusan'])) ?>">
                                Preview &amp; Cetak
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </form>
        <script>
            (function () {
                var sel = document.getElementById('id_lembaga_select');
                var btn = document.getElementById('btn-preview-lembaga');
                if (!sel || !btn) return;
                function syncPreviewHref() {
                    var base = btn.getAttribute('data-base-url');
                    btn.setAttribute('href', base + '&id_lembaga=' + encodeURIComponent(sel.value));
                }
                sel.addEventListener('change', syncPreviewHref);
                syncPreviewHref();
            })();
        </script>

        <!-- RIWAYAT PERUBAHAN STATUS -->
        <div class="card">
            <h3>Riwayat status</h3>
            <?php
            render_timeline(
                Laporan::riwayat($id),
                true
            );
            ?>
        </div>
    </div>
</div>

<!-- AKHIR HALAMAN -->
</div>
<?php
layout_end();
?>