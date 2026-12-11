import { TABLA_MENSUAL_RESICO_2027, TARIFA_ANUAL_152 } from "./data.js";

export function formatMXN(value) {
  return new Intl.NumberFormat("es-MX", {
    style: "currency",
    currency: "MXN",
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(value || 0);
}

export function calcularIsrResicoMensual(cobradoSinIva) {
  if (cobradoSinIva <= 0) return { tasa: 0, isr: 0 };
  const tramo =
    TABLA_MENSUAL_RESICO_2027.find((t) => cobradoSinIva <= t.hasta) ||
    TABLA_MENSUAL_RESICO_2027[TABLA_MENSUAL_RESICO_2027.length - 1];
  return {
    tasa: tramo.tasa,
    isr: +(cobradoSinIva * tramo.tasa).toFixed(2),
  };
}

export function calcularResicoIva7vs16({ cobradoSinIva, comprasSinIva, tasaIva = 0.16 }) {
  const ivaCobrado = +(cobradoSinIva * tasaIva).toFixed(2);
  const ivaAcreditable = +(comprasSinIva * tasaIva).toFixed(2);
  const iva16Pagar = +(ivaCobrado - ivaAcreditable).toFixed(2);
  const iva7Pagar = +(cobradoSinIva * 0.07).toFixed(2);
  const { tasa: tasaIsr, isr: isrResico } = calcularIsrResicoMensual(cobradoSinIva);

  const total16 = +(iva16Pagar + isrResico).toFixed(2);
  const total7 = +(iva7Pagar + isrResico).toFixed(2);
  const diferenciaMensual = +(total7 - total16).toFixed(2);
  const diferenciaAnual = +(diferenciaMensual * 12).toFixed(2);
  const ratioCompras = cobradoSinIva > 0 ? comprasSinIva / cobradoSinIva : 0;

  return {
    ivaCobrado,
    ivaAcreditable,
    iva16Pagar,
    iva7Pagar,
    tasaIsr,
    isrResico,
    total16,
    total7,
    diferenciaMensual,
    diferenciaAnual,
    ratioCompras,
    conviene: diferenciaMensual < 0 ? "7%" : "16%",
  };
}

export function calcularCorporativo50M({
  ingresosAnuales,
  coeficienteBase,
  porcentajeDeducciones,
  utilidadProvisional,
  perdidasPendientes,
  utilidadFiscalAjustada,
  interesesNetos,
}) {
  const aplicaRegla50M = ingresosAnuales > 50000000;
  const superaUmbral9667 = porcentajeDeducciones > 96.67;
  const factorCoeficiente = aplicaRegla50M ? (superaUmbral9667 ? 2.6162 : 1.0658) : 1;
  const coeficiente2027 = +(coeficienteBase * factorCoeficiente).toFixed(4);

  const topePerdidas2027 = aplicaRegla50M ? +(utilidadProvisional * 0.5).toFixed(2) : utilidadProvisional;
  const perdidaAmortizable2027 = Math.min(perdidasPendientes, topePerdidas2027);

  const limiteIntereses2026 = +(utilidadFiscalAjustada * 0.3).toFixed(2);
  const limiteIntereses2027 = +(utilidadFiscalAjustada * 0.2).toFixed(2);
  const interesesNoDeducibles2027 = Math.max(0, +(interesesNetos - limiteIntereses2027).toFixed(2));

  return {
    aplicaRegla50M,
    superaUmbral9667,
    factorCoeficiente,
    coeficiente2027,
    topePerdidas2027,
    perdidaAmortizable2027,
    limiteIntereses2026,
    limiteIntereses2027,
    interesesNoDeducibles2027,
  };
}

export function calcularEstimulo100({ impuesto, recargos, multas, gastosEjecucion, soloMultasFormales, excluido }) {
  const totalSinEstimulo = +(impuesto + recargos + multas + gastosEjecucion).toFixed(2);
  if (excluido) {
    return { elegible: false, totalSinEstimulo, totalConEstimulo: totalSinEstimulo, ahorro: 0 };
  }
  if (soloMultasFormales) {
    const multasPagar = +(multas * 0.1).toFixed(2);
    const totalConEstimulo = +(impuesto + recargos + gastosEjecucion + multasPagar).toFixed(2);
    return { elegible: true, totalSinEstimulo, totalConEstimulo, ahorro: +(totalSinEstimulo - totalConEstimulo).toFixed(2) };
  }
  const totalConEstimulo = +impuesto.toFixed(2);
  return {
    elegible: true,
    totalSinEstimulo,
    totalConEstimulo,
    ahorro: +(totalSinEstimulo - totalConEstimulo).toFixed(2),
  };
}

export function calcularTarifaAnual152(baseGravable) {
  if (baseGravable <= 0) return { renglon: TARIFA_ANUAL_152[0], excedente: 0, impuesto: 0 };
  const renglon =
    TARIFA_ANUAL_152.find((r) => baseGravable >= r.inf && baseGravable <= r.sup) ||
    TARIFA_ANUAL_152[TARIFA_ANUAL_152.length - 1];
  const excedente = +(baseGravable - renglon.inf).toFixed(2);
  const impuesto = +(renglon.cuota + excedente * renglon.pct).toFixed(2);
  return { renglon, excedente, impuesto };
}

export function calcularAnualPF({
  ingresosGravados,
  ingresosExentos = 0,
  deduccionesPersonales,
  colegiaturas = 0,
  retiro = 0,
  isrRetenido,
  umaAnual,
}) {
  const ingresosTotales = ingresosGravados + ingresosExentos;
  const tope5Uma = +(5 * umaAnual).toFixed(2);
  const tope15Pct = +(ingresosTotales * 0.15).toFixed(2);
  const topeGlobal = Math.min(tope5Uma, tope15Pct);
  const deduccionesAplicables = Math.min(deduccionesPersonales, topeGlobal);
  const retiroAplicable = Math.min(retiro, +(ingresosTotales * 0.1).toFixed(2), tope5Uma);

  const baseGravable = Math.max(0, +(ingresosGravados - deduccionesAplicables - colegiaturas - retiroAplicable).toFixed(2));
  const { renglon, excedente, impuesto } = calcularTarifaAnual152(baseGravable);
  const diferencia = +(isrRetenido - impuesto).toFixed(2);

  return {
    tope5Uma,
    tope15Pct,
    topeGlobal,
    deduccionesAplicables,
    retiroAplicable,
    baseGravable,
    renglon,
    excedente,
    impuesto,
    diferencia,
    tipoSaldo: diferencia >= 0 ? "SALDO_A_FAVOR" : "ISR_A_CARGO",
  };
}

export function calcularArrendamientoComparativo({ rentaMensual, predialAnual, gastosRealesAnuales }) {
  const ingresoAnual = +(rentaMensual * 12).toFixed(2);
  const deduccionCiega = +(ingresoAnual * 0.35).toFixed(2);
  const baseCiega = Math.max(0, +(ingresoAnual - deduccionCiega - predialAnual).toFixed(2));
  const baseReales = Math.max(0, +(ingresoAnual - gastosRealesAnuales - predialAnual).toFixed(2));

  const isrCiega = calcularTarifaAnual152(baseCiega).impuesto;
  const isrReales = calcularTarifaAnual152(baseReales).impuesto;
  const resicoMensual = calcularIsrResicoMensual(rentaMensual);
  const isrResicoAnual = +(resicoMensual.isr * 12).toFixed(2);

  const opciones = [
    { nombre: "RESICO", isr: isrResicoAnual },
    { nombre: "Deducción Ciega (35%)", isr: isrCiega },
    { nombre: "Gastos Reales", isr: isrReales },
  ].sort((a, b) => a.isr - b.isr);

  return {
    ingresoAnual,
    deduccionCiega,
    baseCiega,
    baseReales,
    isrCiega,
    isrReales,
    isrResicoAnual,
    mejorOpcion: opciones[0].nombre,
  };
}
