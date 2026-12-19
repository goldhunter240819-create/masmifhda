<?php
$page_title = 'Rekap & Tutup Buku Tabungan';
include __DIR__ . '/_layout_top.php';

$totalSetorSum = 0;
$totalTarikSum = 0;
$totalSaldoSum = 0;
foreach ($rekapRows as $r) {
    $totalSetorSum += (float)$r['total_setor'];
    $totalTarikSum += (float)$r['total_tarik'];
    $totalSaldoSum += (float)$r['saldo'];
}
$selectedQuery = !empty($selectedKelasIds) ? http_build_query(['kelas_ids' => $selectedKelasIds]) : '';
?>

<div class="elite-page-header" style="background: linear-gradient(135deg, #064e3b 0%, #0f766e 100%);">
    <div class="header-bg-shapes"></div>
    <div class="header-content-inner">
        <div>
            <span class="header-badge" style="background: rgba(255,255,255,0.16); color: #d1fae5; border-color: rgba(255,255,255,0.28);">
                TUTUP BUKU &amp; PENCAIRAN PER KELAS
            </span>
            <div class="header-text-premium">
                <h1 style="color:#fff;"><i data-lucide="book-check" style="color:#6ee7b7;"></i> Rekap &amp; Tutup Buku Tabungan</h1>
                <p style="color: rgba(255,255,255,0.82);">Pilih kelas tertentu untuk melihat rekap saldo, cetak berita acara TTD, dan mutasikan keluar akhir semester</p>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($message)): ?>
<div style="background: <?= $status === 'success' ? '#ecfdf5' : '#fff1f2' ?>; border: 1px solid <?= $status === 'success' ? '#a7f3d0' : '#fecdd3' ?>; color: <?= $status === 'success' ? '#065f46' : '#9f1239' ?>; padding: 14px 18px; border-radius: 16px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; font-weight: 700;">
    <i data-lucide="<?= $status === 'success' ? 'check-circle' : 'alert-circle' ?>"></i>
    <span><?= htmlspecialchars($message) ?></span>
</div>
<?php endif; ?>

<!-- Langkah 1: Pilih Kelas (Multi-Checkbox) -->
<div class="z-panel" style="border-radius: 22px; margin-bottom: 20px;">
    <div class="z-panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div class="z-panel-title">
            <i data-lucide="check-square"></i>
            <span>1. Pilih Kelas yang Akan Direkap / Tutup Buku</span>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="button" onclick="toggleAllKelas(true)" class="e-btn" style="background:#f1f5f9; color:#334155; font-size:0.76rem; padding:6px 12px;">Pilih Semua</button>
            <button type="button" onclick="toggleAllKelas(false)" class="e-btn" style="background:#f1f5f9; color:#64748b; font-size:0.76rem; padding:6px 12px;">Reset Pilihan</button>
        </div>
    </div>
    <form method="GET" action="<?= base_url('admin/tabungan/tutup-buku') ?>" style="padding: 18px 20px;">
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 10px; margin-bottom: 16px;">
            <?php foreach ($kelas_summary as $ks): ?>
                <?php $checked = in_array((int)$ks['id'], $selectedKelasIds, true); ?>
                <label style="display:flex; align-items:flex-start; gap:10px; padding:12px 14px; border-radius:14px; border:1.5px solid <?= $checked ? '#059669' : '#e2e8f0' ?>; background:<?= $checked ? '#ecfdf5' : '#f8fafc' ?>; cursor:pointer; transition:0.15s;">
                    <input type="checkbox" class="chk-kelas-tb" name="kelas_ids[]" value="<?= (int)$ks['id'] ?>" <?= $checked ? 'checked' : '' ?> style="margin-top:3px; width:16px; height:16px; accent-color:#059669;">
                    <div style="min-width:0; flex:1;">
                        <div style="font-weight:800; color:#0f172a; font-size:0.9rem;"><?= htmlspecialchars($ks['nama_kelas']) ?></div>
                        <div style="font-size:0.74rem; color:#64748b; margin-top:2px;">
                            <?= (int)$ks['jumlah_rekening'] ?> rekening • <b style="color:#059669;">Rp <?= number_format((float)$ks['total_saldo'], 0, ',', '.') ?></b>
                        </div>
                    </div>
                </label>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="e-btn e-btn-primary" style="background: linear-gradient(135deg, #059669 0%, #047857 100%); padding: 10px 20px; font-weight: 800;">
            <i data-lucide="search"></i> Tampilkan Rekap Kelas Terpilih
        </button>
    </form>
</div>

<?php if (!empty($selectedKelasIds)): ?>
<!-- Langkah 2: Rekap & Eksekusi Tutup Buku -->
<div class="z-panel" style="border-radius: 22px; margin-bottom: 24px;">
    <div class="z-panel-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div class="z-panel-title">
            <i data-lucide="file-spreadsheet"></i>
            <span>2. Rekap Saldo Kelas Terpilih (<?= count($rekapRows) ?> Siswa)</span>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="<?= base_url('admin/tabungan/tutup-buku/cetak?' . $selectedQuery . '&export=excel') ?>" class="e-btn" style="background:#059669; color:#fff; font-weight:800; font-size:0.8rem; padding:8px 14px; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                <i data-lucide="file-down" style="width:15px;height:15px;"></i> Unduh Excel
            </a>
            <a href="<?= base_url('admin/tabungan/tutup-buku/cetak?' . $selectedQuery) ?>" target="_blank" class="e-btn" style="background:#2563eb; color:#fff; font-weight:800; font-size:0.8rem; padding:8px 14px; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                <i data-lucide="printer" style="width:15px;height:15px;"></i> Cetak Rekap &amp; TTD
            </a>
        </div>
    </div>

    <!-- Ringkasan Angka -->
    <div style="padding: 16px 20px; display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px; background:#f8fafc; border-bottom:1px solid #e2e8f0;">
        <div style="background:#fff; padding:12px 16px; border-radius:14px; border:1px solid #e2e8f0;">
            <div style="font-size:0.74rem; color:#64748b; font-weight:700;">Total Setoran</div>
            <div style="font-size:1.25rem; font-weight:900; color:#059669;">Rp <?= number_format($totalSetorSum, 0, ',', '.') ?></div>
        </div>
        <div style="background:#fff; padding:12px 16px; border-radius:14px; border:1px solid #e2e8f0;">
            <div style="font-size:0.74rem; color:#64748b; font-weight:700;">Total Penarikan Sebelumnya</div>
            <div style="font-size:1.25rem; font-weight:900; color:#e11d48;">Rp <?= number_format($totalTarikSum, 0, ',', '.') ?></div>
        </div>
        <div style="background:#fff; padding:12px 16px; border-radius:14px; border:1px solid #a7f3d0;">
            <div style="font-size:0.74rem; color:#065f46; font-weight:700;">Sisa Saldo Siap Tutup Buku</div>
            <div style="font-size:1.25rem; font-weight:900; color:#047857;">Rp <?= number_format($totalSaldoSum, 0, ',', '.') ?></div>
        </div>
    </div>

    <!-- Form Proses Tutup Buku -->
    <?php if (!empty($rekapRows)): ?>
    <form method="POST" action="<?= base_url('admin/tabungan/tutup-buku') ?>" style="padding: 16px 20px; background:#fffbeb; border-bottom:1px solid #fde68a;" onsubmit="return confirm('Yakin memproses Tutup Buku untuk kelas yang dipilih?');">
        <input type="hidden" name="action" value="proses_tutup_buku">
        <?php foreach ($selectedKelasIds as $kid): ?>
            <input type="hidden" name="kelas_ids[]" value="<?= (int)$kid ?>">
        <?php endforeach; ?>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:12px; align-items:end;">
            <div>
                <label style="display:block; font-size:0.76rem; font-weight:800; color:#78350f; margin-bottom:4px;">Judul Arsip Tutup Buku</label>
                <input type="text" name="judul" class="z-field" value="Tutup Buku Tabungan Akhir Semester Ganjil 2026/2027" required>
            </div>
            <div>
                <label style="display:block; font-size:0.76rem; font-weight:800; color:#78350f; margin-bottom:4px;">Keterangan Mutasi</label>
                <input type="text" name="keterangan" class="z-field" value="Tutup Buku & Mutasi Keluar Akhir Semester" required>
            </div>
            <div>
                <label style="display:block; font-size:0.76rem; font-weight:800; color:#78350f; margin-bottom:4px;">Tindakan Saldo</label>
                <select name="mode_tutup" class="z-field" style="font-weight:700;">
                    <option value="mutasi_keluar">Simpan Rekap + Mutasi Keluar (Saldo jadi Rp 0)</option>
                    <option value="rekap_saja">Simpan Arsip Rekap Saja (Saldo tidak diubah)</option>
                </select>
            </div>
            <div>
                <button type="submit" class="e-btn" style="width:100%; background:linear-gradient(135deg, #d97706 0%, #b45309 100%); color:#fff; font-weight:800; padding:11px 16px; border:none; cursor:pointer;">
                    <i data-lucide="archive"></i> Proses Tutup Buku Sekarang
                </button>
            </div>
        </div>
    </form>
    <?php endif; ?>

    <!-- Tabel Detail -->
    <div class="z-table-wrap">
        <table>
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th>Nama Siswa &amp; NIS</th>
                    <th>Kelas</th>
                    <th style="text-align:right;">Total Setor</th>
                    <th style="text-align:right;">Total Tarik</th>
                    <th style="text-align:right;">Sisa Saldo</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rekapRows)): ?>
                    <tr><td colspan="6" style="text-align:center; padding:30px; color:#64748b;">Tidak ada rekening siswa di kelas yang dipilih.</td></tr>
                <?php else: ?>
                    <?php foreach ($rekapRows as $i => $rw): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <div style="font-weight:800; color:#0f172a;"><?= htmlspecialchars($rw['nama_siswa']) ?></div>
                            <div style="font-size:0.75rem; color:#64748b;">NIS: <?= htmlspecialchars($rw['nis'] ?: '-') ?></div>
                        </td>
                        <td><span class="pill pill-blue"><?= htmlspecialchars($rw['nama_kelas']) ?></span></td>
                        <td style="text-align:right; font-weight:700; color:#059669;">Rp <?= number_format((float)$rw['total_setor'], 0, ',', '.') ?></td>
                        <td style="text-align:right; font-weight:700; color:#e11d48;">Rp <?= number_format((float)$rw['total_tarik'], 0, ',', '.') ?></td>
                        <td style="text-align:right; font-weight:900; color:#0f172a;">Rp <?= number_format((float)$rw['saldo'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Langkah 3: Riwayat Arsip Tutup Buku -->
<div class="z-panel" style="border-radius: 22px;">
    <div class="z-panel-head">
        <div class="z-panel-title">
            <i data-lucide="archive"></i>
            <span>3. Riwayat Arsip Tutup Buku</span>
        </div>
    </div>
    <div class="z-table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode &amp; Tanggal</th>
                    <th>Judul &amp; Kelas</th>
                    <th>Mode</th>
                    <th style="text-align:right;">Total Saldo</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatBatches)): ?>
                    <tr><td colspan="5" style="text-align:center; padding:30px; color:#64748b;">Belum ada riwayat tutup buku yang disimpan.</td></tr>
                <?php else: ?>
                    <?php foreach ($riwayatBatches as $b): ?>
                    <tr>
                        <td>
                            <div style="font-weight:800; color:#0f172a; font-family:monospace;"><?= htmlspecialchars($b['kode_batch']) ?></div>
                            <div style="font-size:0.74rem; color:#64748b;"><?= date('d/m/Y H:i', strtotime($b['created_at'])) ?> • <?= htmlspecialchars($b['created_by'] ?: '-') ?></div>
                        </td>
                        <td>
                            <div style="font-weight:700; color:#0f172a;"><?= htmlspecialchars($b['judul']) ?></div>
                            <div style="font-size:0.76rem; color:#0369a1; font-weight:700;">Kelas: <?= htmlspecialchars($b['kelas_nama']) ?> (<?= (int)$b['jumlah_siswa'] ?> siswa)</div>
                        </td>
                        <td>
                            <?php if ($b['mode_tutup'] === 'mutasi_keluar'): ?>
                                <span class="pill" style="background:#fef3c7; color:#b45309; font-weight:800;">Mutasi Keluar (Rp 0)</span>
                            <?php else: ?>
                                <span class="pill pill-blue">Arsip Rekap Saja</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right; font-weight:900; color:#059669;">Rp <?= number_format((float)$b['total_saldo'], 0, ',', '.') ?></td>
                        <td style="text-align:right; white-space:nowrap;">
                            <div style="display:inline-flex; gap:6px;">
                                <a href="<?= base_url('admin/tabungan/tutup-buku/cetak?batch_id=' . (int)$b['id'] . '&export=excel') ?>" class="e-btn" style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; font-size:0.74rem; padding:6px 10px; text-decoration:none;">Excel</a>
                                <a href="<?= base_url('admin/tabungan/tutup-buku/cetak?batch_id=' . (int)$b['id']) ?>" target="_blank" class="e-btn" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:0.74rem; padding:6px 10px; text-decoration:none;">Cetak TTD</a>
                                <form method="POST" action="<?= base_url('admin/tabungan/tutup-buku') ?>" style="display:inline;" onsubmit="return confirm('Batalkan tutup buku ini? Jika sebelumnya Mutasi Keluar, saldo siswa akan dikembalikan!');">
                                    <input type="hidden" name="action" value="rollback_batch">
                                    <input type="hidden" name="batch_id" value="<?= (int)$b['id'] ?>">
                                    <button type="submit" class="e-btn" style="background:#fff1f2; color:#be123c; border:1px solid #fecdd3; font-size:0.74rem; padding:6px 10px; cursor:pointer;">Batalkan</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function toggleAllKelas(state) {
    document.querySelectorAll('.chk-kelas-tb').forEach(cb => cb.checked = state);
}
</script>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
