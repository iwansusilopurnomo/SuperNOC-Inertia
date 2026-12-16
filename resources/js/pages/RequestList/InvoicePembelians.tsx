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
    User,
    X,
} from '@/components/icons';
import { useEffect, useMemo, useRef, useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface InvoiceItem {
    item_pembelian: string;
    unit_pembelian: string;
    jumlah_pembelian: string;
    satuan_pembelian: string;
}

interface InvoiceRow {
    id: number;
    nama_pelanggan: string;
    alamat_pelanggan: string;
    npwp_pelanggan: string | null;
    items: Array<{
        item_pembelian?: string;
        unit_pembelian?: string;
        jumlah_pembelian?: number;
        satuan_pembelian?: number;
        harga_pembelian?: number;
    }> | null;
    total_pembelian: number;
    ppn_pembelian: number;
    harga_pembelian: number;
    tanggal_pembelian: string;
    tempo_pembelian: string;
    keterangan_pembelian: string | null;
    pakai_ppn: string;
    status_pembayaran: 'UNPAID' | 'PAID';
}

interface Props {
    records: Paginated<InvoiceRow>;
    filters: {
        search: string;
        status_pembayaran: string;
        per_page: number;
    };
}

const formatRp = (val?: number | string | null) => {
    const n = Number(String(val ?? 0).replace(/\D/g, '')) || 0;
    return 'Rp ' + n.toLocaleString('id-ID');
};

const formatDate = (val?: string | null) => {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
};

const emptyForm = () => ({
    nama_pelanggan: '',
    alamat_pelanggan: '',
    npwp_pelanggan: '',
    keterangan_pembelian: '',
    tanggal_pembelian: new Date().toISOString().slice(0, 10),
    tempo_pembelian: new Date().toISOString().slice(0, 10),
    status_pembayaran: 'UNPAID' as 'UNPAID' | 'PAID',
    pakai_ppn: '0' as '0' | '1',
    items: [{ item_pembelian: '', unit_pembelian: 'Unit', jumlah_pembelian: '1', satuan_pembelian: '' }] as InvoiceItem[],
});

export default function InvoicePembelians({ records, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<InvoiceRow | null>(null);
    const [viewing, setViewing] = useState<InvoiceRow | null>(null);

    const [resellerOpen, setResellerOpen] = useState(false);
    const [resellerResults, setResellerResults] = useState<
        Array<{ name: string; full_name?: string; address?: string; npwp?: string }>
    >([]);
    const resellerRef = useRef<HTMLDivElement>(null);

    const form = useForm(emptyForm());

    useEffect(() => {
        if (!resellerOpen) return;
        const onClick = (e: MouseEvent) => {
            if (resellerRef.current && !resellerRef.current.contains(e.target as Node)) setResellerOpen(false);
        };
        document.addEventListener('mousedown', onClick);
        return () => document.removeEventListener('mousedown', onClick);
    }, [resellerOpen]);

    useEffect(() => {
        if (!resellerOpen) return;
        const ctrl = new AbortController();
        const t = setTimeout(async () => {
            try {
                const res = await fetch(
                    `/api-web/resellers/lookup?q=${encodeURIComponent(form.data.nama_pelanggan)}`,
                    { signal: ctrl.signal, headers: { Accept: 'application/json' } }
                );
                if (res.ok) setResellerResults(await res.json());
            } catch {
                // ignore
            }
        }, 180);
        return () => {
            clearTimeout(t);
            ctrl.abort();
        };
    }, [resellerOpen, form.data.nama_pelanggan]);

    const totals = useMemo(() => {
        let subtotal = 0;
        for (const item of form.data.items) {
            const qty = parseFloat(item.jumlah_pembelian) || 0;
            const price = parseInt(String(item.satuan_pembelian).replace(/\D/g, ''), 10) || 0;
            subtotal += Math.round(qty * price);
        }
        const ppn = form.data.pakai_ppn === '1' ? Math.round(subtotal * 0.11) : 0;
        return { subtotal, ppn, grandTotal: subtotal + ppn };
    }, [form.data.items, form.data.pakai_ppn]);

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/invoice-pembelian',
            { search, status_pembayaran: filters.status_pembayaran, per_page: filters.per_page, ...overrides },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: InvoiceRow) => {
        setEditing(row);
        const mappedItems: InvoiceItem[] =
            Array.isArray(row.items) && row.items.length > 0
                ? row.items.map((it) => ({
                      item_pembelian: it.item_pembelian || '',
                      unit_pembelian: it.unit_pembelian || '',
                      jumlah_pembelian: String(it.jumlah_pembelian ?? 1),
                      satuan_pembelian: it.satuan_pembelian ? Number(it.satuan_pembelian).toLocaleString('id-ID') : '',
                  }))
                : [{ item_pembelian: '', unit_pembelian: 'Unit', jumlah_pembelian: '1', satuan_pembelian: '' }];

        form.setData({
            nama_pelanggan: row.nama_pelanggan || '',
            alamat_pelanggan: row.alamat_pelanggan || '',
            npwp_pelanggan: row.npwp_pelanggan || '',
            keterangan_pembelian: row.keterangan_pembelian || '',
            tanggal_pembelian: row.tanggal_pembelian ? row.tanggal_pembelian.slice(0, 10) : '',
            tempo_pembelian: row.tempo_pembelian ? row.tempo_pembelian.slice(0, 10) : '',
            status_pembayaran: row.status_pembayaran || 'UNPAID',
            pakai_ppn: (row.pakai_ppn === '1' ? '1' : '0') as '0' | '1',
            items: mappedItems,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/invoice-pembelian/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/invoice-pembelian', {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const handleDelete = async (row: InvoiceRow) => {
        if (!(await confirmAction(`Hapus Invoice "${row.nama_pelanggan}"?`))) return;
        router.delete(`/invoice-pembelian/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} invoice yang dipilih?`))) return;
        router.post(
            '/invoice-pembelian/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="Invoice Penjualan">
            <Head title="Invoice Penjualan" />

            <div className="space-y-4">
                <div className="arcade-card">
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">Invoice Penjualan</h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Daftar invoice penjualan GMDP lengkap dengan kalkulasi PPN 11%, status pembayaran, dan cetak PDF.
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
                                Buat Invoice
                            </button>
                        </div>
                    </div>

                    <div className="px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-2.5">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyFilters({ search });
                            }}
                            className="flex items-center gap-2 flex-1 min-w-[220px] max-w-sm"
                        >
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-[#70747d]" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Cari pelanggan, alamat, NPWP..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                Cari
                            </button>
                        </form>

                        <div className="flex items-center gap-2">
                            <div className="w-[145px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    searchable={false}
                                    value={filters.status_pembayaran}
                                    onChange={(v) => applyFilters({ status_pembayaran: v })}
                                    options={[
                                        { value: '', label: 'Semua Status' },
                                        { value: 'PAID', label: 'Sudah Lunas' },
                                        { value: 'UNPAID', label: 'Belum Lunas' },
                                    ]}
                                />
                            </div>
                            {(filters.search || filters.status_pembayaran) && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        router.get('/invoice-pembelian', { per_page: filters.per_page }, { preserveState: true, replace: true });
                                    }}
                                    className="arcade-btn-ghost h-9 px-3 rounded-[10px] text-xs text-rose-600 inline-flex items-center gap-1"
                                >
                                    <X className="h-3.5 w-3.5" />
                                    Reset
                                </button>
                            )}
                        </div>
                    </div>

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
                                    <th className="px-3 py-3 text-center font-semibold">Sebelum PPN</th>
                                    <th className="px-3 py-3 text-center font-semibold">PPN (11%)</th>
                                    <th className="px-3 py-3 text-center font-semibold">Total Tagihan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Status</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tanggal Invoice</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={8} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada data invoice.
                                        </td>
                                    </tr>
                                ) : (
                                    records.data.map((row) => (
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
                                                {row.nama_pelanggan}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[#4b5563]">
                                                {formatRp(row.total_pembelian)}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[#4b5563]">
                                                {formatRp(row.ppn_pembelian)}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono font-bold text-[#111827]">
                                                {formatRp(row.harga_pembelian)}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <span
                                                    className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${
                                                        row.status_pembayaran === 'PAID'
                                                            ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                            : 'bg-rose-50 text-rose-700 border border-rose-200'
                                                    }`}
                                                >
                                                    <span
                                                        className={`h-1.5 w-1.5 rounded-full ${
                                                            row.status_pembayaran === 'PAID' ? 'bg-emerald-500' : 'bg-rose-500'
                                                        }`}
                                                    />
                                                    {row.status_pembayaran === 'PAID' ? 'Sudah Lunas' : 'Belum Lunas'}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] whitespace-nowrap">
                                                {formatDate(row.tanggal_pembelian)}
                                            </td>
                                            <td className="px-4 py-3 text-center">
                                                <div className="inline-flex items-center justify-center gap-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => setViewing(row)}
                                                        title="Detail"
                                                        className="rounded-lg p-1.5 text-[#4b5563] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                    >
                                                        <Eye className="h-3.5 w-3.5" />
                                                    </button>
                                                    <a
                                                        href={`/print-invoice-pembelian/${row.id}`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        title="Cetak PDF"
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
                                    ))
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
                title={editing ? 'Edit Invoice Penjualan' : 'Buat Invoice Penjualan'}
                subtitle="Kalkulasi otomatis subtotal, PPN 11%, dan total tagihan"
                maxWidth="2xl"
                footer={
                    <div className="flex items-center justify-end gap-2">
                        <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost h-9 px-4 text-xs">
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="invoice-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Buat Invoice'}
                        </button>
                    </div>
                }
            >
                <form id="invoice-form" onSubmit={submitForm} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3.5">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <User className="h-4 w-4 text-[#2142e7]" />
                            <span>Informasi Pelanggan</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div ref={resellerRef} className="relative">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Pelanggan *</label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.nama_pelanggan}
                                    onFocus={() => setResellerOpen(true)}
                                    onChange={(e) => {
                                        form.setData('nama_pelanggan', e.target.value);
                                        setResellerOpen(true);
                                    }}
                                    placeholder="Ketik / pilih reseller..."
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                                {resellerOpen && resellerResults.length > 0 && (
                                    <div className="absolute left-0 right-0 z-50 mt-1 max-h-48 overflow-y-auto rounded-[12px] border border-[#e5e7eb] bg-white shadow-lg py-1">
                                        {resellerResults.map((r, i) => (
                                            <button
                                                key={i}
                                                type="button"
                                                onClick={() => {
                                                    form.setData((prev) => ({
                                                        ...prev,
                                                        nama_pelanggan: r.full_name || r.name,
                                                        alamat_pelanggan: r.address || prev.alamat_pelanggan,
                                                        npwp_pelanggan: r.npwp || prev.npwp_pelanggan,
                                                    }));
                                                    setResellerOpen(false);
                                                }}
                                                className="w-full px-3 py-2 text-left text-xs hover:bg-[#f3f4f6] text-[#111827] truncate"
                                            >
                                                {r.full_name || r.name}
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Alamat Pelanggan *</label>
                                <input type="text" required value={form.data.alamat_pelanggan} onChange={(e) => form.setData('alamat_pelanggan', e.target.value)} placeholder="Alamat lengkap" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">NPWP Pelanggan</label>
                                <input type="text" value={form.data.npwp_pelanggan} onChange={(e) => form.setData('npwp_pelanggan', e.target.value)} placeholder="Nomor NPWP" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Keterangan Pembelian</label>
                                <input type="text" value={form.data.keterangan_pembelian} onChange={(e) => form.setData('keterangan_pembelian', e.target.value)} placeholder="Opsional" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal Pembelian *</label>
                                <input type="date" required value={form.data.tanggal_pembelian} onChange={(e) => form.setData('tanggal_pembelian', e.target.value)} className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal Jatuh Tempo *</label>
                                <input type="date" required value={form.data.tempo_pembelian} onChange={(e) => form.setData('tempo_pembelian', e.target.value)} className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Status Pembayaran *</label>
                                <div className="grid grid-cols-2 gap-1 rounded-[10px] bg-[#f3f4f6] p-1 max-w-xs">
                                    {([
                                        { value: 'UNPAID', label: 'Belum Lunas' },
                                        { value: 'PAID', label: 'Sudah Lunas' },
                                    ] as const).map((opt) => (
                                        <button
                                            key={opt.value}
                                            type="button"
                                            onClick={() => form.setData('status_pembayaran', opt.value)}
                                            className={`h-8 rounded-[8px] text-xs font-semibold transition-all ${
                                                form.data.status_pembayaran === opt.value
                                                    ? 'bg-white text-[#111827] shadow-xs'
                                                    : 'text-[#4b5563]'
                                            }`}
                                        >
                                            {opt.label}
                                        </button>
                                    ))}
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Items Repeater */}
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center justify-between">
                            <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                                <FileSpreadsheet className="h-4 w-4 text-[#2142e7]" />
                                <span>Daftar Item Pembelian</span>
                            </div>
                            <button
                                type="button"
                                onClick={() =>
                                    form.setData('items', [
                                        ...form.data.items,
                                        { item_pembelian: '', unit_pembelian: 'Unit', jumlah_pembelian: '1', satuan_pembelian: '' },
                                    ])
                                }
                                className="arcade-btn-ghost h-8 px-2.5 text-[11px] inline-flex items-center gap-1"
                            >
                                <Plus className="h-3.5 w-3.5" />
                                Tambah Item
                            </button>
                        </div>

                        <div className="space-y-3">
                            {form.data.items.map((item, idx) => {
                                const qty = parseFloat(item.jumlah_pembelian) || 0;
                                const price = parseInt(String(item.satuan_pembelian).replace(/\D/g, ''), 10) || 0;
                                const lineTotal = Math.round(qty * price);
                                return (
                                    <div key={idx} className="rounded-[12px] border border-[#e5e7eb] bg-white p-3 space-y-2.5">
                                        <div className="flex items-center gap-2">
                                            <input
                                                type="text"
                                                required
                                                value={item.item_pembelian}
                                                onChange={(e) => {
                                                    const copy = [...form.data.items];
                                                    copy[idx] = { ...copy[idx], item_pembelian: e.target.value };
                                                    form.setData('items', copy);
                                                }}
                                                placeholder="Nama item pembelian *"
                                                className="h-9 flex-1 rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                            />
                                            {form.data.items.length > 1 && (
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        form.setData('items', form.data.items.filter((_, i) => i !== idx))
                                                    }
                                                    className="h-9 w-9 rounded-[10px] border border-[#e5e7eb] text-rose-600 hover:bg-rose-50 flex items-center justify-center shrink-0"
                                                >
                                                    <Trash2 className="h-3.5 w-3.5" />
                                                </button>
                                            )}
                                        </div>
                                        <div className="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                            <input
                                                type="text"
                                                value={item.unit_pembelian}
                                                onChange={(e) => {
                                                    const copy = [...form.data.items];
                                                    copy[idx] = { ...copy[idx], unit_pembelian: e.target.value };
                                                    form.setData('items', copy);
                                                }}
                                                placeholder="Unit (Pcs/Meter)"
                                                className="h-9 rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                            />
                                            <input
                                                type="number"
                                                min={0}
                                                step="any"
                                                required
                                                value={item.jumlah_pembelian}
                                                onChange={(e) => {
                                                    const copy = [...form.data.items];
                                                    copy[idx] = { ...copy[idx], jumlah_pembelian: e.target.value };
                                                    form.setData('items', copy);
                                                }}
                                                placeholder="Jumlah"
                                                className="h-9 rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                            />
                                            <input
                                                type="text"
                                                required
                                                value={item.satuan_pembelian}
                                                onChange={(e) => {
                                                    const digits = e.target.value.replace(/\D/g, '');
                                                    const formatted = digits ? Number(digits).toLocaleString('id-ID') : '';
                                                    const copy = [...form.data.items];
                                                    copy[idx] = { ...copy[idx], satuan_pembelian: formatted };
                                                    form.setData('items', copy);
                                                }}
                                                placeholder="Harga Satuan (Rp)"
                                                className="h-9 rounded-[10px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                            />
                                            <input
                                                type="text"
                                                readOnly
                                                value={formatRp(lineTotal)}
                                                className="h-9 rounded-[10px] border border-[#e5e7eb] bg-[#f3f4f6] px-3 font-mono text-xs font-semibold text-[#111827]"
                                            />
                                        </div>
                                    </div>
                                );
                            })}
                        </div>

                        {/* Summary */}
                        <div className="pt-3 border-t border-[#e5e7eb] space-y-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="text-xs font-medium text-[#374151]">Pajak Pertambahan Nilai (PPN)</span>
                                <div className="inline-flex rounded-[10px] bg-[#f3f4f6] p-1">
                                    {([
                                        { value: '0', label: 'Tanpa PPN' },
                                        { value: '1', label: 'Dengan PPN 11%' },
                                    ] as const).map((opt) => (
                                        <button
                                            key={opt.value}
                                            type="button"
                                            onClick={() => form.setData('pakai_ppn', opt.value)}
                                            className={`h-8 px-3 rounded-[8px] text-xs font-semibold transition-all ${
                                                form.data.pakai_ppn === opt.value
                                                    ? 'bg-white text-[#111827] shadow-xs'
                                                    : 'text-[#4b5563]'
                                            }`}
                                        >
                                            {opt.label}
                                        </button>
                                    ))}
                                </div>
                            </div>
                            <div className="grid grid-cols-3 gap-2.5">
                                <div className="rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-center">
                                    <div className="text-[11px] text-[#70747d]">Subtotal</div>
                                    <div className="mt-1 font-mono text-xs font-bold text-[#111827]">{formatRp(totals.subtotal)}</div>
                                </div>
                                <div className="rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-center">
                                    <div className="text-[11px] text-[#70747d]">PPN (11%)</div>
                                    <div className="mt-1 font-mono text-xs font-bold text-[#111827]">{formatRp(totals.ppn)}</div>
                                </div>
                                <div className="rounded-[12px] border border-[#2142e7]/30 bg-[#2142e7]/[0.06] p-3 text-center">
                                    <div className="text-[11px] text-[#2142e7] font-medium">Total Tagihan</div>
                                    <div className="mt-1 font-mono text-xs font-bold text-[#2142e7]">{formatRp(totals.grandTotal)}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </Modal>

            {/* View Detail Modal */}
            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={viewing?.nama_pelanggan ?? 'Detail Invoice'}
                subtitle={viewing ? `Tanggal: ${formatDate(viewing.tanggal_pembelian)} · Tempo: ${formatDate(viewing.tempo_pembelian)}` : ''}
                headerBadge={
                    viewing ? (
                        <span
                            className={`inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold ${
                                viewing.status_pembayaran === 'PAID'
                                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                    : 'bg-rose-50 text-rose-700 border border-rose-200'
                            }`}
                        >
                            {viewing.status_pembayaran === 'PAID' ? 'Sudah Lunas' : 'Belum Lunas'}
                        </span>
                    ) : undefined
                }
                maxWidth="xl"
                footer={
                    viewing && (
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <a
                                href={`/print-invoice-pembelian/${viewing.id}`}
                                target="_blank"
                                rel="noreferrer"
                                className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5 text-emerald-700"
                            >
                                <FileText className="h-3.5 w-3.5" />
                                Cetak Invoice PDF
                            </a>
                            <button type="button" onClick={() => setViewing(null)} className="arcade-btn-ghost h-9 px-4 text-xs">
                                Tutup
                            </button>
                        </div>
                    )
                }
            >
                {viewing && (
                    <div className="space-y-4">
                        <div className="grid grid-cols-3 gap-2.5">
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3 text-center">
                                <div className="text-[11px] text-[#70747d]">Subtotal</div>
                                <div className="mt-1 font-mono text-xs font-bold text-[#111827]">{formatRp(viewing.total_pembelian)}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3 text-center">
                                <div className="text-[11px] text-[#70747d]">PPN 11%</div>
                                <div className="mt-1 font-mono text-xs font-bold text-[#111827]">{formatRp(viewing.ppn_pembelian)}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3 text-center">
                                <div className="text-[11px] text-[#70747d]">Total Tagihan</div>
                                <div className="mt-1 font-mono text-xs font-bold text-[#2142e7]">{formatRp(viewing.harga_pembelian)}</div>
                            </div>
                        </div>

                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                            <table className="w-full text-xs">
                                <thead className="bg-[#f9fafb] border-b border-[#e5e7eb]">
                                    <tr>
                                        <th className="px-3 py-2 text-center font-semibold">Item</th>
                                        <th className="px-3 py-2 text-center font-semibold">Qty</th>
                                        <th className="px-3 py-2 text-center font-semibold">Satuan</th>
                                        <th className="px-3 py-2 text-center font-semibold">Total</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#e5e7eb]">
                                    {(viewing.items ?? []).map((it, idx) => (
                                        <tr key={idx}>
                                            <td className="px-3 py-2 text-center text-[#111827]">{it.item_pembelian}</td>
                                            <td className="px-3 py-2 text-center text-[#4b5563]">
                                                {it.jumlah_pembelian} {it.unit_pembelian}
                                            </td>
                                            <td className="px-3 py-2 text-center font-mono text-[#4b5563]">{formatRp(it.satuan_pembelian)}</td>
                                            <td className="px-3 py-2 text-center font-mono font-semibold text-[#111827]">{formatRp(it.harga_pembelian)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
