import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import { Pencil, Plus, Search, Trash2 } from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface PemasanganRow {
    id: number;
    nama_enduser: string;
    alamat_enduser: string | null;
    telp_enduser: string | null;
    request_enduser: string | null;
    active_enduser: string | null;
    bulanan_enduser: string | null;
    pemasangan_enduser: string | null;
}

interface Props {
    records: Paginated<PemasanganRow>;
    paketOptions: string[];
    filters: { search: string; bulanan_enduser: string; per_page: number };
}

export default function PemasanganEndUsers({ records, paketOptions, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<PemasanganRow | null>(null);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);

    const form = useForm({
        nama_enduser: '',
        alamat_enduser: '',
        telp_enduser: '',
        request_enduser: '',
        active_enduser: '',
        bulanan_enduser: '',
        pemasangan_enduser: '',
    });

    const applyFilters = (overrides: Record<string, string | number> = {}) => {
        router.get(
            '/pemasangan-end-user',
            { search, bulanan_enduser: filters.bulanan_enduser, ...overrides },
            { preserveState: true, replace: true }
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.reset();
        setModalOpen(true);
    };

    const openEdit = (row: PemasanganRow) => {
        setEditing(row);
        form.setData({
            nama_enduser: row.nama_enduser ?? '',
            alamat_enduser: row.alamat_enduser ?? '',
            telp_enduser: row.telp_enduser ?? '',
            request_enduser: row.request_enduser ? row.request_enduser.replace(' ', 'T').slice(0, 16) : '',
            active_enduser: row.active_enduser ? row.active_enduser.replace(' ', 'T').slice(0, 16) : '',
            bulanan_enduser: row.bulanan_enduser ?? '',
            pemasangan_enduser: row.pemasangan_enduser ?? '',
        });
        setModalOpen(true);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/pemasangan-end-user/${editing.id}`, { onSuccess: () => setModalOpen(false) });
        } else {
            form.post('/pemasangan-end-user', { onSuccess: () => setModalOpen(false) });
        }
    };

    return (
        <AppLayout title="Pemasangan End User">
            <Head title="Pemasangan End User" />

            <div className="arcade-card">
                {/* Header Row */}
                <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div>
                        <h2 className="text-[15px] font-semibold text-[#111827] tracking-[-0.015em]">
                            Pemasangan End User
                        </h2>
                        <p className="mt-0.5 text-xs text-[#70747d]">
                            Daftar pemasangan end user, termasuk informasi kontak, paket bulanan, biaya pasang, dan tanggal request/aktif.
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {selectedIds.length > 0 && (
                            <button
                                type="button"
                                onClick={async () => {
                                    if (!(await confirmAction(`Hapus ${selectedIds.length} data pemasangan?`))) return;
                                    router.post('/pemasangan-end-user/bulk-delete', { ids: selectedIds }, { onSuccess: () => setSelectedIds([]) });
                                }}
                                className="arcade-btn-dark h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                            >
                                <Trash2 className="h-3.5 w-3.5" />
                                Hapus ({selectedIds.length})
                            </button>
                        )}
                        <button type="button" onClick={openCreate} className="inline-flex items-center gap-1.5 arcade-btn-primary h-9 px-4 text-xs">
                            <Plus className="h-4 w-4" />
                            Tambah Data Pemasangan Baru
                        </button>
                    </div>
                </div>

                {/* Search & Filter Toolbar */}
                <div className="px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-2.5">
                    <form onSubmit={(e) => { e.preventDefault(); applyFilters({ search, page: 1 }); }} className="flex items-center gap-2 flex-1 min-w-[240px] max-w-md">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-[#70747d]" />
                            <input type="text" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari nama, alamat, telepon..." className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]" />
                        </div>
                        <button type="submit" className="arcade-btn-dark h-9 px-4 text-xs shrink-0">Cari</button>
                    </form>

                    <div className="flex items-center gap-2">
                        <Select
                            size="sm"
                            align="right"
                            value={filters.bulanan_enduser}
                            onChange={(val) => applyFilters({ bulanan_enduser: val, page: 1 })}
                            options={[
                                { value: '', label: 'Semua Paket Bulanan' },
                                ...paketOptions.map((p) => ({ value: p, label: p })),
                            ]}
                            className="w-48"
                        />
                        {(filters.bulanan_enduser || filters.search) && (
                            <button
                                type="button"
                                onClick={() => {
                                    setSearch('');
                                    router.get('/pemasangan-end-user', {}, { preserveState: true, replace: true });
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
                                <th className="px-4 py-3 w-8">
                                    <input type="checkbox" checked={records.data.length > 0 && selectedIds.length === records.data.length} onChange={() => setSelectedIds(selectedIds.length === records.data.length ? [] : records.data.map((r) => r.id))} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                </th>
                                <th className="px-4 py-3 font-semibold">Nama</th>
                                <th className="px-4 py-3 font-semibold">Telepon</th>
                                <th className="px-4 py-3 font-semibold">Paket Bulanan</th>
                                <th className="px-4 py-3 font-semibold">Biaya Pemasangan</th>
                                <th className="px-4 py-3 font-semibold">Tanggal Request</th>
                                <th className="px-4 py-3 font-semibold">Tanggal Aktif</th>
                                <th className="px-4 py-3 font-semibold text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#e5e7eb]/70">
                            {records.data.length === 0 ? (
                                <tr><td colSpan={8} className="px-4 py-10 text-center text-[#70747d]">Belum ada data pemasangan end user.</td></tr>
                            ) : (
                                records.data.map((row) => (
                                    <tr key={row.id} className="hover:bg-[#f9fafb]/70">
                                        <td className="px-4 py-3">
                                            <input type="checkbox" checked={selectedIds.includes(row.id)} onChange={() => setSelectedIds((prev) => prev.includes(row.id) ? prev.filter((x) => x !== row.id) : [...prev, row.id])} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="font-medium text-[#111827]">{row.nama_enduser}</div>
                                            {row.alamat_enduser && <div className="text-[11px] text-[#70747d] max-w-xs truncate mx-auto">{row.alamat_enduser}</div>}
                                        </td>
                                        <td className="px-4 py-3 text-[#4b5563] whitespace-nowrap">{row.telp_enduser || '-'}</td>
                                        <td className="px-4 py-3 text-[#4b5563]">{row.bulanan_enduser || '-'}</td>
                                        <td className="px-4 py-3 text-[#4b5563]">{row.pemasangan_enduser || '-'}</td>
                                        <td className="px-4 py-3 text-[#4b5563] whitespace-nowrap">{row.request_enduser ? row.request_enduser.slice(0, 10) : '-'}</td>
                                        <td className="px-4 py-3 text-[#4b5563] whitespace-nowrap">{row.active_enduser ? row.active_enduser.slice(0, 10) : '-'}</td>
                                        <td className="px-4 py-3 text-center whitespace-nowrap">
                                            <button type="button" onClick={() => openEdit(row)} className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Pencil className="h-3.5 w-3.5" /></button>
                                            <button type="button" onClick={async () => { if ((await confirmAction(`Hapus pemasangan "${row.nama_enduser}"?`))) router.delete(`/pemasangan-end-user/${row.id}`, { preserveScroll: true }); }} className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Trash2 className="h-3.5 w-3.5" /></button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={records} />
            </div>

            <Modal open={modalOpen} onClose={() => setModalOpen(false)} title={editing ? 'Edit Pemasangan End User' : 'Tambah Data Pemasangan Baru'}>
                <form onSubmit={submit} className="space-y-4 text-xs">
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Nama End User *</label>
                            <input type="text" required value={form.data.nama_enduser} onChange={(e) => form.setData('nama_enduser', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Nomor Telepon</label>
                            <input type="text" value={form.data.telp_enduser} onChange={(e) => form.setData('telp_enduser', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div className="sm:col-span-2">
                            <label className="block font-medium text-[#374151] mb-1">Alamat Lengkap</label>
                            <textarea rows={2} value={form.data.alamat_enduser} onChange={(e) => form.setData('alamat_enduser', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Biaya Bulanan</label>
                            <input type="text" value={form.data.bulanan_enduser} onChange={(e) => form.setData('bulanan_enduser', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Biaya Pemasangan</label>
                            <input type="text" value={form.data.pemasangan_enduser} onChange={(e) => form.setData('pemasangan_enduser', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Tanggal Request</label>
                            <input type="datetime-local" value={form.data.request_enduser} onChange={(e) => form.setData('request_enduser', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Tanggal Aktif</label>
                            <input type="datetime-local" value={form.data.active_enduser} onChange={(e) => form.setData('active_enduser', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                    </div>
                    <div className="flex justify-end gap-2 pt-3 border-t border-[#e5e7eb]">
                        <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost px-4 py-2 text-xs">Batal</button>
                        <button type="submit" disabled={form.processing} className="arcade-btn-primary px-5 py-2 text-xs">Simpan</button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
