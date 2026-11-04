<?php
function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect(string $p) { header('Location: ' . url($p)); exit; }

function flash(string $k, ?string $v = null)
{
    if ($v !== null) { $_SESSION['flash'][$k] = $v; return null; }
    $x = $_SESSION['flash'][$k] ?? null; unset($_SESSION['flash'][$k]); return $x;
}

/* ---- Autentikasi & otorisasi (RBAC) ---- */
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_role(?string $role = null): array
{
    $u = current_user();
    if (!$u) { flash('err', 'Silakan masuk terlebih dahulu.'); redirect('login.php'); }
    if ($role && $u['role'] !== $role) { http_response_code(403); exit('Anda tidak memiliki akses ke halaman ini.'); }
    return $u;
}
function home_for(array $u): string { return $u['role'] === 'admin' ? 'admin/dashboard.php' : 'pelapor/riwayat.php'; }

/* ---- CSRF ---- */
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['_csrf'] ?? '')) { http_response_code(419); exit('Sesi tidak valid. Muat ulang halaman.'); }
}

/* ---- CAPTCHA hitung (tanpa layanan eksternal) ---- */
function captcha_generate(): string
{
    $a = random_int(3, 12); $b = random_int(2, 9);
    if (random_int(0, 1)) { $_SESSION['captcha'] = $a + $b; return "$a + $b"; }
    $_SESSION['captcha'] = $a - $b; return "$a - $b";
}
function captcha_check($input): bool
{
    $ans = $_SESSION['captcha'] ?? null; unset($_SESSION['captcha']);
    return $ans !== null && is_numeric($input) && (int) $input === (int) $ans;
}

/* ---- Enkripsi data sensitif AES-256-GCM ---- */
function enc(?string $plain): ?string
{
    if ($plain === null || $plain === '') return null;
    $key = hash('sha256', APP_KEY, true); $iv = random_bytes(12);
    $c = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $c);
}
function dec(?string $blob): ?string
{
    if (!$blob) return null;
    $raw = base64_decode($blob, true);
    if ($raw === false || strlen($raw) < 29) return null;
    $key = hash('sha256', APP_KEY, true);
    $r = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $r === false ? null : $r;
}

/* ---- Tampilan ---- */
function tgl(?string $dt, bool $jam = false): string
{
    if (!$dt) return '-';
    $b = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($dt);
    return date('d', $t) . ' ' . $b[(int) date('n', $t)] . ' ' . date('Y', $t) . ($jam ? ', ' . date('H:i', $t) : '');
}
function badge(string $s): string
{
    $slug = strtolower(preg_replace('/[^a-z]/i', '', $s));
    return '<span class="badge badge-' . e($slug) . '">' . e($s) . '</span>';
}
function render_timeline(array $riwayat, bool $admin = false): void
{
    echo '<ul class="tl">';
    foreach ($riwayat as $r) {
        echo '<li>' . badge($r['status']) . ' <span class="muted small">' . e(tgl($r['created_at'], true));
        if ($admin && !empty($r['nama_user'])) echo ' oleh ' . e($r['nama_user']);
        echo '</span>';
        if (!empty($r['keterangan'])) echo '<div>' . e($r['keterangan']) . '</div>';
        echo '</li>';
    }
    echo '</ul>';
}
function render_bars(string $title, array $data, bool $danger = false): void
{
    $max = max(1, $data ? max($data) : 1);
    echo '<div class="card"><h3>' . e($title) . '</h3>';
    if (!$data) echo '<p class="muted">Belum ada data.</p>';
    foreach ($data as $label => $n) {
        echo '<div class="bars"><div class="bar' . ($danger && $label === 'Darurat' ? ' danger' : '') . '"><span>' . e($label) . '</span><div class="track"><i style="width:' . round($n / $max * 100) . '%"></i></div><b>' . (int) $n . '</b></div></div>';
    }
    echo '</div>';
}
function render_kontak(array $kontak): void
{
    echo '<div class="hotline">';
    foreach ($kontak as $k) echo '<div class="card"><b>' . e($k['nomor']) . '</b><strong>' . e($k['nama_layanan']) . '</strong><div class="muted small">' . e($k['keterangan']) . '</div></div>';
    echo '</div>';
}
function render_pagination(int $total, int $page, int $per): void
{
    $pages = (int) ceil($total / $per); if ($pages <= 1) return;
    echo '<div class="mt">';
    for ($i = 1; $i <= $pages; $i++) {
        $q = $_GET; $q['page'] = $i;
        echo $i === $page ? "<strong> $i </strong>" : '<a href="?' . e(http_build_query($q)) . "\"> $i </a>";
    }
    echo '</div>';
}
