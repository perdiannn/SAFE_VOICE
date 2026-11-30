<?php
// CLASS DIAGRAM
class User
{
    public static function register(string $nama, string $email, string $password): int
    {
        $st = db()->prepare('INSERT INTO users (nama,email,password,role) VALUES (?,?,?,"pelapor")');
        $st->execute([$nama, $email, password_hash($password, PASSWORD_DEFAULT)]);
        return (int) db()->lastInsertId();
    }
    public static function emailAda(string $email): bool
    {
        $st = db()->prepare('SELECT 1 FROM users WHERE email=?');
        $st->execute([$email]);
        return (bool) $st->fetchColumn();
    }
    public static function login(string $email, string $password): ?array
    {
        $st = db()->prepare('SELECT * FROM users WHERE email=?');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u || !password_verify($password, $u['password'])) return null;
        return ['id_user' => (int) $u['id_user'], 'nama' => $u['nama'], 'email' => $u['email'], 'role' => $u['role']];
    }
}

class Laporan
{
    const JENIS = ['fisik', 'psikis', 'seksual', 'ekonomi/penelantaran', 'lainnya'];
    const URGENSI = ['Darurat', 'Tinggi', 'Sedang', 'Rendah'];
    const STATUS = ['Dikirim', 'Diterima', 'Diverifikasi', 'Diproses', 'Ditindaklanjuti', 'Selesai', 'Ditolak'];

    public static function generateKode(): string
    {
        $st = db()->prepare('SELECT 1 FROM laporan WHERE kode_laporan=?');
        do {
            $kode = 'SV-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
            $st->execute([$kode]);
        } while ($st->fetchColumn());
        return $kode;
    }

    public static function buatLaporan(array $d, ?int $idUser, array $files): string
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $bahaya = !empty($d['kondisi_bahaya']) ? 1 : 0;
            $kode = self::generateKode();
            $pdo->prepare('INSERT INTO laporan (id_user,kode_laporan,nama_pelapor,kontak_pelapor,jenis_kekerasan,kronologi,waktu_kejadian,lokasi,wilayah,identitas_korban,identitas_pelaku,hubungan_korban_pelaku,tingkat_urgensi,kondisi_bahaya,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,"Dikirim")')
                ->execute([
                    $idUser,
                    $kode,
                    enc($d['nama_pelapor'] ?? null),
                    enc($d['kontak_pelapor'] ?? null),
                    $d['jenis_kekerasan'],
                    $d['kronologi'],
                    $d['waktu_kejadian'],
                    $d['lokasi'],
                    $d['wilayah'],
                    enc($d['identitas_korban'] ?? null),
                    enc($d['identitas_pelaku'] ?? null),
                    ($d['hubungan_korban_pelaku'] ?? '') ?: null,
                    $bahaya ? 'Darurat' : 'Sedang',
                    $bahaya
                ]);
            $id = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO riwayat_status (id_laporan,id_user,status,keterangan) VALUES (?,?,"Dikirim","Laporan berhasil dikirim.")')->execute([$id, $idUser]);
            foreach ($files as $f) BuktiPendukung::unggah($id, $f);
            $pdo->commit();
            return $kode;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function find(int $id): ?array
    {
        $st = db()->prepare('SELECT l.*, u.nama AS nama_akun, u.email AS email_akun FROM laporan l LEFT JOIN users u ON u.id_user=l.id_user WHERE l.id_laporan=?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ? self::dekripsi($r) : null;
    }
    public static function findByKode(string $kode): ?array
    {
        $st = db()->prepare('SELECT id_laporan,kode_laporan,status,created_at FROM laporan WHERE kode_laporan=?');
        $st->execute([$kode]);
        return $st->fetch() ?: null;
    }
    private static function dekripsi(array $r): array
    {
        foreach (['nama_pelapor', 'kontak_pelapor', 'identitas_korban', 'identitas_pelaku'] as $k) $r[$k] = dec($r[$k]);
        return $r;
    }
    public static function dekripsiBaris(array $r): array
    {
        return self::dekripsi($r);
    }
    public static function riwayat(int $id): array
    {
        $st = db()->prepare('SELECT r.*, u.nama AS nama_user FROM riwayat_status r LEFT JOIN users u ON u.id_user=r.id_user WHERE r.id_laporan=? ORDER BY r.created_at, r.id_riwayat_status');
        $st->execute([$id]);
        return $st->fetchAll();
    }

    /** verifikasi()/perbaruiStatus(): ubah status + urgensi + catat riwayat + notifikasi */
    public static function perbaruiStatus(int $id, string $status, ?string $ket, int $idAdmin, ?string $urgensi = null): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($urgensi) $pdo->prepare('UPDATE laporan SET status=?, tingkat_urgensi=? WHERE id_laporan=?')->execute([$status, $urgensi, $id]);
            else $pdo->prepare('UPDATE laporan SET status=? WHERE id_laporan=?')->execute([$status, $id]);
            $pdo->prepare('INSERT INTO riwayat_status (id_laporan,id_user,status,keterangan) VALUES (?,?,?,?)')->execute([$id, $idAdmin, $status, $ket ?: null]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        self::notifikasi($id, $status, $ket);
    }

    /** Notifikasi: dicatat ke storage/notifikasi.log (ganti dengan mail()/SMTP bila server siap) */
    private static function notifikasi(int $id, string $status, ?string $ket): void
    {
        $st = db()->prepare('SELECT l.kode_laporan,u.email FROM laporan l JOIN users u ON u.id_user=l.id_user WHERE l.id_laporan=?');
        $st->execute([$id]);
        if ($r = $st->fetch()) {
            @file_put_contents(__DIR__ . '/../storage/notifikasi.log', date('c') . " | {$r['email']} | {$r['kode_laporan']} -> $status" . ($ket ? " | $ket" : '') . "\n", FILE_APPEND);
        }
    }

    /** cariDanFilter() */
    public static function cariDanFilter(array $f, int $page = 1, int $per = 15, ?int $idUser = null): array
    {
        $w = [];
        $p = [];
        if ($idUser !== null) {
            $w[] = 'l.id_user=?';
            $p[] = $idUser;
        }
        if (!empty($f['q'])) {
            $w[] = '(l.kode_laporan LIKE ? OR l.lokasi LIKE ? OR l.wilayah LIKE ? OR l.kronologi LIKE ?)';
            $q = '%' . $f['q'] . '%';
            array_push($p, $q, $q, $q, $q);
        }
        foreach (['status' => 'l.status', 'jenis' => 'l.jenis_kekerasan', 'urgensi' => 'l.tingkat_urgensi'] as $k => $col)
            if (!empty($f[$k])) {
                $w[] = "$col=?";
                $p[] = $f[$k];
            }
        if (!empty($f['wilayah'])) {
            $w[] = 'l.wilayah LIKE ?';
            $p[] = '%' . $f['wilayah'] . '%';
        }
        if (!empty($f['dari'])) {
            $w[] = 'DATE(l.created_at)>=?';
            $p[] = $f['dari'];
        }
        if (!empty($f['sampai'])) {
            $w[] = 'DATE(l.created_at)<=?';
            $p[] = $f['sampai'];
        }
        $where = $w ? 'WHERE ' . implode(' AND ', $w) : '';

        $c = db()->prepare("SELECT COUNT(*) FROM laporan l $where");
        $c->execute($p);
        $total = (int) $c->fetchColumn();
        $page = max(1, $page);
        $off = ($page - 1) * $per;
        $st = db()->prepare("SELECT l.* FROM laporan l $where ORDER BY CASE l.tingkat_urgensi WHEN 'Darurat' THEN 1 WHEN 'Tinggi' THEN 2 WHEN 'Sedang' THEN 3 ELSE 4 END, l.created_at DESC LIMIT " . (int) $per . ' OFFSET ' . (int) $off);
        $st->execute($p);
        return ['rows' => $st->fetchAll(), 'total' => $total];
    }

    public static function statistik(?string $dari, ?string $sampai): array
    {
        $w = [];
        $p = [];
        if ($dari) {
            $w[] = 'DATE(created_at)>=?';
            $p[] = $dari;
        }
        if ($sampai) {
            $w[] = 'DATE(created_at)<=?';
            $p[] = $sampai;
        }
        $where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
        $grp = function (string $col) use ($where, $p) {
            $st = db()->prepare("SELECT $col k, COUNT(*) n FROM laporan $where GROUP BY $col ORDER BY n DESC");
            $st->execute($p);
            return array_column($st->fetchAll(), 'n', 'k');
        };
        $perStatus = $grp('status');
        $bln = db()->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m') k, COUNT(*) n FROM laporan $where GROUP BY k ORDER BY k");
        $bln->execute($p);
        $perBulan = array_slice(array_column($bln->fetchAll(), 'n', 'k'), -12, null, true);
        $dar = db()->query("SELECT * FROM laporan WHERE (tingkat_urgensi='Darurat' OR kondisi_bahaya=1) AND status NOT IN ('Selesai','Ditolak') ORDER BY created_at DESC LIMIT 6")->fetchAll();
        return [
            'total' => array_sum($perStatus),
            'baru' => $perStatus['Dikirim'] ?? 0,
            'selesai' => $perStatus['Selesai'] ?? 0,
            'diproses' => ($perStatus['Diverifikasi'] ?? 0) + ($perStatus['Diproses'] ?? 0) + ($perStatus['Ditindaklanjuti'] ?? 0),
            'perJenis' => $grp('jenis_kekerasan'),
            'perUrgensi' => $grp('tingkat_urgensi'),
            'perStatus' => $perStatus,
            'perWilayah' => array_slice($grp('wilayah'), 0, 8, true),
            'perBulan' => $perBulan,
            'darurat' => $dar,
        ];
    }
}

class BuktiPendukung
{
    const TIPE = ['jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'pdf' => ['application/pdf']];

    /** Normalisasi $_FILES['bukti'] -> daftar berkas yang benar-benar diunggah */
    public static function daftarDariRequest(string $key = 'bukti'): array
    {
        $out = [];
        if (empty($_FILES[$key]['name'])) return $out;
        foreach ((array) $_FILES[$key]['name'] as $i => $name) {
            if ($_FILES[$key]['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            $out[] = ['name' => $name, 'tmp_name' => $_FILES[$key]['tmp_name'][$i], 'size' => $_FILES[$key]['size'][$i], 'error' => $_FILES[$key]['error'][$i]];
        }
        return $out;
    }
    /** Validasi; kembalikan pesan error atau null */
    public static function validasi(array $files): ?string
    {
        if (count($files) > MAX_FILES) return 'Maksimal ' . MAX_FILES . ' berkas bukti.';
        $fi = new finfo(FILEINFO_MIME_TYPE);
        foreach ($files as $f) {
            if ($f['error'] !== UPLOAD_ERR_OK) return 'Berkas "' . $f['name'] . '" gagal diunggah.';
            if ($f['size'] > MAX_FILE_BYTES) return 'Berkas "' . $f['name'] . '" melebihi 5 MB.';
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!isset(self::TIPE[$ext]) || !in_array($fi->file($f['tmp_name']), self::TIPE[$ext], true))
                return 'Berkas "' . $f['name'] . '" harus berformat JPG, JPEG, PNG, atau PDF yang valid.';
        }
        return null;
    }
    /** unggah(): simpan ke storage/bukti (di luar akses web langsung) */
    public static function unggah(int $idLaporan, array $f): void
    {
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $dir = __DIR__ . '/../storage/bukti/' . $idLaporan;
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $nama = bin2hex(random_bytes(12)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], "$dir/$nama")) throw new RuntimeException('Gagal menyimpan berkas.');
        db()->prepare('INSERT INTO bukti_pendukung (id_laporan,nama_file,path_file,tipe_file,ukuran_file) VALUES (?,?,?,?,?)')
            ->execute([$idLaporan, basename($f['name']), "$idLaporan/$nama", $ext, (int) ceil($f['size'] / 1024)]);
    }
    public static function byLaporan(int $id): array
    {
        $st = db()->prepare('SELECT * FROM bukti_pendukung WHERE id_laporan=?');
        $st->execute([$id]);
        return $st->fetchAll();
    }
    public static function byLaporanIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) return [];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $st = db()->prepare("SELECT * FROM bukti_pendukung WHERE id_laporan IN ($placeholders) ORDER BY id_bukti");
        $st->execute($ids);
        $grouped = [];
        foreach ($st->fetchAll() as $row) {
            $grouped[(int) $row['id_laporan']][] = $row;
        }
        return $grouped;
    }
}

class PihakBerwenang
{
    public static function semua(): array
    {
        return db()->query('SELECT * FROM pihak_berwenang ORDER BY nama_lembaga')->fetchAll();
    }
    public static function find(int $id): ?array
    {
        $st = db()->prepare('SELECT * FROM pihak_berwenang WHERE id_lembaga=?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }
    public static function semuaDenganJumlah(): array
    {
        return db()->query('SELECT b.id_lembaga, b.nama_lembaga, b.kontak, COUNT(p.id_penerusan) AS jumlah_diteruskan FROM pihak_berwenang b LEFT JOIN penerusan_laporan p ON p.id_lembaga=b.id_lembaga GROUP BY b.id_lembaga, b.nama_lembaga, b.kontak ORDER BY b.nama_lembaga')->fetchAll();
    }
}

class PenerusanLaporan
{
    public static function byLaporan(int $id): array
    {
        $st = db()->prepare('SELECT p.*, b.nama_lembaga, b.kontak, u.nama AS nama_admin FROM penerusan_laporan p JOIN pihak_berwenang b ON b.id_lembaga=p.id_lembaga LEFT JOIN users u ON u.id_user=p.id_user WHERE p.id_laporan=? ORDER BY p.waktu_diteruskan');
        $st->execute([$id]);
        return $st->fetchAll();
    }
    public static function find(int $idPenerusan): ?array
    {
        $st = db()->prepare('SELECT p.*, b.nama_lembaga, b.kontak, u.nama AS nama_admin FROM penerusan_laporan p JOIN pihak_berwenang b ON b.id_lembaga=p.id_lembaga LEFT JOIN users u ON u.id_user=p.id_user WHERE p.id_penerusan=?');
        $st->execute([$idPenerusan]);
        return $st->fetch() ?: null;
    }
    public static function findByLaporanDanLembaga(int $idLaporan, int $idLembaga): ?array
    {
        $st = db()->prepare('SELECT p.*, b.nama_lembaga, b.kontak, u.nama AS nama_admin FROM penerusan_laporan p JOIN pihak_berwenang b ON b.id_lembaga=p.id_lembaga LEFT JOIN users u ON u.id_user=p.id_user WHERE p.id_laporan=? AND p.id_lembaga=? ORDER BY p.waktu_diteruskan DESC LIMIT 1');
        $st->execute([$idLaporan, $idLembaga]);
        return $st->fetch() ?: null;
    }
    /** daftarUntukCetak(): ambil daftar laporan yang sudah diteruskan beserta detailnya */
    public static function daftarUntukCetak(array $f = []): array
    {
        $w = [];
        $p = [];
        if (!empty($f['id_lembaga'])) {
            $w[] = 'p.id_lembaga=?';
            $p[] = (int) $f['id_lembaga'];
        }
        if (!empty($f['id_laporan'])) {
            $w[] = 'p.id_laporan=?';
            $p[] = (int) $f['id_laporan'];
        }
        if (!empty($f['dari'])) {
            $w[] = 'DATE(p.waktu_diteruskan)>=?';
            $p[] = $f['dari'];
        }
        if (!empty($f['sampai'])) {
            $w[] = 'DATE(p.waktu_diteruskan)<=?';
            $p[] = $f['sampai'];
        }
        if (!empty($f['urgensi'])) {
            $w[] = 'l.tingkat_urgensi=?';
            $p[] = $f['urgensi'];
        }
        if (!empty($f['q'])) {
            $w[] = '(l.kode_laporan LIKE ? OR l.lokasi LIKE ? OR l.wilayah LIKE ? OR l.kronologi LIKE ?)';
            $q = '%' . $f['q'] . '%';
            array_push($p, $q, $q, $q, $q);
        }
        $where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
        $sql = "SELECT p.id_penerusan, p.id_laporan, p.id_lembaga, p.waktu_diteruskan,
                       b.nama_lembaga, b.kontak AS kontak_lembaga,
                       ua.nama AS nama_admin,
                       up.nama AS nama_akun, up.email AS email_akun,
                       l.*
                FROM penerusan_laporan p
                JOIN laporan l ON l.id_laporan=p.id_laporan
                JOIN pihak_berwenang b ON b.id_lembaga=p.id_lembaga
                LEFT JOIN users ua ON ua.id_user=p.id_user
                LEFT JOIN users up ON up.id_user=l.id_user
                $where
                ORDER BY p.waktu_diteruskan DESC, p.id_penerusan DESC";
        $st = db()->prepare($sql);
        $st->execute($p);
        $rows = $st->fetchAll();
        foreach ($rows as &$row) {
            $row = Laporan::dekripsiBaris($row);
        }
        return $rows;
    }
    /** teruskan(): hanya laporan yang sudah diverifikasi admin */
    public static function teruskan(array $laporan, int $idLembaga, int $idAdmin): ?string
    {
        if (!in_array($laporan['status'], ['Diverifikasi', 'Diproses', 'Ditindaklanjuti'], true))
            return 'Laporan harus berstatus Diverifikasi/Diproses sebelum diteruskan.';
        $st = db()->prepare('SELECT nama_lembaga FROM pihak_berwenang WHERE id_lembaga=?');
        $st->execute([$idLembaga]);
        $nama = $st->fetchColumn();
        if (!$nama) return 'Lembaga tujuan tidak valid.';
        db()->prepare('INSERT INTO penerusan_laporan (id_laporan,id_lembaga,id_user,waktu_diteruskan) VALUES (?,?,?,NOW())')
            ->execute([$laporan['id_laporan'], $idLembaga, $idAdmin]);
        Laporan::perbaruiStatus((int) $laporan['id_laporan'], 'Ditindaklanjuti', "Laporan diteruskan ke $nama.", $idAdmin);
        return null;
    }
}

class KontakDarurat
{
    public static function tampilkan(): array
    {
        return db()->query('SELECT * FROM kontak_darurat ORDER BY id_kontak')->fetchAll();
    }
}
