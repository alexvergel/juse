<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Imports\CompaniesImport;
use App\Imports\SelectedWorksheetImport;
use App\Models\Company;
use App\Services\AdminNotificationService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;

class ListCompanies extends ListRecords
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('importExcel')
                ->label('Importar Excel')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Importar empresas')
                ->modalDescription('En archivos con varias hojas, se procesará «Empresa» o «Empresas». Solo se aplicarán campos reconocidos; los campos omitidos conservarán sus datos.')
                ->modalSubmitActionLabel('Importar')
                ->authorize('create', Company::class)
                ->schema([
                    FileUpload::make('file')
                        ->label('Archivo Excel')
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                        ->rules(['extensions:xlsx'])
                        ->maxSize(20480)
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data, AdminNotificationService $adminNotifications): void {
                    $file = $data['file'];

                    if (! $file instanceof TemporaryUploadedFile) {
                        throw new RuntimeException('No se pudo leer el archivo Excel cargado.');
                    }

                    $import = new CompaniesImport;

                    try {
                        $adminNotifications->withoutRecordNotifications(function () use ($file, $import): void {
                            DB::transaction(function () use ($file, $import): void {
                                $filePath = $file->getRealPath();

                                if (! \is_string($filePath)) {
                                    throw new RuntimeException('No se pudo leer el archivo Excel cargado.');
                                }

                                Excel::import(
                                    SelectedWorksheetImport::forWorkbook(
                                        $filePath,
                                        ['Empresa', 'Empresas'],
                                        'empresas',
                                        $import,
                                        static function (int $worksheetIndex) use ($filePath, $import): void {
                                            $import->configureForWorksheet($filePath, $worksheetIndex);
                                        },
                                    ),
                                    $filePath,
                                );

                                if ($import->getProcessedRecords() === 0) {
                                    throw ValidationException::withMessages([
                                        'file' => 'El archivo no contiene empresas para importar.',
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
                    $skippedMessage = $skippedRecords === 0
                        ? ''
                        : ' '.$skippedRecords.' '.($skippedRecords === 1 ? 'fila omitida' : 'filas omitidas').' por no tener razón social ni RUC.';

                    Notification::make()
                        ->title('Importación completada')
                        ->body("{$import->getProcessedRecords()} empresas procesadas: {$import->getCreatedRecords()} nuevas y {$import->getUpdatedRecords()} actualizadas.{$skippedMessage}")
                        ->success()
                        ->send();

                    $adminNotifications->notifyAdministrators(
                        'Importación de empresas completada',
                        "{$import->getProcessedRecords()} empresas procesadas: {$import->getCreatedRecords()} nuevas y {$import->getUpdatedRecords()} actualizadas.",
                    );
                }),
        ];
    }
}
