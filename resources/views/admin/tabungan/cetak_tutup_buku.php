<?php
$dbCore = \App\Core\Database::connect('core');
$inst = null;
try {
    $inst = $dbCore->query("SELECT * FROM institusi LIMIT 1")->fetch(PDO::FETCH_ASSOC);
} catch (\Throwable $e) {}

$namaYayasan = !empty($inst['nama_yayasan']) ? $inst['nama_yayasan'] : "YAYASAN PONDOK PESANTREN MIFTAHUL HUDA MATHLA'UL ANWAR";
$namaInstitusi = !empty($inst['nama']) ? $inst['nama'] : 'MADRASAH ALIYAH MIFTAHUL HUDA';
$nsm = !empty($inst['nsm']) ? $inst['nsm'] : '131218040003';
$npsn = !empty($inst['npsn']) ? $inst['npsn'] : '69988776';
$alamatJalan = !empty($inst['alamat']) ? $inst['alamat'] : 'Jl. Tirtomoyo No. 083, Margorahayu';
$desa = !empty($inst['desa']) ? $inst['desa'] : 'Tambak Jaya';
$kecamatan = !empty($inst['kecamatan']) ? $inst['kecamatan'] : 'Way Tenong';
$kabupaten = !empty($inst['kota']) ? $inst['kota'] : 'Lampung Barat';
$provinsi = !empty($inst['provinsi']) ? $inst['provinsi'] : 'Lampung';
$kodepos = !empty($inst['kodepos']) ? $inst['kodepos'] : '34884';
$telepon = !empty($inst['telepon']) ? $inst['telepon'] : '081938240819';
$email = !empty($inst['email']) ? $inst['email'] : 'masmiftahulhuda@gmail.com';
$website = !empty($inst['website']) ? $inst['website'] : 'masmifhda.sch.id';
$namaKepala = !empty($inst['nama_kepala']) ? $inst['nama_kepala'] : "AHMAD RIFA'I, M.Pd";

$brand = class_exists('\App\Core\Branding') ? \App\Core\Branding::get() : [];
$logoUrl = function_exists('base_url') ? base_url('public/uploads/logo/logo.png') : '/public/uploads/logo/logo.png';
if (class_exists('\App\Core\Branding')) {
    try { $logoUrl = \App\Core\Branding::getInstitusiLogo(); } catch (\Throwable $e) {}
}
$kemenagLogo = function_exists('base_url') ? base_url('public/logo_kemenag.png') : '/public/logo_kemenag.png';

$bulanIndo = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tglCetak = date('d') . ' ' . ($bulanIndo[(int)date('n')] ?? date('F')) . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title><?= htmlspecialchars($batchInfo['judul'] ?? 'Rekap Tutup Buku Tabungan') ?></title>
<?php if (!empty($brand['favicon'])): ?>
<link rel="icon" type="image/png" href="<?= htmlspecialchars($brand['favicon']) ?>">
<?php endif; ?>
<style>
    @page { size: A4 portrait; margin: 12mm; }
    * { box-sizing: border-box; }
    body {
        font-family: 'Times New Roman', Times, serif;
        color: #111827;
        font-size: 10pt;
        margin: 0;
        padding: 20px 12px 40px;
        background: #f1f5f9;
    }
    .no-print {
        max-width: 210mm;
        margin: 0 auto 14px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        font-family: system-ui, -apple-system, sans-serif;
    }
    .btn-print {
        background: #0f766e;
        color: #fff;
        border: none;
        padding: 10px 18px;
        border-radius: 10px;
        font-weight: 700;
        font-size: 13px;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(15,118,110,0.25);
    }
    .sheet-a4 {
        width: 100%;
        max-width: 210mm;
        min-height: 297mm;
        margin: 0 auto;
        background: #ffffff;
        padding: 14mm 15mm;
        box-shadow: 0 10px 30px rgba(15,23,42,0.1);
        border-radius: 4px;
    }
    .kop-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 3.5px double #0f172a;
        padding-bottom: 10px;
        margin-bottom: 14px;
    }
    .kop-logo {
        width: 68px;
        height: 68px;
        object-fit: contain;
        flex-shrink: 0;
    }
    .kop-title-box {
        flex: 1;
        text-align: center;
        padding: 0 12px;
    }
    .kop-title-box h4 {
        margin: 0 0 2px;
        font-size: 9.5pt;
        font-weight: 800;
        text-transform: uppercase;
        color: #1e293b;
        letter-spacing: 0.4px;
    }
    .kop-title-box h2 {
        margin: 0 0 3px;
        font-size: 14pt;
        font-weight: 900;
        text-transform: uppercase;
        color: #0f172a;
    }
    .kop-title-box p {
        margin: 1px 0;
        font-size: 8.2pt;
        color: #334155;
        line-height: 1.3;
    }
    .doc-title {
        text-align: center;
        margin-bottom: 14px;
    }
    .doc-title h3 {
        margin: 0 0 2px;
        font-size: 11.5pt;
        font-weight: 900;
        text-transform: uppercase;
        text-decoration: underline;
    }
    .doc-title p {
        margin: 0;
        font-size: 9pt;
        font-weight: 700;
        color: #475569;
    }
    .meta-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 12px;
        font-size: 9.5pt;
    }
    .meta-table td {
        border: none;
        padding: 2px 4px;
    }
    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 16px;
        font-size: 9pt;
    }
    .data-table th, .data-table td {
        border: 1px solid #1e293b;
        padding: 5px 7px;
    }
    .data-table th {
        background: #f1f5f9;
        text-align: center;
        font-weight: bold;
    }
    .num { text-align: right; }
    .center { text-align: center; }
    .ttd-wrap {
        display: flex;
        justify-content: space-between;
        margin-top: 24px;
        font-size: 9.5pt;
        page-break-inside: avoid;
    }
    .ttd-box {
        width: 42%;
        text-align: center;
    }
    @media print {
        body { padding: 0; background: #fff; }
        .no-print { display: none; }
        .sheet-a4 { box-shadow: none; padding: 0; max-width: none; min-height: auto; }
    }
</style>
</head>
<body>
<div class="no-print" style="flex-wrap:wrap;">
    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <span style="font-size:12px; font-weight:700; color:#334155;">Petugas TTD:</span>
        <input type="text" id="inpJabatanPetugas" value="Pengelola Tabungan / Bendahara" oninput="document.getElementById('ttdJabatanPetugas').textContent = this.value" style="padding:7px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:12px; font-weight:600; width:200px;">
        <input type="text" id="inpNamaPetugas" value="<?= htmlspecialchars($batchInfo['created_by'] ?? ($_SESSION['nama'] ?? 'Administrator')) ?>" oninput="document.getElementById('ttdNamaPetugas').textContent = this.value" style="padding:7px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:12px; font-weight:700; width:190px;" placeholder="Nama Petugas...">
    </div>
    <button class="btn-print" onclick="window.print()">🖨️ Cetak Dokumen (A4)</button>
</div>

<div class="sheet-a4">
    <!-- Kop Surat Resmi Madrasah -->
    <div class="kop-header">
        <img src="<?= htmlspecialchars($logoUrl) ?>" class="kop-logo" onerror="this.style.visibility='hidden'" alt="Logo Madrasah">
        <div class="kop-title-box">
            <h4><?= htmlspecialchars($namaYayasan) ?></h4>
            <h2><?= htmlspecialchars($namaInstitusi) ?></h2>
            <p style="font-weight:bold; color:#0f172a;">STATUS TERAKREDITASI B &bull; NSM: <?= htmlspecialchars($nsm) ?> &bull; NPSN: <?= htmlspecialchars($npsn) ?></p>
            <p><?= htmlspecialchars($alamatJalan) ?>, <?= htmlspecialchars($desa) ?>, Kec. <?= htmlspecialchars($kecamatan) ?>, Kab. <?= htmlspecialchars($kabupaten) ?>, <?= htmlspecialchars($provinsi) ?> KP. <?= htmlspecialchars($kodepos) ?></p>
            <p>Website: <?= htmlspecialchars($website) ?> &bull; Email: <?= htmlspecialchars($email) ?> &bull; Telp: <?= htmlspecialchars($telepon) ?></p>
        </div>
        <img src="<?= htmlspecialchars($kemenagLogo) ?>" class="kop-logo" onerror="this.style.visibility='hidden'" alt="Logo Kemenag">
    </div>

    <div class="doc-title">
        <h3><?= htmlspecialchars($batchInfo['judul'] ?? 'REKAPITULASI & BERITA ACARA TUTUP BUKU TABUNGAN SISWA') ?></h3>
        <p>KODE ARSIP: <?= htmlspecialchars($batchInfo['kode_batch'] ?? '-') ?></p>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width:15%;"><b>Kelas</b></td>
            <td style="width:2%;">:</td>
            <td style="width:45%;"><?= htmlspecialchars($batchInfo['kelas_nama'] ?? '-') ?></td>
            <td style="width:15%;"><b>Jumlah Siswa</b></td>
            <td style="width:2%;">:</td>
            <td><?= count($rows) ?> Nasabah</td>
        </tr>
        <tr>
            <td><b>Tanggal Proses</b></td>
            <td>:</td>
            <td><?= date('d/m/Y H:i', strtotime($batchInfo['created_at'] ?? 'now')) ?> WIB</td>
            <td><b>Tanggal Cetak</b></td>
            <td>:</td>
            <td><?= $tglCetak ?></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width:28px;">No</th>
                <th style="width:72px;">NIS</th>
                <th>Nama Siswa</th>
                <th style="width:65px;">Kelas</th>
                <th style="width:85px;">Total Setor</th>
                <th style="width:78px;">Total Tarik</th>
                <th style="width:92px;">Saldo / Dicairkan</th>
                <th style="width:115px;">Tanda Tangan</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $totS = 0; $totT = 0; $totA = 0;
            foreach ($rows as $i => $rw):
                $totS += (float)$rw['total_setor'];
                $totT += (float)$rw['total_tarik'];
                $totA += (float)$rw['saldo_akhir'];
            ?>
            <tr>
                <td class="center"><?= $i + 1 ?></td>
                <td class="center"><?= htmlspecialchars($rw['nis'] ?: '-') ?></td>
                <td><?= htmlspecialchars($rw['nama_siswa']) ?></td>
                <td class="center"><?= htmlspecialchars($rw['kelas_nama'] ?? ($rw['nama_kelas'] ?? '-')) ?></td>
                <td class="num">Rp <?= number_format((float)$rw['total_setor'], 0, ',', '.') ?></td>
                <td class="num">Rp <?= number_format((float)$rw['total_tarik'], 0, ',', '.') ?></td>
                <td class="num"><b>Rp <?= number_format((float)$rw['saldo_akhir'], 0, ',', '.') ?></b></td>
                <td style="height:30px; vertical-align:<?= ($i % 2 === 0) ? 'middle' : 'bottom' ?>; text-align:<?= ($i % 2 === 0) ? 'left' : 'right' ?>; font-size:8pt; color:#475569;">
                    <?= $i + 1 ?>. ............
                </td>
            </tr>
            <?php endforeach; ?>
            <tr style="background:#f8fafc; font-weight:bold;">
                <td colspan="4" class="center">TOTAL KESELURUHAN</td>
                <td class="num">Rp <?= number_format($totS, 0, ',', '.') ?></td>
                <td class="num">Rp <?= number_format($totT, 0, ',', '.') ?></td>
                <td class="num">Rp <?= number_format($totA, 0, ',', '.') ?></td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <div class="ttd-wrap">
        <div class="ttd-box">
            <div>Mengetahui,<br>Kepala Madrasah</div>
            <div style="height:60px;"></div>
            <div><b><u><?= htmlspecialchars($namaKepala) ?></u></b></div>
        </div>
        <div class="ttd-box">
            <div>Margorahayu, <?= $tglCetak ?><br><span id="ttdJabatanPetugas" contenteditable="true" style="outline:none;">Pengelola Tabungan / Bendahara</span></div>
            <div style="height:60px;"></div>
            <div><b><u id="ttdNamaPetugas" contenteditable="true" style="outline:none;"><?= htmlspecialchars($batchInfo['created_by'] ?? ($_SESSION['nama'] ?? 'Administrator')) ?></u></b></div>
        </div>
    </div>
</div>
</body>
</html>
