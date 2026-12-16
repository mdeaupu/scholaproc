import { test, expect } from "@playwright/test";
import { loginAs, loginWithInvalidCredentials, CREDENTIALS, logout } from "./helpers/auth.js";

test.describe("Verifikasi Koneksi & Autentikasi Dasar", () => {
    test("halaman login dapat diakses dengan baik", async ({ page }) => {
        await page.goto("/login");

        await expect(page).toHaveTitle(/Scholaproc/i);
        await expect(page.locator('input[type="password"]')).toBeVisible();
    });

    test("superadmin dapat login dan masuk ke dashboard", async ({ page }) => {
        await loginAs(page, CREDENTIALS.superadmin);

        await expect(page.locator("body")).toContainText(
            /Dashboard|Selamat datang/i,
        );
    });

    test("admin dapat login dan masuk ke dashboard", async ({ page }) => {
        await loginAs(page, CREDENTIALS.admin);

        await expect(page.locator("body")).toContainText(
            /Dashboard|Selamat datang/i,
        );
    });

    test("school dapat login dan masuk ke dashboard", async ({ page }) => {
        await loginAs(page, CREDENTIALS.school);

        await expect(page.locator("body")).toContainText(
            /Dashboard|Selamat datang/i,
        );
    });

    test("login dengan kredensial salah ditolak dan tetap di halaman login", async ({ page }) => {
        await loginWithInvalidCredentials(page, {
            identifier: "superadmin",
            password: "salah123",
        });

        await expect(page.locator("body")).toContainText(
            /credentials do not match|These credentials/i,
        );
    });

    test("akun school tidak dapat mengakses halaman superadmin", async ({ page }) => {
        await loginAs(page, CREDENTIALS.school);

        await page.goto("/superadmin/subsidiaries");

        // Harusnya ditolak akses (403 Forbidden) bukan halaman subsidi superadmin
        await expect(page.locator("body")).toContainText(
            /403|Forbidden|Tidak diizinkan|akses ditolak/i,
        );
    });

    test("logout berhasil kembali ke halaman login", async ({ page }) => {
        await loginAs(page, CREDENTIALS.superadmin);

        await logout(page);

        await expect(page.locator("body")).toContainText(
            /Selamat Datang Kembali/i,
        );
    });
});
