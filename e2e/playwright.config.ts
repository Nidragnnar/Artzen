import { defineConfig, devices } from '@playwright/test'

// Testa o sistema inteiro rodando no Docker (docker compose up -d)
export default defineConfig({
  testDir: './tests',
  outputDir: './test-results',
  // Fluxos longos contra o ambiente Docker (código no disco do Windows, vários testes em paralelo)
  timeout: 90_000,
  // Mais processos que isso disputam o mesmo ambiente e estouram o tempo (não é defeito do app)
  workers: 3,
  expect: { timeout: 10_000 },
  reporter: [['list'], ['html', { open: 'never', outputFolder: './playwright-report' }]],
  use: {
    baseURL: process.env.E2E_BASE_URL ?? 'http://localhost:8080',
    locale: 'pt-BR',
    screenshot: 'only-on-failure',
    trace: 'retain-on-failure',
  },
  projects: [
    { name: 'desktop', use: { ...devices['Desktop Chrome'] } },
    { name: 'celular', use: { ...devices['Pixel 7'] } },
  ],
})
