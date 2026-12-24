<?php

namespace App\Filament\Resources\MasterClients\Pages;

use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Imports\MasterClientsImport;
use App\Imports\SelectedWorksheetImport;
use App\Models\CompanyClient;
use App\Models\MasterClient;
use App\Models\User;
use App\Services\AdminNotificationService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;

class ListMasterClients extends ListRecords
{
    protected static string $resource = MasterClientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('assignClients')
                ->label('Asignación clientes')
                ->icon(Heroicon::OutlinedUserPlus)
                ->url(MasterClientResource::getUrl('assign'))
                ->visible(fn (): bool => Filament::auth()->user()?->can('create', CompanyClient::class) ?? false),
            CreateAction::make()
                ->label('Registrar cliente'),
            Action::make('importExcel')
                ->label('Importar Excel')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Importar clientes')
                ->modalDescription('Los registros se agregarán al catálogo y podrán vincularse a una empresa después.')
                ->modalSubmitActionLabel('Importar')
                ->visible(fn (): bool => self::canImportClients())
                ->schema([
                    FileUpload::make('file')
                        ->label('Archivo Excel')
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                        ->rules(['extensions:xlsx'])
                        ->maxSize(20480)
                        ->storeFiles(false)
                        ->helperText('En archivos con varias hojas, se procesará «Cliente» o «Clientes». Solo se aplicarán campos reconocidos; los campos omitidos conservarán sus datos.')
                        ->required(),
                ])
                ->action(function (array $data, AdminNotificationService $adminNotifications): void {
                    $user = Filament::auth()->user();

                    if (! $user instanceof User) {
                        abort(403);
                    }

                    $file = $data['file'];

                    if (! $file instanceof TemporaryUploadedFile) {
                        throw new RuntimeException('No se pudo leer el archivo Excel cargado.');
                    }

                    $import = new MasterClientsImport($user);

                    try {
                        $adminNotifications->withoutRecordNotifications(function () use ($file, $import): void {
                            DB::transaction(function () use ($file, $import): void {
                                $filePath = $file->getRealPath();

                                if (! is_string($filePath)) {
                                    throw new RuntimeException('No se pudo leer el archivo Excel cargado.');
                                }

                                Excel::import(
                                    SelectedWorksheetImport::forWorkbook(
                                        $filePath,
                                        ['Cliente', 'Clientes'],
                                        'clientes',
                                        $import,
                                        static function (int $worksheetIndex) use ($filePath, $import): void {
                                            $import->configureForWorksheet($filePath, $worksheetIndex);
                                        },
                                    ),
                                    $filePath,
                                );

                                if ($import->getProcessedRecords() === 0) {
                                    throw ValidationException::withMessages([
                                        'file' => 'El archivo no contiene clientes para importar.',
                                    ]);
                                }
                            });
                        });
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->title('No se pudo importar el archivo')
                            ->body(collect($exception->errors())->flatten()->first() ?? 'Revisa el contenido del Excel.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $skippedRecords = $import->getSkippedRecords();
                    $skippedOptionalValues = $import->getSkippedOptionalValues();
                    $processedRecords = $import->getProcessedRecords();
                    $createdRecords = $import->getCreatedRecords();
                    $updatedRecords = $import->getUpdatedRecords();
                    $processedLabel = $processedRecords === 1 ? 'cliente procesado' : 'clientes procesados';
                    $createdLabel = $createdRecords === 1 ? 'nuevo' : 'nuevos';
                    $updatedLabel = $updatedRecords === 1 ? 'actualizado' : 'actualizados';
                    $body = "{$processedRecords} {$processedLabel}: {$createdRecords} {$createdLabel} y {$updatedRecords} {$updatedLabel}.";

                    if ($skippedRecords > 0) {
                        $skippedRecordLabel = $skippedRecords === 1 ? 'fila omitida' : 'filas omitidas';
                        $body .= " {$skippedRecords} {$skippedRecordLabel} por falta de datos de identificación o nombre para crear el cliente.";
                    }

                    $optionalFieldLabels = [
                        'tax_id' => 'RUC',
                        'dni' => 'DNI',
                        'fiscal_address' => 'domicilio fiscal',
                        'phone' => 'celular',
                        'email' => 'correo',
                        'employee_count' => 'número de trabajadores',
                        'contact_person_dni' => 'DNI del encargado',
                        'record_date' => 'fecha',
                    ];
                    $skippedOptionalFields = [];

                    foreach ($optionalFieldLabels as $attribute => $label) {
                        if (isset($skippedOptionalValues[$attribute])) {
                            $skippedOptionalFields[] = $label.': '.$skippedOptionalValues[$attribute];
                        }
                    }

                    if ($skippedOptionalFields !== []) {
                        $body .= ' Se omitieron valores no válidos en campos opcionales: '.implode(', ', $skippedOptionalFields).'.';
                    }

                    $sensitiveFieldsOmitted = $import->hasSensitiveFieldsOmitted();

                    if ($sensitiveFieldsOmitted) {
                        $body .= ' Se ignoraron las contraseñas de correo porque tu rol no puede administrarlas.';
                    }

                    $notification = Notification::make()
                        ->title('Importación completada')
                        ->body($body);

                    if ($skippedRecords > 0 || $skippedOptionalFields !== [] || $sensitiveFieldsOmitted) {
                        $notification->warning();
                    } else {
                        $notification->success();
                    }

                    $notification->send();

                    $adminNotifications->notifyAdministrators(
                        'Importación de clientes completada',
                        $body,
                    );
                }),
        ];
    }

    private static function canImportClients(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && $user->can('create', MasterClient::class)
            && $user->accessibleCompanies(['clients.manage'])->exists();
    }
}
