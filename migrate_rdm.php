<?php
require_once __DIR__ . '/vendor/autoload.php';

$db = \App\Core\Database::connect('core');

$db->exec("
CREATE TABLE IF NOT EXISTS rdm_bobot_mapel (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tahun_ajaran_id INT NOT NULL,
    semester INT NOT NULL DEFAULT 1,
    guru_id INT NOT NULL,
    kelas_id INT NOT NULL,
    mapel_id INT NOT NULL,
    bobot_harian INT NOT NULL DEFAULT 60,
    bobot_sas INT NOT NULL DEFAULT 40,
    kkm INT NOT NULL DEFAULT 75,
    is_locked TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_bobot (tahun_ajaran_id, semester, kelas_id, mapel_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$db->exec("
CREATE TABLE IF NOT EXISTS rdm_nilai_rapor (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tahun_ajaran_id INT NOT NULL,
    semester INT NOT NULL DEFAULT 1,
    kelas_id INT NOT NULL,
    mapel_id INT NOT NULL,
    guru_id INT NOT NULL,
    siswa_id INT NOT NULL,
    nilai_harian DECIMAL(5,2) NOT NULL DEFAULT 0,
    nilai_sas DECIMAL(5,2) NOT NULL DEFAULT 0,
    nilai_akhir DECIMAL(5,2) NOT NULL DEFAULT 0,
    predikat VARCHAR(2) NOT NULL DEFAULT 'C',
    nilai_keterampilan DECIMAL(5,2) NOT NULL DEFAULT 0,
    predikat_keterampilan VARCHAR(2) NOT NULL DEFAULT 'C',
    deskripsi_pengetahuan TEXT NULL,
    deskripsi_keterampilan TEXT NULL,
    status_kirim ENUM('draft','terkirim') NOT NULL DEFAULT 'draft',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_nilai (tahun_ajaran_id, semester, kelas_id, mapel_id, siswa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$db->exec("
CREATE TABLE IF NOT EXISTS rdm_walas_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tahun_ajaran_id INT NOT NULL,
    semester INT NOT NULL DEFAULT 1,
    kelas_id INT NOT NULL,
    siswa_id INT NOT NULL,
    sikap_spiritual VARCHAR(30) NOT NULL DEFAULT 'Baik',
    deskripsi_spiritual TEXT NULL,
    sikap_sosial VARCHAR(30) NOT NULL DEFAULT 'Baik',
    deskripsi_sosial TEXT NULL,
    sakit INT NOT NULL DEFAULT 0,
    izin INT NOT NULL DEFAULT 0,
    alpa INT NOT NULL DEFAULT 0,
    catatan_walas TEXT NULL,
    status_kenaikan VARCHAR(80) NOT NULL DEFAULT 'Naik ke Kelas Berikutnya',
    tanggal_rapor DATE NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_walas (tahun_ajaran_id, semester, kelas_id, siswa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

echo "RDM tables created successfully in aula_db!\n";
