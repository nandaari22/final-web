<?php
declare(strict_types=1);

$simClasses = is_array($state['simClasses'] ?? null) ? $state['simClasses'] : [];
$simStudents = is_array($state['simStudents'] ?? null) ? $state['simStudents'] : [];
$realClasses = is_array($state['classes'] ?? null) ? $state['classes'] : [];
$realStudents = is_array($state['students'] ?? null) ? $state['students'] : [];
$rawUserRole = strtolower(trim((string)($user['role'] ?? '')));
$isReadOnlyRole = in_array($rawUserRole, ['siswa', 'sekretaris'], true);
$canWrite = !$isReadOnlyRole;
$isAdmin = $rawUserRole === 'admin';
$initialClassFilter = trim((string)($_GET['classId'] ?? 'ALL'));

$classMap = [];
foreach ($simClasses as $c) {
    $classMap[(string)($c['id'] ?? '')] = (string)($c['name'] ?? '');
}
usort($simStudents, static fn (array $a, array $b): int => strnatcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? '')));

$activeTotal = 0;
$maleTotal = 0;
$femaleTotal = 0;
foreach ($simStudents as $s) {
    if (strcasecmp(trim((string)($s['status'] ?? '')), 'Aktif') === 0) $activeTotal++;
    if (($s['gender'] ?? 'L') === 'P') $femaleTotal++; else $maleTotal++;
}
$stuCount = count($simStudents);
$activePct = $stuCount > 0 ? (int)round(($activeTotal / $stuCount) * 100) : 0;
$malePct = $stuCount > 0 ? (int)round(($maleTotal / $stuCount) * 100) : 0;
$femalePct = $stuCount > 0 ? (int)round(($femaleTotal / $stuCount) * 100) : 0;

function simGetInitials(string $name): string {
    $parts = array_values(array_filter(preg_split('/[\s-]+/', trim($name)) ?: []));
    if (count($parts) === 0) return 'S';
    if (count($parts) === 1) return strtoupper(substr($parts[0], 0, 2));
    return strtoupper(substr($parts[0], 0, 1) . substr($parts[count($parts) - 1], 0, 1));
}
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
  <section class="sim-fade-up relative overflow-hidden rounded-2xl bg-gradient-to-br from-fuchsia-600 via-purple-600 to-indigo-700 sim-animated-gradient px-4 py-3.5 sm:px-5 sm:py-4 text-white shadow-lg shadow-purple-500/20">
    <div class="pointer-events-none absolute -top-20 -right-16 h-56 w-56 rounded-full bg-white/20 blur-3xl sim-float-orb"></div>
    <div class="pointer-events-none absolute -bottom-20 -left-12 h-48 w-48 rounded-full bg-fuchsia-300/30 blur-3xl sim-float-orb-reverse"></div>
    <div class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent sim-shimmer-sweep"></div>

    <div class="relative flex flex-col gap-3">
      <div class="space-y-1 max-w-3xl min-w-0">
        <div class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-widest text-fuchsia-50/95">
          <i data-lucide="user-cog" class="w-3.5 h-3.5 shrink-0"></i>
          <span class="truncate">Peserta Uji Coba · Terpisah dari Data Siswa Asli</span>
        </div>
        <h1 class="font-display text-xl sm:text-2xl font-extrabold tracking-tight leading-tight">Siswa Simulasi</h1>
        <p class="text-xs sm:text-[13px] text-white/90 leading-snug">
          Kelola peserta didik percobaan secara manual, generate otomatis mengikuti nama kelas (mis. simulasi A-01), atau salin dari Data Siswa asli tanpa mengganggu data utama.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2 pt-2.5 border-t border-white/20">
        <?php if ($canWrite): ?>
          <button type="button" onclick="openSimStuModal()" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-white px-3 py-1.5 text-xs font-bold text-purple-700 shadow-md shadow-black/10 transition-all duration-200 hover:bg-fuchsia-50 hover:-translate-y-0.5 cursor-pointer whitespace-nowrap">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            Tambah Siswa
          </button>
          <button type="button" onclick="openSimStuGenModal()" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-purple-950/30 px-3 py-1.5 text-xs font-semibold text-white border border-white/30 backdrop-blur-sm transition-all duration-200 hover:bg-purple-950/45 hover:-translate-y-0.5 cursor-pointer whitespace-nowrap">
            <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
            Generate Otomatis
          </button>
          <button type="button" onclick="openSimStuCopyModal()" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-purple-950/30 px-3 py-1.5 text-xs font-semibold text-white border border-white/30 backdrop-blur-sm transition-all duration-200 hover:bg-purple-950/45 hover:-translate-y-0.5 cursor-pointer whitespace-nowrap">
            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
            Salin dari Asli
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

  <?php if (count($simClasses) === 0): ?>
    <div class="sim-fade-up rounded-xl border border-amber-200 bg-gradient-to-r from-amber-50 to-orange-50/70 px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
      <div class="flex items-center gap-2 text-xs text-amber-900">
        <i data-lucide="flask-conical" class="w-4 h-4 shrink-0 text-amber-600"></i>
        <span>Belum ada <strong>Kelas Simulasi</strong>. Buat kelas simulasi terlebih dahulu agar siswa simulasi dapat dikelompokkan.</span>
      </div>
      <a href="index.php?menu=kelas-simulasi" class="shrink-0 rounded-lg bg-gradient-to-r from-amber-500 to-orange-500 px-3 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95">Buka Kelas Simulasi</a>
    </div>
  <?php endif; ?>

  <!-- Jewel-Toned KPI Row -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
    <div class="sim-fade-up sim-stagger-1 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-purple-200">
      <div class="h-1 w-full bg-gradient-to-r from-fuchsia-500 to-purple-600"></div>
      <div class="px-3.5 py-2.5 space-y-1.5">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Total Ditampilkan</p>
            <p id="simStuStatTotal" class="text-2xl font-extrabold tabular-nums leading-tight text-purple-600"><?= $stuCount ?></p>
          </div>
          <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-fuchsia-500 to-purple-600 text-white shadow-sm shadow-purple-500/25">
            <i data-lucide="users" class="w-4 h-4"></i>
          </div>
        </div>
        <p class="text-[11px] text-slate-500 tabular-nums truncate">Dari <?= $stuCount ?> siswa simulasi</p>
        <div class="h-1 w-full overflow-hidden rounded-full bg-purple-100">
          <div id="simStuBarTotal" class="h-full rounded-full bg-gradient-to-r from-fuchsia-500 to-purple-600 sim-bar-grow" style="width: <?= $stuCount > 0 ? 100 : 0 ?>%"></div>
        </div>
      </div>
    </div>

    <div class="sim-fade-up sim-stagger-2 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-emerald-200">
      <div class="h-1 w-full bg-gradient-to-r from-emerald-400 to-teal-500"></div>
      <div class="px-3.5 py-2.5 space-y-1.5">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Status Aktif</p>
            <p id="simStuStatActive" class="text-2xl font-extrabold tabular-nums leading-tight text-emerald-600"><?= $activeTotal ?></p>
          </div>
          <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm shadow-emerald-500/25">
            <i data-lucide="user-check" class="w-4 h-4"></i>
          </div>
        </div>
        <p id="simStuSubActive" class="text-[11px] text-slate-500 tabular-nums truncate"><?= $activePct ?>% siap uji coba</p>
        <div class="h-1 w-full overflow-hidden rounded-full bg-emerald-100">
          <div id="simStuBarActive" class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-500 sim-bar-grow" style="width: <?= $activePct ?>%"></div>
        </div>
      </div>
    </div>

    <div class="sim-fade-up sim-stagger-3 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-sky-200">
      <div class="h-1 w-full bg-gradient-to-r from-sky-400 to-indigo-500"></div>
      <div class="px-3.5 py-2.5 space-y-1.5">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Laki-laki (L)</p>
            <p id="simStuStatMale" class="text-2xl font-extrabold tabular-nums leading-tight text-sky-600"><?= $maleTotal ?></p>
          </div>
          <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-sky-500 to-indigo-600 text-white font-display text-xs font-extrabold shadow-sm shadow-sky-500/25">L</div>
        </div>
        <p id="simStuSubMale" class="text-[11px] text-slate-500 tabular-nums truncate"><?= $malePct ?>% peserta putra</p>
        <div class="h-1 w-full overflow-hidden rounded-full bg-sky-100">
          <div id="simStuBarMale" class="h-full rounded-full bg-gradient-to-r from-sky-400 to-indigo-500 sim-bar-grow" style="width: <?= $malePct ?>%"></div>
        </div>
      </div>
    </div>

    <div class="sim-fade-up sim-stagger-4 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-rose-200">
      <div class="h-1 w-full bg-gradient-to-r from-rose-400 to-fuchsia-500"></div>
      <div class="px-3.5 py-2.5 space-y-1.5">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Perempuan (P)</p>
            <p id="simStuStatFemale" class="text-2xl font-extrabold tabular-nums leading-tight text-rose-600"><?= $femaleTotal ?></p>
          </div>
          <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-rose-500 to-fuchsia-600 text-white font-display text-xs font-extrabold shadow-sm shadow-rose-500/25">P</div>
        </div>
        <p id="simStuSubFemale" class="text-[11px] text-slate-500 tabular-nums truncate"><?= $femalePct ?>% peserta putri</p>
        <div class="h-1 w-full overflow-hidden rounded-full bg-rose-100">
          <div id="simStuBarFemale" class="h-full rounded-full bg-gradient-to-r from-rose-400 to-fuchsia-500 sim-bar-grow" style="width: <?= $femalePct ?>%"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Toolbar -->
  <div class="sim-fade-up sim-stagger-2 rounded-xl border border-slate-200/80 bg-white px-3 py-2 shadow-sm flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
    <div class="flex flex-1 flex-wrap items-center gap-2">
      <select id="simStuClassFilter" onchange="filterSimStudents()" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 outline-none focus:border-purple-400">
        <option value="ALL">Semua Kelas Simulasi</option>
        <?php foreach ($simClasses as $c): ?>
          <option value="<?= e((string)$c['id']) ?>" <?= $initialClassFilter === (string)$c['id'] ? 'selected' : '' ?>><?= e((string)$c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="simStuGenderFilter" onchange="filterSimStudents()" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 outline-none focus:border-purple-400">
        <option value="ALL">Semua JK</option>
        <option value="L">Laki-laki (L)</option>
        <option value="P">Perempuan (P)</option>
      </select>
      <select id="simStuStatusFilter" onchange="filterSimStudents()" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 outline-none focus:border-purple-400">
        <option value="ALL">Semua Status</option>
        <option value="Aktif">Aktif</option>
        <option value="Pindah">Pindah</option>
        <option value="Lulus">Lulus</option>
      </select>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <button type="button" onclick="exportSimStudentsCsv()" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50/70 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100 cursor-pointer">
        <i data-lucide="download" class="w-3.5 h-3.5"></i>
        Ekspor CSV
      </button>
      <?php if (count($simStudents) > 0): ?>
        <?php if ($isAdmin): ?>
          <button type="button" onclick="deleteAllSimStudents()" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 cursor-pointer">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            Hapus Semua
          </button>
        <?php else: ?>
          <button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl shadow-xs whitespace-nowrap shrink-0 cursor-not-allowed opacity-80"><i data-lucide="lock" class="w-3.5 h-3.5"></i>Hapus Semua</button>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Table -->
  <div class="sim-fade-up sim-stagger-3 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
    <div class="h-1 w-full bg-gradient-to-r from-fuchsia-500 via-purple-500 to-indigo-500"></div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-gradient-to-r from-slate-50 via-purple-50/40 to-indigo-50/30 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
          <tr>
            <th class="px-3 py-2 w-10">No</th>
            <th class="px-3 py-2">NIS / NISN</th>
            <th class="px-3 py-2">Nama Siswa Simulasi</th>
            <th class="px-3 py-2">Kelas Simulasi</th>
            <th class="px-3 py-2 text-center w-12">JK</th>
            <th class="px-3 py-2">Status</th>
            <th class="px-3 py-2">Catatan</th>
            <th class="px-3 py-2 text-right w-20">Aksi</th>
          </tr>
        </thead>
        <tbody id="simStuTbody" class="divide-y divide-slate-100">
          <?php if (count($simStudents) === 0): ?>
            <tr>
              <td colspan="8" class="px-4 py-8 text-center">
                <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-fuchsia-100 to-indigo-100 text-purple-600 mb-2">
                  <i data-lucide="users" class="w-5 h-5"></i>
                </div>
                <p class="text-xs font-semibold text-slate-800">Belum ada data siswa simulasi</p>
                <p class="mt-0.5 text-[11px] text-slate-500 max-w-md mx-auto">Gunakan tombol Tambah Siswa, Generate Otomatis (nama otomatis mengikuti kelas seperti simulasi A-01), atau Salin dari Asli.</p>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($simStudents as $idx => $s):
              $cid = (string)($s['classId'] ?? '');
              $stuName = (string)($s['name'] ?? '');
              $gender = ($s['gender'] ?? 'L') === 'P' ? 'P' : 'L';
              $status = (string)($s['status'] ?? 'Aktif');
              $searchBlob = strtolower($stuName . ' ' . (string)($s['nis'] ?? '') . ' ' . (string)($s['nisn'] ?? '') . ' ' . (string)($s['simNote'] ?? '') . ' ' . ($classMap[$cid] ?? ''));
              $dotCls = $status === 'Aktif' ? 'bg-emerald-500' : ($status === 'Pindah' ? 'bg-amber-500' : 'bg-indigo-500');
              $txtCls = $status === 'Aktif' ? 'text-emerald-700' : ($status === 'Pindah' ? 'text-amber-700' : 'text-indigo-700');
              $avCls = $gender === 'P' ? 'from-rose-500 to-fuchsia-600 shadow-rose-500/20' : 'from-sky-500 to-indigo-600 shadow-sky-500/20';
            ?>
              <tr class="sim-stu-row transition-colors duration-150 hover:bg-purple-50/50" data-search="<?= e($searchBlob) ?>" data-class="<?= e($cid) ?>" data-gender="<?= e($gender) ?>" data-status="<?= e($status) ?>">
                <td class="px-3 py-1.5 text-[11px] font-medium text-slate-500 tabular-nums"><?= $idx + 1 ?></td>
                <td class="px-3 py-1.5 tabular-nums leading-tight">
                  <div class="font-mono text-[11px] font-bold text-slate-800"><?= e((string)($s['nis'] ?? '')) ?></div>
                  <?php if (!empty($s['nisn'])): ?><div class="font-mono text-[10px] text-slate-400"><?= e((string)$s['nisn']) ?></div><?php endif; ?>
                </td>
                <td class="px-3 py-1.5">
                  <div class="flex items-center gap-2">
                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br <?= $avCls ?> text-white font-display text-[10px] font-extrabold shadow-sm"><?= e(simGetInitials($stuName)) ?></div>
                    <div class="min-w-0 leading-tight">
                      <div class="font-semibold text-slate-900 truncate"><?= e($stuName) ?></div>
                      <?php if (!empty($s['parentPhone']) && $s['parentPhone'] !== '-'): ?><div class="text-[10px] text-slate-400 tabular-nums"><?= e((string)$s['parentPhone']) ?></div><?php endif; ?>
                    </div>
                  </div>
                </td>
                <td class="px-3 py-1.5 whitespace-nowrap"><span class="text-[11px] font-bold text-orange-700"><?= e($classMap[$cid] ?? 'Kelas terhapus') ?></span></td>
                <td class="px-3 py-1.5 text-center"><span class="text-[11px] font-extrabold <?= $gender === 'P' ? 'text-rose-600' : 'text-sky-600' ?>"><?= e($gender) ?></span></td>
                <td class="px-3 py-1.5 whitespace-nowrap"><span class="inline-flex items-center gap-1.5 text-[11px] font-semibold <?= $txtCls ?>"><span class="h-1.5 w-1.5 rounded-full <?= $dotCls ?>"></span><?= e($status) ?></span></td>
                <td class="px-3 py-1.5 text-[11px] text-slate-500 max-w-[200px] truncate"><?= e((string)($s['simNote'] ?? '') ?: '-') ?></td>
                <td class="px-3 py-1.5 text-right whitespace-nowrap">
                  <?php if ($canWrite): ?>
                    <button type="button" onclick='openSimStuModal(<?= json_encode($s, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) ?>)' class="rounded-lg p-1.5 text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600 cursor-pointer" title="Edit"><i data-lucide="edit-3" class="w-3.5 h-3.5"></i></button>
                  <?php endif; ?>
                  <?php if ($isAdmin): ?>
                    <button type="button" onclick='deleteSimStudent(<?= json_encode((string)($s["id"] ?? "")) ?>, <?= json_encode($stuName, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) ?>)' class="rounded-lg p-1.5 text-rose-500 transition hover:bg-rose-50 hover:text-rose-600 cursor-pointer" title="Hapus"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
                  <?php else: ?>
                    <button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="rounded-lg p-1.5 text-slate-400 bg-slate-100 border border-slate-200 cursor-not-allowed opacity-75"><i data-lucide="lock" class="w-3.5 h-3.5"></i></button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Tambah/Edit -->
<div id="simStuModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-3 backdrop-blur-sm">
  <div class="sim-fade-up w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
    <div class="flex items-center justify-between bg-gradient-to-r from-fuchsia-600 via-purple-600 to-indigo-600 px-4 py-3 text-white">
      <div>
        <h2 id="simStuModalTitle" class="font-display text-base font-extrabold leading-tight">Tambah Siswa Simulasi</h2>
        <p class="text-[11px] text-white/85">Terpisah sepenuhnya dari Data Siswa asli.</p>
      </div>
      <button type="button" onclick="document.getElementById('simStuModal').classList.add('hidden')" class="rounded-lg p-1 text-white/80 hover:bg-white/20 hover:text-white cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
    </div>
    <form onsubmit="saveSimStudent(event)" class="p-4 space-y-3">
      <input type="hidden" id="simStuId" />
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">NIS Simulasi *</label><input id="simStuNis" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-mono" /></div>
        <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">NISN (Opsional)</label><input id="simStuNisn" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-mono" /></div>
        <div class="sm:col-span-2"><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Nama Lengkap *</label><input id="simStuName" required placeholder="Contoh: simulasi A-01" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs" /></div>
        <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Kelas Simulasi *</label><select id="simStuClassId" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"><?php foreach ($simClasses as $c): ?><option value="<?= e((string)$c['id']) ?>"><?= e((string)$c['name']) ?></option><?php endforeach; ?></select></div>
        <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Jenis Kelamin</label><select id="simStuGender" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"><option value="L">Laki-laki (L)</option><option value="P">Perempuan (P)</option></select></div>
        <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">No HP Wali</label><input id="simStuPhone" value="-" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs" /></div>
        <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Status</label><select id="simStuStatus" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"><option value="Aktif">Aktif</option><option value="Pindah">Pindah</option><option value="Lulus">Lulus</option></select></div>
        <div class="sm:col-span-2"><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Catatan Simulasi</label><input id="simStuNote" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs" /></div>
      </div>
      <div class="flex justify-end gap-2 pt-2.5 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('simStuModal').classList.add('hidden')" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
        <button type="submit" class="rounded-lg bg-gradient-to-r from-fuchsia-600 to-indigo-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95 cursor-pointer">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Generate -->
<div id="simStuGenModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-3 backdrop-blur-sm">
  <div class="sim-fade-up w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
    <div class="flex items-center justify-between bg-gradient-to-r from-fuchsia-600 via-purple-600 to-indigo-600 px-4 py-3 text-white">
      <div class="flex items-center gap-2">
        <i data-lucide="sparkles" class="w-4 h-4"></i>
        <div>
          <h2 class="font-display text-sm font-extrabold leading-tight">Generate Siswa Simulasi</h2>
          <p class="text-[11px] text-white/85">Nama siswa otomatis mengikuti nama kelas.</p>
        </div>
      </div>
      <button type="button" onclick="document.getElementById('simStuGenModal').classList.add('hidden')" class="rounded-lg p-1 text-white/80 hover:bg-white/20 hover:text-white cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
    </div>
    <form onsubmit="submitSimStuGen(event)" class="p-4 space-y-3">
      <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Kelas Simulasi Tujuan</label><select id="genStuClassId" onchange="updateSimStuGenPreview()" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"><?php foreach ($simClasses as $c): ?><option value="<?= e((string)$c['id']) ?>"><?= e((string)$c['name']) ?></option><?php endforeach; ?></select></div>
      <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Jumlah Siswa (1–50)</label><input id="genStuCount" type="number" min="1" max="50" value="10" oninput="updateSimStuGenPreview()" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs tabular-nums" /></div>
      <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Catatan Label</label><input id="genStuNote" value="Data dummy simulasi" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs" /></div>
      <div class="rounded-xl border border-purple-200/80 bg-gradient-to-br from-fuchsia-50 to-indigo-50/70 p-2.5 text-[11px] space-y-1">
        <p id="simStuGenPreviewTitle" class="font-bold text-purple-800">Pratinjau Nama Otomatis</p>
        <p id="simStuGenPreviewNames" class="font-mono font-bold text-purple-700 leading-snug"></p>
        <p class="text-[10px] text-slate-500">Otomatis melanjutkan nomor urut jika kelas sudah berisi siswa.</p>
      </div>
      <div class="flex justify-end gap-2 pt-2.5 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('simStuGenModal').classList.add('hidden')" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
        <button type="submit" class="rounded-lg bg-gradient-to-r from-fuchsia-600 to-indigo-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95 cursor-pointer">Generate Siswa</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Copy -->
<div id="simStuCopyModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-3 backdrop-blur-sm">
  <div class="sim-fade-up w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
    <div class="flex items-center justify-between bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-3 text-white">
      <div class="flex items-center gap-2">
        <i data-lucide="copy" class="w-4 h-4"></i>
        <div>
          <h2 class="font-display text-sm font-extrabold leading-tight">Salin dari Siswa Asli</h2>
          <p class="text-[11px] text-white/85">Salin ke kelas simulasi (NIS berawalan SIM-).</p>
        </div>
      </div>
      <button type="button" onclick="document.getElementById('simStuCopyModal').classList.add('hidden')" class="rounded-lg p-1 text-white/80 hover:bg-white/20 hover:text-white cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
    </div>
    <form onsubmit="submitSimStuCopy(event)" class="p-4 space-y-3">
      <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Kelas Asli Sumber</label><select id="copyStuSrcClass" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"><option value="ALL">Semua Kelas Asli (<?= count($realStudents) ?> siswa)</option><?php foreach ($realClasses as $rc): ?><option value="<?= e((string)$rc['id']) ?>"><?= e((string)$rc['name']) ?></option><?php endforeach; ?></select></div>
      <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Kelas Simulasi Tujuan</label><select id="copyStuTargetClass" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"><?php foreach ($simClasses as $c): ?><option value="<?= e((string)$c['id']) ?>"><?= e((string)$c['name']) ?></option><?php endforeach; ?></select></div>
      <div><label class="block text-[11px] font-semibold text-slate-700 mb-0.5">Catatan</label><input id="copyStuNote" value="Salinan dari data siswa asli" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs" /></div>
      <div class="flex justify-end gap-2 pt-2.5 border-t border-slate-100">
        <button type="button" onclick="document.getElementById('simStuCopyModal').classList.add('hidden')" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
        <button type="submit" class="rounded-lg bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95 cursor-pointer">Salin Sekarang</button>
      </div>
    </form>
  </div>
</div>

<script>
const SIM_STUDENTS_DATA = <?= json_encode($simStudents, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
const SIM_CLASS_MAP = <?= json_encode($classMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
const HAS_SIM_CLASSES = <?= count($simClasses) > 0 ? 'true' : 'false' ?>;

function filterSimStudents() {
  const cls = document.getElementById('simStuClassFilter')?.value || 'ALL';
  const jk = document.getElementById('simStuGenderFilter')?.value || 'ALL';
  const st = document.getElementById('simStuStatusFilter')?.value || 'ALL';
  let total = 0, active = 0, male = 0, female = 0;
  document.querySelectorAll('.sim-stu-row').forEach((row) => {
    const rGender = row.getAttribute('data-gender') || 'L';
    const rStatus = row.getAttribute('data-status') || 'Aktif';
    const ok = (cls === 'ALL' || row.getAttribute('data-class') === cls)
      && (jk === 'ALL' || rGender === jk)
      && (st === 'ALL' || rStatus === st);
    row.classList.toggle('hidden', !ok);
    if (ok) {
      total++;
      if (rStatus === 'Aktif') active++;
      if (rGender === 'P') female++; else male++;
    }
  });
  const totalAll = SIM_STUDENTS_DATA.length;
  const pct = (n, d) => d > 0 ? Math.round((n / d) * 100) : 0;
  const setText = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = String(v); };
  const setWidth = (id, w) => { const el = document.getElementById(id); if (el) el.style.width = w + '%'; };
  setText('simStuStatTotal', total);
  setText('simStuStatActive', active);
  setText('simStuStatMale', male);
  setText('simStuStatFemale', female);
  setText('simStuSubActive', pct(active, total) + '% siap uji coba');
  setText('simStuSubMale', pct(male, total) + '% peserta putra');
  setText('simStuSubFemale', pct(female, total) + '% peserta putri');
  setWidth('simStuBarTotal', pct(total, totalAll));
  setWidth('simStuBarActive', pct(active, total));
  setWidth('simStuBarMale', pct(male, total));
  setWidth('simStuBarFemale', pct(female, total));
}
filterSimStudents();

function updateSimStuGenPreview() {
  const classId = document.getElementById('genStuClassId')?.value || '';
  const clsName = SIM_CLASS_MAP[classId] || '';
  const titleEl = document.getElementById('simStuGenPreviewTitle');
  const namesEl = document.getElementById('simStuGenPreviewNames');
  if (!clsName) {
    if (titleEl) titleEl.textContent = 'Pratinjau Nama Otomatis';
    if (namesEl) namesEl.textContent = 'Pilih kelas simulasi terlebih dahulu.';
    return;
  }
  const base = clsName.replace(/^\s*kelas\s+/i, '').trim() || 'Simulasi';
  const count = Math.min(50, Math.max(1, Number(document.getElementById('genStuCount')?.value) || 1));
  const existing = new Set(
    SIM_STUDENTS_DATA
      .filter((s) => String(s.classId || '') === classId)
      .map((s) => String(s.name || '').trim().toLowerCase())
  );
  const generated = [];
  let seq = 1;
  for (let i = 0; i < count; i++) {
    let cand = `${base}-${String(seq).padStart(2, '0')}`;
    while (existing.has(cand.toLowerCase())) {
      seq++;
      cand = `${base}-${String(seq).padStart(2, '0')}`;
    }
    existing.add(cand.toLowerCase());
    generated.push(cand);
    seq++;
  }
  if (titleEl) titleEl.textContent = `Pratinjau Nama Otomatis (${clsName})`;
  if (namesEl) {
    namesEl.textContent = generated.slice(0, 3).join(', ') + (generated.length > 3 ? `, ... ${generated[generated.length - 1]}` : '');
  }
}

function openSimStuModal(stu) {
  if (!HAS_SIM_CLASSES) { SKSD.toast('Buat minimal 1 Kelas Simulasi terlebih dahulu.', 'error'); return; }
  document.getElementById('simStuModalTitle').textContent = stu ? 'Edit Siswa Simulasi' : 'Tambah Siswa Simulasi';
  document.getElementById('simStuId').value = stu ? (stu.id || '') : '';
  document.getElementById('simStuNis').value = stu ? (stu.nis || '') : ('SIM-' + String(SIM_STUDENTS_DATA.length + 1).padStart(4, '0'));
  document.getElementById('simStuNisn').value = stu ? (stu.nisn || '') : '';
  document.getElementById('simStuName').value = stu ? (stu.name || '') : '';
  const cf = document.getElementById('simStuClassFilter').value;
  if (stu) document.getElementById('simStuClassId').value = stu.classId || '';
  else if (cf !== 'ALL') document.getElementById('simStuClassId').value = cf;
  document.getElementById('simStuGender').value = stu ? (stu.gender || 'L') : 'L';
  document.getElementById('simStuPhone').value = stu ? (stu.parentPhone || '-') : '-';
  document.getElementById('simStuStatus').value = stu ? (stu.status || 'Aktif') : 'Aktif';
  document.getElementById('simStuNote').value = stu ? (stu.simNote || '') : 'Peserta simulasi manual';
  document.getElementById('simStuModal').classList.remove('hidden');
}

function openSimStuGenModal() {
  if (!HAS_SIM_CLASSES) { SKSD.toast('Buat minimal 1 Kelas Simulasi terlebih dahulu.', 'error'); return; }
  const cf = document.getElementById('simStuClassFilter').value;
  if (cf !== 'ALL') document.getElementById('genStuClassId').value = cf;
  updateSimStuGenPreview();
  document.getElementById('simStuGenModal').classList.remove('hidden');
}

function openSimStuCopyModal() {
  if (!HAS_SIM_CLASSES) { SKSD.toast('Buat minimal 1 Kelas Simulasi terlebih dahulu.', 'error'); return; }
  const cf = document.getElementById('simStuClassFilter').value;
  if (cf !== 'ALL') document.getElementById('copyStuTargetClass').value = cf;
  document.getElementById('simStuCopyModal').classList.remove('hidden');
}

async function saveSimStudent(e) {
  e.preventDefault();
  const id = document.getElementById('simStuId').value;
  const payload = {
    id,
    nis: document.getElementById('simStuNis').value.trim(),
    nisn: document.getElementById('simStuNisn').value.trim(),
    name: document.getElementById('simStuName').value.trim(),
    classId: document.getElementById('simStuClassId').value,
    gender: document.getElementById('simStuGender').value,
    parentPhone: document.getElementById('simStuPhone').value.trim() || '-',
    status: document.getElementById('simStuStatus').value,
    simNote: document.getElementById('simStuNote').value.trim(),
  };
  try {
    await SKSD.post(id ? 'sim_students_update' : 'sim_students_create', payload);
    SKSD.toast(id ? 'Siswa simulasi diperbarui.' : 'Siswa simulasi ditambahkan.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menyimpan siswa simulasi.', 'error');
  }
}

async function submitSimStuGen(e) {
  e.preventDefault();
  try {
    const res = await SKSD.post('sim_students_generate', {
      classId: document.getElementById('genStuClassId').value,
      count: Number(document.getElementById('genStuCount').value) || 10,
      simNote: document.getElementById('genStuNote').value.trim() || 'Data dummy simulasi',
    });
    SKSD.toast(`Berhasil menambahkan ${res.createdCount || 0} siswa simulasi.`, 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal generate siswa dummy.', 'error');
  }
}

async function submitSimStuCopy(e) {
  e.preventDefault();
  try {
    const res = await SKSD.post('sim_students_copy_from_real', {
      sourceClassId: document.getElementById('copyStuSrcClass').value,
      targetSimClassId: document.getElementById('copyStuTargetClass').value,
      simNote: document.getElementById('copyStuNote').value.trim(),
    });
    SKSD.toast(`Berhasil menyalin ${res.createdCount || 0} siswa asli ke Siswa Simulasi.`, 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menyalin siswa asli.', 'error');
  }
}

async function deleteSimStudent(id, name) {
  const ok = typeof SKSD.confirm === 'function'
    ? await SKSD.confirm(`Hapus siswa simulasi "${name}"?`)
    : true;
  if (!ok) return;
  try {
    await SKSD.post('sim_students_delete', { id });
    SKSD.toast('Siswa simulasi dihapus.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menghapus siswa simulasi.', 'error');
  }
}

async function deleteAllSimStudents() {
  const classId = document.getElementById('simStuClassFilter').value || 'ALL';
  const ok = typeof SKSD.confirm === 'function'
    ? await SKSD.confirm(classId === 'ALL' ? 'Hapus semua siswa simulasi?' : 'Hapus semua siswa di kelas simulasi terpilih?')
    : true;
  if (!ok) return;
  try {
    await SKSD.post('sim_students_delete_all', { classId });
    SKSD.toast('Data siswa simulasi berhasil dihapus.', 'success');
    window.location.reload();
  } catch (err) {
    SKSD.toast(err.message || 'Gagal menghapus siswa simulasi.', 'error');
  }
}

function exportSimStudentsCsv() {
  const headers = ['No', 'NIS', 'NISN', 'Nama Siswa Simulasi', 'Kelas Simulasi', 'JK', 'No HP Wali', 'Status', 'Catatan'];
  const lines = [headers.join(',')];
  SIM_STUDENTS_DATA.forEach((s, i) => {
    const row = [i + 1, s.nis || '', s.nisn || '', s.name || '', SIM_CLASS_MAP[s.classId] || '-', s.gender || 'L', s.parentPhone || '-', s.status || 'Aktif', s.simNote || '']
      .map((v) => `"${String(v).replace(/"/g, '""')}"`);
    lines.push(row.join(','));
  });
  const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'siswa_simulasi.csv';
  a.click();
}
</script>
