# Informe técnico final — DocuFlow AI

## 1. Resumen

DocuFlow AI es una aplicación web distribuida para registrar, clasificar, almacenar y consultar documentos institucionales. Integra Gemini para extracción multimodal y un asistente RAG basado en documentos validados. El producto usa Laravel, MySQL y un diseño MVC.

## 2. Problema y objetivos

El problema es la clasificación y búsqueda manual de documentos institucionales. El objetivo general es reducir el esfuerzo operativo mediante extracción asistida por IA y recuperación fundamentada en fuentes documentales.

## 3. Requerimientos

| Código | Requisito | Módulo | Prueba |
|---|---|---|---|
| RF-01 | Registrarse y autenticar usuarios | Auth | `test_guest_is_redirected_to_login` |
| RF-02 | Cargar documentos PDF/JPG/PNG | Documentos | Prueba manual de carga |
| RF-03 | Extraer metadatos con IA real | Gemini/IA | `docs:import-batch` |
| RF-04 | Revisar y corregir metadatos | Revisión | Flujo confirmReview |
| RF-05 | Buscar documentos y metadatos | Repositorio | Pruebas funcionales |
| RF-06 | Consultar documentos validados mediante RAG | RAG | Consulta web |
| RF-07 | Registrar auditoría experimental | Auditoría | Exportación CSV |
| RF-08 | Exponer documentos validados por API | API REST | `test_api_returns_only_validated_documents` |
| RF-09 | Restringir eliminación por rol | Autorización | `test_operator_cannot_delete_documents` |
| RF-10 | Exportar resultados experimentales | Auditoría | `test_audit_export_is_admin_only` |

## 4. Perfiles

- Administrador: gestión completa y eliminación.
- Operador: carga, revisión, búsqueda y RAG.
- Auditor: consulta y exportación de trazas experimentales.

## 5. Arquitectura

Navegador → rutas Laravel → controladores → servicios → Eloquent/MySQL. La integración externa comunica el servicio `AiDocumentService` con Gemini. PDFParser proporciona una línea base local. Las vistas Blade representan el frontend.

## 6. Base de datos

Migraciones: `users`, `document_categories`, `documents`, `ai_extraction_logs`, `audit_logs`. Claves foráneas, restricciones enum y eliminación controlada se documentan en la carpeta de base de datos.

## 7. Seguridad

Se usa autenticación de sesiones, hashes Bcrypt, CSRF, validación servidor, middleware de roles, limitación API y `.env` para el secreto de Gemini.
La API REST también exige `DOCUFLOW_API_TOKEN` mediante `X-API-TOKEN` o `Authorization: Bearer`.

## 7.1. Búsqueda semántica

El repositorio y el RAG generan embeddings con Gemini, almacenan el vector en MySQL y ordenan candidatos por similitud coseno. Si el servicio de embeddings no está disponible, la recuperación conserva búsqueda SQL sobre metadatos y texto extraído.

## 8. Pruebas

PHPUnit valida redirección de invitados, acceso autenticado, autorización de eliminación, API y exportación. Las métricas de IA se implementan en pruebas unitarias.

## 9. Conclusiones y limitaciones

La aplicación ofrece flujo funcional completo y trazas persistentes. Las limitaciones son dependencia de red/API, disponibilidad del modelo, calidad OCR para imágenes y ausencia de embeddings semánticos en la recuperación actual.

## 10. Entregables

- [Código](../02_Codigo_Fuente/README.md)
- [Base de datos](../03_Base_Datos)
- [Evidencias](../04_Evidencias)
- [Documentación](../05_Documentacion)
- [Investigación](../06_Investigacion)
- [Sustentación](../07_Sustentacion)
