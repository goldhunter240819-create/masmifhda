<?php
$isSimulasi = !empty($ujianInfo['is_simulasi']);
$pageTitle = ($isSimulasi ? '[SIMULASI SISWA] ' : 'Ruang Ujian CBT: ') . htmlspecialchars($ujianInfo['nama_ujian']);
$durasiDetik = isset($durasiDetik) ? (int)$durasiDetik : (($ujianInfo['durasi_menit'] ?? 90) * 60);
$logoUrl = \App\Core\Branding::getInstitusiLogo();

$cbtSettings = $cbtSettings ?? [];
$isAntiCheat = $isSimulasi ? false : (($cbtSettings['anti_cheat_mode'] ?? '1') === '1');
$forceFullscreen = $isSimulasi ? false : (($cbtSettings['force_fullscreen'] ?? '1') === '1');
$blockTab = $isSimulasi ? false : (($cbtSettings['block_tab_switch'] ?? '1') === '1');
$maxViolations = (int)($cbtSettings['max_tab_violations'] ?? 3);
$actionViolation = 'lock'; // Pelanggaran ujian (3x / >5s Home) mengunci pengerjaan (Terkunci), terpisah dari lock login 10 jam
$isPesertaTerkunci = (($pesertaInfo['status_pengerjaan'] ?? '') === 'Terkunci');
$disableRightClick = $isSimulasi ? false : (($cbtSettings['disable_right_click'] ?? '1') === '1');
$disableCopyPaste = $isSimulasi ? false : (($cbtSettings['disable_copy_paste'] ?? '1') === '1');
$soundAlarm = $isSimulasi ? false : (($cbtSettings['sound_alarm_on_violation'] ?? '1') === '1');
$blockBackButton = $isSimulasi ? false : (($cbtSettings['block_back_button'] ?? '1') === '1');
$watermark = $isSimulasi ? false : (($cbtSettings['watermark_student_nis'] ?? '1') === '1');
$requireAllAnswered = ($cbtSettings['require_all_answered_no_doubt'] ?? '1') === '1';
$minSubmitPercent = $isSimulasi ? 0 : max(0, min(95, (int)($cbtSettings['min_submit_percent'] ?? 80)));
$navDelaySeconds = $isSimulasi ? 0 : max(0, min(60, (int)($cbtSettings['nav_delay_seconds'] ?? 10)));
$totalDurasiUjianDetik = max(60, (int)($ujianInfo['durasi_menit'] ?? 90) * 60);
$alarmSoundUrl = base_url('assets/sounds/alarm-danger.mp3');
?>
<!DOCTYPE html>
<html lang="id" translate="no" class="notranslate">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="google" content="notranslate">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="<?php echo base_url('public/assets/css/plus-jakarta-sans.css'); ?>">
    <script src="<?php echo base_url('public/assets/js/lucide.min.js'); ?>"></script>
    <script src="<?php echo base_url('public/assets/js/sweetalert2.all.min.js'); ?>"></script>
    <style>
        html, body { overscroll-behavior-y: contain; }
        :root {
            --primary: #4f46e5;
            --primary-dark: #3730a3;
            --success: #16a34a;
            --warning: #d97706;
            --danger: #dc2626;
            --bg-page: #f8fafc;
            --card-bg: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
            -webkit-user-select: none;
            user-select: none;
        }

        body {
            background: var(--bg-page);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Top Bar */
        .cbt-topbar {
            background: #ffffff;
            border-bottom: 2px solid #e2e8f0;
            padding: 0.75rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
        }

        .cbt-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .cbt-brand img {
            width: 38px;
            height: 38px;
            object-fit: contain;
            border-radius: 8px;
        }

        .cbt-exam-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
        }

        .cbt-exam-sub {
            font-size: 0.76rem;
            color: #64748b;
            font-weight: 600;
        }

        .cbt-timer-box {
            background: #1e1b4b;
            color: #ffffff;
            padding: 8px 18px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: 'JetBrains Mono', monospace;
            box-shadow: 0 4px 14px rgba(30, 27, 75, 0.25);
        }

        .cbt-timer-val {
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: 1px;
            color: #38bdf8;
        }

        .cbt-timer-label {
            font-size: 0.68rem;
            color: #94a3b8;
            font-weight: 700;
            text-transform: uppercase;
        }

        /* Main Workspace Layout */
        .cbt-workspace {
            flex: 1;
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 1.5rem;
            padding: 1.5rem;
            max-width: 1400px;
            width: 100%;
            margin: 0 auto;
        }

        /* Question Area */
        .cbt-main-card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 8px 24px rgba(0,0,0,0.02);
            min-height: 520px;
        }

        .q-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 1rem;
            border-bottom: 1px solid #f1f5f9;
            margin-bottom: 1.5rem;
            gap: 10px;
        }

        .q-badge-num {
            background: #e0e7ff;
            color: #4338ca;
            padding: 6px 14px;
            border-radius: 10px;
            font-weight: 800;
            font-size: 0.95rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .font-sizer {
            display: inline-flex;
            gap: 6px;
            align-items: center;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .font-btn {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.8rem;
            cursor: pointer;
        }

        .font-btn.active {
            background: #4f46e5;
            color: white;
            border-color: #4f46e5;
        }

        .q-text {
            font-size: 1.08rem;
            font-weight: 600;
            line-height: 1.7;
            color: #1e293b;
            margin-bottom: 2rem;
            user-select: text;
        }

        /* Options */
        .options-grid {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 2.5rem;
        }

        .opt-label {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 14px 18px;
            border-radius: 14px;
            border: 2px solid #e2e8f0;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .opt-label:hover {
            border-color: #cbd5e1;
            background: #f8fafc;
        }

        .opt-label.selected {
            border-color: #4f46e5;
            background: #eef2ff;
        }

        .opt-key {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: #f1f5f9;
            color: #475569;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.92rem;
            flex-shrink: 0;
            transition: 0.15s;
        }

        .opt-label.selected .opt-key {
            background: #4f46e5;
            color: white;
        }

        .opt-text {
            font-size: 0.96rem;
            font-weight: 500;
            color: #1e293b;
            line-height: 1.5;
            margin-top: 3px;
            flex: 1;
        }
        .opt-text-rtl {
            direction: rtl;
            text-align: right !important;
            unicode-bidi: isolate;
            font-family: 'Amiri', 'Traditional Arabic', 'Scheherazade New', serif;
            font-size: 1.45rem !important;
            line-height: 2.05 !important;
            width: 100%;
        }
        .matching-text-rtl {
            direction: rtl;
            text-align: right;
            unicode-bidi: isolate;
            font-family: 'Amiri', 'Traditional Arabic', 'Scheherazade New', serif;
            font-size: 1.35rem !important;
            line-height: 1.95 !important;
        }
        .question-text-rtl {
            direction: rtl;
            text-align: right;
            unicode-bidi: isolate;
            font-family: 'Amiri', 'Traditional Arabic', 'Scheherazade New', serif;
            font-size: 1.5rem !important;
            line-height: 2.15 !important;
        }
        .arabic-block-rtl {
            display: block;
            direction: rtl;
            text-align: right;
            unicode-bidi: isolate;
            font-family: 'Amiri', 'Traditional Arabic', 'Scheherazade New', serif;
            font-size: 1.48em;
            line-height: 2.1;
            background: #f8fafc;
            border-right: 3px solid #0ea5e9;
            padding: 12px 16px;
            border-radius: 10px;
            margin: 8px 0;
            color: #0f172a;
        }
        .arabic-inline-rtl {
            direction: rtl;
            unicode-bidi: isolate;
            display: inline-block;
            font-family: 'Amiri', 'Traditional Arabic', 'Scheherazade New', serif;
            font-size: 1.38em;
            line-height: 1.85;
            padding: 0 4px;
        }

        /* Nav Footer */
        .q-nav-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #f1f5f9;
            padding-top: 1.5rem;
            flex-wrap: wrap;
            gap: 12px;
        }

        .btn-cbt {
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 0.88rem;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
        }

        .btn-prev {
            background: #f1f5f9;
            color: #475569;
        }
        .btn-prev:hover { background: #e2e8f0; }

        .btn-ragu {
            background: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }
        .btn-ragu.active {
            background: #f59e0b;
            color: white;
            border-color: #d97706;
        }

        .btn-next {
            background: #4f46e5;
            color: #ffffff;
        }
        .btn-next:hover { background: #4338ca; }

        .btn-finish {
            background: #16a34a;
            color: #ffffff;
        }
        .btn-finish:hover { background: #15803d; }

        /* Right Palette Sidebar */
        .cbt-side-card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            padding: 1.5rem;
            box-shadow: 0 8px 24px rgba(0,0,0,0.02);
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .side-profile-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 12px 14px;
            border-radius: 12px;
        }

        .p-name { font-weight: 800; font-size: 0.92rem; color: #0f172a; }
        .p-nis { font-size: 0.74rem; color: #64748b; font-family: 'JetBrains Mono', monospace; }

        .palette-title {
            font-weight: 800;
            font-size: 0.9rem;
            color: #1e293b;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .palette-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
            max-height: 380px;
            overflow-y: auto;
            padding-right: 4px;
        }

        .pal-btn {
            aspect-ratio: 1;
            border-radius: 10px;
            border: 1.5px solid #cbd5e1;
            background: #ffffff;
            font-weight: 800;
            font-size: 0.9rem;
            color: #475569;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            transition: 0.15s;
            position: relative;
        }

        .pal-btn.current {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.2);
        }

        .pal-btn.answered {
            background: #16a34a;
            color: white;
            border-color: #16a34a;
        }

        .pal-btn.doubt {
            background: #f59e0b;
            color: white;
            border-color: #f59e0b;
        }

        .pal-ans-tag {
            font-size: 0.65rem;
            font-weight: 900;
            line-height: 1;
            margin-top: 2px;
        }

        /* Modal Confirmation */
        .cbt-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(5px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 99999;
        }

        .cbt-modal-backdrop.open { display: flex; }

        .cbt-modal-box {
            background: #ffffff;
            border-radius: 20px;
            width: 90%;
            max-width: 480px;
            padding: 2rem;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
            text-align: center;
        }

        @keyframes pulseBorder {
            0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
            70% { box-shadow: 0 0 0 22px rgba(239, 68, 68, 0); }
            100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }
        @keyframes shakeIcon {
            0%, 100% { transform: scale(1) rotate(0deg); }
            20% { transform: scale(1.15) rotate(-10deg); }
            40% { transform: scale(1.15) rotate(10deg); }
            60% { transform: scale(1.1) rotate(-6deg); }
            80% { transform: scale(1.1) rotate(6deg); }
        }
        /* Proteksi Anti-Screenshot / Anti-Print / Anti-Select */
        @media print {
            html, body {
                display: none !important;
                visibility: hidden !important;
            }
        }
        body, .soal-text, .opsi-item, .cbt-main-card {
            -webkit-user-select: none !important;
            -moz-user-select: none !important;
            -ms-user-select: none !important;
            user-select: none !important;
            -webkit-touch-callout: none !important;
        }
        .cbt-watermark-overlay {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 5;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-around;
            align-content: space-around;
            overflow: hidden;
            opacity: 0.085;
            user-select: none;
        }
        .cbt-watermark-overlay span {
            font-size: 1.15rem;
            font-weight: 800;
            transform: rotate(-25deg);
            padding: 28px;
            color: #000000;
            white-space: nowrap;
        }

        /* Mobile Palette Drawer & Bottom Nav Bar Styles */
        .cbt-mobile-palette-toggle {
            display: none;
        }

        .cbt-mobile-bottom-bar {
            display: none;
        }

        .cbt-palette-drawer-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 9999;
            align-items: flex-end;
            justify-content: center;
        }

        .cbt-palette-drawer-content {
            background: #ffffff;
            width: 100%;
            max-width: 540px;
            max-height: 80vh;
            border-top-left-radius: 24px;
            border-top-right-radius: 24px;
            padding: 18px 20px 24px;
            box-shadow: 0 -10px 40px rgba(0, 0, 0, 0.2);
            overflow-y: auto;
            animation: slideUpDrawer 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .drawer-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 12px;
            border-bottom: 1px solid #f1f5f9;
            margin-bottom: 12px;
        }

        .drawer-close-btn {
            background: #f1f5f9;
            border: none;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            color: #64748b;
            cursor: pointer;
            font-weight: 800;
        }

        .drawer-legend {
            display: flex;
            gap: 12px;
            font-size: 0.75rem;
            color: #475569;
            font-weight: 600;
            margin-bottom: 14px;
            background: #f8fafc;
            padding: 8px 12px;
            border-radius: 10px;
        }
        .drawer-legend span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .drawer-legend i {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 3px;
        }

        @keyframes slideUpDrawer {
            0% { transform: translateY(100%); }
            100% { transform: translateY(0); }
        }

        @media (max-width: 960px) {
            .cbt-topbar {
                padding: 8px 10px;
                gap: 6px;
                flex-wrap: nowrap;
            }
            .cbt-brand {
                gap: 6px;
                min-width: 0;
                flex: 1 1 auto;
                overflow: hidden;
            }
            .cbt-brand img {
                width: 28px;
                height: 28px;
                flex-shrink: 0;
            }
            .cbt-exam-title {
                font-size: 0.8rem;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 140px;
            }
            .cbt-exam-sub {
                display: none;
            }
            .cbt-timer-box {
                padding: 5px 8px;
                border-radius: 8px;
                gap: 4px;
                flex-shrink: 0;
                white-space: nowrap;
            }
            .cbt-timer-box i, .cbt-timer-box svg {
                display: none !important;
            }
            .cbt-timer-val {
                font-size: 0.88rem;
                letter-spacing: 0.5px;
                white-space: nowrap;
            }
            .cbt-timer-label {
                display: none;
            }
            #saveIndicator {
                display: none !important;
            }
            .cbt-mobile-palette-toggle {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                background: #eff6ff;
                color: #2563eb;
                border: 1.5px solid #bfdbfe;
                padding: 5px 8px;
                border-radius: 8px;
                font-size: 0.72rem;
                font-weight: 800;
                cursor: pointer;
                flex-shrink: 0;
                white-space: nowrap;
            }

            .cbt-workspace {
                grid-template-columns: 1fr;
                padding: 10px;
                margin-bottom: 76px; /* Clearance for fixed bottom bar */
                gap: 0;
            }
            .cbt-main-card {
                padding: 14px 16px;
                border-radius: 14px;
                min-height: auto;
            }
            .q-header {
                margin-bottom: 1rem;
                padding-bottom: 0.75rem;
                gap: 8px;
                flex-wrap: nowrap;
            }
            .q-badge-num {
                font-size: 0.8rem;
                padding: 5px 10px;
                white-space: nowrap;
                flex-shrink: 0;
            }
            .q-badge-num i, .q-badge-num svg {
                width: 14px !important;
                height: 14px !important;
            }
            .font-sizer {
                gap: 4px;
                white-space: nowrap;
                flex-shrink: 0;
            }
            .font-sizer .font-label {
                display: none !important;
            }
            .font-btn {
                padding: 4px 8px;
                font-size: 0.75rem;
                min-width: 28px;
            }
            .q-text {
                font-size: 0.96rem;
                margin-bottom: 1.25rem;
                line-height: 1.6;
            }

            /* AKM Stimulus Box di Layar HP / APK Responsif & Rapi */
            .q-text div[style*="justify-content:space-between"] {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 6px !important;
            }
            .q-text span[style*="background:#0284c7"] {
                white-space: normal !important;
                display: inline-block !important;
                font-size: 0.72rem !important;
                padding: 4px 10px !important;
                border-radius: 20px !important;
                line-height: 1.35 !important;
                letter-spacing: 0.3px !important;
            }
            .q-text span[style*="color:#64748b"] {
                font-size: 0.72rem !important;
                margin-left: 2px !important;
                display: block !important;
            }
            .opt-label {
                padding: 10px 14px;
                gap: 10px;
                border-radius: 12px;
            }
            .opt-key {
                width: 28px;
                height: 28px;
                font-size: 0.82rem;
            }
            .opt-text {
                font-size: 0.88rem;
            }

            /* Hide inline nav footer on mobile, replace with fixed bottom bar */
            .q-nav-footer {
                display: none;
            }

            /* Hide desktop palette sidebar on mobile, opened via drawer */
            .cbt-side-card {
                display: none;
            }

            /* Fixed Bottom Navigation Bar on Mobile */
            .cbt-mobile-bottom-bar {
                display: flex;
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 64px;
                background: #ffffff;
                border-top: 1px solid #e2e8f0;
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.08);
                z-index: 1000;
                padding: 8px 12px;
                gap: 8px;
                align-items: center;
            }
            .m-nav-btn {
                height: 48px;
                border-radius: 12px;
                font-weight: 800;
                font-size: 0.85rem;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                border: none;
                cursor: pointer;
                transition: all 0.2s;
            }
            .m-prev {
                background: #f1f5f9;
                color: #475569;
                flex: 0.9;
            }
            .m-ragu {
                background: #fef3c7;
                color: #b45309;
                border: 1.5px solid #fde68a;
                flex: 0.8;
            }
            .m-ragu.active {
                background: #f59e0b;
                color: #ffffff;
                border-color: #d97706;
            }
            .m-next {
                background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);
                color: #ffffff;
                flex: 1.3;
                box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
            }
            .m-finish {
                background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
                color: #ffffff;
                flex: 1.3;
                box-shadow: 0 4px 12px rgba(22, 163, 74, 0.25);
            }
        }

        /* Interaktif Tarik Garis Menjodohkan (Curved Colored Bezier Lines) */
        .matching-wrapper {
            margin-top: 14px;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 16px;
            padding: 18px;
            box-shadow: 0 4px 15px -3px rgba(0,0,0,0.05);
        }

        .matching-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
            flex-wrap: wrap;
            gap: 10px;
        }

        .matching-hint {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            font-weight: 700;
            color: #0369a1;
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            padding: 6px 14px;
            border-radius: 20px;
            transition: all 0.3s;
        }

        .matching-board {
            position: relative;
            display: flex;
            justify-content: space-between;
            align-items: stretch;
            gap: 80px;
            min-height: 260px;
            padding: 10px 0;
        }

        .matching-svg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 2;
            overflow: visible;
        }

        .matching-col {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 16px;
            z-index: 3;
        }

        .matching-card {
            position: relative;
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 18px;
            font-size: 0.95rem;
            font-weight: 700;
            color: #1e293b;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            user-select: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 52px;
        }

        .matching-card:hover {
            border-color: #94a3b8;
            background: #ffffff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
            transform: translateY(-1px);
        }

        .matching-card.selected-source {
            border-color: #2563eb !important;
            background: #eff6ff !important;
            box-shadow: 0 0 0 4px rgba(37,99,235,0.18) !important;
            transform: scale(1.02);
        }

        .connector-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: #94a3b8;
            border: 2.5px solid #ffffff;
            box-shadow: 0 1px 4px rgba(0,0,0,0.25);
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            transition: all 0.25s ease;
        }

        .matching-left .connector-dot {
            right: -8px;
        }

        .matching-right .connector-dot {
            left: -8px;
        }

        @keyframes pulseDot {
            0%, 100% { transform: translateY(-50%) scale(1.1); box-shadow: 0 0 0 0 rgba(37,99,235,0.5); }
            50% { transform: translateY(-50%) scale(1.35); box-shadow: 0 0 0 8px rgba(37,99,235,0); }
        }

        .matching-card.selected-source .connector-dot {
            animation: pulseDot 1.4s infinite;
        }

        @media (max-width: 640px) {
            .matching-board {
                gap: 40px;
            }
            .matching-card {
                padding: 10px 12px;
                font-size: 0.85rem;
            }
        }

        /* ══════════════════════════════════════════════════════════════════════════
           SIMULASI TAMPILAN HP SISWA (SMARTPHONE MOCKUP FRAME)
           ══════════════════════════════════════════════════════════════════════════ */
        body.view-mode-hp {
            background: #090d16 !important;
            min-height: 100vh;
        }

        body.view-mode-hp .simulasi-phone-shell {
            max-width: 420px;
            width: 100%;
            margin: 20px auto 40px;
            background: #ffffff;
            border-radius: 40px;
            border: 10px solid #1e293b;
            box-shadow: 0 25px 70px rgba(0, 0, 0, 0.7), 0 0 0 2px rgba(255, 255, 255, 0.12);
            min-height: 820px;
            position: relative;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .phone-status-bar {
            display: none;
            background: #ffffff;
            padding: 8px 18px 4px;
            font-size: 0.72rem;
            font-weight: 800;
            color: #1e293b;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #f1f5f9;
            user-select: none;
        }
        body.view-mode-hp .phone-status-bar {
            display: flex !important;
        }

        /* Force Mobile Layout Rules inside .view-mode-hp */
        body.view-mode-hp .cbt-topbar {
            padding: 8px 10px !important;
            gap: 6px !important;
            flex-wrap: nowrap !important;
            position: sticky !important;
            top: 0 !important;
            z-index: 40 !important;
            background: #ffffff !important;
        }
        body.view-mode-hp .cbt-brand {
            gap: 6px !important;
            min-width: 0 !important;
            flex: 1 1 auto !important;
            overflow: hidden !important;
        }
        body.view-mode-hp .cbt-brand img {
            width: 28px !important;
            height: 28px !important;
            flex-shrink: 0 !important;
        }
        body.view-mode-hp .cbt-exam-title {
            font-size: 0.8rem !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            max-width: 130px !important;
        }
        body.view-mode-hp .cbt-exam-sub {
            display: none !important;
        }
        body.view-mode-hp .cbt-timer-box {
            padding: 5px 8px !important;
            border-radius: 8px !important;
            gap: 4px !important;
            flex-shrink: 0 !important;
            white-space: nowrap !important;
        }
        body.view-mode-hp .cbt-timer-box i, body.view-mode-hp .cbt-timer-box svg {
            display: none !important;
        }
        body.view-mode-hp .cbt-timer-val {
            font-size: 0.88rem !important;
            letter-spacing: 0.5px !important;
            white-space: nowrap !important;
        }
        body.view-mode-hp .cbt-timer-label {
            display: none !important;
        }
        body.view-mode-hp #saveIndicator {
            display: none !important;
        }

        body.view-mode-hp .cbt-mobile-palette-toggle {
            display: inline-flex !important;
            align-items: center;
            gap: 4px;
            background: #eff6ff;
            color: #2563eb;
            border: 1.5px solid #bfdbfe;
            padding: 5px 8px;
            border-radius: 8px;
            font-size: 0.72rem;
            font-weight: 800;
            cursor: pointer;
            flex-shrink: 0;
            white-space: nowrap;
        }

        body.view-mode-hp .cbt-workspace {
            grid-template-columns: 1fr !important;
            padding: 10px 12px 20px !important;
            margin-bottom: 76px !important;
            gap: 0 !important;
        }
        body.view-mode-hp .cbt-main-card {
            padding: 14px 16px !important;
            border-radius: 14px !important;
            min-height: auto !important;
            border: none !important;
            box-shadow: none !important;
        }
        body.view-mode-hp .q-header {
            margin-bottom: 1rem !important;
            padding-bottom: 0.75rem !important;
            gap: 8px !important;
            flex-wrap: nowrap !important;
        }
        body.view-mode-hp .q-badge-num {
            font-size: 0.8rem !important;
            padding: 5px 10px !important;
            white-space: nowrap !important;
            flex-shrink: 0 !important;
        }
        body.view-mode-hp .q-badge-num i, body.view-mode-hp .q-badge-num svg {
            width: 14px !important;
            height: 14px !important;
        }

        /* Sembunyikan footer & sidebar desktop di Mode HP */
        body.view-mode-hp .q-nav-footer {
            display: none !important;
        }
        body.view-mode-hp .cbt-side-card {
            display: none !important;
        }

        /* Tampilkan Bottom Nav Bar Mobile */
        body.view-mode-hp .cbt-mobile-bottom-bar {
            display: flex !important;
            position: fixed !important;
            bottom: 0 !important;
            left: 0 !important;
            right: 0 !important;
            height: 64px !important;
            background: #ffffff !important;
            border-top: 1px solid #e2e8f0 !important;
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.08) !important;
            z-index: 1000 !important;
            padding: 8px 12px !important;
            gap: 8px !important;
            align-items: center !important;
        }
        body.view-mode-hp .simulasi-phone-shell .cbt-mobile-bottom-bar {
            position: sticky !important;
            bottom: 0 !important;
            margin-top: auto !important;
            border-bottom-left-radius: 30px !important;
            border-bottom-right-radius: 30px !important;
        }
        body.view-mode-hp .m-nav-btn {
            flex: 1;
            height: 48px;
            border: none;
            border-radius: 12px;
            font-family: inherit;
            font-size: 0.82rem;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            -webkit-tap-highlight-color: transparent;
        }
        body.view-mode-hp .m-prev {
            background: #f1f5f9;
            color: #475569;
        }
        body.view-mode-hp .m-ragu {
            background: #fef3c7;
            color: #d97706;
        }
        body.view-mode-hp .m-ragu.active {
            background: #f59e0b;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.35);
        }
        body.view-mode-hp .m-next {
            background: #4f46e5;
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.3);
        }

        body.view-mode-hp .simulasi-phone-shell .cbt-palette-drawer-backdrop {
            position: absolute !important;
            border-radius: 30px !important;
            overflow: hidden !important;
        }
        body.view-mode-hp .matching-board {
            gap: 40px !important;
            min-height: 220px !important;
        }
        body.view-mode-hp .matching-card {
            padding: 10px 12px !important;
            font-size: 0.82rem !important;
            min-height: 44px !important;
            border-radius: 10px !important;
        }
        body.view-mode-hp .matching-hint {
            font-size: 0.72rem !important;
            padding: 8px 10px !important;
        }
    </style>
</head>
<body class="<?php echo $isSimulasi ? 'view-mode-hp' : ''; ?>">

    <?php if ($watermark): ?>
    <!-- Watermark Identitas Siswa -->
    <div class="cbt-watermark-overlay">
        <?php for ($w = 0; $w < 24; $w++): ?>
            <span><?php echo htmlspecialchars(($pesertaInfo['nama_siswa'] ?? '') . ' • ' . ($pesertaInfo['nis'] ?? '')); ?></span>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

    <!-- Audio Element Danger Alarm Meme -->
    <audio id="cbtAlarmAudio" src="<?php echo $alarmSoundUrl; ?>" preload="none" loop></audio>

    <?php if ($isSimulasi): ?>
    <!-- Topbar Banner Mode Simulasi / Pratinjau Siswa -->
    <div style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #0369a1 100%); color: #ffffff; padding: 10px 20px; display: flex; align-items: center; justify-content: space-between; font-size: 0.85rem; font-weight: 700; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4); z-index: 10000; position: sticky; top: 0; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <span style="background: rgba(56, 189, 248, 0.2); border: 1px solid rgba(56, 189, 248, 0.4); color: #38bdf8; padding: 4px 12px; border-radius: 99px; font-size: 0.72rem; letter-spacing: 0.8px; text-transform: uppercase; display: inline-flex; align-items: center; gap: 6px; font-weight: 800;">
                <i data-lucide="smartphone" style="width: 14px; height: 14px;"></i> TAMPILAN HP SISWA
            </span>
            <span style="color: #cbd5e1; font-weight: 500; font-size: 0.82rem;">Ini adalah tampilan persis seperti di layar HP / smartphone siswa saat ujian CBT offline.</span>
        </div>

        <div style="display: flex; align-items: center; gap: 10px;">
            <!-- View Mode Switcher -->
            <div style="display: inline-flex; background: rgba(15, 23, 42, 0.8); padding: 3px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.12);">
                <button type="button" id="btnModeHp" onclick="switchViewMode('hp')" style="padding: 6px 14px; border-radius: 8px; font-size: 0.78rem; font-weight: 800; cursor: pointer; border: none; background: #38bdf8; color: #0f172a; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;">
                    <i data-lucide="smartphone" style="width: 13px; height: 13px;"></i> Layar HP Siswa
                </button>
                <button type="button" id="btnModeDesktop" onclick="switchViewMode('desktop')" style="padding: 6px 14px; border-radius: 8px; font-size: 0.78rem; font-weight: 700; cursor: pointer; border: none; background: transparent; color: #94a3b8; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;">
                    <i data-lucide="monitor" style="width: 14px; height: 14px;"></i> Layar Penuh (PC)
                </button>
            </div>

            <a href="<?php echo htmlspecialchars($ujianInfo['back_url'] ?? base_url('bank_soal')); ?>" style="background: #ffffff; color: #1e1b4b; padding: 7px 16px; border-radius: 10px; text-decoration: none; font-size: 0.8rem; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.2); white-space: nowrap;">
                <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i> Kembali ke Bank Soal
            </a>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($isSimulasi): ?>
    <div class="simulasi-phone-shell" id="phoneShell">
        <!-- Phone Status Bar -->
        <div class="phone-status-bar">
            <span>08:00 WIB</span>
            <div style="width: 80px; height: 14px; background: #0f172a; border-radius: 99px;"></div>
            <div style="display: flex; align-items: center; gap: 6px; font-size: 0.7rem;">
                <i data-lucide="wifi" style="width: 12px; height: 12px;"></i>
                <span>4G</span>
                <i data-lucide="battery-charging" style="width: 14px; height: 14px; color: #10b981;"></i>
            </div>
        </div>
    <?php endif; ?>

    <!-- Header Topbar -->
    <header class="cbt-topbar">
        <div class="cbt-brand">
            <img src="<?php echo $logoUrl; ?>" alt="Logo">
            <div>
                <div class="cbt-exam-title"><?php echo htmlspecialchars($ujianInfo['nama_ujian']); ?></div>
                <div class="cbt-exam-sub"><?php echo htmlspecialchars($ujianInfo['mapel_nama']); ?> &bull; KKM: <?php echo $ujianInfo['kkm']; ?></div>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 10px;">
            <!-- Tombol Buka Daftar Nomor Soal Khusus Mobile / APK -->
            <button type="button" class="cbt-mobile-palette-toggle" onclick="toggleMobilePalette()" title="Daftar Nomor Soal">
                <i data-lucide="layout-grid" style="width: 15px; height: 15px;"></i>
                <span id="mobileQBadge">1/<?php echo count($soalList); ?> Soal ▾</span>
            </button>

            <div id="saveIndicator" style="font-size: 0.78rem; font-weight: 700; color: #16a34a; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 6px 14px; border-radius: 20px; display: inline-flex; align-items: center; gap: 7px; transition: opacity 0.3s; opacity: 0;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #22c55e; display: inline-block;"></span>
                <span id="saveIndicatorText">Tersimpan Otomatis</span>
            </div>

            <div class="cbt-timer-box">
                <div>
                    <div class="cbt-timer-label">Sisa Waktu</div>
                    <div class="cbt-timer-val" id="timerDisplay">--:--:--</div>
                </div>
                <i data-lucide="clock" style="width: 22px; height: 22px; color: #38bdf8;"></i>
            </div>
        </div>
    </header>

    <!-- Main Exam Workspace -->
    <main class="cbt-workspace">
        
        <!-- Left: Question & Answers -->
        <div class="cbt-main-card">
            <div>
                <div class="q-header">
                    <div class="q-badge-num">
                        <i data-lucide="file-question" style="width: 16px; height: 16px;"></i>
                        <span id="currentQBadge">Soal <strong>1</strong> <span style="font-weight:600;opacity:0.75;">/ <?php echo count($soalList); ?></span></span>
                    </div>

                    <div class="font-sizer">
                        <span class="font-label" style="font-size: 0.75rem; color: #64748b; font-weight: 700; margin-right: 4px;">Ukuran Font:</span>
                        <button type="button" class="font-btn" onclick="setFontSize('sm')">A-</button>
                        <button type="button" class="font-btn active" id="fontMid" onclick="setFontSize('md')">A</button>
                        <button type="button" class="font-btn" onclick="setFontSize('lg')">A+</button>
                    </div>
                </div>

                <!-- Question Text -->
                <div class="q-text" id="questionText">
                    Memuat butir pertanyaan...
                </div>

                <!-- Choices A - E -->
                <div class="options-grid" id="optionsContainer">
                    <!-- Populated via Javascript -->
                </div>
            </div>

            <!-- Navigation Controls -->
            <div class="q-nav-footer">
                <button type="button" class="btn-cbt btn-prev" id="btnPrev" onclick="navigateQuestion(-1)">
                    <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Sebelumnya
                </button>

                <button type="button" class="btn-cbt btn-ragu" id="btnRagu" onclick="toggleRagu()">
                    <i data-lucide="help-circle" style="width: 16px; height: 16px;"></i> Ragu-Ragu
                </button>

                <div style="display: flex; gap: 8px;">
                    <button type="button" class="btn-cbt btn-next" id="btnNext" onclick="navigateQuestion(1)">
                        Selanjutnya <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>
                    </button>

                    <button type="button" class="btn-cbt btn-finish" id="btnSubmitModal" onclick="openConfirmModal()">
                        <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i> Selesai Ujian
                    </button>
                </div>
            </div>
        </div>

        <!-- Right: Palette & Identity -->
        <aside class="cbt-side-card">
            <div class="side-profile-box">
                <div style="font-size: 0.7rem; color: #64748b; font-weight: 800; text-transform: uppercase;">Peserta Ujian</div>
                <div class="p-name"><?php echo htmlspecialchars($pesertaInfo['nama_siswa'] ?? 'Siswa Uji Coba'); ?></div>
                <div class="p-nis">NIS: <?php echo htmlspecialchars($pesertaInfo['nis'] ?? '-'); ?> &bull; Kelas: <?php echo htmlspecialchars($pesertaInfo['kelas_nama'] ?? 'Semua'); ?></div>
            </div>

            <div>
                <div class="palette-title">
                    <span>Nomor Soal</span>
                    <span style="font-size: 0.75rem; color: #64748b; font-weight: 600;" id="answeredCountLabel">0 / <?php echo count($soalList); ?> Terjawab</span>
                </div>

                <div class="palette-grid" id="paletteGrid">
                    <!-- Numbers 1 to N -->
                </div>
            </div>

            <div style="background: #f8fafc; border-radius: 12px; padding: 12px; font-size: 0.72rem; color: #64748b; display: flex; flex-direction: column; gap: 6px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="width: 12px; height: 12px; border-radius: 3px; background: #16a34a; display: inline-block;"></span>
                    <span>Sudah Dijawab</span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="width: 12px; height: 12px; border-radius: 3px; background: #f59e0b; display: inline-block;"></span>
                    <span>Ragu-Ragu</span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="width: 12px; height: 12px; border-radius: 3px; border: 1.5px solid #cbd5e1; background: #fff; display: inline-block;"></span>
                    <span>Belum Dijawab</span>
                </div>
            </div>
        </aside>

    </main>

    <!-- Fixed Mobile Bottom Navigation Bar (Model APK Modern) -->
    <nav class="cbt-mobile-bottom-bar" aria-label="Navigasi Soal CBT Mobile">
        <button type="button" class="m-nav-btn m-prev" id="btnPrevMobile" onclick="navigateQuestion(-1)">
            <i data-lucide="chevron-left" style="width: 18px; height: 18px;"></i>
            <span>Sebelumnya</span>
        </button>

        <button type="button" class="m-nav-btn m-ragu" id="btnRaguMobile" onclick="toggleRagu()">
            <i data-lucide="help-circle" style="width: 18px; height: 18px;"></i>
            <span>Ragu</span>
        </button>

        <button type="button" class="m-nav-btn m-next" id="btnNextMobile" onclick="navigateQuestion(1)">
            <span>Selanjutnya</span>
            <i data-lucide="chevron-right" style="width: 18px; height: 18px;"></i>
        </button>

        <button type="button" class="m-nav-btn m-finish" id="btnSubmitMobile" onclick="openConfirmModal()" style="display: none;">
            <i data-lucide="check-circle" style="width: 18px; height: 18px;"></i>
            <span>Selesai Ujian</span>
        </button>
    </nav>

    <!-- Slide-Up Bottom Sheet Drawer untuk Daftar Nomor Soal Mobile -->
    <div id="mobilePaletteDrawer" class="cbt-palette-drawer-backdrop" onclick="closeMobilePalette(event)">
        <div class="cbt-palette-drawer-content" onclick="event.stopPropagation()">
            <div class="drawer-header">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: #e0e7ff; color: #4338ca; display: flex; align-items: center; justify-content: center;">
                        <i data-lucide="layout-grid" style="width: 20px; height: 20px;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 800; font-size: 0.95rem; color: #0f172a;">Daftar Nomor Soal</div>
                        <div id="drawerAnsweredSummary" style="font-size: 0.72rem; color: #64748b; font-weight: 600;">0 / <?php echo count($soalList); ?> Terjawab</div>
                    </div>
                </div>
                <button type="button" class="drawer-close-btn" onclick="toggleMobilePalette()">✕</button>
            </div>

            <!-- Legend Status -->
            <div class="drawer-legend">
                <span><i style="background: #16a34a;"></i> Sudah Dijawab</span>
                <span><i style="background: #f59e0b;"></i> Ragu-Ragu</span>
                <span><i style="background: #ffffff; border: 1.5px solid #cbd5e1;"></i> Belum</span>
            </div>

            <!-- Grid Nomor Soal Mobile -->
            <div class="palette-grid" id="paletteGridMobile" style="max-height: 48vh; overflow-y: auto;">
                <!-- Populated via Javascript -->
            </div>
        </div>
    </div>

    <?php if ($isSimulasi): ?>
    </div><!-- End simulasi-phone-shell -->
    <?php endif; ?>

    <!-- Modal Auto-Submit Notice (Menggantikan Browser Alert Jadul) -->
    <div id="modalAutoSubmitNotice" class="cbt-modal-backdrop" style="z-index: 999999;">
        <div class="cbt-modal-box" style="text-align: center; max-width: 420px; border: 2px solid #38bdf8; box-shadow: 0 25px 60px rgba(0,0,0,0.35); animation: popInModal 0.25s cubic-bezier(0.16, 1, 0.3, 1);">
            <div style="width: 68px; height: 68px; border-radius: 50%; background: #eff6ff; color: #0284c7; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem;">
                <i data-lucide="clock" style="width: 36px; height: 36px;"></i>
            </div>
            <h3 style="font-size: 1.25rem; font-weight: 800; color: #0f172a; margin-bottom: 8px;">Waktu Pengerjaan Selesai</h3>
            <p id="autoSubmitReasonText" style="font-size: 0.88rem; color: #475569; line-height: 1.5; margin-bottom: 1.5rem;">
                Waktu ujian telah berakhir. Lembar jawaban Anda sedang dikumpulkan secara otomatis ke server...
            </p>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px; font-size: 0.82rem; color: #0284c7; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 8px;">
                <span style="width: 14px; height: 14px; border: 2px solid #bae6fd; border-top-color: #0284c7; border-radius: 50%; display: inline-block; animation: spinSave 0.8s linear infinite;"></span>
                <span>Mengirim Jawaban ke Server...</span>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Selesai Ujian -->
    <div id="modalConfirm" class="cbt-modal-backdrop" style="z-index: 99999;">
        <div class="cbt-modal-box">
            <div id="modalConfirmIconBox" style="width: 60px; height: 60px; border-radius: 16px; background: #e0e7ff; color: #4338ca; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem;">
                <i data-lucide="check-check" style="width: 32px; height: 32px;"></i>
            </div>
            <h3 id="modalConfirmTitle" style="font-size: 1.3rem; font-weight: 800; color: #0f172a; margin-bottom: 8px;">Kumpulkan Jawaban Ujian?</h3>
            <p style="font-size: 0.9rem; color: #64748b; line-height: 1.5; margin-bottom: 1.5rem;" id="modalSummaryText">
                Pastikan Anda telah memeriksa seluruh jawaban sebelum mengakhiri sesi ujian ini.
            </p>

            <form method="POST" action="<?php echo base_url('cbt/kerjakan/submit'); ?>" id="formSubmitUjian">
                <input type="hidden" name="ujian_id" value="<?php echo $ujianInfo['id']; ?>">
                <input type="hidden" name="peserta_id" value="<?php echo $pesertaInfo['id'] ?? 0; ?>">
                <input type="hidden" name="remedial_id" value="<?php echo (int)($ujianInfo['remedial_id'] ?? 0); ?>">
                <input type="hidden" name="jawaban_payload" id="jawabanPayloadInput" value="">

                <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                    <button type="button" id="btnCancelConfirm" onclick="document.getElementById('modalConfirm').classList.remove('open')" class="btn-cbt btn-prev">
                        Periksa Lagi
                    </button>
                    <button type="submit" id="btnSubmitConfirm" class="btn-cbt btn-finish" style="background: #4f46e5;">
                        Ya, Selesai & Kirim
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Peringatan Pelanggaran Keluar Tab (Danger Alarm Meme) -->
        <!-- Shield Penutup Layar Saat Jendela Mengambang / Popup / Fokus Hilang -->
    <div id="cbtSecurityShield" style="display: none; position: fixed; inset: 0; z-index: 999998; background: rgba(15, 23, 42, 0.98); backdrop-filter: blur(25px); -webkit-backdrop-filter: blur(25px); color: white; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 24px;">
        <div style="width: 76px; height: 76px; border-radius: 50%; background: rgba(239, 68, 68, 0.2); border: 2.5px solid #ef4444; display: flex; align-items: center; justify-content: center; font-size: 2.2rem; margin-bottom: 16px; animation: shakeIcon 0.8s infinite;">
            ⚠️
        </div>
        <div style="display: inline-block; background: #dc2626; color: white; font-weight: 900; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1.5px; padding: 4px 14px; border-radius: 99px; margin-bottom: 10px;">
            LAYAR UJIAN DISAMARKAN
        </div>
        <h3 id="cbtShieldTitle" style="font-size: 1.25rem; font-weight: 900; color: #f87171; margin-bottom: 8px;">
            Aplikasi Mengambang / Jendela Popup Terdeteksi!
        </h3>
        <p id="cbtShieldDesc" style="font-size: 0.88rem; color: #cbd5e1; max-width: 420px; line-height: 1.5; margin-bottom: 20px;">
            Soal ujian otomatis disamarkan demi keamanan ujian. Harap <strong>tutup WhatsApp, aplikasi mengambang (floating window), atau kembali ke layar ujian</strong> untuk melanjutkan.
        </p>
        <button type="button" onclick="resumeFromShield()" class="btn-cbt" style="background: #2563eb; color: white; border: none; border-radius: 12px; padding: 12px 28px; font-weight: 800; font-size: 0.9rem; cursor: pointer; box-shadow: 0 4px 15px rgba(37, 99, 235, 0.4);">
            Sentuh Layar Untuk Kembali Ujian
        </button>
    </div>

    <!-- Modal Layar Belah (Split Screen Blocker) -->
    <div id="cbtSplitScreenModal" style="display: none; position: fixed; inset: 0; z-index: 999997; background: #0f172a; color: white; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 24px;">
        <div style="width: 76px; height: 76px; border-radius: 50%; background: #450a0a; border: 2.5px solid #ef4444; display: flex; align-items: center; justify-content: center; font-size: 2.2rem; margin-bottom: 16px; color: #ef4444;">
            📱
        </div>
        <div style="display: inline-block; background: #dc2626; color: white; font-weight: 900; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1.5px; padding: 4px 14px; border-radius: 99px; margin-bottom: 10px;">
            DILARANG LAYAR BELAH (SPLIT SCREEN)
        </div>
        <h3 style="font-size: 1.25rem; font-weight: 900; color: #f87171; margin-bottom: 8px;">
            Mode Layar Belah Terdeteksi!
        </h3>
        <p style="font-size: 0.88rem; color: #cbd5e1; max-width: 420px; line-height: 1.5; margin-bottom: 15px;">
            Sistem mendeteksi layar gawai Anda sedang dibelah menjadi 2 bagian. Ujian CBT MAS MIFTAHUL HUDA mewajibkan <strong>1 layar penuh (Single Fullscreen)</strong>.
        </p>
        <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.4); border-radius: 12px; padding: 10px 16px; font-size: 0.8rem; color: #fca5a5; max-width: 420px; line-height: 1.4;">
            Tarik pembatas layar ke bawah atau ke atas untuk menutup aplikasi kedua dan jadikan ujian 1 layar penuh kembali!
        </div>
    </div>

    <div id="modalViolation" class="cbt-modal-backdrop" style="z-index: 99999; background: rgba(15, 23, 42, 0.96); backdrop-filter: blur(16px);">
        <div class="cbt-modal-box" style="border: 3px solid #ef4444; box-shadow: 0 25px 60px rgba(239, 68, 68, 0.45); text-align: center; max-width: 500px; animation: pulseBorder 1.5s infinite;">
            
            <!-- Pulsing Hazard Icon -->
            <div style="width: 80px; height: 80px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem; animation: shakeIcon 0.8s infinite; box-shadow: 0 8px 24px rgba(220,38,38,0.25);">
                <i data-lucide="alert-triangle" style="width: 46px; height: 46px;"></i>
            </div>

            <div style="display: inline-block; background: #dc2626; color: white; font-weight: 900; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1.5px; padding: 5px 16px; border-radius: 99px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(220,38,38,0.3);">
                🚨 PERINGATAN PELANGGARAN CBT!
            </div>

            <h3 id="violationTitle" style="font-size: 1.4rem; font-weight: 900; color: #991b1b; margin-bottom: 8px;">
                Terdeteksi Keluar dari Lembar Ujian!
            </h3>

            <p id="violationDesc" style="font-size: 0.92rem; color: #475569; line-height: 1.5; margin-bottom: 1.25rem;">
                Anda terdeteksi berpindah tab browser, membuka aplikasi lain, atau meninggalkan layar ujian. Tindakan ini telah dicatat oleh sistem pengawas!
            </p>

            <!-- Violation Badge Progress -->
            <div style="background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 12px; padding: 14px; margin-bottom: 1.5rem;">
                <div style="font-size: 0.88rem; font-weight: 800; color: #b91c1c;">
                    Pelanggaran Ke: <strong id="lblViolationCount" style="font-size: 1.35rem; color: #dc2626;">1</strong> dari Maksimal <strong><?php echo $maxViolations; ?>x</strong>
                </div>
                <div style="font-size: 0.78rem; color: #7f1d1d; margin-top: 6px; font-weight: 600;">
                    Jika mencapai <?php echo $maxViolations; ?>x pelanggaran, sistem akan otomatis <strong><?php echo $actionViolation === 'submit' ? 'MENGUMPULKAN UJIAN ANDA' : 'MENGUNCI LAYAR UJIAN'; ?></strong>!
                </div>
            </div>

            <button type="button" id="btnAcknowledgeViolation" onclick="closeViolationModal()" class="btn-cbt" style="background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); color: white; width: 100%; justify-content: center; padding: 12px; font-size: 0.95rem; font-weight: 800; border-radius: 12px; box-shadow: 0 6px 18px rgba(220, 38, 38, 0.4); border: none; cursor: pointer;">
                <i data-lucide="volume-x" style="width: 18px; height: 18px;"></i> Matikan Alarm & Lanjutkan Ujian
            </button>
        </div>
    </div>

    <!-- Modal Sesi Terkunci Permanen (Must be unlocked by proctor) -->
    <div id="modalLocked" class="cbt-modal-backdrop" style="z-index: 999999; background: #0f172a;">
        <div class="cbt-modal-box" style="border: 2px solid #ef4444; background: #1e293b; color: white; text-align: center; max-width: 500px; padding: 2.5rem 2rem;">
            <div style="width: 84px; height: 84px; border-radius: 50%; background: #450a0a; color: #ef4444; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; border: 2px solid #ef4444;">
                <i data-lucide="lock" style="width: 46px; height: 46px;"></i>
            </div>
            <h2 style="font-size: 1.6rem; font-weight: 900; color: #f87171; margin-bottom: 10px;">SESI UJIAN TERKUNCI!</h2>
            <p style="font-size: 0.94rem; color: #cbd5e1; line-height: 1.6; margin-bottom: 1.5rem;">
                Anda telah melampaui batas toleransi pelanggaran keluar tab (<strong><?php echo $maxViolations; ?>x</strong>).<br>
                Sesi ujian Anda telah dibekukan secara otomatis. Harap segera melapor kepada <strong>Pengawas / Proktor Ruangan</strong> untuk membuka kunci pengerjaan Anda.
            </p>
            <div style="background: #0f172a; padding: 14px; border-radius: 12px; border: 1px solid #334155; font-size: 0.85rem; color: #94a3b8;">
                ID Peserta: <strong style="color: #38bdf8;"><?php echo htmlspecialchars($pesertaInfo['nis'] ?? '-'); ?></strong> — <strong style="color: #f1f5f9;"><?php echo htmlspecialchars($pesertaInfo['nama_siswa'] ?? ''); ?></strong>
            </div>
        </div>
    </div>

    <script>
        const isSimulasi = <?php echo $isSimulasi ? 'true' : 'false'; ?>;
        <?php
        $isAcakOpsiVal = false;
        if (isset($ujianInfo['acak_opsi'])) {
            $isAcakOpsiVal = ((int)$ujianInfo['acak_opsi'] === 1);
        } elseif (isset($cbtSettings['acak_opsi_default'])) {
            $isAcakOpsiVal = ($cbtSettings['acak_opsi_default'] === '1' || $cbtSettings['acak_opsi_default'] === 1 || $cbtSettings['acak_opsi_default'] === true);
        } else {
            $isAcakOpsiVal = true;
        }
        ?>
        const isAcakOpsi = <?php echo $isAcakOpsiVal ? 'true' : 'false'; ?>;
        const soalList = <?php echo json_encode($soalList); ?>;
        const totalSoal = soalList.length;
        const ujianId = <?php echo (int)$ujianInfo['id']; ?>;
        const pesertaId = <?php echo (int)($pesertaInfo['id'] ?? 0); ?>;
        const remedialId = <?php echo (int)($ujianInfo['remedial_id'] ?? 0); ?>;
        const remSuffix = remedialId > 0 ? `_rem_${remedialId}` : '';
        const serverSavedData = <?php echo json_encode($savedData ?? []); ?>;

        const storageKeyAns = `cbt_ans_${ujianId}_${pesertaId}${remSuffix}`;
        const storageKeyRagu = `cbt_ragu_${ujianId}_${pesertaId}${remSuffix}`;
        const storageKeyIdx = `cbt_idx_${ujianId}_${pesertaId}${remSuffix}`;
        const storageKeyDeadline = `cbt_deadline_${ujianId}_${pesertaId}${remSuffix}`;
        const storageKeyViol = `cbt_viol_${ujianId}_${pesertaId}${remSuffix}`;
        const storageKeySessViol = `cbt_sess_viol_${ujianId}_${pesertaId}${remSuffix}`;
        const storageKeyReset = `cbt_reset_${ujianId}_${pesertaId}${remSuffix}`;
        const storageKeyPendingViol = `cbt_pending_viol_${ujianId}_${pesertaId}${remSuffix}`;
        const storageKeyPendingLock = `cbt_pending_lock_${ujianId}_${pesertaId}${remSuffix}`;
        const serverResetCount = <?php echo (int)($pesertaInfo['reset_count'] ?? 0); ?>;
        const serverViolationCount = <?php echo (int)($serverTotalViolations ?? ($pesertaInfo['violation_count'] ?? 0)); ?>;
        const serverSessionViolations = <?php echo (int)($serverSessionViolations ?? 0); ?>;
        const localResetCount = parseInt(localStorage.getItem(storageKeyReset) || '0', 10);

        // Total pelanggaran kumulatif TIDAK PERNAH di-reset oleh reload maupun Buka Ujian (lanjut 4x, 5x, 6x...)
        let violationCount = Math.max(parseInt(localStorage.getItem(storageKeyViol) || '0', 10) || 0, serverViolationCount);
        let sessionViolationCount = Math.max(parseInt(localStorage.getItem(storageKeySessViol) || '0', 10) || 0, serverSessionViolations);
        if (serverResetCount === 0 && sessionViolationCount < violationCount) {
            sessionViolationCount = violationCount;
        }

        // Jika ujian dibuka kembali oleh proktor / guru: hanya reset toleransi sesi, BUKAN total pelanggaran kumulatif!
        if (serverResetCount > localResetCount) {
            try {
                localStorage.removeItem(storageKeySessViol);
                localStorage.removeItem(storageKeyDeadline);
                localStorage.removeItem(storageKeyPendingLock);
                localStorage.removeItem(storageKeyPendingViol);
                localStorage.setItem(storageKeyReset, String(serverResetCount));
            } catch(e) {}
            sessionViolationCount = Math.max(0, serverSessionViolations);
        }

        let currentIndex = 0;
        let userAnswers = {}; // { index: answerValue }
        let raguState = {};   // { index: true/false }
        const serverDurationSeconds = <?php echo (int)$durasiDetik; ?>;
        let timeLeft = serverDurationSeconds;
        let autoSaveTimer = null;

        // Persistensi Timer saat Refresh Halaman Ujian
        try {
            const savedDeadline = localStorage.getItem(storageKeyDeadline);
            const now = Date.now();
            if (savedDeadline) {
                const parsedDeadline = parseInt(savedDeadline, 10);
                const localRemaining = Math.max(0, Math.floor((parsedDeadline - now) / 1000));
                // Jika sisa waktu di localStorage masih valid dan tidak melebihi durasi server + toleransi
                if (localRemaining > 0 && localRemaining <= serverDurationSeconds + 30) {
                    timeLeft = localRemaining;
                } else if (serverDurationSeconds > 0) {
                    // Re-sync batas akhir ujian
                    localStorage.setItem(storageKeyDeadline, String(now + serverDurationSeconds * 1000));
                    timeLeft = serverDurationSeconds;
                }
            } else if (serverDurationSeconds > 0) {
                localStorage.setItem(storageKeyDeadline, String(now + serverDurationSeconds * 1000));
                timeLeft = serverDurationSeconds;
            }
        } catch(e) {}

        // Palet warna garis melengkung untuk setiap pasangan soal menjodohkan
        const MATCH_COLORS = [
            { border: '#3b82f6', bg: '#eff6ff', line: '#2563eb', text: '#1d4ed8', name: 'Biru' },
            { border: '#10b981', bg: '#ecfdf5', line: '#059669', text: '#047857', name: 'Hijau' },
            { border: '#8b5cf6', bg: '#f5f3ff', line: '#7c3aed', text: '#6d28d9', name: 'Ungu' },
            { border: '#f59e0b', bg: '#fffbeb', line: '#d97706', text: '#b45309', name: 'Oranye' },
            { border: '#ec4899', bg: '#fdf2f8', line: '#db2777', text: '#be185d', name: 'Pink' },
            { border: '#06b6d4', bg: '#ecfeff', line: '#0891b2', text: '#0e7490', name: 'Cyan' },
            { border: '#f43f5e', bg: '#fff1f2', line: '#e11d48', text: '#be123c', name: 'Merah' },
            { border: '#14b8a6', bg: '#f0fdfa', line: '#0d9488', text: '#0f766e', name: 'Teal' }
        ];

        function initCbt() {
            // 1. Pulihkan data tersimpan dari Cloud Server (jika ada)
            try {
                if (serverSavedData && typeof serverSavedData === 'object') {
                    if (serverSavedData.answers_by_index) {
                        userAnswers = Object.assign({}, serverSavedData.answers_by_index);
                    }
                    if (serverSavedData.answers && Array.isArray(soalList)) {
                        // Map soal_id ke index urutan
                        soalList.forEach((s, idx) => {
                            if (s && serverSavedData.answers[s.id] !== undefined && serverSavedData.answers[s.id] !== null && serverSavedData.answers[s.id] !== '') {
                                userAnswers[idx] = serverSavedData.answers[s.id];
                            }
                        });
                    }
                    // Jika formatnya langsung { soal_id: jawaban } atau { index: jawaban }
                    if (Array.isArray(soalList)) {
                        soalList.forEach((s, idx) => {
                            if (s && serverSavedData[s.id] !== undefined && serverSavedData[s.id] !== null && serverSavedData[s.id] !== '') {
                                userAnswers[idx] = serverSavedData[s.id];
                            } else if (serverSavedData[idx] !== undefined && serverSavedData[idx] !== null && serverSavedData[idx] !== '') {
                                userAnswers[idx] = serverSavedData[idx];
                            }
                        });
                    }
                    if (serverSavedData.ragu) {
                        raguState = Object.assign({}, serverSavedData.ragu);
                    }
                    if (serverSavedData.last_index !== undefined) {
                        const lIdx = parseInt(serverSavedData.last_index, 10);
                        if (!isNaN(lIdx) && lIdx >= 0 && lIdx < totalSoal) {
                            currentIndex = lIdx;
                        }
                    }
                }
            } catch(e) {
                console.error('Server data restore error:', e);
            }

            // 2. Pulihkan dari LocalStorage (jika lebih baru atau server baru dibuka kembali)
            try {
                const localAns = localStorage.getItem(storageKeyAns);
                if (localAns) {
                    const parsed = JSON.parse(localAns);
                    if (parsed && typeof parsed === 'object') {
                        userAnswers = Object.assign({}, userAnswers, parsed);
                    }
                }
                const localRagu = localStorage.getItem(storageKeyRagu);
                if (localRagu) {
                    const parsedR = JSON.parse(localRagu);
                    if (parsedR && typeof parsedR === 'object') {
                        raguState = Object.assign({}, raguState, parsedR);
                    }
                }
                const localIdx = localStorage.getItem(storageKeyIdx);
                if (localIdx !== null) {
                    const pIdx = parseInt(localIdx, 10);
                    if (!isNaN(pIdx) && pIdx >= 0 && pIdx < totalSoal) {
                        currentIndex = pIdx;
                    }
                }
            } catch (e) {
                console.error('LocalStorage restore error:', e);
            }

            try { renderPalette(); } catch(e) { console.error('renderPalette error:', e); }
            try { loadQuestion(currentIndex); } catch(e) { console.error('loadQuestion error:', e); }
            try { startTimer(); } catch(e) { console.error('startTimer error:', e); }
            try { if (window.lucide) lucide.createIcons(); } catch(e) {}
            try { showSaveIndicator('Sesi Siap', false); } catch(e) {}
        }

        // Simpan jawaban siswa secara otomatis (LocalStorage + Cloud Sync)
        function saveCurrentAnswers(syncCloud = true) {
            // 1. Simpan seketika di LocalStorage HP / Laptop siswa
            try {
                localStorage.setItem(storageKeyAns, JSON.stringify(userAnswers));
                localStorage.setItem(storageKeyRagu, JSON.stringify(raguState));
                localStorage.setItem(storageKeyIdx, String(currentIndex));
            } catch(e) {}

            // 2. Sinkronisasi background ke Database Server
            if (syncCloud && pesertaId > 0) {
                showSaveIndicator('Menyimpan...', true);
                clearTimeout(autoSaveTimer);
                autoSaveTimer = setTimeout(() => {
                    const payload = {
                        answers_by_index: userAnswers,
                        answers: {},
                        ragu: raguState,
                        last_index: currentIndex
                    };
                    for (let i = 0; i < totalSoal; i++) {
                        const sId = soalList[i].id;
                        payload.answers[sId] = userAnswers[i] !== undefined ? userAnswers[i] : '';
                    }

                    const formData = new FormData();
                    formData.append('ujian_id', ujianId);
                    formData.append('peserta_id', pesertaId);
                    formData.append('remedial_id', <?= (int)($ujianInfo['remedial_id'] ?? 0) ?>);
                    formData.append('jawaban_payload', JSON.stringify(payload));

                    fetch('<?php echo base_url("cbt/kerjakan/simpan-jawaban"); ?>', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data && data.status === 'kicked') {
                            isExamSubmitted = true;
                            alert(data.message || 'Akun Anda terdeteksi login di perangkat lain! Sesi ini dihentikan.');
                            window.location.replace('<?php echo base_url("apk/logout.php"); ?>');
                            return;
                        }
                        if (data && data.status === 'success') {
                            showSaveIndicator('Tersimpan di Cloud ✓', false);
                        } else {
                            showSaveIndicator('Tersimpan Lokal', false);
                        }
                    })
                    .catch(() => {
                        showSaveIndicator('Tersimpan Lokal', false);
                    });
                }, 400);
            } else if (syncCloud && isSimulasi) {
                showSaveIndicator('Tersimpan di Pratinjau ✓', false);
            }
        }

        function showSaveIndicator(text, isSaving) {
            const el = document.getElementById('saveIndicator');
            const txtEl = document.getElementById('saveIndicatorText');
            if (el && txtEl) {
                txtEl.textContent = text;
                el.style.opacity = '1';
                if (isSaving) {
                    el.style.color = '#0284c7';
                    el.style.background = '#f0f9ff';
                    el.style.borderColor = '#bae6fd';
                } else {
                    el.style.color = '#16a34a';
                    el.style.background = '#f0fdf4';
                    el.style.borderColor = '#bbf7d0';
                }
            }
        }

        function loadQuestion(idx) {
            isNavigatingQuestion = true;
            lastUserActionTime = Date.now();
            setTimeout(() => { isNavigatingQuestion = false; }, 1500);
            if (idx < 0 || idx >= totalSoal) return;
            const q = (Array.isArray(soalList) && soalList[idx]) ? soalList[idx] : null;
            if (!q) {
                const qEl = document.getElementById('questionText');
                if (qEl) qEl.innerHTML = 'Butir pertanyaan belum tersedia atau gagal dimuat.';
                return;
            }
            currentIndex = idx;
            saveCurrentAnswers(false); // Simpan nomor soal terakhir yang dibuka
            if (typeof startNavCooldown === 'function') startNavCooldown();

            const qBadge = document.getElementById('currentQBadge');
            if (qBadge) qBadge.innerHTML = `Soal <strong>${idx + 1}</strong> <span style="font-weight:600;opacity:0.75;">/ ${totalSoal}</span>`;
            const mobBadge = document.getElementById('mobileQBadge');
            if (mobBadge) mobBadge.textContent = `${idx + 1}/${totalSoal} Soal ▾`;
            
            // Sinkronisasi status tombol Previous / Next / Selesai (Desktop & Mobile)
            const isFirst = (idx === 0);
            const isLast = (idx === totalSoal - 1);

            const btnPrev = document.getElementById('btnPrev');
            const btnNext = document.getElementById('btnNext');
            const btnSubmitModal = document.getElementById('btnSubmitModal');
            if (btnPrev) btnPrev.style.visibility = isFirst ? 'hidden' : 'visible';
            if (btnNext) btnNext.style.display = isLast ? 'none' : 'inline-flex';
            if (btnSubmitModal) btnSubmitModal.style.display = isLast ? 'inline-flex' : 'none';

            const btnPrevMob = document.getElementById('btnPrevMobile');
            const btnNextMob = document.getElementById('btnNextMobile');
            const btnSubmitMob = document.getElementById('btnSubmitMobile');
            if (btnPrevMob) {
                btnPrevMob.style.opacity = isFirst ? '0.35' : '1';
                btnPrevMob.style.pointerEvents = isFirst ? 'none' : 'auto';
            }
            if (btnNextMob) btnNextMob.style.display = isLast ? 'none' : 'inline-flex';
            if (btnSubmitMob) btnSubmitMob.style.display = isLast ? 'inline-flex' : 'none';
            if (isLast) {
                updateSubmitButtonAppearance();
            }

            // Sinkronisasi status Ragu-Ragu
            const isRagu = !!raguState[idx];
            const btnRagu = document.getElementById('btnRagu');
            const btnRaguMob = document.getElementById('btnRaguMobile');
            if (btnRagu) {
                if (isRagu) btnRagu.classList.add('active'); else btnRagu.classList.remove('active');
            }
            if (btnRaguMob) {
                if (isRagu) btnRaguMob.classList.add('active'); else btnRaguMob.classList.remove('active');
            }

            // Render Teks Pertanyaan (Mendukung HTML Rich Text, Underline, dan Diagram SVG)
            const qEl = document.getElementById('questionText');
            const pText = (q && q.pertanyaan) ? String(q.pertanyaan) : '';
            if (pText.includes('<div') || pText.includes('<p') || pText.includes('<svg') || pText.includes('<table')) {
                if (qEl) qEl.innerHTML = pText;
            } else {
                if (qEl) qEl.innerHTML = pText ? pText.replace(/\n/g, '<br>') : 'Tidak ada teks pertanyaan.';
            }

            const container = document.getElementById('optionsContainer');
            if (!container) return;
            container.innerHTML = '';

            const qType = q.tipe_soal || 'sec_pg';
            const isBsType = ['sec_bs', 'bs', 'benar_salah', 'tabel_bs', 'tabel_benar_salah'].includes(qType) 
                || (pText && (pText.includes('TABEL BENAR / SALAH') || pText.includes('BENAR / SALAH') || pText.includes('Benar / Salah')));
            
            if (qType === 'sec_pgk') {
                // MODEL 2: Pilihan Ganda Kompleks (Multi-Select Checkboxes)
                let curAns = [];
                if (Array.isArray(userAnswers[idx])) {
                    curAns = userAnswers[idx];
                } else if (typeof userAnswers[idx] === 'string' && userAnswers[idx]) {
                    curAns = userAnswers[idx].split(',').map(s => s.trim().toUpperCase());
                }

                let kData = {};
                try { kData = JSON.parse(q.konten_tambahan || '{}'); } catch(e) {}
                const pgkOptions = [];
                if (kData.opsi && Array.isArray(kData.opsi)) {
                    kData.opsi.forEach((o, i) => {
                        const letter = ['A','B','C','D','E','F'][i];
                        pgkOptions.push({ key: letter, text: o.teks });
                    });
                } else {
                    ['A','B','C','D','E'].forEach(k => {
                        if (q['opsi_' + k.toLowerCase()]) {
                            pgkOptions.push({ key: k, text: q['opsi_' + k.toLowerCase()] });
                        }
                    });
                }

                // Acak Opsi PGK jika isAcakOpsi aktif (Seeded PRNG)
                if (isAcakOpsi && pgkOptions.length > 1) {
                    const seedPgk = (Math.imul((pesertaId || 101), 7919) + Math.imul((q.id || (idx + 1)), 23)) >>> 0;
                    let curSeedPgk = seedPgk;
                    for (let i = pgkOptions.length - 1; i > 0; i--) {
                        curSeedPgk = (curSeedPgk * 1664525 + 1013904223) >>> 0;
                        const j = Math.floor((((curSeedPgk ^ (curSeedPgk >>> 14)) >>> 0) / 4294967296) * (i + 1));
                        const tmp = pgkOptions[i];
                        pgkOptions[i] = pgkOptions[j];
                        pgkOptions[j] = tmp;
                    }
                }

                // Petunjuk Centang PG Kompleks (Multi-Select)
                const hintEl = document.createElement('div');
                hintEl.style.cssText = 'font-size:0.78rem; color:#4f46e5; font-weight:700; background:#eef2ff; border:1px solid #c7d2fe; padding:8px 12px; border-radius:10px; margin-bottom:12px; display:inline-flex; align-items:center; gap:6px;';
                hintEl.innerHTML = '<i data-lucide="check-square" style="width:15px; height:15px; color:#4f46e5;"></i> Petunjuk: Centang kotak pada satu atau beberapa pilihan yang menurut Anda benar.';
                container.appendChild(hintEl);

                pgkOptions.forEach(opt => {
                    const isChecked = curAns.includes(opt.key);
                    const item = document.createElement('div');
                    item.className = 'opt-label' + (isChecked ? ' selected' : '');
                    item.style.cursor = 'pointer';
                    item.style.display = 'flex';
                    item.style.alignItems = 'center';
                    item.style.gap = '12px';
                    item.onclick = () => {
                        let updated = [...curAns];
                        if (updated.includes(opt.key)) {
                            updated = updated.filter(x => x !== opt.key);
                        } else {
                            updated.push(opt.key);
                        }
                        updated.sort();
                        userAnswers[idx] = updated.join(', ');
                        loadQuestion(idx);
                        renderPalette();
                        saveCurrentAnswers(true);
                    };

                    item.innerHTML = `
                        <div style="width:24px; height:24px; min-width:24px; border-radius:6px; border:2px solid ${isChecked ? '#4f46e5' : '#94a3b8'}; background:${isChecked ? '#4f46e5' : '#ffffff'}; color:${isChecked ? '#ffffff' : 'transparent'}; display:flex; align-items:center; justify-content:center; font-size:14px; font-weight:900; box-shadow:${isChecked ? '0 2px 6px rgba(79,70,229,0.35)' : 'none'}; transition:all 0.15s ease;">✓</div>
                        <div class="opt-text" style="flex:1; font-weight:${isChecked ? '700' : '600'}; color:${isChecked ? '#1e1b4b' : '#334155'};">${opt.text}</div>
                    `;
                    container.appendChild(item);
                });
                if (window.lucide) lucide.createIcons();

            } else if (isBsType) {
                // MODEL 3: Tabel Pernyataan Benar / Salah (Akurat & Tidak Pernah Kosong)
                let kData = {};
                try { 
                    kData = typeof q.konten_tambahan === 'string' ? JSON.parse(q.konten_tambahan || '{}') : (q.konten_tambahan || {}); 
                } catch(e) {}
                
                let butir = kData.butir || kData.pernyataan || kData.items || (Array.isArray(kData) ? kData : []);

                // Fallback jika butir kosong: ekstrak dari kunci_jawaban JSON jika ada
                if (!Array.isArray(butir) || butir.length === 0) {
                    try {
                        const kArr = JSON.parse(q.kunci_jawaban || '[]');
                        if (Array.isArray(kArr) && kArr.length > 0) {
                            butir = kArr.map((k, kI) => ({
                                teks: `Pernyataan materi ke-${kI + 1}`,
                                kunci: String(k)
                            }));
                        }
                    } catch(e) {}
                }

                // Fallback darurat jika tetap kosong agar tabel pernyataan selalu tampil
                if (!Array.isArray(butir) || butir.length === 0) {
                    butir = [
                        { teks: 'Pernyataan materi ke-1' },
                        { teks: 'Pernyataan materi ke-2' },
                        { teks: 'Pernyataan materi ke-3' }
                    ];
                }

                let curAns = {};
                try {
                    if (typeof userAnswers[idx] === 'object' && userAnswers[idx] !== null) {
                        curAns = userAnswers[idx];
                    } else if (typeof userAnswers[idx] === 'string' && userAnswers[idx]) {
                        curAns = JSON.parse(userAnswers[idx]);
                    }
                } catch(e) {}
                if (typeof curAns !== 'object' || curAns === null) curAns = {};

                const table = document.createElement('table');
                table.style.cssText = 'width:100%; border-collapse:collapse; margin-top:14px; font-size:0.92rem; background:#ffffff; border-radius:12px; overflow:hidden; border:1.5px solid #cbd5e1; box-shadow:0 1px 3px rgba(0,0,0,0.05);';
                table.innerHTML = `
                    <thead>
                        <tr style="background:#f8fafc; color:#334155; border-bottom:2px solid #cbd5e1;">
                            <th style="padding:12px 14px; text-align:left; font-weight:800;">Pernyataan Materi</th>
                            <th style="padding:12px 10px; text-align:center; width:90px; font-weight:800; border-left:1px solid #e2e8f0;">Benar</th>
                            <th style="padding:12px 10px; text-align:center; width:90px; font-weight:800; border-left:1px solid #e2e8f0;">Salah</th>
                        </tr>
                    </thead>
                    <tbody id="bsTbody_${idx}"></tbody>
                `;
                const tbody = table.querySelector(`#bsTbody_${idx}`);
                butir.forEach((b, bIdx) => {
                    const row = document.createElement('tr');
                    row.style.borderBottom = '1px solid #e2e8f0';
                    const bTeks = (typeof b === 'object' && b !== null) ? (b.teks || b.pernyataan || b.text || b.label || `Pernyataan ${bIdx + 1}`) : String(b);
                    const isB = (curAns[bIdx] === 'Benar');
                    const isS = (curAns[bIdx] === 'Salah');
                    row.innerHTML = `
                        <td style="padding:12px 14px; color:#1e293b; font-weight:600; line-height:1.5;">${bTeks}</td>
                        <td style="padding:8px 10px; text-align:center; border-left:1px solid #e2e8f0;">
                            <div role="button" class="bs-btn-benar" style="display:inline-block; padding:7px 14px; font-size:0.82rem; font-weight:800; border-radius:8px; cursor:pointer; user-select:none; transition:all 0.15s; background:${isB ? '#16a34a' : '#ffffff'}; color:${isB ? '#ffffff' : '#16a34a'}; border:1.5px solid #86efac; box-shadow:${isB ? '0 2px 4px rgba(22,163,74,0.3)' : 'none'};">
                                ${isB ? '✓ Benar' : 'Benar'}
                            </div>
                        </td>
                        <td style="padding:8px 10px; text-align:center; border-left:1px solid #e2e8f0;">
                            <div role="button" class="bs-btn-salah" style="display:inline-block; padding:7px 14px; font-size:0.82rem; font-weight:800; border-radius:8px; cursor:pointer; user-select:none; transition:all 0.15s; background:${isS ? '#dc2626' : '#ffffff'}; color:${isS ? '#ffffff' : '#dc2626'}; border:1.5px solid #fca5a5; box-shadow:${isS ? '0 2px 4px rgba(220,38,38,0.3)' : 'none'};">
                                ${isS ? '✕ Salah' : 'Salah'}
                            </div>
                        </td>
                    `;
                    const bBtn = row.querySelector('.bs-btn-benar');
                    const sBtn = row.querySelector('.bs-btn-salah');

                    function selectBsAnswer(choice) {
                        isNavigatingQuestion = true;
                        lastUserActionTime = Date.now();
                        setTimeout(() => { isNavigatingQuestion = false; }, 1500);

                        curAns[bIdx] = choice;
                        userAnswers[idx] = { ...curAns };

                        if (choice === 'Benar') {
                            bBtn.style.background = '#16a34a';
                            bBtn.style.color = '#ffffff';
                            bBtn.style.boxShadow = '0 2px 4px rgba(22,163,74,0.3)';
                            bBtn.textContent = '✓ Benar';

                            sBtn.style.background = '#ffffff';
                            sBtn.style.color = '#dc2626';
                            sBtn.style.boxShadow = 'none';
                            sBtn.textContent = 'Salah';
                        } else {
                            sBtn.style.background = '#dc2626';
                            sBtn.style.color = '#ffffff';
                            sBtn.style.boxShadow = '0 2px 4px rgba(220,38,38,0.3)';
                            sBtn.textContent = '✕ Salah';

                            bBtn.style.background = '#ffffff';
                            bBtn.style.color = '#16a34a';
                            bBtn.style.boxShadow = 'none';
                            bBtn.textContent = 'Benar';
                        }

                        renderPalette();
                        saveCurrentAnswers(true);
                    }

                    bBtn.onclick = () => selectBsAnswer('Benar');
                    sBtn.onclick = () => selectBsAnswer('Salah');
                    tbody.appendChild(row);
                });
                container.appendChild(table);

            } else if (qType === 'sec_jodoh') {
                // MODEL 4: Menjodohkan (Interaktif Tarik Garis Melengkung Berwarna)
                let kData = {};
                try { kData = JSON.parse(q.konten_tambahan || '{}'); } catch(e) {}
                const pasangan = kData.pasangan || [];
                let curAns = {};
                try {
                    if (typeof userAnswers[idx] === 'object' && userAnswers[idx] !== null) {
                        curAns = userAnswers[idx];
                    } else if (typeof userAnswers[idx] === 'string' && userAnswers[idx]) {
                        curAns = JSON.parse(userAnswers[idx]);
                    }
                } catch(e) {}
                if (typeof curAns !== 'object' || curAns === null) curAns = {};

                // Pastikan tidak ada duplikasi jawaban (1-to-1) dari cache lokal lama
                const seenAnswers = new Set();
                Object.keys(curAns).forEach(k => {
                    const ansVal = curAns[k];
                    if (seenAnswers.has(ansVal)) {
                        delete curAns[k];
                    } else {
                        seenAnswers.add(ansVal);
                    }
                });

                // Pilihan respon sisi kanan HARUS DIACAK (shuffled) agar tidak sejajar lurus dengan premis sisi kiri!
                // Gunakan seeded shuffle berbasis (q.id + pesertaId + idx) agar urutan acak tetap konsisten selama ujian siswa.
                function getShuffledResponses(questionObj, pairList, questionIdx) {
                    if (questionObj._shuffledResponses && Array.isArray(questionObj._shuffledResponses)) {
                        return questionObj._shuffledResponses;
                    }
                    const rawList = Array.from(new Set(pairList.map(p => p.respon)));
                    if (rawList.length <= 1) {
                        questionObj._shuffledResponses = rawList;
                        return rawList;
                    }

                    // PRNG Seeded: menghasilkan acakan unik per siswa & per butir soal, stabil saat navigasi / refresh
                    const qIdNum = parseInt(questionObj.id) || ((questionIdx + 1) * 31);
                    const pIdNum = parseInt(typeof pesertaId !== 'undefined' ? pesertaId : 0) || 73;
                    let seed = (qIdNum * 47) + (pIdNum * 23) + (questionIdx * 17) + 11;
                    function nextRnd() {
                        seed = (seed * 9301 + 49297) % 233280;
                        return seed / 233280;
                    }

                    const shuffled = [...rawList];
                    for (let i = shuffled.length - 1; i > 0; i--) {
                        const j = Math.floor(nextRnd() * (i + 1));
                        const tmp = shuffled[i];
                        shuffled[i] = shuffled[j];
                        shuffled[j] = tmp;
                    }

                    // Cek apakah hasil acakan kebetulan persis sama dengan urutan asli
                    let sameOrder = true;
                    for (let i = 0; i < shuffled.length; i++) {
                        if (shuffled[i] !== rawList[i]) {
                            sameOrder = false;
                            break;
                        }
                    }
                    // Jika kebetulan sama persis (misal 2 atau 3 opsi), rotasikan 1 langkah agar pasti teracak!
                    if (sameOrder && shuffled.length > 1) {
                        const firstItem = shuffled.shift();
                        shuffled.push(firstItem);
                    }

                    questionObj._shuffledResponses = shuffled;
                    return shuffled;
                }

                const allRespon = getShuffledResponses(q, pasangan, idx);
                let selectedLeftIdx = null;

                const wrapper = document.createElement('div');
                wrapper.className = 'matching-wrapper';

                wrapper.innerHTML = `
                    <div class="matching-toolbar">
                        <div class="matching-hint" id="matchingHint_${idx}">
                            <i data-lucide="sparkles" style="width:16px;height:16px;color:#0284c7;"></i>
                            <span id="hintText_${idx}">Klik pernyataan di kolom kiri, lalu klik jawaban yang sesuai di kanan untuk membuat garis melengkung.</span>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <button type="button" class="btn" id="btnResetLines_${idx}" style="font-size:0.75rem; font-weight:700; color:#dc2626; background:#fff1f2; border:1px solid #fecdd3; border-radius:12px; padding:6px 14px; cursor:pointer;">
                                <i data-lucide="rotate-ccw" style="width:13px;height:13px;vertical-align:middle;margin-right:3px;"></i> Reset Garis
                            </button>
                        </div>
                    </div>

                    <div class="matching-board" id="matchingBoard_${idx}">
                        <svg class="matching-svg" id="matchingSvg_${idx}"></svg>
                        
                        <!-- Kolom Kiri: Pernyataan (Premis) -->
                        <div class="matching-col matching-left" id="matchingLeft_${idx}">
                            <div style="font-size:0.72rem; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:2px; display:flex; align-items:center; gap:6px;">
                                <span style="width:8px; height:8px; border-radius:50%; background:#2563eb;"></span> Kolom Pernyataan
                            </div>
                        </div>

                        <!-- Kolom Kanan: Pilihan Jawaban (Respon) -->
                        <div class="matching-col matching-right" id="matchingRight_${idx}">
                            <div style="font-size:0.72rem; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:2px; display:flex; align-items:center; gap:6px;">
                                <span style="width:8px; height:8px; border-radius:50%; background:#059669;"></span> Pilihan Jawaban
                            </div>
                        </div>
                    </div>
                `;

                const board = wrapper.querySelector(`#matchingBoard_${idx}`);
                const svg = wrapper.querySelector(`#matchingSvg_${idx}`);
                const leftCol = wrapper.querySelector(`#matchingLeft_${idx}`);
                const rightCol = wrapper.querySelector(`#matchingRight_${idx}`);
                const hintEl = wrapper.querySelector(`#hintText_${idx}`);

                function updateHint(text) {
                    if (hintEl) hintEl.textContent = text;
                }

                // Render Kartu Kolom Kiri (Pernyataan)
                pasangan.forEach((p, pIdx) => {
                    const lc = document.createElement('div');
                    lc.className = 'matching-card';
                    lc.setAttribute('data-idx', pIdx);
                    const col = MATCH_COLORS[pIdx % MATCH_COLORS.length];

                    lc.innerHTML = `
                        <div style="display:flex; align-items:center; gap:10px;">
                            <span style="display:inline-flex; align-items:center; justify-content:center; width:24px; height:24px; border-radius:50%; background:${col.line}; color:#fff; font-size:0.78rem; font-weight:800; flex-shrink:0;">${pIdx + 1}</span>
                            <span style="font-size:0.92rem; font-weight:700; color:#1e293b;">${p.premis}</span>
                        </div>
                        <div class="connector-dot"></div>
                    `;

                    lc.onclick = () => {
                        if (selectedLeftIdx === pIdx) {
                            selectedLeftIdx = null;
                            lc.classList.remove('selected-source');
                            updateHint('Klik pernyataan di kiri, lalu klik jawaban yang sesuai di kanan.');
                        } else {
                            selectedLeftIdx = pIdx;
                            leftCol.querySelectorAll('.matching-card').forEach(c => c.classList.remove('selected-source'));
                            lc.classList.add('selected-source');
                            updateHint(`Pernyataan [${pIdx + 1}] aktif (Garis ${col.name}). Silakan klik pilihan jawaban di kolom kanan!`);
                        }
                    };
                    leftCol.appendChild(lc);
                });

                // Render Kartu Kolom Kanan (Pilihan Jawaban)
                allRespon.forEach((r, rIdx) => {
                    const rc = document.createElement('div');
                    rc.className = 'matching-card';
                    rc.setAttribute('data-val', r);
                    const letterBadge = String.fromCharCode(65 + (rIdx % 26));

                    rc.innerHTML = `
                        <div class="connector-dot"></div>
                        <div style="display:flex; align-items:center; justify-content:space-between; width:100%; gap:8px;">
                            <div style="display:flex; align-items:center; gap:8px;">
                                <span style="display:inline-flex; align-items:center; justify-content:center; width:22px; height:22px; border-radius:6px; background:#f1f5f9; color:#475569; font-size:0.75rem; font-weight:800; flex-shrink:0; border:1px solid #cbd5e1;">${letterBadge}</span>
                                <span style="font-size:0.92rem; font-weight:700; color:#1e293b;">${r}</span>
                            </div>
                            <div class="match-badge-wrap" style="display:flex; gap:4px; flex-wrap:wrap;"></div>
                        </div>
                    `;

                    rc.onclick = () => {
                        if (selectedLeftIdx !== null) {
                            // 1. Jika diklik pada jawaban yang sama persis dengan pasangan aktif, lepaskan garis (toggle lepas)
                            if (curAns[selectedLeftIdx] === r) {
                                delete curAns[selectedLeftIdx];
                                userAnswers[idx] = { ...curAns };
                                leftCol.querySelectorAll('.matching-card').forEach(c => c.classList.remove('selected-source'));
                                selectedLeftIdx = null;
                                drawLines();
                                renderPalette();
                                saveCurrentAnswers(true);
                                updateHint('Pasangan garis dilepas. Silakan klik pernyataan di kiri untuk memasangkan kembali.');
                                return;
                            }

                            // 2. ATURAN 1-TO-1 STRICT: 1 garis hanya boleh ke 1 pilihan jawaban di sisi kanan!
                            // Jika jawaban di kolom kanan ini sebelumnya sudah dipasangkan dengan pernyataan lain di kiri,
                            // lepaskan pasangan lama tersebut agar tidak ada 2 atau 3 garis menumpuk ke 1 kotak jawaban.
                            let reallocatedFrom = null;
                            Object.keys(curAns).forEach(k => {
                                if (curAns[k] === r && parseInt(k) !== selectedLeftIdx) {
                                    reallocatedFrom = parseInt(k) + 1;
                                    delete curAns[k];
                                }
                            });

                            curAns[selectedLeftIdx] = r;
                            userAnswers[idx] = { ...curAns };

                            leftCol.querySelectorAll('.matching-card').forEach(c => c.classList.remove('selected-source'));
                            const connectedCol = MATCH_COLORS[selectedLeftIdx % MATCH_COLORS.length];
                            selectedLeftIdx = null;

                            drawLines();
                            renderPalette();
                            saveCurrentAnswers(true);
                            if (reallocatedFrom !== null) {
                                updateHint(`Garis lengkung ${connectedCol.name} terhubung! (Jawaban dialihkan dari Pernyataan [${reallocatedFrom}] karena 1 jawaban hanya boleh untuk 1 pernyataan).`);
                            } else {
                                updateHint(`Garis lengkung berwarna ${connectedCol.name} berhasil terhubung!`);
                            }
                        } else {
                            const connectedLeft = Object.keys(curAns).filter(k => curAns[k] === r);
                            if (connectedLeft.length > 0) {
                                const pNo = parseInt(connectedLeft[0]);
                                selectedLeftIdx = pNo;
                                leftCol.querySelectorAll('.matching-card').forEach((c, cIdx) => {
                                    if (cIdx === pNo) c.classList.add('selected-source');
                                    else c.classList.remove('selected-source');
                                });
                                const connectedCol = MATCH_COLORS[pNo % MATCH_COLORS.length];
                                updateHint(`Pernyataan [${pNo + 1}] (${connectedCol.name}) aktif. Klik pilihan lain di kanan jika ingin memindahkan, atau klik lagi untuk melepas garis.`);
                            } else {
                                updateHint('Silakan klik salah satu pernyataan di sebelah kiri terlebih dahulu.');
                            }
                        }
                    };
                    rightCol.appendChild(rc);
                });

                // Fungsi Menggambar Garis Melengkung (Cubic Bezier S-Curves)
                function drawLines() {
                    svg.innerHTML = '';
                    const boardRect = board.getBoundingClientRect();
                    svg.setAttribute('viewBox', `0 0 ${boardRect.width} ${boardRect.height}`);

                    const leftCards = leftCol.querySelectorAll('.matching-card');
                    const rightCards = rightCol.querySelectorAll('.matching-card');

                    // Reset styling kartu kanan
                    rightCards.forEach(rc => {
                        rc.style.borderColor = '#e2e8f0';
                        rc.style.background = '#f8fafc';
                        const badgeWrap = rc.querySelector('.match-badge-wrap');
                        if (badgeWrap) badgeWrap.innerHTML = '';
                        const dot = rc.querySelector('.connector-dot');
                        if (dot) {
                            dot.style.background = '#94a3b8';
                            dot.style.boxShadow = 'none';
                        }
                    });

                    leftCards.forEach((lc, pIdx) => {
                        const col = MATCH_COLORS[pIdx % MATCH_COLORS.length];
                        const dot = lc.querySelector('.connector-dot');
                        const targetVal = curAns[pIdx];

                        if (targetVal) {
                            lc.style.borderColor = col.border;
                            lc.style.background = col.bg;
                            if (dot) {
                                dot.style.background = col.line;
                                dot.style.boxShadow = `0 0 0 4px ${col.line}35`;
                            }

                            let targetRc = null;
                            rightCards.forEach(rc => {
                                if (rc.getAttribute('data-val') === targetVal) {
                                    targetRc = rc;
                                }
                            });

                            if (targetRc) {
                                targetRc.style.borderColor = col.border;
                                targetRc.style.background = col.bg;
                                const rDot = targetRc.querySelector('.connector-dot');
                                if (rDot) {
                                    rDot.style.background = col.line;
                                    rDot.style.boxShadow = `0 0 0 4px ${col.line}35`;
                                }

                                const badgeWrap = targetRc.querySelector('.match-badge-wrap');
                                if (badgeWrap) {
                                    const badge = document.createElement('span');
                                    badge.style.cssText = `background:${col.line}; color:#ffffff; font-size:0.75rem; font-weight:800; padding:2px 8px; border-radius:12px; display:inline-flex; align-items:center; gap:3px; box-shadow:0 1px 3px rgba(0,0,0,0.15);`;
                                    badge.innerHTML = `<span>[${pIdx + 1}]</span>`;
                                    badgeWrap.appendChild(badge);
                                }

                                const lDotRect = dot.getBoundingClientRect();
                                const rDotRect = rDot.getBoundingClientRect();

                                const x1 = lDotRect.left + lDotRect.width / 2 - boardRect.left;
                                const y1 = lDotRect.top + lDotRect.height / 2 - boardRect.top;
                                const x2 = rDotRect.left + rDotRect.width / 2 - boardRect.left;
                                const y2 = rDotRect.top + rDotRect.height / 2 - boardRect.top;

                                // Garis Bezier Melengkung Halus (S-Curve)
                                const dx = Math.max(35, (x2 - x1) * 0.48);
                                const pathD = `M ${x1} ${y1} C ${x1 + dx} ${y1}, ${x2 - dx} ${y2}, ${x2} ${y2}`;

                                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                                path.setAttribute('d', pathD);
                                path.setAttribute('stroke', col.line);
                                path.setAttribute('stroke-width', '3.5');
                                path.setAttribute('stroke-linecap', 'round');
                                path.setAttribute('fill', 'none');
                                path.style.filter = `drop-shadow(0 2px 6px ${col.line}50)`;
                                svg.appendChild(path);

                                const c1 = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
                                c1.setAttribute('cx', x1); c1.setAttribute('cy', y1); c1.setAttribute('r', '4');
                                c1.setAttribute('fill', col.line);
                                svg.appendChild(c1);

                                const c2 = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
                                c2.setAttribute('cx', x2); c2.setAttribute('cy', y2); c2.setAttribute('r', '4');
                                c2.setAttribute('fill', col.line);
                                svg.appendChild(c2);
                            }
                        } else {
                            lc.style.borderColor = '#e2e8f0';
                            lc.style.background = '#f8fafc';
                            if (dot) {
                                dot.style.background = '#94a3b8';
                                dot.style.boxShadow = 'none';
                            }
                        }
                    });
                }

                // Tombol Reset Garis
                const btnReset = wrapper.querySelector(`#btnResetLines_${idx}`);
                btnReset.onclick = () => {
                    curAns = {};
                    userAnswers[idx] = {};
                    selectedLeftIdx = null;
                    leftCol.querySelectorAll('.matching-card').forEach(c => c.classList.remove('selected-source'));
                    drawLines();
                    renderPalette();
                    saveCurrentAnswers(true);
                    updateHint('Seluruh garis telah dilepas. Silakan hubungkan kembali.');
                };

                container.appendChild(wrapper);

                // Gambar garis awal setelah DOM dirender

            setTimeout(() => {
                    drawLines();
                    lucide.createIcons();
                }, 40);

                window.refreshMatching = drawLines;

            } else if (qType === 'sec_isian' || qType === 'sec_essay') {
                // MODEL 5: Isian Singkat / Uraian
                const curVal = userAnswers[idx] || '';
                const box = document.createElement('div');
                box.style.cssText = 'background:#ffffff; border:1.5px solid #cbd5e1; border-radius:12px; padding:16px; margin-top:12px; box-shadow:0 1px 3px rgba(0,0,0,0.04);';
                box.innerHTML = `
                    <label style="font-size:0.88rem; font-weight:800; color:#334155; display:block; margin-bottom:10px;">
                        Tuliskan Jawaban Singkat Anda di Bawah Ini:
                    </label>
                    <input type="text" class="input-sm" id="isianInput_${idx}" value="${curVal}" placeholder="Ketik jawaban angka atau kata di sini..." style="width:100%; font-size:1.1rem; font-weight:800; color:#0f172a; padding:12px 16px; border:2px solid #0284c7; border-radius:10px; background:#f0f9ff; outline:none;">
                `;
                const inp = box.querySelector(`#isianInput_${idx}`);
                inp.oninput = () => {
                    userAnswers[idx] = inp.value;
                    renderPalette();
                    saveCurrentAnswers(true);
                };
                container.appendChild(box);

            } else {
                // MODEL 1: Pilihan Ganda Biasa (A, B, C, D, E)
                const opts = getQuestionOptions(q, idx);
                opts.forEach(opt => {
                    const isSelected = (userAnswers[idx] === opt.origKey);
                    const item = document.createElement('div');
                    item.className = 'opt-label' + (isSelected ? ' selected' : '');
                    item.onclick = () => selectOption(idx, opt.origKey);

                    item.innerHTML = `
                        <div class="opt-key">${opt.visualKey}</div>
                        <div class="opt-text">${opt.text}</div>
                    `;
                    container.appendChild(item);
                });
            }

            updatePaletteCurrent();
            try { applyArabicTypographyAndBidi(); } catch(e) {}
        }

        // Format otomatis teks Arab (rata kanan RTL untuk full Arab, baris baru / isolasi BiDi untuk Arab di tengah teks Latin)
        function applyArabicTypographyAndBidi() {
            const arCharRe = /[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF]/;
            const arGlobalRe = /[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF]/g;
            const latinGlobalRe = /[A-Za-z]/g;
            const arRunRe = /([\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF][\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF\u064B-\u065F\u0670\u06D6-\u06ED\s،؛؟۝۞«»()\-]*[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF\u064B-\u065F\u0670\u06D6-\u06ED])/g;

            function processMixedNodes(el, allowBlock = true) {
                const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null, false);
                const nodes = [];
                let n;
                while ((n = walker.nextNode())) {
                    if (!n.parentElement) continue;
                    const tag = n.parentElement.tagName;
                    if (['SCRIPT', 'STYLE', 'SVG', 'TEXTAREA', 'INPUT'].includes(tag)) continue;
                    if (n.parentElement.closest('.arabic-block-rtl, .arabic-inline-rtl, .opt-text-rtl, .matching-text-rtl')) continue;
                    if (arCharRe.test(n.nodeValue)) nodes.push(n);
                }

                nodes.forEach(textNode => {
                    const text = textNode.nodeValue;
                    const parts = text.split(arRunRe);
                    if (parts.length <= 1) return;

                    const frag = document.createDocumentFragment();
                    parts.forEach(part => {
                        if (!part) return;
                        if (arCharRe.test(part)) {
                            const trimmed = part.trim();
                            const arCount = (trimmed.match(arGlobalRe) || []).length;
                            const wordCount = trimmed.split(/\s+/).filter(Boolean).length;
                            if (allowBlock && (arCount >= 18 || wordCount >= 3)) {
                                const blk = document.createElement('div');
                                blk.className = 'arabic-block-rtl';
                                blk.setAttribute('dir', 'rtl');
                                blk.textContent = trimmed;
                                frag.appendChild(blk);
                            } else {
                                const sp = document.createElement('span');
                                sp.className = 'arabic-inline-rtl';
                                sp.setAttribute('dir', 'rtl');
                                sp.textContent = trimmed;
                                frag.appendChild(sp);
                            }
                        } else {
                            frag.appendChild(document.createTextNode(part));
                        }
                    });
                    textNode.parentNode.replaceChild(frag, textNode);
                });
            }

            const qEl = document.getElementById('questionText');
            if (qEl) {
                qEl.classList.remove('question-text-rtl');
                qEl.removeAttribute('dir');
                qEl.style.textAlign = '';
                const txt = qEl.textContent || '';
                const arLen = (txt.match(arGlobalRe) || []).length;
                const latLen = (txt.match(latinGlobalRe) || []).length;
                if (arLen >= 5 && latLen === 0) {
                    qEl.classList.add('question-text-rtl');
                    qEl.setAttribute('dir', 'rtl');
                    qEl.style.textAlign = 'right';
                } else if (arLen > 0) {
                    processMixedNodes(qEl, true);
                }
            }

            document.querySelectorAll('#optionsContainer .opt-text').forEach(optEl => {
                const txt = optEl.textContent || '';
                const arLen = (txt.match(arGlobalRe) || []).length;
                const latLen = (txt.match(latinGlobalRe) || []).length;
                if (arLen >= 3 && latLen <= 3) {
                    optEl.classList.add('opt-text-rtl');
                    optEl.setAttribute('dir', 'rtl');
                } else if (arLen > 0) {
                    optEl.classList.remove('opt-text-rtl');
                    optEl.setAttribute('dir', 'ltr');
                    optEl.style.textAlign = 'left';
                    processMixedNodes(optEl, true);
                }
            });

            // Benar / Salah (tabel pernyataan)
            document.querySelectorAll('#optionsContainer tbody td:first-child').forEach(tdEl => {
                const txt = tdEl.textContent || '';
                const arLen = (txt.match(arGlobalRe) || []).length;
                const latLen = (txt.match(latinGlobalRe) || []).length;
                if (arLen >= 3 && latLen <= 3) {
                    tdEl.classList.add('matching-text-rtl');
                    tdEl.setAttribute('dir', 'rtl');
                } else if (arLen > 0) {
                    tdEl.setAttribute('dir', 'ltr');
                    tdEl.style.textAlign = 'left';
                    processMixedNodes(tdEl, false);
                }
            });

            // Menjodohkan (kartu kiri premis & kartu kanan respon)
            document.querySelectorAll('#optionsContainer .matching-card').forEach(cardEl => {
                const txt = cardEl.textContent || '';
                const arLen = (txt.match(arGlobalRe) || []).length;
                if (arLen <= 0) return;
                // Target span teks (bukan badge nomor/huruf)
                cardEl.querySelectorAll('span').forEach(sp => {
                    const sTxt = sp.textContent || '';
                    const sAr = (sTxt.match(arGlobalRe) || []).length;
                    const sLat = (sTxt.match(latinGlobalRe) || []).length;
                    if (sAr >= 2 && sLat <= 3) {
                        sp.classList.add('matching-text-rtl');
                        sp.setAttribute('dir', 'rtl');
                    } else if (sAr > 0) {
                        sp.setAttribute('dir', 'ltr');
                        processMixedNodes(sp, false);
                    }
                });
            });
        }

        // Helper Ekstraksi & Pengacakan Opsi PG Berdasarkan Aturan acak_opsi
        function getQuestionOptions(q, idx) {
            const rawKeys = ['A', 'B', 'C', 'D', 'E'];
            const items = [];
            rawKeys.forEach(k => {
                let text = q['opsi_' + k.toLowerCase()];
                if (!text && q.konten_tambahan) {
                    try {
                        const kd = JSON.parse(q.konten_tambahan);
                        if (kd.opsi && kd.opsi[k]) text = kd.opsi[k];
                    } catch(e) {}
                }
                if (text) {
                    items.push({ origKey: k, text: text });
                }
            });

            if (!isAcakOpsi || items.length <= 1) {
                return items.map((it, i) => ({
                    visualKey: rawKeys[i],
                    origKey: it.origKey,
                    text: it.text
                }));
            }

            // Seeded deterministic PRNG per siswa & butir soal agar stabil
            const seed = (Math.imul((pesertaId || 101), 9973) + Math.imul((q.id || (idx + 1)), 31)) >>> 0;
            const shuffled = [...items];
            let curSeed = seed;
            for (let i = shuffled.length - 1; i > 0; i--) {
                curSeed = (curSeed * 1664525 + 1013904223) >>> 0;
                const j = Math.floor((((curSeed ^ (curSeed >>> 14)) >>> 0) / 4294967296) * (i + 1));
                const temp = shuffled[i];
                shuffled[i] = shuffled[j];
                shuffled[j] = temp;
            }

            return shuffled.map((it, i) => ({
                visualKey: rawKeys[i],
                origKey: it.origKey,
                text: it.text
            }));
        }

        function selectOption(qIdx, key) {
            userAnswers[qIdx] = key;
            loadQuestion(qIdx);
            renderPalette();
            saveCurrentAnswers(true);
        }

        function toggleRagu() {
            raguState[currentIndex] = !raguState[currentIndex];
            const btnRagu = document.getElementById('btnRagu');
            if (raguState[currentIndex]) {
                btnRagu.classList.add('active');
            } else {
                btnRagu.classList.remove('active');
            }
            renderPalette();
            saveCurrentAnswers(true);
        }

        const navDelaySeconds = <?= (int)$navDelaySeconds ?>;
        const minSubmitPercent = <?= (int)$minSubmitPercent ?>;
        const totalDurasiUjianDetik = <?= (int)$totalDurasiUjianDetik ?>;
        const minSubmitSeconds = minSubmitPercent > 0 ? Math.floor(totalDurasiUjianDetik * minSubmitPercent / 100) : 0;
        let navCooldownRemaining = 0;
        let navCooldownTimer = null;

        function getElapsedExamSeconds() {
            return Math.max(0, totalDurasiUjianDetik - (typeof timeLeft === 'number' ? timeLeft : totalDurasiUjianDetik));
        }

        function getMinSubmitRemainingSeconds() {
            return minSubmitSeconds > 0 ? Math.max(0, minSubmitSeconds - getElapsedExamSeconds()) : 0;
        }

        function applyNavCooldownUI() {
            const locked = navCooldownRemaining > 0;
            const secTxt = locked ? ` (${navCooldownRemaining}d)` : '';

            const btnPrev = document.getElementById('btnPrev');
            const btnNext = document.getElementById('btnNext');
            const btnPrevMob = document.getElementById('btnPrevMobile');
            const btnNextMob = document.getElementById('btnNextMobile');

            if (btnPrev) {
                btnPrev.disabled = locked;
                btnPrev.style.opacity = locked ? '0.55' : '';
                btnPrev.style.cursor = locked ? 'not-allowed' : '';
                btnPrev.innerHTML = `<i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Sebelumnya${secTxt}`;
            }
            if (btnNext) {
                btnNext.disabled = locked;
                btnNext.style.opacity = locked ? '0.55' : '';
                btnNext.style.cursor = locked ? 'not-allowed' : '';
                btnNext.innerHTML = `Selanjutnya${secTxt} <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>`;
            }
            if (btnPrevMob) {
                btnPrevMob.disabled = locked;
                if (currentIndex > 0) {
                    btnPrevMob.style.opacity = locked ? '0.45' : '1';
                    btnPrevMob.style.pointerEvents = locked ? 'none' : 'auto';
                }
                const sp = btnPrevMob.querySelector('span');
                if (sp) sp.textContent = `Sebelumnya${secTxt}`;
            }
            if (btnNextMob) {
                btnNextMob.disabled = locked;
                btnNextMob.style.opacity = locked ? '0.5' : '1';
                btnNextMob.style.pointerEvents = locked ? 'none' : 'auto';
                const sp = btnNextMob.querySelector('span');
                if (sp) sp.textContent = `Selanjutnya${secTxt}`;
            }

            document.querySelectorAll('.pal-btn').forEach(b => {
                b.disabled = locked;
                b.style.opacity = locked ? '0.5' : '';
                b.style.cursor = locked ? 'wait' : 'pointer';
                b.title = locked ? `Tunggu ${navCooldownRemaining} detik untuk pindah soal` : '';
            });

            if (window.lucide) {
                try { lucide.createIcons(); } catch(e) {}
            }
        }

        function startNavCooldown() {
            if (navDelaySeconds <= 0 || isSimulasi) return;
            if (navCooldownTimer) {
                clearInterval(navCooldownTimer);
                navCooldownTimer = null;
            }
            navCooldownRemaining = navDelaySeconds;
            applyNavCooldownUI();
            navCooldownTimer = setInterval(() => {
                navCooldownRemaining = Math.max(0, navCooldownRemaining - 1);
                applyNavCooldownUI();
                if (navCooldownRemaining <= 0) {
                    clearInterval(navCooldownTimer);
                    navCooldownTimer = null;
                }
            }, 1000);
        }

        function navigateQuestion(step) {
            if (navCooldownRemaining > 0) return;
            isNavigatingQuestion = true;
            lastUserActionTime = Date.now();
            const nextIdx = currentIndex + step;
            if (nextIdx >= 0 && nextIdx < totalSoal) {
                loadQuestion(nextIdx);
            }
            setTimeout(() => { isNavigatingQuestion = false; }, 1500);
        }

        function renderPalette() {
            const gridDesktop = document.getElementById('paletteGrid');
            const gridMobile = document.getElementById('paletteGridMobile');
            if (gridDesktop) gridDesktop.innerHTML = '';
            if (gridMobile) gridMobile.innerHTML = '';

            let answeredCount = 0;

            for (let i = 0; i < totalSoal; i++) {
                let ansTag = '';
                const ans = userAnswers[i];
                let isAnswered = false;
                const curQ = (Array.isArray(soalList) && soalList[i]) ? soalList[i] : null;
                const qType = curQ ? (curQ.tipe_soal || 'sec_pg') : 'sec_pg';
                if (ans !== undefined && ans !== null && ans !== '') {
                    if (typeof ans === 'object') {
                        if (Object.keys(ans).length > 0) {
                            answeredCount++;
                            isAnswered = true;
                            ansTag = '✓';
                        }
                    } else {
                        const str = String(ans).trim();
                        if (str.length > 0) {
                            answeredCount++;
                            isAnswered = true;
                            if (qType === 'sec_pg' && str.length === 1 && curQ) {
                                const qOpts = getQuestionOptions(curQ, i);
                                const matchOpt = qOpts.find(o => o.origKey === str);
                                ansTag = matchOpt ? matchOpt.visualKey : str;
                            } else {
                                ansTag = (qType !== 'sec_pg' || str.length > 2) ? '✓' : str;
                            }
                        }
                    }
                }

                const isCurrent = (i === currentIndex);
                const isRagu = !!raguState[i];

                function createPalButton(isForMobile = false) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'pal-btn';
                    if (isCurrent) btn.classList.add('current');
                    if (isAnswered) btn.classList.add('answered');
                    if (isRagu) {
                        btn.classList.remove('answered');
                        btn.classList.add('doubt');
                    }
                    btn.onclick = () => {
                        if (navCooldownRemaining > 0) return;
                        loadQuestion(i);
                        if (isForMobile) closeMobilePalette();
                    };
                    btn.innerHTML = `
                        <span>${i + 1}</span>
                        ${ansTag ? `<span class="pal-ans-tag">${ansTag}</span>` : ''}
                    `;
                    return btn;
                }

                if (gridDesktop) gridDesktop.appendChild(createPalButton(false));
                if (gridMobile) gridMobile.appendChild(createPalButton(true));
            }

            const answeredLabel = `${answeredCount} / ${totalSoal} Terjawab`;
            const countLabel = document.getElementById('answeredCountLabel');
            if (countLabel) countLabel.textContent = answeredLabel;
            const mobSummary = document.getElementById('drawerAnsweredSummary');
            if (mobSummary) mobSummary.textContent = answeredLabel;

            applyNavCooldownUI();
            updateSubmitButtonAppearance();
        }

        function toggleMobilePalette() {
            const drawer = document.getElementById('mobilePaletteDrawer');
            if (!drawer) return;
            if (drawer.style.display === 'flex') {
                drawer.style.display = 'none';
            } else {
                drawer.style.display = 'flex';
                renderPalette();
                if (window.lucide) lucide.createIcons();
            }
        }

        function closeMobilePalette(event) {
            const drawer = document.getElementById('mobilePaletteDrawer');
            if (drawer) drawer.style.display = 'none';
        }

        function updatePaletteCurrent() {
            const btns = document.querySelectorAll('.pal-btn');
            btns.forEach((b, i) => {
                const sEl = b.querySelector('span');
                const num = parseInt((sEl ? sEl.textContent : '0'), 10) - 1;
                if (num === currentIndex) {
                    b.classList.add('current');
                } else {
                    b.classList.remove('current');
                }
            });
        }

        function setFontSize(size) {
            const textEl = document.getElementById('questionText');
            document.querySelectorAll('.font-btn').forEach(b => b.classList.remove('active'));
            if (size === 'sm') textEl.style.fontSize = '0.92rem';
            if (size === 'md') textEl.style.fontSize = '1.08rem';
            if (size === 'lg') textEl.style.fontSize = '1.25rem';
            if (typeof window.refreshMatching === 'function') {
                setTimeout(window.refreshMatching, 50);
            }
        }

        function startTimer() {
            const display = document.getElementById('timerDisplay');
            
            function updateTimerDisplay() {
                if (timeLeft <= 0) {
                    if (display) display.textContent = '00:00:00';
                    autoSubmit('Waktu ujian telah habis!');
                    return false;
                }
                const hours = Math.floor(timeLeft / 3600);
                const minutes = Math.floor((timeLeft % 3600) / 60);
                const seconds = timeLeft % 60;
                const formatted = 
                    String(hours).padStart(2, '0') + ':' +
                    String(minutes).padStart(2, '0') + ':' +
                    String(seconds).padStart(2, '0');
                if (display) display.textContent = formatted;
                return true;
            }

            updateTimerDisplay();

            const interval = setInterval(() => {
                try {
                    const savedDl = localStorage.getItem(storageKeyDeadline);
                    if (savedDl) {
                        const dl = parseInt(savedDl, 10);
                        timeLeft = Math.max(0, Math.floor((dl - Date.now()) / 1000));
                    } else {
                        timeLeft--;
                    }
                } catch(e) {
                    timeLeft--;
                }

                if (!updateTimerDisplay()) {
                    clearInterval(interval);
                } else if (minSubmitSeconds > 0 && currentIndex === totalSoal - 1) {
                    updateSubmitButtonAppearance();
                }
            }, 1000);
        }

        const requireAllAnsweredNoDoubt = <?= json_encode($requireAllAnswered) ?>;

        /**
         * Update Tampilan Tombol Selesai Ujian (Desktop & Mobile)
         * - Warna Abu-abu jika belum semua terjawab atau masih ada ragu-ragu
         * - Warna Hijau/Terang jika sudah siap dikumpulkan
         */
        function updateSubmitButtonAppearance() {
            try {
                let answered = 0;
                let raguCount = 0;
                for (let i = 0; i < totalSoal; i++) {
                    const ans = userAnswers[i];
                    let isAns = false;
                    if (ans !== undefined && ans !== null && ans !== '') {
                        if (typeof ans === 'object') {
                            if (Object.keys(ans).length > 0) isAns = true;
                        } else if (String(ans).trim().length > 0) {
                            isAns = true;
                        }
                    }
                    if (isAns) answered++;
                    if (raguState && raguState[i]) raguCount++;
                }

                const unanswered = totalSoal - answered;
                const minWaitRem = getMinSubmitRemainingSeconds();
                const isReady = (unanswered === 0 && raguCount === 0 && minWaitRem <= 0);

                const btnSubmitDesk = document.getElementById('btnSubmitModal');
                const btnSubmitMob = document.getElementById('btnSubmitMobile');

                [btnSubmitDesk, btnSubmitMob].forEach(btn => {
                    if (!btn) return;
                    if (minWaitRem > 0) {
                        const wm = String(Math.floor(minWaitRem / 60)).padStart(2, '0');
                        const ws = String(minWaitRem % 60).padStart(2, '0');
                        btn.style.setProperty('background', '#64748b', 'important');
                        btn.style.setProperty('color', '#ffffff', 'important');
                        btn.style.setProperty('box-shadow', 'none', 'important');
                        btn.style.cursor = 'not-allowed';
                        btn.innerHTML = `<i data-lucide="hourglass" style="width: 16px; height: 16px;"></i> <span>Selesai (${wm}:${ws})</span>`;
                    } else if (isReady) {
                        btn.style.setProperty('background', 'linear-gradient(135deg, #16a34a 0%, #15803d 100%)', 'important');
                        btn.style.setProperty('color', '#ffffff', 'important');
                        btn.style.setProperty('box-shadow', '0 4px 14px rgba(22, 163, 74, 0.4)', 'important');
                        btn.style.cursor = 'pointer';
                        btn.innerHTML = `<i data-lucide="check-circle" style="width: 16px; height: 16px;"></i> <span>Selesai & Kumpulkan</span>`;
                    } else {
                        btn.style.setProperty('background', '#64748b', 'important');
                        btn.style.setProperty('color', '#ffffff', 'important');
                        btn.style.setProperty('box-shadow', 'none', 'important');
                        btn.style.cursor = 'pointer';
                        btn.innerHTML = `<i data-lucide="alert-circle" style="width: 16px; height: 16px;"></i> <span>Selesai Ujian (${answered}/${totalSoal})</span>`;
                    }
                });

                if (window.lucide) {
                    try { lucide.createIcons(); } catch(e) {}
                }
            } catch(e) {
                console.error('Error in updateSubmitButtonAppearance:', e);
            }
        }

        function openConfirmModal() {
            try {
                let answered = 0;
                const unansweredList = [];
                const raguList = [];

                for (let i = 0; i < totalSoal; i++) {
                    const ans = userAnswers[i];
                    let isAns = false;
                    if (ans !== undefined && ans !== null && ans !== '') {
                        if (typeof ans === 'object') {
                            if (Object.keys(ans).length > 0) isAns = true;
                        } else if (String(ans).trim().length > 0) {
                            isAns = true;
                        }
                    }
                    if (isAns) {
                        answered++;
                    } else {
                        unansweredList.push(i + 1);
                    }

                    if (raguState && raguState[i]) {
                        raguList.push(i + 1);
                    }
                }

                let unanswered = totalSoal - answered;
                const minWaitRem = getMinSubmitRemainingSeconds();
                const isBlocked = (minWaitRem > 0) || (requireAllAnsweredNoDoubt && (unanswered > 0 || raguList.length > 0));

                const btnSubmit = document.getElementById('btnSubmitConfirm');
                const btnCancel = document.getElementById('btnCancelConfirm');
                const modalTitle = document.getElementById('modalConfirmTitle');
                const iconBox = document.getElementById('modalConfirmIconBox');

                if (isBlocked) {
                    if (iconBox) {
                        iconBox.style.background = '#fee2e2';
                        iconBox.style.color = '#dc2626';
                        iconBox.innerHTML = '<span style="font-size: 28px; line-height: 1;">⏳</span>';
                    }
                    if (modalTitle) modalTitle.innerText = 'Belum Dapat Diselesaikan!';

                    let alertDetails = `Anda telah menjawab <strong>${answered}</strong> dari <strong>${totalSoal}</strong> butir soal.<br>`;
                    alertDetails += `<div style="background:#fef2f2; border:1.5px solid #fecaca; border-radius:12px; padding:12px 14px; margin-top:12px; text-align:left; font-size:0.84rem; color:#991b1b; line-height:1.5;">`;
                    alertDetails += `<div style="font-weight:800; margin-bottom:6px; display:flex; align-items:center; gap:6px;">⚠️ Syarat Menyelesaikan Ujian:</div>`;
                    if (minWaitRem > 0) {
                        const wm = Math.floor(minWaitRem / 60);
                        const ws = minWaitRem % 60;
                        alertDetails += `<div style="margin-bottom:4px;">• <b>Minimal Waktu Pengerjaan (${minSubmitPercent}%):</b> Silakan tunggu <b>${wm} menit ${ws} detik</b> lagi dan teliti kembali jawaban Anda sebelum mengumpulkan ujian.</div>`;
                    }
                    if (requireAllAnsweredNoDoubt && unanswered > 0) {
                        alertDetails += `<div style="margin-bottom:4px;">• <b>${unanswered} Soal Belum Dijawab:</b> No. ${unansweredList.join(', ')}</div>`;
                    }
                    if (requireAllAnsweredNoDoubt && raguList.length > 0) {
                        alertDetails += `<div>• <b>${raguList.length} Soal Masih Ragu-Ragu:</b> No. ${raguList.join(', ')}</div>`;
                    }
                    alertDetails += `<div style="margin-top:8px; color:#475569; font-size:0.78rem;">Sesuai aturan panitia, seluruh butir soal <strong>wajib dijawab</strong> dan <strong>tidak boleh ada yang masih ditandai Ragu-Ragu</strong>.</div></div>`;

                    const summaryEl = document.getElementById('modalSummaryText');
                    if (summaryEl) summaryEl.innerHTML = alertDetails;
                    if (btnSubmit) btnSubmit.style.display = 'none';
                    if (btnCancel) {
                        btnCancel.innerText = 'Kembali & Lengkapi Soal';
                        btnCancel.style.background = '#2563eb';
                        btnCancel.style.color = '#ffffff';
                        btnCancel.onclick = function() {
                            const modal = document.getElementById('modalConfirm');
                            if (modal) modal.classList.remove('open');
                            const jumpIdx = (unansweredList.length > 0 ? unansweredList[0] : raguList[0]) - 1;
                            if (jumpIdx >= 0 && jumpIdx < totalSoal) {
                                renderSoal(jumpIdx);
                            }
                        };
                    }
                } else {
                    if (iconBox) {
                        iconBox.style.background = '#e0e7ff';
                        iconBox.style.color = '#4338ca';
                        iconBox.innerHTML = '<span style="font-size: 28px; line-height: 1;">✅</span>';
                    }
                    if (modalTitle) modalTitle.innerText = 'Kumpulkan Jawaban Ujian?';

                    const summaryEl = document.getElementById('modalSummaryText');
                    if (summaryEl) {
                        summaryEl.innerHTML = `
                            Anda telah menjawab <strong>${answered}</strong> dari <strong>${totalSoal}</strong> butir soal.<br>
                            ${unanswered > 0 ? `<span style="color:#d97706;font-weight:700;">Masih ada ${unanswered} butir soal yang belum dijawab!</span>` : '<span style="color:#16a34a;font-weight:700;">Seluruh soal telah selesai Anda jawab tanpa ragu-ragu.</span>'}
                        `;
                    }
                    if (btnSubmit) btnSubmit.style.display = 'inline-flex';
                    if (btnCancel) {
                        btnCancel.innerText = 'Periksa Lagi';
                        btnCancel.style.background = '';
                        btnCancel.style.color = '';
                        btnCancel.onclick = function() {
                            const modal = document.getElementById('modalConfirm');
                            if (modal) modal.classList.remove('open');
                        };
                    }
                }

                // Siapkan payload final berdasar ID soal
                const payload = {};
                for (let i = 0; i < totalSoal; i++) {
                    const sItem = soalList[i];
                    if (sItem && sItem.id !== undefined) {
                        payload[sItem.id] = userAnswers[i] !== undefined ? userAnswers[i] : '';
                    }
                }
                const payloadInput = document.getElementById('jawabanPayloadInput');
                if (payloadInput) payloadInput.value = JSON.stringify(payload);
                
                const modalEl = document.getElementById('modalConfirm');
                if (modalEl) modalEl.classList.add('open');

                if (window.lucide) {
                    try { lucide.createIcons(); } catch(e) {}
                }
            } catch (err) {
                console.error('Error in openConfirmModal:', err);
                const modalEl = document.getElementById('modalConfirm');
                if (modalEl) modalEl.classList.add('open');
            }
        }

        // Hapus cache lokal setelah ujian resmi dikirim
        document.getElementById('formSubmitUjian').onsubmit = function(e) {
            clearTimeout(autoSaveTimer);
            stopDangerAlarm();
            isExamSubmitted = true;
            try {
                localStorage.removeItem(storageKeyAns);
                localStorage.removeItem(storageKeyRagu);
                localStorage.removeItem(storageKeyIdx);
                localStorage.removeItem(storageKeyViol);
                localStorage.removeItem(storageKeyDeadline);
            } catch(e) {}

            if (isSimulasi) {
                if (e) e.preventDefault();
                let terisi = 0;
                let ragu = 0;
                for (let i = 0; i < totalSoal; i++) {
                    const ans = userAnswers[i];
                    if (ans !== undefined && ans !== null && ans !== '' && (!Array.isArray(ans) || ans.length > 0) && (typeof ans !== 'object' || Object.keys(ans).length > 0)) {
                        terisi++;
                    }
                    if (raguState[i]) ragu++;
                }

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Simulasi Siswa Berhasil!',
                        html: `Tampilan pengerjaan siswa sudah <b>SIP & Berjalan Normal</b>!<br><br>
                               <div style="text-align:left; background:#f8fafc; padding:14px; border-radius:12px; font-size:0.88rem; border:1px solid #e2e8f0; line-height:1.7;">
                                 📋 <b>Ringkasan Pengerjaan:</b><br>
                                 • Total Soal: <b>${totalSoal} Butir</b><br>
                                 • Butir Terjawab / Dicoba: <b style="color:#2563eb;">${terisi} / ${totalSoal} Butir</b><br>
                                 • Ditandai Ragu-Ragu: <b>${ragu} Butir</b><br>
                                 • Interaksi Soal: <span style="color:#16a34a; font-weight:800;">Lancar Tanpa Hambatan ✓</span>
                               </div>`,
                        confirmButtonText: 'Kembali ke Bank Soal',
                        showCancelButton: true,
                        cancelButtonText: 'Tetap di Pratinjau',
                        confirmButtonColor: '#4f46e5',
                        cancelButtonColor: '#64748b'
                    }).then((res) => {
                        if (res.isConfirmed) {
                            window.location.href = '<?php echo htmlspecialchars($ujianInfo["back_url"] ?? base_url("bank_soal")); ?>';
                        }
                    });
                    if (window.lucide) lucide.createIcons();
                } else {
                    alert(`Simulasi Selesai!\nTotal Soal: ${totalSoal}\nTerjawab: ${terisi}\nTampilan pengerjaan siswa sudah SIP!`);
                    window.location.href = '<?php echo htmlspecialchars($ujianInfo["back_url"] ?? base_url("bank_soal")); ?>';
                }
                return false;
            }
        };

        function autoSubmit(reason = 'Waktu ujian telah habis!') {
            clearTimeout(autoSaveTimer);
            stopDangerAlarm();
            isExamSubmitted = true;

            // Tampilkan Modal Peringatan Modern (bukan alert bawaan browser jadul)
            const modalNotice = document.getElementById('modalAutoSubmitNotice');
            if (modalNotice) {
                const txt = document.getElementById('autoSubmitReasonText');
                if (txt) txt.innerHTML = `${reason}<br>Sistem sedang mengamankan lembar jawaban Anda ke database server...`;
                modalNotice.classList.add('open');
                if (window.lucide) lucide.createIcons();
            }

            const payload = {};
            for (let i = 0; i < totalSoal; i++) {
                payload[soalList[i].id] = userAnswers[i] !== undefined ? userAnswers[i] : '';
            }
            document.getElementById('jawabanPayloadInput').value = JSON.stringify(payload);
            const formSub = document.getElementById('formSubmitUjian');
            if (formSub && !formSub.querySelector('input[name="is_auto_submit"]')) {
                const hid = document.createElement('input');
                hid.type = 'hidden';
                hid.name = 'is_auto_submit';
                hid.value = '1';
                formSub.appendChild(hid);
            }
            try {
                localStorage.removeItem(storageKeyAns);
                localStorage.removeItem(storageKeyRagu);
                localStorage.removeItem(storageKeyIdx);
                localStorage.removeItem(storageKeyViol);
                localStorage.removeItem(storageKeyDeadline);
            } catch(e) {}

            try {
                if (typeof AndroidOneSignal !== "undefined" && typeof AndroidOneSignal.stopExamLock === "function") {
                    AndroidOneSignal.stopExamLock();
                } else if (typeof Android !== "undefined" && typeof Android.stopExamLock === "function") {
                    Android.stopExamLock();
                }
            } catch(e) {}

            if (isSimulasi) {
                setTimeout(() => {
                    document.getElementById('formSubmitUjian').dispatchEvent(new Event('submit', { cancelable: true }));
                }, 1000);
            } else {
                setTimeout(() => {
                    document.getElementById('formSubmitUjian').submit();
                }, 1200);
            }
        }

        // Auto-lock Android Screen Pinning / Kiosk Mode via Native Bridge & Kunci Volume Penuh
        if (!isSimulasi) {
            try {
                if (typeof AndroidOneSignal !== "undefined") {
                    if (typeof AndroidOneSignal.startExamLock === "function") AndroidOneSignal.startExamLock();
                    if (typeof AndroidOneSignal.forceMaxVolume === "function") AndroidOneSignal.forceMaxVolume();
                } else if (typeof Android !== "undefined") {
                    if (typeof Android.startExamLock === "function") Android.startExamLock();
                    if (typeof Android.forceMaxVolume === "function") Android.forceMaxVolume();
                }
            } catch(e) {}
        }

        // ─── ANTI-CHEAT & DANGER ALARM SYSTEM (MEME AUDIO) ───────────────────
        const isAntiCheat = <?php echo $isAntiCheat ? 'true' : 'false'; ?>;
        const blockTab = <?php echo $blockTab ? 'true' : 'false'; ?>;
        const blockBackButton = <?php echo $blockBackButton ? 'true' : 'false'; ?>;
        const forceFullscreen = <?php echo $forceFullscreen ? 'true' : 'false'; ?>;
        const disableRightClick = <?php echo $disableRightClick ? 'true' : 'false'; ?>;
        const disableCopyPaste = <?php echo $disableCopyPaste ? 'true' : 'false'; ?>;
        const soundAlarm = <?php echo $soundAlarm ? 'true' : 'false'; ?>;
        const maxViolations = <?php echo $maxViolations; ?>;
        const actionViolation = '<?php echo $actionViolation; ?>';

        let isExamSubmitted = false;
        let isViolationModalOpen = false;
        let lastViolationTime = 0;

        const alarmAudio = document.getElementById('cbtAlarmAudio');
        let audioUnlocked = false;

        function unlockAudio() {
            if (!audioUnlocked && alarmAudio) {
                alarmAudio.play().then(() => {
                    alarmAudio.pause();
                    alarmAudio.currentTime = 0;
                    audioUnlocked = true;
                }).catch(() => {});
            }
        }
        document.addEventListener('click', unlockAudio, { once: true });
        document.addEventListener('keydown', unlockAudio, { once: true });
        document.addEventListener('touchstart', unlockAudio, { once: true });

        function playDangerAlarm() {
            try {
                if (typeof Android !== "undefined" && typeof Android.forceMaxVolume === "function") Android.forceMaxVolume();
                if (typeof AndroidOneSignal !== "undefined" && typeof AndroidOneSignal.forceMaxVolume === "function") AndroidOneSignal.forceMaxVolume();
            } catch(e) {}
            if (!soundAlarm || !alarmAudio) return;
            try {
                alarmAudio.loop = true;
                alarmAudio.volume = 1.0;
                alarmAudio.currentTime = 0;
                alarmAudio.play().catch(e => console.log('Audio autoplay note:', e));
            } catch(e) {}
        }

        function stopDangerAlarm() {
            if (!alarmAudio) return;
            try {
                alarmAudio.pause();
                alarmAudio.currentTime = 0;
            } catch(e) {}
        }

        function handleTabViolation(reason = 'Keluar Tab') {
            if (!isAntiCheat || isExamSubmitted) return;

            const now = Date.now();
            if (now - lastViolationTime < 1800) {
                // Debounce duplicate events within 1.8s
                return;
            }
            lastViolationTime = now;

            violationCount++;
            sessionViolationCount++;
            localStorage.setItem(storageKeyViol, violationCount);
            localStorage.setItem(storageKeySessViol, sessionViolationCount);

            // Kirim laporan pelanggaran ke server agar tercatat kumulatif & di log pelanggaran (simpan antrean offline jika Mode Pesawat)
            if (pesertaId > 0 && !isSimulasi) {
                const isLockedNow = (sessionViolationCount >= maxViolations && actionViolation !== 'submit');
                const isAutoSubmitNow = (sessionViolationCount >= maxViolations && actionViolation === 'submit');
                const payloadBody = `peserta_id=${pesertaId}&remedial_id=<?= (int)($ujianInfo['remedial_id'] ?? 0) ?>&violation_count=${violationCount}&reason=${encodeURIComponent(reason)}&status=${isLockedNow ? 'Terkunci' : ''}&is_autosubmit=${isAutoSubmitNow ? '1' : '0'}`;
                if (isLockedNow) {
                    try { localStorage.setItem(storageKeyPendingLock, payloadBody); } catch(e) {}
                } else {
                    try {
                        const q = JSON.parse(localStorage.getItem(storageKeyPendingViol) || '[]');
                        q.push(payloadBody);
                        localStorage.setItem(storageKeyPendingViol, JSON.stringify(q.slice(-10)));
                    } catch(e) {}
                }
                try {
                    fetch('<?php echo base_url("cbt/kerjakan/pelanggaran"); ?>', {
                        method: 'POST',
                        keepalive: true,
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: payloadBody
                    }).then(r => {
                        if (r && r.ok) {
                            if (isLockedNow) { try { localStorage.removeItem(storageKeyPendingLock); } catch(e) {} }
                            else {
                                try {
                                    const q = JSON.parse(localStorage.getItem(storageKeyPendingViol) || '[]');
                                    const idx = q.indexOf(payloadBody);
                                    if (idx !== -1) { q.splice(idx, 1); localStorage.setItem(storageKeyPendingViol, JSON.stringify(q)); }
                                } catch(e) {}
                            }
                        }
                    }).catch(() => {});
                } catch(e) {}
            }

            // Putar sound effect meme danger alarm!
            playDangerAlarm();

            // Tampilkan modal peringatan
            showViolationModal(reason);
        }

        function lockExamSession(reason = 'Melampaui batas pelanggaran') {
            if (isExamSubmitted) return;
            isExamSubmitted = true;
            stopDangerAlarm();
            const shield = document.getElementById('cbtSecurityShield');
            if (shield) shield.classList.remove('active');
            const modalV = document.getElementById('modalViolation');
            if (modalV) modalV.classList.remove('open');
            const modalL = document.getElementById('modalLocked');
            if (modalL) modalL.classList.add('open');

            if (pesertaId > 0 && !isSimulasi) {
                const lockBody = `peserta_id=${pesertaId}&remedial_id=<?= (int)($ujianInfo['remedial_id'] ?? 0) ?>&violation_count=${Math.max(1, violationCount)}&reason=${encodeURIComponent(reason)}&status=Terkunci`;
                try { localStorage.setItem(storageKeyPendingLock, lockBody); } catch(e) {}
                try {
                    fetch('<?php echo base_url("cbt/kerjakan/pelanggaran"); ?>', {
                        method: 'POST',
                        keepalive: true,
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: lockBody
                    }).then(r => {
                        if (r && r.ok) { try { localStorage.removeItem(storageKeyPendingLock); } catch(e) {} }
                    }).catch(() => {});
                } catch(e) {}
            }
            if (window.lucide) lucide.createIcons();
        }

        function showViolationModal(reason = '') {
            if (isExamSubmitted) return;
            isViolationModalOpen = true;

            const modal = document.getElementById('modalViolation');
            const lblCount = document.getElementById('lblViolationCount');
            const titleEl = document.getElementById('violationTitle');
            const descEl = document.getElementById('violationDesc');

            if (lblCount) lblCount.textContent = violationCount;

            if (reason.includes('Kembali')) {
                if (titleEl) titleEl.textContent = 'Dilarang Menekan Tombol Kembali!';
                if (descEl) descEl.textContent = 'Anda terdeteksi menekan tombol kembali (Back) pada browser atau gawai. Selama ujian berlangsung, dilarang kembali ke menu atau aplikasi lain!';
            } else if (reason.includes('Fullscreen')) {
                if (titleEl) titleEl.textContent = 'Terdeteksi Keluar dari Layar Penuh!';
                if (descEl) descEl.textContent = 'Anda wajib mengerjakan ujian dalam mode layar penuh (Fullscreen) tanpa meminimalkan jendela.';
            } else if (reason.includes('Jaringan')) {
                if (titleEl) titleEl.textContent = 'Terdeteksi Mengganti Jaringan!';
                if (descEl) descEl.textContent = 'Anda terdeteksi mengganti koneksi jaringan / Wi-Fi / Data Seluler saat ujian berlangsung. Harap tetap menggunakan jaringan resmi ujian!';
            } else {
                if (titleEl) titleEl.textContent = 'Terdeteksi Keluar dari Lembar Ujian!';
                if (descEl) descEl.textContent = 'Anda terdeteksi berpindah tab browser, membuka aplikasi lain, atau meninggalkan layar ujian. Tindakan ini telah dicatat oleh sistem pengawas!';
            }

            if (sessionViolationCount >= maxViolations) {
                stopDangerAlarm();
                if (actionViolation === 'submit') {
                    autoSubmit(`🚨 BATAS PELANGGARAN TERLAMPAUI (${sessionViolationCount}x di sesi ini • Total ${violationCount}x)!`);
                    return;
                } else {
                    // Kunci sesi ujian
                    modal.classList.remove('open');
                    document.getElementById('modalLocked').classList.add('open');
                    fetch('<?php echo base_url("cbt/kerjakan/pelanggaran"); ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `peserta_id=${pesertaId}&remedial_id=<?= (int)($ujianInfo['remedial_id'] ?? 0) ?>&status=Terkunci`
                    });
                    if (window.lucide) lucide.createIcons();
                    return;
                }
            }

            modal.classList.add('open');
            if (window.lucide) lucide.createIcons();
        }

        function closeViolationModal() {
            stopDangerAlarm();
            isViolationModalOpen = false;
            document.getElementById('modalViolation').classList.remove('open');

            // Kunci kembali history gawai (dipanggil dari klik tombol user -> diterima Chrome)
            try {
                for (let h = 0; h < 5; h++) {
                    window.history.pushState({ cbt_session: 'active', modal_close: h }, document.title, window.location.href);
                }
            } catch(e) {}

            if (forceFullscreen && !document.fullscreenElement) {
                requestFullscreenMode();
            }
        }

        function requestFullscreenMode() {
            const el = document.documentElement;
            if (el.requestFullscreen) {
                el.requestFullscreen().catch(() => {});
            } else if (el.webkitRequestFullscreen) {
                el.webkitRequestFullscreen();
            }
        }

        // ─── BLOKIR TOMBOL KEMBALI GAWAI / BROWSER (ANTI-BACK & ANTI-SPAM) ────
        const backSpamLockHours = <?php echo (int)($cbtSettings['back_spam_lock_hours'] ?? 10); ?>;
        if (isAntiCheat && blockBackButton) {
            try {
                for (let h = 0; h < 15; h++) {
                    window.history.pushState({ cbt_session: 'active', idx: h }, document.title, window.location.href);
                }
            } catch(e) {}

            const storageKeyBackSpam = `cbt_back_spam_${ujianId}_${pesertaId}`;
            let backSpamTotal = parseInt(localStorage.getItem(storageKeyBackSpam) || '0', 10) || 0;
            let lastBackPopAt = 0;
            let isBackSpamLocking = false;

            function triggerBackSpamLockAndLogout() {
                if (isBackSpamLocking || backSpamLockHours <= 0 || isSimulasi) return;
                isBackSpamLocking = true;
                isExamSubmitted = true;
                try { localStorage.removeItem(storageKeyBackSpam); } catch(e) {}
                const lockUrl = '<?php echo base_url("cbt/api/lock-back-spam"); ?>';
                const payloadStr = `peserta_id=${pesertaId}&source=Ruang%20Ujian`;
                try {
                    if (navigator.sendBeacon) {
                        const blob = new Blob([payloadStr], { type: 'application/x-www-form-urlencoded' });
                        navigator.sendBeacon(lockUrl, blob);
                    }
                } catch(e) {}
                fetch(lockUrl, {
                    method: 'POST',
                    keepalive: true,
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: payloadStr
                })
                .then(r => r.json())
                .then(res => {
                    const msg = `Akun Anda di-logout & dikunci ${backSpamLockHours} jam. Silahkan pulang saja, renungi di rumah, besok kesini lagi!`;
                    const ts = (res && res.locked_until_ts) ? res.locked_until_ts : (Math.floor(Date.now() / 1000) + (backSpamLockHours * 3600));
                    window.location.replace('<?php echo base_url("apk/login.php"); ?>?locked_msg=' + encodeURIComponent(msg) + '&locked_until_ts=' + ts);
                })
                .catch(() => {
                    window.location.replace('<?php echo base_url("apk/logout.php"); ?>');
                });
            }

            // Setiap kali siswa klik/tap di soal (user gesture asli), perkuat history guard agar Chrome tidak mengabaikan
            document.addEventListener('pointerdown', function() {
                if (isExamSubmitted || isBackSpamLocking) return;
                try {
                    if (!window.history.state || !window.history.state.cbt_gesture) {
                        window.history.pushState({ cbt_session: 'active', cbt_gesture: 1 }, document.title, window.location.href);
                    }
                } catch(e) {}
            }, { passive: true });

            window.addEventListener('popstate', function(event) {
                if (isExamSubmitted || isBackSpamLocking) return;
                lastBackPopAt = Date.now();
                backSpamTotal++;
                try { localStorage.setItem(storageKeyBackSpam, String(backSpamTotal)); } catch(e) {}

                try {
                    for (let h = 0; h < 5; h++) {
                        window.history.pushState({ cbt_session: 'active', hold: h }, document.title, window.location.href);
                    }
                } catch(e) {}

                // Pada tekan Kembali ke-2 (atau jika sudah pernah diperingatkan sebelumnya), langsung kunci 10 jam & logout paksa!
                if (backSpamTotal >= 2 && backSpamLockHours > 0 && !isSimulasi) {
                    triggerBackSpamLockAndLogout();
                    return;
                }

                // Picu pelanggaran & alarm bahaya!
                handleTabViolation('Mencoba Menekan Tombol Kembali');
            });

            // Jika siswa berhasil lolos keluar halaman setelah menekan tombol Kembali (Chrome back-spam bypass)
            window.addEventListener('pagehide', function() {
                if (!isExamSubmitted && !isBackSpamLocking && lastBackPopAt > 0 && backSpamLockHours > 0 && !isSimulasi) {
                    const lockUrl = '<?php echo base_url("cbt/api/lock-back-spam"); ?>';
                    const payloadStr = `peserta_id=${pesertaId}&source=Ruang%20Ujian%20(Exit)`;
                    try {
                        if (navigator.sendBeacon) {
                            navigator.sendBeacon(lockUrl, new Blob([payloadStr], { type: 'application/x-www-form-urlencoded' }));
                        }
                    } catch(e) {}
                }
            });

            // Cegah penutupan / reload tab browser tanpa konfirmasi
            window.addEventListener('beforeunload', function(e) {
                if (!isExamSubmitted) {
                    const msg = 'Ujian sedang berlangsung! Anda tidak boleh meninggalkan halaman ini.';
                    e.preventDefault();
                    e.returnValue = msg;
                    return msg;
                }
            });
        }

        // ─── PRIVACY SHIELD & MULTI-WINDOW / FLOATING APP PROTECTION ─────────
        let isShieldActive = false;
        let shieldTimer = null;
        let isSplitScreenActive = false;
        let splitScreenTimer = null;
        let lastUserActionTime = Date.now();
        let isNavigatingQuestion = false;

        window.addEventListener('pointerdown', function() { lastUserActionTime = Date.now(); }, { passive: true });
        window.addEventListener('click', function() { lastUserActionTime = Date.now(); }, { passive: true });
        window.addEventListener('touchstart', function() { lastUserActionTime = Date.now(); }, { passive: true });

        function activateSecurityShield(reason = 'Fokus Hilang') {
            if (!isAntiCheat || isExamSubmitted) return;
            // Cegah false alarm jika siswa baru saja menekan tombol navigasi (Next/Prev/Ragu)
            if (isNavigatingQuestion || (Date.now() - lastUserActionTime < 1500)) return;

            const shield = document.getElementById('cbtSecurityShield');
            if (shield && !isShieldActive) {
                isShieldActive = true;
                shield.style.display = 'flex';
                playDangerAlarm();

                // Jika shield dibiarkan aktif lebih dari 4.5 detik, catat sebagai pelanggaran
                clearTimeout(shieldTimer);
                shieldTimer = setTimeout(() => {
                    if (isShieldActive && !isExamSubmitted) {
                        handleTabViolation(reason);
                    }
                }, 4500);
            }
        }

        function resumeFromShield() {
            isShieldActive = false;
            clearTimeout(shieldTimer);
            const shield = document.getElementById('cbtSecurityShield');
            if (shield) shield.style.display = 'none';
            stopDangerAlarm();

            if (forceFullscreen && !document.fullscreenElement) {
                requestFullscreenMode();
            }
        }

        // Deteksi Split Screen (Layar Belah) & Floating Window / Freeform Chrome di HP/Tablet
        function checkSplitScreenMode() {
            if (!isAntiCheat || isExamSubmitted || isNavigatingQuestion) return;

            // Abaikan jika siswa sedang mengetik pada input / textarea (keyboard virtual bisa mengecilkan tinggi)
            const activeTag = document.activeElement ? document.activeElement.tagName : '';
            if (activeTag === 'INPUT' || activeTag === 'TEXTAREA') return;

            const isTouchDevice = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0 && (window.screen.width || 0) <= 1280);
            const availH = window.screen.availHeight || window.screen.height || 0;
            const availW = window.screen.availWidth || window.screen.width || 0;
            if (isTouchDevice && availH > 400 && availW > 300) {
                const hRatio = window.innerHeight / availH;
                const wRatio = window.innerWidth / availW;
                const splitModal = document.getElementById('cbtSplitScreenModal');

                if (hRatio < 0.72 || wRatio < 0.75) {
                    if (!isSplitScreenActive) {
                        isSplitScreenActive = true;
                        if (splitModal) splitModal.style.display = 'flex';
                        playDangerAlarm();

                        clearTimeout(splitScreenTimer);
                        splitScreenTimer = setTimeout(() => {
                            if (isSplitScreenActive && !isExamSubmitted) {
                                handleTabViolation('Menggunakan Mode Layar Belah / Jendela Mengambang');
                            }
                        }, 3000);
                    }
                } else {
                    if (isSplitScreenActive) {
                        isSplitScreenActive = false;
                        clearTimeout(splitScreenTimer);
                        if (splitModal) splitModal.style.display = 'none';
                        stopDangerAlarm();
                    }
                }
            }
        }

        // ─── ANTI GANTI JARINGAN (KHUSUS MODE ONLINE; NONAKTIF DI WI-FI LOKAL / OFFLINE) ───
        const isOfflineLocalMode = <?php echo ((defined('CBT_STANDALONE_MODE') && CBT_STANDALONE_MODE) || preg_match('/^(localhost|127\.|10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/i', $_SERVER['HTTP_HOST'] ?? '')) ? 'true' : 'false'; ?>;
        if (isAntiCheat && !isOfflineLocalMode) {
            try {
                const netConn = navigator.connection || navigator.mozConnection || navigator.webkitConnection || null;
                let initialNetType = (netConn && netConn.type && netConn.type !== 'none' && netConn.type !== 'unknown') ? netConn.type : '';
                let netSwitchTimer = null;

                if (netConn && typeof netConn.addEventListener === 'function') {
                    netConn.addEventListener('change', function() {
                        if (!isAntiCheat || isExamSubmitted) return;
                        const newType = (netConn.type && netConn.type !== 'none' && netConn.type !== 'unknown') ? netConn.type : '';
                        if (initialNetType && newType && newType !== initialNetType) {
                            clearTimeout(netSwitchTimer);
                            netSwitchTimer = setTimeout(() => {
                                const stableType = (netConn.type && netConn.type !== 'none' && netConn.type !== 'unknown') ? netConn.type : '';
                                if (stableType && stableType !== initialNetType && !isExamSubmitted) {
                                    const oldT = initialNetType;
                                    initialNetType = stableType;
                                    handleTabViolation('Ganti Jaringan (' + oldT + ' ke ' + stableType + ')');
                                }
                            }, 3500);
                        } else if (!initialNetType && newType) {
                            initialNetType = newType;
                        }
                    });
                }
            } catch(e) {}
        }

        // Listener pindah tab & keluar layar & floating window
        if (isAntiCheat && blockTab) {
            let tabHiddenAt = 0;
            let bgAutoSubmitTimer = null;
            const MAX_BG_AWAY_MS = 5000;

            document.addEventListener('visibilitychange', function() {
                if (document.hidden) {
                    if (!tabHiddenAt) tabHiddenAt = Date.now();
                    clearTimeout(bgAutoSubmitTimer);
                    bgAutoSubmitTimer = setTimeout(() => {
                        if (document.hidden && isAntiCheat && !isExamSubmitted) {
                            lockExamSession('Meninggalkan layar ujian (Home / Tab lain) lebih dari 5 detik!');
                        }
                    }, MAX_BG_AWAY_MS);
                    activateSecurityShield('Tab Berpindah');
                    handleTabViolation('Tab Berpindah');
                } else {
                    clearTimeout(bgAutoSubmitTimer);
                    const awayMs = tabHiddenAt ? (Date.now() - tabHiddenAt) : 0;
                    tabHiddenAt = 0;
                    if (awayMs >= MAX_BG_AWAY_MS && !isExamSubmitted) {
                        lockExamSession('Meninggalkan layar ujian (Home / Tab lain) lebih dari 5 detik!');
                        return;
                    }
                    // Siswa kembali ke tab ujian (< 5 detik)
                    if (violationCount > 0 && !isExamSubmitted) {
                        playDangerAlarm();
                        showViolationModal();
                    }
                }
            });

            let blurDebounceTimer = null;
            window.addEventListener('blur', function() {
                // Abaikan jika baru saja ada klik tombol Selanjutnya / Sebelumnya / Opsi
                if (isNavigatingQuestion || (Date.now() - lastUserActionTime < 1500)) {
                    return;
                }
                clearTimeout(blurDebounceTimer);
                blurDebounceTimer = setTimeout(() => {
                    if (isNavigatingQuestion || (Date.now() - lastUserActionTime < 1500)) {
                        return;
                    }
                    if (document.hidden || !document.hasFocus()) {
                        if (!isExamSubmitted) {
                            activateSecurityShield('Jendela Mengambang / Aplikasi Lain Aktif');
                            handleTabViolation('Membuka Aplikasi Lain / Fokus Hilang');
                        }
                    }
                }, 1200);
            });

            let focusLostAt = 0;
            window.addEventListener('focus', function() {
                focusLostAt = 0;
                if (isShieldActive) {
                    resumeFromShield();
                }
            });

            // Focus Heartbeat: deteksi jendela mengambang / aplikasi lain / tombol Windows / DevTools Laptop
            setInterval(() => {
                if (!isExamSubmitted && isAntiCheat) {
                    if (document.hidden && tabHiddenAt && (Date.now() - tabHiddenAt >= MAX_BG_AWAY_MS)) {
                        lockExamSession('Meninggalkan layar ujian (Home / Tab lain) lebih dari 5 detik!');
                        return;
                    }
                    checkSplitScreenMode();
                    const isUnfocused = (document.hidden || !document.hasFocus()) && !isNavigatingQuestion && (Date.now() - lastUserActionTime > 1500);
                    if (isUnfocused) {
                        activateSecurityShield('Aplikasi Lain / Jendela Mengambang Terdeteksi');
                        if (!focusLostAt) focusLostAt = Date.now();
                        if (Date.now() - focusLostAt >= 2500) {
                            focusLostAt = Date.now();
                            handleTabViolation('Jendela Mengambang / Aplikasi Lain Aktif');
                        }
                    } else {
                        focusLostAt = 0;
                    }
                    // Deteksi DevTools Docked di Laptop/Desktop
                    if (!isSimulasi && window.innerWidth > 800) {
                        const wDiff = Math.abs((window.outerWidth || 0) - (window.innerWidth || 0));
                        const hDiff = Math.abs((window.outerHeight || 0) - (window.innerHeight || 0));
                        if (wDiff > 190 || hDiff > 190) {
                            handleTabViolation('DevTools / Inspect Element Terdeteksi');
                        }
                    }
                }
            }, 1200);

            // Deteksi DevTools Undocked via console getter (hanya di Desktop/Laptop)
            if (!isSimulasi && window.innerWidth > 800) {
                setInterval(() => {
                    if (isExamSubmitted) return;
                    let devOpen = false;
                    const probe = new Image();
                    Object.defineProperty(probe, 'id', {
                        get: function() { devOpen = true; }
                    });
                    console.debug(probe);
                    if (devOpen) {
                        handleTabViolation('DevTools / Inspect Element Terdeteksi');
                    }
                }, 3000);
            }
        }

        // ─── BLOKIR SCREENSHOT GESTUR 3 JARI DI HP ANDROID ───────────────────
        window.addEventListener('touchstart', function(e) {
            if (e.touches && e.touches.length >= 3) {
                e.preventDefault();
                e.stopPropagation();
                activateSecurityShield('Gestur Tangkapan Layar (3 Jari)');
                handleTabViolation('Mencoba Tangkapan Layar (Gestur 3 Jari)');
                return false;
            }
        }, { passive: false });

        // Blokir tombol PrintScreen & shortcut screenshot keyboard (hanya saat Anti-Cheat aktif)
        window.addEventListener('keyup', function(e) {
            if (!isAntiCheat || isExamSubmitted) return;
            if (e.key === 'PrintScreen' || e.keyCode === 44) {
                activateSecurityShield('Tombol PrintScreen / Screenshot');
                handleTabViolation('Menekan Tombol Screenshot');
            }
        });

        // Blokir seleksi teks & drag soal
        document.addEventListener('selectstart', function(e) { e.preventDefault(); return false; });
        document.addEventListener('dragstart', function(e) { e.preventDefault(); return false; });

        // Blokir klik kanan & inspect element / shortcut
        if (isAntiCheat && disableRightClick) {
            document.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                return false;
            });

            document.addEventListener('keydown', function(e) {
                // F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+Shift+C, Ctrl+U, Ctrl+S, Ctrl+P
                if (e.keyCode === 123 ||
                    (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.keyCode === 74 || e.keyCode === 67)) ||
                    (e.ctrlKey && (e.keyCode === 85 || e.keyCode === 83 || e.keyCode === 80))) {
                    e.preventDefault();
                    return false;
                }
            });
        }

        // Blokir copy, cut, paste
        if (isAntiCheat && disableCopyPaste) {
            document.addEventListener('copy', function(e) { e.preventDefault(); return false; });
            document.addEventListener('cut', function(e) { e.preventDefault(); return false; });
            document.addEventListener('paste', function(e) { e.preventDefault(); return false; });
        }

        // Listener wajib fullscreen & keluar fullscreen (Halaman Kerjakan)
        if (isAntiCheat && forceFullscreen) {
            (function() {
                const isNativeBridge = (typeof Android !== 'undefined' || typeof AndroidOneSignal !== 'undefined');
                const fsSupported = !!(document.documentElement.requestFullscreen && document.fullscreenEnabled);
                if (isNativeBridge || !fsSupported) return;

                // Buat overlay popup wajib fullscreen
                const ov = document.createElement('div');
                ov.id = 'fsKerjakanOverlay';
                ov.style.cssText = 'display:none; position:fixed; inset:0; z-index:999998; background:rgba(15,23,42,0.92); backdrop-filter:blur(8px); align-items:center; justify-content:center; padding:20px;';
                ov.innerHTML = `<div style="background:#ffffff; border-radius:22px; max-width:400px; width:100%; padding:26px 22px; text-align:center; box-shadow:0 25px 50px rgba(0,0,0,0.45); border:2px solid #ef4444;">
                    <div style="width:64px; height:64px; border-radius:50%; background:#fef2f2; color:#dc2626; display:flex; align-items:center; justify-content:center; margin:0 auto 14px; font-size:1.75rem;">🖥️</div>
                    <h3 style="margin:0 0 8px; font-size:1.15rem; font-weight:800; color:#0f172a;">Wajib Mode Layar Penuh!</h3>
                    <p style="margin:0 0 14px; font-size:0.84rem; color:#475569; line-height:1.5;">Ruang ujian CBT wajib menggunakan mode <b>Layar Penuh (Fullscreen)</b>. Jika tidak diaktifkan, Anda akan dikeluarkan otomatis.</p>
                    <div style="margin-bottom:16px; padding:9px 12px; border-radius:10px; background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; font-size:0.82rem; font-weight:800;">
                        Otomatis keluar dalam <span id="fsKerjakanSec">12</span> detik jika tidak diaktifkan!
                    </div>
                    <button type="button" id="btnActivateKerjakanFs" style="width:100%; padding:13px 16px; border:none; border-radius:12px; background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 100%); color:#fff; font-weight:800; font-size:0.92rem; cursor:pointer; box-shadow:0 6px 18px rgba(37,99,235,0.35);">
                        Aktifkan Layar Penuh Sekarang
                    </button>
                </div>`;
                document.body.appendChild(ov);

                const secEl = document.getElementById('fsKerjakanSec');
                let fsKickTimer = null;
                let fsKickLeft = 12;
                let hadEnteredFs = false;

                function stopKerjakanFsKick() {
                    if (fsKickTimer) { clearInterval(fsKickTimer); fsKickTimer = null; }
                }

                function startKerjakanFsKick(sec = 12) {
                    stopKerjakanFsKick();
                    fsKickLeft = sec;
                    if (secEl) secEl.textContent = fsKickLeft;
                    fsKickTimer = setInterval(() => {
                        if (isExamSubmitted) { stopKerjakanFsKick(); return; }
                        fsKickLeft--;
                        if (secEl) secEl.textContent = Math.max(0, fsKickLeft);
                        if (fsKickLeft <= 0) {
                            stopKerjakanFsKick();
                            isExamSubmitted = true;
                            window.location.href = '<?php echo base_url("apk/logout.php"); ?>';
                        }
                    }, 1000);
                }

                function tryAutoEnterFs() {
                    if (isExamSubmitted || document.fullscreenElement) return;
                    const el = document.documentElement;
                    if (el && el.requestFullscreen) {
                        el.requestFullscreen().then(() => {
                            hadEnteredFs = true;
                            stopKerjakanFsKick();
                            ov.style.display = 'none';
                        }).catch(() => {});
                    }
                }

                function syncKerjakanFs(fromExit) {
                    if (isExamSubmitted) return;
                    if (document.fullscreenElement) {
                        hadEnteredFs = true;
                        stopKerjakanFsKick();
                        ov.style.display = 'none';
                    } else if (hadEnteredFs && fromExit) {
                        // Hanya tampilkan popup wajib fullscreen + kick jika siswa KELUAR dari fullscreen
                        ov.style.display = 'flex';
                        startKerjakanFsKick(7);
                    } else {
                        ov.style.display = 'none';
                    }
                }

                document.getElementById('btnActivateKerjakanFs').onclick = function() {
                    try {
                        for (let h = 0; h < 5; h++) {
                            window.history.pushState({ cbt_session: 'active', fs_btn: h }, document.title, window.location.href);
                        }
                    } catch(e) {}
                    tryAutoEnterFs();
                };

                document.addEventListener('fullscreenchange', function() {
                    const exited = !document.fullscreenElement;
                    if (exited && hadEnteredFs && !isExamSubmitted) {
                        handleTabViolation('Keluar Fullscreen');
                    }
                    syncKerjakanFs(exited);
                });

                // Auto-fullscreen pada sentuhan / klik / ketikan pertama tanpa popup di awal
                ['click', 'touchend', 'keydown'].forEach(evt => {
                    document.addEventListener(evt, function() {
                        if (!hadEnteredFs && !document.fullscreenElement && !isExamSubmitted) {
                            tryAutoEnterFs();
                        }
                    }, { capture: true, passive: true });
                });

                window.addEventListener('DOMContentLoaded', function() {
                    tryAutoEnterFs();
                    syncKerjakanFs(false);
                });
            })();
        }

        window.addEventListener('resize', () => {
            if (typeof window.refreshMatching === 'function') {
                window.refreshMatching();
            }
        });

        function syncPendingOfflineAntiCheat() {
            if (pesertaId <= 0 || isSimulasi) return;
            try {
                const pendingLock = localStorage.getItem(storageKeyPendingLock);
                if (pendingLock) {
                    isExamSubmitted = true;
                    const lModal = document.getElementById('modalLocked');
                    if (lModal) lModal.classList.add('open');
                    fetch('<?php echo base_url("cbt/kerjakan/pelanggaran"); ?>', {
                        method: 'POST',
                        keepalive: true,
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: pendingLock
                    }).then(r => { if (r && r.ok) localStorage.removeItem(storageKeyPendingLock); }).catch(() => {});
                }
                const pendingViols = JSON.parse(localStorage.getItem(storageKeyPendingViol) || '[]');
                if (Array.isArray(pendingViols) && pendingViols.length > 0) {
                    const remaining = [];
                    Promise.all(pendingViols.map(b =>
                        fetch('<?php echo base_url("cbt/kerjakan/pelanggaran"); ?>', {
                            method: 'POST',
                            keepalive: true,
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: b
                        }).then(r => { if (!r || !r.ok) remaining.push(b); }).catch(() => { remaining.push(b); })
                    )).then(() => {
                        try { localStorage.setItem(storageKeyPendingViol, JSON.stringify(remaining)); } catch(e) {}
                    });
                }
            } catch(e) {}
        }
        window.addEventListener('online', syncPendingOfflineAntiCheat);

        function runCbtApp() {
            try { initCbt(); } catch(e) { console.error('Init error:', e); }
            try { syncPendingOfflineAntiCheat(); } catch(e) {}
            try {
                const isServerTerkunci = <?php echo !empty($isPesertaTerkunci) ? 'true' : 'false'; ?>;
                const hasPendingLock = !!(localStorage.getItem(storageKeyPendingLock));
                if (isServerTerkunci || hasPendingLock || (typeof isAntiCheat !== 'undefined' && isAntiCheat && sessionViolationCount >= maxViolations && actionViolation === 'lock')) {
                    isExamSubmitted = true;
                    const lModal = document.getElementById('modalLocked');
                    if (lModal) lModal.classList.add('open');
                }
            } catch(e) {}
            try {
                if (window.lucide) lucide.createIcons();
            } catch(e) {}
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', runCbtApp);
        } else {
            runCbtApp();
        }
        window.addEventListener('load', () => {
            try { if (window.lucide) lucide.createIcons(); } catch(e) {}
        });

        // Switcher Tampilan Simulasi (Layar HP Siswa vs Layar Penuh Desktop)
        function switchViewMode(mode) {
            const body = document.body;
            const btnHp = document.getElementById('btnModeHp');
            const btnDesk = document.getElementById('btnModeDesktop');
            if (mode === 'hp') {
                body.classList.add('view-mode-hp');
                if (btnHp) {
                    btnHp.style.background = '#38bdf8';
                    btnHp.style.color = '#0f172a';
                }
                if (btnDesk) {
                    btnDesk.style.background = 'transparent';
                    btnDesk.style.color = '#94a3b8';
                }
            } else {
                body.classList.remove('view-mode-hp');
                if (btnDesk) {
                    btnDesk.style.background = '#38bdf8';
                    btnDesk.style.color = '#0f172a';
                }
                if (btnHp) {
                    btnHp.style.background = 'transparent';
                    btnHp.style.color = '#94a3b8';
                }
            }
            if (window.lucide) {
                try { lucide.createIcons(); } catch(e) {}
            }
            setTimeout(() => {
                if (soalList && soalList[currentIndex] && soalList[currentIndex].tipe_soal === 'sec_jodoh') {
                    loadQuestion(currentIndex);
                }
            }, 120);
        }

        // Ping developer monitoring every 45s while student is in exam
        setInterval(() => {
            fetch('/apk/ping_tracker.php').catch(() => {});
        }, 45000);
    </script>
</body>
</html>

