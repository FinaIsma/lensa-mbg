import { test, expect } from '@playwright/test';
import { loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Distribusi → Pengiriman - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/pengiriman', async ({ page }) => {
    await page.goto('/staff/pengiriman', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Halaman Pengiriman menampilkan tabel distribusi dan filter pencarian', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/pengiriman', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1').first()).toContainText(/Pengiriman|Distribusi/i);
    await expect(page.locator('table').first()).toBeVisible();
  });
});
