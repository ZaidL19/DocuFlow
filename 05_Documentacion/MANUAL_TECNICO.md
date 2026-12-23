# Manual técnico

## Requisitos

- PHP 8.2+
- Composer
- MySQL 8
- Laravel 11
- Extensiones PDO, curl, fileinfo, mbstring y openssl

## Instalación

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Configura `DB_*` y `GEMINI_API_KEY` sin publicar secretos reales.

Variables adicionales:

```dotenv
GEMINI_EMBEDDING_MODEL=gemini-embedding-001
DOCUFLOW_API_TOKEN=un_token_largo_y_aleatorio
```

Para indexar documentos existentes:

```bash
php artisan docs:index-embeddings
```

## Comandos experimentales

```bash
php artisan docs:import-batch
php artisan docs:experimental-report
```

El lote sintético debe estar en `storage/app/lote_50`.
