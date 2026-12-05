import { test, expect } from '@playwright/test';
import { loginAsKepala, loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Kepala SPPG] Sidebar: Audit Trail - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /sppg/audit-trail', async ({ page }) => {
    await page.goto('/sppg/audit-trail', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Staff SPPG ditolak saat mengakses /sppg/audit-trail', async ({ page }) => {
    await loginAsStaff(page);
    await page.goto('/sppg/audit-trail', { waitUntil: 'domcontentloaded' });
    await expect(page).not.toHaveURL(/.*\/sppg\/audit-trail/);
  });

  test('3. Kepala SPPG melihat Audit Trail khusus unit SPPG miliknya (isolasi multi-tenancy tanpa dropdown SPPG lain)', async ({ page }) => {
    await loginAsKepala(page);

    const response = await page.goto('/sppg/audit-trail', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1.page-title')).toContainText(/Audit Trail/i);
    await expect(page.locator('aside.sidebar a.nav-item.active')).toContainText(/Audit Trail/i);
    await expect(page.locator('select[name="sppg"]')).toHaveCount(0);
    await expect(page.locator('select[name="modul"]')).toBeVisible();
  });

  test('4. Filter modul dan Drawer Detail perubahan data pada Audit Trail Kepala SPPG berfungsi', async ({ page }) => {
    await loginAsKepala(page);
    await page.goto('/sppg/audit-trail', { waitUntil: 'domcontentloaded' });

    const modulSelect = page.locator('select[name="modul"]');
    await modulSelect.selectOption({ index: 1 });
    await expect(page).toHaveURL(/.*modul=/, { timeout: 15000 });

    const detailBtn = page.locator('table tbody button', { hasText: /Detail/i }).first();
    if ((await detailBtn.count()) > 0) {
      await detailBtn.click();
      await page.waitForTimeout(400);
      await expect(page.locator('body')).toContainText(/Detail|Nilai Lama|Nilai Baru|Aktivitas/i);
    }
  });

  test('5. Endpoint Ekspor CSV dan Cetak PDF Audit Trail Kepala SPPG merespons HTTP 200', async ({ page }) => {
    await loginAsKepala(page);

    const csvRes = await page.request.get('/sppg/audit-trail/export/csv');
    expect(csvRes.status()).toBe(200);
    expect(csvRes.headers()['content-type'] || '').toMatch(/text\/csv|application\/octet-stream/i);

    const pdfRes = await page.request.get('/sppg/audit-trail/export/pdf');
    expect(pdfRes.status()).toBe(200);
  });
});
