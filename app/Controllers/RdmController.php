<?php
namespace App\Controllers;

use App\Core\Database;
use App\Core\AcademicYear;

class RdmController {

    private static function guard() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_id']) || !in_array((int)$_SESSION['role_id'], [1, 2, 99], true)) {
            redirect('/login');
            exit;
        }
    }

    private static function ensureTables($db_core) {
        static $checked = false;
        if ($checked) return;
        $checked = true;
        try {
            $db_core->query("SELECT 1 FROM rdm_bobot_mapel LIMIT 1");
        } catch (\Exception $e) {
            require_once __DIR__ . '/../../migrate_rdm.php';
        }
    }

    private static function getContext() {
        $db_core   = Database::connect('core');
        $db_siakad = Database::connect('siakad');
        self::ensureTables($db_core);

        $uid     = (int)$_SESSION['user_id'];
        $role_id = (int)$_SESSION['role_id'];
        $ta      = AcademicYear::current();
        $ta_id   = (int)($ta['id'] ?? 1);
        $ta_name = $ta['name'] ?? date('Y') . '/' . (date('Y') + 1);
        $sem     = (int)($ta['semester'] ?? 1);

        $institusi = $db_core->query("SELECT * FROM institusi LIMIT 1")->fetch(\PDO::FETCH_ASSOC) ?: [];
        if (empty($ta['semester']) && !empty($institusi['semester'])) {
            $sem = (int)$institusi['semester'];
        }

        $guru = null;
        $guru_id = 0;
        if ($role_id === 2) {
            $stmt = $db_core->prepare("SELECT * FROM guru WHERE user_id = ? LIMIT 1");
            $stmt->execute([$uid]);
            $guru = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$guru) {
                echo "Akses ditolak. Akun Anda belum terhubung dengan data Guru.";
                exit;
            }
            $guru_id = (int)$guru['id'];
        }

        return compact('db_core', 'db_siakad', 'uid', 'role_id', 'ta', 'ta_id', 'ta_name', 'sem', 'institusi', 'guru', 'guru_id');
    }

    private static function getTeachingAssignments($ctx) {
        $db_core   = $ctx['db_core'];
        $db_siakad = $ctx['db_siakad'];
        $guru_id   = $ctx['guru_id'];
        $role_id   = $ctx['role_id'];
        $ta_id     = $ctx['ta_id'];
        $sem       = $ctx['sem'];

        $items = [];

        if ($role_id === 2) {
            foreach (['mapel', 'mata_pelajaran'] as $mapelTbl) {
                if (!empty($items)) break;
                try {
                    $stmt = $db_siakad->prepare("
                        SELECT DISTINCT m.kelas_id, k.nama_kelas, k.tingkat, m.mapel_id, mp.nama_mapel
                        FROM mengajar m
                        JOIN core_db.kelas k ON k.id = m.kelas_id
                        JOIN {$mapelTbl} mp ON mp.id = m.mapel_id
                        WHERE m.guru_id = ?
                          AND (m.tahun_ajaran_id = ? OR m.tahun_ajaran_id IS NULL)
                          AND (m.semester = ? OR m.semester IS NULL)
                        ORDER BY k.tingkat, k.nama_kelas, mp.nama_mapel
                    ");
                    $stmt->execute([$guru_id, $ta_id, $sem]);
                    $items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                } catch (\Exception $e) {}
            }

            if (empty($items)) {
                foreach (['mapel_id', 'mata_pelajaran_id'] as $col) {
                    foreach (['mapel', 'mata_pelajaran'] as $mapelTbl) {
                        if (!empty($items)) break;
                        try {
                            $stmt = $db_siakad->prepare("
                                SELECT DISTINCT jp.kelas_id, k.nama_kelas, k.tingkat, mp.id AS mapel_id, mp.nama_mapel
                                FROM jadwal_pelajaran jp
                                JOIN core_db.kelas k ON k.id = jp.kelas_id
                                JOIN {$mapelTbl} mp ON mp.id = jp.{$col}
                                WHERE jp.guru_id = ?
                                ORDER BY k.tingkat, k.nama_kelas, mp.nama_mapel
                            ");
                            $stmt->execute([$guru_id]);
                            $items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                        } catch (\Exception $e) {}
                    }
                }
            }
        } else {
            // Admin: tampilkan kombinasi yang ada di mengajar atau seluruh kelas x mapel
            foreach (['mapel', 'mata_pelajaran'] as $mapelTbl) {
                if (!empty($items)) break;
                try {
                    $items = $db_siakad->query("
                        SELECT DISTINCT m.kelas_id, k.nama_kelas, k.tingkat, m.mapel_id, mp.nama_mapel
                        FROM mengajar m
                        JOIN core_db.kelas k ON k.id = m.kelas_id
                        JOIN {$mapelTbl} mp ON mp.id = m.mapel_id
                        ORDER BY k.tingkat, k.nama_kelas, mp.nama_mapel
                    ")->fetchAll(\PDO::FETCH_ASSOC);
                } catch (\Exception $e) {}
            }
        }

        // Fallback jika mengajar kosong
        if (empty($items)) {
            $kelasList = $db_core->query("SELECT id AS kelas_id, nama_kelas, tingkat FROM kelas ORDER BY tingkat, nama_kelas")->fetchAll(\PDO::FETCH_ASSOC);
            $mapelList = $db_core->query("SELECT id AS mapel_id, nama_mapel FROM mapel ORDER BY nama_mapel")->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($kelasList as $k) {
                foreach ($mapelList as $m) {
                    $items[] = [
                        'kelas_id'   => $k['kelas_id'],
                        'nama_kelas' => $k['nama_kelas'],
                        'tingkat'    => $k['tingkat'],
                        'mapel_id'   => $m['mapel_id'],
                        'nama_mapel' => $m['nama_mapel'],
                    ];
                }
            }
        }

        return $items;
    }

    private static function getWaliKelasList($ctx) {
        $db_core = $ctx['db_core'];
        $guru_id = $ctx['guru_id'];
        $role_id = $ctx['role_id'];
        $ta_name = $ctx['ta_name'];

        if ($role_id !== 2) {
            return $db_core->query("SELECT * FROM kelas ORDER BY tingkat, nama_kelas")->fetchAll(\PDO::FETCH_ASSOC);
        }

        $stmt = $db_core->prepare("SELECT keterangan FROM guru_tugas WHERE guru_id = ? AND tugas = 'Wali Kelas' AND (tahun_ajaran = ? OR tahun_ajaran IS NULL OR tahun_ajaran = '')");
        $stmt->execute([$guru_id, $ta_name]);
        $tugas = $stmt->fetchAll(\PDO::FETCH_COLUMN);
        if (empty($tugas)) return [];

        $names = [];
        foreach ($tugas as $ket) {
            $n = trim(str_ireplace('Kelas ', '', $ket));
            if ($n !== '') $names[] = $n;
        }
        if (empty($names)) return [];

        $ph = implode(',', array_fill(0, count($names), '?'));
        $st = $db_core->prepare("SELECT * FROM kelas WHERE nama_kelas IN ($ph) ORDER BY tingkat, nama_kelas");
        $st->execute($names);
        return $st->fetchAll(\PDO::FETCH_ASSOC);
    }

    private static function getStudentsInClass($db_core, $kelas_id, $ta_id) {
        $stmt = $db_core->prepare("
            SELECT DISTINCT s.*
            FROM siswa s
            JOIN riwayat_kelas_siswa r ON r.siswa_id = s.id
            WHERE r.kelas_id = ? AND r.tahun_ajaran_id = ?
            ORDER BY s.nama ASC
        ");
        $stmt->execute([$kelas_id, $ta_id]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        if (empty($rows)) {
            $stmt2 = $db_core->prepare("SELECT * FROM siswa WHERE kelas_id = ? ORDER BY nama ASC");
            $stmt2->execute([$kelas_id]);
            $rows = $stmt2->fetchAll(\PDO::FETCH_ASSOC);
        }
        return $rows;
    }

    private static function getBobotAndKkm($ctx, $kelas_id, $mapel_id, $tingkat = null) {
        $db_core = $ctx['db_core'];
        $stmt = $db_core->prepare("SELECT * FROM rdm_bobot_mapel WHERE tahun_ajaran_id = ? AND semester = ? AND kelas_id = ? AND mapel_id = ? LIMIT 1");
        $stmt->execute([$ctx['ta_id'], $ctx['sem'], $kelas_id, $mapel_id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row) return $row;

        $kkm = 75;
        try {
            $stK = $db_core->prepare("SELECT nilai_kkm FROM kurikulum_kkm WHERE tahun_ajaran_id = ? AND mapel_id = ? AND (tingkat = ? OR tingkat IS NULL) LIMIT 1");
            $stK->execute([$ctx['ta_id'], $mapel_id, $tingkat]);
            $foundKkm = $stK->fetchColumn();
            if ($foundKkm) $kkm = (int)$foundKkm;
        } catch (\Exception $e) {}

        $bh = !empty($ctx['institusi']['bobot_harian']) ? (int)$ctx['institusi']['bobot_harian'] : 60;
        $bp = !empty($ctx['institusi']['bobot_pas']) ? (int)$ctx['institusi']['bobot_pas'] : 40;
        if ($bh + $bp !== 100) { $bh = 60; $bp = 40; }

        return [
            'bobot_harian' => $bh,
            'bobot_sas'    => $bp,
            'kkm'          => $kkm,
            'is_locked'    => 0,
        ];
    }

    public static function calcPredikat($nilai, $kkm = 75) {
        $nilai = (float)$nilai;
        $kkm   = (int)$kkm;
        if ($nilai < $kkm) return 'D';
        $interval = (100 - $kkm) / 3;
        if ($nilai >= 100 - $interval) return 'A';
        if ($nilai >= 100 - 2 * $interval) return 'B';
        return 'C';
    }

    public static function buildDeskripsi($predikat, $namaMapel) {
        switch ($predikat) {
            case 'A': return "Sangat baik dalam menguasai kompetensi {$namaMapel} dan mampu menerapkannya secara konsisten.";
            case 'B': return "Baik dalam memahami kompetensi {$namaMapel} dan menunjukkan ketuntasan belajar yang memadai.";
            case 'C': return "Cukup menguasai kompetensi dasar {$namaMapel}, perlu penguatan pada beberapa materi esensial.";
            default:  return "Perlu bimbingan lebih lanjut dalam menguasai kompetensi dasar mata pelajaran {$namaMapel}.";
        }
    }

    public static function index() {
        self::guard();
        $ctx = self::getContext();
        $teachingList  = self::getTeachingAssignments($ctx);
        $waliKelasList = self::getWaliKelasList($ctx);

        // Enrich teachingList dengan progress & status RDM
        foreach ($teachingList as &$item) {
            $bobot = self::getBobotAndKkm($ctx, (int)$item['kelas_id'], (int)$item['mapel_id'], $item['tingkat'] ?? null);
            $item['bobot_harian'] = $bobot['bobot_harian'];
            $item['bobot_sas']    = $bobot['bobot_sas'];
            $item['kkm']          = $bobot['kkm'];

            $st = $ctx['db_core']->prepare("
                SELECT COUNT(*) as terisi, SUM(status_kirim='terkirim') as terkirim
                FROM rdm_nilai_rapor
                WHERE tahun_ajaran_id = ? AND semester = ? AND kelas_id = ? AND mapel_id = ?
            ");
            $st->execute([$ctx['ta_id'], $ctx['sem'], $item['kelas_id'], $item['mapel_id']]);
            $stat = $st->fetch(\PDO::FETCH_ASSOC);
            $item['terisi']   = (int)($stat['terisi'] ?? 0);
            $item['terkirim'] = (int)($stat['terkirim'] ?? 0);
        }

        $page_title  = 'Rapor Madrasah (RDM)';
        $active_page = 'rdm_dashboard';
        include __DIR__ . '/../../resources/views/rdm/dashboard.php';
    }

    public static function nilai() {
        self::guard();
        $ctx = self::getContext();
        $kelas_id = (int)($_GET['kelas_id'] ?? 0);
        $mapel_id = (int)($_GET['mapel_id'] ?? 0);

        $teachingList  = self::getTeachingAssignments($ctx);
        $waliKelasList = self::getWaliKelasList($ctx);

        if ((!$kelas_id || !$mapel_id) && !empty($teachingList)) {
            $kelas_id = (int)$teachingList[0]['kelas_id'];
            $mapel_id = (int)$teachingList[0]['mapel_id'];
        }

        $kelas = $ctx['db_core']->query("SELECT * FROM kelas WHERE id = $kelas_id LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        $mapel = $ctx['db_core']->query("SELECT * FROM mapel WHERE id = $mapel_id LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        if (!$mapel) {
            $mapel = $ctx['db_siakad']->query("SELECT * FROM mapel WHERE id = $mapel_id LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        }

        $bobot    = self::getBobotAndKkm($ctx, $kelas_id, $mapel_id, $kelas['tingkat'] ?? null);
        $students = $kelas_id ? self::getStudentsInClass($ctx['db_core'], $kelas_id, $ctx['ta_id']) : [];

        $stN = $ctx['db_core']->prepare("SELECT * FROM rdm_nilai_rapor WHERE tahun_ajaran_id = ? AND semester = ? AND kelas_id = ? AND mapel_id = ?");
        $stN->execute([$ctx['ta_id'], $ctx['sem'], $kelas_id, $mapel_id]);
        $existing = [];
        foreach ($stN->fetchAll(\PDO::FETCH_ASSOC) as $nr) {
            $existing[(int)$nr['siswa_id']] = $nr;
        }

        $page_title  = 'Input Nilai Rapor - RDM';
        $active_page = 'rdm_nilai';
        include __DIR__ . '/../../resources/views/rdm/nilai.php';
    }

    public static function simpanBobot() {
        self::guard();
        $ctx = self::getContext();
        $kelas_id     = (int)($_POST['kelas_id'] ?? 0);
        $mapel_id     = (int)($_POST['mapel_id'] ?? 0);
        $bobot_harian = max(0, min(100, (int)($_POST['bobot_harian'] ?? 60)));
        $bobot_sas    = 100 - $bobot_harian;
        $kkm          = max(50, min(95, (int)($_POST['kkm'] ?? 75)));

        $stmt = $ctx['db_core']->prepare("
            INSERT INTO rdm_bobot_mapel (tahun_ajaran_id, semester, guru_id, kelas_id, mapel_id, bobot_harian, bobot_sas, kkm)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                guru_id = VALUES(guru_id),
                bobot_harian = VALUES(bobot_harian),
                bobot_sas = VALUES(bobot_sas),
                kkm = VALUES(kkm)
        ");
        $stmt->execute([$ctx['ta_id'], $ctx['sem'], $ctx['guru_id'], $kelas_id, $mapel_id, $bobot_harian, $bobot_sas, $kkm]);

        $_SESSION['rdm_flash'] = "Bobot ({$bobot_harian}% Harian : {$bobot_sas}% SAS) dan KKM ({$kkm}) berhasil disimpan!";
        redirect("/rdm/nilai?kelas_id={$kelas_id}&mapel_id={$mapel_id}");
    }

    public static function tarikNilai() {
        self::guard();
        $ctx = self::getContext();
        $kelas_id = (int)($_POST['kelas_id'] ?? 0);
        $mapel_id = (int)($_POST['mapel_id'] ?? 0);

        $kelas = $ctx['db_core']->query("SELECT * FROM kelas WHERE id = $kelas_id LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        $mapel = $ctx['db_core']->query("SELECT * FROM mapel WHERE id = $mapel_id LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        $namaMapel = $mapel['nama_mapel'] ?? 'Mata Pelajaran';
        $namaKelas = $kelas['nama_kelas'] ?? '';

        $bobot    = self::getBobotAndKkm($ctx, $kelas_id, $mapel_id, $kelas['tingkat'] ?? null);
        $students = self::getStudentsInClass($ctx['db_core'], $kelas_id, $ctx['ta_id']);

        // 1. Rata-rata Nilai Harian per siswa dari core.nilai_harian + nilai_harian_detail
        $harianMap = [];
        $stH = $ctx['db_core']->prepare("
            SELECT nhd.siswa_id, AVG(nhd.nilai) AS avg_nilai
            FROM nilai_harian_detail nhd
            JOIN nilai_harian nh ON nh.id = nhd.nilai_harian_id
            WHERE nh.kelas_id = ? AND nh.mapel_id = ? AND nh.tahun_ajaran_id = ? AND nh.semester = ?
            GROUP BY nhd.siswa_id
        ");
        $stH->execute([$kelas_id, $mapel_id, $ctx['ta_id'], $ctx['sem']]);
        foreach ($stH->fetchAll(\PDO::FETCH_ASSOC) as $hr) {
            $harianMap[(int)$hr['siswa_id']] = round((float)$hr['avg_nilai'], 2);
        }

        // 2. Nilai CBT/SAS terbaru atau tertinggi per siswa dari core.cbt_peserta + cbt_ujian
        $sasMap = [];
        $cleanMapel = trim(preg_replace('/\s*\([^)]*\)/', '', $namaMapel));
        $stC = $ctx['db_core']->prepare("
            SELECT cp.siswa_id, MAX(cp.nilai_akhir) AS max_nilai
            FROM cbt_peserta cp
            JOIN cbt_ujian cu ON cu.id = cp.ujian_id
            WHERE (cu.mapel_nama LIKE ? OR cu.mapel_nama LIKE ?)
              AND (cu.kelas_nama LIKE ? OR cp.kelas_nama = ?)
            GROUP BY cp.siswa_id
        ");
        $stC->execute(['%' . $namaMapel . '%', '%' . $cleanMapel . '%', '%' . $namaKelas . '%', $namaKelas]);
        foreach ($stC->fetchAll(\PDO::FETCH_ASSOC) as $cr) {
            $sasMap[(int)$cr['siswa_id']] = round((float)$cr['max_nilai'], 2);
        }

        $ins = $ctx['db_core']->prepare("
            INSERT INTO rdm_nilai_rapor (
                tahun_ajaran_id, semester, kelas_id, mapel_id, guru_id, siswa_id,
                nilai_harian, nilai_sas, nilai_akhir, predikat,
                nilai_keterampilan, predikat_keterampilan,
                deskripsi_pengetahuan, deskripsi_keterampilan, status_kirim
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')
            ON DUPLICATE KEY UPDATE
                nilai_harian = VALUES(nilai_harian),
                nilai_sas = VALUES(nilai_sas),
                nilai_akhir = VALUES(nilai_akhir),
                predikat = VALUES(predikat),
                nilai_keterampilan = IF(nilai_keterampilan = 0, VALUES(nilai_keterampilan), nilai_keterampilan),
                predikat_keterampilan = IF(nilai_keterampilan = 0, VALUES(predikat_keterampilan), predikat_keterampilan),
                deskripsi_pengetahuan = VALUES(deskripsi_pengetahuan)
        ");

        $bh = (int)$bobot['bobot_harian'];
        $bs = (int)$bobot['bobot_sas'];
        $kkm = (int)$bobot['kkm'];
        $count = 0;

        foreach ($students as $s) {
            $sid = (int)$s['id'];
            $nh  = $harianMap[$sid] ?? 0;
            $ns  = $sasMap[$sid] ?? 0;
            $na  = round(($nh * $bh + $ns * $bs) / 100, 2);
            $pred = self::calcPredikat($na, $kkm);
            $desc = self::buildDeskripsi($pred, $namaMapel);
            $nk   = $nh > 0 ? $nh : $na;
            $pk   = self::calcPredikat($nk, $kkm);
            $dk   = "Terampil mempraktikkan materi {$namaMapel} sesuai capaian pembelajaran.";

            $ins->execute([
                $ctx['ta_id'], $ctx['sem'], $kelas_id, $mapel_id, $ctx['guru_id'], $sid,
                $nh, $ns, $na, $pred, $nk, $pk, $desc, $dk
            ]);
            $count++;
        }

        $_SESSION['rdm_flash'] = "Berhasil menarik Nilai Harian & Nilai CBT/SAS untuk {$count} siswa!";
        redirect("/rdm/nilai?kelas_id={$kelas_id}&mapel_id={$mapel_id}");
    }

    public static function simpanNilai() {
        self::guard();
        $ctx = self::getContext();
        $kelas_id = (int)($_POST['kelas_id'] ?? 0);
        $mapel_id = (int)($_POST['mapel_id'] ?? 0);
        $action   = ($_POST['action'] ?? 'draft') === 'terkirim' ? 'terkirim' : 'draft';

        $kelas = $ctx['db_core']->query("SELECT * FROM kelas WHERE id = $kelas_id LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        $mapel = $ctx['db_core']->query("SELECT * FROM mapel WHERE id = $mapel_id LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        $namaMapel = $mapel['nama_mapel'] ?? 'Mata Pelajaran';
        $bobot = self::getBobotAndKkm($ctx, $kelas_id, $mapel_id, $kelas['tingkat'] ?? null);
        $bh = (int)$bobot['bobot_harian'];
        $bs = (int)$bobot['bobot_sas'];
        $kkm = (int)$bobot['kkm'];

        $siswaIds = $_POST['siswa_id'] ?? [];
        $harians  = $_POST['nilai_harian'] ?? [];
        $sass     = $_POST['nilai_sas'] ?? [];
        $kets     = $_POST['nilai_keterampilan'] ?? [];
        $descs    = $_POST['deskripsi_pengetahuan'] ?? [];

        $ins = $ctx['db_core']->prepare("
            INSERT INTO rdm_nilai_rapor (
                tahun_ajaran_id, semester, kelas_id, mapel_id, guru_id, siswa_id,
                nilai_harian, nilai_sas, nilai_akhir, predikat,
                nilai_keterampilan, predikat_keterampilan,
                deskripsi_pengetahuan, deskripsi_keterampilan, status_kirim
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                guru_id = VALUES(guru_id),
                nilai_harian = VALUES(nilai_harian),
                nilai_sas = VALUES(nilai_sas),
                nilai_akhir = VALUES(nilai_akhir),
                predikat = VALUES(predikat),
                nilai_keterampilan = VALUES(nilai_keterampilan),
                predikat_keterampilan = VALUES(predikat_keterampilan),
                deskripsi_pengetahuan = VALUES(deskripsi_pengetahuan),
                status_kirim = VALUES(status_kirim)
        ");

        foreach ($siswaIds as $idx => $sid) {
            $sid = (int)$sid;
            $nh  = max(0, min(100, (float)($harians[$idx] ?? 0)));
            $ns  = max(0, min(100, (float)($sass[$idx] ?? 0)));
            $na  = round(($nh * $bh + $ns * $bs) / 100, 2);
            $pred = self::calcPredikat($na, $kkm);
            $nk  = max(0, min(100, (float)($kets[$idx] ?? $na)));
            $pk  = self::calcPredikat($nk, $kkm);
            $desc = trim((string)($descs[$idx] ?? ''));
            if ($desc === '') $desc = self::buildDeskripsi($pred, $namaMapel);
            $dk   = "Terampil mempraktikkan kompetensi {$namaMapel}.";

            $ins->execute([
                $ctx['ta_id'], $ctx['sem'], $kelas_id, $mapel_id, $ctx['guru_id'], $sid,
                $nh, $ns, $na, $pred, $nk, $pk, $desc, $dk, $action
            ]);
        }

        $_SESSION['rdm_flash'] = $action === 'terkirim'
            ? "Nilai Rapor berhasil disimpan dan DIKIRIM ke Wali Kelas!"
            : "Draft Nilai Rapor berhasil disimpan!";
        redirect("/rdm/nilai?kelas_id={$kelas_id}&mapel_id={$mapel_id}");
    }

    public static function walas() {
        self::guard();
        $ctx = self::getContext();
        $teachingList  = self::getTeachingAssignments($ctx);
        $waliKelasList = self::getWaliKelasList($ctx);

        $kelas_id = (int)($_GET['kelas_id'] ?? (!empty($waliKelasList) ? $waliKelasList[0]['id'] : 0));
        if (!$kelas_id) {
            echo "Anda tidak memiliki akses Wali Kelas pada tahun ajaran aktif.";
            exit;
        }

        $kelas = $ctx['db_core']->query("SELECT * FROM kelas WHERE id = $kelas_id LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        $students = self::getStudentsInClass($ctx['db_core'], $kelas_id, $ctx['ta_id']);

        $stW = $ctx['db_core']->prepare("SELECT * FROM rdm_walas_data WHERE tahun_ajaran_id = ? AND semester = ? AND kelas_id = ?");
        $stW->execute([$ctx['ta_id'], $ctx['sem'], $kelas_id]);
        $walasMap = [];
        foreach ($stW->fetchAll(\PDO::FETCH_ASSOC) as $wr) {
            $walasMap[(int)$wr['siswa_id']] = $wr;
        }

        // Hitung rekap absensi SIAKAD (absensi_siswa -> fallback absensi) jika belum ada di rdm_walas_data
        $absenMap = [];
        try {
            $stA = $ctx['db_siakad']->prepare("
                SELECT siswa_id,
                       SUM(LOWER(status) IN ('sakit','s')) AS sakit,
                       SUM(LOWER(status) IN ('izin','i')) AS izin,
                       SUM(LOWER(status) IN ('alpa','alpha','a')) AS alpa
                FROM absensi_siswa
                WHERE kelas_id = ?
                GROUP BY siswa_id
            ");
            $stA->execute([$kelas_id]);
            foreach ($stA->fetchAll(\PDO::FETCH_ASSOC) as $ar) {
                $absenMap[(int)$ar['siswa_id']] = $ar;
            }
            if (empty($absenMap)) {
                $stA2 = $ctx['db_siakad']->prepare("
                    SELECT siswa_id,
                           SUM(LOWER(status) IN ('sakit','s')) AS sakit,
                           SUM(LOWER(status) IN ('izin','i')) AS izin,
                           SUM(LOWER(status) IN ('alpa','alpha','a')) AS alpa
                    FROM absensi
                    WHERE kelas_id = ? AND (tahun_ajaran = ? OR tahun_ajaran IS NULL)
                    GROUP BY siswa_id
                ");
                $stA2->execute([$kelas_id, $ctx['ta_name']]);
                foreach ($stA2->fetchAll(\PDO::FETCH_ASSOC) as $ar) {
                    $absenMap[(int)$ar['siswa_id']] = $ar;
                }
            }
        } catch (\Exception $e) {}

        $page_title  = 'Wali Kelas - RDM';
        $active_page = 'rdm_walas';
        include __DIR__ . '/../../resources/views/rdm/walas.php';
    }

    public static function simpanWalas() {
        self::guard();
        $ctx = self::getContext();
        $kelas_id = (int)($_POST['kelas_id'] ?? 0);
        $tglRapor = !empty($_POST['tanggal_rapor']) ? $_POST['tanggal_rapor'] : date('Y-m-d');

        $siswaIds  = $_POST['siswa_id'] ?? [];
        $spiritual = $_POST['sikap_spiritual'] ?? [];
        $sosial    = $_POST['sikap_sosial'] ?? [];
        $sakit     = $_POST['sakit'] ?? [];
        $izin      = $_POST['izin'] ?? [];
        $alpa      = $_POST['alpa'] ?? [];
        $catatan   = $_POST['catatan_walas'] ?? [];
        $status    = $_POST['status_kenaikan'] ?? [];

        $ins = $ctx['db_core']->prepare("
            INSERT INTO rdm_walas_data (
                tahun_ajaran_id, semester, kelas_id, siswa_id,
                sikap_spiritual, deskripsi_spiritual, sikap_sosial, deskripsi_sosial,
                sakit, izin, alpa, catatan_walas, status_kenaikan, tanggal_rapor
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                sikap_spiritual = VALUES(sikap_spiritual),
                deskripsi_spiritual = VALUES(deskripsi_spiritual),
                sikap_sosial = VALUES(sikap_sosial),
                deskripsi_sosial = VALUES(deskripsi_sosial),
                sakit = VALUES(sakit),
                izin = VALUES(izin),
                alpa = VALUES(alpa),
                catatan_walas = VALUES(catatan_walas),
                status_kenaikan = VALUES(status_kenaikan),
                tanggal_rapor = VALUES(tanggal_rapor)
        ");

        foreach ($siswaIds as $i => $sid) {
            $sid = (int)$sid;
            $sp  = $spiritual[$i] ?? 'Baik';
            $so  = $sosial[$i] ?? 'Baik';
            $dsp = "Selalu bersyukur, berdoa sebelum dan sesudah belajar, serta menjaga ibadah dengan predikat {$sp}.";
            $dso = "Menunjukkan sikap jujur, disiplin, santun, dan peduli terhadap sesama dengan predikat {$so}.";
            $ins->execute([
                $ctx['ta_id'], $ctx['sem'], $kelas_id, $sid,
                $sp, $dsp, $so, $dso,
                (int)($sakit[$i] ?? 0),
                (int)($izin[$i] ?? 0),
                (int)($alpa[$i] ?? 0),
                trim((string)($catatan[$i] ?? 'Tingkatkan terus semangat belajar dan pertahankan prestasi.')),
                $status[$i] ?? 'Naik ke Kelas Berikutnya',
                $tglRapor
            ]);
        }

        $_SESSION['rdm_flash'] = "Data Wali Kelas, Sikap, Kehadiran, dan Catatan berhasil disimpan!";
        redirect("/rdm/walas?kelas_id={$kelas_id}");
    }

    public static function leger() {
        self::guard();
        $ctx = self::getContext();
        $teachingList  = self::getTeachingAssignments($ctx);
        $waliKelasList = self::getWaliKelasList($ctx);

        $kelas_id = (int)($_GET['kelas_id'] ?? (!empty($waliKelasList) ? $waliKelasList[0]['id'] : 0));
        if (!$kelas_id && !empty($teachingList)) {
            $kelas_id = (int)$teachingList[0]['kelas_id'];
        }
        $kelas = $ctx['db_core']->query("SELECT * FROM kelas WHERE id = $kelas_id LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        $students = self::getStudentsInClass($ctx['db_core'], $kelas_id, $ctx['ta_id']);

        // Daftar mapel yang punya nilai di kelas ini (atau semua mapel dari mengajar)
        $stM = $ctx['db_core']->prepare("
            SELECT DISTINCT r.mapel_id, COALESCE(m.nama_mapel, CONCAT('Mapel #', r.mapel_id)) AS nama_mapel
            FROM rdm_nilai_rapor r
            LEFT JOIN mapel m ON m.id = r.mapel_id
            WHERE r.tahun_ajaran_id = ? AND r.semester = ? AND r.kelas_id = ?
            ORDER BY nama_mapel
        ");
        $stM->execute([$ctx['ta_id'], $ctx['sem'], $kelas_id]);
        $mapels = $stM->fetchAll(\PDO::FETCH_ASSOC);

        $stAll = $ctx['db_core']->prepare("SELECT siswa_id, mapel_id, nilai_akhir, predikat FROM rdm_nilai_rapor WHERE tahun_ajaran_id = ? AND semester = ? AND kelas_id = ?");
        $stAll->execute([$ctx['ta_id'], $ctx['sem'], $kelas_id]);
        $grid = [];
        foreach ($stAll->fetchAll(\PDO::FETCH_ASSOC) as $g) {
            $grid[(int)$g['siswa_id']][(int)$g['mapel_id']] = $g;
        }

        $page_title  = 'Leger & Cetak Rapor - RDM';
        $active_page = 'rdm_leger';
        include __DIR__ . '/../../resources/views/rdm/leger.php';
    }

    public static function cetakRapor() {
        self::guard();
        $ctx = self::getContext();
        $kelas_id = (int)($_GET['kelas_id'] ?? 0);
        $siswa_id = (int)($_GET['siswa_id'] ?? 0);

        $kelas = $ctx['db_core']->query("SELECT * FROM kelas WHERE id = $kelas_id LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        $siswa = $ctx['db_core']->query("SELECT * FROM siswa WHERE id = $siswa_id LIMIT 1")->fetch(\PDO::FETCH_ASSOC);
        if (!$kelas || !$siswa) {
            echo "Data kelas atau siswa tidak ditemukan.";
            exit;
        }

        $kop = $ctx['db_core']->query("SELECT * FROM pengaturan_kop_surat LIMIT 1")->fetch(\PDO::FETCH_ASSOC) ?: [];

        $stN = $ctx['db_core']->prepare("
            SELECT r.*, COALESCE(m.nama_mapel, CONCAT('Mapel #', r.mapel_id)) AS nama_mapel,
                   COALESCE(b.kkm, 75) AS kkm
            FROM rdm_nilai_rapor r
            LEFT JOIN mapel m ON m.id = r.mapel_id
            LEFT JOIN rdm_bobot_mapel b ON b.tahun_ajaran_id = r.tahun_ajaran_id AND b.semester = r.semester AND b.kelas_id = r.kelas_id AND b.mapel_id = r.mapel_id
            WHERE r.tahun_ajaran_id = ? AND r.semester = ? AND r.kelas_id = ? AND r.siswa_id = ?
            ORDER BY nama_mapel
        ");
        $stN->execute([$ctx['ta_id'], $ctx['sem'], $kelas_id, $siswa_id]);
        $nilaiList = $stN->fetchAll(\PDO::FETCH_ASSOC);

        $stW = $ctx['db_core']->prepare("SELECT * FROM rdm_walas_data WHERE tahun_ajaran_id = ? AND semester = ? AND kelas_id = ? AND siswa_id = ? LIMIT 1");
        $stW->execute([$ctx['ta_id'], $ctx['sem'], $kelas_id, $siswa_id]);
        $walas = $stW->fetch(\PDO::FETCH_ASSOC) ?: [];

        $ekstraList = [];
        try {
            $stE = $ctx['db_siakad']->prepare("SELECT nama_ekstra, predikat, deskripsi FROM ekstra_nilai WHERE siswa_id = ? AND (tahun_ajaran = ? OR tahun_ajaran IS NULL)");
            $stE->execute([$siswa_id, $ctx['ta_name']]);
            $ekstraList = $stE->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Exception $e) {}

        $waliNama = $ctx['guru']['nama'] ?? 'Wali Kelas';
        $waliNip  = $ctx['guru']['nip'] ?? '-';

        include __DIR__ . '/../../resources/views/rdm/cetak_rapor.php';
    }
}
