<?php

namespace Tests\Feature\Console\Commands;

use App\Models\Company;
use App\Services\CompanyLogoProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConvertCompanyLogosToWebpTest extends TestCase
{
    use RefreshDatabase;

    public function test_converts_legacy_company_logos_and_removes_unreferenced_originals(): void
    {
        Storage::fake('public');
        $legacyPath = 'company-logos/legacy-logo.png';
        Storage::disk('public')->put($legacyPath, $this->createPngContents());
        $company = Company::query()->create([
            'legal_name' => 'Empresa con logo antiguo',
            'logo_path' => $legacyPath,
        ]);

        $this->artisan('app:convert-company-logos-to-webp')
            ->assertExitCode(0);

        $company->refresh();
        $logoPath = $company->getAttribute('logo_path');

        $this->assertIsString($logoPath);
        $this->assertSame('company-logos/legacy-logo.webp', $logoPath);
        $this->assertSame('webp', pathinfo($logoPath, PATHINFO_EXTENSION));
        $this->assertSame('#B41928', $company->getAttribute('primary_color'));
        $this->assertNull($company->getAttribute('secondary_color'));
        Storage::disk('public')->assertExists($logoPath);
        Storage::disk('public')->assertMissing($legacyPath);
    }

    public function test_stores_same_named_logos_without_overwriting_existing_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('company-logos/logo.webp', 'existing logo');

        $logoPath = (new CompanyLogoProcessor)->storeWebp(
            $this->createPngContents(),
            'company-logos',
            'logo.png',
        );

        $this->assertSame('company-logos/logo-2.webp', $logoPath);
        $this->assertSame('existing logo', Storage::disk('public')->get('company-logos/logo.webp'));
        Storage::disk('public')->assertExists($logoPath);
    }

    public function test_suggests_hex_colors_for_existing_webp_logos_with_legacy_color_names(): void
    {
        Storage::fake('public');
        $logoPath = (new CompanyLogoProcessor)->storeWebp($this->createPngContents());
        $company = Company::query()->create([
            'legal_name' => 'Empresa con colores antiguos',
            'logo_path' => $logoPath,
            'primary_color' => 'naranja',
            'secondary_color' => 'azul',
        ]);

        $this->artisan('app:convert-company-logos-to-webp')
            ->assertExitCode(0);

        $company->refresh();

        $this->assertSame($logoPath, $company->getAttribute('logo_path'));
        $this->assertSame('#B41A27', $company->getAttribute('primary_color'));
        $this->assertNull($company->getAttribute('secondary_color'));
    }

    public function test_dry_run_does_not_change_legacy_company_logos(): void
    {
        Storage::fake('public');
        $legacyPath = 'company-logos/legacy-logo.png';
        Storage::disk('public')->put($legacyPath, $this->createPngContents());
        $company = Company::query()->create([
            'legal_name' => 'Empresa con logo antiguo',
            'logo_path' => $legacyPath,
        ]);

        $this->artisan('app:convert-company-logos-to-webp', ['--dry-run' => true])
            ->assertExitCode(0);

        $this->assertSame($legacyPath, $company->fresh()->getAttribute('logo_path'));
        Storage::disk('public')->assertExists($legacyPath);
    }

    private function createPngContents(): string
    {
        $image = imagecreatetruecolor(40, 40);
        $color = imagecolorallocate($image, 180, 25, 40);
        imagefill($image, 0, 0, $color);
        ob_start();
        imagepng($image);
        $contents = ob_get_clean();

        if (! \is_string($contents)) {
            $this->fail('Could not create the PNG test image.');
        }

        return $contents;
    }
}
