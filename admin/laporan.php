<?php
// 1. INISIALISASI DAN VALIDASI AKSES
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

// 2. MENGAMBIL FILTER DARI URL
$f = [];
// Daftar parameter pencarian dan filter
foreach (
    ['q', 'status', 'jenis', 'urgensi', 'wilayah', 'dari', 'sampai'] as $k
) {
    $f[$k] = trim((string) ($_GET[$k] ?? ''));
}

// 3. PENGATURAN PAGINATION
// Halaman minimal adalah 1
$page = max(1, (int) ($_GET['page'] ?? 1));
// Mengambil data laporan berdasarkan filter
// Setiap halaman menampilkan maksimal 15 laporan
$r = Laporan::cariDanFilter($f, $page, 15);

// 4. MENENTUKAN JENIS HALAMAN
// Periksa apakah halaman menampilkan laporan darurat
$darurat = $f['urgensi'] === 'Darurat';

// 5. MEMULAI TAMPILAN HALAMAN
layout_start('Laporan masuk');
?>

<!-- HEADER HALAMAN -->
<div class="pagehead">
    <div>
        <h1>
            <?= $darurat ? 'Laporan Darurat' : 'Laporan Masuk' ?>
        </h1>
        <p class="muted">
            Diurutkan dari urgensi tertinggi.
            Baris bergaris merah adalah laporan darurat.
        </p>
    </div>
    <div>
        <a class="btn ghost" href="<?= e(url('admin/cetak.php')) ?>">Preview &amp; Cetak Laporan</a>
    </div>
</div>

<!-- FORM PENCARIAN DAN FILTER           -->
<form method="GET" class="card mb">
    <div class="grid g4">
        <!-- PENCARIAN LAPORAN -->
        <div>
            <label style="margin-top: 0" for="q">
                Cari
            </label>
            <input
                id="q"
                type="search"
                name="q"
                value="<?= e($f['q']) ?>"
                placeholder="Kode, lokasi, wilayah, kronologi">
        </div>

        <!-- FILTER STATUS -->
        <div>
            <label style="margin-top: 0" for="st">
                Status
            </label>
            <select id="st" name="status">
                <option value="">
                    Semua
                </option>
                <?php foreach (Laporan::STATUS as $s): ?>
                    <option
                        value="<?= e($s) ?>"
                        <?= $f['status'] === $s ? 'selected' : '' ?>>
                        <?= e($s) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- FILTER JENIS KEKERASAN -->
        <div>
            <label style="margin-top: 0" for="jn">
                Jenis kekerasan
            </label>
            <select id="jn" name="jenis">
                <option value="">
                    Semua
                </option>
                <?php foreach (Laporan::JENIS as $s): ?>
                    <option
                        value="<?= e($s) ?>"
                        <?= $f['jenis'] === $s ? 'selected' : '' ?>>
                        <?= e(ucfirst($s)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- FILTER TINGKAT URGENSI -->
        <div>
            <label style="margin-top: 0" for="ur">
                Tingkat urgensi
            </label>
            <select id="ur" name="urgensi">
                <option value="">
                    Semua
                </option>
                <?php foreach (Laporan::URGENSI as $s): ?>
                    <option
                        value="<?= e($s) ?>"
                        <?= $f['urgensi'] === $s ? 'selected' : '' ?>>
                        <?= e($s) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- FILTER WILAYAH -->
        <div>
            <label for="wl">
                Wilayah
            </label>
            <input
                id="wl"
                type="text"
                name="wilayah"
                value="<?= e($f['wilayah']) ?>">
        </div>

        <!-- FILTER TANGGAL MULAI -->
        <div>
            <label for="dr">
                Dari tanggal
            </label>
            <input
                id="dr"
                type="date"
                name="dari"
                value="<?= e($f['dari']) ?>">
        </div>

        <!-- FILTER TANGGAL AKHIR -->
        <div>
            <label for="sp">
                Sampai tanggal
            </label>
            <input
                id="sp"
                type="date"
                name="sampai"
                value="<?= e($f['sampai']) ?>">
        </div>

        <!-- TOMBOL FILTER DAN RESET -->
        <div style="display: flex; gap: 8px; align-items: end;">
            <button class="btn" type="submit">
                Terapkan
            </button>
            <a
                class="btn ghost"
                href="<?= e(url('admin/laporan.php')) ?>">
                Reset
            </a>
        </div>
    </div>
</form>

<!-- TABEL DATA LAPORAN                  -->
<div class="card tablewrap">
    <table>
        <!-- HEADER TABEL -->
        <thead>
            <tr>
                <th>Kode</th>
                <th>Jenis</th>
                <th>Wilayah</th>
                <th>Urgensi</th>
                <th>Status</th>
                <th>Masuk</th>
                <th></th>
            </tr>
        </thead>

        <!-- ISI TABEL -->
        <tbody>
            <?php foreach ($r['rows'] as $l): ?>
                <tr class="<?= (
                                $l['tingkat_urgensi'] === 'Darurat' ||
                                $l['kondisi_bahaya']
                            ) ? 'darurat' : '' ?>">
                    <!-- KODE LAPORAN -->
                    <td>
                        <strong>
                            <?= e($l['kode_laporan']) ?>
                        </strong>
                        <?php if (!$l['id_user']): ?>
                            <span class="pill">
                                anonim
                            </span>
                        <?php endif; ?>
                    </td>

                    <!-- JENIS KEKERASAN -->
                    <td>
                        <?= e(ucfirst($l['jenis_kekerasan'])) ?>
                    </td>

                    <!-- WILAYAH -->
                    <td>
                        <?= e($l['wilayah']) ?>
                    </td>

                    <!-- TINGKAT URGENSI -->
                    <td>
                        <?= badge($l['tingkat_urgensi']) ?>
                    </td>

                    <!-- STATUS LAPORAN -->
                    <td>
                        <?= badge($l['status']) ?>
                    </td>

                    <!-- TANGGAL LAPORAN MASUK -->
                    <td class="muted small">
                        <?= e(tgl($l['created_at'], true)) ?>
                    </td>

                    <!-- TOMBOL PERIKSA -->
                    <td>
                        <a
                            href="<?= e(
                                        url('admin/detail.php?id=' . $l['id_laporan'])
                                    ) ?>">
                            Periksa
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>

            <!-- KONDISI JIKA DATA KOSONG -->
            <?php if (!$r['rows']): ?>
                <tr>
                    <td colspan="7" class="muted">
                        Tidak ada laporan yang sesuai dengan
                        pencarian atau filter. Ubah kriteria
                        lalu coba lagi.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- NAVIGASI PAGINATION -->
<?php
render_pagination(
    $r['total'],
    $page,
    15
);

// 6. MENGAKHIRI TAMPILAN HALAMAN
layout_end();
?>