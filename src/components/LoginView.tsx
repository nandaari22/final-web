import { formatDateMMDDYYYY } from '../utils/dateFormat.ts';
import {
  ArrowRight,
  BookOpenCheck,
  ChevronDown,
  ChevronUp,
  Clock,
  Cloud,
  CloudDrizzle,
  CloudFog,
  CloudLightning,
  CloudRain,
  CloudSun,
  Droplets,
  Eye,
  EyeOff,
  Globe,
  GraduationCap,
  KeyRound,
  LocateFixed,
  Lock,
  MapPin,
  Maximize2,
  Moon,
  RefreshCw,
  Search,
  ShieldCheck,
  Sun,
  User,
  Users,
  Wind,
  X,
} from 'lucide-react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { api } from '../api.ts';
import { CBT2_SUBITEMS } from '../cbt2/menuConfig.ts';
import type {
  ClassRoom,
  LoginAppearanceSettings,
  MenuKey,
  OnlinePresenceResponse,
  Student,
  UserAccount,
  WeatherApiResponse,
} from '../types.ts';
import { normalizeLoginSettings } from '../utils/loginDefaults.ts';

interface LoginViewProps {
  classes?: ClassRoom[];
  students?: Student[];
  studentPortalUsers?: UserAccount[];
  loadingData?: boolean;
  loginSettings?: LoginAppearanceSettings;
  schoolCity?: string;
  onLoginSuccess: (user: UserAccount) => void;
}

function getIndoTimeZoneShort(date: Date): string {
  const offsetMinutes = -date.getTimezoneOffset();
  if (offsetMinutes === 420) return 'WIB';
  if (offsetMinutes === 480) return 'WITA';
  if (offsetMinutes === 540) return 'WIT';
  try {
    const parts = new Intl.DateTimeFormat('id-ID', { timeZoneName: 'short' }).formatToParts(date);
    return parts.find((p) => p.type === 'timeZoneName')?.value || '';
  } catch {
    return '';
  }
}

function WeatherConditionIcon({ code, isDay }: { code: number; isDay: boolean }) {
  if (code === 0) {
    return isDay ? (
      <Sun className="w-5 h-5 text-amber-500" />
    ) : (
      <Moon className="w-5 h-5 text-indigo-500" />
    );
  }
  if (code === 1 || code === 2) {
    return <CloudSun className="w-5 h-5 text-amber-500" />;
  }
  if (code === 3) {
    return <Cloud className="w-5 h-5 text-slate-500" />;
  }
  if (code === 45 || code === 48) {
    return <CloudFog className="w-5 h-5 text-slate-400" />;
  }
  if (code >= 51 && code <= 57) {
    return <CloudDrizzle className="w-5 h-5 text-sky-500" />;
  }
  if (code >= 95 && code <= 99) {
    return <CloudLightning className="w-5 h-5 text-violet-600" />;
  }
  if (code >= 61 && code <= 82) {
    return <CloudRain className="w-5 h-5 text-blue-600" />;
  }
  return <Cloud className="w-5 h-5 text-slate-500" />;
}

export function LoginView({
  classes = [],
  students = [],
  studentPortalUsers = [],
  loadingData = false,
  loginSettings,
  schoolCity,
  onLoginSuccess,
}: LoginViewProps) {
  const [activePortal, setActivePortal] = useState<'staff' | 'student'>('staff');

  // Portal Pengajar & Admin
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  // Portal Peserta Didik
  const [selectedGradeLevel, setSelectedGradeLevel] = useState<string>('');
  const [selectedClassId, setSelectedClassId] = useState<string>('');
  const [selectedStudentId, setSelectedStudentId] = useState<string>('');
  const [selectedPortalAccountId, setSelectedPortalAccountId] = useState<string>('');
  const [studentPassword, setStudentPassword] = useState('');
  const [showStudentPassword, setShowStudentPassword] = useState(false);
  const [studentError, setStudentError] = useState('');
  const [studentLoading, setStudentLoading] = useState(false);

  const [failedLogoUrl, setFailedLogoUrl] = useState<string | null>(null);

  // Timer Waktu, Lokasi & Cuaca (Pojok Kiri Atas)
  const [now, setNow] = useState<Date>(() => new Date());
  const [weather, setWeather] = useState<WeatherApiResponse | null>(null);
  const [weatherLoading, setWeatherLoading] = useState<boolean>(true);
  const [weatherError, setWeatherError] = useState<string>('');
  const [geoCoords, setGeoCoords] = useState<{ lat: number; lon: number } | null>(null);
  const [detectingLocation, setDetectingLocation] = useState<boolean>(false);

  useEffect(() => {
    const timer = window.setInterval(() => {
      setNow(new Date());
    }, 1000);
    return () => window.clearInterval(timer);
  }, []);

  // Status Online Pengguna Per Portal (Pojok Kanan Atas — Reload Otomatis 5 Detik)
  const [presence, setPresence] = useState<OnlinePresenceResponse | null>(null);
  const [presenceLoading, setPresenceLoading] = useState<boolean>(true);
  const [presenceCountdown, setPresenceCountdown] = useState<number>(5);
  const [presenceTab, setPresenceTab] = useState<'all' | 'staff' | 'student'>('all');
  const [presenceQuery, setPresenceQuery] = useState<string>('');
  const [presenceCollapsed, setPresenceCollapsed] = useState<boolean>(true);
  const [presenceModalOpen, setPresenceModalOpen] = useState<boolean>(false);

  const loadPresence = useCallback(async () => {
    setPresenceLoading(true);
    try {
      const res = await api.getPresence();
      setPresence(res);
    } catch {
      // keep previous snapshot on transient failure
    } finally {
      setPresenceLoading(false);
      setPresenceCountdown(5);
    }
  }, []);

  useEffect(() => {
    void loadPresence();
    const reloadTimer = window.setInterval(() => {
      void loadPresence();
    }, 5000);
    const countdownTimer = window.setInterval(() => {
      setPresenceCountdown((prev) => (prev <= 1 ? 5 : prev - 1));
    }, 1000);
    return () => {
      window.clearInterval(reloadTimer);
      window.clearInterval(countdownTimer);
    };
  }, [loadPresence]);

  useEffect(() => {
    if (!presenceModalOpen) return;
    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') {
        setPresenceModalOpen(false);
      }
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [presenceModalOpen]);

  const normalizedPresenceQuery = presenceQuery.trim().toLowerCase();

  const filteredPresenceStaff = useMemo(() => {
    const list = presence?.staff ?? [];
    if (!normalizedPresenceQuery) return list;
    return list.filter((u) => {
      const roleLabel =
        u.role === 'admin' ? 'admin' : u.role === 'sekretaris' ? 'sekretaris' : 'guru';
      return (
        u.name.toLowerCase().includes(normalizedPresenceQuery) ||
        roleLabel.includes(normalizedPresenceQuery) ||
        (u.activeMenuLabel || '').toLowerCase().includes(normalizedPresenceQuery)
      );
    });
  }, [presence?.staff, normalizedPresenceQuery]);

  const filteredPresenceStudent = useMemo(() => {
    const list = presence?.student ?? [];
    if (!normalizedPresenceQuery) return list;
    return list.filter(
      (u) =>
        u.name.toLowerCase().includes(normalizedPresenceQuery) ||
        (u.className || '').toLowerCase().includes(normalizedPresenceQuery) ||
        (u.activeMenuLabel || '').toLowerCase().includes(normalizedPresenceQuery)
    );
  }, [presence?.student, normalizedPresenceQuery]);

  const totalOnlineCount = presence?.totalOnline ?? 0;
  const staffOnlineCount = presence?.staff.length ?? 0;
  const studentOnlineCount = presence?.student.length ?? 0;

  const activeStudentsCount = useMemo(
    () => students.filter((s) => s.status === 'Aktif').length,
    [students]
  );

  const loadWeather = useCallback(
    async (coords?: { lat: number; lon: number } | null) => {
      setWeatherLoading(true);
      setWeatherError('');
      try {
        const res = coords
          ? await api.getWeather({ lat: coords.lat, lon: coords.lon })
          : await api.getWeather({ city: schoolCity || 'Tulungagung' });
        setWeather(res);
      } catch (err) {
        setWeatherError(err instanceof Error ? err.message : 'Cuaca tidak tersedia');
      } finally {
        setWeatherLoading(false);
      }
    },
    [schoolCity]
  );

  useEffect(() => {
    let cancelled = false;
    async function initLocationAndWeather() {
      if (typeof navigator !== 'undefined' && navigator.permissions && navigator.geolocation) {
        try {
          const perm = await navigator.permissions.query({ name: 'geolocation' });
          if (perm.state === 'granted') {
            navigator.geolocation.getCurrentPosition(
              (pos) => {
                if (cancelled) return;
                const coords = { lat: pos.coords.latitude, lon: pos.coords.longitude };
                setGeoCoords(coords);
                void loadWeather(coords);
              },
              () => {
                if (!cancelled) void loadWeather(null);
              },
              { timeout: 6000, maximumAge: 5 * 60 * 1000 }
            );
            return;
          }
        } catch {
          // ignore permissions API fallback
        }
      }
      if (!cancelled) {
        void loadWeather(null);
      }
    }
    void initLocationAndWeather();
    return () => {
      cancelled = true;
    };
  }, [loadWeather]);

  function handleDetectGps() {
    if (typeof navigator === 'undefined' || !navigator.geolocation) {
      setWeatherError('Geolokasi tidak didukung peramban.');
      return;
    }
    setDetectingLocation(true);
    setWeatherError('');
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        const coords = { lat: pos.coords.latitude, lon: pos.coords.longitude };
        setGeoCoords(coords);
        setDetectingLocation(false);
        void loadWeather(coords);
      },
      () => {
        setDetectingLocation(false);
        setWeatherError('Izin lokasi ditolak. Menampilkan lokasi sekolah.');
        void loadWeather(null);
      },
      { timeout: 8000, enableHighAccuracy: false }
    );
  }

  const formattedTime = useMemo(() => {
    const h = String(now.getHours()).padStart(2, '0');
    const m = String(now.getMinutes()).padStart(2, '0');
    const s = String(now.getSeconds()).padStart(2, '0');
    return `${h}:${m}:${s}`;
  }, [now]);

  const formattedDate = useMemo(() => formatDateMMDDYYYY(now), [now]);

  const tzLabel = useMemo(() => getIndoTimeZoneShort(now), [now]);

  const activeSettings = normalizeLoginSettings(loginSettings);
  const resolveAssetUrl = (raw: string) => {
    const trimmed = raw.trim();
    if (!trimmed) return '';
    if (trimmed.startsWith('/src/assets/')) {
      return `.${trimmed}`;
    }
    return trimmed;
  };
  const resolvedBgUrl = resolveAssetUrl(activeSettings.backgroundUrl);
  const resolvedLogoUrl = resolveAssetUrl(activeSettings.logoUrl);
  const showLogoImage = Boolean(resolvedLogoUrl) && failedLogoUrl !== resolvedLogoUrl;
  const transparencyPercent = Math.max(
    1,
    Math.min(100, Math.round(activeSettings.backgroundOpacity))
  );
  const bgImageOpacity = (100 - transparencyPercent) / 100;

  const gradeLevelOptions = useMemo(() => {
    const map: Record<string, number> = {
      I: 1, II: 2, III: 3, IV: 4, V: 5, VI: 6,
      VII: 7, VIII: 8, IX: 9, X: 10, XI: 11, XII: 12,
    };
    const rank = (lvl: string) => {
      const upper = lvl.toUpperCase();
      const roman = upper.match(/\b(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)\b/);
      if (roman) return map[roman[1]] ?? 99;
      const num = upper.match(/\d+/);
      if (num) return parseInt(num[0], 10);
      return 999;
    };
    const unique = Array.from(new Set(classes.map((c) => c.gradeLevel?.trim() || 'Lainnya')));
    return unique.sort((a, b) => rank(a) - rank(b) || a.localeCompare(b));
  }, [classes]);

  const effectiveGradeLevel = gradeLevelOptions.includes(selectedGradeLevel)
    ? selectedGradeLevel
    : gradeLevelOptions[0] || '';

  const filteredClasses = useMemo(
    () =>
      !effectiveGradeLevel
        ? classes
        : classes.filter((c) => (c.gradeLevel?.trim() || 'Lainnya') === effectiveGradeLevel),
    [classes, effectiveGradeLevel]
  );

  const effectiveClassId = filteredClasses.some((c) => c.id === selectedClassId)
    ? selectedClassId
    : filteredClasses[0]?.id || '';

  const activeClass = useMemo(
    () => filteredClasses.find((c) => c.id === effectiveClassId) || null,
    [filteredClasses, effectiveClassId]
  );

  const classStudents = useMemo(
    () =>
      students
        .filter((s) => s.classId === effectiveClassId && s.status === 'Aktif')
        .sort((a, b) => a.name.localeCompare(b.name)),
    [students, effectiveClassId]
  );

  const selectedStudent = useMemo(
    () => classStudents.find((s) => s.id === selectedStudentId) || null,
    [classStudents, selectedStudentId]
  );

  async function handleStaffLogin(e: React.FormEvent) {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const res = await api.login({ username: username.trim(), password });
      if (res.ok && res.user) {
        onLoginSuccess(res.user);
      } else {
        setError('Gagal masuk. Periksa kembali username dan kata sandi.');
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Username atau kata sandi salah.');
    } finally {
      setLoading(false);
    }
  }

  function fillStandardAccount(user: string, pass: string) {
    setUsername(user);
    setPassword(pass);
    setError('');
  }

  const matchedPortalAccount = useMemo(() => {
    if (selectedPortalAccountId) {
      const explicit = studentPortalUsers.find((u) => u.id === selectedPortalAccountId);
      if (explicit) return explicit;
    }
    const targetStudentId = selectedStudent?.id;
    if (targetStudentId) {
      const exactStudent = studentPortalUsers.find((u) => u.studentId === targetStudentId);
      if (exactStudent) return exactStudent;
    }
    if (effectiveClassId) {
      const classAccount = studentPortalUsers.find(
        (u) => !u.studentId && u.classId === effectiveClassId
      );
      if (classAccount) return classAccount;
    }
    return studentPortalUsers.find((u) => !u.studentId && !u.classId) || null;
  }, [studentPortalUsers, selectedPortalAccountId, selectedStudent?.id, effectiveClassId]);

  const portalAllowedMenus = useMemo<MenuKey[]>(() => {
    const base: MenuKey[] =
      matchedPortalAccount?.allowedMenus && matchedPortalAccount.allowedMenus.length > 0
        ? matchedPortalAccount.allowedMenus
        : ['dashboard'];
    return base.includes('dashboard') ? base : (['dashboard', ...base] as MenuKey[]);
  }, [matchedPortalAccount]);

  const requiresStudentPassword = Boolean(
    matchedPortalAccount && (matchedPortalAccount.hasPassword || matchedPortalAccount.password)
  );

  async function handleStudentPortalEnter(e: React.FormEvent) {
    e.preventDefault();
    setStudentError('');

    let verifiedPortalAccount: UserAccount | null = matchedPortalAccount;

    if (matchedPortalAccount && requiresStudentPassword) {
      if (!studentPassword) {
        setStudentError('Masukkan kata sandi Portal Peserta Didik.');
        return;
      }
      setStudentLoading(true);
      try {
        const res = await api.login({
          username: matchedPortalAccount.username,
          password: studentPassword,
        });
        if (!res.ok || !res.user) {
          setStudentError('Kata sandi Portal Peserta Didik salah.');
          return;
        }
        verifiedPortalAccount = res.user;
      } catch (err) {
        setStudentError(
          err instanceof Error ? err.message : 'Kata sandi Portal Peserta Didik salah.'
        );
        return;
      } finally {
        setStudentLoading(false);
      }
    }

    const targetStudent = selectedStudent;
    const resolvedClassId =
      targetStudent?.classId ||
      effectiveClassId ||
      verifiedPortalAccount?.classId ||
      undefined;
    const resolvedClass = classes.find((c) => c.id === resolvedClassId);

    const verifiedMenus =
      verifiedPortalAccount?.allowedMenus && verifiedPortalAccount.allowedMenus.length > 0
        ? verifiedPortalAccount.allowedMenus
        : portalAllowedMenus;
    const finalMenus: MenuKey[] = verifiedMenus.includes('dashboard')
      ? verifiedMenus
      : (['dashboard', ...verifiedMenus] as MenuKey[]);

    const studentUser: UserAccount = {
      id: targetStudent
        ? `portal-siswa-${targetStudent.id}`
        : verifiedPortalAccount?.id || 'portal-siswa-tamu',
      username: targetStudent
        ? targetStudent.nis
        : verifiedPortalAccount?.username || 'peserta-didik',
      name: targetStudent
        ? targetStudent.name
        : verifiedPortalAccount?.name ||
          (resolvedClass ? `Peserta Didik · ${resolvedClass.name}` : 'Peserta Didik'),
      role: 'siswa',
      studentId: targetStudent?.id,
      classId: resolvedClassId,
      lockLoginSelection: Boolean(verifiedPortalAccount?.lockLoginSelection),
      allowedMenus: finalMenus,
    };
    onLoginSuccess(studentUser);
  }

  return (
    <div className="relative min-h-screen login-aurora-bg flex flex-col items-center justify-center p-3 sm:p-5 lg:p-6 gap-3 sm:gap-3.5 overflow-x-hidden">
      {/* Background Image Layer (custom school background overrides gradient opacity when configured) */}
      {resolvedBgUrl && (
        <div
          aria-hidden="true"
          className="fixed inset-0 bg-cover bg-center bg-no-repeat transition-opacity duration-300 pointer-events-none"
          style={{
            backgroundImage: `url("${resolvedBgUrl}")`,
            opacity: bgImageOpacity,
          }}
        />
      )}

      {/* Ambient animated color blooms & subtle dot mesh */}
      <div
        aria-hidden="true"
        className="fixed inset-0 pointer-events-none bg-[radial-gradient(circle_at_12%_18%,rgba(251,191,36,0.28),transparent_42%),radial-gradient(circle_at_88%_14%,rgba(56,189,248,0.32),transparent_44%),radial-gradient(circle_at_82%_85%,rgba(16,185,129,0.28),transparent_46%),radial-gradient(circle_at_18%_82%,rgba(244,63,94,0.22),transparent_44%)]"
      />
      <div
        aria-hidden="true"
        className="fixed inset-0 pointer-events-none opacity-20 [background-image:radial-gradient(rgba(255,255,255,0.7)_1px,transparent_1px)] [background-size:28px_28px]"
      />
      <div
        aria-hidden="true"
        className="fixed -top-24 -left-24 w-80 h-80 rounded-full bg-amber-300/25 blur-3xl pointer-events-none login-blob-a"
      />
      <div
        aria-hidden="true"
        className="fixed -bottom-28 -right-20 w-96 h-96 rounded-full bg-cyan-300/28 blur-3xl pointer-events-none login-blob-b"
      />
      <div
        aria-hidden="true"
        className="fixed top-1/3 right-1/4 w-64 h-64 rounded-full bg-rose-400/20 blur-3xl pointer-events-none login-blob-a"
      />
      <svg
        aria-hidden="true"
        className="fixed bottom-0 left-0 right-0 w-full h-24 sm:h-28 pointer-events-none opacity-15"
        viewBox="0 0 1440 160"
        preserveAspectRatio="none"
      >
        <path
          fill="#ffffff"
          d="M0,96L60,101.3C120,107,240,117,360,112C480,107,600,85,720,80C840,75,960,85,1080,101.3C1200,117,1320,139,1380,149.3L1440,160L1440,160L0,160Z"
        />
      </svg>

      {/* Top Utility Bar: Waktu, Lokasi & Cuaca + Status Online Portal (selalu sejajar, tidak pernah benturan dengan kartu login) */}
      <div className="relative z-30 w-full max-w-[940px] flex flex-col md:flex-row items-stretch justify-between gap-2.5 sm:gap-3">
        {/* Widget Waktu, Lokasi & Cuaca (background putih polos) */}
        <aside
          aria-label="Informasi Waktu, Lokasi, dan Cuaca"
          className="login-panel-in bg-white border border-slate-200/80 rounded-2xl shadow-xl shadow-slate-950/15 px-3.5 py-2.5 flex-1 min-w-0 flex flex-col justify-center"
        >
          <div className="flex flex-wrap sm:flex-nowrap items-center justify-between gap-x-3 gap-y-2">
            {/* Timer Waktu & Tanggal */}
            <div className="min-w-0 shrink-0">
              <div className="flex items-baseline gap-1.5">
                <Clock className="w-3.5 h-3.5 text-indigo-600 self-center shrink-0" />
                <span className="font-mono tabular-nums text-sm sm:text-base font-bold text-slate-900 tracking-tight leading-none">
                  {formattedTime}
                </span>
                {tzLabel && (
                  <span className="text-[10px] font-semibold text-indigo-700 font-mono">
                    {tzLabel}
                  </span>
                )}
              </div>
              <div className="text-[10px] font-medium text-slate-500 mt-0.5 truncate">
                {formattedDate}
              </div>
            </div>

            <div className="hidden sm:block w-px h-8 bg-slate-200/80 shrink-0" />

            {/* Suhu & Kondisi Cuaca */}
            <div className="flex items-center gap-2 shrink-0">
              {weatherLoading && !weather ? (
                <div className="text-[10px] text-slate-400 font-medium">Memuat cuaca...</div>
              ) : weather ? (
                <>
                  <div className="w-8 h-8 rounded-xl bg-sky-50/90 border border-sky-100 flex items-center justify-center shrink-0">
                    <WeatherConditionIcon code={weather.weatherCode} isDay={weather.isDay} />
                  </div>
                  <div className="min-w-0">
                    <div className="font-mono tabular-nums text-sm sm:text-base font-bold text-slate-900 leading-none">
                      {weather.temperature}°C
                    </div>
                    <div className="text-[10px] font-medium text-slate-600 mt-0.5 whitespace-nowrap">
                      {weather.conditionLabel}
                    </div>
                  </div>
                </>
              ) : (
                <div className="text-[10px] text-slate-400">Cuaca offline</div>
              )}
            </div>

            <div className="hidden md:block w-px h-8 bg-slate-200/80 shrink-0" />

            {/* Lokasi & Kontrol GPS */}
            <div className="w-full sm:w-auto sm:flex-1 min-w-0 flex items-center justify-between sm:justify-end gap-2 pt-1.5 sm:pt-0 border-t sm:border-t-0 border-slate-200/70">
              <div className="min-w-0 text-left sm:text-right">
                <div className="flex items-center sm:justify-end gap-1 min-w-0 text-[11px] text-slate-800">
                  <MapPin className="w-3 h-3 text-rose-500 shrink-0" />
                  <span className="font-semibold truncate">
                    {weather?.locationName || schoolCity || 'Tulungagung'}
                  </span>
                </div>
                <div className="flex items-center sm:justify-end gap-1.5 text-[10px] text-slate-500 mt-0.5 truncate">
                  {weather?.region && (
                    <span className="truncate hidden lg:inline">{weather.region}</span>
                  )}
                  {weather && (
                    <span
                      className="inline-flex items-center gap-1 font-mono tabular-nums text-slate-500 shrink-0"
                      title={`Kelembaban ${weather.humidity}% · Angin ${weather.windSpeed} km/j`}
                    >
                      {weather.region && <span aria-hidden="true" className="hidden lg:inline">·</span>}
                      <Droplets className="w-2.5 h-2.5 text-sky-500" />
                      {weather.humidity}%
                      <span aria-hidden="true">·</span>
                      <Wind className="w-2.5 h-2.5 text-slate-400" />
                      {weather.windSpeed}km/j
                    </span>
                  )}
                </div>
              </div>

              <div className="flex items-center gap-0.5 shrink-0">
                <button
                  type="button"
                  onClick={handleDetectGps}
                  disabled={detectingLocation}
                  title="Deteksi lokasi GPS perangkat saat ini"
                  aria-label="Deteksi lokasi GPS perangkat saat ini"
                  className="login-icon-btn p-1.5 rounded-lg text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 cursor-pointer disabled:opacity-50"
                >
                  <LocateFixed className={`w-3.5 h-3.5 ${detectingLocation ? 'animate-pulse text-indigo-600' : ''}`} />
                </button>
                <button
                  type="button"
                  onClick={() => void loadWeather(geoCoords)}
                  disabled={weatherLoading}
                  title="Perbarui data cuaca"
                  aria-label="Perbarui data cuaca"
                  className="login-icon-btn p-1.5 rounded-lg text-slate-500 hover:text-sky-700 hover:bg-sky-50 cursor-pointer disabled:opacity-50"
                >
                  <RefreshCw className={`w-3 h-3 ${weatherLoading ? 'animate-spin' : ''}`} />
                </button>
              </div>
            </div>
          </div>

          {weatherError && (
            <div className="mt-1.5 text-[10px] text-amber-700 font-medium">
              {weatherError}
            </div>
          )}
        </aside>

        {/* Widget Status Online Pengguna Portal (background putih polos, Auto Reload 5 Detik) */}
        <aside
          aria-label="Status Online Pengguna Portal"
          className="login-panel-in login-panel-delay-1 relative bg-white border border-slate-200/80 rounded-2xl shadow-xl shadow-slate-950/15 px-3.5 py-2.5 w-full md:w-[290px] lg:w-[318px] shrink-0 flex flex-col justify-center"
        >
          <div className="flex items-center justify-between gap-2 shrink-0">
            <div className="min-w-0">
              <div className="flex items-center gap-1.5 min-w-0">
                <span className="relative flex h-2 w-2 shrink-0">
                  <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75" />
                  <span className="relative inline-flex rounded-full h-2 w-2 bg-emerald-500" />
                </span>
                <span className="text-xs font-bold text-slate-900 truncate">
                  Status Online Portal
                </span>
                <span className="text-[11px] font-bold font-mono tabular-nums text-emerald-700 shrink-0">
                  ({totalOnlineCount})
                </span>
              </div>
              <div className="text-[10px] font-medium text-slate-500 mt-0.5 flex items-center gap-1.5 font-mono tabular-nums">
                <span className="text-indigo-700">Guru: {staffOnlineCount}</span>
                <span aria-hidden="true" className="text-slate-300">·</span>
                <span className="text-teal-700">Siswa: {studentOnlineCount}</span>
              </div>
            </div>

            <div className="flex items-center gap-0.5 shrink-0">
              <span
                className="text-[10px] font-mono tabular-nums font-semibold text-slate-400 mr-0.5"
                title="Memuat ulang otomatis setiap 5 detik"
              >
                {presenceCountdown}d
              </span>
              <button
                type="button"
                onClick={() => void loadPresence()}
                disabled={presenceLoading}
                title="Muat ulang status online sekarang"
                aria-label="Muat ulang status online sekarang"
                className="login-icon-btn p-1.5 rounded-lg text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 cursor-pointer disabled:opacity-50"
              >
                <RefreshCw className={`w-3 h-3 ${presenceLoading ? 'animate-spin' : ''}`} />
              </button>
              <button
                type="button"
                onClick={() => setPresenceModalOpen(true)}
                title="Buka daftar lengkap pengguna online"
                aria-label="Buka daftar lengkap pengguna online"
                className="login-icon-btn p-1.5 rounded-lg text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 cursor-pointer"
              >
                <Maximize2 className="w-3 h-3" />
              </button>
              <button
                type="button"
                onClick={() => setPresenceCollapsed((prev) => !prev)}
                title={presenceCollapsed ? 'Tampilkan daftar online' : 'Sembunyikan daftar online'}
                aria-label={presenceCollapsed ? 'Tampilkan daftar online' : 'Sembunyikan daftar online'}
                className="login-icon-btn p-1.5 rounded-lg text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 cursor-pointer"
              >
                {presenceCollapsed ? <ChevronDown className="w-3.5 h-3.5" /> : <ChevronUp className="w-3.5 h-3.5" />}
              </button>
            </div>
          </div>

          {!presenceCollapsed && (
            <div className="mt-2.5 pt-2.5 border-t border-slate-200/70 md:absolute md:right-0 md:top-[calc(100%+0.5rem)] md:mt-0 md:w-[318px] md:bg-white md:border md:border-slate-200/80 md:rounded-2xl md:shadow-2xl md:shadow-slate-950/20 md:p-3 md:z-40 flex flex-col max-h-[320px]">
              {/* Filter Tab Portal */}
              <div className="grid grid-cols-3 gap-1 bg-slate-100/80 p-0.5 rounded-lg shrink-0">
                <button
                  type="button"
                  onClick={() => setPresenceTab('all')}
                  className={`login-tab-btn px-1.5 py-1 rounded-md text-[10px] font-semibold cursor-pointer truncate ${
                    presenceTab === 'all'
                      ? 'bg-white text-slate-900 shadow-2xs'
                      : 'text-slate-600 hover:text-slate-900'
                  }`}
                >
                  Semua ({totalOnlineCount})
                </button>
                <button
                  type="button"
                  onClick={() => setPresenceTab('staff')}
                  className={`login-tab-btn px-1.5 py-1 rounded-md text-[10px] font-semibold cursor-pointer truncate ${
                    presenceTab === 'staff'
                      ? 'bg-white text-indigo-700 shadow-2xs'
                      : 'text-slate-600 hover:text-indigo-700'
                  }`}
                >
                  Guru ({staffOnlineCount})
                </button>
                <button
                  type="button"
                  onClick={() => setPresenceTab('student')}
                  className={`login-tab-btn px-1.5 py-1 rounded-md text-[10px] font-semibold cursor-pointer truncate ${
                    presenceTab === 'student'
                      ? 'bg-white text-teal-700 shadow-2xs'
                      : 'text-slate-600 hover:text-teal-700'
                  }`}
                >
                  Siswa ({studentOnlineCount})
                </button>
              </div>

              {(totalOnlineCount >= 4 || presenceQuery.trim() !== '') && (
                <div className="mt-1.5 relative shrink-0">
                  <Search className="w-3 h-3 text-slate-400 absolute left-2 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    type="text"
                    value={presenceQuery}
                    onChange={(e) => setPresenceQuery(e.target.value)}
                    placeholder="Cari akun online..."
                    aria-label="Cari akun online"
                    className="w-full pl-6 pr-6 py-1 text-[10px] bg-slate-50/90 border border-slate-200 rounded-md focus:outline-none focus:ring-1 focus:ring-indigo-500 text-slate-700 placeholder:text-slate-400"
                  />
                  {presenceQuery && (
                    <button
                      type="button"
                      onClick={() => setPresenceQuery('')}
                      aria-label="Bersihkan pencarian"
                      className="login-icon-btn absolute right-1.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                    >
                      <X className="w-2.5 h-2.5" />
                    </button>
                  )}
                </div>
              )}

              <div className="mt-2 space-y-2 flex-1 min-h-0 overflow-y-auto overscroll-contain portal-online-scroll pr-0.5">
                {/* Portal 1: Pengajar & Admin */}
                {(presenceTab === 'all' || presenceTab === 'staff') && (
                  <div className="rounded-lg bg-indigo-50/60 border border-indigo-100/90 p-2">
                    <div className="flex items-center justify-between gap-1.5 mb-1">
                      <span className="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-indigo-800">
                        <ShieldCheck className="w-3 h-3 text-indigo-600 shrink-0" />
                        Pengajar &amp; Admin
                      </span>
                      <span className="text-[10px] font-mono tabular-nums font-bold text-indigo-700">
                        {filteredPresenceStaff.length}
                        {normalizedPresenceQuery ? `/${staffOnlineCount}` : ''} aktif
                      </span>
                    </div>

                    {filteredPresenceStaff.length > 0 ? (
                      <ul
                        className={`space-y-1 overflow-y-auto overscroll-contain portal-online-scroll pr-1 ${
                          presenceTab === 'staff' ? 'max-h-48' : 'max-h-24'
                        }`}
                      >
                        {filteredPresenceStaff.map((u, idx) => {
                          const roleTag =
                            u.role === 'admin'
                              ? 'Admin'
                              : u.role === 'sekretaris'
                              ? 'Sekretaris'
                              : 'Guru';
                          return (
                            <li
                              key={`${u.name}-${u.role}-${idx}`}
                              title={u.activeMenuLabel ? `Sedang membuka: ${u.activeMenuLabel}` : undefined}
                              className="flex items-center justify-between gap-1.5 text-[11px] bg-white/90 rounded-md px-2 py-1 border border-indigo-100/70"
                            >
                              <span className="font-semibold text-slate-800 truncate">{u.name}</span>
                              <span className="text-[9px] font-semibold text-indigo-700 shrink-0">
                                {roleTag}
                              </span>
                            </li>
                          );
                        })}
                      </ul>
                    ) : (
                      <div className="text-[10px] text-slate-500 italic py-0.5">
                        {normalizedPresenceQuery ? 'Tidak ada hasil cocok' : 'Belum ada yang aktif'}
                      </div>
                    )}
                  </div>
                )}

                {/* Portal 2: Peserta Didik */}
                {(presenceTab === 'all' || presenceTab === 'student') && (
                  <div className="rounded-lg bg-teal-50/60 border border-teal-100/90 p-2">
                    <div className="flex items-center justify-between gap-1.5 mb-1">
                      <span className="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-teal-800">
                        <GraduationCap className="w-3 h-3 text-teal-600 shrink-0" />
                        Peserta Didik
                      </span>
                      <span className="text-[10px] font-mono tabular-nums font-bold text-teal-700">
                        {filteredPresenceStudent.length}
                        {normalizedPresenceQuery ? `/${studentOnlineCount}` : ''} aktif
                      </span>
                    </div>

                    {filteredPresenceStudent.length > 0 ? (
                      <ul
                        className={`space-y-1 overflow-y-auto overscroll-contain portal-online-scroll pr-1 ${
                          presenceTab === 'student' ? 'max-h-48' : 'max-h-24'
                        }`}
                      >
                        {filteredPresenceStudent.map((u, idx) => (
                          <li
                            key={`${u.name}-${u.className || ''}-${idx}`}
                            title={u.activeMenuLabel ? `Sedang membuka: ${u.activeMenuLabel}` : undefined}
                            className="flex items-center justify-between gap-1.5 text-[11px] bg-white/90 rounded-md px-2 py-1 border border-teal-100/70"
                          >
                            <span className="font-semibold text-slate-800 truncate">{u.name}</span>
                            {u.className && (
                              <span className="text-[9px] font-semibold text-teal-700 shrink-0">
                                {u.className}
                              </span>
                            )}
                          </li>
                        ))}
                      </ul>
                    ) : (
                      <div className="text-[10px] text-slate-500 italic py-0.5">
                        {normalizedPresenceQuery ? 'Tidak ada hasil cocok' : 'Belum ada yang aktif'}
                      </div>
                    )}
                  </div>
                )}
              </div>

              {totalOnlineCount > 3 && (
                <div className="mt-1.5 pt-1.5 border-t border-slate-200/70 flex items-center justify-between gap-2 shrink-0">
                  <span className="text-[9px] text-slate-500 truncate">
                    Gulir daftar untuk melihat semua
                  </span>
                  <button
                    type="button"
                    onClick={() => setPresenceModalOpen(true)}
                    className="login-btn-motion text-[10px] font-semibold text-indigo-700 hover:text-indigo-900 hover:underline cursor-pointer shrink-0"
                  >
                    Lihat Semua ({totalOnlineCount})
                  </button>
                </div>
              )}
            </div>
          )}
        </aside>
      </div>

      {/* Main Split Showcase Card */}
      <main className="relative z-10 w-full max-w-[940px] login-panel-in login-panel-delay-1">
        <div className="rounded-3xl overflow-hidden shadow-2xl shadow-slate-950/35 border border-white/30 bg-white/95 backdrop-blur-xl">
          {/* Flowing Animated Color Spectrum Bar */}
          <div aria-hidden="true" className="h-1.5 w-full login-color-bar" />

          <div className="grid grid-cols-1 lg:grid-cols-12 items-stretch">
            {/* LEFT COLUMN: Identitas Sekolah dengan Animasi Warna */}
            <section className="lg:col-span-5 relative overflow-hidden login-identity-surface login-shine-overlay text-white p-6 sm:p-7 flex flex-col justify-between gap-6">
              {/* Contrast scrim for guaranteed WCAG legibility across all color frames */}
              <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 bg-gradient-to-b from-slate-950/30 via-slate-950/20 to-slate-950/48"
              />
              <div
                aria-hidden="true"
                className="pointer-events-none absolute -top-16 -right-14 w-52 h-52 rounded-full bg-amber-300/25 blur-3xl login-blob-a"
              />
              <div
                aria-hidden="true"
                className="pointer-events-none absolute -bottom-16 -left-14 w-56 h-56 rounded-full bg-cyan-300/25 blur-3xl login-blob-b"
              />

              {/* Top Brand Kicker */}
              <div className="relative z-10 flex items-center justify-between gap-2 text-[11px] font-semibold text-white/90">
                <span className="truncate">{activeSettings.appName || 'RuangKelas'}</span>
                <span className="text-white/70 shrink-0">{schoolCity || 'Tulungagung'}</span>
              </div>

              {/* Center School Emblem & Animated Color School Identity */}
              <div className="relative z-10 flex flex-col items-center text-center space-y-4 my-auto py-2">
                <div className="login-logo-orbit p-1 rounded-[24px] shadow-2xl shadow-slate-950/40">
                  <div className="login-logo-inner w-20 h-20 sm:w-24 sm:h-24 rounded-[20px] bg-white p-2 flex items-center justify-center overflow-hidden">
                    {showLogoImage ? (
                      <img
                        src={resolvedLogoUrl}
                        alt={`Logo ${activeSettings.schoolName}`}
                        referrerPolicy="no-referrer"
                        onError={() => setFailedLogoUrl(resolvedLogoUrl)}
                        className="w-full h-full object-contain rounded-xl"
                      />
                    ) : (
                      <div className="w-full h-full rounded-xl bg-gradient-to-br from-indigo-600 via-violet-600 to-teal-500 text-white flex items-center justify-center">
                        <GraduationCap className="w-10 h-10" />
                      </div>
                    )}
                  </div>
                </div>

                <div className="space-y-2 max-w-xs">
                  <h1 className="font-display text-xl sm:text-2xl font-extrabold tracking-tight leading-tight login-color-title text-balance drop-shadow-sm">
                    {activeSettings.schoolName}
                  </h1>
                  <div className="mx-auto h-0.5 w-16 rounded-full login-color-bar opacity-90" />
                  <p className="text-xs sm:text-[13px] text-white/92 font-medium leading-relaxed">
                    {activeSettings.schoolTagline}
                  </p>
                </div>
              </div>

              {/* Bottom Real Summary Figures (unboxed clean metadata) */}
              <div className="relative z-10 pt-4 border-t border-white/25 space-y-2.5">
                <div className="grid grid-cols-3 gap-2 text-center">
                  <div>
                    <div className="font-mono tabular-nums text-lg font-extrabold text-white leading-none">
                      {classes.length}
                    </div>
                    <div className="text-[10px] text-white/80 font-medium mt-1">Kelas</div>
                  </div>
                  <div className="border-x border-white/20">
                    <div className="font-mono tabular-nums text-lg font-extrabold text-white leading-none">
                      {activeStudentsCount}
                    </div>
                    <div className="text-[10px] text-white/80 font-medium mt-1">Siswa Aktif</div>
                  </div>
                  <div>
                    <div className="font-mono tabular-nums text-lg font-extrabold text-white leading-none">
                      {totalOnlineCount}
                    </div>
                    <div className="text-[10px] text-white/80 font-medium mt-1">Online</div>
                  </div>
                </div>
                <p className="text-center text-[10px] font-medium text-white/75 tracking-wide">
                  Portal Pengajar · Portal Peserta Didik
                </p>
              </div>
            </section>

            {/* RIGHT COLUMN: Form Login Portal */}
            <section className="lg:col-span-7 flex flex-col bg-white">
              {/* Animated Colorful Portal Header */}
              <div
                className={`relative px-5 py-4 sm:px-6 text-white overflow-hidden transition-all duration-300 ${
                  activePortal === 'staff' ? 'login-banner-staff' : 'login-banner-student'
                }`}
              >
                <div
                  aria-hidden="true"
                  className="pointer-events-none absolute -right-8 -top-10 w-32 h-32 rounded-full bg-white/15 login-blob-a"
                />
                <div className="relative z-10 flex items-center gap-3">
                  <div className="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs text-white flex items-center justify-center shrink-0">
                    {activePortal === 'staff' ? (
                      <ShieldCheck className="w-5 h-5" />
                    ) : (
                      <BookOpenCheck className="w-5 h-5" />
                    )}
                  </div>
                  <div className="min-w-0">
                    <p className="text-[11px] font-medium text-white/85 truncate">
                      {activePortal === 'staff'
                        ? 'Akses Terproteksi · Staf & Admin'
                        : requiresStudentPassword
                        ? 'Akses Terproteksi · Kata Sandi'
                        : 'Masuk Langsung · Tanpa Sandi'}
                    </p>
                    <h2 className="font-display text-base sm:text-lg font-extrabold text-white leading-tight truncate">
                      {activePortal === 'staff'
                        ? 'Portal Pengajar & Admin'
                        : 'Portal Peserta Didik'}
                    </h2>
                  </div>
                </div>
              </div>

              <div className="p-5 sm:p-6 flex-1 flex flex-col">
                {/* Motion-Animated Segmented Portal Switcher */}
                <div
                  role="tablist"
                  aria-label="Pilih Portal Login"
                  className="grid grid-cols-2 gap-1.5 p-1.5 rounded-2xl bg-slate-100 border border-slate-200/80 mb-4"
                >
                  <button
                    type="button"
                    id="portal-tab-staff"
                    role="tab"
                    aria-selected={activePortal === 'staff'}
                    aria-controls="portal-panel-staff"
                    onClick={() => setActivePortal('staff')}
                    className={`login-tab-btn flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl text-left cursor-pointer ${
                      activePortal === 'staff'
                        ? 'login-tab-btn-active bg-gradient-to-r from-indigo-600 via-violet-600 to-blue-600 text-white shadow-md shadow-indigo-500/30'
                        : 'text-slate-600 hover:text-indigo-700 hover:bg-indigo-50/80'
                    }`}
                  >
                    <ShieldCheck className="tab-icon w-4 h-4 shrink-0" />
                    <span className="min-w-0 leading-tight">
                      <span className="block text-xs font-bold truncate">Pengajar &amp; Admin</span>
                      <span
                        className={`block text-[10px] truncate ${
                          activePortal === 'staff' ? 'text-indigo-100' : 'text-slate-400'
                        }`}
                      >
                        Admin · Guru · Sekretaris
                      </span>
                    </span>
                  </button>

                  <button
                    type="button"
                    id="portal-tab-student"
                    role="tab"
                    aria-selected={activePortal === 'student'}
                    aria-controls="portal-panel-student"
                    onClick={() => setActivePortal('student')}
                    className={`login-tab-btn flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl text-left cursor-pointer ${
                      activePortal === 'student'
                        ? 'login-tab-btn-active bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500 text-white shadow-md shadow-teal-500/30'
                        : 'text-slate-600 hover:text-teal-700 hover:bg-teal-50/80'
                    }`}
                  >
                    <BookOpenCheck className="tab-icon w-4 h-4 shrink-0" />
                    <span className="min-w-0 leading-tight">
                      <span className="block text-xs font-bold truncate">Peserta Didik</span>
                      <span
                        className={`block text-[10px] truncate ${
                          activePortal === 'student' ? 'text-emerald-100' : 'text-slate-400'
                        }`}
                      >
                        Akun Siswa
                      </span>
                    </span>
                  </button>
                </div>

                {activePortal === 'staff' ? (
                  /* PANEL 1: PENGAJAR & ADMIN */
                  <div
                    id="portal-panel-staff"
                    role="tabpanel"
                    aria-labelledby="portal-tab-staff"
                    className="flex-1 flex flex-col login-panel-in"
                  >
                    <p className="text-xs text-slate-600 leading-snug mb-3.5">
                      Masuk menggunakan akun administrator, guru, atau sekretaris kelas untuk mengelola sistem sekolah.
                    </p>

                    {error && (
                      <div className="mb-3 p-2.5 bg-rose-50 border border-rose-200 rounded-xl text-xs font-medium text-rose-700">
                        {error}
                      </div>
                    )}

                    <form onSubmit={handleStaffLogin} className="flex-1 flex flex-col justify-between space-y-4">
                      <div className="space-y-3">
                        <div>
                          <label className="block text-xs font-semibold text-slate-700 mb-1">
                            Username / ID Pengguna
                          </label>
                          <div className="relative">
                            <User className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                              type="text"
                              required
                              autoComplete="username"
                              value={username}
                              onChange={(e) => setUsername(e.target.value)}
                              placeholder="admin, guru, atau sekretaris"
                              className="w-full pl-9 pr-3 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-slate-50/70 focus:bg-white transition-colors"
                            />
                          </div>
                        </div>

                        <div>
                          <label className="block text-xs font-semibold text-slate-700 mb-1">
                            Kata Sandi
                          </label>
                          <div className="relative">
                            <Lock className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                              type={showPassword ? 'text' : 'password'}
                              required
                              autoComplete="current-password"
                              value={password}
                              onChange={(e) => setPassword(e.target.value)}
                              placeholder="Masukkan kata sandi"
                              className="w-full pl-9 pr-10 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-slate-50/70 focus:bg-white transition-colors"
                            />
                            <button
                              type="button"
                              onClick={() => setShowPassword((prev) => !prev)}
                              aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'}
                              className="login-icon-btn absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                            >
                              {showPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                            </button>
                          </div>
                        </div>

                        <div className="pt-2.5 border-t border-slate-100 space-y-2">
                          <div className="text-[11px] font-semibold text-slate-500">
                            Akun Standar Default
                          </div>
                          <div className="grid grid-cols-1 gap-1.5">
                            <div className="flex items-center justify-between gap-2 text-xs text-slate-700">
                              <span className="truncate">
                                Admin: <code className="font-mono font-semibold text-indigo-700">admin</code> /{' '}
                                <code className="font-mono font-semibold text-indigo-700">admin</code>
                              </span>
                              <button
                                type="button"
                                onClick={() => fillStandardAccount('admin', 'admin')}
                                className="login-btn-motion login-btn-quick px-3 py-1.5 text-[11px] font-bold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:shadow-md hover:shadow-indigo-500/25 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
                              >
                                Isi Admin
                              </button>
                            </div>
                            <div className="flex items-center justify-between gap-2 text-xs text-slate-700">
                              <span className="truncate">
                                Pengajar: <code className="font-mono font-semibold text-sky-700">guru</code> /{' '}
                                <code className="font-mono font-semibold text-sky-700">guru123</code>
                              </span>
                              <button
                                type="button"
                                onClick={() => fillStandardAccount('guru', 'guru123')}
                                className="login-btn-motion login-btn-quick px-3 py-1.5 text-[11px] font-bold text-white bg-gradient-to-r from-sky-600 to-blue-600 hover:shadow-md hover:shadow-sky-500/25 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
                              >
                                Isi Guru
                              </button>
                            </div>
                            <div className="flex items-center justify-between gap-2 text-xs text-slate-700">
                              <span className="truncate">
                                Sekretaris: <code className="font-mono font-semibold text-teal-700">sekretaris</code> /{' '}
                                <code className="font-mono font-semibold text-teal-700">sekretaris123</code>
                              </span>
                              <button
                                type="button"
                                onClick={() => fillStandardAccount('sekretaris', 'sekretaris123')}
                                className="login-btn-motion login-btn-quick px-3 py-1.5 text-[11px] font-bold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:shadow-md hover:shadow-teal-500/25 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
                              >
                                Isi Sekretaris
                              </button>
                            </div>
                          </div>
                        </div>
                      </div>

                      <button
                        type="submit"
                        disabled={loading}
                        className="login-btn-primary w-full py-3 px-5 bg-gradient-to-r from-indigo-600 via-violet-600 to-blue-600 hover:shadow-xl hover:shadow-indigo-500/35 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/25 disabled:opacity-50 cursor-pointer flex items-center justify-center gap-2 whitespace-nowrap"
                      >
                        <KeyRound className="btn-icon-lead w-4 h-4 shrink-0" />
                        <span>{loading ? 'Memeriksa Akun...' : 'Masuk Pengajar & Admin'}</span>
                        <ArrowRight className="btn-icon-trail w-4 h-4 shrink-0" />
                      </button>
                    </form>
                  </div>
                ) : (
                  /* PANEL 2: PESERTA DIDIK */
                  <div
                    id="portal-panel-student"
                    role="tabpanel"
                    aria-labelledby="portal-tab-student"
                    className="flex-1 flex flex-col login-panel-in"
                  >
                    <p className="text-xs text-slate-600 leading-snug mb-3.5">
                      {requiresStudentPassword
                        ? 'Pilih kelas atau nama peserta didik dan masukkan kata sandi akun siswa untuk membuka layanan kelas, rapor, dan ruang aspirasi.'
                        : 'Masuk menggunakan akun siswa tanpa kata sandi untuk membuka layanan kelas, rapor, dan ruang aspirasi.'}
                    </p>

                    {studentError && (
                      <div className="mb-3 p-2.5 bg-rose-50 border border-rose-200 rounded-xl text-xs font-medium text-rose-700">
                        {studentError}
                      </div>
                    )}

                    <form onSubmit={handleStudentPortalEnter} className="flex-1 flex flex-col justify-between space-y-4">
                      <div className="space-y-3">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                          <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">
                              1. Kelas Tingkat
                            </label>
                            <select
                              value={effectiveGradeLevel}
                              onChange={(e) => {
                                setSelectedGradeLevel(e.target.value);
                                setSelectedClassId('');
                                setSelectedStudentId('');
                                setSelectedPortalAccountId('');
                                setStudentError('');
                              }}
                              disabled={loadingData || classes.length === 0}
                              className="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 bg-slate-50/70 focus:bg-white transition-colors"
                            >
                              {gradeLevelOptions.map((gl) => (
                                <option key={gl} value={gl}>
                                  {gl}
                                </option>
                              ))}
                            </select>
                          </div>

                          <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">
                              2. Pilih Kelas
                            </label>
                            <select
                              value={effectiveClassId}
                              onChange={(e) => {
                                setSelectedClassId(e.target.value);
                                setSelectedStudentId('');
                                setSelectedPortalAccountId('');
                                setStudentError('');
                              }}
                              disabled={loadingData || filteredClasses.length === 0}
                              className="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 bg-slate-50/70 focus:bg-white transition-colors"
                            >
                              {filteredClasses.length === 0 ? (
                                <option value="">
                                  {loadingData ? 'Memuat kelas...' : 'Belum ada kelas'}
                                </option>
                              ) : (
                                filteredClasses.map((cls) => (
                                  <option key={cls.id} value={cls.id}>
                                    {cls.name} ({cls.gradeLevel})
                                  </option>
                                ))
                              )}
                            </select>
                          </div>
                        </div>

                        <div>
                          <label className="block text-xs font-semibold text-slate-700 mb-1">
                            3. Nama Peserta Didik <span className="font-normal text-slate-400">(opsional)</span>
                          </label>
                          <select
                            value={selectedStudent?.id || ''}
                            onChange={(e) => {
                              setSelectedStudentId(e.target.value);
                              setSelectedPortalAccountId('');
                              setStudentError('');
                            }}
                            disabled={loadingData || classStudents.length === 0}
                            className="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 bg-slate-50/70 focus:bg-white transition-colors"
                          >
                            <option value="">
                              {loadingData
                                ? 'Memuat daftar peserta didik...'
                                : classStudents.length === 0
                                ? 'Belum ada siswa terdaftar'
                                : 'Masuk sebagai Kelas (atau pilih nama)'}
                            </option>
                            {classStudents.map((stu) => (
                              <option key={stu.id} value={stu.id}>
                                {stu.name} — NIS {stu.nis}
                              </option>
                            ))}
                          </select>
                        </div>

                        {requiresStudentPassword && matchedPortalAccount && (
                          <div>
                            <div className="flex items-center justify-between gap-2 mb-1">
                              <label className="block text-xs font-semibold text-slate-700">
                                4. Kata Sandi Portal
                              </label>
                              <span className="text-[11px] font-mono font-semibold text-teal-700">
                                Akun: {matchedPortalAccount.username}
                              </span>
                            </div>
                            <div className="relative">
                              <Lock className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                              <input
                                type={showStudentPassword ? 'text' : 'password'}
                                required
                                autoComplete="current-password"
                                value={studentPassword}
                                onChange={(e) => {
                                  setStudentPassword(e.target.value);
                                  if (studentError) setStudentError('');
                                }}
                                placeholder="Masukkan kata sandi portal"
                                className="w-full pl-9 pr-10 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 bg-slate-50/70 focus:bg-white transition-colors"
                              />
                              <button
                                type="button"
                                onClick={() => setShowStudentPassword((prev) => !prev)}
                                aria-label={showStudentPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'}
                                className="login-icon-btn absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-lg text-slate-400 hover:text-teal-600 hover:bg-teal-50 cursor-pointer"
                              >
                                {showStudentPassword ? (
                                  <EyeOff className="w-4 h-4" />
                                ) : (
                                  <Eye className="w-4 h-4" />
                                )}
                              </button>
                            </div>
                          </div>
                        )}

                        {matchedPortalAccount?.lockLoginSelection && (
                          <div className="flex items-start gap-2 bg-amber-50/90 border border-amber-200 rounded-xl px-3 py-2 text-[11px] text-amber-900">
                            <Lock className="w-3.5 h-3.5 text-amber-600 shrink-0 mt-0.5" />
                            <span>
                              <strong>Mode Terkunci:</strong>{' '}
                              {selectedStudent
                                ? `Tingkat, Kelas (${activeClass?.name || 'terpilih'}), dan identitas ${selectedStudent.name} akan dikunci setelah masuk.`
                                : activeClass
                                ? `Pilihan Tingkat dan Kelas ${activeClass.name} akan dikunci setelah masuk.`
                                : 'Pilihan kelas/siswa dari menu login akan dikunci setelah masuk.'}
                            </span>
                          </div>
                        )}
                      </div>

                      <button
                        type="submit"
                        disabled={studentLoading}
                        className="login-btn-primary w-full py-3 px-5 bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500 hover:shadow-xl hover:shadow-teal-500/35 text-white font-bold text-sm rounded-xl shadow-lg shadow-teal-500/25 disabled:opacity-50 cursor-pointer flex items-center justify-center gap-2 whitespace-nowrap"
                      >
                        <GraduationCap className="btn-icon-lead w-4 h-4 shrink-0" />
                        <span className="truncate">
                          {studentLoading
                            ? 'Memeriksa Sandi...'
                            : selectedStudent
                            ? `Masuk sebagai ${selectedStudent.name.split(' ')[0]}`
                            : activeClass
                            ? `Masuk Portal ${activeClass.name}`
                            : 'Masuk Portal Peserta Didik'}
                        </span>
                        <ArrowRight className="btn-icon-trail w-4 h-4 shrink-0" />
                      </button>
                    </form>
                  </div>
                )}
              </div>
            </section>
          </div>
        </div>
      </main>

      {/* Modal Daftar Lengkap Status Online Portal (Scrollable untuk banyak akun) */}
      {presenceModalOpen && (
        <div
          className="fixed inset-0 z-50 bg-slate-900/45 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
          role="dialog"
          aria-modal="true"
          aria-labelledby="presence-modal-title"
          onClick={(e) => {
            if (e.target === e.currentTarget) setPresenceModalOpen(false);
          }}
        >
          <div className="w-full max-w-2xl bg-white rounded-2xl border border-indigo-100 shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
            <div className="px-4 py-3 border-b border-slate-200/80 flex items-center justify-between gap-3 bg-gradient-to-r from-indigo-50/70 via-white to-teal-50/70 shrink-0">
              <div className="flex items-center gap-2 min-w-0">
                <div className="w-8 h-8 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shrink-0">
                  <Users className="w-4 h-4" />
                </div>
                <div className="min-w-0">
                  <div className="flex items-center gap-2">
                    <h2 id="presence-modal-title" className="text-sm font-bold text-slate-900 truncate">
                      Status Online Portal
                    </h2>
                    <span className="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-[11px] font-bold font-mono tabular-nums text-emerald-700 shrink-0">
                      {totalOnlineCount} aktif
                    </span>
                  </div>
                  <p className="text-[11px] text-slate-500 truncate">
                    Pembaruan otomatis setiap 5 detik · Daftar dapat digulir
                  </p>
                </div>
              </div>

              <div className="flex items-center gap-1.5 shrink-0">
                <span className="text-[10px] font-mono tabular-nums font-semibold text-slate-400">
                  {presenceCountdown}d
                </span>
                <button
                  type="button"
                  onClick={() => void loadPresence()}
                  disabled={presenceLoading}
                  title="Muat ulang status online"
                  aria-label="Muat ulang status online"
                  className="p-1.5 rounded-lg text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 transition-colors cursor-pointer disabled:opacity-50"
                >
                  <RefreshCw className={`w-3.5 h-3.5 ${presenceLoading ? 'animate-spin' : ''}`} />
                </button>
                <button
                  type="button"
                  onClick={() => setPresenceModalOpen(false)}
                  title="Tutup daftar"
                  aria-label="Tutup daftar"
                  className="p-1.5 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors cursor-pointer"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
            </div>

            <div className="px-4 py-2.5 border-b border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shrink-0">
              <div className="grid grid-cols-3 gap-1 bg-slate-200/60 p-0.5 rounded-lg">
                <button
                  type="button"
                  onClick={() => setPresenceTab('all')}
                  className={`px-2.5 py-1 rounded-md text-[11px] font-semibold transition-colors cursor-pointer whitespace-nowrap ${
                    presenceTab === 'all'
                      ? 'bg-white text-slate-900 shadow-2xs'
                      : 'text-slate-600 hover:text-slate-900'
                  }`}
                >
                  Semua ({totalOnlineCount})
                </button>
                <button
                  type="button"
                  onClick={() => setPresenceTab('staff')}
                  className={`px-2.5 py-1 rounded-md text-[11px] font-semibold transition-colors cursor-pointer whitespace-nowrap ${
                    presenceTab === 'staff'
                      ? 'bg-white text-indigo-700 shadow-2xs'
                      : 'text-slate-600 hover:text-indigo-700'
                  }`}
                >
                  Pengajar ({staffOnlineCount})
                </button>
                <button
                  type="button"
                  onClick={() => setPresenceTab('student')}
                  className={`px-2.5 py-1 rounded-md text-[11px] font-semibold transition-colors cursor-pointer whitespace-nowrap ${
                    presenceTab === 'student'
                      ? 'bg-white text-teal-700 shadow-2xs'
                      : 'text-slate-600 hover:text-teal-700'
                  }`}
                >
                  Siswa ({studentOnlineCount})
                </button>
              </div>

              <div className="relative sm:w-64">
                <Search className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                  type="text"
                  value={presenceQuery}
                  onChange={(e) => setPresenceQuery(e.target.value)}
                  placeholder="Cari nama, peran, kelas..."
                  aria-label="Cari nama, peran, atau kelas"
                  className="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-800"
                />
                {presenceQuery && (
                  <button
                    type="button"
                    onClick={() => setPresenceQuery('')}
                    aria-label="Bersihkan pencarian"
                    className="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                  >
                    <X className="w-3.5 h-3.5" />
                  </button>
                )}
              </div>
            </div>

            <div className="p-4 flex-1 min-h-0 overflow-y-auto overscroll-contain portal-online-scroll space-y-4">
              {(presenceTab === 'all' || presenceTab === 'staff') && (
                <div className="rounded-xl bg-indigo-50/50 border border-indigo-100 p-3">
                  <div className="flex items-center justify-between gap-2 mb-2">
                    <span className="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-indigo-800">
                      <ShieldCheck className="w-3.5 h-3.5 text-indigo-600 shrink-0" />
                      Portal Pengajar &amp; Admin
                    </span>
                    <span className="text-xs font-mono tabular-nums font-bold text-indigo-700">
                      {filteredPresenceStaff.length} aktif
                    </span>
                  </div>

                  {filteredPresenceStaff.length > 0 ? (
                    <ul className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                      {filteredPresenceStaff.map((u, idx) => {
                        const roleTag =
                          u.role === 'admin'
                            ? 'Admin'
                            : u.role === 'sekretaris'
                            ? 'Sekretaris'
                            : 'Guru';
                        return (
                          <li
                            key={`modal-staff-${u.name}-${u.role}-${idx}`}
                            className="flex items-center justify-between gap-2 bg-white rounded-lg px-2.5 py-2 border border-indigo-100/80 shadow-2xs"
                          >
                            <div className="min-w-0">
                              <div className="flex items-center gap-1.5 min-w-0">
                                <span className="w-2 h-2 rounded-full bg-emerald-500 shrink-0" />
                                <span className="text-xs font-semibold text-slate-800 truncate">
                                  {u.name}
                                </span>
                              </div>
                              {u.activeMenuLabel && (
                                <div className="text-[10px] text-slate-500 truncate pl-3.5 mt-0.5">
                                  {u.activeMenuLabel}
                                </div>
                              )}
                            </div>
                            <span className="text-[10px] font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded shrink-0">
                              {roleTag}
                            </span>
                          </li>
                        );
                      })}
                    </ul>
                  ) : (
                    <div className="text-xs text-slate-500 italic py-1">
                      {normalizedPresenceQuery
                        ? 'Tidak ada akun pengajar/admin yang cocok.'
                        : 'Belum ada pengguna yang aktif di portal ini.'}
                    </div>
                  )}
                </div>
              )}

              {(presenceTab === 'all' || presenceTab === 'student') && (
                <div className="rounded-xl bg-teal-50/50 border border-teal-100 p-3">
                  <div className="flex items-center justify-between gap-2 mb-2">
                    <span className="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-teal-800">
                      <GraduationCap className="w-3.5 h-3.5 text-teal-600 shrink-0" />
                      Portal Peserta Didik
                    </span>
                    <span className="text-xs font-mono tabular-nums font-bold text-teal-700">
                      {filteredPresenceStudent.length} aktif
                    </span>
                  </div>

                  {filteredPresenceStudent.length > 0 ? (
                    <ul className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                      {filteredPresenceStudent.map((u, idx) => (
                        <li
                          key={`modal-student-${u.name}-${u.className || ''}-${idx}`}
                          className="flex items-center justify-between gap-2 bg-white rounded-lg px-2.5 py-2 border border-teal-100/80 shadow-2xs"
                        >
                          <div className="min-w-0">
                            <div className="flex items-center gap-1.5 min-w-0">
                              <span className="w-2 h-2 rounded-full bg-teal-500 shrink-0" />
                              <span className="text-xs font-semibold text-slate-800 truncate">
                                {u.name}
                              </span>
                            </div>
                            {u.activeMenuLabel && (
                              <div className="text-[10px] text-slate-500 truncate pl-3.5 mt-0.5">
                                {u.activeMenuLabel}
                              </div>
                            )}
                          </div>
                          {u.className && (
                            <span className="text-[10px] font-semibold text-teal-700 bg-teal-50 px-2 py-0.5 rounded shrink-0">
                              {u.className}
                            </span>
                          )}
                        </li>
                      ))}
                    </ul>
                  ) : (
                    <div className="text-xs text-slate-500 italic py-1">
                      {normalizedPresenceQuery
                        ? 'Tidak ada akun peserta didik yang cocok.'
                        : 'Belum ada peserta didik yang aktif di portal ini.'}
                    </div>
                  )}
                </div>
              )}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
