/**
 * Utilitas terpusat format tanggal aplikasi: DD-MM-YYYY
 * Menyimpan nilai internal/API tetap ISO YYYY-MM-DD agar kompatibel dengan database,
 * filter, dan pengurutan, sementara seluruh tampilan dan input memakai DD-MM-YYYY.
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
 * Mengonversi YYYY-MM-DD (atau ISO datetime / DD-MM-YYYY) ke DD-MM-YYYY tanpa efek geser zona waktu.
 */
export function isoToDDMMYYYY(raw?: string | null): string {
  const s = String(raw || '').trim();
  if (!s) return '';
  const isoMatch = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (isoMatch) {
    return `${isoMatch[3]}-${isoMatch[2]}-${isoMatch[1]}`;
  }
  const dmyMatch = s.match(/^(\d{1,2})[-/](\d{1,2})[-/](\d{4})/);
  if (dmyMatch) {
    const dd = Number(dmyMatch[1]);
    const mm = Number(dmyMatch[2]);
    const yyyy = Number(dmyMatch[3]);
    if (isValidCalendarDate(dd, mm, yyyy)) {
      return `${pad2(dd)}-${pad2(mm)}-${yyyy}`;
    }
  }
  return '';
}

/**
 * Format berbagai nilai tanggal (string ISO, DD-MM-YYYY, Date, timestamp) ke DD-MM-YYYY.
 */
export function formatDateDDMMYYYY(
  raw?: string | number | Date | null,
  fallback = '-'
): string {
  if (raw === null || raw === undefined || raw === '') return fallback;

  if (raw instanceof Date) {
    if (Number.isNaN(raw.getTime())) return fallback;
    return `${pad2(raw.getDate())}-${pad2(raw.getMonth() + 1)}-${raw.getFullYear()}`;
  }

  if (typeof raw === 'number') {
    const d = new Date(raw);
    if (Number.isNaN(d.getTime())) return fallback;
    return `${pad2(d.getDate())}-${pad2(d.getMonth() + 1)}-${d.getFullYear()}`;
  }

  const s = String(raw).trim();
  if (!s || s === '-' || s === '0000-00-00') return fallback;

  // ISO date-only YYYY-MM-DD (tanpa timezone shift) -> DD-MM-YYYY
  const isoDateOnly = s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (isoDateOnly) {
    return `${isoDateOnly[3]}-${isoDateOnly[2]}-${isoDateOnly[1]}`;
  }

  // DD-MM-YYYY atau DD/MM/YYYY
  const dmyMatch = s.match(/^(\d{1,2})[-/](\d{1,2})[-/](\d{4})/);
  if (dmyMatch) {
    const dd = Number(dmyMatch[1]);
    const mm = Number(dmyMatch[2]);
    const yyyy = Number(dmyMatch[3]);
    if (isValidCalendarDate(dd, mm, yyyy)) {
      return `${pad2(dd)}-${pad2(mm)}-${yyyy}`;
    }
    // Fallback jika input lama berformat bulan-hari-tahun (angka kedua > 12)
    if (isValidCalendarDate(mm, dd, yyyy)) {
      return `${pad2(mm)}-${pad2(dd)}-${yyyy}`;
    }
  }

  // ISO datetime dengan jam / timezone
  const parsed = new Date(s.includes('T') ? s : s.replace(' ', 'T'));
  if (!Number.isNaN(parsed.getTime())) {
    return `${pad2(parsed.getDate())}-${pad2(parsed.getMonth() + 1)}-${parsed.getFullYear()}`;
  }

  // Fallback jika hanya awalan YYYY-MM-DD
  const prefixIso = s.match(/(\d{4})-(\d{2})-(\d{2})/);
  if (prefixIso) {
    return `${prefixIso[3]}-${prefixIso[2]}-${prefixIso[1]}`;
  }

  return s;
}

/**
 * Format tanggal dan waktu ke DD-MM-YYYY HH:mm (opsional dengan detik).
 */
export function formatDateTimeDDMMYYYY(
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
    return typeof raw === 'string' ? formatDateDDMMYYYY(raw, fallback) : fallback;
  }

  const datePart = `${pad2(d.getDate())}-${pad2(d.getMonth() + 1)}-${d.getFullYear()}`;
  const timePart = withSeconds
    ? `${pad2(d.getHours())}:${pad2(d.getMinutes())}:${pad2(d.getSeconds())}`
    : `${pad2(d.getHours())}:${pad2(d.getMinutes())}`;
  return `${datePart} ${timePart}`;
}

/**
 * Mengonversi teks DD-MM-YYYY (atau DD/MM/YYYY atau YYYY-MM-DD) menjadi ISO YYYY-MM-DD.
 * Mengembalikan '' jika tidak valid atau belum lengkap.
 */
export function parseDDMMYYYYToIso(raw?: string | null): string {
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

  const dmy = s.match(/^(\d{1,2})[-/](\d{1,2})[-/](\d{4})$/);
  if (dmy) {
    const dd = Number(dmy[1]);
    const mm = Number(dmy[2]);
    const yyyy = Number(dmy[3]);
    if (isValidCalendarDate(dd, mm, yyyy)) {
      return `${yyyy}-${pad2(mm)}-${pad2(dd)}`;
    }
    return '';
  }

  return '';
}

/**
 * Masking otomatis saat pengguna mengetik angka tanggal menjadi DD-MM-YYYY.
 */
export function maskDDMMYYYY(raw: string): string {
  const digits = String(raw || '').replace(/\D/g, '').slice(0, 8);
  if (digits.length <= 2) return digits;
  if (digits.length <= 4) return `${digits.slice(0, 2)}-${digits.slice(2)}`;
  return `${digits.slice(0, 2)}-${digits.slice(2, 4)}-${digits.slice(4)}`;
}

/**
 * Ganti semua pola ISO YYYY-MM-DD di dalam teks bebas menjadi DD-MM-YYYY.
 */
export function replaceIsoDatesInText(text?: string | null): string {
  if (!text) return '';
  return String(text).replace(/\b(\d{4})-(\d{2})-(\d{2})\b/g, '$3-$2-$1');
}

/**
 * Format tanggal hari ini dalam format DD-MM-YYYY.
 */
export function getTodayDDMMYYYY(): string {
  return formatDateDDMMYYYY(new Date());
}

/**
 * Mengonversi nilai Date ke string ISO lokal YYYY-MM-DD.
 */
export function toLocalIsoDate(d: Date = new Date()): string {
  return `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
}
