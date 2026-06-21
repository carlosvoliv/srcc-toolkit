import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

// In dev, proxy API calls to the PHP built-in server (npm run api on :8001).
export default defineConfig({
  plugins: [vue()],
  base: './',
  server: {
    port: 5174,
    // The PHP backend is required via a composer path repo, which symlinks the
    // library back to the repo root (containing demo/) — a recursive loop. Keep
    // the file watcher out of it; only the Vue app under src/ needs HMR.
    watch: { ignored: ['**/server/**'] },
    proxy: {
      '/api': { target: 'http://127.0.0.1:8001', changeOrigin: true },
    },
  },
})
