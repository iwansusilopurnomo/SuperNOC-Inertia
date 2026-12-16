import { useEffect, useId, useRef, useState } from 'react';
import { AlertTriangle, CheckCircle2, Trash2, X } from '@/components/icons';

export type ConfirmVariant = 'danger' | 'warning' | 'primary';

export interface ConfirmOptions {
    title?: string;
    message: string;
    confirmLabel?: string;
    cancelLabel?: string;
    variant?: ConfirmVariant;
}

interface ActiveConfirm extends Required<ConfirmOptions> {
    resolve: (confirmed: boolean) => void;
}

type ConfirmListener = (opts: Required<ConfirmOptions>, resolve: (confirmed: boolean) => void) => void;

let activeListener: ConfirmListener | null = null;

function inferDefaults(input: string | ConfirmOptions): Required<ConfirmOptions> {
    const raw: ConfirmOptions = typeof input === 'string' ? { message: input } : input;
    const msg = raw.message.trim();
    const lower = msg.toLowerCase();

    const isDelete = lower.startsWith('hapus') || lower.includes('secara permanen');
    const isWarn = !isDelete && (lower.startsWith('putus') || lower.startsWith('reset'));

    const variant: ConfirmVariant = raw.variant ?? (isDelete ? 'danger' : isWarn ? 'warning' : 'primary');

    const title =
        raw.title ??
        (isDelete
            ? 'Konfirmasi Hapus'
            : lower.startsWith('putus')
              ? 'Putus Koneksi Device'
              : lower.startsWith('reset')
                ? 'Reset Formulir'
                : 'Konfirmasi Aksi');

    const confirmLabel =
        raw.confirmLabel ??
        (isDelete
            ? 'Ya, Hapus'
            : lower.startsWith('putus')
              ? 'Ya, Putuskan'
              : lower.startsWith('reset')
                ? 'Ya, Reset'
                : 'Ya, Lanjutkan');

    return {
        title,
        message: msg,
        confirmLabel,
        cancelLabel: raw.cancelLabel ?? 'Batal',
        variant,
    };
}

/**
 * Open the global styled confirmation dialog and resolve true/false.
 */
export function confirmAction(input: string | ConfirmOptions): Promise<boolean> {
    const normalized = inferDefaults(input);
    if (!activeListener) {
        return Promise.resolve(false);
    }
    return new Promise<boolean>((resolve) => {
        activeListener?.(normalized, resolve);
    });
}

export function ConfirmProvider({ children }: { children: React.ReactNode }) {
    const [state, setState] = useState<ActiveConfirm | null>(null);
    const dialogRef = useRef<HTMLDialogElement | null>(null);
    const titleId = useId();
    const descId = useId();

    useEffect(() => {
        activeListener = (opts, resolve) => {
            setState((prev) => {
                prev?.resolve(false);
                return { ...opts, resolve };
            });
        };
        return () => {
            activeListener = null;
        };
    }, []);

    useEffect(() => {
        const el = dialogRef.current;
        if (!el) return;
        if (state) {
            if (!el.open) {
                el.showModal();
            }
        } else if (el.open) {
            el.close();
        }
    }, [state]);

    const settle = (result: boolean) => {
        setState((current) => {
            current?.resolve(result);
            return null;
        });
    };

    const variantStyles: Record<
        ConfirmVariant,
        {
            iconBg: string;
            icon: React.ReactNode;
            confirmBtn: string;
        }
    > = {
        danger: {
            iconBg: 'bg-rose-50 text-rose-600 ring-1 ring-rose-200/80 dark:bg-rose-500/15 dark:text-rose-400 dark:ring-rose-500/30',
            icon: <Trash2 className="h-5 w-5" />,
            confirmBtn:
                'bg-rose-600 text-white hover:bg-rose-700 focus-visible:ring-rose-500/40 shadow-sm',
        },
        warning: {
            iconBg: 'bg-amber-50 text-amber-600 ring-1 ring-amber-200/80 dark:bg-amber-500/15 dark:text-amber-400 dark:ring-amber-500/30',
            icon: <AlertTriangle className="h-5 w-5" />,
            confirmBtn:
                'bg-amber-600 text-white hover:bg-amber-700 focus-visible:ring-amber-500/40 shadow-sm',
        },
        primary: {
            iconBg: 'bg-[#2142e7]/10 text-[#2142e7] ring-1 ring-[#2142e7]/20 dark:bg-[#2142e7]/20 dark:text-[#93c5fd] dark:ring-[#2142e7]/40',
            icon: <CheckCircle2 className="h-5 w-5" />,
            confirmBtn:
                'bg-[#2142e7] text-white hover:bg-[#182fa5] focus-visible:ring-[#2142e7]/40 shadow-sm',
        },
    };

    const style = state ? variantStyles[state.variant] : variantStyles.danger;

    return (
        <>
            {children}
            <dialog
                ref={dialogRef}
                aria-labelledby={titleId}
                aria-describedby={descId}
                onCancel={(e) => {
                    e.preventDefault();
                    settle(false);
                }}
                onClick={(e) => {
                    if (e.target === dialogRef.current) {
                        settle(false);
                    }
                }}
                className="m-auto w-[calc(100%-2rem)] max-w-[420px] rounded-[18px] border border-[#e5e7eb] bg-white p-0 text-left text-[#111827] shadow-2xl backdrop:bg-[#111827]/45 backdrop:backdrop-blur-[3px] dark:border-white/10 dark:bg-[#141417] dark:text-white"
            >
                {state && (
                    <div className="p-5 sm:p-6">
                        <div className="flex items-start gap-3.5">
                            <div
                                className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] ${style.iconBg}`}
                            >
                                {style.icon}
                            </div>
                            <div className="min-w-0 flex-1 pt-0.5">
                                <div className="flex items-start justify-between gap-2">
                                    <h3
                                        id={titleId}
                                        className="text-[15px] font-bold tracking-[-0.015em] text-[#111827] dark:text-white"
                                    >
                                        {state.title}
                                    </h3>
                                    <button
                                        type="button"
                                        onClick={() => settle(false)}
                                        aria-label="Tutup"
                                        className="-mt-1 -mr-1 rounded-lg p-1 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827] dark:hover:bg-white/10 dark:hover:text-white transition-colors"
                                    >
                                        <X className="h-4 w-4" />
                                    </button>
                                </div>
                                <p
                                    id={descId}
                                    className="mt-1.5 text-[13px] leading-relaxed text-[#4b5563] dark:text-[#a1a1aa] break-words"
                                >
                                    {state.message}
                                </p>
                            </div>
                        </div>

                        <div className="mt-6 flex items-center justify-end gap-2.5">
                            <button
                                type="button"
                                onClick={() => settle(false)}
                                className="h-9 rounded-[10px] border border-[#e5e7eb] bg-white px-4 text-xs font-semibold text-[#374151] hover:bg-[#f9fafb] transition-colors dark:border-white/15 dark:bg-white/5 dark:text-[#e4e4e7] dark:hover:bg-white/10"
                            >
                                {state.cancelLabel}
                            </button>
                            <button
                                type="button"
                                autoFocus
                                onClick={() => settle(true)}
                                className={`h-9 rounded-[10px] px-4 text-xs font-semibold transition-colors focus:outline-none focus-visible:ring-2 ${style.confirmBtn}`}
                            >
                                {state.confirmLabel}
                            </button>
                        </div>
                    </div>
                )}
            </dialog>
        </>
    );
}
