import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import type { ComponentType } from 'react';

const pages = import.meta.glob<{ default: ComponentType<any> }>('./pages/**/*.tsx', {
    eager: true,
});

createInertiaApp({
    title: (title) => {
        const brand =
            document.querySelector<HTMLMetaElement>('meta[name="brand-name"]')?.content || 'SuperNOC';
        return title ? `${title} — ${brand}` : brand;
    },
    resolve: (name) => {
        const page = pages[`./pages/${name}.tsx`];
        if (!page) {
            throw new Error(`Inertia page not found: ./pages/${name}.tsx`);
        }
        return page;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#2142e7',
        showSpinner: false,
    },
});
