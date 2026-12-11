<?php

namespace Database\Seeders;

use App\Models\ChecklistClienteItem;
use App\Models\ClienteContribuyente;
use App\Models\Despacho;
use App\Models\TablaParametricaAnual;
use App\Models\TarifaIsr;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public const CHECKLIST_PLANTILLA = [
        ['clave' => 'buzon_activo', 'cat' => 'BUZON', 'titulo' => 'Buzón tributario habilitado y medios confirmados (72 h)', 'fuente' => 'Art. 86-D CFF; Regla 2.2.7 RMF 2026'],
        ['clave' => 'efirma_vigente', 'cat' => 'EXPEDIENTE', 'titulo' => 'e.firma vigente y CSF actualizada (código postal y régimen)', 'fuente' => 'Art. 29-A fr. IV CFF'],
        ['clave' => 'opinion_32d', 'cat' => 'EXPEDIENTE', 'titulo' => 'Opinión de cumplimiento (32-D) descargada y positiva', 'fuente' => 'Art. 32-D CFF'],
        ['clave' => 'resico_omisiones', 'cat' => 'RESICO', 'titulo' => 'Verificar < 3 pagos mensuales omitidos en 2026 y anual al día', 'fuente' => 'Art. 113-I LISR; Jur. P./J. 209/2026'],
        ['clave' => 'resico_iva7', 'cat' => 'RESICO', 'titulo' => 'Evaluar IVA 7 % vs 16 % (regla 56.25 %) y programar aviso en 30 días', 'fuente' => 'LIF 2027 art. 25 fr. XVIII'],
        ['clave' => 'lista_69b', 'cat' => 'CFDI', 'titulo' => 'Validar proveedores en Lista 69-B y archivar pruebas de operación', 'fuente' => 'Arts. 69-B y 49 Bis CFF'],
        ['clave' => 'estimulo_2025', 'cat' => 'ADEUDOS', 'titulo' => 'Listar adeudos 2025 o anteriores para Estímulo 100 % (límite oct/dic 2027)', 'fuente' => 'LIF 2027 transitorio 21'],
    ];

    public function run(): void
    {
        TablaParametricaAnual::updateOrCreate(['ejercicio' => 2026], [
            'uma_diaria' => 117.31,
            'uma_mensual' => 3566.22,
            'uma_anual' => 42794.64,
            'salario_minimo_general' => 315.04,
            'salario_minimo_zlfn' => 440.87,
            'tope_resico_pf' => 3500000.00,
            'tope_resico_pm' => 35000000.00,
            'exencion_agro_resico' => 900000.00,
            'tasa_retencion_bancos' => 0.0090,
            'tasa_recargo_prorroga' => 0.0138,
            'tasa_recargo_mora' => 0.0207,
            'estatus_normativo' => 'OFICIAL',
        ]);

        TablaParametricaAnual::updateOrCreate(['ejercicio' => 2027], [
            'uma_diaria' => 117.31,
            'uma_mensual' => 3566.22,
            'uma_anual' => 42794.64,
            'salario_minimo_general' => 315.04,
            'salario_minimo_zlfn' => 440.87,
            'tope_resico_pf' => 5000000.00,
            'tope_resico_pm' => 50000000.00,
            'exencion_agro_resico' => 1000000.00,
            'tasa_retencion_bancos' => 0.0068,
            'tasa_recargo_prorroga' => 0.0138,
            'tasa_recargo_mora' => 0.0207,
            'estatus_normativo' => 'PRELIMINAR_RMF_PENDIENTE',
        ]);

        if (TarifaIsr::where('ejercicio', 2027)->count() === 0) {
            $resicoMensual = [
                [0.01, 25000.00, 0, 0.0100],
                [25000.01, 50000.00, 0, 0.0110],
                [50000.01, 83333.33, 0, 0.0150],
                [83333.34, 208333.33, 0, 0.0200],
                [208333.34, 5000000.00, 0, 0.0250],
            ];
            foreach ($resicoMensual as [$inf, $sup, $cuota, $pct]) {
                TarifaIsr::create([
                    'ejercicio' => 2027,
                    'tipo_tarifa' => 'RESICO_MENSUAL',
                    'limite_inferior' => $inf,
                    'limite_superior' => $sup,
                    'cuota_fija' => $cuota,
                    'porcentaje_excedente' => $pct,
                ]);
            }

            $art152 = [
                [0.01, 10135.11, 0.00, 0.0192],
                [10135.12, 86022.11, 194.59, 0.0640],
                [86022.12, 151176.19, 5051.37, 0.1088],
                [151176.20, 175735.66, 12140.13, 0.1600],
                [175735.67, 210403.69, 16069.64, 0.1792],
                [210403.70, 424353.97, 22282.14, 0.2136],
                [424353.98, 668840.14, 67981.92, 0.2352],
                [668840.15, 1276925.98, 125485.07, 0.3000],
                [1276925.99, 1702567.97, 307910.81, 0.3200],
                [1702567.98, 5107703.91, 444096.23, 0.3400],
                [5107703.92, null, 1601862.46, 0.3500],
            ];
            foreach ($art152 as [$inf, $sup, $cuota, $pct]) {
                TarifaIsr::create([
                    'ejercicio' => 2027,
                    'tipo_tarifa' => 'ART_152_ANUAL',
                    'limite_inferior' => $inf,
                    'limite_superior' => $sup,
                    'cuota_fija' => $cuota,
                    'porcentaje_excedente' => $pct,
                ]);
            }
        }

        $despacho = Despacho::firstOrCreate(
            ['rfc_despacho' => 'DCA200101XYZ'],
            ['nombre_comercial' => 'Demo Contadores Asociados', 'plan_suscripcion' => 'profesional']
        );

        $clientes = [
            [
                'rfc' => 'MELG920415AB1',
                'razon_social' => 'Lucía Méndez (Diseñadora UX)',
                'tipo_persona' => 'FISICA',
                'regimen_fiscal' => 'RESICO_PF',
                'ingresos_ejercicio_anterior' => 480000,
                'ingresos_mes_actual' => 40000,
                'compras_mes_actual' => 4000,
                'buzon_habilitado' => true,
                'buzon_medios_confirmados' => true,
                'efirma_vence_el' => '2027-08-14',
                'opinion_32d_estado' => 'POSITIVA',
                'omisiones_resico_2026' => 0,
                'adeudos_2025_o_antes' => 0,
                'fecha_primer_cobro_2027' => '2027-01-05',
                'notas' => 'Pocas compras con IVA (10%). Candidata ideal para IVA 7% en enero 2027.',
            ],
            [
                'rfc' => 'TARM850920CD2',
                'razon_social' => 'Taller Móvil Express (R. Tapia)',
                'tipo_persona' => 'FISICA',
                'regimen_fiscal' => 'RESICO_PF',
                'ingresos_ejercicio_anterior' => 960000,
                'ingresos_mes_actual' => 80000,
                'compras_mes_actual' => 40000,
                'buzon_habilitado' => false,
                'buzon_medios_confirmados' => false,
                'efirma_vence_el' => '2027-02-01',
                'opinion_32d_estado' => 'NEGATIVA',
                'omisiones_resico_2026' => 2,
                'adeudos_2025_o_antes' => 20000,
                'fecha_primer_cobro_2027' => '2027-01-03',
                'notas' => 'URGENTE: Sin buzón (multa desde 2027-01-01), 2 omisiones RESICO y adeudo 2024 elegible a estímulo 100%.',
            ],
            [
                'rfc' => 'MACC791103EF3',
                'razon_social' => 'Materiales del Centro (C. Macías)',
                'tipo_persona' => 'FISICA',
                'regimen_fiscal' => 'RESICO_PF',
                'ingresos_ejercicio_anterior' => 3850000,
                'ingresos_mes_actual' => 150000,
                'compras_mes_actual' => 120000,
                'buzon_habilitado' => true,
                'buzon_medios_confirmados' => true,
                'efirma_vence_el' => '2028-05-10',
                'opinion_32d_estado' => 'POSITIVA',
                'omisiones_resico_2026' => 0,
                'adeudos_2025_o_antes' => 0,
                'fecha_primer_cobro_2027' => '2027-01-02',
                'notas' => 'En 2026 superó $3.5M pero no $5M: puede tributar en RESICO 2027. Compras 80%: debe quedarse en IVA 16%.',
            ],
            [
                'rfc' => 'INDE990112GH4',
                'razon_social' => 'Industrias del Bajío S.A. de C.V.',
                'tipo_persona' => 'MORAL',
                'regimen_fiscal' => 'PM_MAS_50M',
                'ingresos_ejercicio_anterior' => 68500000,
                'ingresos_mes_actual' => 5700000,
                'compras_mes_actual' => 4100000,
                'buzon_habilitado' => true,
                'buzon_medios_confirmados' => true,
                'efirma_vence_el' => '2027-01-25',
                'opinion_32d_estado' => 'POSITIVA',
                'omisiones_resico_2026' => 0,
                'adeudos_2025_o_antes' => 0,
                'notas' => 'Aplica factor de coeficiente (arts. 78-A a 78-F LISR), tope pérdidas 50% y límite intereses 20%.',
            ],
            [
                'rfc' => 'RIPC880304IJ5',
                'razon_social' => 'Carmen Ríos (Arrendamiento)',
                'tipo_persona' => 'FISICA',
                'regimen_fiscal' => 'ARRENDAMIENTO',
                'ingresos_ejercicio_anterior' => 144000,
                'ingresos_mes_actual' => 12000,
                'compras_mes_actual' => 1500,
                'buzon_habilitado' => true,
                'buzon_medios_confirmados' => false,
                'efirma_vence_el' => '2027-11-30',
                'opinion_32d_estado' => 'POSITIVA',
                'omisiones_resico_2026' => 0,
                'adeudos_2025_o_antes' => 0,
                'notas' => 'Confirmar medios de contacto en buzón (<72h). Evaluar paso a RESICO (1%) o mantener deducción ciega (35%).',
            ],
            [
                'rfc' => 'GOPA940718KL6',
                'razon_social' => 'Paola Gómez (Asalariada)',
                'tipo_persona' => 'FISICA',
                'regimen_fiscal' => 'ASALARIADO',
                'ingresos_ejercicio_anterior' => 360000,
                'ingresos_mes_actual' => 30000,
                'compras_mes_actual' => 0,
                'buzon_habilitado' => false,
                'buzon_medios_confirmados' => false,
                'efirma_vence_el' => '2027-06-15',
                'opinion_32d_estado' => 'POSITIVA',
                'omisiones_resico_2026' => 0,
                'adeudos_2025_o_antes' => 0,
                'notas' => 'Sueldo <$400k (puede optar por no habilitar buzón, regla 2.2.22). Conviene anual por gastos médicos.',
            ],
        ];

        foreach ($clientes as $data) {
            $cliente = ClienteContribuyente::updateOrCreate(
                ['despacho_id' => $despacho->id, 'rfc' => $data['rfc']],
                array_merge($data, ['despacho_id' => $despacho->id])
            );

            foreach (self::CHECKLIST_PLANTILLA as $item) {
                ChecklistClienteItem::firstOrCreate(
                    ['cliente_id' => $cliente->id, 'clave_item' => $item['clave']],
                    [
                        'titulo' => $item['titulo'],
                        'categoria' => $item['cat'],
                        'fundamento_legal' => $item['fuente'],
                        'completado' => $cliente->buzon_habilitado && $item['clave'] === 'buzon_activo',
                    ]
                );
            }
        }
    }
}
