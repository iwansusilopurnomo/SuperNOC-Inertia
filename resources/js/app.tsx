import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import type { ComponentType } from 'react';
import { ConfirmProvider } from '@/components/ConfirmDialog';

const pages = import.meta.glob<{ default: ComponentType<any> }>('./pages/**/*.tsx');

createInertiaApp({
    title: (title) => {
        const brand =
            document.querySelector<HTMLMetaElement>('meta[name="brand-name"]')?.content || 'SuperNOC';
        return title ? `${title} — ${brand}` : brand;
    },
    resolve: async (name) => {
        const loader = pages[`./pages/${name}.tsx`];
        if (!loader) {
            throw new Error(`Inertia page not found: ./pages/${name}.tsx`);
        }
        const mod = await loader();
        return mod.default;
    },
    setup({ el, App, props }) {
        if (!el) return;
        createRoot(el).render(
            <ConfirmProvider>
                <App {...props} />
            </ConfirmProvider>
        );
    },
    progress: {
        color: '#2142e7',
        showSpinner: false,
    },
});

if (typeof window !== 'undefined' && 'serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {
            // ignore registration failures in restricted environments
        });
    });
}
