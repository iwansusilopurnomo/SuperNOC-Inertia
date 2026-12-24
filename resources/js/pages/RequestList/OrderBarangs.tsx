import { Head, router, useForm, usePage } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    ArrowUpRight,
    CheckCircle2,
    Eye,
    FileSpreadsheet,
    FileText,
    MessageSquare,
    Pencil,
    Plus,
    Search,
    Trash2,
    X,
} from '@/components/icons';
import { useMemo, useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import DatePicker from '@/components/DatePicker';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import SignaturePad from '@/components/SignaturePad';
import type { Paginated, SharedPageProps } from '@/types';

interface OrderItemForm {
    nama_barang: string;
    jumlah: string;
    satuan: string;
    harga_satuan: string;
    keterangan: string;
}

interface ApprovalEntry {
    index?: number;
    nomor?: string;
    role?: string;
    status?: string;
    approved_at?: string | null;
    notes?: string | null;
}

interface OrderBarangRow {
    id: number;
    nomor_surat: string | null;
    tanggal: string;
    nama_pembuat: string;
    departemen: string;
    lokasi: string;
    items: Array<{
        nama_barang?: string;
        jumlah?: number;
        satuan?: string;
        harga_satuan?: number;
        total?: number;
        keterangan?: string;
    }> | null;
    grand_total: number;
    status_approval: string;
    approval_data: ApprovalEntry[] | null;
    catatan: string | null;
    tanda_tangan: string | null;
}

interface Props {
    records: Paginated<OrderBarangRow>;
    nextNomorSurat: string;
    filters: {
        search: string;
        status_approval: string;
        departemen: string;
        per_page: number;
    };
}

const getApproverHelper = (dep: string, lok: string) => {
    if (dep === 'Teknisi') {
        if (lok === 'Kebumen') {
            return 'PIC 1 Kebumen (+62 821-1242-8434) & PIC 2 Kebumen (+62 857-2620-1381) — Wajib disetujui keduanya';
        }
        if (lok === 'Karanganyar/Palur') {
            return 'PIC Teknisi Karanganyar/Palur (+62 819-0603-6230)';
        }
        return 'PIC Teknisi Tangerang (+62 821-1242-8434)';
    }
    if (dep === 'NOC') return 'PIC NOC (+62 838-0634-7718)';
    if (dep === 'Admin') return 'PIC Admin (+62 896-0156-6813)';
    return 'PIC Approval (+62 821-1242-8434)';
};

const formatRp = (val?: number | string | null) => {
    const n = Number(String(val ?? 0).replace(/\D/g, '')) || 0;
    return 'Rp ' + n.toLocaleString('id-ID');
};

const formatDate = (val?: string | null) => {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

export default function OrderBarangs({ records, nextNomorSurat, filters }: Props) {
    const { props } = usePage<SharedPageProps>();
    const currentUserName = props.auth?.user?.name ?? '';

    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<OrderBarangRow | null>(null);
    const [viewing, setViewing] = useState<OrderBarangRow | null>(null);

    const emptyForm = () => ({
        nomor_surat: nextNomorSurat,
        tanggal: new Date().toISOString().slice(0, 10),
        nama_pembuat: currentUserName,
        departemen: 'Teknisi',
        lokasi: 'Tangerang',
        catatan: '',
        tanda_tangan: '',
        items: [{ nama_barang: '', jumlah: '1', satuan: 'pcs', harga_satuan: '', keterangan: '' }] as OrderItemForm[],
    });

    const form = useForm(emptyForm());

    const grandTotal = useMemo(() => {
        return form.data.items.reduce((acc, it) => {
            const q = parseFloat(it.jumlah) || 0;
            const p = parseInt(String(it.harga_satuan).replace(/\D/g, ''), 10) || 0;
            return acc + Math.round(q * p);
        }, 0);
    }, [form.data.items]);

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/order-barang',
            {
                search,
                status_approval: filters.status_approval,
                departemen: filters.departemen,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: OrderBarangRow) => {
        setEditing(row);
        const mapped: OrderItemForm[] =
            Array.isArray(row.items) && row.items.length > 0
                ? row.items.map((it) => ({
                      nama_barang: it.nama_barang || '',
                      jumlah: String(it.jumlah ?? 1),
                      satuan: it.satuan || 'pcs',
                      harga_satuan: it.harga_satuan ? Number(it.harga_satuan).toLocaleString('id-ID') : '',
                      keterangan: it.keterangan || '',
                  }))
                : [{ nama_barang: '', jumlah: '1', satuan: 'pcs', harga_satuan: '', keterangan: '' }];

        form.setData({
            nomor_surat: row.nomor_surat || '',
            tanggal: row.tanggal ? row.tanggal.slice(0, 10) : '',
            nama_pembuat: row.nama_pembuat || '',
            departemen: row.departemen || 'Teknisi',
            lokasi: row.lokasi || 'Tangerang',
            catatan: row.catatan || '',
            tanda_tangan: row.tanda_tangan || '',
            items: mapped,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/order-barang/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/order-barang', {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const handleResendWa = async (row: OrderBarangRow) => {
        if (!(await confirmAction('Kirim ulang notifikasi approval WhatsApp ke PIC terkait?'))) return;
        router.post(`/order-barang/${row.id}/send-wa`, {}, { preserveScroll: true });
    };

    const handleApproveManual = async (row: OrderBarangRow) => {
        if (!(await confirmAction('Setujui manual pengajuan ini? Seluruh PIC akan ditandai Approved sehingga PDF resmi aktif.'))) return;
        router.post(`/order-barang/${row.id}/approve-manual`, {}, { preserveScroll: true });
    };

    const handleDelete = async (row: OrderBarangRow) => {
        if (!(await confirmAction(`Hapus Order Barang "${row.nomor_surat || row.nama_pembuat}"?`))) return;
        router.delete(`/order-barang/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} permintaan barang yang dipilih?`))) return;
        router.post(
            '/order-barang/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const approvalBadge = (row: OrderBarangRow) => {
        const list = Array.isArray(row.approval_data) ? row.approval_data : [];
        const total = list.length;
        const done = list.filter((a) => a.status === 'approved').length;

        if (row.status_approval === 'approved') {
            return {
                label: `Disetujui (${done}/${total})`,
                cls: 'bg-emerald-50 text-emerald-700 border border-emerald-200',
            };
        }
        if (row.status_approval === 'rejected') {
            return {
                label: 'Ditolak',
                cls: 'bg-rose-50 text-rose-700 border border-rose-200',
            };
        }
        if (row.status_approval === 'partially_approved') {
            return {
                label: `Sebagian (${done}/${total})`,
                cls: 'bg-amber-50 text-amber-700 border border-amber-200',
            };
        }
        return {
            label: `Menunggu (${done}/${total})`,
            cls: 'bg-[#f3f4f6] text-[#4b5563] border border-[#e5e7eb]',
        };
    };

    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="Order Barang">
            <Head title="Formulir Permintaan / Order Barang" />

            <div className="space-y-4">
                <div className="arcade-card">
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">
                                Formulir Permintaan / Order Barang
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Daftar permintaan barang dengan approval WhatsApp PIC otomatis, tanda tangan digital, dan cetak PDF resmi.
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
                            <a
                                href="/form-permintaan-barang"
                                target="_blank"
                                rel="noreferrer"
                                className="arcade-btn-ghost h-9 px-3.5 inline-flex items-center gap-1.5 text-xs"
                            >
                                <ArrowUpRight className="h-3.5 w-3.5" />
                                Form Mobile / Touch
                            </a>
                            <button
                                type="button"
                                onClick={openCreate}
                                className="arcade-btn-primary h-9 px-3.5 inline-flex items-center gap-1.5 text-xs"
                            >
                                <Plus className="h-4 w-4" />
                                Buat Permintaan Barang
                            </button>
                        </div>
                    </div>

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
                                    placeholder="Cari no surat, pembuat, lokasi..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                Cari
                            </button>
                        </form>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="w-[140px]">
                                <Select
                                    size="sm"
                                    searchable={false}
                                    value={filters.departemen}
                                    onChange={(v) => applyFilters({ departemen: v })}
                                    options={[
                                        { value: '', label: 'Semua Dept' },
                                        { value: 'Teknisi', label: 'Teknisi' },
                                        { value: 'NOC', label: 'NOC' },
                                        { value: 'Admin', label: 'Admin' },
                                    ]}
                                />
                            </div>
                            <div className="w-[155px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    searchable={false}
                                    value={filters.status_approval}
                                    onChange={(v) => applyFilters({ status_approval: v })}
                                    options={[
                                        { value: '', label: 'Semua Status' },
                                        { value: 'pending', label: 'Menunggu' },
                                        { value: 'partially_approved', label: 'Sebagian' },
                                        { value: 'approved', label: 'Disetujui' },
                                        { value: 'rejected', label: 'Ditolak' },
                                    ]}
                                />
                            </div>
                            {(filters.search || filters.departemen || filters.status_approval) && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        router.get('/order-barang', { per_page: filters.per_page }, { preserveState: true, replace: true });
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
                                    <th className="px-3 py-3 text-center font-semibold">No. Surat</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tanggal</th>
                                    <th className="px-3 py-3 text-center font-semibold">Pembuat</th>
                                    <th className="px-3 py-3 text-center font-semibold">Dept / Lokasi</th>
                                    <th className="px-3 py-3 text-center font-semibold">Status Approval</th>
                                    <th className="px-3 py-3 text-center font-semibold">Ringkasan Barang</th>
                                    <th className="px-3 py-3 text-center font-semibold">Grand Total</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={9} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada permintaan order barang.
                                        </td>
                                    </tr>
                                ) : (
                                    records.data.map((row) => {
                                        const badge = approvalBadge(row);
                                        const names = (row.items ?? []).map((i) => i.nama_barang).filter(Boolean);
                                        const summary =
                                            names.length <= 2
                                                ? names.join(', ') || '-'
                                                : `${names.slice(0, 2).join(', ')} (+${names.length - 2} item)`;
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
                                                <td className="px-3 py-3 text-center">
                                                    <span className="inline-flex rounded-md bg-[#2142e7]/10 text-[#2142e7] px-2 py-0.5 font-mono text-[11px] font-semibold">
                                                        {row.nomor_surat || '-'}
                                                    </span>
                                                </td>
                                                <td className="px-3 py-3 text-center text-[#4b5563] whitespace-nowrap">
                                                    {formatDate(row.tanggal)}
                                                </td>
                                                <td className="px-3 py-3 text-center font-semibold text-[#111827]">
                                                    {row.nama_pembuat}
                                                </td>
                                                <td className="px-3 py-3 text-center text-[#4b5563]">
                                                    {row.departemen} · {row.lokasi}
                                                </td>
                                                <td className="px-3 py-3 text-center">
                                                    <span className={`inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${badge.cls}`}>
                                                        {badge.label}
                                                    </span>
                                                </td>
                                                <td className="px-3 py-3 text-center text-[#4b5563] max-w-[200px]">
                                                    <span className="block mx-auto truncate">{summary}</span>
                                                </td>
                                                <td className="px-3 py-3 text-center font-mono font-bold text-[#111827]">
                                                    {formatRp(row.grand_total)}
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
                                                            href={`/order-barang/${row.id}/preview`}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                            title="Preview & Cetak PDF"
                                                            className="rounded-lg px-2 py-1 text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 inline-flex items-center gap-1"
                                                        >
                                                            <FileText className="h-3 w-3" />
                                                            PDF
                                                        </a>
                                                        <button
                                                            type="button"
                                                            onClick={() => handleResendWa(row)}
                                                            title="Kirim Ulang WA Approval"
                                                            className="rounded-lg p-1.5 text-[#2142e7] hover:bg-[#2142e7]/10"
                                                        >
                                                            <MessageSquare className="h-3.5 w-3.5" />
                                                        </button>
                                                        {row.status_approval !== 'approved' && (
                                                            <button
                                                                type="button"
                                                                onClick={() => handleApproveManual(row)}
                                                                title="Approve Manual"
                                                                className="rounded-lg p-1.5 text-emerald-600 hover:bg-emerald-50"
                                                            >
                                                                <CheckCircle2 className="h-3.5 w-3.5" />
                                                            </button>
                                                        )}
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
                title={editing ? 'Edit Permintaan Barang' : 'Buat Permintaan / Order Barang'}
                subtitle="Notifikasi approval WhatsApp dikirim otomatis ke PIC terkait saat dibuat"
                maxWidth="2xl"
                footer={
                    <div className="flex items-center justify-end gap-2">
                        <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost h-9 px-4 text-xs">
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="order-barang-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan & Kirim Approval WA'}
                        </button>
                    </div>
                }
            >
                <form id="order-barang-form" onSubmit={submitForm} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <FileText className="h-4 w-4 text-[#2142e7]" />
                            <span>Informasi Formulir Permintaan</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nomor Surat / Form</label>
                                <input type="text" value={form.data.nomor_surat} onChange={(e) => form.setData('nomor_surat', e.target.value)} className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal Permintaan *</label>
                                <DatePicker required value={form.data.tanggal} onChange={(v) => form.setData('tanggal', v)} />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Pembuat / Penanggung Jawab *</label>
                                <input type="text" required value={form.data.nama_pembuat} onChange={(e) => form.setData('nama_pembuat', e.target.value)} className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div className="grid grid-cols-2 gap-2">
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Departemen *</label>
                                    <Select
                                        searchable={false}
                                        value={form.data.departemen}
                                        onChange={(v) => form.setData('departemen', v)}
                                        options={[
                                            { value: 'Teknisi', label: 'Teknisi' },
                                            { value: 'NOC', label: 'NOC' },
                                            { value: 'Admin', label: 'Admin' },
                                        ]}
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Lokasi *</label>
                                    <Select
                                        searchable={false}
                                        value={form.data.lokasi}
                                        onChange={(v) => form.setData('lokasi', v)}
                                        options={[
                                            { value: 'Tangerang', label: 'Tangerang' },
                                            { value: 'Kebumen', label: 'Kebumen' },
                                            { value: 'Karanganyar/Palur', label: 'Karanganyar/Palur' },
                                        ]}
                                    />
                                </div>
                            </div>
                            <div className="sm:col-span-2 rounded-[10px] bg-[#2142e7]/[0.06] border border-[#2142e7]/20 px-3 py-2 text-[11px] text-[#2142e7]">
                                <strong>Tujuan Approval WA:</strong> {getApproverHelper(form.data.departemen, form.data.lokasi)}
                            </div>
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Catatan Tambahan</label>
                                <input type="text" value={form.data.catatan} onChange={(e) => form.setData('catatan', e.target.value)} placeholder="Keperluan khusus pengadaan..." className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                        </div>
                    </div>

                    {/* Items */}
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center justify-between">
                            <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                                <FileSpreadsheet className="h-4 w-4 text-[#2142e7]" />
                                <span>Daftar Barang yang Diminta</span>
                            </div>
                            <button
                                type="button"
                                onClick={() =>
                                    form.setData('items', [
                                        ...form.data.items,
                                        { nama_barang: '', jumlah: '1', satuan: 'pcs', harga_satuan: '', keterangan: '' },
                                    ])
                                }
                                className="arcade-btn-ghost h-8 px-2.5 text-[11px] inline-flex items-center gap-1"
                            >
                                <Plus className="h-3.5 w-3.5" />
                                Tambah Barang
                            </button>
                        </div>

                        <div className="space-y-3">
                            {form.data.items.map((item, idx) => {
                                const q = parseFloat(item.jumlah) || 0;
                                const p = parseInt(String(item.harga_satuan).replace(/\D/g, ''), 10) || 0;
                                return (
                                    <div key={idx} className="rounded-[12px] border border-[#e5e7eb] bg-white p-3 space-y-2">
                                        <div className="flex items-center gap-2">
                                            <input
                                                type="text"
                                                required
                                                value={item.nama_barang}
                                                onChange={(e) => {
                                                    const copy = [...form.data.items];
                                                    copy[idx] = { ...copy[idx], nama_barang: e.target.value };
                                                    form.setData('items', copy);
                                                }}
                                                placeholder="Nama / Jenis Barang *"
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
                                                type="number"
                                                min={1}
                                                required
                                                value={item.jumlah}
                                                onChange={(e) => {
                                                    const copy = [...form.data.items];
                                                    copy[idx] = { ...copy[idx], jumlah: e.target.value };
                                                    form.setData('items', copy);
                                                }}
                                                placeholder="Jumlah"
                                                className="h-9 rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                            />
                                            <input
                                                type="text"
                                                required
                                                value={item.satuan}
                                                onChange={(e) => {
                                                    const copy = [...form.data.items];
                                                    copy[idx] = { ...copy[idx], satuan: e.target.value };
                                                    form.setData('items', copy);
                                                }}
                                                placeholder="Satuan"
                                                className="h-9 rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                            />
                                            <input
                                                type="text"
                                                required
                                                value={item.harga_satuan}
                                                onChange={(e) => {
                                                    const digits = e.target.value.replace(/\D/g, '');
                                                    const formatted = digits ? Number(digits).toLocaleString('id-ID') : '';
                                                    const copy = [...form.data.items];
                                                    copy[idx] = { ...copy[idx], harga_satuan: formatted };
                                                    form.setData('items', copy);
                                                }}
                                                placeholder="Harga Satuan (Rp)"
                                                className="h-9 rounded-[10px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                            />
                                            <input
                                                type="text"
                                                readOnly
                                                value={formatRp(Math.round(q * p))}
                                                className="h-9 rounded-[10px] border border-[#e5e7eb] bg-[#f3f4f6] px-3 font-mono text-xs font-semibold text-[#111827]"
                                            />
                                        </div>
                                        <input
                                            type="text"
                                            value={item.keterangan}
                                            onChange={(e) => {
                                                const copy = [...form.data.items];
                                                copy[idx] = { ...copy[idx], keterangan: e.target.value };
                                                form.setData('items', copy);
                                            }}
                                            placeholder="Keterangan / Pekerjaan Project (opsional)"
                                            className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                        />
                                    </div>
                                );
                            })}
                        </div>

                        <div className="flex items-center justify-between rounded-[12px] border border-[#2142e7]/30 bg-[#2142e7]/[0.06] px-4 py-2.5">
                            <span className="text-xs font-semibold text-[#2142e7]">Grand Total Permintaan</span>
                            <span className="font-mono text-sm font-bold text-[#2142e7]">{formatRp(grandTotal)}</span>
                        </div>
                    </div>

                    {/* Signature */}
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4">
                        <SignaturePad
                            label="Tanda Tangan Pembuat / Penanggung Jawab"
                            required
                            value={form.data.tanda_tangan}
                            onChange={(val) => form.setData('tanda_tangan', val)}
                        />
                        {form.errors.tanda_tangan && (
                            <p className="mt-1 text-[11px] text-rose-600">{form.errors.tanda_tangan}</p>
                        )}
                    </div>
                </form>
            </Modal>

            {/* View Detail Modal */}
            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={viewing?.nomor_surat || 'Detail Order Barang'}
                subtitle={viewing ? `${viewing.nama_pembuat} · ${viewing.departemen} (${viewing.lokasi})` : ''}
                maxWidth="xl"
                footer={
                    viewing && (
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <a
                                    href={`/order-barang/${viewing.id}/preview`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="arcade-btn-ghost h-9 px-3 text-xs inline-flex items-center gap-1.5 text-emerald-700"
                                >
                                    <FileText className="h-3.5 w-3.5" />
                                    Preview PDF
                                </a>
                                <button
                                    type="button"
                                    onClick={() => handleResendWa(viewing)}
                                    className="arcade-btn-ghost h-9 px-3 text-xs inline-flex items-center gap-1.5 text-[#2142e7]"
                                >
                                    <MessageSquare className="h-3.5 w-3.5" />
                                    Kirim Ulang WA
                                </button>
                            </div>
                            <button type="button" onClick={() => setViewing(null)} className="arcade-btn-ghost h-9 px-4 text-xs">
                                Tutup
                            </button>
                        </div>
                    )
                }
            >
                {viewing && (
                    <div className="space-y-4">
                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                            <div className="overflow-x-auto">
                            <table className="w-full text-xs">
                                <thead className="bg-[#f9fafb] border-b border-[#e5e7eb]">
                                    <tr>
                                        <th className="px-3 py-2 text-center font-semibold">Barang</th>
                                        <th className="px-3 py-2 text-center font-semibold">Qty</th>
                                        <th className="px-3 py-2 text-center font-semibold">Satuan</th>
                                        <th className="px-3 py-2 text-center font-semibold">Total</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#e5e7eb]">
                                    {(viewing.items ?? []).map((it, idx) => (
                                        <tr key={idx}>
                                            <td className="px-3 py-2 text-center text-[#111827]">{it.nama_barang}</td>
                                            <td className="px-3 py-2 text-center text-[#4b5563]">
                                                {it.jumlah} {it.satuan}
                                            </td>
                                            <td className="px-3 py-2 text-center font-mono text-[#4b5563]">{formatRp(it.harga_satuan)}</td>
                                            <td className="px-3 py-2 text-center font-mono font-semibold text-[#111827]">{formatRp(it.total)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                            </div>
                        </div>

                        {Array.isArray(viewing.approval_data) && viewing.approval_data.length > 0 && (
                            <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb] p-3.5 space-y-2">
                                <div className="text-xs font-semibold text-[#111827]">Status Approval PIC</div>
                                {viewing.approval_data.map((a, idx) => (
                                    <div key={idx} className="flex items-center justify-between text-xs">
                                        <span className="text-[#374151]">
                                            {a.role} ({a.nomor})
                                        </span>
                                        <span
                                            className={`rounded-full px-2 py-0.5 text-[10px] font-semibold capitalize ${
                                                a.status === 'approved'
                                                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                    : a.status === 'rejected'
                                                    ? 'bg-rose-50 text-rose-700 border border-rose-200'
                                                    : 'bg-amber-50 text-amber-700 border border-amber-200'
                                            }`}
                                        >
                                            {a.status || 'pending'}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
