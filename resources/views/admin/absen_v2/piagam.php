<?php
$basePiagamUrl = base_url('admin/absen_v2/piagam');
$cetakBaseParams = [
    'mode'     => $mode,
    'bulan'    => $bulan,
    'tahun'    => $tahun,
    'semester' => $semester,
    'kelas_id' => $kelas_id,
];
?>
<div class="siakad-container">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="z-main">
        <header class="z-header" style="height: 80px; padding: 0 2rem; background: rgba(255,255,255,0.8); backdrop-filter: blur(20px); border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100;">
            <div class="z-header-left" style="display:flex;align-items:center;gap:15px;">
                <button class="z-hamburger" onclick="zToggleSidebar()" style="background:none;border:none;cursor:pointer;color:#64748b;">
                    <i data-lucide="menu"></i>
                </button>
                <div class="header-breadcrumb" style="display:flex;align-items:center;gap:10px;font-size:0.9rem;">
                    <span style="font-weight:800;letter-spacing:1px;font-size:0.8rem;color:#0ea5e9;">ABSEN V2</span>
                    <i data-lucide="chevron-right" style="width:14px;color:#cbd5e1;"></i>
                    <span style="font-weight:700;color:#1e293b;">Piagam Penghargaan Siswa</span>
                </div>
            </div>
            <div class="z-header-right" style="display:flex;align-items:center;gap:1.5rem;">
                <a href="<?php echo base_url('portal'); ?>" style="display:flex;align-items:center;gap:8px;padding:6px 16px;border-radius:100px;border:1px solid #bfdbfe;background:#eff6ff;color:#3b82f6;font-size:0.75rem;font-weight:800;text-decoration:none;transition:0.2s;white-space:nowrap;">
                    <i data-lucide="layout-grid" style="width:14px;height:14px;"></i> Portal HUB
                </a>
                <div class="z-header-user" style="display:flex;align-items:center;gap:12px;">
                    <div class="z-user-info" style="text-align: right;">
                        <div class="name" style="font-weight:800;font-size:0.85rem;color:#0f172a;line-height:1.2;"><?php echo isset($nama) ? htmlspecialchars($nama) : 'Administrator'; ?></div>
                        <div class="role" style="font-size:0.7rem;color:#64748b;">Administrator</div>
                    </div>
                    <?php $usr_initial = isset($initial) && !empty($initial) ? $initial : (isset($nama) ? strtoupper(substr($nama,0,2)) : 'AD'); ?>
                    <div class="z-avatar-premium" style="width:36px;height:36px;color:white;border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:800;background:linear-gradient(135deg, #0ea5e9, #0284c7);box-shadow:0 4px 12px rgba(14,165,233,0.2);"><?php echo htmlspecialchars($usr_initial); ?></div>
                </div>
                <a href="<?php echo base_url('logout'); ?>" style="width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:10px;background:#fef2f2;color:#ef4444;text-decoration:none;transition:0.2s;border:1px solid #fee2e2;">
                    <i data-lucide="log-out" style="width:18px;height:18px;"></i>
                </a>
            </div>
        </header>

        <div class="z-scroll" style="padding: 2rem;">
<div class="elite-page-header" style="background: linear-gradient(135deg, #0ea5e9, #0284c7); padding: 2rem 2.5rem; border-radius: var(--z-radius, 12px); margin-bottom: 1.5rem; color: white; position: relative; overflow: hidden;">
    <div class="header-bg-shapes" style="position: absolute; inset: 0; background-image: radial-gradient(rgba(255,255,255,0.4) 1px, transparent 1px); background-size: 20px 20px; opacity: 0.15; pointer-events: none;"></div>
    <div style="position: relative; z-index: 2; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <h1 style="font-size: 1.75rem; font-weight: 800; margin: 0 0 0.4rem 0; color:white; display:flex; align-items:center; gap:10px;">
                <i data-lucide="award"></i> Piagam Penghargaan Kehadiran Siswa
            </h1>
            <p style="margin:0; color:rgba(255,255,255,0.92); font-size:0.92rem;">
                Penghargaan otomatis Juara 1–3 (Emas, Perak, Perunggu) berdasarkan persentase kehadiran efektif &amp; kedisiplinan jam masuk.
            </p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <span style="background:rgba(255,255,255,0.22); color:#fff; padding:6px 12px; border-radius:8px; font-size:0.82rem; font-weight:700;">
                <?php echo htmlspecialchars($periodeLabel); ?>
            </span>
            <span style="background:#fff; color:#0284c7; padding:6px 12px; border-radius:8px; font-size:0.82rem; font-weight:800;">
                <?php echo (int)$totalEffective; ?> Hari Efektif
            </span>
        </div>
    </div>
</div>

<!-- Mode Switcher & Filter -->
<div class="z-card" style="padding:1.25rem; margin-bottom:1.5rem;">
    <div style="display:flex; gap:8px; margin-bottom:1rem; flex-wrap:wrap; border-bottom:1px solid #e2e8f0; padding-bottom:0.85rem;">
        <a href="<?php echo $basePiagamUrl . '?mode=bulanan&bulan=' . $bulan . '&tahun=' . $tahun . '&kelas_id=' . urlencode($kelas_id); ?>"
           style="padding:8px 16px; border-radius:10px; font-weight:700; font-size:0.85rem; text-decoration:none; display:inline-flex; align-items:center; gap:6px; <?php echo ($mode === 'bulanan') ? 'background:linear-gradient(135deg,#0ea5e9,#0284c7); color:#fff;' : 'background:#f1f5f9; color:#475569;'; ?>">
            <i data-lucide="calendar" style="width:15px;height:15px;"></i> Piagam Per Bulan
        </a>
        <a href="<?php echo $basePiagamUrl . '?mode=semester&semester=' . $semester . '&kelas_id=' . urlencode($kelas_id); ?>"
           style="padding:8px 16px; border-radius:10px; font-weight:700; font-size:0.85rem; text-decoration:none; display:inline-flex; align-items:center; gap:6px; <?php echo ($mode === 'semester') ? 'background:linear-gradient(135deg,#0ea5e9,#0284c7); color:#fff;' : 'background:#f1f5f9; color:#475569;'; ?>">
            <i data-lucide="trophy" style="width:15px;height:15px;"></i> Piagam Final Per Semester
        </a>
    </div>

    <form method="GET" action="<?php echo $basePiagamUrl; ?>" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
        <input type="hidden" name="mode" value="<?php echo htmlspecialchars($mode); ?>">

        <?php if ($mode === 'bulanan'): ?>
        <div>
            <label style="display:block; font-size:0.75rem; font-weight:700; color:#64748b; margin-bottom:4px;">Bulan</label>
            <select name="bulan" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:0.85rem;">
                <?php foreach ($namaBulan as $num => $nm): ?>
                    <option value="<?php echo $num; ?>" <?php echo ($bulan === $num) ? 'selected' : ''; ?>><?php echo $nm; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="display:block; font-size:0.75rem; font-weight:700; color:#64748b; margin-bottom:4px;">Tahun</label>
            <input type="number" name="tahun" value="<?php echo (int)$tahun; ?>" min="2020" max="2035" style="width:95px; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:0.85rem;">
        </div>
        <?php else: ?>
        <div>
            <label style="display:block; font-size:0.75rem; font-weight:700; color:#64748b; margin-bottom:4px;">Semester</label>
            <select name="semester" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:0.85rem;">
                <option value="1" <?php echo ($semester === 1) ? 'selected' : ''; ?>>Semester Ganjil (Jul–Des)</option>
                <option value="2" <?php echo ($semester === 2) ? 'selected' : ''; ?>>Semester Genap (Jan–Jun)</option>
            </select>
        </div>
        <?php endif; ?>

        <div>
            <label style="display:block; font-size:0.75rem; font-weight:700; color:#64748b; margin-bottom:4px;">Filter Kelas</label>
            <select name="kelas_id" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:0.85rem;">
                <option value="">-- Semua Kelas (Tingkat Madrasah) --</option>
                <?php foreach ($kelasList as $k): ?>
                    <option value="<?php echo $k['id']; ?>" <?php echo ((string)$kelas_id === (string)$k['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($k['nama_kelas']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" style="background:linear-gradient(135deg,#0ea5e9,#0284c7); color:#fff; border:none; padding:9px 18px; border-radius:8px; font-weight:700; font-size:0.85rem; cursor:pointer;">
            Tampilkan Peringkat
        </button>

        <?php if (!empty($top3)): ?>
        <a href="<?php echo base_url('admin/absen_v2/piagam/cetak?' . http_build_query($cetakBaseParams + ['rank' => 0])); ?>" target="_blank"
           style="margin-left:auto; background:linear-gradient(135deg,#d97706,#b45309); color:#fff; padding:9px 18px; border-radius:8px; font-weight:800; font-size:0.85rem; text-decoration:none; display:inline-flex; align-items:center; gap:7px; box-shadow:0 4px 12px rgba(180,83,9,0.28);">
            <i data-lucide="printer" style="width:16px;height:16px;"></i> Cetak Semua Piagam (Juara 1–3)
        </a>
        <?php endif; ?>
    </form>
</div>

<!-- Podium Juara 1-3 (Emas, Perak, Perunggu) -->
<?php
$themes = [
    1 => ['label' => 'JUARA 1 (EMAS)',    'bg' => 'linear-gradient(135deg,#fef9c3,#fde047)', 'border' => '#d4af37', 'badgeBg' => '#b45309', 'medal' => '🥇'],
    2 => ['label' => 'JUARA 2 (PERAK)',   'bg' => 'linear-gradient(135deg,#f8fafc,#e2e8f0)', 'border' => '#94a3b8', 'badgeBg' => '#475569', 'medal' => '🥈'],
    3 => ['label' => 'JUARA 3 (PERUNGGU)','bg' => 'linear-gradient(135deg,#ffedd5,#fdba74)', 'border' => '#cd7f32', 'badgeBg' => '#9a3412', 'medal' => '🥉'],
];
?>
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(270px, 1fr)); gap:1.25rem; margin-bottom:1.5rem;">
    <?php foreach ([1, 2, 3] as $pos):
        $w = $top3[$pos - 1] ?? null;
        $t = $themes[$pos];
    ?>
    <div class="z-card" style="padding:1.35rem; border:2px solid <?php echo $t['border']; ?>; position:relative; overflow:hidden;">
        <div style="position:absolute; top:0; left:0; right:0; height:6px; background:<?php echo $t['bg']; ?>;"></div>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.85rem;">
            <span style="background:<?php echo $t['badgeBg']; ?>; color:#fff; padding:4px 11px; border-radius:999px; font-size:0.74rem; font-weight:800; letter-spacing:0.4px;">
                <?php echo $t['medal'] . ' ' . $t['label']; ?>
            </span>
            <?php if ($w): ?>
                <span style="font-size:1.15rem; font-weight:900; color:#059669;"><?php echo $w['persentase']; ?>%</span>
            <?php endif; ?>
        </div>

        <?php if ($w): ?>
            <div style="font-size:1.08rem; font-weight:800; color:#0f172a; margin-bottom:3px;"><?php echo htmlspecialchars($w['nama']); ?></div>
            <div style="font-size:0.82rem; color:#64748b; margin-bottom:12px;">
                NIS: <code><?php echo htmlspecialchars($w['nis']); ?></code> • Kelas <strong><?php echo htmlspecialchars($w['nama_kelas']); ?></strong>
            </div>
            <div style="display:flex; gap:10px; font-size:0.78rem; color:#334155; background:#f8fafc; padding:8px 10px; border-radius:8px; margin-bottom:14px;">
                <span>Hadir: <strong><?php echo $w['hadir']; ?>/<?php echo $w['total_efektif']; ?></strong></span>
                <span>•</span>
                <span>Avg Masuk: <strong><?php echo ($w['avg_jam_masuk'] !== '23:59:59') ? substr($w['avg_jam_masuk'], 0, 5) : '-'; ?></strong></span>
            </div>
            <a href="<?php echo base_url('admin/absen_v2/piagam/cetak?' . http_build_query($cetakBaseParams + ['rank' => $pos])); ?>" target="_blank"
               style="width:100%; display:inline-flex; justify-content:center; align-items:center; gap:6px; padding:9px 14px; border-radius:8px; background:<?php echo $t['badgeBg']; ?>; color:#fff; font-weight:700; font-size:0.82rem; text-decoration:none;">
                <i data-lucide="printer" style="width:15px;height:15px;"></i> Cetak Piagam <?php echo $t['label']; ?>
            </a>
        <?php else: ?>
            <div style="color:#94a3b8; font-size:0.85rem; padding:1rem 0;">Belum ada data siswa pada periode ini.</div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<!-- Tabel Top 10 Peringkat -->
<div class="z-card" style="padding:1.25rem;">
    <h3 style="margin:0 0 1rem 0; font-size:1rem; font-weight:800; color:#0f172a; display:flex; align-items:center; gap:8px;">
        <i data-lucide="list-ordered" style="color:#0284c7;"></i> 10 Besar Peringkat Kehadiran Siswa
    </h3>
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:0.85rem;">
            <thead>
                <tr style="background:#f8fafc; border-bottom:2px solid #e2e8f0; color:#475569;">
                    <th style="padding:10px; text-align:center;">Rank</th>
                    <th style="padding:10px; text-align:left;">NIS</th>
                    <th style="padding:10px; text-align:left;">Nama Siswa</th>
                    <th style="padding:10px; text-align:left;">Kelas</th>
                    <th style="padding:10px; text-align:center;">Hadir</th>
                    <th style="padding:10px; text-align:center;">Alpa/Bolos</th>
                    <th style="padding:10px; text-align:center;">Avg Masuk</th>
                    <th style="padding:10px; text-align:center;">Persentase</th>
                    <th style="padding:10px; text-align:right;">Piagam</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($top10)): ?>
                <tr><td colspan="9" style="text-align:center; padding:1.5rem; color:#64748b;">Tidak ada data kehadiran pada periode ini.</td></tr>
                <?php else: foreach ($top10 as $idx => $s): $rk = $idx + 1; ?>
                <tr style="border-bottom:1px solid #f1f5f9;">
                    <td style="padding:10px; text-align:center; font-weight:800;">
                        <?php echo ($rk <= 3) ? ($themes[$rk]['medal'] . ' #' . $rk) : '#' . $rk; ?>
                    </td>
                    <td style="padding:10px;"><code><?php echo htmlspecialchars($s['nis']); ?></code></td>
                    <td style="padding:10px;"><strong><?php echo htmlspecialchars($s['nama']); ?></strong></td>
                    <td style="padding:10px;"><?php echo htmlspecialchars($s['nama_kelas']); ?></td>
                    <td style="padding:10px; text-align:center; color:#059669; font-weight:700;"><?php echo $s['hadir']; ?> / <?php echo $s['total_efektif']; ?></td>
                    <td style="padding:10px; text-align:center; color:#dc2626;"><?php echo $s['alpa'] + $s['bolos']; ?></td>
                    <td style="padding:10px; text-align:center;"><?php echo ($s['avg_jam_masuk'] !== '23:59:59') ? substr($s['avg_jam_masuk'], 0, 5) : '-'; ?></td>
                    <td style="padding:10px; text-align:center;"><strong><?php echo $s['persentase']; ?>%</strong></td>
                    <td style="padding:10px; text-align:right;">
                        <a href="<?php echo base_url('admin/absen_v2/piagam/cetak?' . http_build_query($cetakBaseParams + ['rank' => $rk])); ?>" target="_blank"
                           style="padding:5px 11px; border-radius:7px; background:#eff6ff; color:#0284c7; border:1px solid #bfdbfe; font-weight:700; font-size:0.78rem; text-decoration:none;">
                            Cetak
                        </a>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Pengaturan Tanda Tangan & Nomor Piagam -->
<?php
$ttdFileUrl = !empty($ttdConfig['file']) ? base_url('public/uploads/' . $ttdConfig['file']) . '?v=' . time() : '';
$kepalaNama = $institusi['nama_kepala'] ?? 'Kepala Madrasah';
$kepalaNip  = $institusi['nip_kepala'] ?? '-';
?>
<div class="z-card" style="padding:1.25rem; margin-top:1.5rem;">
    <h3 style="margin:0 0 1rem 0; font-size:1rem; font-weight:800; color:#0f172a; display:flex; align-items:center; gap:8px;">
        <i data-lucide="pen-tool" style="color:#0284c7;"></i> Pengaturan Tanda Tangan &amp; Nomor Piagam
    </h3>
    <form method="POST" action="<?php echo base_url('admin/absen_v2/piagam/simpan-ttd'); ?>" enctype="multipart/form-data"
          style="display:grid; grid-template-columns: 1.4fr 1fr; gap:1.5rem; align-items:start;">
        <input type="hidden" name="return_url" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/admin/absen_v2/piagam'); ?>">

        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:12px;">
            <div style="grid-column: 1 / -1;">
                <label style="display:inline-flex; align-items:center; gap:8px; font-size:0.85rem; font-weight:700; color:#0f172a; cursor:pointer;">
                    <input type="checkbox" name="show_ttd" id="chkShowTtd" value="1" <?php echo !empty($ttdConfig['show_ttd']) ? 'checked' : ''; ?> onchange="updateTtdPreview()">
                    Tampilkan Tanda Tangan Kepala Madrasah di Piagam
                </label>
            </div>

            <div>
                <label style="display:block; font-size:0.75rem; font-weight:700; color:#64748b; margin-bottom:4px;">Tinggi TTD (<span id="lblH"><?php echo (int)$ttdConfig['height']; ?></span> px)</label>
                <input type="range" name="height" id="rngH" min="30" max="150" value="<?php echo (int)$ttdConfig['height']; ?>" oninput="updateTtdPreview()" style="width:100%;">
            </div>

            <div>
                <label style="display:block; font-size:0.75rem; font-weight:700; color:#64748b; margin-bottom:4px;">Geser Kiri / Kanan (<span id="lblX"><?php echo (int)$ttdConfig['offset_x']; ?></span> px)</label>
                <input type="range" name="offset_x" id="rngX" min="-80" max="80" value="<?php echo (int)$ttdConfig['offset_x']; ?>" oninput="updateTtdPreview()" style="width:100%;">
            </div>

            <div>
                <label style="display:block; font-size:0.75rem; font-weight:700; color:#64748b; margin-bottom:4px;">Geser Atas / Bawah (<span id="lblY"><?php echo (int)$ttdConfig['offset_y']; ?></span> px)</label>
                <input type="range" name="offset_y" id="rngY" min="-60" max="60" value="<?php echo (int)$ttdConfig['offset_y']; ?>" oninput="updateTtdPreview()" style="width:100%;">
            </div>

            <div>
                <label style="display:block; font-size:0.75rem; font-weight:700; color:#64748b; margin-bottom:4px;">Nomor Piagam Default</label>
                <input type="text" name="nomor" value="<?php echo htmlspecialchars($ttdConfig['nomor']); ?>" style="width:100%; padding:7px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:0.84rem;">
            </div>

            <div>
                <label style="display:block; font-size:0.75rem; font-weight:700; color:#64748b; margin-bottom:4px;">Tanggal Cetak</label>
                <input type="date" name="tanggal" value="<?php echo htmlspecialchars($ttdConfig['tanggal']); ?>" style="width:100%; padding:7px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:0.84rem;">
            </div>

            <div>
                <label style="display:block; font-size:0.75rem; font-weight:700; color:#64748b; margin-bottom:4px;">Ganti File TTD (PNG/JPG)</label>
                <input type="file" name="ttd_file" accept="image/png,image/jpeg,image/webp" style="width:100%; font-size:0.8rem;">
            </div>

            <div style="grid-column: 1 / -1; display:flex; gap:10px; align-items:center;">
                <button type="submit" style="background:linear-gradient(135deg,#0ea5e9,#0284c7); color:#fff; border:none; padding:9px 18px; border-radius:8px; font-weight:700; font-size:0.84rem; cursor:pointer;">
                    Simpan Pengaturan TTD
                </button>
                <button type="button" onclick="resetTtdDefault()" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:8px 14px; border-radius:8px; font-weight:700; font-size:0.82rem; cursor:pointer;">
                    Reset Posisi
                </button>
            </div>
        </div>

        <!-- Live Mini Preview TTD -->
        <div style="border:1px dashed #cbd5e1; border-radius:12px; padding:1rem 1.25rem; background:#fffbeb; text-align:left; font-family:sans-serif; font-size:12px;">
            <div style="font-size:0.72rem; font-weight:800; color:#b45309; text-transform:uppercase; margin-bottom:8px;">Pratinjau Posisi TTD di Piagam</div>
            <div><?php echo htmlspecialchars($institusi['kota'] ?? 'Lampung Barat'); ?>, <?php echo date('d F Y', strtotime($ttdConfig['tanggal'])); ?></div>
            <div>Kepala Madrasah,</div>
            <div style="height:64px; position:relative; display:flex; align-items:center;">
                <?php if ($ttdFileUrl): ?>
                <img id="ttdPreviewImg" src="<?php echo $ttdFileUrl; ?>" alt="TTD"
                     style="height:<?php echo (int)$ttdConfig['height']; ?>px; width:auto; position:relative; transform:translate(<?php echo (int)$ttdConfig['offset_x']; ?>px, <?php echo (int)$ttdConfig['offset_y']; ?>px); display:<?php echo !empty($ttdConfig['show_ttd']) ? 'block' : 'none'; ?>; pointer-events:none;">
                <?php endif; ?>
            </div>
            <div style="font-weight:800; text-decoration:underline; font-size:13px; position:relative; z-index:2;"><?php echo htmlspecialchars($kepalaNama); ?></div>
        </div>
    </form>
</div>

<script>
function updateTtdPreview() {
    var show = document.getElementById('chkShowTtd').checked;
    var h = document.getElementById('rngH').value;
    var x = document.getElementById('rngX').value;
    var y = document.getElementById('rngY').value;
    document.getElementById('lblH').textContent = h;
    document.getElementById('lblX').textContent = x;
    document.getElementById('lblY').textContent = y;
    var img = document.getElementById('ttdPreviewImg');
    if (img) {
        img.style.display = show ? 'block' : 'none';
        img.style.height = h + 'px';
        img.style.transform = 'translate(' + x + 'px, ' + y + 'px)';
    }
}
function resetTtdDefault() {
    document.getElementById('chkShowTtd').checked = true;
    document.getElementById('rngH').value = 94;
    document.getElementById('rngX').value = 9;
    document.getElementById('rngY').value = 5;
    updateTtdPreview();
}
</script>
        </div>
    </div>
</div>
