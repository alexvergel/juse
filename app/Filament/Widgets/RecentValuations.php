<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\User;
use App\Models\Valuation;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentValuations extends TableWidget
{
    protected int|string|array $columnSpan = ['default' => 12, 'xl' => 8];

    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->can('viewAny', Valuation::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ValuationResource::getEloquentQuery()
                ->with('client')
                ->latest('valued_at')
                ->limit(6))
            ->columns([
                TextColumn::make('company.legal_name')
                    ->label('Empresa')
                    ->limit(28),
                TextColumn::make('client_name')
                    ->label('Destinatario')
                    ->limit(28),
                TextColumn::make('valued_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y'),
                TextColumn::make('total_pen')
                    ->label('Total PEN')
                    ->money('PEN'),
            ])
            ->recordUrl(fn (Valuation $record): string => ValuationResource::getUrl('view', ['record' => $record]))
            ->defaultSort('valued_at', 'desc')
            ->paginated(false)
            ->striped()
            ->emptyStateHeading('Aún no hay valorizaciones')
            ->emptyStateDescription('Cuando registres una, aparecerá aquí.');
    }
}
