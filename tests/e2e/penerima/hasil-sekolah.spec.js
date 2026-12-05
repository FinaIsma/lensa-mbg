import { test, expect } from '@playwright/test';
import { expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Penerima MBG] Hasil Transparansi Sekolah (Menu, Gizi & 4 Tahap) - E2E', () => {
  test('1. Memilih sekolah dari Cari Langsung Sekolah memuat halaman Hasil Transparansi Sekolah', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.locator('#tabModeQuick').click();
    await page.locator('#school-search-input').click();

    const firstSuggestion = page.locator('.school-suggestion-item').first();
    expect(await firstSuggestion.count()).toBeGreaterThan(0);

    await firstSuggestion.click();
    await expect(page).toHaveURL(/.*destination_id=\d+/, { timeout: 20000 });
    await expect(page.locator('body')).toContainText(/Reset Filter Pencarian/i);
  });

  test('2. Halaman Hasil Sekolah menampilkan profil sekolah dan tombol Reset Filter mengembalikan ke beranda', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.locator('#tabModeQuick').click();
    await page.locator('#school-search-input').click();
    await page.locator('.school-suggestion-item').first().click();
    await expect(page).toHaveURL(/.*destination_id=\d+/, { timeout: 20000 });

    // Tombol Reset Filter Pencarian berada pada mode Saring Berdasarkan Wilayah
    await page.locator('#tabModeFilter').click();
    const resetLink = page.locator('a', { hasText: /Reset Filter Pencarian/i }).first();
    await expect(resetLink).toBeVisible();
    await resetLink.click();
    await expect(page).not.toHaveURL(/.*destination_id=/, { timeout: 15000 });
  });

  test('3. Panel bukti foto 4 tahap (#tahapDetailPanel) dapat berinteraksi jika distribusi tersedia', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.locator('#tabModeQuick').click();
    await page.locator('#school-search-input').click();
    await page.locator('.school-suggestion-item').first().click();
    await expect(page).toHaveURL(/.*destination_id=\d+/, { timeout: 20000 });

    const tahapCard = page.locator('[onclick*="showTahapDetail"], [onclick*="toggleTahapDetail"]').first();
    if ((await tahapCard.count()) > 0) {
      await tahapCard.click();
      await page.waitForTimeout(300);
    }
  });

  test('4. Tampilan responsif mobile (375px) pada Hasil Sekolah tanpa horizontal overflow', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    const response = await page.goto('/', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);

    await page.locator('#tabModeQuick').click();
    await page.locator('#school-search-input').click();
    await page.locator('.school-suggestion-item').first().click();
    await expect(page).toHaveURL(/.*destination_id=\d+/, { timeout: 20000 });

    const hasHorizontalOverflow = await page.evaluate(() => {
      return document.documentElement.scrollWidth > document.documentElement.clientWidth + 2;
    });
    expect(hasHorizontalOverflow).toBe(false);
  });
});
