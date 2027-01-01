<?php
declare(strict_types=1);

/**
 * Modul: Dashboard Ujian CBT 2 (Sinkron 1:1 dengan DashboardView.tsx)
 * File: views/cbt2/dashboard.php
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$cbt2IsClassAccount) {
    $dashAct = (string)($_POST['cbt2_action'] ?? '');
    if ($dashAct === 'regen_token' && $cbt2IsStaff) {
        $tok = is_array($cbt2Db['cbt_token'] ?? null) ? $cbt2Db['cbt_token'] : ['id_token' => 1, 'auto' => 0, 'jarak' => 15];
        $tok['token'] = cbt2GenerateToken(6);
        $tok['updated'] = date('Y-m-d H:i:s');
        $tok['updated_ms'] = (int)round(microtime(true) * 1000);
        $cbt2Db['cbt_token'] = $tok;
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Token ujian baru berhasil dibuat: ' . $tok['token'];
    } elseif ($dashAct === 'save_siswa_foto' && $cbt2IsStudent) {
        $rawFoto = trim((string)($_POST['foto'] ?? ''));
        $isSafeFoto = ($rawFoto === '')
            || (strpos($rawFoto, '/') === 0)
            || (bool)preg_match('#^https?://#i', $rawFoto)
            || (bool)preg_match('#^data:image/(png|jpeg|jpg|webp|gif);base64,#i', $rawFoto);
        $targetSiswaId = (int)($cbt2CurrentSiswa['id_siswa'] ?? 0);
        if ($isSafeFoto && $targetSiswaId > 0 && strlen($rawFoto) <= 2800000) {
            if (is_array($cbt2Db['master_siswa'] ?? null)) {
                foreach ($cbt2Db['master_siswa'] as &$msRow) {
                    if ((int)($msRow['id_siswa'] ?? 0) === $targetSiswaId) {
                        $msRow['foto'] = $rawFoto;
                        break;
                    }
                }
                unset($msRow);
            }
            $cbt2CurrentSiswa['foto'] = $rawFoto;
            $curUid = (string)($user['id'] ?? ($user['id_user'] ?? ''));
            if ($curUid !== '' && is_array($cbt2Db['users_profile'] ?? null)) {
                foreach ($cbt2Db['users_profile'] as &$upRow) {
                    if ((string)($upRow['id_user'] ?? '') === $curUid) {
                        $upRow['foto'] = $rawFoto;
                        break;
                    }
                }
                unset($upRow);
            }
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = $rawFoto !== ''
                ? 'Foto profil siswa dari Google Drive berhasil disimpan.'
                : 'Foto profil siswa dikembalikan ke default.';
        } else {
            $cbt2FlashType = 'error';
            $cbt2FlashMsg = 'URL foto profil tidak valid.';
        }
    }
}

$today = date('Y-m-d');
$nowHour = (int)date('G');
$greetingText = $nowHour < 11 ? 'Selamat Pagi' : ($nowHour < 15 ? 'Selamat Siang' : ($nowHour < 18 ? 'Selamat Sore' : 'Selamat Malam'));

$barColors = [
    'from-sky-400 via-cyan-400 to-teal-400',
    'from-teal-400 via-emerald-400 to-cyan-400',
    'from-indigo-400 via-sky-400 to-cyan-400',
    'from-cyan-400 via-sky-400 to-indigo-400',
    'from-emerald-400 via-teal-400 to-sky-400',
    'from-blue-400 via-indigo-400 to-teal-400',
];

$masterKelasList = array_values($cbt2Db['master_kelas'] ?? []);
$kelasSiswaList = array_values($cbt2Db['kelas_siswa'] ?? []);
$allJadwal = array_values($cbt2Db['cbt_jadwal'] ?? []);
$activeJadwal = array_values(array_filter($allJadwal, static fn(array $j): bool => (int)($j['status'] ?? 0) === 1));
$tokenInfo = is_array($cbt2Db['cbt_token'] ?? null) ? $cbt2Db['cbt_token'] : [];

$jadwalPhase = static function (array $j, string $todayIso): string {
    if ((int)($j['status'] ?? 0) !== 1) {
        return 'nonaktif';
    }
    $mulai = substr((string)($j['tgl_mulai'] ?? ''), 0, 10);
    $selesai = substr((string)($j['tgl_selesai'] ?? ''), 0, 10);
    if ($mulai !== '' && $todayIso < $mulai) {
        return 'akan_datang';
    }
    if ($selesai !== '' && $todayIso > $selesai) {
        return 'berakhir';
    }
    return 'berlangsung';
};

// Replicate getMatchingBankClasses() from src/cbt2/lib/jadwalSync.ts
$matchBankClasses = static function (?array $bank) use ($cbt2KelasMap, $masterKelasList): array {
    if (!is_array($bank)) {
        return [];
    }
    $explicitIds = cbt2ExtractBankKelasIds($bank);
    $explicit = [];
    foreach ($explicitIds as $kid) {
        if (isset($cbt2KelasMap[$kid])) {
            $explicit[] = $cbt2KelasMap[$kid];
        }
    }
    if (count($explicit) > 0) {
        return $explicit;
    }
    $bankLvl = cbt2ParseLevelKey((string)($bank['bank_level'] ?? ''));
    if ($bankLvl !== '') {
        $byLevel = [];
        foreach ($masterKelasList as $mk) {
            if (cbt2ParseLevelKey((string)($mk['level_id'] ?? ($mk['nama_kelas'] ?? ''))) === $bankLvl) {
                $byLevel[] = $mk;
            }
        }
        if (count($byLevel) > 0) {
            return $byLevel;
        }
    }
    return $masterKelasList;
};

// Helper to get unique student IDs inside a class (matching jumlah_siswa -> kelas_siswa fallback)
$getClassStudentIds = static function (array $kelasRow) use ($kelasSiswaList): array {
    $kid = (int)($kelasRow['id_kelas'] ?? 0);
    $rawIds = [];
    if (is_array($kelasRow['jumlah_siswa'] ?? null) && count($kelasRow['jumlah_siswa']) > 0) {
        foreach ($kelasRow['jumlah_siswa'] as $sid) {
            $sidInt = (int)$sid;
            if ($sidInt > 0) {
                $rawIds[] = $sidInt;
            }
        }
    } else {
        foreach ($kelasSiswaList as $ks) {
            if ((int)($ks['id_kelas'] ?? 0) === $kid) {
                $sidInt = (int)($ks['id_siswa'] ?? 0);
                if ($sidInt > 0) {
                    $rawIds[] = $sidInt;
                }
            }
        }
    }
    return array_values(array_unique($rawIds));
};

$totalBank = count($cbt2Db['cbt_bank_soal'] ?? []);
$totalSoal = count($cbt2Db['cbt_soal'] ?? []);
$totalPeserta = count($cbt2Db['master_siswa'] ?? []);
$totalRuang = count($cbt2Db['cbt_ruang'] ?? []);
$totalKelas = count($masterKelasList);
$totalGuru = count($cbt2Db['master_guru'] ?? []);
$totalSesi = count($cbt2Db['cbt_sesi'] ?? []);

$dashProfileById = cbt2IndexBy($cbt2Db['users_profile'] ?? [], 'id_user');
?>

<style>
@keyframes cbtxCanvasDrift {
  0% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
  100% { background-position: 0% 50%; }
}
@keyframes cbtxIconHero {
  0%, 100% { transform: translate3d(0, 0, 0) rotate(0deg); }
  25% { transform: translate3d(0, -4px, 0) rotate(-3deg); }
  75% { transform: translate3d(0, 3px, 0) rotate(3deg); }
}
@keyframes cbtxIconBobA {
  0%, 100% { transform: translate3d(0, 0, 0); }
  50% { transform: translate3d(0, -3.5px, 0) rotate(-4deg); }
}
@keyframes cbtxIconBobB {
  0%, 100% { transform: translate3d(0, 0, 0) rotate(0deg); }
  50% { transform: translate3d(0, -3px, 0) rotate(5deg); }
}
@keyframes cbtxIconBobC {
  0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
  50% { transform: translate3d(0, -3.5px, 0) scale(1.07); }
}
@keyframes cbtxTitleFlow {
  0% { background-position: 0% 50%; }
  100% { background-position: 200% 50%; }
}
@keyframes cbtxScanLine {
  0% { transform: translate3d(-120%, 0, 0); }
  100% { transform: translate3d(340%, 0, 0); }
}
@keyframes cbtxOrbFloat {
  0% { transform: translate3d(-12px, 0, 0) scale(0.96); opacity: 0.42; }
  50% { transform: translate3d(20px, -8px, 0) scale(1.08); opacity: 0.72; }
  100% { transform: translate3d(-12px, 0, 0) scale(0.96); opacity: 0.42; }
}
@keyframes cbtxHaloBreath {
  0%, 100% { transform: scale(0.94); opacity: 0.35; }
  50% { transform: scale(1.06); opacity: 0.65; }
}
@keyframes cbtxBarShimmer {
  0% { transform: translate3d(-100%, 0, 0); }
  100% { transform: translate3d(220%, 0, 0); }
}
.cbtx-canvas {
  background-image: linear-gradient(135deg, #f0f9ff 0%, #edfcf7 34%, #f2f4ff 68%, #f4fbff 100%);
  background-size: 220% 220%;
  animation: cbtxCanvasDrift 18s ease-in-out infinite;
}
.cbtx-hero-bg {
  background-image: linear-gradient(125deg, #d7f0ff 0%, #cbf5eb 34%, #e2e8ff 68%, #d9f6ff 100%);
  background-size: 240% 240%;
  animation: cbtxCanvasDrift 13s ease-in-out infinite;
}
.cbtx-panel-head {
  background-image: linear-gradient(120deg, #e5f5ff 0%, #dcf7f0 40%, #ebeefe 78%, #e2f6ff 100%);
  background-size: 240% 240%;
  animation: cbtxCanvasDrift 14s ease-in-out infinite;
}
.cbtx-hero-title {
  background-image: linear-gradient(90deg, #0c4a6e 0%, #0f766e 36%, #3730a3 70%, #0c4a6e 100%);
  background-size: 220% 220%;
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
  display: inline-block;
  animation: cbtxTitleFlow 6.5s linear infinite;
}
.cbtx-sub-flow {
  background-image: linear-gradient(90deg, #0369a1 0%, #0d9488 45%, #4f46e5 85%, #0369a1 100%);
  background-size: 220% 220%;
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
  display: inline-block;
  animation: cbtxTitleFlow 8s linear infinite;
}
.cbtx-panel-title {
  background-image: linear-gradient(90deg, #0f172a 0%, #0369a1 45%, #0f766e 80%, #0f172a 100%);
  background-size: 220% 220%;
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
  display: inline-block;
  animation: cbtxTitleFlow 7.5s linear infinite;
}
.cbtx-orb-a { animation: cbtxOrbFloat 9s ease-in-out infinite; }
.cbtx-orb-b { animation: cbtxOrbFloat 11.5s ease-in-out infinite reverse; }
.cbtx-halo { animation: cbtxHaloBreath 4.5s ease-in-out infinite; }
.cbtx-scan { animation: cbtxScanLine 4.6s ease-in-out infinite; }
.cbtx-icon-hero { animation: cbtxIconHero 4.8s ease-in-out infinite; }
.cbtx-icon-bob-1 { animation: cbtxIconBobA 3.4s ease-in-out infinite; }
.cbtx-icon-bob-2 { animation: cbtxIconBobB 3.9s ease-in-out infinite; }
.cbtx-icon-bob-3 { animation: cbtxIconBobC 3.6s ease-in-out infinite; }
.cbtx-accent-strip {
  background-size: 200% 100%;
  animation: cbtxTitleFlow 5.5s linear infinite;
}
.cbtx-bar-shimmer::after {
  content: "";
  position: absolute;
  inset: 0;
  width: 45%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.55), transparent);
  animation: cbtxBarShimmer 2.8s ease-in-out infinite;
  pointer-events: none;
}
.cbtx-card {
  position: relative;
  overflow: hidden;
  transition: transform 220ms cubic-bezier(0.16, 1, 0.3, 1), box-shadow 240ms ease, border-color 220ms ease;
}
.cbtx-card::after {
  content: "";
  position: absolute;
  inset: 0;
  width: 55%;
  background: linear-gradient(105deg, transparent 20%, rgba(255, 255, 255, 0.65) 50%, transparent 80%);
  transform: translate3d(-140%, 0, 0) skewX(-18deg);
  transition: transform 520ms cubic-bezier(0.16, 1, 0.3, 1);
  pointer-events: none;
}
.cbtx-card:hover,
.cbtx-card:focus-visible {
  transform: translate3d(0, -4px, 0);
}
.cbtx-card:hover::after,
.cbtx-card:focus-visible::after {
  transform: translate3d(260%, 0, 0) skewX(-18deg);
}
.cbtx-card-icon {
  transition: transform 250ms cubic-bezier(0.16, 1, 0.3, 1);
}
.cbtx-card:hover .cbtx-card-icon,
.cbtx-card:focus-visible .cbtx-card-icon {
  transform: scale(1.1) rotate(-5deg);
}
.cbtx-card:hover .cbtx-hover-text,
.cbtx-card:focus-visible .cbtx-hover-text {
  background-image: linear-gradient(90deg, #0284c7, #0d9488, #4f46e5, #0284c7);
  background-size: 220% 220%;
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
  animation: cbtxTitleFlow 2.8s linear infinite;
}
@media (prefers-reduced-motion: reduce) {
  .cbtx-canvas,
  .cbtx-hero-bg,
  .cbtx-panel-head,
  .cbtx-hero-title,
  .cbtx-sub-flow,
  .cbtx-panel-title,
  .cbtx-orb-a,
  .cbtx-orb-b,
  .cbtx-halo,
  .cbtx-scan,
  .cbtx-icon-hero,
  .cbtx-icon-bob-1,
  .cbtx-icon-bob-2,
  .cbtx-icon-bob-3,
  .cbtx-accent-strip,
  .cbtx-bar-shimmer::after,
  .cbtx-card:hover .cbtx-hover-text,
  .cbtx-card:focus-visible .cbtx-hover-text {
    animation: none !important;
  }
  .cbtx-card,
  .cbtx-card::after,
  .cbtx-card-icon {
    transition: none !important;
  }
  .cbtx-card:hover,
  .cbtx-card:focus-visible,
  .cbtx-card:hover .cbtx-card-icon {
    transform: none !important;
  }
  .cbtx-hero-title,
  .cbtx-sub-flow,
  .cbtx-panel-title {
    color: #0c4a6e !important;
    background: none !important;
    -webkit-background-clip: border-box !important;
    background-clip: border-box !important;
  }
}
</style>

<?php if ($cbt2IsStudent || $cbt2IsClassAccount): ?>
  <?php
  $siswa = $cbt2CurrentSiswa;
  $siswaIdInt = (int)($siswa['id_siswa'] ?? 0);

  // Active student schedules matching student's class (sync with getActiveStudentJadwal)
  $myJadwal = array_values(array_filter($activeJadwal, static function (array $j) use ($cbt2BankMap, $cbt2CurrentKelasId, $cbt2IsClassAccount, $matchBankClasses): bool {
      $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? null;
      if (!is_array($bank)) {
          return false;
      }
      if ($cbt2IsClassAccount && $cbt2CurrentKelasId === '') {
          return true;
      }
      if ($cbt2CurrentKelasId === '') {
          return true;
      }
      $targetClasses = $matchBankClasses($bank);
      if (count($targetClasses) === 0) {
          return true;
      }
      foreach ($targetClasses as $tc) {
          if ((string)($tc['id_kelas'] ?? '') === $cbt2CurrentKelasId) {
              return true;
          }
      }
      return false;
  }));

  $validJadwalMap = cbt2IndexBy($allJadwal, 'id_jadwal');
  $durasiByJadwal = [];
  $myFinishedCount = 0;
  $myRunningCount = 0;
  foreach (($cbt2Db['cbt_durasi_siswa'] ?? []) as $d) {
      if ((int)($d['id_siswa'] ?? 0) === $siswaIdInt && isset($validJadwalMap[(string)($d['id_jadwal'] ?? '')])) {
          $durasiByJadwal[(int)($d['id_jadwal'] ?? 0)] = $d;
          if ((int)($d['status'] ?? 0) === 2) {
              $myFinishedCount++;
          } elseif ((int)($d['status'] ?? 0) === 1) {
              $myRunningCount++;
          }
      }
  }

  $myNilaiList = array_values(array_filter(
      $cbt2Db['cbt_nilai'] ?? [],
      static fn(array $n): bool => (int)($n['id_siswa'] ?? 0) === $siswaIdInt && isset($validJadwalMap[(string)($n['id_jadwal'] ?? '')])
  ));
  $myAvgNilai = null;
  if (count($myNilaiList) > 0) {
      $sumNilai = 0.0;
      foreach ($myNilaiList as $nItem) {
          $sumNilai += (float)($nItem['pg_nilai'] ?? 0)
              + (float)($nItem['kompleks_nilai'] ?? 0)
              + (float)($nItem['jodohkan_nilai'] ?? 0)
              + (float)($nItem['isian_nilai'] ?? 0)
              + (float)($nItem['essai_nilai'] ?? 0);
      }
      $myAvgNilai = number_format($sumNilai / count($myNilaiList), 1);
  }

  $nomorPesertaStr = '-';
  foreach (($cbt2Db['cbt_nomor_peserta'] ?? []) as $np) {
      if ((int)($np['id_siswa'] ?? 0) === $siswaIdInt) {
          $nomorPesertaStr = (string)($np['nomor_peserta'] ?? '-');
          break;
      }
  }
  $ruangSesiText = '';
  $studentRuangId = 0;
  $studentSesiId = 0;
  foreach (($cbt2Db['cbt_sesi_siswa'] ?? []) as $ss) {
      if ((int)($ss['siswa_id'] ?? $ss['id_siswa'] ?? 0) === $siswaIdInt) {
          $studentRuangId = (int)($ss['ruang_id'] ?? $ss['id_ruang'] ?? 0);
          $studentSesiId = (int)($ss['sesi_id'] ?? $ss['id_sesi'] ?? 0);
          $rObj = $cbt2RuangMap[(string)$studentRuangId] ?? null;
          $sObj = $cbt2SesiMap[(string)$studentSesiId] ?? null;
          if ($rObj !== null) {
              $ruangSesiText = (string)($rObj['nama_ruang'] ?? '-') . ' (' . (string)($sObj['nama_sesi'] ?? '-') . ')';
          }
          break;
      }
  }

  $materiCount = count(array_filter($cbt2Db['kelas_materi'] ?? [], static fn(array $m): bool => (int)($m['jenis'] ?? 1) === 1));
  $tugasCount = count(array_filter($cbt2Db['kelas_materi'] ?? [], static fn(array $m): bool => (int)($m['jenis'] ?? 1) === 2));

  $siswaMenu = [
      [
          'title' => 'Ujian CBT',
          'subtitle' => $cbt2IsClassAccount ? 'Terkunci (Akun Kelas)' : count($myJadwal) . ' ujian aktif',
          'href' => 'index.php?menu=ujian-cbt-2-siswa-cbt',
          'icon' => $cbt2IsClassAccount ? 'lock' : 'graduation-cap',
          'gradient' => $cbt2IsClassAccount ? 'from-rose-500 to-amber-500' : 'from-teal-500 to-cyan-500',
          'soft' => $cbt2IsClassAccount ? 'from-rose-50/90 to-amber-50/80 border-rose-200/80 hover:border-rose-400' : 'from-teal-50/90 to-cyan-50/80 border-teal-200/80 hover:border-teal-400',
          'bob' => 'cbtx-icon-bob-1',
      ],
      [
          'title' => 'Materi Belajar',
          'subtitle' => $materiCount . ' materi',
          'href' => 'index.php?menu=ujian-cbt-2-siswa-materi',
          'icon' => 'book-open',
          'gradient' => 'from-sky-500 to-indigo-500',
          'soft' => 'from-sky-50/90 to-indigo-50/80 border-sky-200/80 hover:border-sky-400',
          'bob' => 'cbtx-icon-bob-2',
      ],
      [
          'title' => 'Tugas',
          'subtitle' => $tugasCount . ' tugas',
          'href' => 'index.php?menu=ujian-cbt-2-siswa-tugas',
          'icon' => 'clipboard-list',
          'gradient' => 'from-indigo-500 to-violet-500',
          'soft' => 'from-indigo-50/90 to-violet-50/80 border-indigo-200/80 hover:border-indigo-400',
          'bob' => 'cbtx-icon-bob-3',
      ],
      [
          'title' => 'Nilai & Hasil',
          'subtitle' => $cbt2IsClassAccount ? 'Butuh Akun Siswa' : ($myAvgNilai !== null ? 'Rata-rata ' . $myAvgNilai : 'Lihat skor'),
          'href' => 'index.php?menu=ujian-cbt-2-siswa-nilai',
          'icon' => $cbt2IsClassAccount ? 'lock' : 'trophy',
          'gradient' => $cbt2IsClassAccount ? 'from-rose-500 to-orange-500' : 'from-amber-500 to-orange-500',
          'soft' => $cbt2IsClassAccount ? 'from-rose-50/90 to-orange-50/80 border-rose-200/80 hover:border-rose-400' : 'from-amber-50/90 to-sky-50/70 border-amber-200/80 hover:border-amber-400',
          'bob' => 'cbtx-icon-bob-1',
      ],
      [
          'title' => 'Kehadiran',
          'subtitle' => 'Rekap presensi',
          'href' => 'index.php?menu=ujian-cbt-2-siswa-absensi',
          'icon' => 'user-check',
          'gradient' => 'from-cyan-500 to-sky-500',
          'soft' => 'from-cyan-50/90 to-sky-50/80 border-cyan-200/80 hover:border-cyan-400',
          'bob' => 'cbtx-icon-bob-2',
      ],
      [
          'title' => 'Catatan Guru',
          'subtitle' => 'Pesan & arahan',
          'href' => 'index.php?menu=ujian-cbt-2-siswa-catatan',
          'icon' => 'message-square',
          'gradient' => 'from-emerald-500 to-teal-500',
          'soft' => 'from-emerald-50/90 to-teal-50/80 border-emerald-200/80 hover:border-emerald-400',
          'bob' => 'cbtx-icon-bob-3',
      ],
  ];

  $studentDisplayName = $cbt2IsClassAccount
      ? (trim((string)($user['name'] ?? '')) ?: 'Akun Kelas')
      : (trim((string)($siswa['nama'] ?? '')) ?: trim((string)($user['name'] ?? 'Peserta Didik')));
  $studentWords = preg_split('/\s+/', $studentDisplayName) ?: ['S'];
  $studentInitials = count($studentWords) > 1
      ? strtoupper(substr($studentWords[0], 0, 1) . substr($studentWords[1], 0, 1))
      : strtoupper(substr($studentWords[0], 0, 2));

  $cbt2DashDriveFolderId = '1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf';
  $fotoProfilL = trim((string)($cbt2Db['cbt_kop_kartu']['foto_profil_l'] ?? ''));
  $fotoProfilP = trim((string)($cbt2Db['cbt_kop_kartu']['foto_profil_p'] ?? ''));
  $defaultAvatarL = '/cbt2/img/siswa-profil-l.jpg';
  $defaultAvatarP = '/cbt2/img/siswa-profil-p.jpg';
  $studentJk = strtoupper(trim((string)($siswa['jenis_kelamin'] ?? 'L')));

  $rawStudentPhoto = trim((string)($siswa['foto'] ?? ''));
  $lowerRawPhoto = strtolower($rawStudentPhoto);
  $isLegacyPlaceholder = $rawStudentPhoto === ''
      || substr($lowerRawPhoto, -10) === '/siswa.png'
      || substr($lowerRawPhoto, -12) === '/siswa-l.png'
      || substr($lowerRawPhoto, -12) === '/siswa-p.png'
      || substr($lowerRawPhoto, -9) === '/user.jpg';

  if (!$isLegacyPlaceholder) {
      $resolvedStudentPhoto = $rawStudentPhoto;
  } elseif ($studentJk === 'P') {
      $resolvedStudentPhoto = $fotoProfilP !== '' ? $fotoProfilP : $defaultAvatarP;
  } else {
      $resolvedStudentPhoto = $fotoProfilL !== '' ? $fotoProfilL : $defaultAvatarL;
  }
  $canShowPhoto = $resolvedStudentPhoto !== '' && (
      strpos($resolvedStudentPhoto, 'http://') === 0
      || strpos($resolvedStudentPhoto, 'https://') === 0
      || strpos($resolvedStudentPhoto, 'data:') === 0
      || strpos($resolvedStudentPhoto, 'api.php') === 0
      || strpos($resolvedStudentPhoto, '/api/') === 0
      || is_file(dirname(__DIR__, 2) . '/' . ltrim($resolvedStudentPhoto, '/'))
      || is_file(dirname(__DIR__, 2) . '/public/' . ltrim($resolvedStudentPhoto, '/'))
  );

  $visiblePostsSiswa = array_values(array_filter($cbt2Db['post'] ?? [], static function (array $p): bool {
      $k = strtolower(trim((string)($p['kepada'] ?? '')));
      return $k === '' || $k === 'all' || $k === 'semua' || strpos($k, 'siswa') !== false || strpos($k, 'peserta') !== false;
  }));
  usort($visiblePostsSiswa, static fn(array $a, array $b): int => strcmp((string)($b['tanggal'] ?? ''), (string)($a['tanggal'] ?? '')));
  $visiblePostsSiswa = array_slice($visiblePostsSiswa, 0, 4);
  ?>
  <div class="relative overflow-hidden rounded-3xl border border-sky-200/70 cbtx-canvas p-3 sm:p-4 lg:p-5 space-y-3.5 shadow-[0_14px_38px_-24px_rgba(14,116,144,0.28)]">
    <!-- Ambient drifting cool orbs -->
    <span aria-hidden="true" class="pointer-events-none absolute -top-20 -left-16 w-64 h-64 rounded-full bg-sky-200/45 blur-3xl cbtx-orb-a"></span>
    <span aria-hidden="true" class="pointer-events-none absolute top-1/3 -right-20 w-72 h-72 rounded-full bg-teal-200/40 blur-3xl cbtx-orb-b"></span>
    <span aria-hidden="true" class="pointer-events-none absolute -bottom-24 left-1/3 w-80 h-80 rounded-full bg-indigo-200/35 blur-3xl cbtx-halo"></span>

    <!-- Calm Breeze Student Hero -->
    <section class="relative overflow-hidden rounded-2xl cbtx-hero-bg border border-sky-200/90 px-4 py-4 sm:px-5 sm:py-5 shadow-[0_10px_30px_-18px_rgba(2,132,199,0.32)]">
      <div class="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-400 via-teal-400 to-indigo-400"></div>
      <span aria-hidden="true" class="pointer-events-none absolute -top-12 -right-12 w-48 h-48 rounded-full bg-white/50 blur-2xl cbtx-orb-a"></span>
      <span aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/4 w-56 h-56 rounded-full bg-teal-200/40 blur-2xl cbtx-orb-b"></span>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/45 to-transparent cbtx-scan"></div>

      <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
          <div class="relative shrink-0 group cbtx-icon-hero">
            <div
              <?php if (!$cbt2IsClassAccount): ?>onclick="window.__cbt2DashOpenMediaModal && window.__cbt2DashOpenMediaModal()"<?php endif; ?>
              class="w-16 h-16 sm:w-[72px] sm:h-[72px] rounded-2xl ring-2 ring-white/90 shadow-md bg-gradient-to-br from-sky-500 to-teal-500 flex items-center justify-center font-display text-lg font-extrabold text-white overflow-hidden <?= !$cbt2IsClassAccount ? 'cursor-pointer transition-transform group-hover:scale-105' : '' ?>"
            >
              <?php if ($canShowPhoto): ?>
                <img
                  src="<?= e($resolvedStudentPhoto) ?>"
                  alt="<?= e($studentDisplayName) ?>"
                  class="w-full h-full object-cover"
                  referrerpolicy="no-referrer"
                  onerror="this.classList.add('hidden'); this.nextElementSibling && this.nextElementSibling.classList.remove('hidden');"
                >
                <span class="hidden"><?= e($studentInitials) ?></span>
              <?php else: ?>
                <span><?= e($studentInitials) ?></span>
              <?php endif; ?>
            </div>
            <?php if (!$cbt2IsClassAccount): ?>
              <button
                type="button"
                onclick="window.__cbt2DashOpenMediaModal && window.__cbt2DashOpenMediaModal()"
                title="Ganti foto profil dari Galeri Google Drive"
                aria-label="Ganti foto profil dari Galeri Google Drive"
                class="absolute -bottom-1.5 -right-1.5 w-7 h-7 rounded-lg bg-white text-sky-700 hover:bg-sky-50 ring-2 ring-sky-100 shadow-md flex items-center justify-center transition-transform hover:scale-105 cursor-pointer"
              >
                <i data-lucide="folder-open" class="w-3.5 h-3.5"></i>
              </button>
            <?php else: ?>
              <span class="absolute -bottom-1 -right-1 w-4 h-4 rounded-full bg-amber-400 ring-2 ring-white"></span>
            <?php endif; ?>
          </div>
          <div class="min-w-0">
            <div class="text-xs font-semibold flex items-center gap-1.5">
              <i data-lucide="<?= $cbt2IsClassAccount ? 'lock' : 'sparkles' ?>" class="w-3.5 h-3.5 shrink-0 <?= $cbt2IsClassAccount ? 'text-rose-600' : 'text-teal-600 cbtx-icon-bob-2' ?>"></i>
              <span class="<?= $cbt2IsClassAccount ? 'text-rose-800' : 'cbtx-sub-flow' ?>">
                <?= $cbt2IsClassAccount
                    ? 'Akses Ujian Terkunci · Login Menggunakan Akun Kelas'
                    : e($greetingText) . ', Semangat Belajar &amp; Ujian!' ?>
              </span>
            </div>
            <h1 class="font-display text-xl sm:text-2xl font-extrabold tracking-tight mt-0.5 truncate cbtx-hero-title">
              <?= e($studentDisplayName) ?>
            </h1>
            <?php if ($cbt2IsClassAccount): ?>
              <div class="text-xs text-rose-900/90 mt-1.5 leading-relaxed">
                Anda tidak dapat melanjutkan ujian dengan akun kelas. Harus keluar dan login menggunakan
                <strong class="text-rose-950">Akun Siswa</strong>.
              </div>
            <?php else: ?>
              <div class="text-xs text-slate-700 mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 tabular-nums">
                <span>NIS: <strong class="text-slate-900"><?= e((string)($siswa['nis'] ?? '-')) ?></strong></span>
                <span>Kelas: <strong class="text-slate-900"><?= e($cbt2CurrentKelasName) ?></strong></span>
                <span>No. Peserta: <strong class="font-mono text-sky-900"><?= e($nomorPesertaStr) ?></strong></span>
                <?php if ($ruangSesiText !== ''): ?>
                  <span class="text-teal-800 font-medium"><?= e($ruangSesiText) ?></span>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
          <div class="px-4 py-2.5 rounded-xl bg-white/80 backdrop-blur-md border border-sky-200/80 shadow-xs text-right">
            <div id="cbt2-live-clock-time" class="font-mono text-lg font-extrabold leading-none tabular-nums text-sky-900"><?= e(date('H:i:s')) ?></div>
            <div id="cbt2-live-clock-date" class="text-[11px] text-slate-600 mt-1"><?= e(cbt2FormatDateId($today)) ?></div>
          </div>
          <?php if ($cbt2IsClassAccount): ?>
            <a href="api.php?action=auth_logout" class="px-4 py-3 bg-gradient-to-r from-rose-600 to-orange-500 hover:from-rose-700 hover:to-orange-600 text-white text-xs font-bold rounded-xl shadow-sm inline-flex items-center gap-2 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0">
              <i data-lucide="log-out" class="w-4 h-4"></i>
              <span>Keluar &amp; Login Akun Siswa</span>
            </a>
          <?php else: ?>
            <a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="px-4 py-3 bg-gradient-to-r from-sky-600 via-teal-600 to-indigo-600 hover:from-sky-700 hover:via-teal-700 hover:to-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm inline-flex items-center gap-2 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0">
              <i data-lucide="graduation-cap" class="w-4 h-4"></i>
              <span>Mulai Ujian</span>
              <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </a>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <?php if ($cbt2IsClassAccount): ?>
      <div role="alert" class="relative rounded-2xl bg-gradient-to-r from-rose-50/95 via-amber-50/90 to-white border border-rose-200 px-4 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
        <div class="flex items-start gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs cbtx-icon-bob-1">
            <i data-lucide="shield-alert" class="w-5 h-5"></i>
          </div>
          <div class="min-w-0">
            <div class="font-display text-sm font-bold text-rose-950 flex items-center gap-1.5">
              <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-600 shrink-0"></i>
              <span>Ujian Dikunci — Tidak Bisa Melanjutkan dengan Akun Kelas</span>
            </div>
            <p class="text-xs text-slate-700 mt-0.5 leading-relaxed">
              Untuk mengerjakan atau melanjutkan ujian di Ujian CBT 2, Anda wajib keluar dari akun kelas dan login kembali menggunakan
              <strong class="text-slate-900">Akun Siswa</strong> masing-masing.
            </p>
          </div>
        </div>
        <a href="api.php?action=auth_logout" class="px-4 py-2.5 bg-gradient-to-r from-rose-600 to-orange-500 hover:from-rose-700 hover:to-orange-600 text-white text-xs font-bold rounded-xl shadow-sm inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
          <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
          <span>Keluar &amp; Login Akun Siswa</span>
        </a>
      </div>
    <?php endif; ?>

    <!-- Student Quick Stats -->
    <div class="relative grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="cbtx-card rounded-2xl bg-gradient-to-br from-white/95 via-teal-50/75 to-cyan-50/75 border border-teal-200/80 p-3.5 shadow-xs">
        <div class="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-teal-400 via-emerald-400 to-cyan-400"></div>
        <div class="flex items-center justify-between text-teal-800 text-xs font-semibold">
          <span class="cbtx-hover-text">Ujian Aktif</span>
          <span class="cbtx-card-icon w-8 h-8 rounded-xl bg-gradient-to-br from-teal-500 to-cyan-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-1">
            <i data-lucide="graduation-cap" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl font-extrabold text-slate-900 mt-2 tabular-nums"><?= count($myJadwal) ?></div>
        <div class="text-[11px] text-slate-600 mt-0.5">Tersedia untuk kelasmu</div>
      </div>

      <div class="cbtx-card rounded-2xl bg-gradient-to-br from-white/95 via-sky-50/75 to-blue-50/75 border border-sky-200/80 p-3.5 shadow-xs">
        <div class="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-400 via-cyan-400 to-indigo-400"></div>
        <div class="flex items-center justify-between text-sky-800 text-xs font-semibold">
          <span class="cbtx-hover-text">Sedang Dikerjakan</span>
          <span class="cbtx-card-icon w-8 h-8 rounded-xl bg-gradient-to-br from-sky-500 to-blue-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-2">
            <i data-lucide="activity" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl font-extrabold text-slate-900 mt-2 tabular-nums"><?= $myRunningCount ?></div>
        <div class="text-[11px] text-slate-600 mt-0.5">Lanjutkan sebelum habis</div>
      </div>

      <div class="cbtx-card rounded-2xl bg-gradient-to-br from-white/95 via-emerald-50/75 to-teal-50/75 border border-emerald-200/80 p-3.5 shadow-xs">
        <div class="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-400 via-teal-400 to-sky-400"></div>
        <div class="flex items-center justify-between text-emerald-800 text-xs font-semibold">
          <span class="cbtx-hover-text">Ujian Selesai</span>
          <span class="cbtx-card-icon w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-3">
            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl font-extrabold text-slate-900 mt-2 tabular-nums"><?= $myFinishedCount ?></div>
        <div class="text-[11px] text-slate-600 mt-0.5">Sudah dikumpulkan</div>
      </div>

      <div class="cbtx-card rounded-2xl bg-gradient-to-br from-white/95 via-indigo-50/75 to-sky-50/75 border border-indigo-200/80 p-3.5 shadow-xs">
        <div class="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-400 via-sky-400 to-teal-400"></div>
        <div class="flex items-center justify-between text-indigo-800 text-xs font-semibold">
          <span class="cbtx-hover-text">Rata-rata Nilai</span>
          <span class="cbtx-card-icon w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-sky-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-1">
            <i data-lucide="trophy" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl font-extrabold text-slate-900 mt-2 tabular-nums"><?= e($myAvgNilai ?? '-') ?></div>
        <div class="text-[11px] text-slate-600 mt-0.5">TP <?= e((string)($cbt2ActiveTp['tahun'] ?? '-')) ?> (<?= e((string)($cbt2ActiveSmt['smt'] ?? '-')) ?>)</div>
      </div>
    </div>

    <?php if (!$cbt2IsClassAccount): ?>
      <!-- Menu Utama Siswa -->
      <section class="relative overflow-hidden bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl shadow-xs">
        <div class="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex items-center justify-between gap-2">
          <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-2">
              <i data-lucide="sparkles" class="w-4 h-4"></i>
            </span>
            <h2 class="font-display text-sm sm:text-base font-bold cbtx-panel-title">Menu Utama Siswa</h2>
          </div>
          <span class="text-xs text-slate-600">Pilih layanan belajarmu</span>
        </div>
        <div class="p-3 sm:p-3.5 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
          <?php foreach ($siswaMenu as $sm): ?>
            <a href="<?= e($sm['href']) ?>" class="cbtx-card group p-3 rounded-xl bg-gradient-to-br <?= e($sm['soft']) ?> border flex flex-col items-center gap-2 shadow-xs hover:shadow-md">
              <div class="cbtx-card-icon <?= e($sm['bob']) ?> w-10 h-10 rounded-xl bg-gradient-to-br <?= e($sm['gradient']) ?> text-white flex items-center justify-center shadow-xs">
                <i data-lucide="<?= e($sm['icon']) ?>" class="w-5 h-5"></i>
              </div>
              <div class="text-center">
                <div class="cbtx-hover-text text-xs font-bold text-slate-900"><?= e($sm['title']) ?></div>
                <div class="text-[11px] text-slate-600 mt-0.5"><?= e($sm['subtitle']) ?></div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <!-- Exam Schedule & Announcements -->
    <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-3.5">
      <section class="lg:col-span-7 bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div class="cbtx-accent-strip h-1 w-full bg-gradient-to-r from-sky-400 via-teal-400 to-indigo-400"></div>
        <div class="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-3 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center shrink-0 shadow-sm cbtx-icon-bob-1">
              <i data-lucide="calendar" class="w-5 h-5"></i>
            </span>
            <div class="min-w-0">
              <h2 class="font-display text-base font-bold cbtx-panel-title">Jadwal Ujian CBT Berlangsung</h2>
              <p class="text-xs text-slate-600 mt-0.5 tabular-nums truncate">
                <?= $cbt2IsClassAccount
                    ? count($myJadwal) . ' jadwal aktif · Wajib login Akun Siswa'
                    : count($myJadwal) . ' jadwal aktif tersinkron · Kelas ' . e($cbt2CurrentKelasName) ?>
              </p>
            </div>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <a href="index.php?menu=ujian-cbt-2-dashboard" class="px-3 py-1.5 text-xs font-semibold text-teal-800 bg-white/90 hover:bg-teal-50 border border-teal-200 rounded-lg inline-flex items-center gap-1.5 whitespace-nowrap shadow-xs">
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
              <span>Sinkronkan</span>
            </a>
            <?php if (!$cbt2IsClassAccount): ?>
              <a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-sky-600 to-teal-600 hover:from-sky-700 hover:to-teal-700 rounded-lg shadow-xs whitespace-nowrap">
                Lihat Semua
              </a>
            <?php endif; ?>
          </div>
        </div>

        <div class="p-3 sm:p-4">
          <?php if (count($myJadwal) === 0): ?>
            <div class="py-8 text-center bg-gradient-to-br from-sky-50/70 to-teal-50/50 rounded-xl border border-dashed border-sky-200">
              <i data-lucide="graduation-cap" class="w-8 h-8 mx-auto text-teal-400 mb-1.5 cbtx-icon-bob-2"></i>
              <p class="text-xs text-slate-600 font-medium">
                Belum ada Jadwal Ujian CBT Berlangsung untuk kelas <?= e($cbt2CurrentKelasName !== '-' ? $cbt2CurrentKelasName : 'kamu') ?> saat ini.
              </p>
            </div>
          <?php else: ?>
            <div class="space-y-2.5">
              <?php foreach (array_slice($myJadwal, 0, 5) as $idx => $j):
                $idJadwal = (int)($j['id_jadwal'] ?? 0);
                $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? [];
                $mapel = $cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? [];
                $jenis = $cbt2JenisMap[(string)($j['id_jenis'] ?? '')] ?? [];
                $dur = $durasiByJadwal[$idJadwal] ?? null;
                $done = ($dur !== null && (int)($dur['status'] ?? 0) === 2 && (int)($j['ulang'] ?? 0) === 0);
                $phase = $jadwalPhase($j, $today);
                $barGrad = $barColors[$idx % count($barColors)];
                $phaseText = $phase === 'berlangsung' ? 'Berlangsung' : ($phase === 'akan_datang' ? 'Akan Datang' : 'Berakhir');
                $phaseCls = $phase === 'berlangsung' ? 'text-emerald-700' : ($phase === 'akan_datang' ? 'text-sky-700' : 'text-amber-700');

                $pwNames = [];
                $allSlotsJ = array_values(array_filter(
                    $cbt2Db['cbt_pengawas'] ?? [],
                    static fn($pw): bool => (int)($pw['id_jadwal'] ?? 0) === $idJadwal && is_array($pw['id_guru'] ?? null) && count($pw['id_guru']) > 0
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
                if (is_array($j['pengawas'] ?? null)) {
                    foreach ($j['pengawas'] as $gidVal) {
                        $gName = trim((string)($cbt2GuruMap[(string)((int)$gidVal)]['nama_guru'] ?? ''));
                        if ($gName !== '') {
                            $pwNames[$gName] = true;
                        }
                    }
                }
                $pengawasText = implode(', ', array_keys($pwNames));
              ?>
                <div class="cbtx-card group rounded-xl border border-sky-200/80 hover:border-teal-300 bg-gradient-to-r from-sky-50/55 via-white to-white hover:shadow-sm">
                  <div class="cbtx-accent-strip h-1 w-full bg-gradient-to-r <?= e($barGrad) ?>"></div>
                  <div class="p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div class="flex items-center gap-3 min-w-0">
                      <span class="cbtx-card-icon w-10 h-10 rounded-xl bg-gradient-to-br <?= e($barGrad) ?> text-white flex items-center justify-center shrink-0 shadow-xs">
                        <i data-lucide="book-open" class="w-4 h-4"></i>
                      </span>
                      <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-600 tabular-nums">
                          <span class="font-bold text-teal-700"><?= e((string)($jenis['nama_jenis'] ?? 'Ujian')) ?></span>
                          <span>·</span>
                          <span class="inline-flex items-center gap-1 font-semibold <?= e($phaseCls) ?>">
                            <i data-lucide="calendar-check" class="w-3 h-3"></i>
                            <?= e($phaseText) ?>
                          </span>
                        </div>
                        <div class="cbtx-hover-text text-sm font-bold text-slate-900 truncate mt-0.5">
                          <?= e((string)($mapel['nama_mapel'] ?? $bank['bank_nama'] ?? $bank['bank_kode'] ?? '-')) ?>
                        </div>
                        <div class="text-[11px] text-slate-600 mt-0.5 tabular-nums">
                          <?= e(cbt2FormatDateId((string)($j['tgl_mulai'] ?? ''))) ?> s/d <?= e(cbt2FormatDateId((string)($j['tgl_selesai'] ?? ''))) ?> ·
                          <?= (int)($j['durasi_ujian'] ?? 60) ?> mnt · <?= ((int)($j['token'] ?? 0) === 1) ? 'Pakai Token' : 'Tanpa Token' ?>
                        </div>
                        <div class="text-[11px] mt-0.5 flex items-center gap-1 truncate <?= $pengawasText !== '' ? 'text-indigo-700 font-medium' : 'text-slate-400' ?>">
                          <i data-lucide="user-check" class="w-3 h-3 shrink-0"></i>
                          <span class="truncate">Pengawas Ujian: <?= $pengawasText !== '' ? e($pengawasText) : 'Belum diatur' ?></span>
                        </div>
                      </div>
                    </div>
                    <?php if ($cbt2IsClassAccount): ?>
                      <span class="px-3.5 py-2 text-xs font-bold text-white rounded-xl shrink-0 inline-flex items-center justify-center gap-1.5 whitespace-nowrap shadow-xs bg-rose-600/90 cursor-not-allowed">
                        <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                        <span>Terkunci</span>
                      </span>
                    <?php else: ?>
                      <a href="index.php?menu=ujian-cbt-2-siswa-cbt&jadwal=<?= $idJadwal ?>" class="px-3.5 py-2 text-xs font-bold text-white rounded-xl shrink-0 inline-flex items-center justify-center gap-1.5 whitespace-nowrap shadow-xs transition-all <?= $done ? 'bg-slate-600 hover:bg-slate-700' : 'bg-gradient-to-r from-sky-600 to-teal-600 hover:from-sky-700 hover:to-teal-700' ?>">
                        <?php if (!$done): ?><i data-lucide="play" class="w-3.5 h-3.5"></i><?php endif; ?>
                        <span><?= $done ? 'Selesai' : (($dur !== null && (int)($dur['status'] ?? 0) === 1) ? 'Lanjutkan' : 'Kerjakan') ?></span>
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <section class="lg:col-span-5 bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div class="cbtx-accent-strip h-1 w-full bg-gradient-to-r from-indigo-400 via-sky-400 to-teal-400"></div>
        <div class="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-sky-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-2">
              <i data-lucide="megaphone" class="w-4 h-4"></i>
            </span>
            <h2 class="font-display text-sm sm:text-base font-bold cbtx-panel-title">Pengumuman Terbaru</h2>
          </div>
        </div>
        <div class="p-3 sm:p-4 space-y-2.5">
          <?php if (count($visiblePostsSiswa) === 0): ?>
            <p class="text-xs text-slate-500 py-8 text-center">Belum ada pengumuman untuk peserta didik.</p>
          <?php else: ?>
            <?php foreach ($visiblePostsSiswa as $pIdx => $pItem):
              $pAuthor = (string)($dashProfileById[(string)($pItem['dari'] ?? '')]['nama_lengkap'] ?? 'Admin');
              $pBar = $barColors[$pIdx % count($barColors)];
            ?>
              <div class="cbtx-card rounded-xl bg-gradient-to-b from-sky-50/50 to-white border border-sky-200/80 hover:border-teal-300">
                <div class="cbtx-accent-strip h-1 w-full bg-gradient-to-r <?= e($pBar) ?>"></div>
                <div class="p-3.5">
                  <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500 mb-1">
                    <span class="cbtx-hover-text font-bold text-slate-800 truncate"><?= e($pAuthor) ?></span>
                    <span class="tabular-nums shrink-0"><?= e(cbt2FormatDateId((string)($pItem['tanggal'] ?? ''))) ?></span>
                  </div>
                  <p class="text-xs text-slate-700 leading-relaxed"><?= nl2br(e((string)($pItem['text'] ?? ''))) ?></p>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </section>
    </div>

    <?php if (!empty($cbt2FlashMsg)): ?>
      <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>
    <?php endif; ?>
  </div>

  <?php if (!$cbt2IsClassAccount): ?>
    <!-- Modal Galeri Folder Tersimpan (Google Drive) untuk Foto Profil Siswa -->
    <div
      id="cbt2-dash-media-modal"
      class="hidden fixed inset-0 z-[60] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
      onclick="if (event.target === this) window.__cbt2DashCloseMediaModal();"
    >
      <div class="bg-white rounded-2xl shadow-2xl border border-indigo-100 max-w-3xl w-full overflow-hidden flex flex-col max-h-[86vh]">
        <div class="px-5 py-3.5 bg-gradient-to-r from-indigo-600 via-blue-600 to-cyan-600 text-white flex flex-wrap items-center justify-between gap-3">
          <div class="min-w-0">
            <h3 class="text-sm sm:text-base font-bold flex items-center gap-2">
              <i data-lucide="folder-open" class="w-4 h-4 shrink-0"></i>
              <span>Galeri Folder Tersimpan (Google Drive)</span>
            </h3>
            <p class="text-[11px] text-cyan-100 mt-0.5 truncate">
              Pilih foto profil siswa · Folder ID: <span id="cbt2-dash-drive-folder-label" class="font-mono font-semibold"><?= e($cbt2DashDriveFolderId) ?></span>
            </p>
          </div>
          <div class="flex items-center gap-1.5 shrink-0">
            <a
              id="cbt2-dash-drive-open-link"
              href="https://drive.google.com/drive/folders/<?= e($cbt2DashDriveFolderId) ?>"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white whitespace-nowrap"
            >
              <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
              <span>Buka Drive</span>
            </a>
            <button
              type="button"
              onclick="window.__cbt2DashLoadMediaItems && window.__cbt2DashLoadMediaItems()"
              class="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white whitespace-nowrap cursor-pointer"
            >
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
              <span>Muat Ulang</span>
            </button>
            <button
              type="button"
              onclick="window.__cbt2DashCloseMediaModal && window.__cbt2DashCloseMediaModal()"
              class="p-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white cursor-pointer"
              aria-label="Tutup modal"
            >
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <div class="p-4 overflow-y-auto space-y-3 flex-1 bg-slate-50/40">
          <div id="cbt2-dash-media-notice" class="hidden text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5 leading-relaxed"></div>
          <div id="cbt2-dash-media-error" class="hidden text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-3.5 py-2.5"></div>

          <div id="cbt2-dash-media-status" class="hidden py-14 text-center text-sm text-slate-500">Memuat galeri dari Google Drive...</div>
          <div id="cbt2-dash-media-grid" class="grid grid-cols-2 sm:grid-cols-3 gap-3"></div>
        </div>

        <form id="cbt2-dash-foto-form" method="post" class="hidden">
          <input type="hidden" name="cbt2_action" value="save_siswa_foto">
          <input type="hidden" name="foto" id="cbt2-dash-foto-value" value="">
        </form>

        <div class="px-4 py-2.5 bg-white border-t border-slate-200 flex items-center justify-between gap-2">
          <button
            type="button"
            onclick="window.__cbt2DashSaveFoto && window.__cbt2DashSaveFoto('')"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg cursor-pointer"
          >
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
            <span>Reset ke Default</span>
          </button>
          <button
            type="button"
            onclick="window.__cbt2DashCloseMediaModal && window.__cbt2DashCloseMediaModal()"
            class="px-3.5 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer"
          >
            Tutup
          </button>
        </div>
      </div>
    </div>

    <script>
      (function () {
        var currentRawFoto = <?= json_encode($rawStudentPhoto, JSON_UNESCAPED_UNICODE) ?>;
        var currentResolvedFoto = <?= json_encode($resolvedStudentPhoto, JSON_UNESCAPED_UNICODE) ?>;
        var dashMediaItems = [];

        function showDashMsg(id, text) {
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

        window.__cbt2DashSaveFoto = function (url) {
          var inp = document.getElementById('cbt2-dash-foto-value');
          var form = document.getElementById('cbt2-dash-foto-form');
          if (!inp || !form) return;
          inp.value = String(url || '').trim();
          form.submit();
        };

        function renderDashMediaGrid() {
          var gridEl = document.getElementById('cbt2-dash-media-grid');
          var statusEl = document.getElementById('cbt2-dash-media-status');
          if (!gridEl) return;
          gridEl.textContent = '';
          if (!dashMediaItems.length) {
            if (statusEl) {
              statusEl.textContent = 'Belum ada file gambar terbaca di folder Google Drive ini.';
              statusEl.classList.remove('hidden');
            }
            gridEl.classList.add('hidden');
            return;
          }
          if (statusEl) statusEl.classList.add('hidden');
          gridEl.classList.remove('hidden');

          dashMediaItems.forEach(function (item) {
            var itemUrl = String(item.url || '');
            var isSelected = (currentRawFoto !== '' && currentRawFoto === itemUrl) || (currentResolvedFoto !== '' && currentResolvedFoto === itemUrl);
            var card = document.createElement('div');
            card.className = 'group rounded-xl border p-2.5 flex flex-col gap-2 bg-white hover:shadow-md transition-all cursor-pointer ' + (
              isSelected ? 'border-indigo-500 bg-indigo-50/40 ring-2 ring-indigo-200' : 'border-slate-200 hover:border-indigo-400'
            );
            card.onclick = function () { window.__cbt2DashSaveFoto(itemUrl); };

            var imgWrap = document.createElement('div');
            imgWrap.className = 'h-28 rounded-lg bg-slate-50 border border-slate-100 overflow-hidden flex items-center justify-center p-1';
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
            row.className = 'flex items-center justify-between text-[10px] text-slate-500 tabular-nums';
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
            btn.className = 'w-full px-2.5 py-1.5 text-[11px] font-semibold text-white rounded-lg text-center cursor-pointer ' + (
              isSelected ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-indigo-600 hover:bg-indigo-700'
            );
            btn.textContent = isSelected ? 'Terpilih' : 'Pilih';
            btn.onclick = function (ev) {
              ev.stopPropagation();
              window.__cbt2DashSaveFoto(itemUrl);
            };

            card.appendChild(imgWrap);
            card.appendChild(meta);
            card.appendChild(btn);
            gridEl.appendChild(card);
          });
        }

        window.__cbt2DashLoadMediaItems = async function () {
          var statusEl = document.getElementById('cbt2-dash-media-status');
          var gridEl = document.getElementById('cbt2-dash-media-grid');
          if (statusEl) {
            statusEl.textContent = 'Memuat galeri dari Google Drive...';
            statusEl.classList.remove('hidden');
          }
          if (gridEl) gridEl.classList.add('hidden');
          showDashMsg('cbt2-dash-media-error', '');
          showDashMsg('cbt2-dash-media-notice', '');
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
              var f1 = document.getElementById('cbt2-dash-drive-folder-label');
              var lnk = document.getElementById('cbt2-dash-drive-open-link');
              if (f1) f1.textContent = res.driveFolderId;
              if (lnk) lnk.href = 'https://drive.google.com/drive/folders/' + encodeURIComponent(res.driveFolderId);
            }
            if (res && res.message) {
              showDashMsg('cbt2-dash-media-notice', res.message);
            }
            dashMediaItems = Array.isArray(res && res.items) ? res.items : [];
            renderDashMediaGrid();
          } catch (err) {
            if (statusEl) statusEl.classList.add('hidden');
            showDashMsg('cbt2-dash-media-error', (err && err.message) || 'Gagal memuat folder Google Drive tersimpan.');
          }
        };

        window.__cbt2DashOpenMediaModal = function () {
          var modal = document.getElementById('cbt2-dash-media-modal');
          if (modal) modal.classList.remove('hidden');
          if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
          }
          window.__cbt2DashLoadMediaItems();
        };

        window.__cbt2DashCloseMediaModal = function () {
          var modal = document.getElementById('cbt2-dash-media-modal');
          if (modal) modal.classList.add('hidden');
        };
      })();
    </script>
  <?php endif; ?>
<?php else: ?>
  <?php
  // --- ADMIN & GURU DASHBOARD (Mirror 1:1 DashboardView.tsx) ---
  $validJadwalMapAdmin = cbt2IndexBy($allJadwal, 'id_jadwal');
  $durasiAll = array_values(array_filter(
      $cbt2Db['cbt_durasi_siswa'] ?? [],
      static fn(array $d): bool => isset($validJadwalMapAdmin[(string)($d['id_jadwal'] ?? '')])
  ));
  $siswaUjianCount = count(array_filter($durasiAll, static fn(array $d): bool => (int)($d['status'] ?? 0) === 1));
  $siswaSelesaiCount = count(array_filter($durasiAll, static fn(array $d): bool => (int)($d['status'] ?? 0) === 2));

  // Build scheduledExamStats identical to DashboardView.tsx
  $scheduledExamStats = [];
  $allScheduledIds = [];

  foreach ($allJadwal as $j) {
      $idJadwal = (int)($j['id_jadwal'] ?? 0);
      $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? null;
      $mapel = is_array($bank) ? ($cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? null) : null;
      $jenis = $cbt2JenisMap[(string)($j['id_jenis'] ?? '')] ?? null;
      $targetClasses = $matchBankClasses(is_array($bank) ? $bank : null);

      $durRows = array_values(array_filter($durasiAll, static fn(array $d): bool => (int)($d['id_jadwal'] ?? 0) === $idJadwal));
      $statusBySiswa = [];
      foreach ($durRows as $d) {
          $sid = (int)($d['id_siswa'] ?? 0);
          $st = (int)($d['status'] ?? 0);
          if ($sid > 0 && $st > ($statusBySiswa[$sid] ?? 0)) {
              $statusBySiswa[$sid] = $st;
          }
      }

      $uniqueIds = [];
      $classRows = [];
      foreach ($targetClasses as $kRow) {
          $classIds = $getClassStudentIds($kRow);
          $doneInClass = 0;
          $runningInClass = 0;
          foreach ($classIds as $sid) {
              $uniqueIds[$sid] = true;
              $allScheduledIds[$sid] = true;
              $st = $statusBySiswa[$sid] ?? 0;
              if ($st === 2) {
                  $doneInClass++;
              } elseif ($st === 1) {
                  $runningInClass++;
              }
          }
          $classRows[] = [
              'idKelas' => (int)($kRow['id_kelas'] ?? 0),
              'namaKelas' => (string)($kRow['nama_kelas'] ?? ('Kelas ' . (string)($kRow['id_kelas'] ?? '-'))),
              'jumlahSiswa' => count($classIds),
              'selesai' => $doneInClass,
              'berjalan' => $runningInClass,
          ];
      }

      $totalSiswaEx = count($uniqueIds);
      $selesaiEx = count(array_filter($durRows, static fn(array $d): bool => (int)($d['status'] ?? 0) === 2));
      $berjalanEx = count(array_filter($durRows, static fn(array $d): bool => (int)($d['status'] ?? 0) === 1));
      $belumEx = max(0, $totalSiswaEx - $selesaiEx - $berjalanEx);

      $scheduledExamStats[] = [
          'idJadwal' => $idJadwal,
          'status' => (int)($j['status'] ?? 0),
          'namaMapel' => (string)($mapel['nama_mapel'] ?? $bank['bank_nama'] ?? $bank['bank_kode'] ?? ('Jadwal #' . $idJadwal)),
          'kodeBank' => (string)($bank['bank_kode'] ?? ''),
          'kodeJenis' => (string)($jenis['kode_jenis'] ?? $jenis['nama_jenis'] ?? 'Ujian'),
          'tglMulai' => (string)($j['tgl_mulai'] ?? ''),
          'tglSelesai' => (string)($j['tgl_selesai'] ?? ''),
          'classRows' => $classRows,
          'totalSiswa' => $totalSiswaEx,
          'selesai' => $selesaiEx,
          'berjalan' => $berjalanEx,
          'belum' => $belumEx,
      ];
  }

  usort($scheduledExamStats, static function (array $a, array $b): int {
      if ($a['status'] !== $b['status']) {
          return $b['status'] <=> $a['status'];
      }
      return strcmp($b['tglMulai'], $a['tglMulai']);
  });

  $totalScheduledUnique = count($allScheduledIds);
  $requestedJadwalStat = trim((string)($_GET['jadwal_stat'] ?? 'ALL'));
  $activeSelectedJadwalId = 'ALL';
  $activeSelectedJadwal = null;
  if ($requestedJadwalStat !== '' && $requestedJadwalStat !== 'ALL') {
      foreach ($scheduledExamStats as $stItem) {
          if ((string)$stItem['idJadwal'] === $requestedJadwalStat) {
              $activeSelectedJadwalId = (string)$stItem['idJadwal'];
              $activeSelectedJadwal = $stItem;
              break;
          }
      }
  }
  $defaultSubtitle = count($scheduledExamStats) . ' ujian terjadwal · ' . $totalScheduledUnique . ' peserta';
  $initialSubtitle = $activeSelectedJadwal !== null
      ? $activeSelectedJadwal['totalSiswa'] . ' siswa · ' . count($activeSelectedJadwal['classRows']) . ' kelas terjadwal'
      : $defaultSubtitle;

  $quickActions = $cbt2IsAdmin
      ? [
          ['label' => 'Atur Ruang/Sesi', 'href' => 'index.php?menu=ujian-cbt-2-cbtsesisiswa', 'icon' => 'door-open', 'gradient' => 'from-indigo-500 to-violet-500', 'bob' => 'cbtx-icon-bob-1'],
          ['label' => 'Nomor Peserta', 'href' => 'index.php?menu=ujian-cbt-2-cbtnomorpeserta', 'icon' => 'id-card', 'gradient' => 'from-sky-500 to-blue-600', 'bob' => 'cbtx-icon-bob-2'],
          ['label' => 'Bank Soal', 'href' => 'index.php?menu=ujian-cbt-2-cbtbanksoal', 'icon' => 'folder-open', 'gradient' => 'from-teal-500 to-emerald-500', 'bob' => 'cbtx-icon-bob-3'],
          ['label' => 'Jadwal & Alokasi', 'href' => 'index.php?menu=ujian-cbt-2-cbtjadwal', 'icon' => 'calendar', 'gradient' => 'from-cyan-500 to-sky-500', 'bob' => 'cbtx-icon-bob-1'],
          ['label' => 'Status Siswa', 'href' => 'index.php?menu=ujian-cbt-2-cbtstatus', 'icon' => 'activity', 'gradient' => 'from-sky-500 to-indigo-500', 'bob' => 'cbtx-icon-bob-2'],
          ['label' => 'Hasil & Koreksi', 'href' => 'index.php?menu=ujian-cbt-2-cbtnilai', 'icon' => 'file-text', 'gradient' => 'from-emerald-500 to-teal-600', 'bob' => 'cbtx-icon-bob-3'],
          ['label' => 'Cetak & Kop', 'href' => 'index.php?menu=ujian-cbt-2-cbtcetak', 'icon' => 'printer', 'gradient' => 'from-violet-500 to-indigo-500', 'bob' => 'cbtx-icon-bob-1'],
          ['label' => 'Rekap Nilai', 'href' => 'index.php?menu=ujian-cbt-2-cbtrekap', 'icon' => 'trophy', 'gradient' => 'from-teal-500 to-cyan-600', 'bob' => 'cbtx-icon-bob-2'],
      ]
      : [
          ['label' => 'Bank Soal', 'href' => 'index.php?menu=ujian-cbt-2-cbtbanksoal', 'icon' => 'folder-open', 'gradient' => 'from-teal-500 to-emerald-500', 'bob' => 'cbtx-icon-bob-1'],
          ['label' => 'Jadwal & Alokasi', 'href' => 'index.php?menu=ujian-cbt-2-cbtjadwal', 'icon' => 'calendar', 'gradient' => 'from-cyan-500 to-sky-500', 'bob' => 'cbtx-icon-bob-2'],
          ['label' => 'Materi', 'href' => 'index.php?menu=ujian-cbt-2-kelasmateri', 'icon' => 'book-open', 'gradient' => 'from-sky-500 to-blue-600', 'bob' => 'cbtx-icon-bob-3'],
          ['label' => 'Tugas', 'href' => 'index.php?menu=ujian-cbt-2-kelastugas', 'icon' => 'clipboard-list', 'gradient' => 'from-indigo-500 to-violet-500', 'bob' => 'cbtx-icon-bob-1'],
          ['label' => 'Status Siswa', 'href' => 'index.php?menu=ujian-cbt-2-cbtstatus', 'icon' => 'activity', 'gradient' => 'from-sky-500 to-indigo-500', 'bob' => 'cbtx-icon-bob-2'],
          ['label' => 'Hasil & Koreksi', 'href' => 'index.php?menu=ujian-cbt-2-cbtnilai', 'icon' => 'file-text', 'gradient' => 'from-emerald-500 to-teal-600', 'bob' => 'cbtx-icon-bob-3'],
          ['label' => 'Analisis Soal', 'href' => 'index.php?menu=ujian-cbt-2-cbtanalisis', 'icon' => 'bar-chart-3', 'gradient' => 'from-violet-500 to-indigo-500', 'bob' => 'cbtx-icon-bob-1'],
          ['label' => 'Rekap Nilai', 'href' => 'index.php?menu=ujian-cbt-2-cbtrekap', 'icon' => 'trophy', 'gradient' => 'from-teal-500 to-cyan-600', 'bob' => 'cbtx-icon-bob-2'],
      ];

  $visiblePostsStaff = array_values(array_filter($cbt2Db['post'] ?? [], static function (array $p) use ($cbt2IsAdmin): bool {
      if ($cbt2IsAdmin) {
          return true;
      }
      $k = strtolower(trim((string)($p['kepada'] ?? '')));
      return $k === '' || $k === 'all' || $k === 'semua' || strpos($k, 'guru') !== false;
  }));
  usort($visiblePostsStaff, static fn(array $a, array $b): int => strcmp((string)($b['tanggal'] ?? ''), (string)($a['tanggal'] ?? '')));
  $visiblePostsStaff = array_slice($visiblePostsStaff, 0, 4);
  ?>
  <div class="relative overflow-hidden rounded-3xl border border-sky-200/70 cbtx-canvas p-3 sm:p-4 lg:p-5 space-y-3.5 shadow-[0_14px_38px_-24px_rgba(14,116,144,0.28)]">
    <!-- Ambient drifting cool orbs -->
    <span aria-hidden="true" class="pointer-events-none absolute -top-24 -left-16 w-72 h-72 rounded-full bg-sky-200/45 blur-3xl cbtx-orb-a"></span>
    <span aria-hidden="true" class="pointer-events-none absolute top-1/3 -right-24 w-80 h-80 rounded-full bg-teal-200/40 blur-3xl cbtx-orb-b"></span>
    <span aria-hidden="true" class="pointer-events-none absolute -bottom-24 left-1/3 w-80 h-80 rounded-full bg-indigo-200/35 blur-3xl cbtx-halo"></span>

    <!-- Calm Breeze Admin/Guru Hero Banner -->
    <section class="relative overflow-hidden rounded-2xl cbtx-hero-bg border border-sky-200/90 px-4 py-4 sm:px-5 sm:py-5 shadow-[0_10px_30px_-18px_rgba(2,132,199,0.32)]">
      <div class="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-400 via-teal-400 to-indigo-400"></div>
      <span aria-hidden="true" class="pointer-events-none absolute -top-16 -right-10 w-56 h-56 rounded-full bg-white/50 blur-2xl cbtx-orb-a"></span>
      <span aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/3 w-64 h-64 rounded-full bg-teal-200/40 blur-2xl cbtx-orb-b"></span>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/45 to-transparent cbtx-scan"></div>

      <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5 min-w-0">
          <div class="hidden sm:flex shrink-0 w-14 h-14 rounded-2xl bg-gradient-to-br from-sky-500 via-teal-500 to-indigo-500 text-white items-center justify-center shadow-md cbtx-icon-hero">
            <i data-lucide="graduation-cap" class="w-7 h-7"></i>
          </div>
          <div class="space-y-1 min-w-0">
            <div class="inline-flex items-center gap-1.5 text-xs font-semibold">
              <i data-lucide="sparkles" class="w-3.5 h-3.5 text-teal-600 cbtx-icon-bob-2 shrink-0"></i>
              <span class="cbtx-sub-flow"><?= e($greetingText) ?> · <?= $cbt2IsAdmin ? 'Panel Administrator' : e((string)($user['roleLabel'] ?? 'Panel Guru')) ?></span>
            </div>
            <?php
            $cbt2HeroName = trim((string)($user['name'] ?? ''));
            if ($cbt2HeroName !== '' && strtolower($cbt2HeroName) !== 'administrator sistem'):
            ?>
            <h1 class="font-display text-2xl sm:text-3xl font-extrabold tracking-tight cbtx-hero-title">
              <?= e($cbt2HeroName) ?>
            </h1>
            <?php endif; ?>
            <p class="text-xs sm:text-sm text-slate-700 tabular-nums">
              Tahun Pelajaran <strong class="text-slate-900"><?= e((string)($cbt2ActiveTp['tahun'] ?? '-')) ?></strong> (<?= e((string)($cbt2ActiveSmt['nama_smt'] ?? $cbt2ActiveSmt['smt'] ?? '-')) ?>) ·
              <strong class="text-sky-900"><?= $totalKelas ?></strong> Kelas ·
              <strong class="text-teal-800"><?= $totalPeserta ?></strong> Peserta Aktif ·
              <strong class="text-indigo-800"><?= count($activeJadwal) ?></strong> Jadwal Ujian Berlangsung
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
          <div class="px-4 py-2.5 rounded-xl bg-white/80 backdrop-blur-md border border-sky-200/80 shadow-xs text-right">
            <div id="cbt2-live-clock-time" class="font-mono text-xl font-extrabold leading-none tabular-nums text-sky-900"><?= e(date('H:i:s')) ?></div>
            <div id="cbt2-live-clock-date" class="text-[11px] text-slate-600 mt-1"><?= e(cbt2FormatDateId($today)) ?></div>
          </div>
          <a href="index.php?menu=ujian-cbt-2-cbtstatus" class="px-4 py-3 bg-gradient-to-r from-sky-600 via-teal-600 to-indigo-600 hover:from-sky-700 hover:via-teal-700 hover:to-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm inline-flex items-center gap-2 transition-all hover:-translate-y-0.5">
            <i data-lucide="activity" class="w-4 h-4"></i>
            <span>Monitor Ujian</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </a>
        </div>
      </div>
    </section>

    <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

    <!-- Luminous Frosted KPI Cards -->
    <div class="relative grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
      <a href="index.php?menu=<?= $cbt2IsAdmin ? 'ujian-cbt-2-cbtsesisiswa' : 'ujian-cbt-2-cbtstatus' ?>" class="cbtx-card group rounded-2xl bg-gradient-to-br from-white/95 via-sky-50/75 to-cyan-50/75 border border-sky-200/80 hover:border-sky-300 p-3.5 sm:p-4 text-left shadow-xs hover:shadow-md">
        <div class="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-400 via-cyan-400 to-blue-400"></div>
        <div class="flex items-center justify-between text-sky-800 text-xs font-semibold">
          <span class="cbtx-hover-text">Peserta Aktif</span>
          <span class="cbtx-card-icon w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-blue-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-1">
            <i data-lucide="users" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1.5 tabular-nums"><?= $totalPeserta ?></div>
        <div class="text-[11px] text-slate-600 mt-0.5 tabular-nums"><?= $totalKelas ?> Rombongan Belajar · <?= $totalRuang ?> Ruang</div>
      </a>

      <a href="index.php?menu=ujian-cbt-2-cbtbanksoal" class="cbtx-card group rounded-2xl bg-gradient-to-br from-white/95 via-indigo-50/75 to-violet-50/70 border border-indigo-200/80 hover:border-indigo-300 p-3.5 sm:p-4 text-left shadow-xs hover:shadow-md">
        <div class="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-400 via-violet-400 to-sky-400"></div>
        <div class="flex items-center justify-between text-indigo-800 text-xs font-semibold">
          <span class="cbtx-hover-text">Bank Soal &amp; Butir</span>
          <span class="cbtx-card-icon w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-2">
            <i data-lucide="folder-open" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1.5 tabular-nums"><?= $totalBank ?></div>
        <div class="text-[11px] text-slate-600 mt-0.5 tabular-nums"><?= $totalSoal ?> Total Soal · <?= $totalGuru ?> Guru</div>
      </a>

      <a href="index.php?menu=ujian-cbt-2-cbtjadwal" class="cbtx-card group rounded-2xl bg-gradient-to-br from-white/95 via-teal-50/75 to-emerald-50/70 border border-teal-200/80 hover:border-teal-300 p-3.5 sm:p-4 text-left shadow-xs hover:shadow-md">
        <div class="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-teal-400 via-emerald-400 to-cyan-400"></div>
        <div class="flex items-center justify-between text-teal-800 text-xs font-semibold">
          <span class="cbtx-hover-text">Jadwal &amp; Pelaksanaan</span>
          <span class="cbtx-card-icon w-9 h-9 rounded-xl bg-gradient-to-br from-teal-500 to-emerald-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-3">
            <i data-lucide="calendar" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1.5 tabular-nums"><?= count($activeJadwal) ?></div>
        <div class="text-[11px] text-slate-600 mt-0.5 tabular-nums"><?= $siswaUjianCount ?> sedang ujian · <?= $siswaSelesaiCount ?> selesai</div>
      </a>

      <div class="cbtx-card rounded-2xl bg-gradient-to-br from-white/95 via-amber-50/80 to-sky-50/60 border border-amber-200/90 p-3.5 sm:p-4 shadow-xs flex flex-col justify-between">
        <div class="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-400 via-orange-400 to-teal-400"></div>
        <div class="relative flex items-center justify-between text-amber-800 text-xs font-semibold">
          <span class="cbtx-hover-text">Token Ujian Aktif</span>
          <span class="cbtx-card-icon w-9 h-9 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-1">
            <i data-lucide="key-round" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="relative flex items-center justify-between gap-2 my-1">
          <span class="font-mono text-2xl font-extrabold tracking-widest tabular-nums text-slate-900"><?= e((string)($tokenInfo['token'] ?? '-')) ?></span>
          <form method="post" class="inline">
            <input type="hidden" name="cbt2_action" value="regen_token">
            <button type="submit" class="p-2 bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-200 rounded-lg transition-colors cursor-pointer" title="Acak Token Baru">
              <i data-lucide="refresh-cw" class="w-4 h-4"></i>
            </button>
          </form>
        </div>
        <div class="relative text-[11px] text-slate-600 tabular-nums">Diperbarui: <?= e((string)($tokenInfo['updated'] ?? '-')) ?></div>
      </div>
    </div>

    <!-- Quick Actions Grid -->
    <section class="relative bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
      <div class="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-2">
            <i data-lucide="sparkles" class="w-4 h-4"></i>
          </span>
          <h2 class="font-display text-sm sm:text-base font-bold cbtx-panel-title">Akses Cepat</h2>
        </div>
        <span class="text-xs text-slate-600"><?= $cbt2IsAdmin ? 'Pintasan Administrator' : 'Pintasan Guru' ?></span>
      </div>
      <div class="p-3 sm:p-3.5 grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5">
        <?php foreach ($quickActions as $qa): ?>
          <a href="<?= e($qa['href']) ?>" class="cbtx-card group p-2.5 rounded-xl border border-sky-200/75 hover:border-teal-300 bg-gradient-to-b from-sky-50/55 to-white flex flex-col items-center gap-1.5 shadow-xs hover:shadow-md">
            <span class="cbtx-card-icon <?= e($qa['bob']) ?> w-9 h-9 rounded-lg bg-gradient-to-br <?= e($qa['gradient']) ?> text-white flex items-center justify-center shadow-xs">
              <i data-lucide="<?= e($qa['icon']) ?>" class="w-4 h-4"></i>
            </span>
            <span class="cbtx-hover-text text-[11px] font-semibold text-slate-700 text-center leading-tight"><?= e($qa['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Main Content Grid: Jadwal Aktif + Sebaran Peserta & Progres -->
    <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-3.5">
      <section class="lg:col-span-7 bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div class="cbtx-accent-strip h-1 w-full bg-gradient-to-r from-indigo-400 via-sky-400 to-teal-400"></div>
        <div class="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex flex-wrap items-center justify-between gap-2.5">
          <div class="flex items-center gap-3 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center shrink-0 shadow-sm cbtx-icon-bob-1">
              <i data-lucide="calendar" class="w-5 h-5"></i>
            </span>
            <div class="min-w-0">
              <h2 class="font-display text-base font-bold cbtx-panel-title">Jadwal Ujian CBT Berlangsung</h2>
              <p class="text-xs text-slate-600 mt-0.5 tabular-nums"><?= count($activeJadwal) ?> jadwal aktif tersinkron · <?= $totalSesi ?> sesi · <?= e(cbt2FormatDateId($today)) ?></p>
            </div>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <a href="index.php?menu=ujian-cbt-2-cbtjadwal" class="px-3 py-1.5 text-xs font-semibold text-teal-800 bg-white/90 hover:bg-teal-50 border border-teal-200 rounded-lg whitespace-nowrap shadow-xs">
              Kelola Jadwal
            </a>
            <a href="index.php?menu=ujian-cbt-2-cbtstatus" class="px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-sky-600 to-teal-600 hover:from-sky-700 hover:to-teal-700 rounded-lg shadow-xs whitespace-nowrap">
              Monitor Status Siswa
            </a>
          </div>
        </div>

        <div class="p-3 sm:p-4">
          <?php if (count($activeJadwal) === 0): ?>
            <div class="py-10 text-center text-xs text-slate-600 bg-gradient-to-br from-sky-50/70 to-teal-50/50 rounded-xl border border-dashed border-sky-200">
              <i data-lucide="calendar" class="w-8 h-8 mx-auto text-teal-400 mb-2 cbtx-icon-bob-2"></i>
              Belum ada jadwal ujian aktif saat ini.
            </div>
          <?php else: ?>
            <div class="space-y-2.5">
              <?php foreach ($activeJadwal as $idx => $j):
                $idJadwal = (int)($j['id_jadwal'] ?? 0);
                $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? [];
                $mapel = $cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? [];
                $jenis = $cbt2JenisMap[(string)($j['id_jenis'] ?? '')] ?? [];
                $targetClasses = $matchBankClasses(is_array($bank) ? $bank : null);
                $targetIds = [];
                $targetClassNames = [];
                foreach ($targetClasses as $tc) {
                    $targetClassNames[] = (string)($tc['nama_kelas'] ?? ('Kelas ' . (string)($tc['id_kelas'] ?? '-')));
                    foreach ($getClassStudentIds($tc) as $sid) {
                        $targetIds[$sid] = true;
                    }
                }
                $targetTotal = count($targetIds) > 0 ? count($targetIds) : max($totalPeserta, 1);
                $runningNow = 0;
                $doneNow = 0;
                foreach ($durasiAll as $dRow) {
                    if ((int)($dRow['id_jadwal'] ?? 0) === $idJadwal) {
                        if ((int)($dRow['status'] ?? 0) === 1) {
                            $runningNow++;
                        } elseif ((int)($dRow['status'] ?? 0) === 2) {
                            $doneNow++;
                        }
                    }
                }
                $runningPct = min(100, (int)round(($runningNow / $targetTotal) * 100));
                $donePct = min(100, (int)round(($doneNow / $targetTotal) * 100));
                $phase = $jadwalPhase($j, $today);
                $barGrad = $barColors[$idx % count($barColors)];
                $phaseText = $phase === 'berlangsung' ? 'Berlangsung' : ($phase === 'akan_datang' ? 'Akan Datang' : 'Berakhir');
                $phaseCls = $phase === 'berlangsung' ? 'text-emerald-700' : ($phase === 'akan_datang' ? 'text-sky-700' : 'text-amber-700');

                $pwSlots = [];
                $pwNameSet = [];
                $slotEntries = array_values(array_filter(
                    $cbt2Db['cbt_pengawas'] ?? [],
                    static fn($pw): bool => (int)($pw['id_jadwal'] ?? 0) === $idJadwal && is_array($pw['id_guru'] ?? null) && count($pw['id_guru']) > 0
                ));
                $multiSlot = count($slotEntries) > 1;
                foreach ($slotEntries as $pw) {
                    $rObj = $cbt2RuangMap[(string)($pw['id_ruang'] ?? '')] ?? null;
                    $sObj = $cbt2SesiMap[(string)($pw['id_sesi'] ?? '')] ?? null;
                    $sTag = '';
                    if ($multiSlot && ($rObj !== null || $sObj !== null)) {
                        $sTag = ' (' . (string)($rObj['kode_ruang'] ?? ('R' . (string)($pw['id_ruang'] ?? ''))) . '·' . (string)($sObj['kode_sesi'] ?? ('S' . (string)($pw['id_sesi'] ?? ''))) . ')';
                    }
                    foreach ($pw['id_guru'] as $gidVal) {
                        $gName = trim((string)($cbt2GuruMap[(string)((int)$gidVal)]['nama_guru'] ?? ''));
                        if ($gName !== '') {
                            $pwNameSet[$gName] = true;
                            $pwSlots[] = $gName . $sTag;
                        }
                    }
                }
                if (is_array($j['pengawas'] ?? null)) {
                    foreach ($j['pengawas'] as $gidVal) {
                        $gName = trim((string)($cbt2GuruMap[(string)((int)$gidVal)]['nama_guru'] ?? ''));
                        if ($gName !== '' && !isset($pwNameSet[$gName])) {
                            $pwNameSet[$gName] = true;
                            $pwSlots[] = $gName;
                        }
                    }
                }
                $pengawasAdminText = implode(', ', array_values(array_unique($pwSlots)));
              ?>
                <div class="cbtx-card group rounded-xl border border-sky-200/80 hover:border-teal-300 bg-gradient-to-r from-sky-50/55 via-white to-white hover:shadow-sm">
                  <div class="cbtx-accent-strip h-1 w-full bg-gradient-to-r <?= e($barGrad) ?>"></div>
                  <div class="p-3 space-y-2">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                      <div class="flex items-start gap-3 min-w-0">
                        <span class="cbtx-card-icon w-9 h-9 rounded-xl bg-gradient-to-br <?= e($barGrad) ?> text-white flex items-center justify-center shrink-0 shadow-xs">
                          <i data-lucide="calendar-check" class="w-4 h-4"></i>
                        </span>
                        <div class="min-w-0">
                          <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-600 tabular-nums">
                            <span class="font-mono font-bold text-slate-800"><?= e((string)($bank['bank_kode'] ?? '-')) ?></span>
                            <span>·</span>
                            <span class="font-semibold text-teal-700"><?= e((string)($jenis['kode_jenis'] ?? '-')) ?></span>
                            <span>·</span>
                            <span class="font-semibold <?= e($phaseCls) ?>"><?= e($phaseText) ?></span>
                          </div>
                          <div class="cbtx-hover-text text-sm font-bold text-slate-900 truncate mt-0.5">
                            <?= e((string)($mapel['nama_mapel'] ?? $bank['bank_nama'] ?? '-')) ?>
                          </div>
                          <div class="text-[11px] text-slate-600 truncate mt-0.5">
                            <?= count($targetClassNames) > 0 ? e(implode(', ', $targetClassNames)) : 'Tingkat ' . e((string)($bank['bank_level'] ?? '-')) ?>
                          </div>
                          <div class="text-[11px] mt-0.5 flex items-center gap-1 truncate <?= $pengawasAdminText !== '' ? 'text-indigo-700 font-medium' : 'text-slate-400' ?>">
                            <i data-lucide="user-check" class="w-3 h-3 shrink-0"></i>
                            <span class="truncate">Pengawas Ujian: <?= $pengawasAdminText !== '' ? e($pengawasAdminText) : 'Belum diatur' ?></span>
                          </div>
                        </div>
                      </div>
                      <div class="text-right shrink-0 tabular-nums">
                        <div class="font-mono text-xs font-bold text-sky-800"><?= (int)($j['durasi_ujian'] ?? 60) ?> Menit</div>
                        <div class="text-[11px] text-slate-500 mt-0.5"><?= e(cbt2FormatDateId((string)($j['tgl_mulai'] ?? ''))) ?> s/d <?= e(cbt2FormatDateId((string)($j['tgl_selesai'] ?? ''))) ?></div>
                      </div>
                    </div>

                    <div class="space-y-1">
                      <div class="flex items-center justify-between text-[11px] text-slate-600 tabular-nums">
                        <span><?= $runningNow ?> sedang ujian · <?= $doneNow ?> selesai dari <?= $targetTotal ?> siswa</span>
                        <span class="font-mono font-bold text-slate-800"><?= min(100, $runningPct + $donePct) ?>%</span>
                      </div>
                      <div class="h-2 w-full rounded-full bg-sky-100/80 overflow-hidden flex">
                        <?php if ($donePct > 0): ?>
                          <div style="width: <?= $donePct ?>%" class="relative h-full bg-gradient-to-r from-emerald-500 to-teal-400 cbtx-bar-shimmer"></div>
                        <?php endif; ?>
                        <?php if ($runningPct > 0): ?>
                          <div style="width: <?= $runningPct ?>%" class="relative h-full bg-gradient-to-r from-sky-400 to-indigo-400 cbtx-bar-shimmer"></div>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <!-- Scheduled Exam Participant Distribution (Mirror 1:1 DashboardView.tsx) -->
      <section class="lg:col-span-5 bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs flex flex-col">
        <div class="cbtx-accent-strip h-1 w-full bg-gradient-to-r from-emerald-400 via-teal-400 to-sky-400 shrink-0"></div>
        <div class="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex items-start justify-between gap-2 shrink-0">
          <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-teal-500 to-emerald-500 text-white flex items-center justify-center shrink-0 shadow-xs cbtx-icon-bob-3">
              <i data-lucide="users" class="w-4 h-4"></i>
            </span>
            <div class="min-w-0">
              <h2 class="font-display text-sm sm:text-base font-bold cbtx-panel-title leading-tight truncate">
                Sebaran Peserta &amp; Progres
              </h2>
              <p id="cbt2-sebaran-subtitle" data-default-subtitle="<?= e($defaultSubtitle) ?>" class="text-[11px] text-slate-600 mt-0.5 tabular-nums">
                <?= e($initialSubtitle) ?>
              </p>
            </div>
          </div>
          <i data-lucide="clock" class="w-4 h-4 text-teal-600 shrink-0 mt-1 cbtx-icon-bob-2"></i>
        </div>

        <div class="p-3 sm:p-4 flex flex-col flex-1 min-h-0 gap-3">
          <?php if (count($scheduledExamStats) > 0): ?>
            <div class="shrink-0">
              <select
                id="cbt2-sebaran-select"
                aria-label="Filter Sebaran Peserta Berdasarkan Jadwal Ujian"
                class="w-full px-3 py-2 text-xs font-medium text-slate-800 bg-sky-50/70 border border-sky-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500/25 focus:border-teal-400 cursor-pointer"
              >
                <option value="ALL" <?= $activeSelectedJadwalId === 'ALL' ? 'selected' : '' ?>>
                  Semua Ujian Terjadwal (<?= count($scheduledExamStats) ?>)
                </option>
                <?php foreach ($scheduledExamStats as $exOpt): ?>
                  <option
                    value="<?= (int)$exOpt['idJadwal'] ?>"
                    data-subtitle="<?= e($exOpt['totalSiswa'] . ' siswa · ' . count($exOpt['classRows']) . ' kelas terjadwal') ?>"
                    <?= $activeSelectedJadwalId === (string)$exOpt['idJadwal'] ? 'selected' : '' ?>
                  >
                    <?= e($exOpt['namaMapel']) ?> (<?= e($exOpt['kodeJenis']) ?>) — <?= (int)$exOpt['totalSiswa'] ?> siswa
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="max-h-[320px] overflow-y-auto pr-1 space-y-2.5 flex-1">
            <?php if (count($scheduledExamStats) === 0): ?>
              <div class="py-8 px-3 text-center text-xs text-slate-600 bg-gradient-to-br from-sky-50/70 to-teal-50/50 rounded-xl border border-dashed border-sky-200 space-y-2">
                <i data-lucide="calendar" class="w-6 h-6 mx-auto text-teal-400 cbtx-icon-bob-1"></i>
                <p class="font-medium text-slate-700">Belum ada ujian yang dijadwalkan.</p>
                <a
                  href="index.php?menu=ujian-cbt-2-cbtjadwal"
                  class="inline-block px-3 py-1.5 text-[11px] font-semibold text-teal-800 bg-white hover:bg-teal-50 border border-teal-200 rounded-lg"
                >
                  Kelola Jadwal Ujian
                </a>
              </div>
            <?php else: ?>
              <!-- Mode ALL: daftar ringkas ujian terjadwal (bisa di-klik untuk lihat detail per kelas) -->
              <div id="cbt2-sebaran-view-all" class="space-y-2.5 <?= $activeSelectedJadwalId === 'ALL' ? '' : 'hidden' ?>">
                <?php foreach ($scheduledExamStats as $idx => $ex):
                  $denom = max($ex['totalSiswa'], 1);
                  $donePctEx = $ex['totalSiswa'] > 0 ? min(100, (int)round(($ex['selesai'] / $denom) * 100)) : 0;
                  $runPctEx = $ex['totalSiswa'] > 0 ? min(100 - $donePctEx, (int)round(($ex['berjalan'] / $denom) * 100)) : 0;
                  $accentEx = $barColors[$idx % count($barColors)];
                  $classSummaryParts = array_map(
                      static fn(array $c): string => $c['namaKelas'] . ': ' . $c['jumlahSiswa'],
                      $ex['classRows']
                  );
                ?>
                  <button
                    type="button"
                    data-select-jadwal="<?= (int)$ex['idJadwal'] ?>"
                    class="cbtx-card group w-full text-left rounded-xl border border-sky-200/80 hover:border-teal-300 bg-gradient-to-r from-sky-50/50 via-white to-white hover:shadow-sm p-2.5 space-y-1.5 cursor-pointer"
                  >
                    <div class="flex items-start justify-between gap-2">
                      <div class="min-w-0">
                        <div class="flex items-center gap-1.5 text-[11px] text-slate-600 tabular-nums">
                          <span class="font-bold text-teal-700"><?= e($ex['kodeJenis']) ?></span>
                          <span>·</span>
                          <span class="<?= $ex['status'] === 1 ? 'text-emerald-700 font-semibold' : 'text-slate-500' ?>">
                            <?= $ex['status'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                          </span>
                        </div>
                        <div class="cbtx-hover-text text-xs font-bold text-slate-900 truncate mt-0.5">
                          <?= e($ex['namaMapel']) ?>
                        </div>
                      </div>
                      <span class="font-mono text-xs font-bold text-slate-800 tabular-nums shrink-0">
                        <?= (int)$ex['totalSiswa'] ?> siswa
                      </span>
                    </div>

                    <div class="text-[11px] text-slate-600 truncate tabular-nums">
                      <?= count($classSummaryParts) > 0 ? e(implode(' · ', $classSummaryParts)) : 'Belum ada kelas target' ?>
                    </div>

                    <div class="h-2 w-full rounded-full bg-sky-100/80 overflow-hidden flex">
                      <?php if ($donePctEx > 0): ?>
                        <div class="relative h-full bg-gradient-to-r <?= e($accentEx) ?> cbtx-bar-shimmer" style="width: <?= $donePctEx ?>%"></div>
                      <?php endif; ?>
                      <?php if ($runPctEx > 0): ?>
                        <div class="relative h-full bg-gradient-to-r from-amber-400 to-orange-400 cbtx-bar-shimmer" style="width: <?= $runPctEx ?>%"></div>
                      <?php endif; ?>
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-slate-500 tabular-nums">
                      <span><?= (int)$ex['selesai'] ?> selesai · <?= (int)$ex['berjalan'] ?> berjalan · <?= (int)$ex['belum'] ?> belum</span>
                      <span class="font-mono shrink-0 ml-2"><?= e(cbt2FormatDateId($ex['tglMulai'])) ?></span>
                    </div>
                  </button>
                <?php endforeach; ?>
              </div>

              <!-- Mode Detail per Jadwal Terpilih -->
              <?php foreach ($scheduledExamStats as $ex):
                $isCurrentDetail = $activeSelectedJadwalId === (string)$ex['idJadwal'];
                $maxClassInExam = 1;
                foreach ($ex['classRows'] as $cr) {
                    if ($cr['jumlahSiswa'] > $maxClassInExam) {
                        $maxClassInExam = $cr['jumlahSiswa'];
                    }
                }
              ?>
                <div
                  data-sebaran-detail="<?= (int)$ex['idJadwal'] ?>"
                  class="space-y-2.5 <?= $isCurrentDetail ? '' : 'hidden' ?>"
                >
                  <div class="rounded-xl bg-gradient-to-r from-sky-50/80 to-teal-50/70 border border-sky-200/80 p-3 space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                      <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900 truncate">
                          <?= e($ex['namaMapel']) ?>
                        </div>
                        <div class="text-[11px] text-slate-600 tabular-nums mt-0.5">
                          <?= e($ex['kodeJenis']) ?> · <?= e(cbt2FormatDateId($ex['tglMulai'])) ?> s/d <?= e(cbt2FormatDateId($ex['tglSelesai'])) ?>
                        </div>
                      </div>
                      <span class="font-mono text-xs font-bold text-teal-800 tabular-nums shrink-0">
                        <?= (int)$ex['totalSiswa'] ?> siswa
                      </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-[11px] text-slate-600 tabular-nums">
                      <span><?= (int)$ex['selesai'] ?> selesai · <?= (int)$ex['berjalan'] ?> berjalan · <?= (int)$ex['belum'] ?> belum</span>
                      <button
                        type="button"
                        data-select-jadwal="ALL"
                        class="text-[11px] font-semibold text-teal-700 hover:underline shrink-0 cursor-pointer"
                      >
                        Semua Ujian
                      </button>
                    </div>
                  </div>

                  <?php if (count($ex['classRows']) === 0): ?>
                    <div class="py-5 px-3 text-center text-xs text-slate-500 bg-sky-50/50 rounded-xl border border-dashed border-sky-200">
                      Belum ada kelas yang dialokasikan pada ujian ini.
                    </div>
                  <?php else: ?>
                    <?php foreach ($ex['classRows'] as $cIdx => $cr):
                      $widthPct = $cr['jumlahSiswa'] > 0 ? max(8, (int)round(($cr['jumlahSiswa'] / $maxClassInExam) * 100)) : 0;
                      $grad = $barColors[$cIdx % count($barColors)];
                      $belumCls = max(0, $cr['jumlahSiswa'] - $cr['selesai'] - $cr['berjalan']);
                    ?>
                      <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs gap-2">
                          <span class="font-semibold text-slate-800 truncate"><?= e($cr['namaKelas']) ?></span>
                          <span class="font-mono font-bold text-slate-700 tabular-nums shrink-0">
                            <?= (int)$cr['jumlahSiswa'] ?> siswa
                          </span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-sky-100/80 overflow-hidden">
                          <?php if ($widthPct > 0): ?>
                            <div class="relative h-full rounded-full bg-gradient-to-r <?= e($grad) ?> cbtx-bar-shimmer" style="width: <?= $widthPct ?>%"></div>
                          <?php endif; ?>
                        </div>
                        <div class="text-[11px] text-slate-500 tabular-nums">
                          <?= (int)$cr['selesai'] ?> selesai · <?= (int)$cr['berjalan'] ?> berjalan · <?= $belumCls ?> belum
                        </div>
                      </div>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </section>
    </div>

    <!-- Pengumuman Terbaru -->
    <section class="relative bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
      <div class="cbtx-accent-strip h-1 w-full bg-gradient-to-r from-sky-400 via-indigo-400 to-teal-400"></div>
      <div class="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-sky-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-2">
            <i data-lucide="megaphone" class="w-4 h-4"></i>
          </span>
          <h2 class="font-display text-sm sm:text-base font-bold cbtx-panel-title">Pengumuman Terbaru</h2>
        </div>
        <a href="index.php?menu=ujian-cbt-2-pengumuman" class="text-xs font-semibold text-teal-700 hover:text-sky-800 hover:underline">
          Kelola Pengumuman
        </a>
      </div>
      <div class="p-3 sm:p-4 grid grid-cols-1 md:grid-cols-2 gap-3">
        <?php if (count($visiblePostsStaff) === 0): ?>
          <p class="text-xs text-slate-500 py-6 text-center md:col-span-2">Belum ada pengumuman.</p>
        <?php else: ?>
          <?php foreach ($visiblePostsStaff as $pIdx => $pItem):
            $pAuthor = (string)($dashProfileById[(string)($pItem['dari'] ?? '')]['nama_lengkap'] ?? 'Admin');
            $pAccent = $barColors[$pIdx % count($barColors)];
            $kRaw = strtolower(trim((string)($pItem['kepada'] ?? '')));
            $targetLbl = strpos($kRaw, 'guru') !== false ? 'Khusus Guru' : ((strpos($kRaw, 'siswa') !== false || strpos($kRaw, 'peserta') !== false) ? 'Khusus Siswa' : 'Semua Pengguna');
          ?>
            <div class="cbtx-card bg-gradient-to-b from-sky-50/55 to-white border border-sky-200/80 rounded-xl hover:border-teal-300">
              <div class="cbtx-accent-strip h-1 w-full bg-gradient-to-r <?= e($pAccent) ?>"></div>
              <div class="p-3.5">
                <div class="flex items-center justify-between gap-2 text-xs text-slate-500 mb-1">
                  <span class="cbtx-hover-text font-bold text-slate-800 truncate"><?= e($pAuthor) ?> · <span class="font-medium text-teal-700"><?= e($targetLbl) ?></span></span>
                  <span class="tabular-nums shrink-0"><?= e(cbt2FormatDateId((string)($pItem['tanggal'] ?? ''))) ?></span>
                </div>
                <p class="text-xs text-slate-700 leading-relaxed"><?= nl2br(e((string)($pItem['text'] ?? ''))) ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>
  </div>
<?php endif; ?>

<script>
  (function () {
    function updateCbt2Clock() {
      var timeEl = document.getElementById('cbt2-live-clock-time');
      var dateEl = document.getElementById('cbt2-live-clock-date');
      if (!timeEl) return;
      var now = new Date();
      try {
        timeEl.textContent = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        if (dateEl) {
          var dd = String(now.getDate()).padStart(2, '0');
          var mm = String(now.getMonth() + 1).padStart(2, '0');
          dateEl.textContent = dd + '-' + mm + '-' + now.getFullYear();
        }
      } catch (e) {}
    }
    updateCbt2Clock();
    setInterval(updateCbt2Clock, 1000);

    var sebaranSelect = document.getElementById('cbt2-sebaran-select');
    var viewAllEl = document.getElementById('cbt2-sebaran-view-all');
    var subtitleEl = document.getElementById('cbt2-sebaran-subtitle');
    var detailEls = document.querySelectorAll('[data-sebaran-detail]');

    function applySebaranFilter(val) {
      var nextVal = String(val || 'ALL');
      if (sebaranSelect && sebaranSelect.value !== nextVal) {
        sebaranSelect.value = nextVal;
      }
      if (viewAllEl) {
        viewAllEl.classList.toggle('hidden', nextVal !== 'ALL');
      }
      for (var i = 0; i < detailEls.length; i++) {
        var el = detailEls[i];
        var match = el.getAttribute('data-sebaran-detail') === nextVal;
        el.classList.toggle('hidden', !match);
      }
      if (subtitleEl) {
        if (nextVal === 'ALL') {
          subtitleEl.textContent = subtitleEl.getAttribute('data-default-subtitle') || '';
        } else if (sebaranSelect && sebaranSelect.selectedIndex >= 0) {
          var opt = sebaranSelect.options[sebaranSelect.selectedIndex];
          var sub = opt ? opt.getAttribute('data-subtitle') : '';
          if (sub) subtitleEl.textContent = sub;
        }
      }
    }

    if (sebaranSelect) {
      sebaranSelect.addEventListener('change', function () {
        applySebaranFilter(sebaranSelect.value);
      });
    }

    var jumpBtns = document.querySelectorAll('[data-select-jadwal]');
    for (var j = 0; j < jumpBtns.length; j++) {
      jumpBtns[j].addEventListener('click', function () {
        applySebaranFilter(this.getAttribute('data-select-jadwal') || 'ALL');
      });
    }
  })();
</script>
