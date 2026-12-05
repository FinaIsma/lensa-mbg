import { test, expect } from '@playwright/test';
import { loginAsAdmin, loginAsKepala, loginAsStaff } from '../helpers/auth.js';

test.describe('[Auth] Login - E2E', () => {
  test('1. Halaman Login tampil lengkap dan pergantian tab Admin vs Kepala/Staff SPPG menampilkan tombol Register secara dinamis', async ({ page }) => {
    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('h1.login-title')).toContainText(/Masuk Ke Lensa MBG/i);
    await expect(page.locator('#adminButton')).toBeVisible();
    await expect(page.locator('#sppgButton')).toBeVisible();
    await expect(page.locator('input#email')).toBeVisible();
    await expect(page.locator('input#password')).toBeVisible();

    // Tab Admin -> tombol Register tersembunyi
    await page.locator('#adminButton').click();
    await expect(page.locator('#adminButton')).toHaveClass(/active/);
    await expect(page.locator('#registerSection')).toHaveClass(/hidden/);

    // Tab Kepala/Staff SPPG -> tombol Register tampil
    await page.locator('#sppgButton').click();
    await expect(page.locator('#sppgButton')).toHaveClass(/active/);
    await expect(page.locator('#registerSection')).not.toHaveClass(/hidden/);
  });

  test('2. Validasi form login kosong mencegah pengiriman dan tetap di /login', async ({ page }) => {
    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await page.locator('button[type="submit"].login-button').click();
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('3. Penolakan login dengan kredensial salah pada tab Admin dan tab Kepala/Staff SPPG', async ({ page }) => {
    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await page.locator('#adminButton').click();
    await page.locator('input#email').fill('tidak.terdaftar@example.com');
    await page.locator('input#password').fill('salah12345');
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }).catch(() => null),
      page.locator('button[type="submit"].login-button').click(),
    ]);
    await expect(page).toHaveURL(/.*\/login/);

    await page.locator('#sppgButton').click();
    await page.locator('input#email').fill('sppg.salah@example.com');
    await page.locator('input#password').fill('salah12345');
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }).catch(() => null),
      page.locator('button[type="submit"].login-button').click(),
    ]);
    await expect(page).toHaveURL(/.*\/login/);
  });

  test('4. Fitur Show dan Hide Password pada form Login berfungsi', async ({ page }) => {
    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    const passwordInput = page.locator('input#password');
    await passwordInput.fill('SecretPass123');
    await expect(passwordInput).toHaveAttribute('type', 'password');

    const toggleBtn = page.locator('button.password-toggle').first();
    await expect(toggleBtn).toBeVisible();
    await toggleBtn.click();
    await expect(passwordInput).toHaveAttribute('type', 'text');

    await toggleBtn.click();
    await expect(passwordInput).toHaveAttribute('type', 'password');
  });

  test('5. Login valid Admin Sistem mengarahkan ke /admin/dashboard dan Guest Middleware memblokir /login', async ({ page }) => {
    await loginAsAdmin(page);
    await expect(page).toHaveURL(/.*\/admin\/dashboard/);

    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/admin\/dashboard/);
  });

  test('6. Login valid Kepala SPPG mengarahkan ke /sppg/dashboard dan Guest Middleware memblokir /login', async ({ page }) => {
    await loginAsKepala(page);
    await expect(page).toHaveURL(/.*\/sppg\/dashboard/);

    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/sppg\/dashboard/);
  });

  test('7. Login valid Staff SPPG mengarahkan ke /staff/dashboard dan Guest Middleware memblokir /login', async ({ page }) => {
    await loginAsStaff(page);
    await expect(page).toHaveURL(/.*\/staff\/dashboard/);

    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/.*\/staff\/dashboard/);
  });
});
