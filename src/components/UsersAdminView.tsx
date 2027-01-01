import {
  Award,
  Calendar,
  CheckCircle2,
  Edit3,
  ExternalLink,
  FolderOpen,
  GraduationCap,
  ImagePlus,
  LayoutDashboard,
  Lock,
  MousePointerClick,
  Palette,
  PanelLeft,
  Plus,
  RefreshCw,
  RotateCcw,
  Save,
  Settings,
  Shield,
  SlidersHorizontal,
  Sparkles,
  Trash2,
  Type,
  UserCheck,
  Users,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { api } from '../api.ts';
import { CBT2_SUBITEMS } from '../cbt2/menuConfig.ts';
import type {
  AppIconAnimationMode,
  AppWhiteScreenAnimMode,
  ClassRoom,
  LoginAppearanceSettings,
  MediaLibraryItem,
  MenuKey,
  NavBrandIconAnimMode,
  NavBrandScreenAnimMode,
  NavBrandTextAnimMode,
  Student,
  UserAccount,
  UserRole,
} from '../types.ts';
import {
  DEFAULT_LOGIN_BG_URL,
  createDefaultLoginSettings,
  isDarkHexColor,
  normalizeLoginSettings,
  readAndResizeImageFile,
  resolveMediaAssetUrl,
} from '../utils/loginDefaults.ts';
import { ConfirmDeleteModal } from './ConfirmDeleteModal.tsx';

const WHITE_SCREEN_ANIM_OPTIONS: Array<{
  mode: AppWhiteScreenAnimMode;
  label: string;
  dot: string;
}> = [
  { mode: 'aurora', label: 'Aurora Putih', dot: 'linear-gradient(135deg, #ffffff, #bae6fd)' },
  { mode: 'pearl', label: 'Kilau Mutiara', dot: 'linear-gradient(135deg, #f8fafc, #cbd5e1)' },
  { mode: 'wave', label: 'Gelombang Salju', dot: 'linear-gradient(135deg, #ecfeff, #f5d0fe)' },
  { mode: 'frost', label: 'Kristal Putih', dot: 'linear-gradient(135deg, #ffffff, #c7d2fe)' },
  { mode: 'pulse', label: 'Denyut Sutra', dot: 'linear-gradient(135deg, #ffffff, #7dd3fc)' },
  {
    mode: 'prism',
    label: 'Prisma Pelangi',
    dot: 'linear-gradient(135deg, #ffffff, #fbcfe8 45%, #bae6fd 75%, #bbf7d0)',
  },
  {
    mode: 'sakura',
    label: 'Embun Sakura',
    dot: 'linear-gradient(135deg, #ffffff, #ffe4e6 55%, #f5d0fe)',
  },
  {
    mode: 'mint',
    label: 'Awan Mint',
    dot: 'linear-gradient(135deg, #ffffff, #d1fae5 55%, #e0f2fe)',
  },
  {
    mode: 'grid',
    label: 'Kisi Cahaya',
    dot: 'linear-gradient(135deg, #ffffff, #e0e7ff 60%, #f8fafc)',
  },
  { mode: 'solid', label: 'Putih Bersih', dot: '#ffffff' },
];

const APP_ICON_ANIMATION_OPTIONS: Array<{
  mode: AppIconAnimationMode;
  label: string;
  desc: string;
  animClass: string;
  colorful?: boolean;
}> = [
  { mode: 'float', label: 'Melayang', desc: 'Naik-turun halus', animClass: 'app-icon-anim-float' },
  { mode: 'swing', label: 'Berayun', desc: 'Ayunan lembut', animClass: 'app-icon-anim-swing' },
  { mode: 'pulse', label: 'Berdenyut', desc: 'Membesar lembut', animClass: 'app-icon-anim-pulse' },
  { mode: 'orbit', label: 'Mengorbit', desc: 'Berputar melingkar', animClass: 'app-icon-anim-orbit' },
  {
    mode: 'rainbow-float',
    label: 'Pelangi Gerak',
    desc: 'Melayang dengan warna pelangi cerah berganti',
    animClass: 'app-icon-anim-rainbow-float',
    colorful: true,
  },
  {
    mode: 'prism-bounce',
    label: 'Prisma Pantul',
    desc: 'Memantul ceria dengan kilau prisma berwarna',
    animClass: 'app-icon-anim-prism-bounce',
    colorful: true,
  },
  {
    mode: 'aurora-spin',
    label: 'Aurora Putar',
    desc: 'Berputar halus dengan cahaya aurora cerah',
    animClass: 'app-icon-anim-aurora-spin',
    colorful: true,
  },
  {
    mode: 'neon-wave',
    label: 'Neon Gelombang',
    desc: 'Bergoyang ceria dengan pendar neon berwarna',
    animClass: 'app-icon-anim-neon-wave',
    colorful: true,
  },
  { mode: 'none', label: 'Diam', desc: 'Tanpa gerak', animClass: 'app-icon-anim-none' },
];

const ACTIVE_MENU_FONT_SOLID_PRESETS = [
  { label: 'Default', value: '' },
  { label: 'Putih Bersih', value: '#ffffff' },
  { label: 'Kuning Emas', value: '#fef08a' },
  { label: 'Biru Muda', value: '#bae6fd' },
  { label: 'Cyan Terang', value: '#67e8f9' },
  { label: 'Mint Cerah', value: '#a7f3d0' },
  { label: 'Lime Segar', value: '#bef264' },
  { label: 'Oranye Cerah', value: '#fdba74' },
  { label: 'Mawar Cerah', value: '#fecdd3' },
  { label: 'Pink Neon', value: '#f9a8d4' },
  { label: 'Lavender', value: '#e9d5ff' },
  { label: 'Amber Hangat', value: '#fde68a' },
  { label: 'Hitam Elegan', value: '#0f172a' },
];

const ACTIVE_MENU_FONT_GRADIENT_PRESETS = [
  { label: 'Pelangi Gerak', value: 'grad-pelangi', swatchClass: 'nav-font-swatch-pelangi' },
  { label: 'Aurora Biru', value: 'grad-aurora', swatchClass: 'nav-font-swatch-aurora' },
  { label: 'Senja Emas', value: 'grad-sunset', swatchClass: 'nav-font-swatch-sunset' },
  { label: 'Zamrud Segar', value: 'grad-emerald', swatchClass: 'nav-font-swatch-emerald' },
  { label: 'Sakura Neon', value: 'grad-sakura', swatchClass: 'nav-font-swatch-sakura' },
  { label: 'Cerah Tropis', value: 'grad-tropis', swatchClass: 'nav-font-swatch-tropis' },
  { label: 'Permata Cerah', value: 'grad-permata', swatchClass: 'nav-font-swatch-permata' },
];

const ACTIVE_MENU_BG_SOLID_PRESETS = [
  { label: 'Default', value: '' },
  { label: 'Indigo', value: '#4f46e5' },
  { label: 'Biru Cerah', value: '#0ea5e9' },
  { label: 'Biru Langit', value: '#0284c7' },
  { label: 'Cyan', value: '#0891b2' },
  { label: 'Toska Cerah', value: '#14b8a6' },
  { label: 'Emerald', value: '#059669' },
  { label: 'Lime Cerah', value: '#65a30d' },
  { label: 'Amber', value: '#d97706' },
  { label: 'Oranye Cerah', value: '#f97316' },
  { label: 'Mawar', value: '#e11d48' },
  { label: 'Pink Cerah', value: '#ec4899' },
  { label: 'Ungu', value: '#7c3aed' },
  { label: 'Pastel Biru', value: '#dbeafe' },
  { label: 'Mint Pastel', value: '#ccfbf1' },
  { label: 'Lemon Pastel', value: '#fef08a' },
  { label: 'Sakura Pastel', value: '#fce7f3' },
  { label: 'Gelap', value: '#0f172a' },
];

const ACTIVE_MENU_BG_GRADIENT_PRESETS = [
  { label: 'Indigo', value: 'grad-indigo', swatchClass: 'nav-bg-swatch-indigo' },
  { label: 'Samudra', value: 'grad-ocean', swatchClass: 'nav-bg-swatch-ocean' },
  { label: 'Zamrud', value: 'grad-emerald', swatchClass: 'nav-bg-swatch-emerald' },
  { label: 'Senja', value: 'grad-sunset', swatchClass: 'nav-bg-swatch-sunset' },
  { label: 'Mawar', value: 'grad-rose', swatchClass: 'nav-bg-swatch-rose' },
  { label: 'Pelangi', value: 'grad-pelangi', swatchClass: 'nav-bg-swatch-pelangi' },
  { label: 'Aurora Cerah', value: 'grad-aurora', swatchClass: 'nav-bg-swatch-aurora' },
  { label: 'Sakura Manis', value: 'grad-sakura', swatchClass: 'nav-bg-swatch-sakura' },
  { label: 'Tropis Segar', value: 'grad-tropis', swatchClass: 'nav-bg-swatch-tropis' },
  { label: 'Mentari Koral', value: 'grad-coral-sun', swatchClass: 'nav-bg-swatch-coral-sun' },
  { label: 'Pastel Pelangi', value: 'grad-pastel-pelangi', swatchClass: 'nav-bg-swatch-pastel-pelangi' },
];

const SCREEN_COLOR_PRESETS = [
  { label: 'Default', hex: '' },
  { label: 'Putih Bersih', hex: '#f8fafc' },
  { label: 'Biru Langit', hex: '#e0f2fe' },
  { label: 'Aqua Cerah', hex: '#cffafe' },
  { label: 'Toska Muda', hex: '#ccfbf1' },
  { label: 'Mint Hijau', hex: '#d1fae5' },
  { label: 'Lemon Cerah', hex: '#fef9c3' },
  { label: 'Kuning Hangat', hex: '#fef3c7' },
  { label: 'Peach Sakura', hex: '#ffedd5' },
  { label: 'Mawar Muda', hex: '#ffe4e6' },
  { label: 'Fuchsia Lembut', hex: '#fae8ff' },
  { label: 'Lavender Cerah', hex: '#ede9fe' },
  { label: 'Indigo Lembut', hex: '#e0e7ff' },
  { label: 'Gelap Elegan', hex: '#0f172a' },
];

const NAV_ACCENT_COLOR_PRESETS = [
  { label: 'Default', hex: '' },
  { label: 'Indigo', hex: '#4f46e5' },
  { label: 'Biru', hex: '#0284c7' },
  { label: 'Biru Cerah', hex: '#0ea5e9' },
  { label: 'Cyan Neon', hex: '#06b6d4' },
  { label: 'Cyan', hex: '#0891b2' },
  { label: 'Toska Segar', hex: '#14b8a6' },
  { label: 'Emerald', hex: '#059669' },
  { label: 'Hijau Cerah', hex: '#22c55e' },
  { label: 'Kuning Emas', hex: '#f59e0b' },
  { label: 'Amber', hex: '#d97706' },
  { label: 'Oranye', hex: '#f97316' },
  { label: 'Rose', hex: '#e11d48' },
  { label: 'Pink', hex: '#db2777' },
  { label: 'Magenta', hex: '#d946ef' },
  { label: 'Ungu', hex: '#9333ea' },
  { label: 'Violet Cerah', hex: '#7c3aed' },
];

const NAV_BRAND_TEXT_ANIM_OPTIONS: Array<{
  mode: NavBrandTextAnimMode;
  label: string;
  swatch: string;
}> = [
  { mode: 'aurora', label: 'Aurora', swatch: 'linear-gradient(110deg, #bae6fd 0%, #6ee7b7 52%, #fde047 100%)' },
  { mode: 'rainbow', label: 'Pelangi', swatch: 'linear-gradient(90deg, #ff6b6b 0%, #facc15 25%, #34d399 50%, #38bdf8 75%, #c084fc 100%)' },
  { mode: 'sunset', label: 'Senja', swatch: 'linear-gradient(100deg, #fde047 0%, #fb923c 35%, #f43f5e 70%, #e879f9 100%)' },
  { mode: 'emerald', label: 'Zamrud', swatch: 'linear-gradient(100deg, #a7f3d0 0%, #10b981 45%, #38bdf8 100%)' },
  { mode: 'sakura', label: 'Sakura', swatch: 'linear-gradient(100deg, #fecdd3 0%, #f472b6 45%, #93c5fd 100%)' },
  { mode: 'ocean', label: 'Samudra', swatch: 'linear-gradient(100deg, #e0f2fe 0%, #0ea5e9 45%, #6366f1 100%)' },
  { mode: 'static', label: 'Solid / Diam', swatch: 'linear-gradient(135deg, #f8fafc 0%, #cbd5e1 100%)' },
];

const NAV_BRAND_TEXT_COLOR_PRESETS = [
  { label: 'Otomatis', hex: '' },
  { label: 'Putih', hex: '#ffffff' },
  { label: 'Kuning Emas', hex: '#fef08a' },
  { label: 'Cyan Terang', hex: '#7dd3fc' },
  { label: 'Mint', hex: '#6ee7b7' },
  { label: 'Sakura', hex: '#f9a8d4' },
  { label: 'Gelap', hex: '#0f172a' },
  { label: 'Indigo', hex: '#3730a3' },
];

const NAV_BRAND_ICON_ANIM_OPTIONS: Array<{
  mode: NavBrandIconAnimMode;
  label: string;
  animClass: string;
}> = [
  { mode: 'breathe', label: 'Bernapas', animClass: 'nbh-logo-icon' },
  { mode: 'float', label: 'Melayang', animClass: 'app-icon-anim-float' },
  { mode: 'swing', label: 'Berayun', animClass: 'app-icon-anim-swing' },
  { mode: 'pulse', label: 'Berdenyut', animClass: 'app-icon-anim-pulse' },
  { mode: 'orbit', label: 'Mengorbit', animClass: 'app-icon-anim-orbit' },
  { mode: 'rainbow-float', label: 'Pelangi', animClass: 'app-icon-anim-rainbow-float' },
  { mode: 'prism-bounce', label: 'Prisma', animClass: 'app-icon-anim-prism-bounce' },
  { mode: 'aurora-spin', label: 'Aurora Putar', animClass: 'app-icon-anim-aurora-spin' },
  { mode: 'neon-wave', label: 'Neon Wave', animClass: 'app-icon-anim-neon-wave' },
  { mode: 'none', label: 'Diam', animClass: '' },
];

const NAV_BRAND_SCREEN_COLOR_PRESETS = [
  { label: 'Default', hex: '' },
  { label: 'Biru Malam', hex: '#0f172a' },
  { label: 'Indigo Royal', hex: '#1e1b4b' },
  { label: 'Teal Samudra', hex: '#134e4a' },
  { label: 'Zamrud', hex: '#064e3b' },
  { label: 'Ungu Kosmik', hex: '#3b0764' },
  { label: 'Merah Marun', hex: '#4c0519' },
  { label: 'Putih Bersih', hex: '#f8fafc' },
  { label: 'Biru Langit', hex: '#e0f2fe' },
  { label: 'Mint Cerah', hex: '#d1fae5' },
  { label: 'Lavender', hex: '#ede9fe' },
  { label: 'Mawar Muda', hex: '#ffe4e6' },
  { label: 'Kuning Lembut', hex: '#fef3c7' },
];

const NAV_BRAND_SCREEN_ANIM_OPTIONS: Array<{
  mode: NavBrandScreenAnimMode;
  label: string;
  desc: string;
}> = [
  { mode: 'aurora', label: 'Aurora Velvet', desc: 'Gradasi bergerak, grid, cahaya & kilau' },
  { mode: 'sheen', label: 'Kilau Cahaya', desc: 'Layar bersih dengan sapuan kilau' },
  { mode: 'pulse', label: 'Denyut Cahaya', desc: 'Layar bercahaya berdenyut lembut' },
  { mode: 'wave', label: 'Gelombang Warna', desc: 'Ombak gradasi warna mengalir' },
  { mode: 'stars', label: 'Bintik Kosmik', desc: 'Titik cahaya & orb melayang' },
  { mode: 'solid', label: 'Statis / Polos', desc: 'Layar tenang tanpa animasi gerak' },
];

interface UsersAdminViewProps {
  users: UserAccount[];
  classes?: ClassRoom[];
  students?: Student[];
  loginSettings?: LoginAppearanceSettings;
  currentUserId?: string;
  onCurrentUserUpdated?: (user: UserAccount) => void;
  onRefresh: () => Promise<void>;
}

interface ModuleItem {
  key: MenuKey;
  label: string;
  subGroup?: string;
}

interface ModuleGroup {
  id: string;
  title: string;
  items: ModuleItem[];
}

const CBT2_ALL_KEYS: MenuKey[] = CBT2_SUBITEMS.map((item) => item.key);
const CBT2_SISWA_DEFAULT_KEYS: MenuKey[] = CBT2_SUBITEMS.filter((item) =>
  item.roles.includes('siswa')
).map((item) => item.key);

const CBT2_MODULE_ITEMS: ModuleItem[] = CBT2_SUBITEMS.map((item) => ({
  key: item.key,
  label: item.key === 'ujian-cbt-2-dashboard' ? 'Dashboard CBT 2' : item.label,
  subGroup: item.group,
}));

function groupModuleItemsBySubGroup(items: ModuleItem[]): Array<{ title: string; items: ModuleItem[] }> {
  const groups: Array<{ title: string; items: ModuleItem[] }> = [];
  for (const item of items) {
    const title = item.subGroup || '';
    const last = groups[groups.length - 1];
    if (last && last.title === title) {
      last.items.push(item);
    } else {
      groups.push({ title, items: [item] });
    }
  }
  return groups;
}

const MODULE_GROUPS: ModuleGroup[] = [
  {
    id: 'utama',
    title: 'Menu Utama',
    items: [
      { key: 'dashboard', label: 'Dashboard' },
      { key: 'tahun-pelajaran', label: 'Tahun Pelajaran' },
      { key: 'walikelas', label: 'Wali Kelas' },
      { key: 'kelas', label: 'Data Kelas' },
      { key: 'siswa', label: 'Data Siswa' },
      { key: 'kelas-simulasi', label: 'Kelas Simulasi' },
      { key: 'siswa-simulasi', label: 'Siswa Simulasi' },
    ],
  },
  {
    id: 'absensi',
    title: 'Absensi',
    items: [
      { key: 'absensi-masuk-semua', label: 'Kelas Masuk Semua' },
      { key: 'absensi-data-masuk-semua', label: 'Data Kelas Masuk Semua' },
      { key: 'absensi-ketidakhadiran', label: 'Sakit / Izin / Alpha' },
      { key: 'absensi-daftar-tidak-hadir', label: 'Daftar Siswa Tidak Hadir' },
      { key: 'absensi-status-hari-ini', label: 'Status Kelas Hari Ini' },
      { key: 'absensi-kalender', label: 'Tampilan Kalender' },
      { key: 'absensi-rekap', label: 'Rekap Per Siswa' },
      { key: 'absensi-rekap-bulanan', label: 'Rekap Bulanan' },
      { key: 'absensi-rekap-tahunan', label: 'Rekap Tahunan' },
      { key: 'absensi-mbolos-input', label: 'Input Siswa Mbolos' },
      { key: 'absensi-mbolos-riwayat', label: 'Riwayat Catatan Siswa Mbolos' },
      { key: 'absensi-mbolos-harian', label: 'Rekap Mbolos Harian' },
      { key: 'absensi-mbolos-bulanan', label: 'Rekap Mbolos Bulanan' },
      { key: 'absensi-mbolos-tahunan', label: 'Rekap Mbolos Tahunan' },
    ],
  },
  {
    id: 'akademik',
    title: 'Akademik & Pembelajaran',
    items: [
      { key: 'mapel', label: 'Mata Pelajaran' },
      { key: 'jadwal', label: 'Jadwal Pelajaran' },
      { key: 'jurnal', label: 'Jurnal Mengajar' },
      { key: 'modul-ajar', label: 'Modul Ajar' },
    ],
  },
  {
    id: 'penilaian',
    title: 'Penilaian Guru',
    items: [
      { key: 'penilaian-input', label: 'Input Data Nilai Guru' },
      { key: 'penilaian-rekap', label: 'Rekap Data Nilai' },
    ],
  },
  {
    id: 'curhat',
    title: 'Ruang Curhat',
    items: [
      { key: 'curhat-tulis', label: 'Tulis Curhat Baru' },
      { key: 'curhat-daftar', label: 'Daftar Ruang Curhat' },
    ],
  },
  {
    id: 'kedisiplinan',
    title: 'Kedisiplinan',
    items: [
      { key: 'kedisiplinan-kategori', label: 'Kategori Pelanggaran' },
      { key: 'kedisiplinan-catat', label: 'Catat Pelanggaran Siswa' },
      { key: 'kedisiplinan-harian', label: 'Rekap Pelanggaran Harian' },
      { key: 'kedisiplinan-bulanan', label: 'Rekap Pelanggaran Bulanan' },
      { key: 'kedisiplinan-tahunan', label: 'Rekap Pelanggaran Tahunan' },
      { key: 'kedisiplinan-tindak-lanjut', label: 'Tindak Lanjut' },
      { key: 'kedisiplinan-point', label: 'Data Point' },
    ],
  },
  {
    id: 'raport-sts',
    title: 'Raport-STS',
    items: [
      { key: 'raport-sts-nilai', label: 'Input Data Nilai STS' },
      { key: 'raport-sts-ketidakhadiran', label: 'Input Ketidakhadiran' },
      { key: 'raport-sts-cetak', label: 'Cetak Rapor STS' },
    ],
  },
  {
    id: 'catatan-guru-wali',
    title: 'Catatan Guru & Wali',
    items: [
      { key: 'catatan-guru-wali', label: 'Catatan Guru & Wali' },
    ],
  },
  {
    id: 'raport-semester',
    title: 'Raport-Semester',
    items: [
      { key: 'raport-semester-input', label: 'Input Data Nilai' },
      { key: 'raport-semester-rekap', label: 'Rekap Nilai' },
      { key: 'raport-semester-peringkat', label: 'Data Peringkat Kelas' },
      { key: 'raport-semester-peringkat-global', label: 'Peringkat Global' },
    ],
  },
  {
    id: 'analisis-tka',
    title: 'Analisis Nilai TKA',
    items: [
      { key: 'analisis-tka-input', label: 'Input Data Nilai' },
      { key: 'analisis-tka-tka', label: 'Input Nilai TKA' },
      { key: 'analisis-tka-rekap', label: 'Rekap Nilai' },
      { key: 'analisis-tka-peringkat', label: 'Peringkat Global' },
    ],
  },
  {
    id: 'ujian-cbt',
    title: 'Ujian CBT',
    items: [
      { key: 'ujian-cbt-dashboard', label: 'Dashboard CBT', subGroup: 'Utama' },
      { key: 'ujian-cbt-peserta', label: 'Portal Ujian Siswa', subGroup: 'Utama' },
      { key: 'ujian-cbt-upl-filesoal', label: 'Media Permainan', subGroup: 'Utama' },
      { key: 'ujian-cbt-upl-siswa', label: 'Data Siswa Ujian', subGroup: 'Sistem' },
      { key: 'ujian-cbt-daftar-soal', label: 'Bank Soal', subGroup: 'Bank Soal' },
      { key: 'ujian-cbt-cetak-kartu', label: 'Cetak Kartu Ujian', subGroup: 'Cetak' },
      { key: 'ujian-cbt-cetak-absen', label: 'Cetak Daftar Hadir', subGroup: 'Cetak' },
      { key: 'ujian-cbt-berita-acara', label: 'Berita Acara Ujian', subGroup: 'Cetak' },
      { key: 'ujian-cbt-hasil-peserta', label: 'Hasil & Daftar Nilai', subGroup: 'Cetak' },
      { key: 'ujian-cbt-daftar-tesbaru', label: 'Setting Ujian & Token', subGroup: 'Status Tes & Analisa' },
      { key: 'ujian-cbt-daftar-peserta', label: 'Status & Reset Peserta', subGroup: 'Status Tes & Analisa' },
      { key: 'ujian-cbt-analisa', label: 'Analisa Butir Soal', subGroup: 'Status Tes & Analisa' },
    ],
  },
  {
    id: 'ujian-cbt-2',
    title: 'Ujian CBT versi 2',
    items: CBT2_MODULE_ITEMS,
  },
];

const AVAILABLE_MODULES: Array<{ key: MenuKey; label: string; group: string }> = MODULE_GROUPS.flatMap(
  (g) => g.items.map((item) => ({ ...item, group: g.title }))
);

const ALL_MODULE_KEYS: MenuKey[] = AVAILABLE_MODULES.map((m) => m.key);
const CBT1_ALL_KEYS: MenuKey[] = (
  MODULE_GROUPS.find((g) => g.id === 'ujian-cbt')?.items || []
).map((item) => item.key);

const PORTAL_MODULE_GROUPS: ModuleGroup[] = MODULE_GROUPS;

const PORTAL_SELECTABLE_MODULE_KEYS: MenuKey[] = ALL_MODULE_KEYS;

function normalizeAllowedMenuSelection(
  menus?: MenuKey[],
  ensureDashboard = true,
  roleHint?: UserRole
): MenuKey[] {
  const expanded = new Set<MenuKey>();
  if (ensureDashboard) {
    expanded.add('dashboard');
  }
  if (!menus || menus.length === 0) {
    return ensureDashboard ? ['dashboard'] : [];
  }
  for (const key of menus) {
    if (key === 'curhat') {
      expanded.add('curhat-tulis');
      expanded.add('curhat-daftar');
    } else if (key === 'penilaian') {
      expanded.add('penilaian-input');
      expanded.add('penilaian-rekap');
    } else if (key === 'kedisiplinan-pelanggaran') {
      expanded.add('kedisiplinan-catat');
      expanded.add('kedisiplinan-harian');
      expanded.add('kedisiplinan-bulanan');
      expanded.add('kedisiplinan-tahunan');
    } else if (key === 'ujian-cbt') {
      if (roleHint === 'siswa') {
        expanded.add('ujian-cbt-peserta');
        expanded.add('ujian-cbt-upl-filesoal');
      } else {
        for (const cbt1Key of CBT1_ALL_KEYS) {
          expanded.add(cbt1Key);
        }
      }
    } else if (key === 'ujian-cbt-2') {
      if (roleHint === 'siswa') {
        for (const cbt2Key of CBT2_SISWA_DEFAULT_KEYS) {
          expanded.add(cbt2Key);
        }
      } else if (roleHint === 'sekretaris') {
        expanded.add('ujian-cbt-2-dashboard');
      } else {
        for (const cbt2Key of CBT2_ALL_KEYS) {
          expanded.add(cbt2Key);
        }
      }
    } else if (ALL_MODULE_KEYS.includes(key)) {
      expanded.add(key);
    }
  }
  return ALL_MODULE_KEYS.filter((key) => expanded.has(key));
}

const SEKRETARIS_DEFAULT_MENUS: MenuKey[] = [
  'dashboard',
  'siswa',
  'absensi-masuk-semua',
  'absensi-data-masuk-semua',
  'absensi-ketidakhadiran',
  'absensi-daftar-tidak-hadir',
  'kedisiplinan-point',
];

export function UsersAdminView({
  users,
  classes = [],
  students = [],
  loginSettings,
  currentUserId,
  onCurrentUserUpdated,
  onRefresh,
}: UsersAdminViewProps) {
  const formRef = useRef<HTMLFormElement | null>(null);
  const studentFormRef = useRef<HTMLFormElement | null>(null);
  const logoInputRef = useRef<HTMLInputElement | null>(null);
  const websiteLogoInputRef = useRef<HTMLInputElement | null>(null);
  const bgInputRef = useRef<HTMLInputElement | null>(null);

  // --- Bagian 1: Akun Pengelola & Pengajar (Admin, Guru, Sekretaris) ---
  const [showForm, setShowForm] = useState(false);
  const [editingId, setEditingId] = useState<string | null>(null);
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('123456');
  const [name, setName] = useState('');
  const [role, setRole] = useState<Exclude<UserRole, 'siswa'>>('guru');
  const [staffGradeLevel, setStaffGradeLevel] = useState('');
  const [staffClassId, setStaffClassId] = useState('');
  const [staffLockSelection, setStaffLockSelection] = useState(false);
  const [allowedMenus, setAllowedMenus] = useState<MenuKey[]>([]);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [listError, setListError] = useState('');
  const [confirmDeleteId, setConfirmDeleteId] = useState<string | null>(null);
  const [deletingId, setDeletingId] = useState<string | null>(null);

  // --- Bagian 2: Pengaturan Tampilan Login Page ---
  const [loginDraft, setLoginDraft] = useState<LoginAppearanceSettings>(() =>
    normalizeLoginSettings(loginSettings)
  );
  const [savingLoginSettings, setSavingLoginSettings] = useState(false);
  const [loginSettingsNotice, setLoginSettingsNotice] = useState('');
  const [loginSettingsError, setLoginSettingsError] = useState('');

  // --- Bagian 4: Pengaturan Background & Transparansi Semua Tampilan (1-100%) ---
  const appBgInputRef = useRef<HTMLInputElement | null>(null);
  const [appBgUrlDraft, setAppBgUrlDraft] = useState<string>(() =>
    normalizeLoginSettings(loginSettings).appBackgroundUrl || ''
  );
  const [appBgOpacityDraft, setAppBgOpacityDraft] = useState<number>(() =>
    normalizeLoginSettings(loginSettings).appBackgroundOpacity ?? 80
  );
  const [appBgColorDraft, setAppBgColorDraft] = useState<string>(() =>
    normalizeLoginSettings(loginSettings).appBackgroundColor || ''
  );
  const [appWhiteAnimDraft, setAppWhiteAnimDraft] = useState<AppWhiteScreenAnimMode>(() =>
    normalizeLoginSettings(loginSettings).appWhiteScreenAnim || 'aurora'
  );
  const [savingAppBg, setSavingAppBg] = useState(false);
  const [appBgNotice, setAppBgNotice] = useState('');
  const [appBgError, setAppBgError] = useState('');

  // --- Bagian 5: Pengaturan Gambar & Transparansi Menu Navigasi (1-100%) ---
  const navBgInputRef = useRef<HTMLInputElement | null>(null);
  const [navBgUrlDraft, setNavBgUrlDraft] = useState<string>(() =>
    normalizeLoginSettings(loginSettings).navBackgroundUrl || ''
  );
  const [navBgOpacityDraft, setNavBgOpacityDraft] = useState<number>(() =>
    normalizeLoginSettings(loginSettings).navBackgroundOpacity ?? 80
  );
  const [navBgColorDraft, setNavBgColorDraft] = useState<string>(() =>
    normalizeLoginSettings(loginSettings).navBackgroundColor || ''
  );
  const [navWhiteAnimDraft, setNavWhiteAnimDraft] = useState<AppWhiteScreenAnimMode>(() =>
    normalizeLoginSettings(loginSettings).navWhiteScreenAnim || 'aurora'
  );
  const [navIconColorDraft, setNavIconColorDraft] = useState<string>(() =>
    normalizeLoginSettings(loginSettings).navIconColor || ''
  );
  const [navHoverColorDraft, setNavHoverColorDraft] = useState<string>(() =>
    normalizeLoginSettings(loginSettings).navHoverColor || ''
  );
  const [appIconAnimDraft, setAppIconAnimDraft] = useState<AppIconAnimationMode>(() =>
    normalizeLoginSettings(loginSettings).appIconAnimation || 'float'
  );
  const [navActiveFontDraft, setNavActiveFontDraft] = useState<string>(() =>
    normalizeLoginSettings(loginSettings).navActiveFontColor || ''
  );
  const [navActiveBgDraft, setNavActiveBgDraft] = useState<string>(() =>
    normalizeLoginSettings(loginSettings).navActiveBgColor || ''
  );
  const [navBrandTextAnimDraft, setNavBrandTextAnimDraft] = useState<NavBrandTextAnimMode>(() =>
    normalizeLoginSettings(loginSettings).navBrandTextAnim || 'aurora'
  );
  const [navBrandTextColorDraft, setNavBrandTextColorDraft] = useState<string>(() =>
    normalizeLoginSettings(loginSettings).navBrandTextColor || ''
  );
  const [navBrandIconAnimDraft, setNavBrandIconAnimDraft] = useState<NavBrandIconAnimMode>(() =>
    normalizeLoginSettings(loginSettings).navBrandIconAnim || 'breathe'
  );
  const [navBrandScreenColorDraft, setNavBrandScreenColorDraft] = useState<string>(() =>
    normalizeLoginSettings(loginSettings).navBrandScreenColor || ''
  );
  const [navBrandScreenAnimDraft, setNavBrandScreenAnimDraft] = useState<NavBrandScreenAnimMode>(() =>
    normalizeLoginSettings(loginSettings).navBrandScreenAnim || 'aurora'
  );
  const [navPreviewActiveIdx, setNavPreviewActiveIdx] = useState<number>(0);
  const [savingNavBg, setSavingNavBg] = useState(false);
  const [navBgNotice, setNavBgNotice] = useState('');
  const [navBgError, setNavBgError] = useState('');

  useEffect(() => {
    const normalized = normalizeLoginSettings(loginSettings);
    setLoginDraft(normalized);
    setAppBgUrlDraft(normalized.appBackgroundUrl || '');
    setAppBgOpacityDraft(normalized.appBackgroundOpacity ?? 80);
    setAppBgColorDraft(normalized.appBackgroundColor || '');
    setAppWhiteAnimDraft(normalized.appWhiteScreenAnim || 'aurora');
    setNavBgUrlDraft(normalized.navBackgroundUrl || '');
    setNavBgOpacityDraft(normalized.navBackgroundOpacity ?? 80);
    setNavBgColorDraft(normalized.navBackgroundColor || '');
    setNavWhiteAnimDraft(normalized.navWhiteScreenAnim || 'aurora');
    setNavIconColorDraft(normalized.navIconColor || '');
    setNavHoverColorDraft(normalized.navHoverColor || '');
    setAppIconAnimDraft(normalized.appIconAnimation || 'float');
    setNavActiveFontDraft(normalized.navActiveFontColor || '');
    setNavActiveBgDraft(normalized.navActiveBgColor || '');
    setNavBrandTextAnimDraft(normalized.navBrandTextAnim || 'aurora');
    setNavBrandTextColorDraft(normalized.navBrandTextColor || '');
    setNavBrandIconAnimDraft(normalized.navBrandIconAnim || 'breathe');
    setNavBrandScreenColorDraft(normalized.navBrandScreenColor || '');
    setNavBrandScreenAnimDraft(normalized.navBrandScreenAnim || 'aurora');
  }, [loginSettings]);

  // --- Bagian Media Library (Galeri Google Drive) ---
  const [mediaModalOpen, setMediaModalOpen] = useState(false);
  const [mediaModalTarget, setMediaModalTarget] = useState<
    'logo' | 'websiteLogo' | 'background' | 'appBackground' | 'navBackground' | null
  >(null);
  const [mediaLibraryItems, setMediaLibraryItems] = useState<MediaLibraryItem[]>([]);
  const [mediaLoading, setMediaLoading] = useState(false);
  const [mediaUploading, setMediaUploading] = useState(false);
  const [mediaError, setMediaError] = useState('');
  const [mediaNotice, setMediaNotice] = useState('');
  const [mediaDriveFolderId, setMediaDriveFolderId] = useState('1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf');
  const [extraDeleteConfirm, setExtraDeleteConfirm] = useState<{
    title: string;
    itemName: string;
    message: string;
    onConfirm: () => Promise<void> | void;
  } | null>(null);
  const [deletingExtra, setDeletingExtra] = useState(false);

  async function refreshMediaLibrary() {
    setMediaLoading(true);
    setMediaError('');
    setMediaNotice('');
    try {
      const res = await api.getMediaLibrary();
      setMediaLibraryItems(res.items || []);
      if (res.driveFolderId) setMediaDriveFolderId(res.driveFolderId);
      if (res.message) setMediaNotice(res.message);
    } catch (err) {
      setMediaError(err instanceof Error ? err.message : 'Gagal memuat galeri folder Google Drive.');
    } finally {
      setMediaLoading(false);
    }
  }

  async function openMediaModal(
    target: 'logo' | 'websiteLogo' | 'background' | 'appBackground' | 'navBackground'
  ) {
    setMediaModalTarget(target);
    setMediaModalOpen(true);
    await refreshMediaLibrary();
  }

  async function handleSelectMediaItem(item: MediaLibraryItem) {
    if (!mediaModalTarget) return;
    if (mediaModalTarget === 'logo') {
      setLoginDraft((p) => ({ ...p, logoUrl: item.url }));
    } else if (mediaModalTarget === 'websiteLogo') {
      setLoginDraft((p) => ({ ...p, websiteLogoUrl: item.url }));
    } else if (mediaModalTarget === 'background') {
      setLoginDraft((p) => ({ ...p, backgroundUrl: item.url }));
    } else if (mediaModalTarget === 'appBackground') {
      setAppBgUrlDraft(item.url);
    } else if (mediaModalTarget === 'navBackground') {
      setNavBgUrlDraft(item.url);
    }
    setMediaModalOpen(false);
    setMediaModalTarget(null);
  }

  async function handleDeleteMediaItem(item: MediaLibraryItem) {
    setMediaError('');
    try {
      await api.deleteMediaImage(item.fileId || item.filename);
      await refreshMediaLibrary();
      await onRefresh();
    } catch (err) {
      setMediaError(err instanceof Error ? err.message : 'Gagal menghapus file gambar dari Google Drive.');
    }
  }

  async function handleModalUpload(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setMediaUploading(true);
    setMediaError('');
    try {
      const isLogoTarget = mediaModalTarget === 'logo' || mediaModalTarget === 'websiteLogo';
      const isNavTarget = mediaModalTarget === 'navBackground';
      const resized = await readAndResizeImageFile(file, {
        maxWidth: isLogoTarget ? 420 : isNavTarget ? 800 : 1600,
        maxHeight: isLogoTarget ? 420 : isNavTarget ? 1600 : 1000,
        preserveAlpha: isLogoTarget,
      });
      const uploaded = await api.uploadMediaImage({
        filename: file.name,
        dataUrl: resized,
        category: isLogoTarget ? 'logo' : 'background',
      });
      if (mediaModalTarget === 'logo') {
        setLoginDraft((p) => ({ ...p, logoUrl: uploaded.item.url }));
      } else if (mediaModalTarget === 'websiteLogo') {
        setLoginDraft((p) => ({ ...p, websiteLogoUrl: uploaded.item.url }));
      } else if (mediaModalTarget === 'background') {
        setLoginDraft((p) => ({ ...p, backgroundUrl: uploaded.item.url }));
      } else if (mediaModalTarget === 'appBackground') {
        setAppBgUrlDraft(uploaded.item.url);
      } else if (mediaModalTarget === 'navBackground') {
        setNavBgUrlDraft(uploaded.item.url);
      }
      setMediaModalOpen(false);
      await onRefresh();
    } catch (err) {
      setMediaError(err instanceof Error ? err.message : 'Gagal mengunggah file gambar ke Google Drive.');
    } finally {
      setMediaUploading(false);
    }
  }

  // --- Bagian 3: Akun Portal Peserta Didik ---
  const [showStudentForm, setShowStudentForm] = useState(false);
  const [editingStudentUserId, setEditingStudentUserId] = useState<string | null>(null);
  const [studentPortalUsername, setStudentPortalUsername] = useState('siswa');
  const [studentPortalPassword, setStudentPortalPassword] = useState('123456');
  const [studentPortalName, setStudentPortalName] = useState('Portal Peserta Didik');
  const [studentPortalClassId, setStudentPortalClassId] = useState('');
  const [studentPortalStudentId, setStudentPortalStudentId] = useState('');
  const [studentPortalLockLogin, setStudentPortalLockLogin] = useState(true);
  const [studentPortalMenus, setStudentPortalMenus] = useState<MenuKey[]>(['dashboard']);
  const [savingStudentPortal, setSavingStudentPortal] = useState(false);
  const [studentPortalError, setStudentPortalError] = useState('');
  const [studentPortalNotice, setStudentPortalNotice] = useState('');
  const [studentListError, setStudentListError] = useState('');
  const [confirmDeleteStudentUserId, setConfirmDeleteStudentUserId] = useState<string | null>(null);
  const [deletingStudentUserId, setDeletingStudentUserId] = useState<string | null>(null);

  const staffUsers = users.filter((u) => u.role !== 'siswa');
  const studentPortalUsers = users.filter((u) => u.role === 'siswa');
  const adminCount = staffUsers.filter((u) => u.role === 'admin').length;
  const guruCount = staffUsers.filter((u) => u.role === 'guru').length;
  const sekretarisCount = staffUsers.filter((u) => u.role === 'sekretaris').length;

  const staffGradeLevels = useMemo(() => {
    const levels = Array.from(
      new Set(classes.map((c) => c.gradeLevel?.trim() || 'Lainnya'))
    );
    const rank = (lvl: string): number => {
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

  const staffClassesByGrade = useMemo(() => {
    if (!staffGradeLevel) return classes;
    return classes.filter(
      (c) => (c.gradeLevel?.trim() || 'Lainnya') === staffGradeLevel
    );
  }, [classes, staffGradeLevel]);

  function scrollToForm() {
    requestAnimationFrame(() => {
      formRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  }

  function scrollToStudentForm() {
    requestAnimationFrame(() => {
      studentFormRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  }

  function openAdd() {
    setEditingId(null);
    setUsername('');
    setPassword('123456');
    setName('');
    setRole('guru');
    setStaffGradeLevel('');
    setStaffClassId('');
    setStaffLockSelection(false);
    setAllowedMenus([...ALL_MODULE_KEYS]);
    setError('');
    setNotice('');
    setListError('');
    setConfirmDeleteId(null);
    setShowForm(true);
    scrollToForm();
  }

  function openEdit(usr: UserAccount) {
    if (usr.role === 'siswa') return;
    setEditingId(usr.id);
    setUsername(usr.username);
    setPassword(usr.password || '123456');
    setName(usr.name);
    setRole(usr.role);
    if (usr.role === 'sekretaris' && usr.classId) {
      const assignedCls = classes.find((c) => c.id === usr.classId);
      setStaffGradeLevel(assignedCls?.gradeLevel?.trim() || '');
      setStaffClassId(usr.classId);
      setStaffLockSelection(Boolean(usr.lockLoginSelection));
    } else {
      setStaffGradeLevel('');
      setStaffClassId('');
      setStaffLockSelection(false);
    }
    const hasCustom = Boolean(usr.allowedMenus && usr.allowedMenus.length > 0);
    const normalized = hasCustom ? normalizeAllowedMenuSelection(usr.allowedMenus, true, usr.role) : [];
    setAllowedMenus(
      normalized.length > 0
        ? normalized
        : usr.role === 'sekretaris'
        ? [...SEKRETARIS_DEFAULT_MENUS]
        : [...ALL_MODULE_KEYS]
    );
    setError('');
    setNotice('');
    setListError('');
    setConfirmDeleteId(null);
    setShowForm(true);
    scrollToForm();
  }

  function handleRoleChange(nextRole: Exclude<UserRole, 'siswa'>) {
    setRole(nextRole);
    if (nextRole !== 'sekretaris') {
      setStaffGradeLevel('');
      setStaffClassId('');
      setStaffLockSelection(false);
    }
    if (!editingId) {
      if (nextRole === 'sekretaris') {
        setAllowedMenus([...SEKRETARIS_DEFAULT_MENUS]);
      } else if (nextRole === 'guru') {
        setAllowedMenus([...ALL_MODULE_KEYS]);
      }
    }
  }

  function toggleMenuPermission(menuKey: MenuKey) {
    if (menuKey === 'dashboard') return;
    if (allowedMenus.includes(menuKey)) {
      setAllowedMenus(
        normalizeAllowedMenuSelection(
          allowedMenus.filter((k) => k !== menuKey),
          true,
          role
        )
      );
    } else {
      setAllowedMenus(normalizeAllowedMenuSelection([...allowedMenus, menuKey], true, role));
    }
  }

  function toggleStaffGroupMenus(group: ModuleGroup) {
    const groupKeys = group.items.map((i) => i.key);
    const unlockableKeys = groupKeys.filter((k) => k !== 'dashboard');
    const allSelected = unlockableKeys.every((k) => allowedMenus.includes(k));
    if (allSelected) {
      setAllowedMenus(
        normalizeAllowedMenuSelection(
          allowedMenus.filter((k) => k === 'dashboard' || !groupKeys.includes(k)),
          true,
          role
        )
      );
    } else {
      setAllowedMenus(normalizeAllowedMenuSelection([...allowedMenus, ...groupKeys], true, role));
    }
  }

  function applyStaffDefaultPreset() {
    if (role === 'sekretaris') {
      setAllowedMenus([...SEKRETARIS_DEFAULT_MENUS]);
    } else {
      setAllowedMenus([...ALL_MODULE_KEYS]);
    }
  }

  function selectAllMenus() {
    setAllowedMenus([...ALL_MODULE_KEYS]);
  }

  function clearAllMenus() {
    setAllowedMenus(['dashboard']);
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    setError('');
    setNotice('');
    setListError('');

    if (role !== 'admin' && allowedMenus.length === 0) {
      setError('Pilih minimal satu menu / modul yang boleh diakses.');
      return;
    }

    setSaving(true);
    try {
      const cleanMenus =
        role === 'admin' ? undefined : normalizeAllowedMenuSelection(allowedMenus, true, role);
      const effectiveStaffClassId = role === 'sekretaris' ? staffClassId.trim() : '';
      const effectiveStaffLock =
        role === 'sekretaris' && effectiveStaffClassId !== '' ? staffLockSelection : false;
      if (editingId) {
        const updated = await api.updateUser(editingId, {
          username: username.trim(),
          password,
          name: name.trim(),
          role,
          studentId: null,
          classId: effectiveStaffClassId || null,
          lockLoginSelection: effectiveStaffLock,
          allowedMenus: role === 'admin' ? null : cleanMenus,
        });
        if (editingId === currentUserId && onCurrentUserUpdated) {
          onCurrentUserUpdated(updated);
        }
        setNotice(`Akun "${updated.username}" berhasil diperbarui.`);
      } else {
        const created = await api.createUser({
          username: username.trim(),
          password,
          name: name.trim(),
          role,
          classId: effectiveStaffClassId || undefined,
          lockLoginSelection: effectiveStaffLock,
          allowedMenus: cleanMenus,
        });
        setNotice(`Akun "${created.username}" berhasil ditambahkan.`);
      }
      await onRefresh();
      setShowForm(false);
      setEditingId(null);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal menyimpan akun pengguna.');
    } finally {
      setSaving(false);
    }
  }

  async function handleConfirmDelete(usr: UserAccount) {
    setListError('');
    setNotice('');
    setDeletingId(usr.id);
    try {
      await api.deleteUser(usr.id);
      if (editingId === usr.id) {
        setShowForm(false);
        setEditingId(null);
      }
      setConfirmDeleteId(null);
      setNotice(`Akun "${usr.username}" berhasil dihapus.`);
      await onRefresh();
    } catch (err) {
      setListError(err instanceof Error ? err.message : 'Gagal menghapus akun pengguna.');
    } finally {
      setDeletingId(null);
    }
  }

  // --- Handlers Portal Peserta Didik ---
  function openAddStudentPortal() {
    setEditingStudentUserId(null);
    setStudentPortalUsername(studentPortalUsers.length === 0 ? 'siswa' : '');
    setStudentPortalPassword('123456');
    setStudentPortalName('Portal Peserta Didik');
    setStudentPortalClassId('');
    setStudentPortalStudentId('');
    setStudentPortalLockLogin(true);
    setStudentPortalMenus(['dashboard']);
    setStudentPortalError('');
    setStudentPortalNotice('');
    setStudentListError('');
    setConfirmDeleteStudentUserId(null);
    setShowStudentForm(true);
    scrollToStudentForm();
  }

  function openEditStudentPortal(usr: UserAccount) {
    setEditingStudentUserId(usr.id);
    setStudentPortalUsername(usr.username);
    setStudentPortalPassword(usr.password || '123456');
    setStudentPortalName(usr.name);
    setStudentPortalClassId(usr.classId || '');
    setStudentPortalStudentId(usr.studentId || '');
    setStudentPortalLockLogin(Boolean(usr.lockLoginSelection));
    const hasCustom = Boolean(usr.allowedMenus && usr.allowedMenus.length > 0);
    const normalized = hasCustom ? normalizeAllowedMenuSelection(usr.allowedMenus, true, 'siswa') : [];
    setStudentPortalMenus(normalized.length > 0 ? normalized : ['dashboard']);
    setStudentPortalError('');
    setStudentPortalNotice('');
    setStudentListError('');
    setConfirmDeleteStudentUserId(null);
    setShowStudentForm(true);
    scrollToStudentForm();
  }

  function handleStudentPortalClassChange(nextClassId: string) {
    setStudentPortalClassId(nextClassId);
    if (studentPortalStudentId) {
      const stu = students.find((s) => s.id === studentPortalStudentId);
      if (!stu || (nextClassId && stu.classId !== nextClassId)) {
        setStudentPortalStudentId('');
      }
    }
    if (!editingStudentUserId && !studentPortalStudentId) {
      const cls = classes.find((c) => c.id === nextClassId);
      if (cls) {
        setStudentPortalName(`Portal Peserta Didik · ${cls.name}`);
        if (!studentPortalUsername || studentPortalUsername.startsWith('siswa')) {
          const slug = cls.name
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^_|_$/g, '');
          setStudentPortalUsername(`siswa_${slug}`);
        }
      } else {
        setStudentPortalName('Portal Peserta Didik');
        if (!studentPortalUsername || studentPortalUsername.startsWith('siswa_')) {
          setStudentPortalUsername('siswa');
        }
      }
    }
  }

  function handleStudentPortalStudentSelect(sId: string) {
    setStudentPortalStudentId(sId);
    const foundStu = students.find((s) => s.id === sId);
    if (foundStu) {
      setStudentPortalClassId(foundStu.classId);
      setStudentPortalUsername(foundStu.nis);
      setStudentPortalName(foundStu.name);
    }
  }

  function toggleStudentPortalMenu(menuKey: MenuKey) {
    if (menuKey === 'dashboard') return;
    if (studentPortalMenus.includes(menuKey)) {
      setStudentPortalMenus(
        normalizeAllowedMenuSelection(
          studentPortalMenus.filter((k) => k !== menuKey),
          true,
          'siswa'
        )
      );
    } else {
      setStudentPortalMenus(
        normalizeAllowedMenuSelection([...studentPortalMenus, menuKey], true, 'siswa')
      );
    }
  }

  function togglePortalGroupMenus(group: ModuleGroup) {
    const groupKeys = group.items.map((i) => i.key);
    const unlockableKeys = groupKeys.filter((k) => k !== 'dashboard');
    const allSelected = unlockableKeys.every((k) => studentPortalMenus.includes(k));
    if (allSelected) {
      setStudentPortalMenus(
        normalizeAllowedMenuSelection(
          studentPortalMenus.filter((k) => k === 'dashboard' || !groupKeys.includes(k)),
          true,
          'siswa'
        )
      );
    } else {
      setStudentPortalMenus(
        normalizeAllowedMenuSelection([...studentPortalMenus, ...groupKeys], true, 'siswa')
      );
    }
  }

  async function handleSubmitStudentPortal(e: React.FormEvent) {
    e.preventDefault();
    setStudentPortalError('');
    setStudentPortalNotice('');
    setStudentListError('');

    const cleanPortalPassword = studentPortalPassword.trim();
    if (!cleanPortalPassword) {
      setStudentPortalError('Sandi / Password akun Portal Peserta Didik wajib diisi.');
      return;
    }

    const cleanPortalMenus = normalizeAllowedMenuSelection(studentPortalMenus, true, 'siswa');
    if (cleanPortalMenus.length === 0) {
      setStudentPortalError('Pilih minimal satu modul Portal Peserta Didik yang diizinkan.');
      return;
    }

    setSavingStudentPortal(true);
    try {
      if (editingStudentUserId) {
        const updated = await api.updateUser(editingStudentUserId, {
          username: studentPortalUsername.trim(),
          password: cleanPortalPassword,
          name: studentPortalName.trim(),
          role: 'siswa',
          classId: studentPortalClassId || null,
          studentId: studentPortalStudentId || null,
          lockLoginSelection: studentPortalLockLogin,
          allowedMenus: cleanPortalMenus,
        });
        setStudentPortalNotice(`Akun Portal Peserta Didik "${updated.username}" berhasil diperbarui.`);
      } else {
        const created = await api.createUser({
          username: studentPortalUsername.trim(),
          password: cleanPortalPassword,
          name: studentPortalName.trim(),
          role: 'siswa',
          classId: studentPortalClassId || undefined,
          studentId: studentPortalStudentId || undefined,
          lockLoginSelection: studentPortalLockLogin,
          allowedMenus: cleanPortalMenus,
        });
        setStudentPortalNotice(`Akun Portal Peserta Didik "${created.username}" berhasil ditambahkan.`);
      }
      await onRefresh();
      setShowStudentForm(false);
      setEditingStudentUserId(null);
    } catch (err) {
      setStudentPortalError(
        err instanceof Error ? err.message : 'Gagal menyimpan akun Portal Peserta Didik.'
      );
    } finally {
      setSavingStudentPortal(false);
    }
  }

  async function handleConfirmDeleteStudentPortal(usr: UserAccount) {
    setStudentListError('');
    setStudentPortalNotice('');
    setDeletingStudentUserId(usr.id);
    try {
      await api.deleteUser(usr.id);
      if (editingStudentUserId === usr.id) {
        setShowStudentForm(false);
        setEditingStudentUserId(null);
      }
      setConfirmDeleteStudentUserId(null);
      setStudentPortalNotice(`Akun Portal Peserta Didik "${usr.username}" berhasil dihapus.`);
      await onRefresh();
    } catch (err) {
      setStudentListError(
        err instanceof Error ? err.message : 'Gagal menghapus akun Portal Peserta Didik.'
      );
    } finally {
      setDeletingStudentUserId(null);
    }
  }

  // --- Handlers Login Appearance Settings ---
  async function handleAdminLogoUpload(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setLoginSettingsError('');
    try {
      const resized = await readAndResizeImageFile(file, {
        maxWidth: 420,
        maxHeight: 420,
        preserveAlpha: true,
      });
      setLoginDraft((p) => ({ ...p, logoUrl: resized }));
    } catch (err) {
      setLoginSettingsError(err instanceof Error ? err.message : 'Gagal membaca logo sekolah.');
    }
  }

  async function handleAdminWebsiteLogoUpload(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setLoginSettingsError('');
    try {
      const resized = await readAndResizeImageFile(file, {
        maxWidth: 420,
        maxHeight: 420,
        preserveAlpha: true,
      });
      setLoginDraft((p) => ({ ...p, websiteLogoUrl: resized }));
    } catch (err) {
      setLoginSettingsError(err instanceof Error ? err.message : 'Gagal membaca logo website.');
    }
  }

  async function handleAdminBgUpload(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setLoginSettingsError('');
    try {
      const resized = await readAndResizeImageFile(file, {
        maxWidth: 1600,
        maxHeight: 1000,
        preserveAlpha: false,
      });
      setLoginDraft((p) => ({ ...p, backgroundUrl: resized }));
    } catch (err) {
      setLoginSettingsError(err instanceof Error ? err.message : 'Gagal membaca gambar background.');
    }
  }

  async function handleSaveLoginSettings(e: React.FormEvent) {
    e.preventDefault();
    setLoginSettingsError('');
    setLoginSettingsNotice('');
    setSavingLoginSettings(true);
    try {
      const saved = await api.saveLoginSettings({
        schoolName: loginDraft.schoolName,
        schoolTagline: loginDraft.schoolTagline,
        appName: loginDraft.appName,
        logoUrl: loginDraft.logoUrl,
        websiteLogoUrl: loginDraft.websiteLogoUrl || '',
        backgroundUrl: loginDraft.backgroundUrl,
        backgroundOpacity: loginDraft.backgroundOpacity,
      });
      setLoginDraft(saved);
      await onRefresh();
      setLoginSettingsNotice('Tampilan website, logo, background, & transparansi berhasil disimpan.');
    } catch (err) {
      setLoginSettingsError(
        err instanceof Error ? err.message : 'Gagal menyimpan pengaturan tampilan & logo.'
      );
    } finally {
      setSavingLoginSettings(false);
    }
  }

  async function handleAppBgUpload(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setAppBgError('');
    try {
      const resized = await readAndResizeImageFile(file, {
        maxWidth: 1600,
        maxHeight: 1000,
        preserveAlpha: false,
      });
      setAppBgUrlDraft(resized);
    } catch (err) {
      setAppBgError(err instanceof Error ? err.message : 'Gagal membaca gambar background.');
    }
  }

  async function handleSaveAppBgSettings(e: React.FormEvent) {
    e.preventDefault();
    setAppBgError('');
    setAppBgNotice('');
    setSavingAppBg(true);
    try {
      const saved = await api.saveLoginSettings({
        appBackgroundUrl: appBgUrlDraft,
        appBackgroundOpacity: appBgOpacityDraft,
        appBackgroundColor: appBgColorDraft,
        appWhiteScreenAnim: appWhiteAnimDraft,
      });
      setAppBgUrlDraft(saved.appBackgroundUrl || '');
      setAppBgOpacityDraft(saved.appBackgroundOpacity ?? 80);
      setAppBgColorDraft(saved.appBackgroundColor || '');
      setAppWhiteAnimDraft(saved.appWhiteScreenAnim || 'aurora');
      await onRefresh();
      setAppBgNotice('Background, warna layar & animasi sejuk semua tampilan berhasil disimpan.');
    } catch (err) {
      setAppBgError(
        err instanceof Error ? err.message : 'Gagal menyimpan background semua tampilan.'
      );
    } finally {
      setSavingAppBg(false);
    }
  }

  async function handleNavBgUpload(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    setNavBgError('');
    try {
      const resized = await readAndResizeImageFile(file, {
        maxWidth: 800,
        maxHeight: 1600,
        preserveAlpha: false,
      });
      setNavBgUrlDraft(resized);
    } catch (err) {
      setNavBgError(
        err instanceof Error ? err.message : 'Gagal membaca gambar menu navigasi.'
      );
    }
  }

  async function handleSaveNavBgSettings(e: React.FormEvent) {
    e.preventDefault();
    setNavBgError('');
    setNavBgNotice('');
    setSavingNavBg(true);
    try {
      const saved = await api.saveLoginSettings({
        navBackgroundUrl: navBgUrlDraft,
        navBackgroundOpacity: navBgOpacityDraft,
        navBackgroundColor: navBgColorDraft,
        navWhiteScreenAnim: navWhiteAnimDraft,
        navIconColor: navIconColorDraft,
        navHoverColor: navHoverColorDraft,
        appIconAnimation: appIconAnimDraft,
        navActiveFontColor: navActiveFontDraft,
        navActiveBgColor: navActiveBgDraft,
        navBrandTextAnim: navBrandTextAnimDraft,
        navBrandTextColor: navBrandTextColorDraft,
        navBrandIconAnim: navBrandIconAnimDraft,
        navBrandScreenColor: navBrandScreenColorDraft,
        navBrandScreenAnim: navBrandScreenAnimDraft,
      });
      setNavBgUrlDraft(saved.navBackgroundUrl || '');
      setNavBgOpacityDraft(saved.navBackgroundOpacity ?? 80);
      setNavBgColorDraft(saved.navBackgroundColor || '');
      setNavWhiteAnimDraft(saved.navWhiteScreenAnim || 'aurora');
      setNavIconColorDraft(saved.navIconColor || '');
      setNavHoverColorDraft(saved.navHoverColor || '');
      setAppIconAnimDraft(saved.appIconAnimation || 'float');
      setNavActiveFontDraft(saved.navActiveFontColor || '');
      setNavActiveBgDraft(saved.navActiveBgColor || '');
      setNavBrandTextAnimDraft(saved.navBrandTextAnim || 'aurora');
      setNavBrandTextColorDraft(saved.navBrandTextColor || '');
      setNavBrandIconAnimDraft(saved.navBrandIconAnim || 'breathe');
      setNavBrandScreenColorDraft(saved.navBrandScreenColor || '');
      setNavBrandScreenAnimDraft(saved.navBrandScreenAnim || 'aurora');
      await onRefresh();
      setNavBgNotice(
        'Pengaturan menu navigasi & tampilan Nama di Atas Menu Dashboard berhasil disimpan.'
      );
    } catch (err) {
      setNavBgError(
        err instanceof Error ? err.message : 'Gagal menyimpan pengaturan menu navigasi.'
      );
    } finally {
      setSavingNavBg(false);
    }
  }

  const previewTransparency = Math.max(1, Math.min(100, Math.round(loginDraft.backgroundOpacity)));
  const previewBgOpacity = (100 - previewTransparency) / 100;
  const appPreviewTransparency = Math.max(1, Math.min(100, Math.round(appBgOpacityDraft)));
  const appPreviewBgOpacity = (100 - appPreviewTransparency) / 100;
  const resolvedAppPreviewBgUrl = resolveMediaAssetUrl(appBgUrlDraft);
  const navPreviewTransparency = Math.max(1, Math.min(100, Math.round(navBgOpacityDraft)));
  const navPreviewBgOpacity = (100 - navPreviewTransparency) / 100;
  const resolvedNavPreviewBgUrl = resolveMediaAssetUrl(navBgUrlDraft);
  const isNavPreviewDark = isDarkHexColor(navBgColorDraft) && navPreviewBgOpacity >= 0.45;
  const appPreviewAnimOpacity = appBgColorDraft
    ? appPreviewBgOpacity
    : resolvedAppPreviewBgUrl
    ? 1
    : Math.max(0.28, appPreviewBgOpacity);
  const navPreviewAnimOpacity = resolvedNavPreviewBgUrl
    ? 1
    : Math.max(0.25, navPreviewBgOpacity);
  const isNavBrandPreviewLight = navBrandScreenColorDraft
    ? !isDarkHexColor(navBrandScreenColorDraft)
    : false;
  const navBrandPreviewStyle = {
    ...(navBrandScreenColorDraft ? { '--nbh-screen-color': navBrandScreenColorDraft } : {}),
    ...(navBrandTextColorDraft ? { '--nbh-text-color': navBrandTextColorDraft } : {}),
  } as React.CSSProperties;
  const navActiveBgPreviewMode = !navActiveBgDraft
    ? undefined
    : navActiveBgDraft.startsWith('grad-')
    ? navActiveBgDraft
    : 'solid';
  const navActiveBgPreviewDark =
    navActiveBgPreviewMode === 'solid'
      ? isDarkHexColor(navActiveBgDraft)
        ? '1'
        : '0'
      : undefined;

  const normalizedLoginSettings = normalizeLoginSettings(loginSettings);
  const resolvedWebsiteLogoUrl = resolveMediaAssetUrl(
    normalizedLoginSettings.websiteLogoUrl || normalizedLoginSettings.logoUrl || ''
  );

  const filteredPortalStudents = students
    .filter((s) => s.status === 'Aktif' && (!studentPortalClassId || s.classId === studentPortalClassId))
    .sort((a, b) => a.name.localeCompare(b.name));

  return (
    <div className="space-y-3">
      {/* BAGIAN 1: HEADER RINGKASAN WARNA + AKUN PENGELOLA & PENGAJAR */}
      <div className="bg-white border border-indigo-200/70 rounded-xl overflow-hidden shadow-2xs">
        <div className="h-1 bg-gradient-to-r from-rose-500 via-indigo-500 via-teal-500 to-amber-500" />
        <div className="p-3.5 space-y-3">
          {/* Top Bar */}
          <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
            <div className="flex items-center gap-2.5 min-w-0">
              {resolvedWebsiteLogoUrl ? (
                <img
                  src={resolvedWebsiteLogoUrl}
                  alt="Logo Website"
                  className="w-9 h-9 rounded-lg object-cover border border-indigo-200 shadow-2xs shrink-0"
                />
              ) : (
                <div className="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 via-indigo-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                  <Shield className="w-4 h-4" />
                </div>
              )}
              <div className="min-w-0">
                <h2 className="text-sm sm:text-base font-bold text-slate-900 leading-tight">
                  Administrator Sistem &amp; Hak Akses Menu
                </h2>
                <p className="text-[11px] text-slate-500 leading-snug mt-0.5">
                  Kelola akun pengelola, portal siswa, logo header, dan tampilan latar aplikasi.
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={openAdd}
              className="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 rounded-lg shadow-2xs transition-all whitespace-nowrap shrink-0 cursor-pointer"
            >
              <Plus className="w-3.5 h-3.5" />
              Tambah Akun Baru
            </button>
          </div>

          {/* 4 Kartu Ringkasan Akun Multi-Warna */}
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-2">
            <div className="rounded-lg bg-gradient-to-br from-rose-50 via-white to-pink-50/70 border border-rose-200/80 px-2.5 py-2 flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[10px] font-semibold uppercase tracking-wide text-rose-700">
                  Admin Sistem
                </div>
                <div className="text-base font-bold text-rose-950 font-mono tabular-nums leading-tight">
                  {adminCount}
                </div>
              </div>
              <div className="w-7 h-7 rounded-md bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                <Shield className="w-3.5 h-3.5" />
              </div>
            </div>

            <div className="rounded-lg bg-gradient-to-br from-sky-50 via-white to-indigo-50/70 border border-sky-200/80 px-2.5 py-2 flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[10px] font-semibold uppercase tracking-wide text-sky-700">
                  Guru &amp; Pengajar
                </div>
                <div className="text-base font-bold text-sky-950 font-mono tabular-nums leading-tight">
                  {guruCount}
                </div>
              </div>
              <div className="w-7 h-7 rounded-md bg-sky-100 text-sky-600 flex items-center justify-center shrink-0">
                <UserCheck className="w-3.5 h-3.5" />
              </div>
            </div>

            <div className="rounded-lg bg-gradient-to-br from-amber-50 via-white to-orange-50/70 border border-amber-200/80 px-2.5 py-2 flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[10px] font-semibold uppercase tracking-wide text-amber-700">
                  Sekretaris Kelas
                </div>
                <div className="text-base font-bold text-amber-950 font-mono tabular-nums leading-tight">
                  {sekretarisCount}
                </div>
              </div>
              <div className="w-7 h-7 rounded-md bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                <Users className="w-3.5 h-3.5" />
              </div>
            </div>

            <div className="rounded-lg bg-gradient-to-br from-emerald-50 via-white to-teal-50/70 border border-emerald-200/80 px-2.5 py-2 flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-[10px] font-semibold uppercase tracking-wide text-emerald-700">
                  Portal Siswa
                </div>
                <div className="text-base font-bold text-emerald-950 font-mono tabular-nums leading-tight">
                  {studentPortalUsers.length}
                </div>
              </div>
              <div className="w-7 h-7 rounded-md bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                <GraduationCap className="w-3.5 h-3.5" />
              </div>
            </div>
          </div>

          {notice && (
            <div className="flex items-center justify-between gap-2 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
              <div className="flex items-center gap-1.5 min-w-0">
                <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                <span>{notice}</span>
              </div>
              <button
                type="button"
                onClick={() => setNotice('')}
                className="text-[11px] font-semibold text-emerald-700 hover:text-emerald-950 cursor-pointer shrink-0"
              >
                Tutup
              </button>
            </div>
          )}

          {listError && (
            <div className="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
              {listError}
            </div>
          )}

          {showForm && (
            <form
              ref={formRef}
              onSubmit={handleSubmit}
              className="rounded-xl border border-indigo-200 bg-indigo-50/35 p-3 space-y-2.5"
            >
              <div className="flex items-center justify-between border-b border-indigo-200/70 pb-2">
                <h3 className="text-xs sm:text-sm font-bold text-indigo-950">
                  {editingId
                    ? `Edit Akun: ${username || name}`
                    : role === 'sekretaris'
                    ? 'Tambah Akun Sekretaris Kelas'
                    : 'Tambah Akun & Atur Akses Menu'}
                </h3>
                <button
                  type="button"
                  onClick={() => {
                    setShowForm(false);
                    setEditingId(null);
                  }}
                  className="text-[11px] font-semibold text-slate-500 hover:text-slate-800 cursor-pointer"
                >
                  Tutup
                </button>
              </div>

              {error && (
                <div className="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
                  {error}
                </div>
              )}

              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Username Login
                  </label>
                  <input
                    type="text"
                    required
                    placeholder={role === 'sekretaris' ? 'Contoh: sekretaris' : 'Contoh: guru_matematika'}
                    value={username}
                    onChange={(e) => setUsername(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Sandi / Password
                  </label>
                  <input
                    type="text"
                    required
                    placeholder="Sandi login"
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Nama Lengkap
                  </label>
                  <input
                    type="text"
                    required
                    placeholder={role === 'sekretaris' ? 'Sekretaris Kelas' : 'Nama lengkap pengguna'}
                    value={name}
                    onChange={(e) => setName(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Peran (Role)
                  </label>
                  <select
                    value={role}
                    onChange={(e) => handleRoleChange(e.target.value as Exclude<UserRole, 'siswa'>)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 font-semibold"
                  >
                    <option value="admin">Admin (Hak Total Akses)</option>
                    <option value="guru">Guru (Pengajaran)</option>
                    <option value="sekretaris">Sekretaris Kelas</option>
                  </select>
                </div>
              </div>

              {role === 'sekretaris' && (
                <div className="rounded-lg border border-teal-200 bg-gradient-to-r from-teal-50/80 via-white to-amber-50/60 p-2.5 space-y-2">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <h4 className="text-[11px] font-bold text-teal-950 uppercase tracking-wider">
                      Pengaturan Khusus Sekretaris Kelas
                    </h4>
                    <span className="text-[11px] text-teal-800">
                      Kunci tingkat &amp; kelas saat login bila perlu.
                    </span>
                  </div>

                  <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                    <div>
                      <label
                        htmlFor="sf-sek-grade"
                        className="block text-[11px] font-semibold text-teal-950 mb-1"
                      >
                        1. Tingkat Kelas
                      </label>
                      <select
                        id="sf-sek-grade"
                        value={staffGradeLevel}
                        onChange={(e) => {
                          const nextGrade = e.target.value;
                          setStaffGradeLevel(nextGrade);
                          if (
                            nextGrade &&
                            staffClassId &&
                            !classes.some(
                              (c) =>
                                c.id === staffClassId &&
                                (c.gradeLevel?.trim() || 'Lainnya') === nextGrade
                            )
                          ) {
                            setStaffClassId('');
                            setStaffLockSelection(false);
                          }
                        }}
                        className="w-full px-2.5 py-1.5 text-xs border border-teal-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500"
                      >
                        <option value="">-- Pilih Tingkat Kelas --</option>
                        {staffGradeLevels.map((lvl) => (
                          <option key={lvl} value={lvl}>
                            {lvl}
                          </option>
                        ))}
                      </select>
                    </div>

                    <div>
                      <label
                        htmlFor="sf-sek-class"
                        className="block text-[11px] font-semibold text-teal-950 mb-1"
                      >
                        2. Kelas Akun Sekretaris
                      </label>
                      <select
                        id="sf-sek-class"
                        value={staffClassId}
                        onChange={(e) => {
                          const nextClsId = e.target.value;
                          setStaffClassId(nextClsId);
                          if (!nextClsId) {
                            setStaffLockSelection(false);
                          } else {
                            const clsObj = classes.find((c) => c.id === nextClsId);
                            if (clsObj?.gradeLevel?.trim()) {
                              setStaffGradeLevel(clsObj.gradeLevel.trim());
                            }
                            if (!staffClassId) {
                              setStaffLockSelection(true);
                            }
                          }
                        }}
                        className="w-full px-2.5 py-1.5 text-xs border border-teal-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500"
                      >
                        <option value="">Semua Kelas (Bebas Pilih)</option>
                        {staffClassesByGrade.map((c) => (
                          <option key={c.id} value={c.id}>
                            {c.name}
                          </option>
                        ))}
                      </select>
                    </div>
                  </div>

                  <label
                    className={`flex items-start gap-2.5 p-2 rounded-lg border transition-colors ${
                      staffClassId
                        ? 'bg-white border-teal-200 cursor-pointer hover:bg-teal-50/40'
                        : 'bg-slate-50/80 border-slate-200 opacity-75 cursor-not-allowed'
                    }`}
                  >
                    <input
                      type="checkbox"
                      checked={Boolean(staffClassId && staffLockSelection)}
                      disabled={!staffClassId}
                      onChange={(e) => setStaffLockSelection(e.target.checked)}
                      className="mt-0.5 w-3.5 h-3.5 rounded text-teal-600 focus:ring-teal-500 border-slate-300 cursor-pointer disabled:cursor-not-allowed"
                    />
                    <div>
                      <div className="text-[11px] font-bold text-slate-900 flex items-center gap-1">
                        <Lock className="w-3 h-3 text-amber-600" />
                        <span>Kunci pilihan Tingkat &amp; Kelas saat login</span>
                      </div>
                      <p className="text-[10px] text-slate-600 mt-0.5">
                        {staffClassId
                          ? 'Akun sekretaris kelas ini hanya bisa mengakses dan menginput data pada Tingkat & Kelas tersebut.'
                          : 'Pilih kelas spesifik di atas terlebih dahulu untuk mengaktifkan penguncian.'}
                      </p>
                    </div>
                  </label>
                </div>
              )}

              {role !== 'admin' && (
                <div className="space-y-2 pt-2 border-t border-indigo-200/70">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2">
                      <span className="text-[11px] font-bold text-indigo-950 uppercase tracking-wider">
                        Modul Yang Diizinkan
                      </span>
                      <span className="px-1.5 py-0.5 text-[10px] font-bold font-mono tabular-nums rounded bg-white text-indigo-700 border border-indigo-200">
                        {allowedMenus.length} / {AVAILABLE_MODULES.length}
                      </span>
                    </div>
                    <div className="flex flex-wrap items-center gap-2 text-[11px]">
                      <button
                        type="button"
                        onClick={applyStaffDefaultPreset}
                        className="font-semibold text-teal-700 hover:text-teal-900 cursor-pointer"
                      >
                        {role === 'sekretaris' ? 'Default Sekretaris' : 'Default Guru'}
                      </button>
                      <span className="text-slate-300">|</span>
                      <button
                        type="button"
                        onClick={selectAllMenus}
                        className="font-semibold text-indigo-600 hover:text-indigo-800 cursor-pointer"
                      >
                        Pilih Semua
                      </button>
                      <span className="text-slate-300">|</span>
                      <button
                        type="button"
                        onClick={clearAllMenus}
                        className="font-semibold text-slate-500 hover:text-slate-700 cursor-pointer"
                      >
                        Hapus Semua
                      </button>
                    </div>
                  </div>

                  <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
                    {MODULE_GROUPS.map((group) => {
                      const selectedInGroup = group.items.filter(
                        (i) => i.key === 'dashboard' || allowedMenus.includes(i.key)
                      ).length;
                      const allGroupSelected = selectedInGroup === group.items.length;
                      const hasSubGroups = group.items.some((i) => Boolean(i.subGroup));
                      const subGroups = hasSubGroups ? groupModuleItemsBySubGroup(group.items) : [];
                      const subGroupCardSpan =
                        subGroups.length >= 3
                          ? 'md:col-span-2 xl:col-span-3'
                          : subGroups.length === 2
                          ? 'md:col-span-2'
                          : '';
                      const subGroupGridCols =
                        subGroups.length >= 3
                          ? 'grid-cols-1 md:grid-cols-2 xl:grid-cols-3'
                          : subGroups.length === 2
                          ? 'grid-cols-1 md:grid-cols-2'
                          : 'grid-cols-1';

                      return (
                        <div
                          key={group.id}
                          className={`rounded-lg border border-indigo-200/70 bg-white/95 p-2 flex flex-col gap-1.5 ${subGroupCardSpan}`}
                        >
                          <div className="flex items-center justify-between gap-1.5 pb-1 border-b border-slate-100">
                            <div className="flex items-center gap-1.5 min-w-0">
                              <span className="text-[11px] font-bold text-slate-800 truncate">
                                {group.title}
                              </span>
                              <span className="text-[10px] font-mono tabular-nums font-semibold px-1 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-indigo-700 shrink-0">
                                {selectedInGroup}/{group.items.length}
                              </span>
                            </div>
                            <button
                              type="button"
                              onClick={() => toggleStaffGroupMenus(group)}
                              className="text-[10px] font-semibold text-indigo-600 hover:text-indigo-800 shrink-0 cursor-pointer"
                            >
                              {allGroupSelected ? 'Kosongkan' : 'Pilih Grup'}
                            </button>
                          </div>

                          {hasSubGroups ? (
                            <div className={`grid ${subGroupGridCols} gap-2`}>
                              {subGroups.map((subGrp) => (
                                <div key={subGrp.title} className="space-y-1">
                                  <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-indigo-700">
                                    {subGrp.title}
                                  </div>
                                  {subGrp.items.map((mod) => {
                                    const checked = allowedMenus.includes(mod.key);
                                    return (
                                      <label
                                        key={mod.key}
                                        className={`flex items-center justify-between gap-1.5 px-2 py-1 rounded-md border transition-colors ${
                                          checked
                                            ? 'bg-indigo-50/90 border-indigo-200 text-indigo-950 font-medium cursor-pointer'
                                            : 'bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50 cursor-pointer'
                                        }`}
                                      >
                                        <span className="flex items-center gap-2 min-w-0">
                                          <input
                                            type="checkbox"
                                            checked={checked}
                                            onChange={() => toggleMenuPermission(mod.key)}
                                            className="w-3.5 h-3.5 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300 shrink-0 cursor-pointer"
                                          />
                                          <span className="text-[11px] leading-tight truncate">
                                            {mod.label}
                                          </span>
                                        </span>
                                      </label>
                                    );
                                  })}
                                </div>
                              ))}
                            </div>
                          ) : (
                            <div className="space-y-1">
                              {group.items.map((mod) => {
                                const isLockedDashboard = mod.key === 'dashboard';
                                const checked = isLockedDashboard || allowedMenus.includes(mod.key);
                                return (
                                  <label
                                    key={mod.key}
                                    className={`flex items-center justify-between gap-1.5 px-2 py-1 rounded-md border transition-colors ${
                                      isLockedDashboard
                                        ? 'bg-indigo-100/80 border-indigo-300 text-indigo-950 font-semibold cursor-not-allowed'
                                        : checked
                                        ? 'bg-indigo-50/90 border-indigo-200 text-indigo-950 font-medium cursor-pointer'
                                        : 'bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50 cursor-pointer'
                                    }`}
                                  >
                                    <span className="flex items-center gap-2 min-w-0">
                                      <input
                                        type="checkbox"
                                        checked={checked}
                                        disabled={isLockedDashboard}
                                        onChange={() => toggleMenuPermission(mod.key)}
                                        className="w-3.5 h-3.5 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300 shrink-0 cursor-pointer disabled:opacity-80 disabled:cursor-not-allowed"
                                      />
                                      <span className="text-[11px] leading-tight truncate">
                                        {mod.label}
                                      </span>
                                    </span>
                                    {isLockedDashboard && (
                                      <span className="inline-flex items-center gap-0.5 px-1 py-0.5 rounded bg-white border border-indigo-200 text-[9px] font-bold text-indigo-700 shrink-0">
                                        <Lock className="w-2.5 h-2.5" />
                                        Kunci
                                      </span>
                                    )}
                                  </label>
                                );
                              })}
                            </div>
                          )}
                        </div>
                      );
                    })}
                  </div>
                </div>
              )}

              <div className="flex items-center justify-end gap-2 pt-1">
                <button
                  type="button"
                  onClick={() => {
                    setShowForm(false);
                    setEditingId(null);
                  }}
                  className="px-3 py-1.5 text-xs font-medium text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  disabled={saving}
                  className="px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 disabled:opacity-50 rounded-lg transition-colors cursor-pointer"
                >
                  {saving ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Simpan Akun'}
                </button>
              </div>
            </form>
          )}

          {/* Tabel Akun Pengelola & Pengajar */}
          <div className="border border-indigo-100 rounded-lg overflow-hidden">
            <div className="overflow-x-auto">
              <table className="w-full text-xs">
                <thead>
                  <tr className="border-b border-indigo-100 bg-gradient-to-r from-indigo-50/90 via-violet-50/60 to-sky-50/60 text-left text-[11px] font-bold text-indigo-950">
                    <th className="py-2 px-3 w-10">No</th>
                    <th className="py-2 px-3">Username</th>
                    <th className="py-2 px-3">Nama Lengkap</th>
                    <th className="py-2 px-3">Peran &amp; Akses</th>
                    <th className="py-2 px-3 font-mono">Sandi</th>
                    <th className="py-2 px-3 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {staffUsers.map((usr, idx) => {
                    const isSelf = usr.id === currentUserId;
                    const isConfirming = confirmDeleteId === usr.id;
                    const assignedSekClass =
                      usr.role === 'sekretaris' && usr.classId
                        ? classes.find((c) => c.id === usr.classId)
                        : undefined;
                    const roleBadgeClass =
                      usr.role === 'admin'
                        ? 'bg-rose-50 text-rose-700 border-rose-200'
                        : usr.role === 'guru'
                        ? 'bg-sky-50 text-sky-700 border-sky-200'
                        : 'bg-teal-50 text-teal-700 border-teal-200';
                    const roleLabelText =
                      usr.role === 'admin'
                        ? 'Admin (Akses Penuh)'
                        : usr.role === 'guru'
                        ? 'Guru'
                        : assignedSekClass
                        ? `Sekretaris · ${assignedSekClass.name}`
                        : 'Sekretaris (Semua Kelas)';
                    const normalizedStaffMenus =
                      usr.role === 'admin'
                        ? []
                        : normalizeAllowedMenuSelection(usr.allowedMenus, true, usr.role);

                    return (
                      <tr
                        key={usr.id}
                        className={`transition-colors ${
                          editingId === usr.id
                            ? 'bg-indigo-50/70'
                            : 'hover:bg-indigo-50/35'
                        }`}
                      >
                        <td className="py-2 px-3 font-mono tabular-nums text-slate-500">
                          {idx + 1}
                        </td>
                        <td className="py-2 px-3 font-mono font-semibold text-indigo-900 whitespace-nowrap">
                          {usr.username}
                          {isSelf && (
                            <span className="ml-1.5 text-[10px] font-sans font-bold text-indigo-700 bg-indigo-100 px-1.5 py-0.5 rounded">
                              Aktif
                            </span>
                          )}
                        </td>
                        <td className="py-2 px-3 font-semibold text-slate-900">{usr.name}</td>
                        <td className="py-2 px-3">
                          <div className="flex flex-wrap items-center gap-1.5">
                            <span
                              className={`inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[11px] font-bold ${roleBadgeClass}`}
                            >
                              <Shield className="w-3 h-3" />
                              {roleLabelText}
                            </span>
                            {usr.role === 'sekretaris' && assignedSekClass && (
                              <span
                                className={`inline-flex items-center gap-1 px-1.5 py-0.5 rounded border text-[10px] font-semibold ${
                                  usr.lockLoginSelection
                                    ? 'bg-amber-50 text-amber-800 border-amber-200'
                                    : 'bg-slate-100 text-slate-600 border-slate-200'
                                }`}
                              >
                                {usr.lockLoginSelection && <Lock className="w-2.5 h-2.5" />}
                                {usr.lockLoginSelection ? 'Terkunci' : 'Fleksibel'}
                              </span>
                            )}
                            {usr.role !== 'admin' && (
                              <span className="text-[11px] text-slate-500 font-medium tabular-nums">
                                ·{' '}
                                {usr.allowedMenus && usr.allowedMenus.length > 0
                                  ? `${normalizedStaffMenus.length}/${AVAILABLE_MODULES.length} modul`
                                  : 'Semua modul'}
                              </span>
                            )}
                          </div>
                        </td>
                        <td className="py-2 px-3 font-mono text-xs font-semibold text-slate-700">
                          {usr.password || 'admin'}
                        </td>
                        <td className="py-2 px-3 text-right whitespace-nowrap">
                          {isConfirming ? (
                            <div className="inline-flex items-center justify-end gap-1">
                              <button
                                type="button"
                                disabled={deletingId === usr.id}
                                onClick={() => void handleConfirmDelete(usr)}
                                className="px-2 py-1 text-[11px] font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-md cursor-pointer"
                              >
                                {deletingId === usr.id ? 'Hapus...' : 'Ya, Hapus'}
                              </button>
                              <button
                                type="button"
                                disabled={deletingId === usr.id}
                                onClick={() => setConfirmDeleteId(null)}
                                className="px-2 py-1 text-[11px] font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-md cursor-pointer"
                              >
                                Batal
                              </button>
                            </div>
                          ) : (
                            <div className="inline-flex items-center justify-end gap-1">
                              <button
                                type="button"
                                onClick={() => openEdit(usr)}
                                title="Edit Akun & Akses"
                                className="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-md transition-colors cursor-pointer"
                              >
                                <Edit3 className="w-3 h-3" />
                                Edit
                              </button>
                              {!isSelf && (
                                <button
                                  type="button"
                                  onClick={() => {
                                    setListError('');
                                    setConfirmDeleteId(usr.id);
                                  }}
                                  title="Hapus Akun"
                                  className="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-md transition-colors cursor-pointer"
                                >
                                  <Trash2 className="w-3 h-3" />
                                  Hapus
                                </button>
                              )}
                            </div>
                          )}
                        </td>
                      </tr>
                    );
                  })}
                  {staffUsers.length === 0 && (
                    <tr>
                      <td colSpan={6} className="py-8 text-center text-xs text-slate-500">
                        Belum ada akun pengelola atau pengajar terdaftar.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      {/* BAGIAN 2: PENGATURAN NAMA HEADER, TAMPILAN LOGIN & LOGO */}
      <form
        onSubmit={handleSaveLoginSettings}
        className="bg-white border border-violet-200/80 rounded-xl overflow-hidden shadow-2xs"
      >
        <div className="h-1 w-full bg-gradient-to-r from-violet-500 via-fuchsia-500 to-rose-500" />
        <div className="p-3.5 space-y-2.5">
          <div className="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white flex items-center justify-center shrink-0">
                <SlidersHorizontal className="w-4 h-4" />
              </div>
              <div className="min-w-0">
                <h3 className="text-sm font-bold text-slate-900 leading-tight">
                  Pengaturan Nama Header, Tampilan Login &amp; Logo
                </h3>
                <p className="text-[11px] text-slate-500 leading-snug">
                  Nama di atas menu Dashboard, logo website, logo sekolah, latar login, &amp; transparansi.
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={() => {
                setLoginDraft(createDefaultLoginSettings());
                setLoginSettingsError('');
                setLoginSettingsNotice('');
              }}
              className="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
            >
              <RotateCcw className="w-3 h-3" />
              Reset Default
            </button>
          </div>

          {loginSettingsNotice && (
            <div className="flex items-center gap-1.5 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
              <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
              <span>{loginSettingsNotice}</span>
            </div>
          )}
          {loginSettingsError && (
            <div className="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
              {loginSettingsError}
            </div>
          )}

          <div className="grid grid-cols-1 md:grid-cols-3 gap-2.5">
            <div>
              <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                Nama di Atas Menu Dashboard
              </label>
              <input
                type="text"
                required
                value={loginDraft.appName || 'RuangKelas'}
                onChange={(e) => setLoginDraft((p) => ({ ...p, appName: e.target.value }))}
                className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500 font-bold text-indigo-900"
              />
            </div>
            <div>
              <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                Nama Sekolah di Halaman Login
              </label>
              <input
                type="text"
                required
                value={loginDraft.schoolName}
                onChange={(e) => setLoginDraft((p) => ({ ...p, schoolName: e.target.value }))}
                className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500"
              />
            </div>
            <div>
              <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                Subjudul / Tagline Login
              </label>
              <input
                type="text"
                value={loginDraft.schoolTagline}
                onChange={(e) => setLoginDraft((p) => ({ ...p, schoolTagline: e.target.value }))}
                className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500"
              />
            </div>
          </div>

          {/* Slider Transparansi Login 1-100% */}
          <div className="p-2.5 rounded-lg bg-gradient-to-r from-violet-50/80 via-indigo-50/70 to-fuchsia-50/70 border border-violet-200/70 space-y-1.5">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                <label className="text-[11px] font-bold text-violet-950">
                  Transparansi Background Login (1% – 100%)
                </label>
                <span className="text-[11px] text-slate-600">
                  · Kejelasan gambar:{' '}
                  <strong className="font-mono tabular-nums text-violet-900">
                    {100 - previewTransparency}%
                  </strong>
                </span>
              </div>
              <div className="flex items-center gap-1">
                <input
                  type="number"
                  min={1}
                  max={100}
                  value={loginDraft.backgroundOpacity}
                  onChange={(e) => {
                    const val = Math.max(1, Math.min(100, Math.round(Number(e.target.value) || 1)));
                    setLoginDraft((p) => ({ ...p, backgroundOpacity: val }));
                  }}
                  className="w-14 px-2 py-1 text-xs font-mono tabular-nums font-bold text-center border border-violet-300 rounded-md bg-white"
                />
                <span className="text-xs font-bold text-violet-900">%</span>
              </div>
            </div>
            <input
              type="range"
              min={1}
              max={100}
              value={loginDraft.backgroundOpacity}
              onChange={(e) =>
                setLoginDraft((p) => ({ ...p, backgroundOpacity: Number(e.target.value) }))
              }
              className="w-full accent-violet-600 cursor-pointer"
            />
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-2.5">
            {/* Logo Website */}
            <div className="p-2.5 rounded-lg border border-indigo-200/80 bg-gradient-to-br from-indigo-50/60 to-white space-y-2 flex flex-col justify-between">
              <div className="space-y-1.5">
                <div className="flex items-center justify-between gap-1">
                  <div>
                    <span className="text-[11px] font-bold text-indigo-950 block leading-tight">
                      Logo Website
                    </span>
                    <span className="text-[10px] text-slate-500">Sidebar &amp; Favicon</span>
                  </div>
                  {loginDraft.websiteLogoUrl && (
                    <button
                      type="button"
                      onClick={() =>
                        setExtraDeleteConfirm({
                          title: 'Hapus Logo Website',
                          itemName: 'Logo Website (Header Sidebar & Tab Browser)',
                          message: 'Apakah Anda yakin ingin menghapus logo website saat ini?',
                          onConfirm: () => setLoginDraft((p) => ({ ...p, websiteLogoUrl: '' })),
                        })
                      }
                      className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer"
                    >
                      <Trash2 className="w-3 h-3" />
                      Hapus
                    </button>
                  )}
                </div>
                <div className="h-20 rounded-lg bg-white border border-indigo-100 flex items-center justify-center p-1.5 overflow-hidden">
                  {loginDraft.websiteLogoUrl ? (
                    <img
                      src={resolveMediaAssetUrl(loginDraft.websiteLogoUrl)}
                      alt="Logo website"
                      className="max-h-full max-w-full object-contain"
                    />
                  ) : (
                    <span className="text-[11px] text-slate-400 text-center">Belum ada logo</span>
                  )}
                </div>
                <input
                  type="text"
                  value={loginDraft.websiteLogoUrl || ''}
                  onChange={(e) =>
                    setLoginDraft((p) => ({ ...p, websiteLogoUrl: e.target.value }))
                  }
                  placeholder="URL / path logo (opsional)"
                  aria-label="Input URL Logo Website"
                  className="w-full px-2 py-1 text-[11px] border border-slate-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono"
                />
              </div>
              <input
                ref={websiteLogoInputRef}
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif"
                onChange={handleAdminWebsiteLogoUpload}
                className="hidden"
              />
              <div className="grid grid-cols-2 gap-1.5">
                <button
                  type="button"
                  onClick={() => openMediaModal('websiteLogo')}
                  className="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-indigo-900 bg-white hover:bg-indigo-50 border border-indigo-200 rounded-lg cursor-pointer"
                >
                  <FolderOpen className="w-3 h-3 text-indigo-600 shrink-0" />
                  Drive
                </button>
                <button
                  type="button"
                  onClick={() => websiteLogoInputRef.current?.click()}
                  className="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg cursor-pointer"
                >
                  <ImagePlus className="w-3 h-3 shrink-0" />
                  Unggah
                </button>
              </div>
            </div>

            {/* Logo Sekolah */}
            <div className="p-2.5 rounded-lg border border-violet-200/80 bg-gradient-to-br from-violet-50/60 to-white space-y-2 flex flex-col justify-between">
              <div className="space-y-1.5">
                <div className="flex items-center justify-between gap-1">
                  <div>
                    <span className="text-[11px] font-bold text-violet-950 block leading-tight">
                      Logo Sekolah
                    </span>
                    <span className="text-[10px] text-slate-500">Kartu Halaman Login</span>
                  </div>
                  {loginDraft.logoUrl && (
                    <button
                      type="button"
                      onClick={() =>
                        setExtraDeleteConfirm({
                          title: 'Hapus Logo Sekolah',
                          itemName: 'Logo Sekolah (Kartu Halaman Login)',
                          message: 'Apakah Anda yakin ingin menghapus logo sekolah saat ini?',
                          onConfirm: () => setLoginDraft((p) => ({ ...p, logoUrl: '' })),
                        })
                      }
                      className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer"
                    >
                      <Trash2 className="w-3 h-3" />
                      Hapus
                    </button>
                  )}
                </div>
                <div className="h-20 rounded-lg bg-white border border-violet-100 flex items-center justify-center p-1.5 overflow-hidden">
                  {loginDraft.logoUrl ? (
                    <img
                      src={resolveMediaAssetUrl(loginDraft.logoUrl)}
                      alt="Logo sekolah"
                      className="max-h-full max-w-full object-contain"
                    />
                  ) : (
                    <span className="text-[11px] text-slate-400">Ikon default</span>
                  )}
                </div>
              </div>
              <input
                ref={logoInputRef}
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif"
                onChange={handleAdminLogoUpload}
                className="hidden"
              />
              <div className="grid grid-cols-2 gap-1.5">
                <button
                  type="button"
                  onClick={() => openMediaModal('logo')}
                  className="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-violet-900 bg-white hover:bg-violet-50 border border-violet-200 rounded-lg cursor-pointer"
                >
                  <FolderOpen className="w-3 h-3 text-violet-600 shrink-0" />
                  Drive
                </button>
                <button
                  type="button"
                  onClick={() => logoInputRef.current?.click()}
                  className="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-violet-700 bg-violet-50 hover:bg-violet-100 border border-violet-200 rounded-lg cursor-pointer"
                >
                  <ImagePlus className="w-3 h-3 shrink-0" />
                  Unggah
                </button>
              </div>
            </div>

            {/* Background Login */}
            <div className="p-2.5 rounded-lg border border-teal-200/80 bg-gradient-to-br from-teal-50/60 to-white space-y-2 flex flex-col justify-between">
              <div className="space-y-1.5">
                <div className="flex items-center justify-between gap-1">
                  <div>
                    <span className="text-[11px] font-bold text-teal-950 block leading-tight">
                      Background Login
                    </span>
                    <span className="text-[10px] text-slate-500">Gambar Latar Masuk</span>
                  </div>
                  {loginDraft.backgroundUrl && (
                    <button
                      type="button"
                      onClick={() =>
                        setExtraDeleteConfirm({
                          title: 'Hapus Background Login',
                          itemName: 'Gambar Latar Halaman Masuk',
                          message: 'Apakah Anda yakin ingin menghapus gambar latar halaman login?',
                          onConfirm: () => setLoginDraft((p) => ({ ...p, backgroundUrl: '' })),
                        })
                      }
                      className="inline-flex items-center gap-0.5 text-[10px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer"
                    >
                      <Trash2 className="w-3 h-3" />
                      Hapus
                    </button>
                  )}
                </div>
                <div className="h-20 rounded-lg bg-gradient-to-br from-sky-50 via-teal-50 to-slate-100 border border-teal-100 overflow-hidden flex items-center justify-center">
                  {loginDraft.backgroundUrl ? (
                    <img
                      src={resolveMediaAssetUrl(loginDraft.backgroundUrl)}
                      alt="Background login"
                      className="w-full h-full object-cover"
                    />
                  ) : (
                    <span className="text-[11px] text-slate-500">Tanpa gambar latar</span>
                  )}
                </div>
              </div>
              <input
                ref={bgInputRef}
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif"
                onChange={handleAdminBgUpload}
                className="hidden"
              />
              <div className="grid grid-cols-2 gap-1.5">
                <button
                  type="button"
                  onClick={() => openMediaModal('background')}
                  className="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-teal-900 bg-white hover:bg-teal-50 border border-teal-200 rounded-lg cursor-pointer"
                >
                  <FolderOpen className="w-3 h-3 text-teal-600 shrink-0" />
                  Drive
                </button>
                <button
                  type="button"
                  onClick={() => bgInputRef.current?.click()}
                  className="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg cursor-pointer"
                >
                  <ImagePlus className="w-3 h-3 shrink-0" />
                  Unggah
                </button>
              </div>
            </div>

            {/* Live Preview Login Page & Header Website */}
            <div className="p-2.5 rounded-lg border border-fuchsia-200/80 bg-gradient-to-br from-fuchsia-50/50 via-white to-indigo-50/50 space-y-2 flex flex-col justify-between">
              <div className="space-y-1.5">
                <span className="block text-[11px] font-bold text-slate-800">
                  Pratinjau ({previewTransparency}% Transparan)
                </span>
                <div
                  data-nbh-text-anim={navBrandTextAnimDraft}
                  data-nbh-icon-anim={navBrandIconAnimDraft}
                  data-nbh-screen-anim={navBrandScreenAnimDraft}
                  data-nbh-custom-screen={navBrandScreenColorDraft ? '1' : undefined}
                  data-nbh-screen-light={isNavBrandPreviewLight ? '1' : undefined}
                  style={navBrandPreviewStyle}
                  className="nbh-screen nbh-sheen rounded-md px-2 py-1.5 flex items-center gap-1.5 border border-sky-400/25"
                >
                  <span aria-hidden="true" className="nbh-grid" />
                  <span aria-hidden="true" className="nbh-orb nbh-orb-a" />
                  <span aria-hidden="true" className="nbh-orb nbh-orb-b" />
                  {loginDraft.websiteLogoUrl ? (
                    <div className="nbh-logo-wrap !w-5 !h-5 !p-[1.5px] !rounded-md">
                      <div className="nbh-logo-inner bg-white/95 !rounded-[4.5px]">
                        <img
                          src={resolveMediaAssetUrl(loginDraft.websiteLogoUrl)}
                          alt="Pratinjau logo website"
                          className="nbh-logo-img w-full h-full object-contain"
                        />
                      </div>
                    </div>
                  ) : (
                    <div className="nbh-logo-wrap !w-5 !h-5 !p-[1.5px] !rounded-md">
                      <div className="nbh-logo-inner bg-gradient-to-br from-[#0f2947] via-[#0e4a62] to-[#2e2469] text-sky-100 !rounded-[4.5px]">
                        <Shield className="nbh-logo-icon w-2.5 h-2.5" />
                      </div>
                    </div>
                  )}
                  <span className="nbh-brand-stack relative z-10">
                    <span className="nbh-brand-name text-[12px] font-extrabold truncate">
                      {loginDraft.appName || 'RuangKelas'}
                    </span>
                    <span aria-hidden="true" className="nbh-brand-underline !h-[1.5px] !mt-[1px]" />
                  </span>
                  <span aria-hidden="true" className="nbh-divider" />
                </div>
                <div className="relative h-20 rounded-lg bg-gradient-to-br from-sky-50 via-indigo-50 to-teal-50 overflow-hidden border border-indigo-200 flex flex-col items-center justify-center p-2 text-center">
                  {loginDraft.backgroundUrl && (
                    <img
                      src={resolveMediaAssetUrl(loginDraft.backgroundUrl)}
                      alt="Pratinjau background"
                      className="absolute inset-0 w-full h-full object-cover pointer-events-none"
                      style={{ opacity: previewBgOpacity }}
                    />
                  )}
                  <div className="relative z-10 flex flex-col items-center gap-1">
                    <div className="w-7 h-7 rounded-md bg-white/95 p-0.5 shadow-2xs flex items-center justify-center overflow-hidden">
                      {loginDraft.logoUrl ? (
                        <img
                          src={resolveMediaAssetUrl(loginDraft.logoUrl)}
                          alt="Pratinjau logo"
                          className="w-full h-full object-contain"
                        />
                      ) : (
                        <Shield className="w-3.5 h-3.5 text-indigo-600" />
                      )}
                    </div>
                    <div className="px-1.5 py-0.5 rounded bg-white/90 border border-indigo-100 text-[9px] font-bold text-slate-900 truncate max-w-[150px]">
                      {loginDraft.schoolName}
                    </div>
                  </div>
                </div>
              </div>
              <button
                type="submit"
                disabled={savingLoginSettings}
                className="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-violet-600 to-fuchsia-600 hover:from-violet-700 hover:to-fuchsia-700 disabled:opacity-50 rounded-lg cursor-pointer"
              >
                <Save className="w-3.5 h-3.5" />
                {savingLoginSettings ? 'Menyimpan...' : 'Simpan Tampilan & Logo'}
              </button>
            </div>
          </div>
        </div>
      </form>

      {/* BAGIAN 3: AKUN PORTAL PESERTA DIDIK */}
      <div className="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-2xs">
        <div className="h-1 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500" />
        <div className="p-3.5 space-y-2.5">
          <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-2 border-b border-slate-100">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0">
                <GraduationCap className="w-4 h-4" />
              </div>
              <div className="min-w-0">
                <h3 className="text-sm font-bold text-slate-900 leading-tight">
                  Akun Portal Peserta Didik
                </h3>
                <p className="text-[11px] text-slate-500 leading-snug">
                  Akun, kata sandi, kunci pilihan kelas/siswa, &amp; modul khusus Portal Peserta Didik.
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={openAddStudentPortal}
              className="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-lg shadow-2xs transition-all whitespace-nowrap shrink-0 cursor-pointer"
            >
              <Plus className="w-3.5 h-3.5" />
              Tambah Akun Portal Siswa
            </button>
          </div>

          {studentPortalNotice && (
            <div className="flex items-center gap-1.5 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
              <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
              <span>{studentPortalNotice}</span>
            </div>
          )}

          {studentListError && (
            <div className="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
              {studentListError}
            </div>
          )}

          {showStudentForm && (
            <form
              ref={studentFormRef}
              onSubmit={handleSubmitStudentPortal}
              className="bg-teal-50/40 border border-teal-200 rounded-xl p-3 space-y-2.5"
            >
              <div className="flex items-center justify-between border-b border-teal-200/70 pb-2">
                <h4 className="text-xs sm:text-sm font-bold text-teal-950">
                  {editingStudentUserId
                    ? `Edit Akun Portal: ${studentPortalUsername || studentPortalName}`
                    : 'Tambah Akun Portal Peserta Didik'}
                </h4>
                <button
                  type="button"
                  onClick={() => {
                    setShowStudentForm(false);
                    setEditingStudentUserId(null);
                  }}
                  className="text-[11px] font-semibold text-slate-500 hover:text-slate-800 cursor-pointer"
                >
                  Tutup
                </button>
              </div>

              {studentPortalError && (
                <div className="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
                  {studentPortalError}
                </div>
              )}

              <div className="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Username / Kode Portal
                  </label>
                  <input
                    type="text"
                    required
                    placeholder="Contoh: siswa atau siswa_xa"
                    value={studentPortalUsername}
                    onChange={(e) => setStudentPortalUsername(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-mono focus:outline-none focus:ring-2 focus:ring-teal-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Sandi / Password
                  </label>
                  <input
                    type="text"
                    required
                    placeholder="Sandi login portal siswa"
                    value={studentPortalPassword}
                    onChange={(e) => setStudentPortalPassword(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-mono focus:outline-none focus:ring-2 focus:ring-teal-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Label / Nama Akun Portal
                  </label>
                  <input
                    type="text"
                    required
                    placeholder="Contoh: Portal Peserta Didik"
                    value={studentPortalName}
                    onChange={(e) => setStudentPortalName(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Cakupan Kelas
                  </label>
                  <select
                    value={studentPortalClassId}
                    onChange={(e) => handleStudentPortalClassChange(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                  >
                    <option value="">Semua Kelas</option>
                    {classes.map((cls) => (
                      <option key={cls.id} value={cls.id}>
                        {cls.name} ({cls.gradeLevel})
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Peserta Didik Tertentu <span className="font-normal text-slate-400">(opsional)</span>
                  </label>
                  <select
                    value={studentPortalStudentId}
                    onChange={(e) => handleStudentPortalStudentSelect(e.target.value)}
                    className="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                  >
                    <option value="">Semua Siswa (Akun Bersama)</option>
                    {filteredPortalStudents.map((stu) => (
                      <option key={stu.id} value={stu.id}>
                        {stu.name} ({stu.nis})
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              <label
                className={`flex items-start gap-2.5 p-2.5 rounded-lg border transition-colors cursor-pointer ${
                  studentPortalLockLogin
                    ? 'bg-amber-50/90 border-amber-300 text-amber-950'
                    : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                }`}
              >
                <input
                  type="checkbox"
                  checked={studentPortalLockLogin}
                  onChange={(e) => setStudentPortalLockLogin(e.target.checked)}
                  className="mt-0.5 w-3.5 h-3.5 rounded text-amber-600 focus:ring-amber-500 border-slate-300 shrink-0 cursor-pointer"
                />
                <div className="min-w-0 flex-1">
                  <div className="flex flex-wrap items-center gap-1.5">
                    <span className="inline-flex items-center gap-1 text-[11px] font-bold">
                      <Lock className="w-3 h-3 text-amber-600 shrink-0" />
                      Kunci Pilihan Menu Login (Tingkat, Kelas &amp; Nama Siswa)
                    </span>
                    <span
                      className={`px-1.5 py-0.5 text-[10px] font-bold rounded border ${
                        studentPortalLockLogin
                          ? 'bg-amber-100 text-amber-800 border-amber-300'
                          : 'bg-slate-100 text-slate-600 border-slate-200'
                      }`}
                    >
                      {studentPortalLockLogin ? 'Terkunci Saat Masuk' : 'Fleksibel'}
                    </span>
                  </div>
                  <p className="text-[10px] text-slate-600 mt-0.5 leading-snug">
                    Mengunci pilihan Tingkat, Kelas, dan Nama Siswa di halaman login agar tidak bisa berpindah ke identitas lain.
                  </p>
                </div>
              </label>

              <div className="space-y-2 pt-2 border-t border-teal-200/70">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-2">
                    <span className="text-[11px] font-bold text-teal-950 uppercase tracking-wider">
                      Modul Portal Siswa Yang Diizinkan
                    </span>
                    <span className="px-1.5 py-0.5 text-[10px] font-bold font-mono tabular-nums rounded bg-white text-teal-800 border border-teal-200">
                      {studentPortalMenus.length} / {PORTAL_SELECTABLE_MODULE_KEYS.length}
                    </span>
                  </div>
                  <div className="flex flex-wrap items-center gap-2 text-[11px]">
                    <button
                      type="button"
                      onClick={() => setStudentPortalMenus([...PORTAL_SELECTABLE_MODULE_KEYS])}
                      className="font-semibold text-teal-700 hover:text-teal-900 cursor-pointer"
                    >
                      Pilih Semua
                    </button>
                    <span className="text-slate-300">|</span>
                    <button
                      type="button"
                      onClick={() => setStudentPortalMenus(['dashboard'])}
                      className="font-semibold text-slate-500 hover:text-slate-700 cursor-pointer"
                    >
                      Hapus Semua
                    </button>
                  </div>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
                  {PORTAL_MODULE_GROUPS.map((group) => {
                    const selectedInGroup = group.items.filter(
                      (i) => i.key === 'dashboard' || studentPortalMenus.includes(i.key)
                    ).length;
                    const allGroupSelected = selectedInGroup === group.items.length;
                    const hasSubGroups = group.items.some((i) => Boolean(i.subGroup));
                    const subGroups = hasSubGroups ? groupModuleItemsBySubGroup(group.items) : [];
                    const subGroupCardSpan =
                      subGroups.length >= 3
                        ? 'md:col-span-2 xl:col-span-3'
                        : subGroups.length === 2
                        ? 'md:col-span-2'
                        : '';
                    const subGroupGridCols =
                      subGroups.length >= 3
                        ? 'grid-cols-1 md:grid-cols-2 xl:grid-cols-3'
                        : subGroups.length === 2
                        ? 'grid-cols-1 md:grid-cols-2'
                        : 'grid-cols-1';

                    return (
                      <div
                        key={group.id}
                        className={`rounded-lg border border-teal-200/80 bg-white/95 p-2 flex flex-col gap-1.5 ${subGroupCardSpan}`}
                      >
                        <div className="flex items-center justify-between gap-1.5 pb-1 border-b border-teal-100">
                          <div className="flex items-center gap-1.5 min-w-0">
                            <span className="text-[11px] font-bold text-teal-950 truncate">
                              {group.title}
                            </span>
                            <span className="text-[10px] font-mono tabular-nums font-semibold px-1 py-0.5 rounded bg-teal-50 border border-teal-200 text-teal-700 shrink-0">
                              {selectedInGroup}/{group.items.length}
                            </span>
                          </div>
                          <button
                            type="button"
                            onClick={() => togglePortalGroupMenus(group)}
                            className="text-[10px] font-semibold text-teal-700 hover:text-teal-900 shrink-0 cursor-pointer"
                          >
                            {allGroupSelected ? 'Kosongkan' : 'Pilih Grup'}
                          </button>
                        </div>

                        {hasSubGroups ? (
                          <div className={`grid ${subGroupGridCols} gap-2`}>
                            {subGroups.map((subGrp) => (
                              <div key={subGrp.title} className="space-y-1">
                                <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-teal-700">
                                  {subGrp.title}
                                </div>
                                {subGrp.items.map((mod) => {
                                  const checked = studentPortalMenus.includes(mod.key);
                                  return (
                                    <label
                                      key={mod.key}
                                      className={`flex items-center justify-between gap-1.5 px-2 py-1 rounded-md border transition-colors ${
                                        checked
                                          ? 'bg-teal-50/90 border-teal-300 text-teal-950 font-medium cursor-pointer'
                                          : 'bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50 cursor-pointer'
                                      }`}
                                    >
                                      <span className="flex items-center gap-2 min-w-0">
                                        <input
                                          type="checkbox"
                                          checked={checked}
                                          onChange={() => toggleStudentPortalMenu(mod.key)}
                                          className="w-3.5 h-3.5 rounded text-teal-600 focus:ring-teal-500 border-slate-300 shrink-0 cursor-pointer"
                                        />
                                        <span className="text-[11px] leading-tight truncate">
                                          {mod.label}
                                        </span>
                                      </span>
                                    </label>
                                  );
                                })}
                              </div>
                            ))}
                          </div>
                        ) : (
                          <div className="space-y-1">
                            {group.items.map((mod) => {
                              const isLockedDashboard = mod.key === 'dashboard';
                              const checked =
                                isLockedDashboard || studentPortalMenus.includes(mod.key);
                              return (
                                <label
                                  key={mod.key}
                                  className={`flex items-center justify-between gap-1.5 px-2 py-1 rounded-md border transition-colors ${
                                    isLockedDashboard
                                      ? 'bg-teal-100/80 border-teal-300 text-teal-950 font-semibold cursor-not-allowed'
                                      : checked
                                      ? 'bg-teal-50/90 border-teal-300 text-teal-950 font-medium cursor-pointer'
                                      : 'bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50 cursor-pointer'
                                  }`}
                                >
                                  <span className="flex items-center gap-2 min-w-0">
                                    <input
                                      type="checkbox"
                                      checked={checked}
                                      disabled={isLockedDashboard}
                                      onChange={() => toggleStudentPortalMenu(mod.key)}
                                      className="w-3.5 h-3.5 rounded text-teal-600 focus:ring-teal-500 border-slate-300 shrink-0 cursor-pointer disabled:opacity-80 disabled:cursor-not-allowed"
                                    />
                                    <span className="text-[11px] leading-tight truncate">
                                      {mod.label}
                                    </span>
                                  </span>
                                  {isLockedDashboard && (
                                    <span className="inline-flex items-center gap-0.5 px-1 py-0.5 rounded bg-white border border-teal-200 text-[9px] font-bold text-teal-700 shrink-0">
                                      <Lock className="w-2.5 h-2.5" />
                                      Kunci
                                    </span>
                                  )}
                                </label>
                              );
                            })}
                          </div>
                        )}
                      </div>
                    );
                  })}
                </div>
              </div>

              <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                <span className="text-[11px] text-teal-800 font-medium">
                  Menu Dashboard terkunci sebagai halaman awal; kata sandi wajib diisi.
                </span>
                <div className="flex items-center gap-2 shrink-0">
                  <button
                    type="button"
                    onClick={() => {
                      setShowStudentForm(false);
                      setEditingStudentUserId(null);
                    }}
                    className="px-3 py-1.5 text-xs font-medium text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
                  >
                    Batal
                  </button>
                  <button
                    type="submit"
                    disabled={savingStudentPortal}
                    className="px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 disabled:opacity-50 rounded-lg transition-colors cursor-pointer"
                  >
                    {savingStudentPortal
                      ? 'Menyimpan...'
                      : editingStudentUserId
                      ? 'Simpan Perubahan'
                      : 'Simpan Akun Portal'}
                  </button>
                </div>
              </div>
            </form>
          )}

          <div className="border border-teal-100 rounded-lg overflow-hidden">
            <div className="overflow-x-auto overflow-y-auto overscroll-contain portal-online-scroll max-h-[480px]">
              <table className="w-full text-xs">
                <thead className="sticky top-0 z-10 bg-gradient-to-r from-emerald-50 via-teal-50 to-cyan-50 shadow-[inset_0_-1px_0_0_#99f6e4]">
                  <tr className="text-left text-[11px] font-bold text-teal-950">
                    <th className="py-2 px-3 w-10">No</th>
                    <th className="py-2 px-3">Username Portal</th>
                    <th className="py-2 px-3">Label / Nama</th>
                    <th className="py-2 px-3">Cakupan Kelas &amp; Siswa</th>
                    <th className="py-2 px-3">Modul Diizinkan</th>
                    <th className="py-2 px-3 font-mono">Sandi</th>
                    <th className="py-2 px-3 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {studentPortalUsers.map((usr, idx) => {
                    const assignedClass = usr.classId
                      ? classes.find((c) => c.id === usr.classId)?.name
                      : undefined;
                    const assignedStudent = usr.studentId
                      ? students.find((s) => s.id === usr.studentId)
                      : undefined;
                    const isConfirming = confirmDeleteStudentUserId === usr.id;
                    const activeMenus =
                      usr.allowedMenus && usr.allowedMenus.length > 0
                        ? normalizeAllowedMenuSelection(usr.allowedMenus, true, 'siswa')
                        : (['dashboard'] as MenuKey[]);
                    const allowedLabelItems = activeMenus
                      .map((k) => AVAILABLE_MODULES.find((m) => m.key === k))
                      .filter((m): m is { key: MenuKey; label: string; group: string } => Boolean(m));

                    return (
                      <tr
                        key={usr.id}
                        className={`transition-colors ${
                          editingStudentUserId === usr.id
                            ? 'bg-teal-50/70'
                            : 'hover:bg-teal-50/35'
                        }`}
                      >
                        <td className="py-2 px-3 font-mono tabular-nums text-slate-500">
                          {idx + 1}
                        </td>
                        <td className="py-2 px-3 font-mono font-semibold text-teal-900 whitespace-nowrap">
                          {usr.username}
                        </td>
                        <td className="py-2 px-3 font-semibold text-slate-900">{usr.name}</td>
                        <td className="py-2 px-3">
                          <div className="flex flex-wrap items-center gap-1">
                            <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                              <GraduationCap className="w-3 h-3" />
                              {assignedStudent
                                ? `${assignedStudent.name} (${assignedClass || 'Kelas'})`
                                : assignedClass
                                ? `Kelas ${assignedClass}`
                                : 'Semua Kelas'}
                            </span>
                            <span
                              className={`inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded border text-[10px] font-semibold ${
                                usr.lockLoginSelection
                                  ? 'bg-amber-50 text-amber-800 border-amber-200'
                                  : 'bg-slate-100 text-slate-600 border-slate-200'
                              }`}
                            >
                              {usr.lockLoginSelection && <Lock className="w-2.5 h-2.5" />}
                              {usr.lockLoginSelection ? 'Terkunci' : 'Fleksibel'}
                            </span>
                          </div>
                        </td>
                        <td className="py-2 px-3">
                          <div className="flex flex-wrap items-center gap-1">
                            <span className="text-[11px] font-semibold text-teal-900 tabular-nums mr-1">
                              {activeMenus.length}/{PORTAL_SELECTABLE_MODULE_KEYS.length}:
                            </span>
                            {allowedLabelItems.slice(0, 3).map((item) => (
                              <span
                                key={item.key}
                                className="inline-block px-1.5 py-0.5 text-[10px] font-medium bg-slate-100 text-slate-700 rounded"
                              >
                                {item.label}
                              </span>
                            ))}
                            {allowedLabelItems.length > 3 && (
                              <span className="inline-block px-1.5 py-0.5 text-[10px] font-semibold bg-teal-50 text-teal-700 rounded tabular-nums">
                                +{allowedLabelItems.length - 3} lainnya
                              </span>
                            )}
                          </div>
                        </td>
                        <td className="py-2 px-3 font-mono text-xs font-semibold text-slate-700">
                          {usr.password ? (
                            usr.password
                          ) : (
                            <span className="text-slate-400 italic font-sans font-normal">
                              Tanpa sandi
                            </span>
                          )}
                        </td>
                        <td className="py-2 px-3 text-right whitespace-nowrap">
                          {isConfirming ? (
                            <div className="inline-flex items-center justify-end gap-1">
                              <button
                                type="button"
                                disabled={deletingStudentUserId === usr.id}
                                onClick={() => void handleConfirmDeleteStudentPortal(usr)}
                                className="px-2 py-1 text-[11px] font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-md cursor-pointer"
                              >
                                {deletingStudentUserId === usr.id ? 'Hapus...' : 'Ya, Hapus'}
                              </button>
                              <button
                                type="button"
                                disabled={deletingStudentUserId === usr.id}
                                onClick={() => setConfirmDeleteStudentUserId(null)}
                                className="px-2 py-1 text-[11px] font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-md cursor-pointer"
                              >
                                Batal
                              </button>
                            </div>
                          ) : (
                            <div className="inline-flex items-center justify-end gap-1">
                              <button
                                type="button"
                                onClick={() => openEditStudentPortal(usr)}
                                title="Edit Akun Portal Siswa"
                                className="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 rounded-md transition-colors cursor-pointer"
                              >
                                <Edit3 className="w-3 h-3" />
                                Edit
                              </button>
                              <button
                                type="button"
                                onClick={() => {
                                  setStudentListError('');
                                  setConfirmDeleteStudentUserId(usr.id);
                                }}
                                title="Hapus Akun Portal Siswa"
                                className="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-md transition-colors cursor-pointer"
                              >
                                <Trash2 className="w-3 h-3" />
                                Hapus
                              </button>
                            </div>
                          )}
                        </td>
                      </tr>
                    );
                  })}
                  {studentPortalUsers.length === 0 && (
                    <tr>
                      <td colSpan={7} className="py-6 px-3 text-center text-xs text-slate-500">
                        Belum ada akun Portal Peserta Didik khusus. Klik{' '}
                        <strong>Tambah Akun Portal Siswa</strong> untuk membuat akun &amp; mengatur hak akses.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
            {studentPortalUsers.length > 8 && (
              <div className="px-3 py-1.5 bg-emerald-50/70 border-t border-teal-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-teal-900">
                <span>Menampilkan maksimal 1–8 akun per tampilan tabel</span>
                <span className="font-medium text-teal-700 tabular-nums">
                  Gulir tabel ke bawah untuk melihat total {studentPortalUsers.length} akun
                </span>
              </div>
            )}
          </div>
        </div>
      </div>

      {/* BAGIAN 4: PENGATURAN BACKGROUND & TRANSPARANSI SEMUA TAMPILAN */}
      <form
        onSubmit={handleSaveAppBgSettings}
        className="bg-white border border-sky-200/80 rounded-xl overflow-hidden shadow-2xs"
      >
        <div className="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-500 to-indigo-500" />
        <div className="p-3.5 space-y-2.5">
          <div className="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-600 text-white flex items-center justify-center shrink-0">
                <Palette className="w-4 h-4" />
              </div>
              <div className="min-w-0">
                <h3 className="text-sm font-bold text-slate-900 leading-tight">
                  Pengaturan Background &amp; Transparansi Semua Tampilan
                </h3>
                <p className="text-[11px] text-slate-500 leading-snug">
                  Gambar latar &amp; warna layar beserta tingkat transparansi (1%–100%).
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={() => {
                setAppBgUrlDraft('');
                setAppBgOpacityDraft(80);
                setAppBgColorDraft('');
                setAppWhiteAnimDraft('aurora');
                setAppBgError('');
                setAppBgNotice(
                  'Pratinjau dikembalikan ke setingan default. Klik "Simpan Tampilan Semua Halaman" untuk menerapkan.'
                );
              }}
              className="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
            >
              <RotateCcw className="w-3 h-3" />
              Reset Default
            </button>
          </div>

          {appBgNotice && (
            <div className="flex items-center gap-1.5 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
              <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
              <span>{appBgNotice}</span>
            </div>
          )}
          {appBgError && (
            <div className="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
              {appBgError}
            </div>
          )}

          {/* Slider Transparansi Semua Tampilan 1-100% */}
          <div className="p-2.5 rounded-lg bg-gradient-to-r from-sky-50/80 via-cyan-50/70 to-indigo-50/70 border border-sky-200/80 space-y-1.5">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                <label className="text-[11px] font-bold text-sky-950">
                  Transparansi Background Semua Tampilan (1% – 100%)
                </label>
                <span className="text-[11px] text-slate-600">
                  · Kejelasan latar:{' '}
                  <strong className="font-mono tabular-nums text-sky-900">
                    {100 - appPreviewTransparency}%
                  </strong>
                </span>
              </div>
              <div className="flex items-center gap-1">
                <input
                  type="number"
                  min={1}
                  max={100}
                  value={appBgOpacityDraft}
                  onChange={(e) => {
                    const val = Math.max(1, Math.min(100, Math.round(Number(e.target.value) || 1)));
                    setAppBgOpacityDraft(val);
                  }}
                  className="w-14 px-2 py-1 text-xs font-mono tabular-nums font-bold text-center border border-sky-300 rounded-md bg-white"
                />
                <span className="text-xs font-bold text-sky-900">%</span>
              </div>
            </div>
            <input
              type="range"
              min={1}
              max={100}
              value={appBgOpacityDraft}
              onChange={(e) => setAppBgOpacityDraft(Number(e.target.value))}
              className="w-full accent-sky-600 cursor-pointer"
            />
          </div>

          {/* Layar Pilihan Warna Semua Tampilan */}
          <div className="p-2.5 rounded-lg bg-gradient-to-r from-indigo-50/70 via-white to-sky-50/70 border border-indigo-200/80 space-y-2">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div className="flex items-center gap-1.5">
                <Palette className="w-3.5 h-3.5 text-indigo-600 shrink-0" />
                <span className="text-[11px] font-bold text-slate-900">
                  Layar Pilihan Warna Semua Tampilan
                </span>
                <span className="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono font-semibold text-slate-700">
                  {appBgColorDraft ? appBgColorDraft.toUpperCase() : 'Default'}
                </span>
              </div>
              {appBgColorDraft && (
                <button
                  type="button"
                  onClick={() => setAppBgColorDraft('')}
                  className="text-[11px] font-semibold text-indigo-600 hover:text-indigo-700 cursor-pointer whitespace-nowrap shrink-0"
                >
                  Pakai Default
                </button>
              )}
            </div>
            <div className="flex flex-wrap items-center gap-1.5">
              {SCREEN_COLOR_PRESETS.map((preset) => {
                const isSelected = appBgColorDraft.toLowerCase() === preset.hex;
                return (
                  <button
                    key={preset.label}
                    type="button"
                    onClick={() => setAppBgColorDraft(preset.hex)}
                    title={preset.label}
                    aria-label={`Pilih warna layar ${preset.label}`}
                    className={`inline-flex items-center gap-1.5 px-2 py-1 rounded-lg border text-[10.5px] font-semibold cursor-pointer transition-transform hover:-translate-y-0.5 whitespace-nowrap ${
                      isSelected
                        ? 'border-indigo-600 bg-white text-indigo-900 ring-2 ring-indigo-500/25 shadow-2xs'
                        : 'border-slate-200/90 bg-white text-slate-700 hover:bg-slate-50'
                    }`}
                  >
                    <span
                      className="w-3.5 h-3.5 rounded-md border border-slate-300/80 shrink-0"
                      style={
                        preset.hex
                          ? { backgroundColor: preset.hex }
                          : {
                              backgroundImage:
                                'linear-gradient(135deg, #c7d2fe 0%, #bae6fd 50%, #bbf7d0 100%)',
                            }
                      }
                    />
                    <span>{preset.label}</span>
                  </button>
                );
              })}
              <label
                className="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg border border-dashed border-indigo-400 bg-white hover:bg-indigo-50 text-[10.5px] font-semibold text-indigo-700 cursor-pointer whitespace-nowrap"
                title="Pilih warna kustom"
              >
                <input
                  type="color"
                  value={appBgColorDraft || '#e0f2fe'}
                  onChange={(e) => setAppBgColorDraft(e.target.value.toLowerCase())}
                  className="w-4 h-4 rounded border-0 p-0 bg-transparent cursor-pointer"
                />
                <span>Warna Kustom</span>
              </label>
            </div>
          </div>

          <div className="max-w-2xl mx-auto">
            {/* Gambar Background Semua Tampilan */}
            <div className="p-3 rounded-lg border border-sky-200/80 bg-gradient-to-br from-sky-50/50 to-white space-y-3">
              <div className="space-y-2">
                <div className="flex items-center justify-between gap-2">
                  <span className="text-[11px] font-bold text-slate-800">
                    Gambar Background Semua Tampilan
                  </span>
                  <div className="flex items-center gap-2">
                    <button
                      type="button"
                      onClick={() => setAppBgUrlDraft(DEFAULT_LOGIN_BG_URL)}
                      className="text-[11px] font-semibold text-indigo-600 hover:text-indigo-700 cursor-pointer"
                    >
                      Foto Sekolah
                    </button>
                    {appBgUrlDraft && (
                      <button
                        type="button"
                        onClick={() =>
                          setExtraDeleteConfirm({
                            title: 'Hapus Gambar Background Aplikasi',
                            itemName: 'Gambar Background Semua Tampilan',
                            message: 'Apakah Anda yakin ingin menghapus gambar background semua tampilan?',
                            onConfirm: () => setAppBgUrlDraft(''),
                          })
                        }
                        className="inline-flex items-center gap-0.5 text-[11px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer"
                      >
                        <Trash2 className="w-3 h-3" />
                        Hapus
                      </button>
                    )}
                  </div>
                </div>
                <div className="relative h-32 rounded-lg border border-slate-200 bg-[#f8fafc] overflow-hidden flex items-center justify-center shadow-2xs">
                  <div
                    data-nfc-screen={appWhiteAnimDraft}
                    data-abg-tinted={appBgColorDraft ? '1' : undefined}
                    className="nfc-screen abg-anim-screen border-0 rounded-none shadow-none absolute inset-0 w-full h-full pointer-events-none"
                    style={
                      {
                        opacity: appPreviewAnimOpacity,
                        ...(appBgColorDraft ? { '--abg-tint-color': appBgColorDraft } : {}),
                      } as React.CSSProperties
                    }
                  >
                    <span className="nfc-grid" aria-hidden="true" />
                    <span className="nfc-orb nfc-orb-a" aria-hidden="true" />
                    <span className="nfc-orb nfc-orb-b" aria-hidden="true" />
                    <span className="nfc-sheen" aria-hidden="true" />
                  </div>
                  {resolvedAppPreviewBgUrl ? (
                    <img
                      src={resolvedAppPreviewBgUrl}
                      alt="Background semua tampilan"
                      className="z-10 absolute inset-0 w-full h-full object-cover pointer-events-none"
                      style={{ opacity: appPreviewBgOpacity }}
                    />
                  ) : (
                    <span className="relative z-20 text-[11px] text-slate-700 font-medium px-3 text-center">
                      {appBgColorDraft
                        ? `Warna ${appBgColorDraft.toUpperCase()} · ${appPreviewTransparency}% Transparan`
                        : 'Latar animasi sejuk default (opsional: pilih atau unggah gambar)'}
                    </span>
                  )}
                  <span className="absolute top-2 right-2 z-20 px-1.5 py-0.5 rounded-md bg-white/90 border border-slate-200/90 text-[9.5px] font-mono font-bold text-slate-700 shadow-2xs">
                    {appPreviewTransparency}% Transparan · {100 - appPreviewTransparency}% Jelas
                  </span>
                </div>

                <div className="rounded-lg bg-white/95 border border-sky-200/80 p-2.5 space-y-1.5">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <span className="text-[10.5px] font-bold text-slate-800">
                      Sisipan Animasi Layar Sejuk (10 Variasi)
                    </span>
                    <span className="px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200/80 text-[10px] font-bold text-sky-700">
                      {WHITE_SCREEN_ANIM_OPTIONS.find((w) => w.mode === appWhiteAnimDraft)?.label ||
                        'Aurora Putih'}
                    </span>
                  </div>
                  <div className="grid grid-cols-2 sm:grid-cols-5 gap-1">
                    {WHITE_SCREEN_ANIM_OPTIONS.map((opt) => {
                      const isActive = appWhiteAnimDraft === opt.mode;
                      return (
                        <button
                          key={opt.mode}
                          type="button"
                          onClick={() => setAppWhiteAnimDraft(opt.mode)}
                          className={`inline-flex items-center gap-1 px-1.5 py-1 rounded-md border text-[10px] font-semibold cursor-pointer transition-colors whitespace-nowrap ${
                            isActive
                              ? 'border-sky-600 bg-white text-sky-950 ring-2 ring-sky-500/25 shadow-2xs'
                              : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900'
                          }`}
                        >
                          <span
                            className="w-2.5 h-2.5 rounded-full border border-slate-300 shrink-0"
                            style={{ background: opt.dot }}
                          />
                          <span className="truncate">{opt.label}</span>
                        </button>
                      );
                    })}
                  </div>
                </div>
              </div>
              <input
                ref={appBgInputRef}
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif"
                onChange={handleAppBgUpload}
                className="hidden"
              />
              <div className="grid grid-cols-2 gap-2 pt-1">
                <button
                  type="button"
                  onClick={() => openMediaModal('appBackground')}
                  className="inline-flex items-center justify-center gap-1 px-3 py-1.5 text-xs font-semibold text-sky-900 bg-white hover:bg-sky-50 border border-sky-200 rounded-lg cursor-pointer"
                >
                  <FolderOpen className="w-3.5 h-3.5 text-sky-600 shrink-0" />
                  Pilih dari Drive
                </button>
                <button
                  type="button"
                  onClick={() => appBgInputRef.current?.click()}
                  className="inline-flex items-center justify-center gap-1 px-3 py-1.5 text-xs font-semibold text-sky-700 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-lg cursor-pointer"
                >
                  <ImagePlus className="w-3.5 h-3.5 shrink-0" />
                  Unggah Baru
                </button>
              </div>
              <button
                type="submit"
                disabled={savingAppBg}
                className="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-gradient-to-r from-sky-600 to-indigo-600 hover:from-sky-700 hover:to-indigo-700 disabled:opacity-50 rounded-lg cursor-pointer shadow-2xs"
              >
                <Save className="w-3.5 h-3.5" />
                {savingAppBg ? 'Menyimpan...' : 'Simpan Tampilan Semua Halaman'}
              </button>
            </div>
          </div>
        </div>
      </form>

      {/* BAGIAN 5: PENGATURAN GAMBAR & TRANSPARANSI MENU NAVIGASI */}
      <form
        onSubmit={handleSaveNavBgSettings}
        className="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-2xs"
      >
        <div className="h-1 w-full bg-gradient-to-r from-teal-500 via-emerald-500 to-indigo-500" />
        <div className="p-3.5 space-y-2.5">
          <div className="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-teal-500 to-emerald-600 text-white flex items-center justify-center shrink-0">
                <PanelLeft
                  className={`w-4 h-4 ${
                    appIconAnimDraft === 'none' ? '' : `app-icon-anim-${appIconAnimDraft}`
                  }`}
                />
              </div>
              <div className="min-w-0">
                <h3 className="text-sm font-bold text-slate-900 leading-tight">
                  Pengaturan Gambar &amp; Transparansi Menu Navigasi
                </h3>
                <p className="text-[11px] text-slate-500 leading-snug">
                  Gambar latar, warna layar, animasi ikon gerak, sentuhan, warna font &amp; layar blok menu yang dipilih.
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={() => {
                setNavBgUrlDraft('');
                setNavBgOpacityDraft(80);
                setNavBgColorDraft('');
                setNavWhiteAnimDraft('aurora');
                setNavIconColorDraft('');
                setNavHoverColorDraft('');
                setAppIconAnimDraft('float');
                setNavActiveFontDraft('');
                setNavActiveBgDraft('');
                setNavBrandTextAnimDraft('aurora');
                setNavBrandTextColorDraft('');
                setNavBrandIconAnimDraft('breathe');
                setNavBrandScreenColorDraft('');
                setNavBrandScreenAnimDraft('aurora');
                setNavBgError('');
                setNavBgNotice(
                  'Pratinjau dikembalikan ke setingan default. Klik "Simpan Gambar Menu Navigasi" untuk menerapkan.'
                );
              }}
              className="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer whitespace-nowrap shrink-0"
            >
              <RotateCcw className="w-3 h-3" />
              Reset Default
            </button>
          </div>

          {navBgNotice && (
            <div className="flex items-center gap-1.5 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
              <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 shrink-0" />
              <span>{navBgNotice}</span>
            </div>
          )}
          {navBgError && (
            <div className="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
              {navBgError}
            </div>
          )}

          {/* Slider Transparansi Menu Navigasi 1-100% */}
          <div className="p-2.5 rounded-lg bg-gradient-to-r from-teal-50/80 via-emerald-50/70 to-indigo-50/70 border border-teal-200/80 space-y-1.5">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                <label className="text-[11px] font-bold text-teal-950">
                  Transparansi Gambar Menu Navigasi (1% – 100%)
                </label>
                <span className="text-[11px] text-slate-600">
                  · Kejelasan gambar:{' '}
                  <strong className="font-mono tabular-nums text-teal-900">
                    {100 - navPreviewTransparency}%
                  </strong>
                </span>
              </div>
              <div className="flex items-center gap-1">
                <input
                  type="number"
                  min={1}
                  max={100}
                  value={navBgOpacityDraft}
                  onChange={(e) => {
                    const val = Math.max(1, Math.min(100, Math.round(Number(e.target.value) || 1)));
                    setNavBgOpacityDraft(val);
                  }}
                  className="w-14 px-2 py-1 text-xs font-mono tabular-nums font-bold text-center border border-teal-300 rounded-md bg-white"
                />
                <span className="text-xs font-bold text-teal-900">%</span>
              </div>
            </div>
            <input
              type="range"
              min={1}
              max={100}
              value={navBgOpacityDraft}
              onChange={(e) => setNavBgOpacityDraft(Number(e.target.value))}
              className="w-full accent-teal-600 cursor-pointer"
            />
          </div>

          {/* Tampilan Layar Pilihan Warna Menu Navigasi + Warna Animasi Ikon & Saat Disentuh */}
          <div className="space-y-2">
            {/* Warna Layar Menu Navigasi */}
            <div className="p-2.5 rounded-lg bg-gradient-to-r from-teal-50/70 via-sky-50/60 to-indigo-50/60 border border-teal-200/80 space-y-2">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex items-center gap-1.5">
                  <Palette className="w-3.5 h-3.5 text-teal-600 shrink-0" />
                  <span className="text-[11px] font-bold text-slate-900">
                    Layar Pilihan Warna Menu Navigasi
                  </span>
                  <span className="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono font-semibold text-slate-700">
                    {navBgColorDraft ? navBgColorDraft.toUpperCase() : 'Default'}
                  </span>
                </div>
                {navBgColorDraft && (
                  <button
                    type="button"
                    onClick={() => setNavBgColorDraft('')}
                    className="text-[11px] font-semibold text-teal-700 hover:text-teal-800 cursor-pointer"
                  >
                    Pakai Default
                  </button>
                )}
              </div>
              <div className="flex flex-wrap items-center gap-1.5">
                {SCREEN_COLOR_PRESETS.map((preset) => {
                  const isSelected = navBgColorDraft.toLowerCase() === preset.hex;
                  return (
                    <button
                      key={`nav-bg-${preset.label}`}
                      type="button"
                      onClick={() => setNavBgColorDraft(preset.hex)}
                      title={preset.label}
                      aria-label={`Pilih warna layar menu ${preset.label}`}
                      className={`inline-flex items-center gap-1.5 px-2 py-1 rounded-lg border text-[10.5px] font-semibold cursor-pointer transition-transform hover:-translate-y-0.5 ${
                        isSelected
                          ? 'border-teal-600 bg-white text-teal-900 ring-2 ring-teal-500/25 shadow-2xs'
                          : 'border-slate-200/90 bg-white/80 text-slate-700 hover:bg-white'
                      }`}
                    >
                      <span
                        className="w-3.5 h-3.5 rounded-md border border-slate-300/80 shrink-0"
                        style={
                          preset.hex
                            ? { backgroundColor: preset.hex }
                            : {
                                backgroundImage:
                                  'linear-gradient(180deg, #ffffff 0%, #e0e7ff 55%, #e0f2fe 100%)',
                              }
                        }
                      />
                      <span>{preset.label}</span>
                    </button>
                  );
                })}
                <label
                  className="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg border border-dashed border-teal-400 bg-white hover:bg-teal-50 text-[10.5px] font-semibold text-teal-700 cursor-pointer"
                  title="Pilih warna layar menu kustom"
                >
                  <input
                    type="color"
                    value={navBgColorDraft || '#e0e7ff'}
                    onChange={(e) => setNavBgColorDraft(e.target.value.toLowerCase())}
                    className="w-4 h-4 rounded border-0 p-0 bg-transparent cursor-pointer"
                  />
                  <span>Warna Kustom</span>
                </label>
              </div>
            </div>

            {/* Pilihan Warna Animasi Ikon & Animasi Saat Disentuh */}
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-2.5">
              {/* Warna Animasi Ikon */}
              <div className="p-2.5 rounded-lg border border-indigo-200/80 bg-gradient-to-br from-indigo-50/60 to-white space-y-2">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-1.5">
                    <Sparkles className="w-3.5 h-3.5 text-indigo-600 shrink-0" />
                    <span className="text-[11px] font-bold text-slate-900">
                      Warna Animasi Ikon
                    </span>
                    <span className="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono font-semibold text-slate-700">
                      {navIconColorDraft ? navIconColorDraft.toUpperCase() : 'Default'}
                    </span>
                  </div>
                  {navIconColorDraft && (
                    <button
                      type="button"
                      onClick={() => setNavIconColorDraft('')}
                      className="text-[11px] font-semibold text-indigo-600 hover:text-indigo-700 cursor-pointer"
                    >
                      Reset
                    </button>
                  )}
                </div>
                <div className="flex flex-wrap items-center gap-1.5">
                  {NAV_ACCENT_COLOR_PRESETS.map((preset) => {
                    const isSelected = navIconColorDraft.toLowerCase() === preset.hex;
                    return (
                      <button
                        key={`nav-icon-${preset.label}`}
                        type="button"
                        onClick={() => setNavIconColorDraft(preset.hex)}
                        title={preset.label}
                        aria-label={`Pilih warna animasi ikon ${preset.label}`}
                        className={`inline-flex items-center gap-1 px-1.5 py-1 rounded-lg border text-[10px] font-semibold cursor-pointer transition-transform hover:-translate-y-0.5 ${
                          isSelected
                            ? 'border-indigo-600 bg-white text-indigo-900 ring-2 ring-indigo-500/25 shadow-2xs'
                            : 'border-slate-200/90 bg-white/80 text-slate-700 hover:bg-white'
                        }`}
                      >
                        <span
                          className="w-3 h-3 rounded-md border border-slate-300/80 shrink-0"
                          style={
                            preset.hex
                              ? { backgroundColor: preset.hex }
                              : {
                                  backgroundImage:
                                    'linear-gradient(135deg, #6366f1 0%, #0ea5e9 50%, #10b981 100%)',
                                }
                          }
                        />
                        <span>{preset.label}</span>
                      </button>
                    );
                  })}
                  <label className="inline-flex items-center gap-1 px-1.5 py-1 rounded-lg border border-dashed border-indigo-400 bg-white hover:bg-indigo-50 text-[10px] font-semibold text-indigo-700 cursor-pointer">
                    <input
                      type="color"
                      value={navIconColorDraft || '#4f46e5'}
                      onChange={(e) => setNavIconColorDraft(e.target.value.toLowerCase())}
                      className="w-3.5 h-3.5 rounded border-0 p-0 bg-transparent cursor-pointer"
                    />
                    <span>Kustom</span>
                  </label>
                </div>
              </div>

              {/* Warna Animasi Saat Disentuh */}
              <div className="p-2.5 rounded-lg border border-rose-200/80 bg-gradient-to-br from-rose-50/50 to-white space-y-2">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-1.5">
                    <MousePointerClick className="w-3.5 h-3.5 text-rose-600 shrink-0" />
                    <span className="text-[11px] font-bold text-slate-900">
                      Warna Animasi Saat Disentuh
                    </span>
                    <span className="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono font-semibold text-slate-700">
                      {navHoverColorDraft ? navHoverColorDraft.toUpperCase() : 'Default'}
                    </span>
                  </div>
                  {navHoverColorDraft && (
                    <button
                      type="button"
                      onClick={() => setNavHoverColorDraft('')}
                      className="text-[11px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer"
                    >
                      Reset
                    </button>
                  )}
                </div>
                <div className="flex flex-wrap items-center gap-1.5">
                  {NAV_ACCENT_COLOR_PRESETS.map((preset) => {
                    const isSelected = navHoverColorDraft.toLowerCase() === preset.hex;
                    return (
                      <button
                        key={`nav-hover-${preset.label}`}
                        type="button"
                        onClick={() => setNavHoverColorDraft(preset.hex)}
                        title={preset.label}
                        aria-label={`Pilih warna animasi saat disentuh ${preset.label}`}
                        className={`inline-flex items-center gap-1 px-1.5 py-1 rounded-lg border text-[10px] font-semibold cursor-pointer transition-transform hover:-translate-y-0.5 ${
                          isSelected
                            ? 'border-rose-600 bg-white text-rose-900 ring-2 ring-rose-500/25 shadow-2xs'
                            : 'border-slate-200/90 bg-white/80 text-slate-700 hover:bg-white'
                        }`}
                      >
                        <span
                          className="w-3 h-3 rounded-md border border-slate-300/80 shrink-0"
                          style={
                            preset.hex
                              ? { backgroundColor: preset.hex }
                              : {
                                  backgroundImage:
                                    'linear-gradient(135deg, #f43f5e 0%, #f59e0b 50%, #6366f1 100%)',
                                }
                          }
                        />
                        <span>{preset.label}</span>
                      </button>
                    );
                  })}
                  <label className="inline-flex items-center gap-1 px-1.5 py-1 rounded-lg border border-dashed border-rose-400 bg-white hover:bg-rose-50 text-[10px] font-semibold text-rose-700 cursor-pointer">
                    <input
                      type="color"
                      value={navHoverColorDraft || '#e11d48'}
                      onChange={(e) => setNavHoverColorDraft(e.target.value.toLowerCase())}
                      className="w-3.5 h-3.5 rounded border-0 p-0 bg-transparent cursor-pointer"
                    />
                    <span>Kustom</span>
                  </label>
                </div>
              </div>
            </div>

            {/* Animasi Ikon Gerak & Macam Warna Font Saat Menu Dipilih */}
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-2.5">
              {/* Pilihan Animasi Ikon Gerak */}
              <div className="p-2.5 rounded-lg bg-gradient-to-br from-amber-50/70 via-white to-sky-50/60 border border-amber-200/80 space-y-2">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-1.5">
                    <Sparkles
                      className={`w-3.5 h-3.5 text-amber-600 shrink-0 ${
                        appIconAnimDraft === 'none' ? '' : `app-icon-anim-${appIconAnimDraft}`
                      }`}
                    />
                    <span className="text-[11px] font-bold text-slate-900">
                      Animasi Ikon Gerak
                    </span>
                    <span className="px-1.5 py-0.5 rounded bg-gradient-to-r from-rose-50 via-amber-50 to-sky-50 border border-amber-200 text-[9.5px] font-semibold text-amber-800">
                      Gerak Berwarna
                    </span>
                  </div>
                  <span className="px-1.5 py-0.5 rounded bg-white border border-amber-200 text-[10px] font-semibold text-amber-800">
                    {APP_ICON_ANIMATION_OPTIONS.find((o) => o.mode === appIconAnimDraft)?.label ||
                      'Melayang'}
                  </span>
                </div>
                <div className="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-3 gap-1.5">
                  {APP_ICON_ANIMATION_OPTIONS.map((opt) => {
                    const isSelected = appIconAnimDraft === opt.mode;
                    const PreviewIcon =
                      opt.mode === 'float'
                        ? GraduationCap
                        : opt.mode === 'swing'
                        ? Award
                        : opt.mode === 'pulse'
                        ? Sparkles
                        : opt.mode === 'orbit'
                        ? Settings
                        : opt.mode === 'rainbow-float'
                        ? Palette
                        : opt.mode === 'prism-bounce'
                        ? Sparkles
                        : opt.mode === 'aurora-spin'
                        ? RefreshCw
                        : opt.mode === 'neon-wave'
                        ? Award
                        : LayoutDashboard;
                    return (
                      <button
                        key={opt.mode}
                        type="button"
                        onClick={() => setAppIconAnimDraft(opt.mode)}
                        title={opt.desc}
                        className={`relative flex flex-col items-center justify-center gap-1 px-1.5 py-2 rounded-lg border text-center cursor-pointer transition-colors ${
                          isSelected
                            ? opt.colorful
                              ? 'border-fuchsia-500 bg-gradient-to-br from-rose-50/90 via-amber-50/80 to-sky-50/90 text-slate-900 ring-2 ring-fuchsia-400/25 shadow-2xs'
                              : 'border-amber-500 bg-amber-50/90 text-amber-950 ring-2 ring-amber-400/25 shadow-2xs'
                            : opt.colorful
                            ? 'border-rose-200/80 bg-gradient-to-br from-white via-amber-50/35 to-sky-50/45 text-slate-800 hover:bg-white'
                            : 'border-slate-200/90 bg-white/85 text-slate-700 hover:bg-white'
                        }`}
                      >
                        <span
                          className={`w-6 h-6 rounded-md flex items-center justify-center ${
                            opt.colorful
                              ? isSelected
                                ? 'bg-white ring-2 ring-fuchsia-400/60 shadow-2xs'
                                : 'bg-gradient-to-br from-rose-100/80 via-amber-100/80 to-sky-100/80'
                              : isSelected
                              ? 'bg-gradient-to-br from-amber-500 to-orange-500 text-white'
                              : 'bg-slate-100 text-indigo-600'
                          }`}
                        >
                          <PreviewIcon className={`w-3.5 h-3.5 ${opt.animClass}`} />
                        </span>
                        <span className="text-[10px] font-semibold leading-tight">{opt.label}</span>
                      </button>
                    );
                  })}
                </div>
              </div>

              {/* Pilihan Macam Warna Font Saat Posisi Dipilih / Menu Aktif */}
              <div
                data-nfc-screen={navWhiteAnimDraft}
                className="nfc-screen rounded-xl p-3 space-y-2"
              >
                <span className="nfc-grid" aria-hidden="true" />
                <span className="nfc-orb nfc-orb-a" aria-hidden="true" />
                <span className="nfc-orb nfc-orb-b" aria-hidden="true" />
                <span className="nfc-sheen" aria-hidden="true" />

                <div className="relative z-10 flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-1.5">
                    <Type className="w-3.5 h-3.5 text-violet-600 shrink-0" />
                    <span className="text-[11px] font-bold text-slate-900">
                      Warna Font Saat Menu Dipilih
                    </span>
                    <span className="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono font-semibold text-slate-700">
                      {navActiveFontDraft
                        ? navActiveFontDraft.startsWith('grad-')
                          ? ACTIVE_MENU_FONT_GRADIENT_PRESETS.find(
                              (g) => g.value === navActiveFontDraft
                            )?.label || navActiveFontDraft
                          : navActiveFontDraft.toUpperCase()
                        : 'Default'}
                    </span>
                  </div>
                  {navActiveFontDraft && (
                    <button
                      type="button"
                      onClick={() => setNavActiveFontDraft('')}
                      className="text-[11px] font-semibold text-violet-600 hover:text-violet-700 cursor-pointer"
                    >
                      Reset
                    </button>
                  )}
                </div>
                <div className="relative z-10 flex flex-wrap items-center gap-1">
                  {ACTIVE_MENU_FONT_SOLID_PRESETS.map((preset) => {
                    const isSelected = navActiveFontDraft.toLowerCase() === preset.value;
                    return (
                      <button
                        key={`font-solid-${preset.label}`}
                        type="button"
                        onClick={() => setNavActiveFontDraft(preset.value)}
                        title={preset.label}
                        className={`inline-flex items-center gap-1 px-1.5 py-1 rounded-md border text-[10px] font-semibold cursor-pointer ${
                          isSelected
                            ? 'border-violet-600 bg-white text-violet-950 ring-2 ring-violet-500/25 shadow-2xs'
                            : 'border-slate-200/90 bg-white text-slate-700 hover:bg-slate-50'
                        }`}
                      >
                        <span
                          className="w-3 h-3 rounded border border-slate-300 shrink-0 flex items-center justify-center text-[8px] font-extrabold"
                          style={
                            preset.value
                              ? {
                                  backgroundColor: preset.value,
                                  color: isDarkHexColor(preset.value) ? '#fff' : '#0f172a',
                                }
                              : { backgroundColor: '#4f46e5', color: '#fff' }
                          }
                        >
                          A
                        </span>
                        <span>{preset.label}</span>
                      </button>
                    );
                  })}
                  <label className="inline-flex items-center gap-1 px-1.5 py-1 rounded-md border border-dashed border-violet-400 bg-white hover:bg-violet-50 text-[10px] font-semibold text-violet-700 cursor-pointer">
                    <input
                      type="color"
                      value={
                        navActiveFontDraft && !navActiveFontDraft.startsWith('grad-')
                          ? navActiveFontDraft
                          : '#fef08a'
                      }
                      onChange={(e) => setNavActiveFontDraft(e.target.value.toLowerCase())}
                      className="w-3.5 h-3.5 rounded border-0 p-0 bg-transparent cursor-pointer"
                    />
                    <span>Kustom</span>
                  </label>
                </div>
                <div className="relative z-10 flex flex-wrap items-center gap-1 pt-0.5">
                  {ACTIVE_MENU_FONT_GRADIENT_PRESETS.map((grad) => {
                    const isSelected = navActiveFontDraft === grad.value;
                    return (
                      <button
                        key={grad.value}
                        type="button"
                        onClick={() => setNavActiveFontDraft(grad.value)}
                        className={`inline-flex items-center gap-1.5 px-2 py-1 rounded-md border text-[10px] font-semibold cursor-pointer transition-colors whitespace-nowrap ${
                          isSelected
                            ? 'border-indigo-600 bg-white text-indigo-950 ring-2 ring-indigo-500/30 shadow-2xs'
                            : 'border-slate-200/90 bg-white text-slate-800 hover:bg-slate-50'
                        }`}
                      >
                        <span
                          className={`w-3.5 h-3.5 rounded-sm border border-slate-300 shrink-0 ${grad.swatchClass}`}
                        />
                        <span>{grad.label}</span>
                      </button>
                    );
                  })}
                </div>
              </div>
            </div>

            {/* Setingan Khusus: Nama di Atas Menu Dashboard */}
            <div className="p-3 rounded-xl bg-gradient-to-br from-slate-900/[0.03] via-indigo-50/70 to-cyan-50/70 border border-indigo-200/90 space-y-2.5">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex items-center gap-2">
                  <div className="w-7 h-7 rounded-lg bg-gradient-to-br from-sky-600 via-indigo-600 to-fuchsia-600 text-white flex items-center justify-center shrink-0">
                    <Sparkles className="w-3.5 h-3.5" />
                  </div>
                  <div>
                    <h4 className="text-[12px] font-bold text-slate-900 leading-tight">
                      Nama di Atas Menu Dashboard
                    </h4>
                    <p className="text-[10.5px] text-slate-600 leading-snug">
                      Atur sendiri animasi warna teks, animasi ikon gerak, serta warna layar &amp; animasi latar header.
                    </p>
                  </div>
                </div>
                <button
                  type="button"
                  onClick={() => {
                    setNavBrandTextAnimDraft('aurora');
                    setNavBrandTextColorDraft('');
                    setNavBrandIconAnimDraft('breathe');
                    setNavBrandScreenColorDraft('');
                    setNavBrandScreenAnimDraft('aurora');
                  }}
                  className="inline-flex items-center gap-1 px-2 py-1 text-[10.5px] font-semibold text-indigo-700 bg-white hover:bg-indigo-50 border border-indigo-200 rounded-md cursor-pointer"
                >
                  <RotateCcw className="w-3 h-3" />
                  Reset Header
                </button>
              </div>

              {/* Pratinjau Langsung Header Nama di Atas Menu Dashboard */}
              <div className="rounded-lg overflow-hidden border border-slate-300/70 shadow-2xs">
                <div
                  aria-hidden="true"
                  className="nbh-ribbon"
                  data-nbh-screen-anim={navBrandScreenAnimDraft}
                />
                <div
                  data-nbh-text-anim={navBrandTextAnimDraft}
                  data-nbh-icon-anim={navBrandIconAnimDraft}
                  data-nbh-screen-anim={navBrandScreenAnimDraft}
                  data-nbh-custom-screen={navBrandScreenColorDraft ? '1' : undefined}
                  data-nbh-screen-light={isNavBrandPreviewLight ? '1' : undefined}
                  style={navBrandPreviewStyle}
                  className="nav-header-bar nbh-screen nbh-sheen h-14 px-3.5 flex items-center justify-between gap-2"
                >
                  <span aria-hidden="true" className="nbh-grid" />
                  <span aria-hidden="true" className="nbh-orb nbh-orb-a" />
                  <span aria-hidden="true" className="nbh-orb nbh-orb-b" />
                  <div className="nbh-brand-btn relative z-10 flex items-center gap-2.5 min-w-0">
                    <div className="nbh-logo-wrap !w-9 !h-9">
                      {loginDraft.websiteLogoUrl ? (
                        <div className="nbh-logo-inner bg-white/95 p-0.5">
                          <img
                            src={resolveMediaAssetUrl(loginDraft.websiteLogoUrl)}
                            alt="Logo Header"
                            className="nbh-logo-img w-full h-full rounded-[7px] object-contain"
                          />
                        </div>
                      ) : (
                        <div className="nbh-logo-inner bg-gradient-to-br from-[#0f2947] via-[#0e4a62] to-[#2e2469] text-sky-100">
                          <GraduationCap className="nbh-logo-icon w-4 h-4" />
                        </div>
                      )}
                    </div>
                    <span className="nbh-brand-stack">
                      <span className="nbh-brand-name text-[20px] font-extrabold tracking-tight truncate whitespace-nowrap">
                        {loginDraft.appName || 'RuangKelas'}
                      </span>
                      <span aria-hidden="true" className="nbh-brand-underline" />
                    </span>
                  </div>
                  <span aria-hidden="true" className="nbh-divider" />
                </div>
              </div>

              <div className="grid grid-cols-1 lg:grid-cols-2 gap-2.5">
                {/* 1. Animasi Warna Teks */}
                <div className="p-2.5 rounded-lg bg-white/90 border border-fuchsia-200/80 space-y-2">
                  <div className="flex flex-wrap items-center justify-between gap-1.5">
                    <div className="flex items-center gap-1.5">
                      <Type className="w-3.5 h-3.5 text-fuchsia-600 shrink-0" />
                      <span className="text-[11px] font-bold text-slate-900">
                        Animasi Warna Nama
                      </span>
                    </div>
                    <span className="px-1.5 py-0.5 rounded bg-fuchsia-50 border border-fuchsia-200 text-[10px] font-semibold text-fuchsia-800">
                      {NAV_BRAND_TEXT_ANIM_OPTIONS.find((o) => o.mode === navBrandTextAnimDraft)?.label ||
                        'Aurora'}
                    </span>
                  </div>
                  <div className="flex flex-wrap items-center gap-1.5">
                    {NAV_BRAND_TEXT_ANIM_OPTIONS.map((opt) => {
                      const isSelected = navBrandTextAnimDraft === opt.mode;
                      return (
                        <button
                          key={`brand-text-${opt.mode}`}
                          type="button"
                          onClick={() => setNavBrandTextAnimDraft(opt.mode)}
                          className={`inline-flex items-center gap-1.5 px-2 py-1 rounded-lg border text-[10.5px] font-semibold cursor-pointer transition-transform hover:-translate-y-0.5 ${
                            isSelected
                              ? 'border-fuchsia-600 bg-fuchsia-50 text-fuchsia-950 ring-2 ring-fuchsia-500/25 shadow-2xs'
                              : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                          }`}
                        >
                          <span
                            className="w-3.5 h-3.5 rounded-full border border-slate-300/80 shrink-0"
                            style={{ backgroundImage: opt.swatch }}
                          />
                          <span>{opt.label}</span>
                        </button>
                      );
                    })}
                  </div>
                  {navBrandTextAnimDraft === 'static' && (
                    <div className="pt-1.5 border-t border-slate-100 space-y-1.5">
                      <span className="block text-[10px] font-semibold text-slate-600">
                        Pilih Warna Teks Solid:
                      </span>
                      <div className="flex flex-wrap items-center gap-1">
                        {NAV_BRAND_TEXT_COLOR_PRESETS.map((preset) => {
                          const isSelected = navBrandTextColorDraft.toLowerCase() === preset.hex;
                          return (
                            <button
                              key={`brand-txt-col-${preset.label}`}
                              type="button"
                              onClick={() => setNavBrandTextColorDraft(preset.hex)}
                              className={`inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md border text-[10px] font-semibold cursor-pointer ${
                                isSelected
                                  ? 'border-fuchsia-600 bg-fuchsia-50 text-fuchsia-950'
                                  : 'border-slate-200 bg-white text-slate-700'
                              }`}
                            >
                              <span
                                className="w-2.5 h-2.5 rounded-sm border border-slate-300 shrink-0"
                                style={{
                                  backgroundColor: preset.hex || (isNavBrandPreviewLight ? '#0f172a' : '#f8fafc'),
                                }}
                              />
                              <span>{preset.label}</span>
                            </button>
                          );
                        })}
                        <label className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md border border-dashed border-fuchsia-400 bg-white text-[10px] font-semibold text-fuchsia-700 cursor-pointer">
                          <input
                            type="color"
                            value={navBrandTextColorDraft || (isNavBrandPreviewLight ? '#0f172a' : '#ffffff')}
                            onChange={(e) => setNavBrandTextColorDraft(e.target.value.toLowerCase())}
                            className="w-3 h-3 rounded border-0 p-0 bg-transparent cursor-pointer"
                          />
                          <span>Kustom</span>
                        </label>
                      </div>
                    </div>
                  )}
                </div>

                {/* 2. Animasi Ikon Gerak */}
                <div className="p-2.5 rounded-lg bg-white/90 border border-amber-200/80 space-y-2">
                  <div className="flex flex-wrap items-center justify-between gap-1.5">
                    <div className="flex items-center gap-1.5">
                      <GraduationCap className="w-3.5 h-3.5 text-amber-600 shrink-0" />
                      <span className="text-[11px] font-bold text-slate-900">
                        Animasi Ikon Gerak Header
                      </span>
                    </div>
                    <span className="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-[10px] font-semibold text-amber-800">
                      {NAV_BRAND_ICON_ANIM_OPTIONS.find((o) => o.mode === navBrandIconAnimDraft)?.label ||
                        'Bernapas'}
                    </span>
                  </div>
                  <div className="grid grid-cols-2 sm:grid-cols-5 lg:grid-cols-5 gap-1">
                    {NAV_BRAND_ICON_ANIM_OPTIONS.map((opt) => {
                      const isSelected = navBrandIconAnimDraft === opt.mode;
                      return (
                        <button
                          key={`brand-icon-${opt.mode}`}
                          type="button"
                          onClick={() => setNavBrandIconAnimDraft(opt.mode)}
                          className={`flex flex-col items-center justify-center gap-1 px-1 py-1.5 rounded-lg border text-center cursor-pointer transition-colors ${
                            isSelected
                              ? 'border-amber-500 bg-amber-50 text-amber-950 ring-2 ring-amber-400/25 shadow-2xs'
                              : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                          }`}
                        >
                          <span
                            className={`w-5 h-5 rounded-md flex items-center justify-center ${
                              isSelected
                                ? 'bg-gradient-to-br from-[#0f2947] to-[#0e4a62] text-sky-200'
                                : 'bg-slate-100 text-indigo-600'
                            }`}
                          >
                            <GraduationCap className={`w-3 h-3 ${opt.animClass}`} />
                          </span>
                          <span className="text-[9.5px] font-semibold leading-tight">{opt.label}</span>
                        </button>
                      );
                    })}
                  </div>
                </div>
              </div>

              {/* 3. Layar Warna & Animasi Latar Header */}
              <div className="p-2.5 rounded-lg bg-white/90 border border-sky-200/80 space-y-2">
                <div className="flex flex-wrap items-center justify-between gap-1.5">
                  <div className="flex items-center gap-1.5">
                    <Palette className="w-3.5 h-3.5 text-sky-600 shrink-0" />
                    <span className="text-[11px] font-bold text-slate-900">
                      Layar Warna &amp; Animasi Latar Header
                    </span>
                    <span className="px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200 text-[10px] font-mono font-semibold text-sky-900">
                      {navBrandScreenColorDraft ? navBrandScreenColorDraft.toUpperCase() : 'Default'}
                    </span>
                  </div>
                  {navBrandScreenColorDraft && (
                    <button
                      type="button"
                      onClick={() => setNavBrandScreenColorDraft('')}
                      className="text-[10.5px] font-semibold text-sky-700 hover:text-sky-800 cursor-pointer"
                    >
                      Pakai Default
                    </button>
                  )}
                </div>
                <div className="flex flex-wrap items-center gap-1.5">
                  {NAV_BRAND_SCREEN_COLOR_PRESETS.map((preset) => {
                    const isSelected = navBrandScreenColorDraft.toLowerCase() === preset.hex;
                    return (
                      <button
                        key={`brand-screen-col-${preset.label}`}
                        type="button"
                        onClick={() => setNavBrandScreenColorDraft(preset.hex)}
                        className={`inline-flex items-center gap-1 px-1.5 py-1 rounded-md border text-[10px] font-semibold cursor-pointer ${
                          isSelected
                            ? 'border-sky-600 bg-sky-50 text-sky-950 ring-2 ring-sky-500/20 shadow-2xs'
                            : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                        }`}
                      >
                        <span
                          className="w-3.5 h-3 rounded-sm border border-slate-300/80 shrink-0"
                          style={
                            preset.hex
                              ? { backgroundColor: preset.hex }
                              : {
                                  backgroundImage:
                                    'linear-gradient(125deg, #091326 0%, #0f2c4c 45%, #241b52 100%)',
                                }
                          }
                        />
                        <span>{preset.label}</span>
                      </button>
                    );
                  })}
                  <label className="inline-flex items-center gap-1 px-1.5 py-1 rounded-md border border-dashed border-sky-500 bg-white hover:bg-sky-50 text-[10px] font-semibold text-sky-800 cursor-pointer">
                    <input
                      type="color"
                      value={navBrandScreenColorDraft || '#0f2c4c'}
                      onChange={(e) => setNavBrandScreenColorDraft(e.target.value.toLowerCase())}
                      className="w-3.5 h-3.5 rounded border-0 p-0 bg-transparent cursor-pointer"
                    />
                    <span>Kustom</span>
                  </label>
                </div>
                <div className="pt-1.5 border-t border-slate-100 flex flex-wrap items-center gap-1.5">
                  <span className="text-[10px] font-bold text-slate-600 mr-1">
                    Animasi Layar:
                  </span>
                  {NAV_BRAND_SCREEN_ANIM_OPTIONS.map((opt) => {
                    const isSelected = navBrandScreenAnimDraft === opt.mode;
                    return (
                      <button
                        key={`brand-screen-anim-${opt.mode}`}
                        type="button"
                        title={opt.desc}
                        onClick={() => setNavBrandScreenAnimDraft(opt.mode)}
                        className={`px-2 py-1 rounded-md border text-[10px] font-semibold cursor-pointer transition-colors ${
                          isSelected
                            ? 'border-indigo-600 bg-indigo-600 text-white shadow-2xs'
                            : 'border-slate-200 bg-white text-slate-700 hover:bg-indigo-50'
                        }`}
                      >
                        {opt.label}
                      </button>
                    );
                  })}
                </div>
              </div>
            </div>

            {/* Pilihan Warna Layar Blok Saat Menu Dipilih & Berhenti (ditempatkan untuk Gambar Latar Menu Navigasi) */}
            <div
              data-nfc-screen={navWhiteAnimDraft}
              className="nfc-screen rounded-xl p-3 space-y-2"
            >
              <span className="nfc-grid" aria-hidden="true" />
              <span className="nfc-orb nfc-orb-a" aria-hidden="true" />
              <span className="nfc-orb nfc-orb-b" aria-hidden="true" />
              <span className="nfc-sheen" aria-hidden="true" />

              <div className="relative z-10 flex flex-wrap items-center justify-between gap-2">
                <div className="flex items-center gap-1.5">
                  <Palette className="w-3.5 h-3.5 text-cyan-700 shrink-0" />
                  <span className="text-[11px] font-bold text-slate-900">
                    Layar Blok Warna Saat Menu Dipilih &amp; Berhenti
                  </span>
                  <span className="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono font-semibold text-slate-700">
                    {navActiveBgDraft
                      ? navActiveBgDraft.startsWith('grad-')
                        ? ACTIVE_MENU_BG_GRADIENT_PRESETS.find((g) => g.value === navActiveBgDraft)
                            ?.label || navActiveBgDraft
                        : navActiveBgDraft.toUpperCase()
                      : 'Default'}
                  </span>
                </div>
                {navActiveBgDraft && (
                  <button
                    type="button"
                    onClick={() => setNavActiveBgDraft('')}
                    className="text-[11px] font-semibold text-cyan-700 hover:text-cyan-800 cursor-pointer"
                  >
                    Reset
                  </button>
                )}
              </div>
              <div className="relative z-10 flex flex-wrap items-center gap-1">
                {ACTIVE_MENU_BG_SOLID_PRESETS.map((preset) => {
                  const isSelected = navActiveBgDraft.toLowerCase() === preset.value;
                  return (
                    <button
                      key={`bg-solid-${preset.label}`}
                      type="button"
                      onClick={() => setNavActiveBgDraft(preset.value)}
                      title={preset.label}
                      className={`inline-flex items-center gap-1 px-1.5 py-1 rounded-md border text-[10px] font-semibold cursor-pointer transition-transform hover:-translate-y-0.5 ${
                        isSelected
                          ? 'border-cyan-600 bg-white text-cyan-950 ring-2 ring-cyan-500/25 shadow-2xs'
                          : 'border-slate-200/90 bg-white text-slate-700 hover:bg-slate-50'
                      }`}
                    >
                      <span
                        className="w-3.5 h-3 rounded-sm border border-slate-300/80 shrink-0"
                        style={
                          preset.value
                            ? { backgroundColor: preset.value }
                            : {
                                backgroundImage:
                                  'linear-gradient(120deg, #4f46e5 0%, #0ea5e9 100%)',
                              }
                        }
                      />
                      <span>{preset.label}</span>
                    </button>
                  );
                })}
                <label className="inline-flex items-center gap-1 px-1.5 py-1 rounded-md border border-dashed border-cyan-500 bg-white hover:bg-cyan-50 text-[10px] font-semibold text-cyan-800 cursor-pointer">
                  <input
                    type="color"
                    value={
                      navActiveBgDraft && !navActiveBgDraft.startsWith('grad-')
                        ? navActiveBgDraft
                        : '#4f46e5'
                    }
                    onChange={(e) => setNavActiveBgDraft(e.target.value.toLowerCase())}
                    className="w-3.5 h-3.5 rounded border-0 p-0 bg-transparent cursor-pointer"
                  />
                  <span>Kustom</span>
                </label>
              </div>
              <div className="relative z-10 flex flex-wrap items-center gap-1 pt-0.5">
                {ACTIVE_MENU_BG_GRADIENT_PRESETS.map((grad) => {
                  const isSelected = navActiveBgDraft === grad.value;
                  return (
                    <button
                      key={grad.value}
                      type="button"
                      onClick={() => setNavActiveBgDraft(grad.value)}
                      className={`inline-flex items-center gap-1.5 px-2 py-1 rounded-md border text-[10px] font-semibold cursor-pointer transition-colors whitespace-nowrap ${
                        isSelected
                          ? 'border-cyan-600 bg-white text-cyan-950 ring-2 ring-cyan-500/30 shadow-2xs'
                          : 'border-slate-200/90 bg-white text-slate-800 hover:bg-slate-50'
                      }`}
                    >
                      <span
                        className={`w-4 h-3 rounded-sm border border-black/10 shrink-0 ${grad.swatchClass}`}
                      />
                      <span>Gradasi {grad.label}</span>
                    </button>
                  );
                })}
              </div>
            </div>
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-12 gap-3">
            {/* Input Gambar Menu Navigasi */}
            <div className="lg:col-span-5 p-2.5 rounded-lg border border-teal-200/80 bg-gradient-to-br from-teal-50/50 to-white space-y-2.5 flex flex-col justify-between">
              <div className="space-y-2">
                <div className="flex items-center justify-between gap-2">
                  <span className="text-[11px] font-bold text-slate-800">
                    Gambar Latar Menu Navigasi
                  </span>
                  <div className="flex items-center gap-2">
                    <button
                      type="button"
                      onClick={() => setNavBgUrlDraft(DEFAULT_LOGIN_BG_URL)}
                      className="text-[11px] font-semibold text-indigo-600 hover:text-indigo-700 cursor-pointer"
                    >
                      Foto Sekolah
                    </button>
                    {navBgUrlDraft && (
                      <button
                        type="button"
                        onClick={() =>
                          setExtraDeleteConfirm({
                            title: 'Hapus Gambar Menu Navigasi',
                            itemName: 'Gambar Latar Menu Navigasi',
                            message: 'Apakah Anda yakin ingin menghapus gambar latar menu navigasi?',
                            onConfirm: () => setNavBgUrlDraft(''),
                          })
                        }
                        className="inline-flex items-center gap-0.5 text-[11px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer"
                      >
                        <Trash2 className="w-3 h-3" />
                        Hapus
                      </button>
                    )}
                  </div>
                </div>
                <div className="relative h-28 rounded-lg border border-slate-200 bg-white overflow-hidden flex items-center justify-center">
                  {!navBgColorDraft && (
                    <div
                      data-nfc-screen={navWhiteAnimDraft}
                      className="nfc-screen border-0 rounded-none shadow-none absolute inset-0 w-full h-full pointer-events-none"
                      style={{ opacity: navPreviewAnimOpacity }}
                    >
                      <span className="nfc-grid" aria-hidden="true" />
                      <span className="nfc-orb nfc-orb-a" aria-hidden="true" />
                      <span className="nfc-orb nfc-orb-b" aria-hidden="true" />
                      <span className="nfc-sheen" aria-hidden="true" />
                    </div>
                  )}
                  {navBgColorDraft && (
                    <div
                      className="absolute inset-0 w-full h-full pointer-events-none"
                      style={{ backgroundColor: navBgColorDraft, opacity: navPreviewBgOpacity }}
                    />
                  )}
                  {resolvedNavPreviewBgUrl ? (
                    <img
                      src={resolvedNavPreviewBgUrl}
                      alt="Gambar latar menu navigasi"
                      className="absolute inset-0 z-10 w-full h-full object-cover pointer-events-none"
                      style={{ opacity: navPreviewBgOpacity }}
                    />
                  ) : (
                    <span
                      className={`relative z-20 text-[11px] font-medium px-3 text-center ${
                        isNavPreviewDark ? 'text-white' : 'text-slate-700'
                      }`}
                    >
                      {navBgColorDraft
                        ? `Warna ${navBgColorDraft.toUpperCase()} · ${navPreviewTransparency}% Transparan`
                        : 'Latar animasi putih default (opsional: pilih atau unggah gambar)'}
                    </span>
                  )}
                </div>

                <div className="rounded-lg bg-white/95 border border-teal-200/80 p-2 space-y-1.5">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <span className="text-[10.5px] font-bold text-slate-800">
                      Animasi Latar Putih (10 Variasi)
                    </span>
                    <span className="px-1.5 py-0.5 rounded bg-teal-50 border border-teal-200/80 text-[10px] font-bold text-teal-700">
                      {WHITE_SCREEN_ANIM_OPTIONS.find((w) => w.mode === navWhiteAnimDraft)?.label ||
                        'Aurora Putih'}
                    </span>
                  </div>
                  <div className="grid grid-cols-2 sm:grid-cols-5 lg:grid-cols-2 xl:grid-cols-5 gap-1">
                    {WHITE_SCREEN_ANIM_OPTIONS.map((opt) => {
                      const isActive = navWhiteAnimDraft === opt.mode;
                      return (
                        <button
                          key={opt.mode}
                          type="button"
                          onClick={() => setNavWhiteAnimDraft(opt.mode)}
                          className={`inline-flex items-center gap-1 px-1.5 py-1 rounded-md border text-[10px] font-semibold cursor-pointer transition-colors whitespace-nowrap ${
                            isActive
                              ? 'border-teal-600 bg-white text-teal-950 ring-2 ring-teal-500/25 shadow-2xs'
                              : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900'
                          }`}
                        >
                          <span
                            className="w-2.5 h-2.5 rounded-full border border-slate-300 shrink-0"
                            style={{ background: opt.dot }}
                          />
                          <span className="truncate">{opt.label}</span>
                        </button>
                      );
                    })}
                  </div>
                </div>
              </div>
              <input
                ref={navBgInputRef}
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif"
                onChange={handleNavBgUpload}
                className="hidden"
              />
              <div className="grid grid-cols-2 gap-1.5">
                <button
                  type="button"
                  onClick={() => openMediaModal('navBackground')}
                  className="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-teal-900 bg-white hover:bg-teal-50 border border-teal-200 rounded-lg cursor-pointer"
                >
                  <FolderOpen className="w-3.5 h-3.5 text-teal-600 shrink-0" />
                  Pilih dari Drive
                </button>
                <button
                  type="button"
                  onClick={() => navBgInputRef.current?.click()}
                  className="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg cursor-pointer"
                >
                  <ImagePlus className="w-3.5 h-3.5 shrink-0" />
                  Unggah Baru
                </button>
              </div>
            </div>

            {/* Pratinjau Langsung Menu Navigasi — Diperbesar */}
            <div className="lg:col-span-7 p-2.5 rounded-lg border border-indigo-200/80 bg-gradient-to-br from-indigo-50/40 to-white space-y-2 flex flex-col justify-between">
              <div className="space-y-1.5">
                <div className="flex flex-wrap items-center justify-between gap-1">
                  <span className="text-[11px] font-bold text-slate-800">
                    Pratinjau Langsung ({navPreviewTransparency}% Transparan)
                  </span>
                  <span className="text-[10px] font-medium text-teal-700">
                    Klik menu untuk coba layar blok &amp; warna font
                  </span>
                </div>
                <div className="h-72 sm:h-80 rounded-xl bg-[#f8fafc] overflow-hidden border border-teal-200 p-3 flex items-center justify-center shadow-inner">
                  <div
                    data-nav-icon-color={navIconColorDraft ? '1' : undefined}
                    data-nav-hover-color={navHoverColorDraft ? '1' : undefined}
                    data-nav-icon-anim={appIconAnimDraft}
                    data-nav-active-font={
                      !navActiveFontDraft
                        ? undefined
                        : navActiveFontDraft.startsWith('grad-')
                        ? navActiveFontDraft
                        : 'solid'
                    }
                    data-nav-active-bg={navActiveBgPreviewMode}
                    data-nav-active-bg-dark={navActiveBgPreviewDark}
                    data-nav-dark={isNavPreviewDark ? '1' : undefined}
                    style={
                      {
                        ...(navIconColorDraft ? { '--nav-icon-color': navIconColorDraft } : {}),
                        ...(navHoverColorDraft ? { '--nav-hover-color': navHoverColorDraft } : {}),
                        ...(navActiveFontDraft && !navActiveFontDraft.startsWith('grad-')
                          ? { '--nav-active-font-color': navActiveFontDraft }
                          : {}),
                        ...(navActiveBgPreviewMode === 'solid'
                          ? { '--nav-active-bg-color': navActiveBgDraft }
                          : {}),
                      } as React.CSSProperties
                    }
                    className="nav-preview-screen relative w-full max-w-sm sm:max-w-md rounded-xl bg-white border border-indigo-100 overflow-hidden p-3 flex flex-col gap-2 shadow-sm"
                  >
                    {!navBgColorDraft && (
                      <div
                        data-nfc-screen={navWhiteAnimDraft}
                        className="nfc-screen border-0 rounded-none shadow-none absolute inset-0 w-full h-full pointer-events-none"
                        style={{ opacity: navPreviewAnimOpacity }}
                      >
                        <span className="nfc-grid" aria-hidden="true" />
                        <span className="nfc-orb nfc-orb-a" aria-hidden="true" />
                        <span className="nfc-orb nfc-orb-b" aria-hidden="true" />
                        <span className="nfc-sheen" aria-hidden="true" />
                      </div>
                    )}
                    {navBgColorDraft && (
                      <div
                        className="absolute inset-0 w-full h-full pointer-events-none"
                        style={{ backgroundColor: navBgColorDraft, opacity: navPreviewBgOpacity }}
                      />
                    )}
                    {resolvedNavPreviewBgUrl && (
                      <img
                        src={resolvedNavPreviewBgUrl}
                        alt="Pratinjau menu navigasi"
                        className="absolute inset-0 z-[1] w-full h-full object-cover pointer-events-none"
                        style={{ opacity: navPreviewBgOpacity }}
                      />
                    )}
                    {appIconAnimDraft !== 'none' && (
                      <div className="absolute inset-0 z-[2] pointer-events-none overflow-hidden opacity-[0.16]">
                        <GraduationCap
                          className={`absolute bottom-3 right-3 w-8 h-8 text-indigo-500 app-icon-anim-${appIconAnimDraft}`}
                        />
                        <Award
                          className={`absolute top-16 right-3 w-6 h-6 text-emerald-500 app-icon-anim-${appIconAnimDraft} app-bg-icon-float-delay-2`}
                        />
                      </div>
                    )}
                    <div
                      data-nbh-text-anim={navBrandTextAnimDraft}
                      data-nbh-icon-anim={navBrandIconAnimDraft}
                      data-nbh-screen-anim={navBrandScreenAnimDraft}
                      data-nbh-custom-screen={navBrandScreenColorDraft ? '1' : undefined}
                      data-nbh-screen-light={isNavBrandPreviewLight ? '1' : undefined}
                      style={navBrandPreviewStyle}
                      className="nav-header-bar nbh-screen nbh-sheen relative z-10 flex items-center gap-2.5 px-2.5 py-2 rounded-lg border border-sky-400/25"
                    >
                      <span aria-hidden="true" className="nbh-grid" />
                      <span aria-hidden="true" className="nbh-orb nbh-orb-a" />
                      <span aria-hidden="true" className="nbh-orb nbh-orb-b" />
                      <div className="nbh-logo-wrap !w-6 !h-6 !p-[2px] !rounded-md">
                        <div className="nbh-logo-inner bg-gradient-to-br from-[#0f2947] via-[#0e4a62] to-[#2e2469] text-sky-100 !rounded-[5px]">
                          <GraduationCap className="nbh-logo-icon w-3.5 h-3.5" />
                        </div>
                      </div>
                      <span className="nbh-brand-stack relative z-10">
                        <span className="nbh-brand-name text-xs sm:text-[13px] font-extrabold truncate">
                          {loginDraft.appName || 'RuangKelas'}
                        </span>
                        <span aria-hidden="true" className="nbh-brand-underline !h-[1.5px] !mt-[1px]" />
                      </span>
                      <span aria-hidden="true" className="nbh-divider" />
                    </div>
                    <div className="relative z-10 space-y-1.5 flex-1 overflow-y-auto pr-0.5">
                      {[
                        {
                          label: 'Dashboard',
                          Icon: LayoutDashboard,
                          idleChip: 'bg-indigo-100 text-indigo-700',
                        },
                        {
                          label: 'Data Siswa',
                          Icon: Users,
                          idleChip: 'bg-sky-100 text-sky-700',
                        },
                        {
                          label: 'Absensi Kelas',
                          Icon: CheckCircle2,
                          idleChip: 'bg-teal-100 text-teal-700',
                        },
                        {
                          label: 'Jadwal KBM',
                          Icon: Calendar,
                          idleChip: 'bg-emerald-100 text-emerald-700',
                        },
                        {
                          label: 'Penilaian STS',
                          Icon: Award,
                          idleChip: 'bg-violet-100 text-violet-700',
                        },
                        {
                          label: 'Pengaturan',
                          Icon: Settings,
                          idleChip: 'bg-amber-100 text-amber-700',
                        },
                      ].map((item, idx) => {
                        const isActive = navPreviewActiveIdx === idx;
                        const ItemIcon = item.Icon;
                        return (
                          <button
                            key={item.label}
                            type="button"
                            data-nav-preview-item="1"
                            onClick={() => setNavPreviewActiveIdx(idx)}
                            className={`nav-item w-full rounded-md px-2.5 py-2 flex items-center gap-2.5 text-xs font-medium cursor-pointer text-left border border-transparent ${
                              isActive
                                ? 'nav-item-active bg-indigo-600/90 text-white font-semibold'
                                : isNavPreviewDark
                                ? 'bg-white/10 text-slate-100'
                                : 'bg-white/80 text-slate-700'
                            }`}
                          >
                            <span
                              className={`nav-icon-chip w-5 h-5 rounded-md flex items-center justify-center shrink-0 ${
                                isActive ? 'bg-white/20 text-white' : item.idleChip
                              }`}
                            >
                              <ItemIcon className="w-3.5 h-3.5" />
                            </span>
                            <span data-nav-label="1" className="truncate">
                              {item.label}
                            </span>
                          </button>
                        );
                      })}
                    </div>
                  </div>
                </div>
              </div>
              <button
                type="submit"
                disabled={savingNavBg}
                className="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 disabled:opacity-50 rounded-lg cursor-pointer"
              >
                <Save className="w-3.5 h-3.5" />
                {savingNavBg ? 'Menyimpan...' : 'Simpan Gambar Menu Navigasi'}
              </button>
            </div>
          </div>
        </div>
      </form>

      {/* Modal Galeri Folder Tersimpan (Google Drive) */}
      {mediaModalOpen && (
        <div className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3">
          <div className="bg-white rounded-xl shadow-2xl border border-indigo-100 max-w-3xl w-full overflow-hidden flex flex-col max-h-[85vh]">
            <div className="px-4 py-3 bg-gradient-to-r from-indigo-600 to-violet-600 text-white flex flex-wrap items-center justify-between gap-2">
              <div>
                <h3 className="text-sm font-bold flex items-center gap-1.5">
                  <FolderOpen className="w-4 h-4" />
                  Galeri Folder Tersimpan (Google Drive)
                </h3>
                <p className="text-[11px] text-indigo-100 mt-0.5">
                  Folder ID: <span className="font-mono font-semibold">{mediaDriveFolderId}</span>
                </p>
              </div>
              <div className="flex items-center gap-1.5 shrink-0">
                <a
                  href={`https://drive.google.com/drive/folders/${encodeURIComponent(mediaDriveFolderId)}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-1 rounded-md bg-white/15 hover:bg-white/25 text-white"
                >
                  <ExternalLink className="w-3 h-3" />
                  Buka Drive
                </a>
                <button
                  type="button"
                  onClick={() => void refreshMediaLibrary()}
                  disabled={mediaLoading}
                  className="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-1 rounded-md bg-white/15 hover:bg-white/25 text-white cursor-pointer disabled:opacity-60"
                >
                  <RefreshCw className={`w-3 h-3 ${mediaLoading ? 'animate-spin' : ''}`} />
                  Muat Ulang
                </button>
                <button
                  type="button"
                  onClick={() => setMediaModalOpen(false)}
                  className="text-[11px] font-semibold px-2.5 py-1 rounded-md bg-white/10 hover:bg-white/20 text-white cursor-pointer"
                >
                  Tutup
                </button>
              </div>
            </div>

            <div className="p-3.5 overflow-y-auto space-y-2.5 flex-1">
              {mediaNotice && (
                <div className="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 leading-relaxed">
                  {mediaNotice}
                </div>
              )}
              {mediaError && (
                <div className="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
                  {mediaError}
                </div>
              )}

              <div className="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-lg bg-indigo-50/70 border border-indigo-200/80">
                <div>
                  <span className="text-xs font-bold text-indigo-950 block">
                    Unggah Gambar Baru ke Google Drive
                  </span>
                  <span className="text-[11px] text-slate-600">
                    Folder ID <span className="font-mono">{mediaDriveFolderId}</span>
                  </span>
                </div>
                <div>
                  <input
                    type="file"
                    accept="image/png,image/jpeg,image/webp,image/gif"
                    onChange={handleModalUpload}
                    disabled={mediaUploading}
                    className="hidden"
                    id="modal-upload-input"
                  />
                  <label
                    htmlFor="modal-upload-input"
                    className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 rounded-lg shadow-2xs cursor-pointer whitespace-nowrap ${
                      mediaUploading ? 'opacity-60 pointer-events-none' : ''
                    }`}
                  >
                    <ImagePlus className="w-3.5 h-3.5" />
                    {mediaUploading ? 'Mengunggah...' : 'Pilih File & Unggah'}
                  </label>
                </div>
              </div>

              {mediaLoading ? (
                <div className="py-12 text-center text-xs text-slate-500">
                  Memuat galeri dari Google Drive...
                </div>
              ) : mediaLibraryItems.length === 0 ? (
                <div className="py-12 text-center text-xs text-slate-500">
                  Belum ada file gambar terbaca di folder Google Drive ini.
                </div>
              ) : (
                <div className="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                  {mediaLibraryItems.map((item) => (
                    <div
                      key={item.fileId || item.filename}
                      className="group relative rounded-lg border border-slate-200 bg-slate-50/70 p-2 flex flex-col gap-1.5 hover:border-indigo-400 hover:shadow-sm transition-all cursor-pointer"
                      onClick={() => handleSelectMediaItem(item)}
                    >
                      <div className="h-24 rounded bg-white border border-slate-200 overflow-hidden flex items-center justify-center p-1">
                        <img
                          src={resolveMediaAssetUrl(item.url)}
                          alt={item.filename}
                          className="max-h-full max-w-full object-contain group-hover:scale-105 transition-transform"
                        />
                      </div>
                      <div className="min-w-0 space-y-0.5">
                        <span className="text-[11px] font-bold text-slate-900 truncate block" title={item.filename}>
                          {item.filename}
                        </span>
                        <div className="flex items-center justify-between text-[10px] text-slate-500 tabular-nums">
                          <span>{(item.sizeBytes / 1024).toFixed(1)} KB</span>
                          {item.isInUse ? (
                            <span className="text-indigo-600 font-semibold" title={item.usedBy.join(', ')}>
                              Digunakan
                            </span>
                          ) : (
                            <span className="text-emerald-600 font-semibold">Tersedia</span>
                          )}
                        </div>
                      </div>
                      <div className="flex items-center gap-1 pt-1 border-t border-slate-200/80">
                        <button
                          type="button"
                          onClick={(e) => {
                            e.stopPropagation();
                            handleSelectMediaItem(item);
                          }}
                          className="flex-1 px-2 py-1 text-[11px] font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded text-center cursor-pointer"
                        >
                          Pilih
                        </button>
                        {!item.isInUse && (
                          <button
                            type="button"
                            onClick={(e) => {
                              e.stopPropagation();
                              setExtraDeleteConfirm({
                                title: 'Hapus File Gambar dari Drive',
                                itemName: item.filename,
                                message: 'Apakah Anda yakin ingin menghapus file gambar ini dari Google Drive?',
                                onConfirm: () => handleDeleteMediaItem(item),
                              });
                            }}
                            title="Hapus file"
                            className="p-1 text-rose-600 hover:bg-rose-50 rounded cursor-pointer"
                          >
                            <Trash2 className="w-3.5 h-3.5" />
                          </button>
                        )}
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>

            <div className="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end">
              <button
                type="button"
                onClick={() => setMediaModalOpen(false)}
                className="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 rounded-lg cursor-pointer"
              >
                Batal
              </button>
            </div>
          </div>
        </div>
      )}

      <ConfirmDeleteModal
        open={Boolean(extraDeleteConfirm)}
        title={extraDeleteConfirm?.title}
        itemName={extraDeleteConfirm?.itemName}
        message={extraDeleteConfirm?.message}
        loading={deletingExtra}
        onCancel={() => {
          if (!deletingExtra) setExtraDeleteConfirm(null);
        }}
        onConfirm={async () => {
          if (!extraDeleteConfirm) return;
          setDeletingExtra(true);
          try {
            await extraDeleteConfirm.onConfirm();
            setExtraDeleteConfirm(null);
          } finally {
            setDeletingExtra(false);
          }
        }}
      />
    </div>
  );
}
