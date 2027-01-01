<?php
declare(strict_types=1);

$kelasList = $cbtAdminData['kelas'] ?? [];
$mapelList = $cbtAdminData['mapel'] ?? [];
$paketList = $cbtAdminData['paketsoal'] ?? [];
$selectedKode = trim((string)($_GET['kodeSoal'] ?? ''));

$mapelByKode = [];
foreach ($mapelList as $mp) {
    $mapelByKode[(string)($mp['XKodeMapel'] ?? '')] = (string)($mp['XNamaMapel'] ?? '');
}

$tingkatSet = [];
foreach ($kelasList as $k) {
    $t = cbtGetClassTingkat($k);
    if (!in_array($t, $tingkatSet, true)) {
        $tingkatSet[] = $t;
    }
}
usort($tingkatSet, static fn(string $a, string $b): int => strnatcasecmp($a, $b));

if ($selectedKode !== ''):
    $currentPaket = null;
    foreach ($paketList as $pk) {
        if ((string)($pk['XKodeSoal'] ?? '') === $selectedKode) {
            $currentPaket = $pk;
            break;
        }
    }
    $soalList = array_values(array_filter(
        $cbtDb['cbt_soal'] ?? [],
        static fn(array $q): bool => (string)($q['XKodeSoal'] ?? '') === $selectedKode
    ));
    usort($soalList, static fn(array $a, array $b): int => ((int)($a['XNomerSoal'] ?? 0)) <=> ((int)($b['XNomerSoal'] ?? 0)));

    $pgCount = count(array_filter($soalList, static fn(array $s): bool => (int)($s['XJenisSoal'] ?? 1) === 1));
    $esaiCount = count(array_filter($soalList, static fn(array $s): bool => (int)($s['XJenisSoal'] ?? 1) === 2));
    $pgLimit = $currentPaket ? cbtNormalizeOptionalLimit($currentPaket['XBatasPilGanda'] ?? null) : null;
    $esaiLimit = $currentPaket ? cbtNormalizeOptionalLimit($currentPaket['XBatasEsai'] ?? null) : null;
    $tampilPg = $currentPaket ? cbtNormalizeOptionalLimit($currentPaket['XTampilPilGanda'] ?? null) : null;
    $tampilEsai = $currentPaket ? cbtNormalizeOptionalLimit($currentPaket['XTampilEsai'] ?? null) : null;
    $pgFull = $pgLimit !== null && $pgCount >= $pgLimit;
    $esaiFull = $esaiLimit !== null && $esaiCount >= $esaiLimit;
    $allFull = $pgFull && $esaiFull;

    $rawHeaderPil = isset($currentPaket['XPersenPil']) && is_numeric($currentPaket['XPersenPil']) ? (float)$currentPaket['XPersenPil'] : null;
    $rawHeaderEsai = isset($currentPaket['XPersenEsai']) && is_numeric($currentPaket['XPersenEsai']) ? (float)$currentPaket['XPersenEsai'] : null;
    if ($rawHeaderPil !== null && $rawHeaderEsai !== null && ($rawHeaderPil + $rawHeaderEsai) > 0 && $rawHeaderPil >= 0 && $rawHeaderEsai >= 0) {
        $headerWPil = (int)round(($rawHeaderPil / ($rawHeaderPil + $rawHeaderEsai)) * 100);
        $headerWEsai = 100 - $headerWPil;
    } else {
        $headerWPil = 70;
        $headerWEsai = 30;
    }

    $curMapelKode = (string)($currentPaket['XKodeMapel'] ?? '');
    $curMapelName = ($mapelByKode[$curMapelKode] ?? '') !== '' ? $mapelByKode[$curMapelKode] : ($curMapelKode !== '' ? $curMapelKode : 'Mata Pelajaran');
    $pgPct = ($pgLimit !== null && $pgLimit > 0) ? min(100, (int)round(($pgCount / $pgLimit) * 100)) : ($pgCount > 0 ? 100 : 12);
    $esaiPct = ($esaiLimit !== null && $esaiLimit > 0) ? min(100, (int)round(($esaiCount / $esaiLimit) * 100)) : ($esaiCount > 0 ? 100 : 12);
    $showGuideDefault = count($soalList) === 0;
    $sampleDocText = "1. [PG] Ibukota Provinsi Jawa Timur adalah...\nA. Malang\nB. Surabaya\nC. Kediri\nD. Tulungagung\nE. Blitar\nKunci: B\nAcak Soal: A\nAcak Opsi: Y\n\n2. [ESAI] Jelaskan manfaat menjaga kebersihan lingkungan sekolah!\nAcak Soal: T";
?>
<div class="space-y-4">
  <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-blue-600 to-teal-500 cbt-animated-gradient text-white px-5 py-5 md:px-6 md:py-6 shadow-lg shadow-indigo-900/15 cbt-fade-up">
    <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-12 w-64 h-64 rounded-full bg-cyan-300/25 blur-3xl cbt-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-1/3 w-56 h-56 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb-reverse"></div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
    <div class="relative space-y-4">
      <div class="flex flex-wrap items-start justify-between gap-3.5">
        <div class="flex flex-wrap items-start gap-3 min-w-0">
          <a href="index.php?menu=ujian-cbt-daftar-soal" class="inline-flex items-center gap-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 backdrop-blur-xs px-3.5 py-2 rounded-xl transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer mt-0.5">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali
          </a>
          <div class="w-11 h-11 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs hidden sm:flex items-center justify-center shrink-0 shadow-inner">
            <i data-lucide="book-open" class="w-5 h-5 text-white"></i>
          </div>
          <div class="min-w-0 space-y-1">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-cyan-100">
              <span class="font-mono font-bold text-white"><?= e($selectedKode) ?></span>
              <span aria-hidden="true" class="text-white/40">&middot;</span>
              <span><?= e($curMapelName) ?></span>
              <span aria-hidden="true" class="text-white/40">&middot;</span>
              <span><?= (($currentPaket['XStatusSoal'] ?? 'Y') === 'N') ? 'Nonaktif' : 'Paket Aktif' ?></span>
            </div>
            <h3 class="text-xl md:text-2xl font-extrabold text-white font-display tracking-tight truncate">
              <?= e((string)($currentPaket['XPaketSoal'] ?? ('Paket Bank Soal ' . $selectedKode))) ?>
            </h3>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <?php if ($currentPaket): ?>
            <button type="button" id="cbtSimulasiDetailBtn" class="inline-flex items-center justify-center gap-1.5 bg-teal-500 hover:bg-teal-400 text-white border border-white/25 text-xs font-bold px-4 py-2 rounded-xl shadow-sm transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer" title="Simulasi tampilan layar ujian siswa untuk paket ini">
              <i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i>
              <span>Simulasi Ujian</span>
            </button>
          <?php endif; ?>
          <button type="button" id="cbtAddSoalBtn" <?= $allFull ? 'disabled title="Batas jumlah soal PG dan Isian pada paket ini sudah penuh."' : '' ?> class="inline-flex items-center justify-center gap-1.5 bg-white hover:bg-indigo-50 text-indigo-800 text-xs font-bold px-4 py-2 rounded-xl shadow-sm transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span><?= $allFull ? 'Batas Soal Penuh' : 'Tambah Butir Soal' ?></span>
          </button>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div class="bg-slate-950/20 border border-white/15 backdrop-blur-xs rounded-2xl px-4 py-3">
          <div class="flex items-center justify-between text-xs mb-1.5">
            <span class="font-semibold text-indigo-50 flex items-center gap-1.5"><i data-lucide="list-checks" class="w-3.5 h-3.5 text-cyan-200"></i> Pilihan Ganda</span>
            <span class="font-mono font-bold text-white tabular-nums"><?= $pgCount ?><?= $pgLimit !== null ? ' / ' . $pgLimit : '' ?> &middot; Tampil <?= $tampilPg !== null ? $tampilPg : 'Semua' ?> &middot; Bobot <?= $headerWPil ?>%</span>
          </div>
          <div class="h-2 w-full rounded-full bg-white/20 overflow-hidden">
            <div class="h-full rounded-full cbt-bar-grow <?= $pgFull ? 'bg-gradient-to-r from-amber-300 to-orange-400' : 'bg-gradient-to-r from-cyan-300 to-emerald-300' ?>" style="width:<?= $pgPct ?>%"></div>
          </div>
        </div>
        <div class="bg-slate-950/20 border border-white/15 backdrop-blur-xs rounded-2xl px-4 py-3">
          <div class="flex items-center justify-between text-xs mb-1.5">
            <span class="font-semibold text-indigo-50 flex items-center gap-1.5"><i data-lucide="pen-line" class="w-3.5 h-3.5 text-amber-200"></i> Isian / Esai</span>
            <span class="font-mono font-bold text-white tabular-nums"><?= $esaiCount ?><?= $esaiLimit !== null ? ' / ' . $esaiLimit : '' ?> &middot; Tampil <?= $tampilEsai !== null ? $tampilEsai : 'Semua' ?> &middot; Bobot <?= $headerWEsai ?>%</span>
          </div>
          <div class="h-2 w-full rounded-full bg-white/20 overflow-hidden">
            <div class="h-full rounded-full cbt-bar-grow <?= $esaiFull ? 'bg-gradient-to-r from-rose-300 to-amber-300' : 'bg-gradient-to-r from-amber-300 to-yellow-200' ?>" style="width:<?= $esaiPct ?>%"></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="bg-white rounded-2xl shadow-sm overflow-hidden cbt-fade-up cbt-stagger-1">
    <div class="h-1 bg-gradient-to-r from-violet-500 via-sky-500 to-emerald-500"></div>
    <div class="p-3.5 md:p-4 flex flex-wrap items-center justify-between gap-2.5">
      <div class="flex flex-wrap items-center gap-2">
        <?php if ($currentPaket): ?>
          <button type="button" id="cbtOpenEditPaketLimits" class="inline-flex items-center gap-1.5 text-xs font-semibold text-violet-800 bg-violet-50 hover:bg-violet-100 border border-violet-200 px-3.5 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5 text-violet-600"></i> Atur Batas &amp; Bobot
          </button>
        <?php endif; ?>
        <button type="button" id="cbtToggleGuideBtn" class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 px-3.5 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="book-open" class="w-3.5 h-3.5 text-amber-600"></i>
          <span>Cara Pengisian</span>
          <i data-lucide="<?= $showGuideDefault ? 'chevron-up' : 'chevron-down' ?>" id="cbtGuideChevron" class="w-3.5 h-3.5"></i>
        </button>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" id="cbtDownloadDocBtn" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-sky-50 border border-slate-200 hover:border-sky-200 px-3 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="download" class="w-3.5 h-3.5 text-sky-600"></i> Template Dokumen
        </button>
        <label id="cbtImportDocLbl" class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-800 bg-sky-50 hover:bg-sky-100 border border-sky-200 px-3.5 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="file-text" class="w-4 h-4 text-sky-600"></i>
          <span id="cbtImportDocLblTxt">Impor Dokumen</span>
          <input type="file" id="cbtImportDocInput" accept=".docx,.doc,.rtf,.txt,.md" class="hidden">
        </label>
        <button type="button" id="cbtDownloadTemplateBtn" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-200 px-3 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="download" class="w-3.5 h-3.5 text-emerald-600"></i> Template Excel
        </button>
        <label id="cbtImportExcelLbl" class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-3.5 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
          <span id="cbtImportExcelLblTxt">Impor Excel</span>
          <input type="file" id="cbtImportExcelInput" accept=".xlsx,.xls,.csv" class="hidden">
        </label>
      </div>
    </div>
  </div>

  <div id="cbtImportNoticeSlot"></div>

  <div id="cbtImportGuideBox" class="<?= $showGuideDefault ? '' : 'hidden ' ?>bg-slate-50/90 border border-slate-200/80 rounded-2xl p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h4 id="cbtGuideTitle" class="font-bold text-sm text-slate-900 font-display flex items-center gap-2">
          <i data-lucide="file-text" class="w-4 h-4 text-sky-600"></i>
          Cara Pengisian Data Impor Soal (Format Dokumen)
        </h4>
        <p class="text-xs text-slate-500 mt-1">Pilih panduan format file yang ingin Anda gunakan untuk mengisi soal ke paket <strong class="font-mono text-slate-700"><?= e($selectedKode) ?></strong>.</p>
      </div>
      <div class="flex items-center gap-1.5 bg-white p-1 rounded-xl border border-slate-200">
        <button type="button" data-guide-tab="dokumen" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors cursor-pointer bg-sky-600 text-white shadow-xs">Format Dokumen (.docx / .rtf / .txt)</button>
        <button type="button" data-guide-tab="excel" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors cursor-pointer text-slate-600 hover:bg-slate-100">Format Excel (.xlsx / .csv)</button>
      </div>
    </div>

    <div id="cbtGuidePaneDokumen" class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2 bg-sky-50/70 border border-sky-200/70 rounded-xl px-4 py-2.5 text-xs text-sky-900">
        <span>Mendukung file <strong>Word (.docx)</strong>, <strong>Word HTML (.doc)</strong>, <strong>RTF (.rtf)</strong>, dan <strong>Teks (.txt)</strong>. Jika dokumen Word memakai tabel dengan kolom <em>Pertanyaan</em>, <em>Opsi A&ndash;E</em>, dan <em>Kunci Jawaban</em>, sistem juga membacanya otomatis.</span>
        <button type="button" id="cbtDownloadDocGuideBtn" class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-700 bg-white hover:bg-sky-50 border border-sky-200 px-3 py-1.5 rounded-lg transition-colors cursor-pointer shrink-0"><i data-lucide="download" class="w-3.5 h-3.5"></i> Unduh Template (.doc)</button>
      </div>
      <ol class="grid sm:grid-cols-3 gap-2.5 text-xs">
        <li class="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600"><span class="font-bold text-sky-700 block mb-0.5">1. Unduh / Siapkan Dokumen</span>Klik <strong>Template Dokumen</strong> untuk mengunduh contoh Word, atau buat dokumen baru di Microsoft Word / Notepad.</li>
        <li class="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600"><span class="font-bold text-sky-700 block mb-0.5">2. Tulis Soal Sesuai Pola</span>Awali setiap soal dengan nomor urut (<code class="font-mono">1.</code>), opsi <code class="font-mono">A.</code>&ndash;<code class="font-mono">E.</code>, lalu baris <code class="font-mono">Kunci:</code>.</li>
        <li class="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600"><span class="font-bold text-sky-700 block mb-0.5">3. Unggah &amp; Impor</span>Klik tombol <strong>Impor Dokumen</strong> lalu pilih file <code class="font-mono">.docx</code> / <code class="font-mono">.rtf</code> / <code class="font-mono">.txt</code>.</li>
      </ol>
      <div class="grid lg:grid-cols-2 gap-3">
        <div class="bg-white rounded-xl border border-slate-200/70 p-4">
          <div class="text-xs font-bold text-slate-800 mb-2">Contoh Penulisan di Dokumen Word / Teks:</div>
          <pre class="text-[11.5px] leading-relaxed font-mono bg-slate-900 text-slate-100 rounded-xl p-3.5 overflow-x-auto whitespace-pre"><?= e($sampleDocText) ?></pre>
        </div>
        <div class="overflow-x-auto bg-white rounded-xl border border-slate-200/70">
          <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200/70">
              <tr><th class="px-3 py-2">Baris / Penanda</th><th class="px-3 py-2">Aturan Pengisian</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-600">
              <tr><td class="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">1. / 2. / No. 1</td><td class="px-3 py-2">Penanda awal butir soal (wajib diawali angka + titik/kurung, atau daftar bernomor otomatis Word).</td></tr>
              <tr><td class="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">[PG] / [ESAI]</td><td class="px-3 py-2">Opsional setelah nomor soal. Jika tidak ditulis, soal dengan opsi A&ndash;E otomatis menjadi PG dan tanpa opsi menjadi Esai.</td></tr>
              <tr><td class="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">A. s/d E.</td><td class="px-3 py-2">Pilihan jawaban untuk soal PG (boleh pakai <code class="font-mono">A.</code> atau <code class="font-mono">A)</code>). Opsi E boleh dikosongkan.</td></tr>
              <tr><td class="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">Kunci: B</td><td class="px-3 py-2">Wajib untuk PG. Isi huruf <code class="font-mono">A</code>&ndash;<code class="font-mono">E</code> atau angka <code class="font-mono">1</code>&ndash;<code class="font-mono">5</code> (bisa juga ditulis <code class="font-mono">Kunci Jawaban: B</code>).</td></tr>
              <tr><td class="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">Acak Soal / Acak Opsi</td><td class="px-3 py-2">Opsional: <code class="font-mono">Acak Soal: A</code> (Acak) / <code class="font-mono">T</code> (Tetap); <code class="font-mono">Acak Opsi: Y</code> / <code class="font-mono">T</code>.</td></tr>
              <tr><td class="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">Gambar Soal / Gambar A&ndash;E</td><td class="px-3 py-2">Opsional: tulis <code class="font-mono">Gambar Soal: URL</code> atau <code class="font-mono">Gambar A: URL</code> s/d <code class="font-mono">Gambar E: URL</code>. Gambar juga dapat diunggah lewat form Edit Soal.</td></tr>
              <tr><td class="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">Rumus Matematika</td><td class="px-3 py-2">Tulis equation LaTeX di antara <code class="font-mono">$...$</code> (sebaris) atau <code class="font-mono">$$...$$</code> (baris baru), contoh: <code class="font-mono">$\frac{1}{2} + \sqrt{x}$</code>.</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div id="cbtGuidePaneExcel" class="hidden space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2 bg-emerald-50/70 border border-emerald-200/70 rounded-xl px-4 py-2.5 text-xs text-emerald-900">
        <span>Ikuti panduan kolom berikut agar butir soal Pilihan Ganda dan Esai terbaca otomatis dari file <strong>.xlsx</strong>, <strong>.xls</strong>, atau <strong>.csv</strong>.</span>
        <button type="button" id="cbtDownloadTemplateGuideBtn" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 bg-white hover:bg-indigo-50 border border-indigo-200 px-3 py-1.5 rounded-lg transition-colors cursor-pointer shrink-0"><i data-lucide="download" class="w-3.5 h-3.5"></i> Unduh Template (.xlsx)</button>
      </div>
      <ol class="grid sm:grid-cols-3 gap-2.5 text-xs">
        <li class="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600"><span class="font-bold text-indigo-700 block mb-0.5">1. Unduh Template</span>Klik tombol <strong>Template Excel</strong> untuk mengunduh file berformat kolom standar beserta contoh soal PG &amp; Esai.</li>
        <li class="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600"><span class="font-bold text-indigo-700 block mb-0.5">2. Isi Data Soal</span>Isi pada sheet <strong>Template Soal</strong>. Jangan ubah nama header di baris pertama agar pemetaan kolom akurat.</li>
        <li class="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600"><span class="font-bold text-indigo-700 block mb-0.5">3. Unggah &amp; Impor</span>Klik tombol <strong>Impor Excel</strong> lalu pilih file <code class="font-mono">.xlsx</code> / <code class="font-mono">.xls</code> / <code class="font-mono">.csv</code>.</li>
      </ol>
      <div class="overflow-x-auto bg-white rounded-xl border border-slate-200/70">
        <table class="w-full text-xs text-left">
          <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200/70">
            <tr><th class="px-3.5 py-2.5">Nama Kolom</th><th class="px-3.5 py-2.5">Ketentuan</th><th class="px-3.5 py-2.5">Cara Pengisian Data</th><th class="px-3.5 py-2.5">Contoh Isian</th></tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-slate-600">
            <tr><td class="px-3.5 py-2 font-mono font-semibold text-slate-800">No Soal</td><td class="px-3.5 py-2 text-slate-500">Opsional</td><td class="px-3.5 py-2">Isi angka urut soal atau kosongkan untuk penomoran otomatis.</td><td class="px-3.5 py-2 font-mono">1</td></tr>
            <tr><td class="px-3.5 py-2 font-mono font-semibold text-slate-800">Jenis Soal</td><td class="px-3.5 py-2 font-semibold text-rose-600">Wajib</td><td class="px-3.5 py-2">Isi <code class="font-mono bg-slate-100 px-1 rounded">PG</code> atau <code class="font-mono bg-slate-100 px-1 rounded">1</code> untuk Pilihan Ganda; <code class="font-mono bg-slate-100 px-1 rounded">ESAI</code> atau <code class="font-mono bg-slate-100 px-1 rounded">2</code> untuk Esai.</td><td class="px-3.5 py-2 font-mono">PG</td></tr>
            <tr><td class="px-3.5 py-2 font-mono font-semibold text-slate-800">Pertanyaan</td><td class="px-3.5 py-2 font-semibold text-rose-600">Wajib</td><td class="px-3.5 py-2">Isi naskah soal secara lengkap (baris tanpa teks pertanyaan akan dilewati).</td><td class="px-3.5 py-2">Ibukota Jawa Timur adalah...</td></tr>
            <tr><td class="px-3.5 py-2 font-mono font-semibold text-slate-800">Opsi A &ndash; Opsi E</td><td class="px-3.5 py-2 font-semibold text-amber-700">Wajib (PG)</td><td class="px-3.5 py-2">Isi pilihan jawaban (Opsi E boleh kosong jika hanya 4 pilihan A&ndash;D). Kosongkan untuk Esai.</td><td class="px-3.5 py-2">Surabaya</td></tr>
            <tr><td class="px-3.5 py-2 font-mono font-semibold text-slate-800">Kunci Jawaban</td><td class="px-3.5 py-2 font-semibold text-amber-700">Wajib (PG)</td><td class="px-3.5 py-2">Isi huruf <code class="font-mono bg-slate-100 px-1 rounded">A</code>&ndash;<code class="font-mono bg-slate-100 px-1 rounded">E</code> atau angka <code class="font-mono bg-slate-100 px-1 rounded">1</code>&ndash;<code class="font-mono bg-slate-100 px-1 rounded">5</code> (A=1, B=2, dst.). Kosongkan untuk Esai.</td><td class="px-3.5 py-2 font-mono">B</td></tr>
            <tr><td class="px-3.5 py-2 font-mono font-semibold text-slate-800">Pengacakan Soal</td><td class="px-3.5 py-2 text-slate-500">Opsional</td><td class="px-3.5 py-2">Isi <code class="font-mono bg-slate-100 px-1 rounded">A</code> (Acak, default) atau <code class="font-mono bg-slate-100 px-1 rounded">T</code> (Urutan Tetap).</td><td class="px-3.5 py-2 font-mono">A</td></tr>
            <tr><td class="px-3.5 py-2 font-mono font-semibold text-slate-800">Acak Opsi</td><td class="px-3.5 py-2 text-slate-500">Opsional</td><td class="px-3.5 py-2">Isi <code class="font-mono bg-slate-100 px-1 rounded">Y</code> (Acak opsi PG, default) atau <code class="font-mono bg-slate-100 px-1 rounded">T</code> (Tidak acak).</td><td class="px-3.5 py-2 font-mono">Y</td></tr>
            <tr><td class="px-3.5 py-2 font-mono font-semibold text-slate-800">Gambar Soal / Gambar A&ndash;E</td><td class="px-3.5 py-2 text-slate-500">Opsional</td><td class="px-3.5 py-2">Isi URL gambar atau upload gambar langsung di form Tambah/Edit Soal.</td><td class="px-3.5 py-2 font-mono">https://...</td></tr>
            <tr><td class="px-3.5 py-2 font-mono font-semibold text-slate-800">Audio / Video Soal</td><td class="px-3.5 py-2 text-slate-500">Opsional</td><td class="px-3.5 py-2">Isi nama file atau URL media pendukung jika soal menyertakan lampiran media.</td><td class="px-3.5 py-2 font-mono">audio1.mp3</td></tr>
            <tr><td class="px-3.5 py-2 font-mono font-semibold text-slate-800">Rumus Matematika</td><td class="px-3.5 py-2 text-slate-500">Opsional</td><td class="px-3.5 py-2">Pada kolom Pertanyaan atau Opsi A&ndash;E, bungkus rumus LaTeX dengan <code class="font-mono bg-slate-100 px-1 rounded">$...$</code> atau <code class="font-mono bg-slate-100 px-1 rounded">$$...$$</code> agar tampil sebagai equation.</td><td class="px-3.5 py-2 font-mono">$\frac{a}{b}$</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <?php if (count($soalList) > 0): ?>
    <div class="bg-white rounded-2xl shadow-sm p-3.5 md:p-4 flex flex-wrap items-center justify-between gap-3 cbt-fade-up cbt-stagger-2">
      <div class="relative flex-1 min-w-[220px] max-w-md">
        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
        <input type="text" id="cbtSoalSearchInput" value="" placeholder="Cari teks pertanyaan atau opsi jawaban..." class="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 rounded-xl pl-9 pr-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 outline-none transition-colors">
      </div>
      <div class="flex flex-wrap items-center gap-2.5">
        <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-xl">
          <button type="button" data-soal-jenis="all" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums bg-white text-indigo-700 shadow-xs">Semua (<?= count($soalList) ?>)</button>
          <button type="button" data-soal-jenis="1" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums text-slate-600 hover:text-slate-900">Pilihan Ganda (<?= $pgCount ?>)</button>
          <button type="button" data-soal-jenis="2" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums text-slate-600 hover:text-slate-900">Isian / Esai (<?= $esaiCount ?>)</button>
        </div>
        <span class="text-xs font-medium text-slate-500 tabular-nums whitespace-nowrap">
          <strong id="cbtSoalVisibleCount" class="text-slate-800"><?= count($soalList) ?></strong> / <?= count($soalList) ?>
        </span>
      </div>
    </div>
  <?php endif; ?>

  <?php if (count($soalList) === 0): ?>
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden cbt-fade-up">
      <div class="h-1 bg-gradient-to-r from-indigo-500 via-sky-500 to-teal-500"></div>
      <div class="px-6 py-12 text-center space-y-2.5">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-sky-600 text-white mx-auto flex items-center justify-center shadow-sm">
          <i data-lucide="book-open" class="w-6 h-6"></i>
        </div>
        <p class="text-sm font-bold text-slate-800">Paket soal ini belum memiliki butir pertanyaan.</p>
        <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">Klik <strong>Tambah Butir Soal</strong>, <strong>Impor Dokumen</strong>, atau <strong>Impor Excel</strong> di atas untuk mengisi soal ke paket ini.</p>
      </div>
    </div>
  <?php else: ?>
    <div id="cbtSoalCardsList" class="space-y-3.5 cbt-fade-up cbt-stagger-3">
      <?php foreach ($soalList as $s):
        $sUrut = (int)($s['Urut'] ?? 0);
        $isPg = (int)($s['XJenisSoal'] ?? 1) === 1;
        $kunciNum = max(1, min(5, (int)($s['XKunciJawaban'] ?? 1)));
        $keyLetter = chr(64 + $kunciNum);
        $searchHay = strtolower(implode(' ', array_filter([
            (string)($s['XTanya'] ?? ''),
            (string)($s['XJawab1'] ?? ''),
            (string)($s['XJawab2'] ?? ''),
            (string)($s['XJawab3'] ?? ''),
            (string)($s['XJawab4'] ?? ''),
            (string)($s['XJawab5'] ?? ''),
            (string)($s['XNomerSoal'] ?? ''),
        ])));
      ?>
        <div data-soal-card data-jenis="<?= $isPg ? '1' : '2' ?>" data-search="<?= e($searchHay) ?>" class="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:shadow-md">
          <div class="h-1 bg-gradient-to-r <?= $isPg ? 'from-indigo-500 via-sky-500 to-teal-500' : 'from-amber-500 via-orange-500 to-rose-500' ?>"></div>
          <div class="px-4 py-3 bg-slate-50/75 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs">
              <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg font-mono font-bold text-white tabular-nums shadow-2xs <?= $isPg ? 'bg-gradient-to-br from-indigo-600 to-violet-600' : 'bg-gradient-to-br from-amber-500 to-orange-600' ?>">No. <?= e((string)($s['XNomerSoal'] ?? '')) ?></span>
              <span class="font-bold <?= $isPg ? 'text-indigo-900' : 'text-amber-900' ?>"><?= $isPg ? 'Pilihan Ganda' : 'Esai / Isian' ?></span>
              <span class="text-slate-300" aria-hidden="true">&middot;</span>
              <span class="text-slate-600"><?= ((string)($s['XAcakSoal'] ?? 'A') === 'A') ? 'Acak' : 'Urutan Tetap' ?></span>
              <?php if ($isPg): ?>
                <span class="text-slate-300" aria-hidden="true">&middot;</span>
                <span class="font-bold text-emerald-700">Kunci Opsi <?= e($keyLetter) ?> (<?= $kunciNum ?>)</span>
                <span class="text-slate-300" aria-hidden="true">&middot;</span>
                <span class="font-medium <?= strtoupper((string)($s['XAcakOpsi'] ?? 'Y')) === 'T' ? 'text-amber-700' : 'text-teal-700' ?>"><?= strtoupper((string)($s['XAcakOpsi'] ?? 'Y')) === 'T' ? 'Opsi Tetap' : 'Opsi Acak' ?></span>
              <?php endif; ?>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
              <button type="button" data-edit-soal="<?= $sUrut ?>" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 bg-white hover:bg-indigo-50 border border-indigo-200/80 rounded-lg transition-colors cursor-pointer" title="Edit soal"><i data-lucide="edit-3" class="w-3.5 h-3.5"></i> Edit</button>
              <button type="button" data-del-soal="<?= $sUrut ?>" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer" title="Hapus soal" aria-label="Hapus soal"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
            </div>
          </div>

          <div class="p-4 md:p-5">
            <div class="text-sm text-slate-900 leading-relaxed whitespace-pre-wrap"><?= cbtRenderMathSpan((string)($s['XTanya'] ?? '')) ?></div>

            <?php
              $gTanya = trim((string)($s['XGambarTanya'] ?? ''));
              $aTanya = trim((string)($s['XAudioTanya'] ?? ''));
              $vTanya = trim((string)($s['XVideoTanya'] ?? ''));
            ?>
            <?php if ($gTanya !== '' || $aTanya !== '' || $vTanya !== ''): ?>
              <div class="mt-3 flex flex-wrap gap-2">
                <?php if ($gTanya !== ''): ?>
                  <?php if (cbtIsRenderableMediaUrl($gTanya)): ?>
                    <?= cbtRenderMediaBlockHtml($gTanya, 'image', 'max-h-40 max-w-full rounded-xl border border-slate-200 bg-white object-contain') ?>
                  <?php else: ?>
                    <span class="inline-flex items-center gap-1.5 text-xs bg-sky-50 border border-sky-200 text-sky-800 px-2.5 py-1 rounded-lg font-mono"><?= e($gTanya) ?></span>
                  <?php endif; ?>
                <?php endif; ?>
                <?php if ($aTanya !== ''): ?><?= cbtRenderMediaBlockHtml($aTanya, 'audio') ?><?php endif; ?>
                <?php if ($vTanya !== ''): ?><?= cbtRenderMediaBlockHtml($vTanya, 'video') ?><?php endif; ?>
              </div>
            <?php endif; ?>

            <?php if ($isPg): ?>
              <div class="grid sm:grid-cols-2 gap-2.5 mt-3.5 text-xs">
                <?php for ($optNum = 1; $optNum <= 5; $optNum++):
                  $oVal = trim((string)($s['XJawab' . $optNum] ?? ''));
                  $oImg = trim((string)($s['XGambarJawab' . $optNum] ?? ''));
                  if ($oVal === '' && $oImg === '') {
                      continue;
                  }
                  $isKey = (int)($s['XKunciJawaban'] ?? 0) === $optNum;
                  $oLetter = chr(64 + $optNum);
                ?>
                  <div class="flex flex-col gap-1.5 px-3 py-2.5 rounded-xl border transition-colors <?= $isKey ? 'bg-emerald-50/90 border-emerald-200 text-emerald-900 font-semibold' : 'bg-slate-50/80 border-slate-200/70 text-slate-700' ?>">
                    <span class="leading-relaxed flex items-start gap-1.5">
                      <span class="font-mono font-bold shrink-0 <?= $isKey ? 'text-emerald-700' : 'text-indigo-700' ?>"><?= $oLetter ?>.</span>
                      <span class="flex-1"><?= $oVal !== '' ? cbtRenderMathSpan($oVal) : ($oImg !== '' ? '(Lampiran gambar)' : '') ?></span>
                      <?php if ($isKey): ?>
                        <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5"></i>
                      <?php endif; ?>
                    </span>
                    <?php if ($oImg !== ''): ?>
                      <?php if (cbtIsRenderableMediaUrl($oImg)): ?>
                        <?= cbtRenderMediaBlockHtml($oImg, 'image', 'max-h-24 max-w-[200px] rounded-lg border border-slate-200 bg-white object-contain') ?>
                      <?php else: ?>
                        <span class="font-mono text-[11px] text-sky-700"><?= e($oImg) ?></span>
                      <?php endif; ?>
                    <?php endif; ?>
                  </div>
                <?php endfor; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div id="cbtSoalEmptyFilter" class="hidden bg-white rounded-2xl shadow-sm px-6 py-10 text-center space-y-3">
      <p class="text-sm font-semibold text-slate-700">Tidak ada butir soal yang cocok dengan filter.</p>
      <button type="button" id="cbtResetSoalFilterBtn" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3.5 py-1.5 rounded-xl transition-colors cursor-pointer"><i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Reset Filter</button>
    </div>
  <?php endif; ?>
</div>

<div id="cbtSoalModalSlot"></div>
<div id="cbtEditPaketModalSlot"></div>

<script>
(function () {
  const C = window.CBT_APP;
  const selectedKode = <?= json_encode($selectedKode) ?>;
  const currentPaket = <?= json_encode($currentPaket, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const curMapelName = <?= json_encode($curMapelName, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const soalList = <?= json_encode(array_values($soalList), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const kelasList = <?= json_encode(array_values($kelasList), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const pgCount = <?= $pgCount ?>;
  const esaiCount = <?= $esaiCount ?>;
  const pgLimit = <?= json_encode($pgLimit) ?>;
  const esaiLimit = <?= json_encode($esaiLimit) ?>;
  const pgFull = <?= json_encode($pgFull) ?>;
  const esaiFull = <?= json_encode($esaiFull) ?>;
  const allFull = <?= json_encode($allFull) ?>;

  function renderImportNotice(notice) {
    const slot = document.getElementById('cbtImportNoticeSlot');
    if (!slot) return;
    if (!notice || !notice.text) {
      slot.innerHTML = '';
      return;
    }
    const isOk = notice.tone === 'success';
    slot.innerHTML =
      '<div class="rounded-xl px-4 py-3 text-xs font-medium flex items-center justify-between gap-3 border ' +
      (isOk ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-900') + '">' +
      '<span class="flex items-center gap-2">' +
      '<i data-lucide="' + (isOk ? 'check-circle-2' : 'alert-circle') + '" class="w-4 h-4 shrink-0 ' + (isOk ? 'text-emerald-600' : 'text-amber-600') + '"></i>' +
      '<span>' + C.esc(notice.text) + '</span></span>' +
      '<button type="button" id="cbtCloseNoticeBtn" class="p-1 rounded-lg hover:bg-black/5 cursor-pointer shrink-0" aria-label="Tutup pemberitahuan"><i data-lucide="x" class="w-3.5 h-3.5"></i></button></div>';
    C.refreshIcons();
    const closeBtn = document.getElementById('cbtCloseNoticeBtn');
    if (closeBtn) closeBtn.onclick = function () { slot.innerHTML = ''; };
  }

  try {
    const savedNotice = sessionStorage.getItem('sksd_cbt_import_notice');
    if (savedNotice) {
      sessionStorage.removeItem('sksd_cbt_import_notice');
      renderImportNotice(JSON.parse(savedNotice));
    }
  } catch (_) {}

  function parseLimit(val) {
    const t = String(val ?? '').trim();
    if (!t) return null;
    const n = Number(t);
    if (!Number.isFinite(n) || n < 0) return null;
    return Math.floor(n);
  }

  function hasMathFormula(raw) {
    const s = String(raw || '');
    if (!s) return false;
    return /\$\$[\s\S]+?\$\$|\$[^$\n]+?\$|\\\([\s\S]+?\\\)|\\\[[\s\S]+?\\\]/.test(s);
  }

  let curSoalJenis = 'all';
  function applySoalFilter() {
    const inp = document.getElementById('cbtSoalSearchInput');
    const q = inp ? String(inp.value || '').trim().toLowerCase() : '';
    let visible = 0;
    document.querySelectorAll('[data-soal-card]').forEach(function (card) {
      const jenis = card.getAttribute('data-jenis') || '1';
      const hay = card.getAttribute('data-search') || '';
      const okJenis = curSoalJenis === 'all' || jenis === curSoalJenis;
      const okQ = !q || hay.includes(q);
      const show = okJenis && okQ;
      card.classList.toggle('hidden', !show);
      if (show) visible++;
    });
    const emptyBox = document.getElementById('cbtSoalEmptyFilter');
    if (emptyBox) {
      emptyBox.classList.toggle('hidden', soalList.length === 0 || visible > 0);
    }
    const visCountEl = document.getElementById('cbtSoalVisibleCount');
    if (visCountEl) {
      visCountEl.textContent = String(visible);
    }
  }

  const soalSearchInp = document.getElementById('cbtSoalSearchInput');
  if (soalSearchInp) {
    soalSearchInp.oninput = applySoalFilter;
  }
  document.querySelectorAll('[data-soal-jenis]').forEach(function (btn) {
    btn.onclick = function () {
      curSoalJenis = btn.dataset.soalJenis || 'all';
      document.querySelectorAll('[data-soal-jenis]').forEach(function (b) {
        const key = b.dataset.soalJenis || 'all';
        const active = key === curSoalJenis;
        if (!active) {
          b.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums text-slate-600 hover:text-slate-900';
        } else if (key === '1') {
          b.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums bg-white text-sky-700 shadow-xs';
        } else if (key === '2') {
          b.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums bg-white text-amber-700 shadow-xs';
        } else {
          b.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums bg-white text-indigo-700 shadow-xs';
        }
      });
      applySoalFilter();
    };
  });
  const resetSoalFilterBtn = document.getElementById('cbtResetSoalFilterBtn');
  if (resetSoalFilterBtn) {
    resetSoalFilterBtn.onclick = function () {
      if (soalSearchInp) soalSearchInp.value = '';
      curSoalJenis = 'all';
      const allBtn = document.querySelector('[data-soal-jenis="all"]');
      if (allBtn) allBtn.click();
      else applySoalFilter();
    };
  }

  const guideBox = document.getElementById('cbtImportGuideBox');
  const guideBtn = document.getElementById('cbtToggleGuideBtn');
  const guideTitle = document.getElementById('cbtGuideTitle');
  const paneDoc = document.getElementById('cbtGuidePaneDokumen');
  const paneExcel = document.getElementById('cbtGuidePaneExcel');
  if (guideBtn && guideBox) {
    guideBtn.onclick = function () {
      const hidden = guideBox.classList.toggle('hidden');
      const chev = document.getElementById('cbtGuideChevron');
      if (chev) chev.setAttribute('data-lucide', hidden ? 'chevron-down' : 'chevron-up');
      C.refreshIcons();
    };
  }
  document.querySelectorAll('[data-guide-tab]').forEach(function (btn) {
    btn.onclick = function () {
      const tab = btn.dataset.guideTab === 'excel' ? 'excel' : 'dokumen';
      const isDoc = tab === 'dokumen';
      if (paneDoc) paneDoc.classList.toggle('hidden', !isDoc);
      if (paneExcel) paneExcel.classList.toggle('hidden', isDoc);
      if (guideTitle) {
        guideTitle.innerHTML =
          '<i data-lucide="' + (isDoc ? 'file-text' : 'file-spreadsheet') + '" class="w-4 h-4 ' + (isDoc ? 'text-sky-600' : 'text-emerald-600') + '"></i>' +
          'Cara Pengisian Data Impor Soal (' + (isDoc ? 'Format Dokumen' : 'Format Excel') + ')';
      }
      document.querySelectorAll('[data-guide-tab]').forEach(function (b) {
        const key = b.dataset.guideTab;
        if (key === 'dokumen') {
          b.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors cursor-pointer ' + (isDoc ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100');
        } else {
          b.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors cursor-pointer ' + (!isDoc ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100');
        }
      });
      C.refreshIcons();
    };
  });

  function downloadSoalTemplate() {
    if (!window.XLSX) {
      renderImportNotice({ tone: 'warning', text: 'Library Excel (SheetJS) belum siap. Muat ulang halaman lalu coba lagi.' });
      return;
    }
    const sampleRows = [
      {
        'No Soal': 1, 'Jenis Soal': 'PG', 'Pertanyaan': 'Ibukota Provinsi Jawa Timur adalah...',
        'Opsi A': 'Malang', 'Opsi B': 'Surabaya', 'Opsi C': 'Kediri', 'Opsi D': 'Tulungagung', 'Opsi E': 'Blitar',
        'Kunci Jawaban': 'B', 'Pengacakan Soal': 'A', 'Acak Opsi': 'Y',
        'Gambar Soal': '', 'Gambar A': '', 'Gambar B': '', 'Gambar C': '', 'Gambar D': '', 'Gambar E': '', 'Audio Soal': '', 'Video Soal': ''
      },
      {
        'No Soal': 2, 'Jenis Soal': 'ESAI', 'Pertanyaan': 'Jelaskan secara singkat manfaat menjaga kebersihan lingkungan sekolah!',
        'Opsi A': '', 'Opsi B': '', 'Opsi C': '', 'Opsi D': '', 'Opsi E': '',
        'Kunci Jawaban': '', 'Pengacakan Soal': 'T', 'Acak Opsi': 'T',
        'Gambar Soal': '', 'Gambar A': '', 'Gambar B': '', 'Gambar C': '', 'Gambar D': '', 'Gambar E': '', 'Audio Soal': '', 'Video Soal': ''
      }
    ];
    const guideRows = [
      { Kolom: 'No Soal', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi angka urut (1, 2, 3...) atau kosongkan agar bernomor otomatis.', Contoh: '1' },
      { Kolom: 'Jenis Soal', Sifat: 'Wajib', 'Aturan Pengisian': 'Isi PG atau 1 untuk Pilihan Ganda; ESAI atau 2 untuk Soal Esai/Uraian.', Contoh: 'PG / ESAI' },
      { Kolom: 'Pertanyaan', Sifat: 'Wajib', 'Aturan Pengisian': 'Isi teks pertanyaan soal secara lengkap (baris kosong akan dilewati).', Contoh: 'Hasil dari 12 x 5 adalah...' },
      { Kolom: 'Opsi A - Opsi E', Sifat: 'Wajib untuk PG', 'Aturan Pengisian': 'Isi pilihan jawaban untuk soal PG. Opsi E boleh kosong jika memakai 4 opsi (A-D). Kosongkan semua untuk Esai.', Contoh: 'Surabaya' },
      { Kolom: 'Kunci Jawaban', Sifat: 'Wajib untuk PG', 'Aturan Pengisian': 'Isi huruf A/B/C/D/E atau angka 1/2/3/4/5 (A=1, B=2, C=3, D=4, E=5). Kosongkan untuk Esai.', Contoh: 'B atau 2' },
      { Kolom: 'Pengacakan Soal', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi A (Acak, default) atau T (Urutan Tetap).', Contoh: 'A' },
      { Kolom: 'Acak Opsi', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi Y (Acak opsi jawaban, default) atau T (Tidak acak).', Contoh: 'Y' },
      { Kolom: 'Gambar Soal / Gambar A - E', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi URL gambar atau upload gambar langsung di form Edit Soal.', Contoh: 'https://...' },
      { Kolom: 'Audio / Video Soal', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi nama file media pendukung atau URL media jika soal memiliki lampiran.', Contoh: 'audio1.mp3' }
    ];
    const wb = window.XLSX.utils.book_new();
    const wsSoal = window.XLSX.utils.json_to_sheet(sampleRows);
    wsSoal['!cols'] = [
      { wch: 10 }, { wch: 12 }, { wch: 46 }, { wch: 22 }, { wch: 22 },
      { wch: 22 }, { wch: 22 }, { wch: 22 }, { wch: 14 }, { wch: 16 },
      { wch: 12 }, { wch: 20 }, { wch: 18 }, { wch: 18 }, { wch: 18 },
      { wch: 18 }, { wch: 18 }, { wch: 16 }, { wch: 16 }
    ];
    const wsGuide = window.XLSX.utils.json_to_sheet(guideRows);
    wsGuide['!cols'] = [{ wch: 28 }, { wch: 16 }, { wch: 64 }, { wch: 28 }];
    window.XLSX.utils.book_append_sheet(wb, wsSoal, 'Template Soal');
    window.XLSX.utils.book_append_sheet(wb, wsGuide, 'Cara Pengisian');
    window.XLSX.writeFile(wb, 'Template_Soal_' + (selectedKode || 'CBT') + '.xlsx');
  }

  function downloadDokumenTemplate() {
    const kode = selectedKode || 'CBT';
    const htmlDoc =
      '<!DOCTYPE html><html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">' +
      '<head><meta charset="utf-8"><title>Template Dokumen Soal ' + C.esc(kode) + '</title></head>' +
      '<body style="font-family:Calibri,Arial,sans-serif;font-size:11pt;line-height:1.5;">' +
      '<h2>TEMPLATE DOKUMEN SOAL - PAKET ' + C.esc(kode) + '</h2>' +
      '<p><em>Cara Pengisian: Awali tiap soal dengan nomor (1., 2., ...), opsi A. sampai E. untuk Pilihan Ganda, dan baris Kunci: A/B/C/D/E. Gunakan [ESAI] untuk soal uraian. Pisahkan antar soal dengan satu baris kosong.</em></p>' +
      '<p>&nbsp;</p>' +
      '<p>1. [PG] Ibukota Provinsi Jawa Timur adalah...<br>' +
      'A. Malang<br>B. Surabaya<br>C. Kediri<br>D. Tulungagung<br>E. Blitar<br>' +
      'Kunci: B<br>Acak Soal: A<br>Acak Opsi: Y</p><p>&nbsp;</p>' +
      '<p>2. [PG] Hasil dari 12 x 5 adalah...<br>A. 50<br>B. 55<br>C. 60<br>D. 65<br>Kunci: C</p><p>&nbsp;</p>' +
      '<p>3. [ESAI] Jelaskan secara singkat manfaat menjaga kebersihan lingkungan sekolah!<br>Acak Soal: T</p>' +
      '</body></html>';
    const blob = new Blob(['\ufeff', htmlDoc], { type: 'application/msword' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'Template_Soal_' + kode + '.doc';
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  }

  function normalizeKunciVal(raw) {
    const cleaned = String(raw || '').trim().toUpperCase().replace(/[^A-E1-5]/g, '');
    const first = cleaned.charAt(0);
    const keyMap = { A: '1', B: '2', C: '3', D: '4', E: '5' };
    if (keyMap[first]) return keyMap[first];
    if (['1', '2', '3', '4', '5'].includes(first)) return first;
    return '1';
  }

  function parseTableMatrix(matrix) {
    const norm = function (val) { return String(val ?? '').trim().toLowerCase().replace(/[\s_-]+/g, ' '); };
    const findCol = function (headers, aliases) {
      for (let i = 0; i < aliases.length; i++) {
        const a = aliases[i];
        const exact = headers.findIndex(function (h) { return h === a; });
        if (exact !== -1) return exact;
      }
      return headers.findIndex(function (h) { return aliases.some(function (a) { return h.includes(a); }); });
    };

    let headerRowIdx = -1;
    for (let r = 0; r < Math.min(matrix.length, 8); r++) {
      const hdrs = (matrix[r] || []).map(norm);
      if (findCol(hdrs, ['pertanyaan', 'teks pertanyaan', 'xtanya', 'soal', 'tanya']) !== -1) {
        headerRowIdx = r;
        break;
      }
    }
    if (headerRowIdx === -1) return { items: [], skipped: 0, notFound: true };

    const headers = (matrix[headerRowIdx] || []).map(norm);
    const colNo = findCol(headers, ['no soal', 'nomer soal', 'xnomersoal', 'no']);
    const colJenis = findCol(headers, ['jenis soal', 'xjenissoal', 'jenis', 'tipe']);
    const colTanya = findCol(headers, ['pertanyaan', 'teks pertanyaan', 'xtanya', 'soal', 'tanya']);
    const colA = findCol(headers, ['opsi a', 'pilihan a', 'xjawab1', 'jawab1', 'opsi 1', 'a']);
    const colB = findCol(headers, ['opsi b', 'pilihan b', 'xjawab2', 'jawab2', 'opsi 2', 'b']);
    const colC = findCol(headers, ['opsi c', 'pilihan c', 'xjawab3', 'jawab3', 'opsi 3', 'c']);
    const colD = findCol(headers, ['opsi d', 'pilihan d', 'xjawab4', 'jawab4', 'opsi 4', 'd']);
    const colE = findCol(headers, ['opsi e', 'pilihan e', 'xjawab5', 'jawab5', 'opsi 5', 'e']);
    const colKunci = findCol(headers, ['kunci jawaban', 'xkuncijawaban', 'kunci']);
    const colAcak = findCol(headers, ['pengacakan soal', 'pengacakan', 'xacaksoal', 'acak soal', 'acak']);
    const colAcakOpsi = findCol(headers, ['acak opsi', 'xacakopsi']);
    const colGambar = findCol(headers, ['gambar soal', 'xgambartanya', 'gambar']);
    const colGambarA = findCol(headers, ['gambar opsi a', 'gambar a', 'xgambarjawab1', 'gambar jawab 1']);
    const colGambarB = findCol(headers, ['gambar opsi b', 'gambar b', 'xgambarjawab2', 'gambar jawab 2']);
    const colGambarC = findCol(headers, ['gambar opsi c', 'gambar c', 'xgambarjawab3', 'gambar jawab 3']);
    const colGambarD = findCol(headers, ['gambar opsi d', 'gambar d', 'xgambarjawab4', 'gambar jawab 4']);
    const colGambarE = findCol(headers, ['gambar opsi e', 'gambar e', 'xgambarjawab5', 'gambar jawab 5']);
    const colAudio = findCol(headers, ['audio soal', 'xaudiotanya', 'audio']);
    const colVideo = findCol(headers, ['video soal', 'xvideotanya', 'video']);

    const items = [];
    let skipped = 0;

    for (let r = headerRowIdx + 1; r < matrix.length; r++) {
      const row = matrix[r] || [];
      const tanya = colTanya !== -1 ? String(row[colTanya] ?? '').trim() : '';
      if (!tanya) {
        if (row.some(function (c) { return String(c ?? '').trim() !== ''; })) skipped++;
        continue;
      }
      const rawJenis = colJenis !== -1 ? norm(row[colJenis]) : '';
      const isEssay = rawJenis === '2' || rawJenis.includes('esai') || rawJenis.includes('essay') || rawJenis.includes('uraian');
      const jenis = isEssay ? 2 : 1;
      const normKunci = colKunci !== -1 ? normalizeKunciVal(row[colKunci]) : '1';
      const rawAcak = colAcak !== -1 ? String(row[colAcak] ?? '').trim().toUpperCase() : '';
      const xAcakSoal = (rawAcak === 'T' || rawAcak === 'TIDAK' || rawAcak === 'TETAP') ? 'T' : 'A';
      const rawAcakOpsi = colAcakOpsi !== -1 ? String(row[colAcakOpsi] ?? '').trim().toUpperCase() : '';
      const xAcakOpsi = (rawAcakOpsi === 'T' || rawAcakOpsi === 'TIDAK') ? 'T' : 'Y';
      const rawNo = colNo !== -1 ? Number(row[colNo]) : 0;

      items.push({
        XNomerSoal: Number.isFinite(rawNo) && rawNo > 0 ? Math.floor(rawNo) : undefined,
        XJenisSoal: jenis,
        XTanya: tanya,
        XJawab1: jenis === 1 && colA !== -1 ? String(row[colA] ?? '').trim() : '',
        XJawab2: jenis === 1 && colB !== -1 ? String(row[colB] ?? '').trim() : '',
        XJawab3: jenis === 1 && colC !== -1 ? String(row[colC] ?? '').trim() : '',
        XJawab4: jenis === 1 && colD !== -1 ? String(row[colD] ?? '').trim() : '',
        XJawab5: jenis === 1 && colE !== -1 ? String(row[colE] ?? '').trim() : '',
        XGambarJawab1: jenis === 1 && colGambarA !== -1 ? String(row[colGambarA] ?? '').trim() : '',
        XGambarJawab2: jenis === 1 && colGambarB !== -1 ? String(row[colGambarB] ?? '').trim() : '',
        XGambarJawab3: jenis === 1 && colGambarC !== -1 ? String(row[colGambarC] ?? '').trim() : '',
        XGambarJawab4: jenis === 1 && colGambarD !== -1 ? String(row[colGambarD] ?? '').trim() : '',
        XGambarJawab5: jenis === 1 && colGambarE !== -1 ? String(row[colGambarE] ?? '').trim() : '',
        XKunciJawaban: jenis === 1 ? normKunci : '',
        XAcakSoal: xAcakSoal,
        XAcakOpsi: xAcakOpsi,
        XGambarTanya: colGambar !== -1 ? String(row[colGambar] ?? '').trim() : '',
        XAudioTanya: colAudio !== -1 ? String(row[colAudio] ?? '').trim() : '',
        XVideoTanya: colVideo !== -1 ? String(row[colVideo] ?? '').trim() : '',
        XKodeMapel: (currentPaket && currentPaket.XKodeMapel) || '',
        XKodeKelas: (currentPaket && currentPaket.XKodeKelas) || (kelasList[0] ? kelasList[0].XKodeKelas : 'ALL'),
        XLevel: (currentPaket && currentPaket.XLevel) || (kelasList[0] ? kelasList[0].XKodeLevel : 'ALL')
      });
    }
    return { items: items, skipped: skipped, notFound: false };
  }

  function parseDocumentTextLines(lines) {
    const drafts = [];
    let current = null;
    let lastOptionIdx = 0;
    let prevBlank = true;
    let expectedNextNo = 1;

    function commitCurrent() {
      if (!current) return;
      const tanya = current.tanyaLines.join('\n').trim();
      if (!tanya) {
        current = null;
        return;
      }
      const jenis = current.explicitJenis !== undefined ? current.explicitJenis : (current.hasOptions ? 1 : 2);
      drafts.push({
        XNomerSoal: current.no,
        XJenisSoal: jenis,
        XTanya: tanya,
        XJawab1: jenis === 1 ? (current.opsi[1] || '') : '',
        XJawab2: jenis === 1 ? (current.opsi[2] || '') : '',
        XJawab3: jenis === 1 ? (current.opsi[3] || '') : '',
        XJawab4: jenis === 1 ? (current.opsi[4] || '') : '',
        XJawab5: jenis === 1 ? (current.opsi[5] || '') : '',
        XGambarJawab1: jenis === 1 ? (current.gambarOpsi[1] || '') : '',
        XGambarJawab2: jenis === 1 ? (current.gambarOpsi[2] || '') : '',
        XGambarJawab3: jenis === 1 ? (current.gambarOpsi[3] || '') : '',
        XGambarJawab4: jenis === 1 ? (current.gambarOpsi[4] || '') : '',
        XGambarJawab5: jenis === 1 ? (current.gambarOpsi[5] || '') : '',
        XKunciJawaban: jenis === 1 ? (current.kunci || '1') : '',
        XAcakSoal: current.acakSoal,
        XAcakOpsi: current.acakOpsi,
        XGambarTanya: current.gambar,
        XAudioTanya: current.audio,
        XVideoTanya: current.video,
        XKodeMapel: (currentPaket && currentPaket.XKodeMapel) || '',
        XKodeKelas: (currentPaket && currentPaket.XKodeKelas) || (kelasList[0] ? kelasList[0].XKodeKelas : 'ALL'),
        XLevel: (currentPaket && currentPaket.XLevel) || (kelasList[0] ? kelasList[0].XKodeLevel : 'ALL')
      });
      current = null;
      lastOptionIdx = 0;
    }

    for (let idx = 0; idx < lines.length; idx++) {
      const line = String(lines[idx] ?? '').replace(/\u00a0/g, ' ').trim();
      if (!line) {
        prevBlank = true;
        continue;
      }
      if (/^(cara pengisian|catatan|template dokumen soal|contoh pengisian)/i.test(line) && !current) {
        prevBlank = false;
        continue;
      }
      const explicitPrefixMatch = line.match(/^(?:no\.?|soal(?:\s+no\.?)?)\s*(\d{1,3})\s*[.):\-]?\s*(.*)$/i);
      const simpleNumMatch = line.match(/^(\d{1,3})\s*[.)]\s+(.+)$/);
      let startedNew = false;
      let qNo = 0;
      let qRest = '';

      if (explicitPrefixMatch) {
        qNo = Number(explicitPrefixMatch[1]);
        qRest = explicitPrefixMatch[2].trim();
        startedNew = true;
      } else if (simpleNumMatch) {
        qNo = Number(simpleNumMatch[1]);
        qRest = simpleNumMatch[2].trim();
        if (current === null || current.hasOptions || current.hasKunci || prevBlank || qNo === expectedNextNo || /^\[(pg|esai|essay|uraian)\]/i.test(qRest)) {
          startedNew = true;
        }
      }

      if (startedNew) {
        commitCurrent();
        let explicitJenis;
        const tagMatch = qRest.match(/^\[(pg|pilihan\s*ganda|esai|essay|uraian)\]\s*(.*)$/i);
        if (tagMatch) {
          const tag = tagMatch[1].toLowerCase();
          explicitJenis = (tag.includes('esai') || tag.includes('essay') || tag.includes('uraian')) ? 2 : 1;
          qRest = tagMatch[2].trim();
        }
        current = {
          no: qNo > 0 ? qNo : undefined,
          explicitJenis: explicitJenis,
          tanyaLines: qRest ? [qRest] : [],
          opsi: {},
          gambarOpsi: {},
          kunci: undefined,
          acakSoal: 'A',
          acakOpsi: 'Y',
          gambar: '',
          audio: '',
          video: '',
          hasOptions: false,
          hasKunci: false
        };
        if (qNo > 0) expectedNextNo = qNo + 1;
        prevBlank = false;
        continue;
      }

      prevBlank = false;
      if (!current) continue;

      const jenisMatch = line.match(/^(?:jenis(?:\s+soal)?|tipe(?:\s+soal)?)\s*[:=]\s*(.+)$/i);
      if (jenisMatch) {
        const val = jenisMatch[1].trim().toLowerCase();
        current.explicitJenis = (val === '2' || val.includes('esai') || val.includes('essay') || val.includes('uraian')) ? 2 : 1;
        lastOptionIdx = 0;
        continue;
      }
      const kunciMatch = line.match(/^(?:kunci(?:\s+jawaban)?|jawaban)\s*[:=]\s*(.+)$/i);
      if (kunciMatch) {
        current.kunci = normalizeKunciVal(kunciMatch[1]);
        current.hasKunci = true;
        lastOptionIdx = 0;
        continue;
      }
      const acakSoalMatch = line.match(/^(?:pengacakan(?:\s+soal)?|acak\s*soal)\s*[:=]\s*(.+)$/i);
      if (acakSoalMatch) {
        current.acakSoal = acakSoalMatch[1].trim().toUpperCase().startsWith('T') ? 'T' : 'A';
        lastOptionIdx = 0;
        continue;
      }
      const acakOpsiMatch = line.match(/^acak\s*opsi\s*[:=]\s*(.+)$/i);
      if (acakOpsiMatch) {
        current.acakOpsi = acakOpsiMatch[1].trim().toUpperCase().startsWith('T') ? 'T' : 'Y';
        lastOptionIdx = 0;
        continue;
      }
      const optImgMatch = line.match(/^gambar\s+(?:opsi\s+)?([A-Ea-e1-5])\s*[:=]\s*(.+)$/i);
      if (optImgMatch) {
        const rawKey = optImgMatch[1].toUpperCase();
        const gIdx = /[A-E]/.test(rawKey) ? (rawKey.charCodeAt(0) - 64) : Number(rawKey);
        if (gIdx >= 1 && gIdx <= 5) {
          current.gambarOpsi[gIdx] = optImgMatch[2].trim();
          current.hasOptions = true;
        }
        lastOptionIdx = 0;
        continue;
      }
      const mediaMatch = line.match(/^(gambar|audio|video)(?:\s+soal)?\s*[:=]\s*(.+)$/i);
      if (mediaMatch) {
        const kind = mediaMatch[1].toLowerCase();
        if (kind === 'gambar') current.gambar = mediaMatch[2].trim();
        if (kind === 'audio') current.audio = mediaMatch[2].trim();
        if (kind === 'video') current.video = mediaMatch[2].trim();
        lastOptionIdx = 0;
        continue;
      }
      const optMatch = line.match(/^([A-Ea-e])\s*[.)]\s+(.+)$/);
      if (optMatch) {
        const oIdx = optMatch[1].toUpperCase().charCodeAt(0) - 64;
        current.opsi[oIdx] = optMatch[2].trim();
        current.hasOptions = true;
        lastOptionIdx = oIdx;
        continue;
      }
      if (lastOptionIdx > 0 && current.opsi[lastOptionIdx]) {
        current.opsi[lastOptionIdx] += ' ' + line;
      } else {
        current.tanyaLines.push(line);
      }
    }
    commitCurrent();
    return drafts;
  }

  function extractFromHtmlDoc(html) {
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const tables = Array.from(doc.querySelectorAll('table'));
    for (let t = 0; t < tables.length; t++) {
      const rows = Array.from(tables[t].querySelectorAll('tr')).map(function (tr) {
        return Array.from(tr.querySelectorAll('th, td')).map(function (cell) { return (cell.textContent || '').trim(); });
      });
      if (rows.length >= 2) {
        const resTbl = parseTableMatrix(rows);
        if (!resTbl.notFound && resTbl.items.length > 0) return resTbl.items;
      }
    }
    const lines = [];
    function walk(node, olDepth) {
      const tag = node.tagName.toLowerCase();
      if (tag === 'style' || tag === 'script' || tag === 'head') return;
      if (tag === 'ol' || tag === 'ul') {
        let counter = 0;
        const listTypeAttr = (node.getAttribute('type') || '').trim();
        Array.from(node.children).forEach(function (child) {
          if (child.tagName.toLowerCase() !== 'li') { walk(child, olDepth); return; }
          counter++;
          const nestedLists = Array.from(child.children).filter(function (c) {
            const ct = c.tagName.toLowerCase();
            return ct === 'ol' || ct === 'ul';
          });
          const clone = child.cloneNode(true);
          Array.from(clone.querySelectorAll('ol, ul')).forEach(function (sub) { sub.remove(); });
          const ownText = (clone.textContent || '').replace(/\s+/g, ' ').trim();
          if (ownText) {
            const already = /^(?:\d{1,3}\s*[.)]|[A-Ea-e]\s*[.)]|no\.?\s*\d+|soal\s*\d+)/i.test(ownText);
            if (already || tag === 'ul') {
              lines.push(ownText);
            } else {
              const isLetter = olDepth > 0 || listTypeAttr === 'A' || listTypeAttr === 'a';
              const prefix = isLetter ? (String.fromCharCode(64 + Math.min(counter, 5)) + '. ') : (counter + '. ');
              lines.push(prefix + ownText);
            }
          }
          nestedLists.forEach(function (nested) { walk(nested, olDepth + 1); });
        });
        lines.push('');
        return;
      }
      if (tag === 'p' || /^h[1-6]$/.test(tag) || tag === 'blockquote' || tag === 'pre') {
        const inner = node.innerHTML.replace(/<br\s*\/?>/gi, '\n');
        const tmp = doc.createElement('div');
        tmp.innerHTML = inner;
        (tmp.textContent || '').split(/\r?\n/).forEach(function (part) { lines.push(part); });
        lines.push('');
        return;
      }
      Array.from(node.children).forEach(function (child) { walk(child, olDepth); });
    }
    if (doc.body) walk(doc.body, 0);
    return parseDocumentTextLines(lines);
  }

  function stripRtfToLines(rtf) {
    let out = '';
    let depth = 0;
    let skipDepth = -1;
    const skipDest = new Set(['fonttbl','colortbl','stylesheet','info','pict','object','header','footer','headerl','headerr','headerf','footerl','footerr','footerf']);
    let i = 0;
    while (i < rtf.length) {
      const ch = rtf[i];
      if (ch === '{') {
        depth++;
        if (rtf.slice(i + 1, i + 3) === '\\*' && skipDepth === -1) skipDepth = depth;
        i++; continue;
      }
      if (ch === '}') {
        if (depth === skipDepth) skipDepth = -1;
        depth = Math.max(0, depth - 1);
        i++; continue;
      }
      if (skipDepth !== -1) { i++; continue; }
      if (ch === '\\') {
        const next = rtf[i + 1];
        if (!next) break;
        if (next === '\\' || next === '{' || next === '}') { out += next; i += 2; continue; }
        if (next === "'") {
          const code = parseInt(rtf.slice(i + 2, i + 4), 16);
          if (!Number.isNaN(code)) out += String.fromCharCode(code);
          i += 4; continue;
        }
        if (next === '\r' || next === '\n') { out += '\n'; i += 2; continue; }
        const ctrlMatch = rtf.slice(i + 1).match(/^([a-zA-Z]+)(-?\d+)?[ ]?/);
        if (ctrlMatch) {
          const word = ctrlMatch[1].toLowerCase();
          if (skipDest.has(word)) skipDepth = depth;
          else if (word === 'par' || word === 'line') out += '\n';
          else if (word === 'tab') out += ' ';
          else if (word === 'u' && ctrlMatch[2]) {
            const uCode = Number(ctrlMatch[2]);
            out += String.fromCharCode(uCode < 0 ? uCode + 65536 : uCode);
          }
          i += 1 + ctrlMatch[0].length;
          continue;
        }
        i += 2; continue;
      }
      if (ch !== '\r' && ch !== '\n') out += ch;
      i++;
    }
    return out.split(/\r?\n/);
  }

  async function archiveImportFile(file, kodeSoal) {
    try {
      if (file.size <= 10 * 1024 * 1024) {
        const dataUrl = await new Promise(function (resolve, reject) {
          const rd = new FileReader();
          rd.onload = function () { resolve(String(rd.result || '')); };
          rd.onerror = function () { reject(new Error('Gagal membaca berkas.')); };
          rd.readAsDataURL(file);
        });
        const res = await fetch('api.php?action=discipline_evidence_upload', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify({
            filename: file.name,
            mimeType: file.type || 'application/octet-stream',
            size: file.size,
            base64Data: dataUrl,
            date: new Date().toISOString().slice(0, 10),
            className: 'BankSoal',
            studentName: kodeSoal || 'CBT'
          })
        });
        const payload = await res.json().catch(function () { return {}; });
        if (res.ok && payload && payload.ok) {
          const storedName = String((payload.attachment && payload.attachment.name) || file.name);
          void C.cbtApi('save_file', {
            method: 'POST',
            body: JSON.stringify({ XNamaFile: storedName, XFolder: 'dokumen' })
          }).catch(function () {});
          return ' File sumber berhasil diarsipkan ke Google Drive.';
        }
      }
    } catch (_) {}
    void C.cbtApi('save_file', {
      method: 'POST',
      body: JSON.stringify({ XNamaFile: file.name, XFolder: 'dokumen' })
    }).catch(function () {});
    return '';
  }

  async function handleImportExcelFile(file) {
    if (!file || !selectedKode) return;
    if (!window.XLSX) {
      renderImportNotice({ tone: 'warning', text: 'Library Excel (SheetJS) belum tersedia. Muat ulang halaman lalu coba lagi.' });
      return;
    }
    const lbl = document.getElementById('cbtImportExcelLbl');
    const txt = document.getElementById('cbtImportExcelLblTxt');
    if (lbl) lbl.classList.add('opacity-60', 'pointer-events-none');
    if (txt) txt.textContent = 'Mengimpor...';
    try {
      const buf = await file.arrayBuffer();
      const wb = window.XLSX.read(buf, { type: 'array' });
      const sheetName = wb.SheetNames.find(function (n) { return n.toLowerCase().includes('soal'); }) || wb.SheetNames[0];
      const ws = wb.Sheets[sheetName];
      const matrix = window.XLSX.utils.sheet_to_json(ws, { header: 1, defval: '' });
      const parsed = parseTableMatrix(matrix);

      if (parsed.notFound) {
        renderImportNotice({
          tone: 'warning',
          text: 'Format kolom tidak dikenali. Pastikan file memiliki kolom "Pertanyaan" (unduh Template Excel untuk format yang tepat).'
        });
        return;
      }
      if (parsed.items.length === 0) {
        renderImportNotice({ tone: 'warning', text: 'Tidak ditemukan baris soal yang valid pada file "' + file.name + '".' });
        return;
      }

      const result = await C.cbtApi('import_soal', {
        method: 'POST',
        body: JSON.stringify({ XKodeSoal: selectedKode, items: parsed.items })
      });
      const archiveNote = await archiveImportFile(file, selectedKode);
      const limitNote = result && result.skippedByLimit > 0
        ? ' ' + result.skippedByLimit + ' soal dilewati karena melebihi batas soal terbuat paket.'
        : '';
      const notice = {
        tone: (result && result.skippedByLimit > 0) ? 'warning' : 'success',
        text: 'Berhasil mengimpor ' + ((result && result.insertedCount) || parsed.items.length) + ' butir soal dari Excel ke paket ' + selectedKode +
          (parsed.skipped > 0 ? ' (' + parsed.skipped + ' baris kosong/tanpa pertanyaan dilewati)' : '') + '.' + limitNote + archiveNote
      };
      try { sessionStorage.setItem('sksd_cbt_import_notice', JSON.stringify(notice)); } catch (_) {}
      window.location.reload();
    } catch (err) {
      renderImportNotice({
        tone: 'warning',
        text: (err && err.message) || 'Gagal membaca file Excel. Pastikan format file .xlsx, .xls, atau .csv valid.'
      });
    } finally {
      if (lbl) lbl.classList.remove('opacity-60', 'pointer-events-none');
      if (txt) txt.textContent = 'Impor Excel';
    }
  }

  async function handleImportDokumenFile(file) {
    if (!file || !selectedKode) return;
    const lbl = document.getElementById('cbtImportDocLbl');
    const txt = document.getElementById('cbtImportDocLblTxt');
    if (lbl) lbl.classList.add('opacity-60', 'pointer-events-none');
    if (txt) txt.textContent = 'Mengimpor...';
    try {
      const lower = file.name.toLowerCase();
      const buf = await file.arrayBuffer();
      const headBytes = new Uint8Array(buf.slice(0, 8));
      const isZip = headBytes[0] === 0x50 && headBytes[1] === 0x4b;
      let items = [];

      if (lower.endsWith('.docx') || isZip) {
        if (!window.mammoth) {
          renderImportNotice({ tone: 'warning', text: 'Library pembaca dokumen Word (.docx) belum siap. Muat ulang halaman lalu coba lagi.' });
          return;
        }
        const htmlRes = await window.mammoth.convertToHtml({ arrayBuffer: buf });
        items = extractFromHtmlDoc(htmlRes.value || '');
        if (items.length === 0) {
          const rawRes = await window.mammoth.extractRawText({ arrayBuffer: buf });
          items = parseDocumentTextLines((rawRes.value || '').split(/\r?\n/));
        }
      } else {
        const text = new TextDecoder('utf-8', { fatal: false }).decode(buf);
        if (lower.endsWith('.rtf') || text.trimStart().startsWith('{\\rtf')) {
          items = parseDocumentTextLines(stripRtfToLines(text));
        } else if (lower.endsWith('.html') || lower.endsWith('.htm') || (lower.endsWith('.doc') && /<\s*(?:html|body|table|p|div)\b/i.test(text))) {
          items = extractFromHtmlDoc(text);
        } else if (lower.endsWith('.doc') && headBytes[0] === 0xd0 && headBytes[1] === 0xcf) {
          renderImportNotice({ tone: 'warning', text: 'File .doc biner lama (Word 97-2003) tidak dapat dibaca langsung di browser. Simpan ulang sebagai .docx atau .txt/.rtf terlebih dahulu.' });
          return;
        } else {
          items = parseDocumentTextLines(text.split(/\r?\n/));
        }
      }

      if (items.length === 0) {
        renderImportNotice({
          tone: 'warning',
          text: 'Tidak ditemukan butir soal bernomor (misal "1. ...") atau tabel soal pada dokumen "' + file.name + '". Lihat Cara Pengisian untuk contoh formatnya.'
        });
        if (guideBox) guideBox.classList.remove('hidden');
        return;
      }

      const result = await C.cbtApi('import_soal', {
        method: 'POST',
        body: JSON.stringify({ XKodeSoal: selectedKode, items: items })
      });
      const archiveNote = await archiveImportFile(file, selectedKode);
      const limitNote = result && result.skippedByLimit > 0
        ? ' ' + result.skippedByLimit + ' soal dilewati karena melebihi batas soal terbuat paket.'
        : '';
      const notice = {
        tone: (result && result.skippedByLimit > 0) ? 'warning' : 'success',
        text: 'Berhasil mengimpor ' + ((result && result.insertedCount) || items.length) + ' butir soal dari dokumen "' + file.name + '" ke paket ' + selectedKode + '.' + limitNote + archiveNote
      };
      try { sessionStorage.setItem('sksd_cbt_import_notice', JSON.stringify(notice)); } catch (_) {}
      window.location.reload();
    } catch (err) {
      renderImportNotice({
        tone: 'warning',
        text: (err && err.message) || 'Gagal membaca file dokumen. Pastikan format file .docx, .doc (Word HTML), .rtf, atau .txt valid.'
      });
    } finally {
      if (lbl) lbl.classList.remove('opacity-60', 'pointer-events-none');
      if (txt) txt.textContent = 'Impor Dokumen';
    }
  }

  const dlDocBtn = document.getElementById('cbtDownloadDocBtn');
  if (dlDocBtn) dlDocBtn.onclick = downloadDokumenTemplate;
  const dlDocGuideBtn = document.getElementById('cbtDownloadDocGuideBtn');
  if (dlDocGuideBtn) dlDocGuideBtn.onclick = downloadDokumenTemplate;
  const impDocInput = document.getElementById('cbtImportDocInput');
  if (impDocInput) {
    impDocInput.onchange = function (ev) {
      const f = ev.target.files && ev.target.files[0];
      ev.target.value = '';
      if (f) void handleImportDokumenFile(f);
    };
  }
  const dlBtn = document.getElementById('cbtDownloadTemplateBtn');
  if (dlBtn) dlBtn.onclick = downloadSoalTemplate;
  const dlGuideBtn = document.getElementById('cbtDownloadTemplateGuideBtn');
  if (dlGuideBtn) dlGuideBtn.onclick = downloadSoalTemplate;
  const impInput = document.getElementById('cbtImportExcelInput');
  if (impInput) {
    impInput.onchange = function (ev) {
      const f = ev.target.files && ev.target.files[0];
      ev.target.value = '';
      if (f) void handleImportExcelFile(f);
    };
  }

  function normWeights(pilRaw, esaiRaw) {
    const p = Number(pilRaw);
    const e = Number(esaiRaw);
    const hp = pilRaw !== null && pilRaw !== undefined && pilRaw !== '' && Number.isFinite(p);
    const he = esaiRaw !== null && esaiRaw !== undefined && esaiRaw !== '' && Number.isFinite(e);
    if (!hp && !he) return { pil: 70, esai: 30 };
    if (hp && !he) {
      const pil = Math.max(0, Math.min(100, Math.round(p)));
      return { pil: pil, esai: 100 - pil };
    }
    if (!hp && he) {
      const esai = Math.max(0, Math.min(100, Math.round(e)));
      return { pil: 100 - esai, esai: esai };
    }
    const sum = p + e;
    if (sum === 100 && p >= 0 && e >= 0) return { pil: Math.round(p), esai: Math.round(e) };
    if (sum > 0 && p >= 0 && e >= 0) {
      const pil = Math.max(0, Math.min(100, Math.round((p / sum) * 100)));
      return { pil: pil, esai: 100 - pil };
    }
    return { pil: 70, esai: 30 };
  }

  function buildBobotSectionHtml(pilId, esaiId, totalId, barPilId, barEsaiId, lblPilId, lblEsaiId, presetAttr, initPil, initEsai, noteText) {
    const presets = [[100, 0], [80, 20], [70, 30], [60, 40], [50, 50]];
    const presetHtml = presets.map(function (pair) {
      const active = Math.round(initPil) === pair[0] && Math.round(initEsai) === pair[1];
      return '<button type="button" ' + presetAttr + '="' + pair[0] + ',' + pair[1] + '" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold tabular-nums transition-colors cursor-pointer ' +
        (active ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 hover:text-indigo-700') +
        '">' + pair[0] + '/' + pair[1] + '</button>';
    }).join('');
    return '<div class="bg-gradient-to-br from-violet-50/80 via-indigo-50/50 to-sky-50/70 border border-violet-200/80 rounded-xl p-4 space-y-3">' +
      '<div class="flex flex-wrap items-center justify-between gap-2">' +
      '<div><div class="text-xs font-bold text-violet-950">Bobot Penilaian (PG vs Isian)</div>' +
      '<p class="text-[11px] text-violet-800/80">' + C.esc(noteText) + '</p></div>' +
      '<span id="' + totalId + '" class="text-xs font-bold tabular-nums text-emerald-700">Total: ' + Math.round(initPil + initEsai) + '%</span></div>' +
      '<div class="flex flex-wrap items-center gap-1.5">' + presetHtml + '</div>' +
      '<div class="grid grid-cols-2 gap-2.5">' +
      '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Bobot PG (%)</label>' +
      '<input type="number" min="0" max="100" id="' + pilId + '" value="' + initPil + '" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm font-semibold text-slate-800 tabular-nums outline-none"></div>' +
      '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Bobot Isian / Esai (%)</label>' +
      '<input type="number" min="0" max="100" id="' + esaiId + '" value="' + initEsai + '" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm font-semibold text-slate-800 tabular-nums outline-none"></div></div>' +
      '<div class="h-2 w-full rounded-full bg-slate-200/80 overflow-hidden flex">' +
      '<div id="' + barPilId + '" class="h-full bg-gradient-to-r from-indigo-500 to-cyan-500 transition-all duration-200" style="width:' + initPil + '%"></div>' +
      '<div id="' + barEsaiId + '" class="h-full bg-gradient-to-r from-amber-400 to-orange-500 transition-all duration-200" style="width:' + initEsai + '%"></div></div>' +
      '<div class="flex items-center justify-between text-[11px] font-medium tabular-nums">' +
      '<span id="' + lblPilId + '" class="text-indigo-700">PG ' + initPil + '%</span>' +
      '<span id="' + lblEsaiId + '" class="text-amber-700">Isian ' + initEsai + '%</span></div></div>';
  }

  function wireBobotControls(pilId, esaiId, totalId, barPilId, barEsaiId, lblPilId, lblEsaiId, presetAttr, saveBtnId) {
    const pilInp = document.getElementById(pilId);
    const esaiInp = document.getElementById(esaiId);
    const totalEl = document.getElementById(totalId);
    const barPil = document.getElementById(barPilId);
    const barEsai = document.getElementById(barEsaiId);
    const lblPil = document.getElementById(lblPilId);
    const lblEsai = document.getElementById(lblEsaiId);
    const saveBtn = saveBtnId ? document.getElementById(saveBtnId) : null;
    if (!pilInp || !esaiInp) return;

    function syncVisual() {
      const pRaw = pilInp.value.trim();
      const eRaw = esaiInp.value.trim();
      const p = Number(pRaw);
      const e = Number(eRaw);
      const tot = (Number.isFinite(p) ? p : 0) + (Number.isFinite(e) ? e : 0);
      const valid = pRaw !== '' && eRaw !== '' && Number.isFinite(p) && Number.isFinite(e) && p >= 0 && e >= 0 && Math.round(tot) === 100;
      const pct = valid ? Math.max(0, Math.min(100, Math.round(p))) : (tot > 0 ? Math.max(0, Math.min(100, Math.round((Math.max(0, p) / tot) * 100))) : 70);
      if (totalEl) {
        totalEl.textContent = 'Total: ' + Math.round(tot) + '%';
        totalEl.className = 'text-xs font-bold tabular-nums ' + (valid ? 'text-emerald-700' : 'text-rose-600');
      }
      if (barPil) barPil.style.width = pct + '%';
      if (barEsai) barEsai.style.width = (100 - pct) + '%';
      if (lblPil) lblPil.textContent = 'PG ' + Math.max(0, Math.round(p || 0)) + '%';
      if (lblEsai) lblEsai.textContent = 'Isian ' + Math.max(0, Math.round(e || 0)) + '%';
      if (saveBtn) saveBtn.disabled = !valid;
      document.querySelectorAll('[' + presetAttr + ']').forEach(function (b) {
        const parts = String(b.getAttribute(presetAttr) || '').split(',');
        const active = Math.round(p) === Number(parts[0]) && Math.round(e) === Number(parts[1]) && valid;
        b.className = 'px-2.5 py-1 rounded-lg text-[11px] font-semibold tabular-nums transition-colors cursor-pointer ' +
          (active ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 hover:text-indigo-700');
      });
    }

    pilInp.oninput = function () {
      if (pilInp.value.trim() !== '') {
        const v = Math.max(0, Math.min(100, Math.round(Number(pilInp.value) || 0)));
        pilInp.value = String(v);
        esaiInp.value = String(100 - v);
      }
      syncVisual();
    };
    esaiInp.oninput = function () {
      if (esaiInp.value.trim() !== '') {
        const v = Math.max(0, Math.min(100, Math.round(Number(esaiInp.value) || 0)));
        esaiInp.value = String(v);
        pilInp.value = String(100 - v);
      }
      syncVisual();
    };
    document.querySelectorAll('[' + presetAttr + ']').forEach(function (b) {
      b.onclick = function () {
        const parts = String(b.getAttribute(presetAttr) || '').split(',');
        pilInp.value = parts[0] || '70';
        esaiInp.value = parts[1] || '30';
        syncVisual();
      };
    });
    syncVisual();
  }

  function openEditPaketModal() {
    if (!currentPaket) return;
    const slot = document.getElementById('cbtEditPaketModalSlot');
    if (!slot) return;
    const w = normWeights(currentPaket.XPersenPil, currentPaket.XPersenEsai);
    slot.innerHTML =
      '<div class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4">' +
      '<form id="cbtEditPaketForm" class="bg-white rounded-2xl shadow-xl max-w-xl w-full max-h-[92vh] flex flex-col overflow-hidden">' +
      '<div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">' +
      '<div><h3 class="font-bold text-base text-slate-900 font-display">Pengaturan Paket, Batas Soal &amp; Bobot</h3>' +
      '<p class="text-xs text-slate-500 mt-0.5">Paket <span class="font-mono font-semibold text-indigo-700">' + C.esc(currentPaket.XKodeSoal) + '</span></p></div>' +
      '<button type="button" id="cbtCloseEditPaketModal" class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer" aria-label="Tutup modal"><i data-lucide="x" class="w-4 h-4"></i></button></div>' +
      '<div class="p-6 space-y-4 overflow-y-auto">' +
      '<div id="cbtEditPaketErr" class="hidden rounded-xl px-3.5 py-2.5 text-xs font-medium bg-rose-50 border border-rose-200 text-rose-700 flex items-center gap-2"><i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i><span></span></div>' +
      '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">' +
      '<div class="sm:col-span-2"><label class="block text-xs font-medium text-slate-600 mb-1.5">Nama Paket Soal</label>' +
      '<input type="text" id="cbtEditPaketNama" required value="' + C.esc(currentPaket.XPaketSoal || '') + '" class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none"></div>' +
      '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Status Paket</label>' +
      '<select id="cbtEditPaketStatus" class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' +
      '<option value="Y"' + (currentPaket.XStatusSoal !== 'N' ? ' selected' : '') + '>Aktif</option>' +
      '<option value="N"' + (currentPaket.XStatusSoal === 'N' ? ' selected' : '') + '>Nonaktif</option></select></div></div>' +
      buildBobotSectionHtml('cbtEditBobotPg', 'cbtEditBobotIsian', 'cbtEditBobotTotal', 'cbtEditBobotBarPg', 'cbtEditBobotBarIsian', 'cbtEditBobotLblPg', 'cbtEditBobotLblIsian', 'data-edit-bobot-preset', w.pil, w.esai, 'Total harus 100%. Perubahan bobot otomatis menghitung ulang nilai akhir siswa pada paket ini.') +
      '<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">' +
      '<div class="bg-slate-50/80 border border-slate-200/80 rounded-xl p-3.5 space-y-2.5">' +
      '<div class="text-xs font-bold text-slate-800">Batas Soal Terbuat (Maks)</div>' +
      '<p class="text-[11px] text-slate-500">Membatasi jumlah soal PG dan Isian/Esai yang dapat dibuat atau diimpor. Kosongkan untuk tanpa batas.</p>' +
      '<div class="grid grid-cols-2 gap-2.5">' +
      '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Maks PG Terbuat</label>' +
      '<input type="number" min="0" id="cbtEditPaketBatasPg" value="' + C.esc(currentPaket.XBatasPilGanda ?? '') + '" placeholder="Tanpa batas" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 tabular-nums outline-none"></div>' +
      '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Maks Isian Terbuat</label>' +
      '<input type="number" min="0" id="cbtEditPaketBatasIsian" value="' + C.esc(currentPaket.XBatasEsai ?? '') + '" placeholder="Tanpa batas" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 tabular-nums outline-none"></div>' +
      '</div></div>' +
      '<div class="bg-indigo-50/50 border border-indigo-200/80 rounded-xl p-3.5 space-y-2.5">' +
      '<div class="text-xs font-bold text-indigo-950">Soal Ditampilkan (Saat Ujian)</div>' +
      '<p class="text-[11px] text-indigo-700/80">Menentukan jumlah soal PG dan Isian/Esai yang tampil ke siswa saat ujian. Kosongkan untuk tampil semua.</p>' +
      '<div class="grid grid-cols-2 gap-2.5">' +
      '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Tampil PG</label>' +
      '<input type="number" min="0" id="cbtEditPaketTampilPg" value="' + C.esc(currentPaket.XTampilPilGanda ?? '') + '" placeholder="Semua" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 tabular-nums outline-none"></div>' +
      '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Tampil Isian</label>' +
      '<input type="number" min="0" id="cbtEditPaketTampilIsian" value="' + C.esc(currentPaket.XTampilEsai ?? '') + '" placeholder="Semua" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 tabular-nums outline-none"></div>' +
      '</div></div></div></div>' +
      '<div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex justify-end gap-2.5 shrink-0">' +
      '<button type="button" id="cbtCancelEditPaketModal" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200/70 rounded-xl transition-colors cursor-pointer">Batal</button>' +
      '<button type="submit" id="cbtSaveEditPaketBtn" class="inline-flex items-center justify-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60">Simpan Pengaturan</button>' +
      '</div></form></div>';
    C.refreshIcons();
    wireBobotControls('cbtEditBobotPg', 'cbtEditBobotIsian', 'cbtEditBobotTotal', 'cbtEditBobotBarPg', 'cbtEditBobotBarIsian', 'cbtEditBobotLblPg', 'cbtEditBobotLblIsian', 'data-edit-bobot-preset', 'cbtSaveEditPaketBtn');

    const closeModal = function () { slot.innerHTML = ''; };
    document.getElementById('cbtCloseEditPaketModal').onclick = closeModal;
    document.getElementById('cbtCancelEditPaketModal').onclick = closeModal;
    document.getElementById('cbtEditPaketForm').onsubmit = async function (e) {
      e.preventDefault();
      const saveBtn = document.getElementById('cbtSaveEditPaketBtn');
      const errBox = document.getElementById('cbtEditPaketErr');
      if (errBox) errBox.classList.add('hidden');
      const pil = Number((document.getElementById('cbtEditBobotPg') || {}).value);
      const esai = Number((document.getElementById('cbtEditBobotIsian') || {}).value);
      if (!Number.isFinite(pil) || !Number.isFinite(esai) || pil < 0 || esai < 0 || Math.round(pil + esai) !== 100) {
        if (errBox) {
          const sp = errBox.querySelector('span');
          if (sp) sp.textContent = 'Total bobot penilaian PG dan Isian harus tepat 100%.';
          errBox.classList.remove('hidden');
        }
        return;
      }
      if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Menyimpan...'; }
      try {
        await C.cbtApi('update_paketsoal', {
          method: 'POST',
          body: JSON.stringify({
            Urut: currentPaket.Urut,
            XPaketSoal: document.getElementById('cbtEditPaketNama').value.trim(),
            XStatusSoal: document.getElementById('cbtEditPaketStatus').value === 'N' ? 'N' : 'Y',
            XBatasPilGanda: parseLimit(document.getElementById('cbtEditPaketBatasPg').value),
            XBatasEsai: parseLimit(document.getElementById('cbtEditPaketBatasIsian').value),
            XTampilPilGanda: parseLimit(document.getElementById('cbtEditPaketTampilPg').value),
            XTampilEsai: parseLimit(document.getElementById('cbtEditPaketTampilIsian').value),
            XPersenPil: Math.round(pil),
            XPersenEsai: 100 - Math.round(pil)
          })
        });
        C.cbtReloadWithFlash('Pengaturan batas soal & bobot penilaian paket berhasil disimpan.');
      } catch (err) {
        if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Simpan Pengaturan'; }
        if (errBox) {
          const sp = errBox.querySelector('span');
          if (sp) sp.textContent = (err && err.message) || 'Gagal menyimpan pengaturan paket.';
          errBox.classList.remove('hidden');
        }
      }
    };
  }

  const openLimitsHeaderBtn = document.getElementById('cbtOpenEditPaketLimits');
  if (openLimitsHeaderBtn) openLimitsHeaderBtn.onclick = openEditPaketModal;

  function extractCbtDriveFileId(raw) {
    const s = String(raw || '').trim();
    const m1 = s.match(/[?&]id=([A-Za-z0-9_-]+)/i);
    if (m1 && m1[1] && s.indexOf('media_drive_file') !== -1) return m1[1];
    const m2 = s.match(/\/api\/media-library\/drive\/([A-Za-z0-9_-]+)/i);
    if (m2 && m2[1]) return m2[1];
    return '';
  }

  function cbtReadFileAsDataUrl(file) {
    return new Promise(function (resolve, reject) {
      const reader = new FileReader();
      reader.onload = function (ev) {
        const res = ev && ev.target ? String(ev.target.result || '') : '';
        if (!res) reject(new Error('Gagal membaca berkas gambar.'));
        else resolve(res);
      };
      reader.onerror = function () {
        reject(new Error('Gagal membaca berkas dari perangkat.'));
      };
      reader.readAsDataURL(file);
    });
  }

  async function cbtUploadImageToDrive(file, prefix) {
    const okType = /^image\/(png|jpeg|jpg|webp|gif)$/i.test(file.type || '') || /\.(png|jpe?g|webp|gif)$/i.test(file.name || '');
    if (!okType) throw new Error('Format gambar harus PNG, JPG, WEBP, atau GIF.');
    if (file.size > 4.5 * 1024 * 1024) throw new Error('Ukuran gambar maksimal 4,5 MB.');
    const dataUrl = await cbtReadFileAsDataUrl(file);
    const safeName = (prefix + '_' + (file.name || 'gambar.png')).replace(/[^a-zA-Z0-9._-]+/g, '_');
    if (typeof SKSD === 'undefined' || !SKSD || typeof SKSD.post !== 'function') {
      throw new Error('Helper API Google Drive belum tersedia.');
    }
    const res = await SKSD.post('media_upload', {
      filename: safeName,
      dataUrl: dataUrl,
      category: 'cbt',
    });
    if (!res || !res.ok || !res.item || !res.item.url) {
      throw new Error((res && res.error) || 'Gagal mengunggah gambar ke Google Drive.');
    }
    return res.item;
  }

  function renderImageInputCard(targetId, urlVal, labelText, compact) {
    const clean = String(urlVal || '').trim();
    const previewUrl = (C.normalizeMediaUrl ? C.normalizeMediaUrl(clean) : clean);
    const show = previewUrl && C.isSafeMediaUrl(previewUrl);
    const driveId = extractCbtDriveFileId(clean);
    const wrapCls = compact ? 'space-y-2' : 'space-y-2 bg-slate-50/80 border border-slate-200/80 rounded-xl p-3.5';
    const lblCls = compact ? 'text-[11px] font-medium text-slate-600' : 'text-xs font-semibold text-slate-700';
    const imgCls = compact ? 'h-16 max-w-[160px]' : 'h-28 max-w-[260px]';
    const driveBadge = '<div id="' + C.esc(targetId) + '_drive" class="' + (driveId ? 'flex' : 'hidden') + ' flex-col gap-1 text-[11px]">' +
      '<span class="inline-flex items-center gap-1 font-medium text-emerald-700"><i data-lucide="cloud" class="w-3.5 h-3.5 shrink-0"></i><span>Tersimpan di Google Drive</span></span>' +
      '<a href="' + (driveId ? ('https://drive.google.com/file/d/' + encodeURIComponent(driveId) + '/view') : '#') + '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-indigo-600 hover:underline font-medium"><span>Buka di Drive</span><i data-lucide="external-link" class="w-3 h-3"></i></a>' +
      '</div>';
    return '<div class="' + wrapCls + '" data-img-field="' + C.esc(targetId) + '">' +
      '<div class="flex flex-wrap items-center justify-between gap-2">' +
      '<span class="' + lblCls + '">' + C.esc(labelText) + '</span>' +
      '<div class="flex flex-wrap items-center gap-1.5">' +
      '<button type="button" data-open-drive-gallery="' + C.esc(targetId) + '" data-drive-label="' + C.esc(labelText) + '" class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg border bg-white hover:bg-indigo-50 border-indigo-200 text-indigo-700 transition-colors whitespace-nowrap shrink-0 cursor-pointer">' +
      '<i data-lucide="folder-open" class="w-3.5 h-3.5"></i><span>' + (compact ? 'Galeri' : 'Galeri Drive') + '</span></button>' +
      '<label class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg border bg-indigo-50 hover:bg-indigo-100 border-indigo-200 text-indigo-700 transition-colors whitespace-nowrap shrink-0 cursor-pointer">' +
      '<i data-lucide="image-plus" class="w-3.5 h-3.5"></i><span class="cbt-upload-lbl">Upload ke Drive</span>' +
      '<input type="file" data-upload-target="' + C.esc(targetId) + '" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden"></label>' +
      '<button type="button" data-ask-clear-img="' + C.esc(targetId) + '" title="Hapus gambar" aria-label="Hapus gambar" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer ' + (clean ? '' : 'hidden') + '"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>' +
      '</div></div>' +
      '<div id="' + C.esc(targetId) + '_confirm" class="hidden flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-xs">' +
      '<span class="font-medium text-rose-800">Hapus ' + C.esc(labelText.toLowerCase()) + ' ini dari butir soal?</span>' +
      '<div class="flex items-center gap-1.5">' +
      '<button type="button" data-cancel-clear-img="' + C.esc(targetId) + '" class="px-2.5 py-1 text-[11px] font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 rounded-lg cursor-pointer">Batal</button>' +
      '<button type="button" data-do-clear-img="' + C.esc(targetId) + '" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg cursor-pointer">Ya, Hapus</button>' +
      '</div></div>' +
      '<input type="text" id="' + C.esc(targetId) + '" value="' + C.esc(previewUrl) + '" placeholder="URL gambar Google Drive atau klik Upload ke Drive..." class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 ' + (compact ? 'py-1.5' : 'py-2') + ' text-xs text-slate-800 placeholder:text-slate-400 outline-none transition-all">' +
      '<div id="' + C.esc(targetId) + '_err" class="hidden text-[11px] font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2.5 py-1.5 flex items-start gap-1.5"><i data-lucide="alert-circle" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i><span></span></div>' +
      '<div id="' + C.esc(targetId) + '_prev" class="flex flex-wrap items-center gap-3 pt-1 ' + (clean ? '' : 'hidden') + '">' +
      (show
        ? '<img src="' + C.esc(previewUrl) + '" alt="' + C.esc(labelText) + '" referrerpolicy="no-referrer" class="' + imgCls + ' rounded-lg border border-slate-200 bg-white object-contain" onerror="this.style.display=\'none\';if(this.nextElementSibling)this.nextElementSibling.style.display=\'inline-flex\';">' +
          '<span style="display:none" class="text-[11px] font-mono text-slate-500 bg-white border border-slate-200 px-2.5 py-1 rounded-lg truncate max-w-full">' + C.esc(previewUrl) + '</span>'
        : '<img src="" alt="' + C.esc(labelText) + '" referrerpolicy="no-referrer" class="' + imgCls + ' rounded-lg border border-slate-200 bg-white object-contain hidden" onerror="this.style.display=\'none\';">' +
          '<span class="text-[11px] font-mono text-slate-500 bg-white border border-slate-200 px-2.5 py-1 rounded-lg truncate max-w-full">' + C.esc(clean) + '</span>') +
      driveBadge +
      '</div></div>';
  }

  function openSoalModal(es) {
    const slot = document.getElementById('cbtSoalModalSlot');
    if (!slot || !es) return;
    const esJenisCur = Number(es.XJenisSoal || 1);
    const esOrigJenis = es.Urut ? Number((soalList.find(function (x) { return Number(x.Urut) === Number(es.Urut); }) || {}).XJenisSoal || 1) : null;
    const esTypeIsFull = Boolean((esJenisCur === 1 && pgFull && esOrigJenis !== 1) || (esJenisCur === 2 && esaiFull && esOrigJenis !== 2));

    slot.innerHTML =
      '<div class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4">' +
      '<form id="cbtSoalForm" class="bg-white rounded-2xl shadow-xl max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden">' +
      '<div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">' +
      '<h3 class="font-bold text-base text-slate-900 font-display">' + (es.Urut ? 'Edit Soal No. ' + C.esc(es.XNomerSoal) : 'Tambah Butir Soal Baru') + '</h3>' +
      '<button type="button" id="cbtCloseSoalModal" class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer" aria-label="Tutup modal"><i data-lucide="x" class="w-4 h-4"></i></button></div>' +
      '<div class="p-6 space-y-4 overflow-y-auto flex-1">' +
      '<div id="cbtSoalFormErr" class="hidden rounded-xl px-4 py-2.5 text-xs font-medium bg-rose-50 border border-rose-200 text-rose-700 flex items-center gap-2"><i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i><span></span></div>' +
      '<div id="cbtSoalFullWarn" class="' + (esTypeIsFull ? '' : 'hidden ') + 'rounded-xl px-4 py-2.5 text-xs font-medium bg-amber-50 border border-amber-200 text-amber-800 flex items-center gap-2"><i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i><span>Batas soal ' + (esJenisCur === 1 ? ('PG (' + pgCount + '/' + pgLimit + ')') : ('Isian (' + esaiCount + '/' + esaiLimit + ')')) + ' sudah tercapai pada paket ini.</span></div>' +
      '<div class="grid grid-cols-1 sm:grid-cols-4 gap-3">' +
      '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Jenis Soal</label>' +
      '<select id="cbtFormJenis" class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' +
      '<option value="1"' + (esJenisCur !== 2 ? ' selected' : '') + '>Pilihan Ganda</option>' +
      '<option value="2"' + (esJenisCur === 2 ? ' selected' : '') + '>Esai / Uraian</option></select></div>' +
      '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Pengacakan Soal</label>' +
      '<select id="cbtFormAcak" class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' +
      '<option value="A"' + (es.XAcakSoal !== 'T' ? ' selected' : '') + '>Acak</option>' +
      '<option value="T"' + (es.XAcakSoal === 'T' ? ' selected' : '') + '>Urutan Tetap</option></select></div>' +
      '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Acak Opsi &amp; Kunci</label>' +
      '<select id="cbtFormAcakOpsi"' + (esJenisCur === 2 ? ' disabled' : '') + ' class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none disabled:opacity-60 disabled:cursor-not-allowed">' +
      '<option value="Y"' + (es.XAcakOpsi !== 'T' ? ' selected' : '') + '>Acak</option>' +
      '<option value="T"' + (es.XAcakOpsi === 'T' ? ' selected' : '') + '>Tidak Diacak (Tetap)</option></select></div>' +
      '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Kunci Jawaban</label>' +
      '<select id="cbtFormKunci"' + (esJenisCur === 2 ? ' disabled' : '') + ' class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none disabled:opacity-60 disabled:cursor-not-allowed">' +
      ['1', '2', '3', '4', '5'].map(function (k, idx) { return '<option value="' + k + '"' + (String(es.XKunciJawaban || '1') === k ? ' selected' : '') + '>Opsi ' + k + ' (' + String.fromCharCode(65 + idx) + ')</option>'; }).join('') +
      '</select></div></div>' +
      '<div class="space-y-2">' +
      '<div class="flex flex-wrap items-center justify-between gap-2">' +
      '<label class="text-xs font-medium text-slate-600">Teks Pertanyaan</label>' +
      '<button type="button" id="cbtEqBtnTanya" class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer whitespace-nowrap"><i data-lucide="sigma" class="w-3.5 h-3.5"></i> Sisipkan Rumus (Equation)</button></div>' +
      '<textarea id="cbtFormTanya" rows="4" required placeholder="Tuliskan pertanyaan... Gunakan tombol Sisipkan Rumus atau tulis $...$ untuk rumus matematika." class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 outline-none transition-all">' + C.esc(es.XTanya || '') + '</textarea>' +
      '<div id="cbtFormTanyaPreview" class="bg-indigo-50/50 border border-indigo-200/80 rounded-xl px-4 py-3 space-y-1' + (hasMathFormula(es.XTanya) ? '' : ' hidden') + '">' +
      '<div class="text-[11px] font-semibold text-indigo-700">Pratinjau Tampilan Soal (Equation)</div>' +
      '<div id="cbtFormTanyaPreviewBody" class="text-sm text-slate-900 leading-relaxed whitespace-pre-wrap">' + (hasMathFormula(es.XTanya) ? C.renderMathText(es.XTanya || '') : '') + '</div></div></div>' +
      renderImageInputCard('cbtFormGambar', es.XGambarTanya || '', 'Gambar Soal', false) +
      '<div class="grid sm:grid-cols-2 gap-2.5 bg-slate-50/60 border border-slate-200/70 rounded-xl p-3">' +
      '<div><label class="block text-[11px] font-medium text-slate-600 mb-1">Audio Soal (opsional)</label><div class="flex gap-1.5"><input type="text" id="cbtFormAudio" value="' + C.esc(es.XAudioTanya || '') + '" placeholder="URL / upload" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs outline-none"><label class="px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 text-[11px] font-semibold rounded-lg cursor-pointer shrink-0">Upload<input type="file" data-upload-target="cbtFormAudio" accept="audio/*" class="hidden"></label></div></div>' +
      '<div><label class="block text-[11px] font-medium text-slate-600 mb-1">Video Soal (opsional)</label><div class="flex gap-1.5"><input type="text" id="cbtFormVideo" value="' + C.esc(es.XVideoTanya || '') + '" placeholder="URL / upload" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs outline-none"><label class="px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 text-[11px] font-semibold rounded-lg cursor-pointer shrink-0">Upload<input type="file" data-upload-target="cbtFormVideo" accept="video/*" class="hidden"></label></div></div></div>' +
      '<div id="cbtFormPgFields" class="space-y-3 ' + (esJenisCur === 2 ? 'hidden' : '') + '">' +
      '<div class="text-xs font-bold text-slate-700 pt-1">Pilihan Jawaban, Rumus &amp; Gambar Opsi A&ndash;E</div>' +
      '<div class="grid sm:grid-cols-2 gap-3">' +
      [1, 2, 3, 4, 5].map(function (n) {
        const l = String.fromCharCode(64 + n);
        const optVal = es['XJawab' + n] || '';
        const optImg = es['XGambarJawab' + n] || '';
        const showOptMath = hasMathFormula(optVal);
        return '<div class="bg-slate-50/70 border border-slate-200/80 rounded-xl p-3.5 space-y-2.5">' +
          '<div class="space-y-1.5">' +
          '<div class="flex items-center justify-between gap-2"><label class="text-xs font-medium text-slate-600">Opsi ' + l + ' (' + n + ')</label>' +
          '<button type="button" data-eq-opsi="' + n + '" title="Sisipkan rumus matematika ke Opsi ' + l + '" class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 px-2 py-1 rounded-lg transition-colors cursor-pointer whitespace-nowrap"><i data-lucide="sigma" class="w-3 h-3"></i> Rumus</button></div>' +
          '<input type="text" id="cbtFormOpsi' + n + '" value="' + C.esc(optVal) + '" placeholder="Jawaban opsi ' + l + ' (mendukung rumus $...$)" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 outline-none transition-all">' +
          '<div id="cbtFormOpsi' + n + 'Preview" class="bg-white border border-indigo-200/80 rounded-lg px-2.5 py-1.5 text-xs text-slate-900 overflow-x-auto' + (showOptMath ? '' : ' hidden') + '">' + (showOptMath ? C.renderMathText(optVal) : '') + '</div></div>' +
          renderImageInputCard('cbtFormGambarOpsi' + n, optImg, 'Gambar Opsi ' + l, true) + '</div>';
      }).join('') +
      '</div></div></div>' +
      '<div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex justify-end gap-2.5 shrink-0">' +
      '<button type="button" id="cbtCancelSoalModal" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200/70 rounded-xl transition-colors cursor-pointer">Batal</button>' +
      '<button type="submit" id="cbtSaveSoalBtn" class="inline-flex items-center justify-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">Simpan Soal</button>' +
      '</div></form></div>';
    C.refreshIcons();

    const closeModal = function () { slot.innerHTML = ''; };
    document.getElementById('cbtCloseSoalModal').onclick = closeModal;
    document.getElementById('cbtCancelSoalModal').onclick = closeModal;

    const jenisSel = document.getElementById('cbtFormJenis');
    const pgWrap = document.getElementById('cbtFormPgFields');
    const soalFullWarn = document.getElementById('cbtSoalFullWarn');
    const soalErrEl = document.getElementById('cbtSoalFormErr');
    if (jenisSel && pgWrap) {
      jenisSel.onchange = function () {
        const valJenis = Number(jenisSel.value) === 2 ? 2 : 1;
        pgWrap.classList.toggle('hidden', valJenis === 2);
        const acakOpsiEl = document.getElementById('cbtFormAcakOpsi');
        const kunciEl = document.getElementById('cbtFormKunci');
        if (acakOpsiEl) acakOpsiEl.disabled = valJenis === 2;
        if (kunciEl) kunciEl.disabled = valJenis === 2;
        if (soalErrEl) soalErrEl.classList.add('hidden');
        if (soalFullWarn) {
          const isNowFull = (valJenis === 1 && pgFull && esOrigJenis !== 1) || (valJenis === 2 && esaiFull && esOrigJenis !== 2);
          soalFullWarn.classList.toggle('hidden', !isNowFull);
          const span = soalFullWarn.querySelector('span');
          if (span && isNowFull) {
            span.textContent = 'Batas soal ' + (valJenis === 1 ? ('PG (' + pgCount + '/' + pgLimit + ')') : ('Isian (' + esaiCount + '/' + esaiLimit + ')')) + ' sudah tercapai pada paket ini.';
          }
        }
      };
    }

    const tanyaEl = document.getElementById('cbtFormTanya');
    const tanyaPrev = document.getElementById('cbtFormTanyaPreview');
    const tanyaPrevBody = document.getElementById('cbtFormTanyaPreviewBody');
    if (tanyaEl && tanyaPrev && tanyaPrevBody) {
      tanyaEl.oninput = function () {
        const v = tanyaEl.value;
        const show = hasMathFormula(v);
        tanyaPrev.classList.toggle('hidden', !show);
        if (show) tanyaPrevBody.innerHTML = C.renderMathText(v);
      };
    }
    const eqTanyaBtn = document.getElementById('cbtEqBtnTanya');
    if (eqTanyaBtn && tanyaEl) {
      eqTanyaBtn.onclick = function () { C.openMathEquationModal(tanyaEl, 'Teks Pertanyaan'); };
    }
    slot.querySelectorAll('[data-eq-opsi]').forEach(function (btn) {
      btn.onclick = function () {
        const n = btn.dataset.eqOpsi;
        C.openMathEquationModal(document.getElementById('cbtFormOpsi' + n), 'Opsi ' + String.fromCharCode(64 + Number(n)));
      };
    });
    [1, 2, 3, 4, 5].forEach(function (n) {
      const inp = document.getElementById('cbtFormOpsi' + n);
      const prev = document.getElementById('cbtFormOpsi' + n + 'Preview');
      if (inp && prev) {
        inp.oninput = function () {
          const v = inp.value || '';
          const show = hasMathFormula(v);
          prev.classList.toggle('hidden', !show);
          if (show) prev.innerHTML = C.renderMathText(v);
        };
      }
    });

    function syncImgPrev(targetId) {
      const input = document.getElementById(targetId);
      const prevWrap = document.getElementById(targetId + '_prev');
      const clearAsk = slot.querySelector('[data-ask-clear-img="' + targetId + '"]');
      const confirmWrap = document.getElementById(targetId + '_confirm');
      const errWrap = document.getElementById(targetId + '_err');
      if (!input) return;
      const v = String(input.value || '').trim();
      const previewUrl = (C.normalizeMediaUrl ? C.normalizeMediaUrl(v) : v);
      const showImg = previewUrl && C.isSafeMediaUrl(previewUrl);
      if (clearAsk) clearAsk.classList.toggle('hidden', !v);
      if (!v && confirmWrap) confirmWrap.classList.add('hidden');
      if (!v && errWrap) errWrap.classList.add('hidden');
      if (!prevWrap) return;
      prevWrap.classList.toggle('hidden', !v);
      const img = prevWrap.querySelector('img');
      const fallback = prevWrap.querySelector('span');
      if (img) {
        if (showImg) {
          img.src = previewUrl;
          img.style.display = '';
          img.classList.remove('hidden');
        } else {
          img.src = '';
          img.style.display = 'none';
        }
      }
      if (fallback) {
        fallback.textContent = previewUrl;
        fallback.style.display = showImg ? 'none' : 'inline-flex';
      }
      const driveWrap = document.getElementById(targetId + '_drive');
      if (driveWrap) {
        const dId = extractCbtDriveFileId(v);
        driveWrap.classList.toggle('hidden', !dId);
        driveWrap.classList.toggle('flex', Boolean(dId));
        const aEl = driveWrap.querySelector('a');
        if (aEl && dId) {
          aEl.href = 'https://drive.google.com/file/d/' + encodeURIComponent(dId) + '/view';
        }
      }
    }

    ['cbtFormGambar', 'cbtFormGambarOpsi1', 'cbtFormGambarOpsi2', 'cbtFormGambarOpsi3', 'cbtFormGambarOpsi4', 'cbtFormGambarOpsi5'].forEach(function (tid) {
      const input = document.getElementById(tid);
      if (input) input.addEventListener('input', function () { syncImgPrev(tid); });
    });
    slot.querySelectorAll('[data-ask-clear-img]').forEach(function (btn) {
      btn.onclick = function () {
        const cw = document.getElementById(btn.dataset.askClearImg + '_confirm');
        if (cw) cw.classList.remove('hidden');
      };
    });
    slot.querySelectorAll('[data-cancel-clear-img]').forEach(function (btn) {
      btn.onclick = function () {
        const cw = document.getElementById(btn.dataset.cancelClearImg + '_confirm');
        if (cw) cw.classList.add('hidden');
      };
    });
    slot.querySelectorAll('[data-do-clear-img]').forEach(function (btn) {
      btn.onclick = function () {
        const tid = btn.dataset.doClearImg;
        const input = document.getElementById(tid);
        const cw = document.getElementById(tid + '_confirm');
        if (input) input.value = '';
        if (cw) cw.classList.add('hidden');
        syncImgPrev(tid);
      };
    });
    function openCbtDriveGallery(targetId, labelText) {
      let host = document.getElementById('cbtDriveGalleryModalHost');
      if (!host) {
        host = document.createElement('div');
        host.id = 'cbtDriveGalleryModalHost';
        document.body.appendChild(host);
      }
      let folderId = '1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf';
      host.innerHTML =
        '<div id="cbtDriveGalleryOverlay" class="fixed inset-0 z-[80] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">' +
        '<div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-3xl max-h-[85vh] flex flex-col overflow-hidden">' +
        '<div class="px-5 py-3.5 bg-gradient-to-r from-indigo-600 via-blue-600 to-teal-600 text-white flex items-center justify-between gap-3 shrink-0">' +
        '<div class="min-w-0">' +
        '<h3 class="text-sm font-bold truncate">Galeri Folder Tersimpan (Google Drive)</h3>' +
        '<p class="text-[11px] text-white/90 truncate font-mono">Folder ID: <span id="cbtGalFolderLbl">' + folderId + '</span> &middot; ' + C.esc(labelText || 'Gambar Soal') + '</p>' +
        '</div>' +
        '<button type="button" id="cbtGalCloseBtn" class="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer shrink-0" aria-label="Tutup galeri"><i data-lucide="x" class="w-4 h-4"></i></button>' +
        '</div>' +
        '<div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 shrink-0">' +
        '<div class="flex flex-wrap items-center gap-2">' +
        '<a id="cbtGalOpenDriveLink" href="https://drive.google.com/drive/folders/' + encodeURIComponent(folderId) + '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg transition-colors"><i data-lucide="external-link" class="w-3.5 h-3.5"></i><span>Buka Drive</span></a>' +
        '<button type="button" id="cbtGalRefreshBtn" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg cursor-pointer"><i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Muat Ulang</span></button>' +
        '</div>' +
        '<label id="cbtGalUploadWrap" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg cursor-pointer transition-colors"><i data-lucide="upload" class="w-3.5 h-3.5"></i><span id="cbtGalUploadTxt">Upload Gambar Baru</span><input type="file" id="cbtGalUploadInput" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden"></label>' +
        '</div>' +
        '<div class="p-5 overflow-y-auto flex-1 space-y-3">' +
        '<div id="cbtGalNotice" class="hidden px-3.5 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800"></div>' +
        '<div id="cbtGalErr" class="hidden px-3.5 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-medium"></div>' +
        '<div id="cbtGalStatus" class="py-10 text-center text-xs text-slate-500">Memuat gambar dari Google Drive...</div>' +
        '<div id="cbtGalGrid" class="hidden grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3"></div>' +
        '</div></div></div>';
      C.refreshIcons();

      const closeGal = function () { host.innerHTML = ''; };
      document.getElementById('cbtGalCloseBtn').onclick = closeGal;
      document.getElementById('cbtDriveGalleryOverlay').onclick = function (ev) {
        if (ev.target === ev.currentTarget) closeGal();
      };

      async function loadGal() {
        const stEl = document.getElementById('cbtGalStatus');
        const grEl = document.getElementById('cbtGalGrid');
        const ntEl = document.getElementById('cbtGalNotice');
        const erEl = document.getElementById('cbtGalErr');
        if (stEl) { stEl.textContent = 'Memuat gambar dari Google Drive...'; stEl.classList.remove('hidden'); }
        if (grEl) { grEl.classList.add('hidden'); grEl.innerHTML = ''; }
        if (ntEl) ntEl.classList.add('hidden');
        if (erEl) erEl.classList.add('hidden');
        try {
          let res;
          try {
            res = await SKSD.get('media_list', { _t: String(Date.now()) });
          } catch (getErr) {
            const em = String((getErr && getErr.message) || '');
            if (/metode http|405|method not allowed/i.test(em)) {
              res = await SKSD.post('media_list', {});
            } else {
              throw getErr;
            }
          }
          if (res && res.driveFolderId) {
            folderId = res.driveFolderId;
            const fl = document.getElementById('cbtGalFolderLbl');
            const lnk = document.getElementById('cbtGalOpenDriveLink');
            if (fl) fl.textContent = folderId;
            if (lnk) lnk.href = 'https://drive.google.com/drive/folders/' + encodeURIComponent(folderId);
          }
          if (res && res.message && ntEl) {
            ntEl.textContent = res.message;
            ntEl.classList.remove('hidden');
          }
          const items = Array.isArray(res && res.items) ? res.items : [];
          if (items.length === 0) {
            if (stEl) { stEl.textContent = 'Belum ada gambar tersimpan di folder Google Drive ini.'; stEl.classList.remove('hidden'); }
            return;
          }
          if (stEl) stEl.classList.add('hidden');
          if (grEl) {
            grEl.classList.remove('hidden');
            const targetInp = document.getElementById(targetId);
            const curVal = targetInp ? String(targetInp.value || '').trim() : '';
            items.forEach(function (item) {
              const itemUrl = String(item.url || '');
              const isSel = curVal !== '' && curVal === itemUrl;
              const card = document.createElement('div');
              card.className = 'rounded-xl border p-2 flex flex-col gap-2 bg-white ' + (isSel ? 'border-emerald-500 ring-2 ring-emerald-200' : 'border-slate-200 hover:border-indigo-300');
              const iw = document.createElement('div');
              iw.className = 'aspect-square rounded-lg bg-slate-50 border border-slate-100 overflow-hidden flex items-center justify-center';
              const im = document.createElement('img');
              im.src = itemUrl;
              im.alt = String(item.filename || 'Gambar Drive');
              im.loading = 'lazy';
              im.referrerPolicy = 'no-referrer';
              im.className = 'w-full h-full object-contain';
              iw.appendChild(im);
              const nm = document.createElement('div');
              nm.className = 'text-[11px] font-medium text-slate-700 truncate';
              nm.title = String(item.filename || '');
              nm.textContent = String(item.filename || 'gambar');
              const bt = document.createElement('button');
              bt.type = 'button';
              bt.className = 'w-full px-2.5 py-1.5 text-[11px] font-semibold text-white rounded-lg cursor-pointer ' + (isSel ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-indigo-600 hover:bg-indigo-700');
              bt.textContent = isSel ? 'Terpilih' : 'Pilih';
              bt.onclick = function () {
                const t = document.getElementById(targetId);
                if (t) t.value = itemUrl;
                syncImgPrev(targetId);
                closeGal();
                C.cbtFlash('Gambar dari Google Drive diterapkan.');
              };
              card.appendChild(iw);
              card.appendChild(nm);
              card.appendChild(bt);
              grEl.appendChild(card);
            });
          }
        } catch (err) {
          if (stEl) stEl.classList.add('hidden');
          if (erEl) {
            erEl.textContent = (err && err.message) || 'Gagal memuat galeri Google Drive.';
            erEl.classList.remove('hidden');
          }
        }
      }

      document.getElementById('cbtGalRefreshBtn').onclick = loadGal;
      document.getElementById('cbtGalUploadInput').onchange = async function (ev) {
        const file = ev.target.files && ev.target.files[0];
        ev.target.value = '';
        if (!file) return;
        const uw = document.getElementById('cbtGalUploadWrap');
        const ut = document.getElementById('cbtGalUploadTxt');
        const erEl = document.getElementById('cbtGalErr');
        if (uw) uw.classList.add('opacity-60', 'pointer-events-none');
        if (ut) ut.textContent = 'Mengunggah...';
        if (erEl) erEl.classList.add('hidden');
        try {
          const prefix = targetId === 'cbtFormGambar' ? 'cbt_soal' : 'cbt_opsi';
          const item = await cbtUploadImageToDrive(file, prefix);
          const t = document.getElementById(targetId);
          if (t) t.value = item.url;
          syncImgPrev(targetId);
          closeGal();
          C.cbtFlash('Gambar berhasil disimpan ke Google Drive.');
        } catch (err) {
          if (erEl) {
            erEl.textContent = (err && err.message) || 'Gagal mengunggah gambar ke Google Drive.';
            erEl.classList.remove('hidden');
          }
        } finally {
          if (uw) uw.classList.remove('opacity-60', 'pointer-events-none');
          if (ut) ut.textContent = 'Upload Gambar Baru';
        }
      };

      void loadGal();
    }

    slot.querySelectorAll('[data-open-drive-gallery]').forEach(function (btn) {
      btn.onclick = function () {
        openCbtDriveGallery(btn.dataset.openDriveGallery, btn.dataset.driveLabel || 'Gambar Soal');
      };
    });

    slot.querySelectorAll('[data-upload-target]').forEach(function (inp) {
      inp.onchange = async function (ev) {
        const file = ev.target.files && ev.target.files[0];
        ev.target.value = '';
        if (!file) return;
        const targetId = inp.dataset.uploadTarget;
        const target = document.getElementById(targetId);
        const errWrap = document.getElementById(targetId + '_err');
        const errText = errWrap ? errWrap.querySelector('span') : null;
        const lblWrap = inp.closest ? inp.closest('label') : null;
        const lblTxt = lblWrap ? lblWrap.querySelector('.cbt-upload-lbl') : null;
        const prevTxt = lblTxt ? lblTxt.textContent : '';
        if (errWrap) errWrap.classList.add('hidden');
        if (lblWrap) lblWrap.classList.add('opacity-60', 'pointer-events-none');
        if (lblTxt) lblTxt.textContent = 'Mengunggah...';
        try {
          if (targetId.indexOf('Gambar') !== -1) {
            const prefix = targetId === 'cbtFormGambar' ? 'cbt_soal' : 'cbt_opsi';
            const item = await cbtUploadImageToDrive(file, prefix);
            if (target && item.url) {
              target.value = item.url;
              syncImgPrev(targetId);
            }
            C.cbtFlash('Gambar berhasil disimpan ke Google Drive.');
          } else {
            const res = await C.uploadCbtMediaFile(file);
            if (target && res.url) {
              target.value = res.url;
              syncImgPrev(targetId);
            }
            C.cbtFlash('Media berhasil diunggah.');
          }
        } catch (err) {
          const msg = (err && err.message) || 'Gagal mengunggah media.';
          if (errWrap && errText) {
            errText.textContent = msg;
            errWrap.classList.remove('hidden');
            C.refreshIcons();
          } else {
            C.cbtFlash(msg, 'error');
          }
        } finally {
          if (lblWrap) lblWrap.classList.remove('opacity-60', 'pointer-events-none');
          if (lblTxt) lblTxt.textContent = prevTxt;
        }
      };
    });

    const soalForm = document.getElementById('cbtSoalForm');
    if (soalForm) {
      soalForm.onsubmit = async function (e) {
        e.preventDefault();
        const saveBtn = document.getElementById('cbtSaveSoalBtn');
        if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Menyimpan...'; }
        const jenis = Number(document.getElementById('cbtFormJenis').value) === 2 ? 2 : 1;
        const payload = {
          Urut: es.Urut ? es.Urut : undefined,
          XKodeSoal: selectedKode,
          XKodeMapel: (currentPaket && currentPaket.XKodeMapel) || '',
          XKodeKelas: (currentPaket && currentPaket.XKodeKelas) || (kelasList[0] ? kelasList[0].XKodeKelas : 'ALL'),
          XLevel: (currentPaket && currentPaket.XLevel) || (kelasList[0] ? kelasList[0].XKodeLevel : 'ALL'),
          XJenisSoal: jenis,
          XTanya: document.getElementById('cbtFormTanya').value.trim(),
          XGambarTanya: (document.getElementById('cbtFormGambar') || {}).value || '',
          XAudioTanya: (document.getElementById('cbtFormAudio') || {}).value || '',
          XVideoTanya: (document.getElementById('cbtFormVideo') || {}).value || '',
          XJawab1: jenis === 1 ? document.getElementById('cbtFormOpsi1').value : '',
          XJawab2: jenis === 1 ? document.getElementById('cbtFormOpsi2').value : '',
          XJawab3: jenis === 1 ? document.getElementById('cbtFormOpsi3').value : '',
          XJawab4: jenis === 1 ? document.getElementById('cbtFormOpsi4').value : '',
          XJawab5: jenis === 1 ? document.getElementById('cbtFormOpsi5').value : '',
          XGambarJawab1: jenis === 1 ? ((document.getElementById('cbtFormGambarOpsi1') || {}).value || '') : '',
          XGambarJawab2: jenis === 1 ? ((document.getElementById('cbtFormGambarOpsi2') || {}).value || '') : '',
          XGambarJawab3: jenis === 1 ? ((document.getElementById('cbtFormGambarOpsi3') || {}).value || '') : '',
          XGambarJawab4: jenis === 1 ? ((document.getElementById('cbtFormGambarOpsi4') || {}).value || '') : '',
          XGambarJawab5: jenis === 1 ? ((document.getElementById('cbtFormGambarOpsi5') || {}).value || '') : '',
          XKunciJawaban: jenis === 1 ? document.getElementById('cbtFormKunci').value : '',
          XAcakSoal: document.getElementById('cbtFormAcak').value,
          XAcakOpsi: document.getElementById('cbtFormAcakOpsi').value
        };
        try {
          await C.cbtApi('save_soal', { method: 'POST', body: JSON.stringify(payload) });
          C.cbtReloadWithFlash('Butir soal berhasil disimpan.');
        } catch (err) {
          if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Simpan Soal'; }
          const msg = (err && err.message) || 'Gagal menyimpan butir soal.';
          if (soalErrEl) {
            const sp = soalErrEl.querySelector('span');
            if (sp) sp.textContent = msg;
            soalErrEl.classList.remove('hidden');
          }
          C.cbtFlash(msg, 'error');
        }
      };
    }
  }

  const addBtn = document.getElementById('cbtAddSoalBtn');
  if (addBtn) {
    addBtn.onclick = function () {
      if (allFull) return;
      openSoalModal({
        XJenisSoal: (pgFull && !esaiFull) ? 2 : 1,
        XTanya: '', XGambarTanya: '', XAudioTanya: '', XVideoTanya: '',
        XJawab1: '', XJawab2: '', XJawab3: '', XJawab4: '', XJawab5: '',
        XGambarJawab1: '', XGambarJawab2: '', XGambarJawab3: '', XGambarJawab4: '', XGambarJawab5: '',
        XKunciJawaban: '1', XKategori: 1, XAcakSoal: 'A', XAcakOpsi: 'Y'
      });
    };
  }

  document.querySelectorAll('[data-edit-soal]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.dataset.editSoal);
      const found = soalList.find(function (x) { return Number(x.Urut) === urut; });
      if (found) openSoalModal(Object.assign({}, found));
    };
  });

  document.querySelectorAll('[data-del-soal]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.dataset.delSoal);
      const found = soalList.find(function (x) { return Number(x.Urut) === urut; });
      C.cbtShowConfirmModal({
        title: 'Hapus Butir Soal',
        itemName: found ? ('Soal No. ' + (found.XNomerSoal || '') + ' (' + (Number(found.XJenisSoal) === 2 ? 'Esai' : 'Pilihan Ganda') + ')') : ('Butir Soal #' + urut),
        message: 'Apakah Anda yakin ingin menghapus butir soal ini dari paket bank soal?',
        onConfirm: async function () {
          await C.cbtApi('delete_soal', { method: 'POST', body: JSON.stringify({ Urut: urut }) });
          C.cbtReloadWithFlash('Butir soal berhasil dihapus.');
        }
      });
    };
  });

  const simDetailBtn = document.getElementById('cbtSimulasiDetailBtn');
  if (simDetailBtn && currentPaket) {
    simDetailBtn.onclick = function () {
      if (typeof window.cbtOpenCbt1Simulasi === 'function') {
        window.cbtOpenCbt1Simulasi(currentPaket, curMapelName, soalList);
      }
    };
  }
})();
</script>

<?php else:
    $totalPgAll = 0;
    $totalEsaiAll = 0;
    $activePaketCount = 0;
    $pgHasCount = 0;
    $esaiHasCount = 0;
    $mapelSet = [];
    foreach ($paketList as $pk) {
        $pg = (int)($pk['XPilGanda'] ?? 0);
        $es = (int)($pk['XEsai'] ?? 0);
        $totalPgAll += $pg;
        $totalEsaiAll += $es;
        if ($pg > 0) $pgHasCount++;
        if ($es > 0) $esaiHasCount++;
        if (((string)($pk['XStatusSoal'] ?? 'Y')) === 'Y') $activePaketCount++;
        $mpK = trim((string)($pk['XKodeMapel'] ?? ''));
        if ($mpK !== '') $mapelSet[$mpK] = true;
    }
    $uniqueMapelCount = count($mapelSet);
    $defaultTingkat = $tingkatSet[0] ?? '';

    $totalAllQuestions = $totalPgAll + $totalEsaiAll;
    $activePct = count($paketList) > 0 ? max(12, (int)round(($activePaketCount / count($paketList)) * 100)) : 12;
    $pgSharePct = $totalAllQuestions > 0 ? max(10, (int)round(($totalPgAll / $totalAllQuestions) * 100)) : 12;
    $esaiSharePct = $totalAllQuestions > 0 ? max(10, (int)round(($totalEsaiAll / $totalAllQuestions) * 100)) : 12;

    $paketCardThemes = [
        [
            'topBar' => 'from-indigo-500 via-violet-500 to-purple-500',
            'icon' => 'from-indigo-500 to-violet-600',
            'code' => 'text-indigo-700',
            'btn' => 'from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700',
            'pgBar' => 'from-indigo-500 to-violet-500',
            'esaiBar' => 'from-emerald-500 to-teal-500',
        ],
        [
            'topBar' => 'from-emerald-500 via-teal-500 to-cyan-500',
            'icon' => 'from-emerald-500 to-teal-600',
            'code' => 'text-emerald-700',
            'btn' => 'from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700',
            'pgBar' => 'from-emerald-500 to-teal-500',
            'esaiBar' => 'from-sky-500 to-indigo-500',
        ],
        [
            'topBar' => 'from-amber-500 via-orange-500 to-rose-500',
            'icon' => 'from-amber-500 to-orange-600',
            'code' => 'text-amber-700',
            'btn' => 'from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700',
            'pgBar' => 'from-amber-500 to-orange-500',
            'esaiBar' => 'from-violet-500 to-purple-500',
        ],
        [
            'topBar' => 'from-sky-500 via-blue-500 to-indigo-500',
            'icon' => 'from-sky-500 to-blue-600',
            'code' => 'text-sky-700',
            'btn' => 'from-sky-600 to-blue-600 hover:from-sky-700 hover:to-blue-700',
            'pgBar' => 'from-sky-500 to-blue-500',
            'esaiBar' => 'from-amber-500 to-orange-500',
        ],
    ];
?>
<div class="space-y-4">
  <!-- Animated Vibrant Hero Banner -->
  <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-violet-600 to-sky-500 cbt-animated-gradient text-white px-5 py-5 md:px-6 md:py-6 shadow-lg shadow-indigo-900/15 cbt-fade-up">
    <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-12 w-64 h-64 rounded-full bg-cyan-300/25 blur-3xl cbt-float-orb"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-1/3 w-56 h-56 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb-reverse"></div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"></div>
    <div class="relative flex items-start gap-3.5 max-w-3xl">
      <div class="w-12 h-12 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-inner">
        <i data-lucide="book-open" class="w-6 h-6 text-white"></i>
      </div>
      <div class="min-w-0 space-y-1.5">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-indigo-100">
          <span>Manajemen Bank Soal CBT</span>
          <span aria-hidden="true" class="text-white/40">&middot;</span>
          <span class="font-mono tabular-nums text-white"><?= count($paketList) ?> paket soal</span>
          <span aria-hidden="true" class="text-white/40">&middot;</span>
          <span class="font-mono tabular-nums"><?= $totalPgAll ?> PG</span>
          <span aria-hidden="true" class="text-white/40">&middot;</span>
          <span class="font-mono tabular-nums"><?= $totalEsaiAll ?> Isian</span>
          <span aria-hidden="true" class="text-white/40">&middot;</span>
          <span class="font-mono tabular-nums"><?= $uniqueMapelCount ?> mapel</span>
        </div>
        <h3 class="text-xl md:text-2xl font-extrabold tracking-tight font-display text-white">Bank Soal &amp; Manajemen Paket</h3>
        <p class="text-xs md:text-sm text-indigo-50/95 leading-relaxed">
          Buat paket soal per mata pelajaran dan kelas sasaran, atur batas soal serta bobot penilaian PG/Isian, dan uji tampilan siswa lewat Simulasi Ujian.
        </p>
        <div class="pt-2 flex flex-wrap items-center gap-2">
          <button type="button" id="cbtBankHeroCreateBtn" class="inline-flex items-center justify-center gap-1.5 bg-white hover:bg-indigo-50 text-indigo-800 text-xs font-bold px-4 py-2 rounded-xl shadow-sm transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i><span>Buat Paket Baru</span>
          </button>
          <button type="button" id="cbtBankHeroActiveBtn" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer tabular-nums">
            <i data-lucide="layers" class="w-3.5 h-3.5"></i><span id="cbtBankHeroActiveLabel">Paket Aktif (<?= $activePaketCount ?>)</span>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- 4-Card Jewel-Toned Animated KPI Strip -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
    <button type="button" data-paket-status="all" class="group text-left bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cursor-pointer cbt-fade-up cbt-stagger-1">
      <div class="h-1 bg-gradient-to-r from-indigo-500 to-violet-500"></div>
      <div class="p-4 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-semibold text-slate-500">Paket Bank Soal</span>
          <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center shrink-0 shadow-xs transition-transform duration-200 group-hover:scale-105">
            <i data-lucide="layers" class="w-4 h-4 text-white"></i>
          </div>
        </div>
        <div class="text-2xl font-extrabold text-slate-900 tracking-tight tabular-nums leading-none"><?= count($paketList) ?></div>
        <div class="space-y-1">
          <div class="h-1.5 rounded-full bg-indigo-100 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 cbt-bar-grow" style="width:<?= $activePct ?>%"></div></div>
          <div class="text-[11px] font-medium text-slate-500 tabular-nums"><?= $activePaketCount ?> aktif <span aria-hidden="true">&middot;</span> <?= count($paketList) - $activePaketCount ?> nonaktif</div>
        </div>
      </div>
    </button>

    <div class="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-2">
      <div class="h-1 bg-gradient-to-r from-sky-500 to-blue-600"></div>
      <div class="p-4 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-semibold text-slate-500">Soal Pilihan Ganda</span>
          <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="list-checks" class="w-4 h-4 text-white"></i>
          </div>
        </div>
        <div class="text-2xl font-extrabold text-sky-700 tracking-tight tabular-nums leading-none"><?= $totalPgAll ?></div>
        <div class="space-y-1">
          <div class="h-1.5 rounded-full bg-sky-100 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-blue-600 cbt-bar-grow" style="width:<?= $pgSharePct ?>%"></div></div>
          <div class="text-[11px] font-medium text-slate-500 tabular-nums">Tersedia pada <?= $pgHasCount ?> paket</div>
        </div>
      </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-3">
      <div class="h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
      <div class="p-4 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-semibold text-slate-500">Soal Isian / Esai</span>
          <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="pen-line" class="w-4 h-4 text-white"></i>
          </div>
        </div>
        <div class="text-2xl font-extrabold text-amber-600 tracking-tight tabular-nums leading-none"><?= $totalEsaiAll ?></div>
        <div class="space-y-1">
          <div class="h-1.5 rounded-full bg-amber-100 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 cbt-bar-grow" style="width:<?= $esaiSharePct ?>%"></div></div>
          <div class="text-[11px] font-medium text-slate-500 tabular-nums">Tersedia pada <?= $esaiHasCount ?> paket</div>
        </div>
      </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-4">
      <div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
      <div class="p-4 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-semibold text-slate-500">Total Butir Soal</span>
          <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="book-open" class="w-4 h-4 text-white"></i>
          </div>
        </div>
        <div class="text-2xl font-extrabold text-emerald-700 tracking-tight tabular-nums leading-none"><?= $totalAllQuestions ?></div>
        <div class="space-y-1">
          <div class="h-1.5 rounded-full bg-emerald-100 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 cbt-bar-grow" style="width:<?= $totalAllQuestions > 0 ? 100 : 12 ?>%"></div></div>
          <div class="text-[11px] font-medium text-slate-500 tabular-nums">Mencakup <?= $uniqueMapelCount ?> mata pelajaran</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Collapsible Create Paket Card -->
  <div class="bg-white rounded-2xl shadow-sm overflow-hidden cbt-fade-up cbt-stagger-2">
    <div class="h-1 bg-gradient-to-r from-violet-500 via-indigo-500 to-sky-500"></div>
    <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-3">
        <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shadow-xs shrink-0"><i data-lucide="plus" class="w-4 h-4"></i></span>
        <div>
          <h4 class="text-sm font-bold text-slate-900 font-display">Buat Paket Bank Soal Baru</h4>
          <p class="text-xs text-slate-500">Atur identitas paket, kelas sasaran, dan batas soal PG / Isian.</p>
        </div>
      </div>
      <button type="button" id="cbtToggleCreatePaketBtn" class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
        <span id="cbtToggleCreatePaketLabel">Sembunyikan</span>
        <i data-lucide="chevron-up" id="cbtToggleCreatePaketIcon" class="w-3.5 h-3.5"></i>
      </button>
    </div>

    <form id="cbtNewPaketForm" class="p-5 space-y-3.5">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 items-end">
        <div>
          <label class="block text-xs font-medium text-slate-600 mb-1.5">Kode Bank Soal</label>
          <input type="text" id="cbtPaketKode" required placeholder="MTK-X-01" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 uppercase outline-none transition-all">
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-600 mb-1.5">Nama Paket Soal</label>
          <input type="text" id="cbtPaketNama" required placeholder="STS Matematika Kelas X" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 outline-none transition-all">
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-600 mb-1.5">Mata Pelajaran</label>
          <select id="cbtPaketMapel" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none transition-all">
            <?php if (count($mapelList) === 0): ?>
              <option value="">Belum ada mapel</option>
            <?php else: ?>
              <?php foreach ($mapelList as $m): ?>
                <option value="<?= e((string)($m['XKodeMapel'] ?? '')) ?>"><?= e(((string)($m['XNamaMapel'] ?? '')) ?: (string)($m['XKodeMapel'] ?? '')) ?></option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-600 mb-1.5">Tingkat Kelas</label>
          <select id="cbtPaketTingkat" required class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none transition-all">
            <?php if (count($tingkatSet) === 0): ?>
              <option value="" disabled selected>Belum ada tingkat</option>
            <?php else: ?>
              <?php foreach ($tingkatSet as $lvl): ?>
                <option value="<?= e($lvl) ?>"<?= $lvl === $defaultTingkat ? ' selected' : '' ?>><?= e($lvl) ?></option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>
        <div id="cbtPaketKelasWrap" class="relative">
          <label class="block text-xs font-medium text-slate-600 mb-1.5">Kelas Sasaran</label>
          <button type="button" id="cbtPaketKelasBtn" class="w-full bg-white border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-sm flex items-center justify-between gap-2 text-left cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed transition-all">
            <span id="cbtPaketKelasLabel" class="truncate text-slate-400">Pilih Kelas</span>
            <i data-lucide="chevron-down" id="cbtPaketKelasChevron" class="w-4 h-4 text-slate-400 shrink-0 transition-transform"></i>
          </button>
          <div id="cbtPaketKelasDrop" class="hidden absolute z-40 left-0 right-0 mt-1.5 min-w-[220px] bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden">
            <div id="cbtPaketKelasActions" class="flex items-center justify-between gap-2 px-3 py-2 bg-slate-50 border-b border-slate-100 text-[11px] font-semibold">
              <button type="button" id="cbtPaketSelectAllBtn" class="text-indigo-600 hover:text-indigo-700 cursor-pointer">Pilih Semua</button>
              <button type="button" id="cbtPaketResetKlsBtn" class="text-slate-500 hover:text-rose-600 cursor-pointer">Reset</button>
            </div>
            <div id="cbtPaketKelasList" class="max-h-56 overflow-y-auto py-1"></div>
          </div>
        </div>
        <button type="submit" class="inline-flex items-center justify-center gap-1.5 bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white text-sm font-semibold px-4 py-2 rounded-xl shadow-xs transition-all duration-200 whitespace-nowrap shrink-0 cursor-pointer">
          <i data-lucide="plus" class="w-4 h-4"></i> Buat Paket
        </button>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
        <div class="bg-gradient-to-br from-amber-50/80 to-orange-50/50 border border-amber-200/80 rounded-xl p-3">
          <div class="text-[11px] font-bold text-amber-950 mb-2">Batas Soal Terbuat (Maks) <span class="font-normal text-amber-800/80">&mdash; kosongkan jika tanpa batas</span></div>
          <div class="grid grid-cols-2 gap-2.5">
            <div>
              <label class="block text-xs font-medium text-slate-600 mb-1.5">PG Terbuat (Maks)</label>
              <input type="number" min="0" id="cbtPaketBatasPg" placeholder="Tanpa batas" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 tabular-nums outline-none transition-all">
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-600 mb-1.5">Isian Terbuat (Maks)</label>
              <input type="number" min="0" id="cbtPaketBatasIsian" placeholder="Tanpa batas" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 tabular-nums outline-none transition-all">
            </div>
          </div>
        </div>
        <div class="bg-gradient-to-br from-emerald-50/80 to-teal-50/50 border border-emerald-200/80 rounded-xl p-3">
          <div class="text-[11px] font-bold text-emerald-950 mb-2">Batas Soal Ditampilkan (Ujian) <span class="font-normal text-emerald-800/80">&mdash; kosongkan untuk tampil semua</span></div>
          <div class="grid grid-cols-2 gap-2.5">
            <div>
              <label class="block text-xs font-medium text-slate-600 mb-1.5">PG Ditampilkan</label>
              <input type="number" min="0" id="cbtPaketTampilPg" placeholder="Semua" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 tabular-nums outline-none transition-all">
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-600 mb-1.5">Isian Ditampilkan</label>
              <input type="number" min="0" id="cbtPaketTampilIsian" placeholder="Semua" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 tabular-nums outline-none transition-all">
            </div>
          </div>
        </div>
      </div>

      <div class="bg-gradient-to-r from-violet-50/80 via-indigo-50/60 to-sky-50/80 border border-violet-200/80 rounded-xl p-3 space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="text-[11px] font-bold text-violet-950">Bobot Penilaian (PG vs Isian) <span class="font-normal text-violet-800/80">&mdash; total wajib 100%</span></div>
          <div class="flex flex-wrap items-center gap-1.5">
            <button type="button" data-new-bobot-preset="100,0" class="px-2 py-0.5 rounded-lg text-[11px] font-semibold tabular-nums transition-colors cursor-pointer bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 hover:text-indigo-700">100/0</button>
            <button type="button" data-new-bobot-preset="80,20" class="px-2 py-0.5 rounded-lg text-[11px] font-semibold tabular-nums transition-colors cursor-pointer bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 hover:text-indigo-700">80/20</button>
            <button type="button" data-new-bobot-preset="70,30" class="px-2 py-0.5 rounded-lg text-[11px] font-semibold tabular-nums transition-colors cursor-pointer bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs">70/30</button>
            <button type="button" data-new-bobot-preset="60,40" class="px-2 py-0.5 rounded-lg text-[11px] font-semibold tabular-nums transition-colors cursor-pointer bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 hover:text-indigo-700">60/40</button>
            <button type="button" data-new-bobot-preset="50,50" class="px-2 py-0.5 rounded-lg text-[11px] font-semibold tabular-nums transition-colors cursor-pointer bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 hover:text-indigo-700">50/50</button>
            <span id="cbtPaketBobotTotal" class="ml-1 text-[11px] font-bold tabular-nums text-emerald-700">Total: 100%</span>
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
          <div class="sm:col-span-3">
            <label class="block text-xs font-medium text-slate-600 mb-1.5">Bobot PG (%)</label>
            <input type="number" min="0" max="100" id="cbtPaketBobotPg" value="70" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm font-semibold text-slate-800 tabular-nums outline-none transition-all">
          </div>
          <div class="sm:col-span-3">
            <label class="block text-xs font-medium text-slate-600 mb-1.5">Bobot Isian (%)</label>
            <input type="number" min="0" max="100" id="cbtPaketBobotIsian" value="30" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm font-semibold text-slate-800 tabular-nums outline-none transition-all">
          </div>
          <div class="sm:col-span-6 space-y-1.5 pt-1 sm:pt-4">
            <div class="h-2.5 w-full rounded-full bg-slate-200/80 overflow-hidden flex">
              <div id="cbtPaketBobotBarPg" class="h-full bg-gradient-to-r from-indigo-500 to-cyan-500 transition-all duration-200" style="width:70%"></div>
              <div id="cbtPaketBobotBarIsian" class="h-full bg-gradient-to-r from-amber-400 to-orange-500 transition-all duration-200" style="width:30%"></div>
            </div>
            <div class="flex items-center justify-between text-[11px] font-medium tabular-nums">
              <span id="cbtPaketBobotLblPg" class="text-indigo-700">Pilihan Ganda: 70%</span>
              <span id="cbtPaketBobotLblIsian" class="text-amber-700">Isian / Esai: 30%</span>
            </div>
          </div>
        </div>
      </div>

      <p id="cbtPaketKelasErr" class="hidden text-xs font-medium text-rose-600">Pilih minimal satu kelas sasaran.</p>
      <div id="cbtPaketKelasChips" class="hidden"></div>
    </form>
  </div>

  <div class="bg-white rounded-2xl shadow-sm p-3.5 md:p-4 flex flex-wrap items-center justify-between gap-3 cbt-fade-up cbt-stagger-3">
    <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-[240px]">
      <div class="relative flex-1 min-w-[200px] max-w-sm">
        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
        <input type="text" id="cbtPaketSearchInput" value="" placeholder="Cari kode, nama paket, mapel, atau kelas..." class="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 rounded-xl pl-9 pr-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 outline-none transition-colors">
      </div>
      <select id="cbtPaketFilterMapel" class="bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-xs font-medium text-slate-700 outline-none cursor-pointer">
        <option value="ALL">Semua Mata Pelajaran</option>
        <?php foreach ($mapelList as $m): ?>
          <option value="<?= e((string)($m['XKodeMapel'] ?? '')) ?>"><?= e(((string)($m['XNamaMapel'] ?? '')) ?: (string)($m['XKodeMapel'] ?? '')) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
      <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-xl">
        <button type="button" data-paket-status="all" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums bg-white text-indigo-700 shadow-xs">Semua (<?= count($paketList) ?>)</button>
        <button type="button" data-paket-status="active" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums text-slate-600 hover:text-slate-900">Aktif (<?= $activePaketCount ?>)</button>
        <button type="button" data-paket-status="inactive" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums text-slate-600 hover:text-slate-900">Nonaktif (<?= count($paketList) - $activePaketCount ?>)</button>
      </div>
      <span class="text-xs font-medium text-slate-500 tabular-nums whitespace-nowrap">
        <strong id="cbtPaketVisibleCount" class="text-slate-800"><?= count($paketList) ?></strong> / <?= count($paketList) ?>
      </span>
    </div>
  </div>

  <?php if (count($paketList) === 0): ?>
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden cbt-fade-up">
      <div class="h-1 bg-gradient-to-r from-indigo-500 via-violet-500 to-sky-500"></div>
      <div class="px-6 py-12 text-center space-y-2.5">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white mx-auto flex items-center justify-center shadow-sm">
          <i data-lucide="layers" class="w-6 h-6"></i>
        </div>
        <p class="text-sm font-bold text-slate-800">Belum ada paket bank soal terdaftar.</p>
        <p class="text-xs text-slate-500 max-w-md mx-auto">Gunakan formulir di atas untuk membuat paket bank soal pertama Anda.</p>
      </div>
    </div>
  <?php else: ?>
    <div id="cbtPaketGrid" class="grid grid-cols-1 lg:grid-cols-2 gap-4 cbt-fade-up cbt-stagger-4">
      <?php foreach ($paketList as $idx => $p):
        $theme = $paketCardThemes[$idx % count($paketCardThemes)];
        $pUrut = (int)($p['Urut'] ?? 0);
        $pKode = (string)($p['XKodeSoal'] ?? '');
        $pMpKode = (string)($p['XKodeMapel'] ?? '');
        $mapelName = ($mapelByKode[$pMpKode] ?? '') !== '' ? $mapelByKode[$pMpKode] : $pMpKode;
        $isAktif = ((string)($p['XStatusSoal'] ?? 'Y')) === 'Y';
        $targetLabel = cbtFormatTargetKelas($p['XKodeKelas'] ?? '', $kelasList);
        $pgCountRow = (int)($p['XPilGanda'] ?? 0);
        $esaiCountRow = (int)($p['XEsai'] ?? 0);
        $pgBatasRow = cbtNormalizeOptionalLimit($p['XBatasPilGanda'] ?? null);
        $esaiBatasRow = cbtNormalizeOptionalLimit($p['XBatasEsai'] ?? null);
        $pgTampilRow = cbtNormalizeOptionalLimit($p['XTampilPilGanda'] ?? null);
        $esaiTampilRow = cbtNormalizeOptionalLimit($p['XTampilEsai'] ?? null);
        $isPgFullRow = $pgBatasRow !== null && $pgCountRow >= $pgBatasRow;
        $isEsaiFullRow = $esaiBatasRow !== null && $esaiCountRow >= $esaiBatasRow;
        $pgPctRow = ($pgBatasRow !== null && $pgBatasRow > 0) ? min(100, (int)round(($pgCountRow / $pgBatasRow) * 100)) : ($pgCountRow > 0 ? 100 : 10);
        $esaiPctRow = ($esaiBatasRow !== null && $esaiBatasRow > 0) ? min(100, (int)round(($esaiCountRow / $esaiBatasRow) * 100)) : ($esaiCountRow > 0 ? 100 : 10);
        $rawWPil = isset($p['XPersenPil']) && is_numeric($p['XPersenPil']) ? (float)$p['XPersenPil'] : null;
        $rawWEsai = isset($p['XPersenEsai']) && is_numeric($p['XPersenEsai']) ? (float)$p['XPersenEsai'] : null;
        if ($rawWPil !== null && $rawWEsai !== null && ($rawWPil + $rawWEsai) > 0 && $rawWPil >= 0 && $rawWEsai >= 0) {
            $wPilRow = (int)round(($rawWPil / ($rawWPil + $rawWEsai)) * 100);
            $wEsaiRow = 100 - $wPilRow;
        } else {
            $wPilRow = 70;
            $wEsaiRow = 30;
        }
        $searchHay = strtolower(implode(' ', array_filter([$pKode, (string)($p['XPaketSoal'] ?? ''), $pMpKode, $mapelName, (string)($p['XKodeKelas'] ?? '')])));
      ?>
        <div data-paket-card data-status="<?= $isAktif ? 'active' : 'inactive' ?>" data-mapel="<?= e($pMpKode) ?>" data-search="<?= e($searchHay) ?>" class="group bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md flex flex-col justify-between">
          <div class="h-1.5 bg-gradient-to-r <?= $theme['topBar'] ?>"></div>
          <div class="p-4 md:p-5 space-y-3.5 flex-1">
            <div class="flex items-start gap-3 min-w-0">
              <span class="w-11 h-11 rounded-2xl bg-gradient-to-br <?= $theme['icon'] ?> text-white shadow-xs flex items-center justify-center shrink-0 transition-transform duration-200 group-hover:scale-105">
                <i data-lucide="book-open" class="w-5 h-5"></i>
              </span>
              <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs">
                  <span class="font-mono font-extrabold <?= $theme['code'] ?>"><?= e($pKode) ?></span>
                  <span class="text-slate-300" aria-hidden="true">&middot;</span>
                  <span class="font-medium text-slate-600 truncate"><?= e($mapelName) ?></span>
                  <span class="text-slate-300" aria-hidden="true">&middot;</span>
                  <span class="font-semibold <?= $isAktif ? 'text-emerald-700' : 'text-slate-400' ?>"><?= $isAktif ? 'Aktif' : 'Nonaktif' ?></span>
                </div>
                <h4 class="font-bold text-base text-slate-900 font-display mt-0.5 truncate"><?= e(((string)($p['XPaketSoal'] ?? '')) ?: $pKode) ?></h4>
                <div class="text-xs text-slate-500 mt-0.5 truncate" title="<?= e($targetLabel) ?>">
                  Sasaran: <span class="text-slate-700 font-medium"><?= e($targetLabel) ?></span>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-0.5">
              <div class="bg-slate-50/80 rounded-xl px-3 py-2.5 border border-slate-200/60">
                <div class="flex items-center justify-between text-[11px] mb-1">
                  <span class="font-semibold text-slate-600">Pilihan Ganda</span>
                  <span class="font-mono font-bold tabular-nums <?= $isPgFullRow ? 'text-amber-700' : 'text-slate-900' ?>"><?= $pgCountRow ?><?= $pgBatasRow !== null ? ' / ' . $pgBatasRow : '' ?></span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                  <div class="h-full rounded-full cbt-bar-grow bg-gradient-to-r <?= $isPgFullRow ? 'from-amber-500 to-orange-500' : $theme['pgBar'] ?>" style="width:<?= $pgPctRow ?>%"></div>
                </div>
                <div class="text-[11px] text-slate-500 mt-1 tabular-nums">Tampil: <strong class="text-slate-700"><?= $pgTampilRow !== null ? $pgTampilRow : 'Semua' ?></strong></div>
              </div>
              <div class="bg-slate-50/80 rounded-xl px-3 py-2.5 border border-slate-200/60">
                <div class="flex items-center justify-between text-[11px] mb-1">
                  <span class="font-semibold text-slate-600">Isian / Esai</span>
                  <span class="font-mono font-bold tabular-nums <?= $isEsaiFullRow ? 'text-amber-700' : 'text-slate-900' ?>"><?= $esaiCountRow ?><?= $esaiBatasRow !== null ? ' / ' . $esaiBatasRow : '' ?></span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                  <div class="h-full rounded-full cbt-bar-grow bg-gradient-to-r <?= $isEsaiFullRow ? 'from-amber-500 to-rose-500' : $theme['esaiBar'] ?>" style="width:<?= $esaiPctRow ?>%"></div>
                </div>
                <div class="text-[11px] text-slate-500 mt-1 tabular-nums">Tampil: <strong class="text-slate-700"><?= $esaiTampilRow !== null ? $esaiTampilRow : 'Semua' ?></strong></div>
              </div>
            </div>

            <div class="bg-slate-50/80 rounded-xl px-3 py-2 border border-slate-200/60 space-y-1.5">
              <div class="flex items-center justify-between text-[11px] gap-2">
                <span class="font-semibold text-slate-600">Bobot Penilaian</span>
                <span class="font-mono font-bold tabular-nums text-slate-800">
                  <span class="text-indigo-700">PG <?= $wPilRow ?>%</span>
                  <span class="text-slate-300 mx-1">&middot;</span>
                  <span class="text-amber-700">Isian <?= $wEsaiRow ?>%</span>
                </span>
              </div>
              <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden flex">
                <div class="h-full bg-gradient-to-r from-indigo-500 to-cyan-500 transition-all duration-200" style="width:<?= $wPilRow ?>%"></div>
                <div class="h-full bg-gradient-to-r from-amber-400 to-orange-500 transition-all duration-200" style="width:<?= $wEsaiRow ?>%"></div>
              </div>
            </div>
          </div>

          <div class="px-4 md:px-5 py-3 bg-slate-50/60 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
              <a href="index.php?menu=ujian-cbt-daftar-soal&amp;kodeSoal=<?= e(rawurlencode($pKode)) ?>" class="inline-flex items-center gap-1.5 bg-gradient-to-r <?= $theme['btn'] ?> text-white text-xs font-semibold px-3.5 py-2 rounded-xl shadow-xs transition-all duration-150 whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="folder-open" class="w-3.5 h-3.5"></i> Kelola Butir Soal
              </a>
              <button type="button" data-simulasi-paket="<?= $pUrut ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200/90 px-3 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60" title="Simulasi tampilan layar ujian siswa untuk paket ini">
                <i data-lucide="play" class="w-3.5 h-3.5 fill-current text-teal-600"></i>
                <span>Simulasi Ujian</span>
              </button>
            </div>
            <div class="flex items-center gap-1.5">
              <button type="button" data-edit-paket="<?= $pUrut ?>" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-700 bg-white hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200 px-3 py-1.5 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer" title="Atur batas soal &amp; bobot penilaian PG/Isian">
                <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i> Atur Batas &amp; Bobot
              </button>
              <button type="button" data-del-paket="<?= $pUrut ?>" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 bg-white border border-slate-200 rounded-xl transition-colors cursor-pointer" title="Hapus paket" aria-label="Hapus paket">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
              </button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div id="cbtPaketEmptyFilter" class="hidden bg-white rounded-2xl shadow-sm px-6 py-10 text-center space-y-3">
      <p class="text-sm font-semibold text-slate-700">Tidak ada paket bank soal yang sesuai pencarian atau filter.</p>
      <button type="button" id="cbtResetPaketFilterBtn" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3.5 py-1.5 rounded-xl transition-colors cursor-pointer"><i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Reset Filter</button>
    </div>
  <?php endif; ?>
</div>

<div id="cbtEditPaketModalSlot"></div>

<script>
(function () {
  const C = window.CBT_APP;
  const kelasList = <?= json_encode(array_values($kelasList), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const paketList = <?= json_encode(array_values($paketList), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const tingkatList = <?= json_encode(array_values($tingkatSet), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const mapelByKode = <?= json_encode($mapelByKode, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

  function getClassTingkat(k) {
    const raw = String((k && k.XKodeLevel) || '').trim();
    if (raw && raw.toUpperCase() !== 'ALL') return raw;
    const name = String((k && (k.XNamaKelas || k.XKodeKelas)) || '').trim();
    const m = name.match(/^(?:Kelas\s*)?(\d+|VII|VIII|IX|X|XI|XII)\b/i);
    return m ? m[1].toUpperCase() : (name || 'Umum');
  }

  function getKelasName(kode) {
    const k = String(kode || '').trim();
    if (k.toUpperCase() === 'ALL' || k.toUpperCase() === 'SEMUA') return 'Semua Kelas';
    const found = kelasList.find(function (x) { return x.XKodeKelas === k; });
    return (found && found.XNamaKelas) || k;
  }

  function parseLimit(val) {
    const t = String(val ?? '').trim();
    if (!t) return null;
    const n = Number(t);
    if (!Number.isFinite(n) || n < 0) return null;
    return Math.floor(n);
  }

  let curTingkat = tingkatList[0] || '';
  let selectedKelas = [];

  function getPaketKelasOptions() {
    return kelasList.filter(function (k) { return getClassTingkat(k) === curTingkat; });
  }

  function syncPaketKelasPickerUi() {
    const kelasOptsCur = getPaketKelasOptions();
    selectedKelas = selectedKelas.filter(function (c) {
      return kelasOptsCur.some(function (k) { return k.XKodeKelas === c; });
    });

    const btnEl = document.getElementById('cbtPaketKelasBtn');
    const labelEl = document.getElementById('cbtPaketKelasLabel');
    const listEl = document.getElementById('cbtPaketKelasList');
    const actionsBarEl = document.getElementById('cbtPaketKelasActions');
    const selectAllBtnEl = document.getElementById('cbtPaketSelectAllBtn');
    const chipsEl = document.getElementById('cbtPaketKelasChips');
    const errEl = document.getElementById('cbtPaketKelasErr');

    if (btnEl) btnEl.disabled = !curTingkat || kelasOptsCur.length === 0;
    if (actionsBarEl) actionsBarEl.classList.toggle('hidden', kelasOptsCur.length === 0);
    if (selectAllBtnEl) selectAllBtnEl.textContent = 'Pilih Semua (' + curTingkat + ')';
    if (labelEl) {
      if (selectedKelas.length === 0) {
        labelEl.textContent = curTingkat ? ('Pilih Kelas (' + curTingkat + ')') : 'Pilih Tingkat dulu';
        labelEl.className = 'truncate text-slate-400';
      } else if (kelasOptsCur.length > 0 && selectedKelas.length === kelasOptsCur.length) {
        labelEl.textContent = 'Semua Kelas ' + curTingkat + ' (' + selectedKelas.length + ')';
        labelEl.className = 'truncate text-slate-800 font-medium';
      } else if (selectedKelas.length === 1) {
        labelEl.textContent = getKelasName(selectedKelas[0]);
        labelEl.className = 'truncate text-slate-800 font-medium';
      } else {
        labelEl.textContent = selectedKelas.length + ' kelas dipilih';
        labelEl.className = 'truncate text-slate-800 font-medium';
      }
    }
    if (errEl && selectedKelas.length > 0) {
      errEl.classList.add('hidden');
      if (btnEl) btnEl.classList.remove('border-rose-400', 'bg-rose-50/40');
    }
    if (listEl) {
      listEl.innerHTML = kelasOptsCur.length === 0
        ? '<div class="px-3 py-3 text-xs text-slate-400 text-center">Belum ada kelas pada tingkat ini</div>'
        : kelasOptsCur.map(function (k) {
            const checked = selectedKelas.includes(k.XKodeKelas);
            return '<button type="button" data-toggle-paket-kls="' + C.esc(k.XKodeKelas) + '" class="w-full flex items-center gap-2.5 px-3 py-2 text-left text-xs transition-colors cursor-pointer ' + (checked ? 'bg-indigo-50/70 text-indigo-800 font-semibold' : 'text-slate-700 hover:bg-slate-50') + '">' +
              '<span class="w-4 h-4 rounded-md border flex items-center justify-center shrink-0 transition-colors ' + (checked ? 'bg-indigo-600 border-indigo-600 text-white' : 'border-slate-300 bg-white') + '">' +
              (checked ? '<i data-lucide="check" class="w-3 h-3"></i>' : '') +
              '</span><span class="truncate">' + C.esc(k.XNamaKelas || k.XKodeKelas) + '</span></button>';
          }).join('');
      listEl.querySelectorAll('[data-toggle-paket-kls]').forEach(function (itemBtn) {
        itemBtn.onclick = function () {
          const code = itemBtn.dataset.togglePaketKls;
          selectedKelas = selectedKelas.includes(code)
            ? selectedKelas.filter(function (x) { return x !== code; })
            : selectedKelas.concat([code]);
          syncPaketKelasPickerUi();
        };
      });
    }
    if (chipsEl) {
      if (selectedKelas.length === 0) {
        chipsEl.innerHTML = '';
        chipsEl.className = 'hidden';
      } else {
        chipsEl.className = 'flex flex-wrap items-center gap-1.5';
        chipsEl.innerHTML =
          '<span class="text-[11px] font-medium text-slate-500 mr-1">Target tingkat ' + C.esc(curTingkat) + ' (' + selectedKelas.length + ' kelas):</span>' +
          selectedKelas.map(function (code) {
            return '<span class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-700 border border-indigo-200/80 px-2.5 py-0.5 rounded-lg text-xs font-medium">' +
              C.esc(getKelasName(code)) +
              '<button type="button" data-rm-paket-kls="' + C.esc(code) + '" class="text-indigo-400 hover:text-rose-600 transition-colors cursor-pointer" title="Hapus ' + C.esc(getKelasName(code)) + '"><i data-lucide="x" class="w-3 h-3"></i></button>' +
              '</span>';
          }).join('');
        chipsEl.querySelectorAll('[data-rm-paket-kls]').forEach(function (rmBtn) {
          rmBtn.onclick = function () {
            const code = rmBtn.dataset.rmPaketKls;
            selectedKelas = selectedKelas.filter(function (x) { return x !== code; });
            syncPaketKelasPickerUi();
          };
        });
      }
    }
    C.refreshIcons();
  }

  syncPaketKelasPickerUi();

  const paketFormEl = document.getElementById('cbtNewPaketForm');
  const toggleCreateBtn = document.getElementById('cbtToggleCreatePaketBtn');
  const toggleCreateLabel = document.getElementById('cbtToggleCreatePaketLabel');
  const toggleCreateIcon = document.getElementById('cbtToggleCreatePaketIcon');
  const heroCreateBtn = document.getElementById('cbtBankHeroCreateBtn');
  const heroActiveBtn = document.getElementById('cbtBankHeroActiveBtn');
  const heroActiveLabel = document.getElementById('cbtBankHeroActiveLabel');
  const activePaketTotalCount = <?= (int)$activePaketCount ?>;

  function setCreateFormOpen(open) {
    if (!paketFormEl) return;
    paketFormEl.classList.toggle('hidden', !open);
    if (toggleCreateLabel) toggleCreateLabel.textContent = open ? 'Sembunyikan' : 'Tampilkan Form';
    if (toggleCreateIcon) {
      toggleCreateIcon.setAttribute('data-lucide', open ? 'chevron-up' : 'chevron-down');
      C.refreshIcons();
    }
  }
  if (toggleCreateBtn && paketFormEl) {
    toggleCreateBtn.onclick = function () {
      setCreateFormOpen(paketFormEl.classList.contains('hidden'));
    };
  }
  if (heroCreateBtn) {
    heroCreateBtn.onclick = function () {
      setCreateFormOpen(true);
      const kd = document.getElementById('cbtPaketKode');
      if (kd) kd.focus();
    };
  }

  const paketKodeInp = document.getElementById('cbtPaketKode');
  if (paketKodeInp) {
    paketKodeInp.oninput = function () { paketKodeInp.value = paketKodeInp.value.toUpperCase(); };
  }

  const paketTingkatSel = document.getElementById('cbtPaketTingkat');
  const paketDropEl = document.getElementById('cbtPaketKelasDrop');
  const paketBtnEl = document.getElementById('cbtPaketKelasBtn');
  const paketWrapEl = document.getElementById('cbtPaketKelasWrap');
  const paketChevronEl = document.getElementById('cbtPaketKelasChevron');
  const paketSelAllEl = document.getElementById('cbtPaketSelectAllBtn');
  const paketResetEl = document.getElementById('cbtPaketResetKlsBtn');

  function setPaketDropOpen(open) {
    if (!paketDropEl) return;
    paketDropEl.classList.toggle('hidden', !open);
    if (paketChevronEl) paketChevronEl.classList.toggle('rotate-180', open);
  }
  if (paketTingkatSel) {
    paketTingkatSel.onchange = function () {
      curTingkat = paketTingkatSel.value;
      selectedKelas = [];
      setPaketDropOpen(false);
      const errEl = document.getElementById('cbtPaketKelasErr');
      if (errEl) errEl.classList.add('hidden');
      if (paketBtnEl) paketBtnEl.classList.remove('border-rose-400', 'bg-rose-50/40');
      syncPaketKelasPickerUi();
    };
  }
  if (paketBtnEl) {
    paketBtnEl.onclick = function (ev) {
      ev.stopPropagation();
      const willOpen = paketDropEl && paketDropEl.classList.contains('hidden');
      setPaketDropOpen(Boolean(willOpen));
    };
  }
  if (paketSelAllEl) {
    paketSelAllEl.onclick = function () {
      selectedKelas = getPaketKelasOptions().map(function (k) { return k.XKodeKelas; });
      syncPaketKelasPickerUi();
    };
  }
  if (paketResetEl) {
    paketResetEl.onclick = function () {
      selectedKelas = [];
      syncPaketKelasPickerUi();
    };
  }
  document.addEventListener('mousedown', function (ev) {
    if (paketWrapEl && !paketWrapEl.contains(ev.target)) {
      setPaketDropOpen(false);
    }
  });

  function normPaketWeights(pilRaw, esaiRaw) {
    const p = Number(pilRaw);
    const e = Number(esaiRaw);
    const hp = pilRaw !== null && pilRaw !== undefined && pilRaw !== '' && Number.isFinite(p);
    const he = esaiRaw !== null && esaiRaw !== undefined && esaiRaw !== '' && Number.isFinite(e);
    if (!hp && !he) return { pil: 70, esai: 30 };
    if (hp && !he) {
      const pil = Math.max(0, Math.min(100, Math.round(p)));
      return { pil: pil, esai: 100 - pil };
    }
    if (!hp && he) {
      const esai = Math.max(0, Math.min(100, Math.round(e)));
      return { pil: 100 - esai, esai: esai };
    }
    const sum = p + e;
    if (sum === 100 && p >= 0 && e >= 0) return { pil: Math.round(p), esai: Math.round(e) };
    if (sum > 0 && p >= 0 && e >= 0) {
      const pil = Math.max(0, Math.min(100, Math.round((p / sum) * 100)));
      return { pil: pil, esai: 100 - pil };
    }
    return { pil: 70, esai: 30 };
  }

  function wirePaketBobot(pilId, esaiId, totalId, barPilId, barEsaiId, lblPilId, lblEsaiId, presetAttr, lblPrefix, saveBtnId) {
    const pilInp = document.getElementById(pilId);
    const esaiInp = document.getElementById(esaiId);
    const totalEl = document.getElementById(totalId);
    const barPil = document.getElementById(barPilId);
    const barEsai = document.getElementById(barEsaiId);
    const lblPil = document.getElementById(lblPilId);
    const lblEsai = document.getElementById(lblEsaiId);
    const saveBtn = saveBtnId ? document.getElementById(saveBtnId) : null;
    if (!pilInp || !esaiInp) return;

    function syncVisual() {
      const pRaw = pilInp.value.trim();
      const eRaw = esaiInp.value.trim();
      const p = Number(pRaw);
      const e = Number(eRaw);
      const tot = (Number.isFinite(p) ? p : 0) + (Number.isFinite(e) ? e : 0);
      const valid = pRaw !== '' && eRaw !== '' && Number.isFinite(p) && Number.isFinite(e) && p >= 0 && e >= 0 && Math.round(tot) === 100;
      const pct = valid ? Math.max(0, Math.min(100, Math.round(p))) : (tot > 0 ? Math.max(0, Math.min(100, Math.round((Math.max(0, p) / tot) * 100))) : 70);
      if (totalEl) {
        totalEl.textContent = 'Total: ' + Math.round(tot) + '%';
        totalEl.className = (lblPrefix ? 'ml-1 text-[11px]' : 'text-xs') + ' font-bold tabular-nums ' + (valid ? 'text-emerald-700' : 'text-rose-600');
      }
      if (barPil) barPil.style.width = pct + '%';
      if (barEsai) barEsai.style.width = (100 - pct) + '%';
      if (lblPil) lblPil.textContent = (lblPrefix ? 'Pilihan Ganda: ' : 'PG ') + Math.max(0, Math.round(p || 0)) + '%';
      if (lblEsai) lblEsai.textContent = (lblPrefix ? 'Isian / Esai: ' : 'Isian ') + Math.max(0, Math.round(e || 0)) + '%';
      if (saveBtn) saveBtn.disabled = !valid;
      document.querySelectorAll('[' + presetAttr + ']').forEach(function (b) {
        const parts = String(b.getAttribute(presetAttr) || '').split(',');
        const active = Math.round(p) === Number(parts[0]) && Math.round(e) === Number(parts[1]) && valid;
        const pad = lblPrefix ? 'px-2 py-0.5' : 'px-2.5 py-1';
        b.className = pad + ' rounded-lg text-[11px] font-semibold tabular-nums transition-colors cursor-pointer ' +
          (active ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 hover:text-indigo-700');
      });
    }

    pilInp.oninput = function () {
      if (pilInp.value.trim() !== '') {
        const v = Math.max(0, Math.min(100, Math.round(Number(pilInp.value) || 0)));
        pilInp.value = String(v);
        esaiInp.value = String(100 - v);
      }
      syncVisual();
    };
    esaiInp.oninput = function () {
      if (esaiInp.value.trim() !== '') {
        const v = Math.max(0, Math.min(100, Math.round(Number(esaiInp.value) || 0)));
        esaiInp.value = String(v);
        pilInp.value = String(100 - v);
      }
      syncVisual();
    };
    document.querySelectorAll('[' + presetAttr + ']').forEach(function (b) {
      b.onclick = function () {
        const parts = String(b.getAttribute(presetAttr) || '').split(',');
        pilInp.value = parts[0] || '70';
        esaiInp.value = parts[1] || '30';
        syncVisual();
      };
    });
    syncVisual();
  }

  wirePaketBobot('cbtPaketBobotPg', 'cbtPaketBobotIsian', 'cbtPaketBobotTotal', 'cbtPaketBobotBarPg', 'cbtPaketBobotBarIsian', 'cbtPaketBobotLblPg', 'cbtPaketBobotLblIsian', 'data-new-bobot-preset', true, null);

  if (paketFormEl) {
    paketFormEl.onsubmit = async function (e) {
      e.preventDefault();
      const kode = document.getElementById('cbtPaketKode').value.trim().toUpperCase();
      if (!kode) return;
      const nama = document.getElementById('cbtPaketNama').value.trim();
      const errEl = document.getElementById('cbtPaketKelasErr');
      if (!curTingkat) {
        if (errEl) {
          errEl.textContent = 'Belum ada tingkat kelas yang tersedia.';
          errEl.classList.remove('hidden');
        }
        return;
      }
      if (selectedKelas.length === 0) {
        if (errEl) {
          errEl.textContent = 'Pilih minimal satu kelas pada tingkat ' + curTingkat + '.';
          errEl.classList.remove('hidden');
        }
        if (paketBtnEl) paketBtnEl.classList.add('border-rose-400', 'bg-rose-50/40');
        setPaketDropOpen(true);
        return;
      }
      const pilVal = Number((document.getElementById('cbtPaketBobotPg') || {}).value);
      const esaiVal = Number((document.getElementById('cbtPaketBobotIsian') || {}).value);
      if (!Number.isFinite(pilVal) || !Number.isFinite(esaiVal) || pilVal < 0 || esaiVal < 0 || Math.round(pilVal + esaiVal) !== 100) {
        if (errEl) {
          errEl.textContent = 'Total bobot penilaian PG dan Isian harus tepat 100%.';
          errEl.classList.remove('hidden');
        }
        return;
      }
      if (errEl) errEl.classList.add('hidden');
      setPaketDropOpen(false);
      try {
        await C.cbtApi('save_paketsoal', {
          method: 'POST',
          body: JSON.stringify({
            XKodeSoal: kode,
            XPaketSoal: nama || kode,
            XKodeMapel: document.getElementById('cbtPaketMapel').value,
            XKodeKelas: selectedKelas.join(', '),
            XLevel: curTingkat,
            XKodeJurusan: 'ALL',
            XJumPilihan: 4,
            XPersenPil: Math.round(pilVal),
            XPersenEsai: 100 - Math.round(pilVal),
            XAcakSoal: 'Y',
            XStatusSoal: 'Y',
            XBatasPilGanda: parseLimit((document.getElementById('cbtPaketBatasPg') || {}).value),
            XBatasEsai: parseLimit((document.getElementById('cbtPaketBatasIsian') || {}).value),
            XTampilPilGanda: parseLimit((document.getElementById('cbtPaketTampilPg') || {}).value),
            XTampilEsai: parseLimit((document.getElementById('cbtPaketTampilIsian') || {}).value)
          })
        });
        C.cbtReloadWithFlash('Paket bank soal berhasil dibuat.');
      } catch (err) {
        C.cbtFlash((err && err.message) || 'Gagal membuat paket soal.', 'error');
      }
    };
  }

  let curPaketStatus = 'all';
  function applyPaketFilter() {
    const qInp = document.getElementById('cbtPaketSearchInput');
    const mpSel = document.getElementById('cbtPaketFilterMapel');
    const q = qInp ? String(qInp.value || '').trim().toLowerCase() : '';
    const mp = mpSel ? (mpSel.value || 'ALL') : 'ALL';
    let visible = 0;
    document.querySelectorAll('[data-paket-card]').forEach(function (card) {
      const st = card.getAttribute('data-status') || 'active';
      const cmp = card.getAttribute('data-mapel') || '';
      const hay = card.getAttribute('data-search') || '';
      const okSt = curPaketStatus === 'all' || st === curPaketStatus;
      const okMp = mp === 'ALL' || cmp === mp;
      const okQ = !q || hay.includes(q);
      const show = okSt && okMp && okQ;
      card.classList.toggle('hidden', !show);
      if (show) visible++;
    });
    const emptyBox = document.getElementById('cbtPaketEmptyFilter');
    if (emptyBox) emptyBox.classList.toggle('hidden', paketList.length === 0 || visible > 0);
    const visCountEl = document.getElementById('cbtPaketVisibleCount');
    if (visCountEl) visCountEl.textContent = String(visible);
    if (heroActiveLabel) {
      heroActiveLabel.textContent = curPaketStatus === 'active'
        ? 'Tampilkan Semua Paket'
        : ('Paket Aktif (' + activePaketTotalCount + ')');
    }
  }

  const paketSearchInp = document.getElementById('cbtPaketSearchInput');
  const paketMapelFilterSel = document.getElementById('cbtPaketFilterMapel');
  if (paketSearchInp) paketSearchInp.oninput = applyPaketFilter;
  if (paketMapelFilterSel) paketMapelFilterSel.onchange = applyPaketFilter;

  function setPaketStatusFilter(nextStatus) {
    curPaketStatus = nextStatus || 'all';
    document.querySelectorAll('[data-paket-status]').forEach(function (b) {
      if (!b.closest('.bg-slate-100')) return;
      const key = b.dataset.paketStatus || 'all';
      const active = key === curPaketStatus;
      if (!active) {
        b.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums text-slate-600 hover:text-slate-900';
      } else if (key === 'active') {
        b.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums bg-white text-emerald-700 shadow-xs';
      } else if (key === 'inactive') {
        b.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums bg-white text-slate-900 shadow-xs';
      } else {
        b.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums bg-white text-indigo-700 shadow-xs';
      }
    });
    applyPaketFilter();
  }

  document.querySelectorAll('[data-paket-status]').forEach(function (btn) {
    btn.onclick = function () {
      setPaketStatusFilter(btn.dataset.paketStatus || 'all');
    };
  });

  if (heroActiveBtn) {
    heroActiveBtn.onclick = function () {
      setPaketStatusFilter(curPaketStatus === 'active' ? 'all' : 'active');
    };
  }

  const resetPaketFilterBtn = document.getElementById('cbtResetPaketFilterBtn');
  if (resetPaketFilterBtn) {
    resetPaketFilterBtn.onclick = function () {
      if (paketSearchInp) paketSearchInp.value = '';
      if (paketMapelFilterSel) paketMapelFilterSel.value = 'ALL';
      curPaketStatus = 'all';
      const allTabBtn = document.querySelector('.bg-slate-100 [data-paket-status="all"]');
      if (allTabBtn) allTabBtn.click();
      else applyPaketFilter();
    };
  }

  document.querySelectorAll('[data-edit-paket]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.dataset.editPaket);
      const pk = paketList.find(function (x) { return Number(x.Urut) === urut; });
      if (!pk) return;
      const slot = document.getElementById('cbtEditPaketModalSlot');
      if (!slot) return;
      const w = normPaketWeights(pk.XPersenPil, pk.XPersenEsai);
      const presetHtml = [[100, 0], [80, 20], [70, 30], [60, 40], [50, 50]].map(function (pair) {
        const active = Math.round(w.pil) === pair[0] && Math.round(w.esai) === pair[1];
        return '<button type="button" data-edit-bobot-preset="' + pair[0] + ',' + pair[1] + '" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold tabular-nums transition-colors cursor-pointer ' +
          (active ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 hover:text-indigo-700') +
          '">' + pair[0] + '/' + pair[1] + '</button>';
      }).join('');
      slot.innerHTML =
        '<div class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4">' +
        '<form id="cbtEditPaketForm" class="bg-white rounded-2xl shadow-xl max-w-xl w-full max-h-[92vh] flex flex-col overflow-hidden">' +
        '<div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">' +
        '<div><h3 class="font-bold text-base text-slate-900 font-display">Pengaturan Paket, Batas Soal &amp; Bobot</h3>' +
        '<p class="text-xs text-slate-500 mt-0.5">Paket <span class="font-mono font-semibold text-indigo-700">' + C.esc(pk.XKodeSoal) + '</span></p></div>' +
        '<button type="button" id="cbtCloseEditPaketModal" class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer" aria-label="Tutup modal"><i data-lucide="x" class="w-4 h-4"></i></button></div>' +
        '<div class="p-6 space-y-4 overflow-y-auto">' +
        '<div id="cbtEditPaketErr" class="hidden rounded-xl px-3.5 py-2.5 text-xs font-medium bg-rose-50 border border-rose-200 text-rose-700 flex items-center gap-2"><i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i><span></span></div>' +
        '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">' +
        '<div class="sm:col-span-2"><label class="block text-xs font-medium text-slate-600 mb-1.5">Nama Paket Soal</label>' +
        '<input type="text" id="cbtEditPaketNama" required value="' + C.esc(pk.XPaketSoal || '') + '" class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none"></div>' +
        '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Status Paket</label>' +
        '<select id="cbtEditPaketStatus" class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 outline-none">' +
        '<option value="Y"' + (pk.XStatusSoal !== 'N' ? ' selected' : '') + '>Aktif</option>' +
        '<option value="N"' + (pk.XStatusSoal === 'N' ? ' selected' : '') + '>Nonaktif</option></select></div></div>' +
        '<div class="bg-gradient-to-br from-violet-50/80 via-indigo-50/50 to-sky-50/70 border border-violet-200/80 rounded-xl p-4 space-y-3">' +
        '<div class="flex flex-wrap items-center justify-between gap-2">' +
        '<div><div class="text-xs font-bold text-violet-950">Bobot Penilaian (PG vs Isian)</div>' +
        '<p class="text-[11px] text-violet-800/80">Total harus 100%. Perubahan bobot otomatis menghitung ulang nilai akhir siswa pada paket ini.</p></div>' +
        '<span id="cbtEditBobotTotal" class="text-xs font-bold tabular-nums text-emerald-700">Total: 100%</span></div>' +
        '<div class="flex flex-wrap items-center gap-1.5">' + presetHtml + '</div>' +
        '<div class="grid grid-cols-2 gap-2.5">' +
        '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Bobot PG (%)</label>' +
        '<input type="number" min="0" max="100" id="cbtEditBobotPg" value="' + w.pil + '" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm font-semibold text-slate-800 tabular-nums outline-none"></div>' +
        '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Bobot Isian / Esai (%)</label>' +
        '<input type="number" min="0" max="100" id="cbtEditBobotIsian" value="' + w.esai + '" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm font-semibold text-slate-800 tabular-nums outline-none"></div></div>' +
        '<div class="h-2 w-full rounded-full bg-slate-200/80 overflow-hidden flex">' +
        '<div id="cbtEditBobotBarPg" class="h-full bg-gradient-to-r from-indigo-500 to-cyan-500 transition-all duration-200" style="width:' + w.pil + '%"></div>' +
        '<div id="cbtEditBobotBarIsian" class="h-full bg-gradient-to-r from-amber-400 to-orange-500 transition-all duration-200" style="width:' + w.esai + '%"></div></div>' +
        '<div class="flex items-center justify-between text-[11px] font-medium tabular-nums">' +
        '<span id="cbtEditBobotLblPg" class="text-indigo-700">PG ' + w.pil + '%</span>' +
        '<span id="cbtEditBobotLblIsian" class="text-amber-700">Isian ' + w.esai + '%</span></div></div>' +
        '<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">' +
        '<div class="bg-slate-50/80 border border-slate-200/80 rounded-xl p-3.5 space-y-2.5">' +
        '<div class="text-xs font-bold text-slate-800">Batas Soal Terbuat (Maks)</div>' +
        '<p class="text-[11px] text-slate-500">Membatasi jumlah soal PG dan Isian/Esai yang dapat dibuat atau diimpor. Kosongkan untuk tanpa batas.</p>' +
        '<div class="grid grid-cols-2 gap-2.5">' +
        '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Maks PG Terbuat</label>' +
        '<input type="number" min="0" id="cbtEditPaketBatasPg" value="' + C.esc(pk.XBatasPilGanda ?? '') + '" placeholder="Tanpa batas" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 tabular-nums outline-none"></div>' +
        '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Maks Isian Terbuat</label>' +
        '<input type="number" min="0" id="cbtEditPaketBatasIsian" value="' + C.esc(pk.XBatasEsai ?? '') + '" placeholder="Tanpa batas" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 tabular-nums outline-none"></div>' +
        '</div></div>' +
        '<div class="bg-indigo-50/50 border border-indigo-200/80 rounded-xl p-3.5 space-y-2.5">' +
        '<div class="text-xs font-bold text-indigo-950">Soal Ditampilkan (Saat Ujian)</div>' +
        '<p class="text-[11px] text-indigo-700/80">Menentukan jumlah soal PG dan Isian/Esai yang tampil ke siswa saat ujian. Kosongkan untuk tampil semua.</p>' +
        '<div class="grid grid-cols-2 gap-2.5">' +
        '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Tampil PG</label>' +
        '<input type="number" min="0" id="cbtEditPaketTampilPg" value="' + C.esc(pk.XTampilPilGanda ?? '') + '" placeholder="Semua" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 tabular-nums outline-none"></div>' +
        '<div><label class="block text-xs font-medium text-slate-600 mb-1.5">Tampil Isian</label>' +
        '<input type="number" min="0" id="cbtEditPaketTampilIsian" value="' + C.esc(pk.XTampilEsai ?? '') + '" placeholder="Semua" class="w-full bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 tabular-nums outline-none"></div>' +
        '</div></div></div></div>' +
        '<div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex justify-end gap-2.5 shrink-0">' +
        '<button type="button" id="cbtCancelEditPaketModal" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200/70 rounded-xl transition-colors cursor-pointer">Batal</button>' +
        '<button type="submit" id="cbtSaveEditPaketBtn" class="inline-flex items-center justify-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60">Simpan Pengaturan</button>' +
        '</div></form></div>';
      C.refreshIcons();
      wirePaketBobot('cbtEditBobotPg', 'cbtEditBobotIsian', 'cbtEditBobotTotal', 'cbtEditBobotBarPg', 'cbtEditBobotBarIsian', 'cbtEditBobotLblPg', 'cbtEditBobotLblIsian', 'data-edit-bobot-preset', false, 'cbtSaveEditPaketBtn');

      const closeModal = function () { slot.innerHTML = ''; };
      document.getElementById('cbtCloseEditPaketModal').onclick = closeModal;
      document.getElementById('cbtCancelEditPaketModal').onclick = closeModal;
      document.getElementById('cbtEditPaketForm').onsubmit = async function (e) {
        e.preventDefault();
        const saveBtn = document.getElementById('cbtSaveEditPaketBtn');
        const errBox = document.getElementById('cbtEditPaketErr');
        if (errBox) errBox.classList.add('hidden');
        const pil = Number((document.getElementById('cbtEditBobotPg') || {}).value);
        const esai = Number((document.getElementById('cbtEditBobotIsian') || {}).value);
        if (!Number.isFinite(pil) || !Number.isFinite(esai) || pil < 0 || esai < 0 || Math.round(pil + esai) !== 100) {
          if (errBox) {
            const sp = errBox.querySelector('span');
            if (sp) sp.textContent = 'Total bobot penilaian PG dan Isian harus tepat 100%.';
            errBox.classList.remove('hidden');
          }
          return;
        }
        if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Menyimpan...'; }
        try {
          await C.cbtApi('update_paketsoal', {
            method: 'POST',
            body: JSON.stringify({
              Urut: pk.Urut,
              XPaketSoal: document.getElementById('cbtEditPaketNama').value.trim(),
              XStatusSoal: document.getElementById('cbtEditPaketStatus').value === 'N' ? 'N' : 'Y',
              XBatasPilGanda: parseLimit(document.getElementById('cbtEditPaketBatasPg').value),
              XBatasEsai: parseLimit(document.getElementById('cbtEditPaketBatasIsian').value),
              XTampilPilGanda: parseLimit(document.getElementById('cbtEditPaketTampilPg').value),
              XTampilEsai: parseLimit(document.getElementById('cbtEditPaketTampilIsian').value),
              XPersenPil: Math.round(pil),
              XPersenEsai: 100 - Math.round(pil)
            })
          });
          C.cbtReloadWithFlash('Pengaturan batas soal & bobot penilaian paket berhasil disimpan.');
        } catch (err) {
          if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Simpan Pengaturan'; }
          if (errBox) {
            const sp = errBox.querySelector('span');
            if (sp) sp.textContent = (err && err.message) || 'Gagal menyimpan pengaturan paket.';
            errBox.classList.remove('hidden');
          }
        }
      };
    };
  });

  document.querySelectorAll('[data-del-paket]').forEach(function (btn) {
    btn.onclick = function () {
      const urut = Number(btn.dataset.delPaket);
      const pk = paketList.find(function (x) { return Number(x.Urut) === urut; });
      C.cbtShowConfirmModal({
        title: 'Hapus Paket Bank Soal',
        itemName: pk ? (pk.XKodeSoal + ' — ' + (pk.XPaketSoal || pk.XKodeMapel || '')) : ('Paket #' + urut),
        message: 'Apakah Anda yakin ingin menghapus paket bank soal ini beserta seluruh butir soal di dalamnya?',
        warningText: 'Semua butir soal pada paket ini akan ikut terhapus dan tidak dapat dikembalikan.',
        onConfirm: async function () {
          await C.cbtApi('delete_paketsoal', { method: 'POST', body: JSON.stringify({ Urut: urut }) });
          C.cbtReloadWithFlash('Paket bank soal berhasil dihapus.');
        }
      });
    };
  });

  document.querySelectorAll('[data-simulasi-paket]').forEach(function (btn) {
    btn.onclick = async function () {
      const urut = Number(btn.dataset.simulasiPaket);
      const pk = paketList.find(function (x) { return Number(x.Urut) === urut; });
      if (!pk || typeof window.cbtOpenCbt1Simulasi !== 'function') return;
      const origHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin text-teal-600"></i><span>Memuat...</span>';
      C.refreshIcons();
      try {
        const res = await C.cbtApi('get_soal&kodeSoal=' + encodeURIComponent(pk.XKodeSoal || ''));
        const rows = Array.isArray(res && res.soal) ? res.soal : [];
        const mpName = (mapelByKode && mapelByKode[pk.XKodeMapel]) || pk.XKodeMapel || 'Mata Pelajaran';
        window.cbtOpenCbt1Simulasi(pk, mpName, rows);
      } catch (err) {
        if (C && typeof C.cbtFlash === 'function') {
          C.cbtFlash((err && err.message) || 'Gagal memuat soal untuk simulasi.', 'error');
        }
      } finally {
        btn.disabled = false;
        btn.innerHTML = origHtml;
        C.refreshIcons();
      }
    };
  });
})();
</script>
<?php endif; ?>

<div id="cbtSimulasiModalSlot"></div>

<script>
(function () {
  const C = window.CBT_APP;
  if (!C) return;

  const DEFAULT_DURATION_SEC = 90 * 60;

  function shuffleArr(arr) {
    const copy = arr.slice();
    for (let i = copy.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      const tmp = copy[i];
      copy[i] = copy[j];
      copy[j] = tmp;
    }
    return copy;
  }

  function formatSeconds(sec) {
    const s = Math.max(0, Math.floor(sec));
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    const r = s % 60;
    return [h, m, r].map(function (v) { return String(v).padStart(2, '0'); }).join(':');
  }

  function normWeights(pilRaw, esaiRaw) {
    const p = Number(pilRaw);
    const e = Number(esaiRaw);
    const hp = pilRaw !== null && pilRaw !== undefined && pilRaw !== '' && Number.isFinite(p);
    const he = esaiRaw !== null && esaiRaw !== undefined && esaiRaw !== '' && Number.isFinite(e);
    if (!hp && !he) return { pil: 70, esai: 30 };
    if (hp && !he) {
      const pil = Math.max(0, Math.min(100, Math.round(p)));
      return { pil: pil, esai: 100 - pil };
    }
    if (!hp && he) {
      const esai = Math.max(0, Math.min(100, Math.round(e)));
      return { pil: 100 - esai, esai: esai };
    }
    const sum = p + e;
    if (sum === 100 && p >= 0 && e >= 0) return { pil: Math.round(p), esai: Math.round(e) };
    if (sum > 0 && p >= 0 && e >= 0) {
      const pil = Math.max(0, Math.min(100, Math.round((p / sum) * 100)));
      return { pil: pil, esai: 100 - pil };
    }
    return { pil: 70, esai: 30 };
  }

  function isSimAnswered(ans, jenis) {
    if (!ans) return false;
    if (jenis === 2) return String(ans.essay || '').trim() !== '';
    return typeof ans.origNum === 'number' && ans.origNum >= 1 && ans.origNum <= 5;
  }

  window.cbtOpenCbt1Simulasi = function (paket, mapelName, rawSoalList) {
    if (!paket) return;
    let slot = document.getElementById('cbtSimBodyHost');
    if (!slot) {
      slot = document.createElement('div');
      slot.id = 'cbtSimBodyHost';
      document.body.appendChild(slot);
    }

    const allSoal = Array.isArray(rawSoalList) ? rawSoalList : [];
    const state = {
      acakSoal: false,
      acakOpsi: false,
      idx: 0,
      answers: {},
      raguMap: {},
      remainingSec: DEFAULT_DURATION_SEC,
      fontScale: 1,
      showGrid: false,
      finished: false,
      items: [],
      timerId: null
    };

    const prevOverflow = document.body.style.overflow;
    const prevOverscroll = document.documentElement.style.overscrollBehavior;
    document.body.style.overflow = 'hidden';
    document.documentElement.style.overscrollBehavior = 'none';
    document.documentElement.classList.add('cbt-sim-locked');
    document.body.classList.add('cbt-sim-locked');

    function buildItems() {
      const pgAll = allSoal.filter(function (s) { return Number(s.XJenisSoal || 1) === 1; })
        .sort(function (a, b) {
          return (Number(a.XNomerSoal) || 0) - (Number(b.XNomerSoal) || 0) || (Number(a.Urut) || 0) - (Number(b.Urut) || 0);
        });
      const esaiAll = allSoal.filter(function (s) { return Number(s.XJenisSoal || 1) === 2; })
        .sort(function (a, b) {
          return (Number(a.XNomerSoal) || 0) - (Number(b.XNomerSoal) || 0) || (Number(a.Urut) || 0) - (Number(b.Urut) || 0);
        });

      const pgPool = state.acakSoal ? shuffleArr(pgAll) : pgAll;
      const esaiPool = state.acakSoal ? shuffleArr(esaiAll) : esaiAll;

      const tampilPg = paket.XTampilPilGanda != null && Number(paket.XTampilPilGanda) > 0 ? Number(paket.XTampilPilGanda) : 0;
      const tampilEsai = paket.XTampilEsai != null && Number(paket.XTampilEsai) > 0 ? Number(paket.XTampilEsai) : 0;

      const ordered = (tampilPg > 0 ? pgPool.slice(0, tampilPg) : pgPool)
        .concat(tampilEsai > 0 ? esaiPool.slice(0, tampilEsai) : esaiPool);

      const maxJum = Math.max(4, Math.min(5, Number(paket.XJumPilihan || 5)));
      const letters = ['A', 'B', 'C', 'D', 'E'];

      state.items = ordered.map(function (soal) {
        const jenis = Number(soal.XJenisSoal || 1) === 2 ? 2 : 1;
        if (jenis === 2) return { soal: soal, jenis: 2, options: [] };
        const rawOpts = [];
        for (let n = 1; n <= 5; n++) {
          const text = String(soal['XJawab' + n] || '').trim();
          const image = String(soal['XGambarJawab' + n] || '').trim();
          if ((n <= maxJum || text !== '' || image !== '') && (text !== '' || image !== '')) {
            rawOpts.push({ origNum: n, text: text, image: image });
          }
        }
        const shouldShuffle = state.acakOpsi && String(soal.XAcakOpsi || 'Y').toUpperCase() !== 'T';
        const orderedOpts = shouldShuffle ? shuffleArr(rawOpts) : rawOpts;
        return {
          soal: soal,
          jenis: 1,
          options: orderedOpts.map(function (o, i) {
            return { origNum: o.origNum, letter: letters[i] || String(i + 1), text: o.text, image: o.image };
          })
        };
      });
      if (state.idx >= state.items.length && state.items.length > 0) state.idx = 0;
    }

    function stopTimer() {
      if (state.timerId) {
        clearInterval(state.timerId);
        state.timerId = null;
      }
    }

    function startTimer() {
      stopTimer();
      if (state.finished || state.items.length === 0) return;
      state.timerId = setInterval(function () {
        state.remainingSec = Math.max(0, state.remainingSec - 1);
        const tEl = document.getElementById('cbtSimTimerText');
        if (tEl) tEl.textContent = formatSeconds(state.remainingSec);
        if (state.remainingSec <= 0) {
          stopTimer();
          state.finished = true;
          render();
        }
      }, 1000);
    }

    function closeModal() {
      stopTimer();
      document.body.style.overflow = prevOverflow;
      document.documentElement.style.overscrollBehavior = prevOverscroll;
      document.documentElement.classList.remove('cbt-sim-locked');
      document.body.classList.remove('cbt-sim-locked');
      slot.innerHTML = '';
    }

    function resetSim() {
      state.answers = {};
      state.raguMap = {};
      state.idx = 0;
      state.remainingSec = DEFAULT_DURATION_SEC;
      state.finished = false;
      state.showGrid = false;
      buildItems();
      startTimer();
      render();
    }

    function computeStats() {
      let answered = 0;
      let ragu = 0;
      state.items.forEach(function (it) {
        if (isSimAnswered(state.answers[it.soal.Urut], it.jenis)) answered++;
        if (state.raguMap[it.soal.Urut]) ragu++;
      });
      const total = state.items.length;
      const pct = total > 0 ? Math.round((answered / total) * 100) : 0;
      return { total: total, answered: answered, ragu: ragu, pct: pct };
    }

    function computeSummary() {
      let pgTotal = 0;
      let pgBenar = 0;
      let pgSalah = 0;
      let esaiTotal = 0;
      let esaiDijawab = 0;
      const weights = normWeights(paket.XPersenPil, paket.XPersenEsai);
      const details = state.items.map(function (it, idx) {
        const ans = state.answers[it.soal.Urut];
        if (it.jenis === 1) {
          pgTotal++;
          const okAns = isSimAnswered(ans, 1);
          if (!okAns) return { idx: idx, urut: it.soal.Urut, status: 'kosong' };
          if (ans && ans.origNum === Number(it.soal.XKunciJawaban || 0)) {
            pgBenar++;
            return { idx: idx, urut: it.soal.Urut, status: 'benar' };
          }
          pgSalah++;
          return { idx: idx, urut: it.soal.Urut, status: 'salah' };
        }
        esaiTotal++;
        const okEsai = isSimAnswered(ans, 2);
        if (okEsai) esaiDijawab++;
        return { idx: idx, urut: it.soal.Urut, status: okEsai ? 'manual' : 'kosong' };
      });
      const nilaiPg = pgTotal > 0 ? Number(((pgBenar / pgTotal) * 100).toFixed(2)) : 0;
      const effWeight = esaiTotal > 0 ? weights.pil / 100 : 1;
      const totalOtomatis = pgTotal > 0 ? Number((nilaiPg * effWeight).toFixed(2)) : 0;
      return {
        pgTotal: pgTotal, pgBenar: pgBenar, pgSalah: pgSalah,
        esaiTotal: esaiTotal, esaiDijawab: esaiDijawab,
        nilaiPg: nilaiPg, totalOtomatis: totalOtomatis,
        weights: weights, details: details
      };
    }

    function render(preserveScroll) {
      const prevOverlay = document.getElementById('cbtSimOverlay');
      const savedScroll = preserveScroll && prevOverlay ? prevOverlay.scrollTop : 0;

      const stats = computeStats();
      const topBarHtml =
        '<div class="bg-gradient-to-r from-indigo-900 via-sky-900 to-teal-900 text-slate-100 rounded-2xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-2.5 text-xs shadow-sm">' +
        '<div class="flex items-center gap-2 min-w-0">' +
        '<i data-lucide="eye" class="w-4 h-4 text-cyan-300 shrink-0"></i>' +
        '<span class="font-semibold text-cyan-200 whitespace-nowrap">Simulasi Ujian Siswa</span>' +
        '<span class="text-slate-200 hidden md:inline truncate">&middot; Pratinjau layar ujian (' + C.esc(paket.XKodeSoal) + ') &middot; Jawaban simulasi tidak disimpan ke database.</span></div>' +
        '<div class="flex flex-wrap items-center gap-2 shrink-0">' +
        '<label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/10 border border-white/20 cursor-pointer hover:bg-white/15">' +
        '<input type="checkbox" id="cbtSimAcakSoal" class="accent-cyan-400"' + (state.acakSoal ? ' checked' : '') + '>' +
        '<i data-lucide="shuffle" class="w-3 h-3"></i><span>Acak Soal</span></label>' +
        '<label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/10 border border-white/20 cursor-pointer hover:bg-white/15">' +
        '<input type="checkbox" id="cbtSimAcakOpsi" class="accent-cyan-400"' + (state.acakOpsi ? ' checked' : '') + '>' +
        '<span>Acak Opsi</span></label>' +
        '<button type="button" id="cbtSimResetBtn" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 border border-white/20 text-white font-semibold inline-flex items-center gap-1 cursor-pointer"><i data-lucide="rotate-ccw" class="w-3 h-3"></i> Reset</button>' +
        '<button type="button" id="cbtSimCloseBtn" class="px-3 py-1 rounded-lg bg-rose-500 hover:bg-rose-600 text-white font-bold inline-flex items-center gap-1 cursor-pointer"><i data-lucide="x" class="w-3.5 h-3.5"></i> Tutup Simulasi</button>' +
        '</div></div>';

      let bodyHtml = '';
      if (state.items.length === 0) {
        bodyHtml =
          '<div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8 text-center space-y-3">' +
          '<div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center mx-auto"><i data-lucide="play" class="w-6 h-6"></i></div>' +
          '<h3 class="font-display text-lg font-bold text-slate-900">Belum Ada Butir Soal untuk Disimulasikan</h3>' +
          '<p class="text-xs sm:text-sm text-slate-600 max-w-md mx-auto">Paket <strong>' + C.esc(paket.XKodeSoal) + '</strong> (' + C.esc(paket.XPaketSoal || mapelName) + ') belum memiliki butir soal. Silakan tambah atau impor soal terlebih dahulu.</p>' +
          '<button type="button" id="cbtSimEmptyClose" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl cursor-pointer">Kembali ke Bank Soal</button>' +
          '</div>';
      } else if (state.finished) {
        const sum = computeSummary();
        const elapsed = Math.max(0, DEFAULT_DURATION_SEC - state.remainingSec);
        bodyHtml =
          '<div class="bg-white border border-slate-200/80 rounded-2xl shadow-sm overflow-hidden">' +
          '<div class="bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500 px-6 py-6 text-white text-center">' +
          '<div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center mx-auto mb-3"><i data-lucide="check-circle-2" class="w-8 h-8"></i></div>' +
          '<h2 class="font-extrabold text-2xl font-display">Simulasi Ujian Selesai!</h2>' +
          '<p class="text-xs md:text-sm text-white/90 mt-1">' + C.esc(mapelName) + ' &middot; ' + C.esc(paket.XPaketSoal || paket.XKodeSoal) + ' &middot; Durasi: ' + formatSeconds(elapsed) + '</p>' +
          '</div>' +
          '<div class="p-6 md:p-8 space-y-6">' +
          '<p class="text-sm text-slate-600 text-center leading-relaxed">Pratinjau simulasi paket <strong class="text-slate-900 font-mono">' + C.esc(paket.XKodeSoal) + '</strong> selesai. Data jawaban simulasi ini bersifat sementara dan tidak memengaruhi nilai siswa.</p>' +
          '<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">' +
          '<div class="bg-emerald-50 border border-emerald-200/80 rounded-xl p-4"><div class="text-xs font-medium text-emerald-700">Benar (PG)</div><div class="text-2xl font-extrabold text-emerald-700 tabular-nums mt-1">' + sum.pgBenar + '</div></div>' +
          '<div class="bg-rose-50 border border-rose-200/80 rounded-xl p-4"><div class="text-xs font-medium text-rose-700">Salah (PG)</div><div class="text-2xl font-extrabold text-rose-700 tabular-nums mt-1">' + sum.pgSalah + '</div></div>' +
          '<div class="bg-indigo-50 border border-indigo-200/80 rounded-xl p-4"><div class="text-xs font-medium text-indigo-700">Skor PG (0–100)</div><div class="text-2xl font-extrabold text-indigo-700 tabular-nums mt-1">' + sum.nilaiPg + '</div></div>' +
          '<div class="bg-gradient-to-br from-sky-500 to-indigo-600 rounded-xl p-4 text-white shadow-xs"><div class="text-xs font-medium text-sky-100">Nilai Otomatis (' + (sum.esaiTotal > 0 ? 'Bobot PG ' + sum.weights.pil + '%' : '100% PG') + ')</div><div class="text-2xl font-extrabold tabular-nums mt-1">' + sum.totalOtomatis + '</div></div>' +
          '</div>' +
          (sum.esaiTotal > 0
            ? '<div class="bg-amber-50/80 border border-amber-200/80 rounded-xl px-4 py-3 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-2">' +
              '<span>Soal Isian / Esai terjawab: <strong>' + sum.esaiDijawab + ' / ' + sum.esaiTotal + '</strong> (Bobot paket ' + sum.weights.esai + '%).</span>' +
              '<span class="text-amber-700">Penilaian soal esai dikoreksi guru pada ujian asli.</span></div>'
            : '') +
          '<div class="space-y-2"><div class="text-xs font-bold text-slate-700">Status Per Nomor Soal (Klik nomor untuk meninjau ulang)</div>' +
          '<div class="flex flex-wrap gap-1.5">' +
          sum.details.map(function (d) {
            const cls = d.status === 'benar' ? 'bg-emerald-600 border-emerald-700 text-white'
              : (d.status === 'manual' ? 'bg-sky-600 border-sky-700 text-white'
                : (d.status === 'salah' ? 'bg-rose-600 border-rose-700 text-white' : 'bg-slate-100 border-slate-300 text-slate-600'));
            return '<button type="button" data-sim-review="' + d.idx + '" class="w-9 h-9 rounded-lg text-xs font-mono font-bold border cursor-pointer transition-all ' + cls + '" title="No. ' + (d.idx + 1) + ': ' + d.status + '">' + (d.idx + 1) + '</button>';
          }).join('') +
          '</div>' +
          '<div class="flex flex-wrap gap-3 text-[11px] text-slate-600 pt-1">' +
          '<span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-emerald-600 inline-block"></span> Benar</span>' +
          '<span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-rose-600 inline-block"></span> Salah</span>' +
          '<span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-sky-600 inline-block"></span> Esai Dijawab</span>' +
          '<span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-slate-200 border border-slate-300 inline-block"></span> Kosong</span>' +
          '</div></div>' +
          '<div class="flex flex-wrap justify-end gap-2.5 pt-3 border-t border-slate-100">' +
          '<button type="button" id="cbtSimBackToQ" class="px-4 py-2 text-xs font-semibold border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 cursor-pointer">Kembali ke Soal</button>' +
          '<button type="button" id="cbtSimRetryBtn" class="px-4 py-2 text-xs font-semibold bg-sky-600 hover:bg-sky-700 text-white rounded-xl inline-flex items-center gap-1.5 cursor-pointer"><i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Ulangi Simulasi</button>' +
          '<button type="button" id="cbtSimDoneClose" class="px-5 py-2 text-xs font-bold bg-gradient-to-r from-indigo-600 to-teal-600 hover:from-indigo-700 hover:to-teal-700 text-white rounded-xl cursor-pointer shadow-xs">Tutup Simulasi</button>' +
          '</div></div></div>';
      } else {
        const cur = state.items[state.idx];
        const q = cur.soal || {};
        const ans = state.answers[q.Urut];
        const isRagu = Boolean(state.raguMap[q.Urut]);
        const rawScale = Number(state.fontScale);
        const fontScale = Number.isFinite(rawScale) && rawScale >= 0.75 && rawScale <= 3 ? rawScale : 1;
        const fontPct = Math.round(fontScale * 100);
        const sharedFontSize = fontScale + 'rem';
        const timerCls = state.remainingSec <= 300 ? 'bg-rose-50 border border-rose-200 text-rose-700'
          : (state.remainingSec <= 900 ? 'bg-amber-50 border border-amber-200 text-amber-800' : 'bg-sky-50 border border-sky-200 text-sky-800');

        const mediaParts = [];
        if (q.XGambarTanya) {
          mediaParts.push(C.isSafeMediaUrl(q.XGambarTanya)
            ? C.renderMediaBlock(q.XGambarTanya, 'image', 'max-h-72 max-w-full rounded-xl border border-slate-200 bg-white object-contain')
            : '<div class="inline-flex items-center gap-1.5 bg-sky-50 border border-sky-200/80 text-sky-800 px-3 py-2 rounded-xl"><i data-lucide="image" class="w-3.5 h-3.5 text-sky-600"></i>Lampiran Gambar: <span class="font-mono">' + C.esc(q.XGambarTanya) + '</span></div>');
        }
        if (q.XAudioTanya) {
          mediaParts.push(C.isSafeMediaUrl(q.XAudioTanya)
            ? C.renderMediaBlock(q.XAudioTanya, 'audio')
            : '<div class="inline-flex items-center gap-1.5 bg-emerald-50 border border-emerald-200/80 text-emerald-800 px-3 py-2 rounded-xl mr-2"><i data-lucide="volume-2" class="w-3.5 h-3.5 text-emerald-600"></i>Lampiran Audio: <span class="font-mono">' + C.esc(q.XAudioTanya) + '</span></div>');
        }
        if (q.XVideoTanya) {
          mediaParts.push(C.isSafeMediaUrl(q.XVideoTanya)
            ? C.renderMediaBlock(q.XVideoTanya, 'video')
            : '<div class="inline-flex items-center gap-1.5 bg-rose-50 border border-rose-200/80 text-rose-800 px-3 py-2 rounded-xl"><i data-lucide="video" class="w-3.5 h-3.5 text-rose-600"></i>Lampiran Video: <span class="font-mono">' + C.esc(q.XVideoTanya) + '</span></div>');
        }
        const mediaHtml = mediaParts.length > 0 ? '<div class="mb-6 space-y-3 text-xs text-slate-600">' + mediaParts.join('') + '</div>' : '';

        const answerBody = cur.jenis === 2
          ? '<div><label class="block text-xs font-semibold text-indigo-800 mb-2">Ketik jawaban esai Anda di bawah ini</label>' +
            '<textarea id="cbtSimEssay" rows="7" style="font-size:' + sharedFontSize + '" class="w-full select-text bg-sky-50/40 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl p-4 text-slate-900 leading-relaxed outline-none transition-all" placeholder="Tuliskan jawaban uraian Anda secara lengkap...">' + C.esc((ans && ans.essay) || '') + '</textarea></div>'
          : '<div class="space-y-2.5" style="font-size:' + sharedFontSize + '">' + cur.options.map(function (o) {
              const selected = ans && ans.origNum === o.origNum;
              return '<button type="button" data-sim-opt="' + o.origNum + '" data-sim-letter="' + C.esc(o.letter) + '" class="w-full text-left flex items-start gap-3.5 p-3.5 rounded-xl border transition-all duration-150 cursor-pointer ' +
                (selected ? 'bg-gradient-to-r from-indigo-50 via-sky-50 to-indigo-50/70 border-indigo-500 ring-1 ring-indigo-300 text-slate-900 shadow-xs' : 'bg-white border-slate-200/90 hover:bg-sky-50/50 hover:border-sky-300 text-slate-800') + '">' +
                '<span class="min-w-[2rem] min-h-[2rem] w-[1.85em] h-[1.85em] rounded-lg flex items-center justify-center font-bold text-[0.8em] shrink-0 transition-all duration-150 ' + (selected ? 'bg-gradient-to-br from-indigo-600 to-sky-500 text-white shadow-xs' : 'bg-slate-100 text-slate-600') + '">' + C.esc(o.letter) + '</span>' +
                '<span class="flex-1 min-w-0 flex flex-col gap-2 break-words">' +
                (o.text ? '<span class="pt-0.5 leading-snug">' + C.renderMathText(o.text) + '</span>' : '') +
                (o.image
                  ? (C.isSafeMediaUrl(o.image)
                    ? C.renderMediaBlock(o.image, 'image', 'max-h-48 max-w-full rounded-xl border border-slate-200 bg-white object-contain self-start')
                    : '<span class="inline-flex items-center gap-1.5 text-xs bg-sky-50 border border-sky-200/80 text-sky-800 px-2.5 py-1.5 rounded-lg self-start"><i data-lucide="image" class="w-3.5 h-3.5 text-sky-600 shrink-0"></i><span class="font-mono truncate max-w-xs">' + C.esc(o.image) + '</span></span>')
                  : '') +
                '</span></button>';
            }).join('') + '</div>';

        const gridHtml = state.showGrid
          ? '<aside class="w-full lg:w-68 shrink-0 bg-white rounded-2xl shadow-sm overflow-hidden border border-indigo-100/80">' +
            '<div class="h-1.5 bg-gradient-to-r from-sky-500 via-indigo-500 to-violet-500"></div><div class="p-5">' +
            '<div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100"><h3 class="font-bold text-sm text-slate-900 font-display">Navigasi Soal</h3>' +
            '<button type="button" id="cbtSimCloseGrid" class="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer" aria-label="Tutup navigasi soal"><i data-lucide="x" class="w-4 h-4"></i></button></div>' +
            '<div class="grid grid-cols-5 gap-2">' +
            state.items.map(function (gIt, gIdx) {
              const gAns = state.answers[gIt.soal.Urut];
              const gAnswered = isSimAnswered(gAns, gIt.jenis);
              const gRagu = Boolean(state.raguMap[gIt.soal.Urut]);
              const isCurr = gIdx === state.idx;
              const bCls = gRagu ? 'bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-xs'
                : (gAnswered ? 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-700');
              return '<button type="button" data-sim-jump="' + gIdx + '" class="relative h-10 rounded-xl font-bold text-xs flex items-center justify-center transition-all cursor-pointer tabular-nums ' + bCls + (isCurr ? ' ring-2 ring-indigo-500 ring-offset-2' : '') + '">' + (gIdx + 1) +
                (gAns && gAns.displayLetter ? '<span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-white text-teal-700 text-[9px] font-extrabold flex items-center justify-center shadow-xs border border-teal-200">' + C.esc(gAns.displayLetter) + '</span>' : '') +
                '</button>';
            }).join('') +
            '</div>' +
            '<div class="mt-4 pt-3 border-t border-slate-100 text-xs space-y-2 text-slate-600 tabular-nums">' +
            '<div class="flex justify-between items-center"><span>Sudah dijawab</span><strong class="text-emerald-700">' + stats.answered + '</strong></div>' +
            '<div class="flex justify-between items-center"><span>Ragu-ragu</span><strong class="text-amber-700">' + stats.ragu + '</strong></div>' +
            '<div class="flex justify-between items-center"><span>Belum dijawab</span><strong class="text-slate-700">' + (stats.total - stats.answered) + '</strong></div></div>' +
            '<button type="button" id="cbtSimFinishSide" class="mt-4 w-full bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs py-2.5 rounded-xl transition-all cursor-pointer shadow-xs">Selesai &amp; Lihat Hasil</button>' +
            '</div></aside>'
          : '';

        bodyHtml =
          '<div class="bg-white rounded-2xl shadow-sm border border-indigo-100/80 px-5 py-3.5 flex flex-wrap items-center justify-between gap-4">' +
          '<div class="flex items-center gap-3 min-w-0">' +
          '<div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 to-sky-500 text-white shadow-xs flex items-center justify-center shrink-0"><i data-lucide="book-open-check" class="w-5 h-5"></i></div>' +
          '<div class="min-w-0"><div class="font-bold text-base text-slate-900 font-display truncate">' + C.esc(mapelName || paket.XPaketSoal || paket.XKodeSoal) + '</div>' +
          '<div class="text-xs text-slate-500 mt-0.5 truncate">Simulasi Peserta <span class="mx-1 text-slate-300">&middot;</span> <span class="font-mono font-semibold text-indigo-700">' + C.esc(paket.XKodeSoal) + '</span>' +
          (paket.XPaketSoal ? ' <span class="mx-1 text-slate-300">&middot;</span> ' + C.esc(paket.XPaketSoal) : '') + '</div></div></div>' +
          '<div class="flex items-center gap-3 shrink-0 ml-auto">' +
          '<div class="hidden md:flex flex-col items-end gap-1 w-32"><div class="text-[11px] font-semibold text-slate-600 tabular-nums">Progres ' + stats.pct + '%</div>' +
          '<div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-full bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500 transition-all duration-300" style="width:' + stats.pct + '%"></div></div></div>' +
          '<div class="px-3.5 py-2 rounded-xl flex items-center gap-2 transition-colors ' + timerCls + '"><i data-lucide="clock" class="w-4 h-4 shrink-0"></i><span id="cbtSimTimerText" class="font-mono font-bold text-sm tracking-wider tabular-nums">' + formatSeconds(state.remainingSec) + '</span></div>' +
          '<button type="button" id="cbtSimToggleGrid" class="bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 text-indigo-800 text-xs font-bold px-3.5 py-2 rounded-xl flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums"><i data-lucide="layout-grid" class="w-4 h-4"></i> Soal (' + stats.answered + '/' + stats.total + ')</button>' +
          '</div></div>' +
          '<div class="flex flex-col lg:flex-row gap-5 items-start"><div class="flex-1 w-full space-y-4">' +
          '<div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-slate-200/70"><div class="h-1.5 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500"></div>' +
          '<div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50/80 to-indigo-50/30 flex flex-wrap items-center justify-between gap-2.5">' +
          '<div class="flex items-center gap-2 text-sm min-w-0">' +
          '<span class="inline-flex items-center justify-center bg-gradient-to-br from-indigo-600 to-sky-600 text-white font-bold text-xs px-3 py-1 rounded-lg tabular-nums shrink-0">Soal No. ' + (state.idx + 1) + '</span>' +
          '<span class="text-slate-300" aria-hidden="true">&middot;</span>' +
          '<span class="text-xs font-semibold text-slate-600 whitespace-nowrap">' + (cur.jenis === 2 ? 'Esai' : 'Pilihan Ganda') + '</span>' +
          (isRagu ? '<span class="text-slate-300" aria-hidden="true">&middot;</span><span class="text-xs font-bold text-amber-700 whitespace-nowrap">Ragu-ragu</span>' : '') +
          '</div><div class="inline-flex items-center gap-0.5 border border-slate-200 rounded-xl p-1 bg-white shadow-2xs shrink-0" role="group" aria-label="Pengaturan ukuran huruf soal dan opsi">' +
          '<button type="button" id="cbtSimFontDown" ' + (fontScale <= 0.75 ? 'disabled ' : '') + 'aria-label="Perkecil soal dan opsi" title="Perkecil soal dan opsi" class="w-8 h-8 flex items-center justify-center text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 rounded-lg transition-colors cursor-pointer disabled:opacity-35 disabled:cursor-not-allowed"><i data-lucide="minus" class="w-4 h-4"></i></button>' +
          '<button type="button" id="cbtSimFontReset" aria-label="Reset ukuran soal dan opsi ke 100%" title="Klik untuk reset ke 100%" class="min-w-[3.25rem] px-1.5 h-8 text-xs font-mono font-bold text-slate-800 hover:bg-slate-100 rounded-lg tabular-nums transition-colors cursor-pointer">' + fontPct + '%</button>' +
          '<button type="button" id="cbtSimFontUp" ' + (fontScale >= 3 ? 'disabled ' : '') + 'aria-label="Perbesar soal dan opsi hingga 300%" title="Perbesar soal dan opsi (maks. 300%)" class="w-8 h-8 flex items-center justify-center text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 rounded-lg transition-colors cursor-pointer disabled:opacity-35 disabled:cursor-not-allowed"><i data-lucide="plus" class="w-4 h-4"></i></button>' +
          '</div></div>' +
          '<div class="p-4 sm:p-6 md:p-7 overflow-x-auto break-words" style="font-size:' + sharedFontSize + '"><div class="text-slate-900 leading-relaxed mb-6 whitespace-pre-wrap break-words [&_p]:text-[1em] [&_li]:text-[1em]">' + C.renderMathText(q.XTanya || 'Soal tidak tersedia.') + '</div>' + mediaHtml + answerBody + '</div></div>' +
          '<div class="flex items-center justify-between gap-2.5 sm:gap-3">' +
          '<button type="button" id="cbtSimPrev" ' + (state.idx === 0 ? 'disabled ' : '') + 'aria-label="Sebelumnya" title="Sebelumnya" class="min-h-[44px] min-w-[48px] sm:min-w-0 bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white border border-blue-600 shadow-xs font-semibold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-blue-500"><i data-lucide="chevron-left" class="w-5 h-5 sm:w-4 sm:h-4"></i><span class="hidden sm:inline">Sebelumnya</span></button>' +
          '<label aria-label="' + (isRagu ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu') + '" title="' + (isRagu ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu') + '" class="min-h-[44px] min-w-[48px] sm:min-w-0 cursor-pointer font-bold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl inline-flex items-center justify-center gap-2 select-none transition-all border shrink-0 ' + (isRagu ? 'bg-gradient-to-r from-amber-500 to-orange-500 border-amber-600 text-white ring-2 ring-amber-300 shadow-xs' : 'bg-amber-400 hover:bg-amber-500 border-amber-500 text-amber-950 shadow-xs') + '">' +
          '<input type="checkbox" id="cbtSimRaguCheck" class="sr-only sm:not-sr-only sm:w-4 sm:h-4 accent-amber-700"' + (isRagu ? ' checked' : '') + '><i data-lucide="flag" class="w-5 h-5 sm:w-3.5 sm:h-3.5"></i><span class="hidden sm:inline">Ragu-ragu</span></label>' +
          (state.idx < state.items.length - 1
            ? '<button type="button" id="cbtSimNext" aria-label="Berikutnya" title="Berikutnya" class="min-h-[44px] min-w-[48px] sm:min-w-0 bg-purple-600 hover:bg-purple-700 border border-purple-600 text-white font-bold text-xs md:text-sm px-3.5 sm:px-5 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer shadow-xs whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-purple-500"><span class="hidden sm:inline">Berikutnya</span><i data-lucide="chevron-right" class="w-5 h-5 sm:w-4 sm:h-4"></i></button>'
            : '<button type="button" id="cbtSimFinish" aria-label="Selesai Simulasi" title="Selesai Simulasi" class="min-h-[44px] bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs md:text-sm px-4 sm:px-6 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer shadow-xs whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-emerald-500"><i data-lucide="check-circle-2" class="w-5 h-5 sm:w-4 sm:h-4"></i><span>Selesai<span class="hidden sm:inline"> Simulasi</span></span></button>') +
          '</div></div>' + gridHtml + '</div>';
      }

      slot.innerHTML =
        '<div id="cbtSimOverlay" class="fixed inset-0 z-[140] min-h-[100dvh] bg-slate-100 overflow-y-auto overscroll-none">' +
        '<div class="max-w-7xl mx-auto p-2 sm:p-5 lg:p-8 space-y-4 sm:space-y-5">' +
        topBarHtml + bodyHtml +
        '</div></div>';

      const newOverlay = document.getElementById('cbtSimOverlay');
      if (newOverlay && preserveScroll) newOverlay.scrollTop = savedScroll;
      C.refreshIcons();

      const acakSoalCb = document.getElementById('cbtSimAcakSoal');
      if (acakSoalCb) acakSoalCb.onchange = function () { state.acakSoal = acakSoalCb.checked; state.idx = 0; buildItems(); render(); };
      const acakOpsiCb = document.getElementById('cbtSimAcakOpsi');
      if (acakOpsiCb) acakOpsiCb.onchange = function () { state.acakOpsi = acakOpsiCb.checked; buildItems(); render(true); };
      const resetBtn = document.getElementById('cbtSimResetBtn');
      if (resetBtn) resetBtn.onclick = resetSim;
      const closeBtn = document.getElementById('cbtSimCloseBtn');
      if (closeBtn) closeBtn.onclick = closeModal;
      const emptyClose = document.getElementById('cbtSimEmptyClose');
      if (emptyClose) emptyClose.onclick = closeModal;

      if (state.finished) {
        const backBtn = document.getElementById('cbtSimBackToQ');
        if (backBtn) backBtn.onclick = function () { state.finished = false; startTimer(); render(); };
        const retryBtn = document.getElementById('cbtSimRetryBtn');
        if (retryBtn) retryBtn.onclick = resetSim;
        const doneClose = document.getElementById('cbtSimDoneClose');
        if (doneClose) doneClose.onclick = closeModal;
        slot.querySelectorAll('[data-sim-review]').forEach(function (rb) {
          rb.onclick = function () { state.idx = Number(rb.dataset.simReview || 0); state.finished = false; startTimer(); render(); };
        });
        return;
      }

      if (state.items.length === 0) return;

      const cur = state.items[state.idx];
      slot.querySelectorAll('[data-sim-opt]').forEach(function (ob) {
        ob.onclick = function () {
          state.answers[cur.soal.Urut] = { origNum: Number(ob.dataset.simOpt), displayLetter: ob.dataset.simLetter || '' };
          render(true);
        };
      });
      const essayEl = document.getElementById('cbtSimEssay');
      if (essayEl) {
        essayEl.oninput = function () {
          const prevA = state.answers[cur.soal.Urut] || {};
          state.answers[cur.soal.Urut] = Object.assign({}, prevA, { essay: essayEl.value });
        };
      }
      const prevBtn = document.getElementById('cbtSimPrev');
      if (prevBtn) prevBtn.onclick = function () { if (state.idx > 0) { state.idx--; render(); } };
      const nextBtn = document.getElementById('cbtSimNext');
      if (nextBtn) nextBtn.onclick = function () { if (state.idx < state.items.length - 1) { state.idx++; render(); } };
      const raguCb = document.getElementById('cbtSimRaguCheck');
      if (raguCb) raguCb.onchange = function () { state.raguMap[cur.soal.Urut] = raguCb.checked; render(true); };
      const tgBtn = document.getElementById('cbtSimToggleGrid');
      if (tgBtn) tgBtn.onclick = function () { state.showGrid = !state.showGrid; render(true); };
      const cgBtn = document.getElementById('cbtSimCloseGrid');
      if (cgBtn) cgBtn.onclick = function () { state.showGrid = false; render(true); };
      slot.querySelectorAll('[data-sim-jump]').forEach(function (jb) {
        jb.onclick = function () { state.idx = Number(jb.dataset.simJump || 0); render(); };
      });
      const sfDown = document.getElementById('cbtSimFontDown');
      if (sfDown) sfDown.onclick = function () {
        const curScale = Number(state.fontScale) || 1;
        state.fontScale = Math.max(0.75, Math.round((curScale - 0.25) * 100) / 100);
        render(true);
      };
      const sfReset = document.getElementById('cbtSimFontReset');
      if (sfReset) sfReset.onclick = function () {
        state.fontScale = 1;
        render(true);
      };
      const sfUp = document.getElementById('cbtSimFontUp');
      if (sfUp) sfUp.onclick = function () {
        const curScale = Number(state.fontScale) || 1;
        state.fontScale = Math.min(3, Math.round((curScale + 0.25) * 100) / 100);
        render(true);
      };
      const finishBtn = document.getElementById('cbtSimFinish');
      if (finishBtn) finishBtn.onclick = function () { stopTimer(); state.finished = true; render(); };
      const finishSide = document.getElementById('cbtSimFinishSide');
      if (finishSide) finishSide.onclick = function () { stopTimer(); state.finished = true; render(); };
    }

    buildItems();
    startTimer();
    render();
  };
})();
</script>

