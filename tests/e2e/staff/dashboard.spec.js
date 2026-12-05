import { test, expect } from '@playwright/test';
import { loginAsStaff, loginAsAdmin, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Dashboard - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/dashboard', async ({ page }) => {
    await page.goto('/staff/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Non-Staff (Admin) ditolak saat mengakses /staff/dashboard', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto('/staff/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page).not.toHaveURL(/.*\/staff\/dashboard/);
  });

  test('3. Dashboard Staff menampilkan ringkasan operasional, Peringatan Stok Kritis, & PO Terkini', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/dashboard', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1.page-title')).toContainText(/Dashboard Operasional SPPG/i);
    await expect(page.locator('aside.sidebar a.nav-item.active')).toContainText(/Dashboard/i);
    await expect(page.locator('body')).toContainText(/Peringatan Stok & Logistik Masuk/i);
    await expect(page.locator('body')).toContainText(/Bahan Baku Menipis \/ Kritis/i);
    await expect(page.locator('body')).toContainText(/PO Terkini & Pengadaan Barang/i);

    const restockLink = page.locator('a', { hasText: 'Restock' }).first();
    if ((await restockLink.count()) > 0) {
      await expect(restockLink).toHaveAttribute('href', /\/staff\/pembelian\/create/);
    }
  });
});
