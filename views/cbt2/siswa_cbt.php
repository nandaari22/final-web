<?php
declare(strict_types=1);

/**
 * Modul: Portal Ujian CBT 2 Siswa (Full Exam Runner PHP 8.0)
 * File: views/cbt2/siswa_cbt.php
 */

$today = date('Y-m-d');
$idSiswaInt = (int)($cbt2CurrentSiswa['id_siswa'] ?? 0);
$studentRuangId = 0;
$studentSesiId = 0;
if ($idSiswaInt > 0) {
    foreach (($cbt2Db['cbt_sesi_siswa'] ?? []) as $ssRow) {
        if ((int)($ssRow['siswa_id'] ?? $ssRow['id_siswa'] ?? 0) === $idSiswaInt) {
            $studentRuangId = (int)($ssRow['ruang_id'] ?? $ssRow['id_ruang'] ?? 0);
            $studentSesiId = (int)($ssRow['sesi_id'] ?? $ssRow['id_sesi'] ?? 0);
            break;
        }
    }
}
$cbt2ResolvePengawasNames = static function (array $jadwalRow) use ($cbt2Db, $cbt2GuruMap, $studentRuangId, $studentSesiId): string {
    $jidVal = (int)($jadwalRow['id_jadwal'] ?? 0);
    $pwNames = [];
    $allSlotsJ = array_values(array_filter(
        $cbt2Db['cbt_pengawas'] ?? [],
        static fn($pw): bool => (int)($pw['id_jadwal'] ?? 0) === $jidVal && is_array($pw['id_guru'] ?? null) && count($pw['id_guru']) > 0
    ));
    $matchedSlots = ($studentRuangId > 0 && $studentSesiId > 0)
        ? array_values(array_filter($allSlotsJ, static fn($pw): bool => (int)($pw['id_ruang'] ?? 0) === $studentRuangId && (int)($pw['id_sesi'] ?? 0) === $studentSesiId))
        : [];
    $useSlots = count($matchedSlots) > 0 ? $matchedSlots : $allSlotsJ;
    foreach ($useSlots as $pw) {
        foreach ($pw['id_guru'] as $gidVal) {
            $gName = trim((string)($cbt2GuruMap[(string)((int)$gidVal)]['nama_guru'] ?? ''));
            if ($gName !== '') {
                $pwNames[$gName] = true;
            }
        }
    }
    if (is_array($jadwalRow['pengawas'] ?? null)) {
        foreach ($jadwalRow['pengawas'] as $gidVal) {
            $gName = trim((string)($cbt2GuruMap[(string)((int)$gidVal)]['nama_guru'] ?? ''));
            if ($gName !== '') {
                $pwNames[$gName] = true;
            }
        }
    }
    return implode(', ', array_keys($pwNames));
};
$liveJadwal = array_values(array_filter(
    $cbt2Db['cbt_jadwal'] ?? [],
    static function (array $j) use ($today, $cbt2BankMap, $cbt2CurrentKelasId): bool {
        if (!cbt2IsJadwalBerlangsung($j, $today)) {
            return false;
        }
        if ($cbt2CurrentKelasId !== '') {
            $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? [];
            $kelasIds = cbt2ExtractBankKelasIds($bank);
            return count($kelasIds) === 0 || in_array($cbt2CurrentKelasId, $kelasIds, true);
        }
        return true;
    }
));

$durasiByJadwal = [];
foreach (($cbt2Db['cbt_durasi_siswa'] ?? []) as $d) {
    if ($idSiswaInt > 0 && (int)($d['id_siswa'] ?? 0) === $idSiswaInt) {
        $durasiByJadwal[(int)($d['id_jadwal'] ?? 0)] = $d;
    }
}
$nilaiByJadwal = [];
foreach (($cbt2Db['cbt_nilai'] ?? []) as $n) {
    if ($idSiswaInt > 0 && (int)($n['id_siswa'] ?? 0) === $idSiswaInt) {
        $nilaiByJadwal[(int)($n['id_jadwal'] ?? 0)] = $n;
    }
}

$selectedId = (int)($_GET['jadwal'] ?? 0);
$selectedJadwal = null;
foreach ($liveJadwal as $j) {
    if ((int)($j['id_jadwal'] ?? 0) === $selectedId) {
        $selectedJadwal = $j;
        break;
    }
}

$cbt2StudentExamQuestionCount = static function (array $jadwal, array $bank, ?array $dur) use ($cbt2Db, $idSiswaInt): int {
    $jid = (int)($jadwal['id_jadwal'] ?? 0);
    $bid = (int)($bank['id_bank'] ?? 0);
    $isRetake = $dur !== null && (int)($dur['status'] ?? 0) === 2 && (int)($jadwal['ulang'] ?? 0) === 1;
    if ($idSiswaInt > 0 && $jid > 0 && !$isRetake) {
        $assigned = 0;
        foreach (($cbt2Db['cbt_soal_siswa'] ?? []) as $ss) {
            if ((int)($ss['id_siswa'] ?? 0) === $idSiswaInt && (int)($ss['id_jadwal'] ?? 0) === $jid) {
                $assigned++;
            }
        }
        if ($assigned > 0) {
            return $assigned;
        }
    }
    if ($bid <= 0) {
        return 0;
    }
    $counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    foreach (($cbt2Db['cbt_soal'] ?? []) as $so) {
        if ((int)($so['bank_id'] ?? 0) === $bid && (int)($so['tampilkan'] ?? 1) === 1) {
            $jt = max(1, min(5, (int)($so['jenis'] ?? 1)));
            $counts[$jt]++;
        }
    }
    $pickCount = static fn(int $avail, int $limit): int => $limit > 0 ? min($limit, $avail) : $avail;
    return $pickCount($counts[1], (int)($bank['tampil_pg'] ?? 0))
        + $pickCount($counts[2], (int)($bank['tampil_kompleks'] ?? 0))
        + $pickCount($counts[3], (int)($bank['tampil_jodohkan'] ?? 0))
        + $pickCount($counts[4], (int)($bank['tampil_isian'] ?? 0))
        + $pickCount($counts[5], (int)($bank['tampil_esai'] ?? 0));
};

$nowDateLabel = date('d-m-Y');

$heroRightHtml = $selectedJadwal === null
    ? '<a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="px-3.5 py-2 text-xs font-bold text-teal-800 bg-white hover:bg-teal-50 rounded-lg shadow-sm inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 transition-all">'
        . '<i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>'
        . '<span>Sinkronkan Jadwal</span></a>'
    : '<a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="px-3.5 py-2 text-xs font-bold text-teal-800 bg-white hover:bg-teal-50 rounded-lg shadow-sm inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 transition-all">'
        . '<i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>'
        . '<span>Daftar Ujian</span></a>';

$cardGradients = [
    'from-teal-500 via-emerald-500 to-cyan-500',
    'from-indigo-500 via-violet-500 to-purple-500',
    'from-sky-500 via-blue-500 to-cyan-500',
    'from-amber-500 via-orange-500 to-rose-500',
];
?>
<div class="space-y-3" id="cbt2ExamPageRoot">
  <div id="cbt2HeroWrap" class="cbt2-exam-hide-on-lock">
  <?= cbt2RenderHero(
      'Jadwal Ujian CBT Berlangsung',
      'Kelas ' . $cbt2CurrentKelasName . ' · ' . count($liveJadwal) . ' jadwal ujian aktif tersedia saat ini.',
      $nowDateLabel . ' · Tersinkron Real-time',
      'from-teal-600 via-cyan-600 to-indigo-600',
      $heroRightHtml,
      'sparkles'
  ) ?>
  </div>

  <?php if ($selectedJadwal !== null):
    $bank = $cbt2BankMap[(string)($selectedJadwal['id_bank'] ?? '')] ?? [];
    $mapel = $cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? [];
    $jenis = $cbt2JenisMap[(string)($selectedJadwal['id_jenis'] ?? '')] ?? [];
    $useToken = (int)($selectedJadwal['token'] ?? 0) === 1;
    $existingDur = $durasiByJadwal[$selectedId] ?? null;
    $existingNilai = $nilaiByJadwal[$selectedId] ?? null;
    $isDone = $existingDur !== null && (int)($existingDur['status'] ?? 0) === 2 && (int)($selectedJadwal['ulang'] ?? 0) === 0;
    $isResuming = $existingDur !== null && (int)($existingDur['status'] ?? 0) === 1;
    $totalButir = $cbt2StudentExamQuestionCount($selectedJadwal, $bank, $existingDur);
  ?>
    <section id="cbt2ConfirmBox" class="bg-white rounded-2xl border border-indigo-100 max-w-lg w-full mx-auto overflow-hidden shadow-xl cbt2-fade-up">
      <div class="relative overflow-hidden bg-gradient-to-r from-indigo-600 via-sky-600 to-teal-500 cbt2-animated-gradient px-5 py-4 text-white">
        <div class="flex items-center justify-between gap-3">
          <div class="min-w-0">
            <div class="text-[11px] font-semibold text-sky-100 truncate">
              <?= e((string)($jenis['nama_jenis'] ?? 'Ujian CBT 2')) ?> &middot; Konfirmasi Peserta
            </div>
            <h3 class="font-display text-lg font-extrabold tracking-tight mt-0.5 truncate">
              <?= e((string)($mapel['nama_mapel'] ?? $bank['bank_nama'] ?? 'Ujian')) ?>
            </h3>
          </div>
          <a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="p-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white transition-colors shrink-0" aria-label="Tutup konfirmasi">
            <i data-lucide="x" class="w-4 h-4"></i>
          </a>
        </div>
      </div>
      <div class="p-5 space-y-4">
        <?php $confirmPengawasText = $cbt2ResolvePengawasNames($selectedJadwal); ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
          <div class="bg-sky-50/80 border border-sky-100 rounded-xl p-3 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0">
              <i data-lucide="clipboard-list" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
              <div class="text-[11px] font-medium text-sky-700">Peserta</div>
              <div class="font-bold text-slate-900 truncate"><?= e((string)($cbt2CurrentSiswa['nama'] ?? $user['name'] ?? '-')) ?></div>
            </div>
          </div>
          <div class="bg-amber-50/80 border border-amber-100 rounded-xl p-3 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0">
              <i data-lucide="clock" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0 tabular-nums">
              <div class="text-[11px] font-medium text-amber-700">Alokasi Waktu</div>
              <div class="font-mono font-bold text-slate-900"><?= (int)($selectedJadwal['durasi_ujian'] ?? 60) ?> Menit</div>
            </div>
          </div>
          <div class="bg-emerald-50/80 border border-emerald-100 rounded-xl p-3 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center shrink-0">
              <i data-lucide="list-checks" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0 tabular-nums">
              <div class="text-[11px] font-medium text-emerald-700">Jumlah Soal</div>
              <div class="font-bold text-slate-900"><?= $totalButir ?> Butir Soal</div>
            </div>
          </div>
          <div class="bg-indigo-50/80 border border-indigo-100 rounded-xl p-3 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 text-white flex items-center justify-center shrink-0">
              <i data-lucide="user-check" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
              <div class="text-[11px] font-medium text-indigo-700">Pengawas</div>
              <div class="font-semibold text-slate-900 truncate"><?= $confirmPengawasText !== '' ? e($confirmPengawasText) : 'Belum diatur' ?></div>
            </div>
          </div>
        </div>

        <?php if ($isDone): ?>
          <div class="rounded-xl bg-gradient-to-br from-emerald-50 to-teal-50 border border-emerald-200 p-4 text-xs text-emerald-900 space-y-2 text-center">
            <div class="font-bold text-sm">Ujian Ini Telah Anda Selesaikan</div>
            <?php if (!empty($existingDur['auto_finish_reason'])): ?>
              <p class="text-rose-700"><?= e((string)$existingDur['auto_finish_reason']) ?></p>
            <?php endif; ?>
            <?php if ($existingNilai !== null && (int)($selectedJadwal['hasil_tampil'] ?? 0) === 1): ?>
              <div class="text-base font-bold text-emerald-800 tabular-nums">Nilai Akhir: <?= number_format(cbt2TotalScore($existingNilai), 2) ?></div>
            <?php endif; ?>
            <div class="pt-1">
              <a href="index.php?menu=ujian-cbt-2-siswa-nilai" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white text-xs font-bold shadow-xs">Lihat Nilai &amp; Hasil</a>
            </div>
          </div>
        <?php else: ?>
          <?php if ($useToken): ?>
            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3">
              <label for="cbt2TokenInput" class="flex items-center gap-1.5 text-xs font-bold text-indigo-800 mb-1.5">
                <i data-lucide="key-round" class="w-3.5 h-3.5 text-indigo-600"></i> Token Ujian
              </label>
              <input type="text" id="cbt2TokenInput" maxlength="10" placeholder="Masukkan 6 karakter token" class="w-full px-3 py-2.5 bg-white font-mono text-sm font-bold uppercase text-center tracking-widest border border-indigo-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
          <?php endif; ?>

          <div class="px-3.5 py-2.5 bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200/80 text-amber-950 text-[11px] rounded-xl leading-relaxed">
            <?php if ((int)($selectedJadwal['reset_login'] ?? 1) === 1 && (int)($selectedJadwal['hp_sleep_2mnt'] ?? 0) === 1): ?>
              <strong>Perhatian:</strong> Setelah ujian dimulai, ujian otomatis ditutup jika membuka tab baru, berpindah browser/aplikasi, atau membuka layar HP terbagi 2 (split-screen). Jika layar HP sempat mati sebentar (maks. 120 detik, maks. 3 kali), akan muncul tombol <strong>Lanjutkan Ujian</strong>.
            <?php elseif ((int)($selectedJadwal['reset_login'] ?? 1) === 1): ?>
              <strong>Perhatian:</strong> Setelah ujian dimulai, ujian otomatis ditutup jika membuka tab baru, berpindah browser/aplikasi, layar HP mati/nonaktif, atau membuka layar HP terbagi 2 (split-screen).
            <?php elseif ((int)($selectedJadwal['hp_sleep_2mnt'] ?? 0) === 1): ?>
              <strong>Info:</strong> Deteksi pindah tab / split-screen nonaktif. Khusus layar HP mati/nonaktif diberi toleransi jeda maks. 120 detik (maks. 3 kali) dengan tombol <strong>Lanjutkan Ujian</strong>.
            <?php else: ?>
              <strong>Info:</strong> Mode ujian normal — deteksi pindah tab / split-screen dan Mode HP Sleep 2 Menit nonaktif pada jadwal ini.
            <?php endif; ?>
          </div>

          <div id="cbt2StartError" class="hidden px-3 py-2 bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium rounded-xl"></div>

          <div class="flex gap-2.5 pt-1">
            <a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="flex-1 py-2.5 text-xs font-semibold text-center text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">Batal</a>
            <button type="button" id="cbt2StartBtn" class="flex-1 py-2.5 text-xs font-bold bg-gradient-to-r from-indigo-600 via-sky-600 to-teal-500 hover:from-indigo-700 hover:via-sky-700 hover:to-teal-600 text-white rounded-xl cursor-pointer shadow-sm inline-flex items-center justify-center gap-1.5 transition-all">
              <i data-lucide="play" class="w-3.5 h-3.5"></i>
              <span><?= $isResuming ? 'Lanjutkan Ujian' : 'Mulai Ujian' ?></span>
            </button>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- Active Exam Runner (Layar Ujian CBT 2 Rapi & Berwarna) -->
    <?php
      $isAntiTabOn = (int)($selectedJadwal['reset_login'] ?? 1) === 1;
      $isSleep2MntOn = (int)($selectedJadwal['hp_sleep_2mnt'] ?? 0) === 1;
    ?>
    <div id="cbt2RunnerBox" class="hidden fixed inset-0 z-[120] min-h-[100dvh] bg-white overflow-y-auto overscroll-none <?= $isAntiTabOn ? 'select-none' : '' ?>">
      <div class="cbt-exam-frame max-w-7xl mx-auto p-2 sm:p-5 lg:p-8 space-y-3.5 sm:space-y-5">
      <?php if ($isAntiTabOn): ?>
      <div class="bg-gradient-to-r from-indigo-950 via-slate-900 to-teal-950 text-slate-100 rounded-2xl px-3.5 sm:px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs shadow-sm">
        <div class="flex items-center gap-2 min-w-0">
          <i data-lucide="lock" class="w-3.5 h-3.5 text-amber-400 shrink-0"></i>
          <span class="font-semibold text-amber-300 whitespace-nowrap">Mode Ujian Terkunci</span>
          <span class="text-slate-300 hidden sm:inline truncate">&middot; <?= $isSleep2MntOn ? 'Jangan buka tab baru, pindah browser/aplikasi, atau split-screen HP. Layar HP mati diberi toleransi <=120 detik (maks. 3x).' : 'Jangan buka tab baru, pindah browser/aplikasi, matikan layar HP, atau split-screen HP.' ?></span>
        </div>
      </div>
      <?php elseif ($isSleep2MntOn): ?>
      <div class="bg-gradient-to-r from-teal-900 via-cyan-900 to-indigo-950 text-slate-100 rounded-2xl px-3.5 sm:px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs shadow-sm">
        <div class="flex items-center gap-2 min-w-0">
          <i data-lucide="shield-alert" class="w-3.5 h-3.5 text-teal-300 shrink-0"></i>
          <span class="font-semibold text-teal-200 whitespace-nowrap">Mode HP Sleep 2 Menit Aktif</span>
          <span class="text-slate-200 hidden sm:inline truncate">&middot; Deteksi pindah tab / split-screen nonaktif. Jika layar HP mati, jeda maks. 120 detik (maks. 3x).</span>
        </div>
      </div>
      <?php else: ?>
      <div class="bg-white border border-indigo-100 text-slate-700 rounded-2xl px-3.5 sm:px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
          <i data-lucide="check-circle" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
          <span class="font-semibold text-slate-800 whitespace-nowrap">Mode Ujian Normal</span>
          <span class="text-slate-500 hidden sm:inline truncate">&middot; Deteksi pindah tab / split-screen &amp; Mode HP Sleep 2 Menit nonaktif pada jadwal ini.</span>
        </div>
      </div>
      <?php endif; ?>

      <div id="cbt2GuardBanner" role="status" aria-live="polite" class="hidden bg-amber-50 border border-amber-300 text-amber-900 rounded-2xl px-3.5 py-3 text-xs font-medium items-center justify-between gap-3 shadow-xs">
        <div class="flex items-start gap-2">
          <i data-lucide="shield-alert" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
          <span id="cbt2GuardBannerText"></span>
        </div>
        <button type="button" id="cbt2GuardClose" class="p-0.5 text-amber-700 hover:text-amber-900 font-bold cursor-pointer" aria-label="Tutup pemberitahuan">&times;</button>
      </div>

      <!-- Vibrant Top Exam Header -->
      <div class="bg-white rounded-2xl shadow-sm border border-indigo-100/80 px-3.5 py-3 sm:px-5 sm:py-3.5 flex flex-wrap items-center justify-between gap-3 sm:gap-4">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 via-sky-500 to-teal-500 text-white shadow-xs flex items-center justify-center shrink-0">
            <i data-lucide="book-open-check" class="w-5 h-5"></i>
          </div>
          <div class="min-w-0">
            <div id="cbt2BankTitle" class="font-bold text-sm sm:text-base text-slate-900 font-display truncate">
              <?= e((string)($mapel['nama_mapel'] ?? $bank['bank_nama'] ?? 'Ujian')) ?>
            </div>
            <div class="text-xs text-slate-500 mt-0.5 truncate tabular-nums">
              <?= e((string)($cbt2CurrentSiswa['nama'] ?? $user['name'] ?? '-')) ?> <span class="mx-1 text-slate-300">&middot;</span> <?= e($cbt2CurrentKelasName) ?>
              <span class="mx-1 text-slate-300 hidden sm:inline">&middot;</span>
              <span class="hidden sm:inline font-medium text-indigo-700"><?= e((string)($bank['bank_nama'] ?? '')) ?></span>
            </div>
          </div>
        </div>

        <div class="flex items-center gap-2 sm:gap-3 shrink-0 ml-auto">
          <span id="cbt2SyncStatusBadge" class="hidden"></span>
          <div class="hidden md:flex flex-col items-end gap-1 w-32">
            <div id="cbt2ProgressPctLabel" class="text-[11px] font-semibold text-slate-600 tabular-nums">Progres 0%</div>
            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
              <div id="cbt2ProgressBarFill" class="h-full bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500 transition-all duration-300" style="width: 0%"></div>
            </div>
          </div>
          <div id="cbt2TimerWrap" class="px-3 py-2 bg-sky-50 border border-sky-200 text-sky-800 rounded-xl flex items-center gap-1.5 sm:gap-2 transition-colors">
            <i data-lucide="clock" class="w-4 h-4 shrink-0"></i>
            <span id="cbt2TimerText" class="font-mono text-xs sm:text-sm font-bold tracking-wider tabular-nums">00:00</span>
          </div>
          <button type="button" id="cbt2ToggleNavBtn" class="bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 text-indigo-800 rounded-xl px-3 sm:px-3.5 py-2 text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer transition-colors whitespace-nowrap shrink-0 tabular-nums">
            <i data-lucide="layout-grid" class="w-4 h-4"></i>
            <span id="cbt2ProgressBadge">Soal (0/0)</span>
          </button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div id="cbt2QuestionCol" class="lg:col-span-12 space-y-4">
          <div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-slate-200/70">
            <div class="h-1.5 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500"></div>
            <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-slate-100 bg-white flex flex-wrap items-center justify-between gap-2.5">
              <div class="flex items-center gap-2 text-sm min-w-0">
                <span id="cbt2SoalCounter" class="inline-flex items-center justify-center bg-gradient-to-br from-indigo-600 to-sky-600 text-white font-bold text-xs px-3 py-1 rounded-lg tabular-nums shrink-0 shadow-2xs">Soal No. 1 / 1</span>
                <span class="text-slate-300" aria-hidden="true">&middot;</span>
                <span id="cbt2JenisBadge" class="text-xs font-semibold text-slate-600 whitespace-nowrap">Pilihan Ganda</span>
                <span id="cbt2RaguTopBadge" class="hidden items-center gap-1.5 text-xs font-bold text-amber-700 whitespace-nowrap">
                  <span class="text-slate-300" aria-hidden="true">&middot;</span>
                  <span>Ragu-ragu</span>
                </span>
              </div>

              <div class="inline-flex items-center gap-0.5 border border-slate-200 rounded-xl p-1 bg-white shadow-2xs shrink-0" role="group" aria-label="Pengaturan ukuran huruf soal dan opsi">
                <button type="button" id="cbt2FontDown" class="w-8 h-8 flex items-center justify-center text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 rounded-lg cursor-pointer transition-colors disabled:opacity-35 disabled:cursor-not-allowed" aria-label="Perkecil soal dan opsi" title="Perkecil soal dan opsi">
                  <i data-lucide="minus" class="w-4 h-4"></i>
                </button>
                <button type="button" id="cbt2FontReset" class="min-w-[3.25rem] px-1.5 h-8 text-xs font-mono font-bold text-slate-800 hover:bg-slate-100 rounded-lg tabular-nums cursor-pointer transition-colors" aria-label="Reset ukuran soal dan opsi ke 100%" title="Klik untuk reset ke 100%">100%</button>
                <button type="button" id="cbt2FontUp" class="w-8 h-8 flex items-center justify-center text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 rounded-lg cursor-pointer transition-colors disabled:opacity-35 disabled:cursor-not-allowed" aria-label="Perbesar soal dan opsi hingga 300%" title="Perbesar soal dan opsi (maks. 300%)">
                  <i data-lucide="plus" class="w-4 h-4"></i>
                </button>
              </div>
            </div>

            <div class="p-4 sm:p-6 md:p-7 space-y-5 overflow-x-auto break-words">
              <div id="cbt2QuestionStem" class="text-slate-900 leading-relaxed select-none max-w-none"></div>
              <div id="cbt2AnswerArea" class="space-y-3"></div>
            </div>
          </div>

          <!-- Bottom Navigation Bar (Icon-only on HP, Purple Berikutnya, Blue Sebelumnya) -->
          <div class="flex items-center justify-between gap-2.5 sm:gap-3">
            <button type="button" id="cbt2PrevBtn" aria-label="Sebelumnya" title="Sebelumnya" class="min-h-[44px] min-w-[48px] sm:min-w-0 bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white border border-blue-600 shadow-xs font-semibold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 cursor-pointer shrink-0 transition-colors whitespace-nowrap">
              <i data-lucide="chevron-left" class="w-5 h-5 sm:w-4 sm:h-4"></i>
              <span class="hidden sm:inline">Sebelumnya</span>
            </button>
            <label id="cbt2RaguLabel" aria-label="Ragu-ragu" title="Ragu-ragu" class="min-h-[44px] min-w-[48px] sm:min-w-0 cursor-pointer font-bold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl inline-flex items-center justify-center gap-2 select-none transition-all border border-amber-500 bg-amber-400 hover:bg-amber-500 text-amber-950 shadow-xs shrink-0">
              <input type="checkbox" id="cbt2RaguCheck" class="sr-only sm:not-sr-only sm:w-4 sm:h-4 accent-amber-700">
              <i data-lucide="flag" class="w-5 h-5 sm:w-3.5 sm:h-3.5"></i>
              <span id="cbt2RaguText" class="hidden sm:inline">Ragu-ragu</span>
            </label>
            <div class="flex items-center gap-2 shrink-0">
              <button type="button" id="cbt2NextBtn" aria-label="Berikutnya" title="Berikutnya" class="min-h-[44px] min-w-[48px] sm:min-w-0 bg-purple-600 hover:bg-purple-700 border border-purple-600 text-white font-bold text-xs md:text-sm px-3.5 sm:px-5 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-xs transition-colors whitespace-nowrap shrink-0">
                <span class="hidden sm:inline">Berikutnya</span>
                <i data-lucide="chevron-right" class="w-5 h-5 sm:w-4 sm:h-4"></i>
              </button>
              <button type="button" id="cbt2FinishBtn" aria-label="Selesai Ujian" title="Selesai Ujian" class="hidden min-h-[44px] bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs md:text-sm px-4 sm:px-6 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-xs whitespace-nowrap shrink-0 transition-all">
                <i data-lucide="check-circle-2" class="w-5 h-5 sm:w-4 sm:h-4"></i>
                <span>Selesai<span class="hidden sm:inline"> Ujian</span></span>
              </button>
            </div>
          </div>
        </div>

        <aside id="cbt2NavPanel" class="hidden lg:col-span-4 bg-white rounded-2xl shadow-sm overflow-hidden border border-indigo-100/80">
          <div class="h-1.5 bg-gradient-to-r from-sky-500 via-indigo-500 to-violet-500"></div>
          <div class="p-5">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
              <h4 class="font-bold text-sm text-slate-900 font-display">Navigasi Nomor Soal</h4>
              <button type="button" id="cbt2CloseNavBtn" class="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer" aria-label="Tutup navigasi soal">
                <i data-lucide="x" class="w-4 h-4"></i>
              </button>
            </div>
            <div id="cbt2NavGrid" class="grid grid-cols-5 gap-2"></div>
            <div class="mt-4 pt-3 border-t border-slate-100 text-xs space-y-2 text-slate-600 tabular-nums">
              <div class="flex justify-between items-center">
                <span>Sudah dijawab</span>
                <strong id="cbt2NavAnsweredCount" class="text-emerald-700">0</strong>
              </div>
              <div class="flex justify-between items-center">
                <span>Ragu-ragu</span>
                <strong id="cbt2NavRaguCount" class="text-amber-700">0</strong>
              </div>
              <div class="flex justify-between items-center">
                <span>Belum dijawab</span>
                <strong id="cbt2NavUnansweredCount" class="text-slate-700">0</strong>
              </div>
            </div>
            <button type="button" id="cbt2FinishSidebarBtn" class="mt-4 w-full bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs py-2.5 rounded-xl flex items-center justify-center gap-1.5 transition-all cursor-pointer shadow-xs">
              <i data-lucide="check-circle-2" class="w-4 h-4"></i> Selesai &amp; Kumpulkan Ujian
            </button>
          </div>
        </aside>
      </div>
      </div>
    </div>

    <!-- In-UI Confirm Finish Modal (replaces window.confirm) -->
    <div id="cbt2FinishConfirmModal" class="hidden fixed inset-0 z-[140] bg-slate-900/60 backdrop-blur-[2px] items-center justify-center p-4">
      <div class="bg-white rounded-2xl border border-emerald-100 max-w-sm w-full overflow-hidden shadow-2xl">
        <div class="h-1.5 bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500"></div>
        <div class="p-5 space-y-4">
          <div class="flex items-start gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
              <i data-lucide="check-circle-2" class="w-6 h-6"></i>
            </div>
            <div>
              <h4 class="font-display text-base font-bold text-slate-900">Akhiri &amp; Kumpulkan Ujian?</h4>
              <p class="text-xs text-slate-600 mt-1 leading-relaxed tabular-nums" id="cbt2FinishConfirmStats">
                Semua jawaban yang telah Anda pilih akan dikirimkan ke server.
              </p>
            </div>
          </div>
          <div id="cbt2FinishError" class="hidden text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2 leading-relaxed font-medium"></div>
          <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" id="cbt2FinishCancelBtn" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">Kembali Mengerjakan</button>
            <button type="button" id="cbt2FinishConfirmBtn" class="px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 rounded-xl cursor-pointer shadow-xs">Ya, Selesai Ujian</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Mobile Brief Screen-Off Pause Notification Modal -->
    <div id="cbt2MobilePauseModal" class="hidden fixed inset-0 z-[150] bg-slate-900/95 backdrop-blur-xs items-center justify-center p-4">
      <div class="bg-white rounded-2xl shadow-2xl border border-amber-200 max-w-md w-full overflow-hidden">
        <div class="h-1.5 bg-gradient-to-r from-amber-400 via-orange-500 to-rose-500"></div>
        <div class="p-6 text-center space-y-4">
          <div class="w-14 h-14 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center mx-auto">
            <i data-lucide="shield-alert" class="w-7 h-7"></i>
          </div>
          <div class="space-y-1.5">
            <h3 class="font-bold text-lg text-slate-900 font-display">Layar Ujian Sempat Nonaktif</h3>
            <p class="text-xs text-slate-600 leading-relaxed">
              Layar HP sempat nonaktif selama <strong id="cbt2MobilePauseDur" class="text-slate-900">1 detik</strong>.
              Sisa kesempatan melanjutkan: <strong id="cbt2MobilePauseRem" class="text-amber-700">1 kali</strong>.
            </p>
            <p class="text-[11px] text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2 leading-relaxed">
              Membuka tab baru, berpindah browser/aplikasi, atau membiarkan layar mati lebih dari 120 detik akan menutup ujian secara otomatis.
            </p>
          </div>
          <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
            <button type="button" id="cbt2MobileResumeBtn" class="flex-1 bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white font-bold text-xs sm:text-sm px-5 py-2.5 rounded-xl flex items-center justify-center gap-2 cursor-pointer shadow-sm">
              <i data-lucide="play" class="w-4 h-4"></i>
              Lanjutkan Ujian
            </button>
            <button type="button" id="cbt2MobileFinishBtn" class="px-4 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 border border-slate-200 rounded-xl cursor-pointer">
              Selesai Ujian
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Finished Summary Box -->
    <div id="cbt2FinishedBox" class="hidden bg-white border border-emerald-100 rounded-2xl overflow-hidden max-w-xl mx-auto shadow-md cbt2-fade-up">
      <div class="relative overflow-hidden bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500 cbt2-animated-gradient px-6 py-5 text-white text-center">
        <div class="w-14 h-14 rounded-2xl bg-white/20 border border-white/25 text-white mx-auto flex items-center justify-center shadow-sm mb-3">
          <i data-lucide="check-circle-2" class="w-8 h-8"></i>
        </div>
        <h3 class="font-display text-xl font-extrabold" id="cbt2FinishTitle">Ujian Berhasil Diselesaikan</h3>
        <p class="text-xs text-emerald-50 mt-1" id="cbt2FinishSubtitle">Terima kasih telah mengerjakan ujian dengan jujur.</p>
      </div>
      <div class="p-6 text-center space-y-4">
        <div id="cbt2FinishScoreWrap" class="hidden rounded-2xl bg-gradient-to-br from-emerald-50 via-teal-50 to-sky-50 border border-emerald-200 py-3.5 px-6 inline-block">
          <div class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Nilai Akhir Anda</div>
          <div class="font-mono text-3xl font-extrabold text-emerald-800 tabular-nums mt-0.5" id="cbt2FinishScoreVal">0</div>
        </div>
        <div class="pt-1 flex flex-wrap justify-center gap-2.5">
          <a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700 transition-colors">Daftar Ujian</a>
          <a href="index.php?menu=ujian-cbt-2-siswa-nilai" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white text-xs font-bold shadow-xs transition-all">Lihat Nilai &amp; Hasil</a>
        </div>
      </div>
    </div>

    <script>
      (function () {
        var btn = document.getElementById('cbt2StartBtn');
        if (!btn) return;

        var jadwalId = <?= (int)$selectedId ?>;
        var siswaId = <?= (int)$idSiswaInt ?>;
        var tabId = 'tab-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
        var activeExam = null;
        var items = [];
        var curIdx = 0;
        var fontScale = 1.0;
        var navVisible = false;
        var timerHandle = null;
        var totalDurationSec = 0;
        var examEndMs = 0;
        var examArmedAtMs = 0;
        var elapsedSec = 0;
        var remainingSec = 0;
        var started = false;
        var finishing = false;
        var exitBeaconSent = false;
        var baselineW = window.innerWidth;
        var JODOH_COLORS = ['#0d9488', '#4f46e5', '#d97706', '#e11d48', '#0284c7', '#7c3aed', '#059669', '#db2777'];
        var jodohRuntime = null;
        var EXAM_CHANNEL_NAME = 'cbt2_exam_channel';
        var EXAM_TAB_LOCK_KEY = 'cbt2.activeExamLock';
        var guardStateKey = 'cbt2.guardV2.' + String(siswaId) + '.' + String(jadwalId);
        var MOBILE_BRIEF_SLEEP_MAX_MS = 120000;
        var MOBILE_BRIEF_SLEEP_MAX_COUNT = 3;
        var initialHpSleep2Mnt = <?= (int)($selectedJadwal['hp_sleep_2mnt'] ?? 0) ?>;
        var pageInstanceId = 'cbt2-page-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
        var guardBannerTimer = null;
        var wakeLockSentinel = null;
        var lockChannel = null;
        var lockListenersAttached = false;
        var prevOverflow = '';
        var prevOverscroll = '';
        var blurTimer = null;
        var hiddenDeadlineTimer = null;
        var hiddenStartedAt = null;
        var briefOffCount = 0;
        var resizeDebounce = null;
        var initialSplitTimer = null;

        function formatBriefDurationLabel(sec) {
          var s = Math.max(1, Math.floor(sec));
          if (s < 60) return s + ' detik';
          var m = Math.floor(s / 60);
          var rem = s % 60;
          return rem > 0 ? (m + ' menit ' + rem + ' detik') : (m + ' menit');
        }

        function purgeLegacyCbt2SleepKeys() {
          try {
            var toRemove = [];
            for (var i = 0; i < localStorage.length; i++) {
              var k = localStorage.key(i);
              if (k && (k.indexOf('cbt2.mobileSleep.') === 0 || k.indexOf('cbt2.hpSleep.') === 0 || k.indexOf('cbt2.forcedExit.') === 0)) {
                toRemove.push(k);
              }
            }
            for (var j = 0; j < toRemove.length; j++) {
              localStorage.removeItem(toRemove[j]);
            }
          } catch (_) {}
        }

        function clearBlurTimer() {
          if (blurTimer) {
            clearTimeout(blurTimer);
            blurTimer = null;
          }
        }

        function clearHiddenDeadlineTimer() {
          if (hiddenDeadlineTimer) {
            clearTimeout(hiddenDeadlineTimer);
            hiddenDeadlineTimer = null;
          }
        }

        function saveGuardState(payload) {
          try {
            localStorage.setItem(guardStateKey, JSON.stringify({
              hiddenAt: payload.hiddenAt !== undefined ? payload.hiddenAt : null,
              count: payload.count || 0,
              forcedReason: payload.forcedReason || '',
              ts: Date.now()
            }));
          } catch (_) {}
        }

        function clearGuardState() {
          try { localStorage.removeItem(guardStateKey); } catch (_) {}
        }

        function isMobilePauseModalOpen() {
          var modal = document.getElementById('cbt2MobilePauseModal');
          return Boolean(modal && !modal.classList.contains('hidden'));
        }

        function showMobilePauseModal(durationSec, remainingChances) {
          var modal = document.getElementById('cbt2MobilePauseModal');
          var durEl = document.getElementById('cbt2MobilePauseDur');
          var remEl = document.getElementById('cbt2MobilePauseRem');
          if (durEl) durEl.textContent = formatBriefDurationLabel(durationSec);
          if (remEl) remEl.textContent = String(remainingChances) + ' kali';
          if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
          }
        }

        function hideMobilePauseModal() {
          var modal = document.getElementById('cbt2MobilePauseModal');
          if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
          }
        }

        function requestCbt2WakeLock() {
          try {
            if (navigator.wakeLock && typeof navigator.wakeLock.request === 'function' && !document.hidden) {
              navigator.wakeLock.request('screen').then(function (s) {
                wakeLockSentinel = s;
              }).catch(function () {});
            }
          } catch (_) {}
        }

        function releaseCbt2WakeLock() {
          if (wakeLockSentinel) {
            try { wakeLockSentinel.release(); } catch (_) {}
            wakeLockSentinel = null;
          }
        }

        function showGuardNotice(msg, autoHideMs) {
          var banner = document.getElementById('cbt2GuardBanner');
          var textEl = document.getElementById('cbt2GuardBannerText');
          if (guardBannerTimer) {
            clearTimeout(guardBannerTimer);
            guardBannerTimer = null;
          }
          if (banner && textEl) {
            textEl.textContent = msg;
            banner.classList.remove('hidden');
            banner.classList.add('flex');
            if (autoHideMs && autoHideMs > 0) {
              guardBannerTimer = setTimeout(function () {
                guardBannerTimer = null;
                banner.classList.add('hidden');
                banner.classList.remove('flex');
              }, autoHideMs);
            }
          }
        }

        function isMobileDevice() {
          var ua = (navigator && navigator.userAgent) ? navigator.userAgent : '';
          if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua)) return true;
          if (/Macintosh/i.test(ua) && (navigator.maxTouchPoints || 0) > 1) return true;
          var coarse = window.matchMedia
            ? (window.matchMedia('(any-pointer: coarse)').matches || window.matchMedia('(pointer: coarse)').matches)
            : false;
          var minDim = Math.min(window.innerWidth || 0, (window.screen && window.screen.width) || 9999);
          return coarse && (navigator.maxTouchPoints || 0) > 0 && minDim <= 1024;
        }

        function isSplitScreenMobile() {
          if (!isMobileDevice()) return false;
          var availW = (window.screen && (window.screen.availWidth || window.screen.width)) || 0;
          var availH = (window.screen && (window.screen.availHeight || window.screen.height)) || 0;
          if (availW <= 0 || availH <= 0) return false;
          var innerW = (window.visualViewport && window.visualViewport.width) || window.innerWidth;
          var innerH = (window.visualViewport && window.visualViewport.height) || window.innerHeight;
          var outerW = window.outerWidth || innerW;
          var outerH = window.outerHeight || innerH;
          if (innerW < availW * 0.78 || outerW < availW * 0.78) return true;
          var ae = document.activeElement;
          var tag = ae && ae.tagName ? ae.tagName.toUpperCase() : '';
          var typing = tag === 'INPUT' || tag === 'TEXTAREA' || Boolean(ae && ae.isContentEditable);
          if (!typing && (innerH < availH * 0.64 || outerH < availH * 0.68)) return true;
          return false;
        }

        function checkSplitScreenNow() {
          if (!started) return;
          if (isMobileDevice()) {
            if (isSplitScreenMobile()) {
              submitFinishExam('Terdeteksi membuat layar HP menjadi 2 (split-screen) saat ujian berlangsung. Ujian dianggap selesai.');
            }
          } else if (baselineW > 0 && window.innerWidth < baselineW * 0.72) {
            submitFinishExam('Terdeteksi mode layar terbagi (split-screen) saat ujian berlangsung. Ujian dianggap selesai.');
          }
        }

        function onExamResizeGuarded() {
          if (!started) return;
          if (resizeDebounce) clearTimeout(resizeDebounce);
          resizeDebounce = setTimeout(checkSplitScreenNow, 250);
        }

        function onExamPopState() {
          if (!started) return;
          try {
            window.history.pushState({ cbt2ExamLock: true }, '', window.location.href);
          } catch (_) {}
          showGuardNotice('Layar ujian terkunci. Kirimkan jawaban terlebih dahulu melalui tombol Selesai Ujian untuk kembali normal.');
        }

        function onExamBeforeUnload(e) {
          if (!started) return;
          e.preventDefault();
          e.returnValue = 'Keluar dari halaman ujian akan menganggap ujian selesai.';
        }

        function onExamKeyDown(e) {
          if (!started) return;
          var target = e.target;
          var tag = target && target.tagName ? target.tagName.toUpperCase() : '';
          var isEditable = tag === 'INPUT' || tag === 'TEXTAREA' || Boolean(target && target.isContentEditable);
          var key = String(e.key || '').toLowerCase();
          if (
            e.key === 'Escape' ||
            e.key === 'F5' ||
            e.key === 'F11' ||
            e.key === 'F12' ||
            e.key === 'PrintScreen' ||
            (e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) ||
            ((e.ctrlKey || e.metaKey) && ['r', 'w', 't', 'n', 'p', 'u', 's'].includes(key)) ||
            ((e.ctrlKey || e.metaKey) && e.shiftKey && ['i', 'j', 'c'].includes(key)) ||
            (!isEditable && (e.ctrlKey || e.metaKey) && ['c', 'v', 'x', 'a'].includes(key))
          ) {
            e.preventDefault();
            e.stopPropagation();
          }
        }

        function onExamContextMenu(e) {
          if (!started) return;
          var target = e.target;
          var tag = target && target.tagName ? target.tagName.toUpperCase() : '';
          if (tag === 'INPUT' || tag === 'TEXTAREA' || (target && target.isContentEditable)) return;
          e.preventDefault();
        }

        function onExamStoragePing(e) {
          if (!started || !e || e.key !== EXAM_TAB_LOCK_KEY || !e.newValue) return;
          try {
            var parsed = JSON.parse(e.newValue);
            if (!parsed || Number(parsed.id_siswa) !== Number(siswaId)) return;
            var otherPage = Boolean(parsed.pageInstanceId && parsed.pageInstanceId !== pageInstanceId);
            var otherTab = Boolean(parsed.tabId && parsed.tabId !== tabId);
            if (otherPage || otherTab) {
              submitFinishExam('Terdeteksi membuka tab atau browser baru saat ujian berlangsung. Ujian dianggap selesai.');
            }
          } catch (_) {}
        }

        function sendKeepaliveFinish(reason) {
          if (exitBeaconSent) return;
          exitBeaconSent = true;
          saveGuardState({ hiddenAt: hiddenStartedAt, count: briefOffCount, forcedReason: reason || '' });
          try {
            fetch('api.php?action=cbt2_exam_finish', {
              method: 'POST',
              credentials: 'same-origin',
              headers: { 'Content-Type': 'application/json', 'X-CBT2-Tab-Id': tabId },
              body: JSON.stringify({
                id_siswa: siswaId,
                id_jadwal: jadwalId,
                lama_ujian: formatLama(elapsedSec),
                reason: reason || 'Terdeteksi meninggalkan halaman ujian.'
              }),
              keepalive: true
            });
          } catch (_) {}
        }

        function triggerForcedExit(reason) {
          if (!started || finishing) return;
          if (Date.now() < examArmedAtMs) return;
          clearBlurTimer();
          clearHiddenDeadlineTimer();
          hideMobilePauseModal();
          sendKeepaliveFinish(reason);
          submitFinishExam(reason);
        }

        function isHpSleep2MntAllowed() {
          if (activeExam && activeExam.jadwal && activeExam.jadwal.hp_sleep_2mnt !== undefined && activeExam.jadwal.hp_sleep_2mnt !== null && activeExam.jadwal.hp_sleep_2mnt !== '') {
            return Number(activeExam.jadwal.hp_sleep_2mnt) !== 0;
          }
          return Number(initialHpSleep2Mnt) !== 0;
        }

        function handleMobileHiddenStart() {
          clearBlurTimer();
          if (hiddenStartedAt !== null) return;
          if (!isHpSleep2MntAllowed()) {
            triggerForcedExit('Layar HP mati/nonaktif atau Anda terdeteksi keluar dari layar ujian. Mode HP Sleep 2 Menit nonaktif pada jadwal ini sehingga ujian dianggap selesai.');
            return;
          }
          briefOffCount += 1;
          if (briefOffCount > MOBILE_BRIEF_SLEEP_MAX_COUNT) {
            triggerForcedExit('Terdeteksi keluar dari layar ujian berulang kali (membuka tab/browser baru atau layar mati melebihi batas 3 kali). Ujian dianggap selesai.');
            return;
          }
          var now = Date.now();
          hiddenStartedAt = now;
          saveGuardState({ hiddenAt: now, count: briefOffCount });
          showMobilePauseModal(1, Math.max(0, MOBILE_BRIEF_SLEEP_MAX_COUNT - briefOffCount));
          clearHiddenDeadlineTimer();
          hiddenDeadlineTimer = setTimeout(function () {
            hiddenDeadlineTimer = null;
            if (started && !finishing && hiddenStartedAt !== null) {
              triggerForcedExit('Layar ujian nonaktif terlalu lama (lebih dari 120 detik) atau terdeteksi berpindah tab/browser baru. Ujian dianggap selesai.');
            }
          }, MOBILE_BRIEF_SLEEP_MAX_MS);
        }

        function evaluateGuardOnReturn(fromResumeClick) {
          clearHiddenDeadlineTimer();
          if (!started || finishing) return false;
          var saved = null;
          try {
            var raw = localStorage.getItem(guardStateKey);
            if (raw) saved = JSON.parse(raw);
          } catch (_) {}

          if (saved) {
            if (saved.forcedReason) {
              clearGuardState();
              hideMobilePauseModal();
              submitFinishExam(saved.forcedReason);
              return true;
            }
            if (typeof saved.count === 'number' && saved.count > briefOffCount) {
              briefOffCount = saved.count;
            }
            if (!hiddenStartedAt && typeof saved.hiddenAt === 'number' && saved.hiddenAt > 0) {
              hiddenStartedAt = saved.hiddenAt;
            }
          }

          if (hiddenStartedAt === null) return false;

          var elapsedMs = Math.max(0, Date.now() - hiddenStartedAt);
          hiddenStartedAt = null;
          clearGuardState();

          if (elapsedMs > MOBILE_BRIEF_SLEEP_MAX_MS) {
            triggerForcedExit('Layar ujian nonaktif terlalu lama (lebih dari 120 detik) atau terdeteksi berpindah tab/browser baru. Ujian dianggap selesai.');
            return true;
          }

          syncWallClock();
          if (remainingSec <= 0) {
            hideMobilePauseModal();
            return true;
          }

          if (!fromResumeClick) {
            showMobilePauseModal(Math.max(1, Math.floor(elapsedMs / 1000)), Math.max(0, MOBILE_BRIEF_SLEEP_MAX_COUNT - briefOffCount));
          }
          return true;
        }

        function resumeFromMobilePause() {
          clearBlurTimer();
          clearHiddenDeadlineTimer();
          evaluateGuardOnReturn(true);
          if (!started || finishing) return;
          syncWallClock();
          if (!started || finishing || remainingSec <= 0) {
            hideMobilePauseModal();
            return;
          }
          examArmedAtMs = Math.max(examArmedAtMs, Date.now() + 500);
          hideMobilePauseModal();
          requestCbt2WakeLock();
        }

        function onExamBlur() {
          if (!started || finishing) return;
          if (Date.now() < examArmedAtMs) return;
          if (hiddenStartedAt !== null || isMobilePauseModalOpen() || document.hidden) return;
          clearBlurTimer();
          if (!isMobileDevice()) {
            blurTimer = setTimeout(function () {
              blurTimer = null;
              if (!started || finishing) return;
              var ae = document.activeElement;
              var tag = ae && ae.tagName ? ae.tagName.toUpperCase() : '';
              if (tag === 'SELECT') return;
              if (!document.hasFocus() || document.hidden) {
                triggerForcedExit('Terdeteksi membuka tab baru, berpindah browser/aplikasi, atau keluar dari layar ujian. Ujian dianggap selesai.');
              }
            }, 400);
          } else {
            blurTimer = setTimeout(function () {
              blurTimer = null;
              if (!started || finishing) return;
              if (hiddenStartedAt !== null || isMobilePauseModalOpen() || document.hidden) return;
              var ae = document.activeElement;
              var tag = ae && ae.tagName ? ae.tagName.toUpperCase() : '';
              if (tag === 'SELECT') return;
              if (document.visibilityState === 'visible' && !document.hasFocus()) {
                triggerForcedExit('Terdeteksi membuka tab baru atau berpindah browser/aplikasi saat ujian berlangsung. Ujian dianggap selesai.');
              }
            }, 900);
          }
        }

        function onExamPageHide(e) {
          if (!started || finishing) return;
          if (Date.now() < examArmedAtMs) return;
          if (isMobileDevice() && e && e.persisted && isHpSleep2MntAllowed()) {
            handleMobileHiddenStart();
            return;
          }
          triggerForcedExit('Terdeteksi meninggalkan halaman ujian, membuka tab baru, atau berpindah browser. Ujian dianggap selesai.');
        }

        function attachExamLockListeners() {
          document.documentElement.classList.add('cbt-exam-locked');
          document.body.classList.add('cbt-exam-locked');
          if (typeof toggleSidebar === 'function') {
            try { toggleSidebar(false); } catch (_) {}
          }
          if (lockListenersAttached) return;
          lockListenersAttached = true;
          prevOverflow = document.body.style.overflow || '';
          prevOverscroll = document.documentElement.style.overscrollBehavior || '';
          document.body.style.overflow = 'hidden';
          document.documentElement.style.overscrollBehavior = 'none';
          hiddenStartedAt = null;
          briefOffCount = 0;
          hideMobilePauseModal();
          purgeLegacyCbt2SleepKeys();
          clearGuardState();
          requestCbt2WakeLock();
          if (initialSplitTimer) clearTimeout(initialSplitTimer);
          initialSplitTimer = setTimeout(checkSplitScreenNow, 250);
          try {
            window.history.pushState({ cbt2ExamLock: true }, '', window.location.href);
          } catch (_) {}
          try {
            localStorage.setItem(EXAM_TAB_LOCK_KEY, JSON.stringify({
              id_siswa: siswaId,
              id_jadwal: jadwalId,
              pageInstanceId: pageInstanceId,
              tabId: tabId,
              ts: Date.now()
            }));
          } catch (_) {}
          try {
            if (typeof BroadcastChannel !== 'undefined') {
              lockChannel = new BroadcastChannel(EXAM_CHANNEL_NAME);
              lockChannel.postMessage({
                type: 'EXAM_ACTIVE',
                id_siswa: siswaId,
                id_jadwal: jadwalId,
                pageInstanceId: pageInstanceId,
                tabId: tabId
              });
              lockChannel.onmessage = function (ev) {
                if (!started) return;
                var data = (ev && ev.data) || {};
                if (Number(data.id_siswa) !== Number(siswaId)) return;
                if ((data.pageInstanceId && data.pageInstanceId !== pageInstanceId) || (data.tabId && data.tabId !== tabId)) {
                  submitFinishExam('Terdeteksi berpindah ke tab atau browser baru saat ujian berlangsung. Ujian dianggap selesai.');
                }
              };
            }
          } catch (_) {}
          window.addEventListener('popstate', onExamPopState);
          window.addEventListener('beforeunload', onExamBeforeUnload);
          window.addEventListener('keydown', onExamKeyDown, true);
          document.addEventListener('contextmenu', onExamContextMenu);
          window.addEventListener('storage', onExamStoragePing);
          window.addEventListener('blur', onExamBlur);
          window.addEventListener('pagehide', onExamPageHide);
          window.addEventListener('resize', onExamResizeGuarded);
          if (window.visualViewport) window.visualViewport.addEventListener('resize', onExamResizeGuarded);
        }

        function detachExamLockListeners() {
          clearBlurTimer();
          clearHiddenDeadlineTimer();
          hiddenStartedAt = null;
          hideMobilePauseModal();
          if (resizeDebounce) {
            clearTimeout(resizeDebounce);
            resizeDebounce = null;
          }
          if (initialSplitTimer) {
            clearTimeout(initialSplitTimer);
            initialSplitTimer = null;
          }
          if (guardBannerTimer) {
            clearTimeout(guardBannerTimer);
            guardBannerTimer = null;
          }
          purgeLegacyCbt2SleepKeys();
          clearGuardState();
          releaseCbt2WakeLock();
          if (lockChannel) {
            try { lockChannel.close(); } catch (_) {}
            lockChannel = null;
          }
          try {
            var cur = localStorage.getItem(EXAM_TAB_LOCK_KEY);
            if (cur && cur.indexOf(pageInstanceId) !== -1) {
              localStorage.removeItem(EXAM_TAB_LOCK_KEY);
            }
          } catch (_) {}
          document.documentElement.classList.remove('cbt-exam-locked');
          document.body.classList.remove('cbt-exam-locked');
          if (lockListenersAttached) {
            lockListenersAttached = false;
            document.body.style.overflow = prevOverflow || '';
            document.documentElement.style.overscrollBehavior = prevOverscroll || '';
            window.removeEventListener('popstate', onExamPopState);
            window.removeEventListener('beforeunload', onExamBeforeUnload);
            window.removeEventListener('keydown', onExamKeyDown, true);
            document.removeEventListener('contextmenu', onExamContextMenu);
            window.removeEventListener('storage', onExamStoragePing);
            window.removeEventListener('blur', onExamBlur);
            window.removeEventListener('pagehide', onExamPageHide);
            window.removeEventListener('resize', onExamResizeGuarded);
            if (window.visualViewport) window.visualViewport.removeEventListener('resize', onExamResizeGuarded);
          }
        }

        function redrawExamJodohSvg() {
          var jr = jodohRuntime;
          if (!jr || !jr.boardEl || !jr.svgEl || !document.body.contains(jr.boardEl)) return;
          var br = jr.boardEl.getBoundingClientRect();
          if (br.width <= 0 || br.height <= 0) return;
          jr.svgEl.setAttribute('viewBox', '0 0 ' + br.width + ' ' + br.height);
          jr.svgEl.setAttribute('width', String(br.width));
          jr.svgEl.setAttribute('height', String(br.height));
          while (jr.svgEl.firstChild) jr.svgEl.removeChild(jr.svgEl.firstChild);

          var ns = 'http://www.w3.org/2000/svg';
          var leftDots = jr.boardEl.querySelectorAll('[data-exam-dot="left"]');
          var rightDots = jr.boardEl.querySelectorAll('[data-exam-dot="right"]');

          Object.keys(jr.idxMap || {}).forEach(function (kStr) {
            var kIdx = parseInt(kStr, 10);
            var lDot = leftDots[kIdx];
            if (!lDot) return;
            var lr = lDot.getBoundingClientRect();
            var x1 = lr.left + lr.width / 2 - br.left;
            var y1 = lr.top + lr.height / 2 - br.top;
            var targets = Array.isArray(jr.idxMap[kStr]) ? jr.idxMap[kStr] : [];
            var color = JODOH_COLORS[kIdx % JODOH_COLORS.length];

            targets.forEach(function (rStr) {
              var rIdx = parseInt(rStr, 10);
              var rDot = rightDots[rIdx];
              if (!rDot) return;
              var rr = rDot.getBoundingClientRect();
              var x2 = rr.left + rr.width / 2 - br.left;
              var y2 = rr.top + rr.height / 2 - br.top;
              var dx = Math.max(28, Math.abs(x2 - x1) * 0.5);
              var d = 'M ' + x1 + ' ' + y1 + ' C ' + (x1 + dx) + ' ' + y1 + ', ' + (x2 - dx) + ' ' + y2 + ', ' + x2 + ' ' + y2;

              var hit = document.createElementNS(ns, 'path');
              hit.setAttribute('d', d);
              hit.setAttribute('fill', 'none');
              hit.setAttribute('stroke', 'transparent');
              hit.setAttribute('stroke-width', '14');
              hit.setAttribute('stroke-linecap', 'round');
              hit.style.pointerEvents = jr.drag ? 'none' : 'stroke';
              hit.style.cursor = 'pointer';
              hit.addEventListener('click', function () {
                var arr = Array.isArray(jr.idxMap[kStr]) ? jr.idxMap[kStr] : [];
                var filtered = arr.filter(function (v) { return v !== rStr; });
                if (filtered.length > 0) jr.idxMap[kStr] = filtered;
                else delete jr.idxMap[kStr];
                jr.commit();
              });

              var vis = document.createElementNS(ns, 'path');
              vis.setAttribute('d', d);
              vis.setAttribute('fill', 'none');
              vis.setAttribute('stroke', color);
              vis.setAttribute('stroke-width', '3');
              vis.setAttribute('stroke-linecap', 'round');

              var c1 = document.createElementNS(ns, 'circle');
              c1.setAttribute('cx', String(x1));
              c1.setAttribute('cy', String(y1));
              c1.setAttribute('r', '4');
              c1.setAttribute('fill', color);

              var c2 = document.createElementNS(ns, 'circle');
              c2.setAttribute('cx', String(x2));
              c2.setAttribute('cy', String(y2));
              c2.setAttribute('r', '4');
              c2.setAttribute('fill', color);

              jr.svgEl.appendChild(hit);
              jr.svgEl.appendChild(vis);
              jr.svgEl.appendChild(c1);
              jr.svgEl.appendChild(c2);
            });
          });

          if (jr.drag && jr.drag.moved) {
            var ds = jr.drag;
            var dxP = Math.max(24, Math.abs(ds.curX - ds.startX) * 0.45);
            var dP = ds.fromSide === 'left'
              ? 'M ' + ds.startX + ' ' + ds.startY + ' C ' + (ds.startX + dxP) + ' ' + ds.startY + ', ' + (ds.curX - dxP) + ' ' + ds.curY + ', ' + ds.curX + ' ' + ds.curY
              : 'M ' + ds.startX + ' ' + ds.startY + ' C ' + (ds.startX - dxP) + ' ' + ds.startY + ', ' + (ds.curX + dxP) + ' ' + ds.curY + ', ' + ds.curX + ' ' + ds.curY;
            var prev = document.createElementNS(ns, 'path');
            prev.setAttribute('d', dP);
            prev.setAttribute('fill', 'none');
            prev.setAttribute('stroke', ds.fromSide === 'left' ? JODOH_COLORS[ds.fromIdx % JODOH_COLORS.length] : '#0d9488');
            prev.setAttribute('stroke-width', '3');
            prev.setAttribute('stroke-dasharray', '6 4');
            prev.setAttribute('stroke-linecap', 'round');
            jr.svgEl.appendChild(prev);
          }
        }

        window.addEventListener('pointermove', function (ev) {
          var jr = jodohRuntime;
          if (!jr || !jr.drag || !jr.boardEl) return;
          var br = jr.boardEl.getBoundingClientRect();
          var cx = ev.clientX - br.left;
          var cy = ev.clientY - br.top;
          var dist = Math.hypot(cx - jr.drag.startX, cy - jr.drag.startY);
          jr.drag.curX = cx;
          jr.drag.curY = cy;
          if (dist > 6) jr.drag.moved = true;
          redrawExamJodohSvg();
        });

        window.addEventListener('pointerup', function (ev) {
          var jr = jodohRuntime;
          if (!jr || !jr.drag) return;
          var ds = jr.drag;
          jr.drag = null;

          if (!ds.moved) {
            if (!jr.activePick) {
              jr.activePick = { side: ds.fromSide, idx: ds.fromIdx };
            } else if (jr.activePick.side === ds.fromSide && jr.activePick.idx === ds.fromIdx) {
              jr.activePick = null;
            } else if (jr.activePick.side === ds.fromSide) {
              jr.activePick = { side: ds.fromSide, idx: ds.fromIdx };
            } else {
              var kI = ds.fromSide === 'left' ? ds.fromIdx : jr.activePick.idx;
              var rI = ds.fromSide === 'right' ? ds.fromIdx : jr.activePick.idx;
              jr.connect(kI, rI, true);
              return;
            }
            jr.rerender();
            return;
          }

          var under = document.elementFromPoint(ev.clientX, ev.clientY);
          var targetEl = under && under.closest ? under.closest('[data-exam-side][data-exam-idx]') : null;
          if (targetEl) {
            var tSide = targetEl.getAttribute('data-exam-side');
            var tIdx = parseInt(targetEl.getAttribute('data-exam-idx') || '-1', 10);
            if (tSide && tSide !== ds.fromSide && tIdx >= 0) {
              var kIdx = ds.fromSide === 'left' ? ds.fromIdx : tIdx;
              var rIdx = ds.fromSide === 'right' ? ds.fromIdx : tIdx;
              jr.connect(kIdx, rIdx, false);
              return;
            }
          }
          redrawExamJodohSvg();
        });

        window.addEventListener('resize', redrawExamJodohSvg);

        var heroWrap = document.getElementById('cbt2HeroWrap');
        var confirmBox = document.getElementById('cbt2ConfirmBox');
        var runnerBox = document.getElementById('cbt2RunnerBox');
        var finishedBox = document.getElementById('cbt2FinishedBox');
        var finishModal = document.getElementById('cbt2FinishConfirmModal');
        var startErr = document.getElementById('cbt2StartError');
        var guardBanner = document.getElementById('cbt2GuardBanner');
        var navPanel = document.getElementById('cbt2NavPanel');
        var questionCol = document.getElementById('cbt2QuestionCol');

        function jenisLabel(j) {
          if (j === 1) return 'Pilihan Ganda';
          if (j === 2) return 'PG Kompleks';
          if (j === 3) return 'Menjodohkan';
          if (j === 4) return 'Isian Singkat';
          if (j === 5) return 'Uraian / Esai';
          return 'Soal';
        }

        function formatClock(sec) {
          var s = Math.max(0, Math.floor(sec));
          var h = Math.floor(s / 3600);
          var m = Math.floor((s % 3600) / 60);
          var r = s % 60;
          var pad = function (n) { return String(n).padStart(2, '0'); };
          return h > 0 ? pad(h) + ':' + pad(m) + ':' + pad(r) : pad(m) + ':' + pad(r);
        }

        function formatLama(sec) {
          var s = Math.max(0, Math.floor(sec));
          var h = Math.floor(s / 3600);
          var m = Math.floor((s % 3600) / 60);
          var r = s % 60;
          var pad = function (n) { return String(n).padStart(2, '0'); };
          return pad(h) + ':' + pad(m) + ':' + pad(r);
        }

        function apiCall(action, payload) {
          return fetch('api.php?action=' + encodeURIComponent(action), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-CBT2-Tab-Id': tabId
            },
            body: JSON.stringify(payload)
          }).then(function (res) {
            return res.json().then(function (data) {
              if (!res.ok) {
                var err = new Error((data && data.error) ? data.error : 'Terjadi kesalahan server.');
                err.payload = data;
                err.status = res.status;
                throw err;
              }
              return data;
            });
          });
        }

        function isAnswered(it) {
          if (!it || !it.jawaban_siswa) return false;
          var v = String(it.jawaban_siswa).trim();
          return v !== '' && v !== '[]' && v !== '{}';
        }

        var pendingQueueKey = 'cbt2_pending_q_' + String(siswaId) + '_' + String(jadwalId);
        var queueFlushHandle = null;
        var queueFlushing = false;

        function loadPendingQueue() {
          try {
            var p = JSON.parse(localStorage.getItem(pendingQueueKey) || '{}');
            return (p && typeof p === 'object') ? p : {};
          } catch (_) { return {}; }
        }

        function savePendingQueue(qMap) {
          try {
            if (!qMap || Object.keys(qMap).length === 0) localStorage.removeItem(pendingQueueKey);
            else localStorage.setItem(pendingQueueKey, JSON.stringify(qMap));
          } catch (_) {}
          updateSyncStatusBadge();
        }

        function updateSyncStatusBadge() {
          var el = document.getElementById('cbt2SyncStatusBadge');
          if (!el) return;
          var cnt = Object.keys(loadPendingQueue()).length;
          if (cnt > 0) {
            el.className = 'text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 whitespace-nowrap';
            el.textContent = (navigator.onLine === false ? 'Offline · ' : 'Mengirim ulang · ') + cnt + ' tertunda';
            el.classList.remove('hidden');
          } else if (navigator.onLine === false) {
            el.className = 'text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 whitespace-nowrap';
            el.textContent = 'Koneksi terputus';
            el.classList.remove('hidden');
          } else {
            el.classList.add('hidden');
            el.textContent = '';
          }
        }

        function enqueuePendingAnswer(payload) {
          if (!payload || !payload.id_soal_siswa) return;
          var qMap = loadPendingQueue();
          qMap[String(payload.id_soal_siswa)] = payload;
          savePendingQueue(qMap);
        }

        function dequeuePendingAnswer(idSoalSiswa) {
          var k = String(idSoalSiswa || '');
          if (!k) return;
          var qMap = loadPendingQueue();
          if (k in qMap) {
            delete qMap[k];
            savePendingQueue(qMap);
          }
        }

        function flushPendingQueue() {
          if (queueFlushing || !started || finishing) return Promise.resolve();
          var qMap = loadPendingQueue();
          var keys = Object.keys(qMap);
          if (keys.length === 0) {
            updateSyncStatusBadge();
            return Promise.resolve();
          }
          queueFlushing = true;
          var chain = Promise.resolve();
          keys.forEach(function (k) {
            var payload = qMap[k];
            if (!payload) {
              delete qMap[k];
              return;
            }
            chain = chain.then(function () {
              return apiCall('cbt2_exam_answer', payload).then(function () {
                delete qMap[k];
              }).catch(function (err) {
                if (err && err.payload && err.payload.autoFinished) {
                  delete qMap[k];
                  savePendingQueue(qMap);
                  handleExamEnded({ reason: err.message, nilai: err.payload.nilai || null });
                  return Promise.reject(err);
                }
                return Promise.reject(err);
              });
            });
          });
          return chain.then(function () {
            savePendingQueue(qMap);
          }).catch(function () {
            savePendingQueue(qMap);
          }).then(function () {
            queueFlushing = false;
          });
        }

        window.addEventListener('online', function () {
          updateSyncStatusBadge();
          flushPendingQueue();
        });
        window.addEventListener('offline', function () {
          updateSyncStatusBadge();
        });

        function saveAnswer(it, extra) {
          var payload = Object.assign({
            id_soal_siswa: it.id_soal_siswa,
            id_siswa: siswaId,
            id_jadwal: jadwalId,
            jawaban_siswa: it.jawaban_siswa,
            jawaban_alias: it.jawaban_alias || '',
            soal_end: it.soal_end || 0,
            lama_ujian: formatLama(elapsedSec)
          }, extra || {});
          return apiCall('cbt2_exam_answer', payload).then(function (res) {
            dequeuePendingAnswer(payload.id_soal_siswa);
            return res;
          }).catch(function (err) {
            if (err && err.payload && err.payload.autoFinished) {
              dequeuePendingAnswer(payload.id_soal_siswa);
              handleExamEnded({
                reason: err.message,
                nilai: err.payload.nilai || null
              });
              return;
            }
            enqueuePendingAnswer(payload);
          });
        }

        function renderNav() {
          var grid = document.getElementById('cbt2NavGrid');
          var badge = document.getElementById('cbt2ProgressBadge');
          var pctLbl = document.getElementById('cbt2ProgressPctLabel');
          var barFill = document.getElementById('cbt2ProgressBarFill');
          var cntAns = document.getElementById('cbt2NavAnsweredCount');
          var cntRagu = document.getElementById('cbt2NavRaguCount');
          var cntUn = document.getElementById('cbt2NavUnansweredCount');
          var answered = items.filter(isAnswered).length;
          var raguCnt = items.filter(function (it) { return Number(it.soal_end || 0) === 1; }).length;
          var pct = items.length > 0 ? Math.round((answered / items.length) * 100) : 0;
          if (badge) badge.textContent = 'Soal (' + answered + '/' + items.length + ')';
          if (pctLbl) pctLbl.textContent = 'Progres ' + pct + '%';
          if (barFill) barFill.style.width = pct + '%';
          if (cntAns) cntAns.textContent = String(answered);
          if (cntRagu) cntRagu.textContent = String(raguCnt);
          if (cntUn) cntUn.textContent = String(Math.max(0, items.length - answered));
          if (!grid) return;
          grid.innerHTML = '';
          items.forEach(function (it, idx) {
            var b = document.createElement('button');
            b.type = 'button';
            var ans = isAnswered(it);
            var ragu = Number(it.soal_end || 0) === 1;
            var cls = 'relative h-10 rounded-xl text-xs font-bold flex items-center justify-center transition-all cursor-pointer tabular-nums ';
            if (idx === curIdx) cls += 'ring-2 ring-indigo-500 ring-offset-2 ';
            if (ragu) cls += 'bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-xs';
            else if (ans) cls += 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs';
            else cls += 'bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-700';
            b.className = cls;
            b.textContent = String(idx + 1);
            b.addEventListener('click', function () {
              curIdx = idx;
              renderQuestion();
            });
            grid.appendChild(b);
          });
        }

        function cbt2ResolveImgSrc(src) {
          if (!src || typeof src !== 'string') return '';
          var s = src.trim();
          if (!s) return '';
          var mExpress = s.match(/^(?:\.?\/)?(?:sekolahku\/)?api\/media-library\/drive\/([A-Za-z0-9_-]{10,120})$/i);
          if (mExpress && mExpress[1]) return 'api.php?action=media_drive_file&id=' + encodeURIComponent(mExpress[1]);
          var mPhp = s.match(/^(?:\.?\/)?(?:sekolahku\/)?api\.php\?[^#]*action=media_drive_file&id=([A-Za-z0-9_-]{10,120})$/i);
          if (mPhp && mPhp[1]) return 'api.php?action=media_drive_file&id=' + encodeURIComponent(mPhp[1]);
          var mDrive = s.match(/^https?:\/\/(?:drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:[^#]*&)?id=|thumbnail\?(?:[^#]*&)?id=)|lh3\.googleusercontent\.com\/d\/)([A-Za-z0-9_-]{10,120})/i);
          if (mDrive && mDrive[1]) return 'api.php?action=media_drive_file&id=' + encodeURIComponent(mDrive[1]);
          return s;
        }

        function isSafeImgSrc(src) {
          var s = cbt2ResolveImgSrc(src);
          if (!s) return false;
          return /^data:image\/(png|jpe?g|gif|webp|bmp|svg\+xml);base64,/i.test(s)
            || /^https?:\/\//i.test(s)
            || /^api\.php\?[^#]*action=media_drive_file&id=[A-Za-z0-9_-]{10,120}$/i.test(s)
            || s.charAt(0) === '/';
        }

        var CBT2_BARE_LATEX_RE = /\\(?:frac|dfrac|tfrac|sqrt|sum|prod|int|lim|sin|cos|tan|log|ln|times|div|cdot|pm|mp|le|ge|leq|geq|neq|approx|infty|alpha|beta|gamma|delta|theta|pi|sigma|Delta|Omega|angle|perp|parallel|triangle|vec|hat|bar|overline|underline|begin|left|right|rightarrow|Rightarrow|Leftrightarrow|in|cup|cap|emptyset|text|circ)\b/;

        function cbt2RenderMathTextToFragment(text) {
          var frag = document.createDocumentFragment();
          var src = String(text || '');
          var re = /\$\$([\s\S]+?)\$\$|\\\[([\s\S]+?)\\\]|\\\(([\s\S]+?)\\\)|\$([^\$\n]+?)\$/g;
          var last = 0;
          var foundDelim = false;
          var m;
          while ((m = re.exec(src)) !== null) {
            foundDelim = true;
            if (m.index > last) {
              frag.appendChild(document.createTextNode(src.slice(last, m.index)));
            }
            var isDisplay = m[1] !== undefined || m[2] !== undefined;
            var expr = (m[1] !== undefined ? m[1] : (m[2] !== undefined ? m[2] : (m[3] !== undefined ? m[3] : m[4]))) || '';
            if (window.katex && typeof window.katex.renderToString === 'function') {
              var span = document.createElement(isDisplay ? 'div' : 'span');
              span.className = isDisplay ? 'my-1.5 overflow-x-auto text-center' : 'inline-block align-middle';
              try {
                span.innerHTML = window.katex.renderToString(expr.trim(), {
                  displayMode: isDisplay,
                  throwOnError: false,
                  trust: false
                });
              } catch (e) {
                span.textContent = m[0];
              }
              frag.appendChild(span);
            } else {
              frag.appendChild(document.createTextNode(m[0]));
            }
            last = re.lastIndex;
          }
          if (foundDelim) {
            if (last < src.length) {
              frag.appendChild(document.createTextNode(src.slice(last)));
            }
            return frag;
          }
          if (CBT2_BARE_LATEX_RE.test(src) && window.katex && typeof window.katex.renderToString === 'function') {
            var normSrc = src.replace(/\r\n?/g, '\n');
            var parts = normSrc.split(/(\n)/);
            parts.forEach(function (part) {
              if (part === '\n') {
                frag.appendChild(document.createTextNode('\n'));
              } else if (CBT2_BARE_LATEX_RE.test(part)) {
                var prefixMatch = part.match(/^(\s*(?:(?:\d+|[A-Za-z])[.)]\s+|[-*•]\s+|\s+))(.*)$/);
                if (prefixMatch && prefixMatch[2].trim()) {
                  frag.appendChild(document.createTextNode(prefixMatch[1]));
                  var pSpan = document.createElement('span');
                  pSpan.className = 'inline-block align-middle';
                  try {
                    pSpan.innerHTML = window.katex.renderToString(prefixMatch[2].trim(), {
                      displayMode: false,
                      throwOnError: false,
                      trust: false
                    });
                    frag.appendChild(pSpan);
                  } catch (e) {
                    frag.appendChild(document.createTextNode(prefixMatch[2]));
                  }
                } else {
                  var bareSpan = document.createElement('span');
                  bareSpan.className = 'inline-block align-middle';
                  try {
                    bareSpan.innerHTML = window.katex.renderToString(part.trim(), {
                      displayMode: false,
                      throwOnError: false,
                      trust: false
                    });
                    frag.appendChild(bareSpan);
                  } catch (e) {
                    frag.appendChild(document.createTextNode(part));
                  }
                }
              } else if (part.length > 0) {
                frag.appendChild(document.createTextNode(part));
              }
            });
            return frag;
          }
          frag.appendChild(document.createTextNode(src));
          return frag;
        }

        function cbt2RenderMathInEl(root) {
          if (!root || !window.katex || typeof window.katex.renderToString !== 'function') return;
          var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
          var nodes = [];
          var n;
          while ((n = walker.nextNode())) {
            if (!n.nodeValue || !/[\$\\]/.test(n.nodeValue)) continue;
            var p = n.parentElement;
            if (p && (p.closest('.katex') || p.tagName === 'SCRIPT' || p.tagName === 'STYLE' || p.tagName === 'TEXTAREA' || p.tagName === 'OPTION')) continue;
            nodes.push(n);
          }
          nodes.forEach(function (tn) {
            var val = tn.nodeValue || '';
            if (!/\$\$[\s\S]+?\$\$|\\\[[\s\S]+?\\\]|\\\([\s\S]+?\\\)|\$[^\$\n]+?\$/.test(val) && !CBT2_BARE_LATEX_RE.test(val)) return;
            var frag = cbt2RenderMathTextToFragment(val);
            if (tn.parentNode) tn.parentNode.replaceChild(frag, tn);
          });
        }

        function renderQuestion() {
          if (!items.length) return;
          var it = items[curIdx];
          document.getElementById('cbt2SoalCounter').textContent = 'Soal No. ' + (curIdx + 1) + ' / ' + items.length;
          document.getElementById('cbt2JenisBadge').textContent = jenisLabel(Number(it.jenis_soal));
          var stem = document.getElementById('cbt2QuestionStem');
          var sharedFontPx = Math.round(fontScale * 16) + 'px';
          stem.style.fontSize = sharedFontPx;
          var rawStem = String(it.soal_html || '');
          var stemHasHtml = /<[a-z][\s\S]*>/i.test(rawStem);
          stem.className = stemHasHtml
            ? 'text-slate-900 leading-relaxed select-none break-words overflow-x-auto max-w-none [&_p]:text-[1em] [&_li]:text-[1em] [&_p:empty]:min-h-[1em]'
            : 'text-slate-900 leading-relaxed select-none whitespace-pre-wrap break-words overflow-x-auto max-w-none';
          if (!rawStem.trim()) {
            stem.innerHTML = '<em class="text-slate-400">(Teks soal kosong)</em>';
          } else if (stemHasHtml) {
            stem.innerHTML = rawStem;
          } else {
            stem.textContent = rawStem.replace(/\r\n?/g, '\n');
          }
          if (isSafeImgSrc(it.file)) {
            var stemImgWrap = document.createElement('div');
            stemImgWrap.className = 'mt-3';
            var stemImg = document.createElement('img');
            stemImg.src = cbt2ResolveImgSrc(it.file);
            stemImg.alt = 'Gambar soal';
            stemImg.referrerPolicy = 'no-referrer';
            stemImg.className = 'max-h-72 max-w-full rounded-xl border border-slate-200 object-contain bg-slate-50';
            stemImgWrap.appendChild(stemImg);
            stem.appendChild(stemImgWrap);
          }

          var ragu = document.getElementById('cbt2RaguCheck');
          var isRaguNow = Number(it.soal_end) === 1;
          ragu.checked = isRaguNow;
          var raguTopBadge = document.getElementById('cbt2RaguTopBadge');
          if (raguTopBadge) {
            raguTopBadge.classList.toggle('hidden', !isRaguNow);
            raguTopBadge.classList.toggle('inline-flex', isRaguNow);
          }
          var raguLabel = document.getElementById('cbt2RaguLabel');
          var raguText = document.getElementById('cbt2RaguText');
          if (raguLabel) {
            raguLabel.className = 'min-h-[44px] min-w-[48px] sm:min-w-0 cursor-pointer font-bold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl inline-flex items-center justify-center gap-2 select-none transition-all border shrink-0 ' + (isRaguNow ? 'bg-gradient-to-r from-amber-500 to-orange-500 border-amber-600 text-white ring-2 ring-amber-300 shadow-xs' : 'bg-amber-400 hover:bg-amber-500 border-amber-500 text-amber-950 shadow-xs');
            raguLabel.setAttribute('aria-label', isRaguNow ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu');
            raguLabel.setAttribute('title', isRaguNow ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu');
          }
          if (raguText) {
            raguText.textContent = 'Ragu-ragu';
          }

          document.getElementById('cbt2PrevBtn').disabled = curIdx === 0;
          var isLastQ = curIdx >= items.length - 1;
          document.getElementById('cbt2NextBtn').classList.toggle('hidden', isLastQ);
          document.getElementById('cbt2FinishBtn').classList.toggle('hidden', !isLastQ);

          var area = document.getElementById('cbt2AnswerArea');
          area.innerHTML = '';
          area.style.fontSize = sharedFontPx;

          var allOpts = [
            { key: 'A', alias: it.opsi_alias_a || 'A', text: it.opsi_a || '', image: it.file_a || '' },
            { key: 'B', alias: it.opsi_alias_b || 'B', text: it.opsi_b || '', image: it.file_b || '' },
            { key: 'C', alias: it.opsi_alias_c || 'C', text: it.opsi_c || '', image: it.file_c || '' },
            { key: 'D', alias: it.opsi_alias_d || 'D', text: it.opsi_d || '', image: it.file_d || '' },
            { key: 'E', alias: it.opsi_alias_e || 'E', text: it.opsi_e || '', image: it.file_e || '' }
          ].filter(function (o) {
            return (o.text && String(o.text).trim() !== '') || isSafeImgSrc(o.image);
          });

          var jType = Number(it.jenis_soal || 1);
          var acakOpsiEnabled = activeExam && activeExam.jadwal && Number(activeExam.jadwal.acak_opsi) === 1;
          if (acakOpsiEnabled && (jType === 1 || jType === 2)) {
            var aliasLettersRank = ['A', 'B', 'C', 'D', 'E'];
            allOpts.sort(function (a, b) {
              var ia = aliasLettersRank.indexOf(String(a.alias || '').toUpperCase());
              var ib = aliasLettersRank.indexOf(String(b.alias || '').toUpperCase());
              return (ia >= 0 ? ia : 99) - (ib >= 0 ? ib : 99);
            });
          }
          if (jType === 1) {
            allOpts.forEach(function (o, optIdx) {
              var displayLetter = String.fromCharCode(65 + optIdx);
              var active = String(it.jawaban_siswa || '').toUpperCase() === o.key;
              var lbl = document.createElement('label');
              lbl.className = 'w-full text-left p-3.5 rounded-xl border flex items-start gap-3.5 transition-all duration-150 cursor-pointer ' + (active ? 'bg-gradient-to-r from-indigo-50 via-sky-50 to-indigo-50/70 border-indigo-500 ring-1 ring-indigo-300 text-slate-900 font-medium shadow-xs' : 'bg-white border-slate-200/90 hover:bg-sky-50/50 hover:border-sky-300 text-slate-800');
              var radio = document.createElement('input');
              radio.type = 'radio';
              radio.name = 'cbt2_pg_' + it.id_soal_siswa;
              radio.value = o.key;
              radio.checked = active;
              radio.className = 'sr-only';
              radio.addEventListener('change', function () {
                it.jawaban_siswa = o.key;
                it.jawaban_alias = displayLetter;
                renderQuestion();
                saveAnswer(it);
              });
              var badge = document.createElement('span');
              badge.className = 'min-w-[2rem] min-h-[2rem] w-[1.85em] h-[1.85em] rounded-lg flex items-center justify-center font-mono text-[0.8em] font-bold shrink-0 mt-0.5 transition-all duration-150 ' + (active ? 'bg-gradient-to-br from-indigo-600 to-sky-500 text-white shadow-xs' : 'bg-slate-100 text-slate-600');
              badge.textContent = displayLetter;
              var body = document.createElement('div');
              body.className = 'min-w-0 flex-1 space-y-2';
              if (o.text && String(o.text).trim() !== '') {
                var txt = document.createElement('div');
                txt.className = 'pt-0.5 leading-relaxed break-words overflow-x-auto [&_p]:text-[1em] [&_li]:text-[1em]';
                txt.innerHTML = o.text;
                body.appendChild(txt);
              }
              if (isSafeImgSrc(o.image)) {
                var oImg = document.createElement('img');
                oImg.src = cbt2ResolveImgSrc(o.image);
                oImg.alt = 'Gambar opsi ' + displayLetter;
                oImg.referrerPolicy = 'no-referrer';
                oImg.className = 'max-h-40 max-w-full rounded-xl border border-slate-200 object-contain bg-white';
                body.appendChild(oImg);
              }
              lbl.appendChild(radio);
              lbl.appendChild(badge);
              lbl.appendChild(body);
              area.appendChild(lbl);
            });
          } else if (jType === 2) {
            var selectedArr = [];
            try { selectedArr = JSON.parse(it.jawaban_siswa || '[]'); } catch (e) { selectedArr = []; }
            if (!Array.isArray(selectedArr)) selectedArr = [];
            var hint2 = document.createElement('p');
            hint2.className = 'text-xs font-medium text-indigo-700';
            hint2.textContent = 'Pilih lebih dari satu jawaban yang benar:';
            area.appendChild(hint2);
            allOpts.forEach(function (o, optIdx) {
              var displayLetter = String.fromCharCode(65 + optIdx);
              var checked = selectedArr.indexOf(o.key) >= 0;
              var lbl = document.createElement('label');
              lbl.className = 'w-full p-3.5 rounded-xl border flex items-start gap-3 transition-all duration-150 cursor-pointer ' + (checked ? 'bg-gradient-to-r from-indigo-50 via-sky-50 to-indigo-50/70 border-indigo-500 ring-1 ring-indigo-300 text-slate-900 shadow-xs' : 'bg-white border-slate-200/90 hover:bg-sky-50/50 hover:border-sky-300 text-slate-800');
              var cb = document.createElement('input');
              cb.type = 'checkbox';
              cb.checked = checked;
              cb.className = 'mt-1.5 w-4 h-4 accent-indigo-600 rounded shrink-0';
              cb.addEventListener('change', function () {
                var next = selectedArr.slice();
                if (cb.checked && next.indexOf(o.key) < 0) next.push(o.key);
                if (!cb.checked) next = next.filter(function (x) { return x !== o.key; });
                it.jawaban_siswa = JSON.stringify(next);
                renderQuestion();
                saveAnswer(it);
              });
              var badge2 = document.createElement('span');
              badge2.className = 'min-w-[1.85rem] min-h-[1.85rem] w-[1.75em] h-[1.75em] rounded-lg flex items-center justify-center font-mono text-[0.78em] font-bold shrink-0 mt-0.5 ' + (checked ? 'bg-gradient-to-br from-indigo-600 to-sky-500 text-white' : 'bg-slate-100 text-slate-600');
              badge2.textContent = displayLetter;
              var body = document.createElement('div');
              body.className = 'min-w-0 flex-1 space-y-2';
              if (o.text && String(o.text).trim() !== '') {
                var txt = document.createElement('div');
                txt.className = 'pt-0.5 text-slate-800 leading-relaxed break-words overflow-x-auto [&_p]:text-[1em] [&_li]:text-[1em]';
                txt.innerHTML = o.text;
                body.appendChild(txt);
              }
              if (isSafeImgSrc(o.image)) {
                var oImg2 = document.createElement('img');
                oImg2.src = cbt2ResolveImgSrc(o.image);
                oImg2.alt = 'Gambar opsi ' + o.key;
                oImg2.referrerPolicy = 'no-referrer';
                oImg2.className = 'max-h-40 max-w-full rounded-xl border border-slate-200 object-contain bg-white';
                body.appendChild(oImg2);
              }
              lbl.appendChild(cb);
              lbl.appendChild(badge2);
              lbl.appendChild(body);
              area.appendChild(lbl);
            });
          } else {
            if (allOpts.length > 0) {
              var refGrid = document.createElement('div');
              refGrid.className = 'grid grid-cols-1 sm:grid-cols-2 gap-2.5 pb-2';
              allOpts.forEach(function (o) {
                var card = document.createElement('div');
                card.className = 'p-3 rounded-xl border border-sky-200/80 bg-sky-50/40 flex items-start gap-2.5 text-slate-800';
                var badge = document.createElement('span');
                badge.className = 'w-6 h-6 rounded-md bg-white border border-sky-200 flex items-center justify-center font-mono text-xs font-bold text-indigo-700 shrink-0';
                badge.textContent = o.key;
                var body = document.createElement('div');
                body.className = 'min-w-0 flex-1 space-y-1.5';
                if (o.text && String(o.text).trim() !== '') {
                  var tx = document.createElement('div');
                  tx.className = 'leading-relaxed';
                  tx.innerHTML = o.text;
                  body.appendChild(tx);
                }
                if (isSafeImgSrc(o.image)) {
                  var im = document.createElement('img');
                  im.src = cbt2ResolveImgSrc(o.image);
                  im.alt = 'Gambar opsi ' + o.key;
                  im.referrerPolicy = 'no-referrer';
                  im.className = 'max-h-32 max-w-full rounded-xl border border-slate-200 object-contain bg-white';
                  body.appendChild(im);
                }
                card.appendChild(badge);
                card.appendChild(body);
                refGrid.appendChild(card);
              });
              area.appendChild(refGrid);
            }

            if (jType === 3) {
              var jod = it.jodohkan_data || { jawaban: {} };
              var rawKiri = Array.isArray(jod.kiri) ? jod.kiri : [];
              var rawKanan = Array.isArray(jod.kanan) ? jod.kanan : [];
              var rowsMap = jod.jawaban || {};
              var hasArrays = rawKiri.length > 0 && rawKanan.length > 0;
              var legacyKeys = !hasArrays ? Object.keys(rowsMap) : [];
              var legacyRights = [];
              if (!hasArrays) {
                legacyKeys.forEach(function (rk) {
                  (rowsMap[rk] || []).forEach(function (rv) {
                    if (legacyRights.indexOf(rv) < 0) legacyRights.push(rv);
                  });
                });
              }

              var kiriList = hasArrays ? rawKiri : legacyKeys;
              var kananList = hasArrays ? rawKanan : legacyRights;

              var rawActualMap = {};
              try { rawActualMap = JSON.parse(it.jawaban_siswa || '{}'); } catch (e) { rawActualMap = {}; }
              if (!rawActualMap || typeof rawActualMap !== 'object' || Array.isArray(rawActualMap)) rawActualMap = {};

              if (kiriList.length === 0 || kananList.length === 0) {
                jodohRuntime = null;
                var emptyMsg = document.createElement('div');
                emptyMsg.className = 'text-xs text-slate-500 p-3 rounded-lg border border-slate-200 bg-slate-50';
                emptyMsg.textContent = 'Data pasangan menjodohkan belum tersedia.';
                area.appendChild(emptyMsg);
              } else {
                var initIdxMap = {};
                if (hasArrays) {
                  initIdxMap = rawActualMap;
                } else {
                  legacyKeys.forEach(function (kl, kIdx) {
                    var vals = Array.isArray(rawActualMap[kl]) ? rawActualMap[kl] : [];
                    var mapped = vals.map(function (v) { return String(legacyRights.indexOf(v)); }).filter(function (s) { return s !== '-1'; });
                    if (mapped.length > 0) initIdxMap[String(kIdx)] = mapped;
                  });
                }

                var allowMultiJ = true;
                var JODOH_RIGHT_COLORS = ['#2563eb', '#9333ea', '#0891b2', '#ea580c', '#16a34a', '#be123c', '#ca8a04', '#4338ca'];
                var jodohWrap = document.createElement('div');
                jodohWrap.className = 'space-y-3';

                var headerBar = document.createElement('div');
                headerBar.className = 'flex flex-wrap items-center justify-between gap-2 bg-slate-50/90 border border-slate-200 rounded-xl px-3 py-2';
                var instr = document.createElement('div');
                instr.className = 'text-xs text-slate-700 font-medium inline-flex items-center gap-1.5';
                instr.textContent = 'Tarik garis dari pernyataan kiri ke pasangan kanan (bisa lebih dari satu garis) atau klik titik bergantian. Klik garis untuk memutus.';
                var resetBtn = document.createElement('button');
                resetBtn.type = 'button';
                resetBtn.className = 'px-2.5 py-1 text-[11px] font-semibold bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg cursor-pointer shrink-0';
                resetBtn.textContent = 'Reset Garis';
                headerBar.appendChild(instr);
                headerBar.appendChild(resetBtn);
                jodohWrap.appendChild(headerBar);

                var boardEl = document.createElement('div');
                boardEl.className = 'relative grid grid-cols-2 gap-x-10 sm:gap-x-20 items-start select-none';
                var svgEl = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svgEl.setAttribute('class', 'pointer-events-none absolute inset-0 w-full h-full overflow-visible z-10');
                boardEl.appendChild(svgEl);

                var leftCol = document.createElement('div');
                leftCol.className = 'space-y-2.5 z-20';
                var leftHdr = document.createElement('div');
                leftHdr.className = 'text-[11px] font-bold uppercase tracking-wide text-slate-500 px-1';
                leftHdr.textContent = 'Pernyataan';
                leftCol.appendChild(leftHdr);
                var leftRows = document.createElement('div');
                leftRows.className = 'space-y-2.5';
                leftCol.appendChild(leftRows);

                var rightCol = document.createElement('div');
                rightCol.className = 'space-y-2.5 z-20';
                var rightHdr = document.createElement('div');
                rightHdr.className = 'text-[11px] font-bold uppercase tracking-wide text-slate-500 px-1 text-right';
                rightHdr.textContent = 'Pasangan';
                rightCol.appendChild(rightHdr);
                var rightRows = document.createElement('div');
                rightRows.className = 'space-y-2.5';
                rightCol.appendChild(rightRows);

                boardEl.appendChild(leftCol);
                boardEl.appendChild(rightCol);
                jodohWrap.appendChild(boardEl);

                var pickHint = document.createElement('div');
                pickHint.className = 'hidden text-[11px] font-medium text-teal-800 bg-teal-50 border border-teal-200 rounded-lg px-2.5 py-1.5';
                jodohWrap.appendChild(pickHint);

                area.appendChild(jodohWrap);

                var stateObj = {
                  boardEl: boardEl,
                  svgEl: svgEl,
                  idxMap: initIdxMap,
                  drag: null,
                  activePick: null,
                  connect: function (kIdx, rIdx, isToggleClick) {
                    var kKey = String(kIdx);
                    var rKey = String(rIdx);
                    var prev = Array.isArray(stateObj.idxMap[kKey]) ? stateObj.idxMap[kKey] : [];
                    if (allowMultiJ) {
                      if (isToggleClick && prev.indexOf(rKey) >= 0) {
                        var flt = prev.filter(function (v) { return v !== rKey; });
                        if (flt.length > 0) stateObj.idxMap[kKey] = flt;
                        else delete stateObj.idxMap[kKey];
                      } else if (prev.indexOf(rKey) < 0) {
                        stateObj.idxMap[kKey] = prev.concat([rKey]);
                      }
                    } else {
                      if (isToggleClick && prev.length === 1 && prev[0] === rKey) {
                        delete stateObj.idxMap[kKey];
                      } else {
                        stateObj.idxMap[kKey] = [rKey];
                      }
                    }
                    stateObj.activePick = null;
                    stateObj.commit();
                  },
                  commit: function () {
                    var saveObj = {};
                    if (hasArrays) {
                      saveObj = stateObj.idxMap;
                    } else {
                      Object.keys(stateObj.idxMap).forEach(function (kIdxStr) {
                        var kl = legacyKeys[parseInt(kIdxStr, 10)];
                        if (!kl) return;
                        var vals = (stateObj.idxMap[kIdxStr] || [])
                          .map(function (rIdxStr) { return legacyRights[parseInt(rIdxStr, 10)]; })
                          .filter(function (v) { return typeof v === 'string'; });
                        if (vals.length > 0) saveObj[kl] = vals;
                      });
                    }
                    it.jawaban_siswa = JSON.stringify(saveObj);
                    stateObj.rerender();
                    renderNav();
                    saveAnswer(it);
                  },
                  rerender: function () {
                    leftRows.innerHTML = '';
                    rightRows.innerHTML = '';

                    if (stateObj.activePick) {
                      pickHint.textContent = stateObj.activePick.side === 'left'
                        ? ('Pernyataan #' + (stateObj.activePick.idx + 1) + ' dipilih — klik item pasangan di sisi kanan untuk menarik garis.')
                        : ('Pasangan ' + String.fromCharCode(65 + (stateObj.activePick.idx % 26)) + ' dipilih — klik pernyataan di sisi kiri untuk menarik garis.');
                      pickHint.classList.remove('hidden');
                    } else {
                      pickHint.classList.add('hidden');
                    }

                    var rightColors = {};
                    kiriList.forEach(function (_, kIdx) {
                      var arr = Array.isArray(stateObj.idxMap[String(kIdx)]) ? stateObj.idxMap[String(kIdx)] : [];
                      arr.forEach(function (rStr) {
                        if (!rightColors[rStr]) rightColors[rStr] = JODOH_COLORS[kIdx % JODOH_COLORS.length];
                      });
                    });

                    function startDragDot(ev, side, idx, dotBtn) {
                      if (ev.button !== 0 && ev.pointerType === 'mouse') return;
                      ev.preventDefault();
                      var br = boardEl.getBoundingClientRect();
                      var dr = dotBtn.getBoundingClientRect();
                      stateObj.drag = {
                        fromSide: side,
                        fromIdx: idx,
                        startX: dr.left + dr.width / 2 - br.left,
                        startY: dr.top + dr.height / 2 - br.top,
                        curX: ev.clientX - br.left,
                        curY: ev.clientY - br.top,
                        moved: false
                      };
                    }

                    kiriList.forEach(function (kLabel, kIdx) {
                      var color = JODOH_COLORS[kIdx % JODOH_COLORS.length];
                      var isLinked = Array.isArray(stateObj.idxMap[String(kIdx)]) && stateObj.idxMap[String(kIdx)].length > 0;
                      var isPicked = stateObj.activePick && stateObj.activePick.side === 'left' && stateObj.activePick.idx === kIdx;

                      var card = document.createElement('div');
                      card.setAttribute('data-exam-side', 'left');
                      card.setAttribute('data-exam-idx', String(kIdx));
                      card.style.touchAction = 'none';
                      card.style.borderColor = (isPicked || isLinked) ? color : (color + '66');
                      card.style.backgroundColor = isPicked ? (color + '1f') : (isLinked ? (color + '14') : (color + '0a'));
                      card.className = 'rounded-xl border p-2.5 sm:p-3 shadow-xs flex items-center justify-between gap-2 transition-all ' + (isPicked ? 'ring-2 ring-teal-500/40' : 'hover:shadow-sm');

                      var body = document.createElement('div');
                      body.className = 'min-w-0 flex-1 flex items-center gap-2.5';
                      var badge = document.createElement('span');
                      badge.className = 'inline-flex items-center justify-center w-6 h-6 rounded-md text-[11px] font-mono font-bold text-white shrink-0';
                      badge.style.backgroundColor = color;
                      badge.textContent = String(kIdx + 1);
                      var lbl = document.createElement('div');
                      lbl.className = 'min-w-0 flex-1 font-medium text-slate-900 leading-snug break-words overflow-x-auto [&_p]:inline [&_p]:m-0';
                      lbl.appendChild(cbt2RenderMathTextToFragment(String(kLabel || '')));
                      body.appendChild(badge);
                      body.appendChild(lbl);
                      if (isLinked) {
                        var cutBtn = document.createElement('button');
                        cutBtn.type = 'button';
                        cutBtn.className = 'px-1.5 py-0.5 text-[10px] font-semibold text-rose-600 hover:bg-rose-50 rounded cursor-pointer shrink-0';
                        cutBtn.textContent = 'Putus';
                        cutBtn.addEventListener('pointerdown', function (e) { e.stopPropagation(); });
                        cutBtn.addEventListener('click', function (e) {
                          e.stopPropagation();
                          delete stateObj.idxMap[String(kIdx)];
                          stateObj.commit();
                        });
                        body.appendChild(cutBtn);
                      }

                      var dot = document.createElement('button');
                      dot.type = 'button';
                      dot.setAttribute('data-exam-dot', 'left');
                      dot.setAttribute('data-exam-side', 'left');
                      dot.setAttribute('data-exam-idx', String(kIdx));
                      dot.style.touchAction = 'none';
                      dot.style.borderColor = color;
                      dot.style.backgroundColor = (isLinked || isPicked) ? color : '#ffffff';
                      dot.className = 'w-5 h-5 rounded-full border-2 shrink-0 flex items-center justify-center shadow-xs hover:scale-110 transition-transform cursor-crosshair';
                      var inner = document.createElement('span');
                      inner.className = 'w-2 h-2 rounded-full ' + ((isLinked || isPicked) ? 'bg-white' : 'bg-slate-300');
                      dot.appendChild(inner);

                      dot.addEventListener('pointerdown', function (e) {
                        e.stopPropagation();
                        startDragDot(e, 'left', kIdx, dot);
                      });
                      card.addEventListener('pointerdown', function (e) {
                        startDragDot(e, 'left', kIdx, dot);
                      });

                      card.appendChild(body);
                      card.appendChild(dot);
                      leftRows.appendChild(card);
                    });

                    kananList.forEach(function (rLabel, rIdx) {
                      var matchedColor = rightColors[String(rIdx)] || '';
                      var optColor = JODOH_RIGHT_COLORS[rIdx % JODOH_RIGHT_COLORS.length];
                      var isPicked = stateObj.activePick && stateObj.activePick.side === 'right' && stateObj.activePick.idx === rIdx;

                      var card = document.createElement('div');
                      card.setAttribute('data-exam-side', 'right');
                      card.setAttribute('data-exam-idx', String(rIdx));
                      card.style.touchAction = 'none';
                      card.style.borderColor = isPicked ? optColor : (matchedColor || (optColor + '66'));
                      card.style.backgroundColor = isPicked ? (optColor + '20') : (matchedColor ? (matchedColor + '14') : (optColor + '0d'));
                      card.className = 'rounded-xl border p-2.5 sm:p-3 shadow-xs flex items-center justify-between gap-2 transition-all ' + (isPicked ? 'ring-2 ring-indigo-400/40' : 'hover:shadow-sm');

                      var dot = document.createElement('button');
                      dot.type = 'button';
                      dot.setAttribute('data-exam-dot', 'right');
                      dot.setAttribute('data-exam-side', 'right');
                      dot.setAttribute('data-exam-idx', String(rIdx));
                      dot.style.touchAction = 'none';
                      dot.style.borderColor = matchedColor || optColor;
                      dot.style.backgroundColor = (matchedColor || isPicked) ? (matchedColor || optColor) : '#ffffff';
                      dot.className = 'w-5 h-5 rounded-full border-2 shrink-0 flex items-center justify-center shadow-xs hover:scale-110 transition-transform cursor-crosshair';
                      var inner = document.createElement('span');
                      inner.className = 'w-2 h-2 rounded-full ' + ((matchedColor || isPicked) ? 'bg-white' : 'bg-slate-300');
                      dot.appendChild(inner);

                      var body = document.createElement('div');
                      body.className = 'min-w-0 flex-1 flex items-center gap-2.5';
                      var badge = document.createElement('span');
                      badge.className = 'inline-flex items-center justify-center w-6 h-6 rounded-md text-[11px] font-mono font-bold text-white shadow-xs shrink-0';
                      badge.style.backgroundColor = matchedColor || optColor;
                      badge.textContent = String.fromCharCode(65 + (rIdx % 26));
                      var lbl = document.createElement('div');
                      lbl.className = 'min-w-0 flex-1 font-medium text-slate-900 leading-snug break-words overflow-x-auto [&_p]:inline [&_p]:m-0';
                      lbl.appendChild(cbt2RenderMathTextToFragment(String(rLabel || '')));
                      body.appendChild(badge);
                      body.appendChild(lbl);

                      dot.addEventListener('pointerdown', function (e) {
                        e.stopPropagation();
                        startDragDot(e, 'right', rIdx, dot);
                      });
                      card.addEventListener('pointerdown', function (e) {
                        startDragDot(e, 'right', rIdx, dot);
                      });

                      card.appendChild(dot);
                      card.appendChild(body);
                      rightRows.appendChild(card);
                    });

                    cbt2RenderMathInEl(boardEl);
                    window.requestAnimationFrame(redrawExamJodohSvg);
                  }
                };

                resetBtn.addEventListener('click', function () {
                  stateObj.idxMap = {};
                  stateObj.activePick = null;
                  stateObj.commit();
                });

                jodohRuntime = stateObj;
                stateObj.rerender();
              }
            } else if (jType === 4) {
              var inpLbl = document.createElement('label');
              inpLbl.className = 'block text-xs font-semibold text-indigo-800 mb-2';
              inpLbl.textContent = 'Ketik jawaban singkat Anda di bawah ini:';
              var inp = document.createElement('input');
              inp.type = 'text';
              inp.value = it.jawaban_siswa || '';
              inp.placeholder = 'Tulis jawaban singkat di sini...';
              inp.style.fontSize = sharedFontPx;
              inp.className = 'w-full max-w-md select-text bg-sky-50/40 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-4 py-3 text-slate-900 outline-none transition-all';
              inp.addEventListener('input', function () {
                it.jawaban_siswa = inp.value;
              });
              inp.addEventListener('change', function () {
                renderNav();
                saveAnswer(it);
              });
              area.appendChild(inpLbl);
              area.appendChild(inp);
            } else {
              var taLbl = document.createElement('label');
              taLbl.className = 'block text-xs font-semibold text-indigo-800 mb-2';
              taLbl.textContent = 'Tuliskan langkah penyelesaian dan jawaban uraian Anda:';
              var ta = document.createElement('textarea');
              ta.rows = 6;
              ta.value = it.jawaban_siswa || '';
              ta.placeholder = 'Tuliskan langkah penyelesaian dan jawaban uraian Anda...';
              ta.style.fontSize = sharedFontPx;
              ta.className = 'w-full select-text bg-sky-50/40 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl p-4 text-slate-900 leading-relaxed outline-none transition-all';
              ta.addEventListener('input', function () {
                it.jawaban_siswa = ta.value;
              });
              ta.addEventListener('change', function () {
                renderNav();
                saveAnswer(it);
              });
              area.appendChild(taLbl);
              area.appendChild(ta);
            }
          }

          renderNav();
          cbt2RenderMathInEl(stem);
          cbt2RenderMathInEl(area);
        }

        function closeFinishConfirm() {
          finishModal.classList.add('hidden');
          finishModal.classList.remove('flex');
        }

        function handleExamEnded(info) {
          started = false;
          closeFinishConfirm();
          detachExamLockListeners();
          if (timerHandle) {
            clearInterval(timerHandle);
            timerHandle = null;
          }
          runnerBox.classList.add('hidden');
          confirmBox.classList.add('hidden');
          if (heroWrap) heroWrap.classList.remove('hidden');
          finishedBox.classList.remove('hidden');
          var finConfirmBtn = document.getElementById('cbt2FinishConfirmBtn');
          if (finConfirmBtn) {
            finConfirmBtn.disabled = false;
            finConfirmBtn.textContent = 'Ya, Selesai Ujian';
          }
          try { window.scrollTo(0, 0); } catch (_) {}

          var title = document.getElementById('cbt2FinishTitle');
          var sub = document.getElementById('cbt2FinishSubtitle');
          var scoreWrap = document.getElementById('cbt2FinishScoreWrap');
          var scoreVal = document.getElementById('cbt2FinishScoreVal');
          if (info && info.reason) {
            title.textContent = 'Ujian Berakhir Otomatis';
            sub.textContent = info.reason;
          } else {
            title.textContent = 'Ujian Berhasil Diselesaikan';
            sub.textContent = 'Seluruh jawaban Anda telah tersimpan ke server.';
          }
          var totalScoreVal = info && info.total_nilai !== undefined
            ? info.total_nilai
            : (info && info.nilai && info.nilai.total_nilai !== undefined ? info.nilai.total_nilai : undefined);
          if (activeExam && Number(activeExam.jadwal.hasil_tampil) === 1 && totalScoreVal !== undefined) {
            scoreWrap.classList.remove('hidden');
            scoreVal.textContent = Number(totalScoreVal || 0).toFixed(2);
          }
        }

        function submitFinishExam(reason) {
          if (finishing) return;
          if (!started && !reason) return;
          var flushPromise = Promise.resolve();
          if (Object.keys(loadPendingQueue()).length > 0 && navigator.onLine !== false) {
            flushPromise = flushPendingQueue().catch(function () {});
          }
          finishing = true;
          started = false;
          if (queueFlushHandle) {
            clearInterval(queueFlushHandle);
            queueFlushHandle = null;
          }
          clearBlurTimer();
          clearHiddenDeadlineTimer();
          hideMobilePauseModal();
          clearGuardState();
          return flushPromise.then(function () {
            return apiCall('cbt2_exam_finish', {
              id_siswa: siswaId,
              id_jadwal: jadwalId,
              lama_ujian: formatLama(elapsedSec),
              reason: reason || ''
            });
          }).then(function (data) {
            savePendingQueue({});
            handleExamEnded(data);
          }).catch(function (err) {
            if (!reason) {
              finishing = false;
              started = true;
              if (!queueFlushHandle) {
                queueFlushHandle = setInterval(function () {
                  if (started && !finishing && Object.keys(loadPendingQueue()).length > 0 && navigator.onLine !== false) {
                    flushPendingQueue();
                  }
                }, 8000);
              }
              var finConfirmBtn = document.getElementById('cbt2FinishConfirmBtn');
              if (finConfirmBtn) {
                finConfirmBtn.disabled = false;
                finConfirmBtn.textContent = 'Ya, Selesai Ujian';
              }
              updateSyncStatusBadge();
              throw err;
            }
            handleExamEnded({ reason: reason || '' });
          });
        }

        function requestFinishConfirm() {
          if (!started) return;
          var btnConfirm = document.getElementById('cbt2FinishConfirmBtn');
          if (btnConfirm) {
            btnConfirm.disabled = false;
            btnConfirm.textContent = 'Ya, Selesai Ujian';
          }
          var finErr = document.getElementById('cbt2FinishError');
          if (finErr) {
            finErr.classList.add('hidden');
            finErr.textContent = '';
          }
          var answered = items.filter(isAnswered).length;
          var statsEl = document.getElementById('cbt2FinishConfirmStats');
          if (statsEl) {
            statsEl.textContent = 'Anda telah menjawab ' + answered + ' dari ' + items.length + ' soal. Pastikan semua jawaban sudah terisi sebelum mengakhiri ujian.';
          }
          finishModal.classList.remove('hidden');
          finishModal.classList.add('flex');
        }

        document.getElementById('cbt2PrevBtn').addEventListener('click', function () {
          if (curIdx > 0) {
            curIdx--;
            renderQuestion();
            if (runnerBox) runnerBox.scrollTop = 0;
          }
        });
        document.getElementById('cbt2NextBtn').addEventListener('click', function () {
          if (curIdx < items.length - 1) {
            curIdx++;
            renderQuestion();
            if (runnerBox) runnerBox.scrollTop = 0;
          }
        });
        document.getElementById('cbt2RaguCheck').addEventListener('change', function (e) {
          if (!items.length) return;
          var checked = !!e.target.checked;
          items[curIdx].soal_end = checked ? 1 : 0;
          var raguTopBadge = document.getElementById('cbt2RaguTopBadge');
          if (raguTopBadge) {
            raguTopBadge.classList.toggle('hidden', !checked);
            raguTopBadge.classList.toggle('inline-flex', checked);
          }
          var raguLabel = document.getElementById('cbt2RaguLabel');
          var raguText = document.getElementById('cbt2RaguText');
          if (raguLabel) {
            raguLabel.className = 'min-h-[44px] min-w-[48px] sm:min-w-0 cursor-pointer font-bold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl inline-flex items-center justify-center gap-2 select-none transition-all border shrink-0 ' + (checked ? 'bg-gradient-to-r from-amber-500 to-orange-500 border-amber-600 text-white ring-2 ring-amber-300 shadow-xs' : 'bg-amber-400 hover:bg-amber-500 border-amber-500 text-amber-950 shadow-xs');
            raguLabel.setAttribute('aria-label', checked ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu');
            raguLabel.setAttribute('title', checked ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu');
          }
          if (raguText) {
            raguText.textContent = 'Ragu-ragu';
          }
          renderNav();
          saveAnswer(items[curIdx]);
        });
        function syncFontControls() {
          var resetBtn = document.getElementById('cbt2FontReset');
          var downBtn = document.getElementById('cbt2FontDown');
          var upBtn = document.getElementById('cbt2FontUp');
          if (resetBtn) resetBtn.textContent = Math.round(fontScale * 100) + '%';
          if (downBtn) downBtn.disabled = fontScale <= 0.75;
          if (upBtn) upBtn.disabled = fontScale >= 3.0;
        }
        syncFontControls();
        document.getElementById('cbt2FontDown').addEventListener('click', function () {
          fontScale = Math.max(0.75, Math.round((fontScale - 0.25) * 100) / 100);
          syncFontControls();
          renderQuestion();
        });
        document.getElementById('cbt2FontUp').addEventListener('click', function () {
          fontScale = Math.min(3.0, Math.round((fontScale + 0.25) * 100) / 100);
          syncFontControls();
          renderQuestion();
        });
        var fontResetBtn = document.getElementById('cbt2FontReset');
        if (fontResetBtn) {
          fontResetBtn.addEventListener('click', function () {
            fontScale = 1.0;
            syncFontControls();
            renderQuestion();
          });
        }
        function applyNavPanelState() {
          if (navPanel) {
            navPanel.classList.toggle('hidden', !navVisible);
          }
          if (questionCol) {
            questionCol.className = (navVisible ? 'lg:col-span-8' : 'lg:col-span-12') + ' space-y-4';
          }
        }
        applyNavPanelState();
        var toggleNavBtn = document.getElementById('cbt2ToggleNavBtn');
        if (toggleNavBtn) {
          toggleNavBtn.addEventListener('click', function () {
            navVisible = !navVisible;
            applyNavPanelState();
          });
        }
        var closeNavBtn = document.getElementById('cbt2CloseNavBtn');
        if (closeNavBtn) {
          closeNavBtn.addEventListener('click', function () {
            navVisible = false;
            applyNavPanelState();
          });
        }
        var finishSidebarBtn = document.getElementById('cbt2FinishSidebarBtn');
        if (finishSidebarBtn) {
          finishSidebarBtn.addEventListener('click', requestFinishConfirm);
        }
        document.getElementById('cbt2FinishBtn').addEventListener('click', requestFinishConfirm);
        document.getElementById('cbt2FinishCancelBtn').addEventListener('click', closeFinishConfirm);
        document.getElementById('cbt2FinishConfirmBtn').addEventListener('click', function () {
          var btnConfirm = document.getElementById('cbt2FinishConfirmBtn');
          var finErr = document.getElementById('cbt2FinishError');
          if (finErr) {
            finErr.classList.add('hidden');
            finErr.textContent = '';
          }
          if (btnConfirm) {
            btnConfirm.disabled = true;
            btnConfirm.textContent = 'Menyimpan...';
          }
          var p = submitFinishExam('');
          if (p && typeof p.catch === 'function') {
            p.catch(function (err) {
              if (btnConfirm) {
                btnConfirm.disabled = false;
                btnConfirm.textContent = 'Ya, Selesai Ujian';
              }
              if (finErr) {
                var msg = err && err.message ? err.message : 'Koneksi ke server terputus.';
                finErr.textContent = 'Gagal mengirim hasil ke server: ' + msg + '. Periksa koneksi Anda lalu klik "Ya, Selesai Ujian" lagi.';
                finErr.classList.remove('hidden');
              }
            });
          }
        });
        document.getElementById('cbt2GuardClose').addEventListener('click', function () {
          if (guardBannerTimer) {
            clearTimeout(guardBannerTimer);
            guardBannerTimer = null;
          }
          guardBanner.classList.add('hidden');
          guardBanner.classList.remove('flex');
        });

        function updateTimerBadgeColor(remSec) {
          var wrap = document.getElementById('cbt2TimerWrap');
          if (!wrap) return;
          wrap.className = 'px-3 py-2 rounded-xl flex items-center gap-1.5 sm:gap-2 transition-colors border ' +
            (remSec <= 300
              ? 'bg-rose-50 border-rose-200 text-rose-700'
              : (remSec <= 900
                  ? 'bg-amber-50 border-amber-200 text-amber-800'
                  : 'bg-sky-50 border-sky-200 text-sky-800'));
        }

        function syncWallClock() {
          if (!started || !examEndMs) return;
          remainingSec = Math.max(0, Math.ceil((examEndMs - Date.now()) / 1000));
          elapsedSec = Math.max(0, totalDurationSec - remainingSec);
          var clockEl = document.getElementById('cbt2TimerText');
          if (clockEl) clockEl.textContent = formatClock(remainingSec);
          updateTimerBadgeColor(remainingSec);
          if (remainingSec <= 0) {
            submitFinishExam('Waktu ujian telah habis.');
          }
        }

        btn.addEventListener('click', function () {
          startErr.classList.add('hidden');
          btn.disabled = true;
          var oldText = btn.textContent;
          btn.textContent = 'Memuat Soal Ujian...';
          var tokInput = document.getElementById('cbt2TokenInput');
          var tokenVal = tokInput ? tokInput.value.trim() : '';

          apiCall('cbt2_exam_start', {
            id_siswa: siswaId,
            id_jadwal: jadwalId,
            token: tokenVal
          }).then(function (data) {
            activeExam = data;
            items = Array.isArray(data.items) ? data.items : [];
            if (items.length === 0) {
              throw new Error('Belum ada butir soal aktif di bank soal ujian ini.');
            }
            curIdx = 0;
            started = true;
            finishing = false;
            exitBeaconSent = false;
            navVisible = false;
            applyNavPanelState();
            baselineW = window.innerWidth;
            var totalMins = Number(data.jadwal.durasi_ujian || 60);
            totalDurationSec = Math.max(60, totalMins * 60);
            elapsedSec = 0;
            if (data.durasi && data.durasi.lama_ujian) {
              var parts = String(data.durasi.lama_ujian).split(':').map(Number);
              if (parts.length === 3) {
                elapsedSec = Math.min(totalDurationSec - 1, Math.max(0, (parts[0] * 3600) + (parts[1] * 60) + parts[2]));
              }
            }
            if (typeof data.remaining_sec === 'number' && isFinite(data.remaining_sec)) {
              remainingSec = Math.max(1, Math.floor(data.remaining_sec));
              elapsedSec = Math.max(0, totalDurationSec - remainingSec);
            } else {
              remainingSec = Math.max(1, totalDurationSec - elapsedSec);
            }
            examEndMs = Date.now() + (remainingSec * 1000);
            examArmedAtMs = Date.now() + 900;
            if (heroWrap) heroWrap.classList.add('hidden');
            confirmBox.classList.add('hidden');
            runnerBox.classList.remove('hidden');
            runnerBox.scrollTop = 0;
            try { window.scrollTo(0, 0); } catch (_) {}
            attachExamLockListeners();
            renderQuestion();

            document.getElementById('cbt2TimerText').textContent = formatClock(remainingSec);
            updateTimerBadgeColor(remainingSec);
            if (timerHandle) clearInterval(timerHandle);
            timerHandle = setInterval(syncWallClock, 1000);
            if (queueFlushHandle) clearInterval(queueFlushHandle);
            queueFlushHandle = setInterval(function () {
              if (started && !finishing && Object.keys(loadPendingQueue()).length > 0 && navigator.onLine !== false) {
                flushPendingQueue();
              }
            }, 8000);
            updateSyncStatusBadge();
            flushPendingQueue();
          }).catch(function (err) {
            detachExamLockListeners();
            if (heroWrap) heroWrap.classList.remove('hidden');
            btn.disabled = false;
            btn.textContent = oldText;
            startErr.classList.remove('hidden');
            startErr.textContent = err && err.message ? err.message : 'Gagal memulai ujian.';
          });
        });

        // Notify any already-active exam tab when this runner page is opened in a second tab
        (function broadcastOpenedTab() {
          var pingPayload = {
            type: 'CBT2_TAB_OPENED',
            id_siswa: siswaId,
            id_jadwal: jadwalId,
            pageInstanceId: pageInstanceId,
            tabId: tabId,
            ts: Date.now()
          };
          try { localStorage.setItem(EXAM_TAB_LOCK_KEY, JSON.stringify(pingPayload)); } catch (_) {}
          try {
            if (typeof BroadcastChannel !== 'undefined') {
              var ch = new BroadcastChannel(EXAM_CHANNEL_NAME);
              ch.postMessage(pingPayload);
              ch.close();
            }
          } catch (_) {}
        })();

        var mobileResumeBtn = document.getElementById('cbt2MobileResumeBtn');
        if (mobileResumeBtn) {
          mobileResumeBtn.addEventListener('click', function () {
            resumeFromMobilePause();
          });
        }
        var mobileFinishBtn = document.getElementById('cbt2MobileFinishBtn');
        if (mobileFinishBtn) {
          mobileFinishBtn.addEventListener('click', function () {
            hideMobilePauseModal();
            requestFinishConfirm();
          });
        }

        purgeLegacyCbt2SleepKeys();

        document.addEventListener('visibilitychange', function () {
          if (!started || finishing) return;
          if (Date.now() < examArmedAtMs) return;
          if (!isMobileDevice()) {
            if (document.hidden) {
              triggerForcedExit('Terdeteksi membuka tab baru, berpindah browser/aplikasi, atau keluar dari layar ujian. Ujian dianggap selesai.');
            }
            return;
          }
          if (document.hidden) {
            handleMobileHiddenStart();
          } else {
            evaluateGuardOnReturn();
          }
        });

        function onExamResumeFocus() {
          clearBlurTimer();
          if (!started || finishing) return;
          if (evaluateGuardOnReturn()) return;
          if (!document.hidden) {
            requestCbt2WakeLock();
          }
          syncWallClock();
        }

        window.addEventListener('focus', onExamResumeFocus);
        window.addEventListener('pageshow', onExamResumeFocus);
      })();
    </script>
  <?php else: ?>
    <section class="space-y-3 cbt2-fade-up">
      <?php if (count($liveJadwal) === 0): ?>
        <div class="bg-white border border-dashed border-slate-200 rounded-xl p-4 text-center space-y-2">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-indigo-500 text-white flex items-center justify-center mx-auto shadow-sm">
            <i data-lucide="calendar" class="w-5 h-5"></i>
          </div>
          <div class="font-display text-sm font-bold text-slate-900">Belum Ada Jadwal Ujian Berlangsung</div>
          <p class="text-xs text-slate-500">Belum ada Jadwal Ujian CBT Berlangsung untuk kelas <?= e($cbt2CurrentKelasName) ?> saat ini.</p>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <?php foreach ($liveJadwal as $idx => $j):
            $jid = (int)($j['id_jadwal'] ?? 0);
            $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? [];
            $mapel = $cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? [];
            $jenis = $cbt2JenisMap[(string)($j['id_jenis'] ?? '')] ?? [];
            $dur = $durasiByJadwal[$jid] ?? null;
            $done = $dur !== null && (int)($dur['status'] ?? 0) === 2 && (int)($j['ulang'] ?? 0) === 0;
            $totalQ = $cbt2StudentExamQuestionCount($j, $bank, $dur);
            $stripGrad = $cardGradients[$idx % count($cardGradients)];
            $staggerCls = 'cbt2-stagger-' . min(4, $idx + 1);
          ?>
            <article class="group bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between cbt2-fade-up <?= $staggerCls ?>">
              <div>
                <div class="h-1 w-full bg-gradient-to-r <?= $stripGrad ?>"></div>
                <div class="p-3 sm:p-3.5 space-y-2.5">
                  <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                      <span class="w-11 h-11 rounded-xl bg-gradient-to-br <?= $stripGrad ?> text-white flex items-center justify-center shrink-0 shadow-sm">
                        <i data-lucide="book-open" class="w-5 h-5"></i>
                      </span>
                      <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 tabular-nums">
                          <span class="font-bold text-teal-700"><?= e((string)($jenis['nama_jenis'] ?? 'Ujian')) ?></span>
                          <span aria-hidden="true">·</span>
                          <span class="inline-flex items-center gap-1 font-semibold text-emerald-700">
                            <i data-lucide="calendar-check" class="w-3 h-3"></i>
                            Berlangsung Saat Ini
                          </span>
                        </div>
                        <h3 class="font-display text-base font-bold text-slate-900 mt-0.5 truncate"><?= e((string)($mapel['nama_mapel'] ?? $bank['bank_nama'] ?? 'Mata Pelajaran')) ?></h3>
                        <p class="text-xs text-slate-600 truncate"><?= e((string)($bank['bank_nama'] ?? $bank['bank_kode'] ?? '-')) ?></p>
                      </div>
                    </div>
                    <div class="text-right shrink-0 tabular-nums">
                      <div class="font-mono text-sm font-bold text-teal-700"><?= (int)($j['durasi_ujian'] ?? 60) ?> mnt</div>
                      <div class="text-[11px] text-slate-500"><?= $totalQ ?> Soal</div>
                    </div>
                  </div>

                  <div class="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 tabular-nums">
                    <span class="inline-flex items-center gap-1.5 font-medium">
                      <i data-lucide="clock" class="w-3.5 h-3.5 text-teal-600"></i>
                      <?= e(cbt2FormatDateId((string)($j['tgl_mulai'] ?? ''))) ?> s/d <?= e(cbt2FormatDateId((string)($j['tgl_selesai'] ?? ''))) ?>
                    </span>
                    <span class="inline-flex items-center gap-1 font-semibold text-slate-700">
                      <i data-lucide="key-round" class="w-3.5 h-3.5 text-amber-600"></i>
                      <?= (int)($j['token'] ?? 0) === 1 ? 'Memerlukan Token' : 'Tanpa Token' ?>
                    </span>
                  </div>

                  <?php $cardPengawasText = $cbt2ResolvePengawasNames($j); ?>
                  <div class="px-3 py-2 rounded-xl border flex items-start gap-2 text-xs <?= $cardPengawasText !== '' ? 'bg-indigo-50/75 border-indigo-200/80 text-indigo-950' : 'bg-slate-50 border-slate-200/80 text-slate-500' ?>">
                    <i data-lucide="user-check" class="w-3.5 h-3.5 shrink-0 mt-0.5 <?= $cardPengawasText !== '' ? 'text-indigo-600' : 'text-slate-400' ?>"></i>
                    <div class="min-w-0 leading-relaxed">
                      <span class="font-semibold">Pengawas Ujian:</span>
                      <span><?= $cardPengawasText !== '' ? e($cardPengawasText) : 'Belum diatur' ?></span>
                    </div>
                  </div>
                </div>
              </div>

              <div class="px-3.5 sm:px-4 pb-3.5">
                <?php if ($done): ?>
                  <div class="px-3 py-2 bg-slate-100 border border-slate-200 text-slate-700 text-xs font-semibold rounded-xl text-center space-y-0.5">
                    <div>Ujian Sudah Diselesaikan (<?= e((string)($dur['lama_ujian'] ?? '-')) ?>)</div>
                    <?php if (!empty($dur['auto_finish_reason'])): ?>
                      <div class="text-[11px] text-rose-700"><?= e((string)$dur['auto_finish_reason']) ?></div>
                    <?php endif; ?>
                  </div>
                <?php else: ?>
                  <a href="index.php?menu=ujian-cbt-2-siswa-cbt&jadwal=<?= $jid ?>" class="w-full py-2 bg-gradient-to-r <?= $stripGrad ?> hover:opacity-95 text-white text-xs font-bold rounded-xl shadow-sm flex items-center justify-center gap-1.5 transition-all">
                    <i data-lucide="play" class="w-3.5 h-3.5"></i>
                    <span><?= ($dur !== null && (int)($dur['status'] ?? 0) === 1) ? 'Lanjutkan Ujian' : 'Kerjakan Ujian' ?></span>
                  </a>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
    <script>
      (function () {
        var sid = <?= (int)$idSiswaInt ?>;
        if (!sid) return;
        var tid = '';
        try {
          tid = sessionStorage.getItem('cbt2.tabSessionId') || '';
          if (!tid) {
            tid = 'tab-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
            sessionStorage.setItem('cbt2.tabSessionId', tid);
          }
        } catch (_) {
          tid = 'tab-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
        }
        var payload = {
          type: 'CBT2_TAB_OPENED',
          id_siswa: sid,
          pageInstanceId: 'list-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8),
          tabId: tid,
          ts: Date.now()
        };
        try { localStorage.setItem('cbt2.activeExamLock', JSON.stringify(payload)); } catch (_) {}
        try {
          if (typeof BroadcastChannel !== 'undefined') {
            var ch = new BroadcastChannel('cbt2_exam_channel');
            ch.postMessage(payload);
            ch.close();
          }
        } catch (_) {}
      })();
    </script>
  <?php endif; ?>
</div>
