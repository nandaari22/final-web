<?php
declare(strict_types=1);

$schedules = $state['schedules'] ?? [];
$classes = $state['classes'] ?? [];
$subjects = $state['subjects'] ?? [];
$subjectItems = $state['subjectItems'] ?? [];
if (empty($subjectItems) && !empty($subjects)) {
    foreach ($subjects as $idx => $sName) {
        $subjectItems[] = [
            'id' => 'sub-' . $idx,
            'name' => (string)$sName,
            'group' => 'Umum',
            'teacherName' => '',
            'hoursPerWeek' => 2,
            'status' => 'Aktif',
        ];
    }
}

$classMap = [];
foreach ($classes as $c) {
    $classMap[$c['id']] = $c['name'];
}
$gradeLevels = array_values(array_unique(array_map(
    static fn (array $c): string => trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya',
    $classes
)));
$gradeRank = static function (string $lvl): int {
    $u = strtoupper($lvl);
    if (preg_match('/\b(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)\b/', $u, $m)) {
        $map = ['I'=>1,'II'=>2,'III'=>3,'IV'=>4,'V'=>5,'VI'=>6,'VII'=>7,'VIII'=>8,'IX'=>9,'X'=>10,'XI'=>11,'XII'=>12];
        return $map[$m[1]] ?? 99;
    }
    if (preg_match('/\d+/', $u, $m)) {
        return (int)$m[0];
    }
    return 999;
};
usort($gradeLevels, static fn (string $a, string $b): int => ($gradeRank($a) <=> $gradeRank($b)) ?: strcmp($a, $b));

$preferredClassId = trim((string)($user['classId'] ?? ''));
$preferredClassObj = null;
if ($preferredClassId !== '') {
    foreach ($classes as $c) {
        if (($c['id'] ?? '') === $preferredClassId) {
            $preferredClassObj = $c;
            break;
        }
    }
}
$isLockClass = !empty($isLoginSelectionLocked) && $preferredClassObj !== null;
if ($preferredClassObj !== null) {
    $firstGradeLevel = trim((string)($preferredClassObj['gradeLevel'] ?? '')) ?: 'Lainnya';
    $classesInitial = $isLockClass
        ? [$preferredClassObj]
        : array_values(array_filter($classes, static fn (array $c): bool => (trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya') === $firstGradeLevel));
    $firstClass = $preferredClassObj;
    $firstClassId = (string)$preferredClassObj['id'];
} else {
    $firstGradeLevel = trim((string)($classes[0]['gradeLevel'] ?? '')) ?: ($gradeLevels[0] ?? 'ALL');
    $classesInitial = $firstGradeLevel === 'ALL'
        ? $classes
        : array_values(array_filter($classes, static fn (array $c): bool => (trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya') === $firstGradeLevel));
    $firstClass = $classesInitial[0] ?? ($classes[0] ?? null);
    $firstClassId = $firstClass['id'] ?? '';
}

$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

$subjectSwatches = [
    ['iconBg' => 'bg-gradient-to-br from-indigo-500 to-blue-600 text-white', 'numBg' => 'bg-indigo-100 text-indigo-800'],
    ['iconBg' => 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white', 'numBg' => 'bg-emerald-100 text-emerald-800'],
    ['iconBg' => 'bg-gradient-to-br from-amber-500 to-orange-500 text-white', 'numBg' => 'bg-amber-100 text-amber-900'],
    ['iconBg' => 'bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white', 'numBg' => 'bg-violet-100 text-violet-800'],
    ['iconBg' => 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white', 'numBg' => 'bg-sky-100 text-sky-800'],
    ['iconBg' => 'bg-gradient-to-br from-rose-500 to-pink-600 text-white', 'numBg' => 'bg-rose-100 text-rose-800'],
];
$getSubjectSwatch = static function (string $subj) use ($subjectSwatches): array {
    $hash = 0;
    $len = strlen($subj);
    for ($i = 0; $i < $len; $i++) {
        $hash = ($hash * 31 + ord($subj[$i])) & 0x7fffffff;
    }
    return $subjectSwatches[$hash % count($subjectSwatches)];
};

$isBreakEntry = static function (array $s): bool {
    $blob = strtolower(trim((string)($s['subject'] ?? '')) . ' ' . trim((string)($s['note'] ?? '')));
    return (bool)preg_match('/\b(istirahat|ishoma|break)\b/i', $blob);
};

$rawUserRole = strtolower(trim((string)($user['role'] ?? '')));
$isReadOnlyRole = in_array($rawUserRole, ['siswa', 'sekretaris'], true);
$schLockTooltip = 'Terkunci · Akun Siswa & Sekretaris hanya dapat melihat jadwal';
$canEditSchedule = !$isReadOnlyRole && ($role === 'guru' || $isAdmin);
$activeSubjectCount = count(array_filter($subjectItems, static fn (array $s): bool => ($s['status'] ?? 'Aktif') !== 'Nonaktif'));
?>
<style>
  @keyframes schFadeUp {
    from { opacity: 0; transform: translate3d(0, 12px, 0) scale(0.985); }
    to { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
  }
  @keyframes schGradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }
  @keyframes schFloatOrb {
    from { transform: translate3d(0, 0, 0) scale(1); }
    to { transform: translate3d(10px, -8px, 0) scale(1.06); }
  }
  .sch-fade-up { animation: schFadeUp 0.38s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .sch-stagger-1 { animation-delay: 40ms; }
  .sch-stagger-2 { animation-delay: 90ms; }
  .sch-stagger-3 { animation-delay: 140ms; }
  .sch-animated-gradient { background-size: 200% 200%; animation: schGradientShift 12s ease infinite; }
  .sch-float-orb { animation: schFloatOrb 7s ease-in-out infinite alternate; }
  .sch-float-orb-reverse { animation: schFloatOrb 9s ease-in-out infinite alternate-reverse; }
  @media (prefers-reduced-motion: reduce) {
    .sch-fade-up, .sch-animated-gradient, .sch-float-orb, .sch-float-orb-reverse { animation: none !important; }
  }
</style>

<div class="space-y-3.5">
  <!-- Vibrant Hero Banner -->
  <section class="relative overflow-hidden bg-gradient-to-br from-teal-600 via-emerald-600 to-cyan-600 sch-animated-gradient text-white rounded-2xl p-4 lg:px-5 lg:py-4 shadow-md sch-fade-up no-print">
    <div aria-hidden="true" class="pointer-events-none absolute -right-14 -top-14 w-64 h-64 rounded-full bg-amber-300/20 blur-3xl sch-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute right-48 -bottom-20 w-56 h-56 rounded-full bg-sky-300/25 blur-3xl sch-float-orb-reverse"></div>

    <div class="relative flex flex-col gap-3.5">
      <div class="flex items-start gap-3">
        <span class="p-2.5 rounded-xl bg-white/20 backdrop-blur-sm text-white shrink-0 shadow-xs">
          <i data-lucide="calendar-days" class="w-5 h-5"></i>
        </span>
        <div>
          <p class="text-[11px] font-medium text-emerald-100">
            Akademik &amp; Pembelajaran · <span id="sch-hero-class-name"><?= e($firstClass['name'] ?? 'Semua Kelas') ?></span>
          </p>
          <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight leading-tight">Jadwal Pelajaran KBM</h2>
          <p class="text-xs sm:text-sm text-emerald-50/90 mt-0.5 leading-snug max-w-3xl">
            Susun jadwal mingguan bentuk kolom otomatis sesuai durasi per tatap muka dan pengaturan 1x atau 2x waktu istirahat.
          </p>
        </div>
      </div>

      <div class="pt-2.5 border-t border-white/15 flex flex-wrap items-center gap-2">
        <?php if ($isReadOnlyRole): ?>
          <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            Generate Jadwal
          </button>
          <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            Tambah Jadwal
          </button>
          <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            Ekspor Excel
          </button>
          <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            Cetak
          </button>
          <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            Hapus Semua
          </button>
        <?php else: ?>
          <?php if ($canEditSchedule): ?>
            <button type="button" onclick="openGenerateModal()" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-amber-950 bg-amber-300 hover:bg-amber-200 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="wand-2" class="w-4 h-4"></i>
              Generate Jadwal
            </button>
            <button type="button" onclick="openScheduleForm()" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-teal-950 bg-white hover:bg-emerald-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="plus" class="w-4 h-4"></i>
              Tambah Jadwal
            </button>
          <?php endif; ?>
          <button type="button" onclick="exportScheduleExcel()" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="download" class="w-3.5 h-3.5"></i>
            Ekspor Excel
          </button>
          <button type="button" onclick="printSchedule()" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
            Cetak
          </button>
          <?php if ($isAdmin): ?>
            <button type="button" onclick="toggleDeleteAllSchedulesBanner(true)" <?= count($schedules) === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-rose-500/85 hover:bg-rose-600 border border-rose-300/40 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
              Hapus Semua
            </button>
          <?php else: ?>
            <button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-400 bg-slate-100/90 border border-slate-200 rounded-xl shadow-xs whitespace-nowrap shrink-0 cursor-not-allowed opacity-85">
              <i data-lucide="lock" class="w-3.5 h-3.5"></i>
              Hapus Semua
            </button>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <?php if ($isReadOnlyRole): ?>
    <div class="bg-amber-50/90 border border-amber-200 rounded-2xl px-4 py-2.5 flex items-center gap-2.5 text-xs text-amber-900 shadow-2xs no-print">
      <i data-lucide="lock" class="w-4 h-4 text-amber-600 shrink-0"></i>
      <span>
        <strong>Mode Lihat Saja (Akun Siswa &amp; Sekretaris):</strong> Tombol ubah, generate, dan hapus dikunci. Tombol ganti tampilan kolom/daftar dan tombol hari (Senin–Sabtu) tetap aktif untuk melihat jadwal.
      </span>
    </div>
  <?php endif; ?>

  <!-- Compact Colorful Summary KPI Strip -->
  <section class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sch-fade-up sch-stagger-1 no-print">
    <div class="rounded-xl border border-teal-200/90 bg-gradient-to-br from-teal-50 via-emerald-50/80 to-cyan-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-teal-800">Total Sesi KBM</div>
        <div id="sch-kpi-total-class" class="text-lg sm:text-xl font-bold text-teal-950 font-mono tabular-nums leading-tight">0</div>
        <div class="text-[11px] text-teal-800/80 truncate"><span id="sch-kpi-class-label"><?= e($firstClass['name'] ?? 'Pilih kelas') ?></span> · seminggu</div>
      </div>
      <span class="p-2 rounded-lg bg-gradient-to-br from-teal-500 to-emerald-600 text-white shrink-0">
        <i data-lucide="calendar-days" class="w-4 h-4"></i>
      </span>
    </div>

    <div class="rounded-xl border border-indigo-200/90 bg-gradient-to-br from-indigo-50 via-blue-50/80 to-sky-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <div id="sch-kpi-day-title" class="text-[11px] font-semibold text-indigo-800">Baris Jam Waktu</div>
        <div id="sch-kpi-day-count" class="text-lg sm:text-xl font-bold text-indigo-950 font-mono tabular-nums leading-tight">0</div>
        <div id="sch-kpi-day-sub" class="text-[11px] text-indigo-800/80 truncate">Slot jam &amp; istirahat</div>
      </div>
      <span class="p-2 rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 text-white shrink-0">
        <i data-lucide="clock" class="w-4 h-4"></i>
      </span>
    </div>

    <div class="rounded-xl border border-amber-200/90 bg-gradient-to-br from-amber-50 via-orange-50/80 to-yellow-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-amber-800">Mata Pelajaran</div>
        <div id="sch-kpi-subject-count" class="text-lg sm:text-xl font-bold text-amber-950 font-mono tabular-nums leading-tight">0</div>
        <div class="text-[11px] text-amber-800/80 truncate">Mapel terjadwal di kelas</div>
      </div>
      <span class="p-2 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white shrink-0">
        <i data-lucide="book-open" class="w-4 h-4"></i>
      </span>
    </div>

    <div class="rounded-xl border border-violet-200/90 bg-gradient-to-br from-violet-50 via-purple-50/80 to-fuchsia-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <div class="text-[11px] font-semibold text-violet-800">Guru Pengampu</div>
        <div id="sch-kpi-teacher-count" class="text-lg sm:text-xl font-bold text-violet-950 font-mono tabular-nums leading-tight">0</div>
        <div class="text-[11px] text-violet-800/80 truncate">Tenaga pengajar aktif</div>
      </div>
      <span class="p-2 rounded-lg bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white shrink-0">
        <i data-lucide="user-check" class="w-4 h-4"></i>
      </span>
    </div>
  </section>

  <!-- Filter Bar, View Mode Switcher & Color-Coded Hari Tabs -->
  <section class="bg-white border border-teal-200/80 rounded-2xl p-3.5 sm:p-4 space-y-3 shadow-xs sch-fade-up sch-stagger-2 no-print">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
      <div class="flex flex-wrap items-end gap-2.5">
        <div class="flex flex-col gap-1">
          <div class="flex items-center justify-between gap-2">
            <label for="sch-grade-filter" class="text-[11px] font-semibold text-slate-600">Tingkat Kelas</label>
            <?php if ($isLockClass): ?>
              <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
              </span>
            <?php endif; ?>
          </div>
          <select id="sch-grade-filter" onchange="onScheduleGradeChange()" <?= $isLockClass ? 'disabled' : '' ?> class="px-3 py-1.5 text-xs font-semibold border border-teal-200 rounded-xl bg-teal-50/40 text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-teal-500 min-w-[140px]">
            <?php foreach ($gradeLevels as $gl): ?>
              <option value="<?= e($gl) ?>" <?= $gl === $firstGradeLevel ? 'selected' : '' ?>><?= e($gl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="flex flex-col gap-1">
          <div class="flex items-center justify-between gap-2">
            <label for="sch-class-filter" class="text-[11px] font-semibold text-slate-600">Pilih Kelas</label>
            <?php if ($isLockClass): ?>
              <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
              </span>
            <?php endif; ?>
          </div>
          <select id="sch-class-filter" onchange="filterSchedules()" <?= $isLockClass ? 'disabled' : '' ?> class="px-3 py-1.5 text-xs font-semibold border border-teal-200 rounded-xl bg-teal-50/40 text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-teal-500 min-w-[160px]">
            <?php foreach ($classesInitial as $c): ?>
              <option value="<?= e($c['id']) ?>" data-name="<?= e($c['name']) ?>" <?= $c['id'] === $firstClassId ? 'selected' : '' ?>><?= e($c['name']) ?> (<?= e($c['gradeLevel'] ?? '') ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="flex flex-col gap-1">
          <span class="text-[11px] font-semibold text-slate-600">Bentuk Tampilan</span>
          <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200/80">
            <button type="button" id="sch-view-btn-column" onclick="setScheduleViewMode('column')" class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer bg-teal-600 text-white shadow-xs">
              <i data-lucide="columns-3" class="w-3.5 h-3.5"></i>
              <span>Tampilan Kolom</span>
            </button>
            <button type="button" id="sch-view-btn-list" onclick="setScheduleViewMode('list')" class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/70">
              <i data-lucide="list" class="w-3.5 h-3.5"></i>
              <span>Daftar Harian</span>
            </button>
          </div>
        </div>
      </div>

      <div class="relative w-full lg:w-72">
        <i data-lucide="search" class="w-3.5 h-3.5 text-teal-600 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="sch-search" type="text" oninput="filterSchedules()" placeholder="Cari mapel, guru, atau ruangan..." class="w-full pl-8 pr-3 py-1.5 text-xs border border-slate-200 rounded-xl bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 transition-colors">
      </div>
    </div>

    <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
      <div class="flex flex-wrap items-center gap-1.5">
        <?php foreach ($days as $d): ?>
          <button type="button" onclick="selectScheduleDay('<?= e($d) ?>')" class="sch-day-btn inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer" data-day="<?= e($d) ?>">
            <span><?= e($d) ?></span>
            <span class="sch-day-cnt font-mono tabular-nums text-[10px] px-1.5 py-0.5 rounded-md">0</span>
          </button>
        <?php endforeach; ?>
      </div>
      <span id="sch-column-hint" class="text-[11px] text-slate-500">
        Menampilkan seluruh hari Senin–Sabtu dalam bentuk kolom mingguan
      </span>
    </div>
  </section>

  <?php if ($isAdmin && !$isReadOnlyRole): ?>
    <div id="confirm-delete-all-sch-banner" class="hidden bg-rose-50 border border-rose-200 rounded-2xl p-3.5 sm:px-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 shadow-xs">
      <div class="text-xs text-rose-900">
        <span class="font-bold">Konfirmasi Hapus Semua Jadwal Pelajaran KBM: </span>
        Seluruh <?= count($schedules) ?> sesi jadwal pelajaran KBM di semua kelas akan dipindahkan ke Arsip Data Terhapus dan dapat dipulihkan oleh Admin.
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="toggleDeleteAllSchedulesBanner(false)" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer">Batal</button>
        <button type="button" id="btn-confirm-delete-all-sch" onclick="executeDeleteAllSchedules()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-lg cursor-pointer">
          <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Ya, Hapus Semua
        </button>
      </div>
    </div>
  <?php endif; ?>

  <!-- ==================== TAMPILAN KOLOM MINGGUAN ==================== -->
  <section id="sch-column-card" class="bg-white border border-teal-200/80 rounded-2xl overflow-hidden shadow-xs sch-fade-up sch-stagger-3">
    <div class="px-4 py-3 bg-gradient-to-r from-teal-600 via-emerald-600 to-cyan-600 text-white flex flex-wrap items-center justify-between gap-2.5">
      <div>
        <h3 class="text-sm sm:text-base font-bold text-white leading-tight">
          Jadwal Pelajaran Mingguan (Bentuk Kolom) — <span id="sch-col-class-label"><?= e($firstClass['name'] ?? 'Kelas') ?></span>
        </h3>
        <p class="text-[11px] text-white/85 mt-0.5">
          Susunan jam pelajaran Senin s.d. Sabtu lengkap dengan waktu tatap muka dan jadwal istirahat.
        </p>
      </div>
      <span id="sch-col-count-badge" class="text-xs font-mono font-bold tabular-nums px-2.5 py-1 rounded-lg bg-white/20 text-white border border-white/25 whitespace-nowrap">
        0 Baris Waktu · 0 Sesi KBM
      </span>
    </div>

    <div id="sch-column-body"></div>
  </section>

  <!-- ==================== TAMPILAN DAFTAR HARIAN ==================== -->
  <section id="sch-table-card" class="hidden bg-white border border-indigo-200/80 rounded-2xl overflow-hidden shadow-xs sch-fade-up sch-stagger-3">
    <div id="sch-table-header" class="px-4 py-3 bg-gradient-to-r from-indigo-600 via-blue-600 to-cyan-600 text-white flex flex-wrap items-center justify-between gap-2.5">
      <div>
        <h3 class="text-sm sm:text-base font-bold text-white leading-tight">
          Jadwal Hari <span id="sch-active-day-label">Senin</span> — <span id="sch-active-class-label"><?= e($firstClass['name'] ?? 'Kelas') ?></span>
        </h3>
        <p class="text-[11px] text-white/85 mt-0.5">
          Daftar jam pelajaran dan guru pengampu yang bertugas pada hari <span id="sch-active-day-desc">Senin</span>.
        </p>
      </div>
      <span id="sch-count-badge" class="text-xs font-mono font-bold tabular-nums px-2.5 py-1 rounded-lg bg-white/20 text-white border border-white/25 whitespace-nowrap">
        0 Sesi Pelajaran
      </span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-slate-100 bg-slate-50/90 text-left text-xs font-semibold text-slate-700">
            <th class="py-2.5 px-3.5 text-center w-12">No</th>
            <th class="py-2.5 px-3.5 w-40 whitespace-nowrap">Waktu (Jam)</th>
            <th class="py-2.5 px-3.5 min-w-[200px]">Mata Pelajaran</th>
            <th class="py-2.5 px-3.5 min-w-[180px]">Guru Pengampu</th>
            <th class="py-2.5 px-3.5 w-36 whitespace-nowrap">Ruangan</th>
            <th class="py-2.5 px-3.5 min-w-[130px]">Catatan KBM</th>
            <?php if ($canEditSchedule || $isReadOnlyRole): ?><th class="py-2.5 px-3.5 text-center w-24 no-print">Aksi</th><?php endif; ?>
          </tr>
        </thead>
        <tbody id="sch-tbody" class="divide-y divide-slate-100">
          <?php foreach ($schedules as $s):
            $subjName = (string)($s['subject'] ?? '');
            $teachName = (string)($s['teacherName'] ?? '');
            $isBrk = $isBreakEntry($s);
            $sw = $getSubjectSwatch($subjName);
            $blob = strtolower($subjName . ' ' . $teachName . ' ' . ($s['timeSlot'] ?? '') . ' ' . ($s['room'] ?? '') . ' ' . ($s['note'] ?? ''));
          ?>
            <tr
              class="sch-row <?= $isBrk ? 'bg-amber-50/70' : 'hover:bg-indigo-50/35' ?> transition-colors"
              data-class-id="<?= e($s['classId'] ?? '') ?>"
              data-day="<?= e($s['day'] ?? 'Senin') ?>"
              data-time="<?= e($s['timeSlot'] ?? '') ?>"
              data-subject="<?= e($subjName) ?>"
              data-teacher="<?= e($teachName) ?>"
              data-is-break="<?= $isBrk ? '1' : '0' ?>"
              data-search="<?= e($blob) ?>"
            >
              <td class="py-2.5 px-3.5 text-center">
                <span class="sch-no inline-flex items-center justify-center w-6 h-6 rounded-lg text-[11px] font-bold font-mono tabular-nums <?= $isBrk ? 'bg-amber-200 text-amber-900' : $sw['numBg'] ?>">1</span>
              </td>
              <td class="py-2.5 px-3.5 whitespace-nowrap">
                <span class="sch-time-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border font-mono tabular-nums text-xs font-bold <?= $isBrk ? 'text-amber-900 bg-amber-100/80 border-amber-200' : 'text-indigo-800 bg-indigo-50/90 border-indigo-200/80' ?>">
                  <i data-lucide="clock" class="w-3 h-3 shrink-0"></i>
                  <?= e($s['timeSlot']) ?>
                </span>
              </td>
              <td class="py-2.5 px-3.5">
                <div class="flex items-center gap-2.5">
                  <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 shadow-2xs <?= $isBrk ? 'bg-amber-500 text-white' : $sw['iconBg'] ?>">
                    <i data-lucide="<?= $isBrk ? 'coffee' : 'book-open' ?>" class="w-3.5 h-3.5"></i>
                  </span>
                  <span class="font-bold text-slate-900 text-xs sm:text-sm"><?= e($subjName) ?></span>
                </div>
              </td>
              <td class="py-2.5 px-3.5 text-xs sm:text-sm font-medium text-slate-700"><?= e($teachName) ?></td>
              <td class="py-2.5 px-3.5 whitespace-nowrap">
                <span class="inline-flex items-center gap-1 text-xs font-mono text-slate-700 bg-slate-100/90 px-2 py-0.5 rounded-md">
                  <i data-lucide="map-pin" class="w-3 h-3 text-slate-500 shrink-0"></i>
                  <?= e($s['room']) ?>
                </span>
              </td>
              <td class="py-2.5 px-3.5 text-xs text-slate-500"><?= e(($s['note'] ?? '') !== '' ? $s['note'] : '—') ?></td>
              <?php if ($canEditSchedule || $isReadOnlyRole): ?>
                <td class="py-2.5 px-3.5 text-center whitespace-nowrap no-print">
                  <div class="inline-flex items-center justify-center gap-1">
                    <?php if ($isReadOnlyRole): ?>
                      <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75">
                        <i data-lucide="lock" class="w-4 h-4"></i>
                      </button>
                      <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75">
                        <i data-lucide="lock" class="w-4 h-4"></i>
                      </button>
                    <?php else: ?>
                      <button type="button" onclick='openScheduleForm(<?= json_encode($s, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit Jadwal" class="p-1.5 text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                      </button>
                      <?php if ($isAdmin): ?>
                        <button type="button" onclick="deleteSchedule('<?= e($s['id']) ?>')" title="Hapus Jadwal" class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">
                          <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                      <?php else: ?>
                        <button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75">
                          <i data-lucide="lock" class="w-4 h-4"></i>
                        </button>
                      <?php endif; ?>
                    <?php endif; ?>
                  </div>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
          <tr id="sch-empty-row" class="hidden">
            <td colspan="<?= ($canEditSchedule || $isReadOnlyRole) ? 7 : 6 ?>" class="py-10 px-4 text-center">
              <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-teal-500 to-emerald-500 text-white flex items-center justify-center mx-auto mb-2.5 shadow-sm">
                <i data-lucide="calendar-days" class="w-5 h-5"></i>
              </div>
              <div class="text-sm font-bold text-slate-900">
                Belum ada jadwal pelajaran untuk hari <span id="sch-empty-day">Senin</span> di kelas <span id="sch-empty-class"><?= e($firstClass['name'] ?? '') ?></span>
              </div>
              <p class="text-xs text-slate-500 mt-1">
                Tambahkan sesi pelajaran baru, gunakan Generate Jadwal otomatis, atau pilih hari KBM lainnya.
              </p>
              <?php if ($isReadOnlyRole): ?>
                <button type="button" disabled title="<?= e($schLockTooltip) ?>" class="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl cursor-not-allowed opacity-75">
                  <i data-lucide="lock" class="w-3.5 h-3.5"></i> Tambah Jadwal
                </button>
              <?php elseif ($canEditSchedule): ?>
                <button type="button" onclick="openScheduleForm()" class="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 rounded-xl shadow-xs cursor-pointer">
                  <i data-lucide="plus" class="w-3.5 h-3.5"></i> Tambah Jadwal
                </button>
              <?php endif; ?>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</div>

<!-- ==================== MODAL GENERATE JADWAL OTOMATIS ==================== -->
<?php if ($canEditSchedule): ?>
  <div id="schedule-generate-modal" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 no-print">
    <div class="bg-white border border-slate-200 rounded-2xl max-w-3xl w-full overflow-hidden shadow-2xl">
      <div class="px-5 py-3.5 bg-gradient-to-r from-teal-600 via-emerald-600 to-cyan-600 text-white flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <span class="p-1.5 rounded-lg bg-white/20">
            <i data-lucide="wand-2" class="w-4 h-4"></i>
          </span>
          <div>
            <h3 class="text-sm sm:text-base font-bold leading-tight">Generate Jadwal Pelajaran KBM Otomatis</h3>
            <p class="text-[11px] text-emerald-50/90">
              Susun kolom mingguan otomatis berdasarkan durasi per tatap muka &amp; waktu istirahat (1x / 2x)
            </p>
          </div>
        </div>
        <button type="button" onclick="closeGenerateModal()" class="p-1 text-white/80 hover:text-white rounded-lg transition-colors cursor-pointer">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <form onsubmit="submitGenerateSchedule(event)" class="p-5 space-y-4 max-h-[84vh] overflow-y-auto">
        <div id="gen-sch-error" class="hidden text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-xl px-3.5 py-2.5"></div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
          <!-- Left Config Column -->
          <div class="lg:col-span-7 space-y-3.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Sasaran Kelas</label>
                <select id="gen-target-scope" onchange="onGenTargetScopeChange()" class="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                  <option id="gen-opt-all" value="all" selected>Semua Tingkat Kelas</option>
                  <option id="gen-opt-grade" value="grade">Semua Kelas Tingkat Ini</option>
                  <option id="gen-opt-current" value="current">Kelas Terpilih</option>
                </select>
                <p id="gen-scope-hint" class="mt-1 text-[10px] text-teal-800 font-medium"></p>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Pengisian Mata Pelajaran</label>
                <select id="gen-fill-mode" class="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                  <option value="auto-subjects">Sebar Mapel Terdaftar Otomatis (<?= $activeSubjectCount ?> mapel)</option>
                  <option value="template">Buat Kerangka Kolom &amp; Jam Saja</option>
                </select>
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                Hari Aktif KBM (<span id="gen-days-count">6</span> hari dipilih)
              </label>
              <div class="flex flex-wrap gap-1.5">
                <?php foreach ($days as $d): ?>
                  <button type="button" onclick="toggleGenDay('<?= e($d) ?>')" data-gen-day="<?= e($d) ?>" class="gen-day-btn px-3 py-1.5 text-xs font-bold rounded-xl border transition-all cursor-pointer whitespace-nowrap shrink-0 bg-teal-600 text-white border-teal-600 shadow-2xs">
                    <?= e($d) ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- Pengaturan Waktu per Tatap Muka -->
            <div class="rounded-xl border border-slate-200 p-3.5 bg-slate-50/60 space-y-3">
              <div class="flex items-center gap-1.5 text-xs font-bold text-slate-800">
                <i data-lucide="clock" class="w-4 h-4 text-teal-600"></i>
                <span>Pengaturan Waktu per Tatap Muka</span>
              </div>
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                <div>
                  <label class="block text-[11px] font-semibold text-slate-600 mb-1">Jam Mulai</label>
                  <input id="gen-start-time" type="time" value="07:00" oninput="renderGenPreview()" class="w-full px-2.5 py-1.5 text-xs font-mono font-semibold border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
                <div>
                  <label class="block text-[11px] font-semibold text-slate-600 mb-1">Menit / Tatap Muka</label>
                  <input id="gen-lesson-minutes" type="number" min="15" max="120" value="40" oninput="renderGenPreview()" class="w-full px-2.5 py-1.5 text-xs font-mono font-semibold border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
                <div>
                  <label class="block text-[11px] font-semibold text-slate-600 mb-1">Jam / Hari</label>
                  <input id="gen-periods-day" type="number" min="2" max="14" value="8" oninput="onGenPeriodsChange()" class="w-full px-2.5 py-1.5 text-xs font-mono font-semibold border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
                <div>
                  <label class="block text-[11px] font-semibold text-slate-600 mb-1">Jam Hari Jumat</label>
                  <input id="gen-periods-friday" type="number" min="1" max="14" value="6" oninput="renderGenPreview()" class="w-full px-2.5 py-1.5 text-xs font-mono font-semibold border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>
              </div>
            </div>

            <!-- Pengaturan Waktu Istirahat 1x / 2x -->
            <div class="rounded-xl border border-amber-200 p-3.5 bg-amber-50/50 space-y-3">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 text-xs font-bold text-amber-950">
                  <i data-lucide="coffee" class="w-4 h-4 text-amber-700"></i>
                  <span>Waktu Istirahat</span>
                </div>
                <div class="inline-flex items-center gap-1 p-1 rounded-lg bg-amber-100/80 border border-amber-200">
                  <button type="button" id="gen-break-btn-1" onclick="setGenBreakCount(1)" class="px-3 py-1 text-xs font-bold rounded-md transition-all cursor-pointer whitespace-nowrap shrink-0 text-amber-900 hover:bg-white/70">
                    1x Istirahat
                  </button>
                  <button type="button" id="gen-break-btn-2" onclick="setGenBreakCount(2)" class="px-3 py-1 text-xs font-bold rounded-md transition-all cursor-pointer whitespace-nowrap shrink-0 bg-amber-600 text-white shadow-2xs">
                    2x Istirahat
                  </button>
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="rounded-lg bg-white border border-amber-200/80 p-2.5 space-y-2">
                  <div class="text-[11px] font-bold text-amber-900">Istirahat ke-1</div>
                  <div class="grid grid-cols-2 gap-2">
                    <div>
                      <label class="block text-[10px] font-semibold text-slate-600 mb-0.5">Setelah Jam Ke-</label>
                      <input id="gen-break1-after" type="number" min="1" max="13" value="3" oninput="onGenBreak1AfterChange()" class="w-full px-2 py-1 text-xs font-mono font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                    <div>
                      <label class="block text-[10px] font-semibold text-slate-600 mb-0.5">Durasi (Menit)</label>
                      <input id="gen-break1-minutes" type="number" min="5" max="60" value="15" oninput="renderGenPreview()" class="w-full px-2 py-1 text-xs font-mono font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                  </div>
                </div>

                <div id="gen-break2-box" class="rounded-lg bg-white border border-amber-200/80 p-2.5 space-y-2">
                  <div class="text-[11px] font-bold text-amber-900">Istirahat ke-2</div>
                  <div class="grid grid-cols-2 gap-2">
                    <div>
                      <label class="block text-[10px] font-semibold text-slate-600 mb-0.5">Setelah Jam Ke-</label>
                      <input id="gen-break2-after" type="number" min="2" max="13" value="6" oninput="renderGenPreview()" class="w-full px-2 py-1 text-xs font-mono font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                    <div>
                      <label class="block text-[10px] font-semibold text-slate-600 mb-0.5">Durasi (Menit)</label>
                      <input id="gen-break2-minutes" type="number" min="5" max="60" value="15" oninput="renderGenPreview()" class="w-full px-2 py-1 text-xs font-mono font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Mode Penyimpanan -->
            <div class="rounded-xl border border-slate-200 p-3 bg-white space-y-2">
              <div class="text-xs font-bold text-slate-800">Mode Penyimpanan Jadwal</div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <button type="button" id="gen-save-replace-btn" onclick="setGenSaveMode('replace')" class="px-3 py-2 rounded-xl border text-left text-xs transition-all flex items-start gap-2 bg-teal-50 border-teal-500 text-teal-950 font-semibold cursor-pointer">
                  <i id="gen-save-replace-icon" data-lucide="sparkles" class="w-3.5 h-3.5 text-teal-600 mt-0.5 shrink-0"></i>
                  <div>
                    <div class="font-bold">Ganti Jadwal Lama</div>
                    <div class="text-[10px] opacity-80">Susun ulang penuh jadwal kelas sasaran</div>
                  </div>
                </button>
                <button type="button" id="gen-save-merge-btn" onclick="setGenSaveMode('merge')" class="px-3 py-2 rounded-xl border text-left text-xs transition-all flex items-start gap-2 bg-white border-slate-200 text-slate-700 hover:bg-slate-50 cursor-pointer">
                  <i data-lucide="plus" class="w-3.5 h-3.5 text-teal-600 mt-0.5 shrink-0"></i>
                  <div>
                    <div class="font-bold">Isi Slot Kosong Saja</div>
                    <div class="text-[10px] opacity-80">Pertahankan jadwal yang sudah ada</div>
                  </div>
                </button>
              </div>
            </div>
          </div>

          <!-- Right Live Preview Column -->
          <div class="lg:col-span-5 rounded-xl border border-teal-200/80 bg-teal-50/35 p-3.5 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between gap-2 pb-2 border-b border-teal-200/70">
                <span class="text-xs font-bold text-teal-950">Pratinjau Susunan Jam Harian</span>
                <span id="gen-preview-count" class="text-[11px] font-mono tabular-nums font-bold text-teal-800">0 baris</span>
              </div>
              <div id="gen-preview-list" class="mt-2.5 space-y-1.5 max-h-[340px] overflow-y-auto pr-1"></div>
            </div>

            <div class="mt-3 pt-2.5 border-t border-teal-200/70 text-[11px] text-teal-900 space-y-0.5">
              <div class="flex justify-between">
                <span>Durasi Tatap Muka:</span>
                <span id="gen-summary-dur" class="font-mono font-bold tabular-nums">40 menit/JP</span>
              </div>
              <div class="flex justify-between">
                <span>Pola Istirahat:</span>
                <span id="gen-summary-break" class="font-mono font-bold tabular-nums">2x (15 + 15 mnt)</span>
              </div>
              <div class="flex justify-between">
                <span>Estimasi Jam Pulang:</span>
                <span id="gen-summary-end" class="font-mono font-bold tabular-nums">—</span>
              </div>
            </div>
          </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" onclick="closeGenerateModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">Batal</button>
          <button type="submit" id="gen-submit-btn" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 disabled:opacity-50 rounded-xl shadow-xs cursor-pointer">
            <i data-lucide="wand-2" class="w-4 h-4"></i>
            <span id="gen-submit-label">Generate &amp; Simpan Jadwal</span>
          </button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<!-- Popup Modal Add / Edit Schedule -->
<?php if ($canEditSchedule): ?>
  <div id="schedule-form" class="hidden fixed inset-0 z-50 bg-slate-900/35 backdrop-blur-xs flex items-center justify-center p-4 no-print">
    <div class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full overflow-hidden shadow-xl">
      <div class="px-5 py-3.5 bg-gradient-to-r from-teal-600 to-emerald-600 text-white flex items-center justify-between">
        <h3 id="sch-modal-title" class="text-sm sm:text-base font-bold">Tambah Jadwal Pelajaran</h3>
        <button type="button" onclick="closeScheduleForm()" class="p-1 text-white/80 hover:text-white rounded-lg transition-colors cursor-pointer">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <form onsubmit="saveSchedule(event)" class="p-5 space-y-3.5 max-h-[82vh] overflow-y-auto">
        <input type="hidden" id="sch-id">
        <div id="sch-error" class="hidden text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2"></div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Hari</label>
            <select id="sch-form-day" class="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
              <?php foreach ($days as $d): ?>
                <option value="<?= e($d) ?>"><?= e($d) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Waktu / Jam Pelajaran</label>
            <input id="sch-form-time" type="text" required placeholder="Contoh: 07:00 - 07:40" class="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>
        </div>

        <div>
          <div class="flex items-center justify-between mb-1">
            <label class="block text-xs font-semibold text-slate-700">Mata Pelajaran / Sesi</label>
            <button type="button" onclick="fillScheduleBreakPreset()" class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800 hover:text-amber-950 bg-amber-50 hover:bg-amber-100 border border-amber-200 px-2 py-0.5 rounded-md cursor-pointer">
              <i data-lucide="coffee" class="w-3 h-3"></i>
              Isi Slot Istirahat
            </button>
          </div>
          <select id="sch-form-subject" onchange="onScheduleSubjectChange()" class="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
            <?php foreach ($subjectItems as $sub): ?>
              <option value="<?= e($sub['name']) ?>"><?= e($sub['name']) ?><?= !empty($sub['group']) ? ' (' . e($sub['group']) . ')' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Guru Pengampu</label>
            <input id="sch-form-teacher" type="text" required placeholder="Nama lengkap guru pengampu..." class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Ruangan</label>
            <input id="sch-form-room" type="text" required placeholder="Contoh: Ruang X-A / Lab Komputer" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan KBM (Opsional)</label>
          <input id="sch-form-note" type="text" placeholder="Contoh: Jam Ke-1 (40 mnt) atau Waktu Istirahat..." class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500">
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" onclick="closeScheduleForm()" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">Batal</button>
          <button type="submit" id="sch-submit-btn" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 disabled:opacity-50 rounded-xl shadow-xs cursor-pointer">
            <i data-lucide="check" class="w-4 h-4"></i>
            <span id="sch-submit-label">Simpan Jadwal</span>
          </button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<script>
const SCH_DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const SCH_CLASSES = <?= json_encode(array_map(static fn (array $c): array => [
    'id' => (string)($c['id'] ?? ''),
    'name' => (string)($c['name'] ?? ''),
    'gradeLevel' => trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya',
], $classes), JSON_UNESCAPED_UNICODE) ?>;
const SCH_SUBJECT_ITEMS = <?= json_encode(array_map(static fn (array $s): array => [
    'id' => (string)($s['id'] ?? ''),
    'name' => (string)($s['name'] ?? ''),
    'teacherName' => (string)($s['teacherName'] ?? ''),
    'group' => (string)($s['group'] ?? ''),
    'hoursPerWeek' => (int)($s['hoursPerWeek'] ?? 2),
    'status' => (string)($s['status'] ?? 'Aktif'),
], $subjectItems), JSON_UNESCAPED_UNICODE) ?>;
const SCH_SCHEDULES = <?= json_encode(array_map(static fn (array $s): array => [
    'id' => (string)($s['id'] ?? ''),
    'classId' => (string)($s['classId'] ?? ''),
    'day' => (string)($s['day'] ?? 'Senin'),
    'timeSlot' => (string)($s['timeSlot'] ?? ''),
    'subject' => (string)($s['subject'] ?? ''),
    'teacherName' => (string)($s['teacherName'] ?? ''),
    'room' => (string)($s['room'] ?? ''),
    'note' => (string)($s['note'] ?? ''),
], $schedules), JSON_UNESCAPED_UNICODE) ?>;
const SCH_LOCK_CLASS = <?= $isLockClass ? 'true' : 'false' ?>;
const SCH_IS_READ_ONLY = <?= $isReadOnlyRole ? 'true' : 'false' ?>;
const SCH_CAN_EDIT = <?= $canEditSchedule ? 'true' : 'false' ?>;
const SCH_IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
const SCH_LOCK_TOOLTIP = <?= json_encode($schLockTooltip, JSON_UNESCAPED_UNICODE) ?>;

const SCH_DAY_THEMES = {
  Senin: {
    activeBtn: 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white shadow-sm',
    headerGrad: 'from-indigo-600 via-blue-600 to-cyan-600',
    colHeaderBg: 'bg-indigo-50/90 border-indigo-200/80',
    colHeaderText: 'text-indigo-950',
    border: 'border-indigo-200/80',
    timeCls: 'text-indigo-800 bg-indigo-50/90 border-indigo-200/80',
    rowHover: 'hover:bg-indigo-50/35'
  },
  Selasa: {
    activeBtn: 'bg-gradient-to-r from-teal-600 to-emerald-600 text-white shadow-sm',
    headerGrad: 'from-teal-600 via-emerald-600 to-cyan-600',
    colHeaderBg: 'bg-teal-50/90 border-teal-200/80',
    colHeaderText: 'text-teal-950',
    border: 'border-teal-200/80',
    timeCls: 'text-teal-800 bg-teal-50/90 border-teal-200/80',
    rowHover: 'hover:bg-teal-50/35'
  },
  Rabu: {
    activeBtn: 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-sm',
    headerGrad: 'from-amber-500 via-orange-500 to-rose-500',
    colHeaderBg: 'bg-amber-50/90 border-amber-200/80',
    colHeaderText: 'text-amber-950',
    border: 'border-amber-200/80',
    timeCls: 'text-amber-900 bg-amber-50/90 border-amber-200/80',
    rowHover: 'hover:bg-amber-50/35'
  },
  Kamis: {
    activeBtn: 'bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white shadow-sm',
    headerGrad: 'from-violet-600 via-purple-600 to-fuchsia-600',
    colHeaderBg: 'bg-violet-50/90 border-violet-200/80',
    colHeaderText: 'text-violet-950',
    border: 'border-violet-200/80',
    timeCls: 'text-violet-800 bg-violet-50/90 border-violet-200/80',
    rowHover: 'hover:bg-violet-50/35'
  },
  Jumat: {
    activeBtn: 'bg-gradient-to-r from-sky-600 to-cyan-600 text-white shadow-sm',
    headerGrad: 'from-sky-600 via-cyan-600 to-teal-500',
    colHeaderBg: 'bg-sky-50/90 border-sky-200/80',
    colHeaderText: 'text-sky-950',
    border: 'border-sky-200/80',
    timeCls: 'text-sky-800 bg-sky-50/90 border-sky-200/80',
    rowHover: 'hover:bg-sky-50/35'
  },
  Sabtu: {
    activeBtn: 'bg-gradient-to-r from-rose-500 to-pink-600 text-white shadow-sm',
    headerGrad: 'from-rose-600 via-pink-600 to-orange-500',
    colHeaderBg: 'bg-rose-50/90 border-rose-200/80',
    colHeaderText: 'text-rose-950',
    border: 'border-rose-200/80',
    timeCls: 'text-rose-800 bg-rose-50/90 border-rose-200/80',
    rowHover: 'hover:bg-rose-50/35'
  }
};

const SCH_SWATCHES = [
  { cellBg: 'bg-indigo-50/55 border-indigo-200/80 hover:border-indigo-300', titleText: 'text-indigo-950' },
  { cellBg: 'bg-emerald-50/55 border-emerald-200/80 hover:border-emerald-300', titleText: 'text-emerald-950' },
  { cellBg: 'bg-amber-50/55 border-amber-200/80 hover:border-amber-300', titleText: 'text-amber-950' },
  { cellBg: 'bg-violet-50/55 border-violet-200/80 hover:border-violet-300', titleText: 'text-violet-950' },
  { cellBg: 'bg-sky-50/55 border-sky-200/80 hover:border-sky-300', titleText: 'text-sky-950' },
  { cellBg: 'bg-rose-50/55 border-rose-200/80 hover:border-rose-300', titleText: 'text-rose-950' }
];

let schViewMode = 'column';
let currentDay = 'Senin';
let genActiveDays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
let genBreakCount = 2;
let genSaveMode = 'replace';

function schEscHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function schRefreshIcons() {
  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }
}

function schIsBreakItem(item) {
  const s = `${item?.subject || ''} ${item?.note || ''}`.toLowerCase();
  return /\b(istirahat|ishoma|break)\b/i.test(s);
}

function schGetSwatch(subj) {
  let hash = 0;
  const txt = String(subj || '');
  for (let i = 0; i < txt.length; i++) {
    hash = ((hash * 31) + txt.charCodeAt(i)) >>> 0;
  }
  return SCH_SWATCHES[hash % SCH_SWATCHES.length];
}

function schParseTimeRangeMinutes(slot) {
  const matches = Array.from(String(slot || '').matchAll(/(\d{1,2})[:.](\d{2})/g));
  if (matches.length === 0) return { start: 9999, end: 9999 };
  const start = Number(matches[0][1]) * 60 + Number(matches[0][2]);
  const end = matches.length >= 2 ? Number(matches[1][1]) * 60 + Number(matches[1][2]) : start;
  return { start, end };
}

function schFormatMinutesToHHMM(totalMinutes) {
  const clamped = ((Math.round(totalMinutes) % (24 * 60)) + 24 * 60) % (24 * 60);
  const hh = String(Math.floor(clamped / 60)).padStart(2, '0');
  const mm = String(clamped % 60).padStart(2, '0');
  return `${hh}:${mm}`;
}

function schParseHHMMToMinutes(value, fallbackMinutes = 7 * 60) {
  const m = String(value || '').match(/^(\d{1,2}):(\d{2})$/);
  if (!m) return fallbackMinutes;
  const hh = Math.min(23, Math.max(0, Number(m[1])));
  const mm = Math.min(59, Math.max(0, Number(m[2])));
  return hh * 60 + mm;
}

function schBuildDailyTimeline(opts) {
  const slots = [];
  const startMin = schParseHHMMToMinutes(opts.startTime, 7 * 60);
  const durLesson = Math.max(15, Math.min(180, Math.round(opts.minutesPerPeriod || 40)));
  const countPeriods = Math.max(1, Math.min(14, Math.round(opts.totalPeriods || 8)));
  const b1After = Math.max(1, Math.min(countPeriods, Math.round(opts.break1After || 3)));
  const b1Dur = Math.max(5, Math.min(90, Math.round(opts.break1Minutes || 15)));
  const b2After = Math.max(b1After + 1, Math.min(countPeriods, Math.round(opts.break2After || 6)));
  const b2Dur = Math.max(5, Math.min(90, Math.round(opts.break2Minutes || 15)));

  let cursor = startMin;
  for (let p = 1; p <= countPeriods; p++) {
    const lessonStart = schFormatMinutesToHHMM(cursor);
    const lessonEnd = schFormatMinutesToHHMM(cursor + durLesson);
    slots.push({
      kind: 'lesson',
      periodNumber: p,
      label: `Jam Ke-${p}`,
      timeSlot: `${lessonStart} - ${lessonEnd}`,
      durationMinutes: durLesson,
    });
    cursor += durLesson;

    if (p === b1After && p < countPeriods) {
      const brStart = schFormatMinutesToHHMM(cursor);
      const brEnd = schFormatMinutesToHHMM(cursor + b1Dur);
      slots.push({
        kind: 'break',
        breakNumber: 1,
        label: 'Istirahat 1',
        timeSlot: `${brStart} - ${brEnd}`,
        durationMinutes: b1Dur,
      });
      cursor += b1Dur;
    }

    if (opts.breakCount === 2 && p === b2After && p < countPeriods) {
      const brStart = schFormatMinutesToHHMM(cursor);
      const brEnd = schFormatMinutesToHHMM(cursor + b2Dur);
      slots.push({
        kind: 'break',
        breakNumber: 2,
        label: 'Istirahat 2',
        timeSlot: `${brStart} - ${brEnd}`,
        durationMinutes: b2Dur,
      });
      cursor += b2Dur;
    }
  }
  return slots;
}

function getActiveScheduleClassName() {
  const classId = document.getElementById('sch-class-filter')?.value || '';
  const found = SCH_CLASSES.find((c) => c.id === classId);
  return found ? found.name : 'Kelas';
}

function setScheduleViewMode(mode) {
  schViewMode = mode === 'list' ? 'list' : 'column';
  const btnCol = document.getElementById('sch-view-btn-column');
  const btnList = document.getElementById('sch-view-btn-list');
  const colCard = document.getElementById('sch-column-card');
  const listCard = document.getElementById('sch-table-card');
  const hint = document.getElementById('sch-column-hint');

  if (btnCol && btnList) {
    btnCol.className = schViewMode === 'column'
      ? 'inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer bg-teal-600 text-white shadow-xs'
      : 'inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/70';
    btnList.className = schViewMode === 'list'
      ? 'inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer bg-teal-600 text-white shadow-xs'
      : 'inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-white/70';
  }
  if (colCard) colCard.classList.toggle('hidden', schViewMode !== 'column');
  if (listCard) listCard.classList.toggle('hidden', schViewMode !== 'list');
  if (hint) hint.classList.toggle('hidden', schViewMode !== 'column');
  filterSchedules();
}

function applyDayThemeUI() {
  const theme = SCH_DAY_THEMES[currentDay] || SCH_DAY_THEMES.Senin;
  const card = document.getElementById('sch-table-card');
  const hdr = document.getElementById('sch-table-header');
  if (card) {
    card.className = (schViewMode === 'list' ? '' : 'hidden ') + 'bg-white border ' + theme.border + ' rounded-2xl overflow-hidden shadow-xs sch-fade-up sch-stagger-3';
  }
  if (hdr) {
    hdr.className = 'px-4 py-3 bg-gradient-to-r ' + theme.headerGrad + ' text-white flex flex-wrap items-center justify-between gap-2.5';
  }
  document.querySelectorAll('.sch-row').forEach((tr) => {
    if (tr.dataset.isBreak === '1') return;
    const chip = tr.querySelector('.sch-time-chip');
    if (chip) {
      chip.className = 'sch-time-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border font-mono tabular-nums text-xs font-bold ' + theme.timeCls;
    }
  });
}

function onScheduleGradeChange() {
  if (SCH_LOCK_CLASS) return;
  const grade = document.getElementById('sch-grade-filter').value;
  const classEl = document.getElementById('sch-class-filter');
  const prevClassId = classEl.value;
  const filtered = grade === 'ALL'
    ? SCH_CLASSES
    : SCH_CLASSES.filter((c) => c.gradeLevel === grade);

  classEl.innerHTML = '';
  if (filtered.length === 0) {
    const opt = document.createElement('option');
    opt.value = '';
    opt.textContent = 'Belum ada kelas';
    classEl.appendChild(opt);
    classEl.disabled = true;
  } else {
    classEl.disabled = false;
    filtered.forEach((c) => {
      const opt = document.createElement('option');
      opt.value = c.id;
      opt.textContent = `${c.name} (${c.gradeLevel})`;
      classEl.appendChild(opt);
    });
    classEl.value = filtered.some((c) => c.id === prevClassId) ? prevClassId : filtered[0].id;
  }
  filterSchedules();
}

function selectScheduleDay(day) {
  currentDay = day;
  if (schViewMode === 'column') {
    setScheduleViewMode('list');
    return;
  }
  filterSchedules();
}

function buildColumnMatrixRows(classId, q) {
  const slotMap = new Map();
  const classItems = SCH_SCHEDULES.filter((s) => s.classId === classId);
  for (const item of classItems) {
    const slotKey = (item.timeSlot || '').trim() || '07:00 - 07:40';
    if (q) {
      const blob = `${item.subject} ${item.teacherName} ${item.timeSlot} ${item.room} ${item.note || ''}`.toLowerCase();
      if (!blob.includes(q) && !schIsBreakItem(item)) continue;
    }
    if (!slotMap.has(slotKey)) slotMap.set(slotKey, {});
    const bucket = slotMap.get(slotKey);
    const d = item.day || 'Senin';
    if (!bucket[d]) bucket[d] = [];
    bucket[d].push(item);
  }

  const rows = Array.from(slotMap.entries())
    .map(([slot, byDay]) => {
      const allItems = SCH_DAYS.flatMap((d) => byDay[d] || []);
      const isBreakRow = allItems.length > 0 && allItems.every((it) => schIsBreakItem(it));
      return {
        timeSlot: slot,
        byDay,
        allItems,
        isBreakRow,
        sortKey: schParseTimeRangeMinutes(slot),
      };
    })
    .filter((r) => {
      if (!q) return true;
      return r.allItems.some((it) => !schIsBreakItem(it)) ||
        r.allItems.some((it) => `${it.subject} ${it.note || ''} ${it.timeSlot}`.toLowerCase().includes(q));
    })
    .sort((a, b) => a.sortKey.start - b.sortKey.start || a.sortKey.end - b.sortKey.end || a.timeSlot.localeCompare(b.timeSlot));

  let seq = 0;
  return rows.map((r) => {
    if (!r.isBreakRow) seq += 1;
    return {
      ...r,
      periodLabel: r.isBreakRow ? 'Istirahat' : `Jam Ke-${seq}`,
    };
  });
}

function openScheduleFormById(id) {
  const item = SCH_SCHEDULES.find((s) => s.id === id);
  if (item) openScheduleForm(item);
}

function renderColumnMatrix(classId, className, q, dayCounts, lessonCount) {
  const container = document.getElementById('sch-column-body');
  if (!container) return;
  const rows = buildColumnMatrixRows(classId, q);

  const badgeEl = document.getElementById('sch-col-count-badge');
  if (badgeEl) badgeEl.textContent = `${rows.length} Baris Waktu · ${lessonCount} Sesi KBM`;
  const clsEl = document.getElementById('sch-col-class-label');
  if (clsEl) clsEl.textContent = className;

  if (rows.length === 0) {
    let emptyBtns = '';
    if (SCH_CAN_EDIT && classId && !q) {
      emptyBtns = `
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
          <button type="button" onclick="openGenerateModal()" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-amber-950 bg-amber-300 hover:bg-amber-200 rounded-xl shadow-xs cursor-pointer">
            <i data-lucide="wand-2" class="w-4 h-4"></i>
            <span>Generate Jadwal Otomatis</span>
          </button>
          <button type="button" onclick="openScheduleForm()" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 rounded-xl shadow-xs cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Manual</span>
          </button>
        </div>`;
    }
    container.innerHTML = `
      <div class="py-12 px-4 text-center">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-teal-500 to-emerald-500 text-white flex items-center justify-center mx-auto mb-3 shadow-sm">
          <i data-lucide="columns-3" class="w-6 h-6"></i>
        </div>
        <div class="text-sm font-bold text-slate-900">Belum ada jadwal kolom KBM untuk kelas ${schEscHtml(className)}</div>
        <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
          ${q
            ? 'Tidak ada jadwal yang cocok dengan pencarian Anda. Ubah kata kunci atau kosongkan kolom cari.'
            : 'Klik "Generate Jadwal" untuk menyusun otomatis kolom Senin–Sabtu lengkap dengan durasi tatap muka dan waktu istirahat 1x atau 2x.'}
        </p>
        ${emptyBtns}
      </div>`;
    schRefreshIcons();
    return rows.length;
  }

  let headerCols = '';
  for (const d of SCH_DAYS) {
    const t = SCH_DAY_THEMES[d] || SCH_DAY_THEMES.Senin;
    headerCols += `
      <th class="py-2.5 px-2.5 text-left font-bold border-r last:border-r-0 border-slate-200 min-w-[140px] ${t.colHeaderBg} ${t.colHeaderText}">
        <div class="flex items-center justify-between gap-1.5">
          <span>${schEscHtml(d)}</span>
          <span class="font-mono tabular-nums text-[10px] font-semibold opacity-75">${dayCounts[d] || 0} sesi</span>
        </div>
      </th>`;
  }

  let bodyHtml = '';
  for (const row of rows) {
    if (row.isBreakRow) {
      const firstBreak = row.allItems[0];
      const breakLabel = firstBreak?.subject || 'Istirahat';
      const breakNote = firstBreak?.note || '';
      let breakActions = '';
      if (SCH_CAN_EDIT && firstBreak) {
        const delBtn = SCH_IS_ADMIN
          ? `<button type="button" onclick="deleteSchedule('${schEscHtml(firstBreak.id)}')" title="Hapus slot istirahat ini" class="p-1 text-rose-600 hover:bg-rose-100 rounded-lg transition-colors cursor-pointer"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>`
          : `<button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="p-1 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"><i data-lucide="lock" class="w-3.5 h-3.5"></i></button>`;
        breakActions = `
          <button type="button" onclick="openScheduleFormById('${schEscHtml(firstBreak.id)}')" title="Edit slot istirahat" class="p-1 text-amber-800 hover:bg-amber-200/60 rounded-lg transition-colors cursor-pointer">
            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
          </button>
          ${delBtn}`;
      }
      bodyHtml += `
        <tr class="bg-amber-50/75">
          <td class="sticky left-0 z-10 bg-amber-50 py-2.5 px-3 border-r border-amber-200/80 whitespace-nowrap align-middle">
            <div class="font-bold text-amber-900 inline-flex items-center gap-1">
              <i data-lucide="coffee" class="w-3.5 h-3.5 text-amber-700 shrink-0"></i>
              <span>${schEscHtml(breakLabel)}</span>
            </div>
            <div class="font-mono tabular-nums text-[11px] font-semibold text-amber-800/90 mt-0.5">${schEscHtml(row.timeSlot)}</div>
          </td>
          <td colspan="6" class="py-2.5 px-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2 text-amber-950 font-semibold">
                <i data-lucide="coffee" class="w-4 h-4 text-amber-700 shrink-0"></i>
                <span>${schEscHtml(breakLabel)}</span>
                <span class="text-amber-800/80 font-normal">·</span>
                <span class="font-mono tabular-nums text-amber-900">${schEscHtml(row.timeSlot)}</span>
                ${breakNote ? `<span class="text-amber-800/80 font-normal">·</span><span class="text-[11px] text-amber-800 font-normal">${schEscHtml(breakNote)}</span>` : ''}
              </div>
              <div class="flex items-center gap-1.5 no-print">
                <span class="text-[11px] text-amber-800/80 font-mono tabular-nums">${row.allItems.length} hari</span>
                ${breakActions}
              </div>
            </div>
          </td>
        </tr>`;
      continue;
    }

    let dayCellsHtml = '';
    for (const d of SCH_DAYS) {
      const cellItems = row.byDay[d] || [];
      if (cellItems.length > 0) {
        let cardsHtml = '';
        for (const item of cellItems) {
          const isBrk = schIsBreakItem(item);
          const sw = schGetSwatch(item.subject);
          let actionHtml = '';
          if (SCH_IS_READ_ONLY) {
            actionHtml = `<span title="${schEscHtml(SCH_LOCK_TOOLTIP)}" class="p-0.5 text-slate-400"><i data-lucide="lock" class="w-3 h-3"></i></span>`;
          } else {
            const delBtn = SCH_IS_ADMIN
              ? `<button type="button" onclick="deleteSchedule('${schEscHtml(item.id)}')" title="Hapus sesi jadwal" class="p-1 text-rose-600 hover:bg-white rounded-md transition-colors cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>`
              : `<button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="p-1 text-slate-400 bg-slate-100/80 rounded-md cursor-not-allowed opacity-75"><i data-lucide="lock" class="w-3 h-3"></i></button>`;
            actionHtml = `
              <button type="button" onclick="openScheduleFormById('${schEscHtml(item.id)}')" title="Edit sesi jadwal" class="p-1 text-indigo-600 hover:bg-white rounded-md transition-colors cursor-pointer">
                <i data-lucide="edit-3" class="w-3 h-3"></i>
              </button>
              ${delBtn}`;
          }
          cardsHtml += `
            <div title="${schEscHtml(isBrk ? item.subject : `${item.subject} — ${item.teacherName} (${item.room})`)}" class="group relative rounded-xl border px-2.5 py-2 transition-colors ${isBrk ? 'bg-amber-50 border-amber-200 text-amber-950' : sw.cellBg}">
              <div class="flex items-center justify-between gap-1">
                <div class="font-bold text-xs leading-snug line-clamp-2 ${isBrk ? 'text-amber-950' : sw.titleText}">
                  ${schEscHtml(item.subject)}
                </div>
                <div class="flex items-center gap-0.5 shrink-0 no-print">
                  ${actionHtml}
                </div>
              </div>
            </div>`;
        }
        dayCellsHtml += `<td class="p-1.5 border-r last:border-r-0 border-slate-200 align-top"><div class="space-y-1.5">${cardsHtml}</div></td>`;
      } else if (SCH_CAN_EDIT) {
        dayCellsHtml += `
          <td class="p-1.5 border-r last:border-r-0 border-slate-200 align-top">
            <button type="button" onclick="openScheduleForm(null, '${schEscHtml(d)}', '${schEscHtml(row.timeSlot)}')" title="Tambah jadwal ${schEscHtml(d)} (${schEscHtml(row.timeSlot)})" class="w-full min-h-[38px] rounded-xl border border-dashed border-slate-200 hover:border-teal-400 hover:bg-teal-50/40 text-slate-400 hover:text-teal-700 flex items-center justify-center gap-1 text-[11px] font-medium transition-colors cursor-pointer no-print">
              <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              <span>Isi</span>
            </button>
          </td>`;
      } else {
        dayCellsHtml += `<td class="p-1.5 border-r last:border-r-0 border-slate-200 align-top"><div class="min-h-[44px] flex items-center justify-center text-slate-300">—</div></td>`;
      }
    }

    bodyHtml += `
      <tr class="hover:bg-slate-50/50 transition-colors">
        <td class="sticky left-0 z-10 bg-white py-2.5 px-3 border-r border-slate-200 whitespace-nowrap align-top">
          <div class="text-[11px] font-bold text-teal-800">${schEscHtml(row.periodLabel)}</div>
          <div class="mt-0.5 font-mono tabular-nums text-xs font-bold text-slate-800 inline-flex items-center gap-1">
            <i data-lucide="clock" class="w-3 h-3 text-slate-400 shrink-0"></i>
            <span>${schEscHtml(row.timeSlot)}</span>
          </div>
        </td>
        ${dayCellsHtml}
      </tr>`;
  }

  container.innerHTML = `
    <div class="overflow-x-auto">
      <table class="w-full min-w-[980px] border-collapse text-xs">
        <thead>
          <tr class="border-b border-slate-200 bg-slate-50">
            <th class="sticky left-0 z-10 bg-slate-50 py-3 px-3 text-left font-bold text-slate-800 border-r border-slate-200 w-36 whitespace-nowrap">Jam &amp; Waktu</th>
            ${headerCols}
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">${bodyHtml}</tbody>
      </table>
    </div>`;
  schRefreshIcons();
  return rows.length;
}

function filterSchedules() {
  const classId = document.getElementById('sch-class-filter').value;
  const className = getActiveScheduleClassName();
  const q = (document.getElementById('sch-search').value || '').trim().toLowerCase();

  const tbody = document.getElementById('sch-tbody');
  if (tbody) {
    const emptyRow = document.getElementById('sch-empty-row');
    const trList = Array.from(tbody.querySelectorAll('.sch-row'));
    trList.sort((a, b) => {
      const ta = schParseTimeRangeMinutes(a.dataset.time || '');
      const tb = schParseTimeRangeMinutes(b.dataset.time || '');
      return ta.start - tb.start || ta.end - tb.end || (a.dataset.time || '').localeCompare(b.dataset.time || '');
    });
    for (const tr of trList) {
      if (emptyRow) tbody.insertBefore(tr, emptyRow);
      else tbody.appendChild(tr);
    }
  }

  let visible = 0;
  let totalLessonSessions = 0;
  const dayCounts = { Senin: 0, Selasa: 0, Rabu: 0, Kamis: 0, Jumat: 0, Sabtu: 0 };
  const subjSet = new Set();
  const teacherSet = new Set();

  document.querySelectorAll('.sch-row').forEach((tr) => {
    const matchClass = tr.dataset.classId === classId;
    const rowDay = tr.dataset.day || 'Senin';
    const isBrk = tr.dataset.isBreak === '1';
    if (matchClass && !isBrk) {
      totalLessonSessions++;
      if (rowDay in dayCounts) dayCounts[rowDay]++;
      const subj = (tr.dataset.subject || '').trim();
      const teach = (tr.dataset.teacher || '').trim();
      if (subj) subjSet.add(subj);
      if (teach && teach !== '—' && teach !== 'Belum ditentukan') teacherSet.add(teach);
    }

    const matchDay = rowDay === currentDay;
    const matchQ = !q || (tr.dataset.search || '').includes(q);
    const show = matchClass && matchDay && matchQ;
    tr.classList.toggle('hidden', !show);
    if (show) {
      visible++;
      const noCell = tr.querySelector('.sch-no');
      if (noCell) noCell.textContent = String(visible);
    }
  });

  document.querySelectorAll('.sch-day-btn').forEach((btn) => {
    const d = btn.dataset.day || 'Senin';
    const active = schViewMode === 'list' && d === currentDay;
    const theme = SCH_DAY_THEMES[d] || SCH_DAY_THEMES.Senin;
    btn.className = active
      ? 'sch-day-btn inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer ' + theme.activeBtn
      : 'sch-day-btn inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200/80';
    btn.title = schViewMode === 'column' ? `Buka tampilan harian hari ${d}` : `Lihat jadwal hari ${d}`;
    const cntEl = btn.querySelector('.sch-day-cnt');
    if (cntEl) {
      cntEl.textContent = String(dayCounts[d] ?? 0);
      cntEl.className = active
        ? 'sch-day-cnt font-mono tabular-nums text-[10px] px-1.5 py-0.5 rounded-md bg-white/25 text-white'
        : 'sch-day-cnt font-mono tabular-nums text-[10px] px-1.5 py-0.5 rounded-md bg-white text-slate-600 border border-slate-200/70';
    }
  });

  const colRowCount = renderColumnMatrix(classId, className, q, dayCounts, totalLessonSessions) || 0;
  applyDayThemeUI();

  const emptyRowEl = document.getElementById('sch-empty-row');
  if (emptyRowEl) emptyRowEl.classList.toggle('hidden', visible > 0);

  const setTxt = (id, txt) => {
    const el = document.getElementById(id);
    if (el) el.textContent = txt;
  };
  setTxt('sch-active-day-label', currentDay);
  setTxt('sch-active-day-desc', currentDay);
  setTxt('sch-active-class-label', className);
  setTxt('sch-hero-class-name', className);
  setTxt('sch-kpi-class-label', className);
  setTxt('sch-empty-day', currentDay);
  setTxt('sch-empty-class', className);
  setTxt('sch-count-badge', `${visible} Sesi`);
  setTxt('sch-kpi-total-class', String(totalLessonSessions));
  setTxt('sch-kpi-day-title', schViewMode === 'column' ? 'Baris Jam Waktu' : `Sesi Hari ${currentDay}`);
  setTxt('sch-kpi-day-count', String(schViewMode === 'column' ? colRowCount : visible));
  setTxt('sch-kpi-day-sub', schViewMode === 'column' ? 'Slot jam & istirahat' : 'Jam pelajaran aktif');
  setTxt('sch-kpi-subject-count', String(subjSet.size));
  setTxt('sch-kpi-teacher-count', String(teacherSet.size));
}

function onScheduleSubjectChange() {
  const subj = document.getElementById('sch-form-subject')?.value || '';
  const found = SCH_SUBJECT_ITEMS.find((s) => s.name === subj);
  if (found && found.teacherName) {
    document.getElementById('sch-form-teacher').value = found.teacherName;
  }
}

function fillScheduleBreakPreset() {
  const subjSel = document.getElementById('sch-form-subject');
  if (subjSel) {
    if (!Array.from(subjSel.options).some((o) => o.value === 'Istirahat 1')) {
      const opt = document.createElement('option');
      opt.value = 'Istirahat 1';
      opt.textContent = 'Istirahat 1';
      subjSel.appendChild(opt);
    }
    subjSel.value = 'Istirahat 1';
  }
  const teachEl = document.getElementById('sch-form-teacher');
  const roomEl = document.getElementById('sch-form-room');
  const noteEl = document.getElementById('sch-form-note');
  if (teachEl) teachEl.value = '—';
  if (roomEl) roomEl.value = 'Area Sekolah';
  if (noteEl) noteEl.value = 'Waktu Istirahat';
}

function openScheduleForm(item = null, presetDay = null, presetTime = null) {
  if (SCH_IS_READ_ONLY || !SCH_CAN_EDIT) return;
  const modal = document.getElementById('schedule-form');
  if (!modal) return;
  const className = getActiveScheduleClassName();
  const activeDay = item ? item.day : (presetDay || currentDay);
  document.getElementById('sch-modal-title').textContent = (item ? 'Edit Jadwal Pelajaran' : 'Tambah Jadwal Pelajaran') + ` — ${activeDay} (${className})`;
  document.getElementById('sch-submit-label').textContent = item ? 'Simpan Perubahan' : 'Simpan Jadwal';
  document.getElementById('sch-id').value = item ? item.id : '';
  document.getElementById('sch-form-day').value = activeDay;
  document.getElementById('sch-form-time').value = item ? item.timeSlot : (presetTime || '07:00 - 07:40');

  const subjSel = document.getElementById('sch-form-subject');
  const defaultSubj = item ? item.subject : (SCH_SUBJECT_ITEMS[0]?.name || 'Matematika');
  if (!Array.from(subjSel.options).some((o) => o.value === defaultSubj) && defaultSubj) {
    const opt = document.createElement('option');
    opt.value = defaultSubj;
    opt.textContent = defaultSubj;
    subjSel.appendChild(opt);
  }
  subjSel.value = defaultSubj;

  if (item) {
    document.getElementById('sch-form-teacher').value = item.teacherName || '';
  } else {
    const matched = SCH_SUBJECT_ITEMS.find((s) => s.name === defaultSubj);
    document.getElementById('sch-form-teacher').value = matched?.teacherName || '';
  }
  document.getElementById('sch-form-room').value = item ? item.room : (className && className !== 'Kelas' ? `Ruang ${className}` : 'Ruang Kelas');
  document.getElementById('sch-form-note').value = item ? (item.note || '') : '';
  document.getElementById('sch-error').classList.add('hidden');
  modal.classList.remove('hidden');
  schRefreshIcons();
}

function closeScheduleForm() {
  const modal = document.getElementById('schedule-form');
  if (modal) modal.classList.add('hidden');
}

async function saveSchedule(e) {
  if (e) e.preventDefault();
  if (SCH_IS_READ_ONLY || !SCH_CAN_EDIT) return;
  const id = document.getElementById('sch-id').value;
  const classId = document.getElementById('sch-class-filter').value;
  const day = document.getElementById('sch-form-day').value;
  const timeSlot = document.getElementById('sch-form-time').value.trim();
  const subject = document.getElementById('sch-form-subject').value.trim();
  const teacherName = document.getElementById('sch-form-teacher').value.trim();
  const room = document.getElementById('sch-form-room').value.trim();
  const note = document.getElementById('sch-form-note').value.trim();
  const errBox = document.getElementById('sch-error');
  const btn = document.getElementById('sch-submit-btn');

  if (!classId || !timeSlot || !subject || !teacherName || !room) {
    errBox.textContent = 'Semua kolom utama wajib diisi dengan benar.';
    errBox.classList.remove('hidden');
    return;
  }

  const action = id ? 'schedules_update' : 'schedules_create';
  if (btn) btn.disabled = true;
  try {
    await SKSD.post(action, { id, classId, day, timeSlot, subject, teacherName, room, note });
    SKSD.toast(id ? 'Jadwal pelajaran berhasil diperbarui.' : 'Jadwal pelajaran berhasil ditambahkan.', 'success');
    closeScheduleForm();
    setTimeout(() => SKSD.reloadWithMenu('jadwal'), 350);
  } catch (err) {
    errBox.textContent = err.message || 'Gagal menyimpan jadwal pelajaran.';
    errBox.classList.remove('hidden');
  } finally {
    if (btn) btn.disabled = false;
  }
}

/* ==================== AUTO-GENERATE SCHEDULE MODAL ==================== */
function getGenTargetClasses() {
  const scope = document.getElementById('gen-target-scope')?.value || 'all';
  const classId = document.getElementById('sch-class-filter')?.value || '';
  const grade = document.getElementById('sch-grade-filter')?.value || '';
  const curr = SCH_CLASSES.find((c) => c.id === classId);
  if (scope === 'all') {
    return SCH_CLASSES.length > 0 ? SCH_CLASSES : (curr ? [curr] : []);
  }
  if (scope === 'grade') {
    const byGrade = SCH_CLASSES.filter((c) => c.gradeLevel === grade);
    return byGrade.length > 0 ? byGrade : (curr ? [curr] : []);
  }
  return curr ? [curr] : [];
}

function updateGenScopeHint() {
  const scope = document.getElementById('gen-target-scope')?.value || 'all';
  const grade = document.getElementById('sch-grade-filter')?.value || '';
  const className = getActiveScheduleClassName();
  const gradeCount = SCH_CLASSES.filter((c) => c.gradeLevel === grade).length;
  const allGrades = Array.from(new Set(SCH_CLASSES.map((c) => c.gradeLevel))).join(', ');
  const hintEl = document.getElementById('gen-scope-hint');
  if (!hintEl) return;
  if (scope === 'all') {
    hintEl.textContent = `Berlaku untuk seluruh ${SCH_CLASSES.length} kelas di semua tingkat (${allGrades}).`;
  } else if (scope === 'grade') {
    hintEl.textContent = `Berlaku untuk ${gradeCount} kelas pada tingkat ${grade}.`;
  } else {
    hintEl.textContent = `Hanya diterapkan untuk kelas ${className}.`;
  }
}

function onGenTargetScopeChange() {
  updateGenScopeHint();
  refreshGenSaveModeUI();
}

function getGenCanUseReplaceMode() {
  const targets = getGenTargetClasses();
  const ids = new Set(targets.map((c) => c.id));
  const hasExisting = SCH_SCHEDULES.some((s) => ids.has(s.classId));
  return SCH_IS_ADMIN || !hasExisting;
}

function refreshGenSaveModeUI() {
  const canReplace = getGenCanUseReplaceMode();
  if (!canReplace && genSaveMode === 'replace') {
    genSaveMode = 'merge';
  }
  const repBtn = document.getElementById('gen-save-replace-btn');
  const mergeBtn = document.getElementById('gen-save-merge-btn');
  const repIcon = document.getElementById('gen-save-replace-icon');
  if (repBtn) {
    repBtn.disabled = !canReplace;
    repBtn.title = !canReplace ? 'Terkunci — mengganti jadwal yang sudah ada hanya untuk akun Administrator' : '';
    if (!canReplace) {
      repBtn.className = 'px-3 py-2 rounded-xl border text-left text-xs transition-all flex items-start gap-2 bg-slate-100 border-slate-200 text-slate-400 cursor-not-allowed opacity-75';
      if (repIcon) repIcon.setAttribute('data-lucide', 'lock');
    } else {
      repBtn.className = genSaveMode === 'replace'
        ? 'px-3 py-2 rounded-xl border text-left text-xs transition-all flex items-start gap-2 bg-teal-50 border-teal-500 text-teal-950 font-semibold cursor-pointer'
        : 'px-3 py-2 rounded-xl border text-left text-xs transition-all flex items-start gap-2 bg-white border-slate-200 text-slate-700 hover:bg-slate-50 cursor-pointer';
      if (repIcon) {
        repIcon.setAttribute('data-lucide', 'sparkles');
        repIcon.classList.add('text-teal-600');
      }
    }
  }
  if (mergeBtn) {
    const active = genSaveMode === 'merge' || !canReplace;
    mergeBtn.className = active
      ? 'px-3 py-2 rounded-xl border text-left text-xs transition-all flex items-start gap-2 cursor-pointer bg-teal-50 border-teal-500 text-teal-950 font-semibold'
      : 'px-3 py-2 rounded-xl border text-left text-xs transition-all flex items-start gap-2 cursor-pointer bg-white border-slate-200 text-slate-700 hover:bg-slate-50';
  }
  schRefreshIcons();
}

function setGenSaveMode(mode) {
  if (mode === 'replace' && !getGenCanUseReplaceMode()) return;
  genSaveMode = mode === 'merge' ? 'merge' : 'replace';
  refreshGenSaveModeUI();
}

function setGenBreakCount(cnt) {
  genBreakCount = cnt === 1 ? 1 : 2;
  const b1Btn = document.getElementById('gen-break-btn-1');
  const b2Btn = document.getElementById('gen-break-btn-2');
  const b2Box = document.getElementById('gen-break2-box');
  if (b1Btn) {
    b1Btn.className = genBreakCount === 1
      ? 'px-3 py-1 text-xs font-bold rounded-md transition-all cursor-pointer whitespace-nowrap shrink-0 bg-amber-600 text-white shadow-2xs'
      : 'px-3 py-1 text-xs font-bold rounded-md transition-all cursor-pointer whitespace-nowrap shrink-0 text-amber-900 hover:bg-white/70';
  }
  if (b2Btn) {
    b2Btn.className = genBreakCount === 2
      ? 'px-3 py-1 text-xs font-bold rounded-md transition-all cursor-pointer whitespace-nowrap shrink-0 bg-amber-600 text-white shadow-2xs'
      : 'px-3 py-1 text-xs font-bold rounded-md transition-all cursor-pointer whitespace-nowrap shrink-0 text-amber-900 hover:bg-white/70';
  }
  if (b2Box) b2Box.classList.toggle('hidden', genBreakCount !== 2);
  if (genBreakCount === 2) {
    const b1 = Number(document.getElementById('gen-break1-after').value || 3);
    const b2El = document.getElementById('gen-break2-after');
    const maxP = Math.max(2, Number(document.getElementById('gen-periods-day').value || 8) - 1);
    if (Number(b2El.value || 6) <= b1) {
      b2El.value = String(Math.min(maxP, b1 + 2));
    }
  }
  renderGenPreview();
}

function onGenPeriodsChange() {
  const pEl = document.getElementById('gen-periods-day');
  const fEl = document.getElementById('gen-periods-friday');
  const b1El = document.getElementById('gen-break1-after');
  const b2El = document.getElementById('gen-break2-after');
  const p = Math.max(2, Math.min(14, Number(pEl.value || 8)));
  if (Number(b1El.value) >= p) b1El.value = String(Math.max(1, p - 1));
  if (Number(b2El.value) >= p) b2El.value = String(Math.max(2, p - 1));
  if (Number(fEl.value) > p) fEl.value = String(p);
  renderGenPreview();
}

function onGenBreak1AfterChange() {
  const p = Math.max(2, Math.min(14, Number(document.getElementById('gen-periods-day').value || 8)));
  const b1El = document.getElementById('gen-break1-after');
  const b2El = document.getElementById('gen-break2-after');
  const b1 = Math.max(1, Math.min(p - 1, Number(b1El.value || 3)));
  if (Number(b2El.value) <= b1) b2El.value = String(Math.min(p - 1, b1 + 1));
  renderGenPreview();
}

function toggleGenDay(day) {
  if (genActiveDays.includes(day)) {
    genActiveDays = genActiveDays.filter((d) => d !== day);
  } else {
    genActiveDays = SCH_DAYS.filter((d) => d === day || genActiveDays.includes(d));
  }
  document.querySelectorAll('.gen-day-btn').forEach((btn) => {
    const active = genActiveDays.includes(btn.dataset.genDay);
    btn.className = active
      ? 'gen-day-btn px-3 py-1.5 text-xs font-bold rounded-xl border transition-all cursor-pointer whitespace-nowrap shrink-0 bg-teal-600 text-white border-teal-600 shadow-2xs'
      : 'gen-day-btn px-3 py-1.5 text-xs font-bold rounded-xl border transition-all cursor-pointer whitespace-nowrap shrink-0 bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100';
  });
  const cntEl = document.getElementById('gen-days-count');
  if (cntEl) cntEl.textContent = String(genActiveDays.length);
}

function renderGenPreview() {
  const startTime = document.getElementById('gen-start-time')?.value || '07:00';
  const lessonMinutes = Math.max(15, Number(document.getElementById('gen-lesson-minutes')?.value || 40));
  const periodsPerDay = Math.max(2, Math.min(14, Number(document.getElementById('gen-periods-day')?.value || 8)));
  const b1After = Math.max(1, Number(document.getElementById('gen-break1-after')?.value || 3));
  const b1Dur = Math.max(5, Number(document.getElementById('gen-break1-minutes')?.value || 15));
  const b2After = Math.max(b1After + 1, Number(document.getElementById('gen-break2-after')?.value || 6));
  const b2Dur = Math.max(5, Number(document.getElementById('gen-break2-minutes')?.value || 15));

  const timeline = schBuildDailyTimeline({
    startTime,
    minutesPerPeriod: lessonMinutes,
    totalPeriods: periodsPerDay,
    breakCount: genBreakCount,
    break1After: b1After,
    break1Minutes: b1Dur,
    break2After: b2After,
    break2Minutes: b2Dur,
  });

  const listEl = document.getElementById('gen-preview-list');
  if (listEl) {
    listEl.innerHTML = timeline.map((slot) => {
      if (slot.kind === 'break') {
        return `
          <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border text-xs bg-amber-100/80 border-amber-200 text-amber-950 font-semibold">
            <div class="flex items-center gap-1.5 min-w-0">
              <i data-lucide="coffee" class="w-3.5 h-3.5 text-amber-700 shrink-0"></i>
              <span class="truncate font-semibold">${schEscHtml(slot.label)}</span>
            </div>
            <div class="font-mono tabular-nums text-[11px] font-bold shrink-0">${schEscHtml(slot.timeSlot)}</div>
          </div>`;
      }
      return `
        <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border text-xs bg-white border-slate-200/90 text-slate-800">
          <div class="flex items-center gap-1.5 min-w-0">
            <span class="w-5 h-5 rounded bg-teal-100 text-teal-800 font-mono tabular-nums text-[10px] font-bold flex items-center justify-center shrink-0">${slot.periodNumber}</span>
            <span class="truncate font-semibold">${schEscHtml(slot.label)}</span>
          </div>
          <div class="font-mono tabular-nums text-[11px] font-bold shrink-0">${schEscHtml(slot.timeSlot)}</div>
        </div>`;
    }).join('');
  }

  const countEl = document.getElementById('gen-preview-count');
  if (countEl) countEl.textContent = `${timeline.length} baris`;
  const durEl = document.getElementById('gen-summary-dur');
  if (durEl) durEl.textContent = `${lessonMinutes} menit/JP`;
  const brEl = document.getElementById('gen-summary-break');
  if (brEl) brEl.textContent = genBreakCount === 1 ? `1x (${b1Dur} mnt)` : `2x (${b1Dur} + ${b2Dur} mnt)`;
  const endEl = document.getElementById('gen-summary-end');
  if (endEl) {
    const last = timeline[timeline.length - 1]?.timeSlot || '';
    endEl.textContent = last.split('-')[1]?.trim() || '—';
  }
  schRefreshIcons();
}

function openGenerateModal() {
  if (SCH_IS_READ_ONLY || !SCH_CAN_EDIT) return;
  const modal = document.getElementById('schedule-generate-modal');
  if (!modal) return;
  const className = getActiveScheduleClassName();
  const grade = document.getElementById('sch-grade-filter')?.value || '';
  const gradeCount = SCH_CLASSES.filter((c) => c.gradeLevel === grade).length;
  const allGrades = Array.from(new Set(SCH_CLASSES.map((c) => c.gradeLevel))).join(', ');
  const optAll = document.getElementById('gen-opt-all');
  const optGrade = document.getElementById('gen-opt-grade');
  const optCurr = document.getElementById('gen-opt-current');
  if (optAll) optAll.textContent = `Semua Tingkat Kelas (${SCH_CLASSES.length} kelas · ${allGrades})`;
  if (optGrade) optGrade.textContent = `Semua Kelas Tingkat ${grade} (${gradeCount} kelas)`;
  if (optCurr) optCurr.textContent = `Kelas Terpilih (${className})`;
  document.getElementById('gen-sch-error').classList.add('hidden');
  updateGenScopeHint();
  genSaveMode = getGenCanUseReplaceMode() ? 'replace' : 'merge';
  refreshGenSaveModeUI();
  setGenBreakCount(genBreakCount);
  renderGenPreview();
  modal.classList.remove('hidden');
  schRefreshIcons();
}

function closeGenerateModal() {
  const modal = document.getElementById('schedule-generate-modal');
  if (modal) modal.classList.add('hidden');
}

async function submitGenerateSchedule(e) {
  if (e) e.preventDefault();
  if (SCH_IS_READ_ONLY || !SCH_CAN_EDIT) return;

  const errBox = document.getElementById('gen-sch-error');
  const btn = document.getElementById('gen-submit-btn');
  const lbl = document.getElementById('gen-submit-label');
  errBox.classList.add('hidden');

  const targetClasses = getGenTargetClasses();
  if (targetClasses.length === 0) {
    errBox.textContent = 'Pilih minimal satu kelas tujuan terlebih dahulu.';
    errBox.classList.remove('hidden');
    return;
  }
  if (genActiveDays.length === 0) {
    errBox.textContent = 'Pilih minimal satu hari aktif KBM.';
    errBox.classList.remove('hidden');
    return;
  }

  const startTime = document.getElementById('gen-start-time').value || '07:00';
  const lessonMinutes = Math.max(15, Number(document.getElementById('gen-lesson-minutes').value || 40));
  const periodsPerDay = Math.max(2, Math.min(14, Number(document.getElementById('gen-periods-day').value || 8)));
  const fridayPeriods = Math.max(1, Math.min(periodsPerDay, Number(document.getElementById('gen-periods-friday').value || 6)));
  const b1After = Math.max(1, Number(document.getElementById('gen-break1-after').value || 3));
  const b1Dur = Math.max(5, Number(document.getElementById('gen-break1-minutes').value || 15));
  const b2After = Math.max(1, Number(document.getElementById('gen-break2-after').value || 6));
  const b2Dur = Math.max(5, Number(document.getElementById('gen-break2-minutes').value || 15));
  const fillMode = document.getElementById('gen-fill-mode').value;

  if (genBreakCount === 2 && b2After <= b1After) {
    errBox.textContent = 'Posisi Istirahat ke-2 harus setelah Istirahat ke-1.';
    errBox.classList.remove('hidden');
    return;
  }

  const effectiveSaveMode = getGenCanUseReplaceMode() ? genSaveMode : 'merge';
  const subjectPool = SCH_SUBJECT_ITEMS.filter((s) => (s.status || 'Aktif') !== 'Nonaktif');

  const existingSlotSet = new Set(
    SCH_SCHEDULES.map((s) => `${s.classId}__${s.day}__${(s.timeSlot || '').trim()}`)
  );
  const teacherBusyMap = new Map();
  const targetIdSet = new Set(targetClasses.map((c) => c.id));
  for (const s of SCH_SCHEDULES) {
    if (effectiveSaveMode === 'replace' && targetIdSet.has(s.classId)) continue;
    const tName = (s.teacherName || '').trim().toLowerCase();
    if (!tName || tName === '—' || tName === 'belum ditentukan') continue;
    const slotKey = `${s.day}__${(s.timeSlot || '').trim()}`;
    if (!teacherBusyMap.has(slotKey)) teacherBusyMap.set(slotKey, new Set());
    teacherBusyMap.get(slotKey).add(tName);
  }

  const items = [];
  for (let clsIdx = 0; clsIdx < targetClasses.length; clsIdx++) {
    const cls = targetClasses[clsIdx];
    const weightedSubjects = [];
    if (fillMode === 'auto-subjects' && subjectPool.length > 0) {
      for (const sub of subjectPool) {
        const wCount = Math.max(1, Math.min(8, Math.round(sub.hoursPerWeek || 2)));
        for (let w = 0; w < wCount; w++) weightedSubjects.push(sub);
      }
    }

    let cursorIdx = clsIdx * 3;
    for (const day of SCH_DAYS) {
      if (!genActiveDays.includes(day)) continue;
      const dayPeriods = day === 'Jumat' ? Math.max(1, Math.min(periodsPerDay, fridayPeriods)) : periodsPerDay;
      const dailySlots = schBuildDailyTimeline({
        startTime,
        minutesPerPeriod: lessonMinutes,
        totalPeriods: dayPeriods,
        breakCount: genBreakCount,
        break1After: b1After,
        break1Minutes: b1Dur,
        break2After: b2After,
        break2Minutes: b2Dur,
      });

      for (const slot of dailySlots) {
        const uniqueKey = `${cls.id}__${day}__${slot.timeSlot}`;
        if (effectiveSaveMode === 'merge' && existingSlotSet.has(uniqueKey)) continue;

        if (slot.kind === 'break') {
          items.push({
            classId: cls.id,
            day,
            timeSlot: slot.timeSlot,
            subject: slot.label,
            teacherName: '—',
            room: 'Area Sekolah',
            note: `Waktu Istirahat (${slot.durationMinutes} menit)`,
          });
          continue;
        }

        if (fillMode === 'template' || weightedSubjects.length === 0) {
          items.push({
            classId: cls.id,
            day,
            timeSlot: slot.timeSlot,
            subject: `${slot.label} (Belum Diisi)`,
            teacherName: 'Belum ditentukan',
            room: `Ruang ${cls.name}`,
            note: `${slot.durationMinutes} menit/tatap muka`,
          });
          continue;
        }

        const busyKey = `${day}__${slot.timeSlot}`;
        if (!teacherBusyMap.has(busyKey)) teacherBusyMap.set(busyKey, new Set());
        const busyTeachers = teacherBusyMap.get(busyKey);

        let chosen = weightedSubjects[cursorIdx % weightedSubjects.length];
        for (let attempt = 0; attempt < weightedSubjects.length; attempt++) {
          const cand = weightedSubjects[(cursorIdx + attempt) % weightedSubjects.length];
          const tLower = (cand.teacherName || '').trim().toLowerCase();
          if (!tLower || !busyTeachers.has(tLower)) {
            chosen = cand;
            cursorIdx = cursorIdx + attempt + 1;
            break;
          }
        }
        if (chosen.teacherName) busyTeachers.add(chosen.teacherName.trim().toLowerCase());

        items.push({
          classId: cls.id,
          day,
          timeSlot: slot.timeSlot,
          subject: chosen.name,
          teacherName: chosen.teacherName || 'Guru Pengampu',
          room: `Ruang ${cls.name}`,
          note: `${slot.label} (${slot.durationMinutes} mnt)`,
        });
      }
    }
  }

  if (items.length === 0) {
    errBox.textContent = 'Semua slot pada hari dan kelas tujuan sudah terisi. Gunakan mode Ganti Jadwal (Admin) atau pilih hari lain.';
    errBox.classList.remove('hidden');
    return;
  }

  if (btn) btn.disabled = true;
  if (lbl) lbl.textContent = 'Menyusun Jadwal...';
  try {
    const res = await SKSD.post('schedules_generate_bulk', {
      replaceClassIds: effectiveSaveMode === 'replace' ? targetClasses.map((c) => c.id) : [],
      items,
    });
    const scopeSummary = targetClasses.length > 5
      ? `semua tingkat (${targetClasses.length} kelas)`
      : targetClasses.map((c) => c.name).join(', ');
    SKSD.toast(`Jadwal KBM otomatis berhasil dibuat (${res.insertedCount ?? items.length} slot untuk ${scopeSummary} · ${genBreakCount}x istirahat).`, 'success');
    closeGenerateModal();
    setTimeout(() => SKSD.reloadWithMenu('jadwal'), 350);
  } catch (err) {
    errBox.textContent = err.message || 'Gagal men-generate jadwal pelajaran.';
    errBox.classList.remove('hidden');
  } finally {
    if (btn) btn.disabled = false;
    if (lbl) lbl.textContent = 'Generate & Simpan Jadwal';
  }
}

function deleteSchedule(id) {
  if (SCH_IS_READ_ONLY || !SCH_IS_ADMIN) return;
  SKSD.confirmModal({
    title: 'Hapus Jadwal Pelajaran?',
    message: 'Data jadwal yang dihapus akan diarsipkan ke menu Backup & Restore.',
    confirmText: 'Hapus',
    danger: true,
    onConfirm: async () => {
      try {
        await SKSD.post('schedules_delete', { id });
        SKSD.toast('Jadwal pelajaran dihapus dan diarsipkan.', 'info');
        setTimeout(() => SKSD.reloadWithMenu('jadwal'), 350);
      } catch (err) {
        SKSD.toast(err.message || 'Gagal menghapus jadwal.', 'error');
      }
    }
  });
}

function toggleDeleteAllSchedulesBanner(show) {
  if (SCH_IS_READ_ONLY || !SCH_IS_ADMIN) return;
  const b = document.getElementById('confirm-delete-all-sch-banner');
  if (b) b.classList.toggle('hidden', !show);
}

async function executeDeleteAllSchedules() {
  if (SCH_IS_READ_ONLY || !SCH_IS_ADMIN) return;
  const btn = document.getElementById('btn-confirm-delete-all-sch');
  if (btn) btn.disabled = true;
  try {
    await SKSD.post('schedules_delete_all', {});
    SKSD.toast('Semua jadwal pelajaran KBM berhasil dihapus dan diarsipkan.', 'success');
    setTimeout(() => SKSD.reloadWithMenu('jadwal'), 350);
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menghapus semua jadwal pelajaran.', 'error');
    if (btn) btn.disabled = false;
  }
}

function exportScheduleExcel() {
  if (SCH_IS_READ_ONLY) return;
  const classId = document.getElementById('sch-class-filter').value;
  const className = getActiveScheduleClassName();
  const q = (document.getElementById('sch-search').value || '').trim().toLowerCase();

  if (schViewMode === 'column') {
    const matrixRows = buildColumnMatrixRows(classId, q);
    const excelRows = matrixRows.map((row) => [
      row.periodLabel,
      row.timeSlot,
      ...SCH_DAYS.map((d) => {
        const items = row.byDay[d] || [];
        return items.length > 0
          ? items.map((it) => it.subject).join('\n')
          : '—';
      }),
    ]);
    SKSD.exportExcelXlsx(
      `Jadwal_Kolom_${className}.xlsx`,
      'Jadwal Kolom',
      ['Jam / Sesi', 'Waktu', ...SCH_DAYS],
      excelRows,
      [14, 18, 28, 28, 28, 28, 28, 28]
    );
    return;
  }

  const rows = [];
  let idx = 1;
  document.querySelectorAll('.sch-row:not(.hidden)').forEach((tr) => {
    const tds = tr.querySelectorAll('td');
    rows.push([
      idx++,
      currentDay,
      className,
      tds[1]?.textContent?.trim() || '',
      tds[2]?.textContent?.trim() || '',
      tds[3]?.textContent?.trim() || '',
      tds[4]?.textContent?.trim() || '',
      tds[5]?.textContent?.trim() || '',
    ]);
  });
  SKSD.exportExcelXlsx(
    `Jadwal_${className}_${currentDay}.xlsx`,
    'Jadwal Pelajaran',
    ['No', 'Hari', 'Kelas', 'Waktu', 'Mata Pelajaran', 'Guru Pengampu', 'Ruangan', 'Catatan KBM'],
    rows,
    [6, 12, 16, 18, 28, 28, 20, 24]
  );
}

function printSchedule() {
  if (SCH_IS_READ_ONLY) return;
  window.print();
}

document.addEventListener('DOMContentLoaded', () => {
  setScheduleViewMode('column');
});
</script>
