import { useEffect, useLayoutEffect, useRef, useState, type FormEvent, type ReactNode } from 'react';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { Toaster, toast as sonnerToast } from 'sonner';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    Activity,
    AlertCircle,
    ArrowSwapHorizontal,
    ArrowUpRight,
    BellRing,
    Building2,
    Calendar,
    Camera,
    CheckCircle2,
    ChevronDown,
    Clock,
    Download,
    FileSpreadsheet,
    FileText,
    HardDrive,
    Key,
    LayoutDashboard,
    LogOut,
    Mail,
    MessageSquare,
    Moon,
    Network,
    Search,
    Send,
    Server,
    Settings,
    Shield,
    Sun,
    Trash2,
    Upload,
    UserCheck,
    Users,
    Wrench,
    X,
} from '@/components/icons';
import MobileBottomNav from '@/components/MobileBottomNav';
import Modal from '@/components/Modal';
import type { AuthUser, SharedPageProps } from '@/types';

interface NavItem {
    label: string;
    href?: string;
    icon: React.ComponentType<{ className?: string }>;
    soon?: boolean;
    permissions?: string[];
    superAdminOnly?: boolean;
}

interface NavGroup {
    title: string;
    items: NavItem[];
}

const navGroups: NavGroup[] = [
    {
        title: 'General',
        items: [
            { label: 'Dashboard', href: '/', icon: LayoutDashboard },
            { label: 'WhatsApp Gateway', href: '/whatsapp-gateway', icon: Send, superAdminOnly: true },
            { label: 'WhatsApp Messages', href: '/whatsapp-messages', icon: MessageSquare, permissions: ['ViewAny:WhatsappMessage', 'View:WhatsappMessage'] },
        ],
    },
    {
        title: 'Client Management',
        items: [
            { label: 'Data Reseller', href: '/data-reseller', icon: Users, permissions: ['View:DaftarReseller'] },
            { label: 'Reseller Logs', href: '/activity-logs', icon: Activity, permissions: ['ViewAny:ActivityLogs', 'View:ActivityLogs'] },
            { label: 'Aktivasi Reseller', href: '/aktivasi-client', icon: UserCheck, permissions: ['ViewAny:DaftarAktivasiClient', 'View:DaftarAktivasiClient'] },
            { label: 'End User Logs', href: '/end-user-logs', icon: Wrench, permissions: ['ViewAny:EndUserLog', 'View:EndUserLog'] },
            { label: 'Pemasangan End User', href: '/pemasangan-end-user', icon: CheckCircle2, permissions: ['ViewAny:PemasanganEndUser', 'View:PemasanganEndUser'] },
            { label: 'Daftar Metro', href: '/daftar-metro', icon: Network, permissions: ['ViewAny:DaftarMetro', 'View:DaftarMetro'] },
            { label: 'Daftar Vendor', href: '/daftar-vendor', icon: Building2, permissions: ['ViewAny:DaftarVendor', 'View:DaftarVendor'] },
            { label: 'Email', href: '/emails', icon: Mail, permissions: ['ViewAny:Email', 'View:Email'] },
            { label: 'Reminder FU Metro', href: '/metro-reminders', icon: BellRing, permissions: ['ViewAny:MetroFollowUpReminder', 'View:MetroFollowUpReminder'] },
        ],
    },
    {
        title: 'Data Center',
        items: [
            { label: 'Goods In', href: '/goods-in', icon: Download, permissions: ['ViewAny:GoodsIn', 'View:GoodsIn'] },
            { label: 'Goods Out', href: '/goods-out', icon: Upload, permissions: ['ViewAny:GoodsOut', 'View:GoodsOut'] },
            { label: 'Data Center Visit', href: '/data-center-visits', icon: Building2, permissions: ['ViewAny:DataCenterVisit', 'View:DataCenterVisit'] },
            { label: 'Data OTB', href: '/data-otb', icon: Server, permissions: ['ViewAny:DataOTB', 'View:DataOTB'] },
            { label: 'Data Interkoneksi', href: '/data-interkoneksi', icon: ArrowSwapHorizontal, permissions: ['ViewAny:DataInterkoneksi', 'View:DataInterkoneksi'] },
            { label: 'Konfirmasi Cross Connect', href: '/konfirmasi-cross-connect', icon: FileText, permissions: ['ViewAny:DataInterkoneksi', 'View:DataInterkoneksi'] },
        ],
    },
    {
        title: 'Data Inventory',
        items: [
            { label: 'Barang Masuk', href: '/data-inventory', icon: HardDrive, permissions: ['ViewAny:DataInventory', 'View:DataInventory'] },
            { label: 'Barang Keluar', href: '/data-barang-keluar', icon: ArrowUpRight, permissions: ['ViewAny:DataBarangKeluar', 'View:DataBarangKeluar'] },
        ],
    },
    {
        title: 'Request List',
        items: [
            { label: 'Pemutusan Layanan', href: '/pemutusan-layanan', icon: AlertCircle, permissions: ['ViewAny:PemutusanLayananPelanggan', 'View:PemutusanLayananPelanggan'] },
            { label: 'Purchase Order', href: '/purchase-orders', icon: FileSpreadsheet, permissions: ['ViewAny:PurchaseOrder', 'View:PurchaseOrder'] },
            { label: 'Perubahan Data (FPDP)', href: '/perubahan-data-pelanggan', icon: UserCheck, permissions: ['ViewAny:PerubahanDataPelanggan', 'View:PerubahanDataPelanggan'] },
            { label: 'Kunjungan Perusahaan', href: '/kunjungan-perusahaan', icon: Building2, permissions: ['ViewAny:KunjunganPerusahaan', 'View:KunjunganPerusahaan'] },
            { label: 'Invoice Penjualan', href: '/invoice-pembelian', icon: FileText, permissions: ['ViewAny:InvoicePembelian', 'View:InvoicePembelian'] },
            { label: 'Kwitansi', href: '/kwitansi', icon: CheckCircle2, permissions: ['ViewAny:Kwitansi', 'View:Kwitansi'] },
            { label: 'Order Barang', href: '/order-barang', icon: HardDrive, permissions: ['ViewAny:OrderBarang', 'View:OrderBarang'] },
        ],
    },
    {
        title: 'Operational',
        items: [
            { label: 'Kalender Operasional', href: '/calendar', icon: Calendar },
            { label: 'Eskalasi & SOP Gangguan', href: '/trouble-directory', icon: AlertCircle, permissions: ['ViewAny:TroubleCompany', 'View:TroubleCompany'] },
        ],
    },
    {
        title: 'User Management',
        items: [
            { label: 'Users', href: '/users', icon: Users, permissions: ['ViewAny:User', 'View:User'] },
            { label: 'Roles', href: '/roles', icon: Shield, permissions: ['ViewAny:Role', 'View:Role'] },
            { label: 'Audit Logs', href: '/audit-logs', icon: Clock, permissions: ['ViewAny:Activity', 'View:Activity'] },
            { label: 'Pengumuman / Update', href: '/admin/announcements', icon: BellRing, superAdminOnly: true },
            { label: 'System Health', href: '/admin/system-health', icon: Activity, superAdminOnly: true },
            { label: 'Settings', href: '/settings', icon: Settings, superAdminOnly: true },
        ],
    },
];

function canAccessNavItem(item: NavItem, user: AuthUser | null | undefined, userPerms: Set<string>): boolean {
    if (!user) return false;
    if (user.is_super_admin || user.roles?.includes('super_admin')) return true;
    if (item.superAdminOnly) return false;
    if (!item.permissions || item.permissions.length === 0) return true;
    return item.permissions.some((permission) => userPerms.has(permission));
}

interface SearchResult {
    group: string;
    title: string;
    subtitle: string;
    url: string;
}

export default function AppLayout({
    title,
    children,
}: {
    title?: string;
    children: ReactNode;
}) {
    const { url, props } = usePage<SharedPageProps>();
    const user = props.auth?.user;
    const userPerms = new Set(user?.permissions ?? []);
    const visibleNavGroups = navGroups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => canAccessNavItem(item, user, userPerms)),
        }))
        .filter((group) => group.items.length > 0);
    const flash = props.flash;
    const branding = props.branding;
    const brandName = branding?.brand_name || props.appName || 'SuperNOC';
    const brandSubtitle = branding?.brand_subtitle || 'GMDP Operations';
    const brandLogoUrl = branding?.logo_url || null;
    const brandFaviconUrl = branding?.favicon_url || null;
    const brandInitials =
        brandName
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((w) => w[0]?.toUpperCase() ?? '')
            .join('') || 'SN';

    useEffect(() => {
        if (brandName) {
            const meta = document.querySelector<HTMLMetaElement>('meta[name="brand-name"]');
            if (meta) meta.content = brandName;
        }
        if (brandFaviconUrl) {
            let link = document.querySelector<HTMLLinkElement>("link[rel~='icon']");
            if (!link) {
                link = document.createElement('link');
                link.rel = 'icon';
                document.head.appendChild(link);
            }
            link.href = brandFaviconUrl;
        }
    }, [brandName, brandFaviconUrl]);

    const [collapsedGroups, setCollapsedGroups] = useState<Record<string, boolean>>(() => {
        const defaults: Record<string, boolean> = {
            'Data Center': true,
            'Data Inventory': true,
            'Request List': true,
            'User Management': true,
        };
        try {
            const saved = sessionStorage.getItem('supernoc_sidebar_collapsed_v2');
            return saved ? { ...defaults, ...JSON.parse(saved) } : defaults;
        } catch {
            return defaults;
        }
    });
    const navRef = useRef<HTMLElement>(null);

    useLayoutEffect(() => {
        const nav = navRef.current;
        if (!nav) return;
        try {
            const saved = sessionStorage.getItem('supernoc_sidebar_scroll');
            if (saved !== null) {
                nav.scrollTop = Number(saved) || 0;
            }
        } catch {
            // ignore
        }
    }, [url]);

    useEffect(() => {
        try {
            sessionStorage.setItem('supernoc_sidebar_collapsed_v2', JSON.stringify(collapsedGroups));
        } catch {
            // ignore
        }
    }, [collapsedGroups]);
    const [searchOpen, setSearchOpen] = useState(false);
    const [searchQuery, setSearchQuery] = useState('');
    const [searchResults, setSearchResults] = useState<SearchResult[]>([]);
    const [searching, setSearching] = useState(false);

    // Profile menu, theme, and modals
    const [profileOpen, setProfileOpen] = useState(false);
    const [avatarModalOpen, setAvatarModalOpen] = useState(false);
    const [passwordModalOpen, setPasswordModalOpen] = useState(false);
    const [avatarPreview, setAvatarPreview] = useState<string | null>(null);
    const [theme, setTheme] = useState<'light' | 'dark'>(() => {
        if (typeof document !== 'undefined') {
            return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
        }
        return 'light';
    });
    const profileRef = useRef<HTMLDivElement>(null);

    const avatarForm = useForm<{ avatar: File | null }>({ avatar: null });
    const passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const applyTheme = (next: 'light' | 'dark') => {
        setTheme(next);
        document.documentElement.classList.toggle('dark', next === 'dark');
        try {
            localStorage.setItem('supernoc_theme', next);
        } catch {
            // ignore storage errors
        }
    };

    useEffect(() => {
        if (flash?.success) {
            sonnerToast.success(flash.success);
        } else if (flash?.error) {
            sonnerToast.error(flash.error);
        }
    }, [flash?.success, flash?.error]);

    // Close profile menu on outside click
    useEffect(() => {
        if (!profileOpen) return;
        const handleOutside = (e: MouseEvent) => {
            if (profileRef.current && !profileRef.current.contains(e.target as Node)) {
                setProfileOpen(false);
            }
        };
        document.addEventListener('mousedown', handleOutside);
        return () => document.removeEventListener('mousedown', handleOutside);
    }, [profileOpen]);

    useEffect(() => {
        const handler = (e: KeyboardEvent) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                setSearchOpen((prev) => !prev);
            } else if (e.key === 'Escape') {
                setSearchOpen(false);
                setProfileOpen(false);
            }
        };
        window.addEventListener('keydown', handler);
        return () => window.removeEventListener('keydown', handler);
    }, []);

    useEffect(() => {
        if (!searchOpen) return;
        const trimmed = searchQuery.trim();
        if (trimmed.length < 2) {
            setSearchResults([]);
            return;
        }
        const timer = setTimeout(async () => {
            setSearching(true);
            try {
                const res = await fetch(`/api-web/global-search?q=${encodeURIComponent(trimmed)}`, {
                    headers: { Accept: 'application/json' },
                });
                if (res.ok) {
                    const data = await res.json();
                    setSearchResults(data.results ?? []);
                }
            } finally {
                setSearching(false);
            }
        }, 200);
        return () => clearTimeout(timer);
    }, [searchQuery, searchOpen]);

    const isActive = (href?: string) => {
        if (!href) return false;
        const path = url.split('?')[0];
        if (href === '/') return path === '/';
        return path === href || path.startsWith(href + '/');
    };

    const initials = (user?.name ?? 'SN')
        .split(' ')
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase() ?? '')
        .join('');

    const submitAvatar = (e: FormEvent) => {
        e.preventDefault();
        avatarForm.post('/profile/avatar', {
            forceFormData: true,
            onSuccess: () => {
                avatarForm.reset();
                setAvatarPreview(null);
                setAvatarModalOpen(false);
            },
        });
    };

    const submitPassword = (e: FormEvent) => {
        e.preventDefault();
        passwordForm.put('/profile/password', {
            onSuccess: () => {
                passwordForm.reset();
                setPasswordModalOpen(false);
            },
        });
    };

    return (
        <div className="min-h-screen bg-[#f9fafb] flex">
            {/* Desktop Sidebar (Sticky 100vh — mobile uses bottom navigation & sheet) */}
            <aside className="hidden lg:flex lg:flex-col lg:w-64 lg:sticky lg:top-0 lg:h-screen lg:shrink-0 bg-white border-r border-[#e5e7eb]">
                <div className="h-16 flex items-center justify-between px-5 border-b border-[#e5e7eb]">
                    <Link href="/" className="flex items-center gap-2.5 min-w-0">
                        {brandLogoUrl ? (
                            <img
                                src={brandLogoUrl}
                                alt={brandName}
                                className="h-8 w-8 rounded-[10px] object-contain shrink-0"
                            />
                        ) : (
                            <div className="h-8 w-8 shrink-0 rounded-[10px] bg-[#2142e7] flex items-center justify-center font-bold text-white text-xs tracking-tight shadow-[inset_0_0_0_1px_#182fa5]">
                                {brandInitials}
                            </div>
                        )}
                        <div className="min-w-0">
                            <div className="text-[15px] font-bold text-[#111827] tracking-[-0.02em] leading-tight truncate">
                                {brandName}
                            </div>
                            <div className="text-[10px] font-medium text-[#70747d] tracking-wider uppercase truncate">
                                {brandSubtitle}
                            </div>
                        </div>
                    </Link>
                </div>

                <nav
                    ref={navRef}
                    onScroll={(e) => {
                        try {
                            sessionStorage.setItem('supernoc_sidebar_scroll', String(e.currentTarget.scrollTop));
                        } catch {
                            // ignore
                        }
                    }}
                    className="flex-1 overflow-y-auto no-scrollbar px-3 py-4 space-y-5"
                >
                    {visibleNavGroups.map((group) => {
                        const isGeneral = group.title === 'General';
                        const isClientManagement = group.title === 'Client Management';
                        const isCollapsed = isGeneral || isClientManagement ? false : Boolean(collapsedGroups[group.title]);
                        return (
                            <div key={group.title}>
                                {!isGeneral &&
                                    (isClientManagement ? (
                                        <div className="px-3 mb-2 text-[13px] font-medium text-[#70747d] dark:text-[#a1a1aa]">
                                            {group.title}
                                        </div>
                                    ) : (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setCollapsedGroups((prev) => ({
                                                    ...prev,
                                                    [group.title]: !prev[group.title],
                                                }))
                                            }
                                            className="w-full flex items-center justify-between px-3 mb-2 text-[13px] font-medium text-[#70747d] hover:text-[#111827] dark:text-[#a1a1aa] dark:hover:text-white transition-colors"
                                        >
                                            <span>{group.title}</span>
                                            <ChevronDown
                                                className={`h-3.5 w-3.5 transition-transform duration-150 ${
                                                    isCollapsed ? '-rotate-90' : ''
                                                }`}
                                            />
                                        </button>
                                    ))}
                                {!isCollapsed && (
                                    <div className="space-y-1">
                                        {group.items.map((item) => {
                                            const Icon = item.icon;
                                            if (item.soon || !item.href) {
                                                return (
                                                    <div
                                                        key={item.label}
                                                        className="sidebar-item-soon flex items-center justify-between rounded-[10px] px-3 py-2 text-[13px] text-[#70747d]/70 cursor-not-allowed"
                                                    >
                                                        <span className="flex items-center gap-3 truncate">
                                                            <Icon className="h-[18px] w-[18px] shrink-0 text-[#70747d]/50" />
                                                            <span className="truncate">{item.label}</span>
                                                        </span>
                                                        <span className="rounded-full bg-[#f3f4f6] px-2 py-0.5 text-[10px] font-medium text-[#70747d]">
                                                            Fase 2
                                                        </span>
                                                    </div>
                                                );
                                            }

                                            const active = isActive(item.href);
                                            return (
                                                <Link
                                                    key={item.href}
                                                    href={item.href}
                                                    aria-current={active ? 'page' : undefined}
                                                    className={`flex items-center gap-3 rounded-[10px] px-3 py-2 text-[13.5px] transition-colors ${
                                                        active
                                                            ? 'sidebar-nav-active bg-[#2142e7]/[0.08] text-[#2142e7] font-semibold'
                                                            : 'sidebar-nav-item text-[#4b5563] font-medium hover:bg-[#f3f4f6] hover:text-[#111827]'
                                                    }`}
                                                >
                                                    <Icon
                                                        className={`h-[18px] w-[18px] shrink-0 ${
                                                            active
                                                                ? 'sidebar-nav-icon-active text-[#2142e7]'
                                                                : 'sidebar-nav-icon text-[#70747d]'
                                                        }`}
                                                    />
                                                    <span className="truncate">{item.label}</span>
                                                </Link>
                                            );
                                        })}
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </nav>
            </aside>

            {/* Main content */}
            <div className="flex-1 flex flex-col min-w-0">
                {/* Quiet Top Nav Bar (compact app header on mobile) */}
                <header
                    className="sticky top-0 z-30 min-h-14 lg:h-16 bg-white border-b border-[#e5e7eb] px-4 lg:px-8 flex items-center justify-between gap-3"
                    style={{
                        paddingTop: 'env(safe-area-inset-top, 0px)',
                    }}
                >
                    <div className="flex items-center gap-2.5 min-w-0">
                        <Link
                            href="/"
                            aria-label={brandName}
                            className="lg:hidden shrink-0"
                        >
                            {brandLogoUrl ? (
                                <img
                                    src={brandLogoUrl}
                                    alt={brandName}
                                    className="h-8 w-8 rounded-[10px] object-contain"
                                />
                            ) : (
                                <div className="h-8 w-8 rounded-[10px] bg-[#2142e7] flex items-center justify-center font-bold text-white text-xs tracking-tight shadow-[inset_0_0_0_1px_#182fa5]">
                                    {brandInitials}
                                </div>
                            )}
                        </Link>
                        {title && (
                            <h1 className="text-[16px] lg:text-[18px] font-semibold text-[#111827] tracking-[-0.015em] truncate">
                                {title}
                            </h1>
                        )}
                    </div>

                    <div className="flex items-center gap-2 sm:gap-3 shrink-0">
                        <button
                            type="button"
                            onClick={() => setSearchOpen(true)}
                            aria-label="Cari cepat"
                            title="Cari cepat"
                            className="flex lg:hidden h-9 w-9 items-center justify-center rounded-full border border-[#e5e7eb] bg-[#f9fafb] text-[#374151] hover:border-[#2142e7] hover:bg-white hover:text-[#2142e7] transition-colors"
                        >
                            <Search className="h-4 w-4" />
                        </button>

                        <button
                            type="button"
                            onClick={() => setSearchOpen(true)}
                            className="hidden lg:flex h-9 items-center gap-2.5 rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] px-3.5 text-[13px] text-[#70747d] hover:border-[#d9dadc] hover:bg-white hover:text-[#374151] transition-colors"
                        >
                            <Search className="h-3.5 w-3.5" />
                            <span>Cari cepat...</span>
                            <kbd className="rounded-md bg-white border border-[#e5e7eb] px-1.5 py-0.5 text-[10px] font-mono text-[#70747d]">
                                Ctrl K
                            </kbd>
                        </button>

                        {/* Avatar-only Profile Trigger + Popover Menu */}
                        <div ref={profileRef} className="relative">
                            <button
                                type="button"
                                onClick={() => setProfileOpen((o) => !o)}
                                title={user?.name ?? 'Profil'}
                                className={`h-9 w-9 rounded-full overflow-hidden flex items-center justify-center border transition-all ${
                                    profileOpen
                                        ? 'border-[#2142e7] ring-2 ring-[#2142e7]/20'
                                        : 'border-[#e5e7eb] hover:border-[#2142e7]'
                                } bg-[#2142e7]/10 text-[#2142e7] text-xs font-bold`}
                            >
                                {user?.avatar_url ? (
                                    <img
                                        src={user.avatar_url}
                                        alt={user.name}
                                        className="h-full w-full object-cover"
                                    />
                                ) : (
                                    <span>{initials}</span>
                                )}
                            </button>

                            {profileOpen && (
                                <div className="absolute right-0 mt-2 w-64 arcade-floating overflow-hidden z-50">
                                    {/* User identity header */}
                                    <div className="px-4 py-3 border-b border-[#e5e7eb] flex items-center gap-3">
                                        <div className="h-10 w-10 shrink-0 rounded-full overflow-hidden bg-[#2142e7]/10 text-[#2142e7] flex items-center justify-center text-xs font-bold">
                                            {user?.avatar_url ? (
                                                <img
                                                    src={user.avatar_url}
                                                    alt={user.name}
                                                    className="h-full w-full object-cover"
                                                />
                                            ) : (
                                                <span>{initials}</span>
                                            )}
                                        </div>
                                        <div className="min-w-0">
                                            <div className="text-xs font-semibold text-[#111827] truncate">
                                                {user?.name ?? 'User'}
                                            </div>
                                            <div className="text-[11px] text-[#70747d] truncate">
                                                {user?.email ?? ''}
                                            </div>
                                        </div>
                                    </div>

                                    {/* Theme Switcher */}
                                    <div className="px-3 py-2.5 border-b border-[#e5e7eb]">
                                        <div className="arcade-tab-track grid grid-cols-2 gap-1">
                                            <button
                                                type="button"
                                                onClick={() => applyTheme('light')}
                                                className={`inline-flex items-center justify-center gap-1.5 py-1.5 text-xs transition-all ${
                                                    theme === 'light'
                                                        ? 'arcade-tab-active'
                                                        : 'arcade-tab-inactive'
                                                }`}
                                            >
                                                <Sun className="h-3.5 w-3.5" />
                                                Light
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => applyTheme('dark')}
                                                className={`inline-flex items-center justify-center gap-1.5 py-1.5 text-xs transition-all ${
                                                    theme === 'dark'
                                                        ? 'arcade-tab-active'
                                                        : 'arcade-tab-inactive'
                                                }`}
                                            >
                                                <Moon className="h-3.5 w-3.5" />
                                                Dark
                                            </button>
                                        </div>
                                    </div>

                                    {/* Actions */}
                                    <div className="p-1.5 space-y-0.5 text-xs">
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setProfileOpen(false);
                                                setAvatarPreview(null);
                                                setAvatarModalOpen(true);
                                            }}
                                            className="w-full flex items-center gap-2.5 rounded-[10px] px-3 py-2 text-[#374151] hover:bg-[#f3f4f6] hover:text-[#111827] transition-colors"
                                        >
                                            <Camera className="h-4 w-4 text-[#70747d]" />
                                            <span>Ganti Foto Profil</span>
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() => {
                                                setProfileOpen(false);
                                                passwordForm.reset();
                                                setPasswordModalOpen(true);
                                            }}
                                            className="w-full flex items-center gap-2.5 rounded-[10px] px-3 py-2 text-[#374151] hover:bg-[#f3f4f6] hover:text-[#111827] transition-colors"
                                        >
                                            <Key className="h-4 w-4 text-[#70747d]" />
                                            <span>Ganti Password</span>
                                        </button>

                                        <div className="my-1 border-t border-[#e5e7eb]" />

                                        <button
                                            type="button"
                                            onClick={() => router.post('/logout')}
                                            className="w-full flex items-center gap-2.5 rounded-[10px] px-3 py-2 text-rose-600 hover:bg-rose-50 transition-colors font-medium"
                                        >
                                            <LogOut className="h-4 w-4" />
                                            <span>Sign Out</span>
                                        </button>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                </header>

                {/* Global Sonner Toast Notifications */}
                <Toaster
                    position="bottom-right"
                    mobileOffset={{ bottom: 84, left: 16, right: 16 }}
                    theme={theme}
                    richColors
                    closeButton
                    toastOptions={{
                        className: 'font-sans text-[13px] rounded-[12px]',
                    }}
                />

                <main className="flex-1 p-3.5 pb-[calc(5.25rem+env(safe-area-inset-bottom,0px))] sm:p-5 sm:pb-[calc(5.5rem+env(safe-area-inset-bottom,0px))] lg:p-8 lg:pb-8 max-w-[1400px] w-full mx-auto">
                    {children}
                </main>
            </div>

            <MobileBottomNav
                navGroups={visibleNavGroups}
                isActive={isActive}
                brandName={brandName}
                brandSubtitle={brandSubtitle}
                brandLogoUrl={brandLogoUrl}
                brandInitials={brandInitials}
                user={user}
                userInitials={initials}
                theme={theme}
                onApplyTheme={applyTheme}
                onOpenAvatarModal={() => {
                    setAvatarPreview(null);
                    setAvatarModalOpen(true);
                }}
                onOpenPasswordModal={() => {
                    passwordForm.reset();
                    setPasswordModalOpen(true);
                }}
            />

            {/* Global Search Modal */}
            {searchOpen && (
                <div className="fixed inset-0 z-50 flex items-start justify-center pt-20 px-4">
                    <div
                        className="fixed inset-0 bg-[#111827]/35 backdrop-blur-[2px]"
                        onClick={() => setSearchOpen(false)}
                    />
                    <div className="relative z-10 w-full max-w-xl arcade-floating overflow-hidden">
                        <div className="flex items-center gap-3 border-b border-[#e5e7eb] px-4 py-3.5">
                            <Search className="h-4 w-4 text-[#2142e7]" />
                            <input
                                autoFocus
                                type="text"
                                value={searchQuery}
                                onChange={(e) => setSearchQuery(e.target.value)}
                                placeholder="Cari pelanggan, tiket, metro, vendor..."
                                className="flex-1 text-base sm:text-sm outline-none bg-transparent text-[#111827] placeholder:text-[#70747d]"
                            />
                            <button
                                type="button"
                                onClick={() => setSearchOpen(false)}
                                className="rounded-lg p-1 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                        <div className="max-h-80 overflow-y-auto p-2">
                            {searching ? (
                                <div className="py-8 text-center text-xs text-[#70747d]">
                                    Mencari...
                                </div>
                            ) : searchQuery.trim().length < 2 ? (
                                <div className="py-8 text-center text-xs text-[#70747d]">
                                    Ketik minimal 2 karakter untuk mencari di seluruh Client Management.
                                </div>
                            ) : searchResults.length === 0 ? (
                                <div className="py-8 text-center text-xs text-[#70747d]">
                                    Tidak ditemukan hasil untuk "{searchQuery}".
                                </div>
                            ) : (
                                <div className="space-y-1">
                                    {searchResults.map((item, idx) => (
                                        <button
                                            key={idx}
                                            type="button"
                                            onClick={() => {
                                                setSearchOpen(false);
                                                router.visit(item.url);
                                            }}
                                            className="w-full flex items-center justify-between gap-3 rounded-[12px] px-3 py-2.5 text-left hover:bg-[#f3f4f6] transition-colors"
                                        >
                                            <div className="min-w-0">
                                                <div className="text-sm font-medium text-[#111827] truncate">
                                                    {item.title}
                                                </div>
                                                <div className="text-xs text-[#70747d] truncate">
                                                    {item.subtitle}
                                                </div>
                                            </div>
                                            <span className="shrink-0 rounded-full bg-[#2142e7]/10 px-2.5 py-0.5 text-[11px] font-medium text-[#2142e7]">
                                                {item.group}
                                            </span>
                                        </button>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            )}

            {/* Ganti Foto Profil Modal */}
            <Modal
                open={avatarModalOpen}
                onClose={() => setAvatarModalOpen(false)}
                title="Ganti Foto Profil"
                subtitle="Format PNG/JPG/WebP maksimal 4 MB."
                maxWidth="md"
            >
                <form onSubmit={submitAvatar} className="space-y-4 text-xs">
                    <div className="flex flex-col items-center gap-3 py-2">
                        <div className="h-24 w-24 rounded-full overflow-hidden border-2 border-[#e5e7eb] bg-[#2142e7]/10 text-[#2142e7] flex items-center justify-center text-2xl font-bold">
                            {avatarPreview || user?.avatar_url ? (
                                <img
                                    src={avatarPreview || user?.avatar_url || ''}
                                    alt="Preview"
                                    className="h-full w-full object-cover"
                                />
                            ) : (
                                <span>{initials}</span>
                            )}
                        </div>
                        <input
                            type="file"
                            required
                            accept="image/*"
                            onChange={(e) => {
                                const file = e.target.files?.[0] ?? null;
                                avatarForm.setData('avatar', file);
                                setAvatarPreview(file ? URL.createObjectURL(file) : null);
                            }}
                            className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-2 text-xs"
                        />
                        {avatarForm.errors.avatar && (
                            <p className="text-rose-600">{avatarForm.errors.avatar}</p>
                        )}
                    </div>

                    <div className="flex items-center justify-between pt-3 border-t border-[#e5e7eb]">
                        <div>
                            {user?.avatar_url && (
                                <button
                                    type="button"
                                    onClick={async () => {
                                        if (!(await confirmAction('Hapus foto profil?'))) return;
                                        router.delete('/profile/avatar', {
                                            onSuccess: () => setAvatarModalOpen(false),
                                        });
                                    }}
                                    className="inline-flex items-center gap-1.5 text-xs font-medium text-rose-600 hover:underline"
                                >
                                    <Trash2 className="h-3.5 w-3.5" />
                                    Hapus Foto
                                </button>
                            )}
                        </div>
                        <div className="flex gap-2">
                            <button
                                type="button"
                                onClick={() => setAvatarModalOpen(false)}
                                className="arcade-btn-ghost h-9 px-4 text-xs"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={avatarForm.processing}
                                className="arcade-btn-primary h-9 px-4 text-xs"
                            >
                                {avatarForm.processing ? 'Mengunggah...' : 'Simpan Foto'}
                            </button>
                        </div>
                    </div>
                </form>
            </Modal>

            {/* Ganti Password Modal */}
            <Modal
                open={passwordModalOpen}
                onClose={() => setPasswordModalOpen(false)}
                title="Ganti Password"
                subtitle="Pastikan password baru minimal 6 karakter."
                maxWidth="md"
            >
                <form onSubmit={submitPassword} className="space-y-3.5 text-xs">
                    <div>
                        <label className="block font-medium text-[#374151] mb-1">
                            Password Saat Ini *
                        </label>
                        <input
                            type="password"
                            required
                            value={passwordForm.data.current_password}
                            onChange={(e) => passwordForm.setData('current_password', e.target.value)}
                            className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 outline-none focus:border-[#2142e7]"
                        />
                        {passwordForm.errors.current_password && (
                            <p className="mt-1 text-rose-600">{passwordForm.errors.current_password}</p>
                        )}
                    </div>
                    <div>
                        <label className="block font-medium text-[#374151] mb-1">
                            Password Baru *
                        </label>
                        <input
                            type="password"
                            required
                            minLength={6}
                            value={passwordForm.data.password}
                            onChange={(e) => passwordForm.setData('password', e.target.value)}
                            className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 outline-none focus:border-[#2142e7]"
                        />
                        {passwordForm.errors.password && (
                            <p className="mt-1 text-rose-600">{passwordForm.errors.password}</p>
                        )}
                    </div>
                    <div>
                        <label className="block font-medium text-[#374151] mb-1">
                            Konfirmasi Password Baru *
                        </label>
                        <input
                            type="password"
                            required
                            minLength={6}
                            value={passwordForm.data.password_confirmation}
                            onChange={(e) =>
                                passwordForm.setData('password_confirmation', e.target.value)
                            }
                            className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 outline-none focus:border-[#2142e7]"
                        />
                    </div>
                    <div className="flex justify-end gap-2 pt-3 border-t border-[#e5e7eb]">
                        <button
                            type="button"
                            onClick={() => setPasswordModalOpen(false)}
                            className="arcade-btn-ghost h-9 px-4 text-xs"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={passwordForm.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {passwordForm.processing ? 'Menyimpan...' : 'Simpan Password'}
                        </button>
                    </div>
                </form>
            </Modal>
        </div>
    );
}
