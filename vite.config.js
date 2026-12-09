import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

const inDocker = process.env.DOCKER === '1';
const publicHost = process.env.DEV_PUBLIC_HOST || '';
const explicitOrigin = (process.env.DEV_PUBLIC_ORIGIN || '').replace(/\/$/, '');
const explicitAppOrigin = (process.env.DEV_APP_ORIGIN || '').replace(/\/$/, '');
const vitePublicOrigin = explicitOrigin || (publicHost ? `http://${publicHost}:5173` : 'http://localhost:5173');
const localAppOrigin = publicHost ? `http://${publicHost}:8001` : 'http://localhost:8001';
const appOrigin = explicitAppOrigin || localAppOrigin;
const corsOrigins = [...new Set([appOrigin, vitePublicOrigin, localAppOrigin])];

function hmrForPublicOrigin(origin) {
    try {
        const url = new URL(origin);
        const https = url.protocol === 'https:';

        return {
            host: url.hostname,
            protocol: https ? 'wss' : 'ws',
            clientPort: url.port ? Number(url.port) : (https ? 443 : 80),
            overlay: false,
        };
    } catch {
        return null;
    }
}

export default defineConfig({
    plugins: [
        tailwindcss(),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
            fonts: [
                bunny('Nunito', {
                    weights: [300, 400, 500, 600, 700],
                    subsets: ['latin'],
                }),
            ],
        }),
        react(),
    ],
    server: {
        // Chromium ignora host IPv6 ([::1]) na CSP. 127.0.0.1 entra em script-src no ambiente local.
        // No container o processo escuta em 0.0.0.0. DEV_PUBLIC_HOST é o IP que o navegador alcança.
        host: inDocker ? '0.0.0.0' : '127.0.0.1',
        // O navegador chega pelo IP do Tailscale, não por localhost.
        allowedHosts: inDocker ? true : undefined,
        port: 5173,
        strictPort: true,
        origin: inDocker ? vitePublicOrigin : undefined,
        cors: inDocker
            ? { origin: corsOrigins }
            : true,
        hmr: explicitOrigin
            ? (hmrForPublicOrigin(explicitOrigin) ?? {
                host: inDocker ? (publicHost || 'localhost') : '127.0.0.1',
                clientPort: 5173,
            })
            : {
                host: inDocker ? (publicHost || 'localhost') : '127.0.0.1',
                clientPort: 5173,
            },
        watch: {
            ignored: ['**/storage/framework/views/**'],
            usePolling: inDocker,
        },
    },
    build: {
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('maplibre-gl')) {
                        return 'maplibre';
                    }
                    if (id.includes('framer-motion')) {
                        return 'motion';
                    }
                },
            },
        },
    },
});
