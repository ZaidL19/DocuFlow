<?php

namespace App\Http\Controllers;

use App\Models\AiExtractionLog;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Response;

class AuditController extends Controller
{
    public function index()
    {
        $auditLogs = AuditLog::with(['user', 'document'])
            ->latest()
            ->paginate(15);

        $aiLogs = AiExtractionLog::with(['user', 'document'])
            ->latest()
            ->take(20)
            ->get();

        return view('audit.index', compact('auditLogs', 'aiLogs'));
    }

    public function export()
    {
        $logs = AiExtractionLog::with('document')->latest()->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="docuflow-experimental-results.csv"',
        ];

        $callback = function () use ($logs) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['id', 'documento', 'modelo', 'metodo', 'latencia_ms', 'baseline_ms', 'exact_match_pct', 'precision', 'recall', 'f1', 'cer', 'wer', 'verdad_tierra', 'validado', 'fecha']);

            foreach ($logs as $log) {
                fputcsv($output, [
                    $log->id,
                    $log->document->documentCode ?? '',
                    $log->modelUsed,
                    $log->extractionMethod,
                    $log->processingTimeMs,
                    $log->baselineTimeMs,
                    $log->fieldMatchAccuracy,
                    $log->precision,
                    $log->recall,
                    $log->f1,
                    $log->characterErrorRate,
                    $log->wordErrorRate,
                    $log->groundTruthSource ?? 'sin_registro',
                    $log->humanVerifiedData ? 'si' : 'no',
                    $log->created_at->toIso8601String(),
                ]);
            }

            fclose($output);
        };

        return Response::stream($callback, 200, $headers);
    }
}
