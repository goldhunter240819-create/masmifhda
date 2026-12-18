<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Branding;

class AbsenV2Controller {
    
    public static function dashboard() {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 99])) {
            redirect('/login');
            exit;
        }

        $nama = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Administrator';
        $initial = strtoupper(substr($nama, 0, 2));
        $title = "Dashboard Absensi V2";

        // Ambil data untuk statistik
        $db_core = Database::connect('core');
        $db_siakad = Database::connect('siakad');
        
        $active_year = \App\Core\AcademicYear::current();
        $active_year_name = $active_year ? $active_year['name'] : '2025/2026';

        $sql_siswa = "SELECT COUNT(DISTINCT s.id) FROM siswa s LEFT JOIN riwayat_kelas_siswa rks ON s.id = rks.siswa_id AND rks.tahun_ajaran_id IN (SELECT id FROM tahun_ajaran WHERE name = '$active_year_name') WHERE s.status IN ('Aktif', 'Alumni') AND (rks.id IS NOT NULL OR s.tahun_ajaran = '$active_year_name')";
        $totalSiswa = $db_core->query($sql_siswa)->fetchColumn();
        
        $totalGuru = $db_core->query("SELECT COUNT(*) FROM guru")->fetchColumn();
        
        // Data Absensi Siswa Hari Ini
        $today = date('Y-m-d');
        $absenStats = $db_siakad->query("SELECT status, COUNT(*) as count FROM absensi_siswa WHERE tanggal = '$today' GROUP BY status")->fetchAll(\PDO::FETCH_KEY_PAIR);
        
        $hadir = isset($absenStats['Hadir']) ? $absenStats['Hadir'] : 0;
        $sakit = isset($absenStats['Sakit']) ? $absenStats['Sakit'] : 0;
        $izin = isset($absenStats['Izin']) ? $absenStats['Izin'] : 0;
        $alpa = isset($absenStats['Alpa']) ? $absenStats['Alpa'] : 0;
        $bolos = isset($absenStats['Bolos']) ? $absenStats['Bolos'] : 0;
        $totalAbsen = $hadir + $sakit + $izin + $alpa + $bolos;

        // Data Absensi Guru Hari Ini
        $absenGuruStats = $db_siakad->query("SELECT status, COUNT(*) as count FROM absensi_guru WHERE tanggal = '$today' GROUP BY status")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $hadir_guru = isset($absenGuruStats['Hadir']) ? $absenGuruStats['Hadir'] : 0;
        $sakit_guru = isset($absenGuruStats['Sakit']) ? $absenGuruStats['Sakit'] : 0;
        $izin_guru = isset($absenGuruStats['Izin']) ? $absenGuruStats['Izin'] : 0;
        $alpa_guru = isset($absenGuruStats['Alpa']) ? $absenGuruStats['Alpa'] : 0;
        $bolos_guru = isset($absenGuruStats['Bolos']) ? $absenGuruStats['Bolos'] : 0;
        $totalAbsen_guru = $hadir_guru + $sakit_guru + $izin_guru + $alpa_guru + $bolos_guru;
        
        // Dummy Activities (bisa disesuaikan nanti dengan log absen real-time)
        $activities = [
            ['icon' => 'check-circle', 'text' => 'Sistem Absensi Aktif', 'sub' => 'V2 Engine berjalan dengan baik', 'time' => date('Y-m-d H:i:s')],
        ];

        ob_start();
        include __DIR__ . '/../../resources/views/admin/absen_v2/dashboard.php';
        $content = ob_get_clean();
        include __DIR__ . '/../../resources/views/siakad/layout.php';
    }

    public static function scanner() {
        if (!isset($_SESSION['user_id'])) { redirect('/login'); exit; }
        
        if (!in_array($_SESSION['role_id'], [1, 99])) {
            // Check if they are a scanner admin
            $is_scanner = false;
            if (isset($_SESSION['guru_id'])) {
                $db_core = Database::connect('core');
                $cek = $db_core->prepare("SELECT id FROM absen_akses_scanner WHERE guru_id = ?");
                $cek->execute([$_SESSION['guru_id']]);
                if ($cek->fetch()) $is_scanner = true;
            }
            if (!$is_scanner) { redirect('/login'); exit; }
        }
        
        $title = "Scanner Absensi QR V2";
        include __DIR__ . '/../../resources/views/admin/absen_v2/scanner.php';
    }

    public static function processScan() {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
            exit;
        }

        if (!in_array($_SESSION['role_id'], [1, 99])) {
            $is_scanner = false;
            if (isset($_SESSION['guru_id'])) {
                $db_core = Database::connect('core');
                $cek = $db_core->prepare("SELECT id FROM absen_akses_scanner WHERE guru_id = ? AND akses_siswa = 1");
                $cek->execute([$_SESSION['guru_id']]);
                if ($cek->fetch()) $is_scanner = true;
            }
            if (!$is_scanner) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
                exit;
            }
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $raw_qr_text = isset($input['nis']) ? trim($input['nis']) : '';
        $nis = $raw_qr_text;

        $extractedUserId = null;
        // Support format QR Kartu Pelajar Siakad: TOKEN:<user_id>:<hash>
        if (preg_match('/^TOKEN:(\d+):/i', $raw_qr_text, $matches)) {
            $extractedUserId = (int)$matches[1];
        }
        // Support untuk QR berisi NIS:xxxx atau NISN:xxxx atau ID:xxxx
        if (preg_match('/(?:NIS|NISN|ID|NO|KODE)(?:\/NISN)?:\s*([a-zA-Z0-9\-\_]+)/i', $raw_qr_text, $matches)) {
            $nis = trim($matches[1]);
            if (!$extractedUserId && ctype_digit($nis)) {
                $extractedUserId = (int)$nis;
            }
        }
        
        $username = '';
        if (preg_match('/USERNAME:\s*([a-zA-Z0-9\-\_]+)/i', $raw_qr_text, $matches)) {
            $username = trim($matches[1]);
        }
        
        // Debugging: Log incoming data
        @file_put_contents(__DIR__ . '/../../scanner_debug.log', "[" . date('Y-m-d H:i:s') . "] Raw Input: " . $raw_qr_text . "\nNIS Extracted: " . $nis . "\nUsername Extracted: " . $username . "\nUserId Extracted: " . ($extractedUserId ?: '-') . "\n", FILE_APPEND);

        if (empty($nis) && empty($username) && empty($extractedUserId)) {
            $msg = 'QR Code tidak terbaca atau format tidak dikenali.';
            @file_put_contents(__DIR__ . '/../../scanner_debug.log', "[" . date('Y-m-d H:i:s') . "] Failed: " . $msg . "\n", FILE_APPEND);
            echo json_encode(['success' => false, 'message' => $msg]);
            exit;
        }

        try {
            $db_core = Database::connect('core');
            $db_siakad = Database::connect('siakad');
            
            $siswa = false;

            // 0. Cari berdasarkan TOKEN:<user_id>:<hash> (Format QR Kartu Pelajar & Ujian Siakad)
            if ($extractedUserId) {
                foreach ([$db_core, $db_siakad] as $targetDb) {
                    try {
                        $stmt_tk = $targetDb->prepare("SELECT id, nis, nama, kelas_id, user_id FROM siswa WHERE user_id = ? OR id = ? OR id = (? - 341) LIMIT 1");
                        $stmt_tk->execute([$extractedUserId, $extractedUserId, $extractedUserId]);
                        $siswa = $stmt_tk->fetch(\PDO::FETCH_ASSOC);
                        if ($siswa) break;
                    } catch (\Throwable $e) {}
                }
            }

            // 1. Cari Siswa berdasarkan Username (Format Baru Cetak ID Card)
            if (!$siswa && !empty($username)) {
                foreach ([$db_core, $db_siakad] as $targetDb) {
                    try {
                        $stmt_user = $targetDb->prepare("SELECT id FROM users WHERE username = ?");
                        $stmt_user->execute([$username]);
                        $user = $stmt_user->fetch(\PDO::FETCH_ASSOC);
                        if ($user) {
                            $stmt_siswa = $targetDb->prepare("SELECT id, nis, nama, kelas_id, user_id FROM siswa WHERE user_id = ? LIMIT 1");
                            $stmt_siswa->execute([$user['id']]);
                            $siswa = $stmt_siswa->fetch(\PDO::FETCH_ASSOC);
                            if ($siswa) break;
                        }
                    } catch (\Throwable $e) {}
                }
            }

            // 2. Jika tidak ketemu, cari berdasarkan NIS / NISN / NIK / JSON
            if (!$siswa && !empty($nis)) {
                foreach ([$db_core, $db_siakad] as $targetDb) {
                    try {
                        $stmt = $targetDb->prepare("SELECT id, nis, nama, kelas_id, user_id FROM siswa WHERE nis = ? OR nisn = ? OR nik = ? LIMIT 1");
                        $stmt->execute([$nis, $nis, $nis]);
                        $siswa = $stmt->fetch(\PDO::FETCH_ASSOC);
                        if ($siswa) break;
                    } catch (\Throwable $e) {}
                }

                if (!$siswa) {
                    $jsonTest = json_decode($nis, true);
                    if (is_array($jsonTest) && isset($jsonTest['nis'])) {
                        $nis_json = trim($jsonTest['nis']);
                        $stmt = $db_core->prepare("SELECT id, nis, nama, kelas_id, user_id FROM siswa WHERE nis = ? LIMIT 1");
                        $stmt->execute([$nis_json]);
                        $siswa = $stmt->fetch(\PDO::FETCH_ASSOC);
                    }
                }
            }

            if (!$siswa) {
                $msg = 'Data siswa tidak ditemukan di database.';
                file_put_contents(__DIR__ . '/../../scanner_debug.log', "[" . date('Y-m-d H:i:s') . "] Failed: " . $msg . "\n", FILE_APPEND);
                echo json_encode(['success' => false, 'message' => $msg]);
                exit;
            }

            // Cari nama kelas untuk feedback (Optional)
            $nama_kelas = "-";
            if ($siswa['kelas_id']) {
                $stmtKelas = $db_core->prepare("SELECT nama_kelas FROM kelas WHERE id = ?");
                $stmtKelas->execute([$siswa['kelas_id']]);
                $kelasInfo = $stmtKelas->fetch();
                if ($kelasInfo) $nama_kelas = $kelasInfo['nama_kelas'];
            }
            
            $today = date('Y-m-d');
            
            // Cek Kalender Pendidikan (Libur & Pulang Awal)
            $cekAgenda = $db_siakad->query("SELECT jenis as tipe, keterangan, jam_pulang as jam_mulai_kosong FROM kalender_pendidikan WHERE (COALESCE(NULLIF(tanggal_selesai, ''), tanggal_mulai) >= '$today') AND tanggal_mulai <= '$today' AND (jenis = 'libur' OR jenis = 'pulang_awal') LIMIT 1")->fetch();
            if ($cekAgenda && $cekAgenda['tipe'] == 'libur') {
                $msg = 'Hari ini Libur: ' . $cekAgenda['keterangan'] . '. Tidak perlu scan absensi.';
                file_put_contents(__DIR__ . '/../../scanner_debug.log', "[" . date('Y-m-d H:i:s') . "] Failed: " . $msg . "\n", FILE_APPEND);
                echo json_encode(['success' => false, 'message' => $msg]);
                exit;
            }

            // 2. Tentukan Mode Masuk atau Pulang
            $jam_sekarang = date('H:i:s');
            
            // Ambil pengaturan jam
            $stmtJam = $db_core->prepare("SELECT kunci, nilai FROM absensi_pengaturan");
            $stmtJam->execute();
            $pengaturan = $stmtJam->fetchAll(\PDO::FETCH_KEY_PAIR);
            
            $batas_terlambat = isset($pengaturan['batas_terlambat']) ? $pengaturan['batas_terlambat'] : '07:15:00';
            $jam_pulang_biasa = isset($pengaturan['jam_pulang']) ? $pengaturan['jam_pulang'] : '14:00:00';
            $jam_pulang_jumat = isset($pengaturan['jam_pulang_jumat']) ? $pengaturan['jam_pulang_jumat'] : '11:00:00';
            $jam_pulang_sabtu = isset($pengaturan['jam_pulang_sabtu']) ? $pengaturan['jam_pulang_sabtu'] : '12:00:00';
            $jam_sholat_mulai = isset($pengaturan['jam_sholat_mulai']) ? $pengaturan['jam_sholat_mulai'] : '11:30:00';
            $jam_sholat_akhir = isset($pengaturan['jam_sholat_akhir']) ? $pengaturan['jam_sholat_akhir'] : '13:30:00';
            
            // Cek apakah hari ini Jumat atau Sabtu
            $is_jumat = (date('w') == 5);
            $is_sabtu = (date('w') == 6);
            
            if ($is_jumat) {
                $jam_pulang_mulai = $jam_pulang_jumat;
            } elseif ($is_sabtu) {
                $jam_pulang_mulai = $jam_pulang_sabtu;
            } else {
                $jam_pulang_mulai = $jam_pulang_biasa;
            }
            
            if (isset($cekAgenda) && $cekAgenda && $cekAgenda['tipe'] == 'pulang_awal' && !empty($cekAgenda['jam_mulai_kosong'])) {
                $jam_pulang_mulai = $cekAgenda['jam_mulai_kosong'];
            }
            
            if ($jam_sekarang >= $jam_pulang_mulai) {
                $mode = 'pulang';
            } elseif ($jam_sekarang >= $jam_sholat_mulai && $jam_sekarang <= $jam_sholat_akhir) {
                // FIX: hari sabtu jadikan pulang
                $mode = $is_sabtu ? 'pulang' : 'sholat';
            } else {
                $mode = 'masuk';
            }
            
            $status_kehadiran = 'Hadir'; // Default jika masuk pagi sebelum batas
            if ($mode === 'masuk' && $jam_sekarang > $batas_terlambat) {
                $status_kehadiran = 'Terlambat';
            }
            
            $siswa_id = $siswa['id'];
            $kelas_id = $siswa['kelas_id'] ?: 0;
            
            $pesan_notif = "";
            $judul_notif = "Info Kehadiran";
            $pesan_sukses = "";
            
            if ($mode === 'sholat') {
                $stmtCekSholat = $db_core->prepare("SELECT id FROM absensi_sholat WHERE tanggal = ? AND siswa_id = ?");
                $stmtCekSholat->execute([$today, $siswa_id]);
                
                if ($stmtCekSholat->fetch()) {
                    echo json_encode(['success' => true, 'message' => 'Sudah absen sholat sebelumnya.', 'data' => ['nama' => $siswa['nama'], 'kelas' => $nama_kelas, 'status' => 'Sudah Sholat']]);
                    exit;
                }

                $stmtInsertSholat = $db_core->prepare("INSERT INTO absensi_sholat (siswa_id, tanggal, jam_scan, status) VALUES (?, ?, ?, 'Hadir')");
                $stmtInsertSholat->execute([$siswa_id, $today, $jam_sekarang]);

                echo json_encode(['success' => true, 'message' => 'Berhasil absen sholat!', 'data' => ['nama' => $siswa['nama'], 'kelas' => $nama_kelas, 'status' => 'Hadir Sholat']]);
                exit; // Langsung keluar karena tidak perlu update presensi masuk/pulang
            }
            
            // Cek data presensi hari ini
            $stmtPresensiCek = $db_core->prepare("SELECT id, jam_masuk, jam_pulang FROM presensi WHERE user_id = ? AND tanggal = ? AND role_id = 3");
            $stmtPresensiCek->execute([$siswa['user_id'], $today]);
            $presensi = $stmtPresensiCek->fetch();
            
            $pesan_notif = "";
            $judul_notif = "Info Kehadiran";
            $pesan_sukses = "";
            
            if ($mode === 'masuk') {
                if ($presensi && $presensi['jam_masuk']) {
                    echo json_encode(['success' => true, 'message' => 'Sudah absen masuk sebelumnya.', 'data' => ['nama' => $siswa['nama'], 'kelas' => $nama_kelas, 'status' => 'Sudah Masuk']]);
                    exit;
                }
                
                if ($presensi) {
                    $stmtUpdatePresensi = $db_core->prepare("UPDATE presensi SET jam_masuk = ?, status = ? WHERE id = ?");
                    $stmtUpdatePresensi->execute([$jam_sekarang, $status_kehadiran, $presensi['id']]);
                } else {
                    $stmtInsertPresensi = $db_core->prepare("INSERT INTO presensi (user_id, role_id, tanggal, jam_masuk, status, tahun_ajaran_id, semester) VALUES (?, 3, ?, ?, ?, 1, 1)");
                    $stmtInsertPresensi->execute([$siswa['user_id'], $today, $jam_sekarang, $status_kehadiran]);
                }
                
                $pesan_sukses = 'Berhasil absen masuk.';
                $pesan_notif = "Siswa " . $siswa['nama'] . " telah Hadir di sekolah pada pukul " . date('H:i');
                if ($status_kehadiran == 'Terlambat') {
                    $pesan_notif = "Siswa " . $siswa['nama'] . " tiba TERLAMBAT di sekolah pada pukul " . date('H:i');
                }
                
                // Update tabel pusat absensi_siswa menjadi Hadir/Terlambat
                $stmtCek = $db_siakad->prepare("SELECT id FROM absensi_siswa WHERE tanggal = ? AND siswa_id = ?");
                $stmtCek->execute([$today, $siswa_id]);
                if (!$stmtCek->fetch()) {
                    $stmtInsertPusat = $db_siakad->prepare("INSERT INTO absensi_siswa (tanggal, siswa_id, kelas_id, status, created_at) VALUES (?, ?, ?, ?, NOW())");
                    $stmtInsertPusat->execute([$today, $siswa_id, $kelas_id, $status_kehadiran]);
                }
                
            } else {
                // Mode Pulang
                if ($presensi && $presensi['jam_pulang']) {
                    echo json_encode(['success' => true, 'message' => 'Sudah absen pulang sebelumnya.', 'data' => ['nama' => $siswa['nama'], 'kelas' => $nama_kelas, 'status' => 'Sudah Pulang']]);
                    exit;
                }
                
                if ($presensi) {
                    $stmtUpdatePresensi = $db_core->prepare("UPDATE presensi SET jam_pulang = ? WHERE id = ?");
                    $stmtUpdatePresensi->execute([$jam_sekarang, $presensi['id']]);
                } else {
                    $stmtInsertPresensi = $db_core->prepare("INSERT INTO presensi (user_id, role_id, tanggal, jam_pulang, status, tahun_ajaran_id, semester) VALUES (?, 3, ?, ?, 'Hadir', 1, 1)");
                    $stmtInsertPresensi->execute([$siswa['user_id'], $today, $jam_sekarang]);
                }
                
                $pesan_sukses = 'Berhasil absen pulang.';
                $pesan_notif = "Siswa " . $siswa['nama'] . " telah Pulang dari sekolah pada pukul " . date('H:i');
                $judul_notif = "Info Kepulangan";
            }
            
            // --- Kirim Notifikasi Personal ---
            require_once __DIR__ . '/../Services/OneSignalService.php';
            try {
                \App\Services\OneSignalService::sendNotification($judul_notif, $pesan_notif, null, $siswa['user_id']);
            } catch (\Exception $e) {}
            // ---------------------------------

            echo json_encode([
                'success' => true, 
                'message' => $pesan_sukses,
                'data' => [
                    'nama' => $siswa['nama'],
                    'kelas' => $nama_kelas,
                    'status' => strtoupper($mode)
                ]
            ]);
            file_put_contents(__DIR__ . '/../../scanner_debug.log', "[" . date('Y-m-d H:i:s') . "] Success for NIS " . $nis . "\n", FILE_APPEND);

        } catch (\PDOException $e) {
            $msg = 'Database Error: ' . $e->getMessage();
            file_put_contents(__DIR__ . '/../../scanner_debug.log', "[" . date('Y-m-d H:i:s') . "] Failed Exception: " . $msg . "\n", FILE_APPEND);
            echo json_encode(['success' => false, 'message' => $msg]);
        }
    }

    public static function scannerSholat() {
        if (!isset($_SESSION['user_id'])) { redirect('/login'); exit; }
        
        if (!in_array($_SESSION['role_id'], [1, 2, 99])) {
            $is_scanner = false;
            if (isset($_SESSION['guru_id'])) {
                $db_core = Database::connect('core');
                $cek = $db_core->prepare("SELECT id FROM absen_akses_scanner WHERE guru_id = ?");
                $cek->execute([$_SESSION['guru_id']]);
                if ($cek->fetch()) $is_scanner = true;
            }
            if (!$is_scanner) { redirect('/login'); exit; }
        }
        $title = "Scanner Sholat Dhuhur";
        include __DIR__ . '/../../resources/views/admin/absen_v2/scanner_sholat.php';
    }

    public static function processScanSholat() {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
            exit;
        }

        if (!in_array($_SESSION['role_id'], [1, 2, 99])) {
            $is_scanner = false;
            if (isset($_SESSION['guru_id'])) {
                $db_core = Database::connect('core');
                $cek = $db_core->prepare("SELECT id FROM absen_akses_scanner WHERE guru_id = ?");
                $cek->execute([$_SESSION['guru_id']]);
                if ($cek->fetch()) $is_scanner = true;
            }
            if (!$is_scanner) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
                exit;
            }
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $raw_qr_text = isset($input['nis']) ? trim($input['nis']) : '';
        $nis = $raw_qr_text;

        if (preg_match('/NIS(?:\/NISN)?:\s*([a-zA-Z0-9\-\_]+)/i', $raw_qr_text, $matches)) {
            $nis = trim($matches[1]);
        }
        $username = '';
        if (preg_match('/USERNAME:\s*([a-zA-Z0-9\-\_]+)/i', $raw_qr_text, $matches)) {
            $username = trim($matches[1]);
        }
        
        if (empty($nis) && empty($username)) {
            echo json_encode(['success' => false, 'message' => 'QR Code tidak terbaca.']);
            exit;
        }

        try {
            $db_core = \App\Core\Database::connect('core');
            $siswa = false;

            if (!empty($username)) {
                $stmt_user = $db_core->prepare("SELECT id FROM users WHERE username = ?");
                $stmt_user->execute([$username]);
                $user = $stmt_user->fetch(\PDO::FETCH_ASSOC);
                
                if ($user) {
                    $stmt_siswa = $db_core->prepare("SELECT id, nis, nama, kelas_id, user_id FROM siswa WHERE user_id = ?");
                    $stmt_siswa->execute([$user['id']]);
                    $siswa = $stmt_siswa->fetch(\PDO::FETCH_ASSOC);
                }
            }

            if (!$siswa && !empty($nis)) {
                $stmt = $db_core->prepare("SELECT id, nis, nama, kelas_id, user_id FROM siswa WHERE nis = ?");
                $stmt->execute([$nis]);
                $siswa = $stmt->fetch(\PDO::FETCH_ASSOC);

                if (!$siswa) {
                    $jsonTest = json_decode($nis, true);
                    if(is_array($jsonTest) && isset($jsonTest['nis'])) {
                        $nis_json = trim($jsonTest['nis']);
                        $stmt->execute([$nis_json]);
                        $siswa = $stmt->fetch(\PDO::FETCH_ASSOC);
                    }
                }
            }

            if (!$siswa) {
                echo json_encode(['success' => false, 'message' => 'Data siswa tidak ditemukan.']);
                exit;
            }

            $today = date('Y-m-d');
            
            // Cek Kalender Pendidikan (Libur)
            $db_siakad = Database::connect('siakad');
            $cekLibur = $db_siakad->query("SELECT jenis as tipe, keterangan FROM kalender_pendidikan WHERE (COALESCE(NULLIF(tanggal_selesai, ''), tanggal_mulai) >= '$today') AND tanggal_mulai <= '$today' AND jenis = 'libur' LIMIT 1")->fetch();
            if ($cekLibur) {
                $msg = 'Hari ini Libur: ' . $cekLibur['keterangan'] . '. Tidak perlu scan absensi sholat.';
                echo json_encode(['success' => false, 'message' => $msg]);
                exit;
            }
            
            $jam = date('H:i:s');
            
            // FIX: HARI SABTU
            if (date('w') == 6) {
                $stmtPresensiCek = $db_core->prepare("SELECT id, jam_pulang FROM presensi WHERE user_id = ? AND tanggal = ? AND role_id = 3");
                $stmtPresensiCek->execute([$siswa['user_id'], $today]);
                $presensi = $stmtPresensiCek->fetch();

                if ($presensi && $presensi['jam_pulang']) {
                    echo json_encode(['success' => true, 'message' => 'Sudah absen pulang sebelumnya.', 'data' => ['nama' => $siswa['nama'], 'status' => 'Sudah Pulang']]);
                    exit;
                }
                
                if ($presensi) {
                    $stmtUpdatePresensi = $db_core->prepare("UPDATE presensi SET jam_pulang = ? WHERE id = ?");
                    $stmtUpdatePresensi->execute([$jam, $presensi['id']]);
                } else {
                    $stmtInsertPresensi = $db_core->prepare("INSERT INTO presensi (user_id, role_id, tanggal, jam_pulang, status, tahun_ajaran_id, semester) VALUES (?, 3, ?, ?, 'Hadir', 1, 1)");
                    $stmtInsertPresensi->execute([$siswa['user_id'], $today, $jam]);
                }
                
                echo json_encode(['success' => true, 'message' => 'Berhasil absen pulang (Sabtu)!', 'data' => ['nama' => $siswa['nama'], 'status' => 'Pulang']]);
                exit;
            }
            
            $stmtCek = $db_core->prepare("SELECT id FROM absensi_sholat WHERE tanggal = ? AND siswa_id = ?");
            $stmtCek->execute([$today, $siswa['id']]);
            
            if ($stmtCek->fetch()) {
                echo json_encode(['success' => true, 'message' => 'Sudah absen sholat sebelumnya.', 'data' => ['nama' => $siswa['nama'], 'status' => 'Sudah Hadir']]);
                exit;
            }

            $stmtInsert = $db_core->prepare("INSERT INTO absensi_sholat (siswa_id, tanggal, jam_scan, status) VALUES (?, ?, ?, 'Hadir')");
            $stmtInsert->execute([$siswa['id'], $today, $jam]);

            echo json_encode(['success' => true, 'message' => 'Berhasil absen sholat!', 'data' => ['nama' => $siswa['nama'], 'status' => 'Hadir']]);

        } catch (\PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()]);
        }
    }
    public static function rekapHarian() {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 99])) {
            redirect('/login');
            exit;
        }

        $tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
        $kelas_id = isset($_GET['kelas_id']) ? $_GET['kelas_id'] : '';

        $db_core = Database::connect('core');
        $db_siakad = Database::connect('siakad');

        $active_year = \App\Core\AcademicYear::current();
        $active_year_name = $active_year ? $active_year['name'] : '2025/2026';

        $kelasList = $db_core->query("SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas ASC")->fetchAll();

        // Query data absensi
        $sql = "SELECT a.*, s.nama, s.nis, COALESCE(k_hist.nama_kelas, k.nama_kelas) as nama_kelas, COALESCE(rks.kelas_id, s.kelas_id) as actual_kelas_id 
                FROM absensi_siswa a 
                JOIN aula_db.siswa s ON a.siswa_id = s.id 
                LEFT JOIN aula_db.riwayat_kelas_siswa rks ON s.id = rks.siswa_id 
                    AND rks.tahun_ajaran_id IN (
                        SELECT id FROM aula_db.tahun_ajaran WHERE name = '$active_year_name'
                    )
                LEFT JOIN aula_db.kelas k ON s.kelas_id = k.id 
                LEFT JOIN aula_db.kelas k_hist ON rks.kelas_id = k_hist.id
                WHERE a.tanggal = :tanggal 
                AND s.status IN ('Aktif', 'Alumni') 
                AND (rks.id IS NOT NULL OR s.tahun_ajaran = '$active_year_name')";
        
        $params = [':tanggal' => $tanggal];

        if (!empty($kelas_id)) {
            $sql .= " AND COALESCE(rks.kelas_id, s.kelas_id) = :kelas_id";
            $params[':kelas_id'] = $kelas_id;
        }

        $sql .= " ORDER BY nama_kelas ASC, s.nama ASC";

        $stmt = $db_siakad->prepare($sql);
        $stmt->execute($params);
        $absensi = $stmt->fetchAll();

        $title = "Rekap Harian Absensi";
        $initial = substr($_SESSION['nama'], 0, 1);
        $nama = $_SESSION['nama'];

        $kelas_nama = 'Semua Kelas';
        if (!empty($kelas_id)) {
            $k_find = array_filter($kelasList, function($k) use ($kelas_id) { return $k['id'] == $kelas_id; });
            if (!empty($k_find)) $kelas_nama = reset($k_find)['nama_kelas'];
        }

        if (isset($_GET['cetak']) && $_GET['cetak'] == 1) {
            include __DIR__ . '/../../resources/views/admin/absen_v2/cetak_rekap_harian.php';
            exit;
        }

        ob_start();
        include __DIR__ . '/../../resources/views/admin/absen_v2/rekap_harian.php';
        $content = ob_get_clean();
        include __DIR__ . '/../../resources/views/siakad/layout.php';
    }

        public static function rekapBulanan() {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 99])) {
            redirect('/login');
            exit;
        }

        if (isset($_GET['bulan']) && isset($_GET['tahun']) && !empty($_GET['bulan']) && !empty($_GET['tahun'])) {
            $b = intval($_GET['bulan']);
            $y = intval($_GET['tahun']);
            $start_date = sprintf('%04d-%02d-01', $y, $b);
            $end_date = date('Y-m-t', strtotime($start_date));
        } else {
            $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
            $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
        }
        $kelas_id = isset($_GET['kelas_id']) ? $_GET['kelas_id'] : '';

        $active_year = \App\Core\AcademicYear::current();
        $active_year_name = $active_year ? $active_year['name'] : '2025/2026';

        $db_core = Database::connect('core');
        $db_siakad = Database::connect('siakad');

        $kelasList = $db_core->query("SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas ASC")->fetchAll();

        $where = "WHERE s.status IN ('Aktif', 'Alumni') AND (rks.id IS NOT NULL OR s.tahun_ajaran = '$active_year_name')";
        if (!empty($kelas_id)) {
            $where .= " AND COALESCE(rks.kelas_id, s.kelas_id) = " . intval($kelas_id);
        }

        $sqlSiswa = "SELECT s.id, s.nama, s.nis, s.user_id, COALESCE(rks.kelas_id, s.kelas_id) as kelas_id, COALESCE(k_hist.nama_kelas, k.nama_kelas) as nama_kelas 
                     FROM aula_db.siswa s 
                     LEFT JOIN aula_db.riwayat_kelas_siswa rks ON s.id = rks.siswa_id 
                         AND rks.tahun_ajaran_id IN (
                             SELECT id FROM aula_db.tahun_ajaran WHERE name = '$active_year_name'
                         )
                     LEFT JOIN aula_db.kelas k ON s.kelas_id = k.id 
                     LEFT JOIN aula_db.kelas k_hist ON rks.kelas_id = k_hist.id 
                     $where
                     ORDER BY COALESCE(k_hist.nama_kelas, k.nama_kelas) ASC, s.nama ASC";
                     
        $siswaList = $db_core->query($sqlSiswa)->fetchAll();

        // Peta hari libur dan hari Minggu dari kalender_pendidikan
        $holidayMap = self::getKalenderHolidaysMap($db_siakad, $start_date, $end_date);

        // Bersihkan data absensi siswa yang sempat tercatat di hari Minggu atau libur pasti
        try {
            $db_siakad->exec("DELETE FROM absensi_siswa WHERE DAYOFWEEK(tanggal) = 1");
            $liburPasti = array_keys(array_filter($holidayMap, function($h) { return $h['type'] === 'libur'; }));
            if (!empty($liburPasti)) {
                $inLib = "'" . implode("','", $liburPasti) . "'";
                $db_siakad->exec("DELETE FROM absensi_siswa WHERE tanggal IN ($inLib)");
            }
        } catch (\Throwable $e) {}

        // Generate date range LENGKAP dari awal sampai akhir bulan (1 s/d 31) agar naskah cetak utuh
        $dates_range = [];
        $current = strtotime($start_date);
        $end = strtotime($end_date);
        while ($current <= $end) {
            $dates_range[] = date('Y-m-d', $current);
            $current = strtotime('+1 day', $current);
        }

        // Get recap per siswa
        $today = date('Y-m-d');
        $rekap = [];
        foreach ($siswaList as $s) {
            $stmt_detail = $db_siakad->prepare("SELECT tanggal, status FROM absensi_siswa WHERE siswa_id = ? AND tanggal >= ? AND tanggal <= ?");
            $stmt_detail->execute([$s['id'], $start_date, $end_date]);
            $detail_rows = $stmt_detail->fetchAll();

            $absen_harian = [];
            foreach ($dates_range as $dt) {
                if (isset($holidayMap[$dt])) {
                    $absen_harian[$dt] = 'Libur';
                } else {
                    // Hari sekolah aktif yang sudah lewat/hari ini jika tidak ada absen -> Alpa ('A')
                    $absen_harian[$dt] = ($dt <= $today) ? 'Alpa' : '-';
                }
            }
            foreach ($detail_rows as $row) {
                $tgl = $row['tanggal'];
                if (!isset($holidayMap[$tgl]) && isset($absen_harian[$tgl])) {
                    $absen_harian[$tgl] = $row['status'];
                }
            }

            // Hitung total rekapitulasi: HANYA HARI EFEKTIF SEKOLAH (Minggu & Libur tidak dihitung)
            $r = ['Hadir'=>0, 'Sakit'=>0, 'Izin'=>0, 'Alpa'=>0, 'Terlambat'=>0, 'Bolos'=>0];
            foreach ($dates_range as $dt) {
                if (isset($holidayMap[$dt])) {
                    continue; // Skip hari libur & hari minggu
                }
                $st = $absen_harian[$dt];
                if (isset($r[$st])) {
                    $r[$st]++;
                }
            }
            $s['rekap'] = $r;
            $s['harian'] = $absen_harian;
            
            // Get class name
            $kls = array_filter($kelasList, function($k) use ($s) { return $k['id'] == $s['kelas_id']; });
            $kls = reset($kls);
            $s['nama_kelas'] = $kls ? $kls['nama_kelas'] : '-';

            // Get avg jam masuk
            $s['avg_jam_masuk'] = '23:59:59';
            if (!empty($s['user_id'])) {
                $stmt_avg = $db_core->prepare("SELECT SEC_TO_TIME(AVG(TIME_TO_SEC(jam_masuk))) as avg_masuk FROM presensi WHERE user_id = ? AND tanggal >= ? AND tanggal <= ? AND jam_masuk IS NOT NULL");
                $stmt_avg->execute([$s['user_id'], $start_date, $end_date]);
                $avg_res = $stmt_avg->fetch();
                if ($avg_res && $avg_res['avg_masuk']) {
                    $s['avg_jam_masuk'] = $avg_res['avg_masuk'];
                }
            }
            
            $rekap[] = $s;
        }

        $title = "Rekap Absensi (Rentang Tanggal)";
        $initial = substr($_SESSION['nama'], 0, 1);
        $nama = $_SESSION['nama'];

        $kelas_nama = 'Semua Kelas';
        if (!empty($kelas_id)) {
            $k_find = array_filter($kelasList, function($k) use ($kelas_id) { return $k['id'] == $kelas_id; });
            if (!empty($k_find)) $kelas_nama = reset($k_find)['nama_kelas'];
        }
        
        $periode_nama = date('d M Y', strtotime($start_date)) . ' s/d ' . date('d M Y', strtotime($end_date));

        if (isset($_GET['cetak']) && $_GET['cetak'] == 1) {
            include __DIR__ . '/../../resources/views/admin/absen_v2/cetak_rekap_bulanan.php';
            exit;
        }

        if (isset($_GET['cetak_detail']) && $_GET['cetak_detail'] == 1) {
            include __DIR__ . '/../../resources/views/admin/absen_v2/cetak_rekap_bulanan_detail.php';
            exit;
        }

        ob_start();
        include __DIR__ . '/../../resources/views/admin/absen_v2/rekap_bulanan.php';
        $content = ob_get_clean();
        include __DIR__ . '/../../resources/views/siakad/layout.php';
    }

    public static function cetakPanggilan() {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 99])) {
            redirect('/login');
            exit;
        }

        $siswa_id   = intval($_GET['siswa_id'] ?? 0);
        $start_date = $_GET['start_date'] ?? date('Y-m-01');
        $end_date   = $_GET['end_date'] ?? date('Y-m-t');
        $jadwal_panggilan = trim($_GET['jadwal'] ?? '');
        $jam_panggilan    = trim($_GET['jam'] ?? '08.00 WIB - Selesai');
        $tempat_panggilan = trim($_GET['tempat'] ?? 'Ruang BK / Kantor Madrasah');
        $nomor_surat      = trim($_GET['nomor_surat'] ?? '..../MA-MH/BK/' . date('m/Y'));

        if ($siswa_id <= 0) {
            die("Parameter siswa_id tidak valid.");
        }

        $db_core   = Database::connect('core');
        $db_siakad = Database::connect('siakad');

        $active_year = \App\Core\AcademicYear::current();
        $active_year_name = $active_year ? $active_year['name'] : date('Y') . '/' . (date('Y') + 1);

        $stmt_s = $db_core->prepare("
            SELECT s.*, COALESCE(k_hist.nama_kelas, k.nama_kelas) as nama_kelas
            FROM siswa s
            LEFT JOIN riwayat_kelas_siswa rks ON s.id = rks.siswa_id
                AND rks.tahun_ajaran_id IN (SELECT id FROM tahun_ajaran WHERE name = ?)
            LEFT JOIN kelas k ON s.kelas_id = k.id
            LEFT JOIN kelas k_hist ON rks.kelas_id = k_hist.id
            WHERE s.id = ?
            LIMIT 1
        ");
        $stmt_s->execute([$active_year_name, $siswa_id]);
        $siswa = $stmt_s->fetch(\PDO::FETCH_ASSOC);

        if (!$siswa) {
            die("Data siswa tidak ditemukan.");
        }

        $holidayMap = self::getKalenderHolidaysMap($db_siakad, $start_date, $end_date);
        $stmt_det = $db_siakad->prepare("SELECT tanggal, status FROM absensi_siswa WHERE siswa_id = ? AND tanggal >= ? AND tanggal <= ?");
        $stmt_det->execute([$siswa_id, $start_date, $end_date]);
        $detail_rows = $stmt_det->fetchAll(\PDO::FETCH_ASSOC);

        $statusByDate = [];
        foreach ($detail_rows as $row) {
            $statusByDate[$row['tanggal']] = $row['status'];
        }

        $today = date('Y-m-d');
        $rekap = ['Hadir'=>0, 'Sakit'=>0, 'Izin'=>0, 'Alpa'=>0, 'Terlambat'=>0, 'Bolos'=>0];
        $alpa_bolos_dates = [];

        $curr = strtotime($start_date);
        $endTs = strtotime($end_date);
        while ($curr <= $endTs) {
            $dt = date('Y-m-d', $curr);
            if (!isset($holidayMap[$dt])) {
                $st = $statusByDate[$dt] ?? (($dt <= $today) ? 'Alpa' : '-');
                if (isset($rekap[$st])) {
                    $rekap[$st]++;
                }
                if ($st === 'Alpa' || $st === 'Bolos') {
                    $alpa_bolos_dates[] = ['tanggal' => $dt, 'status' => $st];
                }
            }
            $curr = strtotime('+1 day', $curr);
        }

        $inst = $db_core->query("SELECT * FROM institusi LIMIT 1")->fetch(\PDO::FETCH_ASSOC) ?: [];
        $wali_kelas = '-';
        try {
            $stmt_w = $db_core->prepare("
                SELECT g.nama FROM guru_tugas gt
                JOIN guru g ON gt.guru_id = g.id
                WHERE gt.tugas = 'Wali Kelas' AND (gt.keterangan = ? OR gt.keterangan = ?) AND gt.tahun_ajaran = ?
                LIMIT 1
            ");
            $stmt_w->execute([$siswa['nama_kelas'], 'Kelas ' . $siswa['nama_kelas'], $active_year_name]);
            $w = $stmt_w->fetchColumn();
            if ($w) $wali_kelas = $w;
        } catch (\Throwable $e) {}

        include __DIR__ . '/../../resources/views/admin/absen_v2/cetak_panggilan.php';
        exit;
    }

    public static function ketidakhadiran() {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 99])) {
            redirect('/login');
            exit;
        }

        $tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
        
        $db_core = Database::connect('core');
        $db_siakad = Database::connect('siakad');

        $active_year = \App\Core\AcademicYear::current();
        $active_year_name = $active_year ? $active_year['name'] : '2025/2026';

        // All siswa who are not present
        $sql = "SELECT a.*, s.nama, s.nis, COALESCE(k_hist.nama_kelas, k.nama_kelas) as nama_kelas 
                FROM absensi_siswa a 
                JOIN aula_db.siswa s ON a.siswa_id = s.id 
                LEFT JOIN aula_db.riwayat_kelas_siswa rks ON s.id = rks.siswa_id 
                    AND rks.tahun_ajaran_id IN (
                        SELECT id FROM aula_db.tahun_ajaran WHERE name = ?
                    )
                LEFT JOIN aula_db.kelas k ON s.kelas_id = k.id 
                LEFT JOIN aula_db.kelas k_hist ON rks.kelas_id = k_hist.id 
                WHERE a.tanggal = ? AND a.status IN ('Sakit', 'Izin', 'Alpa')
                AND s.status IN ('Aktif', 'Alumni') 
                AND (rks.id IS NOT NULL OR s.tahun_ajaran = ?)
                ORDER BY COALESCE(k_hist.nama_kelas, k.nama_kelas) ASC, s.nama ASC";
        
        $stmt = $db_siakad->prepare($sql);
        $stmt->execute([$active_year_name, $tanggal, $active_year_name]);
        $absensi = $stmt->fetchAll();

        // Get all students to find those who have NO record at all (Alpa by default)
        // This is complex, but let's assume cron job creates 'Alpa' records, 
        // or we just show those who are explicitly marked as Sakit/Izin/Alpa.
        
        $title = "Data Ketidakhadiran";
        $initial = substr($_SESSION['nama'], 0, 1);
        $nama = $_SESSION['nama'];

        ob_start();
        include __DIR__ . '/../../resources/views/admin/absen_v2/ketidakhadiran.php';
        $content = ob_get_clean();
        include __DIR__ . '/../../resources/views/siakad/layout.php';
    }

    public static function pengaturan() {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 99])) {
            redirect('/login');
            exit;
        }

        $db_core = Database::connect('core');
        
        // Ensure table exists
        $db_core->exec("CREATE TABLE IF NOT EXISTS absensi_pengaturan (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kunci VARCHAR(50) NOT NULL UNIQUE,
            nilai VARCHAR(255) NULL
        )");

        // Default values
        $settings = [
            'jam_masuk' => '07:00',
            'batas_terlambat' => '07:15',
            'jam_pulang' => '15:00',
            'jam_pulang_jumat' => '11:00',
            'jam_pulang_sabtu' => '12:00',
            'jam_sholat_mulai' => '11:30',
            'jam_sholat_akhir' => '13:30',
            'teks_suara_masuk' => 'Halo [nama], Anda berhasil absen masuk',
            'teks_suara_pulang' => 'Terima kasih [nama], hati-hati di jalan',
            'teks_suara_sholat' => 'Halo [nama], Anda berhasil absen sholat',
            'teks_suara_gagal' => 'Maaf [nama], Anda sudah absen sebelumnya'
        ];

        $res = $db_core->query("SELECT * FROM absensi_pengaturan")->fetchAll();
        foreach ($res as $row) {
            $settings[$row['kunci']] = $row['nilai'];
        }

        // Guru Settings
        $db_core->exec("CREATE TABLE IF NOT EXISTS absensi_pengaturan_guru (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kunci VARCHAR(50) NOT NULL UNIQUE,
            nilai VARCHAR(255) NULL
        )");

        $settings_guru = [
            'jam_masuk' => '07:00:00',
            'batas_terlambat' => '07:30:00',
            'jam_pulang' => '14:30:00',
            'jam_pulang_jumat' => '11:00:00',
            'jam_pulang_sabtu' => '12:00:00',
            'teks_suara_masuk' => 'Halo [nama], Anda berhasil absen masuk',
            'teks_suara_pulang' => 'Terima kasih [nama], hati-hati di jalan',
            'teks_suara_sholat' => 'Halo [nama], Anda berhasil absen sholat',
            'teks_suara_gagal' => 'Maaf [nama], Anda sudah absen sebelumnya'
        ];

        $res_guru = $db_core->query("SELECT * FROM absensi_pengaturan_guru")->fetchAll();
        foreach ($res_guru as $row) {
            $settings_guru[$row['kunci']] = $row['nilai'];
        }

        $title = "Konfigurasi Jam Absensi";
        $initial = substr($_SESSION['nama'], 0, 1);
        $nama = $_SESSION['nama'];

        ob_start();
        include __DIR__ . '/../../resources/views/admin/absen_v2/pengaturan.php';
        $content = ob_get_clean();
        include __DIR__ . '/../../resources/views/siakad/layout.php';
    }

    public static function aksesScanner() {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 99])) {
            redirect('/login');
            exit;
        }

        $db_core = Database::connect('core');
        
        $sql = "SELECT g.id, g.nama, g.nip, 
                    COALESCE((SELECT akses_siswa FROM absen_akses_scanner WHERE guru_id = g.id), 0) as akses_siswa,
                    COALESCE((SELECT akses_guru FROM absen_akses_scanner WHERE guru_id = g.id), 0) as akses_guru,
                    COALESCE((SELECT akses_izin FROM absen_akses_scanner WHERE guru_id = g.id), 0) as akses_izin
                FROM guru g ORDER BY g.nama ASC";
        $guruList = $db_core->query($sql)->fetchAll();

        $title = "Akses Scanner Absensi";
        $initial = substr($_SESSION['nama'], 0, 1);
        $nama = $_SESSION['nama'];

        ob_start();
        include __DIR__ . '/../../resources/views/admin/absen_v2/akses_scanner.php';
        $content = ob_get_clean();
        include __DIR__ . '/../../resources/views/siakad/layout.php';
    }

    public static function saveAksesScanner() {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 99])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
        }

        $guru_id = isset($_POST['guru_id']) ? intval($_POST['guru_id']) : 0;
        $status = isset($_POST['status']) ? intval($_POST['status']) : 0;
        $tipe = isset($_POST['tipe']) ? $_POST['tipe'] : ''; // 'siswa' or 'guru' or 'izin'

        if ($guru_id > 0 && in_array($tipe, ['siswa', 'guru', 'izin'])) {
            $db_core = Database::connect('core');
            
        }
    }

    public static function savePengaturan() {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 99])) {
            echo "Unauthorized"; exit;
        }

        $db_core = Database::connect('core');
        
        $keys = ['jam_masuk', 'batas_terlambat', 'jam_pulang', 'jam_pulang_jumat', 'jam_pulang_sabtu', 'jam_sholat_mulai', 'jam_sholat_akhir', 'teks_suara_masuk', 'teks_suara_pulang', 'teks_suara_sholat', 'teks_suara_gagal'];
        foreach ($keys as $k) {
            if (isset($_POST[$k])) {
                $v = $_POST[$k];
                $stmt = $db_core->prepare("INSERT INTO absensi_pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = ?");
                $stmt->execute([$k, $v, $v]);
            }
        }

        $keys_guru = ['jam_masuk', 'batas_terlambat', 'jam_pulang', 'jam_pulang_jumat', 'jam_pulang_sabtu', 'teks_suara_masuk', 'teks_suara_pulang', 'teks_suara_sholat', 'teks_suara_gagal'];
        foreach ($keys_guru as $k) {
            $guru_key = 'guru_' . $k;
            if (isset($_POST[$guru_key])) {
                $v = $_POST[$guru_key];
                $stmt = $db_core->prepare("INSERT INTO absensi_pengaturan_guru (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = ?");
                $stmt->execute([$k, $v, $v]);
            }
        }

        redirect('/admin/absen_v2/pengaturan?msg=success');
        exit;
    }

    public static function rekapDetail() {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 99])) {
            redirect('/login');
            exit;
        }

        $tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
        $kelas_id = isset($_GET['kelas_id']) ? $_GET['kelas_id'] : '';

        $db_core = Database::connect('core');
        $db_siakad = Database::connect('siakad');

        $active_year = \App\Core\AcademicYear::current();
        $active_year_name = $active_year ? $active_year['name'] : '2025/2026';
        $active_year_id = $active_year ? $active_year['id'] : 1;

        $kelasList = $db_core->query("SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas ASC")->fetchAll();
        
        if (empty($kelas_id) && !empty($kelasList)) {
            $kelas_id = $kelasList[0]['id'];
        }

        $kelas_nama = 'Semua Kelas';
        if (!empty($kelas_id)) {
            $k_find = array_filter($kelasList, function($k) use ($kelas_id) { return $k['id'] == $kelas_id; });
            if (!empty($k_find)) $kelas_nama = reset($k_find)['nama_kelas'];
        }

        $dayOfWeek = date('N', strtotime($tanggal));
        $days = [1=>'Senin', 2=>'Selasa', 3=>'Rabu', 4=>'Kamis', 5=>'Jumat', 6=>'Sabtu', 7=>'Minggu'];
        $hari_indo = $days[$dayOfWeek];

        // Ambil Mapel berdasarkan Jurnal yang betul-betul diisi guru pada hari itu
        // Jika guru telat ngisi, urutannya tetap mengacu pada jam resmi di jadwal pelajaran. 
        // Jika mapel tidak ada di jadwal (mapel tambahan), pakai waktu pengisian.
        $sqlJadwal = "SELECT jp.mata_pelajaran_id as mapel_id, mp.nama_mapel, mp.kode_mapel, 
                             MIN(jp.jam_mulai) as jam_mulai,
                             MAX(jp.jam_selesai) as jam_selesai,
                             MIN(jg.created_at) as waktu_isi
                      FROM jadwal_pelajaran jp
                      JOIN mata_pelajaran mp ON jp.mata_pelajaran_id = mp.id
                      LEFT JOIN jurnal_guru jg ON jg.mapel_id = jp.mata_pelajaran_id AND jg.kelas_id = jp.kelas_id AND jg.tanggal = ?
                      WHERE jp.kelas_id = ? AND jp.hari = ? AND jp.tahun_ajaran_id = ?
                      GROUP BY jp.mata_pelajaran_id, mp.nama_mapel, mp.kode_mapel
                      
                      UNION
                      
                      SELECT jg.mapel_id, mp.nama_mapel, mp.kode_mapel, 
                             MIN(TIME(jg.created_at)) as jam_mulai,
                             MAX(TIME(jg.created_at)) as jam_selesai,
                             MIN(jg.created_at) as waktu_isi
                      FROM jurnal_guru jg 
                      JOIN mata_pelajaran mp ON jg.mapel_id = mp.id 
                      LEFT JOIN jadwal_pelajaran jp ON jp.mata_pelajaran_id = jg.mapel_id AND jp.kelas_id = jg.kelas_id AND jp.hari = ? AND jp.tahun_ajaran_id = ?
                      WHERE jg.kelas_id = ? AND jg.tanggal = ? AND jp.id IS NULL
                      GROUP BY jg.mapel_id, mp.nama_mapel, mp.kode_mapel 
                      
                      ORDER BY jam_mulai ASC";
        $stmtJadwal = $db_siakad->prepare($sqlJadwal);
        $stmtJadwal->execute([$tanggal, $kelas_id, $hari_indo, $active_year_id, $hari_indo, $active_year_id, $kelas_id, $tanggal]);
        $jadwal = $stmtJadwal->fetchAll();

        // Ambil Siswa di kelas tersebut
        $where = "WHERE s.status IN ('Aktif', 'Alumni') AND (rks.id IS NOT NULL OR s.tahun_ajaran = '$active_year_name')";
        $where .= " AND COALESCE(rks.kelas_id, s.kelas_id) = " . intval($kelas_id);

        $sqlSiswa = "SELECT s.id, s.user_id, s.nama, s.nis 
                     FROM aula_db.siswa s 
                     LEFT JOIN aula_db.riwayat_kelas_siswa rks ON s.id = rks.siswa_id 
                         AND rks.tahun_ajaran_id IN (
                             SELECT id FROM aula_db.tahun_ajaran WHERE name = '$active_year_name'
                         )
                     $where
                     ORDER BY s.nama ASC";
        $siswaList = $db_core->query($sqlSiswa)->fetchAll();

        $rekap = [];
        foreach ($siswaList as $s) {
            $timeline = [];
            
            // 1. Gerbang Masuk
            $stmtPresensi = $db_core->prepare("SELECT jam_masuk, jam_pulang, status FROM presensi WHERE user_id = ? AND tanggal = ?");
            $stmtPresensi->execute([$s['user_id'], $tanggal]);
            $presensi = $stmtPresensi->fetch();
            
            $timeline['gate_masuk'] = $presensi && $presensi['jam_masuk'] ? $presensi['jam_masuk'] : '-';
            
            // 2. Mapel
            $timeline['mapels'] = [];
            foreach ($jadwal as $j) {
                $stmtMapel = $db_siakad->prepare("SELECT status FROM absensi_permapel WHERE siswa_id = ? AND mapel_id = ? AND tanggal = ?");
                $stmtMapel->execute([$s['id'], $j['mapel_id'], $tanggal]);
                $absenMapel = $stmtMapel->fetch();
                
                if ($absenMapel && !empty($absenMapel['status'])) {
                    $timeline['mapels'][] = $absenMapel['status'];
                } else {
                    if (empty($j['waktu_isi'])) {
                        // Guru belum mengisi jurnal
                        $timeline['mapels'][] = '-';
                    } else {
                        // Fallback: Jika jurnal mapel diisi oleh guru, namun absensi_permapel siswa ini belum/tidak tercatat
                        $stmtPusatCek = $db_siakad->prepare("SELECT status FROM absensi_siswa WHERE siswa_id = ? AND tanggal = ?");
                        $stmtPusatCek->execute([$s['id'], $tanggal]);
                        $pusatCek = $stmtPusatCek->fetch();
                        
                        if ($pusatCek && !empty($pusatCek['status'])) {
                            $timeline['mapels'][] = $pusatCek['status'];
                        } else {
                            $timeline['mapels'][] = 'Hadir';
                        }
                    }
                }
            }
            
            // 3. Sholat
            $stmtSholat = $db_core->prepare("SELECT status, jam_scan FROM absensi_sholat WHERE siswa_id = ? AND tanggal = ?");
            $stmtSholat->execute([$s['id'], $tanggal]);
            $sholat = $stmtSholat->fetch();
            $timeline['sholat'] = $sholat ? 'Hadir ('.$sholat['jam_scan'].')' : '-';
            
            // 4. Gerbang Pulang
            $timeline['gate_pulang'] = $presensi && $presensi['jam_pulang'] ? $presensi['jam_pulang'] : '-';
            
            // 5. Status Akhir Pusat
            $stmtPusat = $db_siakad->prepare("SELECT status FROM absensi_siswa WHERE siswa_id = ? AND tanggal = ?");
            $stmtPusat->execute([$s['id'], $tanggal]);
            $pusat = $stmtPusat->fetch();
            $status_akhir = $pusat ? $pusat['status'] : '-';

            // Cek apakah hari ini sudah lewat jam pulang (asumsi jam 15:00 batasnya)
            $isPastDate = (strtotime($tanggal) < strtotime(date('Y-m-d')));
            $isAfterSchool = ($tanggal == date('Y-m-d') && date('H:i') >= '15:00');
            $isPastPulang = ($isPastDate || $isAfterSchool);

            // Override logika: Jika tidak Sakit/Izin/Alpa mutlak, cek kelengkapan
            if (!in_array($status_akhir, ['Sakit', 'Izin', 'S', 'I', 'Alpa', 'Alpha', 'A'])) {
                $isBolos = false;
                $isAlpa = false;
                
                $adaMapelHadir = false;
                $adaMapelAlpa = false;
                $adaMapelBolos = false;
                
                foreach ($timeline['mapels'] as $m) {
                    if (in_array($m, ['Hadir', 'H', 'Izin', 'I', 'Sakit', 'S'])) {
                        $adaMapelHadir = true;
                    }
                    if (in_array($m, ['Alpa', 'A', 'Alpha'])) {
                        $adaMapelAlpa = true;
                    }
                    if (in_array($m, ['Bolos', 'B'])) {
                        $adaMapelBolos = true;
                    }
                }
                
                if ($adaMapelHadir) {
                    if ($timeline['gate_masuk'] == '-') {
                        $isBolos = true; // masuk gerbang belum scan, tapi mapel hadir = Bolos
                    } elseif ($adaMapelAlpa) {
                        $isBolos = true; // masuk gerbang sudah, ada mapel alpha = Bolos
                    } elseif ($timeline['gate_pulang'] == '-' && $isPastPulang) {
                        $isBolos = true; // masuk gerbang sudah, mapel lengkap, belum scan pulang & lewat jam 15 = Bolos
                    }
                } else {
                    // tidak ada mapel hadir sama sekali
                    if ($adaMapelAlpa) {
                        $isAlpa = true;
                        if ($timeline['gate_masuk'] != '-') {
                            $isBolos = true; // scan gerbang sudah, tapi alpha semua mapel = Bolos (kabur)
                            $isAlpa = false;
                        }
                    }
                }
                
                if ($isBolos) {
                    $status_akhir = 'Bolos';
                } elseif ($isAlpa) {
                    $status_akhir = 'Alpa';
                } else {
                    // Jika tidak bolos dan tidak alpa (dan bukan izin/sakit)
                    // Set Hadir jika memang ada mapel hadir atau sudah scan pulang
                    if ($adaMapelHadir || ($timeline['gate_masuk'] != '-' && $timeline['gate_pulang'] != '-')) {
                        $status_akhir = 'Hadir';
                    } else if (empty($status_akhir)) {
                        $status_akhir = '-';
                    }
                }
            } else {
                // Mutlak Izin/Sakit/Alpa dari pusat, biarkan saja
                // Tapi kalau Alpha murni dan ada absen masuk gerbang -> Bolos
                if (in_array($status_akhir, ['Alpa', 'Alpha', 'A']) && $timeline['gate_masuk'] != '-') {
                    $status_akhir = 'Bolos';
                }
            }

            $timeline['status_akhir'] = $status_akhir;

            $s['timeline'] = $timeline;
            $rekap[] = $s;
        }

        $title = "Rekap Detail Absensi";
        $initial = substr($_SESSION['nama'], 0, 1);
        $nama = $_SESSION['nama'];

        if (isset($_GET['cetak']) && $_GET['cetak'] == 1) {
            include __DIR__ . '/../../resources/views/admin/absen_v2/cetak_rekap_detail.php';
            exit;
        }

        ob_start();
        include __DIR__ . '/../../resources/views/admin/absen_v2/rekap_detail.php';
        $content = ob_get_clean();
        include __DIR__ . '/../../resources/views/siakad/layout.php';
    }

    public static function getKalenderHolidaysMap($db_siakad, $startDate, $endDate) {
        $holidayMap = [];

        // 1. Ambil dari kalender_pendidikan (aula_siakad_db)
        try {
            $stmt = $db_siakad->query("SELECT tanggal_mulai, tanggal_selesai, keterangan, jenis 
                FROM kalender_pendidikan 
                WHERE (COALESCE(NULLIF(tanggal_selesai, ''), tanggal_mulai) >= '$startDate')
                  AND tanggal_mulai <= '$endDate'
                ORDER BY tanggal_mulai ASC");
            if ($stmt) {
                $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($rows as $r) {
                    $cur = strtotime($r['tanggal_mulai']);
                    $end = (!empty($r['tanggal_selesai']) && $r['tanggal_selesai'] !== '0000-00-00') ? strtotime($r['tanggal_selesai']) : $cur;
                    if ($end < $cur) { $end = $cur; }

                    $isHoliday = ($r['jenis'] === 'libur' 
                        || $r['jenis'] === 'kegiatan_bebas_jurnal'
                        || stripos($r['keterangan'], 'libur') !== false 
                        || stripos($r['keterangan'], 'cuti') !== false
                        || stripos($r['keterangan'], 'hari raya') !== false
                        || stripos($r['keterangan'], 'peringatan') !== false
                        || stripos($r['keterangan'], 'kegiatan') !== false
                        || stripos($r['keterangan'], 'hut') !== false);

                    if ($isHoliday) {
                        $label = trim(strtoupper($r['keterangan']));
                        $safety = 0;
                        while ($cur <= $end && $safety++ < 90) {
                            $dStr = date('Y-m-d', $cur);
                            if ($dStr >= $startDate && $dStr <= $endDate) {
                                if (!isset($holidayMap[$dStr]) || $r['jenis'] === 'libur') {
                                    $holidayMap[$dStr] = [
                                        'type' => 'libur',
                                        'label' => $label ?: 'HARI LIBUR'
                                    ];
                                }
                            }
                            $cur = strtotime('+1 day', $cur);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {}

        // 1b. Ambil juga dari kalender_akademik (aula_siakad_db) yang dipakai menu Kalender Pendidikan SIAKAD
        try {
            $stmtKa = $db_siakad->query("SELECT tanggal_mulai, tanggal_selesai, keterangan, tipe
                FROM kalender_akademik
                WHERE (COALESCE(NULLIF(tanggal_selesai, ''), tanggal_mulai) >= '$startDate')
                  AND tanggal_mulai <= '$endDate'
                ORDER BY tanggal_mulai ASC");
            if ($stmtKa) {
                foreach ($stmtKa->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                    $tipe = strtolower(trim((string)($r['tipe'] ?? '')));
                    $ket  = (string)($r['keterangan'] ?? '');
                    $isHoliday = ($tipe === 'libur' || stripos($ket, 'libur') !== false || stripos($ket, 'cuti') !== false);
                    if (!$isHoliday) continue;

                    $cur = strtotime($r['tanggal_mulai']);
                    $end = (!empty($r['tanggal_selesai']) && $r['tanggal_selesai'] !== '0000-00-00') ? strtotime($r['tanggal_selesai']) : $cur;
                    if ($end < $cur) { $end = $cur; }

                    $label = trim(strtoupper($ket)) ?: 'HARI LIBUR';
                    $safety = 0;
                    while ($cur <= $end && $safety++ < 120) {
                        $dStr = date('Y-m-d', $cur);
                        if ($dStr >= $startDate && $dStr <= $endDate) {
                            if (!isset($holidayMap[$dStr]) || $tipe === 'libur') {
                                $holidayMap[$dStr] = [
                                    'type'  => 'libur',
                                    'label' => $label
                                ];
                            }
                        }
                        $cur = strtotime('+1 day', $cur);
                    }
                }
            }
        } catch (\Throwable $e) {}

        // 2. Set HARI MINGGU & pastikan 17 Agustus otomatis ada jika di bulan Agustus
        $cur = strtotime($startDate);
        $end = strtotime($endDate);
        while ($cur <= $end) {
            $dStr = date('Y-m-d', $cur);
            $w = date('w', $cur);
            $m_d = date('m-d', $cur);

            if ($m_d === '08-17' && !isset($holidayMap[$dStr])) {
                $holidayMap[$dStr] = [
                    'type' => 'libur',
                    'label' => 'HUT KEMERDEKAAN RI'
                ];
            }

            if ($w == 0) {
                $existing = $holidayMap[$dStr]['label'] ?? '';
                $holidayMap[$dStr] = [
                    'type' => 'minggu',
                    'label' => 'HARI MINGGU' . (!empty($existing) && $existing !== 'HARI MINGGU' ? " ({$existing})" : '')
                ];
            }
            $cur = strtotime('+1 day', $cur);
        }

        return $holidayMap;
    }

    public static function autoGenerateAlpaSiswa($start_date, $end_date) {
        $db_core = Database::connect('core');
        $db_siakad = Database::connect('siakad');
        
        $start = new \DateTime($start_date);
        $end = new \DateTime($end_date);
        $end->modify('+1 day'); // include end date
        
        $period = new \DatePeriod($start, new \DateInterval('P1D'), $end);
        
        // Ambil semua siswa aktif
        $stmt_siswa = $db_core->prepare("SELECT id, kelas_id FROM siswa WHERE status = 'Aktif'");
        $stmt_siswa->execute();
        $siswa_aktif = $stmt_siswa->fetchAll(\PDO::FETCH_ASSOC);
        
        if (empty($siswa_aktif)) return;
        
        $holidayMap = self::getKalenderHolidaysMap($db_siakad, $start_date, $end_date);
        $today_obj = new \DateTime(date('Y-m-d'));
        
        foreach ($period as $date) {
            $dt_str = $date->format('Y-m-d');
            
            if ($date > $today_obj) continue;
            
            // Skip hari Minggu (0) & hari libur kalender
            if ($date->format('w') == 0 || isset($holidayMap[$dt_str])) continue;
            
            // Ambil id siswa yang sudah ada absennya di tanggal ini
            $stmt_absen = $db_siakad->prepare("SELECT siswa_id FROM absensi_siswa WHERE tanggal = ?");
            $stmt_absen->execute([$dt_str]);
            $sudah_absen = $stmt_absen->fetchAll(\PDO::FETCH_COLUMN);
            
            $belum_absen = [];
            foreach ($siswa_aktif as $siswa) {
                if (!in_array($siswa['id'], $sudah_absen)) {
                    $belum_absen[] = $siswa;
                }
            }
            
            if (!empty($belum_absen)) {
                $values = [];
                $params = [];
                foreach ($belum_absen as $siswa) {
                    $values[] = "(?, ?, ?, 'Alpa', NOW())";
                    $params[] = $siswa['id'];
                    $params[] = $siswa['kelas_id'] ?? 0;
                    $params[] = $dt_str;
                }
                
                // Chunk the inserts to avoid too many placeholders limit (65535 in some MySQL versions)
                $chunked_values = array_chunk($values, 1000);
                $chunked_params = array_chunk($params, 3000); // 3 params per value
                
                foreach ($chunked_values as $index => $chunk) {
                    $sql = "INSERT INTO absensi_siswa (siswa_id, kelas_id, tanggal, status, created_at) VALUES " . implode(", ", $chunk) . " ON DUPLICATE KEY UPDATE id=id";
                    $stmt_insert = $db_siakad->prepare($sql);
                    $stmt_insert->execute($chunked_params[$index]);
                }
            }
        }
    }

    /**
     * Hitung peringkat kehadiran siswa (persentase tertinggi -> rata-rata jam masuk terpagi)
     * menggunakan kalender hari efektif sekolah (Minggu & libur kalender dikecualikan).
     */
    private static function computeAttendanceRanking($db_core, $db_siakad, $start_date, $end_date, $kelas_id = '') {
        $active_year = \App\Core\AcademicYear::current();
        $active_year_name = $active_year ? $active_year['name'] : date('Y') . '/' . (date('Y') + 1);

        $kelasList = $db_core->query("SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas ASC")->fetchAll(\PDO::FETCH_ASSOC);

        $where = "WHERE s.status IN ('Aktif', 'Alumni') AND (rks.id IS NOT NULL OR s.tahun_ajaran = '$active_year_name')";
        if (!empty($kelas_id)) {
            $where .= " AND COALESCE(rks.kelas_id, s.kelas_id) = " . intval($kelas_id);
        }

        $sqlSiswa = "SELECT s.id, s.nama, s.nis, s.user_id,
                            COALESCE(rks.kelas_id, s.kelas_id) as kelas_id,
                            COALESCE(k_hist.nama_kelas, k.nama_kelas) as nama_kelas
                     FROM aula_db.siswa s
                     LEFT JOIN aula_db.riwayat_kelas_siswa rks ON s.id = rks.siswa_id
                         AND rks.tahun_ajaran_id IN (
                             SELECT id FROM aula_db.tahun_ajaran WHERE name = '$active_year_name'
                         )
                     LEFT JOIN aula_db.kelas k ON s.kelas_id = k.id
                     LEFT JOIN aula_db.kelas k_hist ON rks.kelas_id = k_hist.id
                     $where
                     ORDER BY s.nama ASC";
        $siswaList = $db_core->query($sqlSiswa)->fetchAll(\PDO::FETCH_ASSOC);

        $today = date('Y-m-d');
        $effectiveEnd = ($end_date > $today) ? $today : $end_date;
        $holidayMap = self::getKalenderHolidaysMap($db_siakad, $start_date, $effectiveEnd);

        $effectiveDates = [];
        $cur = strtotime($start_date);
        $endTs = strtotime($effectiveEnd);
        while ($cur <= $endTs) {
            $dt = date('Y-m-d', $cur);
            if (!isset($holidayMap[$dt])) {
                $effectiveDates[] = $dt;
            }
            $cur = strtotime('+1 day', $cur);
        }
        $totalEffective = count($effectiveDates);
        $effectiveSet = array_flip($effectiveDates);

        // Ambil seluruh absensi_siswa pada rentang sekaligus agar cepat
        $absenBySiswa = [];
        if ($totalEffective > 0) {
            $stAll = $db_siakad->prepare("SELECT siswa_id, tanggal, status FROM absensi_siswa WHERE tanggal >= ? AND tanggal <= ?");
            $stAll->execute([$start_date, $effectiveEnd]);
            foreach ($stAll->fetchAll(\PDO::FETCH_ASSOC) as $ar) {
                if (isset($effectiveSet[$ar['tanggal']])) {
                    $absenBySiswa[(int)$ar['siswa_id']][$ar['tanggal']] = $ar['status'];
                }
            }
        }

        // Ambil rata-rata jam masuk dari presensi sekaligus
        $avgMasukByUser = [];
        try {
            $stAvg = $db_core->prepare("
                SELECT user_id, SEC_TO_TIME(AVG(TIME_TO_SEC(jam_masuk))) as avg_masuk
                FROM presensi
                WHERE tanggal >= ? AND tanggal <= ? AND jam_masuk IS NOT NULL
                GROUP BY user_id
            ");
            $stAvg->execute([$start_date, $effectiveEnd]);
            foreach ($stAvg->fetchAll(\PDO::FETCH_ASSOC) as $av) {
                if (!empty($av['avg_masuk'])) {
                    $avgMasukByUser[(int)$av['user_id']] = substr($av['avg_masuk'], 0, 8);
                }
            }
        } catch (\Throwable $e) {}

        $ranked = [];
        foreach ($siswaList as $s) {
            $sid = (int)$s['id'];
            $uid = (int)($s['user_id'] ?? 0);
            $h = 0; $sk = 0; $iz = 0; $al = 0; $bl = 0;
            foreach ($effectiveDates as $dt) {
                $st = $absenBySiswa[$sid][$dt] ?? 'Alpa';
                if ($st === 'Hadir' || $st === 'Terlambat') $h++;
                elseif ($st === 'Sakit') $sk++;
                elseif ($st === 'Izin') $iz++;
                elseif ($st === 'Bolos') $bl++;
                else $al++;
            }
            $pct = ($totalEffective > 0) ? round(($h / $totalEffective) * 100, 1) : 0.0;
            $s['hadir'] = $h;
            $s['sakit'] = $sk;
            $s['izin']  = $iz;
            $s['alpa']  = $al;
            $s['bolos'] = $bl;
            $s['total_efektif'] = $totalEffective;
            $s['persentase']    = $pct;
            $s['avg_jam_masuk'] = $avgMasukByUser[$uid] ?? '23:59:59';
            $ranked[] = $s;
        }

        usort($ranked, function($a, $b) {
            if ($b['persentase'] !== $a['persentase']) {
                return ($b['persentase'] <=> $a['persentase']);
            }
            if ($b['hadir'] !== $a['hadir']) {
                return ($b['hadir'] <=> $a['hadir']);
            }
            $cmpJam = strcmp($a['avg_jam_masuk'], $b['avg_jam_masuk']);
            if ($cmpJam !== 0) return $cmpJam;
            return strcmp($a['nama'], $b['nama']);
        });

        return [$ranked, $kelasList, $totalEffective, $active_year_name];
    }

    private static function getPiagamTtdConfig() {
        $cfgFile = __DIR__ . '/../../storage/piagam_ttd_config.json';
        $defaults = [
            'show_ttd' => 1,
            'file'     => 'ttd_kepala.png',
            'height'   => 94,
            'offset_x' => 9,
            'offset_y' => 5,
            'nomor'    => '..../MA-MH/PK/' . date('m/Y'),
            'tanggal'  => date('Y-m-d'),
        ];
        if (file_exists($cfgFile)) {
            $raw = json_decode(file_get_contents($cfgFile), true);
            if (is_array($raw)) {
                return array_merge($defaults, $raw);
            }
        }
        return $defaults;
    }

    public static function simpanPiagamTtd() {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 99])) {
            redirect('/login');
            exit;
        }
        $cfg = self::getPiagamTtdConfig();
        $cfg['show_ttd'] = isset($_POST['show_ttd']) ? 1 : 0;
        $cfg['height']   = max(25, min(160, (int)($_POST['height'] ?? 68)));
        $cfg['offset_x'] = max(-100, min(100, (int)($_POST['offset_x'] ?? 0)));
        $cfg['offset_y'] = max(-80, min(80, (int)($_POST['offset_y'] ?? -8)));
        if (!empty($_POST['nomor'])) {
            $cfg['nomor'] = trim((string)$_POST['nomor']);
        }
        if (!empty($_POST['tanggal'])) {
            $cfg['tanggal'] = trim((string)$_POST['tanggal']);
        }

        if (!empty($_FILES['ttd_file']['tmp_name']) && is_uploaded_file($_FILES['ttd_file']['tmp_name'])) {
            $ext = strtolower(pathinfo($_FILES['ttd_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                $destName = 'ttd_kepala.' . $ext;
                $destPath1 = __DIR__ . '/../../uploads/' . $destName;
                $destPath2 = __DIR__ . '/../../public/uploads/' . $destName;
                if (move_uploaded_file($_FILES['ttd_file']['tmp_name'], $destPath1)) {
                    @copy($destPath1, $destPath2);
                    $cfg['file'] = $destName;
                }
            }
        }

        $cfgDir = __DIR__ . '/../../storage';
        if (!is_dir($cfgDir)) @mkdir($cfgDir, 0777, true);
        file_put_contents($cfgDir . '/piagam_ttd_config.json', json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        if (!empty($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'ok', 'config' => $cfg]);
            exit;
        }

        $ret = $_POST['return_url'] ?? '/admin/absen_v2/piagam';
        redirect($ret);
    }

    public static function piagam() {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 99])) {
            redirect('/login');
            exit;
        }

        $db_core   = Database::connect('core');
        $db_siakad = Database::connect('siakad');

        $mode     = ($_GET['mode'] ?? 'bulanan') === 'semester' ? 'semester' : 'bulanan';
        $bulan    = (int)($_GET['bulan'] ?? date('n'));
        $tahun    = (int)($_GET['tahun'] ?? date('Y'));
        $semester = (int)($_GET['semester'] ?? 1);
        $kelas_id = $_GET['kelas_id'] ?? '';

        $active_year = \App\Core\AcademicYear::current();
        $ta_name = $active_year ? $active_year['name'] : date('Y') . '/' . (date('Y') + 1);
        $partsTa = explode('/', $ta_name);
        $yStart  = (int)($partsTa[0] ?? date('Y'));
        $yEnd    = (int)($partsTa[1] ?? ($yStart + 1));

        $namaBulan = [
            1=>'Januari', 2=>'Februari', 3=>'Maret', 4=>'April', 5=>'Mei', 6=>'Juni',
            7=>'Juli', 8=>'Agustus', 9=>'September', 10=>'Oktober', 11=>'November', 12=>'Desember'
        ];

        if ($mode === 'semester') {
            if ($semester === 1) {
                $start_date = sprintf('%04d-07-01', $yStart);
                $end_date   = sprintf('%04d-12-31', $yStart);
                $periodeLabel = "Semester Ganjil (Juli – Desember {$yStart}) • TA {$ta_name}";
            } else {
                $start_date = sprintf('%04d-01-01', $yEnd);
                $end_date   = sprintf('%04d-06-30', $yEnd);
                $periodeLabel = "Semester Genap (Januari – Juni {$yEnd}) • TA {$ta_name}";
            }
        } else {
            $start_date   = sprintf('%04d-%02d-01', $tahun, $bulan);
            $end_date     = date('Y-m-t', strtotime($start_date));
            $periodeLabel = 'Bulan ' . ($namaBulan[$bulan] ?? $bulan) . ' ' . $tahun;
        }

        list($ranked, $kelasList, $totalEffective) = self::computeAttendanceRanking($db_core, $db_siakad, $start_date, $end_date, $kelas_id);
        $top3  = array_slice($ranked, 0, 3);
        $top10 = array_slice($ranked, 0, 10);
        $ttdConfig = self::getPiagamTtdConfig();
        $institusi = $db_core->query("SELECT * FROM institusi LIMIT 1")->fetch(\PDO::FETCH_ASSOC) ?: [];

        $title   = 'Piagam Penghargaan Kehadiran Siswa';
        $initial = substr($_SESSION['nama'], 0, 1);
        $nama    = $_SESSION['nama'];

        ob_start();
        include __DIR__ . '/../../resources/views/admin/absen_v2/piagam.php';
        $content = ob_get_clean();
        include __DIR__ . '/../../resources/views/siakad/layout.php';
    }

    public static function cetakPiagam() {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_id'], [1, 99])) {
            redirect('/login');
            exit;
        }

        $db_core   = Database::connect('core');
        $db_siakad = Database::connect('siakad');

        $mode     = ($_GET['mode'] ?? 'bulanan') === 'semester' ? 'semester' : 'bulanan';
        $bulan    = (int)($_GET['bulan'] ?? date('n'));
        $tahun    = (int)($_GET['tahun'] ?? date('Y'));
        $semester = (int)($_GET['semester'] ?? 1);
        $kelas_id = $_GET['kelas_id'] ?? '';
        $ttdConfig = self::getPiagamTtdConfig();
        $rankPick  = (int)($_GET['rank'] ?? 0); // 0 = cetak semua Juara 1-3, 1..N = cetak peringkat tertentu
        $nomorBase = trim($_GET['nomor'] ?? $ttdConfig['nomor']);
        $tglCetak  = !empty($_GET['tanggal']) ? $_GET['tanggal'] : ($ttdConfig['tanggal'] ?? date('Y-m-d'));

        $active_year = \App\Core\AcademicYear::current();
        $ta_name = $active_year ? $active_year['name'] : date('Y') . '/' . (date('Y') + 1);
        $partsTa = explode('/', $ta_name);
        $yStart  = (int)($partsTa[0] ?? date('Y'));
        $yEnd    = (int)($partsTa[1] ?? ($yStart + 1));

        $namaBulan = [
            1=>'Januari', 2=>'Februari', 3=>'Maret', 4=>'April', 5=>'Mei', 6=>'Juni',
            7=>'Juli', 8=>'Agustus', 9=>'September', 10=>'Oktober', 11=>'November', 12=>'Desember'
        ];

        if ($mode === 'semester') {
            if ($semester === 1) {
                $start_date = sprintf('%04d-07-01', $yStart);
                $end_date   = sprintf('%04d-12-31', $yStart);
                $kategoriLabel = "FINAL SEMESTER GANJIL";
                $periodeText   = "Semester Ganjil Tahun Ajaran {$ta_name} (Juli – Desember {$yStart})";
            } else {
                $start_date = sprintf('%04d-01-01', $yEnd);
                $end_date   = sprintf('%04d-06-30', $yEnd);
                $kategoriLabel = "FINAL SEMESTER GENAP";
                $periodeText   = "Semester Genap Tahun Ajaran {$ta_name} (Januari – Juni {$yEnd})";
            }
        } else {
            $start_date    = sprintf('%04d-%02d-01', $tahun, $bulan);
            $end_date      = date('Y-m-t', strtotime($start_date));
            $kategoriLabel = "BULANAN";
            $periodeText   = "Bulan " . ($namaBulan[$bulan] ?? $bulan) . " {$tahun} (TA {$ta_name})";
        }

        list($ranked, $kelasList, $totalEffective) = self::computeAttendanceRanking($db_core, $db_siakad, $start_date, $end_date, $kelas_id);

        $winners = [];
        if ($rankPick > 0 && isset($ranked[$rankPick - 1])) {
            $item = $ranked[$rankPick - 1];
            $item['juara'] = $rankPick;
            $winners[] = $item;
        } else {
            for ($i = 0; $i < 3; $i++) {
                if (isset($ranked[$i])) {
                    $item = $ranked[$i];
                    $item['juara'] = $i + 1;
                    $winners[] = $item;
                }
            }
        }

        $institusi = $db_core->query("SELECT * FROM institusi LIMIT 1")->fetch(\PDO::FETCH_ASSOC) ?: [];
        $kop       = $db_core->query("SELECT * FROM pengaturan_kop_surat LIMIT 1")->fetch(\PDO::FETCH_ASSOC) ?: [];

        include __DIR__ . '/../../resources/views/admin/absen_v2/cetak_piagam.php';
        exit;
    }
}
