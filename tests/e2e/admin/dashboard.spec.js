import { test, expect } from '@playwright/test';
import { loginAsAdmin, loginAsKepala, loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Admin] Sidebar: Dashboard - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /admin/dashboard', async ({ page }) => {
    await page.goto('/admin/dashboard');
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Non-Admin (Staff & Kepala SPPG) ditolak saat mengakses /admin/dashboard', async ({ page }) => {
    await loginAsStaff(page);
    await page.goto('/admin/dashboard');
    await expect(page).not.toHaveURL(/.*\/admin\/dashboard/);

    await loginAsKepala(page);
    await page.goto('/admin/dashboard');
    await expect(page).not.toHaveURL(/.*\/admin\/dashboard/);
  });

  test('3. Dashboard Admin menampilkan judul, 4 kartu KPI, dan status sidebar aktif', async ({ page }) => {
    await loginAsAdmin(page);

    const response = await page.goto('/admin/dashboard');
    await expectHealthyResponse(response);
    await expect(page.locator('aside.sidebar a.nav-item.active')).toContainText(/Dashboard/i);

    const bodyText = page.locator('body');
    await expect(bodyText).toContainText(/Total SPPG/i);
    await expect(bodyText).toContainText(/Belum Verifikasi|Menunggu/i);
    await expect(bodyText).toContainText(/Aktif/i);
    await expect(bodyText).toContainText(/Nonaktif/i);
  });

  test('4. Grafik analitik (canvas Chart.js) dan filter periode/tahun tampil pada Dashboard Admin', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto('/admin/dashboard');

    const canvasCount = await page.locator('canvas').count();
    expect(canvasCount).toBeGreaterThan(0);

    const yearSelect = page.locator('select').first();
    if (await yearSelect.isVisible()) {
      await expect(yearSelect).toBeEnabled();
    }
  });

  test('5. Navigasi sidebar dari Dashboard Admin ke SPPG Management & Audit Trail berfungsi', async ({ page }) => {
    await loginAsAdmin(page);
    await expect(page).toHaveURL(/.*\/admin\/dashboard/);

    await page.locator('aside.sidebar a', { hasText: /SPPG Management/i }).click();
    await expect(page).toHaveURL(/.*\/admin\/sppg/, { timeout: 20000 });

    await page.locator('aside.sidebar a', { hasText: /Audit Trail/i }).click();
    await expect(page).toHaveURL(/.*\/admin\/audit/, { timeout: 20000 });
  });
});
