import { Head, Link, router } from '@inertiajs/react';
import { AlertCircle, ArrowUpDown, RefreshCw, Search, Users } from '@/components/icons';
import { useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface Reseller {
    id: number;
    code: string | null;
    name: string | null;
    full_name: string | null;
    owner_name: string | null;
    nik: string | null;
    npwp: string | null;
    nib: string | null;
    phone: string | null;
    address: string | null;
}

interface Props {
    resellers: Paginated<Reseller>;
    filters: {
        search: string;
        category: string;
        sort: string;
        dir: string;
        per_page: number;
    };
    stats: {
        total: number;
        sub: number;
        cor: number;
    };
    lastSyncedAt: string | null;
    apiError: string | null;
}

export default function Resellers({ resellers, filters, stats, lastSyncedAt, apiError }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [showLegal, setShowLegal] = useState(false);
    const [refreshing, setRefreshing] = useState(false);

    const applyFilters = (overrides: Record<string, string | number> = {}) => {
        router.get(
            '/data-reseller',
            {
                search,
                category: filters.category,
                sort: filters.sort,
                dir: filters.dir,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const toggleSort = (col: string) => {
        const nextDir = filters.sort === col && filters.dir === 'asc' ? 'desc' : 'asc';
        applyFilters({ sort: col, dir: nextDir });
    };

    const handleRefresh = () => {
        setRefreshing(true);
        router.get(
            '/data-reseller',
            { ...filters, search, refresh: 1 },
            {
                preserveState: true,
                onFinish: () => setRefreshing(false),
            }
        );
    };

    return (
        <AppLayout title="Data Master Reseller">
            <Head title="Data Reseller" />

            <div className="space-y-5">
                {/* Stats */}
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div className="arcade-card p-4 sm:p-5 flex items-center justify-between gap-3">
                        <div>
                            <p className="text-xs text-[#70747d]">Total Reseller</p>
                            <p className="mt-1 text-2xl font-bold text-[#111827]">{stats.total}</p>
                        </div>
                        <Users className="h-6 w-6 text-[#2142e7]" />
                    </div>
                    <div className="arcade-card p-4 sm:p-5">
                        <p className="text-xs text-[#70747d]">Sub-Reseller (SUB)</p>
                        <p className="mt-1 text-2xl font-bold text-emerald-600">{stats.sub}</p>
                    </div>
                    <div className="arcade-card p-4 sm:p-5">
                        <p className="text-xs text-[#70747d]">Corporate (COR)</p>
                        <p className="mt-1 text-2xl font-bold text-indigo-600">{stats.cor}</p>
                    </div>
                </div>

                {apiError && (
                    <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 flex items-center gap-2">
                        <AlertCircle className="h-4 w-4 shrink-0" />
                        <span>{apiError}</span>
                    </div>
                )}

                {/* Main Card */}
                <div className="arcade-card">
                    {/* Header Row */}
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827] tracking-[-0.015em]">
                                Data Master Reseller
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Tersimpan di database lokal · Auto-sync harian (02:00 WIB)
                                {lastSyncedAt ? ` · Terakhir sync: ${lastSyncedAt}` : ''}
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-3">
                            <label className="flex items-center gap-1.5 text-xs text-[#4b5563] select-none">
                                <input
                                    type="checkbox"
                                    checked={showLegal}
                                    onChange={(e) => setShowLegal(e.target.checked)}
                                    className="rounded border-[#e5e7eb] text-[#2142e7]"
                                />
                                Tampilkan NIK/NPWP/NIB
                            </label>
                            <button
                                type="button"
                                onClick={handleRefresh}
                                disabled={refreshing}
                                className="inline-flex items-center gap-1.5 arcade-btn-ghost h-9 px-3.5 text-xs"
                            >
                                <RefreshCw className={`h-3.5 w-3.5 text-[#2142e7] ${refreshing ? 'animate-spin' : ''}`} />
                                Sync API
                            </button>
                        </div>
                    </div>

                    {/* Search & Filter Toolbar */}
                    <div className="px-4 sm:px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-2.5">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyFilters({ search, page: 1 });
                            }}
                            className="flex items-center gap-2 w-full sm:flex-1 sm:min-w-[240px] sm:max-w-md"
                        >
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-[#70747d]" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Cari kode, nama reseller, pemilik, telepon..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button
                                type="submit"
                                className="arcade-btn-dark h-9 px-4 text-xs shrink-0"
                            >
                                Cari
                            </button>
                        </form>

                        <div className="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            <Select
                                size="sm"
                                align="right"
                                value={filters.category}
                                onChange={(val) => applyFilters({ category: val, page: 1 })}
                                options={[
                                    { value: '', label: 'Semua Kategori' },
                                    { value: 'SUB', label: 'Sub-Reseller (SUB)' },
                                    { value: 'COR', label: 'Corporate (COR)' },
                                ]}
                                className="flex-1 sm:flex-none sm:w-44"
                            />
                            {(filters.category || filters.search) && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        router.get('/data-reseller', {}, { preserveState: true, replace: true });
                                    }}
                                    className="h-9 px-3 rounded-[10px] text-xs font-medium text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                >
                                    Reset
                                </button>
                            )}
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-center text-xs">
                            <thead className="bg-[#f9fafb] text-[#4b5563] border-b border-[#e5e7eb]">
                                <tr>
                                    <th className="px-4 py-3 font-semibold">
                                        <button
                                            type="button"
                                            onClick={() => toggleSort('code')}
                                            className="inline-flex items-center gap-1 hover:text-[#111827]"
                                        >
                                            Kode <ArrowUpDown className="h-3 w-3" />
                                        </button>
                                    </th>
                                    <th className="px-4 py-3 font-semibold">
                                        <button
                                            type="button"
                                            onClick={() => toggleSort('name')}
                                            className="inline-flex items-center gap-1 hover:text-[#111827]"
                                        >
                                            Nama Reseller <ArrowUpDown className="h-3 w-3" />
                                        </button>
                                    </th>
                                    <th className="px-4 py-3 font-semibold">Nama Pemilik</th>
                                    {showLegal && (
                                        <>
                                            <th className="px-4 py-3 font-semibold">NIK</th>
                                            <th className="px-4 py-3 font-semibold">NPWP</th>
                                            <th className="px-4 py-3 font-semibold">NIB</th>
                                        </>
                                    )}
                                    <th className="px-4 py-3 font-semibold">Telepon</th>
                                    <th className="px-4 py-3 font-semibold">Alamat</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]/70">
                                {resellers.data.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={showLegal ? 8 : 5}
                                            className="px-4 py-10 text-center text-[#70747d]"
                                        >
                                            Tidak ada data reseller.
                                        </td>
                                    </tr>
                                ) : (
                                    resellers.data.map((row, idx) => (
                                        <tr
                                            key={row.id ?? idx}
                                            onClick={() => router.visit(`/data-reseller/${row.id}`)}
                                            className="cursor-pointer transition-colors hover:bg-[#f3f4f6]/80"
                                            title="Klik untuk membuka Profil 360°"
                                        >
                                            <td className="px-4 py-3 font-mono text-[11px] font-medium text-[#2142e7] whitespace-nowrap">
                                                {row.code || '-'}
                                            </td>
                                            <td className="px-4 py-3 font-medium text-[#111827]">
                                                <Link
                                                    href={`/data-reseller/${row.id}`}
                                                    onClick={(e) => e.stopPropagation()}
                                                    className="hover:text-[#2142e7] hover:underline"
                                                >
                                                    {row.name || '-'}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3 text-[#4b5563]">
                                                {row.owner_name || <span className="text-[#70747d]">Belum diisi</span>}
                                            </td>
                                            {showLegal && (
                                                <>
                                                    <td className="px-4 py-3 font-mono text-[11px] text-[#4b5563]">
                                                        {row.nik || '-'}
                                                    </td>
                                                    <td className="px-4 py-3 font-mono text-[11px] text-[#4b5563]">
                                                        {row.npwp || '-'}
                                                    </td>
                                                    <td className="px-4 py-3 font-mono text-[11px] text-[#4b5563]">
                                                        {row.nib || '-'}
                                                    </td>
                                                </>
                                            )}
                                            <td className="px-4 py-3 text-[#4b5563] whitespace-nowrap">
                                                {row.phone || '-'}
                                            </td>
                                            <td className="px-4 py-3 text-[#4b5563] max-w-xs truncate mx-auto" title={row.address ?? ''}>
                                                {row.address || '-'}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    <Pagination
                        data={resellers}
                        perPage={filters.per_page}
                        perPageOptions={[10, 25, 50, 100]}
                        onPerPageChange={(n) => applyFilters({ per_page: n })}
                    />
                </div>
            </div>
        </AppLayout>
    );
}
