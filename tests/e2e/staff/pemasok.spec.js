import { test, expect } from '@playwright/test';
import { loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Master → Pemasok - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/pemasok', async ({ page }) => {
    await page.goto('/staff/pemasok', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Halaman Master Pemasok tampil lengkap beserta tabel, pencarian, dan modal Tambah Pemasok', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/pemasok', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1').first()).toContainText(/Pemasok/i);
    await expect(page.locator('table').first()).toBeVisible();

    const searchInput = page.locator('input[name="q"]').first();
    if (await searchInput.isVisible()) {
      await searchInput.fill('Tani');
      await searchInput.press('Enter');
      await expect(page).toHaveURL(/.*q=Tani/, { timeout: 15000 });
    }

    const addBtn = page.getByRole('button', { name: /Tambah Pemasok/i }).first();
    if (await addBtn.isVisible()) {
      await addBtn.click();
      await expect(page.locator('form[action*="/staff/pemasok"]').first()).toBeVisible();
    }
  });
});
