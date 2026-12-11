<?php

namespace App\Services;

class FiscalCalculatorService
{
    private const TABLA_RESICO_2027 = [
        ['hasta' => 25000.00, 'tasa' => 0.0100],
        ['hasta' => 50000.00, 'tasa' => 0.0110],
        ['hasta' => 83333.33, 'tasa' => 0.0150],
        ['hasta' => 208333.33, 'tasa' => 0.0200],
        ['hasta' => 5000000.00, 'tasa' => 0.0250],
    ];

    private const TARIFA_ANUAL_152 = [
        ['inf' => 0.01, 'sup' => 10135.11, 'cuota' => 0.00, 'pct' => 0.0192],
        ['inf' => 10135.12, 'sup' => 86022.11, 'cuota' => 194.59, 'pct' => 0.0640],
        ['inf' => 86022.12, 'sup' => 151176.19, 'cuota' => 5051.37, 'pct' => 0.1088],
        ['inf' => 151176.20, 'sup' => 175735.66, 'cuota' => 12140.13, 'pct' => 0.1600],
        ['inf' => 175735.67, 'sup' => 210403.69, 'cuota' => 16069.64, 'pct' => 0.1792],
        ['inf' => 210403.70, 'sup' => 424353.97, 'cuota' => 22282.14, 'pct' => 0.2136],
        ['inf' => 424353.98, 'sup' => 668840.14, 'cuota' => 67981.92, 'pct' => 0.2352],
        ['inf' => 668840.15, 'sup' => 1276925.98, 'cuota' => 125485.07, 'pct' => 0.3000],
        ['inf' => 1276925.99, 'sup' => 1702567.97, 'cuota' => 307910.81, 'pct' => 0.3200],
        ['inf' => 1702567.98, 'sup' => 5107703.91, 'cuota' => 444096.23, 'pct' => 0.3400],
        ['inf' => 5107703.92, 'sup' => null, 'cuota' => 1601862.46, 'pct' => 0.3500],
    ];

    public function calcularIsrResicoMensual(float $cobradoSinIva): array
    {
        if ($cobradoSinIva <= 0) {
            return ['tasa' => 0.0, 'isr' => 0.0];
        }

        $tasa = 0.0250;
        foreach (self::TABLA_RESICO_2027 as $tramo) {
            if ($cobradoSinIva <= $tramo['hasta']) {
                $tasa = $tramo['tasa'];
                break;
            }
        }

        return [
            'tasa' => $tasa,
            'isr' => round($cobradoSinIva * $tasa, 2),
        ];
    }

    public function calcularResicoIva7vs16(float $cobradoSinIva, float $comprasSinIva, float $tasaIva = 0.16): array
    {
        $ivaCobrado = round($cobradoSinIva * $tasaIva, 2);
        $ivaAcreditable = round($comprasSinIva * $tasaIva, 2);
        $iva16Pagar = round($ivaCobrado - $ivaAcreditable, 2);
        $iva7Pagar = round($cobradoSinIva * 0.07, 2);
        $resico = $this->calcularIsrResicoMensual($cobradoSinIva);

        $total16 = round($iva16Pagar + $resico['isr'], 2);
        $total7 = round($iva7Pagar + $resico['isr'], 2);
        $diferenciaMensual = round($total7 - $total16, 2);
        $diferenciaAnual = round($diferenciaMensual * 12, 2);
        $ratioCompras = $cobradoSinIva > 0 ? round($comprasSinIva / $cobradoSinIva, 4) : 0.0;

        return [
            'ivaCobrado' => $ivaCobrado,
            'ivaAcreditable' => $ivaAcreditable,
            'iva16Pagar' => $iva16Pagar,
            'iva7Pagar' => $iva7Pagar,
            'tasaIsr' => $resico['tasa'],
            'isrResico' => $resico['isr'],
            'total16' => $total16,
            'total7' => $total7,
            'diferenciaMensual' => $diferenciaMensual,
            'diferenciaAnual' => $diferenciaAnual,
            'ratioCompras' => $ratioCompras,
            'conviene' => $diferenciaMensual < 0 ? '7%' : '16%',
        ];
    }

    public function calcularCorporativo50M(
        float $ingresosAnuales,
        float $coeficienteBase,
        float $porcentajeDeducciones,
        float $utilidadProvisional,
        float $perdidasPendientes,
        float $utilidadFiscalAjustada,
        float $interesesNetos
    ): array {
        $aplicaRegla50M = $ingresosAnuales > 50000000;
        $superaUmbral9667 = $porcentajeDeducciones > 96.67;
        $factorCoeficiente = $aplicaRegla50M ? ($superaUmbral9667 ? 2.6162 : 1.0658) : 1.0;
        $coeficiente2027 = round($coeficienteBase * $factorCoeficiente, 4);

        $topePerdidas2027 = $aplicaRegla50M ? round($utilidadProvisional * 0.50, 2) : round($utilidadProvisional, 2);
        $perdidaAmortizable2027 = min($perdidasPendientes, $topePerdidas2027);

        $limiteIntereses2026 = round($utilidadFiscalAjustada * 0.30, 2);
        $limiteIntereses2027 = round($utilidadFiscalAjustada * 0.20, 2);
        $interesesNoDeducibles2027 = max(0.0, round($interesesNetos - $limiteIntereses2027, 2));

        return [
            'aplicaRegla50M' => $aplicaRegla50M,
            'superaUmbral9667' => $superaUmbral9667,
            'factorCoeficiente' => $factorCoeficiente,
            'coeficiente2027' => $coeficiente2027,
            'topePerdidas2027' => $topePerdidas2027,
            'perdidaAmortizable2027' => $perdidaAmortizable2027,
            'limiteIntereses2026' => $limiteIntereses2026,
            'limiteIntereses2027' => $limiteIntereses2027,
            'interesesNoDeducibles2027' => $interesesNoDeducibles2027,
        ];
    }

    public function calcularEstimulo100(
        float $impuesto,
        float $recargos,
        float $multas,
        float $gastosEjecucion,
        bool $soloMultasFormales = false,
        bool $excluido = false
    ): array {
        $totalSinEstimulo = round($impuesto + $recargos + $multas + $gastosEjecucion, 2);
        if ($excluido) {
            return [
                'elegible' => false,
                'totalSinEstimulo' => $totalSinEstimulo,
                'totalConEstimulo' => $totalSinEstimulo,
                'ahorro' => 0.0,
            ];
        }

        if ($soloMultasFormales) {
            $totalConEstimulo = round($impuesto + $recargos + $gastosEjecucion + ($multas * 0.10), 2);
        } else {
            $totalConEstimulo = round($impuesto, 2);
        }

        return [
            'elegible' => true,
            'totalSinEstimulo' => $totalSinEstimulo,
            'totalConEstimulo' => $totalConEstimulo,
            'ahorro' => round($totalSinEstimulo - $totalConEstimulo, 2),
        ];
    }

    public function calcularTarifaAnual152(float $baseGravable): array
    {
        if ($baseGravable <= 0) {
            return ['renglon' => self::TARIFA_ANUAL_152[0], 'excedente' => 0.0, 'impuesto' => 0.0];
        }

        $renglon = self::TARIFA_ANUAL_152[count(self::TARIFA_ANUAL_152) - 1];
        foreach (self::TARIFA_ANUAL_152 as $r) {
            if ($baseGravable >= $r['inf'] && ($r['sup'] === null || $baseGravable <= $r['sup'])) {
                $renglon = $r;
                break;
            }
        }

        $excedente = round($baseGravable - $renglon['inf'], 2);
        $impuesto = round($renglon['cuota'] + ($excedente * $renglon['pct']), 2);

        return ['renglon' => $renglon, 'excedente' => $excedente, 'impuesto' => $impuesto];
    }

    public function calcularAnualPF(
        float $ingresosGravados,
        float $ingresosExentos,
        float $deduccionesPersonales,
        float $colegiaturas,
        float $retiro,
        float $isrRetenido,
        float $umaAnual
    ): array {
        $ingresosTotales = $ingresosGravados + $ingresosExentos;
        $tope5Uma = round(5 * $umaAnual, 2);
        $tope15Pct = round($ingresosTotales * 0.15, 2);
        $topeGlobal = min($tope5Uma, $tope15Pct);

        $deduccionesAplicables = min($deduccionesPersonales, $topeGlobal);
        $retiroAplicable = min($retiro, round($ingresosTotales * 0.10, 2), $tope5Uma);
        $baseGravable = max(0.0, round($ingresosGravados - $deduccionesAplicables - $colegiaturas - $retiroAplicable, 2));

        $tarifa = $this->calcularTarifaAnual152($baseGravable);
        $diferencia = round($isrRetenido - $tarifa['impuesto'], 2);

        return [
            'tope5Uma' => $tope5Uma,
            'tope15Pct' => $tope15Pct,
            'topeGlobal' => $topeGlobal,
            'deduccionesAplicables' => $deduccionesAplicables,
            'retiroAplicable' => $retiroAplicable,
            'baseGravable' => $baseGravable,
            'renglon' => $tarifa['renglon'],
            'excedente' => $tarifa['excedente'],
            'impuesto' => $tarifa['impuesto'],
            'diferencia' => $diferencia,
            'tipoSaldo' => $diferencia >= 0 ? 'SALDO_A_FAVOR' : 'ISR_A_CARGO',
        ];
    }

    public function calcularArrendamiento(float $rentaMensual, float $predialAnual, float $gastosRealesAnuales): array
    {
        $ingresoAnual = round($rentaMensual * 12, 2);
        $deduccionCiega = round($ingresoAnual * 0.35, 2);
        $baseCiega = max(0.0, round($ingresoAnual - $deduccionCiega - $predialAnual, 2));
        $baseReales = max(0.0, round($ingresoAnual - $gastosRealesAnuales - $predialAnual, 2));

        $isrCiega = $this->calcularTarifaAnual152($baseCiega)['impuesto'];
        $isrReales = $this->calcularTarifaAnual152($baseReales)['impuesto'];
        $resico = $this->calcularIsrResicoMensual($rentaMensual);
        $isrResicoAnual = round($resico['isr'] * 12, 2);

        $opciones = [
            ['nombre' => 'RESICO', 'isr' => $isrResicoAnual],
            ['nombre' => 'Deducción Ciega (35%)', 'isr' => $isrCiega],
            ['nombre' => 'Gastos Reales', 'isr' => $isrReales],
        ];
        usort($opciones, fn ($a, $b) => $a['isr'] <=> $b['isr']);

        return [
            'ingresoAnual' => $ingresoAnual,
            'deduccionCiega' => $deduccionCiega,
            'baseCiega' => $baseCiega,
            'baseReales' => $baseReales,
            'isrCiega' => $isrCiega,
            'isrReales' => $isrReales,
            'isrResicoAnual' => $isrResicoAnual,
            'mejorOpcion' => $opciones[0]['nombre'],
        ];
    }
}
