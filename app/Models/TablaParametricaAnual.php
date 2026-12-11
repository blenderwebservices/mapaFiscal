<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TablaParametricaAnual extends Model
{
    protected $table = 'tablas_parametricas_anuales';
    protected $primaryKey = 'ejercicio';
    public $incrementing = false;

    protected $fillable = [
        'ejercicio', 'uma_diaria', 'uma_mensual', 'uma_anual',
        'salario_minimo_general', 'salario_minimo_zlfn',
        'tope_resico_pf', 'tope_resico_pm', 'exencion_agro_resico',
        'tasa_retencion_bancos', 'tasa_recargo_prorroga', 'tasa_recargo_mora',
        'estatus_normativo',
    ];

    protected $casts = [
        'uma_diaria' => 'float',
        'uma_mensual' => 'float',
        'uma_anual' => 'float',
        'tope_resico_pf' => 'float',
        'tope_resico_pm' => 'float',
        'exencion_agro_resico' => 'float',
        'tasa_retencion_bancos' => 'float',
    ];
}
