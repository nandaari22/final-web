import { useEffect, useMemo, useState } from 'react';
import { formatDateMMDDYYYY } from '../utils/dateFormat.ts';
import {
  Activity,
  ArrowRight,
  Award,
  BadgeCheck,
  BarChart3,
  CalendarCheck2,
  CalendarDays,
  CheckCircle2,
  ClipboardCheck,
  Crown,
  GraduationCap,
  LayoutDashboard,
  MessageSquareHeart,
  Plus,
  ShieldAlert,
  ShieldCheck,
  Trophy,
  UserX,
  Wifi,
  WifiOff,
} from 'lucide-react';
import type { MenuKey, SchoolState, Student, UserRole } from '../types.ts';

interface DashboardViewProps {
  state: SchoolState;
  role: UserRole;
  isAdmin?: boolean;
  onNavigate: (menu: MenuKey) => void;
  canNavigate?: (menu: MenuKey) => boolean;
}

const RANK_STYLES = [
  {
    surface:
      'bg-gradient-to-br from-sky-50/90 via-white to-amber-50/70 border-amber-200/90 hover:border-amber-300',
    medal:
      'bg-gradient-to-br from-amber-300 via-amber-400 to-yellow-400 text-amber-950 shadow-xs',
    bar: 'from-amber-300 via-amber-400 to-teal-400',
    score: 'text-amber-700',
    topLine: 'from-amber-300 via-sky-300 to-teal-300',
  },
  {
    surface:
      'bg-gradient-to-br from-sky-50/85 via-white to-cyan-50/65 border-sky-200/90 hover:border-sky-300',
    medal: 'bg-gradient-to-br from-sky-500 to-cyan-500 text-white shadow-xs',
    bar: 'from-sky-400 to-cyan-400',
    score: 'text-sky-700',
    topLine: 'from-sky-300 to-cyan-400',
  },
  {
    surface:
      'bg-gradient-to-br from-teal-50/80 via-white to-emerald-50/60 border-teal-200/90 hover:border-teal-300',
    medal: 'bg-gradient-to-br from-teal-500 to-emerald-500 text-white shadow-xs',
    bar: 'from-teal-400 to-emerald-400',
    score: 'text-teal-700',
    topLine: 'from-teal-300 to-emerald-400',
  },
  {
    surface:
      'bg-gradient-to-br from-indigo-50/65 via-white to-sky-50/55 border-indigo-200/80 hover:border-indigo-300',
    medal: 'bg-gradient-to-br from-indigo-400 to-sky-500 text-white',
    bar: 'from-indigo-300 to-sky-400',
    score: 'text-indigo-700',
    topLine: 'from-indigo-300 to-sky-400',
  },
  {
    surface:
      'bg-gradient-to-br from-slate-50/90 via-white to-cyan-50/50 border-slate-200/90 hover:border-cyan-300',
    medal: 'bg-gradient-to-br from-cyan-500 to-blue-500 text-white',
    bar: 'from-cyan-300 to-blue-400',
    score: 'text-cyan-700',
    topLine: 'from-cyan-300 to-blue-400',
  },
];

function useCountUp(target: number, duration = 680): number {
  const [display, setDisplay] = useState(target);

  useEffect(() => {
    const prefersReduced =
      typeof window !== 'undefined' &&
      window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || target <= 0 || !Number.isFinite(target)) {
      setDisplay(target);
      return;
    }

    let rafId = 0;
    const start = performance.now();
    const tick = (now: number) => {
      const progress = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - progress, 3);
      setDisplay(Math.round(target * eased));
      if (progress < 1) {
        rafId = window.requestAnimationFrame(tick);
      } else {
        setDisplay(target);
      }
    };
    rafId = window.requestAnimationFrame(tick);
    return () => window.cancelAnimationFrame(rafId);
  }, [target, duration]);

  return display;
}

const parseGradeOrder = (label: string): number => {
  const upper = label.toUpperCase();
  const romanMatch = upper.match(/\b(XII|XI|X|IX|VIII|VII)\b/);
  if (romanMatch) {
    const map: Record<string, number> = {
      VII: 7,
      VIII: 8,
      IX: 9,
      X: 10,
      XI: 11,
      XII: 12,
    };
    return map[romanMatch[1]] ?? 99;
  }
  const numMatch = upper.match(/\b(12|11|10|9|8|7)\b/);
  return numMatch ? Number(numMatch[1]) : 999;
};

export function DashboardView({
  state,
  role,
  isAdmin = false,
  onNavigate,
  canNavigate,
}: DashboardViewProps) {
  const [selectedRankLevel, setSelectedRankLevel] = useState<string>('ALL');

  const today = new Date().toISOString().slice(0, 10);
  const formattedToday = formatDateMMDDYYYY(new Date());

  const allowNav = (menu: MenuKey) => (canNavigate ? canNavigate(menu) : true);

  const students = state?.students || [];
  const absences = state?.absences || [];
  const fullAttendance = state?.fullAttendance || [];
  const curhat = state?.curhat || [];
  const homeroomTeachers = state?.homeroomTeachers || [];
  const classes = state?.classes || [];
  const disciplineRecords = state?.disciplineRecords || [];

  const activeStudents = students.filter(
    (s) => (s.status || '').trim().toLowerCase() === 'aktif'
  );
  const todayAbsences = absences.filter((a) => a.date === today);
  const todayFullClasses = fullAttendance.filter((f) => f.date === today);
  const pendingCurhat = curhat.filter((c) => c.status === 'Menunggu');

  const sakitCount = todayAbsences.filter((a) => a.status === 'Sakit').length;
  const izinCount = todayAbsences.filter((a) => a.status === 'Izin').length;
  const alphaCount = todayAbsences.filter((a) => a.status === 'Alpha').length;

  const uniqueAbsentStudentCount = new Set(
    todayAbsences.map((a) => a.studentId || `${a.classId}-${a.id}`)
  ).size;
  const presentTodayCount = Math.max(
    0,
    activeStudents.length - uniqueAbsentStudentCount
  );
  const attendanceRate =
    activeStudents.length > 0
      ? Math.max(
          0,
          Math.min(
            100,
            Math.round((presentTodayCount / activeStudents.length) * 1000) / 10
          )
        )
      : 100;
  const hasRateFraction =
    activeStudents.length > 0 && Math.abs(attendanceRate - Math.round(attendanceRate)) > 0.001;
  const attendanceRateLabel = `${
    hasRateFraction ? attendanceRate.toFixed(1) : Math.round(attendanceRate)
  }%`;

  const ringRadius = 42;
  const ringCircumference = 2 * Math.PI * ringRadius;
  const ringDashOffset =
    ringCircumference - (attendanceRate / 100) * ringCircumference;

  const animatedClassesCount = useCountUp(classes.length);
  const animatedTodayAbsCount = useCountUp(todayAbsences.length);
  const animatedFullArchiveCount = useCountUp(fullAttendance.length);
  const animatedPendingCurhatCount = useCountUp(pendingCurhat.length);

  const teacherByClassId = new Map<string, string>();
  for (const t of homeroomTeachers) {
    if (t.classId) teacherByClassId.set(t.classId, t.name);
  }

  const classStats = classes.map((cls) => {
    const classStudents = activeStudents.filter((s) => s.classId === cls.id);
    const absToday = todayAbsences.filter((a) => a.classId === cls.id);
    const sCount = absToday.filter((a) => a.status === 'Sakit').length;
    const iCount = absToday.filter((a) => a.status === 'Izin').length;
    const aCount = absToday.filter((a) => a.status === 'Alpha').length;
    const isFullToday = todayFullClasses.some((f) => f.classId === cls.id);
    const studentCount = classStudents.length;
    const absTodayCount = absToday.length;
    const absentPct =
      studentCount > 0
        ? Math.round((absTodayCount / studentCount) * 1000) / 10
        : 0;
    const waliName =
      teacherByClassId.get(cls.id) || cls.homeroomTeacher?.trim() || '—';

    return {
      cls,
      waliName,
      studentCount,
      absTodayCount,
      sCount,
      iCount,
      aCount,
      isFullToday,
      absentPct,
    };
  });

  const classesWithAbsences = classStats
    .filter((c) => c.absTodayCount > 0)
    .sort((a, b) => {
      if (b.absTodayCount !== a.absTodayCount)
        return b.absTodayCount - a.absTodayCount;
      if (b.aCount !== a.aCount) return b.aCount - a.aCount;
      return a.cls.name.localeCompare(b.cls.name, 'id', {
        numeric: true,
        sensitivity: 'base',
      });
    });

  const absenceRankingsByGrade = useMemo(() => {
    const levels = Array.from(
      new Set(classes.map((c) => c.gradeLevel?.trim() || 'Lainnya'))
    ).sort((a, b) => {
      const diff = parseGradeOrder(a) - parseGradeOrder(b);
      if (diff !== 0) return diff;
      return a.localeCompare(b, 'id', { numeric: true });
    });

    return levels.map((lvl) => {
      const lvlAbsent = classesWithAbsences.filter(
        (c) => (c.cls.gradeLevel?.trim() || 'Lainnya') === lvl
      );
      const topClasses = lvlAbsent.slice(0, 5);
      const totalAbsent = lvlAbsent.reduce((sum, c) => sum + c.absTodayCount, 0);
      const maxAbsent = topClasses[0]?.absTodayCount || 1;
      return {
        level: lvl,
        topClasses,
        totalAbsent,
        maxAbsent,
      };
    });
  }, [classes, classesWithAbsences]);
  const recordedClassesCount = classStats.filter(
    (c) => c.absTodayCount > 0 || c.isFullToday
  ).length;
  const unrecordedClassesCount = Math.max(
    0,
    classes.length - recordedClassesCount
  );

  const studentSemAvgMap = useMemo(() => {
    const map = new Map<string, number>();
    for (const sc of state?.semesterScores || []) {
      const vals = Object.values(sc.scores).filter(
        (v): v is number => typeof v === 'number' && !Number.isNaN(v)
      );
      if (vals.length > 0) {
        map.set(
          sc.studentId,
          vals.reduce((a, b) => a + b, 0) / vals.length
        );
      }
    }
    return map;
  }, [state?.semesterScores]);

  const gradeLevelRankings = useMemo(() => {
    const levels = Array.from(
      new Set(classes.map((c) => c.gradeLevel?.trim() || 'Lainnya'))
    ).sort((a, b) => {
      const diff = parseGradeOrder(a) - parseGradeOrder(b);
      if (diff !== 0) return diff;
      return a.localeCompare(b, 'id', { numeric: true });
    });

    const result: Array<{
      level: string;
      topStudents: Array<{
        stu: Student;
        clsName: string;
        avg: number;
        rank: number;
      }>;
    }> = [];

    for (const lvl of levels) {
      const lvlClassIds = new Set(
        classes
          .filter((c) => (c.gradeLevel?.trim() || 'Lainnya') === lvl)
          .map((c) => c.id)
      );
      const lvlStudents = activeStudents.filter((s) =>
        lvlClassIds.has(s.classId)
      );
      const ranked = lvlStudents
        .map((stu) => ({
          stu,
          clsName: classes.find((c) => c.id === stu.classId)?.name || 'Kelas',
          avg: studentSemAvgMap.get(stu.id) ?? 0,
        }))
        .filter((item) => item.avg > 0)
        .sort((a, b) => b.avg - a.avg)
        .slice(0, 5)
        .map((item, idx) => ({ ...item, rank: idx + 1 }));

      if (ranked.length > 0) {
        result.push({ level: lvl, topStudents: ranked });
      }
    }
    return result;
  }, [classes, activeStudents, studentSemAvgMap]);

  const visibleRankings = useMemo(() => {
    if (selectedRankLevel === 'ALL') return gradeLevelRankings;
    const filtered = gradeLevelRankings.filter(
      (g) => g.level === selectedRankLevel
    );
    return filtered.length > 0 ? filtered : gradeLevelRankings;
  }, [gradeLevelRankings, selectedRankLevel]);

  const topViolationByGradeLevel = useMemo(() => {
    const pointMap = new Map<string, number>();
    const incidentMap = new Map<string, number>();
    for (const rec of disciplineRecords) {
      const cur = pointMap.get(rec.studentId) || 0;
      pointMap.set(rec.studentId, cur + (Number(rec.points) || 0));
      incidentMap.set(rec.studentId, (incidentMap.get(rec.studentId) || 0) + 1);
    }

    const classById = new Map(classes.map((c) => [c.id, c]));
    const levels = Array.from(
      new Set(classes.map((c) => c.gradeLevel?.trim() || 'Lainnya'))
    ).sort((a, b) => {
      const orderDiff = parseGradeOrder(a) - parseGradeOrder(b);
      if (orderDiff !== 0) return orderDiff;
      return a.localeCompare(b, 'id', { numeric: true });
    });

    return levels.map((level) => {
      const levelClassIds = new Set(
        classes
          .filter((c) => (c.gradeLevel?.trim() || 'Lainnya') === level)
          .map((c) => c.id)
      );
      const levelStudents = activeStudents.filter((s) =>
        levelClassIds.has(s.classId)
      );
      const rankedAll = levelStudents
        .map((stu) => ({
          stu,
          clsName: classById.get(stu.classId)?.name || 'Kelas',
          points: pointMap.get(stu.id) || 0,
          incidents: incidentMap.get(stu.id) || 0,
        }))
        .filter((item) => item.points > 0)
        .sort((a, b) => {
          if (b.points !== a.points) return b.points - a.points;
          if (b.incidents !== a.incidents) return b.incidents - a.incidents;
          return a.stu.name.localeCompare(b.stu.name, 'id');
        });

      const totalPoints = rankedAll.reduce((sum, item) => sum + item.points, 0);
      const topStudents = rankedAll.slice(0, 5).map((item, idx) => ({
        ...item,
        rank: idx + 1,
      }));

      return {
        level,
        totalPoints,
        maxPoints: topStudents[0]?.points || 1,
        violatorCount: rankedAll.length,
        topStudents,
      };
    });
  }, [disciplineRecords, activeStudents, classes]);

  const hasAnyViolations = topViolationByGradeLevel.some(
    (g) => g.topStudents.length > 0
  );

  const heroSubtitleText =
    role === 'guru'
      ? 'Ringkasan Operasional Kelas, Absensi & Penilaian'
      : 'Selamat Datang di Portal Belajar & Ruang Aman Siswa';

  const showDashBackupBadge = isAdmin && !!state.autoBackupSettings?.enabled;
  const isDashBackupConnected =
    state.autoBackupSettings?.connectionStatus === 'connected';

  const kpiItems: Array<{
    menu: MenuKey;
    label: string;
    val: number;
    sub: string;
    icon: typeof GraduationCap;
    topGrad: string;
    surface: string;
    iconBg: string;
    hoverBorder: string;
    themeClass: string;
    valColor: string;
    anim: string;
    delay: string;
  }> = [
    {
      menu: 'kelas',
      label: 'Rombongan Belajar',
      val: animatedClassesCount,
      sub: `${activeStudents.length} siswa aktif terdaftar`,
      icon: GraduationCap,
      topGrad: 'from-indigo-500 via-sky-400 to-violet-500',
      surface:
        'bg-gradient-to-br from-indigo-50/90 via-white to-sky-50/90 border-indigo-200/85',
      iconBg: 'from-indigo-500 to-blue-600 shadow-indigo-500/30',
      hoverBorder:
        'hover:border-indigo-400 focus-visible:border-indigo-400 hover:shadow-[0_14px_30px_-12px_rgba(79,70,229,0.36)]',
      themeClass: 'dx-kpi-indigo',
      valColor: 'text-indigo-950',
      anim: 'dx-icon-bob-1',
      delay: 'dx-d1',
    },
    {
      menu: 'absensi-ketidakhadiran',
      label: 'Ketidakhadiran Hari Ini',
      val: animatedTodayAbsCount,
      sub: `Sakit ${sakitCount} · Izin ${izinCount} · Alpha ${alphaCount}`,
      icon: UserX,
      topGrad: 'from-amber-400 via-orange-500 to-rose-400',
      surface:
        'bg-gradient-to-br from-amber-50/90 via-white to-orange-50/90 border-amber-200/85',
      iconBg: 'from-amber-500 to-orange-500 shadow-amber-500/30',
      hoverBorder:
        'hover:border-amber-400 focus-visible:border-amber-400 hover:shadow-[0_14px_30px_-12px_rgba(245,158,11,0.38)]',
      themeClass: 'dx-kpi-amber',
      valColor: 'text-amber-950',
      anim: 'dx-icon-bob-2',
      delay: 'dx-d2',
    },
    {
      menu: 'absensi-masuk-semua',
      label: 'Kelas Masuk Semua',
      val: animatedFullArchiveCount,
      sub: `${todayFullClasses.length} kelas hadir 100% hari ini`,
      icon: BadgeCheck,
      topGrad: 'from-emerald-500 via-teal-400 to-cyan-500',
      surface:
        'bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/90 border-emerald-200/85',
      iconBg: 'from-emerald-500 to-teal-600 shadow-emerald-500/30',
      hoverBorder:
        'hover:border-emerald-400 focus-visible:border-emerald-400 hover:shadow-[0_14px_30px_-12px_rgba(16,185,129,0.36)]',
      themeClass: 'dx-kpi-emerald',
      valColor: 'text-emerald-950',
      anim: 'dx-icon-bob-3',
      delay: 'dx-d3',
    },
    {
      menu: 'curhat-daftar',
      label: 'Antrean Ruang Curhat',
      val: animatedPendingCurhatCount,
      sub: `Menunggu balasan · ${curhat.length} pesan`,
      icon: MessageSquareHeart,
      topGrad: 'from-rose-500 via-pink-400 to-fuchsia-500',
      surface:
        'bg-gradient-to-br from-rose-50/90 via-white to-pink-50/90 border-rose-200/85',
      iconBg: 'from-rose-500 to-pink-600 shadow-rose-500/30',
      hoverBorder:
        'hover:border-rose-400 focus-visible:border-rose-400 hover:shadow-[0_14px_30px_-12px_rgba(244,63,94,0.36)]',
      themeClass: 'dx-kpi-rose',
      valColor: 'text-rose-950',
      anim: 'dx-icon-bob-1',
      delay: 'dx-d4',
    },
  ];

  const allQuickActions: Array<{
    menu: MenuKey;
    label: string;
    desc: string;
    icon: typeof CalendarCheck2;
    surface: string;
    iconBg: string;
    hoverRing: string;
    themeClass: string;
    anim: string;
  }> = [
    {
      menu: 'absensi-status-hari-ini',
      label: 'Status Kelas',
      desc: 'Pantau harian',
      icon: CalendarCheck2,
      surface:
        'bg-gradient-to-br from-sky-50/90 via-white to-indigo-50/90 border-sky-200/85',
      iconBg: 'from-sky-500 to-indigo-600',
      hoverRing:
        'hover:border-sky-400 focus-visible:border-sky-400 hover:shadow-[0_12px_24px_-10px_rgba(14,165,233,0.38)]',
      themeClass: 'dx-dock-sky',
      anim: 'dx-icon-bob-1',
    },
    {
      menu: 'absensi-ketidakhadiran',
      label: 'Catat Absensi',
      desc: 'Sakit, izin, alpha',
      icon: ClipboardCheck,
      surface:
        'bg-gradient-to-br from-amber-50/90 via-white to-orange-50/90 border-amber-200/85',
      iconBg: 'from-amber-400 to-orange-500',
      hoverRing:
        'hover:border-amber-400 focus-visible:border-amber-400 hover:shadow-[0_12px_24px_-10px_rgba(245,158,11,0.38)]',
      themeClass: 'dx-dock-amber',
      anim: 'dx-icon-bob-2',
    },
    {
      menu: 'absensi-masuk-semua',
      label: 'Masuk Semua',
      desc: 'Hadir penuh 100%',
      icon: CheckCircle2,
      surface:
        'bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/90 border-emerald-200/85',
      iconBg: 'from-emerald-500 to-teal-600',
      hoverRing:
        'hover:border-emerald-400 focus-visible:border-emerald-400 hover:shadow-[0_12px_24px_-10px_rgba(16,185,129,0.38)]',
      themeClass: 'dx-dock-emerald',
      anim: 'dx-icon-bob-3',
    },
    {
      menu: 'jadwal',
      label: 'Jadwal KBM',
      desc: 'Kolom mingguan',
      icon: CalendarDays,
      surface:
        'bg-gradient-to-br from-cyan-50/90 via-white to-blue-50/90 border-cyan-200/85',
      iconBg: 'from-cyan-500 to-blue-600',
      hoverRing:
        'hover:border-cyan-400 focus-visible:border-cyan-400 hover:shadow-[0_12px_24px_-10px_rgba(6,182,212,0.38)]',
      themeClass: 'dx-dock-cyan',
      anim: 'dx-icon-bob-1',
    },
    {
      menu: 'raport-semester-peringkat',
      label: 'Peringkat',
      desc: 'Raport semester',
      icon: Trophy,
      surface:
        'bg-gradient-to-br from-violet-50/90 via-white to-fuchsia-50/90 border-violet-200/85',
      iconBg: 'from-violet-500 to-fuchsia-600',
      hoverRing:
        'hover:border-violet-400 focus-visible:border-violet-400 hover:shadow-[0_12px_24px_-10px_rgba(139,92,246,0.38)]',
      themeClass: 'dx-dock-violet',
      anim: 'dx-icon-bob-2',
    },
    {
      menu: 'curhat-daftar',
      label: 'Ruang Curhat',
      desc: 'Aspirasi siswa',
      icon: MessageSquareHeart,
      surface:
        'bg-gradient-to-br from-rose-50/90 via-white to-pink-50/90 border-rose-200/85',
      iconBg: 'from-rose-500 to-pink-600',
      hoverRing:
        'hover:border-rose-400 focus-visible:border-rose-400 hover:shadow-[0_12px_24px_-10px_rgba(244,63,94,0.38)]',
      themeClass: 'dx-dock-rose',
      anim: 'dx-icon-bob-3',
    },
  ];
  const quickActions = allQuickActions.filter((item) => allowNav(item.menu));

  const vioGridCols =
    topViolationByGradeLevel.length === 2
      ? 'md:grid-cols-2'
      : topViolationByGradeLevel.length >= 3
      ? 'md:grid-cols-2 xl:grid-cols-3'
      : '';

  return (
    <div className="space-y-4 sm:space-y-5">
      {/* ==================== HERO SHOWCASE (MIDNIGHT AURORA) ==================== */}
      <section className="relative overflow-hidden rounded-3xl dx-hero-bg text-white shadow-[0_18px_45px_-18px_rgba(15,23,42,0.55)] dx-fade">
        <div
          aria-hidden="true"
          className="pointer-events-none absolute inset-0 dx-hero-grid"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -right-20 -top-20 w-80 h-80 rounded-full bg-cyan-400/25 blur-3xl dx-orb-a"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute left-1/3 -bottom-28 w-72 h-72 rounded-full bg-violet-500/30 blur-3xl dx-orb-b"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -left-16 top-10 w-60 h-60 rounded-full bg-emerald-400/20 blur-3xl dx-orb-a"
        />

        {/* Animated luminous hairline along bottom */}
        <div
          aria-hidden="true"
          className="pointer-events-none absolute inset-x-0 bottom-0 h-[2px] overflow-hidden bg-white/10"
        >
          <div className="h-full w-1/3 bg-gradient-to-r from-transparent via-emerald-300 to-transparent dx-scan-line" />
        </div>

        <div className="relative p-5 sm:p-6 lg:p-7 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-6">
          {/* Left Editorial Column */}
          <div className="min-w-0 flex-1 space-y-3">
            <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-sky-200/90">
              <span className="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-400 via-cyan-400 to-indigo-500 text-slate-950 shadow-lg dx-icon-hero shrink-0">
                <LayoutDashboard className="w-4 h-4" />
              </span>
              <span className="font-semibold text-white/95">
                {role === 'guru'
                  ? 'Workspace Administrasi Guru'
                  : 'Portal Belajar Siswa'}
              </span>
              <span aria-hidden="true" className="text-white/35">
                ·
              </span>
              <span className="text-sky-100/85 tabular-nums">
                {formattedToday}
              </span>
              {showDashBackupBadge && (
                <>
                  <span aria-hidden="true" className="text-white/35">
                    ·
                  </span>
                  {isDashBackupConnected ? (
                    <span
                      role="status"
                      title={
                        state.autoBackupSettings?.lastStatusMessage ||
                        'Backup Otomatis Terhubung'
                      }
                      className="inline-flex items-center gap-1 text-emerald-300 font-semibold"
                    >
                      <Wifi className="w-3.5 h-3.5 shrink-0" />
                      <span>Backup Terhubung</span>
                    </span>
                  ) : (
                    <span
                      role="status"
                      title={
                        state.autoBackupSettings?.lastStatusMessage ||
                        'Backup Otomatis Terputus Hubungan'
                      }
                      className="inline-flex items-center gap-1 text-amber-300 font-semibold"
                    >
                      <WifiOff className="w-3.5 h-3.5 shrink-0" />
                      <span>Backup Terputus</span>
                    </span>
                  )}
                </>
              )}
            </div>

            {/* Animated Kinetic Title */}
            <div className="space-y-1.5">
              <h2 className="text-2xl sm:text-3xl lg:text-[34px] font-extrabold tracking-tight leading-[1.15] dx-kinetic-title font-display">
                {heroSubtitleText}
              </h2>

              {/* Smooth Moving Animated Ribbon */}
              <div
                className="dx-marquee-viewport overflow-hidden py-1 border-y border-white/10"
                aria-label={heroSubtitleText}
              >
                <div className="dx-marquee-track text-xs font-medium tracking-wide text-emerald-200/90">
                  {Array.from({ length: 6 }).map((_, idx) => (
                    <span
                      key={idx}
                      className="inline-flex items-center gap-2.5 pr-8 whitespace-nowrap shrink-0"
                    >
                      <Activity className="w-3.5 h-3.5 text-cyan-300 shrink-0" />
                      <span>{heroSubtitleText}</span>
                      <span aria-hidden="true" className="text-amber-300/75">
                        •
                      </span>
                      <span className="text-sky-200/85">
                        Pantau Harian &amp; Rekap Nilai Semester
                      </span>
                      <span aria-hidden="true" className="text-amber-300/75">
                        •
                      </span>
                    </span>
                  ))}
                </div>
              </div>
            </div>

            <p className="text-xs sm:text-sm text-slate-200/85 leading-relaxed max-w-2xl">
              {role === 'guru'
                ? 'Kelola kehadiran harian, arsip kelas masuk penuh, jadwal KBM mingguan, peringkat raport semester, catatan kedisiplinan, serta ruang aspirasi siswa dari satu kendali terpadu.'
                : 'Akses modul pembelajaran terbaru dari guru mata pelajaran dan sampaikan cerita atau kendala belajarmu secara aman melalui Ruang Curhat Siswa.'}
            </p>

            {/* Primary Inline Hero Controls */}
            <div className="pt-1 flex flex-wrap items-center gap-2.5">
              {allowNav('absensi-status-hari-ini') && (
                <button
                  type="button"
                  onClick={() => onNavigate('absensi-status-hari-ini')}
                  className="group inline-flex items-center gap-2 px-4 py-2 text-xs font-bold text-slate-950 bg-gradient-to-r from-emerald-300 via-teal-200 to-cyan-200 hover:from-white hover:to-emerald-100 rounded-xl shadow-md transition-all whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <CalendarCheck2 className="w-4 h-4 transition-transform group-hover:scale-110" />
                  <span>Status Kelas Hari Ini</span>
                  <ArrowRight className="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" />
                </button>
              )}
              {allowNav('jadwal') && (
                <button
                  type="button"
                  onClick={() => onNavigate('jadwal')}
                  className="group inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-white/10 hover:bg-white/20 border border-white/20 rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <CalendarDays className="w-4 h-4 text-amber-300 transition-transform group-hover:rotate-6" />
                  <span>Jadwal KBM</span>
                </button>
              )}
              {allowNav('raport-semester-peringkat') && (
                <button
                  type="button"
                  onClick={() => onNavigate('raport-semester-peringkat')}
                  className="group inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-white/10 hover:bg-white/20 border border-white/20 rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Trophy className="w-4 h-4 text-amber-300 transition-transform group-hover:-rotate-6" />
                  <span>Peringkat Semester</span>
                </button>
              )}
            </div>
          </div>

          {/* Right Glass Live Attendance Ring Showcase */}
          <div className="relative shrink-0 self-start xl:self-center">
            <div
              aria-hidden="true"
              className="pointer-events-none absolute -inset-2 rounded-3xl bg-gradient-to-br from-emerald-400/25 via-cyan-400/20 to-violet-500/25 blur-xl dx-ring-halo"
            />
            <div className="relative flex items-center gap-4 bg-white/[0.08] backdrop-blur-xl border border-white/[0.16] rounded-2xl p-4 sm:px-5 sm:py-4">
              <div className="relative w-[92px] h-[92px] shrink-0">
                <svg
                  viewBox="0 0 100 100"
                  className="w-full h-full -rotate-90"
                  aria-hidden="true"
                >
                  <defs>
                    <linearGradient
                      id="dashRingGrad"
                      x1="0%"
                      y1="0%"
                      x2="100%"
                      y2="100%"
                    >
                      <stop offset="0%" stopColor="#34d399" />
                      <stop offset="55%" stopColor="#38bdf8" />
                      <stop offset="100%" stopColor="#fbbf24" />
                    </linearGradient>
                  </defs>
                  <circle
                    cx="50"
                    cy="50"
                    r={ringRadius}
                    fill="none"
                    stroke="rgba(255,255,255,0.14)"
                    strokeWidth="9"
                  />
                  <circle
                    cx="50"
                    cy="50"
                    r={ringRadius}
                    fill="none"
                    stroke="url(#dashRingGrad)"
                    strokeWidth="9"
                    strokeLinecap="round"
                    strokeDasharray={ringCircumference}
                    strokeDashoffset={ringDashOffset}
                    className="transition-all duration-1000 ease-out"
                  />
                </svg>
                <div className="absolute inset-0 flex flex-col items-center justify-center text-center">
                  <span className="text-base font-extrabold font-mono tabular-nums text-white leading-none">
                    {attendanceRateLabel}
                  </span>
                  <span className="text-[10px] font-medium text-emerald-200 mt-1">
                    Hadir
                  </span>
                </div>
              </div>

              <div className="space-y-1.5 min-w-[148px]">
                <div className="text-xs font-bold text-white tracking-tight">
                  Kehadiran Hari Ini
                </div>
                <div className="text-sm font-extrabold font-mono tabular-nums text-emerald-300 leading-none">
                  {presentTodayCount} / {activeStudents.length} siswa
                </div>
                <div className="pt-1.5 border-t border-white/15">
                  <div className="text-[11px] font-mono tabular-nums text-slate-200/90">
                    Sakit {sakitCount} · Izin {izinCount} · Alpha {alphaCount}
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ==================== 4-COLUMN EXECUTIVE KPI STRIP ==================== */}
      <section className="grid grid-cols-2 lg:grid-cols-4 gap-3">
        {kpiItems.map((k) => {
          const Icon = k.icon;
          const allowed = allowNav(k.menu);
          const cardClass = `dx-kpi-card ${k.themeClass} dx-fade ${k.delay} border ${k.surface} ${k.hoverBorder} rounded-2xl p-4 flex flex-col justify-between gap-3 text-left ${
            allowed ? 'cursor-pointer' : 'cursor-default'
          }`;

          const content = (
            <>
              <div
                aria-hidden="true"
                className={`absolute inset-x-0 top-0 h-[3.5px] bg-gradient-to-r ${k.topGrad} dx-accent-strip`}
              />
              <div className="relative flex items-start justify-between gap-2 pt-0.5 w-full">
                <span className="dx-kpi-label text-xs font-bold text-slate-700 leading-snug">
                  {k.label}
                </span>
                <span
                  className={`dx-kpi-icon w-9 h-9 rounded-xl bg-gradient-to-br ${k.iconBg} text-white shadow-md flex items-center justify-center shrink-0`}
                >
                  <span className={`${k.anim} inline-flex`}>
                    <Icon className="w-[18px] h-[18px]" />
                  </span>
                </span>
              </div>
              <div className="relative w-full">
                <div
                  className={`dx-kpi-val text-2xl sm:text-3xl font-extrabold font-mono tabular-nums tracking-tight leading-none inline-block ${k.valColor}`}
                >
                  {k.val}
                </div>
                <p className="dx-kpi-sub text-[11px] text-slate-600 mt-1.5 tabular-nums truncate">
                  {k.sub}
                </p>
              </div>
            </>
          );

          return allowed ? (
            <button
              key={k.menu}
              type="button"
              onClick={() => onNavigate(k.menu)}
              className={cardClass}
            >
              {content}
            </button>
          ) : (
            <div key={k.menu} className={cardClass}>
              {content}
            </div>
          );
        })}
      </section>

      {/* ==================== SLEEK QUICK COMMAND DOCK ==================== */}
      {quickActions.length > 0 && (
        <section className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 dx-fade dx-d2">
          {quickActions.map((action) => {
            const Icon = action.icon;
            return (
              <button
                key={action.menu}
                type="button"
                onClick={() => onNavigate(action.menu)}
                className={`dx-dock-card ${action.themeClass} group flex items-center gap-2.5 p-2.5 border ${action.surface} ${action.hoverRing} rounded-2xl cursor-pointer text-left`}
              >
                <span
                  className={`dx-dock-icon relative w-9 h-9 rounded-xl bg-gradient-to-br ${action.iconBg} text-white shadow-sm flex items-center justify-center shrink-0`}
                >
                  <span className={`${action.anim} inline-flex`}>
                    <Icon className="w-4 h-4" />
                  </span>
                </span>
                <div className="relative min-w-0">
                  <div className="dx-dock-label text-xs font-bold text-slate-900 truncate leading-tight inline-block max-w-full">
                    {action.label}
                  </div>
                  <div className="dx-dock-desc text-[10px] text-slate-600 truncate mt-0.5">
                    {action.desc}
                  </div>
                </div>
              </button>
            );
          })}
        </section>
      )}

      {/* ==================== STATUS KELAS HARI INI ==================== */}
      <section className="dx-fade dx-d3">
        {/* Top 6 Kelas Ketidakhadiran */}
        <div className="dx-stat-body dx-stat-body-indigo border border-indigo-200/90 rounded-3xl overflow-hidden shadow-[0_10px_30px_-20px_rgba(67,56,202,0.28)] flex flex-col">
          <div className="px-5 py-4 dx-stat-header dx-stat-header-indigo text-white flex flex-wrap items-center justify-between gap-3">
            <div
              aria-hidden="true"
              className="pointer-events-none absolute -right-8 -top-8 w-40 h-40 rounded-full bg-cyan-400/25 blur-2xl dx-stat-orb"
            />
            <div
              aria-hidden="true"
              className="pointer-events-none absolute inset-x-0 bottom-0 h-[2px] overflow-hidden bg-white/10"
            >
              <div className="h-full w-1/3 bg-gradient-to-r from-transparent via-cyan-300 to-transparent dx-stat-scan" />
            </div>
            <div className="relative flex items-center gap-3">
              <span className="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-400 to-indigo-500 text-white flex items-center justify-center shadow-md dx-icon-bob-1 shrink-0">
                <BarChart3 className="w-4 h-4" />
              </span>
              <div>
                <h3 className="text-sm sm:text-base font-bold leading-tight font-display dx-stat-title dx-stat-title-indigo">
                  Status Kelas Hari Ini
                </h3>
                <p className="text-[11px] text-slate-300 mt-0.5">
                  Peringkat 1–5 ketidakhadiran terbanyak per jenjang · {formatDateMMDDYYYY(today)}
                </p>
              </div>
            </div>
            <div className="relative flex items-center gap-2">
              {allowNav('absensi-status-hari-ini') && (
                <button
                  type="button"
                  onClick={() => onNavigate('absensi-status-hari-ini')}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/10 hover:bg-white/20 border border-white/15 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <span>Detail</span>
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
              )}
              {allowNav('absensi-ketidakhadiran') && (
                <button
                  type="button"
                  onClick={() => onNavigate('absensi-ketidakhadiran')}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-amber-950 bg-amber-300 hover:bg-amber-200 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <span>Catat</span>
                  <Plus className="w-3.5 h-3.5" />
                </button>
              )}
            </div>
          </div>

          <div className="p-4 sm:p-5 space-y-4 flex-1">
            {/* Clean hairline-divided metric strip */}
            <div className="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-indigo-200/70 bg-white/70 border border-indigo-200/60 rounded-2xl p-3 shadow-xs">
              <div className="pb-2 sm:pb-0 sm:pr-3">
                <div className="text-[11px] font-medium text-slate-600">
                  Tidak Hadir
                </div>
                <div className="mt-0.5 text-xl font-extrabold font-mono tabular-nums text-amber-700">
                  {todayAbsences.length}{' '}
                  <span className="text-[11px] font-medium text-slate-500">
                    siswa
                  </span>
                </div>
              </div>
              <div className="pb-2 sm:pb-0 sm:px-3">
                <div className="text-[11px] font-medium text-slate-600">
                  Kelas Ada Absen
                </div>
                <div className="mt-0.5 text-xl font-extrabold font-mono tabular-nums text-rose-700">
                  {classesWithAbsences.length}{' '}
                  <span className="text-[11px] font-medium text-slate-500">
                    / {classes.length}
                  </span>
                </div>
              </div>
              <div className="pt-2 sm:pt-0 sm:px-3">
                <div className="text-[11px] font-medium text-slate-600">
                  Masuk 100%
                </div>
                <div className="mt-0.5 text-xl font-extrabold font-mono tabular-nums text-emerald-700">
                  {todayFullClasses.length}{' '}
                  <span className="text-[11px] font-medium text-slate-500">
                    kelas
                  </span>
                </div>
              </div>
              <div className="pt-2 sm:pt-0 sm:pl-3">
                <div className="text-[11px] font-medium text-slate-600">
                  Belum Dicatat
                </div>
                <div className="mt-0.5 text-xl font-extrabold font-mono tabular-nums text-sky-700">
                  {unrecordedClassesCount}{' '}
                  <span className="text-[11px] font-medium text-slate-500">
                    kelas
                  </span>
                </div>
              </div>
            </div>

            <div className="space-y-2.5">
              <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                <span className="font-bold text-indigo-950">
                  Peringkat Kelas Tidak Hadir Terbanyak
                </span>
                <div className="flex items-center gap-3 text-[11px] font-medium text-slate-700">
                  <span className="inline-flex items-center gap-1.5">
                    <span className="w-2.5 h-2.5 rounded-sm bg-amber-400" />
                    Sakit
                  </span>
                  <span className="inline-flex items-center gap-1.5">
                    <span className="w-2.5 h-2.5 rounded-sm bg-sky-500" />
                    Izin
                  </span>
                  <span className="inline-flex items-center gap-1.5">
                    <span className="w-2.5 h-2.5 rounded-sm bg-rose-500" />
                    Alpha
                  </span>
                </div>
              </div>

              {classesWithAbsences.length > 0 && absenceRankingsByGrade.length > 0 ? (
                <div
                  className={`grid grid-cols-1 gap-3.5 ${
                    absenceRankingsByGrade.length >= 3
                      ? 'md:grid-cols-2 lg:grid-cols-3'
                      : absenceRankingsByGrade.length === 2
                      ? 'md:grid-cols-2'
                      : ''
                  }`}
                >
                  {absenceRankingsByGrade.map((group) => (
                    <div
                      key={group.level}
                      className="rounded-2xl border border-indigo-200/80 overflow-hidden bg-white/90 shadow-xs flex flex-col min-w-0"
                    >
                      <div className="px-3.5 py-2.5 bg-gradient-to-r from-indigo-50/90 via-sky-50/60 to-violet-50/75 border-b border-indigo-100/90 flex items-center justify-between gap-2">
                        <span className="text-xs font-bold text-indigo-950 truncate">
                          Jenjang {group.level}
                        </span>
                        <span
                          className={`text-[11px] font-mono tabular-nums font-semibold shrink-0 ${
                            group.totalAbsent > 0 ? 'text-rose-600' : 'text-emerald-700'
                          }`}
                        >
                          {group.totalAbsent > 0
                            ? `${group.totalAbsent} absen`
                            : '0 absen'}
                        </span>
                      </div>

                      {group.topClasses.length > 0 ? (
                        <div className="divide-y divide-indigo-100/80">
                          {group.topClasses.map((item, idx) => {
                            const totalBarPct = Math.max(
                              10,
                              Math.round((item.absTodayCount / group.maxAbsent) * 1000) /
                                10
                            );
                            const sBar = (item.sCount / item.absTodayCount) * totalBarPct;
                            const iBar = (item.iCount / item.absTodayCount) * totalBarPct;
                            const aBar = (item.aCount / item.absTodayCount) * totalBarPct;
                            const rankBadge =
                              idx === 0
                                ? 'bg-gradient-to-br from-rose-500 to-red-600 text-white shadow-xs'
                                : idx === 1
                                ? 'bg-gradient-to-br from-amber-500 to-orange-500 text-white'
                                : idx === 2
                                ? 'bg-gradient-to-br from-yellow-400 to-amber-500 text-amber-950'
                                : 'bg-slate-100 text-slate-700';

                            return (
                              <div
                                key={item.cls.id}
                                className={`group relative px-3 sm:px-3.5 py-2.5 flex items-center gap-2 transition-colors hover:bg-indigo-50/55 min-w-0 ${
                                  idx === 0 ? 'bg-rose-50/25' : ''
                                }`}
                              >
                                <span
                                  className={`inline-flex items-center justify-center min-w-[32px] px-1.5 py-0.5 rounded-lg text-[11px] font-bold font-mono tabular-nums shrink-0 ${rankBadge}`}
                                >
                                  #{idx + 1}
                                </span>

                                <span
                                  className="flex-1 min-w-0 text-xs font-bold text-slate-900 truncate whitespace-nowrap"
                                  title={`${item.cls.name} · Wali ${item.waliName} · ${item.studentCount} siswa · S:${item.sCount} I:${item.iCount} A:${item.aCount} (${item.absentPct}%)`}
                                >
                                  {item.cls.name}
                                </span>

                                <span
                                  className="shrink-0 text-[10px] font-mono tabular-nums text-slate-500 whitespace-nowrap"
                                  title={`Sakit ${item.sCount} · Izin ${item.iCount} · Alpha ${item.aCount}`}
                                >
                                  {item.sCount}/{item.iCount}/{item.aCount}
                                </span>

                                <div
                                  className={`${
                                    absenceRankingsByGrade.length >= 3
                                      ? 'hidden 2xl:flex w-12'
                                      : 'hidden sm:flex w-16 md:w-20'
                                  } relative h-1.5 bg-slate-100 rounded-full overflow-hidden shrink-0 dx-bar-shimmer`}
                                >
                                  {sBar > 0 && (
                                    <div
                                      className="h-full bg-gradient-to-r from-amber-400 to-orange-400 dx-bar-grow"
                                      style={{ width: `${sBar.toFixed(2)}%` }}
                                    />
                                  )}
                                  {iBar > 0 && (
                                    <div
                                      className="h-full bg-gradient-to-r from-sky-400 to-blue-500 dx-bar-grow"
                                      style={{ width: `${iBar.toFixed(2)}%` }}
                                    />
                                  )}
                                  {aBar > 0 && (
                                    <div
                                      className="h-full bg-gradient-to-r from-rose-500 to-red-500 dx-bar-grow"
                                      style={{ width: `${aBar.toFixed(2)}%` }}
                                    />
                                  )}
                                </div>

                                <span className="shrink-0 text-right text-xs font-bold font-mono tabular-nums text-slate-900 whitespace-nowrap">
                                  {item.absTodayCount}{' '}
                                  <span className="text-[10px] font-semibold text-amber-700">
                                    ({item.absentPct}%)
                                  </span>
                                </span>
                              </div>
                            );
                          })}
                        </div>
                      ) : (
                        <div className="px-4 py-6 text-center text-xs font-semibold text-emerald-800 bg-gradient-to-br from-emerald-50/55 to-teal-50/35 flex-1 flex items-center justify-center gap-2">
                          <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
                          <span>Nihil tidak hadir</span>
                        </div>
                      )}
                    </div>
                  ))}
                </div>
              ) : (
                <div className="py-8 px-4 text-center rounded-2xl bg-gradient-to-br from-emerald-50/80 via-white to-teal-50/70 border border-emerald-200/70">
                  <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center mx-auto mb-2.5 shadow-md dx-icon-bob-2">
                    <ShieldCheck className="w-5 h-5" />
                  </div>
                  <div className="text-sm font-bold text-emerald-950">
                    Kehadiran Sekolah Prima Hari Ini
                  </div>
                  <p className="text-xs text-emerald-800/80 mt-1">
                    {classes.length > 0
                      ? `${todayFullClasses.length} dari ${classes.length} kelas tercatat hadir penuh (100%). Belum ada siswa absen.`
                      : 'Belum ada data rombongan belajar terdaftar.'}
                  </p>
                </div>
              )}
            </div>
          </div>
        </div>

      </section>

      {/* ==================== PERINGKAT 1–5 SEMESTER (WITH LEVEL FILTER) ==================== */}
      <section className="dx-stat-body dx-stat-body-amber border border-sky-200/85 rounded-3xl overflow-hidden shadow-[0_10px_28px_-18px_rgba(14,165,233,0.22)] dx-fade dx-d4">
        <div className="px-5 py-4 dx-stat-header dx-stat-header-amber text-slate-800 flex flex-wrap items-center justify-between gap-3">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -right-10 -top-8 w-44 h-44 rounded-full bg-white/70 blur-2xl dx-stat-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute left-1/4 -bottom-10 w-36 h-36 rounded-full bg-sky-300/30 blur-2xl dx-stat-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-x-0 bottom-0 h-[2px] overflow-hidden bg-sky-200/45"
          >
            <div className="h-full w-1/3 bg-gradient-to-r from-transparent via-sky-500/80 to-transparent dx-stat-scan" />
          </div>
          <div className="relative flex items-center gap-3">
            <span className="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center shadow-sm dx-icon-bob-3 shrink-0">
              <Award className="w-4 h-4" />
            </span>
            <div>
              <h3 className="text-sm sm:text-base font-bold leading-tight font-display dx-stat-title dx-stat-title-amber">
                Peringkat 1–5 Raport Semester
              </h3>
              <p className="text-[11px] text-slate-600 mt-0.5">
                Capaian rerata nilai tertinggi tiap jenjang tingkat kelas
              </p>
            </div>
          </div>

          <div className="relative flex flex-wrap items-center gap-2">
            {gradeLevelRankings.length > 1 && (
              <div className="inline-flex items-center gap-1 p-1 rounded-xl bg-white/75 border border-sky-200/85">
                <button
                  type="button"
                  onClick={() => setSelectedRankLevel('ALL')}
                  className={`px-2.5 py-1 text-[11px] rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                    selectedRankLevel === 'ALL'
                      ? 'font-bold bg-sky-600 text-white shadow-xs'
                      : 'font-semibold text-slate-600 hover:text-sky-800 hover:bg-white'
                  }`}
                >
                  Semua
                </button>
                {gradeLevelRankings.map((g) => (
                  <button
                    key={g.level}
                    type="button"
                    onClick={() => setSelectedRankLevel(g.level)}
                    className={`px-2.5 py-1 text-[11px] rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                      selectedRankLevel === g.level
                        ? 'font-bold bg-sky-600 text-white shadow-xs'
                        : 'font-semibold text-slate-600 hover:text-sky-800 hover:bg-white'
                    }`}
                  >
                    {g.level}
                  </button>
                ))}
              </div>
            )}
            {allowNav('raport-semester-peringkat') && (
              <button
                type="button"
                onClick={() => onNavigate('raport-semester-peringkat')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-sky-900 bg-white/90 hover:bg-white border border-sky-200/90 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <span>Lihat Semua</span>
                <ArrowRight className="w-3.5 h-3.5" />
              </button>
            )}
          </div>
        </div>

        <div className="p-4 sm:p-5">
          {visibleRankings.length > 0 ? (
            <div
              className={`grid grid-cols-1 gap-3.5 ${
                visibleRankings.length >= 3
                  ? 'md:grid-cols-2 lg:grid-cols-3'
                  : visibleRankings.length === 2
                  ? 'md:grid-cols-2'
                  : ''
              }`}
            >
              {visibleRankings.map((group) => (
                <div
                  key={group.level}
                  className="rounded-2xl border border-sky-200/80 overflow-hidden bg-white/90 shadow-xs flex flex-col min-w-0"
                >
                  <div className="px-3.5 py-2.5 bg-gradient-to-r from-sky-50/90 via-cyan-50/60 to-teal-50/75 border-b border-sky-100/90 flex items-center justify-between gap-2">
                    <span className="text-xs font-bold text-sky-950 truncate">
                      Jenjang {group.level}
                    </span>
                    <span className="text-[11px] font-medium text-teal-700/90 shrink-0">
                      Top 5 Semester
                    </span>
                  </div>

                  <div className="divide-y divide-sky-100/80">
                    {group.topStudents.map((item, idx) => {
                      const style = RANK_STYLES[idx] ?? RANK_STYLES[4];
                      const barWidth = Math.max(10, Math.min(100, item.avg));

                      return (
                        <div
                          key={item.stu.id}
                          className={`group relative px-3 sm:px-3.5 py-2.5 flex items-center gap-2 transition-colors hover:bg-sky-50/65 min-w-0 ${
                            idx === 0 ? 'bg-amber-50/25' : ''
                          }`}
                        >
                          <span
                            className={`inline-flex items-center justify-center gap-1 min-w-[36px] px-1.5 py-0.5 rounded-lg text-[11px] font-bold font-mono tabular-nums shrink-0 ${style.medal}`}
                          >
                            {idx === 0 && (
                              <span className="dx-crown-float inline-flex">
                                <Crown className="w-3 h-3 shrink-0" />
                              </span>
                            )}
                            #{idx + 1}
                          </span>

                          <span
                            className="flex-1 min-w-0 text-xs font-bold text-slate-800 truncate whitespace-nowrap"
                            title={`${item.stu.name} (${item.clsName} · NIS ${item.stu.nis})`}
                          >
                            {item.stu.name}
                          </span>

                          <span
                            className="shrink-0 text-[11px] font-semibold text-slate-500 whitespace-nowrap max-w-[60px] truncate"
                            title={item.clsName}
                          >
                            {item.clsName}
                          </span>

                          <div
                            className={`${
                              visibleRankings.length >= 3 ? 'hidden 2xl:block w-12' : 'hidden sm:block w-16 md:w-20'
                            } relative h-1.5 bg-sky-100/85 rounded-full overflow-hidden shrink-0 dx-bar-shimmer`}
                          >
                            <div
                              className={`h-full rounded-full bg-gradient-to-r ${style.bar} dx-bar-grow`}
                              style={{ width: `${barWidth.toFixed(1)}%` }}
                            />
                          </div>

                          <span
                            className={`shrink-0 w-9 text-right text-xs font-bold font-mono tabular-nums ${style.score}`}
                            title={`Rerata ${item.avg.toFixed(1)}`}
                          >
                            {item.avg.toFixed(1)}
                          </span>
                        </div>
                      );
                    })}
                  </div>
                </div>
              ))}
            </div>
          ) : (
            <div className="rounded-2xl border border-sky-200/80 bg-gradient-to-br from-sky-50/80 via-white to-teal-50/70 p-6 text-center">
              <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center mx-auto mb-2.5 shadow-sm dx-icon-bob-1">
                <Trophy className="w-5 h-5" />
              </div>
              <div className="text-sm font-bold text-sky-950">
                Belum Ada Data Nilai Raport Semester
              </div>
              <p className="text-xs text-slate-600 mt-1">
                Peringkat 1–5 setiap jenjang kelas akan muncul otomatis setelah
                nilai raport diinput.
              </p>
            </div>
          )}
        </div>
      </section>

      {/* ==================== STATISTIK POIN PELANGGARAN ==================== */}
      <section className="dx-stat-body dx-stat-body-rose border border-indigo-200/80 rounded-3xl overflow-hidden shadow-[0_10px_28px_-18px_rgba(99,102,241,0.2)] dx-fade dx-d5">
        <div className="px-5 py-4 dx-stat-header dx-stat-header-rose text-slate-800 flex flex-wrap items-center justify-between gap-3">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -right-10 -top-8 w-44 h-44 rounded-full bg-white/70 blur-2xl dx-stat-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute left-1/4 -bottom-10 w-36 h-36 rounded-full bg-violet-300/25 blur-2xl dx-stat-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-x-0 bottom-0 h-[2px] overflow-hidden bg-indigo-200/45"
          >
            <div className="h-full w-1/3 bg-gradient-to-r from-transparent via-violet-500/75 to-transparent dx-stat-scan" />
          </div>
          <div className="relative flex items-center gap-3">
            <span className="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 via-violet-500 to-rose-400 text-white flex items-center justify-center shadow-sm dx-icon-bob-1 shrink-0">
              <ShieldAlert className="w-4 h-4" />
            </span>
            <div>
              <h3 className="text-sm sm:text-base font-bold leading-tight font-display dx-stat-title dx-stat-title-rose">
                Akumulasi Poin Pelanggaran (Top 1–5)
              </h3>
              <p className="text-[11px] text-slate-600 mt-0.5">
                Pemantauan ketertiban siswa per jenjang tingkat kelas
              </p>
            </div>
          </div>
          {allowNav('kedisiplinan-point') && (
            <button
              type="button"
              onClick={() => onNavigate('kedisiplinan-point')}
              className="relative inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-indigo-900 bg-white/90 hover:bg-white border border-indigo-200/90 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
            >
              <span>Lihat Rekap Poin</span>
              <ArrowRight className="w-3.5 h-3.5" />
            </button>
          )}
        </div>

        <div className="p-4 sm:p-5">
          {topViolationByGradeLevel.length > 0 && hasAnyViolations ? (
            <div className={`grid grid-cols-1 gap-4 ${vioGridCols}`}>
              {topViolationByGradeLevel.map((group) => (
                <div
                  key={group.level}
                  className="rounded-2xl border border-indigo-100/90 overflow-hidden flex flex-col bg-white/85 shadow-xs"
                >
                  <div className="px-4 py-2.5 bg-gradient-to-r from-indigo-50/85 via-sky-50/60 to-violet-50/75 border-b border-indigo-100/90 flex items-center justify-between gap-2">
                    <span className="text-xs font-bold text-indigo-950">
                      Jenjang {group.level}
                    </span>
                    <span
                      className={`text-[11px] font-mono tabular-nums font-semibold ${
                        group.topStudents.length > 0
                          ? 'text-rose-600'
                          : 'text-teal-700'
                      }`}
                    >
                      {group.topStudents.length > 0
                        ? `${group.violatorCount} siswa · ${group.totalPoints} pt`
                        : '0 pelanggaran'}
                    </span>
                  </div>

                  {group.topStudents.length > 0 ? (
                    <div className="divide-y divide-indigo-50 bg-white/90">
                      {group.topStudents.map((item) => {
                        const rank = item.rank;
                        const barPct = Math.max(
                          10,
                          Math.round((item.points / group.maxPoints) * 100)
                        );
                        const rankCls =
                          rank === 1
                            ? 'bg-gradient-to-br from-rose-400 to-pink-500 text-white shadow-xs'
                            : rank === 2
                            ? 'bg-gradient-to-br from-violet-400 to-indigo-500 text-white'
                            : rank === 3
                            ? 'bg-gradient-to-br from-sky-400 to-cyan-500 text-white'
                            : 'bg-slate-100 text-slate-700';

                        return (
                          <div
                            key={item.stu.id}
                            className="px-4 py-2.5 hover:bg-sky-50/55 transition-colors space-y-1.5"
                          >
                            <div className="flex items-center justify-between gap-2">
                              <div className="flex items-center gap-2.5 min-w-0">
                                <span
                                  className={`w-5 h-5 rounded-md text-[10px] font-bold font-mono tabular-nums inline-flex items-center justify-center shrink-0 ${rankCls}`}
                                >
                                  {rank}
                                </span>
                                <div className="min-w-0">
                                  <div className="text-xs font-bold text-slate-800 truncate">
                                    {item.stu.name}
                                  </div>
                                  <div className="text-[10px] font-mono text-slate-500 truncate tabular-nums">
                                    {item.clsName} · NIS {item.stu.nis}
                                  </div>
                                </div>
                              </div>
                              <span className="shrink-0 text-xs font-bold font-mono tabular-nums text-rose-600">
                                +{item.points} pt
                              </span>
                            </div>
                            <div className="relative w-full h-1.5 bg-indigo-100/75 rounded-full overflow-hidden dx-bar-shimmer">
                              <div
                                className="h-full rounded-full bg-gradient-to-r from-sky-400 via-violet-400 to-rose-400 dx-bar-grow"
                                style={{ width: `${barPct}%` }}
                              />
                            </div>
                          </div>
                        );
                      })}
                    </div>
                  ) : (
                    <div className="px-4 py-5 text-center text-xs font-semibold text-teal-800 bg-gradient-to-br from-teal-50/60 to-sky-50/40 flex-1 flex items-center justify-center gap-2">
                      <CheckCircle2 className="w-4 h-4 text-teal-600 shrink-0" />
                      <span>Bersih · Belum ada pelanggaran</span>
                    </div>
                  )}
                </div>
              ))}
            </div>
          ) : (
            <div className="p-6 text-center rounded-2xl border border-teal-200/80 bg-gradient-to-br from-emerald-50/80 via-white to-sky-50/70">
              <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-teal-500 to-emerald-500 text-white flex items-center justify-center mx-auto mb-2.5 shadow-sm dx-icon-bob-2">
                <ShieldCheck className="w-5 h-5" />
              </div>
              <div className="text-sm font-bold text-teal-950">
                Disiplin Terjaga! Belum Ada Poin Pelanggaran
              </div>
              <p className="text-xs text-slate-600 mt-1">
                Seluruh jenjang kelas saat ini berada dalam kondisi tertib dan
                kondusif.
              </p>
            </div>
          )}
        </div>
      </section>
    </div>
  );
}
