import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'
import vuetify from 'vite-plugin-vuetify'

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const target = env.API_PROXY_TARGET || 'http://127.0.0.1:8000'

  return {
    plugins: [
      vue(),
      vuetify({ autoImport: true }),
    ],
    server: {
      proxy: {
        '/api': {
          target,
          changeOrigin: true,
          configure(proxy) {
            proxy.on('error', (err) => {
              console.error(
                `[vite] Proxy /api → ${target} failed (uruchom backend, np. symfony server:start lub php -S 127.0.0.1:8000 -t public):`,
                err.message
              )
            })
          },
        },
      },
    },
  }
})
