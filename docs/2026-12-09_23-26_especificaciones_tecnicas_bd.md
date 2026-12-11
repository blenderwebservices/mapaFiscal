# Especificaciones Técnicas y Esquema de Base de Datos
## **MapaFiscal App 2027 — Plataforma Web para Contadores y Despachos**

**Versión:** 2.0 (MySQL 8.0 + Laravel)  
**Fecha:** 2026-12-10  
**Base normativa:** Reforma Fiscal 2027 (DOF `2026-11-13`), LISR, LIVA, CFF, LIF 2027 y RMF vigente.

---

## 1. Arquitectura de Plataforma Web (SaaS Multi-Tenant)

- **Modelo:** Multi-tenant lógico por `despacho_id` con aislamiento de datos por firma contable y control de acceso basado en roles (`socio`, `contador`, `auxiliar`).
- **Backend / API:** **Laravel (PHP 8.4)** con arquitectura en capas (`Controllers` → `FiscalCalculatorService` → `Eloquent Models`), sirviendo vistas Blade/SPA responsivas y API REST JSON (`/api/v1`) con colas (`Laravel Queue`) para procesamiento masivo de XML CFDI 4.0, cruce contra Lista 69-B y alertas.
- **Base de Datos:** **MySQL 8.0+** (`InnoDB`, `utf8mb4_unicode_ci`) con tablas paramétricas versionadas por ejercicio fiscal.
- **Motor Normativo Parametrizado:** Todas las cifras variables (`UMA`, `Salario Mínimo`, `Tarifas arts. 96 y 152`, `Tabla RESICO`, `Multas Anexo 5`, `Tasas de recargos`) residen en tablas versionadas, permitiendo publicar la actualización de **RMF 2027** y **UMA 2027** sin despliegues de código.

---

## 2. Diagrama Entidad-Relación (Resumen)

```
despachos 1──* usuarios_despacho
despachos 1──* clientes_contribuyentes
clientes_contribuyentes 1──* cfdi_comprobantes
clientes_contribuyentes 1──* obligaciones_mensuales
clientes_contribuyentes 1──* checklist_cliente_items
clientes_contribuyentes 1──* alertas_fiscales
tablas_parametricas_anuales (versionadas por ejercicio)
tarifas_isr (art_96, art_152, resico_mensual, resico_anual)
proveedores_lista_69b (catálogo público SAT)
```

---

## 3. Esquema de Base de Datos (MySQL 8.0+ DDL)

```sql
CREATE DATABASE IF NOT EXISTS mapafiscal_2027
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE mapafiscal_2027;

-- 1. Multi-tenancy de Despachos
CREATE TABLE despachos (
  id CHAR(36) NOT NULL PRIMARY KEY,
  nombre_comercial VARCHAR(180) NOT NULL,
  rfc_despacho VARCHAR(13) NULL,
  plan_suscripcion VARCHAR(40) NOT NULL DEFAULT 'profesional',
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios_despacho (
  id CHAR(36) NOT NULL PRIMARY KEY,
  despacho_id CHAR(36) NOT NULL,
  nombre VARCHAR(140) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  rol ENUM('socio', 'contador', 'auxiliar') NOT NULL DEFAULT 'contador',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_usuarios_despacho FOREIGN KEY (despacho_id) REFERENCES despachos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Cartera de Clientes del Despacho
CREATE TABLE clientes_contribuyentes (
  id CHAR(36) NOT NULL PRIMARY KEY,
  despacho_id CHAR(36) NOT NULL,
  contador_asignado_id CHAR(36) NULL,
  rfc VARCHAR(13) NOT NULL,
  razon_social VARCHAR(220) NOT NULL,
  tipo_persona ENUM('FISICA', 'MORAL') NOT NULL,
  regimen_fiscal ENUM(
    'RESICO_PF', 'RESICO_PM', 'ACTIVIDAD_EMPRESARIAL',
    'ARRENDAMIENTO', 'PLATAFORMAS', 'ASALARIADO',
    'PM_GENERAL', 'PM_MAS_50M'
  ) NOT NULL,
  codigo_postal_fiscal CHAR(5) NOT NULL,
  ingresos_ejercicio_anterior DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  ingresos_mes_actual DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  compras_mes_actual DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  -- Control de cumplimiento 2027
  buzon_habilitado TINYINT(1) NOT NULL DEFAULT 0,
  buzon_medios_confirmados TINYINT(1) NOT NULL DEFAULT 0,
  efirma_vence_el DATE NULL,
  opinion_32d_estado ENUM('POSITIVA', 'NEGATIVA', 'PENDIENTE') NOT NULL DEFAULT 'PENDIENTE',
  omisiones_resico_2026 TINYINT UNSIGNED NOT NULL DEFAULT 0,
  -- Opción IVA 7% RESICO (LIF 2027 art. 25 fr. XVIII)
  resico_iva_opcion ENUM('16_PCT', '7_PCT') NOT NULL DEFAULT '16_PCT',
  fecha_primer_cobro_2027 DATE NULL,
  aviso_iva_7_presentado TINYINT(1) NOT NULL DEFAULT 0,
  -- Adeudos regularizables (LIF 2027 transitorio 21)
  adeudos_2025_o_antes DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  telefono_whatsapp VARCHAR(20) NULL,
  email_contacto VARCHAR(180) NULL,
  notas TEXT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_despacho_rfc (despacho_id, rfc),
  CONSTRAINT fk_clientes_despacho FOREIGN KEY (despacho_id) REFERENCES despachos(id) ON DELETE CASCADE,
  CONSTRAINT fk_clientes_contador FOREIGN KEY (contador_asignado_id) REFERENCES usuarios_despacho(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Parámetros Fiscales Versionados (actualizables con RMF / UMA 2027)
CREATE TABLE tablas_parametricas_anuales (
  ejercicio SMALLINT UNSIGNED NOT NULL PRIMARY KEY,
  uma_diaria DECIMAL(10,2) NOT NULL,
  uma_mensual DECIMAL(10,2) NOT NULL,
  uma_anual DECIMAL(12,2) NOT NULL,
  salario_minimo_general DECIMAL(10,2) NOT NULL,
  salario_minimo_zlfn DECIMAL(10,2) NOT NULL,
  tope_resico_pf DECIMAL(15,2) NOT NULL,
  tope_resico_pm DECIMAL(15,2) NOT NULL,
  exencion_agro_resico DECIMAL(15,2) NOT NULL,
  tasa_retencion_bancos DECIMAL(6,4) NOT NULL,
  tasa_recargo_prorroga DECIMAL(6,4) NOT NULL,
  tasa_recargo_mora DECIMAL(6,4) NOT NULL,
  estatus_normativo ENUM('OFICIAL', 'PRELIMINAR_RMF_PENDIENTE') NOT NULL DEFAULT 'OFICIAL',
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tarifas_isr (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ejercicio SMALLINT UNSIGNED NOT NULL,
  tipo_tarifa ENUM('ART_96_MENSUAL', 'ART_152_ANUAL', 'RESICO_MENSUAL', 'RESICO_ANUAL') NOT NULL,
  limite_inferior DECIMAL(15,2) NOT NULL,
  limite_superior DECIMAL(15,2) NULL,
  cuota_fija DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  porcentaje_excedente DECIMAL(6,4) NOT NULL,
  INDEX idx_tarifas_ejercicio_tipo (ejercicio, tipo_tarifa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. CFDI 4.0 e Ingesta XML
CREATE TABLE cfdi_comprobantes (
  id CHAR(36) NOT NULL PRIMARY KEY,
  cliente_id CHAR(36) NOT NULL,
  uuid_sat CHAR(36) NOT NULL,
  tipo_comprobante ENUM('I', 'E', 'P', 'N', 'T') NOT NULL,
  direccion ENUM('EMITIDO', 'RECIBIDO') NOT NULL,
  rfc_contraparte VARCHAR(13) NOT NULL,
  nombre_contraparte VARCHAR(220) NULL,
  fecha_emision DATETIME NOT NULL,
  fecha_cobro_pago DATE NULL,
  metodo_pago VARCHAR(5) NULL,
  forma_pago VARCHAR(5) NULL,
  uso_cfdi VARCHAR(5) NULL,
  subtotal DECIMAL(15,2) NOT NULL,
  iva_trasladado DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  iva_retenido DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  isr_retenido DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(15,2) NOT NULL,
  estatus_sat ENUM('VIGENTE', 'CANCELADO', 'PENDIENTE_ACEPTACION') NOT NULL DEFAULT 'VIGENTE',
  motivo_cancelacion CHAR(2) NULL,
  es_deduccion_personal TINYINT(1) NOT NULL DEFAULT 0,
  categoria_deduccion VARCHAR(40) NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cliente_uuid (cliente_id, uuid_sat),
  CONSTRAINT fk_cfdi_cliente FOREIGN KEY (cliente_id) REFERENCES clientes_contribuyentes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Control de Declaraciones Mensuales y Radar de Salida RESICO
CREATE TABLE obligaciones_mensuales (
  id CHAR(36) NOT NULL PRIMARY KEY,
  cliente_id CHAR(36) NOT NULL,
  ejercicio SMALLINT UNSIGNED NOT NULL,
  mes TINYINT UNSIGNED NOT NULL,
  fecha_vencimiento DATE NOT NULL,
  ingresos_cobrados DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  compras_iva_acreditable DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  isr_calculado DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  iva_calculado_16 DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  iva_calculado_7 DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  estatus ENUM('PENDIENTE', 'PRESENTADA', 'OMITIDA', 'EXTEMPORANEA') NOT NULL DEFAULT 'PENDIENTE',
  fecha_presentacion DATE NULL,
  numero_operacion_sat VARCHAR(40) NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cliente_periodo (cliente_id, ejercicio, mes),
  CONSTRAINT fk_obligacion_cliente FOREIGN KEY (cliente_id) REFERENCES clientes_contribuyentes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Checklist del Contador (Bono 5) y Alertas Preventivas
CREATE TABLE checklist_cliente_items (
  id CHAR(36) NOT NULL PRIMARY KEY,
  cliente_id CHAR(36) NOT NULL,
  clave_item VARCHAR(60) NOT NULL,
  titulo VARCHAR(220) NOT NULL,
  categoria VARCHAR(40) NOT NULL,
  fundamento_legal VARCHAR(120) NULL,
  completado TINYINT(1) NOT NULL DEFAULT 0,
  completado_por CHAR(36) NULL,
  completado_en TIMESTAMP NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cliente_item (cliente_id, clave_item),
  CONSTRAINT fk_check_cliente FOREIGN KEY (cliente_id) REFERENCES clientes_contribuyentes(id) ON DELETE CASCADE,
  CONSTRAINT fk_check_usuario FOREIGN KEY (completado_por) REFERENCES usuarios_despacho(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE proveedores_lista_69b (
  rfc VARCHAR(13) NOT NULL PRIMARY KEY,
  nombre_razon_social VARCHAR(240) NOT NULL,
  situacion ENUM('PRESUNTO', 'DEFINITIVO', 'DESVIRTUADO', 'SENTENCIA_FAVORABLE') NOT NULL,
  fecha_publicacion_dof DATE NOT NULL,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE alertas_fiscales (
  id CHAR(36) NOT NULL PRIMARY KEY,
  cliente_id CHAR(36) NOT NULL,
  tipo_alerta VARCHAR(50) NOT NULL,
  severidad ENUM('INFO', 'ADVERTENCIA', 'CRITICA') NOT NULL,
  mensaje TEXT NOT NULL,
  fecha_limite DATE NULL,
  resuelta TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_alerta_cliente FOREIGN KEY (cliente_id) REFERENCES clientes_contribuyentes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 4. Contratos de Endpoints API REST (`/api/v1`)

| Método | Ruta | Descripción |
| :--- | :--- | :--- |
| `GET` | `/api/v1/clientes` | Lista la cartera del despacho con filtros por régimen, semáforo de riesgo y contador asignado. |
| `POST` | `/api/v1/clientes` | Da de alta un cliente (RFC, régimen, buzón, e.firma, ingresos) y genera su checklist automático. |
| `PATCH` | `/api/v1/clientes/{id}/checklist/{clave}` | Marca o desmarca un ítem del checklist del contador (Bono 5). |
| `POST` | `/api/v1/simuladores/resico-iva-7-vs-16` | Ejecuta comparativa mensual/anual entre IVA 7 % definitivo y 16 % acreditable (`56.25 %`). |
| `POST` | `/api/v1/simuladores/corporativo-50m` | Calcula coeficiente ajustado (`×1.0658` / `×2.6162`), tope de pérdidas 50 % e intereses netos 20 %. |
| `POST` | `/api/v1/simuladores/estimulo-100` | Calcula ahorro por regularización de adeudos 2025 o anteriores (LIF 2027 transitorio 21). |
| `POST` | `/api/v1/simuladores/anual-pf` | Calcula ISR anual art. 152 con topes UMA/15 %, colegiaturas y saldo a favor/cargo. |
| `POST` | `/api/v1/simuladores/arrendamiento` | Compara Deducción Ciega (35 % + predial) vs Gastos Reales vs RESICO. |
| `GET` | `/api/v1/parametros/{ejercicio}` | Devuelve parámetros fiscales (UMA, topes, tasas) y permite actualizar UMA 2027. |
| `PATCH` | `/api/v1/parametros/{ejercicio}/uma` | Actualiza el valor de UMA diaria/mensual/anual para todo el despacho. |
| `GET` | `/api/v1/calendario/2027` | Devuelve vencimientos del despacho con recorrido automático art. 12 CFF. |
