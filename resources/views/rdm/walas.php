<?php include __DIR__ . '/_layout_start.php'; ?>

<div class="elite-page-header" style="background: linear-gradient(135deg, #0ea5e9, #0284c7); padding: 1.75rem 2rem; border-radius: var(--z-radius, 12px); margin-bottom: 1.5rem; color: white; position: relative; overflow: hidden;">
    <div class="header-bg-shapes" style="position: absolute; inset: 0; background-image: radial-gradient(rgba(255,255,255,0.4) 1px, transparent 1px); background-size: 20px 20px; opacity: 0.15; pointer-events: none;"></div>
    <div style="position: relative; z-index: 2; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; margin: 0 0 0.35rem 0; color:white; display:flex; align-items:center; gap:8px;">
                <i data-lucide="users"></i> Panel Wali Kelas — Kelas <?php echo htmlspecialchars($kelas['nama_kelas'] ?? '-'); ?>
            </h1>
            <p style="margin:0; color:rgba(255,255,255,0.9); font-size:0.88rem;">Kelola Sikap Spiritual &amp; Sosial, rekap Sakit/Izin/Alpa (otomatis dari SIAKAD), catatan, dan status kenaikan kelas.</p>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="<?php echo base_url('rdm/leger?kelas_id=' . $kelas_id); ?>" class="rdm-btn rdm-btn-success">
                <i data-lucide="printer" style="width:15px;height:15px;"></i> Leger &amp; Cetak Rapor
            </a>
            <a href="<?php echo base_url('rdm'); ?>" class="rdm-btn" style="background:rgba(255,255,255,0.2); color:#fff; border:1px solid rgba(255,255,255,0.35);">
                <i data-lucide="arrow-left" style="width:15px;height:15px;"></i> Kembali
            </a>
        </div>
    </div>
</div>

<div class="z-card" style="padding:1.25rem;">
    <form method="POST" action="<?php echo base_url('rdm/simpan-walas'); ?>">
        <input type="hidden" name="kelas_id" value="<?php echo $kelas_id; ?>">

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <label style="font-size:0.84rem; font-weight:700; color:#334155;">Tanggal Rapor:</label>
                <?php
                $defaultTgl = date('Y-m-d');
                if (!empty($walasMap)) {
                    $firstW = reset($walasMap);
                    if (!empty($firstW['tanggal_rapor'])) $defaultTgl = $firstW['tanggal_rapor'];
                }
                ?>
                <input type="date" name="tanggal_rapor" value="<?php echo htmlspecialchars($defaultTgl); ?>" class="rdm-input" style="width:auto;">
            </div>
            <button type="submit" class="rdm-btn rdm-btn-primary">
                <i data-lucide="save" style="width:16px;height:16px;"></i> Simpan Semua Data Wali Kelas
            </button>
        </div>

        <div style="overflow-x:auto;">
            <table class="rdm-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Siswa</th>
                        <th style="width:115px;">Sikap Spiritual</th>
                        <th style="width:115px;">Sikap Sosial</th>
                        <th style="width:65px;">Sakit</th>
                        <th style="width:65px;">Izin</th>
                        <th style="width:65px;">Alpa</th>
                        <th>Catatan Wali Kelas</th>
                        <th style="width:185px;">Keputusan / Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $i => $s):
                        $sid = (int)$s['id'];
                        $w   = $walasMap[$sid] ?? null;
                        $ab  = $absenMap[$sid] ?? ['sakit' => 0, 'izin' => 0, 'alpa' => 0];
                        $sp  = $w['sikap_spiritual'] ?? 'Baik';
                        $so  = $w['sikap_sosial'] ?? 'Baik';
                        $sk  = $w ? (int)$w['sakit'] : (int)($ab['sakit'] ?? 0);
                        $iz  = $w ? (int)$w['izin'] : (int)($ab['izin'] ?? 0);
                        $al  = $w ? (int)$w['alpa'] : (int)($ab['alpa'] ?? 0);
                        $cat = $w['catatan_walas'] ?? 'Tingkatkan terus semangat belajar dan pertahankan akhlak mulia.';
                        $sts = $w['status_kenaikan'] ?? 'Naik ke Kelas Berikutnya';
                    ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($s['nama']); ?></strong>
                            <input type="hidden" name="siswa_id[]" value="<?php echo $sid; ?>">
                        </td>
                        <td>
                            <select name="sikap_spiritual[]" class="rdm-input">
                                <?php foreach (['Sangat Baik', 'Baik', 'Cukup'] as $opt): ?>
                                    <option value="<?php echo $opt; ?>" <?php echo ($sp === $opt) ? 'selected' : ''; ?>><?php echo $opt; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select name="sikap_sosial[]" class="rdm-input">
                                <?php foreach (['Sangat Baik', 'Baik', 'Cukup'] as $opt): ?>
                                    <option value="<?php echo $opt; ?>" <?php echo ($so === $opt) ? 'selected' : ''; ?>><?php echo $opt; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="number" min="0" name="sakit[]" value="<?php echo $sk; ?>" class="rdm-input"></td>
                        <td><input type="number" min="0" name="izin[]" value="<?php echo $iz; ?>" class="rdm-input"></td>
                        <td><input type="number" min="0" name="alpa[]" value="<?php echo $al; ?>" class="rdm-input"></td>
                        <td><input type="text" name="catatan_walas[]" value="<?php echo htmlspecialchars($cat); ?>" class="rdm-input" style="min-width:200px;"></td>
                        <td>
                            <select name="status_kenaikan[]" class="rdm-input">
                                <?php foreach (['Naik ke Kelas Berikutnya', 'Lulus', 'Tinggal di Kelas Ini', 'Semester Ganjil (Berjalan)'] as $stOpt): ?>
                                    <option value="<?php echo $stOpt; ?>" <?php echo ($sts === $stOpt) ? 'selected' : ''; ?>><?php echo $stOpt; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>

<?php include __DIR__ . '/_layout_end.php'; ?>
