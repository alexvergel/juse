<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Quotation;
use App\Services\CompanyLogoProcessor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

#[Signature('app:convert-company-logos-to-webp {--dry-run : Mostrar los logos que se convertirían sin modificarlos}')]
#[Description('Convierte logos existentes a WebP y sugiere colores HEX desde ellos')]
class ConvertCompanyLogosToWebp extends Command
{
    public function handle(CompanyLogoProcessor $processor): int
    {
        $disk = Storage::disk('public');
        $converted = 0;
        $colorsSuggested = 0;
        $preserved = 0;
        $hasErrors = false;

        foreach (Company::query()->whereNotNull('logo_path')->where('logo_path', '<>', '')->cursor() as $company) {
            $originalPath = $company->getAttribute('logo_path');

            if (! \is_string($originalPath)) {
                continue;
            }

            $needsConversion = ! Str::endsWith(Str::lower($originalPath), '.webp');
            $primaryColor = $company->getAttribute('primary_color');
            $secondaryColor = $company->getAttribute('secondary_color');
            $hasLegacyPrimaryColor = $primaryColor !== null && ! $this->isValidHexColor($primaryColor);
            $hasLegacySecondaryColor = $secondaryColor !== null && ! $this->isValidHexColor($secondaryColor);
            $hasLegacyColors = $hasLegacyPrimaryColor || $hasLegacySecondaryColor;
            $needsColorSuggestions = $needsConversion || $hasLegacyColors;

            if (! $needsConversion && ! $needsColorSuggestions) {
                continue;
            }

            if (! $disk->exists($originalPath)) {
                $this->error("No se encontró el logotipo de la empresa {$company->getKey()}: {$originalPath}");
                $hasErrors = true;

                continue;
            }

            if ($this->option('dry-run')) {
                if ($needsConversion) {
                    $this->line("Se convertiría el logotipo de la empresa {$company->getKey()}: {$originalPath}");
                    $converted++;
                }

                if ($needsColorSuggestions) {
                    $this->line("Se sugerirían colores HEX para la empresa {$company->getKey()} desde su logotipo.");
                    $colorsSuggested++;
                }

                continue;
            }

            $imageContents = $disk->get($originalPath);
            $suggestedColors = $needsColorSuggestions
                ? $processor->suggestColors($imageContents)
                : null;
            $newPath = $needsConversion
                ? $processor->storeWebp($imageContents, 'company-logos', basename($originalPath))
                : $originalPath;
            $attributes = [];

            if ($needsConversion) {
                $attributes['logo_path'] = $newPath;
            }

            if (! $this->isValidHexColor($company->getAttribute('primary_color'))) {
                $attributes['primary_color'] = $suggestedColors['primary'];
            }

            if (! $this->isValidHexColor($company->getAttribute('secondary_color'))) {
                $attributes['secondary_color'] = $suggestedColors['secondary'];
            }

            try {
                if (! $company->update($attributes)) {
                    if ($needsConversion) {
                        $disk->delete($newPath);
                    }

                    $this->error("No se pudo actualizar la identidad visual de la empresa {$company->getKey()}.");
                    $hasErrors = true;

                    continue;
                }
            } catch (Throwable $exception) {
                if ($needsConversion) {
                    $disk->delete($newPath);
                }

                throw $exception;
            }

            if ($needsConversion) {
                $isReferencedByQuotation = Quotation::query()
                    ->where('issuer_logo_path', $originalPath)
                    ->exists();
                $isUsedByAnotherCompany = Company::query()
                    ->where('logo_path', $originalPath)
                    ->where('id', '<>', $company->getKey())
                    ->exists();

                if ($isReferencedByQuotation || $isUsedByAnotherCompany) {
                    $preserved++;
                } elseif (! $disk->delete($originalPath)) {
                    $this->warn("Se convirtió el logotipo, pero no se pudo eliminar el original: {$originalPath}");
                    $hasErrors = true;
                }
            }

            if ($needsConversion) {
                $this->line("Empresa {$company->getKey()}: {$originalPath} -> {$newPath}");
                $converted++;
            }

            if ($needsColorSuggestions) {
                $colorsSuggested++;
            }
        }

        $this->info($this->option('dry-run')
            ? "{$converted} logotipo(s) listos para convertir; {$colorsSuggested} empresa(s) con colores por sugerir."
            : "{$converted} logotipo(s) convertidos; colores sugeridos para {$colorsSuggested} empresa(s); {$preserved} original(es) conservado(s) por referencias.");

        return $hasErrors ? self::FAILURE : self::SUCCESS;
    }

    private function isValidHexColor(mixed $color): bool
    {
        return \is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/D', $color) === 1;
    }
}
