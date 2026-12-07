import path from 'node:path'

import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import laravel from 'laravel-vite-plugin'
import { defineConfig } from 'vite'

export default defineConfig({
  plugins: [
    laravel({
      input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/dashboard/main.tsx'],
      refresh: ['resources/views/**', 'app/Livewire/**', 'app/View/**', 'routes/**'],
    }),
    react(),
    tailwindcss(),
  ],
  resolve: {
    alias: {
      '@': path.resolve(import.meta.dirname, 'resources/js/dashboard'),
    },
  },
  build: {
    chunkSizeWarningLimit: 2000,
  },
  server: {
    watch: {
      ignored: ['**/storage/framework/views/**', '**/frontend/**', '**/dashboard/**'],
    },
  },
})
