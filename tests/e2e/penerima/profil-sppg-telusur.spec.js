import { test, expect } from '@playwright/test';
import { expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Penerima MBG] Profil SPPG (/s/{kode}) & Telusur Batch (/telusur) - E2E', () => {
  test('1. Navigasi dari Hasil Sekolah ke halaman Profil SPPG (/s/{kode}) menampilkan detail dapur SPPG', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.locator('#tabModeQuick').click();
    await page.locator('#school-search-input').click();
    await page.locator('.school-suggestion-item').first().click();
    await expect(page).toHaveURL(/.*destination_id=\d+/, { timeout: 20000 });

    const sppgLink = page.locator('a[href*="/s/"]').first();
    if ((await sppgLink.count()) > 0) {
      const href = await sppgLink.getAttribute('href');
      const response = await page.goto(href, { waitUntil: 'domcontentloaded' });
      await expectHealthyResponse(response);
      await expect(page).toHaveURL(/.*\/s\//);
      await expect(page.locator('body')).toContainText(/SPPG/i);
    }
  });

  test('2. Tampilan responsif mobile (375px) pada halaman Profil SPPG tanpa horizontal overflow', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.locator('#tabModeQuick').click();
    await page.locator('#school-search-input').click();
    await page.locator('.school-suggestion-item').first().click();
    await expect(page).toHaveURL(/.*destination_id=\d+/, { timeout: 20000 });

    const sppgLink = page.locator('a[href*="/s/"]').first();
    if ((await sppgLink.count()) > 0) {
      const href = await sppgLink.getAttribute('href');
      const response = await page.goto(href, { waitUntil: 'domcontentloaded' });
      await expectHealthyResponse(response);

      const hasHorizontalOverflow = await page.evaluate(() => {
        return document.documentElement.scrollWidth > document.documentElement.clientWidth + 2;
      });
      expect(hasHorizontalOverflow).toBe(false);
    }
  });

  test('3. Kode SPPG tidak ditemukan pada /s/{kode} ditangani aman tanpa error server 500', async ({ page }) => {
    const response = await page.goto('/s/SPPG-TIDAK-ADA-99999', { waitUntil: 'domcontentloaded' });
    expect(response).not.toBeNull();
    expect(response.status()).toBeLessThan(500);
  });

  test('4. Halaman penelusuran keterlacakan (/telusur) menangani kode batch tidak ditemukan tanpa error 500', async ({ page }) => {
    const response = await page.goto('/telusur/BTH-TIDAK-ADA-999', { waitUntil: 'domcontentloaded' });
    expect(response).not.toBeNull();
    expect(response.status()).toBeLessThan(500);
  });
});
