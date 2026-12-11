# Plan de Implementación: MapaFiscal App 2027 (Edición Despachos Contables)

**Fecha:** 2026-12-09 23:26  
**Enfoque:** Contadores y Despachos Contables  
**Fuente normativa principal:** `mapa-fiscal-2027.pdf` (DOF 2026-11-13) y Bonos 1–7.

## 1. Objetivo
Construir la documentación de especificaciones técnicas y esquema de base de datos para una plataforma web SaaS contable, acompañada de un **prototipo web interactivo (MVP)** ejecutable en navegador (compatible con Laravel Herd / servidor estático).

## 2. Módulos del MVP para Contadores y Despachos
1. **Tablero de Cartera y Riesgos 2027 (Bono 5 + Mapa Fiscal):**
   - Gestión multi-cliente por RFC y régimen (`RESICO PF`, `RESICO PM`, `Persona Moral >$50M`, `Asalariado`, `Honorarios/Arrendamiento`, `Plataformas`).
   - Semáforo preventivo: Buzón Tributario (multa `$3,850`–`$11,540` desde `2027-01-01`), vigencia `e.firma`, Opinión `32-D`, omisiones RESICO (alerta < 3 omisiones, `P./J. 209/2026`) y proximidad al tope de `$5,000,000`.
   - Checklist interactivo cliente por cliente (cierre 2026 / arranque 2027) persistente en el navegador.
2. **Simulador Despacho: RESICO IVA 7 % vs 16 % (Parte A, temas 3–4):**
   - Evaluación por perfil o cliente usando la regla del `56.25 %` (`9 ÷ 16`), cálculo de ISR mensual RESICO 2027 (`1.00 %` a `2.50 %` hasta `$5M`) y comparativa de flujo mensual/anual.
3. **Simulador Empresas >$50M y Estímulo 100 % (Parte A, temas 8 y 10):**
   - Ajuste de coeficiente de utilidad (`×1.0658` o `×2.6162` cuando deducciones > `96.67 %`), tope de pérdidas al `50 %` e intereses netos al `20 %`.
   - Calculadora de regularización (LIF 2027 transitorio 21): ahorro en multas/recargos de 2025 o anteriores.
4. **Simulador Anual PF y Arrendamiento (Parte B, temas 16, 17 y 26d):**
   - Cálculo de ISR anual (tarifa art. 152), tope global de deducciones (`min(5 UMA anuales, 15 % ingresos)`), colegiaturas y saldo a favor/a cargo.
   - Comparador de arrendamiento: Deducción Ciega (`35 % + predial`) vs Gastos Reales vs RESICO (`1 %`).
5. **Calendario Fiscal 2027 del Despacho (Bono 4 + Tema 18):**
   - Recálculo de vencimientos del día 17 en fin de semana (art. 12 CFF) y etiquetas de estado (`LEY`, `CÁLCULO`, `DEPENDE DEL SAT`, `PENDIENTE`).
6. **Centro de Comunicación con Clientes (Bonos 1, 2, 5 y 6):**
   - Generador de mensajes listos para WhatsApp/correo por perfil de cliente.
   - Cuadro comparativo `2026 → 2027`, Glosario SAT y buscador de las 40 preguntas reales de clientes con fundamento legal.

## 3. Estructura de Archivos del Prototipo
- `docs/2026-12-09_23-26_especificaciones_tecnicas_bd.md`
- `index.html`
- `assets/styles.css`
- `assets/data.js`
- `assets/calculators.js`
- `assets/app.js`
