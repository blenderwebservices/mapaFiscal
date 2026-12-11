<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('despachos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre_comercial', 180);
            $table->string('rfc_despacho', 13)->nullable();
            $table->string('plan_suscripcion', 40)->default('profesional');
            $table->timestamps();
        });

        Schema::create('usuarios_despacho', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('despacho_id')->constrained('despachos')->cascadeOnDelete();
            $table->string('nombre', 140);
            $table->string('email', 180)->unique();
            $table->string('password');
            $table->enum('rol', ['socio', 'contador', 'auxiliar'])->default('contador');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('clientes_contribuyentes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('despacho_id')->constrained('despachos')->cascadeOnDelete();
            $table->foreignUuid('contador_asignado_id')->nullable()->constrained('usuarios_despacho')->nullOnDelete();
            $table->string('rfc', 13);
            $table->string('razon_social', 220);
            $table->enum('tipo_persona', ['FISICA', 'MORAL'])->default('FISICA');
            $table->enum('regimen_fiscal', [
                'RESICO_PF', 'RESICO_PM', 'ACTIVIDAD_EMPRESARIAL',
                'ARRENDAMIENTO', 'PLATAFORMAS', 'ASALARIADO',
                'PM_GENERAL', 'PM_MAS_50M',
            ]);
            $table->char('codigo_postal_fiscal', 5)->default('06000');
            $table->decimal('ingresos_ejercicio_anterior', 15, 2)->default(0);
            $table->decimal('ingresos_mes_actual', 15, 2)->default(0);
            $table->decimal('compras_mes_actual', 15, 2)->default(0);
            $table->boolean('buzon_habilitado')->default(false);
            $table->boolean('buzon_medios_confirmados')->default(false);
            $table->date('efirma_vence_el')->nullable();
            $table->enum('opinion_32d_estado', ['POSITIVA', 'NEGATIVA', 'PENDIENTE'])->default('PENDIENTE');
            $table->unsignedTinyInteger('omisiones_resico_2026')->default(0);
            $table->enum('resico_iva_opcion', ['16_PCT', '7_PCT'])->default('16_PCT');
            $table->date('fecha_primer_cobro_2027')->nullable();
            $table->boolean('aviso_iva_7_presentado')->default(false);
            $table->decimal('adeudos_2025_o_antes', 15, 2)->default(0);
            $table->string('telefono_whatsapp', 20)->nullable();
            $table->string('email_contacto', 180)->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->unique(['despacho_id', 'rfc'], 'uq_despacho_rfc');
        });

        Schema::create('tablas_parametricas_anuales', function (Blueprint $table) {
            $table->unsignedSmallInteger('ejercicio')->primary();
            $table->decimal('uma_diaria', 10, 2);
            $table->decimal('uma_mensual', 10, 2);
            $table->decimal('uma_anual', 12, 2);
            $table->decimal('salario_minimo_general', 10, 2);
            $table->decimal('salario_minimo_zlfn', 10, 2);
            $table->decimal('tope_resico_pf', 15, 2);
            $table->decimal('tope_resico_pm', 15, 2);
            $table->decimal('exencion_agro_resico', 15, 2);
            $table->decimal('tasa_retencion_bancos', 6, 4);
            $table->decimal('tasa_recargo_prorroga', 6, 4);
            $table->decimal('tasa_recargo_mora', 6, 4);
            $table->enum('estatus_normativo', ['OFICIAL', 'PRELIMINAR_RMF_PENDIENTE'])->default('OFICIAL');
            $table->timestamps();
        });

        Schema::create('tarifas_isr', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('ejercicio');
            $table->enum('tipo_tarifa', ['ART_96_MENSUAL', 'ART_152_ANUAL', 'RESICO_MENSUAL', 'RESICO_ANUAL']);
            $table->decimal('limite_inferior', 15, 2);
            $table->decimal('limite_superior', 15, 2)->nullable();
            $table->decimal('cuota_fija', 15, 2)->default(0);
            $table->decimal('porcentaje_excedente', 6, 4);
            $table->index(['ejercicio', 'tipo_tarifa'], 'idx_tarifas_ejercicio_tipo');
        });

        Schema::create('cfdi_comprobantes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('cliente_id')->constrained('clientes_contribuyentes')->cascadeOnDelete();
            $table->char('uuid_sat', 36);
            $table->enum('tipo_comprobante', ['I', 'E', 'P', 'N', 'T']);
            $table->enum('direccion', ['EMITIDO', 'RECIBIDO']);
            $table->string('rfc_contraparte', 13);
            $table->string('nombre_contraparte', 220)->nullable();
            $table->dateTime('fecha_emision');
            $table->date('fecha_cobro_pago')->nullable();
            $table->string('metodo_pago', 5)->nullable();
            $table->string('forma_pago', 5)->nullable();
            $table->string('uso_cfdi', 5)->nullable();
            $table->decimal('subtotal', 15, 2);
            $table->decimal('iva_trasladado', 15, 2)->default(0);
            $table->decimal('iva_retenido', 15, 2)->default(0);
            $table->decimal('isr_retenido', 15, 2)->default(0);
            $table->decimal('total', 15, 2);
            $table->enum('estatus_sat', ['VIGENTE', 'CANCELADO', 'PENDIENTE_ACEPTACION'])->default('VIGENTE');
            $table->char('motivo_cancelacion', 2)->nullable();
            $table->boolean('es_deduccion_personal')->default(false);
            $table->string('categoria_deduccion', 40)->nullable();
            $table->timestamps();

            $table->unique(['cliente_id', 'uuid_sat'], 'uq_cliente_uuid');
        });

        Schema::create('obligaciones_mensuales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('cliente_id')->constrained('clientes_contribuyentes')->cascadeOnDelete();
            $table->unsignedSmallInteger('ejercicio');
            $table->unsignedTinyInteger('mes');
            $table->date('fecha_vencimiento');
            $table->decimal('ingresos_cobrados', 15, 2)->default(0);
            $table->decimal('compras_iva_acreditable', 15, 2)->default(0);
            $table->decimal('isr_calculado', 15, 2)->default(0);
            $table->decimal('iva_calculado_16', 15, 2)->default(0);
            $table->decimal('iva_calculado_7', 15, 2)->default(0);
            $table->enum('estatus', ['PENDIENTE', 'PRESENTADA', 'OMITIDA', 'EXTEMPORANEA'])->default('PENDIENTE');
            $table->date('fecha_presentacion')->nullable();
            $table->string('numero_operacion_sat', 40)->nullable();
            $table->timestamps();

            $table->unique(['cliente_id', 'ejercicio', 'mes'], 'uq_cliente_periodo');
        });

        Schema::create('checklist_cliente_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('cliente_id')->constrained('clientes_contribuyentes')->cascadeOnDelete();
            $table->string('clave_item', 60);
            $table->string('titulo', 220);
            $table->string('categoria', 40);
            $table->string('fundamento_legal', 120)->nullable();
            $table->boolean('completado')->default(false);
            $table->foreignUuid('completado_por')->nullable()->constrained('usuarios_despacho')->nullOnDelete();
            $table->timestamp('completado_en')->nullable();
            $table->timestamps();

            $table->unique(['cliente_id', 'clave_item'], 'uq_cliente_item');
        });

        Schema::create('proveedores_lista_69b', function (Blueprint $table) {
            $table->string('rfc', 13)->primary();
            $table->string('nombre_razon_social', 240);
            $table->enum('situacion', ['PRESUNTO', 'DEFINITIVO', 'DESVIRTUADO', 'SENTENCIA_FAVORABLE']);
            $table->date('fecha_publicacion_dof');
            $table->timestamps();
        });

        Schema::create('alertas_fiscales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('cliente_id')->constrained('clientes_contribuyentes')->cascadeOnDelete();
            $table->string('tipo_alerta', 50);
            $table->enum('severidad', ['INFO', 'ADVERTENCIA', 'CRITICA']);
            $table->text('mensaje');
            $table->date('fecha_limite')->nullable();
            $table->boolean('resuelta')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas_fiscales');
        Schema::dropIfExists('proveedores_lista_69b');
        Schema::dropIfExists('checklist_cliente_items');
        Schema::dropIfExists('obligaciones_mensuales');
        Schema::dropIfExists('cfdi_comprobantes');
        Schema::dropIfExists('tarifas_isr');
        Schema::dropIfExists('tablas_parametricas_anuales');
        Schema::dropIfExists('clientes_contribuyentes');
        Schema::dropIfExists('usuarios_despacho');
        Schema::dropIfExists('despachos');
    }
};
