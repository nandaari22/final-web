<?php
declare(strict_types=1);

$allSiswa = $cbtAdminData['siswa'] ?? [];
$kelasList = $cbtAdminData['kelas'] ?? [];
$searchQuery = trim((string)($_GET['q'] ?? ''));

$savedSyncSource = cbtNormalizeSyncSource($cbtAdminData['syncSource'] ?? 'semua');
$syncAvail = $cbtAdminData['syncAvailable'] ?? [];
$availUtamaKelas = (int)($syncAvail['utamaKelas'] ?? 0);
$availUtamaSiswa = (int)($syncAvail['utamaSiswa'] ?? 0);
$availSimKelas = (int)($syncAvail['simKelas'] ?? 0);
$availSimSiswa = (int)($syncAvail['simSiswa'] ?? 0);

$isSimFn = static function (array $s): bool {
    return strtoupper(trim((string)($s['XKodeJurusan'] ?? ''))) === 'SIMULASI';
};

$getInitialsFn = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($parts) === 0) return 'PS';
    if (count($parts) === 1) return strtoupper(substr($parts[0], 0, 2));
    return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
};

$sourceLabelFn = static function (string $src): string {
    if ($src === 'simulasi') return 'Data Simulasi';
    if ($src === 'utama') return 'Data Utama';
    return 'Utama + Simulasi';
};

$totalSiswa = count($allSiswa);
$simCount = 0;
$maleCount = 0;
$femaleCount = 0;
$uniqueKelasMap = [];
foreach ($allSiswa as $sRow) {
    if ($isSimFn($sRow)) {
        $simCount++;
    }
    $jkUp = strtoupper(trim((string)($sRow['XJenisKelamin'] ?? '')));
    if (str_starts_with($jkUp, 'L')) $maleCount++;
    elseif (str_starts_with($jkUp, 'P')) $femaleCount++;
    $kc = trim((string)($sRow['XKodeKelas'] ?? ''));
    if ($kc !== '') $uniqueKelasMap[$kc] = true;
}
$utamaCount = $totalSiswa - $simCount;
$uniqueKelasCodes = array_keys($uniqueKelasMap);
natcasesort($uniqueKelasCodes);
$uniqueKelasCodes = array_values($uniqueKelasCodes);
$utamaPct = $totalSiswa > 0 ? (int)round(($utamaCount / $totalSiswa) * 100) : 0;
$simPct = $totalSiswa > 0 ? (int)round(($simCount / $totalSiswa) * 100) : 0;

$filteredSiswa = $searchQuery === ''
    ? $allSiswa
    : array_values(array_filter($allSiswa, static function (array $s) use ($searchQuery): bool {
        $q = strtolower($searchQuery);
        return str_contains(strtolower((string)($s['XNamaSiswa'] ?? '')), $q)
            || str_contains(strtolower((string)($s['XNomerUjian'] ?? '')), $q)
            || str_contains(strtolower((string)($s['XKodeKelas'] ?? '')), $q)
            || str_contains(strtolower((string)($s['XNIK'] ?? '')), $q);
    }));

$sourceOptions = [
    [
        'id' => 'utama',
        'title' => 'Data Utama',
        'desc' => 'Ambil kelas & siswa reguler sekolah.',
        'kelasCount' => $availUtamaKelas,
        'siswaCount' => $availUtamaSiswa,
        'icon' => 'building-2',
        'activeRing' => 'ring-2 ring-emerald-500 border-emerald-400',
        'activeBg' => 'bg-emerald-50/70',
        'iconBg' => 'bg-gradient-to-br from-emerald-500 to-teal-600',
        'accentText' => 'text-emerald-700',
    ],
    [
        'id' => 'simulasi',
        'title' => 'Data Simulasi',
        'desc' => 'Ambil kelas & siswa simulasi ujian.',
        'kelasCount' => $availSimKelas,
        'siswaCount' => $availSimSiswa,
        'icon' => 'flask-conical',
        'activeRing' => 'ring-2 ring-amber-500 border-amber-400',
        'activeBg' => 'bg-amber-50/70',
        'iconBg' => 'bg-gradient-to-br from-amber-500 to-orange-500',
        'accentText' => 'text-amber-700',
    ],
    [
        'id' => 'semua',
        'title' => 'Utama + Simulasi',
        'desc' => 'Gabungkan seluruh data utama & simulasi.',
        'kelasCount' => $availUtamaKelas + $availSimKelas,
        'siswaCount' => $availUtamaSiswa + $availSimSiswa,
        'icon' => 'layers',
        'activeRing' => 'ring-2 ring-indigo-500 border-indigo-400',
        'activeBg' => 'bg-indigo-50/70',
        'iconBg' => 'bg-gradient-to-br from-cyan-500 to-indigo-600',
        'accentText' => 'text-indigo-700',
    ],
];
?>
<div class="space-y-4">
  <!-- Animated Hero Banner -->
  <div class="no-print relative overflow-hidden rounded-3xl bg-gradient-to-br from-teal-600 via-cyan-600 to-indigo-600 cbt-animated-gradient text-white px-5 py-5 md:px-6 md:py-6 shadow-lg shadow-cyan-900/15 cbt-fade-up">
    <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-12 w-64 h-64 rounded-full bg-emerald-300/25 blur-3xl cbt-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-1/3 w-56 h-56 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb-reverse"></div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
    <div class="relative flex items-start gap-3.5 max-w-3xl">
      <div class="w-12 h-12 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-inner">
        <i data-lucide="users" class="w-6 h-6 text-white"></i>
      </div>
      <div class="min-w-0 space-y-1.5">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-cyan-100">
          <span>Manajemen Peserta CBT</span>
          <span aria-hidden="true" class="text-white/40">·</span>
          <span class="font-mono tabular-nums text-white"><?= $totalSiswa ?> peserta</span>
          <span aria-hidden="true" class="text-white/40">·</span>
          <span class="font-mono tabular-nums"><?= $utamaCount ?> utama</span>
          <span aria-hidden="true" class="text-white/40">·</span>
          <span class="font-mono tabular-nums"><?= $simCount ?> simulasi</span>
        </div>
        <h2 class="text-xl md:text-2xl font-extrabold tracking-tight text-white">Data Siswa Ujian</h2>
        <p class="text-xs md:text-sm text-cyan-50/95 leading-relaxed">
          Kelola seluruh peserta ujian CBT, pilih sumber sinkronisasi dari data utama atau data simulasi, dan buat nomor ujian secara seragam dalam satu tempat.
        </p>
        <div class="pt-2 flex flex-wrap items-center gap-2">
          <button type="button" id="cbtOpenGenNomerBtn" <?= $totalSiswa === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-indigo-800 bg-white hover:bg-cyan-50 rounded-xl shadow-sm transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-50 disabled:hover:translate-y-0">
            <i data-lucide="wand-2" class="w-3.5 h-3.5"></i><span>Generate No. Ujian</span>
          </button>
          <button type="button" id="cbtExportSiswaCsvBtn" <?= count($filteredSiswa) === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-50 disabled:hover:translate-y-0">
            <i data-lucide="download" class="w-3.5 h-3.5"></i><span>Ekspor CSV</span>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- 4-Card Jewel-Toned KPI Strip -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-1">
      <div class="h-1 bg-gradient-to-r from-indigo-500 to-violet-500"></div>
      <div class="p-4 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-semibold text-slate-500">Total Peserta</span>
          <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="users" class="w-4 h-4 text-white"></i>
          </div>
        </div>
        <div class="text-2xl font-extrabold text-slate-900 tracking-tight tabular-nums leading-none"><?= $totalSiswa ?></div>
        <div class="text-[11px] font-medium text-slate-500 tabular-nums"><?= $maleCount ?> Laki-laki <span aria-hidden="true">·</span> <?= $femaleCount ?> Perempuan</div>
      </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-2">
      <div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
      <div class="p-4 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-semibold text-slate-500">Data Utama</span>
          <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="building-2" class="w-4 h-4 text-white"></i>
          </div>
        </div>
        <div class="text-2xl font-extrabold text-emerald-700 tracking-tight tabular-nums leading-none"><?= $utamaCount ?></div>
        <div class="space-y-1">
          <div class="h-1.5 rounded-full bg-emerald-100 overflow-hidden">
            <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 cbt-bar-grow" style="width: <?= $utamaPct ?>%"></div>
          </div>
          <div class="text-[11px] font-medium text-slate-500 tabular-nums"><?= $utamaPct ?>% dari total peserta</div>
        </div>
      </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-3">
      <div class="h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
      <div class="p-4 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-semibold text-slate-500">Data Simulasi</span>
          <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="flask-conical" class="w-4 h-4 text-white"></i>
          </div>
        </div>
        <div class="text-2xl font-extrabold text-amber-600 tracking-tight tabular-nums leading-none"><?= $simCount ?></div>
        <div class="space-y-1">
          <div class="h-1.5 rounded-full bg-amber-100 overflow-hidden">
            <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 cbt-bar-grow" style="width: <?= $simPct ?>%"></div>
          </div>
          <div class="text-[11px] font-medium text-slate-500 tabular-nums"><?= $simPct ?>% dari total peserta</div>
        </div>
      </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-4">
      <div class="h-1 bg-gradient-to-r from-sky-500 to-blue-600"></div>
      <div class="p-4 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-semibold text-slate-500">Kelas Terdaftar</span>
          <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="layers" class="w-4 h-4 text-white"></i>
          </div>
        </div>
        <div class="text-2xl font-extrabold text-sky-700 tracking-tight tabular-nums leading-none"><?= count($uniqueKelasCodes) ?></div>
        <div class="text-[11px] font-medium text-slate-500 truncate">Sumber: <strong class="text-slate-700"><?= e($sourceLabelFn($savedSyncSource)) ?></strong></div>
      </div>
    </div>
  </div>

  <!-- Sync Source Selector Card -->
  <div class="bg-white rounded-2xl shadow-sm overflow-hidden cbt-fade-up cbt-stagger-2">
    <div class="h-1 bg-gradient-to-r from-teal-500 via-cyan-500 to-indigo-500"></div>
    <div class="p-4 md:p-5 space-y-4">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-cyan-50 text-cyan-700 flex items-center justify-center shrink-0 mt-0.5">
            <i data-lucide="database" class="w-4 h-4"></i>
          </div>
          <div>
            <h3 class="text-sm font-bold text-slate-900">Sumber Sinkronisasi Peserta</h3>
            <p class="text-xs text-slate-500 mt-0.5">Pilih sumber kelas dan siswa yang ingin ditarik ke daftar peserta ujian CBT.</p>
          </div>
        </div>
        <span class="text-[11px] font-semibold text-slate-500 whitespace-nowrap">
          Aktif: <strong class="text-slate-800"><?= e($sourceLabelFn($savedSyncSource)) ?></strong>
        </span>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-3" id="cbtSyncSourceGrid">
        <?php foreach ($sourceOptions as $opt):
          $isSelected = ($savedSyncSource === $opt['id']);
          $cardCls = $isSelected
            ? ($opt['activeRing'] . ' ' . $opt['activeBg'] . ' shadow-xs')
            : 'border-slate-200 bg-slate-50/60 hover:bg-white hover:border-slate-300';
          $titleCls = $isSelected ? $opt['accentText'] : 'text-slate-800';
          $checkCls = $isSelected ? ($opt['iconBg'] . ' text-white') : 'border border-slate-300 bg-white';
        ?>
          <button
            type="button"
            data-sync-source="<?= e($opt['id']) ?>"
            data-active-ring="<?= e($opt['activeRing']) ?>"
            data-active-bg="<?= e($opt['activeBg']) ?>"
            data-icon-bg="<?= e($opt['iconBg']) ?>"
            data-accent-text="<?= e($opt['accentText']) ?>"
            data-title="<?= e($opt['title']) ?>"
            data-kelas="<?= (int)$opt['kelasCount'] ?>"
            data-siswa="<?= (int)$opt['siswaCount'] ?>"
            class="text-left rounded-2xl border p-3.5 transition-all duration-150 cursor-pointer flex flex-col gap-2.5 <?= e($cardCls) ?>"
          >
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-xl <?= e($opt['iconBg']) ?> flex items-center justify-center shrink-0 shadow-xs">
                  <i data-lucide="<?= e($opt['icon']) ?>" class="w-4 h-4 text-white"></i>
                </div>
                <span data-sync-title class="text-sm font-bold truncate <?= e($titleCls) ?>"><?= e($opt['title']) ?></span>
              </div>
              <div data-sync-check class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 transition-colors <?= e($checkCls) ?>">
                <?php if ($isSelected): ?><i data-lucide="check" class="w-3 h-3"></i><?php endif; ?>
              </div>
            </div>
            <p class="text-[11px] text-slate-600 leading-snug"><?= e($opt['desc']) ?></p>
            <div class="text-xs font-semibold text-slate-700 tabular-nums pt-0.5 border-t border-slate-200/70">
              <?= (int)$opt['kelasCount'] ?> kelas <span aria-hidden="true" class="text-slate-400">·</span> <?= (int)$opt['siswaCount'] ?> siswa tersedia
            </div>
          </button>
        <?php endforeach; ?>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
        <div id="cbtSyncSourceNote" class="text-xs text-slate-600">
          <?php
          $curOpt = $sourceOptions[2];
          foreach ($sourceOptions as $o) {
              if ($o['id'] === $savedSyncSource) { $curOpt = $o; break; }
          }
          if ($curOpt['siswaCount'] === 0): ?>
            <span class="font-medium text-amber-700">Belum ada data siswa tersedia pada sumber <?= e($curOpt['title']) ?>.</span>
          <?php else: ?>
            Menyinkronkan <strong class="text-slate-800"><?= e($curOpt['title']) ?></strong> (<?= (int)$curOpt['kelasCount'] ?> kelas <span aria-hidden="true">·</span> <?= (int)$curOpt['siswaCount'] ?> siswa).
          <?php endif; ?>
        </div>
        <button type="button" id="cbtSyncSourceSubmitBtn" class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold text-white bg-gradient-to-r from-teal-600 via-cyan-600 to-indigo-600 hover:from-teal-700 hover:via-cyan-700 hover:to-indigo-700 rounded-xl shadow-sm transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60 disabled:hover:translate-y-0">
          <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Sinkronkan Sekarang</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Filter & Search Toolbar -->
  <div class="bg-white rounded-2xl shadow-sm p-3.5 md:p-4 flex flex-wrap items-center justify-between gap-3 cbt-fade-up cbt-stagger-3">
    <div class="flex flex-wrap items-center gap-2.5">
      <div class="inline-flex items-center bg-slate-100 p-1 rounded-xl gap-0.5" id="cbtSiswaSourceFilterWrap">
        <button type="button" data-filter-source="ALL" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap shrink-0 cursor-pointer tabular-nums bg-white text-indigo-700 shadow-xs">
          Semua (<?= $totalSiswa ?>)
        </button>
        <button type="button" data-filter-source="UMUM" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap shrink-0 cursor-pointer tabular-nums text-slate-600 hover:text-slate-900">
          Utama (<?= $utamaCount ?>)
        </button>
        <button type="button" data-filter-source="SIMULASI" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap shrink-0 cursor-pointer tabular-nums text-slate-600 hover:text-slate-900">
          Simulasi (<?= $simCount ?>)
        </button>
      </div>

      <select id="cbtSiswaKelasFilter" class="bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-1.5 text-xs font-medium text-slate-700 outline-none cursor-pointer">
        <option value="ALL">Semua Kelas (<?= count($uniqueKelasCodes) ?>)</option>
        <?php foreach ($uniqueKelasCodes as $kc): ?>
          <option value="<?= e($kc) ?>"><?= e($kc) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
      <div class="relative flex-1 sm:w-72">
        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
        <input id="cbtSiswaSearchInput" type="text" value="<?= e($searchQuery) ?>" placeholder="Cari nama, no. ujian, NIS, atau kelas..." class="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 rounded-xl pl-9 pr-8 py-2 text-xs outline-none transition-colors">
        <button type="button" id="cbtSiswaSearchClearBtn" class="<?= $searchQuery === '' ? 'hidden' : '' ?> absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer" aria-label="Hapus pencarian">
          <i data-lucide="x" class="w-3.5 h-3.5"></i>
        </button>
      </div>
      <span id="cbtSiswaCount" class="text-xs font-medium text-slate-500 tabular-nums whitespace-nowrap">
        <strong class="text-slate-800"><?= count($filteredSiswa) ?></strong> / <?= $totalSiswa ?>
      </span>
    </div>
  </div>

  <!-- Modern Participant Table -->
  <div class="bg-white rounded-2xl shadow-sm overflow-hidden cbt-fade-up cbt-stagger-4">
    <div class="h-1 bg-gradient-to-r from-indigo-500 via-cyan-500 to-teal-500"></div>
    <div id="cbtSiswaTableWrap" class="overflow-x-auto max-h-[560px] overflow-y-auto portal-online-scroll">
      <table class="w-full text-sm text-left">
        <thead class="bg-slate-50/95 backdrop-blur-xs text-slate-500 text-[11px] font-bold uppercase tracking-wider sticky top-0 z-10 border-b border-slate-100">
          <tr>
            <th class="px-4 py-3 w-12">No</th>
            <th class="px-4 py-3">Peserta</th>
            <th class="px-4 py-3">No. Ujian</th>
            <th class="px-4 py-3">NIS</th>
            <th class="px-4 py-3">L/P</th>
            <th class="px-4 py-3">Kelas</th>
            <th class="px-4 py-3">Sumber</th>
            <th class="px-4 py-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="cbtSiswaTbody" class="divide-y divide-slate-100">
          <?php if (count($filteredSiswa) === 0): ?>
            <tr id="cbtSiswaEmptyRow">
              <td colspan="8" class="px-6 py-12 text-center">
                <div class="max-w-sm mx-auto space-y-3">
                  <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-cyan-500 to-indigo-600 text-white mx-auto flex items-center justify-center shadow-sm">
                    <i data-lucide="users" class="w-6 h-6"></i>
                  </div>
                  <div class="space-y-1">
                    <p class="text-sm font-bold text-slate-800"><?= $totalSiswa === 0 ? 'Belum Ada Data Peserta Ujian' : 'Peserta Tidak Ditemukan' ?></p>
                    <p class="text-xs text-slate-500 leading-relaxed">
                      <?= $totalSiswa === 0
                        ? 'Pilih sumber sinkronisasi di atas lalu tekan Sinkronkan Sekarang untuk memuat peserta.'
                        : 'Coba ubah filter sumber, pilihan kelas, atau kata kunci pencarian Anda.' ?>
                    </p>
                  </div>
                  <?php if ($totalSiswa === 0): ?>
                    <button type="button" data-quick-sync class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-teal-600 to-indigo-600 rounded-xl shadow-xs cursor-pointer">
                      <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Sinkronkan Sekarang</span>
                    </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($filteredSiswa as $idx => $sw):
              $urut = (int)($sw['Urut'] ?? 0);
              $nomer = (string)($sw['XNomerUjian'] ?? '');
              $nik = (string)($sw['XNIK'] ?? '');
              $nama = (string)($sw['XNamaSiswa'] ?? '');
              $jk = (string)($sw['XJenisKelamin'] ?? '');
              $kls = (string)($sw['XKodeKelas'] ?? '');
              $isSim = $isSimFn($sw);
              $isFemale = str_starts_with(strtoupper(trim($jk)), 'P');
              $avatarGrad = $isSim
                ? 'from-amber-500 to-orange-500'
                : ($isFemale ? 'from-rose-500 to-pink-500' : 'from-sky-500 to-indigo-500');
              $searchText = strtolower($nama . ' ' . $nomer . ' ' . $kls . ' ' . $nik);
            ?>
              <tr
                class="hover:bg-cyan-50/40 transition-colors"
                data-siswa-row="<?= e($searchText) ?>"
                data-row-source="<?= $isSim ? 'SIMULASI' : 'UMUM' ?>"
                data-row-kelas="<?= e($kls) ?>"
              >
                <td data-row-no class="px-4 py-3 font-mono text-xs text-slate-400 tabular-nums"><?= $idx + 1 ?></td>
                <td class="px-4 py-3">
                  <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-gradient-to-br <?= e($avatarGrad) ?> text-white text-[11px] font-bold flex items-center justify-center shrink-0 shadow-xs">
                      <?= e($getInitialsFn($nama)) ?>
                    </div>
                    <span class="font-semibold text-slate-900 truncate"><?= e($nama) ?></span>
                  </div>
                </td>
                <td class="px-4 py-3 font-mono text-xs font-bold text-indigo-700 tabular-nums whitespace-nowrap"><?= e($nomer) ?></td>
                <td class="px-4 py-3 font-mono text-xs text-slate-600 tabular-nums whitespace-nowrap"><?= e($nik !== '' ? $nik : '-') ?></td>
                <td class="px-4 py-3 text-xs font-semibold whitespace-nowrap">
                  <span class="<?= $isFemale ? 'text-rose-600' : 'text-sky-700' ?>"><?= e($jk !== '' ? $jk : '-') ?></span>
                </td>
                <td class="px-4 py-3 text-xs font-semibold text-slate-800 whitespace-nowrap"><?= e($kls) ?></td>
                <td class="px-4 py-3 text-xs font-semibold whitespace-nowrap">
                  <span class="<?= $isSim ? 'text-amber-700' : 'text-emerald-700' ?>"><?= $isSim ? 'Data Simulasi' : 'Data Utama' ?></span>
                </td>
                <td class="px-4 py-3 text-right">
                  <button type="button" data-del-siswa="<?= $urut ?>" data-siswa-label="<?= e($nama . ' (' . $nomer . ' · ' . $kls . ')') ?>" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer" title="Hapus peserta" aria-label="Hapus peserta">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
            <tr id="cbtSiswaFilterEmptyRow" class="hidden">
              <td colspan="8" class="px-6 py-12 text-center">
                <div class="max-w-sm mx-auto space-y-3">
                  <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-cyan-500 to-indigo-600 text-white mx-auto flex items-center justify-center shadow-sm">
                    <i data-lucide="users" class="w-6 h-6"></i>
                  </div>
                  <div class="space-y-1">
                    <p class="text-sm font-bold text-slate-800">Peserta Tidak Ditemukan</p>
                    <p class="text-xs text-slate-500 leading-relaxed">Coba ubah filter sumber, pilihan kelas, atau kata kunci pencarian Anda.</p>
                  </div>
                  <button type="button" id="cbtSiswaResetFilterBtn" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer">
                    Reset Filter
                  </button>
                </div>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function () {
  const C = window.CBT_APP;
  const allSiswa = <?= json_encode(array_values($allSiswa), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const kelasList = <?= json_encode(array_values($kelasList), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const savedSource = <?= json_encode($savedSyncSource) ?>;
  let selectedSource = savedSource;
  let activeSourceFilter = 'ALL';
  let activeKelasFilter = 'ALL';

  function isSim(s) {
    return String((s && s.XKodeJurusan) || '').trim().toUpperCase() === 'SIMULASI';
  }

  function sourceLabel(src) {
    if (src === 'simulasi') return 'Data Simulasi';
    if (src === 'utama') return 'Data Utama';
    return 'Utama + Simulasi';
  }

  // Sync source cards selection
  const sourceCards = Array.from(document.querySelectorAll('[data-sync-source]'));
  const noteEl = document.getElementById('cbtSyncSourceNote');
  const syncBtn = document.getElementById('cbtSyncSourceSubmitBtn');

  function updateSourceCardsUI() {
    let activeMeta = null;
    sourceCards.forEach(function (card) {
      const id = card.getAttribute('data-sync-source');
      const ring = card.getAttribute('data-active-ring') || '';
      const bg = card.getAttribute('data-active-bg') || '';
      const iconBg = card.getAttribute('data-icon-bg') || '';
      const accentText = card.getAttribute('data-accent-text') || '';
      const titleEl = card.querySelector('[data-sync-title]');
      const checkEl = card.querySelector('[data-sync-check]');
      const isSelected = id === selectedSource;

      // Remove possible active classes
      card.className = 'text-left rounded-2xl border p-3.5 transition-all duration-150 cursor-pointer flex flex-col gap-2.5 ' +
        (isSelected ? (ring + ' ' + bg + ' shadow-xs') : 'border-slate-200 bg-slate-50/60 hover:bg-white hover:border-slate-300');

      if (titleEl) {
        titleEl.className = 'text-sm font-bold truncate ' + (isSelected ? accentText : 'text-slate-800');
      }
      if (checkEl) {
        checkEl.className = 'w-5 h-5 rounded-full flex items-center justify-center shrink-0 transition-colors ' +
          (isSelected ? (iconBg + ' text-white') : 'border border-slate-300 bg-white');
        checkEl.innerHTML = isSelected ? '<i data-lucide="check" class="w-3 h-3"></i>' : '';
      }
      if (isSelected) {
        activeMeta = {
          id: id,
          title: card.getAttribute('data-title') || sourceLabel(id),
          kelas: Number(card.getAttribute('data-kelas') || 0),
          siswa: Number(card.getAttribute('data-siswa') || 0),
        };
      }
    });
    if (noteEl && activeMeta) {
      if (selectedSource !== savedSource) {
        noteEl.innerHTML = '<span class="font-semibold text-indigo-700">Sumber berubah ke ' + C.esc(activeMeta.title) + ' — klik tombol untuk menerapkan.</span>';
      } else if (activeMeta.siswa === 0) {
        noteEl.innerHTML = '<span class="font-medium text-amber-700">Belum ada data siswa tersedia pada sumber ' + C.esc(activeMeta.title) + '.</span>';
      } else {
        noteEl.innerHTML = 'Menyinkronkan <strong class="text-slate-800">' + C.esc(activeMeta.title) + '</strong> (' + activeMeta.kelas + ' kelas <span aria-hidden="true">·</span> ' + activeMeta.siswa + ' siswa).';
      }
    }
    C.refreshIcons();
  }

  sourceCards.forEach(function (card) {
    card.onclick = function () {
      const id = card.getAttribute('data-sync-source');
      if (id === 'utama' || id === 'simulasi' || id === 'semua') {
        selectedSource = id;
        updateSourceCardsUI();
      }
    };
  });

  async function runSync() {
    if (!syncBtn || syncBtn.disabled) return;
    syncBtn.disabled = true;
    syncBtn.innerHTML = '<i data-lucide="refresh-cw" class="w-3.5 h-3.5 animate-spin"></i><span>Menyinkronkan...</span>';
    C.refreshIcons();
    try {
      const res = await C.cbtApi('sync_master', {
        method: 'POST',
        body: JSON.stringify({ source: selectedSource }),
      });
      const counts = (res && res.counts) || {};
      const activeSrc = (res && res.syncSource) || selectedSource;
      C.cbtReloadWithFlash('Tersinkron dari ' + sourceLabel(activeSrc) + ' (' + (counts.kelas || 0) + ' kelas, ' + (counts.siswa || 0) + ' siswa).');
    } catch (err) {
      syncBtn.disabled = false;
      syncBtn.innerHTML = '<i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Sinkronkan Sekarang</span>';
      C.refreshIcons();
      C.cbtFlash((err && err.message) ? err.message : 'Gagal menyinkronkan data.', 'error');
    }
  }

  if (syncBtn) syncBtn.onclick = runSync;
  document.querySelectorAll('[data-quick-sync]').forEach(function (b) { b.onclick = runSync; });

  // Delete row buttons
  document.querySelectorAll('[data-del-siswa]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.getAttribute('data-del-siswa'));
      const label = btn.getAttribute('data-siswa-label') || ('Peserta #' + urut);
      C.cbtShowConfirmModal({
        title: 'Hapus Peserta CBT',
        itemName: label,
        message: 'Apakah Anda yakin ingin menghapus data peserta ujian ini?',
        onConfirm: async function () {
          await C.cbtApi('delete_siswa', { method: 'POST', body: JSON.stringify({ Urut: urut }) });
          C.cbtReloadWithFlash('Peserta berhasil dihapus.');
        }
      });
    };
  });

  // Combined filter + search
  const searchEl = document.getElementById('cbtSiswaSearchInput');
  const clearSearchBtn = document.getElementById('cbtSiswaSearchClearBtn');
  const kelasSelectEl = document.getElementById('cbtSiswaKelasFilter');
  const cntEl = document.getElementById('cbtSiswaCount');
  const filterEmptyRow = document.getElementById('cbtSiswaFilterEmptyRow');
  const resetFilterBtn = document.getElementById('cbtSiswaResetFilterBtn');
  const filterSourceBtns = Array.from(document.querySelectorAll('[data-filter-source]'));

  function getFilteredObjects() {
    const q = searchEl ? searchEl.value.trim().toLowerCase() : '';
    return allSiswa.filter(function (s) {
      if (activeSourceFilter === 'SIMULASI' && !isSim(s)) return false;
      if (activeSourceFilter === 'UMUM' && isSim(s)) return false;
      if (activeKelasFilter !== 'ALL' && String(s.XKodeKelas || '') !== activeKelasFilter) return false;
      if (!q) return true;
      return String(s.XNamaSiswa || '').toLowerCase().includes(q)
        || String(s.XNomerUjian || '').toLowerCase().includes(q)
        || String(s.XKodeKelas || '').toLowerCase().includes(q)
        || String(s.XNIK || '').toLowerCase().includes(q);
    });
  }

  function applyFilters() {
    const q = searchEl ? searchEl.value.trim().toLowerCase() : '';
    if (clearSearchBtn) clearSearchBtn.classList.toggle('hidden', !q);
    let visibleCount = 0;
    document.querySelectorAll('[data-siswa-row]').forEach(function (tr) {
      const hay = tr.getAttribute('data-siswa-row') || '';
      const rowSrc = tr.getAttribute('data-row-source') || 'UMUM';
      const rowKls = tr.getAttribute('data-row-kelas') || '';
      const matchSource = activeSourceFilter === 'ALL' || rowSrc === activeSourceFilter;
      const matchKelas = activeKelasFilter === 'ALL' || rowKls === activeKelasFilter;
      const matchQuery = !q || hay.includes(q);
      const show = matchSource && matchKelas && matchQuery;
      tr.classList.toggle('hidden', !show);
      if (show) {
        visibleCount++;
        const noCell = tr.querySelector('[data-row-no]');
        if (noCell) noCell.textContent = String(visibleCount);
      }
    });
    if (filterEmptyRow) {
      filterEmptyRow.classList.toggle('hidden', visibleCount > 0);
    }
    if (cntEl) {
      cntEl.innerHTML = '<strong class="text-slate-800">' + visibleCount + '</strong> / ' + allSiswa.length;
    }
    const exportBtn = document.getElementById('cbtExportSiswaCsvBtn');
    if (exportBtn) exportBtn.disabled = visibleCount === 0;
  }

  filterSourceBtns.forEach(function (btn) {
    btn.onclick = function () {
      activeSourceFilter = btn.getAttribute('data-filter-source') || 'ALL';
      filterSourceBtns.forEach(function (b) {
        const active = b === btn;
        b.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap shrink-0 cursor-pointer tabular-nums ' +
          (active ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900');
      });
      applyFilters();
    };
  });

  if (kelasSelectEl) {
    kelasSelectEl.onchange = function () {
      activeKelasFilter = kelasSelectEl.value || 'ALL';
      applyFilters();
    };
  }
  if (searchEl) searchEl.oninput = applyFilters;
  if (clearSearchBtn) {
    clearSearchBtn.onclick = function () {
      if (searchEl) searchEl.value = '';
      applyFilters();
    };
  }
  if (resetFilterBtn) {
    resetFilterBtn.onclick = function () {
      activeSourceFilter = 'ALL';
      activeKelasFilter = 'ALL';
      if (kelasSelectEl) kelasSelectEl.value = 'ALL';
      if (searchEl) searchEl.value = '';
      filterSourceBtns.forEach(function (b) {
        const active = b.getAttribute('data-filter-source') === 'ALL';
        b.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap shrink-0 cursor-pointer tabular-nums ' +
          (active ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900');
      });
      applyFilters();
    };
  }

  // Export CSV
  const exportCsvBtn = document.getElementById('cbtExportSiswaCsvBtn');
  if (exportCsvBtn) {
    exportCsvBtn.onclick = function () {
      const rows = getFilteredObjects();
      if (rows.length === 0) return;
      const escCsv = function (v) { return '"' + String(v === null || v === undefined ? '' : v).replace(/"/g, '""') + '"'; };
      const header = ['No', 'No. Ujian', 'NIS', 'Nama Peserta', 'L/P', 'Kelas', 'Sumber'].map(escCsv).join(',');
      const body = rows.map(function (s, idx) {
        return [
          idx + 1,
          s.XNomerUjian || '',
          s.XNIK || '',
          s.XNamaSiswa || '',
          s.XJenisKelamin || '',
          s.XKodeKelas || '',
          isSim(s) ? 'Data Simulasi' : 'Data Utama'
        ].map(escCsv).join(',');
      }).join('\n');
      const blob = new Blob(['\uFEFF' + header + '\n' + body], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'data-siswa-ujian-' + savedSource + '.csv';
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
      C.cbtFlash(rows.length + ' data peserta diekspor ke CSV.');
    };
  }

  // Generate No. Ujian Modal
  const genBtn = document.getElementById('cbtOpenGenNomerBtn');
  if (genBtn) {
    genBtn.onclick = function () {
      const kelasOptionsHtml =
        '<option value="ALL">Semua Kelas (' + allSiswa.length + ' peserta)</option>' +
        kelasList.map(function (k) {
          const cnt = allSiswa.filter(function (s) { return s.XKodeKelas === k.XKodeKelas; }).length;
          return '<option value="' + C.esc(k.XKodeKelas) + '">' + C.esc(k.XNamaKelas || k.XKodeKelas) + ' (' + cnt + ' peserta)</option>';
        }).join('');

      const modal = document.createElement('div');
      modal.className = 'fixed inset-0 z-[110] bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4';
      modal.innerHTML =
        '<form id="cbtGenNomerForm" class="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">' +
        '<div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-3">' +
        '<div><h3 class="text-base font-bold text-slate-900">Generate Nomor Ujian Peserta</h3>' +
        '<p class="text-xs text-slate-500 mt-0.5">Buat nomor ujian otomatis secara seragam untuk seluruh peserta atau per kelas.</p></div>' +
        '<button type="button" data-close class="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button></div>' +
        '<div class="p-6 space-y-4">' +
        '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">' +
        '<div><label class="block text-xs font-semibold text-slate-600 mb-1.5">Kelas Sasaran</label>' +
        '<select name="targetKelas" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' + kelasOptionsHtml + '</select></div>' +
        '<div><label class="block text-xs font-semibold text-slate-600 mb-1.5">Mode Penomoran</label>' +
        '<select name="mode" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' +
        '<option value="global">Urut Global (Prefix + No. Urut)</option>' +
        '<option value="per_kelas">Per Kelas (Reset tiap kelas)</option></select></div>' +
        '<div><label class="block text-xs font-semibold text-slate-600 mb-1.5">Awalan / Prefix</label>' +
        '<input name="prefix" type="text" value="U-26-" placeholder="U-26-" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm font-mono uppercase outline-none"></div>' +
        '<div><label class="block text-xs font-semibold text-slate-600 mb-1.5">Urutan Peserta</label>' +
        '<select name="sortBy" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' +
        '<option value="kelas_nama">Kelas lalu Nama</option>' +
        '<option value="nama">Nama Peserta (A-Z)</option>' +
        '<option value="nis">NIS</option></select></div>' +
        '<div><label class="block text-xs font-semibold text-slate-600 mb-1.5">Nomor Awal</label>' +
        '<input name="startNumber" type="number" min="1" max="99999" value="1" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm tabular-nums outline-none"></div>' +
        '<div><label class="block text-xs font-semibold text-slate-600 mb-1.5">Jumlah Digit Urut</label>' +
        '<select name="digits" class="w-full bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' +
        '<option value="2">2 Digit (01, 02)</option>' +
        '<option value="3" selected>3 Digit (001, 002)</option>' +
        '<option value="4">4 Digit (0001, 0002)</option></select></div></div>' +
        '<div id="cbtGenNomerPreview" class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2"></div>' +
        '</div>' +
        '<div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">' +
        '<button type="button" data-close class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-xl cursor-pointer">Batal</button>' +
        '<button type="submit" id="cbtGenNomerSubmit" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs cursor-pointer disabled:opacity-50">' +
        '<i data-lucide="wand-2" class="w-3.5 h-3.5"></i><span>Generate Sekarang</span></button></div></form>';
      document.body.appendChild(modal);
      C.refreshIcons();

      const formEl = modal.querySelector('#cbtGenNomerForm');
      const previewEl = modal.querySelector('#cbtGenNomerPreview');
      const submitBtn = modal.querySelector('#cbtGenNomerSubmit');
      let isBusy = false;

      function compactCls(raw) {
        return String(raw || 'UMUM')
          .toUpperCase()
          .replace(/\b(MERDEKA|KELAS|KLS|REGULER|UNGGULAN)\b/g, '')
          .replace(/[^A-Z0-9]/g, '') || 'UMUM';
      }

      function updateGenPreview() {
        const fd = new FormData(formEl);
        const targetKelas = String(fd.get('targetKelas') || 'ALL');
        const mode = fd.get('mode') === 'per_kelas' ? 'per_kelas' : 'global';
        const prefix = String(fd.get('prefix') || '').trim().toUpperCase();
        const sortBy = String(fd.get('sortBy') || 'kelas_nama');
        const startNumber = Math.max(1, Number(fd.get('startNumber')) || 1);
        const digits = Math.max(2, Math.min(6, Number(fd.get('digits')) || 3));

        const targetList = allSiswa
          .filter(function (s) {
            return targetKelas === 'ALL' || String(s.XKodeKelas || '').trim().toUpperCase() === targetKelas.toUpperCase();
          })
          .slice()
          .sort(function (a, b) {
            if (sortBy === 'nama') return String(a.XNamaSiswa || '').localeCompare(String(b.XNamaSiswa || ''), 'id', { numeric: true });
            if (sortBy === 'nis') return String(a.XNIK || '').localeCompare(String(b.XNIK || ''), 'id', { numeric: true });
            const ck = String(a.XKodeKelas || '').localeCompare(String(b.XKodeKelas || ''), 'id', { numeric: true });
            return ck !== 0 ? ck : String(a.XNamaSiswa || '').localeCompare(String(b.XNamaSiswa || ''), 'id', { numeric: true });
          });

        const clsCounters = new Map();
        let gSeq = startNumber;
        const rowsHtml = targetList.slice(0, 3).map(function (stu) {
          let code = '';
          if (mode === 'per_kelas') {
            const kKey = String(stu.XKodeKelas || 'UMUM').trim().toUpperCase();
            const seq = clsCounters.has(kKey) ? clsCounters.get(kKey) : startNumber;
            code = prefix + compactCls(stu.XKodeKelas || 'UMUM') + '-' + String(seq).padStart(digits, '0');
            clsCounters.set(kKey, seq + 1);
          } else {
            code = prefix + String(gSeq).padStart(digits, '0');
            gSeq++;
          }
          return '<div class="flex items-center justify-between gap-2 text-xs">' +
            '<span class="text-slate-700 truncate">' + C.esc(stu.XNamaSiswa) + ' <span class="text-slate-400">(' + C.esc(stu.XKodeKelas) + ')</span></span>' +
            '<span class="font-mono font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md shrink-0 tabular-nums">' + C.esc(code) + '</span>' +
            '</div>';
        }).join('');

        previewEl.innerHTML =
          '<div class="flex items-center justify-between text-xs">' +
          '<span class="font-semibold text-slate-700">Pratinjau Nomor Ujian</span>' +
          '<span class="text-indigo-700 font-semibold tabular-nums">' + targetList.length + ' peserta akan diperbarui</span></div>' +
          (rowsHtml ? '<div class="space-y-1.5">' + rowsHtml + '</div>' : '<p class="text-xs text-slate-400">Tidak ada peserta pada kelas sasaran ini.</p>');
        if (submitBtn && !isBusy) submitBtn.disabled = targetList.length === 0;
      }

      formEl.oninput = updateGenPreview;
      formEl.onchange = updateGenPreview;
      updateGenPreview();

      modal.querySelectorAll('[data-close]').forEach(function (b) {
        b.onclick = function () { if (!isBusy) modal.remove(); };
      });
      modal.onclick = function (ev) { if (ev.target === modal && !isBusy) modal.remove(); };

      formEl.onsubmit = async function (ev) {
        ev.preventDefault();
        if (isBusy) return;
        isBusy = true;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i><span>Memproses...</span>';
        C.refreshIcons();
        try {
          const fd = new FormData(formEl);
          const payload = {
            targetKelas: String(fd.get('targetKelas') || 'ALL'),
            mode: fd.get('mode') === 'per_kelas' ? 'per_kelas' : 'global',
            prefix: String(fd.get('prefix') || '').trim().toUpperCase(),
            sortBy: String(fd.get('sortBy') || 'kelas_nama'),
            startNumber: Math.max(1, Number(fd.get('startNumber')) || 1),
            digits: Math.max(2, Math.min(6, Number(fd.get('digits')) || 3))
          };
          const res = await C.cbtApi('generate_nomer_siswa', { method: 'POST', body: JSON.stringify(payload) });
          modal.remove();
          C.cbtReloadWithFlash('Nomor ujian berhasil dibuat untuk ' + ((res && res.updatedCount) || 0) + ' peserta.');
        } catch (err) {
          isBusy = false;
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i data-lucide="wand-2" class="w-3.5 h-3.5"></i><span>Generate Sekarang</span>';
          C.refreshIcons();
          C.cbtFlash((err && err.message) ? err.message : 'Gagal membuat nomor ujian.', 'error');
        }
      };
    };
  }
})();
</script>
