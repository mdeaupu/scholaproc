import { test, expect } from "@playwright/test";
import { loginAs, CREDENTIALS } from "./helpers/auth.js";

test.describe("Pengajuan Pengadaan (Sekolah)", () => {
    test("school gagal mengirimkan form kosong dan validasi muncul", async ({ page }) => {
        await loginAs(page, CREDENTIALS.school);

        await page.goto("/procurement-requests/create");

        await expect(page.locator("body")).toContainText(/Ajukan Pengadaan/i);

        // Klik kirim tanpa mengisi apa pun
        await page.getByRole("button", { name: /Kirim Pengajuan/i }).click();

        // Harusnya tetap di halaman form dengan pesan validasi
        await expect(page).toHaveURL(/\/procurement-requests\/create/);
        await expect(page.locator("body")).toContainText(
            /wajib diisi|required|Pilih|belum/i,
        );
    });

    test("school menambah item barang dan menyimpan pengajuan sebagai draf", async ({ page }) => {
        await loginAs(page, CREDENTIALS.school);

        await page.goto("/procurement-requests/create");

        // Pilih kategori, sumber dana, tahun anggaran
        await page.locator('[wire\\:model\\.live="package_category_id"]').click();
        await page.getByText("Belanja Alat Tulis Kantor").click();

        await page.locator('[wire\\:model\\.live="funding_source_id"]').click();
        await page.getByText("BOSP").click();

        await page.locator('[wire\\:model\\.live="budget_year_id"]').click();
        await page.getByText("2026").click();

        // Tambah item barang
        await page.getByRole("button", { name: /Tambah Barang/i }).click();

        // Verifikasi baris item baru muncul
        await expect(page.locator("text=Barang 1")).toBeVisible();

        // Simpan sebagai draf
        await page.getByRole("button", { name: /Simpan Draf/i }).click();

        // Harusnya kembali ke daftar pengajuan
        await page.waitForURL((url) => url.pathname.includes("/procurement-requests"));

        // Verifikasi pengajuan draf muncul di daftar
        await expect(page.locator("body")).toContainText(/PGN-/i);
    });
});
