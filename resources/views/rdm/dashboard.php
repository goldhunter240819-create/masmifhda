<?php include __DIR__ . '/_layout_start.php'; ?>

<div class="elite-page-header" style="background: linear-gradient(135deg, #0ea5e9, #0284c7); padding: 2rem 2.5rem; border-radius: var(--z-radius, 12px); margin-bottom: 1.5rem; color: white; position: relative; overflow: hidden;">
    <div class="header-bg-shapes" style="position: absolute; inset: 0; background-image: radial-gradient(rgba(255,255,255,0.4) 1px, transparent 1px); background-size: 20px 20px; opacity: 0.15; pointer-events: none;"></div>
    <div style="position: relative; z-index: 2;">
        <h1 style="font-size: 1.8rem; font-weight: 800; margin: 0 0 0.5rem 0; display: flex; align-items: center; gap: 10px; color: white;">
            <i data-lucide="award"></i> Rapor Madrasah (RDM Internal)
        </h1>
        <p style="margin: 0 0 1rem 0; color: rgba(255,255,255,0.92); font-size: 0.95rem;">
            Sistem pengolahan nilai rapor madrasah terpadu — tarik otomatis dari Nilai Harian &amp; CBT/SAS hingga cetak rapor resmi.
        </p>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <span style="background:rgba(255,255,255,0.2); color:#fff; padding:5px 12px; border-radius:8px; font-size:0.82rem; font-weight:700;">
                Tahun Ajaran <?php echo htmlspecialchars($ctx['ta_name']); ?>
            </span>
            <span style="background:#fff; color:#0284c7; padding:5px 12px; border-radius:8px; font-size:0.82rem; font-weight:800;">
                Semester <?php echo ((int)$ctx['sem'] === 1) ? 'Ganjil' : 'Genap'; ?>
            </span>
        </div>
    </div>
</div>

<!-- Ringkasan Statistik -->
<?php
$totalMapel = count($teachingList);
$mapelTerkirim = 0;
foreach ($teachingList as $it) {
    if ($it['terkirim'] > 0) $mapelTerkirim++;
}
?>
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap:1rem; margin-bottom:1.5rem;">
    <div class="z-card" style="padding:1.15rem; display:flex; align-items:center; gap:14px;">
        <div style="width:46px;height:46px;border-radius:12px;background:#e0f2fe;color:#0284c7;display:flex;align-items:center;justify-content:center;"><i data-lucide="book-open"></i></div>
        <div>
            <div style="font-size:0.75rem;color:#64748b;font-weight:700;text-transform:uppercase;">Kelas &amp; Mapel Diampu</div>
            <div style="font-size:1.35rem;font-weight:800;color:#0f172a;"><?php echo $totalMapel; ?></div>
        </div>
    </div>
    <div class="z-card" style="padding:1.15rem; display:flex; align-items:center; gap:14px;">
        <div style="width:46px;height:46px;border-radius:12px;background:#dcfce7;color:#15803d;display:flex;align-items:center;justify-content:center;"><i data-lucide="send"></i></div>
        <div>
            <div style="font-size:0.75rem;color:#64748b;font-weight:700;text-transform:uppercase;">Mapel Terkirim</div>
            <div style="font-size:1.35rem;font-weight:800;color:#15803d;"><?php echo $mapelTerkirim; ?> / <?php echo $totalMapel; ?></div>
        </div>
    </div>
    <div class="z-card" style="padding:1.15rem; display:flex; align-items:center; gap:14px;">
        <div style="width:46px;height:46px;border-radius:12px;background:#fef3c7;color:#d97706;display:flex;align-items:center;justify-content:center;"><i data-lucide="users"></i></div>
        <div>
            <div style="font-size:0.75rem;color:#64748b;font-weight:700;text-transform:uppercase;">Kelas Binaan (Walas)</div>
            <div style="font-size:1.35rem;font-weight:800;color:#0f172a;"><?php echo count($waliKelasList); ?> Kelas</div>
        </div>
    </div>
</div>

<!-- Daftar Mengajar Guru Mapel -->
<div class="z-card" style="padding:1.25rem; margin-bottom:1.5rem;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; flex-wrap:wrap; gap:10px;">
        <h2 style="margin:0; font-size:1.05rem; font-weight:800; color:#0f172a; display:flex; align-items:center; gap:8px;">
            <i data-lucide="file-spreadsheet" style="color:#0284c7;"></i> Penilaian Guru Mata Pelajaran
        </h2>
        <span style="font-size:0.8rem; color:#64748b;">Klik <strong>Kelola Nilai</strong> untuk mengatur bobot, menarik nilai Harian/CBT, dan mengirim ke Wali Kelas.</span>
    </div>
    <div style="overflow-x:auto;">
        <table class="rdm-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>KKM</th>
                    <th>Bobot (Harian : SAS)</th>
                    <th>Status Nilai</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($teachingList)): ?>
                <tr><td colspan="7" style="text-align:center; color:#64748b; padding:1.5rem;">Belum ada penugasan mengajar pada semester aktif.</td></tr>
                <?php else: foreach ($teachingList as $idx => $it): ?>
                <tr>
                    <td><?php echo $idx + 1; ?></td>
                    <td><strong><?php echo htmlspecialchars($it['nama_kelas']); ?></strong></td>
                    <td><?php echo htmlspecialchars($it['nama_mapel']); ?></td>
                    <td><?php echo (int)$it['kkm']; ?></td>
                    <td><?php echo (int)$it['bobot_harian']; ?>% : <?php echo (int)$it['bobot_sas']; ?>%</td>
                    <td>
                        <?php if ($it['terkirim'] > 0): ?>
                            <span class="rdm-badge rdm-badge-ok">Terkirim (<?php echo $it['terkirim']; ?> siswa)</span>
                        <?php elseif ($it['terisi'] > 0): ?>
                            <span class="rdm-badge rdm-badge-warn">Draft (<?php echo $it['terisi']; ?> siswa)</span>
                        <?php else: ?>
                            <span class="rdm-badge" style="background:#f1f5f9; color:#64748b;">Belum Diisi</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:right;">
                        <a href="<?php echo base_url('rdm/nilai?kelas_id=' . $it['kelas_id'] . '&mapel_id=' . $it['mapel_id']); ?>" class="rdm-btn rdm-btn-primary" style="padding:6px 12px; font-size:0.78rem;">
                            <i data-lucide="edit-3" style="width:14px;height:14px;"></i> Kelola Nilai
                        </a>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Panel Wali Kelas -->
<?php if (!empty($waliKelasList)): ?>
<div class="z-card" style="padding:1.25rem;">
    <h2 style="margin:0 0 1rem 0; font-size:1.05rem; font-weight:800; color:#0f172a; display:flex; align-items:center; gap:8px;">
        <i data-lucide="award" style="color:#059669;"></i> Panel Wali Kelas (Leger &amp; Cetak Rapor)
    </h2>
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:1rem;">
        <?php foreach ($waliKelasList as $wk): ?>
        <div style="border:1px solid #e2e8f0; border-radius:12px; padding:1rem; background:#f8fafc;">
            <div style="font-size:1rem; font-weight:800; color:#0f172a; margin-bottom:4px;">Kelas <?php echo htmlspecialchars($wk['nama_kelas']); ?></div>
            <div style="font-size:0.8rem; color:#64748b; margin-bottom:12px;">Kelola sikap, absensi S/I/A, catatan wali kelas, leger, dan cetak rapor siswa.</div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a href="<?php echo base_url('rdm/walas?kelas_id=' . $wk['id']); ?>" class="rdm-btn rdm-btn-amber" style="font-size:0.78rem; padding:7px 12px;">
                    <i data-lucide="users" style="width:14px;height:14px;"></i> Input Data Walas
                </a>
                <a href="<?php echo base_url('rdm/leger?kelas_id=' . $wk['id']); ?>" class="rdm-btn rdm-btn-success" style="font-size:0.78rem; padding:7px 12px;">
                    <i data-lucide="printer" style="width:14px;height:14px;"></i> Leger &amp; Cetak Rapor
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/_layout_end.php'; ?>
