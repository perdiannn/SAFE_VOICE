<?php
// Penyaji bukti: hanya admin atau pemilik laporan
require __DIR__ . '/includes/bootstrap.php';
$u = require_role();
$st = db()->prepare('SELECT b.*, l.id_user FROM bukti_pendukung b JOIN laporan l ON l.id_laporan=b.id_laporan WHERE b.id_bukti=?');
$st->execute([(int) ($_GET['id'] ?? 0)]);
$b = $st->fetch();
if (!$b || ($u['role'] !== 'admin' && (int) $b['id_user'] !== $u['id_user'])) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}
$path = realpath(__DIR__ . '/storage/bukti/' . $b['path_file']);
$root = realpath(__DIR__ . '/storage/bukti');
if (!$path || strpos($path, $root) !== 0 || !is_file($path)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}
header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($path));
header('Content-Disposition: inline; filename="' . rawurlencode($b['nama_file']) . '"');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($path));
readfile($path);
