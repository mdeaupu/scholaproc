<?php

namespace App\Observers;

use App\Events\ProcurementUpdated;
use App\Models\GeneratedDocument;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GeneratedDocumentObserver
{
    public function created(GeneratedDocument $document): void
    {
        $tempPath = Storage::disk('local')->path($document->file_path);

        if (file_exists($tempPath)) {
            $document->addMedia($tempPath)
                ->usingName($document->document_type.'-'.$document->procurementRequest->uuid)
                ->usingFileName(basename($tempPath))
                ->toMediaCollection('documents');

            $document->updateQuietly([
                'file_path' => $document->getFirstMedia('documents')->getPath(),
            ]);
        }

        $this->broadcastDocumentIssued($document);
    }

    public function deleted(GeneratedDocument $document): void {}

    private function broadcastDocumentIssued(GeneratedDocument $document): void
    {
        $request = $document->procurementRequest;

        if (! $request) {
            return;
        }

        try {
            \App\Events\ProcurementUpdated::dispatch(
                procurementId: $request->id,
                schoolId: $request->school_id,
                status: $request->status,
                eventAction: 'document_issued',
                updatedBy: $document->uploaded_by,
            );
        } catch (\Throwable $e) {
            \Log::warning('Gagal mengirim broadcast document_issued', [
                'request_id' => $request->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
