import type {
  AppIconAnimationMode,
  AppWhiteScreenAnimMode,
  LoginAppearanceSettings,
  NavBrandIconAnimMode,
  NavBrandScreenAnimMode,
  NavBrandTextAnimMode,
} from '../types.ts';

export const DEFAULT_LOGIN_LOGO_URL = '/assets/images/school_logo_1796660079827.jpg';
export const DEFAULT_LOGIN_BG_URL = '/assets/images/login_school_bg_1796660080821.jpg';

const VALID_ICON_ANIMATIONS: AppIconAnimationMode[] = [
  'none',
  'float',
  'swing',
  'pulse',
  'orbit',
  'rainbow-float',
  'prism-bounce',
  'aurora-spin',
  'neon-wave',
];
const VALID_BRAND_TEXT_ANIMS: NavBrandTextAnimMode[] = [
  'aurora',
  'rainbow',
  'sunset',
  'emerald',
  'sakura',
  'ocean',
  'static',
];
const VALID_BRAND_ICON_ANIMS: NavBrandIconAnimMode[] = [
  'breathe',
  'float',
  'swing',
  'pulse',
  'orbit',
  'rainbow-float',
  'prism-bounce',
  'aurora-spin',
  'neon-wave',
  'none',
];
const VALID_BRAND_SCREEN_ANIMS: NavBrandScreenAnimMode[] = [
  'aurora',
  'sheen',
  'pulse',
  'wave',
  'stars',
  'solid',
];
const VALID_WHITE_SCREEN_ANIMS: AppWhiteScreenAnimMode[] = [
  'aurora',
  'pearl',
  'wave',
  'frost',
  'pulse',
  'prism',
  'sakura',
  'mint',
  'grid',
  'solid',
];
const VALID_FONT_GRADIENTS = [
  'grad-pelangi',
  'grad-aurora',
  'grad-sunset',
  'grad-emerald',
  'grad-sakura',
  'grad-tropis',
  'grad-permata',
];
const VALID_BG_GRADIENTS = [
  'grad-indigo',
  'grad-ocean',
  'grad-emerald',
  'grad-sunset',
  'grad-rose',
  'grad-pelangi',
  'grad-aurora',
  'grad-sakura',
  'grad-tropis',
  'grad-coral-sun',
  'grad-pastel-pelangi',
];

export function sanitizeHexColor(raw?: string | null): string {
  const trimmed = String(raw || '').trim();
  if (/^#[0-9a-fA-F]{6}$/.test(trimmed)) {
    return trimmed.toLowerCase();
  }
  return '';
}

export function sanitizeIconAnimation(raw?: string | null): AppIconAnimationMode {
  const trimmed = String(raw || '').trim().toLowerCase() as AppIconAnimationMode;
  return VALID_ICON_ANIMATIONS.includes(trimmed) ? trimmed : 'float';
}

export function sanitizeBrandTextAnim(raw?: string | null): NavBrandTextAnimMode {
  const trimmed = String(raw || '').trim().toLowerCase() as NavBrandTextAnimMode;
  return VALID_BRAND_TEXT_ANIMS.includes(trimmed) ? trimmed : 'aurora';
}

export function sanitizeBrandIconAnim(raw?: string | null): NavBrandIconAnimMode {
  const trimmed = String(raw || '').trim().toLowerCase() as NavBrandIconAnimMode;
  return VALID_BRAND_ICON_ANIMS.includes(trimmed) ? trimmed : 'breathe';
}

export function sanitizeBrandScreenAnim(raw?: string | null): NavBrandScreenAnimMode {
  const trimmed = String(raw || '').trim().toLowerCase() as NavBrandScreenAnimMode;
  return VALID_BRAND_SCREEN_ANIMS.includes(trimmed) ? trimmed : 'aurora';
}

export function sanitizeWhiteScreenAnim(raw?: string | null): AppWhiteScreenAnimMode {
  const trimmed = String(raw || '').trim().toLowerCase();
  if (trimmed === 'carbon') return 'pearl';
  if (trimmed === 'stars') return 'frost';
  return VALID_WHITE_SCREEN_ANIMS.includes(trimmed as AppWhiteScreenAnimMode)
    ? (trimmed as AppWhiteScreenAnimMode)
    : 'aurora';
}

export function sanitizeActiveFontColor(raw?: string | null): string {
  const trimmed = String(raw || '').trim().toLowerCase();
  if (VALID_FONT_GRADIENTS.includes(trimmed)) {
    return trimmed;
  }
  return sanitizeHexColor(trimmed);
}

export function sanitizeActiveBgColor(raw?: string | null): string {
  const trimmed = String(raw || '').trim().toLowerCase();
  if (VALID_BG_GRADIENTS.includes(trimmed)) {
    return trimmed;
  }
  return sanitizeHexColor(trimmed);
}

export function isDarkHexColor(raw?: string | null): boolean {
  const hex = sanitizeHexColor(raw);
  if (!hex) return false;
  const r = parseInt(hex.slice(1, 3), 16) / 255;
  const g = parseInt(hex.slice(3, 5), 16) / 255;
  const b = parseInt(hex.slice(5, 7), 16) / 255;
  const luminance = 0.2126 * r + 0.7152 * g + 0.0722 * b;
  return luminance < 0.45;
}

export function createDefaultLoginSettings(schoolName = 'SMP NEGERI 4 TULUNGAGUNG'): LoginAppearanceSettings {
  return {
    schoolName,
    schoolTagline: 'RuangKelas — Sistem Kelas Sekolah Digital & Manajemen Akademik',
    logoUrl: DEFAULT_LOGIN_LOGO_URL,
    websiteLogoUrl: '',
    backgroundUrl: DEFAULT_LOGIN_BG_URL,
    backgroundOpacity: 40, // 40% transparan (60% kejelasan gambar)
    appBackgroundUrl: '',
    appBackgroundOpacity: 80, // 80% transparan (20% kejelasan latar semua tampilan)
    appBackgroundColor: '',
    appWhiteScreenAnim: 'aurora',
    appIconAnimation: 'float',
    navBackgroundUrl: '',
    navBackgroundOpacity: 80, // 80% transparan (20% kejelasan latar menu navigasi)
    navBackgroundColor: '',
    navWhiteScreenAnim: 'aurora',
    navIconColor: '',
    navHoverColor: '',
    navActiveFontColor: '',
    navActiveBgColor: '',
    navBrandTextAnim: 'aurora',
    navBrandTextColor: '',
    navBrandIconAnim: 'breathe',
    navBrandScreenColor: '',
    navBrandScreenAnim: 'aurora',
    appName: 'RuangKelas',
  };
}

export function normalizeLoginSettings(
  settings?: Partial<LoginAppearanceSettings> | null,
  fallbackSchoolName = 'SMP NEGERI 4 TULUNGAGUNG'
): LoginAppearanceSettings {
  const defaults = createDefaultLoginSettings(fallbackSchoolName);
  const rawOpacity = Number(settings?.backgroundOpacity);
  const clampedOpacity = Number.isFinite(rawOpacity)
    ? Math.max(1, Math.min(100, Math.round(rawOpacity)))
    : defaults.backgroundOpacity;
  const rawAppOpacity = Number(settings?.appBackgroundOpacity);
  const clampedAppOpacity = Number.isFinite(rawAppOpacity)
    ? Math.max(1, Math.min(100, Math.round(rawAppOpacity)))
    : (defaults.appBackgroundOpacity ?? 80);
  const rawNavOpacity = Number(settings?.navBackgroundOpacity);
  const clampedNavOpacity = Number.isFinite(rawNavOpacity)
    ? Math.max(1, Math.min(100, Math.round(rawNavOpacity)))
    : (defaults.navBackgroundOpacity ?? 80);

  return {
    schoolName: settings?.schoolName?.trim() || defaults.schoolName,
    schoolTagline: settings?.schoolTagline?.trim() || defaults.schoolTagline,
    logoUrl: settings?.logoUrl !== undefined ? settings.logoUrl : defaults.logoUrl,
    websiteLogoUrl:
      settings?.websiteLogoUrl !== undefined
        ? settings.websiteLogoUrl
        : (defaults.websiteLogoUrl ?? ''),
    backgroundUrl: settings?.backgroundUrl !== undefined ? settings.backgroundUrl : defaults.backgroundUrl,
    backgroundOpacity: clampedOpacity,
    appBackgroundUrl: settings?.appBackgroundUrl !== undefined ? settings.appBackgroundUrl : (defaults.appBackgroundUrl ?? ''),
    appBackgroundOpacity: clampedAppOpacity,
    appBackgroundColor:
      settings?.appBackgroundColor !== undefined
        ? sanitizeHexColor(settings.appBackgroundColor)
        : (defaults.appBackgroundColor ?? ''),
    appWhiteScreenAnim:
      settings?.appWhiteScreenAnim !== undefined
        ? sanitizeWhiteScreenAnim(settings.appWhiteScreenAnim)
        : (defaults.appWhiteScreenAnim ?? 'aurora'),
    appIconAnimation:
      settings?.appIconAnimation !== undefined
        ? sanitizeIconAnimation(settings.appIconAnimation)
        : (defaults.appIconAnimation ?? 'float'),
    navBackgroundUrl: settings?.navBackgroundUrl !== undefined ? settings.navBackgroundUrl : (defaults.navBackgroundUrl ?? ''),
    navBackgroundOpacity: clampedNavOpacity,
    navBackgroundColor:
      settings?.navBackgroundColor !== undefined
        ? sanitizeHexColor(settings.navBackgroundColor)
        : (defaults.navBackgroundColor ?? ''),
    navWhiteScreenAnim:
      settings?.navWhiteScreenAnim !== undefined
        ? sanitizeWhiteScreenAnim(settings.navWhiteScreenAnim)
        : settings?.appWhiteScreenAnim !== undefined
        ? sanitizeWhiteScreenAnim(settings.appWhiteScreenAnim)
        : (defaults.navWhiteScreenAnim ?? 'aurora'),
    navIconColor:
      settings?.navIconColor !== undefined
        ? sanitizeHexColor(settings.navIconColor)
        : (defaults.navIconColor ?? ''),
    navHoverColor:
      settings?.navHoverColor !== undefined
        ? sanitizeHexColor(settings.navHoverColor)
        : (defaults.navHoverColor ?? ''),
    navActiveFontColor:
      settings?.navActiveFontColor !== undefined
        ? sanitizeActiveFontColor(settings.navActiveFontColor)
        : (defaults.navActiveFontColor ?? ''),
    navActiveBgColor:
      settings?.navActiveBgColor !== undefined
        ? sanitizeActiveBgColor(settings.navActiveBgColor)
        : (defaults.navActiveBgColor ?? ''),
    navBrandTextAnim:
      settings?.navBrandTextAnim !== undefined
        ? sanitizeBrandTextAnim(settings.navBrandTextAnim)
        : (defaults.navBrandTextAnim ?? 'aurora'),
    navBrandTextColor:
      settings?.navBrandTextColor !== undefined
        ? sanitizeHexColor(settings.navBrandTextColor)
        : (defaults.navBrandTextColor ?? ''),
    navBrandIconAnim:
      settings?.navBrandIconAnim !== undefined
        ? sanitizeBrandIconAnim(settings.navBrandIconAnim)
        : (defaults.navBrandIconAnim ?? 'breathe'),
    navBrandScreenColor:
      settings?.navBrandScreenColor !== undefined
        ? sanitizeHexColor(settings.navBrandScreenColor)
        : (defaults.navBrandScreenColor ?? ''),
    navBrandScreenAnim:
      settings?.navBrandScreenAnim !== undefined
        ? sanitizeBrandScreenAnim(settings.navBrandScreenAnim)
        : (defaults.navBrandScreenAnim ?? 'aurora'),
    appName: settings?.appName?.trim() || defaults.appName || 'RuangKelas',
  };
}

export function resolveMediaAssetUrl(raw?: string | null): string {
  const trimmed = String(raw || '').trim();
  if (!trimmed) return '';
  const phpDriveMatch = trimmed.match(/(?:^|\/)api\.php\?[^#]*action=media_drive_file&id=([A-Za-z0-9_-]{10,120})/i);
  if (phpDriveMatch && phpDriveMatch[1]) {
    return `/api/media-library/drive/${phpDriveMatch[1]}`;
  }
  if (/^\/?(?:sekolahku\/)?api\/media-library\/drive\/([A-Za-z0-9_-]{10,120})$/i.test(trimmed)) {
    const id = trimmed.split('/').pop() || '';
    return `/api/media-library/drive/${id}`;
  }
  const googleDriveLinkMatch = trimmed.match(
    /^https?:\/\/(?:drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:[^#]*&)?id=|thumbnail\?(?:[^#]*&)?id=)|lh3\.googleusercontent\.com\/d\/)([A-Za-z0-9_-]{10,120})/i
  );
  if (googleDriveLinkMatch && googleDriveLinkMatch[1]) {
    return `/api/media-library/drive/${googleDriveLinkMatch[1]}`;
  }
  if (/^(data:|blob:|https?:\/\/)/i.test(trimmed)) {
    return trimmed;
  }
  if (trimmed.startsWith('/sekolahku/assets/images/')) {
    return `./assets/images/${trimmed.slice('/sekolahku/assets/images/'.length)}`;
  }
  if (trimmed.startsWith('sekolahku/assets/images/')) {
    return `./assets/images/${trimmed.slice('sekolahku/assets/images/'.length)}`;
  }
  if (trimmed.startsWith('/assets/')) {
    return `.${trimmed}`;
  }
  if (trimmed.startsWith('assets/')) {
    return `./${trimmed}`;
  }
  if (trimmed.startsWith('/src/assets/')) {
    return `.${trimmed}`;
  }
  if (trimmed.startsWith('src/assets/')) {
    return `./${trimmed}`;
  }
  return trimmed;
}

export async function readAndResizeImageFile(
  file: File,
  options: { maxWidth: number; maxHeight: number; preserveAlpha?: boolean }
): Promise<string> {
  const dataUrl = await new Promise<string>((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(String(reader.result || ''));
    reader.onerror = () => reject(new Error('Gagal membaca berkas gambar.'));
    reader.readAsDataURL(file);
  });

  return await new Promise<string>((resolve, reject) => {
    const img = new Image();
    img.onload = () => {
      let { width, height } = img;
      const ratio = Math.min(options.maxWidth / width, options.maxHeight / height, 1);
      width = Math.max(1, Math.round(width * ratio));
      height = Math.max(1, Math.round(height * ratio));

      const renderScaled = (scale: number, forceJpeg = false): string => {
        const w = Math.max(1, Math.round(width * scale));
        const h = Math.max(1, Math.round(height * scale));
        const c = document.createElement('canvas');
        c.width = w;
        c.height = h;
        const cCtx = c.getContext('2d');
        if (!cCtx) return dataUrl;
        if (forceJpeg) {
          cCtx.fillStyle = '#ffffff';
          cCtx.fillRect(0, 0, w, h);
        } else {
          cCtx.clearRect(0, 0, w, h);
        }
        cCtx.drawImage(img, 0, 0, w, h);
        const mime = !forceJpeg && options.preserveAlpha ? 'image/png' : 'image/jpeg';
        return c.toDataURL(mime, !forceJpeg && options.preserveAlpha ? undefined : 0.86);
      };

      let resultUrl = renderScaled(1, false);
      if (options.preserveAlpha && resultUrl.length > 1.5 * 1024 * 1024) {
        resultUrl = renderScaled(0.75, false);
      }
      if (options.preserveAlpha && resultUrl.length > 1.5 * 1024 * 1024) {
        resultUrl = renderScaled(0.85, true);
      }
      resolve(resultUrl);
    };
    img.onerror = () => reject(new Error('Format gambar tidak valid atau rusak.'));
    img.src = dataUrl;
  });
}
