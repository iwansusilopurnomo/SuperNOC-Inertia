import { Head, router, useForm, usePage } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    Building2,
    CheckCircle2,
    Pencil,
    Plus,
    Search,
    ShieldCheck,
    Trash2,
    User,
    X,
} from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import MultiSelect from '@/components/MultiSelect';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated, SharedPageProps } from '@/types';

interface UserRow {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    department: string | null;
    is_active: boolean;
    last_login_at: string | null;
    avatar_url: string | null;
    roles: string[];
}

interface Props {
    records: Paginated<UserRow>;
    availableRoles: string[];
    filters: {
        search: string;
        department: string;
        status: string;
        per_page: number;
    };
}

const formatRole = (r: string) =>
    r
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (c) => c.toUpperCase());

const emptyForm = () => ({
    name: '',
    email: '',
    password: '',
    phone: '',
    department: '',
    roles: [] as string[],
    is_active: true,
});

export default function Users({ records, availableRoles, filters }: Props) {
    const { props } = usePage<SharedPageProps>();
    const currentUserId = props.auth?.user?.id;

    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<UserRow | null>(null);

    const form = useForm(emptyForm());

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/users',
            {
                search,
                department: filters.department,
                status: filters.status,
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

    const openEdit = (row: UserRow) => {
        setEditing(row);
        form.setData({
            name: row.name || '',
            email: row.email || '',
            password: '',
            phone: row.phone || '',
            department: row.department || '',
            roles: row.roles ?? [],
            is_active: row.is_active,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/users/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/users', {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const handleToggleActive = (row: UserRow) => {
        router.post(`/users/${row.id}/toggle-active`, {}, { preserveScroll: true });
    };

    const handleDelete = async (row: UserRow) => {
        if (!(await confirmAction(`Hapus pengguna "${row.name}"?`))) return;
        router.delete(`/users/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} pengguna yang dipilih?`))) return;
        router.post(
            '/users/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="User Management">
            <Head title="Daftar Pengguna Sistem" />

            <div className="space-y-4">
                <div className="arcade-card">
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">Daftar Pengguna Sistem</h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Kelola akun pengguna, departemen, hak akses (roles), dan status aktif di dalam sistem.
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
                                Tambah Pengguna Baru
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
                                    placeholder="Cari nama, email, telepon..."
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
                                    value={filters.department}
                                    onChange={(v) => applyFilters({ department: v })}
                                    options={[
                                        { value: '', label: 'Semua Dept' },
                                        { value: 'NOC', label: 'NOC' },
                                        { value: 'Admin', label: 'Admin' },
                                        { value: 'Teknisi', label: 'Teknisi' },
                                    ]}
                                />
                            </div>
                            <div className="w-[135px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    searchable={false}
                                    value={filters.status}
                                    onChange={(v) => applyFilters({ status: v })}
                                    options={[
                                        { value: '', label: 'Semua Status' },
                                        { value: 'active', label: 'Aktif' },
                                        { value: 'inactive', label: 'Nonaktif' },
                                    ]}
                                />
                            </div>
                            {(filters.search || filters.department || filters.status) && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        router.get('/users', { per_page: filters.per_page }, { preserveState: true, replace: true });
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
                                    <th className="px-3 py-3 text-center font-semibold">Nama Lengkap</th>
                                    <th className="px-3 py-3 text-center font-semibold">Alamat Email</th>
                                    <th className="px-3 py-3 text-center font-semibold">Departemen</th>
                                    <th className="px-3 py-3 text-center font-semibold">Roles / Hak Akses</th>
                                    <th className="px-3 py-3 text-center font-semibold">Status</th>
                                    <th className="px-3 py-3 text-center font-semibold">Terakhir Login</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={8} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada data pengguna.
                                        </td>
                                    </tr>
                                ) : (
                                    records.data.map((row) => (
                                        <tr key={row.id} className="hover:bg-[#f9fafb] transition-colors">
                                            <td className="px-4 py-3 text-center">
                                                <input
                                                    type="checkbox"
                                                    disabled={row.id === currentUserId}
                                                    checked={selectedIds.includes(row.id)}
                                                    onChange={() =>
                                                        setSelectedIds((prev) =>
                                                            prev.includes(row.id)
                                                                ? prev.filter((id) => id !== row.id)
                                                                : [...prev, row.id]
                                                        )
                                                    }
                                                    className="rounded border-[#d9dadc] text-[#2142e7] disabled:opacity-40"
                                                />
                                            </td>
                                            <td className="px-3 py-3 text-center font-semibold text-[#111827]">
                                                {row.name}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.email}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.department || '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <div className="flex flex-wrap justify-center gap-1">
                                                    {row.roles.length === 0 ? (
                                                        <span className="text-[#70747d]">-</span>
                                                    ) : (
                                                        row.roles.map((role) => (
                                                            <span
                                                                key={role}
                                                                className="inline-flex rounded-full bg-[#2142e7]/10 text-[#2142e7] px-2.5 py-0.5 text-[10px] font-semibold"
                                                            >
                                                                {formatRole(role)}
                                                            </span>
                                                        ))
                                                    )}
                                                </div>
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <span
                                                    className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${
                                                        row.is_active
                                                            ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                            : 'bg-rose-50 text-rose-700 border border-rose-200'
                                                    }`}
                                                >
                                                    <span
                                                        className={`h-1.5 w-1.5 rounded-full ${
                                                            row.is_active ? 'bg-emerald-500' : 'bg-rose-500'
                                                        }`}
                                                    />
                                                    {row.is_active ? 'Aktif' : 'Nonaktif'}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[11px] text-[#70747d]">
                                                {row.last_login_at || '-'}
                                            </td>
                                            <td className="px-4 py-3 text-center">
                                                <div className="inline-flex items-center justify-center gap-1">
                                                    {row.id !== currentUserId && (
                                                        <button
                                                            type="button"
                                                            onClick={() => handleToggleActive(row)}
                                                            title={row.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                                                            className={`rounded-lg px-2 py-1 text-[10px] font-semibold border transition-colors inline-flex items-center gap-1 ${
                                                                row.is_active
                                                                    ? 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100'
                                                                    : 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'
                                                            }`}
                                                        >
                                                            <CheckCircle2 className="h-3 w-3" />
                                                            {row.is_active ? 'Nonaktifkan' : 'Aktifkan'}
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
                                                    {row.id !== currentUserId && (
                                                        <button
                                                            type="button"
                                                            onClick={() => handleDelete(row)}
                                                            title="Hapus"
                                                            className="rounded-lg p-1.5 text-rose-600 hover:bg-rose-50"
                                                        >
                                                            <Trash2 className="h-3.5 w-3.5" />
                                                        </button>
                                                    )}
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
                title={editing ? 'Edit Pengguna' : 'Tambah Pengguna Baru'}
                subtitle="Atur profil, departemen, role, dan kata sandi pengguna"
                maxWidth="xl"
                footer={
                    <div className="flex items-center justify-end gap-2">
                        <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost h-9 px-4 text-xs">
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="user-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Buat Pengguna'}
                        </button>
                    </div>
                }
            >
                <form id="user-form" onSubmit={submitForm} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <User className="h-4 w-4 text-[#2142e7]" />
                            <span>Profil Pengguna</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Lengkap *</label>
                                <input type="text" required value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} placeholder="Nama lengkap" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                                {form.errors.name && <p className="mt-1 text-[11px] text-rose-600">{form.errors.name}</p>}
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Email *</label>
                                <input type="email" required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} placeholder="nama@gmdp.net.id" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                                {form.errors.email && <p className="mt-1 text-[11px] text-rose-600">{form.errors.email}</p>}
                            </div>
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">
                                    Password {editing ? '(Kosongkan jika tidak ingin mengubah)' : '*'}
                                </label>
                                <input type="password" required={!editing} value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} placeholder="Minimal 6 karakter" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                                {form.errors.password && <p className="mt-1 text-[11px] text-rose-600">{form.errors.password}</p>}
                            </div>
                        </div>
                    </div>

                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <Building2 className="h-4 w-4 text-[#2142e7]" />
                            <span>Kontak &amp; Departemen</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nomor Telepon</label>
                                <input type="text" value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} placeholder="08xxxxxxxxxx" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Departemen</label>
                                <Select
                                    searchable={false}
                                    value={form.data.department}
                                    onChange={(v) => form.setData('department', v)}
                                    options={[
                                        { value: '', label: 'Pilih departemen' },
                                        { value: 'NOC', label: 'NOC' },
                                        { value: 'Admin', label: 'Admin' },
                                        { value: 'Teknisi', label: 'Teknisi' },
                                    ]}
                                />
                            </div>
                        </div>
                    </div>

                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <ShieldCheck className="h-4 w-4 text-[#2142e7]" />
                            <span>Keamanan &amp; Hak Akses</span>
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-[#374151] mb-1">Roles</label>
                            <MultiSelect
                                values={form.data.roles}
                                onChange={(vals) => form.setData('roles', vals)}
                                options={availableRoles}
                                placeholder="Pilih role pengguna..."
                                emptyMessage="Belum ada role di database"
                            />
                        </div>
                        <label className="flex items-center gap-2 text-xs text-[#374151] cursor-pointer pt-1">
                            <input
                                type="checkbox"
                                checked={form.data.is_active}
                                onChange={(e) => form.setData('is_active', e.target.checked)}
                                className="rounded border-[#d9dadc] text-[#2142e7]"
                            />
                            Akun Aktif (izinkan pengguna login ke sistem)
                        </label>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
