<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/repository.php';

registerSksdErrorGuards();

if (isset($_GET['logged_out']) || isset($_GET['session_expired'])) {
    setCurrentUser(null);
} elseif (currentUser() !== null) {
    safeRedirect('index.php');
}

$dbError = '';
$state = null;
try {
    $state = SchoolRepository::getLoginState();
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$classes = $state['classes'] ?? [];
$students = $state['students'] ?? [];
$users = $state['users'] ?? [];
$studentPortalUsers = array_values(array_filter($users, static fn (array $u): bool => ($u['role'] ?? '') === 'siswa'));
$loginSettings = $state['loginSettings'] ?? SchoolRepository::defaultLoginSettings();

$normalizeMediaUrl = static function (string $url): string {
    $u = trim($url);
    if ($u === '') {
        return '';
    }
    if (preg_match('#^(?:\.?/)?(?:sekolahku/)?api/media-library/drive/([A-Za-z0-9_-]{10,120})$#i', $u, $m)) {
        return 'api.php?action=media_drive_file&id=' . $m[1];
    }
    if (preg_match('#^(?:\.?/)?(?:sekolahku/)?api\.php\?[^\#]*action=media_drive_file&id=([A-Za-z0-9_-]{10,120})$#i', $u, $m)) {
        return 'api.php?action=media_drive_file&id=' . $m[1];
    }
    if (str_starts_with($u, '/sekolahku/assets/images/')) {
        return 'assets/images/' . substr($u, strlen('/sekolahku/assets/images/'));
    }
    if (str_starts_with($u, 'sekolahku/assets/images/')) {
        return 'assets/images/' . substr($u, strlen('sekolahku/assets/images/'));
    }
    if (str_starts_with($u, '/assets/images/')) {
        return substr($u, 1);
    }
    if (str_starts_with($u, '/src/assets/images/')) {
        return 'assets/images/' . substr($u, strlen('/src/assets/images/'));
    }
    if (str_starts_with($u, 'src/assets/images/')) {
        return 'assets/images/' . substr($u, strlen('src/assets/images/'));
    }
    if (str_starts_with($u, '/src/assets/')) {
        return substr($u, 5);
    }
    if (str_starts_with($u, 'src/assets/')) {
        return substr($u, 4);
    }
    if (str_starts_with($u, '/data gambar/') || str_starts_with($u, 'data gambar/')) {
        return 'assets/images/' . basename($u);
    }
    return $u;
};

$schoolName = trim((string)($loginSettings['schoolName'] ?? '')) ?: 'SMP NEGERI 4 TULUNGAGUNG';
$schoolTagline = trim((string)($loginSettings['schoolTagline'] ?? '')) ?: 'RuangKelas — Sistem Kelas Sekolah Digital & Manajemen Akademik';
$appName = trim((string)($loginSettings['appName'] ?? '')) ?: 'RuangKelas';
$schoolCity = trim((string)($state['schoolCity'] ?? '')) ?: 'Tulungagung';
$logoUrl = $normalizeMediaUrl((string)($loginSettings['logoUrl'] ?? 'assets/images/school_logo_1796660079827.jpg'));
$bgUrl = $normalizeMediaUrl((string)($loginSettings['backgroundUrl'] ?? 'assets/images/login_school_bg_1796660080821.jpg'));
$bgOpacityPct = max(1, min(100, (int)($loginSettings['backgroundOpacity'] ?? 40)));
$imageVisibleAlpha = round((100 - $bgOpacityPct) / 100, 2);
$activeStudentsCount = count(array_filter($students, static fn (array $s): bool => ($s['status'] ?? '') === 'Aktif'));

$gradeLevels = getGradeLevelOptions($classes);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk — <?= e($schoolName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    html, body {
      margin: 0;
      padding: 0;
      min-height: 100vh;
      background-color: #eef2ff;
      color: #0f172a;
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    }
    .hidden { display: none !important; }
    svg { max-width: 100%; }
    svg.w-2\.5 { width: 0.625rem; height: 0.625rem; flex-shrink: 0; }
    svg.w-3\.5, svg.w-3 { width: 0.875rem; height: 0.875rem; flex-shrink: 0; }
    svg.w-4 { width: 1rem; height: 1rem; flex-shrink: 0; }
    svg.w-5 { width: 1.25rem; height: 1.25rem; flex-shrink: 0; }
    svg.w-7 { width: 1.75rem; height: 1.75rem; flex-shrink: 0; }
    svg.w-9 { width: 2.25rem; height: 2.25rem; flex-shrink: 0; }
    svg.w-10 { width: 2.5rem; height: 2.5rem; flex-shrink: 0; }
    code, .font-mono {
      font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace;
    }
    .tabular-nums { font-variant-numeric: tabular-nums; }
    .shadow-2xs { box-shadow: 0 1px rgba(0, 0, 0, 0.05); }
    .shadow-xs { box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
    .backdrop-blur-xs { -webkit-backdrop-filter: blur(4px); backdrop-filter: blur(4px); }
    .backdrop-blur-sm { -webkit-backdrop-filter: blur(8px); backdrop-filter: blur(8px); }
    .backdrop-blur-md { -webkit-backdrop-filter: blur(12px); backdrop-filter: blur(12px); }
    .backdrop-blur-xl { -webkit-backdrop-filter: blur(24px); backdrop-filter: blur(24px); }
    .portal-online-scroll {
      scrollbar-width: thin;
      scrollbar-color: #cbd5e1 transparent;
    }
    .portal-online-scroll::-webkit-scrollbar {
      width: 5px;
      height: 5px;
    }
    .portal-online-scroll::-webkit-scrollbar-track {
      background: transparent;
    }
    .portal-online-scroll::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 9999px;
    }
    .portal-online-scroll::-webkit-scrollbar-thumb:hover {
      background: #94a3b8;
    }

    /* Animasi warna identitas sekolah & animasi gerak tombol fungsi (compositor-only) */
    @keyframes loginAuroraFlow {
      0% { background-position: 0% 50%; }
      25% { background-position: 100% 25%; }
      50% { background-position: 100% 80%; }
      75% { background-position: 20% 100%; }
      100% { background-position: 0% 50%; }
    }
    @keyframes loginColorTextFlow {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }
    @keyframes loginRingSpin {
      from { transform: rotate(0deg); }
      to { transform: rotate(360deg); }
    }
    @keyframes loginLogoFloat {
      0%, 100% { transform: translate3d(0, 0, 0); }
      50% { transform: translate3d(0, -6px, 0); }
    }
    @keyframes loginBlobDriftA {
      0% { transform: translate3d(0, 0, 0) scale(1); }
      50% { transform: translate3d(26px, -20px, 0) scale(1.12); }
      100% { transform: translate3d(-16px, 18px, 0) scale(0.96); }
    }
    @keyframes loginBlobDriftB {
      0% { transform: translate3d(0, 0, 0) scale(1); }
      50% { transform: translate3d(-28px, 22px, 0) scale(1.1); }
      100% { transform: translate3d(18px, -16px, 0) scale(0.94); }
    }
    @keyframes loginPanelIn {
      from {
        opacity: 0;
        transform: translate3d(0, 16px, 0) scale(0.985);
      }
      to {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
      }
    }
    @keyframes loginBtnSweep {
      0% { transform: translate3d(-140%, 0, 0) skewX(-20deg); }
      55%, 100% { transform: translate3d(320%, 0, 0) skewX(-20deg); }
    }
    @keyframes loginCardShine {
      0% { transform: translate3d(-120%, -20%, 0) rotate(12deg); }
      65%, 100% { transform: translate3d(240%, 20%, 0) rotate(12deg); }
    }

    .login-aurora-bg {
      background: linear-gradient(-45deg, #0f172a, #1e3a8a, #4f46e5, #0d9488, #0284c7, #312e81);
      background-size: 320% 320%;
      animation: loginAuroraFlow 18s ease infinite;
    }
    .login-identity-surface {
      background: linear-gradient(135deg, #1d4ed8 0%, #6d28d9 26%, #0284c7 52%, #059669 78%, #d97706 100%);
      background-size: 300% 300%;
      animation: loginAuroraFlow 14s ease infinite;
    }
    .login-banner-staff {
      background: linear-gradient(90deg, #4338ca, #6d28d9, #2563eb, #0284c7, #4338ca);
      background-size: 300% 100%;
      animation: loginColorTextFlow 9s ease infinite;
    }
    .login-banner-student {
      background: linear-gradient(90deg, #047857, #0d9488, #0284c7, #059669, #047857);
      background-size: 300% 100%;
      animation: loginColorTextFlow 9s ease infinite;
    }
    .login-color-bar {
      background: linear-gradient(90deg, #f59e0b, #f43f5e, #8b5cf6, #06b6d4, #10b981, #f59e0b);
      background-size: 300% 100%;
      animation: loginColorTextFlow 6s linear infinite;
    }
    .login-color-title {
      background: linear-gradient(90deg, #ffffff 0%, #fef08a 30%, #a5f3fc 65%, #ffffff 100%);
      background-size: 260% 100%;
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      animation: loginColorTextFlow 7s ease infinite;
    }
    .login-logo-orbit {
      position: relative;
      overflow: hidden;
      animation: loginLogoFloat 4.8s ease-in-out infinite;
    }
    .login-logo-orbit::before {
      content: "";
      position: absolute;
      inset: -40%;
      background: conic-gradient(from 0deg, #f59e0b, #fb7185, #a855f7, #38bdf8, #34d399, #f59e0b);
      animation: loginRingSpin 5.5s linear infinite;
    }
    .login-logo-orbit > .login-logo-inner {
      position: relative;
      z-index: 1;
    }
    .login-blob-a { animation: loginBlobDriftA 11s ease-in-out infinite alternate; }
    .login-blob-b { animation: loginBlobDriftB 13s ease-in-out infinite alternate; }
    .login-panel-in { animation: loginPanelIn 0.45s cubic-bezier(0.16, 1, 0.3, 1) both; }
    .login-panel-delay-1 { animation-delay: 80ms; }
    .login-panel-delay-2 { animation-delay: 160ms; }
    .login-shine-overlay::after {
      content: "";
      position: absolute;
      inset: 0;
      width: 45%;
      pointer-events: none;
      background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.2) 50%, rgba(255,255,255,0) 100%);
      animation: loginCardShine 6.5s ease-in-out infinite;
    }
    .login-btn-primary {
      position: relative;
      overflow: hidden;
      background-size: 260% 100%;
      transition: transform 180ms cubic-bezier(0.16, 1, 0.3, 1), box-shadow 180ms ease, opacity 150ms ease;
      animation: loginColorTextFlow 7s ease infinite;
    }
    .login-btn-primary::after {
      content: "";
      position: absolute;
      top: 0;
      bottom: 0;
      left: 0;
      width: 38%;
      pointer-events: none;
      background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.38) 50%, rgba(255,255,255,0) 100%);
      animation: loginBtnSweep 3.4s ease-in-out infinite;
    }
    .login-btn-primary:hover:not(:disabled) { transform: translate3d(0, -2px, 0) scale(1.012); }
    .login-btn-primary:active:not(:disabled) { transform: translate3d(0, 0, 0) scale(0.982); }
    .login-btn-primary .btn-icon-lead { transition: transform 200ms cubic-bezier(0.16, 1, 0.3, 1); }
    .login-btn-primary:hover:not(:disabled) .btn-icon-lead { transform: rotate(-10deg) scale(1.1); }
    .login-btn-primary .btn-icon-trail { transition: transform 200ms cubic-bezier(0.16, 1, 0.3, 1); }
    .login-btn-primary:hover:not(:disabled) .btn-icon-trail { transform: translate3d(4px, 0, 0); }
    .login-btn-motion {
      position: relative;
      overflow: hidden;
      transition: transform 170ms cubic-bezier(0.16, 1, 0.3, 1), box-shadow 170ms ease, background-color 170ms ease, border-color 170ms ease, color 170ms ease;
    }
    .login-btn-motion:hover:not(:disabled) { transform: translate3d(0, -1.5px, 0) scale(1.025); }
    .login-btn-motion:active:not(:disabled) { transform: translate3d(0, 0, 0) scale(0.96); }
    .login-btn-quick::after {
      content: "";
      position: absolute;
      top: 0;
      bottom: 0;
      left: 0;
      width: 45%;
      pointer-events: none;
      background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.34) 50%, rgba(255,255,255,0) 100%);
      transform: translate3d(-150%, 0, 0) skewX(-20deg);
      transition: transform 420ms cubic-bezier(0.16, 1, 0.3, 1);
    }
    .login-btn-quick:hover::after { transform: translate3d(280%, 0, 0) skewX(-20deg); }
    .login-tab-btn {
      position: relative;
      overflow: hidden;
      transition: transform 180ms cubic-bezier(0.16, 1, 0.3, 1), box-shadow 180ms ease, background-color 180ms ease, color 180ms ease;
    }
    .login-tab-btn:hover { transform: translate3d(0, -1px, 0); }
    .login-tab-btn:active { transform: scale(0.975); }
    .login-tab-btn .tab-icon { transition: transform 220ms cubic-bezier(0.16, 1, 0.3, 1); }
    .login-tab-btn:hover .tab-icon { transform: scale(1.12) rotate(-6deg); }
    .login-tab-btn-active {
      background-size: 240% 100%;
      animation: loginColorTextFlow 8s ease infinite;
    }
    .login-icon-btn {
      transition: transform 160ms cubic-bezier(0.16, 1, 0.3, 1), background-color 160ms ease, color 160ms ease;
    }
    .login-icon-btn:hover:not(:disabled) { transform: scale(1.12); }
    .login-icon-btn:active:not(:disabled) { transform: scale(0.92); }

    @media (prefers-reduced-motion: reduce) {
      .login-aurora-bg,
      .login-identity-surface,
      .login-banner-staff,
      .login-banner-student,
      .login-color-bar,
      .login-color-title,
      .login-logo-orbit,
      .login-logo-orbit::before,
      .login-blob-a,
      .login-blob-b,
      .login-panel-in,
      .login-shine-overlay::after,
      .login-btn-primary,
      .login-btn-primary::after,
      .login-tab-btn-active {
        animation: none !important;
      }
      .login-btn-primary,
      .login-btn-primary .btn-icon-lead,
      .login-btn-primary .btn-icon-trail,
      .login-btn-motion,
      .login-btn-quick::after,
      .login-tab-btn,
      .login-tab-btn .tab-icon,
      .login-icon-btn {
        transition: none !important;
      }
      .login-btn-primary:hover:not(:disabled),
      .login-btn-primary:active:not(:disabled),
      .login-btn-primary:hover:not(:disabled) .btn-icon-lead,
      .login-btn-primary:hover:not(:disabled) .btn-icon-trail,
      .login-btn-motion:hover:not(:disabled),
      .login-btn-motion:active:not(:disabled),
      .login-tab-btn:hover,
      .login-tab-btn:active,
      .login-tab-btn:hover .tab-icon,
      .login-icon-btn:hover:not(:disabled),
      .login-icon-btn:active:not(:disabled) {
        transform: none !important;
      }
      .login-color-title {
        color: #ffffff !important;
        background: none !important;
        -webkit-background-clip: border-box !important;
        background-clip: border-box !important;
      }
    }
  </style>
</head>
<body class="relative min-h-screen login-aurora-bg text-slate-900 antialiased flex flex-col items-center justify-center p-3 sm:p-5 lg:p-6 gap-3 sm:gap-3.5 overflow-x-hidden">
  <?php if ($bgUrl !== ''): ?>
    <div aria-hidden="true" class="fixed inset-0 bg-cover bg-center bg-no-repeat transition-opacity duration-200 pointer-events-none"
         style="background-image: url('<?= e($bgUrl) ?>'); opacity: <?= e((string)$imageVisibleAlpha) ?>;"></div>
  <?php endif; ?>
  <div aria-hidden="true" class="fixed inset-0 pointer-events-none bg-[radial-gradient(circle_at_12%_18%,rgba(251,191,36,0.28),transparent_42%),radial-gradient(circle_at_88%_14%,rgba(56,189,248,0.32),transparent_44%),radial-gradient(circle_at_82%_85%,rgba(16,185,129,0.30),transparent_46%),radial-gradient(circle_at_18%_82%,rgba(244,63,94,0.24),transparent_44%)]"></div>
  <div aria-hidden="true" class="fixed inset-0 pointer-events-none opacity-20 [background-image:radial-gradient(rgba(255,255,255,0.65)_1px,transparent_1px)] [background-size:26px_26px]"></div>
  <div aria-hidden="true" class="fixed -top-24 -left-24 w-80 h-80 rounded-full bg-amber-300/25 blur-3xl pointer-events-none login-blob-a"></div>
  <div aria-hidden="true" class="fixed -bottom-28 -right-20 w-96 h-96 rounded-full bg-cyan-300/30 blur-3xl pointer-events-none login-blob-b"></div>
  <div aria-hidden="true" class="fixed top-1/3 right-1/4 w-64 h-64 rounded-full bg-rose-400/20 blur-3xl pointer-events-none login-blob-a"></div>
  <svg aria-hidden="true" class="fixed bottom-0 left-0 right-0 w-full h-24 sm:h-32 pointer-events-none opacity-15" viewBox="0 0 1440 160" preserveAspectRatio="none">
    <path fill="#ffffff" d="M0,96L60,101.3C120,107,240,117,360,112C480,107,600,85,720,80C840,75,960,85,1080,101.3C1200,117,1320,139,1380,149.3L1440,160L1440,160L0,160Z"></path>
  </svg>

  <!-- Top Utility Bar: Waktu, Lokasi & Cuaca + Status Online Portal (selalu sejajar, tidak pernah benturan dengan kartu login) -->
  <div class="relative z-30 w-full max-w-[940px] flex flex-col md:flex-row items-stretch justify-between gap-2.5 sm:gap-3">
    <!-- Widget Waktu, Lokasi & Cuaca (background putih polos) -->
    <aside
      aria-label="Informasi Waktu, Lokasi, dan Cuaca"
      class="login-panel-in bg-white border border-slate-200/80 rounded-2xl shadow-xl shadow-slate-950/15 px-3.5 py-2.5 flex-1 min-w-0 flex flex-col justify-center"
    >
      <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-x-3 gap-y-2">
        <!-- Timer Waktu & Tanggal -->
        <div class="min-w-0 shrink-0">
          <div class="flex items-baseline gap-1.5">
            <i data-lucide="clock" class="w-3.5 h-3.5 text-indigo-600 self-center shrink-0"></i>
            <span id="login-clock-time" class="font-mono tabular-nums text-sm sm:text-base font-bold text-slate-900 tracking-tight leading-none">--:--:--</span>
            <span id="login-clock-tz" class="text-[10px] font-semibold text-indigo-700 font-mono">WIB</span>
          </div>
          <div id="login-clock-date" class="text-[10px] font-medium text-slate-500 mt-0.5 truncate">Memuat tanggal...</div>
        </div>

        <div class="hidden sm:block w-px h-8 bg-slate-200/80 shrink-0"></div>

        <!-- Suhu & Cuaca Saat Ini -->
        <div id="weather-summary-box" class="flex items-center gap-2 shrink-0">
          <div class="text-[10px] text-slate-400 font-medium">Memuat cuaca...</div>
        </div>

        <div class="hidden md:block w-px h-8 bg-slate-200/80 shrink-0"></div>

        <!-- Lokasi & Kontrol GPS -->
        <div class="w-full sm:w-auto sm:flex-1 min-w-0 flex items-center justify-between sm:justify-end gap-2 pt-1.5 sm:pt-0 border-t sm:border-t-0 border-slate-200/70">
          <div class="min-w-0 text-left sm:text-right">
            <div class="flex items-center sm:justify-end gap-1 min-w-0 text-[11px] text-slate-800">
              <i data-lucide="map-pin" class="w-3 h-3 text-rose-500 shrink-0"></i>
              <span id="weather-location" class="font-semibold truncate"><?= e($schoolCity) ?></span>
            </div>
            <div class="flex items-center sm:justify-end gap-1.5 text-[10px] text-slate-500 mt-0.5 truncate">
              <span id="weather-region" class="truncate hidden lg:inline"></span>
              <span id="weather-meta" class="hidden text-[10px] font-mono tabular-nums text-slate-500 shrink-0"></span>
            </div>
          </div>

          <div class="flex items-center gap-0.5 shrink-0">
            <button
              id="btn-weather-gps"
              type="button"
              title="Deteksi lokasi GPS perangkat saat ini"
              aria-label="Deteksi lokasi GPS perangkat saat ini"
              class="login-icon-btn p-1.5 rounded-lg text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 cursor-pointer disabled:opacity-50"
            >
              <i id="icon-weather-gps" data-lucide="locate-fixed" class="w-3.5 h-3.5"></i>
            </button>
            <button
              id="btn-weather-refresh"
              type="button"
              title="Perbarui data cuaca"
              aria-label="Perbarui data cuaca"
              class="login-icon-btn p-1.5 rounded-lg text-slate-500 hover:text-sky-700 hover:bg-sky-50 cursor-pointer disabled:opacity-50"
            >
              <i id="icon-weather-refresh" data-lucide="refresh-cw" class="w-3 h-3"></i>
            </button>
          </div>
        </div>
      </div>

      <div id="weather-error" class="hidden mt-1.5 text-[10px] text-amber-700 font-medium"></div>
    </aside>

    <!-- Widget Status Online Pengguna Portal (background putih polos, Auto Reload 5 Detik) -->
    <aside
      aria-label="Status Online Pengguna Portal"
      class="login-panel-in login-panel-delay-2 relative bg-white border border-slate-200/80 rounded-2xl shadow-xl shadow-slate-950/15 px-3.5 py-2.5 w-full md:w-[290px] lg:w-[318px] shrink-0 flex flex-col justify-center"
    >
      <div id="presence-widget-header" class="flex items-center justify-between gap-2 shrink-0">
        <div class="min-w-0">
          <div class="flex items-center gap-1.5 min-w-0">
            <span class="relative flex h-2 w-2 shrink-0">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
              <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
            </span>
            <span class="text-xs font-bold text-slate-900 truncate">Status Online Portal</span>
            <span id="presence-total-badge" class="text-[11px] font-bold font-mono tabular-nums text-emerald-700 shrink-0">(0)</span>
          </div>
          <div class="text-[10px] font-medium text-slate-500 mt-0.5 flex items-center gap-1.5 font-mono tabular-nums">
            <span class="text-indigo-700">Guru: <span data-presence-count="staff">0</span></span>
            <span aria-hidden="true" class="text-slate-300">·</span>
            <span class="text-teal-700">Siswa: <span data-presence-count="student">0</span></span>
          </div>
        </div>

        <div class="flex items-center gap-0.5 shrink-0">
          <span id="presence-countdown" class="text-[10px] font-mono tabular-nums font-semibold text-slate-400 mr-0.5" title="Memuat ulang otomatis setiap 5 detik">5d</span>
          <button
            id="btn-presence-refresh"
            type="button"
            title="Muat ulang status online sekarang"
            aria-label="Muat ulang status online sekarang"
            class="login-icon-btn p-1.5 rounded-lg text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 cursor-pointer disabled:opacity-50"
          >
            <i id="icon-presence-refresh" data-lucide="refresh-cw" class="w-3 h-3"></i>
          </button>
          <button
            id="btn-presence-expand"
            type="button"
            title="Buka daftar lengkap pengguna online"
            aria-label="Buka daftar lengkap pengguna online"
            class="login-icon-btn p-1.5 rounded-lg text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 cursor-pointer"
          >
            <i data-lucide="maximize-2" class="w-3 h-3"></i>
          </button>
          <button
            id="btn-presence-collapse"
            type="button"
            title="Tampilkan daftar online"
            aria-label="Tampilkan daftar online"
            class="login-icon-btn p-1.5 rounded-lg text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 cursor-pointer"
          >
            <i id="icon-presence-collapse-up" data-lucide="chevron-up" class="w-3.5 h-3.5 hidden"></i>
            <i id="icon-presence-collapse-down" data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>

      <div id="presence-widget-body" class="hidden mt-2.5 pt-2.5 border-t border-slate-200/70 md:absolute md:right-0 md:top-[calc(100%+0.5rem)] md:mt-0 md:w-[318px] md:bg-white md:border md:border-slate-200/80 md:rounded-2xl md:shadow-2xl md:shadow-slate-950/20 md:p-3 md:z-40 flex flex-col max-h-[320px]">
        <!-- Filter Tab Portal -->
        <div class="grid grid-cols-3 gap-1 bg-slate-100/80 p-0.5 rounded-lg shrink-0">
          <button type="button" data-presence-tab="all" class="presence-tab-btn login-tab-btn px-1.5 py-1 rounded-md text-[10px] font-semibold cursor-pointer truncate bg-white text-slate-900 shadow-2xs">
            Semua (<span data-presence-count="all">0</span>)
          </button>
        <button type="button" data-presence-tab="staff" class="presence-tab-btn login-tab-btn px-1.5 py-1 rounded-md text-[10px] font-semibold cursor-pointer truncate text-slate-600 hover:text-indigo-700">
          Guru (<span data-presence-count="staff">0</span>)
        </button>
        <button type="button" data-presence-tab="student" class="presence-tab-btn login-tab-btn px-1.5 py-1 rounded-md text-[10px] font-semibold cursor-pointer truncate text-slate-600 hover:text-teal-700">
          Siswa (<span data-presence-count="student">0</span>)
        </button>
      </div>

      <!-- Pencarian cepat saat akun online banyak -->
      <div id="presence-search-wrap" class="hidden mt-1.5 relative shrink-0">
        <i data-lucide="search" class="w-3 h-3 text-slate-400 absolute left-2 top-1/2 -translate-y-1/2 pointer-events-none"></i>
        <input
          id="presence-search-input"
          type="text"
          placeholder="Cari akun online..."
          aria-label="Cari akun online"
          class="w-full pl-6 pr-6 py-1 text-[10px] bg-slate-50/90 border border-slate-200 rounded-md focus:outline-none focus:ring-1 focus:ring-indigo-500 text-slate-700 placeholder:text-slate-400"
        >
        <button
          id="presence-search-clear"
          type="button"
          aria-label="Bersihkan pencarian"
          class="hidden absolute right-1.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
        >
          <i data-lucide="x" class="w-2.5 h-2.5"></i>
        </button>
      </div>

      <div class="mt-2 space-y-2 flex-1 min-h-0 overflow-y-auto overscroll-contain portal-online-scroll pr-0.5">
        <!-- Portal 1: Pengajar & Admin -->
        <div id="presence-staff-box" class="rounded-lg bg-indigo-50/60 border border-indigo-100/90 p-2">
          <div class="flex items-center justify-between gap-1.5 mb-1">
            <span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-indigo-800">
              <i data-lucide="shield-check" class="w-3 h-3 text-indigo-600 shrink-0"></i>
              Pengajar &amp; Admin
            </span>
            <span id="presence-staff-count" class="text-[10px] font-mono tabular-nums font-bold text-indigo-700">0 aktif</span>
          </div>
          <div id="presence-staff-list" class="text-[10px] text-slate-500 italic py-0.5">Belum ada yang aktif</div>
        </div>

        <!-- Portal 2: Peserta Didik -->
        <div id="presence-student-box" class="rounded-lg bg-teal-50/60 border border-teal-100/90 p-2">
          <div class="flex items-center justify-between gap-1.5 mb-1">
            <span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-teal-800">
              <i data-lucide="graduation-cap" class="w-3 h-3 text-teal-600 shrink-0"></i>
              Peserta Didik
            </span>
            <span id="presence-student-count" class="text-[10px] font-mono tabular-nums font-bold text-teal-700">0 aktif</span>
          </div>
          <div id="presence-student-list" class="text-[10px] text-slate-500 italic py-0.5">Belum ada yang aktif</div>
        </div>
      </div>

      <div id="presence-widget-footer" class="hidden mt-1.5 pt-1.5 border-t border-slate-200/70 flex items-center justify-between gap-2 shrink-0">
        <span class="text-[9px] text-slate-500 truncate">Gulir daftar untuk melihat semua</span>
        <button
          id="btn-presence-see-all"
          type="button"
          class="login-btn-motion text-[10px] font-semibold text-indigo-700 hover:text-indigo-900 hover:underline cursor-pointer shrink-0"
        >
          Lihat Semua (0)
        </button>
      </div>
    </div>
  </aside>
  </div>

  <!-- Main 2-Column Split Showcase Card -->
  <main class="relative z-10 w-full max-w-[940px] login-panel-in login-panel-delay-1">
    <?php if ($dbError !== ''): ?>
      <div class="mb-3 bg-rose-50 border border-rose-200 rounded-2xl p-4 text-sm text-rose-900 space-y-2 shadow-lg">
        <div class="font-bold">Koneksi Database Belum Siap</div>
        <p class="text-xs text-rose-800"><?= e($dbError) ?></p>
        <a href="install.php" class="login-btn-motion inline-flex items-center px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold whitespace-nowrap">
          Jalankan Setup Database →
        </a>
      </div>
    <?php endif; ?>

    <div id="portal-login-card" class="rounded-3xl overflow-hidden shadow-2xl shadow-slate-950/35 border border-white/30 bg-white/95 backdrop-blur-xl transition-shadow duration-200">
      <!-- Flowing Animated Color Spectrum Bar -->
      <div aria-hidden="true" class="h-1.5 w-full login-color-bar"></div>

      <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
        <!-- LEFT COLUMN: Identitas Sekolah dengan Animasi Warna -->
        <section class="lg:col-span-5 relative overflow-hidden login-identity-surface login-shine-overlay text-white p-6 sm:p-7 flex flex-col justify-between gap-6">
          <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-gradient-to-b from-slate-950/30 via-slate-950/20 to-slate-950/48"></div>
          <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-14 w-52 h-52 rounded-full bg-amber-300/25 blur-3xl login-blob-a"></div>
          <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 -left-14 w-56 h-56 rounded-full bg-cyan-300/25 blur-3xl login-blob-b"></div>

          <!-- Top Brand Kicker -->
          <div class="relative z-10 flex items-center justify-between gap-2 text-[11px] font-semibold text-white/90">
            <span class="truncate"><?= e($appName) ?></span>
            <span class="text-white/70 shrink-0"><?= e($schoolCity) ?></span>
          </div>

          <!-- Center School Emblem & Animated Color Identity -->
          <div class="relative z-10 flex flex-col items-center text-center space-y-4 my-auto py-2">
            <div class="login-logo-orbit p-1 rounded-[24px] shadow-2xl shadow-slate-950/40">
              <div id="school-logo-wrap" class="login-logo-inner w-20 h-20 sm:w-24 sm:h-24 rounded-[20px] bg-white p-2 flex items-center justify-center overflow-hidden">
                <?php if ($logoUrl !== ''): ?>
                  <img
                    src="<?= e($logoUrl) ?>"
                    alt="<?= e('Logo ' . $schoolName) ?>"
                    referrerpolicy="no-referrer"
                    class="w-full h-full object-contain rounded-xl"
                    onerror="this.style.display='none'; document.getElementById('school-logo-fallback').classList.remove('hidden');"
                  >
                <?php endif; ?>
                <div id="school-logo-fallback" class="<?= $logoUrl !== '' ? 'hidden' : '' ?> w-full h-full rounded-xl bg-gradient-to-br from-indigo-600 via-violet-600 to-teal-500 text-white flex items-center justify-center">
                  <i data-lucide="graduation-cap" class="w-10 h-10"></i>
                </div>
              </div>
            </div>

            <div class="space-y-2 max-w-xs">
              <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight leading-tight login-color-title drop-shadow-sm" style="text-wrap: balance;">
                <?= e($schoolName) ?>
              </h1>
              <div class="mx-auto h-0.5 w-16 rounded-full login-color-bar opacity-90"></div>
              <p class="text-xs sm:text-[13px] text-white/92 font-medium leading-relaxed">
                <?= e($schoolTagline) ?>
              </p>
            </div>
          </div>

          <!-- Bottom Real Summary Figures -->
          <div class="relative z-10 pt-4 border-t border-white/25 space-y-2.5">
            <div class="grid grid-cols-3 gap-2 text-center">
              <div>
                <div class="font-mono tabular-nums text-lg font-extrabold text-white leading-none"><?= count($classes) ?></div>
                <div class="text-[10px] text-white/80 font-medium mt-1">Kelas</div>
              </div>
              <div class="border-x border-white/20">
                <div class="font-mono tabular-nums text-lg font-extrabold text-white leading-none"><?= $activeStudentsCount ?></div>
                <div class="text-[10px] text-white/80 font-medium mt-1">Siswa Aktif</div>
              </div>
              <div>
                <div id="identity-online-count" class="font-mono tabular-nums text-lg font-extrabold text-white leading-none">0</div>
                <div class="text-[10px] text-white/80 font-medium mt-1">Online</div>
              </div>
            </div>
            <p class="text-center text-[10px] font-medium text-white/75 tracking-wide">
              Portal Pengajar · Portal Peserta Didik
            </p>
          </div>
        </section>

        <!-- RIGHT COLUMN: Form Login Portal -->
        <section class="lg:col-span-7 flex flex-col bg-white">
          <!-- Animated Colorful Portal Header -->
          <div id="portal-top-banner" class="relative px-5 py-4 sm:px-6 text-white overflow-hidden login-banner-staff transition-all duration-300">
            <div aria-hidden="true" class="pointer-events-none absolute -right-8 -top-10 w-32 h-32 rounded-full bg-white/15 login-blob-a"></div>
            <div class="relative z-10 flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs text-white flex items-center justify-center shrink-0">
                <i id="portal-banner-icon-staff" data-lucide="shield-check" class="w-5 h-5"></i>
                <i id="portal-banner-icon-student" data-lucide="book-open-check" class="w-5 h-5 hidden"></i>
              </div>
              <div class="min-w-0">
                <p id="portal-header-badge" class="text-[11px] font-medium text-white/85 truncate">Akses Terproteksi · Staf &amp; Admin</p>
                <h2 id="portal-header-title" class="text-base sm:text-lg font-extrabold text-white leading-tight truncate">Portal Pengajar &amp; Admin</h2>
              </div>
            </div>
          </div>

          <div class="p-5 sm:p-6 flex-1 flex flex-col">
            <!-- Motion-Animated Segmented Portal Switcher -->
            <div
              role="tablist"
              aria-label="Pilih Portal Login"
              class="grid grid-cols-2 gap-1.5 p-1.5 rounded-2xl bg-slate-100 border border-slate-200/80 mb-4"
            >
              <button
                type="button"
                id="portal-tab-staff"
                role="tab"
                aria-selected="true"
                aria-controls="portal-panel-staff"
                onclick="switchLoginPortal('staff')"
                class="login-tab-btn login-tab-btn-active flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl text-left cursor-pointer bg-gradient-to-r from-indigo-600 via-violet-600 to-blue-600 text-white shadow-md shadow-indigo-500/30"
              >
                <i data-lucide="shield-check" class="tab-icon w-4 h-4 shrink-0"></i>
                <span class="min-w-0 leading-tight">
                  <span class="block text-xs font-bold truncate">Pengajar &amp; Admin</span>
                  <span id="portal-tab-staff-sub" class="block text-[10px] truncate text-indigo-100">Admin · Guru · Sekretaris</span>
                </span>
              </button>

              <button
                type="button"
                id="portal-tab-student"
                role="tab"
                aria-selected="false"
                aria-controls="portal-panel-student"
                onclick="switchLoginPortal('student')"
                class="login-tab-btn flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl text-left cursor-pointer text-slate-600 hover:text-teal-700 hover:bg-teal-50/80"
              >
                <i data-lucide="book-open-check" class="tab-icon w-4 h-4 shrink-0"></i>
                <span class="min-w-0 leading-tight">
                  <span class="block text-xs font-bold truncate">Peserta Didik</span>
                  <span id="portal-tab-student-sub" class="block text-[10px] truncate text-slate-400">Akun Siswa</span>
                </span>
              </button>
            </div>

            <!-- PANEL 1: PENGAJAR, STAF & ADMIN -->
            <div
              id="portal-panel-staff"
              role="tabpanel"
              aria-labelledby="portal-tab-staff"
              class="flex-1 flex flex-col login-panel-in"
            >
              <p class="text-xs text-slate-600 leading-snug mb-3.5">
                Masuk menggunakan akun administrator, guru, atau sekretaris kelas untuk mengelola sistem sekolah.
              </p>

              <div id="staff-error" role="alert" class="hidden mb-3 p-2.5 bg-rose-50 border border-rose-200 rounded-xl text-xs font-medium text-rose-700"></div>

              <form id="staff-login-form" class="flex-1 flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                  <div>
                    <label for="staff-username" class="block text-xs font-semibold text-slate-700 mb-1">Username / ID Pengguna</label>
                    <div class="relative">
                      <i data-lucide="user" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                      <input
                        id="staff-username"
                        type="text"
                        required
                        autocomplete="username"
                        placeholder="admin, guru, atau sekretaris"
                        class="w-full pl-9 pr-3 py-2.5 text-sm border border-slate-300 rounded-xl bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors"
                      >
                    </div>
                  </div>

                  <div>
                    <label for="staff-password" class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
                    <div class="relative">
                      <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                      <input
                        id="staff-password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                        class="w-full pl-9 pr-10 py-2.5 text-sm border border-slate-300 rounded-xl bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors"
                      >
                      <button
                        id="toggle-password-btn"
                        type="button"
                        aria-label="Tampilkan kata sandi"
                        class="login-icon-btn absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                      >
                        <i id="eye-open-icon" data-lucide="eye" class="w-4 h-4"></i>
                        <i id="eye-closed-icon" data-lucide="eye-off" class="w-4 h-4 hidden"></i>
                      </button>
                    </div>
                  </div>

                  <div class="pt-2.5 border-t border-slate-100 space-y-2">
                    <div class="text-[11px] font-semibold text-slate-500">Akun Standar Default</div>
                    <div class="grid grid-cols-1 gap-1.5">
                      <div class="flex items-center justify-between gap-2 text-xs text-slate-700">
                        <span class="truncate">
                          Admin: <code class="font-mono font-semibold text-indigo-700">admin</code> / <code class="font-mono font-semibold text-indigo-700">admin</code>
                        </span>
                        <button
                          type="button"
                          onclick="fillStaff('admin','admin')"
                          class="login-btn-motion login-btn-quick px-3 py-1.5 text-[11px] font-bold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:shadow-md hover:shadow-indigo-500/25 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
                        >
                          Isi Admin
                        </button>
                      </div>
                      <div class="flex items-center justify-between gap-2 text-xs text-slate-700">
                        <span class="truncate">
                          Pengajar: <code class="font-mono font-semibold text-sky-700">guru</code> / <code class="font-mono font-semibold text-sky-700">guru123</code>
                        </span>
                        <button
                          type="button"
                          onclick="fillStaff('guru','guru123')"
                          class="login-btn-motion login-btn-quick px-3 py-1.5 text-[11px] font-bold text-white bg-gradient-to-r from-sky-600 to-blue-600 hover:shadow-md hover:shadow-sky-500/25 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
                        >
                          Isi Guru
                        </button>
                      </div>
                      <div class="flex items-center justify-between gap-2 text-xs text-slate-700">
                        <span class="truncate">
                          Sekretaris: <code class="font-mono font-semibold text-teal-700">sekretaris</code> / <code class="font-mono font-semibold text-teal-700">sekretaris123</code>
                        </span>
                        <button
                          type="button"
                          onclick="fillStaff('sekretaris','sekretaris123')"
                          class="login-btn-motion login-btn-quick px-3 py-1.5 text-[11px] font-bold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:shadow-md hover:shadow-teal-500/25 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
                        >
                          Isi Sekretaris
                        </button>
                      </div>
                    </div>
                  </div>
                </div>

                <button
                  id="staff-submit-btn"
                  type="submit"
                  class="login-btn-primary w-full py-3 px-5 bg-gradient-to-r from-indigo-600 via-violet-600 to-blue-600 hover:shadow-xl hover:shadow-indigo-500/35 disabled:opacity-50 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/25 flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap"
                >
                  <i data-lucide="key-round" class="btn-icon-lead w-4 h-4 shrink-0"></i>
                  <span id="staff-submit-label">Masuk Pengajar &amp; Admin</span>
                  <i data-lucide="arrow-right" class="btn-icon-trail w-4 h-4 shrink-0"></i>
                </button>
              </form>
            </div>

            <!-- PANEL 2: PESERTA DIDIK -->
            <div
              id="portal-panel-student"
              role="tabpanel"
              aria-labelledby="portal-tab-student"
              class="hidden flex-1 flex flex-col login-panel-in"
            >
              <p id="portal-header-desc" class="text-xs text-slate-600 leading-snug mb-3.5">
                Masuk menggunakan akun siswa tanpa kata sandi untuk membuka layanan kelas, rapor, dan ruang aspirasi.
              </p>

              <div id="student-error" role="alert" class="hidden mb-3 p-2.5 bg-rose-50 border border-rose-200 rounded-xl text-xs font-medium text-rose-800"></div>

              <form id="student-portal-form" class="flex-1 flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                      <label for="stu-grade-level" class="block text-xs font-semibold text-slate-700 mb-1">1. Kelas Tingkat</label>
                      <select
                        id="stu-grade-level"
                        class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors"
                      >
                        <?php foreach ($gradeLevels as $gl): ?>
                          <option value="<?= e($gl) ?>"><?= e($gl) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>

                    <div>
                      <label for="stu-class-id" class="block text-xs font-semibold text-slate-700 mb-1">2. Pilih Kelas</label>
                      <select
                        id="stu-class-id"
                        class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors"
                      ></select>
                    </div>
                  </div>

                  <div>
                    <label for="stu-student-id" class="block text-xs font-semibold text-slate-700 mb-1">
                      3. Nama Peserta Didik <span class="font-normal text-slate-400">(opsional)</span>
                    </label>
                    <select
                      id="stu-student-id"
                      class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors"
                    ></select>
                  </div>

                  <div id="portal-password-wrap" class="hidden">
                    <div class="flex items-center justify-between gap-2 mb-1">
                      <label for="stu-password" class="block text-xs font-semibold text-slate-700">4. Kata Sandi Portal</label>
                      <span id="portal-password-username" class="text-[11px] font-mono font-semibold text-teal-700"></span>
                    </div>
                    <div class="relative">
                      <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                      <input
                        id="stu-password"
                        type="password"
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi portal"
                        class="w-full pl-9 pr-10 py-2.5 text-sm border border-slate-300 rounded-xl bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors"
                      >
                      <button
                        id="toggle-stu-password-btn"
                        type="button"
                        aria-label="Lihat kata sandi"
                        class="login-icon-btn absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-lg text-slate-400 hover:text-teal-600 hover:bg-teal-50 cursor-pointer"
                      >
                        <i id="stu-eye-open-icon" data-lucide="eye" class="w-4 h-4"></i>
                        <i id="stu-eye-closed-icon" data-lucide="eye-off" class="w-4 h-4 hidden"></i>
                      </button>
                    </div>
                  </div>

                  <div id="portal-lock-notice" class="hidden flex items-start gap-2 bg-amber-50/90 border border-amber-200 rounded-xl px-3 py-2 text-[11px] text-amber-900">
                    <i data-lucide="lock" class="w-3.5 h-3.5 text-amber-600 shrink-0 mt-0.5"></i>
                    <span id="portal-lock-notice-text"></span>
                  </div>
                </div>

                <button
                  id="student-login-btn"
                  type="submit"
                  class="login-btn-primary w-full py-3 px-5 bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500 hover:shadow-xl hover:shadow-teal-500/35 disabled:opacity-50 text-white font-bold text-sm rounded-xl shadow-lg shadow-teal-500/25 flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap"
                >
                  <i data-lucide="graduation-cap" class="btn-icon-lead w-4 h-4 shrink-0"></i>
                  <span id="student-login-label" class="truncate">Masuk Portal Peserta Didik</span>
                  <i data-lucide="arrow-right" class="btn-icon-trail w-4 h-4 shrink-0"></i>
                </button>
              </form>
            </div>
          </div>
        </section>
      </div>
    </div>
  </main>

  <!-- Modal Daftar Lengkap Status Online Portal (Scrollable untuk banyak akun) -->
  <div
    id="presence-modal-overlay"
    class="hidden fixed inset-0 z-50 bg-slate-900/45 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
    role="dialog"
    aria-modal="true"
    aria-labelledby="presence-modal-title"
  >
    <div class="w-full max-w-2xl bg-white rounded-2xl border border-indigo-100 shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
      <div class="px-4 py-3 border-b border-slate-200/80 flex items-center justify-between gap-3 bg-gradient-to-r from-indigo-50/70 via-white to-teal-50/70 shrink-0">
        <div class="flex items-center gap-2 min-w-0">
          <div class="w-8 h-8 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shrink-0">
            <i data-lucide="users" class="w-4 h-4"></i>
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <h2 id="presence-modal-title" class="text-sm font-bold text-slate-900 truncate">Status Online Portal</h2>
              <span id="presence-modal-total" class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-[11px] font-bold font-mono tabular-nums text-emerald-700 shrink-0">0 aktif</span>
            </div>
            <p class="text-[11px] text-slate-500 truncate">Pembaruan otomatis setiap 5 detik · Daftar dapat digulir</p>
          </div>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
          <span id="presence-modal-countdown" class="text-[10px] font-mono tabular-nums font-semibold text-slate-400">5d</span>
          <button
            id="btn-presence-modal-refresh"
            type="button"
            title="Muat ulang status online"
            aria-label="Muat ulang status online"
            class="p-1.5 rounded-lg text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 transition-colors cursor-pointer disabled:opacity-50"
          >
            <i id="icon-presence-modal-refresh" data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
          </button>
          <button
            id="btn-presence-modal-close"
            type="button"
            title="Tutup daftar"
            aria-label="Tutup daftar"
            class="p-1.5 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors cursor-pointer"
          >
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>
      </div>

      <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shrink-0">
        <div class="grid grid-cols-3 gap-1 bg-slate-200/60 p-0.5 rounded-lg">
          <button type="button" data-presence-tab="all" class="presence-modal-tab-btn px-2.5 py-1 rounded-md text-[11px] font-semibold transition-colors cursor-pointer whitespace-nowrap bg-white text-slate-900 shadow-2xs">
            Semua (<span data-presence-count="all">0</span>)
          </button>
          <button type="button" data-presence-tab="staff" class="presence-modal-tab-btn px-2.5 py-1 rounded-md text-[11px] font-semibold transition-colors cursor-pointer whitespace-nowrap text-slate-600 hover:text-indigo-700">
            Pengajar (<span data-presence-count="staff">0</span>)
          </button>
          <button type="button" data-presence-tab="student" class="presence-modal-tab-btn px-2.5 py-1 rounded-md text-[11px] font-semibold transition-colors cursor-pointer whitespace-nowrap text-slate-600 hover:text-teal-700">
            Siswa (<span data-presence-count="student">0</span>)
          </button>
        </div>

        <div class="relative sm:w-64">
          <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input
            id="presence-modal-search"
            type="text"
            placeholder="Cari nama, peran, kelas..."
            aria-label="Cari nama, peran, atau kelas"
            class="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-800"
          >
          <button
            id="presence-modal-search-clear"
            type="button"
            aria-label="Bersihkan pencarian"
            class="hidden absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
          >
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>

      <div id="presence-modal-body" class="p-4 flex-1 min-h-0 overflow-y-auto overscroll-contain portal-online-scroll space-y-4">
        <div id="presence-modal-staff-box" class="rounded-xl bg-indigo-50/50 border border-indigo-100 p-3">
          <div class="flex items-center justify-between gap-2 mb-2">
            <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-indigo-800">
              <i data-lucide="shield-check" class="w-3.5 h-3.5 text-indigo-600 shrink-0"></i>
              Portal Pengajar &amp; Admin
            </span>
            <span id="presence-modal-staff-count" class="text-xs font-mono tabular-nums font-bold text-indigo-700">0 aktif</span>
          </div>
          <div id="presence-modal-staff-list" class="text-xs text-slate-500 italic py-1">Belum ada pengguna yang aktif di portal ini.</div>
        </div>

        <div id="presence-modal-student-box" class="rounded-xl bg-teal-50/50 border border-teal-100 p-3">
          <div class="flex items-center justify-between gap-2 mb-2">
            <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-teal-800">
              <i data-lucide="graduation-cap" class="w-3.5 h-3.5 text-teal-600 shrink-0"></i>
              Portal Peserta Didik
            </span>
            <span id="presence-modal-student-count" class="text-xs font-mono tabular-nums font-bold text-teal-700">0 aktif</span>
          </div>
          <div id="presence-modal-student-list" class="text-xs text-slate-500 italic py-1">Belum ada peserta didik yang aktif di portal ini.</div>
        </div>
      </div>
    </div>
  </div>

  <script src="assets/js/app.js"></script>
  <script>
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }

    const SKSD_HELPER = window.SKSD || {
      getToken: () => '',
      setToken: () => {},
      clearToken: () => {},
      async post(action, payload) {
        const res = await fetch('api.php?action=' + encodeURIComponent(action), {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload || {}),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.error || 'Permintaan gagal (' + res.status + ')');
        return data;
      },
    };

    const CLASSES = <?= json_encode($classes, JSON_UNESCAPED_UNICODE) ?>;
    const STUDENTS = <?= json_encode($students, JSON_UNESCAPED_UNICODE) ?>;
    const PORTAL_USERS = <?= json_encode($studentPortalUsers, JSON_UNESCAPED_UNICODE) ?>;
    const SCHOOL_CITY = <?= json_encode($schoolCity, JSON_UNESCAPED_UNICODE) ?>;

    let selectedPortalAccountId = '';

    // Timer Waktu Realtime (1 detik)
    (function initLoginClock() {
      const timeEl = document.getElementById('login-clock-time');
      const tzEl = document.getElementById('login-clock-tz');
      const dateEl = document.getElementById('login-clock-date');
      function updateClock() {
        const now = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        if (timeEl) {
          timeEl.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
        }
        if (dateEl) {
          dateEl.textContent = `${pad(now.getMonth() + 1)}-${pad(now.getDate())}-${now.getFullYear()}`;
        }
        if (tzEl) {
          const offsetMin = -now.getTimezoneOffset();
          tzEl.textContent = offsetMin === 420 ? 'WIB' : offsetMin === 480 ? 'WITA' : offsetMin === 540 ? 'WIT' : '';
        }
      }
      updateClock();
      setInterval(updateClock, 1000);
    })();

    // Cuaca & Lokasi Pojok Kiri Atas
    (function initLoginWeather() {
      const summaryBox = document.getElementById('weather-summary-box');
      const locEl = document.getElementById('weather-location');
      const regionEl = document.getElementById('weather-region');
      const metaEl = document.getElementById('weather-meta');
      const errEl = document.getElementById('weather-error');
      const gpsBtn = document.getElementById('btn-weather-gps');
      const gpsIcon = document.getElementById('icon-weather-gps');
      const refBtn = document.getElementById('btn-weather-refresh');
      const refIcon = document.getElementById('icon-weather-refresh');
      let currentCoords = null;

      function weatherIconSvg(code, isDay) {
        if (code === 0) {
          return isDay
            ? '<svg class="w-4 h-4 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>'
            : '<svg class="w-4 h-4 text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>';
        }
        if (code === 1 || code === 2) {
          return '<svg class="w-4 h-4 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="M20 12h2"/><path d="m19.07 4.93-1.41 1.41"/><path d="M15.947 12.65a4 4 0 0 0-5.925-4.128"/><path d="M13 22H7a5 5 0 1 1 4.9-6H13a3 3 0 0 1 0 6Z"/></svg>';
        }
        if (code >= 51 && code <= 82) {
          return '<svg class="w-4 h-4 text-sky-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"/><path d="M16 14v6"/><path d="M8 14v6"/><path d="M12 16v6"/></svg>';
        }
        if (code >= 95) {
          return '<svg class="w-4 h-4 text-violet-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 16.326A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 .5 8.973"/><path d="m13 12-3 5h4l-3 5"/></svg>';
        }
        return '<svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/></svg>';
      }

      async function fetchWeather(coords) {
        if (refBtn) refBtn.disabled = true;
        if (refIcon) refIcon.classList.add('animate-spin');
        if (errEl) errEl.classList.add('hidden');
        try {
          const params = new URLSearchParams({ action: 'weather' });
          if (coords && typeof coords.lat === 'number' && typeof coords.lon === 'number') {
            params.set('lat', String(coords.lat));
            params.set('lon', String(coords.lon));
          } else if (SCHOOL_CITY) {
            params.set('city', SCHOOL_CITY);
          }
          const res = await fetch('api.php?' + params.toString(), { credentials: 'same-origin' });
          const data = await res.json();
          if (!res.ok) throw new Error(data.error || 'Gagal memuat cuaca');
          if (summaryBox) {
            summaryBox.innerHTML = `
              <div class="w-8 h-8 rounded-xl bg-sky-50/90 border border-sky-100 flex items-center justify-center shrink-0">
                ${weatherIconSvg(Number(data.weatherCode || 0), Boolean(data.isDay))}
              </div>
              <div class="min-w-0">
                <div class="font-mono tabular-nums text-sm sm:text-base font-bold text-slate-900 leading-none">${escapeHtml(data.temperature)}°C</div>
                <div class="text-[10px] font-medium text-slate-600 mt-0.5 whitespace-nowrap">${escapeHtml(data.conditionLabel || '')}</div>
              </div>
            `;
          }
          if (locEl) locEl.textContent = data.locationName || SCHOOL_CITY || 'Tulungagung';
          if (regionEl) regionEl.textContent = data.region ? data.region + ' ·' : '';
          if (metaEl) {
            metaEl.className = 'inline-flex items-center gap-1 text-[10px] font-mono tabular-nums text-slate-500 shrink-0';
            metaEl.textContent = `${data.humidity}% · ${data.windSpeed}km/j`;
          }
        } catch (err) {
          if (summaryBox && summaryBox.textContent.includes('Memuat')) {
            summaryBox.innerHTML = '<div class="text-[10px] text-slate-400">Cuaca offline</div>';
          }
          if (errEl) {
            errEl.textContent = err.message || 'Cuaca tidak tersedia';
            errEl.classList.remove('hidden');
          }
        } finally {
          if (refBtn) refBtn.disabled = false;
          if (refIcon) refIcon.classList.remove('animate-spin');
        }
      }

      if (gpsBtn) {
        gpsBtn.addEventListener('click', () => {
          if (!navigator.geolocation) {
            if (errEl) {
              errEl.textContent = 'Browser tidak mendukung deteksi GPS.';
              errEl.classList.remove('hidden');
            }
            return;
          }
          gpsBtn.disabled = true;
          if (gpsIcon) gpsIcon.classList.add('animate-pulse', 'text-indigo-600');
          navigator.geolocation.getCurrentPosition(
            (pos) => {
              currentCoords = { lat: pos.coords.latitude, lon: pos.coords.longitude };
              gpsBtn.disabled = false;
              if (gpsIcon) gpsIcon.classList.remove('animate-pulse', 'text-indigo-600');
              fetchWeather(currentCoords);
            },
            () => {
              gpsBtn.disabled = false;
              if (gpsIcon) gpsIcon.classList.remove('animate-pulse', 'text-indigo-600');
              if (errEl) {
                errEl.textContent = 'Izin lokasi ditolak. Menampilkan cuaca wilayah sekolah.';
                errEl.classList.remove('hidden');
              }
            },
            { enableHighAccuracy: false, timeout: 7000, maximumAge: 300000 }
          );
        });
      }

      if (refBtn) {
        refBtn.addEventListener('click', () => fetchWeather(currentCoords));
      }

      fetchWeather(null);
      if (navigator.permissions && typeof navigator.permissions.query === 'function' && navigator.geolocation) {
        navigator.permissions.query({ name: 'geolocation' }).then((status) => {
          if (status.state === 'granted') {
            navigator.geolocation.getCurrentPosition(
              (pos) => {
                currentCoords = { lat: pos.coords.latitude, lon: pos.coords.longitude };
                fetchWeather(currentCoords);
              },
              () => {},
              { maximumAge: 300000, timeout: 5000 }
            );
          }
        }).catch(() => {});
      }
    })();

    const CANONICAL_APP_URL = <?= json_encode(APP_CANONICAL_URL, JSON_UNESCAPED_SLASHES) ?>;
    const CANONICAL_HOST = <?= json_encode(APP_CANONICAL_HOST, JSON_UNESCAPED_UNICODE) ?>;

    // Status Online Pengguna Per Portal (Pojok Kanan Atas — Terkunci ke URL Kanonik & Reload Otomatis 5 Detik)
    (function initLoginOnlinePresence() {
      const widgetHeader = document.getElementById('presence-widget-header');
      const widgetBody = document.getElementById('presence-widget-body');
      const collapseBtn = document.getElementById('btn-presence-collapse');
      const collapseIconUp = document.getElementById('icon-presence-collapse-up');
      const collapseIconDown = document.getElementById('icon-presence-collapse-down');
      const expandBtn = document.getElementById('btn-presence-expand');
      const seeAllBtn = document.getElementById('btn-presence-see-all');
      const widgetFooter = document.getElementById('presence-widget-footer');
      const totalBadge = document.getElementById('presence-total-badge');
      const countdownEl = document.getElementById('presence-countdown');
      const syncStateEl = document.getElementById('presence-sync-state');
      const refreshBtn = document.getElementById('btn-presence-refresh');
      const refreshIcon = document.getElementById('icon-presence-refresh');
      const searchWrap = document.getElementById('presence-search-wrap');
      const searchInput = document.getElementById('presence-search-input');
      const searchClear = document.getElementById('presence-search-clear');
      const staffBox = document.getElementById('presence-staff-box');
      const staffCountEl = document.getElementById('presence-staff-count');
      const staffListEl = document.getElementById('presence-staff-list');
      const studentBox = document.getElementById('presence-student-box');
      const studentCountEl = document.getElementById('presence-student-count');
      const studentListEl = document.getElementById('presence-student-list');

      // Elemen Modal Daftar Lengkap
      const modalOverlay = document.getElementById('presence-modal-overlay');
      const modalTotalEl = document.getElementById('presence-modal-total');
      const modalCountdownEl = document.getElementById('presence-modal-countdown');
      const modalRefreshBtn = document.getElementById('btn-presence-modal-refresh');
      const modalRefreshIcon = document.getElementById('icon-presence-modal-refresh');
      const modalCloseBtn = document.getElementById('btn-presence-modal-close');
      const modalSearchInput = document.getElementById('presence-modal-search');
      const modalSearchClear = document.getElementById('presence-modal-search-clear');
      const modalStaffBox = document.getElementById('presence-modal-staff-box');
      const modalStaffCountEl = document.getElementById('presence-modal-staff-count');
      const modalStaffListEl = document.getElementById('presence-modal-staff-list');
      const modalStudentBox = document.getElementById('presence-modal-student-box');
      const modalStudentCountEl = document.getElementById('presence-modal-student-count');
      const modalStudentListEl = document.getElementById('presence-modal-student-list');

      let secLeft = 5;
      let activeTab = 'all';
      let query = '';
      let isCollapsed = true;
      let lastPresenceData = { staff: [], student: [], totalOnline: 0 };

      function getPresenceEndpoints(bust) {
        const currentHost = (window.location.hostname || '').toLowerCase();
        const isOnCanonicalHost = currentHost === CANONICAL_HOST;
        const isLocalDev = currentHost === 'localhost' || currentHost === '127.0.0.1';
        const canonicalSekolahku = CANONICAL_APP_URL + 'sekolahku/api.php?action=presence_list&_t=' + bust;
        const canonicalRoot = CANONICAL_APP_URL + 'api.php?action=presence_list&_t=' + bust;
        const relativeLocal = 'api.php?action=presence_list&_t=' + bust;

        if (isOnCanonicalHost || isLocalDev) {
          return [relativeLocal, canonicalRoot, canonicalSekolahku];
        }
        return [canonicalRoot, canonicalSekolahku, relativeLocal];
      }

      function syncTabButtons() {
        document.querySelectorAll('.presence-tab-btn').forEach((btn) => {
          const t = btn.getAttribute('data-presence-tab');
          const isActive = t === activeTab;
          const activeColor = t === 'staff' ? 'text-indigo-700' : (t === 'student' ? 'text-teal-700' : 'text-slate-900');
          const inactiveColor = t === 'staff' ? 'text-slate-600 hover:text-indigo-700' : (t === 'student' ? 'text-slate-600 hover:text-teal-700' : 'text-slate-600 hover:text-slate-900');
          btn.className = `presence-tab-btn login-tab-btn px-1.5 py-1 rounded-md text-[10px] font-semibold cursor-pointer truncate ${isActive ? `bg-white ${activeColor} shadow-2xs` : inactiveColor}`;
        });
        document.querySelectorAll('.presence-modal-tab-btn').forEach((btn) => {
          const t = btn.getAttribute('data-presence-tab');
          const isActive = t === activeTab;
          const activeColor = t === 'staff' ? 'text-indigo-700' : (t === 'student' ? 'text-teal-700' : 'text-slate-900');
          const inactiveColor = t === 'staff' ? 'text-slate-600 hover:text-indigo-700' : (t === 'student' ? 'text-slate-600 hover:text-teal-700' : 'text-slate-600 hover:text-slate-900');
          btn.className = `presence-modal-tab-btn login-tab-btn px-2.5 py-1 rounded-md text-[11px] font-semibold cursor-pointer whitespace-nowrap ${isActive ? `bg-white ${activeColor} shadow-2xs` : inactiveColor}`;
        });
      }

      function setQueryValue(nextVal) {
        query = nextVal || '';
        if (searchInput && searchInput.value !== query) searchInput.value = query;
        if (modalSearchInput && modalSearchInput.value !== query) modalSearchInput.value = query;
        if (searchClear) searchClear.classList.toggle('hidden', query.trim() === '');
        if (modalSearchClear) modalSearchClear.classList.toggle('hidden', query.trim() === '');
        renderPresence(lastPresenceData);
      }

      function renderPresence(data) {
        lastPresenceData = data || { staff: [], student: [], totalOnline: 0 };
        const staff = Array.isArray(lastPresenceData.staff) ? lastPresenceData.staff : [];
        const student = Array.isArray(lastPresenceData.student) ? lastPresenceData.student : [];
        const total = Number(lastPresenceData.totalOnline) || (staff.length + student.length);
        const normQ = query.trim().toLowerCase();

        const filteredStaff = !normQ
          ? staff
          : staff.filter((u) => {
              const roleTag = u.role === 'admin' ? 'admin' : (u.role === 'sekretaris' ? 'sekretaris' : 'guru');
              return String(u.name || '').toLowerCase().includes(normQ)
                || roleTag.includes(normQ)
                || String(u.activeMenuLabel || '').toLowerCase().includes(normQ);
            });

        const filteredStudent = !normQ
          ? student
          : student.filter((u) =>
              String(u.name || '').toLowerCase().includes(normQ)
              || String(u.className || '').toLowerCase().includes(normQ)
              || String(u.activeMenuLabel || '').toLowerCase().includes(normQ)
            );

        if (totalBadge) totalBadge.textContent = `(${total})`;
        const identityOnlineEl = document.getElementById('identity-online-count');
        if (identityOnlineEl) identityOnlineEl.textContent = String(total);
        if (modalTotalEl) modalTotalEl.textContent = `${total} aktif`;
        document.querySelectorAll('[data-presence-count="all"]').forEach((el) => { el.textContent = String(total); });
        document.querySelectorAll('[data-presence-count="staff"]').forEach((el) => { el.textContent = String(staff.length); });
        document.querySelectorAll('[data-presence-count="student"]').forEach((el) => { el.textContent = String(student.length); });

        if (searchWrap) searchWrap.classList.toggle('hidden', total < 4 && normQ === '');
        if (widgetFooter) widgetFooter.classList.toggle('hidden', total <= 3);
        if (seeAllBtn) seeAllBtn.textContent = `Lihat Semua (${total})`;

        if (staffBox) staffBox.classList.toggle('hidden', activeTab === 'student');
        if (studentBox) studentBox.classList.toggle('hidden', activeTab === 'staff');
        if (modalStaffBox) modalStaffBox.classList.toggle('hidden', activeTab === 'student');
        if (modalStudentBox) modalStudentBox.classList.toggle('hidden', activeTab === 'staff');

        if (staffCountEl) staffCountEl.textContent = normQ ? `${filteredStaff.length}/${staff.length} aktif` : `${staff.length} aktif`;
        if (studentCountEl) studentCountEl.textContent = normQ ? `${filteredStudent.length}/${student.length} aktif` : `${student.length} aktif`;
        if (modalStaffCountEl) modalStaffCountEl.textContent = `${filteredStaff.length} aktif`;
        if (modalStudentCountEl) modalStudentCountEl.textContent = `${filteredStudent.length} aktif`;

        if (syncStateEl) {
          syncStateEl.textContent = 'Live';
          syncStateEl.className = 'text-[9px] font-semibold text-emerald-700 shrink-0';
        }

        const staffListMaxH = activeTab === 'staff' ? 'max-h-48' : 'max-h-28';
        if (staffListEl) {
          if (filteredStaff.length > 0) {
            staffListEl.className = '';
            staffListEl.innerHTML = `<ul class="space-y-1 ${staffListMaxH} overflow-y-auto overscroll-contain portal-online-scroll pr-1">` + filteredStaff.map((u) => {
              const roleTag = u.role === 'admin' ? 'Admin' : (u.role === 'sekretaris' ? 'Sekretaris' : 'Guru');
              const menuHint = u.activeMenuLabel ? `Sedang membuka: ${u.activeMenuLabel}` : '';
              return `<li class="flex items-center justify-between gap-1.5 text-[11px] bg-white/90 rounded-md px-2 py-1 border border-indigo-100/70" title="${escapeHtml(menuHint)}">
                <div class="flex items-center gap-1.5 min-w-0">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                  <span class="font-semibold text-slate-800 truncate">${escapeHtml(u.name || '')}</span>
                </div>
                <span class="text-[9px] font-semibold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded shrink-0">${escapeHtml(roleTag)}</span>
              </li>`;
            }).join('') + `</ul>`;
          } else {
            staffListEl.className = 'text-[10px] text-slate-500 italic py-0.5';
            staffListEl.textContent = normQ ? 'Tidak ada hasil cocok' : 'Belum ada yang aktif';
          }
        }

        const studentListMaxH = activeTab === 'student' ? 'max-h-48' : 'max-h-28';
        if (studentListEl) {
          if (filteredStudent.length > 0) {
            studentListEl.className = '';
            studentListEl.innerHTML = `<ul class="space-y-1 ${studentListMaxH} overflow-y-auto overscroll-contain portal-online-scroll pr-1">` + filteredStudent.map((u) => {
              const menuHint = u.activeMenuLabel ? `Sedang membuka: ${u.activeMenuLabel}` : '';
              return `<li class="flex items-center justify-between gap-1.5 text-[11px] bg-white/90 rounded-md px-2 py-1 border border-teal-100/70" title="${escapeHtml(menuHint)}">
                <div class="flex items-center gap-1.5 min-w-0">
                  <span class="w-1.5 h-1.5 rounded-full bg-teal-500 shrink-0"></span>
                  <span class="font-semibold text-slate-800 truncate">${escapeHtml(u.name || '')}</span>
                </div>
                ${u.className ? `<span class="text-[9px] font-semibold text-teal-700 bg-teal-50 px-1.5 py-0.5 rounded shrink-0">${escapeHtml(u.className)}</span>` : ''}
              </li>`;
            }).join('') + `</ul>`;
          } else {
            studentListEl.className = 'text-[10px] text-slate-500 italic py-0.5';
            studentListEl.textContent = normQ ? 'Tidak ada hasil cocok' : 'Belum ada yang aktif';
          }
        }

        // Render ke Modal Daftar Lengkap
        if (modalStaffListEl) {
          if (filteredStaff.length > 0) {
            modalStaffListEl.className = '';
            modalStaffListEl.innerHTML = `<ul class="grid grid-cols-1 sm:grid-cols-2 gap-2">` + filteredStaff.map((u) => {
              const roleTag = u.role === 'admin' ? 'Admin' : (u.role === 'sekretaris' ? 'Sekretaris' : 'Guru');
              const menuText = u.activeMenuLabel ? `<div class="text-[10px] text-slate-500 truncate pl-3.5 mt-0.5">${escapeHtml(u.activeMenuLabel)}</div>` : '';
              return `<li class="flex items-center justify-between gap-2 bg-white rounded-lg px-2.5 py-2 border border-indigo-100/80 shadow-2xs">
                <div class="min-w-0">
                  <div class="flex items-center gap-1.5 min-w-0">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                    <span class="text-xs font-semibold text-slate-800 truncate">${escapeHtml(u.name || '')}</span>
                  </div>
                  ${menuText}
                </div>
                <span class="text-[10px] font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded shrink-0">${escapeHtml(roleTag)}</span>
              </li>`;
            }).join('') + `</ul>`;
          } else {
            modalStaffListEl.className = 'text-xs text-slate-500 italic py-1';
            modalStaffListEl.textContent = normQ ? 'Tidak ada akun pengajar/admin yang cocok.' : 'Belum ada pengguna yang aktif di portal ini.';
          }
        }

        if (modalStudentListEl) {
          if (filteredStudent.length > 0) {
            modalStudentListEl.className = '';
            modalStudentListEl.innerHTML = `<ul class="grid grid-cols-1 sm:grid-cols-2 gap-2">` + filteredStudent.map((u) => {
              const menuText = u.activeMenuLabel ? `<div class="text-[10px] text-slate-500 truncate pl-3.5 mt-0.5">${escapeHtml(u.activeMenuLabel)}</div>` : '';
              return `<li class="flex items-center justify-between gap-2 bg-white rounded-lg px-2.5 py-2 border border-teal-100/80 shadow-2xs">
                <div class="min-w-0">
                  <div class="flex items-center gap-1.5 min-w-0">
                    <span class="w-2 h-2 rounded-full bg-teal-500 shrink-0"></span>
                    <span class="text-xs font-semibold text-slate-800 truncate">${escapeHtml(u.name || '')}</span>
                  </div>
                  ${menuText}
                </div>
                ${u.className ? `<span class="text-[10px] font-semibold text-teal-700 bg-teal-50 px-2 py-0.5 rounded shrink-0">${escapeHtml(u.className)}</span>` : ''}
              </li>`;
            }).join('') + `</ul>`;
          } else {
            modalStudentListEl.className = 'text-xs text-slate-500 italic py-1';
            modalStudentListEl.textContent = normQ ? 'Tidak ada akun peserta didik yang cocok.' : 'Belum ada peserta didik yang aktif di portal ini.';
          }
        }
      }

      async function fetchPresence() {
        if (refreshBtn) refreshBtn.disabled = true;
        if (modalRefreshBtn) modalRefreshBtn.disabled = true;
        if (refreshIcon) refreshIcon.classList.add('animate-spin');
        if (modalRefreshIcon) modalRefreshIcon.classList.add('animate-spin');
        const bust = Date.now();
        const endpoints = getPresenceEndpoints(bust);
        let synced = false;
        for (const url of endpoints) {
          try {
            const isSameOrigin = !url.startsWith('http');
            const res = await fetch(url, {
              credentials: isSameOrigin ? 'same-origin' : 'omit',
              cache: 'no-store',
            });
            if (!res.ok) continue;
            const data = await res.json();
            if (data && (Array.isArray(data.staff) || Array.isArray(data.student))) {
              renderPresence(data);
              synced = true;
              break;
            }
          } catch {
            // Coba endpoint berikutnya
          }
        }
        if (!synced && syncStateEl) {
          syncStateEl.textContent = 'Offline';
          syncStateEl.className = 'text-[9px] font-semibold text-amber-700 shrink-0';
        }
        if (refreshBtn) refreshBtn.disabled = false;
        if (modalRefreshBtn) modalRefreshBtn.disabled = false;
        if (refreshIcon) refreshIcon.classList.remove('animate-spin');
        if (modalRefreshIcon) modalRefreshIcon.classList.remove('animate-spin');
        secLeft = 5;
        if (countdownEl) countdownEl.textContent = '5d';
        if (modalCountdownEl) modalCountdownEl.textContent = '5d';
      }

      function openPresenceModal() {
        if (!modalOverlay) return;
        modalOverlay.classList.remove('hidden');
        renderPresence(lastPresenceData);
      }

      function closePresenceModal() {
        if (!modalOverlay) return;
        modalOverlay.classList.add('hidden');
      }

      document.querySelectorAll('.presence-tab-btn, .presence-modal-tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
          activeTab = btn.getAttribute('data-presence-tab') || 'all';
          syncTabButtons();
          renderPresence(lastPresenceData);
        });
      });

      if (searchInput) searchInput.addEventListener('input', (e) => setQueryValue(e.target.value));
      if (modalSearchInput) modalSearchInput.addEventListener('input', (e) => setQueryValue(e.target.value));
      if (searchClear) searchClear.addEventListener('click', () => setQueryValue(''));
      if (modalSearchClear) modalSearchClear.addEventListener('click', () => setQueryValue(''));

      if (collapseBtn) {
        collapseBtn.addEventListener('click', () => {
          isCollapsed = !isCollapsed;
          if (widgetBody) widgetBody.classList.toggle('hidden', isCollapsed);
          if (widgetHeader) {
            widgetHeader.className = 'flex items-center justify-between gap-2 shrink-0';
          }
          collapseBtn.setAttribute('title', isCollapsed ? 'Tampilkan daftar online' : 'Sembunyikan daftar online');
          collapseBtn.setAttribute('aria-label', isCollapsed ? 'Tampilkan daftar online' : 'Sembunyikan daftar online');
          if (collapseIconUp) collapseIconUp.classList.toggle('hidden', isCollapsed);
          if (collapseIconDown) collapseIconDown.classList.toggle('hidden', !isCollapsed);
        });
      }

      if (expandBtn) expandBtn.addEventListener('click', openPresenceModal);
      if (seeAllBtn) seeAllBtn.addEventListener('click', openPresenceModal);
      if (modalCloseBtn) modalCloseBtn.addEventListener('click', closePresenceModal);
      if (modalOverlay) {
        modalOverlay.addEventListener('click', (e) => {
          if (e.target === modalOverlay) closePresenceModal();
        });
      }
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modalOverlay && !modalOverlay.classList.contains('hidden')) {
          closePresenceModal();
        }
      });

      if (refreshBtn) refreshBtn.addEventListener('click', fetchPresence);
      if (modalRefreshBtn) modalRefreshBtn.addEventListener('click', fetchPresence);

      syncTabButtons();
      fetchPresence();
      setInterval(fetchPresence, 5000);
      setInterval(() => {
        secLeft = secLeft <= 1 ? 5 : secLeft - 1;
        if (countdownEl) countdownEl.textContent = secLeft + 'd';
        if (modalCountdownEl) modalCountdownEl.textContent = secLeft + 'd';
      }, 1000);
    })();

    let currentLoginPortal = 'staff';

    function syncPortalBannerText() {
      const badgeEl = document.getElementById('portal-header-badge');
      const titleEl = document.getElementById('portal-header-title');
      if (currentLoginPortal === 'staff') {
        if (badgeEl) badgeEl.textContent = 'Akses Terproteksi · Staf & Admin';
        if (titleEl) titleEl.textContent = 'Portal Pengajar & Admin';
      } else {
        const matched = typeof resolveMatchedPortalAccount === 'function' ? resolveMatchedPortalAccount() : null;
        const requiresStuPw = Boolean(matched && matched.hasPassword);
        if (badgeEl) badgeEl.textContent = requiresStuPw ? 'Akses Terproteksi · Kata Sandi' : 'Masuk Langsung · Tanpa Sandi';
        if (titleEl) titleEl.textContent = 'Portal Peserta Didik';
      }
    }

    function switchLoginPortal(mode) {
      const isStaff = mode !== 'student';
      currentLoginPortal = isStaff ? 'staff' : 'student';
      const card = document.getElementById('portal-login-card');
      const topBanner = document.getElementById('portal-top-banner');
      const iconStaff = document.getElementById('portal-banner-icon-staff');
      const iconStudent = document.getElementById('portal-banner-icon-student');
      const tabStaff = document.getElementById('portal-tab-staff');
      const tabStaffSub = document.getElementById('portal-tab-staff-sub');
      const tabStudent = document.getElementById('portal-tab-student');
      const tabStudentSub = document.getElementById('portal-tab-student-sub');
      const panelStaff = document.getElementById('portal-panel-staff');
      const panelStudent = document.getElementById('portal-panel-student');

      if (card) {
        card.className = isStaff
          ? 'rounded-3xl overflow-hidden shadow-2xl shadow-slate-950/35 border border-white/30 bg-white/95 backdrop-blur-xl transition-shadow duration-200'
          : 'rounded-3xl overflow-hidden shadow-2xl shadow-teal-950/35 border border-white/30 bg-white/95 backdrop-blur-xl transition-shadow duration-200';
      }
      if (topBanner) {
        topBanner.className = isStaff
          ? 'relative px-5 py-4 sm:px-6 text-white overflow-hidden login-banner-staff transition-all duration-300'
          : 'relative px-5 py-4 sm:px-6 text-white overflow-hidden login-banner-student transition-all duration-300';
      }
      if (iconStaff) iconStaff.classList.toggle('hidden', !isStaff);
      if (iconStudent) iconStudent.classList.toggle('hidden', isStaff);
      if (tabStaff) {
        tabStaff.setAttribute('aria-selected', isStaff ? 'true' : 'false');
        tabStaff.className = isStaff
          ? 'login-tab-btn login-tab-btn-active flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl text-left cursor-pointer bg-gradient-to-r from-indigo-600 via-violet-600 to-blue-600 text-white shadow-md shadow-indigo-500/30'
          : 'login-tab-btn flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl text-left cursor-pointer text-slate-600 hover:text-indigo-700 hover:bg-indigo-50/80';
      }
      if (tabStaffSub) {
        tabStaffSub.className = isStaff
          ? 'block text-[10px] truncate text-indigo-100'
          : 'block text-[10px] truncate text-slate-400';
      }
      if (tabStudent) {
        tabStudent.setAttribute('aria-selected', isStaff ? 'false' : 'true');
        tabStudent.className = isStaff
          ? 'login-tab-btn flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl text-left cursor-pointer text-slate-600 hover:text-teal-700 hover:bg-teal-50/80'
          : 'login-tab-btn login-tab-btn-active flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl text-left cursor-pointer bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500 text-white shadow-md shadow-teal-500/30';
      }
      if (tabStudentSub) {
        tabStudentSub.className = isStaff
          ? 'block text-[10px] truncate text-slate-400'
          : 'block text-[10px] truncate text-emerald-100';
      }
      if (panelStaff) {
        panelStaff.classList.toggle('hidden', !isStaff);
      }
      if (panelStudent) {
        panelStudent.classList.toggle('hidden', isStaff);
      }
      syncPortalBannerText();
    }

    function fillStaff(u, p) {
      switchLoginPortal('staff');
      document.getElementById('staff-username').value = u;
      document.getElementById('staff-password').value = p;
      document.getElementById('staff-error').classList.add('hidden');
    }

    // Toggle Password Visibility
    const pwInput = document.getElementById('staff-password');
    const togglePwBtn = document.getElementById('toggle-password-btn');
    const eyeOpen = document.getElementById('eye-open-icon');
    const eyeClosed = document.getElementById('eye-closed-icon');
    togglePwBtn.addEventListener('click', () => {
      const showing = pwInput.type === 'text';
      pwInput.type = showing ? 'password' : 'text';
      togglePwBtn.setAttribute('aria-label', showing ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
      eyeOpen.classList.toggle('hidden', !showing);
      eyeClosed.classList.toggle('hidden', showing);
    });

    const loginUrlParams = new URLSearchParams(window.location.search);
    if (loginUrlParams.get('logged_out') === '1' || loginUrlParams.get('session_expired') === '1') {
      SKSD_HELPER.clearToken();
      window.history.replaceState({}, '', 'login.php');
    } else if (SKSD_HELPER.getToken()) {
      window.location.href = 'index.php?sksd_token=' + encodeURIComponent(SKSD_HELPER.getToken());
    }

    // Staff Login Submit
    document.getElementById('staff-login-form').addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const errEl = document.getElementById('staff-error');
      const btn = document.getElementById('staff-submit-btn');
      const label = document.getElementById('staff-submit-label');
      errEl.classList.add('hidden');
      btn.disabled = true;
      label.textContent = 'Memeriksa Akun...';
      try {
        const presenceSid = typeof SKSD_HELPER.getPresenceSessionId === 'function' ? SKSD_HELPER.getPresenceSessionId() : '';
        const res = await SKSD_HELPER.post('auth_login', {
          mode: 'staff',
          username: document.getElementById('staff-username').value.trim(),
          password: pwInput.value,
          sessionId: presenceSid,
        });
        if (res.token) {
          SKSD_HELPER.setToken(res.token);
          window.location.href = 'index.php?sksd_token=' + encodeURIComponent(res.token);
        } else {
          window.location.href = 'index.php';
        }
      } catch (err) {
        errEl.textContent = err.message || 'Username atau kata sandi salah.';
        errEl.classList.remove('hidden');
        btn.disabled = false;
        label.textContent = 'Masuk Pengajar & Admin';
      }
    });

    // Portal Peserta Didik
    const gradeSel = document.getElementById('stu-grade-level');
    const classSel = document.getElementById('stu-class-id');
    const stuSel = document.getElementById('stu-student-id');
    const studentBtnLabel = document.getElementById('student-login-label');

    function resolveMatchedPortalAccount() {
      if (selectedPortalAccountId) {
        const explicit = PORTAL_USERS.find((u) => u.id === selectedPortalAccountId);
        if (explicit) return explicit;
      }
      const sid = stuSel.value;
      if (sid) {
        const byStu = PORTAL_USERS.find((u) => u.studentId === sid);
        if (byStu) return byStu;
      }
      const cid = classSel.value;
      if (cid) {
        const byCls = PORTAL_USERS.find((u) => !u.studentId && u.classId === cid);
        if (byCls) return byCls;
      }
      return PORTAL_USERS.find((u) => !u.studentId && !u.classId) || null;
    }

    // Toggle Student Portal Password Visibility
    const stuPwInput = document.getElementById('stu-password');
    const toggleStuPwBtn = document.getElementById('toggle-stu-password-btn');
    const stuEyeOpen = document.getElementById('stu-eye-open-icon');
    const stuEyeClosed = document.getElementById('stu-eye-closed-icon');
    if (toggleStuPwBtn && stuPwInput) {
      toggleStuPwBtn.addEventListener('click', () => {
        const showing = stuPwInput.type === 'text';
        stuPwInput.type = showing ? 'password' : 'text';
        toggleStuPwBtn.setAttribute('aria-label', showing ? 'Lihat kata sandi' : 'Sembunyikan kata sandi');
        if (stuEyeOpen) stuEyeOpen.classList.toggle('hidden', !showing);
        if (stuEyeClosed) stuEyeClosed.classList.toggle('hidden', showing);
      });
    }
    if (stuPwInput) {
      stuPwInput.addEventListener('input', () => {
        document.getElementById('student-error')?.classList.add('hidden');
      });
    }

    function updatePortalSummary() {
      const matched = resolveMatchedPortalAccount();

      const requiresStuPw = Boolean(matched && matched.hasPassword);
      const portalBadgeEl = document.getElementById('portal-header-badge');
      const portalDescEl = document.getElementById('portal-header-desc');
      const portalPwWrap = document.getElementById('portal-password-wrap');
      const portalPwUserEl = document.getElementById('portal-password-username');
      if (currentLoginPortal === 'student' && portalBadgeEl) {
        portalBadgeEl.textContent = requiresStuPw
          ? 'Akses Terproteksi · Kata Sandi'
          : 'Masuk Langsung · Tanpa Sandi';
      }
      if (portalDescEl) {
        portalDescEl.textContent = requiresStuPw
          ? 'Pilih kelas atau nama peserta didik dan masukkan kata sandi akun siswa untuk membuka layanan kelas, rapor, dan ruang aspirasi.'
          : 'Masuk menggunakan akun siswa tanpa kata sandi untuk membuka layanan kelas, rapor, dan ruang aspirasi.';
      }
      if (portalPwWrap) {
        portalPwWrap.classList.toggle('hidden', !requiresStuPw);
      }
      if (stuPwInput) {
        stuPwInput.required = requiresStuPw;
        if (!requiresStuPw) stuPwInput.value = '';
      }
      if (portalPwUserEl) {
        portalPwUserEl.textContent = matched ? `Akun: ${matched.username}` : '';
      }

      const stu = STUDENTS.find((s) => s.id === stuSel.value);
      const cls = CLASSES.find((c) => c.id === classSel.value);
      const lockBox = document.getElementById('portal-lock-notice');
      const lockText = document.getElementById('portal-lock-notice-text');
      if (lockBox && lockText) {
        if (matched && matched.lockLoginSelection) {
          lockBox.classList.remove('hidden');
          if (stu) {
            lockText.innerHTML = `<strong>Mode Terkunci:</strong> Tingkat, Kelas (${escapeHtml(cls ? cls.name : 'terpilih')}), dan identitas ${escapeHtml(stu.name)} akan dikunci setelah masuk.`;
          } else if (cls) {
            lockText.innerHTML = `<strong>Mode Terkunci:</strong> Pilihan Tingkat dan Kelas ${escapeHtml(cls.name)} akan dikunci setelah masuk.`;
          } else {
            lockText.innerHTML = `<strong>Mode Terkunci:</strong> Pilihan kelas/siswa dari menu login akan dikunci setelah masuk.`;
          }
        } else {
          lockBox.classList.add('hidden');
        }
      }
      if (stu) {
        const firstName = stu.name.trim().split(/\s+/)[0];
        studentBtnLabel.textContent = `Masuk sebagai ${firstName}`;
      } else if (cls) {
        studentBtnLabel.textContent = `Masuk Portal ${cls.name}`;
      } else {
        studentBtnLabel.textContent = 'Masuk Portal Peserta Didik';
      }
    }

    function escapeHtml(str) {
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    function populateClasses(preferredClassId = '', preferredStudentId = '') {
      const gl = gradeSel.value;
      const filtered = (!gl || gl === 'ALL')
        ? CLASSES
        : CLASSES.filter((c) => (c.gradeLevel || 'Lainnya') === gl);

      classSel.innerHTML = filtered.length
        ? filtered.map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.name)} (${escapeHtml(c.gradeLevel)})</option>`).join('')
        : '<option value="">Belum ada kelas</option>';

      if (preferredClassId && filtered.some((c) => c.id === preferredClassId)) {
        classSel.value = preferredClassId;
      }
      populateStudents(preferredStudentId);
    }

    function populateStudents(preferredStudentId = '') {
      const cid = classSel.value;
      const list = STUDENTS
        .filter((s) => s.classId === cid && s.status === 'Aktif')
        .sort((a, b) => a.name.localeCompare(b.name));

      stuSel.innerHTML = list.length
        ? '<option value="">Masuk sebagai Kelas (atau pilih nama siswa)</option>' +
          list.map((s) => `<option value="${escapeHtml(s.id)}">${escapeHtml(s.name)} — NIS ${escapeHtml(s.nis)}</option>`).join('')
        : '<option value="">Belum ada siswa aktif di kelas ini</option>';

      if (preferredStudentId && list.some((s) => s.id === preferredStudentId)) {
        stuSel.value = preferredStudentId;
      }
      updatePortalSummary();
    }

    gradeSel.addEventListener('change', () => {
      selectedPortalAccountId = '';
      populateClasses();
    });

    classSel.addEventListener('change', () => {
      selectedPortalAccountId = '';
      populateStudents();
    });

    stuSel.addEventListener('change', () => {
      selectedPortalAccountId = '';
      updatePortalSummary();
    });

    populateClasses();

    document.getElementById('student-portal-form').addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const errEl = document.getElementById('student-error');
      const btn = document.getElementById('student-login-btn');
      errEl.classList.add('hidden');

      const matched = resolveMatchedPortalAccount();
      const selectedStuId = stuSel.value;
      const selectedClassId = classSel.value;
      const requiresStuPw = Boolean(matched && matched.hasPassword);
      const stuPwVal = stuPwInput ? stuPwInput.value : '';

      if (requiresStuPw && !stuPwVal) {
        errEl.textContent = 'Masukkan kata sandi Portal Peserta Didik.';
        errEl.classList.remove('hidden');
        if (stuPwInput) stuPwInput.focus();
        return;
      }

      if (!selectedClassId && !selectedStuId && !matched) {
        errEl.textContent = 'Belum ada kelas atau akun portal tersedia.';
        errEl.classList.remove('hidden');
        return;
      }

      const prevText = studentBtnLabel.textContent;
      btn.disabled = true;
      studentBtnLabel.textContent = 'Memasuki Portal...';
      try {
        const presenceSid = typeof SKSD_HELPER.getPresenceSessionId === 'function' ? SKSD_HELPER.getPresenceSessionId() : '';
        const res = await SKSD_HELPER.post('auth_login', {
          mode: 'student_portal',
          portalUserId: matched ? matched.id : '',
          password: stuPwVal,
          overrideClassId: selectedClassId,
          overrideStudentId: selectedStuId,
          sessionId: presenceSid,
        });
        if (res.token) {
          SKSD_HELPER.setToken(res.token);
          window.location.href = 'index.php?sksd_token=' + encodeURIComponent(res.token);
        } else {
          window.location.href = 'index.php';
        }
      } catch (err) {
        errEl.textContent = err.message || 'Gagal masuk ke Portal Peserta Didik.';
        errEl.classList.remove('hidden');
        btn.disabled = false;
        studentBtnLabel.textContent = prevText;
      }
    });
  </script>
</body>
</html>
