import React, { useEffect, useRef, useState } from 'react';
import { DateInput } from '../DateInput.tsx';
import { formatDateDDMMYYYY } from '../../utils/dateFormat.ts';
import {
  Home,
  Building2,
  Settings,
  Briefcase,
  Printer,
  Edit,
  Users,
  RefreshCw,
  BarChart3,
  Trash2,
  KeyRound,
  CheckCircle2,
  Search,
  Plus,
  ArrowRight,
  Clock,
  AlertTriangle,
  Loader2,
  ChevronDown,
  Check,
  X,
  Wand2,
  Copy,
  Activity,
  BookOpen,
  Award,
  CalendarDays,
  Download,
  FlaskConical,
  Layers,
  Database,
  Lock,
} from 'lucide-react';
import { apiFetch } from './api.ts';
import { AdminBankSoal } from './AdminBankSoal.tsx';
import { AdminPrintAndAnalisa } from './AdminPrintAndAnalisa.tsx';
import { ConfirmDeleteModal } from '../ConfirmDeleteModal.tsx';
import { ADMIN_DELETE_LOCK_TITLE, isCurrentActorAdmin } from '../../utils/deleteGuard.ts';
import type {
  CbtAdmin,
  CbtKelas,
  CbtMapel,
  CbtNilai,
  CbtPaketSoal,
  CbtSetId,
  CbtSiswa,
  CbtSiswaUjian,
  CbtTes,
  CbtTugas,
  CbtUjian,
  CbtUploadFile,
} from './types.ts';
import type { StsReportSettings } from '../../types.ts';

export type AdminTab =
  | 'dashboard'
  | 'upl_siswa'
  | 'daftar_soal'
  | 'upl_filesoal'
  | 'cetak_kartu'
  | 'cetak_absen'
  | 'berita_acara'
  | 'hasil_peserta'
  | 'daftar_tesbaru'
  | 'daftar_peserta'
  | 'analisa';

interface Props {
  school: CbtAdmin | null;
  stsSettings?: StsReportSettings;
  loginLogoUrl?: string;
  activeAcademicYear?: string;
  initialUser?: { Username: string; Nama: string; role: string } | null;
  activeTab?: AdminTab;
  allowedTabs?: AdminTab[];
  onTabChange?: (tab: AdminTab) => void;
  hideSidebar?: boolean;
  isStudentView?: boolean;
  studentPlayer?: {
    namaSiswa: string;
    nomerUjian: string;
    nik: string;
    kodeKelas: string;
    namaKelas: string;
    level: string;
  } | null;
  studentDefaultClass?: string;
  onBackPortal?: () => void;
  onDataChanged: () => void;
}

const TAB_LABELS: Record<AdminTab, string> = {
  dashboard: 'Dashboard',
  upl_siswa: 'Data Siswa Ujian',
  daftar_soal: 'Bank Soal',
  upl_filesoal: 'Media Permainan',
  cetak_kartu: 'Cetak Kartu Ujian',
  cetak_absen: 'Cetak Daftar Hadir',
  berita_acara: 'Berita Acara Ujian',
  hasil_peserta: 'Hasil Peserta & Daftar Nilai',
  daftar_tesbaru: 'Setting & Jadwal Tes',
  daftar_peserta: 'Status Peserta & Reset Login',
  analisa: 'Analisa Butir Soal',
};

const TAB_DESCRIPTIONS: Record<AdminTab, string> = {
  dashboard: '',
  upl_siswa: 'Data peserta ujian yang tersinkronisasi langsung dengan data siswa aktif.',
  daftar_soal: '',
  upl_filesoal: 'Daftar tautan URL media permainan interaktif untuk pembelajaran dan evaluasi.',
  cetak_kartu: 'Pratinjau dan cetak kartu login peserta ujian per kelas atau seluruh siswa.',
  cetak_absen: 'Format daftar hadir peserta ujian siap cetak dengan ruang tanda tangan.',
  berita_acara: 'Dokumen berita acara pelaksanaan ujian untuk kebutuhan administrasi ruang.',
  hasil_peserta: 'Rekap hasil pengerjaan peserta, ekspor data, dan pemeriksaan jawaban esai.',
  daftar_tesbaru: 'Atur jadwal pelaksanaan tes, kelas sasaran, durasi, serta token ujian.',
  daftar_peserta: 'Pantau progres peserta yang sedang mengerjakan dan lakukan reset bila diperlukan.',
  analisa: 'Evaluasi tingkat kesukaran dan sebaran jawaban tiap butir soal.',
};

const inputCls =
  'w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 outline-none transition-all';

const labelCls = 'block text-xs font-medium text-slate-600 mb-1.5';

const primaryBtnCls =
  'inline-flex items-center justify-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60';

function isValidStudentParticipant(nomerUjian: string, nama: string) {
  const n = String(nomerUjian || '').trim().toLowerCase();
  const name = String(nama || '').trim().toLowerCase();
  if (!n || n === 'admin' || name === 'admin') return false;
  if (/^u01[35]$/.test(n) || /^u01[35]$/.test(name)) return false;
  return true;
}

export const AdminPanel: React.FC<Props> = ({
  school,
  stsSettings,
  loginLogoUrl,
  activeAcademicYear,
  initialUser,
  activeTab,
  allowedTabs,
  onTabChange,
  hideSidebar = false,
  isStudentView = false,
  studentPlayer = null,
  studentDefaultClass = '',
  onBackPortal,
  onDataChanged,
}) => {
  const adminUser = initialUser || { Username: 'admin', Nama: 'Administrator', role: 'admin' };
  const canAccessTab = (t: AdminTab): boolean => !allowedTabs || allowedTabs.includes(t);

  const [internalTab, setInternalTab] = useState<AdminTab>(activeTab || 'dashboard');
  const tab = activeTab ?? internalTab;
  const setTab = (next: AdminTab) => {
    if (!canAccessTab(next)) return;
    setInternalTab(next);
    if (onTabChange) {
      onTabChange(next);
    }
  };
  useEffect(() => {
    if (activeTab) {
      setInternalTab(activeTab);
    }
  }, [activeTab]);
  const [toast, setToast] = useState('');

  // Data states
  const [setids, setSetids] = useState<CbtSetId[]>([]);
  const [kelas, setKelas] = useState<CbtKelas[]>([]);
  const [mapel, setMapel] = useState<CbtMapel[]>([]);
  const [siswa, setSiswa] = useState<CbtSiswa[]>([]);
  const [paketsoal, setPaketsoal] = useState<CbtPaketSoal[]>([]);
  const [tugas, setTugas] = useState<CbtTugas[]>([]);
  const [ujian, setUjian] = useState<CbtUjian[]>([]);
  const [tesTypes, setTesTypes] = useState<CbtTes[]>([]);
  const [peserta, setPeserta] = useState<(CbtSiswaUjian & { XNamaSiswa?: string; XRuang?: string; terjawab?: number })[]>([]);
  const [nilai, setNilai] = useState<(CbtNilai & { XNamaSiswa?: string; XNamaMapel?: string; XKKM?: number })[]>([]);
  const [files, setFiles] = useState<CbtUploadFile[]>([]);
  const [syncing, setSyncing] = useState(false);
  const [syncSource, setSyncSource] = useState<'utama' | 'simulasi' | 'semua'>('semua');
  const [savedSyncSource, setSavedSyncSource] = useState<'utama' | 'simulasi' | 'semua'>('semua');
  const [syncAvailable, setSyncAvailable] = useState({
    utamaKelas: 0,
    utamaSiswa: 0,
    simKelas: 0,
    simSiswa: 0,
  });
  const [loading, setLoading] = useState(true);
  const [hasLoaded, setHasLoaded] = useState(false);
  const [loadError, setLoadError] = useState('');
  const [deleteConfirm, setDeleteConfirm] = useState<{
    title: string;
    itemName: string;
    message: string;
    warningText?: string;
    confirmLabel?: string;
    onConfirm: () => Promise<void>;
  } | null>(null);
  const [deletingAction, setDeletingAction] = useState(false);

  // Inline create forms
  const getLocalTodayIso = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  };
  const toTimeInputVal = (raw?: string | null, fallback = '07:00') => {
    const m = String(raw || '').trim().match(/^(\d{1,2}):(\d{2})/);
    if (!m) return fallback;
    return `${String(Math.min(23, Math.max(0, Number(m[1])))).padStart(2, '0')}:${String(Math.min(59, Math.max(0, Number(m[2])))).padStart(2, '0')}`;
  };
  const toTimeHmsVal = (raw?: string | null, fallback = '07:00:00') => {
    const m = String(raw || '').trim().match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
    if (!m) return fallback;
    return `${String(Math.min(23, Math.max(0, Number(m[1])))).padStart(2, '0')}:${String(Math.min(59, Math.max(0, Number(m[2])))).padStart(2, '0')}:${String(Math.min(59, Math.max(0, Number(m[3] || 0)))).padStart(2, '0')}`;
  };
  const formatDateId = (iso?: string | null) => formatDateDDMMYYYY(iso, '-');
  const getUjianScheduleBadge = (u: CbtUjian): { label: string; cls: string; state: 'open' | 'upcoming' | 'ended' | 'inactive' } => {
    if (u.XStatusUjian !== '1') {
      return { label: 'Selesai / Nonaktif', cls: 'text-slate-500', state: 'inactive' };
    }
    const now = new Date();
    const nowKey = `${getLocalTodayIso()} ${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}:${String(now.getSeconds()).padStart(2, '0')}`;
    const startDate = u.XTglUjian || getLocalTodayIso();
    const startTime = toTimeHmsVal(u.XJamUjian, '00:00:00');
    const endDate = (u.XTglSelesai || '').trim() || startDate;
    const endTime = toTimeHmsVal(u.XBatasMasuk, '23:59:00');
    if (nowKey < `${startDate} ${startTime}`) {
      return { label: 'Aktif · Belum Mulai', cls: 'text-amber-700', state: 'upcoming' };
    }
    if (nowKey > `${endDate} ${endTime}`) {
      return { label: 'Aktif · Jadwal Berakhir', cls: 'text-rose-600', state: 'ended' };
    }
    return { label: 'Aktif · Dibuka', cls: 'text-emerald-700', state: 'open' };
  };

  const [newUjian, setNewUjian] = useState(() => {
    const todayIso = getLocalTodayIso();
    return {
      XKodeUjian: 'UH',
      XKodeSoal: '',
      XKodeKelas: '',
      XTglUjian: todayIso,
      XJamUjian: '07:00',
      XTglSelesai: todayIso,
      XBatasMasuk: '23:59',
      XLamaUjian: '01:00:00',
      XSesi: 1,
      XAcakSoal: 'Y',
      XHpSleep2Mnt: 'Y' as 'Y' | 'T',
    };
  });
  const [ujianTingkat, setUjianTingkat] = useState('');
  const [selectedUjianKelas, setSelectedUjianKelas] = useState<string[]>([]);
  const [kelasPickerOpen, setKelasPickerOpen] = useState(false);
  const [kelasPickerError, setKelasPickerError] = useState('');
  const [ujianScheduleError, setUjianScheduleError] = useState('');
  const [editUjianModal, setEditUjianModal] = useState<{
    Urut: number;
    XKodeSoal: string;
    XKodeUjian: string;
    XTglUjian: string;
    XJamUjian: string;
    XTglSelesai: string;
    XBatasMasuk: string;
    XLamaUjian: string;
    XSesi: number;
    XHpSleep2Mnt: 'Y' | 'T';
    tingkat: string;
    kelasCodes: string[];
  } | null>(null);
  const [editUjianError, setEditUjianError] = useState('');
  const [editUjianSaving, setEditUjianSaving] = useState(false);
  const kelasPickerRef = useRef<HTMLDivElement | null>(null);
  const [siswaSearch, setSiswaSearch] = useState('');
  const [siswaSourceFilter, setSiswaSourceFilter] = useState<'ALL' | 'UMUM' | 'SIMULASI'>('ALL');
  const [siswaKelasFilter, setSiswaKelasFilter] = useState('ALL');
  const [genNomerOpen, setGenNomerOpen] = useState(false);
  const [genNomerLoading, setGenNomerLoading] = useState(false);
  const [genNomerForm, setGenNomerForm] = useState({
    targetKelas: 'ALL',
    prefix: 'U-26-',
    mode: 'global' as 'global' | 'per_kelas',
    startNumber: 1,
    digits: 3,
    sortBy: 'kelas_nama' as 'kelas_nama' | 'nama' | 'nis',
  });
  const [pesertaTingkat, setPesertaTingkat] = useState('');
  const [pesertaKelas, setPesertaKelas] = useState('');
  const [pesertaStatusFilter, setPesertaStatusFilter] = useState<'ALL' | 'Mengerjakan' | 'Selesai' | 'Belum Ujian'>('ALL');
  const [pesertaSearch, setPesertaSearch] = useState('');
  const [copiedToken, setCopiedToken] = useState('');
  const [ujianStatusFilter, setUjianStatusFilter] = useState<'ALL' | 'open' | 'upcoming' | 'ended' | 'inactive' | 'closed'>('ALL');
  const [ujianSearch, setUjianSearch] = useState('');

  useEffect(() => {
    if (!kelasPickerOpen) return;
    const handleOutside = (e: MouseEvent) => {
      if (kelasPickerRef.current && !kelasPickerRef.current.contains(e.target as Node)) {
        setKelasPickerOpen(false);
      }
    };
    document.addEventListener('mousedown', handleOutside);
    return () => document.removeEventListener('mousedown', handleOutside);
  }, [kelasPickerOpen]);

  const parseTargetKelasList = (raw?: string | null): string[] => {
    const s = String(raw || '').trim();
    if (!s) return [];
    const upper = s.toUpperCase();
    if (upper === 'ALL' || upper === 'SEMUA') return ['ALL'];
    const seen = new Set<string>();
    const out: string[] = [];
    for (const part of s.split(/[,;]+/)) {
      const t = part.trim();
      if (!t) continue;
      const k = t.toUpperCase();
      if (!seen.has(k)) {
        seen.add(k);
        out.push(t);
      }
    }
    return out;
  };

  const getKelasDisplayName = (kode: string): string => {
    if (kode.toUpperCase() === 'ALL' || kode.toUpperCase() === 'SEMUA') return 'Semua Kelas';
    const found = kelas.find((k) => k.XKodeKelas === kode);
    return found?.XNamaKelas || kode;
  };

  const formatTargetKelasText = (raw?: string | null): string => {
    const list = parseTargetKelasList(raw);
    if (list.length === 0) return '-';
    if (list.includes('ALL')) return 'Semua Kelas';
    return list.map((code) => getKelasDisplayName(code)).join(', ');
  };

  const flash = (msg: string) => {
    setToast(msg);
    setTimeout(() => setToast(''), 3000);
  };

  const loadAll = async (notifyParent: boolean | unknown = false) => {
    const shouldNotify = notifyParent === true;
    setLoadError('');
    if (!hasLoaded) {
      setLoading(true);
    }
    try {
      if (isStudentView) {
        const [boot, k, fl] = await Promise.all([
          apiFetch<any>('/api/bootstrap'),
          apiFetch<CbtKelas[]>('/api/kelas'),
          apiFetch<CbtUploadFile[]>('/api/files'),
        ]);
        setTesTypes(boot.tesTypes || []);
        setKelas(k);
        setFiles(fl);
      } else {
        const [boot, st, k, m, sw, pk, tg, uj, ps, nl, fl] = await Promise.all([
          apiFetch<any>('/api/bootstrap'),
          apiFetch<CbtSetId[]>('/api/setid'),
          apiFetch<CbtKelas[]>('/api/kelas'),
          apiFetch<CbtMapel[]>('/api/mapel'),
          apiFetch<CbtSiswa[]>('/api/siswa'),
          apiFetch<CbtPaketSoal[]>('/api/paketsoal'),
          apiFetch<CbtTugas[]>('/api/tugas'),
          apiFetch<CbtUjian[]>('/api/ujian'),
          apiFetch<any[]>('/api/peserta'),
          apiFetch<any[]>('/api/nilai'),
          apiFetch<CbtUploadFile[]>('/api/files'),
        ]);
        setTesTypes(boot.tesTypes || []);
        if (boot.syncSource === 'utama' || boot.syncSource === 'simulasi' || boot.syncSource === 'semua') {
          setSyncSource(boot.syncSource);
          setSavedSyncSource(boot.syncSource);
        }
        if (boot.syncAvailable) {
          setSyncAvailable({
            utamaKelas: Number(boot.syncAvailable.utamaKelas || 0),
            utamaSiswa: Number(boot.syncAvailable.utamaSiswa || 0),
            simKelas: Number(boot.syncAvailable.simKelas || 0),
            simSiswa: Number(boot.syncAvailable.simSiswa || 0),
          });
        }
        setSetids(st);
        setKelas(k);
        setMapel(m);
        setSiswa(sw);
        setPaketsoal(pk);
        setTugas(tg);
        setUjian(uj);
        setPeserta(ps);
        setNilai(nl);
        setFiles(fl);
        if (pk.length > 0 && !newUjian.XKodeSoal) {
          setNewUjian((prev) => ({ ...prev, XKodeSoal: pk[0].XKodeSoal }));
        }
      }
      setHasLoaded(true);
      if (shouldNotify) {
        onDataChanged();
      }
    } catch (err: any) {
      setLoadError(err?.message || 'Gagal memuat data Ujian CBT. Silakan coba lagi.');
    } finally {
      setLoading(false);
    }
  };

  const handleSyncMaster = async (sourceOverride?: 'utama' | 'simulasi' | 'semua') => {
    setSyncing(true);
    try {
      const targetSource = sourceOverride ?? undefined;
      const res = await apiFetch<{
        syncSource?: 'utama' | 'simulasi' | 'semua';
        counts?: {
          kelas: number;
          mapel: number;
          siswa: number;
          utamaKelas?: number;
          utamaSiswa?: number;
          simKelas?: number;
          simSiswa?: number;
          available?: {
            utamaKelas: number;
            utamaSiswa: number;
            simKelas: number;
            simSiswa: number;
          };
        };
      }>('/api/sync-master', {
        method: 'POST',
        body: JSON.stringify(targetSource ? { source: targetSource } : {}),
      });
      if (res.syncSource === 'utama' || res.syncSource === 'simulasi' || res.syncSource === 'semua') {
        setSyncSource(res.syncSource);
        setSavedSyncSource(res.syncSource);
      }
      if (res.counts?.available) {
        setSyncAvailable(res.counts.available);
      }
      await loadAll(true);
      const activeSrc = res.syncSource || targetSource || savedSyncSource;
      const srcLabel =
        activeSrc === 'simulasi'
          ? 'Data Simulasi'
          : activeSrc === 'utama'
            ? 'Data Utama'
            : 'Utama + Simulasi';
      flash(
        `Tersinkron dari ${srcLabel} (${res.counts?.kelas ?? 0} kelas, ${res.counts?.siswa ?? 0} siswa).`
      );
    } catch (err: any) {
      flash(err?.message || 'Gagal menyinkronkan data.');
    } finally {
      setSyncing(false);
    }
  };

  const handleClearPeserta = async () => {
    try {
      await apiFetch('/api/peserta/clear', { method: 'POST' });
      await loadAll(true);
      flash('Seluruh sesi peserta aktif berhasil dikosongkan.');
    } catch {
      flash('Gagal mengosongkan sesi peserta.');
    }
  };

  const handleCopyToken = async (token: string) => {
    const clean = String(token || '').trim();
    if (!clean) return;
    try {
      if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        await navigator.clipboard.writeText(clean);
      } else {
        throw new Error('Clipboard unavailable');
      }
    } catch {
      const ta = document.createElement('textarea');
      ta.value = clean;
      ta.setAttribute('readonly', '');
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.select();
      try {
        document.execCommand('copy');
      } finally {
        ta.remove();
      }
    }
    setCopiedToken(clean);
    flash(`Token ${clean} berhasil disalin.`);
    setTimeout(() => {
      setCopiedToken((prev) => (prev === clean ? '' : prev));
    }, 1800);
  };

  useEffect(() => {
    void loadAll(false);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [adminUser.Username]);

  const menuGroups: { label: string; icon: React.ReactNode; items: { id: AdminTab; label: string }[] }[] = [
    {
      label: 'Utama',
      icon: <Home className="w-4 h-4" />,
      items: [{ id: 'upl_filesoal', label: 'Media Permainan' }],
    },
    {
      label: 'Sistem',
      icon: <Settings className="w-4 h-4" />,
      items: [
        { id: 'upl_siswa', label: 'Data Siswa Ujian' },
      ],
    },
    {
      label: 'Bank Soal',
      icon: <Briefcase className="w-4 h-4" />,
      items: [
        { id: 'daftar_soal', label: 'Bank Soal' },
      ],
    },
    {
      label: 'Cetak',
      icon: <Printer className="w-4 h-4" />,
      items: [
        { id: 'cetak_kartu', label: 'Kartu Ujian' },
        { id: 'cetak_absen', label: 'Daftar Hadir' },
        { id: 'berita_acara', label: 'Berita Acara' },
        { id: 'hasil_peserta', label: 'Daftar Nilai' },
      ],
    },
    {
      label: 'Status Tes',
      icon: <Edit className="w-4 h-4" />,
      items: [
        { id: 'daftar_tesbaru', label: 'Setting Ujian & Token' },
        { id: 'daftar_peserta', label: 'Status & Reset Peserta' },
      ],
    },
  ];

  const isSimSiswa = (s: Pick<CbtSiswa, 'XKodeJurusan'>) =>
    String(s.XKodeJurusan || '').trim().toUpperCase() === 'SIMULASI';

  const filteredSiswaList = siswa.filter((s) => {
    if (siswaSourceFilter === 'SIMULASI' && !isSimSiswa(s)) return false;
    if (siswaSourceFilter === 'UMUM' && isSimSiswa(s)) return false;
    if (siswaKelasFilter !== 'ALL' && s.XKodeKelas !== siswaKelasFilter) return false;
    const q = siswaSearch.trim().toLowerCase();
    if (!q) return true;
    return (
      String(s.XNamaSiswa || '').toLowerCase().includes(q) ||
      String(s.XNomerUjian || '').toLowerCase().includes(q) ||
      String(s.XKodeKelas || '').toLowerCase().includes(q) ||
      String(s.XNIK || '').toLowerCase().includes(q)
    );
  });

  const getClassTingkat = (k: Pick<CbtKelas, 'XKodeLevel' | 'XKodeKelas' | 'XNamaKelas'>) => {
    const raw = String(k.XKodeLevel || '').trim();
    if (raw && raw.toUpperCase() !== 'ALL') return raw;
    const name = String(k.XNamaKelas || k.XKodeKelas || '').trim();
    const match = name.match(/^(Kelas\s*)?(\d+|VII|VIII|IX|X|XI|XII)\b/i);
    if (match) return match[2].toUpperCase();
    return name || 'Umum';
  };

  const pesertaTingkatList = Array.from(new Set(kelas.map(getClassTingkat))).sort((a, b) =>
    a.localeCompare(b, 'id', { numeric: true })
  );
  const activePesertaTingkat = pesertaTingkatList.includes(pesertaTingkat)
    ? pesertaTingkat
    : pesertaTingkatList[0] || '';
  const pesertaKelasOptions = kelas.filter((k) => getClassTingkat(k) === activePesertaTingkat);
  const activePesertaKelas = pesertaKelasOptions.some((k) => k.XKodeKelas === pesertaKelas)
    ? pesertaKelas
    : pesertaKelasOptions[0]?.XKodeKelas || '';
  const filteredPeserta = peserta.filter((p) =>
    activePesertaKelas ? p.XKodeKelas === activePesertaKelas : false
  );

  const activeUjianTingkat = pesertaTingkatList.includes(ujianTingkat)
    ? ujianTingkat
    : pesertaTingkatList[0] || '';
  const ujianKelasOptions = kelas.filter((k) => getClassTingkat(k) === activeUjianTingkat);
  const validSelectedUjianKelas = selectedUjianKelas.filter((code) =>
    ujianKelasOptions.some((k) => k.XKodeKelas === code)
  );

  const activeYear = activeAcademicYear || setids.find((s) => s.XStatus === '1')?.XKodeAY || '2026/2027';
  const activeExams = ujian.filter((u) => u.XStatusUjian === '1');

  const renderSyncBar = (sourceLabel: string) => (
    <div className="bg-sky-50/80 px-4 py-3 rounded-xl flex flex-wrap items-center justify-between gap-3">
      <p className="text-sm text-sky-900">
        Tersinkronisasi otomatis dengan menu <strong className="font-semibold">{sourceLabel}</strong> aplikasi saat ini.
      </p>
      <button
        type="button"
        onClick={() => handleSyncMaster()}
        disabled={syncing}
        className="inline-flex items-center gap-1.5 bg-white hover:bg-sky-100/70 text-sky-700 font-semibold text-xs px-3.5 py-2 rounded-lg shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60"
      >
        <RefreshCw className={`w-3.5 h-3.5 ${syncing ? 'animate-spin' : ''}`} />
        {syncing ? 'Menyinkronkan...' : 'Sinkronkan Sekarang'}
      </button>
    </div>
  );

  const ujianStats = ujian.reduce(
    (acc, u) => {
      const st = getUjianScheduleBadge(u).state;
      acc.total += 1;
      if (st === 'open') acc.open += 1;
      else if (st === 'upcoming') acc.upcoming += 1;
      else if (st === 'ended') acc.ended += 1;
      else acc.inactive += 1;
      return acc;
    },
    { total: 0, open: 0, upcoming: 0, ended: 0, inactive: 0 }
  );
  const ujianClosedCount = ujianStats.ended + ujianStats.inactive;
  const filteredUjianList = ujian.filter((u) => {
    const st = getUjianScheduleBadge(u).state;
    const matchStatus =
      ujianStatusFilter === 'ALL'
        ? true
        : ujianStatusFilter === 'closed'
        ? st === 'ended' || st === 'inactive'
        : st === ujianStatusFilter;
    if (!matchStatus) return false;
    const q = ujianSearch.trim().toLowerCase();
    if (!q) return true;
    const mapelName = mapel.find((m) => m.XKodeMapel === u.XKodeMapel)?.XNamaMapel || u.XKodeMapel || '';
    const kelasTxt = formatTargetKelasText(u.XKodeKelas);
    return (
      String(u.XKodeUjian || '').toLowerCase().includes(q) ||
      String(u.XKodeSoal || '').toLowerCase().includes(q) ||
      mapelName.toLowerCase().includes(q) ||
      String(u.XTokenUjian || '').toLowerCase().includes(q) ||
      kelasTxt.toLowerCase().includes(q)
    );
  });

  const pesertaClassRows = siswa
    .filter((s) => isValidStudentParticipant(s.XNomerUjian, s.XNamaSiswa))
    .filter((s) => (activePesertaKelas ? s.XKodeKelas === activePesertaKelas : true))
    .map((s) => {
      const attempt = peserta.find((p) => p.XNomerUjian === s.XNomerUjian);
      const answered = attempt ? Number(attempt.terjawab ?? 0) : 0;
      const totalQ = attempt ? Number(attempt.XJumSoal ?? 0) : 0;
      const pct = totalQ > 0 ? Math.min(100, Math.round((answered / totalQ) * 100)) : 0;
      const status: 'Mengerjakan' | 'Selesai' | 'Belum Ujian' = attempt
        ? attempt.XStatusUjian === '9'
          ? 'Selesai'
          : 'Mengerjakan'
        : 'Belum Ujian';
      return {
        student: s,
        attempt,
        status,
        answered,
        totalQ,
        pct,
        progress: attempt ? `${answered} / ${totalQ}` : '-',
        token: attempt?.XTokenUjian || '-',
        soal: attempt?.XKodeSoal || '-',
      };
    });
  const pesertaStats = pesertaClassRows.reduce(
    (acc, row) => {
      acc.total += 1;
      if (row.status === 'Mengerjakan') acc.working += 1;
      else if (row.status === 'Selesai') acc.done += 1;
      else acc.idle += 1;
      return acc;
    },
    { total: 0, working: 0, done: 0, idle: 0 }
  );
  const pesertaFilteredRows = pesertaClassRows.filter((row) => {
    if (pesertaStatusFilter !== 'ALL' && row.status !== pesertaStatusFilter) return false;
    const q = pesertaSearch.trim().toLowerCase();
    if (!q) return true;
    return (
      String(row.student.XNomerUjian || '').toLowerCase().includes(q) ||
      String(row.student.XNamaSiswa || '').toLowerCase().includes(q) ||
      String(row.student.XKodeKelas || '').toLowerCase().includes(q) ||
      String(row.soal || '').toLowerCase().includes(q) ||
      String(row.token || '').toLowerCase().includes(q)
    );
  });

  const usesCustomHero =
    tab === 'upl_siswa' ||
    tab === 'daftar_soal' ||
    tab === 'daftar_tesbaru' ||
    tab === 'daftar_peserta' ||
    tab === 'analisa' ||
    tab === 'hasil_peserta';

  return (
    <div className={usesCustomHero ? 'space-y-4' : 'space-y-5'}>
      {/* Clean Contextual Header Bar / Vibrant Hero */}
      {tab === 'daftar_tesbaru' ? (
        <div className="no-print relative overflow-hidden rounded-2xl bg-gradient-to-br from-rose-600 via-orange-500 to-amber-500 cbt-animated-gradient text-white px-4 py-3.5 md:px-5 md:py-4 shadow-md cbt-fade-up">
          <div aria-hidden="true" className="pointer-events-none absolute -top-14 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt-float-orb" />
          <div aria-hidden="true" className="pointer-events-none absolute -bottom-16 left-1/4 w-48 h-48 rounded-full bg-yellow-300/20 blur-2xl cbt-float-orb-reverse" />
          <div aria-hidden="true" className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep" />
          <div className="relative flex flex-wrap items-center justify-between gap-3">
            <div className="flex items-start gap-3 min-w-0 max-w-2xl">
              <div className="w-10 h-10 rounded-xl bg-white/20 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                <CalendarDays className="w-5 h-5 text-white" />
              </div>
              <div className="min-w-0 space-y-0.5">
                <div className="flex flex-wrap items-center gap-2 text-[11px] font-medium text-rose-100">
                  <span>Manajemen Ujian CBT</span>
                  <span aria-hidden="true">·</span>
                  <span className="font-mono tabular-nums">{ujianStats.total} jadwal</span>
                  <span aria-hidden="true">·</span>
                  <span className="font-mono tabular-nums">{ujianStats.open} dibuka</span>
                  <span aria-hidden="true">·</span>
                  <span className="font-mono tabular-nums">{paketsoal.length} paket soal</span>
                </div>
                <h2 className="text-lg md:text-xl font-bold tracking-tight text-white font-display">
                  {TAB_LABELS[tab]}
                </h2>
                <p className="text-xs text-orange-50/95 leading-snug">
                  {TAB_DESCRIPTIONS[tab]}
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
              {toast && (
                <div className="text-xs font-semibold text-emerald-900 bg-white/95 px-3 py-1.5 rounded-xl flex items-center gap-1.5 shadow-xs">
                  <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                  <span>{toast}</span>
                </div>
              )}
              {canAccessTab('daftar_peserta') && (
                <button
                  type="button"
                  onClick={() => setTab('daftar_peserta')}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <Users className="w-3.5 h-3.5" />
                  Status Peserta
                </button>
              )}
              {canAccessTab('daftar_soal') && (
                <button
                  type="button"
                  onClick={() => setTab('daftar_soal')}
                  className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-rose-700 bg-white hover:bg-rose-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <BookOpen className="w-3.5 h-3.5" />
                  Bank Soal
                </button>
              )}
            </div>
          </div>
        </div>
      ) : tab === 'daftar_peserta' ? (
        <div className="no-print relative overflow-hidden rounded-3xl bg-gradient-to-br from-cyan-600 via-blue-600 to-indigo-600 cbt-animated-gradient text-white px-5 py-4 md:px-6 md:py-5 shadow-lg shadow-blue-900/15 cbt-fade-up">
          <div aria-hidden="true" className="pointer-events-none absolute -top-16 -right-10 w-64 h-64 rounded-full bg-emerald-300/25 blur-3xl cbt-float-orb" />
          <div aria-hidden="true" className="pointer-events-none absolute -bottom-20 left-1/4 w-56 h-56 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb-reverse" />
          <div aria-hidden="true" className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep" />
          <div className="relative flex flex-wrap items-center justify-between gap-4">
            <div className="flex items-start gap-3.5 min-w-0 max-w-2xl">
              <div className="w-11 h-11 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-inner">
                <Activity className="w-5 h-5 text-white" />
              </div>
              <div className="min-w-0 space-y-1">
                <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-cyan-100">
                  <span>Monitoring Ujian CBT</span>
                  <span aria-hidden="true" className="text-white/40">·</span>
                  <span className="font-mono tabular-nums text-white">{pesertaStats.total} peserta</span>
                  <span aria-hidden="true" className="text-white/40">·</span>
                  <span className="font-mono tabular-nums">{pesertaStats.working} mengerjakan</span>
                  <span aria-hidden="true" className="text-white/40">·</span>
                  <span className="font-mono tabular-nums">{pesertaStats.done} selesai</span>
                </div>
                <h2 className="text-xl md:text-2xl font-extrabold tracking-tight text-white">
                  {TAB_LABELS[tab]}
                </h2>
                <p className="text-xs text-sky-50/95 leading-relaxed">
                  {TAB_DESCRIPTIONS[tab]}
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2 shrink-0">
              {toast && (
                <div className="text-xs font-semibold text-emerald-900 bg-white/95 px-3 py-1.5 rounded-xl flex items-center gap-1.5 shadow-xs">
                  <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                  <span>{toast}</span>
                </div>
              )}
              {canAccessTab('daftar_tesbaru') && (
                <button
                  type="button"
                  onClick={() => setTab('daftar_tesbaru')}
                  className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <CalendarDays className="w-3.5 h-3.5" />
                  Setting Ujian
                </button>
              )}
              <button
                type="button"
                onClick={loadAll}
                className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-indigo-800 bg-white hover:bg-cyan-50 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <RefreshCw className="w-3.5 h-3.5" />
                Muat Ulang
              </button>
              {peserta.length > 0 && (
                isCurrentActorAdmin() ? (
                  <button
                    type="button"
                    onClick={() =>
                      setDeleteConfirm({
                        title: 'Kosongkan Sesi Peserta',
                        itemName: `${peserta.length} sesi peserta aktif`,
                        message: 'Apakah Anda yakin ingin mengosongkan seluruh sesi peserta ujian yang sedang berjalan?',
                        warningText: 'Seluruh status pengerjaan peserta saat ini akan direset dan peserta harus masuk kembali jika ujian masih dibuka.',
                        confirmLabel: 'Ya, Kosongkan',
                        onConfirm: handleClearPeserta,
                      })
                    }
                    className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-rose-500/90 hover:bg-rose-600 border border-rose-300/40 rounded-xl shadow-sm transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                  >
                    <Trash2 className="w-3.5 h-3.5" />
                    Kosongkan Sesi
                  </button>
                ) : (
                  <button
                    type="button"
                    disabled
                    aria-disabled="true"
                    title={ADMIN_DELETE_LOCK_TITLE}
                    className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-slate-400 bg-slate-100/90 border border-slate-200 rounded-xl shadow-sm whitespace-nowrap shrink-0 cursor-not-allowed opacity-85"
                  >
                    <Lock className="w-3.5 h-3.5" />
                    Kosongkan Sesi
                  </button>
                )
              )}
            </div>
          </div>
        </div>
      ) : tab === 'dashboard' || tab === 'upl_siswa' || tab === 'daftar_soal' || tab === 'upl_filesoal' || tab === 'analisa' || tab === 'hasil_peserta' || tab === 'cetak_kartu' || tab === 'cetak_absen' || tab === 'berita_acara' ? null : (
        <div className="no-print bg-white rounded-2xl shadow-sm px-5 py-4 md:px-6 md:py-5 flex flex-wrap items-center justify-between gap-4">
          <div className="min-w-0">
            <h2 className="text-xl md:text-2xl font-bold text-slate-900 font-display tracking-tight">
              {TAB_LABELS[tab]}
            </h2>
            <p className="text-sm text-slate-500 mt-0.5 max-w-2xl">
              {TAB_DESCRIPTIONS[tab]}
            </p>
          </div>

          {toast && (
            <div className="flex items-center gap-2.5 shrink-0">
              <div className="text-xs font-medium text-emerald-700 bg-emerald-50 px-3 py-2 rounded-xl flex items-center gap-1.5">
                <CheckCircle2 className="w-3.5 h-3.5 shrink-0" />
                <span>{toast}</span>
              </div>
            </div>
          )}
        </div>
      )}

      <div className="flex flex-col lg:flex-row gap-5 items-start">
        {/* Optional Standalone Sidebar (hidden when driven by portal sub-menus) */}
        {!hideSidebar && (
          <aside className="no-print w-full lg:w-60 shrink-0 bg-white rounded-2xl shadow-sm p-3 text-sm space-y-1">
            {canAccessTab('dashboard') && (
              <button
                type="button"
                onClick={() => setTab('dashboard')}
                className={`w-full text-left px-3 py-2 rounded-xl font-medium flex items-center gap-2.5 transition-colors cursor-pointer ${
                  tab === 'dashboard'
                    ? 'bg-indigo-50 text-indigo-700 font-semibold'
                    : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                }`}
              >
                <Home className="w-4 h-4" /> Dashboard
              </button>
            )}

            {menuGroups
              .map((g) => ({ ...g, items: g.items.filter((it) => canAccessTab(it.id)) }))
              .filter((g) => g.items.length > 0)
              .map((g) => (
                <div key={g.label} className="pt-2">
                  <div className="px-3 py-1.5 text-xs font-semibold text-slate-400 flex items-center gap-2">
                    {g.icon} {g.label}
                  </div>
                  <div className="space-y-0.5 mt-0.5">
                    {g.items.map((it) => (
                      <button
                        type="button"
                        key={it.id}
                        onClick={() => setTab(it.id)}
                        className={`w-full text-left px-3 py-1.5 pl-9 rounded-xl transition-colors text-xs cursor-pointer ${
                          tab === it.id
                            ? 'bg-indigo-50 text-indigo-700 font-semibold'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                        }`}
                      >
                        {it.label}
                      </button>
                    ))}
                  </div>
                </div>
              ))}

            {canAccessTab('analisa') && (
              <button
                type="button"
                onClick={() => setTab('analisa')}
                className={`w-full text-left px-3 py-2 rounded-xl font-medium flex items-center gap-2.5 mt-2 transition-colors cursor-pointer ${
                  tab === 'analisa'
                    ? 'bg-indigo-50 text-indigo-700 font-semibold'
                    : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                }`}
              >
                <BarChart3 className="w-4 h-4" /> Analisa Soal
              </button>
            )}
          </aside>
        )}

        {/* Main Content Surface */}
        <main
          className={
            usesCustomHero
              ? 'flex-1 w-full min-w-0'
              : 'flex-1 w-full bg-white rounded-2xl shadow-sm p-5 md:p-6 min-w-0'
          }
        >
          {loading && !hasLoaded ? (
            <div className="space-y-5 animate-pulse" aria-busy="true">
              <div className="flex items-center gap-2.5 text-slate-500">
                <Loader2 className="w-5 h-5 animate-spin text-indigo-600" />
                <span className="text-sm font-medium">Memuat data {TAB_LABELS[tab]}...</span>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                <div className="h-24 rounded-2xl bg-slate-100" />
                <div className="h-24 rounded-2xl bg-slate-100" />
                <div className="h-24 rounded-2xl bg-slate-100" />
                <div className="h-24 rounded-2xl bg-slate-100" />
              </div>
              <div className="h-48 rounded-2xl bg-slate-100" />
            </div>
          ) : loadError && !hasLoaded ? (
            <div className="bg-rose-50/70 border border-rose-200 rounded-2xl p-6 md:p-8 text-center max-w-xl mx-auto my-4 space-y-4">
              <div className="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
                <AlertTriangle className="w-6 h-6" />
              </div>
              <div className="space-y-1">
                <h3 className="text-base font-bold text-slate-900">Gagal Memuat Tampilan CBT</h3>
                <p className="text-sm text-rose-800">{loadError}</p>
              </div>
              <button
                type="button"
                onClick={() => { void loadAll(false); }}
                className="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors cursor-pointer"
              >
                <RefreshCw className="w-3.5 h-3.5" />
                Coba Lagi
              </button>
            </div>
          ) : (
            <>
              {loadError && (
                <div className="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-3 text-sm flex flex-wrap items-center justify-between gap-2">
                  <span className="inline-flex items-center gap-2">
                    <AlertTriangle className="w-4 h-4 shrink-0" />
                    <span>{loadError}</span>
                  </span>
                  <button
                    type="button"
                    onClick={() => { void loadAll(false); }}
                    className="inline-flex items-center gap-1 bg-white hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-semibold px-3 py-1.5 rounded-lg cursor-pointer"
                  >
                    <RefreshCw className="w-3.5 h-3.5" />
                    Muat Ulang
                  </button>
                </div>
              )}
              {tab === 'dashboard' && toast && (
                <div className="mb-4 text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 rounded-xl flex items-center gap-2">
                  <CheckCircle2 className="w-4 h-4 shrink-0 text-emerald-600" />
                  <span>{toast}</span>
                </div>
              )}
          {/* DASHBOARD */}
          {tab === 'dashboard' && (() => {
            const activePesertaList = peserta.filter(
              (p) => p.XStatusUjian === '1' && isValidStudentParticipant(p.XNomerUjian || '', p.XNamaSiswa || '')
            );
            const finishedPesertaCount = peserta.filter(
              (p) => p.XStatusUjian === '9' && isValidStudentParticipant(p.XNomerUjian || '', p.XNamaSiswa || '')
            ).length;
            const totalSoalBank = paketsoal.reduce(
              (sum, pk) => sum + Number(pk.XJumSoal || Number(pk.XPilGanda || 0) + Number(pk.XEsai || 0)),
              0
            );
            const siswaWithNomer = siswa.filter((s) => String(s.XNomerUjian || '').trim() !== '').length;
            const readinessPct = siswa.length > 0 ? Math.round((siswaWithNomer / siswa.length) * 100) : 0;
            const sesiTotal = activePesertaList.length + finishedPesertaCount;
            const finishedPct = sesiTotal > 0 ? Math.round((finishedPesertaCount / sesiTotal) * 100) : 0;
            const avgNilai =
              nilai.length > 0
                ? Math.round(
                    (nilai.reduce((sum, n) => sum + Number(n.XTotalNilai ?? n.XNilai ?? 0), 0) / nilai.length) * 10
                  ) / 10
                : 0;

            const ringRadius = 38;
            const ringCircumference = 2 * Math.PI * ringRadius;
            const ringDashOffset = ringCircumference - (readinessPct / 100) * ringCircumference;

            const tokenThemes = [
              {
                card: 'from-violet-50/90 via-white to-fuchsia-50/70 border-violet-200/85 hover:border-violet-300',
                badge: 'bg-violet-600 text-white',
                code: 'text-violet-700',
                clock: 'text-violet-500',
              },
              {
                card: 'from-fuchsia-50/90 via-white to-pink-50/70 border-fuchsia-200/85 hover:border-fuchsia-300',
                badge: 'bg-fuchsia-600 text-white',
                code: 'text-fuchsia-700',
                clock: 'text-fuchsia-500',
              },
              {
                card: 'from-orange-50/85 via-white to-amber-50/65 border-orange-200/85 hover:border-orange-300',
                badge: 'bg-orange-600 text-white',
                code: 'text-orange-700',
                clock: 'text-orange-500',
              },
              {
                card: 'from-amber-50/90 via-white to-yellow-50/65 border-amber-200/85 hover:border-amber-300',
                badge: 'bg-amber-600 text-white',
                code: 'text-amber-700',
                clock: 'text-amber-500',
              },
            ];

            const allowSiswa = canAccessTab('upl_siswa');
            const allowSoal = canAccessTab('daftar_soal');
            const allowTes = canAccessTab('daftar_tesbaru');
            const allowPeserta = canAccessTab('daftar_peserta');
            const allowHasil = canAccessTab('hasil_peserta');
            const allowAnalisa = canAccessTab('analisa');

            const kpiCards = [
              {
                key: 'siswa',
                allowed: allowSiswa,
                onClick: () => setTab('upl_siswa'),
                icon: Users,
                anim: 'cdx-icon-bob-1',
                statWash: 'cdx-stat-violet border-violet-200/80',
                iconBg: 'from-violet-600 to-purple-500',
                val: String(siswa.length),
                label: 'Daftar Peserta CBT',
                sub: `${siswaWithNomer} punya no. ujian`,
                labelCls: 'text-violet-700',
                barTrack: 'bg-violet-200/60',
                barFill: 'from-violet-600 via-purple-500 to-fuchsia-500',
                barPct: Math.max(12, readinessPct),
              },
              {
                key: 'kelas',
                allowed: false,
                onClick: undefined,
                icon: Building2,
                anim: 'cdx-icon-bob-2',
                statWash: 'cdx-stat-fuchsia border-fuchsia-200/80',
                iconBg: 'from-fuchsia-600 to-pink-500',
                val: `${kelas.length}/${mapel.length}`,
                label: 'Kelas & Mapel',
                sub: `${kelas.length} rombel · ${mapel.length} mapel`,
                labelCls: 'text-fuchsia-700',
                barTrack: 'bg-fuchsia-200/60',
                barFill: 'from-fuchsia-600 via-pink-500 to-rose-400',
                barPct: kelas.length > 0 && mapel.length > 0 ? 100 : 35,
              },
              {
                key: 'soal',
                allowed: allowSoal,
                onClick: () => setTab('daftar_soal'),
                icon: Briefcase,
                anim: 'cdx-icon-bob-3',
                statWash: 'cdx-stat-orange border-orange-200/80',
                iconBg: 'from-orange-500 to-rose-500',
                val: String(paketsoal.length),
                label: 'Paket Bank Soal',
                sub: `${totalSoalBank} butir soal`,
                labelCls: 'text-orange-700',
                barTrack: 'bg-orange-200/60',
                barFill: 'from-orange-500 via-amber-500 to-rose-500',
                barPct: paketsoal.length > 0 ? 100 : 20,
              },
              {
                key: 'ujian',
                allowed: allowTes,
                onClick: () => setTab('daftar_tesbaru'),
                icon: KeyRound,
                anim: 'cdx-icon-bob-4',
                statWash: 'cdx-stat-amber border-amber-200/80',
                iconBg: 'from-amber-500 to-orange-500',
                val: String(activeExams.length),
                label: 'Ujian Aktif',
                sub: `${activePesertaList.length} mengerjakan`,
                labelCls: 'text-amber-700',
                barTrack: 'bg-amber-200/60',
                barFill: 'from-amber-500 via-yellow-500 to-orange-500',
                barPct: activeExams.length > 0 ? 100 : 18,
              },
            ];

            const quickCards = [
              allowSoal && {
                key: 'q-soal',
                onClick: () => setTab('daftar_soal'),
                icon: BookOpen,
                anim: 'cdx-icon-bob-1',
                borderCls: 'border-slate-200/90 hover:border-violet-300',
                iconBg: 'from-violet-600 to-purple-500',
                arrowCls: 'text-violet-500',
                title: 'Kelola Bank Soal',
                sub: `${paketsoal.length} paket · ${totalSoalBank} soal`,
              },
              allowPeserta && {
                key: 'q-peserta',
                onClick: () => setTab('daftar_peserta'),
                icon: Users,
                anim: 'cdx-icon-bob-2',
                borderCls: 'border-slate-200/90 hover:border-fuchsia-300',
                iconBg: 'from-fuchsia-600 to-pink-500',
                arrowCls: 'text-fuchsia-500',
                title: 'Status & Reset Peserta',
                sub: `${peserta.length} riwayat sesi`,
              },
              allowHasil && {
                key: 'q-hasil',
                onClick: () => setTab('hasil_peserta'),
                icon: Award,
                anim: 'cdx-icon-bob-3',
                borderCls: 'border-slate-200/90 hover:border-orange-300',
                iconBg: 'from-orange-500 to-rose-500',
                arrowCls: 'text-orange-500',
                title: 'Hasil & Daftar Nilai',
                sub: `${nilai.length} nilai tersimpan`,
              },
              allowAnalisa && {
                key: 'q-analisa',
                onClick: () => setTab('analisa'),
                icon: BarChart3,
                anim: 'cdx-icon-bob-4',
                borderCls: 'border-slate-200/90 hover:border-amber-300',
                iconBg: 'from-amber-500 to-orange-500',
                arrowCls: 'text-amber-500',
                title: 'Analisa Butir Soal',
                sub: 'Tingkat kesukaran paket',
              },
            ].filter(Boolean) as Array<{
              key: string;
              onClick: () => void;
              icon: typeof BookOpen;
              anim: string;
              borderCls: string;
              iconBg: string;
              arrowCls: string;
              title: string;
              sub: string;
            }>;

            return (
              <div className="space-y-3.5">
                {/* Clean Simple Header Card */}
                <div className="cdx-fade bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
                  <div aria-hidden="true" className="cdx-accent-line h-[3px] w-full" />
                  <div className="cdx-surface-tint px-4 py-3.5 md:px-5 md:py-4 flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3 min-w-0 max-w-2xl">
                      <span className="cdx-icon-float w-10 h-10 rounded-xl bg-gradient-to-br from-violet-600 via-fuchsia-500 to-orange-500 text-white shadow-xs flex items-center justify-center shrink-0">
                        <Home className="w-4.5 h-4.5 cdx-icon-sway" />
                      </span>
                      <div className="min-w-0">
                        <h3 className="cdx-title-flow text-lg md:text-xl font-bold tracking-tight truncate">
                          Pusat Kendali Ujian CBT
                        </h3>
                        <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11.5px] text-slate-600 mt-0.5">
                          <span className="font-semibold text-slate-700 truncate max-w-[200px]">
                            {stsSettings?.schoolName || school?.XSekolah || 'Sistem Kelas Sekolah Digital'}
                          </span>
                          <span aria-hidden="true" className="text-slate-300">·</span>
                          <span className="tabular-nums">TA {activeYear}</span>
                          <span aria-hidden="true" className="text-slate-300">·</span>
                          <span className="font-mono tabular-nums font-medium text-fuchsia-700">
                            {activeExams.length} aktif
                          </span>
                          <span aria-hidden="true" className="text-slate-300">·</span>
                          <span className="font-mono tabular-nums">
                            {activePesertaList.length} mengerjakan
                          </span>
                        </div>
                      </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2.5 shrink-0">
                      {/* Compact Readiness Ring */}
                      <div className="hidden sm:flex items-center gap-2 bg-white/85 border border-slate-200/80 rounded-xl px-2.5 py-1.5">
                        <div className="relative w-9 h-9 shrink-0">
                          <svg className="w-full h-full -rotate-90" viewBox="0 0 92 92">
                            <defs>
                              <linearGradient id="cdxRingGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stopColor="#7c3aed" />
                                <stop offset="55%" stopColor="#d946ef" />
                                <stop offset="100%" stopColor="#f97316" />
                              </linearGradient>
                            </defs>
                            <circle cx="46" cy="46" r={ringRadius} fill="none" stroke="rgba(148,163,184,0.22)" strokeWidth="9" />
                            <circle
                              cx="46"
                              cy="46"
                              r={ringRadius}
                              fill="none"
                              stroke="url(#cdxRingGrad)"
                              strokeWidth="9"
                              strokeLinecap="round"
                              strokeDasharray={ringCircumference}
                              strokeDashoffset={ringDashOffset}
                              className="transition-all duration-700 ease-out"
                            />
                          </svg>
                          <div className="absolute inset-0 flex items-center justify-center">
                            <span className="text-[10px] font-bold font-mono tabular-nums text-slate-800">
                              {readinessPct}%
                            </span>
                          </div>
                        </div>
                        <div className="text-[10.5px] leading-tight">
                          <div className="font-bold text-slate-700">Kesiapan</div>
                          <div className="font-mono tabular-nums text-violet-700 font-semibold">
                            {siswaWithNomer}/{siswa.length}
                          </div>
                        </div>
                      </div>

                      <button
                        type="button"
                        onClick={() => handleSyncMaster()}
                        disabled={syncing}
                        className="cdx-btn-soft inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-violet-700 bg-white hover:bg-violet-50 border border-slate-200 hover:border-violet-300 rounded-xl whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60"
                      >
                        <RefreshCw className={`w-3.5 h-3.5 text-violet-600 ${syncing ? 'animate-spin' : 'cdx-spin-hover'}`} />
                        <span>{syncing ? 'Menyinkronkan...' : 'Sinkron Data'}</span>
                      </button>
                      {allowTes && (
                        <button
                          type="button"
                          onClick={() => setTab('daftar_tesbaru')}
                          className="cdx-btn-action inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white rounded-xl whitespace-nowrap shrink-0 cursor-pointer"
                        >
                          <Plus className="w-3.5 h-3.5 cdx-icon-pulse" />
                          <span>Buat Jadwal Tes</span>
                        </button>
                      )}
                    </div>
                  </div>
                </div>

                {/* Single-Row Aligned Statistics Strip (Animasi Layar Warna + Animasi Sentuh) */}
                <div className="overflow-x-auto pb-0.5 cdx-fade cdx-fade-1">
                  <div className="grid grid-cols-4 gap-2.5 min-w-[600px] sm:min-w-0">
                    {kpiCards.map((k) => {
                      const Icon = k.icon;
                      const body = (
                        <>
                          <div className="flex items-center justify-between gap-2">
                            <div className="min-w-0">
                              <div className={`text-[11px] font-semibold truncate ${k.labelCls}`}>
                                {k.label}
                              </div>
                              <div className="text-lg sm:text-xl font-bold text-slate-900 font-mono tabular-nums leading-tight mt-0.5">
                                {k.val}
                              </div>
                              <div className="text-[10.5px] text-slate-500 truncate mt-0.5 tabular-nums">
                                {k.sub}
                              </div>
                            </div>
                            <span
                              className={`cdx-touch-icon w-8 h-8 rounded-lg bg-gradient-to-br ${k.iconBg} text-white shadow-xs flex items-center justify-center shrink-0`}
                            >
                              <span className={`${k.anim} inline-flex`}>
                                <Icon className="w-4 h-4" />
                              </span>
                            </span>
                          </div>
                          <div className={`mt-2 h-1 w-full rounded-full ${k.barTrack} overflow-hidden`}>
                            <div
                              className={`cdx-bar h-full rounded-full bg-gradient-to-r ${k.barFill}`}
                              style={{ width: `${k.barPct}%` }}
                            />
                          </div>
                        </>
                      );

                      return k.allowed && k.onClick ? (
                        <button
                          key={k.key}
                          type="button"
                          onClick={k.onClick}
                          className={`cdx-stat-card ${k.statWash} block w-full text-left px-3.5 py-2.5 rounded-2xl border shadow-2xs cursor-pointer`}
                        >
                          {body}
                        </button>
                      ) : (
                        <div
                          key={k.key}
                          className={`cdx-stat-card ${k.statWash} block w-full text-left px-3.5 py-2.5 rounded-2xl border shadow-2xs`}
                        >
                          {body}
                        </div>
                      );
                    })}
                  </div>
                </div>

                {/* Mid Row: Active Tokens + Execution Summary */}
                <div className="grid grid-cols-1 xl:grid-cols-12 gap-3.5 items-stretch cdx-fade cdx-fade-2">
                  {/* Left: Token Ujian Aktif */}
                  <div className="xl:col-span-7 bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs flex flex-col">
                    <div aria-hidden="true" className="cdx-accent-line h-[2px] w-full" />
                    <div className="px-4 py-2.5 border-b border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2">
                      <div className="flex items-center gap-2">
                        <span className="cdx-icon-bob-1 w-7 h-7 rounded-lg bg-violet-50 text-violet-600 border border-violet-100 flex items-center justify-center shrink-0">
                          <KeyRound className="w-3.5 h-3.5" />
                        </span>
                        <div>
                          <h3 className="text-xs font-bold text-slate-900">Token Ujian Aktif</h3>
                          <p className="text-[11px] text-slate-500">Salin token saat sesi ujian dimulai.</p>
                        </div>
                      </div>
                      {allowTes && (
                        <button
                          type="button"
                          onClick={() => setTab('daftar_tesbaru')}
                          className="cdx-btn-soft text-[11.5px] font-semibold text-violet-700 hover:text-violet-900 bg-white hover:bg-violet-50 border border-slate-200 hover:border-violet-200 px-2.5 py-1 rounded-lg inline-flex items-center gap-1 cursor-pointer whitespace-nowrap shrink-0"
                        >
                          Kelola Jadwal <ArrowRight className="w-3 h-3 cdx-hover-shift" />
                        </button>
                      )}
                    </div>

                    <div className="p-3.5 flex-1">
                      {activeExams.length === 0 ? (
                        <div className="h-full flex flex-col items-center justify-center bg-slate-50/60 rounded-xl px-4 py-7 text-center border border-slate-100">
                          <span className="cdx-icon-bob-2 w-10 h-10 rounded-xl bg-violet-50 text-violet-600 border border-violet-100 flex items-center justify-center mb-2.5">
                            <Clock className="w-4.5 h-4.5" />
                          </span>
                          <p className="text-xs font-bold text-slate-800">Belum ada jadwal ujian yang aktif.</p>
                          <p className="text-[11px] text-slate-500 mt-0.5 max-w-xs">
                            Buat jadwal baru untuk menghasilkan token ujian otomatis.
                          </p>
                          {allowTes && (
                            <button
                              type="button"
                              onClick={() => setTab('daftar_tesbaru')}
                              className="cdx-btn-action inline-flex items-center gap-1.5 text-white text-xs font-semibold px-3.5 py-1.5 rounded-xl mt-3 whitespace-nowrap shrink-0 cursor-pointer"
                            >
                              <Plus className="w-3.5 h-3.5" /> Buat Jadwal Ujian
                            </button>
                          )}
                        </div>
                      ) : (
                        <div className="space-y-2">
                          {activeExams.map((u, idx) => {
                            const mapelName =
                              mapel.find((m) => m.XKodeMapel === u.XKodeMapel)?.XNamaMapel || u.XKodeMapel;
                            const theme = tokenThemes[idx % tokenThemes.length];
                            const isCopied = copiedToken === String(u.XTokenUjian || '').trim();
                            return (
                              <div
                                key={u.Urut}
                                className={`cdx-touch px-3.5 py-2.5 bg-gradient-to-r ${theme.card} rounded-xl border flex flex-wrap items-center justify-between gap-2.5`}
                              >
                                <div className="min-w-0">
                                  <div className="font-bold text-xs text-slate-900 flex items-center gap-1.5">
                                    <span className={`px-1.5 py-0.5 rounded-md text-[10px] font-bold ${theme.badge}`}>
                                      {u.XKodeUjian}
                                    </span>
                                    <span className="truncate">{mapelName}</span>
                                  </div>
                                  <div className="text-[11px] text-slate-600 mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                                    <span className={`font-mono font-semibold ${theme.code}`}>{u.XKodeSoal}</span>
                                    <span aria-hidden="true">·</span>
                                    <span>Kelas {formatTargetKelasText(u.XKodeKelas)}</span>
                                    <span aria-hidden="true">·</span>
                                    <span className="tabular-nums text-slate-700">
                                      {formatDateId(u.XTglUjian)} {toTimeInputVal(u.XJamUjian, '07:00')} –{' '}
                                      {formatDateId(u.XTglSelesai || u.XTglUjian)} {toTimeInputVal(u.XBatasMasuk, '23:59')}
                                    </span>
                                    <span aria-hidden="true">·</span>
                                    <span className="inline-flex items-center gap-1 tabular-nums text-slate-700">
                                      <Clock className={`w-3 h-3 ${theme.clock}`} /> {u.XLamaUjian}
                                    </span>
                                  </div>
                                </div>
                                <div className="flex items-center gap-1.5 shrink-0">
                                  <div className="bg-white border border-violet-200 text-violet-900 font-mono font-extrabold text-sm px-3 py-1 rounded-lg tracking-widest tabular-nums">
                                    {u.XTokenUjian}
                                  </div>
                                  <button
                                    type="button"
                                    onClick={() => handleCopyToken(u.XTokenUjian)}
                                    className={`cdx-btn-soft inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border whitespace-nowrap shrink-0 cursor-pointer ${
                                      isCopied
                                        ? 'bg-fuchsia-600 border-fuchsia-600 text-white'
                                        : 'bg-white hover:bg-violet-50 border-violet-200 text-violet-800'
                                    }`}
                                    title="Salin token ujian"
                                  >
                                    {isCopied ? <Check className="w-3 h-3" /> : <Copy className="w-3 h-3" />}
                                    <span>{isCopied ? 'Tersalin' : 'Salin'}</span>
                                  </button>
                                </div>
                              </div>
                            );
                          })}
                        </div>
                      )}
                    </div>
                  </div>

                  {/* Right: Ringkasan Pelaksanaan */}
                  <div className="xl:col-span-5 bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs flex flex-col justify-between">
                    <div>
                      <div aria-hidden="true" className="cdx-accent-line-alt h-[2px] w-full" />
                      <div className="px-4 py-2.5 border-b border-slate-100 bg-slate-50/50 flex items-center gap-2">
                        <span className="cdx-icon-bob-3 w-7 h-7 rounded-lg bg-fuchsia-50 text-fuchsia-600 border border-fuchsia-100 flex items-center justify-center shrink-0">
                          <Activity className="w-3.5 h-3.5" />
                        </span>
                        <div>
                          <h3 className="text-xs font-bold text-slate-900">Ringkasan Pelaksanaan</h3>
                          <p className="text-[11px] text-slate-500">Progres kesiapan &amp; capaian nilai.</p>
                        </div>
                      </div>
                    </div>

                    <div className="p-4 space-y-3.5 flex-1 flex flex-col justify-center">
                      <div className="space-y-1">
                        <div className="flex items-center justify-between text-[11.5px]">
                          <span className="font-semibold text-slate-700">Kesiapan Nomor Ujian</span>
                          <span className="font-mono font-bold text-violet-700 tabular-nums">
                            {siswaWithNomer}/{siswa.length} ({readinessPct}%)
                          </span>
                        </div>
                        <div className="h-2 w-full rounded-full bg-violet-100 overflow-hidden">
                          <div
                            className="cdx-bar h-full rounded-full bg-gradient-to-r from-violet-600 via-purple-400 to-fuchsia-500"
                            style={{ width: `${readinessPct}%` }}
                          />
                        </div>
                      </div>

                      <div className="space-y-1">
                        <div className="flex items-center justify-between text-[11.5px]">
                          <span className="font-semibold text-slate-700">Penyelesaian Sesi Ujian</span>
                          <span className="font-mono font-bold text-fuchsia-700 tabular-nums">
                            {finishedPesertaCount} selesai · {activePesertaList.length} aktif
                          </span>
                        </div>
                        <div className="h-2 w-full rounded-full bg-fuchsia-100 overflow-hidden">
                          <div
                            className="cdx-bar h-full rounded-full bg-gradient-to-r from-fuchsia-600 via-pink-400 to-orange-500"
                            style={{ width: `${sesiTotal > 0 ? Math.max(8, finishedPct) : 0}%` }}
                          />
                        </div>
                      </div>

                      <div className="space-y-1">
                        <div className="flex items-center justify-between text-[11.5px]">
                          <span className="font-semibold text-slate-700">Rata-rata Nilai Tersimpan</span>
                          <span className="font-mono font-bold text-orange-700 tabular-nums">
                            {avgNilai} ({nilai.length} nilai)
                          </span>
                        </div>
                        <div className="h-2 w-full rounded-full bg-orange-100 overflow-hidden">
                          <div
                            className="cdx-bar h-full rounded-full bg-gradient-to-r from-orange-500 via-amber-400 to-yellow-500"
                            style={{ width: `${Math.min(100, Math.max(0, avgNilai))}%` }}
                          />
                        </div>
                      </div>
                    </div>

                    <div className="px-4 py-2.5 bg-slate-50/50 border-t border-slate-100 flex items-center justify-between gap-2">
                      <span className="text-[11px] text-slate-500 tabular-nums">
                        {files.length} media · {tugas.length} nilai tugas
                      </span>
                      {allowHasil && (
                        <button
                          type="button"
                          onClick={() => setTab('hasil_peserta')}
                          className="cdx-btn-soft inline-flex items-center gap-1 text-[11.5px] font-semibold text-fuchsia-700 hover:text-fuchsia-900 px-2 py-0.5 rounded-md hover:bg-fuchsia-50 whitespace-nowrap shrink-0 cursor-pointer"
                        >
                          Buka Rekap Nilai <ArrowRight className="w-3 h-3 cdx-hover-shift" />
                        </button>
                      )}
                    </div>
                  </div>
                </div>

                {/* Active Participants Table */}
                <div className="cdx-fade cdx-fade-3 bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
                  <div aria-hidden="true" className="cdx-accent-line h-[2px] w-full" />
                  <div className="px-4 py-2.5 border-b border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2">
                      <span className="cdx-icon-bob-2 w-7 h-7 rounded-lg bg-orange-50 text-orange-600 border border-orange-100 flex items-center justify-center shrink-0">
                        <Users className="w-3.5 h-3.5" />
                      </span>
                      <div>
                        <h3 className="text-xs font-bold text-slate-900">Peserta Sedang Mengerjakan Ujian</h3>
                        <p className="text-[11px] text-slate-500">Daftar real-time peserta aktif.</p>
                      </div>
                    </div>
                    <div className="flex items-center gap-2">
                      {activePesertaList.length > 0 && (
                        <button
                          type="button"
                          onClick={handleClearPeserta}
                          className="cdx-btn-soft text-[11.5px] font-semibold text-rose-600 hover:text-rose-700 bg-white hover:bg-rose-50 border border-rose-200 px-2.5 py-1 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
                        >
                          Kosongkan Sesi
                        </button>
                      )}
                      {allowPeserta && (
                        <button
                          type="button"
                          onClick={() => setTab('daftar_peserta')}
                          className="cdx-btn-soft text-[11.5px] font-semibold text-orange-700 hover:text-orange-900 bg-white hover:bg-orange-50 border border-slate-200 hover:border-orange-200 px-2.5 py-1 rounded-lg inline-flex items-center gap-1 cursor-pointer whitespace-nowrap shrink-0"
                        >
                          Buka Status Peserta <ArrowRight className="w-3 h-3 cdx-hover-shift" />
                        </button>
                      )}
                    </div>
                  </div>

                  {activePesertaList.length === 0 ? (
                    <div className="px-4 py-7 text-center text-xs text-slate-500">
                      Belum ada peserta yang berstatus aktif mengerjakan ujian saat ini.
                    </div>
                  ) : (
                    <div className="overflow-x-auto">
                      <table className="w-full text-xs text-left">
                        <thead className="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                          <tr>
                            <th className="px-4 py-2.5">No. Ujian</th>
                            <th className="px-4 py-2.5">Nama Peserta</th>
                            <th className="px-4 py-2.5">Kelas</th>
                            <th className="px-4 py-2.5">Token / Soal</th>
                            <th className="px-4 py-2.5 text-right">Progres</th>
                          </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                          {activePesertaList.slice(0, 5).map((p) => {
                            const answered = Number(p.terjawab ?? 0);
                            const totalQ = Math.max(1, Number(p.XJumSoal || 1));
                            const pct = Math.min(100, Math.round((answered / totalQ) * 100));
                            return (
                              <tr key={p.Urut} className="hover:bg-violet-50/50 transition-colors">
                                <td className="px-4 py-2.5 font-mono font-semibold text-violet-700 tabular-nums">
                                  {p.XNomerUjian}
                                </td>
                                <td className="px-4 py-2.5 font-semibold text-slate-800">{p.XNamaSiswa}</td>
                                <td className="px-4 py-2.5 text-slate-600">{p.XKodeKelas}</td>
                                <td className="px-4 py-2.5 font-mono text-slate-600">
                                  {p.XTokenUjian} ({p.XKodeSoal})
                                </td>
                                <td className="px-4 py-2.5 text-right">
                                  <div className="inline-flex items-center justify-end gap-2">
                                    <div className="w-20 h-1.5 rounded-full bg-fuchsia-100 overflow-hidden hidden sm:block">
                                      <div
                                        className="cdx-bar h-full rounded-full bg-gradient-to-r from-violet-600 to-fuchsia-500"
                                        style={{ width: `${pct}%` }}
                                      />
                                    </div>
                                    <span className="font-mono font-bold text-fuchsia-700 tabular-nums">
                                      {answered}/{p.XJumSoal}
                                    </span>
                                  </div>
                                </td>
                              </tr>
                            );
                          })}
                        </tbody>
                      </table>
                    </div>
                  )}
                </div>

                {/* Quick Navigation Dock (Touch Animated) */}
                {quickCards.length > 0 && (
                  <div className="grid grid-cols-2 xl:grid-cols-4 gap-2.5 cdx-fade cdx-fade-4">
                    {quickCards.map((q) => {
                      const QIcon = q.icon;
                      return (
                        <button
                          key={q.key}
                          type="button"
                          onClick={q.onClick}
                          className={`cdx-touch text-left px-3.5 py-3 rounded-2xl bg-white border shadow-2xs cursor-pointer ${q.borderCls}`}
                        >
                          <div className="flex items-center justify-between gap-2">
                            <span
                              className={`cdx-touch-icon w-8 h-8 rounded-lg bg-gradient-to-br ${q.iconBg} text-white shadow-xs flex items-center justify-center shrink-0`}
                            >
                              <span className={`${q.anim} inline-flex`}>
                                <QIcon className="w-4 h-4" />
                              </span>
                            </span>
                            <ArrowRight className={`w-3.5 h-3.5 cdx-hover-shift ${q.arrowCls}`} />
                          </div>
                          <div className="text-xs font-bold text-slate-800 mt-2 truncate">
                            {q.title}
                          </div>
                          <div className="text-[11px] text-slate-500 mt-0.5 tabular-nums truncate">
                            {q.sub}
                          </div>
                        </button>
                      );
                    })}
                  </div>
                )}
              </div>
            );
          })()}

          {/* DATA SISWA UJIAN */}
          {tab === 'upl_siswa' && (() => {
            const totalSiswa = siswa.length;
            const simCount = siswa.filter(isSimSiswa).length;
            const utamaCount = totalSiswa - simCount;
            const maleCount = siswa.filter((s) => String(s.XJenisKelamin || '').toUpperCase().startsWith('L')).length;
            const femaleCount = siswa.filter((s) => String(s.XJenisKelamin || '').toUpperCase().startsWith('P')).length;
            const uniqueKelasCodes = Array.from(
              new Set(siswa.map((s) => String(s.XKodeKelas || '').trim()).filter(Boolean))
            ).sort((a, b) => a.localeCompare(b, 'id', { numeric: true }));
            const utamaPct = totalSiswa > 0 ? Math.round((utamaCount / totalSiswa) * 100) : 0;
            const simPct = totalSiswa > 0 ? Math.round((simCount / totalSiswa) * 100) : 0;

            const sourceOptions: {
              id: 'utama' | 'simulasi' | 'semua';
              title: string;
              desc: string;
              kelasCount: number;
              siswaCount: number;
              icon: React.ReactNode;
              activeRing: string;
              activeBg: string;
              iconBg: string;
              accentText: string;
            }[] = [
              {
                id: 'utama',
                title: 'Data Utama',
                desc: 'Ambil kelas & siswa reguler sekolah.',
                kelasCount: syncAvailable.utamaKelas,
                siswaCount: syncAvailable.utamaSiswa,
                icon: <Building2 className="w-4 h-4 text-white" />,
                activeRing: 'ring-2 ring-emerald-500 border-emerald-400',
                activeBg: 'bg-emerald-50/70',
                iconBg: 'bg-gradient-to-br from-emerald-500 to-teal-600',
                accentText: 'text-emerald-700',
              },
              {
                id: 'simulasi',
                title: 'Data Simulasi',
                desc: 'Ambil kelas & siswa simulasi ujian.',
                kelasCount: syncAvailable.simKelas,
                siswaCount: syncAvailable.simSiswa,
                icon: <FlaskConical className="w-4 h-4 text-white" />,
                activeRing: 'ring-2 ring-amber-500 border-amber-400',
                activeBg: 'bg-amber-50/70',
                iconBg: 'bg-gradient-to-br from-amber-500 to-orange-500',
                accentText: 'text-amber-700',
              },
              {
                id: 'semua',
                title: 'Utama + Simulasi',
                desc: 'Gabungkan seluruh data utama & simulasi.',
                kelasCount: syncAvailable.utamaKelas + syncAvailable.simKelas,
                siswaCount: syncAvailable.utamaSiswa + syncAvailable.simSiswa,
                icon: <Layers className="w-4 h-4 text-white" />,
                activeRing: 'ring-2 ring-indigo-500 border-indigo-400',
                activeBg: 'bg-indigo-50/70',
                iconBg: 'bg-gradient-to-br from-cyan-500 to-indigo-600',
                accentText: 'text-indigo-700',
              },
            ];

            const activeSourceLabel = (src: 'utama' | 'simulasi' | 'semua') =>
              src === 'simulasi' ? 'Data Simulasi' : src === 'utama' ? 'Data Utama' : 'Utama + Simulasi';

            const getInitials = (name: string) => {
              const parts = String(name || '')
                .trim()
                .split(/\s+/)
                .filter(Boolean);
              if (parts.length === 0) return 'PS';
              if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
              return (parts[0][0] + parts[1][0]).toUpperCase();
            };

            const handleExportCsv = () => {
              const rows = filteredSiswaList;
              if (rows.length === 0) return;
              const esc = (v: unknown) => `"${String(v ?? '').replace(/"/g, '""')}"`;
              const header = ['No', 'No. Ujian', 'NIS', 'Nama Peserta', 'L/P', 'Kelas', 'Sumber'].map(esc).join(',');
              const body = rows
                .map((s, idx) =>
                  [
                    idx + 1,
                    s.XNomerUjian,
                    s.XNIK,
                    s.XNamaSiswa,
                    s.XJenisKelamin,
                    s.XKodeKelas,
                    isSimSiswa(s) ? 'Data Simulasi' : 'Data Utama',
                  ]
                    .map(esc)
                    .join(',')
                )
                .join('\n');
              const blob = new Blob([`\uFEFF${header}\n${body}`], { type: 'text/csv;charset=utf-8;' });
              const url = URL.createObjectURL(blob);
              const a = document.createElement('a');
              a.href = url;
              a.download = `data-siswa-ujian-${savedSyncSource}.csv`;
              document.body.appendChild(a);
              a.click();
              a.remove();
              URL.revokeObjectURL(url);
              flash(`${rows.length} data peserta diekspor ke CSV.`);
            };

            const hasActiveFilter =
              siswaSourceFilter !== 'ALL' || siswaKelasFilter !== 'ALL' || siswaSearch.trim() !== '';

            const selectedOptionMeta = sourceOptions.find((o) => o.id === syncSource) || sourceOptions[2];

            return (
              <div className="space-y-4">
                {/* Animated Hero Banner */}
                <div className="no-print relative overflow-hidden rounded-3xl bg-gradient-to-br from-teal-600 via-cyan-600 to-indigo-600 cbt-animated-gradient text-white px-5 py-5 md:px-6 md:py-6 shadow-lg shadow-cyan-900/15 cbt-fade-up">
                  <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -top-16 -right-12 w-64 h-64 rounded-full bg-emerald-300/25 blur-3xl cbt-float-orb"
                  />
                  <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -bottom-20 left-1/3 w-56 h-56 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb-reverse"
                  />
                  <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"
                  />
                  <div className="relative flex items-start gap-3.5 max-w-3xl">
                    <div className="w-12 h-12 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs flex items-center justify-center shrink-0 mt-0.5 shadow-inner">
                      <Users className="w-6 h-6 text-white" />
                    </div>
                    <div className="min-w-0 space-y-1.5">
                      <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-cyan-100">
                        <span>Manajemen Peserta CBT</span>
                        <span aria-hidden="true" className="text-white/40">·</span>
                        <span className="font-mono tabular-nums text-white">{totalSiswa} peserta</span>
                        <span aria-hidden="true" className="text-white/40">·</span>
                        <span className="font-mono tabular-nums">{utamaCount} utama</span>
                        <span aria-hidden="true" className="text-white/40">·</span>
                        <span className="font-mono tabular-nums">{simCount} simulasi</span>
                      </div>
                      <h2 className="text-xl md:text-2xl font-extrabold tracking-tight text-white font-display">
                        Data Siswa Ujian
                      </h2>
                      <p className="text-xs md:text-sm text-cyan-50/95 leading-relaxed">
                        Kelola seluruh peserta ujian CBT, pilih sumber sinkronisasi dari data utama atau data simulasi, dan buat nomor ujian secara seragam dalam satu tempat.
                      </p>
                      <div className="pt-2 flex flex-wrap items-center gap-2">
                        <button
                          type="button"
                          onClick={() => setGenNomerOpen(true)}
                          disabled={siswa.length === 0}
                          className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-indigo-800 bg-white hover:bg-cyan-50 rounded-xl shadow-sm transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-50 disabled:hover:translate-y-0"
                        >
                          <Wand2 className="w-3.5 h-3.5" />
                          <span>Generate No. Ujian</span>
                        </button>
                        <button
                          type="button"
                          onClick={handleExportCsv}
                          disabled={filteredSiswaList.length === 0}
                          className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-50 disabled:hover:translate-y-0"
                        >
                          <Download className="w-3.5 h-3.5" />
                          <span>Ekspor CSV</span>
                        </button>
                        {toast && (
                          <div className="text-xs font-semibold text-emerald-900 bg-white/95 px-3 py-2 rounded-xl flex items-center gap-1.5 shadow-xs">
                            <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                            <span>{toast}</span>
                          </div>
                        )}
                      </div>
                    </div>
                  </div>
                </div>

                {/* 4-Card Jewel-Toned KPI Strip */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                  <div className="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-1">
                    <div className="h-1 bg-gradient-to-r from-indigo-500 to-violet-500" />
                    <div className="p-4 space-y-2.5">
                      <div className="flex items-center justify-between gap-2">
                        <span className="text-xs font-semibold text-slate-500">Total Peserta</span>
                        <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center shrink-0 shadow-xs">
                          <Users className="w-4 h-4 text-white" />
                        </div>
                      </div>
                      <div className="text-2xl font-extrabold text-slate-900 tracking-tight tabular-nums leading-none">
                        {totalSiswa}
                      </div>
                      <div className="text-[11px] font-medium text-slate-500 tabular-nums">
                        {maleCount} Laki-laki <span aria-hidden="true">·</span> {femaleCount} Perempuan
                      </div>
                    </div>
                  </div>

                  <div className="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-2">
                    <div className="h-1 bg-gradient-to-r from-emerald-500 to-teal-500" />
                    <div className="p-4 space-y-2.5">
                      <div className="flex items-center justify-between gap-2">
                        <span className="text-xs font-semibold text-slate-500">Data Utama</span>
                        <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shrink-0 shadow-xs">
                          <Building2 className="w-4 h-4 text-white" />
                        </div>
                      </div>
                      <div className="text-2xl font-extrabold text-emerald-700 tracking-tight tabular-nums leading-none">
                        {utamaCount}
                      </div>
                      <div className="space-y-1">
                        <div className="h-1.5 rounded-full bg-emerald-100 overflow-hidden">
                          <div
                            className="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 cbt-bar-grow"
                            style={{ width: `${utamaPct}%` }}
                          />
                        </div>
                        <div className="text-[11px] font-medium text-slate-500 tabular-nums">
                          {utamaPct}% dari total peserta
                        </div>
                      </div>
                    </div>
                  </div>

                  <div className="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-3">
                    <div className="h-1 bg-gradient-to-r from-amber-500 to-orange-500" />
                    <div className="p-4 space-y-2.5">
                      <div className="flex items-center justify-between gap-2">
                        <span className="text-xs font-semibold text-slate-500">Data Simulasi</span>
                        <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 flex items-center justify-center shrink-0 shadow-xs">
                          <FlaskConical className="w-4 h-4 text-white" />
                        </div>
                      </div>
                      <div className="text-2xl font-extrabold text-amber-600 tracking-tight tabular-nums leading-none">
                        {simCount}
                      </div>
                      <div className="space-y-1">
                        <div className="h-1.5 rounded-full bg-amber-100 overflow-hidden">
                          <div
                            className="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 cbt-bar-grow"
                            style={{ width: `${simPct}%` }}
                          />
                        </div>
                        <div className="text-[11px] font-medium text-slate-500 tabular-nums">
                          {simPct}% dari total peserta
                        </div>
                      </div>
                    </div>
                  </div>

                  <div className="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-4">
                    <div className="h-1 bg-gradient-to-r from-sky-500 to-blue-600" />
                    <div className="p-4 space-y-2.5">
                      <div className="flex items-center justify-between gap-2">
                        <span className="text-xs font-semibold text-slate-500">Kelas Terdaftar</span>
                        <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 flex items-center justify-center shrink-0 shadow-xs">
                          <Layers className="w-4 h-4 text-white" />
                        </div>
                      </div>
                      <div className="text-2xl font-extrabold text-sky-700 tracking-tight tabular-nums leading-none">
                        {uniqueKelasCodes.length}
                      </div>
                      <div className="text-[11px] font-medium text-slate-500 truncate">
                        Sumber: <strong className="text-slate-700">{activeSourceLabel(savedSyncSource)}</strong>
                      </div>
                    </div>
                  </div>
                </div>

                {/* Sync Source Selector Card */}
                <div className="bg-white rounded-2xl shadow-sm overflow-hidden cbt-fade-up cbt-stagger-2">
                  <div className="h-1 bg-gradient-to-r from-teal-500 via-cyan-500 to-indigo-500" />
                  <div className="p-4 md:p-5 space-y-4">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                      <div className="flex items-start gap-3 min-w-0">
                        <div className="w-9 h-9 rounded-xl bg-cyan-50 text-cyan-700 flex items-center justify-center shrink-0 mt-0.5">
                          <Database className="w-4 h-4" />
                        </div>
                        <div>
                          <h3 className="text-sm font-bold text-slate-900">Sumber Sinkronisasi Peserta</h3>
                          <p className="text-xs text-slate-500 mt-0.5">
                            Pilih sumber kelas dan siswa yang ingin ditarik ke daftar peserta ujian CBT.
                          </p>
                        </div>
                      </div>
                      <span className="text-[11px] font-semibold text-slate-500 whitespace-nowrap">
                        Aktif: <strong className="text-slate-800">{activeSourceLabel(savedSyncSource)}</strong>
                      </span>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                      {sourceOptions.map((opt) => {
                        const selected = syncSource === opt.id;
                        return (
                          <button
                            key={opt.id}
                            type="button"
                            onClick={() => setSyncSource(opt.id)}
                            className={`text-left rounded-2xl border p-3.5 transition-all duration-150 cursor-pointer flex flex-col gap-2.5 ${
                              selected
                                ? `${opt.activeRing} ${opt.activeBg} shadow-xs`
                                : 'border-slate-200 bg-slate-50/60 hover:bg-white hover:border-slate-300'
                            }`}
                          >
                            <div className="flex items-center justify-between gap-2">
                              <div className="flex items-center gap-2.5 min-w-0">
                                <div className={`w-8 h-8 rounded-xl ${opt.iconBg} flex items-center justify-center shrink-0 shadow-xs`}>
                                  {opt.icon}
                                </div>
                                <span className={`text-sm font-bold truncate ${selected ? opt.accentText : 'text-slate-800'}`}>
                                  {opt.title}
                                </span>
                              </div>
                              <div
                                className={`w-5 h-5 rounded-full flex items-center justify-center shrink-0 transition-colors ${
                                  selected ? `${opt.iconBg} text-white` : 'border border-slate-300 bg-white'
                                }`}
                              >
                                {selected && <Check className="w-3 h-3" />}
                              </div>
                            </div>
                            <p className="text-[11px] text-slate-600 leading-snug">{opt.desc}</p>
                            <div className="text-xs font-semibold text-slate-700 tabular-nums pt-0.5 border-t border-slate-200/70">
                              {opt.kelasCount} kelas <span aria-hidden="true" className="text-slate-400">·</span> {opt.siswaCount} siswa tersedia
                            </div>
                          </button>
                        );
                      })}
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-3 pt-1">
                      <div className="text-xs text-slate-600">
                        {syncSource !== savedSyncSource ? (
                          <span className="font-semibold text-indigo-700">
                            Sumber berubah ke {selectedOptionMeta.title} — klik tombol untuk menerapkan.
                          </span>
                        ) : selectedOptionMeta.siswaCount === 0 ? (
                          <span className="font-medium text-amber-700">
                            Belum ada data siswa tersedia pada sumber {selectedOptionMeta.title}.
                          </span>
                        ) : (
                          <span>
                            Menyinkronkan <strong className="text-slate-800">{selectedOptionMeta.title}</strong> ({selectedOptionMeta.kelasCount} kelas <span aria-hidden="true">·</span> {selectedOptionMeta.siswaCount} siswa).
                          </span>
                        )}
                      </div>
                      <button
                        type="button"
                        onClick={() => handleSyncMaster(syncSource)}
                        disabled={syncing}
                        className="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold text-white bg-gradient-to-r from-teal-600 via-cyan-600 to-indigo-600 hover:from-teal-700 hover:via-cyan-700 hover:to-indigo-700 rounded-xl shadow-sm transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60 disabled:hover:translate-y-0"
                      >
                        <RefreshCw className={`w-3.5 h-3.5 ${syncing ? 'animate-spin' : ''}`} />
                        <span>{syncing ? 'Menyinkronkan...' : 'Sinkronkan Sekarang'}</span>
                      </button>
                    </div>
                  </div>
                </div>

                {/* Filter & Search Toolbar */}
                <div className="bg-white rounded-2xl shadow-sm p-3.5 md:p-4 flex flex-wrap items-center justify-between gap-3 cbt-fade-up cbt-stagger-3">
                  <div className="flex flex-wrap items-center gap-2.5">
                    <div className="inline-flex items-center bg-slate-100 p-1 rounded-xl gap-0.5">
                      {(
                        [
                          { id: 'ALL', label: 'Semua', count: totalSiswa },
                          { id: 'UMUM', label: 'Utama', count: utamaCount },
                          { id: 'SIMULASI', label: 'Simulasi', count: simCount },
                        ] as const
                      ).map((opt) => {
                        const active = siswaSourceFilter === opt.id;
                        return (
                          <button
                            key={opt.id}
                            type="button"
                            onClick={() => setSiswaSourceFilter(opt.id)}
                            className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap shrink-0 cursor-pointer tabular-nums ${
                              active
                                ? 'bg-white text-indigo-700 shadow-xs'
                                : 'text-slate-600 hover:text-slate-900'
                            }`}
                          >
                            {opt.label} ({opt.count})
                          </button>
                        );
                      })}
                    </div>

                    <select
                      value={siswaKelasFilter}
                      onChange={(e) => setSiswaKelasFilter(e.target.value)}
                      className="bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-1.5 text-xs font-medium text-slate-700 outline-none cursor-pointer"
                    >
                      <option value="ALL">Semua Kelas ({uniqueKelasCodes.length})</option>
                      {uniqueKelasCodes.map((kc) => (
                        <option key={kc} value={kc}>
                          {kc}
                        </option>
                      ))}
                    </select>
                  </div>

                  <div className="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                    <div className="relative flex-1 sm:w-72">
                      <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                      <input
                        type="text"
                        value={siswaSearch}
                        onChange={(e) => setSiswaSearch(e.target.value)}
                        placeholder="Cari nama, no. ujian, NIS, atau kelas..."
                        className="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 rounded-xl pl-9 pr-8 py-2 text-xs outline-none transition-colors"
                      />
                      {siswaSearch && (
                        <button
                          type="button"
                          onClick={() => setSiswaSearch('')}
                          className="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer"
                          aria-label="Hapus pencarian"
                        >
                          <X className="w-3.5 h-3.5" />
                        </button>
                      )}
                    </div>
                    <span className="text-xs font-medium text-slate-500 tabular-nums whitespace-nowrap">
                      <strong className="text-slate-800">{filteredSiswaList.length}</strong> / {totalSiswa}
                    </span>
                  </div>
                </div>

                {/* Modern Participant Table */}
                <div className="bg-white rounded-2xl shadow-sm overflow-hidden cbt-fade-up cbt-stagger-4">
                  <div className="h-1 bg-gradient-to-r from-indigo-500 via-cyan-500 to-teal-500" />
                  <div className="overflow-x-auto max-h-[560px] overflow-y-auto portal-online-scroll">
                    <table className="w-full text-sm text-left">
                      <thead className="bg-slate-50/95 backdrop-blur-xs text-slate-500 text-[11px] font-bold uppercase tracking-wider sticky top-0 z-10 border-b border-slate-100">
                        <tr>
                          <th className="px-4 py-3 w-12">No</th>
                          <th className="px-4 py-3">Peserta</th>
                          <th className="px-4 py-3">No. Ujian</th>
                          <th className="px-4 py-3">NIS</th>
                          <th className="px-4 py-3">L/P</th>
                          <th className="px-4 py-3">Kelas</th>
                          <th className="px-4 py-3">Sumber</th>
                          <th className="px-4 py-3 text-right">Aksi</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-slate-100">
                        {filteredSiswaList.length === 0 ? (
                          <tr>
                            <td colSpan={8} className="px-6 py-12 text-center">
                              <div className="max-w-sm mx-auto space-y-3">
                                <div className="w-12 h-12 rounded-2xl bg-gradient-to-br from-cyan-500 to-indigo-600 text-white mx-auto flex items-center justify-center shadow-sm">
                                  <Users className="w-6 h-6" />
                                </div>
                                <div className="space-y-1">
                                  <p className="text-sm font-bold text-slate-800">
                                    {totalSiswa === 0
                                      ? 'Belum Ada Data Peserta Ujian'
                                      : 'Peserta Tidak Ditemukan'}
                                  </p>
                                  <p className="text-xs text-slate-500 leading-relaxed">
                                    {totalSiswa === 0
                                      ? 'Pilih sumber sinkronisasi di atas lalu tekan Sinkronkan Sekarang untuk memuat peserta.'
                                      : 'Coba ubah filter sumber, pilihan kelas, atau kata kunci pencarian Anda.'}
                                  </p>
                                </div>
                                <div className="pt-1 flex flex-wrap items-center justify-center gap-2">
                                  {hasActiveFilter && (
                                    <button
                                      type="button"
                                      onClick={() => {
                                        setSiswaSourceFilter('ALL');
                                        setSiswaKelasFilter('ALL');
                                        setSiswaSearch('');
                                      }}
                                      className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer"
                                    >
                                      Reset Filter
                                    </button>
                                  )}
                                  {totalSiswa === 0 && (
                                    <button
                                      type="button"
                                      onClick={() => handleSyncMaster(syncSource)}
                                      disabled={syncing}
                                      className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-teal-600 to-indigo-600 rounded-xl shadow-xs cursor-pointer disabled:opacity-60"
                                    >
                                      <RefreshCw className={`w-3.5 h-3.5 ${syncing ? 'animate-spin' : ''}`} />
                                      Sinkronkan Sekarang
                                    </button>
                                  )}
                                </div>
                              </div>
                            </td>
                          </tr>
                        ) : (
                          filteredSiswaList.map((s, idx) => {
                            const isSim = isSimSiswa(s);
                            const isFemale = String(s.XJenisKelamin || '').toUpperCase().startsWith('P');
                            const avatarGradient = isSim
                              ? 'from-amber-500 to-orange-500'
                              : isFemale
                                ? 'from-rose-500 to-pink-500'
                                : 'from-sky-500 to-indigo-500';
                            return (
                              <tr
                                key={s.Urut}
                                className="hover:bg-cyan-50/40 transition-colors group"
                              >
                                <td className="px-4 py-3 font-mono text-xs text-slate-400 tabular-nums">
                                  {idx + 1}
                                </td>
                                <td className="px-4 py-3">
                                  <div className="flex items-center gap-2.5 min-w-0">
                                    <div
                                      className={`w-8 h-8 rounded-xl bg-gradient-to-br ${avatarGradient} text-white text-[11px] font-bold flex items-center justify-center shrink-0 shadow-xs`}
                                    >
                                      {getInitials(s.XNamaSiswa)}
                                    </div>
                                    <span className="font-semibold text-slate-900 truncate">
                                      {s.XNamaSiswa}
                                    </span>
                                  </div>
                                </td>
                                <td className="px-4 py-3 font-mono text-xs font-bold text-indigo-700 tabular-nums whitespace-nowrap">
                                  {s.XNomerUjian}
                                </td>
                                <td className="px-4 py-3 font-mono text-xs text-slate-600 tabular-nums whitespace-nowrap">
                                  {s.XNIK || '-'}
                                </td>
                                <td className="px-4 py-3 text-xs font-semibold whitespace-nowrap">
                                  <span className={isFemale ? 'text-rose-600' : 'text-sky-700'}>
                                    {s.XJenisKelamin || '-'}
                                  </span>
                                </td>
                                <td className="px-4 py-3 text-xs font-semibold text-slate-800 whitespace-nowrap">
                                  {s.XKodeKelas}
                                </td>
                                <td className="px-4 py-3 text-xs font-semibold whitespace-nowrap">
                                  <span className={isSim ? 'text-amber-700' : 'text-emerald-700'}>
                                    {isSim ? 'Data Simulasi' : 'Data Utama'}
                                  </span>
                                </td>
                                <td className="px-4 py-3 text-right">
                                  <button
                                    type="button"
                                    disabled={!isCurrentActorAdmin()}
                                    aria-disabled={!isCurrentActorAdmin()}
                                    onClick={() => {
                                      if (!isCurrentActorAdmin()) return;
                                      setDeleteConfirm({
                                        title: 'Hapus Peserta CBT',
                                        itemName: `${s.XNamaSiswa} (${s.XNomerUjian} · ${s.XKodeKelas})`,
                                        message: 'Apakah Anda yakin ingin menghapus data peserta ujian ini?',
                                        onConfirm: async () => {
                                          await apiFetch(`/api/siswa/${s.Urut}`, { method: 'DELETE' });
                                          await loadAll();
                                          flash('Peserta berhasil dihapus.');
                                        },
                                      });
                                    }}
                                    className={`p-1.5 rounded-lg transition-colors ${
                                      !isCurrentActorAdmin()
                                        ? 'text-slate-400 bg-slate-100 border border-slate-200 cursor-not-allowed opacity-75'
                                        : 'text-slate-400 hover:text-rose-600 hover:bg-rose-50 cursor-pointer'
                                    }`}
                                    title={!isCurrentActorAdmin() ? ADMIN_DELETE_LOCK_TITLE : 'Hapus peserta'}
                                    aria-label={!isCurrentActorAdmin() ? ADMIN_DELETE_LOCK_TITLE : 'Hapus peserta'}
                                  >
                                    {!isCurrentActorAdmin() ? <Lock className="w-4 h-4" /> : <Trash2 className="w-4 h-4" />}
                                  </button>
                                </td>
                              </tr>
                            );
                          })
                        )}
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            );
          })()}

          {/* BANK SOAL & MEDIA PERMAINAN */}
          {(tab === 'daftar_soal' || tab === 'upl_filesoal') && (
            <AdminBankSoal
              tab={tab}
              kelas={kelas}
              mapel={mapel}
              paketsoal={paketsoal}
              tugas={tugas}
              files={files}
              isStudentView={isStudentView}
              studentPlayer={studentPlayer}
              studentDefaultClass={studentDefaultClass}
              onRefresh={loadAll}
            />
          )}

          {/* SETTING UJIAN & TOKEN */}
          {tab === 'daftar_tesbaru' && (
            <div className="space-y-3.5">
              {/* 4-Column Interactive KPI Filter Strip */}
              <div className="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
                {[
                  {
                    key: 'ALL' as const,
                    label: 'Total Jadwal',
                    value: ujianStats.total,
                    pct: ujianStats.total > 0 ? 100 : 8,
                    card: 'from-indigo-50 via-violet-50/70 to-blue-100/60 border-indigo-200/80',
                    iconBg: 'from-indigo-500 to-violet-600',
                    barBg: 'bg-indigo-200/70',
                    barFill: 'from-indigo-500 to-violet-600',
                    titleCls: 'text-indigo-800',
                    ring: 'ring-2 ring-indigo-500 border-indigo-400',
                    Icon: CalendarDays,
                  },
                  {
                    key: 'open' as const,
                    label: 'Aktif · Dibuka',
                    value: ujianStats.open,
                    pct: ujianStats.total > 0 ? Math.max(8, Math.round((ujianStats.open / ujianStats.total) * 100)) : 8,
                    card: 'from-emerald-50 via-teal-50/70 to-cyan-100/60 border-emerald-200/80',
                    iconBg: 'from-emerald-500 to-teal-600',
                    barBg: 'bg-emerald-200/70',
                    barFill: 'from-emerald-500 to-teal-600',
                    titleCls: 'text-emerald-800',
                    ring: 'ring-2 ring-emerald-500 border-emerald-400',
                    Icon: CheckCircle2,
                  },
                  {
                    key: 'upcoming' as const,
                    label: 'Belum Mulai',
                    value: ujianStats.upcoming,
                    pct: ujianStats.total > 0 ? Math.max(8, Math.round((ujianStats.upcoming / ujianStats.total) * 100)) : 8,
                    card: 'from-amber-50 via-orange-50/70 to-yellow-100/60 border-amber-200/80',
                    iconBg: 'from-amber-500 to-orange-600',
                    barBg: 'bg-amber-200/70',
                    barFill: 'from-amber-500 to-orange-600',
                    titleCls: 'text-amber-800',
                    ring: 'ring-2 ring-amber-500 border-amber-400',
                    Icon: Clock,
                  },
                  {
                    key: 'closed' as const,
                    label: 'Berakhir / Nonaktif',
                    value: ujianClosedCount,
                    pct: ujianStats.total > 0 ? Math.max(8, Math.round((ujianClosedCount / ujianStats.total) * 100)) : 8,
                    card: 'from-rose-50 via-pink-50/70 to-red-100/50 border-rose-200/80',
                    iconBg: 'from-rose-500 to-red-600',
                    barBg: 'bg-rose-200/70',
                    barFill: 'from-rose-500 to-red-600',
                    titleCls: 'text-rose-800',
                    ring: 'ring-2 ring-rose-500 border-rose-400',
                    Icon: AlertTriangle,
                  },
                ].map((kpi, idx) => {
                  const KpiIcon = kpi.Icon;
                  const active = ujianStatusFilter === kpi.key;
                  return (
                    <button
                      key={kpi.key}
                      type="button"
                      aria-pressed={active}
                      onClick={() =>
                        setUjianStatusFilter((prev) => (prev === kpi.key && kpi.key !== 'ALL' ? 'ALL' : kpi.key))
                      }
                      className={`text-left bg-gradient-to-br ${kpi.card} border rounded-2xl px-3.5 py-3 shadow-xs hover:shadow-sm transition-all cursor-pointer cbt-fade-up cbt-stagger-${idx + 1} ${
                        active ? kpi.ring : ''
                      }`}
                    >
                      <div className="flex items-start justify-between gap-2">
                        <div className="min-w-0">
                          <div className={`text-xs font-semibold truncate ${kpi.titleCls}`}>{kpi.label}</div>
                          <div className="text-xl font-bold text-slate-900 font-mono tabular-nums mt-0.5">
                            {kpi.value}
                          </div>
                        </div>
                        <span className={`p-2 rounded-xl bg-gradient-to-br ${kpi.iconBg} text-white shadow-xs shrink-0`}>
                          <KpiIcon className="w-4 h-4" />
                        </span>
                      </div>
                      <div className={`mt-2 h-1.5 w-full rounded-full ${kpi.barBg} overflow-hidden`}>
                        <div
                          className={`h-full rounded-full bg-gradient-to-r ${kpi.barFill} cbt-bar-grow`}
                          style={{ width: `${Math.min(100, kpi.pct)}%` }}
                        />
                      </div>
                    </button>
                  );
                })}
              </div>

              {/* Form Card: Aktifkan Jadwal Tes Baru */}
              <form
                onSubmit={async (e) => {
                  e.preventDefault();
                  if (!activeUjianTingkat) {
                    setKelasPickerError('Belum ada tingkat kelas yang tersedia.');
                    return;
                  }
                  if (validSelectedUjianKelas.length === 0) {
                    setKelasPickerError(`Pilih minimal satu kelas pada tingkat ${activeUjianTingkat}.`);
                    setKelasPickerOpen(true);
                    return;
                  }
                  setKelasPickerError('');
                  setUjianScheduleError('');
                  setKelasPickerOpen(false);
                  const startDate = newUjian.XTglUjian || getLocalTodayIso();
                  const startTime = toTimeHmsVal(newUjian.XJamUjian, '07:00:00');
                  const endDate = newUjian.XTglSelesai || startDate;
                  const endTime = toTimeHmsVal(newUjian.XBatasMasuk, '23:59:00');
                  if (`${endDate} ${endTime}` < `${startDate} ${startTime}`) {
                    setUjianScheduleError(
                      'Tanggal dan waktu akhir tidak boleh lebih awal dari tanggal dan waktu mulai.'
                    );
                    return;
                  }
                  try {
                    await apiFetch('/api/ujian', {
                      method: 'POST',
                      body: JSON.stringify({
                        ...newUjian,
                        XTglUjian: startDate,
                        XJamUjian: startTime,
                        XTglSelesai: endDate,
                        XBatasMasuk: endTime,
                        XLevel: activeUjianTingkat,
                        XKodeKelas: validSelectedUjianKelas.join(', '),
                      }),
                    });
                    await loadAll();
                    flash('Jadwal ujian baru berhasil diaktifkan.');
                  } catch (err: any) {
                    setUjianScheduleError(err?.message || 'Gagal menyimpan jadwal ujian.');
                  }
                }}
                className="bg-white border border-orange-200/80 rounded-2xl shadow-sm overflow-visible cbt-fade-up cbt-stagger-2"
              >
                <div className="h-1 bg-gradient-to-r from-rose-500 via-orange-500 to-amber-400 rounded-t-2xl" />
                <div className="px-4 py-2.5 bg-gradient-to-r from-rose-50/85 via-orange-50/55 to-amber-50/45 border-b border-orange-100 flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-2.5">
                    <span className="w-7 h-7 rounded-lg bg-gradient-to-br from-rose-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                      <Plus className="w-4 h-4" />
                    </span>
                    <div>
                      <h3 className="text-sm font-bold text-slate-900">Aktifkan Jadwal Tes &amp; Token Baru</h3>
                      <p className="text-[11px] text-slate-600">Pilih jenis tes, paket soal, sasaran kelas, dan rentang waktu ujian.</p>
                    </div>
                  </div>
                  <span className="text-[11px] font-medium text-orange-800 font-mono tabular-nums">
                    Token otomatis 5 huruf saat diaktifkan
                  </span>
                </div>

                <div className="p-4 space-y-3">
                  <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 items-end">
                    <div>
                      <label className="block text-[11px] font-semibold text-rose-900 mb-1">Jenis Tes</label>
                      <select
                        value={newUjian.XKodeUjian}
                        onChange={(e) => setNewUjian({ ...newUjian, XKodeUjian: e.target.value })}
                        className="w-full bg-rose-50/35 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                      >
                        {tesTypes.map((t) => (
                          <option key={t.Urut} value={t.XKodeUjian}>
                            {t.XKodeUjian} - {t.XNamaUjian}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-rose-900 mb-1">Paket Soal</label>
                      <select
                        value={newUjian.XKodeSoal}
                        onChange={(e) => setNewUjian({ ...newUjian, XKodeSoal: e.target.value })}
                        className="w-full bg-rose-50/35 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                      >
                        {paketsoal.map((p) => (
                          <option key={p.Urut} value={p.XKodeSoal}>
                            {p.XKodeSoal}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-rose-900 mb-1">Tingkat Kelas</label>
                      <select
                        value={activeUjianTingkat}
                        onChange={(e) => {
                          setUjianTingkat(e.target.value);
                          setSelectedUjianKelas([]);
                          setKelasPickerError('');
                          setKelasPickerOpen(false);
                        }}
                        className="w-full bg-rose-50/35 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                        required
                      >
                        {pesertaTingkatList.length === 0 && (
                          <option value="" disabled>
                            Belum ada tingkat
                          </option>
                        )}
                        {pesertaTingkatList.map((lvl) => (
                          <option key={lvl} value={lvl}>
                            {lvl}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div className="relative" ref={kelasPickerRef}>
                      <label className="block text-[11px] font-semibold text-rose-900 mb-1">Kelas Sasaran</label>
                      <button
                        type="button"
                        disabled={!activeUjianTingkat || ujianKelasOptions.length === 0}
                        onClick={() => {
                          setKelasPickerOpen((open) => !open);
                          setKelasPickerError('');
                        }}
                        className={`w-full bg-rose-50/35 border px-3 py-2 rounded-xl text-xs sm:text-sm outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100 flex items-center justify-between gap-2 text-left cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed ${
                          kelasPickerError ? 'border-rose-400 bg-rose-50/70' : 'border-orange-200/90'
                        }`}
                      >
                        <span
                          className={`truncate ${
                            validSelectedUjianKelas.length === 0 ? 'text-slate-400' : 'text-slate-800 font-semibold'
                          }`}
                        >
                          {validSelectedUjianKelas.length === 0
                            ? activeUjianTingkat
                              ? `Pilih Kelas (${activeUjianTingkat})`
                              : 'Pilih Tingkat dulu'
                            : ujianKelasOptions.length > 0 &&
                                validSelectedUjianKelas.length === ujianKelasOptions.length
                              ? `Semua Kelas ${activeUjianTingkat} (${validSelectedUjianKelas.length})`
                              : validSelectedUjianKelas.length === 1
                                ? getKelasDisplayName(validSelectedUjianKelas[0])
                                : `${validSelectedUjianKelas.length} kelas dipilih`}
                        </span>
                        <ChevronDown
                          className={`w-4 h-4 text-orange-500 shrink-0 transition-transform ${
                            kelasPickerOpen ? 'rotate-180' : ''
                          }`}
                        />
                      </button>

                      {kelasPickerOpen && (
                        <div className="absolute z-40 left-0 right-0 mt-1.5 min-w-[220px] bg-white border border-orange-200 rounded-xl shadow-lg overflow-hidden">
                          {ujianKelasOptions.length > 0 && (
                            <div className="flex items-center justify-between gap-2 px-3 py-2 bg-orange-50/70 border-b border-orange-100 text-[11px] font-semibold">
                              <button
                                type="button"
                                onClick={() => {
                                  setSelectedUjianKelas(ujianKelasOptions.map((k) => k.XKodeKelas));
                                  setKelasPickerError('');
                                }}
                                className="text-orange-700 hover:text-orange-900 cursor-pointer"
                              >
                                Pilih Semua ({activeUjianTingkat})
                              </button>
                              <button
                                type="button"
                                onClick={() => setSelectedUjianKelas([])}
                                className="text-slate-500 hover:text-rose-600 cursor-pointer"
                              >
                                Reset
                              </button>
                            </div>
                          )}
                          <div className="max-h-56 overflow-y-auto py-1">
                            {ujianKelasOptions.length === 0 ? (
                              <div className="px-3 py-3 text-xs text-slate-400 text-center">
                                Belum ada kelas pada tingkat ini
                              </div>
                            ) : (
                              ujianKelasOptions.map((k) => {
                                const checked = validSelectedUjianKelas.includes(k.XKodeKelas);
                                return (
                                  <button
                                    key={k.Urut}
                                    type="button"
                                    onClick={() => {
                                      setKelasPickerError('');
                                      setSelectedUjianKelas((prev) =>
                                        prev.includes(k.XKodeKelas)
                                          ? prev.filter((item) => item !== k.XKodeKelas)
                                          : [...prev, k.XKodeKelas]
                                      );
                                    }}
                                    className={`w-full flex items-center gap-2.5 px-3 py-2 text-left text-xs transition-colors cursor-pointer ${
                                      checked
                                        ? 'bg-orange-50 text-orange-900 font-semibold'
                                        : 'text-slate-700 hover:bg-slate-50'
                                    }`}
                                  >
                                    <span
                                      className={`w-4 h-4 rounded-md border flex items-center justify-center shrink-0 transition-colors ${
                                        checked
                                          ? 'bg-gradient-to-br from-rose-500 to-orange-500 border-orange-500 text-white'
                                          : 'border-slate-300 bg-white'
                                      }`}
                                    >
                                      {checked && <Check className="w-3 h-3" />}
                                    </span>
                                    <span className="truncate">{k.XNamaKelas || k.XKodeKelas}</span>
                                  </button>
                                );
                              })
                            )}
                          </div>
                        </div>
                      )}
                    </div>
                  </div>

                  <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 items-end">
                    <div>
                      <label className="block text-[11px] font-semibold text-orange-900 mb-1">Tanggal Mulai</label>
                      <DateInput
                        value={newUjian.XTglUjian}
                        onChange={(e) => {
                          const nextStart = e.target.value;
                          setUjianScheduleError('');
                          setNewUjian((prev) => ({
                            ...prev,
                            XTglUjian: nextStart,
                            XTglSelesai:
                              !prev.XTglSelesai ||
                              prev.XTglSelesai === prev.XTglUjian ||
                              prev.XTglSelesai < nextStart
                                ? nextStart
                                : prev.XTglSelesai,
                          }));
                        }}
                        className="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                        required
                      />
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-orange-900 mb-1">Waktu Mulai</label>
                      <input
                        type="time"
                        value={newUjian.XJamUjian}
                        onChange={(e) => {
                          setUjianScheduleError('');
                          setNewUjian({ ...newUjian, XJamUjian: e.target.value });
                        }}
                        className="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                        required
                      />
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-orange-900 mb-1">Tanggal Akhir</label>
                      <DateInput
                        min={newUjian.XTglUjian || undefined}
                        value={newUjian.XTglSelesai}
                        onChange={(e) => {
                          setUjianScheduleError('');
                          setNewUjian({ ...newUjian, XTglSelesai: e.target.value });
                        }}
                        className="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                        required
                      />
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-orange-900 mb-1">Waktu Akhir</label>
                      <input
                        type="time"
                        value={newUjian.XBatasMasuk}
                        onChange={(e) => {
                          setUjianScheduleError('');
                          setNewUjian({ ...newUjian, XBatasMasuk: e.target.value });
                        }}
                        className="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                        required
                      />
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-orange-900 mb-1">Durasi</label>
                      <input
                        type="text"
                        value={newUjian.XLamaUjian}
                        onChange={(e) => setNewUjian({ ...newUjian, XLamaUjian: e.target.value })}
                        placeholder="01:00:00"
                        className="w-full bg-orange-50/30 border border-orange-200/90 px-3 py-2 rounded-xl text-xs sm:text-sm font-mono tabular-nums outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                      />
                    </div>
                    <button
                      type="submit"
                      className="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-gradient-to-r from-rose-600 via-orange-500 to-amber-500 hover:from-rose-700 hover:via-orange-600 hover:to-amber-600 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all cursor-pointer whitespace-nowrap"
                    >
                      <Plus className="w-4 h-4 shrink-0" /> Aktifkan Tes
                    </button>
                  </div>

                  <div className="pt-1 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-teal-50/70 border border-teal-200/80 px-3.5 py-2.5">
                    <label className="flex items-start sm:items-center gap-2.5 cursor-pointer text-xs text-slate-800">
                      <input
                        type="checkbox"
                        checked={newUjian.XHpSleep2Mnt !== 'T'}
                        onChange={(e) =>
                          setNewUjian((prev) => ({
                            ...prev,
                            XHpSleep2Mnt: e.target.checked ? 'Y' : 'T',
                          }))
                        }
                        className="mt-0.5 sm:mt-0 accent-teal-600 rounded"
                      />
                      <span>
                        <strong className="font-semibold text-teal-900">Mode HP Sleep 2 Menit (maks. 3 kali)</strong>
                        <span className="block sm:inline sm:ml-1.5 text-[11px] text-slate-600">
                          Layar HP mati sebentar (&le; 120 detik) masih bisa melanjutkan lewat tombol Lanjutkan Ujian. Nonaktifkan untuk mode ketat.
                        </span>
                      </span>
                    </label>
                  </div>

                  {kelasPickerError && (
                    <p className="text-xs font-medium text-rose-600">{kelasPickerError}</p>
                  )}
                  {ujianScheduleError && (
                    <p className="text-xs font-medium text-rose-600">{ujianScheduleError}</p>
                  )}

                  {validSelectedUjianKelas.length > 0 && (
                    <div className="flex flex-wrap items-center gap-1.5 pt-1">
                      <span className="text-[11px] font-medium text-slate-500 mr-1">
                        Target tingkat {activeUjianTingkat} ({validSelectedUjianKelas.length} kelas):
                      </span>
                      {validSelectedUjianKelas.map((code) => (
                        <button
                          key={code}
                          type="button"
                          onClick={() =>
                            setSelectedUjianKelas((prev) => prev.filter((item) => item !== code))
                          }
                          className="inline-flex items-center gap-1 bg-orange-50 hover:bg-rose-50 text-orange-800 hover:text-rose-700 border border-orange-200/80 px-2 py-0.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer"
                          title={`Hapus ${getKelasDisplayName(code)}`}
                        >
                          <span>{getKelasDisplayName(code)}</span>
                          <X className="w-3 h-3" />
                        </button>
                      ))}
                    </div>
                  )}
                </div>
              </form>

              {/* Master Table Card: Daftar Jadwal & Token Ujian */}
              <div className="bg-white border border-indigo-200/80 rounded-2xl shadow-sm overflow-hidden cbt-fade-up cbt-stagger-3">
                <div className="h-1 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500" />
                <div className="px-4 py-3 bg-gradient-to-r from-indigo-50/75 via-sky-50/45 to-emerald-50/35 border-b border-indigo-100 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                  <div className="flex items-center gap-2.5 min-w-0">
                    <span className="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-sky-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                      <KeyRound className="w-4 h-4" />
                    </span>
                    <div className="min-w-0">
                      <h3 className="text-sm font-bold text-slate-900">Daftar Jadwal Ujian &amp; Token Aktif</h3>
                      <p className="text-[11px] text-slate-600 truncate">
                        Menampilkan{' '}
                        <span className="font-mono tabular-nums font-semibold text-indigo-800">
                          {filteredUjianList.length}
                        </span>{' '}
                        dari <span className="font-mono tabular-nums font-semibold">{ujian.length}</span> jadwal ujian.
                      </p>
                    </div>
                  </div>

                  <div className="flex flex-wrap items-center gap-2">
                    <div className="inline-flex flex-wrap items-center gap-1 p-1 bg-slate-100/90 border border-slate-200/80 rounded-xl">
                      {(
                        [
                          { id: 'ALL', label: `Semua (${ujianStats.total})`, activeGrad: 'from-indigo-600 to-violet-600' },
                          { id: 'open', label: `Dibuka (${ujianStats.open})`, activeGrad: 'from-emerald-500 to-teal-600' },
                          { id: 'upcoming', label: `Belum Mulai (${ujianStats.upcoming})`, activeGrad: 'from-amber-500 to-orange-500' },
                          { id: 'ended', label: `Berakhir (${ujianStats.ended})`, activeGrad: 'from-rose-500 to-red-600' },
                          { id: 'inactive', label: `Nonaktif (${ujianStats.inactive})`, activeGrad: 'from-slate-600 to-slate-700' },
                        ] as const
                      ).map((ft) => {
                        const isActive = ujianStatusFilter === ft.id;
                        return (
                          <button
                            key={ft.id}
                            type="button"
                            onClick={() => setUjianStatusFilter(ft.id)}
                            className={`px-2.5 py-1 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                              isActive
                                ? `bg-gradient-to-r ${ft.activeGrad} text-white shadow-xs`
                                : 'text-slate-600 hover:bg-white/80 hover:text-slate-900'
                            }`}
                          >
                            {ft.label}
                          </button>
                        );
                      })}
                    </div>

                    <div className="relative w-full sm:w-56">
                      <Search className="w-3.5 h-3.5 text-indigo-500 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                      <input
                        type="text"
                        value={ujianSearch}
                        onChange={(e) => setUjianSearch(e.target.value)}
                        placeholder="Cari paket, mapel, token..."
                        aria-label="Cari jadwal ujian"
                        className="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-indigo-200/90 rounded-lg outline-none focus:ring-2 focus:ring-indigo-400 text-slate-800 placeholder:text-slate-400"
                      />
                      {ujianSearch && (
                        <button
                          type="button"
                          onClick={() => setUjianSearch('')}
                          aria-label="Bersihkan pencarian"
                          className="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                        >
                          <X className="w-3.5 h-3.5" />
                        </button>
                      )}
                    </div>
                  </div>
                </div>

                <div className="overflow-x-auto">
                  <table className="w-full text-xs sm:text-sm text-left">
                    <thead>
                      <tr className="border-b border-indigo-100 bg-gradient-to-r from-indigo-50/70 via-sky-50/60 to-emerald-50/45 text-[11px] font-semibold text-indigo-950">
                        <th className="py-2.5 px-3">Jenis</th>
                        <th className="py-2.5 px-3">Paket &amp; Mapel</th>
                        <th className="py-2.5 px-3">Kelas Sasaran</th>
                        <th className="py-2.5 px-3">Jadwal &amp; Durasi</th>
                        <th className="py-2.5 px-3">Token</th>
                        <th className="py-2.5 px-3">Status</th>
                        <th className="py-2.5 px-3 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                      {filteredUjianList.length === 0 ? (
                        <tr>
                          <td
                            colSpan={7}
                            className="px-4 py-10 text-center text-xs text-slate-500 bg-gradient-to-r from-indigo-50/30 via-slate-50/40 to-emerald-50/30"
                          >
                            {ujian.length === 0
                              ? 'Belum ada jadwal ujian dibuat.'
                              : 'Tidak ada jadwal ujian yang sesuai dengan filter atau pencarian.'}
                          </td>
                        </tr>
                      ) : (
                        filteredUjianList.map((u) => {
                          const badge = getUjianScheduleBadge(u);
                          const tok = String(u.XTokenUjian || '').trim();
                          const isCopied = copiedToken === tok && tok !== '';
                          const typeUpper = String(u.XKodeUjian || '').toUpperCase();
                          const typeColor =
                            typeUpper.includes('UAS') || typeUpper.includes('PAT')
                              ? 'text-rose-700'
                              : typeUpper.includes('UTS') || typeUpper.includes('PTS')
                              ? 'text-indigo-700'
                              : 'text-sky-700';
                          const rowHover =
                            badge.state === 'open'
                              ? 'hover:bg-emerald-50/45'
                              : badge.state === 'upcoming'
                              ? 'hover:bg-amber-50/45'
                              : badge.state === 'ended'
                              ? 'hover:bg-rose-50/40'
                              : 'hover:bg-slate-50/80';

                          return (
                            <tr key={u.Urut} className={`${rowHover} transition-colors`}>
                              <td className="py-2.5 px-3 whitespace-nowrap">
                                <span className={`font-bold text-xs sm:text-[13px] ${typeColor}`}>
                                  {u.XKodeUjian}
                                </span>
                              </td>
                              <td className="py-2.5 px-3">
                                <div className="font-mono text-xs font-bold text-slate-900">
                                  {u.XKodeSoal}
                                </div>
                                <div className="text-[11px] text-slate-500">
                                  {mapel.find((m) => m.XKodeMapel === u.XKodeMapel)?.XNamaMapel || u.XKodeMapel}
                                </div>
                              </td>
                              <td className="py-2.5 px-3 text-xs text-slate-700 max-w-[210px]">
                                {formatTargetKelasText(u.XKodeKelas)}
                              </td>
                              <td className="py-2.5 px-3 text-[11px] sm:text-xs text-slate-600 tabular-nums space-y-0.5 whitespace-nowrap">
                                <div>
                                  <span className="text-slate-400">Mulai:</span>{' '}
                                  <span className="font-semibold text-slate-800">
                                    {formatDateId(u.XTglUjian)} · {toTimeInputVal(u.XJamUjian, '07:00')}
                                  </span>
                                </div>
                                <div>
                                  <span className="text-slate-400">Akhir:</span>{' '}
                                  <span className="font-semibold text-slate-800">
                                    {formatDateId(u.XTglSelesai || u.XTglUjian)} ·{' '}
                                    {toTimeInputVal(u.XBatasMasuk, '23:59')}
                                  </span>
                                </div>
                                <div className="text-[11px] text-indigo-700 font-mono font-medium">
                                  Durasi {u.XLamaUjian}
                                </div>
                                <div className={`text-[11px] font-medium ${u.XHpSleep2Mnt === 'T' ? 'text-rose-600' : 'text-teal-700'}`}>
                                  {u.XHpSleep2Mnt === 'T' ? 'HP Sleep: Ketat (tutup)' : 'HP Sleep 2 Menit: Aktif'}
                                </div>
                              </td>
                              <td className="py-2.5 px-3 whitespace-nowrap">
                                <div className="inline-flex items-center gap-1.5">
                                  <span className="font-mono font-extrabold text-sm tracking-widest text-amber-900 bg-gradient-to-r from-amber-100 to-orange-100 border border-amber-200/90 px-2.5 py-1 rounded-lg tabular-nums">
                                    {u.XTokenUjian}
                                  </span>
                                  <button
                                    type="button"
                                    onClick={() => handleCopyToken(tok)}
                                    title={isCopied ? 'Token disalin' : 'Salin token'}
                                    aria-label={`Salin token ${tok}`}
                                    className={`p-1.5 rounded-lg border transition-colors cursor-pointer ${
                                      isCopied
                                        ? 'bg-emerald-600 border-emerald-600 text-white'
                                        : 'bg-white hover:bg-amber-50 border-amber-200/80 text-amber-700'
                                    }`}
                                  >
                                    {isCopied ? <Check className="w-3.5 h-3.5" /> : <Copy className="w-3.5 h-3.5" />}
                                  </button>
                                </div>
                              </td>
                              <td className="py-2.5 px-3 whitespace-nowrap">
                                <span className={`text-xs font-bold ${badge.cls}`}>{badge.label}</span>
                              </td>
                              <td className="py-2.5 px-3 text-right whitespace-nowrap">
                                <div className="inline-flex items-center gap-1">
                                  <button
                                    type="button"
                                    onClick={() => {
                                      const existingParsed = parseTargetKelasList(u.XKodeKelas);
                                      const firstMatched =
                                        existingParsed.length > 0 && !existingParsed.includes('ALL')
                                          ? kelas.find((k) => k.XKodeKelas === existingParsed[0])
                                          : null;
                                      const resolvedTingkat =
                                        (firstMatched ? getClassTingkat(firstMatched) : '') ||
                                        (pesertaTingkatList.includes(u.XLevel) ? u.XLevel : '') ||
                                        (pesertaTingkatList[0] || '');
                                      const resolvedCodes = existingParsed.includes('ALL')
                                        ? kelas
                                            .filter((k) => getClassTingkat(k) === resolvedTingkat)
                                            .map((k) => k.XKodeKelas)
                                        : existingParsed;
                                      setEditUjianError('');
                                      setEditUjianModal({
                                        Urut: u.Urut,
                                        XKodeSoal: u.XKodeSoal,
                                        XKodeUjian: u.XKodeUjian || 'UH',
                                        XTglUjian: u.XTglUjian || getLocalTodayIso(),
                                        XJamUjian: toTimeInputVal(u.XJamUjian, '07:00'),
                                        XTglSelesai: (u.XTglSelesai || '').trim() || u.XTglUjian || getLocalTodayIso(),
                                        XBatasMasuk: toTimeInputVal(u.XBatasMasuk, '23:59'),
                                        XLamaUjian: u.XLamaUjian || '01:00:00',
                                        XSesi: Number(u.XSesi || 1),
                                        XHpSleep2Mnt: u.XHpSleep2Mnt === 'T' ? 'T' : 'Y',
                                        tingkat: resolvedTingkat,
                                        kelasCodes: resolvedCodes,
                                      });
                                    }}
                                    className="px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200/80 text-xs font-semibold rounded-lg transition-colors cursor-pointer"
                                  >
                                    Edit
                                  </button>
                                  <button
                                    type="button"
                                    onClick={async () => {
                                      await apiFetch(`/api/ujian/${u.Urut}/token`, { method: 'POST' });
                                      await loadAll();
                                      flash('Token baru berhasil dibuat.');
                                    }}
                                    className="inline-flex items-center gap-1 bg-amber-50 hover:bg-amber-500 text-amber-800 hover:text-white border border-amber-200/80 text-xs font-semibold px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer"
                                    title="Acak Token Baru"
                                  >
                                    <RefreshCw className="w-3 h-3" /> Token
                                  </button>
                                  <button
                                    type="button"
                                    onClick={async () => {
                                      await apiFetch(`/api/ujian/${u.Urut}`, {
                                        method: 'PUT',
                                        body: JSON.stringify({ XStatusUjian: u.XStatusUjian === '1' ? '9' : '1' }),
                                      });
                                      await loadAll();
                                    }}
                                    className={`text-xs font-semibold px-2.5 py-1.5 rounded-lg border transition-colors cursor-pointer ${
                                      u.XStatusUjian === '1'
                                        ? 'bg-slate-50 hover:bg-slate-700 text-slate-700 hover:text-white border-slate-200'
                                        : 'bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border-emerald-200'
                                    }`}
                                  >
                                    {u.XStatusUjian === '1' ? 'Tutup' : 'Aktifkan'}
                                  </button>
                                  <button
                                    type="button"
                                    disabled={!isCurrentActorAdmin()}
                                    aria-disabled={!isCurrentActorAdmin()}
                                    onClick={() => {
                                      if (!isCurrentActorAdmin()) return;
                                      setDeleteConfirm({
                                        title: 'Hapus Jadwal Ujian',
                                        itemName: `Token ${u.XTokenUjian} · ${u.XKodeSoal} (${formatTargetKelasText(u.XKodeKelas)})`,
                                        message: 'Apakah Anda yakin ingin menghapus jadwal ujian ini?',
                                        onConfirm: async () => {
                                          await apiFetch(`/api/ujian/${u.Urut}`, { method: 'DELETE' });
                                          await loadAll();
                                          flash('Jadwal ujian dihapus.');
                                        },
                                      });
                                    }}
                                    className={`p-1.5 rounded-lg transition-colors ${
                                      !isCurrentActorAdmin()
                                        ? 'text-slate-400 bg-slate-100 border border-slate-200 cursor-not-allowed opacity-75'
                                        : 'text-rose-600 bg-rose-50 hover:bg-rose-600 hover:text-white border border-rose-200/80 cursor-pointer'
                                    }`}
                                    title={!isCurrentActorAdmin() ? ADMIN_DELETE_LOCK_TITLE : 'Hapus jadwal'}
                                  >
                                    {!isCurrentActorAdmin() ? <Lock className="w-3.5 h-3.5" /> : <Trash2 className="w-3.5 h-3.5" />}
                                  </button>
                                </div>
                              </td>
                            </tr>
                          );
                        })
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}

          {/* STATUS PESERTA & RESET LOGIN */}
          {tab === 'daftar_peserta' && (() => {
            const donePct = pesertaStats.total > 0 ? Math.round((pesertaStats.done / pesertaStats.total) * 100) : 0;
            const workPct = pesertaStats.total > 0 ? Math.round((pesertaStats.working / pesertaStats.total) * 100) : 0;
            const idlePct = Math.max(0, 100 - donePct - workPct);

            return (
              <div className="space-y-4">
                {/* 4 Jewel KPI Cards */}
                <div className="cbt-fade-up cbt-stagger-1 grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                  <div className="relative overflow-hidden rounded-2xl border border-indigo-200/80 bg-gradient-to-br from-indigo-50/90 via-white to-blue-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
                    <div className="h-1.5 w-full bg-gradient-to-r from-indigo-500 to-blue-600" />
                    <div className="p-4 flex items-center gap-3.5">
                      <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-indigo-500 to-blue-600 text-white flex items-center justify-center shadow-sm shadow-indigo-200 shrink-0">
                        <Users className="w-5 h-5" />
                      </div>
                      <div className="min-w-0">
                        <div className="text-2xl font-extrabold font-mono tabular-nums text-indigo-900 leading-none">
                          {pesertaStats.total}
                        </div>
                        <div className="text-xs font-semibold text-slate-600 mt-1">Total Peserta</div>
                      </div>
                    </div>
                  </div>

                  <div className="relative overflow-hidden rounded-2xl border border-amber-200/80 bg-gradient-to-br from-amber-50/90 via-white to-orange-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
                    <div className="h-1.5 w-full bg-gradient-to-r from-amber-400 to-orange-500" />
                    <div className="p-4 flex items-center gap-3.5">
                      <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-sm shadow-amber-200 shrink-0">
                        <Activity className="w-5 h-5" />
                      </div>
                      <div className="min-w-0">
                        <div className="text-2xl font-extrabold font-mono tabular-nums text-amber-900 leading-none">
                          {pesertaStats.working}
                        </div>
                        <div className="text-xs font-semibold text-slate-600 mt-1">Mengerjakan</div>
                      </div>
                    </div>
                  </div>

                  <div className="relative overflow-hidden rounded-2xl border border-emerald-200/80 bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/50 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
                    <div className="h-1.5 w-full bg-gradient-to-r from-emerald-500 to-teal-500" />
                    <div className="p-4 flex items-center gap-3.5">
                      <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-sm shadow-emerald-200 shrink-0">
                        <CheckCircle2 className="w-5 h-5" />
                      </div>
                      <div className="min-w-0">
                        <div className="text-2xl font-extrabold font-mono tabular-nums text-emerald-900 leading-none">
                          {pesertaStats.done}
                        </div>
                        <div className="text-xs font-semibold text-slate-600 mt-1">Selesai</div>
                      </div>
                    </div>
                  </div>

                  <div className="relative overflow-hidden rounded-2xl border border-sky-200/80 bg-gradient-to-br from-sky-50/90 via-white to-slate-50/70 shadow-xs hover:-translate-y-0.5 hover:shadow-md transition-all">
                    <div className="h-1.5 w-full bg-gradient-to-r from-sky-400 to-slate-400" />
                    <div className="p-4 flex items-center gap-3.5">
                      <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-500 to-slate-600 text-white flex items-center justify-center shadow-sm shadow-sky-200 shrink-0">
                        <Clock className="w-5 h-5" />
                      </div>
                      <div className="min-w-0">
                        <div className="text-2xl font-extrabold font-mono tabular-nums text-slate-800 leading-none">
                          {pesertaStats.idle}
                        </div>
                        <div className="text-xs font-semibold text-slate-600 mt-1">Belum Ujian</div>
                      </div>
                    </div>
                  </div>
                </div>

                {/* Filter & Distribusi Card */}
                <div className="cbt-fade-up cbt-stagger-2 relative overflow-hidden bg-white border border-blue-100/90 rounded-3xl shadow-sm">
                  <div aria-hidden="true" className="h-1.5 w-full bg-gradient-to-r from-cyan-500 via-blue-500 to-emerald-500" />
                  <div className="p-4 sm:p-5 space-y-3.5">
                    <div className="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                      <div className="flex flex-wrap items-center gap-2.5">
                        <div className="flex items-center gap-2">
                          <label className="text-xs font-bold text-slate-700">Tingkat</label>
                          <select
                            value={activePesertaTingkat}
                            onChange={(e) => {
                              const nextLvl = e.target.value;
                              setPesertaTingkat(nextLvl);
                              const nextClasses = kelas.filter((k) => getClassTingkat(k) === nextLvl);
                              setPesertaKelas(nextClasses[0]?.XKodeKelas || '');
                            }}
                            className="bg-cyan-50/40 focus:bg-white border border-cyan-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 outline-none transition-all"
                          >
                            {pesertaTingkatList.length === 0 && (
                              <option value="" disabled>
                                Belum ada tingkat
                              </option>
                            )}
                            {pesertaTingkatList.map((lvl) => (
                              <option key={lvl} value={lvl}>
                                {lvl}
                              </option>
                            ))}
                          </select>
                        </div>

                        <div className="flex items-center gap-2">
                          <label className="text-xs font-bold text-slate-700">Kelas</label>
                          <select
                            value={activePesertaKelas}
                            onChange={(e) => setPesertaKelas(e.target.value)}
                            className="bg-cyan-50/40 focus:bg-white border border-cyan-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 outline-none transition-all"
                          >
                            {pesertaKelasOptions.length === 0 && (
                              <option value="" disabled>
                                Belum ada kelas
                              </option>
                            )}
                            {pesertaKelasOptions.map((k) => (
                              <option key={k.Urut} value={k.XKodeKelas}>
                                {k.XNamaKelas || k.XKodeKelas}
                              </option>
                            ))}
                          </select>
                        </div>

                        <div className="inline-flex flex-wrap items-center p-1 rounded-xl bg-slate-100/90 border border-slate-200/80 gap-1">
                          {(
                            [
                              { key: 'ALL', label: 'Semua', active: 'from-blue-600 to-indigo-600' },
                              { key: 'Mengerjakan', label: 'Mengerjakan', active: 'from-amber-500 to-orange-500' },
                              { key: 'Selesai', label: 'Selesai', active: 'from-emerald-500 to-teal-600' },
                              { key: 'Belum Ujian', label: 'Belum Ujian', active: 'from-slate-500 to-slate-700' },
                            ] as const
                          ).map((opt) => {
                            const active = pesertaStatusFilter === opt.key;
                            return (
                              <button
                                key={opt.key}
                                type="button"
                                onClick={() => setPesertaStatusFilter(opt.key)}
                                className={`px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer ${
                                  active
                                    ? `bg-gradient-to-r ${opt.active} text-white shadow-xs`
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-white/70'
                                }`}
                              >
                                {opt.label}
                              </button>
                            );
                          })}
                        </div>
                      </div>

                      <div className="relative w-full xl:w-72">
                        <Search className="w-4 h-4 text-blue-500 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                          type="text"
                          value={pesertaSearch}
                          onChange={(e) => setPesertaSearch(e.target.value)}
                          placeholder="Cari nama, no. ujian, token..."
                          className="w-full pl-9 pr-3.5 py-2 text-xs font-medium border border-blue-200 rounded-xl bg-sky-50/30 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        />
                      </div>
                    </div>

                    {/* Stacked Progress Distribution Bar */}
                    {pesertaStats.total > 0 && (
                      <div className="space-y-1.5 pt-1">
                        <div className="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden flex">
                          {donePct > 0 && (
                            <div
                              className="cbt-bar-grow h-full bg-gradient-to-r from-emerald-500 to-teal-500"
                              style={{ width: `${donePct}%` }}
                              title={`Selesai: ${pesertaStats.done} (${donePct}%)`}
                            />
                          )}
                          {workPct > 0 && (
                            <div
                              className="cbt-bar-grow h-full bg-gradient-to-r from-amber-400 to-orange-500"
                              style={{ width: `${workPct}%` }}
                              title={`Mengerjakan: ${pesertaStats.working} (${workPct}%)`}
                            />
                          )}
                          {idlePct > 0 && (
                            <div
                              className="h-full bg-slate-200"
                              style={{ width: `${idlePct}%` }}
                              title={`Belum Ujian: ${pesertaStats.idle}`}
                            />
                          )}
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2 text-[11px] font-medium text-slate-600">
                          <span className="inline-flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span className="inline-flex items-center gap-1.5">
                              <span className="w-2.5 h-2.5 rounded-full bg-emerald-500" />
                              Selesai <strong className="font-mono tabular-nums text-emerald-700">{donePct}%</strong>
                            </span>
                            <span className="inline-flex items-center gap-1.5">
                              <span className="w-2.5 h-2.5 rounded-full bg-amber-500" />
                              Mengerjakan <strong className="font-mono tabular-nums text-amber-700">{workPct}%</strong>
                            </span>
                            <span className="inline-flex items-center gap-1.5">
                              <span className="w-2.5 h-2.5 rounded-full bg-slate-300" />
                              Belum Ujian <strong className="font-mono tabular-nums text-slate-700">{pesertaStats.idle}</strong>
                            </span>
                          </span>
                          <span className="font-mono tabular-nums text-slate-500">
                            Menampilkan <strong className="text-blue-700">{pesertaFilteredRows.length}</strong> / {pesertaStats.total} peserta
                            {activePesertaKelas ? ` · ${activePesertaKelas}` : ''}
                          </span>
                        </div>
                      </div>
                    )}
                  </div>
                </div>

                {/* Colorful Table Card */}
                <div className="cbt-fade-up cbt-stagger-3 relative overflow-hidden bg-white border border-blue-100/90 rounded-3xl shadow-sm">
                  <div aria-hidden="true" className="h-1.5 w-full bg-gradient-to-r from-blue-500 via-cyan-500 to-teal-500" />
                  <div className="p-4 sm:p-5">
                    <div className="overflow-x-auto border border-blue-100 rounded-2xl bg-white">
                      <table className="w-full text-sm text-left border-collapse">
                        <thead>
                          <tr className="bg-gradient-to-r from-cyan-600 via-blue-600 to-indigo-600 text-white text-xs font-bold">
                            <th className="px-4 py-3 whitespace-nowrap">No. Ujian</th>
                            <th className="px-4 py-3 whitespace-nowrap">Nama Peserta</th>
                            <th className="px-3 py-3 whitespace-nowrap">Kelas</th>
                            <th className="px-3 py-3 whitespace-nowrap">Soal</th>
                            <th className="px-3 py-3 whitespace-nowrap">Token</th>
                            <th className="px-3 py-3 whitespace-nowrap">Progres</th>
                            <th className="px-3 py-3 whitespace-nowrap">Status</th>
                            <th className="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                          </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 text-xs">
                          {pesertaFilteredRows.length === 0 ? (
                            <tr>
                              <td colSpan={8} className="px-4 py-12 text-center text-sm text-slate-500">
                                Belum ada data peserta yang sesuai untuk filter ini.
                              </td>
                            </tr>
                          ) : (
                            pesertaFilteredRows.map(({ student, attempt, status, progress, pct, token, soal }) => {
                              const rowCls =
                                status === 'Mengerjakan'
                                  ? 'bg-amber-50/45 hover:bg-amber-50/85 transition-colors'
                                  : status === 'Selesai'
                                  ? 'bg-emerald-50/45 hover:bg-emerald-50/85 transition-colors'
                                  : 'even:bg-slate-50/45 hover:bg-sky-50/55 transition-colors';
                              const barColor =
                                status === 'Selesai'
                                  ? 'from-emerald-500 to-teal-500'
                                  : 'from-amber-400 to-orange-500';
                              return (
                                <tr key={student.Urut} className={rowCls}>
                                  <td className="px-4 py-3 font-mono text-xs font-extrabold text-indigo-700 tabular-nums whitespace-nowrap">
                                    {student.XNomerUjian}
                                  </td>
                                  <td className="px-4 py-3">
                                    <div className="flex items-center gap-2.5">
                                      <span
                                        className={`w-2.5 h-2.5 rounded-full shrink-0 ${
                                          status === 'Selesai'
                                            ? 'bg-emerald-500'
                                            : status === 'Mengerjakan'
                                            ? 'bg-amber-500'
                                            : 'bg-slate-300'
                                        }`}
                                      />
                                      <span className="font-bold text-slate-900">{student.XNamaSiswa}</span>
                                    </div>
                                  </td>
                                  <td className="px-3 py-3 text-slate-700 font-semibold whitespace-nowrap">
                                    {student.XKodeKelas || '-'}
                                  </td>
                                  <td className="px-3 py-3 font-mono text-slate-600 whitespace-nowrap">
                                    {soal || '-'}
                                  </td>
                                  <td className="px-3 py-3 whitespace-nowrap">
                                    {token && token !== '-' ? (
                                      <span className="inline-flex items-center px-2 py-0.5 rounded-lg bg-amber-100/80 border border-amber-200 font-mono text-[11px] font-extrabold text-amber-900 tracking-wider tabular-nums">
                                        {token}
                                      </span>
                                    ) : (
                                      <span className="text-slate-400">-</span>
                                    )}
                                  </td>
                                  <td className="px-3 py-3 whitespace-nowrap">
                                    {attempt ? (
                                      <div className="w-24 space-y-1">
                                        <div className="flex items-center justify-between text-[11px] font-mono tabular-nums">
                                          <strong className="text-slate-800">{progress}</strong>
                                          <span className="text-slate-500">{pct}%</span>
                                        </div>
                                        <div className="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                                          <div
                                            className={`h-full rounded-full bg-gradient-to-r ${barColor}`}
                                            style={{ width: `${pct}%` }}
                                          />
                                        </div>
                                      </div>
                                    ) : (
                                      <span className="text-slate-400 font-mono">-</span>
                                    )}
                                  </td>
                                  <td className="px-3 py-3 whitespace-nowrap">
                                    <span
                                      className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold border ${
                                        status === 'Mengerjakan'
                                          ? 'bg-gradient-to-r from-amber-50 to-orange-50 text-amber-800 border-amber-200'
                                          : status === 'Selesai'
                                          ? 'bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-800 border-emerald-200'
                                          : 'bg-slate-100/90 text-slate-500 border-slate-200'
                                      }`}
                                    >
                                      {status === 'Selesai' && <CheckCircle2 className="w-3 h-3 text-emerald-600" />}
                                      {status === 'Mengerjakan' && <Activity className="w-3 h-3 text-amber-600" />}
                                      {status === 'Belum Ujian' && <Clock className="w-3 h-3 text-slate-400" />}
                                      {status}
                                    </span>
                                  </td>
                                  <td className="px-4 py-3 text-right whitespace-nowrap">
                                    <div className="inline-flex items-center gap-1.5">
                                      {attempt && attempt.XStatusUjian === '1' && (
                                        <button
                                          type="button"
                                          onClick={async () => {
                                            await apiFetch(`/api/peserta/${attempt.Urut}/finish`, { method: 'POST' });
                                            await loadAll();
                                            flash(`Peserta ${student.XNomerUjian} diselesaikan.`);
                                          }}
                                          className="bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white text-[11px] font-bold px-3 py-1.5 rounded-lg shadow-xs whitespace-nowrap transition-all cursor-pointer"
                                        >
                                          Selesai
                                        </button>
                                      )}
                                      {attempt && (
                                        <button
                                          type="button"
                                          onClick={() =>
                                            setDeleteConfirm({
                                              title: 'Reset Sesi Peserta Ujian',
                                              itemName: `${student.XNamaSiswa} (${student.XNomerUjian} · Token ${attempt.XTokenUjian})`,
                                              message: 'Apakah Anda yakin ingin mereset status login / sesi peserta ujian ini?',
                                              warningText: 'Data sesi peserta yang sedang berlangsung akan dihapus sehingga peserta harus masuk kembali.',
                                              confirmLabel: 'Ya, Reset',
                                              onConfirm: async () => {
                                                await apiFetch(`/api/peserta/${attempt.Urut}/reset`, { method: 'POST' });
                                                await loadAll();
                                                flash(`Login peserta ${student.XNomerUjian} berhasil direset.`);
                                              },
                                            })
                                          }
                                          className="bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-700 border border-rose-200 text-[11px] font-bold px-3 py-1.5 rounded-lg whitespace-nowrap transition-all cursor-pointer"
                                        >
                                          Reset
                                        </button>
                                      )}
                                      {!attempt && (
                                        <span className="text-[11px] text-slate-400 italic">Belum mulai</span>
                                      )}
                                    </div>
                                  </td>
                                </tr>
                              );
                            })
                          )}
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
            );
          })()}

          {/* CETAK & ANALISA GROUP */}
          {(tab === 'cetak_kartu' ||
            tab === 'cetak_absen' ||
            tab === 'berita_acara' ||
            tab === 'hasil_peserta' ||
            tab === 'analisa') && (
            <AdminPrintAndAnalisa
              tab={tab}
              school={school}
              stsSettings={stsSettings}
              loginLogoUrl={loginLogoUrl}
              activeAcademicYear={activeYear}
              kelas={kelas}
              mapel={mapel}
              siswa={siswa}
              paketsoal={paketsoal}
              ujian={ujian}
              nilai={nilai}
              onRefresh={loadAll}
            />
          )}
            </>
          )}
        </main>
      </div>

      {genNomerOpen && (() => {
        const compactCls = (raw: string) =>
          String(raw || 'UMUM')
            .toUpperCase()
            .replace(/\b(MERDEKA|KELAS|KLS|REGULER|UNGGULAN)\b/g, '')
            .replace(/[^A-Z0-9]/g, '') || 'UMUM';
        const targetList = siswa
          .filter(
            (s) =>
              genNomerForm.targetKelas === 'ALL' ||
              String(s.XKodeKelas || '').trim().toUpperCase() === genNomerForm.targetKelas.toUpperCase()
          )
          .sort((a, b) => {
            if (genNomerForm.sortBy === 'nama') {
              return String(a.XNamaSiswa || '').localeCompare(String(b.XNamaSiswa || ''), 'id', { numeric: true });
            }
            if (genNomerForm.sortBy === 'nis') {
              return String(a.XNIK || '').localeCompare(String(b.XNIK || ''), 'id', { numeric: true });
            }
            const ck = String(a.XKodeKelas || '').localeCompare(String(b.XKodeKelas || ''), 'id', { numeric: true });
            return ck !== 0
              ? ck
              : String(a.XNamaSiswa || '').localeCompare(String(b.XNamaSiswa || ''), 'id', { numeric: true });
          });
        const prefixVal = genNomerForm.prefix.trim().toUpperCase();
        const startVal = Math.max(1, Number(genNomerForm.startNumber) || 1);
        const digitVal = Math.max(2, Math.min(6, Number(genNomerForm.digits) || 3));
        const clsCounters = new Map<string, number>();
        let gSeq = startVal;
        const previewRows = targetList.slice(0, 3).map((stu) => {
          let code = '';
          if (genNomerForm.mode === 'per_kelas') {
            const kKey = String(stu.XKodeKelas || 'UMUM').trim().toUpperCase();
            const seq = clsCounters.get(kKey) ?? startVal;
            code = `${prefixVal}${compactCls(stu.XKodeKelas || 'UMUM')}-${String(seq).padStart(digitVal, '0')}`;
            clsCounters.set(kKey, seq + 1);
          } else {
            code = `${prefixVal}${String(gSeq).padStart(digitVal, '0')}`;
            gSeq++;
          }
          return { name: stu.XNamaSiswa, kelas: stu.XKodeKelas, code };
        });

        return (
          <div
            className="fixed inset-0 z-[110] bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4"
            onClick={(e) => {
              if (e.target === e.currentTarget && !genNomerLoading) setGenNomerOpen(false);
            }}
          >
            <form
              onSubmit={async (e) => {
                e.preventDefault();
                setGenNomerLoading(true);
                try {
                  const res = await apiFetch<{ ok?: boolean; updatedCount?: number }>('/api/siswa/generate-nomer', {
                    method: 'POST',
                    body: JSON.stringify(genNomerForm),
                  });
                  setGenNomerOpen(false);
                  await loadAll();
                  flash(`Nomor ujian berhasil dibuat untuk ${res.updatedCount ?? targetList.length} peserta.`);
                } catch (err: any) {
                  flash(err?.message || 'Gagal membuat nomor ujian.');
                } finally {
                  setGenNomerLoading(false);
                }
              }}
              className="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden"
            >
              <div className="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-3">
                <div>
                  <h3 className="text-base font-bold text-slate-900">Generate Nomor Ujian Peserta</h3>
                  <p className="text-xs text-slate-500 mt-0.5">
                    Buat nomor ujian otomatis secara seragam untuk seluruh peserta atau per kelas.
                  </p>
                </div>
                <button
                  type="button"
                  onClick={() => !genNomerLoading && setGenNomerOpen(false)}
                  className="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>

              <div className="p-6 space-y-4">
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                  <div>
                    <label className={labelCls}>Kelas Sasaran</label>
                    <select
                      value={genNomerForm.targetKelas}
                      onChange={(e) => setGenNomerForm({ ...genNomerForm, targetKelas: e.target.value })}
                      className={inputCls}
                    >
                      <option value="ALL">Semua Kelas ({siswa.length} peserta)</option>
                      {kelas.map((k) => {
                        const cnt = siswa.filter((s) => s.XKodeKelas === k.XKodeKelas).length;
                        return (
                          <option key={k.Urut} value={k.XKodeKelas}>
                            {k.XNamaKelas || k.XKodeKelas} ({cnt} peserta)
                          </option>
                        );
                      })}
                    </select>
                  </div>
                  <div>
                    <label className={labelCls}>Mode Penomoran</label>
                    <select
                      value={genNomerForm.mode}
                      onChange={(e) =>
                        setGenNomerForm({
                          ...genNomerForm,
                          mode: e.target.value === 'per_kelas' ? 'per_kelas' : 'global',
                        })
                      }
                      className={inputCls}
                    >
                      <option value="global">Urut Global (Prefix + No. Urut)</option>
                      <option value="per_kelas">Per Kelas (Reset tiap kelas)</option>
                    </select>
                  </div>
                  <div>
                    <label className={labelCls}>Awalan / Prefix</label>
                    <input
                      type="text"
                      value={genNomerForm.prefix}
                      onChange={(e) => setGenNomerForm({ ...genNomerForm, prefix: e.target.value.toUpperCase() })}
                      placeholder="U-26-"
                      className={`${inputCls} font-mono uppercase`}
                    />
                  </div>
                  <div>
                    <label className={labelCls}>Urutan Peserta</label>
                    <select
                      value={genNomerForm.sortBy}
                      onChange={(e) =>
                        setGenNomerForm({
                          ...genNomerForm,
                          sortBy: (e.target.value as 'kelas_nama' | 'nama' | 'nis') || 'kelas_nama',
                        })
                      }
                      className={inputCls}
                    >
                      <option value="kelas_nama">Kelas lalu Nama</option>
                      <option value="nama">Nama Peserta (A-Z)</option>
                      <option value="nis">NIS</option>
                    </select>
                  </div>
                  <div>
                    <label className={labelCls}>Nomor Awal</label>
                    <input
                      type="number"
                      min={1}
                      max={99999}
                      value={genNomerForm.startNumber}
                      onChange={(e) =>
                        setGenNomerForm({ ...genNomerForm, startNumber: Math.max(1, Number(e.target.value) || 1) })
                      }
                      className={`${inputCls} tabular-nums`}
                    />
                  </div>
                  <div>
                    <label className={labelCls}>Jumlah Digit Urut</label>
                    <select
                      value={genNomerForm.digits}
                      onChange={(e) => setGenNomerForm({ ...genNomerForm, digits: Number(e.target.value) || 3 })}
                      className={inputCls}
                    >
                      <option value={2}>2 Digit (01, 02)</option>
                      <option value={3}>3 Digit (001, 002)</option>
                      <option value={4}>4 Digit (0001, 0002)</option>
                    </select>
                  </div>
                </div>

                <div className="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2">
                  <div className="flex items-center justify-between text-xs">
                    <span className="font-semibold text-slate-700">Pratinjau Nomor Ujian</span>
                    <span className="text-indigo-700 font-semibold tabular-nums">
                      {targetList.length} peserta akan diperbarui
                    </span>
                  </div>
                  {previewRows.length === 0 ? (
                    <p className="text-xs text-slate-400">Tidak ada peserta pada kelas sasaran ini.</p>
                  ) : (
                    <div className="space-y-1.5">
                      {previewRows.map((p, idx) => (
                        <div key={idx} className="flex items-center justify-between gap-2 text-xs">
                          <span className="text-slate-700 truncate">
                            {p.name} <span className="text-slate-400">({p.kelas})</span>
                          </span>
                          <span className="font-mono font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md shrink-0 tabular-nums">
                            {p.code}
                          </span>
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              </div>

              <div className="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button
                  type="button"
                  onClick={() => !genNomerLoading && setGenNomerOpen(false)}
                  className="px-4 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-xl cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={genNomerLoading || targetList.length === 0}
                  className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs cursor-pointer disabled:opacity-50"
                >
                  {genNomerLoading ? <Loader2 className="w-3.5 h-3.5 animate-spin" /> : <Wand2 className="w-3.5 h-3.5" />}
                  <span>{genNomerLoading ? 'Memproses...' : 'Generate Sekarang'}</span>
                </button>
              </div>
            </form>
          </div>
        );
      })()}

      {editUjianModal && (() => {
        const editKelasOpts = kelas.filter((k) => getClassTingkat(k) === editUjianModal.tingkat);
        return (
          <div className="fixed inset-0 z-[110] bg-slate-900/45 backdrop-blur-[2px] flex items-center justify-center p-4">
            <form
              onSubmit={async (e) => {
                e.preventDefault();
                if (!editUjianModal.tingkat || editUjianModal.kelasCodes.length === 0) {
                  setEditUjianError(
                    editUjianModal.tingkat
                      ? `Pilih minimal satu kelas pada tingkat ${editUjianModal.tingkat}.`
                      : 'Pilih minimal satu kelas sasaran.'
                  );
                  return;
                }
                const startDate = editUjianModal.XTglUjian || getLocalTodayIso();
                const startTime = toTimeHmsVal(editUjianModal.XJamUjian, '07:00:00');
                const endDate = editUjianModal.XTglSelesai || startDate;
                const endTime = toTimeHmsVal(editUjianModal.XBatasMasuk, '23:59:00');
                if (`${endDate} ${endTime}` < `${startDate} ${startTime}`) {
                  setEditUjianError(
                    'Tanggal dan waktu akhir tidak boleh lebih awal dari tanggal dan waktu mulai.'
                  );
                  return;
                }
                setEditUjianSaving(true);
                setEditUjianError('');
                try {
                  await apiFetch(`/api/ujian/${editUjianModal.Urut}`, {
                    method: 'PUT',
                    body: JSON.stringify({
                      XKodeUjian: editUjianModal.XKodeUjian,
                      XTglUjian: startDate,
                      XJamUjian: startTime,
                      XTglSelesai: endDate,
                      XBatasMasuk: endTime,
                      XLamaUjian: editUjianModal.XLamaUjian,
                      XSesi: editUjianModal.XSesi,
                      XHpSleep2Mnt: editUjianModal.XHpSleep2Mnt,
                      XLevel: editUjianModal.tingkat,
                      XKodeKelas: editUjianModal.kelasCodes.join(', '),
                    }),
                  });
                  setEditUjianModal(null);
                  await loadAll();
                  flash('Jadwal ujian berhasil diperbarui.');
                } catch (err: any) {
                  setEditUjianError(err?.message || 'Gagal memperbarui jadwal ujian.');
                } finally {
                  setEditUjianSaving(false);
                }
              }}
              className="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-xl w-full max-h-[90vh] flex flex-col overflow-hidden"
            >
              <div className="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h4 className="font-bold text-base text-slate-900">
                  Edit Jadwal Ujian ({editUjianModal.XKodeSoal})
                </h4>
                <button
                  type="button"
                  onClick={() => !editUjianSaving && setEditUjianModal(null)}
                  className="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
              <div className="p-6 overflow-y-auto space-y-4">
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">Tanggal Mulai</label>
                    <DateInput
                      value={editUjianModal.XTglUjian}
                      onChange={(e) => {
                        const nextStart = e.target.value;
                        setEditUjianError('');
                        setEditUjianModal((prev) =>
                          prev
                            ? {
                                ...prev,
                                XTglUjian: nextStart,
                                XTglSelesai:
                                  !prev.XTglSelesai ||
                                  prev.XTglSelesai === prev.XTglUjian ||
                                  prev.XTglSelesai < nextStart
                                    ? nextStart
                                    : prev.XTglSelesai,
                              }
                            : null
                        );
                      }}
                      className={`${inputCls} tabular-nums`}
                      required
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">Waktu Mulai</label>
                    <input
                      type="time"
                      value={editUjianModal.XJamUjian}
                      onChange={(e) => {
                        setEditUjianError('');
                        setEditUjianModal((prev) => (prev ? { ...prev, XJamUjian: e.target.value } : null));
                      }}
                      className={`${inputCls} tabular-nums`}
                      required
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">Tanggal Akhir</label>
                    <DateInput
                      min={editUjianModal.XTglUjian || undefined}
                      value={editUjianModal.XTglSelesai}
                      onChange={(e) => {
                        setEditUjianError('');
                        setEditUjianModal((prev) => (prev ? { ...prev, XTglSelesai: e.target.value } : null));
                      }}
                      className={`${inputCls} tabular-nums`}
                      required
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">Waktu Akhir</label>
                    <input
                      type="time"
                      value={editUjianModal.XBatasMasuk}
                      onChange={(e) => {
                        setEditUjianError('');
                        setEditUjianModal((prev) => (prev ? { ...prev, XBatasMasuk: e.target.value } : null));
                      }}
                      className={`${inputCls} tabular-nums`}
                      required
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">Durasi</label>
                    <input
                      type="text"
                      value={editUjianModal.XLamaUjian}
                      onChange={(e) =>
                        setEditUjianModal((prev) => (prev ? { ...prev, XLamaUjian: e.target.value } : null))
                      }
                      className={`${inputCls} font-mono tabular-nums`}
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">Tingkat Kelas</label>
                    <select
                      value={editUjianModal.tingkat}
                      onChange={(e) => {
                        const lvl = e.target.value;
                        setEditUjianError('');
                        setEditUjianModal((prev) =>
                          prev ? { ...prev, tingkat: lvl, kelasCodes: [] } : null
                        );
                      }}
                      className={inputCls}
                    >
                      {pesertaTingkatList.length === 0 ? (
                        <option value="" disabled>
                          Belum ada tingkat
                        </option>
                      ) : (
                        pesertaTingkatList.map((lvl) => (
                          <option key={lvl} value={lvl}>
                            {lvl}
                          </option>
                        ))
                      )}
                    </select>
                  </div>
                </div>

                <div>
                  <div className="flex items-center justify-between gap-2 mb-1.5">
                    <label className="block text-xs font-medium text-slate-600">
                      Kelas Sasaran ({editUjianModal.kelasCodes.length} dipilih)
                    </label>
                    {editKelasOpts.length > 0 && (
                      <div className="flex items-center gap-3 text-[11px] font-semibold">
                        <button
                          type="button"
                          onClick={() => {
                            setEditUjianError('');
                            setEditUjianModal((prev) =>
                              prev ? { ...prev, kelasCodes: editKelasOpts.map((k) => k.XKodeKelas) } : null
                            );
                          }}
                          className="text-indigo-600 hover:text-indigo-700 cursor-pointer"
                        >
                          Pilih Semua ({editUjianModal.tingkat})
                        </button>
                        <button
                          type="button"
                          onClick={() =>
                            setEditUjianModal((prev) => (prev ? { ...prev, kelasCodes: [] } : null))
                          }
                          className="text-slate-500 hover:text-rose-600 cursor-pointer"
                        >
                          Reset
                        </button>
                      </div>
                    )}
                  </div>
                  <div className="grid grid-cols-2 sm:grid-cols-3 gap-1.5 max-h-44 overflow-y-auto p-2 bg-slate-50 border border-slate-200 rounded-xl">
                    {editKelasOpts.length === 0 ? (
                      <div className="col-span-full text-xs text-slate-400 text-center py-2">
                        Belum ada kelas pada tingkat ini
                      </div>
                    ) : (
                      editKelasOpts.map((k) => {
                        const checked = editUjianModal.kelasCodes.includes(k.XKodeKelas);
                        return (
                          <label
                            key={k.Urut}
                            className={`flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs cursor-pointer transition-colors ${
                              checked
                                ? 'bg-indigo-50 text-indigo-800 font-semibold border border-indigo-200/80'
                                : 'bg-white text-slate-700 border border-slate-200/70 hover:bg-slate-50'
                            }`}
                          >
                            <input
                              type="checkbox"
                              checked={checked}
                              onChange={(ev) => {
                                const on = ev.target.checked;
                                setEditUjianError('');
                                setEditUjianModal((prev) =>
                                  prev
                                    ? {
                                        ...prev,
                                        kelasCodes: on
                                          ? Array.from(new Set([...prev.kelasCodes, k.XKodeKelas]))
                                          : prev.kelasCodes.filter((c) => c !== k.XKodeKelas),
                                      }
                                    : null
                                );
                              }}
                              className="accent-indigo-600 rounded"
                            />
                            <span className="truncate">{k.XNamaKelas || k.XKodeKelas}</span>
                          </label>
                        );
                      })
                    )}
                  </div>
                </div>

                <div className="rounded-xl bg-teal-50/70 border border-teal-200/80 px-3.5 py-2.5">
                  <label className="flex items-start gap-2.5 cursor-pointer text-xs text-slate-800">
                    <input
                      type="checkbox"
                      checked={editUjianModal.XHpSleep2Mnt !== 'T'}
                      onChange={(ev) =>
                        setEditUjianModal((prev) =>
                          prev ? { ...prev, XHpSleep2Mnt: ev.target.checked ? 'Y' : 'T' } : null
                        )
                      }
                      className="mt-0.5 accent-teal-600 rounded"
                    />
                    <span>
                      <strong className="font-semibold text-teal-900">Mode HP Sleep 2 Menit (maks. 3 kali)</strong>
                      <span className="block text-[11px] text-slate-600 mt-0.5">
                        Saat aktif, layar HP mati sebentar (&le; 120 detik) menampilkan tombol Lanjutkan Ujian. Jika dinonaktifkan, layar mati langsung menutup ujian.
                      </span>
                    </span>
                  </label>
                </div>

                {editUjianError && (
                  <p className="text-xs font-medium text-rose-600">{editUjianError}</p>
                )}
              </div>
              <div className="flex justify-end gap-2 px-6 py-4 border-t border-slate-100 bg-slate-50/60">
                <button
                  type="button"
                  onClick={() => !editUjianSaving && setEditUjianModal(null)}
                  className="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={editUjianSaving}
                  className="px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl cursor-pointer disabled:opacity-50"
                >
                  {editUjianSaving ? 'Menyimpan...' : 'Simpan'}
                </button>
              </div>
            </form>
          </div>
        );
      })()}

      <ConfirmDeleteModal
        open={Boolean(deleteConfirm)}
        title={deleteConfirm?.title}
        itemName={deleteConfirm?.itemName}
        message={deleteConfirm?.message}
        warningText={deleteConfirm?.warningText}
        confirmLabel={deleteConfirm?.confirmLabel}
        loading={deletingAction}
        onCancel={() => {
          if (!deletingAction) setDeleteConfirm(null);
        }}
        onConfirm={async () => {
          if (!deleteConfirm) return;
          setDeletingAction(true);
          try {
            await deleteConfirm.onConfirm();
            setDeleteConfirm(null);
          } finally {
            setDeletingAction(false);
          }
        }}
      />
    </div>
  );
};
