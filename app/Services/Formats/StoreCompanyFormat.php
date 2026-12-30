<?php

namespace App\Services\Formats;

use App\Models\Company;
use App\Models\CompanyFormat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class StoreCompanyFormat
{
    public function __construct(private Workbook $workbook, private QuotationTemplate $quotation) {}

    public function save(Company $company, string $type, string $file, string $name, ?int $userId, ?string $expected = null): CompanyFormat
    {
        if (! isset(CompanyFormat::TYPES[$type]) || strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'xlsx' || filesize($file) > 5 * 1024 * 1024) {
            Workbook::invalid('Selecciona un archivo .xlsx de hasta 5 MB.');
        }
        $disk = Storage::disk('local');
        $path = 'company-formats/'.$company->id.'/'.Str::uuid();
        try {
            if (! $disk->put($path.'.xlsx', file_get_contents($file))) {
                throw new \RuntimeException('No se guardó el archivo.');
            }
            $book = $this->workbook->prepare($disk->path($path.'.xlsx'));
            $mapping = $type === 'quotation' ? $this->quotation->detect($book->getActiveSheet(), $company) : null;
            $layout = $mapping['mode'] ?? null;
            if (! $disk->put($path.'.html', $this->workbook->preview($book))) {
                throw new \RuntimeException('No se guardó la vista previa.');
            }
            $saved = DB::transaction(function () use ($company, $type, $name, $path, $layout, $mapping, $userId, $expected) {
                Company::whereKey($company->id)->lockForUpdate()->firstOrFail();
                $format = CompanyFormat::firstOrNew(['company_id' => $company->id, 'type' => $type]);
                if ($format->path !== $expected) {
                    Workbook::invalid('Otra persona actualizó el formato. Vuelve a abrirlo antes de reemplazarlo.');
                }
                $format->fill(['filename' => Str::limit(basename($name), 240, ''), 'path' => $path, 'uploaded_by' => $userId, 'layout' => $layout, 'field_map' => $mapping])->save();

                return $format;
            });
        } catch (Throwable $error) {
            $disk->delete([$path.'.xlsx', $path.'.html']);
            if ($error instanceof ValidationException) {
                throw $error;
            }
            report($error);
            Workbook::invalid('No se pudo procesar el libro. Comprueba que se abra en Excel y que no esté protegido con contraseña.');
        } finally {
            if (isset($book)) {
                $book->disconnectWorksheets();
            }
        }
        if ($expected) {
            $disk->delete([$expected.'.xlsx', $expected.'.html']);
        }

        return $saved;
    }
}
