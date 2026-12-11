# Plan de Implementación: Arquitectura de Producción (Laravel + MySQL 8.0)

**Fecha:** 2026-12-10 22:07  
**Stack de Producción:** Laravel (PHP 8.4) + MySQL 8.0+ (InnoDB, `utf8mb4`)  
**Segmento:** Contadores y Despachos Contables

## 1. Actualización de Especificación a MySQL 8.0
- Actualizar `docs/2026-12-09_23-26_especificaciones_tecnicas_bd.md` cambiando el DDL de PostgreSQL a MySQL 8.0 (`CHAR(36)` UUID, `TIMESTAMP`, `BIGINT UNSIGNED AUTO_INCREMENT`, `TINYINT(1)`, `ENUM`, claves foráneas `InnoDB`).

## 2. Aplicación de Arquitectura en el Workspace
- Instalar Laravel en `/Users/franciscogomezbarragan/Herd/mapaFiscal` sin alterar `docs/` ni los PDFs fuente.
- Configurar `.env` con `DB_CONNECTION=mysql`, `DB_DATABASE=mapafiscal_2027`.
- Crear migraciones, modelos Eloquent y `DatabaseSeeder` con catálogos oficiales 2026–2027.
- Implementar `App\Services\FiscalCalculatorService` y controladores REST bajo `/api/v1`.
- Servir la interfaz web desde `resources/views/app.blade.php` y `public/assets/` consumiendo `/api/v1`.

## 3. Verificación
- Ejecutar `php artisan test` para validar endpoints `/api/v1`, cálculos fiscales (Perfiles A/B/C, Paola, Carmen, Estímulo 100 %, Corporativo >$50M) y persistencia en base de datos.
