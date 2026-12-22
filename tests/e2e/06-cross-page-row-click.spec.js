import { test, expect } from "@playwright/test";
import { loginAs, CREDENTIALS } from "./helpers/auth.js";

test.describe("Cross-Page Row-Click / Listener Leak (Bug Regression)", () => {
    test("superadmin: Pengadaan → Admin via sidebar → klik baris Admin tetap di halaman Admin, tidak melompat ke Pengadaan", async ({ page }) => {
        await loginAs(page, CREDENTIALS.superadmin);

        // 1. Buka halaman Pengadaan
        await page.goto("/procurement-requests");
        await expect(page.locator("body")).toContainText(/Pengadaan/i);

        // 2. Pindah ke Admin via sidebar (wire:navigate)
        await page.getByRole("link", { name: /Admin/i }).click();
        await expect(page).toHaveURL(/\/admins$/);
        await expect(page.locator("body")).toContainText(/Daftar Admin/i);

        // 3. Klik baris Admin (sel nama, bukan tombol aksi) → modal detail Admin harus terbuka, URL tetap /admins
        await page.locator("tbody tr").first().locator("td").first().click();
        await expect(page).toHaveURL(/\/admins$/);
        await expect(page.locator("body")).toContainText(/Detail Admin/i);
    });

    test("superadmin: bolak-balik Pengadaan ↔ Admin 2×, klik baris Admin tidak redirect ke Pengadaan", async ({ page }) => {
        await loginAs(page, CREDENTIALS.superadmin);

        // Bolak-balik 2×
        for (let i = 0; i < 2; i++) {
            await page.goto("/procurement-requests");
            await expect(page.locator("body")).toContainText(/Pengadaan/i);

            await page.getByRole("link", { name: /Admin/i }).click();
            await expect(page).toHaveURL(/\/admins$/);
        }

        // Klik baris Admin setelah bolak-balik
        await page.locator("tbody tr").first().locator("td").first().click();
        await expect(page).toHaveURL(/\/admins$/);
        await expect(page.locator("body")).toContainText(/Detail Admin/i);
    });

    test("superadmin: klik baris Sekolah dan Anak Perusahaan tetap di halaman masing-masing", async ({ page }) => {
        await loginAs(page, CREDENTIALS.superadmin);

        // Sekolah
        await page.getByRole("link", { name: /Sekolah/i }).click();
        await expect(page).toHaveURL(/\/schools$/);
        await expect(page.locator("body")).toContainText(/Daftar Sekolah/i);
        await page.locator("tbody tr").first().locator("td").first().click();
        await expect(page).toHaveURL(/\/schools$/);
        await expect(page.locator("body")).toContainText(/Detail Sekolah/i);

        // Anak Perusahaan
        await page.getByRole("link", { name: /Anak Perusahaan/i }).click();
        await expect(page).toHaveURL(/\/subsidiaries$/);
        await expect(page.locator("body")).toContainText(/Daftar Anak Perusahaan/i);
        await page.locator("tbody tr").first().locator("td").first().click();
        await expect(page).toHaveURL(/\/subsidiaries$/);
        await expect(page.locator("body")).toContainText(/Detail Anak Perusahaan/i);
    });

    test("superadmin: klik tombol aksi di dalam baris tidak memicu navigasi show tak diinginkan", async ({ page }) => {
        await loginAs(page, CREDENTIALS.superadmin);

        await page.goto("/admins");
        await expect(page).toHaveURL(/\/admins$/);

        // Klik tombol Edit di dalam baris (harus buka halaman edit, bukan modal detail)
        const editBtn = page.locator("tbody tr").first().locator('button[title="Edit Data"], a:has-text("Edit"), [href*="/admins/"]:has-text("Edit")').first();
        if (await editBtn.count() > 0) {
            await editBtn.click();
            await expect(page).toHaveURL(/\/admins\/[0-9]+\/edit$/);
        }
    });

    test("superadmin: klik baris Pengadaan tetap membuka halaman detail pengadaan", async ({ page }) => {
        await loginAs(page, CREDENTIALS.superadmin);

        await page.goto("/procurement-requests");
        await expect(page.locator("body")).toContainText(/Pengadaan/i);

        // Klik baris pengadaan (nomor pengajuan) → harus membuka /procurement-requests/{id}
        await page.locator("tbody tr").first().locator("td").first().click();
        await expect(page).toHaveURL(/\/procurement-requests\/\d+$/);
        await expect(page.locator("body")).toContainText(/Detail Pengajuan/i);
    });
});
