<?php
require __DIR__ . '/includes/bootstrap.php';
if (($u = current_user()) && $u['role'] === 'admin') redirect('admin/dashboard.php');
layout_start('Kontak darurat', '1080px'); ?>
<div class="pagehead">
    <div>
    <h1>Kontak darurat</h1>
    <strong>Kontak Bantuan. 
        Temukan informasi kontak layanan bantuan.
        Hubungi layanan ini bila terjadi bahaya langsung.
    </strong>
    </div>
</div>
<?php render_kontak(KontakDarurat::tampilkan()); layout_end('1080px');
