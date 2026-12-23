# DocuFlow AI — Plataforma Web de Gestión Documental Inteligente



**Curso:** Aplicaciones Distribuidas I — Escuela Profesional de Ingeniería de Sistemas e Informática (EPISI)  

**Institución:** Universidad Nacional del Santa (UNS) — Nuevo Chimbote, Perú  

**Proyecto:** Grupo 01 — DocuFlow AI  



---



## 1. Descripción General



**DocuFlow AI** es una aplicación web distribuida desarrollada bajo arquitectura cliente-servidor y patrón **Modelo-Vista-Controlador (MVC)** con **Laravel 11** y **MySQL**. Centraliza el registro, clasificación, almacenamiento digital, búsqueda semántica y consulta conversacional de documentos administrativos.



Integra **Inteligencia Artificial real mediante Google Gemini API** (gemini-3.5-flash-lite) para realizar reconocimiento óptico y comprensión multimodal sobre archivos PDF e imágenes (JPG/PNG), proponiendo metadatos estructurados que el operador puede revisar y corregir antes de su confirmación definitiva. Adicionalmente, incorpora un **Asistente RAG (Retrieval-Augmented Generation)** que responde consultas en lenguaje natural fundamentadas en el repositorio institucional con citas verificables.



---



## 2. Arquitectura Tecnológica



* **Frontend:** HTML5, CSS3, Bootstrap 5.3, FontAwesome 6, JavaScript (Fetch API) y plantillas Blade.

* **Backend:** PHP 8.2+ y Framework Laravel 11 bajo patrón MVC.

* **Base de Datos:** MySQL 8.0+ gestionado mediante Eloquent ORM y migraciones versionadas.

* **Procesamiento Documental e IA:** smalot/pdfparser para extracción local de texto + Google Gemini API (generateContent) para extracción estructurada JSON y respuestas RAG.

* **API REST:** Endpoint JSON en /api/v1/documents para interoperabilidad externa.

* **Seguridad:** Autenticación de sesiones, cifrado de contraseñas con Bcrypt, control de acceso basado en roles (Administrador, Operador), validación en servidor, protección CSRF y gestión de secretos mediante .env.



---



## 3. Requisitos del Sistema



* **Entorno Local:** Laragon 6.0+ (Apache/Nginx, PHP >= 8.2, MySQL >= 8.0) o servidor web equivalente.

* **Gestor de Dependencias:** Composer 2.x.

* **Extensiones PHP habilitadas:** curl, fileinfo, mbstring, openssl, pdo_mysql, tokenizer, xml.

* **Credencial externa:** Clave API gratuita de Google AI Studio (tu_clave_api_de_google_ai_studio).



---



## 4. Guía de Instalación y Despliegue (Laragon)



### Paso 1: Clonar el repositorio

Ubícate en la carpeta raíz web de Laragon (C:\laragon\www\) y clona el proyecto:


git clone https://github.com/ZaidL19/DocuFlow.git

cd DocuFlow




### Paso 2: Instalar dependencias de PHP


composer install




### Paso 3: Configurar variables de entorno

Copia la plantilla .env.example hacia .env y genera la clave de cifrado de Laravel:

copy .env.example .env

php artisan key:generate





Abre el archivo .env y configura tu conexión MySQL y tu clave personal de Google Gemini API:


APP_NAME="DocuFlow AI"

APP_URL=http://docuflow.test



DB_CONNECTION=mysql

DB_HOST=127.0.0.1

DB_PORT=3306

DB_DATABASE=bd_docuflow_ai

DB_USERNAME=root

DB_PASSWORD=1234



SESSION_DRIVER=file

FILESYSTEM_DISK=public



GEMINI_API_KEY= tu_clave_api_de_google_ai_studio

GEMINI_MODEL=gemini-3.5-flash-lite




### Paso 4: Crear la base de datos y ejecutar migraciones

1. Crea una base de datos vacía llamada bd_docuflow_ai en MySQL (mediante HeidiSQL o phpMyAdmin) con cotejamiento utf8mb4_unicode_ci.

2. Ejecuta las migraciones y los datos iniciales (*seeders*):


php artisan migrate:fresh --seed




### Paso 5: Habilitar almacenamiento público de archivos

Crea el enlace simbólico para que los PDFs e imágenes cargados sean accesibles desde el visor web:


php artisan storage:link




### Paso 6: Iniciar el servidor

* **Con Virtual Host de Laragon:** Inicia **Start All** en Laragon y accede desde el navegador a https://zaidl19.github.io/DocuFlow/.

* **Con servidor integrado de Artisan:** Ejecuta php artisan serve y accede a http://127.0.0.1:8000.



---



## 5. Credenciales de Demostración



El seeder (database/seeders/DatabaseSeeder.php) registra automáticamente los siguientes usuarios de prueba con contraseñas cifradas mediante Bcrypt:



| Rol | Correo Institucional | Contraseña | Permisos Principales |

| :--- | :--- | :--- | :--- |

| **Administrador** | admin@docuflow.com | Admin123* | Acceso total, carga con IA, carga manual, revisión, RAG, auditoría y eliminación de documentos. |

| **Operador** | operador@docuflow.com | Operador123* | Carga con IA, carga manual, validación de metadatos, consultas al asistente RAG y auditoría. |



---



## 6. Módulos Principales y Endpoints



### Rutas Web (routes/web.php)

* GET /login — Autenticación de usuarios.

* GET / — Dashboard ejecutivo con métricas operativas y rendimiento de IA (latencia en ms y precisión *Exact Match*).

* `GET /documents/create` — Registro dual de documentos: **Carga con IA (OCR + LLM)** y **Carga Manual** (línea base).

* `GET /documents/{id}/review` — Pantalla dividida de validación humana (visor del documento original + metadatos extraídos editables).

* `GET /documents` — Repositorio central con búsqueda por código, asunto, remitente, tipo, estado y contenido OCR.

* `GET /rag-assistant` — Asistente conversacional RAG fundamentado exclusivamente en documentos validados con citas de fuente [CÓDIGO].

* `GET /audit` — Trazas experimentales de extracción IA (ai_extraction_logs) e historial de auditoría del sistema (audit_logs).



### API REST (routes/api.php)

* GET /api/v1/documents — Devuelve en formato JSON el listado estructurado de documentos validados y sus categorías.



---



## 7. Pruebas Automatizadas y Carga Experimental



* **Ejecutar pruebas funcionales PHPUnit:**


  php artisan test


* **Procesamiento experimental por lote (Batch IA):**

  Coloca documentos PDF/JPG/PNG en storage/app/lote_50/ y ejecuta:


  php artisan docs:import-batch


  Este comando procesa cada documento contra la API real de Gemini y registra la respuesta cruda, los metadatos validados y el tiempo de ejecución en milisegundos en la tabla ai_extraction_logs.



---



## 8. Estructura del Proyecto




DocuFlow/

├── app/

│   ├── Console/Commands/    # Comando Artisan para procesamiento experimental por lote

│   ├── Http/

│   │   ├── Controllers/     # Controladores MVC (Auth, Dashboard, Document, RagSearch, Audit)

│   │   └── Middleware/      # Control de acceso por roles (CheckRole)

│   ├── Models/              # Modelos Eloquent (User, Document, DocumentCategory, AiExtractionLog, AuditLog)

│   └── Services/            # AiDocumentService (integración real con Google Gemini API y PDFParser)

├── config/                  # Configuración de base de datos, almacenamiento y servicios externos

├── database/

│   ├── migrations/          # Esquema relacional MySQL ejecutado por Artisan

│   └── seeders/             # Usuarios demo y categorías documentales iniciales

├── resources/views/         # Vistas Blade (layouts, auth, dashboard, documents, rag, audit)

├── routes/                  # Definición de rutas web.php y api.php

├── tests/Feature/           # Pruebas automatizadas de flujos y seguridad

├── .env.example             # Plantilla de variables de entorno (sin secretos)
└── README.md                # Documentación técnica de instalación y uso

---

## 9. Alcance funcional final

Los módulos operativos cerrados son:

1. Autenticación y cierre de sesión.
2. Roles Administrador, Operador y Auditor.
3. Registro documental manual y asistido por IA.
4. Revisión humana de metadatos extraídos.
5. Repositorio con filtros y búsqueda sobre metadatos y texto OCR.
6. Asistente RAG limitado a documentos con estado `validado`.
7. Auditoría de acciones y trazas experimentales de extracción.
8. API REST de lectura de documentos validados.

Las operaciones destructivas están restringidas al rol Administrador. Los errores de carga se muestran sin exponer secretos ni respuestas completas del proveedor externo.

## 10. API REST

Base: `/api/v1`

| Método | Ruta | Descripción | Respuestas principales |
|---|---|---|---|
| `GET` | `/documents` | Lista documentos validados | `200`, `429` |
| `GET` | `/documents/{id}` | Obtiene un documento validado | `200`, `404`, `429` |

Ejemplo:

```bash
curl "http://127.0.0.1:8000/api/v1/documents"
```

Respuesta:

```json
{
  "status": "success",
  "count": 1,
  "data": [
    {
      "id": 1,
      "documentCode": "OFICIO N° 001-2026",
      "documentType": "Oficio",
      "subject": "Solicitud de información"
    }
  ]
}
```

Los datos expuestos son de sólo lectura y se limitan a documentos validados. Las rutas API tienen limitación de 60 solicitudes por minuto.

## 11. Base de datos y respaldo

Antes de ejecutar el proyecto se requiere MySQL 8 con una base llamada `bd_docuflow_ai`.

```sql
CREATE DATABASE bd_docuflow_ai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Migraciones y datos demostrativos:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
```

Respaldo y restauración MySQL:

```bash
mysqldump -u root -p bd_docuflow_ai > respaldo_docuflow.sql
mysql -u root -p bd_docuflow_ai < respaldo_docuflow.sql
```

No incluyas las contraseñas reales del servidor en archivos versionados.

## 12. Evaluación experimental de IA

El flujo correcto compara la propuesta de Gemini con la corrección humana al confirmar un documento:

- Exact Match por campo y promedio global.
- Character Error Rate (CER) por campo y agregado.
- Latencia de procesamiento en milisegundos.
- Método de extracción y modelo utilizado.
- Datos humanos verificados y trazabilidad del caso.

El lote importado no asigna `100%` de precisión automáticamente. Los archivos quedan en `pendiente_revision` hasta que un operador confirme los metadatos.

Resumen reproducible:

```bash
php artisan docs:experimental-report
```

Exportación desde la aplicación:

- Ruta web: `/audit/export`
- Permiso: Administrador o Auditor
- Formato: CSV UTF-8 con un registro por ejecución de IA

Los casos sin revisión humana deben excluirse del denominador de Exact Match y CER.

## 13. Seguridad y configuración

- Contraseñas cifradas con Bcrypt.
- Sesiones autenticadas y protección CSRF.
- Validación de archivos por tipo y tamaño máximo de 10 MB.
- Control de autorización por middleware de rol.
- Secretos externos únicamente en `.env`.
- API key y datos sensibles nunca deben añadirse a Git.
- Auditoría de carga, revisión, eliminación y consultas RAG.
- Archivo público sólo para demostración; en producción se recomienda almacenamiento privado y URLs autorizadas.

Comprobación de archivos sensibles antes de publicar:

```bash
git grep -n "AIza"
git status --short
```

## 14. Pruebas y demostración

Ejecutar:

```bash
php artisan test
php artisan route:list
```

Pruebas disponibles: acceso de invitados, acceso autenticado, restricción de eliminación por rol, publicación exclusiva de documentos validados mediante API y acceso al exportador experimental.

Demostración mínima de extremo a extremo:

1. Iniciar sesión como Administrador o Operador.
2. Cargar un documento PDF o imagen con extracción IA.
3. Revisar y corregir metadatos.
4. Confirmar el documento para convertirlo en validado.
5. Buscarlo en el repositorio.
6. Consultarlo mediante el asistente RAG.
7. Revisar las trazas en Auditoría.
8. Exportar el CSV experimental.

## 15. Resultados experimentales reales del dataset sintético

La ejecución comparó 50 documentos PDF sintéticos, no datos reales:

| Método | Exact Match | Precision | Recall | F1 | CER | WER | Latencia |
|---|---:|---:|---:|---:|---:|---:|---:|
| PDFParser/regex | Menor que Gemini | Hasta 0.5000 por campo | Hasta 0.3600 por campo | Hasta 0.2331 | Documentado por caso | Documentado por caso | 1 ms |
| Gemini | 99.52% | 1.0000 | 0.9984 | 0.9991 | 0.0047 | 0.0380 | 4001 ms promedio |

Por campo, Gemini logró P/R/F1 de 1.0000/1.0000/1.0000 en código, tipo, fecha, remitente y destinatario. El asunto obtuvo 1.0000/0.9903/0.9947.

Comandos reproducibles:

```bash
php artisan docs:import-batch storage/app/lote_50
php artisan docs:experimental-report
php artisan docs:export-results
```

La exportación queda en `04_Evidencias/resultados_experimentales.csv`. La verdad terrestre se encuentra en `06_Investigacion/dataset_casos.csv` y está declarada como sintética.

## 16. Búsqueda semántica y autenticación API

El repositorio combina ranking por embeddings con búsqueda SQL como fallback. Cada consulta se convierte en embedding y los documentos validados se ordenan por similitud coseno; si el proveedor no responde, se usa `LIKE` sobre metadatos y OCR.

El RAG combina recuperación SQL inicial con embeddings persistidos y similitud coseno. Los embeddings se generan con `GEMINI_EMBEDDING_MODEL=gemini-embedding-001` y se reindexan mediante:

```bash
php artisan docs:index-embeddings
```

Si el proveedor no está disponible o una base contiene documentos sin embedding, el sistema conserva recuperación SQL como degradación controlada.

La API REST requiere `DOCUFLOW_API_TOKEN` en `.env` y el header `X-API-TOKEN` o `Authorization: Bearer`.

Ejemplo:

```bash
curl -H "X-API-TOKEN: $DOCUFLOW_API_TOKEN" http://127.0.0.1:8000/api/v1/documents
```