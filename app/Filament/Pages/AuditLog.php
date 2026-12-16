<?php

namespace App\Filament\Pages;

use App\Exports\AuditLogExport;
use App\Models\User;
use App\Services\AuditLogFormatter;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AuditLog extends Page
{
    protected static ?string $slug = 'auditoria';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Auditoría';

    protected static string|\UnitEnum|null $navigationGroup = 'Accesos';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Auditoría del sistema';

    protected string $view = 'filament.pages.audit-log';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?string $actor = null;

    public ?string $subjectType = null;

    public ?string $event = null;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    protected function getViewData(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        $activities = $this->displayActivitiesQuery()->paginate(25);

        $subjectTypes = Activity::query()
            ->distinct('subject_type')
            ->pluck('subject_type')
            ->filter()
            ->mapWithKeys(fn (string $type): array => [
                $type => AuditLogFormatter::subjectTypeLabel($type),
            ])
            ->all();

        $events = Activity::query()
            ->distinct('event')
            ->pluck('event')
            ->filter()
            ->mapWithKeys(fn (string $event): array => [
                $event => AuditLogFormatter::eventFilterLabel($event),
            ])
            ->all();

        return [
            'activities' => $activities,
            'subjectTypes' => $subjectTypes,
            'events' => $events,
        ];
    }

    public function export(): BinaryFileResponse
    {
        abort_unless(static::canAccess(), 403);

        return Excel::download(
            new AuditLogExport($this->queryForFilters(
                $this->validate($this->filterRules(), $this->filterMessages()),
            )),
            'auditoria.xlsx',
        );
    }

    public function updated(string $property): void
    {
        if (array_key_exists($property, $this->filterRules())) {
            $this->validateOnly($property, $this->filterRules(), $this->filterMessages());
        }
    }

    /**
     * @return array{
     *     dateFrom: list<string>,
     *     dateTo: list<string>,
     *     actor: list<string>,
     *     subjectType: list<string>,
     *     event: list<string>
     * }
     */
    private function filterRules(): array
    {
        return [
            'dateFrom' => ['nullable', 'date'],
            'dateTo' => ['nullable', 'date'],
            'actor' => ['nullable', 'string', 'max:255'],
            'subjectType' => ['nullable', 'string', 'max:255'],
            'event' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function filterMessages(): array
    {
        return [
            'dateFrom.date' => 'Ingresa una fecha inicial válida.',
            'dateTo.date' => 'Ingresa una fecha final válida.',
            'actor.max' => 'El usuario no puede superar los 255 caracteres.',
        ];
    }

    private function displayActivitiesQuery(): Builder
    {
        $validator = Validator::make($this->filterData(), $this->filterRules(), $this->filterMessages());

        if ($validator->fails()) {
            return Activity::query()->whereRaw('1 = 0');
        }

        return $this->queryForFilters($validator->validated());
    }

    /**
     * @return array{
     *     dateFrom: ?string,
     *     dateTo: ?string,
     *     actor: ?string,
     *     subjectType: ?string,
     *     event: ?string
     * }
     */
    private function filterData(): array
    {
        return [
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
            'actor' => $this->actor,
            'subjectType' => $this->subjectType,
            'event' => $this->event,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function queryForFilters(array $filters): Builder
    {

        $query = Activity::query()
            ->with('causer')
            ->latest('created_at')
            ->latest('id');

        if (filled($filters['dateFrom'])) {
            $query->whereDate('created_at', '>=', $filters['dateFrom']);
        }

        if (filled($filters['dateTo'])) {
            $query->whereDate('created_at', '<=', $filters['dateTo']);
        }

        if (filled($filters['actor'])) {
            $actor = $filters['actor'];

            $query->whereHas('causer', function (Builder $query) use ($actor): void {
                $query->where('first_names', 'like', "%{$actor}%")
                    ->orWhere('paternal_surname', 'like', "%{$actor}%")
                    ->orWhere('email', 'like', "%{$actor}%");
            });
        }

        if (filled($filters['subjectType'])) {
            $query->where('subject_type', $filters['subjectType']);
        }

        if (filled($filters['event'])) {
            $query->where('event', $filters['event']);
        }

        return $query;
    }
}
