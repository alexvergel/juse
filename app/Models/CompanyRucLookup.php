<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'tax_id',
    'main_data',
    'establishments',
    'representatives',
    'establishments_error',
    'representatives_error',
    'fetched_at',
])]
class CompanyRucLookup extends Model
{
    protected function casts(): array
    {
        return [
            'main_data' => 'array',
            'establishments' => 'array',
            'representatives' => 'array',
            'fetched_at' => 'datetime',
        ];
    }
}
