<?php

namespace App\Http\Controllers;

use App\Models\GeneratedDocument;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function download(Request $request, GeneratedDocument $document)
    {
        $document->loadMissing('procurementRequest');
        $user = $request->user();

        abort_unless(
            $user->isSuperAdmin()
            || $user->isAdmin()
            || ($user->isSchool()
                && $document->procurementRequest !== null
                && (int) $user->school_id === (int) $document->procurementRequest->school_id),
            403
        );

        $filePath = $document->downloadUrl();

        $fileName = $document->document_type.'-'.$document->procurementRequest->uuid.'.pdf';

        if (! file_exists($filePath)) {
            abort(404, 'File fisik PDF tidak ditemukan di server.');
        }

        return response()->download($filePath, $fileName);
    }
}
