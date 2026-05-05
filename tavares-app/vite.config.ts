import { defineConfig, loadEnv } from "vite";
import react from "@vitejs/plugin-react";

/** Proxy /api para o PHP embutido; se usar outra porta (ex.: 8081), crie `.env.development.local` com VITE_PHP_BACKEND=http://127.0.0.1:8081 */
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), "");
  const phpBackend = env.VITE_PHP_BACKEND || "http://127.0.0.1:8080";
  return {
    plugins: [react()],
    base: "/tavares/",
    build: {
      outDir: "../tavares",
      emptyOutDir: true,
    },
    server: {
      port: 5173,
      proxy: {
        "/api": { target: phpBackend, changeOrigin: true },
      },
    },
  };
});
