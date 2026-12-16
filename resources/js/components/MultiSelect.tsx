import { useEffect, useMemo, useRef, useState } from 'react';
import { Check, ChevronDown, Search, X } from '@/components/icons';

interface MultiSelectProps {
    values: string[];
    onChange: (values: string[]) => void;
    options: string[];
    placeholder?: string;
    disabled?: boolean;
    emptyMessage?: string;
}

export default function MultiSelect({
    values,
    onChange,
    options,
    placeholder = 'Pilih opsi...',
    disabled = false,
    emptyMessage = 'Pilih Data Center terlebih dahulu',
}: MultiSelectProps) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const rootRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!open) return;
        const onClick = (e: MouseEvent) => {
            if (rootRef.current && !rootRef.current.contains(e.target as Node)) {
                setOpen(false);
            }
        };
        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') setOpen(false);
        };
        document.addEventListener('mousedown', onClick);
        document.addEventListener('keydown', onKey);
        return () => {
            document.removeEventListener('mousedown', onClick);
            document.removeEventListener('keydown', onKey);
        };
    }, [open]);

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        if (!q) return options;
        return options.filter((opt) => opt.toLowerCase().includes(q));
    }, [options, query]);

    const toggleValue = (val: string) => {
        if (values.includes(val)) {
            onChange(values.filter((v) => v !== val));
        } else {
            onChange([...values, val]);
        }
    };

    const removeValue = (val: string) => {
        onChange(values.filter((v) => v !== val));
    };

    return (
        <div ref={rootRef} className="relative w-full">
            <button
                type="button"
                disabled={disabled}
                onClick={() => {
                    if (!disabled) {
                        setOpen((v) => !v);
                        setQuery('');
                    }
                }}
                className={`min-h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-1.5 text-left text-xs transition-colors flex items-center justify-between gap-2 ${
                    disabled ? 'opacity-60 cursor-not-allowed bg-[#f3f4f6]' : 'hover:border-[#d9dadc] cursor-pointer'
                } ${open ? 'border-[#2142e7] ring-2 ring-[#2142e7]/10' : ''}`}
            >
                <div className="flex flex-wrap items-center gap-1 flex-1 min-w-0">
                    {values.length === 0 ? (
                        <span className="text-[#70747d] py-0.5">{placeholder}</span>
                    ) : (
                        values.map((val) => (
                            <span
                                key={val}
                                className="inline-flex items-center gap-1 rounded-[7px] bg-[#2142e7]/10 text-[#2142e7] px-2 py-0.5 text-[11px] font-medium"
                            >
                                <span>{val}</span>
                                {!disabled && (
                                    <span
                                        role="button"
                                        tabIndex={-1}
                                        onClick={(e) => {
                                            e.stopPropagation();
                                            removeValue(val);
                                        }}
                                        className="hover:text-[#111827] cursor-pointer"
                                    >
                                        <X className="h-3 w-3" />
                                    </span>
                                )}
                            </span>
                        ))
                    )}
                </div>
                <ChevronDown
                    className={`h-4 w-4 shrink-0 text-[#70747d] transition-transform ${open ? 'rotate-180 text-[#2142e7]' : ''}`}
                />
            </button>

            {open && !disabled && (
                <div className="absolute left-0 right-0 z-50 mt-1.5 rounded-[12px] border border-[#e5e7eb] bg-white shadow-lg overflow-hidden">
                    {options.length >= 6 && (
                        <div className="flex items-center gap-2 border-b border-[#e5e7eb] px-3 py-2">
                            <Search className="h-3.5 w-3.5 text-[#70747d] shrink-0" />
                            <input
                                type="text"
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder="Cari rack..."
                                className="w-full bg-transparent text-xs text-[#111827] placeholder:text-[#70747d] outline-none"
                                autoFocus
                            />
                        </div>
                    )}
                    <div className="max-h-52 overflow-y-auto no-scrollbar py-1">
                        {filtered.length === 0 ? (
                            <div className="px-3 py-3 text-center text-xs text-[#70747d]">
                                {options.length === 0 ? emptyMessage : 'Tidak ada hasil'}
                            </div>
                        ) : (
                            filtered.map((opt) => {
                                const selected = values.includes(opt);
                                return (
                                    <button
                                        key={opt}
                                        type="button"
                                        onClick={() => toggleValue(opt)}
                                        className={`w-full px-3 py-2 text-left text-xs flex items-center justify-between gap-2 transition-colors ${
                                            selected
                                                ? 'bg-[#2142e7]/[0.07] text-[#2142e7] font-semibold'
                                                : 'text-[#374151] hover:bg-[#f3f4f6]'
                                        }`}
                                    >
                                        <span className="truncate">{opt}</span>
                                        {selected && <Check className="h-3.5 w-3.5 shrink-0 text-[#2142e7]" />}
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
