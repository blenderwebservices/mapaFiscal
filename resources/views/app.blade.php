<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>MapaFiscal 2027 · Plataforma Web para Contadores y Despachos</title>
  <link rel="stylesheet" href="{{ asset('assets/styles.css') }}" />
</head>
<body>
  <div class="app-shell">
    <aside class="sidebar">
      <div class="brand">
        <div class="brand-title">MapaFiscal 2027</div>
        <div class="brand-sub">Suite Web para Despachos Contables</div>
      </div>

      <nav class="nav-list" id="nav-list">
        <button class="nav-btn active" data-view="cartera">
          <span>1. Cartera &amp; Riesgos</span>
          <span class="pill pill-red" id="badge-alertas">0</span>
        </button>
        <button class="nav-btn" data-view="resico">
          <span>2. Simulador RESICO 7%</span>
        </button>
        <button class="nav-btn" data-view="corporativo">
          <span>3. Empresas &gt;$50M y Estímulo</span>
        </button>
        <button class="nav-btn" data-view="anual">
          <span>4. Anual PF &amp; Rentas</span>
        </button>
        <button class="nav-btn" data-view="calendario">
          <span>5. Calendario Fiscal 2027</span>
        </button>
        <button class="nav-btn" data-view="baselegal">
          <span>6. Comparativo, FAQs &amp; Glosario</span>
        </button>
      </nav>

      <div class="sidebar-footer">
        <strong>Stack Producción:</strong><br />
        Laravel + MySQL 8.0 · DOF 2026-11-13.<br />
        Vigente desde 2027-01-01.<br />
        <span style="opacity:0.8">Material de apoyo técnico; no sustituye criterio profesional.</span>
      </div>
    </aside>

    <div class="main-area">
      <header class="topbar">
        <div class="topbar-meta">
          <span class="pill pill-navy">Despacho: Demo Contadores Asociados</span>
          <span class="pill pill-amber" id="uma-badge">UMA base: $117.31 diaria ($42,794.64 anual)</span>
          <span class="pill pill-purple" id="api-status-badge">API Laravel + MySQL</span>
        </div>
        <div class="topbar-meta">
          <label for="uma-override" style="font-size:0.78rem;font-weight:600;color:var(--ink-muted)">UMA diaria ($):</label>
          <input id="uma-override" type="number" step="0.01" value="117.31" style="width:92px;padding:5px 8px;border:1px solid var(--border);border-radius:6px;font-size:0.84rem;" />
          <button class="btn btn-outline btn-sm" id="btn-reset-uma" title="Restaurar UMA 2026">Restaurar</button>
        </div>
      </header>

      <main class="content">
        <section id="view-cartera" class="view-section active">
          <div class="page-header">
            <div>
              <h1>Cartera de Clientes y Semáforo 2027</h1>
              <p>Control preventivo por RFC: Buzón Tributario, permanencia RESICO, opción IVA 7 % y adeudos elegibles.</p>
            </div>
            <div class="btn-group" style="margin:0">
              <select id="filtro-regimen" style="padding:8px 10px;border:1px solid var(--border);border-radius:8px;font-size:0.86rem;background:#fff;">
                <option value="TODOS">Todos los regímenes</option>
                <option value="RESICO_PF">RESICO Persona Física</option>
                <option value="PM_MAS_50M">Persona Moral &gt;$50M</option>
                <option value="ARRENDAMIENTO">Arrendamiento</option>
                <option value="ASALARIADO">Asalariado</option>
              </select>
              <button class="btn btn-primary" id="btn-toggle-nuevo-cliente">+ Agregar Cliente</button>
            </div>
          </div>

          <div id="form-nuevo-cliente" class="card" style="display:none;">
            <h3 class="card-title">Alta rápida de cliente en el despacho</h3>
            <div class="form-grid">
              <div class="field"><label>RFC</label><input id="nc-rfc" placeholder="XAXX010101000" /></div>
              <div class="field"><label>Nombre / Razón Social</label><input id="nc-nombre" placeholder="Ej. Consultoría Norte S.C." /></div>
              <div class="field">
                <label>Régimen</label>
                <select id="nc-regimen">
                  <option value="RESICO_PF">RESICO Persona Física</option>
                  <option value="PM_MAS_50M">Persona Moral &gt;$50M</option>
                  <option value="ARRENDAMIENTO">Arrendamiento</option>
                  <option value="ASALARIADO">Asalariado</option>
                </select>
              </div>
              <div class="field"><label>Ingresos 2026 ($)</label><input id="nc-ing2026" type="number" value="600000" /></div>
              <div class="field"><label>Cobrado mes ($ sin IVA)</label><input id="nc-mes" type="number" value="50000" /></div>
              <div class="field"><label>Compras con IVA mes ($)</label><input id="nc-compras" type="number" value="10000" /></div>
            </div>
            <div class="btn-group" style="margin:0">
              <button class="btn btn-primary btn-sm" id="btn-guardar-cliente">Guardar en cartera</button>
              <button class="btn btn-outline btn-sm" id="btn-cancelar-cliente">Cancelar</button>
            </div>
          </div>

          <div class="kpi-grid" id="kpi-cartera"></div>

          <div class="grid-2" style="grid-template-columns: 1.35fr 1fr; align-items:start;">
            <div class="card">
              <h3 class="card-title">Clientes del Despacho</h3>
              <p class="card-desc">Haz clic en un cliente para abrir su Checklist del Contador (Bono 5) y generar mensajes.</p>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Cliente / RFC</th>
                      <th>Régimen</th>
                      <th>Ingresos 2026</th>
                      <th>Buzón / 32-D</th>
                      <th>Alertas 2027</th>
                    </tr>
                  </thead>
                  <tbody id="tabla-clientes"></tbody>
                </table>
              </div>
            </div>

            <div class="card" id="panel-expediente">
              <h3 class="card-title" id="exp-nombre">Selecciona un cliente</h3>
              <p class="card-desc" id="exp-sub">Checklist cliente por cliente (cierre 2026 / arranque 2027).</p>
              <div id="exp-detalle"></div>
            </div>
          </div>
        </section>

        <section id="view-resico" class="view-section">
          <div class="page-header">
            <div>
              <h1>Simulador RESICO: ¿IVA 7 % o 16 %?</h1>
              <p>Regla LIF 2027 art. 25 fr. XVIII y tabla mensual RESICO 2027 (tope $5,000,000, art. 113-E LISR).</p>
            </div>
          </div>

          <div class="card">
            <div class="btn-group">
              <button class="btn btn-outline btn-sm preset-resico" data-cobro="40000" data-compras="4000">Perfil A: Diseñadora ($40k / $4k)</button>
              <button class="btn btn-outline btn-sm preset-resico" data-cobro="80000" data-compras="40000">Perfil B: Taller ($80k / $40k)</button>
              <button class="btn btn-outline btn-sm preset-resico" data-cobro="150000" data-compras="120000">Perfil C: Tienda ($150k / $120k)</button>
            </div>

            <div class="form-grid">
              <div class="field">
                <label>Cargar cliente RESICO de cartera</label>
                <select id="resico-cliente-select"></select>
              </div>
              <div class="field">
                <label>Ingresos cobrados en el mes (sin IVA)</label>
                <input id="resico-cobrado" type="number" value="40000" min="0" step="100" />
              </div>
              <div class="field">
                <label>Compras con factura e IVA 16 % (sin IVA)</label>
                <input id="resico-compras" type="number" value="4000" min="0" step="100" />
              </div>
            </div>

            <div id="resico-resultado"></div>
          </div>
        </section>

        <section id="view-corporativo" class="view-section">
          <div class="page-header">
            <div>
              <h1>Empresas &gt;$50 Millones y Estímulo de Regularización 100 %</h1>
              <p>Cálculo de pagos provisionales (arts. 78-A a 78-F LISR), intereses netos (art. 28 fr. XXXII) y estímulo LIF transitorio 21.</p>
            </div>
          </div>

          <div class="grid-2">
            <div class="card">
              <h3 class="card-title">Pagos Provisionales: Empresas &gt; $50M</h3>
              <p class="card-desc">Ajuste al coeficiente de utilidad, tope del 50 % a pérdidas en provisionales e intereses al 20 %.</p>
              <div class="form-grid">
                <div class="field"><label>Ingresos nominales anuales ($)</label><input id="corp-ingresos" type="number" value="68500000" /></div>
                <div class="field"><label>Coeficiente de utilidad base</label><input id="corp-coef" type="number" step="0.0001" value="0.1200" /></div>
                <div class="field"><label>% Deducciones sobre ingresos</label><input id="corp-ded-pct" type="number" step="0.01" value="97.20" /></div>
                <div class="field"><label>Utilidad fiscal provisional ($)</label><input id="corp-util-prov" type="number" value="1200000" /></div>
                <div class="field"><label>Pérdidas por amortizar ($)</label><input id="corp-perdidas" type="number" value="900000" /></div>
                <div class="field"><label>Utilidad fiscal ajustada (art. 28 XXXII)</label><input id="corp-ufa" type="number" value="2500000" /></div>
                <div class="field"><label>Intereses netos del ejercicio ($)</label><input id="corp-intereses" type="number" value="700000" /></div>
              </div>
              <div id="corp-resultado"></div>
            </div>

            <div class="card">
              <h3 class="card-title">Estímulo del 100 % en Multas y Recargos</h3>
              <p class="card-desc">Para adeudos de 2025 o anteriores pagados en una exhibición (LIF 2027 transitorio 21).</p>
              <div class="form-grid">
                <div class="field"><label>Impuesto omitido (2025 o antes)</label><input id="est-impuesto" type="number" value="20000" /></div>
                <div class="field"><label>Recargos acumulados ($)</label><input id="est-recargos" type="number" value="6000" /></div>
                <div class="field"><label>Multas ($)</label><input id="est-multas" type="number" value="5000" /></div>
                <div class="field"><label>Gastos de ejecución ($)</label><input id="est-gastos" type="number" value="0" /></div>
              </div>
              <div class="btn-group">
                <label style="font-size:0.84rem;display:flex;align-items:center;gap:6px;">
                  <input type="checkbox" id="est-solo-formales" /> Solo multas formales (90 %)
                </label>
                <label style="font-size:0.84rem;display:flex;align-items:center;gap:6px;">
                  <input type="checkbox" id="est-excluido" /> En lista 49 Bis / 69-B / penal
                </label>
              </div>
              <div id="est-resultado"></div>
            </div>
          </div>
        </section>

        <section id="view-anual" class="view-section">
          <div class="page-header">
            <div>
              <h1>Declaración Anual PF (Art. 152) y Comparador de Rentas</h1>
              <p>Cálculo con tarifa Anexo 8 RMF, tope global 5 UMA vs 15 %, y comparativa de Arrendamiento (tema 26d).</p>
            </div>
          </div>

          <div class="grid-2">
            <div class="card">
              <h3 class="card-title">Simulador Anual Persona Física</h3>
              <p class="card-desc">Incluye caso ilustrativo de Paola (tema 16 del Mapa Fiscal 2027).</p>
              <div class="btn-group">
                <button class="btn btn-outline btn-sm" id="btn-preset-paola">Cargar caso Paola ($360k / $60k médicos)</button>
              </div>
              <div class="form-grid">
                <div class="field"><label>Ingresos gravados del año ($)</label><input id="anual-gravados" type="number" value="360000" /></div>
                <div class="field"><label>Ingresos exentos (para tope 15 %)</label><input id="anual-exentos" type="number" value="0" /></div>
                <div class="field"><label>Deducciones personales (art. 151)</label><input id="anual-ded" type="number" value="60000" /></div>
                <div class="field"><label>Colegiaturas (fuera de tope global)</label><input id="anual-coleg" type="number" value="0" /></div>
                <div class="field"><label>Aportaciones retiro (fuera de tope)</label><input id="anual-retiro" type="number" value="0" /></div>
                <div class="field"><label>ISR retenido en el año ($)</label><input id="anual-retenido" type="number" step="0.01" value="54235.91" /></div>
              </div>
              <div id="anual-resultado"></div>
            </div>

            <div class="card">
              <h3 class="card-title">Arrendamiento: ¿Ciega, Gastos Reales o RESICO?</h3>
              <p class="card-desc">Comparativa anual para inmuebles (tema 26d: caso Carmen $12,000/mes).</p>
              <div class="form-grid">
                <div class="field"><label>Renta mensual cobrada ($)</label><input id="arr-renta" type="number" value="12000" /></div>
                <div class="field"><label>Predial anual ($)</label><input id="arr-predial" type="number" value="3000" /></div>
                <div class="field"><label>Gastos reales con CFDI al año ($)</label><input id="arr-gastos" type="number" value="18000" /></div>
              </div>
              <div id="arr-resultado"></div>
            </div>
          </div>
        </section>

        <section id="view-calendario" class="view-section">
          <div class="page-header">
            <div>
              <h1>Calendario Fiscal 2027 del Despacho</h1>
              <p>Vencimientos mensuales del día 17 con recorrido automático al siguiente día hábil (art. 12 CFF) y marcas de certeza normativa.</p>
            </div>
            <select id="filtro-cal" style="padding:8px 10px;border:1px solid var(--border);border-radius:8px;font-size:0.86rem;background:#fff;">
              <option value="TODOS">Todas las fechas</option>
              <option value="URGENTE">Urgentes cierre 2026</option>
              <option value="REFORMA">Reforma 2027</option>
              <option value="MENSUAL">Pagos mensuales (día 17)</option>
              <option value="ANUAL">Declaraciones anuales</option>
              <option value="ESTIMULO">Estímulo 100 % y repatriación</option>
            </select>
          </div>
          <div class="card">
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Fecha</th>
                    <th>Obligación / Hito</th>
                    <th>Categoría</th>
                    <th>Certeza</th>
                    <th>Fuente</th>
                  </tr>
                </thead>
                <tbody id="tabla-calendario"></tbody>
              </table>
            </div>
          </div>
        </section>

        <section id="view-baselegal" class="view-section">
          <div class="page-header">
            <div>
              <h1>Cuadro Comparativo 2026 → 2027, FAQs y Glosario SAT</h1>
              <p>Material de consulta rápida para explicar cambios a clientes con su fundamento legal exacto.</p>
            </div>
          </div>

          <div class="card">
            <h3 class="card-title">Cuadro Resumen: 2026 vs 2027 (Bono 2 &amp; Tema 13)</h3>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Tema</th>
                    <th>2026</th>
                    <th>2027 (Ley vigente)</th>
                    <th>A quién afecta</th>
                    <th>Fuente</th>
                  </tr>
                </thead>
                <tbody id="tabla-comparativo"></tbody>
              </table>
            </div>
          </div>

          <div class="grid-2">
            <div class="card">
              <h3 class="card-title">Respuestas Rápidas a Clientes (Bono 6)</h3>
              <div class="field" style="margin-bottom:12px;">
                <input id="buscar-faq" placeholder="Buscar duda (ej. RESICO, 7%, buzón, 2 patrones, 69-B)..." />
              </div>
              <div id="lista-faqs"></div>
            </div>

            <div class="card">
              <h3 class="card-title">Glosario Visual SAT (Bono 1)</h3>
              <div id="lista-glosario"></div>
            </div>
          </div>
        </section>
      </main>
    </div>
  </div>

  <script type="module" src="{{ asset('assets/app.js') }}"></script>
</body>
</html>
