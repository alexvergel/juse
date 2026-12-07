<?php

namespace Tests\Feature\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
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
            ->set('data.logo_path', $this->createLogoUpload())
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(CompanyResource::getUrl('index'));

        $company = Company::query()->where('legal_name', 'Industrias Guerra')->firstOrFail();
        $logoPath = $company->getAttribute('logo_path');

        $this->assertIsString($logoPath);
        $this->assertSame('webp', pathinfo($logoPath, PATHINFO_EXTENSION));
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
            ->fillForm([
                'legal_name' => 'Empresa con colores manuales',
                'primary_color' => '#123456',
                'secondary_color' => '#ABCDEF',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('companies', [
            'legal_name' => 'Empresa con colores manuales',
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
                'is_active' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('companies', [
            'legal_name' => 'Empresa dada de baja',
            'is_active' => false,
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
            ->fillForm([
                'legal_name' => 'Empresa con color inválido',
                'primary_color' => '#12G456',
                'secondary_color' => '#123456',
            ])
            ->call('create')
            ->assertHasFormErrors(['primary_color' => 'regex']);

        $this->assertDatabaseMissing('companies', [
            'legal_name' => 'Empresa con color inválido',
        ]);
    }

    private function createLogoUpload(): File
    {
        $image = imagecreatetruecolor(100, 50);
        $primary = imagecolorallocate($image, 180, 25, 40);
        $secondary = imagecolorallocate($image, 30, 80, 170);
        imagefilledrectangle($image, 0, 0, 49, 49, $primary);
        imagefilledrectangle($image, 50, 0, 99, 49, $secondary);
        ob_start();
        imagepng($image);
        $imageContents = ob_get_clean();
        imagedestroy($image);

        return UploadedFile::fake()->createWithContent('logo.png', (string) $imageContents);
    }
}
