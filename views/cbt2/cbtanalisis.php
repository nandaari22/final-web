<?php
declare(strict_types=1);

/**
 * Modul: Analisis Butir Soal Ujian CBT 2
 * File: views/cbt2/cbtanalisis.php
 */

if (!function_exists('cbt2AnalisisSanitizeHtml')) {
    function cbt2AnalisisSanitizeHtml(string $html): string
    {
        $raw = trim($html);
        if ($raw === '') {
            return '';
        }
        $raw = preg_replace('#<(script|style|iframe|object|embed|svg|form|noscript)[^>]*>[\s\S]*?</\1>#i', '', $raw) ?? $raw;
        $raw = preg_replace('#<(script|style|iframe|object|embed|input|button|meta|link)[^>]*/?>#i', '', $raw) ?? $raw;
        $raw = preg_replace('#<a\b[^>]*>\s*</a>#i', '', $raw) ?? $raw;
        $raw = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $raw) ?? $raw;
        $raw = preg_replace('/(href|src)\s*=\s*(?:"\s*(?:javascript|vbscript):[^"]*"|\'\s*(?:javascript|vbscript):[^\']*\')/i', '$1=""', $raw) ?? $raw;
        $raw = preg_replace_callback('/<img\b([^>]*)>/i', static function (array $m): string {
            $attrs = $m[1] ?? '';
            if (preg_match('/src\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $sm) !== 1) {
                return '';
            }
            $src = trim((string)(($sm[1] ?? '') !== '' ? $sm[1] : ($sm[2] ?? '')));
            if (function_exists('normalizeMediaUrl')) {
                $src = normalizeMediaUrl($src);
            }
            $isSafe = preg_match('#^data:image/(png|jpeg|jpg|gif|webp|bmp);base64,[A-Za-z0-9+/=\s]+$#i', $src) === 1
                || preg_match('#^https?://[^\s"\']+$#i', $src) === 1
                || preg_match('#^/(?:assets|cbt2|api/media-library|public)/[^\s"\']+$#i', $src) === 1
                || preg_match('#^(?:\.?/)?(?:sekolahku/)?api\.php\?action=media_drive_file&id=[A-Za-z0-9_-]+$#i', $src) === 1;
            if (!$isSafe) {
                return '';
            }
            $alt = '';
            if (preg_match('/alt\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $am) === 1) {
                $altText = ($am[1] ?? '') !== '' ? $am[1] : ($am[2] ?? '');
                $alt = ' alt="' . htmlspecialchars($altText, ENT_QUOTES, 'UTF-8') . '"';
            }
            $cleanSrc = htmlspecialchars((string)preg_replace('/\s+/', '', $src), ENT_QUOTES, 'UTF-8');
            return '<img src="' . $cleanSrc . '"' . $alt . ' referrerpolicy="no-referrer" class="max-w-full max-h-60 h-auto rounded-lg border border-slate-200 my-1.5" />';
        }, $raw) ?? $raw;
        return trim($raw);
    }
}

if (!function_exists('cbt2AnalisisRenderRichText')) {
    function cbt2AnalisisRenderRichText(string $raw): string
    {
        $val = str_replace(["\r\n", "\r"], "\n", $raw);
        if (trim($val) === '') {
            return '<span class="text-slate-400 italic">-</span>';
        }
        $hasHtml = preg_match('/<[a-z][\s\S]*>/i', $val) === 1;
        if ($hasHtml) {
            return '<div class="cbt2-math-render [&_p]:my-1 [&_p:empty]:min-h-[1em] break-words">'
                . cbt2AnalisisSanitizeHtml($val)
                . '</div>';
        }
        return '<div class="cbt2-math-render whitespace-pre-wrap break-words">' . e($val) . '</div>';
    }
}

$lkFilter = cbt2BuildLevelKelasFilter($cbt2Db, $cbt2ActiveTp);
$selectedKelasId = $lkFilter['selectedKelasId'];
$selectedKelasName = $lkFilter['selectedKelasName'];
$studentSet = $lkFilter['studentSet'];

$classStudents = array_values(array_filter($cbt2Db['master_siswa'] ?? [], static function (array $s) use ($selectedKelasId, $studentSet): bool {
    if ($selectedKelasId === '') {
        return true;
    }
    return isset($studentSet[(string)($s['id_siswa'] ?? '')]);
}));
usort($classStudents, static fn(array $a, array $b): int => strnatcasecmp((string)($a['nama'] ?? ''), (string)($b['nama'] ?? '')));

$reqSiswa = isset($_GET['siswa']) ? (int)$_GET['siswa'] : 0;
$filterSiswa = 0;
$selectedSiswaObj = null;
$selectedSiswaNama = '';
if ($reqSiswa > 0) {
    foreach ($classStudents as $cs) {
        if ((int)($cs['id_siswa'] ?? 0) === $reqSiswa) {
            $filterSiswa = $reqSiswa;
            $selectedSiswaObj = $cs;
            $selectedSiswaNama = trim((string)($cs['nama'] ?? ''));
            break;
        }
    }
}

$jadwalMap = cbt2IndexBy($cbt2Db['cbt_jadwal'] ?? [], 'id_jadwal');
$validJadwals = [];
foreach (($cbt2Db['cbt_jadwal'] ?? []) as $jOpt) {
    $bkOpt = $cbt2BankMap[(string)($jOpt['id_bank'] ?? '')] ?? [];
    $parts = array_filter([
        trim((string)($bkOpt['bank_kode'] ?? '')),
        trim((string)($bkOpt['bank_nama'] ?? '')),
    ], static fn(string $v): bool => $v !== '');
    $label = count($parts) > 0 ? implode(' - ', $parts) : ('Jadwal #' . (int)($jOpt['id_jadwal'] ?? 0));
    $validJadwals[] = ['jadwal' => $jOpt, 'label' => $label];
}
$firstJadwalId = (int)($validJadwals[0]['jadwal']['id_jadwal'] ?? 0);
$filterJadwal = isset($_GET['jadwal']) ? (int)$_GET['jadwal'] : $firstJadwalId;
$selectedJadwal = $jadwalMap[(string)$filterJadwal] ?? null;
$targetBankId = isset($_GET['bank_id']) && (int)$_GET['bank_id'] > 0
    ? (int)$_GET['bank_id']
    : ($selectedJadwal !== null ? (int)($selectedJadwal['id_bank'] ?? 0) : 0);

$soalList = array_values(array_filter($cbt2Db['cbt_soal'] ?? [], static function (array $s) use ($targetBankId): bool {
    return $targetBankId <= 0 || (int)($s['bank_id'] ?? 0) === $targetBankId;
}));
usort($soalList, static fn(array $a, array $b): int => ((int)($a['nomor_soal'] ?? 0)) <=> ((int)($b['nomor_soal'] ?? 0)));

$jawabanList = array_values(array_filter($cbt2Db['cbt_soal_siswa'] ?? [], static function (array $jw) use ($selectedKelasId, $studentSet, $filterJadwal, $targetBankId, $filterSiswa): bool {
    if ($filterJadwal > 0 && (int)($jw['id_jadwal'] ?? 0) !== $filterJadwal) {
        return false;
    }
    if ($targetBankId > 0 && (int)($jw['id_bank'] ?? 0) !== $targetBankId) {
        return false;
    }
    if ($filterSiswa > 0) {
        return (int)($jw['id_siswa'] ?? 0) === $filterSiswa;
    }
    if ($selectedKelasId === '') {
        return true;
    }
    return isset($studentSet[(string)($jw['id_siswa'] ?? '')]);
}));

$stats = [];
$studentAttemptBySoal = [];
foreach ($jawabanList as $jw) {
    $sid = (string)($jw['id_soal'] ?? '');
    if ($sid === '') {
        continue;
    }
    if (!isset($stats[$sid])) {
        $stats[$sid] = ['total' => 0, 'benar' => 0];
    }
    $stats[$sid]['total']++;
    if ((float)($jw['nilai_koreksi'] ?? 0) > 0) {
        $stats[$sid]['benar']++;
    }
    if ($filterSiswa > 0 && !isset($studentAttemptBySoal[$sid])) {
        $studentAttemptBySoal[$sid] = $jw;
    }
}

$cntMudah = 0;
$cntSedang = 0;
$cntSukar = 0;
$studentReviewItems = [];
$cntSiswaBenar = 0;
$cntSiswaSebagian = 0;
$cntSiswaSalah = 0;
$cntSiswaBelum = 0;
$cntSiswaPending = 0;

if ($filterSiswa > 0) {
    foreach ($soalList as $idx => $so) {
        $sid = (string)($so['id_soal'] ?? '');
        $jenis = (int)($so['jenis'] ?? 1);
        $attempt = $studentAttemptBySoal[$sid] ?? null;
        $rawAnswer = is_array($attempt) ? trim((string)($attempt['jawaban_siswa'] ?? '')) : '';
        $hasAnswered = $attempt !== null && $rawAnswer !== '' && $rawAnswer !== '[]' && $rawAnswer !== '{}';
        $scoreVal = is_array($attempt) ? (float)($attempt['nilai_koreksi'] ?? 0) : 0.0;
        $nilaiAuto = is_array($attempt) ? (int)($attempt['nilai_otomatis'] ?? 0) : 0;

        $statusKey = 'unanswered';
        if ($hasAnswered) {
            if (($jenis === 2 || $jenis === 3) && $scoreVal > 0 && $scoreVal < 0.99) {
                $statusKey = 'sebagian';
                $cntSiswaSebagian++;
            } elseif ($jenis === 5 && $nilaiAuto === 0 && $scoreVal <= 0) {
                $statusKey = 'pending';
                $cntSiswaPending++;
            } elseif ($scoreVal > 0) {
                $statusKey = 'benar';
                $cntSiswaBenar++;
            } else {
                $statusKey = 'salah';
                $cntSiswaSalah++;
            }
        } else {
            $cntSiswaBelum++;
        }

        $studentReviewItems[] = [
            'idx' => $idx,
            'soal' => $so,
            'attempt' => $attempt,
            'jenis' => $jenis,
            'rawAnswer' => $rawAnswer,
            'hasAnswered' => $hasAnswered,
            'scoreVal' => $scoreVal,
            'statusKey' => $statusKey,
        ];
    }

    $studentNilaiRow = null;
    foreach (($cbt2Db['cbt_nilai'] ?? []) as $nRow) {
        if ((int)($nRow['id_siswa'] ?? 0) === $filterSiswa && ($filterJadwal <= 0 || (int)($nRow['id_jadwal'] ?? 0) === $filterJadwal)) {
            $studentNilaiRow = $nRow;
            break;
        }
    }
} else {
    foreach ($soalList as $so) {
        $sid = (string)($so['id_soal'] ?? '');
        $st = $stats[$sid] ?? ['total' => 0, 'benar' => 0];
        if ($st['total'] > 0) {
            $p = (int)round(($st['benar'] / $st['total']) * 100);
            if ($p >= 70) {
                $cntMudah++;
            } elseif ($p >= 35) {
                $cntSedang++;
            } else {
                $cntSukar++;
            }
        }
    }
}

$siswaControlHtml = '<div class="flex items-center gap-1.5">'
    . '<label class="text-[11px] font-semibold text-slate-500 whitespace-nowrap">Siswa</label>'
    . '<select name="siswa" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800 max-w-[220px]">'
    . '<option value="0"' . ($filterSiswa === 0 ? ' selected' : '') . '>Semua Siswa (' . count($classStudents) . ')</option>';
foreach ($classStudents as $cs) {
    $csId = (int)($cs['id_siswa'] ?? 0);
    $csNama = trim((string)($cs['nama'] ?? ('Siswa #' . $csId)));
    $csNis = trim((string)($cs['nis'] ?? ''));
    $csLabel = $csNis !== '' ? ($csNama . ' (' . $csNis . ')') : $csNama;
    $sel = $csId === $filterSiswa ? ' selected' : '';
    $siswaControlHtml .= '<option value="' . $csId . '"' . $sel . '>' . e($csLabel) . '</option>';
}
$siswaControlHtml .= '</select></div>';

$jadwalControlHtml = '';
if (count($validJadwals) > 0) {
    $jadwalControlHtml = '<select name="jadwal" onchange="this.form.submit()" class="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800">';
    foreach ($validJadwals as $vj) {
        $jid = (int)($vj['jadwal']['id_jadwal'] ?? 0);
        $sel = $jid === $filterJadwal ? ' selected' : '';
        $jadwalControlHtml .= '<option value="' . $jid . '"' . $sel . '>' . e($vj['label']) . '</option>';
    }
    $jadwalControlHtml .= '</select>';
}
$extraControlsHtml = $siswaControlHtml . $jadwalControlHtml;

if ($filterSiswa > 0) {
    $heroStatsHtml = '<div class="grid grid-cols-3 gap-2">'
        . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">'
        . '<div class="text-base font-extrabold tabular-nums">' . $cntSiswaBenar . '</div>'
        . '<div class="text-[10px] text-emerald-100">Benar</div></div>'
        . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">'
        . '<div class="text-base font-extrabold tabular-nums">' . $cntSiswaSebagian . '</div>'
        . '<div class="text-[10px] text-amber-100">Sebagian</div></div>'
        . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">'
        . '<div class="text-base font-extrabold tabular-nums">' . $cntSiswaSalah . '</div>'
        . '<div class="text-[10px] text-rose-100">Salah</div></div>'
        . '</div>';
} else {
    $heroStatsHtml = '<div class="grid grid-cols-3 gap-2">'
        . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">'
        . '<div class="text-base font-extrabold tabular-nums">' . $cntMudah . '</div>'
        . '<div class="text-[10px] text-emerald-100">Mudah</div></div>'
        . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">'
        . '<div class="text-base font-extrabold tabular-nums">' . $cntSedang . '</div>'
        . '<div class="text-[10px] text-amber-100">Sedang</div></div>'
        . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">'
        . '<div class="text-base font-extrabold tabular-nums">' . $cntSukar . '</div>'
        . '<div class="text-[10px] text-rose-100">Sukar</div></div>'
        . '</div>';
}
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Analisis Butir Soal',
      $filterSiswa > 0
          ? 'Tinjauan detail soal, jawaban siswa, kunci jawaban, dan status benar / salah.'
          : 'Distribusi ketepatan jawaban peserta dan tingkat kesukaran setiap butir soal.',
      'Pelaksanaan Ujian · Evaluasi Soal',
      'from-cyan-700 via-teal-700 to-emerald-600',
      $heroStatsHtml,
      'bar-chart-3'
  ) ?>

  <section class="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up cbt2-stagger-1">
    <div class="h-1 w-full bg-gradient-to-r from-cyan-500 via-teal-500 to-emerald-500"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex flex-wrap items-center gap-2">
          <?= cbt2RenderLevelKelasFilterBar($lkFilter, 'ujian-cbt-2-cbtanalisis', $extraControlsHtml) ?>
        </div>
        <span class="text-xs font-semibold text-slate-700 tabular-nums"><?= count($soalList) ?> butir soal · <?= e($selectedKelasName) ?><?= $selectedSiswaNama !== '' ? ' · ' . e($selectedSiswaNama) : '' ?></span>
      </div>

      <?php if (count($soalList) === 0): ?>
        <?= cbt2RenderEmptyState('Belum ada data analisis soal', 'Analisis otomatis tersedia setelah terdapat butir soal pada bank soal jadwal terpilih.', 'bar-chart-3') ?>
      <?php elseif ($filterSiswa > 0): ?>
        <?php
          $siswaNis = trim((string)($selectedSiswaObj['nis'] ?? ''));
          $totalScoreStr = is_array($studentNilaiRow ?? null) && function_exists('cbt2TotalScore')
              ? number_format(cbt2TotalScore($studentNilaiRow), 2)
              : null;
        ?>
        <div class="rounded-xl border border-teal-200 bg-gradient-to-r from-teal-50/70 via-white to-emerald-50/60 p-3 flex flex-wrap items-center justify-between gap-2.5">
          <div class="space-y-0.5">
            <div class="text-xs sm:text-sm font-bold text-slate-900">
              <?= e($selectedSiswaNama !== '' ? $selectedSiswaNama : ('Siswa #' . $filterSiswa)) ?>
              <?php if ($siswaNis !== ''): ?>
                <span class="ml-1.5 text-[11px] font-mono font-semibold text-slate-500">(NIS: <?= e($siswaNis) ?>)</span>
              <?php endif; ?>
            </div>
            <div class="text-[11px] text-slate-600 flex flex-wrap items-center gap-x-3 gap-y-1 tabular-nums">
              <span class="text-emerald-700 font-semibold">Benar: <?= $cntSiswaBenar ?></span>
              <?php if ($cntSiswaSebagian > 0): ?>
                <span class="text-amber-700 font-semibold">Sebagian: <?= $cntSiswaSebagian ?></span>
              <?php endif; ?>
              <span class="text-rose-700 font-semibold">Salah: <?= $cntSiswaSalah ?></span>
              <?php if ($cntSiswaPending > 0): ?>
                <span class="text-indigo-700 font-semibold">Belum Dikoreksi: <?= $cntSiswaPending ?></span>
              <?php endif; ?>
              <span class="text-slate-500 font-medium">Belum Dijawab: <?= $cntSiswaBelum ?></span>
              <?php if ($totalScoreStr !== null): ?>
                <span class="px-2 py-0.5 rounded bg-teal-600 text-white font-bold">Nilai Total: <?= e($totalScoreStr) ?></span>
              <?php endif; ?>
            </div>
          </div>
          <div class="flex flex-wrap items-center gap-1.5" id="cbt2AnalisisStatusFilters">
            <button type="button" data-status-filter="all" data-active-cls="bg-teal-700 text-white border border-teal-700" data-idle-cls="bg-white border border-slate-200 text-slate-700 hover:bg-slate-50" class="cbt2-analisis-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-teal-700 text-white border border-teal-700 cursor-pointer">
              Semua (<?= count($studentReviewItems) ?>)
            </button>
            <button type="button" data-status-filter="benar" data-active-cls="bg-emerald-600 text-white border border-emerald-600" data-idle-cls="bg-white border border-emerald-200 text-emerald-700 hover:bg-emerald-50" class="cbt2-analisis-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white border border-emerald-200 text-emerald-700 hover:bg-emerald-50 cursor-pointer">
              Benar (<?= $cntSiswaBenar ?>)
            </button>
            <?php if ($cntSiswaSebagian > 0): ?>
              <button type="button" data-status-filter="sebagian" data-active-cls="bg-amber-500 text-white border border-amber-500" data-idle-cls="bg-white border border-amber-200 text-amber-700 hover:bg-amber-50" class="cbt2-analisis-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white border border-amber-200 text-amber-700 hover:bg-amber-50 cursor-pointer">
                Sebagian (<?= $cntSiswaSebagian ?>)
              </button>
            <?php endif; ?>
            <button type="button" data-status-filter="salah" data-active-cls="bg-rose-600 text-white border border-rose-600" data-idle-cls="bg-white border border-rose-200 text-rose-700 hover:bg-rose-50" class="cbt2-analisis-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 cursor-pointer">
              Salah (<?= $cntSiswaSalah ?>)
            </button>
            <?php if ($cntSiswaBelum > 0): ?>
              <button type="button" data-status-filter="unanswered" data-active-cls="bg-slate-700 text-white border border-slate-700" data-idle-cls="bg-white border border-slate-200 text-slate-600 hover:bg-slate-50" class="cbt2-analisis-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 cursor-pointer">
                Kosong (<?= $cntSiswaBelum ?>)
              </button>
            <?php endif; ?>
          </div>
        </div>

        <div class="space-y-3" id="cbt2AnalisisStudentList">
          <?php foreach ($studentReviewItems as $item):
            $so = $item['soal'];
            $attempt = $item['attempt'];
            $jenis = $item['jenis'];
            $statusKey = $item['statusKey'];
            $hasAnswered = $item['hasAnswered'];
            $rawAnswer = $item['rawAnswer'];
            $scoreVal = $item['scoreVal'];

            $cardBorder = match ($statusKey) {
                'benar' => 'border-emerald-200 bg-white',
                'sebagian' => 'border-amber-200 bg-white',
                'salah' => 'border-rose-200 bg-white',
                'pending' => 'border-indigo-200 bg-white',
                default => 'border-slate-200 bg-slate-50/40',
            };
            $headerBg = match ($statusKey) {
                'benar' => 'bg-emerald-50/80 border-emerald-200/80',
                'sebagian' => 'bg-amber-50/80 border-amber-200/80',
                'salah' => 'bg-rose-50/80 border-rose-200/80',
                'pending' => 'bg-indigo-50/80 border-indigo-200/80',
                default => 'bg-slate-100/80 border-slate-200',
            };
            $badgeHtml = match ($statusKey) {
                'benar' => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-emerald-600 text-white text-[11px] font-bold"><i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>Benar</span>',
                'sebagian' => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-amber-500 text-white text-[11px] font-bold"><i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>Sebagian</span>',
                'salah' => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-rose-600 text-white text-[11px] font-bold"><i data-lucide="x-circle" class="w-3.5 h-3.5"></i>Salah</span>',
                'pending' => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-indigo-600 text-white text-[11px] font-bold"><i data-lucide="clock" class="w-3.5 h-3.5"></i>Menunggu Koreksi</span>',
                default => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-slate-500 text-white text-[11px] font-bold"><i data-lucide="minus-circle" class="w-3.5 h-3.5"></i>Belum Dijawab</span>',
            };
            $soalImg = function_exists('normalizeMediaUrl') ? normalizeMediaUrl((string)($so['file'] ?? '')) : trim((string)($so['file'] ?? ''));
          ?>
            <article class="cbt2-analisis-item rounded-xl border <?= $cardBorder ?> overflow-hidden shadow-xs" data-status="<?= e($statusKey) ?>">
              <div class="px-3.5 py-2 border-b <?= $headerBg ?> flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="px-2 py-0.5 rounded-md bg-slate-800 text-white font-mono text-xs font-bold tabular-nums">
                    Soal #<?= $item['idx'] + 1 ?>
                  </span>
                  <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-700 text-[11px] font-semibold">
                    <?= e(cbt2JenisSoalLabel($jenis)) ?>
                  </span>
                  <?php if ($attempt !== null): ?>
                    <span class="text-[11px] font-mono font-semibold text-slate-600 tabular-nums">
                      Skor: <?= e(rtrim(rtrim(number_format($scoreVal, 2, '.', ''), '0'), '.') ?: '0') ?>
                    </span>
                  <?php endif; ?>
                </div>
                <?= $badgeHtml ?>
              </div>

              <div class="p-3.5 space-y-3 text-xs">
                <div class="text-slate-900 leading-relaxed text-[13px]">
                  <?= cbt2AnalisisRenderRichText((string)($so['soal'] ?? '')) ?>
                  <?php if ($soalImg !== ''): ?>
                    <div class="mt-2">
                      <img src="<?= e($soalImg) ?>" alt="Gambar Soal #<?= $item['idx'] + 1 ?>" referrerpolicy="no-referrer" class="max-h-56 rounded-lg border border-slate-200 bg-slate-50 object-contain" />
                    </div>
                  <?php endif; ?>
                </div>

                <?php if ($jenis === 1 || $jenis === 2): ?>
                  <?php
                    $optKeys = ['A', 'B', 'C', 'D', 'E'];
                    $selectedKeys = [];
                    $correctKeys = [];
                    if ($jenis === 1) {
                        $actUp = strtoupper($rawAnswer);
                        if ($actUp !== '') {
                            $selectedKeys = [$actUp];
                        }
                        $expUp = strtoupper(trim((string)(is_array($attempt) ? ($attempt['jawaban_benar'] ?? ($so['jawaban'] ?? '')) : ($so['jawaban'] ?? ''))));
                        if ($expUp !== '') {
                            $correctKeys = [$expUp];
                        }
                    } else {
                        $actArr = json_decode($rawAnswer !== '' ? $rawAnswer : '[]', true);
                        if (is_array($actArr)) {
                            $selectedKeys = array_values(array_unique(array_filter(array_map(static fn($x): string => strtoupper(trim((string)$x)), $actArr))));
                        }
                        $expArr = json_decode((string)($so['jawaban'] ?? '[]'), true);
                        if (is_array($expArr)) {
                            $correctKeys = array_values(array_unique(array_filter(array_map(static fn($x): string => strtoupper(trim((string)$x)), $expArr))));
                        }
                    }
                  ?>
                  <div class="space-y-1.5">
                    <?php foreach ($optKeys as $ok):
                      $low = strtolower($ok);
                      $optText = (string)($so['opsi_' . $low] ?? '');
                      $optImg = function_exists('normalizeMediaUrl') ? normalizeMediaUrl((string)($so['file_' . $low] ?? '')) : trim((string)($so['file_' . $low] ?? ''));
                      if (trim($optText) === '' && $optImg === '') {
                          continue;
                      }
                      $isChosen = in_array($ok, $selectedKeys, true);
                      $isCorrectKey = in_array($ok, $correctKeys, true);

                      $optBoxCls = 'border-slate-200 bg-slate-50/40 text-slate-700';
                      $optLetterCls = 'bg-slate-200 text-slate-700';
                      $optTagHtml = '';
                      if ($isChosen && $isCorrectKey) {
                          $optBoxCls = 'border-emerald-400 bg-emerald-50/90 text-emerald-950 font-medium';
                          $optLetterCls = 'bg-emerald-600 text-white';
                          $optTagHtml = '<span class="shrink-0 px-2 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-bold">Jawaban Siswa · Benar</span>';
                      } elseif ($isChosen && !$isCorrectKey) {
                          $optBoxCls = 'border-rose-400 bg-rose-50/90 text-rose-950 font-medium';
                          $optLetterCls = 'bg-rose-600 text-white';
                          $optTagHtml = '<span class="shrink-0 px-2 py-0.5 rounded bg-rose-600 text-white text-[10px] font-bold">Jawaban Siswa · Salah</span>';
                      } elseif (!$isChosen && $isCorrectKey) {
                          $optBoxCls = 'border-emerald-300 bg-emerald-50/40 text-emerald-900';
                          $optLetterCls = 'bg-emerald-100 text-emerald-800 border border-emerald-300';
                          $optTagHtml = '<span class="shrink-0 px-2 py-0.5 rounded bg-emerald-100 border border-emerald-300 text-emerald-800 text-[10px] font-bold">Kunci Jawaban</span>';
                      }
                    ?>
                      <div class="rounded-lg border px-3 py-2 flex items-start justify-between gap-2.5 <?= $optBoxCls ?>">
                        <div class="flex items-start gap-2.5 min-w-0 flex-1">
                          <span class="w-6 h-6 rounded-full flex items-center justify-center font-mono text-[11px] font-bold shrink-0 <?= $optLetterCls ?>">
                            <?= e($ok) ?>
                          </span>
                          <div class="min-w-0 flex-1 pt-0.5">
                            <?php if (trim($optText) !== ''): ?>
                              <?= cbt2AnalisisRenderRichText($optText) ?>
                            <?php endif; ?>
                            <?php if ($optImg !== ''): ?>
                              <img src="<?= e($optImg) ?>" alt="Opsi <?= e($ok) ?>" referrerpolicy="no-referrer" class="max-h-32 rounded border border-slate-200 bg-white mt-1.5 object-contain" />
                            <?php endif; ?>
                          </div>
                        </div>
                        <?= $optTagHtml ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                  <div class="flex flex-wrap items-center gap-x-4 gap-y-1 pt-1 text-[11px] text-slate-600 border-t border-slate-100">
                    <span>
                      <strong>Jawaban Siswa:</strong>
                      <span class="font-mono font-bold <?= $statusKey === 'benar' ? 'text-emerald-700' : ($statusKey === 'salah' ? 'text-rose-700' : 'text-slate-700') ?>">
                        <?= count($selectedKeys) > 0 ? e(implode(', ', $selectedKeys)) : '(Tidak dijawab)' ?>
                      </span>
                    </span>
                    <span>
                      <strong>Kunci Jawaban:</strong>
                      <span class="font-mono font-bold text-emerald-700">
                        <?= count($correctKeys) > 0 ? e(implode(', ', $correctKeys)) : '-' ?>
                      </span>
                    </span>
                  </div>
                <?php elseif ($jenis === 3): ?>
                  <?php
                    $parsedKey = json_decode((string)($so['jawaban'] ?? '{}'), true);
                    $kiriList = (is_array($parsedKey) && is_array($parsedKey['kiri'] ?? null)) ? $parsedKey['kiri'] : [];
                    $kananList = (is_array($parsedKey) && is_array($parsedKey['kanan'] ?? null)) ? $parsedKey['kanan'] : [];
                    $expectedMap = (is_array($parsedKey) && is_array($parsedKey['jawaban'] ?? null)) ? $parsedKey['jawaban'] : [];
                    $actualMap = json_decode($rawAnswer !== '' ? $rawAnswer : '{}', true);
                    if (!is_array($actualMap)) {
                        $actualMap = [];
                    }
                    $pairKeys = count($kiriList) > 0 ? array_keys($kiriList) : array_keys($expectedMap);
                  ?>
                  <?php if (count($pairKeys) > 0): ?>
                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                      <table class="w-full text-[11.5px]">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-left">
                          <tr>
                            <th class="py-1.5 px-2.5 font-semibold">Pernyataan</th>
                            <th class="py-1.5 px-2.5 font-semibold">Jawaban Siswa</th>
                            <th class="py-1.5 px-2.5 font-semibold">Kunci Jawaban</th>
                            <th class="py-1.5 px-2.5 font-semibold text-right">Status</th>
                          </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                          <?php foreach ($pairKeys as $pk):
                            $pkStr = (string)$pk;
                            $kiriLabel = count($kiriList) > 0 ? (string)($kiriList[$pk] ?? ('Item ' . $pkStr)) : $pkStr;
                            $expIdxList = is_array($expectedMap[$pkStr] ?? null) ? array_map('strval', $expectedMap[$pkStr]) : [];
                            $actIdxList = is_array($actualMap[$pkStr] ?? null) ? array_map('strval', $actualMap[$pkStr]) : [];
                            $expSorted = $expIdxList;
                            $actSorted = $actIdxList;
                            sort($expSorted);
                            sort($actSorted);
                            $pairOk = count($expSorted) > 0 && implode(',', $expSorted) === implode(',', $actSorted);
                            $resolveRightLabel = static function (string $rKey) use ($kananList): string {
                                if (count($kananList) > 0 && array_key_exists($rKey, $kananList)) {
                                    return (string)$kananList[$rKey];
                                }
                                if (count($kananList) > 0 && is_numeric($rKey) && isset($kananList[(int)$rKey])) {
                                    return (string)$kananList[(int)$rKey];
                                }
                                return $rKey;
                            };
                            $actTexts = array_map($resolveRightLabel, $actIdxList);
                            $expTexts = array_map($resolveRightLabel, $expIdxList);
                          ?>
                            <tr>
                              <td class="py-1.5 px-2.5 text-slate-800"><?= cbt2AnalisisRenderRichText($kiriLabel) ?></td>
                              <td class="py-1.5 px-2.5 <?= $pairOk ? 'text-emerald-800 font-medium' : 'text-rose-700 font-medium' ?>">
                                <?= count($actTexts) > 0 ? cbt2AnalisisRenderRichText(implode(', ', $actTexts)) : '<span class="text-slate-400 italic">(Kosong)</span>' ?>
                              </td>
                              <td class="py-1.5 px-2.5 text-emerald-800 font-medium">
                                <?= count($expTexts) > 0 ? cbt2AnalisisRenderRichText(implode(', ', $expTexts)) : '-' ?>
                              </td>
                              <td class="py-1.5 px-2.5 text-right font-bold <?= $pairOk ? 'text-emerald-700' : 'text-rose-600' ?>">
                                <?= $pairOk ? 'Benar' : 'Salah' ?>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                      <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5">
                        <div class="text-[10.5px] font-bold uppercase tracking-wide text-slate-500 mb-1">Jawaban Siswa</div>
                        <div class="font-mono text-xs text-slate-800 break-all"><?= e($rawAnswer !== '' ? $rawAnswer : '(Tidak dijawab)') ?></div>
                      </div>
                      <div class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-2.5">
                        <div class="text-[10.5px] font-bold uppercase tracking-wide text-emerald-700 mb-1">Kunci Jawaban</div>
                        <div class="font-mono text-xs text-emerald-900 break-all"><?= e((string)($so['jawaban'] ?? '-')) ?></div>
                      </div>
                    </div>
                  <?php endif; ?>
                <?php else: ?>
                  <?php
                    $ansBoxCls = match ($statusKey) {
                        'benar' => 'border-emerald-300 bg-emerald-50/70 text-emerald-950',
                        'salah' => 'border-rose-300 bg-rose-50/70 text-rose-950',
                        default => 'border-slate-200 bg-slate-50 text-slate-800',
                    };
                  ?>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                    <div class="rounded-lg border p-2.5 <?= $ansBoxCls ?>">
                      <div class="text-[10.5px] font-bold uppercase tracking-wide opacity-75 mb-1">Jawaban Siswa</div>
                      <?= $hasAnswered ? cbt2AnalisisRenderRichText($rawAnswer) : '<span class="text-slate-400 italic">(Tidak dijawab)</span>' ?>
                    </div>
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50/50 text-emerald-950 p-2.5">
                      <div class="text-[10.5px] font-bold uppercase tracking-wide text-emerald-700 mb-1">
                        <?= $jenis === 5 ? 'Pedoman / Kunci Jawaban' : 'Kunci Jawaban' ?>
                      </div>
                      <?= cbt2AnalisisRenderRichText((string)($so['jawaban'] ?? '')) ?>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="w-full text-xs">
            <thead>
              <tr class="border-b border-slate-200 text-slate-500 text-left">
                <th class="py-2 pr-3 font-semibold">No</th>
                <th class="py-2 pr-3 font-semibold">Tipe Soal</th>
                <th class="py-2 pr-3 font-semibold text-center">Dijawab</th>
                <th class="py-2 pr-3 font-semibold text-center">Benar</th>
                <th class="py-2 pr-3 font-semibold w-44">Rasio Benar</th>
                <th class="py-2 font-semibold text-right">Kategori</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($soalList as $idx => $so):
                $sid = (string)($so['id_soal'] ?? '');
                $st = $stats[$sid] ?? ['total' => 0, 'benar' => 0];
                $pct = $st['total'] > 0 ? (int)round(($st['benar'] / $st['total']) * 100) : 0;
                $kat = $st['total'] === 0
                    ? 'Belum ada data'
                    : ($pct >= 70 ? 'Mudah' : ($pct >= 35 ? 'Sedang' : 'Sukar'));
                $barColor = $pct >= 70 ? 'from-emerald-500 to-teal-500' : ($pct >= 35 ? 'from-amber-500 to-orange-500' : 'from-rose-500 to-pink-500');
                $txtColor = $st['total'] === 0 ? 'text-slate-400' : ($pct >= 70 ? 'text-emerald-700' : ($pct >= 35 ? 'text-amber-700' : 'text-rose-700'));
              ?>
                <tr class="hover:bg-teal-50/30 transition-colors">
                  <td class="py-2 pr-3 font-mono font-bold text-slate-700 tabular-nums">#<?= $idx + 1 ?></td>
                  <td class="py-2 pr-3 font-medium text-slate-800"><?= e(cbt2JenisSoalLabel((int)($so['jenis'] ?? 1))) ?></td>
                  <td class="py-2 pr-3 text-center font-mono tabular-nums"><?= (int)$st['total'] ?></td>
                  <td class="py-2 pr-3 text-center font-mono font-semibold text-emerald-700 tabular-nums"><?= (int)$st['benar'] ?></td>
                  <td class="py-2 pr-3">
                    <div class="flex items-center gap-2">
                      <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full rounded-full bg-gradient-to-r <?= $barColor ?>" style="width: <?= $pct ?>%"></div>
                      </div>
                      <span class="font-mono font-semibold tabular-nums w-9 text-right"><?= $pct ?>%</span>
                    </div>
                  </td>
                  <td class="py-2 text-right font-bold <?= $txtColor ?>"><?= e($kat) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<?php if ($filterSiswa > 0 && count($studentReviewItems) > 0): ?>
<script>
(function () {
  var filterBtns = document.querySelectorAll('.cbt2-analisis-filter-btn');
  var cards = document.querySelectorAll('#cbt2AnalisisStudentList .cbt2-analisis-item');
  filterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = btn.getAttribute('data-status-filter') || 'all';
      filterBtns.forEach(function (b) {
        var baseCls = 'cbt2-analisis-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-semibold cursor-pointer ';
        var nextStateCls = (b === btn) ? (b.getAttribute('data-active-cls') || '') : (b.getAttribute('data-idle-cls') || '');
        b.className = baseCls + nextStateCls;
      });
      cards.forEach(function (card) {
        var st = card.getAttribute('data-status') || '';
        card.style.display = (target === 'all' || st === target) ? '' : 'none';
      });
    });
  });

  var CBT2_BARE_LATEX_RE = /\\(?:frac|dfrac|tfrac|sqrt|sum|prod|int|lim|sin|cos|tan|log|ln|times|div|cdot|pm|mp|le|ge|leq|geq|neq|approx|infty|alpha|beta|gamma|delta|theta|pi|sigma|Delta|Omega|angle|perp|parallel|triangle|vec|hat|bar|overline|underline|begin|left|right|rightarrow|Rightarrow|Leftrightarrow|in|cup|cap|emptyset|text|circ)\b/;
  var MATH_DELIM_RE = /(\$\$[\s\S]+?\$\$|\\\[[\s\S]+?\\\]|\\\([\s\S]+?\\\)|\$(?!\s)(?:\\.|[^$\\\n])+(?<!\s)\$)/g;

  function renderMathToFrag(src) {
    var frag = document.createDocumentFragment();
    MATH_DELIM_RE.lastIndex = 0;
    var last = 0;
    var found = false;
    var m;
    while ((m = MATH_DELIM_RE.exec(src)) !== null) {
      found = true;
      if (m.index > last) frag.appendChild(document.createTextNode(src.slice(last, m.index)));
      var tok = m[0];
      var isDisp = tok.startsWith('$$') || tok.startsWith('\\[');
      var expr = tok.slice(isDisp ? 2 : (tok.startsWith('\\(') ? 2 : 1), tok.length - (isDisp ? 2 : (tok.startsWith('\\(') ? 2 : 1))).trim();
      var el = document.createElement(isDisp ? 'div' : 'span');
      el.className = isDisp ? 'my-1.5 overflow-x-auto text-center' : 'inline-block align-middle';
      try {
        el.innerHTML = window.katex.renderToString(expr, { displayMode: isDisp, throwOnError: false, strict: false, trust: false });
      } catch (e) {
        el.textContent = tok;
      }
      frag.appendChild(el);
      last = MATH_DELIM_RE.lastIndex;
    }
    if (found) {
      if (last < src.length) frag.appendChild(document.createTextNode(src.slice(last)));
      return frag;
    }
    if (CBT2_BARE_LATEX_RE.test(src)) {
      var lines = src.replace(/\r\n?/g, '\n').split(/(\n)/);
      lines.forEach(function (part) {
        if (part === '\n') {
          frag.appendChild(document.createTextNode('\n'));
        } else if (CBT2_BARE_LATEX_RE.test(part)) {
          var pm = part.match(/^(\s*(?:(?:\d+|[A-Za-z])[.)]\s+|[-*•]\s+|\s+))(.*)$/);
          var mathPart = (pm && pm[2].trim()) ? pm[2].trim() : part.trim();
          if (pm && pm[2].trim()) frag.appendChild(document.createTextNode(pm[1]));
          var sp = document.createElement('span');
          sp.className = 'inline-block align-middle';
          try {
            sp.innerHTML = window.katex.renderToString(mathPart, { displayMode: false, throwOnError: false, strict: false, trust: false });
          } catch (e) {
            sp.textContent = mathPart;
          }
          frag.appendChild(sp);
        } else if (part.length > 0) {
          frag.appendChild(document.createTextNode(part));
        }
      });
      return frag;
    }
    frag.appendChild(document.createTextNode(src));
    return frag;
  }

  function renderAllMath(tries) {
    if (!window.katex || typeof window.katex.renderToString !== 'function') {
      if ((tries || 0) < 20) window.setTimeout(function () { renderAllMath((tries || 0) + 1); }, 200);
      return;
    }
    document.querySelectorAll('.cbt2-math-render').forEach(function (root) {
      var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
      var nodes = [];
      var cur;
      while ((cur = walker.nextNode())) {
        if (!cur.parentElement || cur.parentElement.closest('.katex, code, pre, script, style')) continue;
        var v = cur.nodeValue || '';
        MATH_DELIM_RE.lastIndex = 0;
        if (MATH_DELIM_RE.test(v) || CBT2_BARE_LATEX_RE.test(v)) nodes.push(cur);
      }
      nodes.forEach(function (tn) {
        var f = renderMathToFrag(tn.nodeValue || '');
        if (tn.parentNode) tn.parentNode.replaceChild(f, tn);
      });
    });
  }
  window.cbt2RenderMathAll = function () { renderAllMath(0); };
  renderAllMath(0);
})();
</script>
<?php endif; ?>
