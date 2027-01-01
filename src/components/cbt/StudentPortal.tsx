import React, { useState, useEffect, useMemo, useRef } from 'react';
import { formatDateMMDDYYYY } from '../../utils/dateFormat.ts';
import { createPortal } from 'react-dom';
import {
  CheckCircle2,
  Clock,
  ChevronLeft,
  ChevronRight,
  LayoutGrid,
  Volume2,
  Video,
  Image as ImageIcon,
  X,
  Flag,
  Lock,
  ShieldAlert,
  Play,
  BookOpenCheck,
  KeyRound,
  User,
  UserCheck,
  Users,
  IdCard,
  ClipboardList,
  ListChecks,
  GraduationCap,
  Award,
  Sparkles,
  LogOut,
  ArrowLeft,
  UserX,
  BellRing,
  Minus,
  Plus,
} from 'lucide-react';
import { apiFetch } from './api.ts';
import { MathText } from './MathText.tsx';
import { DEFAULT_LOGIN_LOGO_URL, resolveMediaAssetUrl } from '../../utils/loginDefaults.ts';
import type { CbtAdmin, CbtJawaban, CbtNilai, CbtSiswa, CbtSiswaUjian, CbtUjian } from './types.ts';

interface ExamItem {
  answer: CbtJawaban;
  question: {
    Urut: number;
    XNomerSoal: number;
    XJenisSoal: number;
    XTanya: string;
    XAudioTanya: string;
    XVideoTanya: string;
    XGambarTanya: string;
    XKategori: number;
  } | null;
  options: { letter: string; num: number; text: string; image?: string }[];
}

type ExamChoice = CbtUjian & {
  XNamaMapel?: string;
  XPaketSoal?: string;
  attemptStatus?: string;
  scheduleStatus?: 'upcoming' | 'open' | 'ended' | 'inactive';
};

function getLocalTodayIsoPortal(): string {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

function toTimeShortPortal(raw?: string | null, fallback = '07:00'): string {
  const m = String(raw || '').trim().match(/^(\d{1,2}):(\d{2})/);
  if (!m) return fallback;
  return `${String(Math.min(23, Math.max(0, Number(m[1])))).padStart(2, '0')}:${String(Math.min(59, Math.max(0, Number(m[2])))).padStart(2, '0')}`;
}

function toTimeHmsPortal(raw?: string | null, fallback = '07:00:00'): string {
  const m = String(raw || '').trim().match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
  if (!m) return fallback;
  return `${String(Math.min(23, Math.max(0, Number(m[1])))).padStart(2, '0')}:${String(Math.min(59, Math.max(0, Number(m[2])))).padStart(2, '0')}:${String(Math.min(59, Math.max(0, Number(m[3] || 0)))).padStart(2, '0')}`;
}

function formatDateIdPortal(iso?: string | null): string {
  return formatDateMMDDYYYY(iso, '-');
}

function evaluatePortalExamSchedule(exam: ExamChoice | null): {
  state: 'upcoming' | 'open' | 'ended' | 'inactive';
  rangeLabel: string;
  message: string;
} {
  if (!exam) return { state: 'inactive', rangeLabel: '-', message: '' };
  const startDate = exam.XTglUjian || getLocalTodayIsoPortal();
  const startTime = toTimeHmsPortal(exam.XJamUjian, '00:00:00');
  const endDate = (exam.XTglSelesai || '').trim() || startDate;
  const endTime = toTimeHmsPortal(exam.XBatasMasuk, '23:59:00');
  const rangeLabel = `${formatDateIdPortal(startDate)} ${startTime.slice(0, 5)} – ${formatDateIdPortal(endDate)} ${endTime.slice(0, 5)}`;
  if (exam.XStatusUjian !== '1') {
    return { state: 'inactive', rangeLabel, message: 'Jadwal ujian belum diaktifkan.' };
  }
  const now = new Date();
  const nowKey = `${getLocalTodayIsoPortal()} ${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}:${String(now.getSeconds()).padStart(2, '0')}`;
  if (nowKey < `${startDate} ${startTime}`) {
    return {
      state: 'upcoming',
      rangeLabel,
      message: `Ujian belum dimulai. Jadwal dibuka mulai ${formatDateIdPortal(startDate)} pukul ${startTime.slice(0, 5)}.`,
    };
  }
  if (nowKey > `${endDate} ${endTime}`) {
    return {
      state: 'ended',
      rangeLabel,
      message: `Waktu jadwal ujian telah berakhir pada ${formatDateIdPortal(endDate)} pukul ${endTime.slice(0, 5)}.`,
    };
  }
  return { state: 'open', rangeLabel, message: '' };
}

interface Props {
  school: CbtAdmin | null;
  schoolName?: string;
  schoolLogo?: string;
  initialStudent: CbtSiswa | null;
  initialActiveExam: ExamChoice | null;
  activeExams?: ExamChoice[];
  initialAttemptStatus?: string;
  isClassAccount?: boolean;
  accountLabel?: string;
  schoolClasses?: { id: string; name: string }[];
  schoolStudents?: { id: string; nis: string; name: string; classId: string; gender: 'L' | 'P' }[];
  onLogout?: () => void;
  onBackDashboard?: () => void;
  allStudents?: CbtSiswa[];
  onSelectStudent?: (nomerUjian: string) => void;
  onBackPortal?: () => void;
  onExamActiveChange?: (active: boolean) => void;
  onDataChanged: () => void;
}

type Stage = 'confirm' | 'exam' | 'done';

function parseDurationToSeconds(hms: string): number {
  const parts = (hms || '01:00:00').split(':').map((p) => Number(p) || 0);
  if (parts.length === 3) return parts[0] * 3600 + parts[1] * 60 + parts[2];
  if (parts.length === 2) return parts[0] * 60 + parts[1];
  return 3600;
}

function formatSeconds(sec: number): string {
  const s = Math.max(0, sec);
  const h = Math.floor(s / 3600);
  const m = Math.floor((s % 3600) / 60);
  const rem = s % 60;
  return [h, m, rem].map((v) => String(v).padStart(2, '0')).join(':');
}

function isPlayableMediaUrl(raw?: string): boolean {
  const s = resolveMediaAssetUrl(raw);
  return /^(data:|blob:|https?:\/\/|\/)/i.test(s);
}

function getStudentInitials(name?: string): string {
  const clean = String(name || '').trim();
  if (!clean) return 'PS';
  const parts = clean.split(/\s+/).filter(Boolean);
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[1][0]).toUpperCase();
}

function getTimerBadgeClass(sec: number): string {
  if (sec <= 300) {
    return 'bg-gradient-to-r from-rose-600 to-red-600 text-white shadow-sm';
  }
  if (sec <= 600) {
    return 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-sm';
  }
  return 'bg-gradient-to-r from-sky-500 to-indigo-600 text-white shadow-sm';
}

const PORTAL_BANNER_SRC = '/src/assets/images/exam_portal_banner_1797768114201.jpg';
const EXAM_LOCK_CHANNEL_NAME = 'sksd_cbt_exam_lock';
const EXAM_TAB_PING_KEY = 'sksd_cbt_tab_ping';
const EXAM_GUARD_STATE_KEY = 'sksd_cbt_guard_v2_state';
const EXAM_FORCED_EXIT_KEY = 'sksd_cbt_forced_exit';
const EXAM_LEGACY_SLEEP_KEY = 'sksd_cbt_mobile_sleep_at';
const MOBILE_BRIEF_SLEEP_MAX_MS = 120000;
const MOBILE_BRIEF_SLEEP_MAX_COUNT = 3;
const EXAM_TAB_ID = `cbt_tab_${Math.random().toString(36).slice(2)}_${Date.now()}`;

function formatBriefDurationLabel(sec: number): string {
  const s = Math.max(1, Math.floor(sec));
  if (s < 60) return `${s} detik`;
  const m = Math.floor(s / 60);
  const rem = s % 60;
  return rem > 0 ? `${m} menit ${rem} detik` : `${m} menit`;
}

function purgeLegacyCbt1ExamState(): void {
  try {
    window.localStorage.removeItem(EXAM_LEGACY_SLEEP_KEY);
    window.localStorage.removeItem(EXAM_FORCED_EXIT_KEY);
  } catch {
    // ignore
  }
}

function isMobileExamDevice(): boolean {
  if (typeof window === 'undefined' || typeof navigator === 'undefined') return false;
  const ua = navigator.userAgent || '';
  if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua)) return true;
  if (/Macintosh/i.test(ua) && (navigator.maxTouchPoints || 0) > 1) return true;
  const isCoarse =
    (window.matchMedia?.('(any-pointer: coarse)').matches ?? false) ||
    (window.matchMedia?.('(pointer: coarse)').matches ?? false);
  const minDim = Math.min(window.innerWidth || 0, window.screen?.width || 9999);
  return isCoarse && (navigator.maxTouchPoints || 0) > 0 && minDim <= 1024;
}

export const StudentPortal: React.FC<Props> = ({
  school,
  schoolName,
  schoolLogo,
  initialStudent,
  initialActiveExam,
  activeExams,
  initialAttemptStatus = '0',
  isClassAccount = false,
  accountLabel,
  schoolClasses,
  schoolStudents,
  onLogout,
  onBackDashboard,
  allStudents,
  onSelectStudent,
  onBackPortal,
  onExamActiveChange,
  onDataChanged,
}) => {
  const [stage, setStage] = useState<Stage>('confirm');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const [student, setStudent] = useState<CbtSiswa | null>(initialStudent);
  const [activeExam, setActiveExam] = useState<ExamChoice | null>(initialActiveExam);
  const [attemptStatus, setAttemptStatus] = useState(initialAttemptStatus);
  const [tokenInput, setTokenInput] = useState('');
  const [mediaLoadFailed, setMediaLoadFailed] = useState<Record<string, boolean>>({});
  const prevStudentNomerRef = useRef<string | undefined>(initialStudent?.XNomerUjian);

  const [attempt, setAttempt] = useState<CbtSiswaUjian | null>(null);
  const [items, setItems] = useState<ExamItem[]>([]);
  const [currentIdx, setCurrentIdx] = useState(0);
  const [fontScale, setFontScale] = useState<number>(1);
  const [showGrid, setShowGrid] = useState(false);
  const [confirmFinishModal, setConfirmFinishModal] = useState(false);
  const [remainingSec, setRemainingSec] = useState(3600);
  const [resultNilai, setResultNilai] = useState<CbtNilai | null>(null);
  const [forcedExitReason, setForcedExitReason] = useState('');
  const [mobilePauseState, setMobilePauseState] = useState<{
    durationSec: number;
    remainingChances: number;
  } | null>(null);
  const [bannerFailed, setBannerFailed] = useState(false);
  const [logoFailed, setLogoFailed] = useState(false);
  const [logoUseDefault, setLogoUseDefault] = useState(false);
  const [showClassNotifToast, setShowClassNotifToast] = useState(true);

  const primarySchoolLogo = useMemo(
    () => resolveMediaAssetUrl(schoolLogo || school?.XLogo || DEFAULT_LOGIN_LOGO_URL),
    [schoolLogo, school?.XLogo]
  );
  const defaultSchoolLogo = useMemo(
    () => resolveMediaAssetUrl(DEFAULT_LOGIN_LOGO_URL),
    []
  );
  const resolvedSchoolLogo =
    logoUseDefault && defaultSchoolLogo ? defaultSchoolLogo : primarySchoolLogo;

  const handleSchoolLogoError = () => {
    if (!logoUseDefault && defaultSchoolLogo && primarySchoolLogo !== defaultSchoolLogo) {
      setLogoUseDefault(true);
    } else {
      setLogoFailed(true);
    }
  };

  useEffect(() => {
    setLogoFailed(false);
    setLogoUseDefault(false);
  }, [primarySchoolLogo]);

  useEffect(() => {
    if (isClassAccount) {
      setShowClassNotifToast(true);
    }
  }, [isClassAccount]);

  const stageRef = useRef<Stage>('confirm');
  const studentRef = useRef<CbtSiswa | null>(initialStudent);
  const activeExamRef = useRef<ExamChoice | null>(initialActiveExam);
  const remainingSecRef = useRef(3600);
  const mobilePauseModalOpenRef = useRef(false);
  const resumeGraceUntilRef = useRef(0);
  const resumeFromMobilePauseRef = useRef<(() => void) | null>(null);
  mobilePauseModalOpenRef.current = Boolean(mobilePauseState);
  const examArmedRef = useRef(false);
  const finishingRef = useRef(false);

  stageRef.current = stage;
  studentRef.current = student;
  activeExamRef.current = activeExam;
  remainingSecRef.current = remainingSec;

  const inProgressExam = useMemo(
    () =>
      (activeExams || []).find(
        (ex) => ex.attemptStatus === '1' && evaluatePortalExamSchedule(ex).state === 'open'
      ) || null,
    [activeExams]
  );

  useEffect(() => {
    const nextNomer = initialStudent?.XNomerUjian;
    const studentChanged = nextNomer !== prevStudentNomerRef.current;
    prevStudentNomerRef.current = nextNomer;
    setStudent(initialStudent);

    if (studentChanged) {
      const preferred =
        (activeExams || []).find((ex) => ex.attemptStatus === '1') || initialActiveExam;
      setActiveExam(preferred);
      setAttemptStatus(preferred?.attemptStatus || initialAttemptStatus || '0');
      setTokenInput('');
      setAttempt(null);
      setItems([]);
      setResultNilai(null);
      setForcedExitReason('');
      setConfirmFinishModal(false);
      setError('');
      setStage('confirm');
      return;
    }

    if (stage === 'confirm') {
      const currentMatch = (activeExams || []).find(
        (ex) => ex.XTokenUjian === activeExam?.XTokenUjian
      );
      const matched =
        currentMatch ||
        (activeExams || []).find((ex) => ex.attemptStatus === '1') ||
        initialActiveExam;
      setActiveExam(matched);
      setAttemptStatus(matched?.attemptStatus || initialAttemptStatus || '0');
    }
  }, [initialStudent, initialActiveExam, activeExams, initialAttemptStatus, stage]);

  useEffect(() => {
    if (stage !== 'exam') return;
    const timer = setInterval(() => {
      setRemainingSec((prev) => {
        if (prev <= 1) {
          clearInterval(timer);
          void finishExamSession('');
          return 0;
        }
        const next = prev - 1;
        if (next % 15 === 0 && student && activeExam) {
          void apiFetch('/api/exam/heartbeat', {
            method: 'POST',
            body: JSON.stringify({
              nomerUjian: student.XNomerUjian,
              token: activeExam.XTokenUjian,
              sisaWaktu: formatSeconds(next),
            }),
          }).catch(() => {});
        }
        return next;
      });
    }, 1000);
    return () => clearInterval(timer);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [stage, student?.XNomerUjian, activeExam?.XTokenUjian]);

  const finishExamSession = async (exitReason = '') => {
    const activeStu = studentRef.current;
    const activeEx = activeExamRef.current;
    if (!activeStu || !activeEx || finishingRef.current) return;
    finishingRef.current = true;
    examArmedRef.current = false;
    setMobilePauseState(null);
    setLoading(true);

    try {
      sessionStorage.removeItem(`cbt_idx_${activeStu.XNomerUjian}_${activeEx.XTokenUjian}`);
    } catch {
      // ignore
    }

    try {
      const res = await apiFetch('/api/exam/finish', {
        method: 'POST',
        body: JSON.stringify({
          nomerUjian: activeStu.XNomerUjian,
          token: activeEx.XTokenUjian,
        }),
      });
      setResultNilai(res.nilai);
      setForcedExitReason(exitReason);
      setConfirmFinishModal(false);
      setStage('done');
      onDataChanged();
    } catch (err: any) {
      if (exitReason) {
        setForcedExitReason(exitReason);
        setConfirmFinishModal(false);
        setStage('done');
        onDataChanged();
      } else {
        setError(err.message);
      }
    } finally {
      setLoading(false);
      finishingRef.current = false;
    }
  };

  // Inform parent shell to auto-hide sidebar/menu button while exam is active
  useEffect(() => {
    onExamActiveChange?.(stage === 'exam');
    return () => {
      onExamActiveChange?.(false);
    };
  }, [stage, onExamActiveChange]);

  // Clear legacy sleep bypass keys and notify other tabs whenever a new portal tab is opened
  useEffect(() => {
    purgeLegacyCbt1ExamState();
    if (isClassAccount) return;
    const payload = { type: 'CBT_PORTAL_TAB_PING', tabId: EXAM_TAB_ID, ts: Date.now() };
    try {
      const ch = typeof BroadcastChannel !== 'undefined' ? new BroadcastChannel(EXAM_LOCK_CHANNEL_NAME) : null;
      if (ch) {
        ch.postMessage(payload);
        ch.close();
      }
    } catch {
      // ignore
    }
    try {
      localStorage.setItem(EXAM_TAB_PING_KEY, JSON.stringify(payload));
    } catch {
      // ignore
    }
  }, [isClassAccount]);

  // v2 Exam lock (Desktop & Mobile HP):
  // - New tab (same origin), visible blur (tab switcher / floating browser), split-screen, or desktop leave closes immediately.
  // - Brief HP screen-off (<= 120s, max 3 times) hides questions behind a lock screen with a "Lanjutkan Ujian" button.
  // - Longer absence (> 120s) or > 3 times closes the exam immediately with keepalive finish beacon.
  useEffect(() => {
    if (stage !== 'exam') return;

    const prevOverflow = document.body.style.overflow;
    const prevOverscroll = document.documentElement.style.overscrollBehavior;
    document.body.style.overflow = 'hidden';
    document.documentElement.style.overscrollBehavior = 'none';
    document.documentElement.classList.add('cbt-exam-locked');
    document.body.classList.add('cbt-exam-locked');
    finishingRef.current = false;
    examArmedRef.current = false;
    setMobilePauseState(null);
    purgeLegacyCbt1ExamState();
    try {
      window.localStorage.removeItem(EXAM_GUARD_STATE_KEY);
    } catch {
      // ignore
    }

    const isMobile = isMobileExamDevice();
    let blurCheckTimer: number | null = null;
    let hiddenDeadlineTimer: number | null = null;
    let hiddenStartedAt: number | null = null;
    let briefOffCount = 0;
    let wakeLockSentinel: { release: () => Promise<void> } | null = null;
    let lockChannel: BroadcastChannel | null = null;
    let exitDispatched = false;
    const initialViewport = {
      w: window.innerWidth || 0,
      h: window.innerHeight || 0,
    };

    const requestWakeLock = async () => {
      try {
        const nav = navigator as Navigator & {
          wakeLock?: { request: (type: 'screen') => Promise<{ release: () => Promise<void> }> };
        };
        if (nav.wakeLock && typeof nav.wakeLock.request === 'function' && !document.hidden) {
          wakeLockSentinel = await nav.wakeLock.request('screen');
        }
      } catch {
        // ignore if unsupported or battery saver blocks wake lock
      }
    };

    const releaseWakeLock = () => {
      if (wakeLockSentinel) {
        try {
          void wakeLockSentinel.release();
        } catch {
          // ignore
        }
        wakeLockSentinel = null;
      }
    };

    void requestWakeLock();

    const clearBlurTimer = () => {
      if (blurCheckTimer !== null) {
        window.clearTimeout(blurCheckTimer);
        blurCheckTimer = null;
      }
    };

    const clearHiddenDeadlineTimer = () => {
      if (hiddenDeadlineTimer !== null) {
        window.clearTimeout(hiddenDeadlineTimer);
        hiddenDeadlineTimer = null;
      }
    };

    const armTimer = window.setTimeout(() => {
      examArmedRef.current = true;
    }, 900);

    try {
      window.history.pushState({ cbtExamLock: true }, '', window.location.href);
    } catch {
      // ignore
    }

    const saveGuardState = (payload: {
      nomerUjian: string;
      token: string;
      hiddenAt: number | null;
      count: number;
      forcedReason?: string;
    }) => {
      try {
        window.localStorage.setItem(EXAM_GUARD_STATE_KEY, JSON.stringify({ ...payload, ts: Date.now() }));
      } catch {
        // ignore
      }
    };

    const clearGuardState = () => {
      try {
        window.localStorage.removeItem(EXAM_GUARD_STATE_KEY);
      } catch {
        // ignore
      }
    };

    const sendKeepaliveFinish = (reason: string) => {
      const activeStu = studentRef.current;
      const activeEx = activeExamRef.current;
      if (!activeStu || !activeEx || exitDispatched) return;
      exitDispatched = true;
      saveGuardState({
        nomerUjian: activeStu.XNomerUjian,
        token: activeEx.XTokenUjian,
        hiddenAt: hiddenStartedAt,
        count: briefOffCount,
        forcedReason: reason,
      });
      try {
        void fetch('/api/cbt/exam/finish', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            nomerUjian: activeStu.XNomerUjian,
            token: activeEx.XTokenUjian,
          }),
          keepalive: true,
        });
      } catch {
        // ignore
      }
    };

    const triggerForcedExit = (reason: string) => {
      if (stageRef.current !== 'exam' || !examArmedRef.current || finishingRef.current) return;
      clearBlurTimer();
      clearHiddenDeadlineTimer();
      setMobilePauseState(null);
      sendKeepaliveFinish(reason);
      void finishExamSession(reason);
    };

    const isHpSleepAllowed = () => {
      const raw = activeExamRef.current?.XHpSleep2Mnt;
      if (!raw || String(raw).trim() === '') return true;
      return !['T', 'N', '0', 'FALSE'].includes(String(raw).trim().toUpperCase());
    };

    const handleMobileHiddenStart = () => {
      clearBlurTimer();
      if (hiddenStartedAt !== null) return;
      const activeStu = studentRef.current;
      const activeEx = activeExamRef.current;
      if (!activeStu || !activeEx) return;

      if (!isHpSleepAllowed()) {
        triggerForcedExit(
          'Layar HP mati/nonaktif atau Anda terdeteksi keluar dari layar ujian. Mode HP Sleep 2 Menit nonaktif pada jadwal ini sehingga sesi ujian otomatis dianggap selesai.'
        );
        return;
      }

      briefOffCount += 1;
      if (briefOffCount > MOBILE_BRIEF_SLEEP_MAX_COUNT) {
        triggerForcedExit(
          'Terdeteksi keluar dari layar ujian berulang kali (membuka tab/browser baru atau layar mati melebihi batas 3 kali). Sesi ujian otomatis dianggap selesai.'
        );
        return;
      }

      const now = Date.now();
      hiddenStartedAt = now;
      saveGuardState({
        nomerUjian: activeStu.XNomerUjian,
        token: activeEx.XTokenUjian,
        hiddenAt: now,
        count: briefOffCount,
      });
      // Immediately hide questions behind pause overlay while away
      mobilePauseModalOpenRef.current = true;
      setMobilePauseState({
        durationSec: 1,
        remainingChances: Math.max(0, MOBILE_BRIEF_SLEEP_MAX_COUNT - briefOffCount),
      });

      clearHiddenDeadlineTimer();
      hiddenDeadlineTimer = window.setTimeout(() => {
        hiddenDeadlineTimer = null;
        if (stageRef.current === 'exam' && !finishingRef.current && hiddenStartedAt !== null) {
          triggerForcedExit(
            'Layar ujian nonaktif terlalu lama (lebih dari 120 detik) atau terdeteksi berpindah tab/browser baru. Sesi ujian otomatis dianggap selesai.'
          );
        }
      }, MOBILE_BRIEF_SLEEP_MAX_MS);
    };

    const evaluateGuardOnReturn = (fromResumeClick = false): boolean => {
      clearHiddenDeadlineTimer();
      const activeStu = studentRef.current;
      const activeEx = activeExamRef.current;
      if (!activeStu || !activeEx || stageRef.current !== 'exam' || finishingRef.current) return false;

      let saved: {
        nomerUjian?: string;
        token?: string;
        hiddenAt?: number | null;
        count?: number;
        forcedReason?: string;
      } | null = null;
      try {
        const raw = window.localStorage.getItem(EXAM_GUARD_STATE_KEY);
        if (raw) saved = JSON.parse(raw);
      } catch {
        // ignore
      }

      if (saved && saved.nomerUjian === activeStu.XNomerUjian && saved.token === activeEx.XTokenUjian) {
        if (saved.forcedReason) {
          clearGuardState();
          mobilePauseModalOpenRef.current = false;
          setMobilePauseState(null);
          void finishExamSession(saved.forcedReason);
          return true;
        }
        if (typeof saved.count === 'number' && saved.count > briefOffCount) {
          briefOffCount = saved.count;
        }
        if (!hiddenStartedAt && typeof saved.hiddenAt === 'number' && saved.hiddenAt > 0) {
          hiddenStartedAt = saved.hiddenAt;
        }
      }

      if (hiddenStartedAt === null) return false;

      const elapsedMs = Math.max(0, Date.now() - hiddenStartedAt);
      hiddenStartedAt = null;
      clearGuardState();

      if (elapsedMs > MOBILE_BRIEF_SLEEP_MAX_MS) {
        triggerForcedExit(
          'Layar ujian nonaktif terlalu lama (lebih dari 120 detik) atau terdeteksi berpindah tab/browser baru. Sesi ujian otomatis dianggap selesai.'
        );
        return true;
      }

      const elapsedSec = Math.max(1, Math.floor(elapsedMs / 1000));
      const nextRem = Math.max(0, remainingSecRef.current - elapsedSec);
      remainingSecRef.current = nextRem;
      setRemainingSec(nextRem);
      if (nextRem <= 0) {
        mobilePauseModalOpenRef.current = false;
        setMobilePauseState(null);
        void finishExamSession('Waktu ujian telah habis.');
        return true;
      }

      if (!fromResumeClick) {
        mobilePauseModalOpenRef.current = true;
        setMobilePauseState({
          durationSec: elapsedSec,
          remainingChances: Math.max(0, MOBILE_BRIEF_SLEEP_MAX_COUNT - briefOffCount),
        });
      }
      return true;
    };

    resumeFromMobilePauseRef.current = () => {
      clearBlurTimer();
      clearHiddenDeadlineTimer();
      evaluateGuardOnReturn(true);
      if (stageRef.current !== 'exam' || finishingRef.current) return;
      if (remainingSecRef.current <= 0) {
        mobilePauseModalOpenRef.current = false;
        setMobilePauseState(null);
        void finishExamSession('Waktu ujian telah habis.');
        return;
      }
      resumeGraceUntilRef.current = Date.now() + 500;
      mobilePauseModalOpenRef.current = false;
      setMobilePauseState(null);
      void requestWakeLock();
    };

    const handleVisibilityChange = () => {
      if (stageRef.current !== 'exam' || !examArmedRef.current || finishingRef.current) return;
      if (!isMobile) {
        if (document.hidden) {
          triggerForcedExit(
            'Anda terdeteksi membuka tab baru, berpindah browser/aplikasi, atau keluar dari layar ujian. Sesi ujian otomatis dianggap selesai.'
          );
        }
        return;
      }
      if (document.hidden) {
        handleMobileHiddenStart();
      } else {
        evaluateGuardOnReturn();
      }
    };

    const handleWindowFocus = () => {
      clearBlurTimer();
      if (evaluateGuardOnReturn()) return;
      if (stageRef.current === 'exam' && !document.hidden) {
        void requestWakeLock();
      }
    };

    const handleWindowBlur = () => {
      if (stageRef.current !== 'exam' || !examArmedRef.current || finishingRef.current) return;
      if (Date.now() < resumeGraceUntilRef.current) return;
      if (hiddenStartedAt !== null || mobilePauseModalOpenRef.current || document.hidden) return;
      clearBlurTimer();
      if (!isMobile) {
        blurCheckTimer = window.setTimeout(() => {
          blurCheckTimer = null;
          if (stageRef.current !== 'exam' || !examArmedRef.current || finishingRef.current) return;
          const activeTag = (document.activeElement as HTMLElement | null)?.tagName?.toUpperCase() || '';
          if (activeTag === 'SELECT') return;
          if (!document.hasFocus() || document.hidden) {
            triggerForcedExit(
              'Anda terdeteksi membuka tab baru, berpindah browser/aplikasi, atau keluar dari layar ujian. Sesi ujian otomatis dianggap selesai.'
            );
          }
        }, 350);
      } else {
        // Mobile: if page stays visible without focus (tab switcher preview / floating browser / overlay), finish immediately.
        // Screen lock fires document.hidden during lock transition which cancels this timer and opens the brief-sleep pause modal instead.
        blurCheckTimer = window.setTimeout(() => {
          blurCheckTimer = null;
          if (stageRef.current !== 'exam' || !examArmedRef.current || finishingRef.current) return;
          if (Date.now() < resumeGraceUntilRef.current) return;
          if (hiddenStartedAt !== null || mobilePauseModalOpenRef.current || document.hidden) return;
          const activeTag = (document.activeElement as HTMLElement | null)?.tagName?.toUpperCase() || '';
          if (activeTag === 'SELECT') return;
          if (document.visibilityState === 'visible' && !document.hasFocus()) {
            triggerForcedExit(
              'Anda terdeteksi membuka tab baru atau berpindah browser/aplikasi saat ujian berlangsung. Sesi ujian otomatis dianggap selesai.'
            );
          }
        }, 900);
      }
    };

    const handleWindowResize = () => {
      if (stageRef.current !== 'exam' || !examArmedRef.current || finishingRef.current) return;
      if (!isMobile) {
        if (window.outerHeight < 120 || window.outerWidth < 120) {
          triggerForcedExit(
            'Anda terdeteksi meminimalkan jendela browser ujian. Sesi ujian otomatis dianggap selesai.'
          );
        }
        return;
      }
      const vw = window.visualViewport?.width || window.innerWidth;
      const vh = window.visualViewport?.height || window.innerHeight;
      if (initialViewport.w > 0 && vw < initialViewport.w * 0.72) {
        triggerForcedExit(
          'Terdeteksi membuat layar HP menjadi 2 (split-screen) saat ujian berlangsung. Sesi ujian otomatis dianggap selesai.'
        );
        return;
      }
      const activeTag = (document.activeElement as HTMLElement | null)?.tagName;
      if (activeTag === 'INPUT' || activeTag === 'TEXTAREA') return;
      if (initialViewport.h > 0 && vh < initialViewport.h * 0.55) {
        triggerForcedExit(
          'Terdeteksi membuat layar HP menjadi 2 (split-screen) saat ujian berlangsung. Sesi ujian otomatis dianggap selesai.'
        );
      }
    };

    const handleNewTabSignal = (raw: unknown) => {
      if (!raw || typeof raw !== 'object') return;
      const msg = raw as { type?: string; tabId?: string; ts?: number };
      if (msg.type === 'CBT_PORTAL_TAB_PING' && msg.tabId && msg.tabId !== EXAM_TAB_ID) {
        if (typeof msg.ts === 'number' && Date.now() - msg.ts > 10000) return;
        triggerForcedExit(
          'Anda terdeteksi membuka tab browser baru saat ujian berlangsung. Sesi ujian otomatis dianggap selesai.'
        );
      }
    };

    try {
      if (typeof BroadcastChannel !== 'undefined') {
        lockChannel = new BroadcastChannel(EXAM_LOCK_CHANNEL_NAME);
        lockChannel.onmessage = (event) => {
          handleNewTabSignal(event.data);
        };
      }
    } catch {
      // ignore
    }

    const handleStoragePing = (e: StorageEvent) => {
      if (e.key !== EXAM_TAB_PING_KEY || !e.newValue) return;
      try {
        handleNewTabSignal(JSON.parse(e.newValue));
      } catch {
        // ignore
      }
    };

    const handlePopState = () => {
      if (stageRef.current !== 'exam') return;
      try {
        window.history.pushState({ cbtExamLock: true }, '', window.location.href);
      } catch {
        // ignore
      }
      triggerForcedExit(
        'Anda mencoba kembali/keluar dari halaman ujian. Sesi ujian otomatis dianggap selesai.'
      );
    };

    const handleBeforeUnload = (e: BeforeUnloadEvent) => {
      if (stageRef.current !== 'exam' || finishingRef.current) return;
      e.preventDefault();
      e.returnValue = 'Keluar dari halaman ujian akan menganggap ujian selesai.';
    };

    const handlePageHide = (e: PageTransitionEvent) => {
      if (stageRef.current !== 'exam' || !examArmedRef.current || finishingRef.current) return;
      if (isMobile && e.persisted && isHpSleepAllowed()) {
        handleMobileHiddenStart();
        return;
      }
      triggerForcedExit(
        'Anda terdeteksi meninggalkan halaman ujian, membuka tab baru, atau berpindah browser. Sesi ujian otomatis dianggap selesai.'
      );
    };

    const handleKeyDown = (e: KeyboardEvent) => {
      const target = e.target as HTMLElement | null;
      const isTextArea = target?.tagName === 'TEXTAREA';
      const key = e.key.toLowerCase();

      if (
        e.key === 'Escape' ||
        e.key === 'F5' ||
        e.key === 'F11' ||
        e.key === 'F12' ||
        e.key === 'PrintScreen' ||
        (e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) ||
        ((e.ctrlKey || e.metaKey) && ['r', 'w', 't', 'n', 'p', 'u', 's'].includes(key)) ||
        ((e.ctrlKey || e.metaKey) && e.shiftKey && ['i', 'j', 'c'].includes(key)) ||
        (!isTextArea && (e.ctrlKey || e.metaKey) && ['c', 'v', 'x', 'a'].includes(key))
      ) {
        e.preventDefault();
        e.stopPropagation();
      }
    };

    const handleContextMenu = (e: MouseEvent) => {
      e.preventDefault();
    };

    document.addEventListener('visibilitychange', handleVisibilityChange);
    window.addEventListener('blur', handleWindowBlur);
    window.addEventListener('focus', handleWindowFocus);
    window.addEventListener('pageshow', handleWindowFocus);
    window.addEventListener('resize', handleWindowResize);
    window.visualViewport?.addEventListener('resize', handleWindowResize);
    window.addEventListener('storage', handleStoragePing);
    window.addEventListener('popstate', handlePopState);
    window.addEventListener('beforeunload', handleBeforeUnload);
    window.addEventListener('pagehide', handlePageHide);
    window.addEventListener('keydown', handleKeyDown, true);
    document.addEventListener('contextmenu', handleContextMenu);

    return () => {
      resumeFromMobilePauseRef.current = null;
      mobilePauseModalOpenRef.current = false;
      window.clearTimeout(armTimer);
      clearBlurTimer();
      clearHiddenDeadlineTimer();
      purgeLegacyCbt1ExamState();
      clearGuardState();
      releaseWakeLock();
      if (lockChannel) {
        try {
          lockChannel.close();
        } catch {
          // ignore
        }
      }
      document.body.style.overflow = prevOverflow;
      document.documentElement.style.overscrollBehavior = prevOverscroll;
      document.documentElement.classList.remove('cbt-exam-locked');
      document.body.classList.remove('cbt-exam-locked');
      document.removeEventListener('visibilitychange', handleVisibilityChange);
      window.removeEventListener('blur', handleWindowBlur);
      window.removeEventListener('focus', handleWindowFocus);
      window.removeEventListener('pageshow', handleWindowFocus);
      window.removeEventListener('resize', handleWindowResize);
      window.visualViewport?.removeEventListener('resize', handleWindowResize);
      window.removeEventListener('storage', handleStoragePing);
      window.removeEventListener('popstate', handlePopState);
      window.removeEventListener('beforeunload', handleBeforeUnload);
      window.removeEventListener('pagehide', handlePageHide);
      window.removeEventListener('keydown', handleKeyDown, true);
      document.removeEventListener('contextmenu', handleContextMenu);
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [stage]);

  // Persist current question index so Lanjutkan Ujian resumes at last viewed question
  useEffect(() => {
    if (stage !== 'exam' || !student || !activeExam) return;
    try {
      sessionStorage.setItem(`cbt_idx_${student.XNomerUjian}_${activeExam.XTokenUjian}`, String(currentIdx));
    } catch {
      // ignore
    }
  }, [stage, currentIdx, student, activeExam]);

  const startOrResumeExam = async (chosenExam?: ExamChoice | null) => {
    if (!student) return;
    const targetExam = chosenExam || activeExam;
    const targetStatus = targetExam?.attemptStatus || attemptStatus;
    const typedToken = tokenInput.trim().toUpperCase();
    const resolvedToken =
      typedToken || (targetStatus === '1' && targetExam?.XTokenUjian ? targetExam.XTokenUjian : '');

    if (!resolvedToken) {
      setError('Token ujian wajib diisi.');
      return;
    }

    setError('');
    setLoading(true);

    try {
      await apiFetch('/api/exam/confirm', {
        method: 'POST',
        body: JSON.stringify({ nomerUjian: student.XNomerUjian, token: resolvedToken }),
      });
      const started = await apiFetch('/api/exam/start', {
        method: 'POST',
        body: JSON.stringify({ nomerUjian: student.XNomerUjian, token: resolvedToken }),
      });
      const baseSec = parseDurationToSeconds(started.exam.XLamaUjian || '01:00:00');
      const savedSec = started.attempt?.XSisaWaktu ? parseDurationToSeconds(started.attempt.XSisaWaktu) : baseSec;
      const resumeSec = savedSec > 0 && savedSec <= baseSec ? savedSec : baseSec;

      const loadedItems: ExamItem[] = started.items || [];
      let resumeIdx = 0;
      try {
        const storedIdx = Number(
          sessionStorage.getItem(`cbt_idx_${student.XNomerUjian}_${started.exam.XTokenUjian}`) || '0'
        );
        if (!Number.isNaN(storedIdx) && storedIdx >= 0 && storedIdx < loadedItems.length) {
          resumeIdx = storedIdx;
        }
      } catch {
        // ignore
      }

      setAttempt(started.attempt);
      setActiveExam(started.exam);
      setAttemptStatus(started.attempt?.XStatusUjian || '1');
      setItems(loadedItems);
      setMediaLoadFailed({});
      setCurrentIdx(resumeIdx);
      setRemainingSec(resumeSec);
      setForcedExitReason('');
      setConfirmFinishModal(false);
      setStage('exam');
      onDataChanged();
    } catch (err: any) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  };

  const handleStartExam = async (e: React.FormEvent) => {
    e.preventDefault();
    await startOrResumeExam();
  };

  const currentItem = items[currentIdx];

  const handleSelectOption = async (letter: string) => {
    if (!student || !activeExam || !currentItem) return;
    setItems((prev) =>
      prev.map((it, i) =>
        i === currentIdx ? { ...it, answer: { ...it.answer, XJawaban: letter } } : it
      )
    );
    try {
      const res = await apiFetch('/api/exam/save-answer', {
        method: 'POST',
        body: JSON.stringify({
          nomerUjian: student.XNomerUjian,
          token: activeExam.XTokenUjian,
          urut: currentItem.answer.Urut,
          jawaban: letter,
        }),
      });
      setItems((prev) =>
        prev.map((it, i) => (i === currentIdx ? { ...it, answer: res.answer } : it))
      );
    } catch (err: any) {
      setError(err.message);
    }
  };

  const handleEssayChange = (text: string) => {
    setItems((prev) =>
      prev.map((it, i) =>
        i === currentIdx ? { ...it, answer: { ...it.answer, XJawabanEsai: text } } : it
      )
    );
  };

  const handleEssayBlur = async () => {
    if (!student || !activeExam || !currentItem) return;
    try {
      await apiFetch('/api/exam/save-answer', {
        method: 'POST',
        body: JSON.stringify({
          nomerUjian: student.XNomerUjian,
          token: activeExam.XTokenUjian,
          urut: currentItem.answer.Urut,
          jawaban: currentItem.answer.XJawabanEsai,
        }),
      });
    } catch (err: any) {
      setError(err.message);
    }
  };

  const handleToggleRagu = async () => {
    if (!student || !activeExam || !currentItem) return;
    const nextRagu = currentItem.answer.XRagu === '1' ? false : true;
    setItems((prev) =>
      prev.map((it, i) =>
        i === currentIdx ? { ...it, answer: { ...it.answer, XRagu: nextRagu ? '1' : '0' } } : it
      )
    );
    try {
      await apiFetch('/api/exam/save-ragu', {
        method: 'POST',
        body: JSON.stringify({
          nomerUjian: student.XNomerUjian,
          token: activeExam.XTokenUjian,
          urut: currentItem.answer.Urut,
          ragu: nextRagu,
        }),
      });
    } catch (err: any) {
      setError(err.message);
    }
  };

  const handleFinishExam = async () => {
    await finishExamSession('');
  };

  const stats = useMemo(() => {
    const answered = items.filter((i) => i.answer.XJawaban !== '' || i.answer.XJawabanEsai.trim() !== '').length;
    const ragu = items.filter((i) => i.answer.XRagu === '1').length;
    return { answered, ragu, total: items.length };
  }, [items]);

  const matchedMasterStudent = useMemo(() => {
    if (!student || !schoolStudents || schoolStudents.length === 0) return null;
    const normNis = String(student.XNIK || '').trim().toLowerCase();
    const normNo = String(student.XNomerUjian || '').trim().toLowerCase();
    const normName = String(student.XNamaSiswa || '').trim().toLowerCase();
    return (
      schoolStudents.find((ms) => {
        const msNis = String(ms.nis || '').trim().toLowerCase();
        return (normNis && msNis === normNis) || (normNo && msNis === normNo);
      }) ||
      schoolStudents.find((ms) => normName && String(ms.name || '').trim().toLowerCase() === normName) ||
      null
    );
  }, [student, schoolStudents]);

  const resolvedClassName = useMemo(() => {
    if (matchedMasterStudent && schoolClasses && schoolClasses.length > 0) {
      const cls = schoolClasses.find((c) => c.id === matchedMasterStudent.classId);
      if (cls?.name && cls.name.trim().toUpperCase() !== 'UMUM') {
        return cls.name.trim();
      }
    }
    const rawClass = String(student?.XKodeKelas || '').trim();
    if (rawClass && rawClass.toUpperCase() !== 'UMUM') return rawClass;
    return '';
  }, [matchedMasterStudent, schoolClasses, student?.XKodeKelas]);

  const resolvedGenderLabel = useMemo(() => {
    const rawGender = String(matchedMasterStudent?.gender || student?.XJenisKelamin || '')
      .trim()
      .toUpperCase();
    if (rawGender === 'L' || rawGender === 'LAKI-LAKI') return 'Laki-laki';
    if (rawGender === 'P' || rawGender === 'PEREMPUAN') return 'Perempuan';
    return '-';
  }, [matchedMasterStudent?.gender, student?.XJenisKelamin]);

  const fontPct = Math.round(fontScale * 100);
  const decreaseFontScale = () =>
    setFontScale((s) => Math.max(0.75, Math.round((s - 0.25) * 100) / 100));
  const increaseFontScale = () =>
    setFontScale((s) => Math.min(3, Math.round((s + 0.25) * 100) / 100));

  const progressPct = stats.total > 0 ? Math.round((stats.answered / stats.total) * 100) : 0;
  const studentInitials = getStudentInitials(student?.XNamaSiswa);

  // BLOCKED: Class accounts cannot enter the exam; must use an individual student account
  if (isClassAccount) {
    return (
      <div className="relative overflow-hidden max-w-4xl mx-auto rounded-3xl cbtx-canvas border border-sky-200/75 p-4 sm:p-6 md:p-7 space-y-5 shadow-[0_14px_40px_-24px_rgba(14,165,233,0.25)]">
        <div aria-hidden="true" className="pointer-events-none absolute -top-20 -right-14 w-64 h-64 rounded-full bg-sky-200/40 blur-3xl cbtx-orb-a" />
        <div aria-hidden="true" className="pointer-events-none absolute -bottom-16 -left-16 w-60 h-60 rounded-full bg-teal-200/35 blur-3xl cbtx-orb-b" />

        {/* Dismissible floating notification toast */}
        {showClassNotifToast && (
          <div
            role="alert"
            aria-live="assertive"
            className="fixed top-4 right-4 z-[130] max-w-sm w-[calc(100vw-2rem)] bg-white/95 backdrop-blur-xs rounded-2xl shadow-xl border border-amber-300/90 overflow-hidden"
          >
            <div className="h-1 bg-gradient-to-r from-amber-400 via-rose-400 to-sky-400 cbtx-accent-strip" />
            <div className="p-4 flex items-start gap-3">
              <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-rose-500 to-amber-500 text-white flex items-center justify-center shrink-0 cbtx-icon-bob-1">
                <BellRing className="w-4 h-4" />
              </div>
              <div className="min-w-0 flex-1">
                <div className="font-bold text-sm text-slate-900 font-display">
                  Akun Kelas Tidak Bisa Masuk Ujian
                </div>
                <p className="text-xs text-slate-600 mt-0.5 leading-relaxed">
                  Untuk bisa mengikuti ujian, silakan login menggunakan <strong className="text-slate-900">Akun Siswa</strong>.
                </p>
              </div>
              <button
                type="button"
                onClick={() => setShowClassNotifToast(false)}
                className="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer shrink-0"
                aria-label="Tutup notifikasi"
              >
                <X className="w-4 h-4" />
              </button>
            </div>
          </div>
        )}

        {/* Soothing Header Banner */}
        <section className="relative overflow-hidden rounded-2xl cbtx-hero-bg border border-sky-200/80 shadow-[0_10px_28px_-18px_rgba(14,116,144,0.24)] p-5 md:p-7">
          <div aria-hidden="true" className="pointer-events-none absolute -top-12 -right-10 w-48 h-48 rounded-full bg-white/70 blur-2xl cbtx-orb-a" />
          <div aria-hidden="true" className="pointer-events-none absolute inset-x-0 bottom-0 h-[2px] overflow-hidden bg-sky-200/50">
            <div className="h-full w-1/3 bg-gradient-to-r from-transparent via-rose-400/75 to-transparent cbtx-scan" />
          </div>
          <div className="relative flex flex-col sm:flex-row sm:items-center gap-4">
            <div className="relative w-14 h-14 rounded-2xl bg-white p-1.5 border border-sky-200/80 shadow-md flex items-center justify-center shrink-0 overflow-hidden cbtx-icon-hero">
              {resolvedSchoolLogo && !logoFailed ? (
                <img
                  src={resolvedSchoolLogo}
                  alt={`Logo ${schoolName || school?.XSekolah || 'Sekolah'}`}
                  referrerPolicy="no-referrer"
                  onError={handleSchoolLogoError}
                  className="w-full h-full object-contain rounded-lg"
                />
              ) : (
                <div className="w-full h-full rounded-xl bg-gradient-to-br from-rose-500 to-amber-500 flex items-center justify-center">
                  <UserX className="w-7 h-7 text-white" />
                </div>
              )}
            </div>
            <div className="min-w-0">
              <div className="text-xs font-semibold text-sky-800">
                {schoolName || school?.XSekolah || 'Portal Ujian Siswa'}
              </div>
              <h1 className="font-display font-extrabold text-xl md:text-2xl leading-tight cbtx-hero-title mt-0.5">
                Akses Ujian Memerlukan Akun Siswa
              </h1>
              <p className="text-xs md:text-sm text-slate-600 mt-1">
                Akun kelas tidak dapat digunakan untuk mengikuti sesi ujian CBT.
              </p>
            </div>
          </div>
        </section>

        {/* Main Notification Card */}
        <div className="relative bg-white/85 backdrop-blur-xs rounded-2xl shadow-[0_8px_24px_-18px_rgba(14,165,233,0.2)] border border-sky-200/80 overflow-hidden">
          <div className="h-1 bg-gradient-to-r from-sky-400 via-teal-400 to-indigo-400 cbtx-accent-strip" />
          <div className="p-5 md:p-7 space-y-6">
            <div className="bg-gradient-to-r from-rose-50/90 via-amber-50/85 to-sky-50/80 border border-amber-200/90 rounded-xl p-4 md:p-5 flex items-start gap-3.5">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs cbtx-icon-bob-2">
                <ShieldAlert className="w-5 h-5" />
              </div>
              <div className="space-y-1 text-sm">
                <div className="font-bold text-rose-950 font-display">
                  Akun kelas tidak bisa masuk ujian
                </div>
                <p className="text-xs md:text-sm text-slate-700 leading-relaxed">
                  Saat ini Anda login menggunakan akun kelas{' '}
                  <strong className="text-slate-900">({accountLabel || 'Akun Kelas'})</strong>.
                  Supaya bisa ikut ujian dan nilai tersimpan atas nama peserta yang benar, Anda wajib login menggunakan{' '}
                  <strong className="text-sky-700">Akun Siswa</strong> masing-masing.
                </p>
              </div>
            </div>

            <div className="grid sm:grid-cols-3 gap-3.5">
              <div className="cbtx-card bg-gradient-to-br from-sky-50/90 via-white to-indigo-50/75 border border-sky-200/80 rounded-xl p-4 space-y-1.5">
                <div className="cbtx-card-icon w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-500 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">
                  1
                </div>
                <div className="cbtx-hover-text font-bold text-sm text-sky-950 inline-block">Keluar dari Akun Kelas</div>
                <p className="text-xs text-slate-600 leading-relaxed">
                  Klik tombol <strong>Keluar &amp; Login Akun Siswa</strong> di bawah ini untuk kembali ke halaman masuk.
                </p>
              </div>

              <div className="cbtx-card bg-gradient-to-br from-indigo-50/90 via-white to-violet-50/75 border border-indigo-200/80 rounded-xl p-4 space-y-1.5">
                <div className="cbtx-card-icon w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-500 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">
                  2
                </div>
                <div className="cbtx-hover-text font-bold text-sm text-indigo-950 inline-block">Pilih Nama Siswa</div>
                <p className="text-xs text-slate-600 leading-relaxed">
                  Di Portal Peserta Didik, pilih kelas lalu pilih <strong>nama siswa Anda</strong> (jangan gunakan akun kelas bersama).
                </p>
              </div>

              <div className="cbtx-card bg-gradient-to-br from-teal-50/90 via-white to-emerald-50/75 border border-teal-200/80 rounded-xl p-4 space-y-1.5">
                <div className="cbtx-card-icon w-8 h-8 rounded-lg bg-gradient-to-br from-teal-500 to-emerald-500 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">
                  3
                </div>
                <div className="cbtx-hover-text font-bold text-sm text-teal-950 inline-block">Masuk &amp; Ikut Ujian</div>
                <p className="text-xs text-slate-600 leading-relaxed">
                  Buka menu <strong>Portal Ujian Siswa</strong>, masukkan token dari pengawas, lalu mulai mengerjakan soal.
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-3 pt-2 border-t border-sky-100">
              {onLogout && (
                <button
                  type="button"
                  onClick={onLogout}
                  className="bg-gradient-to-r from-sky-600 to-teal-600 hover:from-sky-700 hover:to-teal-700 text-white font-bold text-sm px-6 py-2.5 rounded-xl flex items-center gap-2 transition-all duration-200 hover:-translate-y-0.5 cursor-pointer shadow-sm whitespace-nowrap"
                >
                  <LogOut className="w-4 h-4" /> Keluar &amp; Login Akun Siswa
                </button>
              )}
              {onBackDashboard && (
                <button
                  type="button"
                  onClick={onBackDashboard}
                  className="bg-white hover:bg-sky-50 text-sky-900 border border-sky-200 font-semibold text-sm px-5 py-2.5 rounded-xl flex items-center gap-2 transition-colors cursor-pointer whitespace-nowrap"
                >
                  <ArrowLeft className="w-4 h-4" /> Kembali ke Dashboard
                </button>
              )}
            </div>
          </div>
        </div>
      </div>
    );
  }

  // STAGE 1: CONFIRM (tampilan sejuk, elegan & animasi halus)
  if (stage === 'confirm') {
    const activeSched = evaluatePortalExamSchedule(activeExam);
    const isScheduleBlocked = activeSched.state === 'upcoming' || activeSched.state === 'ended';
    const statusCardStyle =
      attemptStatus === '9'
        ? {
            box: 'from-slate-50/90 via-white to-slate-100/80 border-slate-200/85 hover:border-slate-300',
            topStrip: 'from-slate-300 via-slate-400 to-slate-300',
            label: 'text-slate-600',
            value: 'text-slate-800',
            iconWrap: 'from-slate-400 to-slate-500 text-white',
            text: 'Selesai',
          }
        : attemptStatus === '1'
        ? {
            box: 'from-amber-50/90 via-white to-orange-50/75 border-amber-200/85 hover:border-amber-300',
            topStrip: 'from-amber-400 via-orange-400 to-amber-300',
            label: 'text-amber-700',
            value: 'text-amber-950',
            iconWrap: 'from-amber-500 to-orange-500 text-white',
            text: 'Sedang Mengerjakan',
          }
        : {
            box: 'from-teal-50/90 via-white to-emerald-50/75 border-teal-200/85 hover:border-teal-300',
            topStrip: 'from-teal-400 via-emerald-400 to-cyan-400',
            label: 'text-teal-700',
            value: 'text-teal-950',
            iconWrap: 'from-teal-500 to-emerald-500 text-white',
            text: 'Siap Ujian',
          };

    return (
      <div className="relative overflow-hidden max-w-5xl mx-auto rounded-3xl cbtx-canvas border border-sky-200/75 p-4 sm:p-5 md:p-6 space-y-5 shadow-[0_14px_40px_-24px_rgba(14,165,233,0.25)]">
        {/* Soothing Ambient Light Layers */}
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -top-24 -right-16 w-80 h-80 rounded-full bg-sky-200/40 blur-3xl cbtx-orb-a"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute top-1/2 -left-24 w-72 h-72 rounded-full bg-teal-200/35 blur-3xl cbtx-orb-b"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -bottom-20 right-1/4 w-72 h-72 rounded-full bg-indigo-200/35 blur-3xl cbtx-orb-a"
        />

        {/* Soothing Animated Hero Banner */}
        <section className="relative overflow-hidden rounded-2xl cbtx-hero-bg border border-sky-200/80 shadow-[0_10px_28px_-18px_rgba(14,116,144,0.26)] cbt-fade-up">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/70 blur-2xl cbtx-orb-a"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-16 left-1/3 w-52 h-52 rounded-full bg-teal-200/45 blur-2xl cbtx-orb-b"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-x-0 bottom-0 h-[2px] overflow-hidden bg-sky-200/50 z-20"
          >
            <div className="h-full w-1/3 bg-gradient-to-r from-transparent via-sky-500/80 to-transparent cbtx-scan" />
          </div>

          <div className="relative grid md:grid-cols-12 items-stretch">
            <div className="md:col-span-7 p-5 md:p-7 flex flex-col justify-center gap-3.5 relative z-10">
              <div className="flex items-center gap-4">
                <div className="relative shrink-0">
                  <div
                    aria-hidden="true"
                    className="absolute -inset-1 rounded-2xl bg-gradient-to-tr from-sky-300/50 to-teal-300/50 blur-md cbtx-halo"
                  />
                  <div className="relative w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-white p-1.5 border border-sky-200/90 shadow-md flex items-center justify-center overflow-hidden cbtx-icon-hero">
                    {resolvedSchoolLogo && !logoFailed ? (
                      <img
                        src={resolvedSchoolLogo}
                        alt={`Logo ${schoolName || school?.XSekolah || 'Sekolah'}`}
                        referrerPolicy="no-referrer"
                        onError={handleSchoolLogoError}
                        className="w-full h-full object-contain rounded-xl"
                      />
                    ) : (
                      <div className="w-full h-full rounded-xl bg-gradient-to-br from-sky-500 via-teal-500 to-indigo-500 flex items-center justify-center font-display font-extrabold text-base tracking-wide text-white">
                        {studentInitials}
                      </div>
                    )}
                  </div>
                </div>
                <div className="min-w-0 space-y-0.5">
                  <div className="text-xs font-semibold text-sky-900 tracking-wide flex flex-wrap items-center gap-x-2 gap-y-0.5">
                    <span className="truncate">{schoolName || school?.XSekolah || 'Sistem Ujian Berbasis Komputer'}</span>
                    {resolvedClassName && (
                      <>
                        <span aria-hidden="true" className="text-sky-400">·</span>
                        <span className="tabular-nums text-teal-800">{resolvedClassName}</span>
                      </>
                    )}
                  </div>
                  <h1 className="font-display font-extrabold text-xl md:text-2xl leading-tight cbtx-hero-title truncate">
                    {student?.XNamaSiswa ? `Halo, ${student.XNamaSiswa}` : 'Portal Ujian Siswa'}
                  </h1>
                  <p className="text-xs md:text-sm font-semibold cbtx-sub-flow">
                    Portal Ujian Siswa · Fokus, Tenang &amp; Percaya Diri
                  </p>
                </div>
              </div>

              {allStudents && allStudents.length > 0 && onSelectStudent && (
                <div className="pt-1">
                  <select
                    value={student?.XNomerUjian || ''}
                    onChange={(e) => onSelectStudent(e.target.value)}
                    className="w-full max-w-sm text-xs bg-white/85 hover:bg-white text-sky-950 font-semibold border border-sky-200/90 rounded-xl px-3.5 py-2 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-200/70 shadow-xs transition-all cursor-pointer"
                    title="Pilih peserta uji coba"
                  >
                    {allStudents.map((s) => {
                      const clsLabel =
                        s.XKodeKelas && s.XKodeKelas.trim().toUpperCase() !== 'UMUM'
                          ? ` (${s.XKodeKelas})`
                          : '';
                      return (
                        <option key={s.XNomerUjian} value={s.XNomerUjian} className="text-slate-900">
                          {s.XNomerUjian} — {s.XNamaSiswa}{clsLabel}
                        </option>
                      );
                    })}
                  </select>
                </div>
              )}
            </div>

            <div className="hidden md:block md:col-span-5 relative overflow-hidden bg-gradient-to-br from-sky-100/70 via-teal-50/60 to-indigo-100/70">
              {!bannerFailed ? (
                <>
                  <img
                    src={PORTAL_BANNER_SRC}
                    alt="Ilustrasi Portal Ujian Siswa"
                    referrerPolicy="no-referrer"
                    onError={() => setBannerFailed(true)}
                    className="w-full h-full object-cover object-center opacity-90"
                  />
                  <div className="absolute inset-0 bg-gradient-to-r from-[#d7f0ff] via-[#d7f0ff]/35 to-transparent pointer-events-none" />
                  <div className="absolute inset-0 bg-gradient-to-t from-[#cbf5eb]/45 via-transparent to-transparent pointer-events-none" />
                </>
              ) : (
                <div className="w-full h-full flex items-center justify-center p-6">
                  <span className="cbtx-icon-bob-2 inline-flex">
                    <GraduationCap className="w-24 h-24 text-sky-600/70" />
                  </span>
                </div>
              )}
            </div>
          </div>
        </section>

        {/* Active in-progress exam resume callout */}
        {inProgressExam && (
          <div className="relative overflow-hidden bg-gradient-to-r from-amber-50/95 via-white to-teal-50/85 border border-amber-300/80 rounded-2xl px-5 py-4 flex flex-wrap items-center justify-between gap-4 shadow-sm cbt-fade-up">
            <div aria-hidden="true" className="absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r from-amber-400 via-orange-400 to-teal-400 cbtx-accent-strip" />
            <div className="flex items-start gap-3.5 min-w-0">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs cbtx-icon-bob-3">
                <Play className="w-5 h-5" />
              </div>
              <div className="min-w-0">
                <div className="font-bold text-sm text-amber-950 font-display">
                  Sesi Ujian Sedang Berlangsung &mdash; {inProgressExam.XNamaMapel}
                </div>
                <p className="text-xs text-slate-700 mt-0.5 leading-relaxed">
                  Anda memiliki ujian yang belum diselesaikan ({inProgressExam.XKodeUjian} &middot; {inProgressExam.XKodeSoal}). Klik Lanjutkan Ujian untuk masuk kembali ke sesi ujian terkunci.
                </p>
              </div>
            </div>
            <button
              type="button"
              disabled={loading}
              onClick={() => void startOrResumeExam(inProgressExam)}
              className="bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-bold text-xs md:text-sm px-5 py-2.5 rounded-xl transition-all duration-200 hover:-translate-y-0.5 cursor-pointer disabled:opacity-60 shrink-0 shadow-sm whitespace-nowrap"
            >
              {loading ? 'Menyiapkan...' : 'Lanjutkan Ujian'}
            </button>
          </div>
        )}

        <div className="relative grid lg:grid-cols-3 gap-5 items-stretch">
          {/* Student Confirmation Form */}
          <form
            onSubmit={handleStartExam}
            className="lg:col-span-2 bg-white/85 backdrop-blur-xs rounded-2xl shadow-[0_10px_28px_-18px_rgba(14,165,233,0.2)] overflow-hidden flex flex-col border border-sky-200/80 cbt-fade-up cbt-stagger-1"
          >
            <div className="relative overflow-hidden cbtx-panel-head border-b border-sky-200/70 px-5 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-3">
              <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-0 bottom-0 h-[1.5px] overflow-hidden bg-sky-200/40"
              >
                <div className="h-full w-1/3 bg-gradient-to-r from-transparent via-teal-500/70 to-transparent cbtx-scan" />
              </div>
              <div className="relative flex items-center gap-3">
                <span className="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center shadow-xs shrink-0 cbtx-icon-bob-1">
                  <UserCheck className="w-4 h-4" />
                </span>
                <div>
                  <h2 className="font-bold text-base sm:text-lg font-display cbtx-panel-title">Konfirmasi Data Peserta</h2>
                  <p className="text-[11px] sm:text-xs text-slate-600 mt-0.5">
                    Periksa identitas dan jadwal ujian aktif sebelum mulai mengerjakan.
                  </p>
                </div>
              </div>
              {activeExam && (
                <div className="relative text-xs font-mono font-bold text-sky-800 whitespace-nowrap shrink-0 tabular-nums">
                  {activeExam.XKodeUjian} &middot; {activeExam.XKodeSoal}
                </div>
              )}
            </div>

            <div className="p-5 sm:p-6 space-y-5 flex-1">
              {error && (
                <div className="bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium px-4 py-3 rounded-xl flex items-center gap-2">
                  <ShieldAlert className="w-4 h-4 shrink-0" />
                  <span>{error}</span>
                </div>
              )}

              {/* Soothing Animated Student Identity Tiles */}
              <div className="grid sm:grid-cols-2 gap-3.5">
                <div className="cbtx-card bg-gradient-to-br from-sky-50/95 via-white to-indigo-50/75 border border-sky-200/80 hover:border-sky-300 rounded-xl p-4 flex items-start gap-3 shadow-xs">
                  <div aria-hidden="true" className="absolute inset-x-0 top-0 h-[2.5px] bg-gradient-to-r from-sky-400 via-cyan-400 to-indigo-400 cbtx-accent-strip" />
                  <div className="cbtx-card-icon w-9 h-9 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <span className="cbtx-icon-bob-1 inline-flex"><IdCard className="w-4 h-4" /></span>
                  </div>
                  <div className="min-w-0">
                    <div className="text-xs font-semibold text-sky-700">NIS / Nomor Ujian</div>
                    <div className="cbtx-hover-text font-mono font-bold text-sm text-sky-950 tabular-nums mt-0.5 truncate inline-block max-w-full">
                      {student?.XNIK || '-'} <span className="text-sky-300 mx-1">/</span> {student?.XNomerUjian || '-'}
                    </div>
                  </div>
                </div>

                <div className="cbtx-card bg-gradient-to-br from-teal-50/95 via-white to-emerald-50/75 border border-teal-200/80 hover:border-teal-300 rounded-xl p-4 flex items-start gap-3 shadow-xs">
                  <div aria-hidden="true" className="absolute inset-x-0 top-0 h-[2.5px] bg-gradient-to-r from-teal-400 via-emerald-400 to-cyan-400 cbtx-accent-strip" />
                  <div className="cbtx-card-icon w-9 h-9 rounded-lg bg-gradient-to-br from-teal-500 to-emerald-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <span className="cbtx-icon-bob-2 inline-flex"><UserCheck className="w-4 h-4" /></span>
                  </div>
                  <div className="min-w-0">
                    <div className="text-xs font-semibold text-teal-700">Nama Peserta</div>
                    <div className="cbtx-hover-text font-bold text-sm text-teal-950 mt-0.5 truncate inline-block max-w-full">
                      {student?.XNamaSiswa || '-'}
                    </div>
                  </div>
                </div>

                <div className="cbtx-card bg-gradient-to-br from-cyan-50/95 via-white to-sky-50/75 border border-cyan-200/80 hover:border-cyan-300 rounded-xl p-4 flex items-start gap-3 shadow-xs">
                  <div aria-hidden="true" className="absolute inset-x-0 top-0 h-[2.5px] bg-gradient-to-r from-cyan-400 via-sky-400 to-teal-400 cbtx-accent-strip" />
                  <div className="cbtx-card-icon w-9 h-9 rounded-lg bg-gradient-to-br from-cyan-500 to-sky-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <span className="cbtx-icon-bob-3 inline-flex"><Users className="w-4 h-4" /></span>
                  </div>
                  <div className="min-w-0">
                    <div className="text-xs font-semibold text-cyan-700">Kelas</div>
                    <div className="cbtx-hover-text font-bold text-sm text-cyan-950 mt-0.5 truncate inline-block max-w-full">
                      {resolvedClassName || '-'}
                    </div>
                  </div>
                </div>

                <div
                  className={
                    resolvedGenderLabel === 'Perempuan'
                      ? 'cbtx-card bg-gradient-to-br from-rose-50/90 via-white to-pink-50/70 border border-rose-200/80 hover:border-rose-300 rounded-xl p-4 flex items-start gap-3 shadow-xs'
                      : resolvedGenderLabel === 'Laki-laki'
                      ? 'cbtx-card bg-gradient-to-br from-indigo-50/90 via-white to-sky-50/75 border border-indigo-200/80 hover:border-indigo-300 rounded-xl p-4 flex items-start gap-3 shadow-xs'
                      : 'cbtx-card bg-slate-50/85 border border-slate-200 rounded-xl p-4 flex items-start gap-3 shadow-xs'
                  }
                >
                  <div
                    aria-hidden="true"
                    className={
                      resolvedGenderLabel === 'Perempuan'
                        ? 'absolute inset-x-0 top-0 h-[2.5px] bg-gradient-to-r from-rose-300 via-pink-400 to-rose-300 cbtx-accent-strip'
                        : resolvedGenderLabel === 'Laki-laki'
                        ? 'absolute inset-x-0 top-0 h-[2.5px] bg-gradient-to-r from-indigo-400 via-sky-400 to-cyan-400 cbtx-accent-strip'
                        : 'absolute inset-x-0 top-0 h-[2.5px] bg-slate-300'
                    }
                  />
                  <div
                    className={
                      resolvedGenderLabel === 'Perempuan'
                        ? 'cbtx-card-icon w-9 h-9 rounded-lg bg-gradient-to-br from-rose-400 to-pink-500 text-white flex items-center justify-center shrink-0 shadow-xs'
                        : resolvedGenderLabel === 'Laki-laki'
                        ? 'cbtx-card-icon w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-sky-500 text-white flex items-center justify-center shrink-0 shadow-xs'
                        : 'cbtx-card-icon w-9 h-9 rounded-lg bg-gradient-to-br from-slate-400 to-slate-500 text-white flex items-center justify-center shrink-0 shadow-xs'
                    }
                  >
                    <span className="cbtx-icon-bob-1 inline-flex"><User className="w-4 h-4" /></span>
                  </div>
                  <div className="min-w-0">
                    <div
                      className={
                        resolvedGenderLabel === 'Perempuan'
                          ? 'text-xs font-semibold text-rose-700'
                          : resolvedGenderLabel === 'Laki-laki'
                          ? 'text-xs font-semibold text-indigo-700'
                          : 'text-xs font-semibold text-slate-600'
                      }
                    >
                      Jenis Kelamin
                    </div>
                    <div className="cbtx-hover-text font-bold text-sm text-slate-900 mt-0.5 inline-block">
                      {resolvedGenderLabel}
                    </div>
                  </div>
                </div>

                <div className="sm:col-span-2 cbtx-card bg-gradient-to-r from-indigo-50/90 via-white to-sky-50/85 border border-indigo-200/80 hover:border-indigo-300 rounded-xl p-4 flex items-start gap-3 shadow-xs">
                  <div aria-hidden="true" className="absolute inset-x-0 top-0 h-[2.5px] bg-gradient-to-r from-indigo-400 via-sky-400 to-teal-400 cbtx-accent-strip" />
                  <div className="cbtx-card-icon w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <span className="cbtx-icon-bob-2 inline-flex"><BookOpenCheck className="w-4 h-4" /></span>
                  </div>
                  <div className="min-w-0 flex-1">
                    <div className="text-xs font-semibold text-indigo-700">Mata Pelajaran Aktif</div>
                    {activeExams && activeExams.length > 1 ? (
                      <select
                        value={activeExam?.XTokenUjian || ''}
                        onChange={(e) => {
                          const chosen = activeExams.find((ex) => ex.XTokenUjian === e.target.value) || null;
                          if (chosen) {
                            setActiveExam(chosen);
                            setAttemptStatus(chosen.attemptStatus || '0');
                            setTokenInput('');
                            setError('');
                          }
                        }}
                        className="mt-1 w-full bg-white border border-indigo-200 focus:border-sky-500 focus:ring-2 focus:ring-sky-100 rounded-lg px-2.5 py-1.5 text-xs font-bold text-indigo-900 outline-none cursor-pointer"
                      >
                        {activeExams.map((ex) => (
                          <option key={ex.Urut} value={ex.XTokenUjian}>
                            {ex.XKodeUjian} — {ex.XNamaMapel} ({ex.XKodeSoal})
                          </option>
                        ))}
                      </select>
                    ) : (
                      <div className="font-bold text-sm text-indigo-950 mt-0.5 truncate">
                        {activeExam
                          ? `${activeExam.XNamaMapel} (${activeExam.XKodeSoal})`
                          : 'Belum ada jadwal ujian aktif'}
                      </div>
                    )}
                    {activeExam && (
                      <div className="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-600 tabular-nums">
                        <span>Jadwal: {activeSched.rangeLabel}</span>
                        <span aria-hidden="true">·</span>
                        <span
                          className={`font-bold ${
                            activeSched.state === 'open'
                              ? 'text-teal-700'
                              : activeSched.state === 'upcoming'
                              ? 'text-amber-700'
                              : 'text-rose-600'
                          }`}
                        >
                          {activeSched.state === 'open'
                            ? 'Jadwal Dibuka'
                            : activeSched.state === 'upcoming'
                            ? 'Belum Dimulai'
                            : 'Jadwal Berakhir'}
                        </span>
                      </div>
                    )}
                  </div>
                </div>
              </div>

              {/* Token Entry Section */}
              {attemptStatus === '9' ? (
                <div className="bg-rose-50/90 border border-rose-200 rounded-xl p-4 text-sm text-rose-800 font-medium flex items-start gap-3">
                  <ShieldAlert className="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
                  <span>
                    Status tes sudah selesai untuk token ini. Hubungi proktor atau admin untuk melakukan reset login.
                  </span>
                </div>
              ) : isScheduleBlocked ? (
                <div
                  className={`border rounded-xl p-4 text-sm font-medium flex items-start gap-3 ${
                    activeSched.state === 'upcoming'
                      ? 'bg-amber-50/90 border-amber-200 text-amber-900'
                      : 'bg-rose-50/90 border-rose-200 text-rose-800'
                  }`}
                >
                  <Clock
                    className={`w-5 h-5 shrink-0 mt-0.5 ${
                      activeSched.state === 'upcoming' ? 'text-amber-600' : 'text-rose-600'
                    }`}
                  />
                  <span>{activeSched.message}</span>
                </div>
              ) : (
                <div className="relative overflow-hidden cbtx-panel-head border border-sky-200/90 rounded-2xl p-5 space-y-2.5 shadow-xs">
                  <div aria-hidden="true" className="pointer-events-none absolute inset-x-0 bottom-0 h-[1.5px] overflow-hidden bg-sky-200/40">
                    <div className="h-full w-1/3 bg-gradient-to-r from-transparent via-indigo-400/70 to-transparent cbtx-scan" />
                  </div>
                  <label className="relative flex items-center gap-2 text-xs font-bold text-sky-950">
                    <span className="w-7 h-7 rounded-lg bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center shrink-0 cbtx-icon-bob-2">
                      <KeyRound className="w-3.5 h-3.5" />
                    </span>
                    Token Ujian {attemptStatus === '1' ? '(Opsional saat melanjutkan sesi aktif)' : ''}
                  </label>
                  <input
                    type="text"
                    value={tokenInput}
                    onChange={(e) => setTokenInput(e.target.value.toUpperCase())}
                    placeholder={
                      attemptStatus === '1'
                        ? 'Kosongkan untuk lanjut atau ketik token'
                        : 'MASUKKAN TOKEN'
                    }
                    autoComplete="off"
                    className="relative w-full max-w-xs bg-white/95 border border-sky-300/90 focus:border-teal-500 focus:ring-2 focus:ring-teal-200/70 rounded-xl px-4 py-2.5 text-base font-mono font-bold uppercase tracking-widest text-sky-950 outline-none transition-all shadow-xs"
                    maxLength={20}
                    required={attemptStatus !== '1'}
                  />
                  <p className="relative text-xs text-slate-600">
                    {attemptStatus === '1'
                      ? 'Klik Lanjutkan Ujian untuk langsung membuka kembali soal dalam mode ujian terkunci.'
                      : 'Ketik token ujian secara manual sesuai informasi pengawas ruang.'}
                  </p>
                </div>
              )}
            </div>

            {attemptStatus !== '9' && activeExam && !isScheduleBlocked && (
              <div className="px-5 sm:px-6 py-4 bg-gradient-to-r from-sky-50/75 via-white to-teal-50/70 border-t border-sky-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <span className="text-xs font-medium text-slate-600 flex items-start gap-2.5">
                  <span className="w-7 h-7 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center shrink-0 cbtx-icon-bob-3">
                    <Lock className="w-3.5 h-3.5" />
                  </span>
                  <span className="leading-relaxed">
                    {activeExam.XHpSleep2Mnt !== 'T'
                      ? 'Setelah ujian dimulai, ujian otomatis ditutup jika membuka tab baru, berpindah browser/aplikasi, atau membuka layar HP terbagi 2 (split-screen). Jika layar HP sempat mati sebentar (maks. 120 detik, maks. 3 kali), akan muncul tombol Lanjutkan Ujian.'
                      : 'Setelah ujian dimulai, ujian otomatis ditutup jika membuka tab baru, berpindah browser/aplikasi, layar HP mati/nonaktif, atau membuka layar HP terbagi 2 (split-screen).'}
                  </span>
                </span>
                <button
                  type="submit"
                  disabled={loading}
                  className="bg-gradient-to-r from-sky-600 via-teal-600 to-indigo-600 hover:from-sky-700 hover:via-teal-700 hover:to-indigo-700 text-white font-bold text-sm px-6 py-2.5 rounded-xl transition-all duration-200 hover:-translate-y-0.5 cursor-pointer disabled:opacity-60 sm:ml-auto shadow-md shadow-sky-500/20 whitespace-nowrap shrink-0"
                >
                  {loading
                    ? 'Menyiapkan Soal...'
                    : attemptStatus === '1'
                    ? 'Lanjutkan Ujian'
                    : 'Mulai Ujian'}
                </button>
              </div>
            )}
          </form>

          {/* Soothing Exam Summary Sidebar */}
          <aside className="bg-white/85 backdrop-blur-xs rounded-2xl shadow-[0_10px_28px_-18px_rgba(20,184,166,0.2)] overflow-hidden border border-teal-200/80 flex flex-col cbt-fade-up cbt-stagger-2">
            <div className="relative overflow-hidden cbtx-panel-head border-b border-teal-200/70 px-5 py-4 flex items-center justify-between gap-2">
              <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-0 bottom-0 h-[1.5px] overflow-hidden bg-teal-200/40"
              >
                <div className="h-full w-1/3 bg-gradient-to-r from-transparent via-indigo-500/65 to-transparent cbtx-scan" />
              </div>
              <div className="relative flex items-center gap-2.5">
                <span className="w-8 h-8 rounded-xl bg-gradient-to-br from-teal-500 to-indigo-500 text-white flex items-center justify-center shadow-xs shrink-0 cbtx-icon-bob-3">
                  <Sparkles className="w-4 h-4" />
                </span>
                <h3 className="font-bold text-base font-display cbtx-panel-title">Ringkasan Tes</h3>
              </div>
            </div>

            <div className="p-5 space-y-4 flex-1 flex flex-col">
              <dl className="space-y-3 text-sm">
                <div className="cbtx-card bg-gradient-to-br from-sky-50/90 via-white to-cyan-50/70 border border-sky-200/80 hover:border-sky-300 rounded-xl p-3.5 flex items-center gap-3 shadow-xs">
                  <div aria-hidden="true" className="absolute inset-x-0 top-0 h-[2.5px] bg-gradient-to-r from-sky-400 to-cyan-400 cbtx-accent-strip" />
                  <div className="cbtx-card-icon w-9 h-9 rounded-lg bg-gradient-to-br from-sky-500 to-blue-500 text-white flex items-center justify-center shrink-0">
                    <span className="cbtx-icon-bob-1 inline-flex"><ClipboardList className="w-4 h-4" /></span>
                  </div>
                  <div className="min-w-0">
                    <dt className="text-xs font-semibold text-sky-700">Kode Ujian / Paket</dt>
                    <dd className="cbtx-hover-text font-bold text-slate-900 mt-0.5 truncate inline-block max-w-full">
                      {activeExam ? `${activeExam.XKodeUjian} — ${activeExam.XPaketSoal}` : '-'}
                    </dd>
                  </div>
                </div>

                <div className="cbtx-card bg-gradient-to-br from-indigo-50/90 via-white to-violet-50/70 border border-indigo-200/80 hover:border-indigo-300 rounded-xl p-3.5 flex items-center gap-3 shadow-xs">
                  <div aria-hidden="true" className="absolute inset-x-0 top-0 h-[2.5px] bg-gradient-to-r from-indigo-400 to-violet-400 cbtx-accent-strip" />
                  <div className="cbtx-card-icon w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-500 text-white flex items-center justify-center shrink-0">
                    <span className="cbtx-icon-bob-2 inline-flex"><Clock className="w-4 h-4" /></span>
                  </div>
                  <div className="min-w-0">
                    <dt className="text-xs font-semibold text-indigo-700">Jadwal &amp; Alokasi Waktu</dt>
                    <dd className="cbtx-hover-text font-mono font-bold text-slate-900 mt-0.5 tabular-nums inline-block">
                      {activeExam?.XLamaUjian || '-'}
                    </dd>
                    {activeExam && (
                      <div className="text-[11px] text-slate-600 mt-0.5 tabular-nums">
                        {formatDateIdPortal(activeExam.XTglUjian)} {toTimeShortPortal(activeExam.XJamUjian, '07:00')} &ndash;{' '}
                        {formatDateIdPortal(activeExam.XTglSelesai || activeExam.XTglUjian)} {toTimeShortPortal(activeExam.XBatasMasuk, '23:59')}
                      </div>
                    )}
                  </div>
                </div>

                <div className="cbtx-card bg-gradient-to-br from-cyan-50/90 via-white to-teal-50/70 border border-cyan-200/80 hover:border-cyan-300 rounded-xl p-3.5 flex items-center gap-3 shadow-xs">
                  <div aria-hidden="true" className="absolute inset-x-0 top-0 h-[2.5px] bg-gradient-to-r from-cyan-400 to-teal-400 cbtx-accent-strip" />
                  <div className="cbtx-card-icon w-9 h-9 rounded-lg bg-gradient-to-br from-cyan-500 to-teal-500 text-white flex items-center justify-center shrink-0">
                    <span className="cbtx-icon-bob-3 inline-flex"><ListChecks className="w-4 h-4" /></span>
                  </div>
                  <div className="min-w-0">
                    <dt className="text-xs font-semibold text-cyan-700">Jumlah Soal</dt>
                    <dd className="cbtx-hover-text font-bold text-slate-900 mt-0.5 tabular-nums inline-block">
                      {activeExam ? `${activeExam.XPilGanda} PG · ${activeExam.XEsai} Esai` : '-'}
                    </dd>
                  </div>
                </div>

                <div className={`cbtx-card bg-gradient-to-br border rounded-xl p-3.5 flex items-center gap-3 shadow-xs ${statusCardStyle.box}`}>
                  <div aria-hidden="true" className={`absolute inset-x-0 top-0 h-[2.5px] bg-gradient-to-r cbtx-accent-strip ${statusCardStyle.topStrip}`} />
                  <div className={`cbtx-card-icon w-9 h-9 rounded-lg bg-gradient-to-br flex items-center justify-center shrink-0 ${statusCardStyle.iconWrap}`}>
                    <span className="cbtx-icon-bob-1 inline-flex"><CheckCircle2 className="w-4 h-4" /></span>
                  </div>
                  <div className="min-w-0">
                    <dt className={`text-xs font-semibold ${statusCardStyle.label}`}>Status Peserta</dt>
                    <dd className={`cbtx-hover-text font-bold mt-0.5 inline-block ${statusCardStyle.value}`}>{statusCardStyle.text}</dd>
                  </div>
                </div>
              </dl>

              <div className="mt-auto bg-gradient-to-br from-sky-50/90 via-teal-50/75 to-indigo-50/75 border border-sky-200/75 text-sky-950 p-3.5 rounded-xl text-xs leading-relaxed">
                Pastikan nama, nomor ujian, dan mata pelajaran sudah benar sebelum menekan tombol mulai. Tetap tenang, fokus, dan selamat mengerjakan!
              </div>
            </div>
          </aside>
        </div>
      </div>
    );
  }

  // STAGE 3: DONE (tampilan selebrasi berwarna)
  if (stage === 'done') {
    return (
      <div className="max-w-xl mx-auto py-6 md:py-10">
        <div className="bg-white rounded-2xl shadow-md overflow-hidden border border-slate-100">
          <div
            className={`px-6 py-8 text-center text-white ${
              forcedExitReason
                ? 'bg-gradient-to-r from-rose-600 via-red-600 to-amber-500'
                : 'bg-gradient-to-r from-emerald-600 via-teal-600 to-sky-600'
            }`}
          >
            <div className="flex items-center justify-center gap-3 mb-4">
              {resolvedSchoolLogo && !logoFailed && (
                <div className="w-14 h-14 rounded-2xl bg-white p-1.5 border border-white/60 shadow-md flex items-center justify-center overflow-hidden">
                  <img
                    src={resolvedSchoolLogo}
                    alt={`Logo ${schoolName || school?.XSekolah || 'Sekolah'}`}
                    referrerPolicy="no-referrer"
                    onError={handleSchoolLogoError}
                    className="w-full h-full object-contain rounded-xl"
                  />
                </div>
              )}
              <div className="w-14 h-14 rounded-2xl bg-white/20 border border-white/30 flex items-center justify-center">
                {forcedExitReason ? <ShieldAlert className="w-8 h-8 text-white" /> : <Award className="w-8 h-8 text-white" />}
              </div>
            </div>
            <h2 className="font-extrabold text-2xl font-display">
              {forcedExitReason ? 'Ujian Dianggap Selesai' : 'Ujian Telah Selesai!'}
            </h2>
            <p className="text-xs md:text-sm text-white/90 mt-1.5">
              {activeExam?.XNamaMapel || 'Evaluasi Pembelajaran'}
              {(schoolName || school?.XSekolah) ? ` · ${schoolName || school?.XSekolah}` : ''}
            </p>
          </div>

          <div className="p-6 md:p-8 text-center space-y-6">
            {forcedExitReason && (
              <div className="bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium px-4 py-3.5 rounded-xl text-left leading-relaxed flex items-start gap-2.5">
                <ShieldAlert className="w-4 h-4 text-rose-600 shrink-0 mt-0.5" />
                <span>{forcedExitReason}</span>
              </div>
            )}

            <p className="text-sm text-slate-600 leading-relaxed">
              Terima kasih <strong className="text-slate-900">{student?.XNamaSiswa}</strong> ({student?.XNomerUjian}).
              Seluruh jawaban terakhir Anda untuk <strong className="text-slate-900">{activeExam?.XNamaMapel}</strong> telah tersimpan dengan aman.
            </p>

            {resultNilai && (
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div className="bg-emerald-50 border border-emerald-200/80 rounded-xl p-4">
                  <div className="text-xs font-medium text-emerald-700">Benar</div>
                  <div className="text-2xl font-extrabold text-emerald-700 tabular-nums mt-1">{resultNilai.XBenar}</div>
                </div>
                <div className="bg-rose-50 border border-rose-200/80 rounded-xl p-4">
                  <div className="text-xs font-medium text-rose-700">Salah</div>
                  <div className="text-2xl font-extrabold text-rose-700 tabular-nums mt-1">{resultNilai.XSalah}</div>
                </div>
                <div className="bg-indigo-50 border border-indigo-200/80 rounded-xl p-4">
                  <div className="text-xs font-medium text-indigo-700">Nilai PG</div>
                  <div className="text-2xl font-extrabold text-indigo-700 tabular-nums mt-1">{resultNilai.XNilai}</div>
                </div>
                <div className="bg-gradient-to-br from-sky-500 to-indigo-600 rounded-xl p-4 text-white shadow-xs">
                  <div className="text-xs font-medium text-sky-100">Total</div>
                  <div className="text-2xl font-extrabold tabular-nums mt-1">{resultNilai.XTotalNilai}</div>
                </div>
              </div>
            )}

            <p className="text-xs text-slate-500">
              Nilai soal esai (jika tersedia) akan dikoreksi oleh guru pengampu.
            </p>

            <div className="flex flex-wrap gap-3 pt-1">
              <button
                type="button"
                onClick={() => {
                  setStage('confirm');
                  setItems([]);
                  setAttemptStatus('9');
                  onDataChanged();
                }}
                className="flex-1 bg-gradient-to-r from-indigo-600 via-sky-600 to-teal-500 hover:from-indigo-700 hover:via-sky-700 hover:to-teal-600 text-white font-bold py-2.5 px-5 rounded-xl text-sm transition-all cursor-pointer shadow-sm whitespace-nowrap"
              >
                Kembali ke Konfirmasi
              </button>
              {onBackPortal && (
                <button
                  type="button"
                  onClick={onBackPortal}
                  className="px-5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold py-2.5 rounded-xl text-sm transition-colors cursor-pointer whitespace-nowrap"
                >
                  Panel CBT
                </button>
              )}
            </div>
          </div>
        </div>
      </div>
    );
  }

  // STAGE 2: ACTIVE EXAM (Hanya layar ujian yang ditampilkan, tanpa mode fullscreen browser)
  const examOverlay = (
    <div className="fixed inset-0 z-[120] min-h-[100dvh] bg-slate-100 overflow-y-auto overscroll-none select-none">
      <div className="max-w-7xl mx-auto p-2 sm:p-5 lg:p-8 space-y-3.5 sm:space-y-5">
        {/* Lock Mode Security Bar */}
        <div className="bg-gradient-to-r from-indigo-950 via-slate-900 to-teal-950 text-slate-100 rounded-2xl px-3.5 sm:px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs shadow-sm">
          <div className="flex items-center gap-2 min-w-0">
            <Lock className="w-3.5 h-3.5 text-amber-400 shrink-0" />
            <span className="font-semibold text-amber-300 whitespace-nowrap">Mode Ujian Terkunci</span>
            <span className="text-slate-300 hidden sm:inline truncate">
              &middot; Jangan membuka tab baru, pindah browser/aplikasi, atau split-screen HP.
            </span>
          </div>
        </div>

        {/* Vibrant Distraction-Free Exam Header */}
        <div className="bg-white rounded-2xl shadow-sm border border-indigo-100/80 px-3.5 py-3 sm:px-5 sm:py-3.5 flex flex-wrap items-center justify-between gap-3 sm:gap-4">
          <div className="flex items-center gap-3 min-w-0">
            <div className="w-10 h-10 rounded-xl bg-white p-1 border border-slate-200/90 shadow-xs flex items-center justify-center shrink-0 overflow-hidden">
              {resolvedSchoolLogo && !logoFailed ? (
                <img
                  src={resolvedSchoolLogo}
                  alt={`Logo ${schoolName || school?.XSekolah || 'Sekolah'}`}
                  referrerPolicy="no-referrer"
                  onError={handleSchoolLogoError}
                  className="w-full h-full object-contain rounded-lg"
                />
              ) : (
                <div className="w-full h-full rounded-lg bg-gradient-to-br from-indigo-600 to-sky-500 text-white flex items-center justify-center">
                  <BookOpenCheck className="w-5 h-5" />
                </div>
              )}
            </div>
            <div className="min-w-0">
              <div className="font-bold text-sm sm:text-base text-slate-900 font-display truncate">
                {activeExam?.XNamaMapel || 'Ujian Online'}
              </div>
              <div className="text-xs text-slate-500 mt-0.5 truncate">
                {student?.XNamaSiswa} <span className="mx-1 text-slate-300">&middot;</span> {student?.XNomerUjian}
                {resolvedClassName && (
                  <>
                    <span className="mx-1 text-slate-300">&middot;</span> {resolvedClassName}
                  </>
                )}
              </div>
            </div>
          </div>

          <div className="flex items-center gap-2 sm:gap-3 shrink-0 ml-auto">
            <div className="hidden md:flex flex-col items-end gap-1 w-32">
              <div className="text-[11px] font-semibold text-slate-600 tabular-nums">
                Progres {progressPct}%
              </div>
              <div className="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                <div
                  className="h-full bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500 transition-all duration-300"
                  style={{ width: `${progressPct}%` }}
                />
              </div>
            </div>

            <div className={`px-3 py-2 rounded-xl flex items-center gap-1.5 sm:gap-2 transition-colors ${getTimerBadgeClass(remainingSec)}`}>
              <Clock className="w-4 h-4 shrink-0" />
              <span className="font-mono font-bold text-xs sm:text-sm tracking-wider tabular-nums">
                {formatSeconds(remainingSec)}
              </span>
            </div>

            <button
              type="button"
              onClick={() => setShowGrid((s) => !s)}
              className="bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 text-indigo-800 text-xs font-bold px-3 sm:px-3.5 py-2 rounded-xl flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums"
            >
              <LayoutGrid className="w-4 h-4" /> Soal ({stats.answered}/{stats.total})
            </button>
          </div>
        </div>

        {/* Main exam body */}
        <div className="flex flex-col lg:flex-row gap-5 items-start">
          <div className="flex-1 w-full space-y-4">
            {/* Question Card */}
            <div className="bg-white rounded-2xl shadow-sm overflow-hidden border border-slate-200/70">
              <div className="h-1.5 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500" />
              <div className="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50/80 to-indigo-50/30 flex flex-wrap items-center justify-between gap-2.5">
                <div className="flex items-center gap-2 text-sm min-w-0">
                  <span className="inline-flex items-center justify-center bg-gradient-to-br from-indigo-600 to-sky-600 text-white font-bold text-xs px-3 py-1 rounded-lg tabular-nums shrink-0">
                    Soal No. {currentItem?.answer.Urut ?? currentIdx + 1}
                  </span>
                  <span className="text-slate-300" aria-hidden="true">&middot;</span>
                  <span className="text-xs font-semibold text-slate-600 whitespace-nowrap">
                    {currentItem?.answer.XJenisSoal === 2 ? 'Esai' : 'Pilihan Ganda'}
                  </span>
                  {currentItem?.answer.XRagu === '1' && (
                    <>
                      <span className="text-slate-300" aria-hidden="true">&middot;</span>
                      <span className="text-xs font-bold text-amber-700 whitespace-nowrap">Ragu-ragu</span>
                    </>
                  )}
                </div>

                <div
                  className="inline-flex items-center gap-0.5 border border-slate-200 rounded-xl p-1 bg-white shadow-2xs shrink-0"
                  role="group"
                  aria-label="Pengaturan ukuran huruf soal dan opsi"
                >
                  <button
                    type="button"
                    disabled={fontScale <= 0.75}
                    onClick={decreaseFontScale}
                    aria-label="Perkecil soal dan opsi"
                    title="Perkecil soal dan opsi"
                    className="w-8 h-8 flex items-center justify-center text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 rounded-lg transition-colors cursor-pointer disabled:opacity-35 disabled:cursor-not-allowed"
                  >
                    <Minus className="w-4 h-4" />
                  </button>
                  <button
                    type="button"
                    onClick={() => setFontScale(1)}
                    aria-label="Reset ukuran soal dan opsi ke 100%"
                    title="Klik untuk reset ke 100%"
                    className="min-w-[3.25rem] px-1.5 h-8 text-xs font-mono font-bold text-slate-800 hover:bg-slate-100 rounded-lg tabular-nums transition-colors cursor-pointer"
                  >
                    {fontPct}%
                  </button>
                  <button
                    type="button"
                    disabled={fontScale >= 3}
                    onClick={increaseFontScale}
                    aria-label="Perbesar soal dan opsi hingga 300%"
                    title="Perbesar soal dan opsi (maks. 300%)"
                    className="w-8 h-8 flex items-center justify-center text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 rounded-lg transition-colors cursor-pointer disabled:opacity-35 disabled:cursor-not-allowed"
                  >
                    <Plus className="w-4 h-4" />
                  </button>
                </div>
              </div>

              <div
                className="p-4 sm:p-6 md:p-7 overflow-x-auto break-words"
                style={{ fontSize: `${fontScale}rem` }}
              >
                {currentItem?.question ? (
                  <>
                    <div className="text-slate-900 leading-relaxed mb-6 whitespace-pre-wrap break-words [&_p]:text-[1em] [&_li]:text-[1em]">
                      <MathText text={currentItem.question.XTanya} />
                    </div>

                    {(currentItem.question.XGambarTanya ||
                      currentItem.question.XAudioTanya ||
                      currentItem.question.XVideoTanya) && (
                      <div className="mb-6 space-y-3 text-xs text-slate-600">
                        {currentItem.question.XGambarTanya && (
                          isPlayableMediaUrl(currentItem.question.XGambarTanya) && !mediaLoadFailed[`img-${currentItem.question.Urut}`] ? (
                            <img
                              src={resolveMediaAssetUrl(currentItem.question.XGambarTanya)}
                              alt="Gambar Soal"
                              referrerPolicy="no-referrer"
                              onError={() => setMediaLoadFailed((m) => ({ ...m, [`img-${currentItem.question?.Urut}`]: true }))}
                              className="max-h-72 rounded-xl border border-slate-200 object-contain"
                            />
                          ) : (
                            <div className="inline-flex items-center gap-1.5 bg-sky-50 border border-sky-200/80 text-sky-800 px-3 py-2 rounded-xl">
                              <ImageIcon className="w-3.5 h-3.5 text-sky-600" />
                              Lampiran Gambar: <span className="font-mono">{currentItem.question.XGambarTanya}</span>
                            </div>
                          )
                        )}
                        {currentItem.question.XAudioTanya && (
                          isPlayableMediaUrl(currentItem.question.XAudioTanya) && !mediaLoadFailed[`aud-${currentItem.question.Urut}`] ? (
                            <audio
                              controls
                              src={currentItem.question.XAudioTanya}
                              onError={() => setMediaLoadFailed((m) => ({ ...m, [`aud-${currentItem.question?.Urut}`]: true }))}
                              className="w-full max-w-md"
                            />
                          ) : (
                            <div className="inline-flex items-center gap-1.5 bg-emerald-50 border border-emerald-200/80 text-emerald-800 px-3 py-2 rounded-xl mr-2">
                              <Volume2 className="w-3.5 h-3.5 text-emerald-600" />
                              Lampiran Audio: <span className="font-mono">{currentItem.question.XAudioTanya}</span>
                            </div>
                          )
                        )}
                        {currentItem.question.XVideoTanya && (
                          isPlayableMediaUrl(currentItem.question.XVideoTanya) && !mediaLoadFailed[`vid-${currentItem.question.Urut}`] ? (
                            <video
                              controls
                              src={currentItem.question.XVideoTanya}
                              onError={() => setMediaLoadFailed((m) => ({ ...m, [`vid-${currentItem.question?.Urut}`]: true }))}
                              className="max-h-72 rounded-xl border border-slate-200"
                            />
                          ) : (
                            <div className="inline-flex items-center gap-1.5 bg-rose-50 border border-rose-200/80 text-rose-800 px-3 py-2 rounded-xl">
                              <Video className="w-3.5 h-3.5 text-rose-600" />
                              Lampiran Video: <span className="font-mono">{currentItem.question.XVideoTanya}</span>
                            </div>
                          )
                        )}
                      </div>
                    )}

                    {currentItem.answer.XJenisSoal === 1 ? (
                      <div className="space-y-2.5" style={{ fontSize: `${fontScale}rem` }}>
                        {currentItem.options.map((opt) => {
                          const selected = currentItem.answer.XJawaban === opt.letter;
                          return (
                            <button
                              key={opt.letter}
                              type="button"
                              onClick={() => handleSelectOption(opt.letter)}
                              className={`w-full text-left flex items-start gap-3.5 p-3.5 rounded-xl border transition-all duration-150 cursor-pointer ${
                                selected
                                  ? 'bg-gradient-to-r from-indigo-50 via-sky-50 to-indigo-50/70 border-indigo-500 ring-1 ring-indigo-300 text-slate-900 shadow-xs'
                                  : 'bg-white border-slate-200/90 hover:bg-sky-50/50 hover:border-sky-300 text-slate-800'
                              }`}
                            >
                              <span
                                className={`min-w-[2rem] min-h-[2rem] w-[1.85em] h-[1.85em] rounded-lg flex items-center justify-center font-bold text-[0.8em] shrink-0 transition-all duration-150 ${
                                  selected
                                    ? 'bg-gradient-to-br from-indigo-600 to-sky-500 text-white shadow-xs'
                                    : 'bg-slate-100 text-slate-600'
                                }`}
                              >
                                {opt.letter}
                              </span>
                              <span className="flex-1 min-w-0 flex flex-col gap-2 break-words">
                                {opt.text && (
                                  <span className="pt-0.5 leading-snug">
                                    <MathText text={opt.text} />
                                  </span>
                                )}
                                {opt.image &&
                                  (isPlayableMediaUrl(opt.image) &&
                                  !mediaLoadFailed[`opt-${currentItem.question?.Urut}-${opt.letter}`] ? (
                                    <img
                                      src={resolveMediaAssetUrl(opt.image)}
                                      alt={`Gambar Opsi ${opt.letter}`}
                                      referrerPolicy="no-referrer"
                                      onError={() =>
                                        setMediaLoadFailed((m) => ({
                                          ...m,
                                          [`opt-${currentItem.question?.Urut}-${opt.letter}`]: true,
                                        }))
                                      }
                                      className="max-h-48 max-w-full rounded-xl border border-slate-200 bg-white object-contain self-start"
                                    />
                                  ) : (
                                    <span className="inline-flex items-center gap-1.5 text-xs bg-sky-50 border border-sky-200/80 text-sky-800 px-2.5 py-1.5 rounded-lg self-start">
                                      <ImageIcon className="w-3.5 h-3.5 text-sky-600 shrink-0" />
                                      <span className="font-mono truncate max-w-xs">{opt.image}</span>
                                    </span>
                                  ))}
                              </span>
                            </button>
                          );
                        })}
                      </div>
                    ) : (
                      <div>
                        <label className="block text-xs font-semibold text-indigo-800 mb-2">
                          Ketik jawaban esai Anda di bawah ini
                        </label>
                        <textarea
                          rows={7}
                          value={currentItem.answer.XJawabanEsai || ''}
                          onChange={(e) => handleEssayChange(e.target.value)}
                          onBlur={handleEssayBlur}
                          placeholder="Tuliskan jawaban uraian Anda secara lengkap..."
                          style={{ fontSize: `${fontScale}rem` }}
                          className="w-full select-text bg-sky-50/40 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl p-4 text-slate-900 leading-relaxed outline-none transition-all"
                        />
                      </div>
                    )}
                  </>
                ) : (
                  <div className="text-slate-500 text-sm">Data soal tidak ditemukan.</div>
                )}
              </div>
            </div>

            {/* Colorful Bottom Exam Action Bar (Icon-only on mobile, full labels on sm+) */}
            <div className="flex items-center justify-between gap-2.5 sm:gap-3">
              <button
                type="button"
                onClick={() => setCurrentIdx((i) => Math.max(0, i - 1))}
                disabled={currentIdx === 0}
                aria-label="Sebelumnya"
                title="Sebelumnya"
                className="min-h-[44px] min-w-[48px] sm:min-w-0 bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white border border-blue-600 shadow-xs font-semibold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-blue-500"
              >
                <ChevronLeft className="w-5 h-5 sm:w-4 sm:h-4" />
                <span className="hidden sm:inline">Sebelumnya</span>
              </button>

              <label
                aria-label={currentItem?.answer.XRagu === '1' ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu'}
                title={currentItem?.answer.XRagu === '1' ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu'}
                className={`min-h-[44px] min-w-[48px] sm:min-w-0 cursor-pointer font-bold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl inline-flex items-center justify-center gap-2 select-none transition-all border shrink-0 ${
                  currentItem?.answer.XRagu === '1'
                    ? 'bg-gradient-to-r from-amber-500 to-orange-500 border-amber-600 text-white ring-2 ring-amber-300 shadow-xs'
                    : 'bg-amber-400 hover:bg-amber-500 border-amber-500 text-amber-950 shadow-xs'
                }`}
              >
                <input
                  type="checkbox"
                  checked={currentItem?.answer.XRagu === '1'}
                  onChange={handleToggleRagu}
                  className="sr-only sm:not-sr-only sm:w-4 sm:h-4 accent-amber-700"
                />
                <Flag className="w-5 h-5 sm:w-3.5 sm:h-3.5" />
                <span className="hidden sm:inline">Ragu-ragu</span>
              </label>

              {currentIdx < items.length - 1 ? (
                <button
                  type="button"
                  onClick={() => setCurrentIdx((i) => Math.min(items.length - 1, i + 1))}
                  aria-label="Berikutnya"
                  title="Berikutnya"
                  className="min-h-[44px] min-w-[48px] sm:min-w-0 bg-purple-600 hover:bg-purple-700 border border-purple-600 text-white font-bold text-xs md:text-sm px-3.5 sm:px-5 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer shadow-xs whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-purple-500"
                >
                  <span className="hidden sm:inline">Berikutnya</span>
                  <ChevronRight className="w-5 h-5 sm:w-4 sm:h-4" />
                </button>
              ) : (
                <button
                  type="button"
                  onClick={() => setConfirmFinishModal(true)}
                  aria-label="Selesai Ujian"
                  title="Selesai Ujian"
                  className="min-h-[44px] bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs md:text-sm px-4 sm:px-6 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer shadow-xs whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-emerald-500"
                >
                  <CheckCircle2 className="w-5 h-5 sm:w-4 sm:h-4" />
                  <span>
                    Selesai<span className="hidden sm:inline"> Ujian</span>
                  </span>
                </button>
              )}
            </div>
          </div>

          {/* Colorful Question Number Grid Panel */}
          {showGrid && (
            <aside className="w-full lg:w-68 shrink-0 bg-white rounded-2xl shadow-sm overflow-hidden border border-indigo-100/80">
              <div className="h-1.5 bg-gradient-to-r from-sky-500 via-indigo-500 to-violet-500" />
              <div className="p-5">
                <div className="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                  <h3 className="font-bold text-sm text-slate-900 font-display">Navigasi Soal</h3>
                  <button
                    type="button"
                    onClick={() => setShowGrid(false)}
                    className="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer"
                    aria-label="Tutup navigasi soal"
                  >
                    <X className="w-4 h-4" />
                  </button>
                </div>
                <div className="grid grid-cols-5 gap-2">
                  {items.map((it, idx) => {
                    const answered = it.answer.XJawaban !== '' || it.answer.XJawabanEsai.trim() !== '';
                    const isRagu = it.answer.XRagu === '1';
                    const isCurrent = idx === currentIdx;
                    let cls = 'bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-700';
                    if (isRagu) cls = 'bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-xs';
                    else if (answered) cls = 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs';

                    return (
                      <button
                        type="button"
                        key={it.answer.Urut}
                        onClick={() => setCurrentIdx(idx)}
                        className={`relative h-10 rounded-xl font-bold text-xs flex items-center justify-center transition-all cursor-pointer tabular-nums ${cls} ${
                          isCurrent ? 'ring-2 ring-indigo-500 ring-offset-2' : ''
                        }`}
                      >
                        {it.answer.Urut}
                        {it.answer.XJawaban && (
                          <span className="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-white text-teal-700 text-[9px] font-extrabold flex items-center justify-center shadow-xs border border-teal-200">
                            {it.answer.XJawaban}
                          </span>
                        )}
                      </button>
                    );
                  })}
                </div>
                <div className="mt-4 pt-3 border-t border-slate-100 text-xs space-y-2 text-slate-600 tabular-nums">
                  <div className="flex justify-between items-center">
                    <span>Sudah dijawab</span>
                    <strong className="text-emerald-700">{stats.answered}</strong>
                  </div>
                  <div className="flex justify-between items-center">
                    <span>Ragu-ragu</span>
                    <strong className="text-amber-700">{stats.ragu}</strong>
                  </div>
                  <div className="flex justify-between items-center">
                    <span>Belum dijawab</span>
                    <strong className="text-slate-700">{stats.total - stats.answered}</strong>
                  </div>
                </div>
                <button
                  type="button"
                  onClick={() => setConfirmFinishModal(true)}
                  className="mt-4 w-full bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs py-2.5 rounded-xl transition-all cursor-pointer shadow-xs"
                >
                  Selesai &amp; Kumpulkan
                </button>
              </div>
            </aside>
          )}
        </div>

        {/* Finish confirmation modal */}
        {confirmFinishModal && (
          <div className="fixed inset-0 bg-slate-900/50 backdrop-blur-[2px] flex items-center justify-center p-4 z-50">
            <div className="bg-white rounded-2xl shadow-xl max-w-md w-full overflow-hidden border border-slate-100">
              <div className="px-6 py-4 bg-gradient-to-r from-emerald-600 via-teal-600 to-sky-600 text-white font-bold text-base font-display flex items-center gap-2">
                <CheckCircle2 className="w-5 h-5 shrink-0" />
                Konfirmasi Mengakhiri Ujian
              </div>
              <div className="p-6 text-sm space-y-4 text-slate-600">
                <p>
                  Apakah Anda yakin ingin mengakhiri ujian{' '}
                  <strong className="text-slate-900">{activeExam?.XNamaMapel}</strong>?
                </p>
                <div className="grid grid-cols-2 gap-2.5 text-xs tabular-nums">
                  <div className="bg-sky-50 border border-sky-100 p-3 rounded-xl flex justify-between items-center">
                    <span className="text-sky-700">Total Soal</span>
                    <strong className="text-sky-900 text-sm">{stats.total}</strong>
                  </div>
                  <div className="bg-emerald-50 border border-emerald-100 p-3 rounded-xl flex justify-between items-center">
                    <span className="text-emerald-700">Dijawab</span>
                    <strong className="text-emerald-900 text-sm">{stats.answered}</strong>
                  </div>
                  <div className="bg-amber-50 border border-amber-100 p-3 rounded-xl flex justify-between items-center">
                    <span className="text-amber-700">Ragu-ragu</span>
                    <strong className="text-amber-900 text-sm">{stats.ragu}</strong>
                  </div>
                  <div className="bg-slate-50 border border-slate-200 p-3 rounded-xl flex justify-between items-center">
                    <span className="text-slate-600">Belum</span>
                    <strong className="text-slate-900 text-sm">{stats.total - stats.answered}</strong>
                  </div>
                </div>
                {stats.ragu > 0 && (
                  <div className="text-xs text-amber-900 bg-amber-50 border border-amber-200 p-3 rounded-xl font-medium">
                    Masih ada {stats.ragu} soal yang ditandai ragu-ragu.
                  </div>
                )}
              </div>
              <div className="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex justify-end gap-2.5">
                <button
                  type="button"
                  onClick={() => setConfirmFinishModal(false)}
                  className="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70 rounded-xl transition-colors cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="button"
                  onClick={handleFinishExam}
                  disabled={loading}
                  className="px-5 py-2 text-xs font-bold bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white rounded-xl transition-all cursor-pointer disabled:opacity-60 shadow-xs"
                >
                  {loading ? 'Menyimpan...' : 'Ya, Selesai'}
                </button>
              </div>
            </div>
          </div>
        )}

        {/* Mobile brief screen-off pause notification modal */}
        {mobilePauseState && (
          <div className="fixed inset-0 z-[150] bg-slate-900/95 backdrop-blur-xs flex items-center justify-center p-4">
            <div className="bg-white rounded-2xl shadow-2xl border border-amber-200 max-w-md w-full overflow-hidden">
              <div className="h-1.5 bg-gradient-to-r from-amber-400 via-orange-500 to-rose-500" />
              <div className="p-6 text-center space-y-4">
                <div className="w-14 h-14 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center mx-auto">
                  <ShieldAlert className="w-7 h-7" />
                </div>
                <div className="space-y-1.5">
                  <h3 className="font-bold text-lg text-slate-900 font-display">Layar Ujian Sempat Nonaktif</h3>
                  <p className="text-xs text-slate-600 leading-relaxed">
                    Layar HP sempat nonaktif selama{' '}
                    <strong className="text-slate-900">{formatBriefDurationLabel(mobilePauseState.durationSec)}</strong>.
                    Sisa kesempatan melanjutkan:{' '}
                    <strong className="text-amber-700">{mobilePauseState.remainingChances} kali</strong>.
                  </p>
                  <p className="text-[11px] text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2 leading-relaxed">
                    Membuka tab baru, berpindah browser/aplikasi, atau membiarkan layar mati lebih dari 120 detik akan menutup ujian secara otomatis.
                  </p>
                </div>
                <div className="flex flex-col sm:flex-row gap-2.5 pt-1">
                  <button
                    type="button"
                    onClick={() => {
                      if (resumeFromMobilePauseRef.current) {
                        resumeFromMobilePauseRef.current();
                      } else {
                        mobilePauseModalOpenRef.current = false;
                        setMobilePauseState(null);
                      }
                    }}
                    className="flex-1 bg-gradient-to-r from-indigo-600 to-sky-600 hover:from-indigo-700 hover:to-sky-700 text-white font-bold text-xs sm:text-sm px-5 py-2.5 rounded-xl flex items-center justify-center gap-2 cursor-pointer shadow-sm"
                  >
                    <Play className="w-4 h-4" />
                    Lanjutkan Ujian
                  </button>
                  <button
                    type="button"
                    onClick={() => {
                      setMobilePauseState(null);
                      setConfirmFinishModal(true);
                    }}
                    className="px-4 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 border border-slate-200 rounded-xl cursor-pointer"
                  >
                    Selesai Ujian
                  </button>
                </div>
              </div>
            </div>
          </div>
        )}

        {attempt && <span className="hidden">{attempt.Urut}</span>}
      </div>
    </div>
  );

  return typeof document !== 'undefined' ? createPortal(examOverlay, document.body) : examOverlay;
};
