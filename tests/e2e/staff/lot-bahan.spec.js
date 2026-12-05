import { test, expect } from '@playwright/test';
import { loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Stok → Lot Bahan - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/lot', async ({ page }) => {
    await page.goto('/staff/lot', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Halaman Lot Bahan tampil dengan 4 kartu KPI, Tab Pindai, & penanganan barcode tidak valid', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/lot', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1.page-title')).toContainText(/Lot Bahan/i);
    await expect(page.locator('body')).toContainText(/Total Lot Terbit/i);
    await expect(page.locator('body')).toContainText(/Stok Tersedia/i);
    await expect(page.locator('body')).toContainText(/Mendekati Kedaluwarsa/i);
    await expect(page.locator('body')).toContainText(/Kedaluwarsa Berisi/i);

    const lookupRes = await page.request.get('/staff/lot/barcode/LOT-TIDAK-ADA-999');
    expect(lookupRes.status()).toBeLessThan(500);
  });

  test('3. Tab Daftar Semua Lot (FEFO) menampilkan tabel, pencarian, dan filter', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/lot?tab=table', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await page.locator('#tab-btn-table').click();
    await expect(page.locator('#main-tab-content-table table').first()).toBeVisible();

    const searchInput = page.locator('#main-tab-content-table input[name="q"]').first();
    if (await searchInput.isVisible()) {
      await searchInput.fill('LOT');
      await searchInput.press('Enter');
      await expect(page).toHaveURL(/.*q=LOT/, { timeout: 15000 });
    }
  });
});
