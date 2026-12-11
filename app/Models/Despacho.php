<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Despacho extends Model
{
    use HasUuids;

    protected $table = 'despachos';
    protected $fillable = ['nombre_comercial', 'rfc_despacho', 'plan_suscripcion'];

    public function clientes(): HasMany
    {
        return $this->hasMany(ClienteContribuyente::class, 'despacho_id');
    }
}
