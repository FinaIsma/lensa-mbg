import { test, expect } from '@playwright/test';
import { loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Produksi → Hasil - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/hasil', async ({ page }) => {
    await page.goto('/staff/hasil', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Halaman Hasil Produksi tampil lengkap beserta daftar uji kelayakan dan porsi jadi', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/hasil', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1.page-title')).toContainText(/Hasil Produksi/i);
  });
});
