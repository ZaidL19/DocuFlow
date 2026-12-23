<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class SemanticEmbeddingService
{
    public function embed(string $text): ?array
    {
        $apiKey = (string) config('services.gemini.api_key');
        $model = (string) env('GEMINI_EMBEDDING_MODEL', 'gemini-embedding-001');

        if ($apiKey === '' || trim($text) === '') {
            return null;
        }

        $response = Http::withOptions([
            'verify' => false,
            'connect_timeout' => 15,
        ])->timeout(30)->post(
            "https://generativelanguage.googleapis.com/v1beta/models/{$model}:embedContent?key={$apiKey}",
            [
                'model' => "models/{$model}",
                'content' => [
                    'parts' => [['text' => mb_substr($text, 0, 12000)]],
                ],
            ]
        );

        if ($response->failed()) {
            return null;
        }

        $embedding = $response->json('embedding.values');

        return is_array($embedding) && count($embedding) > 0 ? $embedding : null;
    }

    public function cosineSimilarity(array $left, array $right): float
    {
        $length = min(count($left), count($right));
        if ($length === 0) {
            return -1;
        }

        $dot = 0.0;
        $leftMagnitude = 0.0;
        $rightMagnitude = 0.0;

        for ($index = 0; $index < $length; $index++) {
            $leftValue = (float) $left[$index];
            $rightValue = (float) $right[$index];
            $dot += $leftValue * $rightValue;
            $leftMagnitude += $leftValue * $leftValue;
            $rightMagnitude += $rightValue * $rightValue;
        }

        $denominator = sqrt($leftMagnitude) * sqrt($rightMagnitude);

        return $denominator > 0 ? $dot / $denominator : 0;
    }
}
