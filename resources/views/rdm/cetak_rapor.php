<?php
$semText = ((int)$ctx['sem'] === 1) ? '1 (Ganjil)' : '2 (Genap)';
$namaMadrasah = $kop['nama_madrasah'] ?? ($ctx['institusi']['nama'] ?? 'MA MIFTAHUL HUDA');
$namaYayasan  = $kop['nama_yayasan'] ?? 'YAYASAN PENDIDIKAN MIFTAHUL HUDA';
$alamatKop    = $kop['alamat_jalan'] ?? ($ctx['institusi']['alamat'] ?? '');
$tglCetak     = !empty($walas['tanggal_rapor']) ? date('d F Y', strtotime($walas['tanggal_rapor'])) : date('d F Y');
$kepalaNama   = $ctx['institusi']['nama_kepala'] ?? 'Kepala Madrasah';
$kepalaNip    = $ctx['institusi']['nip_kepala'] ?? '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rapor Madrasah - <?php echo htmlspecialchars($siswa['nama']); ?></title>
    <link rel="icon" type="image/png" href="<?php echo \App\Core\Branding::getInstitusiFavicon(); ?>?v=<?php echo time(); ?>">
    <style>
        body { font-family: 'Times New Roman', serif; color:#111; margin:0; padding:20px; background:#f1f5f9; }
        .page { max-width: 210mm; margin: 0 auto; background:#fff; padding: 18mm 16mm; box-shadow: 0 4px 18px rgba(0,0,0,0.08); }
        .kop { display:flex; align-items:center; justify-content:center; gap:14px; border-bottom: 3px double #000; padding-bottom:10px; margin-bottom:14px; text-align:center; }
        .kop img { width:64px; height:64px; object-fit:contain; }
        h2, h3 { margin:0; }
        .meta-grid { display:grid; grid-template-columns: 1fr 1fr; gap:6px 20px; font-size:13px; margin-bottom:14px; }
        table { width:100%; border-collapse:collapse; font-size:12px; margin-bottom:14px; }
        th, td { border:1px solid #000; padding:6px 8px; vertical-align:top; }
        th { background:#f1f5f9; text-align:center; font-weight:bold; }
        .ttd { display:grid; grid-template-columns: 1fr 1fr 1fr; text-align:center; font-size:12px; margin-top:26px; }
        .no-print { text-align:center; margin-bottom:14px; }
        .btn-print { background:#0284c7; color:#fff; border:none; padding:10px 20px; border-radius:8px; font-weight:bold; cursor:pointer; font-family:sans-serif; }
        @media print {
            body { background:#fff; padding:0; }
            .page { box-shadow:none; padding: 10mm; }
            .no-print { display:none; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">Cetak Rapor / Simpan PDF</button>
    </div>

    <div class="page">
        <div class="kop">
            <?php if (!empty($ctx['institusi']['logo'])): ?>
                <img src="<?php echo base_url('public/uploads/' . $ctx['institusi']['logo']); ?>" alt="Logo">
            <?php endif; ?>
            <div>
                <div style="font-size:13px; font-weight:bold;"><?php echo htmlspecialchars($namaYayasan); ?></div>
                <div style="font-size:17px; font-weight:bold;"><?php echo htmlspecialchars($namaMadrasah); ?></div>
                <div style="font-size:11px;"><?php echo htmlspecialchars($alamatKop); ?></div>
            </div>
        </div>

        <div style="text-align:center; font-weight:bold; font-size:14px; margin-bottom:14px;">
            LAPORAN HASIL BELAJAR (RAPOR MADRASAH)
        </div>

        <div class="meta-grid">
            <div>
                <div>Nama Peserta Didik : <strong><?php echo htmlspecialchars($siswa['nama']); ?></strong></div>
                <div>NIS / NISN : <?php echo htmlspecialchars(($siswa['nis'] ?? '-') . ' / ' . ($siswa['nisn'] ?? '-')); ?></div>
                <div>Kelas : <?php echo htmlspecialchars($kelas['nama_kelas']); ?></div>
            </div>
            <div>
                <div>Madrasah : <?php echo htmlspecialchars($namaMadrasah); ?></div>
                <div>Tahun Ajaran : <?php echo htmlspecialchars($ctx['ta_name']); ?></div>
                <div>Semester : <?php echo $semText; ?></div>
            </div>
        </div>

        <div style="font-weight:bold; font-size:13px; margin-bottom:6px;">A. SIKAP SPIRITUAL DAN SOSIAL</div>
        <table>
            <thead>
                <tr>
                    <th style="width:140px;">Aspek</th>
                    <th style="width:110px;">Predikat</th>
                    <th>Deskripsi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Sikap Spiritual</strong></td>
                    <td style="text-align:center;"><?php echo htmlspecialchars($walas['sikap_spiritual'] ?? 'Baik'); ?></td>
                    <td><?php echo htmlspecialchars($walas['deskripsi_spiritual'] ?? 'Selalu bersyukur dan menjalankan ibadah dengan baik.'); ?></td>
                </tr>
                <tr>
                    <td><strong>Sikap Sosial</strong></td>
                    <td style="text-align:center;"><?php echo htmlspecialchars($walas['sikap_sosial'] ?? 'Baik'); ?></td>
                    <td><?php echo htmlspecialchars($walas['deskripsi_sosial'] ?? 'Menunjukkan sikap jujur, disiplin, dan santun dalam pergaulan.'); ?></td>
                </tr>
            </tbody>
        </table>

        <div style="font-weight:bold; font-size:13px; margin-bottom:6px;">B. PENGETAHUAN DAN KETERAMPILAN</div>
        <table>
            <thead>
                <tr>
                    <th style="width:32px;">No</th>
                    <th>Mata Pelajaran</th>
                    <th style="width:45px;">KKM</th>
                    <th style="width:55px;">Nilai</th>
                    <th style="width:45px;">Pred</th>
                    <th style="width:55px;">Ket</th>
                    <th>Deskripsi Capaian Kompetensi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($nilaiList)): ?>
                <tr><td colspan="7" style="text-align:center;">Belum ada nilai rapor yang diinput.</td></tr>
                <?php else: foreach ($nilaiList as $idx => $n): ?>
                <tr>
                    <td style="text-align:center;"><?php echo $idx + 1; ?></td>
                    <td><?php echo htmlspecialchars($n['nama_mapel']); ?></td>
                    <td style="text-align:center;"><?php echo (int)$n['kkm']; ?></td>
                    <td style="text-align:center;"><strong><?php echo number_format((float)$n['nilai_akhir'], 0); ?></strong></td>
                    <td style="text-align:center;"><?php echo htmlspecialchars($n['predikat']); ?></td>
                    <td style="text-align:center;"><?php echo number_format((float)$n['nilai_keterampilan'], 0); ?></td>
                    <td><?php echo htmlspecialchars($n['deskripsi_pengetahuan']); ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>

        <div style="display:grid; grid-template-columns: 1.3fr 0.7fr; gap:14px;">
            <div>
                <div style="font-weight:bold; font-size:13px; margin-bottom:6px;">C. EKSTRAKURIKULER</div>
                <table>
                    <thead>
                        <tr><th>Kegiatan Ekstrakurikuler</th><th style="width:80px;">Predikat</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ekstraList)): ?>
                        <tr><td>-</td><td style="text-align:center;">-</td></tr>
                        <?php else: foreach ($ekstraList as $e): ?>
                        <tr><td><?php echo htmlspecialchars($e['nama_ekstra']); ?></td><td style="text-align:center;"><?php echo htmlspecialchars($e['predikat']); ?></td></tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <div>
                <div style="font-weight:bold; font-size:13px; margin-bottom:6px;">D. KETIDAKHADIRAN</div>
                <table>
                    <tr><td>Sakit</td><td style="width:70px; text-align:center;"><?php echo (int)($walas['sakit'] ?? 0); ?> hari</td></tr>
                    <tr><td>Izin</td><td style="text-align:center;"><?php echo (int)($walas['izin'] ?? 0); ?> hari</td></tr>
                    <tr><td>Tanpa Keterangan</td><td style="text-align:center;"><?php echo (int)($walas['alpa'] ?? 0); ?> hari</td></tr>
                </table>
            </div>
        </div>

        <div style="font-weight:bold; font-size:13px; margin-bottom:6px;">E. CATATAN WALI KELAS &amp; KEPUTUSAN</div>
        <table>
            <tr>
                <td>
                    <div><?php echo htmlspecialchars($walas['catatan_walas'] ?? 'Tingkatkan terus semangat belajar dan pertahankan akhlak mulia.'); ?></div>
                    <div style="margin-top:6px;"><strong>Keputusan:</strong> <?php echo htmlspecialchars($walas['status_kenaikan'] ?? 'Semester Berjalan'); ?></div>
                </td>
            </tr>
        </table>

        <div class="ttd">
            <div>
                Mengetahui,<br>Orang Tua / Wali
                <br><br><br><br>
                (....................................)
            </div>
            <div>
                <br>Wali Kelas
                <br><br><br><br>
                <strong><u><?php echo htmlspecialchars($waliNama); ?></u></strong><br>
                NIP. <?php echo htmlspecialchars($waliNip); ?>
            </div>
            <div>
                <?php echo htmlspecialchars($ctx['institusi']['kota'] ?? 'Madrasah'); ?>, <?php echo $tglCetak; ?><br>
                Kepala Madrasah
                <br><br><br><br>
                <strong><u><?php echo htmlspecialchars($kepalaNama); ?></u></strong><br>
                NIP. <?php echo htmlspecialchars($kepalaNip); ?>
            </div>
        </div>
    </div>
</body>
</html>
