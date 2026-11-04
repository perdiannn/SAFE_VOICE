<?php
const DB_HOST = 'localhost';
const DB_NAME = 'sistem_pengaduan_kdrt';
const DB_USER = 'root';
const DB_PASS = '';
const BASE_URL = '/sistem_pengaduan_kdrt';          // nama folder proyek di htdocs (tanpa slash akhir)
const APP_KEY  = 'GANTI-DENGAN-KUNCI-ACAK-MINIMAL-32-KARAKTER!!'; // kunci enkripsi data sensitif. JANGAN HILANG.
const MAX_FILE_BYTES = 5 * 1024 * 1024;  // 5 MB per berkas
const MAX_FILES = 5;
const DEBUG = false;

date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', DEBUG ? '1' : '0');
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
