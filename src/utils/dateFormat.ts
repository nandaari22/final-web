/**
 * Utilitas terpusat format tanggal aplikasi: MM-DD-YYYY
 * Menyimpan nilai internal/API tetap ISO YYYY-MM-DD agar kompatibel dengan database,
 * filter, dan pengurutan, sementara seluruh tampilan dan input memakai MM-DD-YYYY.
 */

function pad2(num: number): string {
  return String(num).padStart(2, '0');
}

export function isValidCalendarDate(day: number, month: number, year: number): boolean {
  if (!Number.isInteger(day) || !Number.isInteger(month) || !Number.isInteger(year)) {
    return false;
  }
  if (year < 1900 || year > 2199 || month < 1 || month > 12 || day < 1 || day > 31) {
    return false;
  }
  const d = new Date(year, month - 1, day);
  return d.getFullYear() === year && d.getMonth() === month - 1 && d.getDate() === day;
}

/**
 * Mengonversi YYYY-MM-DD (atau ISO datetime / MM-DD-YYYY) ke MM-DD-YYYY tanpa efek geser zona waktu.
 */
export function isoToMMDDYYYY(raw?: string | null): string {
  const s = String(raw || '').trim();
  if (!s) return '';
  const isoMatch = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (isoMatch) {
    return `${isoMatch[2]}-${isoMatch[3]}-${isoMatch[1]}`;
  }
  const mdyMatch = s.match(/^(\d{1,2})[-/](\d{1,2})[-/](\d{4})/);
  if (mdyMatch) {
    const mm = Number(mdyMatch[1]);
    const dd = Number(mdyMatch[2]);
    const yyyy = Number(mdyMatch[3]);
    if (isValidCalendarDate(dd, mm, yyyy)) {
      return `${pad2(mm)}-${pad2(dd)}-${yyyy}`;
    }
  }
  return '';
}

/**
 * Format berbagai nilai tanggal (string ISO, MM-DD-YYYY, Date, timestamp) ke MM-DD-YYYY.
 */
export function formatDateMMDDYYYY(
  raw?: string | number | Date | null,
  fallback = '-'
): string {
  if (raw === null || raw === undefined || raw === '') return fallback;

  if (raw instanceof Date) {
    if (Number.isNaN(raw.getTime())) return fallback;
    return `${pad2(raw.getMonth() + 1)}-${pad2(raw.getDate())}-${raw.getFullYear()}`;
  }

  if (typeof raw === 'number') {
    const d = new Date(raw);
    if (Number.isNaN(d.getTime())) return fallback;
    return `${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}-${d.getFullYear()}`;
  }

  const s = String(raw).trim();
  if (!s || s === '-' || s === '0000-00-00') return fallback;

  // ISO date-only YYYY-MM-DD (tanpa timezone shift) -> MM-DD-YYYY
  const isoDateOnly = s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (isoDateOnly) {
    return `${isoDateOnly[2]}-${isoDateOnly[3]}-${isoDateOnly[1]}`;
  }

  // MM-DD-YYYY atau MM/DD/YYYY
  const mdyMatch = s.match(/^(\d{1,2})[-/](\d{1,2})[-/](\d{4})/);
  if (mdyMatch) {
    const mm = Number(mdyMatch[1]);
    const dd = Number(mdyMatch[2]);
    const yyyy = Number(mdyMatch[3]);
    if (isValidCalendarDate(dd, mm, yyyy)) {
      return `${pad2(mm)}-${pad2(dd)}-${yyyy}`;
    }
    // Fallback jika input lama berformat hari-bulan-tahun (angka pertama > 12)
    if (isValidCalendarDate(mm, dd, yyyy)) {
      return `${pad2(dd)}-${pad2(mm)}-${yyyy}`;
    }
  }

  // ISO datetime dengan jam / timezone
  const parsed = new Date(s.includes('T') ? s : s.replace(' ', 'T'));
  if (!Number.isNaN(parsed.getTime())) {
    return `${pad2(parsed.getMonth() + 1)}-${pad2(parsed.getDate())}-${parsed.getFullYear()}`;
  }

  // Fallback jika hanya awalan YYYY-MM-DD
  const prefixIso = s.match(/(\d{4})-(\d{2})-(\d{2})/);
  if (prefixIso) {
    return `${prefixIso[2]}-${prefixIso[3]}-${prefixIso[1]}`;
  }

  return s;
}

/**
 * Format tanggal dan waktu ke MM-DD-YYYY HH:mm (opsional dengan detik).
 */
export function formatDateTimeMMDDYYYY(
  raw?: string | number | Date | null,
  fallback = '-',
  withSeconds = false
): string {
  if (raw === null || raw === undefined || raw === '') return fallback;

  const d =
    raw instanceof Date
      ? raw
      : typeof raw === 'number'
      ? new Date(raw)
      : new Date(String(raw).trim().includes('T') ? String(raw).trim() : String(raw).trim().replace(' ', 'T'));

  if (Number.isNaN(d.getTime())) {
    return typeof raw === 'string' ? formatDateMMDDYYYY(raw, fallback) : fallback;
  }

  const datePart = `${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}-${d.getFullYear()}`;
  const timePart = withSeconds
    ? `${pad2(d.getHours())}:${pad2(d.getMinutes())}:${pad2(d.getSeconds())}`
    : `${pad2(d.getHours())}:${pad2(d.getMinutes())}`;
  return `${datePart} ${timePart}`;
}

/**
 * Mengonversi teks MM-DD-YYYY (atau MM/DD/YYYY atau YYYY-MM-DD) menjadi ISO YYYY-MM-DD.
 * Mengembalikan '' jika tidak valid atau belum lengkap.
 */
export function parseMMDDYYYYToIso(raw?: string | null): string {
  const s = String(raw || '').trim();
  if (!s) return '';

  const iso = s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (iso) {
    const yyyy = Number(iso[1]);
    const mm = Number(iso[2]);
    const dd = Number(iso[3]);
    if (isValidCalendarDate(dd, mm, yyyy)) {
      return `${yyyy}-${pad2(mm)}-${pad2(dd)}`;
    }
    return '';
  }

  const mdy = s.match(/^(\d{1,2})[-/](\d{1,2})[-/](\d{4})$/);
  if (mdy) {
    const mm = Number(mdy[1]);
    const dd = Number(mdy[2]);
    const yyyy = Number(mdy[3]);
    if (isValidCalendarDate(dd, mm, yyyy)) {
      return `${yyyy}-${pad2(mm)}-${pad2(dd)}`;
    }
    return '';
  }

  return '';
}

/**
 * Masking otomatis saat pengguna mengetik angka tanggal menjadi MM-DD-YYYY.
 */
export function maskMMDDYYYY(raw: string): string {
  const digits = String(raw || '').replace(/\D/g, '').slice(0, 8);
  if (digits.length <= 2) return digits;
  if (digits.length <= 4) return `${digits.slice(0, 2)}-${digits.slice(2)}`;
  return `${digits.slice(0, 2)}-${digits.slice(2, 4)}-${digits.slice(4)}`;
}

/**
 * Ganti semua pola ISO YYYY-MM-DD di dalam teks bebas menjadi MM-DD-YYYY.
 */
export function replaceIsoDatesInText(text?: string | null): string {
  if (!text) return '';
  return String(text).replace(/\b(\d{4})-(\d{2})-(\d{2})\b/g, '$2-$3-$1');
}

/**
 * Format tanggal hari ini dalam format MM-DD-YYYY.
 */
export function getTodayMMDDYYYY(): string {
  return formatDateMMDDYYYY(new Date());
}

/**
 * Mengonversi nilai Date ke string ISO lokal YYYY-MM-DD.
 */
export function toLocalIsoDate(d: Date = new Date()): string {
  return `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
}
