import { Head, useForm, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowRight,
    Eye,
    EyeOff,
    Lock,
    Mail,
    Network,
    ShieldCheck,
} from '@/components/icons';
import { useState, type FormEvent, type KeyboardEvent } from 'react';
import type { SharedPageProps } from '@/types';

export default function Login() {
    const { props } = usePage<SharedPageProps>();
    const brandName = props.branding?.brand_name || props.appName || 'SuperNOC';
    const brandSubtitle = props.branding?.brand_subtitle || 'Portal Operasional Jaringan PT GMDP';
    const brandLogoUrl = props.branding?.logo_url || null;
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        remember: true,
    });

    const [showPassword, setShowPassword] = useState(false);
    const [capsLock, setCapsLock] = useState(false);

    const checkCapsLock = (e: KeyboardEvent<HTMLInputElement>) => {
        setCapsLock(e.getModifierState('CapsLock'));
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/login');
    };

    return (
        <>
            <Head title="Masuk" />
            <div className="relative min-h-screen flex flex-col items-center justify-center p-5 sm:p-8 overflow-hidden bg-[#f9fafb] dark:bg-[#09090b] login-dot-paper">
                {/* Centered Card */}
                <div className="relative z-10 w-full max-w-[408px] my-auto py-8 animate-fade-up">
                    <div className="login-glass-card p-8 sm:p-9 relative">
                        {/* Brand Icon + Heading */}
                        <div className="text-center mb-8">
                            {brandLogoUrl ? (
                                <img
                                    src={brandLogoUrl}
                                    alt={brandName}
                                    className="mx-auto mb-4 h-12 w-12 rounded-[14px] object-contain"
                                />
                            ) : (
                                <div className="mx-auto mb-4 h-12 w-12 rounded-[14px] bg-[#2142e7] text-white flex items-center justify-center">
                                    <Network className="h-6 w-6" />
                                </div>
                            )}
                            <h1 className="text-[24px] font-bold text-[#111827] tracking-[-0.03em] leading-tight">
                                Masuk ke {brandName}
                            </h1>
                            <p className="mt-1.5 text-[13px] text-[#70747d]">
                                {brandSubtitle}
                            </p>
                        </div>

                        {(errors.email || errors.password) && (
                            <div className="mb-5 rounded-[14px] border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700 flex items-center gap-2 animate-fade-up">
                                <AlertCircle className="h-4 w-4 shrink-0" />
                                <span>{errors.email || errors.password}</span>
                            </div>
                        )}

                        <form onSubmit={submit} className="space-y-4">
                            <div className="space-y-1.5">
                                <label className="block text-[12px] font-semibold text-[#374151]">
                                    Email
                                </label>
                                <div className="relative group">
                                    <Mail className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-[#70747d] group-focus-within:text-[#2142e7] transition-colors" />
                                    <input
                                        type="email"
                                        required
                                        autoFocus
                                        autoComplete="email"
                                        value={data.email}
                                        onChange={(e) => setData('email', e.target.value)}
                                        placeholder="nama@gmdp.net.id"
                                        className="h-11 w-full rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/80 pl-10 pr-4 text-[13px] text-[#111827] placeholder:text-[#70747d] outline-none focus:bg-white focus:border-[#2142e7] transition-colors"
                                    />
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <div className="flex items-center justify-between">
                                    <label className="block text-[12px] font-semibold text-[#374151]">
                                        Password
                                    </label>
                                    {capsLock && (
                                        <span className="rounded-full bg-amber-500/15 px-2 py-0.5 text-[10px] font-semibold text-amber-500">
                                            Caps Lock
                                        </span>
                                    )}
                                </div>
                                <div className="relative group">
                                    <Lock className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-[#70747d] group-focus-within:text-[#2142e7] transition-colors" />
                                    <input
                                        type={showPassword ? 'text' : 'password'}
                                        required
                                        autoComplete="current-password"
                                        value={data.password}
                                        onKeyUp={checkCapsLock}
                                        onKeyDown={checkCapsLock}
                                        onChange={(e) => setData('password', e.target.value)}
                                        placeholder="••••••••"
                                        className="h-11 w-full rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/80 pl-10 pr-11 text-[13px] text-[#111827] placeholder:text-[#70747d] outline-none focus:bg-white focus:border-[#2142e7] transition-colors"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword((v) => !v)}
                                        aria-label={showPassword ? 'Sembunyikan password' : 'Lihat password'}
                                        className="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827] transition-colors"
                                    >
                                        {showPassword ? (
                                            <EyeOff className="h-4 w-4" />
                                        ) : (
                                            <Eye className="h-4 w-4" />
                                        )}
                                    </button>
                                </div>
                            </div>

                            <div className="flex items-center pt-1 pb-1">
                                <label className="flex items-center gap-2 text-xs text-[#4b5563] select-none cursor-pointer">
                                    <input
                                        type="checkbox"
                                        checked={data.remember}
                                        onChange={(e) => setData('remember', e.target.checked)}
                                        className="rounded border-[#d9dadc] text-[#2142e7]"
                                    />
                                    Ingat sesi saya
                                </label>
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="group w-full h-11 rounded-[14px] bg-[#2142e7] hover:bg-[#182fa5] active:scale-[0.99] text-white flex items-center justify-center gap-2 text-[13.5px] font-semibold transition-all disabled:opacity-60"
                            >
                                {processing ? (
                                    <>
                                        <span className="h-4 w-4 rounded-full border-2 border-white/30 border-t-white animate-spin" />
                                        <span>Memverifikasi...</span>
                                    </>
                                ) : (
                                    <>
                                        <span>Masuk</span>
                                        <ArrowRight className="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1" />
                                    </>
                                )}
                            </button>
                        </form>
                    </div>
                </div>

                {/* Clean Minimal Footer */}
                <div className="relative z-10 flex items-center justify-center gap-2 text-[11px] text-[#70747d]">
                    <ShieldCheck className="h-3.5 w-3.5 text-[#2142e7]" />
                    <span>Akses Internal Terenkripsi · © {new Date().getFullYear()} PT GMDP</span>
                </div>
            </div>
        </>
    );
}
