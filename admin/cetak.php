<?php
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');

// Helper format nama pelapor untuk dokumen cetak
$formatPelapor = static function (array $row): string {
    if (!empty($row['id_user'])) {
        $nama = $row['nama_akun'] ?? '';
        $email = $row['email_akun'] ?? '';
        return trim($nama . ($email ? " ($email)" : '')) ?: '-';
    }
    $ket = trim(($row['nama_pelapor'] ?? '') . ' ' . ($row['kontak_pelapor'] ?? ''));
    return 'Anonim' . ($ket !== '' ? " ($ket)" : '');
};

// Proses penerusan langsung dari halaman preview satuan (bila admin menekan tombol teruskan)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['aksi'] ?? '') === 'teruskan') {
        $idLaporanPost = (int) ($_POST['id_laporan'] ?? 0);
        $idLembagaPost = (int) ($_POST['id_lembaga'] ?? 0);
        $laporanPost = Laporan::find($idLaporanPost);
        if (!$laporanPost) {
            http_response_code(404);
            exit('Laporan tidak ditemukan.');
        }
        $err = PenerusanLaporan::teruskan($laporanPost, $idLembagaPost, $admin['id_user']);
        if ($err) {
            flash('err', $err);
        } else {
            flash('ok', 'Laporan berhasil diteruskan ke pihak berwenang.');
        }
        redirect('admin/cetak.php?id_laporan=' . $idLaporanPost . '&id_lembaga=' . $idLembagaPost);
    }
}

$lembagaList = PihakBerwenang::semuaDenganJumlah();
$idPenerusan = (int) ($_GET['id_penerusan'] ?? 0);
$idLaporan = (int) ($_GET['id_laporan'] ?? 0);
$idLembaga = (int) ($_GET['id_lembaga'] ?? 0);

// Jika datang dari link riwayat penerusan spesifik
$penerusanAktif = null;
if ($idPenerusan > 0) {
    $penerusanAktif = PenerusanLaporan::find($idPenerusan);
    if (!$penerusanAktif) {
        http_response_code(404);
        exit('Data penerusan tidak ditemukan.');
    }
    if ($idLaporan <= 0) {
        $idLaporan = (int) $penerusanAktif['id_laporan'];
    }
    if ($idLembaga <= 0) {
        $idLembaga = (int) $penerusanAktif['id_lembaga'];
    } elseif ($idLembaga !== (int) $penerusanAktif['id_lembaga']) {
        $penerusanAktif = null;
    }
}

// MODE 1: PREVIEW & CETAK SURAT RUJUKAN SATUAN (BERDASARKAN LAPORAN + PIHAK BERWENANG DIPILIH)
if ($idLaporan > 0) {
    $l = Laporan::find($idLaporan);
    if (!$l) {
        http_response_code(404);
        exit('Laporan tidak ditemukan.');
    }

    $riwayatTeruskan = PenerusanLaporan::byLaporan($idLaporan);
    if ($idLembaga <= 0) {
        if ($riwayatTeruskan) {
            $last = end($riwayatTeruskan);
            $idLembaga = (int) $last['id_lembaga'];
        } elseif ($lembagaList) {
            $idLembaga = (int) $lembagaList[0]['id_lembaga'];
        }
    }

    $lembagaTerpilih = $idLembaga > 0 ? PihakBerwenang::find($idLembaga) : null;
    if (!$lembagaTerpilih) {
        http_response_code(404);
        exit('Pihak berwenang tidak ditemukan.');
    }

    if (!$penerusanAktif) {
        $penerusanAktif = PenerusanLaporan::findByLaporanDanLembaga($idLaporan, $idLembaga);
    }

    $bukti = BuktiPendukung::byLaporan($idLaporan);
    $riwayatStatus = Laporan::riwayat($idLaporan);
    $bisaDiteruskan = in_array($l['status'], ['Diverifikasi', 'Diproses', 'Ditindaklanjuti'], true);

    layout_start('Preview & Cetak - ' . $l['kode_laporan']);
    ?>
    <div class="print-page">
      <div class="pagehead no-print">
        <div>
          <a href="<?= e(url('admin/detail.php?id=' . $idLaporan)) ?>">Kembali ke detail laporan</a>
          <h1>Preview &amp; Cetak Laporan Rujukan</h1>
          <p class="muted">
            Pratinjau surat pengantar dan rincian laporan <strong><?= e($l['kode_laporan']) ?></strong> untuk pihak berwenang yang dipilih.
          </p>
        </div>
        <div class="print-actions">
          <a class="btn ghost" href="<?= e(url('admin/cetak.php?id_lembaga=' . $idLembaga)) ?>">Rekap lembaga ini</a>
          <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
      </div>

      <div class="card mb no-print">
        <form method="GET" class="print-switch-form">
          <input type="hidden" name="id_laporan" value="<?= $idLaporan ?>">
          <div class="print-switch-field">
            <label for="id_lembaga_preview" style="margin-top:0">Pihak berwenang tujuan preview</label>
            <select id="id_lembaga_preview" name="id_lembaga" onchange="this.form.submit()">
              <?php foreach ($lembagaList as $p): ?>
                <option value="<?= (int) $p['id_lembaga'] ?>" <?= (int) $p['id_lembaga'] === $idLembaga ? 'selected' : '' ?>>
                  <?= e($p['nama_lembaga']) ?> (<?= e($p['kontak']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="print-switch-buttons">
            <button type="submit" class="btn ghost">Perbarui Preview</button>
          </div>
        </form>

        <?php if ($penerusanAktif): ?>
          <div class="note mt">
            Laporan ini sudah diteruskan ke <strong><?= e($lembagaTerpilih['nama_lembaga']) ?></strong>
            pada <strong><?= e(tgl($penerusanAktif['waktu_diteruskan'], true)) ?></strong>
            <?= !empty($penerusanAktif['nama_admin']) ? 'oleh ' . e($penerusanAktif['nama_admin']) : '' ?>.
          </div>
        <?php else: ?>
          <div class="flash bad mt" style="margin-bottom:0">
            <strong>Mode Draft Preview:</strong> Laporan ini belum diteruskan ke
            <strong><?= e($lembagaTerpilih['nama_lembaga']) ?></strong>.
            <?php if ($bisaDiteruskan): ?>
              Anda tetap dapat meninjau atau mencetak preview, atau meneruskannya langsung sekarang.
              <form method="POST" style="margin-top:10px">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="teruskan">
                <input type="hidden" name="id_laporan" value="<?= $idLaporan ?>">
                <input type="hidden" name="id_lembaga" value="<?= $idLembaga ?>">
                <button type="submit" class="btn">Teruskan ke <?= e($lembagaTerpilih['nama_lembaga']) ?></button>
              </form>
            <?php else: ?>
              Ubah status menjadi <em>Diverifikasi</em> atau <em>Diproses</em> di halaman detail sebelum meneruskan laporan.
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <article class="print-sheet print-sheet-single" id="print-sheet-single">
        <header class="print-letterhead">
          <div>
            <div class="print-org">SAFE VOICE</div>
            <div class="print-org-sub">Sistem Informasi Pengaduan Kekerasan Dalam Rumah Tangga (KDRT)</div>
          </div>
          <div class="print-doc-meta">
            <div><strong>No. Laporan:</strong> <?= e($l['kode_laporan']) ?></div>
            <div><strong>Tanggal Cetak:</strong> <?= e(tgl(date('Y-m-d H:i:s'), true)) ?></div>
            <div><strong>Status Dokumen:</strong> <?= $penerusanAktif ? 'Resmi Diteruskan' : 'Draft Preview' ?></div>
          </div>
        </header>

        <h2 class="print-title">LAPORAN RUJUKAN PENGADUAN KDRT</h2>

        <section class="print-recipient">
          <div><strong>Kepada Yth.</strong></div>
          <div class="print-recipient-name"><?= e($lembagaTerpilih['nama_lembaga']) ?></div>
          <div class="muted small">Kontak Layanan: <?= e($lembagaTerpilih['kontak']) ?></div>
          <div class="small" style="margin-top:6px">
            <?php if ($penerusanAktif): ?>
              Diteruskan pada <strong><?= e(tgl($penerusanAktif['waktu_diteruskan'], true)) ?></strong>
              <?= !empty($penerusanAktif['nama_admin']) ? ' oleh <strong>' . e($penerusanAktif['nama_admin']) . '</strong>' : '' ?>.
            <?php else: ?>
              <em>Pratinjau surat rujukan (belum tercatat diteruskan ke lembaga ini).</em>
            <?php endif; ?>
          </div>
        </section>

        <p class="print-intro">
          Dengan hormat, bersama dokumen ini kami sampaikan ringkasan dan rincian laporan pengaduan KDRT
          yang tercatat pada sistem SAFE VOICE untuk dapat ditindaklanjuti sesuai kewenangan
          <strong><?= e($lembagaTerpilih['nama_lembaga']) ?></strong>.
        </p>

        <h3 class="print-section-heading">I. Ringkasan Status &amp; Data Kejadian</h3>
        <table class="print-kv-table">
          <tbody>
            <tr>
              <th>Kode Laporan</th>
              <td><strong><?= e($l['kode_laporan']) ?></strong></td>
              <th>Tanggal Masuk</th>
              <td><?= e(tgl($l['created_at'], true)) ?></td>
            </tr>
            <tr>
              <th>Status Laporan</th>
              <td><?= badge($l['status']) ?></td>
              <th>Tingkat Urgensi</th>
              <td>
                <?= badge($l['tingkat_urgensi']) ?>
                <?php if ($l['kondisi_bahaya']): ?>
                  <span class="badge badge-darurat">Kondisi Bahaya</span>
                <?php endif; ?>
              </td>
            </tr>
            <tr>
              <th>Jenis Kekerasan</th>
              <td><?= e(ucfirst($l['jenis_kekerasan'])) ?></td>
              <th>Waktu Kejadian</th>
              <td><?= e(tgl($l['waktu_kejadian'], true)) ?></td>
            </tr>
            <tr>
              <th>Lokasi Kejadian</th>
              <td colspan="3"><?= e($l['lokasi']) ?>, <?= e($l['wilayah']) ?></td>
            </tr>
          </tbody>
        </table>

        <h3 class="print-section-heading">II. Identitas Terkait &amp; Pelapor</h3>
        <table class="print-kv-table">
          <tbody>
            <tr>
              <th>Identitas Korban</th>
              <td><?= e($l['identitas_korban'] ?: '-') ?></td>
              <th>Identitas Pelaku</th>
              <td><?= e($l['identitas_pelaku'] ?: '-') ?></td>
            </tr>
            <tr>
              <th>Hubungan Korban &amp; Pelaku</th>
              <td><?= e($l['hubungan_korban_pelaku'] ?: '-') ?></td>
              <th>Pelapor</th>
              <td><?= e($formatPelapor($l)) ?></td>
            </tr>
          </tbody>
        </table>

        <h3 class="print-section-heading">III. Kronologi Kejadian</h3>
        <div class="print-chronology"><?= nl2br(e($l['kronologi'])) ?></div>

        <h3 class="print-section-heading">IV. Bukti Pendukung (<?= count($bukti) ?> berkas)</h3>
        <?php if ($bukti): ?>
          <table class="print-data-table">
            <thead>
              <tr>
                <th style="width:42px">No</th>
                <th>Nama Berkas</th>
                <th style="width:90px">Tipe</th>
                <th style="width:110px">Ukuran</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($bukti as $idx => $b): ?>
                <tr>
                  <td><?= $idx + 1 ?></td>
                  <td><?= e($b['nama_file']) ?></td>
                  <td><?= e(strtoupper($b['tipe_file'])) ?></td>
                  <td><?= (int) $b['ukuran_file'] ?> KB</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <p class="muted small">Tidak ada berkas bukti pendukung yang dilampirkan.</p>
        <?php endif; ?>

        <h3 class="print-section-heading">V. Riwayat Penanganan</h3>
        <?php if ($riwayatStatus): ?>
          <table class="print-data-table">
            <thead>
              <tr>
                <th style="width:150px">Waktu</th>
                <th style="width:130px">Status</th>
                <th>Keterangan</th>
                <th style="width:140px">Petugas</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($riwayatStatus as $rs): ?>
                <tr>
                  <td><?= e(tgl($rs['created_at'], true)) ?></td>
                  <td><?= e($rs['status']) ?></td>
                  <td><?= e($rs['keterangan'] ?: '-') ?></td>
                  <td><?= e($rs['nama_user'] ?: 'Sistem / Pelapor') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <p class="muted small">Belum ada riwayat penanganan.</p>
        <?php endif; ?>

        <footer class="print-signatures">
          <div class="print-sign-box print-sign-left">
            <div class="small muted">Diterima oleh Pihak Berwenang,</div>
            <div class="small"><strong><?= e($lembagaTerpilih['nama_lembaga']) ?></strong></div>
            <div class="print-sign-space"></div>
            <div class="print-sign-line">( ........................................ )</div>
          </div>
          <div class="print-sign-box print-sign-right">
            <div class="small muted">Dicetak pada <?= e(tgl(date('Y-m-d'))) ?></div>
            <div class="small"><strong>Admin Pengelola SAFE VOICE</strong></div>
            <div class="print-sign-space"></div>
            <div class="print-sign-line"><strong><?= e($admin['nama']) ?></strong></div>
          </div>
        </footer>
      </article>
    </div>
    <script>
      (function () {
        var sheet = document.getElementById('print-sheet-single');
        if (!sheet) return;
        window.addEventListener('beforeprint', function () {
          sheet.style.zoom = '';
          // Kompensasi perbedaan skala layar vs @media print A4 portrait yang lebih ringkas
          var maxH = 1150;
          var h = sheet.scrollHeight;
          if (h > maxH) {
            var scale = Math.max(0.68, 1120 / h);
            sheet.style.zoom = scale.toFixed(3);
          }
        });
        window.addEventListener('afterprint', function () {
          sheet.style.zoom = '';
        });
      })();
    </script>
    <?php
    layout_end();
    exit;
}

// MODE 2: REKAPITULASI & PREVIEW LAPORAN DITERUSKAN BERDASARKAN PIHAK BERWENANG
$f = [
    'id_lembaga' => $idLembaga > 0 ? (string) $idLembaga : '',
    'dari' => trim((string) ($_GET['dari'] ?? '')),
    'sampai' => trim((string) ($_GET['sampai'] ?? '')),
    'urgensi' => trim((string) ($_GET['urgensi'] ?? '')),
    'q' => trim((string) ($_GET['q'] ?? '')),
];
$tampilan = ($_GET['tampilan'] ?? 'ringkas') === 'detail' ? 'detail' : 'ringkas';

$lembagaTerpilih = $idLembaga > 0 ? PihakBerwenang::find($idLembaga) : null;
$rows = PenerusanLaporan::daftarUntukCetak($f);
$buktiByLaporan = $tampilan === 'detail'
    ? BuktiPendukung::byLaporanIds(array_column($rows, 'id_laporan'))
    : [];

$totalDarurat = 0;
$lembagaUnik = [];
foreach ($rows as $row) {
    if ($row['tingkat_urgensi'] === 'Darurat' || !empty($row['kondisi_bahaya'])) {
        $totalDarurat++;
    }
    $lembagaUnik[(int) $row['id_lembaga']] = $row['nama_lembaga'];
}

layout_start('Preview & Cetak Laporan');
?>
<div class="print-page">
  <div class="pagehead no-print">
    <div>
      <h1>Preview &amp; Cetak Laporan</h1>
      <p class="muted">
        Pilih pihak berwenang untuk melihat preview laporan yang diteruskan, lalu cetak atau simpan sebagai PDF.
      </p>
    </div>
    <div class="print-actions">
      <button type="button" class="btn" onclick="window.print()" <?= !$rows ? 'disabled' : '' ?>>
        Cetak Laporan
      </button>
    </div>
  </div>

  <form method="GET" class="card mb no-print">
    <div class="grid g4">
      <div>
        <label style="margin-top:0" for="id_lembaga">Pihak berwenang</label>
        <select id="id_lembaga" name="id_lembaga">
          <option value="">Semua pihak berwenang</option>
          <?php foreach ($lembagaList as $p): ?>
            <option value="<?= (int) $p['id_lembaga'] ?>" <?= $idLembaga === (int) $p['id_lembaga'] ? 'selected' : '' ?>>
              <?= e($p['nama_lembaga']) ?> (<?= (int) $p['jumlah_diteruskan'] ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label style="margin-top:0" for="dari">Diteruskan dari</label>
        <input id="dari" type="date" name="dari" value="<?= e($f['dari']) ?>">
      </div>

      <div>
        <label style="margin-top:0" for="sampai">Sampai tanggal</label>
        <input id="sampai" type="date" name="sampai" value="<?= e($f['sampai']) ?>">
      </div>

      <div>
        <label style="margin-top:0" for="tampilan">Format preview</label>
        <select id="tampilan" name="tampilan">
          <option value="ringkas" <?= $tampilan === 'ringkas' ? 'selected' : '' ?>>Tabel rekapitulasi</option>
          <option value="detail" <?= $tampilan === 'detail' ? 'selected' : '' ?>>Rincian lengkap per laporan</option>
        </select>
      </div>

      <div>
        <label for="urgensi">Tingkat urgensi</label>
        <select id="urgensi" name="urgensi">
          <option value="">Semua</option>
          <?php foreach (Laporan::URGENSI as $u): ?>
            <option value="<?= e($u) ?>" <?= $f['urgensi'] === $u ? 'selected' : '' ?>><?= e($u) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label for="q">Cari laporan</label>
        <input id="q" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Kode, lokasi, wilayah, kronologi">
      </div>

      <div style="display:flex;gap:8px;align-items:end;grid-column:span 2;flex-wrap:wrap">
        <button class="btn" type="submit">Tampilkan Preview</button>
        <a class="btn ghost" href="<?= e(url('admin/cetak.php')) ?>">Reset</a>
      </div>
    </div>
  </form>

  <article class="print-sheet">
    <header class="print-letterhead">
      <div>
        <div class="print-org">SAFE VOICE</div>
        <div class="print-org-sub">Sistem Informasi Pengaduan Kekerasan Dalam Rumah Tangga (KDRT)</div>
      </div>
      <div class="print-doc-meta">
        <div><strong>Tanggal Cetak:</strong> <?= e(tgl(date('Y-m-d H:i:s'), true)) ?></div>
        <div><strong>Dicetak Oleh:</strong> <?= e($admin['nama']) ?></div>
        <div><strong>Total Data:</strong> <?= count($rows) ?> penerusan</div>
      </div>
    </header>

    <h2 class="print-title">
      <?= $lembagaTerpilih
          ? 'LAPORAN PENERUSAN PENGADUAN KDRT — ' . e(strtoupper($lembagaTerpilih['nama_lembaga']))
          : 'REKAPITULASI LAPORAN PENGADUAN KDRT DITERUSKAN' ?>
    </h2>

    <section class="print-recipient">
      <div class="print-meta-grid">
        <div>
          <span class="muted small">Pihak Berwenang Tujuan:</span><br>
          <strong><?= e($lembagaTerpilih ? $lembagaTerpilih['nama_lembaga'] : 'Semua Pihak Berwenang') ?></strong>
          <?php if ($lembagaTerpilih): ?>
            <div class="small muted">Kontak: <?= e($lembagaTerpilih['kontak']) ?></div>
          <?php endif; ?>
        </div>
        <div>
          <span class="muted small">Periode Penerusan:</span><br>
          <strong>
            <?php if ($f['dari'] || $f['sampai']): ?>
              <?= e($f['dari'] ? tgl($f['dari']) : 'Awal') ?> s.d. <?= e($f['sampai'] ? tgl($f['sampai']) : 'Sekarang') ?>
            <?php else: ?>
              Semua Periode
            <?php endif; ?>
          </strong>
        </div>
        <div>
          <span class="muted small">Ringkasan Kasus:</span><br>
          <strong><?= count($rows) ?> laporan diteruskan</strong>
          <div class="small muted"><?= $totalDarurat ?> kasus darurat/bahaya &bull; <?= count($lembagaUnik) ?> lembaga</div>
        </div>
      </div>
    </section>

    <?php if (!$rows): ?>
      <div class="note">
        Belum ada laporan yang diteruskan sesuai filter pihak berwenang atau periode yang dipilih.
      </div>
    <?php elseif ($tampilan === 'ringkas'): ?>
      <div class="print-table-wrap">
        <table class="print-data-table print-rekap-table">
          <thead>
            <tr>
              <th class="col-no">No</th>
              <th class="col-kode">Kode Laporan</th>
              <?php if (!$lembagaTerpilih): ?>
                <th class="col-lembaga">Pihak Berwenang</th>
              <?php endif; ?>
              <th class="col-waktu">Waktu Diteruskan</th>
              <th class="col-lokasi">Jenis &amp; Lokasi</th>
              <th class="col-pihak">Korban / Pelaku</th>
              <th class="col-status">Urgensi &amp; Status</th>
              <th class="col-aksi no-print">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $i => $row): ?>
              <tr>
                <td class="col-no"><?= $i + 1 ?></td>
                <td class="col-kode">
                  <div class="cell-code"><?= e($row['kode_laporan']) ?></div>
                  <div class="cell-sub">Masuk: <?= e(tgl($row['created_at'])) ?></div>
                </td>
                <?php if (!$lembagaTerpilih): ?>
                  <td class="col-lembaga">
                    <div class="cell-title"><?= e($row['nama_lembaga']) ?></div>
                    <div class="cell-sub cell-wrap"><?= e($row['kontak_lembaga']) ?></div>
                  </td>
                <?php endif; ?>
                <td class="col-waktu">
                  <div class="cell-title"><?= e(tgl($row['waktu_diteruskan'], true)) ?></div>
                  <?php if (!empty($row['nama_admin'])): ?>
                    <div class="cell-sub">Oleh: <?= e($row['nama_admin']) ?></div>
                  <?php endif; ?>
                </td>
                <td class="col-lokasi">
                  <div class="cell-title"><?= e(ucfirst($row['jenis_kekerasan'])) ?></div>
                  <div class="cell-sub"><?= e($row['lokasi']) ?>, <?= e($row['wilayah']) ?></div>
                </td>
                <td class="col-pihak">
                  <div class="cell-kv">
                    <span class="cell-kv-label">Korban:</span>
                    <span><?= e($row['identitas_korban'] ?: '-') ?></span>
                  </div>
                  <div class="cell-kv">
                    <span class="cell-kv-label">Pelaku:</span>
                    <span><?= e($row['identitas_pelaku'] ?: '-') ?></span>
                  </div>
                </td>
                <td class="col-status">
                  <div class="cell-badges">
                    <?= badge($row['tingkat_urgensi']) ?>
                    <?= badge($row['status']) ?>
                  </div>
                </td>
                <td class="col-aksi no-print">
                  <a class="print-row-btn" href="<?= e(url('admin/cetak.php?id_penerusan=' . (int) $row['id_penerusan'])) ?>">
                    Preview Surat
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="print-detail-list">
        <?php foreach ($rows as $i => $row): ?>
          <?php $buktiItem = $buktiByLaporan[(int) $row['id_laporan']] ?? []; ?>
          <section class="print-case-block">
            <div class="print-case-head">
              <div>
                <strong><?= $i + 1 ?>. <?= e($row['kode_laporan']) ?></strong>
                &mdash; <?= e(ucfirst($row['jenis_kekerasan'])) ?> (<?= e($row['wilayah']) ?>)
              </div>
              <div class="print-case-badges">
                <?= badge($row['tingkat_urgensi']) ?>
                <?= badge($row['status']) ?>
              </div>
            </div>

            <table class="print-kv-table">
              <tbody>
                <tr>
                  <th>Pihak Berwenang Tujuan</th>
                  <td><strong><?= e($row['nama_lembaga']) ?></strong> (<?= e($row['kontak_lembaga']) ?>)</td>
                  <th>Waktu Diteruskan</th>
                  <td><?= e(tgl($row['waktu_diteruskan'], true)) ?><?= !empty($row['nama_admin']) ? ' oleh ' . e($row['nama_admin']) : '' ?></td>
                </tr>
                <tr>
                  <th>Waktu Kejadian</th>
                  <td><?= e(tgl($row['waktu_kejadian'], true)) ?></td>
                  <th>Lokasi</th>
                  <td><?= e($row['lokasi']) ?>, <?= e($row['wilayah']) ?></td>
                </tr>
                <tr>
                  <th>Identitas Korban</th>
                  <td><?= e($row['identitas_korban'] ?: '-') ?></td>
                  <th>Identitas Pelaku</th>
                  <td><?= e($row['identitas_pelaku'] ?: '-') ?></td>
                </tr>
                <tr>
                  <th>Hubungan</th>
                  <td><?= e($row['hubungan_korban_pelaku'] ?: '-') ?></td>
                  <th>Pelapor</th>
                  <td><?= e($formatPelapor($row)) ?></td>
                </tr>
              </tbody>
            </table>

            <div class="print-chronology-inline">
              <strong>Kronologi:</strong> <?= nl2br(e($row['kronologi'])) ?>
            </div>

            <div class="small muted" style="margin-top:6px">
              <strong>Bukti Pendukung:</strong>
              <?php if ($buktiItem): ?>
                <?= e(implode(', ', array_map(static fn($b) => $b['nama_file'] . ' (' . strtoupper($b['tipe_file']) . ', ' . (int) $b['ukuran_file'] . ' KB)', $buktiItem))) ?>
              <?php else: ?>
                Tidak ada berkas dilampirkan.
              <?php endif; ?>
            </div>
          </section>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <footer class="print-signatures">
      <div class="print-sign-box print-sign-left">
        <div class="small muted"><?= $lembagaTerpilih ? 'Pihak Berwenang Tujuan,' : 'Mengetahui,' ?></div>
        <div class="small"><strong><?= e($lembagaTerpilih ? $lembagaTerpilih['nama_lembaga'] : 'Pihak Berwenang Terkait') ?></strong></div>
        <div class="print-sign-space"></div>
        <div class="print-sign-line">( ........................................ )</div>
      </div>
      <div class="print-sign-box print-sign-right">
        <div class="small muted">Dicetak pada <?= e(tgl(date('Y-m-d'))) ?></div>
        <div class="small"><strong>Admin Pengelola SAFE VOICE</strong></div>
        <div class="print-sign-space"></div>
        <div class="print-sign-line"><strong><?= e($admin['nama']) ?></strong></div>
      </div>
    </footer>
  </article>
</div>
<?php layout_end(); ?>
