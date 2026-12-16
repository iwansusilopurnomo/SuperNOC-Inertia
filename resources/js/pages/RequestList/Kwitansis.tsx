import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    Eye,
    FileText,
    Pencil,
    Plus,
    Search,
    Trash2,
    X,
} from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface KwitansiRow {
    id: number;
    nomor_kwitansi: string | null;
    display_nomor?: string;
    telah_terima_dari: string;
    nominal_uang: number | string;
    terbilang: string | null;
    untuk_pembayaran: string;
    tanggal: string;
    tempat: string;
    pic_handle: string;
    penandatangan: string | null;
}

interface Props {
    records: Paginated<KwitansiRow>;
    nextNomor: string;
    filters: {
        search: string;
        pic_handle: string;
        per_page: number;
    };
}

const PIC_OPTIONS = [
    { value: 'Mutiara Zahwa', label: 'Mutiara Zahwa' },
    { value: 'Lia Lestari', label: 'Lia Lestari' },
    { value: 'Yohana', label: 'Yohana' },
];

function terbilangWords(n: number): string {
    const satuan = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
    if (n < 12) return satuan[n] ?? '';
    if (n < 20) return `${terbilangWords(n - 10)} Belas`;
    if (n < 100) return `${terbilangWords(Math.floor(n / 10))} Puluh ${terbilangWords(n % 10)}`.trim();
    if (n < 200) return `Seratus ${terbilangWords(n - 100)}`.trim();
    if (n < 1000) return `${terbilangWords(Math.floor(n / 100))} Ratus ${terbilangWords(n % 100)}`.trim();
    if (n < 2000) return `Seribu ${terbilangWords(n - 1000)}`.trim();
    if (n < 1_000_000) return `${terbilangWords(Math.floor(n / 1000))} Ribu ${terbilangWords(n % 1000)}`.trim();
    if (n < 1_000_000_000) return `${terbilangWords(Math.floor(n / 1_000_000))} Juta ${terbilangWords(n % 1_000_000)}`.trim();
    if (n < 1_000_000_000_000) return `${terbilangWords(Math.floor(n / 1_000_000_000))} Miliar ${terbilangWords(n % 1_000_000_000)}`.trim();
    return `${terbilangWords(Math.floor(n / 1_000_000_000_000))} Triliun ${terbilangWords(n % 1_000_000_000_000)}`.trim();
}

function formatTerbilang(val: string | number): string {
    const num = Math.floor(Math.abs(Number(val) || 0));
    if (!num) return '';
    return `${terbilangWords(num).replace(/\s+/g, ' ').trim()} Rupiah`;
}

const formatRp = (val?: number | string | null) => {
    const n = Number(val ?? 0) || 0;
    return 'Rp ' + Math.round(n).toLocaleString('id-ID');
};

const formatDate = (val?: string | null) => {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
};

export default function Kwitansis({ records, nextNomor, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<KwitansiRow | null>(null);
    const [viewing, setViewing] = useState<KwitansiRow | null>(null);

    const emptyForm = () => ({
        nomor_kwitansi: nextNomor,
        telah_terima_dari: '',
        nominal_uang: '',
        terbilang: '',
        untuk_pembayaran: '',
        tanggal: new Date().toISOString().slice(0, 10),
        tempat: 'Sukoharjo',
        pic_handle: 'Mutiara Zahwa',
        penandatangan: 'Finance',
    });

    const form = useForm(emptyForm());

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/kwitansi',
            { search, pic_handle: filters.pic_handle, per_page: filters.per_page, ...overrides },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: KwitansiRow) => {
        setEditing(row);
        form.setData({
            nomor_kwitansi: row.nomor_kwitansi || '',
            telah_terima_dari: row.telah_terima_dari || '',
            nominal_uang: String(Math.round(Number(row.nominal_uang) || 0)),
            terbilang: row.terbilang || '',
            untuk_pembayaran: row.untuk_pembayaran || '',
            tanggal: row.tanggal ? row.tanggal.slice(0, 10) : '',
            tempat: row.tempat || 'Sukoharjo',
            pic_handle: row.pic_handle || 'Mutiara Zahwa',
            penandatangan: row.penandatangan || 'Finance',
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/kwitansi/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/kwitansi', {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const handleDelete = async (row: KwitansiRow) => {
        if (!(await confirmAction(`Hapus Kwitansi "${row.telah_terima_dari}"?`))) return;
        router.delete(`/kwitansi/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} kwitansi yang dipilih?`))) return;
        router.post(
            '/kwitansi/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="Kwitansi Pembayaran">
            <Head title="Kwitansi Pembayaran" />

            <div className="space-y-4">
                <div className="arcade-card">
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">Kwitansi Pembayaran</h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Daftar kwitansi pembayaran GMDP dengan penomoran otomatis, konversi terbilang, dan cetak PDF.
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
                                Buat Kwitansi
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
                                    placeholder="Cari nomor, pembayar, keterangan..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                Cari
                            </button>
                        </form>

                        <div className="flex items-center gap-2">
                            <div className="w-[160px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    searchable={false}
                                    value={filters.pic_handle}
                                    onChange={(v) => applyFilters({ pic_handle: v })}
                                    options={[{ value: '', label: 'Semua PIC' }, ...PIC_OPTIONS]}
                                />
                            </div>
                            {(filters.search || filters.pic_handle) && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        router.get('/kwitansi', { per_page: filters.per_page }, { preserveState: true, replace: true });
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
                                    <th className="px-3 py-3 text-center font-semibold">No. Kwitansi</th>
                                    <th className="px-3 py-3 text-center font-semibold">Telah Terima Dari</th>
                                    <th className="px-3 py-3 text-center font-semibold">Nominal</th>
                                    <th className="px-3 py-3 text-center font-semibold">Untuk Pembayaran</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tanggal</th>
                                    <th className="px-3 py-3 text-center font-semibold">PIC Handle</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={8} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada data kwitansi.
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
                                            <td className="px-3 py-3 text-center">
                                                <span className="inline-flex rounded-md bg-[#2142e7]/10 text-[#2142e7] px-2 py-0.5 font-mono text-[11px] font-semibold">
                                                    {row.nomor_kwitansi || row.display_nomor || '-'}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-center font-semibold text-[#111827]">
                                                {row.telah_terima_dari}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono font-bold text-emerald-700">
                                                {formatRp(row.nominal_uang)}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] max-w-[220px]">
                                                <span className="block mx-auto truncate">{row.untuk_pembayaran}</span>
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] whitespace-nowrap">
                                                {formatDate(row.tanggal)}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <span className="inline-flex rounded-full bg-[#f3f4f6] px-2.5 py-0.5 text-[11px] font-medium text-[#374151]">
                                                    {row.pic_handle}
                                                </span>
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
                                                        href={`/print-kwitansi/${row.id}`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        title="Cetak Kwitansi PDF"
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
                title={editing ? 'Edit Kwitansi Pembayaran' : 'Buat Kwitansi Pembayaran'}
                subtitle="Masukkan data transaksi untuk pencetakan kwitansi resmi"
                maxWidth="xl"
                footer={
                    <div className="flex items-center justify-end gap-2">
                        <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost h-9 px-4 text-xs">
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="kwitansi-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Buat Kwitansi'}
                        </button>
                    </div>
                }
            >
                <form id="kwitansi-form" onSubmit={submitForm} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label className="block text-xs font-medium text-[#374151] mb-1">Nomor Kwitansi</label>
                            <input type="text" value={form.data.nomor_kwitansi} onChange={(e) => form.setData('nomor_kwitansi', e.target.value)} placeholder="xx/KWT/GMDP/tahunbulan" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-[#374151] mb-1">Nominal Uang (Rp) *</label>
                            <input
                                type="number"
                                min={0}
                                required
                                value={form.data.nominal_uang}
                                onChange={(e) => {
                                    const val = e.target.value;
                                    form.setData((prev) => ({
                                        ...prev,
                                        nominal_uang: val,
                                        terbilang: formatTerbilang(val),
                                    }));
                                }}
                                placeholder="Contoh: 3115144"
                                className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                            />
                        </div>
                        <div className="sm:col-span-2">
                            <label className="block text-xs font-medium text-[#374151] mb-1">Telah Terima Dari *</label>
                            <input type="text" required value={form.data.telah_terima_dari} onChange={(e) => form.setData('telah_terima_dari', e.target.value)} placeholder="Nama pembayar / instansi" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                        </div>
                        <div className="sm:col-span-2">
                            <label className="block text-xs font-medium text-[#374151] mb-1">Uang Sejumlah (Terbilang)</label>
                            <textarea rows={2} value={form.data.terbilang} onChange={(e) => form.setData('terbilang', e.target.value)} placeholder="Otomatis terisi saat nominal uang diisi..." className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                        </div>
                        <div className="sm:col-span-2">
                            <label className="block text-xs font-medium text-[#374151] mb-1">Untuk Pembayaran *</label>
                            <textarea rows={2} required value={form.data.untuk_pembayaran} onChange={(e) => form.setData('untuk_pembayaran', e.target.value)} placeholder="Contoh: Pembayaran Pajak Periode Agustus 2026" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal Kwitansi *</label>
                            <input type="date" required value={form.data.tanggal} onChange={(e) => form.setData('tanggal', e.target.value)} className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-[#374151] mb-1">Kota / Tempat *</label>
                            <input type="text" required value={form.data.tempat} onChange={(e) => form.setData('tempat', e.target.value)} className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-[#374151] mb-1">PIC Handle (TTD Digital) *</label>
                            <Select searchable={false} value={form.data.pic_handle} onChange={(v) => form.setData('pic_handle', v)} options={PIC_OPTIONS} />
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-[#374151] mb-1">Bagian / Divisi</label>
                            <input type="text" value={form.data.penandatangan} onChange={(e) => form.setData('penandatangan', e.target.value)} className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                        </div>
                    </div>
                </form>
            </Modal>

            {/* View Detail Modal */}
            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={viewing?.telah_terima_dari ?? 'Detail Kwitansi'}
                subtitle={viewing?.nomor_kwitansi ?? ''}
                maxWidth="lg"
                footer={
                    viewing && (
                        <div className="flex items-center justify-between gap-2">
                            <a
                                href={`/print-kwitansi/${viewing.id}`}
                                target="_blank"
                                rel="noreferrer"
                                className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5 text-emerald-700"
                            >
                                <FileText className="h-3.5 w-3.5" />
                                Cetak Kwitansi PDF
                            </a>
                            <button type="button" onClick={() => setViewing(null)} className="arcade-btn-ghost h-9 px-4 text-xs">
                                Tutup
                            </button>
                        </div>
                    )
                }
            >
                {viewing && (
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                        <dl className="divide-y divide-[#e5e7eb] text-xs">
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Nominal</dt>
                                <dd className="col-span-2 font-mono font-bold text-emerald-700">{formatRp(viewing.nominal_uang)}</dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Terbilang</dt>
                                <dd className="col-span-2 italic text-[#111827]">{viewing.terbilang || '-'}</dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Untuk Pembayaran</dt>
                                <dd className="col-span-2 text-[#111827]">{viewing.untuk_pembayaran}</dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Tempat &amp; Tanggal</dt>
                                <dd className="col-span-2 text-[#111827]">
                                    {viewing.tempat}, {formatDate(viewing.tanggal)}
                                </dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">PIC / Divisi</dt>
                                <dd className="col-span-2 text-[#111827]">
                                    {viewing.pic_handle} ({viewing.penandatangan || 'Finance'})
                                </dd>
                            </div>
                        </dl>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
