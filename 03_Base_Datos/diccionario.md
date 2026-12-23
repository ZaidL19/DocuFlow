# Diccionario de datos resumido

## users

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | No | PK | Identificador |
| name | VARCHAR(120) | No |  | Nombre |
| email | VARCHAR(150) | No | UK | Inicio de sesión |
| password | VARCHAR | No |  | Hash Bcrypt |
| role | ENUM | No |  | Administrador, Operador o Auditor |

## documents

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | No | PK | Identificador |
| user_id | BIGINT UNSIGNED | No | FK users | Usuario creador |
| category_id | BIGINT UNSIGNED | Sí | FK categories | Categoría |
| documentCode | VARCHAR(80) | No |  | Código documental |
| documentType | VARCHAR(60) | No |  | Tipo |
| subject | TEXT | No |  | Asunto |
| sender | VARCHAR(180) | No |  | Remitente |
| recipient | VARCHAR(180) | No |  | Destinatario |
| issueDate | DATE | No |  | Fecha |
| extractedText | LONGTEXT | Sí |  | Texto OCR/local |
| filePath | VARCHAR(255) | No |  | Ruta almacenada |
| status | ENUM | No |  | Pendiente, validado o archivado |

## ai_extraction_logs

Guarda modelo, respuesta cruda, verdad terrestre sintética, datos humanos, tiempo, Exact Match, P/R/F1, CER/WER y métricas de la línea base.

## audit_logs

Guarda usuario, acción, documento, detalles e IP para trazabilidad.
