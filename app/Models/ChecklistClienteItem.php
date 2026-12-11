<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistClienteItem extends Model
{
    use HasUuids;

    protected $table = 'checklist_cliente_items';

    protected $fillable = [
        'cliente_id', 'clave_item', 'titulo', 'categoria',
        'fundamento_legal', 'completado', 'completado_por', 'completado_en',
    ];

    protected $casts = [
        'completado' => 'boolean',
        'completado_en' => 'datetime',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(ClienteContribuyente::class, 'cliente_id');
    }
}
