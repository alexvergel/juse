<?php

namespace App\Filament\Pages;

use App\Models\Company;
use App\Models\Quotation;
use App\Models\User;
use App\Models\WorkspaceRecord as Record;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Validation\Rule;

class WorkspaceForm
{
    public static function fields(Company $company, string $kind, ?Record $item): array
    {
        $marketing = isset(Record::MARKETING[$kind]);
        $states = Record::STATES[$kind];
        $people = User::query()->where('is_approved', true)
            ->where(fn ($q) => $q->whereKey(auth()->id())
                ->orWhereHas('companyMemberships', fn ($query) => $query->where('company_id', $company->id)->where('is_active', true))
                ->orWhereHas('roles', fn ($query) => $query->whereHas('area.companies', fn ($q) => $q->whereKey($company->id))))
            ->orderBy('first_names')->get(['id', 'first_names', 'paternal_surname'])->pluck('name', 'id')->all();

        $fields = [
            TextInput::make('title')->label(match ($kind) {
                'lead' => 'Prospecto o negocio', 'ticket' => 'Asunto', 'asset' => 'Equipo y modelo',
                'backup' => 'Sistema o conjunto de datos', default => 'Nombre',
            })->required()->maxLength(180)->columnSpanFull(),
            Select::make('status')->label($kind === 'lead' ? 'Etapa' : 'Estado')->required()
                ->options($states)->in(array_keys($states))->default(array_key_first($states))->live(),
            Select::make('owner_id')->label($kind === 'asset' ? 'Empleado asignado' : 'Responsable')
                ->options($people)->in(array_keys($people))->searchable()
                ->required(fn (Get $get) => $kind === 'asset' && $get('status') === 'assigned')
                ->default($kind === 'asset' ? null : auth()->id()),
        ];

        if ($marketing) {
            $fields[] = TextInput::make('segment')->label('Segmento')->maxLength(80)->placeholder('Ej. Minería');
            $fields[] = TextInput::make('amount')->label($kind === 'lead' ? 'Valor estimado' : 'Presupuesto')
                ->prefix('S/')->numeric()->minValue(0)->maxValue(999999999999.99)->step(0.01);
        }
        if ($kind === 'lead') {
            $fields[] = TextInput::make('contact')->label('Contacto, correo o teléfono')->maxLength(255);
            if (auth()->user()->hasCompanyPermission($company, 'clients.view')) {
                $clients = $company->clients()->newestRegistrations()->with('masterClient:id,legal_name')->get()
                    ->pluck('masterClient.legal_name', 'id')->filter()->all();
                $fields[] = Select::make('company_client_id')->label('Cliente de cartera')->options($clients)
                    ->in(array_keys($clients))->searchable();
            }
            if (auth()->user()->hasCompanyPermission($company, 'valuations.view')) {
                $quotes = Quotation::query()->visibleTo(auth()->user())->where('company_id', $company->id)
                    ->latest('issued_at')->pluck('quotation_number', 'id')->all();
                $fields[] = Select::make('quotation_id')->label('Cotización')->options($quotes)->in(array_keys($quotes))->searchable();
            }
        }
        if (in_array($kind, ['lead', 'ticket'], true)) {
            $links = Record::where('company_id', $company->id)
                ->whereIn('kind', $marketing ? ['campaign'] : ['asset', 'service', 'license', 'backup'])
                ->orderBy('title')->get()->mapWithKeys(fn ($r) => [$r->id => $r->title.($r->code ? ' · '.$r->code : '')])->all();
            $fields[] = Select::make('related_id')->label($marketing ? 'Campaña de origen' : 'Equipo o recurso afectado')
                ->options($links)->in(array_keys($links))->searchable();
        }
        if ($kind === 'ticket') {
            $fields[] = Select::make('priority')->label('Prioridad')->options(Record::PRIORITIES)
                ->in(array_keys(Record::PRIORITIES))->required()->default('normal');
            $fields[] = TextInput::make('contact')->label('Solicitante')->maxLength(255);
        }
        if (in_array($kind, ['asset', 'license'], true)) {
            $fields[] = TextInput::make('code')->label($kind === 'asset' ? 'Código de inventario' : 'Referencia de licencia')
                ->helperText($kind === 'license' ? 'Usa una referencia interna. No incluyas la clave de activación.' : null)
                ->required()->maxLength(80)->rule(Rule::unique('workspace_records', 'code')
                ->where('company_id', $company->id)->where('kind', $kind)->ignore($item?->id));
        }
        if (in_array($kind, ['campaign', 'backup'], true)) {
            $fields[] = DatePicker::make('starts_on')->label($marketing ? 'Inicio de campaña' : 'Fecha de la copia')->required();
        }
        $date = DatePicker::make('due_on')->label(Record::DATES[$kind])->required(in_array($kind, ['campaign', 'license'], true));
        if (in_array($kind, ['campaign', 'backup'], true)) {
            $date->afterOrEqual('starts_on');
        }
        $fields[] = $date;
        $fields[] = Textarea::make('details')->label('Descripción')->rows(3)->maxLength(3000)->columnSpanFull();
        if ($item) {
            $fields[] = Textarea::make('note')->label($marketing ? 'Comunicación o siguiente paso' : 'Novedad o solución')
                ->required(fn (Get $get) => $get('status') !== $item->status && in_array($get('status'), ['lost', 'resolved', 'closed'], true))
                ->maxLength(2000)->columnSpanFull();
        }

        return $fields;
    }
}
