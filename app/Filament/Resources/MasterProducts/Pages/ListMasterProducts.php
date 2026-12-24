<?php

namespace App\Filament\Resources\MasterProducts\Pages;

use App\Filament\Resources\MasterProducts\MasterProductResource;
use App\Filament\Widgets\MasterProductRubrosOverview;
use App\Imports\MasterProductsImport;
use App\Models\MasterProduct;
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

class ListMasterProducts extends ListRecords
{
    protected static string $resource = MasterProductResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            MasterProductRubrosOverview::class,
        ];
    }

    public function getWidgetData(): array
    {
        return [
            'currentFilters' => $this->tableFilters ?? [],
            'currentSearch' => $this->tableSearch,
            'currentSort' => $this->tableSort,
            'currentGrouping' => $this->tableGrouping,
            'currentTab' => $this->activeTab,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('importExcel')
                ->label('Importar Excel')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Importar catálogo maestro')
                ->modalDescription('Se importará el catálogo maestro completo, sin asignarlo a una empresa. Los productos sin rubro en el archivo se clasificarán como Ferretería. Los precios se guardarán en soles (PEN).')
                ->modalSubmitActionLabel('Importar')
                ->authorize('create', MasterProduct::class)
                ->schema([
                    FileUpload::make('file')
                        ->label('Archivo Excel')
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                        ->rules(['extensions:xlsx'])
                        ->maxSize(20480)
                        ->storeFiles(false)
                        ->helperText('Sube un archivo .xlsx con las columnas FAMILIA, SUBFAMILIA, TIPO, CODIGO, UNIDAD, DESCRIPCION, PRECIO y PESO. RUBRO es opcional; si falta, se usará Ferretería. PRECIO se guardará en soles (PEN).')
                        ->required(),
                ])
                ->action(function (array $data, AdminNotificationService $adminNotifications): void {
                    $file = $data['file'];

                    if (! $file instanceof TemporaryUploadedFile) {
                        throw new RuntimeException('No se pudo leer el archivo Excel cargado.');
                    }

                    $import = new MasterProductsImport;

                    try {
                        $adminNotifications->withoutRecordNotifications(function () use ($file, $import): void {
                            DB::transaction(function () use ($file, $import): void {
                                $filePath = $file->getRealPath();

                                if (! is_string($filePath)) {
                                    throw new RuntimeException('No se pudo leer el archivo Excel cargado.');
                                }

                                Excel::import($import, $filePath);

                                if ($import->getProcessedRecords() === 0) {
                                    throw ValidationException::withMessages([
                                        'file' => 'El archivo no contiene productos para importar.',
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

                    $body = "{$import->getProcessedRecords()} productos procesados: {$import->getCreatedRecords()} nuevos y {$import->getUpdatedRecords()} actualizados. Precios guardados en el catálogo maestro en PEN.";

                    Notification::make()
                        ->title('Importación completada')
                        ->body($body)
                        ->success()
                        ->send();

                    $adminNotifications->notifyAdministrators(
                        'Importación de productos completada',
                        $body,
                    );
                }),
        ];
    }
}
