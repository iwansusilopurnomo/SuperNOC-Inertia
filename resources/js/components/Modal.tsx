import { useEffect, type ReactNode } from 'react';
import { X } from '@/components/icons';

interface ModalProps {
    open: boolean;
    onClose: () => void;
    title: string;
    subtitle?: string;
    headerBadge?: ReactNode;
    footer?: ReactNode;
    maxWidth?: 'md' | 'lg' | 'xl' | '2xl';
    children: ReactNode;
}

const widthMap = {
    md: 'max-w-md',
    lg: 'max-w-lg',
    xl: 'max-w-2xl',
    '2xl': 'max-w-4xl',
};

export default function Modal({
    open,
    onClose,
    title,
    subtitle,
    headerBadge,
    footer,
    maxWidth = 'xl',
    children,
}: ModalProps) {
    useEffect(() => {
        if (!open) return;
        const onKeyDown = (e: KeyboardEvent) => {
            if (e.key === 'Escape') onClose();
        };
        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', onKeyDown);
        return () => {
            document.body.style.overflow = '';
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [open, onClose]);

    if (!open) return null;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6">
            <div
                className="fixed inset-0 bg-[#111827]/40 backdrop-blur-[3px] transition-opacity"
                onClick={onClose}
            />
            <div
                className={`relative z-10 w-full ${widthMap[maxWidth]} max-h-[90vh] flex flex-col arcade-floating overflow-hidden`}
            >
                {/* Header */}
                <div className="flex items-start justify-between gap-3 sm:gap-4 border-b border-[#e5e7eb] bg-white px-4 sm:px-6 py-3.5 sm:py-4">
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2.5">
                            <h3 className="text-[17px] font-bold text-[#111827] tracking-[-0.02em] truncate">
                                {title}
                            </h3>
                            {headerBadge}
                        </div>
                        {subtitle && (
                            <p className="mt-1 text-xs text-[#70747d]">{subtitle}</p>
                        )}
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label="Tutup"
                        className="shrink-0 rounded-[10px] border border-[#e5e7eb] bg-[#f9fafb] p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827] transition-colors"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>

                {/* Body */}
                <div className="overflow-y-auto no-scrollbar px-4 sm:px-6 py-4 sm:py-5 bg-[#f9fafb]/50">{children}</div>

                {/* Optional Sticky Footer */}
                {footer && (
                    <div className="border-t border-[#e5e7eb] bg-white px-4 sm:px-6 py-3 sm:py-3.5 flex flex-wrap items-center justify-between gap-2">
                        {footer}
                    </div>
                )}
            </div>
        </div>
    );
}
