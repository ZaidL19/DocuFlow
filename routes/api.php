<?php

use App\Models\Document;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['api.token', 'throttle:60,1'])->group(function () {
    Route::get('/documents', function () {
        return response()->json([
            'status' => 'success',
            'count' => Document::where('status', 'validado')->count(),
            'data' => Document::with('category:id,name')
                ->where('status', 'validado')
                ->select('id', 'category_id', 'documentCode', 'documentType', 'subject', 'sender', 'recipient', 'issueDate', 'keywords')
                ->latest()
                ->get(),
        ]);
    });

    Route::get('/documents/{document}', function (Document $document) {
        abort_unless($document->status === 'validado', 404);

        return response()->json([
            'status' => 'success',
            'data' => $document->load('category:id,name'),
        ]);
    });
});
