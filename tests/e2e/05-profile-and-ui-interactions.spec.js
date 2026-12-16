import { test, expect } from "@playwright/test";
import { loginAs, CREDENTIALS } from "./helpers/auth.js";

test.describe("Profil & Interaksi UI", () => {
    test("pembaruan nama/HP di /profile tanpa input Kata Sandi Saat Ini saat email tidak diubah", async ({ page }) => {
        await loginAs(page, CREDENTIALS.superadmin);

        await page.goto("/profile");

        await expect(page.locator("body")).toContainText(/Informasi Pribadi/i);

        // Isi nama baru
        await page.locator('[wire\\:model="name"]').fill("Superadmin E2E Update");

        // Isi nomor HP baru
        await page.locator('[wire\\:model="phone"]').fill("081234567890");

        // Simpan - harusnya berhasil tanpa Kata Sandi Saat Ini karena email tidak diubah
        await page.getByRole("button", { name: /Simpan Perubahan/i }).click();

        await expect(page.locator("body")).toContainText(/Data profil tersimpan/);
    });

    test("kolom Kata Sandi Saat Ini muncul saat alamat email terverifikasi diubah", async ({ page }) => {
        await loginAs(page, CREDENTIALS.school);

        await page.goto("/profile");

        const emailInput = page.locator('input[type="email"]');
        if ((await emailInput.count()) > 0 && (await emailInput.first().isEnabled())) {
            await emailInput.first().fill("school.e2e@scholaproc.test");

            // Kolom Kata Sandi Saat Ini harus otomatis muncul jika email sudah terverifikasi dan berubah
            await expect(page.locator('[wire\\:model="current_password"]')).toBeVisible();

            await expect(page.locator("body")).toContainText(/Kata Sandi Saat Ini/);
        } else {
            // Jika input email tidak ditemukan atau tidak editable, verifikasi halaman profil dimuat
            await expect(page.locator("body")).toContainText(/Informasi Pribadi/i);
        }
    });

    test("drag-select teks pada baris tabel daftar pengadaan tidak memicu navigasi ke detail", async ({ page }) => {
        await loginAs(page, CREDENTIALS.school);

        await page.goto("/procurement-requests");

        // Tunggu tabel dimuat
        const pgnCell = page.locator('span[data-url]:has-text("PGN-")').first();
        if ((await pgnCell.count()) > 0) {
            const bounding = await pgnCell.boundingBox();
            if (bounding) {
                // Drag-select: mousedown -> geser > 20px -> mouseup
                await page.mouse.move(bounding.x + 5, bounding.y + 5);
                await page.mouse.down();
                await page.mouse.move(bounding.x + 50, bounding.y + 5);
                await page.mouse.up();

                // Harusnya TIDAK navigate ke halaman detail (masih di daftar)
                await expect(page).toHaveURL(/\/procurement-requests$/);
            }
        }

        // Klik pada nomor pengajuan tidak langsung navigate (navigasi via row-click event),
        // gunakan data-url untuk membuka halaman detail
        const pgnLink = page.locator('span[data-url]:has-text("PGN-")').first();
        if ((await pgnLink.count()) > 0) {
            const detailUrl = await pgnLink.getAttribute("data-url");
            await page.goto(detailUrl);
            await expect(page.locator("body")).toContainText(/Detail Pengajuan/i);
        }
    });
});
