import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

export default defineConfig({
  plugins: [react()],
  // Forward /api to PHP, so the browser sees one origin and needs no CORS
  server: { proxy: { '/api': 'http://localhost:8000' } },
})
