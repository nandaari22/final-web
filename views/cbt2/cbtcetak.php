<?php
declare(strict_types=1);

/**
 * Modul: Cetak & Kop Dokumen Ujian CBT 2
 * Menggantikan tampilan lama di hosting agar sinkron dengan tampilan saat ini,
 * lengkap dengan pengaturan nama & NIP Proktor CBT serta Pengawas Ruang,
 * susunan identitas kartu peserta yang rapi tanpa Username, dan foto profil siswa baru.
 * File: views/cbt2/cbtcetak.php
 */

$canManagePetugas = !empty($cbt2IsAdmin) || !empty($cbt2IsGuru) || (string)($cbt2Role ?? '') !== 'siswa';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManagePetugas) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'save_petugas') {
        $proktor = trim((string)($_POST['proktor'] ?? ''));
        $proktorNip = trim((string)($_POST['proktor_nip'] ?? ''));
        $pengawas = trim((string)($_POST['pengawas_1'] ?? ''));
        $pengawasNip = trim((string)($_POST['pengawas_1_nip'] ?? ''));
        $fotoProfilL = trim((string)($_POST['foto_profil_l'] ?? ''));
        $fotoProfilP = trim((string)($_POST['foto_profil_p'] ?? ''));

        $kopAbsensi = is_array($cbt2Db['cbt_kop_absensi'] ?? null) ? $cbt2Db['cbt_kop_absensi'] : [];
        $kopAbsensi['proktor'] = $proktor;
        $kopAbsensi['proktor_nip'] = $proktorNip;
        $kopAbsensi['pengawas_1'] = $pengawas;
        $kopAbsensi['pengawas_1_nip'] = $pengawasNip;
        $cbt2Db['cbt_kop_absensi'] = $kopAbsensi;

        $kopBerita = is_array($cbt2Db['cbt_kop_berita'] ?? null) ? $cbt2Db['cbt_kop_berita'] : [];
        $kopBerita['proktor'] = $proktor;
        $kopBerita['proktor_nip'] = $proktorNip;
        $kopBerita['pengawas_1'] = $pengawas;
        $kopBerita['pengawas_1_nip'] = $pengawasNip;
        $cbt2Db['cbt_kop_berita'] = $kopBerita;

        $kopKartu = is_array($cbt2Db['cbt_kop_kartu'] ?? null) ? $cbt2Db['cbt_kop_kartu'] : [];
        $kopKartu['foto_profil_l'] = $fotoProfilL;
        $kopKartu['foto_profil_p'] = $fotoProfilP;
        $cbt2Db['cbt_kop_kartu'] = $kopKartu;

        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Pengaturan Proktor, Pengawas Ruang, NIP, dan foto profil siswa berhasil disimpan.';
        $cbt2FlashType = 'success';
    }
}

$lkFilter = cbt2BuildLevelKelasFilter($cbt2Db, $cbt2ActiveTp);
$selectedLevel = (string)($lkFilter['selectedLevel'] ?? '');
$selectedKelasId = $lkFilter['selectedKelasId'];
$selectedKelasName = $lkFilter['selectedKelasName'];
$studentSet = $lkFilter['studentSet'];

$rawTab = (string)($_GET['tab'] ?? 'kartu');
$activeTab = in_array($rawTab, ['kartu', 'absen', 'berita'], true) ? $rawTab : 'kartu';
$paperSize = (strtoupper((string)($_GET['paper'] ?? 'A4')) === 'F4') ? 'F4' : 'A4';

$siswaList = array_values(array_filter($cbt2Db['master_siswa'] ?? [], static function (array $s) use ($selectedKelasId, $studentSet): bool {
    if ($selectedKelasId === '') {
        return true;
    }
    return isset($studentSet[(string)($s['id_siswa'] ?? '')]);
}));
$activeTpId = (int)($cbt2ActiveTp['id_tp'] ?? 3);

$nomorBySiswa = [];
foreach (($cbt2Db['cbt_nomor_peserta'] ?? []) as $np) {
    $sid = (string)($np['id_siswa'] ?? '');
    if ($sid === '') {
        continue;
    }
    if (!isset($nomorBySiswa[$sid]) || (int)($np['id_tp'] ?? 0) === $activeTpId) {
        $nomorBySiswa[$sid] = $np;
    }
}

$sesiBySiswa = [];
foreach (($cbt2Db['cbt_sesi_siswa'] ?? []) as $ss) {
    $sid = (string)($ss['siswa_id'] ?? '');
    if ($sid === '') {
        continue;
    }
    if (!isset($sesiBySiswa[$sid]) || (int)($ss['tp_id'] ?? 0) === $activeTpId) {
        $sesiBySiswa[$sid] = $ss;
    }
}

$sts = is_array($cbt2StsSettings ?? null) ? $cbt2StsSettings : [];
$loginCfg = is_array($cbt2LoginSettings ?? null) ? $cbt2LoginSettings : [];
$kop = is_array($sts['kopLines'] ?? null) ? $sts['kopLines'] : [];
$logoLeft = trim((string)($sts['logoLeft'] ?? ($cbt2Db['setting']['logo_kiri'] ?? ($loginCfg['logoUrl'] ?? ($loginCfg['websiteLogoUrl'] ?? '')))));
$logoRight = trim((string)($sts['logoRight'] ?? ($cbt2Db['setting']['logo_kanan'] ?? '')));
$schoolName = trim((string)($sts['schoolName'] ?? ($kop['line3']['text'] ?? ($cbt2Db['setting']['sekolah'] ?? 'SMP NEGERI 4 TULUNGAGUNG'))));
$schoolAddress = trim((string)($sts['schoolAddress'] ?? ($kop['line5']['text'] ?? ($cbt2Db['setting']['alamat'] ?? ''))));
$schoolCity = trim((string)($sts['city'] ?? ($cbt2Db['setting']['kota'] ?? '')));

$academicYear = trim((string)($cbt2AcademicYear ?? ($cbt2ActiveTp['tahun'] ?? '2026/2027')));
$activeSmtName = '-';
foreach ($cbt2Db['master_smt'] ?? [] as $smtRow) {
    if ((int)($smtRow['active'] ?? 0) === 1) {
        $activeSmtName = (string)($smtRow['nama_smt'] ?? '-');
        break;
    }
}

$proktorName = trim((string)($cbt2Db['cbt_kop_absensi']['proktor'] ?? ($cbt2Db['cbt_kop_berita']['proktor'] ?? '')));
$proktorNip = trim((string)($cbt2Db['cbt_kop_absensi']['proktor_nip'] ?? ($cbt2Db['cbt_kop_berita']['proktor_nip'] ?? '')));
$pengawasName = trim((string)($cbt2Db['cbt_kop_absensi']['pengawas_1'] ?? ($cbt2Db['cbt_kop_berita']['pengawas_1'] ?? '')));
$pengawasNip = trim((string)($cbt2Db['cbt_kop_absensi']['pengawas_1_nip'] ?? ($cbt2Db['cbt_kop_berita']['pengawas_1_nip'] ?? '')));
$principalName = trim((string)($sts['principalName'] ?? '')) ?: trim((string)($cbt2Db['setting']['kepsek'] ?? ''));
$principalNip = trim((string)($sts['principalNip'] ?? '')) ?: trim((string)($cbt2Db['setting']['nip'] ?? ''));
$showSchoolStamp = array_key_exists('showSchoolStamp', $sts) ? (bool)$sts['showSchoolStamp'] : true;
$showPrincipalSig = array_key_exists('showPrincipalSignature', $sts) ? (bool)$sts['showPrincipalSignature'] : true;
$schoolStampUrl = $showSchoolStamp ? trim((string)($sts['schoolStampUrl'] ?? '')) : '';
$principalSignatureUrl = $showPrincipalSig ? trim((string)($sts['principalSignatureUrl'] ?? '')) : '';
$stampSize = (float)($sts['schoolStampSize'] ?? 24);
$stampOffX = (float)($sts['schoolStampOffsetX'] ?? 0);
$stampOffY = (float)($sts['schoolStampOffsetY'] ?? 0);
$stampOpacity = round(((int)($sts['schoolStampOpacity'] ?? 85)) / 100, 2);
$isStampFront = (($sts['schoolStampLayer'] ?? 'front') !== 'back');
$sigSize = (float)($sts['principalSignatureSize'] ?? 16);
$sigOffX = (float)($sts['principalSignatureOffsetX'] ?? 0);
$sigOffY = (float)($sts['principalSignatureOffsetY'] ?? 0);
$guruList = is_array($cbt2Db['master_guru'] ?? null) ? $cbt2Db['master_guru'] : [];
$guruNipMap = [];
foreach ($guruList as $g) {
    $gNama = mb_strtolower(trim((string)($g['nama_guru'] ?? '')));
    $gNip = trim((string)($g['nip'] ?? ''));
    if ($gNama !== '' && $gNip !== '') {
        $guruNipMap[$gNama] = $gNip;
    }
}

$fotoProfilL = trim((string)($cbt2Db['cbt_kop_kartu']['foto_profil_l'] ?? ''));
$fotoProfilP = trim((string)($cbt2Db['cbt_kop_kartu']['foto_profil_p'] ?? ''));
$defaultAvatarL = '/cbt2/img/siswa-profil-l.jpg';
$defaultAvatarP = '/cbt2/img/siswa-profil-p.jpg';
$cbt2DriveFolderId = '1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf';

$resolveStudentPhoto = static function (string $foto, string $jk) use ($fotoProfilL, $fotoProfilP, $defaultAvatarL, $defaultAvatarP): string {
    $clean = trim($foto);
    $lower = strtolower($clean);
    $isLegacyPlaceholder = $clean === ''
        || str_ends_with($lower, '/siswa.png')
        || str_ends_with($lower, '/siswa-l.png')
        || str_ends_with($lower, '/siswa-p.png');
    if (!$isLegacyPlaceholder) {
        return $clean;
    }
    if (strtoupper(trim($jk)) === 'P') {
        return $fotoProfilP !== '' ? $fotoProfilP : $defaultAvatarP;
    }
    return $fotoProfilL !== '' ? $fotoProfilL : $defaultAvatarL;
};

$isF4 = $paperSize === 'F4';
$cardsPerSheet = $isF4 ? 8 : 6;
$kartuChunks = array_chunk($siswaList, $cardsPerSheet);
$tabs = [
    'kartu' => 'Kartu Ujian',
    'absen' => 'Daftar Hadir',
    'berita' => 'Berita Acara',
];

$renderKopLine = static function (array $lineCfg, string $fallbackText = '', bool $fullDoc = false): string {
    $txt = trim((string)($lineCfg['text'] ?? '')) ?: $fallbackText;
    if ($txt === '') {
        return '';
    }
    $rawSize = (float)($lineCfg['fontSize'] ?? 11);
    $fw = (($lineCfg['fontWeight'] ?? 'bold') === 'normal') ? 'font-normal' : 'font-bold';
    $fs = (($lineCfg['fontStyle'] ?? 'normal') === 'italic') ? 'italic' : 'not-italic';
    if ($fullDoc) {
        $ptSize = max(7.5, round($rawSize * 0.75, 2));
        $spacingAfter = (float)($lineCfg['spacingAfter'] ?? 0.5);
        return '<div style="font-size:' . $ptSize . 'pt;margin-bottom:' . $spacingAfter . 'mm;" class="leading-[1.22] ' . $fw . ' ' . $fs . '">' . e($txt) . '</div>';
    }
    $ptSize = max(7.5, min(round($rawSize * 0.62, 1), 11.5));
    return '<div style="font-size:' . $ptSize . 'pt;margin-bottom:1px;" class="leading-tight truncate ' . $fw . ' ' . $fs . '">' . e($txt) . '</div>';
};

$renderStsKop = static function (string $subtitle, bool $compact = false, string $docTitle = '') use (
    $logoLeft,
    $logoRight,
    $kop,
    $schoolName,
    $schoolAddress,
    $schoolCity,
    $paperSize,
    $renderKopLine
): string {
    $l4 = is_array($kop['line4'] ?? null) ? $kop['line4'] : [];
    $l4Text = trim((string)($l4['text'] ?? ''));
    $l4Sec = trim((string)($l4['secondaryText'] ?? ''));
    $l4Weight = (($l4['fontWeight'] ?? 'normal') === 'bold') ? 'font-bold' : 'font-normal';
    $l4Style = (($l4['fontStyle'] ?? 'normal') === 'italic') ? 'italic' : 'not-italic';
    ob_start();
    if ($compact):
    ?>
    <div>
      <div class="flex items-center justify-between gap-2.5">
        <div class="w-11 h-11 shrink-0 flex items-center justify-center">
          <?php if ($logoLeft !== ''): ?>
            <img src="<?= e($logoLeft) ?>" alt="Logo Sekolah" class="max-w-11 max-h-11 w-auto h-auto object-contain" referrerpolicy="no-referrer">
          <?php endif; ?>
        </div>
        <div class="flex-1 text-center min-w-0 text-slate-900">
          <?= $renderKopLine(is_array($kop['line1'] ?? null) ? $kop['line1'] : []) ?>
          <?= $renderKopLine(is_array($kop['line2'] ?? null) ? $kop['line2'] : []) ?>
          <?= $renderKopLine(is_array($kop['line3'] ?? null) ? $kop['line3'] : [], $schoolName) ?>
          <?php if ($l4Text !== '' || $l4Sec !== ''): ?>
            <div style="font-size:7.5pt;" class="flex items-center justify-center gap-2 leading-tight truncate <?= $l4Weight ?> <?= $l4Style ?>">
              <?php if ($l4Text !== ''): ?><span><?= e($l4Text) ?></span><?php endif; ?>
              <?php if ($l4Sec !== ''): ?><span><?= e($l4Sec) ?></span><?php endif; ?>
            </div>
          <?php endif; ?>
          <?= $renderKopLine(is_array($kop['line5'] ?? null) ? $kop['line5'] : [], $schoolAddress) ?>
          <?= $renderKopLine(is_array($kop['line6'] ?? null) ? $kop['line6'] : [], $schoolCity) ?>
        </div>
        <div class="w-11 h-11 shrink-0 flex items-center justify-center">
          <?php if ($logoRight !== ''): ?>
            <img src="<?= e($logoRight) ?>" alt="Logo Kanan Sekolah" class="max-w-11 max-h-11 w-auto h-auto object-contain" referrerpolicy="no-referrer">
          <?php endif; ?>
        </div>
      </div>
      <div class="mt-1.5">
        <div class="border-t-2 border-slate-800"></div>
        <div class="mt-[2px] border-t border-slate-600"></div>
      </div>
      <div class="text-center font-bold text-slate-800 uppercase tracking-wide text-[10px] mt-1">
        <?= e($subtitle) ?>
      </div>
    </div>
    <?php
    else:
      $l4Pt = max(7.5, round((float)($l4['fontSize'] ?? 11) * 0.75, 2));
      $l4Spacing = (float)($l4['spacingAfter'] ?? 0.5);
    ?>
    <header style="margin-bottom: <?= $paperSize === 'F4' ? '4.5mm' : '3.5mm' ?>;">
      <div class="flex items-center justify-between gap-[3.5mm]">
        <div class="w-[19mm] h-[19mm] shrink-0 flex items-center justify-center">
          <?php if ($logoLeft !== ''): ?>
            <img src="<?= e($logoLeft) ?>" alt="Logo Sekolah" class="max-w-[19mm] max-h-[19mm] w-auto h-auto object-contain" referrerpolicy="no-referrer">
          <?php endif; ?>
        </div>
        <div class="flex-1 text-center min-w-0 text-black leading-[1.22]">
          <?= $renderKopLine(is_array($kop['line1'] ?? null) ? $kop['line1'] : [], '', true) ?>
          <?= $renderKopLine(is_array($kop['line2'] ?? null) ? $kop['line2'] : [], '', true) ?>
          <?= $renderKopLine(is_array($kop['line3'] ?? null) ? $kop['line3'] : [], $schoolName, true) ?>
          <?php if ($l4Text !== '' || $l4Sec !== ''): ?>
            <div style="font-size:<?= $l4Pt ?>pt;margin-bottom:<?= $l4Spacing ?>mm;" class="flex items-center justify-center gap-3 leading-[1.22] <?= $l4Weight ?> <?= $l4Style ?>">
              <?php if ($l4Text !== ''): ?><span><?= e($l4Text) ?></span><?php endif; ?>
              <?php if ($l4Sec !== ''): ?><span><?= e($l4Sec) ?></span><?php endif; ?>
            </div>
          <?php endif; ?>
          <?= $renderKopLine(is_array($kop['line5'] ?? null) ? $kop['line5'] : [], $schoolAddress, true) ?>
          <?= $renderKopLine(is_array($kop['line6'] ?? null) ? $kop['line6'] : [], $schoolCity, true) ?>
        </div>
        <div class="w-[19mm] h-[19mm] shrink-0 flex items-center justify-center">
          <?php if ($logoRight !== ''): ?>
            <img src="<?= e($logoRight) ?>" alt="Logo Kanan Sekolah" class="max-w-[19mm] max-h-[19mm] w-auto h-auto object-contain" referrerpolicy="no-referrer">
          <?php endif; ?>
        </div>
      </div>
      <div class="mt-[2.2mm]">
        <div class="border-t-[2.2px] border-black"></div>
        <div class="mt-[1.8px] border-t border-black"></div>
      </div>
      <div class="text-center text-black mt-[3mm]">
        <?php if ($docTitle !== ''): ?>
          <div class="font-bold uppercase tracking-wide text-[11.5pt] leading-snug"><?= e($docTitle) ?></div>
        <?php endif; ?>
        <div class="font-semibold uppercase tracking-wide text-[9.5pt] text-slate-800 mt-[0.6mm]">
          <?= e($subtitle) ?>
        </div>
      </div>
    </header>
    <?php
    endif;
    return (string)ob_get_clean();
};

$renderCardKopLine = static function (array $lineCfg, string $fallbackText = '') use ($isF4): string {
    $txt = trim((string)($lineCfg['text'] ?? '')) ?: $fallbackText;
    if ($txt === '') {
        return '';
    }
    $rawPt = round((float)($lineCfg['fontSize'] ?? 11) * ($isF4 ? 0.48 : 0.54), 1);
    $ptSize = max($isF4 ? 5.6 : 6.1, min($rawPt, $isF4 ? 7.5 : 8.4));
    $lh = $isF4 ? '1.12' : '1.16';
    $fw = (($lineCfg['fontWeight'] ?? 'bold') === 'normal') ? 'font-normal' : 'font-bold';
    $fs = (($lineCfg['fontStyle'] ?? 'normal') === 'italic') ? 'italic' : 'not-italic';
    return '<div style="font-size:' . $ptSize . 'pt;line-height:' . $lh . ';" class="truncate ' . $fw . ' ' . $fs . '">' . e($txt) . '</div>';
};

$renderCardKop = static function () use (
    $isF4,
    $logoLeft,
    $logoRight,
    $kop,
    $schoolName,
    $renderCardKopLine
): string {
    $logoBox = $isF4 ? 'w-[8.8mm] h-[8.8mm]' : 'w-[10.4mm] h-[10.4mm]';
    $logoMax = $isF4 ? 'max-w-[8.8mm] max-h-[8.8mm]' : 'max-w-[10.4mm] max-h-[10.4mm]';
    $l4 = is_array($kop['line4'] ?? null) ? $kop['line4'] : [];
    $l4Text = trim((string)($l4['text'] ?? ''));
    $l4Sec = trim((string)($l4['secondaryText'] ?? ''));
    $l4Weight = (($l4['fontWeight'] ?? 'normal') === 'bold') ? 'font-bold' : 'font-normal';
    $l4Style = (($l4['fontStyle'] ?? 'normal') === 'italic') ? 'italic' : 'not-italic';
    ob_start();
    ?>
    <div class="shrink-0">
      <div class="flex items-center justify-between <?= $isF4 ? 'gap-[1.8mm]' : 'gap-[2.2mm]' ?>">
        <div class="<?= $logoBox ?> shrink-0 flex items-center justify-center rounded-[1.2mm] bg-white">
          <?php if ($logoLeft !== ''): ?>
            <img src="<?= e($logoLeft) ?>" alt="Logo Sekolah" class="<?= $logoMax ?> w-auto h-auto object-contain" referrerpolicy="no-referrer">
          <?php endif; ?>
        </div>
        <div class="flex-1 min-w-0 text-center text-slate-900">
          <?= $renderCardKopLine(is_array($kop['line1'] ?? null) ? $kop['line1'] : []) ?>
          <?= $renderCardKopLine(is_array($kop['line2'] ?? null) ? $kop['line2'] : []) ?>
          <?= $renderCardKopLine(is_array($kop['line3'] ?? null) ? $kop['line3'] : [], $schoolName) ?>
          <?php if ($l4Text !== '' || $l4Sec !== ''): ?>
            <div style="font-size:<?= $isF4 ? '5.4pt' : '5.9pt' ?>;line-height:1.1;" class="flex items-center justify-center gap-1.5 truncate <?= $l4Weight ?> <?= $l4Style ?>">
              <?php if ($l4Text !== ''): ?><span><?= e($l4Text) ?></span><?php endif; ?>
              <?php if ($l4Sec !== ''): ?><span><?= e($l4Sec) ?></span><?php endif; ?>
            </div>
          <?php endif; ?>
          <?= $renderCardKopLine(is_array($kop['line5'] ?? null) ? $kop['line5'] : []) ?>
        </div>
        <div class="<?= $logoBox ?> shrink-0 flex items-center justify-center rounded-[1.2mm] bg-white">
          <?php if ($logoRight !== ''): ?>
            <img src="<?= e($logoRight) ?>" alt="Logo Kanan Sekolah" class="<?= $logoMax ?> w-auto h-auto object-contain" referrerpolicy="no-referrer">
          <?php endif; ?>
        </div>
      </div>
      <div class="<?= $isF4 ? 'mt-[1mm]' : 'mt-[1.2mm]' ?>">
        <div class="border-t-[1.5px] border-[#1e3a5f]"></div>
        <div class="mt-[1px] border-t-[0.7px] border-[#6482a0]"></div>
      </div>
    </div>
    <?php
    return (string)ob_get_clean();
};

$pageDims = $isF4 ? '215mm 330mm' : '210mm 297mm';
$pageMargin = $activeTab === 'kartu' ? '8mm 8mm' : '12mm 14mm';
$sheetSizeClass = $isF4
    ? 'w-[215mm] min-w-[215mm] max-w-[215mm] min-h-[330mm]'
    : 'w-[210mm] min-w-[210mm] max-w-[210mm] min-h-[297mm]';
$printLabel = $activeTab === 'absen'
    ? 'Cetak Daftar Hadir (' . $paperSize . ')'
    : ($activeTab === 'berita'
        ? 'Cetak Berita Acara (' . $paperSize . ')'
        : 'Cetak Kartu Ujian (' . $paperSize . ')');

$printDisabled = ($activeTab !== 'berita' && count($siswaList) === 0);
$currentActionUrl = '?menu=ujian-cbt-2-cbtcetak&tab=' . urlencode($activeTab)
    . '&paper=' . urlencode($paperSize)
    . ($selectedLevel !== '' ? '&tingkat=' . urlencode($selectedLevel) : '')
    . ($selectedKelasId !== '' ? '&kelas=' . urlencode($selectedKelasId) : '');
$guruNipJson = json_encode($guruNipMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?: '{}';
?>
<style id="cbt2-cetak-print-page">
  @media print {
    @page {
      size: <?= $pageDims ?>;
      margin: <?= $pageMargin ?>;
    }
    html, body {
      background: #fff !important;
    }
    .cbt2-print-sheet,
    .cbt2-kartu-card,
    .cbt2-kartu-card * {
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
    }
    .cbt2-kartu-sheet {
      width: 100% !important;
      min-width: 0 !important;
      max-width: none !important;
      min-height: 0 !important;
      height: auto !important;
      padding: 0 !important;
      margin: 0 !important;
      border: none !important;
      border-radius: 0 !important;
      box-shadow: none !important;
      background: #fff !important;
    }
    .cbt2-kartu-sheet-break {
      page-break-after: always;
      break-after: page;
    }
    .cbt2-kartu-sheet-break:last-child {
      page-break-after: auto;
      break-after: auto;
    }
  }
</style>
<script>
  (function () {
    try {
      var hasPaperParam = /[?&]paper=(A4|F4)\b/i.test(window.location.search);
      var currentPaper = <?= json_encode($paperSize) ?>;
      if (hasPaperParam) {
        window.localStorage.setItem('sksd_cbt2_paper_size', currentPaper);
      } else {
        var savedPaper = window.localStorage.getItem('sksd_cbt2_paper_size');
        if (savedPaper && savedPaper !== currentPaper && (savedPaper === 'A4' || savedPaper === 'F4')) {
          var nextUrl = new URL(window.location.href);
          nextUrl.searchParams.set('paper', savedPaper);
          window.location.replace(nextUrl.toString());
        }
      }
    } catch (e) {}
  })();
</script>
<div class="space-y-3">
  <div class="no-print print:hidden space-y-3">
    <?= cbt2RenderHero(
        'Cetak & Kop Dokumen Ujian',
        'Cetak kartu peserta, daftar hadir, dan berita acara ujian per kelas format A4 & F4.',
        'Pelaksanaan Ujian · Administrasi Cetak',
        'from-teal-700 via-cyan-700 to-slate-800',
        '<button type="button" onclick="window.print()" ' . ($printDisabled ? 'disabled' : '') . ' class="px-3.5 py-2 rounded-xl bg-white text-slate-900 text-xs font-bold hover:bg-cyan-50 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer inline-flex items-center gap-1.5 shadow-sm transition-colors whitespace-nowrap"><i data-lucide="printer" class="w-4 h-4 text-teal-700"></i> <span>' . e($printLabel) . '</span></button>',
        'printer'
    ) ?>
    <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

    <div class="bg-white border border-slate-200 rounded-xl p-3 flex flex-wrap items-center justify-between gap-2.5 shadow-xs cbt2-fade-up cbt2-stagger-1">
      <div class="flex flex-wrap items-center gap-2.5">
        <div class="inline-flex items-center gap-1 bg-slate-100 p-1 rounded-lg border border-slate-200">
          <?php foreach ($tabs as $tabKey => $tabLabel):
            $tabUrl = '?menu=ujian-cbt-2-cbtcetak&tab=' . urlencode($tabKey)
                . '&paper=' . urlencode($paperSize)
                . ($selectedLevel !== '' ? '&tingkat=' . urlencode($selectedLevel) : '')
                . ($selectedKelasId !== '' ? '&kelas=' . urlencode($selectedKelasId) : '');
            $isActiveTab = $activeTab === $tabKey;
          ?>
            <a
              href="<?= e($tabUrl) ?>"
              class="px-3 py-1.5 text-xs font-semibold rounded-md transition-colors whitespace-nowrap <?= $isActiveTab ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70' ?>"
            ><?= e($tabLabel) ?></a>
          <?php endforeach; ?>
        </div>
        <?= cbt2RenderLevelKelasFilterBar($lkFilter, 'ujian-cbt-2-cbtcetak', '<input type="hidden" name="tab" value="' . e($activeTab) . '"><input type="hidden" name="paper" value="' . e($paperSize) . '">') ?>
        <div class="inline-flex items-center gap-1 bg-indigo-50 p-1 rounded-lg border border-indigo-200/80">
          <?php foreach (['A4' => 'A4 (210×297)', 'F4' => 'F4 (215×330)'] as $pKey => $pLbl):
            $paperUrl = '?menu=ujian-cbt-2-cbtcetak&tab=' . urlencode($activeTab)
                . '&paper=' . urlencode($pKey)
                . ($selectedLevel !== '' ? '&tingkat=' . urlencode($selectedLevel) : '')
                . ($selectedKelasId !== '' ? '&kelas=' . urlencode($selectedKelasId) : '');
            $isActivePaper = $paperSize === $pKey;
          ?>
            <a
              href="<?= e($paperUrl) ?>"
              onclick="try{window.localStorage.setItem('sksd_cbt2_paper_size',<?= json_encode($pKey) ?>);}catch(e){}"
              class="px-2.5 py-1 text-[11px] font-bold rounded-md transition-colors whitespace-nowrap <?= $isActivePaper ? 'bg-indigo-600 text-white shadow-xs' : 'text-indigo-700 hover:text-indigo-900 hover:bg-white/80' ?>"
            ><?= e($pLbl) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="flex flex-wrap items-center gap-2.5">
        <?php if ($canManagePetugas): ?>
          <button
            type="button"
            onclick="var p = document.getElementById('cbt2-petugas-panel'); if (p) { p.classList.toggle('hidden'); }"
            class="px-3 py-1.5 text-xs font-semibold rounded-lg border bg-slate-50 text-slate-700 border-slate-300 hover:bg-teal-50 hover:border-teal-300 hover:text-teal-800 inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap transition-colors"
          >
            <i data-lucide="settings" class="w-3.5 h-3.5"></i>
            <span>Proktor &amp; Pengawas</span>
          </button>
        <?php endif; ?>
        <span class="text-xs font-semibold text-slate-600 tabular-nums">
          <?= count($siswaList) ?> peserta · Kelas <?= e($selectedKelasName) ?>
        </span>
      </div>
    </div>

    <?php if ($canManagePetugas): ?>
      <form
        id="cbt2-petugas-panel"
        method="post"
        action="<?= e($currentActionUrl) ?>"
        class="hidden bg-white border border-teal-200 rounded-xl p-4 shadow-xs space-y-3"
      >
        <input type="hidden" name="cbt2_action" value="save_petugas">
        <div class="flex items-center justify-between gap-2">
          <div>
            <h3 class="text-xs font-bold text-slate-900">Pengaturan Proktor, Pengawas Ruang, NIP &amp; Foto Profil Siswa</h3>
            <p class="text-[11px] text-slate-500 mt-0.5">
              Petugas tampil di Daftar Hadir &amp; Berita Acara. Foto profil diambil terpisah dari Galeri Folder Tersimpan (Google Drive).
            </p>
          </div>
          <button
            type="button"
            onclick="var p = document.getElementById('cbt2-petugas-panel'); if (p) { p.classList.add('hidden'); }"
            class="p-1 text-slate-400 hover:text-slate-700 rounded cursor-pointer"
            aria-label="Tutup pengaturan"
          >
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>
        <datalist id="cbt2-guru-list">
          <?php foreach ($guruList as $g): ?>
            <option value="<?= e((string)($g['nama_guru'] ?? '')) ?>"><?= !empty($g['nip']) ? e('NIP. ' . (string)$g['nip']) : '' ?></option>
          <?php endforeach; ?>
        </datalist>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div class="bg-slate-50/80 border border-slate-200 rounded-lg p-3 space-y-2.5">
            <div class="text-[11px] font-bold text-teal-800 uppercase tracking-wide">Proktor CBT</div>
            <div class="space-y-1">
              <label for="cbt2-proktor-input" class="block text-[11px] font-semibold text-slate-600">
                Nama Proktor CBT
              </label>
              <input
                id="cbt2-proktor-input"
                type="text"
                name="proktor"
                list="cbt2-guru-list"
                value="<?= e($proktorName) ?>"
                placeholder="Contoh: Hendra Wijaya, S.Kom."
                oninput="window.__cbt2AutoNip && window.__cbt2AutoNip(this.value, 'cbt2-proktor-nip-input')"
                class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
              >
            </div>
            <div class="space-y-1">
              <label for="cbt2-proktor-nip-input" class="block text-[11px] font-semibold text-slate-600">
                NIP Proktor
              </label>
              <input
                id="cbt2-proktor-nip-input"
                type="text"
                name="proktor_nip"
                value="<?= e($proktorNip) ?>"
                placeholder="Contoh: 198204152008012011"
                class="w-full px-3 py-1.5 text-xs font-mono bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
              >
            </div>
          </div>
          <div class="bg-slate-50/80 border border-slate-200 rounded-lg p-3 space-y-2.5">
            <div class="text-[11px] font-bold text-teal-800 uppercase tracking-wide">Pengawas Ruang</div>
            <div class="space-y-1">
              <label for="cbt2-pengawas-input" class="block text-[11px] font-semibold text-slate-600">
                Nama Pengawas Ruang
              </label>
              <input
                id="cbt2-pengawas-input"
                type="text"
                name="pengawas_1"
                list="cbt2-guru-list"
                value="<?= e($pengawasName) ?>"
                placeholder="Contoh: Budi Santoso, S.Pd."
                oninput="window.__cbt2AutoNip && window.__cbt2AutoNip(this.value, 'cbt2-pengawas-nip-input')"
                class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
              >
            </div>
            <div class="space-y-1">
              <label for="cbt2-pengawas-nip-input" class="block text-[11px] font-semibold text-slate-600">
                NIP Pengawas Ruang
              </label>
              <input
                id="cbt2-pengawas-nip-input"
                type="text"
                name="pengawas_1_nip"
                value="<?= e($pengawasNip) ?>"
                placeholder="Contoh: 198609212010011008"
                class="w-full px-3 py-1.5 text-xs font-mono bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
              >
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
          <div class="bg-sky-50/70 border border-sky-200 rounded-lg p-3 space-y-2">
            <div class="flex items-center justify-between gap-2">
              <div class="text-[11px] font-bold text-sky-900 uppercase tracking-wide">Foto Profil Siswa Laki-laki (L)</div>
              <button
                type="button"
                id="cbt2-foto-l-reset"
                onclick="window.__cbt2ResetProfilFoto && window.__cbt2ResetProfilFoto('L')"
                class="<?= $fotoProfilL !== '' ? '' : 'hidden ' ?>text-[11px] font-semibold text-rose-600 hover:text-rose-800 inline-flex items-center gap-1 cursor-pointer"
              >
                <i data-lucide="trash-2" class="w-3 h-3"></i>
                <span>Reset</span>
              </button>
            </div>
            <input type="hidden" id="cbt2-foto-l-input" name="foto_profil_l" value="<?= e($fotoProfilL) ?>">
            <div class="flex items-center gap-3">
              <div class="w-[54px] h-[68px] rounded-lg overflow-hidden border border-sky-300 bg-white shadow-xs shrink-0">
                <img
                  id="cbt2-foto-l-preview"
                  src="<?= e($fotoProfilL !== '' ? $fotoProfilL : $defaultAvatarL) ?>"
                  alt="Pratinjau Foto Profil Laki-laki"
                  class="w-full h-full object-cover object-top"
                  referrerpolicy="no-referrer"
                >
              </div>
              <div class="flex-1 min-w-0 space-y-1.5">
                <div id="cbt2-foto-l-label" class="text-[11px] text-slate-600 truncate font-mono" title="<?= e($fotoProfilL !== '' ? $fotoProfilL : 'Default bawaan') ?>">
                  <?= e($fotoProfilL !== '' ? $fotoProfilL : 'Default bawaan siswa laki-laki') ?>
                </div>
                <button
                  type="button"
                  onclick="window.__cbt2OpenMediaModal && window.__cbt2OpenMediaModal('L')"
                  class="px-3 py-1.5 text-[11px] font-semibold text-white bg-sky-600 hover:bg-sky-700 rounded-lg inline-flex items-center gap-1.5 cursor-pointer shadow-xs"
                >
                  <i data-lucide="folder-open" class="w-3.5 h-3.5"></i>
                  <span>Pilih dari Galeri Drive</span>
                </button>
                <div class="text-[10px] text-slate-500">
                  Folder ID: <span class="font-mono"><?= e($cbt2DriveFolderId) ?></span>
                </div>
              </div>
            </div>
          </div>

          <div class="bg-rose-50/70 border border-rose-200 rounded-lg p-3 space-y-2">
            <div class="flex items-center justify-between gap-2">
              <div class="text-[11px] font-bold text-rose-900 uppercase tracking-wide">Foto Profil Siswa Perempuan (P)</div>
              <button
                type="button"
                id="cbt2-foto-p-reset"
                onclick="window.__cbt2ResetProfilFoto && window.__cbt2ResetProfilFoto('P')"
                class="<?= $fotoProfilP !== '' ? '' : 'hidden ' ?>text-[11px] font-semibold text-rose-600 hover:text-rose-800 inline-flex items-center gap-1 cursor-pointer"
              >
                <i data-lucide="trash-2" class="w-3 h-3"></i>
                <span>Reset</span>
              </button>
            </div>
            <input type="hidden" id="cbt2-foto-p-input" name="foto_profil_p" value="<?= e($fotoProfilP) ?>">
            <div class="flex items-center gap-3">
              <div class="w-[54px] h-[68px] rounded-lg overflow-hidden border border-rose-300 bg-white shadow-xs shrink-0">
                <img
                  id="cbt2-foto-p-preview"
                  src="<?= e($fotoProfilP !== '' ? $fotoProfilP : $defaultAvatarP) ?>"
                  alt="Pratinjau Foto Profil Perempuan"
                  class="w-full h-full object-cover object-top"
                  referrerpolicy="no-referrer"
                >
              </div>
              <div class="flex-1 min-w-0 space-y-1.5">
                <div id="cbt2-foto-p-label" class="text-[11px] text-slate-600 truncate font-mono" title="<?= e($fotoProfilP !== '' ? $fotoProfilP : 'Default bawaan') ?>">
                  <?= e($fotoProfilP !== '' ? $fotoProfilP : 'Default bawaan siswa perempuan') ?>
                </div>
                <button
                  type="button"
                  onclick="window.__cbt2OpenMediaModal && window.__cbt2OpenMediaModal('P')"
                  class="px-3 py-1.5 text-[11px] font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg inline-flex items-center gap-1.5 cursor-pointer shadow-xs"
                >
                  <i data-lucide="folder-open" class="w-3.5 h-3.5"></i>
                  <span>Pilih dari Galeri Drive</span>
                </button>
                <div class="text-[10px] text-slate-500">
                  Folder ID: <span class="font-mono"><?= e($cbt2DriveFolderId) ?></span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="flex justify-end pt-0.5">
          <button
            type="submit"
            class="px-4 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-lg inline-flex items-center justify-center gap-1.5 shadow-xs cursor-pointer whitespace-nowrap h-[34px]"
          >
            <i data-lucide="save" class="w-3.5 h-3.5"></i>
            <span>Simpan Pengaturan</span>
          </button>
        </div>
      </form>

      <!-- Modal Galeri Folder Tersimpan (Google Drive) -->
      <div
        id="cbt2-media-modal"
        class="hidden no-print fixed inset-0 z-[60] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
        onclick="if (event.target === this) window.__cbt2CloseMediaModal();"
      >
        <div class="bg-white rounded-2xl shadow-2xl border border-indigo-100 max-w-3xl w-full overflow-hidden flex flex-col max-h-[85vh]">
          <div class="px-6 py-4 bg-gradient-to-r from-indigo-600 to-violet-600 text-white flex flex-wrap items-center justify-between gap-3">
            <div>
              <h3 class="text-base font-bold flex items-center gap-2">
                <i data-lucide="folder-open" class="w-5 h-5"></i>
                <span>Galeri Folder Tersimpan (Google Drive)</span>
              </h3>
              <p class="text-xs text-indigo-100 mt-0.5">
                Pilih foto profil untuk siswa <span id="cbt2-media-target-label" class="font-bold">Laki-laki (L)</span>
                · Folder ID: <span id="cbt2-media-drive-folder-label" class="font-mono font-semibold"><?= e($cbt2DriveFolderId) ?></span>
              </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <a
                id="cbt2-media-drive-open-link"
                href="https://drive.google.com/drive/folders/<?= e($cbt2DriveFolderId) ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white"
              >
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                <span>Buka Drive</span>
              </a>
              <button
                type="button"
                onclick="window.__cbt2LoadMediaItems && window.__cbt2LoadMediaItems()"
                class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer"
              >
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                <span>Muat Ulang</span>
              </button>
              <button
                type="button"
                onclick="window.__cbt2CloseMediaModal && window.__cbt2CloseMediaModal()"
                class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white cursor-pointer"
              >
                Tutup
              </button>
            </div>
          </div>

          <div class="p-6 overflow-y-auto space-y-4 flex-1">
            <div id="cbt2-media-notice" class="hidden text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 leading-relaxed"></div>
            <div id="cbt2-media-error" class="hidden text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-4 py-3"></div>

            <div class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-xl bg-indigo-50/70 border border-indigo-200/80">
              <div>
                <span class="text-xs font-bold text-indigo-950 block">Unggah Gambar Baru ke Google Drive</span>
                <span class="text-[11px] text-slate-600">File akan otomatis disimpan ke folder Drive ID <span id="cbt2-media-upload-folder-label" class="font-mono"><?= e($cbt2DriveFolderId) ?></span></span>
              </div>
              <div>
                <input type="file" id="cbt2-media-upload-input" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="window.__cbt2HandleMediaUpload && window.__cbt2HandleMediaUpload(event)">
                <label for="cbt2-media-upload-input" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 rounded-xl shadow-xs cursor-pointer whitespace-nowrap">
                  <i data-lucide="image-plus" class="w-4 h-4"></i>
                  <span>Pilih File &amp; Unggah</span>
                </label>
              </div>
            </div>

            <div id="cbt2-media-status" class="hidden py-16 text-center text-sm text-slate-500">Memuat galeri dari Google Drive...</div>
            <div id="cbt2-media-grid" class="grid grid-cols-2 sm:grid-cols-3 gap-3.5"></div>
          </div>

          <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-end">
            <button
              type="button"
              onclick="window.__cbt2CloseMediaModal && window.__cbt2CloseMediaModal()"
              class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 rounded-xl cursor-pointer"
            >
              Batal
            </button>
          </div>
        </div>
      </div>

      <script>
        (function () {
          var guruNipMap = <?= $guruNipJson ?>;
          var DEFAULT_AVATAR_L = <?= json_encode($defaultAvatarL, JSON_UNESCAPED_UNICODE) ?>;
          var DEFAULT_AVATAR_P = <?= json_encode($defaultAvatarP, JSON_UNESCAPED_UNICODE) ?>;
          var mediaTarget = null;
          var mediaItems = [];

          window.__cbt2AutoNip = function (name, targetId) {
            var key = (name || '').trim().toLowerCase();
            if (!key || !Object.prototype.hasOwnProperty.call(guruNipMap, key)) return;
            var el = document.getElementById(targetId);
            if (el) el.value = guruNipMap[key];
          };

          function setProfilFoto(jk, url) {
            var isP = jk === 'P';
            var clean = String(url || '').trim();
            var inp = document.getElementById(isP ? 'cbt2-foto-p-input' : 'cbt2-foto-l-input');
            var prev = document.getElementById(isP ? 'cbt2-foto-p-preview' : 'cbt2-foto-l-preview');
            var lbl = document.getElementById(isP ? 'cbt2-foto-p-label' : 'cbt2-foto-l-label');
            var rst = document.getElementById(isP ? 'cbt2-foto-p-reset' : 'cbt2-foto-l-reset');
            if (inp) inp.value = clean;
            if (prev) prev.src = clean || (isP ? DEFAULT_AVATAR_P : DEFAULT_AVATAR_L);
            if (lbl) {
              lbl.textContent = clean || (isP ? 'Default bawaan siswa perempuan' : 'Default bawaan siswa laki-laki');
              lbl.title = clean || 'Default bawaan';
            }
            if (rst) {
              if (clean) rst.classList.remove('hidden');
              else rst.classList.add('hidden');
            }
          }

          window.__cbt2ResetProfilFoto = function (jk) {
            setProfilFoto(jk, '');
          };

          function showMediaMsg(id, text) {
            var el = document.getElementById(id);
            if (!el) return;
            if (text) {
              el.textContent = text;
              el.classList.remove('hidden');
            } else {
              el.textContent = '';
              el.classList.add('hidden');
            }
          }

          function renderMediaGrid() {
            var gridEl = document.getElementById('cbt2-media-grid');
            var statusEl = document.getElementById('cbt2-media-status');
            if (!gridEl) return;
            gridEl.textContent = '';
            if (!mediaItems.length) {
              if (statusEl) {
                statusEl.textContent = 'Belum ada file gambar terbaca di folder Google Drive ini.';
                statusEl.classList.remove('hidden');
              }
              gridEl.classList.add('hidden');
              return;
            }
            if (statusEl) statusEl.classList.add('hidden');
            gridEl.classList.remove('hidden');
            var activeInp = document.getElementById(mediaTarget === 'P' ? 'cbt2-foto-p-input' : 'cbt2-foto-l-input');
            var activeVal = activeInp ? String(activeInp.value || '').trim() : '';

            mediaItems.forEach(function (item) {
              var itemUrl = String(item.url || '');
              var isSelected = activeVal !== '' && activeVal === itemUrl;
              var card = document.createElement('div');
              card.className = 'group relative rounded-xl border p-3 flex flex-col gap-2 hover:shadow-md transition-all cursor-pointer ' + (
                isSelected ? 'border-indigo-500 bg-indigo-50/50 ring-2 ring-indigo-200' : 'border-slate-200 bg-slate-50/70 hover:border-indigo-400'
              );
              card.onclick = function () {
                if (mediaTarget) setProfilFoto(mediaTarget, itemUrl);
                window.__cbt2CloseMediaModal();
              };

              var imgWrap = document.createElement('div');
              imgWrap.className = 'h-28 rounded-lg bg-white border border-slate-200 overflow-hidden flex items-center justify-center p-1';
              var img = document.createElement('img');
              img.src = itemUrl;
              img.alt = String(item.filename || 'Foto');
              img.referrerPolicy = 'no-referrer';
              img.className = 'max-h-full max-w-full object-contain group-hover:scale-105 transition-transform';
              imgWrap.appendChild(img);

              var meta = document.createElement('div');
              meta.className = 'min-w-0 space-y-0.5';
              var fname = document.createElement('span');
              fname.className = 'text-xs font-bold text-slate-900 truncate block';
              fname.textContent = String(item.filename || 'gambar.jpg');
              fname.title = fname.textContent;
              var row = document.createElement('div');
              row.className = 'flex items-center justify-between text-[10px] text-slate-500';
              var kb = document.createElement('span');
              kb.textContent = ((Number(item.sizeBytes) || 0) / 1024).toFixed(1) + ' KB';
              var avail = document.createElement('span');
              avail.className = 'text-emerald-600 font-semibold';
              avail.textContent = 'Tersedia';
              row.appendChild(kb);
              row.appendChild(avail);
              meta.appendChild(fname);
              meta.appendChild(row);

              var btn = document.createElement('button');
              btn.type = 'button';
              btn.className = 'w-full px-2.5 py-1 text-[11px] font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg text-center cursor-pointer';
              btn.textContent = isSelected ? 'Terpilih' : 'Pilih';
              btn.onclick = function (ev) {
                ev.stopPropagation();
                if (mediaTarget) setProfilFoto(mediaTarget, itemUrl);
                window.__cbt2CloseMediaModal();
              };

              card.appendChild(imgWrap);
              card.appendChild(meta);
              card.appendChild(btn);
              gridEl.appendChild(card);
            });
          }

          window.__cbt2LoadMediaItems = async function () {
            var statusEl = document.getElementById('cbt2-media-status');
            var gridEl = document.getElementById('cbt2-media-grid');
            if (statusEl) {
              statusEl.textContent = 'Memuat galeri dari Google Drive...';
              statusEl.classList.remove('hidden');
            }
            if (gridEl) gridEl.classList.add('hidden');
            showMediaMsg('cbt2-media-error', '');
            showMediaMsg('cbt2-media-notice', '');
            try {
              var res;
              try {
                res = await SKSD.get('media_list', { _t: String(Date.now()) });
              } catch (getErr) {
                var errMsg = String((getErr && getErr.message) || '');
                if (/metode http|405|method not allowed/i.test(errMsg)) {
                  res = await SKSD.post('media_list', {});
                } else {
                  throw getErr;
                }
              }
              if (res && res.driveFolderId) {
                var f1 = document.getElementById('cbt2-media-drive-folder-label');
                var f2 = document.getElementById('cbt2-media-upload-folder-label');
                var lnk = document.getElementById('cbt2-media-drive-open-link');
                if (f1) f1.textContent = res.driveFolderId;
                if (f2) f2.textContent = res.driveFolderId;
                if (lnk) lnk.href = 'https://drive.google.com/drive/folders/' + encodeURIComponent(res.driveFolderId);
              }
              if (res && res.message) {
                showMediaMsg('cbt2-media-notice', res.message);
              }
              mediaItems = Array.isArray(res && res.items) ? res.items : [];
              renderMediaGrid();
            } catch (err) {
              if (statusEl) statusEl.classList.add('hidden');
              showMediaMsg('cbt2-media-error', (err && err.message) || 'Gagal memuat folder Google Drive tersimpan.');
            }
          };

          window.__cbt2OpenMediaModal = function (jk) {
            mediaTarget = jk === 'P' ? 'P' : 'L';
            var lbl = document.getElementById('cbt2-media-target-label');
            if (lbl) lbl.textContent = mediaTarget === 'P' ? 'Perempuan (P)' : 'Laki-laki (L)';
            var modal = document.getElementById('cbt2-media-modal');
            if (modal) modal.classList.remove('hidden');
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
              window.lucide.createIcons();
            }
            window.__cbt2LoadMediaItems();
          };

          window.__cbt2CloseMediaModal = function () {
            var modal = document.getElementById('cbt2-media-modal');
            if (modal) modal.classList.add('hidden');
            mediaTarget = null;
          };

          window.__cbt2HandleMediaUpload = async function (ev) {
            var file = ev.target && ev.target.files && ev.target.files[0];
            if (ev.target) ev.target.value = '';
            if (!file || !mediaTarget) return;
            showMediaMsg('cbt2-media-error', '');
            try {
              var resized = await SKSD.readAndResizeImage(file, {
                maxWidth: 800,
                maxHeight: 1000,
                preserveAlpha: false,
              });
              var uploaded = await SKSD.post('media_upload', {
                filename: file.name,
                dataUrl: resized,
                category: 'umum',
              });
              if (uploaded && uploaded.item && uploaded.item.url) {
                setProfilFoto(mediaTarget, uploaded.item.url);
                window.__cbt2CloseMediaModal();
                if (SKSD.toast) SKSD.toast('Foto profil baru berhasil diunggah ke Google Drive.', 'success');
              } else {
                await window.__cbt2LoadMediaItems();
              }
            } catch (err) {
              showMediaMsg('cbt2-media-error', (err && err.message) || 'Gagal mengunggah gambar ke Google Drive.');
            }
          };
        })();
      </script>
    <?php endif; ?>
  </div>

  <?php if ($activeTab === 'kartu'): ?>
    <?php if (count($siswaList) === 0): ?>
      <div class="bg-white border border-dashed border-cyan-300 rounded-xl p-8 text-center text-xs text-slate-500">
        Belum ada peserta ujian terdaftar pada kelas <?= e($selectedKelasName) ?>.
      </div>
    <?php else: ?>
      <div class="space-y-5 print:space-y-0 cbt2-fade-up cbt2-stagger-2">
        <div class="no-print print:hidden flex flex-wrap items-center justify-between gap-2 bg-gradient-to-r from-teal-50/90 via-white to-indigo-50/90 border border-teal-200/80 rounded-xl px-3.5 py-2 text-[11px] text-slate-600 shadow-2xs">
          <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 font-bold text-teal-900">
              <span class="w-2 h-2 rounded-full bg-teal-600"></span>
              Pratinjau Kartu Ujian
            </span>
            <span class="text-slate-300">|</span>
            <span>
              Kertas <strong class="text-indigo-800"><?= e($paperSize) ?></strong>
              (<?= $isF4 ? '215 × 330 mm' : '210 × 297 mm' ?>)
            </span>
            <span class="px-2 py-0.5 rounded-md bg-indigo-100/80 text-indigo-800 font-semibold tabular-nums">
              <?= $isF4 ? '2 × 4 = 8 kartu/lembar' : '2 × 3 = 6 kartu/lembar' ?>
            </span>
          </div>
          <span class="font-mono font-semibold text-slate-700 tabular-nums">
            <?= count($siswaList) ?> kartu · <?= count($kartuChunks) ?> lembar
          </span>
        </div>

        <?php foreach ($kartuChunks as $sheetIdx => $chunk): ?>
          <div class="cbt2-kartu-sheet-break overflow-x-auto pb-2 print:overflow-visible print:pb-0">
            <div
              class="no-print print:hidden flex items-center justify-between mx-auto mb-1.5 px-1 text-[11px] text-slate-500"
              style="width: <?= $isF4 ? '215mm' : '210mm' ?>; max-width: 100%;"
            >
              <span>
                Lembar <strong class="text-slate-700"><?= $sheetIdx + 1 ?></strong> dari
                <strong class="text-slate-700"><?= count($kartuChunks) ?></strong> · Format
                <strong class="text-slate-700"><?= e($paperSize) ?></strong> (<?= $isF4 ? '215 × 330 mm' : '210 × 297 mm' ?>)
              </span>
              <span class="font-mono text-slate-600 tabular-nums">
                <?= count($chunk) ?> / <?= $cardsPerSheet ?> kartu
              </span>
            </div>

            <div
              style="font-family: Arial, Helvetica, sans-serif; padding: 8mm;"
              class="cbt2-kartu-sheet cbt2-print-sheet shrink-0 box-border mx-auto bg-white border border-slate-300 rounded-xl shadow-sm text-slate-900 <?= e($sheetSizeClass) ?>"
            >
              <div class="cbt2-kartu-grid grid grid-cols-2 <?= $isF4 ? 'gap-[3.5mm]' : 'gap-[4mm]' ?>">
                <?php foreach ($chunk as $localIdx => $s):
                  $globalIdx = ($sheetIdx * $cardsPerSheet) + $localIdx;
                  $sid = (string)($s['id_siswa'] ?? '');
                  $np = (string)($nomorBySiswa[$sid]['nomor_peserta'] ?? '-');
                  $ss = $sesiBySiswa[$sid] ?? [];
                  $ruangNama = (string)($cbt2RuangMap[(string)($ss['ruang_id'] ?? '')]['nama_ruang'] ?? '-');
                  $sesiNama = (string)($cbt2SesiMap[(string)($ss['sesi_id'] ?? '')]['nama_sesi'] ?? '-');
                  $jkRaw = strtoupper(trim((string)($s['jenis_kelamin'] ?? '')));
                  $isFemale = $jkRaw === 'P';
                  $isMale = $jkRaw === 'L';
                  $jkLabel = $isFemale ? 'Perempuan' : ($isMale ? 'Laki-laki' : '-');
                  $fotoSrc = $resolveStudentPhoto((string)($s['foto'] ?? ''), (string)($s['jenis_kelamin'] ?? ''));
                  $seqLabel = str_pad((string)($globalIdx + 1), 2, '0', STR_PAD_LEFT);
                ?>
                  <article class="cbt2-kartu-card relative flex flex-col justify-between overflow-hidden bg-white border border-[#b4c5d8] border-t-[2.5px] border-t-[#1e3a5f] rounded-[1.8mm] text-slate-900 shadow-2xs print:shadow-none break-inside-avoid <?= $isF4 ? 'h-[74.5mm]' : 'h-[89mm]' ?>">
                    <div class="relative flex-1 min-h-0 flex flex-col justify-between <?= $isF4 ? 'px-[2.6mm] pt-[1.8mm] pb-[1.3mm]' : 'px-[3.2mm] pt-[2.2mm] pb-[1.6mm]' ?>">
                      <?= $renderCardKop() ?>

                      <div class="flex items-center justify-between gap-2 bg-[#eef3f8] border-y border-[#cbd8e6] rounded-[0.8mm] <?= $isF4 ? 'px-[1.8mm] py-[0.75mm] mt-[0.65mm]' : 'px-[2.2mm] py-[0.95mm] mt-[0.85mm]' ?>">
                        <span class="font-bold uppercase tracking-[0.06em] text-[#1e3a5f] truncate <?= $isF4 ? 'text-[6.6pt]' : 'text-[7.4pt]' ?>">
                          Kartu Peserta Ujian CBT
                        </span>
                        <span class="font-mono font-semibold text-[#355478] tabular-nums shrink-0 <?= $isF4 ? 'text-[5.6pt]' : 'text-[6.2pt]' ?>">
                          TA <?= e($academicYear) ?> · #<?= e($seqLabel) ?>
                        </span>
                      </div>

                      <div class="flex items-center my-auto <?= $isF4 ? 'gap-[2.5mm] py-[1mm]' : 'gap-[3mm] py-[1.4mm]' ?>">
                        <div class="shrink-0 p-[0.5mm] rounded-[1.2mm] border border-[#b9cade] bg-[#f8fafc] <?= $isF4 ? 'w-[19.5mm] h-[25.5mm]' : 'w-[23.5mm] h-[30.5mm]' ?>">
                          <img
                            src="<?= e($fotoSrc) ?>"
                            alt="<?= e((string)($s['nama'] ?? 'Siswa')) ?>"
                            class="w-full h-full object-cover object-top rounded-[0.8mm]"
                            referrerpolicy="no-referrer"
                          >
                        </div>

                        <div class="flex-1 min-w-0 <?= $isF4 ? 'space-y-[1mm]' : 'space-y-[1.4mm]' ?>">
                          <div class="bg-[#f2f6fa] border border-[#bfd0e2] rounded-[1.1mm] <?= $isF4 ? 'px-[1.8mm] py-[0.8mm]' : 'px-[2.2mm] py-[1mm]' ?>">
                            <div class="uppercase font-semibold tracking-[0.06em] text-[#355478] leading-none <?= $isF4 ? 'text-[4.9pt]' : 'text-[5.5pt]' ?>">
                              Nomor Peserta
                            </div>
                            <div class="font-mono font-bold text-slate-900 tracking-tight truncate leading-tight mt-[0.35mm] <?= $isF4 ? 'text-[7.6pt]' : 'text-[8.8pt]' ?>">
                              <?= e($np) ?>
                            </div>
                          </div>

                          <div class="<?= $isF4 ? 'space-y-[0.55mm] text-[6.3pt]' : 'space-y-[0.85mm] text-[7.2pt]' ?> leading-tight">
                            <div class="flex items-start gap-[1mm]">
                              <span class="<?= $isF4 ? 'w-[12.5mm]' : 'w-[14.5mm]' ?> shrink-0 text-slate-500 font-normal">Nama</span>
                              <span class="text-slate-400">:</span>
                              <span class="flex-1 min-w-0 font-bold text-slate-900 line-clamp-2 uppercase"><?= e((string)($s['nama'] ?? '-')) ?></span>
                            </div>
                            <div class="flex items-baseline gap-[1mm]">
                              <span class="<?= $isF4 ? 'w-[12.5mm]' : 'w-[14.5mm]' ?> shrink-0 text-slate-500 font-normal">J. Kelamin</span>
                              <span class="text-slate-400">:</span>
                              <span class="flex-1 min-w-0 font-medium text-slate-800 truncate"><?= e($jkLabel) ?></span>
                            </div>
                            <div class="flex items-baseline gap-[1mm]">
                              <span class="<?= $isF4 ? 'w-[12.5mm]' : 'w-[14.5mm]' ?> shrink-0 text-slate-500 font-normal">Kelas</span>
                              <span class="text-slate-400">:</span>
                              <span class="flex-1 min-w-0 font-bold text-[#1e3a5f] truncate"><?= e($selectedKelasName) ?></span>
                            </div>
                          </div>

                          <div class="flex items-center gap-[1.2mm] pt-[0.3mm] <?= $isF4 ? 'text-[5.7pt]' : 'text-[6.3pt]' ?>">
                            <span class="inline-flex items-center gap-[0.8mm] px-[1.5mm] py-[0.45mm] rounded-[0.9mm] bg-[#f8fafc] border border-[#cbd5e1] font-semibold text-slate-800 truncate max-w-[54%]">
                              <span class="text-[#355478] font-medium">R:</span>
                              <span class="truncate"><?= e($ruangNama) ?></span>
                            </span>
                            <span class="inline-flex items-center gap-[0.8mm] px-[1.5mm] py-[0.45mm] rounded-[0.9mm] bg-[#f8fafc] border border-[#cbd5e1] font-semibold text-slate-800 truncate max-w-[46%]">
                              <span class="text-[#355478] font-medium">S:</span>
                              <span class="truncate"><?= e($sesiNama) ?></span>
                            </span>
                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="relative shrink-0 bg-[#f8fafc] border-t border-[#d5e0ec] flex items-center justify-between gap-2 <?= $isF4 ? 'px-[2.6mm] h-[12mm]' : 'px-[3.2mm] h-[14.2mm]' ?>">
                      <div class="min-w-0 leading-tight">
                        <div class="font-semibold text-[#1e3a5f] truncate <?= $isF4 ? 'text-[5.4pt]' : 'text-[6pt]' ?>">
                          Wajib dibawa saat ujian CBT
                        </div>
                        <div class="text-slate-500 italic truncate <?= $isF4 ? 'text-[5pt]' : 'text-[5.5pt]' ?>">
                          <?= e($schoolCity !== '' ? $schoolCity . ' · ' : '') ?>Panitia Ujian Sekolah
                        </div>
                      </div>
                      <div class="relative text-center shrink-0 leading-tight min-w-[30mm] max-w-[46mm]">
                        <div class="text-slate-600 font-medium <?= $isF4 ? 'text-[4.9pt]' : 'text-[5.5pt]' ?>">Kepala Sekolah,</div>
                        <div class="relative w-full flex items-center justify-center <?= $isF4 ? 'h-[3.6mm]' : 'h-[4.6mm]' ?>">
                          <?php $cardSigScale = $isF4 ? 0.37 : 0.45; ?>
                          <?php if ($principalSignatureUrl !== ''): ?>
                            <img src="<?= e($principalSignatureUrl) ?>" alt="Tanda Tangan Kepala Sekolah" class="pointer-events-none select-none relative <?= $isStampFront ? 'z-0' : 'z-20' ?> object-contain mix-blend-multiply" style="max-height: <?= e((string)round($sigSize * $cardSigScale, 2)) ?>mm; max-width: <?= e((string)round($sigSize * 2.375 * $cardSigScale, 2)) ?>mm; transform: translate(<?= e((string)round($sigOffX * $cardSigScale, 2)) ?>mm, <?= e((string)round($sigOffY * $cardSigScale, 2)) ?>mm);" referrerpolicy="no-referrer">
                          <?php endif; ?>
                          <?php if ($schoolStampUrl !== ''): ?>
                            <img src="<?= e($schoolStampUrl) ?>" alt="Stempel Sekolah" class="pointer-events-none select-none absolute <?= $isStampFront ? 'z-20 mix-blend-normal' : 'z-0 mix-blend-multiply' ?> object-contain" style="left: calc(0.5mm + <?= e((string)round($stampOffX * $cardSigScale, 2)) ?>mm); top: calc(50% + <?= e((string)round($stampOffY * $cardSigScale, 2)) ?>mm); transform: translateY(-50%); width: <?= e((string)round($stampSize * $cardSigScale, 2)) ?>mm; height: <?= e((string)round($stampSize * $cardSigScale, 2)) ?>mm; opacity: <?= e((string)$stampOpacity) ?>;" referrerpolicy="no-referrer">
                          <?php endif; ?>
                        </div>
                        <div class="relative <?= $isStampFront ? 'z-0' : 'z-20' ?> font-bold text-slate-900 truncate underline underline-offset-[1.5px] <?= $isF4 ? 'text-[5.1pt]' : 'text-[5.7pt]' ?>">
                          <?= e($principalName !== '' ? $principalName : '....................') ?>
                        </div>
                        <div class="relative <?= $isStampFront ? 'z-0' : 'z-20' ?> font-mono text-slate-600 truncate <?= $isF4 ? 'text-[4.4pt]' : 'text-[4.9pt]' ?>">
                          NIP. <?= e($principalNip !== '' ? $principalNip : '....................') ?>
                        </div>
                      </div>
                    </div>
                  </article>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php elseif ($activeTab === 'absen'): ?>
    <?php if (count($siswaList) === 0): ?>
      <div class="bg-white border border-dashed border-cyan-300 rounded-xl p-8 text-center text-xs text-slate-500">
        Belum ada peserta ujian terdaftar pada kelas <?= e($selectedKelasName) ?>.
      </div>
    <?php else: ?>
      <div class="overflow-x-auto pb-2 print:overflow-visible print:pb-0">
        <div class="no-print print:hidden flex items-center justify-between max-w-full mx-auto mb-2 px-1 text-[11px] text-slate-500">
          <span>
            Pratinjau Daftar Hadir · Format <strong class="text-slate-700"><?= e($paperSize) ?></strong> (<?= $paperSize === 'F4' ? '215 × 330 mm' : '210 × 297 mm' ?>)
          </span>
          <span class="font-mono text-slate-600">
            <?= count($siswaList) ?> peserta · Kelas <?= e($selectedKelasName) ?>
          </span>
        </div>
        <article
          style="font-family: Arial, Helvetica, sans-serif; padding-top: 12mm; padding-bottom: 12mm; padding-left: 14mm; padding-right: 14mm;"
          class="cbt2-print-sheet shrink-0 box-border mx-auto bg-white border border-slate-300 rounded-xl shadow-sm text-black print:rounded-none print:border-0 print:!p-0 print:shadow-none print:w-full print:min-w-0 print:max-w-none print:min-h-0 flex flex-col cbt2-fade-up cbt2-stagger-2 <?= e($sheetSizeClass) ?>"
        >
          <?= $renderStsKop(
              'Tahun Pelajaran ' . $academicYear . ' · Semester ' . $activeSmtName,
              false,
              'Daftar Hadir Peserta Ujian Berbasis Komputer (CBT)'
          ) ?>

          <div class="grid grid-cols-2 gap-x-6 gap-y-1 text-[9.5pt] text-slate-900 mb-[3.5mm]">
            <div class="space-y-1">
              <div class="flex items-baseline gap-1.5">
                <span class="w-[30mm] shrink-0 text-slate-700">Kelas / Rombel</span>
                <span>:</span>
                <strong class="font-bold text-black"><?= e($selectedKelasName) ?></strong>
              </div>
              <div class="flex items-baseline gap-1.5">
                <span class="w-[30mm] shrink-0 text-slate-700">Jumlah Peserta</span>
                <span>:</span>
                <strong class="font-bold text-black tabular-nums"><?= count($siswaList) ?> siswa</strong>
              </div>
              <div class="flex items-baseline gap-1.5">
                <span class="w-[30mm] shrink-0 text-slate-700">Mata Pelajaran</span>
                <span>:</span>
                <span class="flex-1 border-b border-dotted border-slate-500 h-[3.8mm]"></span>
              </div>
            </div>
            <div class="space-y-1">
              <div class="flex items-baseline gap-1.5">
                <span class="w-[30mm] shrink-0 text-slate-700">Tahun Pelajaran</span>
                <span>:</span>
                <strong class="font-bold text-black"><?= e($academicYear) ?></strong>
              </div>
              <div class="flex items-baseline gap-1.5">
                <span class="w-[30mm] shrink-0 text-slate-700">Semester</span>
                <span>:</span>
                <strong class="font-bold text-black"><?= e($activeSmtName) ?></strong>
              </div>
              <div class="flex items-baseline gap-1.5">
                <span class="w-[30mm] shrink-0 text-slate-700">Hari / Tanggal</span>
                <span>:</span>
                <span class="flex-1 border-b border-dotted border-slate-500 h-[3.8mm]"></span>
              </div>
            </div>
          </div>

          <table class="w-full border-collapse border border-black text-[9.5pt]">
            <thead>
              <tr class="bg-slate-100 text-black font-bold">
                <th class="border border-black px-2 py-2 text-center w-[10mm]">No</th>
                <th class="border border-black px-2.5 py-2 text-center w-[34mm]">No. Peserta</th>
                <th class="border border-black px-2.5 py-2 text-left">Nama Lengkap Siswa</th>
                <th class="border border-black px-1.5 py-2 text-center w-[11mm]">L/P</th>
                <th class="border border-black px-2 py-2 text-center w-[22mm]">Kelas</th>
                <th class="border border-black px-2.5 py-2 text-center w-[46mm]">Tanda Tangan</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($siswaList as $idx => $s):
                $np = (string)($nomorBySiswa[(string)($s['id_siswa'] ?? '')]['nomor_peserta'] ?? '-');
                $isOdd = ($idx % 2) === 0;
                $rowPad = $paperSize === 'F4' ? 'py-2.5' : 'py-2';
                $jkRaw = strtoupper(trim((string)($s['jenis_kelamin'] ?? '')));
                $jkShort = $jkRaw === 'P' ? 'P' : ($jkRaw === 'L' ? 'L' : '-');
              ?>
                <tr class="break-inside-avoid">
                  <td class="border border-black px-2 <?= $rowPad ?> text-center tabular-nums"><?= $idx + 1 ?></td>
                  <td class="border border-black px-2.5 <?= $rowPad ?> font-mono text-center text-[9pt]"><?= e($np) ?></td>
                  <td class="border border-black px-2.5 <?= $rowPad ?> font-medium text-black"><?= e((string)($s['nama'] ?? '-')) ?></td>
                  <td class="border border-black px-1.5 <?= $rowPad ?> text-center"><?= e($jkShort) ?></td>
                  <td class="border border-black px-2 <?= $rowPad ?> text-center"><?= e($selectedKelasName) ?></td>
                  <td class="border border-black px-3 <?= $rowPad ?> text-slate-600 text-[9pt] <?= $isOdd ? 'text-left' : 'text-right' ?>">
                    <?= $idx + 1 ?>. ........................
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>

          <div class="grid grid-cols-2 gap-8 text-[9.5pt] text-black break-inside-avoid <?= $paperSize === 'F4' ? 'pt-9' : 'pt-7' ?>">
            <div class="text-center space-y-14">
              <div>
                <div>Mengetahui,</div>
                <div class="font-bold">Proktor CBT</div>
              </div>
              <div class="space-y-0.5">
                <div class="font-bold underline underline-offset-4"><?= e($proktorName !== '' ? $proktorName : '........................................') ?></div>
                <div class="text-[9pt] text-slate-700 font-mono">NIP. <?= e($proktorNip !== '' ? $proktorNip : '................................') ?></div>
              </div>
            </div>
            <div class="text-center space-y-14">
              <div>
                <div><?= e($schoolCity !== '' ? $schoolCity . ', ............................' : '............................') ?></div>
                <div class="font-bold">Pengawas Ruang</div>
              </div>
              <div class="space-y-0.5">
                <div class="font-bold underline underline-offset-4"><?= e($pengawasName !== '' ? $pengawasName : '........................................') ?></div>
                <div class="text-[9pt] text-slate-700 font-mono">NIP. <?= e($pengawasNip !== '' ? $pengawasNip : '................................') ?></div>
              </div>
            </div>
          </div>
        </article>
      </div>
    <?php endif; ?>
  <?php else: ?>
    <div class="overflow-x-auto pb-2 print:overflow-visible print:pb-0">
      <div class="no-print print:hidden flex items-center justify-between max-w-full mx-auto mb-2 px-1 text-[11px] text-slate-500">
        <span>
          Pratinjau Berita Acara · Format <strong class="text-slate-700"><?= e($paperSize) ?></strong> (<?= $paperSize === 'F4' ? '215 × 330 mm' : '210 × 297 mm' ?>)
        </span>
        <span class="font-mono text-slate-600">
          Kelas <?= e($selectedKelasName) ?> · <?= count($siswaList) ?> peserta
        </span>
      </div>
      <article
        style="font-family: Arial, Helvetica, sans-serif; padding-top: 12mm; padding-bottom: 12mm; padding-left: 14mm; padding-right: 14mm;"
        class="cbt2-print-sheet shrink-0 box-border mx-auto bg-white border border-slate-300 rounded-xl shadow-sm text-[10pt] leading-[1.55] text-black print:rounded-none print:border-0 print:!p-0 print:shadow-none print:w-full print:min-w-0 print:max-w-none print:min-h-0 flex flex-col cbt2-fade-up cbt2-stagger-2 <?= e($sheetSizeClass) ?> <?= $paperSize === 'F4' ? 'space-y-4' : 'space-y-3' ?>"
      >
        <?= $renderStsKop(
            'Tahun Pelajaran ' . $academicYear . ' · Semester ' . $activeSmtName,
            false,
            'Berita Acara Pelaksanaan Ujian Berbasis Komputer (CBT)'
        ) ?>

        <p class="text-justify">
          Pada hari ini <strong class="inline-block min-w-[26mm] border-b border-dotted border-slate-700">&nbsp;</strong>
          tanggal <strong class="inline-block min-w-[12mm] border-b border-dotted border-slate-700">&nbsp;</strong>
          bulan <strong class="inline-block min-w-[26mm] border-b border-dotted border-slate-700">&nbsp;</strong>
          tahun <strong class="inline-block min-w-[16mm] border-b border-dotted border-slate-700">&nbsp;</strong>,
          telah diselenggarakan Ujian Berbasis Komputer (CBT) di <strong><?= e($schoolName) ?></strong> dengan rincian pelaksanaan sebagai berikut:
        </p>

        <table class="w-full text-[10pt]">
          <tbody>
            <tr>
              <td class="py-1.5 w-[56mm] text-slate-800">Kelas / Rombel</td>
              <td class="py-1.5 w-[4mm] text-center">:</td>
              <td class="py-1.5 font-bold text-black"><?= e($selectedKelasName) ?></td>
            </tr>
            <tr>
              <td class="py-1.5 text-slate-800">Tahun Pelajaran / Semester</td>
              <td class="py-1.5 text-center">:</td>
              <td class="py-1.5 font-bold text-black"><?= e($academicYear) ?> / <?= e($activeSmtName) ?></td>
            </tr>
            <tr>
              <td class="py-1.5 text-slate-800">Mata Pelajaran</td>
              <td class="py-1.5 text-center">:</td>
              <td class="py-1.5"><span class="inline-block w-full border-b border-dotted border-slate-600">&nbsp;</span></td>
            </tr>
            <tr>
              <td class="py-1.5 text-slate-800">Ruang / Sesi Ujian</td>
              <td class="py-1.5 text-center">:</td>
              <td class="py-1.5"><span class="inline-block w-full border-b border-dotted border-slate-600">&nbsp;</span></td>
            </tr>
            <tr>
              <td class="py-1.5 text-slate-800">Waktu Pelaksanaan</td>
              <td class="py-1.5 text-center">:</td>
              <td class="py-1.5">
                Pukul <span class="inline-block w-[18mm] border-b border-dotted border-slate-600">&nbsp;</span> s.d.
                <span class="inline-block w-[18mm] border-b border-dotted border-slate-600">&nbsp;</span> WIB
              </td>
            </tr>
            <tr>
              <td class="py-1.5 text-slate-800">Jumlah Peserta Terdaftar</td>
              <td class="py-1.5 text-center">:</td>
              <td class="py-1.5 font-bold tabular-nums"><?= count($siswaList) ?> orang</td>
            </tr>
            <tr>
              <td class="py-1.5 text-slate-800">Jumlah Peserta Hadir</td>
              <td class="py-1.5 text-center">:</td>
              <td class="py-1.5"><span class="inline-block w-[20mm] border-b border-dotted border-slate-600">&nbsp;</span> orang</td>
            </tr>
            <tr>
              <td class="py-1.5 text-slate-800">Jumlah Peserta Tidak Hadir</td>
              <td class="py-1.5 text-center">:</td>
              <td class="py-1.5"><span class="inline-block w-[20mm] border-b border-dotted border-slate-600">&nbsp;</span> orang</td>
            </tr>
            <tr>
              <td class="py-1.5 text-slate-800 align-top">Nomor Peserta Tidak Hadir</td>
              <td class="py-1.5 text-center align-top">:</td>
              <td class="py-1.5">
                <div class="space-y-2 pt-1">
                  <div class="border-b border-dotted border-slate-600 h-4"></div>
                  <div class="border-b border-dotted border-slate-600 h-4"></div>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <div class="space-y-1.5 pt-1">
          <div class="font-bold text-black">Catatan selama pelaksanaan ujian:</div>
          <div class="border border-black rounded-sm p-3 flex flex-col justify-between <?= $paperSize === 'F4' ? 'min-h-[38mm]' : 'min-h-[26mm]' ?>">
            <div class="border-b border-dotted border-slate-400 h-5"></div>
            <div class="border-b border-dotted border-slate-400 h-5"></div>
            <div class="border-b border-dotted border-slate-400 h-5"></div>
            <?php if ($paperSize === 'F4'): ?>
              <div class="border-b border-dotted border-slate-400 h-5"></div>
            <?php endif; ?>
          </div>
        </div>

        <p class="text-justify pt-1">
          Demikian berita acara ini dibuat dengan sesungguhnya untuk dapat dipergunakan sebagaimana mestinya.
        </p>

        <div class="text-[10pt] text-black break-inside-avoid <?= $isF4 ? 'pt-6 space-y-6' : 'pt-4 space-y-4' ?>">
          <div class="grid grid-cols-2 gap-8">
            <div class="text-center <?= $isF4 ? 'space-y-14' : 'space-y-11' ?>">
              <div>
                <div>&nbsp;</div>
                <div class="font-bold">Proktor CBT</div>
              </div>
              <div class="space-y-0.5">
                <div class="font-bold underline underline-offset-4"><?= e($proktorName !== '' ? $proktorName : '........................................') ?></div>
                <div class="text-[9pt] text-slate-700 font-mono">NIP. <?= e($proktorNip !== '' ? $proktorNip : '................................') ?></div>
              </div>
            </div>
            <div class="text-center <?= $isF4 ? 'space-y-14' : 'space-y-11' ?>">
              <div>
                <div><?= e($schoolCity !== '' ? $schoolCity . ', ............................' : '............................') ?></div>
                <div class="font-bold">Pengawas Ruang</div>
              </div>
              <div class="space-y-0.5">
                <div class="font-bold underline underline-offset-4"><?= e($pengawasName !== '' ? $pengawasName : '........................................') ?></div>
                <div class="text-[9pt] text-slate-700 font-mono">NIP. <?= e($pengawasNip !== '' ? $pengawasNip : '................................') ?></div>
              </div>
            </div>
          </div>

          <div class="flex justify-center">
            <div class="relative text-center min-w-[68mm] flex flex-col items-center">
              <div>
                <div>Mengetahui,</div>
                <div class="font-bold">Kepala Sekolah</div>
              </div>
              <div class="relative w-full flex items-center justify-center <?= $isF4 ? 'h-[16mm]' : 'h-[13mm]' ?>">
                <?php if ($principalSignatureUrl !== ''): ?>
                  <img src="<?= e($principalSignatureUrl) ?>" alt="Tanda Tangan Kepala Sekolah" class="pointer-events-none select-none relative <?= $isStampFront ? 'z-0' : 'z-20' ?> object-contain mix-blend-multiply" style="max-height: <?= e((string)$sigSize) ?>mm; max-width: <?= e((string)round($sigSize * 2.375, 1)) ?>mm; transform: translate(<?= e((string)$sigOffX) ?>mm, <?= e((string)$sigOffY) ?>mm);" referrerpolicy="no-referrer">
                <?php endif; ?>
                <?php if ($schoolStampUrl !== ''): ?>
                  <img src="<?= e($schoolStampUrl) ?>" alt="Stempel Sekolah" class="pointer-events-none select-none absolute <?= $isStampFront ? 'z-20 mix-blend-normal' : 'z-0 mix-blend-multiply' ?> object-contain" style="left: calc(2mm + <?= e((string)$stampOffX) ?>mm); top: calc(50% + <?= e((string)$stampOffY) ?>mm); transform: translateY(-50%); width: <?= e((string)$stampSize) ?>mm; height: <?= e((string)$stampSize) ?>mm; opacity: <?= e((string)$stampOpacity) ?>;" referrerpolicy="no-referrer">
                <?php endif; ?>
              </div>
              <div class="space-y-0.5 relative <?= $isStampFront ? 'z-0' : 'z-20' ?>">
                <div class="font-bold underline underline-offset-4"><?= e($principalName !== '' ? $principalName : '........................................') ?></div>
                <div class="text-[9pt] text-slate-700 font-mono">NIP. <?= e($principalNip !== '' ? $principalNip : '................................') ?></div>
              </div>
            </div>
          </div>
        </div>
      </article>
    </div>
  <?php endif; ?>
</div>
