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

## Comandos experimentales

```bash
php artisan docs:import-batch
php artisan docs:experimental-report
```

El lote sintético debe estar en `storage/app/lote_50`.
