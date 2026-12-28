<?php

namespace App\Filament\Resources\Valuations;

use App\Filament\Resources\Valuations\Pages\CreateValuation;
use App\Filament\Resources\Valuations\Pages\ListValuations;
use App\Filament\Resources\Valuations\Pages\ViewValuation;
use App\Filament\Resources\Valuations\Schemas\ValuationForm;
use App\Filament\Resources\Valuations\Schemas\ValuationInfolist;
use App\Filament\Resources\Valuations\Tables\ValuationsTable;
use App\Models\User;
use App\Models\Valuation;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ValuationResource extends Resource
{
    protected static ?string $model = Valuation::class;

    protected static ?string $slug = 'valorizaciones';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $navigationLabel = 'Valorizaciones';

    protected static string|\UnitEnum|null $navigationGroup = 'Cotización';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'valorización';

    protected static ?string $pluralModelLabel = 'valorizaciones';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['company', 'creator']);
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        $query->visibleTo($user);

        $companyId = request()->integer('empresa');

        if ($companyId > 0) {
            $query->where('valuations.company_id', $companyId);
        }

        return $query;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return ValuationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ValuationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ValuationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListValuations::route('/'),
            'create' => CreateValuation::route('/crear'),
            'view' => ViewValuation::route('/{record}'),
        ];
    }
}
