# Protocolo de evaluación

## Diseño

Se comparan dos métodos sobre los mismos 50 documentos PDF sintéticos:

1. Línea base: PDFParser + expresiones regulares.
2. Alternativa: Gemini multimodal con salida JSON.

## Dataset

`dataset_casos.csv` contiene 50 casos sintéticos identificados como tales. No incluye datos personales reales.

## Variables

- Predicción de código, tipo, asunto, remitente, destinatario y fecha.
- Verdad terrestre conocida en el CSV.
- Latencia en milisegundos.

## Métricas

- Exact Match por campo y global.
- Precision, Recall y F1 por coincidencia de tokens.
- Character Error Rate.
- Word Error Rate.
- Tiempo de procesamiento.

## Procedimiento

```bash
php artisan docs:import-batch
php artisan docs:experimental-report
```

Los resultados se exportan desde `/audit/export` como CSV. Los casos sin verdad terrestre se excluyen de las métricas.
