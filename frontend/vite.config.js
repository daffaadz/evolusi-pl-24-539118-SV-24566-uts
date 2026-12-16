import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import path from 'path';

export default defineConfig({
  plugins: [vue()],
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src'),
    },
  },
  build: {
    // Emit all font subsets as static files under /assets instead of data: URIs
    // so strict Content-Security-Policy (font-src 'self') never blocks them.
    assetsInlineLimit: 0,
  },
  server: {
    port: 5173,
  },
});
