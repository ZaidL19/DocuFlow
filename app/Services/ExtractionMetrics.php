<?php

namespace App\Services;

class ExtractionMetrics
{
    public function evaluate(array $predicted, array $expected): array
    {
        $fields = ['documentCode', 'documentType', 'subject', 'sender', 'recipient', 'issueDate'];
        $fieldMetrics = [];
        $exactMatches = 0;
        $characterErrors = 0;
        $characterLength = 0;
        $wordErrors = 0;
        $wordLength = 0;

        foreach ($fields as $field) {
            $predictedValue = $this->normalize((string) ($predicted[$field] ?? ''));
            $expectedValue = $this->normalize((string) ($expected[$field] ?? ''));
            $exactMatch = $predictedValue === $expectedValue;

            if ($exactMatch) {
                $exactMatches++;
            }

            $precisionRecall = $this->tokenPrecisionRecall($predictedValue, $expectedValue);
            $cer = $this->levenshteinNormalized($predictedValue, $expectedValue);
            $wer = $this->wordErrorRate($predictedValue, $expectedValue);

            $characterErrors += $cer['errors'];
            $characterLength += $cer['length'];
            $wordErrors += $wer['errors'];
            $wordLength += $wer['length'];

            $fieldMetrics[$field] = [
                'exact_match' => $exactMatch,
                'precision' => $precisionRecall['precision'],
                'recall' => $precisionRecall['recall'],
                'f1' => $precisionRecall['f1'],
                'character_error_rate' => $cer['rate'],
                'word_error_rate' => $wer['rate'],
            ];
        }

        $aggregatePrecision = $this->average($fieldMetrics, 'precision');
        $aggregateRecall = $this->average($fieldMetrics, 'recall');
        $aggregateF1 = $this->average($fieldMetrics, 'f1');

        return [
            'exact_match' => round(($exactMatches / count($fields)) * 100, 2),
            'precision' => $aggregatePrecision,
            'recall' => $aggregateRecall,
            'f1' => $aggregateF1,
            'character_error_rate' => $characterLength > 0
                ? round($characterErrors / $characterLength, 4)
                : 0,
            'word_error_rate' => $wordLength > 0
                ? round($wordErrors / $wordLength, 4)
                : 0,
            'fields' => $fieldMetrics,
        ];
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim(preg_replace('/\s+/', ' ', $value)));
        $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);

        return trim($transliterated !== false ? $transliterated : $value);
    }

    private function tokenPrecisionRecall(string $predicted, string $expected): array
    {
        $predictedTokens = array_values(array_filter(preg_split('/\W+/u', $predicted, -1, PREG_SPLIT_NO_EMPTY) ?: []));
        $expectedTokens = array_values(array_filter(preg_split('/\W+/u', $expected, -1, PREG_SPLIT_NO_EMPTY) ?: []));
        $truePositives = count(array_intersect($predictedTokens, $expectedTokens));
        $precision = count($predictedTokens) > 0 ? $truePositives / count($predictedTokens) : 0;
        $recall = count($expectedTokens) > 0 ? $truePositives / count($expectedTokens) : 0;
        $f1 = ($precision + $recall) > 0 ? (2 * $precision * $recall) / ($precision + $recall) : 0;

        return [
            'precision' => round($precision, 4),
            'recall' => round($recall, 4),
            'f1' => round($f1, 4),
        ];
    }

    private function levenshteinNormalized(string $predicted, string $expected): array
    {
        $errors = levenshtein($predicted, $expected);
        $length = max(strlen($expected), 1);

        return [
            'errors' => $errors,
            'length' => $length,
            'rate' => round($errors / $length, 4),
        ];
    }

    private function wordErrorRate(string $predicted, string $expected): array
    {
        $predictedWords = array_values(array_filter(preg_split('/\s+/', $predicted) ?: []));
        $expectedWords = array_values(array_filter(preg_split('/\s+/', $expected) ?: []));
        $length = max(count($expectedWords), 1);
        $errors = $this->wordEditDistance($predictedWords, $expectedWords);

        return [
            'errors' => $errors,
            'length' => $length,
            'rate' => round($errors / $length, 4),
        ];
    }

    private function wordEditDistance(array $predicted, array $expected): int
    {
        $predictedLength = count($predicted);
        $expectedLength = count($expected);
        $distance = array_fill(0, $predictedLength + 1, null);

        for ($predictedIndex = 0; $predictedIndex <= $predictedLength; $predictedIndex++) {
            $distance[$predictedIndex] = array_fill(0, $expectedLength + 1, 0);
            $distance[$predictedIndex][0] = $predictedIndex;
        }

        for ($expectedIndex = 0; $expectedIndex <= $expectedLength; $expectedIndex++) {
            $distance[0][$expectedIndex] = $expectedIndex;
        }

        for ($predictedIndex = 1; $predictedIndex <= $predictedLength; $predictedIndex++) {
            for ($expectedIndex = 1; $expectedIndex <= $expectedLength; $expectedIndex++) {
                $substitutionCost = $predicted[$predictedIndex - 1] === $expected[$expectedIndex - 1] ? 0 : 1;
                $distance[$predictedIndex][$expectedIndex] = min(
                    $distance[$predictedIndex - 1][$expectedIndex] + 1,
                    $distance[$predictedIndex][$expectedIndex - 1] + 1,
                    $distance[$predictedIndex - 1][$expectedIndex - 1] + $substitutionCost
                );
            }
        }

        return $distance[$predictedLength][$expectedLength];
    }

    private function average(array $fieldMetrics, string $key): float
    {
        $sum = array_sum(array_map(fn (array $metric) => (float) $metric[$key], $fieldMetrics));

        return round($sum / max(count($fieldMetrics), 1), 4);
    }
}
