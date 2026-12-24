import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    CheckCircle2,
    Key,
    Pencil,
    Plus,
    Search,
    Shield,
    ShieldCheck,
    Trash2,
    X,
} from '@/components/icons';
import { useMemo, useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface RoleRow {
    id: number;
    name: string;
    guard_name: string;
    permissions_count: number;
    users_count: number;
    permissions: string[];
    updated_at: string | null;
}

interface Props {
    records: Paginated<RoleRow>;
    allPermissions: string[];
    filters: {
        search: string;
        per_page: number;
    };
}

interface PermissionGroup {
    resource: string;
    label: string;
    items: Array<{ name: string; action: string }>;
}

const formatLabel = (raw: string) =>
    raw
        .replace(/_/g, ' ')
        .replace(/([a-z])([A-Z])/g, '$1 $2')
        .replace(/\b\w/g, (c) => c.toUpperCase());

const formatDateTime = (val?: string | null) => {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return d.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const emptyForm = () => ({
    name: '',
    guard_name: 'web',
    permissions: [] as string[],
});

export default function Roles({ records, allPermissions, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<RoleRow | null>(null);
    const [permSearch, setPermSearch] = useState('');

    const form = useForm(emptyForm());

    // Group permissions by resource (Action:Resource -> Resource)
    const permissionGroups = useMemo<PermissionGroup[]>(() => {
        const map = new Map<string, Array<{ name: string; action: string }>>();

        for (const perm of allPermissions) {
            if (perm.includes(':')) {
                const [action, ...rest] = perm.split(':');
                const resource = rest.join(':') || 'Lainnya';
                if (!map.has(resource)) map.set(resource, []);
                map.get(resource)!.push({ name: perm, action });
            } else {
                if (!map.has('Lainnya')) map.set('Lainnya', []);
                map.get('Lainnya')!.push({ name: perm, action: perm });
            }
        }

        return Array.from(map.entries())
            .map(([resource, items]) => ({
                resource,
                label: formatLabel(resource),
                items: items.sort((a, b) => a.action.localeCompare(b.action)),
            }))
            .sort((a, b) => a.label.localeCompare(b.label));
    }, [allPermissions]);

    const filteredGroups = useMemo(() => {
        const q = permSearch.trim().toLowerCase();
        if (!q) return permissionGroups;
        return permissionGroups.filter(
            (g) =>
                g.label.toLowerCase().includes(q) ||
                g.resource.toLowerCase().includes(q) ||
                g.items.some((it) => it.name.toLowerCase().includes(q))
        );
    }, [permissionGroups, permSearch]);

    const selectedPermSet = useMemo(() => new Set(form.data.permissions), [form.data.permissions]);

    const togglePermission = (name: string) => {
        const next = new Set(form.data.permissions);
        if (next.has(name)) next.delete(name);
        else next.add(name);
        form.setData('permissions', Array.from(next));
    };

    const toggleGroup = (group: PermissionGroup) => {
        const names = group.items.map((i) => i.name);
        const allSelected = names.every((n) => selectedPermSet.has(n));
        const next = new Set(form.data.permissions);
        if (allSelected) {
            names.forEach((n) => next.delete(n));
        } else {
            names.forEach((n) => next.add(n));
        }
        form.setData('permissions', Array.from(next));
    };

    const toggleAllPermissions = () => {
        if (form.data.permissions.length === allPermissions.length) {
            form.setData('permissions', []);
        } else {
            form.setData('permissions', [...allPermissions]);
        }
    };

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/roles',
            { search, per_page: filters.per_page, ...overrides },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const openCreate = () => {
        setEditing(null);
        setPermSearch('');
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: RoleRow) => {
        setEditing(row);
        setPermSearch('');
        form.setData({
            name: row.name,
            guard_name: row.guard_name || 'web',
            permissions: row.permissions ?? [],
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/roles/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/roles', {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const handleDelete = async (row: RoleRow) => {
        if (!(await confirmAction(`Hapus role "${row.name}"?`))) return;
        router.delete(`/roles/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} role yang dipilih?`))) return;
        router.post(
            '/roles/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const deletableRows = records.data.filter((r) => r.name !== 'super_admin');
    const allChecked = deletableRows.length > 0 && deletableRows.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="Roles & Permissions">
            <Head title="Roles & Hak Akses" />

            <div className="space-y-4">
                <div className="arcade-card">
                    {/* Card Header */}
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">Roles &amp; Hak Akses</h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Kelola peran (role) dan matriks izin akses (permissions) untuk setiap modul SuperNOC.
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
                                Tambah Role
                            </button>
                        </div>
                    </div>

                    {/* Search Toolbar */}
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
                                    placeholder="Cari nama role..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                Cari
                            </button>
                            {filters.search && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        applyFilters({ search: '' });
                                    }}
                                    className="arcade-btn-ghost h-9 px-3 rounded-[10px] text-xs text-rose-600 inline-flex items-center gap-1"
                                >
                                    <X className="h-3.5 w-3.5" />
                                    Reset
                                </button>
                            )}
                        </form>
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
                                                setSelectedIds(allChecked ? [] : deletableRows.map((r) => r.id))
                                            }
                                            className="rounded border-[#d9dadc] text-[#2142e7]"
                                        />
                                    </th>
                                    <th className="px-3 py-3 text-center font-semibold">Nama Role</th>
                                    <th className="px-3 py-3 text-center font-semibold">Guard</th>
                                    <th className="px-3 py-3 text-center font-semibold">Permissions</th>
                                    <th className="px-3 py-3 text-center font-semibold">Pengguna</th>
                                    <th className="px-3 py-3 text-center font-semibold">Terakhir Diubah</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada role terdaftar.
                                        </td>
                                    </tr>
                                ) : (
                                    records.data.map((row) => (
                                        <tr key={row.id} className="hover:bg-[#f9fafb] transition-colors">
                                            <td className="px-4 py-3 text-center">
                                                <input
                                                    type="checkbox"
                                                    disabled={row.name === 'super_admin'}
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
                                            <td className="px-3 py-3 text-center">
                                                <div className="inline-flex items-center justify-center gap-1.5 font-semibold text-[#111827]">
                                                    <Shield className="h-3.5 w-3.5 text-[#2142e7]" />
                                                    <span>{formatLabel(row.name)}</span>
                                                </div>
                                                <div className="font-mono text-[10px] text-[#70747d]">{row.name}</div>
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <span className="inline-flex rounded-md bg-[#f3f4f6] px-2 py-0.5 font-mono text-[11px] text-[#374151]">
                                                    {row.guard_name}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <span className="inline-flex rounded-full bg-[#2142e7]/10 text-[#2142e7] px-2.5 py-0.5 font-mono text-[11px] font-semibold">
                                                    {row.permissions_count}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[#374151]">
                                                {row.users_count}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[11px] text-[#70747d] whitespace-nowrap">
                                                {formatDateTime(row.updated_at)}
                                            </td>
                                            <td className="px-4 py-3 text-center">
                                                <div className="inline-flex items-center justify-center gap-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEdit(row)}
                                                        title="Edit Role & Permissions"
                                                        className="rounded-lg p-1.5 text-[#4b5563] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
                                                    </button>
                                                    {row.name !== 'super_admin' && (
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
                title={editing ? `Edit Role: ${formatLabel(editing.name)}` : 'Tambah Role Baru'}
                subtitle="Tentukan nama role dan pilih hak akses (permissions) per modul"
                maxWidth="2xl"
                footer={
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className="text-xs text-[#70747d]">
                            Terpilih: <strong className="text-[#111827]">{form.data.permissions.length}</strong> / {allPermissions.length} permissions
                        </span>
                        <div className="flex items-center gap-2">
                            <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost h-9 px-4 text-xs">
                                Batal
                            </button>
                            <button
                                type="submit"
                                form="role-form"
                                disabled={form.processing}
                                className="arcade-btn-primary h-9 px-4 text-xs"
                            >
                                {form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Buat Role'}
                            </button>
                        </div>
                    </div>
                }
            >
                <form id="role-form" onSubmit={submitForm} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <ShieldCheck className="h-4 w-4 text-[#2142e7]" />
                            <span>Identitas Role</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Role *</label>
                                <input
                                    type="text"
                                    required
                                    disabled={editing?.name === 'super_admin'}
                                    value={form.data.name}
                                    onChange={(e) => form.setData('name', e.target.value)}
                                    placeholder="Contoh: noc_staff, admin_finance"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7] disabled:opacity-60"
                                />
                                {form.errors.name && <p className="mt-1 text-[11px] text-rose-600">{form.errors.name}</p>}
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Guard</label>
                                <Select
                                    searchable={false}
                                    value={form.data.guard_name}
                                    onChange={(v) => form.setData('guard_name', v)}
                                    options={[
                                        { value: 'web', label: 'web' },
                                        { value: 'api', label: 'api' },
                                    ]}
                                />
                            </div>
                        </div>
                    </div>

                    {/* Permissions Matrix */}
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                                <Key className="h-4 w-4 text-[#2142e7]" />
                                <span>Matriks Permissions ({permissionGroups.length} Modul)</span>
                            </div>
                            <div className="flex items-center gap-2">
                                <div className="relative w-48">
                                    <Search className="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-[#70747d]" />
                                    <input
                                        type="text"
                                        value={permSearch}
                                        onChange={(e) => setPermSearch(e.target.value)}
                                        placeholder="Cari modul..."
                                        className="h-8 w-full rounded-[8px] border border-[#e5e7eb] bg-white pl-8 pr-2.5 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                    />
                                </div>
                                <button
                                    type="button"
                                    onClick={toggleAllPermissions}
                                    className="arcade-btn-ghost h-8 px-2.5 text-[11px] inline-flex items-center gap-1"
                                >
                                    <CheckCircle2 className="h-3.5 w-3.5 text-[#2142e7]" />
                                    {form.data.permissions.length === allPermissions.length
                                        ? 'Kosongkan Semua'
                                        : 'Pilih Semua'}
                                </button>
                            </div>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-[380px] overflow-y-auto pr-1">
                            {filteredGroups.map((group) => {
                                const selectedCount = group.items.filter((it) => selectedPermSet.has(it.name)).length;
                                const allGroupSelected = selectedCount === group.items.length;

                                return (
                                    <div
                                        key={group.resource}
                                        className="rounded-[12px] border border-[#e5e7eb] bg-white p-3 space-y-2"
                                    >
                                        <div className="flex items-center justify-between gap-2 pb-2 border-b border-[#e5e7eb]">
                                            <div className="text-xs font-semibold text-[#111827] truncate">
                                                {group.label}
                                                <span className="ml-1.5 font-mono text-[10px] font-normal text-[#70747d]">
                                                    ({selectedCount}/{group.items.length})
                                                </span>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => toggleGroup(group)}
                                                className="text-[11px] font-semibold text-[#2142e7] hover:underline shrink-0"
                                            >
                                                {allGroupSelected ? 'Batal Semua' : 'Pilih Semua'}
                                            </button>
                                        </div>

                                        <div className="grid grid-cols-2 gap-1.5">
                                            {group.items.map((it) => (
                                                <label
                                                    key={it.name}
                                                    className="flex items-center gap-1.5 text-[11px] text-[#374151] cursor-pointer select-none"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        checked={selectedPermSet.has(it.name)}
                                                        onChange={() => togglePermission(it.name)}
                                                        className="rounded border-[#d9dadc] text-[#2142e7]"
                                                    />
                                                    <span className="truncate">{formatLabel(it.action)}</span>
                                                </label>
                                            ))}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
