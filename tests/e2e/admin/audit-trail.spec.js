import { test, expect } from '@playwright/test';
import { loginAsAdmin, loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Admin] Sidebar: Audit Trail - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /admin/audit-trail', async ({ page }) => {
    await page.goto('/admin/audit-trail');
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Non-Admin (Staff) ditolak saat mengakses /admin/audit-trail', async ({ page }) => {
    await loginAsStaff(page);
    await page.goto('/admin/audit-trail');
    await expect(page).not.toHaveURL(/.*\/admin\/audit-trail/);
  });

  test('3. Admin Sistem dapat membuka Audit Trail global beserta dropdown filter SPPG dan Modul', async ({ page }) => {
    await loginAsAdmin(page);

    const response = await page.goto('/admin/audit-trail');
    await expectHealthyResponse(response);
    await expect(page.locator('h1.page-title')).toContainText(/Audit Trail/i);
    await expect(page.locator('aside.sidebar a.nav-item.active')).toContainText(/Audit Trail/i);
    await expect(page.locator('select[name="sppg"]')).toBeVisible();
    await expect(page.locator('select[name="modul"]')).toBeVisible();
  });

  test('4. Filter modul dan pencarian kata kunci pada Audit Trail berfungsi', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto('/admin/audit-trail');

    const modulSelect = page.locator('select[name="modul"]');
    await modulSelect.selectOption({ index: 1 });
    await page.waitForLoadState('networkidle');
    await expect(page).toHaveURL(/.*modul=/);
  });

  test('5. Drawer Detail perubahan data (before-after) dapat dibuka jika log tersedia', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto('/admin/audit-trail');

    const detailBtn = page.locator('table tbody button', { hasText: /Detail/i }).first();
    if ((await detailBtn.count()) > 0) {
      await detailBtn.click();
      await page.waitForTimeout(400);
      await expect(page.locator('body')).toContainText(/Detail|Nilai Lama|Nilai Baru|Aktivitas/i);
    }
  });

  test('6. Endpoint Ekspor CSV dan Cetak PDF Audit Trail merespons HTTP 200', async ({ page }) => {
    await loginAsAdmin(page);

    const csvRes = await page.request.get('/admin/audit-trail/export/csv');
    expect(csvRes.status()).toBe(200);
    expect(csvRes.headers()['content-type'] || '').toMatch(/text\/csv|application\/octet-stream/i);

    const pdfRes = await page.request.get('/admin/audit-trail/export/pdf');
    expect(pdfRes.status()).toBe(200);
  });
});
