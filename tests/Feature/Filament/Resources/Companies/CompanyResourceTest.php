<?php

namespace Tests\Feature\Filament\Resources\Companies;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Icons\Heroicon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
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
            ->assertSeeText('Empresa de encabezados')
            ->assertSeeText('Ficha de empresa: datos tributarios, contactos y operación.');
    }

    public function test_company_view_omits_global_quotation_settings(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create([
            'legal_name' => 'Empresa sin ajustes generales',
            'quotation_layout' => 'Diseño específico',
            'tax_rate' => 18,
            'product_block_days' => 10,
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get(CompanyResource::getUrl('view', ['record' => $company]))
            ->assertOk()
            ->assertSeeText('Identidad visual')
            ->assertDontSeeText('Identidad visual y cotización')
            ->assertDontSeeText('Formato de cotización')
            ->assertDontSeeText('Tasa de impuesto')
            ->assertDontSeeText('Bloqueo de productos')
            ->assertDontSeeText('Diseño específico');
    }

    public function test_create_and_edit_header_buttons_submit_their_form(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa para editar']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get(CompanyResource::getUrl('create'))
            ->assertOk()
            ->assertSee('form="form"', false);

        $this->get(CompanyResource::getUrl('edit', ['record' => $company]))
            ->assertOk()
            ->assertSee('form="form"', false);
    }

    public function test_company_forms_omit_field_help_and_section_description_texts(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa de ayuda contextual']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $guidanceTexts = [
            'Identificación, domicilio y medios de contacto.',
            'Carga el logotipo. JUNOVA sugerirá dos colores que puedes ajustar.',
            'Registra la cantidad de trabajadores y los datos de las personas responsables.',
            'Selecciona la actividad económica y completa el inicio de facturación y la observación.',
            'Se forma con las iniciales y omite la forma societaria.',
            'Se guardará junto a la razón social y no se incluirá en el ID.',
            'Desactiva la empresa para suspender su acceso.',
            'Formatos admitidos: PNG, JPG y WebP. Tamaño máximo: 5 MB.',
            'Tono principal detectado en el logotipo.',
            'Segundo tono detectado en el logotipo.',
            'Se completa automáticamente según la actividad seleccionada.',
            'El RUC debe contener 11 dígitos.',
        ];

        $editResponse = $this->get(CompanyResource::getUrl('edit', ['record' => $company]))
            ->assertOk();

        $createResponse = $this->get(CompanyResource::getUrl('create'))
            ->assertOk();

        foreach ($guidanceTexts as $guidanceText) {
            $editResponse->assertDontSeeText($guidanceText);
            $createResponse->assertDontSeeText($guidanceText);
        }

        foreach ([
            'Datos de la empresa',
            'Domicilio y contacto',
            'Representantes y responsables',
            'Actividad y facturación',
        ] as $sectionTitle) {
            $editResponse->assertSeeText($sectionTitle);
            $createResponse->assertSeeText($sectionTitle);
        }

        $editResponse->assertSeeText('Editar identidad visual');
        $createResponse->assertSeeText('Registrar identidad visual');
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
            ->assertActionExists('save')
            ->assertActionExists('cancel')
            ->assertActionExists(
                'visualIdentity',
                fn (Action $action): bool => ! $action->isModalAutofocused()
                    && $action->getModalIcon() === Heroicon::OutlinedSwatch,
            )
            ->assertFormFieldExists('logo_path')
            ->callAction('visualIdentity', [
                'primary_color' => '#abc123',
                'secondary_color' => '#123abc',
            ])
            ->assertSet('data.primary_color', '#ABC123')
            ->assertSet('data.secondary_color', '#123ABC')
            ->assertOk()
            ->fillForm([
                'legal_name' => 'Empresa actualizada',
                'tax_id' => '20123456789',
                'fiscal_address' => 'Avenida central',
                'email' => 'Contacto@empresa.test',
                'sales_contact' => 'Persona de contacto',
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
            'secondary_color' => '#123ABC',
        ]);

        Livewire::test(CreateCompany::class)
            ->assertActionExists('create')
            ->assertActionExists('cancel')
            ->assertActionExists('visualIdentity')
            ->callAction('visualIdentity', [
                'primary_color' => '#a1b2c3',
                'secondary_color' => '#c3b2a1',
            ])
            ->fillForm(['legal_name' => 'Empresa con identidad visual'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('companies', [
            'legal_name' => 'EMPRESA CON IDENTIDAD VISUAL',
            'primary_color' => '#A1B2C3',
            'secondary_color' => '#C3B2A1',
        ]);
    }

    public function test_super_admin_can_swap_visual_identity_colors_when_editing_and_registering_companies(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create([
            'legal_name' => 'Empresa para intercambiar colores',
            'primary_color' => '#112233',
            'secondary_color' => '#AABBCC',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(EditCompany::class, ['record' => $company->getKey()])
            ->mountAction('visualIdentity')
            ->fillForm([
                'primary_color' => '#112233',
                'secondary_color' => '#AABBCC',
            ])
            ->assertActionExists(TestAction::make('swapColors')->schemaComponent('secondary_color'))
            ->callAction(TestAction::make('swapColors')->schemaComponent('secondary_color'))
            ->assertSchemaStateSet([
                'primary_color' => '#AABBCC',
                'secondary_color' => '#112233',
            ])
            ->callMountedAction()
            ->assertSet('data.primary_color', '#AABBCC')
            ->assertSet('data.secondary_color', '#112233')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('companies', [
            'id' => $company->getKey(),
            'primary_color' => '#AABBCC',
            'secondary_color' => '#112233',
        ]);

        Livewire::test(CreateCompany::class)
            ->fillForm(['legal_name' => 'Empresa registrada con colores intercambiados'])
            ->mountAction('visualIdentity')
            ->fillForm([
                'primary_color' => '#ABCDEF',
                'secondary_color' => '#123456',
            ])
            ->callAction(TestAction::make('swapColors')->schemaComponent('secondary_color'))
            ->callMountedAction()
            ->assertSet('data.primary_color', '#123456')
            ->assertSet('data.secondary_color', '#ABCDEF')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('companies', [
            'legal_name' => 'EMPRESA REGISTRADA CON COLORES INTERCAMBIADOS',
            'primary_color' => '#123456',
            'secondary_color' => '#ABCDEF',
        ]);
    }

    public function test_super_admin_can_save_registration_details_with_selected_activity_and_observation(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');
        $activityDetail = implode("\n", [
            '4663 — VENTA AL POR MAYOR DE MATERIALES DE CONSTRUCCIÓN, ARTÍCULOS DE FERRETERÍA Y EQUIPO Y MATERIALES DE FONTANERÍA Y CALEFACCIÓN (PRINCIPAL)',
            '4659 — VENTA AL POR MAYOR DE OTROS TIPOS DE MAQUINARIA Y EQUIPO (SECUNDARIA)',
        ]);

        Livewire::test(CreateCompany::class)
            ->assertFormFieldExists(
                'activity_number',
                fn (Select $field): bool => $field->isMultiple()
                    && array_keys($field->getOptions()) === [
                        4663,
                        4659,
                        4641,
                        4530,
                        6110,
                        4690,
                        4752,
                        4630,
                        4761,
                        4719,
                    ],
            )
            ->assertFormFieldExists(
                'legal_entity_type',
                fn (Select $field): bool => $field->getOptions() === [
                    'S.A.' => 'S.A. — Sociedad Anónima',
                    'S.A.C.' => 'S.A.C. — Sociedad Anónima Cerrada',
                    'S.A.A.' => 'S.A.A. — Sociedad Anónima Abierta',
                    'S.R.L.' => 'S.R.L. — Sociedad Comercial de Responsabilidad Limitada',
                    'E.I.R.L.' => 'E.I.R.L. — Empresa Individual de Responsabilidad Limitada',
                    'S.A.C.S.' => 'S.A.C.S. — Sociedad por Acciones Cerrada Simplificada',
                ],
            )
            ->assertFormFieldDisabled('company_code')
            ->assertFormFieldEnabled('registry_status')
            ->assertFormFieldEnabled('tax_condition')
            ->assertFormFieldEnabled('sunat_ubigeo')
            ->assertFormFieldEnabled('primary_activity_number')
            ->assertFormFieldEnabled('activity_number')
            ->assertFormFieldEnabled('activity_detail')
            ->assertFormFieldEnabled('ruc_representatives')
            ->assertFormFieldExists('registry_status')
            ->assertFormFieldExists('tax_condition')
            ->assertFormFieldExists('sunat_ubigeo')
            ->assertFormFieldExists(
                'registry_status',
                fn (TextInput $field): bool => $field->getPlaceholder() === 'Ingresa el estado del contribuyente',
            )
            ->assertFormFieldExists(
                'tax_condition',
                fn (TextInput $field): bool => $field->getPlaceholder() === 'Ingresa la condición del contribuyente',
            )
            ->assertFormFieldExists(
                'sunat_ubigeo',
                fn (TextInput $field): bool => $field->getPlaceholder() === 'Código de ubigeo',
            )
            ->assertFormFieldExists('ruc_representatives')
            ->assertFormFieldDoesNotExist('sunat_ubigeo_13')
            ->assertFormFieldDoesNotExist('is_good_taxpayer')
            ->assertFormFieldDoesNotExist('business_activity')
            ->assertFormFieldDoesNotExist('provisional_branch')
            ->assertFormFieldDoesNotExist('ruc_establishments')
            ->assertFormFieldDoesNotExist('general_manager')
            ->assertFormFieldDoesNotExist('general_manager_title')
            ->assertFormFieldDoesNotExist('api_ruc_main_result')
            ->assertFormFieldDoesNotExist('api_ruc_establishments_result')
            ->assertFormFieldDoesNotExist('api_ruc_representatives_result')
            ->assertFormFieldDoesNotExist('email_password')
            ->fillForm([
                'legal_name' => 'Empresa de registro completo',
                'employee_count' => 28,
                'sales_contact_dni' => '12345678',
                'sales_contact_hired_at' => '2024-01-15',
                'warehouse_contact' => 'ENCARGADO DE ALMACÉN',
                'warehouse_contact_dni' => '23456789',
                'warehouse_contact_hired_at' => '2024-02-16',
                'warehouse_manager' => 'JEFE DE ALMACÉN',
                'warehouse_manager_dni' => '34567890',
                'warehouse_manager_hired_at' => '2024-03-17',
                'invoice_start_date' => '2024-04-18',
                'observation' => 'OBSERVACIÓN DE PRUEBA',
            ])
            ->set('data.primary_activity_number', '4663')
            ->set('data.activity_number', ['4659'])
            ->assertSet('data.activity_detail', $activityDetail)
            ->set('data.activity_detail', 'DETALLE MODIFICADO')
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(CompanyResource::getUrl('index'));

        $company = Company::query()
            ->where('legal_name', 'EMPRESA DE REGISTRO COMPLETO')
            ->firstOrFail();

        $this->assertDatabaseHas('companies', [
            'id' => $company->getKey(),
            'employee_count' => 28,
            'sales_contact_dni' => '12345678',
            'warehouse_contact' => 'ENCARGADO DE ALMACÉN',
            'warehouse_contact_dni' => '23456789',
            'warehouse_manager' => 'JEFE DE ALMACÉN',
            'warehouse_manager_dni' => '34567890',
            'primary_activity_number' => '4663',
            'activity_number' => '4659',
            'activity_detail' => 'DETALLE MODIFICADO',
            'observation' => 'OBSERVACIÓN DE PRUEBA',
        ]);
        $this->assertSame('2024-01-15', $company->sales_contact_hired_at->toDateString());
        $this->assertSame('2024-02-16', $company->warehouse_contact_hired_at->toDateString());
        $this->assertSame('2024-03-17', $company->warehouse_manager_hired_at->toDateString());
        $this->assertSame('2024-04-18', $company->invoice_start_date->toDateString());

        Livewire::test(EditCompany::class, ['record' => $company->getKey()])
            ->assertFormFieldDisabled('company_code')
            ->assertFormFieldExists(
                'registry_status',
                fn (TextInput $field): bool => $field->getPlaceholder() === 'Ingresa el estado del contribuyente',
            )
            ->assertFormFieldExists(
                'tax_condition',
                fn (TextInput $field): bool => $field->getPlaceholder() === 'Ingresa la condición del contribuyente',
            )
            ->assertFormFieldExists(
                'sunat_ubigeo',
                fn (TextInput $field): bool => $field->getPlaceholder() === 'Código de ubigeo',
            )
            ->assertSet('data.primary_activity_number', '4663')
            ->assertSet('data.activity_number', ['4659'])
            ->assertSet('data.activity_detail', 'DETALLE MODIFICADO')
            ->fillForm(['employee_count' => 29])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(29, $company->fresh()->employee_count);
        $this->assertSame('DETALLE MODIFICADO', $company->fresh()->activity_detail);

        $singleActivityCompany = Company::query()->create([
            'legal_name' => 'Empresa con actividad anterior',
            'activity_number' => '4663',
        ]);

        Livewire::test(EditCompany::class, ['record' => $singleActivityCompany->getKey()])
            ->assertSet('data.primary_activity_number', '4663')
            ->assertSet('data.activity_number', [])
            ->assertSet(
                'data.activity_detail',
                '4663 — VENTA AL POR MAYOR DE MATERIALES DE CONSTRUCCIÓN, ARTÍCULOS DE FERRETERÍA Y EQUIPO Y MATERIALES DE FONTANERÍA Y CALEFACCIÓN (PRINCIPAL)',
            );
    }

    public function test_company_forms_hide_and_ignore_email_password_input(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $emailPassword = 'example-mail-password-2026';
        $company = Company::query()->create([
            'legal_name' => 'Empresa con credenciales protegidas',
            'email_password' => $emailPassword,
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get(CompanyResource::getUrl('edit', ['record' => $company]))
            ->assertOk()
            ->assertDontSeeText('Acceso al correo')
            ->assertDontSeeText('Contraseña del correo');

        $this->assertNotSame(
            $emailPassword,
            DB::table('companies')->where('id', $company->getKey())->value('email_password'),
        );
        $this->assertSame($emailPassword, $company->email_password);
        $this->assertArrayNotHasKey('email_password', $company->toArray());

        $activity = Activity::query()
            ->where('subject_type', Company::class)
            ->where('subject_id', $company->getKey())
            ->firstOrFail();

        $this->assertStringNotContainsString($emailPassword, $activity->properties->toJson());

        Livewire::test(EditCompany::class, ['record' => $company->getKey()])
            ->assertFormFieldDoesNotExist('email_password')
            ->set('data.email_password', 'attempted-password-change')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($emailPassword, $company->fresh()->email_password);

        Livewire::test(CreateCompany::class)
            ->assertFormFieldDoesNotExist('email_password')
            ->fillForm(['legal_name' => 'Empresa creada sin acceso al correo'])
            ->set('data.email_password', 'attempted-password-create')
            ->call('create')
            ->assertHasNoFormErrors();

        $createdCompany = Company::query()
            ->where('legal_name', 'EMPRESA CREADA SIN ACCESO AL CORREO')
            ->firstOrFail();

        $this->assertNull(
            DB::table('companies')->where('id', $createdCompany->getKey())->value('email_password'),
        );
    }

    public function test_company_status_uses_separate_colored_buttons_on_create_and_edit(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateCompany::class)
            ->assertFormFieldExists(
                'is_active',
                fn (ToggleButtons $field): bool => ! $field->isGrouped()
                    && $field->isInline()
                    && $field->isFullWidth()
                    && $field->getColor(1) === 'success'
                    && $field->getColor(0) === 'danger'
                    && $field->getIcon(1) !== null
                    && $field->getIcon(0) !== null,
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
                fn (ToggleButtons $field): bool => ! $field->isGrouped()
                    && $field->isInline()
                    && $field->isFullWidth()
                    && $field->getColor(1) === 'success'
                    && $field->getColor(0) === 'danger'
                    && $field->getIcon(1) !== null
                    && $field->getIcon(0) !== null,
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
            ->mountAction('visualIdentity')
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
            'registry_status' => 'ACTIVO',
            'tax_condition' => 'HABIDO',
            'sunat_ubigeo' => '130104',
            'fiscal_address' => 'Domicilio fiscal completo',
            'local_address' => 'Dirección del local alquilado',
            'email' => 'contacto@ejemplo.com',
            'employee_count' => 12,
            'sales_contact_dni' => '12345678',
            'sales_contact_hired_at' => '2024-01-15',
            'warehouse_contact' => 'ENCARGADO DE ALMACÉN',
            'warehouse_contact_dni' => '23456789',
            'warehouse_contact_hired_at' => '2024-02-16',
            'warehouse_manager' => 'JEFE DE ALMACÉN',
            'warehouse_manager_dni' => '34567890',
            'warehouse_manager_hired_at' => '2024-03-17',
            'ruc_representatives' => [
                [
                    'numero_de_documento' => '48383654',
                    'nombre' => 'PEREZ VALVERDE VICTOR HUMBERTO',
                    'cargo' => 'GERENTE GENERAL',
                    'fecha_desde' => '2020-09-30',
                ],
            ],
            'invoice_start_date' => '2024-04-18',
            'primary_activity_number' => '4663',
            'activity_number' => '4659',
            'activity_detail' => '4663 — VENTA AL POR MAYOR DE MATERIALES DE CONSTRUCCIÓN, ARTÍCULOS DE FERRETERÍA Y EQUIPO Y MATERIALES DE FONTANERÍA Y CALEFACCIÓN (PRINCIPAL)',
            'observation' => 'OBSERVACIÓN DE PRUEBA',
            'email_password' => 'not-shown-in-company-details',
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
            ->assertSee('Regresar')
            ->assertSeeText('Datos registrales y contacto')
            ->assertSeeText('Estado del contribuyente')
            ->assertSeeText('ACTIVO')
            ->assertSeeText('Condición del contribuyente')
            ->assertSeeText('HABIDO')
            ->assertSeeText('Ubigeo SUNAT')
            ->assertSeeText('130104')
            ->assertSeeText('Identidad visual')
            ->assertDontSeeText('Formato de cotización')
            ->assertDontSeeText('Tasa de impuesto')
            ->assertDontSeeText('Bloqueo de productos')
            ->assertSeeText('Personas relacionadas')
            ->assertSeeText('Actividad y facturación')
            ->assertDontSeeText('Estado registral')
            ->assertSeeText('12')
            ->assertSeeText('4663')
            ->assertSeeText('48383654')
            ->assertSeeText('PEREZ VALVERDE VICTOR HUMBERTO')
            ->assertSeeText('12345678')
            ->assertSeeText('ENCARGADO DE ALMACÉN')
            ->assertSeeText('JEFE DE ALMACÉN')
            ->assertSeeText('34567890')
            ->assertSeeText('15/01/2024')
            ->assertSeeText('16/02/2024')
            ->assertSeeText('17/03/2024')
            ->assertSeeText('18/04/2024')
            ->assertSeeText('4659')
            ->assertSeeText('VENTA AL POR MAYOR DE MATERIALES DE CONSTRUCCIÓN, ARTÍCULOS DE FERRETERÍA Y EQUIPO Y MATERIALES DE FONTANERÍA Y CALEFACCIÓN')
            ->assertSeeText('OBSERVACIÓN DE PRUEBA')
            ->assertSee('Domicilio fiscal completo')
            ->assertSee('Dirección del local alquilado')
            ->assertSee('contacto@ejemplo.com')
            ->assertDontSee('not-shown-in-company-details')
            ->assertSee('company-placeholder.svg')
            ->assertSee('company-detail__color-swatch', false)
            ->assertSee('company-detail__activity-chip--primary', false)
            ->assertSee('company-detail__activity-chip--secondary', false)
            ->assertSee(
                'style="--company-primary: #123456; --company-primary-foreground: #FFFFFF; --company-secondary: #AABBCC; --company-secondary-foreground: #000000"',
                false,
            )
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
            ->assertSee('--cols-default: repeat(1, minmax(0, 1fr))', false)
            ->assertSee('--cols-md: repeat(2, minmax(0, 1fr))', false)
            ->assertSee('--cols-xl: repeat(4, minmax(0, 1fr))', false)
            ->assertSee('--cols-2xl: repeat(5, minmax(0, 1fr))', false)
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

    public function test_super_admin_cannot_delete_a_company_with_area_assignments(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa asignada']);
        $role = Role::query()->where('name', 'ventas')->firstOrFail();
        $role->area->companies()->attach($company);

        $this->assertFalse($admin->can('delete', $company));
    }
}
