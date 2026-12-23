# Código fuente

El repositorio de Git contiene la aplicación completa. No se deben publicar `.env`, API keys ni contraseñas reales.

Puntos principales:

- `app/Http/Controllers`: controladores MVC.
- `app/Models`: modelos Eloquent.
- `app/Services/AiDocumentService.php`: integración real Gemini y línea base PDF/regex.
- `app/Services/ExtractionMetrics.php`: Exact Match, Precision, Recall, F1, CER y WER.
- `database/migrations`: esquema versionado.
- `tests`: pruebas PHPUnit.
