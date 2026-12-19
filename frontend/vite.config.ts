/// <reference types="vitest/config" />
import { fileURLToPath, URL } from 'node:url'
import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

// Dentro do Docker, o código vem do disco do Windows: precisa de polling,
// e o navegador acessa pelo Nginx na porta 8080.
const inDocker = process.env.VITE_DOCKER === '1'

export default defineConfig({
  plugins: [vue(), tailwindcss()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    port: 5173,
    strictPort: true,
    allowedHosts: ['localhost', 'vite'],
    watch: inDocker ? { usePolling: true, interval: 300 } : undefined,
    hmr: inDocker ? { clientPort: 8080 } : undefined,
  },
  test: {
    environment: 'jsdom',
    include: ['src/**/*.spec.ts'],
  },
})
