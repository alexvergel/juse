<?php

namespace App\Filament\Resources;

use App\Models\Company;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

class CommercialFilters
{
    /** @return list<Filter|SelectFilter> */
    public static function make(string $model, string $date): array
    {
        return [
            SelectFilter::make('company_id')
                ->label('Empresa')
                ->searchable()
                ->options(fn () => Company::query()
                    ->whereIn('id', $model::query()->visibleTo(Filament::auth()->user())->select('company_id'))
                    ->orderBy('legal_name')->pluck('legal_name', 'id')),
            SelectFilter::make('created_by')
                ->label('Registrado por')
                ->searchable()
                ->options(fn () => User::query()
                    ->whereIn('id', $model::query()->visibleTo(Filament::auth()->user())->select('created_by'))
                    ->orderBy('first_names')->get(['id', 'first_names', 'paternal_surname', 'maternal_surname'])->pluck('name', 'id')),
            Filter::make('period')
                ->label('Periodo')
                ->schema([
                    DatePicker::make('from')->label('Desde'),
                    DatePicker::make('until')->label('Hasta')->afterOrEqual('from'),
                ])
                ->query(function (Builder $query, array $data) use ($date): Builder {
                    return $query
                        ->when($data['from'], fn (Builder $q, $from) => $q->whereDate($date, '>=', $from))
                        ->when($data['until'], fn (Builder $q, $until) => $q->whereDate($date, '<=', $until));
                })
                ->indicateUsing(function (array $data): array {
                    $labels = [];
                    foreach (['from' => 'Desde', 'until' => 'Hasta'] as $key => $label) {
                        if ($data[$key]) {
                            $labels[$key] = $label.' '.implode('/', array_reverse(explode('-', $data[$key])));
                        }
                    }

                    return $labels;
                }),
        ];
    }
}
