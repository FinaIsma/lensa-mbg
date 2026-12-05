import { test, expect } from '@playwright/test';
import { loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Pengadaan → Pembelian - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/pembelian', async ({ page }) => {
    await page.goto('/staff/pembelian', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Halaman Pembelian (PO) menampilkan daftar PO, filter status, dan modal Buat PO', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/pembelian', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1.page-title')).toContainText(/Pembelian/i);
    await expect(page.locator('table').first()).toBeVisible();

    const statusSelect = page.locator('select[name="status"]').first();
    await statusSelect.selectOption('received');
    await expect(page).toHaveURL(/.*status=received/, { timeout: 20000 });

    // Akses /staff/pembelian/create diarahkan ke /staff/pembelian?action=create
    await page.goto('/staff/pembelian/create', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*action=create/, { timeout: 20000 });
  });

  test('3. Halaman Cetak PO (/staff/pembelian/{id}/print) dapat dibuka jika data PO tersedia', async ({ page }) => {
    await loginAsStaff(page);
    await page.goto('/staff/pembelian', { waitUntil: 'domcontentloaded' });

    const printLink = page.locator('a[href*="/staff/pembelian/"][href*="/print"]').first();
    if ((await printLink.count()) > 0) {
      const href = await printLink.getAttribute('href');
      const response = await page.goto(href, { waitUntil: 'domcontentloaded' });
      await expectHealthyResponse(response);
      await expect(page.locator('body')).toContainText(/PO-/i);
    }
  });
});
