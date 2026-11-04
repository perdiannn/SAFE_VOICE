<?php
// Jalankan SEKALI untuk membuat akun awal, lalu HAPUS file ini.
require __DIR__ . '/includes/bootstrap.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
  http_response_code(403);
  exit('Hanya dari localhost.');
}
$akun = [
  ['Admin SAFE VOICE', 'admin@safevoice.com', 'Admin#12345', 'admin'],
  ['Pelapor', 'pelapor@safevoice.com', 'Pelapor#12345', 'pelapor'],
];
$st = db()->prepare('INSERT IGNORE INTO users (nama,email,password,role) VALUES (?,?,?,?)');
foreach ($akun as [$n, $e, $p, $r]) $st->execute([$n, $e, password_hash($p, PASSWORD_DEFAULT), $r]);
echo '<p>Akun awal dibuat (atau sudah ada).</p><ul><li>admin@safevoice.com / Admin#12345</li><li>pelapor@safevoice.com  / Pelapor#12345</li></ul><p><b>Sekarang hapus install.php</b> dan ganti password admin.</p><a href="' . e(url('login.php')) . '">Ke halaman login</a>';
