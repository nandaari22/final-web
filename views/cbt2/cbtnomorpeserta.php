<?php
declare(strict_types=1);

/**
 * Modul: Nomor Peserta Ujian CBT 2 (Sinkron dengan CbtSetupViews.tsx)
 * File: views/cbt2/cbtnomorpeserta.php
 */

if (!is_array($cbt2Db['cbt_nomor_peserta'] ?? null)) {
    $cbt2Db['cbt_nomor_peserta'] = [];
}

$activeTpId = (int)($cbt2ActiveTp['id_tp'] ?? 3);
$activeSmtId = (int)($cbt2ActiveSmt['id_smt'] ?? 1);

$formatSyncSourceLabel = static function (string $src): string {
    if ($src === 'simulasi') return 'Data Simulasi';
    if ($src === 'semua') return 'Utama + Simulasi';
    return 'Data Utama';
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsAdmin) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'sync_master') {
        $requestedSource = cbt2NormalizeSyncSource((string)($_POST['sync_source'] ?? 'utama'), 'utama');
        $mainStateForSync = is_array($state ?? null)
            ? $state
            : (class_exists('SchoolRepository') ? SchoolRepository::getStateForMenu('ujian-cbt-2-cbtnomorpeserta') : []);
        $didSyncChange = cbt2SyncFromMainState($cbt2Db, $mainStateForSync, $requestedSource);
        if (!$didSyncChange) {
            cbt2SaveDb($cbt2Db);
        }
        $cbt2KelasMap = cbt2IndexBy($cbt2Db['master_kelas'] ?? [], 'id_kelas');
        $cbt2SiswaMap = cbt2IndexBy($cbt2Db['master_siswa'] ?? [], 'id_siswa');
        $cbt2FlashMsg = 'Tersinkron dari ' . $formatSyncSourceLabel($requestedSource)
            . ' (' . count($cbt2Db['master_kelas'] ?? []) . ' kelas · ' . count($cbt2Db['master_siswa'] ?? []) . ' siswa).';
    } elseif ($action === 'generate_nomor') {
        $targetTingkat = trim((string)($_POST['gen_tingkat'] ?? ''));
        $targetKelasId = trim((string)($_POST['gen_kelas'] ?? 'ALL'));
        $ksMap = [];
        foreach (($cbt2Db['kelas_siswa'] ?? []) as $ks) {
            if ((int)($ks['id_tp'] ?? $activeTpId) === $activeTpId) {
                $ksMap[(int)($ks['id_siswa'] ?? 0)] = (int)($ks['id_kelas'] ?? 0);
            }
        }
        $ssBySiswa = [];
        foreach (($cbt2Db['cbt_sesi_siswa'] ?? []) as $ss) {
            $ssBySiswa[(int)($ss['siswa_id'] ?? 0)] = $ss;
        }
        $existingBySiswa = [];
        foreach ($cbt2Db['cbt_nomor_peserta'] as $idx => $np) {
            $existingBySiswa[(int)($np['id_siswa'] ?? 0)] = $idx;
        }
        $classSeq = [];
        $genCount = 0;
        foreach (($cbt2Db['master_siswa'] ?? []) as $s) {
            $sid = (int)($s['id_siswa'] ?? 0);
            if ($sid <= 0) continue;
            $kid = $ksMap[$sid] ?? 0;
            $kObj = $cbt2KelasMap[(string)$kid] ?? [];
            $kLvl = cbt2ParseLevelKey((string)($kObj['level_id'] ?? ($kObj['nama_kelas'] ?? '')));
            if ($targetTingkat !== '' && $kLvl !== $targetTingkat) continue;
            if ($targetKelasId !== 'ALL' && $targetKelasId !== '' && (string)$kid !== $targetKelasId) continue;

            $classSeq[$kid] = ($classSeq[$kid] ?? 0) + 1;
            $ruangPad = str_pad((string)($ssBySiswa[$sid]['ruang_id'] ?? 1), 2, '0', STR_PAD_LEFT);
            $kCode = (string)($kObj['kode_kelas'] ?? '00');
            $numStr = sprintf('%s-%s-%03d', $ruangPad, $kCode, $classSeq[$kid]);
            if (isset($existingBySiswa[$sid])) {
                $cbt2Db['cbt_nomor_peserta'][$existingBySiswa[$sid]]['nomor_peserta'] = $numStr;
                $cbt2Db['cbt_nomor_peserta'][$existingBySiswa[$sid]]['id_tp'] = $activeTpId;
                $cbt2Db['cbt_nomor_peserta'][$existingBySiswa[$sid]]['id_smt'] = $activeSmtId;
            } else {
                $cbt2Db['cbt_nomor_peserta'][] = [
                    'id_nomor' => cbt2NextId($cbt2Db['cbt_nomor_peserta'], 'id_nomor'),
                    'id_siswa' => $sid,
                    'id_tp' => $activeTpId,
                    'id_smt' => $activeSmtId,
                    'nomor_peserta' => $numStr,
                ];
            }
            $genCount++;
        }
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Nomor peserta berhasil digenerate untuk ' . $genCount . ' peserta.';
    } elseif ($action === 'save_nomor') {
        $inputs = is_array($_POST['nomor'] ?? null) ? $_POST['nomor'] : [];
        foreach ($inputs as $sidRaw => $valRaw) {
            $sid = (int)$sidRaw;
            $val = trim((string)$valRaw);
            if ($sid <= 0 || $val === '') continue;
            $found = false;
            foreach ($cbt2Db['cbt_nomor_peserta'] as &$np) {
                if ((int)($np['id_siswa'] ?? 0) === $sid && (int)($np['id_tp'] ?? $activeTpId) === $activeTpId) {
                    $np['nomor_peserta'] = $val;
                    $found = true;
                    break;
                }
            }
            unset($np);
            if (!$found) {
                $cbt2Db['cbt_nomor_peserta'][] = [
                    'id_nomor' => cbt2NextId($cbt2Db['cbt_nomor_peserta'], 'id_nomor'),
                    'id_siswa' => $sid,
                    'id_tp' => $activeTpId,
                    'id_smt' => $activeSmtId,
                    'nomor_peserta' => $val,
                ];
            }
        }
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Perubahan nomor peserta berhasil disimpan.';
    }
}

$activeSyncSource = cbt2NormalizeSyncSource((string)($cbt2Db['api_setting']['sync_source'] ?? 'utama'), 'utama');
$syncAvail = is_array($state ?? null) ? cbt2GetSyncAvailableCounts($state) : [
    'utamaKelas' => count(array_filter($cbt2Db['master_kelas'] ?? [], static fn($k): bool => ($k['sumber'] ?? '') !== 'simulasi')),
    'utamaSiswa' => count(array_filter($cbt2Db['master_siswa'] ?? [], static fn($s): bool => ($s['sumber'] ?? '') !== 'simulasi')),
    'simKelas' => count(array_filter($cbt2Db['master_kelas'] ?? [], static fn($k): bool => ($k['sumber'] ?? '') === 'simulasi')),
    'simSiswa' => count(array_filter($cbt2Db['master_siswa'] ?? [], static fn($s): bool => ($s['sumber'] ?? '') === 'simulasi')),
];

$syncOptions = [
    [
        'id' => 'utama',
        'title' => 'Data Utama',
        'desc' => 'Ambil kelas & siswa reguler sekolah.',
        'kelasCount' => (int)$syncAvail['utamaKelas'],
        'siswaCount' => (int)$syncAvail['utamaSiswa'],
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
        'kelasCount' => (int)$syncAvail['simKelas'],
        'siswaCount' => (int)$syncAvail['simSiswa'],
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
        'kelasCount' => (int)$syncAvail['utamaKelas'] + (int)$syncAvail['simKelas'],
        'siswaCount' => (int)$syncAvail['utamaSiswa'] + (int)$syncAvail['simSiswa'],
        'icon' => 'layers',
        'activeRing' => 'ring-2 ring-indigo-500 border-indigo-400',
        'activeBg' => 'bg-indigo-50/70',
        'iconBg' => 'bg-gradient-to-br from-blue-500 to-indigo-600',
        'accentText' => 'text-indigo-700',
    ],
];

$lkFilter = cbt2BuildLevelKelasFilter($cbt2Db, $cbt2ActiveTp, true);
$selectedLevel = (string)($lkFilter['selectedLevel'] ?? '');
$selectedKelasId = $lkFilter['selectedKelasId'];
$selectedKelasName = $lkFilter['selectedKelasName'];
$studentSet = $lkFilter['studentSet'];

$siswaKelasNameMap = [];
foreach (($cbt2Db['kelas_siswa'] ?? []) as $ksRow) {
    $sidK = (string)($ksRow['id_siswa'] ?? '');
    $kidK = (string)($ksRow['id_kelas'] ?? '');
    if ($sidK === '' || $kidK === '') continue;
    if ((string)($ksRow['id_tp'] ?? '') === (string)$activeTpId || !isset($siswaKelasNameMap[$sidK])) {
        $siswaKelasNameMap[$sidK] = (string)($cbt2KelasMap[$kidK]['nama_kelas'] ?? '-');
    }
}

$activeSiswaIds = [];
foreach (($cbt2Db['master_siswa'] ?? []) as $ms) {
    $sidK = (string)($ms['id_siswa'] ?? '');
    if ($sidK !== '') $activeSiswaIds[$sidK] = true;
}

$nomorBySiswaActive = [];
foreach (($cbt2Db['cbt_nomor_peserta'] ?? []) as $np) {
    $sidK = (string)($np['id_siswa'] ?? '');
    if ($sidK === '') continue;
    $tpK = (int)($np['id_tp'] ?? $activeTpId);
    if ($tpK === $activeTpId || !isset($nomorBySiswaActive[$sidK])) {
        $nomorBySiswaActive[$sidK] = $np;
    }
}

$filteredSiswa = array_values(array_filter($cbt2Db['master_siswa'] ?? [], static function (array $s) use ($selectedKelasId, $studentSet): bool {
    if ($selectedKelasId === '') return false;
    return isset($studentSet[(string)($s['id_siswa'] ?? '')]);
}));

$totalDisplayed = count($filteredSiswa);
$totalTerbit = 0;
foreach ($activeSiswaIds as $sidK => $_t) {
    if (isset($nomorBySiswaActive[$sidK])) {
        $totalTerbit++;
    }
}
$scopeLabel = $selectedLevel === ''
    ? 'Belum ada kelas pada sumber ini'
    : ($selectedKelasId === 'ALL'
        ? ('Semua Kelas (Tingkat ' . $selectedLevel . ')')
        : ('Kelas ' . $selectedKelasName));

$heroRight = '<div class="rounded-xl bg-white/15 border border-white/25 px-3.5 py-2 text-center min-w-[84px]">'
    . '<div class="text-lg font-extrabold tabular-nums">' . $totalTerbit . '</div>'
    . '<div class="text-[11px] text-blue-100">Terbit</div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Nomor Peserta Ujian',
      $totalDisplayed . ' peserta ditampilkan · ' . $scopeLabel,
      'Data Ujian · Sumber: ' . $formatSyncSourceLabel($activeSyncSource),
      'from-blue-600 via-indigo-600 to-violet-600',
      $heroRight,
      'id-card'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <?php if ($cbt2IsAdmin): ?>
    <section class="bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up">
      <div class="h-1 w-full bg-gradient-to-r from-emerald-500 via-blue-500 to-amber-500"></div>
      <div class="p-3 sm:p-4 space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="flex items-start gap-2.5 min-w-0">
            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-700 flex items-center justify-center shrink-0 mt-0.5">
              <i data-lucide="database" class="w-4 h-4"></i>
            </div>
            <div>
              <h3 class="text-xs sm:text-sm font-bold text-slate-900">Sumber Sinkronisasi Kelas & Siswa</h3>
              <p class="text-[11px] text-slate-500 mt-0.5">
                Pilih apakah daftar nomor peserta diambil dari kelas & siswa utama, data simulasi, atau gabungan keduanya.
              </p>
            </div>
          </div>
          <span class="text-[11px] font-semibold text-slate-500 whitespace-nowrap">
            Aktif: <strong class="text-slate-800"><?= e($formatSyncSourceLabel($activeSyncSource)) ?></strong>
          </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5" id="cbt2NomorSyncGrid">
          <?php foreach ($syncOptions as $opt):
            $isSelected = ($activeSyncSource === $opt['id']);
            $cardCls = $isSelected
              ? ($opt['activeRing'] . ' ' . $opt['activeBg'] . ' shadow-xs')
              : 'border-slate-200 bg-slate-50/60 hover:bg-white hover:border-slate-300';
            $titleCls = $isSelected ? $opt['accentText'] : 'text-slate-800';
            $checkCls = $isSelected ? ($opt['iconBg'] . ' text-white') : 'border border-slate-300 bg-white';
          ?>
            <button
              type="button"
              data-cbt2-sync-card="<?= e($opt['id']) ?>"
              data-active-ring="<?= e($opt['activeRing']) ?>"
              data-active-bg="<?= e($opt['activeBg']) ?>"
              data-icon-bg="<?= e($opt['iconBg']) ?>"
              data-accent-text="<?= e($opt['accentText']) ?>"
              data-title="<?= e($opt['title']) ?>"
              data-kelas="<?= (int)$opt['kelasCount'] ?>"
              data-siswa="<?= (int)$opt['siswaCount'] ?>"
              class="text-left rounded-xl border p-3 transition-all duration-150 cursor-pointer flex flex-col gap-2 <?= e($cardCls) ?>"
            >
              <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                  <div class="w-7 h-7 rounded-lg <?= e($opt['iconBg']) ?> flex items-center justify-center shrink-0 shadow-xs">
                    <i data-lucide="<?= e($opt['icon']) ?>" class="w-4 h-4 text-white"></i>
                  </div>
                  <span data-card-title class="text-xs font-bold truncate <?= e($titleCls) ?>"><?= e($opt['title']) ?></span>
                </div>
                <div data-card-check class="w-4 h-4 rounded-full flex items-center justify-center shrink-0 transition-colors <?= e($checkCls) ?>">
                  <i data-lucide="check" class="w-2.5 h-2.5 <?= $isSelected ? '' : 'hidden' ?>" data-card-check-icon></i>
                </div>
              </div>
              <p class="text-[11px] text-slate-600 leading-snug"><?= e($opt['desc']) ?></p>
              <div class="text-[11px] font-semibold text-slate-700 tabular-nums pt-1 border-t border-slate-200/70">
                <?= (int)$opt['kelasCount'] ?> kelas <span aria-hidden="true" class="text-slate-400">·</span> <?= (int)$opt['siswaCount'] ?> siswa tersedia
              </div>
            </button>
          <?php endforeach; ?>
        </div>

        <form method="post" class="flex flex-wrap items-center justify-between gap-2.5 pt-0.5">
          <input type="hidden" name="cbt2_action" value="sync_master">
          <input type="hidden" name="sync_source" id="cbt2NomorSyncInput" value="<?= e($activeSyncSource) ?>">
          <div id="cbt2NomorSyncNote" class="text-[11px] text-slate-600">
            <?php
            $curOpt = $syncOptions[0];
            foreach ($syncOptions as $o) {
                if ($o['id'] === $activeSyncSource) { $curOpt = $o; break; }
            }
            if ($curOpt['siswaCount'] === 0): ?>
              <span class="font-medium text-amber-700">Belum ada data siswa tersedia pada sumber <?= e($curOpt['title']) ?>.</span>
            <?php else: ?>
              Menyinkronkan <strong class="text-slate-800"><?= e($curOpt['title']) ?></strong> (<?= (int)$curOpt['kelasCount'] ?> kelas <span aria-hidden="true">·</span> <?= (int)$curOpt['siswaCount'] ?> siswa).
            <?php endif; ?>
          </div>
          <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-xs font-bold rounded-lg shadow-xs cursor-pointer whitespace-nowrap shrink-0">
            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Sinkronkan Sekarang</span>
          </button>
        </form>
      </div>
    </section>
  <?php endif; ?>

  <section class="bg-white border border-indigo-200/80 rounded-xl overflow-hidden shadow-xs cbt2-fade-up">
    <div class="h-1 w-full bg-gradient-to-r from-blue-500 via-indigo-500 to-violet-500"></div>
    <div class="p-3 sm:p-3.5 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2.5">
        <?= cbt2RenderLevelKelasFilterBar($lkFilter, 'ujian-cbt-2-cbtnomorpeserta', '', true) ?>
        <?php if ($cbt2IsAdmin): ?>
          <form method="post">
            <input type="hidden" name="cbt2_action" value="generate_nomor">
            <input type="hidden" name="gen_tingkat" value="<?= e($selectedLevel) ?>">
            <input type="hidden" name="gen_kelas" value="<?= e($selectedKelasId) ?>">
            <button type="submit" <?= $totalDisplayed === 0 ? 'disabled' : '' ?> class="px-3.5 py-1.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-xs font-semibold rounded-lg cursor-pointer shadow-xs disabled:opacity-50">
              Generate Nomor Otomatis
            </button>
          </form>
        <?php endif; ?>
      </div>

      <?php if ($totalDisplayed === 0): ?>
        <?= cbt2RenderEmptyState('Tidak ada peserta pada pilihan ini', 'Pilih sumber sinkronisasi di atas lalu klik Sinkronkan Sekarang, atau pilih tingkat dan kelas lain.', 'id-card') ?>
      <?php else: ?>
        <form method="post" class="space-y-3">
          <input type="hidden" name="cbt2_action" value="save_nomor">
          <div class="overflow-x-auto">
            <table class="w-full text-xs">
              <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-left">
                  <th class="py-2 pr-3 font-semibold">NIS</th>
                  <th class="py-2 pr-3 font-semibold">Nama Siswa</th>
                  <th class="py-2 pr-3 font-semibold">Kelas</th>
                  <th class="py-2 pr-3 font-semibold">Sumber</th>
                  <th class="py-2 font-semibold">Nomor Peserta</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php foreach ($filteredSiswa as $s):
                  $sid = (int)($s['id_siswa'] ?? 0);
                  $np = $nomorBySiswaActive[(string)$sid] ?? null;
                  $kName = $siswaKelasNameMap[(string)$sid] ?? '-';
                  $isSim = (($s['sumber'] ?? '') === 'simulasi') || str_starts_with((string)($s['uid'] ?? ''), 'uid-sim-');
                ?>
                  <tr class="hover:bg-blue-50/30 transition-colors">
                    <td class="py-2 pr-3 font-mono tabular-nums text-slate-600"><?= e((string)($s['nis'] ?? '-')) ?></td>
                    <td class="py-2 pr-3 font-semibold text-slate-900"><?= e((string)($s['nama'] ?? ('Siswa #' . $sid))) ?></td>
                    <td class="py-2 pr-3 text-slate-600"><?= e($kName) ?></td>
                    <td class="py-2 pr-3 font-semibold whitespace-nowrap">
                      <span class="<?= $isSim ? 'text-amber-700' : 'text-emerald-700' ?>"><?= $isSim ? 'Data Simulasi' : 'Data Utama' ?></span>
                    </td>
                    <td class="py-1.5">
                      <input type="text" name="nomor[<?= $sid ?>]" value="<?= e((string)($np['nomor_peserta'] ?? '')) ?>" placeholder="Belum diatur" class="px-2.5 py-1 text-xs font-mono font-bold text-indigo-800 bg-indigo-50/40 focus:bg-white border border-slate-300 rounded-md w-44">
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php if ($cbt2IsAdmin): ?>
            <div class="flex justify-end">
              <button type="submit" class="px-4 py-2 rounded-lg bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white text-xs font-bold cursor-pointer">
                Simpan Nomor Peserta
              </button>
            </div>
          <?php endif; ?>
        </form>
      <?php endif; ?>
    </div>
  </section>
</div>
<?php if ($cbt2IsAdmin): ?>
<script>
(function () {
  var cards = Array.prototype.slice.call(document.querySelectorAll('[data-cbt2-sync-card]'));
  var inputEl = document.getElementById('cbt2NomorSyncInput');
  var noteEl = document.getElementById('cbt2NomorSyncNote');
  var activeSaved = <?= json_encode($activeSyncSource) ?>;
  if (!cards.length || !inputEl) return;

  function renderCards(selectedId) {
    var activeMeta = null;
    cards.forEach(function (card) {
      var id = card.getAttribute('data-cbt2-sync-card');
      var ring = card.getAttribute('data-active-ring') || '';
      var bg = card.getAttribute('data-active-bg') || '';
      var iconBg = card.getAttribute('data-icon-bg') || '';
      var accent = card.getAttribute('data-accent-text') || '';
      var titleEl = card.querySelector('[data-card-title]');
      var checkEl = card.querySelector('[data-card-check]');
      var iconEl = card.querySelector('[data-card-check-icon]');
      var isSel = id === selectedId;

      card.className = 'text-left rounded-xl border p-3 transition-all duration-150 cursor-pointer flex flex-col gap-2 ' +
        (isSel ? (ring + ' ' + bg + ' shadow-xs') : 'border-slate-200 bg-slate-50/60 hover:bg-white hover:border-slate-300');
      if (titleEl) {
        titleEl.className = 'text-xs font-bold truncate ' + (isSel ? accent : 'text-slate-800');
      }
      if (checkEl) {
        checkEl.className = 'w-4 h-4 rounded-full flex items-center justify-center shrink-0 transition-colors ' +
          (isSel ? (iconBg + ' text-white') : 'border border-slate-300 bg-white');
      }
      if (iconEl) {
        iconEl.classList.toggle('hidden', !isSel);
      }
      if (isSel) {
        activeMeta = {
          id: id,
          title: card.getAttribute('data-title') || '',
          kelas: Number(card.getAttribute('data-kelas') || 0),
          siswa: Number(card.getAttribute('data-siswa') || 0)
        };
      }
    });

    inputEl.value = selectedId;
    if (noteEl && activeMeta) {
      if (selectedId !== activeSaved) {
        noteEl.innerHTML = '<span class="font-semibold text-indigo-700">Sumber berubah ke ' + activeMeta.title + ' — klik tombol untuk menerapkan.</span>';
      } else if (activeMeta.siswa === 0) {
        noteEl.innerHTML = '<span class="font-medium text-amber-700">Belum ada data siswa tersedia pada sumber ' + activeMeta.title + '.</span>';
      } else {
        noteEl.innerHTML = 'Menyinkronkan <strong class="text-slate-800">' + activeMeta.title + '</strong> (' + activeMeta.kelas + ' kelas <span aria-hidden="true">·</span> ' + activeMeta.siswa + ' siswa).';
      }
    }
  }

  cards.forEach(function (card) {
    card.addEventListener('click', function () {
      var id = card.getAttribute('data-cbt2-sync-card');
      if (id === 'utama' || id === 'simulasi' || id === 'semua') {
        renderCards(id);
      }
    });
  });
})();
</script>
<?php endif; ?>
