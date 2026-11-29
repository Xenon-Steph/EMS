import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// En local, /api, /sanctum et /storage sont relayés vers Laravel (php artisan serve).
const backend = process.env.EMS_BACKEND_URL ?? 'http://localhost:8000';
const proxy = { target: backend, changeOrigin: true };

export default defineConfig({
  plugins: [react()],
  server: { host: 'localhost', port: 5173, strictPort: true, proxy: { '/api': proxy, '/sanctum': proxy, '/storage': proxy } },
});
