<?php

namespace App\Models\Concerns;

use App\Models\CompanyClient;
use App\Models\MasterClient;
use Illuminate\Database\Eloquent\Builder;

trait OrdersRegistrations
{
    // Mayor que cualquier posición histórica (entero sin signo de 32 bits).
    private const NEW_REGISTRATION = 4294967296;

    public function scopeNewestRegistrations(Builder $query): Builder
    {
        // En las asignaciones importa el alta del cliente, no la fecha del vínculo.
        if ($this instanceof CompanyClient) {
            $client = MasterClient::query()->whereColumn('master_clients.id', 'company_clients.master_client_id');

            return $query
                ->orderByDesc((clone $client)->selectRaw('COALESCE(historical_position, '.self::NEW_REGISTRATION.')'))
                ->orderByDesc($client->select('created_at'))
                ->orderByDesc('company_clients.master_client_id')
                ->orderByDesc('company_clients.id');
        }

        // NULL = alta nueva, posiciones positivas = lista histórica, cero = sin coincidencia.
        return $query
            ->orderByRaw('COALESCE('.$query->qualifyColumn('historical_position').', '.self::NEW_REGISTRATION.') DESC')
            ->orderByDesc($query->qualifyColumn('created_at'))
            ->orderByDesc($query->qualifyColumn('id'));
    }
}
