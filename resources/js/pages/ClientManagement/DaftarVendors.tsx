import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import { Eye, Pencil, Plus, Search, Trash2 } from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import type { Paginated } from '@/types';

interface VendorRow {
    id: number;
    nama_vendor: string;
    alamat_vendor: string | null;
    nama_sales: string | null;
    telp_sales: string | null;
    acc_vendor: string | null;
    otc_vendor: string | null;
    payment_vendor: string | null;
}

interface Props {
    records: Paginated<VendorRow>;
    filters: { search: string; per_page: number };
}

function formatRupiah(val: string | null): string {
    if (!val) return '-';
    const digits = val.replace(/\D/g, '');
    if (!digits) return '-';
    return 'Rp ' + Number(digits).toLocaleString('id-ID');
}

export default function DaftarVendors({ records, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<VendorRow | null>(null);
    const [viewing, setViewing] = useState<VendorRow | null>(null);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);

    const form = useForm({
        nama_vendor: '',
        alamat_vendor: '',
        nama_sales: '',
        telp_sales: '',
        acc_vendor: '',
        otc_vendor: '',
        payment_vendor: '',
    });

    const applySearch = (e: FormEvent) => {
        e.preventDefault();
        router.get('/daftar-vendor', { search }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        form.reset();
        setModalOpen(true);
    };

    const openEdit = (row: VendorRow) => {
        setEditing(row);
        const digits = (row.otc_vendor ?? '').replace(/\D/g, '');
        form.setData({
            nama_vendor: row.nama_vendor ?? '',
            alamat_vendor: row.alamat_vendor ?? '',
            nama_sales: row.nama_sales ?? '',
            telp_sales: row.telp_sales ?? '',
            acc_vendor: row.acc_vendor ?? '',
            otc_vendor: digits ? Number(digits).toLocaleString('id-ID') : '',
            payment_vendor: row.payment_vendor ?? '',
        });
        setModalOpen(true);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/daftar-vendor/${editing.id}`, { onSuccess: () => setModalOpen(false) });
        } else {
            form.post('/daftar-vendor', { onSuccess: () => setModalOpen(false) });
        }
    };

    return (
        <AppLayout title="Manajemen Vendor">
            <Head title="Daftar Vendor" />

            <div className="arcade-card">
                {/* Header Row */}
                <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div>
                        <h2 className="text-[15px] font-semibold text-[#111827] tracking-[-0.015em]">
                            Manajemen Vendor
                        </h2>
                        <p className="mt-0.5 text-xs text-[#70747d]">
                            Lihat, tambah, atau perbarui informasi detail mengenai vendor, sales, OTC, dan metode pembayaran.
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {selectedIds.length > 0 && (
                            <button
                                type="button"
                                onClick={async () => {
                                    if (!(await confirmAction(`Hapus ${selectedIds.length} data vendor?`))) return;
                                    router.post('/daftar-vendor/bulk-delete', { ids: selectedIds }, { onSuccess: () => setSelectedIds([]) });
                                }}
                                className="arcade-btn-dark h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                            >
                                <Trash2 className="h-3.5 w-3.5" />
                                Hapus ({selectedIds.length})
                            </button>
                        )}
                        <button type="button" onClick={openCreate} className="inline-flex items-center gap-1.5 arcade-btn-primary h-9 px-4 text-xs">
                            <Plus className="h-4 w-4" />
                            Tambah Daftar Vendor
                        </button>
                    </div>
                </div>

                {/* Search Toolbar */}
                <div className="px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-2.5">
                    <form onSubmit={applySearch} className="flex items-center gap-2 w-full sm:flex-1 sm:min-w-[240px] sm:max-w-md">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-[#70747d]" />
                            <input type="text" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari vendor, alamat, sales, account..." className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]" />
                        </div>
                        <button type="submit" className="arcade-btn-dark h-9 px-4 text-xs shrink-0">Cari</button>
                    </form>
                    {filters.search && (
                        <button
                            type="button"
                            onClick={() => {
                                setSearch('');
                                router.get('/daftar-vendor', {}, { preserveState: true, replace: true });
                            }}
                            className="h-9 px-3 rounded-[10px] text-xs font-medium text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                        >
                            Reset
                        </button>
                    )}
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full text-center text-xs">
                        <thead className="bg-[#f9fafb] text-[#4b5563] border-b border-[#e5e7eb]">
                            <tr>
                                <th className="px-4 py-3 w-8">
                                    <input type="checkbox" checked={records.data.length > 0 && selectedIds.length === records.data.length} onChange={() => setSelectedIds(selectedIds.length === records.data.length ? [] : records.data.map((r) => r.id))} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                </th>
                                <th className="px-4 py-3 font-semibold">Nama Vendor</th>
                                <th className="px-4 py-3 font-semibold">Alamat Vendor</th>
                                <th className="px-4 py-3 font-semibold">OTC Vendor</th>
                                <th className="px-4 py-3 font-semibold">Payment</th>
                                <th className="px-4 py-3 font-semibold">Sales</th>
                                <th className="px-4 py-3 font-semibold">Account Vendor</th>
                                <th className="px-4 py-3 font-semibold text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#e5e7eb]/70">
                            {records.data.length === 0 ? (
                                <tr><td colSpan={8} className="px-4 py-10 text-center text-[#70747d]">Belum ada data vendor.</td></tr>
                            ) : (
                                records.data.map((row) => (
                                    <tr key={row.id} className="hover:bg-[#f9fafb]/70">
                                        <td className="px-4 py-3">
                                            <input type="checkbox" checked={selectedIds.includes(row.id)} onChange={() => setSelectedIds((prev) => prev.includes(row.id) ? prev.filter((x) => x !== row.id) : [...prev, row.id])} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                        </td>
                                        <td className="px-4 py-3 font-medium text-[#111827]">{row.nama_vendor}</td>
                                        <td className="px-4 py-3 text-[#4b5563] max-w-xs truncate mx-auto">{row.alamat_vendor || '-'}</td>
                                        <td className="px-4 py-3 font-medium text-[#111827] whitespace-nowrap">{formatRupiah(row.otc_vendor)}</td>
                                        <td className="px-4 py-3 text-[#4b5563]">{row.payment_vendor || '-'}</td>
                                        <td className="px-4 py-3 text-[#4b5563]">
                                            <div>{row.nama_sales || '-'}</div>
                                            {row.telp_sales && <div className="text-[11px] text-[#70747d]">{row.telp_sales}</div>}
                                        </td>
                                        <td className="px-4 py-3 text-[#4b5563]">{row.acc_vendor || '-'}</td>
                                        <td className="px-4 py-3 text-center whitespace-nowrap">
                                            <button type="button" onClick={() => setViewing(row)} className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Eye className="h-3.5 w-3.5" /></button>
                                            <button type="button" onClick={() => openEdit(row)} className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Pencil className="h-3.5 w-3.5" /></button>
                                            <button type="button" onClick={async () => { if ((await confirmAction(`Hapus vendor "${row.nama_vendor}"?`))) router.delete(`/daftar-vendor/${row.id}`, { preserveScroll: true }); }} className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Trash2 className="h-3.5 w-3.5" /></button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={records} />
            </div>

            <Modal open={modalOpen} onClose={() => setModalOpen(false)} title={editing ? 'Edit Daftar Vendor' : 'Tambah Daftar Vendor'} maxWidth="xl">
                <form onSubmit={submit} className="space-y-4 text-xs">
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Nama Vendor *</label>
                            <input type="text" required value={form.data.nama_vendor} onChange={(e) => form.setData('nama_vendor', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div className="sm:col-span-2">
                            <label className="block font-medium text-[#374151] mb-1">Alamat Vendor *</label>
                            <input type="text" required value={form.data.alamat_vendor} onChange={(e) => form.setData('alamat_vendor', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Nama Sales *</label>
                            <input type="text" required value={form.data.nama_sales} onChange={(e) => form.setData('nama_sales', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Nomor Telepon Sales</label>
                            <input type="text" value={form.data.telp_sales} onChange={(e) => form.setData('telp_sales', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Account Vendor *</label>
                            <input type="text" required value={form.data.acc_vendor} onChange={(e) => form.setData('acc_vendor', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">OTC Vendor (Rp) *</label>
                            <div className="flex items-center rounded-[12px] border border-[#e5e7eb] bg-white overflow-hidden focus-within:border-[#2142e7]">
                                <span className="px-2.5 py-2 bg-[#f9fafb] text-[#70747d] border-r border-[#e5e7eb]">Rp</span>
                                <input
                                    type="text"
                                    required
                                    value={form.data.otc_vendor}
                                    onChange={(e) => form.setData('otc_vendor', e.target.value)}
                                    onBlur={(e) => {
                                        const digits = e.target.value.replace(/\D/g, '');
                                        form.setData('otc_vendor', digits ? Number(digits).toLocaleString('id-ID') : '');
                                    }}
                                    className="w-full px-3 py-2 outline-none"
                                />
                            </div>
                        </div>
                        <div className="sm:col-span-2">
                            <label className="block font-medium text-[#374151] mb-1">Payment Vendor *</label>
                            <input type="text" required value={form.data.payment_vendor} onChange={(e) => form.setData('payment_vendor', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                    </div>

                    <div className="flex justify-end gap-2 pt-3 border-t border-[#e5e7eb]">
                        <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost px-4 py-2 text-xs">Batal</button>
                        <button type="submit" disabled={form.processing} className="arcade-btn-primary px-5 py-2 text-xs">Simpan</button>
                    </div>
                </form>
            </Modal>

            <Modal open={Boolean(viewing)} onClose={() => setViewing(null)} title="Detail Vendor" subtitle={viewing?.nama_vendor} maxWidth="md">
                {viewing && (
                    <div className="space-y-2.5 text-xs">
                        {[
                            ['Nama Vendor', viewing.nama_vendor],
                            ['Alamat', viewing.alamat_vendor || '-'],
                            ['Sales', `${viewing.nama_sales || '-'} (${viewing.telp_sales || '-'})`],
                            ['Account Vendor', viewing.acc_vendor || '-'],
                            ['OTC Vendor', formatRupiah(viewing.otc_vendor)],
                            ['Payment Vendor', viewing.payment_vendor || '-'],
                        ].map(([k, v]) => (
                            <div key={k} className="rounded-lg border border-[#e5e7eb] bg-[#f9fafb] px-3 py-2">
                                <div className="text-[11px] text-[#70747d]">{k}</div>
                                <div className="mt-0.5 font-medium text-[#111827]">{v}</div>
                            </div>
                        ))}
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
