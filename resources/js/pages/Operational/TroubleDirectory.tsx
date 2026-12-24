import { Head, router, useForm } from '@inertiajs/react';
import { useState, type ChangeEvent, type FormEvent } from 'react';
import { toast } from 'sonner';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    AlertCircle,
    ArrowUpRight,
    Building2,
    CableLink,
    Camera,
    Check,
    Copy,
    Eye,
    FileText,
    Global,
    Mail,
    MessageSquare,
    Pencil,
    Plus,
    Search,
    Trash2,
    X,
} from '@/components/icons';
import Modal from '@/components/Modal';
import AppLayout from '@/layouts/AppLayout';

interface ContactItem {
    value: string;
    name: string | null;
    title: string | null;
}

interface ProcedureItem {
    id: string;
    company_id: string;
    sort_order: number;
    title: string;
    description: string | null;
    image_path: string | null;
    image_url: string | null;
}

interface TroubleCompanyItem {
    id: string;
    category: string;
    category_label: string;
    category_color: string;
    name: string;
    group_name: string | null;
    contacts: {
        phone: ContactItem[];
        email: ContactItem[];
        portal: ContactItem[];
    };
    contacts_count: number;
    procedures: ProcedureItem[];
    procedures_count: number;
    updated_at: string | null;
}

interface CategorySummary {
    value: string;
    label: string;
    description: string;
    color: string;
    count: number;
}

interface Props {
    companies: TroubleCompanyItem[];
    categories: CategorySummary[];
    totalCompanies: number;
    filters: {
        category: string;
        search: string;
    };
}

type ContactType = 'phone' | 'email' | 'portal';

interface ContactDraft {
    value: string;
    name: string;
    title: string;
}

const CATEGORY_BADGE_CLASSES: Record<string, string> = {
    info: 'bg-sky-50 text-sky-700 border-sky-200',
    success: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    warning: 'bg-amber-50 text-amber-700 border-amber-200',
    danger: 'bg-rose-50 text-rose-700 border-rose-200',
    primary: 'bg-indigo-50 text-indigo-700 border-indigo-200',
};

const EMPTY_CONTACT: ContactDraft = { value: '', name: '', title: '' };

function normalizeContactDrafts(items: ContactItem[]): ContactDraft[] {
    if (items.length === 0) return [{ ...EMPTY_CONTACT }];
    return items.map((item) => ({
        value: item.value ?? '',
        name: item.name ?? '',
        title: item.title ?? '',
    }));
}

function normalizeUrl(raw: string): string {
    const trimmed = raw.trim();
    if (/^https?:\/\//i.test(trimmed)) return trimmed;
    return `https://${trimmed}`;
}

export default function TroubleDirectory({ companies, categories, totalCompanies, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [copiedKey, setCopiedKey] = useState<string | null>(null);

    // Detail & SOP Modal (tracked by ID so Inertia reload updates procedures live)
    const [detailCompanyId, setDetailCompanyId] = useState<string | null>(null);
    const detailCompany = detailCompanyId ? companies.find((c) => c.id === detailCompanyId) ?? null : null;

    // Image lightbox
    const [previewImage, setPreviewImage] = useState<{ url: string; title: string } | null>(null);

    // Company Create/Edit Modal
    const [companyModalOpen, setCompanyModalOpen] = useState(false);
    const [editingCompany, setEditingCompany] = useState<TroubleCompanyItem | null>(null);
    const companyForm = useForm<{
        category: string;
        name: string;
        group_name: string;
        contacts: Record<ContactType, ContactDraft[]>;
    }>({
        category: filters.category || (categories[0]?.value ?? 'IP_TRANSIT'),
        name: '',
        group_name: '',
        contacts: {
            phone: [{ ...EMPTY_CONTACT }],
            email: [{ ...EMPTY_CONTACT }],
            portal: [{ ...EMPTY_CONTACT }],
        },
    });

    // Procedure Create/Edit Modal
    const [procedureModalOpen, setProcedureModalOpen] = useState(false);
    const [procedureCompany, setProcedureCompany] = useState<TroubleCompanyItem | null>(null);
    const [editingProcedure, setEditingProcedure] = useState<ProcedureItem | null>(null);
    const [procedureImagePreview, setProcedureImagePreview] = useState<string | null>(null);
    const procedureForm = useForm<{
        sort_order: number | string;
        title: string;
        description: string;
        image: File | null;
        remove_image: boolean;
    }>({
        sort_order: 1,
        title: '',
        description: '',
        image: null,
        remove_image: false,
    });

    const copyText = async (value: string, key: string) => {
        try {
            await navigator.clipboard.writeText(value);
            setCopiedKey(key);
            toast.success('Disalin ke clipboard.');
            window.setTimeout(() => setCopiedKey((prev) => (prev === key ? null : prev)), 1500);
        } catch {
            toast.error('Gagal menyalin teks.');
        }
    };

    const applyFilter = (nextCategory: string, nextSearch: string) => {
        const params: Record<string, string> = {};
        if (nextCategory) params.category = nextCategory;
        if (nextSearch.trim()) params.search = nextSearch.trim();
        router.get('/trouble-directory', params, { preserveState: true, replace: true });
    };

    const handleSearchSubmit = (e: FormEvent) => {
        e.preventDefault();
        applyFilter(filters.category, search);
    };

    const openCreateCompany = () => {
        setEditingCompany(null);
        companyForm.clearErrors();
        companyForm.setData({
            category: filters.category || (categories[0]?.value ?? 'IP_TRANSIT'),
            name: '',
            group_name: '',
            contacts: {
                phone: [{ ...EMPTY_CONTACT }],
                email: [{ ...EMPTY_CONTACT }],
                portal: [{ ...EMPTY_CONTACT }],
            },
        });
        setCompanyModalOpen(true);
    };

    const openEditCompany = (company: TroubleCompanyItem) => {
        setEditingCompany(company);
        companyForm.clearErrors();
        companyForm.setData({
            category: company.category,
            name: company.name,
            group_name: company.group_name ?? '',
            contacts: {
                phone: normalizeContactDrafts(company.contacts.phone),
                email: normalizeContactDrafts(company.contacts.email),
                portal: normalizeContactDrafts(company.contacts.portal),
            },
        });
        setCompanyModalOpen(true);
    };

    const submitCompany = (e: FormEvent) => {
        e.preventDefault();
        if (editingCompany) {
            companyForm.put(`/trouble-directory/companies/${editingCompany.id}`, {
                preserveScroll: true,
                onSuccess: () => setCompanyModalOpen(false),
            });
        } else {
            companyForm.post('/trouble-directory/companies', {
                preserveScroll: true,
                onSuccess: () => setCompanyModalOpen(false),
            });
        }
    };

    const deleteCompany = async (company: TroubleCompanyItem) => {
        if (!(await confirmAction(`Hapus "${company.name}" beserta seluruh kontak dan SOP-nya?`))) return;
        router.delete(`/trouble-directory/companies/${company.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                if (detailCompanyId === company.id) setDetailCompanyId(null);
            },
        });
    };

    const updateContactRow = (type: ContactType, index: number, field: keyof ContactDraft, value: string) => {
        const nextList = companyForm.data.contacts[type].map((row, i) =>
            i === index ? { ...row, [field]: value } : row,
        );
        companyForm.setData('contacts', { ...companyForm.data.contacts, [type]: nextList });
    };

    const addContactRow = (type: ContactType) => {
        companyForm.setData('contacts', {
            ...companyForm.data.contacts,
            [type]: [...companyForm.data.contacts[type], { ...EMPTY_CONTACT }],
        });
    };

    const removeContactRow = (type: ContactType, index: number) => {
        const filtered = companyForm.data.contacts[type].filter((_, i) => i !== index);
        companyForm.setData('contacts', {
            ...companyForm.data.contacts,
            [type]: filtered.length > 0 ? filtered : [{ ...EMPTY_CONTACT }],
        });
    };

    const openCreateProcedure = (company: TroubleCompanyItem) => {
        setProcedureCompany(company);
        setEditingProcedure(null);
        setProcedureImagePreview(null);
        procedureForm.clearErrors();
        const nextOrder =
            company.procedures.length > 0
                ? Math.max(...company.procedures.map((p) => p.sort_order)) + 1
                : 1;
        procedureForm.setData({
            sort_order: nextOrder,
            title: '',
            description: '',
            image: null,
            remove_image: false,
        });
        setProcedureModalOpen(true);
    };

    const openEditProcedure = (company: TroubleCompanyItem, procedure: ProcedureItem) => {
        setProcedureCompany(company);
        setEditingProcedure(procedure);
        setProcedureImagePreview(procedure.image_url);
        procedureForm.clearErrors();
        procedureForm.setData({
            sort_order: procedure.sort_order,
            title: procedure.title,
            description: procedure.description ?? '',
            image: null,
            remove_image: false,
        });
        setProcedureModalOpen(true);
    };

    const handleProcedureImageChange = (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0] ?? null;
        procedureForm.setData((prev) => ({
            ...prev,
            image: file,
            remove_image: false,
        }));
        if (file) {
            setProcedureImagePreview(URL.createObjectURL(file));
        }
    };

    const submitProcedure = (e: FormEvent) => {
        e.preventDefault();
        if (!procedureCompany) return;

        if (editingProcedure) {
            procedureForm.post(`/trouble-directory/procedures/${editingProcedure.id}`, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => setProcedureModalOpen(false),
            });
        } else {
            procedureForm.post(`/trouble-directory/companies/${procedureCompany.id}/procedures`, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => setProcedureModalOpen(false),
            });
        }
    };

    const deleteProcedure = async (procedure: ProcedureItem) => {
        if (!(await confirmAction(`Hapus langkah SOP "${procedure.title}"?`))) return;
        router.delete(`/trouble-directory/procedures/${procedure.id}`, {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout title="Eskalasi & SOP Gangguan">
            <Head title="Eskalasi & SOP Gangguan" />

            <div className="space-y-4">
                {/* Main Header & Filter Card */}
                <div className="arcade-card">
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827] tracking-[-0.015em]">
                                Direktori Eskalasi & SOP Gangguan
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Kontak eskalasi NOC vendor/upstream (IP Transit, IPLC, Metro, CDN, IX) beserta langkah prosedur penanganan gangguan.
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={openCreateCompany}
                            className="inline-flex items-center justify-center gap-1.5 arcade-btn-primary h-9 px-4 text-xs shrink-0"
                        >
                            <Plus className="h-4 w-4" />
                            Tambah Vendor / Partner
                        </button>
                    </div>

                    {/* Category Filter Pills */}
                    <div className="px-5 py-3 border-b border-[#e5e7eb] flex flex-wrap items-center gap-2 bg-[#f9fafb]/40">
                        <button
                            type="button"
                            onClick={() => applyFilter('', search)}
                            className={`inline-flex items-center gap-1.5 rounded-[10px] px-3 py-1.5 text-xs font-medium border transition-colors ${
                                filters.category === ''
                                    ? 'bg-[#2142e7] text-white border-[#2142e7]'
                                    : 'bg-white text-[#4b5563] border-[#e5e7eb] hover:bg-[#f3f4f6]'
                            }`}
                        >
                            <span>Semua</span>
                            <span
                                className={`rounded-full px-1.5 py-0.5 text-[10px] font-semibold ${
                                    filters.category === ''
                                        ? 'bg-white/20 text-white'
                                        : 'bg-[#f3f4f6] text-[#4b5563]'
                                }`}
                            >
                                {totalCompanies}
                            </span>
                        </button>

                        {categories.map((cat) => {
                            const active = filters.category === cat.value;
                            return (
                                <button
                                    key={cat.value}
                                    type="button"
                                    onClick={() => applyFilter(cat.value, search)}
                                    className={`inline-flex items-center gap-1.5 rounded-[10px] px-3 py-1.5 text-xs font-medium border transition-colors ${
                                        active
                                            ? 'bg-[#2142e7] text-white border-[#2142e7]'
                                            : 'bg-white text-[#4b5563] border-[#e5e7eb] hover:bg-[#f3f4f6]'
                                    }`}
                                >
                                    <span>{cat.label}</span>
                                    <span
                                        className={`rounded-full px-1.5 py-0.5 text-[10px] font-semibold ${
                                            active
                                                ? 'bg-white/20 text-white'
                                                : 'bg-[#f3f4f6] text-[#4b5563]'
                                        }`}
                                    >
                                        {cat.count}
                                    </span>
                                </button>
                            );
                        })}
                    </div>

                    {/* Search Bar */}
                    <div className="px-5 py-3.5 bg-[#f9fafb]/60 rounded-b-[16px] flex flex-wrap items-center justify-between gap-2.5">
                        <form onSubmit={handleSearchSubmit} className="flex items-center gap-2 w-full sm:flex-1 sm:min-w-[240px] sm:max-w-lg">
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-[#70747d]" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Cari vendor, grup eskalasi, PIC, telepon, email, atau judul SOP..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-4 text-xs shrink-0">
                                Cari
                            </button>
                        </form>
                        {(filters.search || filters.category) && (
                            <button
                                type="button"
                                onClick={() => {
                                    setSearch('');
                                    applyFilter('', '');
                                }}
                                className="h-9 px-3 rounded-[10px] text-xs font-medium text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                            >
                                Reset Filter
                            </button>
                        )}
                    </div>
                </div>

                {/* Directory Cards */}
                {companies.length === 0 ? (
                    <div className="arcade-card px-6 py-12 text-center">
                        <AlertCircle className="mx-auto h-10 w-10 text-[#9ca3af]" />
                        <h3 className="mt-3 text-sm font-semibold text-[#111827]">
                            Belum ada data direktori eskalasi
                        </h3>
                        <p className="mt-1 text-xs text-[#70747d]">
                            Tambahkan vendor/upstream beserta kontak NOC dan langkah SOP agar tim dapat merespons gangguan lebih cepat.
                        </p>
                        <button
                            type="button"
                            onClick={openCreateCompany}
                            className="mt-4 inline-flex items-center gap-1.5 arcade-btn-primary h-9 px-4 text-xs"
                        >
                            <Plus className="h-4 w-4" />
                            Tambah Vendor / Partner Pertama
                        </button>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        {companies.map((company) => {
                            const badgeClass =
                                CATEGORY_BADGE_CLASSES[company.category_color] ?? CATEGORY_BADGE_CLASSES.primary;
                            const firstPhone = company.contacts.phone[0];
                            const firstEmail = company.contacts.email[0];
                            const firstPortal = company.contacts.portal[0];

                            return (
                                <div
                                    key={company.id}
                                    className="arcade-card flex flex-col justify-between transition-shadow hover:shadow-md"
                                >
                                    <div className="p-5 space-y-3.5">
                                        {/* Card Header */}
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="min-w-0">
                                                <span
                                                    className={`inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold tracking-wide ${badgeClass}`}
                                                >
                                                    {company.category_label}
                                                </span>
                                                <h3 className="mt-2 text-sm font-bold text-[#111827] truncate">
                                                    {company.name}
                                                </h3>
                                            </div>
                                            <div className="flex items-center gap-1 shrink-0">
                                                <button
                                                    type="button"
                                                    onClick={() => openEditCompany(company)}
                                                    title="Edit Vendor & Kontak"
                                                    className="rounded-[8px] p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                >
                                                    <Pencil className="h-3.5 w-3.5" />
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => deleteCompany(company)}
                                                    title="Hapus Vendor"
                                                    className="rounded-[8px] p-1.5 text-[#70747d] hover:bg-rose-50 hover:text-rose-600"
                                                >
                                                    <Trash2 className="h-3.5 w-3.5" />
                                                </button>
                                            </div>
                                        </div>

                                        {/* Escalation Group */}
                                        {company.group_name && (
                                            <div className="flex items-center justify-between gap-2 rounded-[10px] border border-[#e5e7eb] bg-[#f9fafb] px-3 py-2">
                                                <div className="flex items-center gap-2 min-w-0">
                                                    <MessageSquare className="h-3.5 w-3.5 text-emerald-600 shrink-0" />
                                                    <span className="text-xs font-medium text-[#111827] truncate">
                                                        {company.group_name}
                                                    </span>
                                                </div>
                                                <button
                                                    type="button"
                                                    onClick={() => copyText(company.group_name!, `grp-${company.id}`)}
                                                    className="shrink-0 text-[#70747d] hover:text-[#2142e7]"
                                                    title="Salin nama grup"
                                                >
                                                    {copiedKey === `grp-${company.id}` ? (
                                                        <Check className="h-3.5 w-3.5 text-emerald-600" />
                                                    ) : (
                                                        <Copy className="h-3.5 w-3.5" />
                                                    )}
                                                </button>
                                            </div>
                                        )}

                                        {/* Quick Contact Preview */}
                                        <div className="space-y-2 text-xs">
                                            {firstPhone && (
                                                <div className="flex items-center justify-between gap-2">
                                                    <div className="flex items-center gap-2 min-w-0 text-[#4b5563]">
                                                        <Building2 className="h-3.5 w-3.5 text-[#70747d] shrink-0" />
                                                        <span className="truncate font-mono text-[11px] text-[#111827]">
                                                            {firstPhone.value}
                                                        </span>
                                                        {company.contacts.phone.length > 1 && (
                                                            <span className="shrink-0 rounded bg-[#f3f4f6] px-1.5 py-0.5 text-[10px] text-[#4b5563]">
                                                                +{company.contacts.phone.length - 1}
                                                            </span>
                                                        )}
                                                    </div>
                                                    <button
                                                        type="button"
                                                        onClick={() => copyText(firstPhone.value, `ph-${company.id}`)}
                                                        className="shrink-0 text-[#70747d] hover:text-[#2142e7]"
                                                        title="Salin nomor"
                                                    >
                                                        {copiedKey === `ph-${company.id}` ? (
                                                            <Check className="h-3.5 w-3.5 text-emerald-600" />
                                                        ) : (
                                                            <Copy className="h-3.5 w-3.5" />
                                                        )}
                                                    </button>
                                                </div>
                                            )}

                                            {firstEmail && (
                                                <div className="flex items-center justify-between gap-2">
                                                    <div className="flex items-center gap-2 min-w-0 text-[#4b5563]">
                                                        <Mail className="h-3.5 w-3.5 text-[#70747d] shrink-0" />
                                                        <span className="truncate text-[#111827]">{firstEmail.value}</span>
                                                        {company.contacts.email.length > 1 && (
                                                            <span className="shrink-0 rounded bg-[#f3f4f6] px-1.5 py-0.5 text-[10px] text-[#4b5563]">
                                                                +{company.contacts.email.length - 1}
                                                            </span>
                                                        )}
                                                    </div>
                                                    <button
                                                        type="button"
                                                        onClick={() => copyText(firstEmail.value, `em-${company.id}`)}
                                                        className="shrink-0 text-[#70747d] hover:text-[#2142e7]"
                                                        title="Salin email"
                                                    >
                                                        {copiedKey === `em-${company.id}` ? (
                                                            <Check className="h-3.5 w-3.5 text-emerald-600" />
                                                        ) : (
                                                            <Copy className="h-3.5 w-3.5" />
                                                        )}
                                                    </button>
                                                </div>
                                            )}

                                            {firstPortal && (
                                                <div className="flex items-center justify-between gap-2">
                                                    <div className="flex items-center gap-2 min-w-0 text-[#4b5563]">
                                                        <Global className="h-3.5 w-3.5 text-[#70747d] shrink-0" />
                                                        <a
                                                            href={normalizeUrl(firstPortal.value)}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            className="truncate text-[#2142e7] hover:underline"
                                                        >
                                                            {firstPortal.value}
                                                        </a>
                                                    </div>
                                                    <ArrowUpRight className="h-3.5 w-3.5 text-[#70747d] shrink-0" />
                                                </div>
                                            )}

                                            {company.contacts_count === 0 && (
                                                <p className="text-[11px] italic text-[#9ca3af]">
                                                    Belum ada kontak terdaftar.
                                                </p>
                                            )}
                                        </div>
                                    </div>

                                    {/* Card Footer */}
                                    <div className="px-5 py-3 border-t border-[#e5e7eb] bg-[#f9fafb]/50 rounded-b-[16px] flex items-center justify-between gap-2">
                                        <div className="flex items-center gap-3 text-[11px] text-[#70747d]">
                                            <span className="inline-flex items-center gap-1">
                                                <FileText className="h-3.5 w-3.5" />
                                                {company.procedures_count} Langkah SOP
                                            </span>
                                            <span>•</span>
                                            <span>{company.contacts_count} Kontak</span>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => setDetailCompanyId(company.id)}
                                            className="inline-flex items-center gap-1 rounded-[8px] border border-[#e5e7eb] bg-white px-2.5 py-1.5 text-xs font-medium text-[#111827] hover:border-[#2142e7] hover:text-[#2142e7] transition-colors"
                                        >
                                            <Eye className="h-3.5 w-3.5" />
                                            Detail & SOP
                                        </button>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>

            {/* Detail & SOP Modal */}
            <Modal
                open={detailCompany !== null}
                onClose={() => setDetailCompanyId(null)}
                title={detailCompany?.name ?? ''}
                subtitle={
                    detailCompany?.group_name
                        ? `Grup Eskalasi: ${detailCompany.group_name}`
                        : 'Detail kontak eskalasi dan prosedur penanganan gangguan'
                }
                headerBadge={
                    detailCompany && (
                        <span
                            className={`inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                                CATEGORY_BADGE_CLASSES[detailCompany.category_color] ?? CATEGORY_BADGE_CLASSES.primary
                            }`}
                        >
                            {detailCompany.category_label}
                        </span>
                    )
                }
                maxWidth="2xl"
                footer={
                    detailCompany && (
                        <>
                            <button
                                type="button"
                                onClick={() => openEditCompany(detailCompany)}
                                className="inline-flex items-center gap-1.5 rounded-[10px] border border-[#e5e7eb] bg-white px-3.5 py-2 text-xs font-medium text-[#111827] hover:bg-[#f3f4f6]"
                            >
                                <Pencil className="h-3.5 w-3.5" />
                                Edit Kontak Vendor
                            </button>
                            <button
                                type="button"
                                onClick={() => openCreateProcedure(detailCompany)}
                                className="inline-flex items-center gap-1.5 arcade-btn-primary h-9 px-4 text-xs"
                            >
                                <Plus className="h-4 w-4" />
                                Tambah Langkah SOP
                            </button>
                        </>
                    )
                }
            >
                {detailCompany && (
                    <div className="space-y-6">
                        {/* Section 1: Contacts */}
                        <div className="space-y-3">
                            <h4 className="text-xs font-bold uppercase tracking-wider text-[#70747d]">
                                Kontak Eskalasi
                            </h4>

                            <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <ContactGroupCard
                                    title="Telepon / WhatsApp"
                                    items={detailCompany.contacts.phone}
                                    type="phone"
                                    copiedKey={copiedKey}
                                    onCopy={copyText}
                                />
                                <ContactGroupCard
                                    title="Email NOC"
                                    items={detailCompany.contacts.email}
                                    type="email"
                                    copiedKey={copiedKey}
                                    onCopy={copyText}
                                />
                                <ContactGroupCard
                                    title="Portal Tiket"
                                    items={detailCompany.contacts.portal}
                                    type="portal"
                                    copiedKey={copiedKey}
                                    onCopy={copyText}
                                />
                            </div>
                        </div>

                        {/* Section 2: SOP Steps */}
                        <div className="space-y-3">
                            <div className="flex items-center justify-between">
                                <h4 className="text-xs font-bold uppercase tracking-wider text-[#70747d]">
                                    Prosedur Penanganan Gangguan ({detailCompany.procedures.length} Langkah)
                                </h4>
                            </div>

                            {detailCompany.procedures.length === 0 ? (
                                <div className="rounded-[12px] border border-dashed border-[#d1d5db] bg-white px-5 py-8 text-center">
                                    <FileText className="mx-auto h-8 w-8 text-[#9ca3af]" />
                                    <p className="mt-2 text-xs font-medium text-[#4b5563]">
                                        Belum ada langkah SOP untuk {detailCompany.name}.
                                    </p>
                                    <button
                                        type="button"
                                        onClick={() => openCreateProcedure(detailCompany)}
                                        className="mt-3 inline-flex items-center gap-1.5 arcade-btn-primary h-8 px-3 text-xs"
                                    >
                                        <Plus className="h-3.5 w-3.5" />
                                        Tambah Langkah Pertama
                                    </button>
                                </div>
                            ) : (
                                <ol className="space-y-3">
                                    {detailCompany.procedures.map((proc, index) => (
                                        <li
                                            key={proc.id}
                                            className="rounded-[12px] border border-[#e5e7eb] bg-white p-4 space-y-2.5"
                                        >
                                            <div className="flex items-start justify-between gap-3">
                                                <div className="flex items-start gap-2.5 min-w-0">
                                                    <span className="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#2142e7]/10 text-xs font-bold text-[#2142e7]">
                                                        {proc.sort_order || index + 1}
                                                    </span>
                                                    <h5 className="text-sm font-semibold text-[#111827] leading-6">
                                                        {proc.title}
                                                    </h5>
                                                </div>
                                                <div className="flex items-center gap-1 shrink-0">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEditProcedure(detailCompany, proc)}
                                                        title="Edit Langkah SOP"
                                                        className="rounded-[8px] p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => deleteProcedure(proc)}
                                                        title="Hapus Langkah SOP"
                                                        className="rounded-[8px] p-1.5 text-[#70747d] hover:bg-rose-50 hover:text-rose-600"
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            </div>

                                            {proc.description && (
                                                <p className="pl-8 text-xs text-[#4b5563] whitespace-pre-line leading-relaxed">
                                                    {proc.description}
                                                </p>
                                            )}

                                            {proc.image_url && (
                                                <div className="pl-8 pt-1">
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            setPreviewImage({ url: proc.image_url!, title: proc.title })
                                                        }
                                                        className="group relative inline-block overflow-hidden rounded-[10px] border border-[#e5e7eb]"
                                                    >
                                                        <img
                                                            src={proc.image_url}
                                                            alt={proc.title}
                                                            className="max-h-52 w-auto object-contain bg-[#f9fafb]"
                                                        />
                                                        <span className="absolute bottom-2 right-2 rounded bg-black/65 px-2 py-0.5 text-[10px] font-medium text-white opacity-90 group-hover:opacity-100">
                                                            Perbesar
                                                        </span>
                                                    </button>
                                                </div>
                                            )}
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </div>
                    </div>
                )}
            </Modal>

            {/* Company Create / Edit Modal */}
            <Modal
                open={companyModalOpen}
                onClose={() => setCompanyModalOpen(false)}
                title={editingCompany ? 'Edit Vendor & Kontak Eskalasi' : 'Tambah Vendor / Partner'}
                subtitle="Kelola kategori layanan, nama grup eskalasi, serta daftar telepon, email, dan portal tiket."
                maxWidth="2xl"
                footer={
                    <>
                        <button
                            type="button"
                            onClick={() => setCompanyModalOpen(false)}
                            className="h-9 rounded-[10px] border border-[#e5e7eb] bg-white px-4 text-xs font-medium text-[#4b5563] hover:bg-[#f3f4f6]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="trouble-company-form"
                            disabled={companyForm.processing}
                            className="arcade-btn-primary h-9 px-5 text-xs disabled:opacity-60"
                        >
                            {companyForm.processing ? 'Menyimpan...' : editingCompany ? 'Simpan Perubahan' : 'Simpan Data'}
                        </button>
                    </>
                }
            >
                <form id="trouble-company-form" onSubmit={submitCompany} className="space-y-5">
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label className="block text-xs font-semibold text-[#374151] mb-1">
                                Kategori Layanan <span className="text-rose-500">*</span>
                            </label>
                            <select
                                value={companyForm.data.category}
                                onChange={(e) => companyForm.setData('category', e.target.value)}
                                className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                required
                            >
                                {categories.map((cat) => (
                                    <option key={cat.value} value={cat.value}>
                                        {cat.label}
                                    </option>
                                ))}
                            </select>
                            {companyForm.errors.category && (
                                <p className="mt-1 text-[11px] text-rose-600">{companyForm.errors.category}</p>
                            )}
                        </div>

                        <div>
                            <label className="block text-xs font-semibold text-[#374151] mb-1">
                                Nama Vendor / Partner <span className="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                value={companyForm.data.name}
                                onChange={(e) => companyForm.setData('name', e.target.value)}
                                placeholder="Contoh: Telkom, Moratel, Indosat..."
                                className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                required
                            />
                            {companyForm.errors.name && (
                                <p className="mt-1 text-[11px] text-rose-600">{companyForm.errors.name}</p>
                            )}
                        </div>

                        <div>
                            <label className="block text-xs font-semibold text-[#374151] mb-1">
                                Nama Grup Eskalasi (WA/Telegram)
                            </label>
                            <input
                                type="text"
                                value={companyForm.data.group_name}
                                onChange={(e) => companyForm.setData('group_name', e.target.value)}
                                placeholder="Contoh: NOC GMDP x Vendor"
                                className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                            />
                        </div>
                    </div>

                    <ContactRepeater
                        label="Telepon / WhatsApp"
                        placeholder="0812xxxx / (021) xxxx"
                        rows={companyForm.data.contacts.phone}
                        onAdd={() => addContactRow('phone')}
                        onChange={(idx, field, val) => updateContactRow('phone', idx, field, val)}
                        onRemove={(idx) => removeContactRow('phone', idx)}
                    />

                    <ContactRepeater
                        label="Email Eskalasi"
                        placeholder="noc@vendor.co.id"
                        rows={companyForm.data.contacts.email}
                        onAdd={() => addContactRow('email')}
                        onChange={(idx, field, val) => updateContactRow('email', idx, field, val)}
                        onRemove={(idx) => removeContactRow('email', idx)}
                    />

                    <ContactRepeater
                        label="Portal Tiket / Dashboard"
                        placeholder="https://portal.vendor.co.id"
                        rows={companyForm.data.contacts.portal}
                        onAdd={() => addContactRow('portal')}
                        onChange={(idx, field, val) => updateContactRow('portal', idx, field, val)}
                        onRemove={(idx) => removeContactRow('portal', idx)}
                    />
                </form>
            </Modal>

            {/* Procedure Create / Edit Modal */}
            <Modal
                open={procedureModalOpen}
                onClose={() => setProcedureModalOpen(false)}
                title={editingProcedure ? 'Edit Langkah SOP' : 'Tambah Langkah SOP'}
                subtitle={procedureCompany ? `Vendor: ${procedureCompany.name}` : undefined}
                maxWidth="lg"
                footer={
                    <>
                        <button
                            type="button"
                            onClick={() => setProcedureModalOpen(false)}
                            className="h-9 rounded-[10px] border border-[#e5e7eb] bg-white px-4 text-xs font-medium text-[#4b5563] hover:bg-[#f3f4f6]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="trouble-procedure-form"
                            disabled={procedureForm.processing}
                            className="arcade-btn-primary h-9 px-5 text-xs disabled:opacity-60"
                        >
                            {procedureForm.processing ? 'Menyimpan...' : 'Simpan Langkah'}
                        </button>
                    </>
                }
            >
                <form id="trouble-procedure-form" onSubmit={submitProcedure} className="space-y-4">
                    <div className="grid grid-cols-1 sm:grid-cols-4 gap-3">
                        <div className="sm:col-span-1">
                            <label className="block text-xs font-semibold text-[#374151] mb-1">Urutan</label>
                            <input
                                type="number"
                                min={0}
                                value={procedureForm.data.sort_order}
                                onChange={(e) => procedureForm.setData('sort_order', e.target.value)}
                                className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                            />
                        </div>
                        <div className="sm:col-span-3">
                            <label className="block text-xs font-semibold text-[#374151] mb-1">
                                Judul Langkah <span className="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                value={procedureForm.data.title}
                                onChange={(e) => procedureForm.setData('title', e.target.value)}
                                placeholder="Contoh: Cek status BGP & open tiket ke portal"
                                className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                required
                            />
                            {procedureForm.errors.title && (
                                <p className="mt-1 text-[11px] text-rose-600">{procedureForm.errors.title}</p>
                            )}
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-semibold text-[#374151] mb-1">
                            Deskripsi / Instruksi Detail
                        </label>
                        <textarea
                            rows={5}
                            value={procedureForm.data.description}
                            onChange={(e) => procedureForm.setData('description', e.target.value)}
                            placeholder="Tuliskan perintah pengecekan, format laporan tiket, atau eskalasi yang harus dilakukan..."
                            className="w-full rounded-[10px] border border-[#e5e7eb] bg-white p-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                        />
                    </div>

                    <div>
                        <label className="block text-xs font-semibold text-[#374151] mb-1">
                            Lampiran Gambar / Screenshot (Opsional, maks 4MB)
                        </label>
                        <div className="flex items-center gap-3">
                            <label className="inline-flex cursor-pointer items-center gap-1.5 rounded-[10px] border border-[#e5e7eb] bg-white px-3 py-2 text-xs font-medium text-[#374151] hover:bg-[#f3f4f6]">
                                <Camera className="h-4 w-4 text-[#70747d]" />
                                Pilih Gambar
                                <input
                                    type="file"
                                    accept="image/*"
                                    onChange={handleProcedureImageChange}
                                    className="hidden"
                                />
                            </label>
                            {procedureImagePreview && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setProcedureImagePreview(null);
                                        procedureForm.setData((prev) => ({
                                            ...prev,
                                            image: null,
                                            remove_image: true,
                                        }));
                                    }}
                                    className="text-xs font-medium text-rose-600 hover:underline"
                                >
                                    Hapus Gambar
                                </button>
                            )}
                        </div>
                        {procedureForm.errors.image && (
                            <p className="mt-1 text-[11px] text-rose-600">{procedureForm.errors.image}</p>
                        )}
                        {procedureImagePreview && (
                            <div className="mt-3 rounded-[10px] border border-[#e5e7eb] bg-white p-2 inline-block">
                                <img
                                    src={procedureImagePreview}
                                    alt="Preview SOP"
                                    className="max-h-44 w-auto rounded object-contain"
                                />
                            </div>
                        )}
                    </div>
                </form>
            </Modal>

            {/* Lightbox Preview */}
            {previewImage && (
                <div
                    className="fixed inset-0 z-[60] flex items-center justify-center bg-black/75 p-4"
                    onClick={() => setPreviewImage(null)}
                >
                    <div
                        className="relative max-w-4xl max-h-[90vh] flex flex-col items-center"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <button
                            type="button"
                            onClick={() => setPreviewImage(null)}
                            className="absolute -top-10 right-0 rounded-full bg-white/15 p-1.5 text-white hover:bg-white/25"
                            aria-label="Tutup preview"
                        >
                            <X className="h-5 w-5" />
                        </button>
                        <img
                            src={previewImage.url}
                            alt={previewImage.title}
                            className="max-h-[82vh] w-auto rounded-[12px] bg-white object-contain shadow-2xl"
                        />
                        <p className="mt-2 text-xs font-medium text-white/90">{previewImage.title}</p>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}

function ContactGroupCard({
    title,
    items,
    type,
    copiedKey,
    onCopy,
}: {
    title: string;
    items: ContactItem[];
    type: ContactType;
    copiedKey: string | null;
    onCopy: (value: string, key: string) => void;
}) {
    const Icon = type === 'email' ? Mail : type === 'portal' ? CableLink : Building2;

    return (
        <div className="rounded-[12px] border border-[#e5e7eb] bg-white p-3.5 space-y-2.5">
            <div className="flex items-center gap-1.5 text-xs font-semibold text-[#111827]">
                <Icon className="h-3.5 w-3.5 text-[#2142e7]" />
                <span>{title}</span>
            </div>
            {items.length === 0 ? (
                <p className="text-[11px] italic text-[#9ca3af]">Tidak tersedia</p>
            ) : (
                <ul className="space-y-2">
                    {items.map((item, idx) => {
                        const key = `${type}-${idx}-${item.value}`;
                        return (
                            <li
                                key={key}
                                className="rounded-[8px] border border-[#f3f4f6] bg-[#f9fafb] px-2.5 py-2 text-xs"
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <div className="min-w-0">
                                        {(item.title || item.name) && (
                                            <div className="text-[10px] font-semibold text-[#70747d] truncate">
                                                {[item.title, item.name].filter(Boolean).join(' • ')}
                                            </div>
                                        )}
                                        {type === 'portal' ? (
                                            <a
                                                href={normalizeUrl(item.value)}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="block truncate font-medium text-[#2142e7] hover:underline"
                                            >
                                                {item.value}
                                            </a>
                                        ) : type === 'email' ? (
                                            <a
                                                href={`mailto:${item.value}`}
                                                className="block truncate font-medium text-[#111827] hover:text-[#2142e7]"
                                            >
                                                {item.value}
                                            </a>
                                        ) : (
                                            <span className="block truncate font-mono text-[11px] font-medium text-[#111827]">
                                                {item.value}
                                            </span>
                                        )}
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => onCopy(item.value, key)}
                                        className="shrink-0 text-[#70747d] hover:text-[#2142e7] mt-0.5"
                                        title="Salin"
                                    >
                                        {copiedKey === key ? (
                                            <Check className="h-3.5 w-3.5 text-emerald-600" />
                                        ) : (
                                            <Copy className="h-3.5 w-3.5" />
                                        )}
                                    </button>
                                </div>
                            </li>
                        );
                    })}
                </ul>
            )}
        </div>
    );
}

function ContactRepeater({
    label,
    placeholder,
    rows,
    onAdd,
    onChange,
    onRemove,
}: {
    label: string;
    placeholder: string;
    rows: ContactDraft[];
    onAdd: () => void;
    onChange: (index: number, field: keyof ContactDraft, value: string) => void;
    onRemove: (index: number) => void;
}) {
    return (
        <div className="rounded-[12px] border border-[#e5e7eb] bg-white p-3.5 space-y-2.5">
            <div className="flex items-center justify-between">
                <span className="text-xs font-semibold text-[#111827]">{label}</span>
                <button
                    type="button"
                    onClick={onAdd}
                    className="inline-flex items-center gap-1 rounded-[8px] border border-[#e5e7eb] bg-[#f9fafb] px-2.5 py-1 text-[11px] font-medium text-[#374151] hover:bg-[#f3f4f6]"
                >
                    <Plus className="h-3 w-3" />
                    Tambah Baris
                </button>
            </div>
            <div className="space-y-2">
                {rows.map((row, index) => (
                    <div key={index} className="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                        <input
                            type="text"
                            value={row.title}
                            onChange={(e) => onChange(index, 'title', e.target.value)}
                            placeholder="Level / Label (mis. NOC 24/7)"
                            className="sm:col-span-3 h-8 rounded-[8px] border border-[#e5e7eb] bg-white px-2.5 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                        />
                        <input
                            type="text"
                            value={row.name}
                            onChange={(e) => onChange(index, 'name', e.target.value)}
                            placeholder="Nama PIC (opsional)"
                            className="sm:col-span-3 h-8 rounded-[8px] border border-[#e5e7eb] bg-white px-2.5 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                        />
                        <input
                            type="text"
                            value={row.value}
                            onChange={(e) => onChange(index, 'value', e.target.value)}
                            placeholder={placeholder}
                            className="sm:col-span-5 h-8 rounded-[8px] border border-[#e5e7eb] bg-white px-2.5 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                        />
                        <div className="sm:col-span-1 flex justify-end">
                            <button
                                type="button"
                                onClick={() => onRemove(index)}
                                title="Hapus baris"
                                className="rounded-[8px] p-1.5 text-[#70747d] hover:bg-rose-50 hover:text-rose-600"
                            >
                                <Trash2 className="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}
