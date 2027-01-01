import React, { useEffect, useState } from 'react';
import { formatDateDDMMYYYY } from '../../../utils/dateFormat.ts';
import {
  Activity,
  ArrowRight,
  BarChart3,
  BookOpen,
  Calendar,
  CalendarCheck,
  CheckCircle2,
  ClipboardList,
  Clock,
  DoorOpen,
  ExternalLink,
  FileText,
  FolderOpen,
  GraduationCap,
  IdCard,
  ImagePlus,
  KeyRound,
  Lock,
  LogOut,
  Megaphone,
  MessageSquare,
  Play,
  Printer,
  RefreshCw,
  RotateCcw,
  ShieldAlert,
  Sparkles,
  Trophy,
  UserCheck,
  Users,
  X,
} from 'lucide-react';
import { api } from '../../../api';
import type { MediaLibraryItem } from '../../../types';
import { readAndResizeImageFile, resolveMediaAssetUrl } from '../../../utils/loginDefaults';
import type { AuthSession, Cbt2Database } from '../../types/cbt2';
import { apiFetch } from '../../lib/api';
import {
  CBT2_DRIVE_FOLDER_ID,
  getDefaultStudentAvatar,
  resolveStudentProfilePhoto,
} from '../../lib/studentPhoto';
import {
  formatShortDateId,
  getActiveStudentJadwal,
  getJadwalPhase,
  getMatchingBankClasses,
  getTodayLocalIso,
} from '../../lib/jadwalSync';

interface DashboardViewProps {
  session: AuthSession;
  db: Cbt2Database;
  onNavigate: (route: string) => void;
  onRefresh: () => Promise<void>;
  isClassAccount?: boolean;
  accountLabel?: string;
  onLogout?: () => void;
}

function useLiveClock() {
  const [now, setNow] = useState(() => new Date());
  useEffect(() => {
    const id = setInterval(() => setNow(new Date()), 1000);
    return () => clearInterval(id);
  }, []);
  const timeText = now.toLocaleTimeString('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  });
  const dateText = formatDateDDMMYYYY(now);
  return {
    timeText,
    dateText,
    todayIso: getTodayLocalIso(now),
  };
}

function getGreeting(): string {
  const hour = new Date().getHours();
  if (hour < 11) return 'Selamat Pagi';
  if (hour < 15) return 'Selamat Siang';
  if (hour < 18) return 'Selamat Sore';
  return 'Selamat Malam';
}

const BAR_COLORS = [
  'from-sky-400 via-cyan-400 to-teal-400',
  'from-teal-400 via-emerald-400 to-cyan-400',
  'from-indigo-400 via-sky-400 to-cyan-400',
  'from-cyan-400 via-sky-400 to-indigo-400',
  'from-emerald-400 via-teal-400 to-sky-400',
  'from-blue-400 via-indigo-400 to-teal-400',
];

export const DashboardView: React.FC<DashboardViewProps> = ({
  session,
  db,
  onNavigate,
  onRefresh,
  isClassAccount = false,
  accountLabel,
  onLogout,
}) => {
  const { timeText, dateText, todayIso } = useLiveClock();
  const [refreshingToken, setRefreshingToken] = useState(false);
  const [syncingJadwal, setSyncingJadwal] = useState(false);
  const [selectedJadwalId, setSelectedJadwalId] = useState<string>('ALL');
  const [photoModalOpen, setPhotoModalOpen] = useState(false);
  const [mediaDriveFolderId, setMediaDriveFolderId] = useState(CBT2_DRIVE_FOLDER_ID);
  const [mediaItems, setMediaItems] = useState<MediaLibraryItem[]>([]);
  const [mediaLoading, setMediaLoading] = useState(false);
  const [mediaSaving, setMediaSaving] = useState(false);
  const [mediaUploading, setMediaUploading] = useState(false);
  const [mediaError, setMediaError] = useState('');
  const [mediaNotice, setMediaNotice] = useState('');
  const [photoToast, setPhotoToast] = useState('');

  const loadStudentMediaLibrary = async () => {
    setMediaLoading(true);
    setMediaError('');
    setMediaNotice('');
    try {
      const res = await api.getMediaLibrary();
      setMediaItems(res.items || []);
      if (res.driveFolderId) setMediaDriveFolderId(res.driveFolderId);
      if (res.message) setMediaNotice(res.message);
    } catch (err) {
      setMediaError(
        err instanceof Error ? err.message : 'Gagal memuat folder Google Drive tersimpan.'
      );
    } finally {
      setMediaLoading(false);
    }
  };

  const openStudentPhotoModal = () => {
    setPhotoModalOpen(true);
    void loadStudentMediaLibrary();
  };

  const saveStudentPhoto = async (url: string) => {
    if (mediaSaving) return;
    setMediaSaving(true);
    setMediaError('');
    try {
      await apiFetch('/api/siswa/foto', {
        method: 'POST',
        body: JSON.stringify({ foto: url }),
      });
      await onRefresh();
      setPhotoModalOpen(false);
      setPhotoToast(
        url
          ? 'Foto profil siswa dari Google Drive berhasil disimpan.'
          : 'Foto profil siswa dikembalikan ke default.'
      );
      window.setTimeout(() => setPhotoToast(''), 3500);
    } catch (err) {
      setMediaError(err instanceof Error ? err.message : 'Gagal menyimpan foto profil siswa.');
    } finally {
      setMediaSaving(false);
    }
  };

  const handleStudentMediaUpload = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setMediaUploading(true);
    setMediaError('');
    try {
      const resized = await readAndResizeImageFile(file, {
        maxWidth: 800,
        maxHeight: 1000,
        preserveAlpha: false,
      });
      const uploaded = await api.uploadMediaImage({
        filename: file.name,
        dataUrl: resized,
        category: 'umum',
      });
      if (uploaded?.item?.url) {
        await saveStudentPhoto(uploaded.item.url);
      } else {
        await loadStudentMediaLibrary();
      }
    } catch (err) {
      setMediaError(err instanceof Error ? err.message : 'Gagal mengunggah gambar ke Google Drive.');
    } finally {
      setMediaUploading(false);
    }
  };

  const handleSyncJadwal = async () => {
    setSyncingJadwal(true);
    try {
      await onRefresh();
    } finally {
      setSyncingJadwal(false);
    }
  };

  const activeTp = db.master_tp.find((t) => t.active === 1);
  const activeSmt = db.master_smt.find((s) => s.active === 1);
  const activeJadwal = db.cbt_jadwal.filter((j) => j.status === 1);

  const handleRegenerateToken = async () => {
    setRefreshingToken(true);
    try {
      await apiFetch('/api/cbt/token', {
        method: 'POST',
        body: JSON.stringify({ regenerate: true }),
      });
      await onRefresh();
    } finally {
      setRefreshingToken(false);
    }
  };

  // --- SISWA & AKUN KELAS DASHBOARD ---
  if (session.role === 'siswa' || isClassAccount) {
    const siswa = session.role === 'siswa' ? session.siswa : undefined;
    const liveSiswaRow = siswa
      ? db.master_siswa.find((s) => s.id_siswa === siswa.id_siswa)
      : undefined;
    const currentRawPhoto = (liveSiswaRow?.foto ?? siswa?.foto ?? '').trim();
    const studentPhotoUrl = resolveStudentProfilePhoto(
      currentRawPhoto,
      liveSiswaRow?.jenis_kelamin ?? siswa?.jenis_kelamin,
      db.cbt_kop_kartu
    );
    const defaultStudentAvatar = getDefaultStudentAvatar(
      liveSiswaRow?.jenis_kelamin ?? siswa?.jenis_kelamin
    );
    const myJadwal = getActiveStudentJadwal(db, siswa);
    const validJadwalIds = new Set(db.cbt_jadwal.map((j) => j.id_jadwal));
    const myFinishedCount = db.cbt_durasi_siswa.filter(
      (d) => d.id_siswa === siswa?.id_siswa && d.status === 2 && validJadwalIds.has(d.id_jadwal)
    ).length;
    const myRunningCount = db.cbt_durasi_siswa.filter(
      (d) => d.id_siswa === siswa?.id_siswa && d.status === 1 && validJadwalIds.has(d.id_jadwal)
    ).length;
    const myAvgNilai = (() => {
      const list = db.cbt_nilai.filter((n) => {
        if (n.id_siswa !== siswa?.id_siswa || !validJadwalIds.has(n.id_jadwal)) return false;
        const j = db.cbt_jadwal.find((x) => x.id_jadwal === n.id_jadwal);
        return Number(j?.hasil_tampil) === 1;
      });
      if (list.length === 0) return null;
      const sum = list.reduce(
        (acc, n) =>
          acc +
          Number(n.pg_nilai || 0) +
          Number(n.kompleks_nilai || 0) +
          Number(n.jodohkan_nilai || 0) +
          Number(n.isian_nilai || 0) +
          Number(n.essai_nilai || 0),
        0
      );
      return (sum / list.length).toFixed(1);
    })();

    const siswaMenu = [
      {
        title: 'Ujian CBT',
        subtitle: isClassAccount ? 'Terkunci (Akun Kelas)' : `${myJadwal.length} ujian aktif`,
        route: 'siswa/cbt',
        icon: isClassAccount ? Lock : GraduationCap,
        gradient: isClassAccount ? 'from-rose-500 to-amber-500' : 'from-teal-500 to-cyan-500',
        soft: isClassAccount
          ? 'from-rose-50/90 to-amber-50/80 border-rose-200/80 hover:border-rose-400'
          : 'from-teal-50/90 to-cyan-50/80 border-teal-200/80 hover:border-teal-400',
        bob: 'cbtx-icon-bob-1',
      },
      {
        title: 'Materi Belajar',
        subtitle: `${db.kelas_materi.filter((m) => m.jenis === 1).length} materi`,
        route: 'siswa/materi',
        icon: BookOpen,
        gradient: 'from-sky-500 to-indigo-500',
        soft: 'from-sky-50/90 to-indigo-50/80 border-sky-200/80 hover:border-sky-400',
        bob: 'cbtx-icon-bob-2',
      },
      {
        title: 'Tugas',
        subtitle: `${db.kelas_materi.filter((m) => m.jenis === 2).length} tugas`,
        route: 'siswa/tugas',
        icon: ClipboardList,
        gradient: 'from-indigo-500 to-violet-500',
        soft: 'from-indigo-50/90 to-violet-50/80 border-indigo-200/80 hover:border-indigo-400',
        bob: 'cbtx-icon-bob-3',
      },
      {
        title: 'Nilai & Hasil',
        subtitle: isClassAccount ? 'Butuh Akun Siswa' : myAvgNilai ? `Rata-rata ${myAvgNilai}` : 'Lihat skor',
        route: 'siswa/nilai',
        icon: isClassAccount ? Lock : Trophy,
        gradient: isClassAccount ? 'from-rose-500 to-orange-500' : 'from-amber-500 to-orange-500',
        soft: isClassAccount
          ? 'from-rose-50/90 to-orange-50/80 border-rose-200/80 hover:border-rose-400'
          : 'from-amber-50/90 to-sky-50/70 border-amber-200/80 hover:border-amber-400',
        bob: 'cbtx-icon-bob-1',
      },
      {
        title: 'Kehadiran',
        subtitle: 'Rekap presensi',
        route: 'siswa/absensi',
        icon: UserCheck,
        gradient: 'from-cyan-500 to-sky-500',
        soft: 'from-cyan-50/90 to-sky-50/80 border-cyan-200/80 hover:border-cyan-400',
        bob: 'cbtx-icon-bob-2',
      },
      {
        title: 'Catatan Guru',
        subtitle: 'Pesan & arahan',
        route: 'siswa/catatan',
        icon: MessageSquare,
        gradient: 'from-emerald-500 to-teal-500',
        soft: 'from-emerald-50/90 to-teal-50/80 border-emerald-200/80 hover:border-emerald-400',
        bob: 'cbtx-icon-bob-3',
      },
    ];

    return (
      <div className="relative overflow-hidden rounded-3xl border border-sky-200/70 cbtx-canvas p-3 sm:p-4 lg:p-5 space-y-3.5 shadow-[0_14px_38px_-24px_rgba(14,116,144,0.28)]">
        {/* Ambient drifting cool orbs */}
        <span aria-hidden="true" className="pointer-events-none absolute -top-20 -left-16 w-64 h-64 rounded-full bg-sky-200/45 blur-3xl cbtx-orb-a" />
        <span aria-hidden="true" className="pointer-events-none absolute top-1/3 -right-20 w-72 h-72 rounded-full bg-teal-200/40 blur-3xl cbtx-orb-b" />
        <span aria-hidden="true" className="pointer-events-none absolute -bottom-24 left-1/3 w-80 h-80 rounded-full bg-indigo-200/35 blur-3xl cbtx-halo" />

        {/* Calm Breeze Student Hero */}
        <section className="relative overflow-hidden rounded-2xl cbtx-hero-bg border border-sky-200/90 px-4 py-4 sm:px-5 sm:py-5 shadow-[0_10px_30px_-18px_rgba(2,132,199,0.32)]">
          <div className="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-400 via-teal-400 to-indigo-400" />
          <span aria-hidden="true" className="pointer-events-none absolute -top-12 -right-12 w-48 h-48 rounded-full bg-white/50 blur-2xl cbtx-orb-a" />
          <span aria-hidden="true" className="pointer-events-none absolute -bottom-16 left-1/4 w-56 h-56 rounded-full bg-teal-200/40 blur-2xl cbtx-orb-b" />
          <div aria-hidden="true" className="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/45 to-transparent cbtx-scan" />

          <div className="relative flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div className="flex items-center gap-3.5 min-w-0">
              <div className="relative shrink-0 group cbtx-icon-hero">
                <img
                  src={studentPhotoUrl}
                  alt={siswa?.nama || session.profile.nama_lengkap}
                  onError={(e) => {
                    if (
                      e.currentTarget.src !== defaultStudentAvatar &&
                      !e.currentTarget.src.endsWith(defaultStudentAvatar)
                    ) {
                      e.currentTarget.src = defaultStudentAvatar;
                    }
                  }}
                  onClick={!isClassAccount ? openStudentPhotoModal : undefined}
                  className={`w-16 h-16 sm:w-[72px] sm:h-[72px] rounded-2xl object-cover ring-2 ring-white/90 shadow-md bg-white/70 ${
                    !isClassAccount ? 'cursor-pointer transition-transform group-hover:scale-[1.03]' : ''
                  }`}
                  referrerPolicy="no-referrer"
                />
                {!isClassAccount ? (
                  <button
                    type="button"
                    onClick={openStudentPhotoModal}
                    title="Ganti foto profil dari Galeri Google Drive"
                    aria-label="Ganti foto profil dari Galeri Google Drive"
                    className="absolute -bottom-1.5 -right-1.5 w-7 h-7 rounded-lg bg-white text-sky-700 hover:bg-sky-50 ring-2 ring-sky-100 shadow-md flex items-center justify-center transition-transform hover:scale-105 cursor-pointer"
                  >
                    <FolderOpen className="w-3.5 h-3.5" />
                  </button>
                ) : (
                  <span className="absolute -bottom-1 -right-1 w-4 h-4 rounded-full bg-amber-400 ring-2 ring-white" />
                )}
              </div>
              <div className="min-w-0">
                <div className="text-xs font-semibold flex items-center gap-1.5">
                  {isClassAccount ? (
                    <Lock className="w-3.5 h-3.5 text-rose-600 shrink-0" />
                  ) : (
                    <Sparkles className="w-3.5 h-3.5 text-teal-600 shrink-0 cbtx-icon-bob-2" />
                  )}
                  <span className={isClassAccount ? 'text-rose-800' : 'cbtx-sub-flow'}>
                    {isClassAccount
                      ? 'Akses Ujian Terkunci · Login Menggunakan Akun Kelas'
                      : `${getGreeting()}, Semangat Belajar & Ujian!`}
                  </span>
                </div>
                <h1 className="font-display text-xl sm:text-2xl font-extrabold tracking-tight mt-0.5 truncate cbtx-hero-title">
                  {isClassAccount
                    ? accountLabel || 'Akun Kelas'
                    : siswa?.nama || session.profile.nama_lengkap}
                </h1>
                {isClassAccount ? (
                  <div className="text-xs text-rose-900/90 mt-1.5 leading-relaxed">
                    Anda tidak dapat melanjutkan ujian dengan akun kelas. Harus keluar dan login menggunakan{' '}
                    <strong className="text-rose-950">Akun Siswa</strong>.
                  </div>
                ) : (
                  <div className="text-xs text-slate-700 mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 tabular-nums">
                    <span>NIS: <strong className="text-slate-900">{siswa?.nis || '-'}</strong></span>
                    <span>Kelas: <strong className="text-slate-900">{siswa?.nama_kelas || '-'}</strong></span>
                    <span>No. Peserta: <strong className="font-mono text-sky-900">{siswa?.nomor_peserta || '-'}</strong></span>
                    {siswa?.ruang && (
                      <span className="text-teal-800 font-medium">
                        {siswa.ruang.nama_ruang} ({siswa.sesi?.nama_sesi || '-'})
                      </span>
                    )}
                  </div>
                )}
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2.5 shrink-0">
              <div className="px-4 py-2.5 rounded-xl bg-white/80 backdrop-blur-md border border-sky-200/80 shadow-xs text-right">
                <div className="font-mono text-lg font-extrabold leading-none tabular-nums text-sky-900">
                  {timeText}
                </div>
                <div className="text-[11px] text-slate-600 mt-1">{dateText}</div>
              </div>
              {isClassAccount && onLogout ? (
                <button
                  type="button"
                  onClick={onLogout}
                  className="px-4 py-3 bg-gradient-to-r from-rose-600 to-orange-500 hover:from-rose-700 hover:to-orange-600 text-white text-xs font-bold rounded-xl shadow-sm flex items-center gap-2 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <LogOut className="w-4 h-4" />
                  <span>Keluar &amp; Login Akun Siswa</span>
                </button>
              ) : (
                <button
                  type="button"
                  onClick={() => onNavigate('siswa/cbt')}
                  className="px-4 py-3 bg-gradient-to-r from-sky-600 via-teal-600 to-indigo-600 hover:from-sky-700 hover:via-teal-700 hover:to-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm flex items-center gap-2 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer"
                >
                  {isClassAccount ? <Lock className="w-4 h-4" /> : <GraduationCap className="w-4 h-4" />}
                  <span>{isClassAccount ? 'Ujian Terkunci' : 'Mulai Ujian'}</span>
                  <ArrowRight className="w-4 h-4" />
                </button>
              )}
            </div>
          </div>
        </section>

        {isClassAccount && (
          <div
            role="alert"
            className="relative rounded-2xl bg-gradient-to-r from-rose-50/95 via-amber-50/90 to-white border border-rose-200 px-4 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs"
          >
            <div className="flex items-start gap-3 min-w-0">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs cbtx-icon-bob-1">
                <ShieldAlert className="w-5 h-5" />
              </div>
              <div className="min-w-0">
                <div className="font-display text-sm font-bold text-rose-950 flex items-center gap-1.5">
                  <Lock className="w-3.5 h-3.5 text-rose-600 shrink-0" />
                  <span>Ujian Dikunci — Tidak Bisa Melanjutkan dengan Akun Kelas</span>
                </div>
                <p className="text-xs text-slate-700 mt-0.5 leading-relaxed">
                  Untuk mengerjakan atau melanjutkan ujian di Ujian CBT 2, Anda wajib keluar dari akun kelas dan login kembali menggunakan{' '}
                  <strong className="text-slate-900">Akun Siswa</strong> masing-masing.
                </p>
              </div>
            </div>
            {onLogout && (
              <button
                type="button"
                onClick={onLogout}
                className="px-4 py-2.5 bg-gradient-to-r from-rose-600 to-orange-500 hover:from-rose-700 hover:to-orange-600 text-white text-xs font-bold rounded-xl shadow-sm flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer"
              >
                <LogOut className="w-3.5 h-3.5" />
                <span>Keluar &amp; Login Akun Siswa</span>
              </button>
            )}
          </div>
        )}

        {/* Student Quick Stats */}
        <div className="relative grid grid-cols-2 lg:grid-cols-4 gap-3">
          <div className="cbtx-card rounded-2xl bg-gradient-to-br from-white/95 via-teal-50/75 to-cyan-50/75 border border-teal-200/80 p-3.5 shadow-xs">
            <div className="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-teal-400 via-emerald-400 to-cyan-400" />
            <div className="flex items-center justify-between text-teal-800 text-xs font-semibold">
              <span className="cbtx-hover-text">Ujian Aktif</span>
              <span className="cbtx-card-icon w-8 h-8 rounded-xl bg-gradient-to-br from-teal-500 to-cyan-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-1">
                <GraduationCap className="w-4 h-4" />
              </span>
            </div>
            <div className="font-display text-2xl font-extrabold text-slate-900 mt-2 tabular-nums">
              {myJadwal.length}
            </div>
            <div className="text-[11px] text-slate-600 mt-0.5">Tersedia untuk kelasmu</div>
          </div>

          <div className="cbtx-card rounded-2xl bg-gradient-to-br from-white/95 via-sky-50/75 to-blue-50/75 border border-sky-200/80 p-3.5 shadow-xs">
            <div className="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-400 via-cyan-400 to-indigo-400" />
            <div className="flex items-center justify-between text-sky-800 text-xs font-semibold">
              <span className="cbtx-hover-text">Sedang Dikerjakan</span>
              <span className="cbtx-card-icon w-8 h-8 rounded-xl bg-gradient-to-br from-sky-500 to-blue-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-2">
                <Activity className="w-4 h-4" />
              </span>
            </div>
            <div className="font-display text-2xl font-extrabold text-slate-900 mt-2 tabular-nums">
              {myRunningCount}
            </div>
            <div className="text-[11px] text-slate-600 mt-0.5">Lanjutkan sebelum habis</div>
          </div>

          <div className="cbtx-card rounded-2xl bg-gradient-to-br from-white/95 via-emerald-50/75 to-teal-50/75 border border-emerald-200/80 p-3.5 shadow-xs">
            <div className="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-400 via-teal-400 to-sky-400" />
            <div className="flex items-center justify-between text-emerald-800 text-xs font-semibold">
              <span className="cbtx-hover-text">Ujian Selesai</span>
              <span className="cbtx-card-icon w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-3">
                <CheckCircle2 className="w-4 h-4" />
              </span>
            </div>
            <div className="font-display text-2xl font-extrabold text-slate-900 mt-2 tabular-nums">
              {myFinishedCount}
            </div>
            <div className="text-[11px] text-slate-600 mt-0.5">Sudah dikumpulkan</div>
          </div>

          <div className="cbtx-card rounded-2xl bg-gradient-to-br from-white/95 via-indigo-50/75 to-sky-50/75 border border-indigo-200/80 p-3.5 shadow-xs">
            <div className="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-400 via-sky-400 to-teal-400" />
            <div className="flex items-center justify-between text-indigo-800 text-xs font-semibold">
              <span className="cbtx-hover-text">Rata-rata Nilai</span>
              <span className="cbtx-card-icon w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-sky-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-1">
                <Trophy className="w-4 h-4" />
              </span>
            </div>
            <div className="font-display text-2xl font-extrabold text-slate-900 mt-2 tabular-nums">
              {myAvgNilai ?? '-'}
            </div>
            <div className="text-[11px] text-slate-600 mt-0.5">
              TP {activeTp?.tahun || '-'} ({activeSmt?.smt || '-'})
            </div>
          </div>
        </div>

        {/* Menu Utama Siswa (disembunyikan untuk akun kelas agar hanya menu Dashboard yang tampil) */}
        {!isClassAccount && (
          <section className="relative overflow-hidden bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl shadow-xs">
            <div className="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex items-center justify-between gap-2">
              <div className="flex items-center gap-2.5">
                <span className="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-2">
                  <Sparkles className="w-4 h-4" />
                </span>
                <h2 className="font-display text-sm sm:text-base font-bold cbtx-panel-title">Menu Utama Siswa</h2>
              </div>
              <span className="text-xs text-slate-600">Pilih layanan belajarmu</span>
            </div>
            <div className="p-3 sm:p-3.5 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
              {siswaMenu.map((m) => {
                const Icon = m.icon;
                return (
                  <button
                    key={m.route}
                    type="button"
                    onClick={() => onNavigate(m.route)}
                    className={`cbtx-card group p-3 rounded-xl bg-gradient-to-br ${m.soft} border flex flex-col items-center gap-2 shadow-xs hover:shadow-md cursor-pointer`}
                  >
                    <div
                      className={`cbtx-card-icon ${m.bob} w-10 h-10 rounded-xl bg-gradient-to-br ${m.gradient} text-white flex items-center justify-center shadow-xs`}
                    >
                      <Icon className="w-5 h-5" />
                    </div>
                    <div className="text-center">
                      <div className="cbtx-hover-text text-xs font-bold text-slate-900">{m.title}</div>
                      <div className="text-[11px] text-slate-600 mt-0.5">{m.subtitle}</div>
                    </div>
                  </button>
                );
              })}
            </div>
          </section>
        )}

        {/* Exam Schedule & Announcements */}
        <div className="relative grid grid-cols-1 lg:grid-cols-12 gap-3.5">
          <section className="lg:col-span-7 bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
            <div className="cbtx-accent-strip h-1 w-full bg-gradient-to-r from-sky-400 via-teal-400 to-indigo-400" />
            <div className="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex flex-wrap items-center justify-between gap-3">
              <div className="flex items-center gap-3 min-w-0">
                <span className="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center shrink-0 shadow-sm cbtx-icon-bob-1">
                  <Calendar className="w-5 h-5" />
                </span>
                <div className="min-w-0">
                  <h2 className="font-display text-base font-bold cbtx-panel-title">
                    Jadwal Ujian CBT Berlangsung
                  </h2>
                  <p className="text-xs text-slate-600 mt-0.5 tabular-nums truncate">
                    {isClassAccount
                      ? `${myJadwal.length} jadwal aktif · Wajib login Akun Siswa`
                      : `${myJadwal.length} jadwal aktif tersinkron · Kelas ${siswa?.nama_kelas || '-'}`}
                  </p>
                </div>
              </div>
              <div className="flex items-center gap-2 shrink-0">
                <button
                  type="button"
                  disabled={syncingJadwal}
                  onClick={() => void handleSyncJadwal()}
                  className="px-3 py-1.5 text-xs font-semibold text-teal-800 bg-white/90 hover:bg-teal-50 border border-teal-200 rounded-lg inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-60 whitespace-nowrap shadow-xs"
                  title="Sinkronkan jadwal terbaru"
                >
                  <RefreshCw className={`w-3.5 h-3.5 ${syncingJadwal ? 'animate-spin' : ''}`} />
                  <span>Sinkronkan</span>
                </button>
                {!isClassAccount && (
                  <button
                    type="button"
                    onClick={() => onNavigate('siswa/cbt')}
                    className="px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-sky-600 to-teal-600 hover:from-sky-700 hover:to-teal-700 rounded-lg shadow-xs whitespace-nowrap cursor-pointer"
                  >
                    Lihat Semua
                  </button>
                )}
              </div>
            </div>
            <div className="p-3 sm:p-4">
              {myJadwal.length === 0 ? (
                <div className="py-8 text-center bg-gradient-to-br from-sky-50/70 to-teal-50/50 rounded-xl border border-dashed border-sky-200">
                  <GraduationCap className="w-8 h-8 mx-auto text-teal-400 mb-1.5 cbtx-icon-bob-2" />
                  <p className="text-xs text-slate-600 font-medium">
                    Belum ada Jadwal Ujian CBT Berlangsung untuk kelas {siswa?.nama_kelas || 'kamu'} saat ini.
                  </p>
                </div>
              ) : (
                <div className="space-y-2.5">
                  {myJadwal.slice(0, 5).map((j, idx) => {
                    const bank = db.cbt_bank_soal.find((b) => b.id_bank === j.id_bank);
                    const mapel = db.master_mapel.find((m) => m.id_mapel === bank?.bank_mapel_id);
                    const jenis = db.cbt_jenis.find((jn) => jn.id_jenis === j.id_jenis);
                    const dur = db.cbt_durasi_siswa.find(
                      (d) => d.id_siswa === siswa?.id_siswa && d.id_jadwal === j.id_jadwal
                    );
                    const done = dur?.status === 2 && Number(j.ulang) !== 1;
                    const phase = getJadwalPhase(j, todayIso);
                    const barGrad = BAR_COLORS[idx % BAR_COLORS.length];

                    const pwNames = new Set<string>();
                    const allSlots = db.cbt_pengawas.filter(
                      (p) => p.id_jadwal === j.id_jadwal && Array.isArray(p.id_guru) && p.id_guru.length > 0
                    );
                    const sesiSiswaRow = siswa?.id_siswa
                      ? db.cbt_sesi_siswa.find((ss) => ss.siswa_id === siswa.id_siswa)
                      : undefined;
                    const targetRuangId = siswa?.ruang?.id_ruang || sesiSiswaRow?.ruang_id || 0;
                    const targetSesiId = siswa?.sesi?.id_sesi || sesiSiswaRow?.sesi_id || 0;
                    const matchedSlots =
                      targetRuangId && targetSesiId
                        ? allSlots.filter(
                            (p) => p.id_ruang === targetRuangId && p.id_sesi === targetSesiId
                          )
                        : [];
                    const useSlots = matchedSlots.length > 0 ? matchedSlots : allSlots;
                    for (const pw of useSlots) {
                      for (const gid of pw.id_guru) {
                        const gName = db.master_guru.find((g) => g.id_guru === Number(gid))?.nama_guru;
                        if (gName) pwNames.add(gName);
                      }
                    }
                    if (Array.isArray(j.pengawas)) {
                      for (const gid of j.pengawas) {
                        const gName = db.master_guru.find((g) => g.id_guru === Number(gid))?.nama_guru;
                        if (gName) pwNames.add(gName);
                      }
                    }
                    const pengawasText = Array.from(pwNames).join(', ');

                    return (
                      <div
                        key={j.id_jadwal}
                        className="cbtx-card group rounded-xl border border-sky-200/80 hover:border-teal-300 bg-gradient-to-r from-sky-50/55 via-white to-white hover:shadow-sm"
                      >
                        <div className={`cbtx-accent-strip h-1 w-full bg-gradient-to-r ${barGrad}`} />
                        <div className="p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                          <div className="flex items-center gap-3 min-w-0">
                            <span
                              className={`cbtx-card-icon w-10 h-10 rounded-xl bg-gradient-to-br ${barGrad} text-white flex items-center justify-center shrink-0 shadow-xs`}
                            >
                              <BookOpen className="w-4 h-4" />
                            </span>
                            <div className="min-w-0">
                              <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-600 tabular-nums">
                                <span className="font-bold text-teal-700">
                                  {jenis?.nama_jenis || 'Ujian'}
                                </span>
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
                                    ? 'Berlangsung'
                                    : phase === 'akan_datang'
                                      ? 'Akan Datang'
                                      : 'Berakhir'}
                                </span>
                              </div>
                              <div className="cbtx-hover-text text-sm font-bold text-slate-900 truncate mt-0.5">
                                {mapel?.nama_mapel || bank?.bank_nama || '-'}
                              </div>
                              <div className="text-[11px] text-slate-600 mt-0.5 tabular-nums">
                                {formatShortDateId(j.tgl_mulai)} s/d {formatShortDateId(j.tgl_selesai)} ·{' '}
                                {j.durasi_ujian} mnt · {Number(j.token) === 1 ? 'Pakai Token' : 'Tanpa Token'}
                              </div>
                              <div
                                className={`text-[11px] mt-0.5 flex items-center gap-1 truncate ${
                                  pengawasText ? 'text-indigo-700 font-medium' : 'text-slate-400'
                                }`}
                              >
                                <UserCheck className="w-3 h-3 shrink-0" />
                                <span className="truncate">
                                  Pengawas Ujian: {pengawasText || 'Belum diatur'}
                                </span>
                              </div>
                            </div>
                          </div>
                          <button
                            type="button"
                            disabled={isClassAccount}
                            onClick={() => {
                              if (!isClassAccount) onNavigate('siswa/cbt');
                            }}
                            className={`px-3.5 py-2 text-xs font-bold text-white rounded-xl shrink-0 inline-flex items-center justify-center gap-1.5 whitespace-nowrap shadow-xs transition-all ${
                              isClassAccount
                                ? 'bg-rose-600/90 cursor-not-allowed'
                                : done
                                  ? 'bg-slate-600 hover:bg-slate-700 cursor-pointer'
                                  : 'bg-gradient-to-r from-sky-600 to-teal-600 hover:from-sky-700 hover:to-teal-700 cursor-pointer'
                            }`}
                          >
                            {isClassAccount ? <Lock className="w-3.5 h-3.5" /> : !done && <Play className="w-3.5 h-3.5" />}
                            <span>
                              {isClassAccount
                                ? 'Terkunci'
                                : done
                                  ? 'Selesai'
                                  : dur?.status === 1
                                    ? 'Lanjutkan'
                                    : dur?.status === 2 && Number(j.ulang) === 1
                                      ? 'Ulangi'
                                      : 'Kerjakan'}
                            </span>
                          </button>
                        </div>
                      </div>
                    );
                  })}
                </div>
              )}
            </div>
          </section>

          <section className="lg:col-span-5 bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
            <div className="cbtx-accent-strip h-1 w-full bg-gradient-to-r from-indigo-400 via-sky-400 to-teal-400" />
            <div className="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex items-center justify-between">
              <div className="flex items-center gap-2.5">
                <span className="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-sky-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-2">
                  <Megaphone className="w-4 h-4" />
                </span>
                <h2 className="font-display text-sm sm:text-base font-bold cbtx-panel-title">
                  Pengumuman Terbaru
                </h2>
              </div>
            </div>
            <div className="p-3 sm:p-4 space-y-2.5">
              {(() => {
                const visiblePosts = db.post
                  .filter((p) => {
                    const k = String(p.kepada || '').trim().toLowerCase();
                    return k === '' || k === 'all' || k === 'semua' || k.includes('siswa') || k.includes('peserta');
                  })
                  .slice(0, 4);
                if (visiblePosts.length === 0) {
                  return <p className="text-xs text-slate-500 py-8 text-center">Belum ada pengumuman untuk peserta didik.</p>;
                }
                return visiblePosts.map((p, idx) => {
                  const author = db.users_profile.find((u) => u.id_user === p.dari);
                  const topBar = BAR_COLORS[idx % BAR_COLORS.length];
                  return (
                    <div
                      key={p.id_post}
                      className="cbtx-card rounded-xl bg-gradient-to-b from-sky-50/50 to-white border border-sky-200/80 hover:border-teal-300"
                    >
                      <div className={`cbtx-accent-strip h-1 w-full bg-gradient-to-r ${topBar}`} />
                      <div className="p-3.5">
                        <div className="flex items-center justify-between gap-2 text-[11px] text-slate-500 mb-1">
                          <span className="cbtx-hover-text font-bold text-slate-800 truncate">
                            {author?.nama_lengkap || 'Admin'}
                          </span>
                          <span className="tabular-nums shrink-0">{p.tanggal}</span>
                        </div>
                        <p className="text-xs text-slate-700 leading-relaxed">{p.text}</p>
                      </div>
                    </div>
                  );
                });
              })()}
            </div>
          </section>
        </div>

        {photoToast && (
          <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-lg flex items-center justify-between gap-2">
            <div className="flex items-center gap-2">
              <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
              <span>{photoToast}</span>
            </div>
            <button
              type="button"
              onClick={() => setPhotoToast('')}
              className="text-emerald-700 hover:text-emerald-900 cursor-pointer"
              aria-label="Tutup pemberitahuan"
            >
              <X className="w-3.5 h-3.5" />
            </button>
          </div>
        )}

        {photoModalOpen && (
          <div
            className="fixed inset-0 z-[60] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            onClick={(e) => {
              if (e.target === e.currentTarget && !mediaSaving) setPhotoModalOpen(false);
            }}
          >
            <div className="bg-white rounded-2xl shadow-2xl border border-indigo-100 max-w-3xl w-full overflow-hidden flex flex-col max-h-[86vh]">
              <div className="px-5 py-3.5 bg-gradient-to-r from-indigo-600 via-blue-600 to-cyan-600 text-white flex flex-wrap items-center justify-between gap-3">
                <div className="min-w-0">
                  <h3 className="text-sm sm:text-base font-bold flex items-center gap-2">
                    <FolderOpen className="w-4.5 h-4.5 shrink-0" />
                    <span>Galeri Folder Tersimpan (Google Drive)</span>
                  </h3>
                  <p className="text-[11px] text-cyan-100 mt-0.5 truncate">
                    Pilih foto profil siswa · Folder ID:{' '}
                    <span className="font-mono font-semibold">{mediaDriveFolderId}</span>
                  </p>
                </div>
                <div className="flex items-center gap-1.5 shrink-0">
                  <a
                    href={`https://drive.google.com/drive/folders/${encodeURIComponent(mediaDriveFolderId)}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white whitespace-nowrap"
                  >
                    <ExternalLink className="w-3.5 h-3.5" />
                    <span>Buka Drive</span>
                  </a>
                  <button
                    type="button"
                    onClick={() => void loadStudentMediaLibrary()}
                    disabled={mediaLoading}
                    className="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white whitespace-nowrap cursor-pointer disabled:opacity-60"
                  >
                    <RefreshCw className={`w-3.5 h-3.5 ${mediaLoading ? 'animate-spin' : ''}`} />
                    <span>Muat Ulang</span>
                  </button>
                  <button
                    type="button"
                    onClick={() => setPhotoModalOpen(false)}
                    disabled={mediaSaving}
                    className="p-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white cursor-pointer disabled:opacity-60"
                    aria-label="Tutup modal"
                  >
                    <X className="w-4 h-4" />
                  </button>
                </div>
              </div>

              <div className="p-4 overflow-y-auto space-y-3 flex-1 bg-slate-50/40">
                {mediaNotice && (
                  <div className="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5 leading-relaxed">
                    {mediaNotice}
                  </div>
                )}
                {mediaError && (
                  <div className="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-3.5 py-2.5">
                    {mediaError}
                  </div>
                )}

                {session.role !== 'siswa' && (
                  <div className="flex flex-wrap items-center justify-between gap-2.5 p-3 rounded-xl bg-indigo-50/70 border border-indigo-200/80">
                    <div>
                      <span className="text-xs font-bold text-indigo-950 block">
                        Unggah Gambar Baru ke Google Drive
                      </span>
                      <span className="text-[11px] text-slate-600">
                        Folder Drive ID: <span className="font-mono">{mediaDriveFolderId}</span>
                      </span>
                    </div>
                    <div>
                      <input
                        type="file"
                        accept="image/png,image/jpeg,image/webp,image/gif"
                        onChange={(e) => void handleStudentMediaUpload(e)}
                        disabled={mediaUploading || mediaSaving}
                        className="hidden"
                        id="cbt2-student-dash-media-upload"
                      />
                      <label
                        htmlFor="cbt2-student-dash-media-upload"
                        className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 rounded-lg shadow-xs cursor-pointer whitespace-nowrap ${
                          mediaUploading || mediaSaving ? 'opacity-60 pointer-events-none' : ''
                        }`}
                      >
                        <ImagePlus className="w-3.5 h-3.5" />
                        <span>{mediaUploading ? 'Mengunggah...' : 'Pilih File & Unggah'}</span>
                      </label>
                    </div>
                  </div>
                )}

                {mediaLoading ? (
                  <div className="py-14 text-center text-sm text-slate-500">
                    Memuat galeri dari Google Drive...
                  </div>
                ) : mediaItems.length === 0 ? (
                  <div className="py-14 text-center text-sm text-slate-500">
                    Belum ada file gambar terbaca di folder Google Drive ini.
                  </div>
                ) : (
                  <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    {mediaItems.map((item) => {
                      const resolvedItemUrl = resolveMediaAssetUrl(item.url);
                      const isSelected =
                        currentRawPhoto === item.url || studentPhotoUrl === resolvedItemUrl;
                      return (
                        <div
                          key={item.fileId || item.filename}
                          onClick={() => void saveStudentPhoto(item.url)}
                          className={`group rounded-xl border p-2.5 flex flex-col gap-2 bg-white hover:shadow-md transition-all cursor-pointer ${
                            isSelected
                              ? 'border-indigo-500 bg-indigo-50/40 ring-2 ring-indigo-200'
                              : 'border-slate-200 hover:border-indigo-400'
                          } ${mediaSaving ? 'opacity-60 pointer-events-none' : ''}`}
                        >
                          <div className="h-28 rounded-lg bg-slate-50 border border-slate-100 overflow-hidden flex items-center justify-center p-1">
                            <img
                              src={resolvedItemUrl}
                              alt={item.filename}
                              className="max-h-full max-w-full object-contain group-hover:scale-105 transition-transform"
                              referrerPolicy="no-referrer"
                            />
                          </div>
                          <div className="min-w-0 space-y-0.5">
                            <span
                              className="text-xs font-bold text-slate-900 truncate block"
                              title={item.filename}
                            >
                              {item.filename}
                            </span>
                            <div className="flex items-center justify-between text-[10px] text-slate-500 tabular-nums">
                              <span>{(item.sizeBytes / 1024).toFixed(1)} KB</span>
                              <span className="text-emerald-600 font-semibold">Tersedia</span>
                            </div>
                          </div>
                          <button
                            type="button"
                            onClick={(e) => {
                              e.stopPropagation();
                              void saveStudentPhoto(item.url);
                            }}
                            disabled={mediaSaving}
                            className={`w-full px-2.5 py-1.5 text-[11px] font-semibold text-white rounded-lg text-center cursor-pointer ${
                              isSelected
                                ? 'bg-emerald-600 hover:bg-emerald-700'
                                : 'bg-indigo-600 hover:bg-indigo-700'
                            }`}
                          >
                            {isSelected ? 'Terpilih' : 'Pilih'}
                          </button>
                        </div>
                      );
                    })}
                  </div>
                )}
              </div>

              <div className="px-4 py-2.5 bg-white border-t border-slate-200 flex items-center justify-between gap-2">
                <button
                  type="button"
                  onClick={() => void saveStudentPhoto('')}
                  disabled={mediaSaving}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg cursor-pointer disabled:opacity-50"
                >
                  <RotateCcw className="w-3.5 h-3.5" />
                  <span>Reset ke Default</span>
                </button>
                <button
                  type="button"
                  onClick={() => setPhotoModalOpen(false)}
                  disabled={mediaSaving}
                  className="px-3.5 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer disabled:opacity-50"
                >
                  Tutup
                </button>
              </div>
            </div>
          </div>
        )}
      </div>
    );
  }

  // --- ADMIN & GURU DASHBOARD ---
  const isAdmin = session.role === 'admin';
  const validJadwalIdsAdmin = new Set(db.cbt_jadwal.map((j) => j.id_jadwal));
  const siswaUjianCount = db.cbt_durasi_siswa.filter(
    (d) => d.status === 1 && validJadwalIdsAdmin.has(d.id_jadwal)
  ).length;
  const siswaSelesaiCount = db.cbt_durasi_siswa.filter(
    (d) => d.status === 2 && validJadwalIdsAdmin.has(d.id_jadwal)
  ).length;
  const totalPeserta = db.master_siswa.length;

  const scheduledExamStats = db.cbt_jadwal
    .map((j) => {
      const bank = db.cbt_bank_soal.find((b) => b.id_bank === j.id_bank);
      const mapel = bank ? db.master_mapel.find((m) => m.id_mapel === bank.bank_mapel_id) : undefined;
      const jenis = db.cbt_jenis.find((jn) => jn.id_jenis === j.id_jenis);
      const targetClasses = getMatchingBankClasses(bank, db.master_kelas);
      const durRows = db.cbt_durasi_siswa.filter((d) => d.id_jadwal === j.id_jadwal);
      const statusBySiswa = new Map<number, number>();
      for (const d of durRows) {
        const prev = statusBySiswa.get(d.id_siswa) ?? 0;
        if (d.status > prev) statusBySiswa.set(d.id_siswa, d.status);
      }

      const uniqueIds = new Set<number>();
      const classRows = targetClasses.map((k) => {
        const rawIds =
          Array.isArray(k.jumlah_siswa) && k.jumlah_siswa.length > 0
            ? k.jumlah_siswa
            : db.kelas_siswa.filter((ks) => ks.id_kelas === k.id_kelas).map((ks) => ks.id_siswa);
        const classIds = Array.from(new Set(rawIds));
        let doneInClass = 0;
        let runningInClass = 0;
        for (const sid of classIds) {
          uniqueIds.add(sid);
          const st = statusBySiswa.get(sid);
          if (st === 2) doneInClass++;
          else if (st === 1) runningInClass++;
        }
        return {
          idKelas: k.id_kelas,
          namaKelas: k.nama_kelas,
          jumlahSiswa: classIds.length,
          selesai: doneInClass,
          berjalan: runningInClass,
        };
      });

      const totalSiswa = uniqueIds.size;
      const selesai = durRows.filter((d) => d.status === 2).length;
      const berjalan = durRows.filter((d) => d.status === 1).length;
      const belum = Math.max(0, totalSiswa - selesai - berjalan);

      return {
        idJadwal: j.id_jadwal,
        status: j.status,
        namaMapel: mapel?.nama_mapel || bank?.bank_nama || bank?.bank_kode || `Jadwal #${j.id_jadwal}`,
        kodeBank: bank?.bank_kode || '',
        kodeJenis: jenis?.kode_jenis || jenis?.nama_jenis || 'Ujian',
        tglMulai: j.tgl_mulai,
        tglSelesai: j.tgl_selesai,
        classRows,
        uniqueIds,
        totalSiswa,
        selesai,
        berjalan,
        belum,
      };
    })
    .sort((a, b) => {
      if (a.status !== b.status) return b.status - a.status;
      return String(b.tglMulai || '').localeCompare(String(a.tglMulai || ''));
    });

  const allScheduledIds = new Set<number>();
  for (const row of scheduledExamStats) {
    for (const sid of row.uniqueIds) allScheduledIds.add(sid);
  }
  const totalScheduledUnique = allScheduledIds.size;
  const activeSelectedJadwal =
    selectedJadwalId !== 'ALL'
      ? scheduledExamStats.find((s) => String(s.idJadwal) === selectedJadwalId) || null
      : null;

  const quickActions = isAdmin
    ? [
        { label: 'Atur Ruang/Sesi', route: 'cbtsesisiswa', icon: DoorOpen, gradient: 'from-indigo-500 to-violet-500', bob: 'cbtx-icon-bob-1' },
        { label: 'Nomor Peserta', route: 'cbtnomorpeserta', icon: IdCard, gradient: 'from-sky-500 to-blue-600', bob: 'cbtx-icon-bob-2' },
        { label: 'Bank Soal', route: 'cbtbanksoal', icon: FolderOpen, gradient: 'from-teal-500 to-emerald-500', bob: 'cbtx-icon-bob-3' },
        { label: 'Jadwal & Alokasi', route: 'cbtjadwal', icon: Calendar, gradient: 'from-cyan-500 to-sky-500', bob: 'cbtx-icon-bob-1' },
        { label: 'Status Siswa', route: 'cbtstatus', icon: Activity, gradient: 'from-sky-500 to-indigo-500', bob: 'cbtx-icon-bob-2' },
        { label: 'Hasil & Koreksi', route: 'cbtnilai', icon: FileText, gradient: 'from-emerald-500 to-teal-600', bob: 'cbtx-icon-bob-3' },
        { label: 'Cetak & Kop', route: 'cbtcetak', icon: Printer, gradient: 'from-violet-500 to-indigo-500', bob: 'cbtx-icon-bob-1' },
        { label: 'Rekap Nilai', route: 'cbtrekap', icon: Trophy, gradient: 'from-teal-500 to-cyan-600', bob: 'cbtx-icon-bob-2' },
      ]
    : [
        { label: 'Bank Soal', route: 'cbtbanksoal', icon: FolderOpen, gradient: 'from-teal-500 to-emerald-500', bob: 'cbtx-icon-bob-1' },
        { label: 'Jadwal & Alokasi', route: 'cbtjadwal', icon: Calendar, gradient: 'from-cyan-500 to-sky-500', bob: 'cbtx-icon-bob-2' },
        { label: 'Materi', route: 'kelasmateri/materi', icon: BookOpen, gradient: 'from-sky-500 to-blue-600', bob: 'cbtx-icon-bob-3' },
        { label: 'Tugas', route: 'kelasmateri/tugas', icon: ClipboardList, gradient: 'from-indigo-500 to-violet-500', bob: 'cbtx-icon-bob-1' },
        { label: 'Status Siswa', route: 'cbtstatus', icon: Activity, gradient: 'from-sky-500 to-indigo-500', bob: 'cbtx-icon-bob-2' },
        { label: 'Hasil & Koreksi', route: 'cbtnilai', icon: FileText, gradient: 'from-emerald-500 to-teal-600', bob: 'cbtx-icon-bob-3' },
        { label: 'Analisis Soal', route: 'cbtanalisis', icon: BarChart3, gradient: 'from-violet-500 to-indigo-500', bob: 'cbtx-icon-bob-1' },
        { label: 'Rekap Nilai', route: 'cbtrekap', icon: Trophy, gradient: 'from-teal-500 to-cyan-600', bob: 'cbtx-icon-bob-2' },
      ];

  return (
    <div className="relative overflow-hidden rounded-3xl border border-sky-200/70 cbtx-canvas p-3 sm:p-4 lg:p-5 space-y-3.5 shadow-[0_14px_38px_-24px_rgba(14,116,144,0.28)]">
      {/* Ambient drifting cool orbs */}
      <span aria-hidden="true" className="pointer-events-none absolute -top-24 -left-16 w-72 h-72 rounded-full bg-sky-200/45 blur-3xl cbtx-orb-a" />
      <span aria-hidden="true" className="pointer-events-none absolute top-1/3 -right-24 w-80 h-80 rounded-full bg-teal-200/40 blur-3xl cbtx-orb-b" />
      <span aria-hidden="true" className="pointer-events-none absolute -bottom-24 left-1/3 w-80 h-80 rounded-full bg-indigo-200/35 blur-3xl cbtx-halo" />

      {/* Calm Breeze Admin/Guru Hero Banner */}
      <section className="relative overflow-hidden rounded-2xl cbtx-hero-bg border border-sky-200/90 px-4 py-4 sm:px-5 sm:py-5 shadow-[0_10px_30px_-18px_rgba(2,132,199,0.32)]">
        <div className="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-400 via-teal-400 to-indigo-400" />
        <span aria-hidden="true" className="pointer-events-none absolute -top-16 -right-10 w-56 h-56 rounded-full bg-white/50 blur-2xl cbtx-orb-a" />
        <span aria-hidden="true" className="pointer-events-none absolute -bottom-16 left-1/3 w-64 h-64 rounded-full bg-teal-200/40 blur-2xl cbtx-orb-b" />
        <div aria-hidden="true" className="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/45 to-transparent cbtx-scan" />

        <div className="relative flex flex-col lg:flex-row lg:items-center justify-between gap-4">
          <div className="flex items-start gap-3.5 min-w-0">
            <div className="hidden sm:flex shrink-0 w-14 h-14 rounded-2xl bg-gradient-to-br from-sky-500 via-teal-500 to-indigo-500 text-white items-center justify-center shadow-md cbtx-icon-hero">
              <GraduationCap className="w-7 h-7" />
            </div>
            <div className="space-y-1 min-w-0">
              <div className="inline-flex items-center gap-1.5 text-xs font-semibold">
                <Sparkles className="w-3.5 h-3.5 text-teal-600 cbtx-icon-bob-2 shrink-0" />
                <span className="cbtx-sub-flow">
                  {getGreeting()} · {isAdmin ? 'Panel Administrator' : session.profile.jabatan || 'Panel Guru'}
                </span>
              </div>
              {session.profile.nama_lengkap.trim().toLowerCase() !== 'administrator sistem' && (
                <h1 className="font-display text-2xl sm:text-3xl font-extrabold tracking-tight cbtx-hero-title">
                  {session.profile.nama_lengkap}
                </h1>
              )}
              <p className="text-xs sm:text-sm text-slate-700 tabular-nums">
                Tahun Pelajaran <strong className="text-slate-900">{activeTp?.tahun || '-'}</strong> ({activeSmt?.nama_smt || activeSmt?.smt || '-'}) ·{' '}
                <strong className="text-sky-900">{db.master_kelas.length}</strong> Kelas ·{' '}
                <strong className="text-teal-800">{totalPeserta}</strong> Peserta Aktif ·{' '}
                <strong className="text-indigo-800">{activeJadwal.length}</strong> Jadwal Ujian Berlangsung
              </p>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2.5 shrink-0">
            <div className="px-4 py-2.5 rounded-xl bg-white/80 backdrop-blur-md border border-sky-200/80 shadow-xs text-right">
              <div className="font-mono text-xl font-extrabold leading-none tabular-nums text-sky-900">
                {timeText}
              </div>
              <div className="text-[11px] text-slate-600 mt-1">{dateText}</div>
            </div>
            <button
              type="button"
              onClick={() => onNavigate('cbtstatus')}
              className="px-4 py-3 bg-gradient-to-r from-sky-600 via-teal-600 to-indigo-600 hover:from-sky-700 hover:via-teal-700 hover:to-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm flex items-center gap-2 transition-all hover:-translate-y-0.5 cursor-pointer"
            >
              <Activity className="w-4 h-4" />
              <span>Monitor Ujian</span>
              <ArrowRight className="w-4 h-4" />
            </button>
          </div>
        </div>
      </section>

      {/* Luminous Frosted KPI Cards */}
      <div className="relative grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <button
          type="button"
          onClick={() => onNavigate(isAdmin ? 'cbtsesisiswa' : 'cbtstatus')}
          className="cbtx-card group rounded-2xl bg-gradient-to-br from-white/95 via-sky-50/75 to-cyan-50/75 border border-sky-200/80 hover:border-sky-300 p-3.5 sm:p-4 text-left shadow-xs hover:shadow-md cursor-pointer"
        >
          <div className="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-400 via-cyan-400 to-blue-400" />
          <div className="flex items-center justify-between text-sky-800 text-xs font-semibold">
            <span className="cbtx-hover-text">Peserta Aktif</span>
            <span className="cbtx-card-icon w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-blue-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-1">
              <Users className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1.5 tabular-nums">
            {totalPeserta}
          </div>
          <div className="text-[11px] text-slate-600 mt-0.5 tabular-nums">
            {db.master_kelas.length} Rombongan Belajar · {db.cbt_ruang.length} Ruang
          </div>
        </button>

        <button
          type="button"
          onClick={() => onNavigate('cbtbanksoal')}
          className="cbtx-card group rounded-2xl bg-gradient-to-br from-white/95 via-indigo-50/75 to-violet-50/70 border border-indigo-200/80 hover:border-indigo-300 p-3.5 sm:p-4 text-left shadow-xs hover:shadow-md cursor-pointer"
        >
          <div className="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-400 via-violet-400 to-sky-400" />
          <div className="flex items-center justify-between text-indigo-800 text-xs font-semibold">
            <span className="cbtx-hover-text">Bank Soal &amp; Butir</span>
            <span className="cbtx-card-icon w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-2">
              <FolderOpen className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1.5 tabular-nums">
            {db.cbt_bank_soal.length}
          </div>
          <div className="text-[11px] text-slate-600 mt-0.5 tabular-nums">
            {db.cbt_soal.length} Total Soal · {db.master_guru.length} Guru
          </div>
        </button>

        <button
          type="button"
          onClick={() => onNavigate('cbtjadwal')}
          className="cbtx-card group rounded-2xl bg-gradient-to-br from-white/95 via-teal-50/75 to-emerald-50/70 border border-teal-200/80 hover:border-teal-300 p-3.5 sm:p-4 text-left shadow-xs hover:shadow-md cursor-pointer"
        >
          <div className="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-teal-400 via-emerald-400 to-cyan-400" />
          <div className="flex items-center justify-between text-teal-800 text-xs font-semibold">
            <span className="cbtx-hover-text">Jadwal &amp; Pelaksanaan</span>
            <span className="cbtx-card-icon w-9 h-9 rounded-xl bg-gradient-to-br from-teal-500 to-emerald-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-3">
              <Calendar className="w-4 h-4" />
            </span>
          </div>
          <div className="font-display text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1.5 tabular-nums">
            {activeJadwal.length}
          </div>
          <div className="text-[11px] text-slate-600 mt-0.5 tabular-nums">
            {siswaUjianCount} sedang ujian · {siswaSelesaiCount} selesai
          </div>
        </button>

        <div className="cbtx-card rounded-2xl bg-gradient-to-br from-white/95 via-amber-50/80 to-sky-50/60 border border-amber-200/90 p-3.5 sm:p-4 shadow-xs flex flex-col justify-between">
          <div className="cbtx-accent-strip absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-400 via-orange-400 to-teal-400" />
          <div className="relative flex items-center justify-between text-amber-800 text-xs font-semibold">
            <span className="cbtx-hover-text">Token Ujian Aktif</span>
            <span className="cbtx-card-icon w-9 h-9 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-1">
              <KeyRound className="w-4 h-4" />
            </span>
          </div>
          <div className="relative flex items-center justify-between gap-2 my-1">
            <span className="font-mono text-2xl font-extrabold tracking-widest tabular-nums text-slate-900">
              {db.cbt_token.token}
            </span>
            <button
              type="button"
              disabled={refreshingToken}
              onClick={handleRegenerateToken}
              className="p-2 bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-200 rounded-lg transition-colors cursor-pointer disabled:opacity-60"
              title="Acak Token Baru"
            >
              <RefreshCw className={`w-4 h-4 ${refreshingToken ? 'animate-spin' : ''}`} />
            </button>
          </div>
          <div className="relative text-[11px] text-slate-600 tabular-nums">
            Diperbarui: {db.cbt_token.updated}
          </div>
        </div>
      </div>

      {/* Quick Actions Grid */}
      <section className="relative bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div className="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex items-center justify-between">
          <div className="flex items-center gap-2.5">
            <span className="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-2">
              <Sparkles className="w-4 h-4" />
            </span>
            <h2 className="font-display text-sm sm:text-base font-bold cbtx-panel-title">Akses Cepat</h2>
          </div>
          <span className="text-xs text-slate-600">{isAdmin ? 'Pintasan Administrator' : 'Pintasan Guru'}</span>
        </div>
        <div className="p-3 sm:p-3.5 grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5">
          {quickActions.map((act) => {
            const Icon = act.icon;
            return (
              <button
                key={act.route}
                type="button"
                onClick={() => onNavigate(act.route)}
                className="cbtx-card group p-2.5 rounded-xl border border-sky-200/75 hover:border-teal-300 bg-gradient-to-b from-sky-50/55 to-white flex flex-col items-center gap-1.5 shadow-xs hover:shadow-md cursor-pointer"
              >
                <span
                  className={`cbtx-card-icon ${act.bob} w-9 h-9 rounded-lg bg-gradient-to-br ${act.gradient} text-white flex items-center justify-center shadow-xs`}
                >
                  <Icon className="w-4 h-4" />
                </span>
                <span className="cbtx-hover-text text-[11px] font-semibold text-slate-700 text-center leading-tight">
                  {act.label}
                </span>
              </button>
            );
          })}
        </div>
      </section>

      {/* Main Content Grid: Jadwal Aktif + Sebaran Kelas & Progres */}
      <div className="relative grid grid-cols-1 lg:grid-cols-12 gap-3.5">
        <section className="lg:col-span-7 bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
          <div className="cbtx-accent-strip h-1 w-full bg-gradient-to-r from-indigo-400 via-sky-400 to-teal-400" />
          <div className="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex flex-wrap items-center justify-between gap-2.5">
            <div className="flex items-center gap-3 min-w-0">
              <span className="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-teal-500 text-white flex items-center justify-center shrink-0 shadow-sm cbtx-icon-bob-1">
                <Calendar className="w-5 h-5" />
              </span>
              <div className="min-w-0">
                <h2 className="font-display text-base font-bold cbtx-panel-title">
                  Jadwal Ujian CBT Berlangsung
                </h2>
                <p className="text-xs text-slate-600 mt-0.5 tabular-nums">
                  {activeJadwal.length} jadwal aktif tersinkron · {db.cbt_sesi.length} sesi · {formatShortDateId(todayIso)}
                </p>
              </div>
            </div>
            <div className="flex items-center gap-2 shrink-0">
              <button
                type="button"
                onClick={() => onNavigate('cbtjadwal')}
                className="px-3 py-1.5 text-xs font-semibold text-teal-800 bg-white/90 hover:bg-teal-50 border border-teal-200 rounded-lg whitespace-nowrap cursor-pointer shadow-xs"
              >
                Kelola Jadwal
              </button>
              <button
                type="button"
                onClick={() => onNavigate('cbtstatus')}
                className="px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-sky-600 to-teal-600 hover:from-sky-700 hover:to-teal-700 rounded-lg shadow-xs whitespace-nowrap cursor-pointer"
              >
                Monitor Status Siswa
              </button>
            </div>
          </div>

          <div className="p-3 sm:p-4">
            {activeJadwal.length === 0 ? (
              <div className="py-10 text-center text-xs text-slate-600 bg-gradient-to-br from-sky-50/70 to-teal-50/50 rounded-xl border border-dashed border-sky-200">
                <Calendar className="w-8 h-8 mx-auto text-teal-400 mb-2 cbtx-icon-bob-2" />
                Belum ada jadwal ujian aktif saat ini.
              </div>
            ) : (
              <div className="space-y-2.5">
                {activeJadwal.map((j, idx) => {
                  const bank = db.cbt_bank_soal.find((b) => b.id_bank === j.id_bank);
                  const mapel = db.master_mapel.find((m) => m.id_mapel === bank?.bank_mapel_id);
                  const jenis = db.cbt_jenis.find((jn) => jn.id_jenis === j.id_jenis);
                  const targetClasses = getMatchingBankClasses(bank, db.master_kelas);
                  const targetIds = new Set<number>();
                  for (const k of targetClasses) {
                    for (const sid of k.jumlah_siswa) targetIds.add(sid);
                  }
                  const targetTotal = targetIds.size > 0 ? targetIds.size : Math.max(totalPeserta, 1);
                  const durRows = db.cbt_durasi_siswa.filter((d) => d.id_jadwal === j.id_jadwal);
                  const runningNow = durRows.filter((d) => d.status === 1).length;
                  const doneNow = durRows.filter((d) => d.status === 2).length;
                  const runningPct = Math.min(100, Math.round((runningNow / targetTotal) * 100));
                  const donePct = Math.min(100, Math.round((doneNow / targetTotal) * 100));
                  const phase = getJadwalPhase(j, todayIso);
                  const barGrad = BAR_COLORS[idx % BAR_COLORS.length];

                  const pwSlots: string[] = [];
                  const pwNameSet = new Set<string>();
                  const slotEntries = db.cbt_pengawas.filter(
                    (p) => p.id_jadwal === j.id_jadwal && Array.isArray(p.id_guru) && p.id_guru.length > 0
                  );
                  const multiSlot = slotEntries.length > 1;
                  for (const pw of slotEntries) {
                    const ruang = db.cbt_ruang.find((r) => r.id_ruang === pw.id_ruang);
                    const sesi = db.cbt_sesi.find((s) => s.id_sesi === pw.id_sesi);
                    const slotTag =
                      multiSlot && (ruang || sesi)
                        ? ` (${[ruang?.kode_ruang || `R${pw.id_ruang}`, sesi?.kode_sesi || `S${pw.id_sesi}`].join('·')})`
                        : '';
                    for (const gid of pw.id_guru) {
                      const gName = db.master_guru.find((g) => g.id_guru === Number(gid))?.nama_guru;
                      if (gName) {
                        pwNameSet.add(gName);
                        pwSlots.push(`${gName}${slotTag}`);
                      }
                    }
                  }
                  if (Array.isArray(j.pengawas)) {
                    for (const gid of j.pengawas) {
                      const gName = db.master_guru.find((g) => g.id_guru === Number(gid))?.nama_guru;
                      if (gName && !pwNameSet.has(gName)) {
                        pwNameSet.add(gName);
                        pwSlots.push(gName);
                      }
                    }
                  }
                  const pengawasAdminText = Array.from(new Set(pwSlots)).join(', ');

                  return (
                    <div
                      key={j.id_jadwal}
                      className="cbtx-card group rounded-xl border border-sky-200/80 hover:border-teal-300 bg-gradient-to-r from-sky-50/55 via-white to-white hover:shadow-sm"
                    >
                      <div className={`cbtx-accent-strip h-1 w-full bg-gradient-to-r ${barGrad}`} />
                      <div className="p-3 space-y-2">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                          <div className="flex items-start gap-3 min-w-0">
                            <span
                              className={`cbtx-card-icon w-9 h-9 rounded-xl bg-gradient-to-br ${barGrad} text-white flex items-center justify-center shrink-0 shadow-xs`}
                            >
                              <CalendarCheck className="w-4 h-4" />
                            </span>
                            <div className="min-w-0">
                              <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-600 tabular-nums">
                                <span className="font-mono font-bold text-slate-800">
                                  {bank?.bank_kode || '-'}
                                </span>
                                <span>·</span>
                                <span className="font-semibold text-teal-700">
                                  {jenis?.kode_jenis || '-'}
                                </span>
                                <span>·</span>
                                <span
                                  className={`font-semibold ${
                                    phase === 'berlangsung'
                                      ? 'text-emerald-700'
                                      : phase === 'akan_datang'
                                        ? 'text-sky-700'
                                        : 'text-amber-700'
                                  }`}
                                >
                                  {phase === 'berlangsung'
                                    ? 'Berlangsung'
                                    : phase === 'akan_datang'
                                      ? 'Akan Datang'
                                      : 'Berakhir'}
                                </span>
                              </div>
                              <div className="cbtx-hover-text text-sm font-bold text-slate-900 truncate mt-0.5">
                                {mapel?.nama_mapel || bank?.bank_nama || '-'}
                              </div>
                              <div className="text-[11px] text-slate-600 truncate mt-0.5">
                                {targetClasses.map((k) => k.nama_kelas).join(', ') ||
                                  `Tingkat ${bank?.bank_level || '-'}`}
                              </div>
                              <div
                                className={`text-[11px] mt-0.5 flex items-center gap-1 truncate ${
                                  pengawasAdminText ? 'text-indigo-700 font-medium' : 'text-slate-400'
                                }`}
                              >
                                <UserCheck className="w-3 h-3 shrink-0" />
                                <span className="truncate">
                                  Pengawas Ujian: {pengawasAdminText || 'Belum diatur'}
                                </span>
                              </div>
                            </div>
                          </div>

                          <div className="text-right shrink-0 tabular-nums">
                            <div className="font-mono text-xs font-bold text-sky-800">
                              {j.durasi_ujian} Menit
                            </div>
                            <div className="text-[11px] text-slate-500 mt-0.5">
                              {formatShortDateId(j.tgl_mulai)} s/d {formatShortDateId(j.tgl_selesai)}
                            </div>
                          </div>
                        </div>

                        <div className="space-y-1">
                          <div className="flex items-center justify-between text-[11px] text-slate-600 tabular-nums">
                            <span>
                              {runningNow} sedang ujian · {doneNow} selesai dari {targetTotal} siswa
                            </span>
                            <span className="font-mono font-bold text-slate-800">
                              {Math.min(100, runningPct + donePct)}%
                            </span>
                          </div>
                          <div className="h-2 w-full rounded-full bg-sky-100/80 overflow-hidden flex">
                            {donePct > 0 && (
                              <div
                                style={{ width: `${donePct}%` }}
                                className="relative h-full bg-gradient-to-r from-emerald-500 to-teal-400 cbtx-bar-shimmer"
                              />
                            )}
                            {runningPct > 0 && (
                              <div
                                style={{ width: `${runningPct}%` }}
                                className="relative h-full bg-gradient-to-r from-sky-400 to-indigo-400 cbtx-bar-shimmer"
                              />
                            )}
                          </div>
                        </div>
                      </div>
                    </div>
                  );
                })}
              </div>
            )}
          </div>
        </section>

        {/* Scheduled Exam Participant Distribution */}
        <section className="lg:col-span-5 bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs flex flex-col">
          <div className="cbtx-accent-strip h-1 w-full bg-gradient-to-r from-emerald-400 via-teal-400 to-sky-400 shrink-0" />
          <div className="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex items-start justify-between gap-2 shrink-0">
            <div className="flex items-center gap-2.5 min-w-0">
              <span className="w-9 h-9 rounded-xl bg-gradient-to-br from-teal-500 to-emerald-500 text-white flex items-center justify-center shrink-0 shadow-xs cbtx-icon-bob-3">
                <Users className="w-4 h-4" />
              </span>
              <div className="min-w-0">
                <h2 className="font-display text-sm sm:text-base font-bold cbtx-panel-title leading-tight truncate">
                  Sebaran Peserta &amp; Progres
                </h2>
                <p className="text-[11px] text-slate-600 mt-0.5 tabular-nums">
                  {activeSelectedJadwal
                    ? `${activeSelectedJadwal.totalSiswa} siswa · ${activeSelectedJadwal.classRows.length} kelas terjadwal`
                    : `${scheduledExamStats.length} ujian terjadwal · ${totalScheduledUnique} peserta`}
                </p>
              </div>
            </div>
            <Clock className="w-4 h-4 text-teal-600 shrink-0 mt-1 cbtx-icon-bob-2" />
          </div>

          <div className="p-3 sm:p-4 flex flex-col flex-1 min-h-0 gap-3">
            {scheduledExamStats.length > 0 && (
              <div className="shrink-0">
                <select
                  value={activeSelectedJadwal ? String(activeSelectedJadwal.idJadwal) : 'ALL'}
                  onChange={(e) => setSelectedJadwalId(e.target.value)}
                  className="w-full px-3 py-2 text-xs font-medium text-slate-800 bg-sky-50/70 border border-sky-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500/25 focus:border-teal-400 cursor-pointer"
                >
                  <option value="ALL">Semua Ujian Terjadwal ({scheduledExamStats.length})</option>
                  {scheduledExamStats.map((ex) => (
                    <option key={ex.idJadwal} value={String(ex.idJadwal)}>
                      {ex.namaMapel} ({ex.kodeJenis}) — {ex.totalSiswa} siswa
                    </option>
                  ))}
                </select>
              </div>
            )}

            <div className="max-h-[320px] overflow-y-auto pr-1 space-y-2.5 flex-1">
              {scheduledExamStats.length === 0 ? (
                <div className="py-8 px-3 text-center text-xs text-slate-600 bg-gradient-to-br from-sky-50/70 to-teal-50/50 rounded-xl border border-dashed border-sky-200 space-y-2">
                  <Calendar className="w-6 h-6 mx-auto text-teal-400 cbtx-icon-bob-1" />
                  <p className="font-medium text-slate-700">Belum ada ujian yang dijadwalkan.</p>
                  <button
                    type="button"
                    onClick={() => onNavigate('cbtjadwal')}
                    className="px-3 py-1.5 text-[11px] font-semibold text-teal-800 bg-white hover:bg-teal-50 border border-teal-200 rounded-lg cursor-pointer"
                  >
                    Kelola Jadwal Ujian
                  </button>
                </div>
              ) : activeSelectedJadwal ? (
                (() => {
                  const maxClassInExam = Math.max(
                    ...activeSelectedJadwal.classRows.map((c) => c.jumlahSiswa),
                    1
                  );
                  return (
                    <>
                      <div className="rounded-xl bg-gradient-to-r from-sky-50/80 to-teal-50/70 border border-sky-200/80 p-3 space-y-1.5">
                        <div className="flex items-start justify-between gap-2">
                          <div className="min-w-0">
                            <div className="text-xs font-bold text-slate-900 truncate">
                              {activeSelectedJadwal.namaMapel}
                            </div>
                            <div className="text-[11px] text-slate-600 tabular-nums mt-0.5">
                              {activeSelectedJadwal.kodeJenis} · {formatShortDateId(activeSelectedJadwal.tglMulai)} s/d {formatShortDateId(activeSelectedJadwal.tglSelesai)}
                            </div>
                          </div>
                          <span className="font-mono text-xs font-bold text-teal-800 tabular-nums shrink-0">
                            {activeSelectedJadwal.totalSiswa} siswa
                          </span>
                        </div>
                        <div className="text-[11px] text-slate-600 tabular-nums">
                          {activeSelectedJadwal.selesai} selesai · {activeSelectedJadwal.berjalan} berjalan · {activeSelectedJadwal.belum} belum
                        </div>
                      </div>

                      {activeSelectedJadwal.classRows.length === 0 ? (
                        <div className="py-5 px-3 text-center text-xs text-slate-500 bg-sky-50/50 rounded-xl border border-dashed border-sky-200">
                          Belum ada kelas yang dialokasikan pada ujian ini.
                        </div>
                      ) : (
                        activeSelectedJadwal.classRows.map((c, idx) => {
                          const widthPct =
                            c.jumlahSiswa > 0 ? Math.max(8, Math.round((c.jumlahSiswa / maxClassInExam) * 100)) : 0;
                          const grad = BAR_COLORS[idx % BAR_COLORS.length];
                          return (
                            <div key={c.idKelas} className="space-y-1">
                              <div className="flex items-center justify-between text-xs gap-2">
                                <span className="font-semibold text-slate-800 truncate">{c.namaKelas}</span>
                                <span className="font-mono font-bold text-slate-700 tabular-nums shrink-0">
                                  {c.jumlahSiswa} siswa
                                </span>
                              </div>
                              <div className="h-2 w-full rounded-full bg-sky-100/80 overflow-hidden">
                                {widthPct > 0 && (
                                  <div
                                    className={`relative h-full rounded-full bg-gradient-to-r ${grad} cbtx-bar-shimmer`}
                                    style={{ width: `${widthPct}%` }}
                                  />
                                )}
                              </div>
                              <div className="text-[11px] text-slate-500 tabular-nums">
                                {c.selesai} selesai · {c.berjalan} berjalan · {Math.max(0, c.jumlahSiswa - c.selesai - c.berjalan)} belum
                              </div>
                            </div>
                          );
                        })
                      )}
                    </>
                  );
                })()
              ) : (
                scheduledExamStats.map((ex, idx) => {
                  const denom = Math.max(ex.totalSiswa, 1);
                  const donePct = ex.totalSiswa > 0 ? Math.min(100, Math.round((ex.selesai / denom) * 100)) : 0;
                  const runPct = ex.totalSiswa > 0 ? Math.min(100 - donePct, Math.round((ex.berjalan / denom) * 100)) : 0;
                  const accent = BAR_COLORS[idx % BAR_COLORS.length];
                  return (
                    <button
                      key={ex.idJadwal}
                      type="button"
                      onClick={() => setSelectedJadwalId(String(ex.idJadwal))}
                      className="cbtx-card group w-full text-left rounded-xl border border-sky-200/80 hover:border-teal-300 bg-gradient-to-r from-sky-50/50 via-white to-white hover:shadow-sm p-2.5 space-y-1.5 cursor-pointer"
                    >
                      <div className="flex items-start justify-between gap-2">
                        <div className="min-w-0">
                          <div className="flex items-center gap-1.5 text-[11px] text-slate-600 tabular-nums">
                            <span className="font-bold text-teal-700">{ex.kodeJenis}</span>
                            <span>·</span>
                            <span className={ex.status === 1 ? 'text-emerald-700 font-semibold' : 'text-slate-500'}>
                              {ex.status === 1 ? 'Aktif' : 'Nonaktif'}
                            </span>
                          </div>
                          <div className="cbtx-hover-text text-xs font-bold text-slate-900 truncate mt-0.5">
                            {ex.namaMapel}
                          </div>
                        </div>
                        <span className="font-mono text-xs font-bold text-slate-800 tabular-nums shrink-0">
                          {ex.totalSiswa} siswa
                        </span>
                      </div>

                      <div className="text-[11px] text-slate-600 truncate tabular-nums">
                        {ex.classRows.length > 0
                          ? ex.classRows.map((c) => `${c.namaKelas}: ${c.jumlahSiswa}`).join(' · ')
                          : 'Belum ada kelas target'}
                      </div>

                      <div className="h-2 w-full rounded-full bg-sky-100/80 overflow-hidden flex">
                        {donePct > 0 && (
                          <div
                            className={`relative h-full bg-gradient-to-r ${accent} cbtx-bar-shimmer`}
                            style={{ width: `${donePct}%` }}
                          />
                        )}
                        {runPct > 0 && (
                          <div
                            className="relative h-full bg-gradient-to-r from-amber-400 to-orange-400 cbtx-bar-shimmer"
                            style={{ width: `${runPct}%` }}
                          />
                        )}
                      </div>

                      <div className="flex items-center justify-between text-[11px] text-slate-500 tabular-nums">
                        <span>
                          {ex.selesai} selesai · {ex.berjalan} berjalan · {ex.belum} belum
                        </span>
                        <span className="font-mono shrink-0 ml-2">
                          {formatShortDateId(ex.tglMulai)}
                        </span>
                      </div>
                    </button>
                  );
                })
              )}
            </div>
          </div>
        </section>
      </div>

      {/* Pengumuman Terbaru */}
      <section className="relative bg-white/85 backdrop-blur-md border border-sky-200/80 rounded-2xl overflow-hidden shadow-xs">
        <div className="cbtx-accent-strip h-1 w-full bg-gradient-to-r from-sky-400 via-indigo-400 to-teal-400" />
        <div className="cbtx-panel-head px-4 py-3 border-b border-sky-100/90 flex items-center justify-between">
          <div className="flex items-center gap-2.5">
            <span className="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-sky-500 text-white flex items-center justify-center shadow-xs cbtx-icon-bob-2">
              <Megaphone className="w-4 h-4" />
            </span>
            <h2 className="font-display text-sm sm:text-base font-bold cbtx-panel-title">
              Pengumuman Terbaru
            </h2>
          </div>
          <button
            type="button"
            onClick={() => onNavigate('pengumuman')}
            className="text-xs font-semibold text-teal-700 hover:text-sky-800 hover:underline cursor-pointer"
          >
            Kelola Pengumuman
          </button>
        </div>
        <div className="p-3 sm:p-4 grid grid-cols-1 md:grid-cols-2 gap-3">
          {(() => {
            const visiblePosts = db.post
              .filter((p) => {
                if (isAdmin) return true;
                const k = String(p.kepada || '').trim().toLowerCase();
                return k === '' || k === 'all' || k === 'semua' || k.includes('guru');
              })
              .slice(0, 4);
            if (visiblePosts.length === 0) {
              return <p className="text-xs text-slate-500 py-6 text-center md:col-span-2">Belum ada pengumuman.</p>;
            }
            return visiblePosts.map((p, idx) => {
              const author = db.users_profile.find((u) => u.id_user === p.dari);
              const accent = BAR_COLORS[idx % BAR_COLORS.length];
              const k = String(p.kepada || '').trim().toLowerCase();
              const targetLabel = k.includes('guru')
                ? 'Khusus Guru'
                : k.includes('siswa') || k.includes('peserta')
                ? 'Khusus Siswa'
                : 'Semua Pengguna';
              return (
                <div
                  key={p.id_post}
                  className="cbtx-card bg-gradient-to-b from-sky-50/55 to-white border border-sky-200/80 rounded-xl hover:border-teal-300"
                >
                  <div className={`cbtx-accent-strip h-1 w-full bg-gradient-to-r ${accent}`} />
                  <div className="p-3.5">
                    <div className="flex items-center justify-between gap-2 text-xs text-slate-500 mb-1">
                      <span className="cbtx-hover-text font-bold text-slate-800 truncate">
                        {author?.nama_lengkap || 'Admin'} · <span className="font-medium text-teal-700">{targetLabel}</span>
                      </span>
                      <span className="tabular-nums shrink-0">{p.tanggal}</span>
                    </div>
                    <p className="text-xs text-slate-700 leading-relaxed">{p.text}</p>
                  </div>
                </div>
              );
            });
          })()}
        </div>
      </section>
    </div>
  );
};
