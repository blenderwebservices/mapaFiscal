<?php

namespace Tests\Feature;

use App\Models\ClienteContribuyente;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapaFiscalApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_web_entrypoint_renders(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('MapaFiscal 2027');
    }

    public function test_clientes_list_and_create_with_checklist(): void
    {
        $this->getJson('/api/v1/clientes')
            ->assertStatus(200)
            ->assertJsonCount(6, 'data');

        $res = $this->postJson('/api/v1/clientes', [
            'rfc' => 'DEMO900101XYZ',
            'razon_social' => 'Despacho Prueba S.C.',
            'regimen_fiscal' => 'RESICO_PF',
            'ingresos_ejercicio_anterior' => 1200000,
            'ingresos_mes_actual' => 100000,
            'compras_mes_actual' => 10000,
        ]);

        $res->assertStatus(201)->assertJsonPath('data.rfc', 'DEMO900101XYZ');
        $clienteId = $res->json('data.id');
        $this->assertCount(7, $res->json('data.checklist_items'));

        $this->patchJson("/api/v1/clientes/{$clienteId}/checklist/buzon_activo", ['completado' => true])
            ->assertStatus(200)
            ->assertJsonPath('data.completado', true);
    }

    public function test_simulador_resico_7_vs_16_perfiles_a_y_c(): void
    {
        $this->postJson('/api/v1/simuladores/resico-iva-7-vs-16', [
            'cobrado_sin_iva' => 40000,
            'compras_sin_iva' => 4000,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.conviene', '7%')
            ->assertJsonPath('data.diferenciaMensual', -2960);

        $this->postJson('/api/v1/simuladores/resico-iva-7-vs-16', [
            'cobrado_sin_iva' => 150000,
            'compras_sin_iva' => 120000,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.conviene', '16%')
            ->assertJsonPath('data.diferenciaMensual', 5700);
    }

    public function test_simulador_anual_pf_caso_paola(): void
    {
        $res = $this->postJson('/api/v1/simuladores/anual-pf', [
            'ingresos_gravados' => 360000,
            'ingresos_exentos' => 0,
            'deducciones_personales' => 60000,
            'isr_retenido' => 54235.91,
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('data.tipoSaldo', 'SALDO_A_FAVOR')
            ->assertJsonPath('data.diferencia', 11534.4);
    }

    public function test_simulador_estimulo_100_y_corporativo_50m(): void
    {
        $this->postJson('/api/v1/simuladores/estimulo-100', [
            'impuesto' => 20000,
            'recargos' => 6000,
            'multas' => 5000,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.ahorro', 11000);

        $this->postJson('/api/v1/simuladores/corporativo-50m', [
            'ingresos_anuales' => 68500000,
            'coeficiente_base' => 0.1,
            'porcentaje_deducciones' => 97.5,
            'utilidad_provisional' => 1000000,
            'perdidas_pendientes' => 800000,
            'utilidad_fiscal_ajustada' => 2000000,
            'intereses_netos' => 600000,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.factorCoeficiente', 2.6162)
            ->assertJsonPath('data.perdidaAmortizable2027', 500000)
            ->assertJsonPath('data.limiteIntereses2027', 400000)
            ->assertJsonPath('data.interesesNoDeducibles2027', 200000);
    }

    public function test_simulador_arrendamiento_y_actualizacion_uma(): void
    {
        $this->postJson('/api/v1/simuladores/arrendamiento', [
            'renta_mensual' => 12000,
            'predial_anual' => 3000,
            'gastos_reales_anuales' => 18000,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.isrCiega', 5549.44)
            ->assertJsonPath('data.isrReales', 9074.56)
            ->assertJsonPath('data.mejorOpcion', 'RESICO');

        $this->patchJson('/api/v1/parametros/2027/uma', ['uma_diaria' => 125.00])
            ->assertStatus(200)
            ->assertJsonPath('data.uma_diaria', 125)
            ->assertJsonPath('data.estatus_normativo', 'OFICIAL');
    }
}
