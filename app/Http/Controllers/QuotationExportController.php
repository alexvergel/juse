<?php

namespace App\Http\Controllers;

use App\Exports\QuotationExport;
use App\Exports\ValuationExport;
use App\Models\CompanyFormat;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Valuation;
use App\Services\Formats\QuotationTemplate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class QuotationExportController extends Controller
{
    public function quotationPdf(Quotation $quotation): Response
    {
        $quotation = $this->findQuotation($quotation);
        $valuation = $quotation->valuation;
        $isPen = $quotation->currency === 'PEN';

        return Pdf::loadView('exports.quotation-pdf', [
            'quotation' => $quotation,
            'valuation' => $valuation,
            'items' => $valuation->items,
            'issuerLogo' => $this->issuerLogoDataUri($quotation),
            'currency' => $quotation->currency,
            'subtotal' => $isPen ? $valuation->subtotal_pen : $valuation->subtotal_usd,
            'tax' => $isPen ? $valuation->tax_pen : $valuation->tax_usd,
            'total' => $isPen ? $valuation->total_pen : $valuation->total_usd,
        ])->setPaper('a4')->download($this->filename('cotizacion', $quotation->quotation_number));
    }

    public function quotationExcel(Quotation $quotation): BinaryFileResponse
    {
        $quotation = $this->findQuotation($quotation);

        $format = CompanyFormat::where('company_id', $quotation->company_id)->where('type', 'quotation')->first();
        if ($format) {
            $source = Storage::disk('local')->path($format->path.'.xlsx');
            abort_unless(is_file($source), 409, 'No se encuentra el formato de la empresa. Solicita a Marketing que lo vuelva a subir.');
            $output = tempnam(sys_get_temp_dir(), 'junova-quotation-');
            try {
                app(QuotationTemplate::class)->write($quotation, $source, $format->layout, $output, $format->field_map);

                return response()->download($output, $this->filename('cotizacion', $quotation->quotation_number, 'xlsx'), [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ])->deleteFileAfterSend();
            } catch (\Throwable $error) {
                @unlink($output);
                report($error);
                abort(409, 'No se pudo completar el formato. Solicita a Marketing que revise la plantilla de cotización.');
            }
        }

        return Excel::download(
            new QuotationExport($quotation),
            $this->filename('cotizacion', $quotation->quotation_number, 'xlsx'),
        );
    }

    public function valuationExcel(Valuation $valuation): BinaryFileResponse
    {
        $valuation = $this->findValuation($valuation);

        return Excel::download(
            new ValuationExport($valuation),
            $this->filename('valorizacion', (string) $valuation->getKey(), 'xlsx'),
        );
    }

    private function findQuotation(Quotation $quotation): Quotation
    {
        $user = request()->user();

        abort_unless($user instanceof User, 403);

        $quotation = Quotation::query()
            ->with(['valuation.items'])
            ->visibleTo($user)
            ->findOrFail($quotation->getKey());

        Gate::forUser($user)->authorize('view', $quotation);

        return $quotation;
    }

    private function findValuation(Valuation $valuation): Valuation
    {
        $user = request()->user();

        abort_unless($user instanceof User, 403);

        $valuation = Valuation::query()
            ->with(['company', 'items'])
            ->visibleTo($user)
            ->findOrFail($valuation->getKey());

        Gate::forUser($user)->authorize('view', $valuation);

        return $valuation;
    }

    private function filename(string $prefix, string $identifier, string $extension = 'pdf'): string
    {
        $safeIdentifier = preg_replace('/[^A-Za-z0-9._-]/', '-', $identifier);

        return $prefix.'-'.$safeIdentifier.'.'.$extension;
    }

    private function issuerLogoDataUri(Quotation $quotation): ?string
    {
        if (! filled($quotation->issuer_logo_path)) {
            return null;
        }

        $disk = Storage::disk('public');
        $path = $quotation->issuer_logo_path;

        if (! $disk->exists($path)) {
            return null;
        }

        $mimeType = $disk->mimeType($path);

        if (! in_array($mimeType, ['image/jpeg', 'image/png'], true)) {
            return null;
        }

        return 'data:'.$mimeType.';base64,'.base64_encode($disk->get($path));
    }
}
