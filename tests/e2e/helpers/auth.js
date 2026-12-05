import { expect } from '@playwright/test';

/**
 * Helper autentikasi bersama untuk pengujian E2E Lensa MBG.
 * Kredensial dapat diatur via environment variable:
 * TEST_ADMIN_EMAIL / TEST_ADMIN_PASSWORD
 * TEST_KEPALA_EMAIL / TEST_KEPALA_PASSWORD
 * TEST_STAFF_EMAIL / TEST_STAFF_PASSWORD
 *
 * @param {import('@playwright/test').Page} page
 * @param {'admin'|'sppg'} roleType
 * @param {string} email
 * @param {string} password
 * @returns {Promise<boolean>}
 */
export async function loginAs(page, roleType, email, password) {
  // Pastikan sesi sebelumnya bersih agar middleware guest tidak me-redirect /login
  await page.context().clearCookies();
  await page.goto('/login', { waitUntil: 'domcontentloaded' });

  if (roleType === 'admin') {
    await page.locator('#adminButton').click();
  } else {
    await page.locator('#sppgButton').click();
  }

  await page.locator('input#email').fill(email);
  await page.locator('input#password').fill(password);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded' }).catch(() => null),
    page.locator('button[type="submit"].login-button').click(),
  ]);

  return !page.url().includes('/login');
}

export async function loginAsAdmin(page) {
  const email = process.env.TEST_ADMIN_EMAIL || 'admin@gmail.com';
  const password = process.env.TEST_ADMIN_PASSWORD || 'password123';
  const ok = await loginAs(page, 'admin', email, password);
  expect(ok, `Login Admin gagal untuk akun ${email}`).toBe(true);
  return ok;
}

export async function loginAsKepala(page) {
  const email = process.env.TEST_KEPALA_EMAIL || 'kepalaSPPG@gmail.com';
  const password = process.env.TEST_KEPALA_PASSWORD || '12345678';
  const ok = await loginAs(page, 'sppg', email, password);
  expect(ok, `Login Kepala SPPG gagal untuk akun ${email}`).toBe(true);
  return ok;
}

export async function loginAsStaff(page) {
  const email = process.env.TEST_STAFF_EMAIL || 'staffSPPG@gmail.com';
  const password = process.env.TEST_STAFF_PASSWORD || '12345678';
  const ok = await loginAs(page, 'sppg', email, password);
  expect(ok, `Login Staff SPPG gagal untuk akun ${email}`).toBe(true);
  return ok;
}

/**
 * @param {import('@playwright/test').Response | null} response
 */
export async function expectHealthyResponse(response) {
  expect(response, 'Response halaman tidak boleh null').not.toBeNull();
  expect(response.status()).toBeLessThan(400);
}
