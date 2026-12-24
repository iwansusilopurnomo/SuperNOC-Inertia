import { useState } from 'react';
import { router } from '@inertiajs/react';
import { BellRing, ChevronLeft, ChevronRight, CheckCircle2 } from '@/components/icons';
import Modal from '@/components/Modal';

export interface DashboardAnnouncement {
    id: number;
    title: string;
    version: string | null;
    type: 'update' | 'feature' | 'maintenance' | 'info' | string;
    content: string;
    published_at: string | null;
}

const TYPE_META: Record<string, { label: string; badge: string }> = {
    update: {
        label: 'Update Sistem',
        badge: 'bg-[#2142e7]/10 text-[#2142e7] border-[#2142e7]/20',
    },
    feature: {
        label: 'Fitur Baru',
        badge: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    },
    maintenance: {
        label: 'Maintenance',
        badge: 'bg-amber-50 text-amber-800 border-amber-200',
    },
    info: {
        label: 'Informasi',
        badge: 'bg-sky-50 text-sky-700 border-sky-200',
    },
};

export function getAnnouncementTypeMeta(type: string) {
    return TYPE_META[type] ?? TYPE_META.info;
}

interface DashboardAnnouncementModalProps {
    announcements: DashboardAnnouncement[];
}

export default function DashboardAnnouncementModal({
    announcements,
}: DashboardAnnouncementModalProps) {
    const [dismissedIds, setDismissedIds] = useState<number[]>([]);
    const [index, setIndex] = useState(0);
    const [submitting, setSubmitting] = useState(false);

    const visible = announcements.filter((a) => !dismissedIds.includes(a.id));
    if (visible.length === 0) {
        return null;
    }

    const safeIndex = Math.min(index, visible.length - 1);
    const current = visible[safeIndex];
    const meta = getAnnouncementTypeMeta(current.type);

    const markCurrentRead = () => {
        if (submitting) return;
        setSubmitting(true);
        router.post(
            `/announcements/${current.id}/read`,
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setDismissedIds((prev) => [...prev, current.id]);
                    setIndex(0);
                },
                onFinish: () => setSubmitting(false),
            }
        );
    };

    const markAllRead = () => {
        if (submitting) return;
        setSubmitting(true);
        router.post(
            '/announcements/read-all',
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setDismissedIds(announcements.map((a) => a.id));
                    setIndex(0);
                },
                onFinish: () => setSubmitting(false),
            }
        );
    };

    return (
        <Modal
            open
            onClose={markCurrentRead}
            title={current.title}
            subtitle={current.published_at ? `Dipublikasikan ${current.published_at}` : 'Info terbaru SuperNOC'}
            headerBadge={
                <div className="flex items-center gap-1.5">
                    <span className={`rounded-full border px-2.5 py-0.5 text-[10px] font-semibold ${meta.badge}`}>
                        {meta.label}
                    </span>
                    {current.version && (
                        <span className="rounded-full bg-[#f3f4f6] border border-[#e5e7eb] px-2 py-0.5 font-mono text-[10px] font-semibold text-[#374151]">
                            {current.version}
                        </span>
                    )}
                </div>
            }
            maxWidth="lg"
            footer={
                <div className="flex flex-wrap items-center justify-between gap-2 w-full">
                    <div className="flex items-center gap-2">
                        {visible.length > 1 && (
                            <>
                                <button
                                    type="button"
                                    disabled={safeIndex === 0}
                                    onClick={() => setIndex((i) => Math.max(0, i - 1))}
                                    className="arcade-btn-ghost h-9 w-9 p-0 inline-flex items-center justify-center disabled:opacity-40"
                                    aria-label="Sebelumnya"
                                >
                                    <ChevronLeft className="h-4 w-4" />
                                </button>
                                <span className="text-[11px] font-medium text-[#70747d] tabular-nums">
                                    {safeIndex + 1} / {visible.length}
                                </span>
                                <button
                                    type="button"
                                    disabled={safeIndex >= visible.length - 1}
                                    onClick={() => setIndex((i) => Math.min(visible.length - 1, i + 1))}
                                    className="arcade-btn-ghost h-9 w-9 p-0 inline-flex items-center justify-center disabled:opacity-40"
                                    aria-label="Berikutnya"
                                >
                                    <ChevronRight className="h-4 w-4" />
                                </button>
                            </>
                        )}
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {visible.length > 1 && (
                            <button
                                type="button"
                                disabled={submitting}
                                onClick={markAllRead}
                                className="arcade-btn-ghost h-9 px-3.5 text-xs disabled:opacity-60"
                            >
                                Tandai Semua Dibaca
                            </button>
                        )}
                        <button
                            type="button"
                            disabled={submitting}
                            onClick={markCurrentRead}
                            className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5 disabled:opacity-60"
                        >
                            <CheckCircle2 className="h-3.5 w-3.5" />
                            {submitting ? 'Menyimpan...' : 'Mengerti & Tutup'}
                        </button>
                    </div>
                </div>
            }
        >
            <div className="space-y-3">
                <div className="flex items-start gap-3 rounded-[14px] border border-[#e5e7eb] bg-white p-4">
                    <div className="h-9 w-9 shrink-0 rounded-[10px] bg-[#2142e7]/10 text-[#2142e7] flex items-center justify-center">
                        <BellRing className="h-4 w-4" />
                    </div>
                    <div className="min-w-0 flex-1 whitespace-pre-wrap text-[13px] leading-relaxed text-[#374151]">
                        {current.content}
                    </div>
                </div>
            </div>
        </Modal>
    );
}
