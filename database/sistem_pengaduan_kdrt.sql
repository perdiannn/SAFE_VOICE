CREATE DATABASE IF NOT EXISTS sistem_pengaduan_kdrt CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistem_pengaduan_kdrt;

CREATE TABLE users (
  id_user INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('pelapor','admin') NOT NULL DEFAULT 'pelapor',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pihak_berwenang (
  id_lembaga INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_lembaga VARCHAR(150) NOT NULL,
  kontak VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE laporan (
  id_laporan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_user INT UNSIGNED NULL,
  kode_laporan VARCHAR(30) NOT NULL UNIQUE,
  nama_pelapor TEXT NULL,
  kontak_pelapor TEXT NULL,
  jenis_kekerasan ENUM('fisik','psikis','seksual','ekonomi/penelantaran','lainnya') NOT NULL,
  kronologi TEXT NOT NULL,
  waktu_kejadian DATETIME NOT NULL,
  lokasi VARCHAR(255) NOT NULL,
  wilayah VARCHAR(100) NOT NULL,
  identitas_korban TEXT NULL,
  identitas_pelaku TEXT NULL,
  hubungan_korban_pelaku VARCHAR(100) NULL,
  tingkat_urgensi ENUM('Darurat','Tinggi','Sedang','Rendah') NOT NULL DEFAULT 'Sedang',
  kondisi_bahaya TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('Dikirim','Diterima','Diverifikasi','Diproses','Ditindaklanjuti','Selesai','Ditolak') NOT NULL DEFAULT 'Dikirim',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (wilayah), INDEX (status), INDEX (tingkat_urgensi),
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE bukti_pendukung (
  id_bukti INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_laporan INT UNSIGNED NOT NULL,
  nama_file VARCHAR(255) NOT NULL,
  path_file VARCHAR(255) NOT NULL,
  tipe_file VARCHAR(10) NOT NULL,
  ukuran_file INT UNSIGNED NOT NULL,
  FOREIGN KEY (id_laporan) REFERENCES laporan(id_laporan) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE riwayat_status (
  id_riwayat_status INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_laporan INT UNSIGNED NOT NULL,
  id_user INT UNSIGNED NULL,
  status ENUM('Dikirim','Diterima','Diverifikasi','Diproses','Ditindaklanjuti','Selesai','Ditolak') NOT NULL,
  keterangan TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_laporan) REFERENCES laporan(id_laporan) ON DELETE CASCADE,
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE penerusan_laporan (
  id_penerusan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_laporan INT UNSIGNED NOT NULL,
  id_lembaga INT UNSIGNED NOT NULL,
  id_user INT UNSIGNED NULL,
  waktu_diteruskan DATETIME NOT NULL,
  FOREIGN KEY (id_laporan) REFERENCES laporan(id_laporan) ON DELETE CASCADE,
  FOREIGN KEY (id_lembaga) REFERENCES pihak_berwenang(id_lembaga),
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE kontak_darurat (
  id_kontak INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_layanan VARCHAR(150) NOT NULL,
  nomor VARCHAR(60) NOT NULL,
  keterangan TEXT NULL
) ENGINE=InnoDB;

INSERT INTO pihak_berwenang (nama_lembaga, kontak) VALUES
  ('Kepolisian - Unit PPA','110'),
  ('Kementerian PPPA','SAPA 129 / WA 0811-1129-129'),
  ('UPTD PPA','Hubungi UPTD PPA daerah setempat'),
  ('Komnas Perempuan','pengaduan@komnasperempuan.go.id'),
  ('LPSK','148');

INSERT INTO kontak_darurat (nama_layanan, nomor, keterangan) VALUES
  ('Layanan SAPA 129 (KemenPPPA)','129','Pengaduan kekerasan terhadap perempuan dan anak, 24 jam.'),
  ('WhatsApp SAPA','0811-1129-129','Layanan pengaduan melalui WhatsApp.'),
  ('Polisi','110','Kondisi bahaya langsung / tindak kekerasan sedang berlangsung.'),
  ('Ambulans / Gawat Darurat','119','Korban membutuhkan pertolongan medis segera.'),
  ('LPSK','148','Perlindungan saksi dan korban.');
