import { useEffect, useRef, useState } from 'react';
import { ChevronDown, Plus, Search, X } from '@/components/icons';

interface ResellerPickerProps {
    value: string;
    onChange: (value: string) => void;
    placeholder?: string;
    disabled?: boolean;
}

export default function ResellerPicker({
    value,
    onChange,
    placeholder = 'Pilih reseller atau ketik nama pelanggan...',
    disabled = false,
}: ResellerPickerProps) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<Array<{ value: string; label: string }>>([]);
    const [loading, setLoading] = useState(false);
    const rootRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!open) return;
        const onClick = (e: MouseEvent) => {
            if (rootRef.current && !rootRef.current.contains(e.target as Node)) {
                setOpen(false);
            }
        };
        document.addEventListener('mousedown', onClick);
        return () => document.removeEventListener('mousedown', onClick);
    }, [open]);

    useEffect(() => {
        if (!open) return;
        const ctrl = new AbortController();
        const timer = setTimeout(async () => {
            setLoading(true);
            try {
                const res = await fetch(`/api-web/resellers/search?q=${encodeURIComponent(query)}`, {
                    signal: ctrl.signal,
                    headers: { Accept: 'application/json' },
                });
                if (res.ok) {
                    const data = await res.json();
                    const options = Array.isArray(data?.options) ? data.options : Array.isArray(data) ? data : [];
                    setResults(options);
                }
            } catch {
                // ignore abort
            } finally {
                setLoading(false);
            }
        }, 180);

        return () => {
            clearTimeout(timer);
            ctrl.abort();
        };
    }, [open, query]);

    const trimmed = query.trim();
    const hasExactMatch = results.some((r) => r.value.toLowerCase() === trimmed.toLowerCase());

    return (
        <div ref={rootRef} className="relative w-full">
            <button
                type="button"
                disabled={disabled}
                onClick={() => {
                    if (!disabled) {
                        setOpen((v) => !v);
                    }
                }}
                className={`h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-left text-xs flex items-center justify-between gap-2 transition-colors ${
                    disabled ? 'opacity-60 cursor-not-allowed bg-[#f3f4f6]' : 'hover:border-[#d9dadc] cursor-pointer'
                } ${open ? 'border-[#2142e7] ring-2 ring-[#2142e7]/10' : ''}`}
            >
                <span className={`truncate ${value ? 'text-[#111827]' : 'text-[#70747d]'}`}>
                    {value || placeholder}
                </span>
                <div className="flex items-center gap-1 shrink-0">
                    {value && !disabled && (
                        <span
                            role="button"
                            tabIndex={-1}
                            onClick={(e) => {
                                e.stopPropagation();
                                onChange('');
                            }}
                            className="p-0.5 text-[#70747d] hover:text-[#111827] cursor-pointer"
                        >
                            <X className="h-3.5 w-3.5" />
                        </span>
                    )}
                    <ChevronDown className={`h-4 w-4 text-[#70747d] transition-transform ${open ? 'rotate-180 text-[#2142e7]' : ''}`} />
                </div>
            </button>

            {open && !disabled && (
                <div className="absolute left-0 right-0 z-50 mt-1.5 rounded-[12px] border border-[#e5e7eb] bg-white shadow-lg overflow-hidden">
                    <div className="flex items-center gap-2 border-b border-[#e5e7eb] px-3 py-2">
                        <Search className="h-3.5 w-3.5 text-[#70747d] shrink-0" />
                        <input
                            type="text"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder="Cari reseller atau ketik nama baru..."
                            className="w-full bg-transparent text-xs text-[#111827] placeholder:text-[#70747d] outline-none"
                            autoFocus
                        />
                    </div>
                    <div className="max-h-56 overflow-y-auto no-scrollbar py-1">
                        {loading ? (
                            <div className="px-3 py-3 text-center text-xs text-[#70747d]">Memuat...</div>
                        ) : (
                            <>
                                {trimmed !== '' && !hasExactMatch && (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            onChange(trimmed);
                                            setOpen(false);
                                            setQuery('');
                                        }}
                                        className="w-full px-3 py-2 text-left text-xs text-[#2142e7] font-medium hover:bg-[#2142e7]/[0.07] flex items-center gap-2 border-b border-[#e5e7eb]"
                                    >
                                        <Plus className="h-3.5 w-3.5 shrink-0" />
                                        <span className="truncate">Gunakan pelanggan baru: &ldquo;{trimmed}&rdquo;</span>
                                    </button>
                                )}
                                {results.length === 0 ? (
                                    <div className="px-3 py-3 text-center text-xs text-[#70747d]">
                                        Tidak ada reseller cocok
                                    </div>
                                ) : (
                                    results.map((item) => (
                                        <button
                                            key={item.value}
                                            type="button"
                                            onClick={() => {
                                                onChange(item.value);
                                                setOpen(false);
                                                setQuery('');
                                            }}
                                            className={`w-full px-3 py-2 text-left text-xs truncate transition-colors ${
                                                value === item.value
                                                    ? 'bg-[#2142e7]/[0.07] text-[#2142e7] font-semibold'
                                                    : 'text-[#374151] hover:bg-[#f3f4f6]'
                                            }`}
                                        >
                                            {item.label}
                                        </button>
                                    ))
                                )}
                            </>
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
