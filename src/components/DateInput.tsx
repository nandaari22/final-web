import { Calendar, ChevronLeft, ChevronRight, X } from 'lucide-react';
import {
  useCallback,
  useEffect,
  useMemo,
  useRef,
  useState,
  type ChangeEvent,
  type KeyboardEvent,
} from 'react';
import { createPortal } from 'react-dom';
import {
  isoToMMDDYYYY,
  maskMMDDYYYY,
  parseMMDDYYYYToIso,
  toLocalIsoDate,
} from '../utils/dateFormat.ts';

export interface DateInputChangeEvent {
  target: {
    value: string;
    name?: string;
    id?: string;
  };
  currentTarget: {
    value: string;
    name?: string;
    id?: string;
  };
}

export interface DateInputProps {
  value?: string | null;
  onChange?: (e: DateInputChangeEvent) => void;
  min?: string;
  max?: string;
  id?: string;
  name?: string;
  required?: boolean;
  disabled?: boolean;
  readOnly?: boolean;
  className?: string;
  placeholder?: string;
  title?: string;
  'aria-label'?: string;
}

const MONTH_NAMES = [
  'Januari',
  'Februari',
  'Maret',
  'April',
  'Mei',
  'Juni',
  'Juli',
  'Agustus',
  'September',
  'Oktober',
  'November',
  'Desember',
];

const WEEKDAY_SHORT = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

function parseIsoParts(iso: string): { year: number; month: number; day: number } | null {
  const m = String(iso || '').trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (!m) return null;
  return { year: Number(m[1]), month: Number(m[2]) - 1, day: Number(m[3]) };
}

function buildIso(year: number, monthIndex: number, day: number): string {
  return `${year}-${String(monthIndex + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
}

/**
 * Input & pemilih tanggal terpadu berformat MM-DD-YYYY.
 * Tidak bergantung pada locale browser/OS, sehingga tampilan di dalam kotak input
 * maupun popup kalender selalu konsisten MM-DD-YYYY.
 * Nilai internal/onChange tetap ISO YYYY-MM-DD agar filter, sort, dan database tetap akurat.
 */
export function DateInput({
  value,
  onChange,
  min,
  max,
  id,
  name,
  required,
  disabled,
  readOnly,
  className = '',
  placeholder = 'MM-DD-YYYY',
  title,
  'aria-label': ariaLabel,
}: DateInputProps) {
  const normalizedIso = value ? parseMMDDYYYYToIso(value) || '' : '';
  const displayFromProp = isoToMMDDYYYY(normalizedIso);
  const minIso = min ? parseMMDDYYYYToIso(min) || '' : '';
  const maxIso = max ? parseMMDDYYYYToIso(max) || '' : '';

  const [text, setText] = useState(displayFromProp);
  const [isFocused, setIsFocused] = useState(false);
  const [open, setOpen] = useState(false);
  const [popoverPos, setPopoverPos] = useState<{ top: number; left: number }>({
    top: 0,
    left: 0,
  });

  const initialView = useMemo(() => {
    const p = parseIsoParts(normalizedIso);
    if (p) return { year: p.year, month: p.month };
    const now = new Date();
    return { year: now.getFullYear(), month: now.getMonth() };
  }, [normalizedIso]);

  const [viewYear, setViewYear] = useState(initialView.year);
  const [viewMonth, setViewMonth] = useState(initialView.month);

  const wrapperRef = useRef<HTMLSpanElement | null>(null);
  const popoverRef = useRef<HTMLDivElement | null>(null);

  useEffect(() => {
    if (!isFocused) {
      setText(displayFromProp);
    }
  }, [displayFromProp, isFocused]);

  useEffect(() => {
    if (open) {
      const p = parseIsoParts(normalizedIso);
      if (p) {
        setViewYear(p.year);
        setViewMonth(p.month);
      } else {
        const now = new Date();
        setViewYear(now.getFullYear());
        setViewMonth(now.getMonth());
      }
    }
  }, [open, normalizedIso]);

  const emitChange = useCallback(
    (nextIso: string) => {
      if (!onChange) return;
      const target = { value: nextIso, name, id };
      onChange({ target, currentTarget: target });
    },
    [onChange, name, id]
  );

  const updatePosition = useCallback(() => {
    const el = wrapperRef.current;
    if (!el) return;
    const rect = el.getBoundingClientRect();
    const popW = 280;
    const popH = 330;
    const margin = 8;

    let left = rect.left;
    if (left + popW > window.innerWidth - margin) {
      left = Math.max(margin, window.innerWidth - popW - margin);
    }
    if (left < margin) left = margin;

    let top = rect.bottom + 6;
    if (top + popH > window.innerHeight - margin && rect.top - popH - 6 >= margin) {
      top = rect.top - popH - 6;
    } else if (top + popH > window.innerHeight - margin) {
      top = Math.max(margin, window.innerHeight - popH - margin);
    }

    setPopoverPos({ top, left });
  }, []);

  useEffect(() => {
    if (!open) return;
    updatePosition();

    const handleDocPointer = (ev: MouseEvent) => {
      const target = ev.target as Node | null;
      if (
        wrapperRef.current?.contains(target) ||
        popoverRef.current?.contains(target)
      ) {
        return;
      }
      setOpen(false);
    };

    const handleKey = (ev: globalThis.KeyboardEvent) => {
      if (ev.key === 'Escape') {
        setOpen(false);
      }
    };

    const handleViewport = () => updatePosition();

    document.addEventListener('mousedown', handleDocPointer, true);
    document.addEventListener('keydown', handleKey, true);
    window.addEventListener('resize', handleViewport);
    window.addEventListener('scroll', handleViewport, true);

    return () => {
      document.removeEventListener('mousedown', handleDocPointer, true);
      document.removeEventListener('keydown', handleKey, true);
      window.removeEventListener('resize', handleViewport);
      window.removeEventListener('scroll', handleViewport, true);
    };
  }, [open, updatePosition]);

  const isOutOfRange = useCallback(
    (iso: string) => {
      if (!iso) return false;
      if (minIso && iso < minIso) return true;
      if (maxIso && iso > maxIso) return true;
      return false;
    },
    [minIso, maxIso]
  );

  const handleTextChange = (e: ChangeEvent<HTMLInputElement>) => {
    if (disabled || readOnly) return;
    const masked = maskMMDDYYYY(e.target.value);
    setText(masked);

    if (!masked) {
      emitChange('');
      return;
    }

    if (masked.length === 10) {
      const nextIso = parseMMDDYYYYToIso(masked);
      if (nextIso && !isOutOfRange(nextIso)) {
        emitChange(nextIso);
        const p = parseIsoParts(nextIso);
        if (p) {
          setViewYear(p.year);
          setViewMonth(p.month);
        }
      }
    }
  };

  const handleBlur = () => {
    setIsFocused(false);
    if (!text.trim()) {
      setText('');
      if (normalizedIso) emitChange('');
      return;
    }
    const parsed = parseMMDDYYYYToIso(text);
    if (parsed && !isOutOfRange(parsed)) {
      setText(isoToMMDDYYYY(parsed));
      if (parsed !== normalizedIso) emitChange(parsed);
    } else {
      // Kembalikan ke nilai valid terakhir jika input belum lengkap / tidak valid
      setText(displayFromProp);
    }
  };

  const handleKeyDown = (e: KeyboardEvent<HTMLInputElement>) => {
    if (disabled || readOnly) return;
    if (e.key === 'ArrowDown' || (e.key === 'Enter' && !open)) {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        setOpen(true);
      }
    } else if (e.key === 'Escape' && open) {
      e.preventDefault();
      setOpen(false);
    }
  };

  const handleSelectDay = (iso: string) => {
    if (isOutOfRange(iso)) return;
    emitChange(iso);
    setText(isoToMMDDYYYY(iso));
    setOpen(false);
  };

  const handlePrevMonth = () => {
    if (viewMonth === 0) {
      setViewMonth(11);
      setViewYear((y) => y - 1);
    } else {
      setViewMonth((m) => m - 1);
    }
  };

  const handleNextMonth = () => {
    if (viewMonth === 11) {
      setViewMonth(0);
      setViewYear((y) => y + 1);
    } else {
      setViewMonth((m) => m + 1);
    }
  };

  const todayIso = useMemo(() => toLocalIsoDate(new Date()), []);
  const todayDisabled = isOutOfRange(todayIso);

  const yearOptions = useMemo(() => {
    const nowY = new Date().getFullYear();
    const minY = Math.min(nowY - 10, viewYear - 5, 2015);
    const maxY = Math.max(nowY + 10, viewYear + 5, 2035);
    const arr: number[] = [];
    for (let y = minY; y <= maxY; y += 1) arr.push(y);
    return arr;
  }, [viewYear]);

  const calendarCells = useMemo(() => {
    const firstDay = new Date(viewYear, viewMonth, 1).getDay();
    const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
    const prevMonthDays = new Date(viewYear, viewMonth, 0).getDate();

    const cells: Array<{ iso: string; day: number; inMonth: boolean }> = [];
    for (let i = firstDay - 1; i >= 0; i -= 1) {
      const d = prevMonthDays - i;
      const m = viewMonth === 0 ? 11 : viewMonth - 1;
      const y = viewMonth === 0 ? viewYear - 1 : viewYear;
      cells.push({ iso: buildIso(y, m, d), day: d, inMonth: false });
    }
    for (let d = 1; d <= daysInMonth; d += 1) {
      cells.push({ iso: buildIso(viewYear, viewMonth, d), day: d, inMonth: true });
    }
    let nextDay = 1;
    while (cells.length % 7 !== 0) {
      const m = viewMonth === 11 ? 0 : viewMonth + 1;
      const y = viewMonth === 11 ? viewYear + 1 : viewYear;
      cells.push({ iso: buildIso(y, m, nextDay), day: nextDay, inMonth: false });
      nextDay += 1;
    }
    return cells;
  }, [viewYear, viewMonth]);

  const isInlineFixedWidth = /\bw-\[/.test(className);
  const wrapperClass = isInlineFixedWidth
    ? 'relative inline-flex items-center align-middle max-w-full min-w-[140px]'
    : 'relative flex items-center w-full max-w-full min-w-[140px]';

  const popover =
    open && typeof document !== 'undefined'
      ? createPortal(
          <div
            ref={popoverRef}
            role="dialog"
            aria-label="Pilih tanggal (MM-DD-YYYY)"
            style={{
              position: 'fixed',
              top: popoverPos.top,
              left: popoverPos.left,
              zIndex: 9999,
            }}
            className="w-[280px] rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden text-slate-800 select-none"
          >
            {/* Header format MM-DD-YYYY */}
            <div className="bg-gradient-to-r from-indigo-600 to-sky-600 px-3.5 py-2.5 text-white flex items-center justify-between gap-2">
              <div>
                <div className="text-[10px] font-semibold uppercase tracking-wider text-indigo-100">
                  Format MM-DD-YYYY
                </div>
                <div className="text-sm font-bold font-mono tabular-nums leading-tight mt-0.5">
                  {displayFromProp || placeholder}
                </div>
              </div>
              <button
                type="button"
                onClick={() => setOpen(false)}
                aria-label="Tutup kalender"
                className="p-1 rounded-lg text-white/80 hover:text-white hover:bg-white/15 transition-colors cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            {/* Navigasi Bulan & Tahun */}
            <div className="px-3 pt-2.5 pb-1.5 flex items-center justify-between gap-1.5">
              <button
                type="button"
                onClick={handlePrevMonth}
                aria-label="Bulan sebelumnya"
                className="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-600 transition-colors cursor-pointer"
              >
                <ChevronLeft className="w-3.5 h-3.5" />
              </button>

              <div className="flex items-center gap-1 flex-1 min-w-0 justify-center">
                <select
                  value={viewMonth}
                  onChange={(e) => setViewMonth(Number(e.target.value))}
                  aria-label="Pilih bulan"
                  className="text-xs font-semibold text-slate-800 bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 cursor-pointer"
                >
                  {MONTH_NAMES.map((label, idx) => (
                    <option key={label} value={idx}>
                      {label}
                    </option>
                  ))}
                </select>
                <select
                  value={viewYear}
                  onChange={(e) => setViewYear(Number(e.target.value))}
                  aria-label="Pilih tahun"
                  className="text-xs font-semibold font-mono tabular-nums text-slate-800 bg-slate-50 border border-slate-200 rounded-lg px-1.5 py-1 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 cursor-pointer"
                >
                  {yearOptions.map((y) => (
                    <option key={y} value={y}>
                      {y}
                    </option>
                  ))}
                </select>
              </div>

              <button
                type="button"
                onClick={handleNextMonth}
                aria-label="Bulan berikutnya"
                className="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-600 transition-colors cursor-pointer"
              >
                <ChevronRight className="w-3.5 h-3.5" />
              </button>
            </div>

            {/* Nama Hari */}
            <div className="grid grid-cols-7 gap-0.5 px-2.5 pt-1 text-center">
              {WEEKDAY_SHORT.map((wd) => (
                <div
                  key={wd}
                  className="text-[10px] font-bold text-slate-400 uppercase tracking-wide py-1"
                >
                  {wd}
                </div>
              ))}
            </div>

            {/* Tanggal */}
            <div className="grid grid-cols-7 gap-0.5 px-2.5 pb-2.5">
              {calendarCells.map((cell) => {
                const isSelected = normalizedIso === cell.iso;
                const isToday = todayIso === cell.iso;
                const cellDisabled = isOutOfRange(cell.iso);
                return (
                  <button
                    key={cell.iso}
                    type="button"
                    disabled={cellDisabled}
                    onClick={() => handleSelectDay(cell.iso)}
                    title={isoToMMDDYYYY(cell.iso)}
                    className={`h-8 w-full rounded-lg text-xs font-mono tabular-nums transition-colors ${
                      cellDisabled
                        ? 'text-slate-300 cursor-not-allowed'
                        : isSelected
                        ? 'bg-indigo-600 text-white font-bold shadow-sm cursor-pointer'
                        : isToday
                        ? 'bg-sky-50 text-sky-700 font-bold ring-1 ring-sky-300 hover:bg-sky-100 cursor-pointer'
                        : cell.inMonth
                        ? 'text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 font-medium cursor-pointer'
                        : 'text-slate-400 hover:bg-slate-100 cursor-pointer'
                    }`}
                  >
                    {cell.day}
                  </button>
                );
              })}
            </div>

            {/* Aksi Cepat */}
            <div className="px-3 py-2 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-2">
              <button
                type="button"
                disabled={todayDisabled}
                onClick={() => handleSelectDay(todayIso)}
                className="px-2.5 py-1 text-[11px] font-semibold rounded-lg bg-white border border-slate-200 text-indigo-700 hover:bg-indigo-50 disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer"
              >
                Hari Ini ({isoToMMDDYYYY(todayIso)})
              </button>
              {!required && normalizedIso && (
                <button
                  type="button"
                  onClick={() => {
                    emitChange('');
                    setText('');
                    setOpen(false);
                  }}
                  className="px-2 py-1 text-[11px] font-semibold rounded-lg text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                >
                  Hapus
                </button>
              )}
            </div>
          </div>,
          document.body
        )
      : null;

  return (
    <span
      ref={wrapperRef}
      className={wrapperClass}
      data-date-format="MM-DD-YYYY"
    >
      {/* Hidden input untuk kompatibilitas submit form / name */}
      {name && <input type="hidden" name={name} value={normalizedIso} />}

      <input
        id={id}
        type="text"
        inputMode="numeric"
        autoComplete="off"
        maxLength={10}
        required={required}
        disabled={disabled}
        readOnly={readOnly}
        value={text}
        placeholder={placeholder}
        title={title || 'Ketik atau klik kalender untuk memilih tanggal (MM-DD-YYYY)'}
        aria-label={ariaLabel}
        onFocus={() => setIsFocused(true)}
        onBlur={handleBlur}
        onChange={handleTextChange}
        onKeyDown={handleKeyDown}
        onClick={() => {
          if (!disabled && !readOnly) {
            setOpen(true);
          }
        }}
        className={`${className} pr-8 min-w-[140px] font-mono tabular-nums cursor-pointer disabled:cursor-not-allowed`.trim()}
      />

      <button
        type="button"
        tabIndex={-1}
        disabled={disabled || readOnly}
        onClick={() => {
          if (!disabled && !readOnly) {
            setOpen((prev) => !prev);
          }
        }}
        aria-label="Buka pemilih tanggal"
        className={`absolute right-1.5 top-1/2 -translate-y-1/2 p-1 rounded-md transition-colors ${
          disabled || readOnly
            ? 'text-slate-300 cursor-not-allowed'
            : 'text-slate-400 hover:text-indigo-600 hover:bg-indigo-50/70 cursor-pointer'
        }`}
      >
        <Calendar aria-hidden="true" className="w-3.5 h-3.5" />
      </button>

      {popover}
    </span>
  );
}
