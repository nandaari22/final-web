import {
  ArrowRight,
  Copy,
  Download,
  Edit3,
  FileSpreadsheet,
  FlaskConical,
  Layers,
  Lock,
  Plus,
  Sparkles,
  Trash2,
  UserCheck,
  Users,
  X,
} from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import * as XLSX from 'xlsx';
import { api } from '../api.ts';
import type { ClassRoom, SimClassRoom, SimStudent, Student, UserRole } from '../types.ts';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';

const STANDARD_GRADE_LEVELS = [
  'Simulasi VII',
  'Simulasi VIII',
  'Simulasi IX',
  'Simulasi X',
  'Simulasi XI',
  'Simulasi XII',
];

const SCENARIO_PRESETS = [
  'Uji Coba CBT',
  'Latihan Absensi',
  'Demo Kurikulum',
  'Simulasi Penilaian',
  'Salinan Data Asli',
  'Umum',
];

const CARD_PALETTES = [
  {
    strip: 'from-amber-400 via-orange-500 to-rose-500',
    badge: 'from-amber-500 to-orange-600 shadow-amber-500/25',
    bar: 'from-amber-500 to-orange-500',
    accentText: 'text-orange-700',
    btn: 'bg-orange-50 text-orange-700 border-orange-200/80 hover:bg-orange-100 hover:border-orange-300',
    ring: 'hover:border-orange-300/90 hover:shadow-orange-500/10',
  },
  {
    strip: 'from-fuchsia-500 via-purple-500 to-indigo-500',
    badge: 'from-fuchsia-500 to-purple-600 shadow-fuchsia-500/25',
    bar: 'from-fuchsia-500 to-purple-500',
    accentText: 'text-purple-700',
    btn: 'bg-purple-50 text-purple-700 border-purple-200/80 hover:bg-purple-100 hover:border-purple-300',
    ring: 'hover:border-purple-300/90 hover:shadow-purple-500/10',
  },
  {
    strip: 'from-sky-400 via-blue-500 to-indigo-500',
    badge: 'from-sky-500 to-blue-600 shadow-sky-500/25',
    bar: 'from-sky-500 to-blue-500',
    accentText: 'text-blue-700',
    btn: 'bg-sky-50 text-sky-700 border-sky-200/80 hover:bg-sky-100 hover:border-sky-300',
    ring: 'hover:border-sky-300/90 hover:shadow-sky-500/10',
  },
  {
    strip: 'from-emerald-400 via-teal-500 to-cyan-500',
    badge: 'from-emerald-500 to-teal-600 shadow-emerald-500/25',
    bar: 'from-emerald-500 to-teal-500',
    accentText: 'text-teal-700',
    btn: 'bg-emerald-50 text-emerald-700 border-emerald-200/80 hover:bg-emerald-100 hover:border-emerald-300',
    ring: 'hover:border-emerald-300/90 hover:shadow-emerald-500/10',
  },
  {
    strip: 'from-rose-400 via-pink-500 to-fuchsia-500',
    badge: 'from-rose-500 to-pink-600 shadow-rose-500/25',
    bar: 'from-rose-500 to-pink-500',
    accentText: 'text-rose-700',
    btn: 'bg-rose-50 text-rose-700 border-rose-200/80 hover:bg-rose-100 hover:border-rose-300',
    ring: 'hover:border-rose-300/90 hover:shadow-rose-500/10',
  },
  {
    strip: 'from-violet-500 via-indigo-500 to-sky-500',
    badge: 'from-violet-500 to-indigo-600 shadow-violet-500/25',
    bar: 'from-violet-500 to-indigo-500',
    accentText: 'text-indigo-700',
    btn: 'bg-indigo-50 text-indigo-700 border-indigo-200/80 hover:bg-indigo-100 hover:border-indigo-300',
    ring: 'hover:border-indigo-300/90 hover:shadow-indigo-500/10',
  },
];

function stripLeadingKelas(name: string): string {
  return name.replace(/^\s*kelas\s+/i, '').trim() || 'Simulasi';
}

function normalizeGradeOption(gradeLevel: string): string {
  const raw = gradeLevel.trim();
  if (!raw) return 'Simulasi VII';
  const mapped = raw.replace(/^\s*kelas\s+/i, 'Simulasi ').trim();
  return STANDARD_GRADE_LEVELS.includes(mapped) ? mapped : raw;
}

function getGradeBadgeLabel(gradeLevel: string, name: string): string {
  const short = gradeLevel.replace(/^\s*(?:kelas|simulasi)\s+/i, '').trim();
  if (short && short.length <= 4) return short;
  const firstToken = name.split(/[-\s]/)[0]?.trim() || 'SIM';
  return firstToken.slice(0, 4).toUpperCase();
}

interface SimClassesViewProps {
  simClasses: SimClassRoom[];
  simStudents: SimStudent[];
  realClasses: ClassRoom[];
  realStudents: Student[];
  activeAcademicYear?: string;
  role: UserRole;
  isAdmin: boolean;
  isReadOnlyRole?: boolean;
  onRefresh: () => Promise<void>;
  onSelectSimClassForStudents: (simClassId: string) => void;
}

export function SimClassesView({
  simClasses,
  simStudents,
  realClasses,
  realStudents,
  activeAcademicYear = '2026/2027',
  role,
  isAdmin,
  isReadOnlyRole = false,
  onRefresh,
  onSelectSimClassForStudents,
}: SimClassesViewProps) {
  const canWrite = !isReadOnlyRole && role !== 'siswa' && role !== 'sekretaris';
  const fileInputRef = useRef<HTMLInputElement | null>(null);

  const [gradeFilter, setGradeFilter] = useState('ALL');
  const [scenarioFilter, setScenarioFilter] = useState('ALL');
  const [notice, setNotice] = useState<{ text: string; isError?: boolean } | null>(null);
  const [busy, setBusy] = useState(false);

  // Modal Tambah/Edit
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<SimClassRoom | null>(null);
  const [form, setForm] = useState({
    name: '',
    gradeLevel: 'Simulasi VII',
    homeroomTeacher: '',
    academicYear: activeAcademicYear,
    capacity: 32,
    scenario: 'Uji Coba CBT',
    notes: '',
  });

  // Modal Generate
  const [genOpen, setGenOpen] = useState(false);
  const [genForm, setGenForm] = useState({
    count: 2,
    gradeLevel: 'Simulasi VII',
    academicYear: activeAcademicYear,
    scenario: 'Uji Coba CBT',
    prefix: 'Simulasi',
    capacity: 32,
    includeStudentsPerClass: 10,
  });

  // Modal Copy dari Asli
  const [copyOpen, setCopyOpen] = useState(false);
  const [copyIncludeStudents, setCopyIncludeStudents] = useState(true);
  const [copyScenario, setCopyScenario] = useState('Salinan Data Asli');

  // Confirm delete
  const [deleteTarget, setDeleteTarget] = useState<SimClassRoom | null>(null);
  const [deleteAllOpen, setDeleteAllOpen] = useState(false);

  const studentCounts = useMemo(() => {
    const map = new Map<string, number>();
    for (const s of simStudents) {
      if (s.status === 'Aktif') {
        map.set(s.classId, (map.get(s.classId) || 0) + 1);
      }
    }
    return map;
  }, [simStudents]);

  const totalByClass = useMemo(() => {
    const map = new Map<string, number>();
    for (const s of simStudents) {
      map.set(s.classId, (map.get(s.classId) || 0) + 1);
    }
    return map;
  }, [simStudents]);

  const scenarios = useMemo(() => {
    const set = new Set<string>();
    for (const c of simClasses) {
      if (c.scenario?.trim()) set.add(c.scenario.trim());
    }
    return Array.from(set).sort((a, b) => a.localeCompare(b, 'id'));
  }, [simClasses]);

  const gradeLevels = useMemo(() => {
    const set = new Set<string>();
    for (const c of simClasses) {
      if (c.gradeLevel?.trim()) set.add(c.gradeLevel.trim());
    }
    return Array.from(set).sort((a, b) => a.localeCompare(b, 'id'));
  }, [simClasses]);

  const filtered = useMemo(() => {
    return [...simClasses]
      .filter((c) => {
        if (gradeFilter !== 'ALL' && c.gradeLevel !== gradeFilter) return false;
        if (scenarioFilter !== 'ALL' && (c.scenario || '') !== scenarioFilter) return false;
        return true;
      })
      .sort((a, b) => a.name.localeCompare(b.name, 'id', { numeric: true }));
  }, [simClasses, gradeFilter, scenarioFilter]);

  const totalCapacity = useMemo(
    () => simClasses.reduce((acc, c) => acc + Math.max(0, Number(c.capacity) || 32), 0),
    [simClasses]
  );

  const occupancyPct = useMemo(() => {
    if (totalCapacity <= 0) return 0;
    return Math.min(100, Math.round((simStudents.length / totalCapacity) * 100));
  }, [simStudents.length, totalCapacity]);

  const genPreview = useMemo(() => {
    const count = Math.min(20, Math.max(1, Number(genForm.count) || 1));
    const perClass = Math.min(50, Math.max(0, Number(genForm.includeStudentsPerClass) || 0));
    const gradeShort = genForm.gradeLevel.replace(/^(?:Kelas|Simulasi)\s+/i, '').trim() || 'X';
    const prefix = genForm.prefix.trim() || 'Simulasi';
    const existing = new Set(simClasses.map((c) => c.name.trim().toLowerCase()));
    const classes: string[] = [];
    for (let i = 0; i < Math.min(count, 3); i++) {
      const letter = String.fromCharCode(65 + ((simClasses.length + i) % 26));
      let clsName = `${gradeShort}-${prefix} ${letter}`;
      let attempt = 1;
      while (existing.has(clsName.toLowerCase())) {
        attempt += 1;
        clsName = `${gradeShort}-${prefix} ${letter}${attempt}`;
      }
      existing.add(clsName.toLowerCase());
      classes.push(clsName);
    }
    const firstCls = classes[0] || `${gradeShort}-${prefix} A`;
    const stuBase = stripLeadingKelas(firstCls);
    return {
      count,
      perClass,
      classes,
      sampleStart: `${stuBase}-01`,
      sampleEnd: `${stuBase}-${String(perClass).padStart(2, '0')}`,
      totalNewStudents: count * perClass,
    };
  }, [genForm, simClasses]);

  function showNotice(text: string, isError = false) {
    setNotice({ text, isError });
    window.setTimeout(() => {
      setNotice((prev) => (prev?.text === text ? null : prev));
    }, 4500);
  }

  function openAddModal() {
    setEditing(null);
    setForm({
      name: '',
      gradeLevel: 'Simulasi VII',
      homeroomTeacher: '',
      academicYear: activeAcademicYear || '2026/2027',
      capacity: 32,
      scenario: 'Uji Coba CBT',
      notes: '',
    });
    setModalOpen(true);
  }

  function openEditModal(cls: SimClassRoom) {
    setEditing(cls);
    setForm({
      name: cls.name,
      gradeLevel: normalizeGradeOption(cls.gradeLevel || 'Simulasi VII'),
      homeroomTeacher: cls.homeroomTeacher || '',
      academicYear: cls.academicYear || activeAcademicYear || '2026/2027',
      capacity: cls.capacity || 32,
      scenario: cls.scenario || 'Uji Coba CBT',
      notes: cls.notes || '',
    });
    setModalOpen(true);
  }

  async function handleSave(e: React.FormEvent) {
    e.preventDefault();
    if (!form.name.trim()) {
      showNotice('Nama kelas simulasi wajib diisi.', true);
      return;
    }
    setBusy(true);
    try {
      if (editing) {
        await api.updateSimClass(editing.id, form);
        showNotice(`Kelas simulasi "${form.name}" berhasil diperbarui.`);
      } else {
        await api.createSimClass(form);
        showNotice(`Kelas simulasi "${form.name}" berhasil ditambahkan.`);
      }
      setModalOpen(false);
      await onRefresh();
    } catch (err) {
      showNotice(err instanceof Error ? err.message : 'Gagal menyimpan kelas simulasi.', true);
    } finally {
      setBusy(false);
    }
  }

  async function handleGenerate(e: React.FormEvent) {
    e.preventDefault();
    setBusy(true);
    try {
      const res = await api.generateSimClasses(genForm);
      setGenOpen(false);
      await onRefresh();
      showNotice(
        `Berhasil membuat ${res.createdClasses} kelas simulasi${
          res.createdStudents > 0 ? ` dan ${res.createdStudents} siswa simulasi otomatis` : ''
        }.`
      );
    } catch (err) {
      showNotice(err instanceof Error ? err.message : 'Gagal membuat kelas simulasi otomatis.', true);
    } finally {
      setBusy(false);
    }
  }

  async function handleCopyFromReal() {
    setBusy(true);
    try {
      const res = await api.copySimClassesFromReal({
        includeStudents: copyIncludeStudents,
        scenario: copyScenario,
      });
      setCopyOpen(false);
      await onRefresh();
      showNotice(
        `Berhasil menyalin ${res.createdClasses} kelas simulasi${
          copyIncludeStudents ? ` dan ${res.createdStudents} siswa simulasi` : ''
        } dari data asli.`
      );
    } catch (err) {
      showNotice(err instanceof Error ? err.message : 'Gagal menyalin data dari kelas asli.', true);
    } finally {
      setBusy(false);
    }
  }

  async function handleConfirmDelete() {
    if (!deleteTarget) return;
    setBusy(true);
    try {
      await api.deleteSimClass(deleteTarget.id);
      const name = deleteTarget.name;
      setDeleteTarget(null);
      await onRefresh();
      showNotice(`Kelas simulasi "${name}" beserta siswanya telah dihapus.`);
    } catch (err) {
      showNotice(err instanceof Error ? err.message : 'Gagal menghapus kelas simulasi.', true);
    } finally {
      setBusy(false);
    }
  }

  async function handleConfirmDeleteAll() {
    setBusy(true);
    try {
      const res = await api.deleteAllSimClasses();
      setDeleteAllOpen(false);
      await onRefresh();
      showNotice(`Seluruh data simulasi dibersihkan (${res.deletedCount} kelas simulasi dihapus).`);
    } catch (err) {
      showNotice(err instanceof Error ? err.message : 'Gagal menghapus semua kelas simulasi.', true);
    } finally {
      setBusy(false);
    }
  }

  function handleExportExcel() {
    const rows = simClasses.map((c, idx) => ({
      No: idx + 1,
      'Nama Kelas Simulasi': c.name,
      Tingkat: c.gradeLevel,
      'Wali Kelas Simulasi': c.homeroomTeacher || '-',
      'Tahun Ajaran': c.academicYear,
      Kapasitas: c.capacity,
      'Jumlah Siswa Simulasi': totalByClass.get(c.id) || 0,
      Skenario: c.scenario || '-',
      Catatan: c.notes || '-',
    }));
    const ws = XLSX.utils.json_to_sheet(
      rows.length
        ? rows
        : [
            {
              No: 1,
              'Nama Kelas Simulasi': 'VII-Simulasi A',
              Tingkat: 'Simulasi VII',
              'Wali Kelas Simulasi': 'Guru Simulasi, S.Pd.',
              'Tahun Ajaran': activeAcademicYear,
              Kapasitas: 32,
              'Jumlah Siswa Simulasi': 0,
              Skenario: 'Uji Coba CBT',
              Catatan: 'Contoh format impor',
            },
          ]
    );
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Kelas Simulasi');
    XLSX.writeFile(wb, `kelas_simulasi_${activeAcademicYear.replace(/\//g, '-')}.xlsx`);
  }

  async function handleImportFile(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setBusy(true);
    try {
      const buf = await file.arrayBuffer();
      const wb = XLSX.read(buf, { type: 'array' });
      const ws = wb.Sheets[wb.SheetNames[0]];
      const rows = XLSX.utils.sheet_to_json<Record<string, unknown>>(ws, { defval: '' });
      const records = rows
        .map((r) => {
          const name = String(
            r['Nama Kelas Simulasi'] ?? r['Nama Kelas'] ?? r['Kelas'] ?? r['name'] ?? ''
          ).trim();
          if (!name) return null;
          return {
            name,
            gradeLevel: String(r['Tingkat'] ?? r['gradeLevel'] ?? 'Simulasi VII').trim() || 'Simulasi VII',
            homeroomTeacher: String(
              r['Wali Kelas Simulasi'] ?? r['Wali Kelas'] ?? r['homeroomTeacher'] ?? ''
            ).trim(),
            academicYear:
              String(r['Tahun Ajaran'] ?? r['academicYear'] ?? activeAcademicYear).trim() ||
              activeAcademicYear,
            capacity: Number(r['Kapasitas'] ?? r['capacity'] ?? 32) || 32,
            scenario: String(r['Skenario'] ?? r['scenario'] ?? 'Uji Coba CBT').trim() || 'Uji Coba CBT',
            notes: String(r['Catatan'] ?? r['notes'] ?? '').trim(),
          };
        })
        .filter((x): x is NonNullable<typeof x> => x !== null);
      if (records.length === 0) {
        showNotice('Tidak ada baris kelas simulasi yang valid pada file Excel.', true);
        return;
      }
      const res = await api.importSimClassesBulk(records);
      await onRefresh();
      showNotice(
        `Berhasil mengimpor ${res.total} kelas simulasi (${res.createdCount} baru, ${res.updatedCount} diperbarui).`
      );
    } catch (err) {
      showNotice(err instanceof Error ? err.message : 'Gagal membaca file Excel.', true);
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="space-y-3">
      {/* Animated Hero Banner */}
      <section className="cbt-fade-up relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-600 cbt-animated-gradient px-4 py-3.5 sm:px-5 sm:py-4 text-white shadow-lg shadow-orange-500/20">
        <div className="pointer-events-none absolute -top-20 -right-16 h-56 w-56 rounded-full bg-white/20 blur-3xl cbt-float-orb" />
        <div className="pointer-events-none absolute -bottom-20 -left-14 h-48 w-48 rounded-full bg-rose-300/30 blur-3xl cbt-float-orb-reverse" />
        <div className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent -skew-x-12 cbt-shimmer-sweep" />

        <div className="relative flex flex-col gap-3">
          <div className="space-y-1 max-w-3xl">
            <div className="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-widest text-amber-50/95">
              <FlaskConical className="h-3.5 w-3.5 shrink-0" />
              <span>Sandbox Terisolasi · Aman dari Data Asli · TA {activeAcademicYear}</span>
            </div>
            <h1 className="font-display text-xl sm:text-2xl font-extrabold tracking-tight leading-tight">
              Kelas Simulasi
            </h1>
            <p className="text-xs sm:text-[13px] text-white/90 leading-snug">
              Rancang rombel percobaan untuk uji coba CBT, demo kurikulum, dan latihan administrasi tanpa mengubah Data Kelas maupun Data Siswa asli sekolah.
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-2 pt-2.5 border-t border-white/20">
            {canWrite ? (
              <>
                <button
                  type="button"
                  onClick={openAddModal}
                  className="inline-flex items-center justify-center gap-1.5 rounded-xl bg-white px-3 py-1.5 text-xs font-bold text-orange-700 shadow-sm transition-all duration-200 hover:bg-amber-50 hover:-translate-y-0.5 cursor-pointer whitespace-nowrap"
                >
                  <Plus className="h-3.5 w-3.5" />
                  Tambah Kelas
                </button>
                <button
                  type="button"
                  onClick={() => setGenOpen(true)}
                  className="inline-flex items-center justify-center gap-1.5 rounded-xl bg-amber-950/30 px-3 py-1.5 text-xs font-semibold text-white border border-white/30 backdrop-blur-sm transition-all duration-200 hover:bg-amber-950/45 hover:-translate-y-0.5 cursor-pointer whitespace-nowrap"
                >
                  <Sparkles className="h-3.5 w-3.5" />
                  Generate Otomatis
                </button>
                <button
                  type="button"
                  onClick={() => setCopyOpen(true)}
                  className="inline-flex items-center justify-center gap-1.5 rounded-xl bg-amber-950/30 px-3 py-1.5 text-xs font-semibold text-white border border-white/30 backdrop-blur-sm transition-all duration-200 hover:bg-amber-950/45 hover:-translate-y-0.5 cursor-pointer whitespace-nowrap"
                >
                  <Copy className="h-3.5 w-3.5" />
                  Salin dari Data Asli
                </button>
              </>
            ) : (
              <div className="inline-flex items-center gap-1.5 rounded-xl bg-white/20 px-3 py-1.5 text-xs font-semibold backdrop-blur-sm border border-white/25">
                <Lock className="h-3.5 w-3.5" />
                Mode Lihat Saja
              </div>
            )}
          </div>
        </div>
      </section>

      {/* Notice */}
      {notice && (
        <div
          className={`cbt-fade-up rounded-xl border px-3 py-2 text-xs font-medium flex items-center justify-between gap-2 ${
            notice.isError
              ? 'border-rose-200 bg-rose-50 text-rose-800'
              : 'border-emerald-200 bg-emerald-50 text-emerald-800'
          }`}
        >
          <span>{notice.text}</span>
          <button
            type="button"
            onClick={() => setNotice(null)}
            className="rounded-lg p-0.5 hover:bg-black/5 cursor-pointer"
          >
            <X className="h-3.5 w-3.5" />
          </button>
        </div>
      )}

      {/* Animated Jewel-Toned KPI Row */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
        <div className="cbt-fade-up cbt-stagger-1 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-orange-200">
          <div className="h-1 w-full bg-gradient-to-r from-amber-400 to-orange-500" />
          <div className="px-3.5 py-2.5 space-y-1.5">
            <div className="flex items-start justify-between gap-2">
              <div className="min-w-0">
                <p className="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Kelas Simulasi</p>
                <p className="text-2xl font-extrabold tabular-nums leading-tight text-orange-600">{simClasses.length}</p>
              </div>
              <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-sm shadow-orange-500/25">
                <FlaskConical className="h-4 w-4" />
              </div>
            </div>
            <p className="text-[11px] text-slate-500 truncate">Terpisah dari {realClasses.length} kelas asli</p>
            <div className="h-1 w-full overflow-hidden rounded-full bg-orange-100">
              <div
                className="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 cbt-bar-grow"
                style={{ width: `${simClasses.length > 0 ? Math.min(100, simClasses.length * 15) : 0}%` }}
              />
            </div>
          </div>
        </div>

        <div className="cbt-fade-up cbt-stagger-2 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-purple-200">
          <div className="h-1 w-full bg-gradient-to-r from-fuchsia-500 to-purple-600" />
          <div className="px-3.5 py-2.5 space-y-1.5">
            <div className="flex items-start justify-between gap-2">
              <div className="min-w-0">
                <p className="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Siswa Simulasi</p>
                <p className="text-2xl font-extrabold tabular-nums leading-tight text-purple-600">{simStudents.length}</p>
              </div>
              <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-fuchsia-500 to-purple-600 text-white shadow-sm shadow-purple-500/25">
                <Users className="h-4 w-4" />
              </div>
            </div>
            <p className="text-[11px] text-slate-500 truncate">Total peserta percobaan</p>
            <div className="h-1 w-full overflow-hidden rounded-full bg-purple-100">
              <div
                className="h-full rounded-full bg-gradient-to-r from-fuchsia-500 to-purple-600 cbt-bar-grow"
                style={{ width: `${occupancyPct}%` }}
              />
            </div>
          </div>
        </div>

        <div className="cbt-fade-up cbt-stagger-3 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-sky-200">
          <div className="h-1 w-full bg-gradient-to-r from-sky-400 to-blue-600" />
          <div className="px-3.5 py-2.5 space-y-1.5">
            <div className="flex items-start justify-between gap-2">
              <div className="min-w-0">
                <p className="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Total Kapasitas</p>
                <p className="text-2xl font-extrabold tabular-nums leading-tight text-sky-600">{totalCapacity}</p>
              </div>
              <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-sm shadow-sky-500/25">
                <UserCheck className="h-4 w-4" />
              </div>
            </div>
            <p className="text-[11px] text-slate-500 tabular-nums truncate">Terisi {occupancyPct}% dari kursi tersedia</p>
            <div className="h-1 w-full overflow-hidden rounded-full bg-sky-100">
              <div
                className="h-full rounded-full bg-gradient-to-r from-sky-400 to-blue-600 cbt-bar-grow"
                style={{ width: `${occupancyPct}%` }}
              />
            </div>
          </div>
        </div>

        <div className="cbt-fade-up cbt-stagger-4 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-emerald-200">
          <div className="h-1 w-full bg-gradient-to-r from-emerald-400 to-teal-500" />
          <div className="px-3.5 py-2.5 space-y-1.5">
            <div className="flex items-start justify-between gap-2">
              <div className="min-w-0">
                <p className="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Skenario Aktif</p>
                <p className="text-2xl font-extrabold tabular-nums leading-tight text-teal-600">{scenarios.length}</p>
              </div>
              <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm shadow-teal-500/25">
                <Layers className="h-4 w-4" />
              </div>
            </div>
            <p className="text-[11px] text-slate-500 truncate">Kelompok uji coba berbeda</p>
            <div className="h-1 w-full overflow-hidden rounded-full bg-emerald-100">
              <div
                className="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-500 cbt-bar-grow"
                style={{ width: `${scenarios.length > 0 ? Math.min(100, scenarios.length * 25) : 0}%` }}
              />
            </div>
          </div>
        </div>
      </div>

      {/* Filter & Action Toolbar */}
      <div className="cbt-fade-up cbt-stagger-2 rounded-xl border border-slate-200/80 bg-white px-3 py-2 shadow-sm flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
        <div className="flex flex-1 flex-wrap items-center gap-2">
          <select
            value={gradeFilter}
            onChange={(e) => setGradeFilter(e.target.value)}
            className="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 outline-none transition focus:border-orange-400"
          >
            <option value="ALL">Semua Tingkat</option>
            {gradeLevels.map((g) => (
              <option key={g} value={g}>{g}</option>
            ))}
          </select>
          <select
            value={scenarioFilter}
            onChange={(e) => setScenarioFilter(e.target.value)}
            className="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 outline-none transition focus:border-orange-400"
          >
            <option value="ALL">Semua Skenario</option>
            {scenarios.map((s) => (
              <option key={s} value={s}>{s}</option>
            ))}
          </select>
          <span className="text-[11px] font-medium text-slate-500 tabular-nums px-1">
            Menampilkan {filtered.length} dari {simClasses.length} kelas
          </span>
        </div>

        <div className="flex flex-wrap items-center gap-1.5">
          <button
            type="button"
            onClick={handleExportExcel}
            className="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50/70 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100 cursor-pointer"
          >
            <Download className="h-3.5 w-3.5" />
            Ekspor Excel
          </button>
          {canWrite && (
            <>
              <input
                ref={fileInputRef}
                type="file"
                accept=".xlsx,.xls,.csv"
                className="hidden"
                onChange={handleImportFile}
              />
              <button
                type="button"
                onClick={() => fileInputRef.current?.click()}
                disabled={busy}
                className="inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50/70 px-2.5 py-1.5 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 cursor-pointer disabled:opacity-50"
              >
                <FileSpreadsheet className="h-3.5 w-3.5" />
                Impor Excel
              </button>
            </>
          )}
          {simClasses.length > 0 && (
            isAdmin ? (
              <button
                type="button"
                onClick={() => setDeleteAllOpen(true)}
                className="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 cursor-pointer"
              >
                <Trash2 className="h-3.5 w-3.5" />
                Kosongkan Semua
              </button>
            ) : (
              <button
                type="button"
                disabled
                aria-disabled="true"
                title="Terkunci — hanya akun Administrator yang dapat menghapus"
                className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-400 cursor-not-allowed opacity-80"
              >
                <Lock className="h-3.5 w-3.5" />
                Kosongkan Semua
              </button>
            )
          )}
        </div>
      </div>

      {/* Cards Grid */}
      {filtered.length === 0 ? (
        <div className="cbt-fade-up rounded-2xl border border-dashed border-orange-300 bg-gradient-to-br from-amber-50/70 via-white to-rose-50/60 p-6 sm:p-8 text-center">
          <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-rose-500 text-white shadow-md shadow-orange-500/25">
            <FlaskConical className="h-6 w-6" />
          </div>
          <h3 className="mt-3 font-display text-lg font-bold text-slate-900">
            {simClasses.length === 0 ? 'Belum Ada Kelas Simulasi' : 'Tidak Ada Kelas yang Cocok'}
          </h3>
          <p className="mt-1.5 text-xs sm:text-sm text-slate-600 max-w-md mx-auto leading-relaxed">
            {simClasses.length === 0
              ? 'Mulai dengan menambah kelas manual, gunakan Generate Otomatis lengkap dengan siswa bernama mengikuti kelas (mis. simulasi A-01), atau salin dari Data Kelas asli.'
              : 'Ubah kata kunci pencarian atau filter tingkat dan skenario untuk melihat kelas simulasi lainnya.'}
          </p>
          {canWrite && simClasses.length === 0 && (
            <div className="mt-4 flex flex-wrap justify-center gap-2">
              <button
                type="button"
                onClick={() => setGenOpen(true)}
                className="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-rose-500 px-4 py-2 text-xs font-bold text-white shadow-sm shadow-orange-500/25 transition hover:-translate-y-0.5 hover:shadow-md cursor-pointer"
              >
                <Sparkles className="h-3.5 w-3.5" />
                Buat Cepat (Generate Otomatis)
              </button>
              <button
                type="button"
                onClick={openAddModal}
                className="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 cursor-pointer"
              >
                <Plus className="h-3.5 w-3.5" />
                Tambah Manual
              </button>
            </div>
          )}
        </div>
      ) : (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          {filtered.map((cls, idx) => {
            const palette = CARD_PALETTES[idx % CARD_PALETTES.length];
            const activeCount = studentCounts.get(cls.id) || 0;
            const totalCount = totalByClass.get(cls.id) || 0;
            const cap = Math.max(1, Number(cls.capacity) || 32);
            const pct = Math.min(100, Math.round((activeCount / cap) * 100));
            const staggerCls = idx < 4 ? `cbt-stagger-${idx + 1}` : 'cbt-stagger-4';
            return (
              <article
                key={cls.id}
                className={`cbt-fade-up ${staggerCls} group overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md ${palette.ring} flex flex-col`}
              >
                <div className={`h-1 w-full bg-gradient-to-r ${palette.strip}`} />
                <div className="p-3.5 flex-1 flex flex-col justify-between gap-2.5">
                  <div className="space-y-2.5">
                    <div className="flex items-start gap-2.5">
                      <div className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br ${palette.badge} text-white shadow-sm font-display text-[11px] font-extrabold tracking-tight transition-transform duration-200 group-hover:scale-105`}>
                        {getGradeBadgeLabel(cls.gradeLevel || '', cls.name)}
                      </div>
                      <div className="min-w-0 flex-1 leading-tight">
                        <h3 className="truncate font-display text-sm font-extrabold text-slate-900">
                          {cls.name}
                        </h3>
                        <p className={`mt-0.5 text-[11px] font-semibold ${palette.accentText} truncate`}>
                          {cls.gradeLevel} · TA {cls.academicYear}
                        </p>
                        <p className="mt-0.5 text-[10px] font-medium text-slate-500 truncate">
                          Skenario: {cls.scenario || 'Simulasi'}
                        </p>
                      </div>
                    </div>

                    <div className="rounded-lg bg-slate-50/90 border border-slate-100 px-2.5 py-1.5 text-[11px] space-y-1">
                      <div className="flex items-center justify-between gap-2">
                        <span className="text-slate-500 shrink-0">Wali Simulasi</span>
                        <span className="font-semibold text-slate-800 truncate">
                          {cls.homeroomTeacher || 'Belum ditentukan'}
                        </span>
                      </div>
                      {cls.notes && (
                        <p className="text-[10px] text-slate-500 line-clamp-2 pt-1 border-t border-slate-200/70">
                          {cls.notes}
                        </p>
                      )}
                    </div>

                    <div className="space-y-1">
                      <div className="flex items-center justify-between text-[11px] tabular-nums">
                        <span className="font-medium text-slate-600">
                          {activeCount} aktif · {totalCount} total siswa
                        </span>
                        <span className="font-bold text-slate-800">
                          {pct}% ({cap})
                        </span>
                      </div>
                      <div className="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                          className={`h-full rounded-full bg-gradient-to-r ${palette.bar} cbt-bar-grow`}
                          style={{ width: `${pct}%` }}
                        />
                      </div>
                    </div>
                  </div>

                  <div className="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                    <button
                      type="button"
                      onClick={() => onSelectSimClassForStudents(cls.id)}
                      className={`inline-flex items-center gap-1 rounded-lg border px-2.5 py-1 text-[11px] font-bold transition cursor-pointer ${palette.btn}`}
                    >
                      <Users className="h-3 w-3" />
                      <span>Siswa ({totalCount})</span>
                      <ArrowRight className="h-3 w-3 transition-transform group-hover:translate-x-0.5" />
                    </button>
                    {canWrite && (
                      <div className="flex items-center gap-0.5">
                        <button
                          type="button"
                          onClick={() => openEditModal(cls)}
                          className="rounded-lg p-1.5 text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600 cursor-pointer"
                          title="Edit Kelas Simulasi"
                        >
                          <Edit3 className="h-3.5 w-3.5" />
                        </button>
                        {isAdmin ? (
                          <button
                            type="button"
                            onClick={() => setDeleteTarget(cls)}
                            className="rounded-lg p-1.5 text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 cursor-pointer"
                            title="Hapus Kelas Simulasi"
                          >
                            <Trash2 className="h-3.5 w-3.5" />
                          </button>
                        ) : (
                          <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            title="Terkunci — hanya akun Administrator yang dapat menghapus"
                            className="rounded-lg p-1.5 text-slate-400 bg-slate-100 border border-slate-200 cursor-not-allowed opacity-75"
                          >
                            <Lock className="h-3.5 w-3.5" />
                          </button>
                        )}
                      </div>
                    )}
                  </div>
                </div>
              </article>
            );
          })}
        </div>
      )}

      {/* Modal Tambah / Edit */}
      {modalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-3 backdrop-blur-sm">
          <div className="cbt-fade-up w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div className="flex items-center justify-between gap-3 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 px-4 py-3 text-white">
              <div>
                <h2 className="font-display text-base font-extrabold">
                  {editing ? 'Edit Kelas Simulasi' : 'Tambah Kelas Simulasi'}
                </h2>
                <p className="text-[11px] text-white/85">Data tersimpan terpisah dari kelas asli sekolah.</p>
              </div>
              <button
                type="button"
                onClick={() => setModalOpen(false)}
                className="rounded-lg p-1 text-white/80 hover:bg-white/20 hover:text-white cursor-pointer"
              >
                <X className="h-4 w-4" />
              </button>
            </div>
            <form onSubmit={handleSave} className="p-4 space-y-3">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div className="sm:col-span-2">
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">
                    Nama Kelas Simulasi *
                  </label>
                  <input
                    required
                    value={form.name}
                    onChange={(e) => setForm((p) => ({ ...p, name: e.target.value }))}
                    placeholder="Contoh: kelas simulasi A"
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Tingkat</label>
                  <select
                    value={form.gradeLevel}
                    onChange={(e) => setForm((p) => ({ ...p, gradeLevel: e.target.value }))}
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500"
                  >
                    {STANDARD_GRADE_LEVELS.map((g) => (
                      <option key={g} value={g}>{g}</option>
                    ))}
                    {!STANDARD_GRADE_LEVELS.includes(form.gradeLevel) && form.gradeLevel && (
                      <option value={form.gradeLevel}>{form.gradeLevel}</option>
                    )}
                  </select>
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Kapasitas</label>
                  <input
                    type="number"
                    min={1}
                    max={80}
                    value={form.capacity}
                    onChange={(e) =>
                      setForm((p) => ({ ...p, capacity: Number(e.target.value) || 32 }))
                    }
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs tabular-nums outline-none focus:border-orange-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Tahun Ajaran</label>
                  <input
                    value={form.academicYear}
                    onChange={(e) => setForm((p) => ({ ...p, academicYear: e.target.value }))}
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Skenario</label>
                  <select
                    value={form.scenario}
                    onChange={(e) => setForm((p) => ({ ...p, scenario: e.target.value }))}
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500"
                  >
                    {SCENARIO_PRESETS.map((sc) => (
                      <option key={sc} value={sc}>{sc}</option>
                    ))}
                  </select>
                </div>
                <div className="sm:col-span-2">
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">
                    Wali Kelas Simulasi
                  </label>
                  <input
                    value={form.homeroomTeacher}
                    onChange={(e) => setForm((p) => ({ ...p, homeroomTeacher: e.target.value }))}
                    placeholder="Opsional"
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500"
                  />
                </div>
                <div className="sm:col-span-2">
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Catatan</label>
                  <textarea
                    rows={2}
                    value={form.notes}
                    onChange={(e) => setForm((p) => ({ ...p, notes: e.target.value }))}
                    placeholder="Keterangan singkat tujuan simulasi..."
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500"
                  />
                </div>
              </div>
              <div className="flex justify-end gap-2 pt-2.5 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setModalOpen(false)}
                  className="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={busy}
                  className="rounded-lg bg-gradient-to-r from-amber-500 to-rose-500 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95 disabled:opacity-50 cursor-pointer"
                >
                  {busy ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Tambahkan'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Modal Generate Otomatis */}
      {genOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-3 backdrop-blur-sm">
          <div className="cbt-fade-up w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div className="flex items-center justify-between bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 px-4 py-3 text-white">
              <div className="flex items-center gap-2">
                <Sparkles className="h-4 w-4" />
                <div>
                  <h2 className="font-display text-sm font-extrabold">
                    Generate Kelas Simulasi
                  </h2>
                  <p className="text-[11px] text-white/85">Kelas &amp; siswa otomatis mengikuti nama kelas.</p>
                </div>
              </div>
              <button
                type="button"
                onClick={() => setGenOpen(false)}
                className="rounded-lg p-1 text-white/80 hover:bg-white/20 hover:text-white cursor-pointer"
              >
                <X className="h-4 w-4" />
              </button>
            </div>
            <form onSubmit={handleGenerate} className="p-4 space-y-3">
              <div className="grid grid-cols-2 gap-2.5">
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Jumlah Kelas</label>
                  <input
                    type="number"
                    min={1}
                    max={20}
                    value={genForm.count}
                    onChange={(e) => setGenForm((p) => ({ ...p, count: Number(e.target.value) || 1 }))}
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs tabular-nums outline-none focus:border-orange-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Siswa / Kelas</label>
                  <input
                    type="number"
                    min={0}
                    max={50}
                    value={genForm.includeStudentsPerClass}
                    onChange={(e) =>
                      setGenForm((p) => ({
                        ...p,
                        includeStudentsPerClass: Math.max(0, Number(e.target.value) || 0),
                      }))
                    }
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs tabular-nums outline-none focus:border-orange-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Tingkat</label>
                  <select
                    value={genForm.gradeLevel}
                    onChange={(e) => setGenForm((p) => ({ ...p, gradeLevel: e.target.value }))}
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500"
                  >
                    {STANDARD_GRADE_LEVELS.map((g) => (
                      <option key={g} value={g}>{g}</option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Awalan Nama</label>
                  <input
                    value={genForm.prefix}
                    onChange={(e) => setGenForm((p) => ({ ...p, prefix: e.target.value }))}
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500"
                  />
                </div>
                <div className="col-span-2">
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Skenario</label>
                  <select
                    value={genForm.scenario}
                    onChange={(e) => setGenForm((p) => ({ ...p, scenario: e.target.value }))}
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-orange-500"
                  >
                    {SCENARIO_PRESETS.map((sc) => (
                      <option key={sc} value={sc}>{sc}</option>
                    ))}
                  </select>
                </div>
              </div>

              {/* Live Name Preview */}
              <div className="rounded-xl border border-orange-200/80 bg-gradient-to-br from-amber-50 to-rose-50/70 p-2.5 text-[11px] space-y-1">
                <p className="font-bold text-orange-800">
                  Pratinjau Penamaan Otomatis
                </p>
                <p className="text-slate-700">
                  Kelas: <span className="font-semibold text-slate-900">{genPreview.classes.join(', ')}{genPreview.count > 3 ? ', ...' : ''}</span>
                </p>
                {genPreview.perClass > 0 ? (
                  <p className="text-slate-700">
                    Nama siswa ({genPreview.totalNewStudents} total):{' '}
                    <span className="font-mono font-bold text-orange-700">
                      {genPreview.sampleStart}
                    </span>
                    {genPreview.perClass > 1 && (
                      <>
                        {' '}s.d.{' '}
                        <span className="font-mono font-bold text-orange-700">
                          {genPreview.sampleEnd}
                        </span>
                      </>
                    )}
                  </p>
                ) : (
                  <p className="text-slate-500">Hanya membuat kelas tanpa siswa dummy.</p>
                )}
              </div>

              <div className="flex justify-end gap-2 pt-2.5 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setGenOpen(false)}
                  className="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={busy}
                  className="rounded-lg bg-gradient-to-r from-amber-500 to-rose-500 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95 disabled:opacity-50 cursor-pointer"
                >
                  {busy ? 'Membuat...' : 'Generate Sekarang'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Modal Salin dari Data Asli */}
      {copyOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-3 backdrop-blur-sm">
          <div className="cbt-fade-up w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div className="flex items-center justify-between bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-3 text-white">
              <div className="flex items-center gap-2">
                <Copy className="h-4 w-4" />
                <div>
                  <h2 className="font-display text-sm font-extrabold">
                    Salin dari Data Kelas Asli
                  </h2>
                  <p className="text-[11px] text-white/85">Data asli sekolah tetap aman &amp; tidak berubah.</p>
                </div>
              </div>
              <button
                type="button"
                onClick={() => setCopyOpen(false)}
                className="rounded-lg p-1 text-white/80 hover:bg-white/20 hover:text-white cursor-pointer"
              >
                <X className="h-4 w-4" />
              </button>
            </div>
            <div className="p-4 space-y-3">
              <div className="rounded-xl border border-indigo-100 bg-indigo-50/60 p-2.5 text-[11px] text-slate-700 space-y-0.5">
                <p>
                  Ditemukan <strong className="tabular-nums text-indigo-700">{realClasses.length}</strong> kelas asli dan{' '}
                  <strong className="tabular-nums text-indigo-700">{realStudents.length}</strong> siswa asli.
                </p>
                <p>
                  Kelas hasil salinan diberi tanda <span className="font-mono font-semibold">(Simulasi)</span> dan NIS siswa diberi awalan <span className="font-mono font-semibold">SIM-</span>.
                </p>
              </div>
              <div>
                <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Label Skenario</label>
                <input
                  value={copyScenario}
                  onChange={(e) => setCopyScenario(e.target.value)}
                  className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-indigo-500"
                />
              </div>
              <label className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                <input
                  type="checkbox"
                  checked={copyIncludeStudents}
                  onChange={(e) => setCopyIncludeStudents(e.target.checked)}
                  className="h-4 w-4 rounded border-slate-300 text-indigo-600"
                />
                Ikut salin seluruh siswa dari kelas asli ke Siswa Simulasi
              </label>
              <div className="flex justify-end gap-2 pt-2.5 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setCopyOpen(false)}
                  className="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="button"
                  onClick={handleCopyFromReal}
                  disabled={busy || realClasses.length === 0}
                  className="rounded-lg bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95 disabled:opacity-50 cursor-pointer"
                >
                  {busy ? 'Menyalin...' : 'Salin Sekarang'}
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Confirm Delete */}
      <ConfirmDeleteModal
        open={Boolean(deleteTarget)}
        title="Hapus Kelas Simulasi?"
        message={
          deleteTarget
            ? `Kelas simulasi "${deleteTarget.name}" beserta seluruh siswa simulasi di dalamnya akan dihapus permanen.`
            : ''
        }
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleConfirmDelete}
        confirmLabel="Hapus Kelas Simulasi"
        loading={busy}
      />

      <ConfirmDeleteModal
        open={deleteAllOpen}
        title="Kosongkan Semua Data Simulasi?"
        message={`Tindakan ini menghapus seluruh ${simClasses.length} kelas simulasi dan ${simStudents.length} siswa simulasi. Data asli sekolah TIDAK terpengaruh.`}
        onCancel={() => setDeleteAllOpen(false)}
        onConfirm={handleConfirmDeleteAll}
        confirmLabel="Kosongkan Semua Simulasi"
        loading={busy}
      />
    </div>
  );
}
