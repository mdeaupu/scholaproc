<?php

namespace App\Livewire\Procurement\Concerns;

use App\Services\WhatsAppService;

trait GuardsWhatsAppProcurement
{
    /**
     * Pastikan sesi WhatsApp terhubung sebelum Admin/Superadmin melanjutkan
     * tahap proses pengadaan. Dapat dimatikan melalui konfigurasi
     * `services.waha.enforce_for_procurement` (default aktif).
     */
    protected function ensureWhatsAppConnected(): bool
    {
        if (! config('services.waha.enabled', true) || ! config('services.waha.enforce_for_procurement', true)) {
            return true;
        }

        if (! app(WhatsAppService::class)->isAvailable()) {
            $this->error('WhatsApp belum terhubung. Hubungkan sesi WhatsApp terlebih dahulu sebelum melanjutkan proses pengadaan.');

            return false;
        }

        return true;
    }
}
