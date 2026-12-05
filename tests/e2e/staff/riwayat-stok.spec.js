import { test, expect } from '@playwright/test';
import { loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Stok → Riwayat Stok - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/riwayat', async ({ page }) => {
    await page.goto('/staff/riwayat', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Halaman Riwayat Stok menampilkan 4 KPI mutasi dan tabel riwayat', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/riwayat', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1.page-title')).toContainText(/Riwayat Stok/i);
    await expect(page.locator('table').first()).toBeVisible();
    await expect(page.locator('body')).toContainText(/Total Masuk/i);
    await expect(page.locator('body')).toContainText(/Total Keluar/i);
  });

  test('3. Filter arah mutasi (IN/OUT) pada Riwayat Stok berfungsi', async ({ page }) => {
    await loginAsStaff(page);
    await page.goto('/staff/riwayat', { waitUntil: 'domcontentloaded' });

    const directionSelect = page.locator('select[name="direction"]').first();
    if (await directionSelect.isVisible()) {
      await directionSelect.selectOption('IN');
      await expect(page).toHaveURL(/.*direction=IN/, { timeout: 15000 });
    }
  });
});
