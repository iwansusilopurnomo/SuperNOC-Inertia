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

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-[#e5e7eb] px-5 py-3.5 text-xs text-[#4b5563]">
            <div>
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

            <div className="flex flex-wrap items-center gap-3">
                {showPerPage && (
                    <div className="flex items-center gap-2">
                        <span className="text-[11px] text-[#70747d]">Per halaman</span>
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
                    <div className="flex items-center gap-1.5">
                        {data.links.map((link, idx) => {
                            const isPrev = idx === 0;
                            const isNext = idx === data.links.length - 1;
                            return (
                                <button
                                    key={idx}
                                    type="button"
                                    disabled={!link.url}
                                    onClick={() => goTo(link.url)}
                                    className={`inline-flex h-8 min-w-8 items-center justify-center rounded-[10px] px-2.5 text-xs font-medium transition-all ${
                                        link.active
                                            ? 'bg-[#2142e7] text-white shadow-[inset_0_0_0_1px_#182fa5]'
                                            : link.url
                                              ? 'border border-[#e5e7eb] bg-white text-[#374151] hover:bg-[#f3f4f6]'
                                              : 'border border-transparent bg-[#f9fafb] text-[#70747d]/50 cursor-not-allowed'
                                    }`}
                                >
                                    {isPrev ? (
                                        <ChevronLeft className="h-3.5 w-3.5" />
                                    ) : isNext ? (
                                        <ChevronRight className="h-3.5 w-3.5" />
                                    ) : (
                                        <span dangerouslySetInnerHTML={{ __html: link.label }} />
                                    )}
                                </button>
                            );
                        })}
                    </div>
                )}
            </div>
        </div>
    );
}
