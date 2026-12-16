import { useRef, useState, type FormEvent } from 'react';
import { Head, useForm } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import Select from '@/components/Select';
import {
    CheckCircle2,
    Global,
    MessageSquare,
    Settings as SettingsIcon,
    Trash2,
    Upload,
} from '@/components/icons';
import type { BrandingSettings } from '@/types';

interface WaRecipients {
    dc_visit_approval: string;
    metro_reminder: string;
    order_teknisi_tangerang: string;
    order_teknisi_kebumen: string;
    order_teknisi_karanganyar: string;
    order_noc: string;
    order_admin: string;
}

interface DirectoryOption {
    value: string;
    label: string;
}

interface Props {
    settings: BrandingSettings;
    waRecipients: WaRecipients;
    waDirectoryOptions: DirectoryOption[];
}

export default function Settings({ settings, waRecipients, waDirectoryOptions }: Props) {
    const logoInputRef = useRef<HTMLInputElement>(null);
    const faviconInputRef = useRef<HTMLInputElement>(null);

    const [logoPreview, setLogoPreview] = useState<string | null>(settings.logo_url);
    const [faviconPreview, setFaviconPreview] = useState<string | null>(settings.favicon_url);

    const form = useForm<{
        brand_name: string;
        brand_subtitle: string;
        logo: File | null;
        favicon: File | null;
        remove_logo: boolean;
        remove_favicon: boolean;
        wa_dc_visit_approval_to: string;
        wa_metro_reminder_to: string;
        wa_order_teknisi_tangerang: string;
        wa_order_teknisi_kebumen: string;
        wa_order_teknisi_karanganyar: string;
        wa_order_noc: string;
        wa_order_admin: string;
    }>({
        brand_name: settings.brand_name || 'SuperNOC',
        brand_subtitle: settings.brand_subtitle || 'GMDP Operations',
        logo: null,
        favicon: null,
        remove_logo: false,
        remove_favicon: false,
        wa_dc_visit_approval_to: waRecipients?.dc_visit_approval || '',
        wa_metro_reminder_to: waRecipients?.metro_reminder || '',
        wa_order_teknisi_tangerang: waRecipients?.order_teknisi_tangerang || '',
        wa_order_teknisi_kebumen: waRecipients?.order_teknisi_kebumen || '',
        wa_order_teknisi_karanganyar: waRecipients?.order_teknisi_karanganyar || '',
        wa_order_noc: waRecipients?.order_noc || '',
        wa_order_admin: waRecipients?.order_admin || '',
    });

    type WaFieldKey =
        | 'wa_dc_visit_approval_to'
        | 'wa_metro_reminder_to'
        | 'wa_order_teknisi_tangerang'
        | 'wa_order_teknisi_kebumen'
        | 'wa_order_teknisi_karanganyar'
        | 'wa_order_noc'
        | 'wa_order_admin';

    const appendRecipient = (field: WaFieldKey, picked: string) => {
        if (!picked) return;
        const current = form.data[field]
            .split(',')
            .map((v) => v.trim())
            .filter(Boolean);
        if (!current.includes(picked)) {
            current.push(picked);
        }
        form.setData(field, current.join(', '));
    };

    const handleLogoChange = (file: File | null) => {
        if (!file) return;
        form.setData((prev) => ({ ...prev, logo: file, remove_logo: false }));
        const reader = new FileReader();
        reader.onload = () => setLogoPreview(typeof reader.result === 'string' ? reader.result : null);
        reader.readAsDataURL(file);
    };

    const handleRemoveLogo = () => {
        form.setData((prev) => ({ ...prev, logo: null, remove_logo: true }));
        setLogoPreview(null);
        if (logoInputRef.current) logoInputRef.current.value = '';
    };

    const handleFaviconChange = (file: File | null) => {
        if (!file) return;
        form.setData((prev) => ({ ...prev, favicon: file, remove_favicon: false }));
        const reader = new FileReader();
        reader.onload = () => setFaviconPreview(typeof reader.result === 'string' ? reader.result : null);
        reader.readAsDataURL(file);
    };

    const handleRemoveFavicon = () => {
        form.setData((prev) => ({ ...prev, favicon: null, remove_favicon: true }));
        setFaviconPreview(null);
        if (faviconInputRef.current) faviconInputRef.current.value = '';
    };

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/settings', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.setData((prev) => ({
                    ...prev,
                    logo: null,
                    favicon: null,
                    remove_logo: false,
                    remove_favicon: false,
                }));
            },
        });
    };

    const brandInitials = (form.data.brand_name || 'SN')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase() ?? '')
        .join('') || 'SN';

    return (
        <AppLayout title="Settings">
            <Head title="Pengaturan Brand & Tampilan" />

            <div className="space-y-6">
                {/* Page Heading */}
                <div>
                    <h1 className="text-[24px] font-bold tracking-[-0.01em] text-[#111827] dark:text-white">
                        Pengaturan Aplikasi
                    </h1>
                    <p className="text-[14px] text-[#4b5563] dark:text-[#a1a1aa] mt-1">
                        Ubah nama brand, subtitle, logo aplikasi, dan favicon browser yang tampil di seluruh halaman SuperNOC.
                    </p>
                </div>

                <form onSubmit={handleSubmit} className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    {/* Left Form Column */}
                    <div className="lg:col-span-7 space-y-6">
                        {/* Identitas Brand */}
                        <div className="rounded-[16px] bg-white border border-[#e5e7eb] p-6 dark:bg-[#111113] dark:border-white/10">
                            <div className="flex items-center gap-2.5 mb-5">
                                <div className="w-9 h-9 rounded-[10px] bg-[#2142e7]/10 text-[#2142e7] flex items-center justify-center">
                                    <SettingsIcon className="w-4 h-4" />
                                </div>
                                <div>
                                    <h2 className="text-[16px] font-bold text-[#111827] dark:text-white">
                                        Identitas Brand
                                    </h2>
                                    <p className="text-[12px] text-[#70747d] dark:text-[#a1a1aa]">
                                        Nama dan tagline tampil di sidebar, halaman login, serta judul tab browser.
                                    </p>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-[13px] font-semibold text-[#111827] dark:text-white mb-1.5">
                                        Nama Brand *
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        maxLength={80}
                                        value={form.data.brand_name}
                                        onChange={(e) => form.setData('brand_name', e.target.value)}
                                        placeholder="Contoh: SuperNOC"
                                        className="w-full h-11 px-3.5 rounded-[12px] text-[14px] bg-white text-[#111827] border border-[#e5e7eb] focus:border-[#2142e7] focus:outline-none dark:bg-[#18181b] dark:text-white dark:border-white/10"
                                    />
                                    {form.errors.brand_name && (
                                        <p className="text-[12px] text-red-600 mt-1">{form.errors.brand_name}</p>
                                    )}
                                </div>

                                <div>
                                    <label className="block text-[13px] font-semibold text-[#111827] dark:text-white mb-1.5">
                                        Subtitle / Tagline
                                    </label>
                                    <input
                                        type="text"
                                        maxLength={120}
                                        value={form.data.brand_subtitle}
                                        onChange={(e) => form.setData('brand_subtitle', e.target.value)}
                                        placeholder="Contoh: GMDP Operations"
                                        className="w-full h-11 px-3.5 rounded-[12px] text-[14px] bg-white text-[#111827] border border-[#e5e7eb] focus:border-[#2142e7] focus:outline-none dark:bg-[#18181b] dark:text-white dark:border-white/10"
                                    />
                                    {form.errors.brand_subtitle && (
                                        <p className="text-[12px] text-red-600 mt-1">{form.errors.brand_subtitle}</p>
                                    )}
                                </div>
                            </div>
                        </div>

                        {/* Logo & Favicon Upload */}
                        <div className="rounded-[16px] bg-white border border-[#e5e7eb] p-6 space-y-6 dark:bg-[#111113] dark:border-white/10">
                            <div>
                                <h2 className="text-[16px] font-bold text-[#111827] dark:text-white">
                                    Logo & Favicon
                                </h2>
                                <p className="text-[12px] text-[#70747d] dark:text-[#a1a1aa]">
                                    Unggah logo (PNG/SVG/WEBP, maks. 2 MB) dan favicon (ICO/PNG/SVG, maks. 1 MB).
                                </p>
                            </div>

                            {/* Logo Section */}
                            <div className="rounded-[14px] border border-[#e5e7eb] p-4 flex flex-col sm:flex-row sm:items-center gap-4 dark:border-white/10">
                                <div className="h-16 w-16 shrink-0 rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb] flex items-center justify-center overflow-hidden dark:bg-[#18181b] dark:border-white/10">
                                    {logoPreview ? (
                                        <img
                                            src={logoPreview}
                                            alt="Preview Logo"
                                            className="h-full w-full object-contain p-1.5"
                                        />
                                    ) : (
                                        <div className="h-10 w-10 rounded-[10px] bg-[#2142e7] text-white font-bold text-sm flex items-center justify-center">
                                            {brandInitials}
                                        </div>
                                    )}
                                </div>
                                <div className="flex-1 min-w-0">
                                    <p className="text-[14px] font-semibold text-[#111827] dark:text-white">
                                        Logo Aplikasi
                                    </p>
                                    <p className="text-[12px] text-[#70747d] dark:text-[#a1a1aa] mt-0.5">
                                        Disarankan rasio 1:1 atau horizontal transparan (PNG/SVG).
                                    </p>
                                    {form.errors.logo && (
                                        <p className="text-[12px] text-red-600 mt-1">{form.errors.logo}</p>
                                    )}
                                </div>
                                <div className="flex items-center gap-2 shrink-0">
                                    <input
                                        ref={logoInputRef}
                                        type="file"
                                        accept=".png,.jpg,.jpeg,.webp,.svg,image/*"
                                        className="hidden"
                                        onChange={(e) => handleLogoChange(e.target.files?.[0] || null)}
                                    />
                                    <button
                                        type="button"
                                        onClick={() => logoInputRef.current?.click()}
                                        className="inline-flex items-center gap-1.5 px-3.5 h-9 rounded-[10px] text-[12px] font-semibold bg-white text-[#111827] border border-[#e5e7eb] hover:bg-[#f9fafb] transition dark:bg-[#18181b] dark:text-white dark:border-white/10 dark:hover:bg-white/5"
                                    >
                                        <Upload className="w-3.5 h-3.5" />
                                        Pilih Logo
                                    </button>
                                    {logoPreview && (
                                        <button
                                            type="button"
                                            onClick={handleRemoveLogo}
                                            title="Hapus Logo"
                                            className="w-9 h-9 inline-flex items-center justify-center rounded-[10px] bg-white text-rose-600 border border-rose-200 hover:bg-rose-50 transition dark:bg-rose-950/30 dark:text-rose-400 dark:border-rose-900/50"
                                        >
                                            <Trash2 className="w-4 h-4" />
                                        </button>
                                    )}
                                </div>
                            </div>

                            {/* Favicon Section */}
                            <div className="rounded-[14px] border border-[#e5e7eb] p-4 flex flex-col sm:flex-row sm:items-center gap-4 dark:border-white/10">
                                <div className="h-16 w-16 shrink-0 rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb] flex items-center justify-center overflow-hidden dark:bg-[#18181b] dark:border-white/10">
                                    {faviconPreview ? (
                                        <img
                                            src={faviconPreview}
                                            alt="Preview Favicon"
                                            className="h-9 w-9 object-contain"
                                        />
                                    ) : (
                                        <Global className="w-7 h-7 text-[#70747d] dark:text-[#a1a1aa]" />
                                    )}
                                </div>
                                <div className="flex-1 min-w-0">
                                    <p className="text-[14px] font-semibold text-[#111827] dark:text-white">
                                        Favicon Browser
                                    </p>
                                    <p className="text-[12px] text-[#70747d] dark:text-[#a1a1aa] mt-0.5">
                                        Ikon kecil di tab browser. Disarankan 32×32 atau 64×64 px (ICO/PNG/SVG).
                                    </p>
                                    {form.errors.favicon && (
                                        <p className="text-[12px] text-red-600 mt-1">{form.errors.favicon}</p>
                                    )}
                                </div>
                                <div className="flex items-center gap-2 shrink-0">
                                    <input
                                        ref={faviconInputRef}
                                        type="file"
                                        accept=".ico,.png,.svg,.webp,.jpg,.jpeg,image/*"
                                        className="hidden"
                                        onChange={(e) => handleFaviconChange(e.target.files?.[0] || null)}
                                    />
                                    <button
                                        type="button"
                                        onClick={() => faviconInputRef.current?.click()}
                                        className="inline-flex items-center gap-1.5 px-3.5 h-9 rounded-[10px] text-[12px] font-semibold bg-white text-[#111827] border border-[#e5e7eb] hover:bg-[#f9fafb] transition dark:bg-[#18181b] dark:text-white dark:border-white/10 dark:hover:bg-white/5"
                                    >
                                        <Upload className="w-3.5 h-3.5" />
                                        Pilih Favicon
                                    </button>
                                    {faviconPreview && (
                                        <button
                                            type="button"
                                            onClick={handleRemoveFavicon}
                                            title="Hapus Favicon"
                                            className="w-9 h-9 inline-flex items-center justify-center rounded-[10px] bg-white text-rose-600 border border-rose-200 hover:bg-rose-50 transition dark:bg-rose-950/30 dark:text-rose-400 dark:border-rose-900/50"
                                        >
                                            <Trash2 className="w-4 h-4" />
                                        </button>
                                    )}
                                </div>
                            </div>
                        </div>

                        {/* Nomor Tujuan Notifikasi & Approval WhatsApp */}
                        <div className="rounded-[16px] bg-white border border-[#e5e7eb] p-6 space-y-5 dark:bg-[#111113] dark:border-white/10">
                            <div className="flex items-center gap-2.5">
                                <div className="w-9 h-9 rounded-[10px] bg-emerald-50 text-emerald-600 flex items-center justify-center dark:bg-emerald-500/15 dark:text-emerald-400">
                                    <MessageSquare className="w-4 h-4" />
                                </div>
                                <div>
                                    <h2 className="text-[16px] font-bold text-[#111827] dark:text-white">
                                        Nomor Tujuan Approval & Notifikasi WhatsApp
                                    </h2>
                                    <p className="text-[12px] text-[#70747d] dark:text-[#a1a1aa]">
                                        Pilih kontak/grup dari WA Gateway atau ketik nomor (pisahkan dengan koma untuk lebih dari 1 tujuan).
                                    </p>
                                </div>
                            </div>

                            {(
                                [
                                    {
                                        key: 'wa_dc_visit_approval_to',
                                        label: 'Approval Kunjungan Data Center',
                                        hint: 'Tujuan pengiriman link Approve/Reject saat klik tombol Kirim Approval WA di Kunjungan Data Center.',
                                        placeholder: '+62 812-xxxx-xxxx atau ID grup @g.us',
                                    },
                                    {
                                        key: 'wa_metro_reminder_to',
                                        label: 'Reminder Follow-Up Metro',
                                        hint: 'Daftar nomor/grup default untuk pengingat tiket gangguan Metro.',
                                        placeholder: '+62 812-xxxx-xxxx, +62 838-xxxx-xxxx',
                                    },
                                    {
                                        key: 'wa_order_teknisi_tangerang',
                                        label: 'Approval Permintaan Barang — Teknisi Tangerang',
                                        hint: 'PIC approval untuk pengajuan dari Teknisi Tangerang.',
                                        placeholder: '+62 821-xxxx-xxxx',
                                    },
                                    {
                                        key: 'wa_order_teknisi_kebumen',
                                        label: 'Approval Permintaan Barang — Teknisi Kebumen',
                                        hint: 'Bisa lebih dari 1 PIC (pisahkan dengan koma, seluruh PIC wajib approve).',
                                        placeholder: '+62 821-xxxx-xxxx, +62 857-xxxx-xxxx',
                                    },
                                    {
                                        key: 'wa_order_teknisi_karanganyar',
                                        label: 'Approval Permintaan Barang — Teknisi Karanganyar/Palur',
                                        hint: 'PIC approval untuk pengajuan dari Teknisi Karanganyar/Palur.',
                                        placeholder: '+62 819-xxxx-xxxx',
                                    },
                                    {
                                        key: 'wa_order_noc',
                                        label: 'Approval Permintaan Barang — NOC',
                                        hint: 'PIC approval untuk pengajuan dari departemen NOC.',
                                        placeholder: '+62 838-xxxx-xxxx',
                                    },
                                    {
                                        key: 'wa_order_admin',
                                        label: 'Approval Permintaan Barang — Admin',
                                        hint: 'PIC approval untuk pengajuan dari departemen Admin.',
                                        placeholder: '+62 896-xxxx-xxxx',
                                    },
                                ] as const
                            ).map((item) => (
                                <div key={item.key} className="space-y-1.5">
                                    <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5">
                                        <label className="block text-[13px] font-semibold text-[#111827] dark:text-white">
                                            {item.label}
                                        </label>
                                        {waDirectoryOptions.length > 0 && (
                                            <div className="w-full sm:w-[230px]">
                                                <Select
                                                    size="sm"
                                                    value=""
                                                    onChange={(val) => appendRecipient(item.key, val)}
                                                    options={waDirectoryOptions}
                                                    placeholder="+ Pilih Kontak / Grup WA"
                                                />
                                            </div>
                                        )}
                                    </div>
                                    <input
                                        type="text"
                                        value={form.data[item.key]}
                                        onChange={(e) => form.setData(item.key, e.target.value)}
                                        placeholder={item.placeholder}
                                        className="w-full h-10 px-3.5 rounded-[12px] text-[13px] font-mono bg-white text-[#111827] border border-[#e5e7eb] focus:border-[#2142e7] focus:outline-none dark:bg-[#18181b] dark:text-white dark:border-white/10"
                                    />
                                    <p className="text-[11px] text-[#70747d] dark:text-[#a1a1aa]">{item.hint}</p>
                                </div>
                            ))}

                            <div className="flex justify-end pt-3 border-t border-[#e5e7eb] dark:border-white/10">
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="inline-flex items-center gap-2 px-5 h-10 rounded-[12px] text-[14px] font-semibold bg-[#2142e7] text-white hover:bg-[#182fa5] transition disabled:opacity-50"
                                >
                                    <CheckCircle2 className="w-4 h-4" />
                                    {form.processing ? 'Menyimpan...' : 'Simpan Pengaturan'}
                                </button>
                            </div>
                        </div>
                    </div>

                    {/* Right Live Preview Column */}
                    <div className="lg:col-span-5 space-y-5">
                        <div className="rounded-[16px] bg-white border border-[#e5e7eb] p-6 dark:bg-[#111113] dark:border-white/10">
                            <h2 className="text-[15px] font-bold text-[#111827] dark:text-white mb-1">
                                Live Preview
                            </h2>
                            <p className="text-[12px] text-[#70747d] dark:text-[#a1a1aa] mb-5">
                                Pratinjau tampilan tab browser dan header sidebar setelah disimpan.
                            </p>

                            {/* Browser Tab Mockup */}
                            <div className="mb-5">
                                <span className="block text-[11px] font-semibold uppercase tracking-wider text-[#70747d] dark:text-[#a1a1aa] mb-2">
                                    Tab Browser
                                </span>
                                <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f3f4f6] p-2 dark:bg-[#18181b] dark:border-white/10">
                                    <div className="inline-flex items-center gap-2 rounded-[8px] bg-white px-3 py-1.5 shadow-sm max-w-full dark:bg-[#09090b] dark:border dark:border-white/10">
                                        {faviconPreview ? (
                                            <img
                                                src={faviconPreview}
                                                alt="Favicon"
                                                className="w-4 h-4 object-contain shrink-0"
                                            />
                                        ) : (
                                            <Global className="w-3.5 h-3.5 text-[#2142e7] shrink-0" />
                                        )}
                                        <span className="text-[12px] font-medium text-[#111827] dark:text-white truncate">
                                            Dashboard — {form.data.brand_name || 'SuperNOC'}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {/* Sidebar Brand Preview (Light & Dark) */}
                            <div className="space-y-3">
                                <span className="block text-[11px] font-semibold uppercase tracking-wider text-[#70747d] dark:text-[#a1a1aa]">
                                    Header Sidebar (Light & Dark)
                                </span>

                                {/* Light Preview */}
                                <div className="rounded-[12px] border border-[#e5e7eb] bg-white px-4 py-3.5 flex items-center gap-3">
                                    {logoPreview ? (
                                        <img
                                            src={logoPreview}
                                            alt="Logo"
                                            className="h-9 w-9 rounded-[10px] object-contain"
                                        />
                                    ) : (
                                        <div className="h-9 w-9 rounded-[10px] bg-[#2142e7] flex items-center justify-center font-bold text-white text-xs">
                                            {brandInitials}
                                        </div>
                                    )}
                                    <div className="min-w-0">
                                        <div className="text-[15px] font-bold text-[#111827] leading-tight truncate">
                                            {form.data.brand_name || 'SuperNOC'}
                                        </div>
                                        <div className="text-[10px] font-medium text-[#70747d] tracking-wider uppercase truncate">
                                            {form.data.brand_subtitle || 'GMDP Operations'}
                                        </div>
                                    </div>
                                </div>

                                {/* Dark Preview */}
                                <div className="rounded-[12px] border border-white/10 bg-[#09090b] px-4 py-3.5 flex items-center gap-3">
                                    {logoPreview ? (
                                        <img
                                            src={logoPreview}
                                            alt="Logo"
                                            className="h-9 w-9 rounded-[10px] object-contain"
                                        />
                                    ) : (
                                        <div className="h-9 w-9 rounded-[10px] bg-[#2142e7] flex items-center justify-center font-bold text-white text-xs">
                                            {brandInitials}
                                        </div>
                                    )}
                                    <div className="min-w-0">
                                        <div className="text-[15px] font-bold text-white leading-tight truncate">
                                            {form.data.brand_name || 'SuperNOC'}
                                        </div>
                                        <div className="text-[10px] font-medium text-[#a1a1aa] tracking-wider uppercase truncate">
                                            {form.data.brand_subtitle || 'GMDP Operations'}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
