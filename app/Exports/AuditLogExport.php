<?php

namespace App\Exports;

use App\Models\User;
use App\Services\AuditLogFormatter;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Spatie\Activitylog\Models\Activity;
use UnexpectedValueException;

class AuditLogExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(private Builder $query) {}

    public function query(): Builder
    {
        return $this->query;
    }

    public function headings(): array
    {
        return ['Fecha', 'Usuario', 'Acción', 'Registro', 'Detalle'];
    }

    public function map(mixed $row): array
    {
        if (! $row instanceof Activity) {
            throw new UnexpectedValueException('La exportación recibió un registro de auditoría inválido.');
        }

        return [
            $row->created_at?->format('d/m/Y H:i:s') ?? '',
            $row->causer instanceof User
                ? "{$row->causer->first_names} {$row->causer->paternal_surname}"
                : 'Sistema',
            AuditLogFormatter::actionLabel($row->event),
            AuditLogFormatter::subjectTypeLabel($row->subject_type),
            AuditLogFormatter::detail($row->description, $row->event),
        ];
    }
}
