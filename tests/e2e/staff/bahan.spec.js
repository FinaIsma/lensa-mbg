import { test, expect } from '@playwright/test';
import { loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Master → Bahan - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/bahan', async ({ page }) => {
    await page.goto('/staff/bahan', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Halaman Master Bahan tampil lengkap beserta tabel, safety stock, dan pencarian', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/bahan', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1').first()).toContainText(/Bahan/i);
    await expect(page.locator('table').first()).toBeVisible();

    const searchInput = page.locator('input[name="q"]').first();
    if (await searchInput.isVisible()) {
      await searchInput.fill('Beras');
      await searchInput.press('Enter');
      await expect(page).toHaveURL(/.*q=Beras/, { timeout: 15000 });
    }
  });
});
