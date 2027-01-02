<?php
declare(strict_types=1);

$today = todayIso();
$dayNamesId = [
    0 => 'Minggu',
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
];
$formattedToday = formatIndoDate($today);

$activeStudents = array_values(array_filter(
    $state['students'] ?? [],
    static fn (array $s): bool => strcasecmp(trim((string)($s['status'] ?? '')), 'Aktif') === 0
));
$todayAbsences = array_values(array_filter(
    $state['absences'] ?? [],
    static fn (array $a): bool => ($a['date'] ?? '') === $today
));
$dashMetrics = is_array($state['dashboardMetrics'] ?? null) ? $state['dashboardMetrics'] : null;
$todayFull = array_values(array_filter(
    $state['fullAttendance'] ?? [],
    static fn (array $f): bool => ($f['date'] ?? '') === $today
));
$pendingCurhatCount = $dashMetrics !== null
    ? (int)($dashMetrics['pendingCurhatCount'] ?? 0)
    : count(array_filter(
        $state['curhat'] ?? [],
        static fn (array $c): bool => ($c['status'] ?? '') === 'Menunggu'
    ));

$sakitCount = count(array_filter($todayAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Sakit'));
$izinCount = count(array_filter($todayAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Izin'));
$alphaCount = count(array_filter($todayAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Alpha'));

$uniqueAbsentMap = [];
foreach ($todayAbsences as $a) {
    $sid = trim((string)($a['studentId'] ?? ''));
    $key = $sid !== '' ? $sid : ((string)($a['classId'] ?? '') . '-' . (string)($a['id'] ?? ''));
    $uniqueAbsentMap[$key] = true;
}
$activeStudentsCount = count($activeStudents);
$presentTodayCount = max(0, $activeStudentsCount - count($uniqueAbsentMap));
$attendanceRate = $activeStudentsCount > 0
    ? max(0.0, min(100.0, round(($presentTodayCount / $activeStudentsCount) * 100, 1)))
    : 100.0;
$hasRateFraction = $activeStudentsCount > 0 && abs($attendanceRate - round($attendanceRate)) > 0.001;
$attendanceRateLabel = $hasRateFraction
    ? number_format($attendanceRate, 1, '.', '') . '%'
    : ((int)round($attendanceRate) . '%');

$ringRadius = 42;
$ringCircumference = 2 * M_PI * $ringRadius;
$ringDashOffset = $ringCircumference - ($attendanceRate / 100.0) * $ringCircumference;

$allowDashNav = static function (string $menu) use ($user): bool {
    return function_exists('isMenuAllowed') ? isMenuAllowed($user ?? null, $menu) : true;
};

$classMap = [];
foreach (($state['classes'] ?? []) as $c) {
    $classMap[(string)($c['id'] ?? '')] = $c;
}

$teacherByClassMap = [];
foreach (($state['homeroomTeachers'] ?? []) as $ht) {
    if (!empty($ht['classId'])) {
        $teacherByClassMap[(string)$ht['classId']] = (string)($ht['name'] ?? '');
    }
}

$classStats = [];
foreach (($state['classes'] ?? []) as $cls) {
    $cid = (string)($cls['id'] ?? '');
    $clsStudents = array_filter($activeStudents, static fn (array $s): bool => (string)($s['classId'] ?? '') === $cid);
    $absToday = array_filter($todayAbsences, static fn (array $a): bool => (string)($a['classId'] ?? '') === $cid);
    $sCnt = count(array_filter($absToday, static fn (array $a): bool => ($a['status'] ?? '') === 'Sakit'));
    $iCnt = count(array_filter($absToday, static fn (array $a): bool => ($a['status'] ?? '') === 'Izin'));
    $aCnt = count(array_filter($absToday, static fn (array $a): bool => ($a['status'] ?? '') === 'Alpha'));
    $isFullToday = count(array_filter($todayFull, static fn (array $f): bool => (string)($f['classId'] ?? '') === $cid)) > 0;
    $studentCnt = count($clsStudents);
    $absCnt = count($absToday);
    $absentPct = $studentCnt > 0 ? round(($absCnt / $studentCnt) * 100, 1) : 0;
    $waliName = ($teacherByClassMap[$cid] ?? '') !== '' ? $teacherByClassMap[$cid] : (trim((string)($cls['homeroomTeacher'] ?? '')) ?: '—');

    $classStats[] = [
        'cls' => $cls,
        'waliName' => $waliName,
        'studentCount' => $studentCnt,
        'absTodayCount' => $absCnt,
        'sCount' => $sCnt,
        'iCount' => $iCnt,
        'aCount' => $aCnt,
        'isFullToday' => $isFullToday,
        'absentPct' => $absentPct,
    ];
}

$classesWithAbsences = array_values(array_filter($classStats, static fn (array $item): bool => $item['absTodayCount'] > 0));
usort($classesWithAbsences, static function (array $a, array $b): int {
    if ($b['absTodayCount'] !== $a['absTodayCount']) {
        return $b['absTodayCount'] <=> $a['absTodayCount'];
    }
    if ($b['aCount'] !== $a['aCount']) {
        return $b['aCount'] <=> $a['aCount'];
    }
    return strnatcasecmp((string)($a['cls']['name'] ?? ''), (string)($b['cls']['name'] ?? ''));
});

$recordedClassesCount = count(array_filter($classStats, static fn (array $item): bool => $item['absTodayCount'] > 0 || $item['isFullToday']));
$unrecordedClassesCount = max(0, count($state['classes'] ?? []) - $recordedClassesCount);
$totalClassesCount = count($state['classes'] ?? []);
$totalTodayAbs = count($todayAbsences);
$totalFullArchive = $dashMetrics !== null
    ? (int)($dashMetrics['fullTotalArchive'] ?? 0)
    : count($state['fullAttendance'] ?? []);
$totalCurhatCount = $dashMetrics !== null
    ? (int)($dashMetrics['curhatTotalCount'] ?? 0)
    : count($state['curhat'] ?? []);

$parseGradeOrder = static function (string $label): int {
    $upper = strtoupper($label);
    if (preg_match('/\b(XII|XI|X|IX|VIII|VII)\b/', $upper, $m)) {
        $map = ['VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10, 'XI' => 11, 'XII' => 12];
        return $map[$m[1]] ?? 99;
    }
    if (preg_match('/\b(12|11|10|9|8|7)\b/', $upper, $m)) {
        return (int)$m[1];
    }
    return 999;
};

$studentSemAvg = [];
if ($dashMetrics !== null && is_array($dashMetrics['studentSemAvg'] ?? null)) {
    foreach ($dashMetrics['studentSemAvg'] as $sidKey => $avgVal) {
        $studentSemAvg[(string)$sidKey] = (float)$avgVal;
    }
} else {
    foreach (($state['semesterScores'] ?? []) as $sc) {
        $scores = array_values(array_map(
            'floatval',
            array_filter($sc['scores'] ?? [], static fn ($v): bool => is_numeric($v))
        ));
        if (count($scores) > 0) {
            $sid = (string)($sc['studentId'] ?? '');
            if ($sid !== '') {
                $studentSemAvg[$sid] = array_sum($scores) / count($scores);
            }
        }
    }
}

$gradeLevelList = [];
foreach (($state['classes'] ?? []) as $cls) {
    $gl = trim((string)($cls['gradeLevel'] ?? '')) ?: 'Lainnya';
    if (!in_array($gl, $gradeLevelList, true)) {
        $gradeLevelList[] = $gl;
    }
}
usort($gradeLevelList, static function (string $a, string $b) use ($parseGradeOrder): int {
    $diff = $parseGradeOrder($a) - $parseGradeOrder($b);
    if ($diff !== 0) {
        return $diff;
    }
    return strnatcasecmp($a, $b);
});

$absenceRankingsByGradePHP = [];
foreach ($gradeLevelList as $lvl) {
    $lvlAbsent = array_values(array_filter(
        $classesWithAbsences,
        static fn (array $item): bool => (trim((string)($item['cls']['gradeLevel'] ?? '')) ?: 'Lainnya') === $lvl
    ));
    $topClasses = array_slice($lvlAbsent, 0, 5);
    $totalAbsentLvl = array_sum(array_map(static fn (array $item): int => (int)$item['absTodayCount'], $lvlAbsent));
    $maxAbsentLvl = count($topClasses) > 0 ? max(1, (int)$topClasses[0]['absTodayCount']) : 1;
    $absenceRankingsByGradePHP[] = [
        'level' => $lvl,
        'topClasses' => $topClasses,
        'totalAbsent' => $totalAbsentLvl,
        'maxAbsent' => $maxAbsentLvl,
    ];
}

$gradeLevelRankingsPHP = [];
foreach ($gradeLevelList as $lvl) {
    $lvlClassIds = [];
    foreach (($state['classes'] ?? []) as $cls) {
        if ((trim((string)($cls['gradeLevel'] ?? '')) ?: 'Lainnya') === $lvl) {
            $lvlClassIds[] = (string)($cls['id'] ?? '');
        }
    }
    $lvlStudents = array_values(array_filter(
        $activeStudents,
        static fn (array $s): bool => in_array((string)($s['classId'] ?? ''), $lvlClassIds, true)
    ));
    $stuRankList = [];
    foreach ($lvlStudents as $stu) {
        $sid = (string)($stu['id'] ?? '');
        $avg = $studentSemAvg[$sid] ?? 0.0;
        if ($avg > 0) {
            $stuRankList[] = [
                'stu' => $stu,
                'clsName' => $classMap[(string)($stu['classId'] ?? '')]['name'] ?? 'Kelas',
                'avg' => $avg,
            ];
        }
    }
    usort($stuRankList, static fn (array $a, array $b): int => $b['avg'] <=> $a['avg']);
    $top5 = array_slice($stuRankList, 0, 5);
    if (count($top5) > 0) {
        $gradeLevelRankingsPHP[] = ['level' => $lvl, 'topStudents' => $top5];
    }
}

$studentPoints = [];
$studentIncidents = [];
if ($dashMetrics !== null && is_array($dashMetrics['disciplineAgg'] ?? null)) {
    foreach ($dashMetrics['disciplineAgg'] as $sidKey => $agg) {
        $sidStr = (string)$sidKey;
        if ($sidStr !== '' && is_array($agg)) {
            $studentPoints[$sidStr] = (int)($agg['points'] ?? 0);
            $studentIncidents[$sidStr] = (int)($agg['incidents'] ?? 0);
        }
    }
} else {
    foreach (($state['disciplineRecords'] ?? []) as $dr) {
        $sid = (string)($dr['studentId'] ?? '');
        if ($sid !== '') {
            $studentPoints[$sid] = ($studentPoints[$sid] ?? 0) + (int)($dr['points'] ?? 0);
            $studentIncidents[$sid] = ($studentIncidents[$sid] ?? 0) + 1;
        }
    }
}

$topViolationByGradeLevel = [];
$hasAnyViolations = false;
foreach ($gradeLevelList as $lvl) {
    $clsIdsInLevel = [];
    foreach (($state['classes'] ?? []) as $c) {
        if ((trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya') === $lvl) {
            $clsIdsInLevel[(string)($c['id'] ?? '')] = true;
        }
    }
    $violators = [];
    $totalPtsLevel = 0;
    foreach ($activeStudents as $stu) {
        if (!isset($clsIdsInLevel[(string)($stu['classId'] ?? '')])) {
            continue;
        }
        $sid = (string)($stu['id'] ?? '');
        $pts = $studentPoints[$sid] ?? 0;
        if ($pts > 0) {
            $totalPtsLevel += $pts;
            $violators[] = [
                'stu' => $stu,
                'clsName' => $classMap[(string)($stu['classId'] ?? '')]['name'] ?? 'Kelas',
                'points' => $pts,
                'incidents' => $studentIncidents[$sid] ?? 0,
            ];
        }
    }
    usort($violators, static function (array $a, array $b): int {
        if ($b['points'] !== $a['points']) {
            return $b['points'] <=> $a['points'];
        }
        if ($b['incidents'] !== $a['incidents']) {
            return $b['incidents'] <=> $a['incidents'];
        }
        return strnatcasecmp((string)($a['stu']['name'] ?? ''), (string)($b['stu']['name'] ?? ''));
    });
    if (count($violators) > 0) {
        $hasAnyViolations = true;
    }
    $top5 = [];
    foreach (array_slice($violators, 0, 5) as $idx => $item) {
        $item['rank'] = $idx + 1;
        $top5[] = $item;
    }
    $topViolationByGradeLevel[] = [
        'level' => $lvl,
        'topStudents' => $top5,
        'violatorCount' => count($violators),
        'totalPoints' => $totalPtsLevel,
        'maxPoints' => count($top5) > 0 ? max(1, (int)$top5[0]['points']) : 1,
    ];
}

$quickActions = array_values(array_filter([
    [
        'menu' => 'absensi-status-hari-ini',
        'label' => 'Status Kelas',
        'desc' => 'Pantau harian',
        'icon' => 'calendar-check-2',
        'surface' => 'bg-gradient-to-br from-sky-50/90 via-white to-indigo-50/90 border-sky-200/85',
        'iconBg' => 'from-sky-500 to-indigo-600',
        'hoverRing' => 'hover:border-sky-400 focus-visible:border-sky-400 hover:shadow-[0_12px_24px_-10px_rgba(14,165,233,0.38)]',
        'themeClass' => 'dx-dock-sky',
        'anim' => 'dx-icon-bob-1',
    ],
    [
        'menu' => 'absensi-ketidakhadiran',
        'label' => 'Catat Absensi',
        'desc' => 'Sakit, izin, alpha',
        'icon' => 'clipboard-check',
        'surface' => 'bg-gradient-to-br from-amber-50/90 via-white to-orange-50/90 border-amber-200/85',
        'iconBg' => 'from-amber-400 to-orange-500',
        'hoverRing' => 'hover:border-amber-400 focus-visible:border-amber-400 hover:shadow-[0_12px_24px_-10px_rgba(245,158,11,0.38)]',
        'themeClass' => 'dx-dock-amber',
        'anim' => 'dx-icon-bob-2',
    ],
    [
        'menu' => 'absensi-masuk-semua',
        'label' => 'Masuk Semua',
        'desc' => 'Hadir penuh 100%',
        'icon' => 'check-circle-2',
        'surface' => 'bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/90 border-emerald-200/85',
        'iconBg' => 'from-emerald-500 to-teal-600',
        'hoverRing' => 'hover:border-emerald-400 focus-visible:border-emerald-400 hover:shadow-[0_12px_24px_-10px_rgba(16,185,129,0.38)]',
        'themeClass' => 'dx-dock-emerald',
        'anim' => 'dx-icon-bob-3',
    ],
    [
        'menu' => 'jadwal',
        'label' => 'Jadwal KBM',
        'desc' => 'Kolom mingguan',
        'icon' => 'calendar-days',
        'surface' => 'bg-gradient-to-br from-cyan-50/90 via-white to-blue-50/90 border-cyan-200/85',
        'iconBg' => 'from-cyan-500 to-blue-600',
        'hoverRing' => 'hover:border-cyan-400 focus-visible:border-cyan-400 hover:shadow-[0_12px_24px_-10px_rgba(6,182,212,0.38)]',
        'themeClass' => 'dx-dock-cyan',
        'anim' => 'dx-icon-bob-1',
    ],
    [
        'menu' => 'raport-semester-peringkat',
        'label' => 'Peringkat',
        'desc' => 'Raport semester',
        'icon' => 'trophy',
        'surface' => 'bg-gradient-to-br from-violet-50/90 via-white to-fuchsia-50/90 border-violet-200/85',
        'iconBg' => 'from-violet-500 to-fuchsia-600',
        'hoverRing' => 'hover:border-violet-400 focus-visible:border-violet-400 hover:shadow-[0_12px_24px_-10px_rgba(139,92,246,0.38)]',
        'themeClass' => 'dx-dock-violet',
        'anim' => 'dx-icon-bob-2',
    ],
    [
        'menu' => 'curhat-daftar',
        'label' => 'Ruang Curhat',
        'desc' => 'Aspirasi siswa',
        'icon' => 'message-square-heart',
        'surface' => 'bg-gradient-to-br from-rose-50/90 via-white to-pink-50/90 border-rose-200/85',
        'iconBg' => 'from-rose-500 to-pink-600',
        'hoverRing' => 'hover:border-rose-400 focus-visible:border-rose-400 hover:shadow-[0_12px_24px_-10px_rgba(244,63,94,0.38)]',
        'themeClass' => 'dx-dock-rose',
        'anim' => 'dx-icon-bob-3',
    ],
], static fn (array $item): bool => $allowDashNav($item['menu'])));

$rankStyles = [
    [
        'surface' => 'bg-gradient-to-br from-sky-50/90 via-white to-amber-50/70 border-amber-200/90 hover:border-amber-300',
        'medal' => 'bg-gradient-to-br from-amber-300 via-amber-400 to-yellow-400 text-amber-950 shadow-xs',
        'bar' => 'from-amber-300 via-amber-400 to-teal-400',
        'score' => 'text-amber-700',
        'topLine' => 'from-amber-300 via-sky-300 to-teal-300',
    ],
    [
        'surface' => 'bg-gradient-to-br from-sky-50/85 via-white to-cyan-50/65 border-sky-200/90 hover:border-sky-300',
        'medal' => 'bg-gradient-to-br from-sky-500 to-cyan-500 text-white shadow-xs',
        'bar' => 'from-sky-400 to-cyan-400',
        'score' => 'text-sky-700',
        'topLine' => 'from-sky-300 to-cyan-400',
    ],
    [
        'surface' => 'bg-gradient-to-br from-teal-50/80 via-white to-emerald-50/60 border-teal-200/90 hover:border-teal-300',
        'medal' => 'bg-gradient-to-br from-teal-500 to-emerald-500 text-white shadow-xs',
        'bar' => 'from-teal-400 to-emerald-400',
        'score' => 'text-teal-700',
        'topLine' => 'from-teal-300 to-emerald-400',
    ],
    [
        'surface' => 'bg-gradient-to-br from-indigo-50/65 via-white to-sky-50/55 border-indigo-200/80 hover:border-indigo-300',
        'medal' => 'bg-gradient-to-br from-indigo-400 to-sky-500 text-white',
        'bar' => 'from-indigo-300 to-sky-400',
        'score' => 'text-indigo-700',
        'topLine' => 'from-indigo-300 to-sky-400',
    ],
    [
        'surface' => 'bg-gradient-to-br from-slate-50/90 via-white to-cyan-50/50 border-slate-200/90 hover:border-cyan-300',
        'medal' => 'bg-gradient-to-br from-cyan-500 to-blue-500 text-white',
        'bar' => 'from-cyan-300 to-blue-400',
        'score' => 'text-cyan-700',
        'topLine' => 'from-cyan-300 to-blue-400',
    ],
];

$dashAutoBackup = is_array($state['autoBackupSettings'] ?? null) ? $state['autoBackupSettings'] : [];
$showDashBackupBadge = (($isAdmin ?? false) || (($user['role'] ?? '') === 'admin')) && !empty($dashAutoBackup['enabled']);
$isDashBackupConnected = ($dashAutoBackup['connectionStatus'] ?? 'disconnected') === 'connected';
$heroSubtitleText = $role === 'guru'
    ? 'Ringkasan Operasional Kelas, Absensi & Penilaian'
    : 'Selamat Datang di Portal Belajar & Ruang Aman Siswa';
?>

<style>
  @keyframes dxFadeUp {
    from { opacity: 0; transform: translate3d(0, 18px, 0) scale(0.985); }
    to { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
  }
  @keyframes dxAuroraShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }
  @keyframes dxOrbDriftA {
    0% { transform: translate3d(0, 0, 0) scale(1); opacity: 0.42; }
    50% { transform: translate3d(28px, -20px, 0) scale(1.12); opacity: 0.62; }
    100% { transform: translate3d(-12px, 16px, 0) scale(0.96); opacity: 0.38; }
  }
  @keyframes dxOrbDriftB {
    0% { transform: translate3d(0, 0, 0) scale(1.04); opacity: 0.36; }
    50% { transform: translate3d(-26px, 18px, 0) scale(0.92); opacity: 0.56; }
    100% { transform: translate3d(16px, -14px, 0) scale(1.1); opacity: 0.4; }
  }
  @keyframes dxTextFlow {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }
  @keyframes dxKineticFloat {
    0%, 100% { transform: translate3d(0, 0, 0); }
    25% { transform: translate3d(4px, -2px, 0); }
    50% { transform: translate3d(8px, 0, 0); }
    75% { transform: translate3d(4px, 2px, 0); }
  }
  @keyframes dxMarqueeGlide {
    0% { transform: translate3d(0, 0, 0); }
    100% { transform: translate3d(-50%, 0, 0); }
  }
  @keyframes dxIconBob {
    0%, 100% { transform: translate3d(0, 0, 0) rotate(0deg); }
    50% { transform: translate3d(0, -3.5px, 0) rotate(4deg); }
  }
  @keyframes dxIconTilt {
    0%, 100% { transform: rotate(0deg) scale(1); }
    25% { transform: rotate(-6deg) scale(1.05); }
    75% { transform: rotate(6deg) scale(1.05); }
  }
  @keyframes dxCrownFloat {
    0%, 100% { transform: translate3d(0, 0, 0) rotate(-6deg); }
    50% { transform: translate3d(0, -2.5px, 0) rotate(6deg); }
  }
  @keyframes dxBarGrow {
    from { transform: scaleX(0); }
    to { transform: scaleX(1); }
  }
  @keyframes dxBarShimmer {
    0% { transform: translate3d(-120%, 0, 0); }
    100% { transform: translate3d(220%, 0, 0); }
  }
  @keyframes dxTopAccentSweep {
    0% { background-position: 0% 50%; }
    100% { background-position: 200% 50%; }
  }
  @keyframes dxHaloBreath {
    0%, 100% { opacity: 0.35; transform: scale(0.95); }
    50% { opacity: 0.7; transform: scale(1.05); }
  }
  @keyframes dxScanLine {
    0% { transform: translate3d(-100%, 0, 0); }
    100% { transform: translate3d(300%, 0, 0); }
  }

  .dx-fade { animation: dxFadeUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .dx-d1 { animation-delay: 55ms; }
  .dx-d2 { animation-delay: 115ms; }
  .dx-d3 { animation-delay: 175ms; }
  .dx-d4 { animation-delay: 235ms; }
  .dx-d5 { animation-delay: 295ms; }

  .dx-hero-bg {
    background: linear-gradient(125deg, #0b1224 0%, #162447 32%, #1b2a5c 62%, #0f3b4c 100%);
    background-size: 260% 260%;
    animation: dxAuroraShift 14s ease-in-out infinite;
  }
  .dx-hero-grid {
    background-image:
      linear-gradient(to right, rgba(255, 255, 255, 0.045) 1px, transparent 1px),
      linear-gradient(to bottom, rgba(255, 255, 255, 0.045) 1px, transparent 1px);
    background-size: 32px 32px;
  }
  .dx-orb-a { animation: dxOrbDriftA 10s ease-in-out infinite alternate; }
  .dx-orb-b { animation: dxOrbDriftB 12s ease-in-out infinite alternate; }

  .dx-kinetic-title {
    background: linear-gradient(90deg, #ffffff 0%, #6ee7b7 22%, #7dd3fc 48%, #fde68a 74%, #f9a8d4 92%, #ffffff 100%);
    background-size: 240% 240%;
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    animation: dxTextFlow 7s linear infinite, dxKineticFloat 5.5s ease-in-out infinite;
    text-wrap: balance;
  }

  .dx-marquee-viewport {
    mask-image: linear-gradient(to right, transparent 0%, black 8%, black 92%, transparent 100%);
    -webkit-mask-image: linear-gradient(to right, transparent 0%, black 8%, black 92%, transparent 100%);
  }
  .dx-marquee-track {
    display: flex;
    width: max-content;
    animation: dxMarqueeGlide 22s linear infinite;
  }
  .dx-marquee-viewport:hover .dx-marquee-track {
    animation-play-state: paused;
  }

  .dx-icon-hero { animation: dxIconTilt 5s ease-in-out infinite; }
  .dx-icon-bob-1 { animation: dxIconBob 3.4s ease-in-out infinite; }
  .dx-icon-bob-2 { animation: dxIconBob 4.1s ease-in-out infinite 0.5s; }
  .dx-icon-bob-3 { animation: dxIconBob 3.7s ease-in-out infinite 1s; }
  .dx-crown-float { animation: dxCrownFloat 2.8s ease-in-out infinite; }

  .dx-accent-strip {
    background-size: 200% 100%;
    animation: dxTopAccentSweep 6s linear infinite;
  }
  .dx-bar-grow { transform-origin: left center; animation: dxBarGrow 0.75s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .dx-bar-shimmer::after {
    content: "";
    position: absolute;
    inset: 0;
    width: 45%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.45), transparent);
    animation: dxBarShimmer 2.8s ease-in-out infinite;
    pointer-events: none;
  }
  .dx-ring-halo { animation: dxHaloBreath 4.2s ease-in-out infinite; }
  .dx-scan-line { animation: dxScanLine 4.6s ease-in-out infinite; }

  .dx-kpi-card, .dx-dock-card {
    position: relative;
    overflow: hidden;
    transition: transform 220ms cubic-bezier(0.16, 1, 0.3, 1), box-shadow 240ms ease, border-color 220ms ease, background-color 220ms ease;
  }
  .dx-kpi-card::after, .dx-dock-card::after {
    content: "";
    position: absolute;
    inset: 0;
    width: 55%;
    background: linear-gradient(105deg, transparent 20%, rgba(255, 255, 255, 0.65) 50%, transparent 80%);
    transform: translate3d(-140%, 0, 0) skewX(-18deg);
    transition: transform 520ms cubic-bezier(0.16, 1, 0.3, 1);
    pointer-events: none;
  }
  .dx-kpi-card:hover, .dx-kpi-card:focus-visible, .dx-kpi-card:active,
  .dx-dock-card:hover, .dx-dock-card:focus-visible, .dx-dock-card:active {
    transform: translate3d(0, -4px, 0);
  }
  .dx-kpi-card:hover::after, .dx-kpi-card:focus-visible::after, .dx-kpi-card:active::after,
  .dx-dock-card:hover::after, .dx-dock-card:focus-visible::after, .dx-dock-card:active::after {
    transform: translate3d(260%, 0, 0) skewX(-18deg);
  }
  .dx-kpi-card:hover .dx-kpi-icon, .dx-kpi-card:focus-visible .dx-kpi-icon, .dx-kpi-card:active .dx-kpi-icon,
  .dx-dock-card:hover .dx-dock-icon, .dx-dock-card:focus-visible .dx-dock-icon, .dx-dock-card:active .dx-dock-icon {
    transform: scale(1.12) rotate(-6deg);
  }
  .dx-kpi-icon, .dx-dock-icon { transition: transform 260ms cubic-bezier(0.16, 1, 0.3, 1); }
  .dx-kpi-label, .dx-kpi-sub, .dx-dock-label, .dx-dock-desc { transition: color 220ms ease; }
  .dx-kpi-card:hover .dx-kpi-val, .dx-kpi-card:focus-visible .dx-kpi-val, .dx-kpi-card:active .dx-kpi-val,
  .dx-dock-card:hover .dx-dock-label, .dx-dock-card:focus-visible .dx-dock-label, .dx-dock-card:active .dx-dock-label {
    background-size: 220% 220%;
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent !important;
    animation: dxTextFlow 2.6s linear infinite;
  }
  .dx-kpi-indigo:hover .dx-kpi-label, .dx-kpi-indigo:focus-visible .dx-kpi-label, .dx-kpi-indigo:active .dx-kpi-label { color: #3730a3; }
  .dx-kpi-indigo:hover .dx-kpi-val, .dx-kpi-indigo:focus-visible .dx-kpi-val, .dx-kpi-indigo:active .dx-kpi-val { background-image: linear-gradient(90deg, #4f46e5, #0284c7, #7c3aed, #4f46e5); }
  .dx-kpi-indigo:hover .dx-kpi-sub, .dx-kpi-indigo:focus-visible .dx-kpi-sub, .dx-kpi-indigo:active .dx-kpi-sub { color: #4f46e5; font-weight: 600; }
  .dx-kpi-amber:hover .dx-kpi-label, .dx-kpi-amber:focus-visible .dx-kpi-label, .dx-kpi-amber:active .dx-kpi-label { color: #b45309; }
  .dx-kpi-amber:hover .dx-kpi-val, .dx-kpi-amber:focus-visible .dx-kpi-val, .dx-kpi-amber:active .dx-kpi-val { background-image: linear-gradient(90deg, #d97706, #ea580c, #e11d48, #d97706); }
  .dx-kpi-amber:hover .dx-kpi-sub, .dx-kpi-amber:focus-visible .dx-kpi-sub, .dx-kpi-amber:active .dx-kpi-sub { color: #c2410c; font-weight: 600; }
  .dx-kpi-emerald:hover .dx-kpi-label, .dx-kpi-emerald:focus-visible .dx-kpi-label, .dx-kpi-emerald:active .dx-kpi-label { color: #047857; }
  .dx-kpi-emerald:hover .dx-kpi-val, .dx-kpi-emerald:focus-visible .dx-kpi-val, .dx-kpi-emerald:active .dx-kpi-val { background-image: linear-gradient(90deg, #059669, #0d9488, #0284c7, #059669); }
  .dx-kpi-emerald:hover .dx-kpi-sub, .dx-kpi-emerald:focus-visible .dx-kpi-sub, .dx-kpi-emerald:active .dx-kpi-sub { color: #059669; font-weight: 600; }
  .dx-kpi-rose:hover .dx-kpi-label, .dx-kpi-rose:focus-visible .dx-kpi-label, .dx-kpi-rose:active .dx-kpi-label { color: #be123c; }
  .dx-kpi-rose:hover .dx-kpi-val, .dx-kpi-rose:focus-visible .dx-kpi-val, .dx-kpi-rose:active .dx-kpi-val { background-image: linear-gradient(90deg, #e11d48, #db2777, #9333ea, #e11d48); }
  .dx-kpi-rose:hover .dx-kpi-sub, .dx-kpi-rose:focus-visible .dx-kpi-sub, .dx-kpi-rose:active .dx-kpi-sub { color: #e11d48; font-weight: 600; }
  .dx-dock-sky:hover .dx-dock-label, .dx-dock-sky:focus-visible .dx-dock-label, .dx-dock-sky:active .dx-dock-label { background-image: linear-gradient(90deg, #0284c7, #4f46e5, #06b6d4, #0284c7); }
  .dx-dock-sky:hover .dx-dock-desc, .dx-dock-sky:focus-visible .dx-dock-desc, .dx-dock-sky:active .dx-dock-desc { color: #0369a1; font-weight: 600; }
  .dx-dock-amber:hover .dx-dock-label, .dx-dock-amber:focus-visible .dx-dock-label, .dx-dock-amber:active .dx-dock-label { background-image: linear-gradient(90deg, #d97706, #ea580c, #dc2626, #d97706); }
  .dx-dock-amber:hover .dx-dock-desc, .dx-dock-amber:focus-visible .dx-dock-desc, .dx-dock-amber:active .dx-dock-desc { color: #c2410c; font-weight: 600; }
  .dx-dock-emerald:hover .dx-dock-label, .dx-dock-emerald:focus-visible .dx-dock-label, .dx-dock-emerald:active .dx-dock-label { background-image: linear-gradient(90deg, #059669, #0d9488, #16a34a, #059669); }
  .dx-dock-emerald:hover .dx-dock-desc, .dx-dock-emerald:focus-visible .dx-dock-desc, .dx-dock-emerald:active .dx-dock-desc { color: #047857; font-weight: 600; }
  .dx-dock-cyan:hover .dx-dock-label, .dx-dock-cyan:focus-visible .dx-dock-label, .dx-dock-cyan:active .dx-dock-label { background-image: linear-gradient(90deg, #0891b2, #2563eb, #4f46e5, #0891b2); }
  .dx-dock-cyan:hover .dx-dock-desc, .dx-dock-cyan:focus-visible .dx-dock-desc, .dx-dock-cyan:active .dx-dock-desc { color: #0e7490; font-weight: 600; }
  .dx-dock-violet:hover .dx-dock-label, .dx-dock-violet:focus-visible .dx-dock-label, .dx-dock-violet:active .dx-dock-label { background-image: linear-gradient(90deg, #7c3aed, #c026d3, #db2777, #7c3aed); }
  .dx-dock-violet:hover .dx-dock-desc, .dx-dock-violet:focus-visible .dx-dock-desc, .dx-dock-violet:active .dx-dock-desc { color: #7e22ce; font-weight: 600; }
  .dx-dock-rose:hover .dx-dock-label, .dx-dock-rose:focus-visible .dx-dock-label, .dx-dock-rose:active .dx-dock-label { background-image: linear-gradient(90deg, #e11d48, #db2777, #ea580c, #e11d48); }
  .dx-dock-rose:hover .dx-dock-desc, .dx-dock-rose:focus-visible .dx-dock-desc, .dx-dock-rose:active .dx-dock-desc { color: #be123c; font-weight: 600; }
  @keyframes dxStatTitleDrift {
    0%, 100% { transform: translate3d(0, 0, 0); }
    50% { transform: translate3d(5px, 0, 0); }
  }
  @keyframes dxStatOrbFloat {
    0% { transform: translate3d(-16px, 0, 0) scale(0.95); opacity: 0.28; }
    50% { transform: translate3d(28px, -4px, 0) scale(1.12); opacity: 0.55; }
    100% { transform: translate3d(-16px, 0, 0) scale(0.95); opacity: 0.28; }
  }
  @keyframes dxStatScan {
    0% { transform: translate3d(-120%, 0, 0); }
    100% { transform: translate3d(320%, 0, 0); }
  }
  .dx-stat-header {
    position: relative;
    overflow: hidden;
    background-size: 260% 260%;
    animation: dxAuroraShift 11s ease-in-out infinite;
  }
  .dx-stat-header-indigo { background-image: linear-gradient(120deg, #0f172a 0%, #1e1b4b 35%, #1d4ed8 65%, #0f172a 100%); }
  .dx-stat-header-emerald { background-image: linear-gradient(120deg, #042f2e 0%, #064e3b 35%, #0d9488 68%, #0f172a 100%); }
  .dx-stat-header-amber {
    background-image: linear-gradient(120deg, #dff3ff 0%, #d2f7ef 32%, #e6e9ff 66%, #d9f9f6 100%);
    background-size: 240% 240%;
    animation-duration: 12s;
    border-bottom: 1px solid rgba(125, 211, 252, 0.55);
  }
  .dx-stat-header-rose {
    background-image: linear-gradient(120deg, #e5f3ff 0%, #eee8ff 34%, #fceaf5 68%, #e2f7f5 100%);
    background-size: 240% 240%;
    animation-duration: 12s;
    border-bottom: 1px solid rgba(196, 181, 253, 0.52);
  }
  .dx-stat-orb { animation: dxStatOrbFloat 8.5s ease-in-out infinite; }
  .dx-stat-scan { animation: dxStatScan 4.2s ease-in-out infinite; }
  .dx-stat-title {
    background-size: 240% 240%;
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    display: inline-block;
    animation: dxTextFlow 6.5s linear infinite, dxStatTitleDrift 5s ease-in-out infinite;
  }
  .dx-stat-title-indigo { background-image: linear-gradient(90deg, #ffffff 0%, #7dd3fc 32%, #a5b4fc 64%, #ffffff 100%); }
  .dx-stat-title-emerald { background-image: linear-gradient(90deg, #ffffff 0%, #6ee7b7 35%, #5eead4 68%, #ffffff 100%); }
  .dx-stat-title-amber { background-image: linear-gradient(90deg, #0c4a6e 0%, #0f766e 36%, #2563eb 70%, #0c4a6e 100%); }
  .dx-stat-title-rose { background-image: linear-gradient(90deg, #312e81 0%, #6d28d9 38%, #be185d 72%, #312e81 100%); }
  .dx-stat-body {
    background-size: 220% 220%;
    animation: dxAuroraShift 14s ease-in-out infinite;
  }
  .dx-stat-body-indigo { background-image: linear-gradient(135deg, #e0e7ff 0%, #eff6ff 34%, #e0f2fe 68%, #f5f3ff 100%); }
  .dx-stat-body-emerald { background-image: linear-gradient(135deg, #d1fae5 0%, #ecfdf5 35%, #ccfbf1 68%, #e0f2fe 100%); }
  .dx-stat-body-amber { background-image: linear-gradient(135deg, #f0f9ff 0%, #f4fffe 35%, #eef4ff 68%, #f2fbf8 100%); animation-duration: 16s; }
  .dx-stat-body-rose { background-image: linear-gradient(135deg, #f6f4ff 0%, #f1f9ff 36%, #fdf4fa 70%, #f2fbf9 100%); animation-duration: 16s; }

  @media (prefers-reduced-motion: reduce) {
    .dx-fade, .dx-hero-bg, .dx-orb-a, .dx-orb-b, .dx-kinetic-title,
    .dx-marquee-track, .dx-icon-hero, .dx-icon-bob-1, .dx-icon-bob-2,
    .dx-icon-bob-3, .dx-crown-float, .dx-accent-strip, .dx-bar-grow,
    .dx-bar-shimmer::after, .dx-ring-halo, .dx-scan-line,
    .dx-stat-header, .dx-stat-orb, .dx-stat-scan, .dx-stat-title, .dx-stat-body,
    .dx-kpi-card:hover .dx-kpi-val, .dx-dock-card:hover .dx-dock-label {
      animation: none !important;
    }
    .dx-kpi-card, .dx-kpi-card::after, .dx-kpi-icon,
    .dx-dock-card, .dx-dock-card::after, .dx-dock-icon,
    .dx-kpi-label, .dx-kpi-sub, .dx-dock-label, .dx-dock-desc {
      transition: none !important;
    }
    .dx-kpi-card:hover, .dx-kpi-card:focus-visible, .dx-kpi-card:active,
    .dx-kpi-card:hover .dx-kpi-icon,
    .dx-dock-card:hover, .dx-dock-card:focus-visible, .dx-dock-card:active,
    .dx-dock-card:hover .dx-dock-icon {
      transform: none !important;
    }
    .dx-kinetic-title, .dx-stat-title {
      color: #ffffff;
      background: none;
      -webkit-background-clip: initial;
    }
    .dx-stat-title-amber {
      color: #0c4a6e;
    }
    .dx-stat-title-rose {
      color: #312e81;
    }
  }
</style>

<div class="space-y-4 sm:space-y-5">
  <!-- ==================== HERO SHOWCASE (MIDNIGHT AURORA) ==================== -->
  <section class="relative overflow-hidden rounded-3xl dx-hero-bg text-white shadow-[0_18px_45px_-18px_rgba(15,23,42,0.55)] dx-fade">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 dx-hero-grid"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -right-20 -top-20 w-80 h-80 rounded-full bg-cyan-400/25 blur-3xl dx-orb-a"></div>
    <div aria-hidden="true" class="pointer-events-none absolute left-1/3 -bottom-28 w-72 h-72 rounded-full bg-violet-500/30 blur-3xl dx-orb-b"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -left-16 top-10 w-60 h-60 rounded-full bg-emerald-400/20 blur-3xl dx-orb-a"></div>

    <!-- Animated luminous hairline along bottom -->
    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-[2px] overflow-hidden bg-white/10">
      <div class="h-full w-1/3 bg-gradient-to-r from-transparent via-emerald-300 to-transparent dx-scan-line"></div>
    </div>

    <div class="relative p-5 sm:p-6 lg:p-7 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-6">
      <!-- Left Editorial Column -->
      <div class="min-w-0 flex-1 space-y-3">
        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-sky-200/90">
          <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-400 via-cyan-400 to-indigo-500 text-slate-950 shadow-lg dx-icon-hero shrink-0">
            <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
          </span>
          <span class="font-semibold text-white/95">
            <?= $role === 'guru' ? 'Workspace Administrasi Guru' : 'Portal Belajar Siswa' ?>
          </span>
          <span aria-hidden="true" class="text-white/35">·</span>
          <span class="text-sky-100/85 tabular-nums"><?= e($formattedToday) ?></span>
          <?php if ($showDashBackupBadge): ?>
            <span aria-hidden="true" class="text-white/35">·</span>
            <?php if ($isDashBackupConnected): ?>
              <span role="status" title="<?= e((string)($dashAutoBackup['lastStatusMessage'] ?? 'Backup Otomatis Terhubung')) ?>" class="inline-flex items-center gap-1 text-emerald-300 font-semibold">
                <i data-lucide="wifi" class="w-3.5 h-3.5 shrink-0"></i>
                <span>Backup Terhubung</span>
              </span>
            <?php else: ?>
              <span role="status" title="<?= e((string)($dashAutoBackup['lastStatusMessage'] ?? 'Backup Otomatis Terputus Hubungan')) ?>" class="inline-flex items-center gap-1 text-amber-300 font-semibold">
                <i data-lucide="wifi-off" class="w-3.5 h-3.5 shrink-0"></i>
                <span>Backup Terputus</span>
              </span>
            <?php endif; ?>
          <?php endif; ?>
        </div>

        <!-- Animated Kinetic Title -->
        <div class="space-y-1.5">
          <h2 class="text-2xl sm:text-3xl lg:text-[34px] font-extrabold tracking-tight leading-[1.15] dx-kinetic-title">
            <?= e($heroSubtitleText) ?>
          </h2>

          <!-- Smooth Moving Animated Ribbon -->
          <div class="dx-marquee-viewport overflow-hidden py-1 border-y border-white/10" aria-label="<?= e($heroSubtitleText) ?>">
            <div class="dx-marquee-track text-xs font-medium tracking-wide text-emerald-200/90">
              <?php for ($mq = 0; $mq < 6; $mq++): ?>
                <span class="inline-flex items-center gap-2.5 pr-8 whitespace-nowrap shrink-0">
                  <i data-lucide="activity" class="w-3.5 h-3.5 text-cyan-300 shrink-0"></i>
                  <span><?= e($heroSubtitleText) ?></span>
                  <span aria-hidden="true" class="text-amber-300/75">•</span>
                  <span class="text-sky-200/85">Pantau Harian &amp; Rekap Nilai Semester</span>
                  <span aria-hidden="true" class="text-amber-300/75">•</span>
                </span>
              <?php endfor; ?>
            </div>
          </div>
        </div>

        <p class="text-xs sm:text-sm text-slate-200/85 leading-relaxed max-w-2xl">
          <?= $role === 'guru'
            ? 'Kelola kehadiran harian, arsip kelas masuk penuh, jadwal KBM mingguan, peringkat raport semester, catatan kedisiplinan, serta ruang aspirasi siswa dari satu kendali terpadu.'
            : 'Akses modul pembelajaran terbaru dari guru mata pelajaran dan sampaikan cerita atau kendala belajarmu secara aman melalui Ruang Curhat Siswa.' ?>
        </p>

        <!-- Primary Inline Hero Controls -->
        <div class="pt-1 flex flex-wrap items-center gap-2.5">
          <?php if ($allowDashNav('absensi-status-hari-ini')): ?>
            <a href="index.php?menu=absensi-status-hari-ini" class="group inline-flex items-center gap-2 px-4 py-2 text-xs font-bold text-slate-950 bg-gradient-to-r from-emerald-300 via-teal-200 to-cyan-200 hover:from-white hover:to-emerald-100 rounded-xl shadow-md transition-all whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="calendar-check-2" class="w-4 h-4 transition-transform group-hover:scale-110"></i>
              <span>Status Kelas Hari Ini</span>
              <i data-lucide="arrow-right" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5"></i>
            </a>
          <?php endif; ?>
          <?php if ($allowDashNav('jadwal')): ?>
            <a href="index.php?menu=jadwal" class="group inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-white/10 hover:bg-white/20 border border-white/20 rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="calendar-days" class="w-4 h-4 text-amber-300 transition-transform group-hover:rotate-6"></i>
              <span>Jadwal KBM</span>
            </a>
          <?php endif; ?>
          <?php if ($allowDashNav('raport-semester-peringkat')): ?>
            <a href="index.php?menu=raport-semester-peringkat" class="group inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-white/10 hover:bg-white/20 border border-white/20 rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="trophy" class="w-4 h-4 text-amber-300 transition-transform group-hover:-rotate-6"></i>
              <span>Peringkat Semester</span>
            </a>
          <?php endif; ?>
        </div>
      </div>

      <!-- Right Glass Live Attendance Ring Showcase -->
      <div class="relative shrink-0 self-start xl:self-center">
        <div aria-hidden="true" class="pointer-events-none absolute -inset-2 rounded-3xl bg-gradient-to-br from-emerald-400/25 via-cyan-400/20 to-violet-500/25 blur-xl dx-ring-halo"></div>
        <div class="relative flex items-center gap-4 bg-white/[0.08] backdrop-blur-xl border border-white/[0.16] rounded-2xl p-4 sm:px-5 sm:py-4">
          <div class="relative w-[92px] h-[92px] shrink-0">
            <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90" aria-hidden="true">
              <defs>
                <linearGradient id="dashRingGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                  <stop offset="0%" stop-color="#34d399"></stop>
                  <stop offset="55%" stop-color="#38bdf8"></stop>
                  <stop offset="100%" stop-color="#fbbf24"></stop>
                </linearGradient>
              </defs>
              <circle cx="50" cy="50" r="<?= $ringRadius ?>" fill="none" stroke="rgba(255,255,255,0.14)" stroke-width="9"></circle>
              <circle
                id="dash-ring-circle"
                cx="50"
                cy="50"
                r="<?= $ringRadius ?>"
                fill="none"
                stroke="url(#dashRingGrad)"
                stroke-width="9"
                stroke-linecap="round"
                stroke-dasharray="<?= number_format($ringCircumference, 2, '.', '') ?>"
                stroke-dashoffset="<?= number_format($ringDashOffset, 2, '.', '') ?>"
                class="transition-all duration-1000 ease-out"
              ></circle>
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
              <span id="dash-ring-pct" class="text-base font-extrabold font-mono tabular-nums text-white leading-none"><?= e($attendanceRateLabel) ?></span>
              <span class="text-[10px] font-medium text-emerald-200 mt-1">Hadir</span>
            </div>
          </div>

          <div class="space-y-1.5 min-w-[148px]">
            <div class="text-xs font-bold text-white tracking-tight">Kehadiran Hari Ini</div>
            <div id="dash-ring-sub" class="text-sm font-extrabold font-mono tabular-nums text-emerald-300 leading-none">
              <?= $presentTodayCount ?> / <?= $activeStudentsCount ?> siswa
            </div>
            <div class="pt-1.5 border-t border-white/15">
              <div id="dash-ring-detail" class="text-[11px] font-mono tabular-nums text-slate-200/90">
                Sakit <?= $sakitCount ?> · Izin <?= $izinCount ?> · Alpha <?= $alphaCount ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ==================== 4-COLUMN EXECUTIVE KPI STRIP ==================== -->
  <section class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <?php
      $kpiItems = [
        [
          'allowed' => $allowDashNav('kelas'),
          'href' => 'index.php?menu=kelas',
          'label' => 'Rombongan Belajar',
          'valId' => 'dash-kpi-classes-val',
          'val' => $totalClassesCount,
          'subId' => 'dash-kpi-classes-sub',
          'sub' => $activeStudentsCount . ' siswa aktif terdaftar',
          'icon' => 'graduation-cap',
          'topGrad' => 'from-indigo-500 via-sky-400 to-violet-500',
          'surface' => 'bg-gradient-to-br from-indigo-50/90 via-white to-sky-50/90 border-indigo-200/85',
          'iconBg' => 'from-indigo-500 to-blue-600 shadow-indigo-500/30',
          'hoverBorder' => 'hover:border-indigo-400 focus-visible:border-indigo-400 hover:shadow-[0_14px_30px_-12px_rgba(79,70,229,0.36)]',
          'themeClass' => 'dx-kpi-indigo',
          'valColor' => 'text-indigo-950',
          'anim' => 'dx-icon-bob-1',
          'delay' => 'dx-d1',
        ],
        [
          'allowed' => $allowDashNav('absensi-ketidakhadiran'),
          'href' => 'index.php?menu=absensi-ketidakhadiran',
          'label' => 'Ketidakhadiran Hari Ini',
          'valId' => 'dash-kpi-abs-val',
          'val' => $totalTodayAbs,
          'subId' => 'dash-kpi-abs-sub',
          'sub' => "Sakit {$sakitCount} · Izin {$izinCount} · Alpha {$alphaCount}",
          'icon' => 'user-x',
          'topGrad' => 'from-amber-400 via-orange-500 to-rose-400',
          'surface' => 'bg-gradient-to-br from-amber-50/90 via-white to-orange-50/90 border-amber-200/85',
          'iconBg' => 'from-amber-500 to-orange-500 shadow-amber-500/30',
          'hoverBorder' => 'hover:border-amber-400 focus-visible:border-amber-400 hover:shadow-[0_14px_30px_-12px_rgba(245,158,11,0.38)]',
          'themeClass' => 'dx-kpi-amber',
          'valColor' => 'text-amber-950',
          'anim' => 'dx-icon-bob-2',
          'delay' => 'dx-d2',
        ],
        [
          'allowed' => $allowDashNav('absensi-masuk-semua'),
          'href' => 'index.php?menu=absensi-masuk-semua',
          'label' => 'Kelas Masuk Semua',
          'valId' => 'dash-kpi-full-val',
          'val' => $totalFullArchive,
          'subId' => 'dash-kpi-full-sub',
          'sub' => count($todayFull) . ' kelas hadir 100% hari ini',
          'icon' => 'badge-check',
          'topGrad' => 'from-emerald-500 via-teal-400 to-cyan-500',
          'surface' => 'bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/90 border-emerald-200/85',
          'iconBg' => 'from-emerald-500 to-teal-600 shadow-emerald-500/30',
          'hoverBorder' => 'hover:border-emerald-400 focus-visible:border-emerald-400 hover:shadow-[0_14px_30px_-12px_rgba(16,185,129,0.36)]',
          'themeClass' => 'dx-kpi-emerald',
          'valColor' => 'text-emerald-950',
          'anim' => 'dx-icon-bob-3',
          'delay' => 'dx-d3',
        ],
        [
          'allowed' => $allowDashNav('curhat-daftar'),
          'href' => 'index.php?menu=curhat-daftar',
          'label' => 'Antrean Ruang Curhat',
          'valId' => 'dash-kpi-curhat-val',
          'val' => $pendingCurhatCount,
          'subId' => 'dash-kpi-curhat-sub',
          'sub' => "Menunggu balasan · {$totalCurhatCount} pesan",
          'icon' => 'message-square-heart',
          'topGrad' => 'from-rose-500 via-pink-400 to-fuchsia-500',
          'surface' => 'bg-gradient-to-br from-rose-50/90 via-white to-pink-50/90 border-rose-200/85',
          'iconBg' => 'from-rose-500 to-pink-600 shadow-rose-500/30',
          'hoverBorder' => 'hover:border-rose-400 focus-visible:border-rose-400 hover:shadow-[0_14px_30px_-12px_rgba(244,63,94,0.36)]',
          'themeClass' => 'dx-kpi-rose',
          'valColor' => 'text-rose-950',
          'anim' => 'dx-icon-bob-1',
          'delay' => 'dx-d4',
        ],
      ];
      foreach ($kpiItems as $k):
        $tag = $k['allowed'] ? 'a' : 'div';
        $attrs = $k['allowed'] ? 'href="' . e($k['href']) . '"' : '';
    ?>
      <<?= $tag ?>
        <?= $attrs ?>
        class="dx-kpi-card <?= $k['themeClass'] ?> dx-fade <?= $k['delay'] ?> border <?= $k['surface'] ?> <?= $k['hoverBorder'] ?> rounded-2xl p-4 flex flex-col justify-between gap-3 <?= $k['allowed'] ? 'cursor-pointer' : 'cursor-default' ?>"
      >
        <div aria-hidden="true" class="absolute inset-x-0 top-0 h-[3.5px] bg-gradient-to-r <?= $k['topGrad'] ?> dx-accent-strip"></div>
        <div class="relative flex items-start justify-between gap-2 pt-0.5">
          <span class="dx-kpi-label text-xs font-bold text-slate-700 leading-snug"><?= e($k['label']) ?></span>
          <span class="dx-kpi-icon w-9 h-9 rounded-xl bg-gradient-to-br <?= $k['iconBg'] ?> text-white shadow-md flex items-center justify-center shrink-0">
            <span class="<?= $k['anim'] ?> inline-flex"><i data-lucide="<?= e($k['icon']) ?>" class="w-[18px] h-[18px]"></i></span>
          </span>
        </div>
        <div class="relative">
          <div id="<?= e($k['valId']) ?>" data-countup="<?= (int)$k['val'] ?>" class="dx-kpi-val text-2xl sm:text-3xl font-extrabold font-mono tabular-nums tracking-tight leading-none inline-block <?= $k['valColor'] ?>">
            <?= (int)$k['val'] ?>
          </div>
          <p id="<?= e($k['subId']) ?>" class="dx-kpi-sub text-[11px] text-slate-600 mt-1.5 tabular-nums truncate"><?= e($k['sub']) ?></p>
        </div>
      </<?= $tag ?>>
    <?php endforeach; ?>
  </section>

  <!-- ==================== SLEEK QUICK COMMAND DOCK ==================== -->
  <?php if (count($quickActions) > 0): ?>
    <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 dx-fade dx-d2">
      <?php foreach ($quickActions as $action): ?>
        <a
          href="index.php?menu=<?= e($action['menu']) ?>"
          class="dx-dock-card <?= $action['themeClass'] ?> group flex items-center gap-2.5 p-2.5 border <?= $action['surface'] ?> <?= $action['hoverRing'] ?> rounded-2xl cursor-pointer"
        >
          <span class="dx-dock-icon relative w-9 h-9 rounded-xl bg-gradient-to-br <?= $action['iconBg'] ?> text-white shadow-sm flex items-center justify-center shrink-0">
            <span class="<?= $action['anim'] ?> inline-flex"><i data-lucide="<?= e($action['icon']) ?>" class="w-4 h-4"></i></span>
          </span>
          <div class="relative min-w-0">
            <div class="dx-dock-label text-xs font-bold text-slate-900 truncate leading-tight inline-block max-w-full"><?= e($action['label']) ?></div>
            <div class="dx-dock-desc text-[10px] text-slate-600 truncate mt-0.5"><?= e($action['desc']) ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>

  <!-- ==================== STATUS KELAS HARI INI ==================== -->
  <section class="dx-fade dx-d3">
    <!-- Top 6 Kelas Ketidakhadiran -->
    <div class="dx-stat-body dx-stat-body-indigo border border-indigo-200/90 rounded-3xl overflow-hidden shadow-[0_10px_30px_-20px_rgba(67,56,202,0.28)] flex flex-col">
      <div class="px-5 py-4 dx-stat-header dx-stat-header-indigo text-white flex flex-wrap items-center justify-between gap-3">
        <div aria-hidden="true" class="pointer-events-none absolute -right-8 -top-8 w-40 h-40 rounded-full bg-cyan-400/25 blur-2xl dx-stat-orb"></div>
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-[2px] overflow-hidden bg-white/10">
          <div class="h-full w-1/3 bg-gradient-to-r from-transparent via-cyan-300 to-transparent dx-stat-scan"></div>
        </div>
        <div class="relative flex items-center gap-3">
          <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-400 to-indigo-500 text-white flex items-center justify-center shadow-md dx-icon-bob-1 shrink-0">
            <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
          </span>
          <div>
            <h3 class="text-sm sm:text-base font-bold leading-tight dx-stat-title dx-stat-title-indigo">Status Kelas Hari Ini</h3>
            <p class="text-[11px] text-slate-300 mt-0.5">Peringkat 1–5 ketidakhadiran terbanyak per jenjang · <?= e(formatIndoDate($today)) ?></p>
          </div>
        </div>
        <div class="relative flex items-center gap-2">
          <?php if ($allowDashNav('absensi-status-hari-ini')): ?>
            <a href="index.php?menu=absensi-status-hari-ini" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/10 hover:bg-white/20 border border-white/15 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              Detail
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          <?php endif; ?>
          <?php if ($allowDashNav('absensi-ketidakhadiran')): ?>
            <a href="index.php?menu=absensi-ketidakhadiran" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-amber-950 bg-amber-300 hover:bg-amber-200 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              Catat
              <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            </a>
          <?php endif; ?>
        </div>
      </div>

      <div class="p-4 sm:p-5 space-y-4 flex-1">
        <!-- Clean hairline-divided metric strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-indigo-200/70 bg-white/70 border border-indigo-200/60 rounded-2xl p-3 shadow-xs">
          <div class="pb-2 sm:pb-0 sm:pr-3">
            <div class="text-[11px] font-medium text-slate-600">Tidak Hadir</div>
            <div class="mt-0.5 text-xl font-extrabold font-mono tabular-nums text-amber-700"><?= $totalTodayAbs ?> <span class="text-[11px] font-medium text-slate-500">siswa</span></div>
          </div>
          <div class="pb-2 sm:pb-0 sm:px-3">
            <div class="text-[11px] font-medium text-slate-600">Kelas Ada Absen</div>
            <div class="mt-0.5 text-xl font-extrabold font-mono tabular-nums text-rose-700"><?= count($classesWithAbsences) ?> <span class="text-[11px] font-medium text-slate-500">/ <?= $totalClassesCount ?></span></div>
          </div>
          <div class="pt-2 sm:pt-0 sm:px-3">
            <div class="text-[11px] font-medium text-slate-600">Masuk 100%</div>
            <div class="mt-0.5 text-xl font-extrabold font-mono tabular-nums text-emerald-700"><?= count($todayFull) ?> <span class="text-[11px] font-medium text-slate-500">kelas</span></div>
          </div>
          <div class="pt-2 sm:pt-0 sm:pl-3">
            <div class="text-[11px] font-medium text-slate-600">Belum Dicatat</div>
            <div class="mt-0.5 text-xl font-extrabold font-mono tabular-nums text-sky-700"><?= $unrecordedClassesCount ?> <span class="text-[11px] font-medium text-slate-500">kelas</span></div>
          </div>
        </div>

        <div class="space-y-2.5">
          <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="font-bold text-indigo-950">Peringkat Kelas Tidak Hadir Terbanyak</span>
            <div class="flex items-center gap-3 text-[11px] font-medium text-slate-700">
              <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-amber-400"></span>Sakit</span>
              <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-sky-500"></span>Izin</span>
              <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-rose-500"></span>Alpha</span>
            </div>
          </div>

          <?php if (count($classesWithAbsences) > 0 && count($absenceRankingsByGradePHP) > 0):
            $absRankCount = count($absenceRankingsByGradePHP);
            $absGridClass = $absRankCount >= 3
                ? 'md:grid-cols-2 lg:grid-cols-3'
                : ($absRankCount === 2 ? 'md:grid-cols-2' : '');
          ?>
            <div class="grid grid-cols-1 gap-3.5 <?= $absGridClass ?>">
              <?php foreach ($absenceRankingsByGradePHP as $group): ?>
                <div class="rounded-2xl border border-indigo-200/80 overflow-hidden bg-white/90 shadow-xs flex flex-col min-w-0">
                  <div class="px-3.5 py-2.5 bg-gradient-to-r from-indigo-50/90 via-sky-50/60 to-violet-50/75 border-b border-indigo-100/90 flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-indigo-950 truncate">Jenjang <?= e($group['level']) ?></span>
                    <span class="text-[11px] font-mono tabular-nums font-semibold shrink-0 <?= (int)$group['totalAbsent'] > 0 ? 'text-rose-600' : 'text-emerald-700' ?>">
                      <?= (int)$group['totalAbsent'] > 0 ? ((int)$group['totalAbsent'] . ' absen') : '0 absen' ?>
                    </span>
                  </div>

                  <?php if (count($group['topClasses']) > 0): ?>
                    <div class="divide-y divide-indigo-100/80">
                      <?php foreach ($group['topClasses'] as $idx => $item):
                        $cls = $item['cls'];
                        $totalBarPct = max(10, round(((int)$item['absTodayCount'] / (int)$group['maxAbsent']) * 100, 1));
                        $sBar = ((int)$item['sCount'] / (int)$item['absTodayCount']) * $totalBarPct;
                        $iBar = ((int)$item['iCount'] / (int)$item['absTodayCount']) * $totalBarPct;
                        $aBar = ((int)$item['aCount'] / (int)$item['absTodayCount']) * $totalBarPct;
                        $rankBadge = $idx === 0
                            ? 'bg-gradient-to-br from-rose-500 to-red-600 text-white shadow-xs'
                            : ($idx === 1
                                ? 'bg-gradient-to-br from-amber-500 to-orange-500 text-white'
                                : ($idx === 2
                                    ? 'bg-gradient-to-br from-yellow-400 to-amber-500 text-amber-950'
                                    : 'bg-slate-100 text-slate-700'));
                        $clsTitle = (string)($cls['name'] ?? '') . ' · Wali ' . $item['waliName'] . ' · ' . (int)$item['studentCount'] . ' siswa · S:' . (int)$item['sCount'] . ' I:' . (int)$item['iCount'] . ' A:' . (int)$item['aCount'] . ' (' . $item['absentPct'] . '%)';
                      ?>
                        <div class="group relative px-3 sm:px-3.5 py-2.5 flex items-center gap-2 transition-colors hover:bg-indigo-50/55 min-w-0 <?= $idx === 0 ? 'bg-rose-50/25' : '' ?>">
                          <span class="inline-flex items-center justify-center min-w-[32px] px-1.5 py-0.5 rounded-lg text-[11px] font-bold font-mono tabular-nums shrink-0 <?= $rankBadge ?>">
                            #<?= $idx + 1 ?>
                          </span>

                          <span class="flex-1 min-w-0 text-xs font-bold text-slate-900 truncate whitespace-nowrap" title="<?= e($clsTitle) ?>">
                            <?= e((string)($cls['name'] ?? '')) ?>
                          </span>

                          <span class="shrink-0 text-[10px] font-mono tabular-nums text-slate-500 whitespace-nowrap" title="Sakit <?= (int)$item['sCount'] ?> · Izin <?= (int)$item['iCount'] ?> · Alpha <?= (int)$item['aCount'] ?>">
                            <?= (int)$item['sCount'] ?>/<?= (int)$item['iCount'] ?>/<?= (int)$item['aCount'] ?>
                          </span>

                          <div class="<?= $absRankCount >= 3 ? 'hidden 2xl:flex w-12' : 'hidden sm:flex w-16 md:w-20' ?> relative h-1.5 bg-slate-100 rounded-full overflow-hidden shrink-0 dx-bar-shimmer">
                            <?php if ($sBar > 0): ?><div class="h-full bg-gradient-to-r from-amber-400 to-orange-400 dx-bar-grow" style="width: <?= round($sBar, 2) ?>%"></div><?php endif; ?>
                            <?php if ($iBar > 0): ?><div class="h-full bg-gradient-to-r from-sky-400 to-blue-500 dx-bar-grow" style="width: <?= round($iBar, 2) ?>%"></div><?php endif; ?>
                            <?php if ($aBar > 0): ?><div class="h-full bg-gradient-to-r from-rose-500 to-red-500 dx-bar-grow" style="width: <?= round($aBar, 2) ?>%"></div><?php endif; ?>
                          </div>

                          <span class="shrink-0 text-right text-xs font-bold font-mono tabular-nums text-slate-900 whitespace-nowrap">
                            <?= (int)$item['absTodayCount'] ?> <span class="text-[10px] font-semibold text-amber-700">(<?= $item['absentPct'] ?>%)</span>
                          </span>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php else: ?>
                    <div class="px-4 py-6 text-center text-xs font-semibold text-emerald-800 bg-gradient-to-br from-emerald-50/55 to-teal-50/35 flex-1 flex items-center justify-center gap-2">
                      <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                      <span>Nihil tidak hadir</span>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="py-8 px-4 text-center rounded-2xl bg-gradient-to-br from-emerald-50/80 via-white to-teal-50/70 border border-emerald-200/70">
              <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center mx-auto mb-2.5 shadow-md dx-icon-bob-2">
                <i data-lucide="shield-check" class="w-5 h-5"></i>
              </div>
              <div class="text-sm font-bold text-emerald-950">Kehadiran Sekolah Prima Hari Ini</div>
              <p class="text-xs text-emerald-800/80 mt-1">
                <?= $totalClassesCount > 0
                  ? count($todayFull) . ' dari ' . $totalClassesCount . ' kelas tercatat hadir penuh (100%). Belum ada siswa absen.'
                  : 'Belum ada data rombongan belajar terdaftar.' ?>
              </p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

  </section>

  <!-- ==================== PERINGKAT 1–5 SEMESTER (WITH LEVEL FILTER) ==================== -->
  <section class="dx-stat-body dx-stat-body-amber border border-sky-200/85 rounded-3xl overflow-hidden shadow-[0_10px_28px_-18px_rgba(14,165,233,0.22)] dx-fade dx-d4">
    <div class="px-5 py-4 dx-stat-header dx-stat-header-amber text-slate-800 flex flex-wrap items-center justify-between gap-3">
      <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-8 w-44 h-44 rounded-full bg-white/70 blur-2xl dx-stat-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute left-1/4 -bottom-10 w-36 h-36 rounded-full bg-sky-300/30 blur-2xl dx-stat-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-[2px] overflow-hidden bg-sky-200/45">
        <div class="h-full w-1/3 bg-gradient-to-r from-transparent via-sky-500/80 to-transparent dx-stat-scan"></div>
      </div>
      <div class="relative flex items-center gap-3">
        <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center shadow-sm dx-icon-bob-3 shrink-0">
          <i data-lucide="award" class="w-4 h-4"></i>
        </span>
        <div>
          <h3 class="text-sm sm:text-base font-bold leading-tight dx-stat-title dx-stat-title-amber">Peringkat 1–5 Raport Semester</h3>
          <p class="text-[11px] text-slate-600 mt-0.5">Capaian rerata nilai tertinggi tiap jenjang tingkat kelas</p>
        </div>
      </div>

      <div class="relative flex flex-wrap items-center gap-2">
        <?php if (count($gradeLevelRankingsPHP) > 1): ?>
          <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-white/75 border border-sky-200/85">
            <button type="button" onclick="dxFilterRankLevel('ALL')" data-rank-tab="ALL" class="dx-rank-tab px-2.5 py-1 text-[11px] font-bold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer bg-sky-600 text-white shadow-xs">Semua</button>
            <?php foreach ($gradeLevelRankingsPHP as $g): ?>
              <button type="button" onclick="dxFilterRankLevel('<?= e($g['level']) ?>')" data-rank-tab="<?= e($g['level']) ?>" class="dx-rank-tab px-2.5 py-1 text-[11px] font-semibold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer text-slate-600 hover:text-sky-800 hover:bg-white"><?= e($g['level']) ?></button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if ($allowDashNav('raport-semester-peringkat')): ?>
          <a href="index.php?menu=raport-semester-peringkat" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-sky-900 bg-white/90 hover:bg-white border border-sky-200/90 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
            Lihat Semua
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="p-4 sm:p-5">
      <?php if (count($gradeLevelRankingsPHP) > 0):
        $rankCount = count($gradeLevelRankingsPHP);
        $rankGridClass = $rankCount >= 3
            ? 'md:grid-cols-2 lg:grid-cols-3'
            : ($rankCount === 2 ? 'md:grid-cols-2' : '');
      ?>
        <div id="dx-rank-grid" data-count="<?= $rankCount ?>" class="grid grid-cols-1 gap-3.5 <?= $rankGridClass ?>">
          <?php foreach ($gradeLevelRankingsPHP as $group): ?>
            <div class="dx-rank-group rounded-2xl border border-sky-200/80 overflow-hidden bg-white/90 shadow-xs flex flex-col min-w-0" data-rank-level="<?= e($group['level']) ?>">
              <div class="px-3.5 py-2.5 bg-gradient-to-r from-sky-50/90 via-cyan-50/60 to-teal-50/75 border-b border-sky-100/90 flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-sky-950 truncate">Jenjang <?= e($group['level']) ?></span>
                <span class="text-[11px] font-medium text-teal-700/90 shrink-0">Top 5 Semester</span>
              </div>

              <div class="divide-y divide-sky-100/80">
                <?php foreach ($group['topStudents'] as $idx => $item):
                  $style = $rankStyles[$idx] ?? $rankStyles[4];
                  $barWidth = max(10, min(100, (float)$item['avg']));
                  $stuName = (string)($item['stu']['name'] ?? '');
                  $stuNis = (string)($item['stu']['nis'] ?? '');
                  $clsName = (string)$item['clsName'];
                ?>
                  <div class="group relative px-3 sm:px-3.5 py-2.5 flex items-center gap-2 transition-colors hover:bg-sky-50/65 min-w-0 <?= $idx === 0 ? 'bg-amber-50/25' : '' ?>">
                    <span class="inline-flex items-center justify-center gap-1 min-w-[36px] px-1.5 py-0.5 rounded-lg text-[11px] font-bold font-mono tabular-nums shrink-0 <?= $style['medal'] ?>">
                      <?php if ($idx === 0): ?>
                        <span class="dx-crown-float inline-flex"><i data-lucide="crown" class="w-3 h-3 shrink-0"></i></span>
                      <?php endif; ?>
                      #<?= $idx + 1 ?>
                    </span>

                    <span class="flex-1 min-w-0 text-xs font-bold text-slate-800 truncate whitespace-nowrap" title="<?= e($stuName . ' (' . $clsName . ' · NIS ' . $stuNis . ')') ?>">
                      <?= e($stuName) ?>
                    </span>

                    <span class="shrink-0 text-[11px] font-semibold text-slate-500 whitespace-nowrap max-w-[60px] truncate" title="<?= e($clsName) ?>">
                      <?= e($clsName) ?>
                    </span>

                    <div class="<?= $rankCount >= 3 ? 'hidden 2xl:block w-12' : 'hidden sm:block w-16 md:w-20' ?> relative h-1.5 bg-sky-100/85 rounded-full overflow-hidden shrink-0 dx-bar-shimmer">
                      <div class="h-full rounded-full bg-gradient-to-r <?= $style['bar'] ?> dx-bar-grow" style="width: <?= round($barWidth, 1) ?>%"></div>
                    </div>

                    <span class="shrink-0 w-9 text-right text-xs font-bold font-mono tabular-nums <?= $style['score'] ?>" title="Rerata <?= number_format((float)$item['avg'], 1) ?>">
                      <?= number_format((float)$item['avg'], 1) ?>
                    </span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="rounded-2xl border border-sky-200/80 bg-gradient-to-br from-sky-50/80 via-white to-teal-50/70 p-6 text-center">
          <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center mx-auto mb-2.5 shadow-sm dx-icon-bob-1">
            <i data-lucide="trophy" class="w-5 h-5"></i>
          </div>
          <div class="text-sm font-bold text-sky-950">Belum Ada Data Nilai Raport Semester</div>
          <p class="text-xs text-slate-600 mt-1">Peringkat 1–5 setiap jenjang kelas akan muncul otomatis setelah nilai raport diinput.</p>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ==================== STATISTIK POIN PELANGGARAN ==================== -->
  <section class="dx-stat-body dx-stat-body-rose border border-indigo-200/80 rounded-3xl overflow-hidden shadow-[0_10px_28px_-18px_rgba(99,102,241,0.2)] dx-fade dx-d5">
    <div class="px-5 py-4 dx-stat-header dx-stat-header-rose text-slate-800 flex flex-wrap items-center justify-between gap-3">
      <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-8 w-44 h-44 rounded-full bg-white/70 blur-2xl dx-stat-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute left-1/4 -bottom-10 w-36 h-36 rounded-full bg-violet-300/25 blur-2xl dx-stat-orb"></div>
      <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-[2px] overflow-hidden bg-indigo-200/45">
        <div class="h-full w-1/3 bg-gradient-to-r from-transparent via-violet-500/75 to-transparent dx-stat-scan"></div>
      </div>
      <div class="relative flex items-center gap-3">
        <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 via-violet-500 to-rose-400 text-white flex items-center justify-center shadow-sm dx-icon-bob-1 shrink-0">
          <i data-lucide="shield-alert" class="w-4 h-4"></i>
        </span>
        <div>
          <h3 class="text-sm sm:text-base font-bold leading-tight dx-stat-title dx-stat-title-rose">Akumulasi Poin Pelanggaran (Top 1–5)</h3>
          <p class="text-[11px] text-slate-600 mt-0.5">Pemantauan ketertiban siswa per jenjang tingkat kelas</p>
        </div>
      </div>
      <?php if ($allowDashNav('kedisiplinan-point')): ?>
        <a href="index.php?menu=kedisiplinan-point" class="relative inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-indigo-900 bg-white/90 hover:bg-white border border-indigo-200/90 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
          Lihat Rekap Poin
          <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
      <?php endif; ?>
    </div>

    <div class="p-4 sm:p-5">
      <?php if (count($topViolationByGradeLevel) > 0 && $hasAnyViolations):
        $vioGridCols = count($topViolationByGradeLevel) === 2
            ? 'md:grid-cols-2'
            : (count($topViolationByGradeLevel) >= 3 ? 'md:grid-cols-2 xl:grid-cols-3' : '');
      ?>
        <div class="grid grid-cols-1 gap-4 <?= $vioGridCols ?>">
          <?php foreach ($topViolationByGradeLevel as $group): ?>
            <div class="rounded-2xl border border-indigo-100/90 overflow-hidden flex flex-col bg-white/85 shadow-xs">
              <div class="px-4 py-2.5 bg-gradient-to-r from-indigo-50/85 via-sky-50/60 to-violet-50/75 border-b border-indigo-100/90 flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-indigo-950">Jenjang <?= e($group['level']) ?></span>
                <span class="text-[11px] font-mono tabular-nums font-semibold <?= count($group['topStudents']) > 0 ? 'text-rose-600' : 'text-teal-700' ?>">
                  <?php if (count($group['topStudents']) > 0): ?>
                    <?= (int)$group['violatorCount'] ?> siswa · <?= (int)$group['totalPoints'] ?> pt
                  <?php else: ?>
                    0 pelanggaran
                  <?php endif; ?>
                </span>
              </div>

              <?php if (count($group['topStudents']) > 0): ?>
                <div class="divide-y divide-indigo-50 bg-white/90">
                  <?php foreach ($group['topStudents'] as $item):
                    $rank = (int)$item['rank'];
                    $barPct = max(10, (int)round(((int)$item['points'] / $group['maxPoints']) * 100));
                    $rankCls = $rank === 1
                        ? 'bg-gradient-to-br from-rose-400 to-pink-500 text-white shadow-xs'
                        : ($rank === 2
                            ? 'bg-gradient-to-br from-violet-400 to-indigo-500 text-white'
                            : ($rank === 3
                                ? 'bg-gradient-to-br from-sky-400 to-cyan-500 text-white'
                                : 'bg-slate-100 text-slate-700'));
                  ?>
                    <div class="px-4 py-2.5 hover:bg-sky-50/55 transition-colors space-y-1.5">
                      <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                          <span class="w-5 h-5 rounded-md text-[10px] font-bold font-mono tabular-nums inline-flex items-center justify-center shrink-0 <?= $rankCls ?>"><?= $rank ?></span>
                          <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-800 truncate"><?= e((string)($item['stu']['name'] ?? '')) ?></div>
                            <div class="text-[10px] font-mono text-slate-500 truncate tabular-nums"><?= e((string)$item['clsName']) ?> · NIS <?= e((string)($item['stu']['nis'] ?? '')) ?></div>
                          </div>
                        </div>
                        <span class="shrink-0 text-xs font-bold font-mono tabular-nums text-rose-600">+<?= (int)$item['points'] ?> pt</span>
                      </div>
                      <div class="relative w-full h-1.5 bg-indigo-100/75 rounded-full overflow-hidden dx-bar-shimmer">
                        <div class="h-full rounded-full bg-gradient-to-r from-sky-400 via-violet-400 to-rose-400 dx-bar-grow" style="width: <?= $barPct ?>%"></div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="px-4 py-5 text-center text-xs font-semibold text-teal-800 bg-gradient-to-br from-teal-50/60 to-sky-50/40 flex-1 flex items-center justify-center gap-2">
                  <i data-lucide="check-circle-2" class="w-4 h-4 text-teal-600 shrink-0"></i>
                  <span>Bersih · Belum ada pelanggaran</span>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="p-6 text-center rounded-2xl border border-teal-200/80 bg-gradient-to-br from-emerald-50/80 via-white to-sky-50/70">
          <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-teal-500 to-emerald-500 text-white flex items-center justify-center mx-auto mb-2.5 shadow-sm dx-icon-bob-2">
            <i data-lucide="shield-check" class="w-5 h-5"></i>
          </div>
          <div class="text-sm font-bold text-teal-950">Disiplin Terjaga! Belum Ada Poin Pelanggaran</div>
          <p class="text-xs text-slate-600 mt-1">Seluruh jenjang kelas saat ini berada dalam kondisi tertib dan kondusif.</p>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<script>
function dxFilterRankLevel(level) {
  document.querySelectorAll('.dx-rank-tab').forEach(function (btn) {
    var active = btn.getAttribute('data-rank-tab') === level;
    btn.className = active
      ? 'dx-rank-tab px-2.5 py-1 text-[11px] font-bold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer bg-sky-600 text-white shadow-xs'
      : 'dx-rank-tab px-2.5 py-1 text-[11px] font-semibold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer text-slate-600 hover:text-sky-800 hover:bg-white';
  });
  var gridEl = document.getElementById('dx-rank-grid');
  if (gridEl) {
    var cnt = parseInt(gridEl.getAttribute('data-count') || '0', 10);
    gridEl.classList.toggle('md:grid-cols-2', level === 'ALL' && cnt >= 2);
    gridEl.classList.toggle('lg:grid-cols-3', level === 'ALL' && cnt >= 3);
  }
  document.querySelectorAll('.dx-rank-group').forEach(function (grp) {
    var gLvl = grp.getAttribute('data-rank-level');
    grp.classList.toggle('hidden', level !== 'ALL' && gLvl !== level);
  });
}

(function () {
  var todayIsoDash = <?= json_encode($today) ?>;
  var ringCircumference = <?= json_encode($ringCircumference) ?>;

  // Smooth KPI count-up on initial mount (respects reduced motion)
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!reduceMotion) {
    document.querySelectorAll('[data-countup]').forEach(function (el) {
      var target = parseInt(el.getAttribute('data-countup') || '0', 10);
      if (!isFinite(target) || target <= 0) return;
      var duration = 680;
      var start = performance.now();
      function step(now) {
        var t = Math.min(1, (now - start) / duration);
        var eased = 1 - Math.pow(1 - t, 3);
        el.textContent = String(Math.round(target * eased));
        if (t < 1) window.requestAnimationFrame(step);
        else el.textContent = String(target);
      }
      window.requestAnimationFrame(step);
    });
  }

  var lastDashSyncAt = 0;
  function syncDashStats(force) {
    if (!window.SKSD || typeof window.SKSD.get !== 'function') return;
    if (document.visibilityState === 'hidden') return;
    var nowMs = Date.now();
    if (!force && (nowMs - lastDashSyncAt) < 4000) return;
    lastDashSyncAt = nowMs;
    window.SKSD.get('dashboard_stats', {
      _t: String(nowMs)
    }).then(function (st) {
      if (!st || typeof st !== 'object') return;
      var classesCnt = Number(st.classesCount || 0);
      var activeCnt = Number(st.activeStudentsCount || 0);
      var todayAbsCnt = Number(st.todayAbsCount || 0);
      var sakit = Number(st.sakitCount || 0);
      var izin = Number(st.izinCount || 0);
      var alpha = Number(st.alphaCount || 0);
      var absentUniq = Number(st.absentUniqueCount || 0);
      var fullTotalCnt = Number(st.fullTotalCount || 0);
      var todayFullCnt = Number(st.todayFullCount || 0);
      var curhatTotalCnt = Number(st.curhatTotalCount || 0);
      var pendingCurhatCnt = Number(st.pendingCurhatCount || 0);

      var presentCnt = Math.max(0, activeCnt - absentUniq);
      var rate = activeCnt > 0
        ? Math.max(0, Math.min(100, Math.round((presentCnt / activeCnt) * 1000) / 10))
        : 100;
      var hasFraction = activeCnt > 0 && Math.abs(rate - Math.round(rate)) > 0.001;
      var rateLabel = (hasFraction ? rate.toFixed(1) : String(Math.round(rate))) + '%';

      var setTxt = function (id, txt) {
        var el = document.getElementById(id);
        if (el && el.textContent !== txt) el.textContent = txt;
      };
      setTxt('dash-kpi-classes-val', String(classesCnt));
      setTxt('dash-kpi-classes-sub', activeCnt + ' siswa aktif terdaftar');
      setTxt('dash-kpi-abs-val', String(todayAbsCnt));
      setTxt('dash-kpi-abs-sub', 'Sakit ' + sakit + ' · Izin ' + izin + ' · Alpha ' + alpha);
      setTxt('dash-kpi-full-val', String(fullTotalCnt));
      setTxt('dash-kpi-full-sub', todayFullCnt + ' kelas hadir 100% hari ini');
      setTxt('dash-kpi-curhat-val', String(pendingCurhatCnt));
      setTxt('dash-kpi-curhat-sub', 'Menunggu balasan · ' + curhatTotalCnt + ' pesan');

      setTxt('dash-ring-pct', rateLabel);
      setTxt('dash-ring-sub', presentCnt + ' / ' + activeCnt + ' siswa');
      setTxt('dash-ring-detail', 'Sakit ' + sakit + ' · Izin ' + izin + ' · Alpha ' + alpha);
      var circle = document.getElementById('dash-ring-circle');
      if (circle && ringCircumference > 0) {
        var offset = ringCircumference - (rate / 100) * ringCircumference;
        circle.setAttribute('stroke-dashoffset', String(offset.toFixed(2)));
      }
    }).catch(function () {});
  }

  if (window.__SKSD_DASH_STATS_TIMER) {
    window.clearInterval(window.__SKSD_DASH_STATS_TIMER);
  }
  window.__SKSD_DASH_STATS_TIMER = window.setInterval(function () {
    syncDashStats(false);
  }, 25000);
  if (!window.__SKSD_DASH_STATS_VIS_BOUND) {
    window.__SKSD_DASH_STATS_VIS_BOUND = true;
    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'visible') syncDashStats(false);
    });
    window.addEventListener('focus', function () {
      syncDashStats(false);
    });
  }
})();
</script>
