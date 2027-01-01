<?php
declare(strict_types=1);

$kelasList = $cbtAdminData['kelas'] ?? [];
$siswaAll = $cbtAdminData['siswa'] ?? [];
$filterCtx = cbtBuildFilterContext($kelasList, $_GET['tingkat'] ?? null, $_GET['kelas'] ?? null);
$activeKelas = (string)$filterCtx['activeKelas'];
$selectedKelasLabel = (string)$filterCtx['selectedKelasLabel'];

$paperSize = (isset($_GET['paper']) && strtoupper(trim((string)$_GET['paper'])) === 'F4') ? 'F4' : 'A4';
$isF4 = $paperSize === 'F4';
$pageDims = $isF4 ? '215mm 330mm' : '210mm 297mm';
$paperDimLabel = $isF4 ? '215 × 330 mm' : '210 × 297 mm';
$cardsPerSheet = $isF4 ? 8 : 6;
$cardGap = $isF4 ? '3.5mm' : '4mm';

$filteredSiswa = $activeKelas !== ''
    ? array_values(array_filter($siswaAll, static fn(array $sw): bool => (string)($sw['XKodeKelas'] ?? '') === $activeKelas))
    : [];

$maleCount = 0;
$femaleCount = 0;
foreach ($filteredSiswa as $sw) {
    $g = strtoupper(trim((string)($sw['XJenisKelamin'] ?? '')));
    if ($g === 'P' || $g === 'PEREMPUAN') $femaleCount++;
    elseif ($g === 'L' || $g === 'LAKI-LAKI') $maleCount++;
}

$kartuChunks = array_chunk($filteredSiswa, $cardsPerSheet);
$sheetCount = count($kartuChunks);

$ctx = $cbtKopCtx;
$kop = is_array($ctx['kop'] ?? null) ? $ctx['kop'] : [];
$line1Text = trim((string)($kop['line1']['text'] ?? ''));
$line2Text = trim((string)($kop['line2']['text'] ?? '')) ?: 'DINAS PENDIDIKAN';
$academicYear = (string)($ctx['academicYear'] ?? '2026/2027');
?>
<style id="cbt1-print-page-style">
  @media print {
    @page { size: <?= $pageDims ?>; margin: 8mm 8mm; }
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
    .cbt1-kartu-sheet-break {
      page-break-after: always;
      break-after: page;
    }
    .cbt1-kartu-sheet-break:last-child {
      page-break-after: auto;
      break-after: auto;
    }
    .cbt1-kartu-grid {
      gap: <?= $cardGap ?> !important;
    }
  }
</style>
<div class="space-y-6">
  <!-- Hero Banner: Royal Blue - Indigo - Cyan -->
  <div class="no-print relative overflow-hidden rounded-3xl bg-gradient-to-br from-blue-600 via-indigo-600 to-cyan-600 cbt-animated-gradient text-white px-6 py-6 md:px-8 md:py-7 shadow-xl shadow-indigo-900/15 cbt-fade-up">
    <div aria-hidden="true" class="pointer-events-none absolute -top-20 -right-16 w-72 h-72 rounded-full bg-cyan-300/25 blur-3xl cbt-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 left-1/4 w-64 h-64 rounded-full bg-sky-300/20 blur-3xl cbt-float-orb-reverse"></div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>

    <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
      <div class="flex items-start gap-4 min-w-0 max-w-2xl">
        <div class="w-12 h-12 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-inner">
          <i data-lucide="credit-card" class="w-6 h-6 text-white"></i>
        </div>
        <div class="min-w-0 space-y-1.5">
          <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-blue-100">
            <span>Administrasi Ujian CBT</span>
            <span aria-hidden="true" class="text-white/40">&middot;</span>
            <span class="tabular-nums text-white"><?= count($filteredSiswa) ?> kartu</span>
            <span aria-hidden="true" class="text-white/40">&middot;</span>
            <span>Kelas <?= e($selectedKelasLabel) ?></span>
            <span aria-hidden="true" class="text-white/40">&middot;</span>
            <span id="cbtKartuHeroFormat" class="tabular-nums">Format <?= e($paperSize) ?> (<?= $cardsPerSheet ?>/lembar)</span>
          </div>
          <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight font-display text-white">
            Cetak Kartu Ujian
          </h2>
          <p class="text-sm text-blue-50/95 leading-relaxed">
            Pratinjau dan cetak kartu login peserta ujian tersusun rapi dalam format A4 (6 kartu/lembar) dan F4 (8 kartu/lembar).
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <button type="button" onclick="window.print()" <?= count($filteredSiswa) === 0 ? 'disabled' : '' ?> class="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-bold text-indigo-800 bg-white hover:bg-blue-50 rounded-xl shadow-md shadow-black/10 transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-50">
          <i data-lucide="printer" class="w-4 h-4"></i>
          <span id="cbtKartuPrintBtnLabel">Cetak Kartu Ujian (<?= e($paperSize) ?>)</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Summary KPI Strip -->
  <div class="no-print grid grid-cols-1 sm:grid-cols-3 gap-4 cbt-fade-up cbt-stagger-1">
    <div class="rounded-2xl bg-gradient-to-br from-blue-50 via-indigo-50 to-white border border-indigo-200/70 p-4 flex items-center gap-3.5 shadow-xs">
      <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white flex items-center justify-center shrink-0 shadow-sm">
        <i data-lucide="credit-card" class="w-5 h-5"></i>
      </div>
      <div>
        <div class="text-xs font-semibold text-indigo-700/90">Total Kartu Siap Cetak</div>
        <div id="cbtKartuVisibleCount" class="text-2xl font-extrabold text-indigo-950 font-display tabular-nums leading-tight mt-0.5"><?= count($filteredSiswa) ?></div>
        <div id="cbtKartuSheetSummary" class="text-[11px] text-indigo-700/75 tabular-nums"><?= $sheetCount ?> lembar <?= e($paperSize) ?> &middot; <?= $cardsPerSheet ?> kartu/lembar</div>
      </div>
    </div>
    <div class="rounded-2xl bg-gradient-to-br from-sky-50 via-cyan-50 to-white border border-cyan-200/70 p-4 flex items-center gap-3.5 shadow-xs">
      <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-sky-500 to-cyan-600 text-white flex items-center justify-center shrink-0 shadow-sm">
        <i data-lucide="users" class="w-5 h-5"></i>
      </div>
      <div>
        <div class="text-xs font-semibold text-cyan-800/90">Peserta Laki-laki</div>
        <div class="text-2xl font-extrabold text-cyan-950 font-display tabular-nums leading-tight mt-0.5"><?= $maleCount ?></div>
      </div>
    </div>
    <div class="rounded-2xl bg-gradient-to-br from-rose-50 via-pink-50 to-white border border-rose-200/70 p-4 flex items-center gap-3.5 shadow-xs">
      <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-rose-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-sm">
        <i data-lucide="users" class="w-5 h-5"></i>
      </div>
      <div>
        <div class="text-xs font-semibold text-rose-800/90">Peserta Perempuan</div>
        <div class="text-2xl font-extrabold text-rose-950 font-display tabular-nums leading-tight mt-0.5"><?= $femaleCount ?></div>
      </div>
    </div>
  </div>

  <!-- Control Toolbar -->
  <div class="no-print bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 md:p-5 flex flex-wrap items-end justify-between gap-4 cbt-fade-up cbt-stagger-2">
    <div class="flex flex-wrap items-end gap-4">
      <?= cbtRenderTingkatKelasControls($filterCtx, 'Tingkat Kelas') ?>
      <div class="space-y-1">
        <label class="block text-xs font-semibold text-slate-600">Ukuran Kertas</label>
        <div class="inline-flex items-center gap-1 bg-indigo-50 p-1 rounded-xl border border-indigo-200/80">
          <button type="button" data-paper-btn="A4" class="px-3 py-1.5 text-xs font-bold rounded-lg transition-colors cursor-pointer whitespace-nowrap <?= !$isF4 ? 'bg-indigo-600 text-white shadow-xs' : 'text-indigo-700 hover:text-indigo-900 hover:bg-white/80' ?>">A4 (210×297)</button>
          <button type="button" data-paper-btn="F4" class="px-3 py-1.5 text-xs font-bold rounded-lg transition-colors cursor-pointer whitespace-nowrap <?= $isF4 ? 'bg-indigo-600 text-white shadow-xs' : 'text-indigo-700 hover:text-indigo-900 hover:bg-white/80' ?>">F4 (215×330)</button>
        </div>
      </div>
    </div>
    <div class="relative flex-1 min-w-[220px] max-w-sm">
      <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
      <input id="cbtKartuSearch" type="text" placeholder="Cari nama, no. ujian, atau NIS..." class="w-full bg-slate-50/80 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl pl-10 pr-4 py-2 text-sm text-slate-800 placeholder:text-slate-400 outline-none transition-all">
    </div>
  </div>

  <!-- Printable Sheet-Chunked Card Grid -->
  <div id="cbtKartuPrintArea" class="print-area overflow-x-auto pb-2 print:pb-0">
    <?php if (count($filteredSiswa) === 0): ?>
      <div class="bg-white border border-dashed border-indigo-200 rounded-3xl px-6 py-14 text-center space-y-2">
        <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 mx-auto flex items-center justify-center">
          <i data-lucide="credit-card" class="w-6 h-6"></i>
        </div>
        <p class="text-sm font-bold text-slate-800">Belum ada kartu peserta</p>
        <p class="text-xs text-slate-500 max-w-md mx-auto">Belum ada peserta ujian pada kelas yang dipilih.</p>
      </div>
    <?php else: ?>
      <div id="cbtKartuSheetsHost" class="space-y-6 print:space-y-0">
        <?php foreach ($kartuChunks as $sheetIdx => $sheetCards): ?>
          <div data-kartu-sheet class="cbt1-kartu-sheet-break space-y-2 print:space-y-0">
            <div class="no-print flex items-center justify-between text-xs text-slate-500 max-w-[215mm] mx-auto px-1">
              <span>Lembar <strong class="text-slate-800"><?= $sheetIdx + 1 ?></strong> dari <strong class="text-slate-800"><?= $sheetCount ?></strong> &middot; Format <strong class="text-indigo-700"><?= e($paperSize) ?></strong> (<?= e($paperDimLabel) ?>)</span>
              <span class="tabular-nums"><?= count($sheetCards) ?> / <?= $cardsPerSheet ?> kartu &middot; Tata letak 2 × <?= $isF4 ? 4 : 3 ?></span>
            </div>
            <div data-kartu-sheet-box class="cbt1-print-sheet mx-auto bg-white border border-slate-200/90 shadow-sm rounded-xl p-[8mm] <?= $isF4 ? 'w-[215mm] min-w-[215mm] max-w-[215mm] min-h-[330mm]' : 'w-[210mm] min-w-[210mm] max-w-[210mm] min-h-[297mm]' ?>">
              <div data-kartu-grid class="cbt1-kartu-grid grid grid-cols-2 <?= $isF4 ? 'gap-[3.5mm]' : 'gap-[4mm]' ?>">
                <?php foreach ($sheetCards as $sw):
                  $namaSw = (string)($sw['XNamaSiswa'] ?? '');
                  $nisSw = (string)($sw['XNIK'] ?? '');
                  $noUjianSw = (string)($sw['XNomerUjian'] ?? '');
                  $jkRaw = strtoupper(trim((string)($sw['XJenisKelamin'] ?? '')));
                  $jkLabel = ($jkRaw === 'P' || $jkRaw === 'PEREMPUAN')
                      ? 'Perempuan'
                      : (($jkRaw === 'L' || $jkRaw === 'LAKI-LAKI') ? 'Laki-laki' : '-');
                  $ta = trim((string)($sw['XSetId'] ?? '')) ?: $academicYear;
                  $searchBlob = strtolower($namaSw . ' ' . $nisSw . ' ' . $noUjianSw);
                ?>
                  <div data-kartu-card data-search="<?= e($searchBlob) ?>" class="overflow-hidden bg-white rounded-lg print:rounded-none break-inside-avoid border border-indigo-200/90 print:border-slate-600 flex flex-col <?= $isF4 ? 'h-[74.5mm]' : 'h-[89mm]' ?>">
                    <div class="h-[3px] bg-gradient-to-r from-blue-600 via-indigo-500 to-cyan-500 shrink-0"></div>
                    <div data-kartu-inner class="flex-1 flex flex-col justify-between min-h-0 <?= $isF4 ? 'p-[2.4mm]' : 'p-[3mm]' ?>">
                      <!-- Kop Kartu -->
                      <div class="shrink-0">
                        <div class="flex items-center gap-[2mm]">
                          <?php if (!empty($ctx['logoLeft'])): ?>
                            <img data-kartu-logo src="<?= e((string)$ctx['logoLeft']) ?>" alt="Logo Sekolah" class="<?= $isF4 ? 'w-[9mm] h-[9mm]' : 'w-[10.5mm] h-[10.5mm]' ?> object-contain shrink-0">
                          <?php else: ?>
                            <div data-kartu-logo class="<?= $isF4 ? 'w-[9mm] h-[9mm]' : 'w-[10.5mm] h-[10.5mm]' ?> rounded-lg bg-indigo-50 text-indigo-700 font-bold text-[8px] flex items-center justify-center shrink-0">LOGO</div>
                          <?php endif; ?>
                          <div class="min-w-0 flex-1 text-center leading-[1.15]">
                            <?php if ($line1Text !== ''): ?>
                              <div class="text-[6pt] font-semibold text-slate-600 truncate"><?= e($line1Text) ?></div>
                            <?php endif; ?>
                            <div class="text-[6.5pt] font-bold text-indigo-900 print:text-slate-900 truncate"><?= e($line2Text) ?></div>
                            <div data-kartu-school class="<?= $isF4 ? 'text-[8pt]' : 'text-[8.5pt]' ?> font-extrabold text-slate-900 font-display truncate"><?= e((string)($ctx['schoolName'] ?? '')) ?></div>
                            <?php if (!empty($ctx['schoolAddress'])): ?>
                              <div class="text-[5.8pt] text-slate-500 truncate"><?= e((string)$ctx['schoolAddress']) ?></div>
                            <?php endif; ?>
                          </div>
                          <?php if (!empty($ctx['logoRight'])): ?>
                            <img data-kartu-logo src="<?= e((string)$ctx['logoRight']) ?>" alt="Logo Kanan Sekolah" class="<?= $isF4 ? 'w-[9mm] h-[9mm]' : 'w-[10.5mm] h-[10.5mm]' ?> object-contain shrink-0">
                          <?php else: ?>
                            <div class="w-[7mm] shrink-0"></div>
                          <?php endif; ?>
                        </div>

                        <div class="mt-[1.4mm]">
                          <div class="border-t-[1.5px] border-indigo-900 print:border-slate-900"></div>
                          <div class="mt-[1px] border-t-[0.75px] border-indigo-400 print:border-slate-600"></div>
                        </div>

                        <div data-kartu-title-wrap class="<?= $isF4 ? 'mt-[1.2mm] py-[0.8mm]' : 'mt-[1.6mm] py-[1mm]' ?> text-center rounded bg-gradient-to-r from-blue-50 via-indigo-50 to-cyan-50 print:bg-white px-2 border border-indigo-100 print:border-0">
                          <div class="<?= $isF4 ? 'text-[7pt]' : 'text-[7.5pt]' ?> font-extrabold text-indigo-900 print:text-slate-900 tracking-wide uppercase">
                            Kartu Peserta Ujian CBT &middot; TA <?= e($ta) ?>
                          </div>
                        </div>
                      </div>

                      <!-- Biodata -->
                      <div data-kartu-bio class="divide-y divide-slate-100 <?= $isF4 ? 'text-[7.2pt]' : 'text-[7.8pt]' ?>">
                        <div class="py-[0.9mm] grid grid-cols-[24mm_1fr] gap-1 items-start leading-tight">
                          <span class="text-slate-500 font-medium">Nama Peserta</span>
                          <span class="font-bold text-slate-900 line-clamp-2"><?= e($namaSw) ?></span>
                        </div>
                        <div class="py-[0.9mm] grid grid-cols-[24mm_1fr] gap-1 items-center leading-tight">
                          <span class="text-slate-500 font-medium">NIS / Kelas</span>
                          <span class="text-slate-800 font-semibold tabular-nums truncate"><?= e($nisSw) ?> &middot; <?= e((string)($sw['XKodeKelas'] ?? '')) ?></span>
                        </div>
                        <div class="py-[0.9mm] grid grid-cols-[24mm_1fr] gap-1 items-center leading-tight">
                          <span class="text-slate-500 font-medium">Jenis Kelamin</span>
                          <span class="text-slate-700"><?= e($jkLabel) ?></span>
                        </div>
                      </div>

                      <!-- Credentials -->
                      <div data-kartu-creds class="grid grid-cols-2 gap-2 rounded-md bg-gradient-to-br from-indigo-50/90 to-cyan-50/70 print:bg-slate-50 border border-indigo-200/80 print:border-slate-500 <?= $isF4 ? 'px-[2.2mm] py-[1.4mm]' : 'px-[2.6mm] py-[1.8mm]' ?>">
                        <div class="min-w-0">
                          <div class="text-[6.2pt] font-semibold text-indigo-700 print:text-slate-600 leading-none">Username / No. Ujian</div>
                          <div data-kartu-cred-val class="font-mono <?= $isF4 ? 'text-[8.8pt]' : 'text-[9.5pt]' ?> font-extrabold text-indigo-950 print:text-slate-900 tabular-nums mt-[0.8mm] truncate"><?= e($noUjianSw !== '' ? $noUjianSw : '-') ?></div>
                        </div>
                        <div class="min-w-0 border-l border-indigo-200/80 print:border-slate-400 pl-2">
                          <div class="text-[6.2pt] font-semibold text-indigo-700 print:text-slate-600 leading-none">Password Login</div>
                          <div data-kartu-cred-val class="font-mono <?= $isF4 ? 'text-[8.8pt]' : 'text-[9.5pt]' ?> font-extrabold text-slate-900 tabular-nums mt-[0.8mm] truncate"><?= e(((string)($sw['XPassword'] ?? '')) !== '' ? (string)$sw['XPassword'] : '-') ?></div>
                        </div>
                      </div>

                      <!-- Signature -->
                      <?php
                        $schoolStampUrl = trim((string)($ctx['schoolStampUrl'] ?? ''));
                        $principalSignatureUrl = trim((string)($ctx['principalSignatureUrl'] ?? ''));
                        $stampSize = (float)($ctx['schoolStampSize'] ?? 24);
                        $stampOffX = (float)($ctx['schoolStampOffsetX'] ?? 0);
                        $stampOffY = (float)($ctx['schoolStampOffsetY'] ?? 0);
                        $stampOpacity = round(((int)($ctx['schoolStampOpacity'] ?? 85)) / 100, 2);
                        $isStampFront = (($ctx['schoolStampLayer'] ?? 'front') !== 'back');
                        $sigSize = (float)($ctx['principalSignatureSize'] ?? 16);
                        $sigOffX = (float)($ctx['principalSignatureOffsetX'] ?? 0);
                        $sigOffY = (float)($ctx['principalSignatureOffsetY'] ?? 0);
                        $cardSigScale = $isF4 ? 0.37 : 0.45;
                      ?>
                      <div class="pt-[1.2mm] border-t border-slate-100 flex items-end justify-end text-[6.8pt] text-slate-600 leading-tight shrink-0">
                        <div class="text-center min-w-[36mm]">
                          <div><?= e((string)($ctx['schoolCity'] ?? 'Tulungagung')) ?>, ..................</div>
                          <div class="font-medium text-slate-700">Kepala Sekolah</div>
                          <div data-kartu-sig-space class="relative w-full flex items-center justify-center <?= $isF4 ? 'h-[5.5mm]' : 'h-[8mm]' ?>">
                            <?php if ($principalSignatureUrl !== ''): ?>
                              <img data-kartu-sig src="<?= e($principalSignatureUrl) ?>" alt="Tanda Tangan Kepala Sekolah" class="pointer-events-none select-none relative <?= $isStampFront ? 'z-0' : 'z-20' ?> object-contain mix-blend-multiply" style="max-height: <?= e((string)round($sigSize * $cardSigScale, 2)) ?>mm; max-width: <?= e((string)round($sigSize * 2.375 * $cardSigScale, 2)) ?>mm; transform: translate(<?= e((string)round($sigOffX * $cardSigScale, 2)) ?>mm, <?= e((string)round($sigOffY * $cardSigScale, 2)) ?>mm);" referrerpolicy="no-referrer">
                            <?php endif; ?>
                            <?php if ($schoolStampUrl !== ''): ?>
                              <img data-kartu-stamp src="<?= e($schoolStampUrl) ?>" alt="Stempel Sekolah" class="pointer-events-none select-none absolute <?= $isStampFront ? 'z-20 mix-blend-normal' : 'z-0 mix-blend-multiply' ?> object-contain" style="left: calc(0.5mm + <?= e((string)round($stampOffX * $cardSigScale, 2)) ?>mm); top: calc(50% + <?= e((string)round($stampOffY * $cardSigScale, 2)) ?>mm); transform: translateY(-50%); width: <?= e((string)round($stampSize * $cardSigScale, 2)) ?>mm; height: <?= e((string)round($stampSize * $cardSigScale, 2)) ?>mm; opacity: <?= e((string)$stampOpacity) ?>;" referrerpolicy="no-referrer">
                            <?php endif; ?>
                          </div>
                          <div class="font-bold text-slate-900 underline truncate relative <?= $isStampFront ? 'z-0' : 'z-20' ?>"><?= e((string)($ctx['principalName'] ?? '-')) ?></div>
                          <div class="tabular-nums text-[6pt] text-slate-500 relative <?= $isStampFront ? 'z-0' : 'z-20' ?>">NIP. <?= e((string)($ctx['principalNip'] ?? '-')) ?></div>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div id="cbtKartuNoMatch" class="hidden bg-white border border-dashed border-indigo-200 rounded-3xl px-6 py-12 text-center space-y-1.5">
        <p class="text-sm font-bold text-slate-800">Tidak ada kartu yang cocok</p>
        <p class="text-xs text-slate-500">Coba ubah kata kunci pencarian Anda.</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
(function () {
  window.CBT_APP.bindTingkatKelasNav();
  const storageKey = 'sksd_cbt1_paper_size';
  const searchEl = document.getElementById('cbtKartuSearch');
  const countEl = document.getElementById('cbtKartuVisibleCount');
  const sheetSummaryEl = document.getElementById('cbtKartuSheetSummary');
  const heroFormatEl = document.getElementById('cbtKartuHeroFormat');
  const printBtnLabelEl = document.getElementById('cbtKartuPrintBtnLabel');
  const noMatchEl = document.getElementById('cbtKartuNoMatch');
  const hostEl = document.getElementById('cbtKartuSheetsHost');
  const styleEl = document.getElementById('cbt1-print-page-style');
  const paperBtns = Array.from(document.querySelectorAll('[data-paper-btn]'));
  const allCards = Array.from(document.querySelectorAll('[data-kartu-card]'));

  let currentPaper = <?= json_encode($paperSize) ?>;
  try {
    const urlPaper = new URL(window.location.href).searchParams.get('paper');
    if (!urlPaper) {
      const saved = localStorage.getItem(storageKey);
      if (saved === 'F4' || saved === 'A4') currentPaper = saved;
    }
  } catch (_) {}

  function applyCardSizeClasses(card, isF4) {
    card.classList.toggle('h-[74.5mm]', isF4);
    card.classList.toggle('h-[89mm]', !isF4);
    const inner = card.querySelector('[data-kartu-inner]');
    if (inner) {
      inner.classList.toggle('p-[2.4mm]', isF4);
      inner.classList.toggle('p-[3mm]', !isF4);
    }
    card.querySelectorAll('[data-kartu-logo]').forEach(function (el) {
      el.classList.toggle('w-[9mm]', isF4);
      el.classList.toggle('h-[9mm]', isF4);
      el.classList.toggle('w-[10.5mm]', !isF4);
      el.classList.toggle('h-[10.5mm]', !isF4);
    });
    const sch = card.querySelector('[data-kartu-school]');
    if (sch) {
      sch.classList.toggle('text-[8pt]', isF4);
      sch.classList.toggle('text-[8.5pt]', !isF4);
    }
    const bio = card.querySelector('[data-kartu-bio]');
    if (bio) {
      bio.classList.toggle('text-[7.2pt]', isF4);
      bio.classList.toggle('text-[7.8pt]', !isF4);
    }
    const creds = card.querySelector('[data-kartu-creds]');
    if (creds) {
      creds.classList.toggle('px-[2.2mm]', isF4);
      creds.classList.toggle('py-[1.4mm]', isF4);
      creds.classList.toggle('px-[2.6mm]', !isF4);
      creds.classList.toggle('py-[1.8mm]', !isF4);
    }
    card.querySelectorAll('[data-kartu-cred-val]').forEach(function (el) {
      el.classList.toggle('text-[8.8pt]', isF4);
      el.classList.toggle('text-[9.5pt]', !isF4);
    });
    const sig = card.querySelector('[data-kartu-sig-space]');
    if (sig) {
      sig.classList.toggle('h-[5.5mm]', isF4);
      sig.classList.toggle('h-[8mm]', !isF4);
    }
    const stampImg = card.querySelector('[data-kartu-stamp]');
    const sigImg = card.querySelector('[data-kartu-sig]');
    const s = isF4 ? 0.37 : 0.45;
    const cfg = <?= json_encode([
      'stampSize' => (float)($ctx['schoolStampSize'] ?? 24),
      'stampX' => (float)($ctx['schoolStampOffsetX'] ?? 0),
      'stampY' => (float)($ctx['schoolStampOffsetY'] ?? 0),
      'stampOpacity' => round(((int)($ctx['schoolStampOpacity'] ?? 85)) / 100, 2),
      'sigSize' => (float)($ctx['principalSignatureSize'] ?? 16),
      'sigX' => (float)($ctx['principalSignatureOffsetX'] ?? 0),
      'sigY' => (float)($ctx['principalSignatureOffsetY'] ?? 0),
    ]) ?>;
    if (stampImg) {
      stampImg.style.left = 'calc(0.5mm + ' + (cfg.stampX * s).toFixed(2) + 'mm)';
      stampImg.style.top = 'calc(50% + ' + (cfg.stampY * s).toFixed(2) + 'mm)';
      stampImg.style.transform = 'translateY(-50%)';
      stampImg.style.width = (cfg.stampSize * s).toFixed(2) + 'mm';
      stampImg.style.height = (cfg.stampSize * s).toFixed(2) + 'mm';
      stampImg.style.opacity = String(cfg.stampOpacity);
    }
    if (sigImg) {
      sigImg.style.maxHeight = (cfg.sigSize * s).toFixed(2) + 'mm';
      sigImg.style.maxWidth = (cfg.sigSize * 2.375 * s).toFixed(2) + 'mm';
      sigImg.style.transform = 'translate(' + (cfg.sigX * s).toFixed(2) + 'mm, ' + (cfg.sigY * s).toFixed(2) + 'mm)';
    }
  }

  function renderSheets() {
    const isF4 = currentPaper === 'F4';
    const perSheet = isF4 ? 8 : 6;
    const rowsPerSheet = isF4 ? 4 : 3;
    const dimLabel = isF4 ? '215 × 330 mm' : '210 × 297 mm';
    const pageDims = isF4 ? '215mm 330mm' : '210mm 297mm';
    const gapVal = isF4 ? '3.5mm' : '4mm';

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
        '@page { size: ' + pageDims + '; margin: 8mm 8mm; }' +
        'html, body { background: #ffffff !important; margin: 0 !important; padding: 0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }' +
        '.print-area { max-width: none !important; margin: 0 !important; padding: 0 !important; overflow: visible !important; }' +
        '.cbt1-print-sheet { width: 100% !important; min-width: 0 !important; max-width: none !important; min-height: 0 !important; margin: 0 !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; box-shadow: none !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }' +
        '.cbt1-kartu-sheet-break { page-break-after: always; break-after: page; }' +
        '.cbt1-kartu-sheet-break:last-child { page-break-after: auto; break-after: auto; }' +
        '.cbt1-kartu-grid { gap: ' + gapVal + ' !important; }' +
        '}';
    }

    if (heroFormatEl) heroFormatEl.textContent = 'Format ' + currentPaper + ' (' + perSheet + '/lembar)';
    if (printBtnLabelEl) printBtnLabelEl.textContent = 'Cetak Kartu Ujian (' + currentPaper + ')';

    const q = searchEl ? (searchEl.value || '').trim().toLowerCase() : '';
    const matched = allCards.filter(function (card) {
      return !q || (card.getAttribute('data-search') || '').indexOf(q) !== -1;
    });

    if (countEl) countEl.textContent = String(matched.length);
    const totalSheets = matched.length === 0 ? 0 : Math.ceil(matched.length / perSheet);
    if (sheetSummaryEl) {
      sheetSummaryEl.textContent = totalSheets + ' lembar ' + currentPaper + ' · ' + perSheet + ' kartu/lembar';
    }
    if (noMatchEl) noMatchEl.classList.toggle('hidden', matched.length > 0 || allCards.length === 0);

    if (!hostEl) return;
    hostEl.innerHTML = '';
    for (let i = 0; i < matched.length; i += perSheet) {
      const chunk = matched.slice(i, i + perSheet);
      const sheetIdx = Math.floor(i / perSheet) + 1;

      const wrap = document.createElement('div');
      wrap.setAttribute('data-kartu-sheet', '');
      wrap.className = 'cbt1-kartu-sheet-break space-y-2 print:space-y-0';

      const cap = document.createElement('div');
      cap.className = 'no-print flex items-center justify-between text-xs text-slate-500 max-w-[215mm] mx-auto px-1';
      cap.innerHTML = '<span>Lembar <strong class="text-slate-800">' + sheetIdx + '</strong> dari <strong class="text-slate-800">' + totalSheets + '</strong> &middot; Format <strong class="text-indigo-700">' + currentPaper + '</strong> (' + dimLabel + ')</span>' +
        '<span class="tabular-nums">' + chunk.length + ' / ' + perSheet + ' kartu &middot; Tata letak 2 × ' + rowsPerSheet + '</span>';

      const box = document.createElement('div');
      box.setAttribute('data-kartu-sheet-box', '');
      box.className = 'cbt1-print-sheet mx-auto bg-white border border-slate-200/90 shadow-sm rounded-xl p-[8mm] ' +
        (isF4 ? 'w-[215mm] min-w-[215mm] max-w-[215mm] min-h-[330mm]' : 'w-[210mm] min-w-[210mm] max-w-[210mm] min-h-[297mm]');

      const grid = document.createElement('div');
      grid.setAttribute('data-kartu-grid', '');
      grid.className = 'cbt1-kartu-grid grid grid-cols-2 ' + (isF4 ? 'gap-[3.5mm]' : 'gap-[4mm]');

      chunk.forEach(function (card) {
        applyCardSizeClasses(card, isF4);
        grid.appendChild(card);
      });

      box.appendChild(grid);
      wrap.appendChild(cap);
      wrap.appendChild(box);
      hostEl.appendChild(wrap);
    }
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
      renderSheets();
    });
  });

  if (searchEl) {
    searchEl.addEventListener('input', renderSheets);
  }
  renderSheets();
})();
</script>
