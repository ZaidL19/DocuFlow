<?php

namespace App\Console\Commands;

use App\Models\AiExtractionLog;
use Illuminate\Console\Command;

class ExperimentalReport extends Command
{
    protected $signature = 'docs:experimental-report';

    protected $description = 'Calcula las metricas agregadas del experimento de extraccion documental';

    public function handle(): int
    {
        $logs = AiExtractionLog::query();
        $total = (clone $logs)->count();
        $validated = (clone $logs)->whereNotNull('humanVerifiedData')->count();
        $withGroundTruth = (clone $logs)->whereNotNull('groundTruthData')->count();
        $avgAccuracy = (clone $logs)->whereNotNull('fieldMatchAccuracy')->avg('fieldMatchAccuracy');
        $avgCer = (clone $logs)->whereNotNull('characterErrorRate')->avg('characterErrorRate');
        $avgWer = (clone $logs)->whereNotNull('wordErrorRate')->avg('wordErrorRate');
        $avgPrecision = (clone $logs)->whereNotNull('precision')->avg('precision');
        $avgRecall = (clone $logs)->whereNotNull('recall')->avg('recall');
        $avgF1 = (clone $logs)->whereNotNull('f1')->avg('f1');
        $avgTime = (clone $logs)->where('processingTimeMs', '>', 0)->avg('processingTimeMs');
        $avgBaselineTime = (clone $logs)->whereNotNull('baselineTimeMs')->avg('baselineTimeMs');

        $baselineMetrics = $this->aggregateFieldMetrics(
            AiExtractionLog::whereNotNull('baselineFieldMetrics')->pluck('baselineFieldMetrics')->all()
        );
        $aiFieldMetrics = $this->aggregateFieldMetrics(
            AiExtractionLog::whereNotNull('fieldMetrics')->pluck('fieldMetrics')->all()
        );

        $this->table(
            ['Metrica', 'Valor'],
            [
                ['Casos procesados', $total],
                ['Casos con verdad terrestre sintética', $withGroundTruth],
                ['Casos con revision humana', $validated],
                ['Gemini Exact Match promedio', is_null($avgAccuracy) ? 'N/A' : round((float) $avgAccuracy, 2).'%'],
                ['Gemini Precision', is_null($avgPrecision) ? 'N/A' : round((float) $avgPrecision, 4)],
                ['Gemini Recall', is_null($avgRecall) ? 'N/A' : round((float) $avgRecall, 4)],
                ['Gemini F1', is_null($avgF1) ? 'N/A' : round((float) $avgF1, 4)],
                ['CER promedio', is_null($avgCer) ? 'N/A' : round((float) $avgCer, 4)],
                ['WER promedio', is_null($avgWer) ? 'N/A' : round((float) $avgWer, 4)],
                ['Latencia promedio', is_null($avgTime) ? 'N/A' : round((float) $avgTime).' ms'],
                ['Latencia línea base', is_null($avgBaselineTime) ? 'N/A' : round((float) $avgBaselineTime).' ms'],
            ]
        );

        $this->table(
            ['Campo', 'Baseline P/R/F1', 'Gemini P/R/F1'],
            collect(array_unique(array_merge(array_keys($baselineMetrics), array_keys($aiFieldMetrics))))
                ->sort()
                ->map(function (string $field) use ($baselineMetrics, $aiFieldMetrics) {
                    $baseline = $baselineMetrics[$field] ?? null;
                    $ai = $aiFieldMetrics[$field] ?? null;

                    return [
                        $field,
                        $baseline ? "{$baseline['precision']}/{$baseline['recall']}/{$baseline['f1']}" : 'N/A',
                        $ai ? "{$ai['precision']}/{$ai['recall']}/{$ai['f1']}" : 'N/A',
                    ];
                })
                ->values()
                ->all()
        );

        $this->line('Nota: dataset sintético. Los casos sin verdad terrestre no entran en P/R/F1/CER/WER.');

        return self::SUCCESS;
    }

    private function aggregateFieldMetrics(array $metricSets): array
    {
        $totals = [];
        foreach ($metricSets as $metrics) {
            if (! is_array($metrics)) {
                continue;
            }
            foreach ($metrics as $field => $values) {
                foreach (['precision', 'recall', 'f1'] as $key) {
                    $totals[$field][$key][] = (float) ($values[$key] ?? 0);
                }
            }
        }

        $averages = [];
        foreach ($totals as $field => $values) {
            $averages[$field] = [
                'precision' => round(array_sum($values['precision']) / count($values['precision']), 4),
                'recall' => round(array_sum($values['recall']) / count($values['recall']), 4),
                'f1' => round(array_sum($values['f1']) / count($values['f1']), 4),
            ];
        }

        return $averages;
    }
}
