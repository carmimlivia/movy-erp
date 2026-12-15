import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// Em desenvolvimento, /api vai para o Laravel. Assim o cookie de sessão fica na mesma origem.
export default defineConfig({
  plugins: [react()],
  server: {
    host: true,
    port: 5173,
    proxy: { '/api': { target: process.env.MOVY_API_URL ?? 'http://localhost:8000', changeOrigin: false } },
  },
});
