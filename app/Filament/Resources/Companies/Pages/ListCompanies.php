<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Imports\CompaniesImport;
use App\Models\Company;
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
                ->modalDescription('La ID se genera automáticamente a partir de las iniciales de la razón social. El estado ACTIVO se guarda como Activo; los demás estados se guardan como De baja.')
                ->modalSubmitActionLabel('Importar')
                ->authorize('create', Company::class)
                ->schema([
                    FileUpload::make('file')
                        ->label('Archivo Excel')
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                        ->rules(['extensions:xlsx'])
                        ->maxSize(20480)
                        ->storeFiles(false)
                        ->helperText('Se requieren ESTADO, RAZÓN SOCIAL, RUC, LOCAL ALQUILADO, CELULAR, CORREO y ENCARGADO DE VENTAS. El ID_EMPRESA del archivo no se usa.')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $file = $data['file'];

                    if (! $file instanceof TemporaryUploadedFile) {
                        throw new RuntimeException('No se pudo leer el archivo Excel cargado.');
                    }

                    $import = new CompaniesImport;

                    try {
                        DB::transaction(function () use ($file, $import): void {
                            $filePath = $file->getRealPath();

                            if (! \is_string($filePath)) {
                                throw new RuntimeException('No se pudo leer el archivo Excel cargado.');
                            }

                            Excel::import($import, $filePath);

                            if ($import->getProcessedRecords() === 0) {
                                throw ValidationException::withMessages([
                                    'file' => 'El archivo no contiene empresas para importar.',
                                ]);
                            }
                        });
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->title('No se pudo importar el archivo')
                            ->body(collect($exception->errors())->flatten()->first() ?? 'Revisa el contenido del Excel.')
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Importación completada')
                        ->body("{$import->getProcessedRecords()} empresas procesadas: {$import->getCreatedRecords()} nuevas y {$import->getUpdatedRecords()} actualizadas.")
                        ->success()
                        ->send();
                }),
        ];
    }
}
