<?php
require __DIR__ . '/includes/bootstrap.php';

$u = current_user();

if ($u && $u['role'] === 'admin') {
    redirect('admin/dashboard.php');
}

layout_start('Beranda');
?>

<!-- HERO: pengenalan SAFE VOICE -->
<section class="home-hero">
    <div class="wrap home-hero-grid">
        <div class="home-hero-copy">
            <h1>Suaramu Berarti.<br>Kamu Tidak Sendirian.</h1>
            <p>
                SAFE VOICE membantu masyarakat menyampaikan pengaduan
                kekerasan dalam rumah tangga dan memperoleh informasi
                mengenai proses penanganannya. Ruang aman untuk mencari bantuan
            </p>

            <div class="home-hero-actions">
                <a class="btn" href="<?= e(url('lapor.php')) ?>">
                    <span aria-hidden="true">✎</span> Buat Laporan
                </a>
                <a class="btn ghost" href="#proses">Pelajari Alur</a>
            </div>

            <div class="home-hero-note">
                <span class="home-note-icon" aria-hidden="true">♡</span>
                <span>Anda dapat mengirim laporan dengan akun atau secara anonim.</span>
            </div>
        </div>

        <div class="home-hero-art">
            <img
                src="<?= e(url('assets/img/folder.png')) ?>"
                alt="Ilustrasi seseorang memberikan dukungan kepada orang yang sedang mengalami kesulitan"
                fetchpriority="high">
        </div>
    </div>
</section>

<!-- ALUR PENGADUAN -->
<section class="home-section home-process" id="proses" aria-labelledby="process-title">
    <div class="wrap">
        <div class="home-section-heading">
            <span class="home-eyebrow">Alur penanganan</span>
            <h2 id="process-title">Bagaimana Laporan Diproses?</h2>
            <p>Berikut gambaran tahapan laporan di dalam sistem.</p>
        </div>

        <div class="home-process-grid">
            <article class="home-process-step">
                <span class="home-process-icon" aria-hidden="true">✎</span>
                <h3>Kirim Laporan</h3>
                <p>Isi formulir pengaduan dan simpan kode laporan yang diberikan.</p>
            </article>

            <article class="home-process-step">
                <span class="home-process-icon" aria-hidden="true">✓</span>
                <h3>Verifikasi</h3>
                <p>Petugas memeriksa informasi dan kelengkapan laporan.</p>
            </article>

            <article class="home-process-step">
                <span class="home-process-icon" aria-hidden="true">♡</span>
                <h3>Tindak Lanjut</h3>
                <p>Laporan yang telah diverifikasi dapat ditindaklanjuti sesuai kewenangan.</p>
            </article>

            <article class="home-process-step">
                <span class="home-process-icon" aria-hidden="true">▣</span>
                <h3>Pantau Status</h3>
                <p>Gunakan kode laporan untuk melihat perkembangan yang tersedia.</p>
            </article>
        </div>
    </div>
</section>

<!-- KONTAK DARURAT: fungsi PHP yang sudah ada tetap digunakan -->
<section class="home-section home-emergency" aria-labelledby="emergency-title">
    <div class="wrap">
        <div class="home-emergency-heading">
            <div>
                <span class="home-eyebrow">Dukungan dan pertolongan</span>
                <h2 id="emergency-title">Butuh Bantuan Segera?</h2>
                <p>
                    Jika Anda atau seseorang sedang berada dalam bahaya,
                    utamakan keselamatan dan hubungi layanan bantuan yang sesuai.
                </p>
            </div>
        </div>

        <?php render_kontak(KontakDarurat::tampilkan()); ?>
    </div>
</section>

<!-- EDUKASI RINGKAS -->
<section class="home-section home-education" aria-labelledby="education-title">
    <div class="wrap">
        <div class="home-section-heading">
            <span class="home-eyebrow">Informasi dan edukasi</span>
            <h2 id="education-title">Kenali, Pahami, Cari Dukungan</h2>
            <p>Informasi singkat untuk membantu memahami layanan dan mencari bantuan.</p>
        </div>

        <div class="home-education-grid">
            <details class="home-education-card">
                <summary>
                    <span class="home-education-icon" aria-hidden="true">♡</span>
                    <span>
                        <strong>Mengenali Kekerasan dalam Rumah Tangga</strong>
                        <small>Kenali bahwa kekerasan tidak selalu berbentuk fisik.</small>
                    </span>
                    <span class="home-details-plus" aria-hidden="true">+</span>
                </summary>
                <p>
                    Kekerasan dapat berupa tindakan fisik, tekanan atau penghinaan
                    psikologis, kekerasan seksual, maupun penelantaran. Situasi setiap
                    orang berbeda. Jika Anda merasa tidak aman, pertimbangkan mencari
                    bantuan dari pihak tepercaya atau layanan profesional.
                </p>
            </details>

            <details class="home-education-card">
                <summary>
                    <span class="home-education-icon" aria-hidden="true">☏</span>
                    <span>
                        <strong>Pentingnya Mencari Bantuan</strong>
                        <small>Anda tidak harus menghadapi situasi sulit sendirian.</small>
                    </span>
                    <span class="home-details-plus" aria-hidden="true">+</span>
                </summary>
                <p>
                    Bicarakan kebutuhan Anda dengan orang atau lembaga yang dapat
                    dipercaya apabila kondisi memungkinkan. Jika perangkat atau
                    komunikasi Anda dipantau, pertimbangkan keamanan sebelum mencari
                    bantuan melalui perangkat tersebut.
                </p>
            </details>

            <details class="home-education-card">
                <summary>
                    <span class="home-education-icon" aria-hidden="true">▤</span>
                    <span>
                        <strong>Menggunakan Sistem Pengaduan</strong>
                        <small>Ketahui hal penting sebelum mengirim laporan.</small>
                    </span>
                    <span class="home-details-plus" aria-hidden="true">+</span>
                </summary>
                <p>
                    Isi informasi yang Anda rasa aman untuk dibagikan. Simpan kode
                    laporan setelah pengiriman agar Anda dapat memeriksa statusnya.
                    Jangan membagikan kode atau bukti laporan kepada pihak yang tidak
                    berkepentingan.
                </p>
            </details>
        </div>
    </div>
</section>

<!-- PELACAKAN LAPORAN: form GET yang sudah ada tetap dipertahankan -->
<section class="home-section home-tracking" aria-labelledby="tracking-title">
    <div class="wrap home-tracking-grid">
        <div class="home-tracking-copy">
            <span class="home-eyebrow">Pantau perkembangan</span>
            <h2 id="tracking-title">Sudah Memiliki Kode Laporan?</h2>
            <p>
                Masukkan kode yang diterima setelah laporan dikirim untuk melihat
                informasi status yang tersedia.
            </p>
        </div>

        <form method="GET" action="<?= e(url('lacak.php')) ?>" class="home-tracking-form">
            <label for="kode">Kode laporan</label>
            <input
                id="kode"
                type="text"
                name="kode"
                placeholder="Contoh: SV-20261031-ABC123"
                required>
            <button class="btn" type="submit">Cek Status Laporan</button>
        </form>
    </div>
</section>

<?php layout_end(); ?>