import { defineConfig, loadEnv } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const projectRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, projectRoot, '');
    const hosts = (env.VITE_ALLOWED_HOSTS || 'localhost,127.0.0.1')
        .split(',')
        .map((h) => h.trim())
        .filter(Boolean);
    const apiTarget = env.VITE_API_PROXY || 'http://localhost:80';

    return {
        plugins: [react(), tailwindcss()],
        server: {
            host: true,
            port: 5173,
            allowedHosts: hosts,
            proxy: {
                '/api': {
                    target: apiTarget,
                    changeOrigin: true,
                },
            },
        },
        build: {
            outDir: 'dist',
        },
    };
});
