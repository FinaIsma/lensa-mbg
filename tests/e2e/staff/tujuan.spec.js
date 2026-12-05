import { test, expect } from '@playwright/test';
import { loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Master → Tujuan - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/tujuan', async ({ page }) => {
    await page.goto('/staff/tujuan', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Halaman Master Tujuan tampil lengkap beserta daftar sekolah sasaran dan pencarian', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/tujuan', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1').first()).toContainText(/Tujuan/i);
    await expect(page.locator('table').first()).toBeVisible();

    const searchInput = page.locator('input[name="q"]').first();
    if (await searchInput.isVisible()) {
      await searchInput.fill('SDN');
      await searchInput.press('Enter');
      await expect(page).toHaveURL(/.*q=SDN/, { timeout: 15000 });
    }
  });
});
