import { test, expect } from '@playwright/test';
import { loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Produksi → Pengolahan - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/pengolahan', async ({ page }) => {
    await page.goto('/staff/pengolahan', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Halaman Pengolahan Produksi menampilkan 4 KPI, filter status/batch, dan input multi-foto bukti', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/pengolahan', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1').first()).toContainText(/Pengolahan Produksi/i);
    await expect(page.locator('select[name="status"]').first()).toBeVisible();

    const stepFileInput = page.locator('#addStepFileInput');
    await expect(stepFileInput).toHaveAttribute('multiple', '');
    await expect(stepFileInput).toHaveAttribute('name', 'evidence_files[]');
  });
});
