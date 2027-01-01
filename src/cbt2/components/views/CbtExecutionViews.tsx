import React, { useEffect, useMemo, useState } from 'react';
import { ADMIN_DELETE_LOCK_TITLE, isCurrentActorAdmin } from '../../../utils/deleteGuard.ts';
import {
  Activity,
  AlertCircle,
  BarChart3,
  CheckCircle2,
  Clock,
  Download,
  ExternalLink,
  FileText,
  FolderOpen,
  ImagePlus,
  MinusCircle,
  Printer,
  RefreshCw,
  RotateCcw,
  Save,
  Search,
  Settings,
  Trash2,
  Trophy,
  X,
  XCircle, Lock } from 'lucide-react';
import { api } from '../../../api';
import type { KopLineConfig, MediaLibraryItem, StsReportSettings } from '../../../types';
import { normalizeStampSigLayout, resolveKopLines } from '../../../utils/kopDefaults';
import {
  DEFAULT_LOGIN_LOGO_URL,
  readAndResizeImageFile,
  resolveMediaAssetUrl,
} from '../../../utils/loginDefaults';
import type { Cbt2Database } from '../../types/cbt2';
import { apiFetch, exportRowsToExcel, exportWorkbookToExcel } from '../../lib/api';
import { getMatchingBankClasses, parseLevelKey } from '../../lib/jadwalSync';
import { MathRichContent } from '../CbtMathText';

const CBT2_DRIVE_FOLDER_ID = '1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf';

interface CbtExecutionViewsProps {
  route: 'cbtcetak' | 'cbtstatus' | 'cbtnilai' | 'cbtanalisis' | 'cbtrekap';
  db: Cbt2Database;
  stsSettings?: StsReportSettings;
  loginLogoUrl?: string;
  onRefresh: () => Promise<void>;
}

const JENIS_SOAL_LABEL: Record<number, string> = {
  1: 'Pilihan Ganda',
  2: 'PG Kompleks',
  3: 'Menjodohkan',
  4: 'Isian Singkat',
  5: 'Uraian / Esai',
};

function renderKopTextLine(line: KopLineConfig, fullDoc = false) {
  if (!line.text) return null;
  if (fullDoc) {
    const ptSize = Math.max(7.5, Math.round((Number(line.fontSize) || 11) * 0.75 * 100) / 100);
    return (
      <div
        style={{
          fontSize: `${ptSize}pt`,
          marginBottom: `${line.spacingAfter ?? 0.5}mm`,
        }}
        className={`leading-[1.22] ${
          line.fontWeight === 'bold' ? 'font-bold' : 'font-normal'
        } ${line.fontStyle === 'italic' ? 'italic' : 'not-italic'}`}
      >
        {line.text}
      </div>
    );
  }
  const ptSize = Math.round((Number(line.fontSize) || 11) * 0.62 * 10) / 10;
  return (
    <div
      style={{
        fontSize: `${Math.max(7.5, Math.min(ptSize, 11.5))}pt`,
        marginBottom: '1px',
      }}
      className={`leading-tight truncate ${
        line.fontWeight === 'bold' ? 'font-bold' : 'font-normal'
      } ${line.fontStyle === 'italic' ? 'italic' : 'not-italic'}`}
    >
      {line.text}
    </div>
  );
}

export const CbtExecutionViews: React.FC<CbtExecutionViewsProps> = ({
  route,
  db,
  stsSettings,
  loginLogoUrl,
  onRefresh,
}) => {
  const activeTpObj = db.master_tp.find((t) => t.active === 1);
  const activeTp = activeTpObj?.id_tp ?? 3;

  const [msg, setMsg] = useState('');
  const [selectedJadwalId, setSelectedJadwalId] = useState<number>(db.cbt_jadwal[0]?.id_jadwal || 1);
  const [statusSearch, setStatusSearch] = useState('');
  const [analisisSiswaId, setAnalisisSiswaId] = useState<number>(0);
  const [analisisStatusFilter, setAnalisisStatusFilter] = useState<'all' | 'benar' | 'sebagian' | 'salah' | 'unanswered'>('all');
  const [koreksiSiswaId, setKoreksiSiswaId] = useState<number | null>(null);
  const [koreksiScores, setKoreksiScores] = useState<Record<string, string>>({});
  const [detailRekapJadwalId, setDetailRekapJadwalId] = useState<number | null>(null);
  const [confirmDeleteRekapId, setConfirmDeleteRekapId] = useState<number | null>(null);
  const [confirmDeleteAllRekap, setConfirmDeleteAllRekap] = useState(false);
  const [deletingRekap, setDeletingRekap] = useState(false);
  const [cetakTab, setCetakTab] = useState<'kartu' | 'absen' | 'berita'>('kartu');
  const [paperSize, setPaperSize] = useState<'A4' | 'F4'>(() => {
    try {
      const saved = window.localStorage.getItem('sksd_cbt2_paper_size');
      return saved === 'F4' ? 'F4' : 'A4';
    } catch {
      return 'A4';
    }
  });
  const [proktorInput, setProktorInput] = useState(
    db.cbt_kop_absensi?.proktor || db.cbt_kop_berita?.proktor || ''
  );
  const [proktorNipInput, setProktorNipInput] = useState(
    db.cbt_kop_absensi?.proktor_nip || db.cbt_kop_berita?.proktor_nip || ''
  );
  const [pengawasInput, setPengawasInput] = useState(
    db.cbt_kop_absensi?.pengawas_1 || db.cbt_kop_berita?.pengawas_1 || ''
  );
  const [pengawasNipInput, setPengawasNipInput] = useState(
    db.cbt_kop_absensi?.pengawas_1_nip || db.cbt_kop_berita?.pengawas_1_nip || ''
  );
  const [fotoProfilLInput, setFotoProfilLInput] = useState(db.cbt_kop_kartu?.foto_profil_l || '');
  const [fotoProfilPInput, setFotoProfilPInput] = useState(db.cbt_kop_kartu?.foto_profil_p || '');
  const [savingPetugas, setSavingPetugas] = useState(false);
  const [showPetugasPanel, setShowPetugasPanel] = useState(false);

  useEffect(() => {
    try {
      window.localStorage.setItem('sksd_cbt2_paper_size', paperSize);
    } catch {
      // ignore storage errors
    }
  }, [paperSize]);

  useEffect(() => {
    if (route !== 'cbtcetak') return;
    const styleEl = document.createElement('style');
    styleEl.id = 'cbt2-cetak-print-page';
    const pageDims = paperSize === 'F4' ? '215mm 330mm' : '210mm 297mm';
    const pageMargin = cetakTab === 'kartu' ? '8mm 8mm' : '12mm 14mm';
    styleEl.textContent = `@media print {
  @page { size: ${pageDims}; margin: ${pageMargin}; }
  html, body { background: #fff !important; }
  .cbt2-print-sheet,
  .cbt2-kartu-card,
  .cbt2-kartu-card * {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
  .cbt2-kartu-sheet {
    width: 100% !important;
    min-width: 0 !important;
    max-width: none !important;
    min-height: 0 !important;
    height: auto !important;
    padding: 0 !important;
    margin: 0 !important;
    border: none !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    background: #fff !important;
  }
  .cbt2-kartu-sheet-break {
    page-break-after: always;
    break-after: page;
  }
  .cbt2-kartu-sheet-break:last-child {
    page-break-after: auto;
    break-after: auto;
  }
}`;
    document.head.appendChild(styleEl);
    return () => {
      styleEl.remove();
    };
  }, [route, paperSize, cetakTab]);

  // Galeri Folder Tersimpan (Google Drive)
  const [mediaTarget, setMediaTarget] = useState<'L' | 'P' | null>(null);
  const [mediaItems, setMediaItems] = useState<MediaLibraryItem[]>([]);
  const [mediaLoading, setMediaLoading] = useState(false);
  const [mediaUploading, setMediaUploading] = useState(false);
  const [mediaError, setMediaError] = useState('');
  const [mediaNotice, setMediaNotice] = useState('');
  const [mediaDriveFolderId, setMediaDriveFolderId] = useState(CBT2_DRIVE_FOLDER_ID);

  useEffect(() => {
    setProktorInput(db.cbt_kop_absensi?.proktor || db.cbt_kop_berita?.proktor || '');
    setProktorNipInput(db.cbt_kop_absensi?.proktor_nip || db.cbt_kop_berita?.proktor_nip || '');
    setPengawasInput(db.cbt_kop_absensi?.pengawas_1 || db.cbt_kop_berita?.pengawas_1 || '');
    setPengawasNipInput(db.cbt_kop_absensi?.pengawas_1_nip || db.cbt_kop_berita?.pengawas_1_nip || '');
    setFotoProfilLInput(db.cbt_kop_kartu?.foto_profil_l || '');
    setFotoProfilPInput(db.cbt_kop_kartu?.foto_profil_p || '');
  }, [
    db.cbt_kop_absensi?.proktor,
    db.cbt_kop_berita?.proktor,
    db.cbt_kop_absensi?.proktor_nip,
    db.cbt_kop_berita?.proktor_nip,
    db.cbt_kop_absensi?.pengawas_1,
    db.cbt_kop_berita?.pengawas_1,
    db.cbt_kop_absensi?.pengawas_1_nip,
    db.cbt_kop_berita?.pengawas_1_nip,
    db.cbt_kop_kartu?.foto_profil_l,
    db.cbt_kop_kartu?.foto_profil_p,
  ]);

  const levelOptions = useMemo(() => {
    const rawLevels =
      db.master_kelas.length > 0
        ? db.master_kelas.map((k) => parseLevelKey(k.level_id || k.nama_kelas))
        : db.level_kelas.map((l) => parseLevelKey(l.level));
    const unique = Array.from(new Set(rawLevels.filter(Boolean)));
    return unique.sort((a, b) => {
      const na = Number(a);
      const nb = Number(b);
      if (Number.isFinite(na) && Number.isFinite(nb)) return na - nb;
      return a.localeCompare(b);
    });
  }, [db.master_kelas, db.level_kelas]);

  const [selectedLevel, setSelectedLevel] = useState<string>('');
  const effectiveLevel =
    selectedLevel && levelOptions.includes(selectedLevel) ? selectedLevel : levelOptions[0] || '';

  const kelasOptions = useMemo(() => {
    return db.master_kelas
      .filter((k) => parseLevelKey(k.level_id || k.nama_kelas) === effectiveLevel)
      .sort((a, b) => a.nama_kelas.localeCompare(b.nama_kelas, 'id', { numeric: true }));
  }, [db.master_kelas, effectiveLevel]);

  const [selectedKelasId, setSelectedKelasId] = useState<number>(0);
  const effectiveKelas = useMemo(() => {
    const found = kelasOptions.find((k) => k.id_kelas === selectedKelasId);
    return found || kelasOptions[0] || null;
  }, [kelasOptions, selectedKelasId]);
  const effectiveKelasId = effectiveKelas?.id_kelas ?? 0;

  const classStudentIds = useMemo(() => {
    const ids = new Set<number>();
    if (!effectiveKelasId) return ids;
    const tpRows = db.kelas_siswa.filter(
      (ks) => ks.id_kelas === effectiveKelasId && ks.id_tp === activeTp
    );
    if (tpRows.length > 0) {
      tpRows.forEach((ks) => ids.add(ks.id_siswa));
    } else {
      db.kelas_siswa
        .filter((ks) => ks.id_kelas === effectiveKelasId)
        .forEach((ks) => ids.add(ks.id_siswa));
    }
    if (ids.size === 0 && Array.isArray(effectiveKelas?.jumlah_siswa)) {
      effectiveKelas.jumlah_siswa.forEach((sid) => {
        if (typeof sid === 'number') ids.add(sid);
      });
    }
    return ids;
  }, [db.kelas_siswa, effectiveKelasId, effectiveKelas, activeTp]);

  const handleLevelChange = (nextLevel: string) => {
    setSelectedLevel(nextLevel);
    const nextClasses = db.master_kelas
      .filter((k) => parseLevelKey(k.level_id || k.nama_kelas) === nextLevel)
      .sort((a, b) => a.nama_kelas.localeCompare(b.nama_kelas, 'id', { numeric: true }));
    setSelectedKelasId(nextClasses[0]?.id_kelas ?? 0);
  };

  const validJadwals = useMemo(() => {
    return db.cbt_jadwal
      .map((j) => {
        const bk = db.cbt_bank_soal.find((b) => b.id_bank === j.id_bank);
        const label = [bk?.bank_kode?.trim(), bk?.bank_nama?.trim()].filter(Boolean).join(' - ');
        return label ? { jadwal: j, label } : null;
      })
      .filter((item): item is { jadwal: (typeof db.cbt_jadwal)[number]; label: string } => item !== null);
  }, [db.cbt_jadwal, db.cbt_bank_soal]);

  const validJadwalIds = useMemo(
    () => new Set(db.cbt_jadwal.map((j) => j.id_jadwal)),
    [db.cbt_jadwal]
  );

  const effectiveJadwalId = validJadwals.some((v) => v.jadwal.id_jadwal === selectedJadwalId)
    ? selectedJadwalId
    : validJadwals[0]?.jadwal.id_jadwal ?? 0;

  const renderLevelKelasFilter = (focusClass: string) => (
    <>
      {levelOptions.length > 0 && (
        <div className="flex items-center gap-1.5">
          <label className="text-[11px] font-semibold text-slate-500 whitespace-nowrap">
            Tingkat
          </label>
          <select
            value={effectiveLevel}
            onChange={(e) => handleLevelChange(e.target.value)}
            className={`px-2.5 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:ring-2 ${focusClass}`}
          >
            {levelOptions.map((lvl) => (
              <option key={lvl} value={lvl}>
                Tingkat {lvl}
              </option>
            ))}
          </select>
        </div>
      )}
      {kelasOptions.length > 0 && (
        <div className="flex items-center gap-1.5">
          <label className="text-[11px] font-semibold text-slate-500 whitespace-nowrap">
            Kelas
          </label>
          <select
            value={effectiveKelasId}
            onChange={(e) => setSelectedKelasId(Number(e.target.value))}
            className={`px-2.5 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:ring-2 ${focusClass}`}
          >
            {kelasOptions.map((k) => (
              <option key={k.id_kelas} value={k.id_kelas}>
                {k.nama_kelas}
              </option>
            ))}
          </select>
        </div>
      )}
    </>
  );

  const renderJadwalSelect = () =>
    validJadwals.length > 0 ? (
      <select
        value={effectiveJadwalId}
        onChange={(e) => setSelectedJadwalId(Number(e.target.value))}
        className="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800"
      >
        {validJadwals.map(({ jadwal, label }) => (
          <option key={jadwal.id_jadwal} value={jadwal.id_jadwal}>
            {label}
          </option>
        ))}
      </select>
    ) : null;

  const notify = (m: string) => {
    setMsg(m);
    window.setTimeout(() => setMsg((prev) => (prev === m ? '' : prev)), 3500);
  };

  // --- CETAK & KOP (SYNC DENGAN CETAK RAPOR STS) ---
  if (route === 'cbtcetak') {
    const kop = resolveKopLines(stsSettings?.kopLines);
    const logoLeft = resolveMediaAssetUrl(
      stsSettings?.logoLeft || db.setting.logo_kiri || loginLogoUrl || DEFAULT_LOGIN_LOGO_URL
    );
    const logoRight = resolveMediaAssetUrl(stsSettings?.logoRight || db.setting.logo_kanan || '');
    const activeSmtObj = db.master_smt.find((s) => s.active === 1);
    const schoolName = stsSettings?.schoolName || kop.line3.text || db.setting.sekolah || '-';
    const schoolCity = stsSettings?.city || db.setting.kota || '';
    const proktorName = proktorInput.trim();
    const proktorNip = proktorNipInput.trim();
    const pengawasName = pengawasInput.trim();
    const pengawasNip = pengawasNipInput.trim();
    const principalName = (stsSettings?.principalName || db.setting.kepsek || '').trim();
    const principalNip = (stsSettings?.principalNip || db.setting.nip || '').trim();
    const schoolStampUrl =
      stsSettings?.showSchoolStamp !== false && stsSettings?.schoolStampUrl
        ? resolveMediaAssetUrl(stsSettings.schoolStampUrl)
        : '';
    const principalSignatureUrl =
      stsSettings?.showPrincipalSignature !== false && stsSettings?.principalSignatureUrl
        ? resolveMediaAssetUrl(stsSettings.principalSignatureUrl)
        : '';
    const stampSigLayout = normalizeStampSigLayout(stsSettings);
    const isStampFront = stampSigLayout.schoolStampLayer !== 'back';

    const STUDENT_AVATAR_L = '/src/assets/images/siswa_profil_laki_1798178180579.jpg';
    const STUDENT_AVATAR_P = '/src/assets/images/siswa_profil_perempuan_1798178181555.jpg';
    const configuredAvatarL = fotoProfilLInput.trim() ? resolveMediaAssetUrl(fotoProfilLInput.trim()) : '';
    const configuredAvatarP = fotoProfilPInput.trim() ? resolveMediaAssetUrl(fotoProfilPInput.trim()) : '';

    const resolveStudentPhoto = (foto?: string, jk?: string) => {
      const clean = (foto || '').trim();
      const lower = clean.toLowerCase();
      const isLegacyPlaceholder =
        !clean ||
        lower.endsWith('/siswa.png') ||
        lower.endsWith('/siswa-l.png') ||
        lower.endsWith('/siswa-p.png');
      if (!isLegacyPlaceholder) return resolveMediaAssetUrl(clean);
      if ((jk || '').toUpperCase() === 'P') {
        return configuredAvatarP || STUDENT_AVATAR_P;
      }
      return configuredAvatarL || STUDENT_AVATAR_L;
    };

    const loadMediaLibrary = async () => {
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

    const openMediaModal = (target: 'L' | 'P') => {
      setMediaTarget(target);
      void loadMediaLibrary();
    };

    const handleSelectMediaItem = (item: MediaLibraryItem) => {
      if (mediaTarget === 'L') {
        setFotoProfilLInput(item.url);
      } else if (mediaTarget === 'P') {
        setFotoProfilPInput(item.url);
      }
      setMediaTarget(null);
    };

    const handleMediaUpload = async (e: React.ChangeEvent<HTMLInputElement>) => {
      const file = e.target.files?.[0];
      e.target.value = '';
      if (!file || !mediaTarget) return;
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
          if (mediaTarget === 'L') {
            setFotoProfilLInput(uploaded.item.url);
          } else {
            setFotoProfilPInput(uploaded.item.url);
          }
          setMediaTarget(null);
        } else {
          await loadMediaLibrary();
        }
      } catch (err) {
        setMediaError(err instanceof Error ? err.message : 'Gagal mengunggah gambar.');
      } finally {
        setMediaUploading(false);
      }
    };

    const findGuruNip = (name: string) => {
      const norm = name.trim().toLowerCase();
      if (!norm) return '';
      const matched = db.master_guru.find((g) => g.nama_guru.trim().toLowerCase() === norm);
      return matched?.nip?.trim() || '';
    };

    const handleSavePetugas = async (e: React.FormEvent) => {
      e.preventDefault();
      setSavingPetugas(true);
      try {
        await apiFetch('/api/cbt/kop', {
          method: 'POST',
          body: JSON.stringify({
            jenis: 'all',
            proktor: proktorInput.trim(),
            proktor_nip: proktorNipInput.trim(),
            pengawas_1: pengawasInput.trim(),
            pengawas_1_nip: pengawasNipInput.trim(),
            foto_profil_l: fotoProfilLInput.trim(),
            foto_profil_p: fotoProfilPInput.trim(),
          }),
        });
        await onRefresh();
        notify('Pengaturan Proktor, Pengawas Ruang, NIP, dan foto profil siswa berhasil disimpan.');
      } catch (err) {
        notify(err instanceof Error ? err.message : 'Gagal menyimpan pengaturan petugas.');
      } finally {
        setSavingPetugas(false);
      }
    };
    const classStudents = db.master_siswa.filter(
      (s) => !effectiveKelasId || classStudentIds.has(s.id_siswa)
    );
    const isF4 = paperSize === 'F4';
    const cardsPerSheet = isF4 ? 8 : 6;
    const kartuChunks: Array<typeof classStudents> = [];
    for (let i = 0; i < classStudents.length; i += cardsPerSheet) {
      kartuChunks.push(classStudents.slice(i, i + cardsPerSheet));
    }

    const renderCardKopLine = (line: KopLineConfig, fallback = '') => {
      const text = (line.text || fallback || '').trim();
      if (!text) return null;
      const rawPt = Math.round((Number(line.fontSize) || 11) * (isF4 ? 0.48 : 0.54) * 10) / 10;
      const pt = Math.max(isF4 ? 5.6 : 6.1, Math.min(rawPt, isF4 ? 7.5 : 8.4));
      return (
        <div
          style={{ fontSize: `${pt}pt`, lineHeight: isF4 ? 1.12 : 1.16 }}
          className={`truncate ${line.fontWeight === 'bold' ? 'font-bold' : 'font-normal'} ${
            line.fontStyle === 'italic' ? 'italic' : 'not-italic'
          }`}
        >
          {text}
        </div>
      );
    };

    const renderCardKop = () => {
      const logoSize = isF4 ? 'w-[8.8mm] h-[8.8mm]' : 'w-[10.4mm] h-[10.4mm]';
      const imgMax = isF4 ? 'max-w-[8.8mm] max-h-[8.8mm]' : 'max-w-[10.4mm] max-h-[10.4mm]';
      return (
        <div className="shrink-0">
          <div className={`flex items-center justify-between ${isF4 ? 'gap-[1.8mm]' : 'gap-[2.2mm]'}`}>
            <div className={`${logoSize} shrink-0 flex items-center justify-center rounded-[1.2mm] bg-white`}>
              {logoLeft && (
                <img
                  src={logoLeft}
                  alt="Logo Sekolah"
                  className={`${imgMax} w-auto h-auto object-contain`}
                  referrerPolicy="no-referrer"
                />
              )}
            </div>
            <div className="flex-1 min-w-0 text-center text-slate-900">
              {renderCardKopLine(kop.line1)}
              {renderCardKopLine(kop.line2)}
              {renderCardKopLine(kop.line3, schoolName)}
              {(kop.line4.text || kop.line4.secondaryText) && (
                <div
                  style={{ fontSize: isF4 ? '5.4pt' : '5.9pt', lineHeight: 1.1 }}
                  className={`flex items-center justify-center gap-1.5 truncate ${
                    kop.line4.fontWeight === 'bold' ? 'font-bold' : 'font-normal'
                  } ${kop.line4.fontStyle === 'italic' ? 'italic' : 'not-italic'}`}
                >
                  {kop.line4.text && <span>{kop.line4.text}</span>}
                  {kop.line4.secondaryText && <span>{kop.line4.secondaryText}</span>}
                </div>
              )}
              {renderCardKopLine(kop.line5)}
            </div>
            <div className={`${logoSize} shrink-0 flex items-center justify-center rounded-[1.2mm] bg-white`}>
              {logoRight && (
                <img
                  src={logoRight}
                  alt="Logo Kanan Sekolah"
                  className={`${imgMax} w-auto h-auto object-contain`}
                  referrerPolicy="no-referrer"
                />
              )}
            </div>
          </div>
          <div className={isF4 ? 'mt-[1mm]' : 'mt-[1.2mm]'}>
            <div className="border-t-[1.5px] border-[#1e3a5f]" />
            <div className="mt-[1px] border-t-[0.7px] border-[#6482a0]" />
          </div>
        </div>
      );
    };

    const renderStsKop = (subtitle: string, compact = false, docTitle?: string) => {
      if (compact) {
        return (
          <div>
            <div className="flex items-center justify-between gap-2.5">
              <div className="w-11 h-11 shrink-0 flex items-center justify-center">
                <img
                  src={logoLeft}
                  alt="Logo Sekolah"
                  className="max-w-11 max-h-11 w-auto h-auto object-contain"
                  referrerPolicy="no-referrer"
                />
              </div>
              <div className="text-center flex-1 min-w-0 text-slate-900">
                {renderKopTextLine(kop.line1)}
                {renderKopTextLine(kop.line2)}
                {renderKopTextLine(kop.line3)}
                {(kop.line4.text || kop.line4.secondaryText) && (
                  <div
                    style={{ fontSize: '7.5pt' }}
                    className={`flex items-center justify-center gap-2 leading-tight truncate ${
                      kop.line4.fontWeight === 'bold' ? 'font-bold' : 'font-normal'
                    } ${kop.line4.fontStyle === 'italic' ? 'italic' : 'not-italic'}`}
                  >
                    {kop.line4.text && <span>{kop.line4.text}</span>}
                    {kop.line4.secondaryText && <span>{kop.line4.secondaryText}</span>}
                  </div>
                )}
                {renderKopTextLine(kop.line5)}
                {renderKopTextLine(kop.line6)}
              </div>
              <div className="w-11 h-11 shrink-0 flex items-center justify-center">
                {logoRight && (
                  <img
                    src={logoRight}
                    alt="Logo Kanan Sekolah"
                    className="max-w-11 max-h-11 w-auto h-auto object-contain"
                    referrerPolicy="no-referrer"
                  />
                )}
              </div>
            </div>
            <div className="mt-1.5">
              <div className="border-t-2 border-slate-800" />
              <div className="mt-[2px] border-t border-slate-600" />
            </div>
            <div className="text-center font-bold text-slate-800 uppercase tracking-wide text-[10px] mt-1">
              {subtitle}
            </div>
          </div>
        );
      }

      const l4Pt = Math.max(7.5, Math.round((Number(kop.line4.fontSize) || 11) * 0.75 * 100) / 100);
      return (
        <header style={{ marginBottom: paperSize === 'F4' ? '4.5mm' : '3.5mm' }}>
          <div className="flex items-center justify-between gap-[3.5mm]">
            <div className="w-[19mm] h-[19mm] shrink-0 flex items-center justify-center">
              {logoLeft && (
                <img
                  src={logoLeft}
                  alt="Logo Sekolah"
                  className="max-w-[19mm] max-h-[19mm] w-auto h-auto object-contain"
                  referrerPolicy="no-referrer"
                />
              )}
            </div>
            <div className="text-center flex-1 min-w-0 text-black leading-[1.22]">
              {renderKopTextLine(kop.line1, true)}
              {renderKopTextLine(kop.line2, true)}
              {renderKopTextLine(kop.line3, true)}
              {(kop.line4.text || kop.line4.secondaryText) && (
                <div
                  style={{
                    fontSize: `${l4Pt}pt`,
                    marginBottom: `${kop.line4.spacingAfter ?? 0.5}mm`,
                  }}
                  className={`flex items-center justify-center gap-3 leading-[1.22] ${
                    kop.line4.fontWeight === 'bold' ? 'font-bold' : 'font-normal'
                  } ${kop.line4.fontStyle === 'italic' ? 'italic' : 'not-italic'}`}
                >
                  {kop.line4.text && <span>{kop.line4.text}</span>}
                  {kop.line4.secondaryText && <span>{kop.line4.secondaryText}</span>}
                </div>
              )}
              {renderKopTextLine(kop.line5, true)}
              {renderKopTextLine(kop.line6, true)}
            </div>
            <div className="w-[19mm] h-[19mm] shrink-0 flex items-center justify-center">
              {logoRight && (
                <img
                  src={logoRight}
                  alt="Logo Kanan Sekolah"
                  className="max-w-[19mm] max-h-[19mm] w-auto h-auto object-contain"
                  referrerPolicy="no-referrer"
                />
              )}
            </div>
          </div>
          <div className="mt-[2.2mm]">
            <div className="border-t-[2.2px] border-black" />
            <div className="mt-[1.8px] border-t border-black" />
          </div>
          <div className="text-center text-black mt-[3mm]">
            {docTitle && (
              <div className="font-bold uppercase tracking-wide text-[11.5pt] leading-snug">
                {docTitle}
              </div>
            )}
            <div className="font-semibold uppercase tracking-wide text-[9.5pt] text-slate-800 mt-[0.6mm]">
              {subtitle}
            </div>
          </div>
        </header>
      );
    };

    const sheetSizeClass =
      paperSize === 'F4'
        ? 'w-[215mm] min-w-[215mm] max-w-[215mm] min-h-[330mm]'
        : 'w-[210mm] min-w-[210mm] max-w-[210mm] min-h-[297mm]';

    const printLabel =
      cetakTab === 'absen'
        ? `Cetak Daftar Hadir (${paperSize})`
        : cetakTab === 'berita'
          ? `Cetak Berita Acara (${paperSize})`
          : `Cetak Kartu Ujian (${paperSize})`;

    const tabs: Array<{ key: 'kartu' | 'absen' | 'berita'; label: string }> = [
      { key: 'kartu', label: 'Kartu Ujian' },
      { key: 'absen', label: 'Daftar Hadir' },
      { key: 'berita', label: 'Berita Acara' },
    ];
    return (
      <div className="space-y-3">
        <div className="no-print print:hidden space-y-3">
          <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-teal-700 via-cyan-700 to-slate-800 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
            <span
              aria-hidden="true"
              className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
            />
            <div className="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div className="flex items-start gap-3">
                <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                  <Printer className="w-5 h-5 text-cyan-100" />
                </div>
                <div>
                  <div className="text-[11px] font-semibold text-cyan-100">Pelaksanaan Ujian · Administrasi Cetak</div>
                  <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Cetak &amp; Kop Dokumen Ujian</h2>
                  <p className="text-xs text-cyan-50/90 mt-0.5">
                    Cetak kartu peserta, daftar hadir, dan berita acara ujian per kelas format A4 &amp; F4.
                  </p>
                </div>
              </div>
              <button
                type="button"
                disabled={cetakTab !== 'berita' && classStudents.length === 0}
                onClick={() => window.print()}
                className="px-3.5 py-2 bg-white text-slate-900 hover:bg-cyan-50 disabled:opacity-50 disabled:cursor-not-allowed text-xs font-bold rounded-lg inline-flex items-center gap-1.5 shadow-sm cursor-pointer shrink-0 whitespace-nowrap"
              >
                <Printer className="w-4 h-4 text-teal-700" />
                <span>{printLabel}</span>
              </button>
            </div>
          </section>

          {msg && (
            <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2">
              <CheckCircle2 className="w-4 h-4 shrink-0" />
              <span>{msg}</span>
            </div>
          )}

          <div className="bg-white border border-slate-200 rounded-xl p-3 flex flex-wrap items-center justify-between gap-3 shadow-xs">
            <div className="flex flex-wrap items-center gap-2.5">
              <div className="inline-flex items-center gap-1 bg-slate-100 p-1 rounded-lg border border-slate-200">
                {tabs.map((t) => {
                  const active = cetakTab === t.key;
                  return (
                    <button
                      key={t.key}
                      type="button"
                      onClick={() => setCetakTab(t.key)}
                      className={`px-3 py-1.5 text-xs font-semibold rounded-md transition-colors cursor-pointer whitespace-nowrap ${
                        active
                          ? 'bg-teal-600 text-white shadow-xs'
                          : 'text-slate-600 hover:text-slate-900 hover:bg-white/70'
                      }`}
                    >
                      {t.label}
                    </button>
                  );
                })}
              </div>
              {renderLevelKelasFilter('focus:ring-teal-500')}
              <div className="inline-flex items-center gap-1 bg-indigo-50 p-1 rounded-lg border border-indigo-200/80">
                <button
                  type="button"
                  onClick={() => setPaperSize('A4')}
                  className={`px-2.5 py-1 text-[11px] font-bold rounded-md transition-colors cursor-pointer whitespace-nowrap ${
                    paperSize === 'A4'
                      ? 'bg-indigo-600 text-white shadow-xs'
                      : 'text-indigo-700 hover:text-indigo-900 hover:bg-white/80'
                  }`}
                >
                  A4 (210×297)
                </button>
                <button
                  type="button"
                  onClick={() => setPaperSize('F4')}
                  className={`px-2.5 py-1 text-[11px] font-bold rounded-md transition-colors cursor-pointer whitespace-nowrap ${
                    paperSize === 'F4'
                      ? 'bg-indigo-600 text-white shadow-xs'
                      : 'text-indigo-700 hover:text-indigo-900 hover:bg-white/80'
                  }`}
                >
                  F4 (215×330)
                </button>
              </div>
            </div>
            <div className="flex flex-wrap items-center gap-2.5">
              <button
                type="button"
                onClick={() => setShowPetugasPanel((v) => !v)}
                className={`px-3 py-1.5 text-xs font-semibold rounded-lg border inline-flex items-center gap-1.5 cursor-pointer transition-colors whitespace-nowrap ${
                  showPetugasPanel
                    ? 'bg-teal-600 text-white border-teal-600 shadow-xs'
                    : 'bg-slate-50 text-slate-700 border-slate-300 hover:bg-teal-50 hover:border-teal-300 hover:text-teal-800'
                }`}
              >
                <Settings className="w-3.5 h-3.5" />
                <span>Proktor &amp; Pengawas</span>
              </button>
              <span className="text-xs font-semibold text-slate-600 tabular-nums">
                {classStudents.length} peserta · Kelas {effectiveKelas?.nama_kelas || '-'}
              </span>
            </div>
          </div>

          {showPetugasPanel && (
            <form
              onSubmit={(e) => void handleSavePetugas(e)}
              className="bg-white border border-teal-200 rounded-xl p-4 shadow-xs space-y-3"
            >
              <div className="flex items-center justify-between gap-2">
                <div>
                  <h3 className="text-xs font-bold text-slate-900">
                    Pengaturan Proktor, Pengawas Ruang, NIP &amp; Foto Profil Siswa
                  </h3>
                  <p className="text-[11px] text-slate-500 mt-0.5">
                    Petugas tampil di Daftar Hadir &amp; Berita Acara. Foto profil diambil terpisah dari Galeri Folder Tersimpan (Google Drive).
                  </p>
                </div>
                <button
                  type="button"
                  onClick={() => setShowPetugasPanel(false)}
                  className="p-1 text-slate-400 hover:text-slate-700 rounded cursor-pointer"
                  aria-label="Tutup pengaturan"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
              <datalist id="cbt2-guru-list">
                {db.master_guru.map((g) => (
                  <option key={g.id_guru} value={g.nama_guru}>
                    {g.nip ? `NIP. ${g.nip}` : ''}
                  </option>
                ))}
              </datalist>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div className="bg-slate-50/80 border border-slate-200 rounded-lg p-3 space-y-2.5">
                  <div className="text-[11px] font-bold text-teal-800 uppercase tracking-wide">
                    Proktor CBT
                  </div>
                  <div className="space-y-1">
                    <label className="block text-[11px] font-semibold text-slate-600">
                      Nama Proktor CBT
                    </label>
                    <input
                      type="text"
                      list="cbt2-guru-list"
                      value={proktorInput}
                      onChange={(e) => {
                        const val = e.target.value;
                        setProktorInput(val);
                        const autoNip = findGuruNip(val);
                        if (autoNip) setProktorNipInput(autoNip);
                      }}
                      placeholder="Contoh: Hendra Wijaya, S.Kom."
                      className="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
                    />
                  </div>
                  <div className="space-y-1">
                    <label className="block text-[11px] font-semibold text-slate-600">
                      NIP Proktor
                    </label>
                    <input
                      type="text"
                      value={proktorNipInput}
                      onChange={(e) => setProktorNipInput(e.target.value)}
                      placeholder="Contoh: 198204152008012011"
                      className="w-full px-3 py-1.5 text-xs font-mono bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
                    />
                  </div>
                </div>

                <div className="bg-slate-50/80 border border-slate-200 rounded-lg p-3 space-y-2.5">
                  <div className="text-[11px] font-bold text-teal-800 uppercase tracking-wide">
                    Pengawas Ruang
                  </div>
                  <div className="space-y-1">
                    <label className="block text-[11px] font-semibold text-slate-600">
                      Nama Pengawas Ruang
                    </label>
                    <input
                      type="text"
                      list="cbt2-guru-list"
                      value={pengawasInput}
                      onChange={(e) => {
                        const val = e.target.value;
                        setPengawasInput(val);
                        const autoNip = findGuruNip(val);
                        if (autoNip) setPengawasNipInput(autoNip);
                      }}
                      placeholder="Contoh: Budi Santoso, S.Pd."
                      className="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
                    />
                  </div>
                  <div className="space-y-1">
                    <label className="block text-[11px] font-semibold text-slate-600">
                      NIP Pengawas Ruang
                    </label>
                    <input
                      type="text"
                      value={pengawasNipInput}
                      onChange={(e) => setPengawasNipInput(e.target.value)}
                      placeholder="Contoh: 198609212010011008"
                      className="w-full px-3 py-1.5 text-xs font-mono bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
                    />
                  </div>
                </div>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                <div className="bg-sky-50/70 border border-sky-200 rounded-lg p-3 space-y-2">
                  <div className="flex items-center justify-between gap-2">
                    <div className="text-[11px] font-bold text-sky-900 uppercase tracking-wide">
                      Foto Profil Siswa Laki-laki (L)
                    </div>
                    {fotoProfilLInput.trim() && (
                      <button
                        type="button"
                        onClick={() => setFotoProfilLInput('')}
                        className="text-[11px] font-semibold text-rose-600 hover:text-rose-800 inline-flex items-center gap-1 cursor-pointer"
                      >
                        <Trash2 className="w-3 h-3" />
                        <span>Reset</span>
                      </button>
                    )}
                  </div>
                  <div className="flex items-center gap-3">
                    <div className="w-[54px] h-[68px] rounded-lg overflow-hidden border border-sky-300 bg-white shadow-xs shrink-0">
                      <img
                        src={configuredAvatarL || STUDENT_AVATAR_L}
                        alt="Pratinjau Foto Profil Laki-laki"
                        className="w-full h-full object-cover object-top"
                        referrerPolicy="no-referrer"
                      />
                    </div>
                    <div className="flex-1 min-w-0 space-y-1.5">
                      <div className="text-[11px] text-slate-600 truncate font-mono" title={fotoProfilLInput || 'Default bawaan'}>
                        {fotoProfilLInput.trim() ? fotoProfilLInput.trim() : 'Default bawaan siswa laki-laki'}
                      </div>
                      <button
                        type="button"
                        onClick={() => openMediaModal('L')}
                        className="px-3 py-1.5 text-[11px] font-semibold text-white bg-sky-600 hover:bg-sky-700 rounded-lg inline-flex items-center gap-1.5 cursor-pointer shadow-xs"
                      >
                        <FolderOpen className="w-3.5 h-3.5" />
                        <span>Pilih dari Galeri Drive</span>
                      </button>
                      <div className="text-[10px] text-slate-500">
                        Folder ID: <span className="font-mono">{mediaDriveFolderId}</span>
                      </div>
                    </div>
                  </div>
                </div>

                <div className="bg-rose-50/70 border border-rose-200 rounded-lg p-3 space-y-2">
                  <div className="flex items-center justify-between gap-2">
                    <div className="text-[11px] font-bold text-rose-900 uppercase tracking-wide">
                      Foto Profil Siswa Perempuan (P)
                    </div>
                    {fotoProfilPInput.trim() && (
                      <button
                        type="button"
                        onClick={() => setFotoProfilPInput('')}
                        className="text-[11px] font-semibold text-rose-600 hover:text-rose-800 inline-flex items-center gap-1 cursor-pointer"
                      >
                        <Trash2 className="w-3 h-3" />
                        <span>Reset</span>
                      </button>
                    )}
                  </div>
                  <div className="flex items-center gap-3">
                    <div className="w-[54px] h-[68px] rounded-lg overflow-hidden border border-rose-300 bg-white shadow-xs shrink-0">
                      <img
                        src={configuredAvatarP || STUDENT_AVATAR_P}
                        alt="Pratinjau Foto Profil Perempuan"
                        className="w-full h-full object-cover object-top"
                        referrerPolicy="no-referrer"
                      />
                    </div>
                    <div className="flex-1 min-w-0 space-y-1.5">
                      <div className="text-[11px] text-slate-600 truncate font-mono" title={fotoProfilPInput || 'Default bawaan'}>
                        {fotoProfilPInput.trim() ? fotoProfilPInput.trim() : 'Default bawaan siswa perempuan'}
                      </div>
                      <button
                        type="button"
                        onClick={() => openMediaModal('P')}
                        className="px-3 py-1.5 text-[11px] font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg inline-flex items-center gap-1.5 cursor-pointer shadow-xs"
                      >
                        <FolderOpen className="w-3.5 h-3.5" />
                        <span>Pilih dari Galeri Drive</span>
                      </button>
                      <div className="text-[10px] text-slate-500">
                        Folder ID: <span className="font-mono">{mediaDriveFolderId}</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div className="flex justify-end pt-0.5">
                <button
                  type="submit"
                  disabled={savingPetugas}
                  className="px-4 py-1.5 bg-teal-600 hover:bg-teal-700 disabled:opacity-60 text-white text-xs font-bold rounded-lg inline-flex items-center justify-center gap-1.5 shadow-xs cursor-pointer whitespace-nowrap h-[34px]"
                >
                  <Save className="w-3.5 h-3.5" />
                  <span>{savingPetugas ? 'Menyimpan...' : 'Simpan Pengaturan'}</span>
                </button>
              </div>
            </form>
          )}
        </div>

        {cetakTab === 'kartu' &&
          (classStudents.length === 0 ? (
            <div className="bg-white border border-dashed border-cyan-300 rounded-xl p-8 text-center text-xs text-slate-500">
              Belum ada peserta ujian terdaftar pada kelas {effectiveKelas?.nama_kelas || '-'}.
            </div>
          ) : (
            <div className="space-y-5 print:space-y-0">
              <div className="no-print print:hidden flex flex-wrap items-center justify-between gap-2 bg-gradient-to-r from-teal-50/90 via-white to-indigo-50/90 border border-teal-200/80 rounded-xl px-3.5 py-2 text-[11px] text-slate-600 shadow-2xs">
                <div className="flex flex-wrap items-center gap-2">
                  <span className="inline-flex items-center gap-1.5 font-bold text-teal-900">
                    <span className="w-2 h-2 rounded-full bg-teal-600" />
                    Pratinjau Kartu Ujian
                  </span>
                  <span className="text-slate-300">|</span>
                  <span>
                    Kertas <strong className="text-indigo-800">{paperSize}</strong>{' '}
                    ({isF4 ? '215 × 330 mm' : '210 × 297 mm'})
                  </span>
                  <span className="px-2 py-0.5 rounded-md bg-indigo-100/80 text-indigo-800 font-semibold tabular-nums">
                    {isF4 ? '2 × 4 = 8 kartu/lembar' : '2 × 3 = 6 kartu/lembar'}
                  </span>
                </div>
                <span className="font-mono font-semibold text-slate-700 tabular-nums">
                  {classStudents.length} kartu · {kartuChunks.length} lembar
                </span>
              </div>

              {kartuChunks.map((chunk, sheetIdx) => (
                <div
                  key={`sheet-${paperSize}-${sheetIdx}`}
                  className="cbt2-kartu-sheet-break overflow-x-auto pb-2 print:overflow-visible print:pb-0"
                >
                  <div className="no-print print:hidden flex items-center justify-between mx-auto mb-1.5 px-1 text-[11px] text-slate-500"
                    style={{ width: isF4 ? '215mm' : '210mm', maxWidth: '100%' }}
                  >
                    <span>
                      Lembar <strong className="text-slate-700">{sheetIdx + 1}</strong> dari{' '}
                      <strong className="text-slate-700">{kartuChunks.length}</strong> · Format{' '}
                      <strong className="text-slate-700">{paperSize}</strong> ({isF4 ? '215 × 330 mm' : '210 × 297 mm'})
                    </span>
                    <span className="font-mono text-slate-600 tabular-nums">
                      {chunk.length} / {cardsPerSheet} kartu
                    </span>
                  </div>

                  <div
                    style={{
                      fontFamily: 'Arial, Helvetica, sans-serif',
                      padding: '8mm',
                    }}
                    className={`cbt2-kartu-sheet cbt2-print-sheet shrink-0 box-border mx-auto bg-white border border-slate-300 rounded-xl shadow-sm text-slate-900 ${
                      isF4
                        ? 'w-[215mm] min-w-[215mm] max-w-[215mm] min-h-[330mm]'
                        : 'w-[210mm] min-w-[210mm] max-w-[210mm] min-h-[297mm]'
                    }`}
                  >
                    <div
                      className={`cbt2-kartu-grid grid grid-cols-2 ${
                        isF4 ? 'gap-[3.5mm]' : 'gap-[4mm]'
                      }`}
                    >
                      {chunk.map((s, localIdx) => {
                        const globalIdx = sheetIdx * cardsPerSheet + localIdx;
                        const ks = db.kelas_siswa.find((k) => k.id_siswa === s.id_siswa && k.id_tp === activeTp);
                        const kls = db.master_kelas.find((c) => c.id_kelas === ks?.id_kelas) || effectiveKelas;
                        const np = db.cbt_nomor_peserta.find((n) => n.id_siswa === s.id_siswa && n.id_tp === activeTp);
                        const ss = db.cbt_sesi_siswa.find((x) => x.siswa_id === s.id_siswa && x.tp_id === activeTp);
                        const ruang = db.cbt_ruang.find((r) => r.id_ruang === ss?.ruang_id);
                        const sesi = db.cbt_sesi.find((se) => se.id_sesi === ss?.sesi_id);
                        const isFemale = (s.jenis_kelamin || '').toUpperCase() === 'P';
                        const isMale = (s.jenis_kelamin || '').toUpperCase() === 'L';
                        const jkLabel = isFemale ? 'Perempuan' : isMale ? 'Laki-laki' : '-';
                        const seqLabel = String(globalIdx + 1).padStart(2, '0');

                        return (
                          <article
                            key={s.id_siswa}
                            className={`cbt2-kartu-card relative flex flex-col justify-between overflow-hidden bg-white border border-[#b4c5d8] border-t-[2.5px] border-t-[#1e3a5f] rounded-[1.8mm] text-slate-900 shadow-2xs print:shadow-none break-inside-avoid ${
                              isF4 ? 'h-[74.5mm]' : 'h-[89mm]'
                            }`}
                          >
                            {/* Card Body */}
                            <div
                              className={`relative flex-1 min-h-0 flex flex-col justify-between ${
                                isF4 ? 'px-[2.6mm] pt-[1.8mm] pb-[1.3mm]' : 'px-[3.2mm] pt-[2.2mm] pb-[1.6mm]'
                              }`}
                            >
                              {renderCardKop()}

                              {/* Simple Single-Color Title Strip */}
                              <div
                                className={`flex items-center justify-between gap-2 bg-[#eef3f8] border-y border-[#cbd8e6] rounded-[0.8mm] ${
                                  isF4 ? 'px-[1.8mm] py-[0.75mm] mt-[0.65mm]' : 'px-[2.2mm] py-[0.95mm] mt-[0.85mm]'
                                }`}
                              >
                                <span
                                  className={`font-bold uppercase tracking-[0.06em] text-[#1e3a5f] truncate ${
                                    isF4 ? 'text-[6.6pt]' : 'text-[7.4pt]'
                                  }`}
                                >
                                  Kartu Peserta Ujian CBT
                                </span>
                                <span
                                  className={`font-mono font-semibold text-[#355478] tabular-nums shrink-0 ${
                                    isF4 ? 'text-[5.6pt]' : 'text-[6.2pt]'
                                  }`}
                                >
                                  TA {activeTpObj?.tahun || '2026/2027'} · #{seqLabel}
                                </span>
                              </div>

                              <div
                                className={`flex items-center my-auto ${
                                  isF4 ? 'gap-[2.5mm] py-[1mm]' : 'gap-[3mm] py-[1.4mm]'
                                }`}
                              >
                                {/* Simple Framed Student Photo */}
                                <div
                                  className={`shrink-0 p-[0.5mm] rounded-[1.2mm] border border-[#b9cade] bg-[#f8fafc] ${
                                    isF4 ? 'w-[19.5mm] h-[25.5mm]' : 'w-[23.5mm] h-[30.5mm]'
                                  }`}
                                >
                                  <img
                                    src={resolveStudentPhoto(s.foto, s.jenis_kelamin)}
                                    alt={s.nama}
                                    className="w-full h-full object-cover object-top rounded-[0.8mm]"
                                    referrerPolicy="no-referrer"
                                  />
                                </div>

                                {/* Student Identity (without Username) */}
                                <div className={`flex-1 min-w-0 ${isF4 ? 'space-y-[1mm]' : 'space-y-[1.4mm]'}`}>
                                  {/* Simple Soft-Tinted No. Peserta Box */}
                                  <div
                                    className={`bg-[#f2f6fa] border border-[#bfd0e2] rounded-[1.1mm] ${
                                      isF4 ? 'px-[1.8mm] py-[0.8mm]' : 'px-[2.2mm] py-[1mm]'
                                    }`}
                                  >
                                    <div
                                      className={`uppercase font-semibold tracking-[0.06em] text-[#355478] leading-none ${
                                        isF4 ? 'text-[4.9pt]' : 'text-[5.5pt]'
                                      }`}
                                    >
                                      Nomor Peserta
                                    </div>
                                    <div
                                      className={`font-mono font-bold text-slate-900 tracking-tight truncate leading-tight mt-[0.35mm] ${
                                        isF4 ? 'text-[7.6pt]' : 'text-[8.8pt]'
                                      }`}
                                    >
                                      {np?.nomor_peserta || '-'}
                                    </div>
                                  </div>

                                  {/* Biodata Rows */}
                                  <div
                                    className={`${
                                      isF4 ? 'space-y-[0.55mm] text-[6.3pt]' : 'space-y-[0.85mm] text-[7.2pt]'
                                    } leading-tight`}
                                  >
                                    <div className="flex items-start gap-[1mm]">
                                      <span className={`${isF4 ? 'w-[12.5mm]' : 'w-[14.5mm]'} shrink-0 text-slate-500 font-normal`}>
                                        Nama
                                      </span>
                                      <span className="text-slate-400">:</span>
                                      <span className="flex-1 min-w-0 font-bold text-slate-900 line-clamp-2 uppercase">
                                        {s.nama}
                                      </span>
                                    </div>
                                    <div className="flex items-baseline gap-[1mm]">
                                      <span className={`${isF4 ? 'w-[12.5mm]' : 'w-[14.5mm]'} shrink-0 text-slate-500 font-normal`}>
                                        J. Kelamin
                                      </span>
                                      <span className="text-slate-400">:</span>
                                      <span className="flex-1 min-w-0 font-medium text-slate-800 truncate">
                                        {jkLabel}
                                      </span>
                                    </div>
                                    <div className="flex items-baseline gap-[1mm]">
                                      <span className={`${isF4 ? 'w-[12.5mm]' : 'w-[14.5mm]'} shrink-0 text-slate-500 font-normal`}>
                                        Kelas
                                      </span>
                                      <span className="text-slate-400">:</span>
                                      <span className="flex-1 min-w-0 font-bold text-[#1e3a5f] truncate">
                                        {kls?.nama_kelas || '-'}
                                      </span>
                                    </div>
                                  </div>

                                  {/* Ruang & Sesi Uniform Boxes */}
                                  <div className={`flex items-center gap-[1.2mm] pt-[0.3mm] ${isF4 ? 'text-[5.7pt]' : 'text-[6.3pt]'}`}>
                                    <span className="inline-flex items-center gap-[0.8mm] px-[1.5mm] py-[0.45mm] rounded-[0.9mm] bg-[#f8fafc] border border-[#cbd5e1] font-semibold text-slate-800 truncate max-w-[54%]">
                                      <span className="text-[#355478] font-medium">R:</span>
                                      <span className="truncate">{ruang?.nama_ruang || '-'}</span>
                                    </span>
                                    <span className="inline-flex items-center gap-[0.8mm] px-[1.5mm] py-[0.45mm] rounded-[0.9mm] bg-[#f8fafc] border border-[#cbd5e1] font-semibold text-slate-800 truncate max-w-[46%]">
                                      <span className="text-[#355478] font-medium">S:</span>
                                      <span className="truncate">{sesi?.nama_sesi || '-'}</span>
                                    </span>
                                  </div>
                                </div>
                              </div>
                            </div>

                            {/* Simple Soft-Tinted Card Footer */}
                            <div
                              className={`relative shrink-0 bg-[#f8fafc] border-t border-[#d5e0ec] flex items-center justify-between gap-2 ${
                                isF4 ? 'px-[2.6mm] h-[12mm]' : 'px-[3.2mm] h-[14.2mm]'
                              }`}
                            >
                              <div className="min-w-0 leading-tight">
                                <div
                                  className={`font-semibold text-[#1e3a5f] truncate ${
                                    isF4 ? 'text-[5.4pt]' : 'text-[6pt]'
                                  }`}
                                >
                                  Wajib dibawa saat ujian CBT
                                </div>
                                <div
                                  className={`text-slate-500 italic truncate ${
                                    isF4 ? 'text-[5pt]' : 'text-[5.5pt]'
                                  }`}
                                >
                                  {schoolCity ? `${schoolCity} · ` : ''}Panitia Ujian Sekolah
                                </div>
                              </div>
                              <div className="relative text-center shrink-0 leading-tight min-w-[30mm] max-w-[46mm]">
                                <div className={`text-slate-600 font-medium ${isF4 ? 'text-[4.9pt]' : 'text-[5.5pt]'}`}>
                                  Kepala Sekolah,
                                </div>
                                <div
                                  className={`relative w-full flex items-center justify-center ${
                                    isF4 ? 'h-[3.6mm]' : 'h-[4.6mm]'
                                  }`}
                                >
                                  {principalSignatureUrl && (() => {
                                    const s = isF4 ? 0.37 : 0.45;
                                    return (
                                      <img
                                        src={principalSignatureUrl}
                                        alt="Tanda Tangan Kepala Sekolah"
                                        style={{
                                          maxHeight: `${(stampSigLayout.principalSignatureSize * s).toFixed(2)}mm`,
                                          maxWidth: `${(stampSigLayout.principalSignatureSize * 2.375 * s).toFixed(2)}mm`,
                                          transform: `translate(${(stampSigLayout.principalSignatureOffsetX * s).toFixed(2)}mm, ${(stampSigLayout.principalSignatureOffsetY * s).toFixed(2)}mm)`,
                                        }}
                                        className={`pointer-events-none select-none relative object-contain mix-blend-multiply ${
                                          isStampFront ? 'z-0' : 'z-20'
                                        }`}
                                        referrerPolicy="no-referrer"
                                      />
                                    );
                                  })()}
                                  {schoolStampUrl && (() => {
                                    const s = isF4 ? 0.37 : 0.45;
                                    return (
                                      <img
                                        src={schoolStampUrl}
                                        alt="Stempel Sekolah"
                                        style={{
                                          left: `calc(0.5mm + ${(stampSigLayout.schoolStampOffsetX * s).toFixed(2)}mm)`,
                                          top: `calc(50% + ${(stampSigLayout.schoolStampOffsetY * s).toFixed(2)}mm)`,
                                          transform: 'translateY(-50%)',
                                          width: `${(stampSigLayout.schoolStampSize * s).toFixed(2)}mm`,
                                          height: `${(stampSigLayout.schoolStampSize * s).toFixed(2)}mm`,
                                          opacity: stampSigLayout.schoolStampOpacity / 100,
                                        }}
                                        className={`pointer-events-none select-none absolute object-contain ${
                                          isStampFront ? 'z-20 mix-blend-normal' : 'z-0 mix-blend-multiply'
                                        }`}
                                        referrerPolicy="no-referrer"
                                      />
                                    );
                                  })()}
                                </div>
                                <div
                                  className={`relative font-bold text-slate-900 truncate underline underline-offset-[1.5px] ${
                                    isStampFront ? 'z-0' : 'z-20'
                                  } ${isF4 ? 'text-[5.1pt]' : 'text-[5.7pt]'}`}
                                >
                                  {principalName || '....................'}
                                </div>
                                <div
                                  className={`relative font-mono text-slate-600 truncate ${
                                    isStampFront ? 'z-0' : 'z-20'
                                  } ${isF4 ? 'text-[4.4pt]' : 'text-[4.9pt]'}`}
                                >
                                  NIP. {principalNip || '....................'}
                                </div>
                              </div>
                            </div>
                          </article>
                        );
                      })}
                    </div>
                  </div>
                </div>
              ))}
            </div>
          ))}

        {cetakTab === 'absen' &&
          (classStudents.length === 0 ? (
            <div className="bg-white border border-dashed border-cyan-300 rounded-xl p-8 text-center text-xs text-slate-500">
              Belum ada peserta ujian terdaftar pada kelas {effectiveKelas?.nama_kelas || '-'}.
            </div>
          ) : (
            <div className="overflow-x-auto pb-2 print:overflow-visible print:pb-0">
              <div className="no-print print:hidden flex items-center justify-between max-w-full mx-auto mb-2 px-1 text-[11px] text-slate-500">
                <span>
                  Pratinjau Daftar Hadir · Format <strong className="text-slate-700">{paperSize}</strong> ({paperSize === 'F4' ? '215 × 330 mm' : '210 × 297 mm'})
                </span>
                <span className="font-mono text-slate-600">
                  {classStudents.length} peserta · Kelas {effectiveKelas?.nama_kelas || '-'}
                </span>
              </div>
              <article
                style={{
                  fontFamily: 'Arial, Helvetica, sans-serif',
                  paddingTop: '12mm',
                  paddingBottom: '12mm',
                  paddingLeft: '14mm',
                  paddingRight: '14mm',
                }}
                className={`cbt2-print-sheet shrink-0 box-border mx-auto bg-white border border-slate-300 rounded-xl shadow-sm text-black print:rounded-none print:border-0 print:!p-0 print:shadow-none print:w-full print:min-w-0 print:max-w-none print:min-h-0 flex flex-col ${sheetSizeClass}`}
              >
                {renderStsKop(
                  `Tahun Pelajaran ${activeTpObj?.tahun || '2026/2027'} · Semester ${activeSmtObj?.nama_smt || '-'}`,
                  false,
                  'Daftar Hadir Peserta Ujian Berbasis Komputer (CBT)'
                )}

                <div className="grid grid-cols-2 gap-x-6 gap-y-1 text-[9.5pt] text-slate-900 mb-[3.5mm]">
                  <div className="space-y-1">
                    <div className="flex items-baseline gap-1.5">
                      <span className="w-[30mm] shrink-0 text-slate-700">Kelas / Rombel</span>
                      <span>:</span>
                      <strong className="font-bold text-black">{effectiveKelas?.nama_kelas || '-'}</strong>
                    </div>
                    <div className="flex items-baseline gap-1.5">
                      <span className="w-[30mm] shrink-0 text-slate-700">Jumlah Peserta</span>
                      <span>:</span>
                      <strong className="font-bold text-black tabular-nums">{classStudents.length} siswa</strong>
                    </div>
                    <div className="flex items-baseline gap-1.5">
                      <span className="w-[30mm] shrink-0 text-slate-700">Mata Pelajaran</span>
                      <span>:</span>
                      <span className="flex-1 border-b border-dotted border-slate-500 h-[3.8mm]" />
                    </div>
                  </div>
                  <div className="space-y-1">
                    <div className="flex items-baseline gap-1.5">
                      <span className="w-[30mm] shrink-0 text-slate-700">Tahun Pelajaran</span>
                      <span>:</span>
                      <strong className="font-bold text-black">{activeTpObj?.tahun || '2026/2027'}</strong>
                    </div>
                    <div className="flex items-baseline gap-1.5">
                      <span className="w-[30mm] shrink-0 text-slate-700">Semester</span>
                      <span>:</span>
                      <strong className="font-bold text-black">{activeSmtObj?.nama_smt || '-'}</strong>
                    </div>
                    <div className="flex items-baseline gap-1.5">
                      <span className="w-[30mm] shrink-0 text-slate-700">Hari / Tanggal</span>
                      <span>:</span>
                      <span className="flex-1 border-b border-dotted border-slate-500 h-[3.8mm]" />
                    </div>
                  </div>
                </div>

                <table className="w-full border-collapse border border-black text-[9.5pt]">
                  <thead>
                    <tr className="bg-slate-100 text-black font-bold">
                      <th className="border border-black px-2 py-2 text-center w-[10mm]">No</th>
                      <th className="border border-black px-2.5 py-2 text-center w-[34mm]">No. Peserta</th>
                      <th className="border border-black px-2.5 py-2 text-left">Nama Lengkap Siswa</th>
                      <th className="border border-black px-1.5 py-2 text-center w-[11mm]">L/P</th>
                      <th className="border border-black px-2 py-2 text-center w-[22mm]">Kelas</th>
                      <th className="border border-black px-2.5 py-2 text-center w-[46mm]">Tanda Tangan</th>
                    </tr>
                  </thead>
                  <tbody>
                    {classStudents.map((s, idx) => {
                      const ks = db.kelas_siswa.find((k) => k.id_siswa === s.id_siswa && k.id_tp === activeTp);
                      const kls = db.master_kelas.find((c) => c.id_kelas === ks?.id_kelas) || effectiveKelas;
                      const np = db.cbt_nomor_peserta.find((n) => n.id_siswa === s.id_siswa && n.id_tp === activeTp);
                      const isOdd = idx % 2 === 0;
                      const rowPad = paperSize === 'F4' ? 'py-2.5' : 'py-2';
                      const jkShort =
                        (s.jenis_kelamin || '').toUpperCase() === 'P'
                          ? 'P'
                          : (s.jenis_kelamin || '').toUpperCase() === 'L'
                            ? 'L'
                            : '-';
                      return (
                        <tr key={s.id_siswa} className="break-inside-avoid">
                          <td className={`border border-black px-2 ${rowPad} text-center tabular-nums`}>{idx + 1}</td>
                          <td className={`border border-black px-2.5 ${rowPad} font-mono text-center text-[9pt]`}>
                            {np?.nomor_peserta || '-'}
                          </td>
                          <td className={`border border-black px-2.5 ${rowPad} font-medium text-black`}>{s.nama}</td>
                          <td className={`border border-black px-1.5 ${rowPad} text-center`}>{jkShort}</td>
                          <td className={`border border-black px-2 ${rowPad} text-center`}>{kls?.nama_kelas || '-'}</td>
                          <td
                            className={`border border-black px-3 ${rowPad} text-slate-600 text-[9pt] ${
                              isOdd ? 'text-left' : 'text-right'
                            }`}
                          >
                            {idx + 1}. ........................
                          </td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>

                <div
                  className={`grid grid-cols-2 gap-8 text-[9.5pt] text-black break-inside-avoid ${
                    paperSize === 'F4' ? 'pt-9' : 'pt-7'
                  }`}
                >
                  <div className="text-center space-y-14">
                    <div>
                      <div>Mengetahui,</div>
                      <div className="font-bold">Proktor CBT</div>
                    </div>
                    <div className="space-y-0.5">
                      <div className="font-bold underline underline-offset-4">
                        {proktorName || '........................................'}
                      </div>
                      <div className="text-[9pt] text-slate-700 font-mono">
                        NIP. {proktorNip || '................................'}
                      </div>
                    </div>
                  </div>
                  <div className="text-center space-y-14">
                    <div>
                      <div>{schoolCity ? `${schoolCity}, ............................` : '............................'}</div>
                      <div className="font-bold">Pengawas Ruang</div>
                    </div>
                    <div className="space-y-0.5">
                      <div className="font-bold underline underline-offset-4">
                        {pengawasName || '........................................'}
                      </div>
                      <div className="text-[9pt] text-slate-700 font-mono">
                        NIP. {pengawasNip || '................................'}
                      </div>
                    </div>
                  </div>
                </div>
              </article>
            </div>
          ))}

        {cetakTab === 'berita' && (
          <div className="overflow-x-auto pb-2 print:overflow-visible print:pb-0">
            <div className="no-print print:hidden flex items-center justify-between max-w-full mx-auto mb-2 px-1 text-[11px] text-slate-500">
              <span>
                Pratinjau Berita Acara · Format <strong className="text-slate-700">{paperSize}</strong> ({paperSize === 'F4' ? '215 × 330 mm' : '210 × 297 mm'})
              </span>
              <span className="font-mono text-slate-600">
                Kelas {effectiveKelas?.nama_kelas || '-'} · {classStudents.length} peserta
              </span>
            </div>
            <article
              style={{
                fontFamily: 'Arial, Helvetica, sans-serif',
                paddingTop: '12mm',
                paddingBottom: '12mm',
                paddingLeft: '14mm',
                paddingRight: '14mm',
              }}
              className={`cbt2-print-sheet shrink-0 box-border mx-auto bg-white border border-slate-300 rounded-xl shadow-sm text-[10pt] leading-[1.55] text-black print:rounded-none print:border-0 print:!p-0 print:shadow-none print:w-full print:min-w-0 print:max-w-none print:min-h-0 flex flex-col ${sheetSizeClass} ${
                paperSize === 'F4' ? 'space-y-4' : 'space-y-3'
              }`}
            >
              {renderStsKop(
                `Tahun Pelajaran ${activeTpObj?.tahun || '2026/2027'} · Semester ${activeSmtObj?.nama_smt || '-'}`,
                false,
                'Berita Acara Pelaksanaan Ujian Berbasis Komputer (CBT)'
              )}

              <p className="text-justify">
                Pada hari ini <strong className="inline-block min-w-[26mm] border-b border-dotted border-slate-700">&nbsp;</strong>{' '}
                tanggal <strong className="inline-block min-w-[12mm] border-b border-dotted border-slate-700">&nbsp;</strong>{' '}
                bulan <strong className="inline-block min-w-[26mm] border-b border-dotted border-slate-700">&nbsp;</strong>{' '}
                tahun <strong className="inline-block min-w-[16mm] border-b border-dotted border-slate-700">&nbsp;</strong>, telah
                diselenggarakan Ujian Berbasis Komputer (CBT) di <strong>{schoolName}</strong> dengan rincian pelaksanaan sebagai berikut:
              </p>

              <table className="w-full text-[10pt]">
                <tbody>
                  <tr>
                    <td className="py-1.5 w-[56mm] text-slate-800">Kelas / Rombel</td>
                    <td className="py-1.5 w-[4mm] text-center">:</td>
                    <td className="py-1.5 font-bold text-black">{effectiveKelas?.nama_kelas || '-'}</td>
                  </tr>
                  <tr>
                    <td className="py-1.5 text-slate-800">Tahun Pelajaran / Semester</td>
                    <td className="py-1.5 text-center">:</td>
                    <td className="py-1.5 font-bold text-black">
                      {activeTpObj?.tahun || '2026/2027'} / {activeSmtObj?.nama_smt || '-'}
                    </td>
                  </tr>
                  <tr>
                    <td className="py-1.5 text-slate-800">Mata Pelajaran</td>
                    <td className="py-1.5 text-center">:</td>
                    <td className="py-1.5">
                      <span className="inline-block w-full border-b border-dotted border-slate-600">&nbsp;</span>
                    </td>
                  </tr>
                  <tr>
                    <td className="py-1.5 text-slate-800">Ruang / Sesi Ujian</td>
                    <td className="py-1.5 text-center">:</td>
                    <td className="py-1.5">
                      <span className="inline-block w-full border-b border-dotted border-slate-600">&nbsp;</span>
                    </td>
                  </tr>
                  <tr>
                    <td className="py-1.5 text-slate-800">Waktu Pelaksanaan</td>
                    <td className="py-1.5 text-center">:</td>
                    <td className="py-1.5">
                      Pukul <span className="inline-block w-[18mm] border-b border-dotted border-slate-600">&nbsp;</span> s.d.{' '}
                      <span className="inline-block w-[18mm] border-b border-dotted border-slate-600">&nbsp;</span> WIB
                    </td>
                  </tr>
                  <tr>
                    <td className="py-1.5 text-slate-800">Jumlah Peserta Terdaftar</td>
                    <td className="py-1.5 text-center">:</td>
                    <td className="py-1.5 font-bold tabular-nums">{classStudents.length} orang</td>
                  </tr>
                  <tr>
                    <td className="py-1.5 text-slate-800">Jumlah Peserta Hadir</td>
                    <td className="py-1.5 text-center">:</td>
                    <td className="py-1.5">
                      <span className="inline-block w-[20mm] border-b border-dotted border-slate-600">&nbsp;</span> orang
                    </td>
                  </tr>
                  <tr>
                    <td className="py-1.5 text-slate-800">Jumlah Peserta Tidak Hadir</td>
                    <td className="py-1.5 text-center">:</td>
                    <td className="py-1.5">
                      <span className="inline-block w-[20mm] border-b border-dotted border-slate-600">&nbsp;</span> orang
                    </td>
                  </tr>
                  <tr>
                    <td className="py-1.5 text-slate-800 align-top">Nomor Peserta Tidak Hadir</td>
                    <td className="py-1.5 text-center align-top">:</td>
                    <td className="py-1.5">
                      <div className="space-y-2 pt-1">
                        <div className="border-b border-dotted border-slate-600 h-4" />
                        <div className="border-b border-dotted border-slate-600 h-4" />
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>

              <div className="space-y-1.5 pt-1">
                <div className="font-bold text-black">Catatan selama pelaksanaan ujian:</div>
                <div
                  className={`border border-black rounded-sm p-3 flex flex-col justify-between ${
                    paperSize === 'F4' ? 'min-h-[38mm]' : 'min-h-[26mm]'
                  }`}
                >
                  <div className="border-b border-dotted border-slate-400 h-5" />
                  <div className="border-b border-dotted border-slate-400 h-5" />
                  <div className="border-b border-dotted border-slate-400 h-5" />
                  {paperSize === 'F4' && <div className="border-b border-dotted border-slate-400 h-5" />}
                </div>
              </div>

              <p className="text-justify pt-1">
                Demikian berita acara ini dibuat dengan sesungguhnya untuk dapat dipergunakan sebagaimana mestinya.
              </p>

              <div
                className={`text-[10pt] text-black break-inside-avoid ${
                  paperSize === 'F4' ? 'pt-6 space-y-6' : 'pt-4 space-y-4'
                }`}
              >
                <div className="grid grid-cols-2 gap-8">
                  <div className={`text-center ${paperSize === 'F4' ? 'space-y-14' : 'space-y-11'}`}>
                    <div>
                      <div>&nbsp;</div>
                      <div className="font-bold">Proktor CBT</div>
                    </div>
                    <div className="space-y-0.5">
                      <div className="font-bold underline underline-offset-4">
                        {proktorName || '........................................'}
                      </div>
                      <div className="text-[9pt] text-slate-700 font-mono">
                        NIP. {proktorNip || '................................'}
                      </div>
                    </div>
                  </div>
                  <div className={`text-center ${paperSize === 'F4' ? 'space-y-14' : 'space-y-11'}`}>
                    <div>
                      <div>{schoolCity ? `${schoolCity}, ............................` : '............................'}</div>
                      <div className="font-bold">Pengawas Ruang</div>
                    </div>
                    <div className="space-y-0.5">
                      <div className="font-bold underline underline-offset-4">
                        {pengawasName || '........................................'}
                      </div>
                      <div className="text-[9pt] text-slate-700 font-mono">
                        NIP. {pengawasNip || '................................'}
                      </div>
                    </div>
                  </div>
                </div>

                <div className="flex justify-center">
                  <div className="relative text-center min-w-[68mm] flex flex-col items-center">
                    <div>
                      <div>Mengetahui,</div>
                      <div className="font-bold">Kepala Sekolah</div>
                    </div>
                    <div
                      className={`relative w-full flex items-center justify-center ${
                        paperSize === 'F4' ? 'h-[16mm]' : 'h-[13mm]'
                      }`}
                    >
                      {principalSignatureUrl && (
                        <img
                          src={principalSignatureUrl}
                          alt="Tanda Tangan Kepala Sekolah"
                          style={{
                            maxHeight: `${stampSigLayout.principalSignatureSize}mm`,
                            maxWidth: `${Math.round(stampSigLayout.principalSignatureSize * 2.375 * 10) / 10}mm`,
                            transform: `translate(${stampSigLayout.principalSignatureOffsetX}mm, ${stampSigLayout.principalSignatureOffsetY}mm)`,
                          }}
                          className={`pointer-events-none select-none relative object-contain mix-blend-multiply ${
                            isStampFront ? 'z-0' : 'z-20'
                          }`}
                          referrerPolicy="no-referrer"
                        />
                      )}
                      {schoolStampUrl && (
                        <img
                          src={schoolStampUrl}
                          alt="Stempel Sekolah"
                          style={{
                            left: `calc(2mm + ${stampSigLayout.schoolStampOffsetX}mm)`,
                            top: `calc(50% + ${stampSigLayout.schoolStampOffsetY}mm)`,
                            transform: 'translateY(-50%)',
                            width: `${stampSigLayout.schoolStampSize}mm`,
                            height: `${stampSigLayout.schoolStampSize}mm`,
                            opacity: stampSigLayout.schoolStampOpacity / 100,
                          }}
                          className={`pointer-events-none select-none absolute object-contain ${
                            isStampFront ? 'z-20 mix-blend-normal' : 'z-0 mix-blend-multiply'
                          }`}
                          referrerPolicy="no-referrer"
                        />
                      )}
                    </div>
                    <div className={`space-y-0.5 relative ${isStampFront ? 'z-0' : 'z-20'}`}>
                      <div className="font-bold underline underline-offset-4">
                        {principalName || '........................................'}
                      </div>
                      <div className="text-[9pt] text-slate-700 font-mono">
                        NIP. {principalNip || '................................'}
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </article>
          </div>
        )}

        {mediaTarget && (
          <div
            className="no-print fixed inset-0 z-[60] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            onClick={(e) => {
              if (e.target === e.currentTarget) setMediaTarget(null);
            }}
          >
            <div className="bg-white rounded-2xl shadow-2xl border border-indigo-100 max-w-3xl w-full overflow-hidden flex flex-col max-h-[85vh]">
              <div className="px-6 py-4 bg-gradient-to-r from-indigo-600 to-violet-600 text-white flex flex-wrap items-center justify-between gap-3">
                <div>
                  <h3 className="text-base font-bold flex items-center gap-2">
                    <FolderOpen className="w-5 h-5" />
                    <span>Galeri Folder Tersimpan (Google Drive)</span>
                  </h3>
                  <p className="text-xs text-indigo-100 mt-0.5">
                    Pilih foto profil untuk siswa{' '}
                    <span className="font-bold">
                      {mediaTarget === 'P' ? 'Perempuan (P)' : 'Laki-laki (L)'}
                    </span>{' '}
                    · Folder ID: <span className="font-mono font-semibold">{mediaDriveFolderId}</span>
                  </p>
                </div>
                <div className="flex items-center gap-2 shrink-0">
                  <a
                    href={`https://drive.google.com/drive/folders/${encodeURIComponent(mediaDriveFolderId)}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white"
                  >
                    <ExternalLink className="w-3.5 h-3.5" />
                    Buka Drive
                  </a>
                  <button
                    type="button"
                    onClick={() => void loadMediaLibrary()}
                    disabled={mediaLoading}
                    className="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer disabled:opacity-60"
                  >
                    <RefreshCw className={`w-3.5 h-3.5 ${mediaLoading ? 'animate-spin' : ''}`} />
                    Muat Ulang
                  </button>
                  <button
                    type="button"
                    onClick={() => setMediaTarget(null)}
                    className="text-xs font-semibold px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white cursor-pointer"
                  >
                    Tutup
                  </button>
                </div>
              </div>

              <div className="p-6 overflow-y-auto space-y-4 flex-1">
                {mediaNotice && (
                  <div className="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 leading-relaxed">
                    {mediaNotice}
                  </div>
                )}
                {mediaError && (
                  <div className="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-4 py-3">
                    {mediaError}
                  </div>
                )}

                <div className="flex flex-wrap items-center justify-between gap-3 p-4 rounded-xl bg-indigo-50/70 border border-indigo-200/80">
                  <div>
                    <span className="text-xs font-bold text-indigo-950 block">
                      Unggah Gambar Baru ke Google Drive
                    </span>
                    <span className="text-[11px] text-slate-600">
                      File akan otomatis disimpan ke folder Drive ID{' '}
                      <span className="font-mono">{mediaDriveFolderId}</span>
                    </span>
                  </div>
                  <div>
                    <input
                      type="file"
                      accept="image/png,image/jpeg,image/webp,image/gif"
                      onChange={(e) => void handleMediaUpload(e)}
                      disabled={mediaUploading}
                      className="hidden"
                      id="cbt2-media-upload-input"
                    />
                    <label
                      htmlFor="cbt2-media-upload-input"
                      className={`inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 rounded-xl shadow-xs cursor-pointer whitespace-nowrap ${
                        mediaUploading ? 'opacity-60 pointer-events-none' : ''
                      }`}
                    >
                      <ImagePlus className="w-4 h-4" />
                      {mediaUploading ? 'Mengunggah ke Drive...' : 'Pilih File & Unggah'}
                    </label>
                  </div>
                </div>

                {mediaLoading ? (
                  <div className="py-16 text-center text-sm text-slate-500">
                    Memuat galeri dari Google Drive...
                  </div>
                ) : mediaItems.length === 0 ? (
                  <div className="py-16 text-center text-sm text-slate-500">
                    Belum ada file gambar terbaca di folder Google Drive ini.
                  </div>
                ) : (
                  <div className="grid grid-cols-2 sm:grid-cols-3 gap-3.5">
                    {mediaItems.map((item) => {
                      const activeUrl = mediaTarget === 'L' ? fotoProfilLInput : fotoProfilPInput;
                      const isSelected = activeUrl.trim() === item.url;
                      return (
                        <div
                          key={item.fileId || item.filename}
                          onClick={() => handleSelectMediaItem(item)}
                          className={`group relative rounded-xl border p-3 flex flex-col gap-2 hover:shadow-md transition-all cursor-pointer ${
                            isSelected
                              ? 'border-indigo-500 bg-indigo-50/50 ring-2 ring-indigo-200'
                              : 'border-slate-200 bg-slate-50/70 hover:border-indigo-400'
                          }`}
                        >
                          <div className="h-28 rounded-lg bg-white border border-slate-200 overflow-hidden flex items-center justify-center p-1">
                            <img
                              src={resolveMediaAssetUrl(item.url)}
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
                            <div className="flex items-center justify-between text-[10px] text-slate-500">
                              <span>{(item.sizeBytes / 1024).toFixed(1)} KB</span>
                              <span className="text-emerald-600 font-semibold">Tersedia</span>
                            </div>
                          </div>
                          <button
                            type="button"
                            onClick={(e) => {
                              e.stopPropagation();
                              handleSelectMediaItem(item);
                            }}
                            className="w-full px-2.5 py-1 text-[11px] font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg text-center cursor-pointer"
                          >
                            {isSelected ? 'Terpilih' : 'Pilih'}
                          </button>
                        </div>
                      );
                    })}
                  </div>
                )}
              </div>

              <div className="px-6 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-end">
                <button
                  type="button"
                  onClick={() => setMediaTarget(null)}
                  className="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 rounded-xl cursor-pointer"
                >
                  Batal
                </button>
              </div>
            </div>
          </div>
        )}
      </div>
    );
  }

  // --- STATUS SISWA REAL-TIME & RESET ---
  if (route === 'cbtstatus') {
    const classStudents = db.master_siswa.filter(
      (s) => !effectiveKelasId || classStudentIds.has(s.id_siswa)
    );
    const durasiList = db.cbt_durasi_siswa.filter(
      (d) =>
        effectiveJadwalId > 0 &&
        validJadwalIds.has(d.id_jadwal) &&
        d.id_jadwal === effectiveJadwalId &&
        (!effectiveKelasId || classStudentIds.has(d.id_siswa))
    );
    const runningCount = durasiList.filter((d) => d.status === 1).length;
    const doneCount = durasiList.filter((d) => d.status === 2).length;
    const idleCount = Math.max(0, classStudents.length - runningCount - doneCount);
    const getNomorUjian = (idSiswa: number): string => {
      const exact = db.cbt_nomor_peserta.find((n) => n.id_siswa === idSiswa && n.id_tp === activeTp);
      if (exact?.nomor_peserta) return exact.nomor_peserta;
      const fallback = db.cbt_nomor_peserta.find((n) => n.id_siswa === idSiswa && Boolean(n.nomor_peserta));
      return fallback?.nomor_peserta || '-';
    };
    const q = statusSearch.trim().toLowerCase();
    const filteredStudents = classStudents.filter((s) => {
      if (!q) return true;
      const nomorUjian = getNomorUjian(s.id_siswa);
      return (
        s.nama.toLowerCase().includes(q) ||
        (s.nisn || '').toLowerCase().includes(q) ||
        (s.nis || '').toLowerCase().includes(q) ||
        nomorUjian.toLowerCase().includes(q)
      );
    });

    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-rose-600 via-pink-600 to-indigo-700 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div className="relative flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <Activity className="w-5 h-5 text-pink-100" />
              </div>
              <div>
                <div className="text-[11px] font-semibold text-pink-100">Pelaksanaan Ujian · Monitoring Langsung</div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Status Pelaksanaan Ujian Siswa</h2>
                <p className="text-xs text-rose-50/90 mt-0.5">
                  Pantau peserta yang sedang mengerjakan atau selesai serta lakukan reset sesi bila diperlukan.
                </p>
              </div>
            </div>
            <div className="grid grid-cols-3 gap-2 shrink-0">
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[74px]">
                <div className="text-base font-extrabold tabular-nums">{runningCount}</div>
                <div className="text-[10px] text-amber-100">Ujian</div>
              </div>
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[74px]">
                <div className="text-base font-extrabold tabular-nums">{doneCount}</div>
                <div className="text-[10px] text-emerald-100">Selesai</div>
              </div>
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[74px]">
                <div className="text-base font-extrabold tabular-nums">{idleCount}</div>
                <div className="text-[10px] text-rose-100">Belum</div>
              </div>
            </div>
          </div>
        </section>

        {msg && (
          <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 shrink-0" />
            <span>{msg}</span>
          </div>
        )}

        <section className="bg-white border border-rose-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-rose-500 via-pink-500 to-indigo-600" />
          <div className="p-3 sm:p-3.5 space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2.5">
              <div className="flex flex-wrap items-center gap-2">
                {renderLevelKelasFilter('focus:ring-rose-500')}
                {renderJadwalSelect()}
              </div>
              <div className="relative min-w-[200px]">
                <Search className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                  type="text"
                  value={statusSearch}
                  onChange={(e) => setStatusSearch(e.target.value)}
                  placeholder="Cari nama, NISN, atau nomor ujian..."
                  className="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500"
                />
              </div>
            </div>

            <div className="overflow-x-auto">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-slate-200 text-slate-500 text-left">
                    <th className="py-2 pr-3 font-semibold">Nama Siswa</th>
                    <th className="py-2 pr-3 font-semibold">NISN</th>
                    <th className="py-2 pr-3 font-semibold">Nomor Ujian</th>
                    <th className="py-2 pr-3 font-semibold">Status</th>
                    <th className="py-2 pr-3 font-semibold">Mulai</th>
                    <th className="py-2 pr-3 font-semibold">Lama Ujian</th>
                    <th className="py-2 font-semibold text-right">Tindakan Pengawas</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {filteredStudents.length === 0 ? (
                    <tr>
                      <td colSpan={7} className="py-6 text-center text-xs text-slate-500">
                        Tidak ada data siswa untuk kelas {effectiveKelas?.nama_kelas || '-'}.
                      </td>
                    </tr>
                  ) : (
                    filteredStudents.map((s) => {
                      const dur = durasiList.find((d) => d.id_siswa === s.id_siswa);
                      const statusTxt = !dur ? 'Belum Mulai' : dur.status === 1 ? 'Sedang Ujian' : 'Selesai';
                      const nomorUjian = getNomorUjian(s.id_siswa);
                      return (
                        <tr key={s.id_siswa} className="hover:bg-rose-50/30 transition-colors">
                          <td className="py-2 pr-3 font-medium text-slate-900">{s.nama}</td>
                          <td className="py-2 pr-3 font-mono tabular-nums text-slate-600">{s.nisn || '-'}</td>
                          <td className="py-2 pr-3 font-mono tabular-nums text-indigo-700">{nomorUjian}</td>
                          <td className="py-2 pr-3">
                            <span
                              className={`font-semibold ${
                                dur?.status === 2
                                  ? 'text-emerald-700'
                                  : dur?.status === 1
                                  ? 'text-amber-700'
                                  : 'text-slate-400'
                              }`}
                            >
                              {statusTxt}
                            </span>
                          </td>
                          <td className="py-2 pr-3 font-mono tabular-nums text-slate-600">{dur?.mulai || '-'}</td>
                          <td className="py-2 pr-3 font-mono tabular-nums text-slate-800">{dur?.lama_ujian || '00:00:00'}</td>
                          <td className="py-2 text-right space-x-1.5">
                            {dur && effectiveJadwalId > 0 && (
                              <>
                                <button
                                  type="button"
                                  onClick={async () => {
                                    await apiFetch('/api/cbt/reset-siswa', {
                                      method: 'POST',
                                      body: JSON.stringify({ id_siswa: s.id_siswa, id_jadwal: effectiveJadwalId, mode: 'izinkan' }),
                                    });
                                    await onRefresh();
                                    notify(`Siswa ${s.nama} diizinkan melanjutkan ujian.`);
                                  }}
                                  className="px-2.5 py-1 text-[11px] font-semibold border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 rounded-md cursor-pointer"
                                >
                                  Izinkan Lanjut
                                </button>
                                <button
                                  type="button"
                                  onClick={async () => {
                                    await apiFetch('/api/cbt/reset-siswa', {
                                      method: 'POST',
                                      body: JSON.stringify({ id_siswa: s.id_siswa, id_jadwal: effectiveJadwalId, mode: 'ulangi' }),
                                    });
                                    await onRefresh();
                                    notify(`Ujian ${s.nama} direset untuk ulang.`);
                                  }}
                                  className="px-2.5 py-1 text-[11px] font-semibold border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 rounded-md cursor-pointer inline-flex items-center gap-1"
                                >
                                  <RotateCcw className="w-3 h-3" /> Reset Ulang
                                </button>
                              </>
                            )}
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
      </div>
    );
  }

  // --- HASIL UJIAN & KOREKSI ESAI ---
  if (route === 'cbtnilai') {
    const nilaiList = db.cbt_nilai.filter(
      (n) =>
        effectiveJadwalId > 0 &&
        validJadwalIds.has(n.id_jadwal) &&
        n.id_jadwal === effectiveJadwalId &&
        (!effectiveKelasId || classStudentIds.has(n.id_siswa))
    );
    const jadwal = db.cbt_jadwal.find((j) => j.id_jadwal === effectiveJadwalId);
    const bank = db.cbt_bank_soal.find((b) => b.id_bank === jadwal?.id_bank);
    const avgScore = nilaiList.length
      ? (
          nilaiList.reduce(
            (acc, n) =>
              acc +
              Number(n.pg_nilai) +
              Number(n.kompleks_nilai) +
              Number(n.jodohkan_nilai) +
              Number(n.isian_nilai) +
              Number(n.essai_nilai),
            0
          ) / nilaiList.length
        ).toFixed(1)
      : '-';

    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-indigo-700 via-violet-600 to-rose-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div className="relative flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <FileText className="w-5 h-5 text-violet-100" />
              </div>
              <div>
                <div className="text-[11px] font-semibold text-violet-100">Pelaksanaan Ujian · Penilaian</div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Hasil Ujian &amp; Koreksi Jawaban</h2>
                <p className="text-xs text-violet-100/90 mt-0.5 tabular-nums">
                  Bobot: PG {bank?.bobot_pg ?? 0}% · Kompleks {bank?.bobot_kompleks ?? 0}% · Jodoh {bank?.bobot_jodohkan ?? 0}% · Isian {bank?.bobot_isian ?? 0}% · Esai {bank?.bobot_esai ?? 0}%
                </p>
              </div>
            </div>
            <div className="grid grid-cols-2 gap-2 shrink-0">
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[78px]">
                <div className="text-base font-extrabold tabular-nums">{nilaiList.length}</div>
                <div className="text-[10px] text-violet-100">Nilai Masuk</div>
              </div>
              <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[78px]">
                <div className="text-base font-extrabold tabular-nums">{avgScore}</div>
                <div className="text-[10px] text-violet-100">Rata-rata</div>
              </div>
            </div>
          </div>
        </section>

        {msg && (
          <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 shrink-0" />
            <span>{msg}</span>
          </div>
        )}

        <section className="bg-white border border-violet-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-indigo-500 via-violet-500 to-rose-500" />
          <div className="p-3 sm:p-3.5 space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2.5">
              <div className="flex flex-wrap items-center gap-2">
                {renderLevelKelasFilter('focus:ring-violet-500')}
                {renderJadwalSelect()}
              </div>
              <button
                type="button"
                onClick={() =>
                  exportRowsToExcel(
                    `hasil_ujian_${bank?.bank_kode || 'cbt'}_${effectiveKelas?.nama_kelas || 'kelas'}.xlsx`,
                    'Nilai CBT',
                    nilaiList.map((n) => {
                      const s = db.master_siswa.find((x) => x.id_siswa === n.id_siswa);
                      const total =
                        Number(n.pg_nilai) +
                        Number(n.kompleks_nilai) +
                        Number(n.jodohkan_nilai) +
                        Number(n.isian_nilai) +
                        Number(n.essai_nilai);
                      return {
                        NIS: s?.nis,
                        Nama: s?.nama,
                        Kelas: effectiveKelas?.nama_kelas || '-',
                        PG: n.pg_nilai,
                        Kompleks: n.kompleks_nilai,
                        Jodohkan: n.jodohkan_nilai,
                        Isian: n.isian_nilai,
                        Esai: n.essai_nilai,
                        Total: total.toFixed(2),
                      };
                    })
                  )
                }
                className="px-3 py-1.5 text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 rounded-lg inline-flex items-center gap-1.5 cursor-pointer"
              >
                <Download className="w-3.5 h-3.5" /> Export Excel
              </button>
            </div>

            <div className="overflow-x-auto">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-slate-200 text-slate-500 text-left">
                    <th className="py-2 pr-3 font-semibold">Siswa</th>
                    <th className="py-2 pr-3 font-semibold text-right">PG</th>
                    <th className="py-2 pr-3 font-semibold text-right">Kompleks</th>
                    <th className="py-2 pr-3 font-semibold text-right">Jodohkan</th>
                    <th className="py-2 pr-3 font-semibold text-right">Isian</th>
                    <th className="py-2 pr-3 font-semibold text-right">Esai</th>
                    <th className="py-2 pr-3 font-semibold text-right">Total</th>
                    <th className="py-2 font-semibold text-right">Koreksi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {nilaiList.length === 0 ? (
                    <tr>
                      <td colSpan={8} className="py-6 text-center text-xs text-slate-500">
                        {validJadwals.length === 0
                          ? 'Belum ada hasil ujian. Data hasil & koreksi jawaban kosong karena tidak ada jadwal ujian berlangsung aktif.'
                          : `Belum ada hasil ujian untuk kelas ${effectiveKelas?.nama_kelas || '-'} pada jadwal ini.`}
                      </td>
                    </tr>
                  ) : (
                    nilaiList.map((n) => {
                      const s = db.master_siswa.find((x) => x.id_siswa === n.id_siswa);
                      const total =
                        Number(n.pg_nilai) +
                        Number(n.kompleks_nilai) +
                        Number(n.jodohkan_nilai) +
                        Number(n.isian_nilai) +
                        Number(n.essai_nilai);
                      return (
                        <tr key={n.id_nilai} className="hover:bg-violet-50/30 transition-colors">
                          <td className="py-2 pr-3 font-semibold text-slate-900">{s?.nama || '-'}</td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{n.pg_nilai}</td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{n.kompleks_nilai}</td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{n.jodohkan_nilai}</td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{n.isian_nilai}</td>
                          <td className="py-2 pr-3 text-right font-mono tabular-nums">{n.essai_nilai}</td>
                          <td className="py-2 pr-3 text-right font-mono font-bold text-indigo-700 tabular-nums">
                            {total.toFixed(2)}
                          </td>
                          <td className="py-2 text-right">
                            <button
                              type="button"
                              onClick={() => {
                                setKoreksiSiswaId(n.id_siswa);
                                const essaiItems = db.cbt_soal_siswa.filter(
                                  (ss) =>
                                    ss.id_siswa === n.id_siswa &&
                                    ss.id_jadwal === effectiveJadwalId &&
                                    ss.jenis_soal === 5
                                );
                                const init: Record<string, string> = {};
                                essaiItems.forEach((es) => {
                                  init[es.id_soal_siswa] = es.nilai_koreksi || '0';
                                });
                                setKoreksiScores(init);
                              }}
                              className="px-2.5 py-1 text-[11px] font-semibold bg-gradient-to-r from-violet-600 to-indigo-600 text-white hover:from-violet-700 hover:to-indigo-700 rounded-md cursor-pointer"
                            >
                              Koreksi Esai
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
        </section>

        {koreksiSiswaId !== null && (
          <div className="fixed inset-0 bg-slate-900/55 z-50 flex items-center justify-center p-4">
            <div className="bg-white rounded-xl border border-slate-200 max-w-xl w-full overflow-hidden shadow-xl">
              <div className="bg-gradient-to-r from-indigo-600 via-violet-600 to-rose-600 px-4 py-3 text-white flex items-center justify-between">
                <h3 className="font-display text-sm font-bold">Koreksi Jawaban Esai</h3>
                <button
                  type="button"
                  onClick={() => setKoreksiSiswaId(null)}
                  className="p-1 rounded-lg bg-white/15 hover:bg-white/25 cursor-pointer"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
              <div className="p-4 space-y-3">
                <div className="space-y-2.5 max-h-80 overflow-y-auto">
                  {db.cbt_soal_siswa
                    .filter(
                      (ss) => ss.id_siswa === koreksiSiswaId && ss.id_jadwal === effectiveJadwalId && ss.jenis_soal === 5
                    )
                    .map((ss, idx) => {
                      const soal = db.cbt_soal.find((s) => s.id_soal === ss.id_soal);
                      return (
                        <div key={ss.id_soal_siswa} className="p-3 border border-slate-200 rounded-lg space-y-1.5 text-xs">
                          <div className="font-bold text-indigo-800">Soal Esai #{idx + 1}</div>
                          <div className="text-slate-700" dangerouslySetInnerHTML={{ __html: soal?.soal || '' }} />
                          <div className="p-2 bg-slate-50 rounded border border-slate-200">
                            <span className="font-semibold">Jawaban Siswa:</span> {ss.jawaban_siswa || '(Kosong)'}
                          </div>
                          <div className="flex items-center justify-between gap-2">
                            <span className="text-slate-500">Pedoman: {soal?.jawaban}</span>
                            <div className="flex items-center gap-1.5">
                              <label className="font-medium">Skor (maks {bank?.bobot_esai || 20}):</label>
                              <input
                                type="number"
                                min={0}
                                max={bank?.bobot_esai || 100}
                                value={koreksiScores[ss.id_soal_siswa] ?? '0'}
                                onChange={(e) => setKoreksiScores({ ...koreksiScores, [ss.id_soal_siswa]: e.target.value })}
                                className="w-20 px-2 py-1 border border-slate-300 rounded font-mono tabular-nums"
                              />
                            </div>
                          </div>
                        </div>
                      );
                    })}
                </div>
                <div className="flex justify-end gap-2 pt-2.5 border-t border-slate-200">
                  <button
                    type="button"
                    onClick={() => setKoreksiSiswaId(null)}
                    className="px-3.5 py-1.5 text-xs border border-slate-200 rounded-lg cursor-pointer"
                  >
                    Tutup
                  </button>
                  <button
                    type="button"
                    onClick={async () => {
                      const updates = Object.entries(koreksiScores).map(([id_soal_siswa, nilai_koreksi]) => ({
                        id_soal_siswa,
                        nilai_koreksi,
                      }));
                      await apiFetch('/api/cbt/koreksi', {
                        method: 'POST',
                        body: JSON.stringify({ id_siswa: koreksiSiswaId, id_jadwal: effectiveJadwalId, updates }),
                      });
                      setKoreksiSiswaId(null);
                      await onRefresh();
                      notify('Koreksi esai disimpan & total nilai diperbarui.');
                    }}
                    className="px-3.5 py-1.5 text-xs font-semibold bg-gradient-to-r from-indigo-600 to-violet-600 text-white rounded-lg cursor-pointer"
                  >
                    Simpan Koreksi
                  </button>
                </div>
              </div>
            </div>
          </div>
        )}
      </div>
    );
  }

  // --- ANALISIS SOAL ---
  if (route === 'cbtanalisis') {
    const jadwal = db.cbt_jadwal.find((j) => j.id_jadwal === effectiveJadwalId);
    const soals = db.cbt_soal
      .filter((s) => s.bank_id === jadwal?.id_bank)
      .slice()
      .sort((a, b) => Number(a.nomor_soal || 0) - Number(b.nomor_soal || 0));
    const analisisStudents = db.master_siswa
      .filter((s) => !effectiveKelasId || classStudentIds.has(s.id_siswa))
      .sort((a, b) => a.nama.localeCompare(b.nama, 'id', { numeric: true }));
    const effectiveAnalisisSiswaId =
      analisisSiswaId > 0 && analisisStudents.some((s) => s.id_siswa === analisisSiswaId)
        ? analisisSiswaId
        : 0;
    const selectedAnalisisSiswa = effectiveAnalisisSiswaId > 0
      ? analisisStudents.find((s) => s.id_siswa === effectiveAnalisisSiswaId)
      : undefined;

    let mudah = 0;
    let sedang = 0;
    let sukar = 0;
    const rows = soals.map((s, idx) => {
      const attempts = db.cbt_soal_siswa.filter(
        (ss) =>
          ss.id_soal === s.id_soal &&
          ss.id_jadwal === effectiveJadwalId &&
          (effectiveAnalisisSiswaId > 0
            ? ss.id_siswa === effectiveAnalisisSiswaId
            : !effectiveKelasId || classStudentIds.has(ss.id_siswa))
      );
      const benar = attempts.filter((a) => Number(a.nilai_koreksi) > 0).length;
      const pct = attempts.length ? Math.round((benar / attempts.length) * 100) : 0;
      const kat = !attempts.length
        ? 'Belum ada data'
        : pct >= 70
        ? 'Mudah'
        : pct >= 35
        ? 'Sedang'
        : 'Sukar';
      if (effectiveAnalisisSiswaId === 0 && attempts.length) {
        if (pct >= 70) mudah++;
        else if (pct >= 35) sedang++;
        else sukar++;
      }
      return { s, idx, attempts: attempts.length, benar, pct, kat };
    });

    type StudentStatusKey = 'benar' | 'sebagian' | 'salah' | 'pending' | 'unanswered';
    let cntSiswaBenar = 0;
    let cntSiswaSebagian = 0;
    let cntSiswaSalah = 0;
    let cntSiswaPending = 0;
    let cntSiswaBelum = 0;

    const studentReviewItems =
      effectiveAnalisisSiswaId > 0
        ? soals.map((s, idx) => {
            const attempt = db.cbt_soal_siswa.find(
              (ss) =>
                ss.id_soal === s.id_soal &&
                ss.id_jadwal === effectiveJadwalId &&
                ss.id_siswa === effectiveAnalisisSiswaId
            );
            const rawAnswer = String(attempt?.jawaban_siswa ?? '').trim();
            const hasAnswered = Boolean(
              attempt && rawAnswer !== '' && rawAnswer !== '[]' && rawAnswer !== '{}'
            );
            const scoreVal = Number(attempt?.nilai_koreksi || 0);
            const nilaiAuto = Number(attempt?.nilai_otomatis || 0);

            let statusKey: StudentStatusKey = 'unanswered';
            if (hasAnswered) {
              if ((s.jenis === 2 || s.jenis === 3) && scoreVal > 0 && scoreVal < 0.99) {
                statusKey = 'sebagian';
                cntSiswaSebagian++;
              } else if (s.jenis === 5 && nilaiAuto === 0 && scoreVal <= 0) {
                statusKey = 'pending';
                cntSiswaPending++;
              } else if (scoreVal > 0) {
                statusKey = 'benar';
                cntSiswaBenar++;
              } else {
                statusKey = 'salah';
                cntSiswaSalah++;
              }
            } else {
              cntSiswaBelum++;
            }

            return { s, idx, attempt, rawAnswer, hasAnswered, scoreVal, statusKey };
          })
        : [];

    const studentNilaiRow =
      effectiveAnalisisSiswaId > 0
        ? db.cbt_nilai.find(
            (n) => n.id_siswa === effectiveAnalisisSiswaId && n.id_jadwal === effectiveJadwalId
          )
        : undefined;
    const studentTotalScore = studentNilaiRow
      ? Number(studentNilaiRow.pg_nilai || 0) +
        Number(studentNilaiRow.kompleks_nilai || 0) +
        Number(studentNilaiRow.jodohkan_nilai || 0) +
        Number(studentNilaiRow.isian_nilai || 0) +
        Number(studentNilaiRow.essai_nilai || 0)
      : null;

    const visibleStudentReviewItems = studentReviewItems.filter(
      (it) => analisisStatusFilter === 'all' || it.statusKey === analisisStatusFilter
    );

    return (
      <div className="space-y-3">
        <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-cyan-700 via-teal-700 to-emerald-600 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
          <span
            aria-hidden="true"
            className="pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-white/15 blur-2xl cbt-float-orb"
          />
          <div className="relative flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                <BarChart3 className="w-5 h-5 text-emerald-100" />
              </div>
              <div>
                <div className="text-[11px] font-semibold text-emerald-100">Pelaksanaan Ujian · Evaluasi Soal</div>
                <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Analisis Butir Soal</h2>
                <p className="text-xs text-teal-50/90 mt-0.5">
                  {effectiveAnalisisSiswaId > 0
                    ? 'Tinjauan detail soal, jawaban siswa, kunci jawaban, dan status benar / salah.'
                    : 'Distribusi ketepatan jawaban peserta dan tingkat kesukaran setiap butir soal.'}
                </p>
              </div>
            </div>
            {effectiveAnalisisSiswaId > 0 ? (
              <div className="grid grid-cols-3 gap-2 shrink-0">
                <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">
                  <div className="text-base font-extrabold tabular-nums">{cntSiswaBenar}</div>
                  <div className="text-[10px] text-emerald-100">Benar</div>
                </div>
                <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">
                  <div className="text-base font-extrabold tabular-nums">{cntSiswaSebagian}</div>
                  <div className="text-[10px] text-amber-100">Sebagian</div>
                </div>
                <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">
                  <div className="text-base font-extrabold tabular-nums">{cntSiswaSalah}</div>
                  <div className="text-[10px] text-rose-100">Salah</div>
                </div>
              </div>
            ) : (
              <div className="grid grid-cols-3 gap-2 shrink-0">
                <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">
                  <div className="text-base font-extrabold tabular-nums">{mudah}</div>
                  <div className="text-[10px] text-emerald-100">Mudah</div>
                </div>
                <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">
                  <div className="text-base font-extrabold tabular-nums">{sedang}</div>
                  <div className="text-[10px] text-amber-100">Sedang</div>
                </div>
                <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[70px]">
                  <div className="text-base font-extrabold tabular-nums">{sukar}</div>
                  <div className="text-[10px] text-rose-100">Sukar</div>
                </div>
              </div>
            )}
          </div>
        </section>

        <section className="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-xs">
          <div className="h-1 w-full bg-gradient-to-r from-cyan-500 via-teal-500 to-emerald-500" />
          <div className="p-3 sm:p-3.5 space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2.5">
              <div className="flex flex-wrap items-center gap-2">
                {renderLevelKelasFilter('focus:ring-teal-500')}
                <div className="flex items-center gap-1.5">
                  <label className="text-[11px] font-semibold text-slate-500 whitespace-nowrap">
                    Siswa
                  </label>
                  <select
                    value={effectiveAnalisisSiswaId}
                    onChange={(e) => {
                      setAnalisisSiswaId(Number(e.target.value));
                      setAnalisisStatusFilter('all');
                    }}
                    className="px-2.5 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-800 max-w-[220px] focus:outline-none focus:ring-2 focus:ring-teal-500"
                  >
                    <option value={0}>Semua Siswa ({analisisStudents.length})</option>
                    {analisisStudents.map((st) => (
                      <option key={st.id_siswa} value={st.id_siswa}>
                        {st.nama} {st.nis ? `(${st.nis})` : ''}
                      </option>
                    ))}
                  </select>
                </div>
                {renderJadwalSelect()}
              </div>
              <span className="text-xs font-semibold text-slate-700 tabular-nums">
                {soals.length} butir soal · {effectiveKelas?.nama_kelas || '-'}
                {selectedAnalisisSiswa ? ` · ${selectedAnalisisSiswa.nama}` : ''}
              </span>
            </div>

            {effectiveAnalisisSiswaId > 0 ? (
              soals.length === 0 ? (
                <div className="py-8 text-center text-xs text-slate-500 border border-dashed border-slate-300 rounded-xl">
                  Belum ada butir soal pada bank soal jadwal terpilih.
                </div>
              ) : (
                <div className="space-y-3">
                  <div className="rounded-xl border border-teal-200 bg-gradient-to-r from-teal-50/70 via-white to-emerald-50/60 p-3 flex flex-wrap items-center justify-between gap-2.5">
                    <div className="space-y-0.5">
                      <div className="text-xs sm:text-sm font-bold text-slate-900">
                        {selectedAnalisisSiswa?.nama || `Siswa #${effectiveAnalisisSiswaId}`}
                        {selectedAnalisisSiswa?.nis && (
                          <span className="ml-1.5 text-[11px] font-mono font-semibold text-slate-500">
                            (NIS: {selectedAnalisisSiswa.nis})
                          </span>
                        )}
                      </div>
                      <div className="text-[11px] text-slate-600 flex flex-wrap items-center gap-x-3 gap-y-1 tabular-nums">
                        <span className="text-emerald-700 font-semibold">Benar: {cntSiswaBenar}</span>
                        {cntSiswaSebagian > 0 && (
                          <span className="text-amber-700 font-semibold">Sebagian: {cntSiswaSebagian}</span>
                        )}
                        <span className="text-rose-700 font-semibold">Salah: {cntSiswaSalah}</span>
                        {cntSiswaPending > 0 && (
                          <span className="text-indigo-700 font-semibold">Belum Dikoreksi: {cntSiswaPending}</span>
                        )}
                        <span className="text-slate-500 font-medium">Belum Dijawab: {cntSiswaBelum}</span>
                        {studentTotalScore !== null && (
                          <span className="px-2 py-0.5 rounded bg-teal-600 text-white font-bold">
                            Nilai Total: {studentTotalScore.toFixed(2)}
                          </span>
                        )}
                      </div>
                    </div>
                    <div className="flex flex-wrap items-center gap-1.5">
                      <button
                        type="button"
                        onClick={() => setAnalisisStatusFilter('all')}
                        className={`px-2.5 py-1 rounded-lg text-[11px] font-semibold cursor-pointer ${
                          analisisStatusFilter === 'all'
                            ? 'bg-teal-700 text-white'
                            : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50'
                        }`}
                      >
                        Semua ({studentReviewItems.length})
                      </button>
                      <button
                        type="button"
                        onClick={() => setAnalisisStatusFilter('benar')}
                        className={`px-2.5 py-1 rounded-lg text-[11px] font-semibold cursor-pointer ${
                          analisisStatusFilter === 'benar'
                            ? 'bg-emerald-600 text-white'
                            : 'bg-white border border-emerald-200 text-emerald-700 hover:bg-emerald-50'
                        }`}
                      >
                        Benar ({cntSiswaBenar})
                      </button>
                      {cntSiswaSebagian > 0 && (
                        <button
                          type="button"
                          onClick={() => setAnalisisStatusFilter('sebagian')}
                          className={`px-2.5 py-1 rounded-lg text-[11px] font-semibold cursor-pointer ${
                            analisisStatusFilter === 'sebagian'
                              ? 'bg-amber-500 text-white'
                              : 'bg-white border border-amber-200 text-amber-700 hover:bg-amber-50'
                          }`}
                        >
                          Sebagian ({cntSiswaSebagian})
                        </button>
                      )}
                      <button
                        type="button"
                        onClick={() => setAnalisisStatusFilter('salah')}
                        className={`px-2.5 py-1 rounded-lg text-[11px] font-semibold cursor-pointer ${
                          analisisStatusFilter === 'salah'
                            ? 'bg-rose-600 text-white'
                            : 'bg-white border border-rose-200 text-rose-700 hover:bg-rose-50'
                        }`}
                      >
                        Salah ({cntSiswaSalah})
                      </button>
                      {cntSiswaBelum > 0 && (
                        <button
                          type="button"
                          onClick={() => setAnalisisStatusFilter('unanswered')}
                          className={`px-2.5 py-1 rounded-lg text-[11px] font-semibold cursor-pointer ${
                            analisisStatusFilter === 'unanswered'
                              ? 'bg-slate-700 text-white'
                              : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'
                          }`}
                        >
                          Kosong ({cntSiswaBelum})
                        </button>
                      )}
                    </div>
                  </div>

                  <div className="space-y-3">
                    {visibleStudentReviewItems.map(({ s, idx, attempt, rawAnswer, hasAnswered, scoreVal, statusKey }) => {
                      const cardBorder =
                        statusKey === 'benar'
                          ? 'border-emerald-200 bg-white'
                          : statusKey === 'sebagian'
                          ? 'border-amber-200 bg-white'
                          : statusKey === 'salah'
                          ? 'border-rose-200 bg-white'
                          : statusKey === 'pending'
                          ? 'border-indigo-200 bg-white'
                          : 'border-slate-200 bg-slate-50/40';
                      const headerBg =
                        statusKey === 'benar'
                          ? 'bg-emerald-50/80 border-emerald-200/80'
                          : statusKey === 'sebagian'
                          ? 'bg-amber-50/80 border-amber-200/80'
                          : statusKey === 'salah'
                          ? 'bg-rose-50/80 border-rose-200/80'
                          : statusKey === 'pending'
                          ? 'bg-indigo-50/80 border-indigo-200/80'
                          : 'bg-slate-100/80 border-slate-200';
                      const soalImgUrl = s.file ? resolveMediaAssetUrl(s.file) : '';

                      return (
                        <article
                          key={s.id_soal}
                          className={`rounded-xl border ${cardBorder} overflow-hidden shadow-xs`}
                        >
                          <div className={`px-3.5 py-2 border-b ${headerBg} flex flex-wrap items-center justify-between gap-2`}>
                            <div className="flex flex-wrap items-center gap-2">
                              <span className="px-2 py-0.5 rounded-md bg-slate-800 text-white font-mono text-xs font-bold tabular-nums">
                                Soal #{idx + 1}
                              </span>
                              <span className="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-700 text-[11px] font-semibold">
                                {JENIS_SOAL_LABEL[s.jenis] || 'PG'}
                              </span>
                              {attempt && (
                                <span className="text-[11px] font-mono font-semibold text-slate-600 tabular-nums">
                                  Skor: {Number(scoreVal.toFixed(2))}
                                </span>
                              )}
                            </div>
                            {statusKey === 'benar' ? (
                              <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-emerald-600 text-white text-[11px] font-bold">
                                <CheckCircle2 className="w-3.5 h-3.5" />
                                Benar
                              </span>
                            ) : statusKey === 'sebagian' ? (
                              <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-amber-500 text-white text-[11px] font-bold">
                                <AlertCircle className="w-3.5 h-3.5" />
                                Sebagian
                              </span>
                            ) : statusKey === 'salah' ? (
                              <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-rose-600 text-white text-[11px] font-bold">
                                <XCircle className="w-3.5 h-3.5" />
                                Salah
                              </span>
                            ) : statusKey === 'pending' ? (
                              <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-indigo-600 text-white text-[11px] font-bold">
                                <Clock className="w-3.5 h-3.5" />
                                Menunggu Koreksi
                              </span>
                            ) : (
                              <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-slate-500 text-white text-[11px] font-bold">
                                <MinusCircle className="w-3.5 h-3.5" />
                                Belum Dijawab
                              </span>
                            )}
                          </div>

                          <div className="p-3.5 space-y-3 text-xs">
                            <div className="text-slate-900 leading-relaxed text-[13px]">
                              <MathRichContent content={s.soal || ''} />
                              {soalImgUrl && (
                                <div className="mt-2">
                                  <img
                                    src={soalImgUrl}
                                    alt={`Gambar Soal #${idx + 1}`}
                                    referrerPolicy="no-referrer"
                                    className="max-h-56 rounded-lg border border-slate-200 bg-slate-50 object-contain"
                                  />
                                </div>
                              )}
                            </div>

                            {(s.jenis === 1 || s.jenis === 2) && (() => {
                              const optEntries = [
                                { key: 'A', text: s.opsi_a || '', img: s.file_a ? resolveMediaAssetUrl(s.file_a) : '' },
                                { key: 'B', text: s.opsi_b || '', img: s.file_b ? resolveMediaAssetUrl(s.file_b) : '' },
                                { key: 'C', text: s.opsi_c || '', img: s.file_c ? resolveMediaAssetUrl(s.file_c) : '' },
                                { key: 'D', text: s.opsi_d || '', img: s.file_d ? resolveMediaAssetUrl(s.file_d) : '' },
                                { key: 'E', text: s.opsi_e || '', img: s.file_e ? resolveMediaAssetUrl(s.file_e) : '' },
                              ].filter((o) => o.text.trim() !== '' || o.img !== '');

                              let selectedKeys: string[] = [];
                              let correctKeys: string[] = [];
                              if (s.jenis === 1) {
                                const actUp = rawAnswer.toUpperCase();
                                if (actUp) selectedKeys = [actUp];
                                const expUp = String(attempt?.jawaban_benar || s.jawaban || '').trim().toUpperCase();
                                if (expUp) correctKeys = [expUp];
                              } else {
                                try {
                                  const actArr = JSON.parse(rawAnswer || '[]');
                                  if (Array.isArray(actArr)) {
                                    selectedKeys = Array.from(new Set(actArr.map((x) => String(x).trim().toUpperCase()).filter(Boolean)));
                                  }
                                } catch {
                                  selectedKeys = [];
                                }
                                try {
                                  const expArr = JSON.parse(s.jawaban || '[]');
                                  if (Array.isArray(expArr)) {
                                    correctKeys = Array.from(new Set(expArr.map((x) => String(x).trim().toUpperCase()).filter(Boolean)));
                                  }
                                } catch {
                                  correctKeys = [];
                                }
                              }

                              return (
                                <>
                                  <div className="space-y-1.5">
                                    {optEntries.map((opt) => {
                                      const isChosen = selectedKeys.includes(opt.key);
                                      const isCorrectKey = correctKeys.includes(opt.key);
                                      const optBoxCls =
                                        isChosen && isCorrectKey
                                          ? 'border-emerald-400 bg-emerald-50/90 text-emerald-950 font-medium'
                                          : isChosen && !isCorrectKey
                                          ? 'border-rose-400 bg-rose-50/90 text-rose-950 font-medium'
                                          : !isChosen && isCorrectKey
                                          ? 'border-emerald-300 bg-emerald-50/40 text-emerald-900'
                                          : 'border-slate-200 bg-slate-50/40 text-slate-700';
                                      const optLetterCls =
                                        isChosen && isCorrectKey
                                          ? 'bg-emerald-600 text-white'
                                          : isChosen && !isCorrectKey
                                          ? 'bg-rose-600 text-white'
                                          : !isChosen && isCorrectKey
                                          ? 'bg-emerald-100 text-emerald-800 border border-emerald-300'
                                          : 'bg-slate-200 text-slate-700';

                                      return (
                                        <div
                                          key={opt.key}
                                          className={`rounded-lg border px-3 py-2 flex items-start justify-between gap-2.5 ${optBoxCls}`}
                                        >
                                          <div className="flex items-start gap-2.5 min-w-0 flex-1">
                                            <span
                                              className={`w-6 h-6 rounded-full flex items-center justify-center font-mono text-[11px] font-bold shrink-0 ${optLetterCls}`}
                                            >
                                              {opt.key}
                                            </span>
                                            <div className="min-w-0 flex-1 pt-0.5">
                                              {opt.text.trim() !== '' && <MathRichContent content={opt.text} />}
                                              {opt.img && (
                                                <img
                                                  src={opt.img}
                                                  alt={`Opsi ${opt.key}`}
                                                  referrerPolicy="no-referrer"
                                                  className="max-h-32 rounded border border-slate-200 bg-white mt-1.5 object-contain"
                                                />
                                              )}
                                            </div>
                                          </div>
                                          {isChosen && isCorrectKey && (
                                            <span className="shrink-0 px-2 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-bold">
                                              Jawaban Siswa · Benar
                                            </span>
                                          )}
                                          {isChosen && !isCorrectKey && (
                                            <span className="shrink-0 px-2 py-0.5 rounded bg-rose-600 text-white text-[10px] font-bold">
                                              Jawaban Siswa · Salah
                                            </span>
                                          )}
                                          {!isChosen && isCorrectKey && (
                                            <span className="shrink-0 px-2 py-0.5 rounded bg-emerald-100 border border-emerald-300 text-emerald-800 text-[10px] font-bold">
                                              Kunci Jawaban
                                            </span>
                                          )}
                                        </div>
                                      );
                                    })}
                                  </div>
                                  <div className="flex flex-wrap items-center gap-x-4 gap-y-1 pt-1 text-[11px] text-slate-600 border-t border-slate-100">
                                    <span>
                                      <strong>Jawaban Siswa:</strong>{' '}
                                      <span
                                        className={`font-mono font-bold ${
                                          statusKey === 'benar'
                                            ? 'text-emerald-700'
                                            : statusKey === 'salah'
                                            ? 'text-rose-700'
                                            : 'text-slate-700'
                                        }`}
                                      >
                                        {selectedKeys.length > 0 ? selectedKeys.join(', ') : '(Tidak dijawab)'}
                                      </span>
                                    </span>
                                    <span>
                                      <strong>Kunci Jawaban:</strong>{' '}
                                      <span className="font-mono font-bold text-emerald-700">
                                        {correctKeys.length > 0 ? correctKeys.join(', ') : '-'}
                                      </span>
                                    </span>
                                  </div>
                                </>
                              );
                            })()}

                            {s.jenis === 3 && (() => {
                              let parsedKey: { kiri?: string[]; kanan?: string[]; jawaban?: Record<string, string[]> } = {};
                              let actualMap: Record<string, string[]> = {};
                              try {
                                parsedKey = JSON.parse(s.jawaban || '{}') || {};
                              } catch {
                                parsedKey = {};
                              }
                              try {
                                const parsedAct = JSON.parse(rawAnswer || '{}');
                                if (parsedAct && typeof parsedAct === 'object' && !Array.isArray(parsedAct)) {
                                  actualMap = parsedAct;
                                }
                              } catch {
                                actualMap = {};
                              }
                              const kiriList = Array.isArray(parsedKey.kiri) ? parsedKey.kiri : [];
                              const kananList = Array.isArray(parsedKey.kanan) ? parsedKey.kanan : [];
                              const expectedMap = parsedKey.jawaban && typeof parsedKey.jawaban === 'object' ? parsedKey.jawaban : {};
                              const pairKeys = kiriList.length > 0 ? kiriList.map((_, i) => String(i)) : Object.keys(expectedMap);

                              const resolveRightLabel = (rKey: string) => {
                                const numIdx = Number(rKey);
                                if (kananList.length > 0 && !Number.isNaN(numIdx) && kananList[numIdx] !== undefined) {
                                  return String(kananList[numIdx]);
                                }
                                return rKey;
                              };

                              return pairKeys.length > 0 ? (
                                <div className="overflow-x-auto rounded-lg border border-slate-200">
                                  <table className="w-full text-[11.5px]">
                                    <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 text-left">
                                      <tr>
                                        <th className="py-1.5 px-2.5 font-semibold">Pernyataan</th>
                                        <th className="py-1.5 px-2.5 font-semibold">Jawaban Siswa</th>
                                        <th className="py-1.5 px-2.5 font-semibold">Kunci Jawaban</th>
                                        <th className="py-1.5 px-2.5 font-semibold text-right">Status</th>
                                      </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                      {pairKeys.map((pk) => {
                                        const kiriLabel = kiriList.length > 0 ? String(kiriList[Number(pk)] ?? `Item ${pk}`) : pk;
                                        const expIdxList = Array.isArray(expectedMap[pk]) ? expectedMap[pk].map(String) : [];
                                        const actIdxList = Array.isArray(actualMap[pk]) ? actualMap[pk].map(String) : [];
                                        const expSorted = [...expIdxList].sort().join(',');
                                        const actSorted = [...actIdxList].sort().join(',');
                                        const pairOk = expSorted !== '' && expSorted === actSorted;
                                        return (
                                          <tr key={pk}>
                                            <td className="py-1.5 px-2.5 text-slate-800">
                                              <MathRichContent content={kiriLabel} />
                                            </td>
                                            <td
                                              className={`py-1.5 px-2.5 font-medium ${
                                                pairOk ? 'text-emerald-800' : 'text-rose-700'
                                              }`}
                                            >
                                              {actIdxList.length > 0 ? (
                                                <MathRichContent content={actIdxList.map(resolveRightLabel).join(', ')} />
                                              ) : (
                                                <span className="text-slate-400 italic">(Kosong)</span>
                                              )}
                                            </td>
                                            <td className="py-1.5 px-2.5 text-emerald-800 font-medium">
                                              {expIdxList.length > 0 ? (
                                                <MathRichContent content={expIdxList.map(resolveRightLabel).join(', ')} />
                                              ) : (
                                                '-'
                                              )}
                                            </td>
                                            <td
                                              className={`py-1.5 px-2.5 text-right font-bold ${
                                                pairOk ? 'text-emerald-700' : 'text-rose-600'
                                              }`}
                                            >
                                              {pairOk ? 'Benar' : 'Salah'}
                                            </td>
                                          </tr>
                                        );
                                      })}
                                    </tbody>
                                  </table>
                                </div>
                              ) : (
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                  <div className="rounded-lg border border-slate-200 bg-slate-50 p-2.5">
                                    <div className="text-[10.5px] font-bold uppercase tracking-wide text-slate-500 mb-1">
                                      Jawaban Siswa
                                    </div>
                                    <div className="font-mono text-xs text-slate-800 break-all">
                                      {rawAnswer || '(Tidak dijawab)'}
                                    </div>
                                  </div>
                                  <div className="rounded-lg border border-emerald-200 bg-emerald-50/50 p-2.5">
                                    <div className="text-[10.5px] font-bold uppercase tracking-wide text-emerald-700 mb-1">
                                      Kunci Jawaban
                                    </div>
                                    <div className="font-mono text-xs text-emerald-900 break-all">
                                      {s.jawaban || '-'}
                                    </div>
                                  </div>
                                </div>
                              );
                            })()}

                            {(s.jenis === 4 || s.jenis === 5) && (
                              <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                <div
                                  className={`rounded-lg border p-2.5 ${
                                    statusKey === 'benar'
                                      ? 'border-emerald-300 bg-emerald-50/70 text-emerald-950'
                                      : statusKey === 'salah'
                                      ? 'border-rose-300 bg-rose-50/70 text-rose-950'
                                      : 'border-slate-200 bg-slate-50 text-slate-800'
                                  }`}
                                >
                                  <div className="text-[10.5px] font-bold uppercase tracking-wide opacity-75 mb-1">
                                    Jawaban Siswa
                                  </div>
                                  {hasAnswered ? (
                                    <MathRichContent content={rawAnswer} />
                                  ) : (
                                    <span className="text-slate-400 italic">(Tidak dijawab)</span>
                                  )}
                                </div>
                                <div className="rounded-lg border border-emerald-200 bg-emerald-50/50 text-emerald-950 p-2.5">
                                  <div className="text-[10.5px] font-bold uppercase tracking-wide text-emerald-700 mb-1">
                                    {s.jenis === 5 ? 'Pedoman / Kunci Jawaban' : 'Kunci Jawaban'}
                                  </div>
                                  {s.jawaban ? (
                                    <MathRichContent content={s.jawaban} />
                                  ) : (
                                    <span className="text-slate-400 italic">-</span>
                                  )}
                                </div>
                              </div>
                            )}
                          </div>
                        </article>
                      );
                    })}
                  </div>
                </div>
              )
            ) : (
              <div className="overflow-x-auto">
                <table className="w-full text-xs">
                  <thead>
                    <tr className="border-b border-slate-200 text-slate-500 text-left">
                      <th className="py-2 pr-3 font-semibold">No</th>
                      <th className="py-2 pr-3 font-semibold">Tipe Soal</th>
                      <th className="py-2 pr-3 font-semibold text-center">Dijawab</th>
                      <th className="py-2 pr-3 font-semibold text-center">Benar</th>
                      <th className="py-2 pr-3 font-semibold w-44">Rasio Benar</th>
                      <th className="py-2 font-semibold text-right">Kategori</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {rows.map(({ s, idx, attempts, benar, pct, kat }) => {
                      const barColor =
                        pct >= 70 ? 'from-emerald-500 to-teal-500' : pct >= 35 ? 'from-amber-500 to-orange-500' : 'from-rose-500 to-pink-500';
                      const txtColor =
                        !attempts ? 'text-slate-400' : pct >= 70 ? 'text-emerald-700' : pct >= 35 ? 'text-amber-700' : 'text-rose-700';
                      return (
                        <tr key={s.id_soal} className="hover:bg-teal-50/30 transition-colors">
                          <td className="py-2 pr-3 font-mono font-bold text-slate-700 tabular-nums">#{idx + 1}</td>
                          <td className="py-2 pr-3 font-medium text-slate-800">{JENIS_SOAL_LABEL[s.jenis] || 'PG'}</td>
                          <td className="py-2 pr-3 text-center font-mono tabular-nums">{attempts}</td>
                          <td className="py-2 pr-3 text-center font-mono font-semibold text-emerald-700 tabular-nums">{benar}</td>
                          <td className="py-2 pr-3">
                            <div className="flex items-center gap-2">
                              <div className="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div className={`h-full rounded-full bg-gradient-to-r ${barColor}`} style={{ width: `${pct}%` }} />
                              </div>
                              <span className="font-mono font-semibold tabular-nums w-9 text-right">{pct}%</span>
                            </div>
                          </td>
                          <td className={`py-2 text-right font-bold ${txtColor}`}>{kat}</td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            )}
          </div>
        </section>
      </div>
    );
  }

  // --- REKAP NILAI UJIAN ---
  const filteredRekaps = db.cbt_rekap.filter((r) => {
    if (!effectiveKelasId) return true;
    if (Array.isArray(r.bank_kelas) && r.bank_kelas.includes(effectiveKelasId)) return true;
    const bank = db.cbt_bank_soal.find((b) => b.id_bank === r.id_bank);
    if (bank && getMatchingBankClasses(bank, db.master_kelas).some((k) => k.id_kelas === effectiveKelasId)) {
      return true;
    }
    if (
      db.cbt_rekap_nilai.some(
        (rn) =>
          rn.id_jadwal === r.id_jadwal &&
          (rn.id_kelas === effectiveKelasId || classStudentIds.has(rn.id_siswa))
      )
    ) {
      return true;
    }
    return false;
  });
  const classNilaiCount = db.cbt_nilai.filter(
    (n) => validJadwalIds.has(n.id_jadwal) && (!effectiveKelasId || classStudentIds.has(n.id_siswa))
  ).length;
  const rekapByJadwal = new Map(filteredRekaps.map((r) => [r.id_jadwal, r]));
  const filteredRekapNilai = db.cbt_rekap_nilai.filter((rn) => {
    if (detailRekapJadwalId !== null && rn.id_jadwal !== detailRekapJadwalId) return false;
    if (effectiveKelasId && rn.id_kelas !== effectiveKelasId && !classStudentIds.has(rn.id_siswa)) return false;
    return true;
  });
  const hasAnyRekapInDb = db.cbt_rekap.length > 0 || db.cbt_rekap_nilai.length > 0;
  const canExportRekapExcel = filteredRekaps.length > 0 || filteredRekapNilai.length > 0;

  const handleExportRekapExcel = (targetJadwalId?: number) => {
    const targetRekaps = targetJadwalId
      ? filteredRekaps.filter((r) => r.id_jadwal === targetJadwalId)
      : filteredRekaps;
    const targetNilai = (targetJadwalId
      ? db.cbt_rekap_nilai.filter(
          (rn) =>
            rn.id_jadwal === targetJadwalId &&
            (!effectiveKelasId || rn.id_kelas === effectiveKelasId || classStudentIds.has(rn.id_siswa))
        )
      : filteredRekapNilai);

    const detailSheetRows = targetNilai.map((rn, idx) => {
      const head = rekapByJadwal.get(rn.id_jadwal) || db.cbt_rekap.find((r) => r.id_jadwal === rn.id_jadwal);
      return {
        No: idx + 1,
        'Kode Ujian': head?.bank_kode || `Jadwal #${rn.id_jadwal}`,
        'Mata Pelajaran': head?.nama_mapel || '-',
        Jenis: rn.kode_jenis || head?.kode_jenis || '-',
        TP: rn.tp || head?.tp || '-',
        Semester: rn.smt || head?.smt || '-',
        'No Peserta': rn.no_peserta || '-',
        'Nama Siswa': rn.nama_siswa || '-',
        Kelas: rn.kelas || '-',
        Mulai: rn.mulai || '-',
        Selesai: rn.selesai || '-',
        Durasi: rn.durasi || '00:00:00',
        PG: Number(rn.nilai_pg || 0),
        Kompleks: Number(rn.kompleks_nilai || 0),
        Jodohkan: Number(rn.jodohkan_nilai || 0),
        Isian: Number(rn.isian_nilai || 0),
        Esai: Number(rn.nilai_esai || 0),
        'Total Nilai': Number(rn.total_nilai || 0),
      };
    });

    const summarySheetRows = targetRekaps.map((r, idx) => {
      const pesertaCount = db.cbt_rekap_nilai.filter(
        (rn) =>
          rn.id_jadwal === r.id_jadwal &&
          (!effectiveKelasId || rn.id_kelas === effectiveKelasId || classStudentIds.has(rn.id_siswa))
      ).length;
      return {
        No: idx + 1,
        'Kode Ujian': r.bank_kode || '-',
        'Mata Pelajaran': r.nama_mapel || '-',
        Jenis: r.kode_jenis || '-',
        TP: r.tp || '-',
        Semester: r.smt || '-',
        'Tgl Mulai': r.tgl_mulai || '-',
        'Tgl Selesai': r.tgl_selesai || '-',
        Kelas: effectiveKelas?.nama_kelas || r.nama_kelas || '-',
        'Jumlah Peserta': pesertaCount,
        Guru: r.nama_guru || '-',
      };
    });

    const sheets: Array<{ name: string; rows: Record<string, unknown>[]; colWidths?: number[] }> = [];
    if (detailSheetRows.length > 0) {
      sheets.push({
        name: 'Rekap Nilai Siswa',
        rows: detailSheetRows,
        colWidths: [5, 14, 24, 10, 12, 10, 18, 28, 12, 18, 18, 11, 8, 10, 10, 8, 8, 12],
      });
    }
    if (summarySheetRows.length > 0 || detailSheetRows.length === 0) {
      sheets.push({
        name: 'Ringkasan Rekap',
        rows: summarySheetRows.length > 0 ? summarySheetRows : [{ Keterangan: 'Tidak ada data rekap' }],
        colWidths: [5, 14, 24, 10, 12, 10, 13, 13, 18, 14, 24],
      });
    }

    const kodeSlug = (targetJadwalId && targetRekaps[0]?.bank_kode ? targetRekaps[0].bank_kode : 'semua').replace(/[^a-zA-Z0-9_-]+/g, '_');
    const kelasSlug = (effectiveKelas?.nama_kelas || 'semua_kelas').replace(/[^a-zA-Z0-9_-]+/g, '_');
    exportWorkbookToExcel(`rekap_nilai_cbt2_${kodeSlug}_${kelasSlug}.xlsx`.toLowerCase(), sheets);
  };

  return (
    <div className="space-y-3">
      <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-600 via-rose-600 to-purple-700 cbt-animated-gradient text-white px-4 py-3.5 shadow-md cbt-fade-up">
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
              <div className="text-[11px] font-semibold text-amber-100">Pelaksanaan Ujian · Arsip Penilaian</div>
              <h2 className="font-display text-lg sm:text-xl font-bold tracking-tight">Rekap Nilai Ujian CBT 2</h2>
              <p className="text-xs text-rose-50/90 mt-0.5">
                Arsipkan nilai jadwal ujian yang selesai ke tabel rekapitulasi permanen.
              </p>
            </div>
          </div>
          <div className="grid grid-cols-2 gap-2 shrink-0">
            <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[78px]">
              <div className="text-base font-extrabold tabular-nums">{filteredRekaps.length}</div>
              <div className="text-[10px] text-amber-100">Arsip Rekap</div>
            </div>
            <div className="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[78px]">
              <div className="text-base font-extrabold tabular-nums">{classNilaiCount}</div>
              <div className="text-[10px] text-amber-100">Nilai Kelas</div>
            </div>
          </div>
        </div>
      </section>

      {msg && (
        <div className="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-xl flex items-center gap-2">
          <CheckCircle2 className="w-4 h-4 shrink-0" />
          <span>{msg}</span>
        </div>
      )}

      <section className="bg-white border border-rose-200/80 rounded-xl overflow-hidden shadow-xs">
        <div className="h-1 w-full bg-gradient-to-r from-amber-500 via-rose-500 to-purple-600" />
        <div className="p-3 sm:p-3.5 space-y-3">
          <div className="flex flex-wrap items-center justify-between gap-2.5">
            <div className="flex flex-wrap items-center gap-2">
              {renderLevelKelasFilter('focus:ring-rose-500')}
              {renderJadwalSelect()}
            </div>
            <div className="flex flex-wrap items-center gap-2">
              <button
                type="button"
                disabled={!effectiveJadwalId}
                onClick={async () => {
                  if (!effectiveJadwalId) return;
                  await apiFetch(`/api/cbt/rekap/${effectiveJadwalId}`, { method: 'POST' });
                  await onRefresh();
                  notify('Nilai ujian berhasil direkap ke arsip.');
                }}
                className="px-3.5 py-1.5 bg-gradient-to-r from-amber-600 to-rose-600 hover:from-amber-700 hover:to-rose-700 text-white text-xs font-semibold rounded-lg inline-flex items-center gap-1.5 cursor-pointer shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
              >
                <CheckCircle2 className="w-3.5 h-3.5" /> Rekap Nilai Sekarang
              </button>
              <button
                type="button"
                disabled={!canExportRekapExcel}
                onClick={() => handleExportRekapExcel()}
                className="px-3 py-1.5 text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 rounded-lg inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
              >
                <Download className="w-3.5 h-3.5" /> Unduh Excel (.xlsx)
              </button>
              {hasAnyRekapInDb && !confirmDeleteAllRekap && (
                isCurrentActorAdmin() ? (
<button
                  type="button"
                  disabled={deletingRekap}
                  onClick={() => setConfirmDeleteAllRekap(true)}
                  className="px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 rounded-lg inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                >
                  <Trash2 className="w-3.5 h-3.5" /> Hapus Semua
                </button>
) : (
<button type="button" disabled aria-disabled="true" title={ADMIN_DELETE_LOCK_TITLE} className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-80"><Lock className="w-3.5 h-3.5" /><span>Hapus Semua</span></button>
)
              )}
              {hasAnyRekapInDb && confirmDeleteAllRekap && (
                <span className="inline-flex items-center gap-1.5">
                  <button
                    type="button"
                    disabled={deletingRekap || !isCurrentActorAdmin()}
                    aria-disabled={deletingRekap || !isCurrentActorAdmin()}
                    title={!isCurrentActorAdmin() ? ADMIN_DELETE_LOCK_TITLE : undefined}
                    onClick={async () => {
                      if (!isCurrentActorAdmin()) return;
                      setDeletingRekap(true);
                      try {
                        await apiFetch('/api/cbt/rekap', { method: 'DELETE' });
                        setConfirmDeleteAllRekap(false);
                        setDetailRekapJadwalId(null);
                        await onRefresh();
                        notify('Semua data rekap nilai ujian berhasil dihapus & dipindahkan ke Arsip Data Terhapus.');
                      } finally {
                        setDeletingRekap(false);
                      }
                    }}
                    className={`px-2.5 py-1.5 rounded-lg text-xs font-semibold ${
                      !isCurrentActorAdmin()
                        ? 'bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed opacity-80'
                        : 'bg-rose-600 hover:bg-rose-700 text-white cursor-pointer disabled:opacity-50'
                    }`}
                  >
                    {deletingRekap ? 'Menghapus...' : 'Ya, Hapus Semua'}
                  </button>
                  <button
                    type="button"
                    disabled={deletingRekap}
                    onClick={() => setConfirmDeleteAllRekap(false)}
                    className="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold cursor-pointer"
                  >
                    Batal
                  </button>
                </span>
              )}
            </div>
          </div>

          {filteredRekaps.length === 0 ? (
            <div className="py-8 text-center text-xs text-slate-500 border border-dashed border-amber-300 bg-amber-50/40 rounded-xl">
              <FileText className="w-6 h-6 text-amber-500 mx-auto mb-1.5" />
              Belum ada rekap nilai untuk kelas {effectiveKelas?.nama_kelas || '-'}. Klik &quot;Rekap Nilai Sekarang&quot; di atas.
            </div>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-slate-200 text-slate-500 text-left">
                    <th className="py-2 pr-3 font-semibold">Kode</th>
                    <th className="py-2 pr-3 font-semibold">Mata Pelajaran</th>
                    <th className="py-2 pr-3 font-semibold">Jenis / Periode</th>
                    <th className="py-2 pr-3 font-semibold">Kelas</th>
                    <th className="py-2 pr-3 font-semibold text-right">Peserta</th>
                    <th className="py-2 font-semibold text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {filteredRekaps.map((r) => {
                    const rows = db.cbt_rekap_nilai.filter(
                      (rn) =>
                        rn.id_jadwal === r.id_jadwal &&
                        (!effectiveKelasId || rn.id_kelas === effectiveKelasId || classStudentIds.has(rn.id_siswa))
                    );
                    const isConfirming = confirmDeleteRekapId === r.id_jadwal;
                    return (
                      <tr key={r.id_rekap} className="hover:bg-amber-50/30 transition-colors">
                        <td className="py-2 pr-3 font-mono font-bold text-rose-700">{r.bank_kode}</td>
                        <td className="py-2 pr-3 font-semibold text-slate-900">{r.nama_mapel}</td>
                        <td className="py-2 pr-3 text-slate-600 tabular-nums">
                          {r.kode_jenis} · {r.tp} ({r.smt})
                        </td>
                        <td className="py-2 pr-3 text-slate-700">{effectiveKelas?.nama_kelas || r.nama_kelas}</td>
                        <td className="py-2 pr-3 text-right font-mono font-bold text-indigo-700 tabular-nums">
                          {rows.length} siswa
                        </td>
                        <td className="py-2 text-right whitespace-nowrap space-x-1">
                          <button
                            type="button"
                            onClick={() =>
                              setDetailRekapJadwalId((prev) => (prev === r.id_jadwal ? null : r.id_jadwal))
                            }
                            className={`px-2.5 py-1 rounded-lg border text-[11px] font-semibold cursor-pointer ${
                              detailRekapJadwalId === r.id_jadwal
                                ? 'border-indigo-600 bg-indigo-600 text-white'
                                : 'border-indigo-200 text-indigo-700 hover:bg-indigo-50'
                            }`}
                          >
                            Detail
                          </button>
                          <button
                            type="button"
                            onClick={() => handleExportRekapExcel(r.id_jadwal)}
                            className="px-2.5 py-1 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 text-[11px] font-semibold cursor-pointer inline-flex items-center gap-1"
                          >
                            <Download className="w-3 h-3" /> Excel
                          </button>
                          {!isConfirming ? (
                            isCurrentActorAdmin() ? (
                              <button
                                type="button"
                                onClick={() => setConfirmDeleteRekapId(r.id_jadwal)}
                                className="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-[11px] font-semibold cursor-pointer"
                              >
                                Hapus
                              </button>
                            ) : (
                              <button
                                type="button"
                                disabled
                                aria-disabled="true"
                                title={ADMIN_DELETE_LOCK_TITLE}
                                className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-100 text-slate-400 text-[11px] font-semibold cursor-not-allowed opacity-80"
                              >
                                <Lock className="w-3 h-3" />
                                Hapus
                              </button>
                            )
                          ) : (
                            <span className="inline-flex items-center gap-1">
                              <button
                                type="button"
                                disabled={deletingRekap || !isCurrentActorAdmin()}
                                aria-disabled={deletingRekap || !isCurrentActorAdmin()}
                                title={!isCurrentActorAdmin() ? ADMIN_DELETE_LOCK_TITLE : undefined}
                                onClick={async () => {
                                  if (!isCurrentActorAdmin()) return;
                                  setDeletingRekap(true);
                                  try {
                                    await apiFetch(`/api/cbt/rekap/${r.id_jadwal}`, { method: 'DELETE' });
                                    setConfirmDeleteRekapId(null);
                                    if (detailRekapJadwalId === r.id_jadwal) setDetailRekapJadwalId(null);
                                    await onRefresh();
                                    notify('Arsip rekap nilai berhasil dihapus.');
                                  } finally {
                                    setDeletingRekap(false);
                                  }
                                }}
                                className={`px-2 py-1 rounded-lg text-[11px] font-semibold ${
                                  !isCurrentActorAdmin()
                                    ? 'bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed opacity-80'
                                    : 'bg-rose-600 hover:bg-rose-700 text-white cursor-pointer'
                                }`}
                              >
                                Ya, Hapus
                              </button>
                              <button
                                type="button"
                                onClick={() => setConfirmDeleteRekapId(null)}
                                className="px-2 py-1 rounded-lg text-slate-600 hover:bg-slate-100 text-[11px] font-medium cursor-pointer"
                              >
                                Batal
                              </button>
                            </span>
                          )}
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          )}

          {filteredRekapNilai.length > 0 && (
            <div className="pt-3 border-t border-slate-200 space-y-2">
              <div className="flex items-center justify-between">
                <h4 className="text-xs font-bold text-slate-900">
                  Detail Nilai Peserta Dalam Rekap ({filteredRekapNilai.length})
                </h4>
                {detailRekapJadwalId !== null && (
                  <button
                    type="button"
                    onClick={() => setDetailRekapJadwalId(null)}
                    className="text-xs text-indigo-600 font-semibold cursor-pointer hover:underline"
                  >
                    Tampilkan Semua
                  </button>
                )}
              </div>
              <div className="overflow-x-auto">
                <table className="w-full text-xs">
                  <thead>
                    <tr className="border-b border-slate-200 text-slate-500 text-left">
                      <th className="py-1.5 pr-3 font-semibold">No Peserta</th>
                      <th className="py-1.5 pr-3 font-semibold">Nama Siswa</th>
                      <th className="py-1.5 pr-3 font-semibold">Kelas</th>
                      <th className="py-1.5 pr-3 font-semibold text-center">PG</th>
                      <th className="py-1.5 pr-3 font-semibold text-center">Esai</th>
                      <th className="py-1.5 text-right font-semibold">Total Nilai</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {filteredRekapNilai.slice(0, 150).map((rn) => (
                      <tr key={rn.id_rekap_nilai}>
                        <td className="py-1.5 pr-3 font-mono text-indigo-700">{rn.no_peserta || '-'}</td>
                        <td className="py-1.5 pr-3 font-semibold text-slate-900">{rn.nama_siswa || '-'}</td>
                        <td className="py-1.5 pr-3 text-slate-600">{rn.kelas || '-'}</td>
                        <td className="py-1.5 pr-3 text-center tabular-nums">{Number(rn.nilai_pg || 0).toFixed(1)}</td>
                        <td className="py-1.5 pr-3 text-center tabular-nums">{Number(rn.nilai_esai || 0).toFixed(1)}</td>
                        <td className="py-1.5 text-right font-bold text-emerald-700 tabular-nums">
                          {Number(rn.total_nilai || 0).toFixed(2)}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          )}
        </div>
      </section>
    </div>
  );
};
