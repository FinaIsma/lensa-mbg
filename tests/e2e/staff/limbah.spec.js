import { test, expect } from '@playwright/test';
import { loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Distribusi → Limbah - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/limbah', async ({ page }) => {
    await page.goto('/staff/limbah', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Halaman Pencatatan Limbah menampilkan 4 KPI, tabel, dan modal Catat Limbah dengan Foto Bukti Fisik', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/limbah', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1').first()).toContainText(/Pencatatan Limbah/i);
    await expect(page.locator('body')).toContainText(/Susut Pengolahan/i);
    await expect(page.locator('body')).toContainText(/Makanan Sisa/i);
    await expect(page.locator('body')).toContainText(/Surplus Porsi/i);
    await expect(page.locator('body')).toContainText(/Bahan Dibuang/i);
    await expect(page.locator('table').first()).toBeVisible();

    await page.getByRole('button', { name: /Catat Limbah/i }).first().click();
    await expect(page.locator('#limbah_evidence_file_input')).toBeAttached();
  });

  test('3. Tombol Ajukan Koreksi pada baris limbah membuka modal pengajuan pembatalan (void)', async ({ page }) => {
    await loginAsStaff(page);
    await page.goto('/staff/limbah', { waitUntil: 'domcontentloaded' });

    const koreksiBtn = page.locator('.btn-ajukan-koreksi').first();
    if ((await koreksiBtn.count()) > 0) {
      await koreksiBtn.click();
      await expect(page.locator('body')).toContainText(/Ajukan Koreksi Pembatalan/i);
    }
  });
});
