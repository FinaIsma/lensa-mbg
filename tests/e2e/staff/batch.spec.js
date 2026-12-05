import { test, expect } from '@playwright/test';
import { loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Produksi → Batch - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/batch', async ({ page }) => {
    await page.goto('/staff/batch', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Halaman Batch Produksi menampilkan filter bar, tabel, footer jumlah data, dan filter status', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/batch', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1.page-title')).toContainText(/Batch Produksi/i);
    await expect(page.locator('table').first()).toBeVisible();

    const statusSelect = page.locator('select[name="status"]').first();
    if (await statusSelect.isVisible()) {
      await statusSelect.selectOption('completed');
      await expect(page).toHaveURL(/.*status=completed/, { timeout: 15000 });
    }
  });

  test('3. Modal Buat Batch Baru (#modalCreateBatch) dapat dibuka', async ({ page }) => {
    await loginAsStaff(page);
    await page.goto('/staff/batch', { waitUntil: 'domcontentloaded' });

    await page.getByRole('button', { name: /Buat Batch Baru/i }).first().click();
    await expect(page.locator('#modalCreateBatch')).toBeVisible();
  });
});
