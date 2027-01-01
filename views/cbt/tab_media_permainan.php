<?php
declare(strict_types=1);

$filesList = is_array($cbtAdminData['files'] ?? null) ? $cbtAdminData['files'] : [];
$initialHistory = is_array($cbtAdminData['gameHistory'] ?? null) ? $cbtAdminData['gameHistory'] : [];
usort($initialHistory, static fn($a, $b) => strcmp((string)($b['playedAt'] ?? ''), (string)($a['playedAt'] ?? '')));

$kelasRawList = is_array($cbtAdminData['kelas'] ?? null) ? $cbtAdminData['kelas'] : [];
$siswaRawList = is_array($cbtAdminData['siswa'] ?? null) ? $cbtAdminData['siswa'] : [];
$totalGames = count($filesList);
$canManageGames = empty($cbtIsStudent);
$cbtGameIsAdmin = !empty($isAdmin) || (($user['role'] ?? '') === 'admin');
$userClassCode = trim((string)($user['kodeKelas'] ?? ($user['classId'] ?? ($cbtClassName ?? ''))));
$userStudentName = trim((string)($user['name'] ?? ($user['studentName'] ?? '')));
$userNoUjian = trim((string)($user['username'] ?? ($user['nomerUjian'] ?? '')));
$isClassLocked = !empty($userClassCode) || $cbtIsStudent;

$isAllToken = static function (string $val): bool {
    $up = strtoupper(trim($val));
    return $up === '' || $up === 'ALL' || $up === 'SEMUA' || $up === '*';
};

$parseKelasList = static function (string $raw) use ($isAllToken): array {
    $s = trim($raw);
    if ($s === '') return [];
    $seen = [];
    $out = [];
    foreach (preg_split('/[,;]+/', $s) ?: [] as $part) {
        $clean = trim($part);
        if ($clean === '' || $isAllToken($clean)) continue;
        $key = strtoupper($clean);
        if (!isset($seen[$key])) {
            $seen[$key] = true;
            $out[] = $clean;
        }
    }
    return $out;
};

$getKelasTingkat = static function (array $k): string {
    $raw = trim((string)($k['XKodeLevel'] ?? ''));
    if ($raw !== '' && strtoupper($raw) !== 'ALL' && strtoupper($raw) !== 'SEMUA') return $raw;
    $name = trim((string)($k['XNamaKelas'] ?? $k['XKodeKelas'] ?? ''));
    if (preg_match('/^(?:Kelas\s*)?(\d+|VII|VIII|IX|X|XI|XII)\b/i', $name, $m)) {
        return strtoupper($m[1]);
    }
    return $name !== '' ? $name : 'Umum';
};

$selectableKelas = [];
$tingkatSet = [];
$kelasNameMap = [];
foreach ($kelasRawList as $k) {
    $namaRaw = trim((string)($k['XNamaKelas'] ?? ''));
    $kode = trim((string)($k['XKodeKelas'] ?? ''));
    if ($kode === '' && $namaRaw !== '') {
        $kode = $namaRaw;
    }
    $nama = $namaRaw !== '' ? $namaRaw : $kode;
    if ($isAllToken($kode) || $isAllToken($nama)) continue;
    $lvl = $getKelasTingkat($k);
    if ($isAllToken($lvl)) continue;
    $selectableKelas[] = ['kode' => $kode, 'nama' => $nama, 'level' => $lvl];
    $tingkatSet[$lvl] = true;
    $kelasNameMap[strtoupper($kode)] = $nama;
}
$tingkatList = array_keys($tingkatSet);
natsort($tingkatList);
$tingkatList = array_values($tingkatList);

$siswaOptions = [];
foreach ($siswaRawList as $s) {
    $nama = trim((string)($s['XNamaSiswa'] ?? ''));
    if ($nama === '') continue;
    $kodeKls = trim((string)($s['XKodeKelas'] ?? ''));
    $siswaOptions[] = [
        'nama' => $nama,
        'noUjian' => trim((string)($s['XNomerUjian'] ?? '')),
        'nik' => trim((string)($s['XNIK'] ?? '')),
        'kelas' => $kodeKls,
        'kelasNama' => $kelasNameMap[strtoupper($kodeKls)] ?? $kodeKls,
        'level' => trim((string)($s['XKodeLevel'] ?? '')),
    ];
}

$getSafeUrl = static function (string $raw): ?string {
    $s = trim($raw);
    if ($s === '') return null;
    $parts = parse_url($s);
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    if ($scheme === 'http' || $scheme === 'https') {
        return $s;
    }
    return null;
};
$getHost = static function (string $raw) use ($getSafeUrl): string {
    $safe = $getSafeUrl($raw);
    if ($safe === null) return 'url-permainan';
    $host = (string)(parse_url($safe, PHP_URL_HOST) ?? 'url-permainan');
    return preg_replace('/^www\./i', '', $host) ?: 'url-permainan';
};

$domains = [];
$gamesJson = [];
foreach ($filesList as $fi) {
    $rawU = (string)($fi['XNamaFile'] ?? '');
    $safeU = $getSafeUrl($rawU);
    $h = $getHost($rawU);
    if ($h !== 'url-permainan') {
        $domains[$h] = true;
    }
    if ($safeU !== null) {
        $kList = $parseKelasList((string)($fi['XKodeKelas'] ?? ''));
        $kLabels = array_map(static fn ($c) => $kelasNameMap[strtoupper($c)] ?? $c, $kList);
        $gamesJson[] = [
            'urut' => (int)($fi['Urut'] ?? 0),
            'title' => trim((string)($fi['XJudul'] ?? '')) !== '' ? trim((string)$fi['XJudul']) : $h,
            'url' => $safeU,
            'level' => trim((string)($fi['XLevel'] ?? '')),
            'kelasList' => $kList,
            'kelasLabels' => $kLabels,
        ];
    }
}
$platformCount = count($domains);
$themes = [
    ['card' => 'from-violet-50/90 via-white to-fuchsia-50/80 border-violet-200/80', 'bar' => 'from-violet-600 via-purple-600 to-fuchsia-500', 'badge' => 'bg-violet-100 text-violet-800 border-violet-200'],
    ['card' => 'from-sky-50/90 via-white to-cyan-50/80 border-sky-200/80', 'bar' => 'from-blue-600 via-sky-500 to-cyan-500', 'badge' => 'bg-sky-100 text-sky-800 border-sky-200'],
    ['card' => 'from-emerald-50/90 via-white to-teal-50/80 border-emerald-200/80', 'bar' => 'from-emerald-600 via-teal-500 to-cyan-500', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
    ['card' => 'from-amber-50/90 via-white to-orange-50/80 border-amber-200/80', 'bar' => 'from-amber-500 via-orange-500 to-rose-500', 'badge' => 'bg-amber-100 text-amber-800 border-amber-200'],
];
?>
<div class="space-y-5" id="cbtGameMediaRoot">
  <!-- Hero Banner with function buttons directly below description -->
  <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-fuchsia-600 via-violet-600 to-cyan-500 cbt-animated-gradient text-white p-5 md:p-6 shadow-md cbt-fade-up">
    <div class="relative space-y-2">
      <div class="inline-flex items-center gap-2 text-fuchsia-50/95 text-xs font-semibold">
        <i data-lucide="gamepad-2" class="w-4 h-4 shrink-0"></i>
        <span>Media Interaktif CBT</span>
      </div>
      <h3 class="text-xl md:text-2xl font-extrabold tracking-tight font-display text-white">Media Permainan</h3>
      <p class="text-xs md:text-sm text-fuchsia-50/95 tabular-nums flex flex-wrap items-center gap-x-2 gap-y-0.5">
        <span><?= $totalGames ?> URL permainan</span>
        <span aria-hidden="true">&middot;</span>
        <span><?= $platformCount ?> platform</span>
      </p>
      <div class="pt-2 flex flex-wrap items-center gap-2">
        <?php if ($canManageGames): ?>
          <button type="button" id="cbtGameOpenCreateBtn" class="inline-flex items-center justify-center gap-1.5 bg-white hover:bg-fuchsia-50 text-violet-700 text-xs font-bold px-4 py-2 rounded-xl shadow-sm transition-all whitespace-nowrap cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah URL Permainan</span>
          </button>
        <?php endif; ?>
        <button type="button" id="cbtGameOpenRecordBtn" <?= count($gamesJson) === 0 ? 'disabled' : '' ?> class="inline-flex items-center justify-center gap-1.5 bg-emerald-500 hover:bg-emerald-600 disabled:opacity-50 text-white text-xs font-bold px-4 py-2 rounded-xl shadow-sm transition-all whitespace-nowrap cursor-pointer">
          <i data-lucide="user-check" class="w-4 h-4"></i>
          <span>Catat Pemain</span>
        </button>
        <button type="button" id="cbtGameScrollHistoryBtn" class="inline-flex items-center justify-center gap-1.5 bg-white/15 hover:bg-white/25 border border-white/30 text-white text-xs font-bold px-4 py-2 rounded-xl whitespace-nowrap cursor-pointer">
          <i data-lucide="history" class="w-4 h-4"></i>
          <span id="cbtGameHistoryBtnLabel">Riwayat Bermain (<?= count($initialHistory) ?>)</span>
        </button>
      </div>
    </div>
  </div>

  <?php if ($canManageGames): ?>
  <!-- Input URL Permainan Form -->
  <div id="cbtGameFormCard" class="<?= $totalGames === 0 ? '' : 'hidden ' ?>bg-gradient-to-br from-violet-50/75 via-white to-cyan-50/75 border border-violet-200/80 rounded-2xl p-4 md:p-5 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h4 id="cbtGameFormTitle" class="text-sm font-bold text-slate-900 font-display">Tambah URL Permainan</h4>
        <p class="text-xs text-slate-500 mt-0.5">Masukkan tautan URL permainan, pilih tingkat kelas, lalu centang satu atau lebih kelas (tanpa opsi Semua).</p>
      </div>
      <?php if ($totalGames > 0): ?>
        <button type="button" id="cbtGameCloseFormBtn" class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer" title="Tutup formulir">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      <?php endif; ?>
    </div>

    <form id="cbtGameForm" class="space-y-3">
      <input type="hidden" id="cbtGameEditUrut" value="">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
        <div class="md:col-span-7">
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">URL Permainan <span class="text-rose-500">*</span></label>
          <input type="url" id="cbtGameUrlInput" name="XNamaFile" placeholder="https://wordwall.net/... atau https://quizizz.com/..." required class="w-full bg-white border border-slate-200 focus:border-violet-500 focus:ring-2 focus:ring-violet-100 rounded-xl px-3.5 py-2.5 text-xs outline-none">
        </div>
        <div class="md:col-span-5">
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Permainan <span class="text-slate-400 font-normal">(Opsional)</span></label>
          <input type="text" id="cbtGameTitleInput" name="XJudul" placeholder="Contoh: Kuis Pecahan Kelas 7" class="w-full bg-white border border-slate-200 focus:border-violet-500 focus:ring-2 focus:ring-violet-100 rounded-xl px-3.5 py-2.5 text-xs outline-none">
        </div>
        <div class="md:col-span-4">
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tingkat Kelas <span class="text-rose-500">*</span></label>
          <select id="cbtGameLevelSelect" name="XLevel" <?= count($tingkatList) > 0 ? 'required' : '' ?> class="w-full bg-white border border-slate-200 focus:border-violet-500 focus:ring-2 focus:ring-violet-100 rounded-xl px-3.5 py-2.5 text-xs outline-none">
            <option value="">-- Pilih Tingkat Kelas --</option>
            <?php foreach ($tingkatList as $lvl): ?>
              <option value="<?= e($lvl) ?>"><?= e($lvl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="md:col-span-8">
          <div class="flex items-center justify-between gap-2 mb-1.5">
            <label class="block text-xs font-semibold text-slate-700">Kelas <span class="text-rose-500">*</span> <span class="font-normal text-slate-400">(bisa pilih lebih dari satu)</span></label>
            <span id="cbtGameKelasCount" class="text-[11px] font-semibold text-indigo-700"></span>
          </div>
          <div id="cbtGameKelasCheckboxBox" class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-2.5 text-xs text-slate-400">
            Pilih tingkat kelas terlebih dahulu untuk menampilkan daftar kelas.
          </div>
        </div>
      </div>

      <div class="flex justify-end gap-2 pt-1">
        <button type="submit" id="cbtGameSubmitBtn" class="inline-flex items-center justify-center gap-1.5 bg-gradient-to-r from-violet-600 to-fuchsia-600 hover:from-violet-700 hover:to-fuchsia-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all whitespace-nowrap cursor-pointer">
          <i data-lucide="check" class="w-3.5 h-3.5"></i>
          <span id="cbtGameSubmitLabel">Simpan URL</span>
        </button>
      </div>
    </form>
  </div>
  <?php endif; ?>

  <?php if ($totalGames > 0): ?>
    <div class="relative max-w-md">
      <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
      <input type="text" id="cbtGameSearchInput" placeholder="Cari nama, URL, tingkat, atau kelas..." class="w-full bg-slate-50/80 focus:bg-white border border-slate-200 focus:border-violet-500 focus:ring-2 focus:ring-violet-100 rounded-xl pl-10 pr-4 py-2 text-xs text-slate-800 outline-none">
    </div>

    <div id="cbtGameGridView" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
      <?php foreach ($filesList as $idx => $gItem):
        $urut = (int)($gItem['Urut'] ?? 0);
        $rawUrl = (string)($gItem['XNamaFile'] ?? '');
        $safeUrl = $getSafeUrl($rawUrl);
        $host = $getHost($rawUrl);
        $judul = trim((string)($gItem['XJudul'] ?? '')) !== '' ? trim((string)$gItem['XJudul']) : $host;
        $gLevel = trim((string)($gItem['XLevel'] ?? ''));
        $gKodeKelasRaw = trim((string)($gItem['XKodeKelas'] ?? ''));
        $gKelasList = $parseKelasList($gKodeKelasRaw);
        $gKelasLabels = array_map(static fn ($c) => $kelasNameMap[strtoupper($c)] ?? $c, $gKelasList);
        $created = (string)($gItem['XCreated'] ?? '-');
        $th = $themes[$idx % count($themes)];
        $searchKey = strtolower($judul . ' ' . $rawUrl . ' ' . $gLevel . ' ' . implode(' ', $gKelasLabels) . ' ' . $created);
      ?>
        <article class="cbt-game-item rounded-2xl border bg-gradient-to-br <?= $th['card'] ?> shadow-xs hover:shadow-md transition-all overflow-hidden flex flex-col" data-search="<?= e($searchKey) ?>">
          <div class="px-4 py-3 bg-gradient-to-r <?= $th['bar'] ?> text-white flex items-center gap-2 min-w-0">
            <span class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center shrink-0"><i data-lucide="gamepad-2" class="w-4 h-4"></i></span>
            <div class="min-w-0">
              <div class="text-xs font-bold truncate"><?= e($judul) ?></div>
              <div class="text-[11px] text-white/85 truncate"><?= e($host) ?></div>
            </div>
          </div>
          <div class="p-4 flex-1 space-y-2.5">
            <?php if ($gLevel !== '' || count($gKelasLabels) > 0): ?>
              <div class="flex flex-wrap gap-1.5">
                <?php if ($gLevel !== ''): ?>
                  <span class="px-2 py-0.5 rounded-md border border-violet-200 bg-violet-50 text-violet-700 text-[10px] font-semibold"><?= e($gLevel) ?></span>
                <?php endif; ?>
                <?php foreach ($gKelasLabels as $kl): ?>
                  <span class="px-2 py-0.5 rounded-md border border-sky-200 bg-sky-50 text-sky-700 text-[10px] font-semibold"><?= e($kl) ?></span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <div class="text-[11px] font-mono text-slate-600 bg-white/85 border border-slate-200/80 rounded-xl px-3 py-2 break-all line-clamp-2"><?= e($rawUrl) ?></div>
            <div class="flex items-center justify-between text-[11px] text-slate-500">
              <span class="px-2 py-0.5 rounded-md border text-[10px] font-semibold <?= $th['badge'] ?>">URL Permainan</span>
              <span class="tabular-nums"><?= e($created) ?></span>
            </div>
          </div>
          <div class="px-4 py-2.5 bg-white/75 border-t border-slate-200/70 flex flex-wrap items-center justify-between gap-1.5">
            <div class="flex items-center gap-1.5">
              <?php if ($safeUrl !== null): ?>
                <button type="button" data-play-urut="<?= $urut ?>" data-play-mode="embed" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-bold bg-violet-600 hover:bg-violet-700 text-white rounded-lg cursor-pointer">
                  <i data-lucide="play" class="w-3 h-3"></i>
                  <span>Mainkan</span>
                </button>
                <button type="button" data-play-urut="<?= $urut ?>" data-play-mode="open_tab" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-lg cursor-pointer" title="Catat pemain lalu buka tab baru">
                  <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                </button>
              <?php endif; ?>
            </div>
            <div class="flex items-center gap-1">
              <button type="button" data-copy-game="<?= e($rawUrl) ?>" class="p-1.5 text-slate-600 hover:text-violet-700 hover:bg-violet-50 rounded-lg cursor-pointer" title="Salin URL"><i data-lucide="copy" class="w-3.5 h-3.5"></i></button>
              <?php if ($canManageGames): ?>
                <button type="button" data-edit-game="<?= $urut ?>" data-edit-url="<?= e($rawUrl) ?>" data-edit-title="<?= e((string)($gItem['XJudul'] ?? '')) ?>" data-edit-level="<?= e($gLevel) ?>" data-edit-kelas="<?= e($gKodeKelasRaw) ?>" class="p-1.5 text-slate-600 hover:text-amber-700 hover:bg-amber-50 rounded-lg cursor-pointer" title="Edit URL"><i data-lucide="edit-3" class="w-3.5 h-3.5"></i></button>
              <?php endif; ?>
              <?php if ($cbtGameIsAdmin): ?>
                <button type="button" data-del-game="<?= $urut ?>" data-game-label="<?= e($judul) ?>" class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg cursor-pointer" title="Hapus URL"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
              <?php else: ?>
                <button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"><i data-lucide="lock" class="w-3.5 h-3.5"></i></button>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="bg-white border border-dashed border-violet-200 rounded-2xl p-8 text-center space-y-2">
      <div class="w-12 h-12 mx-auto rounded-2xl bg-violet-50 text-violet-600 flex items-center justify-center">
        <i data-lucide="gamepad-2" class="w-6 h-6"></i>
      </div>
      <div class="text-sm font-bold text-slate-800">Belum ada URL permainan</div>
      <p class="text-xs text-slate-500 max-w-sm mx-auto"><?= $canManageGames ? 'Gunakan tombol Tambah URL Permainan di atas untuk menyimpan tautan media permainan interaktif.' : 'Belum ada media permainan yang tersedia saat ini.' ?></p>
    </div>
  <?php endif; ?>

  <!-- Riwayat Bermain Section (Server-persisted via api_cbt.php) -->
  <div id="cbtGameHistorySection" class="rounded-2xl border border-slate-200/80 bg-white shadow-sm overflow-hidden scroll-mt-4">
    <div class="flex flex-col gap-3 border-b border-slate-200/80 bg-gradient-to-r from-emerald-50/80 via-white to-indigo-50/70 p-4 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex items-start gap-3">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-xs">
          <i data-lucide="history" class="w-5 h-5"></i>
        </div>
        <div>
          <h4 class="text-sm font-bold text-slate-800">Riwayat Bermain</h4>
          <p class="text-xs text-slate-500">Catatan siswa yang bermain pada setiap URL permainan.</p>
        </div>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <span id="cbtGameHistorySessionsBadge" class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700">
          <i data-lucide="history" class="w-3.5 h-3.5"></i>
          <span id="cbtGameHistorySessionsText"><?= count($initialHistory) ?> Sesi</span>
        </span>
        <span id="cbtGameHistoryPlayersBadge" class="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 font-semibold text-indigo-700">
          <i data-lucide="users" class="w-3.5 h-3.5"></i>
          <span id="cbtGameHistoryPlayersText">0 Pemain</span>
        </span>
      </div>
    </div>

    <div class="flex flex-col gap-2.5 border-b border-slate-100 bg-slate-50/70 p-3.5 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex flex-1 flex-col gap-2 sm:flex-row sm:items-center">
        <div class="relative flex-1 max-w-sm">
          <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
          <input type="text" id="cbtGameHistorySearch" placeholder="Cari nama siswa, no. ujian, kelas, atau game..." class="w-full rounded-xl border border-slate-200 bg-white pl-8 pr-3 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/15">
        </div>
        <?php if (count($gamesJson) > 0): ?>
          <select id="cbtGameHistoryFilter" class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-700 focus:border-emerald-400 focus:outline-none">
            <option value="0">Filter: Semua Permainan</option>
            <?php foreach ($gamesJson as $gf): ?>
              <option value="<?= (int)$gf['urut'] ?>"><?= e((string)$gf['title']) ?></option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" id="cbtGameReloadHistoryBtn" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
          <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
          <span>Muat Ulang</span>
        </button>
        <?php if ($cbtGameIsAdmin): ?>
          <button type="button" id="cbtGameClearHistoryBtn" class="hidden inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            <span>Hapus Semua</span>
          </button>
        <?php else: ?>
          <button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-400 cursor-not-allowed opacity-80">
            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            <span>Hapus Semua</span>
          </button>
        <?php endif; ?>
      </div>
    </div>

    <div id="cbtGameHistoryTableWrap" class="overflow-x-auto">
      <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
        <thead id="cbtGameHistoryHead" class="bg-slate-50 font-semibold uppercase tracking-wide text-slate-500">
          <tr>
            <th class="px-4 py-2.5">Waktu</th>
            <th class="px-4 py-2.5">Nama Siswa / Pemain</th>
            <th class="px-4 py-2.5">No. Ujian</th>
            <th class="px-4 py-2.5">Kelas</th>
            <th class="px-4 py-2.5">Permainan</th>
            <th class="px-4 py-2.5">Mode</th>
            <?php if ($canManageGames): ?><th class="px-4 py-2.5 text-right">Hapus</th><?php endif; ?>
          </tr>
        </thead>
        <tbody id="cbtGameHistoryBody" class="divide-y divide-slate-100">
          <tr><td colspan="<?= $canManageGames ? '7' : '6' ?>" class="px-4 py-8 text-center text-slate-400">Belum ada riwayat siswa bermain.</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Catat Pemain Modal (Strictly filtered by selected game's class(es)) -->
  <div id="cbtGamePlayerModal" class="hidden fixed inset-0 z-[135] bg-slate-900/65 backdrop-blur-xs items-center justify-center p-3">
    <form id="cbtGamePlayerForm" class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
      <div class="px-5 py-3.5 bg-gradient-to-r from-indigo-600 to-emerald-600 text-white flex items-center justify-between gap-2">
        <div class="min-w-0">
          <div class="text-sm font-bold">Catat Pemain Bermain</div>
          <div id="cbtGamePlayerSubtitle" class="text-[11px] text-white/85 truncate">Daftar siswa disesuaikan dengan kelas yang dipilih.</div>
        </div>
        <button type="button" id="cbtGamePlayerClose" class="p-1 bg-white/15 hover:bg-white/25 rounded-lg cursor-pointer">&times;</button>
      </div>
      <div class="p-5 space-y-3">
        <div id="cbtGamePickerWrap" class="hidden">
          <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih URL Permainan <span class="text-rose-500">*</span></label>
          <select id="cbtGamePickerSelect" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs"></select>
        </div>
        <div>
          <label for="cbtGamePlayerKelasSelect" class="block text-xs font-semibold text-slate-700 mb-1">Pilih Kelas <span class="text-rose-500">*</span></label>
          <select id="cbtGamePlayerKelasSelect" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs disabled:bg-slate-100 disabled:text-slate-400">
            <option value="">-- Pilih kelas --</option>
          </select>
        </div>
        <div>
          <label id="cbtGamePlayerSelectLabel" class="block text-xs font-semibold text-slate-700 mb-1">Pilih Siswa</label>
          <select id="cbtGamePlayerSelect" disabled class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs disabled:bg-slate-100 disabled:text-slate-400">
            <option value="">-- Pilih kelas terlebih dahulu --</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Siswa / Pemain <span class="text-rose-500">*</span></label>
          <input type="text" id="cbtGamePlayerName" required placeholder="Pilih dari daftar atau ketik manual..." class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">No. Ujian (Opsional)</label>
          <input type="text" id="cbtGamePlayerNoUjian" placeholder="Opsional" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono">
        </div>
      </div>
      <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
        <button type="button" id="cbtGamePlayerCancel" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-white border border-slate-200 rounded-xl cursor-pointer">Batal</button>
        <button type="submit" id="cbtGamePlayerSubmit" class="px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl cursor-pointer">Mulai Bermain &amp; Catat</button>
        <a id="cbtGamePlayerExternal" href="#" target="_blank" rel="noopener noreferrer" class="hidden px-4 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl">Buka Tab Baru &amp; Catat</a>
      </div>
    </form>
  </div>

  <!-- Embedded Game Preview Modal -->
  <div id="cbtGamePlayModal" class="hidden fixed inset-0 z-[140] bg-slate-900/75 backdrop-blur-xs items-center justify-center p-2 sm:p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-6xl h-[90vh] flex flex-col overflow-hidden">
      <div class="px-4 py-3 bg-gradient-to-r from-violet-700 via-purple-700 to-fuchsia-600 text-white flex items-center justify-between gap-3 shrink-0">
        <div class="min-w-0">
          <div id="cbtGamePlayTitle" class="text-sm font-bold truncate">Media Permainan</div>
          <div id="cbtGamePlayUrlText" class="text-[11px] text-white/80 truncate"></div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <a id="cbtGamePlayExternal" href="#" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold bg-white/15 hover:bg-white/25 border border-white/25 rounded-lg">Buka Tab Baru</a>
          <button type="button" id="cbtGamePlayClose" class="p-1.5 bg-white/15 hover:bg-white/25 rounded-lg cursor-pointer" aria-label="Tutup">&times;</button>
        </div>
      </div>
      <iframe id="cbtGamePlayFrame" src="about:blank" class="flex-1 w-full border-0 bg-white" allow="fullscreen; autoplay; clipboard-write" sandbox="allow-scripts allow-same-origin allow-forms allow-popups"></iframe>
    </div>
  </div>
</div>

<script>
(function () {
  const C = window.CBT_APP;
  if (!C) return;
  const kelasData = <?= json_encode($selectableKelas, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const siswaData = <?= json_encode($siswaOptions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const gamesData = <?= json_encode($gamesJson, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const canManageGames = <?= $canManageGames ? 'true' : 'false' ?>;
  const userClassLocked = <?= json_encode($userClassCode) ?>;
  const isStudentAccount = <?= json_encode($cbtIsStudent) ?>;
  const userStudentName = <?= json_encode($userStudentName) ?>;
  const userNoUjian = <?= json_encode($userNoUjian) ?>;
  let gameHistoryRows = <?= json_encode(array_values($initialHistory), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

  const formCard = document.getElementById('cbtGameFormCard');
  const formTitle = document.getElementById('cbtGameFormTitle');
  const submitLabel = document.getElementById('cbtGameSubmitLabel');
  const editUrutInput = document.getElementById('cbtGameEditUrut');
  const urlInput = document.getElementById('cbtGameUrlInput');
  const titleInput = document.getElementById('cbtGameTitleInput');
  const levelSelect = document.getElementById('cbtGameLevelSelect');
  const kelasCheckboxBox = document.getElementById('cbtGameKelasCheckboxBox');
  const kelasCountLabel = document.getElementById('cbtGameKelasCount');
  const form = document.getElementById('cbtGameForm');
  const searchInput = document.getElementById('cbtGameSearchInput');
  const openBtn = document.getElementById('cbtGameOpenCreateBtn');
  const openRecordBtn = document.getElementById('cbtGameOpenRecordBtn');
  const closeBtn = document.getElementById('cbtGameCloseFormBtn');
  const scrollHistoryBtn = document.getElementById('cbtGameScrollHistoryBtn');
  const historyBtnLabel = document.getElementById('cbtGameHistoryBtnLabel');
  const historySection = document.getElementById('cbtGameHistorySection');
  const historySessionsText = document.getElementById('cbtGameHistorySessionsText');
  const historyPlayersText = document.getElementById('cbtGameHistoryPlayersText');
  const historySearchInput = document.getElementById('cbtGameHistorySearch');
  const historyFilterSelect = document.getElementById('cbtGameHistoryFilter');
  const reloadHistoryBtn = document.getElementById('cbtGameReloadHistoryBtn');
  const clearHistoryBtn = document.getElementById('cbtGameClearHistoryBtn');
  const historyBody = document.getElementById('cbtGameHistoryBody');

  let selectedKelasCodes = [];

  function escHtml(s) {
    return String(s || '').replace(/[&<>"']/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
    });
  }
  function formatDateTimeId(raw) {
    if (!raw) return '-';
    const d = new Date(raw);
    if (isNaN(d.getTime())) {
      const m = String(raw).trim().match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/);
      if (m) return m[3] + '-' + m[2] + '-' + m[1] + (m[4] && m[5] ? ' ' + m[4] + ':' + m[5] : '');
      return String(raw);
    }
    const pad = function (n) { return String(n).padStart(2, '0'); };
    return pad(d.getDate()) + '-' + pad(d.getMonth() + 1) + '-' + d.getFullYear() + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes());
  }
  function parseKelasString(raw) {
    return String(raw || '').split(/[,;]+/).map(function (s) { return s.trim(); }).filter(function (s) {
      var up = s.toUpperCase();
      return s !== '' && up !== 'ALL' && up !== 'SEMUA' && up !== '*';
    });
  }

  function renderKelasCheckboxes(levelVal) {
    if (!kelasCheckboxBox) return;
    if (!levelVal) {
      kelasCheckboxBox.className = 'rounded-xl border border-dashed border-slate-200 bg-slate-50 p-2.5 text-xs text-slate-400';
      kelasCheckboxBox.innerHTML = 'Pilih tingkat kelas terlebih dahulu untuk menampilkan daftar kelas.';
      if (kelasCountLabel) kelasCountLabel.textContent = '';
      return;
    }
    const lvlKey = String(levelVal || '').trim().toUpperCase();
    const matches = kelasData.filter(function (k) {
      return String(k.level || '').trim().toUpperCase() === lvlKey;
    });
    if (!matches.length) {
      kelasCheckboxBox.className = 'rounded-xl border border-dashed border-amber-200 bg-amber-50 p-2.5 text-xs text-amber-700';
      kelasCheckboxBox.innerHTML = 'Tidak ada kelas terdaftar pada tingkat ini.';
      if (kelasCountLabel) kelasCountLabel.textContent = '';
      return;
    }
    kelasCheckboxBox.className = 'grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2 rounded-xl border border-slate-200 bg-slate-50/70 p-2.5';
    kelasCheckboxBox.innerHTML = '';
    matches.forEach(function (k) {
      const isChecked = selectedKelasCodes.some(function (c) { return c.toUpperCase() === k.kode.toUpperCase(); });
      const lbl = document.createElement('label');
      lbl.className = 'flex items-center gap-2 rounded-lg border px-2.5 py-2 text-xs font-semibold cursor-pointer ' +
        (isChecked ? 'border-indigo-400 bg-indigo-50 text-indigo-800' : 'border-slate-200 bg-white text-slate-700');
      const cb = document.createElement('input');
      cb.type = 'checkbox';
      cb.checked = isChecked;
      cb.className = 'h-3.5 w-3.5 rounded border-slate-300 text-indigo-600';
      cb.onchange = function () {
        if (cb.checked) {
          if (!selectedKelasCodes.some(function (c) { return c.toUpperCase() === k.kode.toUpperCase(); })) {
            selectedKelasCodes.push(k.kode);
          }
        } else {
          selectedKelasCodes = selectedKelasCodes.filter(function (c) { return c.toUpperCase() !== k.kode.toUpperCase(); });
        }
        renderKelasCheckboxes(levelVal);
      };
      const sp = document.createElement('span');
      sp.className = 'truncate';
      sp.textContent = k.nama;
      lbl.appendChild(cb);
      lbl.appendChild(sp);
      kelasCheckboxBox.appendChild(lbl);
    });
    if (kelasCountLabel) {
      const cnt = selectedKelasCodes.filter(function (c) {
        return matches.some(function (m) { return m.kode.toUpperCase() === c.toUpperCase(); });
      }).length;
      kelasCountLabel.textContent = cnt > 0 ? cnt + ' kelas dipilih' : '';
    }
  }

  if (levelSelect) {
    levelSelect.addEventListener('change', function () {
      selectedKelasCodes = [];
      renderKelasCheckboxes(levelSelect.value);
    });
    if (levelSelect.value) {
      renderKelasCheckboxes(levelSelect.value);
    }
  }

  function getFilteredHistory() {
    const q = historySearchInput ? historySearchInput.value.trim().toLowerCase() : '';
    const fUrut = historyFilterSelect ? Number(historyFilterSelect.value || 0) : 0;
    return gameHistoryRows.filter(function (h) {
      if (fUrut > 0 && Number(h.fileUrut || 0) !== fUrut) return false;
      if (!q) return true;
      const hay = [
        h.namaSiswa, h.nomerUjian, h.nik, h.judul, h.url, h.level, h.kodeKelas, h.namaKelas
      ].filter(Boolean).join(' ').toLowerCase();
      return hay.indexOf(q) !== -1;
    });
  }

  function renderHistory() {
    const total = gameHistoryRows.length;
    const uniquePlayers = new Set(gameHistoryRows.map(function (h) {
      return String(h.nomerUjian || h.namaSiswa || '').trim().toLowerCase();
    }).filter(Boolean)).size;
    if (historyBtnLabel) historyBtnLabel.textContent = 'Riwayat Bermain (' + total + ')';
    if (historySessionsText) historySessionsText.textContent = total + ' Sesi';
    if (historyPlayersText) historyPlayersText.textContent = uniquePlayers + ' Pemain';
    if (clearHistoryBtn) clearHistoryBtn.classList.toggle('hidden', total === 0);

    const rows = getFilteredHistory();
    const tableWrap = document.getElementById('cbtGameHistoryTableWrap');
    const tableHead = document.getElementById('cbtGameHistoryHead');
    const isScrollable = rows.length >= 50;
    if (tableWrap) {
      tableWrap.className = isScrollable ? 'overflow-x-auto overflow-y-auto max-h-[65vh]' : 'overflow-x-auto';
    }
    if (tableHead) {
      tableHead.className = isScrollable
        ? 'sticky top-0 z-10 bg-slate-50 font-semibold uppercase tracking-wide text-slate-500 shadow-[0_1px_0_0_rgb(226,232,240)]'
        : 'bg-slate-50 font-semibold uppercase tracking-wide text-slate-500';
    }
    if (!historyBody) return;
    if (!rows.length) {
      const msgEmpty = total === 0
        ? 'Belum ada riwayat siswa bermain. Klik Mainkan, Buka Tab Baru, atau Catat Pemain untuk mulai mencatat.'
        : 'Tidak ada riwayat yang cocok dengan filter.';
      historyBody.innerHTML = '<tr><td colspan="' + (canManageGames ? 7 : 6) + '" class="px-4 py-8 text-center text-slate-400">' + escHtml(msgEmpty) + '</td></tr>';
      return;
    }
    historyBody.innerHTML = rows.map(function (h) {
      const klsParts = [];
      if (h.level) {
        klsParts.push('<span class="rounded border border-violet-200 bg-violet-50 px-1.5 py-0.5 text-[10px] font-semibold text-violet-700">' + escHtml(h.level) + '</span>');
      }
      if (h.namaKelas || h.kodeKelas) {
        klsParts.push('<span class="rounded border border-sky-200 bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700">' + escHtml(h.namaKelas || h.kodeKelas) + '</span>');
      }
      const modeBadge = h.mode === 'open_tab'
        ? '<span class="inline-flex rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700">Tab Baru</span>'
        : '<span class="inline-flex rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">Popup</span>';
      return '<tr class="hover:bg-slate-50/70">' +
        '<td class="px-4 py-2.5 whitespace-nowrap text-slate-500 tabular-nums">' + escHtml(formatDateTimeId(h.playedAt)) + '</td>' +
        '<td class="px-4 py-2.5 font-semibold text-slate-800">' + escHtml(h.namaSiswa) + '</td>' +
        '<td class="px-4 py-2.5 font-mono text-slate-600">' + escHtml(h.nomerUjian || '-') + '</td>' +
        '<td class="px-4 py-2.5">' + (klsParts.length ? '<div class="flex flex-wrap gap-1">' + klsParts.join('') + '</div>' : '<span class="text-slate-400">-</span>') + '</td>' +
        '<td class="px-4 py-2.5 max-w-[220px]"><div class="truncate font-medium text-slate-700" title="' + escHtml(h.judul) + '">' + escHtml(h.judul || h.url) + '</div><div class="truncate font-mono text-[10px] text-slate-400" title="' + escHtml(h.url) + '">' + escHtml(h.url) + '</div></td>' +
        '<td class="px-4 py-2.5 whitespace-nowrap">' + modeBadge + '</td>' +
        (canManageGames ? '<td class="px-4 py-2.5 text-right"><button type="button" data-del-history-id="' + escHtml(h.id) + '" data-del-history-label="' + escHtml((h.namaSiswa || '') + ' — ' + (h.judul || h.url || '')) + '" class="rounded-lg border border-rose-200/80 bg-white px-2 py-1 text-[11px] font-semibold text-rose-500 hover:bg-rose-50 hover:text-rose-700 cursor-pointer">Hapus</button></td>' : '') +
        '</tr>';
    }).join('');
    historyBody.querySelectorAll('[data-del-history-id]').forEach(function (btn) {
      btn.onclick = function () {
        const hid = btn.getAttribute('data-del-history-id') || '';
        const hlabel = btn.getAttribute('data-del-history-label') || 'Catatan bermain';
        C.cbtShowConfirmModal({
          title: 'Hapus Riwayat Bermain',
          itemName: hlabel,
          message: 'Hapus catatan bermain ini?',
          onConfirm: async function () {
            await C.cbtApi('delete_game_history', { method: 'POST', body: JSON.stringify({ id: hid }) });
            gameHistoryRows = gameHistoryRows.filter(function (item) { return String(item.id) !== hid; });
            renderHistory();
            C.cbtFlash('Catatan riwayat bermain dihapus.', 'success');
          }
        });
      };
    });
  }

  async function refreshHistoryFromServer() {
    try {
      const data = await C.cbtApi('game_history', { method: 'GET' });
      if (Array.isArray(data)) {
        gameHistoryRows = data;
        renderHistory();
      }
    } catch (err) {
      C.cbtFlash((err && err.message) || 'Gagal memuat riwayat bermain.', 'error');
    }
  }

  renderHistory();
  if (historySearchInput) historySearchInput.oninput = renderHistory;
  if (historyFilterSelect) historyFilterSelect.onchange = renderHistory;
  if (reloadHistoryBtn) reloadHistoryBtn.onclick = refreshHistoryFromServer;

  if (scrollHistoryBtn && historySection) {
    scrollHistoryBtn.onclick = function () {
      historySection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };
  }
  if (clearHistoryBtn) {
    clearHistoryBtn.onclick = function () {
      C.cbtShowConfirmModal({
        title: 'Hapus Semua Riwayat Bermain',
        itemName: gameHistoryRows.length + ' catatan riwayat bermain',
        message: 'Apakah Anda yakin ingin mengosongkan seluruh riwayat bermain siswa?',
        onConfirm: async function () {
          await C.cbtApi('clear_game_history', { method: 'POST', body: JSON.stringify({}) });
          gameHistoryRows = [];
          renderHistory();
          C.cbtFlash('Seluruh riwayat bermain berhasil dihapus.', 'success');
        }
      });
    };
  }

  if (openBtn && formCard) {
    openBtn.onclick = function () {
      editUrutInput.value = '';
      urlInput.value = '';
      titleInput.value = '';
      if (levelSelect) levelSelect.value = '';
      selectedKelasCodes = [];
      renderKelasCheckboxes('');
      formTitle.textContent = 'Tambah URL Permainan';
      submitLabel.textContent = 'Simpan URL';
      formCard.classList.remove('hidden');
      formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
      urlInput.focus();
    };
  }
  if (closeBtn && formCard) {
    closeBtn.onclick = function () { formCard.classList.add('hidden'); };
  }
  if (searchInput) {
    searchInput.oninput = function () {
      const q = (searchInput.value || '').trim().toLowerCase();
      document.querySelectorAll('.cbt-game-item').forEach(function (el) {
        const s = el.getAttribute('data-search') || '';
        el.classList.toggle('hidden', q !== '' && s.indexOf(q) === -1);
      });
    };
  }
  document.querySelectorAll('[data-edit-game]').forEach(function (btn) {
    btn.onclick = function () {
      const lvl = btn.getAttribute('data-edit-level') || '';
      const klsRaw = btn.getAttribute('data-edit-kelas') || '';
      editUrutInput.value = btn.getAttribute('data-edit-game') || '';
      urlInput.value = btn.getAttribute('data-edit-url') || '';
      titleInput.value = btn.getAttribute('data-edit-title') || '';
      if (levelSelect) levelSelect.value = lvl;
      selectedKelasCodes = parseKelasString(klsRaw);
      renderKelasCheckboxes(lvl);
      formTitle.textContent = 'Edit URL Permainan';
      submitLabel.textContent = 'Simpan Perubahan';
      if (formCard) {
        formCard.classList.remove('hidden');
        formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
      urlInput.focus();
    };
  });
  if (form) {
    form.onsubmit = async function (e) {
      e.preventDefault();
      const rawUrl = (urlInput.value || '').trim();
      if (!/^https?:\/\//i.test(rawUrl)) {
        C.cbtFlash('Masukkan URL yang valid diawali https:// atau http://', 'error');
        return;
      }
      const lvlVal = levelSelect ? levelSelect.value.trim() : '';
      if (levelSelect && levelSelect.options.length > 1 && !lvlVal) {
        C.cbtFlash('Pilih tingkat kelas terlebih dahulu.', 'error');
        return;
      }
      const lvlKeySubmit = String(lvlVal || '').trim().toUpperCase();
      const matchesForLevel = kelasData.filter(function (k) {
        return String(k.level || '').trim().toUpperCase() === lvlKeySubmit;
      });
      const validSelected = selectedKelasCodes.filter(function (c) {
        return matchesForLevel.some(function (m) { return m.kode.toUpperCase() === c.toUpperCase(); });
      });
      if (matchesForLevel.length > 0 && validSelected.length === 0) {
        C.cbtFlash('Pilih minimal satu kelas terlebih dahulu.', 'error');
        return;
      }
      const payload = {
        XNamaFile: rawUrl,
        XJudul: (titleInput.value || '').trim(),
        XFolder: 'game',
        XLevel: lvlVal,
        XKodeKelas: validSelected.join(', '),
      };
      const submitBtn = document.getElementById('cbtGameSubmitBtn');
      if (submitBtn) submitBtn.disabled = true;
      try {
        const urut = Number(editUrutInput.value || 0);
        if (urut > 0) {
          payload.Urut = urut;
          await C.cbtApi('update_file', { method: 'POST', body: JSON.stringify(payload) });
          C.cbtReloadWithFlash('URL permainan berhasil diperbarui.');
        } else {
          await C.cbtApi('save_file', { method: 'POST', body: JSON.stringify(payload) });
          C.cbtReloadWithFlash('URL permainan berhasil ditambahkan.');
        }
      } catch (err) {
        C.cbtFlash((err && err.message) || 'Gagal menyimpan URL permainan.', 'error');
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    };
  }
  document.querySelectorAll('[data-copy-game]').forEach(function (btn) {
    btn.onclick = async function () {
      const val = btn.getAttribute('data-copy-game') || '';
      try {
        if (typeof C.copyText === 'function') {
          await C.copyText(val);
        } else {
          await navigator.clipboard.writeText(val);
        }
        C.cbtFlash('URL permainan disalin.', 'success');
      } catch (e) {
        C.cbtFlash('Browser menolak salin otomatis.', 'error');
      }
    };
  });
  document.querySelectorAll('[data-del-game]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.getAttribute('data-del-game'));
      const label = btn.getAttribute('data-game-label') || ('Permainan #' + urut);
      C.cbtShowConfirmModal({
        title: 'Hapus Media Permainan',
        itemName: label,
        message: 'Apakah Anda yakin ingin menghapus URL permainan ini?',
        onConfirm: async function () {
          await C.cbtApi('delete_file', { method: 'POST', body: JSON.stringify({ Urut: urut }) });
          C.cbtReloadWithFlash('URL permainan berhasil dihapus.');
        }
      });
    };
  });

  const playerModal = document.getElementById('cbtGamePlayerModal');
  const playerForm = document.getElementById('cbtGamePlayerForm');
  const pickerWrap = document.getElementById('cbtGamePickerWrap');
  const pickerSelect = document.getElementById('cbtGamePickerSelect');
  const playerKelasSelect = document.getElementById('cbtGamePlayerKelasSelect');
  const playerSelectLabel = document.getElementById('cbtGamePlayerSelectLabel');
  const playerSelect = document.getElementById('cbtGamePlayerSelect');
  const playerNameInput = document.getElementById('cbtGamePlayerName');
  const playerNoInput = document.getElementById('cbtGamePlayerNoUjian');
  const playerSubtitle = document.getElementById('cbtGamePlayerSubtitle');
  const playerClose = document.getElementById('cbtGamePlayerClose');
  const playerCancel = document.getElementById('cbtGamePlayerCancel');
  const playerSubmit = document.getElementById('cbtGamePlayerSubmit');
  const playerExternal = document.getElementById('cbtGamePlayerExternal');

  const playModal = document.getElementById('cbtGamePlayModal');
  const playFrame = document.getElementById('cbtGamePlayFrame');
  const playTitle = document.getElementById('cbtGamePlayTitle');
  const playUrlText = document.getElementById('cbtGamePlayUrlText');
  const playExternal = document.getElementById('cbtGamePlayExternal');
  const playClose = document.getElementById('cbtGamePlayClose');

  let activeGameMeta = null;
  let availableClassesForGame = [];
  let filteredStudentsForGame = [];

  function closePlayerModal() {
    playerModal.classList.add('hidden');
    playerModal.classList.remove('flex');
  }
  function getAvailableClassesForGame(game) {
    const out = [];
    const seen = new Set();
    const addClass = function (kode, label) {
      const k = String(kode || '').trim();
      if (!k) return;
      const key = k.toUpperCase();
      if (seen.has(key)) return;
      seen.add(key);
      out.push({ kode: k, label: String(label || k).trim() || k });
    };
    const kList = (game && Array.isArray(game.kelasList)) ? game.kelasList : [];
    const kLabels = (game && Array.isArray(game.kelasLabels)) ? game.kelasLabels : [];
    if (kList.length > 0) {
      kList.forEach(function (kode, idx) {
        const matched = kelasData.find(function (kd) {
          return kd.kode.toUpperCase() === String(kode || '').toUpperCase() ||
            kd.nama.toUpperCase() === String(kode || '').toUpperCase();
        });
        addClass(matched ? matched.kode : kode, kLabels[idx] || (matched ? matched.nama : kode));
      });
      return out;
    }
    const gLevel = String((game && game.level) || '').trim().toUpperCase();
    const sourceClasses = gLevel
      ? kelasData.filter(function (kd) { return String(kd.level || '').trim().toUpperCase() === gLevel; })
      : kelasData;
    sourceClasses.forEach(function (kd) {
      addClass(kd.kode, kd.nama);
    });
    return out;
  }
  function getSelectedClassMeta() {
    if (!playerKelasSelect) return null;
    const val = String(playerKelasSelect.value || '').trim();
    if (!val) return null;
    return availableClassesForGame.find(function (c) {
      return c.kode.toUpperCase() === val.toUpperCase();
    }) || { kode: val, label: val };
  }
  async function pushPlayHistory(meta, namaSiswa, noUjian, picked, selectedCls, mode) {
    try {
      const fallbackKode = (selectedCls && selectedCls.kode) || (meta.kelasList || []).join(', ') || '';
      const fallbackNama = (selectedCls && selectedCls.label) || (meta.kelasLabels || []).join(', ') || '';
      const payload = {
        fileUrut: meta.urut || 0,
        judul: meta.title || meta.url,
        url: meta.url,
        level: meta.level || (picked ? picked.level : '') || '',
        kodeKelas: (picked ? picked.kelas : '') || fallbackKode,
        namaKelas: (picked ? picked.kelasNama : '') || fallbackNama,
        namaSiswa: namaSiswa,
        nomerUjian: noUjian || '',
        nik: (picked ? picked.nik : '') || '',
        mode: mode === 'open_tab' ? 'open_tab' : 'embed',
      };
      const res = await C.cbtApi('save_game_history', { method: 'POST', body: JSON.stringify(payload) });
      if (res && res.record) {
        gameHistoryRows.unshift(res.record);
        renderHistory();
      } else {
        await refreshHistoryFromServer();
      }
      C.cbtFlash('Riwayat bermain ' + namaSiswa + ' tercatat.', 'success');
    } catch (err) {
      C.cbtFlash((err && err.message) || 'Gagal mencatat riwayat bermain.', 'error');
    }
  }
  function refreshStudentsForGame(game, selectedClassKode) {
    const cleanClass = String(selectedClassKode || '').trim();
    const clsMeta = cleanClass
      ? (availableClassesForGame.find(function (c) { return c.kode.toUpperCase() === cleanClass.toUpperCase(); }) || { kode: cleanClass, label: cleanClass })
      : null;

    if (availableClassesForGame.length > 0 && !clsMeta) {
      filteredStudentsForGame = [];
      if (playerSelectLabel) playerSelectLabel.textContent = 'Pilih Siswa';
      if (playerSelect) {
        playerSelect.disabled = true;
        playerSelect.innerHTML = '';
        const ph = document.createElement('option');
        ph.value = '';
        ph.textContent = '-- Pilih kelas terlebih dahulu --';
        playerSelect.appendChild(ph);
      }
      playerNameInput.value = '';
      playerNoInput.value = '';
      return;
    }

    filteredStudentsForGame = siswaData.filter(function (s) {
      if (clsMeta) {
        const ck = clsMeta.kode.toUpperCase();
        const cl = clsMeta.label.toUpperCase();
        const sk = String(s.kelas || '').trim().toUpperCase();
        const sn = String(s.kelasNama || '').trim().toUpperCase();
        return sk === ck || sk === cl || sn === ck || sn === cl;
      }
      if (game && game.level) {
        return (s.level || '').toUpperCase() === game.level.toUpperCase();
      }
      return true;
    }).sort(function (a, b) { return a.nama.localeCompare(b.nama, 'id'); });

    if (playerSelectLabel) {
      playerSelectLabel.textContent = clsMeta
        ? 'Pilih Siswa (Kelas ' + clsMeta.label + ')'
        : 'Pilih Siswa';
    }
    if (playerSelect) {
      playerSelect.disabled = filteredStudentsForGame.length === 0;
      playerSelect.innerHTML = '';
      const ph = document.createElement('option');
      ph.value = '';
      ph.textContent = filteredStudentsForGame.length === 0
        ? '-- Belum ada siswa terdaftar di kelas ini --'
        : '-- Pilih siswa (' + filteredStudentsForGame.length + ' siswa) --';
      playerSelect.appendChild(ph);
      filteredStudentsForGame.forEach(function (s, idx) {
        const opt = document.createElement('option');
        opt.value = String(idx);
        opt.textContent = s.nama + (s.noUjian ? ' (' + s.noUjian + ')' : '');
        playerSelect.appendChild(opt);
      });
    }
    playerNameInput.value = '';
    playerNoInput.value = '';
  }

  function refreshClassPickerForGame(game) {
    availableClassesForGame = getAvailableClassesForGame(game);
    if (playerKelasSelect) {
      playerKelasSelect.innerHTML = '';
      if (availableClassesForGame.length === 0) {
        playerKelasSelect.disabled = true;
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = '-- Tidak ada daftar kelas --';
        playerKelasSelect.appendChild(opt);
      } else {
        const ph = document.createElement('option');
        ph.value = '';
        ph.textContent = '-- Pilih kelas (' + availableClassesForGame.length + ' kelas) --';
        playerKelasSelect.appendChild(ph);
        availableClassesForGame.forEach(function (c) {
          const opt = document.createElement('option');
          opt.value = c.kode;
          opt.textContent = c.label;
          playerKelasSelect.appendChild(opt);
        });
      }
      if (userClassLocked) {
        playerKelasSelect.value = userClassLocked;
        playerKelasSelect.disabled = true;
      } else {
        playerKelasSelect.value = '';
      }
    }
    refreshStudentsForGame(game, userClassLocked || '');
    if (userClassLocked && userStudentName && playerNameInput && !playerNameInput.value) {
      playerNameInput.value = userStudentName;
      if (playerNoInput && !playerNoInput.value) {
        playerNoInput.value = userNoUjian;
      }
    }
  }

  function openPlayerForGame(game, mode, allowPick) {
    if (!game) return;
    activeGameMeta = Object.assign({}, game, { mode: mode });
    playerSubtitle.textContent = game.title + (game.kelasLabels && game.kelasLabels.length ? ' · ' + game.kelasLabels.join(', ') : '');
    if (pickerWrap && pickerSelect) {
      if (allowPick) {
        pickerWrap.classList.remove('hidden');
        pickerSelect.innerHTML = '';
        gamesData.forEach(function (g) {
          const opt = document.createElement('option');
          opt.value = String(g.urut);
          opt.textContent = g.title + (g.kelasLabels.length ? ' (' + g.kelasLabels.join(', ') + ')' : '');
          if (g.urut === game.urut) opt.selected = true;
          pickerSelect.appendChild(opt);
        });
      } else {
        pickerWrap.classList.add('hidden');
      }
    }
    refreshClassPickerForGame(game);
    if (mode === 'open_tab') {
      playerSubmit.classList.add('hidden');
      playerExternal.classList.remove('hidden');
      playerExternal.href = game.url;
    } else {
      playerSubmit.classList.remove('hidden');
      playerExternal.classList.add('hidden');
    }
    playerModal.classList.remove('hidden');
    playerModal.classList.add('flex');
  }

  if (pickerSelect) {
    pickerSelect.onchange = function () {
      const target = gamesData.find(function (g) { return g.urut === Number(pickerSelect.value); });
      if (target) {
        activeGameMeta = Object.assign({}, target, { mode: activeGameMeta ? activeGameMeta.mode : 'embed' });
        playerSubtitle.textContent = target.title + (target.kelasLabels.length ? ' · ' + target.kelasLabels.join(', ') : '');
        if (playerExternal) playerExternal.href = target.url;
        refreshClassPickerForGame(target);
      }
    };
  }
  if (playerKelasSelect) {
    playerKelasSelect.onchange = function () {
      if (!activeGameMeta) return;
      refreshStudentsForGame(activeGameMeta, playerKelasSelect.value);
    };
  }
  if (openRecordBtn) {
    openRecordBtn.onclick = function () {
      if (gamesData.length) openPlayerForGame(gamesData[0], 'embed', true);
    };
  }
  document.querySelectorAll('[data-play-urut]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.getAttribute('data-play-urut'));
      const mode = btn.getAttribute('data-play-mode') || 'embed';
      const target = gamesData.find(function (g) { return g.urut === urut; });
      if (target) openPlayerForGame(target, mode, false);
    };
  });

  if (playerSelect) {
    playerSelect.onchange = function () {
      const idx = playerSelect.value;
      if (idx === '' || !filteredStudentsForGame[Number(idx)]) {
        playerNameInput.value = '';
        playerNoInput.value = '';
        return;
      }
      const s = filteredStudentsForGame[Number(idx)];
      playerNameInput.value = s.nama;
      playerNoInput.value = s.noUjian || '';
    };
  }
  if (playerClose) playerClose.onclick = closePlayerModal;
  if (playerCancel) playerCancel.onclick = closePlayerModal;
  if (playerExternal) {
    playerExternal.onclick = function (e) {
      const selectedCls = getSelectedClassMeta();
      if (availableClassesForGame.length > 0 && !selectedCls) {
        e.preventDefault();
        C.cbtFlash('Pilih kelas terlebih dahulu.', 'error');
        if (playerKelasSelect) playerKelasSelect.focus();
        return;
      }
      const nm = (playerNameInput.value || '').trim();
      if (!nm || !activeGameMeta) {
        e.preventDefault();
        C.cbtFlash('Masukkan nama siswa terlebih dahulu.', 'error');
        return;
      }
      const picked = playerSelect && playerSelect.value !== '' ? filteredStudentsForGame[Number(playerSelect.value)] : null;
      void pushPlayHistory(activeGameMeta, nm, (playerNoInput.value || '').trim(), picked, selectedCls, 'open_tab');
      closePlayerModal();
    };
  }
  if (playerForm) {
    playerForm.onsubmit = function (e) {
      e.preventDefault();
      const selectedCls = getSelectedClassMeta();
      if (availableClassesForGame.length > 0 && !selectedCls) {
        C.cbtFlash('Pilih kelas terlebih dahulu.', 'error');
        if (playerKelasSelect) playerKelasSelect.focus();
        return;
      }
      const nm = (playerNameInput.value || '').trim();
      if (!nm || !activeGameMeta) {
        C.cbtFlash('Masukkan nama siswa terlebih dahulu.', 'error');
        return;
      }
      const picked = playerSelect && playerSelect.value !== '' ? filteredStudentsForGame[Number(playerSelect.value)] : null;
      void pushPlayHistory(activeGameMeta, nm, (playerNoInput.value || '').trim(), picked, selectedCls, 'embed');
      closePlayerModal();
      playTitle.textContent = activeGameMeta.title;
      playUrlText.textContent = activeGameMeta.url + ' · Pemain: ' + nm + (selectedCls ? ' (' + selectedCls.label + ')' : '');
      playExternal.href = activeGameMeta.url;
      playFrame.src = activeGameMeta.url;
      playModal.classList.remove('hidden');
      playModal.classList.add('flex');
    };
  }
  if (playClose) {
    playClose.onclick = function () {
      playFrame.src = 'about:blank';
      playModal.classList.add('hidden');
      playModal.classList.remove('flex');
    };
  }
})();
</script>
