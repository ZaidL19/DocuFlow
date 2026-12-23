<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Services\SemanticEmbeddingService;
use Illuminate\Console\Command;

class IndexDocumentEmbeddings extends Command
{
    protected $signature = 'docs:index-embeddings';

    protected $description = 'Genera embeddings semánticos para documentos validados';

    public function handle(SemanticEmbeddingService $embeddingService): int
    {
        $documents = Document::where('status', 'validado')->get();
        $indexed = 0;

        foreach ($documents as $document) {
            $text = implode("\n", array_filter([
                $document->documentCode,
                $document->documentType,
                $document->subject,
                $document->sender,
                $document->recipient,
                $document->keywords,
                $document->summary,
                $document->extractedText,
            ]));

            $embedding = $embeddingService->embed($text);
            if ($embedding === null) {
                continue;
            }

            $document->update([
                'embedding' => $embedding,
                'embeddingModel' => env('GEMINI_EMBEDDING_MODEL', 'gemini-embedding-001'),
                'embeddingUpdatedAt' => now(),
            ]);
            $indexed++;
        }

        $this->info("Documentos validados indexados: {$indexed}/{$documents->count()}");

        return self::SUCCESS;
    }
}
