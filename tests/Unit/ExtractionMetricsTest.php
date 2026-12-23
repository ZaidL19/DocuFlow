<?php

namespace Tests\Unit;

use App\Services\ExtractionMetrics;
use App\Services\SemanticEmbeddingService;
use PHPUnit\Framework\TestCase;

class ExtractionMetricsTest extends TestCase
{
    public function test_exact_match_returns_full_field_accuracy(): void
    {
        $metrics = new ExtractionMetrics();
        $data = [
            'documentCode' => 'OFICIO 001',
            'documentType' => 'Oficio',
            'subject' => 'Solicitud presupuestal',
            'sender' => 'Recursos Humanos',
            'recipient' => 'Planeamiento',
            'issueDate' => '2026-02-02',
        ];

        $result = $metrics->evaluate($data, $data);

        $this->assertSame(100.0, $result['exact_match']);
        $this->assertSame(1.0, $result['precision']);
        $this->assertSame(1.0, $result['recall']);
        $this->assertSame(1.0, $result['f1']);
        $this->assertSame(0.0, $result['character_error_rate']);
        $this->assertSame(0.0, $result['word_error_rate']);
    }

    public function test_partial_field_match_reports_error_metrics(): void
    {
        $metrics = new ExtractionMetrics();
        $result = $metrics->evaluate(
            [
                'documentCode' => 'OFICIO 002',
                'documentType' => 'Informe',
                'subject' => 'Compra',
                'sender' => 'RRHH',
                'recipient' => 'Planeamiento',
                'issueDate' => '2026-02-03',
            ],
            [
                'documentCode' => 'OFICIO 001',
                'documentType' => 'Oficio',
                'subject' => 'Solicitud presupuestal',
                'sender' => 'Recursos Humanos',
                'recipient' => 'Planeamiento',
                'issueDate' => '2026-02-02',
            ]
        );

        $this->assertLessThan(100, $result['exact_match']);
        $this->assertGreaterThan(0, $result['character_error_rate']);
        $this->assertGreaterThan(0, $result['word_error_rate']);
    }

    public function test_word_error_rate_uses_word_edit_distance(): void
    {
        $metrics = new ExtractionMetrics();
        $result = $metrics->evaluate(
            [
                'documentCode' => 'OFICIO 001',
                'documentType' => 'Oficio',
                'subject' => 'hola mundo',
                'sender' => 'RRHH',
                'recipient' => 'Planeamiento',
                'issueDate' => '2026-02-02',
            ],
            [
                'documentCode' => 'OFICIO 001',
                'documentType' => 'Oficio',
                'subject' => 'hola mundo nuevo',
                'sender' => 'RRHH',
                'recipient' => 'Planeamiento',
                'issueDate' => '2026-02-02',
            ]
        );

        $this->assertEqualsWithDelta(1 / 3, $result['fields']['subject']['word_error_rate'], 0.0001);
    }

    public function test_cosine_similarity_identifies_matching_vectors(): void
    {
        $service = new SemanticEmbeddingService();

        $this->assertEqualsWithDelta(
            1.0,
            $service->cosineSimilarity([1, 0, 1], [1, 0, 1]),
            0.0001
        );
        $this->assertEqualsWithDelta(
            0.0,
            $service->cosineSimilarity([1, 0], [0, 1]),
            0.0001
        );
    }
}
