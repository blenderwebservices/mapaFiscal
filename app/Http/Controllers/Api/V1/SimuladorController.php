<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TablaParametricaAnual;
use App\Services\FiscalCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SimuladorController extends Controller
{
    public function __construct(private readonly FiscalCalculatorService $calc)
    {
    }

    public function resicoIva(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cobrado_sin_iva' => ['required', 'numeric', 'min:0'],
            'compras_sin_iva' => ['required', 'numeric', 'min:0'],
            'tasa_iva' => ['nullable', 'numeric', 'min:0', 'max:0.25'],
        ]);

        return response()->json([
            'data' => $this->calc->calcularResicoIva7vs16(
                (float) $data['cobrado_sin_iva'],
                (float) $data['compras_sin_iva'],
                (float) ($data['tasa_iva'] ?? 0.16)
            ),
        ]);
    }

    public function corporativo50M(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ingresos_anuales' => ['required', 'numeric', 'min:0'],
            'coeficiente_base' => ['required', 'numeric', 'min:0'],
            'porcentaje_deducciones' => ['required', 'numeric', 'min:0'],
            'utilidad_provisional' => ['required', 'numeric', 'min:0'],
            'perdidas_pendientes' => ['required', 'numeric', 'min:0'],
            'utilidad_fiscal_ajustada' => ['required', 'numeric', 'min:0'],
            'intereses_netos' => ['required', 'numeric', 'min:0'],
        ]);

        return response()->json([
            'data' => $this->calc->calcularCorporativo50M(
                (float) $data['ingresos_anuales'],
                (float) $data['coeficiente_base'],
                (float) $data['porcentaje_deducciones'],
                (float) $data['utilidad_provisional'],
                (float) $data['perdidas_pendientes'],
                (float) $data['utilidad_fiscal_ajustada'],
                (float) $data['intereses_netos']
            ),
        ]);
    }

    public function estimulo100(Request $request): JsonResponse
    {
        $data = $request->validate([
            'impuesto' => ['required', 'numeric', 'min:0'],
            'recargos' => ['required', 'numeric', 'min:0'],
            'multas' => ['required', 'numeric', 'min:0'],
            'gastos_ejecucion' => ['nullable', 'numeric', 'min:0'],
            'solo_multas_formales' => ['nullable', 'boolean'],
            'excluido' => ['nullable', 'boolean'],
        ]);

        return response()->json([
            'data' => $this->calc->calcularEstimulo100(
                (float) $data['impuesto'],
                (float) $data['recargos'],
                (float) $data['multas'],
                (float) ($data['gastos_ejecucion'] ?? 0),
                (bool) ($data['solo_multas_formales'] ?? false),
                (bool) ($data['excluido'] ?? false)
            ),
        ]);
    }

    public function anualPf(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ingresos_gravados' => ['required', 'numeric', 'min:0'],
            'ingresos_exentos' => ['nullable', 'numeric', 'min:0'],
            'deducciones_personales' => ['required', 'numeric', 'min:0'],
            'colegiaturas' => ['nullable', 'numeric', 'min:0'],
            'retiro' => ['nullable', 'numeric', 'min:0'],
            'isr_retenido' => ['required', 'numeric', 'min:0'],
            'uma_anual' => ['nullable', 'numeric', 'min:1'],
        ]);

        $umaAnual = $data['uma_anual']
            ?? TablaParametricaAnual::find(2027)?->uma_anual
            ?? 42794.64;

        return response()->json([
            'data' => $this->calc->calcularAnualPF(
                (float) $data['ingresos_gravados'],
                (float) ($data['ingresos_exentos'] ?? 0),
                (float) $data['deducciones_personales'],
                (float) ($data['colegiaturas'] ?? 0),
                (float) ($data['retiro'] ?? 0),
                (float) $data['isr_retenido'],
                (float) $umaAnual
            ),
        ]);
    }

    public function arrendamiento(Request $request): JsonResponse
    {
        $data = $request->validate([
            'renta_mensual' => ['required', 'numeric', 'min:0'],
            'predial_anual' => ['required', 'numeric', 'min:0'],
            'gastos_reales_anuales' => ['required', 'numeric', 'min:0'],
        ]);

        return response()->json([
            'data' => $this->calc->calcularArrendamiento(
                (float) $data['renta_mensual'],
                (float) $data['predial_anual'],
                (float) $data['gastos_reales_anuales']
            ),
        ]);
    }
}
