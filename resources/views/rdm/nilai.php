<?php include __DIR__ . '/_layout_start.php'; ?>

<div class="elite-page-header" style="background: linear-gradient(135deg, #0ea5e9, #0284c7); padding: 1.75rem 2rem; border-radius: var(--z-radius, 12px); margin-bottom: 1.5rem; color: white; position: relative; overflow: hidden;">
    <div class="header-bg-shapes" style="position: absolute; inset: 0; background-image: radial-gradient(rgba(255,255,255,0.4) 1px, transparent 1px); background-size: 20px 20px; opacity: 0.15; pointer-events: none;"></div>
    <div style="position: relative; z-index: 2; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; margin: 0 0 0.35rem 0; color:white; display:flex; align-items:center; gap:8px;">
                <i data-lucide="file-spreadsheet"></i> <?php echo htmlspecialchars($mapel['nama_mapel'] ?? 'Mata Pelajaran'); ?> — Kelas <?php echo htmlspecialchars($kelas['nama_kelas'] ?? '-'); ?>
            </h1>
            <p style="margin:0; color:rgba(255,255,255,0.9); font-size:0.88rem;">Atur bobot &amp; KKM, tarik nilai otomatis dari Nilai Harian &amp; CBT/SAS, lalu kirim ke Wali Kelas.</p>
        </div>
        <a href="<?php echo base_url('rdm'); ?>" class="rdm-btn" style="background:rgba(255,255,255,0.2); color:#fff; border:1px solid rgba(255,255,255,0.35);">
            <i data-lucide="arrow-left" style="width:15px;height:15px;"></i> Kembali
        </a>
    </div>
</div>

<!-- Switcher Kelas/Mapel + Pengaturan Bobot & Tarik Otomatis -->
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:1rem; margin-bottom:1.5rem;">
    <div class="z-card" style="padding:1.25rem;">
        <h3 style="margin:0 0 0.75rem 0; font-size:0.95rem; font-weight:800; color:#0f172a;">Pengaturan Bobot &amp; KKM</h3>
        <form method="POST" action="<?php echo base_url('rdm/simpan-bobot'); ?>" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
            <input type="hidden" name="kelas_id" value="<?php echo $kelas_id; ?>">
            <input type="hidden" name="mapel_id" value="<?php echo $mapel_id; ?>">
            <div style="flex:1; min-width:90px;">
                <label style="display:block; font-size:0.75rem; font-weight:700; color:#64748b; margin-bottom:4px;">Bobot Harian (%)</label>
                <input type="number" name="bobot_harian" id="bobotHarianInput" min="0" max="100" value="<?php echo (int)$bobot['bobot_harian']; ?>" class="rdm-input" oninput="syncBobot()">
            </div>
            <div style="flex:1; min-width:90px;">
                <label style="display:block; font-size:0.75rem; font-weight:700; color:#64748b; margin-bottom:4px;">Bobot SAS (%)</label>
                <input type="number" id="bobotSasInput" value="<?php echo (int)$bobot['bobot_sas']; ?>" class="rdm-input" readonly style="background:#f1f5f9;">
            </div>
            <div style="flex:1; min-width:80px;">
                <label style="display:block; font-size:0.75rem; font-weight:700; color:#64748b; margin-bottom:4px;">KKM</label>
                <input type="number" name="kkm" id="kkmInput" min="50" max="95" value="<?php echo (int)$bobot['kkm']; ?>" class="rdm-input">
            </div>
            <button type="submit" class="rdm-btn rdm-btn-primary">Simpan Bobot</button>
        </form>
    </div>

    <div class="z-card" style="padding:1.25rem; display:flex; flex-direction:column; justify-content:space-between;">
        <div>
            <h3 style="margin:0 0 0.35rem 0; font-size:0.95rem; font-weight:800; color:#0f172a;">Sinkronisasi Otomatis SIAKAD &amp; CBT</h3>
            <p style="margin:0 0 0.85rem 0; font-size:0.82rem; color:#64748b;">Tarik rata-rata <strong>Nilai Harian</strong> dan skor ujian <strong>CBT/SAS</strong> siswa secara otomatis ke tabel di bawah.</p>
        </div>
        <form method="POST" action="<?php echo base_url('rdm/tarik-nilai'); ?>" onsubmit="return confirm('Tarik nilai terbaru dari Nilai Harian & CBT/SAS? Nilai pada kolom Harian & SAS akan diperbarui.');">
            <input type="hidden" name="kelas_id" value="<?php echo $kelas_id; ?>">
            <input type="hidden" name="mapel_id" value="<?php echo $mapel_id; ?>">
            <button type="submit" class="rdm-btn rdm-btn-amber" style="width:100%; justify-content:center;">
                <i data-lucide="refresh-cw" style="width:16px;height:16px;"></i> Tarik Nilai Harian &amp; CBT/SAS Sekarang
            </button>
        </form>
    </div>
</div>

<!-- Form Input Nilai Siswa -->
<div class="z-card" style="padding:1.25rem;">
    <form method="POST" action="<?php echo base_url('rdm/simpan-nilai'); ?>">
        <input type="hidden" name="kelas_id" value="<?php echo $kelas_id; ?>">
        <input type="hidden" name="mapel_id" value="<?php echo $mapel_id; ?>">

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; flex-wrap:wrap; gap:10px;">
            <h2 style="margin:0; font-size:1rem; font-weight:800; color:#0f172a;">Daftar Nilai Siswa (<?php echo count($students); ?> Siswa)</h2>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button type="submit" name="action" value="draft" class="rdm-btn rdm-btn-outline">
                    <i data-lucide="save" style="width:15px;height:15px;"></i> Simpan Draft
                </button>
                <button type="submit" name="action" value="terkirim" class="rdm-btn rdm-btn-success">
                    <i data-lucide="send" style="width:15px;height:15px;"></i> Simpan &amp; Kirim ke Wali Kelas
                </button>
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table class="rdm-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th style="width:95px;">Harian (<?php echo (int)$bobot['bobot_harian']; ?>%)</th>
                        <th style="width:95px;">SAS (<?php echo (int)$bobot['bobot_sas']; ?>%)</th>
                        <th style="width:85px;">Nilai Akhir</th>
                        <th style="width:65px;">Pred</th>
                        <th style="width:95px;">Keterampilan</th>
                        <th>Deskripsi Capaian</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                    <tr><td colspan="10" style="text-align:center; padding:1.5rem; color:#64748b;">Tidak ada siswa terdaftar di kelas ini.</td></tr>
                    <?php else: foreach ($students as $i => $s):
                        $sid = (int)$s['id'];
                        $ex  = $existing[$sid] ?? null;
                        $nh  = $ex ? (float)$ex['nilai_harian'] : 0;
                        $ns  = $ex ? (float)$ex['nilai_sas'] : 0;
                        $na  = $ex ? (float)$ex['nilai_akhir'] : 0;
                        $nk  = $ex ? (float)$ex['nilai_keterampilan'] : 0;
                        $pr  = $ex ? $ex['predikat'] : '-';
                        $dsc = $ex ? $ex['deskripsi_pengetahuan'] : '';
                        $stK = $ex['status_kirim'] ?? 'belum';
                    ?>
                    <tr data-row="<?php echo $i; ?>">
                        <td><?php echo $i + 1; ?></td>
                        <td><code><?php echo htmlspecialchars($s['nis'] ?? '-'); ?></code></td>
                        <td>
                            <strong><?php echo htmlspecialchars($s['nama']); ?></strong>
                            <input type="hidden" name="siswa_id[]" value="<?php echo $sid; ?>">
                        </td>
                        <td><input type="number" step="0.01" min="0" max="100" name="nilai_harian[]" value="<?php echo $nh; ?>" class="rdm-input inp-nh" oninput="recalcRow(<?php echo $i; ?>)"></td>
                        <td><input type="number" step="0.01" min="0" max="100" name="nilai_sas[]" value="<?php echo $ns; ?>" class="rdm-input inp-ns" oninput="recalcRow(<?php echo $i; ?>)"></td>
                        <td><strong class="out-na"><?php echo number_format($na, 1); ?></strong></td>
                        <td><span class="rdm-badge rdm-badge-info out-pred"><?php echo htmlspecialchars($pr); ?></span></td>
                        <td><input type="number" step="0.01" min="0" max="100" name="nilai_keterampilan[]" value="<?php echo $nk; ?>" class="rdm-input"></td>
                        <td><input type="text" name="deskripsi_pengetahuan[]" value="<?php echo htmlspecialchars($dsc); ?>" placeholder="Otomatis jika kosong..." class="rdm-input" style="min-width:220px;"></td>
                        <td>
                            <?php if ($stK === 'terkirim'): ?>
                                <span class="rdm-badge rdm-badge-ok">Terkirim</span>
                            <?php elseif ($stK === 'draft'): ?>
                                <span class="rdm-badge rdm-badge-warn">Draft</span>
                            <?php else: ?>
                                <span class="rdm-badge" style="background:#f1f5f9;color:#64748b;">Baru</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>

<script>
function syncBobot() {
    var bh = parseInt(document.getElementById('bobotHarianInput').value || 0, 10);
    if (bh < 0) bh = 0;
    if (bh > 100) bh = 100;
    document.getElementById('bobotSasInput').value = 100 - bh;
}
function recalcRow(idx) {
    var row = document.querySelector('tr[data-row="' + idx + '"]');
    if (!row) return;
    var nh = parseFloat(row.querySelector('.inp-nh').value || 0);
    var ns = parseFloat(row.querySelector('.inp-ns').value || 0);
    var bh = parseInt(document.getElementById('bobotHarianInput').value || 60, 10);
    var bs = 100 - bh;
    var kkm = parseInt(document.getElementById('kkmInput').value || 75, 10);
    var na = (nh * bh + ns * bs) / 100;
    row.querySelector('.out-na').textContent = na.toFixed(1);
    var pred = 'D';
    if (na >= kkm) {
        var iv = (100 - kkm) / 3;
        if (na >= 100 - iv) pred = 'A';
        else if (na >= 100 - 2 * iv) pred = 'B';
        else pred = 'C';
    }
    row.querySelector('.out-pred').textContent = pred;
}
</script>

<?php include __DIR__ . '/_layout_end.php'; ?>
