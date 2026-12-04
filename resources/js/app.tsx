import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import type { ComponentType } from 'react';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const pages = import.meta.glob<ComponentType>('./pages/**/*.tsx', {
    import: 'default',
});

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => {
        const page = pages[`./pages/${name}.tsx`];

        if (!page) {
            throw new Error(`Página de Inertia no encontrada: ./pages/${name}.tsx`);
        }

        return page();
    },
    strictMode: true,
    progress: {
        color: '#4B5563',
    },
});
