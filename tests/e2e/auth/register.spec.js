import { test, expect } from '@playwright/test';
import { loginAsAdmin, expectHealthyResponse } from '../helpers/auth.js';

test.describe('[Auth] Register SPPG - E2E', () => {
  test('1. Halaman Register (/register) menampilkan struktur form pendaftaran SPPG lengkap', async ({ page }) => {
    const response = await page.goto('/register', { waitUntil: 'domcontentloaded' });
    await expectHealthyResponse(response);

    await expect(page.locator('#alamat_sppg')).toBeVisible();
    await expect(page.locator('#provinsi')).toBeVisible();
    await expect(page.locator('#kabupaten_kota')).toBeVisible();
    await expect(page.locator('#kecamatan')).toBeVisible();
    await expect(page.locator('#foto_ktp')).toBeAttached();
    await expect(page.locator('#foto_kantor_sppg')).toBeAttached();
    await expect(page.locator('#foto_surat_resmi')).toBeAttached();
    await expect(page.locator('#syarat_ketentuan')).toBeVisible();
    await expect(page.locator('#submitBtn')).toBeVisible();
  });

  test('2. Proteksi tombol Daftar (#submitBtn) via checkbox Syarat & Ketentuan (#syarat_ketentuan) dan persetujuan modal', async ({ page }) => {
    await page.goto('/register', { waitUntil: 'domcontentloaded' });

    const checkbox = page.locator('#syarat_ketentuan');
    const submitBtn = page.locator('#submitBtn');

    await expect(checkbox).not.toBeChecked();
    await expect(submitBtn).toBeDisabled();

    // Klik checkbox langsung -> membuka modal Syarat & Ketentuan terlebih dahulu
    await checkbox.click();
    await expect(page.locator('#termsModal')).toBeVisible();

    // Klik tombol Setuju pada modal -> checkbox tercentang & tombol Daftar aktif
    await page.locator('#btnAgreeTerms').click();
    await expect(checkbox).toBeChecked();
    await expect(submitBtn).toBeEnabled();

    // Hapus centang -> tombol Daftar kembali nonaktif
    await checkbox.click();
    await expect(checkbox).not.toBeChecked();
    await expect(submitBtn).toBeDisabled();
  });

  test('3. Pop-up modal Syarat & Ketentuan (#termsModal) dapat dibuka dari tautan #btnOpenTerms', async ({ page }) => {
    await page.goto('/register', { waitUntil: 'domcontentloaded' });

    await page.locator('#btnOpenTerms').click();
    await expect(page.locator('#termsModal')).toBeVisible();
  });

  test('4. Fitur Show dan Hide Password berfungsi pada kolom Password dan Konfirmasi Password', async ({ page }) => {
    await page.goto('/register', { waitUntil: 'domcontentloaded' });

    const staffPw = page.locator('#staff_password');
    const staffPwConfirm = page.locator('#staff_password_confirmation');

    await staffPw.fill('Passw0rd!123');
    await expect(staffPw).toHaveAttribute('type', 'password');
    await page.locator('button[onclick*="staff_password"]').first().click();
    await expect(staffPw).toHaveAttribute('type', 'text');
    await page.locator('button[onclick*="staff_password"]').first().click();
    await expect(staffPw).toHaveAttribute('type', 'password');

    await staffPwConfirm.fill('Passw0rd!123');
    await expect(staffPwConfirm).toHaveAttribute('type', 'password');
    await page.locator('button[onclick*="staff_password_confirmation"]').first().click();
    await expect(staffPwConfirm).toHaveAttribute('type', 'text');
    await page.locator('button[onclick*="staff_password_confirmation"]').first().click();
    await expect(staffPwConfirm).toHaveAttribute('type', 'password');
  });

  test('5. Integrasi API cek ketersediaan email (/api/check-email) berjalan konsisten', async ({ page }) => {
    const resRegistered = await page.request.get('/api/check-email?email=admin@gmail.com');
    expect(resRegistered.status()).toBe(200);
    const jsonRegistered = await resRegistered.json();
    expect(jsonRegistered).toBeTruthy();

    const resFresh = await page.request.get('/api/check-email?email=sppg.baru.e2e.9999@example.com');
    expect(resFresh.status()).toBe(200);
  });

  test('6. Integrasi API wilayah Indonesia (provinsi & kabupaten/kota) merespons HTTP 200 dengan data', async ({ page }) => {
    const provRes = await page.request.get('/api/wilayah/provinces');
    expect(provRes.status()).toBe(200);
    const provJson = await provRes.json();
    expect(Array.isArray(provJson) ? provJson.length : Object.keys(provJson).length).toBeGreaterThan(0);

    const regRes = await page.request.get('/api/wilayah/regencies/35');
    expect(regRes.status()).toBe(200);
  });

  test('7. Navigasi kembali ke Login dan proteksi Guest Middleware pada /register berfungsi', async ({ page }) => {
    await page.goto('/register', { waitUntil: 'domcontentloaded' });
    await page.locator('.bottom-link a[href*="/login"]').click();
    await expect(page).toHaveURL(/.*\/login/, { timeout: 15000 });

    // Pengguna yang sudah login dialihkan dari /register
    await loginAsAdmin(page);
    await page.goto('/register', { waitUntil: 'domcontentloaded' });
    await expect(page).not.toHaveURL(/.*\/register/);
  });
});
