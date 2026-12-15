<?php include __DIR__ . '/_layout_start.php'; ?>

<div class="elite-page-header" style="background: linear-gradient(135deg, #0ea5e9, #0284c7); padding: 1.75rem 2rem; border-radius: var(--z-radius, 12px); margin-bottom: 1.5rem; color: white; position: relative; overflow: hidden;">
    <div class="header-bg-shapes" style="position: absolute; inset: 0; background-image: radial-gradient(rgba(255,255,255,0.4) 1px, transparent 1px); background-size: 20px 20px; opacity: 0.15; pointer-events: none;"></div>
    <div style="position: relative; z-index: 2; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; margin: 0 0 0.35rem 0; color:white; display:flex; align-items:center; gap:8px;">
                <i data-lucide="table-properties"></i> Leger Nilai &amp; Cetak Rapor — Kelas <?php echo htmlspecialchars($kelas['nama_kelas'] ?? '-'); ?>
            </h1>
            <p style="margin:0; color:rgba(255,255,255,0.9); font-size:0.88rem;">Rekap nilai akhir seluruh mata pelajaran dan cetak rapor resmi per siswa.</p>
        </div>
        <a href="<?php echo base_url('rdm'); ?>" class="rdm-btn" style="background:rgba(255,255,255,0.2); color:#fff; border:1px solid rgba(255,255,255,0.35);">
            <i data-lucide="arrow-left" style="width:15px;height:15px;"></i> Kembali
        </a>
    </div>
</div>

<div class="z-card" style="padding:1.25rem;">
    <div style="overflow-x:auto;">
        <table class="rdm-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <?php foreach ($mapels as $m): ?>
                        <th style="text-align:center;" title="<?php echo htmlspecialchars($m['nama_mapel']); ?>">
                            <?php echo htmlspecialchars(mb_strimwidth($m['nama_mapel'], 0, 14, '..')); ?>
                        </th>
                    <?php endforeach; ?>
                    <th style="text-align:center;">Rata-Rata</th>
                    <th style="text-align:right;">Cetak</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                <tr><td colspan="<?php echo 5 + count($mapels); ?>" style="text-align:center; padding:1.5rem; color:#64748b;">Tidak ada siswa di kelas ini.</td></tr>
                <?php else: foreach ($students as $i => $s):
                    $sid = (int)$s['id'];
                    $sum = 0; $cnt = 0;
                ?>
                <tr>
                    <td><?php echo $i + 1; ?></td>
                    <td><code><?php echo htmlspecialchars($s['nis'] ?? '-'); ?></code></td>
                    <td><strong><?php echo htmlspecialchars($s['nama']); ?></strong></td>
                    <?php foreach ($mapels as $m):
                        $mid = (int)$m['mapel_id'];
                        $cell = $grid[$sid][$mid] ?? null;
                        if ($cell) {
                            $sum += (float)$cell['nilai_akhir'];
                            $cnt++;
                        }
                    ?>
                        <td style="text-align:center;">
                            <?php echo $cell ? number_format((float)$cell['nilai_akhir'], 0) . ' <small style="color:#0284c7;">(' . htmlspecialchars($cell['predikat']) . ')</small>' : '<span style="color:#cbd5e1;">-</span>'; ?>
                        </td>
                    <?php endforeach; ?>
                    <td style="text-align:center;"><strong><?php echo $cnt > 0 ? number_format($sum / $cnt, 1) : '-'; ?></strong></td>
                    <td style="text-align:right;">
                        <a href="<?php echo base_url('rdm/cetak-rapor?kelas_id=' . $kelas_id . '&siswa_id=' . $sid); ?>" target="_blank" class="rdm-btn rdm-btn-primary" style="padding:5px 10px; font-size:0.76rem;">
                            <i data-lucide="printer" style="width:13px;height:13px;"></i> Cetak Rapor
                        </a>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/_layout_end.php'; ?>
