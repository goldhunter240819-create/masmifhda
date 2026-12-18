<?php
$namaMadrasah = $kop['nama_madrasah'] ?? ($institusi['nama'] ?? 'MA MIFTAHUL HUDA MATHLA\'UL ANWAR');
$namaYayasan  = $kop['nama_yayasan'] ?? 'YAYASAN PONDOK PESANTREN MIFTAHUL HUDA';
$kota         = $institusi['kota'] ?? 'Lampung Barat';
$kepalaNama   = $institusi['nama_kepala'] ?? 'Kepala Madrasah';
$kepalaNip    = $institusi['nip_kepala'] ?? '-';
$tglIndo      = date('d F Y', strtotime($tglCetak));

// Resolve Logo Madrasah dengan fallback berlapis
$logoFile = !empty($kop['logo']) ? $kop['logo'] : ($institusi['logo'] ?? '');
$logoSrc  = \App\Core\Branding::getInstitusiFavicon();
if (!empty($logoFile)) {
    if (file_exists(__DIR__ . '/../../../../uploads/' . $logoFile)) {
        $logoSrc = base_url('uploads/' . $logoFile);
    } elseif (file_exists(__DIR__ . '/../../../../public/uploads/' . $logoFile)) {
        $logoSrc = base_url('public/uploads/' . $logoFile);
    }
}

// Resolve TTD Kepala Madrasah langsung sebagai base64 data URI agar anti-404 saat print/PDF
$ttdFile = $ttdConfig['file'] ?? 'ttd_kepala.png';
$ttdDataUri = '';
foreach ([__DIR__ . '/../../../../uploads/' . $ttdFile, __DIR__ . '/../../../../public/uploads/' . $ttdFile] as $cand) {
    if (file_exists($cand)) {
        $mime = mime_content_type($cand) ?: 'image/png';
        $ttdDataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($cand));
        break;
    }
}

$palettes = [
    1 => [
        'title'   => 'JUARA I (TERBAIK)',
        'medal'   => 'MEDALI EMAS',
        'primary' => '#b45309',
        'accent'  => '#d4af37',
        'grad'    => 'linear-gradient(135deg, #fef08a 0%, #d4af37 50%, #92400e 100%)',
        'soft'    => '#fffbeb',
    ],
    2 => [
        'title'   => 'JUARA II',
        'medal'   => 'MEDALI PERAK',
        'primary' => '#1e293b',
        'accent'  => '#64748b',
        'grad'    => 'linear-gradient(135deg, #94a3b8 0%, #475569 50%, #1e293b 100%)',
        'soft'    => '#f1f5f9',
    ],
    3 => [
        'title'   => 'JUARA III',
        'medal'   => 'MEDALI PERUNGGU',
        'primary' => '#7c2d12',
        'accent'  => '#cd7f32',
        'grad'    => 'linear-gradient(135deg, #fed7aa 0%, #cd7f32 50%, #7c2d12 100%)',
        'soft'    => '#fff7ed',
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Piagam Penghargaan - <?php echo htmlspecialchars($kategoriLabel); ?></title>
    <link rel="icon" type="image/png" href="<?php echo \App\Core\Branding::getInstitusiFavicon(); ?>?v=<?php echo time(); ?>">
    <style>
        @page { size: A4 landscape; margin: 0; }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            margin: 0;
            padding: 20px;
            background: #e2e8f0;
            font-family: 'Georgia', 'Times New Roman', serif;
            color: #1e293b;
        }
        .toolbar {
            text-align: center;
            margin-bottom: 18px;
            font-family: sans-serif;
        }
        .btn-print {
            background: linear-gradient(135deg, #0ea5e9, #0284c7);
            color: #fff;
            border: none;
            padding: 11px 26px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.35);
        }
        .cert-sheet {
            width: 297mm;
            height: 209mm;
            margin: 0 auto 24px auto;
            background: #ffffff;
            padding: 10mm;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.16);
            page-break-after: always;
            position: relative;
        }
        .cert-sheet:last-child { page-break-after: auto; }
        .frame-outer {
            width: 100%;
            height: 100%;
            border: 5px solid var(--accent);
            padding: 4mm;
            position: relative;
            background: radial-gradient(circle at center, #ffffff 60%, var(--soft) 100%);
        }
        .frame-inner {
            width: 100%;
            height: 100%;
            border: 2px solid var(--primary);
            outline: 1px dashed var(--accent);
            outline-offset: -5px;
            padding: 10mm 14mm 9mm 14mm;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: center;
        }
        .corner {
            position: absolute;
            width: 44px;
            height: 44px;
            fill: none;
            stroke: var(--accent);
            stroke-width: 2.5;
        }
        .c-tl { top: 8px; left: 8px; }
        .c-tr { top: 8px; right: 8px; transform: scaleX(-1); }
        .c-bl { bottom: 8px; left: 8px; transform: scaleY(-1); }
        .c-br { bottom: 8px; right: 8px; transform: scale(-1); }
        .kop-wrap {
            max-width: 780px;
            margin: 0 auto;
        }
        .header-kop {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            padding-bottom: 4px;
        }
        .header-kop img { width: 68px; height: 68px; object-fit: contain; flex-shrink: 0; }
        .kop-text { text-align: center; line-height: 1.25; }
        .yayasan { font-family: 'Times New Roman', serif; font-size: 13.5px; font-weight: 800; color: #0f172a; letter-spacing: 0.4px; text-transform: uppercase; }
        .madrasah { font-family: 'Arial Black', 'Segoe UI', sans-serif; font-size: 20px; font-weight: 900; color: #0f172a; letter-spacing: 0.6px; text-transform: uppercase; margin: 1px 0; }
        .kop-meta { font-family: sans-serif; font-size: 10px; font-weight: 800; color: #1e293b; letter-spacing: 0.2px; }
        .kop-alamat {
            border-top: 1.5px solid #0f172a;
            border-bottom: 1px solid #0f172a;
            padding: 2px 6px;
            margin-top: 3px;
            font-family: 'Times New Roman', serif;
            font-style: italic;
            font-size: 10.5px;
            color: #0f172a;
        }
        .kop-double-line {
            border-top: 3px solid #0f172a;
            margin-top: 2px;
        }
        .piagam-title {
            font-size: 32px;
            font-weight: bold;
            letter-spacing: 4px;
            color: var(--primary);
            margin: 10px 0 4px 0;
            text-transform: uppercase;
        }
        .piagam-sub {
            font-family: sans-serif;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 2px;
            color: #64748b;
            text-transform: uppercase;
        }
        .divider {
            width: 220px;
            height: 3px;
            margin: 8px auto 2px auto;
            background: var(--grad);
            border-radius: 3px;
        }
        .medal-pill {
            display: inline-block;
            padding: 7px 26px;
            border-radius: 999px;
            background: var(--grad);
            color: #ffffff;
            font-family: sans-serif;
            font-size: 13.5px;
            font-weight: 800;
            letter-spacing: 1.4px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.15);
            margin-bottom: 14px;
            text-shadow: 0 1px 2px rgba(0,0,0,0.35);
        }
        .student-name {
            font-size: 34px;
            font-weight: bold;
            color: #0f172a;
            margin: 8px 0 6px 0;
            border-bottom: 2px solid var(--accent);
            display: inline-block;
            padding: 0 28px 5px 28px;
        }
        .student-meta {
            font-family: sans-serif;
            font-size: 13.5px;
            color: #475569;
            margin-bottom: 14px;
        }
        .desc-body {
            font-size: 15px;
            line-height: 1.7;
            max-width: 780px;
            margin: 0 auto;
            color: #1e293b;
        }
        .stats-bar {
            display: inline-flex;
            gap: 18px;
            margin-top: 16px;
            padding: 8px 22px;
            border: 1px solid var(--accent);
            background: var(--soft);
            border-radius: 8px;
            font-family: sans-serif;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--primary);
        }
        .footer-ttd {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding: 0 28px;
            font-family: sans-serif;
            font-size: 12px;
        }
        .seal-box {
            width: 82px;
            height: 82px;
            border-radius: 50%;
            background: var(--grad);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 900;
            border: 3px double #fff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.18);
            text-shadow: 0 1px 2px rgba(0,0,0,0.4);
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .cert-sheet { margin: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div style="max-width:297mm; margin:0 auto; background:#fff; padding:12px 18px; border-radius:12px; box-shadow:0 4px 16px rgba(15,23,42,0.1); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap; font-size:12px; color:#334155;">
                <label style="display:inline-flex; align-items:center; gap:5px; font-weight:700; cursor:pointer;">
                    <input type="checkbox" id="tbShowTtd" <?php echo !empty($ttdConfig['show_ttd']) ? 'checked' : ''; ?> onchange="applyLiveTtd()">
                    Tampilkan TTD
                </label>
                <label style="display:inline-flex; align-items:center; gap:6px; font-weight:600;">
                    Tinggi: <input type="range" id="tbH" min="30" max="150" value="<?php echo (int)$ttdConfig['height']; ?>" oninput="applyLiveTtd()" style="width:80px;">
                    <span id="tbHVal" style="font-weight:800; color:#0284c7; min-width:34px;"><?php echo (int)$ttdConfig['height']; ?>px</span>
                </label>
                <label style="display:inline-flex; align-items:center; gap:6px; font-weight:600;">
                    X: <input type="range" id="tbX" min="-80" max="80" value="<?php echo (int)$ttdConfig['offset_x']; ?>" oninput="applyLiveTtd()" style="width:75px;">
                    <span id="tbXVal" style="font-weight:800; color:#0284c7; min-width:34px;"><?php echo (int)$ttdConfig['offset_x']; ?>px</span>
                </label>
                <label style="display:inline-flex; align-items:center; gap:6px; font-weight:600;">
                    Y: <input type="range" id="tbY" min="-60" max="60" value="<?php echo (int)$ttdConfig['offset_y']; ?>" oninput="applyLiveTtd()" style="width:75px;">
                    <span id="tbYVal" style="font-weight:800; color:#0284c7; min-width:34px;"><?php echo (int)$ttdConfig['offset_y']; ?>px</span>
                </label>
                <label style="display:inline-flex; align-items:center; gap:5px; font-weight:600;">
                    Tgl: <input type="date" id="tbTanggal" value="<?php echo htmlspecialchars($tglCetak); ?>" oninput="applyLiveTtd()" style="padding:4px 8px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px;">
                </label>
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <button type="button" onclick="saveLiveTtd()" id="btnSaveTtd" style="background:#10b981; color:#fff; border:none; padding:9px 14px; border-radius:8px; font-size:12px; font-weight:800; cursor:pointer;">Simpan Posisi</button>
                <button type="button" onclick="resetLiveTtd()" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:8px 12px; border-radius:8px; font-size:12px; font-weight:700; cursor:pointer;">Reset</button>
                <button type="button" class="btn-print" onclick="window.print()">Cetak Piagam (PDF)</button>
            </div>
        </div>
    </div>

    <?php foreach ($winners as $w):
        $juara = (int)$w['juara'];
        $pal   = $palettes[$juara] ?? $palettes[1];
    ?>
    <div class="cert-sheet" style="--primary: <?php echo $pal['primary']; ?>; --accent: <?php echo $pal['accent']; ?>; --grad: <?php echo $pal['grad']; ?>; --soft: <?php echo $pal['soft']; ?>;">
        <div class="frame-outer">
            <div class="frame-inner">
                <svg class="corner c-tl" viewBox="0 0 50 50"><path d="M2 48 L2 8 Q2 2 8 2 L48 2 M10 38 L10 14 Q10 10 14 10 L38 10"/></svg>
                <svg class="corner c-tr" viewBox="0 0 50 50"><path d="M2 48 L2 8 Q2 2 8 2 L48 2 M10 38 L10 14 Q10 10 14 10 L38 10"/></svg>
                <svg class="corner c-bl" viewBox="0 0 50 50"><path d="M2 48 L2 8 Q2 2 8 2 L48 2 M10 38 L10 14 Q10 10 14 10 L38 10"/></svg>
                <svg class="corner c-br" viewBox="0 0 50 50"><path d="M2 48 L2 8 Q2 2 8 2 L48 2 M10 38 L10 14 Q10 10 14 10 L38 10"/></svg>

                <div>
                    <div class="kop-wrap">
                        <div class="header-kop">
                            <img src="<?php echo htmlspecialchars($logoSrc); ?>" alt="Logo" onerror="this.style.display='none';">
                            <div class="kop-text">
                                <div class="yayasan">YAYASAN PONDOK PESANTREN MIFTAHUL HUDA MA</div>
                                <div class="madrasah">MADRASAH ALIYAH MIFTAHUL HUDA</div>
                                <div class="kop-meta">AKTA NOTARIS NO : AHU-0039209.AH.01.04 Tahun 2016</div>
                                <div class="kop-meta">STATUS TERAKREDITASI : B. NPSN : <?php echo htmlspecialchars($institusi['npsn'] ?? '10648392'); ?> NSM : <?php echo htmlspecialchars($institusi['nsm'] ?? '131218040006'); ?></div>
                            </div>
                        </div>
                        <div class="kop-alamat">
                            Alamat : Jl. Tirtomoyo, No. 083, Margorahayu, Tambak Jaya, Way Tenong, Lampung Barat, 34884, E-Mail : mamiftahulhuda038@gmail.com
                        </div>
                        <div class="kop-double-line"></div>
                    </div>

                    <div class="piagam-title">PIAGAM PENGHARGAAN</div>
                    <div class="piagam-sub">Kategori <?php echo htmlspecialchars($kategoriLabel); ?></div>
                    <div class="divider"></div>
                </div>

                <div>
                    <div class="medal-pill">★ <?php echo $pal['title']; ?> ★</div>
                    <div style="font-size:13px; color:#64748b; font-style:italic;">Dengan bangga diberikan kepada:</div>
                    <div class="student-name"><?php echo htmlspecialchars($w['nama']); ?></div>
                    <div class="student-meta">NIS: <strong><?php echo htmlspecialchars($w['nis']); ?></strong> &nbsp;|&nbsp; Kelas: <strong><?php echo htmlspecialchars($w['nama_kelas']); ?></strong></div>

                    <div class="desc-body">
                        Atas prestasi dan keteladanan dalam kedisiplinan serta tingkat kehadiran terbaik sebagai
                        <strong>Peringkat <?php echo $juara; ?> Siswa Paling Rajin</strong> pada periode
                        <strong><?php echo htmlspecialchars($periodeText); ?></strong>.
                    </div>

                    <div class="stats-bar">
                        <span>Kehadiran: <?php echo $w['persentase']; ?>%</span>
                        <span>•</span>
                        <span>Hadir: <?php echo $w['hadir']; ?> / <?php echo $w['total_efektif']; ?> Hari Efektif</span>
                        <span>•</span>
                        <span>Rata-rata Masuk: <?php echo ($w['avg_jam_masuk'] !== '23:59:59') ? substr($w['avg_jam_masuk'], 0, 5) . ' WIB' : '-'; ?></span>
                    </div>
                </div>

                <div class="footer-ttd">
                    <div class="seal-box">
                        <span style="font-size:10px; letter-spacing:1px;">JUARA</span>
                        <span style="font-size:24px; line-height:1;"><?php echo $juara; ?></span>
                    </div>
                    <div style="text-align:left; min-width:240px; position:relative;">
                        <div><?php echo htmlspecialchars($kota); ?>, <span class="piagam-tgl-val"><?php echo $tglIndo; ?></span></div>
                        <div>Kepala Madrasah,</div>
                        <div style="height:64px; position:relative; display:flex; align-items:center;">
                            <?php if (!empty($ttdDataUri)): ?>
                            <img class="piagam-ttd-img" src="<?php echo $ttdDataUri; ?>"
                                 alt="TTD Kepala Madrasah"
                                 style="height:<?php echo (int)$ttdConfig['height']; ?>px; width:auto; position:relative; z-index:1; transform:translate(<?php echo (int)$ttdConfig['offset_x']; ?>px, <?php echo (int)$ttdConfig['offset_y']; ?>px); display:<?php echo !empty($ttdConfig['show_ttd']) ? 'block' : 'none'; ?>; pointer-events:none;">
                            <?php endif; ?>
                        </div>
                        <div style="font-weight:800; text-decoration:underline; font-size:13px; position:relative; z-index:2;"><?php echo htmlspecialchars($kepalaNama); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script>
    function applyLiveTtd() {
        var show = document.getElementById('tbShowTtd').checked;
        var h = document.getElementById('tbH').value;
        var x = document.getElementById('tbX').value;
        var y = document.getElementById('tbY').value;
        var tgl = document.getElementById('tbTanggal').value;

        document.getElementById('tbHVal').textContent = h + 'px';
        document.getElementById('tbXVal').textContent = x + 'px';
        document.getElementById('tbYVal').textContent = y + 'px';

        document.querySelectorAll('.piagam-ttd-img').forEach(function(img) {
            img.style.display = show ? 'block' : 'none';
            img.style.height = h + 'px';
            img.style.transform = 'translate(' + x + 'px, ' + y + 'px)';
        });
        if (tgl) {
            var d = new Date(tgl + 'T00:00:00');
            var months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
            var formatted = String(d.getDate()).padStart(2, '0') + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
            document.querySelectorAll('.piagam-tgl-val').forEach(function(el) {
                el.textContent = formatted;
            });
        }
    }
    function resetLiveTtd() {
        document.getElementById('tbShowTtd').checked = true;
        document.getElementById('tbH').value = 94;
        document.getElementById('tbX').value = 9;
        document.getElementById('tbY').value = 5;
        applyLiveTtd();
    }
    function saveLiveTtd() {
        var btn = document.getElementById('btnSaveTtd');
        btn.textContent = 'Menyimpan...';
        var fd = new FormData();
        fd.append('ajax', '1');
        if (document.getElementById('tbShowTtd').checked) fd.append('show_ttd', '1');
        fd.append('height', document.getElementById('tbH').value);
        fd.append('offset_x', document.getElementById('tbX').value);
        fd.append('offset_y', document.getElementById('tbY').value);
        fd.append('tanggal', document.getElementById('tbTanggal').value);
        fetch('<?php echo base_url('admin/absen_v2/piagam/simpan-ttd'); ?>', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function() {
                btn.textContent = 'Tersimpan!';
                setTimeout(function() { btn.textContent = 'Simpan Posisi'; }, 1600);
            })
            .catch(function() {
                btn.textContent = 'Simpan Posisi';
            });
    }
    </script>
</body>
</html>
