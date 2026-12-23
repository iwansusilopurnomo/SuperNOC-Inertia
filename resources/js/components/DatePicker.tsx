import { useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { Calendar, ChevronDown, ChevronLeft, ChevronRight, X } from '@/components/icons';

interface DatePickerProps {
    value: string | null | undefined;
    onChange: (value: string) => void;
    mode?: 'date' | 'datetime';
    placeholder?: string;
    required?: boolean;
    disabled?: boolean;
    size?: 'sm' | 'md';
    className?: string;
}

interface MenuPos {
    top?: number;
    bottom?: number;
    left: number;
}

const MONTH_NAMES = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
const MONTH_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const DAY_HEADERS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const pad = (n: number): string => String(n).padStart(2, '0');

/**
 * Converts an ISO timestamp (including UTC `...Z` strings serialized by Laravel)
 * into a local `YYYY-MM-DDTHH:mm` string while leaving naive timestamps untouched.
 */
export function toLocalDateTimeInput(raw: string | null | undefined): string {
    const str = String(raw ?? '').trim();
    if (!str) return '';
    if (/[zZ]|[+-]\d{2}:?\d{2}$/.test(str)) {
        const d = new Date(str);
        if (!Number.isNaN(d.getTime())) {
            return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
        }
    }
    return str.replace(' ', 'T').slice(0, 16);
}

interface ParsedValue {
    year: number;
    month: number; // 0-11
    day: number;
    hour: number;
    minute: number;
}

function parseValue(raw: string | null | undefined): ParsedValue | null {
    const str = toLocalDateTimeInput(raw);
    if (!str) return null;
    const match = str.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T\s](\d{2}):(\d{2}))?/);
    if (!match) return null;
    const year = Number(match[1]);
    const month = Number(match[2]) - 1;
    const day = Number(match[3]);
    const hour = match[4] !== undefined ? Number(match[4]) : 0;
    const minute = match[5] !== undefined ? Number(match[5]) : 0;
    if (month < 0 || month > 11 || day < 1 || day > 31) return null;
    return { year, month, day, hour, minute };
}

function formatOutput(p: ParsedValue, mode: 'date' | 'datetime'): string {
    const datePart = `${p.year}-${pad(p.month + 1)}-${pad(p.day)}`;
    return mode === 'datetime' ? `${datePart}T${pad(p.hour)}:${pad(p.minute)}` : datePart;
}

function formatDisplay(p: ParsedValue | null, mode: 'date' | 'datetime'): string {
    if (!p) return '';
    const base = `${pad(p.day)} ${MONTH_SHORT[p.month]} ${p.year}`;
    return mode === 'datetime' ? `${base}, ${pad(p.hour)}:${pad(p.minute)}` : base;
}

interface CompactOption {
    value: number;
    label: string;
}

function CompactDropdown({
    value,
    options,
    onChange,
    open,
    onToggle,
    onClose,
    placement = 'down',
    widthClass = 'w-auto',
    menuWidthClass = 'min-w-[110px]',
    mono = false,
}: {
    value: number;
    options: CompactOption[];
    onChange: (val: number) => void;
    open: boolean;
    onToggle: () => void;
    onClose: () => void;
    placement?: 'down' | 'up';
    widthClass?: string;
    menuWidthClass?: string;
    mono?: boolean;
}) {
    const activeRef = useRef<HTMLButtonElement>(null);
    const selectedLabel = options.find((o) => o.value === value)?.label ?? String(value);

    useEffect(() => {
        if (open && activeRef.current) {
            activeRef.current.scrollIntoView({ block: 'center' });
        }
    }, [open]);

    return (
        <div className={`relative ${widthClass}`}>
            <button
                type="button"
                onClick={onToggle}
                className={`h-7 w-full rounded-[8px] border bg-white px-2 text-[11px] font-semibold text-[#111827] inline-flex items-center justify-between gap-1 outline-none transition-colors ${
                    open ? 'border-[#2142e7] ring-2 ring-[#2142e7]/10' : 'border-[#e5e7eb] hover:border-[#d9dadc]'
                } ${mono ? 'font-mono' : ''}`}
            >
                <span className="truncate">{selectedLabel}</span>
                <ChevronDown className={`h-3 w-3 shrink-0 text-[#70747d] transition-transform ${open ? 'rotate-180 text-[#2142e7]' : ''}`} />
            </button>

            {open && (
                <div
                    className={`arcade-floating no-scrollbar absolute z-[90] max-h-44 overflow-y-auto p-1 ${menuWidthClass} ${
                        placement === 'up' ? 'bottom-full mb-1 right-0' : 'top-full mt-1 left-0'
                    }`}
                >
                    {options.map((opt) => {
                        const isActive = opt.value === value;
                        return (
                            <button
                                key={opt.value}
                                ref={isActive ? activeRef : undefined}
                                type="button"
                                onClick={() => {
                                    onChange(opt.value);
                                    onClose();
                                }}
                                className={`w-full rounded-[7px] px-2 py-1.5 text-left text-[11px] transition-colors ${
                                    mono ? 'font-mono text-center' : ''
                                } ${
                                    isActive
                                        ? 'bg-[#2142e7] text-white font-semibold'
                                        : 'text-[#374151] hover:bg-[#f3f4f6] hover:text-[#111827]'
                                }`}
                            >
                                {opt.label}
                            </button>
                        );
                    })}
                </div>
            )}
        </div>
    );
}

export default function DatePicker({
    value,
    onChange,
    mode = 'date',
    placeholder,
    required = false,
    disabled = false,
    size = 'md',
    className = '',
}: DatePickerProps) {
    const parsed = useMemo(() => parseValue(value), [value]);
    const today = useMemo(() => new Date(), []);

    const [open, setOpen] = useState(false);
    const [openMenu, setOpenMenu] = useState<null | 'month' | 'year' | 'hour' | 'minute'>(null);
    const [viewYear, setViewYear] = useState(parsed?.year ?? today.getFullYear());
    const [viewMonth, setViewMonth] = useState(parsed?.month ?? today.getMonth());
    const [menuPos, setMenuPos] = useState<MenuPos | null>(null);

    const rootRef = useRef<HTMLDivElement>(null);
    const menuRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!open) {
            setOpenMenu(null);
            return;
        }
        if (parsed) {
            setViewYear(parsed.year);
            setViewMonth(parsed.month);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const updatePosition = useCallback(() => {
        const el = rootRef.current;
        if (!el) return;
        const rect = el.getBoundingClientRect();
        const menuW = 288;
        const menuH = mode === 'datetime' ? 360 : 316;
        const gap = 6;
        const margin = 12;
        const vw = window.innerWidth;
        const vh = window.innerHeight;

        const spaceBelow = vh - rect.bottom - margin;
        const spaceAbove = rect.top - margin;
        const openAbove = spaceBelow < menuH && spaceAbove > spaceBelow;

        let left = rect.left;
        if (left + menuW > vw - margin) {
            left = Math.max(margin, vw - margin - menuW);
        }
        if (left < margin) left = margin;

        setMenuPos(
            openAbove
                ? { bottom: vh - rect.top + gap, left }
                : { top: rect.bottom + gap, left }
        );
    }, [mode]);

    useLayoutEffect(() => {
        if (!open) {
            setMenuPos(null);
            return;
        }
        updatePosition();
        window.addEventListener('resize', updatePosition);
        window.addEventListener('scroll', updatePosition, true);
        return () => {
            window.removeEventListener('resize', updatePosition);
            window.removeEventListener('scroll', updatePosition, true);
        };
    }, [open, updatePosition]);

    useEffect(() => {
        if (!open) return;
        const onDown = (e: MouseEvent) => {
            const target = e.target as Node;
            if (
                rootRef.current &&
                !rootRef.current.contains(target) &&
                (!menuRef.current || !menuRef.current.contains(target))
            ) {
                setOpen(false);
            }
        };
        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') {
                e.stopPropagation();
                if (openMenu) {
                    setOpenMenu(null);
                } else {
                    setOpen(false);
                }
            }
        };
        document.addEventListener('mousedown', onDown);
        window.addEventListener('keydown', onKey, true);
        return () => {
            document.removeEventListener('mousedown', onDown);
            window.removeEventListener('keydown', onKey, true);
        };
    }, [open, openMenu]);

    const days = useMemo(() => {
        const firstDay = new Date(viewYear, viewMonth, 1);
        const startOffset = (firstDay.getDay() + 6) % 7; // Monday = 0
        const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
        const prevMonthDays = new Date(viewYear, viewMonth, 0).getDate();

        const cells: Array<{ year: number; month: number; day: number; outside: boolean }> = [];

        for (let i = startOffset - 1; i >= 0; i--) {
            const d = prevMonthDays - i;
            const prevMonth = viewMonth === 0 ? 11 : viewMonth - 1;
            const prevYear = viewMonth === 0 ? viewYear - 1 : viewYear;
            cells.push({ year: prevYear, month: prevMonth, day: d, outside: true });
        }

        for (let d = 1; d <= daysInMonth; d++) {
            cells.push({ year: viewYear, month: viewMonth, day: d, outside: false });
        }

        const remaining = 42 - cells.length;
        for (let d = 1; d <= remaining; d++) {
            const nextMonth = viewMonth === 11 ? 0 : viewMonth + 1;
            const nextYear = viewMonth === 11 ? viewYear + 1 : viewYear;
            cells.push({ year: nextYear, month: nextMonth, day: d, outside: true });
        }

        return cells;
    }, [viewYear, viewMonth]);

    const years = useMemo(() => {
        const current = new Date().getFullYear();
        const min = Math.min(current - 10, viewYear - 2);
        const max = Math.max(current + 5, viewYear + 2);
        const list: number[] = [];
        for (let y = min; y <= max; y++) list.push(y);
        return list;
    }, [viewYear]);

    const currentHour = parsed?.hour ?? today.getHours();
    const currentMinute = parsed?.minute ?? today.getMinutes();

    const shiftMonth = (delta: number) => {
        const next = new Date(viewYear, viewMonth + delta, 1);
        setViewYear(next.getFullYear());
        setViewMonth(next.getMonth());
    };

    const pickDay = (year: number, month: number, day: number) => {
        onChange(formatOutput({ year, month, day, hour: currentHour, minute: currentMinute }, mode));
        if (mode === 'date') {
            setOpen(false);
        } else {
            setViewYear(year);
            setViewMonth(month);
        }
    };

    const pickTime = (hour: number, minute: number) => {
        const base = parsed ?? {
            year: today.getFullYear(),
            month: today.getMonth(),
            day: today.getDate(),
            hour,
            minute,
        };
        onChange(formatOutput({ ...base, hour, minute }, 'datetime'));
    };

    const pickToday = () => {
        const now = new Date();
        setViewYear(now.getFullYear());
        setViewMonth(now.getMonth());
        onChange(
            formatOutput(
                {
                    year: now.getFullYear(),
                    month: now.getMonth(),
                    day: now.getDate(),
                    hour: now.getHours(),
                    minute: now.getMinutes(),
                },
                mode
            )
        );
        if (mode === 'date') setOpen(false);
    };

    const paddingCls = size === 'sm' ? 'h-9 px-3 text-xs rounded-[10px]' : 'h-10 px-3 text-xs rounded-[12px]';
    const labelText = formatDisplay(parsed, mode);
    const effectivePlaceholder = placeholder ?? (mode === 'datetime' ? 'Pilih tanggal & waktu...' : 'Pilih tanggal...');

    const popover =
        open && menuPos && typeof document !== 'undefined'
            ? createPortal(
                  <div
                      ref={menuRef}
                      style={{
                          position: 'fixed',
                          top: menuPos.top,
                          bottom: menuPos.bottom,
                          left: menuPos.left,
                          width: 288,
                          zIndex: 80,
                      }}
                      className="arcade-floating p-3 select-none"
                  >
                      {/* Month / Year Header */}
                      <div className="flex items-center justify-between gap-1.5 mb-2.5">
                          <div className="flex items-center gap-1 min-w-0">
                              <CompactDropdown
                                  value={viewMonth}
                                  options={MONTH_NAMES.map((m, idx) => ({ value: idx, label: m }))}
                                  onChange={setViewMonth}
                                  open={openMenu === 'month'}
                                  onToggle={() => setOpenMenu((m) => (m === 'month' ? null : 'month'))}
                                  onClose={() => setOpenMenu(null)}
                                  menuWidthClass="w-32"
                              />
                              <CompactDropdown
                                  value={viewYear}
                                  options={years.map((y) => ({ value: y, label: String(y) }))}
                                  onChange={setViewYear}
                                  open={openMenu === 'year'}
                                  onToggle={() => setOpenMenu((m) => (m === 'year' ? null : 'year'))}
                                  onClose={() => setOpenMenu(null)}
                                  menuWidthClass="w-20"
                                  mono
                              />
                          </div>
                          <div className="flex items-center gap-0.5 shrink-0">
                              <button
                                  type="button"
                                  onClick={() => shiftMonth(-1)}
                                  title="Bulan sebelumnya"
                                  className="h-7 w-7 rounded-[8px] flex items-center justify-center text-[#4b5563] hover:bg-[#f3f4f6] hover:text-[#111827]"
                              >
                                  <ChevronLeft className="h-3.5 w-3.5" />
                              </button>
                              <button
                                  type="button"
                                  onClick={() => shiftMonth(1)}
                                  title="Bulan berikutnya"
                                  className="h-7 w-7 rounded-[8px] flex items-center justify-center text-[#4b5563] hover:bg-[#f3f4f6] hover:text-[#111827]"
                              >
                                  <ChevronRight className="h-3.5 w-3.5" />
                              </button>
                          </div>
                      </div>

                      {/* Day Headers */}
                      <div className="grid grid-cols-7 mb-1">
                          {DAY_HEADERS.map((d) => (
                              <div key={d} className="text-center text-[10px] font-semibold text-[#70747d] py-1">
                                  {d}
                              </div>
                          ))}
                      </div>

                      {/* Day Grid */}
                      <div className="grid grid-cols-7 gap-0.5">
                          {days.map((cell) => {
                              const isSelected =
                                  parsed !== null &&
                                  parsed.year === cell.year &&
                                  parsed.month === cell.month &&
                                  parsed.day === cell.day;
                              const isToday =
                                  today.getFullYear() === cell.year &&
                                  today.getMonth() === cell.month &&
                                  today.getDate() === cell.day;

                              return (
                                  <button
                                      key={`${cell.year}-${cell.month}-${cell.day}`}
                                      type="button"
                                      onClick={() => pickDay(cell.year, cell.month, cell.day)}
                                      className={`h-8 w-full rounded-[8px] text-[11px] font-medium transition-colors ${
                                          isSelected
                                              ? 'bg-[#2142e7] text-white font-semibold'
                                              : isToday
                                              ? 'bg-[#2142e7]/10 text-[#2142e7] font-semibold hover:bg-[#2142e7]/20'
                                              : cell.outside
                                              ? 'text-[#9ca3af] hover:bg-[#f3f4f6]'
                                              : 'text-[#111827] hover:bg-[#f3f4f6]'
                                      }`}
                                  >
                                      {cell.day}
                                  </button>
                              );
                          })}
                      </div>

                      {/* Time Picker for datetime mode */}
                      {mode === 'datetime' && (
                          <div className="mt-2.5 pt-2.5 border-t border-[#e5e7eb] flex items-center justify-between gap-2">
                              <span className="text-[11px] font-medium text-[#4b5563]">Waktu (WIB)</span>
                              <div className="flex items-center gap-1">
                                  <CompactDropdown
                                      value={currentHour}
                                      options={Array.from({ length: 24 }, (_, h) => ({ value: h, label: pad(h) }))}
                                      onChange={(h) => pickTime(h, currentMinute)}
                                      open={openMenu === 'hour'}
                                      onToggle={() => setOpenMenu((m) => (m === 'hour' ? null : 'hour'))}
                                      onClose={() => setOpenMenu(null)}
                                      placement="up"
                                      widthClass="w-14"
                                      menuWidthClass="w-16"
                                      mono
                                  />
                                  <span className="text-xs font-bold text-[#4b5563]">:</span>
                                  <CompactDropdown
                                      value={currentMinute}
                                      options={Array.from({ length: 60 }, (_, m) => ({ value: m, label: pad(m) }))}
                                      onChange={(m) => pickTime(currentHour, m)}
                                      open={openMenu === 'minute'}
                                      onToggle={() => setOpenMenu((m) => (m === 'minute' ? null : 'minute'))}
                                      onClose={() => setOpenMenu(null)}
                                      placement="up"
                                      widthClass="w-14"
                                      menuWidthClass="w-16"
                                      mono
                                  />
                              </div>
                          </div>
                      )}

                      {/* Footer Actions */}
                      <div className="mt-2.5 pt-2 border-t border-[#e5e7eb] flex items-center justify-between text-[11px] font-semibold">
                          <button
                              type="button"
                              onClick={() => {
                                  onChange('');
                                  setOpen(false);
                              }}
                              className="text-[#70747d] hover:text-rose-600 transition-colors"
                          >
                              Kosongkan
                          </button>
                          <div className="flex items-center gap-3">
                              <button
                                  type="button"
                                  onClick={pickToday}
                                  className="text-[#2142e7] hover:underline"
                              >
                                  Hari Ini
                              </button>
                              {mode === 'datetime' && (
                                  <button
                                      type="button"
                                      onClick={() => setOpen(false)}
                                      className="rounded-[7px] bg-[#2142e7] px-2.5 py-1 text-white hover:opacity-90"
                                  >
                                      Selesai
                                  </button>
                              )}
                          </div>
                      </div>
                  </div>,
                  document.body
              )
            : null;

    return (
        <div ref={rootRef} className={`relative ${className}`}>
            {required && (
                <input
                    tabIndex={-1}
                    aria-hidden="true"
                    required
                    value={String(value ?? '')}
                    onChange={() => {}}
                    className="sr-only"
                />
            )}

            <button
                type="button"
                disabled={disabled}
                onClick={() => {
                    if (disabled) return;
                    setOpen((prev) => !prev);
                }}
                className={`w-full flex items-center justify-between gap-2 border bg-white text-left outline-none transition-colors ${paddingCls} ${
                    open
                        ? 'border-[#2142e7] ring-2 ring-[#2142e7]/10'
                        : 'border-[#e5e7eb] hover:border-[#d9dadc]'
                } ${disabled ? 'opacity-60 cursor-not-allowed bg-[#f9fafb]' : ''}`}
            >
                <span className={`truncate ${labelText ? 'text-[#111827] font-medium' : 'text-[#70747d]'}`}>
                    {labelText || effectivePlaceholder}
                </span>
                <span className="flex items-center gap-1 shrink-0">
                    {value && !disabled && (
                        <span
                            role="button"
                            onClick={(e) => {
                                e.stopPropagation();
                                onChange('');
                            }}
                            title="Kosongkan tanggal"
                            className="rounded p-0.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                        >
                            <X className="h-3 w-3" />
                        </span>
                    )}
                    <Calendar className={`h-3.5 w-3.5 ${open ? 'text-[#2142e7]' : 'text-[#70747d]'}`} />
                </span>
            </button>

            {popover}
        </div>
    );
}
