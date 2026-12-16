import { expect } from "@playwright/test";

/**
 * Kredensial akun bawaan hasil seeding (UserSeeder).
 * Password untuk semua akun: "password"
 */
export const CREDENTIALS = {
    superadmin: {
        identifier: "superadmin",
        password: "password",
    },
    admin: {
        identifier: "admin",
        password: "password",
    },
    school: {
        identifier: "20203702",
        password: "password",
    },
};

/**
 * Login ke aplikasi Scholaproc menggunakan username dan kata sandi.
 * Locator disesuaikan dengan atribut input di login.blade.php
 * (wire:model="form.username" dan wire:model="form.password").
 */
export async function loginAs(page, { identifier, password }) {
    await page.goto("/login");

    const identifierInput = page.locator(
        'input[wire\\:model="form.username"], input[placeholder="Masukkan nama pengguna..."]',
    );
    const passwordInput = page.locator(
        'input[wire\\:model="form.password"], input[type="password"]',
    );

    await identifierInput.fill(identifier);
    await passwordInput.fill(password);

    await Promise.all([
        page.waitForURL((url) => !url.pathname.includes("/login")),
        page.locator('button[type="submit"]').click(),
    ]);
}

/**
 * Login yang gagal sengaja dengan kredensial salah.
 * Harusnya tetap berada di halaman login dan menampilkan pesan kesalahan.
 */
export async function loginWithInvalidCredentials(page, { identifier, password }) {
    await page.goto("/login");

    const identifierInput = page.locator(
        'input[wire\\:model="form.username"], input[placeholder="Masukkan nama pengguna..."]',
    );
    const passwordInput = page.locator(
        'input[wire\\:model="form.password"], input[type="password"]',
    );

    await identifierInput.fill(identifier);
    await passwordInput.fill(password);

    await page.locator('button[type="submit"]').click();

    // Harusnya masih di halaman login (login gagal)
    await expect(page).toHaveURL(/\/login$/);
}

/**
 * Logout pengguna saat ini: buka dropdown profil di navbar,
 * klik tombol Logout, lalu verifikasi kembali ke halaman login.
 */
export async function logout(page) {
    // Klik tombol profil di kanan atas navbar (berisi nama dan role pengguna)
    await page.locator('button:has-text("Superadmin"), button:has-text("Admin"), button:has-text("Sekolah")').first().click();

    // Tunggu dropdown profil muncul dan klik tombol Logout
    await page.getByRole("button", { name: /Logout/i }).click();

    // Verifikasi kembali ke halaman login
    await expect(page).toHaveURL(/\/login$/);
}
