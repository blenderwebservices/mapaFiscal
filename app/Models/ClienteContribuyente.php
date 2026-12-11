<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClienteContribuyente extends Model
{
    use HasUuids;

    protected $table = 'clientes_contribuyentes';

    protected $fillable = [
        'despacho_id', 'contador_asignado_id', 'rfc', 'razon_social',
        'tipo_persona', 'regimen_fiscal', 'codigo_postal_fiscal',
        'ingresos_ejercicio_anterior', 'ingresos_mes_actual', 'compras_mes_actual',
        'buzon_habilitado', 'buzon_medios_confirmados', 'efirma_vence_el',
        'opinion_32d_estado', 'omisiones_resico_2026', 'resico_iva_opcion',
        'fecha_primer_cobro_2027', 'aviso_iva_7_presentado', 'adeudos_2025_o_antes',
        'telefono_whatsapp', 'email_contacto', 'notas',
    ];

    protected $casts = [
        'ingresos_ejercicio_anterior' => 'float',
        'ingresos_mes_actual' => 'float',
        'compras_mes_actual' => 'float',
        'adeudos_2025_o_antes' => 'float',
        'buzon_habilitado' => 'boolean',
        'buzon_medios_confirmados' => 'boolean',
        'aviso_iva_7_presentado' => 'boolean',
        'omisiones_resico_2026' => 'integer',
    ];

    public function despacho(): BelongsTo
    {
        return $this->belongsTo(Despacho::class, 'despacho_id');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistClienteItem::class, 'cliente_id');
    }
}
