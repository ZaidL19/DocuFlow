CREATE DATABASE IF NOT EXISTS bd_docuflow_ai
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bd_docuflow_ai;

-- Ejecutar las migraciones de Laravel para crear el esquema completo:
-- php artisan migrate:fresh --seed
--
-- También se puede usar el respaldo completo:
-- mysqldump -u root -p bd_docuflow_ai > respaldo_docuflow.sql
