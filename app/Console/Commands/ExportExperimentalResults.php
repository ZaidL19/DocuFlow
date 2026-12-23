<?php

namespace App\Console\Commands;

use App\Models\AiExtractionLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportExperimentalResults extends Command
{
    protected $signature = 'docs:export-results';

    protected $description = 'Exporta las trazas experimentales verificables a CSV';

    public function handle(): int
    {
        $directory = base_path('04_Evidencias');
        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $path = $directory.'/resultados_experimentales.csv';
        $handle = fopen($path, 'w');
        fputcsv($handle, [
            'id',
            'case_id',
            'documento',
            'modelo',
            'metodo',
            'latencia_ms',
            'baseline_ms',
            'exact_match_pct',
            'precision',
            'recall',
            'f1',
            'cer',
            'wer',
            'truth_source',
            'fecha',
        ]);

        foreach (AiExtractionLog::with('document')->latest()->get() as $log) {
            $groundTruth = $log->groundTruthData ?? [];
            fputcsv($handle, [
                $log->id,
                $log->document->originalFileName ?? '',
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
                $log->groundTruthSource ?? '',
                $log->created_at?->toIso8601String(),
            ]);
        }

        fclose($handle);
        $this->info("Exportado: {$path}");

        return self::SUCCESS;
    }
}
