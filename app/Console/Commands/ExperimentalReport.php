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
        $avgAccuracy = (clone $logs)->whereNotNull('fieldMatchAccuracy')->avg('fieldMatchAccuracy');
        $avgCer = (clone $logs)->whereNotNull('characterErrorRate')->avg('characterErrorRate');
        $avgTime = (clone $logs)->where('processingTimeMs', '>', 0)->avg('processingTimeMs');

        $this->table(
            ['Metrica', 'Valor'],
            [
                ['Casos procesados', $total],
                ['Casos con revision humana', $validated],
                ['Exact Match promedio', is_null($avgAccuracy) ? 'N/A' : round((float) $avgAccuracy, 2).'%'],
                ['CER promedio', is_null($avgCer) ? 'N/A' : round((float) $avgCer, 4)],
                ['Latencia promedio', is_null($avgTime) ? 'N/A' : round((float) $avgTime).' ms'],
            ]
        );

        $this->line('Nota: los casos sin revision humana no deben incluirse en el denominador de Exact Match/CER.');

        return self::SUCCESS;
    }
}
