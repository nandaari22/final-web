import React, { useEffect, useRef, useState } from 'react';
import { formatDateMMDDYYYY, formatDateTimeMMDDYYYY } from '../../utils/dateFormat.ts';
import {
  Plus,
  Trash2,
  Edit3,
  FolderOpen,
  Gamepad2,
  Globe,
  Link2,
  Play,
  Upload,
  ArrowLeft,
  X,
  Download,
  FileSpreadsheet,
  FileText,
  BookOpen,
  ChevronDown,
  ChevronUp,
  CheckCircle2,
  AlertCircle,
  ImagePlus,
  Loader2,
  ExternalLink,
  Cloud,
  Sigma,
  Check,
  SlidersHorizontal,
  Search,
  Layers,
  ListChecks,
  PenLine,
  RotateCcw,
  Copy,
  LayoutGrid,
  List,
  RefreshCw,
  History,
  Users,
  Clock,
  UserCheck,
  Lock,
} from 'lucide-react';
import * as XLSX from 'xlsx';
import { Document, HeadingLevel, Packer, Paragraph, TextRun } from 'docx';
import { apiFetch } from './api.ts';
import { MathEquationModal, MathText, hasMathFormula } from './MathText.tsx';
import { ADMIN_DELETE_LOCK_TITLE, isCurrentActorAdmin } from '../../utils/deleteGuard.ts';
import { parseDocumentSoalFile, parseExcelSoalFile } from './soalImportParser.ts';
import type { CbtGamePlayHistory, CbtKelas, CbtMapel, CbtPaketSoal, CbtSiswa, CbtSoal, CbtTugas, CbtUploadFile } from './types.ts';
import { ConfirmDeleteModal } from '../ConfirmDeleteModal.tsx';
import { api } from '../../api';
import type { MediaLibraryItem } from '../../types';
import { resolveMediaAssetUrl } from '../../utils/loginDefaults';
import { CbtExamSimulationModal } from './CbtExamSimulationModal.tsx';

const CBT1_DRIVE_FOLDER_ID = '1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf';

function isPreviewableImageUrl(raw?: string): boolean {
  const s = String(raw || '').trim();
  return /^(data:image\/|blob:|https?:\/\/|\/)/i.test(s);
}

function readFileAsDataUrl(file: File): Promise<string> {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(String(reader.result || ''));
    reader.onerror = () => reject(new Error('Gagal membaca berkas dari perangkat.'));
    reader.readAsDataURL(file);
  });
}

async function uploadImageToMainDrive(
  file: File,
  labelPrefix: string
): Promise<{ url: string; driveUrl: string; filename: string }> {
  const allowed = /^image\/(png|jpeg|jpg|webp|gif)$/i;
  if (!allowed.test(file.type) && !/\.(png|jpe?g|webp|gif)$/i.test(file.name)) {
    throw new Error('Format gambar harus PNG, JPG, WEBP, atau GIF.');
  }
  if (file.size > 4.5 * 1024 * 1024) {
    throw new Error('Ukuran gambar maksimal 4,5 MB.');
  }
  const dataUrl = await readFileAsDataUrl(file);
  const safeName = `${labelPrefix}_${file.name}`.replace(/[^a-zA-Z0-9._-]+/g, '_');

  const res = await fetch('/api/media-library', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      filename: safeName,
      dataUrl,
      category: 'cbt',
    }),
  });
  const payload = await res.json().catch(() => ({}));
  if (!res.ok || !payload?.ok || !payload?.item?.url) {
    throw new Error(payload?.error || `Gagal mengunggah gambar ke Google Drive (${res.status}).`);
  }

  // Register file metadata in CBT supporting file list (non-blocking)
  void apiFetch('/api/files', {
    method: 'POST',
    body: JSON.stringify({
      XNamaFile: payload.item.filename || safeName,
      XFolder: 'pictures',
    }),
  }).catch(() => {});

  return {
    url: String(payload.item.url),
    driveUrl: String(payload.item.driveUrl || ''),
    filename: String(payload.item.filename || safeName),
  };
}

async function archiveImportFileToMainDrive(
  file: File,
  kodeSoal: string
): Promise<{ ok: boolean; driveUrl?: string; error?: string }> {
  if (file.size > 10 * 1024 * 1024) {
    return { ok: false, error: 'Ukuran file melebihi batas arsip Drive 10 MB.' };
  }
  try {
    const dataUrl = await readFileAsDataUrl(file);
    const today = new Date().toISOString().slice(0, 10);
    const res = await fetch('/api/discipline/evidence-upload', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        filename: file.name,
        mimeType: file.type || 'application/octet-stream',
        size: file.size,
        base64Data: dataUrl,
        date: today,
        className: 'BankSoal',
        studentName: kodeSoal || 'CBT',
      }),
    });
    const payload = await res.json().catch(() => ({}));
    if (!res.ok || !payload?.ok) {
      return { ok: false, error: payload?.error || 'Konfigurasi Google Drive belum tersedia.' };
    }
    const driveUrl = String(payload?.attachment?.driveUrl || '');
    const storedName = String(payload?.attachment?.name || file.name);
    void apiFetch('/api/files', {
      method: 'POST',
      body: JSON.stringify({
        XNamaFile: storedName,
        XFolder: 'dokumen',
      }),
    }).catch(() => {});
    return { ok: true, driveUrl };
  } catch (err: any) {
    return { ok: false, error: err?.message || 'Koneksi ke Google Drive gagal.' };
  }
}

interface ImageInputProps {
  label: string;
  value: string;
  onChange: (nextVal: string) => void;
  filePrefix: string;
  compact?: boolean;
  onUploaded?: () => void;
}

const CbtImageInput: React.FC<ImageInputProps> = ({
  label,
  value,
  onChange,
  filePrefix,
  compact = false,
  onUploaded,
}) => {
  const [uploading, setUploading] = useState(false);
  const [uploadErr, setUploadErr] = useState('');
  const [imgBroken, setImgBroken] = useState(false);
  const [lastDriveUrl, setLastDriveUrl] = useState('');
  const [confirmClear, setConfirmClear] = useState(false);
  const [galleryOpen, setGalleryOpen] = useState(false);
  const [galleryItems, setGalleryItems] = useState<MediaLibraryItem[]>([]);
  const [galleryFolderId, setGalleryFolderId] = useState(CBT1_DRIVE_FOLDER_ID);
  const [galleryLoading, setGalleryLoading] = useState(false);
  const [galleryUploading, setGalleryUploading] = useState(false);
  const [galleryError, setGalleryError] = useState('');
  const [galleryNotice, setGalleryNotice] = useState('');

  useEffect(() => {
    setImgBroken(false);
  }, [value]);

  const loadGallery = async () => {
    setGalleryLoading(true);
    setGalleryError('');
    setGalleryNotice('');
    try {
      const res = await api.getMediaLibrary();
      if (res.driveFolderId) setGalleryFolderId(res.driveFolderId);
      if (res.message) setGalleryNotice(res.message);
      setGalleryItems(Array.isArray(res.items) ? res.items : []);
    } catch (err: any) {
      setGalleryError(err?.message || 'Gagal memuat galeri Google Drive.');
    } finally {
      setGalleryLoading(false);
    }
  };

  const handleOpenGallery = () => {
    setGalleryOpen(true);
    void loadGallery();
  };

  const handleGalleryUpload = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setGalleryUploading(true);
    setGalleryError('');
    try {
      const uploaded = await uploadImageToMainDrive(file, filePrefix);
      onChange(uploaded.url);
      setLastDriveUrl(uploaded.driveUrl);
      onUploaded?.();
      await loadGallery();
      setGalleryOpen(false);
    } catch (err: any) {
      setGalleryError(err?.message || 'Gagal mengunggah gambar ke Google Drive.');
    } finally {
      setGalleryUploading(false);
    }
  };

  const handleFileChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setUploading(true);
    setUploadErr('');
    try {
      const uploaded = await uploadImageToMainDrive(file, filePrefix);
      onChange(uploaded.url);
      setLastDriveUrl(uploaded.driveUrl);
      onUploaded?.();
    } catch (err: any) {
      setUploadErr(err?.message || 'Gagal mengunggah gambar ke Google Drive.');
    } finally {
      setUploading(false);
    }
  };

  const resolvedPreview = value ? resolveMediaAssetUrl(value) : '';
  const driveIdMatch =
    value.match(/\/api\/media-library\/drive\/([A-Za-z0-9_-]+)/i)?.[1] ||
    (value.includes('media_drive_file')
      ? value.match(/[?&]id=([A-Za-z0-9_-]+)/i)?.[1] || ''
      : '');
  const isDrivePath = Boolean(driveIdMatch);
  const driveLink =
    lastDriveUrl ||
    (driveIdMatch ? `https://drive.google.com/file/d/${encodeURIComponent(driveIdMatch)}/view` : '');

  return (
    <div className={compact ? 'space-y-2' : 'space-y-2 bg-slate-50/80 border border-slate-200/80 rounded-xl p-3.5'}>
      <div className="flex flex-wrap items-center justify-between gap-2">
        <span className={compact ? 'text-[11px] font-medium text-slate-600' : 'text-xs font-semibold text-slate-700'}>
          {label}
        </span>
        <div className="flex flex-wrap items-center gap-1.5">
          <button
            type="button"
            onClick={handleOpenGallery}
            className="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg border bg-white hover:bg-indigo-50 border-indigo-200 text-indigo-700 transition-colors whitespace-nowrap shrink-0 cursor-pointer"
          >
            <FolderOpen className="w-3.5 h-3.5" />
            <span>{compact ? 'Galeri' : 'Galeri Drive'}</span>
          </button>
          <label
            className={`inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg border transition-colors whitespace-nowrap shrink-0 ${
              uploading
                ? 'bg-indigo-50 border-indigo-200 text-indigo-500 pointer-events-none'
                : 'bg-indigo-50 hover:bg-indigo-100 border-indigo-200 text-indigo-700 cursor-pointer'
            }`}
          >
            {uploading ? <Loader2 className="w-3.5 h-3.5 animate-spin" /> : <ImagePlus className="w-3.5 h-3.5" />}
            <span>{uploading ? 'Mengunggah...' : 'Upload ke Drive'}</span>
            <input
              type="file"
              accept="image/png,image/jpeg,image/webp,image/gif"
              disabled={uploading}
              onChange={handleFileChange}
              className="hidden"
            />
          </label>
          {value && (
            <button
              type="button"
              onClick={() => setConfirmClear(true)}
              className="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
              title="Hapus gambar"
              aria-label="Hapus gambar"
            >
              <X className="w-3.5 h-3.5" />
            </button>
          )}
        </div>
      </div>

      {confirmClear && (
        <div className="flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-xs">
          <span className="font-medium text-rose-800">
            Hapus {label.toLowerCase()} ini dari butir soal?
          </span>
          <div className="flex items-center gap-1.5">
            <button
              type="button"
              onClick={() => setConfirmClear(false)}
              className="px-2.5 py-1 text-[11px] font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 rounded-lg cursor-pointer"
            >
              Batal
            </button>
            <button
              type="button"
              onClick={() => {
                onChange('');
                setLastDriveUrl('');
                setUploadErr('');
                setConfirmClear(false);
              }}
              className="px-2.5 py-1 text-[11px] font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg cursor-pointer"
            >
              Ya, Hapus
            </button>
          </div>
        </div>
      )}

      <input
        type="text"
        value={value}
        onChange={(e) => {
          onChange(e.target.value);
          setLastDriveUrl('');
        }}
        placeholder="URL gambar / upload otomatis ke Google Drive..."
        className={`${inputCls} ${compact ? 'py-1.5 text-xs' : 'py-2 text-xs'} bg-white`}
      />

      {uploadErr && (
        <div className="text-[11px] font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2.5 py-1.5 flex items-start gap-1.5">
          <AlertCircle className="w-3.5 h-3.5 shrink-0 mt-0.5" />
          <span>{uploadErr}</span>
        </div>
      )}

      {value && (
        <div className="flex flex-wrap items-center gap-3 pt-1">
          {isPreviewableImageUrl(resolvedPreview) && !imgBroken ? (
            <img
              src={resolvedPreview}
              alt={label}
              referrerPolicy="no-referrer"
              onError={() => setImgBroken(true)}
              className={`${compact ? 'h-16 max-w-[160px]' : 'h-28 max-w-[260px]'} rounded-lg border border-slate-200 bg-white object-contain`}
            />
          ) : (
            <span className="text-[11px] font-mono text-slate-500 bg-white border border-slate-200 px-2.5 py-1 rounded-lg truncate max-w-full">
              {value}
            </span>
          )}
          {isDrivePath && (
            <div className="flex flex-col gap-1 text-[11px]">
              <span className="inline-flex items-center gap-1 font-medium text-emerald-700">
                <Cloud className="w-3.5 h-3.5 shrink-0" />
                Tersimpan di Google Drive
              </span>
              {driveLink && (
                <a
                  href={driveLink}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex items-center gap-1 text-indigo-600 hover:underline font-medium"
                >
                  Buka di Drive <ExternalLink className="w-3 h-3" />
                </a>
              )}
            </div>
          )}
        </div>
      )}

      {galleryOpen && (
        <div
          className="fixed inset-0 z-[80] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
          onClick={(e) => {
            if (e.target === e.currentTarget) setGalleryOpen(false);
          }}
        >
          <div className="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-3xl max-h-[85vh] flex flex-col overflow-hidden">
            <div className="px-5 py-3.5 bg-gradient-to-r from-indigo-600 via-blue-600 to-teal-600 text-white flex items-center justify-between gap-3 shrink-0">
              <div className="min-w-0">
                <h3 className="text-sm font-bold truncate">
                  Galeri Folder Tersimpan (Google Drive)
                </h3>
                <p className="text-[11px] text-white/85 truncate font-mono">
                  Folder ID: {galleryFolderId} · {label}
                </p>
              </div>
              <button
                type="button"
                onClick={() => setGalleryOpen(false)}
                className="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer shrink-0"
                aria-label="Tutup galeri"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <div className="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
              <div className="flex flex-wrap items-center gap-2">
                <a
                  href={`https://drive.google.com/drive/folders/${encodeURIComponent(galleryFolderId)}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg transition-colors"
                >
                  <ExternalLink className="w-3.5 h-3.5" />
                  Buka Drive
                </a>
                <button
                  type="button"
                  onClick={() => void loadGallery()}
                  disabled={galleryLoading}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg cursor-pointer disabled:opacity-60"
                >
                  <RefreshCw className={`w-3.5 h-3.5 ${galleryLoading ? 'animate-spin' : ''}`} />
                  Muat Ulang
                </button>
              </div>
              <label
                className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg text-white transition-colors ${
                  galleryUploading
                    ? 'bg-indigo-400 pointer-events-none'
                    : 'bg-indigo-600 hover:bg-indigo-700 cursor-pointer'
                }`}
              >
                {galleryUploading ? (
                  <Loader2 className="w-3.5 h-3.5 animate-spin" />
                ) : (
                  <Upload className="w-3.5 h-3.5" />
                )}
                <span>{galleryUploading ? 'Mengunggah...' : 'Upload Gambar Baru'}</span>
                <input
                  type="file"
                  accept="image/png,image/jpeg,image/webp,image/gif"
                  disabled={galleryUploading}
                  onChange={handleGalleryUpload}
                  className="hidden"
                />
              </label>
            </div>

            <div className="p-5 overflow-y-auto flex-1 space-y-3">
              {galleryNotice && (
                <div className="px-3.5 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                  {galleryNotice}
                </div>
              )}
              {galleryError && (
                <div className="px-3.5 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-medium">
                  {galleryError}
                </div>
              )}
              {galleryLoading ? (
                <div className="py-12 text-center text-xs text-slate-500 flex flex-col items-center gap-2">
                  <Loader2 className="w-6 h-6 animate-spin text-indigo-600" />
                  <span>Memuat gambar dari Google Drive...</span>
                </div>
              ) : galleryItems.length === 0 ? (
                <div className="py-12 text-center text-xs text-slate-500 bg-slate-50 border border-dashed border-slate-300 rounded-xl">
                  Belum ada gambar tersimpan di folder Google Drive ini.
                </div>
              ) : (
                <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                  {galleryItems.map((item) => {
                    const isSelected =
                      resolvedPreview === resolveMediaAssetUrl(item.url);
                    return (
                      <div
                        key={item.fileId || item.filename}
                        className={`rounded-xl border p-2 flex flex-col gap-2 bg-white transition-all ${
                          isSelected
                            ? 'border-emerald-500 ring-2 ring-emerald-200'
                            : 'border-slate-200 hover:border-indigo-300'
                        }`}
                      >
                        <div className="aspect-square rounded-lg bg-slate-50 border border-slate-100 overflow-hidden flex items-center justify-center">
                          <img
                            src={resolveMediaAssetUrl(item.url)}
                            alt={item.filename}
                            loading="lazy"
                            referrerPolicy="no-referrer"
                            className="w-full h-full object-contain"
                          />
                        </div>
                        <div className="text-[11px] font-medium text-slate-700 truncate" title={item.filename}>
                          {item.filename}
                        </div>
                        <button
                          type="button"
                          onClick={() => {
                            onChange(item.url);
                            setLastDriveUrl(item.driveUrl || '');
                            setUploadErr('');
                            setGalleryOpen(false);
                          }}
                          className={`w-full px-2.5 py-1.5 text-[11px] font-semibold text-white rounded-lg cursor-pointer ${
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
          </div>
        </div>
      )}
    </div>
  );
};

interface Props {
  tab: 'daftar_soal' | 'upl_filesoal';
  kelas: CbtKelas[];
  mapel: CbtMapel[];
  paketsoal: CbtPaketSoal[];
  tugas: CbtTugas[];
  files: CbtUploadFile[];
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
  onRefresh: () => void;
}

const inputCls =
  'w-full bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 outline-none transition-all';

const labelCls = 'block text-xs font-medium text-slate-600 mb-1.5';

const primaryBtnCls =
  'inline-flex items-center justify-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer';

export const AdminBankSoal: React.FC<Props> = ({
  tab,
  kelas,
  mapel,
  paketsoal,
  tugas,
  files,
  isStudentView = false,
  studentPlayer = null,
  studentDefaultClass = '',
  onRefresh,
}) => {
  const [selectedKode, setSelectedKode] = useState<string>('');
  const [soalList, setSoalList] = useState<CbtSoal[]>([]);
  const [importingSoal, setImportingSoal] = useState(false);
  const [importingDoc, setImportingDoc] = useState(false);
  const [showImportGuide, setShowImportGuide] = useState(false);
  const [guideTab, setGuideTab] = useState<'dokumen' | 'excel'>('dokumen');
  const [importNotice, setImportNotice] = useState<{ tone: 'success' | 'warning'; text: string } | null>(null);
  const [paketSearch, setPaketSearch] = useState('');
  const [paketFilterStatus, setPaketFilterStatus] = useState<'all' | 'active' | 'inactive'>('all');
  const [paketFilterMapel, setPaketFilterMapel] = useState('ALL');
  const [showCreatePaket, setShowCreatePaket] = useState(true);
  const [soalSearch, setSoalSearch] = useState('');
  const [soalFilterJenis, setSoalFilterJenis] = useState<'all' | '1' | '2'>('all');
  const createKodeInputRef = useRef<HTMLInputElement | null>(null);
  const [deleteConfirm, setDeleteConfirm] = useState<{
    title: string;
    itemName: string;
    message: string;
    warningText?: string;
    onConfirm: () => Promise<void>;
  } | null>(null);
  const [deletingAction, setDeletingAction] = useState(false);
  const [simulasiTarget, setSimulasiTarget] = useState<{
    paket: CbtPaketSoal;
    mapelName: string;
    soal: CbtSoal[];
  } | null>(null);
  const [loadingSimulasiKode, setLoadingSimulasiKode] = useState<string>('');

  const handleOpenSimulasi = async (paket: CbtPaketSoal, overrideSoal?: CbtSoal[]) => {
    const mapelName =
      mapel.find((m) => m.XKodeMapel === paket.XKodeMapel)?.XNamaMapel ||
      paket.XKodeMapel ||
      'Mata Pelajaran';
    if (overrideSoal) {
      setSimulasiTarget({ paket, mapelName, soal: overrideSoal });
      return;
    }
    setLoadingSimulasiKode(paket.XKodeSoal);
    try {
      const rows = await apiFetch<CbtSoal[]>(
        `/api/soal?kodeSoal=${encodeURIComponent(paket.XKodeSoal)}`
      );
      setSimulasiTarget({
        paket,
        mapelName,
        soal: Array.isArray(rows) ? rows : [],
      });
    } catch {
      setSimulasiTarget({ paket, mapelName, soal: [] });
    } finally {
      setLoadingSimulasiKode('');
    }
  };

  // New Paket form
  const [newPaket, setNewPaket] = useState({
    XKodeSoal: '',
    XPaketSoal: '',
    XKodeMapel: mapel[0]?.XKodeMapel || '',
    XKodeKelas: kelas[0]?.XKodeKelas || '',
    XLevel: kelas[0]?.XKodeLevel || 'Kelas X',
    XKodeJurusan: 'ALL',
    XJumPilihan: 4,
    XPersenPil: 70,
    XPersenEsai: 30,
    XAcakSoal: 'Y',
    XBatasPilGanda: '',
    XBatasEsai: '',
    XTampilPilGanda: '',
    XTampilEsai: '',
  });
  const [paketTingkat, setPaketTingkat] = useState('');
  const [selectedPaketKelas, setSelectedPaketKelas] = useState<string[]>([]);
  const [paketKelasPickerOpen, setPaketKelasPickerOpen] = useState(false);
  const [paketKelasError, setPaketKelasError] = useState('');
  const paketKelasPickerRef = useRef<HTMLDivElement | null>(null);
  const [editingPaketLimits, setEditingPaketLimits] = useState<{
    Urut: number;
    XKodeSoal: string;
    XPaketSoal: string;
    XStatusSoal: 'Y' | 'N';
    XBatasPilGanda: string;
    XBatasEsai: string;
    XTampilPilGanda: string;
    XTampilEsai: string;
    XPersenPil: string;
    XPersenEsai: string;
  } | null>(null);
  const [paketLimitsError, setPaketLimitsError] = useState('');
  const [savingPaketLimits, setSavingPaketLimits] = useState(false);
  const [soalFormError, setSoalFormError] = useState('');

  useEffect(() => {
    if (!paketKelasPickerOpen) return;
    const handleOutside = (e: MouseEvent) => {
      if (paketKelasPickerRef.current && !paketKelasPickerRef.current.contains(e.target as Node)) {
        setPaketKelasPickerOpen(false);
      }
    };
    document.addEventListener('mousedown', handleOutside);
    return () => document.removeEventListener('mousedown', handleOutside);
  }, [paketKelasPickerOpen]);

  const getClassTingkat = (k: Pick<CbtKelas, 'XKodeLevel' | 'XKodeKelas' | 'XNamaKelas'>) => {
    const raw = String(k.XKodeLevel || '').trim();
    if (raw && raw.toUpperCase() !== 'ALL') return raw;
    const name = String(k.XNamaKelas || k.XKodeKelas || '').trim();
    const match = name.match(/^(Kelas\s*)?(\d+|VII|VIII|IX|X|XI|XII)\b/i);
    if (match) return match[2].toUpperCase();
    return name || 'Umum';
  };

  const paketTingkatList = Array.from(new Set(kelas.map(getClassTingkat))).sort((a, b) =>
    a.localeCompare(b, 'id', { numeric: true })
  );
  const activePaketTingkat = paketTingkatList.includes(paketTingkat)
    ? paketTingkat
    : paketTingkatList[0] || '';
  const paketKelasOptions = kelas.filter((k) => getClassTingkat(k) === activePaketTingkat);
  const validSelectedPaketKelas = selectedPaketKelas.filter((code) =>
    paketKelasOptions.some((k) => k.XKodeKelas === code)
  );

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

  // New/Edit Soal form
  const [editingSoal, setEditingSoal] = useState<Partial<CbtSoal> | null>(null);
  const [mathTarget, setMathTarget] = useState<{
    field: 'XTanya' | 'XJawab1' | 'XJawab2' | 'XJawab3' | 'XJawab4' | 'XJawab5';
    label: string;
  } | null>(null);
  const questionRef = React.useRef<HTMLTextAreaElement>(null);
  const optionRefs = React.useRef<Record<number, HTMLInputElement | null>>({});

  const insertFormulaIntoTarget = (wrappedLatex: string) => {
    if (!mathTarget) return;
    const field = mathTarget.field;
    const el =
      field === 'XTanya'
        ? questionRef.current
        : optionRefs.current[Number(field.replace('XJawab', ''))];

    setEditingSoal((prev) => {
      if (!prev) return prev;
      const currentVal = String((prev as any)[field] || '');
      const start = el && typeof el.selectionStart === 'number' ? el.selectionStart : currentVal.length;
      const end = el && typeof el.selectionEnd === 'number' ? el.selectionEnd : currentVal.length;
      const nextVal = currentVal.slice(0, start) + wrappedLatex + currentVal.slice(end);
      window.requestAnimationFrame(() => {
        if (el) {
          el.focus();
          const pos = start + wrappedLatex.length;
          el.setSelectionRange(pos, pos);
        }
      });
      return { ...prev, [field]: nextVal };
    });
  };

  // New Tugas form
  const [newTugas, setNewTugas] = useState({
    XLevel: 'Kelas X',
    XNIK: '',
    XKodeMapel: mapel[0]?.XKodeMapel || '',
    XKodeKelas: kelas[0]?.XKodeKelas || '',
    XKodeJurusan: 'UMUM',
    XSemester: 1,
    XSetId: '2026/2027',
    XNilaiTugas: 80,
  });

  // Media Permainan (URL Permainan + Riwayat Bermain) UI state
  const [newGame, setNewGame] = useState({
    XJudul: '',
    XNamaFile: '',
    XLevel: '',
    XKodeKelas: '',
  });
  const [fileSearch, setFileSearch] = useState('');
  const [fileViewMode, setFileViewMode] = useState<'grid' | 'table'>('grid');
  const [showFileForm, setShowFileForm] = useState(false);
  const [editingFileUrut, setEditingFileUrut] = useState<number | null>(null);
  const [fileSaving, setFileSaving] = useState(false);
  const [fileFormError, setFileFormError] = useState('');
  const [fileNotice, setFileNotice] = useState<{ tone: 'success' | 'error'; text: string } | null>(null);
  const [copiedFileUrut, setCopiedFileUrut] = useState<number | null>(null);
  const [playingGame, setPlayingGame] = useState<CbtUploadFile | null>(null);
  const [activePlayerName, setActivePlayerName] = useState('');
  const [activePlayerKelas, setActivePlayerKelas] = useState('');
  const fileNameInputRef = useRef<HTMLInputElement | null>(null);
  const gameFormRef = useRef<HTMLFormElement | null>(null);
  const gameHistoryRef = useRef<HTMLDivElement | null>(null);
  const [gameHistory, setGameHistory] = useState<CbtGamePlayHistory[]>([]);
  const [gameHistoryLoading, setGameHistoryLoading] = useState(false);
  const [gameHistorySearch, setGameHistorySearch] = useState('');
  const [gameHistoryGameFilter, setGameHistoryGameFilter] = useState('0');
  const [cbtSiswaList, setCbtSiswaList] = useState<CbtSiswa[]>([]);
  const [playPrompt, setPlayPrompt] = useState<{
    item: CbtUploadFile | null;
    mode: 'embed' | 'open_tab';
    allowPickGame?: boolean;
  } | null>(null);
  const [playerForm, setPlayerForm] = useState({
    selectedFileUrut: 0,
    selectedKelas: '',
    selectedSiswaKey: '',
    namaSiswa: '',
    nomerUjian: '',
    nik: '',
    error: '',
    saving: false,
  });

  useEffect(() => {
    if (tab !== 'upl_filesoal') return;
    let active = true;
    setGameHistoryLoading(true);
    Promise.all([
      apiFetch<CbtGamePlayHistory[]>('/api/files/history').catch(() => []),
      apiFetch<CbtSiswa[]>('/api/siswa').catch(() => []),
    ])
      .then(([hist, siswaRows]) => {
        if (!active) return;
        setGameHistory(Array.isArray(hist) ? hist : []);
        setCbtSiswaList(Array.isArray(siswaRows) ? siswaRows : []);
      })
      .finally(() => {
        if (active) setGameHistoryLoading(false);
      });
    return () => {
      active = false;
    };
  }, [tab]);

  useEffect(() => {
    if (mapel.length > 0 && !newPaket.XKodeMapel) {
      setNewPaket((prev) => ({ ...prev, XKodeMapel: mapel[0].XKodeMapel }));
    }
    if (kelas.length > 0 && (!newPaket.XKodeKelas || newPaket.XKodeKelas === 'ALL')) {
      setNewPaket((prev) => ({
        ...prev,
        XKodeKelas: kelas[0].XKodeKelas,
        XLevel: kelas[0].XKodeLevel || prev.XLevel,
      }));
    }
    if (mapel.length > 0 && !newTugas.XKodeMapel) {
      setNewTugas((prev) => ({ ...prev, XKodeMapel: mapel[0].XKodeMapel }));
    }
    if (kelas.length > 0 && !newTugas.XKodeKelas) {
      setNewTugas((prev) => ({ ...prev, XKodeKelas: kelas[0].XKodeKelas }));
    }
  }, [mapel, kelas, newPaket.XKodeMapel, newPaket.XKodeKelas, newTugas.XKodeMapel, newTugas.XKodeKelas]);

  useEffect(() => {
    if (selectedKode) {
      setImportNotice(null);
      apiFetch<CbtSoal[]>(`/api/soal?kodeSoal=${encodeURIComponent(selectedKode)}`)
        .then((rows) => {
          setSoalList(rows);
          if (rows.length === 0) setShowImportGuide(true);
        })
        .catch(() => setSoalList([]));
    }
  }, [selectedKode]);

  const parseLimitInput = (raw: string): number | null => {
    const t = String(raw || '').trim();
    if (!t) return null;
    const n = Number(t);
    if (!Number.isFinite(n) || n < 0) return null;
    return Math.floor(n);
  };

  const BOBOT_PRESETS: Array<[number, number]> = [
    [100, 0],
    [80, 20],
    [70, 30],
    [60, 40],
    [50, 50],
  ];

  const getNormalizedWeights = (pilRaw: unknown, esaiRaw: unknown): { pil: number; esai: number } => {
    const pilNum = Number(pilRaw);
    const esaiNum = Number(esaiRaw);
    const hasPil = Number.isFinite(pilNum);
    const hasEsai = Number.isFinite(esaiNum);
    if (!hasPil && !hasEsai) return { pil: 70, esai: 30 };
    if (hasPil && !hasEsai) {
      const p = Math.max(0, Math.min(100, Math.round(pilNum)));
      return { pil: p, esai: 100 - p };
    }
    if (!hasPil && hasEsai) {
      const e = Math.max(0, Math.min(100, Math.round(esaiNum)));
      return { pil: 100 - e, esai: e };
    }
    const sum = pilNum + esaiNum;
    if (sum === 100 && pilNum >= 0 && esaiNum >= 0) {
      return { pil: Math.round(pilNum), esai: Math.round(esaiNum) };
    }
    if (sum > 0 && pilNum >= 0 && esaiNum >= 0) {
      const p = Math.max(0, Math.min(100, Math.round((pilNum / sum) * 100)));
      return { pil: p, esai: 100 - p };
    }
    return { pil: 70, esai: 30 };
  };

  const openEditPaketLimits = (p: CbtPaketSoal) => {
    setPaketLimitsError('');
    const w = getNormalizedWeights(p.XPersenPil, p.XPersenEsai);
    setEditingPaketLimits({
      Urut: p.Urut,
      XKodeSoal: p.XKodeSoal,
      XPaketSoal: p.XPaketSoal || '',
      XStatusSoal: p.XStatusSoal === 'N' ? 'N' : 'Y',
      XBatasPilGanda: p.XBatasPilGanda != null ? String(p.XBatasPilGanda) : '',
      XBatasEsai: p.XBatasEsai != null ? String(p.XBatasEsai) : '',
      XTampilPilGanda: p.XTampilPilGanda != null ? String(p.XTampilPilGanda) : '',
      XTampilEsai: p.XTampilEsai != null ? String(p.XTampilEsai) : '',
      XPersenPil: String(w.pil),
      XPersenEsai: String(w.esai),
    });
  };

  const handleSavePaketLimits = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!editingPaketLimits) return;
    const pil = Number(editingPaketLimits.XPersenPil);
    const esai = Number(editingPaketLimits.XPersenEsai);
    if (!Number.isFinite(pil) || !Number.isFinite(esai) || pil < 0 || esai < 0 || Math.round(pil + esai) !== 100) {
      setPaketLimitsError('Total bobot penilaian PG dan Isian harus tepat 100%.');
      return;
    }
    setPaketLimitsError('');
    setSavingPaketLimits(true);
    try {
      await apiFetch(`/api/paketsoal/${editingPaketLimits.Urut}`, {
        method: 'PUT',
        body: JSON.stringify({
          XPaketSoal: editingPaketLimits.XPaketSoal,
          XStatusSoal: editingPaketLimits.XStatusSoal,
          XBatasPilGanda: parseLimitInput(editingPaketLimits.XBatasPilGanda),
          XBatasEsai: parseLimitInput(editingPaketLimits.XBatasEsai),
          XTampilPilGanda: parseLimitInput(editingPaketLimits.XTampilPilGanda),
          XTampilEsai: parseLimitInput(editingPaketLimits.XTampilEsai),
          XPersenPil: Math.round(pil),
          XPersenEsai: 100 - Math.round(pil),
        }),
      });
      setEditingPaketLimits(null);
      onRefresh();
    } catch (err: any) {
      setPaketLimitsError(err?.message || 'Gagal menyimpan pengaturan paket.');
    } finally {
      setSavingPaketLimits(false);
    }
  };

  const handleAddPaket = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newPaket.XKodeSoal.trim()) return;
    if (!activePaketTingkat) {
      setPaketKelasError('Belum ada tingkat kelas yang tersedia.');
      return;
    }
    if (validSelectedPaketKelas.length === 0) {
      setPaketKelasError(`Pilih minimal satu kelas pada tingkat ${activePaketTingkat}.`);
      setPaketKelasPickerOpen(true);
      return;
    }
    const pil = Number(newPaket.XPersenPil);
    const esai = Number(newPaket.XPersenEsai);
    if (!Number.isFinite(pil) || !Number.isFinite(esai) || pil < 0 || esai < 0 || Math.round(pil + esai) !== 100) {
      setPaketKelasError('Total bobot penilaian PG dan Isian harus tepat 100%.');
      return;
    }
    setPaketKelasError('');
    setPaketKelasPickerOpen(false);
    await apiFetch('/api/paketsoal', {
      method: 'POST',
      body: JSON.stringify({
        ...newPaket,
        XLevel: activePaketTingkat,
        XKodeKelas: validSelectedPaketKelas.join(', '),
        XPersenPil: Math.round(pil),
        XPersenEsai: 100 - Math.round(pil),
        XBatasPilGanda: parseLimitInput(newPaket.XBatasPilGanda),
        XBatasEsai: parseLimitInput(newPaket.XBatasEsai),
        XTampilPilGanda: parseLimitInput(newPaket.XTampilPilGanda),
        XTampilEsai: parseLimitInput(newPaket.XTampilEsai),
      }),
    });
    setNewPaket({
      ...newPaket,
      XKodeSoal: '',
      XPaketSoal: '',
      XPersenPil: 70,
      XPersenEsai: 30,
      XBatasPilGanda: '',
      XBatasEsai: '',
      XTampilPilGanda: '',
      XTampilEsai: '',
    });
    setSelectedPaketKelas([]);
    onRefresh();
  };

  const handleDeletePaket = async (urut: number) => {
    await apiFetch(`/api/paketsoal/${urut}`, { method: 'DELETE' });
    if (paketsoal.find((p) => p.Urut === urut)?.XKodeSoal === selectedKode) {
      setSelectedKode('');
      setSoalList([]);
    }
    onRefresh();
  };

  const handleSaveSoal = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!editingSoal || !selectedKode) return;
    setSoalFormError('');
    try {
      if (editingSoal.Urut) {
        await apiFetch(`/api/soal/${editingSoal.Urut}`, {
          method: 'PUT',
          body: JSON.stringify(editingSoal),
        });
      } else {
        const paket = paketsoal.find((p) => p.XKodeSoal === selectedKode);
        await apiFetch('/api/soal', {
          method: 'POST',
          body: JSON.stringify({
            ...editingSoal,
            XKodeSoal: selectedKode,
            XKodeMapel: paket?.XKodeMapel || '',
            XKodeKelas: paket?.XKodeKelas || kelas[0]?.XKodeKelas || '',
            XLevel: paket?.XLevel || kelas[0]?.XKodeLevel || 'Kelas X',
          }),
        });
      }
      setEditingSoal(null);
      const updated = await apiFetch<CbtSoal[]>(`/api/soal?kodeSoal=${encodeURIComponent(selectedKode)}`);
      setSoalList(updated);
      onRefresh();
    } catch (err: any) {
      setSoalFormError(err?.message || 'Gagal menyimpan butir soal.');
    }
  };

  const handleDeleteSoal = async (urut: number) => {
    await apiFetch(`/api/soal/${urut}`, { method: 'DELETE' });
    const updated = await apiFetch<CbtSoal[]>(`/api/soal?kodeSoal=${encodeURIComponent(selectedKode)}`);
    setSoalList(updated);
    onRefresh();
  };

  const handleDownloadSoalTemplate = () => {
    const sampleRows = [
      {
        'No Soal': 1,
        'Jenis Soal': 'PG',
        Pertanyaan: 'Ibukota Provinsi Jawa Timur adalah...',
        'Opsi A': 'Malang',
        'Opsi B': 'Surabaya',
        'Opsi C': 'Kediri',
        'Opsi D': 'Tulungagung',
        'Opsi E': 'Blitar',
        'Kunci Jawaban': 'B',
        'Pengacakan Soal': 'A',
        'Acak Opsi': 'Y',
        'Gambar Soal': '',
        'Gambar A': '',
        'Gambar B': '',
        'Gambar C': '',
        'Gambar D': '',
        'Gambar E': '',
        'Audio Soal': '',
        'Video Soal': '',
      },
      {
        'No Soal': 2,
        'Jenis Soal': 'ESAI',
        Pertanyaan: 'Jelaskan secara singkat manfaat menjaga kebersihan lingkungan sekolah!',
        'Opsi A': '',
        'Opsi B': '',
        'Opsi C': '',
        'Opsi D': '',
        'Opsi E': '',
        'Kunci Jawaban': '',
        'Pengacakan Soal': 'T',
        'Acak Opsi': 'T',
        'Gambar Soal': '',
        'Gambar A': '',
        'Gambar B': '',
        'Gambar C': '',
        'Gambar D': '',
        'Gambar E': '',
        'Audio Soal': '',
        'Video Soal': '',
      },
    ];

    const guideRows = [
      { Kolom: 'No Soal', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi angka urut (1, 2, 3...) atau kosongkan agar bernomor otomatis.', Contoh: '1' },
      { Kolom: 'Jenis Soal', Sifat: 'Wajib', 'Aturan Pengisian': 'Isi PG atau 1 untuk Pilihan Ganda; ESAI atau 2 untuk Soal Esai/Uraian.', Contoh: 'PG / ESAI' },
      { Kolom: 'Pertanyaan', Sifat: 'Wajib', 'Aturan Pengisian': 'Isi teks pertanyaan soal secara lengkap (baris kosong akan dilewati).', Contoh: 'Hasil dari 12 x 5 adalah...' },
      { Kolom: 'Opsi A - Opsi E', Sifat: 'Wajib untuk PG', 'Aturan Pengisian': 'Isi pilihan jawaban untuk soal PG. Opsi E boleh kosong jika memakai 4 opsi (A-D). Kosongkan semua untuk Esai.', Contoh: 'Surabaya' },
      { Kolom: 'Kunci Jawaban', Sifat: 'Wajib untuk PG', 'Aturan Pengisian': 'Isi huruf A/B/C/D/E atau angka 1/2/3/4/5 (A=1, B=2, C=3, D=4, E=5). Kosongkan untuk Esai.', Contoh: 'B atau 2' },
      { Kolom: 'Pengacakan Soal', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi A (Acak, default) atau T (Urutan Tetap).', Contoh: 'A' },
      { Kolom: 'Acak Opsi', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi Y (Acak opsi jawaban, default) atau T (Tidak acak).', Contoh: 'Y' },
      { Kolom: 'Gambar Soal / Gambar A - E', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi URL gambar atau upload gambar langsung di form Edit Soal agar tersimpan ke Google Drive aplikasi utama.', Contoh: '/api/media-library/drive/...' },
      { Kolom: 'Audio / Video Soal', Sifat: 'Opsional', 'Aturan Pengisian': 'Isi nama file media pendukung atau URL media jika soal memiliki lampiran.', Contoh: 'audio1.mp3' },
    ];

    const wb = XLSX.utils.book_new();
    const wsSoal = XLSX.utils.json_to_sheet(sampleRows);
    wsSoal['!cols'] = [
      { wch: 10 },
      { wch: 12 },
      { wch: 46 },
      { wch: 22 },
      { wch: 22 },
      { wch: 22 },
      { wch: 22 },
      { wch: 22 },
      { wch: 14 },
      { wch: 16 },
      { wch: 12 },
      { wch: 20 },
      { wch: 18 },
      { wch: 18 },
      { wch: 18 },
      { wch: 18 },
      { wch: 18 },
      { wch: 16 },
      { wch: 16 },
    ];
    const wsGuide = XLSX.utils.json_to_sheet(guideRows);
    wsGuide['!cols'] = [{ wch: 28 }, { wch: 16 }, { wch: 64 }, { wch: 28 }];
    XLSX.utils.book_append_sheet(wb, wsSoal, 'Template Soal');
    XLSX.utils.book_append_sheet(wb, wsGuide, 'Cara Pengisian');
    XLSX.writeFile(wb, `Template_Soal_${selectedKode || 'CBT'}.xlsx`);
  };

  const handleDownloadDokumenTemplate = async () => {
    const doc = new Document({
      sections: [
        {
          properties: {},
          children: [
            new Paragraph({
              text: `TEMPLATE DOKUMEN SOAL - PAKET ${selectedKode || 'CBT'}`,
              heading: HeadingLevel.HEADING_1,
            }),
            new Paragraph({
              children: [
                new TextRun({
                  text: 'Cara Pengisian: Awali tiap soal dengan nomor (1., 2., ...), opsi A. sampai E. untuk Pilihan Ganda, dan baris Kunci: A/B/C/D/E. Gunakan [ESAI] untuk soal uraian. Pisahkan antar soal dengan satu baris kosong.',
                  italics: true,
                }),
              ],
            }),
            new Paragraph({ text: '' }),
            new Paragraph({ text: '1. [PG] Ibukota Provinsi Jawa Timur adalah...' }),
            new Paragraph({ text: 'A. Malang' }),
            new Paragraph({ text: 'B. Surabaya' }),
            new Paragraph({ text: 'C. Kediri' }),
            new Paragraph({ text: 'D. Tulungagung' }),
            new Paragraph({ text: 'E. Blitar' }),
            new Paragraph({ text: 'Kunci: B' }),
            new Paragraph({ text: 'Acak Soal: A' }),
            new Paragraph({ text: 'Acak Opsi: Y' }),
            new Paragraph({ text: '' }),
            new Paragraph({ text: '2. [PG] Hasil dari 12 x 5 adalah...' }),
            new Paragraph({ text: 'A. 50' }),
            new Paragraph({ text: 'B. 55' }),
            new Paragraph({ text: 'C. 60' }),
            new Paragraph({ text: 'D. 65' }),
            new Paragraph({ text: 'Kunci: C' }),
            new Paragraph({ text: '' }),
            new Paragraph({
              text: '3. [ESAI] Jelaskan secara singkat manfaat menjaga kebersihan lingkungan sekolah!',
            }),
            new Paragraph({ text: 'Acak Soal: T' }),
          ],
        },
      ],
    });
    const blob = await Packer.toBlob(doc);
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Template_Soal_${selectedKode || 'CBT'}.docx`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  };

  const handleImportSoalExcel = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file || !selectedKode) return;

    setImportingSoal(true);
    setImportNotice(null);
    try {
      const paket = paketsoal.find((p) => p.XKodeSoal === selectedKode);
      const parsed = await parseExcelSoalFile(file, {
        kodeMapel: paket?.XKodeMapel || '',
        kodeKelas: paket?.XKodeKelas || kelas[0]?.XKodeKelas || '',
        level: paket?.XLevel || kelas[0]?.XKodeLevel || 'Kelas X',
      });

      if (parsed.error) {
        setImportNotice({ tone: 'warning', text: parsed.error });
        return;
      }

      if (parsed.items.length === 0) {
        setImportNotice({
          tone: 'warning',
          text: `Tidak ditemukan baris soal yang valid pada file "${file.name}".`,
        });
        return;
      }

      const result = await apiFetch<{ insertedCount: number; skippedByLimit?: number }>('/api/soal/import', {
        method: 'POST',
        body: JSON.stringify({ XKodeSoal: selectedKode, items: parsed.items }),
      });

      const archive = await archiveImportFileToMainDrive(file, selectedKode);

      const updated = await apiFetch<CbtSoal[]>(`/api/soal?kodeSoal=${encodeURIComponent(selectedKode)}`);
      setSoalList(updated);
      onRefresh();
      const driveNote = archive.ok
        ? ' File sumber berhasil diarsipkan ke Google Drive.'
        : ` (Arsip Drive dilewati: ${archive.error})`;
      const limitNote =
        result.skippedByLimit && result.skippedByLimit > 0
          ? ` ${result.skippedByLimit} soal dilewati karena melebihi batas soal terbuat paket.`
          : '';
      setImportNotice({
        tone: result.skippedByLimit && result.skippedByLimit > 0 ? 'warning' : 'success',
        text: `Berhasil mengimpor ${result.insertedCount} butir soal dari Excel ke paket ${selectedKode}${
          parsed.skipped > 0 ? ` (${parsed.skipped} baris kosong/tanpa pertanyaan dilewati)` : ''
        }.${limitNote}${driveNote}`,
      });
    } catch (err: any) {
      setImportNotice({
        tone: 'warning',
        text: err?.message || 'Gagal membaca file Excel. Pastikan format file .xlsx, .xls, atau .csv valid.',
      });
    } finally {
      setImportingSoal(false);
    }
  };

  const handleImportSoalDokumen = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file || !selectedKode) return;

    setImportingDoc(true);
    setImportNotice(null);
    try {
      const paket = paketsoal.find((p) => p.XKodeSoal === selectedKode);
      const parsed = await parseDocumentSoalFile(file, {
        kodeMapel: paket?.XKodeMapel || '',
        kodeKelas: paket?.XKodeKelas || kelas[0]?.XKodeKelas || '',
        level: paket?.XLevel || kelas[0]?.XKodeLevel || 'Kelas X',
      });

      if (parsed.error) {
        setImportNotice({ tone: 'warning', text: parsed.error });
        return;
      }

      if (parsed.items.length === 0) {
        setImportNotice({
          tone: 'warning',
          text: `Tidak ditemukan butir soal bernomor (misal "1. ...") atau tabel soal pada dokumen "${file.name}". Lihat panel Cara Pengisian untuk contoh formatnya.`,
        });
        setShowImportGuide(true);
        setGuideTab('dokumen');
        return;
      }

      const result = await apiFetch<{ insertedCount: number; skippedByLimit?: number }>('/api/soal/import', {
        method: 'POST',
        body: JSON.stringify({ XKodeSoal: selectedKode, items: parsed.items }),
      });

      const archive = await archiveImportFileToMainDrive(file, selectedKode);

      const updated = await apiFetch<CbtSoal[]>(`/api/soal?kodeSoal=${encodeURIComponent(selectedKode)}`);
      setSoalList(updated);
      onRefresh();
      const driveNote = archive.ok
        ? ' File sumber berhasil diarsipkan ke Google Drive.'
        : ` (Arsip Drive dilewati: ${archive.error})`;
      const limitNote =
        result.skippedByLimit && result.skippedByLimit > 0
          ? ` ${result.skippedByLimit} soal dilewati karena melebihi batas soal terbuat paket.`
          : '';
      setImportNotice({
        tone: result.skippedByLimit && result.skippedByLimit > 0 ? 'warning' : 'success',
        text: `Berhasil mengimpor ${result.insertedCount} butir soal dari dokumen "${file.name}" ke paket ${selectedKode}.${limitNote}${driveNote}`,
      });
    } catch (err: any) {
      setImportNotice({
        tone: 'warning',
        text: err?.message || 'Gagal membaca file dokumen. Pastikan file berformat .docx, .doc (Word HTML), .rtf, atau .txt yang valid.',
      });
    } finally {
      setImportingDoc(false);
    }
  };

  const renderDeleteModal = () => (
    <ConfirmDeleteModal
      open={Boolean(deleteConfirm)}
      title={deleteConfirm?.title}
      itemName={deleteConfirm?.itemName}
      message={deleteConfirm?.message}
      warningText={deleteConfirm?.warningText}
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
  );

  // MEDIA PERMAINAN (URL + Multi-Kelas + Riwayat Bermain)
  if (tab === 'upl_filesoal') {
    const isAllToken = (val?: string): boolean => {
      const up = String(val || '').trim().toUpperCase();
      return !up || up === 'ALL' || up === 'SEMUA' || up === '*';
    };

    const parseGameKelasList = (raw?: string): string[] => {
      const s = String(raw || '').trim();
      if (!s) return [];
      const seen = new Set<string>();
      const out: string[] = [];
      for (const part of s.split(/[,;]+/)) {
        const clean = part.trim();
        if (!clean || isAllToken(clean)) continue;
        const key = clean.toUpperCase();
        if (!seen.has(key)) {
          seen.add(key);
          out.push(clean);
        }
      }
      return out;
    };

    const selectableKelas = kelas.filter(
      (k) => !isAllToken(k.XKodeKelas) && !isAllToken(k.XNamaKelas)
    );

    const gameTingkatList = Array.from(
      new Set(
        selectableKelas
          .map((k) => getClassTingkat(k))
          .filter((lvl) => !isAllToken(lvl))
      )
    ).sort((a, b) => a.localeCompare(b, 'id', { numeric: true }));

    const gameKelasOptions = newGame.XLevel
      ? selectableKelas.filter((k) => getClassTingkat(k) === newGame.XLevel)
      : [];

    const selectedGameKelasList = parseGameKelasList(newGame.XKodeKelas).filter((code) =>
      gameKelasOptions.some((k) => k.XKodeKelas === code)
    );

    const toggleGameKelasSelection = (kodeKelas: string) => {
      setNewGame((prev) => {
        const current = parseGameKelasList(prev.XKodeKelas);
        const exists = current.some((c) => c.toUpperCase() === kodeKelas.toUpperCase());
        const next = exists
          ? current.filter((c) => c.toUpperCase() !== kodeKelas.toUpperCase())
          : [...current, kodeKelas];
        return { ...prev, XKodeKelas: next.join(', ') };
      });
      if (fileFormError) setFileFormError('');
    };

    const getKelasLabelByKode = (kode?: string): string => {
      const clean = String(kode || '').trim();
      if (!clean) return '';
      const found = kelas.find((k) => k.XKodeKelas.toUpperCase() === clean.toUpperCase());
      return found ? (found.XNamaKelas || found.XKodeKelas) : clean;
    };

    const getKelasLabelsForRaw = (raw?: string): string[] =>
      parseGameKelasList(raw).map((code) => getKelasLabelByKode(code));

    const parseSafeHttpUrl = (raw?: string): URL | null => {
      const value = String(raw || '').trim();
      if (!value) return null;
      try {
        const parsed = new URL(value);
        if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') return null;
        return parsed;
      } catch {
        return null;
      }
    };

    const getGameDomain = (raw?: string): string => {
      const parsed = parseSafeHttpUrl(raw);
      if (!parsed) return 'Tautan non-URL';
      return parsed.hostname.replace(/^www./i, '');
    };

    const getGamePlatformLabel = (raw?: string): string => {
      const domain = getGameDomain(raw).toLowerCase();
      if (domain.includes('wordwall')) return 'Wordwall';
      if (domain.includes('kahoot')) return 'Kahoot';
      if (domain.includes('quizizz')) return 'Quizizz';
      if (domain.includes('educaplay')) return 'Educaplay';
      if (domain.includes('learningapps')) return 'LearningApps';
      if (domain.includes('scratch')) return 'Scratch';
      if (domain.includes('genial.ly') || domain.includes('genially')) return 'Genially';
      if (domain.includes('padlet')) return 'Padlet';
      if (domain.includes('blooket')) return 'Blooket';
      if (domain.includes('gimkit')) return 'Gimkit';
      if (domain.includes('baamboozle')) return 'Baamboozle';
      if (domain.includes('liveworksheets')) return 'Liveworksheets';
      if (domain.includes('phet')) return 'PhET';
      if (domain.includes('geogebra')) return 'GeoGebra';
      if (domain.includes('desmos')) return 'Desmos';
      if (domain.includes('canva')) return 'Canva';
      if (domain.includes('youtube') || domain.includes('youtu.be')) return 'YouTube';
      if (domain.includes('google')) return 'Google';
      return parseSafeHttpUrl(raw) ? 'Web Game' : 'Arsip Lama';
    };

    const getPlatformBadgeClass = (label: string): string => {
      switch (label) {
        case 'Wordwall':
          return 'bg-sky-50 text-sky-700 border-sky-200';
        case 'Kahoot':
          return 'bg-purple-50 text-purple-700 border-purple-200';
        case 'Quizizz':
          return 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200';
        case 'Educaplay':
        case 'LearningApps':
          return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        case 'Scratch':
        case 'Baamboozle':
          return 'bg-amber-50 text-amber-700 border-amber-200';
        case 'Arsip Lama':
          return 'bg-slate-100 text-slate-600 border-slate-200';
        default:
          return 'bg-indigo-50 text-indigo-700 border-indigo-200';
      }
    };

    const getGameDisplayTitle = (item: CbtUploadFile): string => {
      const explicit = String(item.XJudul || '').trim();
      if (explicit) return explicit;
      const parsed = parseSafeHttpUrl(item.XNamaFile);
      if (parsed) {
        const lastSegment = parsed.pathname.split('/').filter(Boolean).pop();
        if (lastSegment) {
          try {
            const decoded = decodeURIComponent(lastSegment).replace(/[-_]+/g, ' ').trim();
            if (decoded.length >= 2 && decoded.length <= 60) return decoded;
          } catch {
            // fallback to hostname
          }
        }
        return parsed.hostname.replace(/^www./i, '');
      }
      return String(item.XNamaFile || 'Media Permainan').trim();
    };

    const formatShortDate = (raw?: string): string => formatDateMMDDYYYY(raw, '-');

    const formatDateTime = (raw?: string): string => formatDateTimeMMDDYYYY(raw, '-');

    const flashFileNotice = (tone: 'success' | 'error', text: string) => {
      setFileNotice({ tone, text });
      window.setTimeout(() => {
        setFileNotice((prev) => (prev?.text === text ? null : prev));
      }, 4000);
    };

    const scrollToGameForm = () => {
      window.requestAnimationFrame(() => {
        gameFormRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        fileNameInputRef.current?.focus();
      });
    };

    const refreshGameHistory = async () => {
      setGameHistoryLoading(true);
      try {
        const rows = await apiFetch<CbtGamePlayHistory[]>('/api/files/history');
        setGameHistory(Array.isArray(rows) ? rows : []);
      } catch {
        flashFileNotice('error', 'Gagal memuat riwayat bermain.');
      } finally {
        setGameHistoryLoading(false);
      }
    };

    const scrollToGameHistory = () => {
      void refreshGameHistory();
      window.requestAnimationFrame(() => {
        gameHistoryRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    };

    const totalGames = files.length;
    const validUrlCount = files.filter((f) => Boolean(parseSafeHttpUrl(f.XNamaFile))).length;
    const uniquePlatforms = new Set(
      files.map((f) => getGamePlatformLabel(f.XNamaFile)).filter((label) => label !== 'Arsip Lama')
    ).size;
    const uniquePlayersCount = new Set(
      gameHistory
        .map((h) => (h.nomerUjian || h.namaSiswa || '').trim().toLowerCase())
        .filter(Boolean)
    ).size;

    const playCountByGame = new Map<number, number>();
    for (const h of gameHistory) {
      const fid = Number(h.fileUrut || 0);
      if (fid > 0) {
        playCountByGame.set(fid, (playCountByGame.get(fid) || 0) + 1);
      }
    }

    const studentClassFilterCode = String(studentPlayer?.kodeKelas || studentDefaultClass || '').trim().toUpperCase();
    const studentClassFilterName = String(studentPlayer?.namaKelas || studentDefaultClass || '').trim().toUpperCase();
    const searchQuery = fileSearch.trim().toLowerCase();

    const filteredGames = files.filter((f) => {
      if (isStudentView) {
        const gameKelas = parseGameKelasList(f.XKodeKelas);
        if (gameKelas.length > 0 && (studentClassFilterCode || studentClassFilterName)) {
          const matchClass = gameKelas.some(
            (c) =>
              c.toUpperCase() === studentClassFilterCode ||
              c.toUpperCase() === studentClassFilterName ||
              getKelasLabelByKode(c).toUpperCase() === studentClassFilterCode ||
              getKelasLabelByKode(c).toUpperCase() === studentClassFilterName
          );
          if (!matchClass) return false;
        }
      }
      if (!searchQuery) return true;
      const title = getGameDisplayTitle(f).toLowerCase();
      const url = String(f.XNamaFile || '').toLowerCase();
      const platform = getGamePlatformLabel(f.XNamaFile).toLowerCase();
      const domain = getGameDomain(f.XNamaFile).toLowerCase();
      const lvl = String(f.XLevel || '').toLowerCase();
      const klsJoined = getKelasLabelsForRaw(f.XKodeKelas).join(' ').toLowerCase();
      return (
        title.includes(searchQuery) ||
        url.includes(searchQuery) ||
        platform.includes(searchQuery) ||
        domain.includes(searchQuery) ||
        lvl.includes(searchQuery) ||
        klsJoined.includes(searchQuery)
      );
    });

    const histQuery = gameHistorySearch.trim().toLowerCase();
    const histGameUrut = Number(gameHistoryGameFilter || 0);
    const filteredHistory = gameHistory.filter((h) => {
      if (histGameUrut > 0 && Number(h.fileUrut) !== histGameUrut) return false;
      if (!histQuery) return true;
      return [
        h.namaSiswa,
        h.nomerUjian,
        h.nik,
        h.judul,
        h.url,
        h.level,
        h.kodeKelas,
        h.namaKelas,
      ]
        .filter(Boolean)
        .join(' ')
        .toLowerCase()
        .includes(histQuery);
    });

    const isFormVisible = showFileForm || (files.length === 0 && editingFileUrut === null);
    const livePreviewUrl = parseSafeHttpUrl(newGame.XNamaFile);
    const livePlatform = livePreviewUrl ? getGamePlatformLabel(livePreviewUrl.toString()) : null;

    const openAddForm = () => {
      setEditingFileUrut(null);
      setFileFormError('');
      setNewGame({
        XJudul: '',
        XNamaFile: '',
        XLevel: '',
        XKodeKelas: '',
      });
      setShowFileForm(true);
      scrollToGameForm();
    };

    const openEditForm = (item: CbtUploadFile) => {
      const parsedCodes = parseGameKelasList(item.XKodeKelas);
      const firstMatchedKelas = parsedCodes.length > 0
        ? selectableKelas.find((k) => k.XKodeKelas.toUpperCase() === parsedCodes[0].toUpperCase())
        : undefined;
      const inferredLevel =
        (item.XLevel && !isAllToken(item.XLevel) ? item.XLevel : '') ||
        (firstMatchedKelas ? getClassTingkat(firstMatchedKelas) : '');

      setEditingFileUrut(item.Urut);
      setFileFormError('');
      setNewGame({
        XJudul: String(item.XJudul || ''),
        XNamaFile: String(item.XNamaFile || ''),
        XLevel: inferredLevel,
        XKodeKelas: parsedCodes.join(', '),
      });
      setShowFileForm(true);
      window.requestAnimationFrame(() => {
        gameFormRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        fileNameInputRef.current?.focus();
        fileNameInputRef.current?.select();
      });
    };

    const closeFileForm = () => {
      setShowFileForm(false);
      setEditingFileUrut(null);
      setFileFormError('');
      setNewGame({
        XJudul: '',
        XNamaFile: '',
        XLevel: '',
        XKodeKelas: '',
      });
    };

    const studentClassLockedCode = String(studentPlayer?.kodeKelas || studentDefaultClass || '').trim();
    const openPlayPrompt = (item: CbtUploadFile | null, mode: 'embed' | 'open_tab', allowPickGame = false) => {
      const fallbackGame = item || files.find((f) => Boolean(parseSafeHttpUrl(f.XNamaFile))) || null;
      setPlayerForm({
        selectedFileUrut: fallbackGame ? fallbackGame.Urut : 0,
        selectedKelas: studentClassLockedCode || '',
        selectedSiswaKey: studentPlayer ? `${studentPlayer.nomerUjian}|${studentPlayer.nik}` : '',
        namaSiswa: studentPlayer ? studentPlayer.namaSiswa : '',
        nomerUjian: studentPlayer ? studentPlayer.nomerUjian : '',
        nik: studentPlayer ? studentPlayer.nik : '',
        error: '',
        saving: false,
      });
      setPlayPrompt({ item: fallbackGame, mode, allowPickGame });
    };

    const activePromptGame: CbtUploadFile | null = playPrompt
      ? playPrompt.allowPickGame
        ? files.find((f) => f.Urut === playerForm.selectedFileUrut) || playPrompt.item
        : playPrompt.item
      : null;

    const activePromptUrl = activePromptGame ? parseSafeHttpUrl(activePromptGame.XNamaFile) : null;
    const promptKelasList = parseGameKelasList(activePromptGame?.XKodeKelas);
    const promptKelasDisplayLabels = promptKelasList.map((c) => getKelasLabelByKode(c));
    const promptClassOptions: { kode: string; label: string }[] = (() => {
      const out: { kode: string; label: string }[] = [];
      const seen = new Set<string>();
      const pushOpt = (kode: string, label: string) => {
        const clean = String(kode || '').trim();
        if (!clean || isAllToken(clean)) return;
        const key = clean.toUpperCase();
        if (seen.has(key)) return;
        seen.add(key);
        out.push({ kode: clean, label: String(label || clean).trim() || clean });
      };
      if (promptKelasList.length > 0) {
        promptKelasList.forEach((kode) => {
          const matched = kelas.find(
            (k) =>
              String(k.XKodeKelas || '').trim().toUpperCase() === kode.toUpperCase() ||
              String(k.XNamaKelas || '').trim().toUpperCase() === kode.toUpperCase()
          );
          pushOpt(matched ? matched.XKodeKelas : kode, getKelasLabelByKode(kode));
        });
        return out;
      }
      const gLevel = String(activePromptGame?.XLevel || '').trim().toUpperCase();
      const source =
        gLevel && !isAllToken(gLevel)
          ? kelas.filter((k) => getClassTingkat(k).toUpperCase() === gLevel)
          : kelas;
      source.forEach((k) => {
        pushOpt(k.XKodeKelas, k.XNamaKelas || k.XKodeKelas);
      });
      return out;
    })();
    const selectedPromptClassMeta =
      promptClassOptions.find(
        (c) => c.kode.toUpperCase() === String(playerForm.selectedKelas || '').trim().toUpperCase()
      ) || null;

    // Strictly match students to the chosen class first, or level/all if no class exists
    const promptSiswaList = (
      promptClassOptions.length > 0 && !selectedPromptClassMeta
        ? []
        : cbtSiswaList.filter((s) => {
            if (selectedPromptClassMeta) {
              const ck = selectedPromptClassMeta.kode.toUpperCase();
              const cl = selectedPromptClassMeta.label.toUpperCase();
              const sKode = String(s.XKodeKelas || '').trim().toUpperCase();
              const sLabel = getKelasLabelByKode(s.XKodeKelas).toUpperCase();
              return sKode === ck || sKode === cl || sLabel === ck || sLabel === cl;
            }
            if (activePromptGame?.XLevel && !isAllToken(activePromptGame.XLevel)) {
              return String(s.XKodeLevel || '').trim().toUpperCase() === activePromptGame.XLevel.trim().toUpperCase();
            }
            return true;
          })
    ).sort((a, b) => a.XNamaSiswa.localeCompare(b.XNamaSiswa, 'id'));

    const recordGamePlayer = async (
      targetGame: CbtUploadFile,
      mode: 'embed' | 'open_tab'
    ): Promise<CbtGamePlayHistory | null> => {
      if (promptClassOptions.length > 0 && !selectedPromptClassMeta) {
        setPlayerForm((prev) => ({
          ...prev,
          error: 'Pilih kelas terlebih dahulu.',
        }));
        return null;
      }
      const trimmedName = playerForm.namaSiswa.trim();
      if (!trimmedName) {
        setPlayerForm((prev) => ({
          ...prev,
          error: 'Pilih atau ketik nama siswa yang bermain terlebih dahulu.',
        }));
        return null;
      }
      const safeUrl = parseSafeHttpUrl(targetGame.XNamaFile);
      if (!safeUrl) {
        setPlayerForm((prev) => ({
          ...prev,
          error: 'URL permainan tidak valid.',
        }));
        return null;
      }

      setPlayerForm((prev) => ({ ...prev, saving: true, error: '' }));
      try {
        const pickedSiswa = promptSiswaList.find(
          (s) => `${s.XNomerUjian}|${s.Urut}` === playerForm.selectedSiswaKey
        );
        const fallbackKode = selectedPromptClassMeta?.kode || parseGameKelasList(targetGame.XKodeKelas)[0] || '';
        const resolvedKodeKelas = pickedSiswa?.XKodeKelas || fallbackKode;
        const resolvedNamaKelas =
          selectedPromptClassMeta?.label ||
          (resolvedKodeKelas ? getKelasLabelByKode(resolvedKodeKelas) : '');

        const created = await apiFetch<CbtGamePlayHistory>('/api/files/history', {
          method: 'POST',
          body: JSON.stringify({
            fileUrut: targetGame.Urut,
            judul: getGameDisplayTitle(targetGame),
            url: safeUrl.toString(),
            level: targetGame.XLevel || pickedSiswa?.XKodeLevel || '',
            kodeKelas: resolvedKodeKelas,
            namaKelas: resolvedNamaKelas,
            namaSiswa: trimmedName,
            nomerUjian: playerForm.nomerUjian.trim(),
            nik: playerForm.nik.trim(),
            mode,
          }),
        });
        setGameHistory((prev) => [created, ...prev]);
        flashFileNotice('success', `"${trimmedName}" tercatat bermain di "${getGameDisplayTitle(targetGame)}".`);
        return created;
      } catch (err) {
        setPlayerForm((prev) => ({
          ...prev,
          saving: false,
          error: err instanceof Error ? err.message : 'Gagal mencatat pemain.',
        }));
        return null;
      }
    };

    const handleConfirmEmbedPlay = async (e: React.FormEvent) => {
      e.preventDefault();
      if (!activePromptGame) {
        setPlayerForm((prev) => ({ ...prev, error: 'Pilih URL permainan terlebih dahulu.' }));
        return;
      }
      const created = await recordGamePlayer(activePromptGame, 'embed');
      if (!created) return;
      setActivePlayerName(created.namaSiswa);
      setActivePlayerKelas(created.namaKelas || created.level || '');
      setPlayPrompt(null);
      setPlayingGame(activePromptGame);
    };

    const handleOpenTabRecordClick = (e: React.MouseEvent<HTMLAnchorElement>) => {
      if (!activePromptGame || !activePromptUrl) {
        e.preventDefault();
        setPlayerForm((prev) => ({ ...prev, error: 'Pilih URL permainan terlebih dahulu.' }));
        return;
      }
      if (promptClassOptions.length > 0 && !selectedPromptClassMeta) {
        e.preventDefault();
        setPlayerForm((prev) => ({ ...prev, error: 'Pilih kelas terlebih dahulu.' }));
        return;
      }
      if (!playerForm.namaSiswa.trim()) {
        e.preventDefault();
        setPlayerForm((prev) => ({
          ...prev,
          error: 'Pilih atau ketik nama siswa yang bermain terlebih dahulu.',
        }));
        return;
      }
      void recordGamePlayer(activePromptGame, 'open_tab').then((created) => {
        if (created) setPlayPrompt(null);
      });
    };

    const handleCopyUrl = async (item: CbtUploadFile) => {
      const value = String(item.XNamaFile || '').trim();
      if (!value) return;
      try {
        await navigator.clipboard.writeText(value);
        setCopiedFileUrut(item.Urut);
        window.setTimeout(() => {
          setCopiedFileUrut((prev) => (prev === item.Urut ? null : prev));
        }, 1800);
        flashFileNotice('success', 'URL permainan berhasil disalin.');
      } catch {
        flashFileNotice('error', 'Gagal menyalin URL ke clipboard.');
      }
    };

    const handleSubmitGame = async (e: React.FormEvent) => {
      e.preventDefault();
      setFileFormError('');
      const rawUrl = newGame.XNamaFile.trim();
      const parsed = parseSafeHttpUrl(rawUrl);
      if (!rawUrl) {
        setFileFormError('Masukkan URL permainan terlebih dahulu.');
        return;
      }
      if (!parsed) {
        setFileFormError('URL tidak valid. Pastikan diawali http:// atau https://.');
        return;
      }
      if (gameTingkatList.length > 0 && !newGame.XLevel) {
        setFileFormError('Pilih tingkat kelas terlebih dahulu.');
        return;
      }
      if (gameKelasOptions.length > 0 && selectedGameKelasList.length === 0) {
        setFileFormError('Pilih minimal satu kelas terlebih dahulu.');
        return;
      }

      const payload = {
        XNamaFile: parsed.toString(),
        XJudul: newGame.XJudul.trim(),
        XFolder: 'game',
        XLevel: newGame.XLevel.trim(),
        XKodeKelas: selectedGameKelasList.join(', '),
      };

      setFileSaving(true);
      try {
        if (editingFileUrut !== null) {
          await apiFetch(`/api/files/${editingFileUrut}`, {
            method: 'PUT',
            body: JSON.stringify(payload),
          });
          flashFileNotice('success', 'URL permainan berhasil diperbarui.');
        } else {
          await apiFetch('/api/files', {
            method: 'POST',
            body: JSON.stringify(payload),
          });
          flashFileNotice('success', 'URL permainan berhasil ditambahkan.');
        }
        closeFileForm();
        onRefresh();
      } catch (err) {
        setFileFormError(
          err instanceof Error ? err.message : 'Gagal menyimpan URL permainan.'
        );
      } finally {
        setFileSaving(false);
      }
    };

    const activePlayUrl = playingGame ? parseSafeHttpUrl(playingGame.XNamaFile) : null;

    return (
      <div className="space-y-5">
        {/* Hero Header with primary function buttons directly below description */}
        <div className="relative overflow-hidden rounded-2xl border border-indigo-200/70 bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 p-5 sm:p-6 text-white shadow-sm">
          <div className="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full bg-white/10 blur-2xl" />
          <div className="pointer-events-none absolute -bottom-14 left-1/3 h-40 w-40 rounded-full bg-fuchsia-300/20 blur-2xl" />
          <div className="relative flex flex-col gap-4">
            <div className="flex items-start gap-3.5">
              <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25 backdrop-blur-sm">
                <Gamepad2 className="h-6 w-6 text-white" />
              </div>
              <div className="min-w-0">
                <h2 className="text-xl font-bold tracking-tight">Media Permainan</h2>
                <p className="mt-1 text-sm text-indigo-50/95">
                  Kelola tautan URL permainan edukasi per tingkat dan kelas serta catat otomatis setiap siswa yang bermain pada riwayat bermain.
                </p>
                <div className="mt-3 flex flex-wrap items-center gap-2 text-xs font-medium">
                  <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 ring-1 ring-white/20">
                    <Link2 className="h-3.5 w-3.5" />
                    {totalGames} Permainan Tersimpan
                  </span>
                  <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 ring-1 ring-white/20">
                    <Globe className="h-3.5 w-3.5" />
                    {uniquePlatforms} Platform Aktif
                  </span>
                  <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 ring-1 ring-white/20">
                    <Users className="h-3.5 w-3.5" />
                    {uniquePlayersCount} Pemain Unik
                  </span>
                  {validUrlCount !== totalGames && (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-amber-400/25 px-3 py-1 text-amber-50 ring-1 ring-amber-200/35">
                      <AlertCircle className="h-3.5 w-3.5" />
                      {totalGames - validUrlCount} arsip lama non-URL
                    </span>
                  )}
                </div>

                {/* Function Buttons directly below description */}
                <div className="mt-4 flex flex-wrap items-center gap-2">
                  {!isStudentView && (
                    <button
                      type="button"
                      onClick={openAddForm}
                      className="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2 text-xs font-bold text-indigo-700 shadow-sm transition hover:bg-indigo-50 cursor-pointer whitespace-nowrap"
                    >
                      <Plus className="h-4 w-4" />
                      <span>Tambah URL Permainan</span>
                    </button>
                  )}
                  <button
                    type="button"
                    disabled={!files.some((f) => Boolean(parseSafeHttpUrl(f.XNamaFile)))}
                    onClick={() => openPlayPrompt(null, 'embed', true)}
                    className="inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-600 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer whitespace-nowrap"
                  >
                    <UserCheck className="h-4 w-4" />
                    <span>Catat Pemain</span>
                  </button>
                  <button
                    type="button"
                    onClick={scrollToGameHistory}
                    className="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2 text-xs font-bold text-white ring-1 ring-white/30 backdrop-blur-sm transition hover:bg-white/25 cursor-pointer whitespace-nowrap"
                  >
                    <History className="h-4 w-4" />
                    <span>Riwayat Bermain ({gameHistory.length})</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        {/* Notice Banner */}
        {fileNotice && (
          <div
            className={`flex items-center gap-2 rounded-xl border px-4 py-2.5 text-xs font-semibold ${
              fileNotice.tone === 'success'
                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                : 'border-rose-200 bg-rose-50 text-rose-800'
            }`}
          >
            {fileNotice.tone === 'success' ? (
              <CheckCircle2 className="h-4 w-4 shrink-0" />
            ) : (
              <AlertCircle className="h-4 w-4 shrink-0" />
            )}
            <span>{fileNotice.text}</span>
          </div>
        )}

        {/* Add / Edit URL Permainan Form */}
        {!isStudentView && isFormVisible && (
          <form
            ref={gameFormRef}
            onSubmit={handleSubmitGame}
            className="rounded-2xl border border-indigo-200/80 bg-white p-5 shadow-sm space-y-4 scroll-mt-4"
          >
            <div className="flex items-start justify-between gap-3">
              <div>
                <h3 className="text-base font-bold text-slate-800">
                  {editingFileUrut !== null ? 'Edit URL Permainan' : 'Tambah URL Permainan'}
                </h3>
                <p className="mt-0.5 text-xs text-slate-500">
                  Isi tautan URL permainan, pilih tingkat kelas, lalu centang satu atau lebih kelas tujuan (tanpa opsi Semua).
                </p>
              </div>
              {files.length > 0 && (
                <button
                  type="button"
                  onClick={closeFileForm}
                  className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 cursor-pointer"
                  title="Tutup formulir"
                >
                  <X className="h-4 w-4" />
                </button>
              )}
            </div>

            {fileFormError && (
              <div className="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                <AlertCircle className="h-4 w-4 shrink-0" />
                <span>{fileFormError}</span>
              </div>
            )}

            <div className="grid grid-cols-1 gap-4 md:grid-cols-12">
              <div className="md:col-span-7 space-y-1.5">
                <label className="block text-xs font-semibold text-slate-700">
                  URL Permainan <span className="text-rose-500">*</span>
                </label>
                <div className="relative">
                  <Link2 className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                  <input
                    ref={fileNameInputRef}
                    type="url"
                    required
                    value={newGame.XNamaFile}
                    onChange={(e) => {
                      setNewGame({ ...newGame, XNamaFile: e.target.value });
                      if (fileFormError) setFileFormError('');
                    }}
                    placeholder="https://wordwall.net/resource/..."
                    className="w-full rounded-xl border border-slate-300 bg-white pl-9 pr-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                  />
                </div>
                {livePreviewUrl && livePlatform && (
                  <div className="flex flex-wrap items-center gap-2 pt-0.5 text-[11px] text-slate-600">
                    <span className={`inline-flex items-center rounded-md border px-2 py-0.5 font-semibold ${getPlatformBadgeClass(livePlatform)}`}>
                      {livePlatform}
                    </span>
                    <span className="inline-flex items-center gap-1 text-slate-500">
                      <Globe className="h-3 w-3" />
                      {livePreviewUrl.hostname.replace(/^www./i, '')}
                    </span>
                  </div>
                )}
              </div>

              <div className="md:col-span-5 space-y-1.5">
                <label className="block text-xs font-semibold text-slate-700">
                  Nama Permainan <span className="font-normal text-slate-400">(Opsional)</span>
                </label>
                <input
                  type="text"
                  value={newGame.XJudul}
                  onChange={(e) => setNewGame({ ...newGame, XJudul: e.target.value })}
                  placeholder="Contoh: Kuis Pecahan Kelas 5"
                  maxLength={120}
                  className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                />
              </div>

              {/* Pilihan Tingkat Kelas (Tanpa Semua) */}
              <div className="md:col-span-4 space-y-1.5">
                <label className="block text-xs font-semibold text-slate-700">
                  Tingkat Kelas <span className="text-rose-500">*</span>
                </label>
                <select
                  required={gameTingkatList.length > 0}
                  value={newGame.XLevel}
                  onChange={(e) => {
                    const nextLevel = e.target.value;
                    setNewGame((prev) => ({
                      ...prev,
                      XLevel: nextLevel,
                      XKodeKelas: '',
                    }));
                    if (fileFormError) setFileFormError('');
                  }}
                  className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                >
                  <option value="">-- Pilih Tingkat Kelas --</option>
                  {gameTingkatList.map((lvl) => (
                    <option key={lvl} value={lvl}>
                      {lvl}
                    </option>
                  ))}
                </select>
                {gameTingkatList.length === 0 && (
                  <p className="text-[11px] text-amber-600">
                    Data tingkat kelas belum tersedia. Tambahkan kelas terlebih dahulu di menu Data Kelas.
                  </p>
                )}
              </div>

              {/* Multi-Select Kelas Checkboxes (Tanpa Semua) */}
              <div className="md:col-span-8 space-y-1.5">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <label className="block text-xs font-semibold text-slate-700">
                    Kelas <span className="text-rose-500">*</span>{' '}
                    <span className="font-normal text-slate-400">(bisa pilih lebih dari satu)</span>
                  </label>
                  <div className="flex items-center gap-2 text-[11px]">
                    {selectedGameKelasList.length > 0 && (
                      <>
                        <span className="rounded-full bg-indigo-50 border border-indigo-200 px-2 py-0.5 font-semibold text-indigo-700">
                          {selectedGameKelasList.length} kelas dipilih
                        </span>
                        <button
                          type="button"
                          onClick={() => setNewGame((prev) => ({ ...prev, XKodeKelas: '' }))}
                          className="font-semibold text-rose-600 hover:underline cursor-pointer"
                        >
                          Kosongkan
                        </button>
                      </>
                    )}
                  </div>
                </div>

                {!newGame.XLevel ? (
                  <div className="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-400">
                    Pilih tingkat kelas terlebih dahulu untuk menampilkan daftar kelas.
                  </div>
                ) : gameKelasOptions.length === 0 ? (
                  <div className="rounded-xl border border-dashed border-amber-200 bg-amber-50/70 px-3.5 py-2.5 text-xs text-amber-700">
                    Tidak ada kelas yang terdaftar pada tingkat {newGame.XLevel}.
                  </div>
                ) : (
                  <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2 rounded-xl border border-slate-200 bg-slate-50/70 p-2.5">
                    {gameKelasOptions.map((k) => {
                      const checked = selectedGameKelasList.some(
                        (code) => code.toUpperCase() === k.XKodeKelas.toUpperCase()
                      );
                      return (
                        <label
                          key={k.XKodeKelas}
                          className={`flex items-center gap-2 rounded-lg border px-2.5 py-2 text-xs font-semibold transition cursor-pointer select-none ${
                            checked
                              ? 'border-indigo-400 bg-indigo-50 text-indigo-800 shadow-xs'
                              : 'border-slate-200 bg-white text-slate-700 hover:border-indigo-200 hover:bg-indigo-50/40'
                          }`}
                        >
                          <input
                            type="checkbox"
                            checked={checked}
                            onChange={() => toggleGameKelasSelection(k.XKodeKelas)}
                            className="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                          />
                          <span className="truncate">{k.XNamaKelas || k.XKodeKelas}</span>
                        </label>
                      );
                    })}
                  </div>
                )}
              </div>
            </div>

            <div className="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-3">
              {files.length > 0 && (
                <button
                  type="button"
                  onClick={closeFileForm}
                  disabled={fileSaving}
                  className="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-50 cursor-pointer"
                >
                  Batal
                </button>
              )}
              <button
                type="submit"
                disabled={fileSaving}
                className="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:opacity-60 cursor-pointer"
              >
                {fileSaving ? (
                  <Loader2 className="h-3.5 w-3.5 animate-spin" />
                ) : editingFileUrut !== null ? (
                  <RefreshCw className="h-3.5 w-3.5" />
                ) : (
                  <Plus className="h-3.5 w-3.5" />
                )}
                <span>{editingFileUrut !== null ? 'Simpan Perubahan' : 'Simpan URL'}</span>
              </button>
            </div>
          </form>
        )}

        {/* Search & View Toolbar */}
        {files.length > 0 && (
          <div className="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div className="relative flex-1 max-w-md">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
              <input
                type="text"
                value={fileSearch}
                onChange={(e) => setFileSearch(e.target.value)}
                placeholder="Cari permainan, URL, tingkat, atau kelas..."
                className="w-full rounded-xl border border-slate-200 bg-slate-50 pl-9 pr-8 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-indigo-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/15"
              />
              {fileSearch && (
                <button
                  type="button"
                  onClick={() => setFileSearch('')}
                  className="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-full p-0.5 text-slate-400 hover:bg-slate-200 hover:text-slate-600 cursor-pointer"
                  title="Hapus pencarian"
                >
                  <X className="h-3.5 w-3.5" />
                </button>
              )}
            </div>

            <div className="flex items-center justify-between gap-2 sm:justify-end">
              <span className="text-xs text-slate-500">
                Menampilkan <strong className="text-slate-700">{filteredGames.length}</strong> dari {totalGames}
              </span>
              <div className="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1">
                <button
                  type="button"
                  onClick={() => setFileViewMode('grid')}
                  className={`inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition cursor-pointer ${
                    fileViewMode === 'grid'
                      ? 'bg-white text-indigo-700 shadow-sm'
                      : 'text-slate-500 hover:text-slate-700'
                  }`}
                  title="Tampilan kartu"
                >
                  <LayoutGrid className="h-3.5 w-3.5" />
                  <span className="hidden sm:inline">Kartu</span>
                </button>
                <button
                  type="button"
                  onClick={() => setFileViewMode('table')}
                  className={`inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition cursor-pointer ${
                    fileViewMode === 'table'
                      ? 'bg-white text-indigo-700 shadow-sm'
                      : 'text-slate-500 hover:text-slate-700'
                  }`}
                  title="Tampilan tabel"
                >
                  <List className="h-3.5 w-3.5" />
                  <span className="hidden sm:inline">Tabel</span>
                </button>
              </div>
            </div>
          </div>
        )}

        {/* List / Grid Content */}
        {files.length === 0 ? null : filteredGames.length === 0 ? (
          <div className="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <Search className="mx-auto h-8 w-8 text-slate-300" />
            <p className="mt-2.5 text-sm font-semibold text-slate-700">
              Tidak ada permainan yang cocok dengan &ldquo;{fileSearch}&rdquo;
            </p>
            <button
              type="button"
              onClick={() => setFileSearch('')}
              className="mt-3 inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
            >
              Reset Pencarian
            </button>
          </div>
        ) : fileViewMode === 'grid' ? (
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            {filteredGames.map((item) => {
              const safeUrl = parseSafeHttpUrl(item.XNamaFile);
              const platform = getGamePlatformLabel(item.XNamaFile);
              const title = getGameDisplayTitle(item);
              const domain = getGameDomain(item.XNamaFile);
              const isCopied = copiedFileUrut === item.Urut;
              const kelasLabels = getKelasLabelsForRaw(item.XKodeKelas);
              const plays = playCountByGame.get(item.Urut) || 0;

              return (
                <div
                  key={item.Urut}
                  className="group flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-indigo-200 hover:shadow-md"
                >
                  <div className="space-y-3">
                    <div className="flex items-start justify-between gap-2.5">
                      <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-sm">
                        <Gamepad2 className="h-5 w-5" />
                      </div>
                      <div className="flex flex-wrap justify-end gap-1.5">
                        <span
                          className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${getPlatformBadgeClass(platform)}`}
                        >
                          {platform}
                        </span>
                        {plays > 0 && (
                          <span className="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                            <Users className="h-3 w-3" />
                            {plays}x main
                          </span>
                        )}
                      </div>
                    </div>

                    <div>
                      <h3 className="line-clamp-2 text-sm font-bold text-slate-800">{title}</h3>
                      {(item.XLevel || kelasLabels.length > 0) && (
                        <div className="mt-1.5 flex flex-wrap items-center gap-1.5">
                          {item.XLevel && (
                            <span className="inline-flex items-center rounded-md border border-violet-200 bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-700">
                              {item.XLevel}
                            </span>
                          )}
                          {kelasLabels.map((lbl) => (
                            <span
                              key={lbl}
                              className="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700"
                            >
                              {lbl}
                            </span>
                          ))}
                        </div>
                      )}
                      <div className="mt-2 flex items-center gap-1.5 text-xs text-slate-500">
                        <Globe className="h-3.5 w-3.5 shrink-0 text-slate-400" />
                        <span className="truncate font-medium">{domain}</span>
                      </div>
                      <p className="mt-1 truncate rounded-lg bg-slate-50 px-2.5 py-1.5 font-mono text-[11px] text-slate-600" title={item.XNamaFile}>
                        {item.XNamaFile}
                      </p>
                      <p className="mt-2 text-[11px] text-slate-400">
                        Ditambahkan: {formatShortDate(item.XCreated)}
                      </p>
                    </div>
                  </div>

                  {/* Card Footer Action Buttons */}
                  <div className="mt-4 flex flex-wrap items-center gap-1.5 border-t border-slate-100 pt-3">
                    {safeUrl ? (
                      <>
                        <button
                          type="button"
                          onClick={() => openPlayPrompt(item, 'embed')}
                          className="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-700 cursor-pointer whitespace-nowrap"
                          title="Catat siswa lalu mainkan dalam popup"
                        >
                          <Play className="h-3.5 w-3.5" />
                          <span>Mainkan</span>
                        </button>
                        <button
                          type="button"
                          onClick={() => openPlayPrompt(item, 'open_tab')}
                          className="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 transition hover:bg-slate-50 hover:text-indigo-700 cursor-pointer"
                          title="Catat siswa lalu buka di tab baru"
                        >
                          <ExternalLink className="h-3.5 w-3.5" />
                        </button>
                      </>
                    ) : (
                      <span className="flex-1 inline-flex items-center justify-center rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-500">
                        Arsip Lama (Edit ke URL)
                      </span>
                    )}

                    <button
                      type="button"
                      onClick={() => handleCopyUrl(item)}
                      className="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 transition hover:bg-slate-50 hover:text-indigo-700 cursor-pointer"
                      title="Salin URL"
                    >
                      {isCopied ? (
                        <Check className="h-3.5 w-3.5 text-emerald-600" />
                      ) : (
                        <Copy className="h-3.5 w-3.5" />
                      )}
                    </button>
                    {!isStudentView && (
                      <>
                        <button
                          type="button"
                          onClick={() => openEditForm(item)}
                          className="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 transition hover:bg-amber-50 hover:border-amber-200 hover:text-amber-700 cursor-pointer"
                          title="Edit URL permainan"
                        >
                          <Edit3 className="h-3.5 w-3.5" />
                        </button>
                        {isCurrentActorAdmin() ? (
                          <button
                            type="button"
                            onClick={() =>
                              setDeleteConfirm({
                                title: 'Hapus Media Permainan',
                                itemName: title,
                                message: 'Apakah Anda yakin ingin menghapus tautan permainan ini?',
                                warningText: 'Tautan yang sudah dihapus perlu ditambahkan kembali jika masih digunakan.',
                                onConfirm: async () => {
                                  await apiFetch(`/api/files/${item.Urut}`, { method: 'DELETE' });
                                  flashFileNotice('success', `Permainan "${title}" berhasil dihapus.`);
                                  onRefresh();
                                },
                              })
                            }
                            className="inline-flex items-center justify-center rounded-lg border border-rose-200/80 bg-white p-1.5 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700 cursor-pointer"
                            title="Hapus permainan"
                          >
                            <Trash2 className="h-3.5 w-3.5" />
                          </button>
                        ) : (
                          <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            title={ADMIN_DELETE_LOCK_TITLE}
                            className="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-slate-100 p-1.5 text-slate-400 cursor-not-allowed opacity-75"
                          >
                            <Lock className="h-3.5 w-3.5" />
                          </button>
                        )}
                      </>
                    )}
                  </div>
                </div>
              );
            })}
          </div>
        ) : (
          <div className="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
              <thead className="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                  <th className="px-4 py-3">Permainan</th>
                  <th className="px-4 py-3">Tingkat / Kelas</th>
                  <th className="px-4 py-3">URL Permainan</th>
                  <th className="px-4 py-3">Main</th>
                  <th className="px-4 py-3">Platform</th>
                  <th className="px-4 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {filteredGames.map((item) => {
                  const safeUrl = parseSafeHttpUrl(item.XNamaFile);
                  const platform = getGamePlatformLabel(item.XNamaFile);
                  const title = getGameDisplayTitle(item);
                  const isCopied = copiedFileUrut === item.Urut;
                  const kelasLabels = getKelasLabelsForRaw(item.XKodeKelas);
                  const plays = playCountByGame.get(item.Urut) || 0;

                  return (
                    <tr key={item.Urut} className="hover:bg-slate-50/70">
                      <td className="px-4 py-3">
                        <div className="flex items-center gap-2.5">
                          <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                            <Gamepad2 className="h-4 w-4" />
                          </div>
                          <div>
                            <div className="font-semibold text-slate-800">{title}</div>
                            <div className="text-[11px] text-slate-400">{formatShortDate(item.XCreated)}</div>
                          </div>
                        </div>
                      </td>
                      <td className="px-4 py-3">
                        {item.XLevel || kelasLabels.length > 0 ? (
                          <div className="flex flex-wrap gap-1">
                            {item.XLevel && (
                              <span className="inline-flex rounded-md border border-violet-200 bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-700">
                                {item.XLevel}
                              </span>
                            )}
                            {kelasLabels.map((lbl) => (
                              <span
                                key={lbl}
                                className="inline-flex rounded-md border border-sky-200 bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700"
                              >
                                {lbl}
                              </span>
                            ))}
                          </div>
                        ) : (
                          <span className="text-xs text-slate-400">-</span>
                        )}
                      </td>
                      <td className="px-4 py-3 max-w-xs">
                        <span className="block truncate font-mono text-xs text-slate-600" title={item.XNamaFile}>
                          {item.XNamaFile}
                        </span>
                      </td>
                      <td className="px-4 py-3 whitespace-nowrap">
                        <span className="inline-flex items-center gap-1 rounded-md bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                          {plays}x
                        </span>
                      </td>
                      <td className="px-4 py-3">
                        <span
                          className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${getPlatformBadgeClass(platform)}`}
                        >
                          {platform}
                        </span>
                      </td>
                      <td className="px-4 py-3">
                        <div className="flex items-center justify-end gap-1.5">
                          {safeUrl && (
                            <>
                              <button
                                type="button"
                                onClick={() => openPlayPrompt(item, 'embed')}
                                className="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 cursor-pointer"
                                title="Catat siswa lalu mainkan"
                              >
                                <Play className="h-3 w-3" />
                                <span>Mainkan</span>
                              </button>
                              <button
                                type="button"
                                onClick={() => openPlayPrompt(item, 'open_tab')}
                                className="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-slate-50 hover:text-indigo-700 cursor-pointer"
                                title="Catat siswa lalu buka tab baru"
                              >
                                <ExternalLink className="h-3.5 w-3.5" />
                              </button>
                            </>
                          )}
                          <button
                            type="button"
                            onClick={() => handleCopyUrl(item)}
                            className="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-slate-50 hover:text-indigo-700 cursor-pointer"
                            title="Salin URL"
                          >
                            {isCopied ? (
                              <Check className="h-3.5 w-3.5 text-emerald-600" />
                            ) : (
                              <Copy className="h-3.5 w-3.5" />
                            )}
                          </button>
                          {!isStudentView && (
                            <>
                              <button
                                type="button"
                                onClick={() => openEditForm(item)}
                                className="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-amber-50 hover:border-amber-200 hover:text-amber-700 cursor-pointer"
                                title="Edit"
                              >
                                <Edit3 className="h-3.5 w-3.5" />
                              </button>
                              {isCurrentActorAdmin() ? (
                                <button
                                  type="button"
                                  onClick={() =>
                                    setDeleteConfirm({
                                      title: 'Hapus Media Permainan',
                                      itemName: title,
                                      message: 'Apakah Anda yakin ingin menghapus tautan permainan ini?',
                                      warningText: 'Tautan yang sudah dihapus perlu ditambahkan kembali jika masih digunakan.',
                                      onConfirm: async () => {
                                        await apiFetch(`/api/files/${item.Urut}`, { method: 'DELETE' });
                                        flashFileNotice('success', `Permainan "${title}" berhasil dihapus.`);
                                        onRefresh();
                                      },
                                    })
                                  }
                                  className="rounded-lg border border-rose-200/80 bg-white p-1.5 text-rose-500 hover:bg-rose-50 hover:text-rose-700 cursor-pointer"
                                  title="Hapus"
                                >
                                  <Trash2 className="h-3.5 w-3.5" />
                                </button>
                              ) : (
                                <button
                                  type="button"
                                  disabled
                                  aria-disabled="true"
                                  title={ADMIN_DELETE_LOCK_TITLE}
                                  className="rounded-lg border border-slate-200 bg-slate-100 p-1.5 text-slate-400 cursor-not-allowed opacity-75"
                                >
                                  <Lock className="h-3.5 w-3.5" />
                                </button>
                              )}
                            </>
                          )}
                        </div>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}

        {/* Riwayat Bermain Section */}
        <div
          ref={gameHistoryRef}
          className="rounded-2xl border border-slate-200/80 bg-white shadow-sm overflow-hidden scroll-mt-4"
        >
          <div className="flex flex-col gap-3 border-b border-slate-200/80 bg-gradient-to-r from-emerald-50/80 via-white to-indigo-50/70 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div className="flex items-start gap-3">
              <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-xs">
                <History className="h-5 w-5" />
              </div>
              <div>
                <h3 className="text-sm font-bold text-slate-800">Riwayat Bermain</h3>
                <p className="text-xs text-slate-500">
                  Catatan siswa yang bermain pada setiap URL permainan.
                </p>
              </div>
            </div>
            <div className="flex flex-wrap items-center gap-2 text-xs">
              <span className="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700">
                <History className="h-3.5 w-3.5" />
                {gameHistory.length} Sesi
              </span>
              <span className="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 font-semibold text-indigo-700">
                <Users className="h-3.5 w-3.5" />
                {uniquePlayersCount} Pemain
              </span>
            </div>
          </div>

          <div className="flex flex-col gap-2.5 border-b border-slate-100 bg-slate-50/70 p-3.5 sm:flex-row sm:items-center sm:justify-between">
            <div className="flex flex-1 flex-col gap-2 sm:flex-row sm:items-center">
              <div className="relative flex-1 max-w-sm">
                <Search className="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                <input
                  type="text"
                  value={gameHistorySearch}
                  onChange={(e) => setGameHistorySearch(e.target.value)}
                  placeholder="Cari nama siswa, no. ujian, kelas, atau game..."
                  className="w-full rounded-xl border border-slate-200 bg-white pl-8 pr-3 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/15"
                />
              </div>
              {files.length > 0 && (
                <select
                  value={gameHistoryGameFilter}
                  onChange={(e) => setGameHistoryGameFilter(e.target.value)}
                  className="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-700 focus:border-emerald-400 focus:outline-none"
                >
                  <option value="0">Filter: Semua Permainan</option>
                  {files.map((f) => (
                    <option key={f.Urut} value={String(f.Urut)}>
                      {getGameDisplayTitle(f)}
                    </option>
                  ))}
                </select>
              )}
            </div>

            <div className="flex items-center gap-2 shrink-0">
              <button
                type="button"
                disabled={gameHistoryLoading}
                onClick={() => void refreshGameHistory()}
                className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-60 cursor-pointer"
              >
                <RefreshCw className={`h-3.5 w-3.5 ${gameHistoryLoading ? 'animate-spin' : ''}`} />
                <span>Muat Ulang</span>
              </button>
              {!isStudentView && gameHistory.length > 0 && (
                isCurrentActorAdmin() ? (
                  <button
                    type="button"
                    onClick={() =>
                      setDeleteConfirm({
                        title: 'Hapus Semua Riwayat Bermain',
                        itemName: `${gameHistory.length} catatan riwayat bermain`,
                        message: 'Apakah Anda yakin ingin mengosongkan seluruh riwayat bermain siswa?',
                        warningText: 'Tindakan ini tidak dapat dibatalkan.',
                        onConfirm: async () => {
                          await apiFetch('/api/files/history', { method: 'DELETE' });
                          setGameHistory([]);
                          flashFileNotice('success', 'Seluruh riwayat bermain berhasil dihapus.');
                        },
                      })
                    }
                    className="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer"
                  >
                    <Trash2 className="h-3.5 w-3.5" />
                    <span>Hapus Semua</span>
                  </button>
                ) : (
                  <button
                    type="button"
                    disabled
                    aria-disabled="true"
                    title={ADMIN_DELETE_LOCK_TITLE}
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-400 cursor-not-allowed opacity-80"
                  >
                    <Lock className="h-3.5 w-3.5" />
                    <span>Hapus Semua</span>
                  </button>
                )
              )}
            </div>
          </div>

          {gameHistoryLoading ? (
            <div className="flex items-center justify-center gap-2 py-10 text-xs text-slate-500">
              <Loader2 className="h-4 w-4 animate-spin text-emerald-600" />
              <span>Memuat riwayat bermain...</span>
            </div>
          ) : filteredHistory.length === 0 ? (
            <div className="px-6 py-10 text-center space-y-1.5">
              <Clock className="mx-auto h-8 w-8 text-slate-300" />
              <div className="text-sm font-semibold text-slate-700">
                {gameHistory.length === 0
                  ? 'Belum ada riwayat siswa bermain'
                  : 'Tidak ada riwayat yang cocok dengan filter'}
              </div>
              <p className="text-xs text-slate-500 max-w-md mx-auto">
                {gameHistory.length === 0
                  ? 'Klik tombol Mainkan, Buka, atau Catat Pemain untuk mencatat nama siswa yang bermain.'
                  : 'Coba ubah kata kunci pencarian atau filter permainan.'}
              </p>
            </div>
          ) : (
            <div
              className={
                filteredHistory.length >= 50
                  ? 'overflow-x-auto overflow-y-auto max-h-[65vh]'
                  : 'overflow-x-auto'
              }
            >
              <table className="min-w-full divide-y divide-slate-100 text-left text-xs">
                <thead
                  className={
                    filteredHistory.length >= 50
                      ? 'sticky top-0 z-10 bg-slate-50 font-semibold uppercase tracking-wide text-slate-500 shadow-[0_1px_0_0_rgb(226,232,240)]'
                      : 'bg-slate-50 font-semibold uppercase tracking-wide text-slate-500'
                  }
                >
                  <tr>
                    <th className="px-4 py-2.5">Waktu</th>
                    <th className="px-4 py-2.5">Nama Siswa / Pemain</th>
                    <th className="px-4 py-2.5">No. Ujian</th>
                    <th className="px-4 py-2.5">Kelas</th>
                    <th className="px-4 py-2.5">Permainan</th>
                    <th className="px-4 py-2.5">Mode</th>
                    {!isStudentView && <th className="px-4 py-2.5 text-right">Hapus</th>}
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {filteredHistory.map((h) => (
                    <tr key={h.id} className="hover:bg-slate-50/70">
                      <td className="px-4 py-2.5 whitespace-nowrap text-slate-500 tabular-nums">
                        {formatDateTime(h.playedAt)}
                      </td>
                      <td className="px-4 py-2.5">
                        <div className="inline-flex items-center gap-1.5 font-semibold text-slate-800">
                          <UserCheck className="h-3.5 w-3.5 text-emerald-600 shrink-0" />
                          <span>{h.namaSiswa}</span>
                        </div>
                      </td>
                      <td className="px-4 py-2.5 font-mono text-slate-600">
                        {h.nomerUjian || '-'}
                      </td>
                      <td className="px-4 py-2.5">
                        {h.level || h.namaKelas || h.kodeKelas ? (
                          <div className="flex flex-wrap gap-1">
                            {h.level && (
                              <span className="rounded border border-violet-200 bg-violet-50 px-1.5 py-0.5 text-[10px] font-semibold text-violet-700">
                                {h.level}
                              </span>
                            )}
                            {(h.namaKelas || h.kodeKelas) && (
                              <span className="rounded border border-sky-200 bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700">
                                {h.namaKelas || h.kodeKelas}
                              </span>
                            )}
                          </div>
                        ) : (
                          <span className="text-slate-400">-</span>
                        )}
                      </td>
                      <td className="px-4 py-2.5 max-w-[220px]">
                        <div className="truncate font-medium text-slate-700" title={h.judul}>
                          {h.judul}
                        </div>
                        <div className="truncate font-mono text-[10px] text-slate-400" title={h.url}>
                          {h.url}
                        </div>
                      </td>
                      <td className="px-4 py-2.5 whitespace-nowrap">
                        <span
                          className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                            h.mode === 'open_tab'
                              ? 'border-sky-200 bg-sky-50 text-sky-700'
                              : 'border-indigo-200 bg-indigo-50 text-indigo-700'
                          }`}
                        >
                          {h.mode === 'open_tab' ? 'Tab Baru' : 'Popup'}
                        </span>
                      </td>
                      {!isStudentView && (
                        <td className="px-4 py-2.5 text-right">
                          {isCurrentActorAdmin() ? (
                            <button
                              type="button"
                              onClick={() =>
                                setDeleteConfirm({
                                  title: 'Hapus Riwayat Bermain',
                                  itemName: `${h.namaSiswa} — ${h.judul}`,
                                  message: 'Hapus catatan bermain ini?',
                                  onConfirm: async () => {
                                    await apiFetch(`/api/files/history/${encodeURIComponent(h.id)}`, {
                                      method: 'DELETE',
                                    });
                                    setGameHistory((prev) => prev.filter((item) => item.id !== h.id));
                                    flashFileNotice('success', 'Catatan riwayat bermain dihapus.');
                                  },
                                })
                              }
                              className="rounded-lg border border-rose-200/80 bg-white p-1 text-rose-500 hover:bg-rose-50 hover:text-rose-700 cursor-pointer"
                              title="Hapus catatan"
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </button>
                          ) : (
                            <button
                              type="button"
                              disabled
                              aria-disabled="true"
                              title={ADMIN_DELETE_LOCK_TITLE}
                              className="rounded-lg border border-slate-200 bg-slate-100 p-1 text-slate-400 cursor-not-allowed opacity-75"
                            >
                              <Lock className="h-3.5 w-3.5" />
                            </button>
                          )}
                        </td>
                      )}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>

        {/* Modal Catat Siswa Bermain (Strictly filtered to selected game's class(es)) */}
        {playPrompt && (
          <div
            className="fixed inset-0 z-[85] flex items-center justify-center bg-slate-900/60 p-3 sm:p-5 backdrop-blur-sm"
            onClick={(e) => {
              if (e.target === e.currentTarget && !playerForm.saving) setPlayPrompt(null);
            }}
          >
            <form
              onSubmit={handleConfirmEmbedPlay}
              className="w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl overflow-hidden"
            >
              <div className="flex items-center justify-between gap-3 bg-gradient-to-r from-indigo-600 via-violet-600 to-emerald-600 px-5 py-3.5 text-white">
                <div className="min-w-0">
                  <h3 className="truncate text-sm font-bold">Catat Pemain Bermain</h3>
                  <p className="truncate text-[11px] text-white/85">
                    Daftar nama siswa disesuaikan dengan kelas yang dipilih pada permainan ini.
                  </p>
                </div>
                <button
                  type="button"
                  onClick={() => setPlayPrompt(null)}
                  className="shrink-0 rounded-lg bg-white/15 p-1.5 text-white hover:bg-white/25 cursor-pointer"
                  aria-label="Tutup"
                >
                  <X className="h-4 w-4" />
                </button>
              </div>

              <div className="p-5 space-y-4">
                {playPrompt.allowPickGame ? (
                  <div className="space-y-1.5">
                    <label className="block text-xs font-semibold text-slate-700">
                      Pilih URL Permainan <span className="text-rose-500">*</span>
                    </label>
                    <select
                      value={String(playerForm.selectedFileUrut)}
                      onChange={(e) =>
                        setPlayerForm((prev) => ({
                          ...prev,
                          selectedFileUrut: Number(e.target.value),
                          selectedKelas: '',
                          selectedSiswaKey: '',
                          namaSiswa: '',
                          nomerUjian: '',
                          nik: '',
                          error: '',
                        }))
                      }
                      className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                      {files
                        .filter((f) => Boolean(parseSafeHttpUrl(f.XNamaFile)))
                        .map((f) => {
                          const labels = getKelasLabelsForRaw(f.XKodeKelas);
                          return (
                            <option key={f.Urut} value={String(f.Urut)}>
                              {getGameDisplayTitle(f)}
                              {labels.length > 0 ? ` (${labels.join(', ')})` : ''}
                            </option>
                          );
                        })}
                    </select>
                  </div>
                ) : null}

                {activePromptGame && (
                  <div className="rounded-xl border border-indigo-100 bg-indigo-50/70 p-3 flex items-start gap-2.5">
                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-white">
                      <Gamepad2 className="h-4 w-4" />
                    </div>
                    <div className="min-w-0">
                      <div className="truncate text-xs font-bold text-slate-800">
                        {getGameDisplayTitle(activePromptGame)}
                      </div>
                      <div className="truncate text-[11px] font-mono text-slate-500">
                        {activePromptGame.XNamaFile}
                      </div>
                      {(activePromptGame.XLevel || promptKelasDisplayLabels.length > 0) && (
                        <div className="mt-1 flex flex-wrap gap-1">
                          {activePromptGame.XLevel && (
                            <span className="rounded bg-white px-1.5 py-0.5 text-[10px] font-semibold text-violet-700 border border-violet-200">
                              {activePromptGame.XLevel}
                            </span>
                          )}
                          {promptKelasDisplayLabels.map((lbl) => (
                            <span
                              key={lbl}
                              className="rounded bg-white px-1.5 py-0.5 text-[10px] font-semibold text-sky-700 border border-sky-200"
                            >
                              {lbl}
                            </span>
                          ))}
                        </div>
                      )}
                    </div>
                  </div>
                )}

                {playerForm.error && (
                  <div className="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700">
                    <AlertCircle className="h-4 w-4 shrink-0" />
                    <span>{playerForm.error}</span>
                  </div>
                )}

                <div className="space-y-1.5">
                  <label className="block text-xs font-semibold text-slate-700 flex items-center justify-between">
                    <span>Pilih Kelas <span className="text-rose-500">*</span></span>
                    {studentClassLockedCode && (
                      <span className="text-[10px] font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-200">
                        Kunci Kelas: {studentClassLockedCode}
                      </span>
                    )}
                  </label>
                  <select
                    value={playerForm.selectedKelas}
                    disabled={promptClassOptions.length === 0 || Boolean(studentClassLockedCode) || isStudentView}
                    onChange={(e) =>
                      setPlayerForm((prev) => ({
                        ...prev,
                        selectedKelas: e.target.value,
                        selectedSiswaKey: '',
                        namaSiswa: '',
                        nomerUjian: '',
                        nik: '',
                        error: '',
                      }))
                    }
                    className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 disabled:bg-slate-100 disabled:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                  >
                    <option value="">
                      {promptClassOptions.length === 0
                        ? '-- Tidak ada daftar kelas --'
                        : `-- Pilih kelas (${promptClassOptions.length} kelas) --`}
                    </option>
                    {promptClassOptions.map((c) => (
                      <option key={c.kode} value={c.kode}>
                        {c.label}
                      </option>
                    ))}
                  </select>
                </div>

                <div className="space-y-1.5">
                  <label className="block text-xs font-semibold text-slate-700">
                    {selectedPromptClassMeta
                      ? `Pilih Siswa (Kelas ${selectedPromptClassMeta.label})`
                      : 'Pilih Siswa'}
                  </label>
                  <select
                    value={playerForm.selectedSiswaKey}
                    disabled={
                      (promptClassOptions.length > 0 && !selectedPromptClassMeta) ||
                      promptSiswaList.length === 0
                    }
                    onChange={(e) => {
                      const key = e.target.value;
                      const found = promptSiswaList.find((s) => `${s.XNomerUjian}|${s.Urut}` === key);
                      setPlayerForm((prev) => ({
                        ...prev,
                        selectedSiswaKey: key,
                        namaSiswa: found ? found.XNamaSiswa : '',
                        nomerUjian: found ? found.XNomerUjian : '',
                        nik: found ? found.XNIK : '',
                        error: '',
                      }));
                    }}
                    className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 disabled:bg-slate-100 disabled:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                  >
                    <option value="">
                      {promptClassOptions.length > 0 && !selectedPromptClassMeta
                        ? '-- Pilih kelas terlebih dahulu --'
                        : promptSiswaList.length === 0
                          ? '-- Belum ada siswa terdaftar di kelas ini --'
                          : `-- Pilih siswa (${promptSiswaList.length} siswa) --`}
                    </option>
                    {promptSiswaList.map((s) => (
                      <option key={`${s.XNomerUjian}|${s.Urut}`} value={`${s.XNomerUjian}|${s.Urut}`}>
                        {s.XNamaSiswa} ({s.XNomerUjian})
                      </option>
                    ))}
                  </select>
                </div>

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-12">
                  <div className="sm:col-span-8 space-y-1.5">
                    <label className="block text-xs font-semibold text-slate-700">
                      Nama Siswa / Pemain <span className="text-rose-500">*</span>
                    </label>
                    <input
                      type="text"
                      required
                      value={playerForm.namaSiswa}
                      onChange={(e) =>
                        setPlayerForm((prev) => ({
                          ...prev,
                          namaSiswa: e.target.value,
                          error: '',
                        }))
                      }
                      placeholder="Pilih dari daftar atau ketik manual..."
                      className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    />
                  </div>
                  <div className="sm:col-span-4 space-y-1.5">
                    <label className="block text-xs font-semibold text-slate-700">
                      No. Ujian
                    </label>
                    <input
                      type="text"
                      value={playerForm.nomerUjian}
                      onChange={(e) =>
                        setPlayerForm((prev) => ({ ...prev, nomerUjian: e.target.value }))
                      }
                      placeholder="Opsional"
                      className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-mono text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    />
                  </div>
                </div>
              </div>

              <div className="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3">
                <button
                  type="button"
                  disabled={playerForm.saving}
                  onClick={() => setPlayPrompt(null)}
                  className="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer"
                >
                  Batal
                </button>
                {playPrompt.mode === 'open_tab' && activePromptUrl ? (
                  <a
                    href={activePromptUrl.toString()}
                    target="_blank"
                    rel="noopener noreferrer"
                    onClick={handleOpenTabRecordClick}
                    className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700"
                  >
                    <ExternalLink className="h-3.5 w-3.5" />
                    <span>Buka Tab Baru &amp; Catat</span>
                  </a>
                ) : (
                  <button
                    type="submit"
                    disabled={playerForm.saving}
                    className="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:opacity-60 cursor-pointer"
                  >
                    {playerForm.saving ? (
                      <Loader2 className="h-3.5 w-3.5 animate-spin" />
                    ) : (
                      <Play className="h-3.5 w-3.5" />
                    )}
                    <span>Mulai Bermain &amp; Catat</span>
                  </button>
                )}
              </div>
            </form>
          </div>
        )}

        {/* Embedded Play Modal */}
        {playingGame && activePlayUrl && (
          <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/65 p-3 sm:p-6 backdrop-blur-[2px]">
            <div className="flex h-[88vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
              <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3">
                <div className="flex min-w-0 items-center gap-2.5">
                  <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white">
                    <Gamepad2 className="h-4.5 w-4.5" />
                  </div>
                  <div className="min-w-0">
                    <h3 className="truncate text-sm font-bold text-slate-800">
                      {getGameDisplayTitle(playingGame)}
                    </h3>
                    <p className="truncate text-xs text-slate-500">
                      {getGameDomain(playingGame.XNamaFile)}
                      {activePlayerName ? ` · Pemain: ${activePlayerName}${activePlayerKelas ? ` (${activePlayerKelas})` : ''}` : ''}
                    </p>
                  </div>
                </div>
                <div className="flex items-center gap-2 shrink-0">
                  <a
                    href={activePlayUrl.toString()}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                  >
                    <ExternalLink className="h-3.5 w-3.5" />
                    <span>Buka Tab Baru</span>
                  </a>
                  <button
                    type="button"
                    onClick={() => {
                      setPlayingGame(null);
                      setActivePlayerName('');
                      setActivePlayerKelas('');
                    }}
                    className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-200 hover:text-slate-800 cursor-pointer"
                    title="Tutup"
                  >
                    <X className="h-5 w-5" />
                  </button>
                </div>
              </div>
              <div className="flex items-center justify-between gap-2 border-b border-amber-100 bg-amber-50/70 px-4 py-1.5 text-[11px] text-amber-800">
                <span>
                  Jika permainan tidak tampil karena pembatasan embed dari situs tujuan, gunakan tombol{' '}
                  <strong>Buka Tab Baru</strong>.
                </span>
              </div>
              <div className="flex-1 bg-slate-100">
                <iframe
                  src={activePlayUrl.toString()}
                  title={getGameDisplayTitle(playingGame)}
                  sandbox="allow-scripts allow-same-origin allow-forms allow-popups"
                  allowFullScreen
                  className="h-full w-full border-0 bg-white"
                />
              </div>
            </div>
          </div>
        )}

        {renderDeleteModal()}
      </div>
    );
  }

  // Modal Edit Batas Soal & Bobot Paket
  const renderPaketLimitsModal = () => {
    if (!editingPaketLimits) return null;
    const pilNum = Number(editingPaketLimits.XPersenPil);
    const esaiNum = Number(editingPaketLimits.XPersenEsai);
    const totalWeight = (Number.isFinite(pilNum) ? pilNum : 0) + (Number.isFinite(esaiNum) ? esaiNum : 0);
    const isWeightValid =
      editingPaketLimits.XPersenPil !== '' &&
      editingPaketLimits.XPersenEsai !== '' &&
      Number.isFinite(pilNum) &&
      Number.isFinite(esaiNum) &&
      pilNum >= 0 &&
      esaiNum >= 0 &&
      Math.round(totalWeight) === 100;
    const pilBarPct = isWeightValid ? Math.max(0, Math.min(100, pilNum)) : totalWeight > 0 ? Math.max(0, Math.min(100, Math.round((Math.max(0, pilNum) / totalWeight) * 100))) : 70;

    return (
      <div className="fixed inset-0 bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4 z-50">
        <form
          onSubmit={handleSavePaketLimits}
          className="bg-white rounded-2xl shadow-xl max-w-xl w-full max-h-[92vh] flex flex-col overflow-hidden"
        >
          <div className="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
            <div>
              <h3 className="font-bold text-base text-slate-900 font-display">
                Pengaturan Paket, Batas Soal &amp; Bobot
              </h3>
              <p className="text-xs text-slate-500 mt-0.5">
                Paket <span className="font-mono font-semibold text-indigo-700">{editingPaketLimits.XKodeSoal}</span>
              </p>
            </div>
            <button
              type="button"
              onClick={() => setEditingPaketLimits(null)}
              className="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
            >
              <X className="w-4 h-4" />
            </button>
          </div>

          <div className="p-6 space-y-4 overflow-y-auto">
            {paketLimitsError && (
              <div className="rounded-xl px-3.5 py-2.5 text-xs font-medium bg-rose-50 border border-rose-200 text-rose-700 flex items-center gap-2">
                <AlertCircle className="w-4 h-4 shrink-0" />
                <span>{paketLimitsError}</span>
              </div>
            )}

            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div className="sm:col-span-2">
                <label className={labelCls}>Nama Paket Soal</label>
                <input
                  type="text"
                  value={editingPaketLimits.XPaketSoal}
                  onChange={(e) =>
                    setEditingPaketLimits({ ...editingPaketLimits, XPaketSoal: e.target.value })
                  }
                  className={inputCls}
                  required
                />
              </div>
              <div>
                <label className={labelCls}>Status Paket</label>
                <select
                  value={editingPaketLimits.XStatusSoal}
                  onChange={(e) =>
                    setEditingPaketLimits({
                      ...editingPaketLimits,
                      XStatusSoal: e.target.value === 'N' ? 'N' : 'Y',
                    })
                  }
                  className={inputCls}
                >
                  <option value="Y">Aktif</option>
                  <option value="N">Nonaktif</option>
                </select>
              </div>
            </div>

            {/* Bobot Penilaian PG vs Isian */}
            <div className="bg-gradient-to-br from-violet-50/80 via-indigo-50/50 to-sky-50/70 border border-violet-200/80 rounded-xl p-4 space-y-3">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <div className="text-xs font-bold text-violet-950">
                    Bobot Penilaian (PG vs Isian)
                  </div>
                  <p className="text-[11px] text-violet-800/80">
                    Total harus 100%. Perubahan bobot otomatis menghitung ulang nilai akhir siswa pada paket ini.
                  </p>
                </div>
                <span
                  className={`text-xs font-bold tabular-nums ${
                    isWeightValid ? 'text-emerald-700' : 'text-rose-600'
                  }`}
                >
                  Total: {Math.round(totalWeight)}%
                </span>
              </div>

              <div className="flex flex-wrap items-center gap-1.5">
                {BOBOT_PRESETS.map(([pVal, eVal]) => {
                  const active = Math.round(pilNum) === pVal && Math.round(esaiNum) === eVal;
                  return (
                    <button
                      key={`${pVal}-${eVal}`}
                      type="button"
                      onClick={() =>
                        setEditingPaketLimits({
                          ...editingPaketLimits,
                          XPersenPil: String(pVal),
                          XPersenEsai: String(eVal),
                        })
                      }
                      className={`px-2.5 py-1 rounded-lg text-[11px] font-semibold tabular-nums transition-colors cursor-pointer ${
                        active
                          ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs'
                          : 'bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 hover:text-indigo-700'
                      }`}
                    >
                      {pVal}/{eVal}
                    </button>
                  );
                })}
              </div>

              <div className="grid grid-cols-2 gap-2.5">
                <div>
                  <label className={labelCls}>Bobot PG (%)</label>
                  <input
                    type="number"
                    min={0}
                    max={100}
                    value={editingPaketLimits.XPersenPil}
                    onChange={(e) => {
                      const raw = e.target.value;
                      if (raw === '') {
                        setEditingPaketLimits({ ...editingPaketLimits, XPersenPil: '' });
                        return;
                      }
                      const val = Math.max(0, Math.min(100, Math.round(Number(raw) || 0)));
                      setEditingPaketLimits({
                        ...editingPaketLimits,
                        XPersenPil: String(val),
                        XPersenEsai: String(100 - val),
                      });
                    }}
                    className={`${inputCls} bg-white tabular-nums font-semibold`}
                  />
                </div>
                <div>
                  <label className={labelCls}>Bobot Isian / Esai (%)</label>
                  <input
                    type="number"
                    min={0}
                    max={100}
                    value={editingPaketLimits.XPersenEsai}
                    onChange={(e) => {
                      const raw = e.target.value;
                      if (raw === '') {
                        setEditingPaketLimits({ ...editingPaketLimits, XPersenEsai: '' });
                        return;
                      }
                      const val = Math.max(0, Math.min(100, Math.round(Number(raw) || 0)));
                      setEditingPaketLimits({
                        ...editingPaketLimits,
                        XPersenPil: String(100 - val),
                        XPersenEsai: String(val),
                      });
                    }}
                    className={`${inputCls} bg-white tabular-nums font-semibold`}
                  />
                </div>
              </div>

              <div className="h-2 w-full rounded-full bg-slate-200/80 overflow-hidden flex">
                <div
                  className="h-full bg-gradient-to-r from-indigo-500 to-cyan-500 transition-all duration-200"
                  style={{ width: `${pilBarPct}%` }}
                />
                <div
                  className="h-full bg-gradient-to-r from-amber-400 to-orange-500 transition-all duration-200"
                  style={{ width: `${100 - pilBarPct}%` }}
                />
              </div>
              <div className="flex items-center justify-between text-[11px] font-medium tabular-nums">
                <span className="text-indigo-700">PG {Math.max(0, Math.round(pilNum || 0))}%</span>
                <span className="text-amber-700">Isian {Math.max(0, Math.round(esaiNum || 0))}%</span>
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div className="bg-slate-50/80 border border-slate-200/80 rounded-xl p-3.5 space-y-2.5">
                <div className="text-xs font-bold text-slate-800">
                  Batas Soal Terbuat (Maks)
                </div>
                <p className="text-[11px] text-slate-500">
                  Membatasi jumlah soal PG dan Isian/Esai yang dapat dibuat atau diimpor ke bank soal. Kosongkan untuk tanpa batas.
                </p>
                <div className="grid grid-cols-2 gap-2.5">
                  <div>
                    <label className={labelCls}>Maks PG Terbuat</label>
                    <input
                      type="number"
                      min={0}
                      value={editingPaketLimits.XBatasPilGanda}
                      onChange={(e) =>
                        setEditingPaketLimits({
                          ...editingPaketLimits,
                          XBatasPilGanda: e.target.value,
                        })
                      }
                      placeholder="Tanpa batas"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                  <div>
                    <label className={labelCls}>Maks Isian Terbuat</label>
                    <input
                      type="number"
                      min={0}
                      value={editingPaketLimits.XBatasEsai}
                      onChange={(e) =>
                        setEditingPaketLimits({
                          ...editingPaketLimits,
                          XBatasEsai: e.target.value,
                        })
                      }
                      placeholder="Tanpa batas"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                </div>
              </div>

              <div className="bg-indigo-50/50 border border-indigo-200/80 rounded-xl p-3.5 space-y-2.5">
                <div className="text-xs font-bold text-indigo-950">
                  Soal Ditampilkan (Saat Ujian)
                </div>
                <p className="text-[11px] text-indigo-700/80">
                  Menentukan jumlah soal PG dan Isian/Esai yang tampil ke siswa saat ujian. Kosongkan untuk menampilkan semua soal.
                </p>
                <div className="grid grid-cols-2 gap-2.5">
                  <div>
                    <label className={labelCls}>Tampil PG</label>
                    <input
                      type="number"
                      min={0}
                      value={editingPaketLimits.XTampilPilGanda}
                      onChange={(e) =>
                        setEditingPaketLimits({
                          ...editingPaketLimits,
                          XTampilPilGanda: e.target.value,
                        })
                      }
                      placeholder="Semua"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                  <div>
                    <label className={labelCls}>Tampil Isian</label>
                    <input
                      type="number"
                      min={0}
                      value={editingPaketLimits.XTampilEsai}
                      onChange={(e) =>
                        setEditingPaketLimits({
                          ...editingPaketLimits,
                          XTampilEsai: e.target.value,
                        })
                      }
                      placeholder="Semua"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div className="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex justify-end gap-2.5 shrink-0">
            <button
              type="button"
              onClick={() => setEditingPaketLimits(null)}
              disabled={savingPaketLimits}
              className="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200/70 rounded-xl transition-colors cursor-pointer"
            >
              Batal
            </button>
            <button
              type="submit"
              disabled={savingPaketLimits || !isWeightValid}
              className={primaryBtnCls}
            >
              {savingPaketLimits ? 'Menyimpan...' : 'Simpan Pengaturan'}
            </button>
          </div>
        </form>
      </div>
    );
  };

  // DAFTAR SOAL (EDITOR BUTIR SOAL)
  if (selectedKode) {
    const currentPaket = paketsoal.find((p) => p.XKodeSoal === selectedKode);
    const pgCount = soalList.filter((s) => Number(s.XJenisSoal || 1) === 1).length;
    const esaiCount = soalList.filter((s) => Number(s.XJenisSoal || 1) === 2).length;
    const pgLimit = currentPaket?.XBatasPilGanda ?? null;
    const esaiLimit = currentPaket?.XBatasEsai ?? null;
    const tampilPg = currentPaket?.XTampilPilGanda ?? null;
    const tampilEsai = currentPaket?.XTampilEsai ?? null;
    const pgFull = pgLimit !== null && pgCount >= pgLimit;
    const esaiFull = esaiLimit !== null && esaiCount >= esaiLimit;
    const allFull = pgFull && esaiFull;
    const editingJenis = Number(editingSoal?.XJenisSoal || 1);
    const currentSoalOriginalJenis = editingSoal?.Urut
      ? Number(soalList.find((x) => x.Urut === editingSoal.Urut)?.XJenisSoal || 1)
      : null;
    const selectedTypeIsFull =
      editingSoal != null &&
      ((editingJenis === 1 && pgFull && currentSoalOriginalJenis !== 1) ||
        (editingJenis === 2 && esaiFull && currentSoalOriginalJenis !== 2));

    const filteredSoalList = soalList.filter((s) => {
      const jenis = Number(s.XJenisSoal || 1);
      if (soalFilterJenis === '1' && jenis !== 1) return false;
      if (soalFilterJenis === '2' && jenis !== 2) return false;
      const q = soalSearch.trim().toLowerCase();
      if (!q) return true;
      const hay = [s.XTanya, s.XJawab1, s.XJawab2, s.XJawab3, s.XJawab4, s.XJawab5, String(s.XNomerSoal || '')]
        .filter(Boolean)
        .join(' ')
        .toLowerCase();
      return hay.includes(q);
    });
    const currentMapelName =
      mapel.find((m) => m.XKodeMapel === currentPaket?.XKodeMapel)?.XNamaMapel ||
      currentPaket?.XKodeMapel ||
      'Mata Pelajaran';
    const pgPct = pgLimit && pgLimit > 0 ? Math.min(100, Math.round((pgCount / pgLimit) * 100)) : pgCount > 0 ? 100 : 12;
    const esaiPct =
      esaiLimit && esaiLimit > 0 ? Math.min(100, Math.round((esaiCount / esaiLimit) * 100)) : esaiCount > 0 ? 100 : 12;

    return (
      <div className="space-y-4">
        {/* Vibrant Animated Paket Detail Hero */}
        <div className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-blue-600 to-teal-500 cbt-animated-gradient text-white px-5 py-5 md:px-6 md:py-6 shadow-lg shadow-indigo-900/15 cbt-fade-up">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-16 -right-12 w-64 h-64 rounded-full bg-cyan-300/25 blur-3xl cbt-float-orb"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-20 left-1/3 w-56 h-56 rounded-full bg-amber-300/20 blur-3xl cbt-float-orb-reverse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r from-transparent via-white/10 to-transparent -skew-x-12 cbt-shimmer-sweep"
          />

          <div className="relative space-y-4">
            <div className="flex flex-wrap items-start justify-between gap-3.5">
              <div className="flex flex-wrap items-start gap-3 min-w-0">
                <button
                  type="button"
                  onClick={() => {
                    setSelectedKode('');
                    setSoalSearch('');
                    setSoalFilterJenis('all');
                  }}
                  className="inline-flex items-center gap-1.5 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 backdrop-blur-xs px-3.5 py-2 rounded-xl transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer mt-0.5"
                >
                  <ArrowLeft className="w-3.5 h-3.5" /> Kembali
                </button>
                <div className="w-11 h-11 rounded-2xl bg-white/18 border border-white/30 backdrop-blur-xs hidden sm:flex items-center justify-center shrink-0 shadow-inner">
                  <BookOpen className="w-5 h-5 text-white" />
                </div>
                <div className="min-w-0 space-y-1">
                  <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-cyan-100">
                    <span className="font-mono font-bold text-white">{selectedKode}</span>
                    <span aria-hidden="true" className="text-white/40">&middot;</span>
                    <span>{currentMapelName}</span>
                    <span aria-hidden="true" className="text-white/40">&middot;</span>
                    <span>{currentPaket?.XStatusSoal === 'N' ? 'Nonaktif' : 'Paket Aktif'}</span>
                  </div>
                  <h3 className="text-xl md:text-2xl font-extrabold text-white font-display tracking-tight truncate">
                    {currentPaket?.XPaketSoal || `Paket Bank Soal ${selectedKode}`}
                  </h3>
                </div>
              </div>

              <div className="flex flex-wrap items-center gap-2 shrink-0">
                {currentPaket && (
                  <button
                    type="button"
                    onClick={() => void handleOpenSimulasi(currentPaket, soalList)}
                    className="inline-flex items-center justify-center gap-1.5 bg-teal-500 hover:bg-teal-400 text-white border border-white/25 text-xs font-bold px-4 py-2 rounded-xl shadow-sm transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer"
                    title="Simulasi tampilan layar ujian siswa untuk paket ini"
                  >
                    <Play className="w-3.5 h-3.5 fill-current" />
                    <span>Simulasi Ujian</span>
                  </button>
                )}
                <button
                  type="button"
                  disabled={allFull}
                  title={
                    allFull
                      ? 'Batas jumlah soal PG dan Isian pada paket ini sudah penuh.'
                      : 'Tambah butir soal baru'
                  }
                  onClick={() => {
                    setSoalFormError('');
                    setEditingSoal({
                      XJenisSoal: pgFull && !esaiFull ? 2 : 1,
                      XTanya: '',
                      XGambarTanya: '',
                      XJawab1: '',
                      XJawab2: '',
                      XJawab3: '',
                      XJawab4: '',
                      XJawab5: '',
                      XGambarJawab1: '',
                      XGambarJawab2: '',
                      XGambarJawab3: '',
                      XGambarJawab4: '',
                      XGambarJawab5: '',
                      XKunciJawaban: '1',
                      XKategori: 1,
                      XAcakSoal: 'A',
                      XAcakOpsi: 'Y',
                    });
                  }}
                  className="inline-flex items-center justify-center gap-1.5 bg-white hover:bg-indigo-50 text-indigo-800 text-xs font-bold px-4 py-2 rounded-xl shadow-sm transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                >
                  <Plus className="w-4 h-4" />
                  <span>{allFull ? 'Batas Soal Penuh' : 'Tambah Butir Soal'}</span>
                </button>
              </div>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
              <div className="bg-slate-950/20 border border-white/15 backdrop-blur-xs rounded-2xl px-4 py-3">
                <div className="flex items-center justify-between text-xs mb-1.5">
                  <span className="font-semibold text-indigo-50 flex items-center gap-1.5">
                    <ListChecks className="w-3.5 h-3.5 text-cyan-200" /> Pilihan Ganda
                  </span>
                  <span className="font-mono font-bold text-white tabular-nums">
                    {pgCount}
                    {pgLimit !== null ? ` / ${pgLimit}` : ''} &middot; Tampil {tampilPg !== null ? tampilPg : 'Semua'} &middot; Bobot {getNormalizedWeights(currentPaket?.XPersenPil, currentPaket?.XPersenEsai).pil}%
                  </span>
                </div>
                <div className="h-2 w-full rounded-full bg-white/20 overflow-hidden">
                  <div
                    className={`h-full rounded-full cbt-bar-grow ${
                      pgFull ? 'bg-gradient-to-r from-amber-300 to-orange-400' : 'bg-gradient-to-r from-cyan-300 to-emerald-300'
                    }`}
                    style={{ width: `${pgPct}%` }}
                  />
                </div>
              </div>

              <div className="bg-slate-950/20 border border-white/15 backdrop-blur-xs rounded-2xl px-4 py-3">
                <div className="flex items-center justify-between text-xs mb-1.5">
                  <span className="font-semibold text-indigo-50 flex items-center gap-1.5">
                    <PenLine className="w-3.5 h-3.5 text-amber-200" /> Isian / Esai
                  </span>
                  <span className="font-mono font-bold text-white tabular-nums">
                    {esaiCount}
                    {esaiLimit !== null ? ` / ${esaiLimit}` : ''} &middot; Tampil {tampilEsai !== null ? tampilEsai : 'Semua'} &middot; Bobot {getNormalizedWeights(currentPaket?.XPersenPil, currentPaket?.XPersenEsai).esai}%
                  </span>
                </div>
                <div className="h-2 w-full rounded-full bg-white/20 overflow-hidden">
                  <div
                    className={`h-full rounded-full cbt-bar-grow ${
                      esaiFull ? 'bg-gradient-to-r from-rose-300 to-amber-300' : 'bg-gradient-to-r from-amber-300 to-yellow-200'
                    }`}
                    style={{ width: `${esaiPct}%` }}
                  />
                </div>
              </div>
            </div>
          </div>
        </div>

        {/* Sleek Import & Configuration Bar */}
        <div className="bg-white rounded-2xl shadow-sm overflow-hidden cbt-fade-up cbt-stagger-1">
          <div className="h-1 bg-gradient-to-r from-violet-500 via-sky-500 to-emerald-500" />
          <div className="p-3.5 md:p-4 flex flex-wrap items-center justify-between gap-2.5">
            <div className="flex flex-wrap items-center gap-2">
              {currentPaket && (
                <button
                  type="button"
                  onClick={() => openEditPaketLimits(currentPaket)}
                  className="inline-flex items-center gap-1.5 text-xs font-semibold text-violet-800 bg-violet-50 hover:bg-violet-100 border border-violet-200 px-3.5 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <SlidersHorizontal className="w-3.5 h-3.5 text-violet-600" /> Atur Batas &amp; Bobot
                </button>
              )}
              <button
                type="button"
                onClick={() => setShowImportGuide((v) => !v)}
                className="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 px-3.5 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <BookOpen className="w-3.5 h-3.5 text-amber-600" />
                <span>Cara Pengisian</span>
                {showImportGuide ? <ChevronUp className="w-3.5 h-3.5" /> : <ChevronDown className="w-3.5 h-3.5" />}
              </button>
            </div>

            <div className="flex flex-wrap items-center gap-2">
              <button
                type="button"
                onClick={handleDownloadDokumenTemplate}
                className="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-sky-50 border border-slate-200 hover:border-sky-200 px-3 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Download className="w-3.5 h-3.5 text-sky-600" /> Template Dokumen
              </button>
              <label
                className={`inline-flex items-center gap-1.5 text-xs font-semibold text-sky-800 bg-sky-50 hover:bg-sky-100 border border-sky-200 px-3.5 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 ${
                  importingDoc ? 'opacity-60 pointer-events-none' : 'cursor-pointer'
                }`}
              >
                <FileText className="w-4 h-4 text-sky-600" />
                <span>{importingDoc ? 'Mengimpor...' : 'Impor Dokumen'}</span>
                <input
                  type="file"
                  accept=".docx,.doc,.rtf,.txt,.md"
                  disabled={importingDoc}
                  onChange={handleImportSoalDokumen}
                  className="hidden"
                />
              </label>
              <button
                type="button"
                onClick={handleDownloadSoalTemplate}
                className="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-200 px-3 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Download className="w-3.5 h-3.5 text-emerald-600" /> Template Excel
              </button>
              <label
                className={`inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-3.5 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 ${
                  importingSoal ? 'opacity-60 pointer-events-none' : 'cursor-pointer'
                }`}
              >
                <FileSpreadsheet className="w-4 h-4 text-emerald-600" />
                <span>{importingSoal ? 'Mengimpor...' : 'Impor Excel'}</span>
                <input
                  type="file"
                  accept=".xlsx,.xls,.csv"
                  disabled={importingSoal}
                  onChange={handleImportSoalExcel}
                  className="hidden"
                />
              </label>
            </div>
          </div>
        </div>

        {importNotice && (
          <div
            className={`rounded-xl px-4 py-3 text-xs font-medium flex items-center justify-between gap-3 border ${
              importNotice.tone === 'success'
                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                : 'bg-amber-50 border-amber-200 text-amber-900'
            }`}
          >
            <span className="flex items-center gap-2">
              {importNotice.tone === 'success' ? (
                <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
              ) : (
                <AlertCircle className="w-4 h-4 text-amber-600 shrink-0" />
              )}
              {importNotice.text}
            </span>
            <button
              type="button"
              onClick={() => setImportNotice(null)}
              className="p-1 rounded-lg hover:bg-black/5 cursor-pointer shrink-0"
              aria-label="Tutup pemberitahuan"
            >
              <X className="w-3.5 h-3.5" />
            </button>
          </div>
        )}

        {showImportGuide && (
          <div className="bg-slate-50/90 border border-slate-200/80 rounded-2xl p-5 space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h4 className="font-bold text-sm text-slate-900 font-display flex items-center gap-2">
                  {guideTab === 'dokumen' ? (
                    <FileText className="w-4 h-4 text-sky-600" />
                  ) : (
                    <FileSpreadsheet className="w-4 h-4 text-emerald-600" />
                  )}
                  Cara Pengisian Data Impor Soal ({guideTab === 'dokumen' ? 'Format Dokumen' : 'Format Excel'})
                </h4>
                <p className="text-xs text-slate-500 mt-1">
                  Pilih panduan format file yang ingin Anda gunakan untuk mengisi soal ke paket{' '}
                  <strong className="font-mono text-slate-700">{selectedKode}</strong>.
                </p>
              </div>
              <div className="flex items-center gap-1.5 bg-white p-1 rounded-xl border border-slate-200">
                <button
                  type="button"
                  onClick={() => setGuideTab('dokumen')}
                  className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors cursor-pointer ${
                    guideTab === 'dokumen'
                      ? 'bg-sky-600 text-white shadow-xs'
                      : 'text-slate-600 hover:bg-slate-100'
                  }`}
                >
                  Format Dokumen (.docx / .rtf / .txt)
                </button>
                <button
                  type="button"
                  onClick={() => setGuideTab('excel')}
                  className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors cursor-pointer ${
                    guideTab === 'excel'
                      ? 'bg-emerald-600 text-white shadow-xs'
                      : 'text-slate-600 hover:bg-slate-100'
                  }`}
                >
                  Format Excel (.xlsx / .csv)
                </button>
              </div>
            </div>

            {guideTab === 'dokumen' ? (
              <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2 bg-sky-50/70 border border-sky-200/70 rounded-xl px-4 py-2.5 text-xs text-sky-900">
                  <span>
                    Mendukung file <strong>Word (.docx)</strong>, <strong>Word HTML (.doc)</strong>, <strong>RTF (.rtf)</strong>, dan <strong>Teks (.txt)</strong>. Jika dokumen Word memakai tabel dengan kolom <em>Pertanyaan</em>, <em>Opsi A–E</em>, dan <em>Kunci Jawaban</em>, sistem juga membacanya otomatis.
                  </span>
                  <button
                    type="button"
                    onClick={handleDownloadDokumenTemplate}
                    className="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-700 bg-white hover:bg-sky-50 border border-sky-200 px-3 py-1.5 rounded-lg transition-colors cursor-pointer shrink-0"
                  >
                    <Download className="w-3.5 h-3.5" /> Unduh Template (.docx)
                  </button>
                </div>

                <ol className="grid sm:grid-cols-3 gap-2.5 text-xs">
                  <li className="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600">
                    <span className="font-bold text-sky-700 block mb-0.5">1. Unduh / Siapkan Dokumen</span>
                    Klik <strong>Template Dokumen</strong> untuk mengunduh contoh <code className="font-mono">.docx</code>, atau buat dokumen baru di Microsoft Word / Notepad.
                  </li>
                  <li className="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600">
                    <span className="font-bold text-sky-700 block mb-0.5">2. Tulis Soal Sesuai Pola</span>
                    Awali setiap soal dengan nomor urut (<code className="font-mono">1.</code>), opsi <code className="font-mono">A.</code>&ndash;<code className="font-mono">E.</code>, lalu baris <code className="font-mono">Kunci:</code>.
                  </li>
                  <li className="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600">
                    <span className="font-bold text-sky-700 block mb-0.5">3. Unggah &amp; Impor</span>
                    Klik tombol <strong>Impor Dokumen</strong> lalu pilih file <code className="font-mono">.docx</code> / <code className="font-mono">.rtf</code> / <code className="font-mono">.txt</code>.
                  </li>
                </ol>

                <div className="grid lg:grid-cols-2 gap-3">
                  <div className="bg-white rounded-xl border border-slate-200/70 p-4">
                    <div className="text-xs font-bold text-slate-800 mb-2">
                      Contoh Penulisan di Dokumen Word / Teks:
                    </div>
                    <pre className="text-[11.5px] leading-relaxed font-mono bg-slate-900 text-slate-100 rounded-xl p-3.5 overflow-x-auto whitespace-pre">{`1. [PG] Ibukota Provinsi Jawa Timur adalah...
A. Malang
B. Surabaya
C. Kediri
D. Tulungagung
E. Blitar
Kunci: B
Acak Soal: A
Acak Opsi: Y

2. [ESAI] Jelaskan manfaat menjaga kebersihan lingkungan sekolah!
Acak Soal: T`}</pre>
                  </div>

                  <div className="overflow-x-auto bg-white rounded-xl border border-slate-200/70">
                    <table className="w-full text-xs text-left">
                      <thead className="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200/70">
                        <tr>
                          <th className="px-3 py-2">Baris / Penanda</th>
                          <th className="px-3 py-2">Aturan Pengisian</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-slate-100 text-slate-600">
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            1. / 2. / No. 1
                          </td>
                          <td className="px-3 py-2">
                            Penanda awal butir soal (wajib diawali angka + titik/kurung, atau daftar bernomor otomatis Word).
                          </td>
                        </tr>
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            [PG] / [ESAI]
                          </td>
                          <td className="px-3 py-2">
                            Opsional setelah nomor soal. Jika tidak ditulis, soal dengan opsi A&ndash;E otomatis menjadi PG dan tanpa opsi menjadi Esai.
                          </td>
                        </tr>
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            A. s/d E.
                          </td>
                          <td className="px-3 py-2">
                            Pilihan jawaban untuk soal PG (boleh pakai <code className="font-mono">A.</code> atau <code className="font-mono">A)</code>). Opsi E boleh dikosongkan.
                          </td>
                        </tr>
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            Kunci: B
                          </td>
                          <td className="px-3 py-2">
                            Wajib untuk PG. Isi huruf <code className="font-mono">A</code>&ndash;<code className="font-mono">E</code> atau angka <code className="font-mono">1</code>&ndash;<code className="font-mono">5</code> (bisa juga ditulis <code className="font-mono">Kunci Jawaban: B</code>).
                          </td>
                        </tr>
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            Acak Soal / Acak Opsi
                          </td>
                          <td className="px-3 py-2">
                            Opsional: <code className="font-mono">Acak Soal: A</code> (Acak) / <code className="font-mono">T</code> (Tetap); <code className="font-mono">Acak Opsi: Y</code> / <code className="font-mono">T</code>.
                          </td>
                        </tr>
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            Gambar Soal / Gambar A&ndash;E
                          </td>
                          <td className="px-3 py-2">
                            Opsional: tulis <code className="font-mono">Gambar Soal: URL</code> atau <code className="font-mono">Gambar A: URL</code> s/d <code className="font-mono">Gambar E: URL</code>. Gambar juga dapat diunggah langsung ke Google Drive lewat form Edit Soal.
                          </td>
                        </tr>
                        <tr>
                          <td className="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap">
                            Rumus Matematika
                          </td>
                          <td className="px-3 py-2">
                            Tulis equation LaTeX di antara <code className="font-mono">$...$</code> (sebaris) atau <code className="font-mono">$$...$$</code> (baris baru), contoh: <code className="font-mono">$\frac{'{1}'}{'{2}'} + \sqrt{'{x}'}$</code>.
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            ) : (
              <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2 bg-emerald-50/70 border border-emerald-200/70 rounded-xl px-4 py-2.5 text-xs text-emerald-900">
                  <span>
                    Ikuti panduan kolom berikut agar butir soal Pilihan Ganda dan Esai terbaca otomatis dari file <strong>.xlsx</strong>, <strong>.xls</strong>, atau <strong>.csv</strong>.
                  </span>
                  <button
                    type="button"
                    onClick={handleDownloadSoalTemplate}
                    className="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 bg-white hover:bg-indigo-50 border border-indigo-200 px-3 py-1.5 rounded-lg transition-colors cursor-pointer shrink-0"
                  >
                    <Download className="w-3.5 h-3.5" /> Unduh Template (.xlsx)
                  </button>
                </div>

                <ol className="grid sm:grid-cols-3 gap-2.5 text-xs">
                  <li className="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600">
                    <span className="font-bold text-indigo-700 block mb-0.5">1. Unduh Template</span>
                    Klik tombol <strong>Template Excel</strong> untuk mengunduh file berformat kolom standar beserta contoh soal PG &amp; Esai.
                  </li>
                  <li className="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600">
                    <span className="font-bold text-indigo-700 block mb-0.5">2. Isi Data Soal</span>
                    Isi pada sheet <strong>Template Soal</strong>. Jangan ubah nama header di baris pertama agar pemetaan kolom akurat.
                  </li>
                  <li className="bg-white rounded-xl p-3 border border-slate-200/70 text-slate-600">
                    <span className="font-bold text-indigo-700 block mb-0.5">3. Unggah &amp; Impor</span>
                    Klik tombol <strong>Impor Excel</strong> lalu pilih file <code className="font-mono">.xlsx</code> / <code className="font-mono">.xls</code> / <code className="font-mono">.csv</code>.
                  </li>
                </ol>

                <div className="overflow-x-auto bg-white rounded-xl border border-slate-200/70">
                  <table className="w-full text-xs text-left">
                    <thead className="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200/70">
                      <tr>
                        <th className="px-3.5 py-2.5">Nama Kolom</th>
                        <th className="px-3.5 py-2.5">Ketentuan</th>
                        <th className="px-3.5 py-2.5">Cara Pengisian Data</th>
                        <th className="px-3.5 py-2.5">Contoh Isian</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 text-slate-600">
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">No Soal</td>
                        <td className="px-3.5 py-2 text-slate-500">Opsional</td>
                        <td className="px-3.5 py-2">Isi angka urut soal atau kosongkan untuk penomoran otomatis.</td>
                        <td className="px-3.5 py-2 font-mono">1</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Jenis Soal</td>
                        <td className="px-3.5 py-2 font-semibold text-rose-600">Wajib</td>
                        <td className="px-3.5 py-2">
                          Isi <code className="font-mono bg-slate-100 px-1 rounded">PG</code> atau <code className="font-mono bg-slate-100 px-1 rounded">1</code> untuk Pilihan Ganda; <code className="font-mono bg-slate-100 px-1 rounded">ESAI</code> atau <code className="font-mono bg-slate-100 px-1 rounded">2</code> untuk Esai.
                        </td>
                        <td className="px-3.5 py-2 font-mono">PG</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Pertanyaan</td>
                        <td className="px-3.5 py-2 font-semibold text-rose-600">Wajib</td>
                        <td className="px-3.5 py-2">Isi naskah soal secara lengkap (baris tanpa teks pertanyaan akan dilewati).</td>
                        <td className="px-3.5 py-2">Ibukota Jawa Timur adalah...</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Opsi A &ndash; Opsi E</td>
                        <td className="px-3.5 py-2 font-semibold text-amber-700">Wajib (PG)</td>
                        <td className="px-3.5 py-2">Isi pilihan jawaban (Opsi E boleh kosong jika hanya 4 pilihan A&ndash;D). Kosongkan untuk Esai.</td>
                        <td className="px-3.5 py-2">Surabaya</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Kunci Jawaban</td>
                        <td className="px-3.5 py-2 font-semibold text-amber-700">Wajib (PG)</td>
                        <td className="px-3.5 py-2">
                          Isi huruf <code className="font-mono bg-slate-100 px-1 rounded">A</code>&ndash;<code className="font-mono bg-slate-100 px-1 rounded">E</code> atau angka <code className="font-mono bg-slate-100 px-1 rounded">1</code>&ndash;<code className="font-mono bg-slate-100 px-1 rounded">5</code> (A=1, B=2, dst.). Kosongkan untuk Esai.
                        </td>
                        <td className="px-3.5 py-2 font-mono">B</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Pengacakan Soal</td>
                        <td className="px-3.5 py-2 text-slate-500">Opsional</td>
                        <td className="px-3.5 py-2">
                          Isi <code className="font-mono bg-slate-100 px-1 rounded">A</code> (Acak, default) atau <code className="font-mono bg-slate-100 px-1 rounded">T</code> (Urutan Tetap).
                        </td>
                        <td className="px-3.5 py-2 font-mono">A</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Acak Opsi</td>
                        <td className="px-3.5 py-2 text-slate-500">Opsional</td>
                        <td className="px-3.5 py-2">
                          Isi <code className="font-mono bg-slate-100 px-1 rounded">Y</code> (Acak opsi PG, default) atau <code className="font-mono bg-slate-100 px-1 rounded">T</code> (Tidak acak).
                        </td>
                        <td className="px-3.5 py-2 font-mono">Y</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Gambar Soal / Gambar A&ndash;E</td>
                        <td className="px-3.5 py-2 text-slate-500">Opsional</td>
                        <td className="px-3.5 py-2">Isi URL gambar atau upload gambar langsung di form Tambah/Edit Soal (tersimpan di Google Drive aplikasi utama).</td>
                        <td className="px-3.5 py-2 font-mono">https://...</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Audio / Video Soal</td>
                        <td className="px-3.5 py-2 text-slate-500">Opsional</td>
                        <td className="px-3.5 py-2">Isi nama file atau URL media pendukung jika soal menyertakan lampiran media.</td>
                        <td className="px-3.5 py-2 font-mono">audio1.mp3</td>
                      </tr>
                      <tr>
                        <td className="px-3.5 py-2 font-mono font-semibold text-slate-800">Rumus Matematika</td>
                        <td className="px-3.5 py-2 text-slate-500">Opsional</td>
                        <td className="px-3.5 py-2">
                          Pada kolom Pertanyaan atau Opsi A&ndash;E, bungkus rumus LaTeX dengan <code className="font-mono bg-slate-100 px-1 rounded">$...$</code> atau <code className="font-mono bg-slate-100 px-1 rounded">$$...$$</code> agar tampil sebagai equation.
                        </td>
                        <td className="px-3.5 py-2 font-mono">$\frac{'{a}'}{'{b}'}$</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            )}
          </div>
        )}

        {soalList.length > 0 && (
          <div className="bg-white rounded-2xl shadow-sm p-3.5 md:p-4 flex flex-wrap items-center justify-between gap-3 cbt-fade-up cbt-stagger-2">
            <div className="relative flex-1 min-w-[220px] max-w-md">
              <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                type="text"
                value={soalSearch}
                onChange={(e) => setSoalSearch(e.target.value)}
                placeholder="Cari teks pertanyaan atau opsi jawaban..."
                className="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 rounded-xl pl-9 pr-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 outline-none transition-colors"
              />
            </div>
            <div className="flex flex-wrap items-center gap-2.5">
              <div className="flex items-center gap-1 p-1 bg-slate-100 rounded-xl">
                <button
                  type="button"
                  onClick={() => setSoalFilterJenis('all')}
                  className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums ${
                    soalFilterJenis === 'all'
                      ? 'bg-white text-indigo-700 shadow-xs'
                      : 'text-slate-600 hover:text-slate-900'
                  }`}
                >
                  Semua ({soalList.length})
                </button>
                <button
                  type="button"
                  onClick={() => setSoalFilterJenis('1')}
                  className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums ${
                    soalFilterJenis === '1'
                      ? 'bg-white text-sky-700 shadow-xs'
                      : 'text-slate-600 hover:text-slate-900'
                  }`}
                >
                  Pilihan Ganda ({pgCount})
                </button>
                <button
                  type="button"
                  onClick={() => setSoalFilterJenis('2')}
                  className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums ${
                    soalFilterJenis === '2'
                      ? 'bg-white text-amber-700 shadow-xs'
                      : 'text-slate-600 hover:text-slate-900'
                  }`}
                >
                  Isian / Esai ({esaiCount})
                </button>
              </div>
              <span className="text-xs font-medium text-slate-500 tabular-nums whitespace-nowrap">
                <strong className="text-slate-800">{filteredSoalList.length}</strong> / {soalList.length}
              </span>
            </div>
          </div>
        )}

        {soalList.length === 0 ? (
          <div className="bg-white rounded-2xl shadow-sm overflow-hidden cbt-fade-up">
            <div className="h-1 bg-gradient-to-r from-indigo-500 via-sky-500 to-teal-500" />
            <div className="px-6 py-12 text-center space-y-2.5">
              <div className="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-sky-600 text-white mx-auto flex items-center justify-center shadow-sm">
                <BookOpen className="w-6 h-6" />
              </div>
              <p className="text-sm font-bold text-slate-800">Paket soal ini belum memiliki butir pertanyaan.</p>
              <p className="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
                Klik <strong>Tambah Butir Soal</strong>, <strong>Impor Dokumen</strong>, atau <strong>Impor Excel</strong> di atas untuk mengisi soal ke paket ini.
              </p>
            </div>
          </div>
        ) : filteredSoalList.length === 0 ? (
          <div className="bg-white rounded-2xl shadow-sm px-6 py-10 text-center space-y-3">
            <p className="text-sm font-semibold text-slate-700">Tidak ada butir soal yang cocok dengan filter.</p>
            <button
              type="button"
              onClick={() => {
                setSoalSearch('');
                setSoalFilterJenis('all');
              }}
              className="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3.5 py-1.5 rounded-xl transition-colors cursor-pointer"
            >
              <RotateCcw className="w-3.5 h-3.5" /> Reset Filter
            </button>
          </div>
        ) : (
          <div className="space-y-3.5 cbt-fade-up cbt-stagger-3">
            {filteredSoalList.map((s) => {
              const isPg = Number(s.XJenisSoal || 1) === 1;
              return (
                <div
                  key={s.Urut}
                  className="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:shadow-md"
                >
                  <div
                    className={`h-1 bg-gradient-to-r ${
                      isPg
                        ? 'from-indigo-500 via-sky-500 to-teal-500'
                        : 'from-amber-500 via-orange-500 to-rose-500'
                    }`}
                  />
                  <div className="px-4 py-3 bg-slate-50/75 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                    <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs">
                      <span
                        className={`inline-flex items-center justify-center px-2.5 py-1 rounded-lg font-mono font-bold text-white tabular-nums shadow-2xs ${
                          isPg
                            ? 'bg-gradient-to-br from-indigo-600 to-violet-600'
                            : 'bg-gradient-to-br from-amber-500 to-orange-600'
                        }`}
                      >
                        No. {s.XNomerSoal}
                      </span>
                      <span className={`font-bold ${isPg ? 'text-indigo-900' : 'text-amber-900'}`}>
                        {isPg ? 'Pilihan Ganda' : 'Esai / Isian'}
                      </span>
                      <span className="text-slate-300" aria-hidden="true">&middot;</span>
                      <span className="text-slate-600">{s.XAcakSoal === 'A' ? 'Acak' : 'Urutan Tetap'}</span>
                      {isPg && (
                        <>
                          <span className="text-slate-300" aria-hidden="true">&middot;</span>
                          <span className="font-bold text-emerald-700">
                            Kunci Opsi {String.fromCharCode(64 + Number(s.XKunciJawaban || 1))} ({s.XKunciJawaban})
                          </span>
                          <span className="text-slate-300" aria-hidden="true">&middot;</span>
                          <span className={`font-medium ${s.XAcakOpsi === 'T' ? 'text-amber-700' : 'text-teal-700'}`}>
                            {s.XAcakOpsi === 'T' ? 'Opsi Tetap' : 'Opsi Acak'}
                          </span>
                        </>
                      )}
                    </div>
                    <div className="flex items-center gap-1.5 shrink-0">
                      <button
                        type="button"
                        onClick={() => {
                          setSoalFormError('');
                          setEditingSoal({
                            ...s,
                            XAcakOpsi: s.XAcakOpsi === 'T' ? 'T' : 'Y',
                          });
                        }}
                        className="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 bg-white hover:bg-indigo-50 border border-indigo-200/80 rounded-lg transition-colors cursor-pointer"
                        title="Edit soal"
                      >
                        <Edit3 className="w-3.5 h-3.5" /> Edit
                      </button>
                      <button
                        type="button"
                        disabled={!isCurrentActorAdmin()}
                        aria-disabled={!isCurrentActorAdmin()}
                        onClick={() => {
                          if (!isCurrentActorAdmin()) return;
                          setDeleteConfirm({
                            title: 'Hapus Butir Soal',
                            itemName: `Soal No. ${s.XNomerSoal ?? ''} (${s.XJenisSoal === 2 ? 'Esai' : 'Pilihan Ganda'})`,
                            message: 'Apakah Anda yakin ingin menghapus butir soal ini dari paket bank soal?',
                            onConfirm: async () => {
                              await handleDeleteSoal(s.Urut);
                            },
                          });
                        }}
                        className={`p-1.5 rounded-lg transition-colors ${
                          !isCurrentActorAdmin()
                            ? 'text-slate-400 bg-slate-100 border border-slate-200 cursor-not-allowed opacity-75'
                            : 'text-slate-400 hover:text-rose-600 hover:bg-rose-50 cursor-pointer'
                        }`}
                        title={!isCurrentActorAdmin() ? ADMIN_DELETE_LOCK_TITLE : 'Hapus soal'}
                        aria-label={!isCurrentActorAdmin() ? ADMIN_DELETE_LOCK_TITLE : 'Hapus soal'}
                      >
                        {!isCurrentActorAdmin() ? <Lock className="w-4 h-4" /> : <Trash2 className="w-4 h-4" />}
                      </button>
                    </div>
                  </div>

                  <div className="p-4 md:p-5">
                    <div className="text-sm text-slate-900 leading-relaxed whitespace-pre-wrap">
                      <MathText text={s.XTanya} />
                    </div>
                    {s.XGambarTanya && (
                      <div className="mt-3">
                        {isPreviewableImageUrl(resolveMediaAssetUrl(s.XGambarTanya)) ? (
                          <img
                            src={resolveMediaAssetUrl(s.XGambarTanya)}
                            alt={`Gambar soal ${s.XNomerSoal}`}
                            referrerPolicy="no-referrer"
                            className="max-h-40 max-w-full rounded-xl border border-slate-200 bg-white object-contain"
                          />
                        ) : (
                          <span className="inline-flex items-center gap-1.5 text-xs bg-sky-50 border border-sky-200 text-sky-800 px-2.5 py-1 rounded-lg font-mono">
                            {s.XGambarTanya}
                          </span>
                        )}
                      </div>
                    )}
                    {isPg && (
                      <div className="grid sm:grid-cols-2 gap-2.5 mt-3.5 text-xs">
                        {[1, 2, 3, 4, 5].map((n) => {
                          const txt = (s as any)[`XJawab${n}`];
                          const img = (s as any)[`XGambarJawab${n}`];
                          if (!txt && !img) return null;
                          const isKey = String(s.XKunciJawaban) === String(n);
                          return (
                            <div
                              key={n}
                              className={`flex flex-col gap-1.5 px-3 py-2.5 rounded-xl border transition-colors ${
                                isKey
                                  ? 'bg-emerald-50/90 border-emerald-200 text-emerald-900 font-semibold'
                                  : 'bg-slate-50/80 border-slate-200/70 text-slate-700'
                              }`}
                            >
                              <span className="leading-relaxed flex items-start gap-1.5">
                                <span
                                  className={`font-mono font-bold shrink-0 ${
                                    isKey ? 'text-emerald-700' : 'text-indigo-700'
                                  }`}
                                >
                                  {String.fromCharCode(64 + n)}.
                                </span>
                                <span className="flex-1">
                                  {txt ? <MathText text={txt} /> : img ? '(Lampiran gambar)' : ''}
                                </span>
                                {isKey && <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5" />}
                              </span>
                              {img &&
                                (isPreviewableImageUrl(resolveMediaAssetUrl(img)) ? (
                                  <img
                                    src={resolveMediaAssetUrl(img)}
                                    alt={`Gambar opsi ${String.fromCharCode(64 + n)}`}
                                    referrerPolicy="no-referrer"
                                    className="max-h-24 max-w-[200px] rounded-lg border border-slate-200 bg-white object-contain"
                                  />
                                ) : (
                                  <span className="font-mono text-[11px] text-sky-700">{img}</span>
                                ))}
                            </div>
                          );
                        })}
                      </div>
                    )}
                  </div>
                </div>
              );
            })}
          </div>
        )}

        {/* Add/Edit Question Modal */}
        {editingSoal && (
          <div className="fixed inset-0 bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4 z-50">
            <form
              onSubmit={handleSaveSoal}
              className="bg-white rounded-2xl shadow-xl max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden"
            >
              <div className="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 className="font-bold text-base text-slate-900 font-display">
                  {editingSoal.Urut ? `Edit Soal No. ${editingSoal.XNomerSoal}` : 'Tambah Butir Soal Baru'}
                </h3>
                <button
                  type="button"
                  onClick={() => {
                    setSoalFormError('');
                    setEditingSoal(null);
                  }}
                  className="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
              <div className="p-6 space-y-4 overflow-y-auto flex-1">
                {soalFormError && (
                  <div className="rounded-xl px-4 py-2.5 text-xs font-medium bg-rose-50 border border-rose-200 text-rose-700 flex items-center gap-2">
                    <AlertCircle className="w-4 h-4 shrink-0" />
                    <span>{soalFormError}</span>
                  </div>
                )}
                {selectedTypeIsFull && (
                  <div className="rounded-xl px-4 py-2.5 text-xs font-medium bg-amber-50 border border-amber-200 text-amber-800 flex items-center gap-2">
                    <AlertCircle className="w-4 h-4 shrink-0" />
                    <span>
                      Batas soal {editingJenis === 1 ? `PG (${pgCount}/${pgLimit})` : `Isian (${esaiCount}/${esaiLimit})`} sudah tercapai pada paket ini. Pilih jenis soal lain atau ubah batas paket.
                    </span>
                  </div>
                )}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                  <div>
                    <label className={labelCls}>Jenis Soal</label>
                    <select
                      value={editingSoal.XJenisSoal || 1}
                      onChange={(e) => {
                        setSoalFormError('');
                        setEditingSoal({ ...editingSoal, XJenisSoal: Number(e.target.value) });
                      }}
                      className={inputCls}
                    >
                      <option value={1}>Pilihan Ganda</option>
                      <option value={2}>Esai / Uraian</option>
                    </select>
                  </div>
                  <div>
                    <label className={labelCls}>Pengacakan Soal</label>
                    <select
                      value={editingSoal.XAcakSoal || 'A'}
                      onChange={(e) => setEditingSoal({ ...editingSoal, XAcakSoal: e.target.value as 'A' | 'T' })}
                      className={inputCls}
                    >
                      <option value="A">Acak</option>
                      <option value="T">Urutan Tetap</option>
                    </select>
                  </div>
                  <div>
                    <label className={labelCls}>Acak Opsi &amp; Kunci</label>
                    <select
                      value={editingSoal.XAcakOpsi === 'T' ? 'T' : 'Y'}
                      onChange={(e) =>
                        setEditingSoal({ ...editingSoal, XAcakOpsi: e.target.value === 'T' ? 'T' : 'Y' })
                      }
                      disabled={editingJenis === 2}
                      className={`${inputCls} disabled:opacity-60 disabled:cursor-not-allowed`}
                    >
                      <option value="Y">Acak</option>
                      <option value="T">Tidak Diacak (Tetap)</option>
                    </select>
                  </div>
                  <div>
                    <label className={labelCls}>Kunci Jawaban</label>
                    <select
                      value={editingSoal.XKunciJawaban || '1'}
                      onChange={(e) => setEditingSoal({ ...editingSoal, XKunciJawaban: e.target.value })}
                      disabled={editingJenis === 2}
                      className={`${inputCls} disabled:opacity-60 disabled:cursor-not-allowed`}
                    >
                      <option value="1">Opsi 1 (A)</option>
                      <option value="2">Opsi 2 (B)</option>
                      <option value="3">Opsi 3 (C)</option>
                      <option value="4">Opsi 4 (D)</option>
                      <option value="5">Opsi 5 (E)</option>
                    </select>
                  </div>
                </div>
                <div className="space-y-2">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <label className="text-xs font-medium text-slate-600">Teks Pertanyaan</label>
                    <button
                      type="button"
                      onClick={() =>
                        setMathTarget({
                          field: 'XTanya',
                          label: editingSoal.Urut
                            ? `Pertanyaan Soal No. ${editingSoal.XNomerSoal}`
                            : 'Teks Pertanyaan',
                        })
                      }
                      className="inline-flex items-center gap-1.5 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
                    >
                      <Sigma className="w-3.5 h-3.5" /> Sisipkan Rumus (Equation)
                    </button>
                  </div>
                  <textarea
                    ref={questionRef}
                    rows={4}
                    value={editingSoal.XTanya || ''}
                    onChange={(e) => setEditingSoal({ ...editingSoal, XTanya: e.target.value })}
                    placeholder="Tuliskan pertanyaan... Gunakan tombol Sisipkan Rumus atau tulis $...$ untuk rumus matematika."
                    className={inputCls}
                    required
                  />
                  {hasMathFormula(editingSoal.XTanya) && (
                    <div className="bg-indigo-50/50 border border-indigo-200/80 rounded-xl px-4 py-3 space-y-1">
                      <div className="text-[11px] font-semibold text-indigo-700">
                        Pratinjau Tampilan Soal (Equation)
                      </div>
                      <div className="text-sm text-slate-900 leading-relaxed whitespace-pre-wrap">
                        <MathText text={editingSoal.XTanya} />
                      </div>
                    </div>
                  )}
                </div>

                <CbtImageInput
                  label="Gambar Soal (masuk ke Google Drive aplikasi utama)"
                  value={editingSoal.XGambarTanya || ''}
                  onChange={(url) => setEditingSoal((prev) => (prev ? { ...prev, XGambarTanya: url } : prev))}
                  filePrefix={`cbt_${selectedKode}_soal_${editingSoal.XNomerSoal || 'baru'}`}
                  onUploaded={onRefresh}
                />

                {(editingSoal.XJenisSoal || 1) === 1 && (
                  <div className="space-y-3">
                    <div className="text-xs font-bold text-slate-700 pt-1">
                      Pilihan Jawaban, Rumus &amp; Gambar Opsi A&ndash;E
                    </div>
                    <div className="grid sm:grid-cols-2 gap-3">
                      {[1, 2, 3, 4, 5].map((n) => {
                        const letter = String.fromCharCode(64 + n);
                        const fieldKey = `XJawab${n}` as
                          | 'XJawab1'
                          | 'XJawab2'
                          | 'XJawab3'
                          | 'XJawab4'
                          | 'XJawab5';
                        const optVal = String((editingSoal as any)[fieldKey] || '');
                        return (
                          <div
                            key={n}
                            className="bg-slate-50/70 border border-slate-200/80 rounded-xl p-3.5 space-y-2.5"
                          >
                            <div className="space-y-1.5">
                              <div className="flex items-center justify-between gap-2">
                                <label className="text-xs font-medium text-slate-600">
                                  Opsi {letter} ({n})
                                </label>
                                <button
                                  type="button"
                                  onClick={() =>
                                    setMathTarget({ field: fieldKey, label: `Opsi ${letter}` })
                                  }
                                  className="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 px-2 py-1 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
                                  title={`Sisipkan rumus matematika ke Opsi ${letter}`}
                                >
                                  <Sigma className="w-3 h-3" /> Rumus
                                </button>
                              </div>
                              <input
                                ref={(el) => {
                                  optionRefs.current[n] = el;
                                }}
                                type="text"
                                value={optVal}
                                onChange={(e) =>
                                  setEditingSoal({ ...editingSoal, [fieldKey]: e.target.value })
                                }
                                placeholder={`Jawaban opsi ${letter} (mendukung rumus $...$)`}
                                className={`${inputCls} bg-white`}
                              />
                              {hasMathFormula(optVal) && (
                                <div className="bg-white border border-indigo-200/80 rounded-lg px-2.5 py-1.5 text-xs text-slate-900 overflow-x-auto">
                                  <MathText text={optVal} />
                                </div>
                              )}
                            </div>
                            <CbtImageInput
                              label={`Gambar Opsi ${letter}`}
                              value={(editingSoal as any)[`XGambarJawab${n}`] || ''}
                              onChange={(url) =>
                                setEditingSoal((prev) =>
                                  prev ? { ...prev, [`XGambarJawab${n}`]: url } : prev
                                )
                              }
                              filePrefix={`cbt_${selectedKode}_opsi${letter}`}
                              compact
                              onUploaded={onRefresh}
                            />
                          </div>
                        );
                      })}
                    </div>
                  </div>
                )}
              </div>
              <div className="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex justify-end gap-2.5">
                <button
                  type="button"
                  onClick={() => {
                    setSoalFormError('');
                    setEditingSoal(null);
                  }}
                  className="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200/70 rounded-xl transition-colors cursor-pointer"
                >
                  Batal
                </button>
                <button type="submit" className={primaryBtnCls}>
                  Simpan Soal
                </button>
              </div>
            </form>
          </div>
        )}

        <MathEquationModal
          open={Boolean(mathTarget)}
          targetLabel={mathTarget?.label || ''}
          onClose={() => setMathTarget(null)}
          onInsert={insertFormulaIntoTarget}
        />

        {renderPaketLimitsModal()}
        {renderDeleteModal()}
        {simulasiTarget && (
          <CbtExamSimulationModal
            paket={simulasiTarget.paket}
            mapelName={simulasiTarget.mapelName}
            soalList={simulasiTarget.soal}
            onClose={() => setSimulasiTarget(null)}
          />
        )}
      </div>
    );
  }

  // DAFTAR PAKET SOAL
  const totalPgAll = paketsoal.reduce((acc, p) => acc + Number(p.XPilGanda || 0), 0);
  const totalEsaiAll = paketsoal.reduce((acc, p) => acc + Number(p.XEsai || 0), 0);
  const activePaketCount = paketsoal.filter((p) => (p.XStatusSoal || 'Y') === 'Y').length;
  const uniqueMapelCount = new Set(paketsoal.map((p) => p.XKodeMapel).filter(Boolean)).size;

  const filteredPaketSoal = paketsoal.filter((p) => {
    const isAktif = (p.XStatusSoal || 'Y') === 'Y';
    if (paketFilterStatus === 'active' && !isAktif) return false;
    if (paketFilterStatus === 'inactive' && isAktif) return false;
    if (paketFilterMapel !== 'ALL' && p.XKodeMapel !== paketFilterMapel) return false;
    const q = paketSearch.trim().toLowerCase();
    if (!q) return true;
    const mapelNama = mapel.find((m) => m.XKodeMapel === p.XKodeMapel)?.XNamaMapel || '';
    return [p.XKodeSoal, p.XPaketSoal, p.XKodeMapel, mapelNama, p.XKodeKelas]
      .filter(Boolean)
      .join(' ')
      .toLowerCase()
      .includes(q);
  });

  const paketCardThemes = [
    {
      topBar: 'from-indigo-500 via-violet-500 to-purple-500',
      icon: 'from-indigo-500 to-violet-600',
      code: 'text-indigo-700',
      btn: 'from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700',
      pgBar: 'from-indigo-500 to-violet-500',
      esaiBar: 'from-emerald-500 to-teal-500',
    },
    {
      topBar: 'from-emerald-500 via-teal-500 to-cyan-500',
      icon: 'from-emerald-500 to-teal-600',
      code: 'text-emerald-700',
      btn: 'from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700',
      pgBar: 'from-emerald-500 to-teal-500',
      esaiBar: 'from-sky-500 to-indigo-500',
    },
    {
      topBar: 'from-amber-500 via-orange-500 to-rose-500',
      icon: 'from-amber-500 to-orange-600',
      code: 'text-amber-700',
      btn: 'from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700',
      pgBar: 'from-amber-500 to-orange-500',
      esaiBar: 'from-violet-500 to-purple-500',
    },
    {
      topBar: 'from-sky-500 via-blue-500 to-indigo-500',
      icon: 'from-sky-500 to-blue-600',
      code: 'text-sky-700',
      btn: 'from-sky-600 to-blue-600 hover:from-sky-700 hover:to-blue-700',
      pgBar: 'from-sky-500 to-blue-500',
      esaiBar: 'from-amber-500 to-orange-500',
    },
  ];

  const pgHasCount = paketsoal.filter((p) => Number(p.XPilGanda || 0) > 0).length;
  const esaiHasCount = paketsoal.filter((p) => Number(p.XEsai || 0) > 0).length;
  const totalAllQuestions = totalPgAll + totalEsaiAll;
  const activePct =
    paketsoal.length > 0 ? Math.max(12, Math.round((activePaketCount / paketsoal.length) * 100)) : 12;
  const pgSharePct =
    totalAllQuestions > 0 ? Math.max(10, Math.round((totalPgAll / totalAllQuestions) * 100)) : 12;
  const esaiSharePct =
    totalAllQuestions > 0 ? Math.max(10, Math.round((totalEsaiAll / totalAllQuestions) * 100)) : 12;

  return (
    <div className="space-y-4">
      {/* Animated Vibrant Hero Banner */}
      <div className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-violet-600 to-sky-500 cbt-animated-gradient text-white px-5 py-5 md:px-6 md:py-6 shadow-lg shadow-indigo-900/15 cbt-fade-up">
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -top-16 -right-12 w-64 h-64 rounded-full bg-cyan-300/25 blur-3xl cbt-float-orb"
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
            <BookOpen className="w-6 h-6 text-white" />
          </div>
          <div className="min-w-0 space-y-1.5">
            <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs font-semibold text-indigo-100">
              <span>Manajemen Bank Soal CBT</span>
              <span aria-hidden="true" className="text-white/40">&middot;</span>
              <span className="font-mono tabular-nums text-white">{paketsoal.length} paket soal</span>
              <span aria-hidden="true" className="text-white/40">&middot;</span>
              <span className="font-mono tabular-nums">{totalPgAll} PG</span>
              <span aria-hidden="true" className="text-white/40">&middot;</span>
              <span className="font-mono tabular-nums">{totalEsaiAll} Isian</span>
              <span aria-hidden="true" className="text-white/40">&middot;</span>
              <span className="font-mono tabular-nums">{uniqueMapelCount} mapel</span>
            </div>
            <h3 className="text-xl md:text-2xl font-extrabold tracking-tight font-display text-white">
              Bank Soal &amp; Manajemen Paket
            </h3>
            <p className="text-xs md:text-sm text-indigo-50/95 leading-relaxed">
              Buat paket soal per mata pelajaran dan kelas sasaran, atur batas soal serta bobot penilaian PG/Isian, dan uji tampilan siswa lewat Simulasi Ujian.
            </p>
            <div className="pt-2 flex flex-wrap items-center gap-2">
              <button
                type="button"
                onClick={() => {
                  setShowCreatePaket(true);
                  window.requestAnimationFrame(() => createKodeInputRef.current?.focus());
                }}
                className="inline-flex items-center justify-center gap-1.5 bg-white hover:bg-indigo-50 text-indigo-800 text-xs font-bold px-4 py-2 rounded-xl shadow-sm transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Plus className="w-4 h-4" />
                <span>Buat Paket Baru</span>
              </button>
              <button
                type="button"
                onClick={() => setPaketFilterStatus((prev) => (prev === 'active' ? 'all' : 'active'))}
                className="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/25 rounded-xl backdrop-blur-xs transition-all duration-150 hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer tabular-nums"
              >
                <Layers className="w-3.5 h-3.5" />
                <span>{paketFilterStatus === 'active' ? 'Tampilkan Semua Paket' : `Paket Aktif (${activePaketCount})`}</span>
              </button>
            </div>
          </div>
        </div>
      </div>

      {/* 4-Card Jewel-Toned Animated KPI Strip */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <button
          type="button"
          onClick={() => setPaketFilterStatus('all')}
          className="group text-left bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cursor-pointer cbt-fade-up cbt-stagger-1"
        >
          <div className="h-1 bg-gradient-to-r from-indigo-500 to-violet-500" />
          <div className="p-4 space-y-2.5">
            <div className="flex items-center justify-between gap-2">
              <span className="text-xs font-semibold text-slate-500">Paket Bank Soal</span>
              <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center shrink-0 shadow-xs transition-transform duration-200 group-hover:scale-105">
                <Layers className="w-4 h-4 text-white" />
              </div>
            </div>
            <div className="text-2xl font-extrabold text-slate-900 tracking-tight tabular-nums leading-none">
              {paketsoal.length}
            </div>
            <div className="space-y-1">
              <div className="h-1.5 rounded-full bg-indigo-100 overflow-hidden">
                <div
                  className="h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 cbt-bar-grow"
                  style={{ width: `${activePct}%` }}
                />
              </div>
              <div className="text-[11px] font-medium text-slate-500 tabular-nums">
                {activePaketCount} aktif <span aria-hidden="true">&middot;</span> {paketsoal.length - activePaketCount} nonaktif
              </div>
            </div>
          </div>
        </button>

        <div className="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-2">
          <div className="h-1 bg-gradient-to-r from-sky-500 to-blue-600" />
          <div className="p-4 space-y-2.5">
            <div className="flex items-center justify-between gap-2">
              <span className="text-xs font-semibold text-slate-500">Soal Pilihan Ganda</span>
              <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 flex items-center justify-center shrink-0 shadow-xs">
                <ListChecks className="w-4 h-4 text-white" />
              </div>
            </div>
            <div className="text-2xl font-extrabold text-sky-700 tracking-tight tabular-nums leading-none">
              {totalPgAll}
            </div>
            <div className="space-y-1">
              <div className="h-1.5 rounded-full bg-sky-100 overflow-hidden">
                <div
                  className="h-full rounded-full bg-gradient-to-r from-sky-500 to-blue-600 cbt-bar-grow"
                  style={{ width: `${pgSharePct}%` }}
                />
              </div>
              <div className="text-[11px] font-medium text-slate-500 tabular-nums">
                Tersedia pada {pgHasCount} paket
              </div>
            </div>
          </div>
        </div>

        <div className="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-3">
          <div className="h-1 bg-gradient-to-r from-amber-500 to-orange-500" />
          <div className="p-4 space-y-2.5">
            <div className="flex items-center justify-between gap-2">
              <span className="text-xs font-semibold text-slate-500">Soal Isian / Esai</span>
              <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 flex items-center justify-center shrink-0 shadow-xs">
                <PenLine className="w-4 h-4 text-white" />
              </div>
            </div>
            <div className="text-2xl font-extrabold text-amber-600 tracking-tight tabular-nums leading-none">
              {totalEsaiAll}
            </div>
            <div className="space-y-1">
              <div className="h-1.5 rounded-full bg-amber-100 overflow-hidden">
                <div
                  className="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 cbt-bar-grow"
                  style={{ width: `${esaiSharePct}%` }}
                />
              </div>
              <div className="text-[11px] font-medium text-slate-500 tabular-nums">
                Tersedia pada {esaiHasCount} paket
              </div>
            </div>
          </div>
        </div>

        <div className="bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cbt-fade-up cbt-stagger-4">
          <div className="h-1 bg-gradient-to-r from-emerald-500 to-teal-500" />
          <div className="p-4 space-y-2.5">
            <div className="flex items-center justify-between gap-2">
              <span className="text-xs font-semibold text-slate-500">Total Butir Soal</span>
              <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shrink-0 shadow-xs">
                <BookOpen className="w-4 h-4 text-white" />
              </div>
            </div>
            <div className="text-2xl font-extrabold text-emerald-700 tracking-tight tabular-nums leading-none">
              {totalAllQuestions}
            </div>
            <div className="space-y-1">
              <div className="h-1.5 rounded-full bg-emerald-100 overflow-hidden">
                <div
                  className="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 cbt-bar-grow"
                  style={{ width: `${totalAllQuestions > 0 ? 100 : 12}%` }}
                />
              </div>
              <div className="text-[11px] font-medium text-slate-500 tabular-nums">
                Mencakup {uniqueMapelCount} mata pelajaran
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* Collapsible Create Paket Card */}
      <div className="bg-white rounded-2xl shadow-sm overflow-hidden cbt-fade-up cbt-stagger-2">
        <div className="h-1 bg-gradient-to-r from-violet-500 via-indigo-500 to-sky-500" />
        <div className="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
          <div className="flex items-center gap-3">
            <span className="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shadow-xs shrink-0">
              <Plus className="w-4 h-4" />
            </span>
            <div>
              <h4 className="text-sm font-bold text-slate-900 font-display">Buat Paket Bank Soal Baru</h4>
              <p className="text-xs text-slate-500">Atur identitas paket, kelas sasaran, dan batas soal PG / Isian.</p>
            </div>
          </div>
          <button
            type="button"
            onClick={() => setShowCreatePaket((v) => !v)}
            className="inline-flex items-center gap-1 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
          >
            <span>{showCreatePaket ? 'Sembunyikan' : 'Tampilkan Form'}</span>
            {showCreatePaket ? <ChevronUp className="w-3.5 h-3.5" /> : <ChevronDown className="w-3.5 h-3.5" />}
          </button>
        </div>

        {showCreatePaket && (
          <form onSubmit={handleAddPaket} className="p-5 space-y-3.5">
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 items-end">
              <div>
                <label className={labelCls}>Kode Bank Soal</label>
                <input
                  ref={createKodeInputRef}
                  type="text"
                  value={newPaket.XKodeSoal}
                  onChange={(e) => setNewPaket({ ...newPaket, XKodeSoal: e.target.value.toUpperCase() })}
                  placeholder="MTK-X-01"
                  className={`${inputCls} bg-white`}
                  required
                />
              </div>
              <div>
                <label className={labelCls}>Nama Paket Soal</label>
                <input
                  type="text"
                  value={newPaket.XPaketSoal}
                  onChange={(e) => setNewPaket({ ...newPaket, XPaketSoal: e.target.value })}
                  placeholder="STS Matematika Kelas X"
                  className={`${inputCls} bg-white`}
                  required
                />
              </div>
              <div>
                <label className={labelCls}>Mata Pelajaran</label>
                <select
                  value={newPaket.XKodeMapel}
                  onChange={(e) => setNewPaket({ ...newPaket, XKodeMapel: e.target.value })}
                  className={`${inputCls} bg-white`}
                >
                  {mapel.map((m) => (
                    <option key={m.Urut} value={m.XKodeMapel}>
                      {m.XNamaMapel}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className={labelCls}>Tingkat Kelas</label>
                <select
                  value={activePaketTingkat}
                  onChange={(e) => {
                    setPaketTingkat(e.target.value);
                    setSelectedPaketKelas([]);
                    setPaketKelasError('');
                    setPaketKelasPickerOpen(false);
                  }}
                  className={`${inputCls} bg-white`}
                  required
                >
                  {paketTingkatList.length === 0 && (
                    <option value="" disabled>
                      Belum ada tingkat
                    </option>
                  )}
                  {paketTingkatList.map((lvl) => (
                    <option key={lvl} value={lvl}>
                      {lvl}
                    </option>
                  ))}
                </select>
              </div>
              <div className="relative" ref={paketKelasPickerRef}>
                <label className={labelCls}>Kelas Sasaran</label>
                <button
                  type="button"
                  disabled={!activePaketTingkat || paketKelasOptions.length === 0}
                  onClick={() => {
                    setPaketKelasPickerOpen((open) => !open);
                    setPaketKelasError('');
                  }}
                  className={`${inputCls} bg-white flex items-center justify-between gap-2 text-left cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed ${
                    paketKelasError ? 'border-rose-400 bg-rose-50/40' : ''
                  }`}
                >
                  <span
                    className={`truncate ${
                      validSelectedPaketKelas.length === 0 ? 'text-slate-400' : 'text-slate-800 font-medium'
                    }`}
                  >
                    {validSelectedPaketKelas.length === 0
                      ? activePaketTingkat
                        ? `Pilih Kelas (${activePaketTingkat})`
                        : 'Pilih Tingkat dulu'
                      : paketKelasOptions.length > 0 &&
                          validSelectedPaketKelas.length === paketKelasOptions.length
                        ? `Semua Kelas ${activePaketTingkat} (${validSelectedPaketKelas.length})`
                        : validSelectedPaketKelas.length === 1
                          ? getKelasDisplayName(validSelectedPaketKelas[0])
                          : `${validSelectedPaketKelas.length} kelas dipilih`}
                  </span>
                  <ChevronDown
                    className={`w-4 h-4 text-slate-400 shrink-0 transition-transform ${
                      paketKelasPickerOpen ? 'rotate-180' : ''
                    }`}
                  />
                </button>

                {paketKelasPickerOpen && (
                  <div className="absolute z-40 left-0 right-0 mt-1.5 min-w-[220px] bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden">
                    {paketKelasOptions.length > 0 && (
                      <div className="flex items-center justify-between gap-2 px-3 py-2 bg-slate-50 border-b border-slate-100 text-[11px] font-semibold">
                        <button
                          type="button"
                          onClick={() => {
                            setSelectedPaketKelas(paketKelasOptions.map((k) => k.XKodeKelas));
                            setPaketKelasError('');
                          }}
                          className="text-indigo-600 hover:text-indigo-700 cursor-pointer"
                        >
                          Pilih Semua ({activePaketTingkat})
                        </button>
                        <button
                          type="button"
                          onClick={() => setSelectedPaketKelas([])}
                          className="text-slate-500 hover:text-rose-600 cursor-pointer"
                        >
                          Reset
                        </button>
                      </div>
                    )}
                    <div className="max-h-56 overflow-y-auto py-1">
                      {paketKelasOptions.length === 0 ? (
                        <div className="px-3 py-3 text-xs text-slate-400 text-center">
                          Belum ada kelas pada tingkat ini
                        </div>
                      ) : (
                        paketKelasOptions.map((k) => {
                          const checked = validSelectedPaketKelas.includes(k.XKodeKelas);
                          return (
                            <button
                              key={k.Urut}
                              type="button"
                              onClick={() => {
                                setPaketKelasError('');
                                setSelectedPaketKelas((prev) =>
                                  prev.includes(k.XKodeKelas)
                                    ? prev.filter((item) => item !== k.XKodeKelas)
                                    : [...prev, k.XKodeKelas]
                                );
                              }}
                              className={`w-full flex items-center gap-2.5 px-3 py-2 text-left text-xs transition-colors cursor-pointer ${
                                checked
                                  ? 'bg-indigo-50/70 text-indigo-800 font-semibold'
                                  : 'text-slate-700 hover:bg-slate-50'
                              }`}
                            >
                              <span
                                className={`w-4 h-4 rounded-md border flex items-center justify-center shrink-0 transition-colors ${
                                  checked
                                    ? 'bg-indigo-600 border-indigo-600 text-white'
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
              <button
                type="submit"
                className="inline-flex items-center justify-center gap-1.5 bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white text-sm font-semibold px-4 py-2 rounded-xl shadow-xs transition-all duration-200 whitespace-nowrap shrink-0 cursor-pointer"
              >
                <Plus className="w-4 h-4" /> Buat Paket
              </button>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
              <div className="bg-gradient-to-br from-amber-50/80 to-orange-50/50 border border-amber-200/80 rounded-xl p-3">
                <div className="text-[11px] font-bold text-amber-950 mb-2">
                  Batas Soal Terbuat (Maks) <span className="font-normal text-amber-800/80">&mdash; kosongkan jika tanpa batas</span>
                </div>
                <div className="grid grid-cols-2 gap-2.5">
                  <div>
                    <label className={labelCls}>PG Terbuat (Maks)</label>
                    <input
                      type="number"
                      min={0}
                      value={newPaket.XBatasPilGanda}
                      onChange={(e) => setNewPaket({ ...newPaket, XBatasPilGanda: e.target.value })}
                      placeholder="Tanpa batas"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                  <div>
                    <label className={labelCls}>Isian Terbuat (Maks)</label>
                    <input
                      type="number"
                      min={0}
                      value={newPaket.XBatasEsai}
                      onChange={(e) => setNewPaket({ ...newPaket, XBatasEsai: e.target.value })}
                      placeholder="Tanpa batas"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                </div>
              </div>

              <div className="bg-gradient-to-br from-emerald-50/80 to-teal-50/50 border border-emerald-200/80 rounded-xl p-3">
                <div className="text-[11px] font-bold text-emerald-950 mb-2">
                  Batas Soal Ditampilkan (Ujian) <span className="font-normal text-emerald-800/80">&mdash; kosongkan untuk tampil semua</span>
                </div>
                <div className="grid grid-cols-2 gap-2.5">
                  <div>
                    <label className={labelCls}>PG Ditampilkan</label>
                    <input
                      type="number"
                      min={0}
                      value={newPaket.XTampilPilGanda}
                      onChange={(e) => setNewPaket({ ...newPaket, XTampilPilGanda: e.target.value })}
                      placeholder="Semua"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                  <div>
                    <label className={labelCls}>Isian Ditampilkan</label>
                    <input
                      type="number"
                      min={0}
                      value={newPaket.XTampilEsai}
                      onChange={(e) => setNewPaket({ ...newPaket, XTampilEsai: e.target.value })}
                      placeholder="Semua"
                      className={`${inputCls} bg-white tabular-nums`}
                    />
                  </div>
                </div>
              </div>
            </div>

            {/* Bobot Penilaian PG vs Isian */}
            {(() => {
              const wPil = Math.max(0, Math.min(100, Math.round(Number(newPaket.XPersenPil) || 0)));
              const wEsai = Math.max(0, Math.min(100, Math.round(Number(newPaket.XPersenEsai) || 0)));
              const wTotal = wPil + wEsai;
              const wValid = wTotal === 100;
              const barPil = wTotal > 0 ? Math.round((wPil / wTotal) * 100) : 70;
              return (
                <div className="bg-gradient-to-r from-violet-50/80 via-indigo-50/60 to-sky-50/80 border border-violet-200/80 rounded-xl p-3 space-y-2.5">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="text-[11px] font-bold text-violet-950">
                      Bobot Penilaian (PG vs Isian) <span className="font-normal text-violet-800/80">&mdash; total wajib 100%</span>
                    </div>
                    <div className="flex flex-wrap items-center gap-1.5">
                      {BOBOT_PRESETS.map(([pVal, eVal]) => {
                        const active = wPil === pVal && wEsai === eVal;
                        return (
                          <button
                            key={`${pVal}-${eVal}`}
                            type="button"
                            onClick={() =>
                              setNewPaket({
                                ...newPaket,
                                XPersenPil: pVal,
                                XPersenEsai: eVal,
                              })
                            }
                            className={`px-2 py-0.5 rounded-lg text-[11px] font-semibold tabular-nums transition-colors cursor-pointer ${
                              active
                                ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs'
                                : 'bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 hover:text-indigo-700'
                            }`}
                          >
                            {pVal}/{eVal}
                          </button>
                        );
                      })}
                      <span
                        className={`ml-1 text-[11px] font-bold tabular-nums ${
                          wValid ? 'text-emerald-700' : 'text-rose-600'
                        }`}
                      >
                        Total: {wTotal}%
                      </span>
                    </div>
                  </div>
                  <div className="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                    <div className="sm:col-span-3">
                      <label className={labelCls}>Bobot PG (%)</label>
                      <input
                        type="number"
                        min={0}
                        max={100}
                        value={newPaket.XPersenPil}
                        onChange={(e) => {
                          const val = Math.max(0, Math.min(100, Math.round(Number(e.target.value) || 0)));
                          setNewPaket({
                            ...newPaket,
                            XPersenPil: val,
                            XPersenEsai: 100 - val,
                          });
                        }}
                        className={`${inputCls} bg-white tabular-nums font-semibold`}
                      />
                    </div>
                    <div className="sm:col-span-3">
                      <label className={labelCls}>Bobot Isian (%)</label>
                      <input
                        type="number"
                        min={0}
                        max={100}
                        value={newPaket.XPersenEsai}
                        onChange={(e) => {
                          const val = Math.max(0, Math.min(100, Math.round(Number(e.target.value) || 0)));
                          setNewPaket({
                            ...newPaket,
                            XPersenPil: 100 - val,
                            XPersenEsai: val,
                          });
                        }}
                        className={`${inputCls} bg-white tabular-nums font-semibold`}
                      />
                    </div>
                    <div className="sm:col-span-6 space-y-1.5 pt-1 sm:pt-4">
                      <div className="h-2.5 w-full rounded-full bg-slate-200/80 overflow-hidden flex">
                        <div
                          className="h-full bg-gradient-to-r from-indigo-500 to-cyan-500 transition-all duration-200"
                          style={{ width: `${barPil}%` }}
                        />
                        <div
                          className="h-full bg-gradient-to-r from-amber-400 to-orange-500 transition-all duration-200"
                          style={{ width: `${100 - barPil}%` }}
                        />
                      </div>
                      <div className="flex items-center justify-between text-[11px] font-medium tabular-nums">
                        <span className="text-indigo-700">Pilihan Ganda: {wPil}%</span>
                        <span className="text-amber-700">Isian / Esai: {wEsai}%</span>
                      </div>
                    </div>
                  </div>
                </div>
              );
            })()}

            {paketKelasError && (
              <p className="text-xs font-medium text-rose-600">{paketKelasError}</p>
            )}

            {validSelectedPaketKelas.length > 0 && (
              <div className="flex flex-wrap items-center gap-1.5">
                <span className="text-[11px] font-medium text-slate-500 mr-1">
                  Target tingkat {activePaketTingkat} ({validSelectedPaketKelas.length} kelas):
                </span>
                {validSelectedPaketKelas.map((code) => (
                  <span
                    key={code}
                    className="inline-flex items-center gap-1 bg-indigo-50 text-indigo-700 border border-indigo-200/80 px-2.5 py-0.5 rounded-lg text-xs font-medium"
                  >
                    {getKelasDisplayName(code)}
                    <button
                      type="button"
                      onClick={() =>
                        setSelectedPaketKelas((prev) => prev.filter((item) => item !== code))
                      }
                      className="text-indigo-400 hover:text-rose-600 transition-colors cursor-pointer"
                      title={`Hapus ${getKelasDisplayName(code)}`}
                    >
                      <X className="w-3 h-3" />
                    </button>
                  </span>
                ))}
              </div>
            )}
          </form>
        )}
      </div>

      {/* Search & Filter Toolbar */}
      <div className="bg-white rounded-2xl shadow-sm p-3.5 md:p-4 flex flex-wrap items-center justify-between gap-3 cbt-fade-up cbt-stagger-3">
        <div className="flex flex-wrap items-center gap-2.5 flex-1 min-w-[240px]">
          <div className="relative flex-1 min-w-[200px] max-w-sm">
            <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              type="text"
              value={paketSearch}
              onChange={(e) => setPaketSearch(e.target.value)}
              placeholder="Cari kode, nama paket, mapel, atau kelas..."
              className="w-full bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 rounded-xl pl-9 pr-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 outline-none transition-colors"
            />
          </div>
          <select
            value={paketFilterMapel}
            onChange={(e) => setPaketFilterMapel(e.target.value)}
            className="bg-slate-50 border border-slate-200 focus:border-indigo-500 rounded-xl px-3 py-2 text-xs font-medium text-slate-700 outline-none cursor-pointer"
          >
            <option value="ALL">Semua Mata Pelajaran</option>
            {mapel.map((m) => (
              <option key={m.Urut} value={m.XKodeMapel}>
                {m.XNamaMapel}
              </option>
            ))}
          </select>
        </div>

        <div className="flex flex-wrap items-center gap-2.5">
          <div className="flex items-center gap-1 p-1 bg-slate-100 rounded-xl">
            <button
              type="button"
              onClick={() => setPaketFilterStatus('all')}
              className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums ${
                paketFilterStatus === 'all'
                  ? 'bg-white text-indigo-700 shadow-xs'
                  : 'text-slate-600 hover:text-slate-900'
              }`}
            >
              Semua ({paketsoal.length})
            </button>
            <button
              type="button"
              onClick={() => setPaketFilterStatus('active')}
              className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums ${
                paketFilterStatus === 'active'
                  ? 'bg-white text-emerald-700 shadow-xs'
                  : 'text-slate-600 hover:text-slate-900'
              }`}
            >
              Aktif ({activePaketCount})
            </button>
            <button
              type="button"
              onClick={() => setPaketFilterStatus('inactive')}
              className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums ${
                paketFilterStatus === 'inactive'
                  ? 'bg-white text-slate-900 shadow-xs'
                  : 'text-slate-600 hover:text-slate-900'
              }`}
            >
              Nonaktif ({paketsoal.length - activePaketCount})
            </button>
          </div>
          <span className="text-xs font-medium text-slate-500 tabular-nums whitespace-nowrap">
            <strong className="text-slate-800">{filteredPaketSoal.length}</strong> / {paketsoal.length}
          </span>
        </div>
      </div>

      {/* Modern Paket Bank Soal Grid */}
      {paketsoal.length === 0 ? (
        <div className="bg-white rounded-2xl shadow-sm overflow-hidden cbt-fade-up">
          <div className="h-1 bg-gradient-to-r from-indigo-500 via-violet-500 to-sky-500" />
          <div className="px-6 py-12 text-center space-y-2.5">
            <div className="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white mx-auto flex items-center justify-center shadow-sm">
              <Layers className="w-6 h-6" />
            </div>
            <p className="text-sm font-bold text-slate-800">Belum ada paket bank soal terdaftar.</p>
            <p className="text-xs text-slate-500 max-w-md mx-auto">
              Gunakan formulir di atas untuk membuat paket bank soal pertama Anda.
            </p>
          </div>
        </div>
      ) : filteredPaketSoal.length === 0 ? (
        <div className="bg-white rounded-2xl shadow-sm px-6 py-10 text-center space-y-3">
          <p className="text-sm font-semibold text-slate-700">Tidak ada paket bank soal yang sesuai pencarian atau filter.</p>
          <button
            type="button"
            onClick={() => {
              setPaketSearch('');
              setPaketFilterMapel('ALL');
              setPaketFilterStatus('all');
            }}
            className="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3.5 py-1.5 rounded-xl transition-colors cursor-pointer"
          >
            <RotateCcw className="w-3.5 h-3.5" /> Reset Filter
          </button>
        </div>
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4 cbt-fade-up cbt-stagger-4">
          {filteredPaketSoal.map((p, idx) => {
            const theme = paketCardThemes[idx % paketCardThemes.length];
            const mapelName = mapel.find((m) => m.XKodeMapel === p.XKodeMapel)?.XNamaMapel || p.XKodeMapel;
            const targetList = parseTargetKelasList(p.XKodeKelas);
            const targetLabel =
              targetList.length === 0
                ? 'Semua Kelas'
                : targetList.length === 1 && targetList[0].toUpperCase() === 'ALL'
                  ? 'Semua Kelas'
                  : targetList.map(getKelasDisplayName).join(', ');
            const pgBatas = p.XBatasPilGanda ?? null;
            const esaiBatas = p.XBatasEsai ?? null;
            const pgTampil = p.XTampilPilGanda ?? null;
            const esaiTampil = p.XTampilEsai ?? null;
            const isPgFull = pgBatas !== null && p.XPilGanda >= pgBatas;
            const isEsaiFull = esaiBatas !== null && p.XEsai >= esaiBatas;
            const pgPct =
              pgBatas && pgBatas > 0
                ? Math.min(100, Math.round((p.XPilGanda / pgBatas) * 100))
                : p.XPilGanda > 0
                  ? 100
                  : 10;
            const esaiPct =
              esaiBatas && esaiBatas > 0
                ? Math.min(100, Math.round((p.XEsai / esaiBatas) * 100))
                : p.XEsai > 0
                  ? 100
                  : 10;
            const isAktif = (p.XStatusSoal || 'Y') === 'Y';
            const w = getNormalizedWeights(p.XPersenPil, p.XPersenEsai);

            return (
              <div
                key={p.Urut}
                className="group bg-white rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md flex flex-col justify-between"
              >
                <div className={`h-1.5 bg-gradient-to-r ${theme.topBar}`} />
                <div className="p-4 md:p-5 space-y-3.5 flex-1">
                  <div className="flex items-start gap-3 min-w-0">
                    <span
                      className={`w-11 h-11 rounded-2xl bg-gradient-to-br ${theme.icon} text-white shadow-xs flex items-center justify-center shrink-0 transition-transform duration-200 group-hover:scale-105`}
                    >
                      <BookOpen className="w-5 h-5" />
                    </span>
                    <div className="min-w-0 flex-1">
                      <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs">
                        <span className={`font-mono font-extrabold ${theme.code}`}>{p.XKodeSoal}</span>
                        <span className="text-slate-300" aria-hidden="true">&middot;</span>
                        <span className="font-medium text-slate-600 truncate">{mapelName}</span>
                        <span className="text-slate-300" aria-hidden="true">&middot;</span>
                        <span className={`font-semibold ${isAktif ? 'text-emerald-700' : 'text-slate-400'}`}>
                          {isAktif ? 'Aktif' : 'Nonaktif'}
                        </span>
                      </div>
                      <h4 className="font-bold text-base text-slate-900 font-display mt-0.5 truncate">
                        {p.XPaketSoal || p.XKodeSoal}
                      </h4>
                      <div className="text-xs text-slate-500 mt-0.5 truncate" title={targetLabel}>
                        Sasaran: <span className="text-slate-700 font-medium">{targetLabel}</span>
                      </div>
                    </div>
                  </div>

                  {/* PG & Isian Progress Meters */}
                  <div className="grid grid-cols-2 gap-3 pt-0.5">
                    <div className="bg-slate-50/80 rounded-xl px-3 py-2.5 border border-slate-200/60">
                      <div className="flex items-center justify-between text-[11px] mb-1">
                        <span className="font-semibold text-slate-600">Pilihan Ganda</span>
                        <span className={`font-mono font-bold tabular-nums ${isPgFull ? 'text-amber-700' : 'text-slate-900'}`}>
                          {p.XPilGanda}
                          {pgBatas !== null ? ` / ${pgBatas}` : ''}
                        </span>
                      </div>
                      <div className="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                        <div
                          className={`h-full rounded-full cbt-bar-grow bg-gradient-to-r ${
                            isPgFull ? 'from-amber-500 to-orange-500' : theme.pgBar
                          }`}
                          style={{ width: `${pgPct}%` }}
                        />
                      </div>
                      <div className="text-[11px] text-slate-500 mt-1 tabular-nums">
                        Tampil: <strong className="text-slate-700">{pgTampil !== null ? pgTampil : 'Semua'}</strong>
                      </div>
                    </div>

                    <div className="bg-slate-50/80 rounded-xl px-3 py-2.5 border border-slate-200/60">
                      <div className="flex items-center justify-between text-[11px] mb-1">
                        <span className="font-semibold text-slate-600">Isian / Esai</span>
                        <span className={`font-mono font-bold tabular-nums ${isEsaiFull ? 'text-amber-700' : 'text-slate-900'}`}>
                          {p.XEsai}
                          {esaiBatas !== null ? ` / ${esaiBatas}` : ''}
                        </span>
                      </div>
                      <div className="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                        <div
                          className={`h-full rounded-full cbt-bar-grow bg-gradient-to-r ${
                            isEsaiFull ? 'from-amber-500 to-rose-500' : theme.esaiBar
                          }`}
                          style={{ width: `${esaiPct}%` }}
                        />
                      </div>
                      <div className="text-[11px] text-slate-500 mt-1 tabular-nums">
                        Tampil: <strong className="text-slate-700">{esaiTampil !== null ? esaiTampil : 'Semua'}</strong>
                      </div>
                    </div>
                  </div>

                  {/* Bobot Penilaian PG vs Isian */}
                  <div className="bg-slate-50/80 rounded-xl px-3 py-2 border border-slate-200/60 space-y-1.5">
                    <div className="flex items-center justify-between text-[11px] gap-2">
                      <span className="font-semibold text-slate-600">Bobot Penilaian</span>
                      <span className="font-mono font-bold tabular-nums text-slate-800">
                        <span className="text-indigo-700">PG {w.pil}%</span>
                        <span className="text-slate-300 mx-1">&middot;</span>
                        <span className="text-amber-700">Isian {w.esai}%</span>
                      </span>
                    </div>
                    <div className="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden flex">
                      <div
                        className="h-full bg-gradient-to-r from-indigo-500 to-cyan-500 transition-all duration-200"
                        style={{ width: `${w.pil}%` }}
                      />
                      <div
                        className="h-full bg-gradient-to-r from-amber-400 to-orange-500 transition-all duration-200"
                        style={{ width: `${w.esai}%` }}
                      />
                    </div>
                  </div>
                </div>

                {/* Card Footer Actions */}
                <div className="px-4 md:px-5 py-3 bg-slate-50/60 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                  <div className="flex flex-wrap items-center gap-1.5">
                    <button
                      type="button"
                      onClick={() => {
                        setSoalSearch('');
                        setSoalFilterJenis('all');
                        setSelectedKode(p.XKodeSoal);
                      }}
                      className={`inline-flex items-center gap-1.5 bg-gradient-to-r ${theme.btn} text-white text-xs font-semibold px-3.5 py-2 rounded-xl shadow-xs transition-all duration-150 whitespace-nowrap shrink-0 cursor-pointer`}
                    >
                      <FolderOpen className="w-3.5 h-3.5" /> Kelola Butir Soal
                    </button>
                    <button
                      type="button"
                      disabled={loadingSimulasiKode === p.XKodeSoal}
                      onClick={() => void handleOpenSimulasi(p)}
                      className="inline-flex items-center gap-1.5 text-xs font-semibold text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200/90 px-3 py-2 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer disabled:opacity-60"
                      title="Simulasi tampilan layar ujian siswa untuk paket ini"
                    >
                      {loadingSimulasiKode === p.XKodeSoal ? (
                        <Loader2 className="w-3.5 h-3.5 animate-spin" />
                      ) : (
                        <Play className="w-3.5 h-3.5 fill-current text-teal-600" />
                      )}
                      <span>Simulasi Ujian</span>
                    </button>
                  </div>

                  <div className="flex items-center gap-1.5">
                    <button
                      type="button"
                      onClick={() => openEditPaketLimits(p)}
                      className="inline-flex items-center gap-1 text-xs font-semibold text-slate-700 bg-white hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200 px-3 py-1.5 rounded-xl transition-colors whitespace-nowrap shrink-0 cursor-pointer"
                      title="Atur batas soal & bobot penilaian PG/Isian"
                    >
                      <SlidersHorizontal className="w-3.5 h-3.5" /> Atur Batas &amp; Bobot
                    </button>
                    <button
                      type="button"
                      disabled={!isCurrentActorAdmin()}
                      aria-disabled={!isCurrentActorAdmin()}
                      onClick={() => {
                        if (!isCurrentActorAdmin()) return;
                        setDeleteConfirm({
                          title: 'Hapus Paket Bank Soal',
                          itemName: `${p.XKodeSoal} — ${p.XPaketSoal || p.XKodeMapel}`,
                          message: 'Apakah Anda yakin ingin menghapus paket bank soal ini beserta seluruh butir soal di dalamnya?',
                          warningText: 'Semua butir soal pada paket ini juga akan ikut terhapus dan tidak dapat dikembalikan.',
                          onConfirm: async () => {
                            await handleDeletePaket(p.Urut);
                          },
                        });
                      }}
                      className={`p-2 rounded-xl border transition-colors ${
                        !isCurrentActorAdmin()
                          ? 'text-slate-400 bg-slate-100 border-slate-200 cursor-not-allowed opacity-75'
                          : 'text-slate-400 hover:text-rose-600 hover:bg-rose-50 bg-white border-slate-200 cursor-pointer'
                      }`}
                      title={!isCurrentActorAdmin() ? ADMIN_DELETE_LOCK_TITLE : 'Hapus paket'}
                      aria-label={!isCurrentActorAdmin() ? ADMIN_DELETE_LOCK_TITLE : 'Hapus paket'}
                    >
                      {!isCurrentActorAdmin() ? <Lock className="w-3.5 h-3.5" /> : <Trash2 className="w-3.5 h-3.5" />}
                    </button>
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      )}
      {renderPaketLimitsModal()}
      {renderDeleteModal()}
      {simulasiTarget && (
        <CbtExamSimulationModal
          paket={simulasiTarget.paket}
          mapelName={simulasiTarget.mapelName}
          soalList={simulasiTarget.soal}
          onClose={() => setSimulasiTarget(null)}
        />
      )}
    </div>
  );
};
