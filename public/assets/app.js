import {
  PARAMS_FISCALES,
  CLIENTES_DEMO,
  CHECKLIST_PLANTILLA,
  CALENDARIO_2027,
  COMPARATIVO_2026_2027,
  FAQS_CLIENTES,
  GLOSARIO_SAT,
} from "./data.js";
import {
  formatMXN,
  calcularResicoIva7vs16,
  calcularCorporativo50M,
  calcularEstimulo100,
  calcularAnualPF,
  calcularArrendamientoComparativo,
} from "./calculators.js";

const STORAGE_KEY = "mapafiscal_2027_despacho_v1";

function loadState() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (raw) return JSON.parse(raw);
  } catch (_) {}
  return {
    clientes: CLIENTES_DEMO,
    checklists: {
      "cli-1": { buzon_activo: true, efirma_vigente: true, opinion_32d: true, resico_omisiones: true },
      "cli-2": { buzon_activo: false, resico_omisiones: false, estimulo_2025: false },
      "cli-3": { buzon_activo: true, efirma_vigente: true, opinion_32d: true, resico_omisiones: true, resico_iva7: true },
    },
    selectedClienteId: "cli-2",
    umaDiaria: PARAMS_FISCALES[2027].umaDiaria,
  };
}

const state = loadState();
let apiConnected = false;

async function apiFetch(path, options = {}) {
  const res = await fetch(`/api/v1${path}`, {
    headers: { "Content-Type": "application/json", Accept: "application/json" },
    ...options,
  });
  if (!res.ok) throw new Error(`HTTP ${res.status}`);
  return res.json();
}

function mapApiCliente(c) {
  const regLabels = {
    RESICO_PF: "RESICO Persona Física",
    RESICO_PM: "RESICO Persona Moral",
    PM_MAS_50M: "Persona Moral >$50M",
    ARRENDAMIENTO: "Arrendamiento",
    ASALARIADO: "Sueldos y Salarios",
    ACTIVIDAD_EMPRESARIAL: "Actividad Empresarial",
    PLATAFORMAS: "Plataformas Tecnológicas",
    PM_GENERAL: "Persona Moral General",
  };
  return {
    id: c.id,
    rfc: c.rfc,
    nombre: c.razon_social,
    regimen: c.regimen_fiscal,
    regimenLabel: regLabels[c.regimen_fiscal] || c.regimen_fiscal,
    ingresos2026: Number(c.ingresos_ejercicio_anterior || 0),
    ingresosMesActual: Number(c.ingresos_mes_actual || 0),
    comprasMesActual: Number(c.compras_mes_actual || 0),
    buzonHabilitado: Boolean(c.buzon_habilitado),
    mediosConfirmados: Boolean(c.buzon_medios_confirmados),
    efirmaVence: c.efirma_vence_el || "2027-12-31",
    opinion32D: c.opinion_32d_estado || "PENDIENTE",
    omisionesResico2026: Number(c.omisiones_resico_2026 || 0),
    adeudos2025: Number(c.adeudos_2025_o_antes || 0),
    primerCobro2027: c.fecha_primer_cobro_2027 || null,
    aviso7Pct: Boolean(c.aviso_iva_7_presentado),
    notas: c.notas || "",
    checklistItems: c.checklist_items || [],
  };
}

async function syncFromBackend() {
  const badge = document.getElementById("api-status-badge");
  try {
    const [cliRes, paramRes] = await Promise.all([
      apiFetch("/clientes"),
      apiFetch("/parametros/2027"),
    ]);
    if (Array.isArray(cliRes.data) && cliRes.data.length > 0) {
      state.clientes = cliRes.data.map(mapApiCliente);
      state.clientes.forEach((c) => {
        const map = {};
        (c.checklistItems || []).forEach((it) => (map[it.clave_item] = Boolean(it.completado)));
        state.checklists[c.id] = map;
      });
      if (!state.clientes.some((c) => c.id === state.selectedClienteId)) {
        state.selectedClienteId = state.clientes[0].id;
      }
    }
    if (paramRes.data?.uma_diaria) {
      state.umaDiaria = Number(paramRes.data.uma_diaria);
      umaInput.value = state.umaDiaria;
    }
    apiConnected = true;
    if (badge) {
      badge.textContent = "API Laravel + MySQL conectada";
      badge.className = "pill pill-green";
    }
    saveState();
    refreshUmaBadge();
    renderCartera();
    renderExpediente();
    renderAnual();
  } catch (_) {
    if (badge) {
      badge.textContent = "Modo local (inicia MySQL + migrate --seed)";
      badge.className = "pill pill-amber";
    }
  }
}

function saveState() {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
}

function getUmaAnual() {
  return +(state.umaDiaria * 30.4 * 12).toFixed(2);
}

function getAlertasCliente(c) {
  const alertas = [];
  if (c.regimen !== "ASALARIADO" || c.ingresos2026 >= 400000) {
    if (!c.buzonHabilitado || !c.mediosConfirmados) {
      alertas.push({ tipo: "red", texto: "Buzón pendiente (multa $3,850–$11,540)" });
    }
  }
  if (c.regimen === "RESICO_PF") {
    if (c.omisionesResico2026 >= 2) {
      alertas.push({ tipo: "red", texto: `${c.omisionesResico2026} omisiones RESICO (riesgo salida)` });
    }
    if (c.ingresos2026 > 4000000) {
      alertas.push({ tipo: "amber", texto: "Cerca del tope $5M RESICO" });
    }
    const sim = calcularResicoIva7vs16({ cobradoSinIva: c.ingresosMesActual, comprasSinIva: c.comprasMesActual });
    if (sim.conviene === "7%" && !c.aviso7Pct) {
      alertas.push({ tipo: "purple", texto: "Evaluar IVA 7% en enero (30 días)" });
    }
  }
  if (c.adeudos2025 > 0) {
    alertas.push({ tipo: "green", texto: "Elegible Estímulo 100% (≤2025)" });
  }
  if (c.regimen === "PM_MAS_50M") {
    alertas.push({ tipo: "amber", texto: "Ajuste coeficiente & pérdidas 50%" });
  }
  return alertas;
}

// Navigation
document.querySelectorAll(".nav-btn").forEach((btn) => {
  btn.addEventListener("click", () => {
    document.querySelectorAll(".nav-btn").forEach((b) => b.classList.remove("active"));
    document.querySelectorAll(".view-section").forEach((v) => v.classList.remove("active"));
    btn.classList.add("active");
    document.getElementById(`view-${btn.dataset.view}`).classList.add("active");
  });
});

// UMA override
const umaInput = document.getElementById("uma-override");
umaInput.value = state.umaDiaria;
function refreshUmaBadge() {
  const anual = getUmaAnual();
  document.getElementById("uma-badge").textContent = `UMA base: ${formatMXN(state.umaDiaria)} diaria (${formatMXN(anual)} anual)`;
}
umaInput.addEventListener("input", () => {
  const val = parseFloat(umaInput.value);
  if (val > 0) {
    state.umaDiaria = val;
    saveState();
    refreshUmaBadge();
    renderAnual();
    if (apiConnected) {
      apiFetch("/parametros/2027/uma", {
        method: "PATCH",
        body: JSON.stringify({ uma_diaria: val }),
      }).catch(() => {});
    }
  }
});
document.getElementById("btn-reset-uma").addEventListener("click", () => {
  state.umaDiaria = 117.31;
  umaInput.value = 117.31;
  saveState();
  refreshUmaBadge();
  renderAnual();
});

// View 1: Cartera & Checklist
function renderCartera() {
  const filtro = document.getElementById("filtro-regimen").value;
  const lista = state.clientes.filter((c) => filtro === "TODOS" || c.regimen === filtro);

  let criticas = 0;
  let riesgoBuzon = 0;
  let riesgoResico = 0;
  let candidatos7 = 0;

  state.clientes.forEach((c) => {
    const al = getAlertasCliente(c);
    criticas += al.filter((a) => a.tipo === "red").length;
    if ((c.regimen !== "ASALARIADO" || c.ingresos2026 >= 400000) && (!c.buzonHabilitado || !c.mediosConfirmados)) {
      riesgoBuzon++;
    }
    if (c.regimen === "RESICO_PF" && c.omisionesResico2026 >= 2) riesgoResico++;
    if (c.regimen === "RESICO_PF") {
      const s = calcularResicoIva7vs16({ cobradoSinIva: c.ingresosMesActual, comprasSinIva: c.comprasMesActual });
      if (s.conviene === "7%") candidatos7++;
    }
  });

  document.getElementById("badge-alertas").textContent = criticas;

  document.getElementById("kpi-cartera").innerHTML = `
    <div class="kpi-card">
      <div class="kpi-label">Clientes en Cartera</div>
      <div class="kpi-value">${state.clientes.length}</div>
      <div class="kpi-sub">Multi-régimen · Reforma 2027</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Riesgo Multa Buzón</div>
      <div class="kpi-value" style="color:${riesgoBuzon ? "var(--red)" : "var(--green)"}">${riesgoBuzon}</div>
      <div class="kpi-sub">Multa $3,850–$11,540 desde 2027-01-01</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Alerta Salida RESICO</div>
      <div class="kpi-value" style="color:${riesgoResico ? "var(--red)" : "var(--green)"}">${riesgoResico}</div>
      <div class="kpi-sub">Con 2+ omisiones (límite: 3 en el año)</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Candidatos IVA 7 %</div>
      <div class="kpi-value" style="color:var(--purple)">${candidatos7}</div>
      <div class="kpi-sub">Compras con IVA &lt; 56.25 % de cobros</div>
    </div>
  `;

  const tbody = document.getElementById("tabla-clientes");
  tbody.innerHTML = lista
    .map((c) => {
      const al = getAlertasCliente(c);
      const selected = c.id === state.selectedClienteId ? "selected-row" : "";
      const buzonPill = c.buzonHabilitado && c.mediosConfirmados
        ? `<span class="pill pill-green">Buzón OK</span>`
        : `<span class="pill pill-red">Buzón Pendiente</span>`;
      const opPill = c.opinion32D === "POSITIVA"
        ? `<span class="pill pill-green">32-D +</span>`
        : `<span class="pill pill-amber">32-D ${c.opinion32D}</span>`;
      return `
        <tr class="clickable-row ${selected}" data-id="${c.id}">
          <td><strong>${c.nombre}</strong><br /><span class="source-tag">${c.rfc}</span></td>
          <td>${c.regimenLabel}</td>
          <td>${formatMXN(c.ingresos2026)}</td>
          <td>${buzonPill}<br /><div style="margin-top:4px">${opPill}</div></td>
          <td>${al.length ? al.map((a) => `<span class="pill pill-${a.tipo}" style="margin:2px 2px 2px 0">${a.texto}</span>`).join("") : `<span class="pill pill-green">Sin alertas críticas</span>`}</td>
        </tr>
      `;
    })
    .join("");

  tbody.querySelectorAll("tr").forEach((tr) => {
    tr.addEventListener("click", () => {
      state.selectedClienteId = tr.dataset.id;
      saveState();
      renderCartera();
      renderExpediente();
    });
  });

  renderResicoClientSelector();
}

function buildMensajeCliente(c) {
  if (c.adeudos2025 > 0 || !c.buzonHabilitado) {
    return `Hola ${c.nombre.split(" ")[0]}, te comparto dos puntos urgentes de cierre fiscal: 1) Es necesario confirmar tu Buzón Tributario antes del 31 de diciembre para evitar la multa de $3,850 a $11,540 vigente desde el 1 de enero de 2027. 2) Con la Reforma 2027 podemos solicitar el estímulo del 100 % en multas y recargos de adeudos 2025 o anteriores. ¿Lo revisamos esta semana?`;
  }
  if (c.regimen === "RESICO_PF") {
    const sim = calcularResicoIva7vs16({ cobradoSinIva: c.ingresosMesActual, comprasSinIva: c.comprasMesActual });
    return `Hola ${c.nombre.split(" ")[0]}, con la Reforma 2027 el tope de RESICO sube a $5,000,000. Revisando tus cifras (${formatMXN(c.ingresosMesActual)}/mes y compras ${formatMXN(c.comprasMesActual)}/mes), ${sim.conviene === "7%" ? `te conviene el nuevo IVA opcional del 7 % (ahorro estimado de ${formatMXN(Math.abs(sim.diferenciaAnual))}/año)` : "te conviene mantener el esquema de IVA 16 % con acreditamiento"}. Recuerda que si optamos por el 7 %, el aviso se presenta dentro de los 30 días posteriores a tu primer cobro de enero.`;
  }
  if (c.regimen === "PM_MAS_50M") {
    return `Estimado equipo de ${c.nombre}, desde el 1 de enero de 2027 entran en vigor los ajustes al coeficiente de utilidad (arts. 78-A a 78-F LISR), el tope del 50 % a pérdidas en provisionales y el límite del 20 % en intereses netos. Agendemos sesión para recalcular el primer pago provisional de 2027.`;
  }
  return `Hola ${c.nombre.split(" ")[0]}, revisamos tu expediente fiscal para 2027: recuerda mantener tus facturas de gastos y deducciones pagadas por medio electrónico y con los datos exactos de tu Constancia de Situación Fiscal para evitar rechazos en la declaración anual.`;
}

function renderExpediente() {
  const c = state.clientes.find((x) => x.id === state.selectedClienteId) || state.clientes[0];
  if (!c) return;
  document.getElementById("exp-nombre").textContent = `${c.nombre}`;
  document.getElementById("exp-sub").textContent = `${c.rfc} · ${c.regimenLabel} · e.firma vence: ${c.efirmaVence}`;

  const checkedMap = state.checklists[c.id] || {};
  const doneCount = CHECKLIST_PLANTILLA.filter((it) => checkedMap[it.id]).length;
  const pct = Math.round((doneCount / CHECKLIST_PLANTILLA.length) * 100);
  const msg = buildMensajeCliente(c);

  document.getElementById("exp-detalle").innerHTML = `
    <div style="font-size:0.84rem;color:var(--ink-muted);margin-bottom:8px;">${c.notas}</div>
    <div style="display:flex;justify-content:space-between;font-size:0.8rem;font-weight:700;">
      <span>Checklist del Contador (Bono 5)</span>
      <span>${doneCount}/${CHECKLIST_PLANTILLA.length} (${pct}%)</span>
    </div>
    <div class="progress-bar"><div class="progress-fill" style="width:${pct}%"></div></div>
    <div style="margin-top:10px;">
      ${CHECKLIST_PLANTILLA.map((it) => `
        <label class="checklist-item">
          <input type="checkbox" data-check="${it.id}" ${checkedMap[it.id] ? "checked" : ""} />
          <div>
            <div style="font-size:0.84rem;font-weight:600;">${it.titulo}</div>
            <div class="source-tag">${it.cat} · ${it.fuente}</div>
          </div>
        </label>
      `).join("")}
    </div>
    <div class="result-box">
      <div style="font-size:0.8rem;font-weight:700;margin-bottom:6px;">Mensaje listo para cliente (WhatsApp / Correo):</div>
      <textarea id="msg-cliente-txt" rows="4" style="width:100%;padding:8px;border:1px solid var(--border);border-radius:6px;font-size:0.82rem;">${msg}</textarea>
      <div class="btn-group" style="margin-top:8px;margin-bottom:0;">
        <button class="btn btn-primary btn-sm" id="btn-copiar-msg">Copiar mensaje</button>
        ${c.regimen === "RESICO_PF" ? `<button class="btn btn-outline btn-sm" id="btn-ir-resico">Simular IVA 7% con este cliente</button>` : ""}
      </div>
    </div>
  `;

  document.querySelectorAll("[data-check]").forEach((cb) => {
    cb.addEventListener("change", () => {
      if (!state.checklists[c.id]) state.checklists[c.id] = {};
      state.checklists[c.id][cb.dataset.check] = cb.checked;
      saveState();
      renderExpediente();
      if (apiConnected) {
        apiFetch(`/clientes/${c.id}/checklist/${cb.dataset.check}`, {
          method: "PATCH",
          body: JSON.stringify({ completado: cb.checked }),
        }).catch(() => {});
      }
    });
  });

  document.getElementById("btn-copiar-msg")?.addEventListener("click", () => {
    const txt = document.getElementById("msg-cliente-txt");
    txt.select();
    navigator.clipboard?.writeText(txt.value);
    const btn = document.getElementById("btn-copiar-msg");
    btn.textContent = "Copiado ✓";
    setTimeout(() => (btn.textContent = "Copiar mensaje"), 1500);
  });

  document.getElementById("btn-ir-resico")?.addEventListener("click", () => {
    document.getElementById("resico-cobrado").value = c.ingresosMesActual;
    document.getElementById("resico-compras").value = c.comprasMesActual;
    document.getElementById("resico-cliente-select").value = c.id;
    renderResico();
    document.querySelector('[data-view="resico"]').click();
  });
}

// Nuevo cliente toggle
document.getElementById("filtro-regimen").addEventListener("change", renderCartera);
document.getElementById("btn-toggle-nuevo-cliente").addEventListener("click", () => {
  const el = document.getElementById("form-nuevo-cliente");
  el.style.display = el.style.display === "none" ? "block" : "none";
});
document.getElementById("btn-cancelar-cliente").addEventListener("click", () => {
  document.getElementById("form-nuevo-cliente").style.display = "none";
});
document.getElementById("btn-guardar-cliente").addEventListener("click", async () => {
  const rfc = document.getElementById("nc-rfc").value.trim().toUpperCase() || "XAXX010101000";
  const nombre = document.getElementById("nc-nombre").value.trim() || "Nuevo Cliente";
  const reg = document.getElementById("nc-regimen").value;
  const ing2026 = parseFloat(document.getElementById("nc-ing2026").value) || 0;
  const mes = parseFloat(document.getElementById("nc-mes").value) || 0;
  const compras = parseFloat(document.getElementById("nc-compras").value) || 0;
  const regLabels = {
    RESICO_PF: "RESICO Persona Física",
    PM_MAS_50M: "Persona Moral >$50M",
    ARRENDAMIENTO: "Arrendamiento",
    ASALARIADO: "Sueldos y Salarios",
  };

  let nuevo = {
    id: `cli-${Date.now()}`,
    rfc,
    nombre,
    regimen: reg,
    regimenLabel: regLabels[reg],
    ingresos2026: ing2026,
    ingresosMesActual: mes,
    comprasMesActual: compras,
    buzonHabilitado: false,
    mediosConfirmados: false,
    efirmaVence: "2027-12-31",
    opinion32D: "PENDIENTE",
    omisionesResico2026: 0,
    adeudos2025: 0,
    aviso7Pct: false,
    notas: "Cliente dado de alta en sesión del despacho. Pendiente validar buzón y 32-D.",
  };

  if (apiConnected) {
    try {
      const res = await apiFetch("/clientes", {
        method: "POST",
        body: JSON.stringify({
          rfc,
          razon_social: nombre,
          regimen_fiscal: reg,
          ingresos_ejercicio_anterior: ing2026,
          ingresos_mes_actual: mes,
          compras_mes_actual: compras,
        }),
      });
      if (res.data) nuevo = mapApiCliente(res.data);
    } catch (_) {}
  }

  state.clientes.unshift(nuevo);
  state.selectedClienteId = nuevo.id;
  saveState();
  document.getElementById("form-nuevo-cliente").style.display = "none";
  renderCartera();
  renderExpediente();
});

// View 2: Simulador RESICO 7% vs 16%
function renderResicoClientSelector() {
  const sel = document.getElementById("resico-cliente-select");
  const resicoClients = state.clientes.filter((c) => c.regimen === "RESICO_PF");
  sel.innerHTML = `<option value="">-- Captura manual --</option>` +
    resicoClients.map((c) => `<option value="${c.id}">${c.nombre} (${formatMXN(c.ingresosMesActual)})</option>`).join("");
}

function renderResico() {
  const cobradoSinIva = parseFloat(document.getElementById("resico-cobrado").value) || 0;
  const comprasSinIva = parseFloat(document.getElementById("resico-compras").value) || 0;
  const r = calcularResicoIva7vs16({ cobradoSinIva, comprasSinIva });
  const pctCompras = (r.ratioCompras * 100).toFixed(2);
  const ahorroAbs = Math.abs(r.diferenciaMensual);
  const ahorroAnual = Math.abs(r.diferenciaAnual);

  document.getElementById("resico-resultado").innerHTML = `
    <div class="kpi-grid" style="margin-top:12px;">
      <div class="kpi-card">
        <div class="kpi-label">Esquema Tradicional (16 %)</div>
        <div class="kpi-value">${formatMXN(r.total16)}</div>
        <div class="kpi-sub">IVA neto ${formatMXN(r.iva16Pagar)} + ISR ${formatMXN(r.isrResico)} (${(r.tasaIsr * 100).toFixed(2)} %)</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Nueva Opción 2027 (7 %)</div>
        <div class="kpi-value">${formatMXN(r.total7)}</div>
        <div class="kpi-sub">IVA 7 % ${formatMXN(r.iva7Pagar)} + ISR ${formatMXN(r.isrResico)}</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Recomendación Despacho</div>
        <div class="kpi-value" style="color:${r.conviene === "7%" ? "var(--green)" : "var(--navy)"}">Conviene ${r.conviene}</div>
        <div class="kpi-sub">Ahorro: ${formatMXN(ahorroAbs)}/mes (${formatMXN(ahorroAnual)}/año)</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Proporción Compras / Cobros</div>
        <div class="kpi-value">${pctCompras} %</div>
        <div class="kpi-sub">Punto de equilibrio: 56.25 % (9 ÷ 16)</div>
      </div>
    </div>
    <div class="alert-ojo">
      <strong>Ojo para el despacho:</strong> El cliente sigue cobrando el 16 % de IVA a sus clientes (la diferencia no es ingreso para ISR). Si elige el 7 %, el aviso debe presentarse <strong>dentro de los 30 días siguientes a su primer cobro de 2027</strong> y aplica por meses completos todo el año (no recupera IVA de inversiones fuertes posteriores). <em>Fuente: LIF 2027 art. 25 fr. XVIII; LISR art. 113-E.</em>
    </div>
  `;
}

document.getElementById("resico-cliente-select").addEventListener("change", (e) => {
  const c = state.clientes.find((x) => x.id === e.target.value);
  if (c) {
    document.getElementById("resico-cobrado").value = c.ingresosMesActual;
    document.getElementById("resico-compras").value = c.comprasMesActual;
    renderResico();
  }
});
document.getElementById("resico-cobrado").addEventListener("input", renderResico);
document.getElementById("resico-compras").addEventListener("input", renderResico);
document.querySelectorAll(".preset-resico").forEach((b) => {
  b.addEventListener("click", () => {
    document.getElementById("resico-cobrado").value = b.dataset.cobro;
    document.getElementById("resico-compras").value = b.dataset.compras;
    renderResico();
  });
});

// View 3: Corporativo >$50M y Estímulo 100%
function renderCorporativo() {
  const res = calcularCorporativo50M({
    ingresosAnuales: parseFloat(document.getElementById("corp-ingresos").value) || 0,
    coeficienteBase: parseFloat(document.getElementById("corp-coef").value) || 0,
    porcentajeDeducciones: parseFloat(document.getElementById("corp-ded-pct").value) || 0,
    utilidadProvisional: parseFloat(document.getElementById("corp-util-prov").value) || 0,
    perdidasPendientes: parseFloat(document.getElementById("corp-perdidas").value) || 0,
    utilidadFiscalAjustada: parseFloat(document.getElementById("corp-ufa").value) || 0,
    interesesNetos: parseFloat(document.getElementById("corp-intereses").value) || 0,
  });

  document.getElementById("corp-resultado").innerHTML = `
    <div class="result-box">
      <div><strong>¿Aplica regla &gt; $50M?</strong> ${res.aplicaRegla50M ? `<span class="pill pill-amber">Sí (arts. 78-A a 78-F LISR)</span>` : `<span class="pill pill-green">No supera $50M</span>`}</div>
      <ul style="margin:10px 0 0;padding-left:18px;font-size:0.86rem;">
        <li><strong>Factor aplicado al coeficiente:</strong> ×${res.factorCoeficiente} → Coeficiente 2027: <strong>${res.coeficiente2027}</strong></li>
        <li><strong>Pérdidas amortizables en provisional:</strong> Máximo ${formatMXN(res.topePerdidas2027)} (50 %) → Se aplican <strong>${formatMXN(res.perdidaAmortizable2027)}</strong></li>
        <li><strong>Tope intereses netos deducibles (20 %):</strong> ${formatMXN(res.limiteIntereses2027)} (antes 30 % = ${formatMXN(res.limiteIntereses2026)}). Excedente no deducible: <strong>${formatMXN(res.interesesNoDeducibles2027)}</strong></li>
      </ul>
    </div>
  `;
}

function renderEstimulo() {
  const res = calcularEstimulo100({
    impuesto: parseFloat(document.getElementById("est-impuesto").value) || 0,
    recargos: parseFloat(document.getElementById("est-recargos").value) || 0,
    multas: parseFloat(document.getElementById("est-multas").value) || 0,
    gastosEjecucion: parseFloat(document.getElementById("est-gastos").value) || 0,
    soloMultasFormales: document.getElementById("est-solo-formales").checked,
    excluido: document.getElementById("est-excluido").checked,
  });

  document.getElementById("est-resultado").innerHTML = `
    <div class="result-box">
      ${res.elegible
        ? `<div>Sin estímulo: <strong>${formatMXN(res.totalSinEstimulo)}</strong> → Con estímulo: <strong>${formatMXN(res.totalConEstimulo)}</strong> (+ actualización)</div>
           <div class="result-highlight" style="margin-top:6px;">Ahorro estimado: ${formatMXN(res.ahorro)}</div>`
        : `<div class="pill pill-red">No elegible por estar en procesos penales o listas 49 Bis / 69-B / 69-B Bis</div>`
      }
      <div class="source-tag" style="margin-top:8px;">Solicitud límite: 2027-10-31 · Pago en una exhibición límite: 2027-12-31 (LIF 2027 transitorio 21).</div>
    </div>
  `;
}

["corp-ingresos", "corp-coef", "corp-ded-pct", "corp-util-prov", "corp-perdidas", "corp-ufa", "corp-intereses"].forEach((id) =>
  document.getElementById(id).addEventListener("input", renderCorporativo)
);
["est-impuesto", "est-recargos", "est-multas", "est-gastos", "est-solo-formales", "est-excluido"].forEach((id) =>
  document.getElementById(id).addEventListener("input", renderEstimulo)
);

// View 4: Anual PF y Arrendamiento
function renderAnual() {
  const res = calcularAnualPF({
    ingresosGravados: parseFloat(document.getElementById("anual-gravados").value) || 0,
    ingresosExentos: parseFloat(document.getElementById("anual-exentos").value) || 0,
    deduccionesPersonales: parseFloat(document.getElementById("anual-ded").value) || 0,
    colegiaturas: parseFloat(document.getElementById("anual-coleg").value) || 0,
    retiro: parseFloat(document.getElementById("anual-retiro").value) || 0,
    isrRetenido: parseFloat(document.getElementById("anual-retenido").value) || 0,
    umaAnual: getUmaAnual(),
  });

  const esFavor = res.tipoSaldo === "SALDO_A_FAVOR";
  document.getElementById("anual-resultado").innerHTML = `
    <div class="result-box">
      <div style="font-size:0.86rem;">
        Tope global (menor entre 5 UMA ${formatMXN(res.tope5Uma)} y 15 % ${formatMXN(res.tope15Pct)}): <strong>${formatMXN(res.topeGlobal)}</strong><br />
        Deducciones aplicadas: <strong>${formatMXN(res.deduccionesAplicables)}</strong> · Base gravable: <strong>${formatMXN(res.baseGravable)}</strong><br />
        ISR anual (art. 152, tramo ${(res.renglon.pct * 100).toFixed(2)} %): <strong>${formatMXN(res.impuesto)}</strong>
      </div>
      <div class="result-highlight" style="margin-top:8px;color:${esFavor ? "var(--green)" : "var(--red)"}">
        ${esFavor ? "Saldo a favor" : "ISR a cargo"}: ${formatMXN(Math.abs(res.diferencia))}
      </div>
    </div>
  `;
}

function renderArrendamiento() {
  const res = calcularArrendamientoComparativo({
    rentaMensual: parseFloat(document.getElementById("arr-renta").value) || 0,
    predialAnual: parseFloat(document.getElementById("arr-predial").value) || 0,
    gastosRealesAnuales: parseFloat(document.getElementById("arr-gastos").value) || 0,
  });

  document.getElementById("arr-resultado").innerHTML = `
    <div class="result-box">
      <div style="font-size:0.86rem;">
        Ingreso anual: <strong>${formatMXN(res.ingresoAnual)}</strong><br />
        • <strong>Deducción Ciega (35 % + predial):</strong> Base ${formatMXN(res.baseCiega)} → ISR anual <strong>${formatMXN(res.isrCiega)}</strong><br />
        • <strong>Gastos Reales (+ predial):</strong> Base ${formatMXN(res.baseReales)} → ISR anual <strong>${formatMXN(res.isrReales)}</strong><br />
        • <strong>RESICO (si es elegible):</strong> ISR anual <strong>${formatMXN(res.isrResicoAnual)}</strong>
      </div>
      <div class="result-highlight" style="margin-top:8px;">Opción con menor ISR: ${res.mejorOpcion}</div>
      <div class="source-tag" style="margin-top:6px;">La opción ciega vs gastos reales se elige en el primer pago provisional y vale para todos los inmuebles (art. 196 RLISR).</div>
    </div>
  `;
}

document.getElementById("btn-preset-paola").addEventListener("click", () => {
  document.getElementById("anual-gravados").value = 360000;
  document.getElementById("anual-exentos").value = 0;
  document.getElementById("anual-ded").value = 60000;
  document.getElementById("anual-coleg").value = 0;
  document.getElementById("anual-retiro").value = 0;
  document.getElementById("anual-retenido").value = 54235.91;
  renderAnual();
});

["anual-gravados", "anual-exentos", "anual-ded", "anual-coleg", "anual-retiro", "anual-retenido"].forEach((id) =>
  document.getElementById(id).addEventListener("input", renderAnual)
);
["arr-renta", "arr-predial", "arr-gastos"].forEach((id) =>
  document.getElementById(id).addEventListener("input", renderArrendamiento)
);

// View 5: Calendario 2027
function renderCalendario() {
  const cat = document.getElementById("filtro-cal").value;
  const rows = CALENDARIO_2027.filter((x) => cat === "TODOS" || x.cat === cat);
  document.getElementById("tabla-calendario").innerHTML = rows
    .map((x) => {
      const marcaColor = x.marca.includes("LEY") ? "green" : x.marca.includes("CÁLCULO") ? "navy" : "amber";
      return `
        <tr>
          <td><strong>${x.fecha}</strong></td>
          <td>${x.evento}</td>
          <td><span class="pill pill-purple">${x.cat}</span></td>
          <td><span class="pill pill-${marcaColor}">${x.marca}</span></td>
          <td class="source-tag">${x.fuente}</td>
        </tr>
      `;
    })
    .join("");
}
document.getElementById("filtro-cal").addEventListener("change", renderCalendario);

// View 6: Comparativo, FAQs & Glosario
function renderBaseLegal() {
  document.getElementById("tabla-comparativo").innerHTML = COMPARATIVO_2026_2027.map(
    (c) => `
      <tr>
        <td><strong>${c.tema}</strong></td>
        <td>${c.v2026}</td>
        <td><strong>${c.v2027}</strong></td>
        <td>${c.afecta}</td>
        <td class="source-tag">${c.fuente}</td>
      </tr>
    `
  ).join("");

  document.getElementById("lista-glosario").innerHTML = GLOSARIO_SAT.map(
    (g) => `
      <div style="padding:10px 0;border-bottom:1px solid var(--border);">
        <strong style="color:var(--navy)">${g.term}</strong>
        <div style="font-size:0.85rem;color:var(--ink-muted);margin-top:2px;">${g.def}</div>
      </div>
    `
  ).join("");
}

function renderFaqs() {
  const q = document.getElementById("buscar-faq").value.trim().toLowerCase();
  const filtered = FAQS_CLIENTES.filter(
    (f) => !q || f.q.toLowerCase().includes(q) || f.r.toLowerCase().includes(q) || f.tema.toLowerCase().includes(q)
  );
  document.getElementById("lista-faqs").innerHTML = filtered
    .map(
      (f) => `
        <div style="padding:10px 0;border-bottom:1px solid var(--border);">
          <span class="pill pill-navy" style="margin-bottom:4px;">${f.tema}</span>
          <div style="font-weight:700;font-size:0.88rem;">${f.q}</div>
          <div style="font-size:0.84rem;color:var(--ink-muted);margin-top:4px;">${f.r}</div>
          <div class="source-tag" style="margin-top:3px;">Fuente: ${f.fuente}</div>
        </div>
      `
    )
    .join("");
}
document.getElementById("buscar-faq").addEventListener("input", renderFaqs);

// Init
refreshUmaBadge();
renderCartera();
renderExpediente();
renderResico();
renderCorporativo();
renderEstimulo();
renderAnual();
renderArrendamiento();
renderCalendario();
renderBaseLegal();
renderFaqs();
syncFromBackend();
