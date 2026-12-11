<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ChecklistClienteItem;
use App\Models\ClienteContribuyente;
use App\Models\Despacho;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ClienteContribuyente::with('checklistItems')->orderBy('created_at', 'desc');
        if ($request->filled('regimen') && $request->input('regimen') !== 'TODOS') {
            $query->where('regimen_fiscal', $request->input('regimen'));
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'rfc' => ['required', 'string', 'max:13'],
            'razon_social' => ['required', 'string', 'max:220'],
            'tipo_persona' => ['nullable', 'in:FISICA,MORAL'],
            'regimen_fiscal' => ['required', 'in:RESICO_PF,RESICO_PM,ACTIVIDAD_EMPRESARIAL,ARRENDAMIENTO,PLATAFORMAS,ASALARIADO,PM_GENERAL,PM_MAS_50M'],
            'ingresos_ejercicio_anterior' => ['nullable', 'numeric', 'min:0'],
            'ingresos_mes_actual' => ['nullable', 'numeric', 'min:0'],
            'compras_mes_actual' => ['nullable', 'numeric', 'min:0'],
        ]);

        $despacho = Despacho::first() ?? Despacho::create([
            'nombre_comercial' => 'Demo Contadores Asociados',
            'rfc_despacho' => 'DCA200101XYZ',
        ]);

        $tipoPersona = $validated['tipo_persona']
            ?? (in_array($validated['regimen_fiscal'], ['RESICO_PM', 'PM_GENERAL', 'PM_MAS_50M'], true) ? 'MORAL' : 'FISICA');

        $cliente = ClienteContribuyente::create([
            'despacho_id' => $despacho->id,
            'rfc' => strtoupper($validated['rfc']),
            'razon_social' => $validated['razon_social'],
            'tipo_persona' => $tipoPersona,
            'regimen_fiscal' => $validated['regimen_fiscal'],
            'ingresos_ejercicio_anterior' => $validated['ingresos_ejercicio_anterior'] ?? 0,
            'ingresos_mes_actual' => $validated['ingresos_mes_actual'] ?? 0,
            'compras_mes_actual' => $validated['compras_mes_actual'] ?? 0,
            'notas' => 'Alta en despacho. Pendiente validar buzón tributario y Opinión 32-D.',
        ]);

        foreach (DatabaseSeeder::CHECKLIST_PLANTILLA as $item) {
            ChecklistClienteItem::create([
                'cliente_id' => $cliente->id,
                'clave_item' => $item['clave'],
                'titulo' => $item['titulo'],
                'categoria' => $item['cat'],
                'fundamento_legal' => $item['fuente'],
                'completado' => false,
            ]);
        }

        return response()->json(['data' => $cliente->load('checklistItems')], 201);
    }

    public function toggleChecklist(Request $request, string $id, string $clave): JsonResponse
    {
        $item = ChecklistClienteItem::where('cliente_id', $id)
            ->where('clave_item', $clave)
            ->firstOrFail();

        $completado = $request->has('completado')
            ? (bool) $request->boolean('completado')
            : !$item->completado;

        $item->update([
            'completado' => $completado,
            'completado_en' => $completado ? now() : null,
        ]);

        return response()->json(['data' => $item]);
    }
}
