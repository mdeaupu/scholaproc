import { defineConfig, devices } from "@playwright/test";

export default defineConfig({
    // Lokasi seluruh skrip pengujian E2E
    testDir: "./tests/e2e",

    // Jalankan secara berurutan (1 worker) karena alur pengadaan saling bergantung
    // dan menggunakan satu database bersama (scholaproc_testing)
    fullyParallel: false,
    workers: 1,

    // Batas waktu maksimal per skenario tes (45 detik, cukup untuk request Livewire)
    timeout: 45_000,
    expect: {
        timeout: 10_000,
    },

    // Ulangi 1x jika gagal di CI, 0x di lokal agar langsung terlihat jika ada bug
    retries: 0,

    // Hasilkan laporan HTML otomatis & log ringkas di terminal
    reporter: [
        ["list"],
        ["html", { outputFolder: "playwright-report", open: "never" }],
    ],

    use: {
        baseURL: "http://127.0.0.1:8001",

        // Simpan screenshot untuk setiap tes sebagai bahan bukti laporan KP
        screenshot: "on",

        // Rekam trace dan video otomatis jika ada skenario yang gagal
        trace: "retain-on-failure",
        video: "retain-on-failure",

        // Ukuran layar desktop standar
        viewport: { width: 1366, height: 768 },
    },

    projects: [
        {
            name: "chromium",
            use: { ...devices["Desktop Chrome"] },
        },
    ],

    // Otomatis menyalakan server Laravel testing sebelum tes dimulai
    // dan mematikannya setelah seluruh tes selesai
    webServer: {
        command:
            "php artisan serve --host=127.0.0.1 --port=8001 --env=testing --no-reload",
        url: "http://127.0.0.1:8001/login",
        reuseExistingServer: !process.env.CI,
        timeout: 30_000,
        env: {
            APP_ENV: "testing",
            DB_DATABASE: "scholaproc_testing",
        },
    },
});
