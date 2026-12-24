import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    Eye,
    FileSpreadsheet,
    FileText,
    Pencil,
    Plus,
    Search,
    Trash2,
    Upload,
    User,
    X,
} from '@/components/icons';
import { useEffect, useRef, useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import DatePicker from '@/components/DatePicker';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface RepeaterItem {
    item: string;
}

interface ResellerLookup {
    external_id?: string | null;
    code?: string | null;
    name: string;
    full_name?: string | null;
    address?: string | null;
    owner_name?: string | null;
    phone?: string | null;
    npwp?: string | null;
}

interface FpdpRow {
    id: number;
    nomor_form?: string | null;
    id_pelanggan_lama?: string | null;
    nama_pelanggan_lama: string;
    npwp_lama?: string | null;
    alamat_pelanggan_lama?: string | null;
    alamat_instalasi_lama?: string | null;
    pic_lama?: string | null;
    jabatan_lama: string;
    telp_kantor_lama?: string | null;
    ext_lama?: string | null;
    handphone_lama?: string | null;
    email_lama?: string | null;
    layanan_lama?: RepeaterItem[] | string | null;
    media_lama: string;
    kecepatan_lama?: RepeaterItem[] | string | null;
    biaya_instalasi_lama?: RepeaterItem[] | string | null;
    biaya_bulanan_lama?: RepeaterItem[] | string | null;

    id_pelanggan_baru?: string | null;
    nama_pelanggan_baru?: string | null;
    npwp_baru?: string | null;
    alamat_pelanggan_baru?: string | null;
    alamat_instalasi_baru?: string | null;
    pic_baru?: string | null;
    jabatan_baru: string;
    telp_kantor_baru?: string | null;
    ext_baru?: string | null;
    handphone_baru?: string | null;
    email_baru?: string | null;
    layanan_baru?: RepeaterItem[] | string | null;
    media_baru: string;
    kecepatan_baru?: RepeaterItem[] | string | null;
    biaya_instalasi_baru?: RepeaterItem[] | string | null;
    biaya_bulanan_baru?: RepeaterItem[] | string | null;

    catatan_lain?: string | null;
    tanggal_efektif: string;
    status: string;
    attachments?: string[] | null;
}

interface Props {
    records: Paginated<FpdpRow>;
    filters: {
        search: string;
        status: string;
        nama_pelanggan_lama: string;
        per_page: number;
    };
    filterOptions: {
        customers: string[];
    };
}

const normalizeRepeater = (raw: unknown): RepeaterItem[] => {
    if (Array.isArray(raw)) {
        const list = raw
            .map((entry) => ({
                item: typeof entry === 'object' && entry !== null ? String((entry as { item?: unknown }).item ?? '') : String(entry ?? ''),
            }))
            .filter((x) => x.item !== '');
        return list.length > 0 ? list : [{ item: '' }];
    }
    if (typeof raw === 'string' && raw.trim() !== '') {
        return [{ item: raw }];
    }
    return [{ item: '' }];
};

const formatRibuan = (raw: string): string => {
    const digits = raw.replace(/\D/g, '');
    if (!digits) return '';
    return Number(digits).toLocaleString('id-ID');
};

const normalizeNumericRepeater = (raw: unknown): RepeaterItem[] =>
    normalizeRepeater(raw).map((entry) => ({
        item: entry.item ? formatRibuan(entry.item) : '',
    }));

const formatKecepatan = (raw: unknown): string => {
    const items = normalizeRepeater(raw).map((x) => x.item.replace(/\D/g, '')).filter(Boolean);
    return items.length ? items.map((v) => `${Number(v).toLocaleString('id-ID')} Mbps`).join(', ') : '-';
};

const formatBiaya = (raw: unknown): string => {
    const items = normalizeRepeater(raw).map((x) => x.item.replace(/\D/g, '')).filter(Boolean);
    return items.length ? items.map((v) => `Rp ${Number(v).toLocaleString('id-ID')}`).join(', ') : '-';
};

const formatDate = (val?: string | null) => {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
};

const statusBadgeClass = (status: string) => {
    switch (status) {
        case 'selesai':
            return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
        case 'batal':
            return 'bg-rose-50 text-rose-700 border border-rose-200';
        case 'progress':
            return 'bg-[#2142e7]/10 text-[#2142e7] border border-[#2142e7]/20';
        default:
            return 'bg-amber-50 text-amber-700 border border-amber-200';
    }
};

const emptyForm = () => ({
    id_pelanggan_lama: '',
    nama_pelanggan_lama: '',
    npwp_lama: '',
    alamat_pelanggan_lama: '',
    alamat_instalasi_lama: '',
    pic_lama: '',
    jabatan_lama: '',
    telp_kantor_lama: '',
    ext_lama: '',
    handphone_lama: '',
    email_lama: '',
    media_lama: 'FO',
    layanan_lama: [{ item: '' }] as RepeaterItem[],
    kecepatan_lama: [{ item: '' }] as RepeaterItem[],
    biaya_instalasi_lama: [{ item: '' }] as RepeaterItem[],
    biaya_bulanan_lama: [{ item: '' }] as RepeaterItem[],

    id_pelanggan_baru: '',
    nama_pelanggan_baru: '',
    npwp_baru: '',
    alamat_pelanggan_baru: '',
    alamat_instalasi_baru: '',
    pic_baru: '',
    jabatan_baru: '',
    telp_kantor_baru: '',
    ext_baru: '',
    handphone_baru: '',
    email_baru: '',
    media_baru: 'FO',
    layanan_baru: [{ item: '' }] as RepeaterItem[],
    kecepatan_baru: [{ item: '' }] as RepeaterItem[],
    biaya_instalasi_baru: [{ item: '' }] as RepeaterItem[],
    biaya_bulanan_baru: [{ item: '' }] as RepeaterItem[],

    catatan_lain: '',
    tanggal_efektif: new Date().toISOString().slice(0, 10),
    status: 'pending',
    existing_attachments: [] as string[],
    attachment_files: [] as File[],
});

export default function PerubahanDataPelanggans({ records, filters, filterOptions }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<FpdpRow | null>(null);
    const [viewing, setViewing] = useState<FpdpRow | null>(null);

    // Reseller autocomplete for FPDP auto-fill
    const [resellerQuery, setResellerQuery] = useState('');
    const [resellerOpen, setResellerOpen] = useState(false);
    const [resellerResults, setResellerResults] = useState<ResellerLookup[]>([]);
    const resellerRef = useRef<HTMLDivElement>(null);

    const form = useForm(emptyForm());

    useEffect(() => {
        if (!resellerOpen) return;
        const onClick = (e: MouseEvent) => {
            if (resellerRef.current && !resellerRef.current.contains(e.target as Node)) {
                setResellerOpen(false);
            }
        };
        document.addEventListener('mousedown', onClick);
        return () => document.removeEventListener('mousedown', onClick);
    }, [resellerOpen]);

    useEffect(() => {
        if (!resellerOpen) return;
        const ctrl = new AbortController();
        const t = setTimeout(async () => {
            try {
                const res = await fetch(`/api-web/resellers/lookup?q=${encodeURIComponent(resellerQuery)}`, {
                    signal: ctrl.signal,
                    headers: { Accept: 'application/json' },
                });
                if (res.ok) setResellerResults(await res.json());
            } catch {
                // ignore
            }
        }, 180);
        return () => {
            clearTimeout(t);
            ctrl.abort();
        };
    }, [resellerOpen, resellerQuery]);

    const selectReseller = (r: ResellerLookup) => {
        const idVal = r.code || r.external_id || '';
        form.setData((prev) => ({
            ...prev,
            id_pelanggan_lama: idVal,
            nama_pelanggan_lama: r.name,
            alamat_pelanggan_lama: r.address || '',
            pic_lama: r.owner_name || '',
            handphone_lama: r.phone || '',
            npwp_lama: r.npwp || '',

            id_pelanggan_baru: idVal,
            nama_pelanggan_baru: r.name,
            alamat_pelanggan_baru: r.address || '',
            pic_baru: r.owner_name || '',
            handphone_baru: r.phone || '',
            npwp_baru: r.npwp || '',
        }));
        setResellerOpen(false);
    };

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/perubahan-data-pelanggan',
            {
                search,
                status: filters.status,
                nama_pelanggan_lama: filters.nama_pelanggan_lama,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const resetFilters = () => {
        setSearch('');
        router.get('/perubahan-data-pelanggan', { per_page: filters.per_page }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: FpdpRow) => {
        setEditing(row);
        form.setData({
            id_pelanggan_lama: row.id_pelanggan_lama || '',
            nama_pelanggan_lama: row.nama_pelanggan_lama || '',
            npwp_lama: row.npwp_lama || '',
            alamat_pelanggan_lama: row.alamat_pelanggan_lama || '',
            alamat_instalasi_lama: row.alamat_instalasi_lama || '',
            pic_lama: row.pic_lama || '',
            jabatan_lama: row.jabatan_lama || '',
            telp_kantor_lama: row.telp_kantor_lama || '',
            ext_lama: row.ext_lama || '',
            handphone_lama: row.handphone_lama || '',
            email_lama: row.email_lama || '',
            media_lama: row.media_lama || 'FO',
            layanan_lama: normalizeRepeater(row.layanan_lama),
            kecepatan_lama: normalizeNumericRepeater(row.kecepatan_lama),
            biaya_instalasi_lama: normalizeNumericRepeater(row.biaya_instalasi_lama),
            biaya_bulanan_lama: normalizeNumericRepeater(row.biaya_bulanan_lama),

            id_pelanggan_baru: row.id_pelanggan_baru || '',
            nama_pelanggan_baru: row.nama_pelanggan_baru || '',
            npwp_baru: row.npwp_baru || '',
            alamat_pelanggan_baru: row.alamat_pelanggan_baru || '',
            alamat_instalasi_baru: row.alamat_instalasi_baru || '',
            pic_baru: row.pic_baru || '',
            jabatan_baru: row.jabatan_baru || '',
            telp_kantor_baru: row.telp_kantor_baru || '',
            ext_baru: row.ext_baru || '',
            handphone_baru: row.handphone_baru || '',
            email_baru: row.email_baru || '',
            media_baru: row.media_baru || 'FO',
            layanan_baru: normalizeRepeater(row.layanan_baru),
            kecepatan_baru: normalizeNumericRepeater(row.kecepatan_baru),
            biaya_instalasi_baru: normalizeNumericRepeater(row.biaya_instalasi_baru),
            biaya_bulanan_baru: normalizeNumericRepeater(row.biaya_bulanan_baru),

            catatan_lain: row.catatan_lain || '',
            tanggal_efektif: row.tanggal_efektif ? row.tanggal_efektif.slice(0, 10) : '',
            status: row.status || 'pending',
            existing_attachments: Array.isArray(row.attachments) ? row.attachments : [],
            attachment_files: [],
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        const url = editing ? `/perubahan-data-pelanggan/${editing.id}` : '/perubahan-data-pelanggan';
        form.transform((data) => ({
            ...data,
            layanan_lama: JSON.stringify(data.layanan_lama),
            kecepatan_lama: JSON.stringify(data.kecepatan_lama),
            biaya_instalasi_lama: JSON.stringify(data.biaya_instalasi_lama),
            biaya_bulanan_lama: JSON.stringify(data.biaya_bulanan_lama),
            layanan_baru: JSON.stringify(data.layanan_baru),
            kecepatan_baru: JSON.stringify(data.kecepatan_baru),
            biaya_instalasi_baru: JSON.stringify(data.biaya_instalasi_baru),
            biaya_bulanan_baru: JSON.stringify(data.biaya_bulanan_baru),
        }));
        form.post(url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => setModalOpen(false),
        });
    };

    const handleDelete = async (row: FpdpRow) => {
        if (!(await confirmAction(`Hapus FPDP "${row.nama_pelanggan_lama}"?`))) return;
        router.delete(`/perubahan-data-pelanggan/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} data FPDP yang dipilih?`))) return;
        router.post(
            '/perubahan-data-pelanggan/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const renderRepeater = (
        label: string,
        key:
            | 'layanan_lama'
            | 'kecepatan_lama'
            | 'biaya_instalasi_lama'
            | 'biaya_bulanan_lama'
            | 'layanan_baru'
            | 'kecepatan_baru'
            | 'biaya_instalasi_baru'
            | 'biaya_bulanan_baru',
        placeholder: string,
        prefix?: string
    ) => {
        const isNumeric = prefix === 'Mbps' || prefix === 'Rp';
        const list = form.data[key];
        return (
            <div className="space-y-1.5">
                <div className="flex items-center justify-between">
                    <label className="text-xs font-medium text-[#374151]">{label}</label>
                    <button
                        type="button"
                        onClick={() => form.setData(key, [...list, { item: '' }])}
                        className="text-[11px] font-semibold text-[#2142e7] hover:underline"
                    >
                        + Tambah
                    </button>
                </div>
                <div className="space-y-1.5">
                    {list.map((entry, idx) => (
                        <div key={idx} className="flex items-center gap-1.5">
                            <div className="relative flex-1">
                                {prefix && (
                                    <span className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[11px] font-medium text-[#70747d]">
                                        {prefix}
                                    </span>
                                )}
                                <input
                                    type="text"
                                    inputMode={isNumeric ? 'numeric' : undefined}
                                    value={isNumeric ? formatRibuan(entry.item) : entry.item}
                                    onChange={(e) => {
                                        const copy = [...list];
                                        copy[idx] = {
                                            item: isNumeric ? formatRibuan(e.target.value) : e.target.value,
                                        };
                                        form.setData(key, copy);
                                    }}
                                    placeholder={placeholder}
                                    className={`h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pr-3 text-xs text-[#111827] outline-none focus:border-[#2142e7] ${
                                        prefix === 'Mbps' ? 'pl-12' : prefix ? 'pl-10' : 'pl-3'
                                    }`}
                                />
                            </div>
                            {list.length > 1 && (
                                <button
                                    type="button"
                                    onClick={() => form.setData(key, list.filter((_, i) => i !== idx))}
                                    className="h-9 w-9 rounded-[10px] border border-[#e5e7eb] bg-white text-rose-600 hover:bg-rose-50 flex items-center justify-center shrink-0"
                                >
                                    <Trash2 className="h-3.5 w-3.5" />
                                </button>
                            )}
                        </div>
                    ))}
                </div>
            </div>
        );
    };

    const hasActiveFilters = Boolean(filters.search || filters.status || filters.nama_pelanggan_lama);
    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));
    const inputCls =
        'h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]';

    return (
        <AppLayout title="Perubahan Data Pelanggan">
            <Head title="Form Perubahan Data Pelanggan (FPDP)" />

            <div className="space-y-4">
                <div className="arcade-card">
                    {/* Card Header */}
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">
                                Form Perubahan Data Pelanggan (FPDP)
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Daftar seluruh perubahan layanan/kapasitas/biaya pelanggan GMDP beserta cetak PDF FPDP.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            {selectedIds.length > 0 && (
                                <button
                                    type="button"
                                    onClick={handleBulkDelete}
                                    className="h-9 px-3.5 rounded-[10px] bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold inline-flex items-center gap-1.5 hover:bg-rose-100"
                                >
                                    <Trash2 className="h-3.5 w-3.5" />
                                    Hapus ({selectedIds.length})
                                </button>
                            )}
                            <button
                                type="button"
                                onClick={openCreate}
                                className="arcade-btn-primary h-9 px-3.5 inline-flex items-center gap-1.5 text-xs"
                            >
                                <Plus className="h-4 w-4" />
                                Tambah Perubahan Data
                            </button>
                        </div>
                    </div>

                    {/* Search & Filter Toolbar */}
                    <div className="px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-2.5">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyFilters({ search });
                            }}
                            className="flex items-center gap-2 w-full sm:flex-1 sm:min-w-[220px] sm:max-w-sm"
                        >
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-[#70747d]" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Cari nama pelanggan, ID, nomor form..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                Cari
                            </button>
                        </form>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="w-[165px]">
                                <Select
                                    size="sm"
                                    value={filters.nama_pelanggan_lama}
                                    onChange={(v) => applyFilters({ nama_pelanggan_lama: v })}
                                    options={[
                                        { value: '', label: 'Semua Pelanggan' },
                                        ...filterOptions.customers.map((c) => ({ value: c, label: c })),
                                    ]}
                                />
                            </div>
                            <div className="w-[130px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    searchable={false}
                                    value={filters.status}
                                    onChange={(v) => applyFilters({ status: v })}
                                    options={[
                                        { value: '', label: 'Semua Status' },
                                        { value: 'pending', label: 'Pending' },
                                        { value: 'progress', label: 'Progress' },
                                        { value: 'selesai', label: 'Selesai' },
                                        { value: 'batal', label: 'Batal' },
                                    ]}
                                />
                            </div>
                            {hasActiveFilters && (
                                <button
                                    type="button"
                                    onClick={resetFilters}
                                    className="arcade-btn-ghost h-9 px-3 rounded-[10px] text-xs text-rose-600 inline-flex items-center gap-1"
                                >
                                    <X className="h-3.5 w-3.5" />
                                    Reset
                                </button>
                            )}
                        </div>
                    </div>

                    {/* Table */}
                    <div className="overflow-x-auto">
                        <table className="w-full text-xs">
                            <thead className="bg-[#f9fafb] border-b border-[#e5e7eb] text-[#4b5563]">
                                <tr>
                                    <th className="w-10 px-4 py-3 text-center">
                                        <input
                                            type="checkbox"
                                            checked={allChecked}
                                            onChange={() =>
                                                setSelectedIds(allChecked ? [] : records.data.map((r) => r.id))
                                            }
                                            className="rounded border-[#d9dadc] text-[#2142e7]"
                                        />
                                    </th>
                                    <th className="px-3 py-3 text-center font-semibold">Nama Pelanggan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Kecepatan Lama</th>
                                    <th className="px-3 py-3 text-center font-semibold">Kecepatan Baru</th>
                                    <th className="px-3 py-3 text-center font-semibold">Bulanan Lama</th>
                                    <th className="px-3 py-3 text-center font-semibold">Bulanan Baru</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tgl Efektif</th>
                                    <th className="px-3 py-3 text-center font-semibold">Surat TTD</th>
                                    <th className="px-3 py-3 text-center font-semibold">Status</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={10} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada data perubahan pelanggan.
                                        </td>
                                    </tr>
                                ) : (
                                    records.data.map((row) => {
                                        const signed = Array.isArray(row.attachments) && row.attachments.length > 0;
                                        return (
                                            <tr key={row.id} className="hover:bg-[#f9fafb] transition-colors">
                                                <td className="px-4 py-3 text-center">
                                                    <input
                                                        type="checkbox"
                                                        checked={selectedIds.includes(row.id)}
                                                        onChange={() =>
                                                            setSelectedIds((prev) =>
                                                                prev.includes(row.id)
                                                                    ? prev.filter((id) => id !== row.id)
                                                                    : [...prev, row.id]
                                                            )
                                                        }
                                                        className="rounded border-[#d9dadc] text-[#2142e7]"
                                                    />
                                                </td>
                                                <td className="px-3 py-3 text-center font-medium text-[#111827]">
                                                    {row.nama_pelanggan_lama || '-'}
                                                </td>
                                                <td className="px-3 py-3 text-center font-mono text-[11px] text-[#4b5563]">
                                                    {formatKecepatan(row.kecepatan_lama)}
                                                </td>
                                                <td className="px-3 py-3 text-center font-mono text-[11px] font-semibold text-[#111827]">
                                                    {formatKecepatan(row.kecepatan_baru)}
                                                </td>
                                                <td className="px-3 py-3 text-center font-mono text-[11px] text-[#4b5563]">
                                                    {formatBiaya(row.biaya_bulanan_lama)}
                                                </td>
                                                <td className="px-3 py-3 text-center font-mono text-[11px] font-semibold text-[#111827]">
                                                    {formatBiaya(row.biaya_bulanan_baru)}
                                                </td>
                                                <td className="px-3 py-3 text-center text-[#4b5563] whitespace-nowrap">
                                                    {formatDate(row.tanggal_efektif)}
                                                </td>
                                                <td className="px-3 py-3 text-center">
                                                    <span
                                                        className={`inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                                            signed
                                                                ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                                : 'bg-rose-50 text-rose-700 border border-rose-200'
                                                        }`}
                                                    >
                                                        {signed ? 'Sudah TTD' : 'Belum TTD'}
                                                    </span>
                                                </td>
                                                <td className="px-3 py-3 text-center">
                                                    <span
                                                        className={`inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold capitalize ${statusBadgeClass(row.status)}`}
                                                    >
                                                        {row.status}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 text-center">
                                                    <div className="inline-flex items-center justify-center gap-1">
                                                        <button
                                                            type="button"
                                                            onClick={() => setViewing(row)}
                                                            title="Lihat Detail"
                                                            className="rounded-lg p-1.5 text-[#4b5563] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                        >
                                                            <Eye className="h-3.5 w-3.5" />
                                                        </button>
                                                        <a
                                                            href={`/print-fpdp/${row.id}`}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                            title="Cetak PDF FPDP"
                                                            className="rounded-lg px-2 py-1 text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 inline-flex items-center gap-1"
                                                        >
                                                            <FileText className="h-3 w-3" />
                                                            PDF
                                                        </a>
                                                        <button
                                                            type="button"
                                                            onClick={() => openEdit(row)}
                                                            title="Edit"
                                                            className="rounded-lg p-1.5 text-[#4b5563] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                        >
                                                            <Pencil className="h-3.5 w-3.5" />
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => handleDelete(row)}
                                                            title="Hapus"
                                                            className="rounded-lg p-1.5 text-rose-600 hover:bg-rose-50"
                                                        >
                                                            <Trash2 className="h-3.5 w-3.5" />
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>

                    <Pagination
                        data={records}
                        perPage={filters.per_page}
                        onPerPageChange={(n) => applyFilters({ per_page: n })}
                    />
                </div>
            </div>

            {/* Create / Edit Modal */}
            <Modal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editing ? 'Edit Perubahan Data Pelanggan' : 'Tambah Perubahan Data Pelanggan (FPDP)'}
                subtitle="Pilih pelanggan untuk mengisi otomatis data lama & baru"
                maxWidth="2xl"
                footer={
                    <div className="flex items-center justify-end gap-2">
                        <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost h-9 px-4 text-xs">
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="fpdp-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan FPDP'}
                        </button>
                    </div>
                }
            >
                <form id="fpdp-form" onSubmit={submitForm} className="space-y-4">
                    {/* Data Sebelum Perubahan */}
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3.5">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <User className="h-4 w-4 text-[#2142e7]" />
                            <span>Data Sebelum Perubahan</span>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div ref={resellerRef} className="relative sm:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Pelanggan (Auto-fill) *</label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.nama_pelanggan_lama}
                                    onFocus={() => {
                                        setResellerQuery(form.data.nama_pelanggan_lama);
                                        setResellerOpen(true);
                                    }}
                                    onChange={(e) => {
                                        form.setData('nama_pelanggan_lama', e.target.value);
                                        setResellerQuery(e.target.value);
                                        setResellerOpen(true);
                                    }}
                                    placeholder="Ketik & pilih nama reseller..."
                                    className={inputCls}
                                />
                                {resellerOpen && resellerResults.length > 0 && (
                                    <div className="absolute left-0 right-0 z-50 mt-1 max-h-52 overflow-y-auto rounded-[12px] border border-[#e5e7eb] bg-white shadow-lg py-1">
                                        {resellerResults.map((r, i) => (
                                            <button
                                                key={`${r.code}-${i}`}
                                                type="button"
                                                onClick={() => selectReseller(r)}
                                                className="w-full px-3 py-2 text-left text-xs hover:bg-[#f3f4f6] flex items-center justify-between gap-2"
                                            >
                                                <span className="font-medium text-[#111827] truncate">{r.name}</span>
                                                <span className="font-mono text-[10px] text-[#70747d] shrink-0">{r.code}</span>
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">ID Pelanggan</label>
                                <input type="text" value={form.data.id_pelanggan_lama} onChange={(e) => form.setData('id_pelanggan_lama', e.target.value)} className={inputCls} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">PIC Terkait</label>
                                <input type="text" value={form.data.pic_lama} onChange={(e) => form.setData('pic_lama', e.target.value)} className={inputCls} />
                            </div>
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Alamat Pelanggan</label>
                                <input type="text" value={form.data.alamat_pelanggan_lama} onChange={(e) => form.setData('alamat_pelanggan_lama', e.target.value)} className={inputCls} />
                            </div>
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Alamat Instalasi</label>
                                <input type="text" value={form.data.alamat_instalasi_lama} onChange={(e) => form.setData('alamat_instalasi_lama', e.target.value)} className={inputCls} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Jabatan *</label>
                                <input type="text" required value={form.data.jabatan_lama} onChange={(e) => form.setData('jabatan_lama', e.target.value)} placeholder="Contoh: Pemilik" className={inputCls} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Handphone</label>
                                <input type="text" value={form.data.handphone_lama} onChange={(e) => form.setData('handphone_lama', e.target.value)} className={inputCls} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">NPWP</label>
                                <input type="text" value={form.data.npwp_lama} onChange={(e) => form.setData('npwp_lama', e.target.value)} className={inputCls} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Media *</label>
                                <input type="text" required value={form.data.media_lama} onChange={(e) => form.setData('media_lama', e.target.value)} placeholder="FO" className={inputCls} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Telp Kantor</label>
                                <input type="text" value={form.data.telp_kantor_lama} onChange={(e) => form.setData('telp_kantor_lama', e.target.value)} className={inputCls} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Ext</label>
                                <input type="text" value={form.data.ext_lama} onChange={(e) => form.setData('ext_lama', e.target.value)} className={inputCls} />
                            </div>
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Email</label>
                                <input type="text" value={form.data.email_lama} onChange={(e) => form.setData('email_lama', e.target.value)} className={inputCls} />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-[#e5e7eb]">
                            {renderRepeater('Jenis Layanan Lama', 'layanan_lama', 'Contoh: MIX')}
                            {renderRepeater('Kecepatan Lama', 'kecepatan_lama', 'Contoh: 2.500', 'Mbps')}
                            {renderRepeater('Biaya Instalasi Lama', 'biaya_instalasi_lama', 'Contoh: 500.000', 'Rp')}
                            {renderRepeater('Biaya Bulanan Lama', 'biaya_bulanan_lama', 'Contoh: 300.000', 'Rp')}
                        </div>
                    </div>

                    {/* Data Setelah Perubahan */}
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3.5">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <FileSpreadsheet className="h-4 w-4 text-[#2142e7]" />
                            <span>Data Setelah Perubahan</span>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">ID Pelanggan Baru</label>
                                <input type="text" value={form.data.id_pelanggan_baru} onChange={(e) => form.setData('id_pelanggan_baru', e.target.value)} className={inputCls} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Pelanggan Baru</label>
                                <input type="text" value={form.data.nama_pelanggan_baru} onChange={(e) => form.setData('nama_pelanggan_baru', e.target.value)} className={inputCls} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Jabatan Baru *</label>
                                <input type="text" required value={form.data.jabatan_baru} onChange={(e) => form.setData('jabatan_baru', e.target.value)} placeholder="Contoh: Pemilik / Direktur" className={inputCls} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Media Baru *</label>
                                <input type="text" required value={form.data.media_baru} onChange={(e) => form.setData('media_baru', e.target.value)} placeholder="FO" className={inputCls} />
                            </div>
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Alamat Instalasi Baru</label>
                                <input type="text" value={form.data.alamat_instalasi_baru} onChange={(e) => form.setData('alamat_instalasi_baru', e.target.value)} placeholder="Jika berbeda" className={inputCls} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">NPWP Baru</label>
                                <input type="text" value={form.data.npwp_baru} onChange={(e) => form.setData('npwp_baru', e.target.value)} className={inputCls} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Email Baru</label>
                                <input type="text" value={form.data.email_baru} onChange={(e) => form.setData('email_baru', e.target.value)} className={inputCls} />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-[#e5e7eb]">
                            {renderRepeater('Jenis Layanan Baru', 'layanan_baru', 'Contoh: MIX')}
                            {renderRepeater('Kecepatan Baru', 'kecepatan_baru', 'Contoh: 2.500', 'Mbps')}
                            {renderRepeater('Biaya Instalasi Baru', 'biaya_instalasi_baru', 'Contoh: 500.000', 'Rp')}
                            {renderRepeater('Biaya Bulanan Baru', 'biaya_bulanan_baru', 'Contoh: 500.000', 'Rp')}
                        </div>
                    </div>

                    {/* Lampiran & Status */}
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3.5">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <Upload className="h-4 w-4 text-[#2142e7]" />
                            <span>Lampiran &amp; Status</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal Efektif *</label>
                                <DatePicker size="sm" required value={form.data.tanggal_efektif} onChange={(v) => form.setData('tanggal_efektif', v)} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Status *</label>
                                <Select
                                    size="sm"
                                    searchable={false}
                                    value={form.data.status}
                                    onChange={(v) => form.setData('status', v)}
                                    options={[
                                        { value: 'pending', label: 'Pending' },
                                        { value: 'progress', label: 'Sedang Diproses' },
                                        { value: 'selesai', label: 'Selesai / Aktif' },
                                        { value: 'batal', label: 'Dibatalkan' },
                                    ]}
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Catatan</label>
                                <input type="text" value={form.data.catatan_lain} onChange={(e) => form.setData('catatan_lain', e.target.value)} placeholder="Catatan tambahan" className={inputCls} />
                            </div>
                            <div className="sm:col-span-3">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Upload Lampiran / Surat TTD</label>
                                <input
                                    type="file"
                                    multiple
                                    onChange={(e) => form.setData('attachment_files', Array.from(e.target.files ?? []))}
                                    className="w-full"
                                />
                            </div>
                        </div>
                    </div>
                </form>
            </Modal>

            {/* View Detail Modal */}
            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={viewing?.nama_pelanggan_lama ?? 'Detail FPDP'}
                subtitle={viewing ? `Efektif: ${formatDate(viewing.tanggal_efektif)}` : ''}
                headerBadge={
                    viewing ? (
                        <span className={`inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold capitalize ${statusBadgeClass(viewing.status)}`}>
                            {viewing.status}
                        </span>
                    ) : undefined
                }
                maxWidth="xl"
                footer={
                    viewing && (
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <a
                                href={`/print-fpdp/${viewing.id}`}
                                target="_blank"
                                rel="noreferrer"
                                className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5 text-emerald-700"
                            >
                                <FileText className="h-3.5 w-3.5" />
                                Cetak PDF FPDP
                            </a>
                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={() => {
                                        const t = viewing;
                                        setViewing(null);
                                        openEdit(t);
                                    }}
                                    className="arcade-btn-primary h-9 px-4 text-xs"
                                >
                                    Edit
                                </button>
                                <button type="button" onClick={() => setViewing(null)} className="arcade-btn-ghost h-9 px-4 text-xs">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    )
                }
            >
                {viewing && (
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                        <dl className="divide-y divide-[#e5e7eb] text-xs">
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Kecepatan</dt>
                                <dd className="col-span-2 font-mono text-[#111827]">
                                    {formatKecepatan(viewing.kecepatan_lama)} → <strong>{formatKecepatan(viewing.kecepatan_baru)}</strong>
                                </dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Biaya Bulanan</dt>
                                <dd className="col-span-2 font-mono text-[#111827]">
                                    {formatBiaya(viewing.biaya_bulanan_lama)} → <strong>{formatBiaya(viewing.biaya_bulanan_baru)}</strong>
                                </dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Biaya Instalasi</dt>
                                <dd className="col-span-2 font-mono text-[#111827]">
                                    {formatBiaya(viewing.biaya_instalasi_lama)} → <strong>{formatBiaya(viewing.biaya_instalasi_baru)}</strong>
                                </dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">PIC / Jabatan</dt>
                                <dd className="col-span-2 text-[#111827]">
                                    {viewing.pic_lama || '-'} ({viewing.jabatan_lama})
                                </dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Catatan</dt>
                                <dd className="col-span-2 text-[#4b5563]">{viewing.catatan_lain || '-'}</dd>
                            </div>
                        </dl>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
