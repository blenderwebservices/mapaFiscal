<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarifaIsr extends Model
{
    protected $table = 'tarifas_isr';
    public $timestamps = false;

    protected $fillable = [
        'ejercicio', 'tipo_tarifa', 'limite_inferior',
        'limite_superior', 'cuota_fija', 'porcentaje_excedente',
    ];

    protected $casts = [
        'limite_inferior' => 'float',
        'limite_superior' => 'float',
        'cuota_fija' => 'float',
        'porcentaje_excedente' => 'float',
    ];
}
