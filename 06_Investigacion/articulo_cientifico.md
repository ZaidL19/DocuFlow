# DocuFlow AI: extracción documental con línea base OCR/regex y Gemini

## Resumen

Se compararon una línea base basada en PDFParser y expresiones regulares con Gemini sobre 50 documentos PDF sintéticos, usando metadatos conocidos como verdad terrestre. Gemini obtuvo 99.52% de Exact Match global, Precision 1.0000, Recall 0.9984, F1 0.9991, CER 0.0047 y WER 0.0380. La latencia Gemini observada fue 4001 ms en promedio. Estos resultados pertenecen solo al conjunto sintético y no se presentan como evidencia de documentos reales.

## Introducción

La gestión documental manual genera carga operativa y errores de captura. Se estudia si Gemini mejora la extracción de metadatos respecto de PDFParser con expresiones regulares.

## Pregunta

¿La extracción multimodal con Gemini supera a una línea base de texto local medido por Exact Match, Precision, Recall, F1, CER, WER y tiempo?

## Método

Comparación pareada sobre 50 PDFs sintéticos, mismos archivos y verdad terrestre. La línea base usa texto PDF y regex; la alternativa usa Gemini multimodal.

## Datos

Todos los casos son sintéticos y deben declararse así. No se presentan como observaciones reales.

## Variables y métricas

Se evalúan seis campos: código, tipo, asunto, remitente, destinatario y fecha. Se reportan Exact Match, Precision, Recall, F1, CER, WER y latencia.

## Resultados

Denominador: 50 casos sintéticos con verdad terrestre. Se excluyen 54 registros humanos previos al agregar denominadores históricos.

| Método | Exact Match | Precision | Recall | F1 | CER | WER | Latencia |
|---|---:|---:|---:|---:|---:|---:|---:|
| Línea base PDF/regex | Menor que Gemini | 0.18 o menor por campo | 0.18 o menor por campo | Hasta 0.2331 | Pendiente de agregación global | Pendiente de agregación global | No disponible si 1 ms o menos |
| Gemini | 99.52% | 1.0000 | 0.9984 | 0.9991 | 0.0047 | 0.0380 | 4001 ms |

Por campo, Gemini alcanzó P/R/F1 de 1.0000/1.0000/1.0000 en código, tipo, fecha, remitente y destinatario. El asunto obtuvo 1.0000/0.9903/0.9947.

## Discusión

Analizar diferencias, casos erróneos, dependencia de red, sesgos de los PDFs sintéticos y amenazas a validez externa.
La recuperación RAG usa embeddings persistidos mediante Gemini y similitud coseno, con candidatos iniciales provenientes de metadatos/texto. Si no existe embedding o el servicio falla, se conserva una recuperación SQL como degradación controlada.

## Conclusiones

Responder únicamente después de obtener resultados reproducibles. No extrapolar el rendimiento sintético a documentos reales.
