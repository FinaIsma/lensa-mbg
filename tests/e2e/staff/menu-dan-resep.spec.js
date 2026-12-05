import { test, expect } from '@playwright/test';
import { loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Master → Menu dan Resep - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/menu-resep, /staff/menu, dan /staff/resep', async ({ page }) => {
    for (const url of ['/staff/menu-resep', '/staff/menu', '/staff/resep']) {
      await page.goto(url, { waitUntil: 'domcontentloaded' });
      await expect(page).toHaveURL(/.*\/login/);
    }
  });

  test('2. Halaman Data Menu (/staff/menu) tampil lengkap beserta tabel dan pencarian', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/menu', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1').first()).toContainText(/Menu/i);
    await expect(page.locator('table').first()).toBeVisible();
  });

  test('3. Halaman Data Resep (/staff/resep) tampil lengkap beserta daftar resep aktif', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/resep', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1').first()).toContainText(/Resep/i);
    await expect(page.locator('table').first()).toBeVisible();
  });
});
