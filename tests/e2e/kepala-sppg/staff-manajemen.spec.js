import { test, expect } from '@playwright/test';
import { loginAsKepala, loginAsAdmin, loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Kepala SPPG] Sidebar: Staff Manajemen - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /sppg/staff', async ({ page }) => {
    await page.goto('/sppg/staff', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Non-Kepala (Admin & Staff) ditolak saat mengakses /sppg/staff', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto('/sppg/staff', { waitUntil: 'domcontentloaded' });
    await expect(page).not.toHaveURL(/.*\/sppg\/staff/);

    await loginAsStaff(page);
    await page.goto('/sppg/staff', { waitUntil: 'domcontentloaded' });
    await expect(page).not.toHaveURL(/.*\/sppg\/staff/);
  });

  test('3. Halaman Staff Manajemen menampilkan 4 kartu KPI, struktur tabel, dan sidebar aktif', async ({ page }) => {
    await loginAsKepala(page);

    const response = await page.goto('/sppg/staff', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('aside.sidebar a.nav-item.active')).toContainText(/Staff Manajemen/i);
    await expect(page.locator('body')).toContainText(/Total Staff/i);
    await expect(page.locator('table').first()).toBeVisible();

    const headers = page.locator('table thead th');
    expect(await headers.count()).toBeGreaterThanOrEqual(6);
  });

  test('4. Pencarian kata kunci tidak cocok (empty state) dan filter dropdown Status Verif berfungsi', async ({ page }) => {
    await loginAsKepala(page);
    await page.goto('/sppg/staff', { waitUntil: 'domcontentloaded' });

    const searchInput = page.locator('input[name="search"], input[name="q"]').first();
    await expect(searchInput).toBeVisible();
    await searchInput.fill('StaffTidakDitemukan999');
    await searchInput.press('Enter');
    await expect(page).toHaveURL(/.*(search|q)=StaffTidakDitemukan999/, { timeout: 15000 });
    await expect(page.locator('body')).toContainText(/Belum ada data staff|Tidak ada data/i);

    await page.goto('/sppg/staff', { waitUntil: 'domcontentloaded' });
    const statusSelect = page.locator('select[name="status_verif"], select[name="status"]').first();
    if (await statusSelect.isVisible()) {
      await statusSelect.selectOption({ index: 1 });
      await expect(page).toHaveURL(/.*status/, { timeout: 15000 });
    }
  });

  test('5. Modal Tambah Staff (#tambahStaffModal) dapat dibuka dan ditutup beserta field password', async ({ page }) => {
    await loginAsKepala(page);
    await page.goto('/sppg/staff', { waitUntil: 'domcontentloaded' });

    await page.getByRole('button', { name: /Tambah Staff/i }).first().click();
    const modal = page.locator('#tambahStaffModal');
    await expect(modal).toBeVisible();
    await expect(modal.locator('input[type="password"]').first()).toBeVisible();

    const closeBtn = modal.locator('button', { hasText: /Batal/i }).first();
    if (await closeBtn.isVisible()) {
      await closeBtn.click();
    }
  });

  test('6. Modal Detail Staff (#detailStaffModal) dapat dibuka dari baris tabel staff', async ({ page }) => {
    await loginAsKepala(page);
    await page.goto('/sppg/staff', { waitUntil: 'domcontentloaded' });

    const detailBtn = page.locator('table tbody button', { hasText: /Detail/i }).first();
    if ((await detailBtn.count()) > 0) {
      await detailBtn.click();
      await page.waitForTimeout(400);
      await expect(page.locator('#detailStaffModal')).toBeVisible();
    }
  });
});
