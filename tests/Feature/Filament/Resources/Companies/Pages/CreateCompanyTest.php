<?php

namespace Tests\Feature\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Models\Company;
use App\Models\User;
use App\Services\CompanyCodeGenerator;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CreateCompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_uploads_a_webp_logo_and_receives_color_suggestions(): void
    {
        Storage::fake('public');
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateCompany::class)
            ->fillForm(['legal_name' => 'Industrias Guerra'])
            ->callAction('visualIdentity', data: [
                'logo_path' => $this->createLogoUpload(),
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(CompanyResource::getUrl('index'));

        $company = Company::query()->where('legal_name', 'INDUSTRIAS GUERRA')->firstOrFail();
        $logoPath = $company->getAttribute('logo_path');

        $this->assertIsString($logoPath);
        $this->assertSame('webp', pathinfo($logoPath, PATHINFO_EXTENSION));
        $this->assertSame('logo.webp', basename($logoPath));
        $this->assertSame('#B41928', $company->getAttribute('primary_color'));
        $this->assertSame('#1E50AA', $company->getAttribute('secondary_color'));
        Storage::disk('public')->assertExists($logoPath);
    }

    public function test_super_admin_can_set_company_colors_as_hex_values(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateCompany::class)
            ->callAction('visualIdentity', data: [
                'primary_color' => '#123456',
                'secondary_color' => '#ABCDEF',
            ])
            ->fillForm([
                'legal_name' => 'Empresa con colores manuales',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('companies', [
            'legal_name' => 'EMPRESA CON COLORES MANUALES',
            'primary_color' => '#123456',
            'secondary_color' => '#ABCDEF',
        ]);
    }

    public function test_super_admin_can_select_de_baja_as_the_company_state(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateCompany::class)
            ->fillForm([
                'legal_name' => 'Empresa dada de baja',
                'is_active' => '0',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('companies', [
            'legal_name' => 'EMPRESA DADA DE BAJA',
            'is_active' => false,
        ]);
    }

    public function test_company_form_updates_the_company_code_while_typing_and_omits_legal_suffixes(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateCompany::class)
            ->set('data.legal_name', 'Servicios del Norte S.A.C.')
            ->assertSet('data.company_code', 'SN');
    }

    public function test_super_admin_can_select_a_legal_entity_type_without_adding_it_to_the_company_id(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateCompany::class)
            ->fillForm([
                'legal_name' => 'Servicios del Norte SAC',
                'legal_entity_type' => 'S.A.C.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('companies', [
            'legal_name' => 'SERVICIOS DEL NORTE S.A.C.',
            'company_code' => 'SN',
        ]);
    }

    public function test_super_admin_cannot_save_a_legal_name_over_255_characters_with_its_type(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');
        $legalName = str_repeat('A', 250);

        Livewire::test(CreateCompany::class)
            ->fillForm([
                'legal_name' => $legalName,
                'legal_entity_type' => 'S.A.C.',
            ])
            ->call('create')
            ->assertHasFormErrors(['legal_name']);

        $this->assertDatabaseMissing('companies', ['legal_name' => $legalName]);
    }

    #[DataProvider('legalEntitySuffixes')]
    public function test_company_code_omits_each_supported_legal_entity_suffix(string $suffix): void
    {
        $codeGenerator = app(CompanyCodeGenerator::class);

        $this->assertSame('SN', $codeGenerator->baseCode("Servicios del Norte {$suffix}"));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function legalEntitySuffixes(): array
    {
        return [
            'sociedad anonima' => ['S.A.'],
            'sociedad anonima cerrada' => ['S.A.C.'],
            'sociedad anonima abierta' => ['S.A.A.'],
            'sociedad de responsabilidad limitada' => ['S.R.L.'],
            'empresa individual de responsabilidad limitada' => ['E.I.R.L.'],
            'sociedad por acciones cerrada simplificada' => ['S.A.C.S.'],
            'sin puntos' => ['SAC'],
        ];
    }

    public function test_super_admin_cannot_save_a_ruc_that_does_not_have_eleven_digits(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateCompany::class)
            ->fillForm([
                'legal_name' => 'Empresa de prueba',
                'tax_id' => '1234567890',
            ])
            ->call('create')
            ->assertHasFormErrors(['tax_id' => 'regex']);

        $this->assertDatabaseMissing('companies', [
            'legal_name' => 'EMPRESA DE PRUEBA',
        ]);
    }

    public function test_super_admin_cannot_save_a_color_that_is_not_six_digit_hex(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateCompany::class)
            ->fillForm(['legal_name' => 'Empresa con color inválido'])
            ->callAction('visualIdentity', data: [
                'primary_color' => '#12G456',
                'secondary_color' => '#123456',
            ])
            ->assertHasFormErrors(['primary_color' => 'regex']);

        $this->assertDatabaseMissing('companies', [
            'legal_name' => 'Empresa con color inválido',
        ]);
    }

    private function createLogoUpload(): File
    {
        $image = imagecreatetruecolor(100, 100);
        $primary = imagecolorallocate($image, 180, 25, 40);
        $secondary = imagecolorallocate($image, 30, 80, 170);
        imagefilledrectangle($image, 0, 0, 49, 99, $primary);
        imagefilledrectangle($image, 50, 0, 99, 99, $secondary);
        ob_start();
        imagepng($image);
        $imageContents = ob_get_clean();

        return UploadedFile::fake()->createWithContent('logo.png', (string) $imageContents);
    }
}
