import { useEffect, useMemo, useRef, useState } from 'react';
import { Check, ChevronDown, Search, X } from '@/components/icons';

export interface SelectOption {
    value: string;
    label: string;
}

interface SelectProps {
    value: string | number;
    onChange: (value: string) => void;
    options: Array<string | SelectOption>;
    placeholder?: string;
    searchable?: boolean;
    clearable?: boolean;
    disabled?: boolean;
    required?: boolean;
    size?: 'sm' | 'md';
    align?: 'left' | 'right';
    placement?: 'bottom' | 'top';
    className?: string;
}

export default function Select({
    value,
    onChange,
    options,
    placeholder = 'Pilih opsi...',
    searchable,
    clearable = false,
    disabled = false,
    required = false,
    size = 'md',
    align = 'left',
    placement = 'bottom',
    className = '',
}: SelectProps) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const rootRef = useRef<HTMLDivElement>(null);

    const normalized = useMemo<SelectOption[]>(
        () =>
            options.map((opt) =>
                typeof opt === 'string' ? { value: opt, label: opt } : opt
            ),
        [options]
    );

    const strValue = String(value ?? '');
    const selectedOption = normalized.find((o) => o.value === strValue);
    const showSearch = searchable ?? normalized.length >= 6;

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        if (!q) return normalized;
        return normalized.filter(
            (o) =>
                o.label.toLowerCase().includes(q) ||
                o.value.toLowerCase().includes(q)
        );
    }, [normalized, query]);

    useEffect(() => {
        if (!open) return;
        const onDown = (e: MouseEvent) => {
            if (rootRef.current && !rootRef.current.contains(e.target as Node)) {
                setOpen(false);
                setQuery('');
            }
        };
        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') {
                setOpen(false);
                setQuery('');
            }
        };
        document.addEventListener('mousedown', onDown);
        window.addEventListener('keydown', onKey);
        return () => {
            document.removeEventListener('mousedown', onDown);
            window.removeEventListener('keydown', onKey);
        };
    }, [open]);

    const paddingCls =
        size === 'sm'
            ? 'h-9 px-3 text-xs rounded-[10px]'
            : 'h-10 px-3 text-xs rounded-[12px]';

    return (
        <div ref={rootRef} className={`relative ${className}`}>
            {/* Hidden native input for HTML5 required validation if needed */}
            {required && (
                <input
                    tabIndex={-1}
                    aria-hidden="true"
                    required
                    value={strValue}
                    onChange={() => {}}
                    className="sr-only"
                />
            )}

            <button
                type="button"
                disabled={disabled}
                onClick={() => {
                    if (disabled) return;
                    setOpen((o) => !o);
                }}
                className={`w-full flex items-center justify-between gap-2 border bg-white text-left outline-none transition-colors ${paddingCls} ${
                    open
                        ? 'border-[#2142e7] ring-2 ring-[#2142e7]/10'
                        : 'border-[#e5e7eb] hover:border-[#d9dadc]'
                } ${disabled ? 'opacity-60 cursor-not-allowed bg-[#f9fafb]' : ''}`}
            >
                <span
                    className={`truncate ${
                        selectedOption && selectedOption.value !== ''
                            ? 'text-[#111827] font-medium'
                            : 'text-[#70747d]'
                    }`}
                >
                    {selectedOption ? selectedOption.label : placeholder}
                </span>
                <span className="flex items-center gap-1 shrink-0">
                    {clearable && strValue !== '' && !disabled && (
                        <span
                            role="button"
                            onClick={(e) => {
                                e.stopPropagation();
                                onChange('');
                            }}
                            className="rounded p-0.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                        >
                            <X className="h-3 w-3" />
                        </span>
                    )}
                    <ChevronDown
                        className={`h-3.5 w-3.5 text-[#70747d] transition-transform duration-150 ${
                            open ? 'rotate-180 text-[#2142e7]' : ''
                        }`}
                    />
                </span>
            </button>

            {open && (
                <div
                    className={`absolute z-50 min-w-full w-max max-w-[260px] arcade-floating overflow-hidden ${
                        align === 'right' ? 'right-0' : 'left-0'
                    } ${placement === 'top' ? 'bottom-full mb-1.5' : 'top-full mt-1.5'}`}
                >
                    {showSearch && (
                        <div className="p-2 border-b border-[#e5e7eb] flex items-center gap-2">
                            <Search className="h-3.5 w-3.5 text-[#70747d] shrink-0" />
                            <input
                                autoFocus
                                type="text"
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder="Cari..."
                                className="w-full bg-transparent text-xs text-[#111827] placeholder:text-[#70747d] outline-none"
                            />
                        </div>
                    )}
                    <div className="max-h-56 overflow-y-auto no-scrollbar p-1">
                        {filtered.length === 0 ? (
                            <div className="py-4 text-center text-xs text-[#70747d]">
                                Tidak ada hasil
                            </div>
                        ) : (
                            filtered.map((opt) => {
                                const isSelected = opt.value === strValue;
                                return (
                                    <button
                                        key={opt.value}
                                        type="button"
                                        onClick={() => {
                                            onChange(opt.value);
                                            setOpen(false);
                                            setQuery('');
                                        }}
                                        className={`w-full flex items-center justify-between gap-2 rounded-[8px] px-2.5 py-2 text-left text-xs transition-colors ${
                                            isSelected
                                                ? 'bg-[#2142e7]/[0.08] text-[#2142e7] font-semibold'
                                                : 'text-[#374151] hover:bg-[#f3f4f6] hover:text-[#111827]'
                                        }`}
                                    >
                                        <span className="truncate">{opt.label}</span>
                                        {isSelected && (
                                            <Check className="h-3.5 w-3.5 shrink-0 text-[#2142e7]" />
                                        )}
                                    </button>
                                );
                            })
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
