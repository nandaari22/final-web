<?php
declare(strict_types=1);

$kelasList = $cbtAdminData['kelas'] ?? [];
$kelasCount = count($kelasList);
$mapelList = $cbtAdminData['mapel'] ?? [];
$mapelCount = count($mapelList);
$siswaList = $cbtAdminData['siswa'] ?? [];
$siswaCount = count($siswaList);
$paketList = $cbtAdminData['paketsoal'] ?? [];
$paketCount = count($paketList);
$filesCount = count($cbtAdminData['files'] ?? []);
$tugasCount = count($cbtAdminData['tugas'] ?? []);
$ujianList = $cbtAdminData['ujian'] ?? [];
$activeExams = array_values(array_filter($ujianList, static fn(array $u): bool => ($u['XStatusUjian'] ?? '0') === '1'));
$pesertaList = $cbtAdminData['peserta'] ?? [];
$activePeserta = array_values(array_filter($pesertaList, static function (array $p): bool {
    return ($p['XStatusUjian'] ?? '') === '1'
        && cbtIsValidParticipant((string)($p['XNomerUjian'] ?? ''), (string)($p['XNamaSiswa'] ?? ''));
}));
$finishedPesertaCount = count(array_filter($pesertaList, static function (array $p): bool {
    return ($p['XStatusUjian'] ?? '') === '9'
        && cbtIsValidParticipant((string)($p['XNomerUjian'] ?? ''), (string)($p['XNamaSiswa'] ?? ''));
}));
$nilaiList = $cbtAdminData['nilai'] ?? [];
$nilaiCount = count($nilaiList);

$totalSoalBank = 0;
foreach ($paketList as $pk) {
    $totalSoalBank += (int)($pk['XJumSoal'] ?? ((int)($pk['XPilGanda'] ?? 0) + (int)($pk['XEsai'] ?? 0)));
}
$siswaWithNomer = count(array_filter($siswaList, static fn(array $s): bool => trim((string)($s['XNomerUjian'] ?? '')) !== ''));
$readinessPct = $siswaCount > 0 ? (int)round(($siswaWithNomer / $siswaCount) * 100) : 0;
$sesiTotal = count($activePeserta) + $finishedPesertaCount;
$finishedPct = $sesiTotal > 0 ? (int)round(($finishedPesertaCount / $sesiTotal) * 100) : 0;
$avgNilai = 0.0;
if ($nilaiCount > 0) {
    $sumNilai = 0.0;
    foreach ($nilaiList as $nl) {
        $sumNilai += (float)($nl['XTotalNilai'] ?? ($nl['XNilai'] ?? 0));
    }
    $avgNilai = round($sumNilai / $nilaiCount, 1);
}

$ringRadius = 38;
$ringCircumference = 2 * M_PI * $ringRadius;
$ringDashOffset = $ringCircumference - ($readinessPct / 100) * $ringCircumference;

$mapelByKode = [];
foreach ($mapelList as $mp) {
    $mapelByKode[(string)($mp['XKodeMapel'] ?? '')] = (string)($mp['XNamaMapel'] ?? '');
}

$tokenThemes = [
    [
        'card' => 'from-violet-50/90 via-white to-fuchsia-50/70 border-violet-200/85 hover:border-violet-300',
        'badge' => 'bg-violet-600 text-white',
        'code' => 'text-violet-700',
        'clock' => 'text-violet-500',
    ],
    [
        'card' => 'from-fuchsia-50/90 via-white to-pink-50/70 border-fuchsia-200/85 hover:border-fuchsia-300',
        'badge' => 'bg-fuchsia-600 text-white',
        'code' => 'text-fuchsia-700',
        'clock' => 'text-fuchsia-500',
    ],
    [
        'card' => 'from-orange-50/85 via-white to-amber-50/65 border-orange-200/85 hover:border-orange-300',
        'badge' => 'bg-orange-600 text-white',
        'code' => 'text-orange-700',
        'clock' => 'text-orange-500',
    ],
    [
        'card' => 'from-amber-50/90 via-white to-yellow-50/65 border-amber-200/85 hover:border-amber-300',
        'badge' => 'bg-amber-600 text-white',
        'code' => 'text-amber-700',
        'clock' => 'text-amber-500',
    ],
];

$canTab = static fn (string $menuKey): bool => !function_exists('isMenuAllowed') || isMenuAllowed($user ?? null, $menuKey);
$allowSiswa = $canTab('ujian-cbt-upl-siswa');
$allowSoal = $canTab('ujian-cbt-daftar-soal');
$allowTes = $canTab('ujian-cbt-daftar-tesbaru');
$allowPeserta = $canTab('ujian-cbt-daftar-peserta');
$allowHasil = $canTab('ujian-cbt-hasil-peserta');
$allowAnalisa = $canTab('ujian-cbt-analisa');

$kpiCards = [
    [
        'key' => 'siswa',
        'allowed' => $allowSiswa,
        'href' => 'index.php?menu=ujian-cbt-upl-siswa',
        'icon' => 'users',
        'anim' => 'cdx-icon-bob-1',
        'statWash' => 'cdx-stat-violet border-violet-200/80',
        'iconBg' => 'from-violet-600 to-purple-500',
        'val' => (string)$siswaCount,
        'label' => 'Daftar Peserta CBT',
        'sub' => $siswaWithNomer . ' punya no. ujian',
        'labelCls' => 'text-violet-700',
        'barTrack' => 'bg-violet-200/60',
        'barFill' => 'from-violet-600 via-purple-500 to-fuchsia-500',
        'barPct' => max(12, $readinessPct),
    ],
    [
        'key' => 'kelas',
        'allowed' => false,
        'href' => '',
        'icon' => 'building-2',
        'anim' => 'cdx-icon-bob-2',
        'statWash' => 'cdx-stat-fuchsia border-fuchsia-200/80',
        'iconBg' => 'from-fuchsia-600 to-pink-500',
        'val' => $kelasCount . '/' . $mapelCount,
        'label' => 'Kelas & Mapel',
        'sub' => $kelasCount . ' rombel · ' . $mapelCount . ' mapel',
        'labelCls' => 'text-fuchsia-700',
        'barTrack' => 'bg-fuchsia-200/60',
        'barFill' => 'from-fuchsia-600 via-pink-500 to-rose-400',
        'barPct' => ($kelasCount > 0 && $mapelCount > 0) ? 100 : 35,
    ],
    [
        'key' => 'soal',
        'allowed' => $allowSoal,
        'href' => 'index.php?menu=ujian-cbt-daftar-soal',
        'icon' => 'briefcase',
        'anim' => 'cdx-icon-bob-3',
        'statWash' => 'cdx-stat-orange border-orange-200/80',
        'iconBg' => 'from-orange-500 to-rose-500',
        'val' => (string)$paketCount,
        'label' => 'Paket Bank Soal',
        'sub' => $totalSoalBank . ' butir soal',
        'labelCls' => 'text-orange-700',
        'barTrack' => 'bg-orange-200/60',
        'barFill' => 'from-orange-500 via-amber-500 to-rose-500',
        'barPct' => $paketCount > 0 ? 100 : 20,
    ],
    [
        'key' => 'ujian',
        'allowed' => $allowTes,
        'href' => 'index.php?menu=ujian-cbt-daftar-tesbaru',
        'icon' => 'key-round',
        'anim' => 'cdx-icon-bob-4',
        'statWash' => 'cdx-stat-amber border-amber-200/80',
        'iconBg' => 'from-amber-500 to-orange-500',
        'val' => (string)count($activeExams),
        'label' => 'Ujian Aktif',
        'sub' => count($activePeserta) . ' mengerjakan',
        'labelCls' => 'text-amber-700',
        'barTrack' => 'bg-amber-200/60',
        'barFill' => 'from-amber-500 via-yellow-500 to-orange-500',
        'barPct' => count($activeExams) > 0 ? 100 : 18,
    ],
];

$quickCards = [];
if ($allowSoal) {
    $quickCards[] = [
        'href' => 'index.php?menu=ujian-cbt-daftar-soal',
        'icon' => 'book-open',
        'anim' => 'cdx-icon-bob-1',
        'borderCls' => 'border-slate-200/90 hover:border-violet-300',
        'iconBg' => 'from-violet-600 to-purple-500',
        'arrowCls' => 'text-violet-500',
        'title' => 'Kelola Bank Soal',
        'sub' => $paketCount . ' paket · ' . $totalSoalBank . ' soal',
    ];
}
if ($allowPeserta) {
    $quickCards[] = [
        'href' => 'index.php?menu=ujian-cbt-daftar-peserta',
        'icon' => 'users',
        'anim' => 'cdx-icon-bob-2',
        'borderCls' => 'border-slate-200/90 hover:border-fuchsia-300',
        'iconBg' => 'from-fuchsia-600 to-pink-500',
        'arrowCls' => 'text-fuchsia-500',
        'title' => 'Status & Reset Peserta',
        'sub' => count($pesertaList) . ' riwayat sesi',
    ];
}
if ($allowHasil) {
    $quickCards[] = [
        'href' => 'index.php?menu=ujian-cbt-hasil-peserta',
        'icon' => 'award',
        'anim' => 'cdx-icon-bob-3',
        'borderCls' => 'border-slate-200/90 hover:border-orange-300',
        'iconBg' => 'from-orange-500 to-rose-500',
        'arrowCls' => 'text-orange-500',
        'title' => 'Hasil & Daftar Nilai',
        'sub' => $nilaiCount . ' nilai tersimpan',
    ];
}
if ($allowAnalisa) {
    $quickCards[] = [
        'href' => 'index.php?menu=ujian-cbt-analisa',
        'icon' => 'bar-chart-3',
        'anim' => 'cdx-icon-bob-4',
        'borderCls' => 'border-slate-200/90 hover:border-amber-300',
        'iconBg' => 'from-amber-500 to-orange-500',
        'arrowCls' => 'text-amber-500',
        'title' => 'Analisa Butir Soal',
        'sub' => 'Tingkat kesukaran paket',
    ];
}
?>
<style>
  @keyframes cdxColorFlow {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }
  @keyframes cdxLineSlide {
    0% { background-position: 0% 50%; }
    100% { background-position: 240% 50%; }
  }
  @keyframes cdxWashDrift {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
  }
  @keyframes cdxIconFloat {
    0%, 100% { transform: translate3d(0, 0, 0) rotate(-2deg); }
    50% { transform: translate3d(0, -3px, 0) rotate(2deg); }
  }
  @keyframes cdxIconSway {
    0%, 100% { transform: rotate(-8deg); }
    50% { transform: rotate(8deg); }
  }
  @keyframes cdxIconPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.12); }
  }
  @keyframes cdxIconBob {
    0%, 100% { transform: translate3d(0, 0, 0); }
    50% { transform: translate3d(0, -2.5px, 0); }
  }
  @keyframes cdxIconSpinHover {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }
  @keyframes cdxBarGrow {
    from { transform: scaleX(0); }
    to { transform: scaleX(1); }
  }
  @keyframes cdxBtnSheen {
    0% { transform: translate3d(-160%, 0, 0) skewX(-20deg); }
    100% { transform: translate3d(280%, 0, 0) skewX(-20deg); }
  }
  @keyframes cdxSoftGlow {
    0%, 100% { box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06); }
    50% { box-shadow: 0 5px 14px -4px rgba(124, 58, 237, 0.36); }
  }
  @keyframes cdxFadeIn {
    from { opacity: 0; transform: translate3d(0, 6px, 0); }
    to { opacity: 1; transform: translate3d(0, 0, 0); }
  }
  @keyframes cdxStatSweep {
    0% { transform: translate3d(-135%, 0, 0) skewX(-18deg); opacity: 0; }
    18% { opacity: 0.72; }
    56% { opacity: 0.35; }
    74%, 100% { transform: translate3d(265%, 0, 0) skewX(-18deg); opacity: 0; }
  }
  .cdx-fade { animation: cdxFadeIn 0.32s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .cdx-fade-1 { animation-delay: 0.04s; }
  .cdx-fade-2 { animation-delay: 0.08s; }
  .cdx-fade-3 { animation-delay: 0.12s; }
  .cdx-fade-4 { animation-delay: 0.16s; }
  .cdx-accent-line {
    background: linear-gradient(90deg, #7c3aed, #d946ef, #f97316, #eab308, #7c3aed);
    background-size: 240% 100%;
    animation: cdxLineSlide 8s linear infinite;
  }
  .cdx-accent-line-alt {
    background: linear-gradient(90deg, #f97316, #d946ef, #7c3aed, #eab308, #f97316);
    background-size: 240% 100%;
    animation: cdxLineSlide 9s linear infinite;
  }
  .cdx-surface-tint {
    background: linear-gradient(112deg, #ffffff 0%, #f5f3ff 36%, #fdf4ff 68%, #fff7ed 100%);
    background-size: 220% 220%;
    animation: cdxWashDrift 12s ease-in-out infinite;
  }
  .cdx-title-flow {
    background: linear-gradient(90deg, #6d28d9, #a21caf, #c2410c, #b45309, #6d28d9);
    background-size: 240% auto;
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    animation: cdxColorFlow 9s ease-in-out infinite;
  }
  .cdx-icon-float { animation: cdxIconFloat 3.4s ease-in-out infinite; }
  .cdx-icon-sway { animation: cdxIconSway 2.8s ease-in-out infinite; }
  .cdx-icon-pulse { animation: cdxIconPulse 2.3s ease-in-out infinite; }
  .cdx-icon-bob-1 { animation: cdxIconBob 2.9s ease-in-out infinite; }
  .cdx-icon-bob-2 { animation: cdxIconBob 2.9s ease-in-out 0.45s infinite; }
  .cdx-icon-bob-3 { animation: cdxIconBob 2.9s ease-in-out 0.9s infinite; }
  .cdx-icon-bob-4 { animation: cdxIconBob 2.9s ease-in-out 1.35s infinite; }
  .cdx-stat-card {
    position: relative;
    overflow: hidden;
    background-size: 220% 220%;
    transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s ease, border-color 0.2s ease;
  }
  .cdx-stat-card::after {
    content: '';
    position: absolute;
    inset: 0;
    width: 40%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.58), transparent);
    pointer-events: none;
    animation: cdxStatSweep 6.4s ease-in-out infinite;
  }
  .cdx-stat-card:hover, .cdx-stat-card:focus-visible {
    transform: translate3d(0, -2.5px, 0);
    box-shadow: 0 10px 20px -12px rgba(109, 40, 217, 0.3);
  }
  .cdx-stat-card:active { transform: translate3d(0, 0, 0) scale(0.97); }
  .cdx-stat-card:hover .cdx-touch-icon, .cdx-stat-card:focus-visible .cdx-touch-icon { transform: scale(1.1) rotate(-5deg); }
  .cdx-touch-icon { transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1); }
  .cdx-stat-violet { background-image: linear-gradient(125deg, #f5f3ff 0%, #ede9fe 44%, #ffffff 74%, #fae8ff 100%); animation: cdxWashDrift 7.5s ease-in-out infinite; }
  .cdx-stat-fuchsia { background-image: linear-gradient(125deg, #fdf4ff 0%, #fae8ff 44%, #ffffff 74%, #fce7f3 100%); animation: cdxWashDrift 8s ease-in-out 0.8s infinite; }
  .cdx-stat-orange { background-image: linear-gradient(125deg, #fff7ed 0%, #ffedd5 44%, #ffffff 74%, #fee2e2 100%); animation: cdxWashDrift 7.8s ease-in-out 1.6s infinite; }
  .cdx-stat-amber { background-image: linear-gradient(125deg, #fefce8 0%, #fef3c7 44%, #ffffff 74%, #ffedd5 100%); animation: cdxWashDrift 8.2s ease-in-out 2.2s infinite; }
  .cdx-stat-card.cdx-stat-fuchsia::after { animation-delay: 1.1s; }
  .cdx-stat-card.cdx-stat-orange::after { animation-delay: 2.2s; }
  .cdx-stat-card.cdx-stat-amber::after { animation-delay: 3.3s; }
  .cdx-touch {
    position: relative;
    overflow: hidden;
    transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
  }
  .cdx-touch::after {
    content: '';
    position: absolute;
    inset: 0;
    width: 38%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.5), transparent);
    transform: translate3d(-160%, 0, 0) skewX(-20deg);
    pointer-events: none;
  }
  .cdx-touch:hover, .cdx-touch:focus-visible { transform: translate3d(0, -2px, 0); box-shadow: 0 8px 18px -12px rgba(109, 40, 217, 0.26); }
  .cdx-touch:hover::after, .cdx-touch:focus-visible::after { animation: cdxBtnSheen 0.72s cubic-bezier(0.16, 1, 0.3, 1); }
  .cdx-touch:active { transform: translate3d(0, 0, 0) scale(0.975); }
  .cdx-touch:hover .cdx-touch-icon, .cdx-touch:focus-visible .cdx-touch-icon { transform: scale(1.1) rotate(-5deg); }
  .cdx-touch:hover .cdx-hover-shift, .cdx-touch:focus-visible .cdx-hover-shift { transform: translate3d(3px, 0, 0); }
  .cdx-bar {
    transform-origin: left center;
    background-size: 220% 100%;
    animation: cdxBarGrow 0.6s cubic-bezier(0.22, 1, 0.36, 1) both, cdxLineSlide 5.2s linear 0.6s infinite;
  }
  .cdx-btn-action {
    position: relative;
    overflow: hidden;
    background-image: linear-gradient(95deg, #7c3aed 0%, #c026d3 52%, #ea580c 100%);
    background-size: 220% 100%;
    animation: cdxColorFlow 5.6s ease-in-out infinite, cdxSoftGlow 3.6s ease-in-out infinite;
    transition: transform 0.16s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s ease, filter 0.18s ease;
  }
  .cdx-btn-action::after {
    content: '';
    position: absolute;
    inset: 0;
    width: 38%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.36), transparent);
    transform: translate3d(-160%, 0, 0) skewX(-20deg);
    pointer-events: none;
  }
  .cdx-btn-action:hover:not(:disabled) { transform: translate3d(0, -1.5px, 0); filter: brightness(1.05); box-shadow: 0 8px 18px -8px rgba(192, 38, 211, 0.44); }
  .cdx-btn-action:hover:not(:disabled)::after { animation: cdxBtnSheen 0.72s cubic-bezier(0.16, 1, 0.3, 1); }
  .cdx-btn-action:active:not(:disabled) { transform: translate3d(0, 0, 0) scale(0.96); }
  .cdx-btn-soft { transition: transform 0.16s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease; }
  .cdx-btn-soft:hover:not(:disabled) { transform: translate3d(0, -1px, 0); box-shadow: 0 5px 12px -8px rgba(109, 40, 217, 0.26); }
  .cdx-btn-soft:active:not(:disabled) { transform: translate3d(0, 0, 0) scale(0.96); }
  .cdx-btn-soft:hover .cdx-spin-hover { animation: cdxIconSpinHover 0.65s cubic-bezier(0.16, 1, 0.3, 1); }
  .cdx-hover-shift { transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1); }
  .cdx-btn-soft:hover .cdx-hover-shift, .cdx-btn-action:hover .cdx-hover-shift { transform: translate3d(3px, 0, 0); }
  @media (prefers-reduced-motion: reduce) {
    .cdx-fade, .cdx-accent-line, .cdx-accent-line-alt, .cdx-surface-tint, .cdx-title-flow,
    .cdx-icon-float, .cdx-icon-sway, .cdx-icon-pulse, .cdx-icon-bob-1, .cdx-icon-bob-2,
    .cdx-icon-bob-3, .cdx-icon-bob-4, .cdx-stat-violet, .cdx-stat-fuchsia, .cdx-stat-orange,
    .cdx-stat-amber, .cdx-stat-card::after, .cdx-touch:hover::after, .cdx-touch:focus-visible::after,
    .cdx-bar, .cdx-btn-action, .cdx-btn-action:hover::after, .cdx-btn-soft:hover .cdx-spin-hover { animation: none !important; }
    .cdx-stat-card, .cdx-touch, .cdx-touch-icon, .cdx-hover-shift, .cdx-btn-action, .cdx-btn-soft { transition: none !important; }
    .cdx-stat-card:hover, .cdx-stat-card:focus-visible, .cdx-stat-card:active, .cdx-stat-card:hover .cdx-touch-icon,
    .cdx-touch:hover, .cdx-touch:focus-visible, .cdx-touch:active, .cdx-touch:hover .cdx-touch-icon, .cdx-touch:hover .cdx-hover-shift,
    .cdx-btn-action:hover:not(:disabled), .cdx-btn-action:active:not(:disabled), .cdx-btn-soft:hover:not(:disabled),
    .cdx-btn-soft:active:not(:disabled), .cdx-btn-soft:hover .cdx-hover-shift, .cdx-btn-action:hover .cdx-hover-shift { transform: none !important; }
    .cdx-title-flow { color: #6d28d9 !important; background: none !important; -webkit-background-clip: border-box !important; background-clip: border-box !important; }
  }
</style>

<div class="space-y-3.5">
  <!-- Clean Simple Header Card -->
  <div class="cdx-fade bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
    <div aria-hidden="true" class="cdx-accent-line h-[3px] w-full"></div>
    <div class="cdx-surface-tint px-4 py-3.5 md:px-5 md:py-4 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0 max-w-2xl">
        <span class="cdx-icon-float w-10 h-10 rounded-xl bg-gradient-to-br from-violet-600 via-fuchsia-500 to-orange-500 text-white shadow-xs flex items-center justify-center shrink-0">
          <i data-lucide="home" class="w-4.5 h-4.5 cdx-icon-sway"></i>
        </span>
        <div class="min-w-0">
          <h3 class="cdx-title-flow text-lg md:text-xl font-bold tracking-tight truncate">Pusat Kendali Ujian CBT</h3>
          <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11.5px] text-slate-600 mt-0.5">
            <span class="font-semibold text-slate-700 truncate max-w-[200px]"><?= e($cbtKopCtx['schoolName']) ?></span>
            <span aria-hidden="true" class="text-slate-300">&middot;</span>
            <span class="tabular-nums">TA <?= e($cbtKopCtx['academicYear']) ?></span>
            <span aria-hidden="true" class="text-slate-300">&middot;</span>
            <span class="font-mono tabular-nums font-medium text-fuchsia-700"><?= count($activeExams) ?> aktif</span>
            <span aria-hidden="true" class="text-slate-300">&middot;</span>
            <span class="font-mono tabular-nums"><?= count($activePeserta) ?> mengerjakan</span>
          </div>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <!-- Compact Readiness Ring -->
        <div class="hidden sm:flex items-center gap-2 bg-white/85 border border-slate-200/80 rounded-xl px-2.5 py-1.5">
          <div class="relative w-9 h-9 shrink-0">
            <svg class="w-full h-full -rotate-90" viewBox="0 0 92 92">
              <defs>
                <linearGradient id="cdxRingGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                  <stop offset="0%" stop-color="#7c3aed" />
                  <stop offset="55%" stop-color="#d946ef" />
                  <stop offset="100%" stop-color="#f97316" />
                </linearGradient>
              </defs>
              <circle cx="46" cy="46" r="<?= $ringRadius ?>" fill="none" stroke="rgba(148,163,184,0.22)" stroke-width="9" />
              <circle
                cx="46"
                cy="46"
                r="<?= $ringRadius ?>"
                fill="none"
                stroke="url(#cdxRingGrad)"
                stroke-width="9"
                stroke-linecap="round"
                stroke-dasharray="<?= number_format($ringCircumference, 2, '.', '') ?>"
                stroke-dashoffset="<?= number_format($ringDashOffset, 2, '.', '') ?>"
                class="transition-all duration-700 ease-out"
              />
            </svg>
            <div class="absolute inset-0 flex items-center justify-center">
              <span class="text-[10px] font-bold font-mono tabular-nums text-slate-800"><?= $readinessPct ?>%</span>
            </div>
          </div>
          <div class="text-[10.5px] leading-tight">
            <div class="font-bold text-slate-700">Kesiapan</div>
            <div class="font-mono tabular-nums text-violet-700 font-semibold"><?= $siswaWithNomer ?>/<?= $siswaCount ?></div>
          </div>
        </div>

        <button type="button" id="cbtDashSyncBtn" class="cdx-btn-soft inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-violet-700 bg-white hover:bg-violet-50 border border-slate-200 hover:border-violet-300 rounded-xl whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60">
          <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-violet-600 cdx-spin-hover"></i><span>Sinkron Data</span>
        </button>
        <?php if ($allowTes): ?>
          <a href="index.php?menu=ujian-cbt-daftar-tesbaru" class="cdx-btn-action inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white rounded-xl whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="plus" class="w-3.5 h-3.5 cdx-icon-pulse"></i><span>Buat Jadwal Tes</span>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Single-Row Aligned Statistics Strip (Animasi Layar Warna + Animasi Sentuh) -->
  <div class="overflow-x-auto pb-0.5 cdx-fade cdx-fade-1">
    <div class="grid grid-cols-4 gap-2.5 min-w-[600px] sm:min-w-0">
      <?php foreach ($kpiCards as $k): ?>
        <?php $inner = '
          <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
              <div class="text-[11px] font-semibold truncate ' . e($k['labelCls']) . '">' . e($k['label']) . '</div>
              <div class="text-lg sm:text-xl font-bold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">' . e($k['val']) . '</div>
              <div class="text-[10.5px] text-slate-500 truncate mt-0.5 tabular-nums">' . e($k['sub']) . '</div>
            </div>
            <span class="cdx-touch-icon w-8 h-8 rounded-lg bg-gradient-to-br ' . e($k['iconBg']) . ' text-white shadow-xs flex items-center justify-center shrink-0">
              <span class="' . e($k['anim']) . ' inline-flex"><i data-lucide="' . e($k['icon']) . '" class="w-4 h-4"></i></span>
            </span>
          </div>
          <div class="mt-2 h-1 w-full rounded-full ' . e($k['barTrack']) . ' overflow-hidden">
            <div class="cdx-bar h-full rounded-full bg-gradient-to-r ' . e($k['barFill']) . '" style="width:' . (int)$k['barPct'] . '%"></div>
          </div>'; ?>
        <?php if ($k['allowed']): ?>
          <a href="<?= e($k['href']) ?>" class="cdx-stat-card <?= e($k['statWash']) ?> block w-full text-left px-3.5 py-2.5 rounded-2xl border shadow-2xs cursor-pointer"><?= $inner ?></a>
        <?php else: ?>
          <div class="cdx-stat-card <?= e($k['statWash']) ?> block w-full text-left px-3.5 py-2.5 rounded-2xl border shadow-2xs"><?= $inner ?></div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Mid Row: Active Tokens + Execution Summary -->
  <div class="grid grid-cols-1 xl:grid-cols-12 gap-3.5 items-stretch cdx-fade cdx-fade-2">
    <!-- Left: Token Ujian Aktif -->
    <div class="xl:col-span-7 bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs flex flex-col">
      <div aria-hidden="true" class="cdx-accent-line h-[2px] w-full"></div>
      <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
          <span class="cdx-icon-bob-1 w-7 h-7 rounded-lg bg-violet-50 text-violet-600 border border-violet-100 flex items-center justify-center shrink-0">
            <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
          </span>
          <div>
            <h3 class="text-xs font-bold text-slate-900">Token Ujian Aktif</h3>
            <p class="text-[11px] text-slate-500">Salin token saat sesi ujian dimulai.</p>
          </div>
        </div>
        <?php if ($allowTes): ?>
          <a href="index.php?menu=ujian-cbt-daftar-tesbaru" class="cdx-btn-soft text-[11.5px] font-semibold text-violet-700 hover:text-violet-900 bg-white hover:bg-violet-50 border border-slate-200 hover:border-violet-200 px-2.5 py-1 rounded-lg inline-flex items-center gap-1 cursor-pointer whitespace-nowrap shrink-0">
            Kelola Jadwal <i data-lucide="arrow-right" class="w-3 h-3 cdx-hover-shift"></i>
          </a>
        <?php endif; ?>
      </div>

      <div class="p-3.5 flex-1">
        <?php if (count($activeExams) === 0): ?>
          <div class="h-full flex flex-col items-center justify-center bg-slate-50/60 rounded-xl px-4 py-7 text-center border border-slate-100">
            <span class="cdx-icon-bob-2 w-10 h-10 rounded-xl bg-violet-50 text-violet-600 border border-violet-100 flex items-center justify-center mb-2.5">
              <i data-lucide="clock" class="w-4.5 h-4.5"></i>
            </span>
            <p class="text-xs font-bold text-slate-800">Belum ada jadwal ujian yang aktif.</p>
            <p class="text-[11px] text-slate-500 mt-0.5 max-w-xs">Buat jadwal baru untuk menghasilkan token ujian otomatis.</p>
            <?php if ($allowTes): ?>
              <a href="index.php?menu=ujian-cbt-daftar-tesbaru" class="cdx-btn-action inline-flex items-center gap-1.5 text-white text-xs font-semibold px-3.5 py-1.5 rounded-xl mt-3 whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i> Buat Jadwal Ujian
              </a>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="space-y-2">
            <?php foreach ($activeExams as $idx => $u):
              $mpCode = (string)($u['XKodeMapel'] ?? '');
              $mapelName = $mapelByKode[$mpCode] ?? $mpCode;
              $theme = $tokenThemes[$idx % count($tokenThemes)];
              $cleanToken = trim((string)($u['XTokenUjian'] ?? ''));
              $startDate = (string)($u['XTglUjian'] ?? '');
              $endDate = trim((string)($u['XTglSelesai'] ?? '')) ?: $startDate;
            ?>
              <div class="cdx-touch px-3.5 py-2.5 bg-gradient-to-r <?= $theme['card'] ?> rounded-xl border flex flex-wrap items-center justify-between gap-2.5">
                <div class="min-w-0">
                  <div class="font-bold text-xs text-slate-900 flex items-center gap-1.5">
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold <?= $theme['badge'] ?>"><?= e((string)($u['XKodeUjian'] ?? '')) ?></span>
                    <span class="truncate"><?= e($mapelName) ?></span>
                  </div>
                  <div class="text-[11px] text-slate-600 mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                    <span class="font-mono font-semibold <?= $theme['code'] ?>"><?= e((string)($u['XKodeSoal'] ?? '')) ?></span>
                    <span aria-hidden="true">&middot;</span>
                    <span>Kelas <?= e(cbtFormatTargetKelas($u['XKodeKelas'] ?? 'ALL', $kelasList)) ?></span>
                    <span aria-hidden="true">&middot;</span>
                    <span class="tabular-nums text-slate-700"><?= e(cbtFormatDateIdShort($startDate)) ?> <?= e(cbtToTimeInputVal($u['XJamUjian'] ?? '', '07:00')) ?> &ndash; <?= e(cbtFormatDateIdShort($endDate)) ?> <?= e(cbtToTimeInputVal($u['XBatasMasuk'] ?? '', '23:59')) ?></span>
                    <span aria-hidden="true">&middot;</span>
                    <span class="inline-flex items-center gap-1 tabular-nums text-slate-700"><i data-lucide="clock" class="w-3 h-3 <?= $theme['clock'] ?>"></i> <?= e((string)($u['XLamaUjian'] ?? '-')) ?></span>
                  </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                  <div class="bg-white border border-violet-200 text-violet-900 font-mono font-extrabold text-sm px-3 py-1 rounded-lg tracking-widest tabular-nums"><?= e($cleanToken) ?></div>
                  <button type="button" data-copy-token="<?= e($cleanToken) ?>" class="cdx-btn-soft inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border bg-white hover:bg-violet-50 border-violet-200 text-violet-800 whitespace-nowrap shrink-0 cursor-pointer" title="Salin token ujian">
                    <i data-lucide="copy" class="w-3 h-3"></i><span>Salin</span>
                  </button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right: Ringkasan Pelaksanaan -->
    <div class="xl:col-span-5 bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs flex flex-col justify-between">
      <div>
        <div aria-hidden="true" class="cdx-accent-line-alt h-[2px] w-full"></div>
        <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/50 flex items-center gap-2">
          <span class="cdx-icon-bob-3 w-7 h-7 rounded-lg bg-fuchsia-50 text-fuchsia-600 border border-fuchsia-100 flex items-center justify-center shrink-0">
            <i data-lucide="activity" class="w-3.5 h-3.5"></i>
          </span>
          <div>
            <h3 class="text-xs font-bold text-slate-900">Ringkasan Pelaksanaan</h3>
            <p class="text-[11px] text-slate-500">Progres kesiapan &amp; capaian nilai.</p>
          </div>
        </div>
      </div>

      <div class="p-4 space-y-3.5 flex-1 flex flex-col justify-center">
        <div class="space-y-1">
          <div class="flex items-center justify-between text-[11.5px]">
            <span class="font-semibold text-slate-700">Kesiapan Nomor Ujian</span>
            <span class="font-mono font-bold text-violet-700 tabular-nums"><?= $siswaWithNomer ?>/<?= $siswaCount ?> (<?= $readinessPct ?>%)</span>
          </div>
          <div class="h-2 w-full rounded-full bg-violet-100 overflow-hidden">
            <div class="cdx-bar h-full rounded-full bg-gradient-to-r from-violet-600 via-purple-400 to-fuchsia-500" style="width:<?= $readinessPct ?>%"></div>
          </div>
        </div>

        <div class="space-y-1">
          <div class="flex items-center justify-between text-[11.5px]">
            <span class="font-semibold text-slate-700">Penyelesaian Sesi Ujian</span>
            <span class="font-mono font-bold text-fuchsia-700 tabular-nums"><?= $finishedPesertaCount ?> selesai &middot; <?= count($activePeserta) ?> aktif</span>
          </div>
          <div class="h-2 w-full rounded-full bg-fuchsia-100 overflow-hidden">
            <div class="cdx-bar h-full rounded-full bg-gradient-to-r from-fuchsia-600 via-pink-400 to-orange-500" style="width:<?= $sesiTotal > 0 ? max(8, $finishedPct) : 0 ?>%"></div>
          </div>
        </div>

        <div class="space-y-1">
          <div class="flex items-center justify-between text-[11.5px]">
            <span class="font-semibold text-slate-700">Rata-rata Nilai Tersimpan</span>
            <span class="font-mono font-bold text-orange-700 tabular-nums"><?= $avgNilai ?> (<?= $nilaiCount ?> nilai)</span>
          </div>
          <div class="h-2 w-full rounded-full bg-orange-100 overflow-hidden">
            <div class="cdx-bar h-full rounded-full bg-gradient-to-r from-orange-500 via-amber-400 to-yellow-500" style="width:<?= min(100, max(0, $avgNilai)) ?>%"></div>
          </div>
        </div>
      </div>

      <div class="px-4 py-2.5 bg-slate-50/50 border-t border-slate-100 flex items-center justify-between gap-2">
        <span class="text-[11px] text-slate-500 tabular-nums"><?= $filesCount ?> media &middot; <?= $tugasCount ?> nilai tugas</span>
        <?php if ($allowHasil): ?>
          <a href="index.php?menu=ujian-cbt-hasil-peserta" class="cdx-btn-soft inline-flex items-center gap-1 text-[11.5px] font-semibold text-fuchsia-700 hover:text-fuchsia-900 px-2 py-0.5 rounded-md hover:bg-fuchsia-50 whitespace-nowrap shrink-0 cursor-pointer">
            Buka Rekap Nilai <i data-lucide="arrow-right" class="w-3 h-3 cdx-hover-shift"></i>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Active Participants Table -->
  <div class="cdx-fade cdx-fade-3 bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
    <div aria-hidden="true" class="cdx-accent-line h-[2px] w-full"></div>
    <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <span class="cdx-icon-bob-2 w-7 h-7 rounded-lg bg-orange-50 text-orange-600 border border-orange-100 flex items-center justify-center shrink-0">
          <i data-lucide="users" class="w-3.5 h-3.5"></i>
        </span>
        <div>
          <h3 class="text-xs font-bold text-slate-900">Peserta Sedang Mengerjakan Ujian</h3>
          <p class="text-[11px] text-slate-500">Daftar real-time peserta aktif.</p>
        </div>
      </div>
      <div class="flex items-center gap-2">
        <?php if (count($activePeserta) > 0): ?>
          <button type="button" id="cbtDashClearBtn" class="cdx-btn-soft text-[11.5px] font-semibold text-rose-600 hover:text-rose-700 bg-white hover:bg-rose-50 border border-rose-200 px-2.5 py-1 rounded-lg cursor-pointer whitespace-nowrap shrink-0">Kosongkan Sesi</button>
        <?php endif; ?>
        <?php if ($allowPeserta): ?>
          <a href="index.php?menu=ujian-cbt-daftar-peserta" class="cdx-btn-soft text-[11.5px] font-semibold text-orange-700 hover:text-orange-900 bg-white hover:bg-orange-50 border border-slate-200 hover:border-orange-200 px-2.5 py-1 rounded-lg inline-flex items-center gap-1 cursor-pointer whitespace-nowrap shrink-0">
            Buka Status Peserta <i data-lucide="arrow-right" class="w-3 h-3 cdx-hover-shift"></i>
          </a>
        <?php endif; ?>
      </div>
    </div>

    <?php if (count($activePeserta) === 0): ?>
      <div class="px-4 py-7 text-center text-xs text-slate-500">Belum ada peserta yang berstatus aktif mengerjakan ujian saat ini.</div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
          <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
            <tr>
              <th class="px-4 py-2.5">No. Ujian</th>
              <th class="px-4 py-2.5">Nama Peserta</th>
              <th class="px-4 py-2.5">Kelas</th>
              <th class="px-4 py-2.5">Token / Soal</th>
              <th class="px-4 py-2.5 text-right">Progres</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach (array_slice($activePeserta, 0, 5) as $p):
              $answered = (int)($p['terjawab'] ?? 0);
              $totalQ = max(1, (int)($p['XJumSoal'] ?? 1));
              $pct = min(100, (int)round(($answered / $totalQ) * 100));
            ?>
              <tr class="hover:bg-violet-50/50 transition-colors">
                <td class="px-4 py-2.5 font-mono font-semibold text-violet-700 tabular-nums"><?= e((string)($p['XNomerUjian'] ?? '')) ?></td>
                <td class="px-4 py-2.5 font-semibold text-slate-800"><?= e((string)($p['XNamaSiswa'] ?? '')) ?></td>
                <td class="px-4 py-2.5 text-slate-600"><?= e((string)($p['XKodeKelas'] ?? '')) ?></td>
                <td class="px-4 py-2.5 font-mono text-slate-600"><?= e((string)($p['XTokenUjian'] ?? '')) ?> (<?= e((string)($p['XKodeSoal'] ?? '')) ?>)</td>
                <td class="px-4 py-2.5 text-right">
                  <div class="inline-flex items-center justify-end gap-2">
                    <div class="w-20 h-1.5 rounded-full bg-fuchsia-100 overflow-hidden hidden sm:block">
                      <div class="cdx-bar h-full rounded-full bg-gradient-to-r from-violet-600 to-fuchsia-500" style="width:<?= $pct ?>%"></div>
                    </div>
                    <span class="font-mono font-bold text-fuchsia-700 tabular-nums"><?= $answered ?>/<?= e((string)($p['XJumSoal'] ?? 0)) ?></span>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- Quick Navigation Dock (Touch Animated) -->
  <?php if (count($quickCards) > 0): ?>
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-2.5 cdx-fade cdx-fade-4">
      <?php foreach ($quickCards as $q): ?>
        <a href="<?= e($q['href']) ?>" class="cdx-touch text-left px-3.5 py-3 rounded-2xl bg-white border shadow-2xs cursor-pointer block <?= e($q['borderCls']) ?>">
          <div class="flex items-center justify-between gap-2">
            <span class="cdx-touch-icon w-8 h-8 rounded-lg bg-gradient-to-br <?= e($q['iconBg']) ?> text-white shadow-xs flex items-center justify-center shrink-0">
              <span class="<?= e($q['anim']) ?> inline-flex"><i data-lucide="<?= e($q['icon']) ?>" class="w-4 h-4"></i></span>
            </span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5 cdx-hover-shift <?= e($q['arrowCls']) ?>"></i>
          </div>
          <div class="text-xs font-bold text-slate-800 mt-2 truncate"><?= e($q['title']) ?></div>
          <div class="text-[11px] text-slate-500 mt-0.5 tabular-nums truncate"><?= e($q['sub']) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
(function () {
  const C = window.CBT_APP;
  const activeCount = <?= count($activePeserta) ?>;

  const dashSyncBtn = document.getElementById('cbtDashSyncBtn');
  if (dashSyncBtn) {
    dashSyncBtn.onclick = async function () {
      dashSyncBtn.disabled = true;
      dashSyncBtn.innerHTML = '<i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-violet-600 animate-spin"></i><span>Menyinkronkan...</span>';
      C.refreshIcons();
      try {
        const res = await C.cbtApi('sync_master', { method: 'POST' });
        const counts = (res && res.counts) || {};
        const simPart = ((counts.simKelas || 0) > 0 || (counts.simSiswa || 0) > 0)
          ? ', termasuk ' + (counts.simKelas || 0) + ' kelas simulasi & ' + (counts.simSiswa || 0) + ' siswa simulasi'
          : '';
        C.cbtReloadWithFlash('Data tersinkron (' + (counts.kelas ?? 0) + ' kelas, ' + (counts.mapel ?? 0) + ' mapel, ' + (counts.siswa ?? 0) + ' siswa' + simPart + ').');
      } catch (err) {
        C.cbtFlash((err && err.message) ? err.message : 'Gagal menyinkronkan data CBT.', 'error');
        dashSyncBtn.disabled = false;
        dashSyncBtn.innerHTML = '<i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-violet-600 cdx-spin-hover"></i><span>Sinkron Data</span>';
        C.refreshIcons();
      }
    };
  }

  document.querySelectorAll('[data-copy-token]').forEach(function (btn) {
    btn.onclick = async function () {
      const tok = btn.getAttribute('data-copy-token') || '';
      if (!tok) return;
      try { await C.copyText(tok); } catch (_) {}
      C.cbtFlash('Token ' + tok + ' berhasil disalin.');
      btn.className = 'cdx-btn-soft inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border bg-fuchsia-600 border-fuchsia-600 text-white whitespace-nowrap shrink-0 cursor-pointer';
      btn.innerHTML = '<i data-lucide="check" class="w-3 h-3"></i><span>Tersalin</span>';
      C.refreshIcons();
      setTimeout(function () {
        if (document.body.contains(btn)) {
          btn.className = 'cdx-btn-soft inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border bg-white hover:bg-violet-50 border-violet-200 text-violet-800 whitespace-nowrap shrink-0 cursor-pointer';
          btn.innerHTML = '<i data-lucide="copy" class="w-3 h-3"></i><span>Salin</span>';
          C.refreshIcons();
        }
      }, 1800);
    };
  });

  const dashClear = document.getElementById('cbtDashClearBtn');
  if (dashClear) {
    dashClear.onclick = function () {
      C.cbtShowConfirmModal({
        title: 'Kosongkan Sesi Peserta',
        itemName: activeCount + ' sesi peserta aktif',
        message: 'Apakah Anda yakin ingin mengosongkan seluruh sesi peserta ujian yang sedang berjalan?',
        warningText: 'Seluruh status pengerjaan peserta saat ini akan direset dan peserta harus masuk kembali jika ujian masih dibuka.',
        confirmLabel: 'Ya, Kosongkan',
        onConfirm: async function () {
          await C.cbtApi('clear_peserta', { method: 'POST' });
          C.cbtReloadWithFlash('Seluruh sesi peserta aktif berhasil dikosongkan.');
        }
      });
    };
  }
})();
</script>
