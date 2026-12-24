import { useEffect, useMemo, useState, type ComponentType } from 'react';
import { Link, router } from '@inertiajs/react';
import {
    Camera,
    Download,
    Key,
    LogOut,
    Menu,
    Moon,
    Search,
    Sun,
    X,
} from '@/components/icons';
import type { AuthUser } from '@/types';

export interface MobileNavItem {
    label: string;
    href?: string;
    icon: ComponentType<{ className?: string }>;
    soon?: boolean;
    permissions?: string[];
    superAdminOnly?: boolean;
}

export interface MobileNavGroup {
    title: string;
    items: MobileNavItem[];
}

interface BeforeInstallPromptEvent extends Event {
    prompt: () => Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

interface MobileBottomNavProps {
    navGroups: MobileNavGroup[];
    isActive: (href?: string) => boolean;
    brandName: string;
    brandSubtitle: string;
    brandLogoUrl: string | null;
    brandInitials: string;
    user: AuthUser | null | undefined;
    userInitials: string;
    theme: 'light' | 'dark';
    onApplyTheme: (theme: 'light' | 'dark') => void;
    onOpenSearch: () => void;
    onOpenAvatarModal: () => void;
    onOpenPasswordModal: () => void;
}

const PREFERRED_QUICK_HREFS = ['/', '/activity-logs', '/end-user-logs'];

const SHORT_LABELS: Record<string, string> = {
    '/': 'Beranda',
    '/activity-logs': 'Reseller',
    '/end-user-logs': 'End User',
    '/data-reseller': 'Data',
    '/aktivasi-client': 'Aktivasi',
    '/pemasangan-end-user': 'Pasang',
    '/daftar-metro': 'Metro',
    '/daftar-vendor': 'Vendor',
    '/calendar': 'Kalender',
    '/goods-in': 'Goods In',
    '/goods-out': 'Goods Out',
};

function getQuickNavItems(navGroups: MobileNavGroup[]): MobileNavItem[] {
    const allItems = navGroups
        .flatMap((group) => group.items)
        .filter((item): item is MobileNavItem & { href: string } => Boolean(item.href && !item.soon));

    const picked: MobileNavItem[] = [];
    const seen = new Set<string>();

    for (const href of PREFERRED_QUICK_HREFS) {
        const match = allItems.find((item) => item.href === href);
        if (match && !seen.has(match.href)) {
            picked.push(match);
            seen.add(match.href);
        }
    }

    for (const item of allItems) {
        if (picked.length >= 3) break;
        if (!seen.has(item.href)) {
            picked.push(item);
            seen.add(item.href);
        }
    }

    return picked;
}

function getShortLabel(item: MobileNavItem): string {
    if (item.href && SHORT_LABELS[item.href]) {
        return SHORT_LABELS[item.href];
    }
    return item.label.split(' ')[0] ?? item.label;
}

function isStandaloneMode(): boolean {
    if (typeof window === 'undefined') return false;
    const nav = window.navigator as Navigator & { standalone?: boolean };
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        Boolean(nav.standalone)
    );
}

function isIosDevice(): boolean {
    if (typeof window === 'undefined') return false;
    return /iPad|iPhone|iPod/.test(window.navigator.userAgent);
}

function useInstallPrompt() {
    const [deferredPrompt, setDeferredPrompt] = useState<BeforeInstallPromptEvent | null>(null);
    const [standalone, setStandalone] = useState(false);

    useEffect(() => {
        setStandalone(isStandaloneMode());

        const handleBeforeInstall = (event: Event) => {
            event.preventDefault();
            setDeferredPrompt(event as BeforeInstallPromptEvent);
        };

        const handleAppInstalled = () => {
            setDeferredPrompt(null);
            setStandalone(true);
        };

        window.addEventListener('beforeinstallprompt', handleBeforeInstall);
        window.addEventListener('appinstalled', handleAppInstalled);
        return () => {
            window.removeEventListener('beforeinstallprompt', handleBeforeInstall);
            window.removeEventListener('appinstalled', handleAppInstalled);
        };
    }, []);

    const triggerInstall = async () => {
        if (!deferredPrompt) return false;
        await deferredPrompt.prompt();
        const choice = await deferredPrompt.userChoice;
        if (choice.outcome === 'accepted') {
            setDeferredPrompt(null);
            setStandalone(true);
        }
        return choice.outcome === 'accepted';
    };

    return {
        canPrompt: Boolean(deferredPrompt),
        standalone,
        triggerInstall,
    };
}

export default function MobileBottomNav({
    navGroups,
    isActive,
    brandName,
    brandSubtitle,
    brandLogoUrl,
    brandInitials,
    user,
    userInitials,
    theme,
    onApplyTheme,
    onOpenSearch,
    onOpenAvatarModal,
    onOpenPasswordModal,
}: MobileBottomNavProps) {
    const [menuOpen, setMenuOpen] = useState(false);
    const [showInstallGuide, setShowInstallGuide] = useState(false);
    const { canPrompt, standalone, triggerInstall } = useInstallPrompt();

    const quickItems = useMemo(() => getQuickNavItems(navGroups), [navGroups]);
    const isAnyQuickActive = quickItems.some((item) => isActive(item.href));
    const isMenuTabActive = menuOpen || !isAnyQuickActive;

    useEffect(() => {
        if (!menuOpen) return;
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setMenuOpen(false);
            }
        };

        window.addEventListener('keydown', onKeyDown);
        return () => {
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [menuOpen]);

    const handleInstallClick = async () => {
        if (canPrompt) {
            await triggerInstall();
            return;
        }
        setShowInstallGuide((prev) => !prev);
    };

    return (
        <>
            {/* Fixed Bottom App Navigation Bar */}
            <nav
                aria-label="Navigasi utama"
                className="mobile-bottom-nav fixed inset-x-0 bottom-0 z-40 border-t border-[#e5e7eb] bg-white/95 backdrop-blur-md lg:hidden"
                style={{
                    paddingBottom: 'max(0.5rem, env(safe-area-inset-bottom, 0px))',
                    paddingLeft: 'max(0.25rem, env(safe-area-inset-left, 0px))',
                    paddingRight: 'max(0.25rem, env(safe-area-inset-right, 0px))',
                }}
            >
                <div className="mx-auto grid max-w-lg grid-cols-5 items-stretch gap-0.5 px-1 pt-1.5">
                    {quickItems.map((item) => {
                        const Icon = item.icon;
                        const active = isActive(item.href) && !menuOpen;
                        return (
                            <Link
                                key={item.href}
                                href={item.href!}
                                aria-current={active ? 'page' : undefined}
                                onClick={() => setMenuOpen(false)}
                                className={`relative flex min-h-[50px] min-w-[44px] flex-col items-center justify-center gap-0.5 rounded-[14px] px-1 py-1 text-[10.5px] leading-tight transition-colors ${
                                    active
                                        ? 'text-[#2142e7] font-semibold'
                                        : 'text-[#70747d] font-medium hover:text-[#111827]'
                                }`}
                            >
                                <span
                                    className={`flex h-7 w-12 items-center justify-center rounded-full transition-colors ${
                                        active ? 'bg-[#2142e7]/10' : 'bg-transparent'
                                    }`}
                                >
                                    <Icon aria-hidden="true" className="h-[19px] w-[19px]" />
                                </span>
                                <span className="max-w-full truncate">{getShortLabel(item)}</span>
                            </Link>
                        );
                    })}

                    <button
                        type="button"
                        onClick={() => {
                            setMenuOpen(false);
                            onOpenSearch();
                        }}
                        aria-label="Cari cepat"
                        className="flex min-h-[50px] min-w-[44px] flex-col items-center justify-center gap-0.5 rounded-[14px] px-1 py-1 text-[10.5px] font-medium leading-tight text-[#70747d] transition-colors hover:text-[#111827]"
                    >
                        <span className="flex h-7 w-12 items-center justify-center rounded-full">
                            <Search aria-hidden="true" className="h-[19px] w-[19px]" />
                        </span>
                        <span className="max-w-full truncate">Cari</span>
                    </button>

                    <button
                        type="button"
                        onClick={() => setMenuOpen((prev) => !prev)}
                        aria-expanded={menuOpen}
                        aria-controls="mobile-menu-sheet"
                        className={`relative flex min-h-[50px] min-w-[44px] flex-col items-center justify-center gap-0.5 rounded-[14px] px-1 py-1 text-[10.5px] leading-tight transition-colors ${
                            isMenuTabActive
                                ? 'text-[#2142e7] font-semibold'
                                : 'text-[#70747d] font-medium hover:text-[#111827]'
                        }`}
                    >
                        <span
                            className={`flex h-7 w-12 items-center justify-center rounded-full transition-colors ${
                                isMenuTabActive ? 'bg-[#2142e7]/10' : 'bg-transparent'
                            }`}
                        >
                            {menuOpen ? (
                                <X aria-hidden="true" className="h-[19px] w-[19px]" />
                            ) : (
                                <Menu aria-hidden="true" className="h-[19px] w-[19px]" />
                            )}
                        </span>
                        <span className="max-w-full truncate">Menu</span>
                    </button>
                </div>
            </nav>

            {/* All-Menus Bottom Sheet */}
            {menuOpen && (
                <div className="fixed inset-0 z-50 lg:hidden">
                    <div
                        className="fixed inset-0 bg-[#111827]/45 backdrop-blur-[2px]"
                        onClick={() => setMenuOpen(false)}
                        aria-hidden="true"
                    />
                    <div
                        id="mobile-menu-sheet"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Semua menu aplikasi"
                        className="mobile-menu-sheet fixed inset-x-0 bottom-0 z-10 flex max-h-[86dvh] flex-col rounded-t-[24px] border-t border-[#e5e7eb] bg-white shadow-2xl"
                        style={{
                            paddingBottom: 'max(1rem, env(safe-area-inset-bottom, 0px))',
                        }}
                    >
                        {/* Drag Handle */}
                        <div className="flex justify-center pt-2.5 pb-1">
                            <span className="h-1 w-10 rounded-full bg-[#d9dadc]" aria-hidden="true" />
                        </div>

                        {/* Sheet Header */}
                        <div className="flex items-center justify-between border-b border-[#e5e7eb] px-4 pb-3 pt-1">
                            <div className="flex min-w-0 items-center gap-2.5">
                                {brandLogoUrl ? (
                                    <img
                                        src={brandLogoUrl}
                                        alt={brandName}
                                        className="h-8 w-8 shrink-0 rounded-[10px] object-contain"
                                    />
                                ) : (
                                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-[10px] bg-[#2142e7] text-xs font-bold text-white">
                                        {brandInitials}
                                    </div>
                                )}
                                <div className="min-w-0">
                                    <div className="truncate text-[14px] font-bold leading-tight text-[#111827]">
                                        {brandName}
                                    </div>
                                    <div className="truncate text-[10px] font-medium uppercase tracking-wider text-[#70747d]">
                                        {brandSubtitle}
                                    </div>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setMenuOpen(false)}
                                aria-label="Tutup menu"
                                className="flex h-11 w-11 items-center justify-center rounded-full text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                            >
                                <X aria-hidden="true" className="h-5 w-5" />
                            </button>
                        </div>

                        {/* Scrollable Menu Content */}
                        <div className="flex-1 space-y-5 overflow-y-auto overscroll-contain px-4 py-4">
                            {/* Install Shortcut Card */}
                            {!standalone && (
                                <div className="rounded-[16px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                    <div className="flex items-center justify-between gap-3">
                                        <div className="min-w-0">
                                            <div className="text-[12.5px] font-semibold text-[#111827]">
                                                Tambahkan ke Layar Utama
                                            </div>
                                            <div className="text-[11px] text-[#70747d]">
                                                Buka {brandName} langsung seperti aplikasi HP.
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={handleInstallClick}
                                            className="arcade-btn-primary inline-flex min-h-[40px] shrink-0 items-center gap-1.5 px-3 text-[11.5px]"
                                        >
                                            <Download aria-hidden="true" className="h-3.5 w-3.5" />
                                            {canPrompt ? 'Pasang' : 'Cara'}
                                        </button>
                                    </div>
                                    {showInstallGuide && !canPrompt && (
                                        <div className="mt-2.5 border-t border-[#e5e7eb] pt-2.5 text-[11.5px] leading-relaxed text-[#4b5563]">
                                            {isIosDevice() ? (
                                                <p>
                                                    Ketuk ikon <strong>Bagikan (Share)</strong> di Safari, lalu pilih{' '}
                                                    <strong>Tambah ke Layar Utama</strong>.
                                                </p>
                                            ) : (
                                                <p>
                                                    Ketuk menu titik tiga <strong>(⋮)</strong> di browser Anda, lalu pilih{' '}
                                                    <strong>Tambahkan ke layar utama</strong> atau <strong>Install app</strong>.
                                                </p>
                                            )}
                                        </div>
                                    )}
                                </div>
                            )}

                            {/* All Menu Groups as App Tiles */}
                            {navGroups.map((group) => (
                                <section key={group.title} aria-label={group.title}>
                                    <h3 className="mb-2.5 px-0.5 text-[11.5px] font-semibold uppercase tracking-wider text-[#70747d]">
                                        {group.title}
                                    </h3>
                                    <div className="grid grid-cols-3 gap-2">
                                        {group.items.map((item) => {
                                            const Icon = item.icon;
                                            if (item.soon || !item.href) {
                                                return (
                                                    <div
                                                        key={item.label}
                                                        className="flex min-h-[76px] flex-col items-center justify-center gap-1.5 rounded-[14px] border border-[#e5e7eb]/70 bg-[#f9fafb]/60 p-2 text-center opacity-55"
                                                    >
                                                        <Icon aria-hidden="true" className="h-5 w-5 text-[#70747d]" />
                                                        <span className="line-clamp-2 text-[11px] font-medium leading-tight text-[#70747d]">
                                                            {item.label}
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
                                                    onClick={() => setMenuOpen(false)}
                                                    className={`flex min-h-[76px] flex-col items-center justify-center gap-1.5 rounded-[14px] border p-2 text-center transition-colors ${
                                                        active
                                                            ? 'border-[#2142e7]/40 bg-[#2142e7]/[0.08] text-[#2142e7]'
                                                            : 'border-[#e5e7eb] bg-white text-[#374151] hover:bg-[#f3f4f6]'
                                                    }`}
                                                >
                                                    <span
                                                        className={`flex h-9 w-9 items-center justify-center rounded-[12px] ${
                                                            active
                                                                ? 'bg-[#2142e7] text-white'
                                                                : 'bg-[#f3f4f6] text-[#4b5563]'
                                                        }`}
                                                    >
                                                        <Icon aria-hidden="true" className="h-[18px] w-[18px]" />
                                                    </span>
                                                    <span className="line-clamp-2 text-[11px] font-medium leading-tight">
                                                        {item.label}
                                                    </span>
                                                </Link>
                                            );
                                        })}
                                    </div>
                                </section>
                            ))}

                            {/* Account & Theme Section */}
                            <section
                                aria-label="Akun dan tampilan"
                                className="space-y-3 border-t border-[#e5e7eb] pt-4"
                            >
                                <div className="flex items-center gap-3">
                                    <div className="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#2142e7]/10 text-xs font-bold text-[#2142e7]">
                                        {user?.avatar_url ? (
                                            <img
                                                src={user.avatar_url}
                                                alt={user.name}
                                                className="h-full w-full object-cover"
                                            />
                                        ) : (
                                            <span>{userInitials}</span>
                                        )}
                                    </div>
                                    <div className="min-w-0">
                                        <div className="truncate text-[13px] font-semibold text-[#111827]">
                                            {user?.name ?? 'User'}
                                        </div>
                                        <div className="truncate text-[11px] text-[#70747d]">
                                            {user?.email ?? ''}
                                        </div>
                                    </div>
                                </div>

                                <div className="arcade-tab-track grid grid-cols-2 gap-1">
                                    <button
                                        type="button"
                                        onClick={() => onApplyTheme('light')}
                                        className={`inline-flex min-h-[40px] items-center justify-center gap-1.5 py-1.5 text-xs transition-all ${
                                            theme === 'light'
                                                ? 'arcade-tab-active'
                                                : 'arcade-tab-inactive'
                                        }`}
                                    >
                                        <Sun aria-hidden="true" className="h-3.5 w-3.5" />
                                        Light
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => onApplyTheme('dark')}
                                        className={`inline-flex min-h-[40px] items-center justify-center gap-1.5 py-1.5 text-xs transition-all ${
                                            theme === 'dark'
                                                ? 'arcade-tab-active'
                                                : 'arcade-tab-inactive'
                                        }`}
                                    >
                                        <Moon aria-hidden="true" className="h-3.5 w-3.5" />
                                        Dark
                                    </button>
                                </div>

                                <div className="grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setMenuOpen(false);
                                            onOpenAvatarModal();
                                        }}
                                        className="flex min-h-[44px] items-center justify-center gap-1.5 rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs font-medium text-[#374151] hover:bg-[#f3f4f6]"
                                    >
                                        <Camera aria-hidden="true" className="h-4 w-4 text-[#70747d]" />
                                        Foto Profil
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setMenuOpen(false);
                                            onOpenPasswordModal();
                                        }}
                                        className="flex min-h-[44px] items-center justify-center gap-1.5 rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs font-medium text-[#374151] hover:bg-[#f3f4f6]"
                                    >
                                        <Key aria-hidden="true" className="h-4 w-4 text-[#70747d]" />
                                        Password
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    onClick={() => {
                                        setMenuOpen(false);
                                        router.post('/logout');
                                    }}
                                    className="flex min-h-[44px] w-full items-center justify-center gap-2 rounded-[12px] border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-600 hover:bg-rose-100"
                                >
                                    <LogOut aria-hidden="true" className="h-4 w-4" />
                                    Sign Out
                                </button>
                            </section>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}
