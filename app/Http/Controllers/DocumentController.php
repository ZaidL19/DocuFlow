<?php

namespace App\Http\Controllers;

use App\Models\AiExtractionLog;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Services\AiDocumentService;
use App\Services\ExtractionMetrics;
use App\Services\SemanticEmbeddingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Pagination\LengthAwarePaginator;
use Smalot\PdfParser\Parser;

class DocumentController extends Controller
{
    public function index(Request $request, SemanticEmbeddingService $embeddingService)
    {
        $query = Document::with(['user', 'category'])->latest();

        if ($request->filled('documentType')) {
            $query->where('documentType', $request->input('documentType'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $documents = null;
        $term = trim((string) $request->input('q', ''));

        if ($term !== '') {
            $queryEmbedding = $embeddingService->embed($term);

            if ($queryEmbedding !== null) {
                $candidates = $query->take(500)->get();
                $ranked = $candidates->sortByDesc(function (Document $document) use ($embeddingService, $queryEmbedding) {
                    return is_array($document->embedding)
                        ? $embeddingService->cosineSimilarity($queryEmbedding, $document->embedding)
                        : -1;
                })->values();

                $page = max(1, $request->integer('page', 1));
                $documents = new LengthAwarePaginator(
                    $ranked->slice(($page - 1) * 10, 10)->values(),
                    $ranked->count(),
                    10,
                    $page,
                    ['path' => $request->url(), 'query' => $request->query()]
                );
            }
        }

        if ($documents === null) {
            if ($term !== '') {
                $query->where(function ($q) use ($term) {
                    $q->where('documentCode', 'like', "%{$term}%")
                        ->orWhere('subject', 'like', "%{$term}%")
                        ->orWhere('sender', 'like', "%{$term}%")
                        ->orWhere('recipient', 'like', "%{$term}%")
                        ->orWhere('keywords', 'like', "%{$term}%")
                        ->orWhere('summary', 'like', "%{$term}%")
                        ->orWhere('documentType', 'like', "%{$term}%")
                        ->orWhere('extractedText', 'like', "%{$term}%");
                });
            }

            $documents = $query->paginate(10)->withQueryString();
        }
        $categories = DocumentCategory::all();

        return view('documents.index', compact('documents', 'categories'));
    }

    public function create()
    {
        $categories = DocumentCategory::all();

        return view('documents.create', compact('categories'));
    }

    /**
     * Paso 1: Sube el documento, ejecuta OCR/IA real y redirige a la pantalla de revision editable.
     */
    public function processWithAi(Request $request, AiDocumentService $aiService)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'category_id' => ['nullable', 'exists:document_categories,id'],
        ]);

        $file = $request->file('file');
        $storedPath = $file->store('documents', 'public');
        $absolutePath = Storage::disk('public')->path($storedPath);

        try {
            $aiResult = $aiService->extractMetadata($absolutePath, $file->getMimeType());
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($storedPath);

            return back()->withErrors(['file' => 'Error al procesar con IA: '.$e->getMessage()]);
        }

        $extracted = $aiResult['data'];

        // Crear documento en estado pendiente_revision
        $document = Document::create([
            'user_id' => Auth::id(),
            'category_id' => $request->input('category_id'),
            'documentCode' => $extracted['documentCode'],
            'documentType' => $extracted['documentType'],
            'subject' => $extracted['subject'],
            'sender' => $extracted['sender'],
            'recipient' => $extracted['recipient'],
            'issueDate' => $extracted['issueDate'],
            'keywords' => $extracted['keywords'],
            'summary' => $extracted['summary'],
            'extractedText' => $aiResult['extractedText'],
            'filePath' => $storedPath,
            'originalFileName' => $file->getClientOriginalName(),
            'mimeType' => $file->getMimeType(),
            'fileSize' => $file->getSize(),
            'status' => 'pendiente_revision',
        ]);
        $this->indexDocumentEmbedding($document, app(SemanticEmbeddingService::class));

        // Registrar traza experimental en ai_extraction_logs
        AiExtractionLog::create([
            'document_id' => $document->id,
            'user_id' => Auth::id(),
            'modelUsed' => $aiResult['modelUsed'],
            'extractionMethod' => 'multimodal_api',
            'rawAiResponse' => $aiResult['rawPayload'],
            'processingTimeMs' => $aiResult['processingTimeMs'],
        ]);

        AuditLog::create([
            'document_id' => $document->id,
            'user_id' => Auth::id(),
            'action' => 'AI_EXTRACT',
            'details' => "Extraccion ejecutada con {$aiResult['modelUsed']} en {$aiResult['processingTimeMs']} ms.",
            'ipAddress' => $request->ip(),
        ]);

        return redirect()->route('documents.review', $document->id)
            ->with('success', "Datos extraidos por IA en {$aiResult['processingTimeMs']} ms. Revisa y confirma los campos.");
    }

    /**
     * Paso 2: Vista de revision lado a lado (visor PDF/Imagen + formulario editable).
     */
    public function review(Document $document)
    {
        $categories = DocumentCategory::all();
        $latestAiLog = $document->aiLogs()->latest()->first();

        return view('documents.review', compact('document', 'categories', 'latestAiLog'));
    }

    /**
     * Carga Manual: Guarda el archivo y los metadatos ingresados directamente por el operador.
     */
    public function storeManual(Request $request, SemanticEmbeddingService $embeddingService)
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'category_id' => ['nullable', 'exists:document_categories,id'],
            'documentCode' => ['required', 'string', 'max:80'],
            'documentType' => ['required', 'string', 'max:60'],
            'subject' => ['required', 'string'],
            'sender' => ['required', 'string', 'max:180'],
            'recipient' => ['required', 'string', 'max:180'],
            'issueDate' => ['required', 'date'],
            'keywords' => ['nullable', 'string'],
            'summary' => ['nullable', 'string'],
        ]);

        $file = $request->file('file');
        $storedPath = $file->store('documents', 'public');
        $absolutePath = Storage::disk('public')->path($storedPath);

        // Extraer texto plano local si es PDF para mantener disponible la busqueda y el RAG
        $extractedText = '';
        if ($file->getMimeType() === 'application/pdf' && class_exists(Parser::class)) {
            try {
                $parser = new Parser;
                $pdf = $parser->parseFile($absolutePath);
                $extractedText = trim($pdf->getText());
            } catch (\Throwable $e) {
                $extractedText = '';
            }
        }

        $document = Document::create([
            'user_id' => Auth::id(),
            'category_id' => $validated['category_id'] ?? null,
            'documentCode' => $validated['documentCode'],
            'documentType' => $validated['documentType'],
            'subject' => $validated['subject'],
            'sender' => $validated['sender'],
            'recipient' => $validated['recipient'],
            'issueDate' => $validated['issueDate'],
            'keywords' => $validated['keywords'] ?? null,
            'summary' => $validated['summary'] ?? null,
            'extractedText' => $extractedText,
            'filePath' => $storedPath,
            'originalFileName' => $file->getClientOriginalName(),
            'mimeType' => $file->getMimeType(),
            'fileSize' => $file->getSize(),
            'status' => 'validado',
        ]);
        $this->indexDocumentEmbedding($document, $embeddingService);

        AuditLog::create([
            'document_id' => $document->id,
            'user_id' => Auth::id(),
            'action' => 'MANUAL_UPLOAD',
            'details' => "Registro documental manual ingresado directamente ({$document->documentCode}).",
            'ipAddress' => $request->ip(),
        ]);

        return redirect()->route('documents.index')
            ->with('success', "Documento {$document->documentCode} registrado manualmente correctamente.");
    }

    /**
     * Paso 3: Confirma los metadatos corregidos por el usuario y calcula Exact Match experimental.
     */
    public function confirmReview(Request $request, Document $document, ExtractionMetrics $metrics, SemanticEmbeddingService $embeddingService)
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'exists:document_categories,id'],
            'documentCode' => ['required', 'string', 'max:80'],
            'documentType' => ['required', 'string', 'max:60'],
            'subject' => ['required', 'string'],
            'sender' => ['required', 'string', 'max:180'],
            'recipient' => ['required', 'string', 'max:180'],
            'issueDate' => ['required', 'date'],
            'keywords' => ['nullable', 'string'],
            'summary' => ['nullable', 'string'],
        ]);

        $document->update(array_merge($validated, ['status' => 'validado']));
        $this->indexDocumentEmbedding($document, $embeddingService);

        // Comparar Gemini con la revision humana mediante Exact Match, P/R/F1, CER y WER.
        $aiLog = $document->aiLogs()->latest()->first();
        if ($aiLog && is_array($aiLog->rawAiResponse)) {
            $evaluation = $metrics->evaluate(
                $aiLog->rawAiResponse,
                array_merge($validated, ['issueDate' => (string) $validated['issueDate']])
            );

            $aiLog->update([
                'humanVerifiedData' => $validated,
                'fieldMetrics' => $evaluation['fields'],
                'fieldMatchAccuracy' => $evaluation['exact_match'],
                'characterErrorRate' => $evaluation['character_error_rate'],
                'wordErrorRate' => $evaluation['word_error_rate'],
                'precision' => $evaluation['precision'],
                'recall' => $evaluation['recall'],
                'f1' => $evaluation['f1'],
            ]);
        }

        AuditLog::create([
            'document_id' => $document->id,
            'user_id' => Auth::id(),
            'action' => 'VALIDATE_METADATA',
            'details' => "Metadatos confirmados y almacenados ({$document->documentCode}).",
            'ipAddress' => $request->ip(),
        ]);

        return redirect()->route('documents.index')
            ->with('success', "Documento {$document->documentCode} validado y registrado correctamente.");
    }

    public function show(Document $document)
    {
        $document->load(['user', 'category', 'aiLogs', 'auditLogs.user']);

        return view('documents.show', compact('document'));
    }

    public function destroy(Request $request, Document $document)
    {
        $code = $document->documentCode;
        if ($document->filePath && Storage::disk('public')->exists($document->filePath)) {
            Storage::disk('public')->delete($document->filePath);
        }

        AuditLog::create([
            'document_id' => null,
            'user_id' => Auth::id(),
            'action' => 'DELETE_DOCUMENT',
            'details' => "Eliminacion definitiva del documento {$code}.",
            'ipAddress' => $request->ip(),
        ]);

        $document->delete();

        return redirect()->route('documents.index')
            ->with('success', "Documento {$code} eliminado.");
    }

    private function indexDocumentEmbedding(Document $document, SemanticEmbeddingService $embeddingService): void
    {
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
            return;
        }

        $document->update([
            'embedding' => $embedding,
            'embeddingModel' => env('GEMINI_EMBEDDING_MODEL', 'gemini-embedding-001'),
            'embeddingUpdatedAt' => now(),
        ]);
    }
}
