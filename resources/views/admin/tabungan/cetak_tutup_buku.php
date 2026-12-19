<!DOCTYPE html>
<html lang="id">
<head>
<?php $brand = class_exists('\App\Core\Branding') ? \App\Core\Branding::get() : []; ?>
<meta charset="utf-8">
<title><?= htmlspecialchars($batchInfo['judul'] ?? 'Rekap Tutup Buku Tabungan') ?></title>
<?php if (!empty($brand['favicon'])): ?>
<link rel="icon" type="image/png" href="<?= htmlspecialchars($brand['favicon']) ?>">
<?php endif; ?>
<style>
    @page { size: A4 portrait; margin: 14mm; }
    body { font-family: 'Times New Roman', serif; color: #111827; font-size: 10.5pt; margin: 0; padding: 16px; }
    .no-print { margin-bottom: 14px; display: flex; gap: 10px; }
    .btn-print { background: #0f766e; color: #fff; border: none; padding: 9px 16px; border-radius: 8px; font-weight: bold; cursor: pointer; font-family: sans-serif; }
    .kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 12px; }
    .kop h2 { margin: 0; font-size: 14pt; letter-spacing: 0.5px; }
    .kop p { margin: 2px 0; font-size: 9.5pt; }
    .meta { margin-bottom: 12px; font-size: 10pt; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 9.5pt; }
    th, td { border: 1px solid #1e293b; padding: 6px 8px; }
    th { background: #f1f5f9; text-align: center; font-weight: bold; }
    .num { text-align: right; }
    .center { text-align: center; }
    .ttd-wrap { display: flex; justify-content: space-between; margin-top: 24px; font-size: 10pt; }
    .ttd-box { width: 42%; text-align: center; }
    @media print { .no-print { display: none; } body { padding: 0; } }
</style>
</head>
<body>
<div class="no-print">
    <button class="btn-print" onclick="window.print()">Cetak Dokumen (A4)</button>
</div>

<div class="kop">
    <h2>MADRASAH ALIYAH MIFTAHUL HUDA</h2>
    <p>REKAPITULASI &amp; BERITA ACARA TUTUP BUKU TABUNGAN SISWA</p>
</div>

<div class="meta">
    <div><b>Judul:</b> <?= htmlspecialchars($batchInfo['judul'] ?? '-') ?></div>
    <div><b>Kode Arsip:</b> <?= htmlspecialchars($batchInfo['kode_batch'] ?? '-') ?> &nbsp;|&nbsp; <b>Kelas:</b> <?= htmlspecialchars($batchInfo['kelas_nama'] ?? '-') ?></div>
    <div><b>Tanggal Cetak:</b> <?= date('d/m/Y H:i', strtotime($batchInfo['created_at'] ?? 'now')) ?> WIB</div>
</div>

<table>
    <thead>
        <tr>
            <th style="width:32px;">No</th>
            <th style="width:85px;">NIS</th>
            <th>Nama Siswa</th>
            <th style="width:75px;">Kelas</th>
            <th style="width:90px;">Total Setor</th>
            <th style="width:90px;">Total Tarik</th>
            <th style="width:100px;">Saldo / Dicairkan</th>
            <th style="width:120px;">Tanda Tangan</th>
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
            <td style="height:32px; vertical-align:<?= ($i % 2 === 0) ? 'middle' : 'bottom' ?>; text-align:<?= ($i % 2 === 0) ? 'left' : 'right' ?>; font-size:8.5pt; color:#475569;">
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
        <div style="height:64px;"></div>
        <div><b><u>AHMAD RIFA'I, M.Pd</u></b></div>
    </div>
    <div class="ttd-box">
        <div>Pengelola Tabungan / Bendahara</div>
        <div style="height:64px;"></div>
        <div><b><u><?= htmlspecialchars($batchInfo['created_by'] ?? ($_SESSION['nama'] ?? 'Administrator')) ?></u></b></div>
    </div>
</div>
</body>
</html>
