import { test, expect } from '@playwright/test';
import { loginAsStaff, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Staff SPPG] Sidebar: Pengadaan → Penerimaan - E2E', () => {
  test('1. Guest diarahkan ke /login saat mengakses /staff/penerimaan', async ({ page }) => {
    await page.goto('/staff/penerimaan', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('2. Halaman Penerimaan menampilkan tabel, modal Catat Penerimaan, validasi kosong, & multi-upload foto bukti', async ({ page }) => {
    await loginAsStaff(page);

    const response = await page.goto('/staff/penerimaan', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);
    await expect(page.locator('h1').first()).toContainText(/Penerimaan/i);
    await expect(page.locator('table').first()).toBeVisible();

    await page.getByRole('button', { name: /Catat Penerimaan/i }).first().click();
    await expect(page.locator('#createReceivingModal')).toHaveClass(/open/);

    const fileInput = page.locator('#evidenceFileInput');
    await expect(fileInput).toHaveAttribute('multiple', '');
    await expect(fileInput).toHaveAttribute('name', 'evidence_files[]');

    await page.getByRole('button', { name: /Simpan & Konfirmasi/i }).click();
    await expect(page.locator('#appWarningModal')).toHaveClass(/open/);
  });

  test('3. Halaman Cetak Barcode Lot (/staff/penerimaan/{id}/barcode) dapat dibuka dari penerimaan terkonfirmasi', async ({ page }) => {
    await loginAsStaff(page);
    await page.goto('/staff/penerimaan', { waitUntil: 'domcontentloaded' });

    const barcodeLink = page.locator('a[href*="/staff/penerimaan/"][href*="/barcode"]').first();
    if ((await barcodeLink.count()) > 0) {
      const href = await barcodeLink.getAttribute('href');
      const response = await page.goto(href, { waitUntil: 'domcontentloaded' });
      await expectHealthyResponse(response);
      await expect(page.locator('body')).toContainText(/LOT-/i);
    }
  });

  test('4. Penerimaan terkonfirmasi menyediakan tombol Ajukan Koreksi (Edit) & modal koreksi', async ({ page }) => {
    await loginAsStaff(page);
    await page.goto('/staff/penerimaan?status=confirmed', { waitUntil: 'domcontentloaded' });

    const detailLink = page.locator('a[data-receiving-detail-id]').first();
    if ((await detailLink.count()) > 0) {
      await detailLink.click();
      await expect(page.locator('#receivingDetailDrawer')).toHaveClass(/open/);

      const koreksiBtn = page.locator('#btnDrawerCorrection');
      await expect(koreksiBtn).toBeVisible();
      await koreksiBtn.click();

      await expect(page.locator('#koreksiReceivingModal')).toHaveClass(/open/);
      await expect(page.locator('#koreksiTargetSelect')).toBeVisible();
      await expect(page.locator('#koreksiFieldSelect')).toBeVisible();
      await expect(page.locator('#koreksiNewValueInput')).toBeVisible();
    }
  });
});
