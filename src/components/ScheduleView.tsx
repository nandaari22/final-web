import {
  BookOpen,
  CalendarDays,
  Check,
  Clock,
  Coffee,
  Columns3,
  Download,
  Edit3,
  List,
  Lock,
  MapPin,
  Plus,
  Printer,
  Search,
  Sparkles,
  Trash2,
  UserCheck,
  Wand2,
  X,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import * as XLSX from 'xlsx';
import { api } from '../api.ts';
import type { ClassRoom, ScheduleItem, SubjectItem, UserRole } from '../types.ts';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';

interface ScheduleViewProps {
  classes: ClassRoom[];
  subjects: SubjectItem[];
  schedules: ScheduleItem[];
  role: UserRole;
  isAdmin?: boolean;
  isReadOnlyRole?: boolean;
  initialClassId?: string;
  lockSelection?: boolean;
  onRefresh: () => Promise<void>;
}

type DayName = 'Senin' | 'Selasa' | 'Rabu' | 'Kamis' | 'Jumat' | 'Sabtu';
type ViewMode = 'column' | 'list';
type BreakCount = 1 | 2;
type GenerateTargetScope = 'all' | 'grade' | 'current';
type GenerateFillMode = 'auto-subjects' | 'template';
type GenerateSaveMode = 'merge' | 'replace';

const DAYS: DayName[] = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

const DAY_THEMES: Record<
  DayName,
  {
    activeBtn: string;
    headerGrad: string;
    colHeaderBg: string;
    colHeaderText: string;
    border: string;
    badgeBg: string;
    timeText: string;
    rowHover: string;
  }
> = {
  Senin: {
    activeBtn: 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white shadow-sm',
    headerGrad: 'from-indigo-600 via-blue-600 to-cyan-600',
    colHeaderBg: 'bg-indigo-50/90 border-indigo-200/80',
    colHeaderText: 'text-indigo-950',
    border: 'border-indigo-200/80',
    badgeBg: 'bg-indigo-50 text-indigo-800 border-indigo-200',
    timeText: 'text-indigo-800 bg-indigo-50/90 border-indigo-200/80',
    rowHover: 'hover:bg-indigo-50/35',
  },
  Selasa: {
    activeBtn: 'bg-gradient-to-r from-teal-600 to-emerald-600 text-white shadow-sm',
    headerGrad: 'from-teal-600 via-emerald-600 to-cyan-600',
    colHeaderBg: 'bg-teal-50/90 border-teal-200/80',
    colHeaderText: 'text-teal-950',
    border: 'border-teal-200/80',
    badgeBg: 'bg-teal-50 text-teal-800 border-teal-200',
    timeText: 'text-teal-800 bg-teal-50/90 border-teal-200/80',
    rowHover: 'hover:bg-teal-50/35',
  },
  Rabu: {
    activeBtn: 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-sm',
    headerGrad: 'from-amber-500 via-orange-500 to-rose-500',
    colHeaderBg: 'bg-amber-50/90 border-amber-200/80',
    colHeaderText: 'text-amber-950',
    border: 'border-amber-200/80',
    badgeBg: 'bg-amber-50 text-amber-900 border-amber-200',
    timeText: 'text-amber-900 bg-amber-50/90 border-amber-200/80',
    rowHover: 'hover:bg-amber-50/35',
  },
  Kamis: {
    activeBtn: 'bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white shadow-sm',
    headerGrad: 'from-violet-600 via-purple-600 to-fuchsia-600',
    colHeaderBg: 'bg-violet-50/90 border-violet-200/80',
    colHeaderText: 'text-violet-950',
    border: 'border-violet-200/80',
    badgeBg: 'bg-violet-50 text-violet-800 border-violet-200',
    timeText: 'text-violet-800 bg-violet-50/90 border-violet-200/80',
    rowHover: 'hover:bg-violet-50/35',
  },
  Jumat: {
    activeBtn: 'bg-gradient-to-r from-sky-600 to-cyan-600 text-white shadow-sm',
    headerGrad: 'from-sky-600 via-cyan-600 to-teal-500',
    colHeaderBg: 'bg-sky-50/90 border-sky-200/80',
    colHeaderText: 'text-sky-950',
    border: 'border-sky-200/80',
    badgeBg: 'bg-sky-50 text-sky-800 border-sky-200',
    timeText: 'text-sky-800 bg-sky-50/90 border-sky-200/80',
    rowHover: 'hover:bg-sky-50/35',
  },
  Sabtu: {
    activeBtn: 'bg-gradient-to-r from-rose-500 to-pink-600 text-white shadow-sm',
    headerGrad: 'from-rose-600 via-pink-600 to-orange-500',
    colHeaderBg: 'bg-rose-50/90 border-rose-200/80',
    colHeaderText: 'text-rose-950',
    border: 'border-rose-200/80',
    badgeBg: 'bg-rose-50 text-rose-800 border-rose-200',
    timeText: 'text-rose-800 bg-rose-50/90 border-rose-200/80',
    rowHover: 'hover:bg-rose-50/35',
  },
};

const SUBJECT_SWATCHES = [
  {
    iconBg: 'bg-gradient-to-br from-indigo-500 to-blue-600 text-white',
    numBg: 'bg-indigo-100 text-indigo-800',
    cellBg: 'bg-indigo-50/55 border-indigo-200/80 hover:border-indigo-300',
    titleText: 'text-indigo-950',
  },
  {
    iconBg: 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white',
    numBg: 'bg-emerald-100 text-emerald-800',
    cellBg: 'bg-emerald-50/55 border-emerald-200/80 hover:border-emerald-300',
    titleText: 'text-emerald-950',
  },
  {
    iconBg: 'bg-gradient-to-br from-amber-500 to-orange-500 text-white',
    numBg: 'bg-amber-100 text-amber-900',
    cellBg: 'bg-amber-50/55 border-amber-200/80 hover:border-amber-300',
    titleText: 'text-amber-950',
  },
  {
    iconBg: 'bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white',
    numBg: 'bg-violet-100 text-violet-800',
    cellBg: 'bg-violet-50/55 border-violet-200/80 hover:border-violet-300',
    titleText: 'text-violet-950',
  },
  {
    iconBg: 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white',
    numBg: 'bg-sky-100 text-sky-800',
    cellBg: 'bg-sky-50/55 border-sky-200/80 hover:border-sky-300',
    titleText: 'text-sky-950',
  },
  {
    iconBg: 'bg-gradient-to-br from-rose-500 to-pink-600 text-white',
    numBg: 'bg-rose-100 text-rose-800',
    cellBg: 'bg-rose-50/55 border-rose-200/80 hover:border-rose-300',
    titleText: 'text-rose-950',
  },
];

function getSubjectSwatch(subject: string) {
  let hash = 0;
  for (let i = 0; i < subject.length; i++) {
    hash = (hash * 31 + subject.charCodeAt(i)) >>> 0;
  }
  return SUBJECT_SWATCHES[hash % SUBJECT_SWATCHES.length];
}

function isBreakScheduleItem(item: Pick<ScheduleItem, 'subject' | 'note'>): boolean {
  const s = `${item.subject || ''} ${item.note || ''}`.toLowerCase();
  return /\b(istirahat|ishoma|break)\b/i.test(s);
}

function parseTimeRangeMinutes(slot: string): { start: number; end: number } {
  const matches = Array.from(String(slot || '').matchAll(/(\d{1,2})[:.](\d{2})/g));
  if (matches.length === 0) return { start: 9999, end: 9999 };
  const start = Number(matches[0][1]) * 60 + Number(matches[0][2]);
  const end =
    matches.length >= 2
      ? Number(matches[1][1]) * 60 + Number(matches[1][2])
      : start;
  return { start, end };
}

function formatMinutesToHHMM(totalMinutes: number): string {
  const clamped = ((Math.round(totalMinutes) % (24 * 60)) + 24 * 60) % (24 * 60);
  const hh = String(Math.floor(clamped / 60)).padStart(2, '0');
  const mm = String(clamped % 60).padStart(2, '0');
  return `${hh}:${mm}`;
}

function parseHHMMToMinutes(value: string, fallbackMinutes = 7 * 60): number {
  const m = String(value || '').match(/^(\d{1,2}):(\d{2})$/);
  if (!m) return fallbackMinutes;
  const hh = Math.min(23, Math.max(0, Number(m[1])));
  const mm = Math.min(59, Math.max(0, Number(m[2])));
  return hh * 60 + mm;
}

interface GeneratedSlotDef {
  kind: 'lesson' | 'break';
  periodNumber?: number;
  breakNumber?: 1 | 2;
  label: string;
  timeSlot: string;
  durationMinutes: number;
}

function buildDailyTimeline(opts: {
  startTime: string;
  minutesPerPeriod: number;
  totalPeriods: number;
  breakCount: BreakCount;
  break1After: number;
  break1Minutes: number;
  break2After: number;
  break2Minutes: number;
}): GeneratedSlotDef[] {
  const slots: GeneratedSlotDef[] = [];
  const startMin = parseHHMMToMinutes(opts.startTime, 7 * 60);
  const durLesson = Math.max(15, Math.min(180, Math.round(opts.minutesPerPeriod || 40)));
  const countPeriods = Math.max(1, Math.min(14, Math.round(opts.totalPeriods || 8)));
  const b1After = Math.max(1, Math.min(countPeriods, Math.round(opts.break1After || 3)));
  const b1Dur = Math.max(5, Math.min(90, Math.round(opts.break1Minutes || 15)));
  const b2After = Math.max(b1After + 1, Math.min(countPeriods, Math.round(opts.break2After || 6)));
  const b2Dur = Math.max(5, Math.min(90, Math.round(opts.break2Minutes || 15)));

  let cursor = startMin;
  for (let p = 1; p <= countPeriods; p++) {
    const lessonStart = formatMinutesToHHMM(cursor);
    const lessonEnd = formatMinutesToHHMM(cursor + durLesson);
    slots.push({
      kind: 'lesson',
      periodNumber: p,
      label: `Jam Ke-${p}`,
      timeSlot: `${lessonStart} - ${lessonEnd}`,
      durationMinutes: durLesson,
    });
    cursor += durLesson;

    if (p === b1After && p < countPeriods) {
      const brStart = formatMinutesToHHMM(cursor);
      const brEnd = formatMinutesToHHMM(cursor + b1Dur);
      slots.push({
        kind: 'break',
        breakNumber: 1,
        label: 'Istirahat 1',
        timeSlot: `${brStart} - ${brEnd}`,
        durationMinutes: b1Dur,
      });
      cursor += b1Dur;
    }

    if (opts.breakCount === 2 && p === b2After && p < countPeriods) {
      const brStart = formatMinutesToHHMM(cursor);
      const brEnd = formatMinutesToHHMM(cursor + b2Dur);
      slots.push({
        kind: 'break',
        breakNumber: 2,
        label: 'Istirahat 2',
        timeSlot: `${brStart} - ${brEnd}`,
        durationMinutes: b2Dur,
      });
      cursor += b2Dur;
    }
  }
  return slots;
}

export function ScheduleView({
  classes,
  subjects,
  schedules,
  role,
  isAdmin = false,
  isReadOnlyRole = false,
  initialClassId,
  lockSelection = false,
  onRefresh,
}: ScheduleViewProps) {
  const isReadOnly = Boolean(isReadOnlyRole || role === 'siswa');
  const canEdit = !isReadOnly && (role === 'guru' || isAdmin);
  const lockTooltip = 'Terkunci · Akun Siswa & Sekretaris hanya dapat melihat jadwal';

  const gradeLevelOptions = useMemo(() => {
    const levels = Array.from(
      new Set(classes.map((c) => c.gradeLevel?.trim() || 'Lainnya'))
    );
    const rank = (lvl: string) => {
      const upper = lvl.toUpperCase();
      const romanMatch = upper.match(/\b(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)\b/);
      if (romanMatch) {
        const map: Record<string, number> = {
          I: 1,
          II: 2,
          III: 3,
          IV: 4,
          V: 5,
          VI: 6,
          VII: 7,
          VIII: 8,
          IX: 9,
          X: 10,
          XI: 11,
          XII: 12,
        };
        return map[romanMatch[1]] ?? 99;
      }
      const numMatch = upper.match(/\d+/);
      if (numMatch) return Number(numMatch[0]);
      return 999;
    };
    return levels.sort((a, b) => rank(a) - rank(b) || a.localeCompare(b, 'id'));
  }, [classes]);

  const lockedClassObj = useMemo(
    () => (initialClassId ? classes.find((c) => c.id === initialClassId) : undefined),
    [classes, initialClassId]
  );
  const lockClassSelection = Boolean(lockSelection && lockedClassObj);

  const [selectedGradeLevel, setSelectedGradeLevel] = useState<string>(
    () =>
      lockedClassObj?.gradeLevel?.trim() ||
      classes[0]?.gradeLevel?.trim() ||
      gradeLevelOptions[0] ||
      ''
  );
  const [selectedClassId, setSelectedClassId] = useState<string>(
    lockedClassObj?.id || classes[0]?.id || ''
  );
  const [viewMode, setViewMode] = useState<ViewMode>('column');
  const [selectedDay, setSelectedDay] = useState<DayName>('Senin');
  const [searchQuery, setSearchQuery] = useState('');

  // Add / Edit modal state
  const [showModal, setShowModal] = useState(false);
  const [editingId, setEditingId] = useState<string | null>(null);
  const [formDay, setFormDay] = useState<DayName>('Senin');
  const [timeSlot, setTimeSlot] = useState('07:00 - 07:40');
  const [subjectName, setSubjectName] = useState(subjects[0]?.name || 'Matematika');
  const [teacherName, setTeacherName] = useState(subjects[0]?.teacherName || 'Guru Pengampu');
  const [room, setRoom] = useState('');
  const [note, setNote] = useState('');
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  // Auto-generate modal state
  const [showGenModal, setShowGenModal] = useState(false);
  const [genTargetScope, setGenTargetScope] = useState<GenerateTargetScope>('all');
  const [genDays, setGenDays] = useState<DayName[]>(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']);
  const [genStartTime, setGenStartTime] = useState('07:00');
  const [genLessonMinutes, setGenLessonMinutes] = useState(40);
  const [genPeriodsPerDay, setGenPeriodsPerDay] = useState(8);
  const [genFridayPeriods, setGenFridayPeriods] = useState(6);
  const [genBreakCount, setGenBreakCount] = useState<BreakCount>(2);
  const [genBreak1After, setGenBreak1After] = useState(3);
  const [genBreak1Minutes, setGenBreak1Minutes] = useState(15);
  const [genBreak2After, setGenBreak2After] = useState(6);
  const [genBreak2Minutes, setGenBreak2Minutes] = useState(15);
  const [genFillMode, setGenFillMode] = useState<GenerateFillMode>('auto-subjects');
  const [genSaveMode, setGenSaveMode] = useState<GenerateSaveMode>('replace');
  const [genSaving, setGenSaving] = useState(false);
  const [genError, setGenError] = useState('');

  const [confirmDeleteAll, setConfirmDeleteAll] = useState(false);
  const [deletingAll, setDeletingAll] = useState(false);
  const [notice, setNotice] = useState('');
  const [noticeTone, setNoticeTone] = useState<'success' | 'error'>('success');

  const effectiveGradeLevel = lockClassSelection
    ? lockedClassObj?.gradeLevel?.trim() || 'Lainnya'
    : gradeLevelOptions.includes(selectedGradeLevel)
    ? selectedGradeLevel
    : gradeLevelOptions[0] || '';

  const classesByGrade = useMemo(() => {
    if (!effectiveGradeLevel) return classes;
    return classes.filter(
      (c) => (c.gradeLevel?.trim() || 'Lainnya') === effectiveGradeLevel
    );
  }, [classes, effectiveGradeLevel]);

  const effectiveClassId =
    lockClassSelection && lockedClassObj
      ? lockedClassObj.id
      : classesByGrade.some((c) => c.id === selectedClassId)
      ? selectedClassId
      : classesByGrade[0]?.id || '';

  const currentClass = useMemo(
    () => classes.find((c) => c.id === effectiveClassId),
    [classes, effectiveClassId]
  );

  const classSchedules = useMemo(() => {
    return schedules.filter((s) => s.classId === effectiveClassId);
  }, [schedules, effectiveClassId]);

  const dayCounts = useMemo(() => {
    const counts: Record<DayName, number> = {
      Senin: 0,
      Selasa: 0,
      Rabu: 0,
      Kamis: 0,
      Jumat: 0,
      Sabtu: 0,
    };
    for (const s of classSchedules) {
      if (s.day in counts && !isBreakScheduleItem(s)) {
        counts[s.day as DayName] += 1;
      }
    }
    return counts;
  }, [classSchedules]);

  const filteredSchedules = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return classSchedules
      .filter((s) => {
        if (s.day !== selectedDay) return false;
        if (!q) return true;
        return `${s.subject} ${s.teacherName} ${s.timeSlot} ${s.room} ${s.note || ''}`.toLowerCase().includes(q);
      })
      .sort((a, b) => {
        const ta = parseTimeRangeMinutes(a.timeSlot);
        const tb = parseTimeRangeMinutes(b.timeSlot);
        return ta.start - tb.start || ta.end - tb.end || a.timeSlot.localeCompare(b.timeSlot);
      });
  }, [classSchedules, selectedDay, searchQuery]);

  // Weekly Column Grid Rows: unique timeSlots sorted chronologically
  const columnMatrixRows = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    const slotMap = new Map<string, Partial<Record<DayName, ScheduleItem[]>>>();

    for (const item of classSchedules) {
      const slotKey = item.timeSlot.trim() || '07:00 - 07:40';
      if (q) {
        const matchesQuery = `${item.subject} ${item.teacherName} ${item.timeSlot} ${item.room} ${item.note || ''}`
          .toLowerCase()
          .includes(q);
        if (!matchesQuery && !isBreakScheduleItem(item)) {
          continue;
        }
      }
      if (!slotMap.has(slotKey)) {
        slotMap.set(slotKey, {});
      }
      const bucket = slotMap.get(slotKey)!;
      const dayKey = item.day as DayName;
      if (!bucket[dayKey]) bucket[dayKey] = [];
      bucket[dayKey]!.push(item);
    }

    const sortedSlots = Array.from(slotMap.entries())
      .map(([slot, byDay]) => {
        const allItems = DAYS.flatMap((d) => byDay[d] || []);
        const isBreakRow =
          allItems.length > 0 && allItems.every((it) => isBreakScheduleItem(it));
        return {
          timeSlot: slot,
          byDay,
          allItems,
          isBreakRow,
          sortKey: parseTimeRangeMinutes(slot),
        };
      })
      .filter((r) => !q || r.allItems.some((it) => !isBreakScheduleItem(it)) || r.allItems.some((it) => `${it.subject} ${it.note || ''} ${it.timeSlot}`.toLowerCase().includes(q)))
      .sort(
        (a, b) =>
          a.sortKey.start - b.sortKey.start ||
          a.sortKey.end - b.sortKey.end ||
          a.timeSlot.localeCompare(b.timeSlot)
      );

    let lessonSeq = 0;
    return sortedSlots.map((row) => {
      if (!row.isBreakRow) lessonSeq += 1;
      return {
        ...row,
        periodLabel: row.isBreakRow ? 'Istirahat' : `Jam Ke-${lessonSeq}`,
      };
    });
  }, [classSchedules, searchQuery]);

  const lessonSessionCount = useMemo(
    () => classSchedules.filter((s) => !isBreakScheduleItem(s)).length,
    [classSchedules]
  );

  const uniqueSubjectsCount = useMemo(
    () =>
      new Set(
        classSchedules
          .filter((s) => !isBreakScheduleItem(s))
          .map((s) => s.subject.trim())
          .filter(Boolean)
      ).size,
    [classSchedules]
  );

  const uniqueTeachersCount = useMemo(
    () =>
      new Set(
        classSchedules
          .filter((s) => !isBreakScheduleItem(s))
          .map((s) => s.teacherName.trim())
          .filter((t) => Boolean(t) && t !== '—' && t !== 'Belum ditentukan')
      ).size,
    [classSchedules]
  );

  const dayTheme = DAY_THEMES[selectedDay];

  // Live preview of generated timeline
  const genPreviewTimeline = useMemo(
    () =>
      buildDailyTimeline({
        startTime: genStartTime,
        minutesPerPeriod: genLessonMinutes,
        totalPeriods: genPeriodsPerDay,
        breakCount: genBreakCount,
        break1After: genBreak1After,
        break1Minutes: genBreak1Minutes,
        break2After: genBreak2After,
        break2Minutes: genBreak2Minutes,
      }),
    [
      genStartTime,
      genLessonMinutes,
      genPeriodsPerDay,
      genBreakCount,
      genBreak1After,
      genBreak1Minutes,
      genBreak2After,
      genBreak2Minutes,
    ]
  );

  const genTargetClasses = useMemo(() => {
    if (genTargetScope === 'all') {
      return classes.length > 0 ? classes : currentClass ? [currentClass] : [];
    }
    if (genTargetScope === 'grade') {
      return classesByGrade.length > 0 ? classesByGrade : currentClass ? [currentClass] : [];
    }
    return currentClass ? [currentClass] : [];
  }, [genTargetScope, classes, classesByGrade, currentClass]);

  const genHasExistingInTarget = useMemo(() => {
    const ids = new Set(genTargetClasses.map((c) => c.id));
    return schedules.some((s) => ids.has(s.classId));
  }, [genTargetClasses, schedules]);

  const canUseReplaceMode = isAdmin || !genHasExistingInTarget;

  function openAdd(presetDay?: DayName, presetTimeSlot?: string) {
    if (isReadOnly) return;
    setEditingId(null);
    setFormDay(presetDay || selectedDay);
    setTimeSlot(presetTimeSlot || '07:00 - 07:40');
    setSubjectName(subjects[0]?.name || 'Matematika');
    setTeacherName(subjects[0]?.teacherName || 'Guru Pengampu');
    setRoom(currentClass ? `Ruang ${currentClass.name}` : 'Ruang Kelas');
    setNote('');
    setError('');
    setShowModal(true);
  }

  function openEdit(item: ScheduleItem) {
    if (isReadOnly) return;
    setEditingId(item.id);
    setFormDay((item.day as DayName) || selectedDay);
    setTimeSlot(item.timeSlot);
    setSubjectName(item.subject);
    setTeacherName(item.teacherName);
    setRoom(item.room);
    setNote(item.note || '');
    setError('');
    setShowModal(true);
  }

  function openGenerateModal() {
    if (!canEdit) return;
    setGenError('');
    setGenSaveMode(canUseReplaceMode ? 'replace' : 'merge');
    setShowGenModal(true);
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    if (isReadOnly) return;
    setError('');
    setSaving(true);
    try {
      const payload = {
        classId: effectiveClassId,
        day: formDay,
        timeSlot: timeSlot.trim() || '07:00 - 07:40',
        subject: subjectName.trim() || 'Mata Pelajaran',
        teacherName: teacherName.trim() || 'Guru Pengampu',
        room: room.trim() || (currentClass ? `Ruang ${currentClass.name}` : 'Ruang Kelas'),
        note: note.trim(),
      };
      if (editingId) {
        await api.updateSchedule(editingId, payload);
      } else {
        await api.createSchedule(payload);
      }
      setSelectedDay(formDay);
      setShowModal(false);
      await onRefresh();
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menyimpan jadwal pelajaran.');
    } finally {
      setSaving(false);
    }
  }

  async function handleGenerateSubmit(e: React.FormEvent) {
    e.preventDefault();
    if (!canEdit) return;
    setGenError('');

    if (genTargetClasses.length === 0) {
      setGenError('Pilih minimal satu kelas tujuan terlebih dahulu.');
      return;
    }
    if (genDays.length === 0) {
      setGenError('Pilih minimal satu hari aktif KBM.');
      return;
    }
    if (genBreakCount === 2 && genBreak2After <= genBreak1After) {
      setGenError('Posisi Istirahat ke-2 harus setelah Istirahat ke-1.');
      return;
    }

    const effectiveSaveMode: GenerateSaveMode = canUseReplaceMode ? genSaveMode : 'merge';
    const activeSubjects = subjects.filter((s) => s.status !== 'Nonaktif');
    const subjectPool = activeSubjects.length > 0 ? activeSubjects : [];

    // Existing slot lookup for merge mode & cross-class teacher collision avoidance
    const existingSlotSet = new Set(
      schedules.map((s) => `${s.classId}__${s.day}__${s.timeSlot.trim()}`)
    );
    const teacherBusyMap = new Map<string, Set<string>>();
    if (effectiveSaveMode === 'merge') {
      for (const s of schedules) {
        const tName = (s.teacherName || '').trim().toLowerCase();
        if (!tName || tName === '—' || tName === 'belum ditentukan') continue;
        const slotKey = `${s.day}__${s.timeSlot.trim()}`;
        if (!teacherBusyMap.has(slotKey)) teacherBusyMap.set(slotKey, new Set());
        teacherBusyMap.get(slotKey)!.add(tName);
      }
    } else {
      const targetIds = new Set(genTargetClasses.map((c) => c.id));
      for (const s of schedules) {
        if (targetIds.has(s.classId)) continue;
        const tName = (s.teacherName || '').trim().toLowerCase();
        if (!tName || tName === '—' || tName === 'belum ditentukan') continue;
        const slotKey = `${s.day}__${s.timeSlot.trim()}`;
        if (!teacherBusyMap.has(slotKey)) teacherBusyMap.set(slotKey, new Set());
        teacherBusyMap.get(slotKey)!.add(tName);
      }
    }

    const generatedItems: Array<{
      classId: string;
      day: DayName;
      timeSlot: string;
      subject: string;
      teacherName: string;
      room: string;
      note?: string;
    }> = [];

    for (let clsIdx = 0; clsIdx < genTargetClasses.length; clsIdx++) {
      const cls = genTargetClasses[clsIdx];
      // Build weighted weekly subject queue for this class
      const weightedSubjects: SubjectItem[] = [];
      if (genFillMode === 'auto-subjects' && subjectPool.length > 0) {
        for (const sub of subjectPool) {
          const weight = Math.max(1, Math.min(8, Math.round(sub.hoursPerWeek || 2)));
          for (let w = 0; w < weight; w++) {
            weightedSubjects.push(sub);
          }
        }
      }

      let cursorIdx = clsIdx * 3;
      for (const day of DAYS) {
        if (!genDays.includes(day)) continue;
        const periodsForThisDay =
          day === 'Jumat'
            ? Math.max(1, Math.min(genPeriodsPerDay, genFridayPeriods))
            : genPeriodsPerDay;

        const dailySlots = buildDailyTimeline({
          startTime: genStartTime,
          minutesPerPeriod: genLessonMinutes,
          totalPeriods: periodsForThisDay,
          breakCount: genBreakCount,
          break1After: genBreak1After,
          break1Minutes: genBreak1Minutes,
          break2After: genBreak2After,
          break2Minutes: genBreak2Minutes,
        });

        for (const slot of dailySlots) {
          const uniqueKey = `${cls.id}__${day}__${slot.timeSlot}`;
          if (effectiveSaveMode === 'merge' && existingSlotSet.has(uniqueKey)) {
            continue;
          }

          if (slot.kind === 'break') {
            generatedItems.push({
              classId: cls.id,
              day,
              timeSlot: slot.timeSlot,
              subject: slot.label,
              teacherName: '—',
              room: 'Area Sekolah',
              note: `Waktu Istirahat (${slot.durationMinutes} menit)`,
            });
            continue;
          }

          if (genFillMode === 'template' || subjectPool.length === 0) {
            generatedItems.push({
              classId: cls.id,
              day,
              timeSlot: slot.timeSlot,
              subject: `${slot.label} (Belum Diisi)`,
              teacherName: 'Belum ditentukan',
              room: `Ruang ${cls.name}`,
              note: `${slot.durationMinutes} menit/tatap muka`,
            });
            continue;
          }

          // Pick subject from weighted pool while avoiding same-teacher collision on same day+timeSlot
          const busyKey = `${day}__${slot.timeSlot}`;
          if (!teacherBusyMap.has(busyKey)) teacherBusyMap.set(busyKey, new Set());
          const busyTeachers = teacherBusyMap.get(busyKey)!;

          let chosenSub: SubjectItem = weightedSubjects[cursorIdx % weightedSubjects.length];
          for (let attempt = 0; attempt < weightedSubjects.length; attempt++) {
            const candidate =
              weightedSubjects[(cursorIdx + attempt) % weightedSubjects.length];
            const tLower = (candidate.teacherName || '').trim().toLowerCase();
            if (!tLower || !busyTeachers.has(tLower)) {
              chosenSub = candidate;
              cursorIdx = cursorIdx + attempt + 1;
              break;
            }
          }
          if (chosenSub.teacherName) {
            busyTeachers.add(chosenSub.teacherName.trim().toLowerCase());
          }

          generatedItems.push({
            classId: cls.id,
            day,
            timeSlot: slot.timeSlot,
            subject: chosenSub.name,
            teacherName: chosenSub.teacherName || 'Guru Pengampu',
            room: `Ruang ${cls.name}`,
            note: `${slot.label} (${slot.durationMinutes} mnt)`,
          });
        }
      }
    }

    if (generatedItems.length === 0) {
      setGenError('Semua slot pada hari dan kelas tujuan sudah terisi. Gunakan mode Ganti Jadwal (Admin) atau pilih hari lain.');
      return;
    }

    setGenSaving(true);
    setNotice('');
    try {
      const res = await api.generateSchedulesBulk({
        replaceClassIds:
          effectiveSaveMode === 'replace' ? genTargetClasses.map((c) => c.id) : [],
        items: generatedItems,
      });
      setShowGenModal(false);
      setViewMode('column');
      await onRefresh();
      setNoticeTone('success');
      const targetSummary =
        genTargetClasses.length > 5
          ? `semua tingkat (${genTargetClasses.length} kelas)`
          : genTargetClasses.map((c) => c.name).join(', ');
      setNotice(
        `Jadwal KBM otomatis berhasil dibuat (${res.insertedCount} slot untuk ${targetSummary} dengan ${genBreakCount}x istirahat · ${genLessonMinutes} menit/tatap muka).`
      );
    } catch (err) {
      setGenError(err instanceof Error ? err.message : 'Gagal men-generate jadwal pelajaran.');
    } finally {
      setGenSaving(false);
    }
  }

  const [deleteTarget, setDeleteTarget] = useState<ScheduleItem | null>(null);
  const [deletingSingle, setDeletingSingle] = useState(false);

  function handleDelete(item: ScheduleItem) {
    if (isReadOnly || !isAdmin) return;
    setDeleteTarget(item);
  }

  async function confirmDeleteSchedule() {
    if (isReadOnly || !isAdmin || !deleteTarget) return;
    setDeletingSingle(true);
    try {
      await api.deleteSchedule(deleteTarget.id);
      setDeleteTarget(null);
      await onRefresh();
    } finally {
      setDeletingSingle(false);
    }
  }

  async function handleDeleteAll() {
    if (isReadOnly || !isAdmin) return;
    setDeletingAll(true);
    setNotice('');
    try {
      const res = await api.deleteAllSchedules();
      setConfirmDeleteAll(false);
      await onRefresh();
      setNoticeTone('success');
      setNotice(
        res.deletedCount > 0
          ? `Berhasil menghapus semua (${res.deletedCount}) sesi jadwal pelajaran KBM.`
          : 'Tidak ada jadwal pelajaran yang dihapus.'
      );
    } catch (err) {
      setNoticeTone('error');
      setNotice(err instanceof Error ? err.message : 'Gagal menghapus semua jadwal pelajaran.');
    } finally {
      setDeletingAll(false);
    }
  }

  function handleExportExcel() {
    if (isReadOnly) return;
    if (viewMode === 'column') {
      const matrixData = columnMatrixRows.map((row) => {
        const obj: Record<string, string> = {
          'Jam / Sesi': row.periodLabel,
          Waktu: row.timeSlot,
        };
        for (const day of DAYS) {
          const items = row.byDay[day] || [];
          obj[day] =
            items.length > 0
              ? items.map((it) => it.subject).join('\n')
              : '—';
        }
        return obj;
      });
      const worksheet = XLSX.utils.json_to_sheet(matrixData);
      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Jadwal Kolom');
      XLSX.writeFile(workbook, `Jadwal_Kolom_${currentClass?.name || 'Kelas'}.xlsx`);
      return;
    }

    const data = filteredSchedules.map((s, idx) => ({
      No: idx + 1,
      Hari: s.day,
      Kelas: currentClass?.name || '-',
      Waktu: s.timeSlot,
      'Mata Pelajaran': s.subject,
      'Guru Pengampu': s.teacherName,
      Ruangan: s.room,
      Catatan: s.note || '',
    }));
    const worksheet = XLSX.utils.json_to_sheet(data);
    const workbook = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(workbook, worksheet, 'Jadwal Pelajaran');
    XLSX.writeFile(workbook, `Jadwal_${currentClass?.name || 'Kelas'}_${selectedDay}.xlsx`);
  }

  function handlePrint() {
    if (isReadOnly) return;
    window.print();
  }

  const toggleGenDay = (day: DayName) => {
    setGenDays((prev) =>
      prev.includes(day) ? prev.filter((d) => d !== day) : DAYS.filter((d) => d === day || prev.includes(d))
    );
  };

  return (
    <div className="space-y-3.5">
      {/* Vibrant Hero Banner */}
      <section className="relative overflow-hidden bg-gradient-to-br from-teal-600 via-emerald-600 to-cyan-600 cbt-animated-gradient text-white rounded-2xl p-4 lg:px-5 lg:py-4 shadow-md cbt-fade-up no-print">
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -right-14 -top-14 w-64 h-64 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute right-48 -bottom-20 w-56 h-56 rounded-full bg-sky-300/25 blur-3xl cbt-float-orb-reverse"
        />

        <div className="relative flex flex-col gap-3.5">
          <div className="flex items-start gap-3">
            <span className="p-2.5 rounded-xl bg-white/20 backdrop-blur-sm text-white shrink-0 shadow-xs">
              <CalendarDays className="w-5 h-5" />
            </span>
            <div>
              <p className="text-[11px] font-medium text-emerald-100">
                Akademik &amp; Pembelajaran · {currentClass?.name || 'Semua Kelas'}
              </p>
              <h2 className="text-xl sm:text-2xl font-bold text-white tracking-tight leading-tight">
                Jadwal Pelajaran KBM
              </h2>
              <p className="text-xs sm:text-sm text-emerald-50/90 mt-0.5 leading-snug max-w-3xl">
                Susun jadwal mingguan bentuk kolom otomatis sesuai durasi per tatap muka dan pengaturan 1x atau 2x waktu istirahat.
              </p>
            </div>
          </div>

          <div className="pt-2.5 border-t border-white/15 flex flex-wrap items-center gap-2">
            {isReadOnly ? (
              <>
                <button
                  type="button"
                  disabled
                  title={lockTooltip}
                  className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                >
                  <Lock className="w-3.5 h-3.5" />
                  Generate Jadwal
                </button>
                <button
                  type="button"
                  disabled
                  title={lockTooltip}
                  className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                >
                  <Lock className="w-3.5 h-3.5" />
                  Tambah Jadwal
                </button>
                <button
                  type="button"
                  disabled
                  title={lockTooltip}
                  className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                >
                  <Lock className="w-3.5 h-3.5" />
                  Ekspor Excel
                </button>
                <button
                  type="button"
                  disabled
                  title={lockTooltip}
                  className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                >
                  <Lock className="w-3.5 h-3.5" />
                  Cetak
                </button>
                <button
                  type="button"
                  disabled
                  title={lockTooltip}
                  className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white/60 bg-white/10 border border-white/15 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75"
                >
                  <Lock className="w-3.5 h-3.5" />
                  Hapus Semua
                </button>
              </>
            ) : (
              <>
                {canEdit && (
                  <>
                    <button
                      type="button"
                      onClick={openGenerateModal}
                      disabled={classes.length === 0}
                      className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-amber-950 bg-amber-300 hover:bg-amber-200 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                    >
                      <Wand2 className="w-4 h-4" />
                      Generate Jadwal
                    </button>
                    <button
                      type="button"
                      onClick={() => openAdd()}
                      disabled={!effectiveClassId}
                      className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-teal-950 bg-white hover:bg-emerald-50 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                    >
                      <Plus className="w-4 h-4" />
                      Tambah Jadwal
                    </button>
                  </>
                )}
                <button
                  type="button"
                  onClick={handleExportExcel}
                  className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Download className="w-3.5 h-3.5" />
                  Ekspor Excel
                </button>
                <button
                  type="button"
                  onClick={handlePrint}
                  className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Printer className="w-3.5 h-3.5" />
                  Cetak
                </button>
                {isAdmin ? (
                  <button
                    type="button"
                    onClick={() => {
                      setNotice('');
                      setConfirmDeleteAll(true);
                    }}
                    disabled={schedules.length === 0 || deletingAll}
                    className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-rose-500/85 hover:bg-rose-600 border border-rose-300/40 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                  >
                    <Trash2 className="w-3.5 h-3.5" />
                    Hapus Semua
                  </button>
                ) : (
                  <button
                    type="button"
                    disabled
                    aria-disabled="true"
                    title="Terkunci — hanya akun Administrator yang dapat menghapus"
                    className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-400 bg-slate-100/90 border border-slate-200 rounded-xl shadow-xs whitespace-nowrap shrink-0 cursor-not-allowed opacity-85"
                  >
                    <Lock className="w-3.5 h-3.5" />
                    Hapus Semua
                  </button>
                )}
              </>
            )}
          </div>
        </div>
      </section>

      {isReadOnly && (
        <div className="bg-amber-50/90 border border-amber-200 rounded-2xl px-4 py-2.5 flex items-center gap-2.5 text-xs text-amber-900 shadow-2xs no-print">
          <Lock className="w-4 h-4 text-amber-600 shrink-0" />
          <span>
            <strong>Mode Lihat Saja (Akun Siswa &amp; Sekretaris):</strong> Tombol ubah, generate, dan hapus dikunci. Tombol ganti tampilan kolom/daftar dan tombol hari (Senin–Sabtu) tetap aktif untuk melihat jadwal.
          </span>
        </div>
      )}

      {/* Compact Colorful Summary KPI Strip */}
      <section className="grid grid-cols-2 lg:grid-cols-4 gap-2.5 cbt-fade-up cbt-stagger-1 no-print">
        <div className="rounded-xl border border-teal-200/90 bg-gradient-to-br from-teal-50 via-emerald-50/80 to-cyan-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
          <div>
            <div className="text-[11px] font-semibold text-teal-800">Total Sesi KBM</div>
            <div className="text-lg sm:text-xl font-bold text-teal-950 font-mono tabular-nums leading-tight">
              {lessonSessionCount}
            </div>
            <div className="text-[11px] text-teal-800/80 truncate">
              {currentClass?.name || 'Pilih kelas'} · seminggu
            </div>
          </div>
          <span className="p-2 rounded-lg bg-gradient-to-br from-teal-500 to-emerald-600 text-white shrink-0">
            <CalendarDays className="w-4 h-4" />
          </span>
        </div>

        <div className="rounded-xl border border-indigo-200/90 bg-gradient-to-br from-indigo-50 via-blue-50/80 to-sky-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
          <div>
            <div className="text-[11px] font-semibold text-indigo-800">
              {viewMode === 'column' ? 'Baris Jam Waktu' : `Sesi Hari ${selectedDay}`}
            </div>
            <div className="text-lg sm:text-xl font-bold text-indigo-950 font-mono tabular-nums leading-tight">
              {viewMode === 'column' ? columnMatrixRows.length : filteredSchedules.length}
            </div>
            <div className="text-[11px] text-indigo-800/80 truncate">
              {viewMode === 'column' ? 'Slot jam & istirahat' : 'Jam pelajaran aktif'}
            </div>
          </div>
          <span className="p-2 rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 text-white shrink-0">
            <Clock className="w-4 h-4" />
          </span>
        </div>

        <div className="rounded-xl border border-amber-200/90 bg-gradient-to-br from-amber-50 via-orange-50/80 to-yellow-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
          <div>
            <div className="text-[11px] font-semibold text-amber-800">Mata Pelajaran</div>
            <div className="text-lg sm:text-xl font-bold text-amber-950 font-mono tabular-nums leading-tight">
              {uniqueSubjectsCount}
            </div>
            <div className="text-[11px] text-amber-800/80 truncate">
              Mapel terjadwal di kelas
            </div>
          </div>
          <span className="p-2 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white shrink-0">
            <BookOpen className="w-4 h-4" />
          </span>
        </div>

        <div className="rounded-xl border border-violet-200/90 bg-gradient-to-br from-violet-50 via-purple-50/80 to-fuchsia-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
          <div>
            <div className="text-[11px] font-semibold text-violet-800">Guru Pengampu</div>
            <div className="text-lg sm:text-xl font-bold text-violet-950 font-mono tabular-nums leading-tight">
              {uniqueTeachersCount}
            </div>
            <div className="text-[11px] text-violet-800/80 truncate">
              Tenaga pengajar aktif
            </div>
          </div>
          <span className="p-2 rounded-lg bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white shrink-0">
            <UserCheck className="w-4 h-4" />
          </span>
        </div>
      </section>

      {/* Filter Kelas, View Switcher (Kolom / Daftar) & Hari KBM Bar */}
      <section className="bg-white border border-teal-200/80 rounded-2xl p-3.5 sm:p-4 space-y-3 shadow-xs cbt-fade-up cbt-stagger-2 no-print">
        <div className="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
          <div className="flex flex-wrap items-end gap-2.5">
            <div className="flex flex-col gap-1">
              <label
                htmlFor="schedule-grade-level"
                className="text-[11px] font-semibold text-slate-600 inline-flex items-center gap-1"
              >
                <span>Tingkat Kelas</span>
                {lockClassSelection && (
                  <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded-md">
                    <Lock className="w-2.5 h-2.5" />
                    Terkunci
                  </span>
                )}
              </label>
              <select
                id="schedule-grade-level"
                value={effectiveGradeLevel}
                disabled={lockClassSelection}
                onChange={(e) => {
                  const nextGrade = e.target.value;
                  setSelectedGradeLevel(nextGrade);
                  const nextList = classes.filter(
                    (c) => (c.gradeLevel?.trim() || 'Lainnya') === nextGrade
                  );
                  if (nextList.length > 0 && !nextList.some((c) => c.id === selectedClassId)) {
                    setSelectedClassId(nextList[0].id);
                  }
                }}
                aria-label="Pilih Kelas Tingkat Jadwal"
                className="px-3 py-1.5 text-xs font-semibold border border-teal-200 rounded-xl bg-teal-50/40 text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 focus:outline-none focus:ring-2 focus:ring-teal-500 min-w-[140px]"
              >
                {gradeLevelOptions.map((lvl) => (
                  <option key={lvl} value={lvl}>
                    {lvl}
                  </option>
                ))}
              </select>
            </div>

            <div className="flex flex-col gap-1">
              <label
                htmlFor="schedule-class-choice"
                className="text-[11px] font-semibold text-slate-600 inline-flex items-center gap-1"
              >
                <span>Pilih Kelas</span>
                {lockClassSelection && (
                  <span className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded-md">
                    <Lock className="w-2.5 h-2.5" />
                    Terkunci
                  </span>
                )}
              </label>
              <select
                id="schedule-class-choice"
                value={effectiveClassId}
                onChange={(e) => setSelectedClassId(e.target.value)}
                disabled={lockClassSelection || classesByGrade.length === 0}
                aria-label="Pilih Kelas Jadwal"
                className="px-3 py-1.5 text-xs font-semibold border border-teal-200 rounded-xl bg-teal-50/40 text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 focus:outline-none focus:ring-2 focus:ring-teal-500 min-w-[160px]"
              >
                {classesByGrade.length === 0 && <option value="">Belum ada kelas</option>}
                {classesByGrade.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.name} ({c.gradeLevel})
                  </option>
                ))}
              </select>
            </div>

            <div className="flex flex-col gap-1">
              <span className="text-[11px] font-semibold text-slate-600">Bentuk Tampilan</span>
              <div className="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200/80">
                <button
                  type="button"
                  onClick={() => setViewMode('column')}
                  className={`inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                    viewMode === 'column'
                      ? 'bg-teal-600 text-white shadow-xs'
                      : 'text-slate-600 hover:text-slate-900 hover:bg-white/70'
                  }`}
                >
                  <Columns3 className="w-3.5 h-3.5" />
                  Tampilan Kolom
                </button>
                <button
                  type="button"
                  onClick={() => setViewMode('list')}
                  className={`inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                    viewMode === 'list'
                      ? 'bg-teal-600 text-white shadow-xs'
                      : 'text-slate-600 hover:text-slate-900 hover:bg-white/70'
                  }`}
                >
                  <List className="w-3.5 h-3.5" />
                  Daftar Harian
                </button>
              </div>
            </div>
          </div>

          <div className="relative w-full lg:w-72">
            <Search className="w-3.5 h-3.5 text-teal-600 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="Cari mapel, guru, atau ruangan..."
              className="w-full pl-8 pr-3 py-1.5 text-xs border border-slate-200 rounded-xl bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 transition-colors"
            />
          </div>
        </div>

        <div className="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
          <div className="flex flex-wrap items-center gap-1.5">
            {DAYS.map((day) => {
              const isSelected = viewMode === 'list' && selectedDay === day;
              const count = dayCounts[day];
              return (
                <button
                  key={day}
                  type="button"
                  onClick={() => {
                    setSelectedDay(day);
                    if (viewMode === 'column') {
                      setViewMode('list');
                    }
                  }}
                  title={
                    viewMode === 'column'
                      ? `Buka tampilan harian hari ${day}`
                      : `Lihat jadwal hari ${day}`
                  }
                  className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                    isSelected
                      ? DAY_THEMES[day].activeBtn
                      : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200/80'
                  }`}
                >
                  <span>{day}</span>
                  <span
                    className={`font-mono tabular-nums text-[10px] px-1.5 py-0.5 rounded-md ${
                      isSelected ? 'bg-white/25 text-white' : 'bg-white text-slate-600 border border-slate-200/70'
                    }`}
                  >
                    {count}
                  </span>
                </button>
              );
            })}
          </div>
          {viewMode === 'column' && (
            <span className="text-[11px] text-slate-500">
              Menampilkan seluruh hari Senin–Sabtu dalam bentuk kolom mingguan
            </span>
          )}
        </div>
      </section>

      {confirmDeleteAll && isAdmin && !isReadOnly && (
        <div className="bg-rose-50 border border-rose-200 rounded-2xl p-3.5 sm:px-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 shadow-xs">
          <div className="text-xs text-rose-900">
            <span className="font-bold">Konfirmasi Hapus Semua Jadwal Pelajaran KBM: </span>
            Seluruh {schedules.length} sesi jadwal pelajaran di semua kelas dan hari akan dihapus.
            Tindakan ini dapat dipulihkan melalui Arsip Data Terhapus.
          </div>
          <div className="flex items-center gap-2 shrink-0">
            <button
              type="button"
              onClick={() => setConfirmDeleteAll(false)}
              disabled={deletingAll}
              className="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer"
            >
              Batal
            </button>
            <button
              type="button"
              onClick={() => void handleDeleteAll()}
              disabled={deletingAll}
              className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-lg cursor-pointer"
            >
              <Trash2 className="w-3.5 h-3.5" />
              {deletingAll ? 'Menghapus...' : 'Ya, Hapus Semua'}
            </button>
          </div>
        </div>
      )}

      {notice && (
        <div
          className={`rounded-xl border px-4 py-2.5 text-xs flex items-center justify-between gap-3 no-print ${
            noticeTone === 'success'
              ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
              : 'bg-rose-50 border-rose-200 text-rose-900'
          }`}
        >
          <span className="font-medium">{notice}</span>
          <button
            type="button"
            onClick={() => setNotice('')}
            className="text-xs font-semibold underline cursor-pointer shrink-0"
          >
            Tutup
          </button>
        </div>
      )}

      {/* ==================== TAMPILAN KOLOM MINGGUAN ==================== */}
      {viewMode === 'column' && (
        <section className="bg-white border border-teal-200/80 rounded-2xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-3">
          <div className="px-4 py-3 bg-gradient-to-r from-teal-600 via-emerald-600 to-cyan-600 text-white flex flex-wrap items-center justify-between gap-2.5">
            <div>
              <h3 className="text-sm sm:text-base font-bold text-white leading-tight">
                Jadwal Pelajaran Mingguan (Bentuk Kolom) — {currentClass?.name || 'Kelas'}
              </h3>
              <p className="text-[11px] text-white/85 mt-0.5">
                Susunan jam pelajaran Senin s.d. Sabtu lengkap dengan waktu tatap muka dan jadwal istirahat.
              </p>
            </div>
            <div className="flex items-center gap-2">
              <span className="text-xs font-mono font-bold tabular-nums px-2.5 py-1 rounded-lg bg-white/20 text-white border border-white/25 whitespace-nowrap">
                {columnMatrixRows.length} Baris Waktu · {lessonSessionCount} Sesi KBM
              </span>
            </div>
          </div>

          {columnMatrixRows.length === 0 ? (
            <div className="py-12 px-4 text-center">
              <div className="w-12 h-12 rounded-2xl bg-gradient-to-br from-teal-500 to-emerald-500 text-white flex items-center justify-center mx-auto mb-3 shadow-sm">
                <Columns3 className="w-6 h-6" />
              </div>
              <div className="text-sm font-bold text-slate-900">
                Belum ada jadwal kolom KBM untuk kelas {currentClass?.name || ''}
              </div>
              <p className="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                {searchQuery.trim()
                  ? 'Tidak ada jadwal yang cocok dengan pencarian Anda. Ubah kata kunci atau kosongkan kolom cari.'
                  : 'Klik "Generate Jadwal" untuk menyusun otomatis kolom Senin–Sabtu lengkap dengan durasi tatap muka dan waktu istirahat 1x atau 2x.'}
              </p>
              {canEdit && effectiveClassId && !searchQuery.trim() && (
                <div className="mt-4 flex flex-wrap items-center justify-center gap-2">
                  <button
                    type="button"
                    onClick={openGenerateModal}
                    className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-amber-950 bg-amber-300 hover:bg-amber-200 rounded-xl shadow-xs cursor-pointer"
                  >
                    <Wand2 className="w-4 h-4" />
                    Generate Jadwal Otomatis
                  </button>
                  <button
                    type="button"
                    onClick={() => openAdd()}
                    className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 rounded-xl shadow-xs cursor-pointer"
                  >
                    <Plus className="w-4 h-4" />
                    Tambah Manual
                  </button>
                </div>
              )}
            </div>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full min-w-[980px] border-collapse text-xs">
                <thead>
                  <tr className="border-b border-slate-200 bg-slate-50">
                    <th className="sticky left-0 z-10 bg-slate-50 py-3 px-3 text-left font-bold text-slate-800 border-r border-slate-200 w-36 whitespace-nowrap">
                      Jam &amp; Waktu
                    </th>
                    {DAYS.map((day) => {
                      const t = DAY_THEMES[day];
                      return (
                        <th
                          key={day}
                          className={`py-2.5 px-2.5 text-left font-bold border-r last:border-r-0 border-slate-200 min-w-[140px] ${t.colHeaderBg} ${t.colHeaderText}`}
                        >
                          <div className="flex items-center justify-between gap-1.5">
                            <span>{day}</span>
                            <span className="font-mono tabular-nums text-[10px] font-semibold opacity-75">
                              {dayCounts[day]} sesi
                            </span>
                          </div>
                        </th>
                      );
                    })}
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-200">
                  {columnMatrixRows.map((row) => {
                    if (row.isBreakRow) {
                      const firstBreak = row.allItems[0];
                      const breakLabel = firstBreak?.subject || 'Istirahat';
                      const breakNote = firstBreak?.note || '';
                      return (
                        <tr key={row.timeSlot} className="bg-amber-50/75">
                          <td className="sticky left-0 z-10 bg-amber-50 py-2.5 px-3 border-r border-amber-200/80 whitespace-nowrap align-middle">
                            <div className="font-bold text-amber-900 inline-flex items-center gap-1">
                              <Coffee className="w-3.5 h-3.5 text-amber-700 shrink-0" />
                              <span>{breakLabel}</span>
                            </div>
                            <div className="font-mono tabular-nums text-[11px] font-semibold text-amber-800/90 mt-0.5">
                              {row.timeSlot}
                            </div>
                          </td>
                          <td colSpan={6} className="py-2.5 px-4">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                              <div className="flex items-center gap-2 text-amber-950 font-semibold">
                                <Coffee className="w-4 h-4 text-amber-700 shrink-0" />
                                <span>{breakLabel}</span>
                                <span className="text-amber-800/80 font-normal">·</span>
                                <span className="font-mono tabular-nums text-amber-900">
                                  {row.timeSlot}
                                </span>
                                {breakNote && (
                                  <>
                                    <span className="text-amber-800/80 font-normal">·</span>
                                    <span className="text-[11px] text-amber-800 font-normal">
                                      {breakNote}
                                    </span>
                                  </>
                                )}
                              </div>
                              <div className="flex items-center gap-1.5 no-print">
                                <span className="text-[11px] text-amber-800/80 font-mono tabular-nums">
                                  {row.allItems.length} hari
                                </span>
                                {canEdit && firstBreak && (
                                  <>
                                    <button
                                      type="button"
                                      onClick={() => openEdit(firstBreak)}
                                      title="Edit slot istirahat"
                                      className="p-1 text-amber-800 hover:bg-amber-200/60 rounded-lg transition-colors cursor-pointer"
                                    >
                                      <Edit3 className="w-3.5 h-3.5" />
                                    </button>
                                    {isAdmin ? (
                                      <button
                                        type="button"
                                        onClick={() => handleDelete(firstBreak)}
                                        title="Hapus slot istirahat ini"
                                        className="p-1 text-rose-600 hover:bg-rose-100 rounded-lg transition-colors cursor-pointer"
                                      >
                                        <Trash2 className="w-3.5 h-3.5" />
                                      </button>
                                    ) : (
                                      <button
                                        type="button"
                                        disabled
                                        aria-disabled="true"
                                        title="Terkunci — hanya akun Administrator yang dapat menghapus"
                                        className="p-1 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"
                                      >
                                        <Lock className="w-3.5 h-3.5" />
                                      </button>
                                    )}
                                  </>
                                )}
                              </div>
                            </div>
                          </td>
                        </tr>
                      );
                    }

                    return (
                      <tr key={row.timeSlot} className="hover:bg-slate-50/50 transition-colors">
                        <td className="sticky left-0 z-10 bg-white py-2.5 px-3 border-r border-slate-200 whitespace-nowrap align-top">
                          <div className="text-[11px] font-bold text-teal-800">
                            {row.periodLabel}
                          </div>
                          <div className="mt-0.5 font-mono tabular-nums text-xs font-bold text-slate-800 inline-flex items-center gap-1">
                            <Clock className="w-3 h-3 text-slate-400 shrink-0" />
                            <span>{row.timeSlot}</span>
                          </div>
                        </td>
                        {DAYS.map((day) => {
                          const cellItems = row.byDay[day] || [];
                          return (
                            <td
                              key={day}
                              className="p-1.5 border-r last:border-r-0 border-slate-200 align-top"
                            >
                              {cellItems.length > 0 ? (
                                <div className="space-y-1.5">
                                  {cellItems.map((item) => {
                                    const isBrk = isBreakScheduleItem(item);
                                    const sw = getSubjectSwatch(item.subject);
                                    return (
                                      <div
                                        key={item.id}
                                        title={
                                          isBrk
                                            ? item.subject
                                            : `${item.subject} — ${item.teacherName} (${item.room})`
                                        }
                                        className={`group relative rounded-xl border px-2.5 py-2 transition-colors ${
                                          isBrk
                                            ? 'bg-amber-50 border-amber-200 text-amber-950'
                                            : sw.cellBg
                                        }`}
                                      >
                                        <div className="flex items-center justify-between gap-1">
                                          <div
                                            className={`font-bold text-xs leading-snug line-clamp-2 ${
                                              isBrk ? 'text-amber-950' : sw.titleText
                                            }`}
                                          >
                                            {item.subject}
                                          </div>
                                          <div className="flex items-center gap-0.5 shrink-0 no-print">
                                            {isReadOnly ? (
                                              <span
                                                title={lockTooltip}
                                                className="p-0.5 text-slate-400"
                                              >
                                                <Lock className="w-3 h-3" />
                                              </span>
                                            ) : (
                                              <>
                                                <button
                                                  type="button"
                                                  onClick={() => openEdit(item)}
                                                  title="Edit sesi jadwal"
                                                  className="p-1 text-indigo-600 hover:bg-white rounded-md transition-colors cursor-pointer"
                                                >
                                                  <Edit3 className="w-3 h-3" />
                                                </button>
                                                {isAdmin ? (
                                                  <button
                                                    type="button"
                                                    onClick={() => handleDelete(item)}
                                                    title="Hapus sesi jadwal"
                                                    className="p-1 text-rose-600 hover:bg-white rounded-md transition-colors cursor-pointer"
                                                  >
                                                    <Trash2 className="w-3 h-3" />
                                                  </button>
                                                ) : (
                                                  <button
                                                    type="button"
                                                    disabled
                                                    aria-disabled="true"
                                                    title="Terkunci — hanya akun Administrator yang dapat menghapus"
                                                    className="p-1 text-slate-400 bg-slate-100/80 rounded-md cursor-not-allowed opacity-75"
                                                  >
                                                    <Lock className="w-3 h-3" />
                                                  </button>
                                                )}
                                              </>
                                            )}
                                          </div>
                                        </div>
                                      </div>
                                    );
                                  })}
                                </div>
                              ) : canEdit ? (
                                <button
                                  type="button"
                                  onClick={() => openAdd(day, row.timeSlot)}
                                  title={`Tambah jadwal ${day} (${row.timeSlot})`}
                                  className="w-full min-h-[38px] rounded-xl border border-dashed border-slate-200 hover:border-teal-400 hover:bg-teal-50/40 text-slate-400 hover:text-teal-700 flex items-center justify-center gap-1 text-[11px] font-medium transition-colors cursor-pointer no-print"
                                >
                                  <Plus className="w-3.5 h-3.5" />
                                  <span>Isi</span>
                                </button>
                              ) : (
                                <div className="min-h-[44px] flex items-center justify-center text-slate-300">
                                  —
                                </div>
                              )}
                            </td>
                          );
                        })}
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          )}
        </section>
      )}

      {/* ==================== TAMPILAN DAFTAR HARIAN ==================== */}
      {viewMode === 'list' && (
        <section className={`bg-white border ${dayTheme.border} rounded-2xl overflow-hidden shadow-xs cbt-fade-up cbt-stagger-3`}>
          <div className={`px-4 py-3 bg-gradient-to-r ${dayTheme.headerGrad} text-white flex flex-wrap items-center justify-between gap-2.5`}>
            <div>
              <h3 className="text-sm sm:text-base font-bold text-white leading-tight">
                Jadwal Hari {selectedDay} — {currentClass?.name || 'Kelas'}
              </h3>
              <p className="text-[11px] text-white/85 mt-0.5">
                Daftar jam pelajaran dan guru pengampu yang bertugas pada hari {selectedDay}.
              </p>
            </div>
            <span className="text-xs font-mono font-bold tabular-nums px-2.5 py-1 rounded-lg bg-white/20 text-white border border-white/25 whitespace-nowrap">
              {filteredSchedules.length} Sesi
            </span>
          </div>

          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-slate-100 bg-slate-50/90 text-left text-xs font-semibold text-slate-700">
                  <th className="py-2.5 px-3.5 text-center w-12">No</th>
                  <th className="py-2.5 px-3.5 w-40 whitespace-nowrap">Waktu (Jam)</th>
                  <th className="py-2.5 px-3.5 min-w-[200px]">Mata Pelajaran</th>
                  <th className="py-2.5 px-3.5 min-w-[180px]">Guru Pengampu</th>
                  <th className="py-2.5 px-3.5 w-36 whitespace-nowrap">Ruangan</th>
                  {(canEdit || isReadOnly) && (
                    <th className="py-2.5 px-3.5 text-center w-24 no-print">Aksi</th>
                  )}
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {filteredSchedules.map((item, idx) => {
                  const isBrk = isBreakScheduleItem(item);
                  const swatch = getSubjectSwatch(item.subject);
                  return (
                    <tr
                      key={item.id}
                      className={`${isBrk ? 'bg-amber-50/70' : dayTheme.rowHover} transition-colors`}
                    >
                      <td className="py-2.5 px-3.5 text-center">
                        <span
                          className={`inline-flex items-center justify-center w-6 h-6 rounded-lg text-[11px] font-bold font-mono tabular-nums ${
                            isBrk ? 'bg-amber-200 text-amber-900' : swatch.numBg
                          }`}
                        >
                          {idx + 1}
                        </span>
                      </td>
                      <td className="py-2.5 px-3.5 whitespace-nowrap">
                        <span
                          className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border font-mono tabular-nums text-xs font-bold ${
                            isBrk
                              ? 'text-amber-900 bg-amber-100/80 border-amber-200'
                              : dayTheme.timeText
                          }`}
                        >
                          <Clock className="w-3 h-3 shrink-0" />
                          {item.timeSlot}
                        </span>
                      </td>
                      <td className="py-2.5 px-3.5">
                        <div className="flex items-center gap-2.5">
                          <span
                            className={`w-7 h-7 rounded-lg flex items-center justify-center shrink-0 shadow-2xs ${
                              isBrk
                                ? 'bg-amber-500 text-white'
                                : swatch.iconBg
                            }`}
                          >
                            {isBrk ? (
                              <Coffee className="w-3.5 h-3.5" />
                            ) : (
                              <BookOpen className="w-3.5 h-3.5" />
                            )}
                          </span>
                          <div>
                            <span className="font-bold text-slate-900 text-xs sm:text-sm">
                              {item.subject}
                            </span>
                            {item.note && (
                              <div className="text-[11px] text-slate-500">{item.note}</div>
                            )}
                          </div>
                        </div>
                      </td>
                      <td className="py-2.5 px-3.5 text-xs sm:text-sm font-medium text-slate-700">
                        {item.teacherName}
                      </td>
                      <td className="py-2.5 px-3.5 whitespace-nowrap">
                        <span className="inline-flex items-center gap-1 text-xs font-mono text-slate-700 bg-slate-100/90 px-2 py-0.5 rounded-md">
                          <MapPin className="w-3 h-3 text-slate-500 shrink-0" />
                          {item.room}
                        </span>
                      </td>
                      {(canEdit || isReadOnly) && (
                        <td className="py-2.5 px-3.5 text-center no-print">
                          <div className="flex items-center justify-center gap-1">
                            {isReadOnly ? (
                              <>
                                <button
                                  type="button"
                                  disabled
                                  title={lockTooltip}
                                  className="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"
                                >
                                  <Lock className="w-4 h-4" />
                                </button>
                                <button
                                  type="button"
                                  disabled
                                  title={lockTooltip}
                                  className="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"
                                >
                                  <Lock className="w-4 h-4" />
                                </button>
                              </>
                            ) : (
                              <>
                                <button
                                  type="button"
                                  onClick={() => openEdit(item)}
                                  title="Edit Jadwal"
                                  className="p-1.5 text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer"
                                >
                                  <Edit3 className="w-4 h-4" />
                                </button>
                                {isAdmin ? (
                                  <button
                                    type="button"
                                    onClick={() => handleDelete(item)}
                                    title="Hapus Jadwal"
                                    className="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                                  >
                                    <Trash2 className="w-4 h-4" />
                                  </button>
                                ) : (
                                  <button
                                    type="button"
                                    disabled
                                    aria-disabled="true"
                                    title="Terkunci — hanya akun Administrator yang dapat menghapus"
                                    className="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"
                                  >
                                    <Lock className="w-4 h-4" />
                                  </button>
                                )}
                              </>
                            )}
                          </div>
                        </td>
                      )}
                    </tr>
                  );
                })}
                {filteredSchedules.length === 0 && (
                  <tr>
                    <td
                      colSpan={canEdit || isReadOnly ? 6 : 5}
                      className="py-10 px-4 text-center"
                    >
                      <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-teal-500 to-emerald-500 text-white flex items-center justify-center mx-auto mb-2.5 shadow-sm">
                        <CalendarDays className="w-5 h-5" />
                      </div>
                      <div className="text-sm font-bold text-slate-900">
                        Belum ada jadwal pelajaran untuk hari {selectedDay} di kelas {currentClass?.name || ''}
                      </div>
                      <p className="text-xs text-slate-500 mt-1">
                        {searchQuery.trim()
                          ? 'Coba ubah kata kunci pencarian atau pilih hari KBM lainnya.'
                          : 'Tambahkan sesi pelajaran baru atau gunakan Generate Jadwal otomatis.'}
                      </p>
                      {(canEdit || isReadOnly) && effectiveClassId && !searchQuery.trim() && (
                        isReadOnly ? (
                          <button
                            type="button"
                            disabled
                            title={lockTooltip}
                            className="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl cursor-not-allowed opacity-75"
                          >
                            <Lock className="w-3.5 h-3.5" />
                            Tambah Jadwal Hari {selectedDay}
                          </button>
                        ) : (
                          <button
                            type="button"
                            onClick={() => openAdd(selectedDay)}
                            className="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 rounded-xl shadow-xs cursor-pointer"
                          >
                            <Plus className="w-3.5 h-3.5" />
                            Tambah Jadwal Hari {selectedDay}
                          </button>
                        )
                      )}
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </section>
      )}

      {/* ==================== MODAL GENERATE JADWAL OTOMATIS ==================== */}
      {showGenModal && canEdit && (
        <div className="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 no-print">
          <div className="bg-white border border-slate-200 rounded-2xl max-w-3xl w-full overflow-hidden shadow-2xl animate-in fade-in zoom-in-95 duration-150">
            <div className="px-5 py-3.5 bg-gradient-to-r from-teal-600 via-emerald-600 to-cyan-600 text-white flex items-center justify-between">
              <div className="flex items-center gap-2.5">
                <span className="p-1.5 rounded-lg bg-white/20">
                  <Wand2 className="w-4 h-4" />
                </span>
                <div>
                  <h3 className="text-sm sm:text-base font-bold leading-tight">
                    Generate Jadwal Pelajaran KBM Otomatis
                  </h3>
                  <p className="text-[11px] text-emerald-50/90">
                    Susun kolom mingguan otomatis berdasarkan durasi per tatap muka &amp; waktu istirahat (1x / 2x)
                  </p>
                </div>
              </div>
              <button
                type="button"
                onClick={() => setShowGenModal(false)}
                className="p-1 text-white/80 hover:text-white rounded-lg transition-colors cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <form onSubmit={handleGenerateSubmit} className="p-5 space-y-4 max-h-[84vh] overflow-y-auto">
              {genError && (
                <div className="text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-xl px-3.5 py-2.5">
                  {genError}
                </div>
              )}

              <div className="grid grid-cols-1 lg:grid-cols-12 gap-4">
                {/* Left Config Column */}
                <div className="lg:col-span-7 space-y-3.5">
                  {/* Target Kelas & Hari Aktif */}
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                      <label className="block text-xs font-semibold text-slate-700 mb-1">
                        Sasaran Kelas
                      </label>
                      <select
                        value={genTargetScope}
                        onChange={(e) => setGenTargetScope(e.target.value as GenerateTargetScope)}
                        className="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                      >
                        <option value="all">
                          Semua Tingkat Kelas ({classes.length} kelas · {gradeLevelOptions.join(', ')})
                        </option>
                        <option value="grade">
                          Semua Kelas Tingkat {effectiveGradeLevel} ({classesByGrade.length} kelas)
                        </option>
                        <option value="current">
                          Kelas Terpilih ({currentClass?.name || '-'})
                        </option>
                      </select>
                      <p className="mt-1 text-[10px] text-teal-800 font-medium">
                        {genTargetScope === 'all'
                          ? `Berlaku untuk seluruh ${classes.length} kelas di semua tingkat (${gradeLevelOptions.join(', ')}).`
                          : genTargetScope === 'grade'
                          ? `Berlaku untuk ${classesByGrade.length} kelas pada tingkat ${effectiveGradeLevel}.`
                          : `Hanya diterapkan untuk kelas ${currentClass?.name || '-'}.`}
                      </p>
                    </div>
                    <div>
                      <label className="block text-xs font-semibold text-slate-700 mb-1">
                        Pengisian Mata Pelajaran
                      </label>
                      <select
                        value={genFillMode}
                        onChange={(e) => setGenFillMode(e.target.value as GenerateFillMode)}
                        className="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                      >
                        <option value="auto-subjects">
                          Sebar Mapel Terdaftar Otomatis ({subjects.filter((s) => s.status !== 'Nonaktif').length} mapel)
                        </option>
                        <option value="template">
                          Buat Kerangka Kolom &amp; Jam Saja
                        </option>
                      </select>
                    </div>
                  </div>

                  <div>
                    <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                      Hari Aktif KBM ({genDays.length} hari dipilih)
                    </label>
                    <div className="flex flex-wrap gap-1.5">
                      {DAYS.map((day) => {
                        const active = genDays.includes(day);
                        return (
                          <button
                            key={day}
                            type="button"
                            onClick={() => toggleGenDay(day)}
                            className={`px-3 py-1.5 text-xs font-bold rounded-xl border transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                              active
                                ? 'bg-teal-600 text-white border-teal-600 shadow-2xs'
                                : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'
                            }`}
                          >
                            {day}
                          </button>
                        );
                      })}
                    </div>
                  </div>

                  {/* Pengaturan Waktu Tatap Muka */}
                  <div className="rounded-xl border border-slate-200 p-3.5 bg-slate-50/60 space-y-3">
                    <div className="flex items-center gap-1.5 text-xs font-bold text-slate-800">
                      <Clock className="w-4 h-4 text-teal-600" />
                      <span>Pengaturan Waktu per Tatap Muka</span>
                    </div>
                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                      <div>
                        <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                          Jam Mulai
                        </label>
                        <input
                          type="time"
                          value={genStartTime}
                          onChange={(e) => setGenStartTime(e.target.value)}
                          className="w-full px-2.5 py-1.5 text-xs font-mono font-semibold border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                        />
                      </div>
                      <div>
                        <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                          Menit / Tatap Muka
                        </label>
                        <input
                          type="number"
                          min={15}
                          max={120}
                          value={genLessonMinutes}
                          onChange={(e) => setGenLessonMinutes(Math.max(15, Number(e.target.value) || 40))}
                          className="w-full px-2.5 py-1.5 text-xs font-mono font-semibold border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                        />
                      </div>
                      <div>
                        <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                          Jam / Hari
                        </label>
                        <input
                          type="number"
                          min={2}
                          max={14}
                          value={genPeriodsPerDay}
                          onChange={(e) => {
                            const next = Math.max(2, Math.min(14, Number(e.target.value) || 8));
                            setGenPeriodsPerDay(next);
                            if (genBreak1After >= next) setGenBreak1After(Math.max(1, next - 1));
                            if (genBreak2After >= next) setGenBreak2After(Math.max(2, next - 1));
                            if (genFridayPeriods > next) setGenFridayPeriods(next);
                          }}
                          className="w-full px-2.5 py-1.5 text-xs font-mono font-semibold border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                        />
                      </div>
                      <div>
                        <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                          Jam Hari Jumat
                        </label>
                        <input
                          type="number"
                          min={1}
                          max={genPeriodsPerDay}
                          value={genFridayPeriods}
                          onChange={(e) =>
                            setGenFridayPeriods(
                              Math.max(1, Math.min(genPeriodsPerDay, Number(e.target.value) || 6))
                            )
                          }
                          className="w-full px-2.5 py-1.5 text-xs font-mono font-semibold border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                        />
                      </div>
                    </div>
                  </div>

                  {/* Pengaturan Waktu Istirahat 1x / 2x */}
                  <div className="rounded-xl border border-amber-200 p-3.5 bg-amber-50/50 space-y-3">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <div className="flex items-center gap-1.5 text-xs font-bold text-amber-950">
                        <Coffee className="w-4 h-4 text-amber-700" />
                        <span>Waktu Istirahat</span>
                      </div>
                      <div className="inline-flex items-center gap-1 p-1 rounded-lg bg-amber-100/80 border border-amber-200">
                        <button
                          type="button"
                          onClick={() => setGenBreakCount(1)}
                          className={`px-3 py-1 text-xs font-bold rounded-md transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                            genBreakCount === 1
                              ? 'bg-amber-600 text-white shadow-2xs'
                              : 'text-amber-900 hover:bg-white/70'
                          }`}
                        >
                          1x Istirahat
                        </button>
                        <button
                          type="button"
                          onClick={() => {
                            setGenBreakCount(2);
                            if (genBreak2After <= genBreak1After) {
                              setGenBreak2After(Math.min(genPeriodsPerDay - 1, genBreak1After + 2));
                            }
                          }}
                          className={`px-3 py-1 text-xs font-bold rounded-md transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                            genBreakCount === 2
                              ? 'bg-amber-600 text-white shadow-2xs'
                              : 'text-amber-900 hover:bg-white/70'
                          }`}
                        >
                          2x Istirahat
                        </button>
                      </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                      <div className="rounded-lg bg-white border border-amber-200/80 p-2.5 space-y-2">
                        <div className="text-[11px] font-bold text-amber-900">Istirahat ke-1</div>
                        <div className="grid grid-cols-2 gap-2">
                          <div>
                            <label className="block text-[10px] font-semibold text-slate-600 mb-0.5">
                              Setelah Jam Ke-
                            </label>
                            <input
                              type="number"
                              min={1}
                              max={Math.max(1, genPeriodsPerDay - 1)}
                              value={genBreak1After}
                              onChange={(e) => {
                                const val = Math.max(
                                  1,
                                  Math.min(genPeriodsPerDay - 1, Number(e.target.value) || 3)
                                );
                                setGenBreak1After(val);
                                if (genBreak2After <= val) {
                                  setGenBreak2After(Math.min(genPeriodsPerDay - 1, val + 1));
                                }
                              }}
                              className="w-full px-2 py-1 text-xs font-mono font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500"
                            />
                          </div>
                          <div>
                            <label className="block text-[10px] font-semibold text-slate-600 mb-0.5">
                              Durasi (Menit)
                            </label>
                            <input
                              type="number"
                              min={5}
                              max={60}
                              value={genBreak1Minutes}
                              onChange={(e) =>
                                setGenBreak1Minutes(Math.max(5, Math.min(60, Number(e.target.value) || 15)))
                              }
                              className="w-full px-2 py-1 text-xs font-mono font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500"
                            />
                          </div>
                        </div>
                      </div>

                      {genBreakCount === 2 && (
                        <div className="rounded-lg bg-white border border-amber-200/80 p-2.5 space-y-2">
                          <div className="text-[11px] font-bold text-amber-900">Istirahat ke-2</div>
                          <div className="grid grid-cols-2 gap-2">
                            <div>
                              <label className="block text-[10px] font-semibold text-slate-600 mb-0.5">
                                Setelah Jam Ke-
                              </label>
                              <input
                                type="number"
                                min={Math.min(genPeriodsPerDay - 1, genBreak1After + 1)}
                                max={Math.max(2, genPeriodsPerDay - 1)}
                                value={genBreak2After}
                                onChange={(e) =>
                                  setGenBreak2After(
                                    Math.max(
                                      genBreak1After + 1,
                                      Math.min(genPeriodsPerDay - 1, Number(e.target.value) || 6)
                                    )
                                  )
                                }
                                className="w-full px-2 py-1 text-xs font-mono font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500"
                              />
                            </div>
                            <div>
                              <label className="block text-[10px] font-semibold text-slate-600 mb-0.5">
                                Durasi (Menit)
                              </label>
                              <input
                                type="number"
                                min={5}
                                max={60}
                                value={genBreak2Minutes}
                                onChange={(e) =>
                                  setGenBreak2Minutes(
                                    Math.max(5, Math.min(60, Number(e.target.value) || 15))
                                  )
                                }
                                className="w-full px-2 py-1 text-xs font-mono font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500"
                              />
                            </div>
                          </div>
                        </div>
                      )}
                    </div>
                  </div>

                  {/* Mode Simpan */}
                  <div className="rounded-xl border border-slate-200 p-3 bg-white space-y-2">
                    <div className="text-xs font-bold text-slate-800">Mode Penyimpanan Jadwal</div>
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                      <button
                        type="button"
                        onClick={() => canUseReplaceMode && setGenSaveMode('replace')}
                        disabled={!canUseReplaceMode}
                        title={
                          !canUseReplaceMode
                            ? 'Terkunci — mengganti jadwal yang sudah ada hanya untuk akun Administrator'
                            : undefined
                        }
                        className={`px-3 py-2 rounded-xl border text-left text-xs transition-all flex items-start gap-2 ${
                          !canUseReplaceMode
                            ? 'bg-slate-100 border-slate-200 text-slate-400 cursor-not-allowed opacity-75'
                            : genSaveMode === 'replace'
                            ? 'bg-teal-50 border-teal-500 text-teal-950 font-semibold cursor-pointer'
                            : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50 cursor-pointer'
                        }`}
                      >
                        {!canUseReplaceMode ? (
                          <Lock className="w-3.5 h-3.5 mt-0.5 shrink-0" />
                        ) : (
                          <Sparkles className="w-3.5 h-3.5 text-teal-600 mt-0.5 shrink-0" />
                        )}
                        <div>
                          <div className="font-bold">Ganti Jadwal Lama</div>
                          <div className="text-[10px] opacity-80">
                            Susun ulang penuh jadwal kelas sasaran
                          </div>
                        </div>
                      </button>

                      <button
                        type="button"
                        onClick={() => setGenSaveMode('merge')}
                        className={`px-3 py-2 rounded-xl border text-left text-xs transition-all flex items-start gap-2 cursor-pointer ${
                          genSaveMode === 'merge' || !canUseReplaceMode
                            ? 'bg-teal-50 border-teal-500 text-teal-950 font-semibold'
                            : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                        }`}
                      >
                        <Plus className="w-3.5 h-3.5 text-teal-600 mt-0.5 shrink-0" />
                        <div>
                          <div className="font-bold">Isi Slot Kosong Saja</div>
                          <div className="text-[10px] opacity-80">
                            Pertahankan jadwal yang sudah ada
                          </div>
                        </div>
                      </button>
                    </div>
                  </div>
                </div>

                {/* Right Live Preview Column */}
                <div className="lg:col-span-5 rounded-xl border border-teal-200/80 bg-teal-50/35 p-3.5 flex flex-col justify-between">
                  <div>
                    <div className="flex items-center justify-between gap-2 pb-2 border-b border-teal-200/70">
                      <span className="text-xs font-bold text-teal-950">
                        Pratinjau Susunan Jam Harian
                      </span>
                      <span className="text-[11px] font-mono tabular-nums font-bold text-teal-800">
                        {genPreviewTimeline.length} baris
                      </span>
                    </div>

                    <div className="mt-2.5 space-y-1.5 max-h-[340px] overflow-y-auto pr-1">
                      {genPreviewTimeline.map((slot, idx) => (
                        <div
                          key={`${slot.label}-${idx}`}
                          className={`flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border text-xs ${
                            slot.kind === 'break'
                              ? 'bg-amber-100/80 border-amber-200 text-amber-950 font-semibold'
                              : 'bg-white border-slate-200/90 text-slate-800'
                          }`}
                        >
                          <div className="flex items-center gap-1.5 min-w-0">
                            {slot.kind === 'break' ? (
                              <Coffee className="w-3.5 h-3.5 text-amber-700 shrink-0" />
                            ) : (
                              <span className="w-5 h-5 rounded bg-teal-100 text-teal-800 font-mono tabular-nums text-[10px] font-bold flex items-center justify-center shrink-0">
                                {slot.periodNumber}
                              </span>
                            )}
                            <span className="truncate font-semibold">{slot.label}</span>
                          </div>
                          <div className="font-mono tabular-nums text-[11px] font-bold shrink-0">
                            {slot.timeSlot}
                          </div>
                        </div>
                      ))}
                    </div>
                  </div>

                  <div className="mt-3 pt-2.5 border-t border-teal-200/70 text-[11px] text-teal-900 space-y-0.5">
                    <div className="flex justify-between">
                      <span>Durasi Tatap Muka:</span>
                      <span className="font-mono font-bold tabular-nums">
                        {genLessonMinutes} menit/JP
                      </span>
                    </div>
                    <div className="flex justify-between">
                      <span>Pola Istirahat:</span>
                      <span className="font-mono font-bold tabular-nums">
                        {genBreakCount === 1
                          ? `1x (${genBreak1Minutes} mnt)`
                          : `2x (${genBreak1Minutes} + ${genBreak2Minutes} mnt)`}
                      </span>
                    </div>
                    <div className="flex justify-between">
                      <span>Estimasi Jam Pulang:</span>
                      <span className="font-mono font-bold tabular-nums">
                        {genPreviewTimeline[genPreviewTimeline.length - 1]?.timeSlot.split('-')[1]?.trim() || '—'}
                      </span>
                    </div>
                  </div>
                </div>
              </div>

              <div className="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setShowGenModal(false)}
                  disabled={genSaving}
                  className="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={genSaving}
                  className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 disabled:opacity-50 rounded-xl shadow-xs cursor-pointer"
                >
                  <Wand2 className="w-4 h-4" />
                  {genSaving ? 'Menyusun Jadwal...' : 'Generate & Simpan Jadwal'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Modal Add / Edit Single Slot */}
      {showModal && canEdit && (
        <div className="fixed inset-0 z-50 bg-slate-900/35 backdrop-blur-xs flex items-center justify-center p-4 no-print">
          <div className="bg-white border border-slate-200 rounded-2xl max-w-lg w-full overflow-hidden shadow-xl animate-in fade-in zoom-in-95 duration-150">
            <div className="px-5 py-3.5 bg-gradient-to-r from-teal-600 to-emerald-600 text-white flex items-center justify-between">
              <h3 className="text-sm sm:text-base font-bold">
                {editingId ? 'Edit Jadwal Pelajaran' : 'Tambah Jadwal Pelajaran'} — {formDay} ({currentClass?.name})
              </h3>
              <button
                type="button"
                onClick={() => setShowModal(false)}
                className="p-1 text-white/80 hover:text-white rounded-lg transition-colors cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <form onSubmit={handleSubmit} className="p-5 space-y-3.5">
              {error && (
                <div className="text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2">
                  {error}
                </div>
              )}

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Hari
                  </label>
                  <select
                    value={formDay}
                    onChange={(e) => setFormDay(e.target.value as DayName)}
                    className="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                  >
                    {DAYS.map((d) => (
                      <option key={d} value={d}>
                        {d}
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Waktu / Jam Pelajaran
                  </label>
                  <input
                    type="text"
                    required
                    value={timeSlot}
                    onChange={(e) => setTimeSlot(e.target.value)}
                    placeholder="Contoh: 07:00 - 07:40"
                    className="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500"
                  />
                </div>
              </div>

              <div>
                <div className="flex items-center justify-between mb-1">
                  <label className="block text-xs font-semibold text-slate-700">
                    Mata Pelajaran / Sesi
                  </label>
                  <button
                    type="button"
                    onClick={() => {
                      setSubjectName('Istirahat 1');
                      setTeacherName('—');
                      setRoom('Area Sekolah');
                      setNote('Waktu Istirahat');
                    }}
                    className="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800 hover:text-amber-950 bg-amber-50 hover:bg-amber-100 border border-amber-200 px-2 py-0.5 rounded-md cursor-pointer"
                  >
                    <Coffee className="w-3 h-3" />
                    Isi Slot Istirahat
                  </button>
                </div>
                <select
                  value={subjectName}
                  onChange={(e) => {
                    const val = e.target.value;
                    setSubjectName(val);
                    const matchedSubj = subjects.find((s) => s.name === val);
                    if (matchedSubj?.teacherName) {
                      setTeacherName(matchedSubj.teacherName);
                    }
                  }}
                  className="w-full px-3 py-2 text-xs font-semibold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                >
                  {subjects.map((s) => (
                    <option key={s.id} value={s.name}>
                      {s.name} ({s.group})
                    </option>
                  ))}
                  {!subjects.some((s) => s.name === subjectName) && (
                    <option value={subjectName}>{subjectName}</option>
                  )}
                </select>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Guru Pengampu
                  </label>
                  <input
                    type="text"
                    required
                    value={teacherName}
                    onChange={(e) => setTeacherName(e.target.value)}
                    placeholder="Nama lengkap guru pengampu..."
                    className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500"
                  />
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Ruangan
                  </label>
                  <input
                    type="text"
                    required
                    value={room}
                    onChange={(e) => setRoom(e.target.value)}
                    placeholder="Contoh: Ruang X-A / Lab Komputer"
                    className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500"
                  />
                </div>
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Catatan KBM (Opsional)
                </label>
                <input
                  type="text"
                  value={note}
                  onChange={(e) => setNote(e.target.value)}
                  placeholder="Contoh: Jam Ke-1 (40 mnt) atau Waktu Istirahat..."
                  className="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500"
                />
              </div>

              <div className="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setShowModal(false)}
                  className="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={saving}
                  className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 disabled:opacity-50 rounded-xl shadow-xs cursor-pointer"
                >
                  <Check className="w-4 h-4" />
                  {saving ? 'Menyimpan...' : 'Simpan Jadwal'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      <ConfirmDeleteModal
        open={Boolean(deleteTarget) && !isReadOnly && isAdmin}
        title="Hapus Sesi Jadwal Pelajaran"
        itemName={
          deleteTarget
            ? `${deleteTarget.day} · ${deleteTarget.timeSlot} (${deleteTarget.subject})`
            : undefined
        }
        message="Apakah Anda yakin ingin menghapus jadwal pelajaran ini?"
        loading={deletingSingle}
        onCancel={() => {
          if (!deletingSingle) setDeleteTarget(null);
        }}
        onConfirm={confirmDeleteSchedule}
      />
    </div>
  );
}
