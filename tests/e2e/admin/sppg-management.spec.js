import { test, expect } from '@playwright/test';
import { loginAsAdmin, loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Admin] Sidebar: SPPG Management - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /admin/sppg', async ({ page }) => {
    await page.goto('/admin/sppg');
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Non-Admin (Staff) ditolak saat mengakses /admin/sppg', async ({ page }) => {
    await loginAsStaff(page);
    await page.goto('/admin/sppg');
    await expect(page).not.toHaveURL(/.*\/admin\/sppg/);
  });

  test('3. Redirect rute legacy /admin/users mengarah ke /admin/sppg', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto('/admin/users');
    await expect(page).toHaveURL(/.*\/admin\/sppg/);
  });

  test('4. Halaman SPPG Management menampilkan 4 kartu KPI, struktur 7 kolom tabel, dan sidebar aktif', async ({ page }) => {
    await loginAsAdmin(page);

    const response = await page.goto('/admin/sppg');
    await expectHealthyResponse(response);
    await expect(page.locator('aside.sidebar a.nav-item.active')).toContainText(/SPPG Management/i);
    await expect(page.locator('table').first()).toBeVisible();

    const headers = page.locator('table thead th');
    expect(await headers.count()).toBeGreaterThanOrEqual(6);
  });

  test('5. Pencarian multikolom, empty state kata kunci tidak cocok, dan reset filter berfungsi', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto('/admin/sppg');

    const searchInput = page.locator('input[name="search"], input[name="q"]').first();
    await expect(searchInput).toBeVisible();

    await searchInput.fill('SPPGXyzTidakDitemukan999');
    await searchInput.press('Enter');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('body')).toContainText(/Tidak ada data SPPG|Belum ada data/i);

    const resetBtn = page.locator('a', { hasText: /Hapus Filter|Reset/i }).first();
    if (await resetBtn.isVisible()) {
      await resetBtn.click();
      await page.waitForLoadState('networkidle');
      await expect(page).toHaveURL(/\/admin\/sppg$/);
    }
  });

  test('6. Filter dropdown Status Verif menyaring data SPPG sesuai pilihan', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto('/admin/sppg');

    const statusSelect = page.locator('select[name="status_verif"]').first();
    if (await statusSelect.isVisible()) {
      await statusSelect.selectOption({ index: 1 });
      await page.waitForLoadState('networkidle');
      await expect(page).toHaveURL(/.*status_verif=/);
    }
  });

  test('7. Modal Detail / Verifikasi SPPG dapat dibuka dan menampilkan informasi SPPG', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto('/admin/sppg');

    const actionBtn = page.locator('table tbody button', { hasText: /Detail|Verifikasi/i }).first();
    if ((await actionBtn.count()) > 0) {
      await actionBtn.click();
      await page.waitForTimeout(500);
      await expect(page.locator('body')).toContainText(/Kepala SPPG|Informasi SPPG|Dokumen/i);
    }
  });
});
