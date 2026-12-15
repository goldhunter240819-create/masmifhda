<?php
$namaUser = $_SESSION['nama'] ?? ($_SESSION['username'] ?? 'Guru');
$roleLabel = ($ctx['role_id'] == 2) ? 'Guru Mapel' . (!empty($waliKelasList) ? ' & Wali Kelas' : '') : 'Administrator RDM';
$semLabel = ((int)$ctx['sem'] === 1) ? 'Ganjil' : 'Genap';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? 'Rapor Madrasah (RDM)'); ?> - MA Miftahul Huda</title>
    <link rel="icon" type="image/png" href="<?php echo \App\Core\Branding::getInstitusiFavicon(); ?>?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo base_url('public/assets/css/plus-jakarta-sans.css'); ?>">
    <script src="<?php echo base_url('public/assets/js/lucide.min.js'); ?>"></script>
    <link rel="stylesheet" href="<?php echo base_url('public/assets/css/zamrud.css?v=' . time()); ?>">
    <style>
        .rdm-badge { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:999px; font-size:0.75rem; font-weight:700; }
        .rdm-badge-ok { background:#dcfce7; color:#15803d; }
        .rdm-badge-warn { background:#fef3c7; color:#b45309; }
        .rdm-badge-info { background:#e0f2fe; color:#0369a1; }
        .rdm-table { width:100%; border-collapse:collapse; font-size:0.86rem; }
        .rdm-table th { background:#f8fafc; color:#475569; font-weight:700; text-align:left; padding:10px 12px; border-bottom:2px solid #e2e8f0; white-space:nowrap; }
        .rdm-table td { padding:10px 12px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
        .rdm-table tr:hover td { background:#f8fafc; }
        .rdm-input { width:100%; padding:7px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:0.85rem; font-family:inherit; background:#fff; }
        .rdm-input:focus { outline:none; border-color:#0ea5e9; box-shadow:0 0 0 3px rgba(14,165,233,0.15); }
        .rdm-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; border-radius:10px; font-size:0.84rem; font-weight:700; border:none; cursor:pointer; text-decoration:none; transition:all .15s; }
        .rdm-btn-primary { background:linear-gradient(135deg,#0ea5e9,#0284c7); color:#fff; }
        .rdm-btn-primary:hover { filter:brightness(1.06); }
        .rdm-btn-success { background:linear-gradient(135deg,#10b981,#059669); color:#fff; }
        .rdm-btn-amber { background:linear-gradient(135deg,#f59e0b,#d97706); color:#fff; }
        .rdm-btn-outline { background:#fff; color:#334155; border:1px solid #cbd5e1; }
        .rdm-btn-outline:hover { background:#f8fafc; }
        .rdm-alert { padding:12px 16px; border-radius:10px; margin-bottom:1.25rem; font-size:0.88rem; font-weight:600; display:flex; align-items:center; gap:10px; background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; }
    </style>
</head>
<body>
<div class="z-wrap">
    <!-- Dedicated Standalone RDM Sidebar (Terpisah dari Sidebar Portal Guru / SIAKAD) -->
    <aside class="z-sidebar" id="zSidebar">
        <div class="z-brand">
            <div class="z-logo-box">
                <i data-lucide="award"></i>
            </div>
            <div>
                <div style="font-size:1rem; font-weight:900; line-height:1.15;">MA Miftahul Huda</div>
                <div style="font-size:0.65rem; font-weight:800; letter-spacing:1px; text-transform:uppercase; opacity:0.8;">Rapor Madrasah (RDM)</div>
            </div>
            <button class="z-close-btn" onclick="zToggleSidebar()" aria-label="Tutup Menu"><i data-lucide="x"></i></button>
        </div>

        <div class="z-sidebar-scroll">
            <nav class="z-nav">
                <div class="z-nav-label">Menu Rapor Madrasah</div>
                <a href="<?php echo base_url('rdm'); ?>" class="z-nav-item <?php echo ($active_page === 'rdm_dashboard') ? 'active' : ''; ?>">
                    <i data-lucide="layout-dashboard"></i>
                    <span>Dashboard RDM</span>
                </a>
                <a href="<?php echo base_url('rdm/nilai'); ?>" class="z-nav-item <?php echo ($active_page === 'rdm_nilai') ? 'active' : ''; ?>">
                    <i data-lucide="file-spreadsheet"></i>
                    <span>Nilai Mapel &amp; Bobot</span>
                </a>

                <?php if (!empty($waliKelasList)): ?>
                <div class="z-nav-label" style="margin-top:12px;">Panel Wali Kelas</div>
                <a href="<?php echo base_url('rdm/walas'); ?>" class="z-nav-item <?php echo ($active_page === 'rdm_walas') ? 'active' : ''; ?>">
                    <i data-lucide="users"></i>
                    <span>Sikap, Absen &amp; Catatan</span>
                </a>
                <a href="<?php echo base_url('rdm/leger'); ?>" class="z-nav-item <?php echo ($active_page === 'rdm_leger') ? 'active' : ''; ?>">
                    <i data-lucide="printer"></i>
                    <span>Leger &amp; Cetak Rapor</span>
                </a>
                <?php else: ?>
                <a href="<?php echo base_url('rdm/leger'); ?>" class="z-nav-item <?php echo ($active_page === 'rdm_leger') ? 'active' : ''; ?>">
                    <i data-lucide="table-properties"></i>
                    <span>Leger Nilai Kelas</span>
                </a>
                <?php endif; ?>
            </nav>
        </div>

        <div class="z-sidebar-foot">
            <a href="<?php echo base_url('portal'); ?>" class="z-nav-item" style="border:1px solid rgba(255,255,255,0.14); border-radius:10px; margin-bottom:6px;">
                <i data-lucide="arrow-left-circle"></i>
                <span>Kembali ke Portal Guru</span>
            </a>
            <a href="<?php echo base_url('logout'); ?>" class="z-nav-item" style="border:1px solid rgba(248,113,113,0.28); border-radius:10px; color:#fecaca;">
                <i data-lucide="log-out"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <main class="z-main">
        <header class="z-header">
            <div class="z-header-left">
                <button class="z-menu-btn" onclick="zToggleSidebar()" aria-label="Menu"><i data-lucide="menu"></i></button>
                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <span style="font-weight:800; color:#0f172a; font-size:0.95rem;">Rapor Madrasah Internal</span>
                    <span class="rdm-badge rdm-badge-info">TA <?php echo htmlspecialchars($ctx['ta_name']); ?> • Smt <?php echo $semLabel; ?></span>
                </div>
            </div>
            <div class="z-header-right" style="display:flex; align-items:center; gap:10px;">
                <span style="font-size:0.82rem; font-weight:700; color:#475569;"><?php echo htmlspecialchars($namaUser); ?> <small style="color:#0284c7;">(<?php echo $roleLabel; ?>)</small></span>
                <a href="<?php echo base_url('portal'); ?>" class="rdm-btn rdm-btn-outline" style="padding:6px 12px; font-size:0.78rem;">
                    <i data-lucide="grid-2x2" style="width:14px;height:14px;"></i> Portal HUB
                </a>
                <a href="<?php echo base_url('logout'); ?>" class="rdm-btn rdm-btn-outline" style="padding:6px 12px; font-size:0.78rem; color:#dc2626; border-color:#fecaca;">
                    <i data-lucide="log-out" style="width:14px;height:14px;"></i> Logout
                </a>
            </div>
        </header>

        <div class="z-scroll" style="padding: 0 var(--z-gap) var(--z-gap);">
            <?php if (!empty($_SESSION['rdm_flash'])): ?>
                <div class="rdm-alert">
                    <i data-lucide="check-circle-2" style="width:18px;height:18px;"></i>
                    <span><?php echo htmlspecialchars($_SESSION['rdm_flash']); unset($_SESSION['rdm_flash']); ?></span>
                </div>
            <?php endif; ?>
