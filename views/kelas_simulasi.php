<?php
declare(strict_types=1);

$simClasses = is_array($state['simClasses'] ?? null) ? $state['simClasses'] : [];
$simStudents = is_array($state['simStudents'] ?? null) ? $state['simStudents'] : [];
$realClasses = is_array($state['classes'] ?? null) ? $state['classes'] : [];
$realStudents = is_array($state['students'] ?? null) ? $state['students'] : [];
$activeAy = (string)($state['activeAcademicYear'] ?? '2026/2027');
$rawUserRole = strtolower(trim((string)($user['role'] ?? '')));
$isReadOnlyRole = in_array($rawUserRole, ['siswa', 'sekretaris'], true);
$canWrite = !$isReadOnlyRole;
$isAdmin = $rawUserRole === 'admin';

usort($simClasses, static fn (array $a, array $b): int => strnatcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? '')));

$activeCounts = [];
$totalCounts = [];
foreach ($simStudents as $s) {
    $cid = (string)($s['classId'] ?? '');
    $totalCounts[$cid] = ($totalCounts[$cid] ?? 0) + 1;
    if (strcasecmp(trim((string)($s['status'] ?? '')), 'Aktif') === 0) {
        $activeCounts[$cid] = ($activeCounts[$cid] ?? 0) + 1;
    }
}

$totalCapacity = 0;
$scenariosMap = [];
$gradesMap = [];
foreach ($simClasses as $c) {
    $totalCapacity += max(0, (int)($c['capacity'] ?? 32));
    $sc = trim((string)($c['scenario'] ?? ''));
    if ($sc !== '') $scenariosMap[$sc] = true;
    $gl = trim((string)($c['gradeLevel'] ?? ''));
    if ($gl !== '') $gradesMap[$gl] = true;
}
$scenarios = array_keys($scenariosMap);
sort($scenarios);
$gradesFilterList = array_keys($gradesMap);
sort($gradesFilterList);

$occupancyPct = $totalCapacity > 0 ? min(100, (int)round((count($simStudents) / $totalCapacity) * 100)) : 0;

$gradesList = ['Simulasi VII', 'Simulasi VIII', 'Simulasi IX', 'Simulasi X', 'Simulasi XI', 'Simulasi XII'];
$scenarioPresets = ['Uji Coba CBT', 'Latihan Absensi', 'Demo Kurikulum', 'Simulasi Penilaian', 'Salinan Data Asli', 'Umum'];

$cardPalettes = [
    ['strip' => 'from-amber-400 via-orange-500 to-rose-500', 'badge' => 'from-amber-500 to-orange-600 shadow-amber-500/25', 'bar' => 'from-amber-500 to-orange-500', 'text' => 'text-orange-700', 'btn' => 'bg-orange-50 text-orange-700 border-orange-200/80 hover:bg-orange-100', 'ring' => 'hover:border-orange-300/90 hover:shadow-orange-500/10'],
    ['strip' => 'from-fuchsia-500 via-purple-500 to-indigo-500', 'badge' => 'from-fuchsia-500 to-purple-600 shadow-fuchsia-500/25', 'bar' => 'from-fuchsia-500 to-purple-500', 'text' => 'text-purple-700', 'btn' => 'bg-purple-50 text-purple-700 border-purple-200/80 hover:bg-purple-100', 'ring' => 'hover:border-purple-300/90 hover:shadow-purple-500/10'],
    ['strip' => 'from-sky-400 via-blue-500 to-indigo-500', 'badge' => 'from-sky-500 to-blue-600 shadow-sky-500/25', 'bar' => 'from-sky-500 to-blue-500', 'text' => 'text-blue-700', 'btn' => 'bg-sky-50 text-sky-700 border-sky-200/80 hover:bg-sky-100', 'ring' => 'hover:border-sky-300/90 hover:shadow-sky-500/10'],
    ['strip' => 'from-emerald-400 via-teal-500 to-cyan-500', 'badge' => 'from-emerald-500 to-teal-600 shadow-emerald-500/25', 'bar' => 'from-emerald-500 to-teal-500', 'text' => 'text-teal-700', 'btn' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80 hover:bg-emerald-100', 'ring' => 'hover:border-emerald-300/90 hover:shadow-emerald-500/10'],
    ['strip' => 'from-rose-400 via-pink-500 to-fuchsia-500', 'badge' => 'from-rose-500 to-pink-600 shadow-rose-500/25', 'bar' => 'from-rose-500 to-pink-500', 'text' => 'text-rose-700', 'btn' => 'bg-rose-50 text-rose-700 border-rose-200/80 hover:bg-rose-100', 'ring' => 'hover:border-rose-300/90 hover:shadow-rose-500/10'],
    ['strip' => 'from-violet-500 via-indigo-500 to-sky-500', 'badge' => 'from-violet-500 to-indigo-600 shadow-violet-500/25', 'bar' => 'from-violet-500 to-indigo-500', 'text' => 'text-indigo-700', 'btn' => 'bg-indigo-50 text-indigo-700 border-indigo-200/80 hover:bg-indigo-100', 'ring' => 'hover:border-indigo-300/90 hover:shadow-indigo-500/10'],
];
?>
<style>
  @keyframes simFadeUp {
    from { opacity: 0; transform: translate3d(0, 14px, 0); }
    to { opacity: 1; transform: translate3d(0, 0, 0); }
  }
  @keyframes simGradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }
  @keyframes simFloatOrb {
    from { transform: translate3d(0, 0, 0) scale(1); }
    to { transform: translate3d(18px, -14px, 0) scale(1.08); }
  }
  @keyframes simBarGrow {
    from { transform: scaleX(0); }
    to { transform: scaleX(1); }
  }
  @keyframes simShimmerSweep {
    0% { transform: translate3d(-120%, 0, 0) skewX(-12deg); }
    60%, 100% { transform: translate3d(380%, 0, 0) skewX(-12deg); }
  }
  .sim-fade-up { animation: simFadeUp 0.42s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .sim-stagger-1 { animation-delay: 45ms; }
  .sim-stagger-2 { animation-delay: 105ms; }
  .sim-stagger-3 { animation-delay: 165ms; }
  .sim-stagger-4 { animation-delay: 225ms; }
  .sim-animated-gradient { background-size: 200% 200%; animation: simGradientShift 12s ease infinite; }
  .sim-float-orb { animation: simFloatOrb 7s ease-in-out infinite alternate; }
  .sim-float-orb-reverse { animation: simFloatOrb 9s ease-in-out infinite alternate-reverse; }
  .sim-bar-grow { transform-origin: left center; animation: simBarGrow 0.65s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .sim-shimmer-sweep { animation: simShimmerSweep 4.2s ease-in-out infinite; }
  @media (prefers-reduced-motion: reduce) {
    .sim-fade-up, .sim-animated-gradient, .sim-float-orb, .sim-float-orb-reverse, .sim-bar-grow, .sim-shimmer-sweep {
      animation: none !important;
      transform: none !important;
      opacity: 1 !important;
    }
  }
</style>

<div class="space-y-3">
  <!-- Animated Hero Banner -->
  <section class="sim-fade-up relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-600 sim-animated-gradient px-4 py-3.5 sm:px-5 sm:py-4 text-white shadow-lg shadow-orange-500/20">
    <div class="pointer-events-none absolute -top-20 -right-16 h-56 w-56 rounded-full bg-white/20 blur-3xl sim-float-orb"></div>
    <div class="pointer-events-none absolute -bottom-20 -left-12 h-48 w-48 rounded-full bg-rose-300/30 blur-3xl sim-float-orb-reverse"></div>
    <div class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent sim-shimmer-sweep"></div>

    <div class="relative flex flex-col gap-3">
      <div class="space-y-1 max-w-3xl min-w-0">
        <div class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-widest text-amber-50/95">
          <i data-lucide="flask-conical" class="w-3.5 h-3.5 shrink-0"></i>
          <span class="truncate">Sandbox Terisolasi · Aman dari Data Asli · TA <?= e($activeAy) ?></span>
        </div>
        <h1 class="font-display text-xl sm:text-2xl font-extrabold tracking-tight leading-tight">Kelas Simulasi</h1>
        <p class="text-xs sm:text-[13px] text-white/90 leading-snug">
          Rancang rombel percobaan untuk uji coba CBT, demo kurikulum, dan latihan administrasi tanpa mengubah Data Kelas maupun Data Siswa asli sekolah.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2 pt-2.5 border-t border-white/20">
        <?php if ($canWrite): ?>
          <button type="button" onclick="openSimClsModal()" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-white px-3 py-1.5 text-xs font-bold text-orange-700 shadow-md shadow-black/10 transition-all duration-200 hover:bg-amber-50 hover:-translate-y-0.5 cursor-pointer whitespace-nowrap">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            Tambah Kelas
          </button>
          <button type="button" onclick="openSimClsGenModal()" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-amber-950/30 px-3 py-1.5 text-xs font-semibold text-white border border-white/30 backdrop-blur-sm transition-all duration-200 hover:bg-amber-950/45 hover:-translate-y-0.5 cursor-pointer whitespace-nowrap">
            <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
            Generate Otomatis
          </button>
          <button type="button" onclick="openSimClsCopyModal()" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-amber-950/30 px-3 py-1.5 text-xs font-semibold text-white border border-white/30 backdrop-blur-sm transition-all duration-200 hover:bg-amber-950/45 hover:-translate-y-0.5 cursor-pointer whitespace-nowrap">
            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
            Salin dari Data Asli
          </button>
        <?php else: ?>
          <div class="inline-flex items-center gap-1.5 rounded-xl bg-white/20 px-3 py-1.5 text-xs font-semibold border border-white/25">
            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            Mode Lihat Saja
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- Jewel-Toned KPI Row -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
    <div class="sim-fade-up sim-stagger-1 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-orange-200">
      <div class="h-1 w-full bg-gradient-to-r from-amber-400 to-orange-500"></div>
      <div class="px-3.5 py-2.5 space-y-1.5">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Kelas Simulasi</p>
            <p class="text-2xl font-extrabold tabular-nums leading-tight text-orange-600"><?= count($simClasses) ?></p>
          </div>
          <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-sm shadow-orange-500/25">
            <i data-lucide="flask-conical" class="w-4 h-4"></i>
          </div>
        </div>
        <p class="text-[11px] text-slate-500 truncate">Terpisah dari <?= count($realClasses) ?> kelas asli</p>
        <div class="h-1 w-full overflow-hidden rounded-full bg-orange-100">
          <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 sim-bar-grow" style="width: <?= count($simClasses) > 0 ? min(100, count($simClasses) * 15) : 0 ?>%"></div>
        </div>
      </div>
    </div>

    <div class="sim-fade-up sim-stagger-2 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-purple-200">
      <div class="h-1 w-full bg-gradient-to-r from-fuchsia-500 to-purple-600"></div>
      <div class="px-3.5 py-2.5 space-y-1.5">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Siswa Simulasi</p>
            <p class="text-2xl font-extrabold tabular-nums leading-tight text-purple-600"><?= count($simStudents) ?></p>
          </div>
          <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-fuchsia-500 to-purple-600 text-white shadow-sm shadow-purple-500/25">
            <i data-lucide="users" class="w-4 h-4"></i>
          </div>
        </div>
        <p class="text-[11px] text-slate-500 truncate">Total peserta percobaan</p>
        <div class="h-1 w-full overflow-hidden rounded-full bg-purple-100">
          <div class="h-full rounded-full bg-gradient-to-r from-fuchsia-500 to-purple-600 sim-bar-grow" style="width: <?= $occupancyPct ?>%"></div>
        </div>
      </div>
    </div>

    <div class="sim-fade-up sim-stagger-3 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-sky-200">
      <div class="h-1 w-full bg-gradient-to-r from-sky-400 to-blue-600"></div>
      <div class="px-3.5 py-2.5 space-y-1.5">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Total Kapasitas</p>
            <p class="text-2xl font-extrabold tabular-nums leading-tight text-sky-600"><?= $totalCapacity ?></p>
          </div>
          <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-sm shadow-sky-500/25">
            <i data-lucide="user-check" class="w-4 h-4"></i>
          </div>
        </div>
        <p class="text-[11px] text-slate-500 tabular-nums truncate">Terisi <?= $occupancyPct ?>% dari kursi tersedia</p>
        <div class="h-1 w-full overflow-hidden rounded-full bg-sky-100">
          <div class="h-full rounded-full bg-gradient-to-r from-sky-400 to-blue-600 sim-bar-grow" style="width: <?= $occupancyPct ?>%"></div>
        </div>
      </div>
    </div>

    <div class="sim-fade-up sim-stagger-4 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-emerald-200">
      <div class="h-1 w-full bg-gradient-to-r from-emerald-400 to-teal-500"></div>
      <div class="px-3.5 py-2.5 space-y-1.5">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Skenario Aktif</p>
            <p class="text-2xl font-extrabold tabular-nums leading-tight text-teal-600"><?= count($scenarios) ?></p>
          </div>
          <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm shadow-teal-500/25">
            <i data-lucide="layers" class="w-4 h-4"></i>
          </div>
        </div>
        <p class="text-[11px] text-slate-500 truncate">Kelompok uji coba berbeda</p>
        <div class="h-1 w-full overflow-hidden rounded-full bg-emerald-100">
          <div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-500 sim-bar-grow" style="width: <?= count($scenarios) > 0 ? min(100, count($scenarios) * 25) : 0 ?>%"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Toolbar -->
  <div class="sim-fade-up sim-stagger-2 rounded-xl border border-slate-200/80 bg-white px-3 py-2 shadow-sm flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
    <div class="flex flex-1 flex-wrap items-center gap-2">
      <select id="simClsGradeFilter" onchange="filterSimClasses()" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 outline-none focus:border-orange-400">
        <option value="ALL">Semua Tingkat</option>
        <?php foreach ($gradesFilterList as $gl): ?>
          <option value="<?= e($gl) ?>"><?= e($gl) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="simClsScenarioFilter" onchange="filterSimClasses()" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 outline-none focus:border-orange-400">
        <option value="ALL">Semua Skenario</option>
        <?php foreach ($scenarios as $sc): ?>
          <option value="<?= e($sc) ?>"><?= e($sc) ?></option>
        <?php endforeach; ?>
      </select>
      <span id="simClsCountLabel" class="text-[11px] font-medium text-slate-500 tabular-nums px-1">
        Menampilkan <?= count($simClasses) ?> dari <?= count($simClasses) ?> kelas
      </span>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <button type="button" onclick="exportSimClassesCsv()" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50/70 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100 cursor-pointer">
        <i data-lucide="download" class="w-3.5 h-3.5"></i>
        Ekspor CSV
      </button>
      <?php if (count($simClasses) > 0): ?>
        <?php if ($isAdmin): ?>
          <button type="button" onclick="deleteAllSimClasses()" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 cursor-pointer">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            Kosongkan Semua
          </button>
        <?php else: ?>
          <button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl shadow-xs whitespace-nowrap shrink-0 cursor-not-allowed opacity-80"><i data-lucide="lock" class="w-3.5 h-3.5"></i>Kosongkan Semua</button>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Cards Grid -->
  <?php if (count($simClasses) === 0): ?>
    <div class="sim-fade-up rounded-2xl border border-dashed border-orange-300 bg-gradient-to-br from-amber-50/70 via-white to-rose-50/60 p-6 sm:p-8 text-center">
      <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-rose-500 text-white shadow-md shadow-orange-500/25">
        <i data-lucide="flask-conical" class="w-6 h-6"></i>
      </div>
      <h3 class="mt-3 font-display text-lg font-bold text-slate-900">Belum Ada Kelas Simulasi</h3>
      <p class="mt-1.5 text-xs sm:text-sm text-slate-600 max-w-md mx-auto leading-relaxed">
        Mulai dengan menambah kelas manual, gunakan Generate Otomatis lengkap dengan siswa bernama mengikuti kelas (mis. simulasi A-01), atau salin dari Data Kelas asli.
      </p>
      <?php if ($canWrite): ?>
        <div class="mt-4 flex flex-wrap justify-center gap-2">
          <button type="button" onclick="openSimClsGenModal()" class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-rose-500 px-4 py-2 text-xs font-bold text-white shadow-md shadow-orange-500/25 transition hover:-translate-y-0.5 cursor-pointer">
            <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
            Buat Cepat (Generate Otomatis)
          </button>
          <button type="button" onclick="openSimClsModal()" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            Tambah Manual
          </button>
        </div>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div id="simClsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
      <?php foreach ($simClasses as $idx => $cls):
        $cid = (string)($cls['id'] ?? '');
        $clsName = (string)($cls['name'] ?? '');
        $gradeLbl = (string)($cls['gradeLevel'] ?? '');
        $activeCnt = $activeCounts[$cid] ?? 0;
        $totalCnt = $totalCounts[$cid] ?? 0;
        $cap = max(1, (int)($cls['capacity'] ?? 32));
        $pct = min(100, (int)round(($activeCnt / $cap) * 100));
        $scLabel = (string)($cls['scenario'] ?? 'Simulasi');
        $palette = $cardPalettes[$idx % count($cardPalettes)];
        $staggerCls = $idx < 4 ? 'sim-stagger-' . ($idx + 1) : 'sim-stagger-4';
        $shortBadge = trim((string)preg_replace('/^\s*(?:kelas|simulasi)\s+/i', '', $gradeLbl));
        if ($shortBadge === '' || strlen($shortBadge) > 4) {
            $shortBadge = strtoupper(substr(explode('-', explode(' ', $clsName)[0])[0] ?: 'SIM', 0, 4));
        }
        $searchBlob = strtolower($clsName . ' ' . (string)($cls['homeroomTeacher'] ?? '') . ' ' . $scLabel . ' ' . (string)($cls['notes'] ?? ''));
      ?>
        <article class="sim-cls-card sim-fade-up <?= $staggerCls ?> group overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md <?= $palette['ring'] ?> flex flex-col" data-search="<?= e($searchBlob) ?>" data-grade="<?= e($gradeLbl) ?>" data-scenario="<?= e($scLabel) ?>">
          <div class="h-1 w-full bg-gradient-to-r <?= $palette['strip'] ?>"></div>
          <div class="p-3.5 flex-1 flex flex-col justify-between gap-2.5">
            <div class="space-y-2.5">
              <div class="flex items-start gap-2.5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br <?= $palette['badge'] ?> text-white shadow-sm font-display text-[11px] font-extrabold tracking-tight transition-transform duration-200 group-hover:scale-105"><?= e($shortBadge) ?></div>
                <div class="min-w-0 flex-1 leading-tight">
                  <h3 class="truncate font-display text-sm font-extrabold text-slate-900"><?= e($clsName) ?></h3>
                  <p class="mt-0.5 text-[11px] font-semibold truncate <?= $palette['text'] ?>"><?= e($gradeLbl) ?> · TA <?= e((string)($cls['academicYear'] ?? '')) ?></p>
                  <p class="mt-0.5 text-[10px] font-medium text-slate-500 truncate">Skenario: <?= e($scLabel) ?></p>
                </div>
              </div>
              <div class="rounded-lg bg-slate-50/90 border border-slate-100 px-2.5 py-1.5 text-[11px] space-y-1">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-500 shrink-0">Wali Simulasi</span>
                  <span class="font-semibold text-slate-800 truncate"><?= e((string)($cls['homeroomTeacher'] ?? '') ?: 'Belum ditentukan') ?></span>
                </div>
                <?php if (!empty($cls['notes'])): ?>
                  <p class="text-[10px] text-slate-500 pt-1 border-t border-slate-200/70 line-clamp-2"><?= e((string)$cls['notes']) ?></p>
                <?php endif; ?>
              </div>
              <div class="space-y-1">
                <div class="flex items-center justify-between text-[11px] tabular-nums">
                  <span class="font-medium text-slate-600"><?= $activeCnt ?> aktif · <?= $totalCnt ?> total</span>
                  <span class="font-bold text-slate-800"><?= $pct ?>% (<?= $cap ?>)</span>
                </div>
                <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                  <div class="h-full rounded-full bg-gradient-to-r <?= $palette['bar'] ?> sim-bar-grow" style="width: <?= $pct ?>%"></div>
                </div>
              </div>
            </div>
            <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
              <a href="index.php?menu=siswa-simulasi&classId=<?= urlencode($cid) ?>" class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1 text-[11px] font-bold transition <?= $palette['btn'] ?>">
                <i data-lucide="users" class="w-3 h-3"></i>
                <span>Siswa (<?= $totalCnt ?>)</span>
                <i data-lucide="arrow-right" class="w-3 h-3"></i>
              </a>
              <div class="flex items-center gap-0.5">
                <?php if ($canWrite): ?>
                  <button type="button" onclick='openSimClsModal(<?= json_encode($cls, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) ?>)' class="rounded-lg p-1.5 text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600 cursor-pointer" title="Edit">
                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                  </button>
                <?php endif; ?>
                <?php if ($isAdmin): ?>
                  <button type="button" onclick='deleteSimClass(<?= json_encode($cid) ?>, <?= json_encode($clsName, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) ?>)' class="rounded-lg p-1.5 text-rose-500 transition hover:bg-rose-50 hover:text-rose-600 cursor-pointer" title="Hapus">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                  </button>
                <?php else: ?>
                  <button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="rounded-lg p-1.5 text-slate-400 bg-slate-100 border border-slate-200 cursor-not-allowed opacity-75">
                    <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                  </button>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Tambah/Edit -->
<div id="simClsModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-3 backdrop-blur-sm">
  <div class="sim-fade-up w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
    <div class="flex items-center justify-between bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 px-4 py-3 text-white">
      <div>
        <h2 id="simClsModalTitle" class="font-display text-base font-extrabold leading-tight">Tambah Kelas Simulasi</h2>
        <p class="text-[11px] text-white/85">Data tersimpan terpisah dari kelas asli sekolah.</p>
      </div>
      <button type="button" onclick="closeSimClsModal()" class="rounded-lg p-1 text-white/80 hover:bg-white/20 hover:text-white cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
    </div>
    <form onsubmit="saveSimClass(event)" class="p-4 space-y-3">
      <input type="hidden" id="simClsId" />
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        <div class="sm:col-span-2">
          <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Nama Kelas Simulasi *</label>
          <input id="simClsName" required placeholder="Contoh: kelas simulasi A" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500" />
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Tingkat</label>
          <select id="simClsGrade" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500">
            <?php foreach ($gradesList as $g): ?><option value="<?= e($g) ?>"><?= e($g) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Kapasitas</label>
          <input id="simClsCap" type="number" min="1" max="80" value="32" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs tabular-nums outline-none focus:border-orange-500" />
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Tahun Ajaran</label>
          <input id="simClsYear" value="<?= e($activeAy) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500" />
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Skenario</label>
          <select id="simClsScenario" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500">
            <?php foreach ($scenarioPresets as $sc): ?><option value="<?= e($sc) ?>"><?= e($sc) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="sm:col-span-2">
          <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Wali Kelas Simulasi</label>
          <input id="simClsTeacher" placeholder="Opsional" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500" />
        </div>
        <div class="sm:col-span-2">
          <label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Catatan</label>
          <textarea id="simClsNotes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500"></textarea>
        </div>
      </div>
      <div class="flex justify-end gap-2 pt-2.5 border-t border-slate-100">
        <button type="button" onclick="closeSimClsModal()" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
        <button type="submit" class="rounded-lg bg-gradient-to-r from-amber-500 to-rose-500 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95 cursor-pointer">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Generate -->
<div id="simClsGenModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-3 backdrop-blur-sm">
  <div class="sim-fade-up w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
    <div class="flex items-center justify-between bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 px-4 py-3 text-white">
      <div class="flex items-center gap-2">
        <i data-lucide="sparkles" class="w-4 h-4"></i>
        <div>
          <h2 class="font-display text-sm font-extrabold leading-tight">Generate Kelas Simulasi</h2>
          <p class="text-[11px] text-white/85">Kelas &amp; siswa otomatis mengikuti nama kelas.</p>
        </div>
      </div>
      <button type="button" onclick="document.getElementById('simClsGenModal').classList.add('hidden')" class="rounded-lg p-1 text-white/80 hover:bg-white/20 hover:text-white cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
    </div>
    <form onsubmit="submitSimClsGen(event)" class="p-4 space-y-3">
      <div class="grid grid-cols-2 gap-2.5">
        <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Jumlah Kelas</label><input id="genClsCount" type="number" min="1" max="20" value="2" oninput="updateSimClsGenPreview()" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs tabular-nums" /></div>
        <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Siswa / Kelas</label><input id="genClsStu" type="number" min="0" max="50" value="10" oninput="updateSimClsGenPreview()" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs tabular-nums" /></div>
        <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Tingkat</label><select id="genClsGrade" onchange="updateSimClsGenPreview()" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"><?php foreach ($gradesList as $g): ?><option value="<?= e($g) ?>"><?= e($g) ?></option><?php endforeach; ?></select></div>
        <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Awalan Nama</label><input id="genClsPrefix" value="Simulasi" oninput="updateSimClsGenPreview()" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs" /></div>
        <div class="col-span-2"><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Skenario</label><select id="genClsScenario" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"><?php foreach ($scenarioPresets as $sc): ?><option value="<?= e($sc) ?>"><?= e($sc) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="rounded-xl border border-orange-200/80 bg-gradient-to-br from-amber-50 to-rose-50/70 p-2.5 text-[11px] space-y-1">
        <p class="font-bold text-orange-800">Pratinjau Penamaan Otomatis</p>
        <p id="simClsGenPreviewClasses" class="text-slate-700"></p>
        <p id="simClsGenPreviewStudents" class="text-slate-700"></p>
      </div>
      <div class="flex justify-end gap-2 pt-2.5 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('simClsGenModal').classList.add('hidden')" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
        <button type="submit" class="rounded-lg bg-gradient-to-r from-amber-500 to-rose-500 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95 cursor-pointer">Generate Sekarang</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Copy -->
<div id="simClsCopyModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-3 backdrop-blur-sm">
  <div class="sim-fade-up w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
    <div class="flex items-center justify-between bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-3 text-white">
      <div class="flex items-center gap-2">
        <i data-lucide="copy" class="w-4 h-4"></i>
        <div>
          <h2 class="font-display text-sm font-extrabold leading-tight">Salin dari Data Kelas Asli</h2>
          <p class="text-[11px] text-white/85">Data asli sekolah tetap aman &amp; tidak berubah.</p>
        </div>
      </div>
      <button type="button" onclick="document.getElementById('simClsCopyModal').classList.add('hidden')" class="rounded-lg p-1 text-white/80 hover:bg-white/20 hover:text-white cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
    </div>
    <div class="p-4 space-y-3">
      <p class="text-[11px] text-slate-700 bg-indigo-50/70 border border-indigo-100 rounded-xl p-2.5">Ditemukan <strong class="tabular-nums text-indigo-700"><?= count($realClasses) ?></strong> kelas asli &amp; <strong class="tabular-nums text-indigo-700"><?= count($realStudents) ?></strong> siswa asli. Data asli tetap aman.</p>
      <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Label Skenario</label><input id="copyClsScenario" value="Salinan Data Asli" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs" /></div>
      <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer"><input id="copyClsIncludeStu" type="checkbox" checked class="h-3.5 w-3.5 rounded text-indigo-600" /> Ikut salin seluruh siswa asli ke Siswa Simulasi</label>
      <div class="flex justify-end gap-2 pt-2.5 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('simClsCopyModal').classList.add('hidden')" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
        <button type="button" onclick="submitSimClsCopy()" class="rounded-lg bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95 cursor-pointer">Salin Sekarang</button>
      </div>
    </div>
  </div>
</div>

<script>
const SIM_CLASSES_DATA = <?= json_encode($simClasses, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

function filterSimClasses() {
  const gr = document.getElementById('simClsGradeFilter')?.value || 'ALL';
  const sc = document.getElementById('simClsScenarioFilter')?.value || 'ALL';
  let shown = 0;
  document.querySelectorAll('.sim-cls-card').forEach((card) => {
    const matchGr = gr === 'ALL' || card.getAttribute('data-grade') === gr;
    const matchSc = sc === 'ALL' || card.getAttribute('data-scenario') === sc;
    const ok = matchGr && matchSc;
    card.classList.toggle('hidden', !ok);
    if (ok) shown++;
  });
  const lbl = document.getElementById('simClsCountLabel');
  if (lbl) lbl.textContent = `Menampilkan ${shown} dari ${SIM_CLASSES_DATA.length} kelas`;
}

function updateSimClsGenPreview() {
  const count = Math.min(20, Math.max(1, Number(document.getElementById('genClsCount')?.value) || 1));
  const perClass = Math.min(50, Math.max(0, Number(document.getElementById('genClsStu')?.value) || 0));
  const grade = document.getElementById('genClsGrade')?.value || 'Simulasi VII';
  const gradeShort = grade.replace(/^(?:Kelas|Simulasi)\s+/i, '').trim() || 'X';
  const prefix = (document.getElementById('genClsPrefix')?.value || 'Simulasi').trim() || 'Simulasi';
  const existing = new Set(SIM_CLASSES_DATA.map((c) => String(c.name || '').trim().toLowerCase()));
  const names = [];
  for (let i = 0; i < Math.min(count, 3); i++) {
    const letter = String.fromCharCode(65 + ((SIM_CLASSES_DATA.length + i) % 26));
    let nm = `${gradeShort}-${prefix} ${letter}`;
    let att = 1;
    while (existing.has(nm.toLowerCase())) { att++; nm = `${gradeShort}-${prefix} ${letter}${att}`; }
    existing.add(nm.toLowerCase());
    names.push(nm);
  }
  const elCls = document.getElementById('simClsGenPreviewClasses');
  const elStu = document.getElementById('simClsGenPreviewStudents');
  if (elCls) elCls.textContent = 'Kelas: ' + names.join(', ') + (count > 3 ? ', ...' : '');
  if (elStu) {
    if (perClass > 0) {
      const base = (names[0] || `${gradeShort}-${prefix} A`).replace(/^\s*kelas\s+/i, '').trim() || 'Simulasi';
      const end = String(perClass).padStart(2, '0');
      elStu.textContent = `Nama siswa (${count * perClass} total): ${base}-01` + (perClass > 1 ? ` s.d. ${base}-${end}` : '');
    } else {
      elStu.textContent = 'Hanya membuat kelas tanpa siswa dummy.';
    }
  }
}

function openSimClsModal(cls) {
  document.getElementById('simClsModalTitle').textContent = cls ? 'Edit Kelas Simulasi' : 'Tambah Kelas Simulasi';
  document.getElementById('simClsId').value = cls ? (cls.id || '') : '';
  document.getElementById('simClsName').value = cls ? (cls.name || '') : '';
  const gradeSel = document.getElementById('simClsGrade');
  const rawGrade = cls ? String(cls.gradeLevel || 'Simulasi VII').trim() : 'Simulasi VII';
  const normGrade = rawGrade.replace(/^\s*kelas\s+/i, 'Simulasi ').trim();
  const hasNorm = Array.from(gradeSel.options).some((o) => o.value === normGrade);
  gradeSel.value = hasNorm ? normGrade : (Array.from(gradeSel.options).some((o) => o.value === rawGrade) ? rawGrade : 'Simulasi VII');
  document.getElementById('simClsCap').value = cls ? (cls.capacity || 32) : 32;
  document.getElementById('simClsYear').value = cls ? (cls.academicYear || <?= json_encode($activeAy) ?>) : <?= json_encode($activeAy) ?>;
  document.getElementById('simClsScenario').value = cls ? (cls.scenario || 'Uji Coba CBT') : 'Uji Coba CBT';
  document.getElementById('simClsTeacher').value = cls ? (cls.homeroomTeacher || '') : '';
  document.getElementById('simClsNotes').value = cls ? (cls.notes || '') : '';
  document.getElementById('simClsModal').classList.remove('hidden');
}

function closeSimClsModal() {
  document.getElementById('simClsModal').classList.add('hidden');
}

function openSimClsGenModal() {
  updateSimClsGenPreview();
  document.getElementById('simClsGenModal').classList.remove('hidden');
}

function openSimClsCopyModal() {
  document.getElementById('simClsCopyModal').classList.remove('hidden');
}

async function saveSimClass(e) {
  e.preventDefault();
  const id = document.getElementById('simClsId').value;
  const payload = {
    id,
    name: document.getElementById('simClsName').value.trim(),
    gradeLevel: document.getElementById('simClsGrade').value,
    capacity: Number(document.getElementById('simClsCap').value) || 32,
    academicYear: document.getElementById('simClsYear').value.trim(),
    scenario: document.getElementById('simClsScenario').value,
    homeroomTeacher: document.getElementById('simClsTeacher').value.trim(),
    notes: document.getElementById('simClsNotes').value.trim(),
  };
  try {
    await SKSD.post(id ? 'sim_classes_update' : 'sim_classes_create', payload);
    SKSD.toast(id ? 'Kelas simulasi diperbarui.' : 'Kelas simulasi ditambahkan.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menyimpan kelas simulasi.', 'error');
  }
}

async function submitSimClsGen(e) {
  e.preventDefault();
  try {
    const res = await SKSD.post('sim_classes_generate', {
      count: Number(document.getElementById('genClsCount').value) || 2,
      includeStudentsPerClass: Number(document.getElementById('genClsStu').value) || 0,
      gradeLevel: document.getElementById('genClsGrade').value,
      prefix: document.getElementById('genClsPrefix').value.trim() || 'Simulasi',
      scenario: document.getElementById('genClsScenario').value,
      academicYear: <?= json_encode($activeAy) ?>,
      capacity: 32,
    });
    SKSD.toast(`Berhasil membuat ${res.createdClasses || 0} kelas & ${res.createdStudents || 0} siswa simulasi.`, 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal generate kelas simulasi.', 'error');
  }
}

async function submitSimClsCopy() {
  try {
    const res = await SKSD.post('sim_classes_copy_from_real', {
      scenario: document.getElementById('copyClsScenario').value.trim() || 'Salinan Data Asli',
      includeStudents: document.getElementById('copyClsIncludeStu').checked,
    });
    SKSD.toast(`Disalin ${res.createdClasses || 0} kelas & ${res.createdStudents || 0} siswa simulasi.`, 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menyalin data asli.', 'error');
  }
}

async function deleteSimClass(id, name) {
  const ok = typeof SKSD.confirm === 'function'
    ? await SKSD.confirm(`Hapus kelas simulasi "${name}" beserta seluruh siswa di dalamnya?`)
    : true;
  if (!ok) return;
  try {
    await SKSD.post('sim_classes_delete', { id });
    SKSD.toast('Kelas simulasi dihapus.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menghapus kelas simulasi.', 'error');
  }
}

async function deleteAllSimClasses() {
  const ok = typeof SKSD.confirm === 'function'
    ? await SKSD.confirm('Kosongkan seluruh kelas dan siswa simulasi? Data asli tidak terpengaruh.')
    : true;
  if (!ok) return;
  try {
    await SKSD.post('sim_classes_delete_all', {});
    SKSD.toast('Seluruh data simulasi berhasil dikosongkan.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal mengosongkan data simulasi.', 'error');
  }
}

function exportSimClassesCsv() {
  const headers = ['No', 'Nama Kelas Simulasi', 'Tingkat', 'Wali Kelas', 'Tahun Ajaran', 'Kapasitas', 'Skenario', 'Catatan'];
  const lines = [headers.join(',')];
  SIM_CLASSES_DATA.forEach((c, i) => {
    const row = [i + 1, c.name || '', c.gradeLevel || '', c.homeroomTeacher || '', c.academicYear || '', c.capacity || 32, c.scenario || '', c.notes || '']
      .map((v) => `"${String(v).replace(/"/g, '""')}"`);
    lines.push(row.join(','));
  });
  const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'kelas_simulasi.csv';
  a.click();
}
</script>
