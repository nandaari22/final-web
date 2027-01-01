import {
  Copy,
  Download,
  Edit3,
  FileSpreadsheet,
  FlaskConical,
  Lock,
  Plus,
  Sparkles,
  Trash2,
  UserCheck,
  UserCog,
  Users,
  X,
} from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import * as XLSX from 'xlsx';
import { api } from '../api.ts';
import type { ClassRoom, SimClassRoom, SimStudent, Student, UserRole } from '../types.ts';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';

function stripLeadingKelas(name: string): string {
  return name.replace(/^\s*kelas\s+/i, '').trim() || 'Simulasi';
}

function getInitials(name: string): string {
  const parts = name.trim().split(/[\s-]+/).filter(Boolean);
  if (parts.length === 0) return 'S';
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

interface SimStudentsViewProps {
  simClasses: SimClassRoom[];
  simStudents: SimStudent[];
  realClasses: ClassRoom[];
  realStudents: Student[];
  initialClassFilter?: string;
  role: UserRole;
  isAdmin: boolean;
  isReadOnlyRole?: boolean;
  onRefresh: () => Promise<void>;
  onGoToSimClasses: () => void;
}

export function SimStudentsView({
  simClasses,
  simStudents,
  realClasses,
  realStudents,
  initialClassFilter = 'ALL',
  role,
  isAdmin,
  isReadOnlyRole = false,
  onRefresh,
  onGoToSimClasses,
}: SimStudentsViewProps) {
  const canWrite = !isReadOnlyRole && role !== 'siswa' && role !== 'sekretaris';
  const fileInputRef = useRef<HTMLInputElement | null>(null);

  const [classFilter, setClassFilter] = useState<string>(initialClassFilter || 'ALL');
  const [genderFilter, setGenderFilter] = useState<'ALL' | 'L' | 'P'>('ALL');
  const [statusFilter, setStatusFilter] = useState<'ALL' | 'Aktif' | 'Pindah' | 'Lulus'>('ALL');
  const [notice, setNotice] = useState<{ text: string; isError?: boolean } | null>(null);
  const [busy, setBusy] = useState(false);

  // Modal Tambah/Edit
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<SimStudent | null>(null);
  const [form, setForm] = useState({
    nis: '',
    nisn: '',
    name: '',
    classId: '',
    gender: 'L' as 'L' | 'P',
    parentPhone: '-',
    status: 'Aktif' as 'Aktif' | 'Pindah' | 'Lulus',
    simNote: '',
  });

  // Modal Generate Dummy
  const [genOpen, setGenOpen] = useState(false);
  const [genClassId, setGenClassId] = useState('');
  const [genCount, setGenCount] = useState(10);
  const [genNote, setGenNote] = useState('Data dummy simulasi');

  // Modal Copy from Real
  const [copyOpen, setCopyOpen] = useState(false);
  const [copySourceClassId, setCopySourceClassId] = useState('ALL');
  const [copyTargetClassId, setCopyTargetClassId] = useState('');
  const [copyNote, setCopyNote] = useState('Salinan dari data siswa asli');

  // Confirm delete
  const [deleteTarget, setDeleteTarget] = useState<SimStudent | null>(null);
  const [deleteAllOpen, setDeleteAllOpen] = useState(false);

  const classMap = useMemo(() => {
    const map = new Map<string, SimClassRoom>();
    for (const c of simClasses) map.set(c.id, c);
    return map;
  }, [simClasses]);

  const filtered = useMemo(() => {
    return [...simStudents]
      .filter((s) => {
        if (classFilter !== 'ALL' && s.classId !== classFilter) return false;
        if (genderFilter !== 'ALL' && s.gender !== genderFilter) return false;
        if (statusFilter !== 'ALL' && s.status !== statusFilter) return false;
        return true;
      })
      .sort((a, b) => a.name.localeCompare(b.name, 'id', { numeric: true, sensitivity: 'base' }));
  }, [simStudents, classFilter, genderFilter, statusFilter]);

  const stats = useMemo(() => {
    let active = 0;
    let male = 0;
    let female = 0;
    for (const s of filtered) {
      if (s.status === 'Aktif') active += 1;
      if (s.gender === 'P') female += 1;
      else male += 1;
    }
    const total = filtered.length;
    return {
      total,
      active,
      male,
      female,
      activePct: total > 0 ? Math.round((active / total) * 100) : 0,
      malePct: total > 0 ? Math.round((male / total) * 100) : 0,
      femalePct: total > 0 ? Math.round((female / total) * 100) : 0,
      totalPct: simStudents.length > 0 ? Math.round((total / simStudents.length) * 100) : 0,
    };
  }, [filtered, simStudents.length]);

  const genPreviewNames = useMemo(() => {
    const cls = classMap.get(genClassId);
    if (!cls) return { className: '-', base: 'Simulasi', samples: [] as string[], last: '' };
    const base = stripLeadingKelas(cls.name);
    const existing = new Set(
      simStudents
        .filter((s) => s.classId === genClassId)
        .map((s) => s.name.trim().toLowerCase())
    );
    const count = Math.min(50, Math.max(1, Number(genCount) || 1));
    const generated: string[] = [];
    let seq = 1;
    for (let i = 0; i < count; i++) {
      let candidate = `${base}-${String(seq).padStart(2, '0')}`;
      while (existing.has(candidate.toLowerCase())) {
        seq += 1;
        candidate = `${base}-${String(seq).padStart(2, '0')}`;
      }
      existing.add(candidate.toLowerCase());
      generated.push(candidate);
      seq += 1;
    }
    return {
      className: cls.name,
      base,
      samples: generated.slice(0, 3),
      last: generated[generated.length - 1] || '',
      count: generated.length,
    };
  }, [genClassId, genCount, classMap, simStudents]);

  function showNotice(text: string, isError = false) {
    setNotice({ text, isError });
    window.setTimeout(() => {
      setNotice((prev) => (prev?.text === text ? null : prev));
    }, 4500);
  }

  function openAddModal() {
    if (simClasses.length === 0) {
      showNotice('Buat minimal 1 Kelas Simulasi terlebih dahulu.', true);
      return;
    }
    setEditing(null);
    const defaultClassId =
      classFilter !== 'ALL' && classMap.has(classFilter) ? classFilter : simClasses[0].id;
    const nextSeq = simStudents.length + 1;
    setForm({
      nis: `SIM-${String(nextSeq).padStart(4, '0')}`,
      nisn: '',
      name: '',
      classId: defaultClassId,
      gender: 'L',
      parentPhone: '-',
      status: 'Aktif',
      simNote: 'Peserta simulasi manual',
    });
    setModalOpen(true);
  }

  function openEditModal(stu: SimStudent) {
    setEditing(stu);
    setForm({
      nis: stu.nis,
      nisn: stu.nisn || '',
      name: stu.name,
      classId: stu.classId,
      gender: stu.gender,
      parentPhone: stu.parentPhone || '-',
      status: stu.status,
      simNote: stu.simNote || '',
    });
    setModalOpen(true);
  }

  function openGenModal() {
    if (simClasses.length === 0) {
      showNotice('Buat minimal 1 Kelas Simulasi terlebih dahulu.', true);
      return;
    }
    setGenClassId(classFilter !== 'ALL' && classMap.has(classFilter) ? classFilter : simClasses[0].id);
    setGenCount(10);
    setGenOpen(true);
  }

  function openCopyModal() {
    if (simClasses.length === 0) {
      showNotice('Buat minimal 1 Kelas Simulasi tujuan terlebih dahulu.', true);
      return;
    }
    setCopyTargetClassId(
      classFilter !== 'ALL' && classMap.has(classFilter) ? classFilter : simClasses[0].id
    );
    setCopySourceClassId('ALL');
    setCopyOpen(true);
  }

  async function handleSave(e: React.FormEvent) {
    e.preventDefault();
    if (!form.nis.trim() || !form.name.trim() || !form.classId) {
      showNotice('NIS, nama siswa, dan kelas simulasi wajib diisi.', true);
      return;
    }
    setBusy(true);
    try {
      if (editing) {
        await api.updateSimStudent(editing.id, form);
        showNotice(`Siswa simulasi "${form.name}" berhasil diperbarui.`);
      } else {
        await api.createSimStudent(form);
        showNotice(`Siswa simulasi "${form.name}" berhasil ditambahkan.`);
      }
      setModalOpen(false);
      await onRefresh();
    } catch (err) {
      showNotice(err instanceof Error ? err.message : 'Gagal menyimpan siswa simulasi.', true);
    } finally {
      setBusy(false);
    }
  }

  async function handleGenerate(e: React.FormEvent) {
    e.preventDefault();
    setBusy(true);
    try {
      const res = await api.generateSimStudents({
        classId: genClassId,
        count: genCount,
        simNote: genNote,
      });
      setGenOpen(false);
      await onRefresh();
      showNotice(
        `Berhasil menambahkan ${res.createdCount} siswa simulasi (${genPreviewNames.samples[0] || ''}${
          genPreviewNames.last && genPreviewNames.last !== genPreviewNames.samples[0]
            ? ` s.d. ${genPreviewNames.last}`
            : ''
        }).`
      );
    } catch (err) {
      showNotice(err instanceof Error ? err.message : 'Gagal membuat siswa simulasi.', true);
    } finally {
      setBusy(false);
    }
  }

  async function handleCopyFromReal(e: React.FormEvent) {
    e.preventDefault();
    setBusy(true);
    try {
      const res = await api.copySimStudentsFromReal({
        targetSimClassId: copyTargetClassId,
        sourceClassId: copySourceClassId,
        simNote: copyNote,
      });
      setCopyOpen(false);
      await onRefresh();
      showNotice(`Berhasil menyalin ${res.createdCount} siswa dari data asli ke Siswa Simulasi.`);
    } catch (err) {
      showNotice(err instanceof Error ? err.message : 'Gagal menyalin siswa dari data asli.', true);
    } finally {
      setBusy(false);
    }
  }

  async function handleConfirmDelete() {
    if (!deleteTarget) return;
    setBusy(true);
    try {
      await api.deleteSimStudent(deleteTarget.id);
      const name = deleteTarget.name;
      setDeleteTarget(null);
      await onRefresh();
      showNotice(`Siswa simulasi "${name}" berhasil dihapus.`);
    } catch (err) {
      showNotice(err instanceof Error ? err.message : 'Gagal menghapus siswa simulasi.', true);
    } finally {
      setBusy(false);
    }
  }

  async function handleConfirmDeleteAll() {
    setBusy(true);
    try {
      const res = await api.deleteAllSimStudents(classFilter);
      setDeleteAllOpen(false);
      await onRefresh();
      showNotice(`Berhasil menghapus ${res.deletedCount} data siswa simulasi.`);
    } catch (err) {
      showNotice(err instanceof Error ? err.message : 'Gagal menghapus data siswa simulasi.', true);
    } finally {
      setBusy(false);
    }
  }

  function handleExportExcel() {
    const rows = filtered.map((s, idx) => ({
      No: idx + 1,
      NIS: s.nis,
      NISN: s.nisn || '',
      'Nama Siswa Simulasi': s.name,
      'Kelas Simulasi': classMap.get(s.classId)?.name || '-',
      'L/P': s.gender,
      'No HP Wali': s.parentPhone || '-',
      Status: s.status,
      'Catatan Simulasi': s.simNote || '-',
    }));
    const ws = XLSX.utils.json_to_sheet(
      rows.length
        ? rows
        : [
            {
              No: 1,
              NIS: 'SIM-0001',
              NISN: '9990000001',
              'Nama Siswa Simulasi': 'simulasi A-01',
              'Kelas Simulasi': simClasses[0]?.name || 'kelas simulasi A',
              'L/P': 'L',
              'No HP Wali': '0812-0000-0001',
              Status: 'Aktif',
              'Catatan Simulasi': 'Contoh format impor',
            },
          ]
    );
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Siswa Simulasi');
    XLSX.writeFile(wb, 'siswa_simulasi.xlsx');
  }

  async function handleImportFile(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    if (simClasses.length === 0) {
      showNotice('Buat minimal 1 Kelas Simulasi terlebih dahulu sebelum mengimpor siswa.', true);
      return;
    }
    setBusy(true);
    try {
      const buf = await file.arrayBuffer();
      const wb = XLSX.read(buf, { type: 'array' });
      const ws = wb.Sheets[wb.SheetNames[0]];
      const rows = XLSX.utils.sheet_to_json<Record<string, unknown>>(ws, { defval: '' });
      const clsByName = new Map(simClasses.map((c) => [c.name.trim().toLowerCase(), c.id]));
      const fallbackClassId =
        classFilter !== 'ALL' && classMap.has(classFilter) ? classFilter : simClasses[0].id;

      const records = rows
        .map((r) => {
          const nis = String(r['NIS'] ?? r['nis'] ?? '').trim();
          const name = String(
            r['Nama Siswa Simulasi'] ?? r['Nama Siswa'] ?? r['Nama'] ?? r['name'] ?? ''
          ).trim();
          if (!nis || !name) return null;
          const rawCls = String(r['Kelas Simulasi'] ?? r['Kelas'] ?? r['className'] ?? '')
            .trim()
            .toLowerCase();
          const classId = clsByName.get(rawCls) || fallbackClassId;
          const rawG = String(r['L/P'] ?? r['JK'] ?? r['gender'] ?? 'L').trim().toUpperCase();
          const rawStatus = String(r['Status'] ?? r['status'] ?? 'Aktif').trim();
          return {
            nis,
            nisn: String(r['NISN'] ?? r['nisn'] ?? '').trim(),
            name,
            classId,
            gender: (rawG === 'P' || rawG === 'PEREMPUAN' ? 'P' : 'L') as 'L' | 'P',
            parentPhone: String(r['No HP Wali'] ?? r['parentPhone'] ?? '-').trim() || '-',
            status: (rawStatus === 'Pindah' || rawStatus === 'Lulus' ? rawStatus : 'Aktif') as
              | 'Aktif'
              | 'Pindah'
              | 'Lulus',
            simNote: String(r['Catatan Simulasi'] ?? r['Catatan'] ?? r['simNote'] ?? '').trim(),
          };
        })
        .filter((x): x is NonNullable<typeof x> => x !== null);

      if (records.length === 0) {
        showNotice('Tidak ada baris siswa simulasi yang valid pada file Excel.', true);
        return;
      }
      const res = await api.importSimStudentsBulk(records);
      await onRefresh();
      showNotice(
        `Berhasil mengimpor ${res.total} siswa simulasi (${res.createdCount} baru, ${res.updatedCount} diperbarui).`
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
      <section className="cbt-fade-up relative overflow-hidden rounded-2xl bg-gradient-to-br from-fuchsia-600 via-purple-600 to-indigo-700 cbt-animated-gradient px-4 py-3.5 sm:px-5 sm:py-4 text-white shadow-lg shadow-purple-500/20">
        <div className="pointer-events-none absolute -top-20 -right-16 h-56 w-56 rounded-full bg-white/20 blur-3xl cbt-float-orb" />
        <div className="pointer-events-none absolute -bottom-20 -left-14 h-48 w-48 rounded-full bg-fuchsia-300/30 blur-3xl cbt-float-orb-reverse" />
        <div className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent -skew-x-12 cbt-shimmer-sweep" />

        <div className="relative flex flex-col gap-3">
          <div className="space-y-1 max-w-3xl">
            <div className="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-widest text-fuchsia-50/95">
              <UserCog className="h-3.5 w-3.5 shrink-0" />
              <span>Peserta Uji Coba · Terpisah dari Data Siswa Asli</span>
            </div>
            <h1 className="font-display text-xl sm:text-2xl font-extrabold tracking-tight leading-tight">
              Siswa Simulasi
            </h1>
            <p className="text-xs sm:text-[13px] text-white/90 leading-snug">
              Kelola peserta didik percobaan secara manual, generate otomatis mengikuti nama kelas (mis. simulasi A-01), atau salin dari Data Siswa asli tanpa mengganggu data utama.
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-2 pt-2.5 border-t border-white/20">
            {canWrite ? (
              <>
                <button
                  type="button"
                  onClick={openAddModal}
                  className="inline-flex items-center justify-center gap-1.5 rounded-xl bg-white px-3 py-1.5 text-xs font-bold text-purple-700 shadow-sm transition-all duration-200 hover:bg-fuchsia-50 hover:-translate-y-0.5 cursor-pointer whitespace-nowrap"
                >
                  <Plus className="h-3.5 w-3.5" />
                  Tambah Siswa
                </button>
                <button
                  type="button"
                  onClick={openGenModal}
                  className="inline-flex items-center justify-center gap-1.5 rounded-xl bg-purple-950/30 px-3 py-1.5 text-xs font-semibold text-white border border-white/30 backdrop-blur-sm transition-all duration-200 hover:bg-purple-950/45 hover:-translate-y-0.5 cursor-pointer whitespace-nowrap"
                >
                  <Sparkles className="h-3.5 w-3.5" />
                  Generate Otomatis
                </button>
                <button
                  type="button"
                  onClick={openCopyModal}
                  className="inline-flex items-center justify-center gap-1.5 rounded-xl bg-purple-950/30 px-3 py-1.5 text-xs font-semibold text-white border border-white/30 backdrop-blur-sm transition-all duration-200 hover:bg-purple-950/45 hover:-translate-y-0.5 cursor-pointer whitespace-nowrap"
                >
                  <Copy className="h-3.5 w-3.5" />
                  Salin dari Asli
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

      {/* Warning if no sim classes */}
      {simClasses.length === 0 && (
        <div className="cbt-fade-up rounded-xl border border-amber-200 bg-gradient-to-r from-amber-50 to-orange-50/70 px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
          <div className="flex items-center gap-2 text-xs text-amber-900">
            <FlaskConical className="h-4 w-4 shrink-0 text-amber-600" />
            <span>
              Belum ada <strong>Kelas Simulasi</strong>. Buat kelas simulasi terlebih dahulu agar siswa simulasi dapat dikelompokkan.
            </span>
          </div>
          <button
            type="button"
            onClick={onGoToSimClasses}
            className="shrink-0 rounded-lg bg-gradient-to-r from-amber-500 to-orange-500 px-3 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95 cursor-pointer"
          >
            Buka Kelas Simulasi
          </button>
        </div>
      )}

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
        <div className="cbt-fade-up cbt-stagger-1 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-purple-200">
          <div className="h-1 w-full bg-gradient-to-r from-fuchsia-500 to-purple-600" />
          <div className="px-3.5 py-2.5 space-y-1.5">
            <div className="flex items-start justify-between gap-2">
              <div className="min-w-0">
                <p className="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Total Ditampilkan</p>
                <p className="text-2xl font-extrabold tabular-nums leading-tight text-purple-600">{stats.total}</p>
              </div>
              <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-fuchsia-500 to-purple-600 text-white shadow-sm shadow-purple-500/25">
                <Users className="h-4 w-4" />
              </div>
            </div>
            <p className="text-[11px] text-slate-500 tabular-nums truncate">Dari {simStudents.length} siswa simulasi</p>
            <div className="h-1 w-full overflow-hidden rounded-full bg-purple-100">
              <div
                className="h-full rounded-full bg-gradient-to-r from-fuchsia-500 to-purple-600 cbt-bar-grow"
                style={{ width: `${stats.totalPct}%` }}
              />
            </div>
          </div>
        </div>

        <div className="cbt-fade-up cbt-stagger-2 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-emerald-200">
          <div className="h-1 w-full bg-gradient-to-r from-emerald-400 to-teal-500" />
          <div className="px-3.5 py-2.5 space-y-1.5">
            <div className="flex items-start justify-between gap-2">
              <div className="min-w-0">
                <p className="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Status Aktif</p>
                <p className="text-2xl font-extrabold tabular-nums leading-tight text-emerald-600">{stats.active}</p>
              </div>
              <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm shadow-emerald-500/25">
                <UserCheck className="h-4 w-4" />
              </div>
            </div>
            <p className="text-[11px] text-slate-500 tabular-nums truncate">{stats.activePct}% siap uji coba</p>
            <div className="h-1 w-full overflow-hidden rounded-full bg-emerald-100">
              <div
                className="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-500 cbt-bar-grow"
                style={{ width: `${stats.activePct}%` }}
              />
            </div>
          </div>
        </div>

        <div className="cbt-fade-up cbt-stagger-3 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-sky-200">
          <div className="h-1 w-full bg-gradient-to-r from-sky-400 to-indigo-500" />
          <div className="px-3.5 py-2.5 space-y-1.5">
            <div className="flex items-start justify-between gap-2">
              <div className="min-w-0">
                <p className="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Laki-laki (L)</p>
                <p className="text-2xl font-extrabold tabular-nums leading-tight text-sky-600">{stats.male}</p>
              </div>
              <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-sky-500 to-indigo-600 text-white font-display text-xs font-extrabold shadow-sm shadow-sky-500/25">
                L
              </div>
            </div>
            <p className="text-[11px] text-slate-500 tabular-nums truncate">{stats.malePct}% peserta putra</p>
            <div className="h-1 w-full overflow-hidden rounded-full bg-sky-100">
              <div
                className="h-full rounded-full bg-gradient-to-r from-sky-400 to-indigo-500 cbt-bar-grow"
                style={{ width: `${stats.malePct}%` }}
              />
            </div>
          </div>
        </div>

        <div className="cbt-fade-up cbt-stagger-4 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md hover:border-rose-200">
          <div className="h-1 w-full bg-gradient-to-r from-rose-400 to-fuchsia-500" />
          <div className="px-3.5 py-2.5 space-y-1.5">
            <div className="flex items-start justify-between gap-2">
              <div className="min-w-0">
                <p className="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">Perempuan (P)</p>
                <p className="text-2xl font-extrabold tabular-nums leading-tight text-rose-600">{stats.female}</p>
              </div>
              <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-rose-500 to-fuchsia-600 text-white font-display text-xs font-extrabold shadow-sm shadow-rose-500/25">
                P
              </div>
            </div>
            <p className="text-[11px] text-slate-500 tabular-nums truncate">{stats.femalePct}% peserta putri</p>
            <div className="h-1 w-full overflow-hidden rounded-full bg-rose-100">
              <div
                className="h-full rounded-full bg-gradient-to-r from-rose-400 to-fuchsia-500 cbt-bar-grow"
                style={{ width: `${stats.femalePct}%` }}
              />
            </div>
          </div>
        </div>
      </div>

      {/* Filter & Export Toolbar */}
      <div className="cbt-fade-up cbt-stagger-2 rounded-xl border border-slate-200/80 bg-white px-3 py-2 shadow-sm flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
        <div className="flex flex-1 flex-wrap items-center gap-2">
          <select
            value={classFilter}
            onChange={(e) => setClassFilter(e.target.value)}
            className="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 outline-none transition focus:border-purple-400"
          >
            <option value="ALL">Semua Kelas Simulasi</option>
            {simClasses.map((c) => (
              <option key={c.id} value={c.id}>{c.name}</option>
            ))}
          </select>
          <select
            value={genderFilter}
            onChange={(e) => setGenderFilter(e.target.value as 'ALL' | 'L' | 'P')}
            className="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 outline-none transition focus:border-purple-400"
          >
            <option value="ALL">Semua JK</option>
            <option value="L">Laki-laki (L)</option>
            <option value="P">Perempuan (P)</option>
          </select>
          <select
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value as 'ALL' | 'Aktif' | 'Pindah' | 'Lulus')}
            className="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 outline-none transition focus:border-purple-400"
          >
            <option value="ALL">Semua Status</option>
            <option value="Aktif">Aktif</option>
            <option value="Pindah">Pindah</option>
            <option value="Lulus">Lulus</option>
          </select>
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
          {filtered.length > 0 && (
            isAdmin ? (
              <button
                type="button"
                onClick={() => setDeleteAllOpen(true)}
                className="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 cursor-pointer"
              >
                <Trash2 className="h-3.5 w-3.5" />
                {classFilter === 'ALL' ? 'Hapus Semua' : 'Hapus Kelas Ini'}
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
                {classFilter === 'ALL' ? 'Hapus Semua' : 'Hapus Kelas Ini'}
              </button>
            )
          )}
        </div>
      </div>

      {/* Table */}
      <div className="cbt-fade-up cbt-stagger-3 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
        <div className="h-1 w-full bg-gradient-to-r from-fuchsia-500 via-purple-500 to-indigo-500" />
        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs">
            <thead className="bg-gradient-to-r from-slate-50 via-purple-50/40 to-indigo-50/30 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
              <tr>
                <th className="px-3 py-2 w-10">No</th>
                <th className="px-3 py-2">NIS / NISN</th>
                <th className="px-3 py-2">Nama Siswa Simulasi</th>
                <th className="px-3 py-2">Kelas Simulasi</th>
                <th className="px-3 py-2 text-center w-12">JK</th>
                <th className="px-3 py-2">Status</th>
                <th className="px-3 py-2">Catatan</th>
                {canWrite && <th className="px-3 py-2 text-right w-20">Aksi</th>}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {filtered.length === 0 ? (
                <tr>
                  <td colSpan={canWrite ? 8 : 7} className="px-4 py-8 text-center">
                    <div className="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-fuchsia-100 to-indigo-100 text-purple-600 mb-2">
                      <Users className="h-5 w-5" />
                    </div>
                    <p className="text-xs font-semibold text-slate-800">
                      {simStudents.length === 0
                        ? 'Belum ada data siswa simulasi'
                        : 'Tidak ditemukan siswa sesuai filter'}
                    </p>
                    <p className="mt-1 text-[11px] text-slate-500 max-w-md mx-auto">
                      {simStudents.length === 0
                        ? 'Gunakan tombol Tambah Siswa, Generate Otomatis (nama otomatis mengikuti kelas seperti simulasi A-01), atau Salin dari Asli.'
                        : 'Coba ubah filter kelas, jenis kelamin, status, atau kata kunci pencarian.'}
                    </p>
                  </td>
                </tr>
              ) : (
                filtered.map((s, idx) => {
                  const statusColor =
                    s.status === 'Aktif'
                      ? { dot: 'bg-emerald-500', text: 'text-emerald-700' }
                      : s.status === 'Pindah'
                      ? { dot: 'bg-amber-500', text: 'text-amber-700' }
                      : { dot: 'bg-indigo-500', text: 'text-indigo-700' };
                  return (
                    <tr
                      key={s.id}
                      className="transition-colors duration-150 hover:bg-purple-50/50"
                    >
                      <td className="px-3 py-1.5 text-[11px] font-medium text-slate-500 tabular-nums">
                        {idx + 1}
                      </td>
                      <td className="px-3 py-1.5 tabular-nums leading-tight">
                        <div className="font-mono text-[11px] font-bold text-slate-800">{s.nis}</div>
                        {s.nisn && <div className="font-mono text-[10px] text-slate-400">{s.nisn}</div>}
                      </td>
                      <td className="px-3 py-1.5">
                        <div className="flex items-center gap-2">
                          <div
                            className={`flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br text-white font-display text-[10px] font-extrabold shadow-xs ${
                              s.gender === 'P'
                                ? 'from-rose-500 to-fuchsia-600'
                                : 'from-sky-500 to-indigo-600'
                            }`}
                          >
                            {getInitials(s.name)}
                          </div>
                          <div className="min-w-0 leading-tight">
                            <div className="font-semibold text-slate-900 truncate">{s.name}</div>
                            {s.parentPhone && s.parentPhone !== '-' && (
                              <div className="text-[10px] text-slate-400 tabular-nums">{s.parentPhone}</div>
                            )}
                          </div>
                        </div>
                      </td>
                      <td className="px-3 py-1.5 whitespace-nowrap">
                        <span className="text-[11px] font-bold text-orange-700">
                          {classMap.get(s.classId)?.name || 'Kelas terhapus'}
                        </span>
                      </td>
                      <td className="px-3 py-1.5 text-center">
                        <span
                          className={`text-[11px] font-extrabold ${
                            s.gender === 'P' ? 'text-rose-600' : 'text-sky-600'
                          }`}
                        >
                          {s.gender}
                        </span>
                      </td>
                      <td className="px-3 py-1.5 whitespace-nowrap">
                        <span className={`inline-flex items-center gap-1 text-[11px] font-semibold ${statusColor.text}`}>
                          <span className={`h-1.5 w-1.5 rounded-full ${statusColor.dot}`} />
                          {s.status}
                        </span>
                      </td>
                      <td className="px-3 py-1.5 text-[11px] text-slate-500 max-w-[200px] truncate" title={s.simNote}>
                        {s.simNote || '-'}
                      </td>
                      {canWrite && (
                        <td className="px-3 py-1.5 text-right whitespace-nowrap">
                          <button
                            type="button"
                            onClick={() => openEditModal(s)}
                            className="rounded-lg p-1.5 text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600 cursor-pointer"
                            title="Edit"
                          >
                            <Edit3 className="h-3.5 w-3.5" />
                          </button>
                          {isAdmin ? (
                            <button
                              type="button"
                              onClick={() => setDeleteTarget(s)}
                              className="rounded-lg p-1.5 text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 cursor-pointer"
                              title="Hapus"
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
                        </td>
                      )}
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* Modal Tambah/Edit */}
      {modalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-3 backdrop-blur-sm">
          <div className="cbt-fade-up w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div className="flex items-center justify-between bg-gradient-to-r from-fuchsia-600 via-purple-600 to-indigo-600 px-4 py-3 text-white">
              <div>
                <h2 className="font-display text-base font-extrabold">
                  {editing ? 'Edit Siswa Simulasi' : 'Tambah Siswa Simulasi'}
                </h2>
                <p className="text-[11px] text-white/85">Terpisah sepenuhnya dari Data Siswa asli.</p>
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
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">NIS Simulasi *</label>
                  <input
                    required
                    value={form.nis}
                    onChange={(e) => setForm((p) => ({ ...p, nis: e.target.value }))}
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-mono outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-100"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">NISN (Opsional)</label>
                  <input
                    value={form.nisn}
                    onChange={(e) => setForm((p) => ({ ...p, nisn: e.target.value }))}
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-mono outline-none focus:border-purple-500"
                  />
                </div>
                <div className="sm:col-span-2">
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Nama Lengkap *</label>
                  <input
                    required
                    value={form.name}
                    onChange={(e) => setForm((p) => ({ ...p, name: e.target.value }))}
                    placeholder="Contoh: simulasi A-01"
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-100"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Kelas Simulasi *</label>
                  <select
                    required
                    value={form.classId}
                    onChange={(e) => setForm((p) => ({ ...p, classId: e.target.value }))}
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-purple-500"
                  >
                    {simClasses.map((c) => (
                      <option key={c.id} value={c.id}>{c.name}</option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Jenis Kelamin</label>
                  <select
                    value={form.gender}
                    onChange={(e) => setForm((p) => ({ ...p, gender: e.target.value as 'L' | 'P' }))}
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-purple-500"
                  >
                    <option value="L">Laki-laki (L)</option>
                    <option value="P">Perempuan (P)</option>
                  </select>
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">No HP Wali</label>
                  <input
                    value={form.parentPhone}
                    onChange={(e) => setForm((p) => ({ ...p, parentPhone: e.target.value }))}
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-purple-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Status</label>
                  <select
                    value={form.status}
                    onChange={(e) =>
                      setForm((p) => ({ ...p, status: e.target.value as 'Aktif' | 'Pindah' | 'Lulus' }))
                    }
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-purple-500"
                  >
                    <option value="Aktif">Aktif</option>
                    <option value="Pindah">Pindah</option>
                    <option value="Lulus">Lulus</option>
                  </select>
                </div>
                <div className="sm:col-span-2">
                  <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Catatan Simulasi</label>
                  <input
                    value={form.simNote}
                    onChange={(e) => setForm((p) => ({ ...p, simNote: e.target.value }))}
                    placeholder="Contoh: Uji coba CBT sesi 1"
                    className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-purple-500"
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
                  className="rounded-lg bg-gradient-to-r from-fuchsia-600 to-indigo-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95 disabled:opacity-50 cursor-pointer"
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
            <div className="flex items-center justify-between bg-gradient-to-r from-fuchsia-600 via-purple-600 to-indigo-600 px-4 py-3 text-white">
              <div className="flex items-center gap-2">
                <Sparkles className="h-4 w-4" />
                <div>
                  <h2 className="font-display text-sm font-extrabold">
                    Generate Siswa Simulasi
                  </h2>
                  <p className="text-[11px] text-white/85">Nama siswa otomatis mengikuti nama kelas.</p>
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
              <div>
                <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Kelas Simulasi Tujuan</label>
                <select
                  value={genClassId}
                  onChange={(e) => setGenClassId(e.target.value)}
                  className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-purple-500"
                >
                  {simClasses.map((c) => (
                    <option key={c.id} value={c.id}>{c.name}</option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Jumlah Siswa (1–50)</label>
                <input
                  type="number"
                  min={1}
                  max={50}
                  value={genCount}
                  onChange={(e) => setGenCount(Math.min(50, Math.max(1, Number(e.target.value) || 1)))}
                  className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs tabular-nums outline-none focus:border-purple-500"
                />
              </div>
              <div>
                <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Catatan Label</label>
                <input
                  value={genNote}
                  onChange={(e) => setGenNote(e.target.value)}
                  className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-purple-500"
                />
              </div>

              {/* Live Naming Preview */}
              <div className="rounded-xl border border-purple-200/80 bg-gradient-to-br from-fuchsia-50 to-indigo-50/70 p-2.5 text-[11px] space-y-1">
                <p className="font-bold text-purple-800">
                  Pratinjau Nama Otomatis ({genPreviewNames.className})
                </p>
                {genPreviewNames.samples.length > 0 ? (
                  <p className="font-mono font-bold text-purple-700 leading-relaxed">
                    {genPreviewNames.samples.join(', ')}
                    {genPreviewNames.count && genPreviewNames.count > 3
                      ? `, ... ${genPreviewNames.last}`
                      : ''}
                  </p>
                ) : (
                  <p className="text-slate-500">Pilih kelas simulasi untuk melihat pratinjau nama.</p>
                )}
                <p className="text-[10px] text-slate-500">
                  Otomatis melanjutkan nomor urut jika kelas sudah berisi siswa.
                </p>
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
                  className="rounded-lg bg-gradient-to-r from-fuchsia-600 to-indigo-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95 disabled:opacity-50 cursor-pointer"
                >
                  {busy ? 'Membuat...' : 'Generate Siswa'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Modal Salin dari Data Siswa Asli */}
      {copyOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-3 backdrop-blur-sm">
          <div className="cbt-fade-up w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div className="flex items-center justify-between bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-3 text-white">
              <div className="flex items-center gap-2">
                <Copy className="h-4 w-4" />
                <div>
                  <h2 className="font-display text-sm font-extrabold">
                    Salin dari Siswa Asli
                  </h2>
                  <p className="text-[11px] text-white/85">Salin ke kelas simulasi (NIS berawalan SIM-).</p>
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
            <form onSubmit={handleCopyFromReal} className="p-4 space-y-3">
              <div>
                <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Kelas Asli Sumber</label>
                <select
                  value={copySourceClassId}
                  onChange={(e) => setCopySourceClassId(e.target.value)}
                  className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-indigo-500"
                >
                  <option value="ALL">Semua Kelas Asli ({realStudents.length} siswa)</option>
                  {realClasses.map((c) => (
                    <option key={c.id} value={c.id}>{c.name}</option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Kelas Simulasi Tujuan</label>
                <select
                  value={copyTargetClassId}
                  onChange={(e) => setCopyTargetClassId(e.target.value)}
                  className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-indigo-500"
                >
                  {simClasses.map((c) => (
                    <option key={c.id} value={c.id}>{c.name}</option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-[11px] font-semibold text-slate-700 mb-0.5">Catatan</label>
                <input
                  value={copyNote}
                  onChange={(e) => setCopyNote(e.target.value)}
                  className="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-indigo-500"
                />
              </div>
              <div className="flex justify-end gap-2 pt-2.5 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setCopyOpen(false)}
                  className="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={busy || realStudents.length === 0}
                  className="rounded-lg bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-1.5 text-xs font-bold text-white shadow-sm hover:opacity-95 disabled:opacity-50 cursor-pointer"
                >
                  {busy ? 'Menyalin...' : 'Salin Sekarang'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Confirm Delete */}
      <ConfirmDeleteModal
        open={Boolean(deleteTarget)}
        title="Hapus Siswa Simulasi?"
        message={
          deleteTarget
            ? `Data siswa simulasi "${deleteTarget.name}" (${deleteTarget.nis}) akan dihapus.`
            : ''
        }
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleConfirmDelete}
        confirmLabel="Hapus Siswa Simulasi"
        loading={busy}
      />

      <ConfirmDeleteModal
        open={deleteAllOpen}
        title={classFilter === 'ALL' ? 'Hapus Semua Siswa Simulasi?' : 'Hapus Siswa di Kelas Ini?'}
        message={`Sebanyak ${filtered.length} siswa simulasi akan dihapus. Data siswa asli TIDAK terpengaruh.`}
        onCancel={() => setDeleteAllOpen(false)}
        onConfirm={handleConfirmDeleteAll}
        confirmLabel="Hapus Data Simulasi"
        loading={busy}
      />
    </div>
  );
}
