<?php

namespace Tests\Feature\Filament\Resources\Companies;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\ToggleButtons;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_views_render_heading_icon_and_operation_specific_subheadings(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa de encabezados']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get(CompanyResource::getUrl('index'))
            ->assertOk()
            ->assertSee('fi-page-heading-icon', false)
            ->assertSeeText('Consulta las empresas atendidas y administra sus datos, estado y logotipo.');

        $this->get(CompanyResource::getUrl('create'))
            ->assertOk()
            ->assertSee('fi-page-heading-icon', false)
            ->assertSeeText('Añade un nuevo registro a empresas atendidas.');

        $this->get(CompanyResource::getUrl('edit', ['record' => $company]))
            ->assertOk()
            ->assertSee('fi-page-heading-icon', false)
            ->assertSeeText('Actualiza la información del registro seleccionado.');

        $this->get(CompanyResource::getUrl('view', ['record' => $company]))
            ->assertOk()
            ->assertSee('fi-page-heading-icon', false)
            ->assertSeeText('Consulta el detalle y los datos relacionados del registro.');
    }

    public function test_company_helper_texts_are_hidden_when_editing_and_kept_when_creating(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa de ayuda contextual']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $helperTexts = [
            'Se forma con las iniciales y omite la forma societaria.',
            'Se guardará junto a la razón social y no se incluirá en el ID.',
            'Desactiva la empresa para suspender su acceso.',
            'Tono principal detectado en el logotipo.',
            'Segundo tono detectado en el logotipo.',
        ];

        $editResponse = $this->get(CompanyResource::getUrl('edit', ['record' => $company]))
            ->assertOk();

        foreach ($helperTexts as $helperText) {
            $editResponse->assertDontSeeText($helperText);
        }

        $createResponse = $this->get(CompanyResource::getUrl('create'))
            ->assertOk();

        foreach ($helperTexts as $helperText) {
            $createResponse->assertSeeText($helperText);
        }
    }

    public function test_super_admin_can_open_company_registration_and_edit_existing_company(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa inicial']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListCompanies::class)
            ->assertOk()
            ->assertActionExists('create');

        Livewire::test(EditCompany::class, ['record' => $company->getKey()])
            ->assertOk()
            ->fillForm([
                'legal_name' => 'Empresa actualizada',
                'tax_id' => '20123456789',
                'fiscal_address' => 'Avenida central',
                'email' => 'Contacto@empresa.test',
                'sales_contact' => 'Persona de contacto',
                'primary_color' => '#abc123',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(CompanyResource::getUrl('index'));

        $this->assertDatabaseHas('companies', [
            'id' => $company->getKey(),
            'legal_name' => 'EMPRESA ACTUALIZADA',
            'tax_id' => '20123456789',
            'fiscal_address' => 'AVENIDA CENTRAL',
            'email' => 'Contacto@empresa.test',
            'sales_contact' => 'PERSONA DE CONTACTO',
            'primary_color' => '#ABC123',
        ]);
    }

    public function test_company_status_uses_separate_buttons_on_create_and_edit(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateCompany::class)
            ->assertFormFieldExists(
                'is_active',
                fn (ToggleButtons $field): bool => ! $field->isGrouped() && $field->isInline(),
            )
            ->fillForm([
                'legal_name' => 'Empresa inactiva',
                'is_active' => '0',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $company = Company::query()->where('legal_name', 'EMPRESA INACTIVA')->firstOrFail();

        $this->assertFalse($company->is_active);

        Livewire::test(EditCompany::class, ['record' => $company->getKey()])
            ->assertFormFieldExists(
                'is_active',
                fn (ToggleButtons $field): bool => ! $field->isGrouped() && $field->isInline(),
            )
            ->fillForm(['is_active' => '1'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($company->fresh()->is_active);
    }

    public function test_company_logo_preview_uses_a_same_origin_url(): void
    {
        Storage::fake('public', ['url' => 'http://localhost:8000/storage']);
        $logoPath = 'company-logos/empresa-ejemplo.webp';
        Storage::disk('public')->put($logoPath, 'logo de prueba');
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create([
            'legal_name' => 'Empresa con logotipo',
            'logo_path' => $logoPath,
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(EditCompany::class, ['record' => $company->getKey()])
            ->assertFormFieldExists(
                'logo_path',
                fn (FileUpload $field): bool => (array_values($field->getUploadedFiles() ?? [])[0]['url'] ?? null)
                    === '/storage/company-logos/empresa-ejemplo.webp',
            );
    }

    public function test_edit_form_restores_and_updates_the_company_legal_entity_type(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa inicial SAC']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(EditCompany::class, ['record' => $company->getKey()])
            ->assertSet('data.legal_entity_type', 'S.A.C.')
            ->fillForm([
                'legal_name' => 'Empresa actualizada',
                'legal_entity_type' => 'S.A.A.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('companies', [
            'id' => $company->getKey(),
            'legal_name' => 'EMPRESA ACTUALIZADA S.A.A.',
            'company_code' => 'EA',
        ]);
    }

    public function test_approved_staff_can_view_all_companies_without_gaining_write_access(): void
    {
        $this->seed(AccessControlSeeder::class);
        $manager = User::factory()->create();
        $manager->assignRole('catalog_manager');
        $companies = [
            Company::query()->create(['legal_name' => 'Empresa asignada']),
            Company::query()->create(['legal_name' => 'Empresa sin asignación']),
        ];
        $this->actingAs($manager);
        Filament::setCurrentPanel('administracion');

        $this->assertTrue($manager->can('viewAny', Company::class));
        $this->assertTrue($manager->can('view', $companies[1]));
        $this->assertFalse($manager->can('update', $companies[1]));

        Livewire::test(ListCompanies::class)
            ->assertOk()
            ->call('loadTable')
            ->assertCanSeeTableRecords($companies);

        $this->get(CompanyResource::getUrl('view', ['record' => $companies[1]]))
            ->assertOk()
            ->assertSee('Empresa sin asignación');

        $this->get('/administracion/empresas/'.$companies[1]->getKey().'/editar')
            ->assertForbidden();
    }

    public function test_super_admin_can_delete_a_company_without_related_records(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa sin actividad']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListCompanies::class)
            ->callAction(TestAction::make('delete')->table($company))
            ->assertHasNoFormErrors();

        $this->assertModelMissing($company);
    }

    public function test_company_id_is_generated_from_name_and_cannot_be_overridden(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateCompany::class)
            ->fillForm([
                'legal_name' => 'SERVICIOS Y NEGOCIOS DEL NORTE (I.R.L., S.A.C.)',
                'company_code' => 'ID-MANUAL',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $company = Company::query()
            ->where('legal_name', 'SERVICIOS Y NEGOCIOS DEL NORTE (I.R.L., S.A.C.)')
            ->firstOrFail();
        $secondCompany = Company::query()->create([
            'legal_name' => 'SERVICIOS DEL NORTE NACIONAL S.A.C.',
        ]);

        $this->assertSame('SNN', $company->getAttribute('company_code'));
        $this->assertSame('SNN2', $secondCompany->getAttribute('company_code'));

        $company->update([
            'legal_name' => 'COMERCIAL Y DESARROLLO DEL NORTE',
        ]);

        $this->assertSame('CDN', $company->fresh()->getAttribute('company_code'));
    }

    public function test_company_table_opens_a_full_detail_view_from_its_short_summary(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create([
            'legal_name' => 'Empresa de ejemplo S.A.C.',
            'tax_id' => '20123456789',
            'fiscal_address' => 'Domicilio fiscal completo',
            'local_address' => 'Dirección del local alquilado',
            'email' => 'contacto@ejemplo.com',
            'primary_color' => '#123456',
            'secondary_color' => '#AABBCC',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListCompanies::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$company])
            ->assertSee('contacto@ejemplo.com')
            ->assertActionExists(TestAction::make('view')->table($company))
            ->assertTableActionHasUrl(
                'view',
                CompanyResource::getUrl('view', ['record' => $company]),
                $company,
            );

        $this->get(CompanyResource::getUrl('view', ['record' => $company]))
            ->assertOk()
            ->assertSeeText('Datos de la empresa')
            ->assertSeeText('Identidad visual y cotización')
            ->assertSee('Domicilio fiscal completo')
            ->assertSee('Dirección del local alquilado')
            ->assertSee('contacto@ejemplo.com')
            ->assertSee('company-placeholder.svg')
            ->assertSee('company-infolist-color__swatch', false)
            ->assertSee('style="background-color: #123456"', false);
    }

    public function test_company_cards_show_company_details_and_a_fallback_when_a_logo_is_missing(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('company-logos/empresa-ejemplo.webp', 'logo de prueba');
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $companyWithLogo = Company::query()->create([
            'legal_name' => 'Servicios y Negocios del Norte',
            'tax_id' => '20123456789',
            'email' => 'ventas@serviciosynegociosdelnorte.com',
            'phone' => '987654321',
            'is_active' => true,
            'logo_path' => 'company-logos/empresa-ejemplo.webp',
            'primary_color' => '#B41928',
            'secondary_color' => '#1E50AA',
        ]);
        $companyWithoutLogo = Company::query()->create([
            'company_code' => 'MNI',
            'legal_name' => 'Malque Negocios',
            'is_active' => false,
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListCompanies::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$companyWithLogo, $companyWithoutLogo])
            ->assertSeeInOrder([
                'Servicios y Negocios del Norte',
                'SNN',
                'Activo',
                'RUC 20123456789',
            ])
            ->assertSee('company-card__layout')
            ->assertSee('company-card__media')
            ->assertSee('--company-card-primary: #B41928', false)
            ->assertSee('--company-card-secondary: #1E50AA', false)
            ->assertSee('company-card__code')
            ->assertSee('SNN')
            ->assertDontSee('ID SNN')
            ->assertSee('Servicios y Negocios del Norte')
            ->assertSee('RUC 20123456789')
            ->assertSee('Activo')
            ->assertSee('987654321')
            ->assertSee('ventas@serviciosynegociosdelnorte.com')
            ->assertSee('empresa-ejemplo.webp')
            ->assertSee('company-placeholder.svg')
            ->assertSee('Empresa sin logotipo cargado')
            ->assertSee('De baja')
            ->assertActionExists(TestAction::make('view')->table($companyWithLogo));
    }

    public function test_company_card_builds_a_tinted_gradient_when_only_one_logo_color_is_available(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create([
            'legal_name' => 'Empresa con un color',
            'primary_color' => '#123456',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListCompanies::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$company])
            ->assertSee('--company-card-primary: #123456', false)
            ->assertSee('--company-card-secondary: color-mix(in srgb, #123456 68%, white)', false);
    }

    public function test_company_card_ignores_invalid_colors_in_unescaped_style_attributes(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create([
            'legal_name' => 'Empresa con color inválido',
            'primary_color' => 'red;position:fixed',
            'secondary_color' => 'url(javascript:alert(1))',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListCompanies::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$company])
            ->assertDontSee('position:fixed', false)
            ->assertDontSee('url(javascript:alert(1))', false)
            ->assertDontSee('--company-card-primary:', false);
    }

    public function test_super_admin_cannot_delete_a_company_with_memberships(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa asignada']);
        $member = User::factory()->create();
        $role = Role::query()->where('name', 'ventas')->firstOrFail();
        CompanyMembership::query()->create([
            'company_id' => $company->getKey(),
            'user_id' => $member->getKey(),
            'role_id' => $role->getKey(),
        ]);

        $this->assertFalse($admin->can('delete', $company));
    }
}
