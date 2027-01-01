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

$ujAbsen = ($cbtAdminData['ujian'] ?? [])[0] ?? [];
$pengawasName = trim((string)($ujAbsen['XPengawas'] ?? ($cbtAdminData['school']['XPengawas'] ?? '')));
$pengawasNip = trim((string)($ujAbsen['XNIPPengawas'] ?? ($cbtAdminData['school']['XNIPPengawas'] ?? '')));

$ctx = $cbtKopCtx;
$academicYear = (string)($ctx['academicYear'] ?? '2026/2027');
?>
<style id="cbt1-print-page-style">
  @media print {
    @page { size: <?= $pageDims ?>; margin: 10mm 12mm; }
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
    .cbt1-absen-table {
      border-collapse: collapse !important;
      border: 1px solid #000000 !important;
    }
    .cbt1-absen-table thead { display: table-header-group; }
    .cbt1-absen-table th,
    .cbt1-absen-table td {
      border: 1px solid #000000 !important;
      color: #000000 !important;
    }
    .cbt1-absen-table tr { page-break-inside: avoid; break-inside: avoid; }
  }
</style>
<div class="space-y-6">
  <!-- Hero Banner: Teal - Emerald - Sky -->
  <div class="no-print relative overflow-hidden rounded-3xl bg-gradient-to-br from-teal-600 via-emerald-600 to-sky-600 cbt-animated-gradient text-white px-6 py-6 md:px-8 md:py-7 shadow-xl shadow-teal-900/15 cbt-fade-up">
    <div aria-hidden="true" class="pointer-events-none absolute -top-20 -right-12 w-72 h-72 rounded-full bg-amber-200/25 blur-3xl cbt-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 left-1/3 w-64 h-64 rounded-full bg-cyan-200/25 blur-3xl cbt-float-orb-reverse"></div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>

    <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
      <div class="flex items-start gap-4 min-w-0 max-w-2xl">
        <div class="w-12 h-12 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-inner">
          <i data-lucide="clipboard-check" class="w-6 h-6 text-white"></i>
        </div>
        <div class="min-w-0 space-y-1.5">
          <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-teal-100">
            <span>Administrasi Ujian CBT</span>
            <span aria-hidden="true" class="text-white/40">&middot;</span>
            <span class="tabular-nums text-white"><?= count($filteredSiswa) ?> peserta</span>
            <span aria-hidden="true" class="text-white/40">&middot;</span>
            <span>Kelas <?= e($selectedKelasLabel) ?></span>
            <span aria-hidden="true" class="text-white/40">&middot;</span>
            <span id="cbtAbsenHeroFormat" class="tabular-nums">Format <?= e($paperSize) ?> (<?= e($paperDimLabel) ?>)</span>
          </div>
          <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight font-display text-white">
            Cetak Daftar Hadir
          </h2>
          <p class="text-sm text-emerald-50/95 leading-relaxed">
            Format presensi peserta ujian siap cetak ukuran A4 &amp; F4 dengan ruang tanda tangan zig-zag, kop sekolah resmi, serta pengesahan pengawas dan kepala sekolah.
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <button type="button" onclick="window.print()" <?= count($filteredSiswa) === 0 ? 'disabled' : '' ?> class="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-bold text-teal-800 bg-white hover:bg-emerald-50 rounded-xl shadow-md shadow-black/10 transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-50">
          <i data-lucide="printer" class="w-4 h-4"></i>
          <span id="cbtAbsenPrintBtnLabel">Cetak Daftar Hadir (<?= e($paperSize) ?>)</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Summary KPI Strip -->
  <div class="no-print grid grid-cols-1 sm:grid-cols-3 gap-4 cbt-fade-up cbt-stagger-1">
    <div class="rounded-2xl bg-gradient-to-br from-teal-50 via-emerald-50 to-white border border-emerald-200/70 p-4 flex items-center gap-3.5 shadow-xs">
      <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-teal-600 to-emerald-600 text-white flex items-center justify-center shrink-0 shadow-sm">
        <i data-lucide="clipboard-check" class="w-5 h-5"></i>
      </div>
      <div>
        <div class="text-xs font-semibold text-teal-800/90">Total Peserta Hadir</div>
        <div id="cbtAbsenVisibleCount" class="text-2xl font-extrabold text-teal-950 font-display tabular-nums leading-tight mt-0.5"><?= count($filteredSiswa) ?></div>
      </div>
    </div>
    <div class="rounded-2xl bg-gradient-to-br from-sky-50 via-blue-50 to-white border border-sky-200/70 p-4 flex items-center gap-3.5 shadow-xs">
      <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-sm">
        <i data-lucide="users" class="w-5 h-5"></i>
      </div>
      <div>
        <div class="text-xs font-semibold text-sky-800/90">Laki-laki</div>
        <div class="text-2xl font-extrabold text-sky-950 font-display tabular-nums leading-tight mt-0.5"><?= $maleCount ?></div>
      </div>
    </div>
    <div class="rounded-2xl bg-gradient-to-br from-amber-50 via-orange-50 to-white border border-amber-200/70 p-4 flex items-center gap-3.5 shadow-xs">
      <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-sm">
        <i data-lucide="users" class="w-5 h-5"></i>
      </div>
      <div>
        <div class="text-xs font-semibold text-amber-800/90">Perempuan</div>
        <div class="text-2xl font-extrabold text-amber-950 font-display tabular-nums leading-tight mt-0.5"><?= $femaleCount ?></div>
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
      <input id="cbtAbsenSearch" type="text" placeholder="Cari nama atau no. ujian..." class="w-full bg-slate-50/80 focus:bg-white border border-slate-200 focus:border-teal-500 focus:ring-2 focus:ring-teal-100 rounded-xl pl-10 pr-4 py-2 text-sm text-slate-800 placeholder:text-slate-400 outline-none transition-all">
    </div>
  </div>

  <!-- Printable Attendance Sheet -->
  <div class="print-area overflow-x-auto pb-2 print:pb-0 space-y-2 print:space-y-0">
    <div class="no-print text-xs text-slate-500 max-w-[215mm] mx-auto px-1 flex items-center justify-between">
      <span id="cbtAbsenPreviewCaption">Pratinjau Daftar Hadir &middot; Format <strong class="text-teal-700"><?= e($paperSize) ?></strong> (<?= e($paperDimLabel) ?>)</span>
      <span class="tabular-nums"><span id="cbtAbsenCaptionCount"><?= count($filteredSiswa) ?></span> peserta</span>
    </div>
    <div id="cbtAbsenSheet" class="cbt1-print-sheet bg-white rounded-xl border border-slate-200/90 shadow-sm mx-auto <?= $isF4 ? 'w-[215mm] min-w-[215mm] max-w-[215mm] min-h-[330mm] p-[12mm_14mm] space-y-6' : 'w-[210mm] min-w-[210mm] max-w-[210mm] min-h-[297mm] p-[10mm_12mm] space-y-5' ?>">
      <?= cbtRenderFullKop($ctx) ?>

      <div class="text-center space-y-1">
        <h3 class="font-extrabold text-base sm:text-lg text-slate-900 font-display tracking-tight uppercase">Daftar Hadir Peserta Ujian CBT</h3>
        <p class="text-xs sm:text-sm text-slate-600 tabular-nums">
          Tahun Pelajaran <?= e($academicYear) ?>
          <span class="mx-2 text-slate-300">&middot;</span>
          Kelas <?= e($selectedKelasLabel) ?>
          <span class="mx-2 text-slate-300">&middot;</span>
          <span id="cbtAbsenMetaCount"><?= count($filteredSiswa) ?></span> Peserta
        </p>
      </div>

      <div class="overflow-hidden">
        <table class="cbt1-absen-table w-full text-xs sm:text-[13px] text-left border-collapse border border-black text-black">
          <thead class="bg-slate-100 text-black text-xs font-bold">
            <tr>
              <th class="border border-black px-3 py-2.5 w-11 text-center">No</th>
              <th class="border border-black px-3 py-2.5 w-32">No. Ujian</th>
              <th class="border border-black px-3 py-2.5">Nama Peserta</th>
              <th class="border border-black px-3 py-2.5 w-24 text-center">Kelas</th>
              <th class="border border-black px-3 py-2.5 w-48 text-center">Tanda Tangan</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($filteredSiswa) === 0): ?>
              <tr>
                <td colspan="5" class="border border-black px-4 py-12 text-center text-sm text-black">
                  Belum ada peserta ujian pada kelas yang dipilih.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($filteredSiswa as $idx => $sw):
                $namaSw = (string)($sw['XNamaSiswa'] ?? '');
                $noUjianSw = (string)($sw['XNomerUjian'] ?? '');
                $align = ($idx % 2 === 0) ? 'text-left' : 'text-right';
                $searchBlob = strtolower($namaSw . ' ' . $noUjianSw);
              ?>
                <tr data-absen-row data-search="<?= e($searchBlob) ?>" class="hover:bg-slate-50 print:hover:bg-transparent transition-colors">
                  <td data-absen-cell class="border border-black px-3 <?= $isF4 ? 'py-3' : 'py-2.5' ?> text-center text-black font-medium tabular-nums"><?= $idx + 1 ?></td>
                  <td data-absen-cell class="border border-black px-3 <?= $isF4 ? 'py-3' : 'py-2.5' ?> font-mono text-xs font-bold text-black tabular-nums"><?= e($noUjianSw !== '' ? $noUjianSw : '-') ?></td>
                  <td data-absen-cell class="border border-black px-3 <?= $isF4 ? 'py-3' : 'py-2.5' ?> font-semibold text-black"><?= e($namaSw) ?></td>
                  <td data-absen-cell class="border border-black px-3 <?= $isF4 ? 'py-3' : 'py-2.5' ?> text-center text-black"><?= e((string)($sw['XKodeKelas'] ?? '')) ?></td>
                  <td data-absen-cell class="border border-black px-3 <?= $isF4 ? 'py-3' : 'py-2.5' ?> text-xs text-black">
                    <div class="<?= $align ?>"><?= $idx + 1 ?>. ........................</div>
                  </td>
                </tr>
              <?php endforeach; ?>
              <tr id="cbtAbsenNoMatch" class="hidden">
                <td colspan="5" class="border border-black px-4 py-10 text-center text-sm text-black">
                  Tidak ada peserta yang cocok dengan pencarian Anda.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div id="cbtAbsenSigWrap" class="<?= $isF4 ? 'pt-9' : 'pt-6' ?> grid grid-cols-2 gap-8 text-center text-xs sm:text-sm text-slate-600 break-inside-avoid">
        <div>
          <div>Pengawas Ruang</div>
          <div class="h-14"></div>
          <div class="font-bold text-slate-900 underline"><?= e($pengawasName !== '' ? $pengawasName : '( ................................ )') ?></div>
          <div class="tabular-nums text-xs mt-0.5">NIP. <?= e($pengawasNip !== '' ? $pengawasNip : '-') ?></div>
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
          <div class="min-w-[220px]">
            <div><?= e((string)($ctx['schoolCity'] ?? 'Tulungagung')) ?>, ........................</div>
            <div>Kepala Sekolah</div>
            <div class="relative w-full h-14 flex items-center justify-center">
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
  window.CBT_APP.bindTingkatKelasNav();
  const storageKey = 'sksd_cbt1_paper_size';
  const styleEl = document.getElementById('cbt1-print-page-style');
  const sheetEl = document.getElementById('cbtAbsenSheet');
  const sigWrapEl = document.getElementById('cbtAbsenSigWrap');
  const heroFormatEl = document.getElementById('cbtAbsenHeroFormat');
  const printBtnLabelEl = document.getElementById('cbtAbsenPrintBtnLabel');
  const previewCaptionEl = document.getElementById('cbtAbsenPreviewCaption');
  const paperBtns = Array.from(document.querySelectorAll('[data-paper-btn]'));
  const cells = Array.from(document.querySelectorAll('[data-absen-cell]'));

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
        '@page { size: ' + pageDims + '; margin: 10mm 12mm; }' +
        'html, body { background: #ffffff !important; margin: 0 !important; padding: 0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }' +
        '.print-area { max-width: none !important; margin: 0 !important; padding: 0 !important; overflow: visible !important; }' +
        '.cbt1-print-sheet { width: 100% !important; min-width: 0 !important; max-width: none !important; min-height: 0 !important; margin: 0 !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; box-shadow: none !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }' +
        '.cbt1-absen-table { border-collapse: collapse !important; border: 1px solid #000000 !important; }' +
        '.cbt1-absen-table thead { display: table-header-group; }' +
        '.cbt1-absen-table th, .cbt1-absen-table td { border: 1px solid #000000 !important; color: #000000 !important; }' +
        '.cbt1-absen-table tr { page-break-inside: avoid; break-inside: avoid; }' +
        '}';
    }
    if (heroFormatEl) heroFormatEl.textContent = 'Format ' + currentPaper + ' (' + dimLabel + ')';
    if (printBtnLabelEl) printBtnLabelEl.textContent = 'Cetak Daftar Hadir (' + currentPaper + ')';
    if (previewCaptionEl) previewCaptionEl.innerHTML = 'Pratinjau Daftar Hadir &middot; Format <strong class="text-teal-700">' + currentPaper + '</strong> (' + dimLabel + ')';

    if (sheetEl) {
      sheetEl.className = 'cbt1-print-sheet bg-white rounded-xl border border-slate-200/90 shadow-sm mx-auto ' +
        (isF4 ? 'w-[215mm] min-w-[215mm] max-w-[215mm] min-h-[330mm] p-[12mm_14mm] space-y-6' : 'w-[210mm] min-w-[210mm] max-w-[210mm] min-h-[297mm] p-[10mm_12mm] space-y-5');
    }
    if (sigWrapEl) {
      sigWrapEl.classList.toggle('pt-9', isF4);
      sigWrapEl.classList.toggle('pt-6', !isF4);
    }
    cells.forEach(function (td) {
      td.classList.toggle('py-3', isF4);
      td.classList.toggle('py-2.5', !isF4);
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

  const searchEl = document.getElementById('cbtAbsenSearch');
  const countEl = document.getElementById('cbtAbsenVisibleCount');
  const captionCountEl = document.getElementById('cbtAbsenCaptionCount');
  const metaCountEl = document.getElementById('cbtAbsenMetaCount');
  const noMatchEl = document.getElementById('cbtAbsenNoMatch');
  const rows = Array.from(document.querySelectorAll('[data-absen-row]'));
  if (searchEl && rows.length > 0) {
    searchEl.addEventListener('input', function () {
      const q = (searchEl.value || '').trim().toLowerCase();
      let shown = 0;
      rows.forEach(function (row) {
        const match = !q || (row.getAttribute('data-search') || '').indexOf(q) !== -1;
        row.classList.toggle('hidden', !match);
        if (match) shown++;
      });
      if (countEl) countEl.textContent = String(shown);
      if (captionCountEl) captionCountEl.textContent = String(shown);
      if (metaCountEl) metaCountEl.textContent = String(shown);
      if (noMatchEl) noMatchEl.classList.toggle('hidden', shown > 0);
    });
  }
})();
</script>
