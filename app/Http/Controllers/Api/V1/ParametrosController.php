<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TablaParametricaAnual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParametrosController extends Controller
{
    public function show(int $ejercicio): JsonResponse
    {
        $param = TablaParametricaAnual::findOrFail($ejercicio);
        return response()->json(['data' => $param]);
    }

    public function updateUma(Request $request, int $ejercicio): JsonResponse
    {
        $data = $request->validate([
            'uma_diaria' => ['required', 'numeric', 'min:1'],
        ]);

        $diaria = round((float) $data['uma_diaria'], 2);
        $mensual = round($diaria * 30.4, 2);
        $anual = round($mensual * 12, 2);

        $param = TablaParametricaAnual::findOrFail($ejercicio);
        $param->update([
            'uma_diaria' => $diaria,
            'uma_mensual' => $mensual,
            'uma_anual' => $anual,
            'estatus_normativo' => 'OFICIAL',
        ]);

        return response()->json(['data' => $param]);
    }
}
