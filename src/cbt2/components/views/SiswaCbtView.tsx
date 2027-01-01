import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { formatDateMMDDYYYY } from '../../../utils/dateFormat.ts';
import { createPortal } from 'react-dom';
import {
  Clock,
  CheckCircle,
  Flag,
  ArrowLeft,
  ArrowRight,
  KeyRound,
  Play,
  Minus,
  Plus,
  Lock,
  ShieldAlert,
  LogOut,
  BellRing,
  X,
  RefreshCw,
  BookOpen,
  BookOpenCheck,
  Calendar,
  CalendarCheck,
  Sparkles,
  Trophy,
  Award,
  LayoutGrid,
  ChevronLeft,
  ChevronRight,
  CheckCircle2,
  ClipboardList,
  ListChecks,
  UserCheck,
} from 'lucide-react';
import type { AuthSession, CbtBankSoal, CbtDurasiSiswa, CbtJadwal, Cbt2Database, JodohkanData } from '../../types/cbt2';
import { apiFetch, getCbt2Headers, getCbt2TabSessionId, resolveCbt2ApiUrl } from '../../lib/api';
import {
  formatShortDateId,
  getActiveStudentJadwal,
  getJadwalPhase,
  getTodayLocalIso,
} from '../../lib/jadwalSync';
import { MathRichContent } from '../CbtMathText';
import { MenjodohkanLineBoard } from '../MenjodohkanLineBoard';
import { resolveMediaAssetUrl } from '../../../utils/loginDefaults';

const EXAM_CHANNEL_NAME = 'cbt2_exam_channel';
const EXAM_TAB_LOCK_KEY = 'cbt2.activeExamLock';
const EXAM_GUARD_STATE_KEY = 'cbt2.guardV2';
const EXAM_LEGACY_FORCED_EXIT_KEY = 'cbt2.forcedExit';
const MOBILE_BRIEF_SLEEP_MAX_MS = 120000;
const MOBILE_BRIEF_SLEEP_MAX_COUNT = 3;

function formatBriefDurationLabel(sec: number): string {
  const s = Math.max(1, Math.floor(sec));
  if (s < 60) return `${s} detik`;
  const m = Math.floor(s / 60);
  const rem = s % 60;
  return rem > 0 ? `${m} menit ${rem} detik` : `${m} menit`;
}

function purgeLegacyCbt2SleepKeys(): void {
  try {
    const toRemove: string[] = [];
    for (let i = 0; i < window.localStorage.length; i++) {
      const k = window.localStorage.key(i);
      if (
        k &&
        (k.startsWith('cbt2.hpSleep.') ||
          k.startsWith('cbt2.mobileSleep.') ||
          k.startsWith(`${EXAM_LEGACY_FORCED_EXIT_KEY}.`))
      ) {
        toRemove.push(k);
      }
    }
    toRemove.forEach((k) => window.localStorage.removeItem(k));
  } catch {
    // ignore
  }
}

function isMobileDevice(): boolean {
  if (typeof window === 'undefined' || typeof navigator === 'undefined') return false;
  const ua = navigator.userAgent || '';
  if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua)) {
    return true;
  }
  if (/Macintosh/i.test(ua) && (navigator.maxTouchPoints || 0) > 1) {
    return true;
  }
  const coarsePointer =
    typeof window.matchMedia === 'function' &&
    (window.matchMedia('(any-pointer: coarse)').matches ||
      window.matchMedia('(pointer: coarse)').matches);
  const minDim = Math.min(window.innerWidth || 0, window.screen?.width || 9999);
  return coarsePointer && navigator.maxTouchPoints > 0 && minDim <= 1024;
}

function isSplitScreenViewport(): boolean {
  if (typeof window === 'undefined' || !isMobileDevice()) return false;
  const availW = window.screen?.availWidth || window.screen?.width || 0;
  const availH = window.screen?.availHeight || window.screen?.height || 0;
  if (availW <= 0 || availH <= 0) return false;

  const innerW = window.innerWidth;
  const innerH = window.innerHeight;
  const outerW = window.outerWidth || innerW;
  const outerH = window.outerHeight || innerH;

  // Horizontal split-screen or floating window: keyboard never reduces viewport width
  if (innerW < availW * 0.78 || outerW < availW * 0.78) {
    return true;
  }

  // Vertical split-screen: skip height check while typing on virtual keyboard
  const activeEl = document.activeElement as HTMLElement | null;
  const tag = activeEl?.tagName?.toUpperCase() || '';
  const isTypingInput =
    tag === 'INPUT' || tag === 'TEXTAREA' || Boolean(activeEl?.isContentEditable);

  if (!isTypingInput && (innerH < availH * 0.64 || outerH < availH * 0.68)) {
    return true;
  }
  return false;
}

function getGuardStateKey(siswaId: number, jadwalId: number): string {
  return `${EXAM_GUARD_STATE_KEY}.${siswaId}.${jadwalId}`;
}

function getStudentExamQuestionCount(
  db: Cbt2Database,
  jadwal: CbtJadwal,
  bank: CbtBankSoal | undefined,
  siswaId?: number,
  durasi?: CbtDurasiSiswa
): number {
  if (!bank) return 0;
  if (siswaId && !(durasi?.status === 2 && Number(jadwal.ulang) === 1)) {
    const assigned = db.cbt_soal_siswa.filter(
      (s) => s.id_siswa === siswaId && s.id_jadwal === jadwal.id_jadwal
    );
    if (assigned.length > 0) return assigned.length;
  }
  const pickCount = (avail: number, limit: number) =>
    limit > 0 ? Math.min(limit, avail) : avail;
  const bankCounts = db.cbt_soal_counts?.[bank.id_bank];
  if (bankCounts) {
    return (
      pickCount(Number(bankCounts[1] || 0), Number(bank.tampil_pg || 0)) +
      pickCount(Number(bankCounts[2] || 0), Number(bank.tampil_kompleks || 0)) +
      pickCount(Number(bankCounts[3] || 0), Number(bank.tampil_jodohkan || 0)) +
      pickCount(Number(bankCounts[4] || 0), Number(bank.tampil_isian || 0)) +
      pickCount(Number(bankCounts[5] || 0), Number(bank.tampil_esai || 0))
    );
  }
  const activeSoals = db.cbt_soal.filter(
    (s) => s.bank_id === bank.id_bank && Number(s.tampilkan ?? 1) === 1
  );
  return (
    pickCount(activeSoals.filter((s) => s.jenis === 1).length, Number(bank.tampil_pg || 0)) +
    pickCount(activeSoals.filter((s) => s.jenis === 2).length, Number(bank.tampil_kompleks || 0)) +
    pickCount(activeSoals.filter((s) => s.jenis === 3).length, Number(bank.tampil_jodohkan || 0)) +
    pickCount(activeSoals.filter((s) => s.jenis === 4).length, Number(bank.tampil_isian || 0)) +
    pickCount(activeSoals.filter((s) => s.jenis === 5).length, Number(bank.tampil_esai || 0))
  );
}

interface SiswaCbtViewProps {
  route: string;
  session: AuthSession;
  db: Cbt2Database;
  onRefresh: () => Promise<void>;
  isClassAccount?: boolean;
  accountLabel?: string;
  onLogout?: () => void;
  onBackDashboard?: () => void;
  onExamActiveChange?: (active: boolean) => void;
}

interface ExamQuestionItem {
  id_soal_siswa: string;
  id_soal: number;
  jenis_soal: 1 | 2 | 3 | 4 | 5;
  no_soal_alias: number;
  opsi_alias_a: string;
  opsi_alias_b: string;
  opsi_alias_c: string;
  opsi_alias_d: string;
  opsi_alias_e: string;
  jawaban_siswa: string;
  soal_end: number;
  soal_html: string;
  file?: string | null;
  opsi_a: string;
  opsi_b: string;
  opsi_c: string;
  opsi_d: string;
  opsi_e: string;
  file_a?: string | null;
  file_b?: string | null;
  file_c?: string | null;
  file_d?: string | null;
  file_e?: string | null;
  jodohkan_data: JodohkanData | null;
}

export const SiswaCbtView: React.FC<SiswaCbtViewProps> = ({
  route,
  session,
  db,
  onRefresh,
  isClassAccount = false,
  accountLabel,
  onLogout,
  onBackDashboard,
  onExamActiveChange,
}) => {
  const siswa = session.siswa;
  const [confirmJadwal, setConfirmJadwal] = useState<CbtJadwal | null>(null);
  const [tokenInput, setTokenInput] = useState('');
  const [confirmError, setConfirmError] = useState('');
  const [showLockNotifToast, setShowLockNotifToast] = useState(true);
  const [syncingJadwal, setSyncingJadwal] = useState(false);
  const [examTerminationNotice, setExamTerminationNotice] = useState('');
  const [examFinishNotice, setExamFinishNotice] = useState<{ title: string; detail: string; score?: string } | null>(null);
  const [examWarningNotice, setExamWarningNotice] = useState('');
  const [mobilePauseState, setMobilePauseState] = useState<{
    durationSec: number;
    remainingChances: number;
  } | null>(null);
  const [activeExam, setActiveExam] = useState<{
    jadwal: CbtJadwal;
    bank: CbtBankSoal;
    durasi: CbtDurasiSiswa;
    items: ExamQuestionItem[];
  } | null>(null);
  const [currentIdx, setCurrentIdx] = useState(0);
  const [remainingSeconds, setRemainingSeconds] = useState(0);
  const [elapsedSeconds, setElapsedSeconds] = useState(0);
  const [fontScale, setFontScale] = useState(1);
  const [showNavGrid, setShowNavGrid] = useState(false);
  const [showFinishConfirm, setShowFinishConfirm] = useState(false);

  const pageInstanceId = useMemo(
    () =>
      typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
        ? crypto.randomUUID()
        : `page-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
    []
  );
  const activeExamRef = useRef(activeExam);
  activeExamRef.current = activeExam;
  const onExamActiveChangeRef = useRef(onExamActiveChange);
  onExamActiveChangeRef.current = onExamActiveChange;
  const elapsedSecondsRef = useRef(elapsedSeconds);
  elapsedSecondsRef.current = elapsedSeconds;
  const totalDurationSecRef = useRef(0);
  const examEndMsRef = useRef(0);
  const examArmedAtRef = useRef(0);
  const finishingRef = useRef(false);
  const exitBeaconSentRef = useRef(false);
  const mobilePauseModalOpenRef = useRef(false);
  const resumeFromMobilePauseRef = useRef<(() => void) | null>(null);
  mobilePauseModalOpenRef.current = Boolean(mobilePauseState);

  useEffect(() => {
    onExamActiveChangeRef.current?.(Boolean(activeExam));
  }, [activeExam]);

  useEffect(() => {
    purgeLegacyCbt2SleepKeys();
    return () => {
      document.documentElement.classList.remove('cbt-exam-locked');
      document.body.classList.remove('cbt-exam-locked');
      onExamActiveChangeRef.current?.(false);
    };
  }, []);

  useEffect(() => {
    if (isClassAccount) {
      setShowLockNotifToast(true);
      setActiveExam(null);
      setConfirmJadwal(null);
    }
  }, [isClassAccount]);

  const formatTime = (sec: number) => {
    const s = Math.max(0, sec);
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    const r = s % 60;
    return [h, m, r].map((v) => String(v).padStart(2, '0')).join(':');
  };

  const handleFinishExam = useCallback(
    async (autoReason?: string) => {
      const currentExam = activeExamRef.current;
      if (finishingRef.current || !currentExam || !siswa) return;
      finishingRef.current = true;
      const jadwalId = currentExam.jadwal.id_jadwal;
      try {
        purgeLegacyCbt2SleepKeys();
        try {
          window.localStorage.removeItem(getGuardStateKey(siswa.id_siswa, jadwalId));
          window.localStorage.removeItem(EXAM_TAB_LOCK_KEY);
        } catch {
          // ignore storage error
        }
        setMobilePauseState(null);
        const res = await apiFetch<{
          durasi?: CbtDurasiSiswa;
          hasil_tampil?: number;
          nilai?: {
            pg_nilai?: string;
            kompleks_nilai?: string;
            jodohkan_nilai?: string;
            isian_nilai?: string;
            essai_nilai?: string;
          } | null;
        }>('/api/siswa/ujian/finish', {
          method: 'POST',
          body: JSON.stringify({
            id_siswa: siswa.id_siswa,
            id_jadwal: jadwalId,
            lama_ujian: formatTime(elapsedSecondsRef.current),
            reason: autoReason,
          }),
        });
        document.documentElement.classList.remove('cbt-exam-locked');
        document.body.classList.remove('cbt-exam-locked');
        setActiveExam(null);
        setExamWarningNotice('');
        if (autoReason) {
          setExamTerminationNotice(autoReason);
          setExamFinishNotice(null);
        } else {
          const showScore =
            Number(res?.hasil_tampil ?? currentExam.jadwal.hasil_tampil) === 1 && Boolean(res?.nilai);
          const totalScore =
            showScore && res?.nilai
              ? (
                  Number(res.nilai.pg_nilai || 0) +
                  Number(res.nilai.kompleks_nilai || 0) +
                  Number(res.nilai.jodohkan_nilai || 0) +
                  Number(res.nilai.isian_nilai || 0) +
                  Number(res.nilai.essai_nilai || 0)
                ).toFixed(2)
              : undefined;
          setExamTerminationNotice('');
          setExamFinishNotice({
            title: 'Ujian Berhasil Diselesaikan',
            detail: showScore
              ? `Jawaban Anda untuk ${currentExam.bank.bank_nama} telah dikumpulkan.`
              : `Jawaban Anda untuk ${currentExam.bank.bank_nama} telah dikumpulkan. Nilai disembunyikan oleh guru.`,
            score: totalScore,
          });
        }
        await onRefresh();
      } catch (err) {
        if (autoReason) {
          document.documentElement.classList.remove('cbt-exam-locked');
          document.body.classList.remove('cbt-exam-locked');
          setExamTerminationNotice(autoReason);
          setActiveExam(null);
        } else if (err instanceof Error) {
          setExamWarningNotice(err.message);
        }
      } finally {
        finishingRef.current = false;
      }
    },
    [onRefresh, siswa]
  );

  // Wall-clock timer (ends exam when total duration expires)
  useEffect(() => {
    if (!activeExam || !siswa) return;
    const timer = window.setInterval(() => {
      const rem = Math.max(0, Math.ceil((examEndMsRef.current - Date.now()) / 1000));
      const totalDur = totalDurationSecRef.current || activeExam.jadwal.durasi_ujian * 60;
      setRemainingSeconds(rem);
      setElapsedSeconds(Math.max(0, totalDur - rem));
      if (rem <= 0) {
        window.clearInterval(timer);
        void handleFinishExam();
      }
    }, 1000);
    return () => window.clearInterval(timer);
  }, [activeExam, handleFinishExam, siswa]);

  // Sync if server already auto-finished this attempt (e.g. another browser opened)
  useEffect(() => {
    if (!activeExam || !siswa || finishingRef.current) return;
    const dur = db.cbt_durasi_siswa.find(
      (d) => d.id_siswa === siswa.id_siswa && d.id_jadwal === activeExam.jadwal.id_jadwal
    );
    if (dur && dur.status === 2) {
      purgeLegacyCbt2SleepKeys();
      try {
        window.localStorage.removeItem(getGuardStateKey(siswa.id_siswa, activeExam.jadwal.id_jadwal));
        window.localStorage.removeItem(EXAM_TAB_LOCK_KEY);
      } catch {
        // ignore
      }
      setMobilePauseState(null);
      document.documentElement.classList.remove('cbt-exam-locked');
      document.body.classList.remove('cbt-exam-locked');
      setActiveExam(null);
      setExamWarningNotice('');
      setExamTerminationNotice(
        dur.auto_finish_reason ||
          'Ujian diakhiri secara otomatis karena terdeteksi berpindah ke browser atau tab baru.'
      );
    }
  }, [activeExam, db.cbt_durasi_siswa, siswa]);

  // Detect opening new tab / new browser window via BroadcastChannel & localStorage
  // ONLY active when jadwal.reset_login === 1 (Deteksi Pindah Tab / Split-Screen = ON)
  useEffect(() => {
    if (!activeExam || !siswa) return;
    if (Number(activeExam.jadwal.reset_login) !== 1) return;
    const jadwalId = activeExam.jadwal.id_jadwal;
    const tabId = getCbt2TabSessionId();
    try {
      window.localStorage.setItem(
        EXAM_TAB_LOCK_KEY,
        JSON.stringify({
          id_siswa: siswa.id_siswa,
          id_jadwal: jadwalId,
          pageInstanceId,
          tabId,
          ts: Date.now(),
        })
      );
    } catch {
      // ignore
    }

    let bc: BroadcastChannel | null = null;
    if (typeof BroadcastChannel !== 'undefined') {
      bc = new BroadcastChannel(EXAM_CHANNEL_NAME);
      bc.postMessage({
        type: 'EXAM_ACTIVE',
        id_siswa: siswa.id_siswa,
        id_jadwal: jadwalId,
        pageInstanceId,
        tabId,
      });
      bc.onmessage = (ev: MessageEvent<{ id_siswa?: number; pageInstanceId?: string; tabId?: string }>) => {
        const data = ev.data || {};
        if (data.id_siswa !== siswa.id_siswa) return;
        const otherPage = Boolean(data.pageInstanceId && data.pageInstanceId !== pageInstanceId);
        const otherTab = Boolean(data.tabId && data.tabId !== tabId);
        if (otherPage || otherTab) {
          void handleFinishExam(
            'Terdeteksi berpindah ke tab atau browser baru saat ujian berlangsung. Ujian dianggap selesai.'
          );
        }
      };
    }

    const onStorage = (e: StorageEvent) => {
      if (e.key !== EXAM_TAB_LOCK_KEY || !e.newValue) return;
      try {
        const parsed = JSON.parse(e.newValue) as { id_siswa?: number; pageInstanceId?: string; tabId?: string };
        if (parsed.id_siswa !== siswa.id_siswa) return;
        const otherPage = Boolean(parsed.pageInstanceId && parsed.pageInstanceId !== pageInstanceId);
        const otherTab = Boolean(parsed.tabId && parsed.tabId !== tabId);
        if (otherPage || otherTab) {
          void handleFinishExam(
            'Terdeteksi membuka tab atau browser baru saat ujian berlangsung. Ujian dianggap selesai.'
          );
        }
      } catch {
        // ignore
      }
    };
    window.addEventListener('storage', onStorage);

    return () => {
      window.removeEventListener('storage', onStorage);
      if (bc) bc.close();
      try {
        const cur = window.localStorage.getItem(EXAM_TAB_LOCK_KEY);
        if (cur && cur.includes(pageInstanceId)) {
          window.localStorage.removeItem(EXAM_TAB_LOCK_KEY);
        }
      } catch {
        // ignore
      }
    };
  }, [activeExam, handleFinishExam, pageInstanceId, siswa]);

  // Exam lock & HP Sleep 2 Menit guards — strictly controlled by jadwal checkboxes:
  // - reset_login === 1: Deteksi Pindah Tab / Split-Screen ON (locks screen, detects new tab, blur, desktop leave, split-screen, pagehide, shortcuts, back button)
  // - hp_sleep_2mnt === 1: Mode HP Sleep 2 Menit (maks. 3x) ON (mobile screen-off pauses with "Lanjutkan Ujian" up to 120s / 3x)
  // - If both are 0: completely free mode (no lock, no auto-finish, no pause).
  useEffect(() => {
    if (!activeExam || !siswa) return;
    const antiTabEnabled = Number(activeExam.jadwal.reset_login) === 1;
    const sleep2MntEnabled = Number(activeExam.jadwal.hp_sleep_2mnt) === 1;
    const jadwalId = activeExam.jadwal.id_jadwal;
    const guardStateKey = getGuardStateKey(siswa.id_siswa, jadwalId);
    const mobile = isMobileDevice();
    exitBeaconSentRef.current = false;
    setMobilePauseState(null);
    purgeLegacyCbt2SleepKeys();
    try {
      window.localStorage.removeItem(guardStateKey);
    } catch {
      // ignore
    }

    const prevOverflow = document.body.style.overflow;
    const prevOverscroll = document.documentElement.style.overscrollBehavior;
    document.body.style.overflow = 'hidden';
    document.documentElement.style.overscrollBehavior = 'none';
    document.documentElement.classList.add('cbt-exam-locked');
    document.body.classList.add('cbt-exam-locked');

    if (!antiTabEnabled && !sleep2MntEnabled) {
      return () => {
        document.body.style.overflow = prevOverflow;
        document.documentElement.style.overscrollBehavior = prevOverscroll;
        document.documentElement.classList.remove('cbt-exam-locked');
        document.body.classList.remove('cbt-exam-locked');
      };
    }

    if (antiTabEnabled) {
      try {
        window.history.pushState({ cbt2ExamLock: true }, '', window.location.href);
      } catch {
        // ignore
      }
    }

    let wakeLockSentinel: { release: () => Promise<void> } | null = null;
    const requestWakeLock = async () => {
      try {
        const nav = navigator as Navigator & {
          wakeLock?: { request: (type: 'screen') => Promise<{ release: () => Promise<void> }> };
        };
        if (nav.wakeLock && typeof nav.wakeLock.request === 'function' && !document.hidden) {
          wakeLockSentinel = await nav.wakeLock.request('screen');
        }
      } catch {
        // ignore if unsupported or blocked by battery saver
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

    let blurTimer: number | null = null;
    let hiddenDeadlineTimer: number | null = null;
    let hiddenStartedAt: number | null = null;
    let briefOffCount = 0;

    const clearBlurTimer = () => {
      if (blurTimer !== null) {
        window.clearTimeout(blurTimer);
        blurTimer = null;
      }
    };

    const clearHiddenDeadlineTimer = () => {
      if (hiddenDeadlineTimer !== null) {
        window.clearTimeout(hiddenDeadlineTimer);
        hiddenDeadlineTimer = null;
      }
    };

    const saveGuardState = (payload: { hiddenAt: number | null; count: number; forcedReason?: string }) => {
      try {
        window.localStorage.setItem(guardStateKey, JSON.stringify({ ...payload, ts: Date.now() }));
      } catch {
        // ignore
      }
    };

    const clearGuardState = () => {
      try {
        window.localStorage.removeItem(guardStateKey);
      } catch {
        // ignore
      }
    };

    const sendKeepaliveFinish = (reason: string) => {
      if (exitBeaconSentRef.current) return;
      exitBeaconSentRef.current = true;
      saveGuardState({ hiddenAt: hiddenStartedAt, count: briefOffCount, forcedReason: reason });
      try {
        void fetch(resolveCbt2ApiUrl('/api/siswa/ujian/finish'), {
          method: 'POST',
          headers: getCbt2Headers({ 'Content-Type': 'application/json' }),
          body: JSON.stringify({
            id_siswa: siswa.id_siswa,
            id_jadwal: jadwalId,
            lama_ujian: formatTime(elapsedSecondsRef.current),
            reason,
          }),
          keepalive: true,
        });
      } catch {
        // ignore
      }
    };

    const triggerForcedExit = (reason: string) => {
      if (!activeExamRef.current || finishingRef.current) return;
      clearBlurTimer();
      clearHiddenDeadlineTimer();
      setMobilePauseState(null);
      sendKeepaliveFinish(reason);
      void handleFinishExam(reason);
    };

    const isSleep2MntAllowed = () => {
      return Number(activeExamRef.current?.jadwal?.hp_sleep_2mnt) === 1;
    };

    const syncSleepState = (hiddenAtMs: number | null) => {
      if (!isSleep2MntAllowed()) return;
      try {
        void fetch(resolveCbt2ApiUrl('/api/siswa/ujian/sleep-state'), {
          method: 'POST',
          headers: getCbt2Headers({ 'Content-Type': 'application/json' }),
          body: JSON.stringify({
            id_siswa: siswa.id_siswa,
            id_jadwal: jadwalId,
            hidden_since_ms: hiddenAtMs,
          }),
          keepalive: true,
        });
      } catch {
        // ignore
      }
    };

    const handleMobileHiddenStart = () => {
      clearBlurTimer();
      if (hiddenStartedAt !== null) return;
      if (!isSleep2MntAllowed()) {
        if (antiTabEnabled) {
          triggerForcedExit(
            'Layar HP mati/nonaktif atau Anda terdeteksi keluar dari layar ujian. Mode HP Sleep 2 Menit nonaktif pada jadwal ini sehingga ujian dianggap selesai.'
          );
        }
        return;
      }
      briefOffCount += 1;
      if (briefOffCount > MOBILE_BRIEF_SLEEP_MAX_COUNT) {
        triggerForcedExit(
          'Terdeteksi keluar dari layar ujian berulang kali (membuka tab/browser baru atau layar mati melebihi batas 3 kali). Ujian dianggap selesai.'
        );
        return;
      }
      const now = Date.now();
      hiddenStartedAt = now;
      saveGuardState({ hiddenAt: now, count: briefOffCount });
      syncSleepState(now);
      mobilePauseModalOpenRef.current = true;
      setMobilePauseState({
        durationSec: 1,
        remainingChances: Math.max(0, MOBILE_BRIEF_SLEEP_MAX_COUNT - briefOffCount),
      });
      clearHiddenDeadlineTimer();
      hiddenDeadlineTimer = window.setTimeout(() => {
        hiddenDeadlineTimer = null;
        if (activeExamRef.current && !finishingRef.current && hiddenStartedAt !== null) {
          triggerForcedExit(
            'Layar ujian nonaktif terlalu lama (lebih dari 120 detik) atau terdeteksi berpindah tab/browser baru. Ujian dianggap selesai.'
          );
        }
      }, MOBILE_BRIEF_SLEEP_MAX_MS);
    };

    const evaluateGuardOnReturn = (fromResumeClick = false): boolean => {
      clearHiddenDeadlineTimer();
      if (!activeExamRef.current || finishingRef.current) return false;

      let saved: { hiddenAt?: number | null; count?: number; forcedReason?: string } | null = null;
      try {
        const raw = window.localStorage.getItem(guardStateKey);
        if (raw) saved = JSON.parse(raw) as { hiddenAt?: number | null; count?: number; forcedReason?: string };
      } catch {
        // ignore
      }

      if (saved) {
        if (saved.forcedReason) {
          clearGuardState();
          mobilePauseModalOpenRef.current = false;
          setMobilePauseState(null);
          void handleFinishExam(saved.forcedReason);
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
      syncSleepState(null);

      if (elapsedMs > MOBILE_BRIEF_SLEEP_MAX_MS) {
        triggerForcedExit(
          'Layar ujian nonaktif terlalu lama (lebih dari 120 detik) atau terdeteksi berpindah tab/browser baru. Ujian dianggap selesai.'
        );
        return true;
      }

      const rem = Math.max(0, Math.ceil((examEndMsRef.current - Date.now()) / 1000));
      const totalDur = totalDurationSecRef.current || activeExamRef.current.jadwal.durasi_ujian * 60;
      setRemainingSeconds(rem);
      setElapsedSeconds(Math.max(0, totalDur - rem));
      if (rem <= 0) {
        mobilePauseModalOpenRef.current = false;
        setMobilePauseState(null);
        void handleFinishExam('Waktu ujian telah habis.');
        return true;
      }

      if (!fromResumeClick) {
        mobilePauseModalOpenRef.current = true;
        setMobilePauseState({
          durationSec: Math.max(1, Math.floor(elapsedMs / 1000)),
          remainingChances: Math.max(0, MOBILE_BRIEF_SLEEP_MAX_COUNT - briefOffCount),
        });
      }
      return true;
    };

    resumeFromMobilePauseRef.current = () => {
      clearBlurTimer();
      clearHiddenDeadlineTimer();
      evaluateGuardOnReturn(true);
      if (!activeExamRef.current || finishingRef.current) return;
      const rem = Math.max(0, Math.ceil((examEndMsRef.current - Date.now()) / 1000));
      if (rem <= 0) {
        mobilePauseModalOpenRef.current = false;
        setMobilePauseState(null);
        void handleFinishExam('Waktu ujian telah habis.');
        return;
      }
      examArmedAtRef.current = Math.max(examArmedAtRef.current, Date.now() + 500);
      mobilePauseModalOpenRef.current = false;
      setMobilePauseState(null);
      void requestWakeLock();
    };

    const checkSplitScreen = () => {
      if (!antiTabEnabled) return;
      if (!activeExamRef.current || finishingRef.current) return;
      if (mobile && isSplitScreenViewport()) {
        triggerForcedExit(
          'Terdeteksi membuat layar HP menjadi 2 (split-screen) saat ujian berlangsung. Ujian dianggap selesai.'
        );
      }
    };

    const initialSplitTimer = antiTabEnabled ? window.setTimeout(checkSplitScreen, 250) : null;
    let resizeDebounce: number | null = null;
    const onResize = () => {
      if (!antiTabEnabled || !mobile) return;
      if (resizeDebounce !== null) window.clearTimeout(resizeDebounce);
      resizeDebounce = window.setTimeout(checkSplitScreen, 250);
    };
    if (antiTabEnabled) {
      window.addEventListener('resize', onResize);
      window.visualViewport?.addEventListener('resize', onResize);
    }

    const onVisibilityChange = () => {
      if (!activeExamRef.current || finishingRef.current) return;
      if (Date.now() < examArmedAtRef.current) return;
      if (!mobile) {
        if (antiTabEnabled && document.hidden) {
          triggerForcedExit(
            'Terdeteksi membuka tab baru, berpindah browser/aplikasi, atau keluar dari layar ujian. Ujian dianggap selesai.'
          );
        }
        return;
      }
      if (document.hidden) {
        if (sleep2MntEnabled || antiTabEnabled) {
          handleMobileHiddenStart();
        }
      } else if (sleep2MntEnabled) {
        evaluateGuardOnReturn();
      }
    };

    const onPageHide = (e: PageTransitionEvent) => {
      if (!activeExamRef.current || finishingRef.current) return;
      if (Date.now() < examArmedAtRef.current) return;
      if (mobile && e.persisted && isSleep2MntAllowed()) {
        handleMobileHiddenStart();
        return;
      }
      if (antiTabEnabled) {
        triggerForcedExit(
          'Terdeteksi meninggalkan halaman ujian, membuka tab baru, atau berpindah browser. Ujian dianggap selesai.'
        );
      }
    };

    const onBlur = () => {
      if (!activeExamRef.current || finishingRef.current) return;
      if (Date.now() < examArmedAtRef.current) return;
      if (hiddenStartedAt !== null || mobilePauseModalOpenRef.current || document.hidden) return;
      clearBlurTimer();
      if (!mobile) {
        blurTimer = window.setTimeout(() => {
          blurTimer = null;
          if (!activeExamRef.current || finishingRef.current) return;
          const tag = document.activeElement?.tagName?.toUpperCase() || '';
          if (tag === 'SELECT') return;
          if (!document.hasFocus() || document.hidden) {
            triggerForcedExit(
              'Terdeteksi membuka tab baru, berpindah browser/aplikasi, atau keluar dari layar ujian. Ujian dianggap selesai.'
            );
          }
        }, 400);
      } else {
        // Mobile: if page stays visible without focus (tab switcher preview / floating browser / overlay), finish immediately.
        // Screen lock fires document.hidden during lock transition which cancels this timer and opens the brief-sleep pause modal instead.
        blurTimer = window.setTimeout(() => {
          blurTimer = null;
          if (!activeExamRef.current || finishingRef.current) return;
          if (hiddenStartedAt !== null || mobilePauseModalOpenRef.current || document.hidden) return;
          const tag = document.activeElement?.tagName?.toUpperCase() || '';
          if (tag === 'SELECT') return;
          if (document.visibilityState === 'visible' && !document.hasFocus()) {
            triggerForcedExit(
              'Terdeteksi membuka tab baru atau berpindah browser/aplikasi saat ujian berlangsung. Ujian dianggap selesai.'
            );
          }
        }, 900);
      }
    };

    const onFocus = () => {
      clearBlurTimer();
      if (evaluateGuardOnReturn()) return;
      if (activeExamRef.current && !document.hidden) {
        void requestWakeLock();
      }
    };

    const onBeforeUnload = (e: BeforeUnloadEvent) => {
      if (!activeExamRef.current || finishingRef.current) return;
      e.preventDefault();
      e.returnValue = 'Keluar dari halaman ujian akan menganggap ujian selesai.';
    };

    const onPopState = () => {
      if (!activeExamRef.current || finishingRef.current) return;
      try {
        window.history.pushState({ cbt2ExamLock: true }, '', window.location.href);
      } catch {
        // ignore
      }
      setExamWarningNotice(
        'Layar ujian terkunci. Kirimkan jawaban terlebih dahulu melalui tombol Selesai Ujian untuk kembali normal.'
      );
    };

    const onKeyDown = (e: KeyboardEvent) => {
      if (!activeExamRef.current || finishingRef.current) return;
      const target = e.target as HTMLElement | null;
      const tag = target?.tagName?.toUpperCase() || '';
      const isEditable = tag === 'INPUT' || tag === 'TEXTAREA' || Boolean(target?.isContentEditable);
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
        (!isEditable && (e.ctrlKey || e.metaKey) && ['c', 'v', 'x', 'a'].includes(key))
      ) {
        e.preventDefault();
        e.stopPropagation();
      }
    };

    const onContextMenu = (e: MouseEvent) => {
      if (!activeExamRef.current || finishingRef.current) return;
      const target = e.target as HTMLElement | null;
      const tag = target?.tagName?.toUpperCase() || '';
      if (tag === 'INPUT' || tag === 'TEXTAREA' || target?.isContentEditable) return;
      e.preventDefault();
    };

    document.addEventListener('visibilitychange', onVisibilityChange);
    window.addEventListener('pagehide', onPageHide);
    window.addEventListener('pageshow', onFocus);
    window.addEventListener('focus', onFocus);
    if (antiTabEnabled) {
      window.addEventListener('beforeunload', onBeforeUnload);
      window.addEventListener('popstate', onPopState);
      window.addEventListener('keydown', onKeyDown, true);
      document.addEventListener('contextmenu', onContextMenu);
      window.addEventListener('blur', onBlur);
    }

    return () => {
      resumeFromMobilePauseRef.current = null;
      mobilePauseModalOpenRef.current = false;
      if (initialSplitTimer !== null) window.clearTimeout(initialSplitTimer);
      if (resizeDebounce !== null) window.clearTimeout(resizeDebounce);
      clearBlurTimer();
      clearHiddenDeadlineTimer();
      clearGuardState();
      releaseWakeLock();
      document.body.style.overflow = prevOverflow;
      document.documentElement.style.overscrollBehavior = prevOverscroll;
      document.documentElement.classList.remove('cbt-exam-locked');
      document.body.classList.remove('cbt-exam-locked');
      document.removeEventListener('visibilitychange', onVisibilityChange);
      window.removeEventListener('pagehide', onPageHide);
      window.removeEventListener('pageshow', onFocus);
      window.removeEventListener('focus', onFocus);
      if (antiTabEnabled) {
        window.removeEventListener('beforeunload', onBeforeUnload);
        window.removeEventListener('popstate', onPopState);
        window.removeEventListener('keydown', onKeyDown, true);
        document.removeEventListener('contextmenu', onContextMenu);
        window.removeEventListener('blur', onBlur);
        window.removeEventListener('resize', onResize);
        window.visualViewport?.removeEventListener('resize', onResize);
      }
    };
  }, [activeExam, handleFinishExam, siswa]);

  const handleStartExam = async () => {
    if (isClassAccount || !confirmJadwal || !siswa) return;
    setConfirmError('');
    setExamTerminationNotice('');
    setExamFinishNotice(null);
    setExamWarningNotice('');
    purgeLegacyCbt2SleepKeys();
    try {
      const res = await apiFetch<{
        durasi: CbtDurasiSiswa;
        jadwal: CbtJadwal;
        bank: CbtBankSoal;
        items: ExamQuestionItem[];
      }>('/api/siswa/ujian/start', {
        method: 'POST',
        body: JSON.stringify({
          id_siswa: siswa.id_siswa,
          id_jadwal: confirmJadwal.id_jadwal,
          token: tokenInput.trim(),
        }),
      });
      const totalSec = res.jadwal.durasi_ujian * 60;
      const hmsParts = String(res.durasi?.lama_ujian || '00:00:00')
        .split(':')
        .map((p) => Number(p) || 0);
      const alreadyElapsedSec =
        hmsParts.length === 3
          ? Math.min(totalSec - 1, Math.max(0, hmsParts[0] * 3600 + hmsParts[1] * 60 + hmsParts[2]))
          : 0;
      const remSec = Math.max(1, totalSec - alreadyElapsedSec);
      totalDurationSecRef.current = totalSec;
      examEndMsRef.current = Date.now() + remSec * 1000;
      examArmedAtRef.current = Date.now() + 900;
      setActiveExam(res);
      setCurrentIdx(0);
      setShowNavGrid(false);
      setShowFinishConfirm(false);
      setRemainingSeconds(remSec);
      setElapsedSeconds(alreadyElapsedSec);
      setConfirmJadwal(null);
      setTokenInput('');
      await onRefresh();
    } catch (err) {
      setConfirmError(err instanceof Error ? err.message : 'Gagal memulai ujian.');
      await onRefresh();
    }
  };

  const handleSaveAnswer = async (
    item: ExamQuestionItem,
    answer: string,
    ragu?: number,
    jawabanAlias?: string
  ) => {
    if (!activeExam || !siswa) return;
    const updated = activeExam.items.map((it) =>
      it.id_soal_siswa === item.id_soal_siswa
        ? { ...it, jawaban_siswa: answer, soal_end: ragu !== undefined ? ragu : it.soal_end }
        : it
    );
    setActiveExam({ ...activeExam, items: updated });
    try {
      await apiFetch('/api/siswa/ujian/answer', {
        method: 'POST',
        body: JSON.stringify({
          id_soal_siswa: item.id_soal_siswa,
          jawaban_siswa: answer,
          ...(jawabanAlias !== undefined ? { jawaban_alias: jawabanAlias } : {}),
          soal_end: ragu !== undefined ? ragu : item.soal_end,
          lama_ujian: formatTime(elapsedSeconds),
          id_siswa: siswa.id_siswa,
          id_jadwal: activeExam.jadwal.id_jadwal,
        }),
      });
    } catch (err) {
      const message = err instanceof Error ? err.message : 'Sesi ujian telah berakhir.';
      setActiveExam(null);
      setExamWarningNotice('');
      setExamTerminationNotice(message);
      await onRefresh();
    }
  };

  // --- LOCKED: CLASS ACCOUNT CANNOT START OR CONTINUE EXAMS ---
  if (isClassAccount) {
    return (
      <div className="max-w-4xl mx-auto py-2 space-y-3 relative">
        {showLockNotifToast && (
          <div
            role="alert"
            aria-live="assertive"
            className="fixed top-4 right-4 z-[130] max-w-sm w-[calc(100vw-2rem)] bg-white rounded-xl shadow-xl border border-rose-300 overflow-hidden cbt-fade-up"
          >
            <div className="h-1 bg-gradient-to-r from-rose-500 via-amber-500 to-orange-500" />
            <div className="p-3.5 flex items-start gap-3">
              <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-rose-500 to-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                <Lock className="w-4 h-4" />
              </div>
              <div className="min-w-0 flex-1">
                <div className="font-bold text-sm text-slate-900 font-display flex items-center gap-1.5">
                  <BellRing className="w-3.5 h-3.5 text-rose-600 shrink-0" />
                  <span>Ujian Dikunci — Akun Kelas</span>
                </div>
                <p className="text-xs text-slate-600 mt-1 leading-relaxed">
                  Tidak bisa melanjutkan ujian dengan akun kelas. Anda harus keluar dan login kembali menggunakan{' '}
                  <strong className="text-slate-900">Akun Siswa</strong>.
                </p>
              </div>
              <button
                type="button"
                onClick={() => setShowLockNotifToast(false)}
                className="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer shrink-0"
                aria-label="Tutup notifikasi kunci"
              >
                <X className="w-4 h-4" />
              </button>
            </div>
          </div>
        )}

        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-rose-600 via-amber-500 to-indigo-600 cbt-animated-gradient text-white shadow-md px-4 py-3.5 cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-12 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-14 left-1/3 w-48 h-48 rounded-full bg-amber-300/20 blur-2xl cbt-float-orb-reverse"
          />
          <div className="relative flex flex-col sm:flex-row sm:items-center gap-3">
            <div className="w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm border border-white/40 shadow-sm flex items-center justify-center shrink-0">
              <Lock className="w-6 h-6 text-white" />
            </div>
            <div className="min-w-0">
              <div className="text-[11px] font-semibold text-amber-100">
                Ujian CBT Versi 2 · Proteksi Akses Peserta
              </div>
              <h2 className="font-display font-extrabold text-lg sm:text-xl leading-tight text-white mt-0.5">
                Ujian Dikunci — Harus Menggunakan Akun Siswa
              </h2>
              <p className="text-xs text-white/90 mt-0.5">
                Akun kelas tidak dapat digunakan untuk memulai atau melanjutkan ujian CBT.
              </p>
            </div>
          </div>
        </section>

        <div className="bg-white rounded-xl shadow-sm border border-rose-200/80 overflow-hidden cbt-fade-up cbt-stagger-1">
          <div className="h-1 bg-gradient-to-r from-rose-500 via-amber-500 to-sky-500" />
          <div className="px-4 py-3.5 space-y-4">
            <div className="bg-gradient-to-r from-rose-50 via-amber-50 to-orange-50 border border-amber-200/90 rounded-xl p-4 md:p-3.5 flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                <ShieldAlert className="w-5 h-5" />
              </div>
              <div className="space-y-1 text-sm">
                <div className="font-bold text-rose-950 font-display">
                  Tidak Bisa Melanjutkan Ujian dengan Akun Kelas
                </div>
                <p className="text-xs md:text-sm text-slate-700 leading-relaxed">
                  Saat ini Anda login menggunakan akun kelas{' '}
                  <strong className="text-slate-900">({accountLabel || 'Akun Kelas'})</strong>.
                  Akses pengerjaan ujian dikunci agar identitas dan nilai tercatat atas nama masing-masing peserta. Anda harus keluar dan login kembali menggunakan{' '}
                  <strong className="text-indigo-700">Akun Siswa</strong>.
                </p>
              </div>
            </div>

            <div className="grid sm:grid-cols-3 gap-3">
              <div className="bg-rose-50/70 border border-rose-100 rounded-xl p-4 space-y-1.5">
                <div className="w-7 h-7 rounded-lg bg-gradient-to-br from-rose-500 to-orange-500 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">
                  1
                </div>
                <div className="font-bold text-sm text-rose-950">Keluar dari Akun Kelas</div>
                <p className="text-xs text-slate-600 leading-relaxed">
                  Klik tombol <strong>Keluar &amp; Login Akun Siswa</strong> di bawah ini untuk keluar dari sesi akun kelas.
                </p>
              </div>

              <div className="bg-sky-50/70 border border-sky-100 rounded-xl p-4 space-y-1.5">
                <div className="w-7 h-7 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-500 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">
                  2
                </div>
                <div className="font-bold text-sm text-sky-950">Login dengan Akun Siswa</div>
                <p className="text-xs text-slate-600 leading-relaxed">
                  Pada Portal Peserta Didik, pilih kelas lalu pilih <strong>nama siswa Anda</strong> masing-masing.
                </p>
              </div>

              <div className="bg-emerald-50/70 border border-emerald-100 rounded-xl p-4 space-y-1.5">
                <div className="w-7 h-7 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">
                  3
                </div>
                <div className="font-bold text-sm text-emerald-950">Buka Ujian CBT 2</div>
                <p className="text-xs text-slate-600 leading-relaxed">
                  Masuk ke menu <strong>Ujian CBT 2</strong>, masukkan token ujian dari pengawas, lalu lanjutkan mengerjakan soal.
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-100">
              {onLogout && (
                <button
                  type="button"
                  onClick={onLogout}
                  className="bg-gradient-to-r from-rose-600 via-amber-600 to-orange-500 hover:from-rose-700 hover:via-amber-700 hover:to-orange-600 text-white font-bold text-sm px-6 py-2.5 rounded-xl flex items-center gap-2 transition-all cursor-pointer shadow-sm whitespace-nowrap shrink-0"
                >
                  <LogOut className="w-4 h-4" /> Keluar &amp; Login Akun Siswa
                </button>
              )}
              {onBackDashboard && (
                <button
                  type="button"
                  onClick={onBackDashboard}
                  className="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm px-5 py-2.5 rounded-xl flex items-center gap-2 transition-colors cursor-pointer whitespace-nowrap shrink-0"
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

  // --- NILAI SISWA ---
  if (route === 'siswa/nilai' && siswa) {
    const validJadwalIds = new Set(db.cbt_jadwal.map((j) => j.id_jadwal));
    const myNilai = db.cbt_nilai.filter(
      (n) => n.id_siswa === siswa.id_siswa && validJadwalIds.has(n.id_jadwal)
    );
    const myLogs = db.log_materi.filter((l) => l.id_siswa === siswa.id_siswa && l.nilai);
    const visibleTotals = myNilai
      .map((n) => {
        const j = db.cbt_jadwal.find((x) => x.id_jadwal === n.id_jadwal);
        if (Number(j?.hasil_tampil) !== 1) return null;
        return (
          Number(n.pg_nilai) +
          Number(n.kompleks_nilai) +
          Number(n.jodohkan_nilai) +
          Number(n.isian_nilai) +
          Number(n.essai_nilai)
        );
      })
      .filter((v): v is number => v !== null);
    const avgCbt = visibleTotals.length
      ? (visibleTotals.reduce((a, b) => a + b, 0) / visibleTotals.length).toFixed(1)
      : '-';
    const maxCbt = visibleTotals.length ? Math.max(...visibleTotals).toFixed(1) : '-';

    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div className="relative flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <Trophy className="w-5 h-5 text-amber-100" />
              </div>
              <div>
                <div className="text-[11px] font-semibold text-amber-100">Portal Siswa · Capaian Belajar</div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Nilai &amp; Hasil Ujian Saya</h2>
                <p className="text-xs text-orange-50/90 mt-0.5">
                  Rangkuman nilai ujian CBT 2 dan evaluasi tugas harian {siswa.nama}.
                </p>
              </div>
            </div>
            <div className="grid grid-cols-3 gap-2 shrink-0">
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">
                <div className="text-base font-extrabold tabular-nums">{avgCbt}</div>
                <div className="text-[10px] text-amber-100">Rata CBT</div>
              </div>
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">
                <div className="text-base font-extrabold tabular-nums">{maxCbt}</div>
                <div className="text-[10px] text-amber-100">Tertinggi</div>
              </div>
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[72px]">
                <div className="text-base font-extrabold tabular-nums">{myLogs.length}</div>
                <div className="text-[10px] text-amber-100">Tugas</div>
              </div>
            </div>
          </div>
        </section>

        <section className="bg-white border border-amber-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500" />
          <div className="p-3 sm:p-3.5 space-y-2.5">
            <div className="flex items-center justify-between">
              <h3 className="font-display text-sm font-bold text-slate-900 flex items-center gap-1.5">
                <Award className="w-4 h-4 text-amber-600" />
                <span>Nilai Ujian CBT Saya</span>
              </h3>
              <span className="text-[11px] font-medium text-slate-500 tabular-nums">{myNilai.length} ujian</span>
            </div>
            <div className="overflow-x-auto">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-slate-200 text-slate-500 text-left">
                    <th className="py-2 pr-3 font-semibold">Mata Pelajaran / Ujian</th>
                    <th className="py-2 pr-3 font-semibold text-right">PG</th>
                    <th className="py-2 pr-3 font-semibold text-right">Kompleks</th>
                    <th className="py-2 pr-3 font-semibold text-right">Jodohkan</th>
                    <th className="py-2 pr-3 font-semibold text-right">Isian</th>
                    <th className="py-2 pr-3 font-semibold text-right">Esai</th>
                    <th className="py-2 font-semibold text-right">Total Nilai</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {myNilai.length === 0 ? (
                    <tr>
                      <td colSpan={7} className="py-6 text-center text-xs text-slate-500">
                        Belum ada hasil ujian yang dipublikasikan.
                      </td>
                    </tr>
                  ) : (
                    myNilai.map((n) => {
                      const j = db.cbt_jadwal.find((x) => x.id_jadwal === n.id_jadwal);
                      const bk = db.cbt_bank_soal.find((b) => b.id_bank === j?.id_bank);
                      const mp = db.master_mapel.find((m) => m.id_mapel === bk?.bank_mapel_id);
                      const total =
                        Number(n.pg_nilai) +
                        Number(n.kompleks_nilai) +
                        Number(n.jodohkan_nilai) +
                        Number(n.isian_nilai) +
                        Number(n.essai_nilai);
                      const showScore = Number(j?.hasil_tampil) === 1;
                      return (
                        <tr key={n.id_nilai} className="hover:bg-amber-50/30 transition-colors">
                          <td className="py-2 pr-3 font-semibold text-slate-900">
                            {mp?.nama_mapel} <span className="font-mono text-slate-500">({bk?.bank_kode})</span>
                          </td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{showScore ? n.pg_nilai : '—'}</td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{showScore ? n.kompleks_nilai : '—'}</td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{showScore ? n.jodohkan_nilai : '—'}</td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{showScore ? n.isian_nilai : '—'}</td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{showScore ? n.essai_nilai : '—'}</td>
                          <td className="py-2 text-right font-mono font-bold text-orange-700 tabular-nums">
                            {showScore ? total.toFixed(2) : 'Disembunyikan'}
                          </td>
                        </tr>
                      );
                    })
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <section className="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-teal-500 via-emerald-500 to-cyan-500" />
          <div className="p-3 sm:p-3.5 space-y-2.5">
            <h3 className="font-display text-sm font-bold text-slate-900">Nilai Tugas Harian E-Learning</h3>
            <div className="overflow-x-auto">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-slate-200 text-slate-500 text-left">
                    <th className="py-2 pr-3 font-semibold">Aktivitas</th>
                    <th className="py-2 pr-3 font-semibold">Catatan Guru</th>
                    <th className="py-2 font-semibold text-right">Nilai</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {myLogs.length === 0 ? (
                    <tr>
                      <td colSpan={3} className="py-5 text-center text-xs text-slate-500">
                        Belum ada nilai tugas harian yang tercatat.
                      </td>
                    </tr>
                  ) : (
                    myLogs.map((l) => (
                      <tr key={l.id_log} className="hover:bg-teal-50/30 transition-colors">
                        <td className="py-2 pr-3 font-semibold text-slate-900">{l.log_desc}</td>
                        <td className="py-2 pr-3 text-slate-600">{l.catatan || '-'}</td>
                        <td className="py-2 text-right font-mono font-bold text-emerald-700 tabular-nums">{l.nilai}</td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </section>
      </div>
    );
  }

  // --- ACTIVE EXAM PLAYER ---
  if (activeExam) {
    const item = activeExam.items[currentIdx];
    const totalQ = activeExam.items.length;
    const answeredCount = activeExam.items.filter((it) => {
      const val = String(it.jawaban_siswa || '').trim();
      return val !== '' && val !== '[]' && val !== '{}';
    }).length;
    const raguCount = activeExam.items.filter((it) => it.soal_end === 1).length;
    const progressPct = totalQ > 0 ? Math.round((answeredCount / totalQ) * 100) : 0;
    const activeMapel = db.master_mapel.find((m) => m.id_mapel === activeExam.bank.bank_mapel_id);
    const activeJenisLabel =
      item.jenis_soal === 1
        ? 'Pilihan Ganda'
        : item.jenis_soal === 2
          ? 'PG Kompleks'
          : item.jenis_soal === 3
            ? 'Menjodohkan'
            : item.jenis_soal === 4
              ? 'Isian Singkat'
              : 'Uraian / Esai';
    const fontPct = Math.round(fontScale * 100);
    const timerBadgeClass =
      remainingSeconds <= 300
        ? 'bg-rose-50 border border-rose-200 text-rose-700'
        : remainingSeconds <= 900
          ? 'bg-amber-50 border border-amber-200 text-amber-800'
          : 'bg-sky-50 border border-sky-200 text-sky-800';

    const antiTabOn = Number(activeExam.jadwal.reset_login) === 1;
    const sleep2MntOn = Number(activeExam.jadwal.hp_sleep_2mnt) === 1;
    const acakOpsiOn = Number(activeExam.jadwal.acak_opsi) === 1;
    const aliasOrderRank = (letter: string) => {
      const idx = ['A', 'B', 'C', 'D', 'E'].indexOf(String(letter || '').toUpperCase());
      return idx >= 0 ? idx : 99;
    };

    const rawOptions = [
      { key: 'A', alias: item.opsi_alias_a || 'A', text: item.opsi_a, image: resolveMediaAssetUrl(item.file_a) },
      { key: 'B', alias: item.opsi_alias_b || 'B', text: item.opsi_b, image: resolveMediaAssetUrl(item.file_b) },
      { key: 'C', alias: item.opsi_alias_c || 'C', text: item.opsi_c, image: resolveMediaAssetUrl(item.file_c) },
      { key: 'D', alias: item.opsi_alias_d || 'D', text: item.opsi_d, image: resolveMediaAssetUrl(item.file_d) },
      { key: 'E', alias: item.opsi_alias_e || 'E', text: item.opsi_e, image: resolveMediaAssetUrl(item.file_e) },
    ].filter((o) => (o.text && o.text.trim() !== '') || (o.image && o.image.trim() !== ''));

    const optionOrder =
      acakOpsiOn && (item.jenis_soal === 1 || item.jenis_soal === 2)
        ? [...rawOptions].sort((a, b) => aliasOrderRank(a.alias) - aliasOrderRank(b.alias))
        : rawOptions;

    const examOverlay = (
      <div className={`fixed inset-0 z-[120] min-h-[100dvh] bg-white overflow-y-auto overscroll-none ${antiTabOn ? 'select-none' : ''}`}>
        <div className="max-w-7xl mx-auto p-2 sm:p-5 lg:p-8 space-y-3.5 sm:space-y-5">
          {/* Lock Mode Security Bar */}
          {antiTabOn ? (
            <div className="bg-gradient-to-r from-indigo-950 via-slate-900 to-teal-950 text-slate-100 rounded-2xl px-3.5 sm:px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs shadow-sm">
              <div className="flex items-center gap-2 min-w-0">
                <Lock className="w-3.5 h-3.5 text-amber-400 shrink-0" />
                <span className="font-semibold text-amber-300 whitespace-nowrap">Mode Ujian Terkunci</span>
                <span className="text-slate-300 hidden sm:inline truncate">
                  &middot;{' '}
                  {sleep2MntOn
                    ? 'Jangan buka tab baru, pindah browser/aplikasi, atau split-screen HP. Layar HP mati diberi toleransi <=120 detik (maks. 3x).'
                    : 'Jangan buka tab baru, pindah browser/aplikasi, matikan layar HP, atau split-screen HP.'}
                </span>
              </div>
            </div>
          ) : sleep2MntOn ? (
            <div className="bg-gradient-to-r from-teal-900 via-cyan-900 to-indigo-950 text-slate-100 rounded-2xl px-3.5 sm:px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs shadow-sm">
              <div className="flex items-center gap-2 min-w-0">
                <ShieldAlert className="w-3.5 h-3.5 text-teal-300 shrink-0" />
                <span className="font-semibold text-teal-200 whitespace-nowrap">Mode HP Sleep 2 Menit Aktif</span>
                <span className="text-slate-200 hidden sm:inline truncate">
                  &middot; Deteksi pindah tab / split-screen nonaktif. Jika layar HP mati, jeda maks. 120 detik (maks. 3x).
                </span>
              </div>
            </div>
          ) : (
            <div className="bg-white border border-indigo-100 text-slate-700 rounded-2xl px-3.5 sm:px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs shadow-xs">
              <div className="flex items-center gap-2 min-w-0">
                <CheckCircle className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                <span className="font-semibold text-slate-800 whitespace-nowrap">Mode Ujian Normal</span>
                <span className="text-slate-500 hidden sm:inline truncate">
                  &middot; Deteksi pindah tab / split-screen &amp; Mode HP Sleep 2 Menit nonaktif pada jadwal ini.
                </span>
              </div>
            </div>
          )}

          {/* Anti-cheat warning notice */}
          {examWarningNotice && (
            <div className="bg-amber-50 border border-amber-300 text-amber-900 rounded-2xl px-3.5 py-3 flex items-start justify-between gap-3 text-xs shadow-xs">
              <div className="flex items-start gap-2">
                <ShieldAlert className="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                <span>{examWarningNotice}</span>
              </div>
              <button
                type="button"
                onClick={() => setExamWarningNotice('')}
                className="p-0.5 text-amber-700 hover:text-amber-900 cursor-pointer shrink-0"
                aria-label="Tutup peringatan"
              >
                <X className="w-3.5 h-3.5" />
              </button>
            </div>
          )}

          {/* Vibrant Distraction-Free Top Exam Header */}
          <div className="bg-white rounded-2xl shadow-sm border border-indigo-100/80 px-3.5 py-3 sm:px-5 sm:py-3.5 flex flex-wrap items-center justify-between gap-3 sm:gap-4">
            <div className="flex items-center gap-3 min-w-0">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 via-sky-500 to-teal-500 text-white shadow-xs flex items-center justify-center shrink-0">
                <BookOpenCheck className="w-5 h-5" />
              </div>
              <div className="min-w-0">
                <div className="font-bold text-sm sm:text-base text-slate-900 font-display truncate">
                  {activeMapel?.nama_mapel || activeExam.bank.bank_nama}
                </div>
                <div className="text-xs text-slate-500 mt-0.5 truncate tabular-nums">
                  {siswa?.nama} <span className="mx-1 text-slate-300">&middot;</span> {siswa?.nama_kelas || '-'}
                  <span className="mx-1 text-slate-300 hidden sm:inline">&middot;</span>
                  <span className="hidden sm:inline font-medium text-indigo-700">{activeExam.bank.bank_nama}</span>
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

              <div className={`px-3 py-2 rounded-xl flex items-center gap-1.5 sm:gap-2 transition-colors ${timerBadgeClass}`}>
                <Clock className="w-4 h-4 shrink-0" />
                <span className="font-mono font-bold text-xs sm:text-sm tracking-wider tabular-nums">
                  {formatTime(remainingSeconds)}
                </span>
              </div>

              <button
                type="button"
                onClick={() => setShowNavGrid(!showNavGrid)}
                className="bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 text-indigo-800 text-xs font-bold px-3 sm:px-3.5 py-2 rounded-xl flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums"
              >
                <LayoutGrid className="w-4 h-4" /> Soal ({answeredCount}/{totalQ})
              </button>
            </div>
          </div>

          <div className="flex flex-col lg:flex-row gap-5 items-start">
            {/* Question Card + Bottom Controls */}
            <div className="flex-1 w-full space-y-4">
              <div className="bg-white rounded-2xl shadow-sm overflow-hidden border border-slate-200/70">
                <div className="h-1.5 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500" />
                <div className="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-slate-100 bg-white flex flex-wrap items-center justify-between gap-2.5">
                  <div className="flex items-center gap-2 text-sm min-w-0">
                    <span className="inline-flex items-center justify-center bg-gradient-to-br from-indigo-600 to-sky-600 text-white font-bold text-xs px-3 py-1 rounded-lg tabular-nums shrink-0 shadow-2xs">
                      Soal No. {currentIdx + 1} / {totalQ}
                    </span>
                    <span className="text-slate-300" aria-hidden="true">&middot;</span>
                    <span className="text-xs font-semibold text-slate-600 whitespace-nowrap">
                      {activeJenisLabel}
                    </span>
                    {item.soal_end === 1 && (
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
                      onClick={() => setFontScale((s) => Math.max(0.75, Math.round((s - 0.25) * 100) / 100))}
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
                      onClick={() => setFontScale((s) => Math.min(3, Math.round((s + 0.25) * 100) / 100))}
                      aria-label="Perbesar soal dan opsi hingga 300%"
                      title="Perbesar soal dan opsi (maks. 300%)"
                      className="w-8 h-8 flex items-center justify-center text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 rounded-lg transition-colors cursor-pointer disabled:opacity-35 disabled:cursor-not-allowed"
                    >
                      <Plus className="w-4 h-4" />
                    </button>
                  </div>
                </div>

                <div className="p-4 sm:p-6 md:p-7 space-y-5 overflow-x-auto break-words">
                  <div className="space-y-3 select-none break-words overflow-x-auto" style={{ fontSize: `${fontScale}rem` }}>
                    <MathRichContent
                      content={item.soal_html}
                      className="text-slate-900 leading-relaxed [&_p]:text-[1em] [&_li]:text-[1em] [&_img]:max-h-72 [&_img]:rounded-xl"
                    />
                    {item.file && (
                      <img
                        src={resolveMediaAssetUrl(item.file)}
                        alt="Gambar Soal"
                        className="max-h-72 rounded-xl border border-slate-200 bg-slate-50 object-contain"
                        referrerPolicy="no-referrer"
                      />
                    )}
                  </div>

                  {/* TYPE 1: PILIHAN GANDA */}
                  {item.jenis_soal === 1 && (
                    <div className="space-y-2.5" style={{ fontSize: `${fontScale}rem` }}>
                      {optionOrder.map((opt, idx) => {
                        const displayLetter = ['A', 'B', 'C', 'D', 'E'][idx];
                        const selected = item.jawaban_siswa.toUpperCase() === opt.key;
                        return (
                          <button
                            key={opt.key}
                            type="button"
                            onClick={() => handleSaveAnswer(item, opt.key, undefined, displayLetter)}
                            className={`w-full text-left p-3.5 rounded-xl border flex items-start gap-3.5 transition-all duration-150 cursor-pointer ${
                              selected
                                ? 'bg-gradient-to-r from-indigo-50 via-sky-50 to-indigo-50/70 border-indigo-500 ring-1 ring-indigo-300 text-slate-900 font-medium shadow-xs'
                                : 'bg-white border-slate-200/90 hover:bg-sky-50/50 hover:border-sky-300 text-slate-800'
                            }`}
                          >
                            <span
                              className={`min-w-[2rem] min-h-[2rem] w-[1.85em] h-[1.85em] rounded-lg flex items-center justify-center font-mono text-[0.8em] font-bold shrink-0 mt-0.5 transition-all duration-150 ${
                                selected
                                  ? 'bg-gradient-to-br from-indigo-600 to-sky-500 text-white shadow-xs'
                                  : 'bg-slate-100 text-slate-600'
                              }`}
                            >
                              {displayLetter}
                            </span>
                            <div className="min-w-0 flex-1 space-y-2 overflow-x-auto break-words">
                              {opt.text && (
                                <MathRichContent
                                  content={opt.text}
                                  className="pt-0.5 leading-relaxed [&_p]:inline [&_p]:text-[1em] [&_li]:text-[1em] [&_img]:max-h-36 [&_img]:rounded [&_img]:my-1"
                                />
                              )}
                              {opt.image && (
                                <img
                                  src={opt.image}
                                  alt={`Gambar pilihan ${displayLetter}`}
                                  className="max-h-40 rounded-xl border border-slate-200 bg-white object-contain"
                                  referrerPolicy="no-referrer"
                                />
                              )}
                            </div>
                          </button>
                        );
                      })}
                    </div>
                  )}

                  {/* TYPE 2: PG KOMPLEKS */}
                  {item.jenis_soal === 2 && (
                    <div className="space-y-2.5" style={{ fontSize: `${fontScale}rem` }}>
                      <p className="text-xs font-medium text-indigo-700">Pilih lebih dari satu jawaban yang benar:</p>
                      {optionOrder.map((opt, idx) => {
                        const displayLetter = ['A', 'B', 'C', 'D', 'E'][idx];
                        let selectedArr: string[] = [];
                        try { selectedArr = JSON.parse(item.jawaban_siswa || '[]'); } catch { selectedArr = []; }
                        const checked = selectedArr.includes(opt.key);
                        return (
                          <label
                            key={opt.key}
                            className={`w-full p-3.5 rounded-xl border flex items-start gap-3 transition-all duration-150 cursor-pointer ${
                              checked
                                ? 'bg-gradient-to-r from-indigo-50 via-sky-50 to-indigo-50/70 border-indigo-500 ring-1 ring-indigo-300 text-slate-900 shadow-xs'
                                : 'bg-white border-slate-200/90 hover:bg-sky-50/50 hover:border-sky-300 text-slate-800'
                            }`}
                          >
                            <input
                              type="checkbox"
                              className="mt-1.5 shrink-0 w-4 h-4 accent-indigo-600 rounded"
                              checked={checked}
                              onChange={(e) => {
                                const next = e.target.checked
                                  ? [...selectedArr, opt.key]
                                  : selectedArr.filter((x) => x !== opt.key);
                                const nextAliases = optionOrder
                                  .map((o, i) => (next.includes(o.key) ? ['A', 'B', 'C', 'D', 'E'][i] : null))
                                  .filter((x): x is string => Boolean(x));
                                handleSaveAnswer(item, JSON.stringify(next), undefined, JSON.stringify(nextAliases));
                              }}
                            />
                            <span
                              className={`min-w-[1.85rem] min-h-[1.85rem] w-[1.75em] h-[1.75em] rounded-lg flex items-center justify-center font-mono text-[0.78em] font-bold shrink-0 mt-0.5 ${
                                checked
                                  ? 'bg-gradient-to-br from-indigo-600 to-sky-500 text-white'
                                  : 'bg-slate-100 text-slate-600'
                              }`}
                            >
                              {displayLetter}
                            </span>
                            <div className="min-w-0 flex-1 space-y-2 overflow-x-auto break-words">
                              {opt.text && (
                                <MathRichContent
                                  content={opt.text}
                                  className="pt-0.5 leading-relaxed text-slate-800 [&_p]:inline [&_p]:text-[1em] [&_li]:text-[1em] [&_img]:max-h-36 [&_img]:rounded [&_img]:my-1"
                                />
                              )}
                              {opt.image && (
                                <img
                                  src={opt.image}
                                  alt={`Gambar pilihan ${opt.key}`}
                                  className="max-h-40 rounded-xl border border-slate-200 bg-white object-contain"
                                  referrerPolicy="no-referrer"
                                />
                              )}
                            </div>
                          </label>
                        );
                      })}
                    </div>
                  )}

                  {/* Supporting A-E options/images if provided on Menjodohkan / Isian / Esai */}
                  {(item.jenis_soal === 3 || item.jenis_soal === 4 || item.jenis_soal === 5) && optionOrder.length > 0 && (
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5" style={{ fontSize: `${fontScale}rem` }}>
                      {optionOrder.map((opt) => (
                        <div
                          key={opt.key}
                          className="p-3 rounded-xl border border-sky-200/80 bg-sky-50/40 flex items-start gap-2.5"
                        >
                          <span className="w-6 h-6 rounded-md bg-white border border-sky-200 flex items-center justify-center font-mono text-xs font-bold text-indigo-700 shrink-0">
                            {opt.key}
                          </span>
                          <div className="min-w-0 flex-1 space-y-1.5 overflow-x-auto break-words">
                            {opt.text && (
                              <MathRichContent
                                content={opt.text}
                                className="leading-relaxed text-slate-800 [&_p]:text-[1em] [&_li]:text-[1em]"
                              />
                            )}
                            {opt.image && (
                              <img
                                src={opt.image}
                                alt={`Lampiran ${opt.key}`}
                                className="max-h-32 rounded-xl border border-slate-200 bg-white object-contain"
                                referrerPolicy="no-referrer"
                              />
                            )}
                          </div>
                        </div>
                      ))}
                    </div>
                  )}

                  {/* TYPE 3: MENJODOHKAN (Tarik Garis Interaktif) */}
                  {item.jenis_soal === 3 && item.jodohkan_data && (() => {
                    const jd = item.jodohkan_data!;
                    let rawMap: Record<string, string[]> = {};
                    try {
                      const parsed = JSON.parse(item.jawaban_siswa || '{}');
                      if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
                        rawMap = parsed;
                      }
                    } catch {
                      rawMap = {};
                    }

                    const hasArrays = Array.isArray(jd.kiri) && jd.kiri.length > 0 && Array.isArray(jd.kanan) && jd.kanan.length > 0;
                    const rowsMap = jd.jawaban || {};
                    const legacyKeys = !hasArrays ? Object.keys(rowsMap) : [];
                    const legacyRights: string[] = [];
                    if (!hasArrays) {
                      legacyKeys.forEach((rk) => {
                        (rowsMap[rk] || []).forEach((rv) => {
                          if (!legacyRights.includes(rv)) legacyRights.push(rv);
                        });
                      });
                    }

                    const kiriList = hasArrays ? jd.kiri : legacyKeys;
                    const kananList = hasArrays ? jd.kanan : legacyRights;

                    if (kiriList.length === 0 || kananList.length === 0) {
                      return (
                        <div className="text-xs text-slate-500 p-3 rounded-xl border border-slate-200 bg-slate-50">
                          Data pasangan menjodohkan belum tersedia.
                        </div>
                      );
                    }

                    const normalizedMap: Record<string, string[]> = hasArrays
                      ? rawMap
                      : (() => {
                          const m: Record<string, string[]> = {};
                          legacyKeys.forEach((kl, kIdx) => {
                            const vals = Array.isArray(rawMap[kl]) ? rawMap[kl] : [];
                            const mapped = vals
                              .map((v) => String(legacyRights.indexOf(v)))
                              .filter((idxStr) => idxStr !== '-1');
                            if (mapped.length > 0) m[String(kIdx)] = mapped;
                          });
                          return m;
                        })();

                    return (
                      <MenjodohkanLineBoard
                        mode="exam"
                        kiri={kiriList}
                        kanan={kananList}
                        valueMap={normalizedMap}
                        allowMulti={true}
                        fontScale={fontScale}
                        onChangeMap={(nextIdxMap) => {
                          if (hasArrays) {
                            handleSaveAnswer(item, JSON.stringify(nextIdxMap));
                          } else {
                            const out: Record<string, string[]> = {};
                            Object.keys(nextIdxMap).forEach((kIdxStr) => {
                              const kl = legacyKeys[Number(kIdxStr)];
                              if (!kl) return;
                              const vals = (nextIdxMap[kIdxStr] || [])
                                .map((rIdxStr) => legacyRights[Number(rIdxStr)])
                                .filter((v): v is string => typeof v === 'string');
                              if (vals.length > 0) out[kl] = vals;
                            });
                            handleSaveAnswer(item, JSON.stringify(out));
                          }
                        }}
                      />
                    );
                  })()}

                  {/* TYPE 4: ISIAN SINGKAT */}
                  {item.jenis_soal === 4 && (
                    <div>
                      <label className="block text-xs font-semibold text-indigo-800 mb-2">
                        Ketik jawaban singkat Anda di bawah ini:
                      </label>
                      <input
                        type="text"
                        value={item.jawaban_siswa}
                        onChange={(e) => handleSaveAnswer(item, e.target.value)}
                        placeholder="Tulis jawaban singkat di sini..."
                        style={{ fontSize: `${fontScale}rem` }}
                        className="w-full max-w-md select-text bg-sky-50/40 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-4 py-3 text-slate-900 outline-none transition-all"
                      />
                    </div>
                  )}

                  {/* TYPE 5: URAIAN / ESAI */}
                  {item.jenis_soal === 5 && (
                    <div>
                      <label className="block text-xs font-semibold text-indigo-800 mb-2">
                        Tuliskan langkah penyelesaian dan jawaban uraian Anda:
                      </label>
                      <textarea
                        rows={6}
                        value={item.jawaban_siswa}
                        onChange={(e) => handleSaveAnswer(item, e.target.value)}
                        placeholder="Tuliskan langkah penyelesaian dan jawaban uraian Anda..."
                        style={{ fontSize: `${fontScale}rem` }}
                        className="w-full select-text bg-sky-50/40 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl p-4 text-slate-900 leading-relaxed outline-none transition-all"
                      />
                    </div>
                  )}
                </div>
              </div>

              {/* Bottom Action Bar (Icon-only on HP, Full Labels on Desktop) */}
              <div className="flex items-center justify-between gap-2.5 sm:gap-3">
                <button
                  type="button"
                  disabled={currentIdx === 0}
                  onClick={() => setCurrentIdx((i) => Math.max(0, i - 1))}
                  aria-label="Sebelumnya"
                  title="Sebelumnya"
                  className="min-h-[44px] min-w-[48px] sm:min-w-0 bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white border border-blue-600 shadow-xs font-semibold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-blue-500"
                >
                  <ChevronLeft className="w-5 h-5 sm:w-4 sm:h-4" />
                  <span className="hidden sm:inline">Sebelumnya</span>
                </button>

                <label
                  aria-label={item.soal_end === 1 ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu'}
                  title={item.soal_end === 1 ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu'}
                  className={`min-h-[44px] min-w-[48px] sm:min-w-0 cursor-pointer font-bold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl inline-flex items-center justify-center gap-2 select-none transition-all border shrink-0 ${
                    item.soal_end === 1
                      ? 'bg-gradient-to-r from-amber-500 to-orange-500 border-amber-600 text-white ring-2 ring-amber-300 shadow-xs'
                      : 'bg-amber-400 hover:bg-amber-500 border-amber-500 text-amber-950 shadow-xs'
                  }`}
                >
                  <input
                    type="checkbox"
                    checked={item.soal_end === 1}
                    onChange={(e) => handleSaveAnswer(item, item.jawaban_siswa, e.target.checked ? 1 : 0)}
                    className="sr-only sm:not-sr-only sm:w-4 sm:h-4 accent-amber-700"
                  />
                  <Flag className="w-5 h-5 sm:w-3.5 sm:h-3.5" />
                  <span className="hidden sm:inline">Ragu-ragu</span>
                </label>

                <div className="flex items-center gap-2 shrink-0">
                  {currentIdx < totalQ - 1 ? (
                    <button
                      type="button"
                      onClick={() => setCurrentIdx((i) => Math.min(totalQ - 1, i + 1))}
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
                      onClick={() => setShowFinishConfirm(true)}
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
            </div>

            {/* Sidebar Navigasi Nomor Soal */}
            {showNavGrid && (
              <aside className="w-full lg:w-68 shrink-0 bg-white rounded-2xl shadow-sm overflow-hidden border border-indigo-100/80">
                <div className="h-1.5 bg-gradient-to-r from-sky-500 via-indigo-500 to-violet-500" />
                <div className="p-5">
                  <div className="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                    <h3 className="font-bold text-sm text-slate-900 font-display">Navigasi Nomor Soal</h3>
                    <button
                      type="button"
                      onClick={() => setShowNavGrid(false)}
                      className="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer"
                      aria-label="Tutup navigasi soal"
                    >
                      <X className="w-4 h-4" />
                    </button>
                  </div>

                  <div className="grid grid-cols-5 gap-2">
                    {activeExam.items.map((it, idx) => {
                      const val = String(it.jawaban_siswa || '').trim();
                      const answered = val !== '' && val !== '[]' && val !== '{}';
                      const ragu = it.soal_end === 1;
                      const active = idx === currentIdx;
                      const btnCls = ragu
                        ? 'bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-xs'
                        : answered
                          ? 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs'
                          : 'bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-700';

                      return (
                        <button
                          key={it.id_soal_siswa}
                          type="button"
                          onClick={() => setCurrentIdx(idx)}
                          className={`relative h-10 rounded-xl font-bold text-xs flex items-center justify-center transition-all cursor-pointer tabular-nums ${btnCls} ${
                            active ? 'ring-2 ring-indigo-500 ring-offset-2' : ''
                          }`}
                        >
                          {idx + 1}
                        </button>
                      );
                    })}
                  </div>

                  <div className="mt-4 pt-3 border-t border-slate-100 text-xs space-y-2 text-slate-600 tabular-nums">
                    <div className="flex justify-between items-center">
                      <span>Sudah dijawab</span>
                      <strong className="text-emerald-700">{answeredCount}</strong>
                    </div>
                    <div className="flex justify-between items-center">
                      <span>Ragu-ragu</span>
                      <strong className="text-amber-700">{raguCount}</strong>
                    </div>
                    <div className="flex justify-between items-center">
                      <span>Belum dijawab</span>
                      <strong className="text-slate-700">{Math.max(0, totalQ - answeredCount)}</strong>
                    </div>
                  </div>

                  <button
                    type="button"
                    onClick={() => setShowFinishConfirm(true)}
                    className="mt-4 w-full bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs py-2.5 rounded-xl flex items-center justify-center gap-1.5 transition-all cursor-pointer shadow-xs"
                  >
                    <CheckCircle2 className="w-4 h-4" /> Selesai &amp; Kumpulkan Ujian
                  </button>
                </div>
              </aside>
            )}
          </div>
        </div>

        {/* Confirm Finish Modal */}
        {showFinishConfirm && (
          <div className="fixed inset-0 z-[140] bg-slate-900/60 backdrop-blur-[2px] flex items-center justify-center p-4">
            <div className="bg-white rounded-2xl border border-emerald-100 max-w-sm w-full overflow-hidden shadow-2xl">
              <div className="h-1.5 bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500" />
              <div className="p-5 space-y-4">
                <div className="flex items-start gap-3">
                  <div className="w-11 h-11 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <CheckCircle2 className="w-6 h-6" />
                  </div>
                  <div>
                    <h4 className="font-display text-base font-bold text-slate-900">Akhiri &amp; Kumpulkan Ujian?</h4>
                    <p className="text-xs text-slate-600 mt-1 leading-relaxed tabular-nums">
                      Anda telah menjawab <strong className="text-emerald-700">{answeredCount}</strong> dari{' '}
                      <strong className="text-slate-900">{totalQ}</strong> soal.
                      {raguCount > 0 ? ` Terdapat ${raguCount} soal ditandai ragu-ragu.` : ''} Pastikan semua jawaban telah diperiksa.
                    </p>
                  </div>
                </div>
                <div className="flex justify-end gap-2 pt-2 border-t border-slate-100">
                  <button
                    type="button"
                    onClick={() => setShowFinishConfirm(false)}
                    className="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer"
                  >
                    Kembali Mengerjakan
                  </button>
                  <button
                    type="button"
                    onClick={() => {
                      setShowFinishConfirm(false);
                      void handleFinishExam();
                    }}
                    className="px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 rounded-xl cursor-pointer shadow-xs"
                  >
                    Ya, Selesai Ujian
                  </button>
                </div>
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
                    className="flex-1 bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white font-bold text-xs sm:text-sm px-5 py-2.5 rounded-xl flex items-center justify-center gap-2 cursor-pointer shadow-sm"
                  >
                    <Play className="w-4 h-4" />
                    Lanjutkan Ujian
                  </button>
                  <button
                    type="button"
                    onClick={() => {
                      setMobilePauseState(null);
                      void handleFinishExam();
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
      </div>
    );

    return typeof document !== 'undefined' ? createPortal(examOverlay, document.body) : examOverlay;
  }

  // --- DAFTAR UJIAN SISWA ---
  const myJadwal = getActiveStudentJadwal(db, siswa);
  const todayIso = getTodayLocalIso();
  const nowDateLabel = formatDateMMDDYYYY(new Date());
  const cardGradients = [
    'from-teal-500 via-emerald-500 to-cyan-500',
    'from-indigo-500 via-violet-500 to-purple-500',
    'from-sky-500 via-blue-500 to-cyan-500',
    'from-amber-500 via-orange-500 to-rose-500',
  ];

  const handleSyncJadwal = async () => {
    setSyncingJadwal(true);
    try {
      await onRefresh();
    } finally {
      setSyncingJadwal(false);
    }
  };

  const getPengawasText = (jadwalItem: CbtJadwal): string => {
    const pwNames = new Set<string>();
    const sesiSiswaRow = siswa?.id_siswa
      ? db.cbt_sesi_siswa.find((ss) => ss.siswa_id === siswa.id_siswa)
      : undefined;
    const targetRuangId = siswa?.ruang?.id_ruang || sesiSiswaRow?.ruang_id || 0;
    const targetSesiId = siswa?.sesi?.id_sesi || sesiSiswaRow?.sesi_id || 0;
    const allSlots = db.cbt_pengawas.filter(
      (p) => p.id_jadwal === jadwalItem.id_jadwal && Array.isArray(p.id_guru) && p.id_guru.length > 0
    );
    const matchedSlots =
      targetRuangId && targetSesiId
        ? allSlots.filter((p) => p.id_ruang === targetRuangId && p.id_sesi === targetSesiId)
        : [];
    const useSlots = matchedSlots.length > 0 ? matchedSlots : allSlots;
    for (const pw of useSlots) {
      for (const gid of pw.id_guru) {
        const gName = db.master_guru.find((g) => g.id_guru === Number(gid))?.nama_guru;
        if (gName) pwNames.add(gName);
      }
    }
    if (Array.isArray(jadwalItem.pengawas)) {
      for (const gid of jadwalItem.pengawas) {
        const gName = db.master_guru.find((g) => g.id_guru === Number(gid))?.nama_guru;
        if (gName) pwNames.add(gName);
      }
    }
    return Array.from(pwNames).join(', ');
  };

  return (
    <div className="space-y-3">
      {examFinishNotice && (
        <div
          role="status"
          className="bg-emerald-50 border border-emerald-200 rounded-xl p-3.5 flex items-start justify-between gap-3 text-emerald-950 shadow-sm cbt-fade-up"
        >
          <div className="flex items-start gap-2.5">
            <div className="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
              <CheckCircle className="w-4 h-4" />
            </div>
            <div>
              <div className="font-display text-sm font-bold text-emerald-950">
                {examFinishNotice.title}
                {examFinishNotice.score !== undefined && (
                  <span className="ml-2 font-mono text-emerald-700">· Nilai: {examFinishNotice.score}</span>
                )}
              </div>
              <p className="text-xs text-emerald-800 mt-0.5 leading-relaxed">
                {examFinishNotice.detail}
              </p>
            </div>
          </div>
          <button
            type="button"
            onClick={() => setExamFinishNotice(null)}
            className="p-1 text-emerald-600 hover:text-emerald-900 rounded-lg cursor-pointer shrink-0"
            aria-label="Tutup pemberitahuan"
          >
            <X className="w-4 h-4" />
          </button>
        </div>
      )}

      {examTerminationNotice && (
        <div
          role="alert"
          className="bg-rose-50 border border-rose-200 rounded-xl p-3.5 flex items-start justify-between gap-3 text-rose-900 shadow-sm cbt-fade-up"
        >
          <div className="flex items-start gap-2.5">
            <div className="w-8 h-8 rounded-lg bg-rose-600 text-white flex items-center justify-center shrink-0">
              <ShieldAlert className="w-4 h-4" />
            </div>
            <div>
              <div className="font-display text-sm font-bold text-rose-950">
                Ujian Diakhiri Otomatis
              </div>
              <p className="text-xs text-rose-800 mt-0.5 leading-relaxed">
                {examTerminationNotice}
              </p>
            </div>
          </div>
          <button
            type="button"
            onClick={() => setExamTerminationNotice('')}
            className="p-1 text-rose-500 hover:text-rose-800 rounded-lg cursor-pointer shrink-0"
            aria-label="Tutup pemberitahuan"
          >
            <X className="w-4 h-4" />
          </button>
        </div>
      )}

      {/* Vibrant Animated Header Banner */}
      <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-teal-600 via-cyan-600 to-indigo-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -top-14 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
        />
        <span
          aria-hidden="true"
          className="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-emerald-300/20 blur-2xl cbt-float-orb-reverse"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent cbt-shimmer-sweep"
        />

        <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div className="space-y-0.5 min-w-0">
            <div className="inline-flex items-center gap-1.5 text-[11px] font-medium text-teal-100">
              <Sparkles className="w-3.5 h-3.5 shrink-0" />
              <span>{nowDateLabel} · Tersinkron Real-time</span>
            </div>
            <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">
              Jadwal Ujian CBT Berlangsung
            </h2>
            <p className="text-xs text-white/85 tabular-nums">
              Kelas {siswa?.nama_kelas || '-'} · {myJadwal.length} jadwal ujian aktif tersedia saat ini
            </p>
          </div>
          <button
            type="button"
            disabled={syncingJadwal}
            onClick={() => void handleSyncJadwal()}
            className="px-3.5 py-2 text-xs font-bold text-teal-800 bg-white hover:bg-teal-50 rounded-lg shadow-sm inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-60 whitespace-nowrap shrink-0 transition-all hover:-translate-y-0.5"
          >
            <RefreshCw className={`w-3.5 h-3.5 ${syncingJadwal ? 'animate-spin' : ''}`} />
            <span>Sinkronkan Jadwal</span>
          </button>
        </div>
      </section>

      <section className="space-y-3">
        {myJadwal.length === 0 ? (
          <div className="bg-white border border-dashed border-slate-200 rounded-xl p-4 text-center space-y-2 cbt-fade-up">
            <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-indigo-500 text-white flex items-center justify-center mx-auto shadow-sm">
              <Calendar className="w-5 h-5" />
            </div>
            <div className="font-display text-sm font-bold text-slate-900">
              Belum Ada Jadwal Ujian Berlangsung
            </div>
            <p className="text-xs text-slate-500">
              Belum ada Jadwal Ujian CBT Berlangsung untuk kelas {siswa?.nama_kelas || 'Anda'} saat ini.
            </p>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            {myJadwal.map((j, idx) => {
              const bank = db.cbt_bank_soal.find((b) => b.id_bank === j.id_bank)!;
              const mapel = db.master_mapel.find((m) => m.id_mapel === bank.bank_mapel_id);
              const jenis = db.cbt_jenis.find((jn) => jn.id_jenis === j.id_jenis);
              const dur = db.cbt_durasi_siswa.find((d) => d.id_siswa === siswa?.id_siswa && d.id_jadwal === j.id_jadwal);
              const done = dur?.status === 2 && Number(j.ulang) !== 1;
              const phase = getJadwalPhase(j, todayIso);
              const totalQ = getStudentExamQuestionCount(db, j, bank, siswa?.id_siswa, dur);
              const stripGrad = cardGradients[idx % cardGradients.length];
              const staggerClass =
                idx === 0
                  ? 'cbt-stagger-1'
                  : idx === 1
                    ? 'cbt-stagger-2'
                    : idx === 2
                      ? 'cbt-stagger-3'
                      : 'cbt-stagger-4';

              return (
                <article
                  key={j.id_jadwal}
                  className={`group bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between cbt-fade-up ${staggerClass}`}
                >
                  <div>
                    <div className={`h-1 w-full bg-gradient-to-r ${stripGrad}`} />
                    <div className="p-3 sm:p-3.5 space-y-2.5">
                      <div className="flex items-start justify-between gap-3">
                        <div className="flex items-start gap-3 min-w-0">
                          <span
                            className={`w-11 h-11 rounded-xl bg-gradient-to-br ${stripGrad} text-white flex items-center justify-center shrink-0 shadow-sm transition-transform duration-200 group-hover:scale-105`}
                          >
                            <BookOpen className="w-5 h-5" />
                          </span>
                          <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 tabular-nums">
                              <span className="font-bold text-teal-700">{jenis?.nama_jenis || 'Ujian'}</span>
                              <span>·</span>
                              <span
                                className={`inline-flex items-center gap-1 font-semibold ${
                                  phase === 'berlangsung'
                                    ? 'text-emerald-700'
                                    : phase === 'akan_datang'
                                      ? 'text-sky-700'
                                      : 'text-amber-700'
                                }`}
                              >
                                <CalendarCheck className="w-3 h-3" />
                                {phase === 'berlangsung'
                                  ? 'Berlangsung Saat Ini'
                                  : phase === 'akan_datang'
                                    ? 'Akan Datang'
                                    : 'Sudah Berakhir'}
                              </span>
                            </div>
                            <h3 className="font-display text-base font-bold text-slate-900 mt-0.5 truncate">
                              {mapel?.nama_mapel || bank.bank_nama}
                            </h3>
                            <p className="text-xs text-slate-600 truncate">{bank.bank_nama}</p>
                          </div>
                        </div>

                        <div className="text-right shrink-0 tabular-nums">
                          <div className="font-mono text-sm font-bold text-teal-700">
                            {j.durasi_ujian} mnt
                          </div>
                          <div className="text-[11px] text-slate-500">{totalQ} Soal</div>
                        </div>
                      </div>

                      <div className="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 tabular-nums">
                        <span className="inline-flex items-center gap-1.5 font-medium">
                          <Clock className="w-3.5 h-3.5 text-teal-600" />
                          {formatShortDateId(j.tgl_mulai)} s/d {formatShortDateId(j.tgl_selesai)}
                        </span>
                        <span className="inline-flex items-center gap-1 font-semibold text-slate-700">
                          <KeyRound className="w-3.5 h-3.5 text-amber-600" />
                          {Number(j.token) === 1 ? 'Memerlukan Token' : 'Tanpa Token'}
                        </span>
                      </div>

                      {(() => {
                        const pengawasLabel = getPengawasText(j);
                        return (
                          <div
                            className={`px-3 py-2 rounded-xl border flex items-start gap-2 text-xs ${
                              pengawasLabel
                                ? 'bg-indigo-50/75 border-indigo-200/80 text-indigo-950'
                                : 'bg-slate-50 border-slate-200/80 text-slate-500'
                            }`}
                          >
                            <UserCheck
                              className={`w-3.5 h-3.5 shrink-0 mt-0.5 ${
                                pengawasLabel ? 'text-indigo-600' : 'text-slate-400'
                              }`}
                            />
                            <div className="min-w-0 leading-relaxed">
                              <span className="font-semibold">Pengawas Ujian:</span>{' '}
                              <span>{pengawasLabel || 'Belum diatur'}</span>
                            </div>
                          </div>
                        );
                      })()}
                    </div>
                  </div>

                  <div className="px-3.5 sm:px-4 pb-3.5">
                    {done ? (
                      <div className="px-3 py-2 bg-slate-100 border border-slate-200 text-slate-700 text-xs font-semibold rounded-xl text-center space-y-0.5">
                        <div>Ujian Sudah Diselesaikan ({dur?.lama_ujian})</div>
                        {dur?.auto_finish_reason && (
                          <div className="text-[11px] text-rose-700">{dur.auto_finish_reason}</div>
                        )}
                      </div>
                    ) : (
                      <button
                        type="button"
                        onClick={() => {
                          setConfirmError('');
                          setTokenInput('');
                          setConfirmJadwal(j);
                        }}
                        className={`w-full py-2 bg-gradient-to-r ${stripGrad} hover:opacity-95 text-white text-xs font-bold rounded-xl shadow-sm flex items-center justify-center gap-1.5 transition-all cursor-pointer`}
                      >
                        <Play className="w-3.5 h-3.5" />
                        <span>
                          {dur?.status === 1
                            ? 'Lanjutkan Ujian'
                            : dur?.status === 2 && Number(j.ulang) === 1
                              ? 'Ulangi Ujian'
                              : 'Kerjakan Ujian'}
                        </span>
                      </button>
                    )}
                  </div>
                </article>
              );
            })}
          </div>
        )}
      </section>

      {confirmJadwal && (() => {
        const bank = db.cbt_bank_soal.find((b) => b.id_bank === confirmJadwal.id_bank)!;
        const mapel = db.master_mapel.find((m) => m.id_mapel === bank.bank_mapel_id);
        const jenis = db.cbt_jenis.find((jn) => jn.id_jenis === confirmJadwal.id_jenis);
        const dur = db.cbt_durasi_siswa.find((d) => d.id_siswa === siswa?.id_siswa && d.id_jadwal === confirmJadwal.id_jadwal);
        const totalQ = getStudentExamQuestionCount(db, confirmJadwal, bank, siswa?.id_siswa, dur);
        const confirmPengawasLabel = getPengawasText(confirmJadwal);
        return (
          <div className="fixed inset-0 bg-slate-900/60 backdrop-blur-[2px] z-50 flex items-center justify-center p-4 overflow-y-auto">
            <div className="bg-white rounded-2xl border border-indigo-100 max-w-lg w-full overflow-hidden shadow-2xl cbt-fade-up">
              <div className="relative overflow-hidden bg-gradient-to-r from-indigo-600 via-sky-600 to-teal-500 cbt-animated-gradient px-5 py-4 text-white">
                <div className="relative flex items-center justify-between gap-3">
                  <div>
                    <div className="text-[11px] font-semibold text-sky-100">
                      {jenis?.nama_jenis || 'Ujian CBT 2'} &middot; Konfirmasi Peserta
                    </div>
                    <h3 className="font-display text-lg font-extrabold tracking-tight mt-0.5">
                      {mapel?.nama_mapel || bank.bank_nama}
                    </h3>
                  </div>
                  <button
                    type="button"
                    onClick={() => setConfirmJadwal(null)}
                    className="p-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white cursor-pointer transition-colors"
                    aria-label="Tutup konfirmasi"
                  >
                    <X className="w-4 h-4" />
                  </button>
                </div>
              </div>

              <div className="p-5 space-y-4">
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                  <div className="bg-sky-50/80 border border-sky-100 rounded-xl p-3 flex items-center gap-2.5">
                    <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0">
                      <ClipboardList className="w-4 h-4" />
                    </div>
                    <div className="min-w-0">
                      <div className="text-[11px] font-medium text-sky-700">Peserta</div>
                      <div className="font-bold text-slate-900 truncate">{siswa?.nama || '-'}</div>
                    </div>
                  </div>

                  <div className="bg-amber-50/80 border border-amber-100 rounded-xl p-3 flex items-center gap-2.5">
                    <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0">
                      <Clock className="w-4 h-4" />
                    </div>
                    <div className="min-w-0 tabular-nums">
                      <div className="text-[11px] font-medium text-amber-700">Alokasi Waktu</div>
                      <div className="font-mono font-bold text-slate-900">{confirmJadwal.durasi_ujian} Menit</div>
                    </div>
                  </div>

                  <div className="bg-emerald-50/80 border border-emerald-100 rounded-xl p-3 flex items-center gap-2.5">
                    <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center shrink-0">
                      <ListChecks className="w-4 h-4" />
                    </div>
                    <div className="min-w-0 tabular-nums">
                      <div className="text-[11px] font-medium text-emerald-700">Jumlah Soal</div>
                      <div className="font-bold text-slate-900">{totalQ} Butir Soal</div>
                    </div>
                  </div>

                  <div className="bg-indigo-50/80 border border-indigo-100 rounded-xl p-3 flex items-center gap-2.5">
                    <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 text-white flex items-center justify-center shrink-0">
                      <UserCheck className="w-4 h-4" />
                    </div>
                    <div className="min-w-0">
                      <div className="text-[11px] font-medium text-indigo-700">Pengawas</div>
                      <div className="font-semibold text-slate-900 truncate">
                        {confirmPengawasLabel || 'Belum diatur'}
                      </div>
                    </div>
                  </div>
                </div>

                {Number(confirmJadwal.token) === 1 && (
                  <div className="bg-slate-50 border border-slate-200/80 rounded-xl p-3">
                    <label className="flex items-center gap-1.5 text-xs font-bold text-indigo-800 mb-1.5">
                      <KeyRound className="w-3.5 h-3.5 text-indigo-600" /> Token Ujian
                    </label>
                    <input
                      type="text"
                      value={tokenInput}
                      onChange={(e) => setTokenInput(e.target.value.toUpperCase())}
                      placeholder="Masukkan 6 karakter token"
                      className="w-full px-3 py-2.5 bg-white font-mono text-sm font-bold uppercase text-center tracking-widest border border-indigo-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    />
                  </div>
                )}

                <div className="px-3.5 py-2.5 bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200/80 text-amber-950 text-[11px] rounded-xl leading-relaxed">
                  {Number(confirmJadwal.reset_login) === 1 && Number(confirmJadwal.hp_sleep_2mnt) === 1 ? (
                    <>
                      <strong>Perhatian:</strong> Setelah ujian dimulai, ujian otomatis ditutup jika membuka tab baru, berpindah browser/aplikasi, atau membuka layar HP terbagi 2 (split-screen). Jika layar HP sempat mati sebentar (maks. 120 detik, maks. 3 kali), akan muncul tombol <strong>Lanjutkan Ujian</strong>.
                    </>
                  ) : Number(confirmJadwal.reset_login) === 1 ? (
                    <>
                      <strong>Perhatian:</strong> Setelah ujian dimulai, ujian otomatis ditutup jika membuka tab baru, berpindah browser/aplikasi, layar HP mati/nonaktif, atau membuka layar HP terbagi 2 (split-screen).
                    </>
                  ) : Number(confirmJadwal.hp_sleep_2mnt) === 1 ? (
                    <>
                      <strong>Info:</strong> Deteksi pindah tab / split-screen nonaktif. Khusus layar HP mati/nonaktif diberi toleransi jeda maks. 120 detik (maks. 3 kali) dengan tombol <strong>Lanjutkan Ujian</strong>.
                    </>
                  ) : (
                    <>
                      <strong>Info:</strong> Mode ujian normal — deteksi pindah tab / split-screen dan Mode HP Sleep 2 Menit nonaktif pada jadwal ini.
                    </>
                  )}
                  {Number(confirmJadwal.ulang) === 1 && (
                    <span className="block mt-1">Ujian ini dapat diulang kembali setelah selesai.</span>
                  )}
                  {Number(confirmJadwal.hasil_tampil) !== 1 && (
                    <span className="block mt-1">Nilai ujian akan disembunyikan oleh guru setelah selesai.</span>
                  )}
                </div>

                {confirmError && (
                  <div className="px-3 py-2 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl font-medium">
                    {confirmError}
                  </div>
                )}

                <div className="flex gap-2.5 pt-1">
                  <button
                    type="button"
                    onClick={() => setConfirmJadwal(null)}
                    className="flex-1 py-2.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer transition-colors"
                  >
                    Batal
                  </button>
                  <button
                    type="button"
                    onClick={handleStartExam}
                    className="flex-1 py-2.5 text-xs font-bold bg-gradient-to-r from-indigo-600 via-sky-600 to-teal-500 hover:from-indigo-700 hover:via-sky-700 hover:to-teal-600 text-white rounded-xl cursor-pointer shadow-sm inline-flex items-center justify-center gap-1.5"
                  >
                    <Play className="w-3.5 h-3.5" />
                    <span>{dur?.status === 1 ? 'Lanjutkan Ujian' : 'Mulai Ujian'}</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        );
      })()}
    </div>
  );
};
