<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyFormat extends Model
{
    public const TYPES = [
        'quotation' => 'Cotización',
        'purchase' => 'Requerimiento y orden de compra',
        'warehouse' => 'Salida e ingreso de almacén',
    ];

    protected $casts = ['field_map' => 'array'];

    protected $guarded = ['id'];
}
