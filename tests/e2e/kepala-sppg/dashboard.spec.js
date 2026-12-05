import { test, expect } from '@playwright/test';
import { loginAsKepala, loginAsAdmin, loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Kepala SPPG] Sidebar: Dashboard - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /sppg/dashboard', async ({ page }) => {
    await page.goto('/sppg/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Non-Kepala (Admin & Staff) ditolak saat mengakses /sppg/dashboard', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto('/sppg/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page).not.toHaveURL(/.*\/sppg\/dashboard/);

    await loginAsStaff(page);
    await page.goto('/sppg/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page).not.toHaveURL(/.*\/sppg\/dashboard/);
  });

  test('3. Dashboard Kepala SPPG tampil lengkap beserta metrik operasional dan sidebar aktif', async ({ page }) => {
    await loginAsKepala(page);

    const response = await page.goto('/sppg/dashboard', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1').first()).toBeVisible();
    await expect(page.locator('aside.sidebar a.nav-item.active')).toContainText(/Dashboard/i);
  });

  test('4. Navigasi sidebar Kepala SPPG (Correct Request, Audit Trail, Staff Manajemen) berfungsi', async ({ page }) => {
    await loginAsKepala(page);
    await expect(page).toHaveURL(/.*\/sppg\/dashboard/);

    await page.locator('aside.sidebar a', { hasText: /Correct Request/i }).click();
    await expect(page).toHaveURL(/.*\/sppg\/correction/, { timeout: 20000 });

    await page.locator('aside.sidebar a', { hasText: /Audit Trail/i }).click();
    await expect(page).toHaveURL(/.*\/sppg\/audit/, { timeout: 20000 });

    await page.locator('aside.sidebar a', { hasText: /Staff Manajemen/i }).click();
    await expect(page).toHaveURL(/.*\/sppg\/staff/, { timeout: 20000 });
  });

  test('5. Modal Profil SPPG dan modal Konfirmasi Logout di header Kepala SPPG tersedia', async ({ page }) => {
    await loginAsKepala(page);
    await page.goto('/sppg/dashboard', { waitUntil: 'domcontentloaded' });

    await expect(page.locator('#profilModal')).toBeAttached();
    await expect(page.locator('#passwordModal')).toBeAttached();
    await expect(page.locator('#logoutConfirmModal')).toBeAttached();
  });
});
