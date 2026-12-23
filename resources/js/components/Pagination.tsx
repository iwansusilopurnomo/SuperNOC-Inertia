import { router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from '@/components/icons';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface PaginationProps {
    data: Paginated<unknown>;
    perPage?: number;
    perPageOptions?: number[];
    onPerPageChange?: (perPage: number) => void;
}

type PageItem = number | 'ellipsis';

function buildPageItems(current: number, last: number): PageItem[] {
    if (last <= 7) {
        return Array.from({ length: last }, (_, i) => i + 1);
    }

    const items: PageItem[] = [1];
    const start = Math.max(2, current - 1);
    const end = Math.min(last - 1, current + 1);

    if (start > 2) {
        items.push('ellipsis');
    }

    for (let page = start; page <= end; page++) {
        items.push(page);
    }

    if (end < last - 1) {
        items.push('ellipsis');
    }

    items.push(last);
    return items;
}

function buildPageUrl(data: Paginated<unknown>, page: number): string | null {
    const labelMatch = data.links.find((l) => l.label === String(page))?.url;
    if (labelMatch) return labelMatch;

    const template = data.links.find((l) => Boolean(l.url))?.url;
    if (!template) return null;

    try {
        const parsed = new URL(template, window.location.origin);
        parsed.searchParams.set('page', String(page));
        return parsed.pathname + parsed.search + parsed.hash;
    } catch {
        return null;
    }
}

export default function Pagination({
    data,
    perPage,
    perPageOptions = [10, 25, 50, 100],
    onPerPageChange,
}: PaginationProps) {
    const goTo = (url: string | null) => {
        if (!url) return;
        router.visit(url, { preserveState: true, preserveScroll: true });
    };

    const showPerPage = Boolean(onPerPageChange && perPage);
    const prevUrl = data.links[0]?.url ?? null;
    const nextUrl = data.links[data.links.length - 1]?.url ?? null;
    const pageItems = buildPageItems(data.current_page, data.last_page);

    return (
        <div className="flex flex-col gap-3 border-t border-[#e5e7eb] px-4 py-3 text-xs text-[#4b5563] md:flex-row md:items-center md:justify-between md:px-5 md:py-3.5">
            <div className="text-center md:text-left">
                {data.total === 0 ? (
                    <span>Tidak ada data ditampilkan</span>
                ) : (
                    <>
                        Menampilkan{' '}
                        <strong className="font-semibold text-[#111827]">{data.from ?? 1}</strong>–
                        <strong className="font-semibold text-[#111827]">
                            {data.to ?? data.total}
                        </strong>{' '}
                        dari{' '}
                        <strong className="font-semibold text-[#111827]">
                            {data.total.toLocaleString('id-ID')}
                        </strong>{' '}
                        data
                    </>
                )}
            </div>

            <div className="flex flex-col items-center gap-2.5 sm:flex-row sm:justify-between md:w-auto md:justify-end md:gap-3">
                {showPerPage && (
                    <div className="flex items-center gap-2 shrink-0">
                        <span className="text-[11px] text-[#70747d] whitespace-nowrap">Per halaman</span>
                        <Select
                            size="sm"
                            align="right"
                            placement="top"
                            searchable={false}
                            value={perPage!}
                            onChange={(val) => onPerPageChange!(Number(val))}
                            options={perPageOptions.map((n) => ({
                                value: String(n),
                                label: String(n),
                            }))}
                            className="w-20"
                        />
                    </div>
                )}

                {data.last_page > 1 && (
                    <>
                        {/* Mobile compact pagination (< md) */}
                        <div className="flex md:hidden items-center justify-center gap-2">
                            <button
                                type="button"
                                disabled={!prevUrl}
                                onClick={() => goTo(prevUrl)}
                                aria-label="Halaman sebelumnya"
                                className={`inline-flex h-8 w-8 items-center justify-center rounded-[10px] transition-all ${
                                    prevUrl
                                        ? 'border border-[#e5e7eb] bg-white text-[#374151] hover:bg-[#f3f4f6]'
                                        : 'border border-transparent bg-[#f9fafb] text-[#70747d]/50 cursor-not-allowed'
                                }`}
                            >
                                <ChevronLeft className="h-3.5 w-3.5" />
                            </button>
                            <span className="px-2 text-xs font-medium text-[#374151] whitespace-nowrap">
                                Hal{' '}
                                <strong className="font-semibold text-[#111827]">
                                    {data.current_page}
                                </strong>{' '}
                                / {data.last_page.toLocaleString('id-ID')}
                            </span>
                            <button
                                type="button"
                                disabled={!nextUrl}
                                onClick={() => goTo(nextUrl)}
                                aria-label="Halaman berikutnya"
                                className={`inline-flex h-8 w-8 items-center justify-center rounded-[10px] transition-all ${
                                    nextUrl
                                        ? 'border border-[#e5e7eb] bg-white text-[#374151] hover:bg-[#f3f4f6]'
                                        : 'border border-transparent bg-[#f9fafb] text-[#70747d]/50 cursor-not-allowed'
                                }`}
                            >
                                <ChevronRight className="h-3.5 w-3.5" />
                            </button>
                        </div>

                        {/* Tablet & Desktop pagination (md+) */}
                        <div className="hidden md:flex flex-wrap items-center justify-end gap-1.5 max-w-full">
                            <button
                                type="button"
                                disabled={!prevUrl}
                                onClick={() => goTo(prevUrl)}
                                aria-label="Halaman sebelumnya"
                                className={`inline-flex h-8 min-w-8 items-center justify-center rounded-[10px] px-2 text-xs font-medium transition-all ${
                                    prevUrl
                                        ? 'border border-[#e5e7eb] bg-white text-[#374151] hover:bg-[#f3f4f6]'
                                        : 'border border-transparent bg-[#f9fafb] text-[#70747d]/50 cursor-not-allowed'
                                }`}
                            >
                                <ChevronLeft className="h-3.5 w-3.5" />
                            </button>

                            {pageItems.map((item, idx) => {
                                if (item === 'ellipsis') {
                                    return (
                                        <span
                                            key={`ellipsis-${idx}`}
                                            className="inline-flex h-8 min-w-6 items-center justify-center px-1 text-xs text-[#70747d]"
                                        >
                                            …
                                        </span>
                                    );
                                }
                                const isActive = item === data.current_page;
                                const pageUrl = buildPageUrl(data, item);
                                return (
                                    <button
                                        key={item}
                                        type="button"
                                        disabled={!pageUrl || isActive}
                                        onClick={() => goTo(pageUrl)}
                                        className={`inline-flex h-8 min-w-8 items-center justify-center rounded-[10px] px-2.5 text-xs font-medium transition-all ${
                                            isActive
                                                ? 'bg-[#2142e7] text-white shadow-[inset_0_0_0_1px_#182fa5]'
                                                : pageUrl
                                                  ? 'border border-[#e5e7eb] bg-white text-[#374151] hover:bg-[#f3f4f6]'
                                                  : 'border border-transparent bg-[#f9fafb] text-[#70747d]/50 cursor-not-allowed'
                                        }`}
                                    >
                                        {item.toLocaleString('id-ID')}
                                    </button>
                                );
                            })}

                            <button
                                type="button"
                                disabled={!nextUrl}
                                onClick={() => goTo(nextUrl)}
                                aria-label="Halaman berikutnya"
                                className={`inline-flex h-8 min-w-8 items-center justify-center rounded-[10px] px-2 text-xs font-medium transition-all ${
                                    nextUrl
                                        ? 'border border-[#e5e7eb] bg-white text-[#374151] hover:bg-[#f3f4f6]'
                                        : 'border border-transparent bg-[#f9fafb] text-[#70747d]/50 cursor-not-allowed'
                                }`}
                            >
                                <ChevronRight className="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </>
                )}
            </div>
        </div>
    );
}
