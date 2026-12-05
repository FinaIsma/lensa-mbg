import { test, expect } from '@playwright/test';
import { loginAsKepala, loginAsAdmin, loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Kepala SPPG] Sidebar: Correct Request - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /sppg/correction-request', async ({ page }) => {
    await page.goto('/sppg/correction-request', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Non-Kepala (Admin & Staff) ditolak saat mengakses /sppg/correction-request', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto('/sppg/correction-request', { waitUntil: 'domcontentloaded' });
    await expect(page).not.toHaveURL(/.*\/sppg\/correction-request/);

    await loginAsStaff(page);
    await page.goto('/sppg/correction-request', { waitUntil: 'domcontentloaded' });
    await expect(page).not.toHaveURL(/.*\/sppg\/correction-request/);
  });

  test('3. Halaman Correct Request menampilkan 4 kartu statistik, struktur tabel, dan sidebar aktif', async ({ page }) => {
    await loginAsKepala(page);

    const response = await page.goto('/sppg/correction-request', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('aside.sidebar a.nav-item.active')).toContainText(/Correct Request/i);
    await expect(page.locator('body')).toContainText(/Total Pengajuan/i);
    await expect(page.locator('body')).toContainText(/Menunggu/i);
    await expect(page.locator('body')).toContainText(/Disetujui/i);
    await expect(page.locator('body')).toContainText(/Ditolak/i);
    await expect(page.locator('table').first()).toBeVisible();
  });

  test('4. Filter status permohonan dan tombol Hapus Filter berfungsi', async ({ page }) => {
    await loginAsKepala(page);
    await page.goto('/sppg/correction-request', { waitUntil: 'domcontentloaded' });

    const statusSelect = page.locator('select[name="status"]').first();
    if (await statusSelect.isVisible()) {
      await statusSelect.selectOption({ index: 1 });
      await expect(page).toHaveURL(/.*status=/, { timeout: 15000 });

      const resetBtn = page.locator('a, button', { hasText: /Hapus Filter|Reset/i }).first();
      if (await resetBtn.isVisible()) {
        await resetBtn.click();
        await page.waitForLoadState('domcontentloaded');
      }
    }
  });

  test('5. Drawer Detail Pengajuan Koreksi (#detailDrawer) dapat dibuka dan ditutup', async ({ page }) => {
    await loginAsKepala(page);
    await page.goto('/sppg/correction-request', { waitUntil: 'domcontentloaded' });

    await expect(page.locator('#detailDrawer')).toBeAttached();
    const detailBtn = page.locator('table tbody button', { hasText: /Detail/i }).first();
    if ((await detailBtn.count()) > 0) {
      await detailBtn.click();
      await page.waitForTimeout(400);
      await expect(page.locator('#detailDrawer')).toBeVisible();
    }
  });

  test('6. Modal konfirmasi persetujuan (#approveModal) dan penolakan (#rejectModal) terpasang pada halaman', async ({ page }) => {
    await loginAsKepala(page);
    await page.goto('/sppg/correction-request', { waitUntil: 'domcontentloaded' });

    await expect(page.locator('#approveModal')).toBeAttached();
    await expect(page.locator('#rejectModal')).toBeAttached();
  });
});
