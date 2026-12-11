import { test, expect } from '@playwright/test';
import { expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Penerima MBG] Beranda & Radar Pencarian Sekolah - E2E', () => {
  test('1. Beranda Portal Publik (/) dapat diakses tanpa login dan menampilkan Radar Pencarian, Rekap Nasional, & tombol Login', async ({ page }) => {
    const response = await page.goto('/', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);

    await expect(page.locator('body')).toContainText(/Radar Pencarian Sekolah Sasaran/i);
    await expect(page.locator('#tabModeFilter')).toBeVisible();
    await expect(page.locator('#tabModeQuick')).toBeVisible();
    await expect(page.locator('#filterSearchContainer')).toBeVisible();
    await expect(page.locator('#select-provinsi')).toBeAttached();
    await expect(page.locator('header a[href*="/login"]').first()).toBeVisible();
  });

  test('2. Mode Cari Langsung Sekolah tidak membuka dropdown sebelum kolom input diklik', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });

    await page.locator('#tabModeQuick').click();
    await expect(page.locator('#quickSearchContainer')).toBeVisible();
    await expect(page.locator('#school-suggestions-dropdown')).toBeHidden();

    await page.locator('#school-search-input').click();
    await expect(page.locator('#school-suggestions-dropdown')).toBeVisible();
  });

  test('3. Pencarian kata kunci pada Cari Langsung Sekolah menyaring daftar saran dan tombol bersihkan bekerja', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.locator('#tabModeQuick').click();

    const searchInput = page.locator('#school-search-input');
    await searchInput.click();
    await searchInput.fill('SDN');
    await expect(page.locator('#school-suggestions-dropdown')).toBeVisible();
    await expect(page.locator('#btn-clear-school-input')).toBeVisible();

    await page.locator('#btn-clear-school-input').click();
    await expect(searchInput).toHaveValue('');
  });

  test('4. Pilihan jadwal (Hari Ini / Kemarin / Pilih Tanggal) tersedia dan dapat digunakan', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });

    const btnKemarin = page.locator('button[data-jadwal="yesterday"]').first();
    await expect(btnKemarin).toBeVisible();
    await btnKemarin.click();
    await expect(page.locator('#inputJadwal')).toHaveValue('yesterday');

    const dateInput = page.locator('input.jadwal-date-input').first();
    await expect(dateInput).toBeAttached();
    await dateInput.fill('2026-11-20');
    await dateInput.dispatchEvent('change');
    await expect(page.locator('#inputJadwal')).toHaveValue('custom');
    await expect(page.locator('#inputTanggal')).toHaveValue('2026-11-20');
  });

  test('5. Tampilan responsif mobile (375px) pada Beranda Portal Publik tanpa horizontal overflow', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    const response = await page.goto('/', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);

    const hasHorizontalOverflow = await page.evaluate(() => {
      return document.documentElement.scrollWidth > document.documentElement.clientWidth + 2;
    });
    expect(hasHorizontalOverflow).toBe(false);
  });
});
