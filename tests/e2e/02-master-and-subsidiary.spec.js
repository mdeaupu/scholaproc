import { test, expect } from "@playwright/test";
import { loginAs, CREDENTIALS } from "./helpers/auth.js";

test.describe("Master Data & Anak Perusahaan (Superadmin)", () => {
    test("superadmin menambah Tahun Anggaran baru melalui modal", async ({ page }) => {
        await loginAs(page, CREDENTIALS.superadmin);

        await page.goto("/master/budget-years");

        await expect(page.locator("body")).toContainText(/Tahun Anggaran/i);

        // Buka modal tambah tahun anggaran
        await page.getByRole("button", { name: /Tambah Tahun Anggaran/i }).click();

        await expect(page.locator('[wire\\:model="tahun"]')).toBeVisible();

        const newYear = "2027";
        await page.locator('[wire\\:model="tahun"]').fill(newYear);
        await page.locator('[wire\\:model="tanggal_mulai"]').fill("2027-01-01");
        await page.locator('[wire\\:model="tanggal_selesai"]').fill("2027-12-31");

        // Simpan
        await page.locator('button[type="submit"]:has-text("Simpan")').click();
        await page.waitForURL((url) => url.pathname.includes("/master/budget-years"));

        await expect(page.locator("body")).toContainText(newYear);
    });

    test("superadmin menambah Aturan Pajak baru melalui modal", async ({ page }) => {
        await loginAs(page, CREDENTIALS.superadmin);

        await page.goto("/master/tax-rules");

        await expect(page.locator("body")).toContainText(/Aturan Pajak/i);

        await page.getByRole("button", { name: /Tambah Aturan Pajak/i }).click();

        await expect(page.locator('[wire\\:model="tax_type"]')).toBeVisible();

        await page.locator('[wire\\:model="tax_type"]').selectOption("pph22");
        await page.locator('[wire\\:model="name"]').fill("PPh 22 E2E Test");
        await page.locator('[wire\\:model="rate"]').fill("2");
        await page.locator('[wire\\:model="legal_basis"]').fill("UU PPh E2E");

        await Promise.all([
            page.waitForURL((url) => url.pathname.includes("/master/tax-rules")),
            page.locator('button[type="submit"]:has-text("Simpan")').click(),
        ]);

        await expect(page.locator("body")).toContainText("PPh 22 E2E Test");
    });

    test("superadmin memeriksa daftar Anak Perusahaan aktif", async ({ page }) => {
        await loginAs(page, CREDENTIALS.superadmin);

        await page.goto("/superadmin/subsidiaries");

        await expect(page.locator("body")).toContainText(/Anak Perusahaan/i);

        // Verifikasi minimal satu anak perusahaan aktif tampil di tabel
        await expect(page.locator("body")).toContainText(/CV\. AFWAN|CV\. AL FATIH/i);
        await expect(page.locator("body")).toContainText(/Aktif/i);
    });
});
