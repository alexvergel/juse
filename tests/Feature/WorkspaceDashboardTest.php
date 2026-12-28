<?php

namespace Tests\Feature;

use App\Filament\Marketing\Pages\MarketingClientsPage;
use App\Filament\Marketing\Pages\MarketingCompaniesPage;
use App\Filament\Marketing\Pages\MarketingDashboard;
use App\Filament\Sistemas\Pages\SystemsDashboard;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\MarketingAssetLink;
use App\Models\MarketingLinkChange;
use App\Models\MasterClient;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkspaceRecord as Record;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class WorkspaceDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_access_does_not_grant_write_access(): void
    {
        $company = $this->enter('marketing');
        $user = auth()->user();
        $user->roles()->sole()->revokePermissionTo('lead.create');
        $this->assertFalse($user->canOperateWorkspace('marketing', $company->id, 'lead.create'));
        $this->assertTrue($user->canOperateWorkspace('marketing', $company->id, 'lead.update'));
        $user->suspended_at = now();
        $this->assertFalse($user->canOperateWorkspace('marketing', $company->id, 'lead.update'));
        $this->assertFalse($user->canAccessPanel(Filament::getCurrentPanel()));
    }

    private function enter(string $panel): Company
    {
        $area = Area::create(['nombre' => 'Área '.$panel]);
        $role = Role::create(['name' => $panel, 'panel_ids' => [$panel], 'guard_name' => 'web', 'area_id' => $area->id]);
        foreach (array_keys($panel === 'marketing' ? Record::MARKETING : Record::SYSTEMS) as $kind) {
            foreach (['create', 'update'] as $operation) {
                $role->givePermissionTo(Permission::findOrCreate($kind.'.'.$operation, 'web'));
            }
        }
        if ($panel === 'marketing') {
            $role->givePermissionTo(['marketing.companies', 'marketing.clients']);
        }
        $company = Company::create(['legal_name' => 'Empresa Norte']);
        $area->companies()->attach($company);
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user);
        Filament::setCurrentPanel($panel);

        return $company;
    }

    public function test_marketing_manages_company_and_client_design_links(): void
    {
        $company = $this->enter('marketing');
        $masterClient = MasterClient::query()->create([
            'legal_name' => 'Cliente Minero S.A.',
            'tax_id' => '20123456789',
        ]);
        CompanyClient::query()->create([
            'company_id' => $company->id,
            'master_client_id' => $masterClient->id,
        ]);

        $page = Livewire::test(MarketingCompaniesPage::class)
            ->assertSee('Empresas')
            ->assertSee('Empresa Norte');

        $page->callAction('editLinks', arguments: ['type' => 'company', 'id' => $company->id], data: [
            'logo_url' => 'https://canva.link/logo-norte',
            'letterhead_url' => 'https://canva.link/membretada-norte',
            'quotation_format_url' => 'https://canva.link/cotizacion-norte',
            'brochure_url' => 'www.figma.com/file/12345/brochure',
            'notes' => 'Logo aprobado',
        ])->assertHasNoActionErrors();

        $page->assertSee('https://canva.link/logo-norte', false)
            ->assertSee('https://www.figma.com/file/12345/brochure', false)
            ->assertSee('Hoja membretada')
            ->assertSee('Formato de cotización')
            ->assertSee('Logo aprobado');

        Livewire::test(MarketingClientsPage::class)
            ->assertSee('Cliente Minero S.A.')
            ->callAction('editLinks', arguments: ['type' => 'client', 'id' => $masterClient->id], data: [
                'banner_url' => 'https://canva.link/banner-minero',
            ])->assertHasNoActionErrors()
            ->assertSee('https://canva.link/banner-minero', false);
        Livewire::test(MarketingDashboard::class)
            ->assertSee('Empresas con enlaces')
            ->assertSee('Clientes con enlaces')
            ->assertViewHas('resourceCount', 5)
            ->assertViewHas('pendingCount', 0)
            ->assertSee('Cambios en Banner')
            ->assertSee('Sin pendientes')
            ->assertSee('clientes?ficha='.$masterClient->id, false);
    }

    public function test_marketing_manages_company_visual_identity_and_client_logos(): void
    {
        Storage::fake('public');
        $company = $this->enter('marketing');
        $masterClient = MasterClient::query()->create([
            'legal_name' => 'Cliente Visual S.A.',
            'tax_id' => '20555444333',
        ]);
        CompanyClient::query()->create([
            'company_id' => $company->id,
            'master_client_id' => $masterClient->id,
        ]);

        $image = imagecreatetruecolor(100, 100);
        $red = imagecolorallocate($image, 180, 25, 40);
        $blue = imagecolorallocate($image, 30, 80, 170);
        imagefill($image, 0, 0, $red);
        imagefilledrectangle($image, 0, 60, 99, 99, $blue);
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);
        $logoUpload = UploadedFile::fake()->createWithContent('logo.png', $png ?: '');

        Livewire::test(MarketingCompaniesPage::class)
            ->callAction('visualIdentity', arguments: ['type' => 'company', 'id' => $company->id], data: [
                'logo_path' => $logoUpload,
            ])
            ->assertHasNoActionErrors();

        $company->refresh();
        $this->assertIsString($company->logo_path);
        $this->assertSame('webp', pathinfo($company->logo_path, PATHINFO_EXTENSION));
        $this->assertSame('#B41928', $company->primary_color);
        $this->assertSame('#1E50AA', $company->secondary_color);
        Storage::disk('public')->assertExists($company->logo_path);

        Livewire::test(MarketingClientsPage::class)
            ->callAction('visualIdentity', arguments: ['type' => 'client', 'id' => $masterClient->id], data: [
                'logo_path' => UploadedFile::fake()->image('client-logo.png', 120, 120),
            ])
            ->assertHasNoActionErrors();

        $masterClient->refresh();
        $this->assertIsString($masterClient->logo_path);
        $this->assertStringStartsWith('client-logos/', $masterClient->logo_path);
        Storage::disk('public')->assertExists($masterClient->logo_path);
    }

    public function test_marketing_summary_and_shortcuts_respect_company_scope(): void
    {
        $company = $this->enter('marketing');
        $pending = Company::create(['legal_name' => 'Empresa Sur']);
        $company->areas()->first()->companies()->attach($pending);
        $outside = Company::create(['legal_name' => 'Empresa privada']);
        $outside->marketingAssetLinks()->create(['logo_url' => 'https://example.org/private']);
        $company->marketingAssetLinks()->create(['logo_url' => 'https://example.org/logo', 'banner_url' => 'https://example.org/banner']);
        $pending->marketingAssetLinks()->create(['notes' => 'Observaciones']);

        Livewire::test(MarketingDashboard::class)
            ->assertViewHas('resourceCount', 2)
            ->assertViewHas('pendingCount', 1)
            ->assertSee('1 / 2')->assertSee('Empresa Sur')->assertDontSee('Empresa privada')
            ->assertSee('empresas?estado=sin', false)->assertSee('empresas?ficha='.$pending->id, false);
        Livewire::withQueryParams(['estado' => 'sin'])->test(MarketingCompaniesPage::class)
            ->assertSee('Empresa Sur')->assertDontSee('Empresa Norte')
            ->call('clearOverviewFilter')->assertSee('Empresa Norte');
        Livewire::withQueryParams(['estado' => 'con'])->test(MarketingCompaniesPage::class)
            ->assertSee('Empresa Norte')->assertDontSee('Empresa Sur');
        Livewire::withQueryParams(['ficha' => $outside->id])->test(MarketingCompaniesPage::class)
            ->assertSee('Sin coincidencias')->assertDontSee('Empresa privada');
    }

    public function test_marketing_panel_alone_allows_only_reading(): void
    {
        $company = $this->enter('marketing');
        $role = auth()->user()->roles()->sole();
        $role->revokePermissionTo('marketing.companies');
        Livewire::test(MarketingCompaniesPage::class)
            ->assertSee('Empresa Norte')->assertSee('Solo lectura')->assertDontSee('Agregar enlaces')
            ->mountAction('editLinks', ['type' => 'company', 'id' => $company->id])
            ->assertNotFound();
    }

    public function test_marketing_rechecks_client_permissions_on_save(): void
    {
        $company = $this->enter('marketing');
        $client = MasterClient::create(['legal_name' => 'Cliente Centro', 'tax_id' => '20123456789']);
        CompanyClient::create(['company_id' => $company->id, 'master_client_id' => $client->id]);
        $page = Livewire::test(MarketingClientsPage::class)
            ->mountAction('editLinks', ['type' => 'client', 'id' => $client->id])
            ->set('mountedActions.0.data.logo_url', 'example.org/logo');
        auth()->user()->roles()->sole()->revokePermissionTo('marketing.clients');
        $page->callMountedAction()->assertNotFound();
        $this->assertDatabaseCount('marketing_asset_links', 0);
        Livewire::test(MarketingCompaniesPage::class)->assertSee('Agregar enlaces');
        Livewire::test(MarketingClientsPage::class)->assertSee('Solo lectura');
    }

    public function test_marketing_validates_links_and_ignores_empty_legacy_records(): void
    {
        $company = $this->enter('marketing');
        $args = ['type' => 'company', 'id' => $company->id];
        foreach ([[], ['notes' => 'Solo notas'], ['logo_url' => 'esto no es un enlace'],
            ['logo_url' => 'ftp://example.com'], ['logo_url' => 'example.org/'.str_repeat('a', 485)]] as $data) {
            Livewire::test(MarketingCompaniesPage::class)
                ->callAction('editLinks', arguments: $args, data: $data)
                ->assertHasActionErrors(['logo_url']);
        }
        $this->assertDatabaseCount('marketing_asset_links', 0);
        $company->marketingAssetLinks()->create(['notes' => 'Sin recursos', 'logo_url' => '  ']);
        Livewire::test(MarketingDashboard::class)->assertSee('0 / 1')->assertDontSee('Sin recursos');
    }

    public function test_marketing_merges_concurrent_fields_and_rejects_conflicts(): void
    {
        $company = $this->enter('marketing');
        $args = ['type' => 'company', 'id' => $company->id];
        $open = fn () => Livewire::test(MarketingCompaniesPage::class)->mountAction('editLinks', $args);
        $second = $open();
        $first = $open();
        $first->set('mountedActions.0.data.logo_url', 'example.org/logo')->callMountedAction()->assertHasNoActionErrors();
        $second->set('mountedActions.0.data.banner_url', 'example.org/banner')->callMountedAction()->assertHasNoActionErrors();
        $this->assertDatabaseHas('marketing_asset_links', ['logo_url' => 'https://example.org/logo', 'banner_url' => 'https://example.org/banner']);
        $stale = $open();
        $open()->set('mountedActions.0.data.logo_url', 'example.org/new')->callMountedAction()->assertHasNoActionErrors();
        $stale->set('mountedActions.0.data.logo_url', 'example.org/stale')->callMountedAction()->assertHasActionErrors(['logo_url']);
        $this->assertSame('https://example.org/new', $company->marketingAssetLinks()->first()->logo_url);
    }

    public function test_marketing_requires_delete_permission_and_removes_the_last_empty_row(): void
    {
        $company = $this->enter('marketing');
        $company->marketingAssetLinks()->create(['logo_url' => 'https://example.org']);
        $clear = fn () => Livewire::test(MarketingCompaniesPage::class)
            ->mountAction('editLinks', ['type' => 'company', 'id' => $company->id])
            ->set('mountedActions.0.data.logo_url', '')->callMountedAction();
        $clear()->assertHasActionErrors(['logo_url']);
        auth()->user()->roles()->sole()->givePermissionTo('marketing.delete');
        $clear()->assertHasNoActionErrors();
        $this->assertDatabaseCount('marketing_asset_links', 0);
    }

    public function test_marketing_history_survives_removal_and_can_restore_the_last_link(): void
    {
        $company = $this->enter('marketing');
        auth()->user()->roles()->sole()->givePermissionTo(['marketing.delete', 'marketing.history']);
        $args = ['type' => 'company', 'id' => $company->id];
        $url = 'https://example.org/brand';
        $company->marketingAssetLinks()->create(['logo_url' => $url]);
        Livewire::test(MarketingCompaniesPage::class)
            ->mountAction('editLinks', $args)->assertMountedActionModalSee('Identidad corporativa')->assertMountedActionModalSee('Documentos comerciales')
            ->set('mountedActions.0.data.logo_url', '')->callMountedAction()->assertHasNoActionErrors();
        $this->assertDatabaseCount('marketing_asset_links', 0);
        $entry = MarketingLinkChange::forTarget($company)->sole();
        $this->assertSame($url, $entry->previous_value);
        $this->assertNull($entry->new_value);
        $this->assertSame(auth()->id(), $entry->user_id);

        Livewire::test(MarketingCompaniesPage::class)
            ->mountAction('linkHistory', $args)->assertMountedActionModalSee('Recuperar enlace anterior')->assertMountedActionModalSee($url)
            ->call('replaceMountedAction', 'restoreLink', $args + ['change' => $entry->id])
            ->assertMountedActionModalSee('Confirmar restauración')->callMountedAction()->assertHasNoActionErrors();

        $this->assertSame($url, $company->marketingAssetLinks()->sole()->logo_url);
        $this->assertDatabaseHas('marketing_link_changes', ['restored_from_id' => $entry->id, 'new_value' => $url]);
    }

    public function test_restore_refuses_stale_changes_and_preserves_independent_fields(): void
    {
        $company = $this->enter('marketing');
        auth()->user()->roles()->sole()->givePermissionTo('marketing.history');
        $args = ['type' => 'company', 'id' => $company->id];
        $links = $company->marketingAssetLinks()->create(['logo_url' => 'https://example.org/old']);
        Livewire::test(MarketingCompaniesPage::class)
            ->callAction('editLinks', arguments: $args, data: ['logo_url' => 'example.org/new'])
            ->assertHasNoActionErrors();
        $args['change'] = MarketingLinkChange::sole()->id;
        $restore = Livewire::test(MarketingCompaniesPage::class)->mountAction('restoreLink', $args);
        $links->refresh()->update(['logo_url' => 'https://example.org/concurrent']);
        $restore->callMountedAction()->assertNotified('No se pudo restaurar el enlace');
        $this->assertSame('https://example.org/concurrent', $links->refresh()->logo_url);
        $this->assertDatabaseCount('marketing_link_changes', 1);

        $restore = Livewire::test(MarketingCompaniesPage::class)->mountAction('restoreLink', $args);
        $links->update(['banner_url' => 'https://example.org/banner']);
        $restore->callMountedAction()->assertHasNoActionErrors();
        $this->assertSame('https://example.org/old', $links->refresh()->logo_url);
        $this->assertSame('https://example.org/banner', $links->banner_url);
    }

    public function test_history_and_restore_check_target_scope_and_permissions(): void
    {
        $company = $this->enter('marketing');
        $args = ['type' => 'company', 'id' => $company->id];
        $company->marketingAssetLinks()->create(['banner_url' => 'https://example.org/one']);
        Livewire::test(MarketingCompaniesPage::class)
            ->callAction('editLinks', arguments: $args, data: ['banner_url' => 'example.org/two'])
            ->assertHasNoActionErrors();
        $args['change'] = MarketingLinkChange::sole()->id;
        Livewire::test(MarketingCompaniesPage::class)
            ->mountAction('linkHistory', $args)->assertNotFound();
        $role = auth()->user()->roles()->sole();
        $role->givePermissionTo('marketing.history');
        $other = Company::create(['legal_name' => 'Empresa Sur']);
        $company->areas()->first()->companies()->attach($other);
        Livewire::test(MarketingCompaniesPage::class)
            ->mountAction('restoreLink', array_replace($args, ['id' => $other->id]))->assertNotFound();
        $restore = Livewire::test(MarketingCompaniesPage::class)->mountAction('restoreLink', $args);
        $role->revokePermissionTo('marketing.companies');
        $restore->callMountedAction()->assertForbidden();
        Livewire::test(MarketingCompaniesPage::class)->mountAction('linkHistory', $args)
            ->assertMountedActionModalSee('https://example.org/one')->assertMountedActionModalDontSee('Recuperar enlace anterior');
    }

    public function test_client_history_only_tracks_changed_fields_and_notes(): void
    {
        $company = $this->enter('marketing');
        auth()->user()->roles()->sole()->givePermissionTo('marketing.history');
        $client = MasterClient::create(['legal_name' => 'Cliente Centro', 'tax_id' => '20123456789']);
        CompanyClient::create(['company_id' => $company->id, 'master_client_id' => $client->id]);
        $args = ['type' => 'client', 'id' => $client->id];
        $data = ['brochure_url' => 'https://example.org/file', 'notes' => 'Diseño entregado'];
        foreach (range(1, 2) as $attempt) {
            Livewire::test(MarketingClientsPage::class)
                ->callAction('editLinks', arguments: $args, data: $data)->assertHasNoActionErrors();
        }
        $this->assertSame(2, MarketingLinkChange::forTarget($client)->count());
        Livewire::test(MarketingClientsPage::class)->mountAction('linkHistory', $args)
            ->assertMountedActionModalSee('Diseño entregado')->assertMountedActionModalSee('Brochure / Otros');
        Livewire::test(MarketingCompaniesPage::class)->mountAction('linkHistory', ['type' => 'company', 'id' => $company->id])
            ->assertMountedActionModalDontSee('Diseño entregado');
    }

    public function test_marketing_filters_missing_resources_and_sorts_by_edit_date(): void
    {
        $north = $this->enter('marketing');
        $south = Company::create(['legal_name' => 'Empresa Sur']);
        $north->areas()->first()->companies()->attach($south);
        $north->marketingAssetLinks()->create(['logo_url' => 'https://example.org/logo'])
            ->forceFill(['updated_at' => now()->subDays(8)])->save();
        $south->marketingAssetLinks()->create([
            'banner_url' => 'https://example.org/banner', 'updated_by' => auth()->id(),
        ]);

        Livewire::test(MarketingCompaniesPage::class)
            ->assertSeeInOrder(['Empresa Norte', 'Empresa Sur'])
            ->set('sortBy', 'reciente')->assertSeeInOrder(['Empresa Sur', 'Empresa Norte'])
            ->set('recentOnly', true)->assertSee('Empresa Sur')->assertDontSee('Empresa Norte')
            ->set('recentOnly', false)->set('resourceType', 'banner_url')
            ->assertSee('Empresa Sur')->assertDontSee('Empresa Norte')->assertSee(auth()->user()->name)
            ->set('linkStatus', 'sin')->assertSee('Empresa Norte')->assertSee('Falta Banner')->assertDontSee('Empresa Sur')
            ->call('clearOverviewFilter')->assertSee('2 registros')->assertSet('resourceType', '')->assertSet('sortBy', 'nombre');
    }

    public function test_read_only_client_listing_can_open_and_copy_all_six_links(): void
    {
        $company = $this->enter('marketing');
        $client = MasterClient::create(['legal_name' => 'Cliente Centro', 'tax_id' => '20123456789']);
        CompanyClient::create(['company_id' => $company->id, 'master_client_id' => $client->id]);
        $client->marketingAssetLinks()->create(array_fill_keys(array_keys(MarketingAssetLink::CLIENT_FIELDS), 'https://example.org/design'));
        auth()->user()->roles()->sole()->revokePermissionTo('marketing.clients');

        Livewire::test(MarketingClientsPage::class)
            ->assertSee('6 recursos')->assertSee('+2 más')->assertSee('Copiar enlace de Banner')
            ->assertSee('Solo lectura')->assertDontSee('Editar enlaces')
            ->set('resourceType', 'brochure_url')->assertSee('Cliente Centro')
            ->set('linkStatus', 'sin')->assertSee('Sin coincidencias')->assertDontSee('Cliente Centro');
    }

    public function test_marketing_search_and_size_reset_pagination(): void
    {
        $company = $this->enter('marketing');
        $area = $company->areas()->first();
        foreach (range(1, 16) as $number) {
            $area->companies()->attach(Company::create(['legal_name' => sprintf('Tienda %02d', $number)]));
        }
        Livewire::test(MarketingCompaniesPage::class)
            ->assertSee('17 registros')->assertDontSee('Tienda 16')
            ->call('gotoPage', 2)->assertSee('Tienda 16')
            ->set('search', 'Norte')->assertSee('Empresa Norte')
            ->set('search', '')->call('gotoPage', 2)->set('perPage', 30)
            ->assertSee('Empresa Norte')->assertSee('Tienda 16');
    }

    public function test_systems_maintenance_incidents_and_ticket_resolution(): void
    {
        $this->enter('sistemas');
        $page = Livewire::test(SystemsDashboard::class)->call('openTab', 'asset')
            ->callAction('manage', data: [
                'title' => 'Portátil de diseño', 'status' => 'assigned', 'code' => 'PC-12',
                'owner_id' => auth()->id(), 'due_on' => today()->toDateString(),
            ])->assertHasNoActionErrors();
        $ticket = Record::where('kind', 'ticket')->sole();
        $this->assertSame('PC-12', $ticket->related->code);
        $page->call('openTab', 'ticket')->assertSee('Mantenimiento preventivo')
            ->callAction('manage', arguments: ['id' => $ticket->id], data: [
                'status' => 'resolved', 'note' => 'Cambio de batería',
            ])->assertHasNoActionErrors();
        $this->assertSame('resolved', $ticket->refresh()->status);
        $page->call('openTab', 'service')->callAction('manage', data: ['title' => 'Red', 'status' => 'down'])->assertHasNoActionErrors();
        $page->call('openTab', 'backup')->callAction('manage', data: [
            'title' => 'Copia de datos', 'status' => 'failed', 'starts_on' => today()->toDateString(),
        ])->assertHasNoActionErrors();
        $page->call('openTab', 'license')->callAction('manage', data: [
            'title' => 'Contabilidad', 'status' => 'active', 'code' => 'L-22', 'due_on' => today()->addDay()->toDateString(),
        ])->assertHasNoActionErrors();
        $this->travel(2)->days();
        $this->artisan('junova:seguimiento')->assertSuccessful();
        $this->artisan('junova:seguimiento')->assertSuccessful();
        $this->assertSame(4, Record::where('kind', 'ticket')->count());
        $this->assertSame(2, Record::where('priority', 'urgent')->count());
        $this->assertSame('expired', Record::where('kind', 'license')->sole()->status);
    }

    public function test_health_and_due_dates_follow_the_selected_company(): void
    {
        $company = $this->enter('sistemas');
        $other = Company::create(['legal_name' => 'Otra empresa']);
        foreach ([$company, $other] as $target) {
            Record::create(['company_id' => $target->id, 'kind' => 'asset', 'title' => 'Equipo', 'status' => 'available', 'due_on' => today()]);
        }
        Livewire::test(SystemsDashboard::class)->call('runChecks')
            ->assertSee('Conectada')->assertSee('Operativa')->assertDontSee('Última copia')
            ->assertSee('Mantenimiento preventivo');
        $this->assertSame($company->id, Record::where('kind', 'ticket')->sole()->company_id);
    }

    public function test_other_companies_and_panels_are_not_available(): void
    {
        $this->enter('marketing');
        $other = Company::create(['legal_name' => 'Empresa ajena']);
        $otherClient = MasterClient::query()->create(['legal_name' => 'Cliente ajeno', 'tax_id' => '20999888777']);

        Livewire::test(MarketingCompaniesPage::class)
            ->assertDontSee('Empresa ajena');

        Livewire::test(MarketingClientsPage::class)
            ->assertDontSee('Cliente ajeno');

        Livewire::test(MarketingCompaniesPage::class)
            ->mountAction('editLinks', ['type' => 'company', 'id' => $other->id])
            ->assertNotFound();
    }
}
