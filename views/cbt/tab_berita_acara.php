<?php
declare(strict_types=1);

$kelasList = $cbtAdminData['kelas'] ?? [];
$ujianList = $cbtAdminData['ujian'] ?? [];
$mapelList = $cbtAdminData['mapel'] ?? [];
$siswaList = $cbtAdminData['siswa'] ?? [];

$filterCtx = cbtBuildFilterContext($kelasList, $_GET['tingkat'] ?? null, $_GET['kelas'] ?? null);
$activeKelas = (string)$filterCtx['activeKelas'];
$selectedKelasLabel = (string)$filterCtx['selectedKelasLabel'];

$paperSize = (isset($_GET['paper']) && strtoupper(trim((string)$_GET['paper'])) === 'F4') ? 'F4' : 'A4';
$isF4 = $paperSize === 'F4';
$pageDims = $isF4 ? '215mm 330mm' : '210mm 297mm';
$paperDimLabel = $isF4 ? '215 × 330 mm' : '210 × 297 mm';

$reqUjianUrut = isset($_GET['ujian']) ? (int)$_GET['ujian'] : 0;
$uj = $ujianList[0] ?? [];
if ($reqUjianUrut > 0) {
    foreach ($ujianList as $candUj) {
        if ((int)($candUj['Urut'] ?? 0) === $reqUjianUrut) {
            $uj = $candUj;
            break;
        }
    }
}
$activeUjianUrut = (int)($uj['Urut'] ?? 0);

$mapelName = (string)($uj['XKodeMapel'] ?? '-');
foreach ($mapelList as $m) {
    if ((string)($m['XKodeMapel'] ?? '') === (string)($uj['XKodeMapel'] ?? '')) {
        $mapelName = trim((string)($m['XNamaMapel'] ?? '')) ?: $mapelName;
        break;
    }
}

$stuCount = $activeKelas !== ''
    ? count(array_filter($siswaList, static fn(array $s): bool => (string)($s['XKodeKelas'] ?? '') === $activeKelas))
    : 0;

$school = is_array($cbtAdminData['school'] ?? null) ? $cbtAdminData['school'] : [];
$proktorName = (string)($school['XAdmin'] ?? '');
$proktorNip = (string)($school['XNIPAdmin'] ?? '');
$pengawasName = (string)($uj['XPengawas'] ?? ($school['XPengawas'] ?? ''));
$pengawasNip = (string)($uj['XNIPPengawas'] ?? ($school['XNIPPengawas'] ?? ''));

$ctx = $cbtKopCtx;
$academicYear = (string)($ctx['academicYear'] ?? '2026/2027');
$jamMulai = substr((string)($uj['XJamUjian'] ?? ''), 0, 5);
$jamBatas = substr((string)($uj['XBatasMasuk'] ?? ''), 0, 5);
$jamRange = ($jamMulai !== '' ? $jamMulai : '-') . ($jamBatas !== '' ? ' - ' . $jamBatas : '');
$tglMulai = (string)($uj['XTglUjian'] ?? '-');
$tglSelesai = (string)($uj['XTglSelesai'] ?? '');
$defaultNote = 'Pelaksanaan ujian berjalan tertib, aman, dan lancar.';
?>
<style id="cbt1-print-page-style">
  @media print {
    @page { size: <?= $pageDims ?>; margin: 12mm 14mm; }
    html, body {
      background: #ffffff !important;
      margin: 0 !important;
      padding: 0 !important;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    .print-area {
      max-width: none !important;
      margin: 0 !important;
      padding: 0 !important;
      overflow: visible !important;
    }
    .cbt1-print-sheet {
      width: 100% !important;
      min-width: 0 !important;
      max-width: none !important;
      min-height: 0 !important;
      margin: 0 !important;
      padding: 0 !important;
      border: 0 !important;
      border-radius: 0 !important;
      box-shadow: none !important;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
  }
</style>
<div class="space-y-6">
  <!-- Hero Banner: Violet - Indigo - Rose -->
  <div class="no-print relative overflow-hidden rounded-3xl bg-gradient-to-br from-violet-600 via-indigo-600 to-rose-600 cbt-animated-gradient text-white px-6 py-6 md:px-8 md:py-7 shadow-xl shadow-violet-900/15 cbt-fade-up">
    <div aria-hidden="true" class="pointer-events-none absolute -top-20 -right-12 w-72 h-72 rounded-full bg-rose-300/25 blur-3xl cbt-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 left-1/4 w-64 h-64 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb-reverse"></div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>

    <div class="relative flex flex-col items-start gap-5">
      <div class="flex items-start gap-4 min-w-0 max-w-3xl">
        <div class="w-12 h-12 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-inner">
          <i data-lucide="file-check-2" class="w-6 h-6 text-white"></i>
        </div>
        <div class="min-w-0 space-y-1.5">
          <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-violet-100">
            <span>Administrasi Ujian CBT</span>
            <span aria-hidden="true" class="text-white/40">&middot;</span>
            <span class="text-white"><?= e($mapelName) ?></span>
            <span aria-hidden="true" class="text-white/40">&middot;</span>
            <span>Kelas <?= e($selectedKelasLabel) ?></span>
            <span aria-hidden="true" class="text-white/40">&middot;</span>
            <span id="cbtBeritaHeroFormat" class="tabular-nums">Format <?= e($paperSize) ?> (<?= e($paperDimLabel) ?>)</span>
          </div>
          <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight font-display text-white">
            Berita Acara Ujian
          </h2>
          <p class="text-sm text-violet-50/95 leading-relaxed">
            Dokumen resmi pelaksanaan ujian berbasis komputer siap cetak ukuran A4 &amp; F4 lengkap dengan identitas proktor, pengawas ruang, catatan pelaksanaan, dan tanda tangan pengesahan.
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2.5 pt-3 border-t border-white/20 w-full">
        <button type="button" onclick="window.print()" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-bold text-indigo-800 bg-white hover:bg-violet-50 rounded-xl shadow-md shadow-black/10 transition-colors whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="printer" class="w-4 h-4"></i>
          <span id="cbtBeritaPrintBtnLabel">Cetak Berita Acara (<?= e($paperSize) ?>)</span>
        </button>
        <button type="button" id="cbtTogglePetugas" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-white/18 hover:bg-white/28 border border-white/30 backdrop-blur-xs rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
          <span>Setingan Proktor &amp; Pengawas</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Summary KPI Strip -->
  <div class="no-print grid grid-cols-1 sm:grid-cols-3 gap-4 cbt-fade-up cbt-stagger-1">
    <div class="rounded-2xl bg-gradient-to-br from-violet-50 via-indigo-50 to-white border border-violet-200/70 p-4 flex items-center gap-3.5 shadow-xs">
      <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-violet-600 to-indigo-600 text-white flex items-center justify-center shrink-0 shadow-sm">
        <i data-lucide="calendar-days" class="w-5 h-5"></i>
      </div>
      <div class="min-w-0">
        <div class="text-xs font-semibold text-violet-800/90">Mata Pelajaran &amp; Soal</div>
        <div class="text-base font-extrabold text-violet-950 font-display truncate mt-0.5"><?= e($mapelName) ?></div>
        <div class="text-xs text-violet-700/80 font-mono truncate"><?= e((string)($uj['XKodeSoal'] ?? 'Belum ada kode soal')) ?></div>
      </div>
    </div>

    <div class="rounded-2xl bg-gradient-to-br from-amber-50 via-orange-50 to-white border border-amber-200/70 p-4 flex items-center gap-3.5 shadow-xs">
      <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-sm">
        <i data-lucide="key-round" class="w-5 h-5"></i>
      </div>
      <div class="min-w-0">
        <div class="text-xs font-semibold text-amber-800/90">Token &amp; Sesi Ujian</div>
        <div class="text-xl font-extrabold text-amber-950 font-mono tracking-widest mt-0.5 truncate"><?= e((string)($uj['XTokenUjian'] ?? '-')) ?></div>
        <div class="text-xs text-amber-700/80 tabular-nums">Sesi <?= e((string)($uj['XSesi'] ?? 1)) ?> &middot; <?= e($jamRange) ?></div>
      </div>
    </div>

    <div class="rounded-2xl bg-gradient-to-br from-rose-50 via-pink-50 to-white border border-rose-200/70 p-4 flex items-center gap-3.5 shadow-xs">
      <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-rose-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-sm">
        <i data-lucide="users" class="w-5 h-5"></i>
      </div>
      <div>
        <div class="text-xs font-semibold text-rose-800/90">Peserta Terdaftar</div>
        <div class="text-2xl font-extrabold text-rose-950 font-display tabular-nums leading-tight mt-0.5"><?= $stuCount ?></div>
        <div class="text-xs text-rose-700/80">Kelas <?= e($selectedKelasLabel) ?></div>
      </div>
    </div>
  </div>

  <!-- Control Toolbar -->
  <div class="no-print bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 md:p-5 flex flex-wrap items-end gap-4 cbt-fade-up cbt-stagger-2">
    <div class="flex flex-wrap items-center gap-3">
      <?= cbtRenderTingkatKelasControls($filterCtx, 'Tingkat Kelas') ?>
    </div>
    <div class="flex flex-col gap-1 flex-1 min-w-[220px]">
      <label for="cbtBeritaUjianSelect" class="text-xs font-semibold text-slate-600 whitespace-nowrap">Jadwal Ujian</label>
      <select id="cbtBeritaUjianSelect" class="w-full bg-slate-50 border border-slate-200 focus:border-violet-500 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">
        <?php if (count($ujianList) === 0): ?>
          <option value="">Belum ada jadwal ujian</option>
        <?php else: ?>
          <?php foreach ($ujianList as $u):
            $uUrut = (int)($u['Urut'] ?? 0);
          ?>
            <option value="<?= $uUrut ?>"<?= $uUrut === $activeUjianUrut ? ' selected' : '' ?>>
              <?= e((string)($u['XKodeUjian'] ?? '') . ' - ' . (string)($u['XKodeSoal'] ?? '') . ' (' . (string)($u['XTokenUjian'] ?? '') . ')') ?>
            </option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>
    </div>
    <div class="space-y-1">
      <label class="block text-xs font-semibold text-slate-600">Ukuran Kertas</label>
      <div class="inline-flex items-center gap-1 bg-indigo-50 p-1 rounded-xl border border-indigo-200/80">
        <button type="button" data-paper-btn="A4" class="px-3 py-1.5 text-xs font-bold rounded-lg transition-colors cursor-pointer whitespace-nowrap <?= !$isF4 ? 'bg-indigo-600 text-white shadow-xs' : 'text-indigo-700 hover:text-indigo-900 hover:bg-white/80' ?>">A4 (210×297)</button>
        <button type="button" data-paper-btn="F4" class="px-3 py-1.5 text-xs font-bold rounded-lg transition-colors cursor-pointer whitespace-nowrap <?= $isF4 ? 'bg-indigo-600 text-white shadow-xs' : 'text-indigo-700 hover:text-indigo-900 hover:bg-white/80' ?>">F4 (215×330)</button>
      </div>
    </div>
  </div>

  <!-- Expandable Petugas Settings -->
  <form id="cbtPetugasForm" class="hidden no-print bg-white border border-violet-200/80 shadow-sm rounded-3xl p-5 md:p-6 space-y-5 cbt-fade-up">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
      <div>
        <h4 class="text-base font-bold text-slate-900 font-display">Setingan Mandiri Proktor &amp; Pengawas Ruang</h4>
        <p class="text-xs text-slate-500 mt-0.5">Perubahan langsung tampil pada pratinjau dokumen dan tersimpan khusus untuk Berita Acara Ujian.</p>
      </div>
      <button type="submit" id="cbtSavePetugasBtn" class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer shadow-xs">
        <i data-lucide="save" class="w-3.5 h-3.5"></i>
        <span>Simpan Setingan</span>
      </button>
    </div>
    <div class="grid md:grid-cols-3 gap-4">
      <div class="bg-indigo-50/50 rounded-2xl p-4 border border-indigo-200/70 space-y-3">
        <div class="text-xs font-bold text-indigo-800">Data Proktor</div>
        <div>
          <label class="block text-xs font-medium text-slate-600 mb-1">Nama Proktor</label>
          <input id="cbtProktorName" type="text" value="<?= e($proktorName) ?>" placeholder="Masukkan nama proktor" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm outline-none">
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-600 mb-1">NIP Proktor</label>
          <input id="cbtProktorNip" type="text" value="<?= e($proktorNip) ?>" placeholder="Masukkan NIP proktor (atau -)" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm tabular-nums outline-none">
        </div>
      </div>
      <div class="bg-violet-50/50 rounded-2xl p-4 border border-violet-200/70 space-y-3">
        <div class="text-xs font-bold text-violet-800">Data Pengawas Ruang</div>
        <div>
          <label class="block text-xs font-medium text-slate-600 mb-1">Nama Pengawas Ruang</label>
          <input id="cbtPengawasName" type="text" value="<?= e($pengawasName) ?>" placeholder="Masukkan nama pengawas ruang" class="w-full bg-white border border-slate-200 focus:border-violet-500 focus:ring-2 focus:ring-violet-100 rounded-xl px-3 py-2 text-sm outline-none">
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-600 mb-1">NIP Pengawas Ruang</label>
          <input id="cbtPengawasNip" type="text" value="<?= e($pengawasNip) ?>" placeholder="Masukkan NIP pengawas (atau -)" class="w-full bg-white border border-slate-200 focus:border-violet-500 focus:ring-2 focus:ring-violet-100 rounded-xl px-3 py-2 text-sm tabular-nums outline-none">
        </div>
      </div>
      <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/80 space-y-3">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-bold text-slate-700">Kepala Sekolah</span>
          <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700">
            <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
          </span>
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-500 mb-1">Nama Kepala Sekolah</label>
          <input type="text" value="<?= e((string)($ctx['principalName'] ?? '-')) ?>" readonly disabled class="w-full bg-white/70 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-600 cursor-not-allowed">
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-500 mb-1">NIP Kepala Sekolah</label>
          <input type="text" value="<?= e((string)($ctx['principalNip'] ?? '-')) ?>" readonly disabled class="w-full bg-white/70 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-600 tabular-nums cursor-not-allowed">
        </div>
        <p class="text-[11px] text-slate-500 leading-snug">Otomatis mengikuti data aplikasi (Cetak Rapor STS).</p>
      </div>
    </div>
    <div id="cbtPetugasMsg" class="text-xs font-semibold"></div>
  </form>

  <!-- Official Printable Document Paper Canvas -->
  <div class="print-area overflow-x-auto pb-2 print:pb-0 space-y-2 print:space-y-0">
    <div class="no-print text-xs text-slate-500 max-w-[215mm] mx-auto px-1 flex items-center justify-between">
      <span id="cbtBeritaPreviewCaption">Pratinjau Berita Acara &middot; Format <strong class="text-violet-700"><?= e($paperSize) ?></strong> (<?= e($paperDimLabel) ?>)</span>
      <span class="tabular-nums"><?= $stuCount ?> peserta</span>
    </div>
    <div id="cbtBeritaSheet" class="cbt1-print-sheet bg-white rounded-xl border border-slate-200/90 shadow-sm mx-auto <?= $isF4 ? 'w-[215mm] min-w-[215mm] max-w-[215mm] min-h-[330mm] p-[14mm_15mm] space-y-6' : 'w-[210mm] min-w-[210mm] max-w-[210mm] min-h-[297mm] p-[12mm_14mm] space-y-4' ?>">
      <?= cbtRenderFullKop($ctx) ?>

      <div class="text-center space-y-1">
        <h3 class="font-extrabold text-base sm:text-lg text-slate-900 font-display tracking-tight uppercase">Berita Acara Pelaksanaan Ujian CBT</h3>
        <p class="text-xs sm:text-sm text-slate-600 tabular-nums">Tahun Pelajaran <?= e($academicYear) ?></p>
      </div>

      <p class="text-xs sm:text-[13.5px] text-slate-700 leading-6 text-justify">
        Pada hari ini tanggal <strong class="text-slate-900"><?= e($tglMulai) ?></strong><?php if ($tglSelesai !== '' && $tglSelesai !== $tglMulai): ?> s/d <strong class="text-slate-900"><?= e($tglSelesai) ?></strong><?php endif; ?>, bertempat di <strong class="text-slate-900"><?= e((string)($ctx['schoolName'] ?? '')) ?></strong> (<?= e((string)($ctx['schoolCity'] ?? 'Tulungagung')) ?>), telah diselenggarakan Ujian Berbasis Komputer (CBT) untuk mata pelajaran <strong class="text-slate-900"><?= e($mapelName) ?></strong> kelas <strong class="text-slate-900"><?= e($selectedKelasLabel) ?></strong> (Kode Soal: <span class="font-mono font-semibold text-slate-900"><?= e((string)($uj['XKodeSoal'] ?? '-')) ?></span>) pada pukul <strong class="text-slate-900 tabular-nums"><?= e($jamRange) ?></strong> dengan alokasi waktu <strong class="text-slate-900 tabular-nums"><?= e((string)($uj['XLamaUjian'] ?? '-')) ?></strong>.
      </p>

      <dl class="grid grid-cols-2 gap-x-6 gap-y-0 rounded-xl bg-gradient-to-br from-violet-50/60 via-slate-50/70 to-indigo-50/50 print:bg-white border border-violet-200/60 print:border-slate-500 px-5 py-1 text-xs sm:text-[13px]">
        <div class="py-2.5 border-b border-slate-200/70 flex flex-col gap-0.5">
          <dt class="text-[11px] font-medium text-slate-500">Nama Sekolah</dt>
          <dd class="text-slate-900 font-bold"><?= e((string)($ctx['schoolName'] ?? '')) ?></dd>
        </div>
        <div class="py-2.5 border-b border-slate-200/70 flex flex-col gap-0.5">
          <dt class="text-[11px] font-medium text-slate-500">NPSN / NSS</dt>
          <dd class="text-slate-800 font-medium tabular-nums"><?= e((string)($ctx['npsnLabel'] ?? '-')) ?></dd>
        </div>
        <div class="py-2.5 border-b border-slate-200/70 flex flex-col gap-0.5">
          <dt class="text-[11px] font-medium text-slate-500">Alamat Sekolah</dt>
          <dd class="text-slate-800"><?= e((string)($ctx['schoolAddress'] ?? '') ?: '-') ?></dd>
        </div>
        <div class="py-2.5 border-b border-slate-200/70 flex flex-col gap-0.5">
          <dt class="text-[11px] font-medium text-slate-500">Token Ujian</dt>
          <dd class="font-mono font-extrabold text-amber-800 print:text-slate-900 tracking-widest"><?= e((string)($uj['XTokenUjian'] ?? '-')) ?></dd>
        </div>
        <div class="py-2.5 flex flex-col gap-0.5">
          <dt class="text-[11px] font-medium text-slate-500">Sesi / Kelas</dt>
          <dd class="text-slate-800 font-medium tabular-nums">Sesi <?= e((string)($uj['XSesi'] ?? 1)) ?> &middot; <?= e($selectedKelasLabel) ?></dd>
        </div>
        <div class="py-2.5 flex flex-col gap-0.5">
          <dt class="text-[11px] font-medium text-slate-500">Peserta Terdaftar</dt>
          <dd class="text-slate-900 font-bold tabular-nums"><?= $stuCount ?> peserta</dd>
        </div>
      </dl>

      <div class="space-y-1.5">
        <label for="cbtCatatanBerita" class="block text-xs font-bold text-slate-700">Catatan Selama Pelaksanaan Ujian</label>
        <textarea id="cbtCatatanBerita" rows="<?= $isF4 ? 4 : 3 ?>" class="print:hidden w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-violet-500 focus:ring-2 focus:ring-violet-100 rounded-xl p-3 text-sm text-slate-800 outline-none transition-all"><?= e($defaultNote) ?></textarea>
        <div id="cbtCatatanPrint" class="hidden print:block border border-slate-500 p-3 text-xs sm:text-[13px] text-slate-900 whitespace-pre-wrap <?= $isF4 ? 'min-h-[38mm]' : 'min-h-[24mm]' ?>"><?= e($defaultNote) ?></div>
        <div id="cbtCatatanF4Line" class="hidden <?= $isF4 ? 'print:block' : '' ?> border-b border-dotted border-slate-400 h-5 -mt-6 mx-3"></div>
      </div>

      <div id="cbtBeritaSigWrap" class="<?= $isF4 ? 'pt-10 space-y-12' : 'pt-6 space-y-8' ?> text-center text-xs sm:text-[13px] text-slate-600 break-inside-avoid">
        <div class="grid grid-cols-2 gap-8">
          <div>
            <div>Proktor</div>
            <div data-berita-sig-space class="<?= $isF4 ? 'h-16' : 'h-14' ?>"></div>
            <div id="cbtPreviewProktorName" class="font-bold text-slate-900 underline"><?= e(trim($proktorName) !== '' ? trim($proktorName) : '( ................................ )') ?></div>
            <div id="cbtPreviewProktorNip" class="tabular-nums text-xs mt-0.5">NIP. <?= e(trim($proktorNip) !== '' ? trim($proktorNip) : '-') ?></div>
          </div>
          <div>
            <div>Pengawas Ruang</div>
            <div data-berita-sig-space class="<?= $isF4 ? 'h-16' : 'h-14' ?>"></div>
            <div id="cbtPreviewPengawasName" class="font-bold text-slate-900 underline"><?= e(trim($pengawasName) !== '' ? trim($pengawasName) : '( ................................ )') ?></div>
            <div id="cbtPreviewPengawasNip" class="tabular-nums text-xs mt-0.5">NIP. <?= e(trim($pengawasNip) !== '' ? trim($pengawasNip) : '-') ?></div>
          </div>
        </div>
        <?php
          $schoolStampUrl = trim((string)($ctx['schoolStampUrl'] ?? ''));
          $principalSignatureUrl = trim((string)($ctx['principalSignatureUrl'] ?? ''));
          $stampSize = (float)($ctx['schoolStampSize'] ?? 24);
          $stampX = (float)($ctx['schoolStampOffsetX'] ?? 0);
          $stampY = (float)($ctx['schoolStampOffsetY'] ?? 0);
          $stampOpacity = round(((int)($ctx['schoolStampOpacity'] ?? 85)) / 100, 2);
          $isStampFront = (($ctx['schoolStampLayer'] ?? 'front') !== 'back');
          $sigSize = (float)($ctx['principalSignatureSize'] ?? 16);
          $sigX = (float)($ctx['principalSignatureOffsetX'] ?? 0);
          $sigY = (float)($ctx['principalSignatureOffsetY'] ?? 0);
        ?>
        <div class="flex justify-center">
          <div class="min-w-[240px]">
            <div>Mengetahui,</div>
            <div>Kepala Sekolah</div>
            <div data-berita-sig-space class="relative w-full flex items-center justify-center <?= $isF4 ? 'h-16' : 'h-14' ?>">
              <?php if ($principalSignatureUrl !== ''): ?>
                <img src="<?= e($principalSignatureUrl) ?>" alt="Tanda Tangan Kepala Sekolah" class="pointer-events-none select-none relative <?= $isStampFront ? 'z-0' : 'z-20' ?> object-contain mix-blend-multiply" style="max-height: <?= e((string)$sigSize) ?>mm; max-width: <?= e((string)round($sigSize * 2.375, 1)) ?>mm; transform: translate(<?= e((string)$sigX) ?>mm, <?= e((string)$sigY) ?>mm);" referrerpolicy="no-referrer">
              <?php endif; ?>
              <?php if ($schoolStampUrl !== ''): ?>
                <img src="<?= e($schoolStampUrl) ?>" alt="Stempel Sekolah" class="pointer-events-none select-none absolute <?= $isStampFront ? 'z-20 mix-blend-normal' : 'z-0 mix-blend-multiply' ?> object-contain" style="left: calc(2mm + <?= e((string)$stampX) ?>mm); top: calc(50% + <?= e((string)$stampY) ?>mm); transform: translateY(-50%); width: <?= e((string)$stampSize) ?>mm; height: <?= e((string)$stampSize) ?>mm; opacity: <?= e((string)$stampOpacity) ?>;" referrerpolicy="no-referrer">
              <?php endif; ?>
            </div>
            <div class="font-bold text-slate-900 underline relative <?= $isStampFront ? 'z-0' : 'z-20' ?>"><?= e((string)($ctx['principalName'] ?? '-')) ?></div>
            <div class="tabular-nums text-xs mt-0.5 relative <?= $isStampFront ? 'z-0' : 'z-20' ?>">NIP. <?= e((string)($ctx['principalNip'] ?? '-')) ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  const C = window.CBT_APP;
  const activeUjianUrut = <?= json_encode($activeUjianUrut > 0 ? $activeUjianUrut : null) ?>;
  C.bindTingkatKelasNav();

  const storageKey = 'sksd_cbt1_paper_size';
  const styleEl = document.getElementById('cbt1-print-page-style');
  const sheetEl = document.getElementById('cbtBeritaSheet');
  const sigWrapEl = document.getElementById('cbtBeritaSigWrap');
  const sigSpaces = Array.from(document.querySelectorAll('[data-berita-sig-space]'));
  const heroFormatEl = document.getElementById('cbtBeritaHeroFormat');
  const printBtnLabelEl = document.getElementById('cbtBeritaPrintBtnLabel');
  const previewCaptionEl = document.getElementById('cbtBeritaPreviewCaption');
  const catEl = document.getElementById('cbtCatatanBerita');
  const catPrintEl = document.getElementById('cbtCatatanPrint');
  const catF4Line = document.getElementById('cbtCatatanF4Line');
  const paperBtns = Array.from(document.querySelectorAll('[data-paper-btn]'));

  let currentPaper = <?= json_encode($paperSize) ?>;
  try {
    const urlPaper = new URL(window.location.href).searchParams.get('paper');
    if (!urlPaper) {
      const saved = localStorage.getItem(storageKey);
      if (saved === 'F4' || saved === 'A4') currentPaper = saved;
    }
  } catch (_) {}

  function applyPaper() {
    const isF4 = currentPaper === 'F4';
    const dimLabel = isF4 ? '215 × 330 mm' : '210 × 297 mm';
    const pageDims = isF4 ? '215mm 330mm' : '210mm 297mm';

    paperBtns.forEach(function (btn) {
      const active = btn.getAttribute('data-paper-btn') === currentPaper;
      btn.classList.toggle('bg-indigo-600', active);
      btn.classList.toggle('text-white', active);
      btn.classList.toggle('shadow-xs', active);
      btn.classList.toggle('text-indigo-700', !active);
      btn.classList.toggle('hover:text-indigo-900', !active);
      btn.classList.toggle('hover:bg-white/80', !active);
    });

    if (styleEl) {
      styleEl.textContent = '@media print {' +
        '@page { size: ' + pageDims + '; margin: 12mm 14mm; }' +
        'html, body { background: #ffffff !important; margin: 0 !important; padding: 0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }' +
        '.print-area { max-width: none !important; margin: 0 !important; padding: 0 !important; overflow: visible !important; }' +
        '.cbt1-print-sheet { width: 100% !important; min-width: 0 !important; max-width: none !important; min-height: 0 !important; margin: 0 !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; box-shadow: none !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }' +
        '}';
    }
    if (heroFormatEl) heroFormatEl.textContent = 'Format ' + currentPaper + ' (' + dimLabel + ')';
    if (printBtnLabelEl) printBtnLabelEl.textContent = 'Cetak Berita Acara (' + currentPaper + ')';
    if (previewCaptionEl) previewCaptionEl.innerHTML = 'Pratinjau Berita Acara &middot; Format <strong class="text-violet-700">' + currentPaper + '</strong> (' + dimLabel + ')';

    if (sheetEl) {
      sheetEl.className = 'cbt1-print-sheet bg-white rounded-xl border border-slate-200/90 shadow-sm mx-auto ' +
        (isF4 ? 'w-[215mm] min-w-[215mm] max-w-[215mm] min-h-[330mm] p-[14mm_15mm] space-y-6' : 'w-[210mm] min-w-[210mm] max-w-[210mm] min-h-[297mm] p-[12mm_14mm] space-y-4');
    }
    if (catEl) catEl.rows = isF4 ? 4 : 3;
    if (catPrintEl) {
      catPrintEl.classList.toggle('min-h-[38mm]', isF4);
      catPrintEl.classList.toggle('min-h-[24mm]', !isF4);
    }
    if (catF4Line) {
      catF4Line.classList.toggle('print:block', isF4);
    }
    if (sigWrapEl) {
      sigWrapEl.classList.toggle('pt-10', isF4);
      sigWrapEl.classList.toggle('space-y-12', isF4);
      sigWrapEl.classList.toggle('pt-6', !isF4);
      sigWrapEl.classList.toggle('space-y-8', !isF4);
    }
    sigSpaces.forEach(function (el) {
      el.classList.toggle('h-16', isF4);
      el.classList.toggle('h-14', !isF4);
    });
  }

  paperBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const next = btn.getAttribute('data-paper-btn') === 'F4' ? 'F4' : 'A4';
      currentPaper = next;
      try { localStorage.setItem(storageKey, next); } catch (_) {}
      try {
        const url = new URL(window.location.href);
        url.searchParams.set('paper', next);
        window.history.replaceState({}, '', url.toString());
      } catch (_) {}
      applyPaper();
    });
  });
  applyPaper();

  const beritaUjSel = document.getElementById('cbtBeritaUjianSelect');
  if (beritaUjSel) {
    beritaUjSel.onchange = function () {
      const url = new URL(window.location.href);
      if (beritaUjSel.value) url.searchParams.set('ujian', beritaUjSel.value);
      else url.searchParams.delete('ujian');
      window.location.href = url.toString();
    };
  }

  const noteKey = 'sksd_cbt_berita_catatan_' + String(activeUjianUrut || 'default');
  if (catEl) {
    try {
      const savedNote = sessionStorage.getItem(noteKey);
      if (savedNote !== null) catEl.value = savedNote;
    } catch (_) {}
    const syncNote = function () {
      if (catPrintEl) catPrintEl.textContent = catEl.value || '-';
    };
    syncNote();
    catEl.oninput = function () {
      syncNote();
      try { sessionStorage.setItem(noteKey, catEl.value); } catch (_) {}
    };
  }

  const form = document.getElementById('cbtPetugasForm');
  const toggleBtn = document.getElementById('cbtTogglePetugas');
  const pNameEl = document.getElementById('cbtProktorName');
  const pNipEl = document.getElementById('cbtProktorNip');
  const gNameEl = document.getElementById('cbtPengawasName');
  const gNipEl = document.getElementById('cbtPengawasNip');
  const msgEl = document.getElementById('cbtPetugasMsg');

  function syncPreview() {
    const pvP = document.getElementById('cbtPreviewProktorName');
    const pvPN = document.getElementById('cbtPreviewProktorNip');
    const pvG = document.getElementById('cbtPreviewPengawasName');
    const pvGN = document.getElementById('cbtPreviewPengawasNip');
    if (pvP && pNameEl) pvP.textContent = (pNameEl.value || '').trim() || '( ................................ )';
    if (pvPN && pNipEl) pvPN.textContent = 'NIP. ' + ((pNipEl.value || '').trim() || '-');
    if (pvG && gNameEl) pvG.textContent = (gNameEl.value || '').trim() || '( ................................ )';
    if (pvGN && gNipEl) pvGN.textContent = 'NIP. ' + ((gNipEl.value || '').trim() || '-');
    if (msgEl) msgEl.textContent = '';
  }
  [pNameEl, pNipEl, gNameEl, gNipEl].forEach(function (el) {
    if (el) el.oninput = syncPreview;
  });

  if (toggleBtn && form) {
    toggleBtn.onclick = function () {
      const hidden = form.classList.toggle('hidden');
      const labelSpan = toggleBtn.querySelector('span');
      if (labelSpan) labelSpan.textContent = hidden ? 'Setingan Proktor & Pengawas' : 'Tutup Setingan Petugas';
    };
  }

  if (form) {
    form.onsubmit = async function (e) {
      e.preventDefault();
      const saveBtn = document.getElementById('cbtSavePetugasBtn');
      const saveSpan = saveBtn ? saveBtn.querySelector('span') : null;
      if (saveBtn) saveBtn.disabled = true;
      if (saveSpan) saveSpan.textContent = 'Menyimpan...';
      try {
        await C.cbtApi('save_berita_acara_petugas', {
          method: 'POST',
          body: JSON.stringify({
            proktorName: pNameEl ? pNameEl.value.trim() : '',
            proktorNip: pNipEl ? pNipEl.value.trim() : '',
            pengawasName: gNameEl ? gNameEl.value.trim() : '',
            pengawasNip: gNipEl ? gNipEl.value.trim() : '',
            ujianUrut: activeUjianUrut
          })
        });
        if (msgEl) {
          msgEl.className = 'text-xs font-semibold text-emerald-700';
          msgEl.textContent = 'Data Proktor & Pengawas Ruang berhasil disimpan.';
        }
        C.cbtFlash('Data Proktor & Pengawas Ruang berhasil disimpan.');
      } catch (err) {
        const msg = (err && err.message) ? err.message : 'Gagal menyimpan setingan.';
        if (msgEl) {
          msgEl.className = 'text-xs font-semibold text-rose-600';
          msgEl.textContent = msg;
        }
        C.cbtFlash(msg, 'error');
      } finally {
        if (saveBtn) saveBtn.disabled = false;
        if (saveSpan) saveSpan.textContent = 'Simpan Setingan';
      }
    };
  }
})();
</script>
