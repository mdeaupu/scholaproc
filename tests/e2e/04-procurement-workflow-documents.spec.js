import { test, expect } from "@playwright/test";
import { loginAs, logout, CREDENTIALS } from "./helpers/auth.js";

/**
 * Buka detail pengajuan terbaru dari daftar pengadaan.
 */
async function openLatestProcurementDetail(page) {
    await page.goto("/procurement-requests");

    const pgnLink = page.locator('span[data-url]:has-text("PGN-")').first();
    await expect(pgnLink).toBeVisible();

    const detailUrl = await pgnLink.getAttribute("data-url");
    await page.goto(detailUrl);

    await expect(page.locator("body")).toContainText(/Detail Pengajuan/i);
}

test.describe("Alur Kerja Pengadaan & Dokumen (Admin <-> Sekolah)", () => {
    test("admin memverifikasi pengajuan, menetapkan Anak Perusahaan, dan memulai negosiasi", async ({ page }) => {
        await loginAs(page, CREDENTIALS.admin);

        await openLatestProcurementDetail(page);

        // Verifikasi pengajuan
        const verifyButton = page.getByRole("button", { name: /Verifikasi Pengajuan/i });
        if ((await verifyButton.count()) > 0) {
            await verifyButton.click();
            await page.getByRole("button", { name: /Ya, Verifikasi/i }).click();
            await expect(page.locator("body")).toContainText(
                /Terverifikasi|Diverifikasi/i,
            );
        }

        // Tetapkan Anak Perusahaan
        const subsidiarySelect = page.getByLabel(/Anak Perusahaan aktif/i);
        if ((await subsidiarySelect.count()) > 0) {
            await subsidiarySelect.click();
            await page.getByText(/CV\. AFWAN|CV\. AL FATIH/i).first().click();
            await page.getByRole("button", { name: /Simpan Penetapan/i }).click();
            await expect(page.locator("body")).toContainText(
                /CV\. AFWAN|CV\. AL FATIH/i,
            );
        }

        // Mulai negosiasi
        const startNegoButton = page.getByRole("button", {
            name: /Teruskan ke Negosiasi/i,
        });
        if ((await startNegoButton.count()) > 0) {
            await startNegoButton.click();
            await page.getByRole("button", { name: /Ya, Teruskan/i }).click();
            await expect(page.locator("body")).toContainText(/Negosiasi/i);
        }

        await logout(page);
    });

    test("admin mengajukan penawaran harga dan school menerima, lalu terbitkan SP", async ({ page }) => {
        await loginAs(page, CREDENTIALS.admin);

        await openLatestProcurementDetail(page);

        // Admin buka negosiasi dan ajukan penawaran
        const negoTab = page.getByRole("button", { name: /Ruang Negosiasi/i });
        if ((await negoTab.count()) > 0 && (await negoTab.isEnabled())) {
            await negoTab.click();

            const itemButtons = page.locator(
                "button:has-text('Nego'), button:has-text('Mulai')",
            );
            if ((await itemButtons.count()) > 0) {
                await itemButtons.first().click();

                await page
                    .locator(
                        'input[type="number"][wire\\:model="offerPrice"]',
                    )
                    .fill("45000");
                await page
                    .locator('textarea[wire\\:model="offerNotes"]')
                    .fill("Penawaran harga dari admin");

                await page.getByRole("button", { name: /Kirim Penawaran/i }).click();
                await expect(page.locator("body")).toContainText(
                    /45\.000|45000/i,
                );
            }
        }

        await logout(page);

        // School menerima penawaran dan terbitkan SP
        await loginAs(page, CREDENTIALS.school);

        await openLatestProcurementDetail(page);

        const negoTab2 = page.getByRole("button", { name: /Ruang Negosiasi/i });
        if ((await negoTab2.count()) > 0 && (await negoTab2.isEnabled())) {
            await negoTab2.click();
            const acceptButton = page.getByRole("button", { name: /Terima/ });
            if ((await acceptButton.count()) > 0) {
                await acceptButton.first().click();
                await expect(page.locator("body")).toContainText(
                    /Diterima|disepakati/i,
                );
            }
        }

        const pengirimanTab = page.getByRole("button", {
            name: /Pengiriman & Penerimaan/i,
        });
        if ((await pengirimanTab.count()) > 0 && (await pengirimanTab.isEnabled())) {
            await pengirimanTab.click();
            const poButton = page.getByRole("button", {
                name: /Terbitkan Surat Pesanan/i,
            });
            if ((await poButton.count()) > 0) {
                await page.getByLabel(/Nama Lengkap/i).fill("Pemeriksa E2E");
                await page.getByRole("button", { name: /Simpan Penandatangan/i }).click();
                await page.getByRole("button", { name: /Terbitkan Surat Pesanan/i }).click();
                await expect(page.locator("body")).toContainText(
                    /Surat Pesanan telah diterbitkan/,
                );
            }
        }

        await logout(page);
    });

    test("admin memproses pengiriman barang dan menerbitkan dokumen resmi", async ({ page }) => {
        await loginAs(page, CREDENTIALS.admin);

        await openLatestProcurementDetail(page);

        const pengirimanTab = page.getByRole("button", {
            name: /Pengiriman & Penerimaan/i,
        });
        if ((await pengirimanTab.count()) > 0 && (await pengirimanTab.isEnabled())) {
            await pengirimanTab.click();

            const startButton = page.getByRole("button", {
                name: /Mulai Pemrosesan/,
            });
            if ((await startButton.count()) > 0) {
                await startButton.click();
                await expect(page.locator("body")).toContainText(
                    /Pengiriman|PROCESSING|diproses/i,
                );
            }
        }

        const dokumenTab = page.getByRole("button", { name: /Dokumen/i });
        if ((await dokumenTab.count()) > 0 && (await dokumenTab.isEnabled())) {
            await dokumenTab.click();
            await expect(page.locator("body")).toContainText(/Dokumen Terkait/);
            await expect(page.locator("table")).toBeVisible();

            const downloadLinks = page.locator('a:has-text("Unduh")');
            if ((await downloadLinks.count()) > 0) {
                await expect(downloadLinks.first()).toBeVisible();
            }
        }

        await logout(page);
    });
});
